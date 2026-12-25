<?php

use Illuminate\Support\Facades\Route;
use Plugin\NodeInspector\Controllers\NodeController;

Route::prefix('api/v1/node-inspector')->middleware(['user', 'throttle:60,1,node-inspector:'])->group(function () {
    Route::get('nodes', [NodeController::class, 'nodes'])->name('node-inspector.nodes');
    Route::post('qr', [NodeController::class, 'qr'])->name('node-inspector.qr');
});
