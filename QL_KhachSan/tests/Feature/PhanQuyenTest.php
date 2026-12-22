<?php

namespace Tests\Feature;

use App\Models\CongViecPhong;
use App\Models\LoaiPhong;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PhanQuyenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dashboard_uses_real_counts_and_exposes_only_activity_metadata(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        User::factory()->create(['vai_tro' => 'le_tan', 'dang_hoat_dong' => false]);
        LoaiPhong::create([
            'ma' => 'UI-SUMMARY', 'ten' => 'Phòng tổng quan', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 700000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => false,
        ]);
        for ($index = 0; $index < 6; $index++) {
            app(NhatKyThaoTac::class)->ghi('cap_nhat_nhan_vien', 'nguoi_dung', $admin->id,
                $admin->id, [], ['email' => 'private@example.com']);
        }

        app(NhatKyThaoTac::class)->ghi('cap_nhat_ho_so', 'khach_hang', 1, $admin->id, [], []);
        $this->withoutVite()->actingAs($admin)->get('/quan-tri')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tongQuan.loai_phong', DB::table('loai_phong')->count())
                ->where('tongQuan.dang_mo_ban', DB::table('loai_phong')->where('dang_hoat_dong', true)->count())
                ->where('tongQuan.nhan_vien', User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])->where('dang_hoat_dong', true)->count())
                ->has('hoatDong', 5)
                ->has('hoatDong.0', fn (Assert $log) => $log
                    ->has('id')->has('thoi_diem_tao')
                    ->where('hanh_dong', 'cap_nhat_nhan_vien')->where('nguoi_thuc_hien', $admin->ten))
                ->missing('auth.user.password'));
    }

    public function test_admin_overview_separates_reception_accounts_from_customer_profiles(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $reception = User::where('vai_tro', 'le_tan')->count();
        $active = User::where('vai_tro', 'le_tan')->where('dang_hoat_dong', true)->count();
        $customers = DB::table('khach_hang')->count();
        $linked = DB::table('khach_hang')->whereNotNull('nguoi_dung_id')->count();
        $staff = User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])->where('dang_hoat_dong', true)->count();

        $receptionist = User::factory()->create(['vai_tro' => 'le_tan']);
        User::factory()->create(['vai_tro' => 'le_tan', 'dang_hoat_dong' => false]);
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $tier = DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id');
        DB::table('khach_hang')->insert([
            ['ten' => 'Khách có tài khoản', 'nguoi_dung_id' => $guest->id, 'hang_thanh_vien_id' => $tier],
            ['ten' => 'Khách vãng lai', 'nguoi_dung_id' => null, 'hang_thanh_vien_id' => $tier],
        ]);

        $this->actingAs($admin)->get('/quan-tri')->assertInertia(fn (Assert $page) => $page
            ->where('tongQuan.nhan_vien', $staff + 1)
            ->where('tongQuan.le_tan', $reception + 2)->where('tongQuan.le_tan_hoat_dong', $active + 1)
            ->where('tongQuan.khach_hang', $customers + 2)->where('tongQuan.khach_co_tai_khoan', $linked + 1));
        $this->get('/quan-tri/tai-khoan?vai_tro=le_tan')->assertInertia(fn (Assert $page) => $page
            ->where('nhanVien.total', $reception + 2));
        $this->get('/le-tan/khach-hang')->assertInertia(fn (Assert $page) => $page
            ->where('khachHang.total', $customers + 2));

        $receptionist->forceFill(['dang_hoat_dong' => false])->save();
        $this->get('/quan-tri')->assertInertia(fn (Assert $page) => $page
            ->where('tongQuan.le_tan', $reception + 2)->where('tongQuan.le_tan_hoat_dong', $active)
            ->where('tongQuan.nhan_vien', $staff));
    }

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
