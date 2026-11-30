<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change made by someone: kept for a year. Never edited. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = ['created' => 'Added', 'updated' => 'Changed', 'deleted' => 'Deleted'];

    /** Shown in the log instead of the class name. */
    public const SUBJECTS = [
        'Payment' => 'Fee receipt', 'StudentFee' => 'Student fee', 'FeeStructure' => 'Fee structure', 'FeeHead' => 'Fee category',
        'Student' => 'Student', 'Expense' => 'Expense', 'User' => 'Login', 'Payroll' => 'Salary', 'Employee' => 'Staff', 'ExamMark' => 'Exam marks',
    ];

    /** Fields never written to the log. */
    private const IGNORE = ['updated_at', 'created_at', 'remember_token', 'school_id', 'id'];

    protected $fillable = ['school_id', 'user_id', 'action', 'subject_type', 'subject_id', 'label', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function subjectLabel(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? $this->subject_type;
    }

    /** Write the log entry for a model event. Never breaks the action itself. */
    public static function record(Model $model, string $action): void
    {
        try {
            $changes = null;
            if ($action === 'updated') {
                $changes = [];
                foreach (array_diff_key($model->getChanges(), array_flip(self::IGNORE)) as $k => $new) {
                    $changes[$k] = $k === 'password' ? ['(old)', '(changed)'] : [self::short($model->getOriginal($k)), self::short($new)];
                }
                if (! $changes) {
                    return;
                }
            } elseif ($action === 'deleted') {
                $changes = collect($model->getAttributes())->except([...self::IGNORE, 'password'])->map(fn ($v) => self::short($v))->all();
            }

            static::create([
                'school_id' => $model->getAttribute('school_id') ?? Tenant::id(),
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => class_basename($model),
                'subject_id' => $model->getKey(),
                'label' => mb_substr(method_exists($model, 'auditLabel') ? $model->auditLabel() : class_basename($model).' #'.$model->getKey(), 0, 190),
                'changes' => $changes,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function short($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        $v = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);

        return mb_strlen($v) > 120 ? mb_substr($v, 0, 117).'…' : $v;
    }
}
