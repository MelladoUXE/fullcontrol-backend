<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin Role - All permissions
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrador',
                'description' => 'Acceso completo al sistema',
                'is_system' => true,
                'company_id' => null,
            ]
        );

        // Assign all permissions to admin
        $allPermissions = Permission::all();
        $adminRole->permissions()->sync($allPermissions->pluck('id'));

        // Manager Role
        $managerRole = Role::firstOrCreate(
            ['slug' => 'manager'],
            [
                'name' => 'Manager',
                'description' => 'Gestor de equipo con permisos de aprobación',
                'is_system' => true,
                'company_id' => null,
            ]
        );

        $managerPermissions = Permission::whereIn('slug', [
            // Users
            'users.view',
            'users.create',
            'users.edit',
            
            // Time Entries
            'time_entries.view_own',
            'time_entries.view_all',
            'time_entries.create',
            'time_entries.edit_own',
            
            // Approvals
            'approvals.approve_time',
            'approvals.approve_vacations',
            
            // Reports
            'reports.view_own',
            'reports.view_all',
            'reports.export',
            
            // Reminders
            'reminders.view',
            'reminders.create',
            'reminders.edit',
            'reminders.delete',
            
            // Shifts
            'shifts.view',
            'shifts.create',
            'shifts.edit',
            'shifts.assign',
            
            // Vacations
            'vacations.view_own',
            'vacations.view_all',
            'vacations.request',
            'vacations.cancel',
            
            // Audit
            'audit.view',
            
            // Company
            'company.view',
        ])->get();

        $managerRole->permissions()->sync($managerPermissions->pluck('id'));

        // Supervisor Role
        $supervisorRole = Role::firstOrCreate(
            ['slug' => 'supervisor'],
            [
                'name' => 'Supervisor',
                'description' => 'Supervisor con permisos limitados de aprobación',
                'is_system' => true,
                'company_id' => null,
            ]
        );

        $supervisorPermissions = Permission::whereIn('slug', [
            // Users
            'users.view',
            
            // Time Entries
            'time_entries.view_own',
            'time_entries.view_all',
            'time_entries.create',
            'time_entries.edit_own',
            
            // Approvals
            'approvals.approve_time',
            
            // Reports
            'reports.view_own',
            'reports.view_all',
            
            // Reminders
            'reminders.view',
            
            // Shifts
            'shifts.view',
            
            // Vacations
            'vacations.view_own',
            'vacations.view_all',
            'vacations.request',
            'vacations.cancel',
            
            // Company
            'company.view',
        ])->get();

        $supervisorRole->permissions()->sync($supervisorPermissions->pluck('id'));

        // Employee Role
        $employeeRole = Role::firstOrCreate(
            ['slug' => 'employee'],
            [
                'name' => 'Empleado',
                'description' => 'Usuario básico con permisos limitados',
                'is_system' => true,
                'company_id' => null,
            ]
        );

        $employeePermissions = Permission::whereIn('slug', [
            // Time Entries
            'time_entries.view_own',
            'time_entries.create',
            'time_entries.edit_own',
            
            // Reports
            'reports.view_own',
            
            // Reminders
            'reminders.view',
            
            // Shifts
            'shifts.view',
            
            // Vacations
            'vacations.view_own',
            'vacations.request',
            'vacations.cancel',
            
            // Company
            'company.view',
        ])->get();

        $employeeRole->permissions()->sync($employeePermissions->pluck('id'));

        $this->command->info('Roles del sistema creados exitosamente.');
        $this->command->info('- Admin: ' . $adminRole->permissions->count() . ' permisos');
        $this->command->info('- Manager: ' . $managerRole->permissions->count() . ' permisos');
        $this->command->info('- Supervisor: ' . $supervisorRole->permissions->count() . ' permisos');
        $this->command->info('- Employee: ' . $employeeRole->permissions->count() . ' permisos');
    }
}
