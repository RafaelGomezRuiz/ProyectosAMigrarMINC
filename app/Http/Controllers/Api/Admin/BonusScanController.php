<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\BonusScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BonusScanController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.scans.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'result' => ['nullable', 'string', 'in:ACCEPTED,REJECTED,DUPLICATE,COOLDOWN,INACTIVE_POINT'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = BonusScan::query()
            ->with(['user:id,name,email', 'scanPoint:id,code,name,type,is_active'])
            ->latest('scanned_at');

        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        if (!empty($validated['result'])) {
            $query->where('result', $validated['result']);
        }

        return response()->json($query->limit($validated['limit'] ?? 20)->get());
    }

    public function show(BonusScan $bonusScan): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.bonos.scans.view')) {
            return $denied;
        }

        return response()->json(
            $bonusScan->load(['user:id,name,email', 'scanPoint:id,code,name,type,is_active'])
        );
    }
}
