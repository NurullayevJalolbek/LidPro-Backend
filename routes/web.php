<?php

use App\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

$login = rtrim(config('lidpro.frontend_url'), '/').'/login';
Route::get('/', fn () => redirect()->away($login))->name('home');
Route::get('/login', fn () => redirect()->away($login))->name('login');
Route::get('/admin', fn () => redirect()->away($login));

Route::get('{document}/{slug?}', [PrivacyController::class, 'show'])
    ->whereIn('document', ['privacy-policy', 'data-deletion'])->where('slug', '[a-z0-9-]+')->name('privacy.show');
