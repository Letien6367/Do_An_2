<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class QuanLyDonDatPhongController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tim' => ['nullable', 'string', 'max:100'],
            'kenh' => ['nullable', Rule::in(['truc_tuyen', 'tai_quay'])],
            'trang_thai' => ['nullable', Rule::in(['cho_xu_ly', 'cho_xac_nhan', 'da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat', 'da_huy', 'het_han', 'khong_den'])],
            'ngay_nhan' => ['nullable', 'date_format:Y-m-d'],
            'ngay_dat' => ['nullable', 'date_format:Y-m-d'],
            'che_do' => ['nullable', Rule::in(['dang_xu_ly', 'tat_ca', 'den_hom_nay', 'yeu_cau'])],
            'loai_ngay' => ['nullable', Rule::in(['ngay_dat', 'ngay_nhan'])],
            'tu_ngay' => ['nullable', 'required_with:den_ngay', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'yeu_cau_cho' => ['nullable', Rule::in(['1'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [], ['tu_ngay' => 'từ ngày', 'den_ngay' => 'đến ngày', 'loai_ngay' => 'loại ngày', 'che_do' => 'chế độ xem']);
        $term = trim($filters['tim'] ?? '');
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        // Giữ các URL lọc một ngày cũ; URL mới dùng một loại ngày và khoảng ngày.
        $dateType = $filters['loai_ngay'] ?? (! empty($filters['ngay_nhan']) ? 'ngay_nhan' : 'ngay_dat');
        $from = $filters['tu_ngay'] ?? $filters['ngay_dat'] ?? $filters['ngay_nhan'] ?? '';
        $until = $filters['den_ngay'] ?? $from;
        $mode = $filters['che_do'] ?? ($from !== '' || ! empty($filters['trang_thai']) ? 'tat_ca' : 'dang_xu_ly');
        if ($mode === 'dang_xu_ly' && ! empty($filters['trang_thai'])) {
            $mode = 'tat_ca';
        }
        $exactCode = $term !== '' && DB::table('phieu_dat_phong')->where('ma', $term)->exists();
        if ($exactCode) {
            // Tra đúng mã luôn tìm toàn bộ lịch sử, tránh bộ lọc cũ che mất đơn.
            $filters = ['tim' => $term, 'page' => $filters['page'] ?? 1];
            $mode = 'tat_ca';
            $from = $until = '';
        }
        $query = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
            ->select('p.id', 'p.ma', 'p.khach_hang_id', 'p.kenh_dat', 'p.trang_thai', 'p.ten_lien_he',
                'p.so_dien_thoai_lien_he', 'p.thoi_diem_tao', 'k.ten as ten_khach');
        if ($exactCode) {
            $query->where('p.ma', $term);
        } elseif ($term !== '') {
            $escaped = addcslashes($term, '%_\\');
            $query->where(fn ($q) => $q->where('p.ma', 'like', "%$escaped%")
                ->orWhere('p.ten_lien_he', 'like', "%$escaped%")
                ->orWhere('p.so_dien_thoai_lien_he', 'like', "%$escaped%")
                ->orWhere('k.ten', 'like', "%$escaped%")
                ->orWhere('k.so_dien_thoai', 'like', "%$escaped%"));
        }
        if (! empty($filters['kenh'])) {
            $query->where('p.kenh_dat', $filters['kenh']);
        }
        if ($mode === 'dang_xu_ly') {
            $query->whereIn('p.trang_thai', ['cho_xu_ly', 'cho_xac_nhan', 'da_xac_nhan', 'dang_luu_tru']);
        }
        if ($mode === 'den_hom_nay') {
            $query->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru'])
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('chi_tiet_dat_phong as d')
                    ->whereColumn('d.phieu_dat_phong_id', 'p.id')->where('d.ngay_nhan_phong', $today)
                    ->whereNull('d.thoi_diem_nhan_phong')
                    ->whereExists(fn ($n) => $n->selectRaw('1')->from('dem_luu_tru as n')
                        ->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')->where('n.trang_thai', 'da_giu_cho')));
        }
        if ($from !== '' && $dateType === 'ngay_dat') {
            $start = CarbonImmutable::parse($from, 'Asia/Ho_Chi_Minh')->startOfDay()->utc();
            $end = CarbonImmutable::parse($until, 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->utc();
            $query->where('p.thoi_diem_tao', '>=', $start)->where('p.thoi_diem_tao', '<', $end);
        } elseif ($from !== '') {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('chi_tiet_dat_phong as d')
                ->whereColumn('d.phieu_dat_phong_id', 'p.id')->whereBetween('d.ngay_nhan_phong', [$from, $until]));
        }
        if (! empty($filters['trang_thai'])) {
            $query->where('p.trang_thai', $filters['trang_thai']);
        }
        if (! empty($filters['ngay_nhan'])) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('chi_tiet_dat_phong as d')
                ->whereColumn('d.phieu_dat_phong_id', 'p.id')->where('d.ngay_nhan_phong', $filters['ngay_nhan']));
        }
        if ($mode === 'yeu_cau' || ! empty($filters['yeu_cau_cho'])) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('yeu_cau_doi_huy as y')
                ->whereColumn('y.phieu_dat_phong_id', 'p.id')->where('y.trang_thai', 'cho_xu_ly'));
        }
        $bookings = $query->orderByDesc('p.thoi_diem_tao')->orderByDesc('p.id')
            ->paginate(20, ['*'], 'page', $exactCode ? 1 : null)->withQueryString();
        $ids = $bookings->getCollection()->pluck('id');
        $rooms = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $ids)
            ->selectRaw('phieu_dat_phong_id, COUNT(*) as so_phong, MIN(ngay_nhan_phong) as ngay_nhan, MAX(ngay_tra_phong) as ngay_tra')
            ->groupBy('phieu_dat_phong_id')->get()->keyBy('phieu_dat_phong_id');
        $prices = DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->whereIn('d.phieu_dat_phong_id', $ids)->selectRaw('d.phieu_dat_phong_id, SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai) as tong')
            ->groupBy('d.phieu_dat_phong_id')->get()->keyBy('phieu_dat_phong_id');
        $paid = DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $ids)->where('trang_thai', 'thanh_cong')
            ->selectRaw("phieu_dat_phong_id, SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END) as tong")
            ->groupBy('phieu_dat_phong_id')->get()->keyBy('phieu_dat_phong_id');
        $pending = DB::table('yeu_cau_doi_huy')->whereIn('phieu_dat_phong_id', $ids)->where('trang_thai', 'cho_xu_ly')
            ->selectRaw('phieu_dat_phong_id, COUNT(*) as so_luong')->groupBy('phieu_dat_phong_id')->get()->keyBy('phieu_dat_phong_id');
        $bookings->through(fn ($row) => [
            ...((array) $row), 'cho_lau' => $row->trang_thai === 'cho_xac_nhan'
                && CarbonImmutable::parse($row->thoi_diem_tao, 'UTC')->addMinutes(config('khach_san.nhac_duyet_sau_phut'))->isPast(), 'so_phong' => (int) ($rooms[$row->id]->so_phong ?? 0),
            'ngay_dat' => CarbonImmutable::parse($row->thoi_diem_tao, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toDateString(),
            'gio_dat' => CarbonImmutable::parse($row->thoi_diem_tao, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i'),
            'ngay_nhan' => $rooms[$row->id]->ngay_nhan ?? null, 'ngay_tra' => $rooms[$row->id]->ngay_tra ?? null,
            'tong_tien_phong' => (int) ($prices[$row->id]->tong ?? 0),
            'tien_da_thu' => (int) ($paid[$row->id]->tong ?? 0),
            'yeu_cau_cho' => (int) ($pending[$row->id]->so_luong ?? 0),
        ]);

        return Inertia::render('LeTan/DonDatPhong/DanhSach', ['phieu' => $bookings, 'homNay' => $today, 'traMa' => $exactCode, 'boLoc' => [
            'tim' => $term, 'kenh' => $filters['kenh'] ?? '', 'trang_thai' => $filters['trang_thai'] ?? '',
            'ngay_nhan' => $filters['ngay_nhan'] ?? '', 'yeu_cau_cho' => $filters['yeu_cau_cho'] ?? '',
            'che_do' => $mode, 'loai_ngay' => $dateType, 'tu_ngay' => $from, 'den_ngay' => $filters['den_ngay'] ?? '',
        ]]);
    }

    public function show(int $phieu)
    {
        $booking = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
            ->where('p.id', $phieu)->select('p.*', 'k.ten as ten_khach')->firstOrFail();
        $details = DB::table('chi_tiet_dat_phong as d')->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->where('d.phieu_dat_phong_id', $phieu)->orderBy('d.id')
            ->get(['d.id', 'd.ngay_nhan_phong', 'd.ngay_tra_phong', 'd.so_khach', 'd.danh_sach_khach',
                'd.thoi_diem_nhan_phong', 'd.thoi_diem_tra_phong', 'l.ten as ten_loai_phong']);
        $nights = DB::table('dem_luu_tru as n')->leftJoin('phong as p', 'p.id', '=', 'n.phong_duoc_xep_id')
            ->whereIn('n.chi_tiet_dat_phong_id', $details->pluck('id'))->orderBy('n.ngay_luu_tru')
            ->get(['n.chi_tiet_dat_phong_id', 'n.ngay_luu_tru', 'n.gia_goc', 'n.tien_giam_theo_hang',
                'n.tien_giam_khuyen_mai', 'n.trang_thai', 'p.so_phong'])->groupBy('chi_tiet_dat_phong_id');
        $total = 0;
        $activeTotal = 0;
        $rooms = $details->map(function ($detail) use ($booking, $nights, &$total, &$activeTotal) {
            $days = ($nights[$detail->id] ?? collect())->map(function ($night) use (&$total, &$activeTotal) {
                $amount = (int) $night->gia_goc - (int) $night->tien_giam_theo_hang - (int) $night->tien_giam_khuyen_mai;
                $total += $amount;
                if ($night->trang_thai !== 'da_tra_cho') {
                    $activeTotal += $amount;
                }

                return ['ngay' => $night->ngay_luu_tru, 'gia_goc' => (int) $night->gia_goc,
                    'giam_hang' => (int) $night->tien_giam_theo_hang, 'giam_ma' => (int) $night->tien_giam_khuyen_mai,
                    'tong_tien' => $amount, 'trang_thai' => $night->trang_thai, 'so_phong' => $night->so_phong];
            })->values();

            $canRelease = in_array($booking->trang_thai, ['da_xac_nhan', 'dang_luu_tru'], true)
                && ! $detail->thoi_diem_nhan_phong && $days->contains('trang_thai', 'da_giu_cho');
            $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
            $cutoff = CarbonImmutable::parse($detail->ngay_nhan_phong.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')
                ->addHours(config('khach_san.so_gio_cho_khong_den'));

            return ['da_nhan' => (bool) $detail->thoi_diem_nhan_phong, 'da_tra' => (bool) $detail->thoi_diem_tra_phong,
                'co_the_huy' => $canRelease, 'co_the_khong_den' => $canRelease && $now->gte($cutoff),
                'phi_huy' => $canRelease ? app(\App\Services\GuiYeuCauDoiHuy::class)->phiHuy($booking->id, $detail->id, $now) : 0,
                'id' => $detail->id, 'ten_loai_phong' => $detail->ten_loai_phong,
                'ngay_nhan' => $detail->ngay_nhan_phong, 'ngay_tra' => $detail->ngay_tra_phong,
                'so_khach' => $detail->so_khach, 'danh_sach_khach' => json_decode($detail->danh_sach_khach, true), 'dem' => $days];
        });
        $payments = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $phieu)->orderByDesc('id')
            ->get(['id', 'loai', 'phuong_thuc', 'so_tien', 'trang_thai', 'thoi_diem_thanh_toan']);
        $paid = $payments->where('trang_thai', 'thanh_cong')->sum(fn ($row) => (int) $row->so_tien * ($row->loai === 'hoan_tien' ? -1 : 1));
        $requests = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $phieu)->orderByDesc('id')
            ->get(['id', 'chi_tiet_dat_phong_id', 'loai', 'ngay_nhan_de_nghi', 'ngay_tra_de_nghi', 'ly_do', 'trang_thai', 'thoi_diem_tao']);
        $cancellationFees = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $phieu)
            ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den'])->orderBy('id')->get()
            ->map(function ($log) {
                $snapshot = json_decode($log->noi_dung_thay_doi, true)['sau'] ?? [];

                return ['loai' => $log->hanh_dong, 'phi_da_chot' => (int) ($snapshot['phi_da_chot'] ?? 0),
                    'can_hoan_luc_xu_ly' => (int) ($snapshot['can_hoan'] ?? 0), 'thoi_diem' => $log->thoi_diem_tao];
            });
        $feeTotal = $cancellationFees->sum('phi_da_chot');
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $phieu)->first();
        $invoiceLines = $invoice ? DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)
            ->get(['loai', 'mo_ta', 'so_luong', 'don_gia', 'tien_giam']) : collect();
        $servedServices = (int) DB::table('phieu_dich_vu as s')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 's.chi_tiet_dat_phong_id')
            ->where('d.phieu_dat_phong_id', $phieu)->where('s.trang_thai', 'da_phuc_vu')
            ->selectRaw('COALESCE(SUM(s.so_luong * s.don_gia), 0) as tong')->value('tong');
        $activeIds = $nights->filter(fn ($days) => $days->contains('trang_thai', 'da_giu_cho'))->keys();
        $activeDetails = $details->whereIn('id', $activeIds);
        $latestCheckin = $activeDetails->max('ngay_nhan_phong');
        $canNoShow = $booking->trang_thai === 'da_xac_nhan' && ! $requests->contains('trang_thai', 'cho_xu_ly') && $latestCheckin
            && $activeDetails->every(fn ($detail) => ! $detail->thoi_diem_nhan_phong) &&
            CarbonImmutable::now('Asia/Ho_Chi_Minh')->greaterThanOrEqualTo(
                CarbonImmutable::parse($latestCheckin.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')
                    ->addHours((int) config('khach_san.so_gio_cho_khong_den')));

        return Inertia::render('LeTan/DonDatPhong/ChiTiet', [
            'phieu' => ['id' => $booking->id, 'ma' => $booking->ma, 'khach_hang_id' => $booking->khach_hang_id,
                'ten_khach' => $booking->ten_khach, 'ten_lien_he' => $booking->ten_lien_he,
                'email_lien_he' => $booking->email_lien_he, 'so_dien_thoai_lien_he' => $booking->so_dien_thoai_lien_he,
                'kenh_dat' => $booking->kenh_dat, 'trang_thai' => $booking->trang_thai,
                'yeu_cau_dac_biet' => $booking->yeu_cau_dac_biet, 'thoi_diem_tao' => $booking->thoi_diem_tao,
                'ma_hang' => $booking->ma_hang_khi_dat, 'phan_tram_hang' => $booking->phan_tram_giam_theo_hang_khi_dat,
                'phan_tram_ma' => $booking->phan_tram_khuyen_mai_khi_dat,
                'han_giu_cho' => $booking->han_giu_cho ? CarbonImmutable::parse($booking->han_giu_cho, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : null,
                'tong_tien_phong' => $total, 'tien_phong_con_hieu_luc' => $activeTotal,
                'tien_dich_vu_da_phuc_vu' => $servedServices,
                'phi_huy_da_chot' => $feeTotal, 'tien_can_hoan' => max(0, $paid - $activeTotal - $feeTotal - $servedServices),
                'tien_da_thu' => $paid, 'chinh_sach' => DB::table('chinh_sach_dat_phong')->find($booking->chinh_sach_id),
                'hoa_don' => $invoice, 'chi_tiet_hoa_don' => $invoiceLines],
            'danhGia' => ['so_sao' => $booking->so_sao, 'binh_luan' => $booking->binh_luan,
                'noi_dung_phan_hoi' => $booking->noi_dung_phan_hoi,
                'nguoi_phan_hoi_id' => $booking->nguoi_phan_hoi_id],
            'phong' => $rooms, 'giaoDich' => $payments, 'yeuCau' => $requests,
            'phiHuyTheoKhach' => $booking->trang_thai === 'da_xac_nhan' ? app(\App\Services\GuiYeuCauDoiHuy::class)->phiHuy($phieu, null, CarbonImmutable::now('Asia/Ho_Chi_Minh')) : 0,
            'phiHuy' => $cancellationFees, 'coTheKhongDen' => $canNoShow,
            'phiKhongDenDuKien' => $activeTotal,
        ]);
    }
}
