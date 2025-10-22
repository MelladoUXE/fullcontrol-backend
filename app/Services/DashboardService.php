<?php

namespace App\Services;

use App\Repositories\Contracts\TimeEntryRepositoryInterface;
use App\Models\User;
use App\Models\TimeEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardService
{
    public function __construct(
        private TimeEntryRepositoryInterface $timeEntryRepository
    ) {}

    /**
     * Obtener datos completos del dashboard
     */
    public function getDashboardData(?int $companyId = null): array
    {
        $user = Auth::user();
        
        // Si es empleado, retornar solo sus estadísticas personales
        if ($user->role === 'employee') {
            return [
                'stats' => $this->getEmployeePersonalStats($user->id),
                'hours_chart' => [],
                'employee_hours' => [],
                'status_distribution' => [],
            ];
        }
        
        // Determinar company_id según el rol
        if ($user->role === 'admin' && $companyId) {
            $targetCompanyId = $companyId;
        } elseif ($user->role === 'manager') {
            $targetCompanyId = $user->company_id;
        } else {
            $targetCompanyId = $user->company_id;
        }

        return [
            'stats' => $this->getStats($targetCompanyId),
            'hours_chart' => $this->getHoursChart($targetCompanyId),
            'employee_hours' => $this->getEmployeeHours($targetCompanyId),
            'status_distribution' => $this->getStatusDistribution($targetCompanyId),
        ];
    }

    /**
     * Obtener estadísticas generales
     */
    private function getStats(?int $companyId): array
    {
        $user = Auth::user();
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $weekStart = $now->copy()->startOfWeek();
        $monthStart = $now->copy()->startOfMonth();

        // Obtener entradas del mes para la compañía o todas
        if ($companyId) {
            $monthEntries = $this->timeEntryRepository->findByCompanyAndDateRange(
                $companyId,
                $monthStart,
                $now
            );
        } elseif ($user->role === 'admin') {
            $monthEntries = TimeEntry::whereBetween('check_in', [$monthStart, $now])->get();
        } else {
            $monthEntries = collect();
        }

        // Filtrar por período para calcular horas
        $todayEntries = $monthEntries->filter(function($entry) use ($today, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($today, $now) && $entry->status === 'completed';
        });

        $weekEntries = $monthEntries->filter(function($entry) use ($weekStart, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($weekStart, $now) && $entry->status === 'completed';
        });

        $completedMonthEntries = $monthEntries->filter(fn($entry) => $entry->status === 'completed');

        $todayHours = $this->calculateTotalHours($todayEntries);
        $weekHours = $this->calculateTotalHours($weekEntries);
        $monthHours = $this->calculateTotalHours($completedMonthEntries);

        // Empleados activos
        $activeEmployees = User::where('is_active', true)
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->count();

        // Aprobaciones pendientes
        if ($companyId) {
            $pendingApprovals = $this->timeEntryRepository->findPendingApprovalByCompany($companyId)->count();
        } elseif ($user->role === 'admin') {
            $pendingApprovals = TimeEntry::where('status', 'completed')->count();
        } else {
            $pendingApprovals = 0;
        }

        // Aprobados y rechazados hoy
        $approvedToday = $monthEntries->filter(function($entry) use ($today, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($today, $now) && $entry->status === 'approved';
        })->count();

        $rejectedToday = $monthEntries->filter(function($entry) use ($today, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($today, $now) && $entry->status === 'rejected';
        })->count();

        return [
            'today_hours' => round($todayHours, 2),
            'week_hours' => round($weekHours, 2),
            'month_hours' => round($monthHours, 2),
            'active_employees' => $activeEmployees,
            'pending_approvals' => $pendingApprovals,
            'approved_today' => $approvedToday,
            'rejected_today' => $rejectedToday,
        ];
    }

    /**
     * Obtener datos para gráfico de horas (últimos 7 días)
     */
    private function getHoursChart(?int $companyId): array
    {
        $user = Auth::user();
        $data = [];
        $now = Carbon::now();
        $sevenDaysAgo = $now->copy()->subDays(6)->startOfDay();

        // Obtener entradas de los últimos 7 días
        if ($companyId) {
            $entries = $this->timeEntryRepository->findByCompanyAndDateRange(
                $companyId,
                $sevenDaysAgo,
                $now
            );
        } elseif ($user->role === 'admin') {
            $entries = TimeEntry::whereBetween('check_in', [$sevenDaysAgo, $now])
                ->where('status', 'completed')
                ->get();
        } else {
            $entries = collect();
        }

        // Agrupar por día
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $nextDay = $date->copy()->addDay();
            
            $dayEntries = $entries->filter(function($entry) use ($date, $nextDay) {
                $checkIn = Carbon::parse($entry->check_in);
                return $checkIn->between($date, $nextDay) && $entry->status === 'completed';
            });

            $data[] = [
                'date' => $date->format('d/m'),
                'hours' => round($this->calculateTotalHours($dayEntries), 2),
            ];
        }

        return $data;
    }

    /**
     * Obtener horas por empleado (este mes)
     */
    private function getEmployeeHours(?int $companyId): array
    {
        $user = Auth::user();
        $monthStart = Carbon::now()->startOfMonth();
        $now = Carbon::now();

        // Obtener entradas del mes
        if ($companyId) {
            $entries = $this->timeEntryRepository->findByCompanyAndDateRange(
                $companyId,
                $monthStart,
                $now
            );
        } elseif ($user->role === 'admin') {
            $entries = TimeEntry::whereBetween('check_in', [$monthStart, $now])
                ->where('status', 'completed')
                ->get();
        } else {
            $entries = collect();
        }

        // Filtrar solo completadas
        $entries = $entries->filter(fn($entry) => $entry->status === 'completed');

        // Agrupar por usuario
        $userHours = [];
        foreach ($entries as $entry) {
            $userId = $entry->user_id;
            if (!isset($userHours[$userId])) {
                $userHours[$userId] = [
                    'name' => $entry->user->name,
                    'hours' => 0,
                    'entries' => 0,
                ];
            }

            $userHours[$userId]['hours'] += $this->calculateEntryHours($entry);
            $userHours[$userId]['entries']++;
        }

        // Convertir a array y ordenar por horas
        $result = array_values($userHours);
        usort($result, fn($a, $b) => $b['hours'] <=> $a['hours']);

        // Limitar a top 10
        $result = array_slice($result, 0, 10);

        // Redondear horas
        foreach ($result as &$item) {
            $item['hours'] = round($item['hours'], 2);
        }

        return $result;
    }

    /**
     * Obtener distribución por estado
     */
    private function getStatusDistribution(?int $companyId): array
    {
        $user = Auth::user();
        
        // Obtener todas las entradas
        if ($companyId) {
            $allEntries = TimeEntry::where('company_id', $companyId)->get();
        } elseif ($user->role === 'admin') {
            $allEntries = TimeEntry::all();
        } else {
            $allEntries = collect();
        }

        $distribution = [
            'active' => 0,
            'completed' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        foreach ($allEntries as $entry) {
            if (isset($distribution[$entry->status])) {
                $distribution[$entry->status]++;
            }
        }

        $colors = [
            'active' => '#3b82f6',      // blue
            'completed' => '#f59e0b',   // amber
            'approved' => '#10b981',    // green
            'rejected' => '#ef4444',    // red
        ];

        $names = [
            'active' => 'Activo',
            'completed' => 'Completado',
            'approved' => 'Aprobado',
            'rejected' => 'Rechazado',
        ];

        $result = [];
        foreach ($distribution as $status => $count) {
            if ($count > 0) {
                $result[] = [
                    'name' => $names[$status],
                    'value' => $count,
                    'color' => $colors[$status],
                ];
            }
        }

        return $result;
    }

    /**
     * Obtener estadísticas personales de un empleado
     */
    private function getEmployeePersonalStats(int $userId): array
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $weekStart = $now->copy()->startOfWeek();
        $monthStart = $now->copy()->startOfMonth();

        // Obtener entradas del mes del usuario
        $monthEntries = $this->timeEntryRepository->findByUserAndDateRange(
            $userId,
            $monthStart,
            $now
        );

        // Filtrar por período para calcular horas
        $todayEntries = $monthEntries->filter(function($entry) use ($today, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($today, $now) && $entry->status !== 'active';
        });

        $weekEntries = $monthEntries->filter(function($entry) use ($weekStart, $now) {
            $checkIn = Carbon::parse($entry->check_in);
            return $checkIn->between($weekStart, $now) && $entry->status !== 'active';
        });

        $completedMonthEntries = $monthEntries->filter(fn($entry) => $entry->status !== 'active');

        $todayHours = $this->calculateTotalHours($todayEntries);
        $weekHours = $this->calculateTotalHours($weekEntries);
        $monthHours = $this->calculateTotalHours($completedMonthEntries);

        // Calcular promedio diario (días con registros)
        $daysWithEntries = $completedMonthEntries
            ->groupBy(function($entry) {
                return Carbon::parse($entry->check_in)->format('Y-m-d');
            })
            ->count();

        $averageDaily = $daysWithEntries > 0 ? $monthHours / $daysWithEntries : 0;

        return [
            'today_hours' => round($todayHours, 2),
            'week_hours' => round($weekHours, 2),
            'month_hours' => round($monthHours, 2),
            'average_daily' => round($averageDaily, 2),
            'active_employees' => 0,
            'pending_approvals' => 0,
            'approved_today' => 0,
            'rejected_today' => 0,
        ];
    }

    /**
     * Calcular horas totales de una colección de entradas
     */
    private function calculateTotalHours($entries): float
    {
        $totalMinutes = 0;

        foreach ($entries as $entry) {
            $totalMinutes += $this->calculateEntryMinutes($entry);
        }

        return $totalMinutes / 60;
    }

    /**
     * Calcular horas de una entrada
     */
    private function calculateEntryHours($entry): float
    {
        return $this->calculateEntryMinutes($entry) / 60;
    }

    /**
     * Calcular minutos de una entrada
     */
    private function calculateEntryMinutes($entry): int
    {
        if (!$entry->check_out) {
            return 0;
        }

        $checkIn = Carbon::parse($entry->check_in);
        $checkOut = Carbon::parse($entry->check_out);
        $workMinutes = $checkIn->diffInMinutes($checkOut);

        // Restar descansos
        if ($entry->breaks) {
            foreach ($entry->breaks as $break) {
                if ($break['end']) {
                    $breakStart = Carbon::parse($break['start']);
                    $breakEnd = Carbon::parse($break['end']);
                    $workMinutes -= $breakStart->diffInMinutes($breakEnd);
                }
            }
        }

        return max(0, $workMinutes);
    }
}
