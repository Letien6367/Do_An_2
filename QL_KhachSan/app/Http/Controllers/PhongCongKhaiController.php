<?php

namespace App\Http\Controllers;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use App\Services\BaoGiaPhong;
use App\Services\TimPhong;
use App\Services\TonPhong;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PhongCongKhaiController extends Controller
{
    public function index(Request $request, TimPhong $search, BaoGiaPhong $prices, TonPhong $stock)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $filter = $request->filled('ngay_nhan') ? $search->boLoc($request->all()) : null;
        if ($filter) {
            $query = LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->orderBy('id');
            $results = $query->get()->map(fn ($type) => $search->ketQua($type, $filter, $prices, $stock, $request->user()))
                ->filter()->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $rooms = new LengthAwarePaginator($results->forPage($page, 12)->values(), $results->count(), 12, $page,
                ['path' => $request->url(), 'query' => $request->query()]);
        } else {
            $rooms = LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->orderBy('id')->paginate(12);
        }

        return Inertia::render('NguoiDung/LoaiPhong/DanhSach', [
            'loaiPhong' => $rooms,
            'boLoc' => $filter,
            'tienNghi' => LoaiPhong::where('dang_hoat_dong', true)->get(['tien_nghi'])->flatMap(fn ($room) => $room->tien_nghi ?? [])->unique()->sort()->values(),
        ]);
    }

    public function show(int $loaiPhong, Request $request, TimPhong $search, BaoGiaPhong $prices, TonPhong $stock)
    {
        $type = LoaiPhong::where('dang_hoat_dong', true)->findOrFail($loaiPhong);
        $filter = $request->filled('ngay_nhan') ? $search->boLoc($request->all()) : null;

        return Inertia::render('NguoiDung/LoaiPhong/ChiTiet', [
            'loaiPhong' => $type,
            'chinhSach' => ChinhSachDatPhong::where('dang_hoat_dong', true)->orderByDesc('id')->first(),
            'luuTru' => config('khach_san'),
            'boLoc' => $filter,
            'ketQua' => $filter ? $search->ketQua($type, $filter, $prices, $stock, $request->user()) : null,
            'danhGia' => DB::table('phieu_dat_phong as p')
                ->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
                ->leftJoin('nguoi_dung as n', 'n.id', '=', 'k.nguoi_dung_id')
                ->where('p.trang_thai', 'da_hoan_tat')
                ->whereNotNull('p.so_sao')->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('chi_tiet_dat_phong as d')->whereColumn('d.phieu_dat_phong_id', 'p.id')
                ->where('d.loai_phong_id', $type->id))
                ->orderByDesc('p.thoi_diem_danh_gia')->limit(10)
                ->get(['n.ten as ten_nguoi_danh_gia', 'p.so_sao', 'p.binh_luan', 'p.thoi_diem_danh_gia', 'p.noi_dung_phan_hoi']),
        ]);
    }
}
