<?php

use App\Http\Controllers\{DocumentController, RatingController, UnlockController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:10,1')->name('documents.store');
    Route::get('/documents/mine', [DocumentController::class, 'mine'])->name('documents.mine');
    Route::get('/documents/unlocked', [UnlockController::class, 'index'])->name('documents.unlocked');

    Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::post('/documents/{document}/regenerate-preview', [DocumentController::class, 'regeneratePreview'])
        ->middleware('throttle:3,10')->name('documents.regenerate');

    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->middleware('throttle:30,1')->name('documents.download');
    Route::post('/documents/{document}/unlock', [UnlockController::class, 'store'])->middleware('throttle:20,1')->name('documents.unlock');
    Route::post('/documents/{document}/rating', [RatingController::class, 'store'])->middleware('throttle:30,1')->name('documents.rating.store');
    Route::delete('/documents/{document}/rating', [RatingController::class, 'destroy'])->middleware('throttle:30,1')->name('documents.rating.destroy');

    Route::get('/ajax/universities/{university}/courses', [DocumentController::class, 'courseOptions'])->name('ajax.courses');
});
