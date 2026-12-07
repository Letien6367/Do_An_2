<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NhanPhongTaiQuay
{
    public function __construct(private GiaoDichTonPhong $transaction, private NhatKyThaoTac $audit) {}

    private function loi(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function roomAvailable(object $detail, object $room): bool
    {
        if ((int) $detail->loai_phong_id !== (int) $room->loai_phong_id || ! $room->dang_hoat_dong || $room->trang_thai_ve_sinh !== 'sach') {
            return false;
        }
        $blocked = DB::table('cong_viec_phong')->where('phong_id', $room->id)->where('loai', 'bao_tri')
            ->where('trang_thai', '<>', 'da_huy')->where('ngay_bat_dau', '<', $detail->ngay_tra_phong)
            ->where('ngay_ket_thuc', '>', $detail->ngay_nhan_phong)->exists();
        if ($blocked) {
            return false;
        }
        $conflict = DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->where('n.phong_duoc_xep_id', $room->id)->where('d.id', '<>', $detail->id)
            ->where('n.ngay_luu_tru', '>=', $detail->ngay_nhan_phong)->where('n.ngay_luu_tru', '<', $detail->ngay_tra_phong)
            ->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])->exists();

        return ! $conflict;
    }

    public function phongTrong(int $bookingId, int $detailId): array
    {
        $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)
            ->where('phieu_dat_phong_id', $bookingId)->firstOrFail();

        return DB::table('phong')->where('loai_phong_id', $detail->loai_phong_id)
            ->orderBy('tang')->orderBy('so_phong')->get()->filter(fn ($room) => $this->roomAvailable($detail, $room))
            ->map(fn ($room) => ['id' => $room->id, 'so_phong' => $room->so_phong, 'tang' => $room->tang])->values()->all();
    }

    public function xep(int $bookingId, int $detailId, int $roomId, int $actorId, array $names): void
    {
        $initial = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
        $this->transaction->chay([$initial->loai_phong_id], function () use ($bookingId, $detailId, $roomId, $actorId, $names) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)
                ->lockForUpdate()->firstOrFail();
            if (! in_array($booking->trang_thai, ['da_xac_nhan', 'dang_luu_tru'], true) || $detail->thoi_diem_tra_phong) {
                $this->loi('phong_id', 'Đơn hoặc phòng không còn ở trạng thái có thể xếp.');
            }
            if ($detail->thoi_diem_nhan_phong) {
                $this->loi('phong_id', 'Phòng đã nhận khách. Chuyển phòng là nghiệp vụ riêng.');
            }
            if (count($names) < 1 || count($names) > $detail->so_khach) {
                $this->loi('danh_sach_khach', 'Số người ở phải từ 1 đến sức chứa đã đặt.');
            }
            $room = DB::table('phong')->where('id', $roomId)->lockForUpdate()->firstOrFail();
            if (! $this->roomAvailable($detail, $room)) {
                $this->loi('phong_id', 'Phòng sai loại, chưa sạch, bảo trì hoặc đã được xếp cho khách khác.');
            }
            $nights = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_giu_cho')->get();
            if ($nights->isEmpty() || $nights->count() !== (int) CarbonImmutable::parse($detail->ngay_nhan_phong)->diffInDays(CarbonImmutable::parse($detail->ngay_tra_phong))) {
                $this->loi('phong_id', 'Lịch giữ chỗ không còn nguyên vẹn.');
            }
            $assigned = $nights->pluck('phong_duoc_xep_id')->filter()->unique();
            if ($assigned->isNotEmpty()) {
                if ($assigned->count() === 1 && (int) $assigned->first() === $roomId
                    && json_decode($detail->danh_sach_khach, true) === $names) {
                    return;
                }
                $this->loi('phong_id', 'Phòng đã được xếp. Vui lòng xem lại trước khi đổi.');
            }
            DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['phong_duoc_xep_id' => $roomId]);
            DB::table('chi_tiet_dat_phong')->where('id', $detailId)
                ->update(['danh_sach_khach' => json_encode($names, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $this->audit->ghi('xep_phong', 'chi_tiet_dat_phong', $detailId, $actorId,
                ['phong_id' => null, 'danh_sach_khach' => json_decode($detail->danh_sach_khach, true)],
                ['phong_id' => $roomId, 'danh_sach_khach' => $names], $bookingId);
        });
    }

    public function nhan(int $bookingId, int $detailId, int $actorId): void
    {
        $initial = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
        $this->transaction->chay([$initial->loai_phong_id], function () use ($bookingId, $detailId, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)
                ->lockForUpdate()->firstOrFail();
            if ($detail->thoi_diem_nhan_phong) {
                return;
            }
            if (! in_array($booking->trang_thai, ['da_xac_nhan', 'dang_luu_tru'], true) || $detail->thoi_diem_tra_phong) {
                $this->loi('nhan_phong', 'Đơn hoặc phòng không thể nhận khách.');
            }
            $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
            $start = CarbonImmutable::parse($detail->ngay_nhan_phong.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh');
            $end = CarbonImmutable::parse($detail->ngay_tra_phong.' '.config('khach_san.gio_tra_phong'), 'Asia/Ho_Chi_Minh');
            if ($now->lessThan($start) || $now->greaterThanOrEqualTo($end)) {
                $this->loi('nhan_phong', 'Chỉ nhận phòng trong kỳ lưu trú từ giờ nhận chuẩn.');
            }
            $nights = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_giu_cho')->get();
            $ids = $nights->pluck('phong_duoc_xep_id')->filter()->unique();
            if ($nights->isEmpty() || $nights->count() !== (int) CarbonImmutable::parse($detail->ngay_nhan_phong)->diffInDays(CarbonImmutable::parse($detail->ngay_tra_phong))
                || $ids->count() !== 1 || $nights->contains(fn ($night) => ! $night->phong_duoc_xep_id)) {
                $this->loi('nhan_phong', 'Cần xếp một phòng vật lý cho toàn kỳ trước khi nhận.');
            }
            $room = DB::table('phong')->where('id', $ids->first())->lockForUpdate()->firstOrFail();
            if (! $this->roomAvailable($detail, $room)) {
                $this->loi('nhan_phong', 'Phòng không sạch, đang bảo trì hoặc không còn hợp lệ.');
            }
            DB::table('chi_tiet_dat_phong')->where('id', $detailId)->update(['thoi_diem_nhan_phong' => now('UTC')]);
            if ($booking->trang_thai === 'da_xac_nhan') {
                DB::table('phieu_dat_phong')->where('id', $bookingId)->update(['trang_thai' => 'dang_luu_tru']);
            }
            $this->audit->ghi('nhan_phong', 'chi_tiet_dat_phong', $detailId, $actorId,
                ['thoi_diem_nhan_phong' => null], ['thoi_diem_nhan_phong' => now('UTC')->toIso8601String(), 'phong_id' => $room->id], $bookingId);
        });
    }
}
