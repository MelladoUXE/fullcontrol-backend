<?php

namespace App\Services;

use App\Models\Reminder;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ReminderService
{
    public function getAll()
    {
        $user = Auth::user();
        
        return Reminder::where('company_id', $user->company_id)
            ->with(['user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getById(int $id)
    {
        $user = Auth::user();
        
        return Reminder::where('company_id', $user->company_id)
            ->findOrFail($id);
    }

    public function create(array $data)
    {
        $user = Auth::user();
        
        $data['company_id'] = $user->company_id;
        
        return Reminder::create($data);
    }

    public function update(int $id, array $data)
    {
        $reminder = $this->getById($id);
        
        $reminder->update($data);
        
        return $reminder->fresh();
    }

    public function delete(int $id)
    {
        $reminder = $this->getById($id);
        
        $reminder->delete();
        
        return true;
    }

    public function toggleActive(int $id)
    {
        $reminder = $this->getById($id);
        
        $reminder->update(['is_active' => !$reminder->is_active]);
        
        return $reminder->fresh();
    }

    // Obtener recordatorios que deben ejecutarse ahora
    public function getDueReminders()
    {
        $now = now();
        $currentTime = $now->format('H:i:00');
        $dayOfWeek = $now->dayOfWeekIso; // 1 = lunes, 7 = domingo
        $dayOfMonth = $now->day;

        return Reminder::with(['company', 'user'])
            ->where('is_active', true)
            ->where('time', $currentTime)
            ->where(function ($query) use ($dayOfWeek, $dayOfMonth) {
                // Diarios
                $query->where('frequency', 'daily')
                    // Semanales con días específicos
                    ->orWhere(function ($q) use ($dayOfWeek) {
                        $q->where('frequency', 'weekly')
                            ->whereJsonContains('days', $dayOfWeek);
                    })
                    // Mensuales en día específico
                    ->orWhere(function ($q) use ($dayOfMonth) {
                        $q->where('frequency', 'monthly')
                            ->where('day_of_month', $dayOfMonth);
                    });
            })
            ->get();
    }

    // Ejecutar un recordatorio (enviar notificaciones)
    public function executeReminder(Reminder $reminder, bool $force = false)
    {
        // Verificar si ya se envió hoy (a menos que se fuerce)
        if (!$force && $reminder->last_sent_at && $reminder->last_sent_at->isToday()) {
            return [
                'sent' => false,
                'recipients_count' => 0,
                'message' => 'Ya fue enviado hoy',
            ];
        }

        $company = $reminder->company;
        $recipients = $this->getRecipients($reminder);

        foreach ($recipients as $user) {
            // Aquí se enviarían las notificaciones
            // Por ahora solo registramos que se envió
            // En el futuro se integrará con el sistema de notificaciones/emails
        }

        $reminder->update(['last_sent_at' => now()]);

        return [
            'sent' => true,
            'recipients_count' => $recipients->count(),
            'message' => 'Recordatorio enviado exitosamente',
        ];
    }

    // Obtener los destinatarios del recordatorio
    private function getRecipients(Reminder $reminder)
    {
        $company = $reminder->company;

        // Si es para un usuario específico
        if ($reminder->user_id) {
            return User::where('id', $reminder->user_id)->get();
        }

        // Si tiene destinatarios específicos
        if ($reminder->recipients) {
            $recipients = $reminder->recipients;
            
            // Si son roles
            if (is_array($recipients) && !is_numeric($recipients[0] ?? null)) {
                return User::where('company_id', $company->id)
                    ->whereIn('role', $recipients)
                    ->where('is_active', true)
                    ->get();
            }
            
            // Si son IDs de usuarios
            return User::whereIn('id', $recipients)
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->get();
        }

        // Por defecto, todos los usuarios activos de la empresa
        return User::where('company_id', $company->id)
            ->where('is_active', true)
            ->get();
    }
}
