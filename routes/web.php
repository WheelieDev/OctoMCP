<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::inertia('privacy', 'privacy')->name('privacy');

Route::get('robots.txt', fn () => response(implode("\n", [
    'User-agent: *',
    'Disallow: /settings',
    'Disallow: /setup',
    'Disallow: /oauth',
    'Disallow: /mcp',
    '',
    'Sitemap: '.route('sitemap'),
    '',
]))->header('Content-Type', 'text/plain'))->name('robots');

Route::get('sitemap.xml', fn () => response()
    ->view('sitemap', ['urls' => [route('home'), route('privacy')]])
    ->header('Content-Type', 'application/xml'))->name('sitemap');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('settings', [SettingsController::class, 'show'])->name('settings');

    Route::redirect('setup', '/setup/connect');
    Route::get('setup/connect', [SetupController::class, 'connect'])->name('setup.connect');
    Route::post('setup/connect', [SetupController::class, 'storeConnection'])->middleware('throttle:10,1')->name('setup.connect.store');
    Route::get('setup/meters', [SetupController::class, 'meters'])->name('setup.meters');
    Route::post('setup/meters', [SetupController::class, 'storeMeters'])->middleware('throttle:10,1')->name('setup.meters.store');

    Route::delete('account', [AccountController::class, 'destroy'])->middleware('throttle:5,1')->name('account.destroy');

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});
