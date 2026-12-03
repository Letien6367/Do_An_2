<?php

use App\Http\Controllers\HoSoController;
use App\Http\Controllers\KhuVucController;
use App\Http\Controllers\MatKhauController;
use App\Http\Controllers\TaiKhoanController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('NguoiDung/TrangChu', [
        'appName' => config('app.name'),
    ]);
})->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('/dang-ky', 'TaiKhoan/DangKy')->name('register');
    Route::post('/dang-ky', [TaiKhoanController::class, 'dangKy'])->middleware('throttle:10,1');
    Route::inertia('/dang-nhap', 'TaiKhoan/DangNhap')->name('login');
    Route::post('/dang-nhap', [TaiKhoanController::class, 'dangNhap'])->middleware('throttle:10,1');
    Route::inertia('/quen-mat-khau', 'TaiKhoan/QuenMatKhau')->name('password.request');
    Route::post('/quen-mat-khau', [MatKhauController::class, 'guiLienKet'])->middleware('throttle:password-email');
    Route::inertia('/dat-lai-mat-khau', 'TaiKhoan/DatLaiMatKhau')->name('password.reset');
    Route::post('/dat-lai-mat-khau', [MatKhauController::class, 'datLai'])->middleware('throttle:password-reset');
});
Route::post('/dang-xuat', [TaiKhoanController::class, 'dangXuat'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/ho-so', [HoSoController::class, 'show'])->middleware('can:xem_ho_so')->name('profile.show');
    Route::patch('/ho-so', [HoSoController::class, 'update'])->middleware(['can:xem_ho_so', 'throttle:10,1']);
    Route::get('/le-tan', [KhuVucController::class, 'leTan'])->middleware('can:truy_cap_le_tan')->name('reception.home');
    Route::get('/quan-tri', [KhuVucController::class, 'quanTri'])->middleware('can:truy_cap_quan_tri')->name('admin.home');
});
