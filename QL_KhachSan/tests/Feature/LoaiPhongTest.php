<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class LoaiPhongTest extends TestCase
{
    use DatabaseTransactions;

    private function data(): array
    {
        return ['ma' => 'TEST09', 'ten' => 'Loại phòng thử', 'mo_ta' => 'Phòng thử',
            'so_khach_toi_da' => 2, 'gia_co_ban' => 600000, 'dang_hoat_dong' => true,
            'danh_sach_anh' => ['https://example.com/first.jpg', 'https://example.com/second.jpg'],
            'tien_nghi' => [' wifi ', '  ĐIỀU   HÒA  '],
        ];
    }

    public function test_create_and_reorder_images_with_normalized_amenities(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $data = $this->data();
        $this->actingAs($admin)->post('/quan-tri/loai-phong', $data)->assertRedirect('/quan-tri/loai-phong');
        $type = LoaiPhong::where('ma', $data['ma'])->sole();
        $this->assertSame($data['danh_sach_anh'], $type->danh_sach_anh);
        $this->assertSame(['Wi-Fi', 'Điều hòa'], $type->tien_nghi);
        $this->put('/quan-tri/loai-phong/'.$type->id, [...$data, 'danh_sach_anh' => array_reverse($data['danh_sach_anh'])])->assertRedirect('/quan-tri/loai-phong');
        $this->assertSame(array_reverse($data['danh_sach_anh']), $type->fresh()->danh_sach_anh);
        $this->withoutVite()->get('/quan-tri/loai-phong?tu_khoa=TEST09')->assertInertia(fn (Assert $page) => $page
            ->where('loaiPhong.total', 1)->where('loaiPhong.data.0.danh_sach_anh.0', $data['danh_sach_anh'][1]));
    }

    public function test_validation_preserves_images_and_rejects_duplicate_codes_and_amenities(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $type = LoaiPhong::create($this->data());
        $this->actingAs($admin)->post('/quan-tri/loai-phong', $this->data())->assertSessionHasErrors('ma');
        $this->put('/quan-tri/loai-phong/'.$type->id, [
            ...$this->data(), 'so_khach_toi_da' => 0, 'gia_co_ban' => -1,
            'danh_sach_anh' => ['javascript:alert(1)'], 'tien_nghi' => ['wifi', 'Wi-Fi'],
        ])->assertSessionHasErrors(['so_khach_toi_da', 'gia_co_ban', 'danh_sach_anh.0', 'tien_nghi.0']);
        $this->assertSame($this->data()['danh_sach_anh'], $type->fresh()->danh_sach_anh);
    }

    public function test_base_price_change_preserves_booked_night_and_access_is_admin_only(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $type = LoaiPhong::create($this->data());
        $fixture = PhieuDatFixture::tao($type);
        $this->actingAs($admin)->put('/quan-tri/loai-phong/'.$type->id, [
            ...$this->data(), 'gia_co_ban' => 950000, 'dang_hoat_dong' => false,
        ])->assertRedirect('/quan-tri/loai-phong');
        $this->assertDatabaseHas('dem_luu_tru', ['id' => $fixture['dem'], 'gia_goc' => 600000]);
        $this->assertDatabaseHas('loai_phong', ['id' => $type->id, 'gia_co_ban' => 950000, 'dang_hoat_dong' => false]);
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['hanh_dong' => 'cap_nhat_loai_phong', 'doi_tuong_id' => $type->id, 'nguoi_thuc_hien_id' => $admin->id]);
        foreach (['khach_hang', 'le_tan'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role])->refresh();
            $this->actingAs($user)->get('/quan-tri/loai-phong')->assertForbidden();
            $this->put('/quan-tri/loai-phong/'.$type->id, $this->data())->assertForbidden();
        }
    }
}
