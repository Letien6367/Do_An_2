<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KhachHang extends Model
{
    protected $table = 'khach_hang';

    public $timestamps = false;

    protected $fillable = ['nguoi_dung_id', 'ten', 'email', 'hang_thanh_vien_id', 'so_dien_thoai'];
}
