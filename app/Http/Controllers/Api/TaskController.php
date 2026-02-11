<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Task::with(['activity.product.poaDepartment']);

        if ($request->filled('activity_id')) {
            $query->where('activity_id', $request->activity_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($qq) use ($s) {
                $qq->where('name', 'like', "%{$s}%")
                    ->orWhere('area_responsable', 'like', "%{$s}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // ✅ seguridad
        $this->scopeByUserDepartment($query, $user);

        return response()->json($query->orderBy('id', 'desc')->get());
    }
    public function byActivity(Request $request, Activity $activity)
    {
        $user = $request->user();

        if ($user && $user->role !== User::ROLE_ADMIN) {
            $deptId = $user->department_id;
            $aDeptId = $activity->product?->poaDepartment?->department_id;
            if (!$deptId || (int)$deptId !== (int)$aDeptId) {
                return response()->json(['message' => 'No autorizado.'], 403);
            }
        }

        return response()->json(
            $activity->tasks()->orderBy('id', 'desc')->get()
        );
    }

    protected function userIsAdmin(?User $user): bool
    {
        return $user && $user->role === User::ROLE_ADMIN;
    }

    protected function scopeByUserDepartment($query, ?User $user): void
    {
        if ($this->userIsAdmin($user)) return;

        $deptId = $user?->department_id;
        if (!$deptId) {
            $query->whereRaw('1=0');
            return;
        }

        $query->whereHas('activity.product.poaDepartment', function ($q) use ($deptId) {
            $q->where('department_id', $deptId);
        });
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'activity_id' => ['required', 'integer', Rule::exists((new Activity)->getTable(), 'id')],
            'name' => ['required', 'string', 'max:255'],
            'area_responsable' => ['required', 'string', 'max:255'],
            'involucrados' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['internal', 'external', 'both'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'requires_budget' => ['required', 'boolean'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (empty($validated['requires_budget'])) {
            $validated['budget_amount'] = null;
        }

        $task = Task::create($validated);

        return response()->json($task->load('activity'), 201);
    }

    public function show(Task $task)
    {
        return response()->json($task->load('activity'));
    }

    public function update(Request $request, Task $task)
    {
        $validated = $request->validate([
            'activity_id' => ['sometimes', 'integer', Rule::exists((new Activity)->getTable(), 'id')],
            'name' => ['sometimes', 'string', 'max:255'],
            'area_responsable' => ['sometimes', 'string', 'max:255'],
            'involucrados' => ['sometimes', 'nullable', 'string'],
            'type' => ['sometimes', Rule::in(['intern', 'extern', 'both'])],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'requires_budget' => ['sometimes', 'boolean'],
            'budget_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]);

        if (array_key_exists('requires_budget', $validated) && !$validated['requires_budget']) {
            $validated['budget_amount'] = null;
        }

        $task->update($validated);

        return response()->json($task->load('activity'));
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return response()->json(null, 204);
    }
}
