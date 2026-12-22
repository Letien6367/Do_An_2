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
            $this->xuLyTrongGiaoDich($requestId, $actorId, $decision, $reason);
        });
    }

    public function quyetDinh(int $bookingId, int $actorId, string $action, ?string $reason, ?int $detailId = null): void
    {
        $types = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->distinct()->pluck('loai_phong_id')->all();
        abort_if($types === [], 404);
        $this->transaction->chay($types, function () use ($bookingId, $actorId, $action, $reason, $detailId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            if ($detailId !== null && (! in_array($action, ['huy_tu_khach_san', 'huy_theo_khach'], true)
                || ! DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->exists())) {
                $this->loi('Phòng hoặc thao tác không phù hợp với đơn.');
            }
            if ($action === 'rut_yeu_cau') {
                abort_unless(DB::table('khach_hang')->where('id', $booking->khach_hang_id)
                    ->where('nguoi_dung_id', $actorId)->lockForUpdate()->first(), 404);
            }
            if ($action === 'rut_yeu_cau' && ($booking->trang_thai !== 'cho_xac_nhan'
                || $booking->kenh_dat !== 'truc_tuyen' || DB::table('giao_dich_thanh_toan')
                    ->where('phieu_dat_phong_id', $bookingId)->where('loai', '!=', 'hoan_tien')->where('trang_thai', 'thanh_cong')->exists())) {
                $this->loi('Chỉ rút được đơn online chưa thu tiền và còn chờ xác nhận.');
            }
            if ($action === 'xac_nhan') {
                if ($booking->trang_thai !== 'cho_xac_nhan') {
                    $this->loi('Chỉ có thể xác nhận đơn đang chờ xác nhận.');
                }
                if (DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)
                    ->where('ngay_tra_phong', '<=', now('Asia/Ho_Chi_Minh')->toDateString())->exists()) {
                    $this->loi('Kỳ lưu trú đã hết. Vui lòng từ chối đơn thay vì xác nhận.');
                }
                DB::table('phieu_dat_phong')->where('id', $bookingId)->update(['trang_thai' => 'da_xac_nhan']);
                $this->audit->ghi('xac_nhan_don', 'phieu_dat_phong', $bookingId, $actorId, [], ['trang_thai' => 'da_xac_nhan'], $bookingId);
                app(EmailDatPhong::class)->ghiChoGui($bookingId, 'xac_nhan');

                return;
            }
            $refusing = in_array($action, ['tu_choi', 'rut_yeu_cau'], true);
            $valid = $refusing ? in_array($booking->trang_thai, ['cho_xac_nhan', 'cho_xu_ly'], true) : ($booking->trang_thai === 'da_xac_nhan' || ($detailId && $booking->trang_thai === 'dang_luu_tru'));
            if (! $valid || DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $bookingId)->where('trang_thai', 'cho_xu_ly')->exists()) {
                $this->loi('Kiểm tra trạng thái đơn và xử lý yêu cầu đổi/hủy đang chờ trước.');
            }
            $id = DB::table('yeu_cau_doi_huy')->insertGetId([
                'phieu_dat_phong_id' => $bookingId, 'chi_tiet_dat_phong_id' => $detailId, 'loai' => 'huy', 'ly_do' => $reason, 'trang_thai' => 'cho_xu_ly',
            ]);
            $this->audit->ghi($action, 'phieu_dat_phong', $bookingId, $actorId, ['trang_thai' => $booking->trang_thai], ['ly_do' => $reason], $bookingId);
            $this->xuLyTrongGiaoDich($id, $actorId, 'duyet', null, $action);
        });
    }

    private function xuLyTrongGiaoDich(int $requestId, int $actorId, string $decision, ?string $reason, ?string $staffAction = null): void
    {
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
        if ($booking->trang_thai !== 'da_xac_nhan' && ! in_array($staffAction, ['tu_choi', 'rut_yeu_cau'], true)
            && ! ($booking->trang_thai === 'dang_luu_tru' && $request->chi_tiet_dat_phong_id)) {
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
            if (($staffAction === null && $checkin->lessThanOrEqualTo($submittedAt)) || $detail->thoi_diem_nhan_phong) {
                $this->loi('Yêu cầu được gửi sau giờ nhận hoặc phòng đã nhận khách.');
            }
        }
        $fee = in_array($staffAction, ['tu_choi', 'huy_tu_khach_san', 'rut_yeu_cau'], true) ? 0 : (int) ($saved['sau']['phi_huy_uoc_tinh'] ?? app(GuiYeuCauDoiHuy::class)->phiHuy($booking->id, $request->chi_tiet_dat_phong_id, $submittedAt));
        $ids = $selected->pluck('id');
        $nights = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $ids)->where('trang_thai', 'da_giu_cho')->get();
        if ($nights->isEmpty()) {
            $this->loi('Không còn đêm giữ chỗ để hủy.');
        }
        DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
        $pendingServices = DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $ids)
            ->where('trang_thai', 'da_yeu_cau')->pluck('id');
        DB::table('phieu_dich_vu')->whereIn('id', $pendingServices)->update(['trang_thai' => 'da_huy']);
        $finalStatus = $this->capNhatSauGiaiPhong($booking, 'da_huy', $actorId);
        DB::table('yeu_cau_doi_huy')->where('id', $requestId)->update(['trang_thai' => 'da_duyet',
            'nguoi_xu_ly_id' => $actorId, 'thoi_diem_xu_ly' => now('UTC')]);
        [$paid, $remainingPrice, $refundDue] = $this->doiSoatSauGiaiPhong($booking, $fee);
        $this->audit->ghi('duyet_huy', 'yeu_cau_doi_huy', $requestId, $actorId,
            ['dem' => $nights->toArray(), 'trang_thai_don' => $booking->trang_thai],
            ['phi_da_chot' => $fee, 'da_thu_rong' => $paid, 'tien_phong_con_lai' => $remainingPrice,
                'dich_vu_cho_da_huy' => $pendingServices->all(),
                'can_hoan' => $refundDue,
                'thoi_diem_yeu_cau' => $saved['sau']['thoi_diem_uoc_tinh'] ?? null,
                'huy_ca_don' => $finalStatus === 'da_huy'], $booking->id);
        if ($finalStatus === 'da_huy') {
            app(EmailDatPhong::class)->ghiChoGui($booking->id, 'huy');
        }
    }

    private function doiSoatSauGiaiPhong(object $booking, int $fee, ?int $previousFees = null): array
    {
        $paid = $this->daThu($booking->id);
        $previousFees ??= PhiHuyVaKhongDen::daChot($booking->id)->sum('phi_da_chot');
        $remainingPrice = (int) DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('d.phieu_dat_phong_id', $booking->id)->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])
            ->selectRaw('COALESCE(SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai), 0) as tong')
            ->value('tong');
        $served = (int) DB::table('phieu_dich_vu as s')->join('chi_tiet_dat_phong as d', 'd.id', '=', 's.chi_tiet_dat_phong_id')
            ->where('d.phieu_dat_phong_id', $booking->id)->where('s.trang_thai', 'da_phuc_vu')
            ->selectRaw('COALESCE(SUM(s.so_luong * s.don_gia), 0) as tong')->value('tong');
        $invoiceId = DB::table('hoa_don')->where('phieu_dat_phong_id', $booking->id)->value('id');
        $owed = $invoiceId ? (int) DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoiceId)
            ->selectRaw('COALESCE(SUM(so_luong * don_gia - tien_giam), 0) as tong')->value('tong')
            : $previousFees + $fee + $remainingPrice + $served;
        $refundDue = max(0, $paid - $owed);
        $queued = $refundDue > 0 ? $this->choDoiSoatHoanCong($booking->id, $refundDue) : 0;

        return [$paid, $remainingPrice, $refundDue, $queued];
    }

    private function capNhatSauGiaiPhong(object $booking, string $etatCuoi, int $actorId): string
    {
        $remaining = DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->where('d.phieu_dat_phong_id', $booking->id)->where('n.trang_thai', 'da_giu_cho')->exists();
        if ($remaining) {
            return $booking->trang_thai;
        }
        $status = $booking->trang_thai === 'dang_luu_tru' ? 'da_hoan_tat' : $etatCuoi;
        DB::table('phieu_dat_phong')->where('id', $booking->id)->update(['trang_thai' => $status]);
        if ($status === 'da_hoan_tat') {
            app(TichLuyThanhVien::class)->capNhat($booking->khach_hang_id, $actorId);
        }

        return $status;
    }

    public function boSungDoiSoat(int $bookingId, int $actorId): void
    {
        DB::transaction(function () use ($bookingId, $actorId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            $released = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $bookingId)
                ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den'])->exists();
            if (! $released) {
                $this->loi('Đơn chưa có quyết định hủy hoặc không đến để đối soát.');
            }
            [, , , $queued] = $this->doiSoatSauGiaiPhong($booking, 0);
            if ($queued > 0) {
                $this->audit->ghi('bo_sung_doi_soat_hoan', 'phieu_dat_phong', $bookingId, $actorId, [],
                    ['so_tien' => $queued], $bookingId);
            }
        }, 3);
    }

    private function choDoiSoatHoanCong(int $bookingId, int $refundDue): int
    {
        $payments = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId);
        $reserved = (clone $payments)->where('loai', 'hoan_tien')->where('trang_thai', 'cho_xu_ly')->sum('so_tien');
        $available = max(0, $refundDue - (int) $reserved);
        $initial = $available;
        $deposits = (clone $payments)->where('phuong_thuc', 'cong_thanh_toan')->where('loai', 'dat_coc')
            ->where('trang_thai', 'thanh_cong')->orderBy('id')->get();
        foreach ($deposits as $deposit) {
            $used = (clone $payments)->where('giao_dich_goc_id', $deposit->id)
                ->whereIn('trang_thai', ['cho_xu_ly', 'thanh_cong'])->sum('so_tien');
            $amount = min($available, (int) $deposit->so_tien - (int) $used);
            if ($amount > 0) {
                DB::table('giao_dich_thanh_toan')->insert([
                    'phieu_dat_phong_id' => $bookingId, 'ma_yeu_cau_giao_dich' => 'R'.bin2hex(random_bytes(15)),
                    'loai' => 'hoan_tien', 'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => $deposit->nha_cung_cap,
                    'giao_dich_goc_id' => $deposit->id, 'so_tien' => $amount, 'trang_thai' => 'cho_xu_ly',
                ]);
                $available -= $amount;
            }
        }
        return $initial - $available;
    }

    public function khongDen(int $bookingId, int $actorId, ?int $detailId = null): void
    {
        $types = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->distinct()->pluck('loai_phong_id')->all();
        abort_if($types === [], 404);
        $this->transaction->chay($types, function () use ($bookingId, $actorId, $detailId) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->firstOrFail();
            if ($booking->trang_thai === 'khong_den') {
                return;
            }
            if ($booking->trang_thai !== 'da_xac_nhan' && ! ($detailId && $booking->trang_thai === 'dang_luu_tru')) {
                $this->loi('Chỉ đánh dấu không đến cho đơn đã xác nhận và chưa nhận phòng.');
            }
            if (DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $bookingId)
                ->where('trang_thai', 'cho_xu_ly')->exists()) {
                $this->loi('Đơn còn yêu cầu đổi hoặc hủy chờ xử lý. Vui lòng xử lý yêu cầu trước khi đánh dấu không đến.');
            }
            $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)
                ->when($detailId !== null, fn ($q) => $q->where('id', $detailId))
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
                ->whereIn('d.id', $details->pluck('id'))->where('n.trang_thai', 'da_giu_cho')
                ->get(['n.id', 'n.gia_goc', 'n.tien_giam_theo_hang', 'n.tien_giam_khuyen_mai']);
            if ($nights->isEmpty()) {
                $this->loi('Đơn không còn đêm giữ chỗ.');
            }
            $roomPrice = $nights->sum(fn ($night) => (int) $night->gia_goc - (int) $night->tien_giam_theo_hang - (int) $night->tien_giam_khuyen_mai);
            $previousFees = PhiHuyVaKhongDen::daChot($bookingId)->sum('phi_da_chot');
            $fee = min($roomPrice, PhiHuyVaKhongDen::duKienKhongDen($bookingId, $previousFees)->only($details->pluck('id'))->sum());
            DB::table('dem_luu_tru')->whereIn('id', $nights->pluck('id'))->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
            $pendingServices = DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))
                ->where('trang_thai', 'da_yeu_cau')->pluck('id');
            DB::table('phieu_dich_vu')->whereIn('id', $pendingServices)->update(['trang_thai' => 'da_huy']);
            $finalStatus = $this->capNhatSauGiaiPhong($booking, 'khong_den', $actorId);
            [$paid, , $refundDue] = $this->doiSoatSauGiaiPhong($booking, $fee, $previousFees);
            $this->audit->ghi('danh_dau_khong_den', 'phieu_dat_phong', $bookingId, $actorId,
                ['trang_thai' => $booking->trang_thai], ['chi_tiet_id' => $detailId, 'trang_thai' => $finalStatus, 'phi_da_chot' => $fee, 'da_thu_rong' => $paid,
                    'tien_phong_giai_phong' => $roomPrice, 'can_hoan' => $refundDue, 'moc_khong_den' => $cutoff->toIso8601String(),
                    'dich_vu_cho_da_huy' => $pendingServices->all()], $bookingId);
        });
    }
}
