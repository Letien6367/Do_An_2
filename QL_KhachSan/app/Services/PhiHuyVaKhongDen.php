<?php

namespace App\Services;

use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PhiHuyVaKhongDen
{
    private static function tienCoc(int $bookingId): array
    {
        $deposits = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
            ->where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->pluck('so_tien', 'id');
        if ($deposits->isEmpty()) {
            return [0, 0];
        }

        $refunds = DB::table('giao_dich_thanh_toan')->whereIn('giao_dich_goc_id', $deposits->keys())
            ->where('loai', 'hoan_tien')->whereIn('trang_thai', ['thanh_cong', 'cho_xu_ly'])->sum('so_tien');
        $total = (int) $deposits->sum();

        return [$total, max(0, $total - (int) $refunds)];
    }

    private static function phanCoc(int $deposit, int $price, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        return BigInteger::of(min($deposit, $total))->multipliedBy($price)
            ->dividedBy($total, RoundingMode::HalfUp)->toInt();
    }

    private static function giaTheoPhong(int $bookingId): Collection
    {
        return DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', 'd.id')
            ->where('d.phieu_dat_phong_id', $bookingId)->groupBy('d.id')->orderBy('d.id')
            ->selectRaw('d.id, SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai) AS gia')
            ->selectRaw("MAX(n.trang_thai <> 'da_tra_cho') AS con_hieu_luc")
            ->get();
    }

    private static function phanBo(int $deposit, Collection $prices): Collection
    {
        // Làm tròn trên tổng lũy kế để chia hết từng đồng giữa các phòng.
        $total = (int) $prices->sum();
        $price = $allocated = 0;
        $shares = collect();
        foreach ($prices as $roomId => $amount) {
            $price += (int) $amount;
            $cumulative = self::phanCoc($deposit, $price, $total);
            $shares[$roomId] = $cumulative - $allocated;
            $allocated = $cumulative;
        }

        return $shares;
    }

    /** Tiền cọc có thể giữ theo ID phòng đặt, dùng chung khi xem trước và khi chốt. */
    public static function duKienKhongDen(int $bookingId, int $previousFees): Collection
    {
        [$deposit, $available] = self::tienCoc($bookingId);
        $remaining = $available - $previousFees;
        if ($remaining <= 0) {
            return collect();
        }

        // Chia trước khi lọc để phần cọc của phòng đã hủy không chuyển sang phòng khác.
        $rooms = self::giaTheoPhong($bookingId);
        $shares = self::phanBo($deposit, $rooms->pluck('gia', 'id'))
            ->only($rooms->where('con_hieu_luc', 1)->pluck('id'));

        return $remaining < $shares->sum() ? self::phanBo($remaining, $shares) : $shares;
    }

    public static function daChot(int $bookingId): Collection
    {
        $events = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $bookingId)
            ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den', 'dieu_chinh_phi_khong_den'])
            ->orderBy('id')->get();
        $corrections = $events->where('hanh_dong', 'dieu_chinh_phi_khong_den')->keyBy('doi_tuong_id');
        $fees = collect();
        $previousFees = 0;
        foreach ($events->where('hanh_dong', '!=', 'dieu_chinh_phi_khong_den') as $event) {
            $snapshot = json_decode($event->noi_dung_thay_doi, true)['sau'] ?? [];
            $fee = ['id' => $event->id, 'loai' => $event->hanh_dong, 'thoi_diem' => $event->thoi_diem_tao,
                'phi_da_chot' => (int) ($snapshot['phi_da_chot'] ?? 0),
                'can_hoan_luc_xu_ly' => (int) ($snapshot['can_hoan'] ?? 0)];
            if (isset($corrections[$event->id])) {
                $correction = json_decode($corrections[$event->id]->noi_dung_thay_doi, true)['sau'];
                $fee['phi_da_chot'] = (int) $correction['phi_da_chot'];
            } elseif ($event->hanh_dong === 'danh_dau_khong_den' && ! isset($snapshot['tien_phong_giai_phong'])) {
                // Bản cũ lưu toàn bộ tiền phòng làm phí. Chỉ tính lại cho đơn chưa phát hành hóa đơn.
                $issued ??= DB::table('hoa_don')->where('phieu_dat_phong_id', $bookingId)->exists();
                if (! $issued) {
                    $deposits ??= self::tienCoc($bookingId);
                    [$deposit, $balance] = $deposits;
                    $total ??= (int) self::giaTheoPhong($bookingId)->sum('gia');
                    $available = min($balance, (int) ($snapshot['da_thu_rong'] ?? 0)) - $previousFees;
                    $fee['phi_ban_dau'] = $fee['phi_da_chot'];
                    $fee['phi_da_chot'] = min(max(0, $available), self::phanCoc($deposit, $fee['phi_ban_dau'], $total));
                }
            }
            $fees->push($fee);
            $previousFees += $fee['phi_da_chot'];
        }

        return $fees;
    }
}
