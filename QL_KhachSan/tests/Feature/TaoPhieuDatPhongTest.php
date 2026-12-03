<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Models\User;
use App\Services\BaoGiaPhong;
use App\Services\NhatKyThaoTac;
use App\Services\TaoPhieuDatPhong;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class TaoPhieuDatPhongTest extends TestCase
{
    private LoaiPhong $type;

    private User $user;

    private KhachHang $customer;

    private int $policyId;

    private array $roomIds = [];

    private array $otherActors = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3));
        $this->user = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->customer = KhachHang::create(['nguoi_dung_id' => $this->user->id, 'ten' => 'Khách thử',
            'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
        $this->type = LoaiPhong::create(['ma' => 'BOOK17-'.bin2hex(random_bytes(4)), 'ten' => 'Phòng thử',
            'so_khach_toi_da' => 2, 'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        for ($i = 0; $i < 3; $i++) {
            $this->roomIds[] = DB::table('phong')->insertGetId(['loai_phong_id' => $this->type->id,
                'so_phong' => 'B17-'.bin2hex(random_bytes(4)), 'tang' => '1']);
        }
        $this->policyId = DB::table('chinh_sach_dat_phong')->insertGetId(['ten' => 'Chính sách thử', 'dieu_khoan' => 'Điều khoản thử',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50]);
    }

    protected function tearDown(): void
    {
        try {
            $bookingIds = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->pluck('id');
            $detailIds = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $bookingIds)->pluck('id');
            DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $detailIds)->delete();
            DB::table('chi_tiet_dat_phong')->whereIn('id', $detailIds)->delete();
            DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $bookingIds)->delete();
            DB::table('phieu_dat_phong')->whereIn('id', $bookingIds)->delete();
            DB::table('phong')->whereIn('id', $this->roomIds)->delete();
            DB::table('khuyen_mai')->where('ma', 'BOOK17-'.$this->user->id)->delete();
            DB::table('chinh_sach_dat_phong')->where('id', $this->policyId)->delete();
            $this->type->delete();
            $this->customer->delete();
            $this->user->delete();
            foreach ($this->otherActors as $actor) {
                $actor->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function input(int $rooms = 2, ?string $coupon = null): array
    {
        $line = ['loai_phong_id' => $this->type->id, 'ngay_nhan' => '2026-12-10', 'ngay_tra' => '2026-12-12',
            'so_luong' => $rooms, 'so_khach' => 2,
            'danh_sach_khach' => array_fill(0, $rooms, ['Nguyễn A', 'Trần B'])];
        $quote = app(BaoGiaPhong::class)->tinh(['phong' => [array_diff_key($line, ['danh_sach_khach' => true])], 'ma_khuyen_mai' => $coupon], null, $this->customer->id);

        return ['ten_lien_he' => 'Khách thử', 'email_lien_he' => 'khach@example.test',
            'so_dien_thoai_lien_he' => '0901234567', 'phong' => [$line], 'ma_khuyen_mai' => $coupon,
            'bao_gia_hash' => TaoPhieuDatPhong::dauVanTayBaoGia($quote)];
    }

    public function test_two_rooms_two_nights_snapshot_replay_rejection_and_rollback(): void
    {
        $service = app(TaoPhieuDatPhong::class);
        $data = $this->input();
        $code = TaoPhieuDatPhong::capMa();
        $result = $service->tao($data, $this->customer->id, $this->user->id, 'truc_tuyen', $code);
        $this->assertTrue($result['tao_moi']);
        $this->assertSame(2400000, $result['tong_tien']);
        $this->assertSame(2, DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $result['id'])->count());
        $this->assertSame(4, DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $result['id'])->pluck('id'))->count());
        $this->assertSame(['Nguyễn A', 'Trần B'], json_decode(DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $result['id'])->first()->danh_sach_khach, true));
        $this->assertFalse($service->tao($data, $this->customer->id, $this->user->id, 'truc_tuyen', $code)['tao_moi']);
        try {
            $service->tao([...$data, 'ten_lien_he' => 'Người khác'], $this->customer->id, $this->user->id, 'truc_tuyen', $code);
            $this->fail('Payload khác phải bị chặn.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ma_yeu_cau', $e->errors());
        }
        DB::table('gia_phong_theo_ngay')->insert(['loai_phong_id' => $this->type->id, 'ngay_luu_tru' => '2026-12-10', 'don_gia' => 700000]);
        try {
            $service->tao($data, $this->customer->id, $this->user->id, 'truc_tuyen', TaoPhieuDatPhong::capMa());
            $this->fail('Giá cũ phải bị chặn.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bao_gia_hash', $e->errors());
        }
        DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $this->type->id)->delete();
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());

        $fault = new class extends NhatKyThaoTac
        {
            public function ghi(string $hanhDong, string $loaiDoiTuong, int $doiTuongId, ?int $nguoiThucHienId, array $truoc, array $sau, ?int $phieuDatPhongId = null): int
            {
                throw new RuntimeException('Lỗi kiểm thử giữa transaction');
            }
        };
        app()->instance(NhatKyThaoTac::class, $fault);
        try {
            $service->tao($this->input(1), $this->customer->id, $this->user->id, 'truc_tuyen', TaoPhieuDatPhong::capMa());
            $this->fail('Phải rollback.');
        } catch (RuntimeException $e) {
            $this->assertSame('Lỗi kiểm thử giữa transaction', $e->getMessage());
        } finally {
            app()->forgetInstance(NhatKyThaoTac::class);
        }
        $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
    }

    public function test_counter_channel_uses_customer_tier_and_actor(): void
    {
        $receptionist = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->otherActors[] = $receptionist;
        $this->customer->update(['hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('id')]);
        $result = app(TaoPhieuDatPhong::class)->tao($this->input(1), $this->customer->id, $receptionist->id,
            'tai_quay', TaoPhieuDatPhong::capMa());
        $booking = DB::table('phieu_dat_phong')->find($result['id']);
        $this->assertSame('tai_quay', $booking->kenh_dat);
        $this->assertSame($receptionist->id, (int) $booking->nguoi_tao_id);
        $this->assertSame($this->policyId, (int) $booking->chinh_sach_id);
        $this->assertSame('VIP', $booking->ma_hang_khi_dat);
        $this->assertSame(1140000, $result['tong_tien']);
        $night = DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', DB::table('chi_tiet_dat_phong')
            ->where('phieu_dat_phong_id', $result['id'])->pluck('id'))->first();
        $this->assertSame(30000, (int) $night->tien_giam_theo_hang);
    }

    public function test_two_connections_compete_for_last_coupon_use_and_last_room(): void
    {
        $coupon = 'BOOK17-'.$this->user->id;
        DB::table('khuyen_mai')->insert(['ma' => $coupon, 'ngay_bat_dau' => '2026-12-01', 'ngay_ket_thuc' => '2026-12-31',
            'phan_tram_giam' => 10, 'so_luot_dung_toi_da' => 1]);
        $data = $this->input(1, $coupon);
        $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Support\TestDatabase::assertSafe();
        Carbon\CarbonImmutable::setTestNow('2026-12-03T00:00:00Z');
        Illuminate\Support\Carbon::setTestNow('2026-12-03T00:00:00Z');
        if ($argv[5] === 'hold') {
            $app->instance(App\Services\GiaoDichTonPhong::class, new class extends App\Services\GiaoDichTonPhong {
                public function chay(array $typeIds, Closure $work): mixed {
                    return parent::chay($typeIds, function () use ($work) { echo "locked\n"; flush(); usleep(700000); return $work(); });
                }
            });
        }
        try {
            app(App\Services\TaoPhieuDatPhong::class)->tao(json_decode(base64_decode($argv[1]), true), (int)$argv[2], (int)$argv[3], 'truc_tuyen', $argv[4]);
            exit(0);
        } catch (Illuminate\Validation\ValidationException $e) { exit(2); }
        PHP;
        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $process = new Process([PHP_BINARY, '-r', $script, base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)),
                    (string) $this->customer->id, (string) $this->user->id, TaoPhieuDatPhong::capMa(), $i === 0 ? 'hold' : 'run'],
                    base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
                $process->setTimeout(20);
                $process->start();
                $workers[] = $process;
                if ($i === 0) {
                    $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $codes = array_map(fn ($p) => $p->wait(), $workers);
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
        $bookings = DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->pluck('id');
        $details = DB::table('chi_tiet_dat_phong')->whereIn('phieu_dat_phong_id', $bookings)->pluck('id');
        DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)->delete();
        DB::table('chi_tiet_dat_phong')->whereIn('id', $details)->delete();
        DB::table('nhat_ky_thao_tac')->whereIn('phieu_dat_phong_id', $bookings)->delete();
        DB::table('phieu_dat_phong')->whereIn('id', $bookings)->delete();
        DB::table('phong')->whereIn('id', array_slice($this->roomIds, 1))->update(['dang_hoat_dong' => false]);
        $data = $this->input(1);
        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $process = new Process([PHP_BINARY, '-r', $script, base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)),
                    (string) $this->customer->id, (string) $this->user->id, TaoPhieuDatPhong::capMa(), $i === 0 ? 'hold' : 'run'],
                    base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
                $process->setTimeout(20);
                $process->start();
                $workers[] = $process;
                if ($i === 0) {
                    $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $codes = array_map(fn ($p) => $p->wait(), $workers);
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
    }

    public function test_online_and_counter_compete_for_the_same_last_room(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->otherActors[] = $staff;
        DB::table('phong')->whereIn('id', array_slice($this->roomIds, 1))->update(['dang_hoat_dong' => false]);
        $data = $this->input(1);
        $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Support\TestDatabase::assertSafe();
        Carbon\CarbonImmutable::setTestNow('2026-12-03T00:00:00Z');
        Illuminate\Support\Carbon::setTestNow('2026-12-03T00:00:00Z');
        if ($argv[5] === 'hold') {
            $app->instance(App\Services\GiaoDichTonPhong::class, new class extends App\Services\GiaoDichTonPhong {
                public function chay(array $typeIds, Closure $work): mixed {
                    return parent::chay($typeIds, function () use ($work) { echo "locked\n"; flush(); usleep(700000); return $work(); });
                }
            });
        }
        try {
            app(App\Services\TaoPhieuDatPhong::class)->tao(json_decode(base64_decode($argv[1]), true), (int)$argv[2], (int)$argv[3], $argv[4], App\Services\TaoPhieuDatPhong::capMa());
            exit(0);
        } catch (Illuminate\Validation\ValidationException $e) { exit(2); }
        PHP;
        $workers = [];
        try {
            foreach ([[$this->user->id, 'truc_tuyen', 'hold'], [$staff->id, 'tai_quay', 'run']] as [$actor, $channel, $mode]) {
                $process = new Process([PHP_BINARY, '-r', $script, base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)),
                    (string) $this->customer->id, (string) $actor, $channel, $mode], base_path(),
                    ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
                $process->setTimeout(20);
                $process->start();
                $workers[] = $process;
                if ($mode === 'hold') {
                    $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $codes = array_map(fn ($p) => $p->wait(), $workers);
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, DB::table('phieu_dat_phong')->where('khach_hang_id', $this->customer->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
    }
}
