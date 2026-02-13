<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Services\MinioService;
use Illuminate\Http\Request;

class PublicAlbumController extends Controller
{
    public function __construct(private MinioService $minio) {}

    public function roots(Request $request)
    {
        $perPage = (int) $request->query('per_page', 20);

        $albums = Album::query()
            ->whereNull('parent_id')
            ->withCount('photos')
            ->with(['photos' => function ($q) {
                $q->select('id', 'album_id', 'path')
                    ->inRandomOrder()
                    ->limit(1);
            }])
            ->orderByDesc('id')
            ->paginate($perPage);

        $albums->getCollection()->transform(function ($a) {
            $cover = $a->photos->first();
            $a->cover_url = $cover ? $this->minio->url($cover->path) : null;
            $a->photo_count = (int) $a->photos_count;
            unset($a->photos); // no mandamos la relación, solo cover_url
            return $a;
        });

        return response()->json($albums);
    }

    public function show(Album $album)
    {
        $album->loadCount('photos');

        $cover = $album->photos()
            ->select('id', 'album_id', 'path')
            ->inRandomOrder()
            ->first();

        $album->cover_url = $cover ? $this->minio->url($cover->path) : null;
        $album->photo_count = (int) $album->photos_count;

        $children = Album::query()
            ->where('parent_id', $album->id)
            ->withCount('photos')
            ->with(['photos' => function ($q) {
                $q->select('id', 'album_id', 'path')
                    ->inRandomOrder()
                    ->limit(1);
            }])
            ->orderByDesc('id')
            ->get()
            ->map(function ($a) {
                $cover = $a->photos->first();
                $a->cover_url = $cover ? $this->minio->url($cover->path) : null;
                $a->photo_count = (int) $a->photos_count;
                unset($a->photos);
                return $a;
            });

        return response()->json([
            'album' => $album,
            'children' => $children,
        ]);
    }
}
