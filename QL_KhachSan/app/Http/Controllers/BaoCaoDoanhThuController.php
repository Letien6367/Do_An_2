<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BaoCaoDoanhThuController extends Controller
{
    public function __invoke(Request $request)
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $filters = $request->validate([
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $start = $filters['tu_ngay'] ?? $today->startOfMonth()->toDateString();
        $end = $filters['den_ngay'] ?? $today->toDateString();
        if ($end < $start || CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) > 366) {
            throw ValidationException::withMessages(['den_ngay' => 'Khoảng ngày phải tăng dần và không quá 366 ngày.']);
        }
        $fromUtc = CarbonImmutable::parse($start, 'Asia/Ho_Chi_Minh')->startOfDay()->utc();
        $untilUtc = CarbonImmutable::parse($end, 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->utc();
        $revenue = DB::table('chi_tiet_hoa_don as d')->join('hoa_don as h', 'h.id', '=', 'd.hoa_don_id')
            ->where('h.thoi_diem_lap', '>=', $fromUtc)->where('h.thoi_diem_lap', '<', $untilUtc)
            ->selectRaw('d.loai, COALESCE(SUM(d.so_luong * d.don_gia - d.tien_giam), 0) as tong')
            ->groupBy('d.loai')->pluck('tong', 'loai');
        $payments = DB::table('giao_dich_thanh_toan')->where('trang_thai', 'thanh_cong')
            ->where('thoi_diem_thanh_toan', '>=', $fromUtc)->where('thoi_diem_thanh_toan', '<', $untilUtc)
            ->selectRaw('loai, COALESCE(SUM(so_tien), 0) as tong')->groupBy('loai')->pluck('tong', 'loai');
        $room = (int) ($revenue['tien_phong'] ?? 0);
        $service = (int) ($revenue['dich_vu'] ?? 0);
        $fee = (int) ($revenue['phi_huy'] ?? 0);
        $deposit = (int) ($payments['dat_coc'] ?? 0);
        $collected = (int) ($payments['thanh_toan'] ?? 0);
        $refund = (int) ($payments['hoan_tien'] ?? 0);

        return Inertia::render('QuanTri/BaoCao/DoanhThu', [
            'boLoc' => ['tu_ngay' => $start, 'den_ngay' => $end],
            'doanhThu' => ['phong' => $room, 'dich_vu' => $service, 'phi_huy' => $fee,
                'tong' => $room + $service + $fee],
            'dongTien' => ['coc' => $deposit, 'thu_them' => $collected, 'hoan' => $refund,
                'thu_rong' => $deposit + $collected - $refund],
        ]);
    }
}
