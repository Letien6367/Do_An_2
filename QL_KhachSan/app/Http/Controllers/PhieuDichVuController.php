<?php

namespace App\Http\Controllers;

use App\Services\DichVuLuuTru;
use Illuminate\Http\Request;

class PhieuDichVuController extends Controller
{
    public function store(Request $request, int $phieu, int $chiTiet, DichVuLuuTru $service)
    {
        $data = $request->validate(['dich_vu_id' => ['required', 'integer', 'exists:dich_vu,id'],
            'so_luong' => ['required', 'integer', 'between:1,1000'],
            'ma_yeu_cau' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9-]+$/']]);
        $service->them($phieu, $chiTiet, $data['dich_vu_id'], $data['so_luong'], $data['ma_yeu_cau'], $request->user()->id);

        return back()->with('status', 'Đã thêm dịch vụ cho phòng.');
    }

    public function xuLy(Request $request, int $phieu, int $chiTiet, int $phieuDichVu, DichVuLuuTru $service)
    {
        $data = $request->validate(['trang_thai' => ['required', 'in:da_phuc_vu,da_huy']]);
        $service->xuLy($phieu, $chiTiet, $phieuDichVu, $data['trang_thai'], $request->user()->id);

        return back()->with('status', 'Đã cập nhật phiếu dịch vụ.');
    }
}
