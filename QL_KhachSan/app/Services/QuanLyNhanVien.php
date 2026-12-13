<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuanLyNhanVien
{
    public function luu(int $actorId, array $data, ?int $id = null): User
    {
        try {
            return DB::transaction(function () use ($actorId, $data, $id) {
                // Cùng thứ tự khóa cho mọi lần tạo, đổi vai trò hoặc khóa nhân viên.
                $staff = User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])->orderBy('id')->lockForUpdate()->get();
                $actor = $staff->firstWhere('id', $actorId);
                abort_unless($actor?->vai_tro === 'quan_tri_vien' && $actor->dang_hoat_dong, 403);
                $user = $id === null ? new User : $staff->firstWhere('id', $id);
                $statusOnly = $id !== null && array_keys($data) === ['dang_hoat_dong'];
                if ($statusOnly && ! $user) {
                    $user = User::where('vai_tro', 'khach_hang')->lockForUpdate()->find($id);
                }
                abort_if($user === null, 404);
                $fields = ['ten', 'email', 'vai_tro', 'dang_hoat_dong'];
                $before = $user->exists ? $user->only($fields) : [];
                $activeAdmins = $staff->where('vai_tro', 'quan_tri_vien')->where('dang_hoat_dong', true)->count();
                if ($user->exists && $user->vai_tro === 'quan_tri_vien' && $user->dang_hoat_dong
                    && (($data['vai_tro'] ?? $user->vai_tro) !== 'quan_tri_vien' || ! $data['dang_hoat_dong']) && $activeAdmins <= 1) {
                    throw ValidationException::withMessages(['vai_tro' => 'Phải giữ ít nhất một quản trị viên đang hoạt động.']);
                }
                if (! $statusOnly && $user->exists && $user->email !== $data['email']) {
                    Password::deleteToken($user);
                    $user->email_verified_at = null;
                }
                $user->forceFill(array_intersect_key($data, array_flip($fields)));
                if (! empty($data['password'])) {
                    $user->password = $data['password'];
                    $user->setRememberToken(Str::random(60));
                }
                $user->save();
                $after = $user->fresh()->only($fields);
                if ($id === null || $user->wasChanged(['email', 'vai_tro', 'dang_hoat_dong', 'password'])) {
                    app(NhatKyThaoTac::class)->ghi($id === null ? 'tao_nhan_vien' : ($statusOnly ? 'doi_trang_thai_tai_khoan' : 'cap_nhat_nhan_vien'),
                        'nguoi_dung', $user->id, $actorId, $before, $after);
                }

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $data['email'])->when($id !== null, fn ($query) => $query->whereKeyNot($id))->exists()) {
                throw ValidationException::withMessages(['email' => 'Email đã được sử dụng.']);
            }
            throw $exception;
        }
    }
}
