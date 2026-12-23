<?php

use App\Http\Controllers\Admin\AboutController;
use App\Http\Controllers\Admin\LegacyImportController;
use App\Http\Controllers\Admin\LoginLogController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/users')->name('index');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/login-logs', [LoginLogController::class, 'index'])->name('login-logs.index');
    Route::delete('/login-logs', [LoginLogController::class, 'clear'])->name('login-logs.clear');

    Route::get('/legacy-import', [LegacyImportController::class, 'index'])->name('legacy-import.index');
    Route::post('/legacy-import/upload', [LegacyImportController::class, 'upload'])->name('legacy-import.upload');
    Route::post('/legacy-import/preview', [LegacyImportController::class, 'preview'])->name('legacy-import.preview');
    Route::post('/legacy-import/execute', [LegacyImportController::class, 'execute'])->name('legacy-import.execute');

    Route::get('/about', [AboutController::class, 'index'])->name('about.index');
});
