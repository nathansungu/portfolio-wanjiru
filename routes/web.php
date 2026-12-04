<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\Public as PublicSite;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/
Route::get('/', PublicSite\HomeController::class)->name('home');

/*
|--------------------------------------------------------------------------
| Authenticated (clients and owner)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Client portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', Portal\DashboardController::class)->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Owner dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
