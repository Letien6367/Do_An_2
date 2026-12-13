<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class LichBaoTri
{
    public static function trongKhoang(string $from, string $to): Builder
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();

        return DB::table('cong_viec_phong')->where('loai', 'bao_tri')
            ->where('trang_thai', '<>', 'da_huy')->where('ngay_bat_dau', '<', $to)
            ->where(function ($query) use ($from, $today) {
                $query->where(function ($open) use ($from, $today) {
                    $open->whereIn('trang_thai', ['cho_thuc_hien', 'dang_thuc_hien'])
                        ->where(fn ($end) => $end->where('ngay_ket_thuc', '>', $from)->orWhere('ngay_ket_thuc', '<=', $today));
                })->orWhere(function ($done) use ($from) {
                    $done->where('trang_thai', 'da_hoan_tat')
                        ->where(fn ($end) => $end->whereRaw('DATE(DATE_ADD(thoi_diem_hoan_tat, INTERVAL 7 HOUR)) > ?', [$from])
                            ->orWhere(fn ($legacy) => $legacy->whereNull('thoi_diem_hoan_tat')->where('ngay_ket_thuc', '>', $from)));
                });
            });
    }
}
