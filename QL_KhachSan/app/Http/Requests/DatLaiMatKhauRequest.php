<?php

namespace App\Http\Requests;

use App\Rules\DoDaiMatKhau;
use Illuminate\Foundation\Http\FormRequest;

class DatLaiMatKhauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', new DoDaiMatKhau],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.string' => 'Mật khẩu phải là chuỗi ký tự.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu tối đa 72 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
        ];
    }
}
