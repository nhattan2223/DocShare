<?php

use App\Http\Controllers\{CollectionController, NotificationController, PublicCollectionController};
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
        Route::get('/collections/create', [CollectionController::class, 'create'])->name('collections.create');
        Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
        Route::get('/collections/{collection}', [CollectionController::class, 'show'])->whereNumber('collection')->name('collections.show');
        Route::get('/collections/{collection}/edit', [CollectionController::class, 'edit'])->whereNumber('collection')->name('collections.edit');
        Route::put('/collections/{collection}', [CollectionController::class, 'update'])->whereNumber('collection')->name('collections.update');
        Route::delete('/collections/{collection}', [CollectionController::class, 'destroy'])->whereNumber('collection')->name('collections.destroy');
        Route::post('/collections/{collection}/regenerate-token', [CollectionController::class, 'regenerateToken'])->whereNumber('collection')->name('collections.regenerate');
        Route::post('/collections/{collection}/documents/{document}', [CollectionController::class, 'addDocument'])->whereNumber(['collection', 'document'])->name('collections.documents.add');
        Route::delete('/collections/{collection}/documents/{document}', [CollectionController::class, 'removeDocument'])->whereNumber(['collection', 'document'])->name('collections.documents.remove');
    });

    // Thông báo (chỉ role user)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

Route::middleware('student')->group(function () {
    Route::get('/c/{token}', [PublicCollectionController::class, 'show'])->name('collections.public');
    Route::get('/users/{user}/collections', [PublicCollectionController::class, 'userCollections'])->whereNumber('user')->name('users.collections');
});
