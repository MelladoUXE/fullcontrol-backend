<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class TestReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:test {reminder_id : ID of the reminder to test}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test a specific reminder by sending it immediately';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $reminderService): int
    {
        $reminderId = $this->argument('reminder_id');

        $this->info("🧪 Probando recordatorio #{$reminderId}...");
        $this->newLine();

        try {
            $reminder = \App\Models\Reminder::with(['company', 'user'])->findOrFail($reminderId);

            $this->line("📋 Información del recordatorio:");
            $this->line("  → Tipo: {$reminder->type}");
            $this->line("  → Frecuencia: {$reminder->frequency}");
            $this->line("  → Hora: {$reminder->time}");
            $this->line("  → Mensaje: {$reminder->message}");
            $this->line("  → Empresa: {$reminder->company->name}");
            $this->line("  → Activo: " . ($reminder->is_active ? 'Sí' : 'No'));
            $this->newLine();

            if (!$reminder->is_active) {
                $this->warn('⚠️  El recordatorio está desactivado');
                if (!$this->confirm('¿Deseas enviarlo de todas formas?', false)) {
                    return self::SUCCESS;
                }
            }

            $this->info('📤 Enviando recordatorio...');
            $result = $reminderService->executeReminder($reminder, true);

            $this->newLine();
            if ($result['sent']) {
                $this->info("✅ Recordatorio enviado exitosamente!");
                $this->line("   Destinatarios: {$result['recipients_count']}");
            } else {
                $this->warn("⊘ {$result['message']}");
            }

            return self::SUCCESS;

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->error("❌ Recordatorio #{$reminderId} no encontrado");
            return self::FAILURE;
        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
