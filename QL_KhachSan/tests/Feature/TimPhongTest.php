<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimPhongTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dates_capacity_amenities_total_filter_and_repeated_search(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3));
        $type = LoaiPhong::create(['ma' => 'FIND16', 'ten' => 'Phòng thử tìm', 'so_khach_toi_da' => 3,
            'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => ['Wi-Fi', 'Bồn tắm'], 'dang_hoat_dong' => true]);
        LoaiPhong::create(['ma' => 'FIND16B', 'ten' => 'Phòng khác', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 800000, 'danh_sach_anh' => [], 'tien_nghi' => ['Wi-Fi'], 'dang_hoat_dong' => true]);
        foreach (['F16-1', 'F16-2'] as $number) {
            DB::table('phong')->insert(['loai_phong_id' => $type->id, 'so_phong' => $number, 'tang' => '1']);
        }
        $filter = ['ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-12', 'so_phong' => 2, 'so_khach' => 3,
            'tien_nghi' => ['Wi-Fi', 'Bồn tắm'], 'gia_tu' => 2400000, 'gia_den' => 2400000];
        $url = '/phong?'.http_build_query($filter);
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component('NguoiDung/LoaiPhong/DanhSach')
            ->where('loaiPhong.total', 1)->where('loaiPhong.data.0.con_ca_ky', 2)
            ->where('loaiPhong.data.0.du_cho', true)->where('loaiPhong.data.0.so_dem', 2)
            ->where('loaiPhong.data.0.bao_gia.tong_tien', 2400000));
        $this->get('/phong/'.$type->id.'?'.http_build_query($filter))->assertOk()->assertInertia(fn ($page) => $page
            ->where('ketQua.bao_gia.tong_tien', 2400000)->where('ketQua.con_ca_ky', 2));
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('loaiPhong.data.0.con_ca_ky', 2));
        $this->assertSame(0, DB::table('phieu_dat_phong')->where('ma', 'like', 'FIND16%')->count());

        $less = [...$filter, 'so_phong' => 3, 'gia_den' => 3600000, 'gia_tu' => 0];
        $this->get('/phong?'.http_build_query($less))->assertOk()->assertInertia(fn ($page) => $page
            ->where('loaiPhong.data.0.du_cho', false)->where('loaiPhong.data.0.con_ca_ky', 2));
        $this->get('/phong?'.http_build_query([...$filter, 'so_khach' => 4]))->assertOk()
            ->assertInertia(fn ($page) => $page->where('loaiPhong.total', 0));
        $this->get('/phong?'.http_build_query([...$filter, 'tien_nghi' => ['Hồ bơi']]))->assertOk()
            ->assertInertia(fn ($page) => $page->where('loaiPhong.total', 0));
        $this->get('/phong?'.http_build_query([...$filter, 'gia_tu' => 2500000, 'gia_den' => 3000000]))->assertOk()
            ->assertInertia(fn ($page) => $page->where('loaiPhong.total', 0));
        $this->get('/phong?'.http_build_query([...$filter, 'ngay_tra' => '2026-12-10']))
            ->assertRedirect()->assertSessionHasErrors('ngay_tra');
        $this->get('/phong?'.http_build_query([...$filter, 'gia_den' => 1000000]))
            ->assertRedirect()->assertSessionHasErrors(['gia_den' => 'Giá tối đa phải bằng hoặc lớn hơn giá tối thiểu.']);
    }
}
