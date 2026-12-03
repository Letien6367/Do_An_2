<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KhuVucController extends Controller
{
    public function leTan(Request $request): Response
    {
        return Inertia::render('LeTan/TrangChu', ['taiKhoan' => $request->user()->only('ten', 'email')]);
    }

    public function quanTri(Request $request): Response
    {
        return Inertia::render('QuanTri/TrangChu', ['taiKhoan' => $request->user()->only('ten', 'email')]);
    }
}
