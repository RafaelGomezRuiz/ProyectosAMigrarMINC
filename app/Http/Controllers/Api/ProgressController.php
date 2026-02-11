<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Progress;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ProgressController extends Controller
{
    public function store(Request $request, Task $task)  // ← Inyecta Task para ligar
    {
        $request->validate([
            'period_type' => 'required|in:monthly,quarterly,biannual,annual',
            'period_value' => 'required|string',
            'physical_advance' => 'required|numeric|min:0',
            'financial_spent' => 'required|numeric|min:0',
            'comments' => 'nullable|string',
            // Otros campos...
            'evidences.*' => 'file|mimes:pdf,jpg,png,docx|max:2048', // Evidencias múltiples
        ]);

        // Autorización ejemplo: solo responsable o jefe puede reportar
        $this->authorize('create-progress', $task);  // Asume Policy

        $progress = $task->progresses()->create([
            'reported_by_user_id' => Auth::id(),
            'period_type' => $request->period_type,
            'period_value' => $request->period_value,
            'physical_advance' => $request->physical_advance,
            'financial_spent' => $request->financial_spent,
            'status' => 'draft',  // Inicial
            // Otros...
            'comments' => $request->comments,
        ]);

        // Manejo de evidencias (múltiples archivos)
        if ($request->hasFile('evidences')) {
            foreach ($request->file('evidences') as $file) {
                $path = $file->store('evidences/' . $progress->period_value, 'public');
                $progress->evidences()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'file_name' => $file->hashName(),
                    'file_path' => $path,
                    'file_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'uploaded_by_user_id' => Auth::id(),
                ]);
            }
        }

        return response()->json($progress->load('evidences'), 201);
    }

    // Otros métodos: index (listar por task), show, update (para aprobar/rechazar), destroy
    public function index(Task $task)
    {
        return $task->progresses()->with('evidences')->get();
    }

    public function approve(Request $request, Progress $progress)
    {
        // Autorización: solo supervisor/admin
        $this->authorize('approve', $progress);

        $progress->update([
            'status' => 'approved',
            'approved_by_user_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        return response()->json($progress);
    }

    // Similar para reject...
}
