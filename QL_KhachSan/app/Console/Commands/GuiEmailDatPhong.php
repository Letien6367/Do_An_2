<?php

namespace App\Console\Commands;

use App\Services\EmailDatPhong;
use Illuminate\Console\Command;

class GuiEmailDatPhong extends Command
{
    protected $signature = 'dat-phong:gui-email';

    protected $description = 'Gửi hoặc thử lại email đặt phòng đã ghi bền trong nhật ký';

    public function handle(EmailDatPhong $email): int
    {
        $result = $email->guiDangCho();
        $this->info("Đã gửi {$result['da_gui']} email; lỗi {$result['loi']}.");

        return self::SUCCESS;
    }
}
