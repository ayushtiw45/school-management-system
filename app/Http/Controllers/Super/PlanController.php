<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanPayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Owner edits the three packages: names, prices, limits and modules. */
class PlanController extends Controller
{
    public function index()
    {
        return view('super.plans', [
            'plans' => Plan::ordered()->withCount('schools')->get(),
            'payments' => PlanPayment::with(['school', 'plan', 'coupon'])->where('status', 'paid')->latest('paid_at')->limit(40)->get(),
            'revenueMonth' => PlanPayment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount') / 100,
            'gstMonth' => PlanPayment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('gst_amount') / 100,
        ]);
    }

    public function invoice(PlanPayment $payment)
    {
        abort_unless($payment->invoice_no, 404);

        return view('invoice', ['p' => $payment->load(['plan', 'school', 'coupon'])]);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'], 'tagline' => ['nullable', 'string', 'max:150'],
            'price_monthly' => ['required', 'numeric', 'min:1', 'max:100000'], 'price_yearly' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'max_students' => ['nullable', 'integer', 'min:1'], 'max_users' => ['nullable', 'integer', 'min:1'],
            'features' => ['nullable', 'array'], 'features.*' => [Rule::in(array_keys(Plan::FEATURES))],
        ]);
        $data['features'] = array_values($data['features'] ?? []);
        $data['is_popular'] = $request->boolean('is_popular');
        $data['is_active'] = $request->boolean('is_active');
        if ($data['is_popular']) {
            Plan::whereKeyNot($plan->id)->update(['is_popular' => false]);
        }
        $plan->update($data);

        return back()->with('success', "{$plan->name} package saved. New prices apply to new payments; time already paid is not changed.");
    }
}
