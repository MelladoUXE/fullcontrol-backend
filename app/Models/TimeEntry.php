<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'date',
        'clock_in',
        'clock_out',
        'total_worked_minutes',
        'type',
        'status',
        'notes',
        'location',
        'ip_address',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'clock_in' => 'datetime:H:i:s',
        'clock_out' => 'datetime:H:i:s',
        'approved_at' => 'datetime',
        'total_worked_minutes' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(WorkBreak::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Calcular minutos trabajados
    public function calculateWorkedMinutes(): int
    {
        if (!$this->clock_out) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->clock_in);
        $end = \Carbon\Carbon::parse($this->clock_out);
        $totalMinutes = $end->diffInMinutes($start);

        // Restar tiempo de pausas
        $breakMinutes = $this->breaks()->sum('duration_minutes');

        return max(0, $totalMinutes - $breakMinutes);
    }
}
