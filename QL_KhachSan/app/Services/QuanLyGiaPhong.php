<?php

namespace App\Services;

use App\Models\LoaiPhong;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuanLyGiaPhong
{
    public function ngayApDung(array $data): array
    {
        $dates = [];
        $end = CarbonImmutable::parse($data['den_ngay']);
        $weekdays = array_map('intval', $data['ngay_trong_tuan']);
        for ($date = CarbonImmutable::parse($data['tu_ngay']); $date->lte($end); $date = $date->addDay()) {
            if (in_array($date->dayOfWeek, $weekdays, true)) {
                $dates[] = $date->toDateString();
            }
        }
        if ($dates === []) {
            throw ValidationException::withMessages(['ngay_trong_tuan' => 'Khoảng ngày này không có ngày trong tuần đã chọn.']);
        }

        return $dates;
    }

    public function apDung(int $actorId, array $data): int
    {
        $dates = $this->ngayApDung($data);

        return DB::transaction(function () use ($actorId, $data, $dates) {
            $type = LoaiPhong::lockForUpdate()->findOrFail($data['loai_phong_id']);
            $before = DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $type->id)
                ->whereIn('ngay_luu_tru', $dates)->orderBy('ngay_luu_tru')->get(['ngay_luu_tru', 'don_gia'])
                ->map(fn ($row) => (array) $row)->all();
            $rows = array_map(fn ($date) => [
                'loai_phong_id' => $type->id, 'ngay_luu_tru' => $date, 'don_gia' => $data['don_gia'],
            ], $dates);
            foreach (array_chunk($rows, 500) as $batch) {
                DB::table('gia_phong_theo_ngay')->upsert($batch, ['loai_phong_id', 'ngay_luu_tru'], ['don_gia']);
            }
            app(NhatKyThaoTac::class)->ghi('ap_gia_theo_ngay', 'loai_phong', $type->id, $actorId,
                ['gia_theo_ngay' => $before], ['gia_theo_ngay' => $rows]);

            return count($dates);
        });
    }
}
