<?php

namespace App\Http\Controllers;

use App\Http\Requests\DatLaiMatKhauRequest;
use App\Http\Requests\QuenMatKhauRequest;
use App\Services\KhoiPhucMatKhau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MatKhauController extends Controller
{
    public function guiMa(QuenMatKhauRequest $request, KhoiPhucMatKhau $service)
    {
        $email = $request->validated('email');
        $request->session()->forget('reset_grant');
        $sameEmail = $request->session()->get('reset_email') === $email;
        if (! $sameEmail || $request->session()->get('reset_resend_at', 0) <= now()->timestamp) {
            $request->session()->put('reset_resend_at', now()->addMinute()->timestamp);
        }
        $request->session()->put('reset_email', $email);
        try {
            $service->gui($email);
        } catch (TransportExceptionInterface) {
            Log::warning('Không gửi được thư OTP. Kiểm tra cấu hình SMTP.');
        }

        return to_route('password.otp')->with('status', 'Nếu email thuộc tài khoản đang hoạt động, bạn sẽ nhận được mã OTP.');
    }

    public function nhapMa(Request $request)
    {
        $email = $request->session()->get('reset_email');

        return $email ? Inertia::render('TaiKhoan/XacMinhOtp', ['email' => $email,
            'giayCho' => max(0, $request->session()->get('reset_resend_at', 0) - now()->timestamp)]) : to_route('password.request');
    }

    public function xacMinh(Request $request, KhoiPhucMatKhau $service)
    {
        $data = $request->validate(['otp' => ['required', 'string', 'regex:/^[0-9]{6}$/D']], [
            'otp.required' => 'Vui lòng nhập mã OTP.', 'otp.regex' => 'Mã OTP gồm 6 chữ số.',
        ]);
        $grant = $service->xacMinh((string) $request->session()->get('reset_email'), $data['otp']);
        if (! $grant) {
            throw ValidationException::withMessages(['otp' => 'Mã không hợp lệ hoặc đã hết hạn. Kiểm tra mã mới nhất hoặc yêu cầu gửi lại.']);
        }
        $request->session()->regenerate();
        $request->session()->put('reset_grant', $grant);

        return to_route('password.reset');
    }

    public function nhapMatKhau(Request $request)
    {
        return $request->session()->has('reset_grant')
            ? Inertia::render('TaiKhoan/DatLaiMatKhau', ['email' => $request->session()->get('reset_email')])
            : to_route('password.request');
    }

    public function datLai(DatLaiMatKhauRequest $request, KhoiPhucMatKhau $service)
    {
        $ok = $service->datLai((string) $request->session()->get('reset_email'),
            (string) $request->session()->get('reset_grant'), $request->validated('password'));
        $request->session()->forget(['reset_email', 'reset_grant']);
        if (! $ok) {
            return to_route('password.request')->with('status', 'Phiên xác minh đã hết hiệu lực. Vui lòng yêu cầu mã OTP mới.');
        }

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
