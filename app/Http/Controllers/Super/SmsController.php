<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\PlanPayment;
use App\Models\PlatformSetting;
use App\Models\School;
use App\Services\Plans;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owner panel → SMS: Fast2SMS details, approved templates, SMS packs on sale, usage of every school. */
class SmsController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->date('month') ?? now();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $sent = NotificationLog::withoutGlobalScopes()->where('channel', 'sms')->where('status', 'sent')->whereBetween('created_at', [$from, $to])
            ->selectRaw('school_id, COUNT(*) as messages, SUM(credits) as credits')->groupBy('school_id')->get()->keyBy('school_id');
        $failed = NotificationLog::withoutGlobalScopes()->where('channel', 'sms')->where('status', 'failed')->whereBetween('created_at', [$from, $to])
            ->selectRaw('school_id, COUNT(*) as c')->groupBy('school_id')->pluck('c', 'school_id');
        $bought = PlanPayment::whereNotNull('sms_qty')->where('status', 'paid')->where('amount', '>', 0)->whereBetween('paid_at', [$from, $to])
            ->selectRaw('school_id, SUM(sms_qty) as qty, SUM(base_amount) as base')->groupBy('school_id')->get()->keyBy('school_id');

        $ids = $sent->keys()->merge($bought->keys())->merge($failed->keys())->unique();
        $schools = School::whereIn('id', $ids)->orWhere('sms_credits', '>', 0)->orderBy('name')->get(['id', 'name', 'sms_credits']);
        $cost = (float) PlatformSetting::get('sms_cost_paise') / 100;

        $rows = $schools->map(fn ($s) => [
            'school' => $s,
            'messages' => (int) ($sent[$s->id]->messages ?? 0),
            'credits' => (int) ($sent[$s->id]->credits ?? 0),
            'failed' => (int) ($failed[$s->id] ?? 0),
            'bought' => (int) ($bought[$s->id]->qty ?? 0),
            'income' => (int) ($bought[$s->id]->base ?? 0) / 100,
        ]);

        return view('super.sms', [
            'ready' => Sms::ready(),
            'settings' => ['sms_provider' => PlatformSetting::get('sms_provider'), 'sms_sender_id' => PlatformSetting::get('sms_sender_id'), 'sms_cost_paise' => PlatformSetting::get('sms_cost_paise')],
            'hasKey' => (bool) PlatformSetting::get('fast2sms_api_key'),
            'templates' => Sms::templates(),
            'packs' => Sms::packs(),
            'rows' => $rows,
            'month' => $from,
            'totals' => ['credits' => $rows->sum('credits'), 'income' => $rows->sum('income'), 'cost' => $rows->sum('credits') * $cost, 'left' => (int) School::sum('sms_credits')],
            'gstRate' => Plans::gstRate(),
            'allSchools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request)
    {
        $types = array_keys(Sms::TYPES);
        $data = $request->validate([
            'sms_provider' => ['required', Rule::in(['off', 'fast2sms'])],
            'fast2sms_api_key' => ['nullable', 'string', 'max:200'],
            'sms_sender_id' => ['nullable', 'regex:/^[A-Za-z]{6}$/'],
            'sms_cost_paise' => ['required', 'numeric', 'min:0', 'max:1000'],
            'tpl' => ['array'],
            'tpl.*.message_id' => ['nullable', 'string', 'max:30'],
            'tpl.*.text' => ['nullable', 'string', 'max:500'],
            'tpl.*.vars' => ['array', 'max:5'],
            'tpl.*.vars.*' => ['nullable', Rule::in(array_keys(Sms::VALUES))],
            'packs' => ['array', 'max:6'],
            'packs.*.qty' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'packs.*.price' => ['nullable', 'numeric', 'min:1', 'max:1000000'],
        ], ['sms_sender_id.regex' => 'Sender ID must be exactly 6 letters, e.g. TDSSCH.']);

        if ($data['sms_provider'] === 'fast2sms' && ! ($data['fast2sms_api_key'] ?? null) && ! PlatformSetting::get('fast2sms_api_key')) {
            return back()->withInput()->withErrors(['fast2sms_api_key' => 'Enter the Fast2SMS API key to switch SMS on.']);
        }
        if ($data['sms_provider'] === 'fast2sms' && ! ($data['sms_sender_id'] ?? null)) {
            return back()->withInput()->withErrors(['sms_sender_id' => 'Enter your approved sender ID to switch SMS on.']);
        }

        $templates = [];
        $warnings = [];
        foreach ($types as $type) {
            $t = $data['tpl'][$type] ?? [];
            $text = trim((string) ($t['text'] ?? '')) ?: Sms::DEFAULT_TEMPLATES[$type]['text'];
            $vars = array_values(array_filter($t['vars'] ?? []));
            $slots = count(Sms::slots($text));
            if ($slots !== count($vars)) {
                $warnings[] = Sms::TYPES[$type].": the text has {$slots} {#…#} slot(s) but ".count($vars).' value(s) are chosen.';
            }
            $templates[$type] = ['message_id' => trim((string) ($t['message_id'] ?? '')), 'text' => $text, 'vars' => $vars];
        }
        $packs = collect($data['packs'] ?? [])->filter(fn ($p) => ! empty($p['qty']) && ! empty($p['price']))
            ->map(fn ($p) => ['qty' => (int) $p['qty'], 'price' => round((float) $p['price'], 2)])->sortBy('qty')->values()->all();

        PlatformSetting::put('sms_provider', $data['sms_provider']);
        PlatformSetting::put('sms_sender_id', strtoupper((string) ($data['sms_sender_id'] ?? '')));
        PlatformSetting::put('sms_cost_paise', (string) $data['sms_cost_paise']);
        PlatformSetting::put('sms_templates', json_encode($templates, JSON_UNESCAPED_UNICODE));
        PlatformSetting::put('sms_packs', json_encode($packs));
        if ($data['fast2sms_api_key'] ?? null) {
            PlatformSetting::put('fast2sms_api_key', trim($data['fast2sms_api_key'])); // blank = keep the saved key
        }

        return back()->with('success', 'SMS settings saved.')->with('error', $warnings ? implode(' ', $warnings) : null);
    }

    /** Send one test SMS with sample values. Costs nothing from any school. */
    public function test(Request $request, Sms $sms)
    {
        $data = $request->validate(['mobile' => ['required', 'regex:/^(\+?91)?[6-9]\d{9}$/'], 'type' => ['required', Rule::in(array_keys(Sms::TYPES))]],
            ['mobile.regex' => 'Enter a 10-digit Indian mobile number.']);
        if (! Sms::ready()) {
            return back()->with('error', 'Switch SMS on and save the API key and sender ID first.');
        }
        $sample = ['amount' => 2400, 'student' => 'Aarav Sharma', 'class' => 'Class 3 - A', 'student_id' => 'STU26-0001', 'school' => 'Demo Public School', 'receipt' => 'R-0001',
            'date' => now()->addDay()->format('d-m-Y'), 'due_date' => now()->format('d-m-Y'), 'time' => '10:00 AM', 'reason' => 'Diwali', 'exam' => 'Half Yearly'];
        $values = Sms::slotValues($data['type'], $sample);
        $res = $sms->send($data['type'], $data['mobile'], $values);

        return back()->with($res['status'] === 'sent' ? 'success' : 'error',
            ($res['status'] === 'sent' ? 'Test SMS sent: "' : 'Test SMS failed: '.$res['response'].' — Message: "').Sms::render($data['type'], $values).'"');
    }

    public function balance(Sms $sms)
    {
        if (! PlatformSetting::get('fast2sms_api_key')) {
            return back()->with('error', 'Save the Fast2SMS API key first.');
        }
        $b = $sms->balance();

        return back()->with($b['ok'] ? 'success' : 'error', $b['ok'] ? 'Fast2SMS wallet balance: ₹'.number_format($b['wallet'], 2) : 'Could not read the balance: '.$b['message']);
    }

    /** Add or remove SMS credits of a school (free credits, or paid by cash / bank). */
    public function give(Request $request, Plans $plans)
    {
        $data = $request->validate(['school_id' => ['required', 'exists:schools,id'], 'qty' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'], 'note' => ['nullable', 'string', 'max:150']]);
        $school = School::findOrFail($data['school_id']);
        $plans->giveSms($school, (int) $data['qty'], ($data['note'] ?? null) ?: 'Given by owner', $request->user()->id);

        return back()->with('success', ($data['qty'] > 0 ? number_format($data['qty']).' SMS credits given to ' : number_format(abs($data['qty'])).' SMS credits removed from ').$school->name.'. Now: '.number_format(Sms::credits($school)).'.');
    }
}
