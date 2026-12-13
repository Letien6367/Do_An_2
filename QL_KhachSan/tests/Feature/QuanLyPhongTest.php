<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\User;
use App\Services\TonPhong;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\PhieuDatFixture;
use Tests\TestCase;

class QuanLyPhongTest extends TestCase
{
    private LoaiPhong $type;

    private User $admin;

    private array $rooms = [];

    private array $bookings = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 3));
        $this->admin = User::factory()->create(['vai_tro' => 'quan_tri_vien']);
        $this->type = LoaiPhong::create(['ma' => 'ROOM15-'.bin2hex(random_bytes(4)), 'ten' => 'Rooms', 'so_khach_toi_da' => 2, 'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        for ($i = 0; $i < 3; $i++) {
            $this->rooms[] = Phong::create(['loai_phong_id' => $this->type->id, 'so_phong' => 'R15-'.bin2hex(random_bytes(4)), 'tang' => '1', 'dang_hoat_dong' => true]);
        }
        $this->actingAs($this->admin);
    }

    public function test_maintenance_can_link_to_one_specific_incident_once(): void
    {
        $room = $this->rooms[0]->id;
        $this->post('/le-tan/don-phong/bao-hong', ['phong_id' => $room, 'noi_dung' => 'Máy lạnh bị hỏng'])->assertRedirect();
        $incident = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'bao_hong_phong')->where('doi_tuong_id', $room)->sole();
        $data = [...$this->job(), 'bao_hong_id' => $incident->id];
        $this->post("/quan-tri/phong/$room/bao-tri", $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post("/quan-tri/phong/$room/bao-tri", $data)->assertSessionHasErrors('bao_hong_id');
        $this->assertSame(1, DB::table('cong_viec_phong')->where('phong_id', $room)->where('loai', 'bao_tri')->count());
        $this->get('/le-tan/don-phong')->assertInertia(fn ($page) => $page
            ->where('baoHong', fn ($rows) => collect($rows)->contains(fn ($row) => $row['id'] === $incident->id && $row['lich_id'] > 0)));
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->bookings as $booking) {
                $customer = DB::table('phieu_dat_phong')->where('id', $booking['phieu'])->value('khach_hang_id');
                DB::table('dem_luu_tru')->where('loai_phong_id', $this->type->id)->delete();
                DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking['phieu'])->delete();
                DB::table('phieu_dat_phong')->where('id', $booking['phieu'])->delete();
                DB::table('khach_hang')->where('id', $customer)->delete();
                DB::table('chinh_sach_dat_phong')->where('id', $booking['chinh_sach'])->delete();
            }
            $ids = Phong::where('loai_phong_id', $this->type->id)->pluck('id');
            DB::table('cong_viec_phong')->whereIn('phong_id', $ids)->delete();
            Phong::where('loai_phong_id', $this->type->id)->delete();
            DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $this->admin->id)->delete();
            $this->type->delete();
            $this->admin->delete();
        } finally {
            parent::tearDown();
        }
    }

    public function test_delete_rechecks_unassigned_stock_and_preserves_room_history(): void
    {
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $url = '/quan-tri/xoa/phong/';
        $this->delete($url.$this->rooms[0]->id)->assertSessionHasNoErrors();
        $this->delete($url.$this->rooms[0]->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('phong', ['id' => $this->rooms[0]->id]);
        $this->delete($url.$this->rooms[1]->id)->assertSessionHasErrors('cong_suat');
        $this->assertDatabaseHas('phong', ['id' => $this->rooms[1]->id]);
        DB::table('dem_luu_tru')->where('id', $this->bookings[0]['dem'])->update(['phong_duoc_xep_id' => $this->rooms[1]->id]);
        $this->delete($url.$this->rooms[1]->id)->assertSessionHasErrors('xoa');
        $this->assertSame(1, DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $this->admin->id)->where('hanh_dong', 'xoa_phong')->count());
    }

    private function job(): array
    {
        return ['ngay_bat_dau' => '2026-12-09', 'ngay_ket_thuc' => '2026-12-12', 'ghi_chu' => 'Bảo trì T15', 'nguoi_duoc_giao_id' => $this->admin->id, 'trang_thai' => 'cho_thuc_hien'];
    }

    public function test_maintenance_requires_completion_then_cleaning_and_keeps_overdue_room_blocked(): void
    {
        $room = $this->rooms[0];
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-09 10:00', 'Asia/Ho_Chi_Minh'));
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        try {
            $this->actingAs($staff)->post('/le-tan/don-phong/bao-hong', [
                'phong_id' => $room->id, 'noi_dung' => 'Vòi nước bị hỏng', 'muc_do' => 'anh_huong',
            ])->assertSessionHasNoErrors();
            $incident = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'bao_hong_phong')->where('doi_tuong_id', $room->id)->sole();
            $this->assertTrue(\App\Services\SuCoPhong::chuaXuLy($room->id));
            $base = '/quan-tri/phong/'.$room->id.'/bao-tri';
            $data = [...$this->job(), 'bao_hong_id' => $incident->id, 'ngay_ket_thuc' => '2026-12-10'];
            $this->post($base, $data)->assertForbidden();
            $this->actingAs($this->admin)->post($base, $data)->assertSessionHasNoErrors();
            $job = DB::table('cong_viec_phong')->where('phong_id', $room->id)->where('loai', 'bao_tri')->sole();
            $url = "$base/$job->id/tien-do";
            $this->post($url, ['trang_thai' => 'da_hoan_tat'])->assertSessionHasErrors('viec');
            $this->post($url, ['trang_thai' => 'dang_thuc_hien'])->assertSessionHasNoErrors();
            $cleanId = DB::table('cong_viec_phong')->insertGetId(['phong_id' => $room->id, 'loai' => 'don_phong',
                'trang_thai' => 'dang_thuc_hien', 'nguoi_duoc_giao_id' => $staff->id]);
            $this->actingAs($staff)->post("/le-tan/don-phong/$cleanId/trang-thai", ['trang_thai' => 'da_hoan_tat'])->assertSessionHasErrors('viec');
            DB::table('cong_viec_phong')->where('id', $cleanId)->update(['trang_thai' => 'cho_thuc_hien', 'nguoi_duoc_giao_id' => null]);
            $this->actingAs($this->admin);
            $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
            $this->assertTrue(\App\Services\LichBaoTri::trongKhoang('2026-12-11', '2026-12-12')->where('phong_id', $room->id)->exists());
            $this->post($url, ['trang_thai' => 'da_hoan_tat'])->assertSessionHasNoErrors();
            $this->assertFalse(\App\Services\SuCoPhong::chuaXuLy($room->id));
            $this->assertFalse(\App\Services\LichBaoTri::trongKhoang('2026-12-11', '2026-12-12')->where('phong_id', $room->id)->exists());
            $this->assertDatabaseHas('phong', ['id' => $room->id, 'trang_thai_ve_sinh' => 'can_don']);
            $cleaning = DB::table('cong_viec_phong')->where('phong_id', $room->id)->where('loai', 'don_phong')->sole();
            $cleanUrl = "/le-tan/don-phong/$cleaning->id";
            $this->actingAs($staff)->post("$cleanUrl/tiep-nhan")->assertSessionHasNoErrors();
            $this->post("$cleanUrl/trang-thai", ['trang_thai' => 'da_hoan_tat'])->assertSessionHasErrors('viec');
            $this->post("$cleanUrl/trang-thai", ['trang_thai' => 'dang_thuc_hien'])->assertSessionHasNoErrors();
            $this->post("$cleanUrl/trang-thai", ['trang_thai' => 'da_hoan_tat'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('phong', ['id' => $room->id, 'trang_thai_ve_sinh' => 'sach']);
        } finally {
            DB::table('cong_viec_phong')->where('nguoi_duoc_giao_id', $staff->id)->update(['nguoi_duoc_giao_id' => null]);
            DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $staff->id)->delete();
            $staff->delete();
        }
    }

    public function test_validation_capacity_rejection_and_early_reopening(): void
    {
        $room = $this->rooms[0];
        $this->post('/quan-tri/phong', ['so_phong' => $room->so_phong, 'tang' => '1', 'loai_phong_id' => $this->type->id, 'dang_hoat_dong' => true])->assertSessionHasErrors('so_phong');
        $this->post('/quan-tri/phong/'.$room->id.'/bao-tri', [...$this->job(), 'ngay_ket_thuc' => '2026-12-08'])->assertSessionHasErrors('ngay_ket_thuc');
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $this->post('/quan-tri/phong/'.$room->id.'/bao-tri', $this->job())->assertRedirect();
        $job = DB::table('cong_viec_phong')->where('phong_id', $room->id)->first();
        $this->assertSame(0, app(TonPhong::class)->doc($this->type->id, '2026-12-10', '2026-12-11')['con_ca_ky']);
        $this->post('/quan-tri/phong/'.$this->rooms[1]->id.'/bao-tri', $this->job())->assertSessionHasErrors('cong_suat');
        $this->assertSame(1, DB::table('cong_viec_phong')->whereIn('phong_id', array_column($this->rooms, 'id'))->count());
        $this->put('/quan-tri/phong/'.$room->id.'/bao-tri/'.$job->id, [...$this->job(), 'ngay_ket_thuc' => '2026-12-10'])->assertRedirect();
        $this->assertSame(1, app(TonPhong::class)->doc($this->type->id, '2026-12-10', '2026-12-11')['con_ca_ky']);
        $this->post('/quan-tri/phong/'.$room->id.'/bao-tri/'.$job->id.'/tien-do', ['trang_thai' => 'da_huy'])->assertSessionHasNoErrors();
        $this->assertSame(3, app(TonPhong::class)->doc($this->type->id, '2026-12-09', '2026-12-10')['con_ca_ky']);
    }

    public function test_assigned_room_and_permissions(): void
    {
        $booking = PhieuDatFixture::tao($this->type);
        $this->bookings[] = $booking;
        $room = $this->rooms[0];
        DB::table('dem_luu_tru')->where('id', $booking['dem'])->update(['phong_duoc_xep_id' => $room->id]);
        $this->post('/quan-tri/phong/'.$room->id.'/bao-tri', $this->job())->assertSessionHasErrors('cong_suat');
        $this->put('/quan-tri/phong/'.$room->id, ['so_phong' => $room->so_phong, 'tang' => '1', 'loai_phong_id' => $this->type->id, 'dang_hoat_dong' => false])->assertSessionHasErrors('cong_suat');
        $this->assertTrue($room->refresh()->dang_hoat_dong);
        foreach (['le_tan', 'khach_hang'] as $role) {
            $user = User::factory()->create(['vai_tro' => $role]);
            try {
                $this->actingAs($user)->get('/quan-tri/phong')->assertForbidden();
                $this->post('/quan-tri/phong/'.$room->id.'/bao-tri', $this->job())->assertForbidden();
            } finally {
                $user->delete();
            }
        }
    }

    public function test_concurrent_capacity_changes_serialize_on_type_lock(): void
    {
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $this->bookings[] = PhieuDatFixture::tao($this->type);
        $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Support\TestDatabase::assertSafe();
        Carbon\CarbonImmutable::setTestNow('2026-12-03T00:00:00Z');
        Illuminate\Support\Carbon::setTestNow('2026-12-03T00:00:00Z');
        if ($argv[3] === 'hold') {
            $app->instance(App\Services\GiaoDichTonPhong::class, new class extends App\Services\GiaoDichTonPhong {
                public function chay(array $typeIds, Closure $work): mixed
                {
                    return parent::chay($typeIds, function () use ($work) {
                        echo "locked\n"; flush(); usleep(700000);
                        return $work();
                    });
                }
            });
        }
        try {
            app(App\Services\QuanLyPhong::class)->baoTri((int)$argv[1],[
                'ngay_bat_dau'=>'2026-12-09','ngay_ket_thuc'=>'2026-12-12','ghi_chu'=>'Concurrent','trang_thai'=>'cho_thuc_hien'
            ],(int)$argv[2]);
            exit(0);
        } catch(Illuminate\Validation\ValidationException $e) { exit(2); }
        PHP;
        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $process = new Process([PHP_BINARY, '-r', $script, (string) $this->rooms[$i]->id, (string) $this->admin->id, $i === 0 ? 'hold' : 'run'], base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test']);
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
            $this->assertSame(1, DB::table('cong_viec_phong')->whereIn('phong_id', array_column($this->rooms, 'id'))->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
        }
    }
}
