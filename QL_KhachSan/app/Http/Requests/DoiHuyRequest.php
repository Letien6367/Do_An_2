<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoiHuyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->vai_tro === 'khach_hang';
    }

    public function rules(): array
    {
        return [
            'loai' => ['required', Rule::in(['doi_ngay', 'huy'])],
            'chi_tiet_dat_phong_id' => ['nullable', 'integer', 'min:1'],
            'ngay_nhan_de_nghi' => ['required_if:loai,doi_ngay', 'nullable', 'date_format:Y-m-d'],
            'ngay_tra_de_nghi' => ['required_if:loai,doi_ngay', 'nullable', 'date_format:Y-m-d', 'after:ngay_nhan_de_nghi'],
            'ly_do' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập :attribute.', 'required_if' => 'Vui lòng nhập :attribute.',
            'after' => 'Ngày trả phải sau ngày nhận.', 'date_format' => ':attribute phải đúng định dạng ngày.',
            'min' => ':attribute quá ngắn hoặc không hợp lệ.', 'max' => ':attribute quá dài.',
            'in' => ':attribute không hợp lệ.'];
    }

    public function attributes(): array
    {
        return ['loai' => 'loại yêu cầu', 'ngay_nhan_de_nghi' => 'ngày nhận đề nghị',
            'ngay_tra_de_nghi' => 'ngày trả đề nghị', 'ly_do' => 'lý do', 'chi_tiet_dat_phong_id' => 'phòng'];
    }
}
