<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Product;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Activity::with(['product.poaDepartment', 'municipality.province.region']);

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('name', 'LIKE', "%$s%");
        }

        // ✅ aplicar seguridad
        $this->scopeByUserDepartment($query, $user);

        return response()->json($query->orderBy('id', 'desc')->get());
    }


    protected function userIsAdmin(?User $user): bool
    {
        // ✅ ojo: en ProductController tenías $user->rol (bug). Aquí usa role
        return $user && $user->role === User::ROLE_ADMIN;
    }

    protected function scopeByUserDepartment($query, ?User $user): void
    {
        if ($this->userIsAdmin($user)) return;

        $deptId = $user?->department_id;
        if (!$deptId) {
            $query->whereRaw('1=0');
            return;
        }

        $query->whereHas('product.poaDepartment', function ($q) use ($deptId) {
            $q->where('department_id', $deptId);
        });
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists((new Product)->getTable(), 'id'),
            ],
            'municipality_id' => [
                'required',
                'integer',
                Rule::exists((new Municipality)->getTable(), 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'responsible_unit' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $activity = Activity::create($validated);

        return response()->json($activity->load(['product', 'municipality.province.region']), 201);
    }
    public function byProduct(Request $request, Product $product)
    {
        $user = $request->user();

        // validar acceso por depto si no admin
        if ($user && $user->role !== User::ROLE_ADMIN) {
            $deptId = $user->department_id;
            $pDeptId = $product->poaDepartment?->department_id;
            if (!$deptId || (int)$deptId !== (int)$pDeptId) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        }

        return response()->json(
            $product->activities()
                ->with(['municipality.province.region'])
                ->orderBy('id', 'desc')
                ->get()
        );
    }

    public function show(Request $request, Activity $activity)
    {
        $user = $request->user();

        if (!$this->userIsAdmin($user)) {
            $deptId = $user?->department_id;
            $activityDeptId = $activity->product?->poaDepartment?->department_id;

            if (!$deptId || (int)$deptId !== (int)$activityDeptId) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        }

        return response()->json($activity->load(['product', 'progresses', 'tasks']));
    }


    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'product_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Product)->getTable(), 'id'),
            ],
            'municipality_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Municipality)->getTable(), 'id'),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'responsible_unit' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
        ]);

        $activity->update($validated);

        return response()->json($activity->load(['product', 'municipality.province.region']));
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return response()->json(null, 204);
    }
}
