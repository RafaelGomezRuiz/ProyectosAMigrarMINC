<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Photo;
use App\Services\MinioService;
use Illuminate\Http\Request;

class PhotoController extends Controller
{
    public function __construct(private MinioService $minio) {}

    public function index(Request $request)
    {
        $query = Photo::query()
            ->with(['album:id,name', 'user:id,name'])
            ->orderByDesc('uploaded_at');

        if ($request->filled('album_id')) {
            $query->where('album_id', $request->album_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($qq) use ($q) {
                $qq->where('title', 'like', "%{$q}%")
                   ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $photos = $query->paginate($request->integer('per_page', 15));

        // agregar url a cada item
        $photos->getCollection()->transform(function (Photo $p) {
            $p->setAttribute('url', $this->minio->url($p->path));
            return $p;
        });

        return response()->json(['data' => $photos]);
    }

    public function byAlbum(Request $request, Album $album)
    {
        $photos = $album->photos()
            ->orderByDesc('uploaded_at')
            ->paginate($request->integer('per_page', 24));

        $photos->getCollection()->transform(function (Photo $p) {
            $p->setAttribute('url', $this->minio->url($p->path));
            return $p;
        });

        return response()->json([
            'data' => $photos,
            'meta' => ['album' => $album->only(['id','name','parent_id'])],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'album_id' => ['required','integer','exists:albums,id'],
            'title' => ['required','string','max:255'],
            'description' => ['nullable','string'],
            'file' => ['required','file','mimes:jpg,jpeg,png,webp,gif','max:10240'], // 10MB
        ]);

        $path = $this->minio->upload($request->file('file'), 'albums/'.$data['album_id']);

        $photo = Photo::create([
            'album_id' => $data['album_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'user_id' => $request->user()->id,
            'path' => $path,
            'uploaded_at' => now(),
        ]);

        $photo->load(['album:id,name', 'user:id,name']);
        $photo->setAttribute('url', $this->minio->url($photo->path));

        return response()->json([
            'message' => 'Foto subida.',
            'data' => $photo,
        ], 201);
    }

    public function show(Photo $photo)
    {
        $photo->load(['album:id,name', 'user:id,name']);
        $photo->setAttribute('url', $this->minio->url($photo->path));

        return response()->json(['data' => $photo]);
    }

    /**
     * Update soportando multipart con nuevo file opcional.
     * Por eso la ruta es POST /photos/{photo} (muchos servers/proxies complican PUT multipart).
     */
    public function update(Request $request, Photo $photo)
    {
        $data = $request->validate([
            'album_id' => ['sometimes','required','integer','exists:albums,id'],
            'title' => ['sometimes','required','string','max:255'],
            'description' => ['nullable','string'],
            'file' => ['nullable','file','mimes:jpg,jpeg,png,webp,gif','max:10240'],
        ]);

        // Si cambian album_id, lo aplicamos primero para subir en folder correcto
        if (isset($data['album_id'])) {
            $photo->album_id = (int)$data['album_id'];
        }

        if ($request->hasFile('file')) {
            // borrar anterior (si existe)
            if (!empty($photo->path)) {
                $this->minio->delete($photo->path);
            }

            $newPath = $this->minio->upload($request->file('file'), 'albums/'.$photo->album_id);
            $photo->path = $newPath;
            $photo->uploaded_at = now();
        }

        if (isset($data['title'])) $photo->title = $data['title'];
        if (array_key_exists('description', $data)) $photo->description = $data['description'];

        $photo->save();

        $photo->load(['album:id,name', 'user:id,name']);
        $photo->setAttribute('url', $this->minio->url($photo->path));

        return response()->json([
            'message' => 'Foto actualizada.',
            'data' => $photo,
        ]);
    }

    public function destroy(Photo $photo)
    {
        if (!empty($photo->path)) {
            $this->minio->delete($photo->path);
        }

        $photo->delete();

        return response()->json([
            'message' => 'Foto eliminada.',
        ]);
    }
}
