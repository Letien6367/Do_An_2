<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class NhatKyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_change_writes_one_event_and_noop_writes_none(): void
    {
        $user = User::factory()->create()->refresh();
        $customer = KhachHang::create([
            'nguoi_dung_id' => $user->id, 'ten' => $user->ten, 'email' => $user->email,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);
        $beforeCount = DB::table('nhat_ky_thao_tac')->count();
        $data = ['ten' => 'Tên đã cập nhật', 'email' => $user->email, 'so_dien_thoai' => '0912345678'];
        $this->actingAs($user)->patch('/ho-so', $data)->assertRedirect('/ho-so');
        $this->assertSame($beforeCount + 1, DB::table('nhat_ky_thao_tac')->count());
        $row = DB::table('nhat_ky_thao_tac')->where('doi_tuong_id', $customer->id)->where('loai_doi_tuong', 'khach_hang')->sole();
        $this->assertSame($user->id, (int) $row->nguoi_thuc_hien_id);
        $this->assertSame('cap_nhat_ho_so', $row->hanh_dong);
        $changes = json_decode($row->noi_dung_thay_doi, true);
        $this->assertSame($user->ten, $changes['truoc']['ten']);
        $this->assertSame($data['ten'], $changes['sau']['ten']);
        $this->patch('/ho-so', $data)->assertRedirect('/ho-so');
        $this->assertSame($beforeCount + 1, DB::table('nhat_ky_thao_tac')->count());
    }

    public function test_business_rollback_removes_the_event_and_change(): void
    {
        $user = User::factory()->create()->refresh();
        $beforeCount = DB::table('nhat_ky_thao_tac')->count();
        try {
            DB::transaction(function () use ($user) {
                $user->update(['ten' => 'Will rollback']);
                app(NhatKyThaoTac::class)->ghi('cap_nhat', 'nguoi_dung', $user->id, $user->id, ['ten' => 'Before'], ['ten' => 'Will rollback']);
                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('rollback', $exception->getMessage());
        }
        $this->assertNotSame('Will rollback', $user->fresh()->ten);
        $this->assertSame($beforeCount, DB::table('nhat_ky_thao_tac')->count());
    }

    public function test_log_failure_rolls_back_profile_change(): void
    {
        $user = User::factory()->create()->refresh();
        KhachHang::create([
            'nguoi_dung_id' => $user->id, 'ten' => $user->ten, 'email' => $user->email,
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);
        $this->mock(NhatKyThaoTac::class)->shouldReceive('ghi')->once()->andThrow(new RuntimeException('log failed'));
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($user)->patch('/ho-so', ['ten' => 'Changed', 'email' => $user->email]);
            $this->fail('Expected write failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('log failed', $exception->getMessage());
        }
        $this->assertSame($user->ten, $user->fresh()->ten);
        $this->assertDatabaseHas('khach_hang', ['nguoi_dung_id' => $user->id, 'ten' => $user->ten]);
    }

    public function test_receipt_code_filters_two_events_and_action_filters_one(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $customer = KhachHang::create([
            'ten' => 'Fixture T07', 'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
        ]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId([
            'ten' => 'Fixture T07', 'dieu_khoan' => 'Test',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50,
        ]);
        $booking = DB::table('phieu_dat_phong')->insertGetId([
            'ma' => 'T07-'.bin2hex(random_bytes(8)), 'khach_hang_id' => $customer->id,
            'kenh_dat' => 'tai_quay', 'trang_thai' => 'da_xac_nhan', 'ten_lien_he' => 'Fixture T07',
            'so_dien_thoai_lien_he' => '0912345678', 'chinh_sach_id' => $policy,
            'ma_hang_khi_dat' => 'THUONG', 'phan_tram_giam_theo_hang_khi_dat' => 0,
        ]);
        $code = DB::table('phieu_dat_phong')->where('id', $booking)->value('ma');
        $service = app(NhatKyThaoTac::class);
        $service->ghi('doi_ngay', 'phieu_dat_phong', $booking, $admin->id,
            ['ngay_nhan' => '2026-12-20'], ['ngay_nhan' => '2026-12-21'], $booking);
        $service->ghi('hoan_tien', 'phieu_dat_phong', $booking, $admin->id, [], ['so_tien' => 100000], $booking);
        $service->ghi('doi_ngay', 'phieu_dat_phong', 999999, $admin->id, [], ['ghi_chu' => 'Other receipt']);
        $this->actingAs($admin)->withoutVite()
            ->get('/quan-tri/nhat-ky?ma_phieu='.$code)
            ->assertInertia(fn (Assert $page) => $page->component('QuanTri/NhatKy/DanhSach')
                ->where('nhatKy.total', 2)
                ->where('nhatKy.data.0.hanh_dong', 'hoan_tien')
                ->where('nhatKy.data.0.nguoi_thuc_hien_id', $admin->id)
                ->has('nhatKy.data.0.thoi_diem_tao'));
        $this->get('/quan-tri/nhat-ky?'.http_build_query([
            'ma_phieu' => $code, 'hanh_dong' => 'doi_ngay', 'loai_doi_tuong' => 'phieu_dat_phong', 'nguoi_thuc_hien_id' => $admin->id,
        ]))->assertInertia(fn (Assert $page) => $page->where('nhatKy.total', 1)->where('nhatKy.data.0.hanh_dong', 'doi_ngay'));
    }

    public function test_secret_fields_are_removed_from_storage_and_old_logs_on_read(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $id = app(NhatKyThaoTac::class)->ghi('test_secret', 'nguoi_dung', $admin->id, $admin->id,
            ['password' => 'plain-secret'], ['safe' => 'Visible', 'nested' => ['token' => 'reset-secret', 'vnp_HashSecret' => 'gateway-secret', 'API_KEY' => 'api-secret']]);
        $stored = DB::table('nhat_ky_thao_tac')->where('id', $id)->value('noi_dung_thay_doi');
        foreach (['plain-secret', 'reset-secret', 'gateway-secret', 'api-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored);
        }
        DB::table('nhat_ky_thao_tac')->where('id', $id)->update([
            'noi_dung_thay_doi' => json_encode(['sau' => ['ten' => 'Visible', 'password' => 'legacy-secret']]),
        ]);
        $this->actingAs($admin)->withoutVite()->get('/quan-tri/nhat-ky?hanh_dong=test_secret')
            ->assertInertia(fn (Assert $page) => $page->where('nhatKy.data.0.noi_dung_thay_doi.sau.ten', 'Visible')
                ->missing('nhatKy.data.0.noi_dung_thay_doi.sau.password'));
    }

    public function test_date_filter_uses_vietnamese_days_and_pagination_preserves_filters(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        foreach (range(1, 22) as $i) {
            $id = app(NhatKyThaoTac::class)->ghi('t07_date', 'nguoi_dung', $admin->id, $admin->id, [], ['stt' => $i]);
            DB::table('nhat_ky_thao_tac')->where('id', $id)->update(['thoi_diem_tao' => '2026-12-02 17:00:00']);
        }
        $id = app(NhatKyThaoTac::class)->ghi('t07_date', 'nguoi_dung', $admin->id, $admin->id, [], []);
        DB::table('nhat_ky_thao_tac')->where('id', $id)->update(['thoi_diem_tao' => '2026-12-03 17:00:00']);
        $query = '/quan-tri/nhat-ky?hanh_dong=t07_date&tu_ngay=2026-12-03&den_ngay=2026-12-03';
        $this->actingAs($admin)->withoutVite()->get($query)->assertInertia(fn (Assert $page) => $page
            ->where('nhatKy.total', 22)->has('nhatKy.data', 20)
            ->where('nhatKy.data.0.thoi_diem_tao', '2026-12-02T17:00:00+00:00'));
        $this->get($query.'&page=2')->assertInertia(fn (Assert $page) => $page->has('nhatKy.data', 2));
        $this->get('/quan-tri/nhat-ky?ma_phieu=missing')->assertInertia(fn (Assert $page) => $page->where('nhatKy.total', 0));
        $this->from('/quan-tri/nhat-ky')->get('/quan-tri/nhat-ky?tu_ngay=2026-12-04&den_ngay=2026-12-03')->assertSessionHasErrors('den_ngay');
    }

    public function test_only_admin_can_view_audit_page(): void
    {
        $this->get('/quan-tri/nhat-ky')->assertRedirect('/dang-nhap');
        foreach (['khach_hang', 'le_tan'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user)->get('/quan-tri/nhat-ky')->assertForbidden();
        }
    }
}
