<?php

namespace App\Services;

use App\Models\KhuyenMai;
use App\Models\LoaiPhong;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BaoGiaPhong
{
    public function tinh(array $input, ?User $user = null, ?int $customerId = null): array
    {
        $data = Validator::make($input, [
            'phong' => ['required', 'array', 'list', 'min:1'],
            'phong.*.loai_phong_id' => ['required', 'integer'],
            'phong.*.ngay_nhan' => ['required', 'date_format:Y-m-d'],
            'phong.*.ngay_tra' => ['required', 'date_format:Y-m-d', 'after:phong.*.ngay_nhan'],
            'phong.*.so_luong' => ['required', 'integer', 'between:1,65535'],
            'phong.*.so_khach' => ['required', 'integer', 'between:1,65535'],
            'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
        ], ['*.after' => 'Ngày trả phải sau ngày nhận.', '*.required' => 'Vui lòng nhập đủ thông tin phòng.'])->validate();
        foreach ($data['phong'] as $index => $line) {
            if (CarbonImmutable::parse($line['ngay_nhan'])->diffInDays(CarbonImmutable::parse($line['ngay_tra'])) > 365) {
                throw ValidationException::withMessages(["phong.$index.ngay_tra" => 'Kỳ nghỉ tối đa 365 đêm.']);
            }
        }
        $tier = DB::table('hang_thanh_vien')->where('ma', 'THUONG')->first();
        if ($customerId !== null) {
            $tier = DB::table('khach_hang as k')->join('hang_thanh_vien as h', 'h.id', '=', 'k.hang_thanh_vien_id')
                ->where('k.id', $customerId)->select('h.*')->first() ?? $tier;
        } elseif ($user?->dang_hoat_dong && $user->vai_tro === 'khach_hang') {
            $tier = DB::table('khach_hang as k')->join('hang_thanh_vien as h', 'h.id', '=', 'k.hang_thanh_vien_id')
                ->where('k.nguoi_dung_id', $user->id)->select('h.*')->first() ?? $tier;
        }
        $tierRate = (int) round((float) ($tier->phan_tram_giam ?? 0) * 100);
        $coupon = null;
        if (! empty($data['ma_khuyen_mai'])) {
            $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
            $coupon = KhuyenMai::where('ma', mb_strtoupper(trim($data['ma_khuyen_mai'])))->where('dang_hoat_dong', true)
                ->where('ngay_bat_dau', '<=', $today)->where('ngay_ket_thuc', '>=', $today)->first();
            if (! $coupon) {
                throw ValidationException::withMessages(['ma_khuyen_mai' => 'Mã không tồn tại, chưa hiệu lực hoặc đã hết hạn.']);
            }
            $used = PhieuDatHieuLuc::loc(DB::table('phieu_dat_phong as p')->where('p.khuyen_mai_id', $coupon->id))->count();
            if ($coupon->so_luot_dung_toi_da !== null && $used >= $coupon->so_luot_dung_toi_da) {
                throw ValidationException::withMessages(['ma_khuyen_mai' => 'Mã đã hết lượt sử dụng.']);
            }
        }
        $couponRate = (int) round((float) ($coupon?->phan_tram_giam ?? 0) * 100);
        $result = ['ma_hang' => $tier->ma ?? 'THUONG', 'phan_tram_hang' => $tierRate / 100,
            'khuyen_mai_id' => $coupon?->id, 'phan_tram_khuyen_mai' => $couponRate / 100,
            'phong' => [], 'gia_goc' => 0, 'giam_hang' => 0, 'giam_ma' => 0, 'tong_tien' => 0];
        foreach ($data['phong'] as $index => $line) {
            $type = LoaiPhong::where('dang_hoat_dong', true)->find($line['loai_phong_id']);
            if (! $type || $line['so_khach'] > $type->so_khach_toi_da) {
                throw ValidationException::withMessages(["phong.$index.so_khach" => 'Loại phòng ngừng bán hoặc số khách mỗi phòng vượt sức chứa.']);
            }
            $start = CarbonImmutable::parse($line['ngay_nhan']);
            $end = CarbonImmutable::parse($line['ngay_tra']);
            $prices = DB::table('gia_phong_theo_ngay')->where('loai_phong_id', $type->id)
                ->where('ngay_luu_tru', '>=', $line['ngay_nhan'])->where('ngay_luu_tru', '<', $line['ngay_tra'])->pluck('don_gia', 'ngay_luu_tru');
            $nights = [];
            for ($day = $start; $day->lt($end); $day = $day->addDay()) {
                $date = $day->toDateString();
                $base = (int) ($prices[$date] ?? $type->gia_co_ban);
                $tierDiscount = intdiv($base * $tierRate + 5000, 10000);
                $couponDiscount = intdiv(($base - $tierDiscount) * $couponRate + 5000, 10000);
                $night = ['ngay' => $date, 'gia_goc' => $base, 'giam_hang' => $tierDiscount,
                    'giam_ma' => $couponDiscount, 'tong_tien' => $base - $tierDiscount - $couponDiscount];
                foreach (['gia_goc', 'giam_hang', 'giam_ma', 'tong_tien'] as $key) {
                    if ($night[$key] > intdiv(PHP_INT_MAX - $result[$key], $line['so_luong'])) {
                        throw ValidationException::withMessages(['phong' => 'Tổng giá vượt giới hạn xử lý.']);
                    }
                    $result[$key] += $night[$key] * $line['so_luong'];
                }
                $nights[] = $night;
            }
            $result['phong'][] = [...$line, 'ten' => $type->ten, 'dem' => $nights];
        }

        return $result;
    }
}
