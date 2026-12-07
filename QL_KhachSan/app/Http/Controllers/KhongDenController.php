<?php

namespace App\Http\Controllers;

use App\Services\XuLyHuyDon;
use Illuminate\Http\Request;

class KhongDenController extends Controller
{
    public function __invoke(Request $request, int $phieu, XuLyHuyDon $service)
    {
        $service->khongDen($phieu, $request->user()->id);

        return to_route('reception.bookings.show', $phieu)->with('status', 'Đã đánh dấu khách không đến.');
    }
}
