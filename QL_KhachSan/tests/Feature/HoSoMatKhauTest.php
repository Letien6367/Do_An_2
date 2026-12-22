<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use App\Notifications\MaDatLaiMatKhau;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;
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

    public function test_password_change_is_bound_to_the_signed_in_user_and_revokes_pending_reset(): void
    {
        $user = $this->customer();
        $other = $this->customer();
        $data = [
            'current_password' => 'Current-password-5',
            'password' => 'New-password-5',
            'password_confirmation' => 'New-password-5',
            'nguoi_dung_id' => $other->id,
            'email' => $other->email,
        ];
        $this->get('/doi-mat-khau')->assertRedirect('/dang-nhap');
        $this->patch('/doi-mat-khau', $data)->assertRedirect('/dang-nhap');

        Notification::fake();
        $this->post('/quen-mat-khau', ['email' => $user->email]);
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $this->post('/xac-minh-otp', ['otp' => $code])->assertRedirect('/dat-lai-mat-khau');
        $this->actingAs($user)->withoutVite()->get('/doi-mat-khau')
            ->assertInertia(fn (Assert $page) => $page->component('TaiKhoan/DoiMatKhau')->missing('auth.user.password'));
        $session = session()->getId();
        $remember = $user->getRememberToken();
        $this->patch('/doi-mat-khau', $data)->assertRedirect('/doi-mat-khau')
            ->assertSessionHas('status')->assertSessionMissing('reset_grant');
        $this->assertNotSame($session, session()->getId());
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($remember, $user->fresh()->getRememberToken());
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $user->email]);
        $this->assertSame($other->password, $other->fresh()->password);

        $this->post('/dang-xuat');
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => $data['current_password']])->assertSessionHasErrors('email');
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => $data['password']])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_change_rejects_wrong_current_password_and_invalid_new_passwords(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->from('/doi-mat-khau');
        $data = ['current_password' => 'Current-password-5', 'password' => 'New-password-5', 'password_confirmation' => 'New-password-5'];
        $this->patch('/doi-mat-khau', [...$data, 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->patch('/doi-mat-khau', [...$data, 'password_confirmation' => 'mismatch'])->assertSessionHasErrors('password_confirmation');
        foreach (['short', $data['current_password'], str_repeat('ệ', 25)] as $password) {
            $this->patch('/doi-mat-khau', [...$data, 'password' => $password, 'password_confirmation' => $password])
                ->assertSessionHasErrors('password');
        }
        $this->patch('/doi-mat-khau', $data)->assertTooManyRequests();
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_staff_can_change_their_own_password_and_audit_records_only_the_action(): void
    {
        foreach (['le_tan', 'quan_tri_vien'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role, 'password' => 'Current-password-5']);
            $this->actingAs($user)->patch('/doi-mat-khau', [
                'current_password' => 'Current-password-5',
                'password' => 'New-password-5',
                'password_confirmation' => 'New-password-5',
            ])->assertRedirect('/doi-mat-khau')->assertSessionHasNoErrors();
            $record = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'doi_mat_khau_nhan_vien')
                ->where('nguoi_thuc_hien_id', $user->id)->where('doi_tuong_id', $user->id)->sole();
            $this->assertSame(['truoc' => [], 'sau' => ['da_doi' => true]], json_decode($record->noi_dung_thay_doi, true));
        }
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

    public function test_signed_in_customer_can_reset_with_own_otp_without_signing_out(): void
    {
        Notification::fake();
        $user = $this->customer();
        $other = $this->customer();
        $spoof = ['email' => $other->email, 'nguoi_dung_id' => $other->id];
        $this->post('/doi-mat-khau/gui-ma')->assertRedirect('/dang-nhap');
        $this->actingAs($user)->withoutVite();
        $this->get('/xac-minh-otp')->assertRedirect('/doi-mat-khau');
        $this->get('/dat-lai-mat-khau')->assertRedirect('/doi-mat-khau');
        $this->post('/doi-mat-khau/gui-ma', $spoof)->assertRedirect('/xac-minh-otp')
            ->assertSessionHas('reset_user_id', $user->id)->assertSessionHas('reset_email', $user->email);
        $this->post('/doi-mat-khau/gui-ma')->assertRedirect('/xac-minh-otp');
        Notification::assertCount(1);
        Notification::assertNothingSentTo($other);
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $this->get('/xac-minh-otp')->assertInertia(fn (Assert $page) => $page
            ->component('TaiKhoan/XacMinhOtp')->where('email', $user->email)->missing('otp'));
        $this->from('/xac-minh-otp')->post('/xac-minh-otp', ['otp' => $code === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('otp')->assertSessionMissing('_old_input.otp')->assertSessionMissing('reset_grant');
        $this->post('/xac-minh-otp', ['otp' => $code, ...$spoof])->assertRedirect('/dat-lai-mat-khau');
        $this->get('/dat-lai-mat-khau')->assertInertia(fn (Assert $page) => $page
            ->component('TaiKhoan/DatLaiMatKhau')->where('email', $user->email)->missing('reset_grant'));
        $this->from('/dat-lai-mat-khau')->post('/dat-lai-mat-khau', [
            'password' => 'Current-password-5', 'password_confirmation' => 'Current-password-5',
        ])->assertSessionHasErrors('password')->assertSessionHas('reset_grant');
        $session = session()->getId();
        $new = 'New-customer-password-5';
        $this->post('/dat-lai-mat-khau', ['password' => $new, 'password_confirmation' => $new, ...$spoof])
            ->assertRedirect('/doi-mat-khau')->assertSessionHas('status')->assertSessionMissing('reset_grant')
            ->assertSessionMissing('reset_email')->assertSessionMissing('reset_user_id')->assertSessionMissing('reset_resend_at');
        $this->assertNotSame($session, session()->getId());
        $this->assertAuthenticatedAs($user);
        $this->get('/ho-so')->assertOk();
        $this->assertSame($other->password, $other->fresh()->password);
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $user->email]);
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'Current-password-5']));
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => $new]));
    }

    public function test_reset_cannot_skip_verification_or_switch_accounts_before_or_after_otp(): void
    {
        Notification::fake();
        $user = $this->customer();
        $other = $this->customer();
        $data = ['password' => 'New-password-5', 'password_confirmation' => 'New-password-5'];
        $this->actingAs($user)->post('/dat-lai-mat-khau', $data)->assertRedirect('/doi-mat-khau')
            ->assertSessionHasErrors('guiMa');
        $this->post('/doi-mat-khau/gui-ma');
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $this->actingAs($other)->post('/xac-minh-otp', ['otp' => $code])->assertRedirect('/doi-mat-khau')
            ->assertSessionMissing('reset_email')->assertSessionMissing('reset_grant');
        $this->actingAs($user)->post('/doi-mat-khau/gui-ma');
        $this->post('/xac-minh-otp', ['otp' => $code])->assertSessionHas('reset_grant');
        $this->actingAs($other)->post('/dat-lai-mat-khau', $data)->assertRedirect('/doi-mat-khau')
            ->assertSessionHasErrors('guiMa')->assertSessionMissing('reset_grant');
        $this->assertSame($user->password, $user->fresh()->password);
        $this->assertSame($other->password, $other->fresh()->password);
    }

    public function test_signed_in_reset_rejects_expired_verification_and_allows_resend(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->actingAs($user)->post('/doi-mat-khau/gui-ma');
        $code = Notification::sent($user, MaDatLaiMatKhau::class)->sole()->otp;
        $this->post('/xac-minh-otp', ['otp' => $code])->assertSessionHas('reset_grant');
        $this->travel(11)->minutes();
        $this->post('/dat-lai-mat-khau', ['password' => 'New-password-5', 'password_confirmation' => 'New-password-5'])
            ->assertRedirect('/doi-mat-khau')->assertSessionHasErrors('guiMa')->assertSessionMissing('reset_grant');
        $this->assertSame($user->password, $user->fresh()->password);
        $this->assertAuthenticatedAs($user);
        $this->post('/doi-mat-khau/gui-ma')->assertRedirect('/xac-minh-otp');
        Notification::assertSentToTimes($user, MaDatLaiMatKhau::class, 2);
    }

    public function test_signed_in_customer_can_retry_after_mail_failure_without_losing_session(): void
    {
        $user = $this->customer();
        $this->mock(Dispatcher::class)->shouldReceive('send')->once()->andThrow(new TransportException);
        $this->actingAs($user)->post('/doi-mat-khau/gui-ma')->assertRedirect('/xac-minh-otp')
            ->assertSessionHasErrors('guiMa')->assertSessionMissing('reset_grant');
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->password, $user->fresh()->password);

        $this->travel(61)->seconds();
        $this->withoutVite()->get('/xac-minh-otp')->assertInertia(fn (Assert $page) => $page
            ->component('TaiKhoan/XacMinhOtp')->where('giayCho', 0));
        $this->mock(Dispatcher::class)->shouldReceive('send')->once();
        $this->post('/doi-mat-khau/gui-ma')->assertRedirect('/xac-minh-otp')->assertSessionHasNoErrors();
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
