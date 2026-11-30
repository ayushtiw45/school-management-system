<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A package schools can buy (Basic / Standard / Premium). Edited by the owner. */
class Plan extends Model
{
    /** Modules that depend on the package. Everything else (admissions, students, fees, receipts, expenses, basic reports, import/export) is in every package. */
    public const FEATURES = [
        'reception' => 'Reception: enquiries, follow-ups & daily report',
        'staff' => 'Staff & teachers: attendance, leave, timetable, payroll',
        'transport' => 'Transport: buses, routes, fuel, maintenance & profit',
        'exams' => 'Exams, marks, report cards & admit cards',
        'parent_portal' => 'Parent portal with online fee payment',
        'all_roles' => 'Principal & reception logins',
        'all_reports' => 'All reports in Excel & PDF',
        'branding' => 'Your school name & logo (no TDS branding)',
        'priority_support' => 'Priority support on WhatsApp & call',
    ];

    /** Shown in every package. */
    public const CORE = ['Admissions & online admission form', 'Student records, ID cards, promotion, TC', 'Fee structure, fee collection & receipts',
        'Pending fees & free WhatsApp reminders', 'SMS to parents with SMS packs (bought separately)', 'Expenses', 'Fee collection reports', 'Excel import & export'];

    public const DURATIONS = [1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '1 year'];

    protected $fillable = ['code', 'name', 'tagline', 'price_monthly', 'price_yearly', 'max_students', 'max_users', 'features', 'sort_order', 'is_popular', 'is_active'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_popular' => 'boolean', 'is_active' => 'boolean', 'price_monthly' => 'decimal:2', 'price_yearly' => 'decimal:2'];
    }

    public function schools(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(School::class);
    }

    public static function ordered()
    {
        return static::orderBy('sort_order')->orderBy('price_monthly');
    }

    public function has(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    /** Price in paise for a number of months (12 months = yearly price). */
    public function pricePaise(int $months): int
    {
        return $months === 12 ? (int) round((float) $this->price_yearly * 100) : (int) round((float) $this->price_monthly * 100 * $months);
    }

    public function yearlySaving(): float
    {
        return max(0, (float) $this->price_monthly * 12 - (float) $this->price_yearly);
    }

    public function limitLabel(?int $n, string $unit): string
    {
        return $n === null ? 'Unlimited '.$unit : 'Up to '.number_format($n).' '.$unit;
    }
}
