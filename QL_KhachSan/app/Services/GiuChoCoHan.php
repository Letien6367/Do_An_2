<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class GiuChoCoHan
{
    public function __construct(private GiaoDichTonPhong $transaction) {}

    public function hetHan(int $bookingId): bool
    {
        return $this->doiTrangThai($bookingId, true);
    }

    // Điểm vào nghiệp vụ cho bước xác nhận cọc sau khi cổng thanh toán đối soát thành công.
    public function xacNhanCoc(int $bookingId): bool
    {
        return $this->doiTrangThai($bookingId, false);
    }

    private function doiTrangThai(int $bookingId, bool $expire): bool
    {
        $typeIds = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)
            ->distinct()->pluck('loai_phong_id')->all();
        if ($typeIds === []) {
            return false;
        }

        return $this->transaction->chay($typeIds, function () use ($bookingId, $expire) {
            $booking = DB::table('phieu_dat_phong')->where('id', $bookingId)->lockForUpdate()->first();
            if (! $booking || $booking->trang_thai !== 'cho_xu_ly') {
                return false;
            }
            $due = $booking->han_giu_cho <= now('UTC')->toDateTimeString();
            if ($expire !== $due) {
                return false;
            }
            $status = $expire ? 'het_han' : 'da_xac_nhan';
            if ($expire) {
                $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->pluck('id');
                DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)
                    ->where('trang_thai', 'da_giu_cho')->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
            }
            DB::table('phieu_dat_phong')->where('id', $bookingId)->update(['trang_thai' => $status]);
            app(NhatKyThaoTac::class)->ghi($expire ? 'het_han_giu_cho' : 'xac_nhan_coc',
                'phieu_dat_phong', $bookingId, null, ['trang_thai' => 'cho_xu_ly', 'han_giu_cho' => $booking->han_giu_cho],
                ['trang_thai' => $status], $bookingId);
            if (! $expire) {
                app(EmailDatPhong::class)->ghiChoGui($bookingId, 'xac_nhan');
            }

            return true;
        });
    }

    public function xuLyQuaHan(): int
    {
        $count = 0;
        DB::table('phieu_dat_phong')->where('trang_thai', 'cho_xu_ly')
            ->where('han_giu_cho', '<=', now('UTC')->toDateTimeString())
            ->orderBy('id')->chunkById(100, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $count += (int) $this->hetHan($row->id);
                }
            });

        return $count;
    }
}
