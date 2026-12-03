<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Services\TonPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class TonPhongTest extends TestCase
{
    use DatabaseTransactions;

    public function test_half_open_stock_deduplicates_blocks_and_ignores_expired_holds(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3));
        $type = LoaiPhong::create(['ma' => 'STOCK14', 'ten' => 'Stock', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000,
            'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        $rooms = [];
        for ($i = 0; $i < 3; $i++) {
            $rooms[] = Phong::create(['loai_phong_id' => $type->id, 'so_phong' => 'S14-'.$i, 'tang' => '1', 'dang_hoat_dong' => true]);
        }
        $fixture = PhieuDatFixture::tao($type);
        for ($i = 0; $i < 2; $i++) {
            DB::table('cong_viec_phong')->insert(['phong_id' => $rooms[0]->id, 'loai' => 'bao_tri', 'ngay_bat_dau' => '2026-12-10',
                'ngay_ket_thuc' => '2026-12-12', 'ghi_chu' => 'Bảo trì']);
        }
        DB::table('cong_viec_phong')->insert(['phong_id' => $rooms[1]->id, 'loai' => 'don_phong']);
        $service = app(TonPhong::class);
        $result = $service->doc($type->id, '2026-12-10', '2026-12-12');
        $this->assertSame(1, $result['con_ca_ky']);
        $this->assertSame([1, 2], array_column($result['dem'], 'con_lai'));
        $this->assertSame(2, $service->doc($type->id, '2026-12-10', '2026-12-11', [DB::table('dem_luu_tru')->where('id', $fixture['dem'])->value('chi_tiet_dat_phong_id')])['con_ca_ky']);
        DB::table('phieu_dat_phong')->where('id', $fixture['phieu'])->update(['trang_thai' => 'cho_xu_ly', 'han_giu_cho' => now('UTC')->subSecond()]);
        $this->assertSame(2, $service->doc($type->id, '2026-12-10', '2026-12-11')['con_ca_ky']);
        DB::table('phieu_dat_phong')->where('id', $fixture['phieu'])->update(['han_giu_cho' => now('UTC')->addMinute()]);
        $this->assertSame(1, $service->doc($type->id, '2026-12-10', '2026-12-11')['con_ca_ky']);
        DB::table('phieu_dat_phong')->where('id', $fixture['phieu'])->update(['trang_thai' => 'da_huy']);
        $this->assertSame(2, $service->doc($type->id, '2026-12-10', '2026-12-11')['con_ca_ky']);
        DB::table('cong_viec_phong')->insert(['phong_id' => $rooms[1]->id, 'loai' => 'bao_tri', 'ngay_bat_dau' => '2026-12-11', 'ngay_ket_thuc' => '2026-12-12', 'ghi_chu' => 'Khóa']);
        DB::table('cong_viec_phong')->insert(['phong_id' => $rooms[2]->id, 'loai' => 'bao_tri', 'ngay_bat_dau' => '2026-12-11', 'ngay_ket_thuc' => '2026-12-12', 'ghi_chu' => 'Khóa']);
        $this->assertSame(0, $service->doc($type->id, '2026-12-10', '2026-12-12')['con_ca_ky']);
    }
}
