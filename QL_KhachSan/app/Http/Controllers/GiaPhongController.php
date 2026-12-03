<?php

namespace App\Http\Controllers;

use App\Http\Requests\GiaPhongRequest;
use App\Models\LoaiPhong;
use App\Services\QuanLyGiaPhong;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GiaPhongController extends Controller
{
    public function index(GiaPhongRequest $request, QuanLyGiaPhong $service)
    {
        $data = $request->validated();
        $preview = $request->has('preview') ? $service->ngayApDung($data) : null;
        $prices = DB::table('gia_phong_theo_ngay as g')->join('loai_phong as l', 'l.id', '=', 'g.loai_phong_id')
            ->select('g.*', 'l.ten as ten_loai_phong');
        if ($request->has('preview')) {
            $prices->where('g.loai_phong_id', $data['loai_phong_id'])
                ->whereBetween('g.ngay_luu_tru', [$data['tu_ngay'], $data['den_ngay']]);
        }

        return Inertia::render('QuanTri/GiaPhong/DanhSach', [
            'loaiPhong' => LoaiPhong::orderBy('ten')->get(['id', 'ten', 'gia_co_ban']),
            'giaPhong' => $prices->orderByDesc('g.ngay_luu_tru')->orderBy('g.loai_phong_id')->paginate(20)->withQueryString(),
            'boLoc' => $data,
            'xemTruoc' => $preview === null ? null : ['so_ngay' => count($preview), 'ngay' => array_slice($preview, 0, 50)],
        ]);
    }

    public function store(GiaPhongRequest $request, QuanLyGiaPhong $service)
    {
        $count = $service->apDung($request->user()->id, $request->validated());

        return to_route('admin.prices')->with('status', "Đã áp giá cho $count ngày.");
    }
}
