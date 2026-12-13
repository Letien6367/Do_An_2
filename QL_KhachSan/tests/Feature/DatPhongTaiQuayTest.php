<?php

namespace Tests\Feature;

use App\Mail\ThongBaoDatPhong;
use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DatPhongTaiQuayTest extends TestCase
{
    private User $staff;

    private LoaiPhong $type;

    private int $policy;

    private array $customers = [];

    private array $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 3));
        $this->staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->type = LoaiPhong::create(['ma' => 'COUNTER-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng tại quầy',
            'so_khach_toi_da' => 2, 'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        for ($i = 0; $i < 2; $i++) {
            $this->rooms[] = DB::table('phong')->insertGetId(['loai_phong_id' => $this->type->id,
                'so_phong' => 'C20-'.bin2hex(random_bytes(4)), 'tang' => '1']);
        }
        $this->policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Chính sách tại quầy', 'dieu_khoan' => 'Điều khoản thử',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
    }

    protected function tearDown(): void
    {
        try {
            $ids = array_map(fn ($customer) => $customer->id, $this->customers);
            $bookings = DB::table('phieu_dat_phong')->whereIn('khach_hang_id', $ids)->pluck('id');
            $details = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $bookings)->pluck('id');
            DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
            DB::table('chi_tiet_dat_phong')->whereIn('id', $details)->delete();
            DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $bookings)->delete();
            DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $this->staff->id)->delete();
            DB::table('phieu_dat_phong')->whereIn('id', $bookings)->delete();
            foreach ($this->customers as $customer) {
                $customer->delete();
            }
            DB::table('phong')->whereIn('id', $this->rooms)->delete();
            DB::table('chinh_sach_dat_phong')->where('id', $this->policy)->delete();
            $this->type->delete();
            $this->staff->delete();
        } finally {
            parent::tearDown();
        }
    }

    private function input(): array
    {
        return ['ten_lien_he' => 'Khách quầy', 'so_dien_thoai_lien_he' => '0900111222',
            'email_lien_he' => 'guest@example.test', 'phong' => [[
                'loai_phong_id' => $this->type->id, 'ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-12',
                'so_luong' => 1, 'so_khach' => 1, 'danh_sach_khach' => [['Khách quầy']],
            ]]];
    }

    public function test_walkin_create_find_by_code_and_book_with_server_selected_customer(): void
    {
        Mail::fake();
        $this->actingAs($this->staff)->post('/le-tan/khach-hang', ['ten' => 'Khách quầy',
            'email' => 'guest@example.test', 'so_dien_thoai' => '0900111222'])->assertRedirect();
        $customer = KhachHang::where('email', 'guest@example.test')->orderByDesc('id')->firstOrFail();
        $this->customers[] = $customer;
        $this->assertNull($customer->nguoi_dung_id);
        $this->get('/le-tan/khach-hang?tim=0900111222')->assertOk()->assertInertia(fn ($page) => $page
            ->where('khachHang.data.0.id', $customer->id));
        $this->get('/le-tan/dat-phong?khach_hang_id='.$customer->id)->assertOk()->assertInertia(fn ($page) => $page
            ->component('LeTan/DatPhong/TaoMoi')->where('khachHang.id', $customer->id));
        $this->post('/le-tan/dat-phong/xem-truoc', $this->input())->assertRedirect('/le-tan/dat-phong/xac-nhan');
        $this->get('/le-tan/dat-phong/xac-nhan')->assertOk()->assertInertia(fn ($page) => $page
            ->where('baoGia.tong_tien', 1200000)->where('khachHang.id', $customer->id));
        $this->post('/le-tan/dat-phong/xac-nhan', ['khach_hang_id' => 999999, 'tong_tien' => 1])
            ->assertRedirect('/le-tan/khach-hang/'.$customer->id);
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $customer->id)->sole();
        $this->assertSame('tai_quay', $booking->kenh_dat);
        $this->assertSame($this->staff->id, (int) $booking->nguoi_tao_id);
        $this->assertSame('da_xac_nhan', $booking->trang_thai);
        Mail::assertSent(ThongBaoDatPhong::class, fn ($mail) => $mail->hasTo('guest@example.test') && $mail->thongTin['loai'] === 'xac_nhan');
        $this->post('/le-tan/dat-phong/xac-nhan')->assertRedirect('/le-tan/khach-hang/'.$customer->id);
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $customer->id)->count());
        $this->get('/le-tan/khach-hang?tim='.$booking->ma)->assertOk()->assertInertia(fn ($page) => $page
            ->where('khachHang.total', 1)->where('khachHang.data.0.id', $customer->id));
        $this->get('/le-tan/khach-hang/'.$customer->id)->assertOk()->assertInertia(fn ($page) => $page
            ->where('phieu.data.0.ma', $booking->ma)->where('phieu.data.0.tong_tien', 1200000));
    }

    public function test_existing_vip_keeps_owner_and_customer_cannot_read_staff_pages(): void
    {
        $customer = KhachHang::create(['ten' => 'Khách VIP', 'so_dien_thoai' => '0900999888',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('id')]);
        $this->customers[] = $customer;
        $this->actingAs($this->staff)->get('/le-tan/dat-phong?khach_hang_id='.$customer->id)->assertOk();
        $this->post('/le-tan/dat-phong/xem-truoc', $this->input())->assertRedirect('/le-tan/dat-phong/xac-nhan');
        $this->get('/le-tan/dat-phong/xac-nhan')->assertOk()->assertInertia(fn ($page) => $page
            ->where('baoGia.ma_hang', 'VIP')->where('baoGia.tong_tien', 1140000));
        $this->post('/le-tan/dat-phong/xac-nhan')->assertRedirect();
        $this->assertSame(1, DB::table('khach_hang')->where('so_dien_thoai', '0900999888')->count());
        $this->assertSame($customer->id, (int) DB::table('phieu_dat_phong')->where('khach_hang_id', $customer->id)->sole()->khach_hang_id);
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        try {
            $this->actingAs($guest)->get('/le-tan/khach-hang')->assertForbidden();
            $this->get('/le-tan/khach-hang/'.$customer->id)->assertForbidden();
            $this->post('/le-tan/khach-hang', ['ten' => 'Lạ', 'so_dien_thoai' => '000'])->assertForbidden();
            $this->get('/le-tan/dat-phong?khach_hang_id='.$customer->id)->assertForbidden();
        } finally {
            $guest->delete();
        }
    }
}
