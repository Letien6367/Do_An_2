<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BaoCaoDoanhThu
{
    public function theoKy(string $start, string $end, string $group = 'ngay'): array
    {
        $fromUtc = CarbonImmutable::parse($start, 'Asia/Ho_Chi_Minh')->startOfDay()->utc();
        $untilUtc = CarbonImmutable::parse($end, 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->utc();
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

        return array_values($periods);
    }
}
