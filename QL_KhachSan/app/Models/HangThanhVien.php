<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HangThanhVien extends Model
{
    protected $table = 'hang_thanh_vien';

    public $timestamps = false;

    protected $fillable = ['so_dem_toi_thieu', 'phan_tram_giam'];

    protected function casts(): array
    {
        return ['phan_tram_giam' => 'decimal:2', 'so_dem_toi_thieu' => 'integer'];
    }
}
