<?php

namespace App\Http\Controllers;

use App\Services\BaoCaoCongSuat;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BaoCaoCongSuatController extends Controller
{
    public function __invoke(Request $request, BaoCaoCongSuat $capacity)
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $filters = $request->validate(['tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d']]);
        $start = $filters['tu_ngay'] ?? $today->startOfMonth()->toDateString();
        $end = $filters['den_ngay'] ?? $today->toDateString();
        if ($end < $start || CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) > 366) {
            throw ValidationException::withMessages(['den_ngay' => 'Khoảng ngày phải tăng dần và không quá 366 ngày.']);
        }
        $fromUtc = CarbonImmutable::parse($start, 'Asia/Ho_Chi_Minh')->startOfDay()->utc();
        $untilUtc = CarbonImmutable::parse($end, 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->utc();
        $bookings = DB::table('phieu_dat_phong')->where('thoi_diem_tao', '>=', $fromUtc)
            ->where('thoi_diem_tao', '<', $untilUtc)->get(['id', 'khach_hang_id', 'kenh_dat', 'trang_thai']);
        $channels = ['truc_tuyen' => 0, 'tai_quay' => 0];
        foreach ($bookings as $booking) {
            $channels[$booking->kenh_dat]++;
        }
        $cancelled = $bookings->where('trang_thai', 'da_huy')->count();
        $typeCounts = DB::table('chi_tiet_dat_phong as d')->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->where('p.thoi_diem_tao', '>=', $fromUtc)->where('p.thoi_diem_tao', '<', $untilUtc)
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as n')
                ->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')->whereIn('n.trang_thai', ['da_giu_cho', 'da_o']))
            ->selectRaw('d.loai_phong_id, l.ten, COUNT(*) as so_phong')->groupBy('d.loai_phong_id', 'l.ten')
            ->orderByDesc('so_phong')->orderBy('l.ten')->get();
        $completed = DB::table('phieu_dat_phong')->where('trang_thai', 'da_hoan_tat')
            ->orderBy('khach_hang_id')->orderBy('thoi_diem_tao')->orderBy('id')
            ->get(['khach_hang_id', 'thoi_diem_tao']);
        $seen = [];
        $returning = [];
        foreach ($completed as $booking) {
            $id = $booking->khach_hang_id;
            $seen[$id] = ($seen[$id] ?? 0) + 1;
            if ($seen[$id] >= 2 && $booking->thoi_diem_tao >= $fromUtc->format('Y-m-d H:i:s')
                && $booking->thoi_diem_tao < $untilUtc->format('Y-m-d H:i:s')) {
                $returning[$id] = true;
            }
        }

        return Inertia::render('QuanTri/BaoCao/CongSuat', [
            'boLoc' => ['tu_ngay' => $start, 'den_ngay' => $end],
            'congSuat' => $capacity->tinh($start, $end),
            'don' => ['tong' => $bookings->count(), 'huy' => $cancelled,
                'ty_le_huy' => $bookings->count() ? round($cancelled * 100 / $bookings->count(), 1) : null,
                'online' => $channels['truc_tuyen'], 'tai_quay' => $channels['tai_quay']],
            'loaiPhoBien' => $typeCounts,
            'khachQuayLai' => count($returning),
        ]);
    }
}
