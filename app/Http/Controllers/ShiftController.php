<?php

namespace App\Http\Controllers;

use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function __construct(
        private ShiftService $shiftService
    ) {}

    // === PLANTILLAS ===
    
    public function templates()
    {
        $templates = $this->shiftService->getAllTemplates();
        return response()->json($templates);
    }

    public function showTemplate(int $id)
    {
        $template = $this->shiftService->getTemplateById($id);
        return response()->json($template);
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'break_minutes' => 'integer|min:0',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $template = $this->shiftService->createTemplate($validated);
        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, int $id)
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'color' => 'string|max:7',
            'start_time' => 'date_format:H:i',
            'end_time' => 'date_format:H:i',
            'break_minutes' => 'integer|min:0',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $template = $this->shiftService->updateTemplate($id, $validated);
        return response()->json($template);
    }

    public function destroyTemplate(int $id)
    {
        try {
            $this->shiftService->deleteTemplate($id);
            return response()->json(['message' => 'Plantilla eliminada correctamente']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    // === ASIGNACIONES ===
    
    public function assignShift(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'shift_template_id' => 'required|exists:shift_templates,id',
            'date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        try {
            $shift = $this->shiftService->assignShift($validated);
            return response()->json($shift, 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function assignShiftRange(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'shift_template_id' => 'required|exists:shift_templates,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
        ]);

        try {
            $shifts = $this->shiftService->assignShiftRange(
                $validated['user_id'],
                $validated['shift_template_id'],
                $validated['start_date'],
                $validated['end_date'],
                $validated['days'] ?? null
            );
            return response()->json([
                'message' => 'Turnos asignados correctamente',
                'count' => count($shifts)
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function userShifts(Request $request, int $userId)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        try {
            $shifts = $this->shiftService->getUserShifts($userId, $startDate, $endDate);
            return response()->json($shifts);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function companyShifts(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $shifts = $this->shiftService->getCompanyShifts($startDate, $endDate);
        return response()->json($shifts);
    }

    public function destroyShift(int $id)
    {
        try {
            $this->shiftService->deleteShift($id);
            return response()->json(['message' => 'Turno eliminado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}

