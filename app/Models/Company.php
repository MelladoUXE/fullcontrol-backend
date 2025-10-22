<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'tax_id',
        'email',
        'phone',
        'address',
        'city',
        'postal_code',
        'country',
        'is_active',
        'work_start_time',
        'work_end_time',
        'working_days',
        'overtime_multiplier',
        'max_overtime_hours_per_day',
        'max_overtime_hours_per_week',
        'min_break_minutes',
        'max_break_minutes',
        'break_required',
        'holidays',
        'timezone',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'working_days' => 'array',
        'holidays' => 'array',
        'overtime_multiplier' => 'decimal:2',
        'break_required' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
