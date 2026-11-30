<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class School extends Model
{
    protected $fillable = ['name', 'slug', 'phone', 'email', 'city', 'state', 'gstin'];

    protected function casts(): array
    {
        return [
            'trial_used' => 'boolean',
            'is_blocked' => 'boolean',
            'paid_until' => 'datetime',
            'activated_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'referral_rewarded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (School $s) {
            if (! $s->slug) {
                $base = Str::slug($s->name) ?: 'school';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                    $slug = $base.'-'.$i;
                }
                $s->slug = $slug;
            }
            if (! $s->referral_code) {
                do {
                    $code = strtoupper(Str::random(6));
                } while (static::where('referral_code', $code)->exists());
                $s->referral_code = $code;
            }
        });
    }

    /** Link a new school can sign up with: both get a free month when it buys its first package. */
    public function referralLink(): string
    {
        return route('register', ['ref' => $this->referral_code]);
    }

    public function referredBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(School::class, 'referred_by_school_id');
    }

    /**
     * locked    = never paid (₹1 trial not started) → every function locked
     * active    = paid period running
     * expired   = trial / subscription ended → read-only
     * blocked   = blocked by the platform owner
     */
    public function accessState(): string
    {
        if ($this->is_blocked) {
            return 'blocked';
        }
        if (! $this->paid_until) {
            return 'locked';
        }

        return $this->paid_until->isFuture() ? 'active' : 'expired';
    }

    /** After the school has paid (plan active), the software shows only the school's own name and logo (packages with branding). */
    public function isWhiteLabel(): bool
    {
        return $this->accessState() === 'active' && $this->hasFeature('branding');
    }

    public function plan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function planPayments(): HasMany
    {
        return $this->hasMany(PlanPayment::class)->latest('id');
    }

    /** Free month after sign-up: every module is open. */
    public function onTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    /**
     * The package whose modules and limits apply now. Null = everything open: the free trial before the school has chosen a package.
     * Once a package is bought (or given by the owner) its modules and limits apply at once, even while free days are left.
     */
    public function currentPlan(): ?Plan
    {
        return $this->plan_id ? $this->plan : null;
    }

    public function hasFeature(string $feature): bool
    {
        $plan = $this->currentPlan();

        return ! $plan || $plan->has($feature);
    }

    public function limit(string $what): ?int
    {
        return $this->currentPlan()?->{'max_'.$what};
    }

    /**
     * IDs of the users who may log in under the package's login limit: the oldest admins first, then the other users by age.
     * Null = no limit.
     *
     * @return array<int, int>|null
     */
    public function allowedUserIds(): ?array
    {
        $max = $this->limit('users');
        if ($max === null) {
            return null;
        }

        return $this->users()->where('is_active', true)
            ->when(! $this->hasFeature('all_roles'), fn ($q) => $q->whereIn('role', ['admin', 'accountant']))
            ->when(! $this->hasFeature('transport'), fn ($q) => $q->where('role', '!=', 'transport'))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")->orderBy('id')
            ->limit($max)->pluck('id')->all();
    }

    public function planLabel(): string
    {
        if ($this->onTrial()) {
            return $this->plan ? $this->plan->name.' (free days till '.$this->trial_ends_at->format('d M Y').')' : 'Free trial (all modules)';
        }

        return $this->plan?->name ?? 'No package';
    }

    /** A school setting read directly (works without the tenant being set). */
    /** @var array<string, string|null>|null */
    private ?array $settingCache = null;

    public function setting(string $key): ?string
    {
        $this->settingCache ??= Setting::withoutGlobalScopes()->where('school_id', $this->id)->pluck('value', 'key')->all();

        return $this->settingCache[$key] ?? null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->setting('logo_path');

        return $path ? route('school.logo', ['school' => $this->slug, 'v' => substr(md5($path), 0, 8)]) : null;
    }

    public function displayName(): string
    {
        return $this->setting('school_name') ?: $this->name;
    }

    public function daysLeft(): ?int
    {
        return $this->paid_until && $this->paid_until->isFuture() ? (int) ceil(now()->diffInHours($this->paid_until) / 24) : null;
    }

    /** Extend access (never shortens). */
    public function extendUntil(\DateTimeInterface $until): void
    {
        if (! $this->paid_until || $this->paid_until->lt($until)) {
            $this->paid_until = $until;
        }
        $this->activated_at ??= now();
        $this->save();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->latest('id');
    }

    public function liveSubscription(): ?Subscription
    {
        return $this->subscriptions()->whereIn('status', ['authenticated', 'active', 'pending'])->first();
    }
}
