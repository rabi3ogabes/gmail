<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GmailAccountController;
use App\Http\Controllers\GoogleOAuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Google OAuth connect flow
    Route::get('/oauth/google/redirect', [GoogleOAuthController::class, 'redirect'])
        ->name('oauth.google.redirect');
    Route::get('/oauth/google/callback', [GoogleOAuthController::class, 'callback'])
        ->name('oauth.google.callback');

    // Connected accounts
    Route::delete('/accounts/{account}', [GmailAccountController::class, 'destroy'])
        ->name('accounts.disconnect');
});

require __DIR__.'/auth.php';
