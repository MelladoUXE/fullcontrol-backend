<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Users Management
            [
                'group' => 'users',
                'name' => 'Ver usuarios',
                'slug' => 'users.view',
                'description' => 'Ver lista de usuarios de la empresa',
            ],
            [
                'group' => 'users',
                'name' => 'Crear usuarios',
                'slug' => 'users.create',
                'description' => 'Crear nuevos usuarios',
            ],
            [
                'group' => 'users',
                'name' => 'Editar usuarios',
                'slug' => 'users.edit',
                'description' => 'Editar información de usuarios',
            ],
            [
                'group' => 'users',
                'name' => 'Eliminar usuarios',
                'slug' => 'users.delete',
                'description' => 'Eliminar usuarios',
            ],
            [
                'group' => 'users',
                'name' => 'Gestionar usuarios',
                'slug' => 'users.manage',
                'description' => 'Acceso completo a gestión de usuarios',
            ],

            // Time Entries
            [
                'group' => 'time_entries',
                'name' => 'Ver entradas propias',
                'slug' => 'time_entries.view_own',
                'description' => 'Ver sus propias entradas de tiempo',
            ],
            [
                'group' => 'time_entries',
                'name' => 'Ver todas las entradas',
                'slug' => 'time_entries.view_all',
                'description' => 'Ver entradas de tiempo de todos los usuarios',
            ],
            [
                'group' => 'time_entries',
                'name' => 'Crear entradas',
                'slug' => 'time_entries.create',
                'description' => 'Crear entradas de tiempo',
            ],
            [
                'group' => 'time_entries',
                'name' => 'Editar entradas propias',
                'slug' => 'time_entries.edit_own',
                'description' => 'Editar sus propias entradas de tiempo',
            ],
            [
                'group' => 'time_entries',
                'name' => 'Editar todas las entradas',
                'slug' => 'time_entries.edit_all',
                'description' => 'Editar entradas de tiempo de cualquier usuario',
            ],
            [
                'group' => 'time_entries',
                'name' => 'Eliminar entradas',
                'slug' => 'time_entries.delete',
                'description' => 'Eliminar entradas de tiempo',
            ],

            // Approvals
            [
                'group' => 'approvals',
                'name' => 'Aprobar entradas',
                'slug' => 'approvals.approve_time',
                'description' => 'Aprobar o rechazar entradas de tiempo',
            ],
            [
                'group' => 'approvals',
                'name' => 'Aprobar vacaciones',
                'slug' => 'approvals.approve_vacations',
                'description' => 'Aprobar o rechazar solicitudes de vacaciones',
            ],

            // Reports
            [
                'group' => 'reports',
                'name' => 'Ver reportes propios',
                'slug' => 'reports.view_own',
                'description' => 'Ver sus propios reportes',
            ],
            [
                'group' => 'reports',
                'name' => 'Ver todos los reportes',
                'slug' => 'reports.view_all',
                'description' => 'Ver reportes de todos los usuarios',
            ],
            [
                'group' => 'reports',
                'name' => 'Exportar reportes',
                'slug' => 'reports.export',
                'description' => 'Exportar reportes a PDF/Excel',
            ],

            // Reminders
            [
                'group' => 'reminders',
                'name' => 'Ver recordatorios',
                'slug' => 'reminders.view',
                'description' => 'Ver recordatorios',
            ],
            [
                'group' => 'reminders',
                'name' => 'Crear recordatorios',
                'slug' => 'reminders.create',
                'description' => 'Crear nuevos recordatorios',
            ],
            [
                'group' => 'reminders',
                'name' => 'Editar recordatorios',
                'slug' => 'reminders.edit',
                'description' => 'Editar recordatorios existentes',
            ],
            [
                'group' => 'reminders',
                'name' => 'Eliminar recordatorios',
                'slug' => 'reminders.delete',
                'description' => 'Eliminar recordatorios',
            ],

            // Shifts
            [
                'group' => 'shifts',
                'name' => 'Ver horarios',
                'slug' => 'shifts.view',
                'description' => 'Ver plantillas de horarios',
            ],
            [
                'group' => 'shifts',
                'name' => 'Crear horarios',
                'slug' => 'shifts.create',
                'description' => 'Crear nuevas plantillas de horarios',
            ],
            [
                'group' => 'shifts',
                'name' => 'Editar horarios',
                'slug' => 'shifts.edit',
                'description' => 'Editar plantillas de horarios',
            ],
            [
                'group' => 'shifts',
                'name' => 'Eliminar horarios',
                'slug' => 'shifts.delete',
                'description' => 'Eliminar plantillas de horarios',
            ],
            [
                'group' => 'shifts',
                'name' => 'Asignar turnos',
                'slug' => 'shifts.assign',
                'description' => 'Asignar turnos a usuarios',
            ],

            // Vacations
            [
                'group' => 'vacations',
                'name' => 'Ver vacaciones propias',
                'slug' => 'vacations.view_own',
                'description' => 'Ver sus propias solicitudes de vacaciones',
            ],
            [
                'group' => 'vacations',
                'name' => 'Ver todas las vacaciones',
                'slug' => 'vacations.view_all',
                'description' => 'Ver solicitudes de vacaciones de todos',
            ],
            [
                'group' => 'vacations',
                'name' => 'Solicitar vacaciones',
                'slug' => 'vacations.request',
                'description' => 'Crear solicitudes de vacaciones',
            ],
            [
                'group' => 'vacations',
                'name' => 'Cancelar vacaciones',
                'slug' => 'vacations.cancel',
                'description' => 'Cancelar solicitudes de vacaciones',
            ],

            // Audit
            [
                'group' => 'audit',
                'name' => 'Ver auditoría',
                'slug' => 'audit.view',
                'description' => 'Ver registros de auditoría',
            ],
            [
                'group' => 'audit',
                'name' => 'Exportar auditoría',
                'slug' => 'audit.export',
                'description' => 'Exportar registros de auditoría',
            ],

            // Company
            [
                'group' => 'company',
                'name' => 'Ver configuración',
                'slug' => 'company.view',
                'description' => 'Ver configuración de la empresa',
            ],
            [
                'group' => 'company',
                'name' => 'Editar configuración',
                'slug' => 'company.edit',
                'description' => 'Editar configuración de la empresa',
            ],

            // Roles
            [
                'group' => 'roles',
                'name' => 'Ver roles',
                'slug' => 'roles.view',
                'description' => 'Ver roles y permisos',
            ],
            [
                'group' => 'roles',
                'name' => 'Crear roles',
                'slug' => 'roles.create',
                'description' => 'Crear nuevos roles',
            ],
            [
                'group' => 'roles',
                'name' => 'Editar roles',
                'slug' => 'roles.edit',
                'description' => 'Editar roles existentes',
            ],
            [
                'group' => 'roles',
                'name' => 'Eliminar roles',
                'slug' => 'roles.delete',
                'description' => 'Eliminar roles',
            ],
            [
                'group' => 'roles',
                'name' => 'Asignar permisos',
                'slug' => 'roles.assign_permissions',
                'description' => 'Asignar permisos a roles',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }

        $this->command->info('Permisos creados exitosamente.');
    }
}
