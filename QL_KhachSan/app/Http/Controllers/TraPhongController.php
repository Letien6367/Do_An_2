<?php

namespace App\Http\Controllers;

use App\Services\TraPhongLuuTru;
use Illuminate\Http\Request;

class TraPhongController extends Controller
{
    public function __invoke(Request $request, int $phieu, int $chiTiet, TraPhongLuuTru $service)
    {
        $service->tra($phieu, $chiTiet, $request->user()->id);

        return to_route('reception.bookings.show', $phieu)->with('status', 'Đã trả phòng. Xem sổ thu để quyết toán.');
    }
}
