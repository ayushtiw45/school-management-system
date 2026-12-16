<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\NotificationService;
use App\Services\Sms;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Daily student attendance: pick a class → mark everyone (present by default) → absent parents get an SMS. */
class StudentAttendanceController extends Controller
{
    /** Classes with today's progress. */
    public function index(Request $request)
    {
        $date = $this->date($request);
        $classes = SchoolClass::ordered()->with('sections')->get();
        $students = Student::where('status', 'active')->selectRaw('section_id, COUNT(*) as c')->groupBy('section_id')->pluck('c', 'section_id');
        $marked = StudentAttendance::whereDate('date', $date)->selectRaw("section_id, COUNT(*) as total, SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent")
            ->groupBy('section_id')->get()->keyBy('section_id');

        // A teacher's own class(es) go on top: staff record matched by the login's email or phone.
        $mine = collect();
        $u = $request->user();
        if ($u->hasRole('teacher')) {
            $emp = \App\Models\Hr\Employee::where('status', 'active')->where(function ($q) use ($u) {
                $q->whereRaw('1 = 0');
                if ($u->email) $q->orWhere('email', $u->email);
                if ($u->phone) $q->orWhere('phone', $u->phone);
            })->first();
            if ($emp) $mine = $classes->flatMap->sections->where('class_teacher_id', $emp->id)->values();
        }

        return view('attendance.index', compact('date', 'classes', 'students', 'marked', 'mine'));
    }

    /** The marking sheet of one section for one day. */
    public function sheet(Request $request)
    {
        $date = $this->date($request);
        $section = Section::with('schoolClass')->findOrFail($request->integer('section_id'));
        $students = $this->students($section);
        $existing = StudentAttendance::whereDate('date', $date)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');

        return view('attendance.sheet', [
            'date' => $date,
            'section' => $section,
            'students' => $students,
            'existing' => $existing,
            'smsReady' => NotificationService::live('sms') && (! Sms::ready() || Sms::canSend('absent')),
            'credits' => Sms::credits(Tenant::id()),
        ]);
    }

    public function save(Request $request, NotificationService $notifier)
    {
        $data = $request->validate([
            'section_id' => ['required', Tenant::exists('sections')],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => [Rule::in(array_keys(StudentAttendance::STATUSES))],
            'note' => ['array'],
            'note.*' => ['nullable', 'string', 'max:150'],
            'notify' => ['nullable', 'boolean'],
        ], ['date.before_or_equal' => 'Attendance cannot be marked for a future date.']);
        $date = Carbon::parse($data['date'])->startOfDay();
        $section = Section::findOrFail($data['section_id']);
        $students = $this->students($section)->keyBy('id');

        $newlyAbsent = collect();
        foreach ($data['status'] as $studentId => $status) {
            $student = $students->get((int) $studentId);
            if (! $student) {
                continue;
            }
            $row = StudentAttendance::firstOrNew(['student_id' => $student->id, 'date' => $date]);
            $wasAbsent = $row->exists && $row->status === 'absent';
            $row->fill(['section_id' => $section->id, 'status' => $status, 'note' => $data['note'][$studentId] ?? null, 'marked_by' => $request->user()->id])->save();
            if ($status === 'absent' && ! $wasAbsent) {
                $newlyAbsent->push($student);
            }
        }

        $sent = 0;
        if ($request->boolean('notify') && $newlyAbsent->isNotEmpty()) {
            foreach ($newlyAbsent as $s) {
                $sent += $notifier->toStudent($s, 'absent', 'Dear Parent, '.$s->full_name.' was absent from '.Setting::get('school_name').' on '.$date->format('d-m-Y').'.',
                    'sms', $request->user()->id, ['date' => $date->format('d-m-Y')]);
            }
        }
        $absent = collect($data['status'])->filter(fn ($s) => $s === 'absent')->count();

        return redirect()->route('attendance.sheet', ['section_id' => $section->id, 'date' => $date->toDateString()])
            ->with('success', 'Attendance saved: '.(count($data['status']) - $absent).' present, '.$absent.' absent.'.($sent ? " SMS sent to {$sent} parent(s)." : ''))
            ->with('error', $notifier->problems());
    }

    /** Monthly register of a section. */
    public function register(Request $request)
    {
        $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth() : now()->startOfMonth();
        $section = Section::with('schoolClass')->findOrFail($request->integer('section_id'));
        $students = $this->students($section);
        $days = collect(range(1, $month->daysInMonth))->map(fn ($d) => $month->copy()->day($d));
        $rows = StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString().' 23:59:59'])->get()
            ->groupBy('student_id')->map(fn ($g) => $g->keyBy(fn ($r) => $r->date->day));

        return view('attendance.register', compact('month', 'section', 'students', 'days', 'rows'));
    }

    private function date(Request $request): Carbon
    {
        $d = $request->date('date') ?? today();

        return $d->isFuture() ? today() : $d->startOfDay();
    }

    private function students(Section $section)
    {
        return Student::where('status', 'active')->where('section_id', $section->id)
            ->orderByRaw('CASE WHEN roll_no IS NULL THEN 1 ELSE 0 END')->orderByRaw('CAST(roll_no AS UNSIGNED)')->orderBy('first_name')->get();
    }
}
