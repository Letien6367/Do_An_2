<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class HotelDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Dữ liệu demo chỉ dùng trong local và testing.');
        }

        $password = config('demo.password');
        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Điền DEMO_PASSWORD trong .env trước khi nạp dữ liệu mẫu.');
        }

        DB::transaction(function () use ($password) {
            // Khóa hai hạng theo cùng thứ tự để các lần seed đồng thời chờ nhau.
            $tiers = DB::table('hang_thanh_vien')->whereIn('ma', ['THUONG', 'VIP'])
                ->orderBy('id')->lockForUpdate()->pluck('id', 'ma');
            if ($tiers->count() !== 2) {
                throw new RuntimeException('Chạy hotel:database để khởi tạo hai hạng trước.');
            }

            $standard = $this->row('loai_phong', ['ma' => 'STANDARD'], [
                'ten' => 'Standard', 'mo_ta' => 'Phòng tiêu chuẩn dành cho hai khách.',
                'so_khach_toi_da' => 2, 'gia_co_ban' => 600000,
                'tien_nghi' => json_encode(['Wi-Fi', 'Điều hòa'], JSON_UNESCAPED_UNICODE),
                'dang_hoat_dong' => true,
            ]);
            $deluxe = $this->row('loai_phong', ['ma' => 'DELUXE'], [
                'ten' => 'Deluxe', 'mo_ta' => 'Phòng rộng dành cho ba khách, có bồn tắm.',
                'so_khach_toi_da' => 3, 'gia_co_ban' => 900000,
                'tien_nghi' => json_encode(['Wi-Fi', 'Điều hòa', 'Bồn tắm'], JSON_UNESCAPED_UNICODE),
                'dang_hoat_dong' => true,
            ]);
            foreach (['201' => $standard, '301' => $deluxe, '302' => $deluxe] as $number => $type) {
                $this->row('phong', ['so_phong' => (string) $number], [
                    'loai_phong_id' => $type, 'tang' => substr((string) $number, 0, 1),
                    'trang_thai_ve_sinh' => 'sach', 'dang_hoat_dong' => true,
                ]);
            }
            $this->row('gia_phong_theo_ngay', [
                'loai_phong_id' => $deluxe, 'ngay_luu_tru' => '2026-12-31',
            ], ['don_gia' => 1100000]);
            $this->row('chinh_sach_dat_phong', ['ten' => 'DEMO-2026 - Hủy trước 24 giờ'], [
                'dieu_khoan' => 'Hủy trước giờ nhận phòng ít nhất 24 giờ được miễn phí. Hủy muộn tính 50% tiền phòng sau giảm của các đêm bị hủy.',
                'so_gio_huy_mien_phi_truoc_khi_nhan' => 24,
                'phan_tram_phi_huy_muon' => '50.00', 'dang_hoat_dong' => true,
            ]);
            $this->row('khuyen_mai', ['ma' => 'DEMO10'], [
                'ngay_bat_dau' => '2026-01-01', 'ngay_ket_thuc' => '2026-12-31',
                'phan_tram_giam' => '10.00', 'so_luot_dung_toi_da' => 100,
                'dang_hoat_dong' => true,
            ]);
            foreach ([
                ['Ăn sáng (demo)', 'suất', 80000],
                ['Giặt ủi (demo)', 'kg', 40000],
            ] as [$name, $unit, $price]) {
                $this->row('dich_vu', ['ten' => $name], [
                    'don_vi_tinh' => $unit, 'don_gia' => $price, 'dang_hoat_dong' => true,
                ]);
            }

            foreach ([
                ['thuong', 'Khách Thường demo', 'khach_hang', 'THUONG'],
                ['vip', 'Khách VIP demo', 'khach_hang', 'VIP'],
                ['letan1', 'Lễ tân 1 demo', 'le_tan', null],
                ['letan2', 'Lễ tân 2 demo', 'le_tan', null],
                ['quantri', 'Quản trị viên demo', 'quan_tri_vien', null],
            ] as [$login, $name, $role, $tier]) {
                $email = $login.'@demo.example';
                $user = $this->row('nguoi_dung', ['email' => $email], [
                    'ten' => $name, 'vai_tro' => $role, 'dang_hoat_dong' => true,
                ], ['password' => Hash::make($password)]);
                if ($tier !== null) {
                    $this->row('khach_hang', ['nguoi_dung_id' => $user], [
                        'ten' => $name, 'email' => $email, 'hang_thanh_vien_id' => $tiers[$tier],
                    ]);
                }
            }
        });
    }

    private function row(string $table, array $key, array $values, array $onCreate = []): int
    {
        $existing = DB::table($table)->where($key)->first();
        if ($existing === null) {
            return DB::table($table)->insertGetId(array_merge($key, $values, $onCreate));
        }
        foreach ($values as $column => $value) {
            $actual = $existing->$column;
            if ($column === 'tien_nghi') {
                $actual = json_encode(json_decode($actual, true, 512, JSON_THROW_ON_ERROR), JSON_UNESCAPED_UNICODE);
            }
            if ((string) $actual !== (string) $value) {
                throw new RuntimeException("Dữ liệu mẫu xung đột tại $table.$column. Kiểm tra bản ghi hiện có trước khi chạy lại.");
            }
        }

        // Bảng giá theo ngày có khóa ghép và được tìm lại bằng $key.
        return (int) ($existing->id ?? 0);
    }
}
