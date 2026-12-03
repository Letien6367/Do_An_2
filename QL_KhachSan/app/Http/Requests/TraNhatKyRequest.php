<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TraNhatKyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ma_phieu' => ['nullable', 'string', 'max:32'],
            'hanh_dong' => ['nullable', 'string', 'max:80'],
            'loai_doi_tuong' => ['nullable', 'string', 'max:80'],
            'nguoi_thuc_hien_id' => ['nullable', 'integer', 'min:1'],
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($this->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.string' => 'Vui lòng nhập chuỗi ký tự.',
            '*.max' => 'Giá trị vượt giới hạn cho phép.',
            '*.integer' => 'Vui lòng nhập số nguyên.',
            '*.min' => 'Giá trị phải lớn hơn hoặc bằng 1.',
            '*.date_format' => 'Ngày chưa đúng định dạng.',
            'den_ngay.after_or_equal' => 'Đến ngày phải bằng hoặc sau Từ ngày.',
        ];
    }
}
