<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SoThuTaiQuay
{
    public function __construct(private NhatKyThaoTac $nhatKy) {}

    private function loi(string $message): never
    {
        throw ValidationException::withMessages(['giao_dich' => $message]);
    }

    public function tongHop(int $bookingId): array
    {
        $rows = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
            ->orderBy('id')->get();
        $thu = $hoan = 0;
        foreach ($rows as $row) {
            if ($row->trang_thai !== 'thanh_cong') {
                continue;
            }
            if ($row->loai === 'hoan_tien') {
                $hoan += (int) $row->so_tien;
            } else {
                $thu += (int) $row->so_tien;
            }
        }

        return ['thu' => $thu, 'hoan' => $hoan, 'thu_rong' => $thu - $hoan, 'giao_dich' => $rows];
    }

    public function thu(int $bookingId, array $data, int $actorId): int
    {
        if ((int) $data['so_tien'] <= 0) {
            $this->loi('Số tiền thu phải lớn hơn 0.');
        }

        try {
            return DB::transaction(function () use ($bookingId, $data, $actorId) {
                $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->first();
                if (! $booking) {
                    $this->loi('Không tìm thấy phiếu đặt phòng.');
                }
                $old = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', $data['ma_yeu_cau_giao_dich'])->first();
                if ($old) {
                    if ((int) $old->phieu_dat_phong_id !== $bookingId || $old->loai !== $data['loai']
                        || $old->phuong_thuc !== $data['phuong_thuc'] || (int) $old->so_tien !== (int) $data['so_tien']
                        || $old->ma_tham_chieu !== $data['ma_tham_chieu'] || $old->trang_thai !== 'thanh_cong') {
                        $this->loi('Mã yêu cầu đã được dùng với nội dung khác.');
                    }

                    return $old->id;
                }
                if (in_array($booking->trang_thai, ['cho_xu_ly', 'cho_xac_nhan', 'het_han'], true)) {
                    $this->loi('Phiếu này không nhận thu tại quầy ở trạng thái hiện tại.');
                }
                $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $bookingId)->first();
                if ($invoice || in_array($booking->trang_thai, ['da_huy', 'khong_den', 'da_hoan_tat'], true)) {
                    if (! $invoice || $data['loai'] !== 'thanh_toan') {
                        $this->loi('Vui lòng lập hóa đơn và chọn thanh toán phần còn thiếu.');
                    }
                    $total = (int) DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)
                        ->selectRaw('COALESCE(SUM(so_luong * don_gia - tien_giam), 0) as tong')->value('tong');
                    $due = $total - $this->tongHop($bookingId)['thu_rong'];
                    if ((int) $data['so_tien'] > $due) {
                        $this->loi('Số tiền thu vượt khoản còn thiếu trên hóa đơn.');
                    }
                }
                $provider = $data['phuong_thuc'] === 'tien_mat' ? 'bien_nhan_tien_mat' : 'ngan_hang_tai_quay';
                if (DB::table('giao_dich_thanh_toan')->where('nha_cung_cap', $provider)
                    ->where('ma_tham_chieu', $data['ma_tham_chieu'])->exists()) {
                    $this->loi('Mã chứng từ đã được ghi nhận.');
                }
                $id = DB::table('giao_dich_thanh_toan')->insertGetId([
                    'phieu_dat_phong_id' => $bookingId, 'ma_yeu_cau_giao_dich' => $data['ma_yeu_cau_giao_dich'],
                    'loai' => $data['loai'], 'phuong_thuc' => $data['phuong_thuc'], 'nha_cung_cap' => $provider,
                    'ma_tham_chieu' => $data['ma_tham_chieu'], 'so_tien' => $data['so_tien'],
                    'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now('UTC'), 'nguoi_ghi_nhan_id' => $actorId,
                ]);
                $this->nhatKy->ghi('thu_tien_tai_quay', 'giao_dich_thanh_toan', $id, $actorId, [],
                    ['loai' => $data['loai'], 'phuong_thuc' => $data['phuong_thuc'], 'so_tien' => $data['so_tien'],
                        'ma_tham_chieu' => $data['ma_tham_chieu']], $bookingId);

                return $id;
            }, 3);
        } catch (QueryException $e) {
            $this->trungKhoa($e);
        }
    }

    public function deNghiHoan(int $bookingId, int $originalId, array $data, int $actorId): int
    {
        try {
            return DB::transaction(function () use ($bookingId, $originalId, $data, $actorId) {
                DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->first()
                    ?? $this->loi('Không tìm thấy phiếu đặt phòng.');
                $original = DB::table('giao_dich_thanh_toan')->where('id', $originalId)->lockForUpdate()->first();
                if (! $original || (int) $original->phieu_dat_phong_id !== $bookingId
                    || $original->loai === 'hoan_tien' || $original->trang_thai !== 'thanh_cong'
                    || $original->phuong_thuc === 'cong_thanh_toan') {
                    $this->loi('Khoản thu gốc không hợp lệ cho hoàn tại quầy.');
                }
                $old = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', $data['ma_yeu_cau_giao_dich'])->first();
                if ($old) {
                    $audit = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'giao_dich_thanh_toan')
                        ->where('doi_tuong_id', $old->id)->where('hanh_dong', 'de_nghi_hoan_tien')->first();
                    $oldReason = $audit ? (json_decode($audit->noi_dung_thay_doi, true)['sau']['ly_do'] ?? null) : null;
                    if ((int) $old->phieu_dat_phong_id !== $bookingId || (int) $old->giao_dich_goc_id !== $originalId
                        || (int) $old->so_tien !== (int) $data['so_tien'] || $old->phuong_thuc !== $original->phuong_thuc
                        || $old->trang_thai === 'that_bai' || $oldReason !== $data['ly_do']) {
                        $this->loi('Mã yêu cầu đã được dùng với nội dung khác.');
                    }

                    return $old->id;
                }
                $reserved = (int) DB::table('giao_dich_thanh_toan')->where('giao_dich_goc_id', $originalId)
                    ->whereIn('trang_thai', ['cho_xu_ly', 'thanh_cong'])->sum('so_tien');
                if ((int) $data['so_tien'] <= 0 || $reserved + (int) $data['so_tien'] > (int) $original->so_tien) {
                    $this->loi('Tổng số tiền hoàn vượt khoản thu gốc.');
                }
                $id = DB::table('giao_dich_thanh_toan')->insertGetId([
                    'phieu_dat_phong_id' => $bookingId, 'ma_yeu_cau_giao_dich' => $data['ma_yeu_cau_giao_dich'],
                    'loai' => 'hoan_tien', 'phuong_thuc' => $original->phuong_thuc,
                    'giao_dich_goc_id' => $originalId, 'so_tien' => $data['so_tien'], 'trang_thai' => 'cho_xu_ly',
                    'nguoi_ghi_nhan_id' => $actorId,
                ]);
                $this->nhatKy->ghi('de_nghi_hoan_tien', 'giao_dich_thanh_toan', $id, $actorId, [],
                    ['giao_dich_goc_id' => $originalId, 'so_tien' => $data['so_tien'], 'ly_do' => $data['ly_do']], $bookingId);

                return $id;
            }, 3);
        } catch (QueryException $e) {
            $this->trungKhoa($e);
        }
    }

    public function xuLyHoan(int $bookingId, int $refundId, array $data, int $actorId): void
    {
        try {
            DB::transaction(function () use ($bookingId, $refundId, $data, $actorId) {
                DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->first()
                    ?? $this->loi('Không tìm thấy phiếu đặt phòng.');
                $refund = DB::table('giao_dich_thanh_toan')->where('id', $refundId)->first();
                if (! $refund || (int) $refund->phieu_dat_phong_id !== $bookingId || $refund->loai !== 'hoan_tien') {
                    $this->loi('Yêu cầu hoàn không thuộc phiếu này.');
                }
                $original = DB::table('giao_dich_thanh_toan')->where('id', $refund->giao_dich_goc_id)->lockForUpdate()->first();
                $refund = DB::table('giao_dich_thanh_toan')->where('id', $refundId)->lockForUpdate()->first();
                if (! $original || (int) $original->phieu_dat_phong_id !== $bookingId
                    || $original->trang_thai !== 'thanh_cong' || $original->phuong_thuc !== $refund->phuong_thuc
                    || $refund->trang_thai !== 'cho_xu_ly') {
                    $this->loi('Yêu cầu hoàn đã xử lý hoặc khoản thu gốc không hợp lệ.');
                }
                $approve = $data['quyet_dinh'] === 'duyet';
                $provider = match ($refund->phuong_thuc) {
                    'tien_mat' => 'bien_nhan_hoan_tien_mat',
                    'cong_thanh_toan' => $original->nha_cung_cap ?: 'VNPAY',
                    default => 'ngan_hang_hoan_tien',
                };
                if ($approve && DB::table('giao_dich_thanh_toan')->where('nha_cung_cap', $provider)
                    ->where('ma_tham_chieu', $data['ma_tham_chieu'])->exists()) {
                    $this->loi('Mã chứng từ hoàn đã được ghi nhận.');
                }
                DB::table('giao_dich_thanh_toan')->where('id', $refundId)->update([
                    'trang_thai' => $approve ? 'thanh_cong' : 'that_bai',
                    'nha_cung_cap' => $approve ? $provider : null,
                    'ma_tham_chieu' => $approve ? $data['ma_tham_chieu'] : null,
                    'thoi_diem_thanh_toan' => $approve ? now('UTC') : null,
                    'nguoi_ghi_nhan_id' => $actorId,
                ]);
                $this->nhatKy->ghi($approve ? 'duyet_hoan_tien' : 'tu_choi_hoan_tien',
                    'giao_dich_thanh_toan', $refundId, $actorId, ['trang_thai' => 'cho_xu_ly'],
                    ['trang_thai' => $approve ? 'thanh_cong' : 'that_bai', 'so_tien' => $refund->so_tien,
                        'ma_tham_chieu' => $approve ? $data['ma_tham_chieu'] : null, 'ghi_chu' => $data['ghi_chu']], $bookingId);
            }, 3);
        } catch (QueryException $e) {
            $this->trungKhoa($e);
        }
    }

    private function trungKhoa(QueryException $error): never
    {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            $this->loi('Mã yêu cầu hoặc chứng từ đã được ghi nhận cho giao dịch khác.');
        }

        throw $error;
    }
}
