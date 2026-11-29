<?php

namespace App\Http\Controllers;

use App\Jobs\SendNotification;
use App\Models\NotificationLog;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Services\NotificationService;
use App\Services\Sms;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $logs = NotificationLog::with(['student.schoolClass', 'sender'])
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->channel, fn ($q, $c) => $q->where('channel', $c))
            ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('recipient', 'like', "%$t%")->orWhereHas('student', fn ($s) => $s->search($t))))
            ->latest('id')->paginate(40)->withQueryString();

        $counts = NotificationLog::where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('notifications.index', [
            'logs' => $logs,
            'counts' => $counts,
            'gateway' => self::gateway(),
        ]);
    }

    /** What the screens need to know about sending. */
    public static function gateway(): array
    {
        return [
            'sms' => NotificationService::live('sms') ? 'http' : config('services.sms.driver'),
            'whatsapp' => config('services.whatsapp.driver'),
            'fast2sms' => Sms::ready(),
            'credits' => Tenant::id() ? Sms::credits(Tenant::id()) : 0,
        ];
    }

    public function retry(NotificationLog $log)
    {
        abort_unless(in_array($log->status, ['failed', 'logged'], true), 422);
        $credits = 0;
        if ($log->channel === 'sms' && Sms::ready() && ! $log->sms_vars) {
            return back()->with('error', 'This old message cannot go by SMS. Send it again from the Pending Fees or Announcement screen.');
        }
        if (NotificationService::live($log->channel) && $log->credits === 0) {
            $credits = Sms::parts($log->message);
            if (! Sms::take(Tenant::id(), $credits)) {
                return back()->with('error', 'No SMS credits left. Buy an SMS pack on Plan & Billing.');
            }
        }
        $log->update(['status' => 'queued', 'response' => null] + ($credits ? ['credits' => $credits] : []));
        SendNotification::dispatch($log->id);

        return back()->with('success', 'Message queued again.');
    }

    /** Announcement to all / a class / a section. */
    public function announceForm()
    {
        return view('notifications.announce', [
            'classes' => SchoolClass::ordered()->with('sections')->get(),
            'gateway' => self::gateway(),
            'smsTypes' => Sms::announcementTypes(),
            'templates' => Sms::templates(),
        ]);
    }

    public function announce(Request $request, NotificationService $notifier)
    {
        $kinds = array_merge(['custom'], Sms::ANNOUNCEMENTS);
        $data = $request->validate([
            'class_id' => ['nullable', Tenant::exists('school_classes')],
            'section_id' => ['nullable', Tenant::exists('sections')->where('school_class_id', $request->class_id)],
            'channel' => ['required', Rule::in(['sms', 'whatsapp', 'both'])],
            'kind' => ['nullable', Rule::in($kinds)],
            'message' => ['required_if:kind,custom', 'nullable', 'string', 'max:1000'],
            'date' => ['required_if:kind,holiday,ptm,exam', 'nullable', 'date'],
            'reason' => ['required_if:kind,holiday', 'nullable', 'string', 'max:30'],
            'time' => ['required_if:kind,ptm', 'nullable', 'string', 'max:20'],
            'exam' => ['required_if:kind,exam', 'nullable', 'string', 'max:30'],
        ], ['message.required_if' => 'Write the message.', 'date.required_if' => 'Choose the date.', 'reason.required_if' => 'Write the reason (e.g. Diwali).',
            'time.required_if' => 'Write the time (e.g. 10:00 AM).', 'exam.required_if' => 'Write the exam name (e.g. Half Yearly).']);
        $kind = $data['kind'] ?? 'custom';

        if ($kind === 'custom' && $data['channel'] !== 'whatsapp' && Sms::ready()) {
            return back()->withInput()->withErrors(['kind' => 'By SMS only approved formats can be sent (holiday, PTM, exam). Choose one, or send your own text by WhatsApp.']);
        }

        $students = Student::with(['schoolClass', 'section'])->where('status', 'active')
            ->when($data['class_id'] ?? null, fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($data['section_id'] ?? null, fn ($q, $id) => $q->where('section_id', $id))
            ->get()
            // one message per parent mobile (siblings share a number)
            ->unique(fn ($s) => preg_replace('/\D/', '', (string) $s->parent_phone));

        $values = [
            'date' => ! empty($data['date']) ? \Carbon\Carbon::parse($data['date'])->format('d-m-Y') : null,
            'reason' => $data['reason'] ?? null, 'time' => $data['time'] ?? null, 'exam' => $data['exam'] ?? null,
        ];
        $queued = 0;
        foreach ($students as $s) {
            $vars = $notifier->studentVars($s) + ['school' => Setting::get('school_name')] + array_filter($values);
            $msg = $kind === 'custom'
                ? $notifier->render($data['message'], $notifier->studentVars($s))
                : Sms::render($kind, Sms::slotValues($kind, $vars));
            $queued += $notifier->toStudent($s, 'announcement', $msg, $data['channel'], $request->user()->id, $vars, $kind === 'custom' ? null : $kind);
        }

        return redirect()->route('notifications.index', ['type' => 'announcement'])
            ->with('success', "Announcement queued: {$queued} message(s) to {$students->count()} parent(s).")
            ->with('error', $notifier->problems());
    }

    /** Fee-due reminders from the Pending Fees screen. */
    public function remind(Request $request, NotificationService $notifier)
    {
        $data = $request->validate([
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
            'class_id' => ['nullable', 'integer'],
            'section_id' => ['nullable', 'integer'],
            'upto' => ['nullable', 'date'],
            'channel' => ['required', Rule::in(['sms', 'whatsapp', 'both'])],
        ]);
        $upto = $request->date('upto') ?? now();

        $students = Student::with(['schoolClass', 'section'])->where('status', 'active')
            ->when($data['student_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when(! ($data['student_ids'] ?? null) && ($data['class_id'] ?? null), fn ($q) => $q->where('school_class_id', $data['class_id']))
            ->when(! ($data['student_ids'] ?? null) && ($data['section_id'] ?? null), fn ($q) => $q->where('section_id', $data['section_id']))
            ->whereHas('fees', fn ($q) => $q->outstanding()->whereDate('due_date', '<=', $upto))
            ->get();

        $count = $notifier->feeDueReminders($students, $upto, $data['channel'], $request->user()->id);

        return back()->with('success', "Fee reminders queued for {$count} student(s).")->with('error', $notifier->problems());
    }

    public function settings()
    {
        $keys = ['notify_channel', 'notify_payment', 'notify_admission', 'notify_fee_due_auto', 'reminder_days_after_due', 'tpl_fee_due', 'tpl_payment', 'tpl_admission'];

        return view('notifications.settings', [
            'settings' => collect($keys)->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'gateway' => self::gateway(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'notify_channel' => ['required', Rule::in(['sms', 'whatsapp', 'both'])],
            'reminder_days_after_due' => ['required', 'integer', 'min:0', 'max:60'],
            'tpl_fee_due' => ['required', 'string', 'max:1000'],
            'tpl_payment' => ['required', 'string', 'max:1000'],
            'tpl_admission' => ['required', 'string', 'max:1000'],
        ]);
        foreach (['notify_payment', 'notify_admission', 'notify_fee_due_auto'] as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        foreach ($data as $k => $v) {
            Setting::put($k, (string) $v);
        }

        return back()->with('success', 'Notification settings saved.');
    }
}
