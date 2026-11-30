<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use Audited, BelongsToSchool;

    /** @var array<int, string> */
    protected array $auditEvents = ['created', 'updated', 'deleted'];

    public function auditLabel(): string
    {
        return 'Receipt '.$this->receipt_no.' · ₹'.number_format((float) $this->amount, 2).($this->student ? ' · '.$this->student->full_name : '');
    }

    public const METHODS = [
        'cash' => 'Cash',
        'upi' => 'UPI',
        'bank' => 'Bank Transfer',
        'cheque' => 'Cheque',
        'online' => 'Online Gateway',
    ];

    /** set by FeeService::collect when this payment confirmed a pending admission */
    public bool $confirmedAdmission = false;

    protected $fillable = ['school_id',
        'receipt_no', 'student_id', 'payment_date', 'amount', 'method', 'reference_no',
        'bank_name', 'cheque_date', 'remarks', 'received_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'cheque_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
