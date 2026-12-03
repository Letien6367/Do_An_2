<?php

namespace App\Http\Requests;

use App\Rules\DoDaiMatKhau;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NhanVienRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ten' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('nguoi_dung')->ignore($this->route('nhanVien'))],
            'vai_tro' => ['required', Rule::in(['le_tan', 'quan_tri_vien'])],
            'dang_hoat_dong' => ['required', 'boolean'],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:8', 'max:72', 'confirmed', new DoDaiMatKhau],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập đầy đủ trường này.',
            '*.string' => 'Vui lòng nhập chuỗi ký tự.',
            '*.max' => 'Giá trị vượt giới hạn cho phép.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email đã được sử dụng.',
            'vai_tro.in' => 'Chọn vai trò lễ tân hoặc quản trị viên.',
            'dang_hoat_dong.boolean' => 'Trạng thái không hợp lệ.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
        ];
    }
}
