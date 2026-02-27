<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    /** GET /api/admin/roles */
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $roles = Role::withCount('users')->orderBy('id')->get();

        return response()->json($roles);
    }

    /** POST /api/admin/roles */
    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'slug'        => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role = Role::create($data);

        return response()->json($role->loadCount('users'), 201);
    }

    /** GET /api/admin/roles/{role} */
    public function show(Request $request, Role $role)
    {
        $this->ensureAdmin($request);

        return response()->json($role->loadCount('users'));
    }

    /** PUT /api/admin/roles/{role} */
    public function update(Request $request, Role $role)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:100'],
            'slug'        => ['sometimes', 'required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/', Rule::unique('roles', 'slug')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        // No permitir cambiar slugs de los roles del sistema
        if (isset($data['slug']) && in_array($role->slug, ['administrador', 'basico'], true)) {
            unset($data['slug']);
        }

        $role->update($data);

        return response()->json($role->loadCount('users'));
    }

    /** DELETE /api/admin/roles/{role} */
    public function destroy(Request $request, Role $role)
    {
        $this->ensureAdmin($request);

        // Proteger roles del sistema
        if (in_array($role->slug, ['administrador', 'basico'], true)) {
            return response()->json(['message' => 'No se pueden eliminar los roles del sistema.'], 422);
        }

        // Si tiene usuarios, no eliminar
        if ($role->users()->count() > 0) {
            return response()->json(['message' => 'No se puede eliminar un rol que tiene usuarios asignados.'], 422);
        }

        $role->delete();

        return response()->json(null, 204);
    }

    /** Asegura que el usuario autenticado es administrador */
    protected function ensureAdmin(Request $request): void
    {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Solo los administradores pueden realizar esta acción.');
        }
    }
}
