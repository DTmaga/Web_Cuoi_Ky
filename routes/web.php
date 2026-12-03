<?php

use App\Http\Controllers\NoteController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redirect unauthenticated visitors to login; render notes dashboard at root URL when authenticated.
Route::get('/', [NoteController::class, 'index'])->name('home')->middleware('auth');

// Redirect legacy /home path to the root notes dashboard.
Route::get('/home', function () {
    return redirect()->to(route('home', [], false));
})->middleware('auth');

// Auth routes with email verification enabled.
Auth::routes(['verify' => true]);

// Note routes allow unverified authenticated users (warning banner is shown in layout).
Route::middleware('auth')->group(function () {
    Route::resource('notes', NoteController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password.update');

    Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');
});
