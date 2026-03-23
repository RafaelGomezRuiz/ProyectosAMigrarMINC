<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\Stand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StandController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['nullable', 'integer', 'exists:pavilions,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Stand::query()
            ->with(['fair:id,name,code', 'pavilion:id,fair_id,name,code'])
            ->orderBy('name');

        if (!empty($validated['fair_id'])) {
            $query->where('fair_id', $validated['fair_id']);
        }

        if (!empty($validated['pavilion_id'])) {
            $query->where('pavilion_id', $validated['pavilion_id']);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
            });
        }

        return response()->json($query->get());
    }

    public function show(Stand $stand): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.view')) {
            return $denied;
        }

        return response()->json($stand->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code']));
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['required', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['nullable', 'integer', 'exists:pavilions,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'type' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $request->validate([
            'code' => [Rule::unique('stands', 'code')->where(fn ($q) => $q->where('fair_id', $data['fair_id']))],
        ]);

        $stand = Stand::create($data);

        return response()->json($stand->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code']), 201);
    }

    public function update(Request $request, Stand $stand): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['sometimes', 'required', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['sometimes', 'nullable', 'integer', 'exists:pavilions,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        $fairId = $data['fair_id'] ?? $stand->fair_id;
        if (isset($data['code'])) {
            $request->validate([
                'code' => [Rule::unique('stands', 'code')
                    ->where(fn ($q) => $q->where('fair_id', $fairId))
                    ->ignore($stand->id)],
            ]);
        }

        $stand->fill($data)->save();

        return response()->json($stand->load(['fair:id,name,code', 'pavilion:id,fair_id,name,code']));
    }

    public function destroy(Stand $stand): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.manage')) {
            return $denied;
        }

        $stand->delete();
        return response()->json(['message' => 'Stand eliminado.']);
    }
}
