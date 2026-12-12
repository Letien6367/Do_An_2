<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Services\GuiYeuCauDoiHuy;
use App\Services\TaoPhieuDatPhong;
use App\Services\VnPaySandbox;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DatPhongOnlineController extends Controller
{
    private function khach(Request $request): KhachHang
    {
        abort_unless($request->user()?->vai_tro === 'khach_hang' && $request->user()->dang_hoat_dong, 403);

        return KhachHang::where('nguoi_dung_id', $request->user()->id)->firstOrFail();
    }

    public function create(Request $request)
    {
        $customer = $this->khach($request);
        if ($request->session()->has('dat_phong_hoan_tat')) {
            $request->session()->forget(['dat_phong_hoan_tat', 'dat_phong_nhap', 'dat_phong_ma']);
        }
        if ($request->has('loai_phong_id') && $request->session()->has('dat_phong_nhap')) {
            $request->session()->forget(['dat_phong_nhap', 'dat_phong_ma']);
        }
        if (! $request->session()->has('dat_phong_ma')) {
            $request->session()->put('dat_phong_ma', TaoPhieuDatPhong::capMa());
        }
        $query = $request->validate([
            'loai_phong_id' => ['nullable', 'integer'], 'ngay_nhan' => ['nullable', 'date_format:Y-m-d'],
            'ngay_tra' => ['nullable', 'date_format:Y-m-d'], 'so_phong' => ['nullable', 'integer', 'between:1,20'],
            'so_khach' => ['nullable', 'integer', 'between:1,100'], 'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
        ]);
        $start = $query['ngay_nhan'] ?? CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay()->toDateString();
        $end = $query['ngay_tra'] ?? CarbonImmutable::parse($start)->addDay()->toDateString();
        $type = isset($query['loai_phong_id'])
            ? LoaiPhong::where('dang_hoat_dong', true)->find($query['loai_phong_id'])
            : LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->first();
        $unavailable = isset($query['loai_phong_id']) && ! $type;
        $rows = [];
        for ($i = 0; $i < ($query['so_phong'] ?? 1); $i++) {
            $rows[] = ['loai_phong_id' => $type?->id ?? '', 'ngay_nhan' => $start, 'ngay_tra' => $end,
                'so_luong' => 1, 'so_khach' => $query['so_khach'] ?? 1,
                'danh_sach_khach' => [array_fill(0, $query['so_khach'] ?? 1, '')]];
        }
        $saved = $request->session()->get('dat_phong_nhap');

        return Inertia::render('NguoiDung/DatPhong/TaoMoi', [
            'loaiPhong' => LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->get(['id', 'ten', 'so_khach_toi_da', 'gia_co_ban']),
            'dichVu' => DB::table('dich_vu')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten', 'don_vi_tinh', 'don_gia']),
            'loaiPhongKhongMo' => $unavailable,
            'duLieu' => $saved['data'] ?? ['ten_lien_he' => $customer->ten, 'email_lien_he' => $customer->email ?? $request->user()->email,
                'so_dien_thoai_lien_he' => $customer->so_dien_thoai ?? '', 'yeu_cau_dac_biet' => '',
                'ma_khuyen_mai' => $query['ma_khuyen_mai'] ?? '', 'phong' => $rows],
        ]);
    }

    public function preview(Request $request, TaoPhieuDatPhong $service)
    {
        $customer = $this->khach($request);
        if (! $request->session()->has('dat_phong_ma')) {
            $request->session()->put('dat_phong_ma', TaoPhieuDatPhong::capMa());
        }
        $data = $service->chuanHoa($request->all(), false);
        $quote = $service->baoGia($data, $customer->id);
        $service->kiemTraTon($data);
        $policy = DB::table('chinh_sach_dat_phong')->where('dang_hoat_dong', true)->orderByDesc('id')->first();
        if (! $policy) {
            throw ValidationException::withMessages(['chinh_sach' => 'Khách sạn chưa công bố chính sách đặt phòng.']);
        }
        $data['bao_gia_hash'] = TaoPhieuDatPhong::dauVanTayBaoGia($quote);
        $data['chinh_sach_id_xac_nhan'] = $policy->id;
        $request->session()->put('dat_phong_nhap', ['nguoi_dung_id' => $request->user()->id, 'data' => $data,
            'bao_gia' => $quote, 'chinh_sach' => $policy]);

        return redirect()->route('bookings.preview');
    }

    public function previewPage(Request $request)
    {
        $this->khach($request);
        $draft = $request->session()->get('dat_phong_nhap');
        abort_unless($draft && (int) $draft['nguoi_dung_id'] === $request->user()->id, 404);

        return Inertia::render('NguoiDung/DatPhong/XacNhan', [
            'duLieu' => $draft['data'], 'baoGia' => $draft['bao_gia'], 'chinhSach' => $draft['chinh_sach'],
            'tienCocDuKien' => TaoPhieuDatPhong::soTienCoc((int) $draft['bao_gia']['tong_tien']),
            'luuTru' => config('khach_san'), 'ma' => $request->session()->get('dat_phong_ma'),
            'coCongThanhToan' => VnPaySandbox::sanSang(),
        ]);
    }

    public function store(Request $request, TaoPhieuDatPhong $service)
    {
        $option = $request->validate(['hinh_thuc' => ['sometimes', 'in:tai_khach_san,cho_coc']]);
        if (($option['hinh_thuc'] ?? null) === 'cho_coc' && ! VnPaySandbox::sanSang()) {
            throw ValidationException::withMessages(['hinh_thuc' => 'Cổng thanh toán chưa được cấu hình. Hãy chọn thanh toán tại khách sạn.']);
        }
        $customer = $this->khach($request);
        $draft = $request->session()->get('dat_phong_nhap');
        abort_unless($draft && (int) $draft['nguoi_dung_id'] === $request->user()->id, 404);
        $result = $service->tao($draft['data'], $customer->id, $request->user()->id, 'truc_tuyen',
            $request->session()->get('dat_phong_ma'), ($option['hinh_thuc'] ?? 'tai_khach_san') === 'cho_coc');
        $request->session()->put('dat_phong_hoan_tat', $result['ma']);

        return redirect()->route('bookings.show', $result['ma']);
    }

    public function rut(Request $request, string $ma, \App\Services\XuLyHuyDon $service)
    {
        $booking = DB::table('phieu_dat_phong')->where('ma', $ma)->where('khach_hang_id', $this->khach($request)->id)->firstOrFail();
        $service->quyetDinh($booking->id, $request->user()->id, 'rut_yeu_cau', 'Khách rút yêu cầu trước khi xác nhận.');

        return to_route('bookings.show', $ma)->with('status', 'Đã rút yêu cầu đặt phòng.');
    }

    public function show(Request $request, string $ma, GuiYeuCauDoiHuy $requests)
    {
        $customer = $this->khach($request);
        $booking = DB::table('phieu_dat_phong')->where('ma', $ma)->where('khach_hang_id', $customer->id)->firstOrFail();
        $details = DB::table('chi_tiet_dat_phong as d')->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->where('d.phieu_dat_phong_id', $booking->id)->orderBy('d.id')
            ->get(['d.id', 'd.loai_phong_id', 'd.ngay_nhan_phong', 'd.ngay_tra_phong', 'd.so_khach', 'd.danh_sach_khach',
                'l.ten as ten_loai_phong', 'l.dang_hoat_dong as loai_dang_mo_ban']);
        $nightRows = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))->orderBy('ngay_luu_tru')->get()
            ->groupBy('chi_tiet_dat_phong_id');
        $total = 0;
        $activeTotal = 0;
        $rooms = $details->map(function ($detail) use ($nightRows, &$total, &$activeTotal) {
            $nights = ($nightRows[$detail->id] ?? collect())->map(function ($night) use (&$total, &$activeTotal) {
                $amount = (int) $night->gia_goc - (int) $night->tien_giam_theo_hang - (int) $night->tien_giam_khuyen_mai;
                $total += $amount;
                if ($night->trang_thai !== 'da_tra_cho') {
                    $activeTotal += $amount;
                }

                return ['ngay' => $night->ngay_luu_tru, 'gia_goc' => (int) $night->gia_goc,
                    'giam_hang' => (int) $night->tien_giam_theo_hang, 'giam_ma' => (int) $night->tien_giam_khuyen_mai,
                    'tong_tien' => $amount];
            })->values();

            return ['id' => $detail->id, 'loai_phong_id' => $detail->loai_phong_id,
                'loai_dang_mo_ban' => (bool) $detail->loai_dang_mo_ban,
                'ten_loai_phong' => $detail->ten_loai_phong, 'ngay_nhan' => $detail->ngay_nhan_phong,
                'ngay_tra' => $detail->ngay_tra_phong, 'so_khach' => $detail->so_khach,
                'danh_sach_khach' => json_decode($detail->danh_sach_khach, true), 'dem' => $nights];
        });
        $payments = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)
            ->orderBy('id')->get(['loai', 'phuong_thuc', 'so_tien', 'trang_thai', 'thoi_diem_thanh_toan']);
        $paid = $payments->where('trang_thai', 'thanh_cong')->sum(fn ($item) => (int) $item->so_tien * ($item->loai === 'hoan_tien' ? -1 : 1));
        $deposit = $payments->where('trang_thai', 'thanh_cong')->where('loai', 'dat_coc')->sum(fn ($item) => (int) $item->so_tien);
        $feeTotal = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking->id)
            ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den'])->get(['noi_dung_thay_doi'])
            ->sum(fn ($row) => (int) (json_decode($row->noi_dung_thay_doi, true)['sau']['phi_da_chot'] ?? 0));
        $services = DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $details->pluck('id'))
            ->orderBy('id')->get(['chi_tiet_dat_phong_id', 'ten_dich_vu', 'so_luong', 'don_gia', 'trang_thai']);
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $booking->id)->first();
        $invoiceLines = $invoice ? DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)
            ->get(['loai', 'mo_ta', 'so_luong', 'don_gia', 'tien_giam']) : collect();
        $changeRequests = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $booking->id)
            ->orderByDesc('id')->get();
        $audits = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
            ->where('hanh_dong', 'gui_yeu_cau_doi_huy')->whereIn('doi_tuong_id', $changeRequests->pluck('id'))
            ->get()->keyBy('doi_tuong_id');
        $rejections = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
            ->whereIn('hanh_dong', ['tu_choi_doi_ngay', 'tu_choi_huy'])
            ->whereIn('doi_tuong_id', $changeRequests->pluck('id'))->get()->keyBy('doi_tuong_id');
        $history = $changeRequests->map(function ($item) use ($audits, $rejections) {
            $snapshot = isset($audits[$item->id]) ? json_decode($audits[$item->id]->noi_dung_thay_doi, true) : [];
            $rejected = isset($rejections[$item->id]) ? json_decode($rejections[$item->id]->noi_dung_thay_doi, true) : [];

            return ['id' => $item->id, 'loai' => $item->loai, 'chi_tiet_dat_phong_id' => $item->chi_tiet_dat_phong_id,
                'ngay_nhan_de_nghi' => $item->ngay_nhan_de_nghi, 'ngay_tra_de_nghi' => $item->ngay_tra_de_nghi,
                'ly_do' => $item->ly_do, 'trang_thai' => $item->trang_thai,
                'phi_huy_uoc_tinh' => $snapshot['sau']['phi_huy_uoc_tinh'] ?? null,
                'ly_do_tu_choi' => $rejected['sau']['ly_do'] ?? null,
                'thoi_diem_tao' => CarbonImmutable::parse($item->thoi_diem_tao, 'UTC')
                    ->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')];
        });
        $nowHotel = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $eligible = $requests->phongConGuiDuoc($booking->id, $nowHotel);
        $canRequest = in_array($booking->trang_thai, ['da_xac_nhan', 'dang_luu_tru'], true)
            && ! $changeRequests->contains('trang_thai', 'cho_xu_ly') && $eligible->isNotEmpty();
        $feeEstimate = ['ca_don' => $requests->phiHuy($booking->id, null, $nowHotel)];
        foreach ($details as $detail) {
            $feeEstimate[$detail->id] = $requests->phiHuy($booking->id, $detail->id, $nowHotel);
        }

        return Inertia::render('NguoiDung/DatPhong/ThanhCong', [
            'phieu' => ['id' => $booking->id, 'ma' => $booking->ma, 'trang_thai' => $booking->trang_thai,
                'ten_lien_he' => $booking->ten_lien_he, 'so_dien_thoai_lien_he' => $booking->so_dien_thoai_lien_he,
                'email_lien_he' => $booking->email_lien_he, 'yeu_cau_dac_biet' => $booking->yeu_cau_dac_biet,
                'ma_hang' => $booking->ma_hang_khi_dat, 'phan_tram_hang' => $booking->phan_tram_giam_theo_hang_khi_dat,
                'phan_tram_ma' => $booking->phan_tram_khuyen_mai_khi_dat, 'tong_tien' => $total,
                'tien_phong_con_hieu_luc' => $activeTotal, 'phi_huy_da_chot' => $feeTotal,
                'tien_co_the_can_hoan' => max(0, $paid - $activeTotal - $feeTotal - $services->where('trang_thai', 'da_phuc_vu')->sum(fn ($s) => $s->so_luong * $s->don_gia)),
                'han_giu_cho' => $booking->han_giu_cho ? CarbonImmutable::parse($booking->han_giu_cho, 'UTC')
                    ->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : null, 'kenh_dat' => $booking->kenh_dat,
                'tien_coc_can_tra' => $booking->trang_thai === 'cho_xu_ly' ? TaoPhieuDatPhong::soTienCoc($total) : 0,
                'tien_da_thu' => $paid, 'tien_coc' => $deposit, 'thanh_toan' => $payments,
                'co_cong_thanh_toan' => VnPaySandbox::sanSang(),
                'dich_vu' => $services, 'hoa_don' => $invoice, 'chi_tiet_hoa_don' => $invoiceLines,
                'so_sao' => $booking->so_sao, 'binh_luan' => $booking->binh_luan,
                'noi_dung_phan_hoi' => $booking->noi_dung_phan_hoi,
                'phong' => $rooms, 'phong_co_the_gui' => $eligible, 'chinh_sach' => DB::table('chinh_sach_dat_phong')->find($booking->chinh_sach_id)],
            'luuTru' => config('khach_san'),
            'ngayDatLai' => CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay()->toDateString(),
            'ngayTraDatLai' => CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString(),
            'yeuCauDoiHuy' => $history, 'coTheGuiYeuCau' => $canRequest,
            'phiHuyUocTinh' => $feeEstimate, 'thoiDiemUocTinh' => $nowHotel->format('d/m/Y H:i'),
        ]);
    }
}
