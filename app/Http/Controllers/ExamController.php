<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Exam\Exam;
use App\Models\Exam\ExamMark;
use App\Models\Exam\ExamSubject;
use App\Models\Hr\Subject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Services\Results;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Exams: create → subjects per class (max / pass marks, date) → marks → results, report cards and admit cards. */
class ExamController extends Controller
{
    public function index()
    {
        $session = AcademicSession::current();
        $exams = Exam::withCount('subjects')->when($session, fn ($q) => $q->where('academic_session_id', $session->id))->latest('id')->get();

        return view('exams.index', [
            'exams' => $exams,
            'session' => $session,
            'classes' => SchoolClass::ordered()->with('sections')->get(),
            'scale' => Results::scale(),
            'canManage' => auth()->user()->hasRole('admin', 'principal'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']]);
        $exam = Exam::create($data + ['academic_session_id' => AcademicSession::current()?->id, 'start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null]);

        return redirect()->route('exams.show', $exam)->with('success', "Exam \"{$exam->name}\" created. Now choose the subjects of each class.");
    }

    public function show(Exam $exam)
    {
        $classes = SchoolClass::ordered()->with('sections')->get();
        $subjectCount = ExamSubject::where('exam_id', $exam->id)->selectRaw('school_class_id, COUNT(*) as c')->groupBy('school_class_id')->pluck('c', 'school_class_id');
        $marksCount = ExamMark::join('exam_subjects', 'exam_subjects.id', '=', 'exam_marks.exam_subject_id')->where('exam_subjects.exam_id', $exam->id)
            ->join('students', 'students.id', '=', 'exam_marks.student_id')
            ->selectRaw('students.section_id, COUNT(*) as c')->groupBy('students.section_id')->pluck('c', 'students.section_id');
        $students = Student::where('status', 'active')->selectRaw('section_id, COUNT(*) as c')->groupBy('section_id')->pluck('c', 'section_id');

        return view('exams.show', ['exam' => $exam, 'classes' => $classes, 'subjectCount' => $subjectCount, 'marksCount' => $marksCount, 'students' => $students,
            'canManage' => auth()->user()->hasRole('admin', 'principal')]);
    }

    public function update(Request $request, Exam $exam)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']]);
        $exam->update(['name' => $data['name'], 'start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null]);

        return back()->with('success', 'Exam saved.');
    }

    public function publish(Exam $exam)
    {
        $exam->update(['published' => ! $exam->published]);

        return back()->with('success', $exam->published ? 'Results published: parents can see them in the parent portal.' : 'Results hidden from parents.');
    }

    public function destroy(Exam $exam)
    {
        $exam->delete();

        return redirect()->route('exams.index')->with('success', 'Exam deleted with its marks.');
    }

    /** Subjects of one class: which, max / pass marks, date and time. */
    public function setup(Exam $exam, SchoolClass $class)
    {
        return view('exams.setup', [
            'exam' => $exam, 'class' => $class,
            'subjects' => Subject::orderBy('name')->get(),
            'chosen' => ExamSubject::where('exam_id', $exam->id)->where('school_class_id', $class->id)->get()->keyBy('subject_id'),
        ]);
    }

    public function saveSetup(Request $request, Exam $exam, SchoolClass $class)
    {
        $data = $request->validate([
            'rows' => ['array'],
            'rows.*.on' => ['nullable'],
            'rows.*.max' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'rows.*.pass' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.date' => ['nullable', 'date'],
            'rows.*.time' => ['nullable', 'string', 'max:20'],
            'new_subject' => ['nullable', 'string', 'max:60'],
            'all_classes' => ['nullable', 'boolean'],
        ]);
        if ($name = trim((string) ($data['new_subject'] ?? ''))) {
            $sub = Subject::firstOrCreate(['name' => $name]);
            $data['rows'][$sub->id] = ['on' => 1, 'max' => 100, 'pass' => 33];
        }

        $targets = $request->boolean('all_classes') ? SchoolClass::pluck('id')->all() : [$class->id];
        DB::transaction(function () use ($data, $exam, $targets) {
            foreach ($targets as $classId) {
                $sort = 0;
                foreach ($data['rows'] ?? [] as $subjectId => $r) {
                    $existing = ExamSubject::where(['exam_id' => $exam->id, 'school_class_id' => $classId, 'subject_id' => (int) $subjectId])->first();
                    if (empty($r['on'])) {
                        $existing?->delete();

                        continue;
                    }
                    $max = (float) ($r['max'] ?? 100) ?: 100;
                    (new ExamSubject)->newQuery()->updateOrCreate(['exam_id' => $exam->id, 'school_class_id' => $classId, 'subject_id' => (int) $subjectId], [
                        'max_marks' => $max, 'pass_marks' => min($max, (float) ($r['pass'] ?? round($max * 0.33))),
                        'exam_date' => $r['date'] ?? null, 'exam_time' => $r['time'] ?? null, 'sort' => $sort++,
                    ]);
                }
            }
        });

        return redirect()->route('exams.show', $exam)->with('success', 'Subjects saved'.(count($targets) > 1 ? ' for all classes.' : ' for '.$class->name.'.'));
    }

    /** Marks of a section: students × subjects. */
    public function marks(Exam $exam, Section $section)
    {
        $subjects = Results::subjects($exam, $section->school_class_id);
        $students = Results::students($section);
        $marks = ExamMark::whereIn('exam_subject_id', $subjects->pluck('id'))->whereIn('student_id', $students->pluck('id'))->get()
            ->groupBy('student_id')->map(fn ($g) => $g->keyBy('exam_subject_id'));

        return view('exams.marks', ['exam' => $exam, 'section' => $section->load('schoolClass'), 'subjects' => $subjects, 'students' => $students, 'marks' => $marks]);
    }

    public function saveMarks(Request $request, Exam $exam, Section $section)
    {
        $subjects = Results::subjects($exam, $section->school_class_id)->keyBy('id');
        $students = Results::students($section)->keyBy('id');
        $input = (array) $request->input('m', []);
        $errors = [];
        $saved = 0;

        DB::transaction(function () use ($input, $subjects, $students, $request, &$errors, &$saved) {
            foreach ($input as $studentId => $row) {
                if (! $students->has((int) $studentId)) {
                    continue;
                }
                foreach ((array) $row as $subId => $value) {
                    $sub = $subjects->get((int) $subId);
                    if (! $sub) {
                        continue;
                    }
                    $value = strtoupper(trim((string) $value));
                    $absent = in_array($value, ['A', 'AB', 'ABS'], true);
                    if ($value === '') {
                        ExamMark::where('exam_subject_id', $sub->id)->where('student_id', $studentId)->delete();

                        continue;
                    }
                    if (! $absent && (! is_numeric($value) || (float) $value < 0 || (float) $value > (float) $sub->max_marks)) {
                        $errors[] = $students[(int) $studentId]->full_name.' · '.$sub->subject?->name.': "'.$value.'" (0 to '.((float) $sub->max_marks + 0).', or A for absent)';

                        continue;
                    }
                    $mark = ExamMark::firstOrNew(['exam_subject_id' => $sub->id, 'student_id' => (int) $studentId]);
                    $mark->fill(['marks' => $absent ? null : (float) $value, 'absent' => $absent, 'entered_by' => $request->user()->id]);
                    if ($mark->isDirty()) {
                        $mark->save();
                        $saved++;
                    }
                }
            }
        });

        return back()->with('success', "Marks saved ({$saved} changed).")->with('error', $errors ? 'Not saved: '.implode('; ', array_slice($errors, 0, 8)).(count($errors) > 8 ? ' …' : '') : null);
    }

    public function results(Exam $exam, Section $section)
    {
        return view('exams.results', ['exam' => $exam, 'section' => $section->load('schoolClass')] + Results::section($exam, $section));
    }

    public function reportCards(Request $request, Exam $exam, Section $section)
    {
        $data = Results::section($exam, $section->load('schoolClass'));
        $rows = $request->filled('student') ? $data['rows']->filter(fn ($r) => $r['student']->id === $request->integer('student')) : $data['rows'];

        return view('exams.report-cards', ['exam' => $exam->load('session'), 'section' => $section, 'subjects' => $data['subjects'], 'rows' => $rows,
            'count' => $data['rows']->count(), 'remarks' => (string) Setting::get('report_card_note')]);
    }

    public function admitCards(Exam $exam, Section $section)
    {
        return view('exams.admit-cards', ['exam' => $exam, 'section' => $section->load('schoolClass'),
            'subjects' => Results::subjects($exam, $section->school_class_id), 'students' => Results::students($section)]);
    }

    /** Grade scale of the school. */
    public function saveScale(Request $request)
    {
        $data = $request->validate(['min' => ['array', 'max:12'], 'min.*' => ['nullable', 'integer', 'between:0,100'], 'grade' => ['array'], 'grade.*' => ['nullable', 'string', 'max:5']]);
        $scale = [];
        foreach ($data['min'] ?? [] as $i => $min) {
            $g = trim((string) ($data['grade'][$i] ?? ''));
            if ($min !== null && $g !== '') {
                $scale[(int) $min] = $g;
            }
        }
        if (! isset($scale[0])) {
            return back()->withErrors(['min' => 'The grade scale needs a grade starting at 0%.']);
        }
        krsort($scale);
        Setting::put('grade_scale', json_encode($scale));
        Setting::put('report_card_note', (string) $request->input('report_card_note', ''));

        return back()->with('success', 'Grade scale saved.');
    }
}
