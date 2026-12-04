<?php

use App\Http\Controllers\LabelController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotePasswordController;
use App\Http\Controllers\NoteShareController;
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
    Route::resource('notes', NoteController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy'])
        ->middleware('note.unlocked');

    Route::delete('/notes/{note}/images/{image}', [NoteController::class, 'destroyImage'])
        ->name('notes.images.destroy')
        ->middleware('note.unlocked');

    Route::resource('labels', LabelController::class)
        ->only(['store', 'update', 'destroy']);

    // Chia sẻ ghi chú & thông báo
    Route::get('/notes/{note}/shares', [NoteShareController::class, 'index'])->name('notes.shares.index');
    Route::post('/notes/{note}/shares', [NoteShareController::class, 'store'])->name('notes.shares.store');
    Route::put('/notes/{note}/shares/{share}', [NoteShareController::class, 'update'])->name('notes.shares.update');
    Route::delete('/notes/{note}/shares/{share}', [NoteShareController::class, 'destroy'])->name('notes.shares.destroy');
    Route::post('/notifications/read-all', [NoteShareController::class, 'markNotificationsRead'])->name('notifications.readAll');

    // Khóa mật khẩu ghi chú
    Route::post('/notes/{note}/password', [NotePasswordController::class, 'store'])->name('notes.password.store');
    Route::post('/notes/{note}/lock', [NotePasswordController::class, 'lock'])->name('notes.lock');
    Route::middleware('throttle:note-password')->group(function () {
        Route::post('/notes/{note}/unlock', [NotePasswordController::class, 'unlock'])->name('notes.unlock');
        Route::put('/notes/{note}/password', [NotePasswordController::class, 'update'])->name('notes.password.update');
        Route::delete('/notes/{note}/password', [NotePasswordController::class, 'destroy'])->name('notes.password.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password.update');

    Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');
});