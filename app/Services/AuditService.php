<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class AuditService
{
    /**
     * Log an action
     */
    public function log(
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null
    ): AuditLog {
        $user = Auth::user();
        $request = request();

        return AuditLog::create([
            'company_id' => $user?->company_id ?? session('company_id'),
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Log a create action
     */
    public function logCreate(string $entityType, int $entityId, array $values, ?string $description = null): AuditLog
    {
        return $this->log(
            AuditLog::ACTION_CREATE,
            $description ?? "Creó {$entityType} #{$entityId}",
            $entityType,
            $entityId,
            null,
            $values
        );
    }

    /**
     * Log an update action
     */
    public function logUpdate(
        string $entityType,
        int $entityId,
        array $oldValues,
        array $newValues,
        ?string $description = null
    ): AuditLog {
        return $this->log(
            AuditLog::ACTION_UPDATE,
            $description ?? "Actualizó {$entityType} #{$entityId}",
            $entityType,
            $entityId,
            $oldValues,
            $newValues
        );
    }

    /**
     * Log a delete action
     */
    public function logDelete(string $entityType, int $entityId, array $values, ?string $description = null): AuditLog
    {
        return $this->log(
            AuditLog::ACTION_DELETE,
            $description ?? "Eliminó {$entityType} #{$entityId}",
            $entityType,
            $entityId,
            $values,
            null
        );
    }

    /**
     * Log a login action
     */
    public function logLogin(int $userId, array $metadata = []): AuditLog
    {
        $user = \App\Models\User::find($userId);
        $request = request();

        return AuditLog::create([
            'company_id' => $user?->company_id,
            'user_id' => $userId,
            'action' => AuditLog::ACTION_LOGIN,
            'entity_type' => 'User',
            'entity_id' => $userId,
            'description' => 'Inició sesión',
            'old_values' => null,
            'new_values' => null,
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Log a logout action
     */
    public function logLogout(int $userId): AuditLog
    {
        $user = \App\Models\User::find($userId);
        $request = request();

        return AuditLog::create([
            'company_id' => $user?->company_id,
            'user_id' => $userId,
            'action' => AuditLog::ACTION_LOGOUT,
            'entity_type' => 'User',
            'entity_id' => $userId,
            'description' => 'Cerró sesión',
            'old_values' => null,
            'new_values' => null,
            'metadata' => null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * Get audit logs with filters
     */
    public function getLogs(array $filters = [])
    {
        $query = AuditLog::with(['user', 'company'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if (!empty($filters['company_id'])) {
            $query->forCompany($filters['company_id']);
        }

        if (!empty($filters['user_id'])) {
            $query->forUser($filters['user_id']);
        }

        if (!empty($filters['action'])) {
            $query->forAction($filters['action']);
        }

        if (!empty($filters['entity_type'])) {
            $query->forEntity($filters['entity_type'], $filters['entity_id'] ?? null);
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $query->inDateRange($filters['start_date'], $filters['end_date']);
        } elseif (!empty($filters['days'])) {
            $query->recent($filters['days']);
        }

        if (!empty($filters['search'])) {
            $query->where('description', 'like', '%' . $filters['search'] . '%');
        }

        return $query->paginate($filters['per_page'] ?? 50);
    }

    /**
     * Get activity summary
     */
    public function getActivitySummary(int $companyId, int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $logs = AuditLog::forCompany($companyId)
            ->where('created_at', '>=', $startDate)
            ->get();

        return [
            'total_actions' => $logs->count(),
            'by_action' => $logs->groupBy('action')->map->count(),
            'by_user' => $logs->groupBy('user_id')->map->count(),
            'by_entity' => $logs->groupBy('entity_type')->map->count(),
            'by_day' => $logs->groupBy(function ($log) {
                return $log->created_at->format('Y-m-d');
            })->map->count(),
        ];
    }

    /**
     * Get user activity
     */
    public function getUserActivity(int $userId, int $days = 30)
    {
        return AuditLog::forUser($userId)
            ->recent($days)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get entity history
     */
    public function getEntityHistory(string $entityType, int $entityId)
    {
        return AuditLog::forEntity($entityType, $entityId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Clean old logs
     */
    public function cleanOldLogs(int $companyId, int $daysToKeep = 365): int
    {
        $cutoffDate = now()->subDays($daysToKeep);

        return AuditLog::forCompany($companyId)
            ->where('created_at', '<', $cutoffDate)
            ->delete();
    }
}
