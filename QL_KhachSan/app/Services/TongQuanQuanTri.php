<?php

namespace App\Services;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TongQuanQuanTri
{
    public function __construct(private BaoCaoDoanhThu $report, private TongQuanLeTan $desk) {}

    public function homNay(): array
    {
        $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $today = $now->startOfDay();
        $month = $today->startOfMonth();
        $from = $month->min($today->subDays(6));
        $periods = $this->report->theoKy($from->toDateString(), $today->toDateString());
        $daily = $periods[array_key_last($periods)];
        $shift = $this->desk->homNay($now);
        $rooms = $shift['phong'];
        $fromUtc = $today->utc();
        $untilUtc = $today->addDay()->utc();
        $bookedNights = DB::table('phieu_dat_phong as p')
            ->join('chi_tiet_dat_phong as d', 'd.phieu_dat_phong_id', '=', 'p.id')
            ->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('p.thoi_diem_tao', '>=', $fromUtc)->where('p.thoi_diem_tao', '<', $untilUtc)
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
            ->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])->count();
        $orders = DB::table('phieu_dat_phong')
            ->where('thoi_diem_tao', '>=', $month->utc())->where('thoi_diem_tao', '<', $untilUtc)
            ->selectRaw('trang_thai, kenh_dat, COUNT(*) as so_don, SUM(thoi_diem_tao >= ?) as hom_nay', [$fromUtc])
            ->groupBy('trang_thai', 'kenh_dat')->get();
        $refunds = DB::table('giao_dich_thanh_toan')->where('loai', 'hoan_tien')->where('trang_thai', 'cho_xu_ly')
            ->orderBy('id')->get(['id', 'phieu_dat_phong_id', 'so_tien']);
        $staff = User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])
            ->selectRaw('vai_tro, COUNT(*) as tong, SUM(dang_hoat_dong) as hoat_dong')
            ->groupBy('vai_tro')->get()->keyBy('vai_tro');
        $reception = $staff->get('le_tan');
        $customers = KhachHang::selectRaw('COUNT(*) as tong, COUNT(nguoi_dung_id) as co_tai_khoan')->first();

        $activity = NhatKyThaoTac::suKienQuanTrong()
            ->leftJoin('nguoi_dung as u', 'u.id', '=', 'n.nguoi_thuc_hien_id')
            ->orderByDesc('n.thoi_diem_tao')->orderByDesc('n.id')
            ->limit(5)->get(['n.id', 'n.hanh_dong', 'n.thoi_diem_tao', 'u.ten as nguoi_thuc_hien'])
            ->map(function ($log) {
                $log->thoi_diem_tao = CarbonImmutable::parse($log->thoi_diem_tao, 'UTC')->toIso8601String();

                return $log;
            });

        return [
            'ngayBaoCao' => $today->toDateString(),
            'capNhat' => $now->format('H:i'),
            'tongQuan' => [
                'phong_dang_mo' => $rooms->count(),
                'dem_phong_hom_nay' => $bookedNights,
                'don_hom_nay' => (int) $orders->sum('hom_nay'),
                'thuc_thu_hom_nay' => $daily['thu_rong'],
                'doanh_thu_hom_nay' => $daily['doanh_thu'],
                'so_hoa_don' => $daily['so_hoa_don'],
                'da_hoan' => $daily['hoan'],
                'loai_phong' => LoaiPhong::count(),
                'dang_mo_ban' => LoaiPhong::where('dang_hoat_dong', true)->count(),
                'nhan_vien' => (int) $staff->sum('hoat_dong'),
                'le_tan' => (int) ($reception?->tong ?? 0),
                'le_tan_hoat_dong' => (int) ($reception?->hoat_dong ?? 0),
                'khach_hang' => (int) $customers->tong,
                'khach_co_tai_khoan' => (int) $customers->co_tai_khoan,
            ],
            'theoNgay' => collect($periods)->map(fn ($day) => [
                'ky' => $day['ky'], 'doanh_thu' => $day['doanh_thu'], 'thu_rong' => $day['thu_rong'],
            ]),
            'donThang' => [
                'truc_tuyen' => (int) $orders->where('kenh_dat', 'truc_tuyen')->sum('so_don'),
                'tai_quay' => (int) $orders->where('kenh_dat', 'tai_quay')->sum('so_don'),
                'trang_thai' => $orders->groupBy('trang_thai')->map(fn ($rows) => (int) $rows->sum('so_don')),
            ],
            'dotDenKeTiep' => $shift['dotDenKeTiep'],
            'tinhTrang' => [
                'dang_o' => $rooms->where('dang_o', true)->count(),
                'da_xep' => $rooms->where('da_xep', true)->count(),
                'trong_sach' => $rooms->where('trong_sach', true)->count(),
                'don_phong' => $rooms->whereIn('trang_thai_ve_sinh', ['can_don', 'dang_don'])->count(),
                'bao_tri_su_co' => $rooms->filter(fn ($room) => $room['bao_tri'] || $room['su_co'])->count(),
            ],
            'choXuLy' => [
                'xac_nhan' => $shift['choDuyet'], 'doi_huy' => $shift['donDoiHuy'],
                'cho_nhan' => $shift['choNhan'], 'cho_tra' => $shift['choTra'],
                'chua_xep' => $shift['chuaXep'], 'qua_ngay_tra' => $shift['quaNgayTra']->count(),
                'hoan_tien' => $refunds,
            ],
            'hoatDong' => $activity,
        ];
    }
}
