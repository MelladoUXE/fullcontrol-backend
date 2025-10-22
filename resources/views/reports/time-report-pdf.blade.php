<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Horas Trabajadas</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2563eb;
        }

        .header h1 {
            color: #1e40af;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .header .subtitle {
            color: #64748b;
            font-size: 14px;
        }

        .report-info {
            background-color: #f1f5f9;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .report-info p {
            margin: 5px 0;
            font-size: 11px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }

        .stat-card.blue {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
        }

        .stat-card.green {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .stat-card.purple {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .stat-card.orange {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .stat-card .label {
            font-size: 10px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .stat-card .value {
            font-size: 20px;
            font-weight: bold;
        }

        .section-title {
            color: #1e40af;
            font-size: 16px;
            font-weight: bold;
            margin: 25px 0 15px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: white;
        }

        table thead {
            background-color: #1e40af;
            color: white;
        }

        table thead th {
            padding: 12px 8px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        table tbody td {
            padding: 10px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }

        table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        table tbody tr:hover {
            background-color: #f1f5f9;
        }

        table tfoot {
            background-color: #f1f5f9;
            font-weight: bold;
        }

        table tfoot td {
            padding: 12px 8px;
            border-top: 2px solid #2563eb;
            font-size: 11px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: 600;
        }

        .badge-blue {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            text-align: center;
            font-size: 10px;
            color: #64748b;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <h1>📊 Reporte de Horas Trabajadas</h1>
        <div class="subtitle">Sistema de Control Horario FullControl</div>
    </div>

    <!-- Report Information -->
    <div class="report-info">
        <p><strong>Periodo:</strong> {{ $report['filters']['start_date'] }} a {{ $report['filters']['end_date'] }}</p>
        <p><strong>Generado por:</strong> {{ $report['generated_by'] }}</p>
        <p><strong>Fecha de generación:</strong>
            {{ \Carbon\Carbon::parse($report['generated_at'])->format('d/m/Y H:i:s') }}</p>
        @if(isset($report['filters']['status']) && $report['filters']['status'])
            <p><strong>Estado:</strong> {{ ucfirst($report['filters']['status']) }}</p>
        @endif
        @if(isset($report['filters']['type']) && $report['filters']['type'])
            <p><strong>Tipo:</strong> {{ ucfirst($report['filters']['type']) }}</p>
        @endif
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="label">Total Registros</div>
            <div class="value">{{ $report['stats']['total_entries'] }}</div>
        </div>
        <div class="stat-card green">
            <div class="label">Total Horas</div>
            <div class="value">{{ number_format($report['stats']['total_hours'], 1) }}h</div>
        </div>
        <div class="stat-card purple">
            <div class="label">Promedio Diario</div>
            <div class="value">{{ number_format($report['stats']['average_hours_per_day'], 1) }}h</div>
        </div>
        <div class="stat-card orange">
            <div class="label">Total Minutos</div>
            <div class="value">{{ number_format($report['stats']['total_minutes']) }}</div>
        </div>
    </div>

    <!-- By User Table -->
    @if(count($report['by_user']) > 0)
        <h2 class="section-title">Desglose por Empleado</h2>
        <table>
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Email</th>
                    <th class="text-right">Registros</th>
                    <th class="text-right">Total Horas</th>
                    <th class="text-right">Promedio/Día</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['by_user'] as $user)
                    <tr>
                        <td>{{ $user['user_name'] }}</td>
                        <td>{{ $user['user_email'] }}</td>
                        <td class="text-right">{{ $user['total_entries'] }}</td>
                        <td class="text-right">{{ number_format($user['total_hours'], 2) }} h</td>
                        <td class="text-right">
                            {{ $user['total_entries'] > 0 ? number_format($user['total_hours'] / $user['total_entries'], 2) : '0.00' }}
                            h
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">TOTAL</td>
                    <td class="text-right">{{ array_sum(array_column($report['by_user'], 'total_entries')) }}</td>
                    <td class="text-right">
                        {{ number_format(array_sum(array_column($report['by_user'], 'total_hours')), 2) }} h</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="page-break"></div>

    <!-- By Date Table -->
    @if(count($report['by_date']) > 0)
        <h2 class="section-title">Desglose por Fecha</h2>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th class="text-right">Registros</th>
                    <th class="text-right">Total Horas</th>
                    <th>Empleados</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['by_date'] as $dateEntry)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($dateEntry['date'])->format('d/m/Y') }}</td>
                        <td class="text-right">{{ $dateEntry['total_entries'] }}</td>
                        <td class="text-right">{{ number_format($dateEntry['total_hours'], 2) }} h</td>
                        <td>
                            @foreach($dateEntry['by_user'] as $user)
                                <span class="badge badge-blue">
                                    {{ $user['user_name'] }}: {{ number_format($user['total_hours'], 1) }}h
                                </span>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL</td>
                    <td class="text-right">{{ array_sum(array_column($report['by_date'], 'total_entries')) }}</td>
                    <td class="text-right">
                        {{ number_format(array_sum(array_column($report['by_date'], 'total_hours')), 2) }} h</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>Este reporte fue generado automáticamente por FullControl - Sistema de Control Horario</p>
        <p>Documento confidencial - Solo para uso interno</p>
    </div>
</body>

</html>