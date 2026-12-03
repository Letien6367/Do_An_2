<?php

namespace App\Policies;

use App\Models\CongViecPhong;
use App\Models\User;

class CongViecPhongPolicy
{
    public function update(User $user, CongViecPhong $congViec): bool
    {
        return $user->dang_hoat_dong
            && in_array($user->vai_tro, ['le_tan', 'quan_tri_vien'], true)
            && $congViec->loai === 'don_phong'
            && (int) $congViec->nguoi_duoc_giao_id === (int) $user->id;
    }
}
