<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Permissions",
 *     description="Gestión de permisos"
 * )
 */
class PermissionController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/permissions",
     *     tags={"Permissions"},
     *     summary="Listar todos los permisos",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="group",
     *         in="query",
     *         description="Filtrar por grupo",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(response=200, description="Lista de permisos")
     * )
     */
    public function index(Request $request)
    {
        $query = Permission::query();

        if ($request->has('group')) {
            $query->inGroup($request->group);
        }

        $permissions = $query->get();

        return response()->json($permissions);
    }

    /**
     * @OA\Get(
     *     path="/api/permissions/groups",
     *     tags={"Permissions"},
     *     summary="Obtener grupos de permisos con sus permisos",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Grupos de permisos organizados",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="users",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Permission")
     *             ),
     *             @OA\Property(
     *                 property="time_entries",
     *                 type="array",
     *                 @OA\Items(ref="#/components/schemas/Permission")
     *             )
     *         )
     *     )
     * )
     */
    public function groups()
    {
        $groups = Permission::groups();
        
        $permissionsByGroup = [];
        
        foreach ($groups as $group) {
            $permissionsByGroup[$group] = Permission::inGroup($group)->get();
        }

        return response()->json($permissionsByGroup);
    }
}
