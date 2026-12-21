<?php

use Illuminate\Support\Facades\Route;
use Plugin\AdminInsights\Controllers\InsightsController;

Route::prefix('api/v1/admin-insights')->middleware('admin')->group(function () {
    Route::get('/report', [InsightsController::class, 'report']);
    Route::get('/meta', [InsightsController::class, 'meta']);
    Route::get('/storage', [InsightsController::class, 'storage']);
});
