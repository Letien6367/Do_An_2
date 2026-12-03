<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoaiPhong extends Model
{
    protected $table = 'loai_phong';

    public $timestamps = false;

    protected $fillable = ['ma', 'ten', 'mo_ta', 'danh_sach_anh', 'tien_nghi', 'so_khach_toi_da', 'gia_co_ban', 'dang_hoat_dong'];

    protected function casts(): array
    {
        return ['danh_sach_anh' => 'array', 'tien_nghi' => 'array', 'dang_hoat_dong' => 'boolean', 'gia_co_ban' => 'decimal:0'];
    }
}
