<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserShift extends Model
{
    protected $fillable = [
        'user_id',
        'shift_template_id',
        'date',
        'start_time',
        'end_time',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shiftTemplate(): BelongsTo
    {
        return $this->belongsTo(ShiftTemplate::class);
    }

    // Obtiene el horario efectivo (custom o del template)
    public function getEffectiveStartTime(): string
    {
        return $this->start_time ?? $this->shiftTemplate->start_time;
    }

    public function getEffectiveEndTime(): string
    {
        return $this->end_time ?? $this->shiftTemplate->end_time;
    }
}

