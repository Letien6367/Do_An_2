<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class TaiKhoanTest extends TestCase
{
    use DatabaseTransactions;

    private function registration(): array
    {
        return [
            'ten' => 'Nguyễn Ánh', 'email' => 't04-new@example.com',
            'password' => 'test-password-123', 'password_confirmation' => 'test-password-123',
        ];
    }

    public function test_registration_creates_customer_and_ignores_supplied_privileges(): void
    {
        $users = User::count();
        $customers = KhachHang::count();
        $this->post('/dang-ky', [
            ...$this->registration(), 'vai_tro' => 'quan_tri_vien', 'dang_hoat_dong' => false,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('id'),
        ])->assertRedirect('/');
        $user = User::where('email', 't04-new@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($users + 1, User::count());
        $this->assertSame($customers + 1, KhachHang::count());
        $this->assertSame('khach_hang', $user->vai_tro);
        $this->assertTrue($user->dang_hoat_dong);
        $this->assertTrue(Hash::check('test-password-123', $user->password));
        $this->assertNotNull($user->thoi_diem_tao);
        $this->assertDatabaseHas('khach_hang', [
            'nguoi_dung_id' => $user->id, 'ten' => 'Nguyễn Ánh', 'email' => $user->email,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);
        $this->withoutVite()->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.ten', $user->ten)->missing('auth.user.password')->missing('auth.user.remember_token'));
    }

    public function test_duplicate_email_and_invalid_inputs_do_not_create_rows(): void
    {
        User::factory()->create(['email' => 't04-new@example.com']);
        $users = User::count();
        $customers = KhachHang::count();
        $this->post('/dang-ky', $this->registration())->assertSessionHasErrors('email');
        $this->post('/dang-ky', [
            'ten' => '', 'email' => 'invalid', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['ten', 'email', 'password']);
        $this->post('/dang-ky', [
            ...$this->registration(), 'email' => 't04-unicode@example.com',
            'password' => str_repeat('ệ', 30), 'password_confirmation' => str_repeat('ệ', 30),
        ])->assertSessionHasErrors('password');
        $this->assertSame($users, User::count());
        $this->assertSame($customers, KhachHang::count());
        $this->assertGuest();
    }

    public function test_customer_creation_failure_rolls_back_account(): void
    {
        KhachHang::creating(function () {
            throw new RuntimeException('T04 simulated profile failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->post('/dang-ky', $this->registration());
            $this->fail('Expected profile creation failure.');
        } catch (RuntimeException $e) {
            $this->assertSame('T04 simulated profile failure', $e->getMessage());
            $this->assertDatabaseMissing('nguoi_dung', ['email' => 't04-new@example.com']);
            $this->assertGuest();
        } finally {
            KhachHang::flushEventListeners();
        }
    }

    public function test_all_three_roles_can_log_in_and_logout(): void
    {
        foreach (['khach_hang', 'le_tan', 'quan_tri_vien'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role, 'password' => 'test-password-123']);
            $oldSession = session()->getId();
            $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'test-password-123'])
                ->assertRedirect(match ($role) {
                    'le_tan' => '/le-tan',
                    'quan_tri_vien' => '/quan-tri',
                    default => '/',
                });
            $this->assertAuthenticatedAs($user);
            $this->assertNotSame($oldSession, session()->getId());
            $this->get('/dang-ky')->assertRedirect('/');
            $this->get('/dang-nhap')->assertRedirect('/');
            $oldToken = session()->token();
            $oldSession = session()->getId();
            $this->post('/dang-xuat')->assertRedirect('/');
            $this->assertGuest();
            $this->assertNotSame($oldSession, session()->getId());
            $this->assertNotSame($oldToken, session()->token());
        }
    }

    public function test_wrong_password_and_locked_account_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'test-password-123']);
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $user->forceFill(['dang_hoat_dong' => false])->save();
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'test-password-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_pages_and_logout_protection(): void
    {
        $this->withoutVite()->get('/dang-ky')->assertOk()->assertInertia(fn (Assert $page) => $page->component('TaiKhoan/DangKy'));
        $this->get('/dang-nhap')->assertOk()->assertInertia(fn (Assert $page) => $page->component('TaiKhoan/DangNhap'));
        $this->post('/dang-xuat')->assertRedirect('/dang-nhap');
    }

    public function test_invalid_stored_hash_returns_login_error(): void
    {
        $user = User::factory()->create();
        $invalidHash = 't04-invalid-stored-password';
        DB::table('nguoi_dung')->where('id', $user->id)->update(['password' => $invalidHash]);

        $this->from('/dang-nhap')
            ->post('/dang-nhap', ['email' => $user->email, 'password' => $invalidHash])
            ->assertRedirect('/dang-nhap')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
