<?php

use App\Http\Controllers\HttpRequestController;
use Illuminate\Support\Facades\Route;

// 首页
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Web界面：查看请求记录
Route::prefix('request_logs')->name('request_logs.')->group(function () {
    Route::get('/', [HttpRequestController::class, 'index'])->name('index');
    Route::get('/{id}', [HttpRequestController::class, 'show'])->name('show');
    Route::delete('/{id}', [HttpRequestController::class, 'destroy'])->name('destroy');
});

// Debug页面
Route::get('/debug/server', function () {
    dump($_SERVER);
});

// Catch-all路由：接受任何path的HTTP请求并记录（排除home和request_logs）
Route::any('{path}', [HttpRequestController::class, 'catch'])
    ->where('path', '^(?!request_logs).*$')
    ->name('catch')
    ->middleware('web');