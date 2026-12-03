<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PhongRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quan_ly_phong') ?? false;
    }

    public function rules(): array
    {
        return [
            'so_phong' => ['required', 'string', 'max:20', Rule::unique('phong')->ignore($this->route('phong'))],
            'tang' => ['required', 'string', 'max:20'],
            'loai_phong_id' => ['required', 'integer', 'exists:loai_phong,id'],
            'dang_hoat_dong' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['*.required' => 'Vui lòng nhập trường này.', 'so_phong.unique' => 'Số phòng đã tồn tại.',
            '*.max' => 'Tối đa 20 ký tự.', 'loai_phong_id.exists' => 'Loại phòng không tồn tại.'];
    }
}
