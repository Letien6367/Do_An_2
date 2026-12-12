<?php

namespace App\Http\Controllers;

use App\Services\XuLyHuyDon;
use Illuminate\Http\Request;

class KhongDenController extends Controller
{
    public function __invoke(Request $request, int $phieu, XuLyHuyDon $service)
    {
        $data = $request->validate(['chi_tiet_id' => ['nullable', 'integer', 'min:1']]);
        $service->khongDen($phieu, $request->user()->id, $data['chi_tiet_id'] ?? null);

        return to_route('reception.bookings.show', $phieu)->with('status', 'Đã đánh dấu khách không đến.');
    }
}
