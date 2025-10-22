<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * @OA\Tag(
 *     name="Roles",
 *     description="Gestión de roles y permisos"
 * )
 */
class RoleController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/roles",
     *     tags={"Roles"},
     *     summary="Listar roles",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="company_id",
     *         in="query",
     *         description="Filtrar por empresa",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="is_system",
     *         in="query",
     *         description="Filtrar roles del sistema",
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Response(response=200, description="Lista de roles")
     * )
     */
    public function index(Request $request)
    {
        $query = Role::with(['permissions']);

        // Filter by company (if not admin)
        if ($request->user()->isAdmin()) {
            if ($request->has('company_id')) {
                $query->forCompany($request->company_id);
            }
        } else {
            $query->forCompany($request->user()->company_id);
        }

        // Filter by system/custom roles
        if ($request->has('is_system')) {
            if ($request->boolean('is_system')) {
                $query->system();
            } else {
                $query->custom();
            }
        }

        $roles = $query->get();

        return response()->json($roles);
    }

    /**
     * @OA\Post(
     *     path="/api/roles",
     *     tags={"Roles"},
     *     summary="Crear nuevo rol",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Supervisor"),
     *             @OA\Property(property="description", type="string", example="Supervisor de equipo"),
     *             @OA\Property(property="permissions", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(response=201, description="Rol creado"),
     *     @OA\Response(response=422, description="Validación fallida")
     * )
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $slug = Str::slug($request->name);
        
        // Check if role with this slug already exists for this company
        $exists = Role::where('slug', $slug)
            ->where(function ($query) use ($request) {
                $query->where('company_id', $request->user()->company_id)
                    ->orWhereNull('company_id');
            })
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Ya existe un rol con este nombre'
            ], 422);
        }

        $role = Role::create([
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description,
            'company_id' => $request->user()->company_id,
            'is_system' => false,
        ]);

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        $role->load('permissions');

        return response()->json($role, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     summary="Obtener rol específico",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Detalles del rol"),
     *     @OA\Response(response=404, description="Rol no encontrado")
     * )
     */
    public function show(Request $request, Role $role)
    {
        // Check access
        if (!$request->user()->isAdmin() && $role->company_id !== $request->user()->company_id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $role->load(['permissions', 'users']);

        return response()->json($role);
    }

    /**
     * @OA\Put(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     summary="Actualizar rol",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="permissions", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(response=200, description="Rol actualizado"),
     *     @OA\Response(response=403, description="No autorizado"),
     *     @OA\Response(response=404, description="Rol no encontrado")
     * )
     */
    public function update(Request $request, Role $role)
    {
        // Check access
        if (!$request->user()->isAdmin() && $role->company_id !== $request->user()->company_id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // System roles cannot be modified
        if ($role->is_system) {
            return response()->json(['message' => 'Los roles del sistema no se pueden modificar'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if ($request->has('name')) {
            $slug = Str::slug($request->name);
            
            // Check if role with this slug already exists for this company (excluding current role)
            $exists = Role::where('slug', $slug)
                ->where('id', '!=', $role->id)
                ->where(function ($query) use ($role) {
                    $query->where('company_id', $role->company_id)
                        ->orWhereNull('company_id');
                })
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'Ya existe un rol con este nombre'
                ], 422);
            }

            $role->name = $request->name;
            $role->slug = $slug;
        }

        if ($request->has('description')) {
            $role->description = $request->description;
        }

        $role->save();

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        $role->load('permissions');

        return response()->json($role);
    }

    /**
     * @OA\Delete(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     summary="Eliminar rol",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=204, description="Rol eliminado"),
     *     @OA\Response(response=403, description="No autorizado"),
     *     @OA\Response(response=404, description="Rol no encontrado")
     * )
     */
    public function destroy(Request $request, Role $role)
    {
        // Check access
        if (!$request->user()->isAdmin() && $role->company_id !== $request->user()->company_id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // System roles cannot be deleted
        if ($role->is_system) {
            return response()->json(['message' => 'Los roles del sistema no se pueden eliminar'], 403);
        }

        // Check if role has users
        if ($role->users()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar un rol que tiene usuarios asignados'
            ], 422);
        }

        $role->delete();

        return response()->json(null, 204);
    }

    /**
     * @OA\Post(
     *     path="/api/roles/{id}/permissions",
     *     tags={"Roles"},
     *     summary="Asignar permisos a un rol",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"permissions"},
     *             @OA\Property(property="permissions", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(response=200, description="Permisos asignados"),
     *     @OA\Response(response=403, description="No autorizado")
     * )
     */
    public function assignPermissions(Request $request, Role $role)
    {
        // Check access
        if (!$request->user()->isAdmin() && $role->company_id !== $request->user()->company_id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // System roles cannot be modified
        if ($role->is_system) {
            return response()->json(['message' => 'Los roles del sistema no se pueden modificar'], 403);
        }

        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->permissions()->sync($request->permissions);
        $role->load('permissions');

        return response()->json($role);
    }
}
