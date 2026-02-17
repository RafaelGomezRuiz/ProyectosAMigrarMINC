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
            // Buscar cover: primero en el álbum principal
            $cover = $a->photos->first();
            
            // Si no hay cover, buscar en los subálbumes
            if (!$cover) {
                $childAlbums = Album::where('parent_id', $a->id)
                    ->with(['photos' => function ($q) {
                        $q->select('id', 'album_id', 'path')->limit(1);
                    }])
                    ->get();
                
                foreach ($childAlbums as $child) {
                    if ($child->photos->isNotEmpty()) {
                        $cover = $child->photos->first();
                        break;
                    }
                }
            }
            
            $a->cover_url = $cover ? $this->minio->url($cover->path) : null;
            
            // Contar fotos del álbum principal + subálbumes
            $childrenPhotosCount = Album::where('parent_id', $a->id)
                ->withCount('photos')
                ->get()
                ->sum('photos_count');
            
            $a->photo_count = (int) $a->photos_count + $childrenPhotosCount;
            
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

        // Si no hay cover, buscar en los subálbumes
        if (!$cover) {
            $childAlbums = Album::where('parent_id', $album->id)
                ->with(['photos' => function ($q) {
                    $q->select('id', 'album_id', 'path')->limit(1);
                }])
                ->get();
            
            foreach ($childAlbums as $child) {
                if ($child->photos->isNotEmpty()) {
                    $cover = $child->photos->first();
                    break;
                }
            }
        }

        $album->cover_url = $cover ? $this->minio->url($cover->path) : null;
        
        // Contar fotos del álbum principal + subálbumes
        $childrenPhotosCount = Album::where('parent_id', $album->id)
            ->withCount('photos')
            ->get()
            ->sum('photos_count');
        
        $album->photo_count = (int) $album->photos_count + $childrenPhotosCount;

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
                // Buscar cover: primero en el subálbum
                $cover = $a->photos->first();
                
                // Si este subálbum no tiene fotos, buscar en sus propios subálbumes
                if (!$cover) {
                    $nestedChildren = Album::where('parent_id', $a->id)
                        ->with(['photos' => function ($q) {
                            $q->select('id', 'album_id', 'path')->limit(1);
                        }])
                        ->get();
                    
                    foreach ($nestedChildren as $nested) {
                        if ($nested->photos->isNotEmpty()) {
                            $cover = $nested->photos->first();
                            break;
                        }
                    }
                }
                
                $a->cover_url = $cover ? $this->minio->url($cover->path) : null;
                
                // Contar fotos del subálbum + sus propios subálbumes
                $nestedPhotosCount = Album::where('parent_id', $a->id)
                    ->withCount('photos')
                    ->get()
                    ->sum('photos_count');
                
                $a->photo_count = (int) $a->photos_count + $nestedPhotosCount;
                
                unset($a->photos);
                return $a;
            });

        return response()->json([
            'album' => $album,
            'children' => $children,
        ]);
    }
}
