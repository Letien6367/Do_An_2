<?php

namespace App\Http\Controllers;

use App\Http\Requests\DangKyRequest;
use App\Http\Requests\DangNhapRequest;
use App\Models\KhachHang;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TaiKhoanController extends Controller
{
    public function dangKy(DangKyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        try {
            $user = DB::transaction(function () use ($data) {
                $user = User::create($data);
                KhachHang::create([
                    'nguoi_dung_id' => $user->id,
                    'ten' => $user->ten,
                    'email' => $user->email,
                    'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->sole()->id,
                ]);
                app(NhatKyThaoTac::class)->ghi('dang_ky', 'nguoi_dung', $user->id, $user->id, [], $user->only('ten', 'email'));

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
            }
            throw $e;
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function dangNhap(DangNhapRequest $request): RedirectResponse
    {
        try {
            $authenticated = Auth::attempt([...$request->validated(), 'dang_hoat_dong' => true]);
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'This password does not use the Bcrypt algorithm.') {
                throw $exception;
            }

            $authenticated = false;
        }

        if (! $authenticated) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu chưa đúng, hoặc tài khoản đã bị khóa.']);
        }
        $request->session()->regenerate();

        if (Auth::user()->vai_tro === 'khach_hang') {
            return redirect()->intended(route('home'));
        }

        return redirect()->route(match (Auth::user()->vai_tro) {
            'le_tan' => 'reception.home',
            'quan_tri_vien' => 'admin.home',
            default => 'home',
        });
    }

    public function dangXuat(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
