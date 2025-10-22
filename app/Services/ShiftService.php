<?php

namespace App\Services;

use App\Models\ShiftTemplate;
use App\Models\UserShift;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ShiftService
{
    // === GESTIÓN DE PLANTILLAS ===
    
    public function getAllTemplates()
    {
        $user = Auth::user();
        
        return ShiftTemplate::where('company_id', $user->company_id)
            ->orderBy('name')
            ->get();
    }

    public function getTemplateById(int $id)
    {
        $user = Auth::user();
        
        return ShiftTemplate::where('company_id', $user->company_id)
            ->findOrFail($id);
    }

    public function createTemplate(array $data)
    {
        $user = Auth::user();
        
        $data['company_id'] = $user->company_id;
        
        return ShiftTemplate::create($data);
    }

    public function updateTemplate(int $id, array $data)
    {
        $template = $this->getTemplateById($id);
        
        $template->update($data);
        
        return $template->fresh();
    }

    public function deleteTemplate(int $id)
    {
        $template = $this->getTemplateById($id);
        
        // Verificar si tiene asignaciones
        if ($template->userShifts()->exists()) {
            throw new \Exception('No se puede eliminar. Esta plantilla tiene turnos asignados.');
        }
        
        $template->delete();
        
        return true;
    }

    // === ASIGNACIÓN DE TURNOS ===
    
    public function assignShift(array $data)
    {
        // Verificar que el usuario pertenece a la misma empresa
        $currentUser = Auth::user();
        $targetUser = User::findOrFail($data['user_id']);
        
        if ($targetUser->company_id !== $currentUser->company_id) {
            throw new \Exception('El usuario no pertenece a tu empresa');
        }
        
        // Crear o actualizar el turno
        return UserShift::updateOrCreate(
            [
                'user_id' => $data['user_id'],
                'date' => $data['date'],
            ],
            [
                'shift_template_id' => $data['shift_template_id'],
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );
    }

    public function assignShiftToMultipleUsers(array $userIds, int $shiftTemplateId, string $date, ?array $customTimes = null)
    {
        $currentUser = Auth::user();
        $results = [];
        
        foreach ($userIds as $userId) {
            $targetUser = User::find($userId);
            
            if (!$targetUser || $targetUser->company_id !== $currentUser->company_id) {
                continue;
            }
            
            $results[] = UserShift::updateOrCreate(
                [
                    'user_id' => $userId,
                    'date' => $date,
                ],
                [
                    'shift_template_id' => $shiftTemplateId,
                    'start_time' => $customTimes['start_time'] ?? null,
                    'end_time' => $customTimes['end_time'] ?? null,
                ]
            );
        }
        
        return $results;
    }

    public function assignShiftRange(int $userId, int $shiftTemplateId, string $startDate, string $endDate, ?array $days = null)
    {
        $currentUser = Auth::user();
        $targetUser = User::findOrFail($userId);
        
        if ($targetUser->company_id !== $currentUser->company_id) {
            throw new \Exception('El usuario no pertenece a tu empresa');
        }
        
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $results = [];
        
        while ($start->lte($end)) {
            // Si se especificaron días, solo asignar esos días de la semana
            if (!$days || in_array($start->dayOfWeekIso, $days)) {
                $results[] = UserShift::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'date' => $start->format('Y-m-d'),
                    ],
                    [
                        'shift_template_id' => $shiftTemplateId,
                    ]
                );
            }
            
            $start->addDay();
        }
        
        return $results;
    }

    public function getUserShifts(int $userId, ?string $startDate = null, ?string $endDate = null)
    {
        $currentUser = Auth::user();
        $targetUser = User::findOrFail($userId);
        
        if ($targetUser->company_id !== $currentUser->company_id) {
            throw new \Exception('El usuario no pertenece a tu empresa');
        }
        
        $query = UserShift::where('user_id', $userId)
            ->with(['shiftTemplate']);
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        return $query->orderBy('date')->get();
    }

    public function getCompanyShifts(?string $startDate = null, ?string $endDate = null)
    {
        $currentUser = Auth::user();
        
        $query = UserShift::whereHas('user', function ($q) use ($currentUser) {
            $q->where('company_id', $currentUser->company_id);
        })->with(['user', 'shiftTemplate']);
        
        if ($startDate) {
            $query->where('date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->where('date', '<=', $endDate);
        }
        
        return $query->orderBy('date')->get();
    }

    public function deleteShift(int $shiftId)
    {
        $currentUser = Auth::user();
        
        $shift = UserShift::with('user')->findOrFail($shiftId);
        
        if ($shift->user->company_id !== $currentUser->company_id) {
            throw new \Exception('No tienes permisos para eliminar este turno');
        }
        
        $shift->delete();
        
        return true;
    }
}
