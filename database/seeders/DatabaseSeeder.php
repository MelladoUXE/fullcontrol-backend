<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Crear compañía de prueba
        $company = Company::create([
            'name' => 'Empresa Test',
            'tax_id' => 'B12345678',
            'email' => 'empresa@test.com',
            'phone' => '+34 600 000 000',
            'address' => 'Calle Principal 123',
            'city' => 'Madrid',
            'postal_code' => '28001',
            'country' => 'España',
            'is_active' => true,
        ]);

        // Crear usuario asociado a la compañía
        User::create([
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('password123'),
            'company_id' => $company->id,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
