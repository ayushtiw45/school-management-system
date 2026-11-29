<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Services\Billing;
use App\Services\Plans;
use App\Services\Razorpay;
use App\Services\Sms;
use App\Support\Tenant;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function show(Billing $billing)
    {
        $school = Tenant::school();

        return view('billing', [
            'school' => $school,
            'state' => $school->accessState(),
            'plans' => Plan::ordered()->where('is_active', true)->get(),
            'payments' => $school->planPayments()->with(['plan', 'coupon'])->where('status', 'paid')->get(),
            'live' => $school->liveSubscription(),
            'subscriptions' => $school->subscriptions()->where('status', '!=', 'created')->get(),
            'ready' => $billing->ready(),
            'students' => \App\Models\Student::whereIn('status', ['pending', 'active'])->count(),
            'users' => $school->users()->where('is_active', true)->count(),
            'whatsapp' => preg_replace('/\D/', '', (string) PlatformSetting::get('contact_whatsapp')),
            'smsReady' => Sms::ready(),
            'smsPacks' => Sms::packs(),
            'smsCredits' => Sms::credits($school),
            'smsUsedMonth' => \App\Models\NotificationLog::where('created_at', '>=', now()->startOfMonth())->where('status', 'sent')->sum('credits'),
            'gstRate' => Plans::gstRate(),
        ]);
    }

    /** Price for a package + duration (+ coupon), for the billing page. */
    public function quote(Request $request, Plans $plans, Billing $billing)
    {
        abort_unless($request->user()->isAdmin(), 403);
        [$plan, $months, $coupon, $error] = $this->choice($request, $billing);
        if ($error) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }
        $q = $plans->quote(Tenant::school(), $plan, $months, $coupon);

        return response()->json(['ok' => true, 'amount' => $q['amount'] / 100, 'list' => $q['list'] / 100, 'base' => $q['base'] / 100, 'gst' => $q['gst'] / 100, 'gst_rate' => $q['gst_rate'] + 0,
            'from' => $q['from']->format('d M Y'), 'to' => $q['to']->format('d M Y'),
            'coupon' => $coupon?->code, 'message' => $coupon ? 'Coupon '.$coupon->code.' applied: '.$coupon->label().'.' : null]);
    }

    /** Razorpay order for the checkout. */
    public function order(Request $request, Plans $plans, Billing $billing, Razorpay $razorpay)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the school admin can buy a package.');
        if (! $billing->ready()) {
            return response()->json(['message' => 'Online payment is not available right now. Please contact us.'], 503);
        }
        [$plan, $months, $coupon, $error] = $this->choice($request, $billing);
        if ($error) {
            return response()->json(['message' => $error], 422);
        }
        $school = Tenant::school();
        $gstin = strtoupper(trim((string) $request->input('gstin')));
        if ($gstin !== '' && ! preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/', $gstin)) {
            return response()->json(['message' => 'GSTIN looks wrong (15 characters, e.g. 09ABCDE1234F1Z5). Leave it empty if the school has no GSTIN.'], 422);
        }
        $school->forceFill(['gstin' => $gstin ?: null])->save();
        try {
            $p = $plans->order($school, $plan, $months, $coupon, $request->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not start the payment. Please try again in a minute.'], 502);
        }
        $user = $request->user();

        return response()->json([
            'key' => $razorpay->keyId(), 'order_id' => $p->razorpay_order_id, 'amount' => $p->amount, 'currency' => 'INR',
            'name' => PlatformSetting::get('company_name'),
            'description' => $plan->name.' package · '.Plan::DURATIONS[$months].($p->gst_amount ? ' · incl. '.($p->gst_rate + 0).'% GST' : '').($coupon ? ' · coupon '.$coupon->code : ''),
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $school->phone ?: $user->phone],
        ]);
    }

    /** Razorpay order for an SMS pack. */
    public function smsOrder(Request $request, Plans $plans, Billing $billing, Razorpay $razorpay)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only the school admin can buy SMS packs.');
        if (! $billing->ready() || ! Sms::ready()) {
            return response()->json(['message' => 'SMS packs are not on sale right now. Please contact us.'], 503);
        }
        $pack = (int) $request->input('pack');
        if (! $plans->smsQuote($pack)) {
            return response()->json(['message' => 'Choose an SMS pack.'], 422);
        }
        $school = Tenant::school();
        try {
            $p = $plans->smsOrder($school, $pack, $request->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not start the payment. Please try again in a minute.'], 502);
        }
        $user = $request->user();

        return response()->json([
            'key' => $razorpay->keyId(), 'order_id' => $p->razorpay_order_id, 'amount' => $p->amount, 'currency' => 'INR',
            'name' => PlatformSetting::get('company_name'),
            'description' => 'SMS pack · '.number_format($p->sms_qty).' SMS'.($p->gst_amount ? ' · incl. '.($p->gst_rate + 0).'% GST' : ''),
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $school->phone ?: $user->phone],
        ]);
    }

    public function verifyOrder(Request $request, Razorpay $razorpay, Plans $plans)
    {
        $data = $request->validate(['razorpay_payment_id' => ['required', 'string'], 'razorpay_order_id' => ['required', 'string'], 'razorpay_signature' => ['required', 'string']]);
        $p = PlanPayment::where('razorpay_order_id', $data['razorpay_order_id'])->where('school_id', Tenant::id())->firstOrFail();
        if (! $razorpay->validPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return redirect()->route('billing')->with('error', 'Payment could not be verified. If money was deducted, contact us with your payment ID.');
        }
        $p = $plans->paid($p->razorpay_order_id, $data['razorpay_payment_id']);
        if ($p->isSmsPack()) {
            return redirect()->route('billing')->with('success', 'Payment successful! '.number_format($p->sms_qty).' SMS credits added. You now have '.number_format(Sms::credits($p->school_id)).' credits.');
        }

        return redirect()->route('dashboard')->with('success', 'Payment successful! '.$p->plan->name.' package is active till '.$p->period_to->format('d M Y').'.');
    }

    /** Tax invoice of a package payment. */
    public function invoice(PlanPayment $payment)
    {
        abort_unless($payment->school_id === Tenant::id() && $payment->status === 'paid' && $payment->invoice_no, 404);

        return view('invoice', ['p' => $payment->load(['plan', 'school', 'coupon'])]);
    }

    public function cancel(Request $request, Subscription $subscription, Billing $billing)
    {
        abort_unless($request->user()->isAdmin() && $subscription->school_id === Tenant::id(), 404);
        try {
            $billing->cancel($subscription);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Could not cancel right now. Please try again or contact us.');
        }

        return back()->with('success', 'Autopay cancelled. The software keeps working until the paid period ends.');
    }

    /** Razorpay webhook: package payments, plus old Autopay subscriptions that are still running. */
    public function webhook(Request $request, Razorpay $razorpay, Billing $billing, Plans $plans)
    {
        if (! $razorpay->validWebhookSignature($request->getContent(), $request->header('X-Razorpay-Signature'))) {
            return response('invalid signature', 400);
        }
        $event = (string) $request->input('event');

        if ($event === 'order.paid' || $event === 'payment.captured') {
            $orderId = $request->input('payload.order.entity.id') ?? $request->input('payload.payment.entity.order_id');
            if ($orderId) {
                $plans->paid((string) $orderId, $request->input('payload.payment.entity.id'));
            }

            return response('ok');
        }

        $sub = $request->input('payload.subscription.entity', []);
        if (str_starts_with($event, 'subscription.') && ! empty($sub['id'])) {
            match ($event) {
                'subscription.authenticated' => $billing->authenticated($sub['id']),
                'subscription.charged' => $billing->charged($sub['id'], $sub['current_end'] ?? null),
                default => $billing->statusChanged($sub['id'], (string) ($sub['status'] ?? '')),
            };
        }

        return response('ok');
    }

    private function choice(Request $request, Billing $billing): array
    {
        $plan = Plan::where('is_active', true)->find($request->input('plan_id'));
        $months = (int) $request->input('months');
        if (! $plan) {
            return [null, 0, null, 'Choose a package.'];
        }
        if (! isset(Plan::DURATIONS[$months])) {
            return [null, 0, null, 'Choose 1, 3, 6 or 12 months.'];
        }
        $school = Tenant::school();
        if ($msg = $this->downgradeProblem($school, $plan)) {
            return [null, 0, null, $msg];
        }
        try {
            $coupon = $billing->coupon($request->input('coupon'), $school);
        } catch (\RuntimeException $e) {
            return [null, 0, null, $e->getMessage()];
        }

        return [$plan, $months, $coupon, null];
    }

    /** A smaller package must fit the school's students and logins. */
    private function downgradeProblem($school, Plan $plan): ?string
    {
        $students = \App\Models\Student::whereIn('status', ['pending', 'active'])->count();
        $users = $school->users()->where('is_active', true)->count();
        if ($plan->max_students !== null && $students > $plan->max_students) {
            return "{$plan->name} allows ".number_format($plan->max_students)." students but your school has {$students}. Choose a bigger package.";
        }
        if ($plan->max_users !== null && $users > $plan->max_users) {
            return "{$plan->name} allows {$plan->max_users} logins but your school has {$users} active logins. Switch some off in Users & Roles, or choose a bigger package.";
        }

        return null;
    }
}
