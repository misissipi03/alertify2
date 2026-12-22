<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DatabaseExportController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [ReportController::class, 'home']);
Route::get('/home', [ReportController::class, 'home'])->name('home');

Route::get('/report', [ReportController::class, 'showForm'])->name('report.form');
Route::post('/report', [ReportController::class, 'submit'])->middleware('throttle:10,1,report')->name('report.submit');
Route::get('/reports', [ReportController::class, 'getReports'])->name('reports.get');
Route::get('/report-view', [ReportController::class, 'view'])->name('report.view');

// Accounts
Route::view('/login', 'login')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login')->name('login.post');
Route::view('/signup', 'signup')->name('signup');
Route::post('/signup', [AccountController::class, 'signup'])->middleware('throttle:10,1,signup')->name('account.signup');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1,password')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1,password')->name('password.store');
});

// Signed-in users
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [ChatController::class, 'sendMessage'])->middleware('throttle:30,1,chat')->name('chat.send');
    Route::get('/chat/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
});

// Administrators
Route::middleware(['auth', 'admin'])->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [AdminController::class, 'showAnalytics'])->name('analytics');

        Route::patch('/report/{id}/done', [AdminController::class, 'markAsDone'])->name('mark-as-done');
        Route::patch('/report/{id}/revert', [AdminController::class, 'revertToPending'])->name('revert-to-pending');
        Route::delete('/report/{id}', [AdminController::class, 'deleteReport'])->name('delete-report');

        Route::get('/chat', [AdminController::class, 'adminChat'])->name('chat');
        Route::post('/chat/send', [AdminController::class, 'sendAdminMessage'])->name('chat.send');
        Route::get('/chat/check-new', [AdminController::class, 'checkNewMessages'])->name('chat.check-new');
        Route::get('/chat/user-messages/{userId}', [AdminController::class, 'getUserMessages'])->name('chat.user-messages');
    });

    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/', [DatabaseExportController::class, 'index'])->name('index');
        Route::get('/all', [DatabaseExportController::class, 'exportAll'])->name('all');
        Route::get('/csv', [DatabaseExportController::class, 'exportCsv'])->name('csv');
        Route::get('/table/{table}', [DatabaseExportController::class, 'exportTable'])->name('table');
        Route::get('/table/{table}/csv', [DatabaseExportController::class, 'exportCsv'])->name('table.csv');
    });
});
