<?php

namespace App\Http\Controllers;

use App\Http\Requests\DatLaiMatKhauRequest;
use App\Http\Requests\DoiMatKhauRequest;
use App\Http\Requests\QuenMatKhauRequest;
use App\Services\KhoiPhucMatKhau;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MatKhauController extends Controller
{
    private const PHIEN_KHOI_PHUC = ['reset_email', 'reset_user_id', 'reset_grant', 'reset_resend_at'];

    public function doi(DoiMatKhauRequest $request, KhoiPhucMatKhau $service)
    {
        $service->doi($request->user()->id, $request->validated('current_password'), $request->validated('password'));

        return $this->hoanTatDoi($request);
    }

    private function hoanTatDoi(Request $request): RedirectResponse
    {
        $request->session()->forget(self::PHIEN_KHOI_PHUC);
        $request->session()->regenerate(true);

        return to_route('password.edit')->with('status', 'Đã đổi mật khẩu. Hãy dùng mật khẩu mới cho lần đăng nhập tiếp theo.');
    }

    public function guiMa(QuenMatKhauRequest $request, KhoiPhucMatKhau $service)
    {
        return $this->yeuCauMa($request, $service, $request->validated('email'));
    }

    public function guiMaTaiKhoan(Request $request, KhoiPhucMatKhau $service): RedirectResponse
    {
        return $this->yeuCauMa($request, $service, $request->user()->email);
    }

    private function yeuCauMa(Request $request, KhoiPhucMatKhau $service, string $email): RedirectResponse
    {
        $userId = $request->user()?->id;
        $request->session()->forget('reset_grant');
        $sameEmail = $request->session()->get('reset_email') === $email;
        if (! $sameEmail || $request->session()->get('reset_resend_at', 0) <= now()->timestamp) {
            $request->session()->put('reset_resend_at', now()->addMinute()->timestamp);
        }
        $request->session()->put(['reset_email' => $email, 'reset_user_id' => $userId]);
        try {
            $seconds = $service->gui($email, $userId);
            if ($userId !== null) {
                $request->session()->put('reset_resend_at', now()->timestamp + $seconds);

                return to_route('password.otp');
            }
        } catch (TransportExceptionInterface) {
            Log::warning('Không gửi được thư OTP. Kiểm tra cấu hình SMTP.');
            if ($userId !== null) {
                return to_route('password.otp')->withErrors(['guiMa' => 'Chưa gửi được email. Vui lòng chờ rồi bấm Gửi lại mã.']);
            }
        }

        return to_route('password.otp')->with('status', 'Nếu email thuộc tài khoản đang hoạt động, bạn sẽ nhận được mã OTP.');
    }

    private function emailKhoiPhuc(Request $request): ?string
    {
        $user = $request->user();
        $email = $request->session()->get('reset_email');
        if ($request->session()->get('reset_user_id') !== $user?->id || ($user && $user->email !== $email)) {
            $request->session()->forget(self::PHIEN_KHOI_PHUC);

            return null;
        }

        return $email;
    }

    private function batDauLai(Request $request): RedirectResponse
    {
        return to_route($request->user() ? 'password.edit' : 'password.request');
    }

    public function nhapMa(Request $request)
    {
        $email = $this->emailKhoiPhuc($request);

        return $email ? Inertia::render('TaiKhoan/XacMinhOtp', ['email' => $email,
            'giayCho' => max(0, $request->session()->get('reset_resend_at', 0) - now()->timestamp)]) : $this->batDauLai($request);
    }

    public function xacMinh(Request $request, KhoiPhucMatKhau $service)
    {
        $email = $this->emailKhoiPhuc($request);
        if (! $email) {
            return $this->batDauLai($request);
        }
        $data = $request->validate(['otp' => ['required', 'string', 'regex:/^[0-9]{6}$/D']], [
            'otp.required' => 'Vui lòng nhập mã OTP.', 'otp.regex' => 'Mã OTP gồm 6 chữ số.',
        ]);
        $grant = $service->xacMinh($email, $data['otp'], $request->user()?->id);
        if (! $grant) {
            throw ValidationException::withMessages(['otp' => 'Mã không hợp lệ hoặc đã hết hạn. Kiểm tra mã mới nhất hoặc yêu cầu gửi lại.']);
        }
        $request->session()->regenerate(true);
        $request->session()->put('reset_grant', $grant);

        return to_route('password.reset');
    }

    public function nhapMatKhau(Request $request)
    {
        $email = $this->emailKhoiPhuc($request);

        return $email && $request->session()->has('reset_grant')
            ? Inertia::render('TaiKhoan/DatLaiMatKhau', ['email' => $email])
            : $this->batDauLai($request);
    }

    public function datLai(DatLaiMatKhauRequest $request, KhoiPhucMatKhau $service)
    {
        $email = $this->emailKhoiPhuc($request);
        $grant = $request->session()->get('reset_grant');
        $ok = $email && $grant && $service->datLai($email, $grant, $request->validated('password'), $request->user()?->id);
        if (! $ok) {
            $request->session()->forget(self::PHIEN_KHOI_PHUC);
            $message = 'Phiên xác minh đã hết hiệu lực. Vui lòng yêu cầu mã OTP mới.';

            return $request->user()
                ? $this->batDauLai($request)->withErrors(['guiMa' => $message])
                : $this->batDauLai($request)->with('status', $message);
        }
        if ($request->user()) {
            return $this->hoanTatDoi($request);
        }
        $request->session()->forget(self::PHIEN_KHOI_PHUC);

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
