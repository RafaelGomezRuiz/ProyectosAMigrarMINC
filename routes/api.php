<?php

use Illuminate\Support\Facades\Route;

// Controladores Admin
use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\EmpleadoHabilController;
use App\Http\Controllers\Api\Admin\GestionVotosController;
use App\Http\Controllers\Api\Admin\PostulanteController;
use App\Http\Controllers\Api\Admin\ProcesoController;
use App\Http\Controllers\Api\Admin\ResultadoController;
use App\Http\Controllers\Api\Admin\VotosAdminController;

// Controladores POA / MIGRACIÓN
use App\Http\Controllers\Api\StrategicAxisController;
use App\Http\Controllers\Api\StrategicObjectiveController;
use App\Http\Controllers\Api\POAController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\IndicatorController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\VotacionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Este es el archivo completo y funcional.
| El login NO está protegido (correcto)
| Las rutas protegidas usan auth:api (correcto)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | LOGIN (SIN MIDDLEWARE)
    |--------------------------------------------------------------------------
    */
    Route::post('/login', [AuthController::class, 'login']);


    /*
    |--------------------------------------------------------------------------
    | RUTAS PROTEGIDAS (JWT + CARGA DE USUARIO)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:api'])->group(function () {

        // Autenticación
        Route::get('/me',      [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh',[AuthController::class, 'refresh']);


        /*
        |--------------------------------------------------------------------------
        | USUARIOS (CRUD) — SOLO ADMIN EN CONTROLLER
        |--------------------------------------------------------------------------
        */
        Route::apiResource('usuarios', UserController::class);

        // Cambiar contraseña
        Route::post('usuarios/{usuario}/password', [UserController::class, 'changePassword']);


        /*
        |--------------------------------------------------------------------------
        | MÓDULOS DE POA / MIGRACIÓN
        |--------------------------------------------------------------------------
        */

        Route::apiResource('strategic-axes', StrategicAxisController::class);
        Route::apiResource('strategic-objectives', StrategicObjectiveController::class);
        Route::apiResource('poas', POAController::class);

        Route::apiResource('products', ProductController::class);
        Route::get('poas/{poa}/products', [ProductController::class, 'byPoa']);

        Route::apiResource('activities', ActivityController::class);
        Route::apiResource('indicators', IndicatorController::class);
        Route::apiResource('progresses', ProgressController::class);
        Route::apiResource('evidences', EvidenceController::class);


        /*
        |--------------------------------------------------------------------------
        | MÓDULOS COMPLEMENTARIOS (si los necesitas)
        |--------------------------------------------------------------------------
        */
        Route::apiResource('empleados-habil', EmpleadoHabilController::class);
        Route::apiResource('gestion-votos', GestionVotosController::class);
        Route::apiResource('postulantes', PostulanteController::class);
        Route::apiResource('procesos', ProcesoController::class);
        Route::apiResource('resultados', ResultadoController::class);
        Route::apiResource('votos-admin', VotosAdminController::class);
        Route::apiResource('votaciones', VotacionController::class);

    }); // END middleware auth:api

}); // END prefix admin
