<?php

namespace App\Data\TimeEntry;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\Validation\In;

class ApproveTimeEntryData extends Data
{
    public function __construct(
        #[In(['approved', 'rejected'])]
        public string $status,
        
        public ?string $notes = null,
    ) {}
}
