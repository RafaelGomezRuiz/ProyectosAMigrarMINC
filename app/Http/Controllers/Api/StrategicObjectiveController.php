<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StrategicObjective;
use App\Models\StrategicAxis;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StrategicObjectiveController extends Controller
{
    public function index(Request $request)
    {
        $query = StrategicObjective::query()->with('strategicAxis');

        if ($request->filled('strategic_axis_id')) {
            $query->where('strategic_axis_id', $request->get('strategic_axis_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'strategic_axis_id' => [
                'required',
                'integer',
                Rule::exists((new StrategicAxis)->getTable(), 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $objective = StrategicObjective::create($validated);

        return response()->json($objective->load('strategicAxis'), 201);
    }

    public function show(StrategicObjective $strategicObjective)
    {
        $strategicObjective->load('strategicAxis', 'poas');

        return response()->json($strategicObjective);
    }

    public function update(Request $request, StrategicObjective $strategicObjective)
    {
        $validated = $request->validate([
            'strategic_axis_id' => [
                'sometimes',
                'integer',
                Rule::exists((new StrategicAxis)->getTable(), 'id'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $strategicObjective->update($validated);

        return response()->json($strategicObjective->load('strategicAxis'));
    }

    public function destroy(StrategicObjective $strategicObjective)
    {
        $strategicObjective->delete();

        return response()->json(null, 204);
    }
}
