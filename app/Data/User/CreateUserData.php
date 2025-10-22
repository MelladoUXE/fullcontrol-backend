<?php

namespace App\Data\User;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Unique;
use Spatie\LaravelData\Data;

class CreateUserData extends Data
{
    public function __construct(
        #[Required, Min(3)]
        public string $name,
        
        #[Required, Email, Unique('users', 'email')]
        public string $email,
        
        #[Required, Min(8)]
        public string $password,
        
        #[Required]
        public int $company_id,
        
        #[In('admin', 'manager', 'employee')]
        public string $role = 'employee',
        
        public bool $is_active = true,
    ) {}
}
