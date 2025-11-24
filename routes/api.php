<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\Admin\EmpleadoHabilController;
use App\Http\Controllers\Api\Admin\GestionVotosController;
use App\Http\Controllers\Api\Admin\PostulanteController;
use App\Http\Controllers\Api\Admin\ProcesoController;
use App\Http\Controllers\Api\Admin\ResultadoController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\VotosAdminController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\IndicatorController;
use App\Http\Controllers\Api\POAController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\StrategicAxisController;
use App\Http\Controllers\Api\StrategicObjectiveController;
use App\Http\Controllers\Api\VotacionController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Tymon\JWTAuth\Http\Middleware\Authenticate as JwtAuthenticate;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// rutas para el login


// Rutas para el Panel de Administración
Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware(['jwt.auth'])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
          // Usuarios (CRUD)
        Route::apiResource('usuarios', UserController::class);

        // Cambiar contraseña de un usuario concreto
        Route::post('usuarios/{usuario}/password', [UserController::class, 'changePassword']);
// routes/api.php (dentro del grupo admin protegido con jwt)
        Route::apiResource('strategic-axes', StrategicAxisController::class);
        Route::apiResource('strategic-objectives', StrategicObjectiveController::class);
        Route::apiResource('poas', POAController::class);
        Route::apiResource('products', ProductController::class);
        Route::get('poas/{poa}/products', [ProductController::class, 'byPoa']); // extra
        Route::apiResource('activities', ActivityController::class);
        Route::apiResource('indicators', IndicatorController::class);
        Route::apiResource('progresses', ProgressController::class);
        Route::apiResource('evidences', EvidenceController::class);

    });

});


