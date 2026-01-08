<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\POA;
use App\Models\StrategicObjective;
use App\Models\Department;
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
        return $user && $user->rol === User::ROL_ADMIN;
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
            $query->where('department_id', $departmentId);
        } else {
            // Usuario sin departamento asociado → no debe ver productos
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * LISTAR PRODUCTOS (PAGINACIÓN + BÚSQUEDA + FILTROS)
     *
     * Parámetros opcionales:
     *  - search: por nombre
     *  - poa_id
     *  - strategic_objective_id
     *  - department_id
     *  - year (del POA)
     *  - per_page, page
     */
    public function index(Request $request)
    {
        $user  = $request->user(); // auth()->user() también funciona
        $query = Product::with([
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
            $query->where('poa_id', $request->poa_id);
        }

        // Filtrar por Objetivo Estratégico
        if ($request->filled('strategic_objective_id')) {
            $query->where('strategic_objective_id', $request->strategic_objective_id);
        }

        // Filtrar por Departamento (unidad ejecutora)
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filtrar por año del POA
        if ($request->filled('year')) {
            $year = (int) $request->year;
            $query->whereHas('poa', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        // 👇 Filtro por departamento según usuario (no admin)
        $this->scopeByUserDepartment($query, $user);

        // Paginación (para DataTable lazy)
        $perPage = (int) $request->input('per_page', 10);
        $page    = (int) $request->input('page', 1);

        return response()->json(
            $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page)
        );
    }

    /**
     * CREAR PRODUCTO
     *
     * Un producto está vinculado a:
     *  - POA
     *  - Objetivo Estratégico
     *  - Departamento (unidad ejecutora, misional/transversal)
     */
    public function store(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();

        // Reglas base
        $rules = [
            'poa_id' => [
                'required',
                'integer',
                Rule::exists((new POA)->getTable(), 'id')
            ],
            'strategic_objective_id' => [
                'required',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'department_id' => [
                'required',
                'integer',
                Rule::exists((new Department)->getTable(), 'id')
            ],
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'impact_description' => 'nullable|string',
            'unit'               => 'required|string|max:100',
            'target_value'       => 'required|numeric',
            'budget_allocated'   => 'required|numeric|min:0',
        ];

        // Si NO es admin, no permitimos que elija department_id
        if (!$this->userIsAdmin($user)) {
            unset($rules['department_id']);
        }

        $validated = $request->validate($rules);

        // Para usuarios no admin, forzamos el department_id al suyo
        if (!$this->userIsAdmin($user)) {
            if (!$user || !$user->department_id) {
                return response()->json([
                    'message' => 'No tienes un departamento asignado. Contacta al administrador.'
                ], 403);
            }
            $validated['department_id'] = $user->department_id;
        }

        $product = Product::create($validated);

        return response()->json(
            $product->load(['poa', 'strategicObjective', 'department']),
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

        // Control de acceso por departamento para no admin
        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para ver este producto.'
            ], 403);
        }

        return response()->json(
            $product->load([
                'poa',
                'strategicObjective',
                'department',
                'activities',
                'indicators',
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

        // Control de acceso por departamento para no admin
        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para actualizar este producto.'
            ], 403);
        }

        $rules = [
            'poa_id' => [
                'sometimes',
                'integer',
                Rule::exists((new POA)->getTable(), 'id')
            ],
            'strategic_objective_id' => [
                'sometimes',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'department_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Department)->getTable(), 'id')
            ],
            'name'               => 'sometimes|string|max:255',
            'description'        => 'sometimes|nullable|string',
            'impact_description' => 'sometimes|nullable|string',
            'unit'               => 'sometimes|string|max:100',
            'target_value'       => 'sometimes|numeric',
            'budget_allocated'   => 'sometimes|numeric|min:0',
        ];

        // Para no admin ignoramos department_id en el payload
        if (!$this->userIsAdmin($user)) {
            unset($rules['department_id']);
        }

        $validated = $request->validate($rules);

        // Si no es admin, no puede cambiar de departamento
        if (!$this->userIsAdmin($user)) {
            $validated['department_id'] = $product->department_id;
        }

        $product->update($validated);

        return response()->json(
            $product->load(['poa', 'strategicObjective', 'department'])
        );
    }

    /**
     * ELIMINAR PRODUCTO
     */
    public function destroy(Request $request, Product $product)
    {
        /** @var User|null $user */
        $user = $request->user();

        // Control de acceso por departamento para no admin
        if (
            !$this->userIsAdmin($user) &&
            ($user?->department_id === null || $product->department_id !== $user->department_id)
        ) {
            return response()->json([
                'message' => 'No estás autorizado para eliminar este producto.'
            ], 403);
        }

        // Evitar eliminar si tiene actividades / indicadores asociados
        if ($product->activities()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el producto tiene actividades asociadas.'
            ], 409);
        }

        if ($product->indicators()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el producto tiene indicadores asociados.'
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
                'poa',
                'strategicObjective',
                'department',
                'activities',
                'indicators',
            ])
            ->orderBy('name');

        // 👇 Filtro por departamento según usuario (no admin)
        $this->scopeByUserDepartment($query, $user);

        return response()->json(
            $query->get()
        );
    }
}
