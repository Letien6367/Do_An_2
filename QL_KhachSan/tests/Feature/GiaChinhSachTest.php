<?php

namespace Tests\Feature;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class GiaChinhSachTest extends TestCase
{
    use DatabaseTransactions;

    private function roomType(): LoaiPhong
    {
        return LoaiPhong::create(['ma' => 'T10-'.bin2hex(random_bytes(5)), 'ten' => 'T10', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
    }

    public function test_weekend_preview_and_upsert_only_change_selected_days(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $type = $this->roomType();
        $otherType = $this->roomType();
        $fixture = PhieuDatFixture::tao($type);
        DB::table('gia_phong_theo_ngay')->insert([
            ['loai_phong_id' => $type->id, 'ngay_luu_tru' => '2026-12-10', 'don_gia' => 700000],
            ['loai_phong_id' => $otherType->id, 'ngay_luu_tru' => '2026-12-12', 'don_gia' => 800000],
        ]);
        $data = ['loai_phong_id' => $type->id, 'tu_ngay' => '2026-12-07', 'den_ngay' => '2026-12-20',
            'ngay_trong_tuan' => [6, 0], 'don_gia' => 1100000];
        $this->actingAs($admin)->withoutVite()->get('/quan-tri/gia-phong?'.http_build_query([...$data, 'preview' => 1]))
            ->assertInertia(fn (Assert $page) => $page->where('xemTruoc.so_ngay', 4)
                ->where('xemTruoc.ngay', ['2026-12-12', '2026-12-13', '2026-12-19', '2026-12-20']));
        $this->post('/quan-tri/gia-phong', $data)->assertRedirect('/quan-tri/gia-phong');
        $this->post('/quan-tri/gia-phong', [...$data, 'don_gia' => 1200000])->assertRedirect('/quan-tri/gia-phong');
        $this->assertSame(5, DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $type->id)->count());
        $this->assertSame(4, DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $type->id)->where('don_gia', 1200000)->count());
        $this->assertDatabaseHas('gia_phong_theo_ngay', ['loai_phong_id' => $type->id, 'ngay_luu_tru' => '2026-12-10', 'don_gia' => 700000]);
        $this->assertDatabaseHas('gia_phong_theo_ngay', ['loai_phong_id' => $otherType->id, 'ngay_luu_tru' => '2026-12-12', 'don_gia' => 800000]);
        $this->assertDatabaseHas('dem_luu_tru', ['id' => $fixture['dem'], 'gia_goc' => 600000]);
    }

    public function test_invalid_ranges_and_fees_and_empty_weekday_matches_are_rejected(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $type = $this->roomType();
        $this->actingAs($admin)->post('/quan-tri/gia-phong', [
            'loai_phong_id' => $type->id, 'tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-01',
            'ngay_trong_tuan' => [6, 0], 'don_gia' => -1,
        ])->assertSessionHasErrors(['den_ngay', 'don_gia']);
        $this->post('/quan-tri/gia-phong', [
            'loai_phong_id' => $type->id, 'tu_ngay' => '2026-12-10', 'den_ngay' => '2026-12-10',
            'ngay_trong_tuan' => [1], 'don_gia' => 500000,
        ])->assertSessionHasErrors('ngay_trong_tuan');
        $this->post('/quan-tri/chinh-sach', [
            'ten' => 'Invalid', 'dieu_khoan' => 'Invalid', 'so_gio_huy_mien_phi_truoc_khi_nhan' => 24,
            'phan_tram_phi_huy_muon' => 101,
        ])->assertSessionHasErrors('phan_tram_phi_huy_muon');
    }

    public function test_new_policy_version_keeps_old_booking_reference_and_terms(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $fixture = PhieuDatFixture::tao($this->roomType());
        $this->actingAs($admin)->post('/quan-tri/chinh-sach', [
            'ten' => 'Chính sách mới', 'dieu_khoan' => 'Điều khoản mới', 'so_gio_huy_mien_phi_truoc_khi_nhan' => 48,
            'phan_tram_phi_huy_muon' => 75.25,
        ])->assertRedirect('/quan-tri/chinh-sach');
        $this->assertDatabaseHas('chinh_sach_dat_phong', ['id' => $fixture['chinh_sach'], 'dieu_khoan' => 'Điều khoản cũ',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50, 'dang_hoat_dong' => false]);
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $fixture['phieu'], 'chinh_sach_id' => $fixture['chinh_sach']]);
        $this->assertSame(1, ChinhSachDatPhong::where('dang_hoat_dong', true)->count());
        $new = ChinhSachDatPhong::hienHanh();
        $this->assertSame('Chính sách mới', $new->ten);
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'xuat_ban_chinh_sach', 'doi_tuong_id' => $new->id, 'nguoi_thuc_hien_id' => $admin->id]);
        $this->withoutVite()->get('/quan-tri/chinh-sach')->assertInertia(fn (Assert $page) => $page->where('hienHanhId', $new->id)->has('chinhSach.data', 2));
    }

    public function test_customer_and_reception_cannot_manage_prices_or_policies(): void
    {
        foreach (['khach_hang', 'le_tan'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user)->get('/quan-tri/gia-phong')->assertForbidden();
            $this->post('/quan-tri/gia-phong', [])->assertForbidden();
            $this->get('/quan-tri/chinh-sach')->assertForbidden();
            $this->post('/quan-tri/chinh-sach', [])->assertForbidden();
        }
    }
}
