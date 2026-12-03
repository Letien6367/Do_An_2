<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChinhSachRequest;
use App\Models\ChinhSachDatPhong;
use App\Services\XuatBanChinhSach;
use Inertia\Inertia;

class ChinhSachController extends Controller
{
    public function index()
    {
        $current = ChinhSachDatPhong::where('dang_hoat_dong', true)->orderByDesc('id')->first();

        return Inertia::render('QuanTri/ChinhSach/DanhSach', [
            'chinhSach' => ChinhSachDatPhong::orderByDesc('id')->paginate(10),
            'hienHanhId' => $current?->id,
            'hienHanh' => $current,
        ]);
    }

    public function store(ChinhSachRequest $request, XuatBanChinhSach $service)
    {
        $service->xuatBan($request->user()->id, $request->validated());

        return to_route('admin.policies')->with('status', 'Đã xuất bản phiên bản chính sách mới.');
    }
}
