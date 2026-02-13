<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Photo;
use App\Services\MinioService;
use Illuminate\Http\Request;

class PublicPhotoController extends Controller
{
    public function __construct(private MinioService $minio) {}
    public function index(Request $request)
    {
        $photos = Photo::query()
            ->orderByDesc('uploaded_at')
            ->paginate($request->integer('per_page', 24));

        $photos->getCollection()->transform(function (Photo $p) {
            $p->setAttribute('url', $this->minio->url($p->path));
            return $p;
        });

        return response()->json([
            'data' => $photos,
        ]);
    }
    public function byAlbum(Request $request, Album $album)
    {
        $perPage = $request->integer('per_page', 24);

        $photos = $album->photos()
            ->with(['user:id,name']) // ✅ usuario
            ->orderByDesc('uploaded_at')
            ->paginate($perPage);

        $photos->getCollection()->transform(function (Photo $p) {
            $p->setAttribute('url', $p->path ? $this->minio->url($p->path) : null);

            // ✅ campos para overlay
            $p->setAttribute('user_name', $p->user?->name);
            $p->setAttribute('uploaded_at', $p->uploaded_at ?? $p->created_at);

            // evita mandar objeto user completo si no lo necesitas
            unset($p->user);

            return $p;
        });

        // ✅ devolvemos el paginator dentro de data (manteniendo tu estructura)
        return response()->json([
            'data' => $photos,
            'meta' => ['album' => $album->only(['id', 'name', 'parent_id'])],
        ]);
    }

    public function show(Photo $photo)
    {
        $photo->load(['album:id,name', 'user:id,name']);

        $photo->setAttribute('url', $photo->path ? $this->minio->url($photo->path) : null);
        $photo->setAttribute('user_name', $photo->user?->name);
        $photo->setAttribute('uploaded_at', $photo->uploaded_at ?? $photo->created_at);

        unset($photo->user);

        return response()->json(['data' => $photo]);
    }
}
