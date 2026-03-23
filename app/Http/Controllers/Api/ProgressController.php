<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Progress;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgressController extends Controller
{
    /**
     * LISTAR
     */
    public function index(Request $request)
    {
        $query = Progress::with(['task', 'reportedBy']);

        // 🔎 Filtros
        if ($request->filled('search')) {
            $query->where('period_value', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('task_id')) {
            $query->where('task_id', $request->task_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(
            $query->orderBy('id', 'desc')
                  ->paginate($request->get('per_page', 10))
        );
    }

    /**
     * CREAR
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'task_id' => 'required|exists:tasks,id',
            'period_type' => 'required|in:monthly,quarterly,biannual,annual',
            'period_value' => 'required|string|max:50',
            'physical_advance' => 'required|numeric|min:0',
            'physical_target_this_period' => 'nullable|numeric|min:0',
            'financial_spent' => 'required|numeric|min:0',
            'financial_target_this_period' => 'nullable|numeric|min:0',
            'comments' => 'nullable|string',
            'status' => 'nullable|in:draft,submitted,approved,rejected',
        ]);

        $progress = Progress::create([
            'task_id' => $validated['task_id'],
            'reported_by_user_id' => Auth::id(),
            'period_type' => $validated['period_type'],
            'period_value' => $validated['period_value'],
            'physical_advance' => $validated['physical_advance'],
            'physical_target_this_period' => $validated['physical_target_this_period'] ?? 0,
            'financial_spent' => $validated['financial_spent'],
            'financial_target_this_period' => $validated['financial_target_this_period'] ?? 0,
            'status' => $validated['status'] ?? 'draft',
            'comments' => $validated['comments'] ?? null,
        ]);

        return response()->json(
            $progress->load(['task', 'reportedBy']),
            201
        );
    }

    /**
     * ACTUALIZAR
     */
    public function update(Request $request, Progress $progress)
    {
        $validated = $request->validate([
            'period_type' => 'required|in:monthly,quarterly,biannual,annual',
            'period_value' => 'required|string|max:50',
            'physical_advance' => 'required|numeric|min:0',
            'physical_target_this_period' => 'nullable|numeric|min:0',
            'financial_spent' => 'required|numeric|min:0',
            'financial_target_this_period' => 'nullable|numeric|min:0',
            'comments' => 'nullable|string',
            'status' => 'required|in:draft,submitted,approved,rejected',
        ]);

        $progress->update($validated);

        return response()->json(
            $progress->load(['task', 'reportedBy'])
        );
    }

    /**
     * ELIMINAR
     */
    public function destroy(Progress $progress)
    {
        $progress->delete();

        return response()->json([
            'message' => 'Registro eliminado correctamente'
        ]);
    }
}
