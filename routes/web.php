<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\PlayerController;
use Illuminate\Support\Facades\Route;

// Public pages, linked from the Google Play listing.
Route::view('/privacy-policy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/delete-account', [AccountController::class, 'deleteForm'])->name('delete-account');
Route::post('/delete-account', [AccountController::class, 'delete'])->middleware(['signed.in', 'throttle:5,1']);

Route::middleware('signed.out')->group(function () {
    Route::get('/signin', [AuthController::class, 'signInForm'])->name('signin');
    Route::post('/signin', [AuthController::class, 'signIn'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/google', [AuthController::class, 'google'])->name('google')->middleware('throttle:10,1');
});

Route::middleware('signed.in')->group(function () {
    Route::get('/', [BrowseController::class, 'home'])->name('home');
    Route::get('/search', [BrowseController::class, 'search'])->name('search');
    Route::get('/title/{slug}', [BrowseController::class, 'title'])->name('title');
    Route::get('/title/{slug}/play', [BrowseController::class, 'playNext'])->name('title.play');

    Route::get('/watch/{video}', [PlayerController::class, 'show'])->whereNumber('video')->name('watch');
    Route::post('/watch/start', [PlayerController::class, 'start'])->name('watch.start');
    Route::post('/watch/heartbeat', [PlayerController::class, 'heartbeat'])->name('watch.heartbeat');
    Route::post('/watch/stop', [PlayerController::class, 'stop'])->name('watch.stop');

    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('profile');
    Route::post('/account/profile', [AccountController::class, 'updateProfile']);
    Route::post('/account/password', [AccountController::class, 'changePassword'])->name('password');
    Route::get('/account/devices', [AccountController::class, 'devices'])->name('devices');
    Route::post('/account/devices/{id}/signout', [AccountController::class, 'signOutDevice'])->name('devices.signout');
    Route::get('/account/link-tv', [AccountController::class, 'linkTv'])->name('link-tv');
    Route::post('/account/link-tv', [AccountController::class, 'approveTv']);
    Route::get('/activate', fn () => redirect()->route('link-tv', request()->only('code')));
    Route::get('/account/payments', [BillingController::class, 'payments'])->name('payments');

    Route::get('/subscribe', [BillingController::class, 'plans'])->name('subscribe');
    Route::post('/subscribe', [BillingController::class, 'checkout']);
    Route::get('/subscribe/payments/{id}', [BillingController::class, 'payment'])->name('payment');
    Route::get('/subscribe/payments/{id}/status', [BillingController::class, 'status'])->name('payment.status');
    Route::post('/subscribe/payments/{id}/simulate', [BillingController::class, 'simulate'])->name('payment.simulate');

    Route::post('/signout', [AuthController::class, 'signOut'])->name('signout');
    Route::post('/signout-everywhere', [AuthController::class, 'signOutEverywhere'])->name('signout.everywhere');
});
