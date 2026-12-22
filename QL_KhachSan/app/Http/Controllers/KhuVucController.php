<?php

namespace App\Http\Controllers;

use App\Services\TongQuanLeTan;
use App\Services\TongQuanQuanTri;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KhuVucController extends Controller
{
    public function leTan(Request $request, TongQuanLeTan $tongQuan): Response
    {
        return Inertia::render('LeTan/TrangChu', [
            'taiKhoan' => $request->user()->only('ten', 'email'),
            ...$tongQuan->homNay(),
        ]);
    }

    public function quanTri(Request $request, TongQuanQuanTri $tongQuan): Response
    {
        return Inertia::render('QuanTri/TrangChu', [
            'taiKhoan' => $request->user()->only('ten', 'email'),
            ...$tongQuan->homNay(),
        ]);
    }
}
