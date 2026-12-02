<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\NoteController;

Route::get('/', function () {
    return view('welcome');
});

// Kích hoạt Auth Routes và bật tính năng gửi email Verify
Auth::routes(['verify' => true]);

// Khi đăng nhập xong, chuyển hướng thẳng vào danh sách Ghi chú
Route::get('/home', [NoteController::class, 'index'])->name('home')->middleware(['auth', 'verified']);

// Nhóm các URL dành cho Ghi chú (bắt buộc phải đăng nhập và xác thực email mới được dùng)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('notes', NoteController::class);
});