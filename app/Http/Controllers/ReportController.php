<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Data\Report\ReportFilterData;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService
    ) {}

    /**
     * Generar reporte de tiempo con filtros
     */
    public function timeReport(Request $request): JsonResponse
    {
        try {
            $filters = ReportFilterData::from($request->all());
            $report = $this->reportService->generateTimeReport($filters);

            return response()->json([
                'success' => true,
                'data' => $report,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Obtener resumen ejecutivo
     */
    public function executiveSummary(Request $request): JsonResponse
    {
        try {
            $companyId = $request->query('company_id');
            $summary = $this->reportService->getExecutiveSummary($companyId);

            return response()->json([
                'success' => true,
                'data' => $summary,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    /**
     * Obtener estadísticas de un usuario específico
     */
    public function userStats(Request $request, int $userId): JsonResponse
    {
        try {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);

            $stats = $this->reportService->getUserStats($userId, $startDate, $endDate);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Exportar reporte a CSV
     */
    public function exportCsv(Request $request): mixed
    {
        try {
            $filters = ReportFilterData::from($request->all());
            $report = $this->reportService->generateTimeReport($filters);

            // Preparar datos para CSV
            $csvData = $this->prepareCSVData($report);

            // Generar nombre de archivo
            $filename = 'reporte_horas_' . date('Y-m-d_His') . '.csv';

            // Headers para descarga
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];

            // Crear callback para generar CSV
            $callback = function () use ($csvData) {
                $file = fopen('php://output', 'w');
                
                // Agregar BOM para Excel UTF-8
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Headers
                fputcsv($file, [
                    'Fecha',
                    'Empleado',
                    'Email',
                    'Entrada',
                    'Salida',
                    'Horas Trabajadas',
                    'Tipo',
                    'Estado',
                    'Notas'
                ]);

                // Datos
                foreach ($csvData as $row) {
                    fputcsv($file, $row);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Preparar datos para exportación CSV
     */
    private function prepareCSVData(array $report): array
    {
        $data = [];

        foreach ($report['entries'] as $entry) {
            $data[] = [
                $entry['date'],
                $entry['user']['name'] ?? 'N/A',
                $entry['user']['email'] ?? 'N/A',
                $entry['clock_in'],
                $entry['clock_out'] ?? '-',
                round(($entry['total_worked_minutes'] ?? 0) / 60, 2) . ' horas',
                $entry['type'],
                $entry['status'],
                $entry['notes'] ?? '-',
            ];
        }

        return $data;
    }

    /**
     * Exportar reporte a PDF
     */
    public function exportPdf(Request $request): mixed
    {
        try {
            $filters = ReportFilterData::from($request->all());
            $report = $this->reportService->generateTimeReport($filters);

            // Generar PDF con vista Blade
            $pdf = Pdf::loadView('reports.time-report-pdf', [
                'report' => $report
            ]);

            // Configurar opciones del PDF
            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('defaultFont', 'DejaVu Sans');

            // Generar nombre de archivo
            $filename = 'reporte_horas_' . date('Y-m-d_His') . '.pdf';

            // Descargar PDF
            return $pdf->download($filename);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
