<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

// Feed (anyone can watch)
Route::get('/', [VideoController::class, 'index'])->name('home');
Route::get('/feed', [VideoController::class, 'feed'])->name('feed');
Route::get('/v/{video}', [VideoController::class, 'show'])->name('videos.show');
Route::get('/@{username}', [ProfileController::class, 'show'])->name('profile.show');

// Guests: create account / login
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Logged-in users: upload, delete own video, logout
Route::middleware('auth')->group(function () {
    Route::get('/me', [ProfileController::class, 'me'])->name('me');
    Route::get('/upload', [VideoController::class, 'create'])->name('videos.create');
    Route::post('/upload', [VideoController::class, 'store'])->name('videos.store');
    Route::delete('/v/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
