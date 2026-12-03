<?php

namespace App\Http\Controllers;

use App\Services\BaoGiaPhong;
use Illuminate\Http\Request;

class BaoGiaController extends Controller
{
    public function __invoke(Request $request, BaoGiaPhong $service)
    {
        return response()->json($service->tinh($request->only('phong', 'ma_khuyen_mai'), $request->user()));
    }
}
