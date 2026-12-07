<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class XuLyHuyDon
{
    public function __construct(private GiaoDichTonPhong $transaction, private NhatKyThaoTac $audit) {}

    private function loi(string $message): never
    {
        throw ValidationException::withMessages(['yeu_cau' => $message]);
    }

    private function daThu(int $bookingId): int
    {
        return (int) DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
            ->where('trang_thai', 'thanh_cong')
            ->selectRaw("COALESCE(SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END), 0) as tong")
            ->value('tong');
    }

    public function xuLy(int $requestId, int $actorId, string $decision, ?string $reason = null): void
    {
        $initial = DB::table('yeu_cau_doi_huy')->find($requestId);
        abort_unless($initial && $initial->loai === 'huy', 404);
        $typeIds = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $initial->phieu_dat_phong_id)
            ->distinct()->pluck('loai_phong_id')->all();
        $this->transaction->chay($typeIds, function () use ($requestId, $actorId, $decision, $reason) {
            $request = DB::table('yeu_cau_doi_huy')->where('id', $requestId)->lockForUpdate()->firstOrFail();
            if ($request->trang_thai !== 'cho_xu_ly') {
                return;
            }
            $booking = DB::table('phieu_dat_phong')->where('id', $request->phieu_dat_phong_id)->lockForUpdate()->firstOrFail();
            if ($decision === 'tu_choi') {
                if (! $reason) {
                    $this->loi('Vui lòng nhập lý do từ chối.');
                }
                DB::table('yeu_cau_doi_huy')->where('id', $requestId)->update(['trang_thai' => 'tu_choi',
                    'nguoi_xu_ly_id' => $actorId, 'thoi_diem_xu_ly' => now('UTC')]);
                $this->audit->ghi('tu_choi_huy', 'yeu_cau_doi_huy', $requestId, $actorId, [], ['ly_do' => $reason], $booking->id);

                return;
            }
            if ($booking->trang_thai !== 'da_xac_nhan') {
                $this->loi('Đơn đã nhận phòng hoặc không còn ở trạng thái có thể hủy.');
            }
            $selected = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)
                ->when($request->chi_tiet_dat_phong_id, fn ($q) => $q->where('id', $request->chi_tiet_dat_phong_id))
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as n')
                    ->whereColumn('n.chi_tiet_dat_phong_id', 'chi_tiet_dat_phong.id')->where('n.trang_thai', 'da_giu_cho'))->get();
            if ($selected->isEmpty()) {
                $this->loi('Phòng cần hủy không còn hợp lệ.');
            }
            $audit = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
                ->where('doi_tuong_id', $requestId)->where('hanh_dong', 'gui_yeu_cau_doi_huy')->first();
            $saved = $audit ? json_decode($audit->noi_dung_thay_doi, true) : [];
            $submittedAt = CarbonImmutable::parse($saved['sau']['thoi_diem_uoc_tinh'] ?? $request->thoi_diem_tao, 'UTC');
            foreach ($selected as $detail) {
                $checkin = CarbonImmutable::parse($detail->ngay_nhan_phong.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh');
                if ($checkin->lessThanOrEqualTo($submittedAt) || $detail->thoi_diem_nhan_phong) {
                    $this->loi('Yêu cầu được gửi sau giờ nhận hoặc phòng đã nhận khách.');
                }
            }
            $fee = (int) ($saved['sau']['phi_huy_uoc_tinh'] ?? app(GuiYeuCauDoiHuy::class)->phiHuy($booking->id, $request->chi_tiet_dat_phong_id, $submittedAt));
            $ids = $selected->pluck('id');
            $nights = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $ids)->where('trang_thai', 'da_giu_cho')->get();
            if ($nights->isEmpty()) {
                $this->loi('Không còn đêm giữ chỗ để hủy.');
            }
            DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
            $pendingServices = DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $ids)
                ->where('trang_thai', 'da_yeu_cau')->pluck('id');
            DB::table('phieu_dich_vu')->whereIn('id', $pendingServices)->update(['trang_thai' => 'da_huy']);
            $remaining = DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
                ->where('d.phieu_dat_phong_id', $booking->id)->where('n.trang_thai', 'da_giu_cho')->exists();
            if (! $remaining) {
                DB::table('phieu_dat_phong')->where('id', $booking->id)->update(['trang_thai' => 'da_huy']);
            }
            DB::table('yeu_cau_doi_huy')->where('id', $requestId)->update(['trang_thai' => 'da_duyet',
                'nguoi_xu_ly_id' => $actorId, 'thoi_diem_xu_ly' => now('UTC')]);
            $paid = $this->daThu($booking->id);
            $previousFees = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking->id)
                ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den'])->get(['noi_dung_thay_doi'])
                ->sum(fn ($row) => (int) (json_decode($row->noi_dung_thay_doi, true)['sau']['phi_da_chot'] ?? 0));
            $remainingPrice = (int) DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
                ->where('d.phieu_dat_phong_id', $booking->id)->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])
                ->selectRaw('COALESCE(SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai), 0) as tong')
                ->value('tong');
            $this->audit->ghi('duyet_huy', 'yeu_cau_doi_huy', $requestId, $actorId,
                ['dem' => $nights->toArray(), 'trang_thai_don' => $booking->trang_thai],
                ['phi_da_chot' => $fee, 'da_thu_rong' => $paid, 'tien_phong_con_lai' => $remainingPrice,
                    'dich_vu_cho_da_huy' => $pendingServices->all(),
                    'can_hoan' => max(0, $paid - $previousFees - $fee - $remainingPrice),
                    'thoi_diem_yeu_cau' => $saved['sau']['thoi_diem_uoc_tinh'] ?? null,
                    'huy_ca_don' => ! $remaining], $booking->id);
            if (! $remaining) {
                app(EmailDatPhong::class)->ghiChoGui($booking->id, 'huy');
            }
        });
    }

    public function khongDen(int $bookingId, int $actorId): void
    {
        $types = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->distinct()->pluck('loai_phong_id')->all();
        abort_if($types === [], 404);
        $this->transaction->chay($types, function () use ($bookingId, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            if ($booking->trang_thai === 'khong_den') {
                return;
            }
            if ($booking->trang_thai !== 'da_xac_nhan') {
                $this->loi('Chỉ đánh dấu không đến cho đơn đã xác nhận và chưa nhận phòng.');
            }
            if (DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $bookingId)
                ->where('trang_thai', 'cho_xu_ly')->exists()) {
                $this->loi('Đơn còn yêu cầu đổi hoặc hủy chờ xử lý. Vui lòng xử lý yêu cầu trước khi đánh dấu không đến.');
            }
            $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as n')
                    ->whereColumn('n.chi_tiet_dat_phong_id', 'chi_tiet_dat_phong.id')->where('n.trang_thai', 'da_giu_cho'))->get();
            if ($details->isEmpty()) {
                $this->loi('Đơn không còn phòng giữ chỗ.');
            }
            if ($details->contains(fn ($detail) => $detail->thoi_diem_nhan_phong !== null)) {
                $this->loi('Đã có phòng nhận khách.');
            }
            $latest = $details->max('ngay_nhan_phong');
            $cutoff = CarbonImmutable::parse($latest.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')
                ->addHours((int) config('khach_san.so_gio_cho_khong_den'));
            if (CarbonImmutable::now('Asia/Ho_Chi_Minh')->lessThan($cutoff)) {
                $this->loi('Chưa qua mốc xác định khách không đến.');
            }
            $nights = DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
                ->where('d.phieu_dat_phong_id', $bookingId)->where('n.trang_thai', 'da_giu_cho')
                ->get(['n.id', 'n.gia_goc', 'n.tien_giam_theo_hang', 'n.tien_giam_khuyen_mai']);
            if ($nights->isEmpty()) {
                $this->loi('Đơn không còn đêm giữ chỗ.');
            }
            $fee = $nights->sum(fn ($night) => (int) $night->gia_goc - (int) $night->tien_giam_theo_hang - (int) $night->tien_giam_khuyen_mai);
            DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
            $pendingServices = DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))
                ->where('trang_thai', 'da_yeu_cau')->pluck('id');
            DB::table('phieu_dich_vu')->whereIn('id', $pendingServices)->update(['trang_thai' => 'da_huy']);
            DB::table('phieu_dat_phong')->where('id', $bookingId)->update(['trang_thai' => 'khong_den']);
            $this->audit->ghi('danh_dau_khong_den', 'phieu_dat_phong', $bookingId, $actorId,
                ['trang_thai' => 'da_xac_nhan'], ['phi_da_chot' => $fee, 'da_thu_rong' => $this->daThu($bookingId),
                    'can_hoan' => max(0, $this->daThu($bookingId) - $fee), 'moc_khong_den' => $cutoff->toIso8601String(),
                    'dich_vu_cho_da_huy' => $pendingServices->all()], $bookingId);
        });
    }
}
