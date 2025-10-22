# 📖 Documentación API con Swagger/OpenAPI

## 🚀 Acceso Rápido

**Swagger UI:** [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation)  
**JSON OpenAPI:** [http://localhost:8000/docs/api-docs.json](http://localhost:8000/docs/api-docs.json)  
**Frontend Docs:** [http://localhost:3001/api-docs](http://localhost:3001/api-docs)

## 📝 ¿Qué es Swagger?

**Swagger/OpenAPI** es una herramienta que:
- ✅ Documenta todos los endpoints de tu API
- ✅ Permite **probar** los endpoints desde el navegador
- ✅ Genera automáticamente ejemplos de código
- ✅ Valida requests y responses
- ✅ Es el estándar de la industria

## 🎯 Cómo Usar

### 1. Generar Documentación

```bash
# Regenerar documentación después de cambios
php artisan l5-swagger:generate

# Limpiar caché
php artisan l5-swagger:generate --clear
```

### 2. Probar Endpoints

1. Abre [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation)
2. Haz clic en **"Authorize"** (candado verde)
3. Pega tu token: `Bearer YOUR_TOKEN_HERE`
4. Click en "Authorize" y "Close"
5. Ahora puedes probar cualquier endpoint haciendo clic en "Try it out"

### 3. Obtener un Token

```bash
# Opción 1: Desde curl
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'

# Opción 2: Desde Swagger UI
# Ve a POST /auth/login, haz clic en "Try it out", ingresa credenciales y ejecuta
```

## 📚 Cómo Documentar un Endpoint

### Ejemplo Básico:

```php
/**
 * @OA\Get(
 *     path="/users",
 *     tags={"Users"},
 *     summary="Listar usuarios",
 *     description="Obtiene todos los usuarios de la empresa",
 *     security={{"sanctum": {}}},
 *     @OA\Response(
 *         response=200,
 *         description="Lista de usuarios",
 *         @OA\JsonContent(
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/User")
 *         )
 *     ),
 *     @OA\Response(
 *         response=401,
 *         description="No autenticado"
 *     )
 * )
 */
public function index()
{
    // ...
}
```

### Ejemplo con Parámetros:

```php
/**
 * @OA\Get(
 *     path="/users/{id}",
 *     tags={"Users"},
 *     summary="Obtener usuario por ID",
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="ID del usuario",
 *         @OA\Schema(type="integer", example=1)
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Usuario encontrado",
 *         @OA\JsonContent(ref="#/components/schemas/User")
 *     ),
 *     @OA\Response(response=404, description="Usuario no encontrado")
 * )
 */
public function show($id)
{
    // ...
}
```

### Ejemplo con Request Body:

```php
/**
 * @OA\Post(
 *     path="/users",
 *     tags={"Users"},
 *     summary="Crear usuario",
 *     security={{"sanctum": {}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name", "email", "password"},
 *             @OA\Property(property="name", type="string", example="Juan Pérez"),
 *             @OA\Property(property="email", type="string", format="email", example="juan@example.com"),
 *             @OA\Property(property="password", type="string", format="password", example="secreto123"),
 *             @OA\Property(property="role", type="string", enum={"admin","manager","employee"}, example="employee")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Usuario creado",
 *         @OA\JsonContent(ref="#/components/schemas/User")
 *     ),
 *     @OA\Response(response=422, description="Error de validación")
 * )
 */
public function store(Request $request)
{
    // ...
}
```

### Definir un Schema Reutilizable:

```php
/**
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     title="User",
 *     description="Modelo de usuario",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Juan Pérez"),
 *     @OA\Property(property="email", type="string", format="email", example="juan@example.com"),
 *     @OA\Property(property="role", type="string", enum={"admin","manager","employee"}, example="employee"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
 * )
 */
```

## 🎨 Tags Disponibles

Los endpoints están organizados por tags:

- **Authentication** - Login, registro, logout
- **Users** - Gestión de usuarios
- **Companies** - Gestión de empresas
- **Time Entries** - Control de asistencia
- **Approvals** - Aprobaciones
- **Reports** - Reportes
- **Reminders** - Recordatorios
- **Shifts** - Turnos
- **Audit** - Auditoría
- **Notifications** - Notificaciones
- **Dashboard** - Dashboard

## 📦 Estructura de Respuestas

### Success Response (200/201):
```json
{
  "success": true,
  "message": "Operación exitosa",
  "data": { /* ... */ }
}
```

### Error Response (4xx/5xx):
```json
{
  "success": false,
  "message": "Descripción del error",
  "errors": {
    "campo": ["Error de validación"]
  }
}
```

## 🔐 Autenticación

Todos los endpoints protegidos requieren el header:
```
Authorization: Bearer {token}
```

En Swagger UI:
1. Click en el botón **"Authorize"** (🔒)
2. Ingresa: `Bearer {tu_token_aqui}`
3. Click "Authorize"

## 🛠️ Configuración

El archivo de configuración está en: `config/l5-swagger.php`

Opciones importantes:
```php
'api' => [
    'title' => 'FullControl API',        // Título de la API
    'version' => '1.0.0',                 // Versión
    'description' => 'API REST...',       // Descripción
],
'routes' => [
    'api' => 'api/documentation',         // URL de Swagger UI
],
```

## 📝 Anotaciones Comunes

### Tipos de Métodos HTTP:
- `@OA\Get` - Obtener recursos
- `@OA\Post` - Crear recursos
- `@OA\Put` - Actualizar recursos (completo)
- `@OA\Patch` - Actualizar recursos (parcial)
- `@OA\Delete` - Eliminar recursos

### Tipos de Parámetros:
- `in="path"` - En la URL (/users/{id})
- `in="query"` - Query string (?page=1)
- `in="header"` - En headers
- `in="cookie"` - En cookies

### Tipos de Datos:
- `type="string"` - Texto
- `type="integer"` - Entero
- `type="number"` - Número (float)
- `type="boolean"` - true/false
- `type="array"` - Array
- `type="object"` - Objeto

### Formatos Comunes:
- `format="email"` - Email
- `format="password"` - Password (oculto)
- `format="date"` - Fecha (YYYY-MM-DD)
- `format="date-time"` - Fecha y hora ISO 8601

## 🚀 Comandos Útiles

```bash
# Generar documentación
php artisan l5-swagger:generate

# Limpiar y regenerar
php artisan l5-swagger:generate --clear

# Publicar vistas (para personalizar)
php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider"

# Ver rutas de Swagger
php artisan route:list | grep swagger
```

## 📊 Estado de Documentación

### ✅ Documentados:
- Authentication (Login, Register, Logout)

### ⚠️ Pendientes:
- Users (10 endpoints)
- Time Entries (8 endpoints)
- Approvals (5 endpoints)
- Reports (5 endpoints)
- Reminders (7 endpoints)
- Shifts (10 endpoints)
- Audit (7 endpoints)
- Notifications (6 endpoints)
- Dashboard (1 endpoint)

**Total: ~56 endpoints pendientes**

## 🎯 Próximos Pasos

1. Documentar todos los controllers restantes
2. Agregar ejemplos de respuesta reales
3. Incluir códigos de error específicos
4. Agregar rate limiting info
5. Documentar webhooks (si aplica)

## 🔗 Enlaces Útiles

- [OpenAPI Specification](https://swagger.io/specification/)
- [L5-Swagger Documentation](https://github.com/DarkaOnLine/L5-Swagger)
- [Swagger Editor](https://editor.swagger.io/)
- [Swagger Codegen](https://swagger.io/tools/swagger-codegen/)

---

**¡La documentación está lista para usar!** 🎉

Accede a: [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation)
