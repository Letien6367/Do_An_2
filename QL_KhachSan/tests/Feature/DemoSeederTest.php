<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['demo.password' => 'T03-test-only-password']);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_seed_is_repeatable_and_has_valid_links_without_operational_records(): void
    {
        $tables = DB::select('SELECT TABLE_NAME AS name FROM information_schema.tables WHERE table_schema = DATABASE()');
        $before = [];
        foreach ($tables as $table) {
            $before[$table->name] = DB::table($table->name)->count();
        }
        $this->artisan('db:seed')->assertSuccessful();
        $snapshots = [];
        foreach ($tables as $table) {
            $snapshots[$table->name] = DB::table($table->name)->get()->toJson();
        }
        config(['demo.password' => 'different-on-second-run']);
        $this->artisan('db:seed')->assertSuccessful();
        foreach ($tables as $table) {
            $this->assertSame($snapshots[$table->name], DB::table($table->name)->get()->toJson(), $table->name);
        }
        foreach ([
            'phieu_dat_phong', 'chi_tiet_dat_phong', 'dem_luu_tru', 'yeu_cau_doi_huy',
            'cong_viec_phong', 'phieu_dich_vu', 'giao_dich_thanh_toan', 'hoa_don',
            'chi_tiet_hoa_don', 'nhat_ky_thao_tac',
        ] as $table) {
            $this->assertSame($before[$table], DB::table($table)->count());
        }
        $deluxe = DB::table('loai_phong')->where('ma', 'DELUXE')->first();
        $this->assertEquals(900000, $deluxe->gia_co_ban);
        $this->assertSame(2, DB::table('phong')->where('loai_phong_id', $deluxe->id)->where('dang_hoat_dong', true)->count());
        $this->assertEquals(1100000, DB::table('gia_phong_theo_ngay')
            ->where('loai_phong_id', $deluxe->id)->where('ngay_luu_tru', '2026-12-31')->value('don_gia'));
        foreach (['thuong' => 'THUONG', 'vip' => 'VIP'] as $login => $tier) {
            $user = DB::table('nguoi_dung')->where('email', $login.'@demo.example')->first();
            $this->assertSame('khach_hang', $user->vai_tro);
            $this->assertTrue(Hash::check('T03-test-only-password', $user->password));
            $profile = DB::table('khach_hang')->where('nguoi_dung_id', $user->id)->first();
            $this->assertSame($user->email, $profile->email);
            $this->assertSame($tier, DB::table('hang_thanh_vien')->where('id', $profile->hang_thanh_vien_id)->value('ma'));
        }
        foreach (['letan1' => 'le_tan', 'letan2' => 'le_tan', 'quantri' => 'quan_tri_vien'] as $login => $role) {
            $user = DB::table('nguoi_dung')->where('email', $login.'@demo.example')->first();
            $this->assertSame($role, $user->vai_tro);
            $this->assertTrue(Hash::check('T03-test-only-password', $user->password));
        }
    }

    public function test_conflict_rolls_back_seed_and_preserves_existing_account(): void
    {
        $id = DB::table('nguoi_dung')->insertGetId([
            'ten' => 'Tài khoản hiện có', 'email' => 'quantri@demo.example',
            'password' => Hash::make('existing-password'), 'vai_tro' => 'khach_hang',
        ]);
        $before = DB::table('loai_phong')->count();
        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->fail('Seeder phải báo xung đột.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('xung đột', $e->getMessage());
        }
        $this->assertSame($before, DB::table('loai_phong')->count());
        $this->assertSame('Tài khoản hiện có', DB::table('nguoi_dung')->where('id', $id)->value('ten'));
        $this->assertSame('khach_hang', DB::table('nguoi_dung')->where('id', $id)->value('vai_tro'));
    }

    public function test_missing_demo_password_is_rejected_before_writing(): void
    {
        config(['demo.password' => null]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DEMO_PASSWORD');
        $this->app->make(DatabaseSeeder::class)->run();
    }

    public function test_production_environment_is_rejected(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('local và testing');
        $this->app->make(DatabaseSeeder::class)->run();
    }
}
