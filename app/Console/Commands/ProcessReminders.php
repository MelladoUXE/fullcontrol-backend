<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class ProcessReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:process 
                            {--dry-run : Run without actually sending reminders}
                            {--force : Force send even if already sent today}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process and send due reminders';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $reminderService): int
    {
        $this->info('🔔 Procesando recordatorios...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');
        $force = $this->option('force');

        try {
            // Obtener recordatorios pendientes
            $reminders = $reminderService->getDueReminders();

            if ($reminders->isEmpty()) {
                $this->info('✅ No hay recordatorios pendientes en este momento.');
                return self::SUCCESS;
            }

            $this->info("📋 Encontrados {$reminders->count()} recordatorios pendientes:");
            $this->newLine();

            $processed = 0;
            $errors = 0;

            foreach ($reminders as $reminder) {
                $this->line("  → {$reminder->type} - {$reminder->message}");
                $this->line("    Empresa: {$reminder->company->name}");
                $this->line("    Hora programada: {$reminder->time}");
                
                if ($isDryRun) {
                    $this->line("    [DRY RUN] No se envió el recordatorio");
                    $processed++;
                    continue;
                }

                try {
                    $result = $reminderService->executeReminder($reminder, $force);
                    
                    if ($result['sent']) {
                        $this->line("    ✓ Enviado a {$result['recipients_count']} destinatarios");
                        $processed++;
                    } else {
                        $this->line("    ⊘ Ya fue enviado hoy (usar --force para reenviar)");
                    }
                } catch (\Exception $e) {
                    $this->error("    ✗ Error: {$e->getMessage()}");
                    $errors++;
                }

                $this->newLine();
            }

            // Resumen
            $this->newLine();
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
            $this->info("📊 Resumen:");
            $this->info("   Total encontrados: {$reminders->count()}");
            $this->info("   Procesados: {$processed}");
            if ($errors > 0) {
                $this->error("   Errores: {$errors}");
            }
            if ($isDryRun) {
                $this->warn("   Modo: DRY RUN (no se enviaron realmente)");
            }
            $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

            return $errors > 0 ? self::FAILURE : self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error al procesar recordatorios: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
