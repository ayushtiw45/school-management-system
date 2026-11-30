<?php

namespace App\Services;

use App\Models\PlatformSetting as P;
use App\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * SMS through Fast2SMS on the DLT route, with templates approved on the DLT portal.
 *
 * The owner sets the API key, the sender ID and, for every message type, the Fast2SMS Message ID, the approved text and
 * which value goes into each {#…#} slot. Schools pay with SMS credits (1 credit = 1 SMS of up to 160 characters).
 */
class Sms
{
    public const ENDPOINT = 'https://www.fast2sms.com/dev/bulkV2';

    public const WALLET = 'https://www.fast2sms.com/dev/wallet';

    /** Longest value put into one template slot (Jio/DLT limit for typed variables). */
    public const MAX_VALUE = 30;

    /** Message types that can go by SMS. */
    public const TYPES = [
        'fee_due' => 'Fee reminder',
        'payment' => 'Fee receipt',
        'admission' => 'Admission confirmed',
        'absent' => 'Student absent',
        'holiday' => 'Announcement: holiday',
        'ptm' => 'Announcement: parent-teacher meeting',
        'exam' => 'Announcement: exam',
    ];

    public const ANNOUNCEMENTS = ['holiday', 'ptm', 'exam'];

    /** Values the software can put into a template slot. */
    public const VALUES = [
        'amount' => 'Amount (number)',
        'student' => 'Student name',
        'class' => 'Class',
        'student_id' => 'Student ID',
        'school' => 'School name',
        'receipt' => 'Receipt no',
        'date' => 'Date',
        'due_date' => 'Due date',
        'time' => 'Time',
        'reason' => 'Reason',
        'exam' => 'Exam name',
    ];

    /** Starting point: the templates suggested for DLT approval. */
    public const DEFAULT_TEMPLATES = [
        'fee_due' => ['text' => 'Dear Parent, fee of Rs {#numeric#} for {#alphanumeric#} is pending at {#alphanumeric#}. Please pay at the earliest. -TDS', 'vars' => ['amount', 'student', 'school']],
        'payment' => ['text' => 'Dear Parent, Rs {#numeric#} received for {#alphanumeric#} at {#alphanumeric#}. Thank you. -TDS', 'vars' => ['amount', 'student', 'school']],
        'admission' => ['text' => 'Dear Parent, admission of {#alphanumeric#} is confirmed. Student ID: {#alphanumeric#}. Welcome to {#alphanumeric#} -TDS', 'vars' => ['student', 'student_id', 'school']],
        'absent' => ['text' => 'Dear Parent, {#alphanumeric#} was absent from {#alphanumeric#} on {#alphanumeric#}. -TDS', 'vars' => ['student', 'school', 'date']],
        'holiday' => ['text' => 'Dear Parent, {#alphanumeric#} will remain closed on {#alphanumeric#} on account of {#alphanumeric#}. -TDS', 'vars' => ['school', 'date', 'reason']],
        'ptm' => ['text' => 'Dear Parent, Parent-Teacher Meeting at {#alphanumeric#} is on {#alphanumeric#} at {#alphanumeric#}. Kindly attend. -TDS', 'vars' => ['school', 'date', 'time']],
        'exam' => ['text' => 'Dear Parent, {#alphanumeric#} exams at {#alphanumeric#} will start from {#alphanumeric#}. -TDS', 'vars' => ['exam', 'school', 'date']],
    ];

    /** Fast2SMS is switched on and has a key and a sender ID. */
    public static function ready(): bool
    {
        return P::get('sms_provider') === 'fast2sms' && P::get('fast2sms_api_key') && P::get('sms_sender_id');
    }

    /** @return array<string, array{message_id: string, text: string, vars: array<int, string>}> */
    public static function templates(): array
    {
        $saved = json_decode((string) P::get('sms_templates'), true) ?: [];
        $out = [];
        foreach (self::DEFAULT_TEMPLATES as $type => $def) {
            $t = $saved[$type] ?? [];
            $out[$type] = [
                'message_id' => (string) ($t['message_id'] ?? ''),
                'text' => (string) (($t['text'] ?? '') ?: $def['text']),
                'vars' => array_values(array_filter((array) ($t['vars'] ?? $def['vars']))),
            ];
        }

        return $out;
    }

    public static function template(string $type): ?array
    {
        return self::templates()[$type] ?? null;
    }

    /** The message type can be sent: Fast2SMS is ready and the type has a Message ID. */
    public static function canSend(string $type): bool
    {
        return self::ready() && (self::template($type)['message_id'] ?? '') !== '';
    }

    /** Announcement types the owner has set up. */
    public static function announcementTypes(): array
    {
        return array_values(array_filter(self::ANNOUNCEMENTS, fn ($t) => self::canSend($t)));
    }

    /** @return array<int, array{qty: int, price: float}> packs on sale (price before GST) */
    public static function packs(): array
    {
        $packs = json_decode((string) P::get('sms_packs'), true) ?: [];

        return collect($packs)->map(fn ($p) => ['qty' => (int) ($p['qty'] ?? 0), 'price' => round((float) ($p['price'] ?? 0), 2)])
            ->filter(fn ($p) => $p['qty'] > 0 && $p['price'] > 0)->sortBy('qty')->values()->all();
    }

    /** Values for the template slots, in order, cleaned for the DLT route. */
    public static function slotValues(string $type, array $values): array
    {
        $tpl = self::template($type);
        $slots = self::slots($tpl['text'] ?? '');

        return collect($tpl['vars'] ?? [])->values()->map(function ($key, $i) use ($values, $slots) {
            $v = trim(preg_replace('/\s+/', ' ', str_replace('|', '/', (string) ($values[$key] ?? ''))));
            if (($slots[$i] ?? '') === 'numeric' || $key === 'amount') {
                $v = preg_replace('/\D/', '', $v);
            }

            return mb_substr($v, 0, self::MAX_VALUE);
        })->all();
    }

    /** The message as the parent will read it. */
    public static function render(string $type, array $slotValues): string
    {
        $i = 0;

        return preg_replace_callback('/\{#\w+#\}/', function () use (&$i, $slotValues) {
            return (string) ($slotValues[$i++] ?? '');
        }, self::template($type)['text'] ?? '');
    }

    /** Credits needed: 1 per 160 characters (153 per part for longer messages; 70 / 67 with Hindi letters). */
    public static function parts(string $text): int
    {
        $len = mb_strlen($text);
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $text);
        [$one, $many] = $unicode ? [70, 67] : [160, 153];

        return $len <= $one ? 1 : (int) ceil($len / $many);
    }

    /** @return array<int, string> types of the {#…#} slots, e.g. ['numeric', 'alphanumeric'] */
    public static function slots(string $text): array
    {
        preg_match_all('/\{#(\w+)#\}/', $text, $m);

        return $m[1];
    }

    /** Send one SMS. $to is a mobile number (10 digits or with 91). @return array{status: string, response: ?string} */
    public function send(string $type, string $to, array $slotValues): array
    {
        $tpl = self::template($type);
        $number = substr(preg_replace('/\D/', '', $to), -10);
        if (! self::ready() || ! $tpl || $tpl['message_id'] === '') {
            return ['status' => 'failed', 'response' => 'SMS for "'.(self::TYPES[$type] ?? $type).'" is not set up yet.'];
        }
        if (strlen($number) !== 10) {
            return ['status' => 'failed', 'response' => 'Mobile number is not valid.'];
        }

        try {
            $res = Http::timeout(20)->asForm()->withHeaders(['authorization' => P::get('fast2sms_api_key')])->post(self::ENDPOINT, [
                'route' => 'dlt',
                'sender_id' => P::get('sms_sender_id'),
                'message' => $tpl['message_id'],
                'variables_values' => implode('|', $slotValues),
                'numbers' => $number,
                'flash' => '0',
            ]);
            $body = $res->json() ?? [];
            $ok = $res->successful() && ($body['return'] ?? false) === true;
            $msg = is_array($body['message'] ?? null) ? implode(' ', $body['message']) : (string) ($body['message'] ?? '');

            return ['status' => $ok ? 'sent' : 'failed',
                'response' => mb_substr(($ok ? 'Fast2SMS '.($body['request_id'] ?? '') : 'HTTP '.$res->status()).($msg !== '' ? ': '.$msg : ''), 0, 500)];
        } catch (\Throwable $e) {
            return ['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 500)];
        }
    }

    /** Fast2SMS wallet balance in rupees, or an error message. */
    public function balance(): array
    {
        try {
            $res = Http::timeout(15)->withHeaders(['authorization' => P::get('fast2sms_api_key')])->get(self::WALLET);
            $body = $res->json() ?? [];
            if ($res->successful() && ($body['return'] ?? false) === true) {
                return ['ok' => true, 'wallet' => (float) ($body['wallet'] ?? 0)];
            }

            return ['ok' => false, 'message' => is_array($body['message'] ?? null) ? implode(' ', $body['message']) : (string) ($body['message'] ?? 'HTTP '.$res->status())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    // ---------------------------------------------------------------- credits

    /** Take credits from the school. False when it does not have enough. */
    public static function take(School|int $school, int $credits): bool
    {
        $id = $school instanceof School ? $school->id : $school;

        return $credits <= 0 || DB::table('schools')->where('id', $id)->where('sms_credits', '>=', $credits)->decrement('sms_credits', $credits) > 0;
    }

    public static function refund(School|int $school, int $credits): void
    {
        if ($credits > 0) {
            DB::table('schools')->where('id', $school instanceof School ? $school->id : $school)->increment('sms_credits', $credits);
        }
    }

    public static function credits(School|int $school): int
    {
        return (int) DB::table('schools')->where('id', $school instanceof School ? $school->id : $school)->value('sms_credits');
    }
}
