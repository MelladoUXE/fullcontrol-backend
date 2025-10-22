<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Obtener todas las notificaciones del usuario autenticado
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $onlyUnread = $request->query('unread_only') === 'true';
            $limit = $request->query('limit', 50);

            $notifications = $this->notificationService->getUserNotifications(
                $user->id,
                $onlyUnread ? true : null,
                $limit
            );

            return response()->json([
                'success' => true,
                'data' => $notifications,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener contador de notificaciones no leídas
     */
    public function unreadCount()
    {
        try {
            $user = Auth::user();
            $count = $this->notificationService->getUnreadCount($user->id);

            return response()->json([
                'success' => true,
                'data' => ['count' => $count],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Marcar notificación como leída
     */
    public function markAsRead(int $id)
    {
        try {
            $success = $this->notificationService->markAsRead($id);

            if (!$success) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notificación no encontrada',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Notificación marcada como leída',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Marcar todas las notificaciones como leídas
     */
    public function markAllAsRead()
    {
        try {
            $user = Auth::user();
            $count = $this->notificationService->markAllAsRead($user->id);

            return response()->json([
                'success' => true,
                'message' => "{$count} notificaciones marcadas como leídas",
                'data' => ['count' => $count],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Eliminar una notificación
     */
    public function destroy(int $id)
    {
        try {
            $success = $this->notificationService->delete($id);

            if (!$success) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notificación no encontrada',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Notificación eliminada',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Eliminar todas las notificaciones leídas
     */
    public function deleteAllRead()
    {
        try {
            $user = Auth::user();
            $count = $this->notificationService->deleteAllRead($user->id);

            return response()->json([
                'success' => true,
                'message' => "{$count} notificaciones eliminadas",
                'data' => ['count' => $count],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
