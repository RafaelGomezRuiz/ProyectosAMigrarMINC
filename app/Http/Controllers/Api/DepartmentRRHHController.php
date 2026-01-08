<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Department;
use App\Services\SgrhApiService;

class DepartmentRRHHController extends Controller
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

    public function show($id)
    {
        $resp = $this->sgrh->get("/admin/departments/{$id}");
        return response()->json($resp->json(), $resp->status());
    }


}
