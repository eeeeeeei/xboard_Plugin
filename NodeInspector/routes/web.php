<?php

use Illuminate\Support\Facades\Route;
use Plugin\NodeInspector\Controllers\NodeController;

Route::get('node-inspector', [NodeController::class, 'page'])->name('node-inspector.page');
