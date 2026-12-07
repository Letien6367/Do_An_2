<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class XuLyDoiNgay
{
    public function __construct(private GiaoDichTonPhong $transaction, private TonPhong $inventory, private NhatKyThaoTac $audit) {}

    private function loi(string $message): never
    {
        throw ValidationException::withMessages(['yeu_cau' => $message]);
    }

    private function selected(object $request)
    {
        $query = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $request->phieu_dat_phong_id);
        if ($request->chi_tiet_dat_phong_id) {
            $query->where('id', $request->chi_tiet_dat_phong_id);
        }

        return $query->orderBy('id')->get();
    }

    public function baoGia(int $requestId): array
    {
        $request = DB::table('yeu_cau_doi_huy')->where('id', $requestId)->where('loai', 'doi_ngay')->firstOrFail();
        $booking = DB::table('phieu_dat_phong')->find($request->phieu_dat_phong_id);
        $details = $this->selected($request);
        if (! $booking || $details->isEmpty()) {
            $this->loi('Phiếu đặt hoặc phòng không còn hợp lệ.');
        }
        $old = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))
            ->where('trang_thai', 'da_giu_cho')
            ->get()->groupBy('chi_tiet_dat_phong_id');
        $start = CarbonImmutable::parse($request->ngay_nhan_de_nghi);
        $end = CarbonImmutable::parse($request->ngay_tra_de_nghi);
        if ($start->diffInDays($end) > 365) {
            $this->loi('Kỳ nghỉ tối đa 365 đêm.');
        }
        $typeIds = $details->pluck('loai_phong_id')->unique();
        $types = DB::table('loai_phong')->whereIn('id', $typeIds)->get()->keyBy('id');
        $dayPrices = DB::table('gia_phong_theo_ngay')->whereIn('loai_phong_id', $typeIds)
            ->where('ngay_luu_tru', '>=', $request->ngay_nhan_de_nghi)
            ->where('ngay_luu_tru', '<', $request->ngay_tra_de_nghi)->get()->groupBy('loai_phong_id');
        $tierRate = (int) round((float) $booking->phan_tram_giam_theo_hang_khi_dat * 100);
        $couponRate = (int) round((float) $booking->phan_tram_khuyen_mai_khi_dat * 100);
        $rows = [];
        $before = 0;
        $after = 0;
        foreach ($details as $detail) {
            $saved = ($old[$detail->id] ?? collect())->keyBy('ngay_luu_tru');
            if ($saved->count() !== (int) CarbonImmutable::parse($detail->ngay_nhan_phong)->diffInDays(CarbonImmutable::parse($detail->ngay_tra_phong))) {
                $this->loi('Phòng không còn lịch giữ chỗ đầy đủ để đổi ngày.');
            }
            $previous = $saved->sum(fn ($night) => (int) $night->gia_goc - (int) $night->tien_giam_theo_hang - (int) $night->tien_giam_khuyen_mai);
            $before += $previous;
            $nights = [];
            for ($day = $start; $day->lt($end); $day = $day->addDay()) {
                $date = $day->toDateString();
                if (isset($saved[$date])) {
                    $night = $saved[$date];
                    $base = (int) $night->gia_goc;
                    $tier = (int) $night->tien_giam_theo_hang;
                    $coupon = (int) $night->tien_giam_khuyen_mai;
                } else {
                    $base = (int) (($dayPrices[$detail->loai_phong_id] ?? collect())->firstWhere('ngay_luu_tru', $date)->don_gia ?? $types[$detail->loai_phong_id]->gia_co_ban);
                    $tier = intdiv($base * $tierRate + 5000, 10000);
                    $coupon = intdiv(($base - $tier) * $couponRate + 5000, 10000);
                }
                $after += $base - $tier - $coupon;
                $nights[] = ['ngay' => $date, 'gia_goc' => $base, 'giam_hang' => $tier, 'giam_ma' => $coupon];
            }
            $rows[] = ['id' => $detail->id, 'loai_phong_id' => $detail->loai_phong_id,
                'ngay_cu' => [$detail->ngay_nhan_phong, $detail->ngay_tra_phong], 'dem' => $nights];
        }
        $quote = ['yeu_cau_id' => $requestId, 'ngay_nhan' => $request->ngay_nhan_de_nghi,
            'ngay_tra' => $request->ngay_tra_de_nghi, 'tong_cu' => $before, 'tong_moi' => $after,
            'chenh_lech' => $after - $before, 'phong' => $rows];
        $quote['ma_bao_gia'] = hash('sha256', json_encode($quote, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $quote;
    }

    public function dongY(int $requestId, int $customerUserId, string $hash): void
    {
        DB::transaction(function () use ($requestId, $customerUserId, $hash) {
            $request = DB::table('yeu_cau_doi_huy')->where('id', $requestId)->lockForUpdate()->firstOrFail();
            $owner = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
                ->where('p.id', $request->phieu_dat_phong_id)->value('k.nguoi_dung_id');
            abort_unless((int) $owner === $customerUserId, 404);
            if ($request->loai !== 'doi_ngay' || $request->trang_thai !== 'cho_xu_ly') {
                $this->loi('Yêu cầu đã được xử lý.');
            }
            $quote = $this->baoGia($requestId);
            if (! hash_equals($quote['ma_bao_gia'], $hash)) {
                $this->loi('Báo giá đã thay đổi. Vui lòng xem lại trước khi đồng ý.');
            }
            $this->audit->ghi('dong_y_bao_gia_doi_ngay', 'yeu_cau_doi_huy', $requestId, $customerUserId,
                [], ['ma_bao_gia' => $hash, 'tong_moi' => $quote['tong_moi']], $request->phieu_dat_phong_id);
        }, 3);
    }

    public function xuLy(int $requestId, int $actorId, string $decision, ?string $reason = null): void
    {
        $initial = DB::table('yeu_cau_doi_huy')->find($requestId);
        abort_unless($initial && $initial->loai === 'doi_ngay', 404);
        $details = $this->selected($initial);
        $this->transaction->chay($details->pluck('loai_phong_id')->all(), function () use ($requestId, $actorId, $decision, $reason) {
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
                $this->audit->ghi('tu_choi_doi_ngay', 'yeu_cau_doi_huy', $requestId, $actorId, [], ['ly_do' => $reason], $booking->id);

                return;
            }
            if ($booking->trang_thai !== 'da_xac_nhan') {
                $this->loi('Chỉ đổi lịch cho đơn đã xác nhận và chưa nhận phòng.');
            }
            $today = CarbonImmutable::now('Asia/Ho_Chi_Minh');
            $start = CarbonImmutable::parse($request->ngay_nhan_de_nghi.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh');
            if ($start->lessThanOrEqualTo($today)) {
                $this->loi('Ngày nhận mới đã qua.');
            }
            $selected = $this->selected($request);
            foreach ($selected as $detail) {
                if (CarbonImmutable::parse($detail->ngay_nhan_phong.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')->lessThanOrEqualTo($today)) {
                    $this->loi('Phòng đã đến giờ nhận, không thể đổi lịch.');
                }
            }
            $quote = $this->baoGia($requestId);
            if ($quote['chenh_lech'] !== 0) {
                $consent = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
                    ->where('doi_tuong_id', $requestId)->where('hanh_dong', 'dong_y_bao_gia_doi_ngay')
                    ->orderByDesc('id')->first();
                $saved = $consent ? json_decode($consent->noi_dung_thay_doi, true) : [];
                if (! hash_equals((string) ($saved['sau']['ma_bao_gia'] ?? ''), $quote['ma_bao_gia'])) {
                    $this->loi('Khách chưa đồng ý báo giá mới hoặc báo giá đã thay đổi.');
                }
            }
            $selectedIds = $selected->pluck('id')->all();
            $counts = [];
            foreach ($quote['phong'] as $room) {
                foreach ($room['dem'] as $night) {
                    $counts[$room['loai_phong_id']][$night['ngay']] = ($counts[$room['loai_phong_id']][$night['ngay']] ?? 0) + 1;
                }
            }
            foreach ($counts as $typeId => $days) {
                foreach ($days as $date => $quantity) {
                    $next = CarbonImmutable::parse($date)->addDay()->toDateString();
                    if ($this->inventory->doc((int) $typeId, $date, $next, $selectedIds)['con_ca_ky'] < $quantity) {
                        $this->loi('Không còn đủ phòng cho ngày mới. Phiếu gốc được giữ nguyên.');
                    }
                }
            }
            $before = [];
            foreach ($quote['phong'] as $room) {
                $current = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $room['id'])->get()->keyBy('ngay_luu_tru');
                $before[] = ['chi_tiet_id' => $room['id'], 'ngay_cu' => $room['ngay_cu'], 'dem' => $current->toArray()];
                $newDates = array_column($room['dem'], 'ngay');
                DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $room['id'])->whereNotIn('ngay_luu_tru', $newDates)
                    ->delete();
                foreach ($room['dem'] as $night) {
                    if (isset($current[$night['ngay']])) {
                        if ($current[$night['ngay']]->trang_thai === 'da_tra_cho') {
                            DB::table('dem_luu_tru')->where('id', $current[$night['ngay']]->id)
                                ->update(['trang_thai' => 'da_giu_cho', 'gia_goc' => $night['gia_goc'],
                                    'tien_giam_theo_hang' => $night['giam_hang'], 'tien_giam_khuyen_mai' => $night['giam_ma']]);
                        }
                    } else {
                        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $room['id'],
                            'loai_phong_id' => $room['loai_phong_id'], 'ngay_luu_tru' => $night['ngay'],
                            'gia_goc' => $night['gia_goc'], 'tien_giam_theo_hang' => $night['giam_hang'],
                            'tien_giam_khuyen_mai' => $night['giam_ma'], 'trang_thai' => 'da_giu_cho']);
                    }
                }
                DB::table('chi_tiet_dat_phong')->where('id', $room['id'])->update(['ngay_nhan_phong' => $quote['ngay_nhan'],
                    'ngay_tra_phong' => $quote['ngay_tra']]);
            }
            DB::table('yeu_cau_doi_huy')->where('id', $requestId)->update(['trang_thai' => 'da_duyet',
                'nguoi_xu_ly_id' => $actorId, 'thoi_diem_xu_ly' => now('UTC')]);
            $this->audit->ghi('duyet_doi_ngay', 'yeu_cau_doi_huy', $requestId, $actorId,
                ['phong' => $before], ['bao_gia' => $quote], $booking->id);
        });
    }
}
