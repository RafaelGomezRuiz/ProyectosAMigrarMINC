<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Código del departamento "Dirección de Planificación y Desarrollo".
     * Ideal: usar el code (estable). Cámbialo si tu code real es otro.
     */
    protected function planningDepartmentCode(): string
    {
        return config('poa.planning_department_code', 'DPD');
    }

    /** Admin o Titular (is_head) pueden gestionar usuarios */
    protected function ensureAdminOrDeptHead(Request $request): void
    {
        $u = $request->user();

        if (!$u || (!$u->isAdmin() && !$u->isDepartmentHead())) {
            abort(403, 'No autorizado.');
        }
    }

    /** Sólo admins */
    protected function ensureAdmin(Request $request): void
    {
        if ($request->user()->role !== User::ROLE_ADMIN) {
            abort(403, 'Solo los administradores pueden realizar esta acción.');
        }
    }

    /**
     * Si el actor es titular, solo puede operar sobre su departamento.
     */
    protected function assertDeptHeadScope(Request $request, ?int $targetDepartmentId): void
    {
        $actor = $request->user();
        if ($actor->isAdmin()) return;

        if (!$actor->department_id) {
            abort(403, 'Tu usuario no tiene departamento asignado.');
        }

        if ($targetDepartmentId !== null && (int)$targetDepartmentId !== (int)$actor->department_id) {
            abort(403, 'Solo puedes gestionar usuarios de tu departamento.');
        }
    }

    /**
     * Solo usuarios del departamento de Planificación pueden tener can_view_general_poa = true
     */
    protected function validateGeneralPoaPermission(?int $departmentId, bool $canView): void
    {
        if (!$canView) return;

        if (!$departmentId) {
            abort(422, 'Para activar can_view_general_poa debes asignar department_id.');
        }

        $planning = Department::query()->where('code', $this->planningDepartmentCode())->first();
        if (!$planning || (int)$planning->id !== (int)$departmentId) {
            abort(422, 'Solo usuarios del departamento de Planificación y Desarrollo pueden ver el POA general.');
        }
    }

    /** GET /api/admin/usuarios */
    public function index(Request $request)
    {
        $this->ensureAdminOrDeptHead($request);

        $perPage = (int) $request->input('per_page', 15);
        $search  = trim((string) $request->input('search', ''));

        $q = User::query()->with('department:id,name,code');

        // Si NO es admin, solo ve su dept
        if (!$request->user()->isAdmin()) {
            $q->where('department_id', $request->user()->department_id);
        }

        if ($search !== '') {
            $q->where(function ($qb) use ($search) {
                $qb->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $users = $perPage > 0
            ? $q->orderByDesc('id')->paginate($perPage)
            : $q->orderByDesc('id')->get();

        return response()->json($users);
    }

    /** POST /api/admin/usuarios */
    public function store(Request $request)
    {
        $this->ensureAdminOrDeptHead($request);

        $actor = $request->user();

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],

            // Admin puede elegir department/role; titular NO (se fuerza)
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'role'          => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPERVISOR])],

            // Solo admin puede setear estos flags (titular no)
            'is_head'              => ['sometimes', 'boolean'],
            'can_view_general_poa' => ['sometimes', 'boolean'],
        ]);

        // Si es titular: solo crea usuarios en su dept, rol supervisor, sin flags especiales
        if (!$actor->isAdmin()) {
            $data['department_id'] = $actor->department_id;
            $data['role'] = User::ROLE_SUPERVISOR;
            $data['is_head'] = false;
            $data['can_view_general_poa'] = false;
        }

        $this->assertDeptHeadScope($request, $data['department_id'] ?? null);

        // Validación POA general
        $this->validateGeneralPoaPermission(
            $data['department_id'] ?? null,
            (bool)($data['can_view_general_poa'] ?? false)
        );

        try {
            $user = new User();
            $user->name  = $data['name'];
            $user->email = $data['email'];
            $user->role  = $data['role']; // ✅ role (no rol)

            $user->department_id = $data['department_id'] ?? null;
            $user->is_head = (bool)($data['is_head'] ?? false);
            $user->can_view_general_poa = (bool)($data['can_view_general_poa'] ?? false);

            $user->password = Hash::make($data['password']);
            $user->save();

            return response()->json($user->load('department:id,name,code'), 201);
        } catch (QueryException $e) {
            // Índice unique: users_one_head_per_department
            if (str_contains((string)$e->getMessage(), 'users_one_head_per_department')) {
                return response()->json(['message' => 'Ya existe un titular (is_head) para ese departamento.'], 422);
            }
            throw $e;
        }
    }

    /** GET /api/admin/usuarios/{usuario} */
    public function show(Request $request, User $usuario)
    {
        $this->ensureAdminOrDeptHead($request);

        if (!$request->user()->isAdmin()) {
            $this->assertDeptHeadScope($request, $usuario->department_id);
        }

        return response()->json($usuario->load('department:id,name,code'));
    }

    /** PUT/PATCH /api/admin/usuarios/{usuario} */
    public function update(Request $request, User $usuario)
    {
        $this->ensureAdminOrDeptHead($request);

        $actor = $request->user();

        // titular solo puede tocar usuarios de su dept
        if (!$actor->isAdmin()) {
            $this->assertDeptHeadScope($request, $usuario->department_id);
        }

        $data = $request->validate([
            'name'  => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],

            // Solo admin puede cambiar dept/role/flags
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'role'          => ['sometimes', 'required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPERVISOR])],
            'is_head'              => ['sometimes', 'boolean'],
            'can_view_general_poa' => ['sometimes', 'boolean'],

            'password' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);

        // Titular: solo puede cambiar name/email/password (si lo permites)
        if (!$actor->isAdmin()) {
            unset($data['department_id'], $data['role'], $data['is_head'], $data['can_view_general_poa']);
        }

        if (array_key_exists('name', $data))  $usuario->name  = $data['name'];
        if (array_key_exists('email', $data)) $usuario->email = $data['email'];

        if ($actor->isAdmin()) {
            if (array_key_exists('role', $data)) $usuario->role = $data['role'];

            if (array_key_exists('department_id', $data)) {
                $usuario->department_id = $data['department_id'];
                // Si quitan department_id, no puede ser titular ni ver POA general
                if (empty($usuario->department_id)) {
                    $usuario->is_head = false;
                    $usuario->can_view_general_poa = false;
                }
            }

            if (array_key_exists('is_head', $data)) {
                // No permitir titular sin department
                if ($data['is_head'] && empty($usuario->department_id)) {
                    abort(422, 'No puedes marcar is_head=true si el usuario no tiene department_id.');
                }
                $usuario->is_head = (bool)$data['is_head'];
            }

            if (array_key_exists('can_view_general_poa', $data)) {
                $canView = (bool)$data['can_view_general_poa'];
                $this->validateGeneralPoaPermission($usuario->department_id, $canView);
                $usuario->can_view_general_poa = $canView;
            }
        }

        if (!empty($data['password'])) {
            $usuario->password = Hash::make($data['password']);
        }

        try {
            $usuario->save();
            return response()->json($usuario->load('department:id,name,code'));
        } catch (QueryException $e) {
            if (str_contains((string)$e->getMessage(), 'users_one_head_per_department')) {
                return response()->json(['message' => 'Ya existe un titular (is_head) para ese departamento.'], 422);
            }
            throw $e;
        }
    }

    /** DELETE /api/admin/usuarios/{usuario} */
    public function destroy(Request $request, User $usuario)
    {
        $this->ensureAdmin($request);

        if ($request->user()->id === $usuario->id) {
            return response()->json(['message' => 'No puedes eliminar tu propio usuario.'], 422);
        }

        $usuario->delete();
        return response()->json(null, 204);
    }

    /** POST /api/admin/usuarios/{usuario}/password */
    public function changePassword(Request $request, User $usuario)
    {
        $this->ensureAdminOrDeptHead($request);

        if (!$request->user()->isAdmin()) {
            $this->assertDeptHeadScope($request, $usuario->department_id);
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);

        $usuario->password = Hash::make($data['password']);
        $usuario->save();

        return response()->json(['ok' => true]);
    }
}
