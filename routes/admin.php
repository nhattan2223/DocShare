<?php

use App\Http\Controllers\Admin\{CourseController, DashboardController, DocumentController, StatisticsController, SubjectController, UniversityController, UserController};
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('universities', UniversityController::class)->except('show');
    Route::patch('universities/{university}/status', [UniversityController::class, 'toggleStatus'])->name('universities.status');

    Route::resource('subjects', SubjectController::class)->except('show');

    Route::get('documents/pending', [DocumentController::class, 'pending'])->name('documents.pending');
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->middleware('throttle:30,1')->name('documents.download');
    Route::get('documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::post('documents/{document}/approve', [DocumentController::class, 'approve'])->middleware('throttle:30,1')->name('documents.approve');
    Route::post('documents/{document}/reject', [DocumentController::class, 'reject'])->middleware('throttle:30,1')->name('documents.reject');
    Route::post('documents/{document}/remove', [DocumentController::class, 'remove'])->name('documents.remove');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::delete('ratings/{rating}', [DocumentController::class, 'destroyRating'])->name('ratings.destroy');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create-manager', [UserController::class, 'createManager'])->name('users.create-manager');
    Route::post('users', [UserController::class, 'storeManager'])->name('users.store');
    Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');

    Route::get('statistics', [StatisticsController::class, 'index'])->name('statistics');
    Route::post('statistics/refresh', [StatisticsController::class, 'refresh'])->middleware('throttle:10,1')->name('statistics.refresh');

    Route::resource('courses', CourseController::class)->except('show');
    Route::patch('courses/{course}/status', [CourseController::class, 'toggleStatus'])->name('courses.status');
});
