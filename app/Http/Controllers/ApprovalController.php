<?php

namespace App\Http\Controllers;

use App\Services\ApprovalService;
use App\Services\NotificationService;
use App\Data\TimeEntry\ApproveTimeEntryData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller
{
    public function __construct(
        private ApprovalService $approvalService,
        private NotificationService $notificationService
    ) {}

    /**
     * Obtener registros pendientes de aprobación
     */
    public function pending(Request $request): JsonResponse
    {
        try {
            $companyId = $request->query('company_id');
            $timeEntries = $this->approvalService->getPendingApprovals($companyId);

            return response()->json([
                'success' => true,
                'data' => $timeEntries,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Obtener registros por estado
     */
    public function byStatus(Request $request, string $status): JsonResponse
    {
        try {
            $companyId = $request->query('company_id');
            $timeEntries = $this->approvalService->getByStatus($status, $companyId);

            return response()->json([
                'success' => true,
                'data' => $timeEntries,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Aprobar o rechazar un registro
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        try {
            $data = ApproveTimeEntryData::from($request->all());
            $timeEntry = $this->approvalService->approve($id, $data);

            // Enviar notificación al empleado
            $approverName = Auth::user()->name;
            if ($data->status === 'approved') {
                $this->notificationService->notifyApproval(
                    $timeEntry->user_id,
                    $timeEntry->id,
                    $approverName,
                    $data->notes
                );
            } else {
                $this->notificationService->notifyRejection(
                    $timeEntry->user_id,
                    $timeEntry->id,
                    $approverName,
                    $data->notes
                );
            }

            return response()->json([
                'success' => true,
                'message' => $data->status === 'approved' 
                    ? 'Registro aprobado exitosamente' 
                    : 'Registro rechazado',
                'data' => $timeEntry,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Aprobar múltiples registros en lote
     */
    public function approveMultiple(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'time_entry_ids' => 'required|array',
                'time_entry_ids.*' => 'integer|exists:time_entries,id',
                'status' => 'required|in:approved,rejected',
                'notes' => 'nullable|string',
            ]);

            $data = ApproveTimeEntryData::from([
                'status' => $request->status,
                'notes' => $request->notes,
            ]);

            $results = $this->approvalService->approveMultiple($request->time_entry_ids, $data);

            return response()->json([
                'success' => true,
                'message' => 'Procesamiento completado',
                'data' => $results,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener estadísticas de aprobaciones
     */
    public function stats(Request $request): JsonResponse
    {
        try {
            $companyId = $request->query('company_id');
            $stats = $this->approvalService->getApprovalStats($companyId);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }
}
