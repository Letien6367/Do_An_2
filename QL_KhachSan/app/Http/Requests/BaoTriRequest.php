<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BaoTriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quan_ly_phong') ?? false;
    }

    public function rules(): array
    {
        return [
            'bao_hong_id' => ['nullable', 'integer', 'min:1'],
            'ngay_bat_dau' => ['required', 'date_format:Y-m-d'],
            'ngay_ket_thuc' => ['required', 'date_format:Y-m-d', 'after:ngay_bat_dau'],
            'ghi_chu' => ['required', 'string', 'max:10000'],
            'trang_thai' => ['required', Rule::in(['cho_thuc_hien', 'dang_thuc_hien', 'da_hoan_tat', 'da_huy'])],
        ];
    }

    public function messages(): array
    {
        return ['*.required' => 'Vui lòng nhập trường này.', '*.date_format' => 'Ngày không hợp lệ.',
            'ngay_ket_thuc.after' => 'Ngày hoàn tất dự kiến phải sau ngày bắt đầu.',
            'nguoi_duoc_giao_id.exists' => 'Chọn nhân viên đang hoạt động.',
            'ghi_chu.max' => 'Lý do tối đa 10.000 ký tự.'];
    }
}
