<?php

namespace App\Http\Controllers;

use App\Services\XuLyDoiNgay;
use App\Services\XuLyHuyDon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class XuLyYeuCauController extends Controller
{
    public function choNhanVien(int $phieu, int $yeuCau, XuLyDoiNgay $change)
    {
        $request = DB::table('yeu_cau_doi_huy')->where('id', $yeuCau)->where('phieu_dat_phong_id', $phieu)->firstOrFail();
        $booking = DB::table('phieu_dat_phong')->where('id', $phieu)->firstOrFail(['id', 'ma', 'trang_thai']);
        $quote = $booking->trang_thai === 'da_xac_nhan' && $request->loai === 'doi_ngay' && $request->trang_thai === 'cho_xu_ly'
            ? $change->baoGia($yeuCau) : null;
        $consent = $quote && DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
            ->where('doi_tuong_id', $yeuCau)->where('hanh_dong', 'dong_y_bao_gia_doi_ngay')
            ->orderByDesc('id')->get()->contains(function ($log) use ($quote) {
                return (json_decode($log->noi_dung_thay_doi, true)['sau']['ma_bao_gia'] ?? null) === $quote['ma_bao_gia'];
            });
        $cancelSnapshot = $request->loai === 'huy' ? DB::table('nhat_ky_thao_tac')
            ->where('loai_doi_tuong', 'yeu_cau_doi_huy')->where('doi_tuong_id', $yeuCau)
            ->where('hanh_dong', 'gui_yeu_cau_doi_huy')->first() : null;
        $cancelData = $cancelSnapshot ? json_decode($cancelSnapshot->noi_dung_thay_doi, true)['sau'] ?? [] : [];
        $paid = $request->loai === 'huy' ? (int) DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $phieu)
            ->where('trang_thai', 'thanh_cong')
            ->selectRaw("COALESCE(SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END), 0) as tong")
            ->value('tong') : 0;

        $canApprove = $booking->trang_thai === 'da_xac_nhan';
        if ($request->loai === 'huy') {
            $scope = DB::table('chi_tiet_dat_phong as d')->where('d.phieu_dat_phong_id', $phieu)
                ->when($request->chi_tiet_dat_phong_id, fn ($q, $id) => $q->where('d.id', $id))
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as n')
                    ->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')->where('n.trang_thai', 'da_giu_cho'));
            $canApprove = ($canApprove || ($booking->trang_thai === 'dang_luu_tru' && $request->chi_tiet_dat_phong_id))
                && $scope->exists() && ! $scope->whereNotNull('d.thoi_diem_nhan_phong')->exists();
        }

        return Inertia::render('LeTan/DonDatPhong/YeuCau', ['phieu' => $booking, 'yeuCau' => $request,
            'coTheDuyet' => $canApprove, 'baoGia' => $quote, 'khachDongY' => $consent,
            'phiHuyDuKien' => $cancelData['phi_huy_uoc_tinh'] ?? null, 'daThuRong' => $paid]);
    }

    public function quyetDinhDon(Request $request, int $phieu, XuLyHuyDon $service)
    {
        $data = $request->validate([
            'chi_tiet_id' => ['nullable', 'integer', 'min:1'],
            'hanh_dong' => ['required', Rule::in(['xac_nhan', 'tu_choi', 'huy_tu_khach_san', 'huy_theo_khach'])],
            'ly_do' => ['required_unless:hanh_dong,xac_nhan', 'nullable', 'string', 'max:1000'],
        ]);
        $service->quyetDinh($phieu, $request->user()->id, $data['hanh_dong'], $data['ly_do'] ?? null, $data['chi_tiet_id'] ?? null);

        return to_route('reception.bookings.show', $phieu)->with('status', 'Đã cập nhật đơn đặt phòng.');
    }

    public function xuLy(Request $request, int $phieu, int $yeuCau, XuLyDoiNgay $change, XuLyHuyDon $cancel)
    {
        $data = $request->validate(['quyet_dinh' => ['required', Rule::in(['duyet', 'tu_choi'])],
            'ly_do' => ['required_if:quyet_dinh,tu_choi', 'nullable', 'string', 'max:1000']]);
        $item = DB::table('yeu_cau_doi_huy')->where('id', $yeuCau)->where('phieu_dat_phong_id', $phieu)->firstOrFail();
        if ($item->loai === 'doi_ngay') {
            $change->xuLy($yeuCau, $request->user()->id, $data['quyet_dinh'], $data['ly_do'] ?? null);
        } else {
            $cancel->xuLy($yeuCau, $request->user()->id, $data['quyet_dinh'], $data['ly_do'] ?? null);
        }

        return to_route('reception.bookings.show', $phieu)->with('status', 'Đã xử lý yêu cầu.');
    }

    public function choKhach(Request $request, string $ma, int $yeuCau, XuLyDoiNgay $change)
    {
        $item = $this->owned($request, $ma, $yeuCau);
        abort_unless($item->loai === 'doi_ngay' && $item->trang_thai === 'cho_xu_ly', 404);

        return Inertia::render('NguoiDung/DatPhong/BaoGiaDoiNgay', [
            'ma' => $ma, 'yeuCau' => $item, 'baoGia' => $change->baoGia($yeuCau),
        ]);
    }

    public function dongY(Request $request, string $ma, int $yeuCau, XuLyDoiNgay $change)
    {
        $this->owned($request, $ma, $yeuCau);
        $data = $request->validate(['ma_bao_gia' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/']]);
        $change->dongY($yeuCau, $request->user()->id, $data['ma_bao_gia']);

        return to_route('bookings.show', $ma)->with('status', 'Đã ghi nhận đồng ý báo giá đổi ngày.');
    }

    private function owned(Request $request, string $ma, int $id): object
    {
        return DB::table('yeu_cau_doi_huy as y')->join('phieu_dat_phong as p', 'p.id', '=', 'y.phieu_dat_phong_id')
            ->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')->where('p.ma', $ma)
            ->where('y.id', $id)->where('k.nguoi_dung_id', $request->user()->id)->select('y.*')->firstOrFail();
    }
}
