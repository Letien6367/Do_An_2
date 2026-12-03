<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatPhongOnlineTest extends TestCase
{
    private User $user;

    private KhachHang $customer;

    private LoaiPhong $type;

    private int $policyId;

    private array $roomIds = [];

    private array $morePolicies = [];

    private array $serviceIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 3));
        $this->user = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->customer = KhachHang::create(['nguoi_dung_id' => $this->user->id, 'ten' => 'Khách online',
            'email' => $this->user->email, 'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $this->type = LoaiPhong::create(['ma' => 'WEB18-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng đặt online',
            'so_khach_toi_da' => 2, 'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        for ($i = 0; $i < 2; $i++) {
            $this->roomIds[] = DB::table('phong')->insertGetId(['loai_phong_id' => $this->type->id,
                'so_phong' => 'W18-'.bin2hex(random_bytes(4)), 'tang' => '1']);
        }
        $this->policyId = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Chính sách online thử',
            'dieu_khoan' => 'Hủy theo điều khoản thử', 'so_gio_huy_mien_phi_truoc_khi_nhan' => 24,
            'phan_tram_phi_huy_muon' => 50]);
    }

    protected function tearDown(): void
    {
        try {
            $bookings = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->pluck('id');
            $details = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $bookings)->pluck('id');
            $invoiceIds = DB::table('hoa_don')->whereIn('phieu_dat_phong_id', $bookings)->pluck('id');
            DB::table('chi_tiet_hoa_don')->whereIn('hoa_don_id', $invoiceIds)->delete();
            DB::table('hoa_don')->whereIn('id', $invoiceIds)->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $bookings)->delete();
            DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
            DB::table('dich_vu')->whereIn('id', $this->serviceIds)->delete();
            DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
            DB::table('chi_tiet_dat_phong')->whereIn('id', $details)->delete();
            DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $bookings)->delete();
            DB::table('phieu_dat_phong')->whereIn('id', $bookings)->delete();
            DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $this->type->id)->delete();
            DB::table('phong')->whereIn('id', $this->roomIds)->delete();
            DB::table('chinh_sach_dat_phong')->whereIn('id', $this->morePolicies)->delete();
            DB::table('chinh_sach_dat_phong')->where('id', $this->policyId)->delete();
            $this->type->delete();
            $this->customer->delete();
            $this->user->delete();
        } finally {
            parent::tearDown();
        }
    }

    private function input(): array
    {
        return ['ten_lien_he' => 'Khách online', 'so_dien_thoai_lien_he' => '0901234567',
            'email_lien_he' => 'online@example.test', 'yeu_cau_dac_biet' => 'Tầng yên tĩnh',
            'phong' => [
                ['loai_phong_id' => $this->type->id, 'ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-12',
                    'so_luong' => 1, 'so_khach' => 2, 'danh_sach_khach' => [['An', 'Bình']]],
                ['loai_phong_id' => $this->type->id, 'ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-12',
                    'so_luong' => 1, 'so_khach' => 1, 'danh_sach_khach' => [['Chi']]],
            ]];
    }

    public function test_online_preview_confirm_saved_receipt_and_owner_scope(): void
    {
        $this->get('/dat-phong')->assertRedirect('/dang-nhap');
        $this->actingAs($this->user);
        $this->get('/dat-phong?'.http_build_query(['loai_phong_id' => $this->type->id, 'ngay_nhan' => '2026-12-10',
            'ngay_tra' => '2026-12-12', 'so_phong' => 2, 'so_khach' => 2]))->assertOk()
            ->assertInertia(fn ($page) => $page->component('NguoiDung/DatPhong/TaoMoi')->has('duLieu.phong', 2));
        $this->post('/dat-phong/xem-truoc', [...$this->input(), 'tong_tien' => 1, 'khach_hang_id' => 999999])
            ->assertRedirect('/dat-phong/xac-nhan');
        $this->get('/dat-phong/xac-nhan')->assertOk()->assertInertia(fn ($page) => $page
            ->where('baoGia.tong_tien', 2400000)->where('duLieu.phong.0.danh_sach_khach.0.0', 'An')
            ->where('duLieu.phong.1.danh_sach_khach.0.0', 'Chi')
            ->where('luuTru.gio_nhan_phong', '14:00'));
        $response = $this->post('/dat-phong/xac-nhan', ['tong_tien' => 1, 'khach_hang_id' => 999999]);
        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertMatchesRegularExpression('~/dat-phong/DP[A-F0-9]{30}$~', $location);
        $this->get($location)->assertOk()->assertInertia(fn ($page) => $page->component('NguoiDung/DatPhong/ThanhCong')
            ->where('phieu.tong_tien', 2400000)->where('phieu.phong.0.danh_sach_khach.0', 'An')
            ->where('phieu.phong.1.danh_sach_khach.0', 'Chi')->where('phieu.phong.0.dem.0.tong_tien', 600000));
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $this->assertSame('truc_tuyen', $booking->kenh_dat);
        $this->assertSame(2, DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)->count());
        $this->assertSame(4, DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', DB::table('chi_tiet_dat_phong')
            ->where('phieu_dat_phong_id', $booking->id)->pluck('id'))->count());
        $this->post('/dat-phong/xac-nhan')->assertRedirect($location);
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        $other = User::factory()->create(['vai_tro' => 'khach_hang']);
        $otherCustomer = KhachHang::create(['nguoi_dung_id' => $other->id, 'ten' => 'Khách khác',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        try {
            $this->actingAs($other)->get($location)->assertNotFound();
        } finally {
            $otherCustomer->delete();
            $other->delete();
        }
    }

    public function test_price_and_stock_changes_require_new_preview(): void
    {
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $data = $this->input();
        $this->post('/dat-phong/xem-truoc', $data)->assertRedirect('/dat-phong/xac-nhan');
        DB::table('gia_phong_theo_ngay')->insert(['loai_phong_id' => $this->type->id,
            'ngay_luu_tru' => '2026-12-10', 'don_gia' => 700000]);
        $this->from('/dat-phong/xac-nhan')->post('/dat-phong/xac-nhan')->assertRedirect('/dat-phong/xac-nhan')
            ->assertSessionHasErrors('bao_gia_hash');
        $this->assertSame(0, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        $this->post('/dat-phong/xem-truoc', $data)->assertRedirect('/dat-phong/xac-nhan');
        $this->get('/dat-phong/xac-nhan')->assertOk()->assertInertia(fn ($page) => $page->where('baoGia.tong_tien', 2600000));
        DB::table('phong')->where('id', $this->roomIds[1])->update(['dang_hoat_dong' => false]);
        $this->from('/dat-phong/xac-nhan')->post('/dat-phong/xac-nhan')->assertRedirect('/dat-phong/xac-nhan')
            ->assertSessionHasErrors('phong.0.so_luong');
        $this->assertSame(0, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        DB::table('phong')->where('id', $this->roomIds[1])->update(['dang_hoat_dong' => true]);
        DB::table('chinh_sach_dat_phong')->where('id', $this->policyId)->update(['dang_hoat_dong' => false]);
        $this->morePolicies[] = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Bản mới', 'dieu_khoan' => 'Điều khoản mới',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 48, 'phan_tram_phi_huy_muon' => 30]);
        $this->from('/dat-phong/xac-nhan')->post('/dat-phong/xac-nhan')->assertRedirect('/dat-phong/xac-nhan')
            ->assertSessionHasErrors('chinh_sach');
        $this->assertSame(0, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        $this->get('/dat-phong?'.http_build_query(['loai_phong_id' => $this->type->id,
            'ngay_nhan' => '2026-12-20', 'ngay_tra' => '2026-12-21', 'so_phong' => 1, 'so_khach' => 1]))->assertOk()
            ->assertInertia(fn ($page) => $page->has('duLieu.phong', 1)->where('duLieu.phong.0.ngay_nhan', '2026-12-20'));
    }

    public function test_history_groups_pagination_owner_and_saved_price(): void
    {
        $this->actingAs($this->user)->get('/dat-phong-cua-toi')->assertOk()->assertInertia(fn ($page) => $page
            ->component('NguoiDung/DatPhong/LichSu')->where('phieu.total', 0));
        $codes = [];
        for ($i = 0; $i < 12; $i++) {
            $codes[] = 'DP'.strtoupper(bin2hex(random_bytes(15)));
            $bookingId = DB::table('phieu_dat_phong')->insertGetId(['ma' => $codes[$i], 'khach_hang_id' => $this->customer->id,
                'kenh_dat' => 'truc_tuyen', 'trang_thai' => $i === 0 ? 'da_huy' : 'da_xac_nhan',
                'ten_lien_he' => 'Khách online', 'so_dien_thoai_lien_he' => '0901234567',
                'chinh_sach_id' => $this->policyId, 'ma_hang_khi_dat' => 'THUONG',
                'phan_tram_giam_theo_hang_khi_dat' => 0]);
            $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $bookingId,
                'loai_phong_id' => $this->type->id, 'ngay_nhan_phong' => '2026-12-10', 'ngay_tra_phong' => '2026-12-11',
                'so_khach' => 1, 'danh_sach_khach' => json_encode(['An'])]);
            DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $this->type->id,
                'ngay_luu_tru' => '2026-12-10', 'gia_goc' => 600000, 'tien_giam_theo_hang' => 30000]);
        }
        $firstBooking = DB::table('phieu_dat_phong')->where('ma', $codes[0])->value('id');
        $extraDetail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $firstBooking,
            'loai_phong_id' => $this->type->id, 'ngay_nhan_phong' => '2026-12-10', 'ngay_tra_phong' => '2026-12-11',
            'so_khach' => 1, 'danh_sach_khach' => json_encode(['Bình'])]);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $extraDetail, 'loai_phong_id' => $this->type->id,
            'ngay_luu_tru' => '2026-12-10', 'gia_goc' => 600000]);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $firstBooking,
            'ma_yeu_cau_giao_dich' => 'TEST19-'.bin2hex(random_bytes(5)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 100000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now('UTC')]);
        $this->serviceIds[] = DB::table('dich_vu')->insertGetId(['ten' => 'Bữa sáng', 'don_vi_tinh' => 'suất', 'don_gia' => 80000]);
        DB::table('phieu_dich_vu')->insert(['chi_tiet_dat_phong_id' => $extraDetail, 'dich_vu_id' => $this->serviceIds[0],
            'ten_dich_vu' => 'Bữa sáng', 'so_luong' => 1, 'don_gia' => 80000]);
        $invoice = DB::table('hoa_don')->insertGetId(['phieu_dat_phong_id' => $firstBooking,
            'so_hoa_don' => 'HD19-'.bin2hex(random_bytes(5)), 'ten_nguoi_nhan' => 'Khách online',
            'nguoi_lap_id' => $this->user->id, 'thoi_diem_lap' => now('UTC'), 'tien_da_thu_khi_lap' => 100000]);
        DB::table('chi_tiet_hoa_don')->insert(['hoa_don_id' => $invoice, 'loai' => 'tien_phong',
            'mo_ta' => 'Tiền phòng', 'so_luong' => 2, 'don_gia' => 600000, 'tien_giam' => 30000]);
        $this->type->update(['gia_co_ban' => 900000]);
        $this->customer->update(['hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('id')]);
        $this->get('/dat-phong-cua-toi')->assertOk()->assertInertia(fn ($page) => $page
            ->where('phieu.total', 12)->has('phieu.data', 10)->where('phieu.data.0.tong_tien', 570000));
        $this->get('/dat-phong-cua-toi?page=2')->assertOk()->assertInertia(fn ($page) => $page->has('phieu.data', 2));
        $this->get('/dat-phong-cua-toi?nhom=da_dong')->assertOk()->assertInertia(fn ($page) => $page
            ->where('phieu.total', 1)->where('phieu.data.0.ma', $codes[0])->where('phieu.data.0.so_phong', 2)
            ->where('phieu.data.0.tong_tien', 1170000));
        $this->get('/dat-phong/'.$codes[0])->assertOk()->assertInertia(fn ($page) => $page
            ->where('phieu.trang_thai', 'da_huy')->where('phieu.tong_tien', 1170000)
            ->where('phieu.phong.0.danh_sach_khach.0', 'An')->where('phieu.phong.1.danh_sach_khach.0', 'Bình')
            ->where('phieu.tien_coc', 100000)->has('phieu.dich_vu', 1)->has('phieu.chi_tiet_hoa_don', 1));
        $other = User::factory()->create(['vai_tro' => 'khach_hang']);
        $otherCustomer = KhachHang::create(['nguoi_dung_id' => $other->id, 'ten' => 'Khách khác',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        try {
            $this->actingAs($other)->get('/dat-phong-cua-toi')->assertOk()->assertInertia(fn ($page) => $page->where('phieu.total', 0));
            $this->get('/dat-phong/'.$codes[0])->assertNotFound();
            $this->get('/dat-phong/1')->assertNotFound();
        } finally {
            $otherCustomer->delete();
            $other->delete();
        }
    }
}
