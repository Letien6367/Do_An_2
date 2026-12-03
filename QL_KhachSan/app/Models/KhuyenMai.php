<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KhuyenMai extends Model
{
    protected $table = 'khuyen_mai';

    public $timestamps = false;

    protected $fillable = ['ma', 'ngay_bat_dau', 'ngay_ket_thuc', 'phan_tram_giam', 'so_luot_dung_toi_da', 'dang_hoat_dong'];

    protected function casts(): array
    {
        return ['phan_tram_giam' => 'decimal:2', 'dang_hoat_dong' => 'boolean'];
    }
}
