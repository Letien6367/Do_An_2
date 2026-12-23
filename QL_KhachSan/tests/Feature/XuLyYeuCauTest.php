<?php

namespace Tests\Feature;

use App\Mail\ThongBaoDatPhong;
use App\Models\User;
use App\Services\EmailDatPhong;
use App\Services\GiaHanLuuTru;
use App\Services\GuiYeuCauDoiHuy;
use App\Services\NhanPhongTaiQuay;
use App\Services\PhieuDatHieuLuc;
use App\Services\XuLyDoiNgay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class XuLyYeuCauTest extends TestCase
{
    private User $guest;

    private User $staff;

    private int $customer;

    private int $policy;

    private int $type;

    private array $bookings = [];

    private array $requests = [];

    private array $coupons = [];

    private array $extraRooms = [];

    private array $extraTypes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-06 10:00:00', 'Asia/Ho_Chi_Minh'));
        $this->guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->customer = DB::table('khach_hang')->insertGetId(['nguoi_dung_id' => $this->guest->id, 'ten' => 'Khách đổi hủy',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $this->policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Hủy 24 giờ', 'dieu_khoan' => 'Phí 50%',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $this->type = DB::table('loai_phong')->insertGetId(['ma' => 'DOI-HUY-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng đổi hủy',
            'danh_sach_anh' => '[]', 'tien_nghi' => '[]', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000]);
        foreach (range(1, 2) as $index) {
            DB::table('phong')->insert(['loai_phong_id' => $this->type, 'so_phong' => 'DH-'.$index.'-'.bin2hex(random_bytes(3)), 'tang' => '2']);
        }
    }

    protected function tearDown(): void
    {
        try {
            DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            $invoiceIds = DB::table('hoa_don')->whereIn('phieu_dat_phong_id', $this->bookings)->pluck('id');
            DB::table('chi_tiet_hoa_don')->whereIn('hoa_don_id', $invoiceIds)->delete();
            DB::table('hoa_don')->whereIn('id', $invoiceIds)->delete();
            DB::table('yeu_cau_doi_huy')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $this->bookings)->where('loai', 'hoan_tien')->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            $details = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $this->bookings)->pluck('id');
            DB::table('phieu_dich_vu')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
            DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
            DB::table('chi_tiet_dat_phong')->whereIn('id', $details)->delete();
            DB::table('phieu_dat_phong')->whereIn('id', $this->bookings)->delete();
            DB::table('khuyen_mai')->whereIn('id', $this->coupons)->delete();
            DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $this->type)->delete();
            DB::table('cong_viec_phong')->whereIn('phong_id', DB::table('phong')->where('loai_phong_id', $this->type)->pluck('id'))->delete();
            DB::table('phong')->whereIn('id', $this->extraRooms)->delete();
            DB::table('loai_phong')->whereIn('id', $this->extraTypes)->delete();
            DB::table('phong')->where('loai_phong_id', $this->type)->delete();
            DB::table('loai_phong')->where('id', $this->type)->delete();
            DB::table('chinh_sach_dat_phong')->where('id', $this->policy)->delete();
            DB::table('khach_hang')->where('id', $this->customer)->delete();
            $this->guest->delete();
            $this->staff->delete();
        } finally {
            parent::tearDown();
        }
    }

    private function booking(int $count = 1, string $start = '2026-12-10'): array
    {
        $end = CarbonImmutable::parse($start)->addDay()->toDateString();
        $id = DB::table('phieu_dat_phong')->insertGetId(['ma' => 'DP'.strtoupper(bin2hex(random_bytes(15))),
            'khach_hang_id' => $this->customer, 'kenh_dat' => 'truc_tuyen', 'trang_thai' => 'da_xac_nhan',
            'ten_lien_he' => 'Khách đổi hủy', 'so_dien_thoai_lien_he' => '0900888666',
            'chinh_sach_id' => $this->policy, 'ma_hang_khi_dat' => 'THUONG',
            'phan_tram_giam_theo_hang_khi_dat' => 0]);
        $this->bookings[] = $id;
        $details = [];
        foreach (range(1, $count) as $index) {
            $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $id,
                'loai_phong_id' => $this->type, 'ngay_nhan_phong' => $start, 'ngay_tra_phong' => $end,
                'so_khach' => 1, 'danh_sach_khach' => '["Khách thử"]']);
            DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $this->type,
                'ngay_luu_tru' => $start, 'gia_goc' => 600000, 'tien_giam_theo_hang' => 0, 'tien_giam_khuyen_mai' => 0]);
            $details[] = $detail;
        }

        return [$id, $details];
    }

    private function requestChange(int $booking, ?int $detail = null, string $type = 'doi_ngay'): int
    {
        $id = DB::table('yeu_cau_doi_huy')->insertGetId(['phieu_dat_phong_id' => $booking,
            'chi_tiet_dat_phong_id' => $detail, 'loai' => $type, 'trang_thai' => 'cho_xu_ly', 'thoi_diem_tao' => now('UTC'),
            'ngay_nhan_de_nghi' => $type === 'doi_ngay' ? '2026-12-12' : null,
            'ngay_tra_de_nghi' => $type === 'doi_ngay' ? '2026-12-13' : null, 'ly_do' => 'Xin đổi lịch']);
        $this->requests[] = $id;

        return $id;
    }

    public function test_change_requires_customer_consent_and_keeps_original_if_stock_disappears(): void
    {
        [$booking, $details] = $this->booking(1);
        $request = $this->requestChange($booking);
        DB::table('gia_phong_theo_ngay')->insert(['loai_phong_id' => $this->type, 'ngay_luu_tru' => '2026-12-12', 'don_gia' => 900000]);
        $service = app(XuLyDoiNgay::class);
        $quote = $service->baoGia($request);
        $this->assertSame(300000, $quote['chenh_lech']);
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])
            ->assertSessionHasErrors('yeu_cau');
        $this->assertSame('2026-12-10', DB::table('chi_tiet_dat_phong')->find($details[0])->ngay_nhan_phong);
        $code = DB::table('phieu_dat_phong')->find($booking)->ma;
        $this->actingAs($this->guest)->get("/dat-phong/$code/yeu-cau/$request/bao-gia")->assertOk();
        $this->post("/dat-phong/$code/yeu-cau/$request/dong-y", ['ma_bao_gia' => $quote['ma_bao_gia']])->assertRedirect();
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $this->assertSame('2026-12-12', DB::table('chi_tiet_dat_phong')->find($details[0])->ngay_nhan_phong);
        $this->assertNull(DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->where('ngay_luu_tru', '2026-12-10')->value('trang_thai'));
        $this->assertSame(900000, (int) DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->where('ngay_luu_tru', '2026-12-12')->value('gia_goc'));
        $this->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'duyet_doi_ngay')->where('doi_tuong_id', $request)->count());
    }

    public function test_cancel_one_room_preserves_other_and_records_fee_without_fake_refund(): void
    {
        [$booking, $details] = $this->booking(2);
        $request = $this->requestChange($booking, $details[0], 'huy');
        DB::table('nhat_ky_thao_tac')->insert(['hanh_dong' => 'gui_yeu_cau_doi_huy', 'loai_doi_tuong' => 'yeu_cau_doi_huy',
            'doi_tuong_id' => $request, 'phieu_dat_phong_id' => $booking,
            'noi_dung_thay_doi' => json_encode(['truoc' => [], 'sau' => ['phi_huy_uoc_tinh' => 300000]])]);
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'THU-'.bin2hex(random_bytes(5)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 500000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now('UTC')]);
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $this->assertSame('da_xac_nhan', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertSame('da_tra_cho', DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->value('trang_thai'));
        $this->assertSame('da_giu_cho', DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[1])->value('trang_thai'));
        $this->assertSame(1, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking)->count());
        $audit = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'duyet_huy')->where('doi_tuong_id', $request)->first();
        $this->assertSame(0, json_decode($audit->noi_dung_thay_doi, true)['sau']['can_hoan']);

        // Phí hủy 300.000 đã dùng một phần của khoản cọc 500.000.
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00', 'Asia/Ho_Chi_Minh'));
        $url = "/le-tan/don-dat-phong/$booking";
        $this->get($url)->assertInertia(fn ($page) => $page->where('phiKhongDenDuKien', 200000));
        $this->post("$url/khong-den")->assertSessionHasNoErrors();
        $this->post("$url/hoa-don")->assertSessionHasNoErrors();
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page
            ->where('tong', 500000)->where('soDuHienTai', 0)->has('dong', 2));
    }

    public function test_email_outbox_is_durable_after_commit_and_replay_does_not_send_twice(): void
    {
        [$booking] = $this->booking();
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['email_lien_he' => 'notice@example.test']);
        $email = app(EmailDatPhong::class);
        Mail::fake();
        DB::beginTransaction();
        $email->ghiChoGui($booking, 'xac_nhan');
        DB::rollBack();
        Mail::assertNothingSent();
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->where('hanh_dong', 'email_cho_gui')->count());
        DB::transaction(fn () => $email->ghiChoGui($booking, 'xac_nhan'));
        Mail::assertSent(ThongBaoDatPhong::class, function ($mail) use ($booking) {
            $code = DB::table('phieu_dat_phong')->find($booking)->ma;

            return $mail->hasTo('notice@example.test') && $mail->thongTin['ma'] === $code
                && $mail->thongTin['tong_tien_phong'] === 600000
                && str_contains($mail->render(), $code);
        });
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->whereIn('hanh_dong', ['email_cho_gui', 'email_da_gui'])->count());
        $email->guiDangCho();
        Mail::assertSentCount(1);
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->whereIn('hanh_dong', ['email_cho_gui', 'email_da_gui'])->count());
    }

    public function test_failed_email_is_logged_and_retry_sends_without_new_booking(): void
    {
        [$booking] = $this->booking();
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['email_lien_he' => 'retry@example.test']);
        $email = app(EmailDatPhong::class);
        Mail::shouldReceive('to')->twice()->andThrow(new \RuntimeException('Transport unavailable'));
        DB::transaction(fn () => $email->ghiChoGui($booking, 'huy'));
        $id = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)->where('hanh_dong', 'email_cho_gui')->sole()->id;
        $this->assertSame(1, $email->guiDangCho($id)['loi']);
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->where('hanh_dong', 'email_gui_loi')->count());
        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');
        Mail::fake();
        $email->guiDangCho();
        Mail::assertSent(ThongBaoDatPhong::class, fn ($mail) => $mail->hasTo('retry@example.test')
            && $mail->thongTin['loai'] === 'huy');
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->whereIn('hanh_dong', ['email_cho_gui', 'email_da_gui'])->count());
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('id', $booking)->count());
    }

    public function test_future_assignment_moves_to_today_on_the_board_and_both_overviews_at_local_midnight(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-22 23:59:00', 'Asia/Ho_Chi_Minh'));
        [$booking, $details] = $this->booking(2, '2026-12-23');
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->get();
        $this->actingAs($this->staff);
        foreach ($details as $index => $detail) {
            $path = "/le-tan/don-dat-phong/$booking/phong/$detail";
            $this->post($path.'/xep', ['phong_id' => $rooms[$index]->id, 'danh_sach_khach' => ['Khách thử']])
                ->assertSessionHasNoErrors();
            $this->get($path.'/nhan')->assertInertia(fn ($page) => $page
                ->where('chiTiet.so_phong', $rooms[$index]->so_phong)->where('coTheNhan', false)->where('coTheNhanSom', false));
        }
        $next = ['ngay' => '2026-12-23', 'so_phong' => 2];
        $today = function ($list) use ($rooms, $details, $booking) {
            $room = collect($list)->firstWhere('id', $rooms[0]->id);

            return $room['trong_sach'] && ! $room['dang_o'] && ! $room['da_xep'] && $room['phieu_id'] === null
                && $room['lich_ke_tiep']['phieu_id'] === $booking && $room['lich_ke_tiep']['id'] === $details[0]
                && $room['lich_ke_tiep']['ngay_tra_phong'] === '2026-12-24';
        };
        $arrival = function ($list) use ($rooms, $booking) {
            $room = collect($list)->firstWhere('id', $rooms[0]->id);

            return $room['tinh_trang_luu_tru'] === 'da_xep' && $room['phieu_id'] === $booking
                && ! $room['trong_sach'] && ! $room['dang_o'] && $room['lich_ke_tiep'] === null;
        };
        $this->get('/le-tan')->assertInertia(fn ($page) => $page
            ->where('choNhan', 0)->where('chuaXep', 0)->where('phong', $today)->where('dotDenKeTiep', $next));
        $this->get('/le-tan/bang-phong')->assertInertia(fn ($page) => $page
            ->where('ngay', '2026-12-22')->where('ngayMai', '2026-12-23')->where('khachDen.total', 0)
            ->has('chuaXep', 0)->where('phong', $today)->where('dotDenKeTiep', $next));
        $this->get('/le-tan/bang-phong?ngay=2026-12-23')->assertInertia(fn ($page) => $page
            ->where('khachDen.total', 2)->where('khachDen.data.0.so_phong', $rooms[0]->so_phong)
            ->has('chuaXep', 0)->where('phong', $arrival)->where('dotDenKeTiep', null));

        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        try {
            $this->actingAs($admin)->get('/quan-tri')->assertInertia(fn ($page) => $page
                ->where('tinhTrang.da_xep', 0)->where('choXuLy.cho_nhan', 0)->where('dotDenKeTiep', $next));
            $this->travelTo(CarbonImmutable::parse('2026-12-23 00:00:00', 'Asia/Ho_Chi_Minh'));
            $this->get('/quan-tri')->assertInertia(fn ($page) => $page
                ->where('tinhTrang.da_xep', 2)->where('choXuLy.cho_nhan', 2)->where('dotDenKeTiep', null));
        } finally {
            $admin->delete();
        }
        $this->actingAs($this->staff)->get('/le-tan')->assertInertia(fn ($page) => $page
            ->where('choNhan', 2)->where('chuaXep', 0)->where('phong', $arrival)->where('dotDenKeTiep', null));
        $this->get('/le-tan/bang-phong')->assertInertia(fn ($page) => $page
            ->where('ngay', '2026-12-23')->where('phong', $arrival)->has('chuaXep', 0));
    }

    public function test_next_room_assignment_skips_cancelled_released_and_continuing_nights(): void
    {
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        foreach (['da_huy', 'khong_den', 'cho_xac_nhan'] as $index => $status) {
            [$id, $items] = $this->booking(1, '2026-12-0'.($index + 7));
            DB::table('phieu_dat_phong')->where('id', $id)->update(['trang_thai' => $status]);
            DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $items[0])->update(['phong_duoc_xep_id' => $room->id]);
        }
        [$booking, $details] = $this->booking(2);
        DB::table('chi_tiet_dat_phong')->where('id', $details[0])->update(['ngay_tra_phong' => '2026-12-12']);
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->update(['phong_duoc_xep_id' => $room->id]);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $details[0], 'loai_phong_id' => $this->type,
            'ngay_luu_tru' => '2026-12-11', 'gia_goc' => 600000, 'phong_duoc_xep_id' => $room->id]);
        [$later, $laterDetails] = $this->booking(1, '2026-12-12');
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $laterDetails[0])->update(['phong_duoc_xep_id' => $room->id]);

        $this->actingAs($this->staff)->get('/le-tan')->assertInertia(fn ($page) => $page
            ->where('dotDenKeTiep.ngay', '2026-12-10')->where('dotDenKeTiep.so_phong', 1));
        $this->get('/le-tan/bang-phong?ngay=2026-12-10')->assertInertia(fn ($page) => $page
            ->where('chuaXep.0.so_phong_chua_xep', 1)->where('dotDenKeTiep.ngay', '2026-12-12')
            ->where('phong', function ($list) use ($room, $booking, $later) {
                $item = collect($list)->firstWhere('id', $room->id);

                return $item['phieu_id'] === $booking && $item['lich_ke_tiep']['phieu_id'] === $later;
            }));
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])
            ->update(['phong_duoc_xep_id' => null, 'trang_thai' => 'da_tra_cho']);
        $this->get('/le-tan')->assertInertia(fn ($page) => $page->where('dotDenKeTiep.ngay', '2026-12-12'));
    }

    public function test_shift_overview_counts_rooms_per_booking_and_keeps_departing_guests_until_checkout(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 00:30:00', 'Asia/Ho_Chi_Minh'));
        [$leaving, $out] = $this->booking(1, '2026-12-09');
        [$arriving, $in] = $this->booking(2);
        [$pending] = $this->booking();
        [$cancelled] = $this->booking();
        $this->requestChange($arriving, $in[0]);
        $this->requestChange($arriving, $in[1], 'huy');
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->get();
        DB::table('phieu_dat_phong')->where('id', $leaving)->update(['trang_thai' => 'dang_luu_tru']);
        DB::table('phieu_dat_phong')->where('id', $pending)->update(['trang_thai' => 'cho_xac_nhan']);
        DB::table('phieu_dat_phong')->where('id', $cancelled)->update(['trang_thai' => 'da_huy']);
        DB::table('chi_tiet_dat_phong')->where('id', $out[0])->update(['thoi_diem_nhan_phong' => '2026-12-09 07:00:00']);
        DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', [$out[0], $in[0]])
            ->update(['phong_duoc_xep_id' => $rooms[0]->id]);
        DB::table('phong')->where('id', $rooms[1]->id)->update(['trang_thai_ve_sinh' => 'can_don']);
        DB::table('cong_viec_phong')->insert(['phong_id' => $rooms[1]->id, 'loai' => 'bao_tri',
            'ngay_bat_dau' => '2026-12-10', 'ngay_ket_thuc' => '2026-12-11',
            'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Bảo trì thử']);

        $this->actingAs($this->staff)->get('/le-tan')->assertInertia(fn ($page) => $page
            ->component('LeTan/TrangChu')->where('ngay', '2026-12-10')->where('choDuyet', 1)
            ->where('choNhan', 2)->where('choTra', 1)->where('daNhan', 0)->where('daTra', 0)
            ->where('chuaXep', 1)->where('donDoiHuy', 1)
            ->has('lichNhan', 2)->where('lichNhan.1.so_phong', null)->missing('lichNhan.0.so_dien_thoai_lien_he')
            ->where('lichTra.0.so_phong', $rooms[0]->so_phong)->has('quaNgayTra', 0)
            ->where('phong', function ($list) use ($rooms, $leaving) {
                $byId = collect($list)->keyBy('id');

                return $byId[$rooms[0]->id]['dang_o'] && $byId[$rooms[0]->id]['da_xep']
                    && $byId[$rooms[0]->id]['phieu_id'] === $leaving && $byId[$rooms[1]->id]['bao_tri']
                    && $byId[$rooms[1]->id]['trang_thai_ve_sinh'] === 'can_don';
            })->missing('hoatDong')->missing('tongQuan.thuc_thu_hom_nay'));

        $this->get('/le-tan/bang-phong')->assertInertia(fn ($page) => $page
            ->where('khachDen.total', 2)->where('khachDi.total', 1)->where('khachDi.data.0.id', $out[0])
            ->where('lichSu.total', 0)
            ->where('phong', function ($list) use ($rooms, $leaving, $arriving) {
                $item = collect($list)->firstWhere('id', $rooms[0]->id);

                return $item['tinh_trang_luu_tru'] === 'dang_o' && $item['da_xep']
                    && $item['phieu_id'] === $leaving && $item['phieu_den_id'] === $arriving;
            }));
        DB::table('chi_tiet_dat_phong')->where('id', $out[0])->update(['thoi_diem_tra_phong' => now('UTC')]);
        $this->get('/le-tan/bang-phong')->assertInertia(fn ($page) => $page
            ->where('khachDen.total', 2)->where('khachDi.total', 0)->where('lichSu.total', 1)
            ->where('lichSu.data.0.id', $out[0])->where('lichSu.data.0.gio_tra', '00:30:00')
            ->where('phong', fn ($list) => collect($list)->firstWhere('id', $rooms[0]->id)['tinh_trang_luu_tru'] === 'da_xep'));
        DB::table('phong')->where('id', $rooms[1]->id)->update(['dang_hoat_dong' => false]);
        $this->get('/le-tan')->assertInertia(fn ($page) => $page
            ->where('choTra', 0)->where('daTra', 1)->has('lichTra', 0)
            ->where('phong', function ($list) use ($rooms, $arriving) {
                $byId = collect($list)->keyBy('id');

                return ! $byId->has($rooms[1]->id) && ! $byId[$rooms[0]->id]['dang_o']
                    && $byId[$rooms[0]->id]['phieu_id'] === $arriving;
            }));
    }

    public function test_board_lists_unassigned_arrival_and_departure_by_detail_and_marks_future_maintenance(): void
    {
        [$booking, $details] = $this->booking(2);
        DB::table('chi_tiet_dat_phong')->where('id', $details[1])->update(['ngay_tra_phong' => '2026-12-12']);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $details[1], 'loai_phong_id' => $this->type,
            'ngay_luu_tru' => '2026-12-11', 'gia_goc' => 600000]);
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        DB::table('cong_viec_phong')->insert(['phong_id' => $room->id, 'loai' => 'bao_tri',
            'ngay_bat_dau' => '2026-12-11', 'ngay_ket_thuc' => '2026-12-13',
            'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Bảo trì thử']);
        $this->actingAs($this->staff)->get('/le-tan/bang-phong?ngay=2026-12-10')->assertInertia(fn ($page) => $page
            ->component('LeTan/BangPhong')->where('khachDen.total', 2)->where('chuaXep.0.so_phong_chua_xep', 2));
        $this->get('/le-tan/bang-phong?ngay=2026-12-11')->assertInertia(fn ($page) => $page
            ->where('khachDi.total', 1)->where('phong', fn ($rooms) => collect($rooms)
            ->contains(fn ($item) => (int) $item['id'] === (int) $room->id && $item['bao_tri'] === true)));
        $this->get('/le-tan/bang-phong?ngay=2026-12-12')->assertInertia(fn ($page) => $page
            ->where('khachDi.total', 1));
    }

    public function test_assign_and_checkin_one_of_two_rooms_without_duplicate_time(): void
    {
        [$booking, $details] = $this->booking(2);
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        $base = "/le-tan/don-dat-phong/$booking/phong/{$details[0]}";
        $this->actingAs($this->staff)->post($base.'/xep', ['phong_id' => $room->id,
            'danh_sach_khach' => ['Khách thử']])->assertRedirect();
        $this->assertSame((int) $room->id, (int) DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->value('phong_duoc_xep_id'));
        $other = "/le-tan/don-dat-phong/$booking/phong/{$details[1]}";
        $this->post($other.'/xep', ['phong_id' => $room->id, 'danh_sach_khach' => ['Khách khác']])
            ->assertSessionHasErrors('phong_id');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 14:00:00', 'Asia/Ho_Chi_Minh'));
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'can_don']);
        $this->post($base.'/nhan')->assertSessionHasErrors('nhan_phong');
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'sach']);
        $this->post($base.'/nhan')->assertRedirect();
        $first = DB::table('chi_tiet_dat_phong')->find($details[0])->thoi_diem_nhan_phong;
        $this->post($base.'/nhan')->assertRedirect();
        $this->assertSame($first, DB::table('chi_tiet_dat_phong')->find($details[0])->thoi_diem_nhan_phong);
        $this->assertNull(DB::table('chi_tiet_dat_phong')->find($details[1])->thoi_diem_nhan_phong);
        $this->assertSame('dang_luu_tru', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'nhan_phong')->where('doi_tuong_id', $details[0])->count());
    }

    public function test_early_checkin_requires_confirmation_records_actor_and_is_free_and_idempotent(): void
    {
        [$booking, $details] = $this->booking(2);
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->pluck('id');
        foreach ($details as $index => $detail) {
            app(NhanPhongTaiQuay::class)->xep($booking, $detail, $rooms[$index], $this->staff->id, ['Khách thử']);
        }
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));
        $base = "/le-tan/don-dat-phong/$booking/phong/{$details[0]}/nhan";
        $this->actingAs($this->guest)->post($base, ['xac_nhan_som' => true])->assertForbidden();
        $this->actingAs($this->staff)->get($base)->assertInertia(fn ($page) => $page
            ->where('coTheNhan', false)->where('coTheNhanSom', true)->where('dieuKienNhan.ly_do', null)
            ->where('dieuKienNhan.gio_chuan', '10/12/2026 14:00'));
        $this->post($base)->assertSessionHasErrors('nhan_phong');
        $this->assertNull(DB::table('chi_tiet_dat_phong')->find($details[0])->thoi_diem_nhan_phong);
        $prices = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->get()->toArray();
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('2026-12-10 03:00:00', DB::table('chi_tiet_dat_phong')->find($details[0])->thoi_diem_nhan_phong);
        $this->assertSame('dang_luu_tru', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->get($base)->assertInertia(fn ($page) => $page->where('chiTiet.thoi_diem_nhan_phong', '10/12/2026 10:00')
            ->where('coTheNhanSom', false));
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:05:00', 'Asia/Ho_Chi_Minh'));
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasNoErrors();
        $logs = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'nhan_phong')->where('doi_tuong_id', $details[0])->get();
        $this->assertCount(1, $logs);
        $this->assertSame($this->staff->id, (int) $logs[0]->nguoi_thuc_hien_id);
        $snapshot = json_decode($logs[0]->noi_dung_thay_doi, true)['sau'];
        $this->assertTrue($snapshot['nhan_som']);
        $this->assertSame(0, $snapshot['phi_nhan_som']);
        $this->assertEquals($prices, DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->get()->toArray());
        $this->assertSame(0, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking)->count());
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        try {
            $this->actingAs($admin)->post("/le-tan/don-dat-phong/$booking/phong/{$details[1]}/nhan", ['xac_nhan_som' => true])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($admin->id, (int) DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'nhan_phong')
                ->where('doi_tuong_id', $details[1])->value('nguoi_thuc_hien_id'));
        } finally {
            DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $admin->id)->delete();
            $admin->delete();
        }
    }

    public function test_early_confirmation_cannot_bypass_date_room_state_or_previous_guest(): void
    {
        [$booking, $details] = $this->booking();
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        app(NhanPhongTaiQuay::class)->xep($booking, $details[0], $room->id, $this->staff->id, ['Khách thử']);
        $base = "/le-tan/don-dat-phong/$booking/phong/{$details[0]}/nhan";
        $this->actingAs($this->staff)->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhanSom', false)
            ->where('dieuKienNhan.ly_do', fn ($reason) => str_contains($reason, 'Chưa đến ngày')));
        [$previous, $previousDetails] = $this->booking(1, '2026-12-09');
        app(NhanPhongTaiQuay::class)->xep($previous, $previousDetails[0], $room->id, $this->staff->id, ['Khách trước']);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 14:00:00', 'Asia/Ho_Chi_Minh'));
        app(NhanPhongTaiQuay::class)->nhan($previous, $previousDetails[0], $this->staff->id);
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Ho_Chi_Minh'));
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhanSom', false)
            ->where('dieuKienNhan.ly_do', fn ($reason) => str_contains($reason, 'Khách trước chưa trả')));
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        // Khách trước đã chuyển sang phòng khác hôm nay: không chặn phòng cũ bằng lịch sử đêm cũ.
        $otherRoom = DB::table('phong')->where('loai_phong_id', $this->type)->where('id', '<>', $room->id)->value('id');
        DB::table('chi_tiet_dat_phong')->where('id', $previousDetails[0])->update(['ngay_tra_phong' => '2026-12-11']);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $previousDetails[0], 'loai_phong_id' => $this->type,
            'ngay_luu_tru' => '2026-12-10', 'gia_goc' => 600000, 'phong_duoc_xep_id' => $otherRoom]);
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhanSom', true));
        DB::table('chi_tiet_dat_phong')->where('id', $previousDetails[0])->update(['thoi_diem_tra_phong' => now('UTC')]);
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'can_don']);
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhanSom', false)
            ->where('dieuKienNhan.ly_do', fn ($reason) => str_contains($reason, 'chưa dọn')));
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'sach']);
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhanSom', true));
        // Điều kiện có thể đổi sau khi mở trang; POST phải kiểm tra lại.
        $maintenance = DB::table('cong_viec_phong')->insertGetId(['phong_id' => $room->id, 'loai' => 'bao_tri',
            'ngay_bat_dau' => '2026-12-10', 'ngay_ket_thuc' => '2026-12-11', 'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Thử nhận sớm']);
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        $this->get($base)->assertInertia(fn ($page) => $page->where('dieuKienNhan.ly_do', fn ($reason) => str_contains($reason, 'bảo trì')));
        DB::table('cong_viec_phong')->where('id', $maintenance)->delete();
        DB::table('phong')->where('id', $room->id)->update(['dang_hoat_dong' => false]);
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        DB::table('phong')->where('id', $room->id)->update(['dang_hoat_dong' => true]);
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['trang_thai' => 'da_huy']);
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['trang_thai' => 'da_xac_nhan']);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post($base, ['xac_nhan_som' => true])->assertSessionHasErrors('nhan_phong');
        $this->assertNull(DB::table('chi_tiet_dat_phong')->find($details[0])->thoi_diem_nhan_phong);
        $this->assertSame(0, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'nhan_phong')->where('doi_tuong_id', $details[0])->count());
        $this->travelTo(CarbonImmutable::parse('2026-12-10 14:00:00', 'Asia/Ho_Chi_Minh'));
        $this->get($base)->assertInertia(fn ($page) => $page->where('coTheNhan', true)->where('coTheNhanSom', false));
        $this->post($base)->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_assignment_rejects_wrong_type_dirty_maintenance_and_inactive_room(): void
    {
        [$booking, $details] = $this->booking();
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        $base = "/le-tan/don-dat-phong/$booking/phong/{$details[0]}/xep";
        $input = ['phong_id' => $room->id, 'danh_sach_khach' => ['Khách thử']];
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'can_don']);
        $this->actingAs($this->staff)->post($base, $input)->assertSessionHasErrors('phong_id');
        DB::table('phong')->where('id', $room->id)->update(['trang_thai_ve_sinh' => 'sach']);
        $maintenance = DB::table('cong_viec_phong')->insertGetId(['phong_id' => $room->id, 'loai' => 'bao_tri',
            'ngay_bat_dau' => '2026-12-10', 'ngay_ket_thuc' => '2026-12-11',
            'trang_thai' => 'cho_thuc_hien', 'ghi_chu' => 'Kiểm tra không xếp']);
        $this->post($base, $input)->assertSessionHasErrors('phong_id');
        DB::table('cong_viec_phong')->where('id', $maintenance)->delete();
        DB::table('phong')->where('id', $room->id)->update(['dang_hoat_dong' => false]);
        $this->post($base, $input)->assertSessionHasErrors('phong_id');
        $otherType = DB::table('loai_phong')->where('id', '<>', $this->type)->value('id');
        if ($otherType === null) {
            $otherType = DB::table('loai_phong')->insertGetId(['ma' => 'KHAC-'.bin2hex(random_bytes(4)),
                'ten' => 'Loại phòng khác', 'danh_sach_anh' => '[]', 'tien_nghi' => '[]',
                'so_khach_toi_da' => 2, 'gia_co_ban' => 600000]);
            $this->extraTypes[] = $otherType;
        }
        $wrongRoom = DB::table('phong')->insertGetId(['loai_phong_id' => $otherType,
            'so_phong' => 'WRONG-'.bin2hex(random_bytes(4)), 'tang' => '2']);
        $this->extraRooms[] = $wrongRoom;
        $this->post($base, ['phong_id' => $wrongRoom, 'danh_sach_khach' => ['Khách thử']])->assertSessionHasErrors('phong_id');
        $this->assertNull(DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->value('phong_duoc_xep_id'));
    }

    public function test_change_rechecks_capacity_and_rejection_reason_is_visible_to_customer(): void
    {
        [$booking, $details] = $this->booking();
        $request = $this->requestChange($booking);
        $this->booking(2, '2026-12-12');
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])
            ->assertSessionHasErrors('yeu_cau');
        $this->assertSame('2026-12-10', DB::table('chi_tiet_dat_phong')->find($details[0])->ngay_nhan_phong);
        $this->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'tu_choi',
            'ly_do' => 'Đã hết phòng vào ngày khách yêu cầu'])->assertRedirect();
        $this->assertSame('tu_choi', DB::table('yeu_cau_doi_huy')->find($request)->trang_thai);
        $code = DB::table('phieu_dat_phong')->find($booking)->ma;
        $this->actingAs($this->guest)->get('/dat-phong/'.$code)->assertInertia(fn ($page) => $page
            ->where('yeuCauDoiHuy.0.ly_do_tu_choi', 'Đã hết phòng vào ngày khách yêu cầu'));
    }

    public function test_no_show_obeys_cutoff_and_never_marks_checked_in_booking(): void
    {
        [$booking] = $this->booking();
        $url = "/le-tan/don-dat-phong/$booking/khong-den";
        $this->actingAs($this->staff)->post($url)->assertSessionHasErrors('yeu_cau');
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertSame('khong_den', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->where('hanh_dong', 'danh_dau_khong_den')->count());
        $this->post("/le-tan/don-dat-phong/$booking/hoa-don")->assertSessionHasNoErrors();
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page
            ->where('tong', 0)->where('soDuHienTai', 0)->has('dong', 0));
        [$other, $details] = $this->booking();
        DB::table('chi_tiet_dat_phong')->where('id', $details[0])->update(['thoi_diem_nhan_phong' => now('UTC')]);
        DB::table('phieu_dat_phong')->where('id', $other)->update(['trang_thai' => 'dang_luu_tru']);
        $this->post("/le-tan/don-dat-phong/$other/khong-den")->assertSessionHasErrors('yeu_cau');
        $this->assertSame('dang_luu_tru', DB::table('phieu_dat_phong')->find($other)->trang_thai);
    }

    private function deposit(int $booking, int $amount): int
    {
        return DB::table('giao_dich_thanh_toan')->insertGetId(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'COC-'.bin2hex(random_bytes(6)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => 'VNPAY', 'so_tien' => $amount,
            'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now('UTC')]);
    }

    public function test_no_show_keeps_only_the_deposit_and_leaves_no_balance(): void
    {
        [$booking, [$room]] = $this->booking();
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $room)->update(['gia_goc' => 850000]);
        $this->deposit($booking, 255000);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00', 'Asia/Ho_Chi_Minh'));
        $url = "/le-tan/don-dat-phong/$booking";
        $this->actingAs($this->staff)->get($url)->assertInertia(fn ($page) => $page
            ->where('phiKhongDenDuKien', 255000)->where('phong.0.phi_khong_den', 255000));
        $this->post("$url/khong-den")->assertSessionHasNoErrors();
        $this->post("$url/khong-den")->assertSessionHasNoErrors();
        $this->get("/le-tan/so-thu/$booking")->assertInertia(fn ($page) => $page
            ->where('phiDaChot', 255000)->where('tongHop.thu_rong', 255000)->has('giaoDich', 1));
        $this->post("$url/hoa-don")->assertRedirect("/hoa-don/$booking");
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page
            ->where('tong', 255000)->where('conLucLap', 0)->where('soDuHienTai', 0)->has('dong', 1));
        $this->post("/le-tan/so-thu/$booking/thu", ['ma_yeu_cau_giao_dich' => 'THU-THEM-'.$booking,
            'loai' => 'thanh_toan', 'so_tien' => 595000, 'phuong_thuc' => 'tien_mat',
            'ma_tham_chieu' => 'THU-'.$booking, 'da_doi_chieu' => true])->assertSessionHasErrors('giao_dich');
        $code = DB::table('phieu_dat_phong')->find($booking)->ma;
        $this->actingAs($this->guest)->get("/dat-phong/$code")->assertInertia(fn ($page) => $page
            ->where('phieu.phi_huy_da_chot', 255000)->where('phieu.tien_co_the_can_hoan', 0));
    }

    public function test_partial_no_shows_share_the_deposit_by_discounted_room_price(): void
    {
        [$booking, [$first, $second]] = $this->booking(2);
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $first)
            ->update(['tien_giam_theo_hang' => 100000, 'tien_giam_khuyen_mai' => 200000]);
        $this->deposit($booking, 270000);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00', 'Asia/Ho_Chi_Minh'));
        $url = "/le-tan/don-dat-phong/$booking";
        $this->actingAs($this->staff)->get($url)->assertInertia(fn ($page) => $page
            ->where('phong.0.phi_khong_den', 90000)->where('phong.1.phi_khong_den', 180000));
        $this->post("$url/khong-den", ['chi_tiet_id' => $first])->assertSessionHasNoErrors();
        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('phieu.phi_huy_da_chot', 90000)->where('phiKhongDenDuKien', 180000));
        $this->post("$url/khong-den", ['chi_tiet_id' => $second])->assertSessionHasNoErrors();
        $this->post("$url/hoa-don")->assertSessionHasNoErrors();
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page
            ->where('tong', 270000)->where('soDuHienTai', 0)->has('dong', 2));
    }

    public function test_no_show_excludes_refunds_and_other_payments_from_the_deposit(): void
    {
        [$booking] = $this->booking();
        $deposit = $this->deposit($booking, 300000);
        foreach (['thanh_cong', 'cho_xu_ly', 'that_bai'] as $status) {
            DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $booking,
                'ma_yeu_cau_giao_dich' => 'HOAN-'.bin2hex(random_bytes(6)), 'loai' => 'hoan_tien',
                'giao_dich_goc_id' => $deposit, 'phuong_thuc' => 'cong_thanh_toan', 'so_tien' => 50000,
                'trang_thai' => $status, 'thoi_diem_thanh_toan' => $status === 'thanh_cong' ? now('UTC') : null]);
        }
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $booking,
            'ma_yeu_cau_giao_dich' => 'THU-'.bin2hex(random_bytes(6)), 'loai' => 'thanh_toan',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 100000, 'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now('UTC')]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00', 'Asia/Ho_Chi_Minh'));
        $url = "/le-tan/don-dat-phong/$booking";
        $this->actingAs($this->staff)->post("$url/khong-den")->assertSessionHasNoErrors();
        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('phieu.phi_huy_da_chot', 200000)->where('phieu.tien_can_hoan', 150000));
    }

    public function test_legacy_unbilled_no_show_is_adjusted_once_when_invoiced(): void
    {
        [$booking, [$room]] = $this->booking();
        $this->deposit($booking, 180000);
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['trang_thai' => 'khong_den']);
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $room)->update(['trang_thai' => 'da_tra_cho']);
        $event = DB::table('nhat_ky_thao_tac')->insertGetId(['phieu_dat_phong_id' => $booking,
            'loai_doi_tuong' => 'phieu_dat_phong', 'doi_tuong_id' => $booking, 'hanh_dong' => 'danh_dau_khong_den',
            'noi_dung_thay_doi' => json_encode(['sau' => ['phi_da_chot' => 600000, 'da_thu_rong' => 180000]])]);
        $url = "/le-tan/don-dat-phong/$booking";
        $this->actingAs($this->staff)->get($url)->assertInertia(fn ($page) => $page->where('phieu.phi_huy_da_chot', 180000));
        $this->post("$url/hoa-don")->assertSessionHasNoErrors();
        $this->post("$url/hoa-don")->assertSessionHasNoErrors();
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page
            ->where('tong', 180000)->where('soDuHienTai', 0));
        $this->get("/le-tan/so-thu/$booking")->assertInertia(fn ($page) => $page
            ->where('phiDaChot', 180000)->where('tongHoaDon', 180000));
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('doi_tuong_id', $event)
            ->where('hanh_dong', 'dieu_chinh_phi_khong_den')->count());
    }

    public function test_no_show_waits_for_pending_cancellation_and_stale_request_can_be_rejected(): void
    {
        [$booking] = $this->booking();
        $request = $this->requestChange($booking, null, 'huy');
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00:00', 'Asia/Ho_Chi_Minh'));

        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/khong-den")
            ->assertSessionHasErrors('yeu_cau');
        $this->assertSame('da_xac_nhan', DB::table('phieu_dat_phong')->find($booking)->trang_thai);

        // A booking marked no-show before this guard existed must not offer an approval that cannot succeed.
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['trang_thai' => 'khong_den']);
        $this->get("/le-tan/don-dat-phong/$booking/yeu-cau/$request")
            ->assertInertia(fn ($page) => $page->where('phieu.trang_thai', 'khong_den'));
        $this->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", [
            'quyet_dinh' => 'tu_choi', 'ly_do' => 'Đơn đã được đánh dấu không đến.',
        ])->assertRedirect();
        $this->assertSame('tu_choi', DB::table('yeu_cau_doi_huy')->find($request)->trang_thai);
    }

    public function test_cancellation_sent_before_checkin_can_be_approved_after_checkin_if_guest_never_checked_in(): void
    {
        [$booking] = $this->booking();
        $request = app(GuiYeuCauDoiHuy::class)->gui($booking, $this->guest->id, [
            'loai' => 'huy', 'ly_do' => 'Không thể đến khách sạn',
        ]);
        $this->requests[] = $request;
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00:00', 'Asia/Ho_Chi_Minh'));

        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/khong-den")
            ->assertSessionHasErrors('yeu_cau');
        $this->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", [
            'quyet_dinh' => 'duyet',
        ])->assertRedirect();
        $this->assertSame('da_huy', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertSame('da_duyet', DB::table('yeu_cau_doi_huy')->find($request)->trang_thai);
    }

    public function test_two_connections_cannot_assign_the_same_room_for_the_same_night(): void
    {
        [$booking, $details] = $this->booking(2);
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->first();
        $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Support\TestDatabase::assertSafe();
        if ($argv[5] === 'hold') {
            $app->instance(App\Services\GiaoDichTonPhong::class, new class extends App\Services\GiaoDichTonPhong {
                public function chay(array $typeIds, Closure $work): mixed {
                    return parent::chay($typeIds, function () use ($work) { echo "locked\n"; flush(); usleep(700000); return $work(); });
                }
            });
        }
        try {
            app(App\Services\NhanPhongTaiQuay::class)->xep((int)$argv[1], (int)$argv[2], (int)$argv[3], (int)$argv[4], ['Khách thử']);
            exit(0);
        } catch (Illuminate\Validation\ValidationException $e) { exit(2); }
        PHP;
        $workers = [];
        try {
            foreach ($details as $index => $detail) {
                $process = new Process([PHP_BINARY, '-r', $script, (string) $booking, (string) $detail,
                    (string) $room->id, (string) $this->staff->id, $index === 0 ? 'hold' : 'run'],
                    base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
                $process->setTimeout(20);
                $process->start();
                $workers[] = $process;
                if ($index === 0) {
                    $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $codes = array_map(fn ($worker) => $worker->wait(), $workers);
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, DB::table('dem_luu_tru')->where('phong_duoc_xep_id', $room->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
    }

    public function test_two_staff_approvals_of_one_change_write_one_result(): void
    {
        [$booking] = $this->booking();
        $request = $this->requestChange($booking);
        $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Support\TestDatabase::assertSafe();
        Carbon\CarbonImmutable::setTestNow('2026-12-06T03:00:00Z');
        Illuminate\Support\Carbon::setTestNow('2026-12-06T03:00:00Z');
        if ($argv[3] === 'hold') {
            $app->instance(App\Services\GiaoDichTonPhong::class, new class extends App\Services\GiaoDichTonPhong {
                public function chay(array $typeIds, Closure $work): mixed {
                    return parent::chay($typeIds, function () use ($work) { echo "locked\n"; flush(); usleep(700000); return $work(); });
                }
            });
        }
        try {
            app(App\Services\XuLyDoiNgay::class)->xuLy((int)$argv[1], (int)$argv[2], 'duyet');
            exit(0);
        } catch (Illuminate\Validation\ValidationException $e) { exit(2); }
        PHP;
        $workers = [];
        try {
            foreach (['hold', 'run'] as $mode) {
                $process = new Process([PHP_BINARY, '-r', $script, (string) $request, (string) $this->staff->id, $mode],
                    base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
                $process->setTimeout(20);
                $process->start();
                $workers[] = $process;
                if ($mode === 'hold') {
                    $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $this->assertSame([0, 0], array_map(fn ($worker) => $worker->wait(), $workers));
            $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'duyet_doi_ngay')
                ->where('doi_tuong_id', $request)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
    }

    public function test_cancellation_uses_request_time_on_both_sides_of_free_cutoff(): void
    {
        Mail::fake();
        $service = app(GuiYeuCauDoiHuy::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 13:59:00', 'Asia/Ho_Chi_Minh'));
        [$early] = $this->booking();
        DB::table('phieu_dat_phong')->where('id', $early)->update(['email_lien_he' => 'cancel@example.test']);
        $earlyRequest = $service->gui($early, $this->guest->id, ['loai' => 'huy', 'ly_do' => 'Khách thay đổi kế hoạch']);
        $this->travelTo(CarbonImmutable::parse('2026-12-09 14:00:00', 'Asia/Ho_Chi_Minh'));
        [$late] = $this->booking();
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $late,
            'ma_yeu_cau_giao_dich' => 'THU-HUY-'.bin2hex(random_bytes(5)), 'loai' => 'dat_coc',
            'phuong_thuc' => 'tien_mat', 'so_tien' => 500000, 'trang_thai' => 'thanh_cong',
            'thoi_diem_thanh_toan' => now('UTC')]);
        $lateRequest = $service->gui($late, $this->guest->id, ['loai' => 'huy', 'ly_do' => 'Khách thay đổi kế hoạch']);
        $this->requests = [...$this->requests, $earlyRequest, $lateRequest];
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$early/yeu-cau/$earlyRequest", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $this->post("/le-tan/don-dat-phong/$late/yeu-cau/$lateRequest", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $fee = fn ($id) => (int) (json_decode(DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'duyet_huy')
            ->where('doi_tuong_id', $id)->value('noi_dung_thay_doi'), true)['sau']['phi_da_chot'] ?? -1);
        $this->assertSame(0, $fee($earlyRequest));
        $this->assertSame(300000, $fee($lateRequest));
        $lateAudit = json_decode(DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'duyet_huy')
            ->where('doi_tuong_id', $lateRequest)->value('noi_dung_thay_doi'), true);
        $this->assertSame(200000, $lateAudit['sau']['can_hoan']);
        $this->assertSame(1, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $late)->count());
        $this->assertSame('da_huy', DB::table('phieu_dat_phong')->find($early)->trang_thai);
        Mail::assertSent(ThongBaoDatPhong::class, fn ($mail) => $mail->hasTo('cancel@example.test') && $mail->thongTin['loai'] === 'huy');
    }

    public function test_change_preserves_shared_night_price_and_reprices_only_new_night(): void
    {
        [$booking, $details] = $this->booking();
        $request = $this->requestChange($booking);
        DB::table('yeu_cau_doi_huy')->where('id', $request)->update(['ngay_nhan_de_nghi' => '2026-12-10',
            'ngay_tra_de_nghi' => '2026-12-12']);
        DB::table('gia_phong_theo_ngay')->insert([
            ['loai_phong_id' => $this->type, 'ngay_luu_tru' => '2026-12-10', 'don_gia' => 700000],
            ['loai_phong_id' => $this->type, 'ngay_luu_tru' => '2026-12-11', 'don_gia' => 900000],
        ]);
        $quote = app(XuLyDoiNgay::class)->baoGia($request);
        $this->assertSame(600000, $quote['phong'][0]['dem'][0]['gia_goc']);
        $this->assertSame(900000, $quote['phong'][0]['dem'][1]['gia_goc']);
        $code = DB::table('phieu_dat_phong')->find($booking)->ma;
        $this->actingAs($this->guest)->post("/dat-phong/$code/yeu-cau/$request/dong-y", ['ma_bao_gia' => $quote['ma_bao_gia']])->assertRedirect();
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $prices = DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[0])->orderBy('ngay_luu_tru')->pluck('gia_goc')->map(fn ($value) => (int) $value)->all();
        $this->assertSame([600000, 900000], $prices);
    }

    public function test_full_cancellation_releases_coupon_use_but_no_show_keeps_it(): void
    {
        $coupon = DB::table('khuyen_mai')->insertGetId(['ma' => 'QA-HUY-'.bin2hex(random_bytes(4)),
            'ngay_bat_dau' => '2026-12-01', 'ngay_ket_thuc' => '2026-12-31',
            'phan_tram_giam' => 10, 'so_luot_dung_toi_da' => 2]);
        $this->coupons[] = $coupon;
        [$cancelled] = $this->booking();
        [$absent] = $this->booking();
        DB::table('phieu_dat_phong')->whereIn('id', [$cancelled, $absent])
            ->update(['khuyen_mai_id' => $coupon, 'phan_tram_khuyen_mai_khi_dat' => 10]);
        $request = $this->requestChange($cancelled, null, 'huy');
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$cancelled/yeu-cau/$request", ['quyet_dinh' => 'duyet'])->assertRedirect();
        $this->travelTo(CarbonImmutable::parse('2026-12-11 00:00:00', 'Asia/Ho_Chi_Minh'));
        $this->post("/le-tan/don-dat-phong/$absent/khong-den")->assertRedirect();
        $used = PhieuDatHieuLuc::loc(DB::table('phieu_dat_phong as p')->where('p.khuyen_mai_id', $coupon))->count();
        $this->assertSame(1, $used);
    }

    public function test_new_staff_routes_enforce_roles_and_customer_ownership(): void
    {
        [$booking, $details] = $this->booking();
        $request = $this->requestChange($booking);
        $other = User::factory()->create(['vai_tro' => 'khach_hang']);
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        try {
            $code = DB::table('phieu_dat_phong')->find($booking)->ma;
            $this->actingAs($other)->get("/dat-phong/$code/yeu-cau/$request/bao-gia")->assertNotFound();
            $this->actingAs($this->guest)->get('/le-tan/bang-phong')->assertForbidden();
            $this->get("/le-tan/don-dat-phong/$booking/yeu-cau/$request")->assertForbidden();
            $this->post("/le-tan/don-dat-phong/$booking/phong/{$details[0]}/nhan")->assertForbidden();
            $this->actingAs($admin)->get('/le-tan/bang-phong')->assertOk();
            $this->get("/le-tan/don-dat-phong/$booking/yeu-cau/$request")->assertOk();
            $this->get("/le-tan/don-dat-phong/$booking/phong/{$details[0]}/nhan")->assertOk();
        } finally {
            $admin->delete();
            $other->delete();
        }
    }

    private function pendingBooking(): array
    {
        [$id, [$detail]] = $this->booking();
        DB::table('phieu_dat_phong')->where('id', $id)->update(['trang_thai' => 'cho_xac_nhan']);
        return ['booking' => $id, 'detail' => $detail, 'code' => DB::table('phieu_dat_phong')->where('id', $id)->value('ma')];
    }

    public function test_owner_can_withdraw_only_an_unpaid_pending_booking(): void
    {
        $owner = $this->guest;
        $f = $this->pendingBooking();
        $this->actingAs($owner)->post('/dat-phong/'.$f['code'].'/rut-yeu-cau')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $f['booking'], 'trang_thai' => 'da_huy']);
        $this->assertDatabaseHas('dem_luu_tru', ['chi_tiet_dat_phong_id' => $f['detail'], 'trang_thai' => 'da_tra_cho']);
        $other = $this->pendingBooking();
        DB::table('giao_dich_thanh_toan')->insert(['phieu_dat_phong_id' => $other['booking'], 'ma_yeu_cau_giao_dich' => 'QA-DEPOSIT',
            'loai' => 'dat_coc', 'phuong_thuc' => 'cong_thanh_toan', 'so_tien' => 100000, 'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now('UTC')]);
        $this->post('/dat-phong/'.$other['code'].'/rut-yeu-cau')->assertSessionHasErrors('yeu_cau');
    }

    public function test_approved_customer_cancellation_queues_one_gateway_refund(): void
    {
        $owner = $this->guest;
        $staff = $this->staff;
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-01 10:00', 'Asia/Ho_Chi_Minh'));
        [$id, $details] = $this->booking();
        $f = ['booking' => $id, 'code' => DB::table('phieu_dat_phong')->where('id', $id)->value('ma')];
        $id = $f['booking'];
        $original = DB::table('giao_dich_thanh_toan')->insertGetId(['phieu_dat_phong_id' => $id, 'ma_yeu_cau_giao_dich' => 'QA-GATEWAY',
            'loai' => 'dat_coc', 'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => 'VNPAY', 'so_tien' => 100000, 'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => now('UTC')]);
        $this->actingAs($owner)->post('/dat-phong/'.$f['code'].'/yeu-cau', ['loai' => 'huy', 'ly_do' => 'Khách đổi lịch đi'])->assertSessionHasNoErrors();
        $request = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $id)->sole();
        $url = "/le-tan/don-dat-phong/$id/yeu-cau/$request->id";
        $this->actingAs($staff)->post($url, ['quyet_dinh' => 'duyet'])->assertSessionHasNoErrors();
        $this->post($url, ['quyet_dinh' => 'duyet'])->assertSessionHasNoErrors();
        $refund = DB::table('giao_dich_thanh_toan')->where('giao_dich_goc_id', $original)->sole();
        $this->assertSame('cho_xu_ly', $refund->trang_thai);
        $this->assertEquals(100000, $refund->so_tien);

        DB::table('giao_dich_thanh_toan')->where('id', $refund->id)->update(['trang_thai' => 'that_bai']);
        $this->post("/le-tan/so-thu/$id/doi-soat-cong")->assertSessionHasNoErrors();
        $this->post("/le-tan/so-thu/$id/doi-soat-cong")->assertSessionHasNoErrors();
        $reopened = DB::table('giao_dich_thanh_toan')->where('giao_dich_goc_id', $original)->where('trang_thai', 'cho_xu_ly')->sole();
        $this->assertEquals(100000, $reopened->so_tien);
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['phieu_dat_phong_id' => $id, 'hanh_dong' => 'bo_sung_doi_soat_hoan']);
    }

    public function test_partial_stay_allows_request_and_approval_only_for_the_unreceived_room(): void
    {
        [$booking, [$first, $second]] = $this->booking(2);
        $code = DB::table('phieu_dat_phong')->where('id', $booking)->value('ma');
        DB::table('chi_tiet_dat_phong')->where('id', $first)->update(['thoi_diem_nhan_phong' => now('UTC')]);
        DB::table('phieu_dat_phong')->where('id', $booking)->update(['trang_thai' => 'dang_luu_tru']);
        $this->actingAs($this->guest)->get("/dat-phong/$code")->assertInertia(fn ($page) => $page
            ->where('coTheGuiYeuCau', true)->where('phieu.phong_co_the_gui.0', $second)->has('phieu.phong_co_the_gui', 1));
        $this->post("/dat-phong/$code/yeu-cau", ['loai' => 'huy', 'ly_do' => 'Hủy cả đơn'])->assertSessionHasErrors('yeu_cau');
        $this->post("/dat-phong/$code/yeu-cau", ['loai' => 'huy', 'ly_do' => 'Hủy phòng đang ở',
            'chi_tiet_dat_phong_id' => $first])->assertSessionHasErrors('yeu_cau');
        $this->post("/dat-phong/$code/yeu-cau", ['loai' => 'huy', 'ly_do' => 'Hủy phòng chưa nhận',
            'chi_tiet_dat_phong_id' => $second])->assertSessionHasNoErrors();
        $request = DB::table('yeu_cau_doi_huy')->where('phieu_dat_phong_id', $booking)->sole();
        $url = "/le-tan/don-dat-phong/$booking/yeu-cau/$request->id";
        $this->actingAs($this->staff)->get($url)->assertInertia(fn ($page) => $page->where('coTheDuyet', true));
        $this->post($url, ['quyet_dinh' => 'duyet'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking, 'trang_thai' => 'dang_luu_tru']);
        $this->assertDatabaseHas('dem_luu_tru', ['chi_tiet_dat_phong_id' => $second, 'trang_thai' => 'da_tra_cho']);
        $this->assertDatabaseHas('dem_luu_tru', ['chi_tiet_dat_phong_id' => $first, 'trang_thai' => 'da_giu_cho']);
    }

    public function test_missing_second_guest_does_not_prevent_completion_after_first_room_checks_out(): void
    {
        [$booking, [$first, $missing]] = $this->booking(2);
        $room = DB::table('phong')->where('loai_phong_id', $this->type)->value('id');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 15:00', 'Asia/Ho_Chi_Minh'));
        app(NhanPhongTaiQuay::class)->xep($booking, $first, $room, $this->staff->id, ['Khách thử']);
        app(NhanPhongTaiQuay::class)->nhan($booking, $first, $this->staff->id);
        $base = "/le-tan/don-dat-phong/$booking";
        $this->actingAs($this->staff)->post("$base/khong-den", ['chi_tiet_id' => $missing])->assertSessionHasErrors('yeu_cau');
        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00', 'Asia/Ho_Chi_Minh'));
        $this->post("$base/phong/$first/tra")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking, 'trang_thai' => 'dang_luu_tru']);
        $this->post("$base/khong-den", ['chi_tiet_id' => $missing])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('phieu_dat_phong', ['id' => $booking, 'trang_thai' => 'da_hoan_tat']);
        $this->assertDatabaseHas('dem_luu_tru', ['chi_tiet_dat_phong_id' => $first, 'trang_thai' => 'da_o']);
        $this->assertDatabaseHas('dem_luu_tru', ['chi_tiet_dat_phong_id' => $missing, 'trang_thai' => 'da_tra_cho']);
        $this->assertEquals(0, json_decode(DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->where('hanh_dong', 'danh_dau_khong_den')->value('noi_dung_thay_doi'), true)['sau']['phi_da_chot']);
        $this->post("$base/hoa-don")->assertSessionHasNoErrors();
        $this->get("/hoa-don/$booking")->assertInertia(fn ($page) => $page->where('tong', 600000)->has('dong', 1));
    }

    public function test_transfer_extension_service_and_checkout_keep_room_nights_and_money_consistent(): void
    {
        [$booking, $details] = $this->booking();
        $detailId = $details[0];
        DB::table('chi_tiet_dat_phong')->where('id', $detailId)->update(['ngay_tra_phong' => '2026-12-12']);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detailId,
            'loai_phong_id' => $this->type, 'ngay_luu_tru' => '2026-12-11', 'gia_goc' => 600000]);
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->pluck('id');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 15:00:00', 'Asia/Ho_Chi_Minh'));
        app(NhanPhongTaiQuay::class)->xep($booking, $detailId, $rooms[0], $this->staff->id, ['Khách thử']);
        app(NhanPhongTaiQuay::class)->nhan($booking, $detailId, $this->staff->id);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/phong/$detailId/chuyen", [
            'phong_id' => $rooms[1], 'ly_do' => 'Máy lạnh phòng cũ hỏng',
        ])->assertRedirect();
        $this->get("/le-tan/don-dat-phong/$booking/phong/$detailId/nhan")->assertInertia(fn ($page) => $page
            ->where('chiTiet.so_phong', DB::table('phong')->where('id', $rooms[1])->value('so_phong')));
        $this->assertSame([(int) $rooms[0], (int) $rooms[1]], DB::table('dem_luu_tru')
            ->where('chi_tiet_dat_phong_id', $detailId)->orderBy('ngay_luu_tru')->pluck('phong_duoc_xep_id')
            ->map(fn ($id) => (int) $id)->all());
        $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/chuyen", [
            'phong_id' => $rooms[1], 'ly_do' => 'Gửi lại',
        ])->assertSessionHasErrors('phong_id');
        $this->assertSame(1, DB::table('cong_viec_phong')->where('phong_id', $rooms[0])->where('loai', 'don_phong')->count());

        $quote = app(GiaHanLuuTru::class)->baoGia($booking, $detailId, '2026-12-13');
        app(GiaHanLuuTru::class)->xacNhan($booking, $detailId, '2026-12-13', $quote['ma_bao_gia'], $this->staff->id);
        app(GiaHanLuuTru::class)->xacNhan($booking, $detailId, '2026-12-13', $quote['ma_bao_gia'], $this->staff->id);
        $this->assertSame(3, DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)->count());
        $this->assertSame('2026-12-13', DB::table('chi_tiet_dat_phong')->find($detailId)->ngay_tra_phong);
        $catalog = DB::table('dich_vu')->insertGetId(['ten' => 'Giặt ủi thử', 'don_vi_tinh' => 'lần', 'don_gia' => 20000]);
        try {
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/dich-vu", [
                'dich_vu_id' => $catalog, 'so_luong' => 2, 'ma_yeu_cau' => 'TEST-SERVICE-ONE',
            ])->assertRedirect();
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/dich-vu", [
                'dich_vu_id' => $catalog, 'so_luong' => 2, 'ma_yeu_cau' => 'TEST-SERVICE-ONE',
            ])->assertRedirect();
            $ticket = DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $detailId)->first();
            $this->assertSame(1, DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $detailId)->count());
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/tra")->assertSessionHasErrors('tra_phong');
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/dich-vu/$ticket->id", [
                'trang_thai' => 'da_phuc_vu',
            ])->assertRedirect();
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/tra")->assertRedirect();
            $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/tra")->assertRedirect();
            $this->assertSame('da_hoan_tat', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
            $this->assertSame(40000, (int) DB::table('phieu_dich_vu')->where('trang_thai', 'da_phuc_vu')
                ->where('chi_tiet_dat_phong_id', $detailId)->selectRaw('SUM(so_luong * don_gia) as tong')->value('tong'));
            $this->assertSame(2, DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)
                ->where('trang_thai', 'da_tra_cho')->count());
            $this->assertSame(1, DB::table('cong_viec_phong')->where('phong_id', $rooms[1])->where('loai', 'don_phong')->count());
        } finally {
            DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $detailId)->delete();
            DB::table('dich_vu')->where('id', $catalog)->delete();
        }
    }

    public function test_admin_service_catalog_rejects_bad_price_and_hides_inactive_service(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $name = 'Dịch vụ thử '.bin2hex(random_bytes(4));
        try {
            $this->actingAs($this->staff)->post('/quan-tri/dich-vu', [
                'ten' => $name, 'don_vi_tinh' => 'lần', 'don_gia' => 10000, 'dang_hoat_dong' => true,
            ])->assertForbidden();
            $this->actingAs($admin)->post('/quan-tri/dich-vu', [
                'ten' => $name, 'don_vi_tinh' => '', 'don_gia' => -1, 'dang_hoat_dong' => true,
            ])->assertSessionHasErrors(['don_vi_tinh', 'don_gia']);
            $this->post('/quan-tri/dich-vu', [
                'ten' => $name, 'don_vi_tinh' => 'lần', 'don_gia' => 10000, 'dang_hoat_dong' => true,
            ])->assertRedirect();
            $id = DB::table('dich_vu')->where('ten', $name)->value('id');
            $this->put("/quan-tri/dich-vu/$id", [
                'ten' => $name, 'don_vi_tinh' => 'lần', 'don_gia' => 15000, 'dang_hoat_dong' => false,
            ])->assertRedirect();
            $this->assertSame(15000, (int) DB::table('dich_vu')->find($id)->don_gia);
            $this->actingAs($this->guest)->get('/dat-phong')->assertInertia(fn ($page) => $page
                ->where('dichVu', fn ($items) => ! collect($items)->contains('id', $id)));
        } finally {
            DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', 'dich_vu')
                ->where('doi_tuong_id', DB::table('dich_vu')->where('ten', $name)->value('id'))->delete();
            DB::table('dich_vu')->where('ten', $name)->delete();
            $admin->delete();
        }
    }

    public function test_transfer_excludes_room_whose_previous_guest_overstayed(): void
    {
        [$previous, [$delayed]] = $this->booking(1, '2026-12-09');
        [$booking, [$current]] = $this->booking();
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->pluck('id');
        $service = app(NhanPhongTaiQuay::class);
        foreach ([['2026-12-09', $previous, $delayed, $rooms[0]], ['2026-12-10', $booking, $current, $rooms[1]]] as [$date, $id, $detail, $room]) {
            $this->travelTo(CarbonImmutable::parse($date.' 15:00', 'Asia/Ho_Chi_Minh'));
            $service->xep($id, $detail, $room, $this->staff->id, ['Khách thử']);
            $service->nhan($id, $detail, $this->staff->id);
        }
        $url = "/le-tan/don-dat-phong/$booking/phong/$current";
        $this->actingAs($this->staff)->get("$url/nhan")->assertInertia(fn ($page) => $page->has('phongChuyen', 0));
        $this->post("$url/chuyen", ['phong_id' => $rooms[0], 'ly_do' => 'Cần chuyển phòng'])->assertSessionHasErrors('phong_id');
    }

    public function test_transfer_and_extension_fail_atomically_when_destination_or_new_night_is_full(): void
    {
        [$booking, $details] = $this->booking();
        $detailId = $details[0];
        DB::table('chi_tiet_dat_phong')->where('id', $detailId)->update(['ngay_tra_phong' => '2026-12-12']);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detailId,
            'loai_phong_id' => $this->type, 'ngay_luu_tru' => '2026-12-11', 'gia_goc' => 600000]);
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->pluck('id');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 15:00:00', 'Asia/Ho_Chi_Minh'));
        app(NhanPhongTaiQuay::class)->xep($booking, $detailId, $rooms[0], $this->staff->id, ['Khách thử']);
        app(NhanPhongTaiQuay::class)->nhan($booking, $detailId, $this->staff->id);
        [$other, $otherDetails] = $this->booking(1, '2026-12-11');
        DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $otherDetails[0])
            ->update(['phong_duoc_xep_id' => $rooms[1]]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/phong/$detailId/chuyen", [
            'phong_id' => $rooms[1], 'ly_do' => 'Muốn đổi',
        ])->assertSessionHasErrors('phong_id');
        $this->assertSame((int) $rooms[0], (int) DB::table('dem_luu_tru')
            ->where('chi_tiet_dat_phong_id', $detailId)->where('ngay_luu_tru', '2026-12-11')->value('phong_duoc_xep_id'));
        $this->assertSame(0, DB::table('cong_viec_phong')->where('phong_id', $rooms[0])->where('loai', 'don_phong')->count());

        $this->booking(2, '2026-12-12');
        $quote = app(GiaHanLuuTru::class)->baoGia($booking, $detailId, '2026-12-13');
        $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/gia-han/bao-gia", [
            'ngay_tra_moi' => '2026-12-13',
        ])->assertRedirect();
        $this->post("/le-tan/don-dat-phong/$booking/phong/$detailId/gia-han")
            ->assertSessionHasErrors('ngay_tra_moi');
        $this->assertSame('2026-12-12', DB::table('chi_tiet_dat_phong')->find($detailId)->ngay_tra_phong);
        $this->assertSame(2, DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $detailId)->count());
    }

    public function test_checkout_one_of_two_rooms_leaves_other_open_then_final_checkout_completes_booking(): void
    {
        [$booking, $details] = $this->booking(2);
        $rooms = DB::table('phong')->where('loai_phong_id', $this->type)->orderBy('id')->pluck('id');
        $this->travelTo(CarbonImmutable::parse('2026-12-10 15:00:00', 'Asia/Ho_Chi_Minh'));
        foreach ($details as $index => $detailId) {
            app(NhanPhongTaiQuay::class)->xep($booking, $detailId, $rooms[$index], $this->staff->id, ['Khách thử']);
            app(NhanPhongTaiQuay::class)->nhan($booking, $detailId, $this->staff->id);
        }
        $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/phong/{$details[0]}/tra")->assertRedirect();
        $this->assertSame('dang_luu_tru', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertNull(DB::table('chi_tiet_dat_phong')->find($details[1])->thoi_diem_tra_phong);
        $this->assertSame('da_giu_cho', DB::table('dem_luu_tru')->where('chi_tiet_dat_phong_id', $details[1])->value('trang_thai'));
        $this->post("/le-tan/don-dat-phong/$booking/phong/{$details[1]}/tra")->assertRedirect();
        $this->assertSame('da_hoan_tat', DB::table('phieu_dat_phong')->find($booking)->trang_thai);
        $this->assertSame(2, DB::table('cong_viec_phong')->whereIn('phong_id', $rooms)->where('loai', 'don_phong')->count());
        $this->get('/le-tan/bang-phong')->assertInertia(fn ($page) => $page
            ->where('khachDen.total', 0)->where('khachDi.total', 0)->has('chuaXep', 0)
            ->where('lichSu.total', 2)->where('lichSu.data', fn ($list) => collect($list)->pluck('id')->sort()->values()->all() === $details
                && collect($list)->every(fn ($row) => $row['gio_nhan'] === '15:00:00' && $row['gio_tra'] === '15:00:00'))
            ->where('phong', fn ($list) => collect($list)->whereIn('id', $rooms)
                ->every(fn ($room) => ! $room['dang_o'] && ! $room['da_xep'] && ! $room['trong_sach']
                    && $room['trang_thai_ve_sinh'] === 'can_don')));
        $this->travelTo(CarbonImmutable::parse('2026-12-11 09:00:00', 'Asia/Ho_Chi_Minh'));
        $this->get('/le-tan/bang-phong?ngay=2026-12-10')->assertInertia(fn ($page) => $page
            ->where('khachDen.total', 0)->where('khachDi.total', 0)->where('lichSu.total', 2)->where('dotDenKeTiep', null));
    }

    public function test_cancel_booking_also_cancels_pending_services_and_cannot_mark_them_served(): void
    {
        [$booking, $details] = $this->booking();
        $catalog = DB::table('dich_vu')->insertGetId(['ten' => 'Minibar thử', 'don_vi_tinh' => 'lần', 'don_gia' => 30000]);
        try {
            $ticket = DB::table('phieu_dich_vu')->insertGetId(['chi_tiet_dat_phong_id' => $details[0],
                'dich_vu_id' => $catalog, 'ten_dich_vu' => 'Minibar thử', 'so_luong' => 1, 'don_gia' => 30000]);
            $request = app(GuiYeuCauDoiHuy::class)->gui($booking, $this->guest->id,
                ['loai' => 'huy', 'ly_do' => 'Không thể đến']);
            $this->requests[] = $request;
            $this->actingAs($this->staff)->post("/le-tan/don-dat-phong/$booking/yeu-cau/$request",
                ['quyet_dinh' => 'duyet'])->assertRedirect();
            $this->assertSame('da_huy', DB::table('phieu_dich_vu')->find($ticket)->trang_thai);
            $this->post("/le-tan/don-dat-phong/$booking/phong/{$details[0]}/dich-vu/$ticket",
                ['trang_thai' => 'da_phuc_vu'])->assertSessionHasErrors('dich_vu');
            $this->assertSame(0, DB::table('phieu_dich_vu')->where('id', $ticket)
                ->where('trang_thai', 'da_phuc_vu')->count());
        } finally {
            DB::table('phieu_dich_vu')->where('chi_tiet_dat_phong_id', $details[0])->delete();
            DB::table('dich_vu')->where('id', $catalog)->delete();
        }
    }
}
