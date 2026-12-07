<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuiYeuCauDoiHuy
{
    public function __construct(private NhatKyThaoTac $audit) {}

    private function loi(string $message): never
    {
        throw ValidationException::withMessages(['yeu_cau' => $message]);
    }

    public function phiHuy(int $bookingId, ?int $detailId, CarbonImmutable $at): int
    {
        $policy = DB::table('phieu_dat_phong as p')->join('chinh_sach_dat_phong as c', 'c.id', '=', 'p.chinh_sach_id')
            ->where('p.id', $bookingId)->select('c.so_gio_huy_mien_phi_truoc_khi_nhan', 'c.phan_tram_phi_huy_muon')->first();
        if (! $policy) {
            return 0;
        }
        $query = DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('d.phieu_dat_phong_id', $bookingId)->where('n.trang_thai', 'da_giu_cho');
        if ($detailId) {
            $query->where('d.id', $detailId);
        }
        $start = (clone $query)->min('d.ngay_nhan_phong');
        if (! $start) {
            return 0;
        }
        $cutoff = CarbonImmutable::parse($start.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')
            ->subHours((int) $policy->so_gio_huy_mien_phi_truoc_khi_nhan);
        if ($at->lessThan($cutoff)) {
            return 0;
        }
        $total = (int) $query->selectRaw('SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai) AS tong')->value('tong');

        return (int) round($total * (float) $policy->phan_tram_phi_huy_muon / 100);
    }

    public function gui(int $bookingId, int $ownerId, array $data): int
    {
        return DB::transaction(function () use ($bookingId, $ownerId, $data) {
            $booking = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
                ->where('p.id', $bookingId)->select('p.id', 'p.trang_thai', 'k.nguoi_dung_id')->lockForUpdate()->first();
            abort_unless($booking && (int) $booking->nguoi_dung_id === $ownerId, 404);
            if ($booking->trang_thai !== 'da_xac_nhan') {
                $this->loi('Chỉ có thể gửi yêu cầu cho phiếu đã xác nhận và chưa bắt đầu lưu trú.');
            }
            $detailId = ! empty($data['chi_tiet_dat_phong_id']) ? (int) $data['chi_tiet_dat_phong_id'] : null;
            $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->get();
            if ($detailId && ! $details->contains('id', $detailId)) {
                $this->loi('Phòng được chọn không thuộc phiếu đặt này.');
            }
            $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
            $selected = $detailId ? $details->where('id', $detailId) : $details;
            if ($selected->isEmpty() || $selected->contains(function ($room) use ($now) {
                return CarbonImmutable::parse($room->ngay_nhan_phong.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')->lessThanOrEqualTo($now);
            })) {
                $this->loi('Đã đến giờ nhận phòng hoặc phòng không còn hợp lệ.');
            }
            if ($detailId && ! DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_giu_cho')->exists()) {
                $this->loi('Phòng này không còn đêm đang giữ chỗ.');
            }
            if (DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $bookingId)
                ->where('trang_thai', 'cho_xu_ly')->exists()) {
                $this->loi('Phiếu đang có yêu cầu chờ xử lý. Vui lòng đợi kết quả trước khi gửi thêm.');
            }
            if ($data['loai'] === 'doi_ngay') {
                $start = CarbonImmutable::parse($data['ngay_nhan_de_nghi'], 'Asia/Ho_Chi_Minh');
                $end = CarbonImmutable::parse($data['ngay_tra_de_nghi'], 'Asia/Ho_Chi_Minh');
                if ($start->lessThan($now->startOfDay()) || $end->lessThanOrEqualTo($start)) {
                    $this->loi('Ngày đề nghị phải từ hôm nay và ngày trả phải sau ngày nhận.');
                }
            }
            $fee = $data['loai'] === 'huy' ? $this->phiHuy($bookingId, $detailId, $now) : 0;
            $id = DB::table('yeu_cau_doi_huy')->insertGetId([
                'phieu_dat_phong_id' => $bookingId, 'chi_tiet_dat_phong_id' => $detailId,
                'loai' => $data['loai'], 'ngay_nhan_de_nghi' => $data['loai'] === 'doi_ngay' ? $data['ngay_nhan_de_nghi'] : null,
                'ngay_tra_de_nghi' => $data['loai'] === 'doi_ngay' ? $data['ngay_tra_de_nghi'] : null,
                'ly_do' => $data['ly_do'], 'trang_thai' => 'cho_xu_ly',
            ]);
            $this->audit->ghi('gui_yeu_cau_doi_huy', 'yeu_cau_doi_huy', $id, $ownerId, [],
                ['loai' => $data['loai'], 'chi_tiet_dat_phong_id' => $detailId,
                    'phi_huy_uoc_tinh' => $fee, 'thoi_diem_uoc_tinh' => $now->toIso8601String()], $bookingId);

            return $id;
        }, 3);
    }
}
