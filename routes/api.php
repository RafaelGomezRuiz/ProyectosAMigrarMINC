<?php

use App\Http\Controllers\Api\DepartmentRRHHController;
use App\Http\Controllers\Api\PoaDepartmentController;
use Illuminate\Support\Facades\Route;

// ==== Controladores Admin ====
use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\UserController;

// ==== Controladores POA / MIGRACIÓN ====
use App\Http\Controllers\Api\StrategicAxisController;
use App\Http\Controllers\Api\StrategicObjectiveController;
use App\Http\Controllers\Api\POAController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\IndicatorController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\RegionController;
use App\Http\Controllers\Api\ProvinceController;
use App\Http\Controllers\Api\MunicipalityController;

// ==== Dashboard ====
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Archivo completo, limpio y funcional.
| - /api/admin/login (sin middleware)
| - Resto protegido con auth:api (JWT)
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
    | RUTAS PROTEGIDAS (JWT)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:api'])->group(function () {

        /*
        |--------------------------------------------------------------------------
        | AUTENTICACIÓN
        |--------------------------------------------------------------------------
        */
        Route::get('/me',      [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh',[AuthController::class, 'refresh']);

        /*
        |--------------------------------------------------------------------------
        | USUARIOS (CRUD)
        |--------------------------------------------------------------------------
        */
        Route::get('usuarios', [UserController::class, 'index']);
        Route::post('usuarios', [UserController::class, 'store']);
        Route::get('usuarios/{usuario}', [UserController::class, 'show']);
        Route::match(['put','patch'], 'usuarios/{usuario}', [UserController::class, 'update']);
        Route::delete('usuarios/{usuario}', [UserController::class, 'destroy']);
        Route::post('usuarios/{usuario}/password', [UserController::class, 'changePassword']);


        /*
        |--------------------------------------------------------------------------
        | DEPARTAMENTOS (UNIDADES EJECUTORAS)
        |--------------------------------------------------------------------------
        | type: misional / transversal
        */
        Route::apiResource('departments', DepartmentController::class);
        /* ---- Departments vía RRHH (PROXY) ---- */
        Route::get('rrhh/departments', [DepartmentRRHHController::class, 'index']);
        Route::get('getdepartments', [DepartmentController::class, 'getdepartment']);
        Route::get('rrhh/departments/{id}', [DepartmentRRHHController::class, 'show']);


        /*
        |--------------------------------------------------------------------------
        | MÓDULOS DE PLANIFICACIÓN (Ejes, Objetivos, POA, Productos, etc.)
        |--------------------------------------------------------------------------
        */

        // Ejes estratégicos
        Route::apiResource('strategic-axes', StrategicAxisController::class);

        // Objetivos estratégicos
        Route::apiResource('strategic-objectives', StrategicObjectiveController::class);

        // POA (ya no tiene strategic_objective_id directo; los objetivos llegan via productos)
        Route::apiResource('poas', POAController::class);
        Route::get('/poas/{poa}/departments', [PoaDepartmentController::class, 'index']);
        Route::post('/poas/{poa}/departments', [PoaDepartmentController::class, 'store']);
        Route::put('/poa-departments/{poaDepartment}', [PoaDepartmentController::class, 'update']);
        Route::get('/poa-departments', [PoaDepartmentController::class, 'list']); // ✅ AQUI
        // ✅ NUEVO: “Mi POA” (poa_department del depto del usuario para un año o el último)
        Route::get('/my/poa-department', [PoaDepartmentController::class, 'myPoaDepartment']);


        // Productos: vinculados a POA, Objetivo Estratégico y Departamento
        Route::apiResource('products', ProductController::class);

        // Actividades: vinculadas a productos y departamento responsable
        Route::apiResource('activities', ActivityController::class);

        // Indicadores
        Route::apiResource('indicators', IndicatorController::class);

        // Reportes de avance
        Route::apiResource('progresses', ProgressController::class);
        Route::get('tasks/{task}/progresses', [ProgressController::class, 'index']);
        Route::post('tasks/{task}/progresses', [ProgressController::class, 'store']);
        Route::post('progresses/{progress}/approve', [ProgressController::class, 'approve']);

        // Evidencias
        Route::apiResource('evidences', EvidenceController::class);

        // Tareas (Tasks)
        Route::apiResource('tasks', TaskController::class);

        // Regiones, Provincias, Municipios
        Route::apiResource('regions', RegionController::class);
        Route::apiResource('provinces', ProvinceController::class);
        Route::apiResource('municipalities', MunicipalityController::class);

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD — ESTADÍSTICAS
        | Endpoints reales:
        |   GET /api/admin/dashboard/overview
        |   GET /api/admin/dashboard/progress-by-axis
        |   GET /api/admin/dashboard/monthly-progress
        |   GET /api/admin/dashboard/delayed-activities
        |--------------------------------------------------------------------------
        */
        Route::prefix('dashboard')->group(function () {
            Route::get('/overview',           [DashboardController::class, 'overview']);
            Route::get('/progress-by-axis',   [DashboardController::class, 'progressByAxis']);
            Route::get('/monthly-progress',   [DashboardController::class, 'monthlyProgress']);
            Route::get('/delayed-activities', [DashboardController::class, 'delayedActivities']);
        });
    });
});
// END prefix admin
