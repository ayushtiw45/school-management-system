<?php

namespace App\Http\Controllers;

use App\Models\Exam\Exam;
use App\Models\Exam\ExamSubject;
use App\Models\NotificationLog;
use App\Models\OnlineFeePayment;
use App\Models\Payment;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFee;
use App\Services\Results;
use App\Services\SchoolPayments;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Parent portal (Premium): parents log in with the Student ID and their registered mobile number,
 * then see fees, receipts, attendance and published results of all their children, and pay fees online.
 */
class ParentController extends Controller
{
    private function key(School $school): string
    {
        return 'parent.'.$school->id;
    }

    private function child(Request $request, School $school): Student
    {
        $ids = (array) $request->session()->get($this->key($school).'.ids', []);
        $active = (int) $request->session()->get($this->key($school).'.active', $ids[0] ?? 0);

        return Student::with(['schoolClass', 'section'])->whereIn('id', $ids)->findOrFail(in_array($active, $ids, true) ? $active : $ids[0]);
    }

    private function children(Request $request, School $school)
    {
        return Student::with('schoolClass', 'section')->whereIn('id', (array) $request->session()->get($this->key($school).'.ids', []))->orderBy('first_name')->get();
    }

    private function digits(?string $phone): string
    {
        return substr(preg_replace('/\D/', '', (string) $phone), -10);
    }

    public function login(Request $request, School $school)
    {
        if ($request->session()->get($this->key($school).'.ids')) {
            return redirect()->route('parent.home', $school);
        }

        return view('parent.login', ['school' => $school]);
    }

    public function doLogin(Request $request, School $school)
    {
        $data = $request->validate(['student_id' => ['required', 'string', 'max:30'], 'mobile' => ['required', 'string', 'max:20']]);
        $throttle = 'parent-login:'.$school->id.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttle, 6)) {
            return back()->withInput()->withErrors(['student_id' => 'Too many tries. Please wait '.ceil(RateLimiter::availableIn($throttle) / 60).' minute(s).']);
        }
        $mobile = $this->digits($data['mobile']);
        $id = strtoupper(trim($data['student_id']));
        $student = Student::whereIn('status', ['active', 'pending'])
            ->where(fn ($q) => $q->whereRaw('UPPER(student_code) = ?', [$id])->orWhereRaw('UPPER(admission_no) = ?', [$id]))->first();
        $phones = $student ? array_filter([$this->digits($student->father_phone), $this->digits($student->mother_phone), $this->digits($student->guardian_phone)]) : [];

        if (strlen($mobile) !== 10 || ! in_array($mobile, $phones, true)) {
            RateLimiter::hit($throttle, 600);

            return back()->withInput()->withErrors(['student_id' => 'Student ID and mobile number do not match our records. Use the mobile number given at admission, or contact the school.']);
        }
        RateLimiter::clear($throttle);

        // brothers and sisters with the same mobile number
        $ids = Student::whereIn('status', ['active', 'pending'])->get(['id', 'father_phone', 'mother_phone', 'guardian_phone'])
            ->filter(fn ($x) => in_array($mobile, [$this->digits($x->father_phone), $this->digits($x->mother_phone), $this->digits($x->guardian_phone)], true))
            ->pluck('id')->push($student->id)->map(fn ($i) => (int) $i)->unique()->values()->all();
        $request->session()->regenerate();
        $request->session()->put($this->key($school), ['ids' => $ids, 'active' => $student->id]);

        return redirect()->route('parent.home', $school);
    }

    public function logout(Request $request, School $school)
    {
        $request->session()->forget($this->key($school));

        return redirect()->route('parent.login', $school)->with('success', 'Logged out.');
    }

    public function switch(Request $request, School $school, int $student)
    {
        abort_unless(in_array($student, (array) $request->session()->get($this->key($school).'.ids', []), true), 404);
        $request->session()->put($this->key($school).'.active', $student);

        return back();
    }

    public function photo(Request $request, School $school, int $student)
    {
        abort_unless(in_array($student, (array) $request->session()->get($this->key($school).'.ids', []), true), 404);
        $s = Student::findOrFail($student);
        abort_unless($s->photo && \Illuminate\Support\Facades\Storage::exists($s->photo), 404);

        return \Illuminate\Support\Facades\Storage::response($s->photo);
    }

    public function home(Request $request, School $school)
    {
        $s = $this->child($request, $school);
        $month = StudentAttendance::where('student_id', $s->id)->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->toDateString().' 23:59:59'])->pluck('status');
        $exam = Exam::where('published', true)->whereHas('subjects', fn ($q) => $q->where('school_class_id', $s->school_class_id))->latest('id')->first();

        return view('parent.home', [
            'school' => $school, 'student' => $s, 'children' => $this->children($request, $school),
            'due' => $s->totalDue(),
            'overdue' => StudentFee::where('student_id', $s->id)->outstanding()->whereDate('due_date', '<=', today())->get()->sum(fn ($f) => $f->balance()),
            'attendance' => [$month->filter(fn ($x) => StudentAttendance::attended($x))->count(), $month->count()],
            'exam' => $exam,
            'messages' => NotificationLog::where('student_id', $s->id)->whereIn('type', ['announcement', 'absent', 'fee_due'])->latest('id')->limit(5)->get(),
            'payments' => Payment::where('student_id', $s->id)->latest('id')->limit(3)->get(),
        ]);
    }

    public function fees(Request $request, School $school)
    {
        $s = $this->child($request, $school);

        return view('parent.fees', [
            'school' => $school, 'student' => $s, 'children' => $this->children($request, $school),
            'dues' => StudentFee::where('student_id', $s->id)->outstanding()->orderBy('due_date')->get()->filter(fn ($f) => $f->balance() > 0),
            'payments' => Payment::where('student_id', $s->id)->latest('id')->get(),
            'payOnline' => SchoolPayments::ready(),
        ]);
    }

    public function receipt(Request $request, School $school, Payment $payment)
    {
        abort_unless($payment->student_id === $this->child($request, $school)->id, 404);
        $payment->load(['student.schoolClass', 'student.section', 'items.studentFee', 'receiver']);

        return view('payments.receipt', ['payment' => $payment, 'balance' => $payment->student->totalDue()]);
    }

    public function attendance(Request $request, School $school)
    {
        $s = $this->child($request, $school);
        $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->input('month'))->startOfMonth() : now()->startOfMonth();
        $rows = StudentAttendance::where('student_id', $s->id)->whereBetween('date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString().' 23:59:59'])->get()->keyBy(fn ($r) => $r->date->day);

        return view('parent.attendance', ['school' => $school, 'student' => $s, 'children' => $this->children($request, $school), 'month' => $month, 'rows' => $rows]);
    }

    public function results(Request $request, School $school)
    {
        $s = $this->child($request, $school);
        $exams = Exam::where('published', true)->whereIn('id', ExamSubject::where('school_class_id', $s->school_class_id)->select('exam_id'))->latest('id')->get();

        return view('parent.results', ['school' => $school, 'student' => $s, 'children' => $this->children($request, $school), 'exams' => $exams]);
    }

    public function reportCard(Request $request, School $school, Exam $exam)
    {
        $s = $this->child($request, $school);
        abort_unless($exam->published && $s->section_id, 404);
        $section = Section::findOrFail($s->section_id);
        $data = Results::section($exam, $section);

        return view('exams.report-cards', ['exam' => $exam->load('session'), 'section' => $section, 'subjects' => $data['subjects'],
            'rows' => $data['rows']->filter(fn ($r) => $r['student']->id === $s->id), 'count' => $data['rows']->count(), 'remarks' => (string) \App\Models\Setting::get('report_card_note'), 'parentSchool' => $school]);
    }

    /** Razorpay order for the chosen dues (school's own account). */
    public function pay(Request $request, School $school, SchoolPayments $payments)
    {
        abort_unless(SchoolPayments::ready(), 404);
        $s = $this->child($request, $school);
        $ids = array_map('intval', (array) $request->input('fees', []));
        $fees = StudentFee::where('student_id', $s->id)->whereIn('id', $ids)->get()->filter(fn ($f) => $f->balance() > 0);
        if ($fees->isEmpty()) {
            return response()->json(['message' => 'Choose the fees you want to pay.'], 422);
        }
        try {
            $o = $payments->order($s, $fees->mapWithKeys(fn ($f) => [$f->id => $f->balance()])->all());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Online payment is not available right now. Please pay at the school.'], 502);
        }

        return response()->json([
            'key' => SchoolPayments::keyId(), 'order_id' => $o->razorpay_order_id, 'amount' => $o->amount, 'currency' => 'INR',
            'name' => $school->displayName(), 'description' => 'School fee · '.$s->full_name.' ('.$s->class_label.')',
            'prefill' => ['name' => $s->father_name ?: $s->full_name, 'contact' => $this->digits($s->parent_phone)],
        ]);
    }

    public function paid(Request $request, School $school, SchoolPayments $payments)
    {
        $data = $request->validate(['razorpay_payment_id' => ['required', 'string'], 'razorpay_order_id' => ['required', 'string'], 'razorpay_signature' => ['required', 'string']]);
        $s = $this->child($request, $school);
        $o = OnlineFeePayment::where('razorpay_order_id', $data['razorpay_order_id'])->where('student_id', $s->id)->firstOrFail();
        if (! SchoolPayments::validSignature($o->razorpay_order_id, $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return redirect()->route('parent.fees', $school)->with('error', 'Payment could not be verified. If money was deducted, please show the payment ID '.$data['razorpay_payment_id'].' to the school.');
        }
        $o = $payments->paid($o->razorpay_order_id, $data['razorpay_payment_id']);

        return redirect()->route('parent.fees', $school)->with('success', 'Payment successful. Thank you!'.($o->payment ? ' Receipt No: '.$o->payment->receipt_no.'.' : '').($o->note ? ' '.$o->note : ''));
    }

    /** Razorpay webhook of the school's own account (payment confirmed even if the parent closed the page). */
    public function webhook(Request $request, School $school, SchoolPayments $payments)
    {
        \App\Support\Tenant::set($school);
        if (! SchoolPayments::validWebhook($request->getContent(), $request->header('X-Razorpay-Signature'))) {
            return response('invalid signature', 400);
        }
        if (in_array($request->input('event'), ['order.paid', 'payment.captured'], true)) {
            $orderId = $request->input('payload.order.entity.id') ?? $request->input('payload.payment.entity.order_id');
            if ($orderId && OnlineFeePayment::where('razorpay_order_id', $orderId)->exists()) {
                $payments->paid((string) $orderId, $request->input('payload.payment.entity.id'));
            }
        }

        return response('ok');
    }
}
