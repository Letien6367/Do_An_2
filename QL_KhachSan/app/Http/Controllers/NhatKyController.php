<?php

namespace App\Http\Controllers;

use App\Http\Requests\TraNhatKyRequest;
use App\Services\NhatKyThaoTac;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NhatKyController extends Controller
{
    public function index(TraNhatKyRequest $request, NhatKyThaoTac $nhatKy): Response
    {
        $filters = $request->safe()->except('page');
        $query = DB::table('nhat_ky_thao_tac as n')
            ->leftJoin('nguoi_dung as u', 'u.id', '=', 'n.nguoi_thuc_hien_id')
            ->leftJoin('phieu_dat_phong as p', 'p.id', '=', 'n.phieu_dat_phong_id')
            ->select('n.*', 'u.ten as ten_nguoi_thuc_hien', 'p.ma as ma_phieu');
        foreach (['hanh_dong', 'loai_doi_tuong', 'nguoi_thuc_hien_id'] as $column) {
            if ($request->filled($column)) {
                $query->where('n.'.$column, $filters[$column]);
            }
        }
        if ($request->filled('ma_phieu')) {
            $query->where('p.ma', $filters['ma_phieu']);
        }
        if ($request->filled('tu_ngay')) {
            $query->where('n.thoi_diem_tao', '>=', CarbonImmutable::parse($filters['tu_ngay'], 'Asia/Ho_Chi_Minh')->startOfDay()->utc());
        }
        if ($request->filled('den_ngay')) {
            $query->where('n.thoi_diem_tao', '<', CarbonImmutable::parse($filters['den_ngay'], 'Asia/Ho_Chi_Minh')->startOfDay()->addDay()->utc());
        }
        $logs = $query->orderByDesc('n.thoi_diem_tao')->orderByDesc('n.id')->paginate(20)->withQueryString();
        $logs->through(function ($log) use ($nhatKy) {
            $log->noi_dung_thay_doi = $nhatKy->loaiBoBiMat(json_decode($log->noi_dung_thay_doi, true, 512, JSON_THROW_ON_ERROR));
            $log->thoi_diem_tao = CarbonImmutable::parse($log->thoi_diem_tao, 'UTC')->toIso8601String();

            return $log;
        });

        return Inertia::render('QuanTri/NhatKy/DanhSach', [
            'nhatKy' => $logs,
            'boLoc' => $filters,
            'hanhDong' => DB::table('nhat_ky_thao_tac')->distinct()->orderBy('hanh_dong')->pluck('hanh_dong'),
            'loaiDoiTuong' => DB::table('nhat_ky_thao_tac')->distinct()->orderBy('loai_doi_tuong')->pluck('loai_doi_tuong'),
            'tacNhan' => DB::table('nguoi_dung')->whereIn('id', DB::table('nhat_ky_thao_tac')->select('nguoi_thuc_hien_id'))
                ->orderBy('ten')->get(['id', 'ten']),
        ]);
    }
}
