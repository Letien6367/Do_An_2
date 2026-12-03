<?php

namespace App\Http\Requests;

use App\Rules\DoDaiMatKhau;
use Illuminate\Foundation\Http\FormRequest;

class DatLaiMatKhauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', new DoDaiMatKhau],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Liên kết thiếu địa chỉ email.',
            'email.string' => 'Liên kết có địa chỉ email không hợp lệ.',
            'email.email' => 'Liên kết có địa chỉ email không hợp lệ.',
            'email.max' => 'Liên kết có địa chỉ email không hợp lệ.',
            'token.required' => 'Liên kết đặt lại mật khẩu không hợp lệ.',
            'token.string' => 'Liên kết đặt lại mật khẩu không hợp lệ.',
            'token.size' => 'Liên kết đặt lại mật khẩu không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.string' => 'Mật khẩu phải là chuỗi ký tự.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu tối đa 72 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
        ];
    }
}
