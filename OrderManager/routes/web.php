<?php

use Illuminate\Support\Facades\Route;

Route::get('/order-manager', static function () {
    return response()->file(dirname(__DIR__) . '/page.php', [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'X-Frame-Options' => 'DENY',
    ]);
});
