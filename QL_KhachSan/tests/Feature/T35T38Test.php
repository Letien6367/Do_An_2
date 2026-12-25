<?php

namespace Tests\Feature;

use App\Mail\ThongBaoDatPhong;
use App\Mail\ThongBaoLenHang;
use App\Models\User;
use App\Services\EmailDatPhong;
use App\Services\NhatKyThaoTac;
use App\Services\TichLuyThanhVien;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class T35T38Test extends TestCase
{
    use DatabaseTransactions;

    public function test_booking_email_displays_action_and_correct_status(): void
    {
        $data = ['ten' => 'Khách thử', 'loai' => 'xac_nhan', 'ma' => 'DP123',
            'ngay_nhan' => '2026-12-14', 'ngay_tra' => '2026-12-15',
            'tong_tien_phong' => 900000, 'lien_ket' => 'https://hotel.example/don/DP123'];
        $html = (new ThongBaoDatPhong($data))->render();
        $this->assertStringContainsString('href="https://hotel.example/don/DP123"', $html);
        $this->assertStringContainsString('Xem đơn đặt phòng', $html);
        $this->assertStringContainsString('900.000', $html);
        $data['loai'] = 'huy';
        $data['lien_ket'] = 'https://hotel.example/ho-so/nhan-phieu-tai-quay';
        $html = (new ThongBaoDatPhong($data))->render();
        $this->assertStringContainsString('Đơn đặt phòng đã được hủy', $html);
        $this->assertStringContainsString('Nhận phiếu đặt tại quầy', $html);
    }

    public function test_vip_upgrade_sends_once_to_account_email_after_threshold(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'vip-account@example.test']);
        $f = $this->booking(owner: $owner);
        DB::table('khach_hang')->where('id', $f['customer'])->update(['email' => 'profile@example.test']);
        DB::table('hang_thanh_vien')->where('ma', 'VIP')->update(['so_dem_toi_thieu' => 10, 'phan_tram_giam' => 7]);
        foreach (range(1, 9) as $day) {
            $this->night($f, sprintf('2026-11-%02d', $day));
        }
        $service = app(TichLuyThanhVien::class);
        $service->capNhat($f['customer']);
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_cho_gui')->where('loai_doi_tuong', 'khach_hang')->where('doi_tuong_id', $f['customer'])->count());
        $this->night($f, '2026-11-10');
        $service->capNhat($f['customer']);
        $this->night($f, '2026-11-11');
        $service->capNhat($f['customer']);
        $this->assertDatabaseMissing('nhat_ky_thao_tac', ['hanh_dong' => 'email_cho_gui', 'loai_doi_tuong' => 'khach_hang', 'doi_tuong_id' => $f['customer']]);
        Mail::assertSent(ThongBaoLenHang::class, 1);
        app(EmailDatPhong::class)->guiDangCho();
        Mail::assertSent(ThongBaoLenHang::class, 1);
        Mail::assertSent(ThongBaoLenHang::class, function ($mail) {
            $this->assertStringContainsString('7%', $mail->render());

            return $mail->hasTo('vip-account@example.test') && $mail->thongTin['so_dem'] === 10;
        });
    }

    public function test_guest_upgrade_uses_profile_email_and_failed_mail_can_retry(): void
    {
        Mail::shouldReceive('to')->once()->with('guest@example.test')->andThrow(new \RuntimeException('Test transport failure'));
        Mail::shouldReceive('getDefaultDriver')->andReturn('array');
        $f = $this->booking();
        DB::table('khach_hang')->where('id', $f['customer'])->update(['email' => 'guest@example.test']);
        DB::table('hang_thanh_vien')->where('ma', 'VIP')->update(['so_dem_toi_thieu' => 1]);
        $this->night($f, '2026-11-01');
        app(TichLuyThanhVien::class)->capNhat($f['customer']);
        $event = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_cho_gui')->where('loai_doi_tuong', 'khach_hang')->where('doi_tuong_id', $f['customer'])->sole();
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_gui_loi')->where('doi_tuong_id', $event->id)->count());
        Mail::fake();
        $this->assertSame(['da_gui' => 1, 'loi' => 0], app(EmailDatPhong::class)->guiDangCho($event->id));
        Mail::assertSent(ThongBaoLenHang::class, fn ($mail) => $mail->hasTo('guest@example.test'));
    }

    public function test_upgrade_without_email_is_not_queued_and_rollback_removes_pending_mail(): void
    {
        Mail::fake();
        $f = $this->booking();
        DB::table('hang_thanh_vien')->where('ma', 'VIP')->update(['so_dem_toi_thieu' => 1]);
        $this->night($f, '2026-11-01');
        DB::table('khach_hang')->where('id', $f['customer'])->update(['email' => 'rollback@example.test']);
        DB::beginTransaction();
        app(TichLuyThanhVien::class)->capNhat($f['customer']);
        DB::rollBack();
        $this->assertSame('THUONG', DB::table('hang_thanh_vien')->where('id', DB::table('khach_hang')->find($f['customer'])->hang_thanh_vien_id)->value('ma'));
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'khach_hang')->where('doi_tuong_id', $f['customer'])->count());
        Mail::assertNothingSent();
        DB::table('khach_hang')->where('id', $f['customer'])->update(['email' => null]);
        app(TichLuyThanhVien::class)->capNhat($f['customer']);
        $this->assertDatabaseMissing('nhat_ky_thao_tac', ['hanh_dong' => 'email_bo_qua', 'loai_doi_tuong' => 'khach_hang', 'doi_tuong_id' => $f['customer']]);
        Mail::assertNothingSent();
    }

    private function booking(string $status = 'da_hoan_tat', ?User $owner = null): array
    {
        $tier = DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id');
        $customer = DB::table('khach_hang')->insertGetId(['nguoi_dung_id' => $owner?->id,
            'ten' => 'Khách thử', 'hang_thanh_vien_id' => $tier]);
        $policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Test', 'dieu_khoan' => 'Test',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $type = DB::table('loai_phong')->insertGetId(['ma' => 'T35-'.bin2hex(random_bytes(4)), 'ten' => 'Standard test',
            'danh_sach_anh' => '[]', 'tien_nghi' => '[]', 'so_khach_toi_da' => 2, 'gia_co_ban' => 900000]);
        $code = 'DP'.strtoupper(bin2hex(random_bytes(15)));
        $booking = DB::table('phieu_dat_phong')->insertGetId(['ma' => $code, 'khach_hang_id' => $customer,
            'kenh_dat' => 'truc_tuyen', 'trang_thai' => $status, 'ten_lien_he' => 'Khách thử',
            'email_lien_he' => 'booking@example.test', 'so_dien_thoai_lien_he' => '0901234567',
            'chinh_sach_id' => $policy, 'ma_hang_khi_dat' => 'THUONG', 'phan_tram_giam_theo_hang_khi_dat' => 0]);
        $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $booking,
            'loai_phong_id' => $type, 'ngay_nhan_phong' => '2026-12-07', 'ngay_tra_phong' => '2026-12-09',
            'so_khach' => 1]);

        return compact('customer', 'type', 'code', 'booking', 'detail');
    }

    private function night(array $fixture, string $date, string $status = 'da_o', int $discount = 0, ?int $detail = null): void
    {
        $detailId = $detail ?? $fixture['detail'];
        $roomId = null;
        if ($status === 'da_o') {
            $number = 'TEST-'.$detailId;
            $roomId = DB::table('phong')->where('so_phong', $number)->value('id')
                ?? DB::table('phong')->insertGetId(['loai_phong_id' => $fixture['type'],
                    'so_phong' => $number, 'tang' => '1']);
        }
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail ?? $fixture['detail'],
            'loai_phong_id' => $fixture['type'], 'ngay_luu_tru' => $date, 'gia_goc' => 900000,
            'tien_giam_theo_hang' => $discount, 'trang_thai' => $status, 'phong_duoc_xep_id' => $roomId]);
    }

    public function test_served_services_are_visible_in_booking_and_ledger_before_invoice(): void
    {
        $this->withoutVite();
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $f = $this->booking('da_xac_nhan');
        $this->night($f, '2026-12-07', 'da_giu_cho');
        $service = DB::table('dich_vu')->insertGetId(['ten' => 'Ăn sáng thử', 'don_vi_tinh' => 'suất', 'don_gia' => 80000]);
        foreach ([['da_phuc_vu', 2, 80000], ['da_phuc_vu', 1, 40000], ['da_yeu_cau', 1, 50000]] as [$state, $quantity, $price]) {
            DB::table('phieu_dich_vu')->insert(['chi_tiet_dat_phong_id' => $f['detail'],
                'dich_vu_id' => $service, 'ten_dich_vu' => 'Dịch vụ thử', 'so_luong' => $quantity,
                'don_gia' => $price, 'trang_thai' => $state,
                'thoi_diem_phuc_vu' => $state === 'da_phuc_vu' ? now() : null]);
        }
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $f['booking'],
            'ma_yeu_cau_giao_dich' => 'PAY-'.bin2hex(random_bytes(6)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 900000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now()]);

        $this->actingAs($staff)->get('/le-tan/don-dat-phong/'.$f['booking'])
            ->assertInertia(fn ($page) => $page->where('phieu.tien_dich_vu_da_phuc_vu', 200000)
                ->where('phieu.tien_da_thu', 900000));
        $this->get('/le-tan/so-thu/'.$f['booking'])
            ->assertInertia(fn ($page) => $page->where('tienPhongConHieuLuc', 900000)
                ->where('tienDichVuDaPhucVu', 200000)->where('phiDaChot', 0)
                ->where('tongTamTinh', 1100000)
                ->where('tongHop.thu_rong', 900000)->where('coHoaDon', false));

        $url = "/le-tan/so-thu/{$f['booking']}/thu";
        $payment = ['ma_yeu_cau_giao_dich' => 'THU-'.$f['booking'], 'loai' => 'thanh_toan',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 200000, 'da_doi_chieu' => true];
        $this->post($url, [...$payment, 'so_tien' => 200001])->assertSessionHasErrors('giao_dich');
        $this->post($url, [...$payment, 'so_tien' => 200001, 'phuong_thuc' => 'chuyen_khoan',
            'ma_tham_chieu' => 'BANK-'.$f['booking']])->assertSessionHasErrors('giao_dich');
        $this->post($url, $payment)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['ma_yeu_cau_giao_dich' => $payment['ma_yeu_cau_giao_dich'],
            'so_tien' => 200000]);
    }

    public function test_invoice_snapshots_nights_services_and_paid_amount_once(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create(['vai_tro' => 'khach_hang']);
        $other = User::factory()->create(['vai_tro' => 'khach_hang']);
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $f = $this->booking(owner: $owner);
        $this->night($f, '2026-12-07', discount: 45000);
        $this->night($f, '2026-12-08', discount: 45000);
        $service = DB::table('dich_vu')->insertGetId(['ten' => 'Ăn sáng', 'don_vi_tinh' => 'suất', 'don_gia' => 100000]);
        DB::table('phieu_dich_vu')->insert(['chi_tiet_dat_phong_id' => $f['detail'], 'dich_vu_id' => $service,
            'ten_dich_vu' => 'Ăn sáng', 'so_luong' => 1, 'don_gia' => 100000,
            'trang_thai' => 'da_phuc_vu', 'thoi_diem_phuc_vu' => now()]);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $f['booking'],
            'ma_yeu_cau_giao_dich' => 'PAY-'.bin2hex(random_bytes(6)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 300000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now()]);

        $this->actingAs($staff)->post('/le-tan/don-dat-phong/'.$f['booking'].'/hoa-don')->assertRedirect('/hoa-don/'.$f['booking']);
        $this->post('/le-tan/don-dat-phong/'.$f['booking'].'/hoa-don')->assertRedirect('/hoa-don/'.$f['booking']);
        $this->assertSame(1, DB::table('hoa_don')->where('phieu_dat_phong_id', $f['booking'])->count());
        $this->get('/hoa-don/'.$f['booking'])->assertInertia(fn ($page) => $page
            ->where('tong', 1810000)->where('conLucLap', 1510000)->has('dong', 3));
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $f['detail'])->update(['gia_goc' => 1000000]);
        DB::table('dich_vu')->where('id', $service)->update(['don_gia' => 200000]);
        $this->get('/hoa-don/'.$f['booking'])->assertInertia(fn ($page) => $page
            ->where('tong', 1810000)->where('conLucLap', 1510000));
        $this->actingAs($other)->get('/hoa-don/'.$f['booking'])->assertForbidden();
        $this->actingAs($owner)->get('/hoa-don/'.$f['booking'])->assertOk();
    }

    public function test_today_lists_all_checked_in_rooms_by_due_date_and_future_days_only_show_scheduled_departures(): void
    {
        $this->withoutVite();
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 8)->setTime(16, 45));
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $rooms = [];
        foreach (['2026-12-09', '2026-12-08', '2026-12-07'] as $due) {
            $room = $this->booking('dang_luu_tru');
            $rooms[$due] = $room;
            DB::table('chi_tiet_dat_phong')->where('id', $room['detail'])->update([
                'ngay_nhan_phong' => '2026-12-06', 'ngay_tra_phong' => $due,
                'thoi_diem_nhan_phong' => '2026-12-06 07:00:00',
            ]);
            $this->night($room, '2026-12-06', 'da_giu_cho');
        }
        $waiting = $this->booking('da_xac_nhan');
        $this->night($waiting, '2026-12-07', 'da_giu_cho');
        $url = '/le-tan/bang-phong';
        $this->actingAs($staff)->get($url)->assertInertia(fn ($page) => $page
            ->where('khachDi.total', 3)
            ->where('khachDi.data.0.id', $rooms['2026-12-07']['detail'])
            ->where('khachDi.data.1.id', $rooms['2026-12-08']['detail'])
            ->where('khachDi.data.2.id', $rooms['2026-12-09']['detail']));
        $this->get($url.'?tim='.$rooms['2026-12-09']['code'])->assertInertia(fn ($page) => $page
            ->where('khachDi.total', 1)->where('khachDi.data.0.ngay_tra_phong', '2026-12-09'));
        $this->get($url.'?ngay=2026-12-09')->assertInertia(fn ($page) => $page->where('khachDi.total', 2));
        $this->get($url.'?ngay=2026-12-10')->assertInertia(fn ($page) => $page->where('khachDi.total', 0));
    }

    public function test_departure_board_keeps_completed_early_checkout_and_clears_occupied_label(): void
    {
        $this->withoutVite();
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $f = $this->booking();
        $this->night($f, '2026-12-07');
        DB::table('chi_tiet_dat_phong')->where('id', $f['detail'])->update([
            'thoi_diem_nhan_phong' => '2026-12-07 07:00:00',
            'thoi_diem_tra_phong' => '2026-12-07 17:30:00',
        ]);
        $this->actingAs($staff)->get('/le-tan/bang-phong?ngay=2026-12-07')
            ->assertInertia(fn ($page) => $page->where('khachDen.total', 0)->where('lichSu.total', 1)
                ->where('lichSu.data.0.gio_nhan', '14:00:00')->where('lichSu.data.0.gio_tra', null));
        $this->get('/le-tan/bang-phong?ngay=2026-12-08')
            ->assertInertia(fn ($page) => $page->where('khachDi.total', 0)->where('lichSu.total', 1)
                ->where('lichSu.data.0.id', $f['detail'])->where('lichSu.data.0.gio_nhan', null)
                ->where('lichSu.data.0.gio_tra', '00:30:00'));
        $this->get('/le-tan/bang-phong?ngay=2026-12-09')
            ->assertInertia(fn ($page) => $page->where('khachDi.total', 0)->where('lichSu.total', 0));
        DB::table('chi_tiet_dat_phong')->where('id', $f['detail'])->update([
            'thoi_diem_tra_phong' => '2026-12-07 10:00:00',
        ]);
        $roomId = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $f['detail'])->value('phong_duoc_xep_id');
        $this->get('/le-tan/bang-phong?ngay=2026-12-07')
            ->assertInertia(fn ($page) => $page->where('khachDen.total', 0)->where('khachDi.total', 0)
                ->where('lichSu.total', 1)->where('lichSu.data.0.gio_nhan', '14:00:00')
                ->where('lichSu.data.0.gio_tra', '17:00:00')->where('lichSu.data.0.ngay_tra_phong', '2026-12-09')
                ->where('phong', fn ($rooms) => collect($rooms)->firstWhere('id', $roomId)['tinh_trang_luu_tru'] === 'trong'));
    }

    public function test_vip_counts_distinct_occupied_dates_and_ignores_cancelled_nights(): void
    {
        $owner = User::factory()->create(['vai_tro' => 'khach_hang']);
        $f = $this->booking(owner: $owner);
        foreach (range(1, 8) as $day) {
            $this->night($f, sprintf('2026-11-%02d', $day));
        }
        $second = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $f['booking'],
            'loai_phong_id' => $f['type'], 'ngay_nhan_phong' => '2026-11-09', 'ngay_tra_phong' => '2026-11-11', 'so_khach' => 1]);
        $this->night($f, '2026-11-09', detail: $second);
        $this->night($f, '2026-11-10', detail: $second);
        $this->night($f, '2026-11-09');
        $this->night($f, '2026-11-10');
        $this->night($f, '2026-11-11', 'da_tra_cho');
        $result = DB::transaction(fn () => app(TichLuyThanhVien::class)->capNhat($f['customer'], $owner->id));
        $this->assertSame(10, $result['so_dem']);
        $this->assertSame('VIP', DB::table('hang_thanh_vien')->where('id', DB::table('khach_hang')->find($f['customer'])->hang_thanh_vien_id)->value('ma'));
        DB::transaction(fn () => app(TichLuyThanhVien::class)->capNhat($f['customer'], $owner->id));
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'cap_nhat_hang_khach')->where('doi_tuong_id', $f['customer'])->count());
    }

    public function test_settled_invoice_only_accepts_the_outstanding_balance(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $fixture = $this->booking();
        $id = $fixture['booking'];
        $this->night($fixture, '2026-12-05');
        $this->actingAs($staff)->post("/le-tan/don-dat-phong/$id/hoa-don")->assertSessionHasNoErrors();
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $id)->value('id');
        $total = (int) DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice)->selectRaw('SUM(so_luong * don_gia - tien_giam) AS total')->value('total');
        $data = ['ma_yeu_cau_giao_dich' => 'QA-BALANCE', 'phuong_thuc' => 'tien_mat', 'ma_tham_chieu' => 'QA-PAY',
            'so_tien' => $total, 'loai' => 'dat_coc', 'da_doi_chieu' => true];
        $url = "/le-tan/so-thu/$id/thu";
        $this->post($url, $data)->assertSessionHasErrors('giao_dich');
        $data['loai'] = 'thanh_toan';
        $this->post($url, [...$data, 'so_tien' => $total + 1])->assertSessionHasErrors('giao_dich');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, [...$data, 'ma_yeu_cau_giao_dich' => 'QA-EXTRA', 'ma_tham_chieu' => 'QA-EXTRA', 'so_tien' => 1])
            ->assertSessionHasErrors('giao_dich');
    }

    public function test_housekeeping_assignment_permissions_and_clean_completion(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $other = User::factory()->create(['vai_tro' => 'le_tan']);
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $f = $this->booking();
        $room = DB::table('phong')->insertGetId(['loai_phong_id' => $f['type'], 'so_phong' => 'T35-'.bin2hex(random_bytes(3)),
            'tang' => '1', 'trang_thai_ve_sinh' => 'can_don']);
        $job = DB::table('cong_viec_phong')->insertGetId(['phong_id' => $room, 'loai' => 'don_phong', 'trang_thai' => 'cho_thuc_hien']);
        $this->actingAs($guest)->get('/le-tan/don-phong')->assertForbidden();
        $this->actingAs($admin)->post("/le-tan/don-phong/$job/giao", ['nguoi_duoc_giao_id' => $admin->id])->assertSessionHasErrors('nguoi_duoc_giao_id');
        $this->post("/le-tan/don-phong/$job/giao", ['nguoi_duoc_giao_id' => $staff->id])->assertSessionHasNoErrors();
        $this->actingAs($other)->post("/le-tan/don-phong/$job/trang-thai", ['trang_thai' => 'da_hoan_tat'])->assertForbidden();
        $this->actingAs($staff)->post("/le-tan/don-phong/$job/trang-thai", ['trang_thai' => 'dang_thuc_hien'])->assertSessionHasNoErrors();
        $this->post("/le-tan/don-phong/$job/trang-thai", ['trang_thai' => 'da_hoan_tat'])->assertRedirect();
        $this->assertDatabaseHas('phong', ['id' => $room, 'trang_thai_ve_sinh' => 'sach']);
        $this->post('/le-tan/don-phong/bao-hong', ['phong_id' => $room, 'noi_dung' => 'Máy lạnh bị hỏng'])->assertRedirect();
        $this->assertDatabaseHas('cong_viec_phong', ['id' => $job, 'trang_thai' => 'da_hoan_tat']);
        $this->get('/le-tan/don-phong')->assertInertia(fn ($p) => $p->where('baoHong.0.phong_id', $room));
        $this->actingAs($other)->get('/le-tan/don-phong')->assertInertia(fn ($p) => $p->has('baoHong', 0));
        $this->assertDatabaseMissing('cong_viec_phong', ['phong_id' => $room, 'loai' => 'bao_tri']);
    }

    public function test_owner_can_rate_without_a_comment_only_after_checkout(): void
    {
        $owner = User::factory()->create(['vai_tro' => 'khach_hang']);
        $f = $this->booking('dang_luu_tru', $owner);
        $url = '/dat-phong/'.$f['code'].'/danh-gia';
        $this->actingAs($owner)->post($url, ['so_sao' => 1])->assertSessionHasErrors('so_sao');
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $f['booking'], 'so_sao' => null]);

        DB::table('phieu_dat_phong')->where('id', $f['booking'])->update(['trang_thai' => 'da_hoan_tat']);
        $this->post($url, ['so_sao' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $f['booking'], 'so_sao' => 1, 'binh_luan' => null]);
    }

    public function test_review_once_admin_reply_and_public_deduplication(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create(['vai_tro' => 'khach_hang', 'ten' => 'Nguyễn Minh Anh']);
        $other = User::factory()->create(['vai_tro' => 'khach_hang']);
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $f = $this->booking(owner: $owner);
        DB::table('chi_tiet_dat_phong')->insert(['phieu_dat_phong_id' => $f['booking'],
            'loai_phong_id' => $f['type'], 'ngay_nhan_phong' => '2026-12-07', 'ngay_tra_phong' => '2026-12-09',
            'so_khach' => 1]);
        $this->get('/phong/'.$f['type'])->assertInertia(fn ($page) => $page->has('danhGia', 0));
        $this->actingAs($other)->post('/dat-phong/'.$f['code'].'/danh-gia', ['so_sao' => 5])->assertForbidden();
        foreach ([0, 6] as $score) {
            $this->actingAs($owner)->post('/dat-phong/'.$f['code'].'/danh-gia', ['so_sao' => $score])->assertSessionHasErrors('so_sao');
        }
        $this->actingAs($owner)->post('/dat-phong/'.$f['code'].'/danh-gia', ['so_sao' => 4, 'binh_luan' => 'Phòng sạch'])->assertRedirect();
        $this->post('/dat-phong/'.$f['code'].'/danh-gia', ['so_sao' => 2])->assertSessionHasErrors('so_sao');
        $this->actingAs($other)->post('/quan-tri/don-dat-phong/'.$f['booking'].'/phan-hoi', ['noi_dung_phan_hoi' => 'Cảm ơn'])->assertForbidden();
        $this->actingAs($staff)->post('/quan-tri/don-dat-phong/'.$f['booking'].'/phan-hoi', ['noi_dung_phan_hoi' => 'Cảm ơn'])->assertForbidden();
        $this->actingAs($admin)->post('/quan-tri/don-dat-phong/'.$f['booking'].'/phan-hoi', ['noi_dung_phan_hoi' => 'Cảm ơn'])->assertRedirect();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $f['booking'], 'nguoi_phan_hoi_id' => $admin->id]);
        $this->get('/phong/'.$f['type'])->assertInertia(fn ($page) => $page
            ->has('danhGia', 1)
            ->has('danhGia.0', fn ($review) => $review
                ->where('ten_nguoi_danh_gia', $owner->ten)
                ->where('so_sao', 4)
                ->where('binh_luan', 'Phòng sạch')
                ->where('noi_dung_phan_hoi', 'Cảm ơn')
                ->has('thoi_diem_danh_gia')));
    }

    public function test_cancelled_booking_invoice_contains_each_committed_fee_once(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $f = $this->booking('da_huy');
        DB::transaction(function () use ($f, $staff) {
            app(NhatKyThaoTac::class)->ghi('duyet_huy', 'yeu_cau_doi_huy', 1001, $staff->id,
                [], ['phi_da_chot' => 150000], $f['booking']);
            app(NhatKyThaoTac::class)->ghi('duyet_huy', 'yeu_cau_doi_huy', 1002, $staff->id,
                [], ['phi_da_chot' => 50000], $f['booking']);
        });
        $this->actingAs($staff)->post('/le-tan/don-dat-phong/'.$f['booking'].'/hoa-don')->assertRedirect();
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $f['booking'])->first();
        $this->assertSame(2, DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)->count());
        $this->assertSame(200000, (int) DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)->sum('don_gia'));
        $this->post('/le-tan/don-dat-phong/'.$f['booking'].'/hoa-don')->assertRedirect();
        $this->assertSame(2, DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)->count());
        $payment = ['ma_yeu_cau_giao_dich' => 'FEE-'.bin2hex(random_bytes(6)), 'loai' => 'thanh_toan',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 200000, 'ma_tham_chieu' => 'FEE-'.bin2hex(random_bytes(6)),
            'da_doi_chieu' => true];
        $this->post('/le-tan/so-thu/'.$f['booking'].'/thu', [...$payment, 'so_tien' => 200001])
            ->assertSessionHasErrors('giao_dich');
        $this->post('/le-tan/so-thu/'.$f['booking'].'/thu', $payment)->assertRedirect();
        $this->get('/le-tan/so-thu/'.$f['booking'])->assertInertia(fn ($page) => $page
            ->where('tongHoaDon', 200000)->where('tongHop.thu_rong', 200000));
    }

    public function test_confirmation_email_still_sends_and_old_reminder_is_ignored(): void
    {
        Mail::fake();
        $f = $this->booking('da_xac_nhan');
        DB::transaction(function () use ($f) {
            app(EmailDatPhong::class)->ghiChoGui($f['booking'], 'xac_nhan');
            app(EmailDatPhong::class)->ghiChoGui($f['booking'], 'nhac_nhan:2026-12-07');
        });
        $this->artisan('dat-phong:gui-email')->assertExitCode(0);
        $this->artisan('dat-phong:gui-email')->assertExitCode(0);
        Mail::assertSent(ThongBaoDatPhong::class, 1);
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $f['booking'])->where('hanh_dong', 'email_bo_qua')->count());
    }

    public function test_retry_respects_completion_markers_from_older_versions(): void
    {
        Mail::fake();
        $booking = $this->booking('da_xac_nhan')['booking'];
        $audit = app(NhatKyThaoTac::class);
        foreach (['email_da_gui', 'email_bo_qua'] as $marker) {
            $id = $audit->ghi('email_cho_gui', 'phieu_dat_phong', $booking, null, [],
                ['loai' => 'xac_nhan', 'email' => 'legacy@example.test'], $booking);
            $audit->ghi($marker, 'email_cho_gui', $id, null, [], [], $booking);
            $this->assertSame(['da_gui' => 0, 'loi' => 0], app(EmailDatPhong::class)->guiDangCho($id));
            $this->assertDatabaseHas('nhat_ky_thao_tac', ['id' => $id, 'hanh_dong' => 'email_cho_gui']);
        }
        Mail::assertNothingSent();
    }
}
