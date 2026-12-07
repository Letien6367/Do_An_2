<?php

namespace App\Http\Controllers;

use App\Services\QuyetToanHoaDon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HoaDonController extends Controller
{
    public function store(Request $request, int $phieu, QuyetToanHoaDon $service)
    {
        $service->lap($phieu, $request->user()->id);

        return to_route('invoices.show', $phieu)->with('status', 'Đã lập hóa đơn.');
    }

    public function show(Request $request, int $phieu)
    {
        $booking = DB::table('phieu_dat_phong')->find($phieu);
        abort_unless($booking, 404);
        $staff = $request->user()->can('cap_nhat_don_phong');
        if (! $staff) {
            $owned = $request->user()->vai_tro === 'khach_hang' && DB::table('khach_hang')
                ->where('id', $booking->khach_hang_id)->where('nguoi_dung_id', $request->user()->id)->exists();
            abort_unless($owned, 403);
        }
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $phieu)->firstOrFail();
        $lines = DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)->orderBy('id')->get();
        $total = $lines->sum(fn ($line) => (int) $line->so_luong * (int) $line->don_gia - (int) $line->tien_giam);
        $paid = (int) DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $phieu)
            ->where('trang_thai', 'thanh_cong')
            ->selectRaw("COALESCE(SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END), 0) as tong")
            ->value('tong');

        return Inertia::render('HoaDon/ChiTiet', ['hoaDon' => $invoice, 'dong' => $lines,
            'maDon' => $booking->ma, 'tong' => $total, 'conLucLap' => $total - (int) $invoice->tien_da_thu_khi_lap,
            'soDuHienTai' => $total - $paid, 'laNhanVien' => $staff]);
    }
}
