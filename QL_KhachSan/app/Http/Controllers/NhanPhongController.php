<?php

namespace App\Http\Controllers;

use App\Services\NhanPhongTaiQuay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class NhanPhongController extends Controller
{
    public function show(Request $request, int $phieu, int $chiTiet, NhanPhongTaiQuay $service)
    {
        $detail = DB::table('chi_tiet_dat_phong as d')->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->where('d.id', $chiTiet)->where('d.phieu_dat_phong_id', $phieu)
            ->select('d.*', 'p.ma', 'p.trang_thai as trang_thai_don', 'l.ten as ten_loai_phong')->firstOrFail();
        $assigned = DB::table('dem_luu_tru as n')->join('phong as r', 'r.id', '=', 'n.phong_duoc_xep_id')
            ->where('n.chi_tiet_dat_phong_id', $chiTiet)
            ->orderByRaw('CASE WHEN n.ngay_luu_tru <= ? THEN 0 ELSE 1 END', [now('Asia/Ho_Chi_Minh')->toDateString()])
            ->orderByDesc('n.ngay_luu_tru')->first(['r.id', 'r.so_phong']);
        if ($detail->thoi_diem_tra_phong) {
            $lastRoom = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'tra_phong')
                ->where('loai_doi_tuong', 'chi_tiet_dat_phong')->where('doi_tuong_id', $chiTiet)
                ->value('noi_dung_thay_doi');
            $roomId = json_decode($lastRoom ?? '{}', true)['sau']['phong_id'] ?? null;
            $assigned = $roomId ? DB::table('phong')->find($roomId) : $assigned;
        }
        $available = $service->phongTrong($phieu, $chiTiet);
        $conditions = $service->dieuKienNhan($detail, $detail->trang_thai_don);

        return Inertia::render('LeTan/DonDatPhong/NhanPhong', [
            'chiTiet' => ['id' => $detail->id, 'phieu_id' => $phieu, 'ma' => $detail->ma,
                'ten_loai_phong' => $detail->ten_loai_phong, 'so_khach' => $detail->so_khach,
                'ngay_nhan' => $detail->ngay_nhan_phong, 'ngay_tra' => $detail->ngay_tra_phong,
                'danh_sach_khach' => json_decode($detail->danh_sach_khach, true),
                'so_phong' => $assigned?->so_phong, 'thoi_diem_nhan_phong' => $detail->thoi_diem_nhan_phong
                    ? CarbonImmutable::parse($detail->thoi_diem_nhan_phong, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : null,
                'con_giu_cho' => DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $chiTiet)->where('trang_thai', 'da_giu_cho')->exists(),
                'thoi_diem_tra_phong' => $detail->thoi_diem_tra_phong ? CarbonImmutable::parse($detail->thoi_diem_tra_phong, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : null,
                'trang_thai_don' => $detail->trang_thai_don],
            'phongTrong' => $available, 'coTheNhan' => $conditions['co_the_nhan'] && ! $conditions['nhan_som'],
            'coTheNhanSom' => $conditions['co_the_nhan'] && $conditions['nhan_som'],
            'dieuKienNhan' => $conditions,
            'phongChuyen' => $detail->thoi_diem_nhan_phong && ! $detail->thoi_diem_tra_phong
                ? DB::table('phong')->where('loai_phong_id', $detail->loai_phong_id)
                    ->where('dang_hoat_dong', true)->where('trang_thai_ve_sinh', 'sach')
                    ->where('id', '<>', $assigned?->id ?? 0)->orderBy('so_phong')->get()->filter(fn ($room) => $service->phongChuyenDuoc($detail, $room))
                    ->map(fn ($room) => ['id' => $room->id, 'so_phong' => $room->so_phong])->values() : [],
            'baoGiaGiaHan' => $request->session()->get("gia_han.$phieu.$chiTiet"),
            'dichVu' => DB::table('dich_vu')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten', 'don_vi_tinh', 'don_gia']),
            'phieuDichVu' => DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $chiTiet)
                ->orderByDesc('id')->get(['id', 'ten_dich_vu', 'so_luong', 'don_gia', 'trang_thai', 'thoi_diem_phuc_vu']),
        ]);
    }

    public function xep(Request $request, int $phieu, int $chiTiet, NhanPhongTaiQuay $service)
    {
        $data = $request->validate(['phong_id' => ['required', 'integer', 'exists:phong,id'],
            'danh_sach_khach' => ['required', 'array', 'list', 'min:1'],
            'danh_sach_khach.*' => ['required', 'string', 'max:150']]);
        $service->xep($phieu, $chiTiet, (int) $data['phong_id'], $request->user()->id, $data['danh_sach_khach']);

        return back()->with('status', 'Đã xếp phòng vật lý.');
    }

    public function nhan(Request $request, int $phieu, int $chiTiet, NhanPhongTaiQuay $service)
    {
        $data = $request->validate(['xac_nhan_som' => ['sometimes', 'boolean']]);
        $service->nhan($phieu, $chiTiet, $request->user()->id, (bool) ($data['xac_nhan_som'] ?? false));

        return back()->with('status', 'Đã ghi nhận khách nhận phòng.');
    }
}
