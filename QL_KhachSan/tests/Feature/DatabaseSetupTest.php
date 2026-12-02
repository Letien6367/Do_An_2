<?php

namespace Tests\Feature;

use App\Support\TestDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DatabaseSetupTest extends TestCase
{
    public function test_mysql_database_has_twenty_tables_and_initial_tiers(): void
    {
        $info = DB::selectOne('SELECT DATABASE() AS db, @@session.time_zone AS tz, @@character_set_connection AS charset');
        $this->assertSame(config('database.connections.mysql_test.database'), $info->db);
        $this->assertSame('+00:00', $info->tz);
        $this->assertSame('utf8mb4', $info->charset);
        $count = DB::selectOne('SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->n;
        $this->assertSame(20, (int) $count);
        $this->assertSame(10, (int) DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('so_dem_toi_thieu'));
        $this->assertEquals(5, DB::table('hang_thanh_vien')->where('ma', 'VIP')->value('phan_tram_giam'));
        $this->assertSame(0, (int) DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('so_dem_toi_thieu'));
    }

    public function test_rerun_preserves_customer_and_vietnamese_text(): void
    {
        DB::beginTransaction();
        try {
            $id = DB::table('khach_hang')->insertGetId([
                'ten' => 'Nguyễn Ánh 🌿',
                'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id'),
            ]);
            $before = DB::table('hang_thanh_vien')->count();
            $this->artisan('hotel:database', ['--testing' => true])->assertSuccessful();
            $this->assertSame('Nguyễn Ánh 🌿', DB::table('khach_hang')->where('id', $id)->value('ten'));
            $this->assertSame($before, DB::table('hang_thanh_vien')->count());
        } finally {
            DB::rollBack();
        }
    }

    public function test_partial_schema_is_rejected_without_removing_data(): void
    {
        DB::statement('CREATE TABLE t02_partial_check (id INT PRIMARY KEY)');
        try {
            DB::table('t02_partial_check')->insert(['id' => 1]);
            $this->artisan('hotel:database', ['--testing' => true])->assertFailed();
            $this->assertSame(1, DB::table('t02_partial_check')->count());
        } finally {
            DB::statement('DROP TABLE t02_partial_check');
        }
    }

    public function test_room_type_json_rules_apply_on_insert_and_update(): void
    {
        DB::beginTransaction();
        try {
            $room = [
                'ma' => 'T02-'.bin2hex(random_bytes(6)), 'ten' => 'Phòng thử',
                'so_khach_toi_da' => 2, 'gia_co_ban' => 100000,
                'tien_nghi' => '["Wi-Fi","Bồn tắm"]',
            ];
            $id = DB::table('loai_phong')->insertGetId($room);
            foreach ([
                ['tien_nghi', '["Wi-Fi","Wi-Fi"]'],
                ['danh_sach_anh', '{}'],
                ['danh_sach_anh', '[1]'],
                ['danh_sach_anh', '[""]'],
                ['danh_sach_anh', json_encode([str_repeat('a', 501)])],
            ] as [$column, $invalid]) {
                try {
                    DB::table('loai_phong')->where('id', $id)->update([$column => $invalid]);
                    $this->fail("Database đã chấp nhận $column sai định dạng.");
                } catch (QueryException $e) {
                    $this->assertContains((int) $e->errorInfo[1], [1644, 3819]);
                }
            }
            $room['ma'] .= '-2';
            $room['tien_nghi'] = '[null]';
            try {
                DB::table('loai_phong')->insert($room);
                $this->fail('Database đã chấp nhận tiện nghi null.');
            } catch (QueryException $e) {
                $this->assertContains((int) $e->errorInfo[1], [1644, 3819]);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_guard_and_initializer_reject_development_database_as_test(): void
    {
        config(['database.connections.mysql_test.database' => config('database.connections.mysql.database')]);
        $this->artisan('hotel:database', ['--testing' => true])->assertFailed();
        $this->expectException(RuntimeException::class);
        TestDatabase::assertSafe();
    }
}
