<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpQuestion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['school_id', 'user_id', 'question', 'answer', 'source', 'page', 'input_tokens', 'output_tokens', 'helpful'];

    protected function casts(): array
    {
        return ['helpful' => 'boolean', 'created_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
