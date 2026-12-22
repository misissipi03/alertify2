<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\LocationNotificationController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Route names are prefixed with "api." so they never clash with the web routes,
// which would break `php artisan route:cache`.
Route::name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login')->name('login');
    Route::post('/signup', [AccountController::class, 'signup'])->middleware('throttle:10,1,signup')->name('signup');

    Route::post('/check-nearby-reports', [LocationNotificationController::class, 'checkNearbyReports'])->name('reports.check-nearby');

    Route::get('/reports/data', [ReportController::class, 'getReports'])->name('reports.data');
    Route::get('/reports/map', [ReportController::class, 'getMapData'])->name('reports.map');
    Route::post('/reports/nearby', [ReportController::class, 'getNearbyReports'])->name('reports.nearby');
    Route::get('/reports/statistics', [ReportController::class, 'getStatistics'])->name('reports.statistics');
    Route::get('/reports/search', [ReportController::class, 'search'])->name('reports.search');

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('reports', ReportController::class);

        Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/chat', [ChatController::class, 'getMessages'])->name('chat.index');
        Route::get('/chat/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
        Route::post('/chat/send', [ChatController::class, 'sendMessage'])->middleware('throttle:30,1,chat')->name('chat.send');
    });
});
