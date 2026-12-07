<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DichVuLuuTru
{
    public function __construct(private NhatKyThaoTac $audit) {}

    public function baoGia(array $rooms): array
    {
        $selected = [];
        foreach ($rooms as $index => $room) {
            foreach ($room['dich_vu'] ?? [] as $line) {
                $service = DB::table('dich_vu')->where('id', $line['dich_vu_id'])->where('dang_hoat_dong', true)->first();
                if (! $service) {
                    throw ValidationException::withMessages(["phong.$index.dich_vu" => 'Dịch vụ đã ngừng bán. Vui lòng xem lại.']);
                }
                $selected[] = ['phong_index' => $index, 'vi_tri' => (int) $line['vi_tri'],
                    'dich_vu_id' => $service->id, 'ten' => $service->ten,
                    'don_gia' => (int) $service->don_gia, 'so_luong' => (int) $line['so_luong']];
            }
        }

        return $selected;
    }

    public function ghiMuaKem(int $detailId, array $line): void
    {
        DB::table('phieu_dich_vu')->insert(['chi_tiet_dat_phong_id' => $detailId,
            'dich_vu_id' => $line['dich_vu_id'], 'ten_dich_vu' => $line['ten'],
            'don_gia' => $line['don_gia'], 'so_luong' => $line['so_luong'], 'trang_thai' => 'da_yeu_cau']);
    }

    public function them(int $bookingId, int $detailId, int $serviceId, int $quantity, string $key, int $actorId): void
    {
        DB::transaction(function () use ($bookingId, $detailId, $serviceId, $quantity, $key, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)
                ->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
            if ($booking->trang_thai !== 'dang_luu_tru' || ! $detail->thoi_diem_nhan_phong || $detail->thoi_diem_tra_phong) {
                throw ValidationException::withMessages(['dich_vu_id' => 'Chỉ thêm dịch vụ cho phòng đang ở.']);
            }
            $existing = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $bookingId)
                ->where('hanh_dong', 'them_dich_vu')->where('loai_doi_tuong', 'chi_tiet_dat_phong')
                ->where('doi_tuong_id', $detailId)->get()->contains(function ($log) use ($key) {
                    return (json_decode($log->noi_dung_thay_doi, true)['sau']['ma_yeu_cau'] ?? null) === $key;
                });
            if ($existing) {
                return;
            }
            $service = DB::table('dich_vu')->where('id', $serviceId)->where('dang_hoat_dong', true)->first();
            if (! $service) {
                throw ValidationException::withMessages(['dich_vu_id' => 'Dịch vụ không còn mở bán.']);
            }
            $id = DB::table('phieu_dich_vu')->insertGetId(['chi_tiet_dat_phong_id' => $detailId,
                'dich_vu_id' => $serviceId, 'ten_dich_vu' => $service->ten,
                'don_gia' => $service->don_gia, 'so_luong' => $quantity, 'trang_thai' => 'da_yeu_cau']);
            $this->audit->ghi('them_dich_vu', 'chi_tiet_dat_phong', $detailId, $actorId, [],
                ['phieu_dich_vu_id' => $id, 'ma_yeu_cau' => $key, 'so_luong' => $quantity], $bookingId);
        });
    }

    public function xuLy(int $bookingId, int $detailId, int $ticketId, string $state, int $actorId): void
    {
        DB::transaction(function () use ($bookingId, $detailId, $ticketId, $state, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)
                ->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
            $ticket = DB::table('phieu_dich_vu')->where('id', $ticketId)
                ->where('chi_tiet_dat_phong_id', $detailId)->lockForUpdate()->firstOrFail();
            if ($ticket->trang_thai === $state) {
                return;
            }
            if ($ticket->trang_thai !== 'da_yeu_cau' || $detail->thoi_diem_tra_phong
                || ! in_array($booking->trang_thai, ['da_xac_nhan', 'dang_luu_tru'], true)) {
                throw ValidationException::withMessages(['dich_vu' => 'Phiếu dịch vụ đã xử lý hoặc phòng đã trả.']);
            }
            DB::table('phieu_dich_vu')->where('id', $ticketId)->update(['trang_thai' => $state,
                'thoi_diem_phuc_vu' => $state === 'da_phuc_vu' ? now('UTC') : null,
                'nguoi_ghi_nhan_id' => $actorId]);
            $this->audit->ghi('xu_ly_dich_vu', 'phieu_dich_vu', $ticketId, $actorId,
                ['trang_thai' => $ticket->trang_thai], ['trang_thai' => $state], $bookingId);
        });
    }
}
