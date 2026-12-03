<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_shows_up_to_six_active_room_types_and_handles_empty_catalog(): void
    {
        LoaiPhong::query()->update(['dang_hoat_dong' => false]);
        $this->withoutVite()->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('loaiPhong', 0));
        for ($i = 0; $i < 7; $i++) {
            LoaiPhong::create(['ma' => 'HOME-'.$i, 'ten' => 'Phòng trang chủ '.$i, 'gia_co_ban' => 600000 + $i,
                'so_khach_toi_da' => 2, 'danh_sach_anh' => [], 'tien_nghi' => ['Bồn tắm'], 'dang_hoat_dong' => true]);
        }
        LoaiPhong::create(['ma' => 'HOME-OFF', 'ten' => 'Phòng ngừng bán', 'gia_co_ban' => 1,
            'so_khach_toi_da' => 2, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => false]);
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('loaiPhong', 6)
            ->where('loaiPhong.0.ten', 'Phòng trang chủ 0')->where('loaiPhong.5.ten', 'Phòng trang chủ 5')
            ->where('loaiPhong.0.gia_co_ban', '600000')->where('loaiPhong.0.so_khach_toi_da', 2)
            ->where('loaiPhong.0.tien_nghi', ['Bồn tắm']));
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('NguoiDung/TrangChu')
                ->where('appName', config('app.name')));
    }

    public function test_home_page_reads_the_name_from_laravel_configuration(): void
    {
        config(['app.name' => 'Khách sạn kiểm thử']);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->component('NguoiDung/TrangChu')
                ->where('appName', 'Khách sạn kiểm thử'));
    }
}
