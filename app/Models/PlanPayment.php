<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanPayment extends Model
{
    protected $fillable = ['school_id', 'plan_id', 'months', 'list_amount', 'amount', 'coupon_id', 'extra_days', 'razorpay_order_id', 'razorpay_payment_id',
        'status', 'period_from', 'period_to', 'paid_at', 'note', 'user_id', 'base_amount', 'gst_rate', 'gst_amount', 'invoice_no', 'buyer_gstin', 'buyer_state'];

    protected function casts(): array
    {
        return ['period_from' => 'datetime', 'period_to' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** Same state as the seller → CGST + SGST, otherwise IGST. */
    public function intraState(): bool
    {
        return strcasecmp(trim((string) $this->buyer_state), trim((string) PlatformSetting::get('company_state'))) === 0;
    }

    public function durationLabel(): string
    {
        return Plan::DURATIONS[$this->months] ?? $this->months.' months';
    }
}
