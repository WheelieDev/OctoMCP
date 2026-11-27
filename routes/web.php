<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/settings')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('settings', [SettingsController::class, 'show'])->name('settings');
    Route::patch('settings/meters/{meter}/night-window', [SettingsController::class, 'updateNightWindow'])->name('settings.meters.night-window');

    Route::redirect('setup', '/setup/connect');
    Route::get('setup/connect', [SetupController::class, 'connect'])->name('setup.connect');
    Route::post('setup/connect', [SetupController::class, 'storeConnection'])->middleware('throttle:10,1')->name('setup.connect.store');
    Route::get('setup/meters', [SetupController::class, 'meters'])->name('setup.meters');
    Route::post('setup/meters', [SetupController::class, 'storeMeters'])->middleware('throttle:10,1')->name('setup.meters.store');

    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});
