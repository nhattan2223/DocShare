<?php

use App\Http\Controllers\Auth\{GoogleController, LoginController, PasswordResetController, RegisterController, VerifyEmailController};
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\{Artisan, Route};

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,10')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Xác minh email KHÔNG cần đăng nhập
Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])->middleware('signed')->name('verification.verify');
Route::get('/email/notice', [VerifyEmailController::class, 'notice'])->name('verification.notice');
Route::post('/email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:3,10')->name('verification.resend');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/credits', [ProfileController::class, 'credits'])->name('profile.credits');
});

// Scheduler gọi qua GitHub Actions (Render free không có Cron Job)
Route::get('/_cron/{token}', function (string $token) {
    abort_unless(hash_equals((string) config('app.cron_token'), $token), 404);
    Artisan::call('schedule:run');
    return response('ok');
})->middleware('throttle:30,1');
