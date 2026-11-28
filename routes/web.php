<?php

use App\Http\Controllers\KtpExtractionController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::resource('products', ProductController::class);
Route::resource('posts', PostController::class);

Route::post('/ktp/extract', [KtpExtractionController::class, 'extract'])
    ->middleware('throttle:20,1');