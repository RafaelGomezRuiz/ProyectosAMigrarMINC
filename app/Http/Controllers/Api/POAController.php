<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\POA;
use App\Models\StrategicObjective;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class POAController extends Controller
{
    public function index(Request $request)
    {
        $query = POA::query()->with(['strategicObjective', 'responsibleUser']);

        if ($request->filled('year')) {
            $query->where('year', $request->get('year'));
        }

        if ($request->filled('strategic_objective_id')) {
            $query->where('strategic_objective_id', $request->get('strategic_objective_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'strategic_objective_id' => [
                'required',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id'),
            ],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists((new User)->getTable(), 'id'),
            ],
            'status' => ['required', 'string', 'max:50'],
        ]);

        $poa = POA::create($validated);

        return response()->json($poa->load(['strategicObjective', 'responsibleUser']), 201);
    }

    public function show(POA $poa)
    {
        $poa->load(['strategicObjective', 'responsibleUser', 'products']);

        return response()->json($poa);
    }

    public function update(Request $request, POA $poa)
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
            'strategic_objective_id' => [
                'sometimes',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id'),
            ],
            'responsible_user_id' => [
                'sometimes',
                'integer',
                Rule::exists((new User)->getTable(), 'id'),
            ],
            'status' => ['sometimes', 'string', 'max:50'],
        ]);

        $poa->update($validated);

        return response()->json($poa->load(['strategicObjective', 'responsibleUser']));
    }

    public function destroy(POA $poa)
    {
        $poa->delete();

        return response()->json(null, 204);
    }
}
