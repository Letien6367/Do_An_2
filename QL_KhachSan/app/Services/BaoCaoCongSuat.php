<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BaoCaoCongSuat
{
    private function lichSu(string $object, array $actions): array
    {
        return DB::table('nhat_ky_thao_tac')->where('loai_doi_tuong', $object)
            ->whereIn('hanh_dong', $actions)->orderBy('thoi_diem_tao')->orderBy('id')->get()
            ->groupBy('doi_tuong_id')->map(fn ($rows) => $rows->map(function ($row) {
                $change = json_decode($row->noi_dung_thay_doi, true);

                return ['time' => $row->thoi_diem_tao, 'before' => $change['truoc'] ?? [], 'after' => $change['sau'] ?? []];
            })->all())->all();
    }

    private function taiThoiDiem(array $current, array $events, string $cutoff): array
    {
        $result = [];
        foreach (array_unique([...array_keys($current), ...array_keys($events)]) as $id) {
            $changes = $events[$id] ?? [];
            $state = $changes ? $changes[0]['before'] : ($current[$id] ?? []);
            foreach ($changes as $change) {
                if ($change['time'] > $cutoff) {
                    break;
                }
                $state = $change['after'];
            }
            if ($state) {
                $result[$id] = $state;
            }
        }

        return $result;
    }

    public function tinh(string $start, string $end): array
    {
        $rooms = DB::table('phong')->get()->keyBy('id')->map(fn ($row) => (array) $row)->all();
        $jobs = DB::table('cong_viec_phong')->where('loai', 'bao_tri')->get()->keyBy('id')
            ->map(fn ($row) => (array) $row)->all();
        $roomEvents = $this->lichSu('phong', ['tao_phong', 'cap_nhat_phong', 'xoa_phong']);
        $jobEvents = $this->lichSu('cong_viec_phong', ['luu_bao_tri']);
        $occupied = DB::table('dem_luu_tru')->whereBetween('ngay_luu_tru', [$start, $end])
            ->where('trang_thai', 'da_o')->selectRaw('ngay_luu_tru, COUNT(*) as so_dem')
            ->groupBy('ngay_luu_tru')->pluck('so_dem', 'ngay_luu_tru');
        $capacity = 0;
        $used = 0;
        $daily = [];
        for ($day = CarbonImmutable::parse($start); $day->toDateString() <= $end; $day = $day->addDay()) {
            $date = $day->toDateString();
            $cutoff = CarbonImmutable::parse($date.' '.config('khach_san.gio_nhan_phong'), 'Asia/Ho_Chi_Minh')
                ->utc()->format('Y-m-d H:i:s');
            $activeRooms = $this->taiThoiDiem($rooms, $roomEvents, $cutoff);
            $activeJobs = $this->taiThoiDiem($jobs, $jobEvents, $cutoff);
            $sellable = 0;
            foreach ($activeRooms as $roomId => $room) {
                if (! ($room['dang_hoat_dong'] ?? false)) {
                    continue;
                }
                $blocked = false;
                foreach ($activeJobs as $job) {
                    if ((int) ($job['phong_id'] ?? 0) === (int) $roomId
                        && ($job['trang_thai'] ?? '') !== 'da_huy'
                        && ($job['ngay_bat_dau'] ?? '') <= $date
                        && (($job['trang_thai'] ?? '') === 'da_hoan_tat' && !empty($job['thoi_diem_hoan_tat'])
                            ? CarbonImmutable::parse($job['thoi_diem_hoan_tat'], 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toDateString() > $date
                            : (($job['ngay_ket_thuc'] ?? '') > $date || in_array($job['trang_thai'] ?? '', ['cho_thuc_hien', 'dang_thuc_hien'], true)))) {
                        $blocked = true;
                        break;
                    }
                }
                if (! $blocked) {
                    $sellable++;
                }
            }
            $stay = (int) ($occupied[$date] ?? 0);
            $capacity += $sellable;
            $used += $stay;
            $daily[] = ['ngay' => $date, 'phong_dem_mo_ban' => $sellable, 'phong_dem_da_o' => $stay];
        }

        return ['phong_dem_mo_ban' => $capacity, 'phong_dem_da_o' => $used,
            'ty_le' => $capacity > 0 ? round($used * 100 / $capacity, 1) : null,
            'theo_ngay' => $daily];
    }
}
