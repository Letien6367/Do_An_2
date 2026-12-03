<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhongCongKhaiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_catalog_details_and_disabled_direct_url(): void
    {
        $this->withoutVite();
        $room = LoaiPhong::create(['ma' => 'PUB12', 'ten' => 'Phòng công khai', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => ['Wi-Fi'], 'dang_hoat_dong' => true]);
        $this->get('/phong')->assertOk()->assertInertia(fn (Assert $p) => $p->where('loaiPhong.data.0.id', $room->id));
        $this->get('/phong/'.$room->id)->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('loaiPhong.gia_co_ban', '600000')->where('loaiPhong.danh_sach_anh', [])
            ->where('luuTru.gio_nhan_phong', '14:00')->where('luuTru.gio_tra_phong', '12:00'));
        $room->update(['dang_hoat_dong' => false]);
        $this->get('/phong/'.$room->id)->assertNotFound();
        $this->get('/phong')->assertInertia(fn (Assert $p) => $p->where('loaiPhong.total', 0));
    }
}
