<?php

namespace App\Console\Commands;

use App\Services\GiuChoCoHan;
use Illuminate\Console\Command;

class XuLyGiuChoQuaHan extends Command
{
    protected $signature = 'dat-phong:het-han';

    protected $description = 'Giải phóng phòng và lượt mã của phiếu chờ cọc quá hạn';

    public function handle(GiuChoCoHan $holds): int
    {
        $count = $holds->xuLyQuaHan();
        $this->info("Đã xử lý $count phiếu giữ chỗ quá hạn.");

        return self::SUCCESS;
    }
}
