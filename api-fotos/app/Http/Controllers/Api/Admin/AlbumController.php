<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlbumController extends Controller
{
    public function index(Request $request)
    {
        $query = Album::query()
            ->withCount(['children', 'photos'])
            ->orderByDesc('id');

        // Filtros opcionales
        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        } else if ($request->boolean('only_roots')) {
            $query->whereNull('parent_id');
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'like', "%{$q}%");
        }

        return response()->json([
            'data' => $query->paginate($request->integer('per_page', 15)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'parent_id' => ['nullable','integer','exists:albums,id'],
        ]);

        $album = Album::create([
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Album creado.',
            'data' => $album->fresh()->loadCount(['children','photos']),
        ], 201);
    }

    public function show(Album $album)
    {
        $album->loadCount(['children','photos'])->load(['parent']);

        return response()->json([
            'data' => $album,
        ]);
    }

    public function update(Request $request, Album $album)
    {
        $data = $request->validate([
            'name' => ['sometimes','required','string','max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:albums,id',
                Rule::notIn([$album->id]), // no puede ser su propio padre
            ],
        ]);

        // Evitar bucle simple: que no se ponga como parent a un hijo directo/descendiente
        if (array_key_exists('parent_id', $data) && $data['parent_id']) {
            if ($this->isDescendant($album->id, (int)$data['parent_id'])) {
                return response()->json([
                    'message' => 'parent_id inválido: no puedes asignar un descendiente como padre.',
                ], 422);
            }
        }

        $album->fill($data);
        $album->save();

        return response()->json([
            'message' => 'Album actualizado.',
            'data' => $album->fresh()->loadCount(['children','photos']),
        ]);
    }

    public function destroy(Request $request, Album $album)
    {
        // Regla: si tiene hijos o fotos, no borrar (o decide soft delete y mover)
        $hasChildren = $album->children()->exists();
        $hasPhotos = $album->photos()->exists();

        if ($hasChildren || $hasPhotos) {
            return response()->json([
                'message' => 'No se puede eliminar: el álbum tiene sub-álbumes o fotos.',
                'meta' => ['has_children' => $hasChildren, 'has_photos' => $hasPhotos],
            ], 409);
        }

        $album->delete();

        return response()->json([
            'message' => 'Album eliminado.',
        ]);
    }

    public function contents(Request $request, Album $album)
    {
        $perPage = $request->integer('per_page', 24);

        $children = $album->children()
            ->withCount(['children','photos'])
            ->orderBy('name')
            ->get();

        // Fotos paginadas en ese álbum
        $photos = $album->photos()
            ->orderByDesc('uploaded_at')
            ->paginate($perPage);

        return response()->json([
            'data' => [
                'album' => $album->loadCount(['children','photos']),
                'children' => $children,
                'photos' => $photos,
            ],
        ]);
    }

    /**
     * Devuelve true si $candidateParentId es descendiente del álbum $albumId.
     */
    private function isDescendant(int $albumId, int $candidateParentId): bool
    {
        // Subimos desde candidateParent hacia arriba; si encontramos albumId => era descendiente
        $current = Album::query()->select('id','parent_id')->find($candidateParentId);
        $safety = 0;

        while ($current && $current->parent_id && $safety < 200) {
            if ((int)$current->parent_id === $albumId) {
                return true;
            }
            $current = Album::query()->select('id','parent_id')->find((int)$current->parent_id);
            $safety++;
        }

        return false;
    }
}
