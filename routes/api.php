<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FaceChallengeController;
use App\Http\Controllers\Api\FaceEnrollmentController;
use App\Http\Controllers\Api\GeoLocationController;
use App\Http\Controllers\Api\ServerTimeController;
use App\Http\Controllers\Api\TerminalController;
use App\Http\Controllers\Api\TimeEntryController;
use App\Http\Middleware\SetCurrentEmpresa;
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

    Route::middleware(SetCurrentEmpresa::class)
        ->prefix('/face/enrollment')
        ->name('face.enrollment.')
        ->group(function (): void {
            Route::get('/', [FaceEnrollmentController::class, 'show'])->name('show');
            Route::post('/', [FaceEnrollmentController::class, 'store'])
                ->middleware('throttle:3,1')
                ->name('store');
            Route::delete('/', [FaceEnrollmentController::class, 'destroy'])->name('destroy');
        });

    Route::middleware(SetCurrentEmpresa::class)->group(function (): void {
        Route::post('/face/challenges', [FaceChallengeController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('face.challenges.store');
        Route::get('/time-entries', [TimeEntryController::class, 'index'])
            ->name('time-entries.index');
        Route::post('/time-entries', [TimeEntryController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('time-entries.store');
    });
});

Route::get('/server-time', ServerTimeController::class);
