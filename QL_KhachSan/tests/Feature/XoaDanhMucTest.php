<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class XoaDanhMucTest extends TestCase
{
    use DatabaseTransactions;

    public function test_delete_unused_records_replay_and_permissions(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $type = $this->type();
        $customer = DB::table('khach_hang')->insertGetId(['ten' => 'Khách nhập nhầm',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $coupon = DB::table('khuyen_mai')->insertGetId(['ma' => 'DELETE-'.uniqid(), 'ngay_bat_dau' => '2026-01-01', 'ngay_ket_thuc' => '2027-01-01', 'phan_tram_giam' => 10]);
        foreach (['le_tan', 'khach_hang'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role]);
            foreach (['loai-phong' => $type->id, 'khach-hang' => $customer, 'khuyen-mai' => $coupon, 'phong' => 1] as $kind => $id) {
                $this->actingAs($user)->delete("/quan-tri/xoa/$kind/$id")->assertForbidden();
            }
            $this->delete('/quan-tri/gia-phong/'.$type->id.'/2026-12-10')->assertForbidden();
        }
        $this->actingAs($admin);
        $linked = DB::table('khach_hang')->insertGetId(['ten' => 'Khách có tài khoản',
            'nguoi_dung_id' => $user->id,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $this->delete('/quan-tri/xoa/khach-hang/'.$linked)->assertSessionHasErrors('xoa');
        $this->assertDatabaseHas('khach_hang', ['id' => $linked]);
        foreach (['loai-phong' => [$type->id, 'loai_phong'], 'khach-hang' => [$customer, 'khach_hang'], 'khuyen-mai' => [$coupon, 'khuyen_mai']] as $kind => [$id, $table]) {
            $this->delete("/quan-tri/xoa/$kind/$id")->assertRedirect()->assertSessionHasNoErrors();
            $this->delete("/quan-tri/xoa/$kind/$id")->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseMissing($table, ['id' => $id]);
            $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'xoa_'.$table)->where('doi_tuong_id', $id)->count());
        }
    }

    public function test_used_records_are_protected_and_price_removal_preserves_snapshot(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $this->actingAs($admin);
        $type = $this->type();
        $booking = PhieuDatFixture::tao($type);
        $row = DB::table('phieu_dat_phong')->find($booking['phieu']);
        $this->delete('/quan-tri/xoa/loai-phong/'.$type->id)->assertSessionHasErrors('xoa');
        $this->delete('/quan-tri/xoa/khach-hang/'.$row->khach_hang_id)->assertSessionHasErrors('xoa');
        $coupon = DB::table('khuyen_mai')->insertGetId(['ma' => 'USED-'.uniqid(), 'ngay_bat_dau' => '2026-01-01', 'ngay_ket_thuc' => '2027-01-01', 'phan_tram_giam' => 10]);
        DB::table('phieu_dat_phong')->where('id', $row->id)->update(['khuyen_mai_id' => $coupon]);
        $this->delete('/quan-tri/xoa/khuyen-mai/'.$coupon)->assertSessionHasErrors('xoa');
        DB::table('gia_phong_theo_ngay')->insert(['loai_phong_id' => $type->id, 'ngay_luu_tru' => '2026-12-10', 'don_gia' => 900000]);
        $this->delete('/quan-tri/gia-phong/'.$type->id.'/2026-12-10')->assertSessionHasNoErrors();
        $this->delete('/quan-tri/gia-phong/'.$type->id.'/2026-12-10')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('gia_phong_theo_ngay', ['loai_phong_id' => $type->id]);
        $this->assertDatabaseHas('dem_luu_tru', ['id' => $booking['dem'], 'gia_goc' => 600000]);
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'go_gia_rieng')->where('doi_tuong_id', $type->id)->count());
        $this->delete('/quan-tri/gia-phong/'.$type->id.'/2026-02-30')->assertSessionHasErrors('ngay');
    }

    private function type(): LoaiPhong
    {
        return LoaiPhong::create(['ma' => 'DELETE-'.uniqid(), 'ten' => 'Loại xóa thử', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
    }
}
