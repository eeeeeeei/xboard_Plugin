<?php

use Illuminate\Support\Facades\Route;

Route::middleware('admin')->prefix('api/v1/order-manager/commissions')->group(function () {
    Route::get('/', 'OrderController@commissions');
    Route::post('/batch-delete', 'OrderController@batchDestroyCommissions');
    Route::delete('/{id}', 'OrderController@destroyCommission')->whereNumber('id');
});

Route::middleware('admin')->prefix('api/v1/order-manager/orders')->group(function () {
    Route::get('/', 'OrderController@index');
    Route::post('/batch-delete', 'OrderController@batchDestroy');
    Route::put('/{id}', 'OrderController@update')->whereNumber('id');
    Route::delete('/{id}', 'OrderController@destroy')->whereNumber('id');
});
