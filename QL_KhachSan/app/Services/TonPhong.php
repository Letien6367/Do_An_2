<?php

namespace App\Services;

use App\Models\LoaiPhong;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TonPhong
{
    public function demHieuLuc(int $typeId, array $excludeDetails = [])
    {
        return PhieuDatHieuLuc::loc(DB::table('dem_luu_tru as n')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id'))
            ->where('n.loai_phong_id', $typeId)->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])
            ->whereNotIn('n.chi_tiet_dat_phong_id', $excludeDetails);
    }

    public function doc(int $typeId, string $from, string $to, array $excludeDetails = []): array
    {
        Validator::make(['tu_ngay' => $from, 'den_ngay' => $to], [
            'tu_ngay' => ['required', 'date_format:Y-m-d'], 'den_ngay' => ['required', 'date_format:Y-m-d', 'after:tu_ngay'],
        ])->validate();
        LoaiPhong::findOrFail($typeId);
        $rooms = DB::table('phong')->where('loai_phong_id', $typeId)->where('dang_hoat_dong', true)->pluck('id');
        $blocks = DB::table('cong_viec_phong')->whereIn('phong_id', $rooms)->where('loai', 'bao_tri')
            ->where('trang_thai', '<>', 'da_huy')->where('ngay_bat_dau', '<', $to)->where('ngay_ket_thuc', '>', $from)->get();
        $reserved = $this->demHieuLuc($typeId, $excludeDetails)->where('n.ngay_luu_tru', '>=', $from)->where('n.ngay_luu_tru', '<', $to)
            ->selectRaw('n.ngay_luu_tru, COUNT(*) as so_phong')->groupBy('n.ngay_luu_tru')->pluck('so_phong', 'ngay_luu_tru');
        $nights = [];
        $end = CarbonImmutable::parse($to);
        for ($day = CarbonImmutable::parse($from); $day->lt($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $blocked = $blocks->filter(fn ($block) => $block->ngay_bat_dau <= $date && $date < $block->ngay_ket_thuc)->pluck('phong_id')->unique()->count();
            $booked = (int) ($reserved[$date] ?? 0);
            $balance = $rooms->count() - $blocked - $booked;
            $nights[] = ['ngay' => $date, 'hoat_dong' => $rooms->count(), 'bao_tri' => $blocked, 'da_dat' => $booked, 'so_du' => $balance, 'con_lai' => max(0, $balance)];
        }

        return ['loai_phong_id' => $typeId, 'con_ca_ky' => min(array_column($nights, 'con_lai')), 'dem' => $nights];
    }
}
