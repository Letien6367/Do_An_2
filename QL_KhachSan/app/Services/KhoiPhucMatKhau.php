<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MaDatLaiMatKhau;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KhoiPhucMatKhau
{
    public const PHUT_HIEU_LUC = 10;

    private function ma(string $email)
    {
        return DB::table('ma_dat_lai_mat_khau')->where('email', $email);
    }

    private function chuKy(User $user, string $salt, #[\SensitiveParameter] string $secret): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->email.'|'.$salt.'|'.$secret, config('app.key'));
    }

    private function conHan(object $record): bool
    {
        return Carbon::parse($record->created_at)->addMinutes(self::PHUT_HIEU_LUC)->isFuture();
    }

    private function taiKhoan(string $email, ?int $userId): ?User
    {
        $query = User::where('email', $email)->where('dang_hoat_dong', true);
        if ($userId !== null) {
            $query->whereKey($userId);
        }

        return $query->lockForUpdate()->first();
    }

    /** Trả về số giây còn chờ đến khi có thể gửi lại mã. */
    public function gui(string $email, ?int $userId = null): int
    {
        $delivery = DB::transaction(function () use ($email, $userId) {
            $user = $this->taiKhoan($email, $userId);
            if (! $user) {
                return 60;
            }

            $previous = $this->ma($user->email)->first();
            if ($previous) {
                $retryAt = Carbon::parse($previous->created_at)->addMinute();
                if ($retryAt->isFuture()) {
                    return $retryAt->timestamp - now()->timestamp;
                }
            }

            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $salt = Str::random(32);
            $digest = $this->chuKy($user, $salt, $otp);
            $this->ma($user->email)->updateOrInsert(['email' => $user->email], [
                'token' => "otp:0:$salt:$digest", 'created_at' => now(),
            ]);

            return [$user, $otp];
        });

        if (is_int($delivery)) {
            return $delivery;
        }
        [$user, $otp] = $delivery;
        $user->notify(new MaDatLaiMatKhau($otp));

        return 60;
    }

    public function xacMinh(string $email, #[\SensitiveParameter] string $otp, ?int $userId = null): ?string
    {
        return DB::transaction(function () use ($email, $otp, $userId) {
            $user = $this->taiKhoan($email, $userId);
            $record = $this->ma($email)->first();
            if (! $user || ! $record || ! $this->conHan($record) || ! str_starts_with($record->token, 'otp:')) {
                return null;
            }
            [, $tries, $salt, $digest] = explode(':', $record->token);
            if ((int) $tries >= 5) {
                return null;
            }
            if (! hash_equals($digest, $this->chuKy($user, $salt, $otp))) {
                $this->ma($email)->update(['token' => 'otp:'.((int) $tries + 1).":$salt:$digest"]);

                return null;
            }

            $grant = Str::random(64);
            $this->ma($email)->update(['token' => 'verified:'.$this->chuKy($user, 'verified', $grant), 'created_at' => now()]);

            return $grant;
        });
    }

    private function luuMatKhau(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->password = Hash::make($password);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $this->ma($user->email)->delete();
    }

    public function doi(int $userId, #[\SensitiveParameter] string $currentPassword, #[\SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($userId, $currentPassword, $password) {
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            abort_unless($user->dang_hoat_dong, 403);

            if (! Hash::check($currentPassword, $user->getAuthPassword())) {
                throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại chưa đúng.']);
            }

            $this->luuMatKhau($user, $password);
            if (in_array($user->vai_tro, ['le_tan', 'quan_tri_vien'], true)) {
                app(NhatKyThaoTac::class)->ghi('doi_mat_khau_nhan_vien', 'nguoi_dung', $user->id, $user->id, [], ['da_doi' => true]);
            }
        });
    }

    public function datLai(string $email, #[\SensitiveParameter] string $grant, #[\SensitiveParameter] string $password, ?int $userId = null): bool
    {
        $user = DB::transaction(function () use ($email, $grant, $password, $userId) {
            $user = $this->taiKhoan($email, $userId);
            $record = $this->ma($email)->first();
            if (! $grant || ! $user || ! $record || ! $this->conHan($record)
                || ! hash_equals($record->token, 'verified:'.$this->chuKy($user, 'verified', $grant))) {
                return null;
            }
            if ($userId !== null && Hash::check($password, $user->getAuthPassword())) {
                throw ValidationException::withMessages(['password' => 'Vui lòng chọn mật khẩu mới khác mật khẩu hiện tại.']);
            }

            $this->luuMatKhau($user, $password);
            if (in_array($user->vai_tro, ['le_tan', 'quan_tri_vien'], true)) {
                app(NhatKyThaoTac::class)->ghi('dat_lai_mat_khau_nhan_vien', 'nguoi_dung', $user->id, $user->id, [], ['da_dat_lai' => true]);
            }

            return $user;
        });
        if ($user) {
            event(new PasswordReset($user));
        }

        return (bool) $user;
    }
}
