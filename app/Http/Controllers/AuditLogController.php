<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Get audit logs with filters
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Only admins can view all company logs
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $filters = [
            'company_id' => $user->company_id,
            'user_id' => $request->query('user_id'),
            'action' => $request->query('action'),
            'entity_type' => $request->query('entity_type'),
            'entity_id' => $request->query('entity_id'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'days' => $request->query('days', 30),
            'search' => $request->query('search'),
            'per_page' => $request->query('per_page', 50),
        ];

        $logs = $this->auditService->getLogs($filters);

        return response()->json($logs);
    }

    /**
     * Get activity summary
     */
    public function summary(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $days = $request->query('days', 30);
        $summary = $this->auditService->getActivitySummary($user->company_id, $days);

        return response()->json($summary);
    }

    /**
     * Get user activity
     */
    public function userActivity(Request $request, ?int $userId = null)
    {
        $user = Auth::user();
        
        // Users can view their own activity, admins can view any user
        $targetUserId = $userId ?? $user->id;
        
        if ($user->role !== 'admin' && $targetUserId !== $user->id) {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $days = $request->query('days', 30);
        $activity = $this->auditService->getUserActivity($targetUserId, $days);

        return response()->json($activity);
    }

    /**
     * Get entity history
     */
    public function entityHistory(Request $request, string $entityType, int $entityId)
    {
        $user = Auth::user();
        
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $history = $this->auditService->getEntityHistory($entityType, $entityId);

        return response()->json($history);
    }

    /**
     * Get available actions
     */
    public function actions()
    {
        return response()->json([
            'create' => 'Crear',
            'update' => 'Actualizar',
            'delete' => 'Eliminar',
            'login' => 'Iniciar Sesión',
            'logout' => 'Cerrar Sesión',
            'clock_in' => 'Entrada',
            'clock_out' => 'Salida',
            'approve' => 'Aprobar',
            'reject' => 'Rechazar',
            'export' => 'Exportar',
            'import' => 'Importar',
            'view' => 'Ver',
            'restore' => 'Restaurar',
        ]);
    }

    /**
     * Get available entity types
     */
    public function entityTypes()
    {
        return response()->json([
            'User' => 'Usuario',
            'Attendance' => 'Asistencia',
            'Leave' => 'Permiso',
            'ShiftTemplate' => 'Plantilla de Turno',
            'UserShift' => 'Turno Asignado',
            'Reminder' => 'Recordatorio',
            'Company' => 'Empresa',
        ]);
    }

    /**
     * Clean old logs (admin only)
     */
    public function clean(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $request->validate([
            'days_to_keep' => 'required|integer|min:30|max:3650',
        ]);

        $deletedCount = $this->auditService->cleanOldLogs(
            $user->company_id,
            $request->days_to_keep
        );

        return response()->json([
            'message' => "Se eliminaron {$deletedCount} registros antiguos",
            'deleted_count' => $deletedCount,
        ]);
    }
}
