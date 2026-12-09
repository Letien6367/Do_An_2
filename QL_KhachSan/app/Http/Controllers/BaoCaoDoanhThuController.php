<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            'nhom' => ['nullable', Rule::in(['ngay', 'thang'])],
        ]);
        $start = $filters['tu_ngay'] ?? $today->startOfMonth()->toDateString();
        $end = $filters['den_ngay'] ?? $today->toDateString();
        $group = $filters['nhom'] ?? 'ngay';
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

        // Kết nối lưu UTC. Cộng 7 giờ trước khi nhóm để giữ đúng ngày Việt Nam,
        // kể cả máy MySQL chưa nạp bảng tên múi giờ.
        $format = $group === 'thang' ? '%Y-%m' : '%Y-%m-%d';
        $invoicePeriod = "DATE_FORMAT(DATE_ADD(h.thoi_diem_lap, INTERVAL 7 HOUR), '$format')";
        $paymentPeriod = "DATE_FORMAT(DATE_ADD(thoi_diem_thanh_toan, INTERVAL 7 HOUR), '$format')";
        $periods = [];
        $cursor = CarbonImmutable::parse($start);
        if ($group === 'thang') {
            $cursor = $cursor->startOfMonth();
        }
        while ($cursor->toDateString() <= $end) {
            $key = $cursor->format($group === 'thang' ? 'Y-m' : 'Y-m-d');
            $periods[$key] = ['ky' => $key, 'phong' => 0, 'dich_vu' => 0, 'phi_huy' => 0,
                'doanh_thu' => 0, 'coc' => 0, 'thu_them' => 0, 'hoan' => 0, 'thu_rong' => 0, 'so_hoa_don' => 0];
            $cursor = $group === 'thang' ? $cursor->addMonth() : $cursor->addDay();
        }
        $periodRevenue = DB::table('chi_tiet_hoa_don as d')->join('hoa_don as h', 'h.id', '=', 'd.hoa_don_id')
            ->where('h.thoi_diem_lap', '>=', $fromUtc)->where('h.thoi_diem_lap', '<', $untilUtc)
            ->selectRaw("$invoicePeriod as ky, d.loai, SUM(d.so_luong * d.don_gia - d.tien_giam) as tong")
            ->groupByRaw("$invoicePeriod, d.loai")->get();
        $revenueKeys = ['tien_phong' => 'phong', 'dich_vu' => 'dich_vu', 'phi_huy' => 'phi_huy'];
        foreach ($periodRevenue as $row) {
            $periods[$row->ky][$revenueKeys[$row->loai]] = (int) $row->tong;
            $periods[$row->ky]['doanh_thu'] += (int) $row->tong;
        }
        $periodPayments = DB::table('giao_dich_thanh_toan')->where('trang_thai', 'thanh_cong')
            ->where('thoi_diem_thanh_toan', '>=', $fromUtc)->where('thoi_diem_thanh_toan', '<', $untilUtc)
            ->selectRaw("$paymentPeriod as ky, loai, SUM(so_tien) as tong")
            ->groupByRaw("$paymentPeriod, loai")->get();
        $paymentKeys = ['dat_coc' => 'coc', 'thanh_toan' => 'thu_them', 'hoan_tien' => 'hoan'];
        foreach ($periodPayments as $row) {
            $periods[$row->ky][$paymentKeys[$row->loai]] = (int) $row->tong;
            $periods[$row->ky]['thu_rong'] += ($row->loai === 'hoan_tien' ? -1 : 1) * (int) $row->tong;
        }
        $invoiceCounts = DB::table('hoa_don as h')->where('h.thoi_diem_lap', '>=', $fromUtc)
            ->where('h.thoi_diem_lap', '<', $untilUtc)->selectRaw("$invoicePeriod as ky, COUNT(*) as so_luong")
            ->groupByRaw($invoicePeriod)->get();
        foreach ($invoiceCounts as $row) {
            $periods[$row->ky]['so_hoa_don'] = (int) $row->so_luong;
        }

        return Inertia::render('QuanTri/BaoCao/DoanhThu', [
            'boLoc' => ['tu_ngay' => $start, 'den_ngay' => $end, 'nhom' => $group],
            'chiTiet' => array_values($periods),
            'soHoaDon' => (int) $invoiceCounts->sum('so_luong'),
            'locNhanh' => [
                'hom_nay' => ['tu_ngay' => $today->toDateString(), 'den_ngay' => $today->toDateString()],
                'bay_ngay' => ['tu_ngay' => $today->subDays(6)->toDateString(), 'den_ngay' => $today->toDateString()],
                'thang_nay' => ['tu_ngay' => $today->startOfMonth()->toDateString(), 'den_ngay' => $today->toDateString()],
            ],
            'doanhThu' => ['phong' => $room, 'dich_vu' => $service, 'phi_huy' => $fee,
                'tong' => $room + $service + $fee],
            'dongTien' => ['coc' => $deposit, 'thu_them' => $collected, 'hoan' => $refund,
                'thu_rong' => $deposit + $collected - $refund],
        ]);
    }
}
