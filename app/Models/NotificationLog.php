<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    use BelongsToSchool;

    public const TYPES = [
        'fee_due' => 'Fee Due Reminder',
        'payment' => 'Payment Confirmation',
        'admission' => 'Admission Confirmation',
        'absent' => 'Absent Alert',
        'announcement' => 'Announcement',
    ];

    protected $fillable = ['school_id', 'student_id', 'channel', 'type', 'recipient', 'message', 'status', 'response', 'sent_by', 'sms_vars', 'credits'];

    protected function casts(): array
    {
        return ['sms_vars' => 'array', 'credits' => 'integer'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
