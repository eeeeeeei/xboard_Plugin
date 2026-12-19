<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin/plugins/mail-notification')->name('mail-notification.')->group(function () {
    Route::get('/', 'AdminController@edit')->name('edit');
    Route::middleware('admin')->group(function () {
        Route::get('/config', 'AdminController@show')->name('show');
        Route::put('/config', 'AdminController@update')->name('update');
    });
});
