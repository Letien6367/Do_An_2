<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TongQuanLeTan
{
    public function __construct(private SoDoPhong $soDo) {}

    public function homNay(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $date = $now->toDateString();
        $map = $this->soDo->theoNgay($now);
        $stays = $map['luuTru'];
        $arrivals = $stays->whereNull('thoi_diem_nhan_phong');
        $occupied = $stays->whereNotNull('thoi_diem_nhan_phong');
        $todayIn = $arrivals->where('ngay_nhan_phong', $date);
        $todayOut = $occupied->where('ngay_tra_phong', $date);
        $start = $now->startOfDay()->utc();
        $end = $start->addDay();
        $completed = DB::table('chi_tiet_dat_phong')
            ->selectRaw('COUNT(CASE WHEN thoi_diem_nhan_phong >= ? AND thoi_diem_nhan_phong < ? THEN 1 END) AS da_nhan', [$start, $end])
            ->selectRaw('COUNT(CASE WHEN thoi_diem_tra_phong >= ? AND thoi_diem_tra_phong < ? THEN 1 END) AS da_tra', [$start, $end])
            ->first();
        $rooms = $map['phong']->where('dang_hoat_dong', true)->keyBy('id');

        $schedule = fn (Collection $items) => $items->map(fn ($stay) => [
            'id' => $stay->id,
            'phieu_id' => $stay->phieu_id,
            'ten_lien_he' => $stay->ten_lien_he,
            'ten_loai_phong' => $stay->ten_loai_phong,
            'so_phong' => $rooms->get($stay->phong_id)['so_phong'] ?? null,
        ])->values();

        return [
            'ngay' => $date,
            'capNhat' => $now->format('H:i'),
            'choDuyet' => DB::table('phieu_dat_phong')->where('trang_thai', 'cho_xac_nhan')->count(),
            'donDoiHuy' => DB::table('yeu_cau_doi_huy')->where('trang_thai', 'cho_xu_ly')
                ->distinct()->count('phieu_dat_phong_id'),
            'choNhan' => $todayIn->count(),
            'choTra' => $todayOut->count(),
            'daNhan' => (int) $completed->da_nhan,
            'daTra' => (int) $completed->da_tra,
            'chuaXep' => $todayIn->whereNull('phong_id')->count(),
            'lichNhan' => $schedule($todayIn),
            'lichTra' => $schedule($todayOut),
            'quaNgayTra' => $schedule($occupied->where('ngay_tra_phong', '<', $date)),
            'dotDenKeTiep' => $map['dotDenKeTiep'],
            'phong' => $rooms->values(),
        ];
    }
}
