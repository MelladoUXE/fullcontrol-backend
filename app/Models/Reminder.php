<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\Auditable;

class Reminder extends Model
{
    use Auditable;

    // Audit configuration
    protected string $auditEntityName = 'Recordatorio';
    
    protected $fillable = [
        'company_id',
        'user_id',
        'type',
        'frequency',
        'time',
        'days',
        'day_of_month',
        'message',
        'recipients',
        'is_active',
        'last_sent_at',
    ];

    protected $casts = [
        'days' => 'array',
        'recipients' => 'array',
        'is_active' => 'boolean',
        'last_sent_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Tipos de recordatorios disponibles
    public const TYPES = [
        'clock_in' => 'Recordar fichar entrada',
        'clock_out' => 'Recordar fichar salida',
        'approve_entries' => 'Aprobar registros pendientes',
        'weekly_report' => 'Reporte semanal',
        'monthly_report' => 'Reporte mensual',
        'missing_entries' => 'Registros faltantes',
    ];

    // Frecuencias disponibles
    public const FREQUENCIES = [
        'daily' => 'Diario',
        'weekly' => 'Semanal',
        'monthly' => 'Mensual',
        'custom' => 'Personalizado',
    ];
}

