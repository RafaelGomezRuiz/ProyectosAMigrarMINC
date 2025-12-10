<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        // Forward creation to SGRH API
        $resp = $this->sgrh->post('/admin/departments', $request->all());

        return response()->json($resp->json(), $resp->status());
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
    public function destroy($id)
    {
        $resp = $this->sgrh->delete("/admin/departments/{$id}");
        return response()->json($resp->json(), $resp->status());
    }
}
