<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\User;
use App\Services\SoThuTaiQuay;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SoThuTaiQuayTest extends TestCase
{
    private User $staff;

    private User $admin;

    private User $guest;

    private KhachHang $customer;

    private int $policy;

    private int $roomType;

    private array $bookings = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $this->guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->customer = KhachHang::create(['ten' => 'Khách sổ thu', 'so_dien_thoai' => '0900000100',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $this->policy = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Thử sổ thu', 'dieu_khoan' => 'Không áp dụng',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
        $this->roomType = DB::table('loai_phong')->insertGetId(['ma' => 'T22-'.bin2hex(random_bytes(4)),
            'ten' => 'Phòng thử sổ thu', 'so_khach_toi_da' => 2, 'gia_co_ban' => 1500000]);
        $this->newBooking();
        $this->newBooking();
    }

    private function newBooking(): int
    {
        $id = DB::table('phieu_dat_phong')->insertGetId([
            'ma' => 'DP'.strtoupper(bin2hex(random_bytes(15))), 'khach_hang_id' => $this->customer->id,
            'kenh_dat' => 'tai_quay', 'nguoi_tao_id' => $this->staff->id, 'trang_thai' => 'da_xac_nhan',
            'ten_lien_he' => 'Khách sổ thu', 'so_dien_thoai_lien_he' => '0900000100',
            'chinh_sach_id' => $this->policy, 'ma_hang_khi_dat' => 'THUONG',
            'phan_tram_giam_theo_hang_khi_dat' => 0,
        ]);
        $this->bookings[] = $id;
        $detail = DB::table('chi_tiet_dat_phong')->insertGetId(['phieu_dat_phong_id' => $id,
            'loai_phong_id' => $this->roomType, 'ngay_nhan_phong' => '2026-12-23', 'ngay_tra_phong' => '2026-12-24', 'so_khach' => 1]);
        DB::table('dem_luu_tru')->insert(['chi_tiet_dat_phong_id' => $detail, 'loai_phong_id' => $this->roomType,
            'ngay_luu_tru' => '2026-12-23', 'gia_goc' => 1500000, 'tien_giam_khuyen_mai' => 225000]);

        return $id;
    }

    protected function tearDown(): void
    {
        try {
            DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $this->bookings)
                ->where('loai', 'hoan_tien')->delete();
            DB::table('giao_dich_thanh_toan')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            DB::table('dem_luu_tru')->where('loai_phong_id', $this->roomType)->delete();
            DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $this->bookings)->delete();
            DB::table('loai_phong')->where('id', $this->roomType)->delete();
            DB::table('phieu_dat_phong')->whereIn('id', $this->bookings)->delete();
            DB::table('chinh_sach_dat_phong')->where('id', $this->policy)->delete();
            $this->customer->delete();
            $this->guest->delete();
            $this->admin->delete();
            $this->staff->delete();
        } finally {
            parent::tearDown();
        }
    }

    private function collectData(string $code, int $amount, string $type = 'dat_coc'): array
    {
        return ['ma_yeu_cau_giao_dich' => $code, 'loai' => $type, 'phuong_thuc' => 'tien_mat',
            'so_tien' => $amount, 'da_doi_chieu' => true];
    }

    public function test_cash_receipt_is_assigned_once_and_logged_by_the_server(): void
    {
        $booking = $this->bookings[0];
        $url = "/le-tan/so-thu/$booking/thu";
        $payment = $this->collectData('CASH', 1275000, 'thanh_toan');
        $this->actingAs($this->staff)->post($url, [...$payment, 'da_doi_chieu' => false])
            ->assertSessionHasErrors('da_doi_chieu');
        $this->post($url, $payment)->assertSessionHasNoErrors();
        $this->post($url, [...$payment, 'ma_tham_chieu' => 'NHAP-TAY'])->assertSessionHasNoErrors();
        $row = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking)->sole();
        $this->assertSame(sprintf('PT%06d', $row->id), $row->ma_tham_chieu);
        $log = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $booking)
            ->where('hanh_dong', 'thu_tien_tai_quay')->sole();
        $this->assertSame($row->ma_tham_chieu, json_decode($log->noi_dung_thay_doi, true)['sau']['ma_tham_chieu']);
        $this->post($url, $this->collectData('EXTRA', 1))->assertSessionHasErrors('giao_dich');
    }

    public function test_transfer_requires_unique_bank_reference_and_replay_checks_it(): void
    {
        $url = "/le-tan/so-thu/{$this->bookings[0]}/thu";
        $payment = [...$this->collectData('TRANSFER', 300000), 'phuong_thuc' => 'chuyen_khoan'];
        $this->actingAs($this->staff)->post($url, $payment)->assertSessionHasErrors('ma_tham_chieu');
        $this->post($url, [...$payment, 'ma_tham_chieu' => '   '])->assertSessionHasErrors('ma_tham_chieu');
        $payment['ma_tham_chieu'] = 'REF-1';
        $this->post($url, $payment)->assertSessionHasNoErrors();
        $this->post($url, $payment)->assertSessionHasNoErrors();
        $this->post($url, [...$payment, 'ma_tham_chieu' => 'REF-2'])->assertSessionHasErrors('giao_dich');
        $this->post($url, [...$payment, 'ma_yeu_cau_giao_dich' => 'TRANSFER2'])->assertSessionHasErrors('giao_dich');
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['ma_yeu_cau_giao_dich' => 'TRANSFER', 'ma_tham_chieu' => 'REF-1']);
    }

    public function test_net_amount_replay_validation_and_permissions(): void
    {
        $booking = $this->bookings[0];
        $ledger = app(SoThuTaiQuay::class);
        $this->actingAs($this->staff)->get('/le-tan/so-thu/'.$booking)->assertOk()
            ->assertInertia(fn ($page) => $page->component('LeTan/SoThu/ChiTiet')->where('tongHop.thu_rong', 0));
        $this->post('/le-tan/so-thu/'.$booking.'/thu', $this->collectData('C1', 300000))->assertRedirect();
        $this->post('/le-tan/so-thu/'.$booking.'/thu', $this->collectData('C2', 200000, 'thanh_toan'))->assertRedirect();
        $original = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'C1')->value('id');
        $this->post('/le-tan/so-thu/'.$booking.'/thu', $this->collectData('C1', 300000))->assertRedirect();
        $this->assertSame(2, DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking)->count());
        $this->post('/le-tan/so-thu/'.$booking.'/thu', $this->collectData('C1', 1))->assertSessionHasErrors('giao_dich');
        $this->post('/le-tan/so-thu/'.$this->bookings[1].'/thu', $this->collectData('C1', 300000))->assertSessionHasErrors('giao_dich');
        $this->post('/le-tan/so-thu/'.$booking.'/thu', $this->collectData('C3', -1))->assertSessionHasErrors('so_tien');
        $refund = ['ma_yeu_cau_giao_dich' => 'R1', 'so_tien' => 100000, 'ly_do' => 'Hoàn theo yêu cầu khách'];
        $this->post("/le-tan/so-thu/$booking/hoan/$original", $refund)->assertRedirect();
        $this->post("/le-tan/so-thu/$booking/hoan/$original", $refund)->assertRedirect();
        $refundId = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'R1')->value('id');
        $this->post("/le-tan/so-thu/$booking/hoan/$refundId/xu-ly", ['quyet_dinh' => 'duyet',
            'ma_tham_chieu' => 'HT-1', 'ghi_chu' => 'Đã giao tiền cho khách', 'da_thuc_hien' => true])->assertForbidden();
        $this->actingAs($this->admin)->post("/le-tan/so-thu/$booking/hoan/$refundId/xu-ly", ['quyet_dinh' => 'duyet',
            'ma_tham_chieu' => 'HT-1', 'ghi_chu' => 'Đã giao tiền cho khách', 'da_thuc_hien' => true])->assertRedirect();
        $this->assertSame(400000, $ledger->tongHop($booking)['thu_rong']);
        $this->get('/le-tan/so-thu/'.$booking)->assertInertia(fn ($page) => $page->where('tongHop.thu_rong', 400000));
        $this->actingAs($this->guest)->get('/le-tan/so-thu/'.$booking)->assertForbidden();
    }

    public function test_cross_booking_over_refund_and_rejected_request_releases_balance(): void
    {
        [$booking, $other] = $this->bookings;
        $ledger = app(SoThuTaiQuay::class);
        $original = $ledger->thu($booking, $this->collectData('C4', 300000), $this->staff->id);
        try {
            $ledger->deNghiHoan($other, $original, ['ma_yeu_cau_giao_dich' => 'RX',
                'so_tien' => 100000, 'ly_do' => 'Hoàn tiền sai đơn'], $this->staff->id);
            $this->fail('Phải chặn khoản thu khác đơn.');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'RX')->count());
        }
        $request = ['ma_yeu_cau_giao_dich' => 'R2', 'so_tien' => 200000, 'ly_do' => 'Khách yêu cầu hoàn tiền'];
        $id = $ledger->deNghiHoan($booking, $original, $request, $this->staff->id);
        $this->assertSame($id, $ledger->deNghiHoan($booking, $original, $request, $this->staff->id));
        $this->actingAs($this->staff)->post("/le-tan/so-thu/$booking/hoan/$original", [
            'ma_yeu_cau_giao_dich' => 'R3', 'so_tien' => 200000,
            'ly_do' => 'Hoàn thêm ngoài hạn mức'])->assertSessionHasErrors('giao_dich');
        $this->actingAs($this->admin)->post("/le-tan/so-thu/$booking/hoan/$id/xu-ly", [
            'quyet_dinh' => 'tu_choi', 'ghi_chu' => 'Không đủ chứng từ để hoàn'])->assertRedirect();
        $this->actingAs($this->staff)->post("/le-tan/so-thu/$booking/hoan/$original", [
            'ma_yeu_cau_giao_dich' => 'R3', 'so_tien' => 200000,
            'ly_do' => 'Khách xuất trình chứng từ'])->assertRedirect();
        $this->assertSame(300000, $ledger->tongHop($booking)['thu_rong']);
    }

    public function test_two_connections_cannot_reserve_more_than_original(): void
    {
        $booking = $this->bookings[0];
        $original = app(SoThuTaiQuay::class)->thu($booking, $this->collectData('CONC', 300000), $this->staff->id);
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Support\TestDatabase::assertSafe();
try {
    app(App\Services\SoThuTaiQuay::class)->deNghiHoan((int)$argv[1], (int)$argv[2],
        ['ma_yeu_cau_giao_dich' => $argv[3], 'so_tien' => 200000,
         'ly_do' => 'Hoàn đồng thời theo yêu cầu khách'], (int)$argv[4]);
    echo 'OK';
} catch (Illuminate\Validation\ValidationException $e) { echo 'BLOCKED'; }
PHP;
        $processes = [];
        foreach (['RC-A', 'RC-B'] as $codeId) {
            $process = new Process([PHP_BINARY, '-r', $code, (string) $booking, (string) $original, $codeId, (string) $this->staff->id], base_path());
            $process->start();
            $processes[] = $process;
        }
        foreach ($processes as $process) {
            $process->wait();
            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        }
        $outputs = array_map(fn ($process) => $process->getOutput(), $processes);
        sort($outputs);
        $this->assertSame(['BLOCKED', 'OK'], $outputs);
        $this->assertSame(200000, (int) DB::table('giao_dich_thanh_toan')->where('giao_dich_goc_id', $original)
            ->where('trang_thai', 'cho_xu_ly')->sum('so_tien'));
    }

    public function test_transfer_refund_keeps_method_and_needs_unique_evidence(): void
    {
        $booking = $this->bookings[0];
        $data = $this->collectData('BANK1', 300000);
        $data['phuong_thuc'] = 'chuyen_khoan';
        $data['ma_tham_chieu'] = 'BANK-IN-1';
        $this->actingAs($this->staff)->post("/le-tan/so-thu/$booking/thu", $data)->assertRedirect();
        $original = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'BANK1')->value('id');
        $refundData = ['ma_yeu_cau_giao_dich' => 'BANK-R1', 'so_tien' => 100000,
            'ly_do' => 'Khách thanh toán thừa tiền'];
        $this->post("/le-tan/so-thu/$booking/hoan/$original", $refundData)->assertRedirect();
        $this->post("/le-tan/so-thu/$booking/hoan/$original", [...$refundData,
            'ly_do' => 'Nội dung đã thay đổi'])->assertSessionHasErrors('giao_dich');
        $refundId = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'BANK-R1')->value('id');
        $this->assertSame('chuyen_khoan', DB::table('giao_dich_thanh_toan')->where('id', $refundId)->value('phuong_thuc'));
        $this->actingAs($this->admin)->post("/le-tan/so-thu/$booking/hoan/$refundId/xu-ly", [
            'quyet_dinh' => 'duyet', 'ghi_chu' => 'Đã chuyển lại theo chứng từ',
            'da_thuc_hien' => true])->assertSessionHasErrors('ma_tham_chieu');
        $this->post("/le-tan/so-thu/$booking/hoan/$refundId/xu-ly", [
            'quyet_dinh' => 'duyet', 'ma_tham_chieu' => 'BANK-OUT-1',
            'ghi_chu' => 'Đã chuyển lại theo chứng từ', 'da_thuc_hien' => true])->assertRedirect();
        $this->assertSame(200000, app(SoThuTaiQuay::class)->tongHop($booking)['thu_rong']);
        $this->post("/le-tan/so-thu/$booking/hoan/$original", ['ma_yeu_cau_giao_dich' => 'BANK-R2',
            'so_tien' => 100000, 'ly_do' => 'Hoàn một phần khác cho khách'])->assertRedirect();
        $second = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', 'BANK-R2')->value('id');
        $this->post("/le-tan/so-thu/$booking/hoan/$second/xu-ly", [
            'quyet_dinh' => 'duyet', 'ma_tham_chieu' => 'BANK-OUT-1',
            'ghi_chu' => 'Đã chuyển lại theo chứng từ', 'da_thuc_hien' => true])->assertSessionHasErrors('giao_dich');
        $this->assertSame('cho_xu_ly', DB::table('giao_dich_thanh_toan')->where('id', $second)->value('trang_thai'));
    }
}
