<?php

namespace App\Services;

use App\Models\Vacation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class VacationService
{
    public function __construct(
        private AuditService $auditService
    ) {}

    /**
     * Create a vacation request
     */
    public function createVacationRequest(User $user, array $data): Vacation
    {
        // Validar fechas
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);

        if ($startDate->isPast()) {
            throw ValidationException::withMessages([
                'start_date' => ['La fecha de inicio no puede ser en el pasado.'],
            ]);
        }

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => ['La fecha de fin debe ser posterior a la fecha de inicio.'],
            ]);
        }

        // Calcular días hábiles
        $days = $this->calculateBusinessDays($startDate, $endDate);

        // Verificar solapamiento
        if ($this->hasOverlap($user->id, $startDate, $endDate)) {
            throw ValidationException::withMessages([
                'start_date' => ['Ya tienes una solicitud de vacaciones en este periodo.'],
            ]);
        }

        // Verificar días disponibles (solo para tipo 'vacation')
        if (($data['type'] ?? 'vacation') === 'vacation') {
            $balance = $this->getVacationBalance($user);
            if ($days > $balance['available']) {
                throw ValidationException::withMessages([
                    'days' => ["No tienes suficientes días disponibles. Disponibles: {$balance['available']}, Solicitados: {$days}"],
                ]);
            }
        }

        return DB::transaction(function () use ($user, $data, $days) {
            $vacation = Vacation::create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'days' => $days,
                'type' => $data['type'] ?? 'vacation',
                'status' => Vacation::STATUS_PENDING,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Audit log
            $this->auditService->logCreate(
                'Vacation',
                $vacation->id,
                $vacation->toArray(),
                "Solicitó vacaciones del {$vacation->start_date->format('d/m/Y')} al {$vacation->end_date->format('d/m/Y')}"
            );

            return $vacation->load(['user', 'approver']);
        });
    }

    /**
     * Approve a vacation request
     */
    public function approveVacation(Vacation $vacation, User $approver, ?string $notes = null): Vacation
    {
        if (!$vacation->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Solo se pueden aprobar solicitudes pendientes.'],
            ]);
        }

        return DB::transaction(function () use ($vacation, $approver, $notes) {
            $oldValues = $vacation->toArray();

            $vacation->update([
                'status' => Vacation::STATUS_APPROVED,
                'approver_id' => $approver->id,
                'approved_at' => now(),
                'approver_notes' => $notes,
            ]);

            // Incrementar días usados si es tipo 'vacation'
            if ($vacation->type === Vacation::TYPE_VACATION) {
                $vacation->user->increment('vacation_days_used', $vacation->days);
            }

            // Audit log
            $this->auditService->logUpdate(
                'Vacation',
                $vacation->id,
                $oldValues,
                $vacation->toArray(),
                "{$approver->name} aprobó la solicitud de vacaciones"
            );

            return $vacation->load(['user', 'approver']);
        });
    }

    /**
     * Reject a vacation request
     */
    public function rejectVacation(Vacation $vacation, User $approver, string $reason, ?string $notes = null): Vacation
    {
        if (!$vacation->isPending()) {
            throw ValidationException::withMessages([
                'status' => ['Solo se pueden rechazar solicitudes pendientes.'],
            ]);
        }

        return DB::transaction(function () use ($vacation, $approver, $reason, $notes) {
            $oldValues = $vacation->toArray();

            $vacation->update([
                'status' => Vacation::STATUS_REJECTED,
                'approver_id' => $approver->id,
                'approved_at' => now(),
                'rejection_reason' => $reason,
                'approver_notes' => $notes,
            ]);

            // Audit log
            $this->auditService->logUpdate(
                'Vacation',
                $vacation->id,
                $oldValues,
                $vacation->toArray(),
                "{$approver->name} rechazó la solicitud de vacaciones"
            );

            return $vacation->load(['user', 'approver']);
        });
    }

    /**
     * Cancel a vacation request
     */
    public function cancelVacation(Vacation $vacation, User $user): Vacation
    {
        if (!$vacation->canBeCancelled()) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitud no puede ser cancelada.'],
            ]);
        }

        return DB::transaction(function () use ($vacation, $user) {
            $oldValues = $vacation->toArray();

            // Si estaba aprobada y era tipo 'vacation', decrementar días usados
            if ($vacation->isApproved() && $vacation->type === Vacation::TYPE_VACATION) {
                $vacation->user->decrement('vacation_days_used', $vacation->days);
            }

            $vacation->update([
                'status' => Vacation::STATUS_CANCELLED,
            ]);

            // Audit log
            $this->auditService->logUpdate(
                'Vacation',
                $vacation->id,
                $oldValues,
                $vacation->toArray(),
                "{$user->name} canceló la solicitud de vacaciones"
            );

            return $vacation->load(['user', 'approver']);
        });
    }

    /**
     * Get vacation balance for a user
     */
    public function getVacationBalance(User $user): array
    {
        $totalDays = $user->vacation_days_per_year ?? 0;
        $usedDays = $user->vacation_days_used ?? 0;
        $pendingDays = Vacation::forUser($user->id)
            ->pending()
            ->ofType(Vacation::TYPE_VACATION)
            ->sum('days');

        return [
            'total' => $totalDays,
            'used' => $usedDays,
            'pending' => $pendingDays,
            'available' => max(0, $totalDays - $usedDays - $pendingDays),
        ];
    }

    /**
     * Get vacation statistics for a company
     */
    public function getCompanyStatistics(int $companyId, ?int $year = null): array
    {
        $year = $year ?? now()->year;
        $startDate = Carbon::create($year, 1, 1);
        $endDate = Carbon::create($year, 12, 31);

        $vacations = Vacation::forCompany($companyId)
            ->inDateRange($startDate, $endDate)
            ->with('user')
            ->get();

        return [
            'total_requests' => $vacations->count(),
            'pending' => $vacations->where('status', Vacation::STATUS_PENDING)->count(),
            'approved' => $vacations->where('status', Vacation::STATUS_APPROVED)->count(),
            'rejected' => $vacations->where('status', Vacation::STATUS_REJECTED)->count(),
            'cancelled' => $vacations->where('status', Vacation::STATUS_CANCELLED)->count(),
            'total_days' => $vacations->where('status', Vacation::STATUS_APPROVED)->sum('days'),
            'by_type' => $vacations->groupBy('type')->map->count(),
            'by_month' => $vacations->groupBy(function ($v) {
                return $v->start_date->format('Y-m');
            })->map->count(),
        ];
    }

    /**
     * Get upcoming vacations for a company
     */
    public function getUpcomingVacations(int $companyId, int $days = 30): array
    {
        $endDate = now()->addDays($days);

        return Vacation::forCompany($companyId)
            ->approved()
            ->where('start_date', '>=', now())
            ->where('start_date', '<=', $endDate)
            ->with(['user'])
            ->orderBy('start_date')
            ->get()
            ->toArray();
    }

    /**
     * Get current vacations (users on vacation today)
     */
    public function getCurrentVacations(int $companyId): array
    {
        return Vacation::forCompany($companyId)
            ->current()
            ->with(['user'])
            ->get()
            ->toArray();
    }

    /**
     * Check if there's an overlap with existing vacations
     */
    private function hasOverlap(int $userId, Carbon $startDate, Carbon $endDate, ?int $excludeVacationId = null): bool
    {
        $query = Vacation::forUser($userId)
            ->whereIn('status', [Vacation::STATUS_PENDING, Vacation::STATUS_APPROVED])
            ->inDateRange($startDate, $endDate);

        if ($excludeVacationId) {
            $query->where('id', '!=', $excludeVacationId);
        }

        return $query->exists();
    }

    /**
     * Calculate business days between two dates
     */
    private function calculateBusinessDays(Carbon $startDate, Carbon $endDate): int
    {
        $days = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            // Contar solo días de lunes a viernes
            if ($current->isWeekday()) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }

    /**
     * Get vacation calendar for a date range
     */
    public function getVacationCalendar(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        $vacations = Vacation::forCompany($companyId)
            ->approved()
            ->inDateRange($startDate, $endDate)
            ->with(['user'])
            ->get();

        $calendar = [];
        
        foreach ($vacations as $vacation) {
            $current = $vacation->start_date->copy();
            while ($current->lte($vacation->end_date)) {
                $dateKey = $current->format('Y-m-d');
                
                if (!isset($calendar[$dateKey])) {
                    $calendar[$dateKey] = [];
                }
                
                $calendar[$dateKey][] = [
                    'vacation_id' => $vacation->id,
                    'user_id' => $vacation->user_id,
                    'user_name' => $vacation->user->name,
                    'type' => $vacation->type,
                    'type_label' => $vacation->type_label,
                ];
                
                $current->addDay();
            }
        }

        return $calendar;
    }
}
