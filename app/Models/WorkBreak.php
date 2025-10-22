<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkBreak extends Model
{
    use HasFactory;

    protected $table = 'breaks';

    protected $fillable = [
        'time_entry_id',
        'break_start',
        'break_end',
        'duration_minutes',
        'type',
        'notes',
    ];

    protected $casts = [
        'break_start' => 'datetime:H:i:s',
        'break_end' => 'datetime:H:i:s',
        'duration_minutes' => 'integer',
    ];

    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class);
    }

    // Calcular duración de la pausa
    public function calculateDuration(): int
    {
        if (!$this->break_end) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->break_start);
        $end = \Carbon\Carbon::parse($this->break_end);

        return $end->diffInMinutes($start);
    }
}
