<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductController;

Route::apiResource('products', ProductController::class);

Route::get('/ping', function () {
    return response()->json(['ok' => true, 'time' => now()]);
});
