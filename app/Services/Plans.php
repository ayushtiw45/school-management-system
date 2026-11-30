<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\PlatformSetting as P;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Packages: free month at sign-up (every module), then a one-time payment for 1, 3, 6 or 12 months.
 *  quote()    price with an optional coupon
 *  order()    Razorpay order for the checkout
 *  paid()     payment confirmed (browser or webhook, any order, any number of times) → package period added
 */
class Plans
{
    /** Free days each school gets when a referred school buys its first package. */
    public const REFERRAL_DAYS = 30;

    public function __construct(private Razorpay $razorpay, private Billing $billing) {}

    public static function gstRate(): float
    {
        return max(0, (float) P::get('gst_rate'));
    }

    /** GST on an amount in paise (rounded to the paisa). */
    public static function gst(int $paise): int
    {
        return (int) round($paise * self::gstRate() / 100);
    }

    public static function trialDays(): int
    {
        return max(0, (int) P::get('trial_days'));
    }

    /** Called when a school signs up. */
    public static function startTrial(School $school): void
    {
        $days = self::trialDays();
        if ($days > 0) {
            $school->trial_ends_at = now()->addDays($days);
            $school->extendUntil($school->trial_ends_at);
        }
    }

    public function quote(School $school, Plan $plan, int $months, ?Coupon $coupon): array
    {
        abort_unless(isset(Plan::DURATIONS[$months]), 422, 'Choose 1, 3, 6 or 12 months.');
        $list = $plan->pricePaise($months);
        $base = $coupon ? $coupon->apply($list) : $list;   // coupon comes off the price, GST is added after
        $gst = self::gst($base);
        $extra = (int) ($coupon?->extra_days ?? 0);
        [$from, $to] = $this->period($school, $plan, $months, $extra);

        return ['list' => $list, 'base' => $base, 'gst' => $gst, 'gst_rate' => self::gstRate(), 'amount' => $base + $gst, 'extra_days' => $extra, 'from' => $from, 'to' => $to];
    }

    /**
     * New period: starts after the free trial / the time already paid. When the school changes package, the paid days still left
     * are converted at the price ratio (e.g. 30 days of Basic become ~15 days of Premium).
     */
    public function period(School $school, Plan $plan, int $months, int $extraDays = 0): array
    {
        $anchor = now()->max($school->trial_ends_at ?? now());
        $left = $school->paid_until && $school->paid_until->gt($anchor) ? $anchor->diffInSeconds($school->paid_until) : 0;
        if ($left > 0 && $school->plan && $school->plan_id !== $plan->id && (float) $plan->price_monthly > 0) {
            $left = (int) floor($left * (float) $school->plan->price_monthly / (float) $plan->price_monthly);
        }
        $from = $anchor->copy()->addSeconds((int) $left);

        return [$from, $from->copy()->addMonthsNoOverflow($months)->addDays($extraDays)];
    }

    public function order(School $school, Plan $plan, int $months, ?Coupon $coupon, ?int $userId): PlanPayment
    {
        $q = $this->quote($school, $plan, $months, $coupon);
        $payment = PlanPayment::create(['school_id' => $school->id, 'plan_id' => $plan->id, 'months' => $months, 'list_amount' => $q['list'], 'amount' => $q['amount'],
            'base_amount' => $q['base'], 'gst_rate' => $q['gst_rate'], 'gst_amount' => $q['gst'], 'coupon_id' => $coupon?->id, 'extra_days' => $q['extra_days'], 'user_id' => $userId,
            'buyer_gstin' => $school->gstin, 'buyer_state' => $school->state ?: $school->setting('school_state')]);
        $order = $this->razorpay->createOrder($q['amount'], 'school-'.$school->id.'-pay-'.$payment->id,
            ['school_id' => (string) $school->id, 'school' => mb_substr($school->name, 0, 200), 'plan' => $plan->name, 'months' => (string) $months] + ($coupon ? ['coupon' => $coupon->code] : []));
        $payment->update(['razorpay_order_id' => $order['id']]);

        return $payment;
    }

    /** Price of an SMS pack (pack index from Sms::packs()). */
    public function smsQuote(int $pack): ?array
    {
        $p = Sms::packs()[$pack] ?? null;
        if (! $p) {
            return null;
        }
        $base = (int) round($p['price'] * 100);
        $gst = self::gst($base);

        return ['qty' => $p['qty'], 'base' => $base, 'gst' => $gst, 'gst_rate' => self::gstRate(), 'amount' => $base + $gst];
    }

    public function smsOrder(School $school, int $pack, ?int $userId): PlanPayment
    {
        $q = $this->smsQuote($pack);
        abort_unless($q, 422, 'Choose an SMS pack.');
        $payment = PlanPayment::create(['school_id' => $school->id, 'plan_id' => null, 'months' => 0, 'sms_qty' => $q['qty'], 'list_amount' => $q['base'], 'amount' => $q['amount'],
            'base_amount' => $q['base'], 'gst_rate' => $q['gst_rate'], 'gst_amount' => $q['gst'], 'user_id' => $userId,
            'buyer_gstin' => $school->gstin, 'buyer_state' => $school->state ?: $school->setting('school_state')]);
        $order = $this->razorpay->createOrder($q['amount'], 'school-'.$school->id.'-sms-'.$payment->id,
            ['school_id' => (string) $school->id, 'school' => mb_substr($school->name, 0, 200), 'sms_pack' => (string) $q['qty']]);
        $payment->update(['razorpay_order_id' => $order['id']]);

        return $payment;
    }

    /** Owner adds (or removes, with a negative number) SMS credits by hand. */
    public function giveSms(School $school, int $qty, string $note, ?int $userId): PlanPayment
    {
        return DB::transaction(function () use ($school, $qty, $note, $userId) {
            $p = PlanPayment::create(['school_id' => $school->id, 'plan_id' => null, 'months' => 0, 'sms_qty' => abs($qty), 'list_amount' => 0, 'amount' => 0, 'base_amount' => 0,
                'note' => mb_substr(($qty < 0 ? 'Removed by owner: ' : '').$note, 0, 200), 'user_id' => $userId, 'status' => 'paid', 'paid_at' => now()]);
            $qty < 0
                ? DB::table('schools')->where('id', $school->id)->update(['sms_credits' => DB::raw('CASE WHEN sms_credits > '.abs($qty).' THEN sms_credits - '.abs($qty).' ELSE 0 END')])
                : Sms::refund($school, $qty);

            return $p;
        });
    }

    /** Payment confirmed: add the package period. Safe to call twice (browser + webhook). */
    public function paid(string $orderId, ?string $paymentId): ?PlanPayment
    {
        return DB::transaction(function () use ($orderId, $paymentId) {
            $p = PlanPayment::where('razorpay_order_id', $orderId)->lockForUpdate()->first();
            if (! $p || $p->status === 'paid') {
                return $p;
            }

            return $this->activate($p, $paymentId);
        });
    }

    /** Owner gives a package by hand (cash / bank transfer / free). */
    public function give(School $school, Plan $plan, int $months, string $note, ?int $userId): PlanPayment
    {
        return DB::transaction(function () use ($school, $plan, $months, $note, $userId) {
            $p = PlanPayment::create(['school_id' => $school->id, 'plan_id' => $plan->id, 'months' => $months, 'list_amount' => $plan->pricePaise($months), 'amount' => 0,
                'base_amount' => 0, 'note' => mb_substr($note, 0, 200), 'user_id' => $userId]);

            return $this->activate($p, null);
        });
    }

    private function activate(PlanPayment $p, ?string $paymentId): PlanPayment
    {
        if ($p->isSmsPack()) {
            $p->fill(['status' => 'paid', 'razorpay_payment_id' => $paymentId, 'paid_at' => now()])->save();
            if ($p->amount > 0 && ! $p->invoice_no) {
                $p->update(['invoice_no' => self::nextInvoiceNo()]);
            }
            Sms::refund($p->school_id, (int) $p->sms_qty); // adds the credits

            return $p;
        }

        $school = School::whereKey($p->school_id)->lockForUpdate()->first();
        [$from, $to] = $this->period($school, $p->plan, $p->months, (int) $p->extra_days);
        $p->fill(['status' => 'paid', 'razorpay_payment_id' => $paymentId, 'paid_at' => now(), 'period_from' => $from, 'period_to' => $to])->save();
        if ($p->amount > 0 && ! $p->invoice_no) {
            $p->update(['invoice_no' => self::nextInvoiceNo()]);
        }

        $school->plan_id = $p->plan_id;
        $school->paid_until = $to; // may shorten nothing: $to is always after the old end, or the converted equivalent
        $school->activated_at ??= now();
        $school->save();

        // a live Autopay (old system) is no longer needed once a package is bought
        if ($live = $school->liveSubscription()) {
            try {
                $this->billing->cancel($live);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        // referral: the first paid package gives both schools a free month
        if ($p->amount > 0 && $school->referred_by_school_id && ! $school->referral_rewarded_at) {
            $school->forceFill(['paid_until' => $school->paid_until->copy()->addDays(self::REFERRAL_DAYS), 'referral_rewarded_at' => now()])->save();
            if ($ref = School::whereKey($school->referred_by_school_id)->lockForUpdate()->first()) {
                $ref->forceFill(['paid_until' => ($ref->paid_until && $ref->paid_until->isFuture() ? $ref->paid_until->copy() : now())->addDays(self::REFERRAL_DAYS)])->save();
            }
        }
        if ($p->coupon_id && ! CouponRedemption::where('coupon_id', $p->coupon_id)->where('school_id', $school->id)->exists()) {
            CouponRedemption::create(['coupon_id' => $p->coupon_id, 'school_id' => $school->id, 'plan_payment_id' => $p->id,
                'monthly_before' => $p->list_amount, 'monthly_after' => $p->base_amount, 'extra_days' => $p->extra_days]);
            Coupon::whereKey($p->coupon_id)->increment('used_count');
        }

        return $p;
    }

    /** TDS/2026-27/0001 — numbering restarts every financial year (April). */
    public static function nextInvoiceNo(): string
    {
        $y = now()->month >= 4 ? now()->year : now()->year - 1;
        $base = (P::get('invoice_prefix') ?: 'INV').'/'.$y.'-'.substr((string) ($y + 1), -2).'/';
        $last = PlanPayment::where('invoice_no', 'like', $base.'%')->pluck('invoice_no')->map(fn ($v) => (int) substr($v, strlen($base)))->max() ?? 0;

        return $base.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Can the school add more students / logins? Returns an error message or null. */
    public static function limitReached(School $school, string $what, int $adding = 1): ?string
    {
        $max = $school->limit($what);
        if ($max === null) {
            return null;
        }
        $count = $what === 'students'
            ? \App\Models\Student::withoutGlobalScopes()->where('school_id', $school->id)->whereIn('status', ['pending', 'active'])->count()
            : \App\Models\User::where('school_id', $school->id)->where('is_active', true)->count();
        if ($count + $adding <= $max) {
            return null;
        }

        return "Your {$school->plan->name} package allows ".number_format($max).' '.($what === 'students' ? 'students' : 'logins')
            ." (you have {$count}). Upgrade your package on Plan & Billing to add more.";
    }
}
