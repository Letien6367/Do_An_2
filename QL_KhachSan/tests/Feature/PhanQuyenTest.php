<?php

namespace Tests\Feature;

use App\Models\CongViecPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhanQuyenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_role_pages_enforce_access_and_share_navigation_permissions(): void
    {
        $this->withoutVite();
        foreach (['/le-tan', '/quan-tri', '/ho-so'] as $url) {
            $this->get($url)->assertRedirect('/dang-nhap');
        }
        foreach (['khach_hang', 'le_tan', 'quan_tri_vien'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user);
            $staff = $role !== 'khach_hang';
            $admin = $role === 'quan_tri_vien';
            $this->get('/')->assertInertia(fn (Assert $page) => $page
                ->where('quyen.leTan', $staff)
                ->where('quyen.quanTri', $admin)
                ->where('quyen.xemHoSo', ! $staff)
                ->missing('auth.user.password'));
            $response = $this->get('/le-tan');
            if ($staff) {
                $response->assertOk()->assertInertia(fn (Assert $page) => $page
                    ->component('LeTan/TrangChu')->where('taiKhoan.email', $user->email));
            } else {
                $response->assertForbidden();
            }
            $response = $this->get('/quan-tri');
            if ($admin) {
                $response->assertOk()->assertInertia(fn (Assert $page) => $page->component('QuanTri/TrangChu'));
            } else {
                $response->assertForbidden();
            }
        }
    }

    public function test_operation_gates_enforce_the_role_matrix_on_http_requests(): void
    {
        // Các route chỉ có trong test để kiểm tra middleware quyền của T06.
        $permissions = [
            'thu_tien' => ['le_tan', 'quan_tri_vien'],
            'bao_hong' => ['le_tan', 'quan_tri_vien'],
            'duyet_hoan_tien' => ['quan_tri_vien'],
            'xem_bao_cao' => ['quan_tri_vien'],
            'sua_gia' => ['quan_tri_vien'],
        ];
        foreach ($permissions as $permission => $roles) {
            Route::post('/t06-check/'.$permission, fn () => response()->noContent())
                ->middleware(['web', 'auth', 'can:'.$permission]);
        }
        foreach (['khach_hang', 'le_tan', 'quan_tri_vien'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user);
            foreach ($permissions as $permission => $roles) {
                $response = $this->post('/t06-check/'.$permission);
                $response->assertStatus(in_array($role, $roles, true) ? 204 : 403);
            }
        }
    }

    public function test_cleaning_policy_requires_assignee_and_active_staff_account(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan'])->refresh();
        $otherStaff = User::factory()->create(['vai_tro' => 'le_tan'])->refresh();
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $customer = User::factory()->create()->refresh();
        $job = (new CongViecPhong)->forceFill(['loai' => 'don_phong', 'nguoi_duoc_giao_id' => $staff->id]);
        $this->assertTrue(Gate::forUser($staff)->allows('update', $job));
        $this->assertFalse(Gate::forUser($otherStaff)->allows('update', $job));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $job));
        $job->nguoi_duoc_giao_id = $customer->id;
        $this->assertFalse(Gate::forUser($customer)->allows('update', $job));
        $job->nguoi_duoc_giao_id = $admin->id;
        $this->assertTrue(Gate::forUser($admin)->allows('update', $job));
        $job->loai = 'bao_tri';
        $this->assertFalse(Gate::forUser($admin)->allows('update', $job));
        $job->loai = 'don_phong';
        $admin->dang_hoat_dong = false;
        $this->assertFalse(Gate::forUser($admin)->allows('update', $job));
    }

    public function test_locked_account_loses_session_on_next_request(): void
    {
        foreach (['khach_hang' => '/', 'le_tan' => '/le-tan', 'quan_tri_vien' => '/quan-tri'] as $role => $url) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user);
            DB::table('nguoi_dung')->where('id', $user->id)->update(['dang_hoat_dong' => false]);
            $this->get($url)->assertRedirect('/dang-nhap')->assertSessionHas('status');
            $this->assertGuest();
        }
    }

    public function test_role_change_is_effective_on_next_request(): void
    {
        $user = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $this->actingAs($user);
        DB::table('nguoi_dung')->where('id', $user->id)->update(['vai_tro' => 'le_tan']);
        $this->get('/quan-tri')->assertForbidden();
        $this->withoutVite()->get('/le-tan')->assertOk();
    }
}
