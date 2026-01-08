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
    public function index(Request $request)
    {
        $query = Department::query();

        // Filtro por texto
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%");
        }

        // Filtro por tipo
        if ($type = $request->input('type')) {
            $query->where('type', $type); // misional | transversal
        }

        return response()->json([
            'data' => $query->orderBy('name')->get()
        ]);
    }
    public function getdepartment()
    {
        $axes = Department::orderBy('name')->get();

        return response()->json($axes);
    }

    /**
     * POST /api/admin/departments
     * Crea un departamento.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'code'  => 'nullable|integer|unique:departments,code',
            'type'  => ['required', Rule::in(['misional', 'transversal'])],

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
    public function show(Department $department)
    {
        return response()->json([
            'data' => $department->load(['parent', 'children'])
        ]);
    }

    /**
     * PUT/PATCH /api/admin/departments/{id}
     * Actualiza un departamento.
     */
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'code'  => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('departments', 'code')->ignore($department->id)
            ],
            'type'  => ['required', Rule::in(['misional', 'transversal'])],
            'parent_id' => [
                'nullable',
                'exists:departments,id',
                // Previene que un departamento sea su propio padre
                function ($attr, $value, $fail) use ($department) {
                    if ($value == $department->id) {
                        $fail('Un departamento no puede ser padre de sí mismo.');
                    }
                }
            ],
        ]);

        $department->update($validated);

        return response()->json([
            'message' => 'Departamento actualizado correctamente.',
            'data'    => $department
        ]);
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
