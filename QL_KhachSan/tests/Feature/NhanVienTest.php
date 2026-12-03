<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NhanVienTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_creates_staff_with_hash_and_audit_then_staff_can_login(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $data = ['ten' => 'Lễ tân mới', 'email' => 't08-new@example.com', 'vai_tro' => 'le_tan',
            'dang_hoat_dong' => true, 'password' => 'Staff-password-8', 'password_confirmation' => 'Staff-password-8'];
        $this->actingAs($admin)->post('/quan-tri/nhan-vien', $data)->assertRedirect('/quan-tri/nhan-vien');
        $staff = User::where('email', $data['email'])->sole();
        $this->assertTrue(Hash::check($data['password'], $staff->password));
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'tao_nhan_vien', 'doi_tuong_id' => $staff->id, 'nguoi_thuc_hien_id' => $admin->id]);
        $this->withoutVite()->get('/quan-tri/nhan-vien?vai_tro=le_tan&trang_thai=1')
            ->assertInertia(fn (Assert $page) => $page->where('nhanVien.total', 1)->missing('nhanVien.data.0.password'));
        $this->post('/dang-xuat');
        $this->post('/dang-nhap', ['email' => $data['email'], 'password' => $data['password']])->assertRedirect('/le-tan');
        $this->get('/le-tan')->assertInertia(fn (Assert $page) => $page->where('quyen.quanTri', false));
    }

    public function test_last_active_admin_is_protected_and_role_changes_are_logged(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $data = ['ten' => $admin->ten, 'email' => $admin->email, 'vai_tro' => 'le_tan', 'dang_hoat_dong' => true];
        $this->actingAs($admin)->put('/quan-tri/nhan-vien/'.$admin->id, $data)->assertSessionHasErrors('vai_tro');
        $this->put('/quan-tri/nhan-vien/'.$admin->id, [...$data, 'vai_tro' => 'quan_tri_vien', 'dang_hoat_dong' => false])->assertSessionHasErrors('vai_tro');
        $staff = User::factory()->create(['vai_tro' => 'le_tan'])->refresh();
        $this->put('/quan-tri/nhan-vien/'.$staff->id, ['ten' => $staff->ten, 'email' => $staff->email, 'vai_tro' => 'quan_tri_vien', 'dang_hoat_dong' => false])->assertRedirect('/quan-tri/nhan-vien');
        $this->assertDatabaseHas('nguoi_dung', ['id' => $staff->id, 'vai_tro' => 'quan_tri_vien', 'dang_hoat_dong' => false]);
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'cap_nhat_nhan_vien', 'doi_tuong_id' => $staff->id]);
        $this->actingAs($staff)->get('/quan-tri')->assertRedirect('/dang-nhap');
        $this->assertGuest();
    }

    public function test_staff_cannot_manage_users_and_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $staff = User::factory()->create(['vai_tro' => 'le_tan'])->refresh();
        $data = ['ten' => 'Test', 'email' => $admin->email, 'vai_tro' => 'quan_tri_vien',
            'dang_hoat_dong' => true, 'password' => 'Staff-password-8', 'password_confirmation' => 'Staff-password-8'];
        $this->actingAs($staff)->post('/quan-tri/nhan-vien', $data)->assertForbidden();
        $this->get('/quan-tri/nhan-vien')->assertForbidden();
        $this->put('/quan-tri/nhan-vien/'.$staff->id, $data)->assertForbidden();
        $this->actingAs($admin)->post('/quan-tri/nhan-vien', $data)->assertSessionHasErrors('email');
        $this->withoutVite()->get('/quan-tri/nhan-vien/'.$staff->id.'/sua')->assertOk();
        $this->put('/quan-tri/nhan-vien/'.$staff->id, ['ten' => 'Changed', 'email' => $staff->email, 'vai_tro' => 'le_tan', 'dang_hoat_dong' => true])->assertRedirect('/quan-tri/nhan-vien');
        $this->assertSame($staff->password, $staff->fresh()->password);
    }
}
