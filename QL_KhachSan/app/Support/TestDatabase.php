<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class TestDatabase
{
    public static function assertSafe(): void
    {
        $test = config('database.connections.mysql_test');
        $development = config('database.connections.mysql.database');

        if (config('database.default') !== 'mysql_test'
            || ! is_string($test['database'])
            || ! str_ends_with(strtolower($test['database']), '_test')
            || strcasecmp($test['database'], $development) === 0
            || ! empty($test['url'])) {
            throw new RuntimeException('Test yêu cầu kết nối mysql_test và database riêng có hậu tố _test.');
        }

        $actual = DB::connection('mysql_test')->selectOne('SELECT DATABASE() AS db')->db;
        if ($actual !== $test['database']) {
            throw new RuntimeException('Database thực tế khác cấu hình test.');
        }
    }
}
