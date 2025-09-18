<?php

declare(strict_types=1);

use ApiMocker\Http\Controllers\RouteDiscoveryController;
use ApiMocker\Http\Controllers\RunController;
use ApiMocker\Http\Controllers\ScenarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ScenarioController::class, 'index'])->name('apimocker.dashboard');

Route::prefix('scenarios')->group(function (): void {
    Route::get('/', [ScenarioController::class, 'index'])->name('apimocker.scenarios.index');
    Route::post('/', [ScenarioController::class, 'store'])->name('apimocker.scenarios.store');
    Route::get('/{scenario}', [ScenarioController::class, 'show'])->name('apimocker.scenarios.show');
    Route::put('/{scenario}', [ScenarioController::class, 'update'])->name('apimocker.scenarios.update');
    Route::post('/{scenario}/run', [ScenarioController::class, 'run'])->name('apimocker.scenarios.run');
});

Route::prefix('runs')->group(function (): void {
    Route::get('/', [RunController::class, 'index'])->name('apimocker.runs.index');
    Route::get('/{run}', [RunController::class, 'show'])->name('apimocker.runs.show');
});

Route::get('/routes/discover', [RouteDiscoveryController::class, 'index'])->name('apimocker.routes.discover');
