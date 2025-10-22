<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class ShiftTemplate extends Model
{
    use Auditable;

    // Audit configuration
    protected string $auditEntityName = 'Plantilla de Turno';
    protected string $auditIdentifierAttribute = 'name';

    protected $fillable = [
        'company_id',
        'name',
        'color',
        'start_time',
        'end_time',
        'break_minutes',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'break_minutes' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function userShifts(): HasMany
    {
        return $this->hasMany(UserShift::class);
    }

    // Calcula la duración del turno en horas
    public function getDurationInHours(): float
    {
        $start = \Carbon\Carbon::parse($this->start_time);
        $end = \Carbon\Carbon::parse($this->end_time);
        
        // Si el turno cruza medianoche
        if ($end->lessThan($start)) {
            $end->addDay();
        }
        
        $minutes = $end->diffInMinutes($start) - $this->break_minutes;
        return round($minutes / 60, 2);
    }
}

