<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\TimeEntryRepositoryInterface;
use App\Data\Report\ReportFilterData;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private TimeEntryRepositoryInterface $timeEntryRepository
    ) {}

    /**
     * Generar reporte de horas trabajadas
     */
    public function generateTimeReport(ReportFilterData $filters): array
    {
        /** @var User $user */
        $user = Auth::user();

        // Validar permisos
        if (!$user->canManageUsers() && $filters->user_id && $filters->user_id !== $user->id) {
            throw new \Exception('No tienes permisos para ver reportes de otros usuarios');
        }

        // Si es manager, solo puede ver de su empresa
        if ($user->isManager() && $filters->company_id && $filters->company_id !== $user->company_id) {
            throw new \Exception('No tienes permisos para ver reportes de otras empresas');
        }

        // Obtener registros según filtros
        $entries = $this->getFilteredEntries($filters, $user);

        // Calcular estadísticas
        $stats = $this->calculateStats($entries);

        // Agrupar por usuario
        $byUser = $this->groupByUser($entries);

        // Agrupar por fecha
        $byDate = $this->groupByDate($entries);

        return [
            'filters' => $filters->toArray(),
            'stats' => $stats,
            'by_user' => $byUser,
            'by_date' => $byDate,
            'entries' => $entries->values()->all(),
            'generated_at' => Carbon::now()->toIso8601String(),
            'generated_by' => $user->name,
        ];
    }

    /**
     * Obtener resumen ejecutivo
     */
    public function getExecutiveSummary(?int $companyId = null): array
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->canManageUsers()) {
            throw new \Exception('No tienes permisos para ver resúmenes ejecutivos');
        }

        $filterCompanyId = $user->isAdmin() ? $companyId : $user->company_id;

        $today = Carbon::today();
        $thisWeek = Carbon::now()->startOfWeek();
        $thisMonth = Carbon::now()->startOfMonth();

        return [
            'today' => $this->getStatsByPeriod($today, Carbon::now(), $filterCompanyId),
            'this_week' => $this->getStatsByPeriod($thisWeek, Carbon::now(), $filterCompanyId),
            'this_month' => $this->getStatsByPeriod($thisMonth, Carbon::now(), $filterCompanyId),
            'pending_approvals' => $this->getPendingApprovalsCount($filterCompanyId),
        ];
    }

    /**
     * Obtener estadísticas por empleado
     */
    public function getUserStats(int $userId, Carbon $startDate, Carbon $endDate): array
    {
        /** @var User $user */
        $currentUser = Auth::user();

        // Validar permisos
        if (!$currentUser->canManageUsers() && $userId !== $currentUser->id) {
            throw new \Exception('No tienes permisos para ver estadísticas de otros usuarios');
        }

        $targetUser = User::find($userId);
        if (!$targetUser) {
            throw new \Exception('Usuario no encontrado');
        }

        // Manager solo puede ver de su empresa
        if ($currentUser->isManager() && $targetUser->company_id !== $currentUser->company_id) {
            throw new \Exception('No tienes permisos para ver este usuario');
        }

        $entries = $this->timeEntryRepository->findByUserAndDateRange($userId, $startDate, $endDate);

        return [
            'user' => [
                'id' => $targetUser->id,
                'name' => $targetUser->name,
                'email' => $targetUser->email,
            ],
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d'),
            ],
            'stats' => $this->calculateStats($entries),
            'by_date' => $this->groupByDate($entries),
        ];
    }

    /**
     * Filtrar registros según criterios
     */
    private function getFilteredEntries(ReportFilterData $filters, User $user): Collection
    {
        $startDate = Carbon::parse($filters->start_date);
        $endDate = Carbon::parse($filters->end_date);

        // Determinar el alcance de la búsqueda
        if ($filters->user_id) {
            $entries = $this->timeEntryRepository->findByUserAndDateRange($filters->user_id, $startDate, $endDate);
        } elseif ($filters->company_id || $user->isManager()) {
            $companyId = $filters->company_id ?? $user->company_id;
            $entries = $this->timeEntryRepository->findByCompanyAndDateRange($companyId, $startDate, $endDate);
        } else {
            // Admin sin filtro de empresa - todos los registros
            $entries = $this->timeEntryRepository->findByCompanyAndDateRange($user->company_id, $startDate, $endDate);
        }

        // Aplicar filtros adicionales
        if ($filters->status) {
            $entries = $entries->where('status', $filters->status);
        }

        if ($filters->type) {
            $entries = $entries->where('type', $filters->type);
        }

        return $entries;
    }

    /**
     * Calcular estadísticas generales
     */
    private function calculateStats(Collection $entries): array
    {
        $totalMinutes = $entries->sum('total_worked_minutes');
        $totalHours = round($totalMinutes / 60, 2);

        $byStatus = $entries->groupBy('status')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_minutes' => $group->sum('total_worked_minutes'),
                'total_hours' => round($group->sum('total_worked_minutes') / 60, 2),
            ];
        });

        $byType = $entries->groupBy('type')->map(function ($group) {
            return [
                'count' => $group->count(),
                'total_minutes' => $group->sum('total_worked_minutes'),
                'total_hours' => round($group->sum('total_worked_minutes') / 60, 2),
            ];
        });

        return [
            'total_entries' => $entries->count(),
            'total_minutes' => $totalMinutes,
            'total_hours' => $totalHours,
            'average_hours_per_day' => $entries->count() > 0 ? round($totalHours / $entries->count(), 2) : 0,
            'by_status' => $byStatus->toArray(),
            'by_type' => $byType->toArray(),
        ];
    }

    /**
     * Agrupar por usuario
     */
    private function groupByUser(Collection $entries): array
    {
        return $entries->groupBy('user_id')->map(function ($userEntries) {
            $user = $userEntries->first()->user;
            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'total_entries' => $userEntries->count(),
                'total_minutes' => $userEntries->sum('total_worked_minutes'),
                'total_hours' => round($userEntries->sum('total_worked_minutes') / 60, 2),
            ];
        })->values()->toArray();
    }

    /**
     * Agrupar por fecha
     */
    private function groupByDate(Collection $entries): array
    {
        return $entries->groupBy('date')->map(function ($dateEntries, $date) {
            return [
                'date' => $date,
                'total_entries' => $dateEntries->count(),
                'total_minutes' => $dateEntries->sum('total_worked_minutes'),
                'total_hours' => round($dateEntries->sum('total_worked_minutes') / 60, 2),
                'by_user' => $dateEntries->groupBy('user_id')->map(function ($userEntries) {
                    return [
                        'user_name' => $userEntries->first()->user->name,
                        'total_minutes' => $userEntries->sum('total_worked_minutes'),
                        'total_hours' => round($userEntries->sum('total_worked_minutes') / 60, 2),
                    ];
                })->values()->toArray(),
            ];
        })->sortKeys()->values()->toArray();
    }

    /**
     * Obtener estadísticas por periodo
     */
    private function getStatsByPeriod(Carbon $start, Carbon $end, ?int $companyId): array
    {
        $entries = $companyId
            ? $this->timeEntryRepository->findByCompanyAndDateRange($companyId, $start, $end)
            : collect([]);

        return $this->calculateStats($entries);
    }

    /**
     * Contar aprobaciones pendientes
     */
    private function getPendingApprovalsCount(?int $companyId): int
    {
        $pending = $companyId
            ? $this->timeEntryRepository->findByStatus('completed', $companyId)
            : $this->timeEntryRepository->findByStatus('completed');

        return $pending->count();
    }
}
