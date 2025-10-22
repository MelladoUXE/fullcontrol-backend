<?php

namespace App\Data\TimeEntry;

use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

class StartBreakData extends Data
{
    public function __construct(
        #[Required]
        public int $time_entry_id,

        public string $type = 'rest', // meal, rest, personal, other
        public ?string $notes = null,
    ) {}
}