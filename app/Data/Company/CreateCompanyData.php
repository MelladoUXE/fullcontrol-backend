<?php

namespace App\Data\Company;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Unique;
use Spatie\LaravelData\Data;

class CreateCompanyData extends Data
{
    public function __construct(
        #[Required]
        public string $name,

        #[Required, Unique('companies', 'tax_id')]
        public string $tax_id,

        #[Email]
        public ?string $email = null,

        public ?string $phone = null,
        public ?string $address = null,
        public ?string $city = null,
        public ?string $postal_code = null,
        public ?string $country = 'España',
        public bool $is_active = true,
    ) {}
}