<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use Illuminate\Console\Command;

class CleanOldAuditLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit:clean 
                            {--days=365 : Number of days to keep}
                            {--dry-run : Show what would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean old audit logs from the database';

    /**
     * Execute the console command.
     */
    public function handle(AuditService $auditService): int
    {
        $days = (int) $this->option('days');
        $isDryRun = $this->option('dry-run');

        $this->info("🧹 Limpiando logs de auditoría...");
        $this->newLine();

        if ($days < 30) {
            $this->error('⚠️  El período mínimo es 30 días por seguridad.');
            return self::FAILURE;
        }

        $this->line("  → Se eliminarán logs anteriores a: " . now()->subDays($days)->format('Y-m-d'));
        
        if ($isDryRun) {
            $this->warn("  → Modo DRY RUN - No se eliminará nada");
        }

        $this->newLine();

        if (!$isDryRun && !$this->confirm('¿Estás seguro de continuar?', false)) {
            $this->info('Operación cancelada.');
            return self::SUCCESS;
        }

        try {
            if ($isDryRun) {
                // En modo dry-run, solo contamos
                $count = \App\Models\AuditLog::where('created_at', '<', now()->subDays($days))->count();
                $this->info("✓ Se eliminarían {$count} registros");
            } else {
                // Obtener todas las empresas
                $companies = \App\Models\Company::all();
                $totalDeleted = 0;

                foreach ($companies as $company) {
                    $deleted = $auditService->cleanOldLogs($company->id, $days);
                    if ($deleted > 0) {
                        $this->line("  → {$company->name}: {$deleted} registros eliminados");
                        $totalDeleted += $deleted;
                    }
                }

                $this->newLine();
                $this->info("✅ Total eliminado: {$totalDeleted} registros");
            }

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
