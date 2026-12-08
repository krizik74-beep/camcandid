<?php

use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\GuestAuthController;
use App\Http\Controllers\Api\PhotoController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'database' => 'connected']));

// Guest user account entry & session check
Route::post('/users/enter', [GuestAuthController::class, 'enter']);
Route::get('/users/me', [GuestAuthController::class, 'me']);

// Events
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);
Route::post('/events', [EventController::class, 'store']);
Route::put('/events/{id}', [EventController::class, 'update']);

// Photos
Route::get('/photos', [PhotoController::class, 'index']);
Route::post('/photos', [PhotoController::class, 'store']);
Route::post('/upload-photo', [PhotoController::class, 'upload']);
Route::get('/photos/{id}/file', [PhotoController::class, 'showFile']);
Route::post('/photos/{id}/like', [PhotoController::class, 'toggleLike']);
Route::delete('/photos/{id}', [PhotoController::class, 'destroy']);
