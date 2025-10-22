<?php

namespace App\Data\Company;

use Spatie\LaravelData\Data;

class UpdateCompanySettingsData extends Data
{
    public function __construct(
        public ?string $work_start_time,
        public ?string $work_end_time,
        public ?array $working_days,
        public ?float $overtime_multiplier,
        public ?int $max_overtime_hours_per_day,
        public ?int $max_overtime_hours_per_week,
        public ?int $min_break_minutes,
        public ?int $max_break_minutes,
        public ?bool $break_required,
        public ?array $holidays,
        public ?string $timezone,
    ) {}
}
