# Laravel Scheduler - Sistema de Tareas Programadas

## 🎯 Descripción

El Laravel Scheduler está configurado para ejecutar tareas automáticas en el sistema FullControl.

## 📋 Tareas Programadas

### 1. Procesar Recordatorios
- **Comando:** `php artisan reminders:process`
- **Frecuencia:** Cada minuto (`* * * * *`)
- **Descripción:** Procesa y envía todos los recordatorios programados
- **Características:**
  - Verifica recordatorios activos
  - Evalúa frecuencia (diaria, semanal, mensual)
  - Envía notificaciones a destinatarios
  - Registra última ejecución
  - Sin overlapping (no se ejecuta si ya hay una instancia corriendo)

### 2. Limpiar Logs de Auditoría
- **Comando:** `php artisan audit:clean --days=365`
- **Frecuencia:** Mensual, primer día a las 2 AM (`0 2 1 * *`)
- **Descripción:** Elimina logs de auditoría mayores a 365 días
- **Características:**
  - Mantiene el sistema liviano
  - Cumple con políticas de retención de datos
  - Ejecuta fuera del horario laboral

## 🚀 Uso en Desarrollo

### Iniciar el Scheduler
```bash
php artisan schedule:work
```

Este comando ejecutará el scheduler cada minuto en primer plano. Ideal para desarrollo.

### Ver Tareas Programadas
```bash
php artisan schedule:list
```

### Ejecutar Manualmente
```bash
# Ejecutar todas las tareas que deben correrse ahora
php artisan schedule:run

# Ejecutar solo una tarea específica
php artisan schedule:test reminders:process
```

## 🔧 Comandos Útiles

### Recordatorios

#### Procesar recordatorios (con opciones)
```bash
# Procesar normalmente
php artisan reminders:process

# Dry run (no envía, solo muestra qué se enviaría)
php artisan reminders:process --dry-run

# Forzar envío aunque ya se haya enviado hoy
php artisan reminders:process --force
```

#### Probar un recordatorio específico
```bash
php artisan reminders:test [ID]

# Ejemplo
php artisan reminders:test 1
```

### Auditoría

#### Limpiar logs antiguos
```bash
# Limpiar logs mayores a 365 días
php artisan audit:clean --days=365

# Dry run (ver qué se eliminaría sin eliminar)
php artisan audit:clean --days=365 --dry-run

# Personalizar días
php artisan audit:clean --days=180
```

## 🌐 Uso en Producción

### Configurar Crontab (Linux/Mac)

1. Editar crontab:
```bash
crontab -e
```

2. Agregar esta línea:
```bash
* * * * * cd /ruta/completa/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

3. Guardar y salir.

### Configurar Task Scheduler (Windows)

1. Abrir "Programador de tareas"
2. Crear tarea básica
3. Configurar para ejecutarse cada minuto
4. Acción: Ejecutar programa
5. Programa: `php.exe`
6. Argumentos: `artisan schedule:run`
7. Directorio: Ruta completa al proyecto

## 📊 Monitoreo

### Ver logs del scheduler
```bash
# Ver logs de Laravel
tail -f storage/logs/laravel.log

# Buscar logs de reminders
grep "Reminders" storage/logs/laravel.log

# Buscar logs de audit
grep "audit" storage/logs/laravel.log
```

### Verificar última ejecución
```sql
-- Ver recordatorios y su última ejecución
SELECT id, type, frequency, time, last_sent_at, is_active 
FROM reminders 
WHERE is_active = 1;

-- Ver logs de auditoría recientes
SELECT action, description, created_at 
FROM audit_logs 
ORDER BY created_at DESC 
LIMIT 20;
```

## ⚙️ Configuración Avanzada

### Modificar Frecuencias

Editar `routes/console.php`:

```php
// Cada 5 minutos
Schedule::command('reminders:process')->everyFiveMinutes();

// Cada hora
Schedule::command('reminders:process')->hourly();

// Diario a las 9 AM
Schedule::command('reminders:process')->dailyAt('09:00');

// Lunes a Viernes a las 8 AM
Schedule::command('reminders:process')
    ->weekdays()
    ->dailyAt('08:00');
```

### Expresiones Cron Comunes

```
* * * * *     - Cada minuto
*/5 * * * *   - Cada 5 minutos
0 * * * *     - Cada hora
0 0 * * *     - Diario a medianoche
0 9 * * *     - Diario a las 9 AM
0 0 * * 0     - Semanal (domingos a medianoche)
0 0 1 * *     - Mensual (primer día a medianoche)
0 0 1 1 *     - Anual (1 de enero a medianoche)
```

## 🐛 Troubleshooting

### El scheduler no se ejecuta

1. Verificar que el cron esté configurado:
```bash
crontab -l
```

2. Verificar permisos de ejecución:
```bash
chmod +x artisan
```

3. Verificar logs:
```bash
tail -f storage/logs/laravel.log
```

### Los recordatorios no se envían

1. Verificar que estén activos:
```bash
php artisan tinker
>>> App\Models\Reminder::where('is_active', true)->get()
```

2. Verificar la hora configurada:
```bash
# Ver hora actual del servidor
date

# Ver recordatorios pendientes
php artisan reminders:process --dry-run
```

3. Probar manualmente:
```bash
php artisan reminders:test [ID]
```

## 📈 Mejoras Futuras

- [ ] Dashboard web para monitorear el scheduler
- [ ] Notificaciones cuando una tarea falla
- [ ] Logs detallados por tarea
- [ ] Pausar/reanudar tareas desde la UI
- [ ] Programar tareas desde la UI
- [ ] Estadísticas de ejecución
- [ ] Alertas por email/Slack cuando hay errores

## 🔗 Enlaces Útiles

- [Laravel Scheduling Documentation](https://laravel.com/docs/scheduling)
- [Crontab Generator](https://crontab.guru/)
- [Task Scheduler (Windows)](https://docs.microsoft.com/en-us/windows/win32/taskschd/task-scheduler-start-page)
