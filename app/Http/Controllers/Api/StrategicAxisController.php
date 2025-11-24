<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StrategicAxis;
use Illuminate\Http\Request;

class StrategicAxisController extends Controller
{
    public function index()
    {
        // Ejes con sus objetivos y POAs debajo (si quieres más liviano, quita los with)
        $axes = StrategicAxis::with('objectives.poas')->get();

        return response()->json($axes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $axis = StrategicAxis::create($validated);

        return response()->json($axis, 201);
    }

    public function show(StrategicAxis $strategicAxis)
    {
        $strategicAxis->load('objectives.poas');

        return response()->json($strategicAxis);
    }

    public function update(Request $request, StrategicAxis $strategicAxis)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $strategicAxis->update($validated);

        return response()->json($strategicAxis);
    }

    public function destroy(StrategicAxis $strategicAxis)
    {
        $strategicAxis->delete();

        return response()->json(null, 204);
    }
}
