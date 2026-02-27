<?php


use App\Http\Controllers\Api\Admin\AlbumController;
use App\Http\Controllers\Api\Admin\PhotoController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\UserController;


use App\Http\Controllers\Api\Public\PublicAlbumController;
use App\Http\Controllers\Api\Public\PublicPhotoController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::prefix('public')->group(function () {
    Route::get('/photos', [PublicPhotoController::class, 'index']);
    Route::get('albums', [PublicAlbumController::class, 'roots']);
    Route::get('albums/{album}', [PublicAlbumController::class, 'show']);
    Route::get('albums/{album}/photos', [PublicPhotoController::class, 'byAlbum']);
    Route::get('photos/{photo}', [PublicPhotoController::class, 'show']);
});

// ─── Panel de Administración ────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {

    // Ruta pública de autenticación
    Route::post('/login', [AuthController::class, 'login']);

    // Rutas protegidas por JWT
    Route::middleware(['jwt.auth'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        // ── Usuarios ────────────────────────────────────────────────────────
        Route::apiResource('usuarios', UserController::class);
        Route::post('usuarios/{usuario}/password', [UserController::class, 'changePassword'])
            ->name('usuarios.password');

        // ── Roles ────────────────────────────────────────────────────────────
        Route::apiResource('roles', RoleController::class);

        // ── Álbumes ──────────────────────────────────────────────────────────
        Route::get('albums', [AlbumController::class, 'index']);
        Route::post('albums', [AlbumController::class, 'store']);
        Route::get('albums/{album}', [AlbumController::class, 'show']);
        Route::put('albums/{album}', [AlbumController::class, 'update']);
        Route::delete('albums/{album}', [AlbumController::class, 'destroy']);
        Route::get('albums/{album}/contents', [AlbumController::class, 'contents']);
        Route::get('albums/{album}/photos', [PhotoController::class, 'byAlbum']);

        // ── Fotos ─────────────────────────────────────────────────────────────
        Route::get('photos', [PhotoController::class, 'index']);
        Route::post('photos', [PhotoController::class, 'store']);
        Route::get('photos/{photo}', [PhotoController::class, 'show']);
        Route::post('photos/{photo}', [PhotoController::class, 'update']);
        Route::delete('photos/{photo}', [PhotoController::class, 'destroy']);
    });
});


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// rutas para el login
// 👇👇👇 AÑADE ESTA RUTA 👇👇👇
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::prefix('public')->group(function () {
    Route::get('/photos', [PublicPhotoController::class, 'index']);
    Route::get('albums', [PublicAlbumController::class, 'roots']);                 // álbumes padre
    Route::get('albums/{album}', [PublicAlbumController::class, 'show']);          // detalle + hijos
    Route::get('albums/{album}/photos', [PublicPhotoController::class, 'byAlbum']); // fotos por álbum
    Route::get('photos/{photo}', [PublicPhotoController::class, 'show']);          // detalle foto (incluye url)
});

// Rutas para el Panel de Administración
Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['jwt.auth'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        Route::apiResource('usuarios', UserController::class);

         // Albums
        Route::get('albums', [AlbumController::class, 'index']);
        Route::post('albums', [AlbumController::class, 'store']);
        Route::get('albums/{album}', [AlbumController::class, 'show']);
        Route::put('albums/{album}', [AlbumController::class, 'update']);
        Route::delete('albums/{album}', [AlbumController::class, 'destroy']);

        // Albums: contenido (hijos + fotos)
        Route::get('albums/{album}/contents', [AlbumController::class, 'contents']);

        // Photos
        Route::get('photos', [PhotoController::class, 'index']);
        Route::post('photos', [PhotoController::class, 'store']); // multipart: file
        Route::get('photos/{photo}', [PhotoController::class, 'show']);
        Route::post('photos/{photo}', [PhotoController::class, 'update']); // multipart (POST) para soportar file
        Route::delete('photos/{photo}', [PhotoController::class, 'destroy']);

        // Photos by album
        Route::get('albums/{album}/photos', [PhotoController::class, 'byAlbum']);


    });

});


