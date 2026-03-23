<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\MapEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapEventController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
            'date' => ['nullable', 'date'],
            'active_only' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = MapEvent::query()
            ->with(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code'])
            ->orderBy('starts_at');

        if (!empty($validated['fair_id'])) $query->where('fair_id', $validated['fair_id']);
        if (($validated['active_only'] ?? false) === true) $query->where('is_active', true);
        if (!empty($validated['date'])) {
            $query->whereDate('starts_at', $validated['date']);
        }
        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('place_label', 'like', "%{$search}%"));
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
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:50'],
            'slot_id' => ['nullable', 'string', 'max:80'],
            'place_label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $event = MapEvent::create([
            ...$data,
            'is_active' => (bool)($data['is_active'] ?? true),
        ]);

        return response()->json($event->load(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code']), 201);
    }

    public function update(Request $request, MapEvent $mapEvent): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'fair_id' => ['sometimes', 'required', 'integer', 'exists:fairs,id'],
            'pavilion_id' => ['sometimes', 'nullable', 'integer', 'exists:pavilions,id'],
            'stand_id' => ['sometimes', 'nullable', 'integer', 'exists:stands,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'max:50'],
            'slot_id' => ['sometimes', 'nullable', 'string', 'max:80'],
            'place_label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $mapEvent->fill($data)->save();

        return response()->json($mapEvent->load(['fair:id,name,code', 'pavilion:id,name,code', 'stand:id,name,code']));
    }

    public function destroy(MapEvent $mapEvent): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.manage')) {
            return $denied;
        }

        $mapEvent->delete();

        return response()->json(['message' => 'Evento del mapa eliminado.']);
    }
}
