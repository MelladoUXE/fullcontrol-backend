<?php

namespace App\Data\Company;

use App\Models\Company;
use Carbon\Carbon;
use Spatie\LaravelData\Data;

class CompanyData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $tax_id,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public ?string $city,
        public ?string $postal_code,
        public string $country,
        public bool $is_active,
        public Carbon $created_at,
        public Carbon $updated_at,
    ) {}

    public static function fromModel(Company $company): self
    {
        return new self(
            id: $company->id,
            name: $company->name,
            tax_id: $company->tax_id,
            email: $company->email,
            phone: $company->phone,
            address: $company->address,
            city: $company->city,
            postal_code: $company->postal_code,
            country: $company->country,
            is_active: $company->is_active,
            created_at: $company->created_at,
            updated_at: $company->updated_at,
        );
    }
}