<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\ScanPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScanPointController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.points.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['nullable', 'integer', 'exists:stands,id'],
            'type' => ['nullable', 'string', 'in:BONUS,ENTRY,EVENT,INFO'],
            'active_only' => ['nullable', 'boolean'],
        ]);

        $query = ScanPoint::query()
            ->with(['fair:id,name,code', 'pavilion:id,fair_id,name,code', 'stand:id,fair_id,pavilion_id,name,code'])
            ->orderBy('name');

        if (($validated['active_only'] ?? true) === true) {
            $query->where('is_active', true);
        }

        foreach (['fair_id', 'pavilion_id', 'stand_id', 'type'] as $field) {
            if (!empty($validated[$field])) {
                $query->where($field, $validated[$field]);
            }
        }

        return response()->json($query->get());
    }

    public function show(ScanPoint $scanPoint): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.bonos.points.view')) {
            return $denied;
        }

        return response()->json($scanPoint->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code', 'stand:id,fair_id,pavilion_id,name,code']));
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.points.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['nullable', 'integer', 'exists:stands,id'],
            'code' => ['required', 'string', 'max:50', 'unique:scan_points,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:BONUS,ENTRY,EVENT,INFO'],
            'is_active' => ['sometimes', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $scanPoint = ScanPoint::create([
            ...$data,
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);

        return response()->json($scanPoint->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code', 'stand:id,fair_id,pavilion_id,name,code']), 201);
    }

    public function update(Request $request, ScanPoint $scanPoint): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.points.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['sometimes', 'nullable', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['sometimes', 'nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['sometimes', 'nullable', 'integer', 'exists:stands,id'],
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('scan_points', 'code')->ignore($scanPoint->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'in:BONUS,ENTRY,EVENT,INFO'],
            'is_active' => ['sometimes', 'boolean'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        $scanPoint->fill($data)->save();

        return response()->json($scanPoint->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code', 'stand:id,fair_id,pavilion_id,name,code']));
    }

    public function destroy(ScanPoint $scanPoint): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.bonos.points.manage')) {
            return $denied;
        }

        $scanPoint->delete();

        return response()->json(['message' => 'Punto de escaneo eliminado.']);
    }
}
