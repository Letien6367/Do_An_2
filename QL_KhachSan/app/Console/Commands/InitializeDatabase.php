<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class InitializeDatabase extends Command
{
    protected $signature = 'hotel:database {--testing : Khởi tạo kết nối mysql_test}';

    protected $description = 'Khởi tạo database khách sạn trống từ SQL hoặc kiểm tra cấu trúc đã có';

    public function handle(): int
    {
        $name = $this->option('testing') ? 'mysql_test' : 'mysql';
        $settings = config("database.connections.$name");
        $database = $settings['database'];

        if (! is_string($database) || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $database)
            || ! empty($settings['url'])
            || ($this->option('testing') && (
                ! str_ends_with(strtolower($database), '_test')
                || strcasecmp($database, config('database.connections.mysql.database')) === 0
            ))) {
            $this->error('Tên database không hợp lệ hoặc database test trùng database phát triển.');

            return self::FAILURE;
        }

        $connection = null;
        $lock = 'hotel-init-'.substr(hash('sha256', $database), 0, 40);
        $locked = false;

        try {
            $server = DB::build(array_replace($settings, ['database' => null]));
            $version = $server->selectOne('SELECT VERSION() AS version')->version;
            $maria = stripos($version, 'mariadb') !== false;
            if (version_compare(explode('-', $version)[0], $maria ? '10.4.0' : '8.0.17', '<')) {
                throw new RuntimeException('Yêu cầu MySQL từ 8.0.17 hoặc MariaDB từ 10.4.');
            }

            $server->statement("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $connection = DB::connection($name);
            $locked = (int) $connection->selectOne('SELECT GET_LOCK(?, 10) AS acquired', [$lock])->acquired === 1;
            if (! $locked) {
                throw new RuntimeException('Một tiến trình khác đang khởi tạo database. Hãy thử lại.');
            }

            $source = str_replace("\r\n", "\n", file_get_contents(database_path('hotel_booking.sql')));
            [$sql, $routines] = explode("DELIMITER \$\$\n", $source, 2);
            preg_match_all('/CREATE TABLE ([a-z_]+) \(/', $sql, $matches);
            $expected = $matches[1];
            $tables = array_map(fn ($row) => $row->name, $connection->select(
                'SELECT TABLE_NAME AS name FROM information_schema.tables WHERE table_schema = DATABASE()'
            ));

            if ($tables === []) {
                $connection->unprepared($sql);
                if ($maria) {
                    $statements = explode('$$', trim(str_replace('DELIMITER ;', '', $routines)));
                    foreach (array_filter(array_map('trim', $statements)) as $statement) {
                        $connection->unprepared($statement);
                    }
                }
            } elseif (array_diff($expected, $tables) !== [] || array_diff($tables, $expected) !== []) {
                throw new RuntimeException('Database đã có cấu trúc khác hoặc nhập dở. Hãy kiểm tra và sao lưu trước khi xử lý.');
            }

            // Kiểm tra cột để tránh coi một bảng cùng tên nhưng khác cấu trúc là đã sẵn sàng.
            preg_match_all('/CREATE TABLE ([a-z_]+) \((.*?)\) ENGINE=/s', $sql, $definitions, PREG_SET_ORDER);
            foreach ($definitions as $definition) {
                preg_match_all('/^    ([a-z_]+) (?:BIGINT|VARCHAR|INT|SMALLINT|TINYINT|DECIMAL|ENUM|BOOLEAN|TIMESTAMP|DATETIME|DATE|TEXT|JSON)\b/m', $definition[2], $columns);
                $actual = array_map(fn ($row) => $row->name, $connection->select(
                    'SELECT COLUMN_NAME AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?',
                    [$definition[1]]
                ));
                if (array_diff($columns[1], $actual) !== [] || array_diff($actual, $columns[1]) !== []) {
                    throw new RuntimeException('Các cột không khớp SQL ở bảng '.$definition[1]);
                }
            }

            if ($maria) {
                preg_match_all('/CREATE TRIGGER ([a-z_]+)/', $routines, $names);
                $triggers = $connection->table('information_schema.TRIGGERS')
                    ->where('TRIGGER_SCHEMA', $database)->pluck('TRIGGER_NAME')->all();
                $procedure = $connection->table('information_schema.ROUTINES')
                    ->where('ROUTINE_SCHEMA', $database)->where('ROUTINE_NAME', 'kiem_tra_danh_sach')->exists();
                if (! $procedure || array_diff($names[1], $triggers) !== []) {
                    throw new RuntimeException('Thiếu thủ tục hoặc trigger kiểm tra danh sách JSON.');
                }
            }

            $tiers = $connection->table('hang_thanh_vien')->pluck('ma')->all();
            if (array_diff(['THUONG', 'VIP'], $tiers) !== []) {
                throw new RuntimeException('Thiếu hạng THUONG hoặc VIP. Kiểm tra dữ liệu đã có.');
            }

            $this->info("$name → $database · $version · 20 bảng sẵn sàng.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            // Thông báo PDO có thể chứa thông tin kết nối, nên chỉ ghi SQLSTATE.
            $message = $exception instanceof \PDOException || $exception instanceof QueryException
                ? 'Không thể thao tác MySQL. Kiểm tra cấu hình, quyền kết nối và cấu trúc nhập dở.'
                : $exception->getMessage();
            $this->error($message);

            return self::FAILURE;
        } finally {
            if ($locked) {
                $connection->select('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
    }
}
