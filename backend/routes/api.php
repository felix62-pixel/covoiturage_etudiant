<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvisController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\TrackingController;
use App\Http\Controllers\Api\V1\TrajetController;
use App\Http\Controllers\Api\V1\VehiculeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::apiResource('trajets', TrajetController::class)->only(['index', 'show']);
    Route::get('trajets/{trajet}/positions', [TrackingController::class, 'index']);
    Route::get('users/{user}/avis', [AvisController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::apiResource('trajets', TrajetController::class)->only(['store', 'update', 'destroy']);
        Route::post('trajets/{trajet}/statut', [TrajetController::class, 'updateStatut']);
        Route::apiResource('vehicules', VehiculeController::class)
            ->only(['index', 'store', 'destroy']);
        Route::get('reservations', [ReservationController::class, 'index']);
        Route::post('trajets/{trajet}/reservations', [ReservationController::class, 'store']);
        Route::patch('reservations/{reservation}/statut', [ReservationController::class, 'updateStatut']);
        Route::post('trajets/{trajet}/positions', [TrackingController::class, 'store']);
        Route::post('trajets/{trajet}/avis', [AvisController::class, 'store']);
    });
});
