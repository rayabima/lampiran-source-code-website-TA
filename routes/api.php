<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\API\SolarReadingController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\AuthController;

Route::prefix('solar-readings')->middleware('throttle:iot')->group(function () {
    Route::post('/', [SolarReadingController::class, 'store']);
    Route::get('/latest', [SolarReadingController::class, 'latest']);
    Route::get('/range', [SolarReadingController::class, 'getByDateRange']);
    Route::get('/stats', [SolarReadingController::class, 'getStatistics']);
});

Route::prefix('auth')->group(function() {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth:sanctum')->get('/profile', function (Request $request) {
    $user = $request->user();

    return response()->json([
        'name' => $user->name,
        'email' => $user->email,
        'role' => $user->role,
    ]);
});