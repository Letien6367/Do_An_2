<?php

namespace App\Services;

use App\Models\LoaiPhong;
use Closure;
use Illuminate\Support\Facades\DB;
use LogicException;

class GiaoDichTonPhong
{
    public function chay(array $typeIds, Closure $work): mixed
    {
        if (DB::transactionLevel() > 0) {
            throw new LogicException('Giao dịch tồn phòng phải bắt đầu tại điểm vào chung để thiết lập READ COMMITTED.');
        }
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');

        return DB::transaction(function () use ($typeIds, $work) {
            $ids = array_values(array_unique(array_map('intval', $typeIds)));
            sort($ids);
            foreach ($ids as $id) {
                LoaiPhong::whereKey($id)->lockForUpdate()->firstOrFail();
            }

            return $work();
        });
    }
}
