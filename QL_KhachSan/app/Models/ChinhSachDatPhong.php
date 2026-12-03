<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChinhSachDatPhong extends Model
{
    protected $table = 'chinh_sach_dat_phong';

    public $timestamps = false;

    protected $fillable = ['ten', 'dieu_khoan', 'so_gio_huy_mien_phi_truoc_khi_nhan', 'phan_tram_phi_huy_muon', 'dang_hoat_dong'];

    public static function hienHanh(): self
    {
        return static::where('dang_hoat_dong', true)->orderByDesc('id')->firstOrFail();
    }
}
