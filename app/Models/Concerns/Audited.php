<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Writes changes and deletions to the audit log (who, when, old → new).
 * A model can set `protected array $auditEvents = ['created', 'updated', 'deleted'];` to also log new rows.
 */
trait Audited
{
    protected static function bootAudited(): void
    {
        static::created(function ($m) {
            if (in_array('created', $m->auditEvents ?? ['updated', 'deleted'], true)) {
                AuditLog::record($m, 'created');
            }
        });
        static::updated(fn ($m) => AuditLog::record($m, 'updated'));
        static::deleted(fn ($m) => AuditLog::record($m, 'deleted'));
    }
}
