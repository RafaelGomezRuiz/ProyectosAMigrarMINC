<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class FeriaRolePermissionController extends Controller
{
    use AuthorizesFeriaPermissions;

    private const ALL_PERMISSIONS = [
        'feria.home.view',
        'feria.map.view',
        'feria.users.view',
        'feria.users.create',
        'feria.users.update',
        'feria.users.delete',
        'feria.roles.view',
        'feria.users.roles.manage',
        'feria.bonos.view',
        'feria.bonos.status',
        'feria.bonos.scan',
        'feria.bonos.scans.view',
        'feria.bonos.points.view',
        'feria.bonos.points.manage',
        'feria.locations.view',
        'feria.locations.manage',
    ];

    private const ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_SUPERVISOR,
        User::ROLE_EJECUTOR,
    ];

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.roles.view')) {
            return $denied;
        }

        return response()->json([
            'permissions' => self::ALL_PERMISSIONS,
            'roles' => $this->rolesMap(),
        ]);
    }

    public function update(Request $request, string $role): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.users.roles.manage')) {
            return $denied;
        }

        if (! in_array($role, self::ROLES, true)) {
            return response()->json(['message' => 'Rol inválido.'], 422);
        }

        if (! Schema::hasTable('feria_role_permissions')) {
            return response()->json(['message' => 'Tabla de permisos de feria no disponible. Ejecute migraciones.'], 500);
        }

        $data = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', Rule::in(self::ALL_PERMISSIONS)],
        ]);

        $allowed = array_values(array_unique($data['permissions']));
        $now = now();

        DB::transaction(function () use ($role, $allowed, $now) {
            DB::table('feria_role_permissions')->where('role', $role)->delete();

            foreach ($allowed as $permission) {
                DB::table('feria_role_permissions')->insert([
                    'role' => $role,
                    'permission' => $permission,
                    'is_allowed' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        return response()->json([
            'message' => 'Permisos del rol actualizados.',
            'role' => $role,
            'permissions' => $allowed,
            'roles' => $this->rolesMap(),
        ]);
    }

    protected function rolesMap(): array
    {
        return collect(self::ROLES)->mapWithKeys(function (string $role) {
            $user = new User();
            $user->role = $role;

            return [$role => $user->feriaPermissions()];
        })->all();
    }
}
