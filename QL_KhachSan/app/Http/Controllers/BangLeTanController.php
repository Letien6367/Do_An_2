<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BangLeTanController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['ngay' => ['nullable', 'date_format:Y-m-d'],
            'tim' => ['nullable', 'string', 'max:100'], 'den_page' => ['nullable', 'integer', 'min:1'],
            'di_page' => ['nullable', 'integer', 'min:1']]);
        $date = $data['ngay'] ?? CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $dayStart = CarbonImmutable::parse($date, 'Asia/Ho_Chi_Minh')->startOfDay()->utc();
        $dayEnd = $dayStart->addDay();
        $term = trim($data['tim'] ?? '');
        $base = DB::table('chi_tiet_dat_phong as d')->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->join('loai_phong as l', 'l.id', '=', 'd.loai_phong_id')
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('dem_luu_tru as active')
                ->whereColumn('active.chi_tiet_dat_phong_id', 'd.id')->whereIn('active.trang_thai', ['da_giu_cho', 'da_o']))
            ->select('d.id', 'd.phieu_dat_phong_id', 'd.ngay_nhan_phong', 'd.ngay_tra_phong',
                'd.thoi_diem_nhan_phong', 'd.thoi_diem_tra_phong', 'p.ma', 'p.ten_lien_he',
                'p.so_dien_thoai_lien_he', 'p.trang_thai', 'l.ten as ten_loai_phong');
        if ($term !== '') {
            $escaped = addcslashes($term, '%_\\');
            $base->where(fn ($q) => $q->where('p.ma', 'like', "%$escaped%")
                ->orWhere('p.ten_lien_he', 'like', "%$escaped%")
                ->orWhere('p.so_dien_thoai_lien_he', 'like', "%$escaped%"));
        }
        $roomNumber = DB::table('dem_luu_tru as n')->join('phong as r', 'r.id', '=', 'n.phong_duoc_xep_id')
            ->whereColumn('n.chi_tiet_dat_phong_id', 'd.id')->where('n.ngay_luu_tru', '<=', $date)
            ->orderByDesc('n.ngay_luu_tru')->limit(1)->select('r.so_phong');
        $arrivals = (clone $base)->addSelect(['so_phong' => $roomNumber])->where('d.ngay_nhan_phong', $date)
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru'])
            ->orderBy('d.id')->paginate(20, ['*'], 'den_page')->withQueryString();
        $checkoutRoom = DB::table('nhat_ky_thao_tac as a')->join('phong as r', function ($join) {
            $join->whereRaw("r.id = JSON_UNQUOTE(JSON_EXTRACT(a.noi_dung_thay_doi, '$.sau.phong_id'))");
        })->where('a.hanh_dong', 'tra_phong')->where('a.loai_doi_tuong', 'chi_tiet_dat_phong')
            ->whereColumn('a.doi_tuong_id', 'd.id')->orderByDesc('a.id')->limit(1)->select('r.so_phong');
        $departures = (clone $base)->selectRaw('COALESCE(('.$checkoutRoom->toSql().'), ('.$roomNumber->toSql().')) AS so_phong',
            [...$checkoutRoom->getBindings(), ...$roomNumber->getBindings()])->where(function ($query) use ($date, $dayStart, $dayEnd) {
            $query->where(function ($scheduled) use ($date) {
                $scheduled->where('d.ngay_tra_phong', $date)->whereNull('d.thoi_diem_tra_phong');
            })->orWhere(function ($actual) use ($dayStart, $dayEnd) {
                $actual->where('d.thoi_diem_tra_phong', '>=', $dayStart)
                    ->where('d.thoi_diem_tra_phong', '<', $dayEnd);
            });
        })
            ->orderBy('d.id')->paginate(20, ['*'], 'di_page')->withQueryString();

        $rooms = DB::table('phong as r')->join('loai_phong as l', 'l.id', '=', 'r.loai_phong_id')
            ->orderBy('r.tang')->orderBy('r.so_phong')->get(['r.id', 'r.loai_phong_id', 'r.so_phong',
                'r.tang', 'r.trang_thai_ve_sinh', 'r.dang_hoat_dong', 'l.ten as ten_loai_phong']);
        $maintenance = DB::table('cong_viec_phong')->where('loai', 'bao_tri')->where('trang_thai', '<>', 'da_huy')
            ->where('ngay_bat_dau', '<=', $date)->where('ngay_ket_thuc', '>', $date)
            ->whereIn('phong_id', $rooms->pluck('id'))->get()->keyBy('phong_id');
        $nights = DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->join('phieu_dat_phong as p', 'p.id', '=', 'd.phieu_dat_phong_id')
            ->where('n.ngay_luu_tru', $date)->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])
            ->whereIn('p.trang_thai', ['da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'])
            ->where(function ($query) use ($dayEnd) {
                $query->whereNull('d.thoi_diem_tra_phong')->orWhere('d.thoi_diem_tra_phong', '>=', $dayEnd);
            })
            ->get(['n.loai_phong_id', 'n.phong_duoc_xep_id', 'n.trang_thai', 'p.id as phieu_id',
                'd.thoi_diem_nhan_phong']);
        $assigned = $nights->whereNotNull('phong_duoc_xep_id')->keyBy('phong_duoc_xep_id');
        $map = $rooms->map(function ($room) use ($maintenance, $assigned) {
            $stay = $assigned[$room->id] ?? null;

            return [...((array) $room), 'bao_tri' => isset($maintenance[$room->id]),
                'tinh_trang_luu_tru' => $stay ? ($stay->thoi_diem_nhan_phong ? 'dang_o' : 'da_xep') : 'trong',
                'phieu_id' => $stay?->phieu_id];
        });
        $unassigned = $nights->whereNull('phong_duoc_xep_id')->groupBy('loai_phong_id')
            ->map(fn ($items, $typeId) => ['loai_phong_id' => (int) $typeId,
                'ten_loai_phong' => $rooms->firstWhere('loai_phong_id', (int) $typeId)?->ten_loai_phong ?? 'Loại phòng #'.$typeId,
                'so_phong_chua_xep' => $items->count()])->values();

        return Inertia::render('LeTan/BangPhong', ['ngay' => $date, 'tim' => $term,
            'khachDen' => $arrivals, 'khachDi' => $departures,
            'phong' => $map, 'chuaXep' => $unassigned]);
    }
}
