<?php

namespace App\Http\Controllers;

use App\Services\ChuyenPhongLuuTru;
use App\Services\GiaHanLuuTru;
use Illuminate\Http\Request;

class VanHanhLuuTruController extends Controller
{
    public function chuyen(Request $request, int $phieu, int $chiTiet, ChuyenPhongLuuTru $service)
    {
        $data = $request->validate(['phong_id' => ['required', 'integer', 'exists:phong,id'],
            'ly_do' => ['required', 'string', 'max:1000']]);
        $service->chuyen($phieu, $chiTiet, (int) $data['phong_id'], trim($data['ly_do']), $request->user()->id);

        return back()->with('status', 'Đã chuyển phòng và tạo việc dọn phòng cũ.');
    }

    public function baoGiaGiaHan(Request $request, int $phieu, int $chiTiet, GiaHanLuuTru $service)
    {
        $data = $request->validate(['ngay_tra_moi' => ['required', 'date_format:Y-m-d']]);
        $quote = $service->baoGia($phieu, $chiTiet, $data['ngay_tra_moi']);
        $request->session()->put("gia_han.$phieu.$chiTiet", $quote);

        return back()->with('status', 'Đã tính giá gia hạn. Hãy kiểm tra và xác nhận.');
    }

    public function giaHan(Request $request, int $phieu, int $chiTiet, GiaHanLuuTru $service)
    {
        $quote = $request->session()->get("gia_han.$phieu.$chiTiet");
        if (! $quote) {
            return back()->withErrors(['ngay_tra_moi' => 'Vui lòng xem báo giá gia hạn trước.']);
        }
        $service->xacNhan($phieu, $chiTiet, $quote['ngay_tra_moi'], $quote['ma_bao_gia'], $request->user()->id);
        $request->session()->forget("gia_han.$phieu.$chiTiet");

        return back()->with('status', 'Đã gia hạn phòng.');
    }
}
