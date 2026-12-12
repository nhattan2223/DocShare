<?php

use App\Http\Controllers\{DocumentBrowseController, HomeController};
use Illuminate\Support\Facades\Route;

// Khách xem được danh sách, tìm kiếm và ảnh xem trước (D4); Admin/Manager bị chuyển về trang quản lý (Q4)
Route::middleware('student')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/documents', [DocumentBrowseController::class, 'index'])->name('documents.index');
    Route::get('/documents/{document}', [DocumentBrowseController::class, 'show'])->whereNumber('document')->name('documents.show');
});

Route::get('/ajax/universities/{university}/courses/all', [DocumentBrowseController::class, 'allCourseOptions'])->name('ajax.courses.all');
