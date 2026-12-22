<?php

namespace App\Http\Controllers;

use App\Services\BaoCaoDoanhThu;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BaoCaoDoanhThuController extends Controller
{
    public function __invoke(Request $request, BaoCaoDoanhThu $report)
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $filters = $request->validate([
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d'],
            'nhom' => ['nullable', Rule::in(['ngay', 'thang'])],
        ]);
        $start = $filters['tu_ngay'] ?? $today->startOfMonth()->toDateString();
        $end = $filters['den_ngay'] ?? $today->toDateString();
        $group = $filters['nhom'] ?? 'ngay';
        if ($end < $start || CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) > 366) {
            throw ValidationException::withMessages(['den_ngay' => 'Khoảng ngày phải tăng dần và không quá 366 ngày.']);
        }
        $periods = collect($report->theoKy($start, $end, $group));

        return Inertia::render('QuanTri/BaoCao/DoanhThu', [
            'boLoc' => ['tu_ngay' => $start, 'den_ngay' => $end, 'nhom' => $group],
            'chiTiet' => $periods,
            'soHoaDon' => $periods->sum('so_hoa_don'),
            'locNhanh' => [
                'hom_nay' => ['tu_ngay' => $today->toDateString(), 'den_ngay' => $today->toDateString()],
                'bay_ngay' => ['tu_ngay' => $today->subDays(6)->toDateString(), 'den_ngay' => $today->toDateString()],
                'thang_nay' => ['tu_ngay' => $today->startOfMonth()->toDateString(), 'den_ngay' => $today->toDateString()],
            ],
            'doanhThu' => ['phong' => $periods->sum('phong'), 'dich_vu' => $periods->sum('dich_vu'),
                'phi_huy' => $periods->sum('phi_huy'), 'tong' => $periods->sum('doanh_thu')],
            'dongTien' => ['coc' => $periods->sum('coc'), 'thu_them' => $periods->sum('thu_them'),
                'hoan' => $periods->sum('hoan'), 'thu_rong' => $periods->sum('thu_rong')],
        ]);
    }
}
