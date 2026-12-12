<?php

use App\Http\Controllers\Account\PasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin,manager'])->group(function () {
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::put('/account/password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('account.password.update');
});
