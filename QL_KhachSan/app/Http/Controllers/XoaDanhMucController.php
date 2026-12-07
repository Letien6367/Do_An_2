<?php

namespace App\Http\Controllers;

use App\Services\QuanLyPhong;
use App\Services\XoaDanhMuc;
use Illuminate\Http\Request;

class XoaDanhMucController extends Controller
{
    public function destroy(Request $request, string $loai, int $id, XoaDanhMuc $service)
    {
        $table = match ($loai) {
            'loai-phong' => 'loai_phong', 'phong' => 'phong',
            'khuyen-mai' => 'khuyen_mai', 'khach-hang' => 'khach_hang',
        };
        if ($table === 'phong') {
            app(QuanLyPhong::class)->xoa($id, $request->user()->id);
        } else {
            $service->xoa($table, $id, $request->user()->id);
        }
        $route = match ($table) {
            'loai_phong' => 'admin.room-types', 'phong' => 'admin.rooms',
            'khuyen_mai' => 'admin.promotions', 'khach_hang' => 'reception.customers',
        };

        return to_route($route)->with('status', 'Đã xử lý xóa.');
    }

    public function price(Request $request, int $id, string $ngay, XoaDanhMuc $service)
    {
        validator(['ngay' => $ngay], ['ngay' => ['required', 'date_format:Y-m-d']])->validate();
        $service->goGia($id, $ngay, $request->user()->id);

        return back()->with('status', 'Đã gỡ giá riêng. Báo giá mới dùng giá cơ bản cho ngày này.');
    }
}
