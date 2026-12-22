<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuyetToanHoaDon
{
    public function __construct(private NhatKyThaoTac $audit) {}

    public function lap(int $bookingId, int $actorId): int
    {
        return DB::transaction(function () use ($bookingId, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $existing = DB::table('hoa_don')->where('phieu_dat_phong_id', $bookingId)->first();
            if ($existing) {
                return $existing->id;
            }
            if (! in_array($booking->trang_thai, ['da_hoan_tat', 'da_huy', 'khong_den'], true)) {
                throw ValidationException::withMessages(['hoa_don' => 'Chỉ quyết toán đơn đã hoàn tất, hủy hoặc không đến.']);
            }
            $lines = [];
            $nights = DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
                ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
                ->where('d.phieu_dat_phong_id', $bookingId)->where('n.trang_thai', 'da_o')
                ->orderBy('n.id')->get(['n.ngay_luu_tru', 'n.gia_goc', 'n.tien_giam_theo_hang',
                    'n.tien_giam_khuyen_mai', 'l.ten', 'd.id as chi_tiet_id']);
            foreach ($nights as $night) {
                $lines[] = ['loai' => 'tien_phong', 'mo_ta' => "Phòng {$night->ten} #{$night->chi_tiet_id} · {$night->ngay_luu_tru}",
                    'so_luong' => 1, 'don_gia' => $night->gia_goc,
                    'tien_giam' => (int) $night->tien_giam_theo_hang + (int) $night->tien_giam_khuyen_mai];
            }
            $services = DB::table('phieu_dich_vu as s')->join('chi_tiet_dat_phong as d', 'd.id', '=', 's.chi_tiet_dat_phong_id')
                ->where('d.phieu_dat_phong_id', $bookingId)->where('s.trang_thai', 'da_phuc_vu')
                ->orderBy('s.id')->get(['s.id', 's.ten_dich_vu', 's.so_luong', 's.don_gia']);
            foreach ($services as $service) {
                $lines[] = ['loai' => 'dich_vu', 'mo_ta' => "{$service->ten_dich_vu} #{$service->id}",
                    'so_luong' => $service->so_luong, 'don_gia' => $service->don_gia, 'tien_giam' => 0];
            }
            foreach (PhiHuyVaKhongDen::daChot($bookingId) as $event) {
                $amount = $event['phi_da_chot'];
                if (isset($event['phi_ban_dau']) && $event['phi_ban_dau'] !== $amount) {
                    $this->audit->ghi('dieu_chinh_phi_khong_den', 'nhat_ky_thao_tac', $event['id'], $actorId,
                        ['phi_da_chot' => $event['phi_ban_dau']], ['phi_da_chot' => $amount], $bookingId);
                }
                if ($amount > 0) {
                    $lines[] = ['loai' => 'phi_huy', 'mo_ta' => 'Phí '.($event['loai'] === 'duyet_huy' ? 'hủy' : 'không đến')." · sự kiện #{$event['id']}",
                        'so_luong' => 1, 'don_gia' => $amount, 'tien_giam' => 0];
                }
            }
            $paid = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
                ->where('trang_thai', 'thanh_cong')
                ->selectRaw("COALESCE(SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END), 0) as tong")
                ->value('tong');
            $id = DB::table('hoa_don')->insertGetId(['phieu_dat_phong_id' => $bookingId,
                'so_hoa_don' => 'HD'.str_pad((string) $bookingId, 10, '0', STR_PAD_LEFT),
                'ten_nguoi_nhan' => $booking->ten_lien_he, 'nguoi_lap_id' => $actorId,
                'thoi_diem_lap' => now('UTC'), 'tien_da_thu_khi_lap' => max(0, (int) $paid)]);
            foreach ($lines as $line) {
                DB::table('chi_tiet_hoa_don')->insert(['hoa_don_id' => $id, ...$line]);
            }
            $this->audit->ghi('lap_hoa_don', 'hoa_don', $id, $actorId, [], ['phieu_dat_phong_id' => $bookingId,
                'so_dong' => count($lines), 'tien_da_thu_khi_lap' => max(0, (int) $paid)], $bookingId);

            return $id;
        });
    }
}
