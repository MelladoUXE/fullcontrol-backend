<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    /**
     * Crear una notificación
     */
    public function create(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?array $data = null
    ): Notification {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Obtener notificaciones de un usuario
     */
    public function getUserNotifications(
        int $userId,
        ?bool $onlyUnread = null,
        int $limit = 50
    ): Collection {
        $query = Notification::forUser($userId)
            ->orderBy('created_at', 'desc');

        if ($onlyUnread !== null) {
            $query = $onlyUnread ? $query->unread() : $query->read();
        }

        return $query->limit($limit)->get();
    }

    /**
     * Contar notificaciones no leídas
     */
    public function getUnreadCount(int $userId): int
    {
        return Notification::forUser($userId)->unread()->count();
    }

    /**
     * Marcar notificación como leída
     */
    public function markAsRead(int $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        
        if (!$notification) {
            return false;
        }

        $notification->markAsRead();
        return true;
    }

    /**
     * Marcar todas las notificaciones de un usuario como leídas
     */
    public function markAllAsRead(int $userId): int
    {
        return Notification::forUser($userId)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Eliminar una notificación
     */
    public function delete(int $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        
        if (!$notification) {
            return false;
        }

        return $notification->delete();
    }

    /**
     * Eliminar todas las notificaciones leídas de un usuario
     */
    public function deleteAllRead(int $userId): int
    {
        return Notification::forUser($userId)
            ->read()
            ->delete();
    }

    /**
     * Notificar aprobación de registro
     */
    public function notifyApproval(
        int $userId,
        int $timeEntryId,
        string $approvedBy,
        ?string $notes = null
    ): Notification {
        return $this->create(
            $userId,
            'approval',
            'Registro Aprobado',
            "Tu registro de horas ha sido aprobado por {$approvedBy}" . 
            ($notes ? ": {$notes}" : ''),
            [
                'time_entry_id' => $timeEntryId,
                'approved_by' => $approvedBy,
                'notes' => $notes,
            ]
        );
    }

    /**
     * Notificar rechazo de registro
     */
    public function notifyRejection(
        int $userId,
        int $timeEntryId,
        string $rejectedBy,
        ?string $notes = null
    ): Notification {
        return $this->create(
            $userId,
            'rejection',
            'Registro Rechazado',
            "Tu registro de horas ha sido rechazado por {$rejectedBy}" . 
            ($notes ? ": {$notes}" : ''),
            [
                'time_entry_id' => $timeEntryId,
                'rejected_by' => $rejectedBy,
                'notes' => $notes,
            ]
        );
    }

    /**
     * Notificar recordatorio de clock out
     */
    public function notifyClockOutReminder(int $userId): Notification
    {
        return $this->create(
            $userId,
            'reminder',
            'Recordatorio: Cierra tu registro',
            'No olvides marcar tu salida del trabajo',
            ['type' => 'clock_out_reminder']
        );
    }

    /**
     * Notificar nuevo registro pendiente de aprobación (para managers)
     */
    public function notifyPendingApproval(
        int $managerId,
        int $timeEntryId,
        string $employeeName
    ): Notification {
        return $this->create(
            $managerId,
            'info',
            'Nuevo Registro Pendiente',
            "{$employeeName} ha completado un registro que requiere aprobación",
            [
                'time_entry_id' => $timeEntryId,
                'employee_name' => $employeeName,
            ]
        );
    }
}
