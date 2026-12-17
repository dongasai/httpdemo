<?php

use App\Http\Controllers\HttpRequestController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

// 首页
Route::get('/', function () {
    return view('welcome');
})->name('home');

// 安装/初始化检测
Route::prefix('setup')->name('setup.')->group(function () {
    Route::get('/', [SetupController::class, 'index'])->name('index');
    Route::post('/initialize', [SetupController::class, 'initialize'])->name('initialize');
});

// Web界面：查看请求记录（密码通过环境变量 LOG_VIEW_PASSWORD 设置）
Route::prefix('request_logs')->name('request_logs.')->group(function () {
    Route::get('/login', [HttpRequestController::class, 'loginForm'])->name('login');
    Route::post('/login', [HttpRequestController::class, 'login'])->name('login.submit');
    Route::post('/logout', [HttpRequestController::class, 'logout'])->name('logout');

    Route::middleware('log.password')->group(function () {
        Route::get('/', [HttpRequestController::class, 'index'])->name('index');
        Route::get('/{id}', [HttpRequestController::class, 'show'])->name('show')->whereNumber('id');
        Route::delete('/{id}', [HttpRequestController::class, 'destroy'])->name('destroy')->whereNumber('id');
    });
});

// Debug页面
Route::get('/debug/server', function () {
    dump($_SERVER);
});

// Catch-all路由：接受任何path的HTTP请求并记录（排除系统页面）
Route::any('{path}', [HttpRequestController::class, 'catch'])
    ->where('path', '^(?!request_logs|setup|up).*$')
    ->name('catch')
    ->middleware('web');
