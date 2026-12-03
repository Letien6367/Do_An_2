<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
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

    public function test_reset_email_is_generic_and_token_can_only_be_used_once(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->post('/quen-mat-khau', ['email' => 't05-unknown@example.com'])->assertRedirect('/quen-mat-khau');
        $status = $this->app['session.store']->get('status');
        $this->assertNotEmpty($status);
        $this->post('/quen-mat-khau', ['email' => $user->email])->assertRedirect('/quen-mat-khau')->assertSessionHas('status', $status);
        Notification::assertCount(1);
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $mail = $notification->toMail($user);
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/dat-lai-mat-khau#', $mail->actionUrl);
        parse_str(parse_url($mail->actionUrl, PHP_URL_FRAGMENT), $body);
        $this->assertSame($user->email, $body['email']);
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['token' => $body['token']]);
        $credentials = [
            ...$body, 'password' => 'New-test-password-5', 'password_confirmation' => 'New-test-password-5',
        ];

        $this->post('/dat-lai-mat-khau', $credentials)->assertRedirect('/dang-nhap')->assertSessionHas('status');
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $user->email]);
        $this->from('/dat-lai-mat-khau')->post('/dat-lai-mat-khau', $credentials)
            ->assertSessionHasErrors('token')->assertSessionMissing('_old_input.token');
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'Current-password-5']));
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'New-test-password-5']));
    }

    public function test_expired_link_does_not_change_password(): void
    {
        $user = $this->customer();
        $token = Password::createToken($user);
        DB::table('ma_dat_lai_mat_khau')->where('email', $user->email)->update(['created_at' => now()->subMinutes(61)]);
        $this->from('/dat-lai-mat-khau')->post('/dat-lai-mat-khau', [
            'email' => $user->email, 'token' => $token,
            'password' => 'New-test-password-5', 'password_confirmation' => 'New-test-password-5',
        ])->assertSessionHasErrors('token');
        $this->assertSame($user->password, $user->fresh()->password);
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
