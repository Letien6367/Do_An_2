<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TichLuyThanhVien
{
    public function soDem(int $customerId): int
    {
        return (int) DB::table('dem_luu_tru as n')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->where('p.khach_hang_id', $customerId)->where('p.trang_thai', 'da_hoan_tat')
            ->where('n.trang_thai', 'da_o')->distinct()->count('n.ngay_luu_tru');
    }

    public function capNhat(int $customerId, ?int $actorId = null): array
    {
        return DB::transaction(fn () => $this->capNhatTrongGiaoDich($customerId, $actorId));
    }

    private function capNhatTrongGiaoDich(int $customerId, ?int $actorId): array
    {
        $customer = DB::table('khach_hang')->where('id', $customerId)->lockForUpdate()->first();
        if (! $customer) {
            return [];
        }
        $nights = $this->soDem($customerId);
        $tier = DB::table('hang_thanh_vien')->where('so_dem_toi_thieu', '<=', $nights)
            ->orderByDesc('so_dem_toi_thieu')->firstOrFail();
        if ((int) $customer->hang_thanh_vien_id !== (int) $tier->id) {
            $oldCode = DB::table('hang_thanh_vien')->where('id', $customer->hang_thanh_vien_id)->value('ma');
            DB::table('khach_hang')->where('id', $customerId)->update(['hang_thanh_vien_id' => $tier->id]);
            app(NhatKyThaoTac::class)->ghi('cap_nhat_hang_khach', 'khach_hang', $customerId, $actorId,
                ['hang_thanh_vien_id' => $customer->hang_thanh_vien_id],
                ['hang_thanh_vien_id' => $tier->id, 'so_dem' => $nights, 'thoi_diem_ap_dung' => now('UTC')->toIso8601String()]);
            if ($oldCode === 'THUONG' && $tier->ma === 'VIP') {
                app(EmailDatPhong::class)->ghiLenHang($customer, $tier, $nights);
            }
        }

        return ['so_dem' => $nights, 'hang' => $tier->ten];
    }
}
