<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('home');

Route::prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    Route::get('/users', [DashboardController::class, 'users'])->name('users');
    Route::post('/users', [DashboardController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{id}', [DashboardController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{id}', [DashboardController::class, 'destroyUser'])->name('users.destroy');

    Route::get('/photos', [DashboardController::class, 'photos'])->name('photos');
    Route::delete('/photos/{id}', [DashboardController::class, 'destroyPhoto'])->name('photos.destroy');

    Route::get('/events', [DashboardController::class, 'events'])->name('events');
    Route::post('/events', [DashboardController::class, 'storeEvent'])->name('events.store');
    Route::put('/events/{id}', [DashboardController::class, 'updateEvent'])->name('events.update');
    Route::delete('/events/{id}', [DashboardController::class, 'destroyEvent'])->name('events.destroy');

    Route::get('/export/users', [DashboardController::class, 'exportUsers'])->name('export.users');
    Route::get('/export/photos', [DashboardController::class, 'exportPhotos'])->name('export.photos');
});
