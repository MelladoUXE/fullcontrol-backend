<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="FullControl API",
 *     description="API REST para el sistema de control horario FullControl",
 *     @OA\Contact(
 *         email="admin@fullcontrol.com",
 *         name="Soporte FullControl"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 * 
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Servidor de desarrollo"
 * )
 * 
 * @OA\Server(
 *     url="https://api.fullcontrol.com",
 *     description="Servidor de producción"
 * )
 * 
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Token de autenticación Sanctum"
 * )
 * 
 * @OA\Tag(
 *     name="Authentication",
 *     description="Endpoints de autenticación y gestión de sesiones"
 * )
 * 
 * @OA\Tag(
 *     name="Users",
 *     description="Gestión de usuarios y empleados"
 * )
 * 
 * @OA\Tag(
 *     name="Companies",
 *     description="Gestión de empresas"
 * )
 * 
 * @OA\Tag(
 *     name="Time Entries",
 *     description="Control de asistencia y fichajes"
 * )
 * 
 * @OA\Tag(
 *     name="Approvals",
 *     description="Aprobaciones de registros"
 * )
 * 
 * @OA\Tag(
 *     name="Reports",
 *     description="Generación de reportes"
 * )
 * 
 * @OA\Tag(
 *     name="Reminders",
 *     description="Sistema de recordatorios automáticos"
 * )
 * 
 * @OA\Tag(
 *     name="Shifts",
 *     description="Plantillas y asignación de turnos"
 * )
 * 
 * @OA\Tag(
 *     name="Audit",
 *     description="Logs y auditoría del sistema"
 * )
 * 
 * @OA\Tag(
 *     name="Notifications",
 *     description="Sistema de notificaciones"
 * )
 * 
 * @OA\Tag(
 *     name="Dashboard",
 *     description="Estadísticas y métricas del dashboard"
 * )
 */
abstract class Controller
{
    //
}
