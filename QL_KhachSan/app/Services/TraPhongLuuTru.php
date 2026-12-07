<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TraPhongLuuTru
{
    public function __construct(private GiaoDichTonPhong $transaction, private NhatKyThaoTac $audit) {}

    public function tra(int $bookingId, int $detailId, int $actorId): void
    {
        $initial = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
        $this->transaction->chay([$initial->loai_phong_id], function () use ($bookingId, $detailId, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)
                ->lockForUpdate()->firstOrFail();
            if ($detail->thoi_diem_tra_phong) {
                return;
            }
            if ($booking->trang_thai !== 'dang_luu_tru' || ! $detail->thoi_diem_nhan_phong) {
                throw ValidationException::withMessages(['tra_phong' => 'Phòng chưa nhận khách hoặc đơn không còn đang lưu trú.']);
            }
            if (DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_yeu_cau')->exists()) {
                throw ValidationException::withMessages(['tra_phong' => 'Cần xác nhận đã phục vụ hoặc hủy mọi dịch vụ chờ trước khi trả phòng.']);
            }
            $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
            $endUsed = max($today, CarbonImmutable::parse($detail->ngay_nhan_phong)->addDay()->toDateString());
            $nights = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_giu_cho')->orderBy('ngay_luu_tru')->get();
            if ($nights->isEmpty()) {
                throw ValidationException::withMessages(['tra_phong' => 'Không còn đêm giữ chỗ để trả phòng.']);
            }
            $occupied = $nights->filter(fn ($night) => $night->ngay_luu_tru < $endUsed);
            if ($occupied->contains(fn ($night) => ! $night->phong_duoc_xep_id)) {
                throw ValidationException::withMessages(['tra_phong' => 'Lịch phòng đã ở thiếu số phòng vật lý.']);
            }
            $released = $nights->filter(fn ($night) => $night->ngay_luu_tru >= $endUsed);
            if ($occupied->isNotEmpty()) {
                DB::table('dem_luu_tru')->whereIn('id', $occupied->pluck('id'))->update(['trang_thai' => 'da_o']);
            }
            if ($released->isNotEmpty()) {
                DB::table('dem_luu_tru')->whereIn('id', $released->pluck('id'))
                    ->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
            }
            $roomId = $nights->where('ngay_luu_tru', $today)->first()?->phong_duoc_xep_id
                ?? $occupied->last()?->phong_duoc_xep_id;
            if ($roomId) {
                DB::table('phong')->where('id', $roomId)->update(['trang_thai_ve_sinh' => 'can_don']);
                if (! DB::table('cong_viec_phong')->where('phong_id', $roomId)->where('loai', 'don_phong')
                    ->whereIn('trang_thai', ['cho_thuc_hien', 'dang_thuc_hien'])->exists()) {
                    DB::table('cong_viec_phong')->insert(['phong_id' => $roomId, 'loai' => 'don_phong',
                        'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Dọn sau khi trả phòng đặt #'.$detailId]);
                }
            }
            DB::table('chi_tiet_dat_phong')->where('id', $detailId)->update(['thoi_diem_tra_phong' => now('UTC')]);
            $unfinished = DB::table('chi_tiet_dat_phong as d')->where('d.phieu_dat_phong_id', $bookingId)
                ->whereNull('d.thoi_diem_tra_phong')->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('dem_luu_tru as n')->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')
                ->whereIn('n.trang_thai', ['da_giu_cho', 'da_o']))->exists();
            if (! $unfinished) {
                DB::table('phieu_dat_phong')->where('id', $bookingId)->update(['trang_thai' => 'da_hoan_tat']);
                app(TichLuyThanhVien::class)->capNhat($booking->khach_hang_id, $actorId);
            }
            $this->audit->ghi('tra_phong', 'chi_tiet_dat_phong', $detailId, $actorId,
                ['thoi_diem_tra_phong' => null], ['thoi_diem_tra_phong' => now('UTC')->toIso8601String(),
                    'phong_id' => $roomId, 'dem_da_o' => $occupied->pluck('ngay_luu_tru')->all(),
                    'dem_tra_cho' => $released->pluck('ngay_luu_tru')->all(),
                    'hoan_tat_don' => ! $unfinished], $bookingId);
        });
    }
}
