<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\BonusScan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FeriaDashboardController extends Controller
{
    use AuthorizesFeriaPermissions;

    public function overview(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.home.view')) {
            return $denied;
        }

        [$dateFrom, $dateTo, $fairId] = $this->resolveFilters($request);
        $base = $this->baseScansQuery($dateFrom, $dateTo, $fairId);

        $totals = (clone $base)
            ->selectRaw('COUNT(*) as total_scans')
            ->selectRaw('COUNT(DISTINCT bonus_scans.user_id) as unique_visitors')
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as accepted_scans", [BonusScan::RESULT_ACCEPTED])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as duplicate_scans", [BonusScan::RESULT_DUPLICATE])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as inactive_point_scans", [BonusScan::RESULT_INACTIVE_POINT])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as rejected_scans", [BonusScan::RESULT_REJECTED])
            ->first();

        $visitorIdsSubquery = (clone $base)->select('bonus_scans.user_id')->distinct();
        $bonusUsers = User::query()->whereIn('id', $visitorIdsSubquery);

        $bonusStatus = [
            'approved' => (clone $bonusUsers)->where('bonus_status', 'APPROVED')->count(),
            'pending' => (clone $bonusUsers)->whereIn('bonus_status', ['PENDING', 'IN_PROGRESS'])->count(),
            'rejected' => (clone $bonusUsers)->where('bonus_status', 'REJECTED')->count(),
        ];

        $latestScanAt = (clone $base)->max('bonus_scans.scanned_at');

        return response()->json([
            'filters' => [
                'date' => $dateFrom->toDateString(),
                'fair_id' => $fairId,
            ],
            'kpis' => [
                'total_scans' => (int) ($totals->total_scans ?? 0),
                'unique_visitors' => (int) ($totals->unique_visitors ?? 0),
                'accepted_scans' => (int) ($totals->accepted_scans ?? 0),
                'duplicate_scans' => (int) ($totals->duplicate_scans ?? 0),
                'inactive_point_scans' => (int) ($totals->inactive_point_scans ?? 0),
                'rejected_scans' => (int) ($totals->rejected_scans ?? 0),
            ],
            'bonos' => $bonusStatus,
            'last_activity_at' => $latestScanAt,
            'generated_at' => now(),
        ]);
    }

    public function hourly(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.home.view')) {
            return $denied;
        }

        [$dateFrom, $dateTo, $fairId] = $this->resolveFilters($request);
        $rows = $this->baseScansQuery($dateFrom, $dateTo, $fairId)
            ->selectRaw('HOUR(bonus_scans.scanned_at) as hour')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as accepted", [BonusScan::RESULT_ACCEPTED])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as duplicates", [BonusScan::RESULT_DUPLICATE])
            ->groupBy(DB::raw('HOUR(bonus_scans.scanned_at)'))
            ->orderBy(DB::raw('HOUR(bonus_scans.scanned_at)'))
            ->get()
            ->keyBy(fn ($r) => (int) $r->hour);

        $series = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $row = $rows->get($hour);
            $series[] = [
                'hour' => $hour,
                'label' => sprintf('%02d:00', $hour),
                'total' => (int) ($row->total ?? 0),
                'accepted' => (int) ($row->accepted ?? 0),
                'duplicates' => (int) ($row->duplicates ?? 0),
            ];
        }

        return response()->json([
            'filters' => ['date' => $dateFrom->toDateString(), 'fair_id' => $fairId],
            'series' => $series,
        ]);
    }

    public function pavilionFlow(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.home.view')) {
            return $denied;
        }

        [$dateFrom, $dateTo, $fairId] = $this->resolveFilters($request);
        $rows = $this->baseScansQuery($dateFrom, $dateTo, $fairId)
            ->leftJoin('pavilions', 'pavilions.id', '=', 'scan_points.pavilion_id')
            ->selectRaw('scan_points.pavilion_id')
            ->selectRaw('COALESCE(pavilions.name, "Sin pabellón") as pavilion_name')
            ->selectRaw('COALESCE(pavilions.code, "N/A") as pavilion_code')
            ->selectRaw('COUNT(*) as scans_total')
            ->selectRaw('COUNT(DISTINCT bonus_scans.user_id) as visitors_unique')
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as accepted", [BonusScan::RESULT_ACCEPTED])
            ->groupBy('scan_points.pavilion_id', 'pavilions.name', 'pavilions.code')
            ->orderByDesc('visitors_unique')
            ->orderByDesc('scans_total')
            ->limit(20)
            ->get();

        return response()->json([
            'filters' => ['date' => $dateFrom->toDateString(), 'fair_id' => $fairId],
            'rows' => $rows->map(fn ($r) => [
                'pavilion_id' => $r->pavilion_id,
                'pavilion_name' => $r->pavilion_name,
                'pavilion_code' => $r->pavilion_code,
                'scans_total' => (int) $r->scans_total,
                'visitors_unique' => (int) $r->visitors_unique,
                'accepted' => (int) $r->accepted,
            ])->values(),
        ]);
    }

    public function antiFraud(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.home.view')) {
            return $denied;
        }

        [$dateFrom, $dateTo, $fairId] = $this->resolveFilters($request);
        $base = $this->baseScansQuery($dateFrom, $dateTo, $fairId);

        $summary = (clone $base)
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as duplicates", [BonusScan::RESULT_DUPLICATE])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as inactive_points", [BonusScan::RESULT_INACTIVE_POINT])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as rejected", [BonusScan::RESULT_REJECTED])
            ->selectRaw("SUM(CASE WHEN bonus_scans.result = ? THEN 1 ELSE 0 END) as cooldown", [BonusScan::RESULT_COOLDOWN])
            ->first();

        $duplicateByPoint = (clone $base)
            ->where('bonus_scans.result', BonusScan::RESULT_DUPLICATE)
            ->selectRaw('scan_points.id as scan_point_id, scan_points.code, scan_points.name')
            ->selectRaw('COUNT(*) as duplicate_count')
            ->groupBy('scan_points.id', 'scan_points.code', 'scan_points.name')
            ->orderByDesc('duplicate_count')
            ->limit(10)
            ->get();

        $recentIncidents = (clone $base)
            ->whereIn('bonus_scans.result', [
                BonusScan::RESULT_DUPLICATE,
                BonusScan::RESULT_REJECTED,
                BonusScan::RESULT_INACTIVE_POINT,
                BonusScan::RESULT_COOLDOWN,
            ])
            ->with(['user:id,name,email', 'scanPoint:id,code,name,type'])
            ->latest('bonus_scans.scanned_at')
            ->limit(20)
            ->get([
                'bonus_scans.id',
                'bonus_scans.user_id',
                'bonus_scans.scan_point_id',
                'bonus_scans.result',
                'bonus_scans.reason',
                'bonus_scans.ip',
                'bonus_scans.device_hash',
                'bonus_scans.scanned_at',
            ]);

        return response()->json([
            'filters' => ['date' => $dateFrom->toDateString(), 'fair_id' => $fairId],
            'summary' => [
                'duplicates' => (int) ($summary->duplicates ?? 0),
                'inactive_points' => (int) ($summary->inactive_points ?? 0),
                'rejected' => (int) ($summary->rejected ?? 0),
                'cooldown' => (int) ($summary->cooldown ?? 0),
            ],
            'duplicate_by_point' => $duplicateByPoint,
            'recent_incidents' => $recentIncidents,
        ]);
    }

    public function live(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.home.view')) {
            return $denied;
        }

        [$dateFrom, $dateTo, $fairId] = $this->resolveFilters($request);
        $rows = $this->baseScansQuery($dateFrom, $dateTo, $fairId)
            ->with([
                'user:id,name,email',
                'scanPoint:id,code,name,type,pavilion_id',
                'scanPoint.pavilion:id,name,code',
            ])
            ->latest('bonus_scans.scanned_at')
            ->limit(25)
            ->get([
                'bonus_scans.id',
                'bonus_scans.user_id',
                'bonus_scans.scan_point_id',
                'bonus_scans.result',
                'bonus_scans.reason',
                'bonus_scans.scanned_at',
            ]);

        return response()->json([
            'filters' => ['date' => $dateFrom->toDateString(), 'fair_id' => $fairId],
            'rows' => $rows,
            'generated_at' => now(),
        ]);
    }

    private function resolveFilters(Request $request): array
    {
        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'fair_id' => ['nullable', 'integer', 'exists:fairs,id'],
        ]);

        $date = isset($data['date']) ? Carbon::parse($data['date']) : now();
        $dateFrom = $date->copy()->startOfDay();
        $dateTo = $date->copy()->endOfDay();
        $fairId = $data['fair_id'] ?? null;

        return [$dateFrom, $dateTo, $fairId];
    }

    private function baseScansQuery($dateFrom, $dateTo, ?int $fairId)
    {
        $query = BonusScan::query()
            ->join('scan_points', 'scan_points.id', '=', 'bonus_scans.scan_point_id')
            ->whereBetween('bonus_scans.scanned_at', [$dateFrom, $dateTo]);

        if ($fairId) {
            $query->where('scan_points.fair_id', $fairId);
        }

        return $query;
    }
}
