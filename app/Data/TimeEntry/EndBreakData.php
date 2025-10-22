<?php

namespace App\Data\TimeEntry;

use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Data;

class EndBreakData extends Data
{
    public function __construct(
        #[Required]
        public int $break_id,
        
        public ?string $notes = null,
    ) {}
}