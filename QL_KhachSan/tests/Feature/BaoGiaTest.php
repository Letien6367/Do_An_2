<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BaoGiaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daily_integer_prices_trusted_tier_and_coupon_validation(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-03 12:00', 'Asia/Ho_Chi_Minh'));
        $type = LoaiPhong::create(['ma' => 'QUOTE13', 'ten' => 'Quote', 'so_khach_toi_da' => 2, 'gia_co_ban' => 1000000,
            'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        $coupon = DB::table('khuyen_mai')->insertGetId(['ma' => 'QUOTE10', 'ngay_bat_dau' => '2026-12-01',
            'ngay_ket_thuc' => '2026-12-31', 'phan_tram_giam' => 10]);
        $vip = User::factory()->create();
        KhachHang::create(['nguoi_dung_id' => $vip->id, 'ten' => 'VIP',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('id')]);
        $input = ['phong' => [['loai_phong_id' => $type->id, 'ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-11', 'so_luong' => 1, 'so_khach' => 2]], 'ma_khuyen_mai' => 'QUOTE10'];
        $count = DB::table('phieu_dat_phong')->count();
        $this->actingAs($vip)->postJson('/bao-gia', $input)->assertOk()->assertJsonPath('tong_tien', 855000)
            ->assertJsonPath('giam_hang', 50000)->assertJsonPath('giam_ma', 95000);
        DB::table('gia_phong_theo_ngay')->insert(['loai_phong_id' => $type->id, 'ngay_luu_tru' => '2026-12-11', 'don_gia' => 1000011]);
        $input['phong'][0]['ngay_tra'] = '2026-12-12';
        $this->postJson('/bao-gia', $input)->assertOk()->assertJsonPath('tong_tien', 1710009);
        $this->actingAs(User::factory()->create())->postJson('/bao-gia', [...$input, 'phan_tram_hang' => 100])
            ->assertOk()->assertJsonPath('giam_hang', 0)->assertJsonPath('tong_tien', 1800010);
        $input['phong'][0]['so_khach'] = 3;
        $this->postJson('/bao-gia', $input)->assertUnprocessable()->assertJsonValidationErrors('phong.0.so_khach');
        $input['phong'][0]['so_khach'] = 2;
        foreach ([['ngay_ket_thuc' => '2026-12-02'], ['ngay_bat_dau' => '2026-12-04']] as $invalid) {
            DB::table('khuyen_mai')->where('id', $coupon)->update(['ngay_bat_dau' => '2026-12-01', 'ngay_ket_thuc' => '2026-12-31', ...$invalid]);
            $this->postJson('/bao-gia', $input)->assertUnprocessable()->assertJsonValidationErrors('ma_khuyen_mai');
        }
        $this->assertSame($count, DB::table('phieu_dat_phong')->count());
    }
}
