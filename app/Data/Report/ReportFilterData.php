<?php

namespace App\Data\Report;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\In;

class ReportFilterData extends Data
{
    public function __construct(
        #[Date]
        public string $start_date,
        
        #[Date]
        public string $end_date,
        
        public ?int $user_id = null,
        
        public ?int $company_id = null,
        
        #[In(['active', 'completed', 'approved', 'rejected'])]
        public ?string $status = null,
        
        #[In(['regular', 'overtime', 'remote', 'on_site'])]
        public ?string $type = null,
    ) {}
}
