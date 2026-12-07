<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class XoaDanhMuc
{
    public function lyDo(string $table, object $row): ?string
    {
        $references = match ($table) {
            'loai_phong' => [['phong', 'loai_phong_id'], ['gia_phong_theo_ngay', 'loai_phong_id'], ['chi_tiet_dat_phong', 'loai_phong_id']],
            'phong' => [['dem_luu_tru', 'phong_duoc_xep_id'], ['cong_viec_phong', 'phong_id']],
            'khuyen_mai' => [['phieu_dat_phong', 'khuyen_mai_id']],
            'khach_hang' => [['phieu_dat_phong', 'khach_hang_id']],
        };
        if ($table === 'khach_hang' && $row->nguoi_dung_id !== null) {
            return 'Hồ sơ đã liên kết tài khoản.';
        }
        foreach ($references as [$related, $column]) {
            if (DB::table($related)->where($column, $row->id)->exists()) {
                return match ($table) {
                    'loai_phong' => 'Loại phòng đã có phòng, giá riêng hoặc lịch sử đặt. Bạn có thể ngừng bán.',
                    'phong' => 'Phòng đã có lịch sử xếp khách hoặc công việc. Bạn có thể ngừng phục vụ.',
                    'khuyen_mai' => 'Mã đã được dùng trong phiếu đặt. Bạn có thể tắt mã.',
                    'khach_hang' => 'Khách đã có lịch sử đặt phòng.',
                };
            }
        }

        return null;
    }

    public function xoa(string $table, int $id, int $actor): void
    {
        DB::transaction(function () use ($table, $id, $actor) {
            $row = DB::table($table)->where('id', $id)->lockForUpdate()->first();
            if (! $row) {
                return;
            }
            if ($reason = $this->lyDo($table, $row)) {
                throw ValidationException::withMessages(['xoa' => $reason]);
            }
            DB::table($table)->where('id', $id)->delete();
            app(NhatKyThaoTac::class)->ghi('xoa_'.$table, $table, $id, $actor, (array) $row, []);
        }, 3);
    }

    public function goGia(int $typeId, string $date, int $actor): void
    {
        DB::transaction(function () use ($typeId, $date, $actor) {
            DB::table('loai_phong')->where('id', $typeId)->lockForUpdate()->firstOrFail();
            $query = DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $typeId)->where('ngay_luu_tru', $date);
            $row = $query->first();
            if (! $row) {
                return;
            }
            $query->delete();
            app(NhatKyThaoTac::class)->ghi('go_gia_rieng', 'loai_phong', $typeId, $actor, (array) $row, []);
        }, 3);
    }
}
