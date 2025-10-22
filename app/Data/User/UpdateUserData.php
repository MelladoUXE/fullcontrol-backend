<?php

namespace App\Data\User;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

class UpdateUserData extends Data
{
    public function __construct(
        #[Min(3)]
        public ?string $name = null,
        
        #[Email]
        public ?string $email = null,
        
        #[Min(8)]
        public ?string $password = null,
        
        public ?int $company_id = null,
        
        #[In('admin', 'manager', 'employee')]
        public ?string $role = null,
        
        public ?bool $is_active = null,
    ) {}
}
