<?php

namespace App\Services;

use App\Models\LoaiPhong;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TimPhong
{
    public function boLoc(array $input): array
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $data = Validator::make($input, [
            'ngay_nhan' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'ngay_tra' => ['required', 'date_format:Y-m-d', 'after:ngay_nhan'],
            'so_phong' => ['required', 'integer', 'between:1,20'],
            'so_khach' => ['required', 'integer', 'between:1,100'],
            'gia_tu' => ['nullable', 'integer', 'min:0', 'max:99999999999999'],
            'gia_den' => ['nullable', 'integer', 'min:0', 'max:99999999999999'],
            'tien_nghi' => ['sometimes', 'array', 'max:20'],
            'tien_nghi.*' => ['string', 'max:100', 'distinct'],
            'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
        ], ['ngay_tra.after' => 'Ngày trả phải sau ngày nhận.'])->validate();
        if (isset($data['gia_tu'], $data['gia_den']) && (int) $data['gia_den'] < (int) $data['gia_tu']) {
            throw ValidationException::withMessages(['gia_den' => 'Giá tối đa phải bằng hoặc lớn hơn giá tối thiểu.']);
        }
        if (CarbonImmutable::parse($data['ngay_nhan'])->diffInDays(CarbonImmutable::parse($data['ngay_tra'])) > 365) {
            throw ValidationException::withMessages(['ngay_tra' => 'Kỳ nghỉ tối đa 365 đêm.']);
        }

        return [
            ...$data,
            'so_phong' => (int) $data['so_phong'],
            'so_khach' => (int) $data['so_khach'],
            'tien_nghi' => $data['tien_nghi'] ?? [],
        ];
    }

    public function ketQua(LoaiPhong $type, array $filter, BaoGiaPhong $prices, TonPhong $stock, $user): ?array
    {
        if (! $type->dang_hoat_dong || $filter['so_khach'] > $type->so_khach_toi_da) {
            return null;
        }
        foreach ($filter['tien_nghi'] as $amenity) {
            if (! in_array($amenity, $type->tien_nghi ?? [], true)) {
                return null;
            }
        }
        $available = $stock->doc($type->id, $filter['ngay_nhan'], $filter['ngay_tra']);
        $quote = $prices->tinh(['phong' => [[
            'loai_phong_id' => $type->id, 'ngay_nhan' => $filter['ngay_nhan'], 'ngay_tra' => $filter['ngay_tra'],
            'so_luong' => $filter['so_phong'], 'so_khach' => $filter['so_khach'],
        ]], 'ma_khuyen_mai' => $filter['ma_khuyen_mai'] ?? null], $user);
        $total = $quote['tong_tien'];
        if (($filter['gia_tu'] ?? null) !== null && $total < (int) $filter['gia_tu']) {
            return null;
        }
        if (($filter['gia_den'] ?? null) !== null && $total > (int) $filter['gia_den']) {
            return null;
        }

        return ['loai_phong' => $type, 'con_ca_ky' => $available['con_ca_ky'],
            'du_cho' => $available['con_ca_ky'] >= $filter['so_phong'],
            'so_dem' => count($quote['phong'][0]['dem']), 'bao_gia' => $quote];
    }
}
