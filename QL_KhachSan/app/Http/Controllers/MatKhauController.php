<?php

namespace App\Http\Controllers;

use App\Http\Requests\DatLaiMatKhauRequest;
use App\Http\Requests\QuenMatKhauRequest;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MatKhauController extends Controller
{
    public function guiLienKet(QuenMatKhauRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink([...$request->validated(), 'dang_hoat_dong' => true]);
        } catch (TransportExceptionInterface) {
            Log::warning('Không gửi được email đặt lại mật khẩu qua cấu hình SMTP.');
        }

        return to_route('password.request')->with('status', 'Nếu email có tài khoản đang hoạt động, bạn sẽ nhận được liên kết đặt lại mật khẩu.');
    }

    public function datLai(DatLaiMatKhauRequest $request): RedirectResponse
    {
        $data = [...$request->validated(), 'dang_hoat_dong' => true];
        $updatedUser = null;
        $status = DB::transaction(function () use ($data, &$updatedUser) {
            // Tuần tự hóa việc dùng token và đổi email cho cùng tài khoản.
            User::where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function (User $user, #[\SensitiveParameter] string $password) use (&$updatedUser) {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();
                app(NhatKyThaoTac::class)->ghi('dat_lai_mat_khau', 'nguoi_dung', $user->id, $user->id, [], ['da_dat_lai' => true]);
                $updatedUser = $user;
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => 'Liên kết không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.']);
        }

        event(new PasswordReset($updatedUser));

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
