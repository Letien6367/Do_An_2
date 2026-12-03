<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KhuyenMaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quan_ly_khuyen_mai') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->ma)) {
            $this->merge(['ma' => mb_strtoupper(trim($this->ma))]);
        }
    }

    public function rules(): array
    {
        return [
            'ma' => ['required', 'string', 'max:50', 'regex:/\A[A-Z0-9_-]+\z/', Rule::unique('khuyen_mai')->ignore($this->route('khuyenMai'))],
            'ngay_bat_dau' => ['required', 'date_format:Y-m-d'],
            'ngay_ket_thuc' => ['required', 'date_format:Y-m-d', 'after_or_equal:ngay_bat_dau'],
            'phan_tram_giam' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            'so_luot_dung_toi_da' => ['nullable', 'integer', 'between:1,4294967295'],
            'dang_hoat_dong' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập trường này.',
            'ma.unique' => 'Mã khuyến mãi đã được sử dụng.',
            'ma.regex' => 'Mã gồm chữ A–Z, số, gạch ngang hoặc gạch dưới.',
            'ma.max' => 'Mã tối đa 50 ký tự.',
            '*.date_format' => 'Ngày không hợp lệ.',
            'ngay_ket_thuc.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
            'phan_tram_giam.numeric' => 'Nhập tỷ lệ giảm dạng số.',
            'phan_tram_giam.decimal' => 'Tỷ lệ giảm tối đa hai chữ số thập phân.',
            'phan_tram_giam.gt' => 'Tỷ lệ giảm phải lớn hơn 0%.',
            'phan_tram_giam.max' => 'Tỷ lệ giảm tối đa 100%.',
            'so_luot_dung_toi_da.integer' => 'Số lượt phải là số nguyên.',
            'so_luot_dung_toi_da.between' => 'Số lượt phải từ 1 đến 4.294.967.295.',
            'dang_hoat_dong.boolean' => 'Trạng thái không hợp lệ.',
        ];
    }
}
