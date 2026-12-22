<?php

namespace App\Http\Requests;

use App\Rules\DoDaiMatKhau;
use Illuminate\Foundation\Http\FormRequest;

class DoiMatKhauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', new DoDaiMatKhau],
            'password' => ['required', 'string', 'min:8', 'max:72', new DoDaiMatKhau, 'different:current_password'],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới cần ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu mới tối đa 72 ký tự.',
            'password.different' => 'Vui lòng chọn mật khẩu mới khác mật khẩu hiện tại.',
            'password_confirmation.required' => 'Vui lòng nhập lại mật khẩu mới.',
            'password_confirmation.same' => 'Mật khẩu nhập lại chưa khớp với mật khẩu mới.',
            'string' => 'Mật khẩu phải là chuỗi ký tự.',
        ];
    }
}
