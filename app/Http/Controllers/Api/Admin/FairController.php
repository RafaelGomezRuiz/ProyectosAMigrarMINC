<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\Fair;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FairController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'active_only' => ['nullable', 'boolean'],
        ]);

        $query = Fair::query()->orderByDesc('starts_on')->orderBy('name');

        if (($validated['active_only'] ?? false) === true) {
            $query->where('is_active', true);
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return response()->json($query->get());
    }

    public function show(Fair $fair): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.view')) {
            return $denied;
        }

        return response()->json($fair);
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:fairs,code'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $fair = Fair::create([
            ...$data,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return response()->json($fair, 201);
    }

    public function update(Request $request, Fair $fair): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.locations.manage')) {
            return $denied;
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('fairs', 'code')->ignore($fair->id)],
            'starts_on' => ['sometimes', 'required', 'date'],
            'ends_on' => ['sometimes', 'required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $fair->fill($data);
        if (isset($data['starts_on']) || isset($data['ends_on'])) {
            $startsOn = $data['starts_on'] ?? $fair->starts_on?->toDateString();
            $endsOn = $data['ends_on'] ?? $fair->ends_on?->toDateString();
            if ($startsOn && $endsOn && $endsOn < $startsOn) {
                return response()->json(['message' => 'La fecha final no puede ser menor que la fecha inicial.'], 422);
            }
        }
        $fair->save();

        return response()->json($fair);
    }

    public function destroy(Fair $fair): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.locations.manage')) {
            return $denied;
        }

        $fair->delete();
        return response()->json(['message' => 'Feria eliminada.']);
    }
}
