<?php

use Illuminate\Support\Facades\Route;

Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');

// THỨ TỰ QUAN TRỌNG: documents.php phải đứng trước browse.php để /documents/create, /documents/mine
// không bị /documents/{document} chặn.
require __DIR__ . '/auth.php';
require __DIR__ . '/documents.php';
require __DIR__ . '/browse.php';
require __DIR__ . '/collections.php';
require __DIR__ . '/requests.php';
require __DIR__ . '/account.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/manager.php';
