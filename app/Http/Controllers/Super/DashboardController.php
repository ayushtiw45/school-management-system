<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Subscription;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $now = now();

        return view('super.dashboard', [
            'stats' => [
                'schools' => School::count(),
                'new_month' => School::where('created_at', '>=', $now->copy()->startOfMonth())->count(),
                'locked' => School::whereNull('paid_until')->count(),
                'active' => School::where('paid_until', '>', $now)->count(),
                'expired' => School::where('paid_until', '<=', $now)->count(),
                'on_trial' => School::where('trial_ends_at', '>', $now)->whereNull('plan_id')->count(),
                'paying' => School::where('paid_until', '>', $now)->whereNotNull('plan_id')->count(),
                'autopay' => Subscription::where('status', 'active')->count(),
                'income_month' => \App\Models\PlanPayment::where('status', 'paid')->where('paid_at', '>=', $now->copy()->startOfMonth())->sum('amount') / 100
                    + 0,
                'by_plan' => \App\Models\Plan::ordered()->withCount(['schools' => fn ($q) => $q->where('paid_until', '>', $now)])->get(),
            ],
            'recent' => School::withCount('users')->latest()->take(10)->get(),
            'mrr' => \App\Services\Growth::mrr(),
            'renewals' => \App\Services\Growth::renewalsDue(7),
            'trialsEnding' => \App\Services\Growth::trialsEnding(7),
            'lostTrials' => \App\Services\Growth::lostTrials(30),
            'churned' => \App\Services\Growth::churned(30),
            'revenue' => \App\Services\Growth::revenueByMonth(6),
            'newLeads' => \App\Models\Lead::where('status', 'new')->count(),
            'leadsDue' => \App\Models\Lead::whereNotIn('status', ['won', 'lost'])->whereDate('follow_up', '<=', today())->count(),
        ]);
    }
}
