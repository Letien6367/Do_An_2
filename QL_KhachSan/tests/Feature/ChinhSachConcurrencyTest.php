<?php

namespace Tests\Feature;

use App\Models\ChinhSachDatPhong;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ChinhSachConcurrencyTest extends TestCase
{
    public function test_two_publications_leave_one_current_policy(): void
    {
        $actor = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $oldIds = ChinhSachDatPhong::where('dang_hoat_dong', true)->pluck('id')->all();
        $initial = ChinhSachDatPhong::create(['ten' => 'T10 concurrent initial', 'dieu_khoan' => 'Initial',
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 24, 'phan_tram_phi_huy_muon' => 50, 'dang_hoat_dong' => true]);
        $workers = [];
        try {
            $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            App\Support\TestDatabase::assertSafe();
            $db=Illuminate\Support\Facades\DB::connection();
            if($argv[2]==='first'){
                $db->beginTransaction();
                App\Models\ChinhSachDatPhong::orderBy('id')->lockForUpdate()->get();
                echo "locked\n";flush();usleep(500000);
            }
            app(App\Services\XuatBanChinhSach::class)->xuatBan((int)$argv[1],[
                'ten'=>'T10 concurrent '.$argv[2],'dieu_khoan'=>'Version '.$argv[2],
                'so_gio_huy_mien_phi_truoc_khi_nhan'=>48,'phan_tram_phi_huy_muon'=>75,
            ]);
            if($db->transactionLevel())$db->commit();
            PHP;
            foreach (['first', 'second'] as $name) {
                $worker = new Process([PHP_BINARY, '-r', $code, (string) $actor->id, $name], base_path(),
                    ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test', 'BCRYPT_ROUNDS' => '4']);
                $worker->setTimeout(15);
                $workers[] = $worker;
                $worker->start();
                if ($name === 'first') {
                    $this->assertTrue($worker->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            }
            $this->assertSame(1, ChinhSachDatPhong::where('dang_hoat_dong', true)->count());
            $this->assertSame('T10 concurrent second', ChinhSachDatPhong::hienHanh()->ten);
            $this->assertDatabaseHas('chinh_sach_dat_phong', ['id' => $initial->id, 'dieu_khoan' => 'Initial']);
            $this->assertSame(2, DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $actor->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            DB::table('nhat_ky_thao_tac')->where('nguoi_thuc_hien_id', $actor->id)->delete();
            ChinhSachDatPhong::whereIn('ten', ['T10 concurrent initial', 'T10 concurrent first', 'T10 concurrent second'])->delete();
            ChinhSachDatPhong::whereIn('id', $oldIds)->update(['dang_hoat_dong' => true]);
            $actor->delete();
        }
    }
}
