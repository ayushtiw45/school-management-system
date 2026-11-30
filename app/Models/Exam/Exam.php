<?php

namespace App\Models\Exam;

use App\Models\AcademicSession;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_session_id', 'name', 'start_date', 'end_date', 'published'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'published' => 'boolean'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class)->orderBy('sort')->orderBy('id');
    }

    public function dateLabel(): string
    {
        if (! $this->start_date) {
            return '';
        }

        return $this->start_date->format('d M').($this->end_date && ! $this->end_date->eq($this->start_date) ? ' – '.$this->end_date->format('d M Y') : ' '.$this->start_date->format('Y'));
    }
}
