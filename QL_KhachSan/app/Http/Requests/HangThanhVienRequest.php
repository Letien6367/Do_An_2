<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HangThanhVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quan_ly_hang_thanh_vien') ?? false;
    }

    public function rules(): array
    {
        return [
            'thuong_so_dem_toi_thieu' => ['required', 'integer', 'in:0'],
            'thuong_phan_tram_giam' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'vip_so_dem_toi_thieu' => ['required', 'integer', 'between:1,4294967295'],
            'vip_phan_tram_giam' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập trường này.',
            '*.numeric' => 'Nhập tỷ lệ giảm dạng số.',
            '*.decimal' => 'Tỷ lệ giảm tối đa hai chữ số thập phân.',
            '*.integer' => 'Số đêm phải là số nguyên.',
            'thuong_so_dem_toi_thieu.in' => 'Hạng Thường phải bắt đầu từ 0 đêm.',
            'vip_so_dem_toi_thieu.between' => 'Ngưỡng VIP phải từ 1 đến 4.294.967.295 đêm và cao hơn hạng Thường.',
            'thuong_phan_tram_giam.between' => 'Tỷ lệ giảm phải từ 0 đến 100%.',
            'vip_phan_tram_giam.between' => 'Tỷ lệ giảm phải từ 0 đến 100%.',
        ];
    }
}
