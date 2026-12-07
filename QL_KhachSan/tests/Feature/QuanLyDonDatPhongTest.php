<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuanLyDonDatPhongTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        try {
            DB::rollBack();
        } finally {
            parent::tearDown();
        }
    }

    public function test_both_staff_roles_see_online_and_counter_bookings_with_correct_totals_and_filters(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $customer = DB::table('khach_hang')->insertGetId(['ten' => 'Khách thử danh sách', 'so_dien_thoai' => '0900999777',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Chính sách thử đơn', 'dieu_khoan' => 'Hủy trước 24 giờ',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $type = DB::table('loai_phong')->insertGetId(['ma' => 'TEST-DON-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng thử đơn',
            'danh_sach_anh' => '[]', 'tien_nghi' => '[]', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000]);
        $makeBooking = function (string $channel) use ($customer, $policy, $type, $staff): int {
            $id = DB::table('phieu_dat_phong')->insertGetId(['ma' => 'DP'.strtoupper(bin2hex(random_bytes(15))),
                'khach_hang_id' => $customer, 'kenh_dat' => $channel, 'nguoi_tao_id' => $channel === 'tai_quay' ? $staff->id : null,
                'trang_thai' => 'da_xac_nhan', 'ten_lien_he' => 'Khách thử danh sách',
                'so_dien_thoai_lien_he' => '0900999777', 'chinh_sach_id' => $policy,
                'ma_hang_khi_dat' => 'THUONG', 'phan_tram_giam_theo_hang_khi_dat' => 0]);
            foreach (range(1, $channel === 'truc_tuyen' ? 2 : 1) as $room) {
                $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $id,
                    'loai_phong_id' => $type, 'ngay_nhan_phong' => '2026-12-10', 'ngay_tra_phong' => '2026-12-11',
                    'so_khach' => 1, 'danh_sach_khach' => '[]']);
                DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $type,
                    'ngay_luu_tru' => '2026-12-10', 'gia_goc' => 600000, 'tien_giam_theo_hang' => 0,
                    'tien_giam_khuyen_mai' => 0]);
            }

            return $id;
        };
        $online = $makeBooking('truc_tuyen');
        $counter = $makeBooking('tai_quay');
        $payment = DB::table('giao_dich_thanh_toan')->insertGetId(['phieu_dat_phong_id' => $online,
            'ma_yeu_cau_giao_dich' => 'TEST-DON-'.bin2hex(random_bytes(6)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 300000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now()]);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $online,
            'ma_yeu_cau_giao_dich' => 'TEST-HOAN-'.bin2hex(random_bytes(6)), 'loai' => 'hoan_tien',
            'giao_dich_goc_id' => $payment, 'phuong_thuc' => 'tien_mat', 'so_tien' => 100000,
            'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now()]);
        DB::table('yeu_cau_doi_huy')->insert(['phieu_dat_phong_id' => $online, 'loai' => 'huy',
            'trang_thai' => 'cho_xu_ly', 'ly_do' => 'Khách yêu cầu hủy']);

        foreach ([$staff, $admin] as $user) {
            $this->actingAs($user)->get('/le-tan/don-dat-phong?tim=0900999777')->assertOk()
                ->assertInertia(fn ($page) => $page->component('LeTan/DonDatPhong/DanhSach')
                    ->where('phieu.data.0.tong_tien_phong', 600000)
                    ->where('phieu.data.1.tong_tien_phong', 1200000)
                    ->where('phieu.data.1.tien_da_thu', 200000)
                    ->where('phieu.data.1.so_phong', 2));
            $this->get('/le-tan/don-dat-phong?kenh=truc_tuyen&ngay_nhan=2026-12-10&yeu_cau_cho=1')->assertInertia(fn ($page) => $page
                ->where('phieu.total', 1)->where('phieu.data.0.id', $online));
            $this->get('/le-tan/don-dat-phong/'.$online)->assertInertia(fn ($page) => $page
                ->component('LeTan/DonDatPhong/ChiTiet')->where('phieu.tong_tien_phong', 1200000)
                ->where('phieu.tien_da_thu', 200000)->has('phong', 2)->has('yeuCau', 1));
        }
        $this->actingAs($guest)->get('/le-tan/don-dat-phong')->assertForbidden();
        $this->get('/le-tan/don-dat-phong/'.$counter)->assertForbidden();
        $this->actingAs($admin)->get('/le-tan/don-dat-phong/999999999')->assertNotFound();
        $this->get('/le-tan/don-dat-phong?kenh=khong_hop_le')->assertSessionHasErrors('kenh');
    }
}
