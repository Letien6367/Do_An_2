<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LichSuDatPhongController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->vai_tro === 'khach_hang', 403);
        $customer = KhachHang::where('nguoi_dung_id', $request->user()->id)->firstOrFail();
        $filter = $request->validate(['nhom' => ['nullable', Rule::in(['sap_toi', 'dang_o', 'hoan_tat', 'da_dong'])],
            'page' => ['nullable', 'integer', 'min:1']]);
        $groups = ['sap_toi' => ['cho_xu_ly', 'cho_xac_nhan', 'da_xac_nhan'], 'dang_o' => ['dang_luu_tru'],
            'hoan_tat' => ['da_hoan_tat'], 'da_dong' => ['da_huy', 'het_han', 'khong_den']];
        $query = DB::table('phieu_dat_phong')->where('khach_hang_id', $customer->id);
        if (! empty($filter['nhom'])) {
            $query->whereIn('trang_thai', $groups[$filter['nhom']]);
        }
        $bookings = $query->orderByDesc('thoi_diem_tao')->orderByDesc('id')->paginate(10)->withQueryString();
        $ids = $bookings->getCollection()->pluck('id');
        $details = DB::table('chi_tiet_dat_phong as d')->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->whereIn('d.phieu_dat_phong_id', $ids)->get(['d.id', 'd.phieu_dat_phong_id', 'd.ngay_nhan_phong',
                'd.ngay_tra_phong', 'l.ten as ten_loai_phong']);
        $nights = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))
            ->get(['chi_tiet_dat_phong_id', 'gia_goc', 'tien_giam_theo_hang', 'tien_giam_khuyen_mai'])
            ->groupBy('chi_tiet_dat_phong_id');
        $byBooking = $details->groupBy('phieu_dat_phong_id');
        $bookings->through(function ($booking) use ($byBooking, $nights) {
            $rooms = $byBooking[$booking->id] ?? collect();
            $base = $tier = $coupon = 0;
            foreach ($rooms as $room) {
                foreach ($nights[$room->id] ?? [] as $night) {
                    $base += (int) $night->gia_goc;
                    $tier += (int) $night->tien_giam_theo_hang;
                    $coupon += (int) $night->tien_giam_khuyen_mai;
                }
            }

            return ['ma' => $booking->ma, 'trang_thai' => $booking->trang_thai,
                'kenh_dat' => $booking->kenh_dat, 'thoi_diem_tao' => $booking->thoi_diem_tao,
                'han_giu_cho' => $booking->han_giu_cho ? CarbonImmutable::parse($booking->han_giu_cho, 'UTC')
                    ->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : null, 'so_phong' => $rooms->count(),
                'ten_loai_phong' => $rooms->pluck('ten_loai_phong')->unique()->values(),
                'ngay_nhan' => $rooms->min('ngay_nhan_phong'), 'ngay_tra' => $rooms->max('ngay_tra_phong'),
                'gia_goc' => $base, 'giam_hang' => $tier, 'giam_ma' => $coupon,
                'tong_tien' => $base - $tier - $coupon];
        });

        return Inertia::render('NguoiDung/DatPhong/LichSu', ['phieu' => $bookings, 'nhom' => $filter['nhom'] ?? null]);
    }
}
