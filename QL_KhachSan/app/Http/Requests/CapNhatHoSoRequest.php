<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CapNhatHoSoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->vai_tro === 'khach_hang' && $this->user()->dang_hoat_dong;
    }

    public function rules(): array
    {
        return [
            'ten' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('nguoi_dung')->ignore($this->user()->id)],
            'so_dien_thoai' => ['nullable', 'string', 'max:32', 'regex:/\A(?=.*[0-9])[+0-9(). -]+\z/'],
            'current_password' => ['nullable', 'string'],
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
            'so_dien_thoai.string' => 'Số điện thoại chưa đúng định dạng.',
            'so_dien_thoai.regex' => 'Số điện thoại chưa đúng định dạng.',
            'so_dien_thoai.max' => 'Số điện thoại tối đa 32 ký tự.',
            'current_password.string' => 'Mật khẩu hiện tại chưa đúng định dạng.',
        ];
    }
}
