<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapNhatHoSoRequest;
use App\Models\KhachHang;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HoSoController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->vai_tro === 'khach_hang' && $user->dang_hoat_dong, 403);
        $customer = KhachHang::where('nguoi_dung_id', $user->id)->firstOrFail();

        return Inertia::render('NguoiDung/HoSo', [
            'hoSo' => [
                ...$user->only('ten', 'email'),
                'so_dien_thoai' => $customer->so_dien_thoai,
            ],
        ]);
    }

    public function update(CapNhatHoSoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        try {
            DB::transaction(function () use ($request, $data) {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($user->vai_tro === 'khach_hang' && $user->dang_hoat_dong, 403);
                $customer = KhachHang::where('nguoi_dung_id', $user->id)->lockForUpdate()->firstOrFail();
                $before = $customer->only('ten', 'email', 'so_dien_thoai');
                if ($user->email !== $data['email']) {
                    if (! Hash::check($data['current_password'] ?? '', $user->getAuthPassword())) {
                        throw ValidationException::withMessages(['current_password' => 'Nhập đúng mật khẩu hiện tại để đổi email.']);
                    }

                    Password::deleteToken($user);
                    $user->email_verified_at = null;
                }
                $user->update(['ten' => $data['ten'], 'email' => $data['email']]);
                $customer->update([
                    'ten' => $data['ten'],
                    'email' => $data['email'],
                    'so_dien_thoai' => $data['so_dien_thoai'] ?? null,
                ]);
                $after = $customer->only('ten', 'email', 'so_dien_thoai');
                if ($before !== $after) {
                    app(NhatKyThaoTac::class)->ghi('cap_nhat_ho_so', 'khach_hang', $customer->id, $user->id, $before, $after);
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $data['email'])->whereKeyNot($request->user()->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
            }
            throw $exception;
        }

        return to_route('profile.show')->with('status', 'Đã lưu hồ sơ.');
    }
}
