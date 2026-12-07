<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChuyenPhongLuuTru
{
    public function __construct(private GiaoDichTonPhong $transaction, private NhatKyThaoTac $audit) {}

    public function chuyen(int $bookingId, int $detailId, int $roomId, string $reason, int $actorId): void
    {
        $initial = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
        $this->transaction->chay([$initial->loai_phong_id], function () use ($bookingId, $detailId, $roomId, $reason, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)
                ->lockForUpdate()->firstOrFail();
            $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
            if ($booking->trang_thai !== 'dang_luu_tru' || ! $detail->thoi_diem_nhan_phong || $detail->thoi_diem_tra_phong
                || $today < $detail->ngay_nhan_phong || $today >= $detail->ngay_tra_phong) {
                throw ValidationException::withMessages(['phong_id' => 'Chỉ chuyển phòng đang ở trong kỳ lưu trú.']);
            }
            $nights = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('ngay_luu_tru', '>=', $today)->where('trang_thai', 'da_giu_cho')->orderBy('ngay_luu_tru')->get();
            $oldId = $nights->first()?->phong_duoc_xep_id;
            if (! $oldId || $nights->count() !== (int) CarbonImmutable::parse($today)->diffInDays(CarbonImmutable::parse($detail->ngay_tra_phong))
                || $nights->contains(fn ($night) => (int) $night->phong_duoc_xep_id !== (int) $oldId)
                || (int) $oldId === $roomId) {
                throw ValidationException::withMessages(['phong_id' => 'Lịch phòng hiện tại không hợp lệ hoặc đã chuyển sang phòng này.']);
            }
            $room = DB::table('phong')->where('id', $roomId)->lockForUpdate()->firstOrFail();
            if ((int) $room->loai_phong_id !== (int) $detail->loai_phong_id || ! $room->dang_hoat_dong
                || $room->trang_thai_ve_sinh !== 'sach') {
                throw ValidationException::withMessages(['phong_id' => 'Phòng mới phải cùng loại, hoạt động và đã sạch.']);
            }
            if (DB::table('cong_viec_phong')->where('phong_id', $roomId)->where('loai', 'bao_tri')
                ->where('trang_thai', '<>', 'da_huy')->where('ngay_bat_dau', '<', $detail->ngay_tra_phong)
                ->where('ngay_ket_thuc', '>', $today)->exists()
                || DB::table('dem_luu_tru')->where('phong_duoc_xep_id', $roomId)
                    ->whereBetween('ngay_luu_tru', [$today, CarbonImmutable::parse($detail->ngay_tra_phong)->subDay()->toDateString()])
                    ->whereIn('trang_thai', ['da_giu_cho', 'da_o'])->where('chi_tiet_dat_phong_id', '<>', $detailId)->exists()) {
                throw ValidationException::withMessages(['phong_id' => 'Phòng mới đã có khách hoặc đang bảo trì trong kỳ còn lại.']);
            }
            DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['phong_duoc_xep_id' => $roomId]);
            DB::table('phong')->where('id', $oldId)->update(['trang_thai_ve_sinh' => 'can_don']);
            if (! DB::table('cong_viec_phong')->where('phong_id', $oldId)->where('loai', 'don_phong')
                ->whereIn('trang_thai', ['cho_thuc_hien', 'dang_thuc_hien'])->exists()) {
                DB::table('cong_viec_phong')->insert(['phong_id' => $oldId, 'loai' => 'don_phong',
                    'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Dọn sau khi chuyển phòng đặt #'.$detailId]);
            }
            $this->audit->ghi('chuyen_phong', 'chi_tiet_dat_phong', $detailId, $actorId,
                ['phong_id' => $oldId], ['phong_id' => $roomId, 'tu_ngay' => $today,
                    'ly_do' => $reason, 'thoi_diem' => now('UTC')->toIso8601String()], $bookingId);
        });
    }
}
