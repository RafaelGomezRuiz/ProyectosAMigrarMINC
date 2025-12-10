<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Department;
use App\Services\SgrhApiService;

class DepartmentController extends Controller
{
    /**
     * GET /api/admin/departments
     * Listado con filtros opcionales.
     */
    protected $sgrh;

    public function __construct(SgrhApiService $sgrh)
    {
        $this->sgrh = $sgrh;
    }

    /**
     * GET /api/admin/departments
     * Proxy to external SGRH API (with optional filters).
     */
    public function index(Request $request)
    {
        $params = $request->only(['search', 'type', 'per_page', 'page']);
        $resp = $this->sgrh->get('/admin/departments', $params);

        return response()->json($resp->json(), $resp->status());
    }

    /**
     * POST /api/admin/departments
     * Crea un departamento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'code'  => 'nullable|string|max:50|unique:departments,code',
            'type'  => ['required', Rule::in(['misional', 'transversal'])],
            'parent_id' => 'nullable|exists:departments,id',
        ]);

        $department = Department::create($validated);

        return response()->json([
            'message' => 'Departamento creado correctamente.',
            'data'    => $department
        ], 201);
    }

    /**
     * GET /api/admin/departments/{id}
     */
    public function show($id)
    {
        $resp = $this->sgrh->get("/admin/departments/{$id}");
        return response()->json($resp->json(), $resp->status());
    }

    /**
     * PUT/PATCH /api/admin/departments/{id}
     * Actualiza un departamento.
     */
    public function update(Request $request, $id)
    {
        $resp = $this->sgrh->put("/admin/departments/{$id}", $request->all());
        return response()->json($resp->json(), $resp->status());
    }

    /**
     * DELETE /api/admin/departments/{id}
     * Evita borrar si tiene productos o actividades asociadas.
     */
    public function destroy(Department $department)
    {
        if ($department->products()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el departamento tiene productos asociados.'
            ], 409);
        }

        if ($department->activities()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el departamento tiene actividades asociadas.'
            ], 409);
        }

        if ($department->children()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el departamento tiene subdepartamentos asociados.'
            ], 409);
        }

        $department->delete();

        return response()->json([
            'message' => 'Departamento eliminado correctamente.'
        ]);
    }
}
