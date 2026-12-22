<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BaoCaoTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $tier = DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id');
        $customer = DB::table('khach_hang')->insertGetId(['ten' => 'Khách báo cáo', 'hang_thanh_vien_id' => $tier]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Báo cáo', 'dieu_khoan' => 'Test',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $type = DB::table('loai_phong')->insertGetId(['ma' => 'BC-'.bin2hex(random_bytes(4)), 'ten' => 'Deluxe báo cáo',
            'danh_sach_anh' => '[]', 'tien_nghi' => '[]', 'so_khach_toi_da' => 2, 'gia_co_ban' => 900000]);
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);

        return compact('customer', 'policy', 'type', 'admin');
    }

    private function booking(array $f, string $status, string $time, string $channel = 'truc_tuyen'): int
    {
        return DB::table('phieu_dat_phong')->insertGetId(['ma' => 'DP'.strtoupper(bin2hex(random_bytes(15))),
            'khach_hang_id' => $f['customer'], 'kenh_dat' => $channel, 'trang_thai' => $status,
            'ten_lien_he' => 'Khách báo cáo', 'so_dien_thoai_lien_he' => '0901234567',
            'chinh_sach_id' => $f['policy'], 'ma_hang_khi_dat' => 'THUONG',
            'phan_tram_giam_theo_hang_khi_dat' => 0, 'thoi_diem_tao' => $time]);
    }

    public function test_revenue_and_cash_use_separate_event_dates_without_join_multiplication(): void
    {
        $this->withoutVite();
        $f = $this->fixture();
        $booking = $this->booking($f, 'da_hoan_tat', '2026-11-29 10:00:00');
        $invoice = DB::table('hoa_don')->insertGetId(['phieu_dat_phong_id' => $booking,
            'so_hoa_don' => 'HD-BC-'.bin2hex(random_bytes(4)), 'ten_nguoi_nhan' => 'Khách báo cáo',
            'nguoi_lap_id' => $f['admin']->id, 'thoi_diem_lap' => '2026-11-30 17:30:00',
            'tien_da_thu_khi_lap' => 300000]);
        foreach ([['tien_phong', 900000, 45000], ['dich_vu', 100000, 0], ['phi_huy', 50000, 0]] as [$type, $price, $discount]) {
            DB::table('chi_tiet_hoa_don')->insert(['hoa_don_id' => $invoice, 'loai' => $type,
                'mo_ta' => 'Dòng '.$type, 'so_luong' => 1, 'don_gia' => $price, 'tien_giam' => $discount]);
        }
        $deposit = DB::table('giao_dich_thanh_toan')->insertGetId(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'BC-'.bin2hex(random_bytes(6)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 300000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => '2026-11-29 17:00:00']);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'BC-'.bin2hex(random_bytes(6)), 'loai' => 'thanh_toan',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 200000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => '2026-11-30 17:45:00']);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'BC-'.bin2hex(random_bytes(6)), 'loai' => 'hoan_tien',
            'giao_dich_goc_id' => $deposit, 'phuong_thuc' => 'tien_mat', 'so_tien' => 50000,
            'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => '2026-12-01 01:00:00']);
        $this->actingAs($f['admin'])->get('/quan-tri/bao-cao/doanh-thu?tu_ngay=2026-12-01&den_ngay=2026-12-01')
            ->assertInertia(fn ($page) => $page->where('doanhThu.phong', 855000)
                ->where('doanhThu.dich_vu', 100000)->where('doanhThu.phi_huy', 50000)
                ->where('doanhThu.tong', 1005000)->where('dongTien.coc', 0)
                ->where('dongTien.thu_them', 200000)->where('dongTien.hoan', 50000)
                ->where('dongTien.thu_rong', 150000)->where('soHoaDon', 1)
                ->has('chiTiet', 1)->where('chiTiet.0.ky', '2026-12-01')
                ->where('chiTiet.0.doanh_thu', 1005000)->where('chiTiet.0.thu_rong', 150000));
        $this->get('/quan-tri/bao-cao/doanh-thu?tu_ngay=2026-11-30&den_ngay=2026-11-30')
            ->assertInertia(fn ($page) => $page->where('doanhThu.tong', 0)->where('dongTien.coc', 300000));
        $this->get('/quan-tri/bao-cao/doanh-thu?tu_ngay=2026-11-30&den_ngay=2026-12-02&nhom=ngay')
            ->assertInertia(fn ($page) => $page->has('chiTiet', 3)
                ->where('chiTiet.0.coc', 300000)->where('chiTiet.0.doanh_thu', 0)
                ->where('chiTiet.1.so_hoa_don', 1)->where('chiTiet.1.phong', 855000)
                ->where('chiTiet.1.dich_vu', 100000)->where('chiTiet.1.phi_huy', 50000)
                ->where('chiTiet.1.hoan', 50000)->where('chiTiet.2.doanh_thu', 0)
                ->where('chiTiet.2.thu_rong', 0));
        $this->get('/quan-tri/bao-cao/doanh-thu?tu_ngay=2026-11-30&den_ngay=2026-12-02&nhom=thang')
            ->assertInertia(fn ($page) => $page->where('boLoc.nhom', 'thang')->has('chiTiet', 2)
                ->where('chiTiet.0.ky', '2026-11')->where('chiTiet.0.coc', 300000)
                ->where('chiTiet.1.ky', '2026-12')->where('chiTiet.1.doanh_thu', 1005000)
                ->where('chiTiet.1.thu_rong', 150000)->where('soHoaDon', 1));
        $this->get('/quan-tri/bao-cao/doanh-thu?tu_ngay=2026-12-02&den_ngay=2026-12-01')
            ->assertSessionHasErrors('den_ngay');
        $this->get('/quan-tri/bao-cao/doanh-thu?nhom=sai')->assertSessionHasErrors('nhom');
        $this->travelTo(CarbonImmutable::parse('2026-11-30 18:00:00', 'UTC'));
        $this->get('/quan-tri')->assertInertia(fn ($page) => $page
            ->where('ngayBaoCao', '2026-12-01')->where('tongQuan.thuc_thu_hom_nay', 150000)
            ->where('tongQuan.doanh_thu_hom_nay', 1005000)->where('tongQuan.so_hoa_don', 1)
            ->where('tongQuan.da_hoan', 50000)->has('theoNgay', 7)
            ->where('theoNgay.5.ky', '2026-11-30')->where('theoNgay.5.thu_rong', 300000)
            ->where('theoNgay.5.doanh_thu', 0)->where('theoNgay.6.doanh_thu', 1005000)
            ->where('theoNgay.6.thu_rong', 150000)->where('donThang.truc_tuyen', 0));
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->actingAs($staff)->get('/quan-tri/bao-cao/doanh-thu')->assertForbidden();
        $this->actingAs($guest)->get('/quan-tri/bao-cao/doanh-thu')->assertForbidden();
    }

    public function test_dashboard_metrics_follow_hotel_day_and_exclude_inactive_inventory(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 17:10:00', 'UTC'));
        $f = $this->fixture();
        $activeRooms = DB::table('phong')->where('dang_hoat_dong', true)->count();
        foreach ([true, false] as $active) {
            DB::table('phong')->insert(['loai_phong_id' => $f['type'],
                'so_phong' => 'BC-D-'.bin2hex(random_bytes(3)), 'tang' => '1', 'dang_hoat_dong' => $active]);
        }
        foreach ([
            ['da_xac_nhan', '2026-12-07 17:00:00', ['da_giu_cho', 'da_giu_cho', 'da_tra_cho']],
            ['da_xac_nhan', '2026-12-07 16:59:59', ['da_giu_cho']],
            ['da_xac_nhan', '2026-12-08 17:00:00', ['da_giu_cho']],
            ['cho_xac_nhan', '2026-12-07 17:05:00', ['da_giu_cho']],
        ] as [$status, $time, $nights]) {
            $booking = $this->booking($f, $status, $time);
            $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $booking,
                'loai_phong_id' => $f['type'], 'ngay_nhan_phong' => '2026-12-09', 'ngay_tra_phong' => '2026-12-12', 'so_khach' => 1]);
            foreach ($nights as $i => $night) {
                DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $f['type'],
                    'ngay_luu_tru' => '2026-12-'.(9 + $i), 'trang_thai' => $night, 'gia_goc' => 900000]);
            }
        }
        $this->actingAs($f['admin'])->get('/quan-tri')->assertInertia(fn ($page) => $page
            ->where('ngayBaoCao', '2026-12-08')
            ->where('tongQuan.phong_dang_mo', $activeRooms + 1)
            ->where('tongQuan.don_hom_nay', 2)->where('donThang.truc_tuyen', 3)->where('donThang.tai_quay', 0)
            ->where('donThang.trang_thai.da_xac_nhan', 2)->where('choXuLy.xac_nhan', 1)
            ->has('theoNgay', 8)->where('theoNgay.7.thu_rong', 0)
            ->where('tongQuan.dem_phong_hom_nay', 2));
    }

    public function test_admin_dashboard_separates_pending_refunds_from_cash_and_protects_guest_details(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-22 14:30', 'Asia/Ho_Chi_Minh'));
        $f = $this->fixture();
        $booking = $this->booking($f, 'da_huy', '2026-12-21 07:00:00', 'tai_quay');
        $deposit = DB::table('giao_dich_thanh_toan')->insertGetId([
            'phieu_dat_phong_id' => $booking, 'loai' => 'dat_coc', 'so_tien' => 500000,
            'ma_yeu_cau_giao_dich' => bin2hex(random_bytes(8)), 'phuong_thuc' => 'tien_mat',
            'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => '2026-12-21 07:00:00',
        ]);
        foreach (['cho_xu_ly', 'thanh_cong', 'that_bai'] as $status) {
            DB::table('giao_dich_thanh_toan')->insert([
                'phieu_dat_phong_id' => $booking, 'loai' => 'hoan_tien', 'so_tien' => 100000, 'giao_dich_goc_id' => $deposit,
                'ma_yeu_cau_giao_dich' => bin2hex(random_bytes(8)), 'phuong_thuc' => 'tien_mat', 'trang_thai' => $status,
                'thoi_diem_thanh_toan' => $status === 'thanh_cong' ? '2026-12-22 01:00:00' : null,
            ]);
        }
        $this->actingAs($f['admin'])->get('/quan-tri')->assertInertia(fn ($page) => $page
            ->where('tongQuan.doanh_thu_hom_nay', 0)->where('tongQuan.thuc_thu_hom_nay', -100000)
            ->where('theoNgay.20.thu_rong', 500000)->where('theoNgay.21.thu_rong', -100000)
            ->where('donThang.tai_quay', 1)->where('donThang.trang_thai.da_huy', 1)
            ->has('choXuLy.hoan_tien', 1)->where('choXuLy.hoan_tien.0.phieu_dat_phong_id', $booking)
            ->missing('choXuLy.hoan_tien.0.ma_yeu_cau_giao_dich')->missing('lichNhan')->missing('lichTra'));
        $this->actingAs(User::factory()->create(['vai_tro' => 'le_tan']))->get('/quan-tri')->assertForbidden();
        $this->get('/le-tan')->assertInertia(fn ($page) => $page->missing('theoNgay')->missing('choXuLy.hoan_tien'));
    }

    public function test_capacity_uses_room_nights_minus_maintenance_and_counts_each_order_once(): void
    {
        $this->withoutVite();
        $f = $this->fixture();
        $room1 = DB::table('phong')->insertGetId(['loai_phong_id' => $f['type'], 'so_phong' => 'BC-A-'.bin2hex(random_bytes(3)), 'tang' => '1']);
        $room2 = DB::table('phong')->insertGetId(['loai_phong_id' => $f['type'], 'so_phong' => 'BC-B-'.bin2hex(random_bytes(3)), 'tang' => '1']);
        DB::table('cong_viec_phong')->insert(['phong_id' => $room2, 'loai' => 'bao_tri',
            'ngay_bat_dau' => '2026-12-07', 'ngay_ket_thuc' => '2026-12-08', 'ghi_chu' => 'Bảo trì']);
        $booking = $this->booking($f, 'da_hoan_tat', '2026-12-06 17:30:00');
        foreach ([$room1, $room2] as $room) {
            $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $booking,
                'loai_phong_id' => $f['type'], 'ngay_nhan_phong' => '2026-12-07', 'ngay_tra_phong' => '2026-12-09', 'so_khach' => 1]);
            if ($room === $room1) {
                foreach (['2026-12-07', '2026-12-08'] as $date) {
                    DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $f['type'],
                        'phong_duoc_xep_id' => $room, 'ngay_luu_tru' => $date, 'trang_thai' => 'da_o', 'gia_goc' => 900000]);
                }
            }
        }
        $this->actingAs($f['admin'])->get('/quan-tri/bao-cao/cong-suat?tu_ngay=2026-12-07&den_ngay=2026-12-08')
            ->assertInertia(fn ($page) => $page->where('congSuat.phong_dem_mo_ban', 2)
                ->where('congSuat.phong_dem_da_o', 2)->where('don.online', 1)
                ->where('don.tai_quay', 0)->where('loaiPhoBien.0.so_phong', 1));
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->actingAs($staff)->get('/quan-tri/bao-cao/cong-suat')->assertForbidden();
    }

    public function test_empty_period_and_returning_customer_use_local_booking_day(): void
    {
        $this->withoutVite();
        $f = $this->fixture();
        $this->actingAs($f['admin'])->get('/quan-tri/bao-cao/cong-suat?tu_ngay=2026-11-01&den_ngay=2026-11-01')
            ->assertInertia(fn ($page) => $page->where('congSuat.phong_dem_mo_ban', 0)
                ->where('congSuat.ty_le', null)->where('don.tong', 0)->where('don.ty_le_huy', null)
                ->where('khachQuayLai', 0));
        $this->booking($f, 'da_hoan_tat', '2026-11-29 10:00:00');
        $this->booking($f, 'da_hoan_tat', '2026-11-30 17:30:00');
        $this->actingAs($f['admin'])->get('/quan-tri/bao-cao/cong-suat?tu_ngay=2026-12-01&den_ngay=2026-12-01')
            ->assertInertia(fn ($page) => $page->where('don.tong', 1)->where('don.online', 1)
                ->where('khachQuayLai', 1));
    }

    public function test_capacity_reconstructs_room_creation_from_audit_history(): void
    {
        $this->withoutVite();
        $f = $this->fixture();
        $room = DB::table('phong')->insertGetId(['loai_phong_id' => $f['type'],
            'so_phong' => 'BC-C-'.bin2hex(random_bytes(3)), 'tang' => '1']);
        $snapshot = (array) DB::table('phong')->where('id', $room)->first();
        DB::table('nhat_ky_thao_tac')->insert(['nguoi_thuc_hien_id' => $f['admin']->id,
            'hanh_dong' => 'tao_phong', 'loai_doi_tuong' => 'phong', 'doi_tuong_id' => $room,
            'noi_dung_thay_doi' => json_encode(['truoc' => [], 'sau' => $snapshot]),
            'thoi_diem_tao' => '2026-12-07 17:30:00']);
        $this->actingAs($f['admin'])->get('/quan-tri/bao-cao/cong-suat?tu_ngay=2026-12-07&den_ngay=2026-12-08')
            ->assertInertia(fn ($page) => $page->where('congSuat.phong_dem_mo_ban', 1)
                ->where('congSuat.theo_ngay.0.phong_dem_mo_ban', 0)
                ->where('congSuat.theo_ngay.1.phong_dem_mo_ban', 1));
    }
}
