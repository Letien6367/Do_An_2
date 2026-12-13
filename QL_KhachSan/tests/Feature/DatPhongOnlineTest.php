<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatPhongOnlineTest extends TestCase
{
    private User $user;

    private User $staff;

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
        $this->staff = User::factory()->create(['vai_tro' => 'le_tan']);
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
            DB::table('yeu_cau_doi_huy')->whereIn('phieu_dat_phong_id', $bookings)->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $bookings)->where('loai', 'hoan_tien')->delete();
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
            $this->staff->delete();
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

    public function test_missing_guest_name_has_readable_validation_message(): void
    {
        $input = $this->input();
        $input['phong'][0]['danh_sach_khach'][0][0] = '';
        $response = $this->actingAs($this->user)->post('/dat-phong/xem-truoc', $input);
        $response->assertSessionHasErrors(['phong.0.danh_sach_khach.0.0' => 'Vui lòng nhập họ tên khách lưu trú.']);
    }

    public function test_customer_request_for_one_room_does_not_change_booking_and_rejects_conflicts(): void
    {
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $this->input())->assertRedirect();
        $this->post('/dat-phong/xac-nhan')->assertRedirect();
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $this->assertSame('cho_xac_nhan', $booking->trang_thai);
        $route = '/le-tan/don-dat-phong/'.$booking->id.'/quyet-dinh';
        $this->post($route, ['hanh_dong' => 'xac_nhan'])->assertForbidden();
        $this->actingAs($this->staff)->post($route, ['hanh_dong' => 'xac_nhan'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking->id, 'trang_thai' => 'da_xac_nhan']);
        $this->actingAs($this->user);
        $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)->orderBy('id')->pluck('id');
        $beforeNights = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->get();
        $payload = ['loai' => 'huy', 'chi_tiet_dat_phong_id' => $details[0], 'ly_do' => 'Khách thay đổi lịch trình cá nhân'];
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', $payload)->assertRedirect();
        $request = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $booking->id)->sole();
        $this->assertSame('cho_xu_ly', $request->trang_thai);
        $this->assertSame((int) $details[0], (int) $request->chi_tiet_dat_phong_id);
        $this->assertSame($beforeNights->map(fn ($row) => (array) $row)->all(),
            DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->get()->map(fn ($row) => (array) $row)->all());
        $this->assertSame(0, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)->count());
        $this->get('/dat-phong/'.$booking->ma)->assertInertia(fn ($page) => $page
            ->where('yeuCauDoiHuy.0.trang_thai', 'cho_xu_ly')->where('yeuCauDoiHuy.0.chi_tiet_dat_phong_id', $details[0]));
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', $payload)->assertSessionHasErrors('yeu_cau');
        DB::table('yeu_cau_doi_huy')->where('id', $request->id)->update(['trang_thai' => 'tu_choi']);
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', ['loai' => 'doi_ngay',
            'chi_tiet_dat_phong_id' => $details[1], 'ngay_nhan_de_nghi' => '2026-12-20',
            'ngay_tra_de_nghi' => '2026-12-19', 'ly_do' => 'Khách cần đổi lịch lưu trú'])->assertSessionHasErrors('ngay_tra_de_nghi');
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', ['loai' => 'doi_ngay',
            'chi_tiet_dat_phong_id' => 999999999, 'ngay_nhan_de_nghi' => '2026-12-20',
            'ngay_tra_de_nghi' => '2026-12-21', 'ly_do' => 'Khách cần đổi lịch lưu trú'])->assertSessionHasErrors('yeu_cau');
        $otherInput = $this->input();
        foreach ($otherInput['phong'] as &$room) {
            $room['ngay_nhan'] = '2026-12-20';
            $room['ngay_tra'] = '2026-12-22';
        }
        unset($room);
        $this->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $otherInput)->assertRedirect();
        $this->post('/dat-phong/xac-nhan')->assertRedirect();
        $otherBooking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)
            ->where('id', '<>', $booking->id)->sole();
        $foreignDetail = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $otherBooking->id)->value('id');
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', ['loai' => 'huy',
            'chi_tiet_dat_phong_id' => $foreignDetail, 'ly_do' => 'Khách yêu cầu hủy sai phòng'])->assertSessionHasErrors('yeu_cau');
        DB::table('phieu_dat_phong')->where('id', $booking->id)->update(['trang_thai' => 'da_hoan_tat']);
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', $payload)->assertSessionHasErrors('yeu_cau');
    }

    public function test_cancellation_fee_is_snapshotted_at_submission_time_in_hotel_timezone(): void
    {
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $this->input())->assertRedirect();
        $this->post('/dat-phong/xac-nhan')->assertRedirect();
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $this->actingAs($this->staff)->post('/le-tan/don-dat-phong/'.$booking->id.'/quyet-dinh', ['hanh_dong' => 'xac_nhan'])->assertSessionHasNoErrors();
        $this->actingAs($this->user);
        $detailId = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)->orderBy('id')->value('id');
        $this->travelTo(CarbonImmutable::parse('2026-12-09 14:01:00', 'Asia/Ho_Chi_Minh'));
        $this->post('/dat-phong/'.$booking->ma.'/yeu-cau', ['loai' => 'huy',
            'chi_tiet_dat_phong_id' => $detailId, 'ly_do' => 'Khách cần hủy vì thay đổi lịch trình'])->assertRedirect();
        $request = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $booking->id)->sole();
        $audit = DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'yeu_cau_doi_huy')
            ->where('doi_tuong_id', $request->id)->first();
        $snapshot = json_decode($audit->noi_dung_thay_doi, true);
        $this->assertSame(600000, $snapshot['sau']['phi_huy_uoc_tinh']);
        $this->get('/dat-phong/'.$booking->ma)->assertInertia(fn ($page) => $page
            ->where('yeuCauDoiHuy.0.phi_huy_uoc_tinh', 600000));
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

    public function test_online_customer_can_choose_pending_deposit_hold(): void
    {
        config()->set('vnpay.tmn_code', 'TESTCODE');
        config()->set('vnpay.hash_secret', 'test-secret-for-vnpay');
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $this->input())->assertRedirect('/dat-phong/xac-nhan');
        $this->get('/dat-phong/xac-nhan')->assertOk()->assertInertia(fn ($page) => $page->where('tienCocDuKien', 720000));
        $response = $this->post('/dat-phong/xac-nhan', ['hinh_thuc' => 'cho_coc']);
        $response->assertRedirect();
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $this->assertSame('cho_xu_ly', $booking->trang_thai);
        $this->assertSame(now('UTC')->addMinutes(15)->toDateTimeString(), $booking->han_giu_cho);
        $this->get($response->headers->get('Location'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('phieu.trang_thai', 'cho_xu_ly')->where('phieu.tien_coc_can_tra', 720000));
        $this->post('/dat-phong/xac-nhan', ['hinh_thuc' => 'cho_coc'])->assertRedirect($response->headers->get('Location'));
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
    }

    private function vnpayPayload(object $payment, string $responseCode = '00', string $reference = '123456789'): array
    {
        $data = ['vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $payment->ma_yeu_cau_giao_dich,
            'vnp_Amount' => (string) ((int) $payment->so_tien * 100), 'vnp_ResponseCode' => $responseCode,
            'vnp_TransactionStatus' => $responseCode, 'vnp_TransactionNo' => $reference];
        ksort($data);
        $data['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($data, '', '&', PHP_QUERY_RFC1738), 'test-secret-for-vnpay');

        return $data;
    }

    public function test_vnpay_ipn_failure_retry_success_and_late_money(): void
    {
        config()->set('vnpay.tmn_code', 'TESTCODE');
        config()->set('vnpay.hash_secret', 'test-secret-for-vnpay');
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $this->input())->assertRedirect();
        $this->post('/dat-phong/xac-nhan', ['hinh_thuc' => 'cho_coc'])->assertRedirect();
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $url = '/dat-phong/'.$booking->ma.'/coc-vnpay';
        $this->post($url, [], ['X-Inertia' => 'true'])->assertStatus(409);
        $first = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)->sole();
        $this->assertSame(720000, (int) $first->so_tien);
        $bad = $this->vnpayPayload($first);
        $bad['vnp_SecureHash'] = str_repeat('0', 128);
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($bad))->assertJsonPath('RspCode', '97');
        $wrong = $this->vnpayPayload($first);
        $wrong['vnp_Amount'] = '1';
        unset($wrong['vnp_SecureHash']);
        ksort($wrong);
        $wrong['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($wrong, '', '&', PHP_QUERY_RFC1738), 'test-secret-for-vnpay');
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($wrong))->assertJsonPath('RspCode', '04');
        $this->get('/thanh-toan/vnpay/quay-ve?vnp_TxnRef='.$first->ma_yeu_cau_giao_dich)->assertRedirect();
        $this->assertSame('cho_xu_ly', DB::table('phieu_dat_phong')->where('id', $booking->id)->value('trang_thai'));
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($this->vnpayPayload($first, '24')))->assertJsonPath('RspCode', '00');
        $this->post($url, [], ['X-Inertia' => 'true'])->assertStatus(409);
        $second = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)->orderByDesc('id')->first();
        $this->assertNotSame($first->id, $second->id);
        $signed = $this->vnpayPayload($second);
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($signed))->assertJsonPath('RspCode', '00');
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($signed))->assertJsonPath('RspCode', '02');
        $this->assertSame('cho_xac_nhan', DB::table('phieu_dat_phong')->where('id', $booking->id)->value('trang_thai'));
        $this->assertSame(1, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)
            ->where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->count());
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($this->vnpayPayload($first, '00', '999999999')))
            ->assertJsonPath('RspCode', '00');
        $this->assertSame(1, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)
            ->where('loai', 'hoan_tien')->where('trang_thai', 'cho_xu_ly')->count());
    }

    public function test_vnpay_payment_after_deadline_releases_room_and_waits_for_refund(): void
    {
        config()->set('vnpay.tmn_code', 'TESTCODE');
        config()->set('vnpay.hash_secret', 'test-secret-for-vnpay');
        $this->actingAs($this->user)->get('/dat-phong')->assertOk();
        $this->post('/dat-phong/xem-truoc', $this->input())->assertRedirect();
        $this->post('/dat-phong/xac-nhan', ['hinh_thuc' => 'cho_coc'])->assertRedirect();
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        $this->post('/dat-phong/'.$booking->ma.'/coc-vnpay', [], ['X-Inertia' => 'true'])->assertStatus(409);
        $payment = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)->sole();
        $this->travel(16)->minutes();
        $this->getJson('/thanh-toan/vnpay/ipn?'.http_build_query($this->vnpayPayload($payment, '00', 'LATE123')))
            ->assertJsonPath('RspCode', '00');
        $this->assertSame('het_han', DB::table('phieu_dat_phong')->where('id', $booking->id)->value('trang_thai'));
        $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)->pluck('id');
        $this->assertSame(0, DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)
            ->where('trang_thai', 'da_giu_cho')->count());
        $this->assertSame(1, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)
            ->where('loai', 'hoan_tien')->where('trang_thai', 'cho_xu_ly')->count());
    }

    public function test_staff_cancels_confirmed_booking_with_fee_based_on_initiator(): void
    {
        foreach (['huy_theo_khach' => 1200000, 'huy_tu_khach_san' => 0] as $action => $fee) {
            $this->travelTo(CarbonImmutable::parse('2026-12-09 16:00', 'Asia/Ho_Chi_Minh'));
            $this->actingAs($this->user)->get('/dat-phong');
            $this->post('/dat-phong/xem-truoc', $this->input());
            $this->post('/dat-phong/xac-nhan');
            $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->orderByDesc('id')->first();
            $route = '/le-tan/don-dat-phong/'.$booking->id.'/quyet-dinh';
            $this->actingAs($this->staff)->post($route, ['hanh_dong' => 'xac_nhan'])->assertSessionHasNoErrors();
            $this->post($route, ['hanh_dong' => $action, 'ly_do' => 'Thử chính sách hủy'])->assertSessionHasNoErrors();
            $event = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking->id)->where('hanh_dong', 'duyet_huy')->sole();
            $this->assertSame($fee, json_decode($event->noi_dung_thay_doi, true)['sau']['phi_da_chot']);
            $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking->id, 'trang_thai' => 'da_huy']);
        }
    }

    public function test_staff_refuses_paid_booking_once_and_releases_rooms(): void
    {
        $this->actingAs($this->user)->get('/dat-phong');
        $this->post('/dat-phong/xem-truoc', $this->input());
        $this->post('/dat-phong/xac-nhan');
        $booking = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->sole();
        DB::table('giao_dich_thanh_toan')->insert([
            'phieu_dat_phong_id' => $booking->id, 'ma_yeu_cau_giao_dich' => uniqid('RTEST'),
            'loai' => 'dat_coc', 'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => 'VNPAY',
            'trang_thai' => 'thanh_cong', 'so_tien' => 450000, 'thoi_diem_thanh_toan' => now(),
        ]);
        $route = '/le-tan/don-dat-phong/'.$booking->id.'/quyet-dinh';
        $this->actingAs($this->staff)->post($route, ['hanh_dong' => 'tu_choi'])->assertSessionHasErrors('ly_do');
        $payload = ['hanh_dong' => 'tu_choi', 'ly_do' => 'Phòng cần sửa chữa'];
        $this->post($route, $payload)->assertSessionHasNoErrors();
        $this->post($route, $payload)->assertSessionHasErrors('yeu_cau');
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking->id, 'trang_thai' => 'da_huy']);
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['phieu_dat_phong_id' => $booking->id,
            'loai' => 'hoan_tien', 'so_tien' => 450000, 'trang_thai' => 'cho_xu_ly']);
        $this->assertSame(1, DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $booking->id)->count());
        $this->assertFalse(DB::table('dem_luu_tru as n')->join('chi_tiet_dat_phong as d', 'd.id', '=', 'n.chi_tiet_dat_phong_id')
            ->where('d.phieu_dat_phong_id', $booking->id)->where('n.trang_thai', 'da_giu_cho')->exists());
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
