<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use App\Notifications\MaDatLaiMatKhau;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HoSoMatKhauTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_updates_own_profile_and_can_log_in_with_new_email(): void
    {
        $user = $this->customer();
        $otherUser = $this->customer();
        $originalOtherName = $otherUser->ten;
        Password::createToken($user);
        $data = [
            'ten' => 'Nguyễn Minh An',
            'email' => 'new-t05@example.com',
            'so_dien_thoai' => '+84 912 345 678',
            'nguoi_dung_id' => $otherUser->id,
            'vai_tro' => 'quan_tri_vien',
        ];

        $this->actingAs($user)->patch('/ho-so/'.$otherUser->id, $data)->assertNotFound();
        $this->from('/ho-so')->patch('/ho-so', $data)->assertSessionHasErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->patch('/ho-so', [...$data, 'current_password' => 'Current-password-5'])->assertRedirect('/ho-so');

        $this->assertDatabaseHas('nguoi_dung', ['id' => $user->id, 'ten' => $data['ten'], 'email' => $data['email'], 'vai_tro' => 'khach_hang', 'email_verified_at' => null]);
        $this->assertDatabaseHas('khach_hang', ['nguoi_dung_id' => $user->id, 'ten' => $data['ten'], 'email' => $data['email'], 'so_dien_thoai' => $data['so_dien_thoai']]);
        $this->assertDatabaseHas('khach_hang', ['nguoi_dung_id' => $otherUser->id, 'ten' => $originalOtherName, 'email' => $otherUser->email, 'so_dien_thoai' => null]);
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $user->email]);

        $this->post('/dang-xuat')->assertRedirect('/');
        $this->post('/dang-nhap', ['email' => $data['email'], 'password' => 'Current-password-5'])->assertRedirect('/');
        $this->withoutVite()->get('/ho-so')->assertInertia(fn (Assert $page) => $page
            ->component('NguoiDung/HoSo')
            ->where('hoSo.ten', $data['ten'])
            ->where('hoSo.so_dien_thoai', $data['so_dien_thoai']));
    }

    public function test_duplicate_email_and_unauthorized_access_are_rejected(): void
    {
        $customer = $this->customer();
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $data = ['ten' => 'Tên mới', 'email' => $staff->email, 'current_password' => 'Current-password-5'];
        $this->get('/ho-so')->assertRedirect('/dang-nhap');
        $this->actingAs($staff)->get('/ho-so')->assertForbidden();
        $this->patch('/ho-so', $data)->assertForbidden();
        $this->actingAs($customer)->patch('/ho-so', $data)->assertSessionHasErrors('email');
        $this->assertSame($customer->email, $customer->fresh()->email);
        $this->patch('/ho-so', ['ten' => 'Mai Anh', 'email' => $customer->email])->assertRedirect('/ho-so');
        $this->assertSame('Mai Anh', $customer->fresh()->ten);
    }

    public function test_otp_is_generic_and_verified_session_can_change_password_once(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->post('/quen-mat-khau', ['email' => 't05-unknown@example.com'])->assertRedirect('/xac-minh-otp');
        $status = session('status');
        $this->post('/quen-mat-khau', ['email' => $user->email])->assertRedirect('/xac-minh-otp')->assertSessionHas('status', $status);
        $this->post('/quen-mat-khau', ['email' => $user->email]);
        Notification::assertCount(1);
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $payload = ['password' => 'New-test-password-5', 'password_confirmation' => 'New-test-password-5'];
        $this->get('/dat-lai-mat-khau')->assertRedirect('/quen-mat-khau');
        $this->post('/dat-lai-mat-khau', [...$payload, 'email' => $user->email, 'otp' => $code])->assertRedirect('/quen-mat-khau');
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => $payload['password']]));
        $this->withSession(['reset_email' => $user->email])->post('/xac-minh-otp', ['otp' => $code])->assertRedirect('/dat-lai-mat-khau');
        $grant = session('reset_grant');
        $this->get('/dat-lai-mat-khau')->assertInertia(fn ($page) => $page->component('TaiKhoan/DatLaiMatKhau')->where('email', $user->email));
        $this->post('/xac-minh-otp', ['otp' => $code])->assertSessionHasErrors('otp');
        $this->post('/dat-lai-mat-khau', $payload)->assertRedirect('/dang-nhap');
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $user->email]);
        $this->withSession(['reset_email' => $user->email, 'reset_grant' => $grant])->post('/dat-lai-mat-khau', $payload)->assertRedirect('/quen-mat-khau');
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => $payload['password']]));
    }

    public function test_wrong_attempts_lock_code_and_new_code_expires(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->post('/quen-mat-khau', ['email' => $user->email]);
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/xac-minh-otp', ['otp' => $wrong])->assertSessionHasErrors('otp');
        }
        $this->post('/xac-minh-otp', ['otp' => $code])->assertSessionHasErrors('otp');
        $this->travel(61)->seconds();
        $this->post('/quen-mat-khau', ['email' => $user->email]);
        Notification::assertCount(2);
        $next = Notification::sent($user, MaDatLaiMatKhau::class)->last()->otp;
        $this->travel(11)->minutes();
        $this->post('/xac-minh-otp', ['otp' => $next])->assertSessionHasErrors('otp')->assertSessionMissing('reset_grant');
    }

    private function customer(): User
    {
        $user = User::factory()->create(['password' => 'Current-password-5']);
        KhachHang::create([
            'nguoi_dung_id' => $user->id, 'ten' => $user->ten, 'email' => $user->email,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);

        return $user->refresh();
    }
}
