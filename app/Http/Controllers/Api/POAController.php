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
    /**
     * LISTAR POAS
     */
    public function index(Request $request)
    {
        $query = POA::with(['strategicObjective', 'responsibleUser']);

        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        if ($request->filled('strategic_objective_id')) {
            $query->where('strategic_objective_id', $request->strategic_objective_id);
        }

        return response()->json($query->orderBy('year', 'desc')->get());
    }

    /**
     * CREAR POA
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'strategic_objective_id' => [
                'required',
                'integer',
                Rule::exists('strategic_objectives', 'id'),
            ],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'status' => ['required', 'string', 'max:50'],  // debe existir en tu BD
        ]);

        $poa = POA::create($validated);

        return response()->json(
            $poa->load(['strategicObjective', 'responsibleUser']),
            201
        );
    }

    /**
     * MOSTRAR UN POA
     */
    public function show(POA $poa)
    {
        return response()->json(
            $poa->load(['strategicObjective', 'responsibleUser', 'products'])
        );
    }

    /**
     * ACTUALIZAR POA
     */
    public function update(Request $request, POA $poa)
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
            'strategic_objective_id' => [
                'sometimes',
                'integer',
                Rule::exists('strategic_objectives', 'id'),
            ],
            'responsible_user_id' => [
                'sometimes',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'status' => ['sometimes', 'string', 'max:50'],
        ]);

        $poa->update($validated);

        return response()->json(
            $poa->load(['strategicObjective', 'responsibleUser'])
        );
    }

    /**
     * ELIMINAR POA
     */
    public function destroy(POA $poa)
    {
        $poa->delete();
        return response()->json(null, 204);
    }
}
