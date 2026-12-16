<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.login')->name('home');
Route::view('/login', 'auth.login')->name('login');

Route::post('/login', [SessionController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
    ->name('login.store');

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
    

Route::get('{document}/{slug?}', [PrivacyController::class, 'show'])
    ->whereIn('document', ['privacy-policy', 'data-deletion'])->where('slug', '[a-z0-9-]+')->name('privacy.show');
