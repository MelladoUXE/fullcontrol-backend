<?php

namespace App\Data\Company;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Data;

class UpdateCompanyData extends Data
{
    public function __construct(
        public ?string $name = null,
        public ?string $tax_id = null,

        #[Email]
        public ?string $email = null,

        public ?string $phone = null,
        public ?string $address = null,
        public ?string $city = null,
        public ?string $postal_code = null,
        public ?string $country = null,
        public ?bool $is_active = null,
    ) {}
}