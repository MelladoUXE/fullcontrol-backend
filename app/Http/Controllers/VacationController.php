<?php

namespace App\Http\Controllers;

use App\Models\Vacation;
use App\Services\VacationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class VacationController extends Controller
{
    public function __construct(
        private VacationService $vacationService
    ) {}

    /**
     * Get all vacation requests
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Vacation::with(['user', 'approver', 'company']);

        // Filter by company
        $query->forCompany($user->company_id);

        // Employees only see their own vacations
        if ($user->role === 'employee') {
            $query->forUser($user->id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->withStatus($request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->ofType($request->type);
        }

        // Filter by user (managers/admins can filter)
        if ($request->has('user_id') && in_array($user->role, ['admin', 'manager'])) {
            $query->forUser($request->user_id);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->inDateRange($request->start_date, $request->end_date);
        }

        // Filter upcoming
        if ($request->boolean('upcoming')) {
            $query->upcoming();
        }

        // Filter current
        if ($request->boolean('current')) {
            $query->current();
        }

        // Order
        $query->orderBy('start_date', 'desc');

        $vacations = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $vacations,
        ]);
    }

    /**
     * Get pending approvals (for managers/admins)
     */
    public function pendingApprovals(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para ver aprobaciones pendientes.',
            ], 403);
        }

        $vacations = Vacation::with(['user', 'company'])
            ->forCompany($user->company_id)
            ->pending()
            ->orderBy('created_at', 'asc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $vacations,
        ]);
    }

    /**
     * Create a vacation request
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:vacation,sick,personal,unpaid,other',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $vacation = $this->vacationService->createVacationRequest(
                $request->user(),
                $validated
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud de vacaciones creada exitosamente.',
                'data' => $vacation,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Get a specific vacation request
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $vacation = Vacation::with(['user', 'approver', 'company'])->findOrFail($id);

        // Check authorization
        if ($vacation->company_id !== $request->user()->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver esta solicitud.',
            ], 403);
        }

        // Employees can only see their own
        if ($request->user()->role === 'employee' && $vacation->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver esta solicitud.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $vacation,
        ]);
    }

    /**
     * Approve a vacation request
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para aprobar solicitudes.',
            ], 403);
        }

        $vacation = Vacation::findOrFail($id);

        if ($vacation->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para aprobar esta solicitud.',
            ], 403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $vacation = $this->vacationService->approveVacation(
                $vacation,
                $user,
                $validated['notes'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud aprobada exitosamente.',
                'data' => $vacation,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Reject a vacation request
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para rechazar solicitudes.',
            ], 403);
        }

        $vacation = Vacation::findOrFail($id);

        if ($vacation->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para rechazar esta solicitud.',
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $vacation = $this->vacationService->rejectVacation(
                $vacation,
                $user,
                $validated['reason'],
                $validated['notes'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud rechazada.',
                'data' => $vacation,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Cancel a vacation request
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $vacation = Vacation::findOrFail($id);
        $user = $request->user();

        // Check ownership and company
        if ($vacation->user_id !== $user->id || $vacation->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para cancelar esta solicitud.',
            ], 403);
        }

        try {
            $vacation = $this->vacationService->cancelVacation($vacation, $user);

            return response()->json([
                'success' => true,
                'message' => 'Solicitud cancelada exitosamente.',
                'data' => $vacation,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Get vacation balance
     */
    public function balance(Request $request): JsonResponse
    {
        $userId = $request->get('user_id');
        
        // Employees can only see their own balance
        if ($request->user()->role === 'employee') {
            $userId = $request->user()->id;
        } elseif ($userId) {
            // Verify user belongs to same company
            $targetUser = \App\Models\User::find($userId);
            if (!$targetUser || $targetUser->company_id !== $request->user()->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                ], 404);
            }
        } else {
            $userId = $request->user()->id;
        }

        $user = \App\Models\User::findOrFail($userId);
        $balance = $this->vacationService->getVacationBalance($user);

        return response()->json([
            'success' => true,
            'data' => $balance,
        ]);
    }

    /**
     * Get company statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para ver estadísticas.',
            ], 403);
        }

        $year = $request->get('year', now()->year);
        $statistics = $this->vacationService->getCompanyStatistics($user->company_id, $year);

        return response()->json([
            'success' => true,
            'data' => $statistics,
        ]);
    }

    /**
     * Get vacation calendar
     */
    public function calendar(Request $request): JsonResponse
    {
        $user = $request->user();

        $startDate = $request->has('start_date') 
            ? Carbon::parse($request->start_date)
            : now()->startOfMonth();
            
        $endDate = $request->has('end_date')
            ? Carbon::parse($request->end_date)
            : now()->endOfMonth();

        $calendar = $this->vacationService->getVacationCalendar(
            $user->company_id,
            $startDate,
            $endDate
        );

        return response()->json([
            'success' => true,
            'data' => $calendar,
        ]);
    }

    /**
     * Get upcoming vacations
     */
    public function upcoming(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = $request->get('days', 30);

        $vacations = $this->vacationService->getUpcomingVacations($user->company_id, $days);

        return response()->json([
            'success' => true,
            'data' => $vacations,
        ]);
    }

    /**
     * Get current vacations (who's on vacation today)
     */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $vacations = $this->vacationService->getCurrentVacations($user->company_id);

        return response()->json([
            'success' => true,
            'data' => $vacations,
        ]);
    }
}
