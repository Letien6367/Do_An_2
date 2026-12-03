<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NhanPhieuTaiQuayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_claim_requires_password_booking_phone_and_matching_email_then_moves_all_guest_bookings(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['vai_tro' => 'khach_hang', 'email' => 'claim@example.test', 'password' => 'secret123@']);
        $tier = DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id');
        $account = KhachHang::create(['nguoi_dung_id' => $user->id, 'ten' => 'Tài khoản', 'email' => $user->email,
            'hang_thanh_vien_id' => $tier]);
        $guest = KhachHang::create(['ten' => 'Tại quầy', 'email' => 'claim@example.test',
            'so_dien_thoai' => '0900111222', 'hang_thanh_vien_id' => $tier]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Claim', 'dieu_khoan' => 'Thử',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $codes = [];
        for ($i = 0; $i < 2; $i++) {
            $codes[] = 'DP'.strtoupper(bin2hex(random_bytes(15)));
            DB::table('phieu_dat_phong')->insert(['ma' => $codes[$i], 'khach_hang_id' => $guest->id,
                'kenh_dat' => 'tai_quay', 'trang_thai' => 'da_xac_nhan', 'ten_lien_he' => 'Tại quầy',
                'email_lien_he' => $user->email, 'so_dien_thoai_lien_he' => '0900111222',
                'chinh_sach_id' => $policy, 'ma_hang_khi_dat' => 'THUONG', 'phan_tram_giam_theo_hang_khi_dat' => 0]);
        }
        $this->actingAs($user)->get('/ho-so/nhan-phieu-tai-quay')->assertOk();
        $payload = ['ma' => $codes[0], 'so_dien_thoai' => '0900111222', 'current_password' => 'secret123@'];
        $this->post('/ho-so/nhan-phieu-tai-quay', [...$payload, 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->post('/ho-so/nhan-phieu-tai-quay', [...$payload, 'so_dien_thoai' => '0900000000'])
            ->assertSessionHasErrors('ma');
        $this->assertSame(2, DB::table('phieu_dat_phong')->where('khach_hang_id', $guest->id)->count());
        $this->post('/ho-so/nhan-phieu-tai-quay', $payload)->assertRedirect('/dat-phong-cua-toi');
        $this->assertSame(0, DB::table('khach_hang')->where('id', $guest->id)->count());
        $this->assertSame(2, DB::table('phieu_dat_phong')->where('khach_hang_id', $account->id)->count());
        $this->get('/dat-phong-cua-toi')->assertOk()->assertInertia(fn ($page) => $page->where('phieu.total', 2));
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'nhan_phieu_tai_quay')
            ->where('nguoi_thuc_hien_id', $user->id)->count());
    }
}
