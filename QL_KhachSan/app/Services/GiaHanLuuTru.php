<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GiaHanLuuTru
{
    public function __construct(private GiaoDichTonPhong $transaction, private TonPhong $stock, private NhatKyThaoTac $audit) {}

    private function loi(string $message): never
    {
        throw ValidationException::withMessages(['ngay_tra_moi' => $message]);
    }

    public function baoGia(int $bookingId, int $detailId, string $newEnd): array
    {
        $detail = DB::table('chi_tiet_dat_phong as d')->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')->where('d.id', $detailId)
            ->where('d.phieu_dat_phong_id', $bookingId)->select('d.*', 'p.trang_thai as trang_thai_don',
                'p.phan_tram_giam_theo_hang_khi_dat', 'p.phan_tram_khuyen_mai_khi_dat', 'l.gia_co_ban')->firstOrFail();
        if ($detail->trang_thai_don !== 'dang_luu_tru' || ! $detail->thoi_diem_nhan_phong || $detail->thoi_diem_tra_phong
            || $newEnd <= $detail->ngay_tra_phong || CarbonImmutable::parse($detail->ngay_nhan_phong)->diffInDays(CarbonImmutable::parse($newEnd)) > 365) {
            $this->loi('Ngày trả mới phải sau ngày trả hiện tại và kỳ ở không quá 365 đêm.');
        }
        $lastRoom = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
            ->where('ngay_luu_tru', '<', $detail->ngay_tra_phong)->orderByDesc('ngay_luu_tru')->value('phong_duoc_xep_id');
        if (! $lastRoom) {
            $this->loi('Chưa có phòng vật lý để giữ cho đêm gia hạn.');
        }
        $prices = DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $detail->loai_phong_id)
            ->where('ngay_luu_tru', '>=', $detail->ngay_tra_phong)->where('ngay_luu_tru', '<', $newEnd)
            ->pluck('don_gia', 'ngay_luu_tru');
        $tierRate = (int) round($detail->phan_tram_giam_theo_hang_khi_dat * 100);
        $couponRate = (int) round($detail->phan_tram_khuyen_mai_khi_dat * 100);
        $nights = [];
        for ($day = CarbonImmutable::parse($detail->ngay_tra_phong); $day->lt(CarbonImmutable::parse($newEnd)); $day = $day->addDay()) {
            $date = $day->toDateString();
            $base = (int) ($prices[$date] ?? $detail->gia_co_ban);
            $tier = intdiv($base * $tierRate + 5000, 10000);
            $coupon = intdiv(($base - $tier) * $couponRate + 5000, 10000);
            $nights[] = ['ngay' => $date, 'gia_goc' => $base, 'giam_hang' => $tier,
                'giam_ma' => $coupon, 'tong' => $base - $tier - $coupon];
        }
        $quote = ['ngay_tra_cu' => $detail->ngay_tra_phong, 'ngay_tra_moi' => $newEnd,
            'phong_id' => (int) $lastRoom, 'dem_moi' => $nights, 'tien_them' => array_sum(array_column($nights, 'tong'))];
        $quote['ma_bao_gia'] = hash('sha256', json_encode($quote, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $quote;
    }

    public function xacNhan(int $bookingId, int $detailId, string $newEnd, string $quoteHash, int $actorId): void
    {
        $initial = DB::table('chi_tiet_dat_phong')->where('id', $detailId)->where('phieu_dat_phong_id', $bookingId)->firstOrFail();
        $this->transaction->chay([$initial->loai_phong_id], function () use ($bookingId, $detailId, $newEnd, $quoteHash, $actorId) {
            $detail = DB::table('chi_tiet_dat_phong')->where('id', $detailId)
                ->where('phieu_dat_phong_id', $bookingId)->lockForUpdate()->firstOrFail();
            if ($detail->ngay_tra_phong === $newEnd) {
                return;
            }
            $quote = $this->baoGia($bookingId, $detailId, $newEnd);
            if (! hash_equals($quote['ma_bao_gia'], $quoteHash)) {
                $this->loi('Báo giá đã thay đổi. Vui lòng xem lại trước khi xác nhận.');
            }
            $room = DB::table('phong')->where('id', $quote['phong_id'])->lockForUpdate()->firstOrFail();
            if (! $room->dang_hoat_dong || $room->trang_thai_ve_sinh !== 'sach') {
                $this->loi('Phòng hiện tại chưa đủ điều kiện gia hạn. Vui lòng bố trí phòng khác.');
            }
            foreach ($quote['dem_moi'] as $night) {
                $next = CarbonImmutable::parse($night['ngay'])->addDay()->toDateString();
                if ($this->stock->doc($detail->loai_phong_id, $night['ngay'], $next)['con_ca_ky'] < 1
                    || DB::table('cong_viec_phong')->where('phong_id', $room->id)->where('loai', 'bao_tri')
                        ->where('trang_thai', '<>', 'da_huy')->where('ngay_bat_dau', '<=', $night['ngay'])
                        ->where('ngay_ket_thuc', '>', $night['ngay'])->exists()
                    || DB::table('dem_luu_tru')->where('phong_duoc_xep_id', $room->id)
                        ->where('ngay_luu_tru', $night['ngay'])->whereIn('trang_thai', ['da_giu_cho', 'da_o'])->exists()) {
                    $this->loi('Không thể giữ phòng hiện tại cho toàn bộ đêm mới. Hãy chọn phương án khác.');
                }
            }
            foreach ($quote['dem_moi'] as $night) {
                DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detailId,
                    'loai_phong_id' => $detail->loai_phong_id, 'ngay_luu_tru' => $night['ngay'],
                    'phong_duoc_xep_id' => $room->id, 'trang_thai' => 'da_giu_cho',
                    'gia_goc' => $night['gia_goc'], 'tien_giam_theo_hang' => $night['giam_hang'],
                    'tien_giam_khuyen_mai' => $night['giam_ma']]);
            }
            DB::table('chi_tiet_dat_phong')->where('id', $detailId)->update(['ngay_tra_phong' => $newEnd]);
            $this->audit->ghi('gia_han_phong', 'chi_tiet_dat_phong', $detailId, $actorId,
                ['ngay_tra' => $detail->ngay_tra_phong], $quote, $bookingId);
        });
    }
}
