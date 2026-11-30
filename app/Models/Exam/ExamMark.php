<?php

namespace App\Models\Exam;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToSchool;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamMark extends Model
{
    use Audited, BelongsToSchool;

    protected $fillable = ['school_id', 'exam_subject_id', 'student_id', 'marks', 'absent', 'entered_by'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'absent' => 'boolean'];
    }

    public function auditLabel(): string
    {
        $es = $this->examSubject;

        return 'Marks · '.($this->student?->full_name ?? 'student').' · '.($es?->subject?->name ?? 'subject').' · '.($es?->exam?->name ?? 'exam');
    }

    public function examSubject(): BelongsTo
    {
        return $this->belongsTo(ExamSubject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
