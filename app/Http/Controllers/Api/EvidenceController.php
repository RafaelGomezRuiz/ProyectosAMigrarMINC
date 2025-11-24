<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evidence;
use App\Models\Progress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EvidenceController extends Controller
{
    public function index(Request $request)
    {
        $query = Evidence::query()->with('progress');

        if ($request->filled('progress_id')) {
            $query->where('progress_id', $request->get('progress_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'progress_id' => [
                'required',
                'integer',
                Rule::exists((new Progress)->getTable(), 'id'),
            ],
            'file' => ['required', 'file', 'max:10240'], // 10 MB
        ]);

        $file = $request->file('file');

        $path = $file->store('evidences', 'public');

        $evidence = Evidence::create([
            'progress_id' => $validated['progress_id'],
            'file_name'   => $file->getClientOriginalName(),
            'file_path'   => $path,
            'file_type'   => $file->getClientMimeType(),
        ]);

        return response()->json($evidence->load('progress'), 201);
    }

    public function show(Evidence $evidence)
    {
        $evidence->load('progress');

        return response()->json($evidence);
    }

    public function update(Request $request, Evidence $evidence)
    {
        // Por simplicidad solo permitimos cambiar el nombre lógico
        $validated = $request->validate([
            'file_name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $evidence->update($validated);

        return response()->json($evidence->load('progress'));
    }

    public function destroy(Evidence $evidence)
    {
        // Eliminar archivo físico si existe
        if ($evidence->file_path && Storage::disk('public')->exists($evidence->file_path)) {
            Storage::disk('public')->delete($evidence->file_path);
        }

        $evidence->delete();

        return response()->json(null, 204);
    }
}
