<?php

use App\Http\Controllers\DataTransferController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\WorkoutLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/', TodayController::class)->name('home');
    Route::get('/today', TodayController::class)->name('today');
    Route::redirect('/dashboard', '/today')->name('dashboard');

    Route::get('/timer/{exercise}', TimerController::class)->name('timer.show');

    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::get('/exercises/export', [ExerciseController::class, 'export'])->name('exercises.export');
    Route::post('/exercises/import/preview', [ExerciseController::class, 'previewImport'])->name('exercises.import.preview');
    Route::post('/exercises/import', [ExerciseController::class, 'import'])->name('exercises.import');
    Route::post('/exercises', [ExerciseController::class, 'store'])->name('exercises.store');
    Route::patch('/exercises/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
    Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');

    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::patch('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
    Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
    Route::post('/programs/deload/toggle', [ProgramController::class, 'toggleDeload'])->name('programs.deload.toggle');
    Route::post('/programs/{program}/items', [ProgramController::class, 'storeItem'])->name('program-items.store');
    Route::patch('/program-items/{programItem}', [ProgramController::class, 'updateItem'])->name('program-items.update');
    Route::post('/program-items/{programItem}/apply-progression', [ProgramController::class, 'applyProgression'])->name('program-items.apply-progression');
    Route::delete('/program-items/{programItem}', [ProgramController::class, 'destroyItem'])->name('program-items.destroy');

    Route::post('/logs', [WorkoutLogController::class, 'store'])->name('logs.store');
    Route::patch('/logs/{workoutLog}', [WorkoutLogController::class, 'update'])->name('logs.update');
    Route::delete('/logs/{workoutLog}', [WorkoutLogController::class, 'destroy'])->name('logs.destroy');

    Route::get('/stats', StatsController::class)->name('stats.index');
    Route::get('/history', HistoryController::class)->name('history.index');
    Route::get('/insights', InsightsController::class)->name('insights.index');

    Route::get('/data/export/json', [DataTransferController::class, 'exportJson'])->name('data.export.json');
    Route::get('/data/export/csv', [DataTransferController::class, 'exportCsv'])->name('data.export.csv');
    Route::post('/data/import/preview', [DataTransferController::class, 'previewImport'])->name('data.import.preview');
    Route::post('/data/import', [DataTransferController::class, 'import'])->name('data.import');
});

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
