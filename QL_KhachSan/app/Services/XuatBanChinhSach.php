<?php

namespace App\Services;

use App\Models\ChinhSachDatPhong;
use Illuminate\Support\Facades\DB;

class XuatBanChinhSach
{
    public function xuatBan(int $actorId, array $data): ChinhSachDatPhong
    {
        return DB::transaction(function () use ($actorId, $data) {
            $policies = ChinhSachDatPhong::orderBy('id')->lockForUpdate()->get();
            $oldIds = $policies->where('dang_hoat_dong', true)->pluck('id')->all();
            ChinhSachDatPhong::whereIn('id', $oldIds)->update(['dang_hoat_dong' => false]);
            $policy = ChinhSachDatPhong::create([...$data, 'dang_hoat_dong' => true]);
            app(NhatKyThaoTac::class)->ghi('xuat_ban_chinh_sach', 'chinh_sach_dat_phong', $policy->id, $actorId,
                ['phien_ban_cu' => $oldIds], $policy->getAttributes());

            return $policy;
        }, 3);
    }
}
