<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MaDatLaiMatKhau;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

    public function gui(string $email): void
    {
        $delivery = DB::transaction(function () use ($email) {
            $user = User::where('email', $email)->where('dang_hoat_dong', true)->lockForUpdate()->first();
            if (! $user) {
                return null;
            }

            $previous = $this->ma($user->email)->first();
            if ($previous && Carbon::parse($previous->created_at)->addMinute()->isFuture()) {
                return null;
            }

            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $salt = Str::random(32);
            $digest = $this->chuKy($user, $salt, $otp);
            $this->ma($user->email)->updateOrInsert(['email' => $user->email], [
                'token' => "otp:0:$salt:$digest", 'created_at' => now(),
            ]);

            return [$user, $otp];
        });

        if ($delivery) {
            [$user, $otp] = $delivery;
            $user->notify(new MaDatLaiMatKhau($otp));
        }
    }

    public function xacMinh(string $email, #[\SensitiveParameter] string $otp): ?string
    {
        return DB::transaction(function () use ($email, $otp) {
            $user = User::where('email', $email)->where('dang_hoat_dong', true)->lockForUpdate()->first();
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

    public function datLai(string $email, #[\SensitiveParameter] string $grant, #[\SensitiveParameter] string $password): bool
    {
        $user = DB::transaction(function () use ($email, $grant, $password) {
            $user = User::where('email', $email)->where('dang_hoat_dong', true)->lockForUpdate()->first();
            $record = $this->ma($email)->first();
            if (! $grant || ! $user || ! $record || ! $this->conHan($record)
                || ! hash_equals($record->token, 'verified:'.$this->chuKy($user, 'verified', $grant))) {
                return null;
            }

            $user->password = Hash::make($password);
            $user->setRememberToken(Str::random(60));
            $user->save();
            $this->ma($email)->delete();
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
