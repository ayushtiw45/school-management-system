<?php

namespace App\Services;

use App\Models\PlanPayment;
use App\Models\School;
use Illuminate\Support\Collection;

/** Business numbers for the owner: monthly recurring revenue, renewals, trials to call and schools that left. */
class Growth
{
    /** Monthly value of every paying school (₹), from its last package payment before GST. */
    public static function mrr(): float
    {
        $paying = School::with('plan')->where('paid_until', '>', now())->whereNotNull('plan_id')->get();
        $last = PlanPayment::whereNull('sms_qty')->where('status', 'paid')->where('amount', '>', 0)->where('months', '>', 0)
            ->whereIn('school_id', $paying->pluck('id'))->orderBy('id')->get()->keyBy('school_id'); // keyBy keeps the latest

        return round($paying->sum(fn ($s) => isset($last[$s->id]) ? $last[$s->id]->base_amount / 100 / max(1, $last[$s->id]->months) : (float) ($s->plan?->price_monthly ?? 0)), 2);
    }

    /** Paying schools whose package ends in the next $days days. */
    public static function renewalsDue(int $days = 7): Collection
    {
        return School::with('plan')->whereNotNull('plan_id')->whereBetween('paid_until', [now(), now()->addDays($days)->endOfDay()])->orderBy('paid_until')->get();
    }

    /** Free-trial schools without a package whose trial ends soon (call them). */
    public static function trialsEnding(int $days = 7): Collection
    {
        return School::whereNull('plan_id')->whereBetween('trial_ends_at', [now(), now()->addDays($days)->endOfDay()])->orderBy('trial_ends_at')->get();
    }

    /** Trials that ended in the last $days days without buying. */
    public static function lostTrials(int $days = 30): Collection
    {
        return School::whereNull('plan_id')->whereBetween('trial_ends_at', [now()->subDays($days), now()])->orderByDesc('trial_ends_at')->get();
    }

    /** Paying schools whose package ended in the last $days days and was not renewed. */
    public static function churned(int $days = 30): Collection
    {
        return School::with('plan')->whereNotNull('plan_id')->whereBetween('paid_until', [now()->subDays($days), now()])->orderByDesc('paid_until')->get();
    }

    /** Package + SMS income (before GST) for the last $months months, oldest first. @return array<string, float> */
    public static function revenueByMonth(int $months = 6): array
    {
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $out[$m->format('M Y')] = PlanPayment::where('status', 'paid')->whereBetween('paid_at', [$m->copy(), $m->copy()->endOfMonth()])->sum('base_amount') / 100;
        }

        return $out;
    }

    public static function whatsapp(?string $phone, string $text): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        $d = strlen($d) === 10 ? '91'.$d : $d;

        return strlen($d) >= 11 ? 'https://wa.me/'.$d.'?text='.rawurlencode($text) : null;
    }
}
