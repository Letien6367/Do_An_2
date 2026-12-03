<?php

use App\Http\Controllers\BaoGiaController;
use App\Http\Controllers\ChinhSachController;
use App\Http\Controllers\DatPhongOnlineController;
use App\Http\Controllers\DatPhongTaiQuayController;
use App\Http\Controllers\GiaPhongController;
use App\Http\Controllers\HangThanhVienController;
use App\Http\Controllers\HoSoController;
use App\Http\Controllers\KhachTaiQuayController;
use App\Http\Controllers\KhuVucController;
use App\Http\Controllers\KhuyenMaiController;
use App\Http\Controllers\LichSuDatPhongController;
use App\Http\Controllers\LoaiPhongController;
use App\Http\Controllers\MatKhauController;
use App\Http\Controllers\NhanPhieuTaiQuayController;
use App\Http\Controllers\NhanVienController;
use App\Http\Controllers\NhatKyController;
use App\Http\Controllers\PhongCongKhaiController;
use App\Http\Controllers\PhongController;
use App\Http\Controllers\TaiKhoanController;
use App\Models\LoaiPhong;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('NguoiDung/TrangChu', [
        'appName' => config('app.name'),
        'loaiPhong' => LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->orderBy('id')->limit(6)
            ->get(['id', 'ten', 'danh_sach_anh', 'tien_nghi', 'so_khach_toi_da', 'gia_co_ban']),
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
Route::middleware(['auth', 'can:quan_ly_nhan_vien'])->prefix('quan-tri/nhan-vien')->group(function () {
    Route::get('/', [NhanVienController::class, 'index'])->name('admin.staff');
    Route::get('/them', [NhanVienController::class, 'create']);
    Route::post('/', [NhanVienController::class, 'store']);
    Route::get('/{nhanVien}/sua', [NhanVienController::class, 'edit'])->whereNumber('nhanVien');
    Route::put('/{nhanVien}', [NhanVienController::class, 'update'])->whereNumber('nhanVien');
});
Route::middleware(['auth', 'can:quan_ly_loai_phong'])->prefix('quan-tri/loai-phong')->group(function () {
    Route::get('/', [LoaiPhongController::class, 'index'])->name('admin.room-types');
    Route::get('/them', [LoaiPhongController::class, 'create']);
    Route::post('/', [LoaiPhongController::class, 'store']);
    Route::get('/{loaiPhong}/sua', [LoaiPhongController::class, 'edit'])->whereNumber('loaiPhong');
    Route::put('/{loaiPhong}', [LoaiPhongController::class, 'update'])->whereNumber('loaiPhong');
});
Route::middleware(['auth', 'can:sua_gia'])->group(function () {
    Route::get('/quan-tri/gia-phong', [GiaPhongController::class, 'index'])->name('admin.prices');
    Route::post('/quan-tri/gia-phong', [GiaPhongController::class, 'store']);
});
Route::middleware(['auth', 'can:quan_ly_chinh_sach'])->group(function () {
    Route::get('/quan-tri/chinh-sach', [ChinhSachController::class, 'index'])->name('admin.policies');
    Route::post('/quan-tri/chinh-sach', [ChinhSachController::class, 'store']);
});
Route::post('/dang-xuat', [TaiKhoanController::class, 'dangXuat'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/dat-phong-cua-toi', [LichSuDatPhongController::class, 'index'])->name('bookings.history');
    Route::get('/ho-so/nhan-phieu-tai-quay', [NhanPhieuTaiQuayController::class, 'create']);
    Route::post('/ho-so/nhan-phieu-tai-quay', [NhanPhieuTaiQuayController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/ho-so', [HoSoController::class, 'show'])->middleware('can:xem_ho_so')->name('profile.show');
    Route::patch('/ho-so', [HoSoController::class, 'update'])->middleware(['can:xem_ho_so', 'throttle:10,1']);
    Route::get('/le-tan', [KhuVucController::class, 'leTan'])->middleware('can:truy_cap_le_tan')->name('reception.home');
    Route::get('/quan-tri', [KhuVucController::class, 'quanTri'])->middleware('can:truy_cap_quan_tri')->name('admin.home');
    Route::get('/quan-tri/nhat-ky', [NhatKyController::class, 'index'])->middleware('can:xem_nhat_ky')->name('admin.audit');
});

Route::middleware(['auth', 'can:cap_nhat_don_phong'])->group(function () {
    Route::get('/le-tan/khach-hang', [KhachTaiQuayController::class, 'index'])->name('reception.customers');
    Route::get('/le-tan/khach-hang/them', [KhachTaiQuayController::class, 'create']);
    Route::post('/le-tan/khach-hang', [KhachTaiQuayController::class, 'store']);
    Route::get('/le-tan/khach-hang/{khachHang}', [KhachTaiQuayController::class, 'show'])->whereNumber('khachHang')->name('reception.customers.show');
    Route::get('/le-tan/dat-phong', [DatPhongTaiQuayController::class, 'create'])->name('reception.bookings.create');
    Route::post('/le-tan/dat-phong/xem-truoc', [DatPhongTaiQuayController::class, 'preview'])->middleware('throttle:20,1');
    Route::get('/le-tan/dat-phong/xac-nhan', [DatPhongTaiQuayController::class, 'previewPage'])->name('reception.bookings.preview');
    Route::post('/le-tan/dat-phong/xac-nhan', [DatPhongTaiQuayController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'can:quan_ly_khuyen_mai'])->prefix('quan-tri/khuyen-mai')->group(function () {
    Route::get('/', [KhuyenMaiController::class, 'index'])->name('admin.promotions');
    Route::get('/them', [KhuyenMaiController::class, 'create']);
    Route::post('/', [KhuyenMaiController::class, 'store']);
    Route::get('/{khuyenMai}/sua', [KhuyenMaiController::class, 'edit'])->whereNumber('khuyenMai');
    Route::put('/{khuyenMai}', [KhuyenMaiController::class, 'update'])->whereNumber('khuyenMai');
});
Route::middleware(['auth', 'can:quan_ly_hang_thanh_vien'])->group(function () {
    Route::get('/quan-tri/hang-thanh-vien', [HangThanhVienController::class, 'index'])->name('admin.tiers');
    Route::put('/quan-tri/hang-thanh-vien', [HangThanhVienController::class, 'update']);
});

Route::get('/phong', [PhongCongKhaiController::class, 'index'])->name('rooms.index');
Route::get('/phong/{loaiPhong}', [PhongCongKhaiController::class, 'show'])->whereNumber('loaiPhong')->name('rooms.show');

Route::post('/bao-gia', BaoGiaController::class)->middleware('throttle:60,1');

Route::middleware('auth')->group(function () {
    Route::get('/dat-phong', [DatPhongOnlineController::class, 'create'])->name('bookings.create');
    Route::post('/dat-phong/xem-truoc', [DatPhongOnlineController::class, 'preview'])->middleware('throttle:20,1');
    Route::get('/dat-phong/xac-nhan', [DatPhongOnlineController::class, 'previewPage'])->name('bookings.preview');
    Route::post('/dat-phong/xac-nhan', [DatPhongOnlineController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/dat-phong/{ma}', [DatPhongOnlineController::class, 'show'])->where('ma', 'DP[A-F0-9]{30}')->name('bookings.show');
});

Route::middleware(['auth', 'can:quan_ly_phong'])->prefix('quan-tri/phong')->group(function () {
    Route::get('/', [PhongController::class, 'index'])->name('admin.rooms');
    Route::get('/them', [PhongController::class, 'create']);
    Route::post('/', [PhongController::class, 'store']);
    Route::get('/{phong}/sua', [PhongController::class, 'edit'])->whereNumber('phong');
    Route::put('/{phong}', [PhongController::class, 'update'])->whereNumber('phong');
    Route::get('/{phong}/bao-tri/them', [PhongController::class, 'maintenance'])->whereNumber('phong');
    Route::get('/{phong}/bao-tri/{congViec}/sua', [PhongController::class, 'maintenance'])->whereNumber(['phong', 'congViec']);
    Route::post('/{phong}/bao-tri', [PhongController::class, 'saveMaintenance'])->whereNumber('phong');
    Route::put('/{phong}/bao-tri/{congViec}', [PhongController::class, 'saveMaintenance'])->whereNumber(['phong', 'congViec']);
});
