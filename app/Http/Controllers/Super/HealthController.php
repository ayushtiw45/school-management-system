<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting as P;
use App\Services\Backup;
use App\Services\Sms;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Owner panel → Health & Backups: is the live site set up correctly, and the safety copies. */
class HealthController extends Controller
{
    public function index()
    {
        return view('super.health', [
            'checks' => $this->checks(),
            'backups' => Backup::list(),
            'lastBackup' => Backup::last(),
            'cron' => 'cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1',
            'artisan' => base_path('artisan'),
            'webhook' => route('razorpay.webhook'),
        ]);
    }

    public function backupNow(Backup $backup)
    {
        try {
            $r = $backup->run(true);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }

        return back()->with('success', 'Backup made: '.($r['database'] ?? 'database skipped').($r['files'] ? ' and '.$r['files'] : '').'.');
    }

    /** @return array<int, array{group: string, status: string, title: string, detail: string, fix: ?string}> */
    private function checks(): array
    {
        $c = [];
        $add = function (string $group, bool|string $ok, string $title, string $detail, ?string $fix = null) use (&$c) {
            $c[] = ['group' => $group, 'status' => $ok === true ? 'ok' : ($ok === false ? 'fail' : $ok), 'title' => $title, 'detail' => $detail, 'fix' => $ok === true ? null : $fix];
        };

        // server
        $add('Server', ! config('app.debug'), 'Error details hidden', config('app.debug') ? 'APP_DEBUG is on: visitors can see technical error pages.' : 'APP_DEBUG is off.', 'In the .env file set APP_DEBUG=false.');
        $add('Server', app()->environment('production') ? true : 'warn', 'Live mode', 'APP_ENV = '.app()->environment().'.', 'In the .env file set APP_ENV=production.');
        $https = str_starts_with((string) config('app.url'), 'https://');
        $add('Server', $https, 'Secure address (https)', 'APP_URL = '.config('app.url'), 'Switch on SSL in hPanel → Security → SSL, then set APP_URL=https://… in .env.');
        $add('Server', version_compare(PHP_VERSION, '8.3.0', '>=') , 'PHP version', 'PHP '.PHP_VERSION.' (8.3 or newer needed).', 'hPanel → Advanced → PHP Configuration → choose PHP 8.3.');
        $add('Server', is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'Folders can be written', 'storage/ and bootstrap/cache/ must be writable.', 'Set folder permission 755 for storage and bootstrap/cache in File Manager.');
        $free = @disk_free_space(base_path());
        if ($free !== false) {
            $add('Server', $free > 500 * 1048576 ? true : 'warn', 'Free disk space', number_format($free / 1073741824, 1).' GB free.', 'Delete old backups below or upgrade the hosting plan.');
        }

        $add('Server', auth()->user()?->two_factor_confirmed_at ? true : 'warn', 'Two-step login for the owner', auth()->user()?->two_factor_confirmed_at ? 'On.' : 'Off: a stolen password would open every school.', 'Owner panel → Security → Set up two-step login.');

        // automatic jobs
        $beat = Cache::get('scheduler:last_run');
        $cronOk = $beat && now()->diffInMinutes(\Carbon\Carbon::parse($beat)) <= 5;
        $add('Automatic jobs', $cronOk, 'Cron job running', $beat ? 'Last run '.\Carbon\Carbon::parse($beat)->diffForHumans().'.' : 'Never ran.', 'Add the cron job shown below in hPanel → Advanced → Cron Jobs (every minute). Without it SMS, reminders and backups do not run.');
        if (config('queue.default') === 'database' && Schema::hasTable('jobs')) {
            $stuck = DB::table('jobs')->where('created_at', '<', now()->subMinutes(10)->timestamp)->count();
            $add('Automatic jobs', $stuck === 0, 'Messages are being sent', $stuck ? "{$stuck} message(s) waiting more than 10 minutes." : 'No messages waiting.', 'This happens when the cron job is not running.');
        }
        $last = Backup::last();
        $add('Automatic jobs', $last && $last->gt(now()->subHours(26)), 'Daily backup', $last ? 'Last backup '.$last->diffForHumans().'.' : 'No daily backup yet.', 'Backups run at night through the cron job. Click "Backup now" to make one today.');

        // payments
        $key = (string) P::get('razorpay_key_id');
        $add('Payments', $key !== '' && P::get('razorpay_key_secret') ? true : false, 'Razorpay keys saved', $key ? 'Key ID '.substr($key, 0, 12).'…' : 'No keys yet: schools cannot pay online.', 'Owner panel → Settings → Razorpay.');
        $add('Payments', str_starts_with($key, 'rzp_live_') ? true : 'warn', 'Razorpay live mode', str_starts_with($key, 'rzp_test_') ? 'Test keys: no real money is collected.' : ($key ? 'Live keys.' : 'No keys.'), 'Use the live keys from Razorpay Dashboard → Settings → API Keys (Live mode).');
        $add('Payments', (bool) P::get('razorpay_webhook_secret'), 'Razorpay webhook', 'Confirms payments even if the school closes the page after paying.', 'Razorpay Dashboard → Settings → Webhooks → add the URL shown below with events order.paid and payment.captured, then save the secret in Owner panel → Settings.');
        $add('Payments', P::get('company_gstin') ? true : 'warn', 'GSTIN on invoices', P::get('company_gstin') ? 'GSTIN '.P::get('company_gstin') : 'Invoices show no GSTIN.', 'Owner panel → Settings → Your GSTIN.');

        // messages & contact
        $add('Messages', Sms::ready() ? true : 'warn', 'SMS service', Sms::ready() ? 'Fast2SMS is on.' : 'SMS is off: schools cannot send SMS.', 'Owner panel → SMS (after DLT approval).');
        $mail = config('mail.default');
        $add('Messages', ! in_array($mail, ['log', 'array'], true) ? true : 'warn', 'Email for password reset', 'Mailer: '.$mail.'.', 'Create an email in hPanel → Emails and put its SMTP details (MAIL_*) in .env so "Forgot password" emails go out.');
        $add('Messages', P::get('contact_phone') && P::get('contact_email') ? true : 'warn', 'Your contact details', 'Shown on the website, Catalog and invoices.', 'Owner panel → Settings → Company & contact.');

        return $c;
    }
}
