<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\POA;
use App\Models\POADepartment;
use App\Models\StrategicObjective;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Determina si el usuario es administrador.
     */
    protected function userIsAdmin(?User $user): bool
    {
        return $user && $user->rol === User::ROLE_ADMIN;
    }
    public function byPoaDepartment(Request $request, POADepartment $poaDepartment)
    {
        $user = $request->user();

        // ✅ si no es admin, solo su depto
        if ($user && $user->role !== User::ROLE_ADMIN) {
            if ((int)$user->department_id !== (int)$poaDepartment->department_id) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        }

        $query = Product::with(['poaDepartment', 'poa', 'strategicObjective', 'department'])
            ->where('poa_department_id', $poaDepartment->id);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->orderBy('name')->get());
    }

    /**
     * Aplica filtro por departamento según el usuario autenticado.
     * - Admin: ve todos los productos.
     * - No admin: solo ve productos de su department_id.
     * - Usuario sin department_id: no ve nada.
     */
    protected function scopeByUserDepartment($query, ?User $user): void
    {
        if ($this->userIsAdmin($user)) {
            return;
        }

        $departmentId = $user?->department_id;

        if ($departmentId) {
            $query->whereHas('poaDepartment', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * LISTAR PRODUCTOS (PAGINACIÓN + BÚSQUEDA + FILTROS)
     */
    public function index(Request $request)
    {
        $user  = $request->user();

        $query = Product::with([
            'poaDepartment',
            'poa',
            'strategicObjective',
            'department',
        ]);

        // Buscar por nombre
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', '%' . $search . '%');
        }

        // Filtrar por POA
        if ($request->filled('poa_id')) {
            $query->whereHas('poaDepartment', function ($q) use ($request) {
                $q->where('poa_id', $request->poa_id);
            });
        }

        // Filtrar por POA-Departamento
        if ($request->filled('poa_department_id')) {
            $query->where('poa_department_id', $request->poa_department_id);
        }

        // Filtrar por Objetivo Estratégico
        if ($request->filled('strategic_objective_id')) {
            $query->where('strategic_objective_id', $request->strategic_objective_id);
        }

        // Filtrar por Departamento (unidad ejecutora)
        if ($request->filled('department_id')) {
            $query->whereHas('poaDepartment', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }


        // Filtrar por año del POA
        if ($request->filled('year')) {
            $year = (int) $request->year;
            $query->whereHas('poa', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        // Filtro por departamento según usuario (no admin)
        $this->scopeByUserDepartment($query, $user);

        $perPage = (int) $request->input('per_page', 10);
        $page    = (int) $request->input('page', 1);

        return response()->json(
            $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page)
        );
    }

    /**
     * CREAR PRODUCTO
     */
    public function store(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();

        $rules = [
            'poa_department_id' => [
                'required',
                'integer',
                Rule::exists((new POADepartment)->getTable(), 'id')
            ],
            'strategic_objective_id' => [
                'required',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'impact_description' => 'nullable|string',
            'unit'               => ['required', Rule::in(['porcentual', 'cuantitativo'])],
            'unit_description'   => 'required|string',
            'target_value'       => 'required|numeric',
            'budget_allocated'   => 'required|numeric|min:0',
        ];

        $validated = $request->validate($rules);

        if (($validated['unit'] ?? null) === 'porcentual' && isset($validated['target_value']) && $validated['target_value'] > 100) {
            return response()->json([
                'message' => 'La meta no puede ser mayor a 100% cuando la unidad es porcentual.'
            ], 422);
        }


        // Para usuarios no admin, validar que el POA-Departamento pertenezca a su departamento
        if (!$this->userIsAdmin($user)) {
            if (!$user || !$user->department_id) {
                return response()->json([
                    'message' => 'No tienes un departamento asignado. Contacta al administrador.'
                ], 403);
            }

            $pd = POADepartment::query()
                ->where('id', $validated['poa_department_id'])
                ->where('department_id', $user->department_id)
                ->first();

            if (!$pd) {
                return response()->json([
                    'message' => 'No estás autorizado para usar ese POA-Departamento.'
                ], 403);
            }
        }

        $product = Product::create($validated);

        return response()->json(
            $product->load(['poaDepartment', 'poa', 'strategicObjective', 'department']),
            201
        );
    }

    /**
     * MOSTRAR PRODUCTO ESPECÍFICO
     */
    public function show(Request $request, Product $product)
    {
        /** @var User|null $user */
        $user = $request->user();

        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->poaDepartment?->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para ver este producto.'
            ], 403);
        }

        return response()->json(
            $product->load([
                'poaDepartment',
                'poa',
                'strategicObjective',
                'department',
                'activities',
            ])
        );
    }

    /**
     * ACTUALIZAR PRODUCTO
     */
    public function update(Request $request, Product $product)
    {
        /** @var User|null $user */
        $user = $request->user();

        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->poaDepartment?->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para actualizar este producto.'
            ], 403);
        }

        $rules = [
            'poa_department_id' => [
                'sometimes',
                'integer',
                Rule::exists((new POADepartment)->getTable(), 'id')
            ],
            'strategic_objective_id' => [
                'sometimes',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'name'               => 'sometimes|string|max:255',
            'description'        => 'sometimes|nullable|string',
            'impact_description' => 'sometimes|nullable|string',
            'unit'               => ['sometimes', Rule::in(['porcentual', 'cuantitativo'])],
            'unit_description'   => 'sometimes|nullable|string',
            'target_value'       => 'sometimes|numeric',
            'budget_allocated'   => 'sometimes|numeric|min:0',
        ];

        $validated = $request->validate($rules);

        if (($validated['unit'] ?? $product->unit) === 'porcentual' && isset($validated['target_value'])) {
            if ($validated['target_value'] > 100) {
                return response()->json([
                    'message' => 'La meta no puede ser mayor a 100% cuando la unidad es porcentual.'
                ], 422);
            }
        }


        // Si no es admin, validar que el POA-Departamento pertenezca a su departamento
        if (!$this->userIsAdmin($user)) {

            if (array_key_exists('poa_department_id', $validated)) {
                $pd = POADepartment::query()
                    ->where('id', $validated['poa_department_id'])
                    ->where('department_id', $user->department_id)
                    ->first();

                if (!$pd) {
                    return response()->json([
                        'message' => 'No estás autorizado para usar ese POA-Departamento.'
                    ], 403);
                }
            }
        }

        $product->update($validated);

        return response()->json(
            $product->load(['poaDepartment', 'poa', 'strategicObjective', 'department'])
        );
    }

    /**
     * ELIMINAR PRODUCTO
     */
    public function destroy(Request $request, Product $product)
    {
        /** @var User|null $user */
        $user = $request->user();

        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->poaDepartment?->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para eliminar este producto.'
            ], 403);
        }

        // Evitar eliminar si tiene actividades asociadas
        if ($product->activities()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el producto tiene actividades asociadas.'
            ], 409);
        }

        $product->delete();

        return response()->json(['message' => 'Producto eliminado'], 200);
    }

    /**
     * LISTAR PRODUCTOS DE UN POA
     *
     * GET /api/admin/poas/{poa}/products
     */
    public function byPoa(Request $request, POA $poa)
    {
        /** @var User|null $user */
        $user  = $request->user();

        $query = $poa->products()
            ->with([
                'poaDepartment',
                'poa',
                'strategicObjective',
                'department',
                'activities',
            ])
            ->orderBy('name');

        $this->scopeByUserDepartment($query, $user);

        return response()->json($query->get());
    }
}
