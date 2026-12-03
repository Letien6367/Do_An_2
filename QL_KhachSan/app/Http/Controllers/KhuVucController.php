<?php

namespace App\Http\Controllers;

use App\Models\LoaiPhong;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KhuVucController extends Controller
{
    public function leTan(Request $request): Response
    {
        return Inertia::render('LeTan/TrangChu', ['taiKhoan' => $request->user()->only('ten', 'email')]);
    }

    public function quanTri(Request $request): Response
    {
        $activity = DB::table('nhat_ky_thao_tac as n')
            ->leftJoin('nguoi_dung as u', 'u.id', '=', 'n.nguoi_thuc_hien_id')
            ->orderByDesc('n.thoi_diem_tao')->orderByDesc('n.id')
            ->limit(5)->get(['n.id', 'n.hanh_dong', 'n.thoi_diem_tao', 'u.ten as nguoi_thuc_hien'])
            ->map(function ($log) {
                $log->thoi_diem_tao = CarbonImmutable::parse($log->thoi_diem_tao, 'UTC')->toIso8601String();

                return $log;
            });

        return Inertia::render('QuanTri/TrangChu', [
            'taiKhoan' => $request->user()->only('ten', 'email'),
            'tongQuan' => [
                'loai_phong' => LoaiPhong::count(),
                'dang_mo_ban' => LoaiPhong::where('dang_hoat_dong', true)->count(),
                'nhan_vien' => User::whereIn('vai_tro', ['quan_tri_vien', 'le_tan'])
                    ->where('dang_hoat_dong', true)->count(),
            ],
            'hoatDong' => $activity,
        ]);
    }
}
