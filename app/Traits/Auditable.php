<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

/**
 * Trait untuk model yang ingin mencatat perubahan ke audit_logs.
 *
 * Contoh penggunaan:
 *   use Auditable;
 *   protected static function booted(): void
 *   {
 *       static::saving(fn ($model) => $model->auditUpdate());
 *       static::deleted(fn ($model) => $model->auditDelete());
 *       static::restored(fn ($model) => $model->auditRestore());
 *   }
 */
trait Auditable
{
    /**
     * Nama event untuk operasi update.
     */
    protected string $auditUpdateEvent = 'updated';

    /**
     * Nama event untuk operasi delete.
     */
    protected string $auditDeleteEvent = 'deleted';

    /**
     * Nama event untuk operasi restore.
     */
    protected string $auditRestoreEvent = 'restored';

    /**
     * Kolom yang diabaikan saat mencatat perubahan (mis. password, timestamps).
     *
     * @return array<int, string>
     */
    protected function auditIgnoreColumns(): array
    {
        return ['created_at', 'updated_at', 'deleted_at', 'remember_token'];
    }

    /**
     * Catat perubahan sebelum model disimpan.
     */
    protected function auditUpdate(): void
    {
        if (! $this->exists) {
            return; // create, bukan update
        }

        $original = $this->getOriginal();
        $current = $this->getAttributes();

        $oldValues = [];
        $newValues = [];

        foreach ($current as $key => $value) {
            if (in_array($key, $this->auditIgnoreColumns(), true)) {
                continue;
            }

            $oldValue = $original[$key] ?? null;

            if ($oldValue !== $value) {
                $oldValues[$key] = $oldValue;
                $newValues[$key] = $value;
            }
        }

        if ($oldValues === []) {
            return; // tidak ada perubahan
        }

        AuditLog::record(
            event: $this->auditUpdateEvent,
            auditable: $this,
            oldValues: $oldValues,
            newValues: $newValues,
        );
    }

    /**
     * Catat operasi delete.
     */
    protected function auditDelete(): void
    {
        AuditLog::record(
            event: $this->auditDeleteEvent,
            auditable: $this,
            oldValues: $this->getAttributes(),
            newValues: null,
        );
    }

    /**
     * Catat operasi restore.
     */
    protected function auditRestore(): void
    {
        AuditLog::record(
            event: $this->auditRestoreEvent,
            auditable: $this,
            oldValues: null,
            newValues: $this->getAttributes(),
        );
    }

    /**
     * Catat event kustom (mis. assigned, returned, installed, removed).
     */
    protected function auditCustom(string $event, ?array $oldValues = null, ?array $newValues = null): void
    {
        AuditLog::record(
            event: $event,
            auditable: $this,
            oldValues: $oldValues,
            newValues: $newValues,
        );
    }
}
