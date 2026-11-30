<?php

namespace App\Console\Commands;

use App\Models\PlatformSetting;
use App\Models\School;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Emails each school 7, 3 and 1 day(s) before its package ends (once per step). The software also shows a banner. */
class RemindRenewals extends Command
{
    public const STEPS = [7, 3, 1];

    protected $signature = 'schools:remind-renewals';

    protected $description = 'Email schools whose package ends in 7, 3 or 1 day(s)';

    public function handle(): int
    {
        $sent = 0;
        $company = PlatformSetting::get('company_name');
        $phone = PlatformSetting::get('contact_phone');
        foreach (School::with('plan')->whereNotNull('plan_id')->where('is_blocked', false)->whereBetween('paid_until', [now(), now()->addDays(8)])->get() as $s) {
            $days = (int) now()->startOfDay()->diffInDays($s->paid_until->copy()->startOfDay());
            $step = collect(self::STEPS)->first(fn ($d) => $days <= $d && $days > (self::STEPS[array_search($d, self::STEPS) + 1] ?? 0));
            $mark = $s->paid_until->toDateString().':'.$step;
            if (! $step || $s->renewal_reminded === $mark) {
                continue;
            }
            $to = collect([$s->email])->merge(User::where('school_id', $s->id)->where('role', 'admin')->where('is_active', true)->pluck('email'))->filter()->unique()->values()->all();
            if ($to) {
                try {
                    Mail::raw("Dear {$s->name},\n\nYour {$s->plan?->name} package of {$company} ends on ".$s->paid_until->format('d M Y')." ({$days} day(s) left).\n\n"
                        ."To keep using the software without interruption, renew it from Plan & Billing: ".route('billing')."\n\n"
                        ."After the end date the software becomes read-only until a package is bought. Your data stays safe.\n\n"
                        ."Need help? Call or WhatsApp us: {$phone}\n\nThank you,\n{$company}",
                        fn ($m) => $m->to($to)->subject("Your package ends in {$days} day(s) · {$company}"));
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);

                    continue;
                }
            }
            $s->forceFill(['renewal_reminded' => $mark])->save();
        }
        $this->info("{$sent} renewal reminder(s) sent.");

        return self::SUCCESS;
    }
}
