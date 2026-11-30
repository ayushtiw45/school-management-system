<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent's online payment through the school's own Razorpay account. */
class OnlineFeePayment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'razorpay_order_id', 'razorpay_payment_id', 'amount', 'lines', 'status', 'payment_id', 'note'];

    protected function casts(): array
    {
        return ['lines' => 'array'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
