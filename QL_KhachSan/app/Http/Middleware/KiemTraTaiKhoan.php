<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class KiemTraTaiKhoan
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $user->refresh();
            if (! $user->dang_hoat_dong || ! array_key_exists($user->vai_tro, config('phan_quyen'))) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return to_route('login')->with('status', 'Tài khoản đã bị khóa hoặc quyền truy cập đã thay đổi. Vui lòng liên hệ quản trị viên.');
            }
        }

        return $next($request);
    }
}
