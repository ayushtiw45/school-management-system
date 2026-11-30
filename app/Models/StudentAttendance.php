<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'];

    public const SHORT = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'leave' => 'LV'];

    protected $fillable = ['school_id', 'student_id', 'section_id', 'date', 'status', 'note', 'marked_by'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /** Present or late counts as attended. */
    public static function attended(string $status): bool
    {
        return in_array($status, ['present', 'late'], true);
    }
}
