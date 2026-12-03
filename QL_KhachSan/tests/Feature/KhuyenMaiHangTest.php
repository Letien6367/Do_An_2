<?php

namespace Tests\Feature;

use App\Models\KhuyenMai;
use App\Models\LoaiPhong;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class KhuyenMaiHangTest extends TestCase
{
    use DatabaseTransactions;

    private function promotion(): array
    {
        return ['ma' => ' t11-sale ', 'ngay_bat_dau' => '2027-01-01', 'ngay_ket_thuc' => '2027-01-31',
            'phan_tram_giam' => 10.25, 'so_luot_dung_toi_da' => null, 'dang_hoat_dong' => true];
    }

    private function tiers(): array
    {
        return ['thuong_so_dem_toi_thieu' => 0, 'thuong_phan_tram_giam' => 0,
            'vip_so_dem_toi_thieu' => 12, 'vip_phan_tram_giam' => 8.5];
    }

    public function test_promotion_create_edit_filters_and_validation(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create(['vai_tro' => 'quan_tri_vien']));
        $data = $this->promotion();
        $this->post('/quan-tri/khuyen-mai', $data)->assertRedirect('/quan-tri/khuyen-mai');
        $promotion = KhuyenMai::where('ma', 'T11-SALE')->firstOrFail();
        $this->assertNull($promotion->so_luot_dung_toi_da);
        $this->post('/quan-tri/khuyen-mai', $data)->assertSessionHasErrors('ma');
        foreach ([
            ['ngay_ket_thuc' => '2026-12-31'], ['phan_tram_giam' => 101], ['phan_tram_giam' => 0],
            ['phan_tram_giam' => 1.123], ['so_luot_dung_toi_da' => 0], ['so_luot_dung_toi_da' => 1.5],
            ['ngay_bat_dau' => '2027-02-30'],
        ] as $invalid) {
            $this->post('/quan-tri/khuyen-mai', [...$data, 'ma' => 'NEW', ...$invalid])->assertSessionHasErrors(array_keys($invalid));
        }
        $this->put('/quan-tri/khuyen-mai/'.$promotion->id, [...$data, 'dang_hoat_dong' => false, 'so_luot_dung_toi_da' => 2])
            ->assertRedirect('/quan-tri/khuyen-mai');
        $this->assertDatabaseHas('khuyen_mai', ['id' => $promotion->id, 'dang_hoat_dong' => false, 'so_luot_dung_toi_da' => 2]);
        $this->get('/quan-tri/khuyen-mai?tu_khoa=T11&trang_thai=0')->assertInertia(fn (Assert $page) => $page
            ->where('khuyenMai.total', 1)->where('khuyenMai.data.0.ma', 'T11-SALE'));
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'tao_khuyen_mai', 'doi_tuong_id' => $promotion->id]);
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'cap_nhat_khuyen_mai', 'doi_tuong_id' => $promotion->id]);
    }

    public function test_tier_changes_preserve_codes_and_booking_snapshots(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create(['vai_tro' => 'quan_tri_vien']));
        $type = LoaiPhong::create(['ma' => 'T11-ROOM', 'ten' => 'T11', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000,
            'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        $booking = PhieuDatFixture::tao($type);
        $coupon = KhuyenMai::create($this->promotion());
        DB::table('phieu_dat_phong')->where('id', $booking['phieu'])->update([
            'ma_hang_khi_dat' => 'VIP', 'phan_tram_giam_theo_hang_khi_dat' => 5,
            'khuyen_mai_id' => $coupon->id, 'phan_tram_khuyen_mai_khi_dat' => 10.25,
        ]);
        DB::table('dem_luu_tru')->where('id', $booking['dem'])->update(['tien_giam_theo_hang' => 30000, 'tien_giam_khuyen_mai' => 58425]);
        $beforeNight = (array) DB::table('dem_luu_tru')->where('id', $booking['dem'])->first();
        $ids = DB::table('hang_thanh_vien')->pluck('id', 'ma')->all();
        $this->put('/quan-tri/hang-thanh-vien', [...$this->tiers(), 'ma' => 'HACK'])->assertRedirect('/quan-tri/hang-thanh-vien');
        $this->put('/quan-tri/khuyen-mai/'.$coupon->id, [...$this->promotion(), 'phan_tram_giam' => 30])->assertRedirect('/quan-tri/khuyen-mai');
        $this->assertSame($ids, DB::table('hang_thanh_vien')->pluck('id', 'ma')->all());
        $this->assertDatabaseHas('hang_thanh_vien', ['ma' => 'VIP', 'so_dem_toi_thieu' => 12, 'phan_tram_giam' => 8.5]);
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking['phieu'], 'phan_tram_giam_theo_hang_khi_dat' => 5, 'phan_tram_khuyen_mai_khi_dat' => 10.25]);
        $this->assertSame($beforeNight, (array) DB::table('dem_luu_tru')->where('id', $booking['dem'])->first());
        $this->get('/quan-tri/hang-thanh-vien')->assertInertia(fn (Assert $page) => $page->where('vip.phan_tram_giam', '8.50'));
        foreach ([
            ['vip_so_dem_toi_thieu' => 0], ['thuong_so_dem_toi_thieu' => 1],
            ['vip_phan_tram_giam' => 101], ['thuong_phan_tram_giam' => -1],
        ] as $invalid) {
            $this->put('/quan-tri/hang-thanh-vien', [...$this->tiers(), ...$invalid])->assertSessionHasErrors(array_keys($invalid));
        }
    }

    public function test_only_admin_can_access_every_configuration_entry_point(): void
    {
        $this->withoutVite();
        foreach (['khach_hang', 'le_tan'] as $role) {
            $this->actingAs(User::factory()->create(['vai_tro' => $role]));
            foreach (['/quan-tri/khuyen-mai', '/quan-tri/khuyen-mai/them', '/quan-tri/khuyen-mai/1/sua', '/quan-tri/hang-thanh-vien'] as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->post('/quan-tri/khuyen-mai', $this->promotion())->assertForbidden();
            $this->put('/quan-tri/khuyen-mai/1', $this->promotion())->assertForbidden();
            $this->put('/quan-tri/hang-thanh-vien', $this->tiers())->assertForbidden();
        }
    }

    public function test_audit_failure_rolls_back_all_tier_changes(): void
    {
        $before = DB::table('hang_thanh_vien')->orderBy('id')->get()->toJson();
        $this->actingAs(User::factory()->create(['vai_tro' => 'quan_tri_vien']));
        $this->mock(NhatKyThaoTac::class)->shouldReceive('ghi')->andThrow(new \RuntimeException('Audit unavailable'));
        $this->withoutExceptionHandling();
        try {
            $this->put('/quan-tri/hang-thanh-vien', [...$this->tiers(), 'thuong_phan_tram_giam' => 1]);
            $this->fail('Expected audit exception');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }
        $this->assertSame($before, DB::table('hang_thanh_vien')->orderBy('id')->get()->toJson());
    }
}
