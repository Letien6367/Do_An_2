<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Phong extends Model
{
    protected $table = 'phong';

    public $timestamps = false;

    protected $fillable = ['loai_phong_id', 'so_phong', 'tang', 'dang_hoat_dong'];

    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }
}
