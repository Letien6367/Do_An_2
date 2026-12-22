<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class SuCoPhong
{
    public static function chuaXuLy(int $roomId): bool
    {
        return self::baoHongChuaXuLy()->where('n.doi_tuong_id', $roomId)->exists();
    }

    public static function baoHongChuaXuLy(): Builder
    {
        return DB::table('nhat_ky_thao_tac as n')->where('n.hanh_dong', 'bao_hong_phong')
            ->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(n.noi_dung_thay_doi, '$.sau.muc_do')), 'anh_huong') = 'anh_huong'")
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('nhat_ky_thao_tac as resolved')
                ->where('resolved.hanh_dong', 'xu_ly_bao_hong')->where('resolved.loai_doi_tuong', 'bao_hong')
                ->whereColumn('resolved.doi_tuong_id', 'n.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('nhat_ky_thao_tac as link')
                ->join('cong_viec_phong as job', 'job.id', '=', DB::raw("JSON_UNQUOTE(JSON_EXTRACT(link.noi_dung_thay_doi, '$.sau.cong_viec_id'))"))
                ->where('link.hanh_dong', 'len_lich_bao_hong')->where('link.loai_doi_tuong', 'bao_hong')
                ->whereColumn('link.doi_tuong_id', 'n.id')->where('job.trang_thai', 'da_hoan_tat'));
    }
}
