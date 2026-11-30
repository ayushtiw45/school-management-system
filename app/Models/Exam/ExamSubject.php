<?php

namespace App\Models\Exam;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Hr\Subject;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'exam_id', 'school_class_id', 'subject_id', 'max_marks', 'pass_marks', 'exam_date', 'exam_time', 'sort'];

    protected function casts(): array
    {
        return ['exam_date' => 'date', 'max_marks' => 'decimal:2', 'pass_marks' => 'decimal:2'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
}
