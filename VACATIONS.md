# 🏖️ Sistema de Gestión de Vacaciones

Sistema completo para gestionar solicitudes de ausencias, vacaciones, permisos y días libres.

## ✨ Características

### Para Empleados:
- ✅ **Solicitar ausencias** - Vacaciones, enfermedad, personal, sin goce de sueldo
- ✅ **Ver balance** - Días totales, usados, pendientes y disponibles
- ✅ **Cancelar solicitudes** - Pendientes o aprobadas (antes de iniciar)
- ✅ **Historial completo** - Todas las solicitudes con estado y detalles
- ✅ **Filtros avanzados** - Por estado (pendiente, aprobada, rechazada, cancelada)

### Para Managers/Admins:
- ✅ **Aprobar/Rechazar** - Gestión de solicitudes pendientes
- ✅ **Agregar notas** - Comentarios en aprobaciones/rechazos
- ✅ **Vista consolidada** - Todas las solicitudes del equipo
- ✅ **Estadísticas** - Métricas por tipo, mes, usuario
- ✅ **Calendario del equipo** - Ver quién está de vacaciones

### Automático:
- ✅ **Cálculo de días hábiles** - Solo cuenta lunes a viernes
- ✅ **Validación de solapamiento** - Previene solicitudes duplicadas
- ✅ **Control de balance** - Verifica días disponibles automáticamente
- ✅ **Auditoría completa** - Registra todas las acciones
- ✅ **Integración con usuarios** - Tracking de días usados por año

## 📊 Tipos de Ausencias

| Tipo | Descripción | Afecta Balance |
|------|-------------|----------------|
| **Vacaciones** | Vacaciones anuales | ✅ Sí |
| **Enfermedad** | Incapacidad médica | ❌ No |
| **Personal** | Asuntos personales | ❌ No |
| **Sin goce de sueldo** | Permiso no pagado | ❌ No |
| **Otro** | Otros tipos de ausencia | ❌ No |

## 🔄 Estados de Solicitud

| Estado | Descripción | Acciones Disponibles |
|--------|-------------|---------------------|
| **Pendiente** | Esperando aprobación | Aprobar, Rechazar, Cancelar (empleado) |
| **Aprobada** | Aprobada por manager | Cancelar (empleado, antes de iniciar) |
| **Rechazada** | Rechazada por manager | Ver motivo |
| **Cancelada** | Cancelada por empleado | Ninguna |

## 📝 Proceso de Solicitud

### 1. Empleado Crea Solicitud
```
1. Va a /vacations
2. Click en "Nueva Solicitud"
3. Completa el formulario:
   - Tipo de ausencia
   - Fecha de inicio
   - Fecha de fin
   - Motivo (opcional)
   - Notas adicionales (opcional)
4. Click en "Crear Solicitud"
```

**Validaciones automáticas:**
- ✅ Fecha de inicio no puede ser en el pasado
- ✅ Fecha de fin debe ser posterior a la de inicio
- ✅ No puede solapar con otras solicitudes
- ✅ Debe tener días disponibles (si es tipo "vacation")

### 2. Manager Aprueba/Rechaza
```
1. Va a /vacations/approvals
2. Revisa las solicitudes pendientes
3. Click en "Aprobar" o "Rechazar"
4. Agrega notas (opcional en aprobación, obligatorio en rechazo)
5. Confirma la acción
```

**Efectos de la aprobación:**
- ✅ Estado cambia a "Aprobada"
- ✅ Se incrementan los días usados del empleado
- ✅ Se registra en auditoría
- ✅ Empleado recibe notificación (cuando esté implementado)

**Efectos del rechazo:**
- ✅ Estado cambia a "Rechazada"
- ✅ Se guarda el motivo del rechazo
- ✅ Se registra en auditoría
- ✅ Empleado recibe notificación (cuando esté implementado)

### 3. Empleado Cancela (Opcional)
```
1. Va a /vacations
2. Encuentra la solicitud
3. Click en "Cancelar"
4. Confirma la acción
```

**Condiciones para cancelar:**
- ✅ Estado debe ser "Pendiente", o
- ✅ Estado "Aprobada" pero aún no ha iniciado

**Efectos de la cancelación:**
- ✅ Estado cambia a "Cancelada"
- ✅ Si estaba aprobada, se decrementan los días usados
- ✅ Se registra en auditoría

## 🗄️ Estructura de Base de Datos

### Tabla: `vacations`

```sql
CREATE TABLE vacations (
    id BIGINT PRIMARY KEY,
    company_id BIGINT,           -- Empresa
    user_id BIGINT,              -- Empleado solicitante
    start_date DATE,             -- Fecha de inicio
    end_date DATE,               -- Fecha de fin
    days INTEGER,                -- Días hábiles calculados
    type ENUM,                   -- Tipo de ausencia
    status ENUM,                 -- Estado
    reason TEXT,                 -- Motivo (opcional)
    notes TEXT,                  -- Notas del empleado (opcional)
    approver_id BIGINT,          -- Quien aprobó/rechazó
    approved_at TIMESTAMP,       -- Cuándo se aprobó/rechazó
    rejection_reason TEXT,       -- Motivo de rechazo
    approver_notes TEXT,         -- Notas del aprobador
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Tabla: `users` (campos agregados)

```sql
ALTER TABLE users ADD COLUMN vacation_days_per_year INTEGER DEFAULT 0;
ALTER TABLE users ADD COLUMN vacation_days_used INTEGER DEFAULT 0;
```

## 🔌 API Endpoints

### Empleados

#### `GET /api/vacations`
Obtiene todas las solicitudes del empleado (o todas si es manager/admin)

**Query Parameters:**
- `status` - Filtrar por estado (pending, approved, rejected, cancelled)
- `type` - Filtrar por tipo (vacation, sick, personal, unpaid, other)
- `start_date` - Filtrar por rango de fechas (inicio)
- `end_date` - Filtrar por rango de fechas (fin)
- `upcoming` - Solo futuras (boolean)
- `current` - Solo actuales (boolean)
- `per_page` - Registros por página (default: 20)

**Response:**
```json
{
  "success": true,
  "data": {
    "data": [/* vacations */],
    "total": 10,
    "per_page": 20,
    "current_page": 1
  }
}
```

#### `POST /api/vacations`
Crea una nueva solicitud de vacaciones

**Body:**
```json
{
  "start_date": "2025-12-20",
  "end_date": "2025-12-31",
  "type": "vacation",
  "reason": "Viaje familiar",
  "notes": "Contactar a Juan en caso de emergencia"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Solicitud de vacaciones creada exitosamente.",
  "data": {/* vacation object */}
}
```

#### `GET /api/vacations/balance`
Obtiene el balance de vacaciones del empleado

**Response:**
```json
{
  "success": true,
  "data": {
    "total": 20,
    "used": 5,
    "pending": 3,
    "available": 12
  }
}
```

#### `POST /api/vacations/{id}/cancel`
Cancela una solicitud

**Response:**
```json
{
  "success": true,
  "message": "Solicitud cancelada exitosamente.",
  "data": {/* vacation object */}
}
```

### Managers/Admins

#### `GET /api/vacations/pending-approvals`
Obtiene solicitudes pendientes de aprobación

**Query Parameters:**
- `per_page` - Registros por página (default: 20)

**Response:**
```json
{
  "success": true,
  "data": {
    "data": [/* pending vacations */],
    "total": 5
  }
}
```

#### `POST /api/vacations/{id}/approve`
Aprueba una solicitud

**Body:**
```json
{
  "notes": "Aprobado. Disfruta tus vacaciones"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Solicitud aprobada exitosamente.",
  "data": {/* vacation object */}
}
```

#### `POST /api/vacations/{id}/reject`
Rechaza una solicitud

**Body:**
```json
{
  "reason": "No hay cobertura disponible en esas fechas",
  "notes": "Intenta solicitar en enero"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Solicitud rechazada.",
  "data": {/* vacation object */}
}
```

#### `GET /api/vacations/statistics`
Obtiene estadísticas de la empresa

**Query Parameters:**
- `year` - Año (default: año actual)

**Response:**
```json
{
  "success": true,
  "data": {
    "total_requests": 45,
    "pending": 5,
    "approved": 35,
    "rejected": 3,
    "cancelled": 2,
    "total_days": 340,
    "by_type": {
      "vacation": 30,
      "sick": 10,
      "personal": 5
    },
    "by_month": {
      "2025-01": 5,
      "2025-02": 3,
      "2025-03": 7
    }
  }
}
```

#### `GET /api/vacations/calendar`
Obtiene calendario de vacaciones del equipo

**Query Parameters:**
- `start_date` - Fecha de inicio (default: inicio del mes actual)
- `end_date` - Fecha de fin (default: fin del mes actual)

**Response:**
```json
{
  "success": true,
  "data": {
    "2025-12-20": [
      {
        "vacation_id": 1,
        "user_id": 5,
        "user_name": "Juan Pérez",
        "type": "vacation",
        "type_label": "Vacaciones"
      }
    ]
  }
}
```

#### `GET /api/vacations/upcoming`
Obtiene vacaciones próximas

**Query Parameters:**
- `days` - Días hacia adelante (default: 30)

**Response:**
```json
{
  "success": true,
  "data": [/* upcoming vacations */]
}
```

#### `GET /api/vacations/current`
Obtiene quién está de vacaciones hoy

**Response:**
```json
{
  "success": true,
  "data": [/* current vacations */]
}
```

## 🎨 Páginas Frontend

### `/vacations`
Página principal para empleados

**Características:**
- 📊 Card de balance con 4 métricas
- 🔍 Filtros por estado (Todas, Pendientes, Aprobadas, Rechazadas)
- ➕ Botón para crear nueva solicitud
- 📝 Lista de solicitudes con badges de tipo y estado
- ❌ Botón de cancelar (si aplica)
- 📅 Fechas formateadas en español
- 👤 Información del aprobador (si aplica)
- 💬 Motivo de rechazo (si aplica)

**Modal de creación:**
- Select de tipo de ausencia
- Date picker de inicio
- Date picker de fin
- Input de motivo (opcional)
- Textarea de notas (opcional)
- Validación en tiempo real

### `/vacations/approvals`
Página de aprobaciones para managers/admins

**Características:**
- 📊 Contador de solicitudes pendientes
- 👥 Cards de empleados con información detallada
- ✅ Botón de aprobar (verde)
- ❌ Botón de rechazar (rojo)
- 📅 Fechas con día de la semana
- 💬 Motivos y notas del empleado

**Modal de aprobación:**
- Resumen de la solicitud
- Textarea para notas del aprobador (opcional)
- Botón de confirmar (verde)

**Modal de rechazo:**
- Resumen de la solicitud
- Textarea para motivo (obligatorio)
- Textarea para notas adicionales (opcional)
- Botón de confirmar (rojo)

## ⚙️ Configuración Inicial

### 1. Backend
Las migraciones ya están corridas, pero si necesitas rehacer:

```bash
cd backend/laravel
php artisan migrate
```

### 2. Configurar Días de Vacaciones

Asigna días de vacaciones a un usuario:

```sql
UPDATE users SET vacation_days_per_year = 20 WHERE id = 1;
```

O mediante código:
```php
$user = User::find(1);
$user->vacation_days_per_year = 20;
$user->save();
```

### 3. Probar el Sistema

```bash
# 1. Crear solicitud
POST /api/vacations
{
  "start_date": "2025-12-20",
  "end_date": "2025-12-31",
  "type": "vacation",
  "reason": "Vacaciones de fin de año"
}

# 2. Como manager, aprobar
POST /api/vacations/1/approve
{
  "notes": "Aprobado"
}

# 3. Ver balance actualizado
GET /api/vacations/balance
```

## 📈 Métricas y Reportes

### Balance Individual
```php
$balance = $vacationService->getVacationBalance($user);
// ['total' => 20, 'used' => 5, 'pending' => 3, 'available' => 12]
```

### Estadísticas de Empresa
```php
$stats = $vacationService->getCompanyStatistics($companyId, 2025);
// ['total_requests' => 45, 'approved' => 35, 'total_days' => 340, ...]
```

### Calendario del Equipo
```php
$calendar = $vacationService->getVacationCalendar(
    $companyId,
    Carbon::parse('2025-12-01'),
    Carbon::parse('2025-12-31')
);
// ['2025-12-20' => [user1, user2], '2025-12-21' => [user1], ...]
```

## 🔐 Permisos y Seguridad

### Empleados pueden:
- ✅ Ver sus propias solicitudes
- ✅ Crear solicitudes nuevas
- ✅ Cancelar sus solicitudes (si aplica)
- ✅ Ver su balance de vacaciones

### Managers/Admins pueden:
- ✅ Todo lo anterior
- ✅ Ver solicitudes de todos los empleados
- ✅ Aprobar solicitudes pendientes
- ✅ Rechazar solicitudes pendientes
- ✅ Ver estadísticas de la empresa
- ✅ Ver calendario del equipo

### Validaciones de Seguridad:
- ✅ Solo puedes cancelar tus propias solicitudes
- ✅ Solo managers/admins pueden aprobar/rechazar
- ✅ No puedes aprobar tus propias solicitudes
- ✅ Solo puedes ver datos de tu empresa

## 🎯 Próximas Mejoras

- [ ] **Notificaciones por email** cuando se aprueba/rechaza
- [ ] **Dashboard de equipo** con vista de calendario mensual
- [ ] **Exportar a PDF/Excel** reportes de vacaciones
- [ ] **Días festivos** configurables por empresa
- [ ] **Aprobadores múltiples** (cadena de aprobación)
- [ ] **Políticas de vacaciones** configurables
- [ ] **Integración con nómina** para cálculo de pagos
- [ ] **Vista de planificación** para evitar solapamientos

## 🐛 Troubleshooting

### "No tienes suficientes días disponibles"
**Solución:** Configura `vacation_days_per_year` en la tabla users.

### "Ya tienes una solicitud en este periodo"
**Solución:** Verifica que no haya solapamiento con otras solicitudes (pending o approved).

### "Solo se pueden aprobar solicitudes pendientes"
**Solución:** Verifica que el estado sea "pending" antes de aprobar.

### "Esta solicitud no puede ser cancelada"
**Solución:** Solo puedes cancelar solicitudes "pending" o "approved" que aún no han iniciado.

---

## 📞 Soporte

Para dudas o problemas, consulta:
- Documentación de API: `/api-docs`
- Auditoría: `/audit`
- Logs de Laravel: `storage/logs/laravel.log`

**¡Sistema de vacaciones listo para usar!** 🏖️✨
