<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Progress;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgressController extends Controller
{
    public function index(Request $request)
    {
        $query = Progress::query()->with([
            'activity',
            'activity.product',
            'activity.product.poa',
            'reportedByUser',
            'evidences'
        ]);

        // filtros opcionales
        if ($request->filled('activity_id')) {
            $query->where('activity_id', $request->activity_id);
        }

        if ($request->filled('report_period')) {
            $query->where('report_period', $request->report_period);
        }

        // paginación si Vue la pide
        if ($request->has('per_page')) {
            $perPage = intval($request->per_page ?? 10);
            return response()->json($query->paginate($perPage));
        }

        // si no envía per_page → mandar todo
        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'activity_id' => [
                'required',
                'integer',
                Rule::exists((new Activity)->getTable(), 'id'),
            ],
            'reported_by_user_id' => [
                'nullable',
                'integer',
                Rule::exists((new User)->getTable(), 'id'),
            ],
            'report_period' => ['required', 'string', 'max:50'],
            'physical_advance' => ['required', 'numeric', 'between:0,100'],
            'financial_spent' => ['nullable', 'numeric', 'min:0'],
            'comments' => ['nullable', 'string'],
        ]);

        $progress = Progress::create($validated);

        return response()->json(
            $progress->load([
                'activity',
                'activity.product',
                'activity.product.poa',
                'reportedByUser',
                'evidences'
            ]),
            201
        );
    }

    public function show(Progress $progress)
    {
        return response()->json(
            $progress->load([
                'activity',
                'activity.product',
                'activity.product.poa',
                'reportedByUser',
                'evidences'
            ])
        );
    }

    public function update(Request $request, Progress $progress)
    {
        $validated = $request->validate([
            'activity_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Activity)->getTable(), 'id'),
            ],
            'reported_by_user_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists((new User)->getTable(), 'id'),
            ],
            'report_period' => ['sometimes', 'required', 'string', 'max:50'],
            'physical_advance' => ['sometimes', 'required', 'numeric', 'between:0,100'],
            'financial_spent' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'comments' => ['sometimes', 'nullable', 'string'],
        ]);

        $progress->update($validated);

        return response()->json(
            $progress->load([
                'activity',
                'activity.product',
                'activity.product.poa',
                'reportedByUser'
            ])
        );
    }

    public function destroy(Progress $progress)
    {
        $progress->delete();
        return response()->json(null, 204);
    }
}
