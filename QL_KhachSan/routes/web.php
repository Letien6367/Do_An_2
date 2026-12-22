<?php

use App\Http\Controllers\BangLeTanController;
use App\Http\Controllers\BaoCaoDoanhThuController;
use App\Http\Controllers\BaoCaoCongSuatController;
use App\Http\Controllers\BaoGiaController;
use App\Http\Controllers\ChinhSachController;
use App\Http\Controllers\CocVnPayController;
use App\Http\Controllers\DatPhongOnlineController;
use App\Http\Controllers\DatPhongTaiQuayController;
use App\Http\Controllers\DanhGiaController;
use App\Http\Controllers\DichVuController;
use App\Http\Controllers\DonPhongController;
use App\Http\Controllers\GiaPhongController;
use App\Http\Controllers\HangThanhVienController;
use App\Http\Controllers\HoSoController;
use App\Http\Controllers\HoaDonController;
use App\Http\Controllers\KhachTaiQuayController;
use App\Http\Controllers\KhongDenController;
use App\Http\Controllers\KhuVucController;
use App\Http\Controllers\KhuyenMaiController;
use App\Http\Controllers\LichSuDatPhongController;
use App\Http\Controllers\LoaiPhongController;
use App\Http\Controllers\MatKhauController;
use App\Http\Controllers\NhanPhieuTaiQuayController;
use App\Http\Controllers\NhanPhongController;
use App\Http\Controllers\NhanVienController;
use App\Http\Controllers\NhatKyController;
use App\Http\Controllers\PhieuDichVuController;
use App\Http\Controllers\PhongCongKhaiController;
use App\Http\Controllers\PhongController;
use App\Http\Controllers\QuanLyDonDatPhongController;
use App\Http\Controllers\SoThuTaiQuayController;
use App\Http\Controllers\TaiKhoanController;
use App\Http\Controllers\TraPhongController;
use App\Http\Controllers\TuVanController;
use App\Http\Controllers\VanHanhLuuTruController;
use App\Http\Controllers\XoaDanhMucController;
use App\Http\Controllers\XuLyYeuCauController;
use App\Http\Controllers\YeuCauDoiHuyController;
use App\Models\LoaiPhong;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/tu-van/lich-su', [TuVanController::class, 'lichSu'])->block(35, 35);
Route::post('/tu-van', TuVanController::class)->middleware('throttle:30,1')->block(35, 35);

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
    Route::post('/quen-mat-khau', [MatKhauController::class, 'guiMa'])->middleware('throttle:password-email');
});
Route::get('/xac-minh-otp', [MatKhauController::class, 'nhapMa'])->name('password.otp');
Route::post('/xac-minh-otp', [MatKhauController::class, 'xacMinh'])->middleware('throttle:password-reset');
Route::get('/dat-lai-mat-khau', [MatKhauController::class, 'nhapMatKhau'])->name('password.reset');
Route::post('/dat-lai-mat-khau', [MatKhauController::class, 'datLai'])->middleware('throttle:password-reset');
Route::get('/quan-tri/nhan-vien', fn (\Illuminate\Http\Request $request) => to_route('admin.staff', $request->query()))->middleware(['auth', 'can:quan_ly_nhan_vien']);
Route::middleware(['auth', 'can:quan_ly_nhan_vien'])->prefix('quan-tri/tai-khoan')->group(function () {
    Route::get('/', [NhanVienController::class, 'index'])->name('admin.staff');
    Route::get('/them', [NhanVienController::class, 'create']);
    Route::post('/', [NhanVienController::class, 'store']);
    Route::get('/{nhanVien}/sua', [NhanVienController::class, 'edit'])->whereNumber('nhanVien');
    Route::patch('/{nhanVien}/trang-thai', [NhanVienController::class, 'status'])->whereNumber('nhanVien');
    Route::put('/{nhanVien}', [NhanVienController::class, 'update'])->whereNumber('nhanVien');
});
Route::get('/quan-tri/bao-cao/doanh-thu', BaoCaoDoanhThuController::class)
    ->middleware(['auth', 'can:xem_bao_cao'])->name('admin.revenue');
Route::get('/quan-tri/bao-cao/cong-suat', BaoCaoCongSuatController::class)
    ->middleware(['auth', 'can:xem_bao_cao'])->name('admin.occupancy');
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
    Route::inertia('/doi-mat-khau', 'TaiKhoan/DoiMatKhau')->name('password.edit');
    Route::post('/doi-mat-khau/gui-ma', [MatKhauController::class, 'guiMaTaiKhoan'])->middleware('throttle:password-email');
    Route::patch('/doi-mat-khau', [MatKhauController::class, 'doi'])->middleware('throttle:5,1,doi-mat-khau')->name('password.update');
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
    Route::get('/le-tan/don-phong', [DonPhongController::class, 'index'])->name('reception.housekeeping');
    Route::post('/le-tan/don-phong/{viec}/tiep-nhan', [DonPhongController::class, 'tiepNhan'])->whereNumber('viec');
    Route::post('/le-tan/don-phong/{viec}/trang-thai', [DonPhongController::class, 'capNhat'])->whereNumber('viec');
    Route::post('/le-tan/don-phong/bao-hong', [DonPhongController::class, 'baoHong']);
    Route::get('/le-tan/bang-phong', BangLeTanController::class)->name('reception.board');
    Route::get('/le-tan/don-dat-phong', [QuanLyDonDatPhongController::class, 'index'])->name('reception.bookings.index');
    Route::get('/le-tan/don-dat-phong/{phieu}', [QuanLyDonDatPhongController::class, 'show'])->whereNumber('phieu')->name('reception.bookings.show');
    Route::post('/le-tan/don-dat-phong/{phieu}/hoa-don', [HoaDonController::class, 'store'])->whereNumber('phieu');
    Route::post('/le-tan/don-dat-phong/{phieu}/quyet-dinh', [XuLyYeuCauController::class, 'quyetDinhDon'])->whereNumber('phieu');
    Route::post('/le-tan/don-dat-phong/{phieu}/khong-den', KhongDenController::class)->whereNumber('phieu');
    Route::get('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/nhan', [NhanPhongController::class, 'show'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/xep', [NhanPhongController::class, 'xep'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/nhan', [NhanPhongController::class, 'nhan'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/chuyen', [VanHanhLuuTruController::class, 'chuyen'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/gia-han/bao-gia', [VanHanhLuuTruController::class, 'baoGiaGiaHan'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/gia-han', [VanHanhLuuTruController::class, 'giaHan'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/dich-vu', [PhieuDichVuController::class, 'store'])->whereNumber(['phieu', 'chiTiet']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/dich-vu/{phieuDichVu}', [PhieuDichVuController::class, 'xuLy'])->whereNumber(['phieu', 'chiTiet', 'phieuDichVu']);
    Route::post('/le-tan/don-dat-phong/{phieu}/phong/{chiTiet}/tra', TraPhongController::class)->whereNumber(['phieu', 'chiTiet']);
    Route::get('/le-tan/don-dat-phong/{phieu}/yeu-cau/{yeuCau}', [XuLyYeuCauController::class, 'choNhanVien'])->whereNumber(['phieu', 'yeuCau']);
    Route::post('/le-tan/don-dat-phong/{phieu}/yeu-cau/{yeuCau}', [XuLyYeuCauController::class, 'xuLy'])->whereNumber(['phieu', 'yeuCau']);
    Route::get('/le-tan/khach-hang', [KhachTaiQuayController::class, 'index'])->name('reception.customers');
    Route::get('/le-tan/khach-hang/them', [KhachTaiQuayController::class, 'create']);
    Route::post('/le-tan/khach-hang', [KhachTaiQuayController::class, 'store']);
    Route::get('/le-tan/khach-hang/{khachHang}', [KhachTaiQuayController::class, 'show'])->whereNumber('khachHang')->name('reception.customers.show');
    Route::get('/le-tan/dat-phong', [DatPhongTaiQuayController::class, 'create'])->name('reception.bookings.create');
    Route::post('/le-tan/dat-phong/xem-truoc', [DatPhongTaiQuayController::class, 'preview'])->middleware('throttle:20,1');
    Route::get('/le-tan/dat-phong/xac-nhan', [DatPhongTaiQuayController::class, 'previewPage'])->name('reception.bookings.preview');
    Route::post('/le-tan/dat-phong/xac-nhan', [DatPhongTaiQuayController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/quan-tri/don-dat-phong/{phieu}/phan-hoi', [DanhGiaController::class, 'phanHoi'])
    ->whereNumber('phieu')->middleware(['auth', 'can:truy_cap_quan_tri']);
Route::post('/quan-tri/bao-hong/{baoHong}/xu-ly', [DonPhongController::class, 'xuLySuCo'])->whereNumber('baoHong')->middleware(['auth', 'can:quan_ly_phong']);
Route::post('/le-tan/don-phong/{viec}/giao', [DonPhongController::class, 'giao'])->whereNumber('viec')
    ->middleware(['auth', 'can:quan_ly_phong']);

Route::middleware(['auth', 'can:thu_tien'])->prefix('le-tan/so-thu/{phieu}')->whereNumber('phieu')->group(function () {
    Route::get('/', [SoThuTaiQuayController::class, 'show'])->name('reception.ledger');
    Route::post('/doi-soat-cong', [SoThuTaiQuayController::class, 'boSungDoiSoat'])->middleware('throttle:20,1');
    Route::post('/thu', [SoThuTaiQuayController::class, 'thu'])->middleware('throttle:20,1');
    Route::post('/hoan/{giaoDich}', [SoThuTaiQuayController::class, 'deNghiHoan'])->whereNumber('giaoDich')->middleware('throttle:20,1');
});
Route::post('/le-tan/so-thu/{phieu}/hoan/{giaoDich}/xu-ly', [SoThuTaiQuayController::class, 'xuLyHoan'])
    ->whereNumber(['phieu', 'giaoDich'])->middleware(['auth', 'can:duyet_hoan_tien', 'throttle:20,1']);

Route::middleware(['auth', 'can:quan_ly_dich_vu'])->prefix('quan-tri/dich-vu')->group(function () {
    Route::get('/', [DichVuController::class, 'index'])->name('admin.services');
    Route::post('/', [DichVuController::class, 'store']);
    Route::put('/{dichVu}', [DichVuController::class, 'update'])->whereNumber('dichVu');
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
    Route::get('/hoa-don/{phieu}', [HoaDonController::class, 'show'])->whereNumber('phieu')->name('invoices.show');
    Route::get('/dat-phong', [DatPhongOnlineController::class, 'create'])->name('bookings.create');
    Route::post('/dat-phong/xem-truoc', [DatPhongOnlineController::class, 'preview'])->middleware('throttle:20,1');
    Route::get('/dat-phong/xac-nhan', [DatPhongOnlineController::class, 'previewPage'])->name('bookings.preview');
    Route::post('/dat-phong/xac-nhan', [DatPhongOnlineController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/dat-phong/{ma}', [DatPhongOnlineController::class, 'show'])->where('ma', 'DP[A-F0-9]{30}')->name('bookings.show');
    Route::post('/dat-phong/{ma}/rut-yeu-cau', [DatPhongOnlineController::class, 'rut'])->where('ma', 'DP[A-F0-9]{30}')->middleware('throttle:10,1');
    Route::post('/dat-phong/{ma}/danh-gia', [DanhGiaController::class, 'danhGia'])->where('ma', 'DP[A-F0-9]{30}');
    Route::post('/dat-phong/{ma}/yeu-cau', [YeuCauDoiHuyController::class, 'store'])->where('ma', 'DP[A-F0-9]{30}')->middleware('throttle:10,1');
    Route::get('/dat-phong/{ma}/yeu-cau/{yeuCau}/bao-gia', [XuLyYeuCauController::class, 'choKhach'])->where('ma', 'DP[A-F0-9]{30}')->whereNumber('yeuCau');
    Route::post('/dat-phong/{ma}/yeu-cau/{yeuCau}/dong-y', [XuLyYeuCauController::class, 'dongY'])->where('ma', 'DP[A-F0-9]{30}')->whereNumber('yeuCau');
    Route::post('/dat-phong/{ma}/coc-vnpay', [CocVnPayController::class, 'batDau'])->where('ma', 'DP[A-F0-9]{30}')->middleware('throttle:10,1');
});

Route::get('/thanh-toan/vnpay/ipn', [CocVnPayController::class, 'ipn'])->name('payment.vnpay.ipn');
Route::get('/thanh-toan/vnpay/quay-ve', [CocVnPayController::class, 'quayVe'])->name('payment.vnpay.return');

Route::middleware(['auth', 'can:quan_ly_phong'])->prefix('quan-tri/phong')->group(function () {
    Route::get('/', [PhongController::class, 'index'])->name('admin.rooms');
    Route::get('/them', [PhongController::class, 'create']);
    Route::post('/', [PhongController::class, 'store']);
    Route::get('/{phong}/sua', [PhongController::class, 'edit'])->whereNumber('phong');
    Route::put('/{phong}', [PhongController::class, 'update'])->whereNumber('phong');
    Route::get('/{phong}/bao-tri/them', [PhongController::class, 'maintenance'])->whereNumber('phong');
    Route::get('/{phong}/bao-tri/{congViec}/sua', [PhongController::class, 'maintenance'])->whereNumber(['phong', 'congViec']);
    Route::post('/{phong}/bao-tri', [PhongController::class, 'saveMaintenance'])->whereNumber('phong');
    Route::post('/{phong}/bao-tri/{congViec}/tien-do', [PhongController::class, 'progressMaintenance'])->whereNumber(['phong', 'congViec']);
    Route::put('/{phong}/bao-tri/{congViec}', [PhongController::class, 'saveMaintenance'])->whereNumber(['phong', 'congViec']);
});

Route::middleware(['auth', 'can:xoa_danh_muc'])->group(function () {
    Route::delete('/quan-tri/xoa/{loai}/{id}', [XoaDanhMucController::class, 'destroy'])
        ->whereIn('loai', ['loai-phong', 'phong', 'khuyen-mai', 'khach-hang'])->whereNumber('id');
    Route::delete('/quan-tri/gia-phong/{id}/{ngay}', [XoaDanhMucController::class, 'price'])->whereNumber('id');
});
