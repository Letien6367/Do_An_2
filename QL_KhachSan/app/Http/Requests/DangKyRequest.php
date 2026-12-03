<?php

namespace App\Http\Requests;

use App\Rules\DoDaiMatKhau;
use Illuminate\Foundation\Http\FormRequest;

class DangKyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ten' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:nguoi_dung,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', new DoDaiMatKhau],
        ];
    }

    public function messages(): array
    {
        return [
            'ten.required' => 'Vui lòng nhập họ tên.',
            'ten.string' => 'Họ tên phải là chuỗi ký tự.',
            'ten.max' => 'Họ tên tối đa 150 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.string' => 'Email phải là chuỗi ký tự.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.max' => 'Email tối đa 254 ký tự.',
            'email.unique' => 'Email đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.string' => 'Mật khẩu phải là chuỗi ký tự.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu tối đa 72 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
        ];
    }
}
