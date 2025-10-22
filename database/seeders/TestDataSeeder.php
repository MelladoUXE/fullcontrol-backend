<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Company;
use App\Models\TimeEntry;
use App\Models\WorkBreak;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar datos existentes (excepto el super admin)
        $this->command->info('🧹 Limpiando datos existentes...');
        
        WorkBreak::query()->delete();
        TimeEntry::query()->delete();
        User::where('email', '!=', 'test@test.com')->delete();
        Company::query()->delete();

        $this->command->info('✨ Creando nuevos datos de prueba...');

        // Crear empresas de prueba
        $company1 = Company::create([
            'name' => 'TechCorp S.L.',
            'tax_id' => 'B12345678',
            'address' => 'Calle Mayor 123, Madrid',
            'phone' => '+34 912 345 678',
            'email' => 'info@techcorp.es',
        ]);

        $company2 = Company::create([
            'name' => 'InnovateLab S.A.',
            'tax_id' => 'B87654321',
            'address' => 'Avenida Diagonal 456, Barcelona',
            'phone' => '+34 934 567 890',
            'email' => 'contacto@innovatelab.es',
        ]);

        // Crear usuarios de prueba

        // Super Admin (actualizar existente o crear)
        $admin = User::where('email', 'test@test.com')->first();
        if ($admin) {
            $admin->update([
                'company_id' => $company1->id,
                'role' => 'admin',
                'is_active' => true,
            ]);
        } else {
            $admin = User::create([
                'name' => 'Super Admin',
                'email' => 'test@test.com',
                'password' => Hash::make('password123'),
                'company_id' => $company1->id,
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        // Manager de TechCorp
        $manager1 = User::create([
            'name' => 'Carlos Rodríguez',
            'email' => 'carlos@techcorp.es',
            'password' => Hash::make('password123'),
            'company_id' => $company1->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        // Manager de InnovateLab
        $manager2 = User::create([
            'name' => 'Laura Martínez',
            'email' => 'laura@innovatelab.es',
            'password' => Hash::make('password123'),
            'company_id' => $company2->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        // Empleados de TechCorp
        $employee1 = User::create([
            'name' => 'Ana García',
            'email' => 'ana@techcorp.es',
            'password' => Hash::make('password123'),
            'company_id' => $company1->id,
            'role' => 'employee',
            'is_active' => true,
        ]);

        $employee2 = User::create([
            'name' => 'Pedro López',
            'email' => 'pedro@techcorp.es',
            'password' => Hash::make('password123'),
            'company_id' => $company1->id,
            'role' => 'employee',
            'is_active' => true,
        ]);

        $employee3 = User::create([
            'name' => 'María Sánchez',
            'email' => 'maria@techcorp.es',
            'password' => Hash::make('password123'),
            'company_id' => $company1->id,
            'role' => 'employee',
            'is_active' => false, // Empleado inactivo
        ]);

        // Empleados de InnovateLab
        $employee4 = User::create([
            'name' => 'Juan Fernández',
            'email' => 'juan@innovatelab.es',
            'password' => Hash::make('password123'),
            'company_id' => $company2->id,
            'role' => 'employee',
            'is_active' => true,
        ]);

        $employee5 = User::create([
            'name' => 'Carmen Ruiz',
            'email' => 'carmen@innovatelab.es',
            'password' => Hash::make('password123'),
            'company_id' => $company2->id,
            'role' => 'employee',
            'is_active' => true,
        ]);

        // Crear registros de tiempo de los últimos 7 días
        $this->createTimeEntries($employee1, 7);
        $this->createTimeEntries($employee2, 5);
        $this->createTimeEntries($employee4, 6);
        $this->createTimeEntries($employee5, 4);

        // Crear un registro activo (en curso) para Ana
        TimeEntry::create([
            'user_id' => $employee1->id,
            'company_id' => $employee1->company_id,
            'date' => Carbon::now()->format('Y-m-d'),
            'clock_in' => Carbon::now()->subHours(3)->format('H:i:s'),
            'clock_out' => null,
            'total_worked_minutes' => 0,
            'type' => 'regular',
            'status' => 'active',
            'notes' => 'Trabajando en proyecto urgente',
        ]);

        $this->command->info('✅ Datos de prueba creados exitosamente!');
        $this->command->info('');
        $this->command->info('📊 Resumen:');
        $this->command->info("- 2 Empresas: {$company1->name}, {$company2->name}");
        $this->command->info('- 1 Super Admin: test@test.com');
        $this->command->info('- 2 Managers: carlos@techcorp.es, laura@innovatelab.es');
        $this->command->info('- 5 Empleados (3 TechCorp, 2 InnovateLab)');
        $this->command->info('- Múltiples registros de tiempo con descansos');
        $this->command->info('');
        $this->command->info('🔑 Todas las contraseñas son: password123');
    }

    private function createTimeEntries(User $user, int $days): void
    {
        for ($i = 0; $i < $days; $i++) {
            $date = Carbon::now()->subDays($i);
            
            // Hora de entrada entre 8:00 y 9:30
            $clockIn = $date->copy()->setTime(8, rand(0, 90));
            
            // Hora de salida entre 17:00 y 19:00 (8-9 horas después)
            $clockOut = $clockIn->copy()->addHours(8)->addMinutes(rand(0, 120));
            
            $totalMinutes = $clockIn->diffInMinutes($clockOut);

            $timeEntry = TimeEntry::create([
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'date' => $date->format('Y-m-d'),
                'clock_in' => $clockIn->format('H:i:s'),
                'clock_out' => $clockOut->format('H:i:s'),
                'total_worked_minutes' => $totalMinutes,
                'type' => 'regular',
                'status' => $i < 3 ? 'completed' : 'approved', // Los últimos 3 días sin aprobar
                'notes' => $this->getRandomNote(),
            ]);

            // Crear 1-2 descansos por día
            $numBreaks = rand(1, 2);
            $breakStart = $clockIn->copy()->addHours(rand(2, 4));

            for ($j = 0; $j < $numBreaks; $j++) {
                $breakDuration = rand(15, 45); // 15-45 minutos
                
                WorkBreak::create([
                    'time_entry_id' => $timeEntry->id,
                    'break_start' => $breakStart->format('H:i:s'),
                    'break_end' => $breakStart->copy()->addMinutes($breakDuration)->format('H:i:s'),
                    'duration_minutes' => $breakDuration,
                    'type' => $this->getRandomBreakType(),
                    'notes' => $this->getRandomBreakReason(),
                ]);

                $breakStart->addHours(2); // Siguiente descanso 2 horas después
            }
        }
    }

    private function getRandomNote(): string
    {
        $notes = [
            'Desarrollo de funcionalidades nuevas',
            'Reunión con cliente',
            'Code review y testing',
            'Corrección de bugs',
            'Planificación sprint',
            'Documentación técnica',
            'Soporte a usuarios',
            'Investigación y desarrollo',
        ];

        return $notes[array_rand($notes)];
    }

    private function getRandomBreakType(): string
    {
        $types = ['meal', 'rest', 'personal', 'other'];
        return $types[array_rand($types)];
    }

    private function getRandomBreakReason(): string
    {
        $reasons = [
            'Almuerzo',
            'Café',
            'Descanso',
            'Reunión personal',
        ];

        return $reasons[array_rand($reasons)];
    }
}
