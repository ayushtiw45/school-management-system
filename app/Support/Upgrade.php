<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\School;

/** What a locked module offers and which package unlocks it (for the "Unlock" pop-up and the locked page). */
class Upgrade
{
    /** feature => [icon, title, what it gives] */
    public const INFO = [
        'reception' => ['bi-telephone-forward', 'Reception & Enquiries', ['Admission enquiries with follow-up reminders', 'Daily report of visitors and calls', 'Enquiry → fee payment → admission in one flow', 'Reception login for your front desk']],
        'staff' => ['bi-person-workspace', 'Staff & Teachers', ['Staff and teacher profiles with documents and ID cards', 'Daily attendance and leave with balances', 'Timetable and substitute teachers', 'Payroll with salary slips, advances and loss of pay']],
        'transport' => ['bi-bus-front', 'Transport', ['Buses, routes, stops, drivers and conductors', 'Students on each bus with transport fee', 'Fuel, service and repair records with insurance / PUC reminders', 'Profit and loss of every bus and route']],
        'exams' => ['bi-journal-check', 'Exams & Report Cards', ['Exams with subjects, max and pass marks for every class', 'Quick marks entry for a whole section', 'Results with total, percentage, grade and rank', 'Printed report cards and admit cards with your logo']],
        'parent_portal' => ['bi-phone', 'Parent Portal & Online Fees', ['Parents see fees, receipts, attendance and results on their phone', 'Parents pay fees online by UPI, card or net banking', 'Money goes straight into your own Razorpay account', 'Receipt is made automatically, no counter work']],
        'all_roles' => ['bi-people', 'Principal & Reception logins', ['Principal login: sees everything, changes nothing in accounts', 'Reception login for enquiries and admissions', 'Transport manager login (Premium)']],
        'all_reports' => ['bi-bar-chart-line', 'All reports', ['Class-wise, student-wise and discount reports', 'Collection summaries and expense reports', 'Download every report in Excel and PDF']],
        'branding' => ['bi-patch-check', 'Your school branding', ['Your school name and logo everywhere', 'No "TDS School" name on receipts and forms']],
        'users' => ['bi-person-plus', 'More logins', ['Give every staff member their own login', 'Each login sees only the screens of its role']],
    ];

    /** Cheapest active package that has the feature (or the next bigger login limit). */
    public static function planFor(string $feature, ?School $school = null): ?Plan
    {
        $plans = Plan::ordered()->where('is_active', true)->get();
        if ($feature === 'users') {
            $now = $school?->limit('users');

            return $plans->first(fn ($p) => $p->max_users === null || ($now !== null && $p->max_users > $now));
        }

        return $plans->first(fn ($p) => $p->has($feature));
    }

    /** Everything the pop-up needs, for every feature, keyed by feature. */
    public static function all(?School $school): array
    {
        $out = [];
        foreach (self::INFO as $feature => [$icon, $title, $points]) {
            $plan = self::planFor($feature, $school);
            $out[$feature] = [
                'icon' => $icon,
                'title' => $title,
                'points' => $points,
                'plan' => $plan?->name,
                'plan_code' => $plan?->code,
                'price' => $plan ? number_format((float) $plan->price_monthly) : null,
                'users' => $plan ? ($plan->max_users === null ? 'Unlimited logins' : $plan->max_users.' logins') : null,
                'current' => $school?->plan?->name,
            ];
        }

        return $out;
    }
}
