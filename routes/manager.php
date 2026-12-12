<?php

use App\Http\Controllers\Manager\{CourseController, DocumentController, StatisticsController};
use Illuminate\Support\Facades\Route;

Route::prefix('manager')->name('manager.')->middleware(['auth', 'verified', 'role:manager'])->group(function () {
    Route::get('/', fn () => redirect()->route('manager.documents.pending'))->name('dashboard');

    Route::get('documents', [DocumentController::class, 'pending'])->name('documents.pending');
    Route::get('documents/history', [DocumentController::class, 'history'])->name('documents.history');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->middleware('throttle:30,1')->name('documents.download');
    Route::post('documents/{document}/approve', [DocumentController::class, 'approve'])->middleware('throttle:30,1')->name('documents.approve');
    Route::post('documents/{document}/reject', [DocumentController::class, 'reject'])->middleware('throttle:30,1')->name('documents.reject');

    Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('courses', [CourseController::class, 'store'])->name('courses.store');
    Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->whereNumber('course')->name('courses.edit');
    Route::put('courses/{course}', [CourseController::class, 'update'])->whereNumber('course')->name('courses.update');
    Route::patch('courses/{course}/status', [CourseController::class, 'toggleStatus'])->whereNumber('course')->name('courses.status');
    Route::delete('courses/{course}', [CourseController::class, 'destroy'])->whereNumber('course')->name('courses.destroy');

    Route::get('statistics', [StatisticsController::class, 'index'])->name('statistics');
    Route::post('statistics/refresh', [StatisticsController::class, 'refresh'])->middleware('throttle:10,1')->name('statistics.refresh');
});
