<?php

namespace App\Http\Controllers;

use App\Models\LoaiPhong;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KhuVucController extends Controller
{
    public function leTan(Request $request): Response
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $rooms = DB::table('chi_tiet_dat_phong as d')->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru'])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as n')
                ->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')->where('n.trang_thai', 'da_giu_cho'));

        return Inertia::render('LeTan/TrangChu', ['taiKhoan' => $request->user()->only('ten', 'email'),
            'choDuyet' => DB::table('phieu_dat_phong')->where('trang_thai', 'cho_xac_nhan')->count(),
            'choNhan' => (clone $rooms)->where('d.ngay_nhan_phong', $today)->whereNull('d.thoi_diem_nhan_phong')->count(),
            'choTra' => (clone $rooms)->where('d.ngay_tra_phong', $today)->whereNotNull('d.thoi_diem_nhan_phong')->whereNull('d.thoi_diem_tra_phong')->count(),
        ]);
    }

    public function quanTri(Request $request): Response
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->startOfDay();
        $fromUtc = $today->utc();
        $untilUtc = $today->addDay()->utc();
        $bookedNights = DB::table('phieu_dat_phong as p')
            ->join('chi_tiet_dat_phong as d', 'd.phieu_dat_phong_id', '=', 'p.id')
            ->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('p.thoi_diem_tao', '>=', $fromUtc)->where('p.thoi_diem_tao', '<', $untilUtc)
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
            ->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])->count();
        $netCash = (int) DB::table('giao_dich_thanh_toan')->where('trang_thai', 'thanh_cong')
            ->where('thoi_diem_thanh_toan', '>=', $fromUtc)->where('thoi_diem_thanh_toan', '<', $untilUtc)
            ->selectRaw("COALESCE(SUM(CASE WHEN loai = 'hoan_tien' THEN -so_tien ELSE so_tien END), 0) AS thu_rong")
            ->value('thu_rong');

        $activity = NhatKyThaoTac::suKienQuanTrong()
            ->leftJoin('nguoi_dung as u', 'u.id', '=', 'n.nguoi_thuc_hien_id')
            ->orderByDesc('n.thoi_diem_tao')->orderByDesc('n.id')
            ->limit(5)->get(['n.id', 'n.hanh_dong', 'n.thoi_diem_tao', 'u.ten as nguoi_thuc_hien'])
            ->map(function ($log) {
                $log->thoi_diem_tao = CarbonImmutable::parse($log->thoi_diem_tao, 'UTC')->toIso8601String();

                return $log;
            });

        return Inertia::render('QuanTri/TrangChu', [
            'taiKhoan' => $request->user()->only('ten', 'email'),
            'ngayBaoCao' => $today->toDateString(),
            'tongQuan' => [
                'phong_dang_mo' => DB::table('phong')->where('dang_hoat_dong', true)->count(),
                'dem_phong_hom_nay' => $bookedNights,
                'thuc_thu_hom_nay' => $netCash,
                'loai_phong' => LoaiPhong::count(),
                'dang_mo_ban' => LoaiPhong::where('dang_hoat_dong', true)->count(),
                'nhan_vien' => User::where('dang_hoat_dong', true)->count(),
            ],
            'hoatDong' => $activity,
        ]);
    }
}
