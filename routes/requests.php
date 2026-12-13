<?php

use App\Http\Controllers\{DocumentRequestController, OfferPreviewController, RequestOfferController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    Route::get('/requests', [DocumentRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/mine', [DocumentRequestController::class, 'mine'])->name('requests.mine');
    Route::get('/requests/create', [DocumentRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [DocumentRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
    Route::get('/requests/{documentRequest}', [DocumentRequestController::class, 'show'])->whereNumber('documentRequest')->name('requests.show');
    Route::post('/requests/{documentRequest}/cancel', [DocumentRequestController::class, 'cancel'])->whereNumber('documentRequest')->name('requests.cancel');
    Route::post('/requests/{documentRequest}/offers', [RequestOfferController::class, 'store'])->whereNumber('documentRequest')->middleware('throttle:10,1')->name('offers.store');

    Route::post('/offers/{offer}/preview', [OfferPreviewController::class, 'prepare'])->whereNumber('offer')->middleware('throttle:30,1')->name('offers.preview.prepare');
    Route::get('/offers/{offer}/preview', [OfferPreviewController::class, 'show'])->whereNumber('offer')->middleware('throttle:60,1')->name('offers.preview');
    Route::get('/offers/{offer}/download', [RequestOfferController::class, 'download'])->whereNumber('offer')->middleware('throttle:30,1')->name('offers.download');
    Route::post('/offers/{offer}/accept', [RequestOfferController::class, 'accept'])->whereNumber('offer')->middleware('throttle:30,1')->name('offers.accept');
    Route::post('/offers/{offer}/reject', [RequestOfferController::class, 'reject'])->whereNumber('offer')->middleware('throttle:30,1')->name('offers.reject');
    Route::delete('/offers/{offer}', [RequestOfferController::class, 'destroy'])->whereNumber('offer')->name('offers.destroy');
});
