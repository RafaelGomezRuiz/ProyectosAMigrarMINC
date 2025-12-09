<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StrategicAxis;
use App\Models\StrategicObjective;
use App\Models\POA;
use App\Models\Product;
use App\Models\Activity;
use App\Models\Indicator;
use App\Models\Progress;
use App\Models\Evidence;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard/overview
     *
     * Parámetros opcionales:
     *  - year: filtra por año del POA
     */
    public function overview(Request $request)
    {
        $year = $request->input('year');

        // Filtro común por año cuando aplique
        $poaQuery = POA::query();
        if ($year) {
            $poaQuery->where('year', $year);
        }
        $poas = $poaQuery->pluck('id'); // IDs de los POA filtrados

        // Productos asociados a esos POA
        $productQuery = Product::query();
        if ($poas->isNotEmpty()) {
            $productQuery->whereIn('poa_id', $poas);
        }
        $products = $productQuery->pluck('id');

        // Actividades asociadas a esos productos
        $activityQuery = Activity::query();
        if ($products->isNotEmpty()) {
            $activityQuery->whereIn('product_id', $products);
        }
        $activities = $activityQuery->pluck('id');

        // Progresos asociados a esas actividades
        $progressQuery = Progress::query();
        if ($activities->isNotEmpty()) {
            $progressQuery->whereIn('activity_id', $activities);
        }

        // Totales básicos
        $data = [
            'filters' => [
                'year' => $year,
            ],
            'totals' => [
                'strategic_axes'      => StrategicAxis::count(),
                'strategic_objectives'=> StrategicObjective::count(),
                'poas'                => $year ? $poas->count() : POA::count(),
                'products'            => $products->isNotEmpty() ? $products->count() : Product::count(),
                'activities'          => $activities->isNotEmpty() ? $activities->count() : Activity::count(),
                'indicators'          => Indicator::count(),
                'progress_reports'    => $progressQuery->count(),
                'evidences'           => Evidence::count(),
            ],
        ];

        // Avance físico global (promedio de los reportes filtrados)
        $data['metrics'] = [
            'global_physical_advance_avg' => round((float) $progressQuery->avg('physical_advance'), 2),
        ];

        return response()->json($data);
    }

    /**
     * GET /api/dashboard/progress-by-axis
     *
     * Parámetros opcionales:
     *  - year: filtra por año del POA
     *
     * Devuelve avance y cantidades por cada Eje Estratégico.
     */
    public function progressByAxis(Request $request)
    {
        $year = $request->input('year');

        // Cargamos el árbol correcto: eje -> objetivos -> productos -> poa -> actividades -> progresos
        $axes = StrategicAxis::with([
            'objectives.products.poa',
            'objectives.products.activities.progresses',
        ])->get();

        $result = $axes->map(function (StrategicAxis $axis) use ($year) {
            $objectives = $axis->objectives;

            // 1) Productos del eje, filtrando por año del POA si aplica
            $products = $objectives->flatMap(function ($objective) use ($year) {
                $prods = $objective->products;

                if ($year) {
                    $prods = $prods->filter(function ($product) use ($year) {
                        return $product->poa && (int)$product->poa->year === (int)$year;
                    });
                }

                return $prods;
            });

            // 2) Actividades y progresos derivados de esos productos
            $activities = $products->flatMap->activities;
            $progresses = $activities->flatMap->progresses;

            return [
                'axis_id'                => $axis->id,
                'axis_name'              => $axis->name,
                'objectives_count'       => $objectives->count(),
                'poas_count'             => $products->pluck('poa_id')->unique()->count(),
                'products_count'         => $products->count(),
                'activities_count'       => $activities->count(),
                'progress_reports_count' => $progresses->count(),
                'physical_advance_avg'   => $progresses->count()
                    ? round($progresses->avg('physical_advance'), 2)
                    : 0,
            ];
        });

        return response()->json([
            'filters' => ['year' => $year],
            'data'    => $result,
        ]);
    }


    /**
     * GET /api/dashboard/monthly-progress
     *
     * Parámetros:
     *  - year (opcional): si no se pasa, usa el año actual
     *
     * Agrupa por mes usando created_at de Progress.
     */
    public function monthlyProgress(Request $request)
    {
        $year = $request->input('year', now()->year);

        $rows = Progress::selectRaw("
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as reports_count,
                AVG(physical_advance) as physical_advance_avg
            ")
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Normalizamos y redondeamos
        $data = $rows->map(function ($row) {
            return [
                'month'                  => $row->month,
                'reports_count'          => (int) $row->reports_count,
                'physical_advance_avg'   => round((float) $row->physical_advance_avg, 2),
            ];
        });

        return response()->json([
            'filters' => ['year' => (int) $year],
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/dashboard/delayed-activities
     *
     * Parámetros opcionales:
     *  - date: fecha de corte (Y-m-d). Si no se envía, se usa hoy.
     *  - min_gap: porcentaje mínimo de brecha (100 - avance) para considerar "atrasado". Por defecto 10.
     *  - year: para filtrar por año del POA.
     *
     * Devuelve actividades vencidas con avance físico incompleto.
     */
    public function delayedActivities(Request $request)
    {
        $cutoffDate = $request->input('date')
            ? Carbon::parse($request->input('date'))
            : now();

        $minGap = (float) $request->input('min_gap', 10); // 10% por defecto
        $year   = $request->input('year');

        $activitiesQuery = Activity::with(['product.poa', 'progresses'])
            ->whereDate('end_date', '<', $cutoffDate->toDateString());

        if ($year) {
            $activitiesQuery->whereHas('product.poa', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        $activities = $activitiesQuery->get();

        // Para cada actividad tomamos el último progress (por fecha de creación)
        $delayed = $activities->map(function (Activity $activity) use ($minGap) {
            $lastProgress = $activity->progresses->sortByDesc('created_at')->first();

            $lastAdvance = $lastProgress ? (float) $lastProgress->physical_advance : 0.0;
            $gap = 100 - $lastAdvance;

            if ($gap >= $minGap) {
                return [
                    'activity_id'         => $activity->id,
                    'activity_name'       => $activity->name,
                    'responsible_unit'    => $activity->responsible_unit,
                    'end_date'            => optional($activity->end_date)->toDateString(),
                    'last_physical_advance' => $lastAdvance,
                    'gap_to_100'          => round($gap, 2),
                    'poa_year'            => optional(optional($activity->product)->poa)->year,
                    'product_name'        => optional($activity->product)->name,
                ];
            }

            return null;
        })->filter()->values();

        return response()->json([
            'filters' => [
                'date'    => $cutoffDate->toDateString(),
                'min_gap' => $minGap,
                'year'    => $year,
            ],
            'data'    => $delayed,
        ]);
    }
}
