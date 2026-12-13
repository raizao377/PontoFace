<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GeoLocationController;
use App\Http\Controllers\Api\ServerTimeController;
use App\Http\Controllers\Api\TerminalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/terminals', [TerminalController::class, 'index']);
    Route::post('/location/validate', [GeoLocationController::class, 'validateLocation']);
});

Route::get('/server-time', ServerTimeController::class);
