<?php

namespace App\Http\Controllers;

use App\Services\SoDoPhong;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BangLeTanController extends Controller
{
    public function __invoke(Request $request, SoDoPhong $soDo)
    {
        $data = $request->validate(['ngay' => ['nullable', 'date_format:Y-m-d'],
            'tim' => ['nullable', 'string', 'max:100'], 'den_page' => ['nullable', 'integer', 'min:1'],
            'di_page' => ['nullable', 'integer', 'min:1']]);
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $date = $data['ngay'] ?? $today->toDateString();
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
            ->whereIn('n.trang_thai', ['da_giu_cho', 'da_o'])->orderByDesc('n.ngay_luu_tru')->limit(1)->select('r.so_phong');
        $arrivals = (clone $base)->addSelect(['so_phong' => $roomNumber])->where('d.ngay_nhan_phong', $date)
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

        $map = $soDo->theoNgay($today, $date);
        $unassigned = $map['luuTru']->whereNull('phong_id')->whereNull('thoi_diem_nhan_phong')
            ->groupBy('loai_phong_id')->map(fn ($items, $typeId) => [
                'loai_phong_id' => (int) $typeId,
                'ten_loai_phong' => $items->first()->ten_loai_phong,
                'so_phong_chua_xep' => $items->count(),
            ])->values();

        return Inertia::render('LeTan/BangPhong', [
            'ngay' => $date, 'homNay' => $today->toDateString(), 'ngayMai' => $today->addDay()->toDateString(),
            'tim' => $term, 'khachDen' => $arrivals, 'khachDi' => $departures,
            'phong' => $map['phong'], 'chuaXep' => $unassigned, 'dotDenKeTiep' => $map['dotDenKeTiep'],
        ]);
    }
}
