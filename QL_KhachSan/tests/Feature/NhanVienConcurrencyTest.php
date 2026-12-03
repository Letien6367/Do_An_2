<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class NhanVienConcurrencyTest extends TestCase
{
    public function test_two_concurrent_demotions_preserve_one_active_admin(): void
    {
        $this->assertSame(0, User::where('vai_tro', 'quan_tri_vien')->where('dang_hoat_dong', true)->count(), 'Ca đồng thời cần database test đã khởi tạo và không có fixture quản trị tồn đọng.');
        $first = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $second = User::factory()->create(['vai_tro' => 'quan_tri_vien'])->refresh();
        $workers = [];
        $ids = [$first->id, $second->id];
        try {
            $script = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            App\Support\TestDatabase::assertSafe();
            $id = (int) $argv[1];
            $db = Illuminate\Support\Facades\DB::connection();
            try {
                if ($argv[2] === 'hold') {
                    $db->beginTransaction();
                    App\Models\User::whereIn('vai_tro', ['le_tan','quan_tri_vien'])->orderBy('id')->lockForUpdate()->get();
                    echo "locked\n"; flush();
                    usleep(700000);
                }
                $user = App\Models\User::findOrFail($id);
                app(App\Services\QuanLyNhanVien::class)->luu($id, [
                    'ten'=>$user->ten,'email'=>$user->email,'vai_tro'=>'le_tan','dang_hoat_dong'=>true,
                ], $id);
                if ($db->transactionLevel()) $db->commit();
                exit(0);
            } catch (Illuminate\Validation\ValidationException $e) {
                if ($db->transactionLevel()) $db->rollBack();
                exit(2);
            } catch (Throwable $e) {
                if ($db->transactionLevel()) $db->rollBack();
                echo get_class($e);
                exit(3);
            }
            PHP;
            foreach ($ids as $i => $id) {
                $worker = new Process([PHP_BINARY, '-r', $script, (string) $id, $i === 0 ? 'hold' : 'run'], base_path(), [
                    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql_test', 'BCRYPT_ROUNDS' => '4',
                ]);
                $worker->setTimeout(15);
                $workers[] = $worker;
                $worker->start();
                if ($i === 0) {
                    $this->assertTrue($worker->waitUntil(fn ($type, $output) => str_contains($output, 'locked')));
                }
            }
            $codes = array_map(fn ($worker) => $worker->wait(), $workers);
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, User::whereIn('id', $ids)->where('vai_tro', 'quan_tri_vien')->where('dang_hoat_dong', true)->count());
            $this->assertSame(1, DB::table('nhat_ky_thao_tac')->whereIn('nguoi_thuc_hien_id', $ids)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            DB::table('nhat_ky_thao_tac')->whereIn('nguoi_thuc_hien_id', $ids)->delete();
            User::whereIn('id', $ids)->delete();
        }
    }
}
