<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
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
        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00:00', 'Asia/Ho_Chi_Minh'));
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
        DB::table('phieu_dat_phong')->where('id', $online)->update(['thoi_diem_tao' => '2026-12-06 17:30:00']);
        DB::table('phieu_dat_phong')->where('id', $counter)->update(['thoi_diem_tao' => '2026-12-07 16:59:59']);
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
        DB::table('phieu_dat_phong')->where('id', $counter)->update(['thoi_diem_tao' => '2026-12-07 17:00:00']);
        $this->get('/le-tan/don-dat-phong?tim=0900999777')
            ->assertInertia(fn ($page) => $page->where('boLoc.che_do', 'dang_xu_ly')
                ->where('boLoc.tu_ngay', '')->where('phieu.total', 2));
        $this->get('/le-tan/don-dat-phong?ngay_dat=2026-12-07&tim=0900999777&kenh=truc_tuyen')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 1)
                ->where('phieu.data.0.id', $online)->where('phieu.data.0.ngay_dat', '2026-12-07')
                ->where('phieu.data.0.gio_dat', '00:30')->where('boLoc.tu_ngay', '2026-12-07'));
        $this->get('/le-tan/don-dat-phong?ngay_dat=2026-12-08&tim=0900999777')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 1)->where('phieu.data.0.id', $counter));
        $this->get('/le-tan/don-dat-phong?ngay_dat=2026-12-09&tim=0900999777')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 0));
        $this->get('/le-tan/don-dat-phong?ngay_dat=invalid')->assertSessionHasErrors('ngay_dat');
    }

    public function test_work_views_keep_old_active_orders_and_only_show_arrivals_still_waiting(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-09 08:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs(User::factory()->create(['vai_tro' => 'le_tan']));
        $make = $this->bookingFactory();
        $waiting = $make('cho_xu_ly');
        $arrival = $make('da_xac_nhan');
        $staying = $make('dang_luu_tru');
        DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $staying)
            ->update(['thoi_diem_nhan_phong' => '2026-12-09 00:00:00']);
        $cancelledRoom = $make('da_xac_nhan');
        DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', DB::table('chi_tiet_dat_phong')
            ->where('phieu_dat_phong_id', $cancelledRoom)->select('id'))->update(['trang_thai' => 'da_tra_cho']);
        $closed = [];
        foreach (['da_hoan_tat', 'da_huy', 'het_han', 'khong_den'] as $status) {
            $closed[] = $make($status);
        }
        foreach ([$arrival, $closed[0]] as $id) {
            DB::table('yeu_cau_doi_huy')->insert(['phieu_dat_phong_id' => $id, 'loai' => 'huy',
                'trang_thai' => 'cho_xu_ly', 'ly_do' => 'Yêu cầu cần xử lý']);
        }
        // Một đơn có nhiều phòng đến hôm nay vẫn chỉ xuất hiện một lần.
        $detail = (array) DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $arrival)->first();
        unset($detail['id']);
        $detailId = DB::table('chi_tiet_dat_phong')->insertGetId($detail);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detailId, 'loai_phong_id' => $detail['loai_phong_id'],
            'ngay_luu_tru' => '2026-12-09', 'gia_goc' => 600000]);

        $this->get('/le-tan/don-dat-phong')->assertInertia(fn ($page) => $page
            ->where('boLoc.che_do', 'dang_xu_ly')->where('boLoc.tu_ngay', '')->where('phieu.total', 4)
            ->where('phieu.data', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all() === collect([$waiting, $arrival, $staying, $cancelledRoom])->sort()->values()->all()));
        $this->get('/le-tan/don-dat-phong?che_do=den_hom_nay')->assertInertia(fn ($page) => $page
            ->where('phieu.total', 1)->where('phieu.data.0.id', $arrival)->where('phieu.data.0.so_phong', 2));
        $this->get('/le-tan/don-dat-phong?che_do=tat_ca')->assertInertia(fn ($page) => $page->where('phieu.total', 8));
        $this->get('/le-tan/don-dat-phong?che_do=yeu_cau')->assertInertia(fn ($page) => $page->where('phieu.total', 2));
        $this->get('/le-tan/don-dat-phong?che_do=dang_xu_ly&trang_thai=da_hoan_tat')->assertInertia(fn ($page) => $page
            ->where('boLoc.che_do', 'tat_ca')->where('phieu.total', 1)->where('phieu.data.0.id', $closed[0]));
        $code = DB::table('phieu_dat_phong')->where('id', $closed[0])->value('ma');
        $this->get('/le-tan/don-dat-phong?'.http_build_query(['tim' => $code, 'che_do' => 'den_hom_nay',
            'kenh' => 'tai_quay', 'trang_thai' => 'da_huy', 'tu_ngay' => '2026-12-30', 'yeu_cau_cho' => '1']))
            ->assertInertia(fn ($page) => $page->where('traMa', true)->where('boLoc.che_do', 'tat_ca')
                ->where('boLoc.tu_ngay', '')->where('boLoc.kenh', '')->where('boLoc.trang_thai', '')
                ->where('phieu.total', 1)->where('phieu.data.0.id', $closed[0]));
    }

    public function test_optional_date_ranges_respect_local_boundaries_filters_and_pagination(): void
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'quan_tri_vien']));
        $make = $this->bookingFactory();
        $before = $make('da_xac_nhan', '2026-12-06 16:59:59');
        $first = $make('da_hoan_tat', '2026-12-06 17:00:00');
        $last = $make('da_xac_nhan', '2026-12-07 16:59:59');
        $after = $make('da_huy', '2026-12-07 17:00:00');
        $this->get('/le-tan/don-dat-phong?tu_ngay=2026-12-07')->assertInertia(fn ($page) => $page
            ->where('phieu.total', 2)->where('boLoc.che_do', 'tat_ca')->where('phieu.data.0.id', $last)
            ->where('phieu.data.1.id', $first));
        $this->get('/le-tan/don-dat-phong?tu_ngay=2026-12-07&den_ngay=2026-12-08&trang_thai=da_huy')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 1)->where('phieu.data.0.id', $after));
        $this->get('/le-tan/don-dat-phong?che_do=tat_ca&loai_ngay=ngay_nhan&tu_ngay=2026-12-09')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 4));
        $this->get('/le-tan/don-dat-phong?loai_ngay=ngay_nhan&tu_ngay=2026-12-10')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 0));
        foreach (range(1, 20) as $i) {
            $make('da_xac_nhan', '2026-12-07 12:00:00');
        }
        $this->get('/le-tan/don-dat-phong?che_do=tat_ca&tu_ngay=2026-12-07&page=2')
            ->assertInertia(fn ($page) => $page->where('phieu.total', 22)->where('phieu.current_page', 2)
                ->has('phieu.data', 2)->where('phieu.data.1.id', $first)
                ->where('phieu.prev_page_url', fn ($url) => str_contains($url, 'tu_ngay=2026-12-07') && str_contains($url, 'che_do=tat_ca')));
        foreach ([['den_ngay=2026-12-08', 'tu_ngay'], ['tu_ngay=2026-12-08&den_ngay=2026-12-07', 'den_ngay'],
            ['tu_ngay=invalid', 'tu_ngay'], ['che_do=invalid', 'che_do'], ['loai_ngay=invalid', 'loai_ngay']] as [$query, $field]) {
            $this->get('/le-tan/don-dat-phong?'.$query)->assertSessionHasErrors($field);
        }
    }

    private function bookingFactory(): \Closure
    {
        $customer = DB::table('khach_hang')->insertGetId(['ten' => 'Khách thử bộ lọc',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Thử bộ lọc', 'dieu_khoan' => 'Thử',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $type = DB::table('loai_phong')->insertGetId(['ma' => 'LOC-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng thử lọc',
            'danh_sach_anh' => '[]', 'tien_nghi' => '[]', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000]);

        return function (string $status, string $created = '2026-12-01 01:00:00') use ($customer, $policy, $type): int {
            $id = DB::table('phieu_dat_phong')->insertGetId(['ma' => 'DP'.strtoupper(bin2hex(random_bytes(15))),
                'khach_hang_id' => $customer, 'kenh_dat' => 'truc_tuyen', 'trang_thai' => $status,
                'ten_lien_he' => 'Khách thử bộ lọc', 'so_dien_thoai_lien_he' => '0900123456',
                'chinh_sach_id' => $policy, 'ma_hang_khi_dat' => 'THUONG',
                'phan_tram_giam_theo_hang_khi_dat' => 0, 'thoi_diem_tao' => $created,
                'han_giu_cho' => $status === 'cho_xu_ly' ? '2026-12-09 02:00:00' : null]);
            $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $id,
                'loai_phong_id' => $type, 'ngay_nhan_phong' => '2026-12-09', 'ngay_tra_phong' => '2026-12-10',
                'so_khach' => 1, 'danh_sach_khach' => '[]']);
            DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $type,
                'ngay_luu_tru' => '2026-12-09', 'gia_goc' => 600000]);

            return $id;
        };
    }
}
