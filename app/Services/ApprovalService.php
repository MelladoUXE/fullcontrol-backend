<?php

namespace App\Services;

use App\Models\TimeEntry;
use App\Models\User;
use App\Repositories\Contracts\TimeEntryRepositoryInterface;
use App\Data\TimeEntry\ApproveTimeEntryData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ApprovalService
{
    public function __construct(
        private TimeEntryRepositoryInterface $timeEntryRepository
    ) {}

    /**
     * Obtener registros pendientes de aprobación
     * - Admin: ve todos los pendientes
     * - Manager: solo de su empresa
     * - Employee: no puede ver
     */
    public function getPendingApprovals(?int $companyId = null): Collection
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->canManageUsers()) {
            throw new \Exception('No tienes permisos para ver aprobaciones');
        }

        if ($user->isAdmin()) {
            // Admin ve todos, puede filtrar por empresa
            return $companyId 
                ? $this->timeEntryRepository->findByStatus('completed', $companyId)
                : $this->timeEntryRepository->findByStatus('completed');
        }

        // Manager solo ve de su empresa
        return $this->timeEntryRepository->findPendingApprovalByCompany($user->company_id);
    }

    /**
     * Obtener registros por estado
     */
    public function getByStatus(string $status, ?int $companyId = null): Collection
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->canManageUsers()) {
            throw new \Exception('No tienes permisos para ver aprobaciones');
        }

        if ($user->isAdmin()) {
            return $this->timeEntryRepository->findByStatus($status, $companyId);
        }

        // Manager solo de su empresa
        return $this->timeEntryRepository->findByStatus($status, $user->company_id);
    }

    /**
     * Aprobar un registro de tiempo
     */
    public function approve(int $timeEntryId, ApproveTimeEntryData $data): TimeEntry
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->canManageUsers()) {
            throw new \Exception('No tienes permisos para aprobar registros');
        }

        $timeEntry = $this->timeEntryRepository->findById($timeEntryId);

        if (!$timeEntry) {
            throw new \Exception('Registro de tiempo no encontrado');
        }

        // Verificar que el registro esté en estado completado
        if ($timeEntry->status !== 'completed') {
            throw new \Exception('Solo se pueden aprobar registros en estado completado');
        }

        // Manager solo puede aprobar de su empresa
        if ($user->isManager() && $timeEntry->company_id !== $user->company_id) {
            throw new \Exception('No tienes permisos para aprobar este registro');
        }

        // No puede aprobarse a sí mismo
        if ($timeEntry->user_id === $user->id) {
            throw new \Exception('No puedes aprobar tus propios registros');
        }

        if ($data->status === 'approved') {
            return $this->timeEntryRepository->approve($timeEntry, $user->id, $data->notes);
        } else {
            return $this->timeEntryRepository->reject($timeEntry, $user->id, $data->notes);
        }
    }

    /**
     * Aprobar múltiples registros en lote
     */
    public function approveMultiple(array $timeEntryIds, ApproveTimeEntryData $data): array
    {
        $results = [
            'success' => [],
            'failed' => [],
        ];

        foreach ($timeEntryIds as $id) {
            try {
                $timeEntry = $this->approve($id, $data);
                $results['success'][] = $timeEntry;
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Obtener estadísticas de aprobaciones
     */
    public function getApprovalStats(?int $companyId = null): array
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->canManageUsers()) {
            throw new \Exception('No tienes permisos para ver estadísticas');
        }

        $filterCompanyId = $user->isAdmin() ? $companyId : $user->company_id;

        return [
            'pending' => $this->timeEntryRepository->findByStatus('completed', $filterCompanyId)->count(),
            'approved' => $this->timeEntryRepository->findByStatus('approved', $filterCompanyId)->count(),
            'rejected' => $this->timeEntryRepository->findByStatus('rejected', $filterCompanyId)->count(),
        ];
    }
}
