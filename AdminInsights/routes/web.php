<?php

use Illuminate\Support\Facades\Route;
use Plugin\AdminInsights\Controllers\InsightsController;

Route::get('admin/plugins/admin-insights', [InsightsController::class, 'dashboard']);
