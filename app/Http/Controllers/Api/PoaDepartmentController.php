<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\POA;
use App\Models\POADepartment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PoaDepartmentController extends Controller
{
    protected function userCanApprove(Request $request): bool
    {
        // Ajusta aquí según tu regla real para PyD:
        // por ejemplo, can_view_general_poa true o department_id específico
        return $request->user()->role === User::ROLE_ADMIN
            || (bool)($request->user()->can_view_general_poa ?? false);
    }

    protected function userDeptId(Request $request): ?int
    {
        return (int)($request->user()->department_id ?? 0) ?: null;
    }

    /** GET /api/admin/poas/{poa}/departments */
    public function index(Request $request, POA $poa)
    {
        $user = $request->user();

        $q = $poa->poaDepartments() // o PoaDepartment::where('poa_id', $poa->id)
        ->with(['department:id,name,code', 'poa:id,year']);

        // ✅ si NO puede ver general -> filtra por su departamento
        if (!$user->can_view_general_poa) {
            $q->where('department_id', $user->department_id);
        }

        // opcional: orden
        $q->orderBy('department_id');

        return response()->json($q->get());
    }

    public function list(Request $request)
    {
        $user = $request->user();

        $q = POADepartment::query()
            ->with(['department:id,name,code', 'poa:id,year,status'])
            ->orderByDesc('id');

        // ✅ Si no puede ver general -> solo su departamento
        if (!(bool)($user->can_view_general_poa ?? false)) {
            if (!$user->department_id) {
                return response()->json([]);
            }
            $q->where('department_id', $user->department_id);
        }

        // filtros opcionales
        if ($request->filled('poa_id')) {
            $q->where('poa_id', $request->poa_id);
        }

        if ($request->filled('department_id')) {
            $q->where('department_id', $request->department_id);
        }

        if ($request->filled('year')) {
            $year = (int) $request->year;
            $q->whereHas('poa', fn($qq) => $qq->where('year', $year));
        }

        return response()->json($q->get());
    }
    public function myPoaDepartment(Request $request)
    {
        $user = $request->user();

        if (!$user?->department_id) {
            return response()->json([
                'message' => 'El usuario no tiene department_id asignado.'
            ], 422);
        }

        // ✅ Si puede ver general, puedes devolver null o el “último” también (tu decides)
        // Aquí devolvemos igual el del depto, pero sin bloquear.
        $year = $request->integer('year'); // opcional

        $q = POADepartment::query()
            ->with(['department:id,name,code', 'poa:id,year,status'])
            ->where('department_id', $user->department_id);

        if ($year) {
            $q->whereHas('poa', fn ($qq) => $qq->where('year', $year));
        }

        // ✅ “último” por año/version (ajusta si manejas versiones distinto)
        $poaDept = $q->whereHas('poa', fn ($qq) => $qq->orderBy('year', 'desc'))
            ->orderByDesc('id')
            ->first();

        if (!$poaDept) {
            return response()->json([
                'message' => 'No existe POA asignado para este departamento.'
            ], 404);
        }

        // ✅ Si can_view_general_poa=false, este endpoint es el principal
        return response()->json($poaDept);
    }


    /** POST /api/admin/poas/{poa}/departments */
    public function store(Request $request, POA $poa)
    {
        // Solo quien ve general (PyD/admin) crea enlaces de departamentos
        if (!$this->userCanApprove($request)) {
            abort(403, 'No autorizado para agregar departamentos al POA.');
        }

        $data = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'version'       => ['nullable', 'integer', 'min:1'],
        ]);

        $pd = POADepartment::create([
            'poa_id'           => $poa->id,
            'department_id'    => $data['department_id'],
            'version'          => $data['version'] ?? 1,
            'estimated_budget' => 0,
            'approved_budget'  => 0,
            'status'           => POADepartment::STATUS_PENDING,
        ]);

        return response()->json($pd->load('department'), 201);
    }

    /** PUT /api/admin/poa-departments/{poaDepartment} */
    public function update(Request $request, POADepartment $poaDepartment)
    {
        $user = $request->user();
        $isApprover = $this->userCanApprove($request);

        // si no ve general, solo puede tocar su propio depto
        if (!(bool)($user->can_view_general_poa ?? false)) {
            if ((int)$user->department_id !== (int)$poaDepartment->department_id) {
                abort(403, 'Solo puedes gestionar tu departamento.');
            }
        }

        $data = $request->validate([
            'version'          => ['sometimes', 'integer', 'min:1'],
            'estimated_budget' => ['sometimes', 'numeric', 'min:0'],
            'approved_budget'  => ['sometimes', 'numeric', 'min:0'],
            'status'           => ['sometimes', Rule::in([
                POADepartment::STATUS_PENDING,
                POADepartment::STATUS_PLANNED,
                POADepartment::STATUS_APPROVED,
                POADepartment::STATUS_INACTIVE,
            ])],
        ]);

        // reglas de transición (simple)
        if (isset($data['status'])) {
            $new = $data['status'];

            if ($new === POADepartment::STATUS_APPROVED && !$isApprover) {
                abort(403, 'Solo PyD/Admin puede aprobar.');
            }

            if ($new === POADepartment::STATUS_INACTIVE && !$isApprover) {
                abort(403, 'Solo PyD/Admin puede inactivar.');
            }
        }

        $poaDepartment->fill($data);
        $poaDepartment->save();

        return response()->json($poaDepartment->load('department'));
    }
}
