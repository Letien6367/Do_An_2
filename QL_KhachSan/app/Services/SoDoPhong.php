<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SoDoPhong
{
    public function theoNgay(CarbonImmutable $today, ?string $date = null): array
    {
        $date ??= $today->toDateString();
        $day = CarbonImmutable::parse($date, 'Asia/Ho_Chi_Minh');
        $tomorrow = $day->addDay();
        $stays = $this->luuTru($day, $today);
        $occupied = $stays->whereNotNull('thoi_diem_nhan_phong')->keyBy('phong_id');
        $assigned = $stays->whereNull('thoi_diem_nhan_phong')->keyBy('phong_id');
        $upcoming = $day->isBefore($today->startOfDay()) ? collect() : $this->lichKeTiep($date);
        $maintenance = LichBaoTri::trongKhoang($date, $tomorrow->toDateString())->pluck('phong_id')->flip();
        $issues = SuCoPhong::baoHongChuaXuLy()->pluck('n.doi_tuong_id')->flip();
        $rooms = DB::table('phong as r')->join('loai_phong as l', 'l.id', '=', 'r.loai_phong_id')
            ->orderBy('r.tang')->orderBy('r.so_phong')
            ->get(['r.id', 'r.loai_phong_id', 'r.so_phong', 'r.tang', 'r.trang_thai_ve_sinh',
                'r.dang_hoat_dong', 'l.ten as ten_loai_phong'])
            ->map(function ($room) use ($occupied, $assigned, $upcoming, $maintenance, $issues) {
                $current = $occupied->get($room->id);
                $arrival = $assigned->get($room->id);
                $blocked = $maintenance->has($room->id) || $issues->has($room->id);

                return [
                    ...((array) $room),
                    'dang_o' => (bool) $current,
                    'da_xep' => (bool) $arrival,
                    'trong_sach' => $room->dang_hoat_dong && ! $current && ! $arrival && ! $blocked
                        && $room->trang_thai_ve_sinh === 'sach',
                    'tinh_trang_luu_tru' => $current ? 'dang_o' : ($arrival ? 'da_xep' : 'trong'),
                    'phieu_id' => $current?->phieu_id ?? $arrival?->phieu_id,
                    'phieu_den_id' => $arrival?->phieu_id,
                    'lich_ke_tiep' => $upcoming->get($room->id),
                    'bao_tri' => $maintenance->has($room->id),
                    'su_co' => $issues->has($room->id),
                ];
            });

        $dates = $rooms->where('dang_hoat_dong', true)->pluck('lich_ke_tiep.ngay_nhan_phong')->filter()->countBy();
        $first = $dates->keys()->min();

        return [
            'phong' => $rooms,
            'luuTru' => $stays,
            'dotDenKeTiep' => $first ? ['ngay' => $first, 'so_phong' => $dates[$first]] : null,
        ];
    }

    private function luuTru(CarbonImmutable $day, CarbonImmutable $today): Collection
    {
        $date = $day->toDateString();
        $query = DB::table('dem_luu_tru as n')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id');

        if ($day->isSameDay($today)) {
            // Ngày trả không có đêm mới. Giữ phòng đêm cuối cho đến khi khách thực trả, kể cả quá hạn.
            $query->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru'])
                ->whereNull('d.thoi_diem_tra_phong')->where('n.trang_thai', 'da_giu_cho')
                ->where(function ($q) use ($date) {
                    $q->where('n.ngay_luu_tru', $date)->orWhere(function ($leaving) use ($date) {
                        $leaving->whereNotNull('d.thoi_diem_nhan_phong')->where('d.ngay_tra_phong', '<=', $date)
                            ->where('n.ngay_luu_tru', fn ($last) => $last->from('dem_luu_tru as last_night')
                                ->selectRaw('MAX(last_night.ngay_luu_tru)')->whereColumn('last_night.chi_tiet_dat_phong_id', 'd.id')
                                ->where('last_night.trang_thai', 'da_giu_cho')->where('last_night.ngay_luu_tru', '<=', $date));
                    });
                });
        } else {
            $query->where('n.ngay_luu_tru', $date)->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])
                ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
                ->where(fn ($q) => $q->whereNull('d.thoi_diem_tra_phong')
                    ->orWhere('d.thoi_diem_tra_phong', '>=', $day->addDay()->utc()));
        }

        return $query->orderBy('d.id')->get(['d.id', 'p.id as phieu_id', 'p.ten_lien_he', 'd.loai_phong_id',
            'l.ten as ten_loai_phong', 'd.ngay_nhan_phong', 'd.ngay_tra_phong', 'd.thoi_diem_nhan_phong',
            'n.phong_duoc_xep_id as phong_id']);
    }

    private function lichKeTiep(string $date): Collection
    {
        // Chỉ xét đêm nhận phòng. Các đêm tiếp theo của cùng kỳ ở không phải lượt đến mới.
        $arrivals = DB::table('dem_luu_tru as n')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->whereColumn('n.ngay_luu_tru', 'd.ngay_nhan_phong')->where('n.ngay_luu_tru', '>', $date)
            ->whereNotNull('n.phong_duoc_xep_id')->where('n.trang_thai', 'da_giu_cho')
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru'])
            ->whereNull('d.thoi_diem_nhan_phong')->whereNull('d.thoi_diem_tra_phong')
            ->select('n.phong_duoc_xep_id', 'd.id', 'p.id as phieu_id', 'd.ngay_nhan_phong', 'd.ngay_tra_phong')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY n.phong_duoc_xep_id ORDER BY n.ngay_luu_tru, d.id) as thu_tu');

        return DB::query()->fromSub($arrivals, 'lich')->where('thu_tu', 1)
            ->get(['phong_duoc_xep_id', 'id', 'phieu_id', 'ngay_nhan_phong', 'ngay_tra_phong'])
            ->keyBy('phong_duoc_xep_id');
    }
}
