<?php

namespace App\Data\TimeEntry;

use App\Models\TimeEntry;
use Carbon\Carbon;
use Spatie\LaravelData\Data;

class TimeEntryData extends Data
{
    public function __construct(
        public int $id,
        public int $user_id,
        public int $company_id,
        public string $date,
        public string $clock_in,
        public ?string $clock_out,
        public ?int $total_worked_minutes,
        public string $type,
        public string $status,
        public ?string $notes,
        public ?string $location,
        public ?string $ip_address,
        public ?int $created_by,
        public ?int $approved_by,
        public ?Carbon $approved_at,
        public Carbon $created_at,
        public Carbon $updated_at,
        public array $breaks = [],
    ) {}

    public static function fromModel(TimeEntry $timeEntry): self
    {
        return new self(
            id: $timeEntry->id,
            user_id: $timeEntry->user_id,
            company_id: $timeEntry->company_id,
            date: $timeEntry->date->format('Y-m-d'),
            clock_in: $timeEntry->clock_in,
            clock_out: $timeEntry->clock_out,
            total_worked_minutes: $timeEntry->total_worked_minutes,
            type: $timeEntry->type,
            status: $timeEntry->status,
            notes: $timeEntry->notes,
            location: $timeEntry->location,
            ip_address: $timeEntry->ip_address,
            created_by: $timeEntry->created_by,
            approved_by: $timeEntry->approved_by,
            approved_at: $timeEntry->approved_at,
            created_at: $timeEntry->created_at,
            updated_at: $timeEntry->updated_at,
            breaks: $timeEntry->breaks->map(fn($break) => [
                'id' => $break->id,
                'break_start' => $break->break_start,
                'break_end' => $break->break_end,
                'duration_minutes' => $break->duration_minutes,
                'type' => $break->type,
                'notes' => $break->notes,
            ])->toArray(),
        );
    }
}