<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    /**
     * Boot the trait
     */
    protected static function bootAuditable(): void
    {
        // Log on create
        static::created(function ($model) {
            $model->auditCreate();
        });

        // Log on update
        static::updated(function ($model) {
            $model->auditUpdate();
        });

        // Log on delete
        static::deleted(function ($model) {
            $model->auditDelete();
        });
    }

    /**
     * Log create action
     */
    protected function auditCreate(): void
    {
        $this->createAuditLog(
            AuditLog::ACTION_CREATE,
            $this->getAuditDescription('creó'),
            null,
            $this->getAuditableAttributes()
        );
    }

    /**
     * Log update action
     */
    protected function auditUpdate(): void
    {
        $original = $this->getOriginal();
        $changes = $this->getChanges();

        // Remove timestamps from changes if not significant
        unset($changes['updated_at'], $original['updated_at']);

        if (empty($changes)) {
            return;
        }

        $this->createAuditLog(
            AuditLog::ACTION_UPDATE,
            $this->getAuditDescription('actualizó'),
            array_intersect_key($original, $changes),
            $changes
        );
    }

    /**
     * Log delete action
     */
    protected function auditDelete(): void
    {
        $this->createAuditLog(
            AuditLog::ACTION_DELETE,
            $this->getAuditDescription('eliminó'),
            $this->getAuditableAttributes(),
            null
        );
    }

    /**
     * Create audit log entry
     */
    protected function createAuditLog(
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $user = Auth::user();
        $request = request();

        AuditLog::create([
            'company_id' => $this->company_id ?? $user?->company_id ?? session('company_id'),
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => class_basename($this),
            'entity_id' => $this->id,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Get audit description
     */
    protected function getAuditDescription(string $action): string
    {
        $entityName = $this->getAuditEntityName();
        $identifier = $this->getAuditIdentifier();

        return "{$action} {$entityName} {$identifier}";
    }

    /**
     * Get entity name for audit
     */
    protected function getAuditEntityName(): string
    {
        return property_exists($this, 'auditEntityName') 
            ? $this->auditEntityName 
            : class_basename($this);
    }

    /**
     * Get entity identifier for audit
     */
    protected function getAuditIdentifier(): string
    {
        if (property_exists($this, 'auditIdentifierAttribute')) {
            $attr = $this->auditIdentifierAttribute;
            return "'{$this->$attr}'";
        }

        return "#{$this->id}";
    }

    /**
     * Get attributes to audit
     */
    protected function getAuditableAttributes(): array
    {
        $attributes = $this->getAttributes();

        // Remove sensitive/unnecessary attributes
        $exclude = array_merge(
            ['password', 'remember_token', 'created_at', 'updated_at'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : []
        );

        return array_diff_key($attributes, array_flip($exclude));
    }

    /**
     * Manually log an action
     */
    public function audit(
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $this->createAuditLog($action, $description, $oldValues, $newValues);
    }
}
