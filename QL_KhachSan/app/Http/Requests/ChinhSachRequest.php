<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChinhSachRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ten' => ['required', 'string', 'max:100'],
            'dieu_khoan' => ['required', 'string', 'max:10000'],
            'so_gio_huy_mien_phi_truoc_khi_nhan' => ['required', 'integer', 'between:0,4294967295'],
            'phan_tram_phi_huy_muon' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập đầy đủ trường này.',
            '*.string' => 'Vui lòng nhập chuỗi ký tự.',
            '*.max' => 'Giá trị vượt giới hạn cho phép.',
            '*.integer' => 'Vui lòng nhập số nguyên.',
            '*.numeric' => 'Vui lòng nhập số hợp lệ.',
            '*.decimal' => 'Chỉ dùng tối đa hai chữ số thập phân.',
            'so_gio_huy_mien_phi_truoc_khi_nhan.between' => 'Số giờ phải từ 0 đến 4.294.967.295.',
            'phan_tram_phi_huy_muon.between' => 'Phí hủy phải từ 0 đến 100%.',
        ];
    }
}
