<?php

namespace App\Data\TimeEntry;

use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Data;

class ClockInData extends Data
{
    public function __construct(
        #[In('regular', 'overtime', 'remote', 'on_site')]
        public string $type = 'regular',

        public ?string $notes = null,
        public ?string $location = null,
    ) {}
}