<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\BonusScan;
use App\Models\ScanPoint;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BonusController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function status(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.status')) {
            return $denied;
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);
        $recentScans = $user->bonusScans()->with('scanPoint')->latest('scanned_at')->limit(10)->get();

        return response()->json([
            'user' => array_merge($user->toArray(), [
                'bonus_scans' => $recentScans->toArray(),
            ]),
            'summary' => [
                'accepted_scans' => $user->bonusScans()->where('result', BonusScan::RESULT_ACCEPTED)->count(),
                'last_scan_at' => optional($user->bonusScans()->latest('scanned_at')->first())->scanned_at,
            ],
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.bonos.scan')) {
            return $denied;
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'code' => ['required', 'string', 'max:50'],
            'device_hash' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);
        $scanPoint = ScanPoint::query()->where('code', $data['code'])->first();

        if (!$scanPoint) {
            return response()->json([
                'message' => 'Codigo no valido.',
                'result' => BonusScan::RESULT_REJECTED,
                'reason' => 'INVALID_CODE',
            ], 422);
        }

        $result = BonusScan::RESULT_ACCEPTED;
        $reason = null;

        if (!$scanPoint->is_active) {
            $result = BonusScan::RESULT_INACTIVE_POINT;
            $reason = 'POINT_INACTIVE';
        } elseif ($scanPoint->type !== ScanPoint::TYPE_BONUS) {
            $result = BonusScan::RESULT_REJECTED;
            $reason = 'POINT_TYPE_NOT_BONUS';
        } elseif (BonusScan::query()
            ->where('user_id', $user->id)
            ->where('scan_point_id', $scanPoint->id)
            ->where('result', BonusScan::RESULT_ACCEPTED)
            ->exists()) {
            $result = BonusScan::RESULT_DUPLICATE;
            $reason = 'ALREADY_SCANNED';
        }

        $bonusScan = DB::transaction(function () use ($request, $user, $scanPoint, $data, $result, $reason) {
            $scan = BonusScan::create([
                'user_id' => $user->id,
                'scan_point_id' => $scanPoint->id,
                'result' => $result,
                'reason' => $reason,
                'device_hash' => $data['device_hash'] ?? null,
                'ip' => $request->ip(),
                'scanned_at' => now(),
            ]);

            $user->last_seen_at = now();

            if ($result === BonusScan::RESULT_ACCEPTED) {
                $acceptedCount = BonusScan::query()
                    ->where('user_id', $user->id)
                    ->where('result', BonusScan::RESULT_ACCEPTED)
                    ->distinct('scan_point_id')
                    ->count('scan_point_id');

                $user->bonus_scan_count = min(255, $acceptedCount);

                if ($acceptedCount > 0 && $user->bonus_status === 'PENDING') {
                    $user->bonus_status = 'IN_PROGRESS';
                }

                if ($acceptedCount >= 3 && $user->bonus_status !== 'APPROVED') {
                    $user->bonus_status = 'APPROVED';
                    $user->bonus_approved_at = now();
                }
            }

            $user->save();

            return $scan->load('scanPoint');
        });

        return response()->json([
            'message' => $result === BonusScan::RESULT_ACCEPTED ? 'Escaneo registrado.' : 'Escaneo procesado.',
            'result' => $result,
            'scan' => $bonusScan,
            'user' => $user->fresh(),
        ], $result === BonusScan::RESULT_ACCEPTED ? 201 : 200);
    }
}
