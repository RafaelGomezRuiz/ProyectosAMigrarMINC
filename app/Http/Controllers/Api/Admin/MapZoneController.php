<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\MapZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MapZoneController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'type' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
            'active_only' => ['nullable', 'boolean'],
        ]);

        $query = MapZone::query()
            ->with(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code'])
            ->orderBy('type')
            ->orderBy('name');

        if (!empty($validated['fair_id'])) $query->where('fair_id', $validated['fair_id']);
        if (!empty($validated['type'])) $query->where('type', $validated['type']);
        if (($validated['active_only'] ?? false) === true) $query->where('is_active', true);
        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['required', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['nullable', 'integer', 'exists:stands,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'type' => ['required', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:80'],
            'anchor' => ['nullable', 'string', 'max:80'],
            'tone' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'x_percent' => ['required', 'numeric', 'between:0,100'],
            'y_percent' => ['required', 'numeric', 'between:0,100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $request->validate([
            'code' => [Rule::unique('map_zones', 'code')->where(fn ($q) => $q->where('fair_id', $data['fair_id']))],
        ]);

        $zone = MapZone::create([
            ...$data,
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);

        return response()->json($zone->load(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code']), 201);
    }

    public function update(Request $request, MapZone $mapZone): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['sometimes', 'required', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['sometimes', 'nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['sometimes', 'nullable', 'integer', 'exists:stands,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'type' => ['sometimes', 'required', 'string', 'max:50'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:80'],
            'anchor' => ['sometimes', 'nullable', 'string', 'max:80'],
            'tone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string'],
            'x_percent' => ['sometimes', 'required', 'numeric', 'between:0,100'],
            'y_percent' => ['sometimes', 'required', 'numeric', 'between:0,100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $fairId = $data['fair_id'] ?? $mapZone->fair_id;
        if (isset($data['code'])) {
            $request->validate([
                'code' => [Rule::unique('map_zones', 'code')->where(fn ($q) => $q->where('fair_id', $fairId))->ignore($mapZone->id)],
            ]);
        }

        $mapZone->fill($data)->save();

        return response()->json($mapZone->load(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code']));
    }

    public function destroy(MapZone $mapZone): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.manage')) {
            return $denied;
        }

        $mapZone->delete();

        return response()->json(['message' => 'Zona del mapa eliminada.']);
    }
}
