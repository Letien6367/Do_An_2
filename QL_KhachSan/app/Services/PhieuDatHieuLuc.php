<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;

class PhieuDatHieuLuc
{
    public static function loc(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('p.trang_thai', ['cho_xac_nhan', 'da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat', 'khong_den'])
                ->orWhere(function (Builder $pending) {
                    $pending->where('p.trang_thai', 'cho_xu_ly')->where('p.han_giu_cho', '>', now('UTC'));
                });
        });
    }
}
