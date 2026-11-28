<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\RemixController;
use App\Http\Controllers\SoundController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

// ---- Anyone can watch -------------------------------------------------
Route::get('/', [FeedController::class, 'forYou'])->name('home');
Route::get('/feed', [FeedController::class, 'more'])->name('feed.more');
Route::get('/v/{video}', [FeedController::class, 'show'])->name('videos.show');
Route::get('/v/{video}/status', [VideoController::class, 'status'])->name('videos.status');
Route::get('/v/{video}/comments', [CommentController::class, 'index'])->name('comments.index');
Route::post('/v/{video}/view', [InteractionController::class, 'view'])->name('videos.view')->middleware('throttle:120,1');
Route::post('/v/{video}/share', [InteractionController::class, 'share'])->name('videos.share')->middleware('throttle:60,1');
Route::get('/discover', [DiscoverController::class, 'index'])->name('discover');
Route::get('/tag/{tag}', [DiscoverController::class, 'tag'])->name('tag');
Route::get('/@{username}', [ProfileController::class, 'show'])->name('profile.show');
Route::get('/@{username}/followers', [ProfileController::class, 'followers'])->name('profile.followers');
Route::get('/@{username}/following', [ProfileController::class, 'following'])->name('profile.following');

// ---- Sounds & live (watching) --------------------------------------------
Route::get('/sound/{sound}', [SoundController::class, 'show'])->name('sounds.show');
Route::get('/sounds/search', [SoundController::class, 'search'])->name('sounds.search');
Route::get('/live', [LiveController::class, 'index'])->name('live.index');
Route::get('/live/{live}', [LiveController::class, 'show'])->whereNumber('live')->name('live.show');
Route::get('/live/{live}/poll', [LiveController::class, 'poll'])->whereNumber('live')->name('live.poll')->middleware('throttle:200,1');
Route::post('/live/{live}/signal', [LiveController::class, 'signal'])->whereNumber('live')->name('live.signal')->middleware('throttle:600,1');
Route::get('/live/{live}/token', [LiveController::class, 'token'])->whereNumber('live')->name('live.token')->middleware('throttle:30,1');
Route::post('/live/{live}/like', [LiveController::class, 'like'])->whereNumber('live')->name('live.like')->middleware('throttle:120,1');

// ---- Install as app (PWA) --------------------------------------------
Route::view('/app', 'app')->name('app');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/pwa/icon-{size}.png', [PwaController::class, 'icon'])->where('size', '192|512|maskable')->name('pwa.icon');

// ---- Guests: create account / login ------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// ---- Logged-in users ----------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/following', [FeedController::class, 'following'])->name('following');
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/me', [ProfileController::class, 'me'])->name('me');
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/upload', [VideoController::class, 'create'])->name('videos.create');
    Route::post('/upload', [VideoController::class, 'store'])->name('videos.store');
    Route::delete('/v/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');

    Route::post('/v/{video}/like', [InteractionController::class, 'like'])->name('videos.like');
    Route::post('/v/{video}/bookmark', [InteractionController::class, 'bookmark'])->name('videos.bookmark');
    Route::post('/v/{video}/comments', [CommentController::class, 'store'])->name('comments.store')->middleware('throttle:30,1');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/u/{user}/follow', [InteractionController::class, 'follow'])->name('users.follow');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/c/{conversation}/poll', [MessageController::class, 'poll'])->name('messages.poll');
    Route::get('/messages/{username}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{username}', [MessageController::class, 'send'])->name('messages.send')->middleware('throttle:40,1');

    Route::get('/create/{type}/{video}', [RemixController::class, 'create'])->where('type', 'duet|stitch')->name('remix.create');

    Route::get('/live/go', [LiveController::class, 'create'])->name('live.create');
    Route::post('/live', [LiveController::class, 'store'])->name('live.store');
    Route::get('/live/{live}/resume', [LiveController::class, 'resume'])->whereNumber('live')->name('live.resume');
    Route::post('/live/{live}/comment', [LiveController::class, 'comment'])->whereNumber('live')->name('live.comment')->middleware('throttle:30,1');
    Route::post('/live/{live}/end', [LiveController::class, 'end'])->whereNumber('live')->name('live.end');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ---- Admin panel ----------------------------------------------------------
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/ban', [Admin\UserController::class, 'ban'])->name('users.ban');
    Route::post('/users/{user}/admin', [Admin\UserController::class, 'admin'])->name('users.admin');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/videos', [Admin\VideoController::class, 'index'])->name('videos.index');
    Route::get('/videos/{video}', [Admin\VideoController::class, 'show'])->name('videos.show');
    Route::post('/videos/{video}/hide', [Admin\VideoController::class, 'hide'])->name('videos.hide');

    Route::get('/comments', [Admin\CommentController::class, 'index'])->name('comments.index');

    Route::get('/sounds', [Admin\SoundController::class, 'index'])->name('sounds.index');
    Route::post('/sounds', [Admin\SoundController::class, 'store'])->name('sounds.store');
    Route::post('/sounds/{sound}/toggle', [Admin\SoundController::class, 'toggle'])->name('sounds.toggle');
    Route::delete('/sounds/{sound}', [Admin\SoundController::class, 'destroy'])->name('sounds.destroy');

    Route::get('/live', [Admin\LiveController::class, 'index'])->name('live.index');
    Route::post('/live/{live}/end', [Admin\LiveController::class, 'end'])->name('live.end');

    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::post('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
});
