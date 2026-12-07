<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class LoaiPhongRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $data = [];
        // Inertia bỏ qua mảng rỗng khi chuyển FormData; vẫn cho phép lưu loại phòng không ảnh/tiện nghi.
        if (! $this->exists('danh_sach_anh')) {
            $data['danh_sach_anh'] = [];
        }
        if (! $this->exists('tien_nghi')) {
            $data['tien_nghi'] = [];
        }
        if (is_string($this->ma)) {
            $data['ma'] = mb_strtoupper(trim($this->ma));
        }
        if (is_array($this->tien_nghi)) {
            $data['tien_nghi'] = array_map(function ($value) {
                if (! is_string($value)) {
                    return $value;
                }
                $value = mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));

                return match ($value) {
                    'wifi', 'wi-fi', 'wi fi' => 'Wi-Fi',
                    'điều hoà', 'điều hòa' => 'Điều hòa',
                    default => mb_strtoupper(mb_substr($value, 0, 1)).mb_substr($value, 1),
                };
            }, $this->tien_nghi);
        }
        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'ma' => ['required', 'string', 'max:32', 'regex:/\A[A-Z0-9_-]+\z/', Rule::unique('loai_phong')->ignore($this->route('loaiPhong'))],
            'ten' => ['required', 'string', 'max:120'],
            'mo_ta' => ['nullable', 'string', 'max:10000'],
            'so_khach_toi_da' => ['required', 'integer', 'between:1,65535'],
            'gia_co_ban' => ['required', 'integer', 'between:0,99999999999999'],
            'dang_hoat_dong' => ['required', 'boolean'],
            'danh_sach_anh' => ['present', 'array', 'list', 'max:12'],
            'danh_sach_anh.*' => ['required', function ($attribute, $value, $fail) {
                if ($value instanceof UploadedFile) {
                    if (! $value->isValid() || ! in_array($value->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)
                        || $value->getSize() > 5 * 1024 * 1024) {
                        $fail('Chỉ chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB.');
                    }

                    return;
                }
                if (! is_string($value) || mb_strlen($value) > 500
                    || (! preg_match('~^https?://[^\s]+$~i', $value)
                        && ! preg_match('~^/storage/loai-phong/[A-Za-z0-9._-]+$~', $value))) {
                    $fail('Ảnh cũ phải có đường dẫn hợp lệ.');
                }
            }],
            'tien_nghi' => ['present', 'array', 'list'],
            'tien_nghi.*' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập đầy đủ trường này.',
            '*.string' => 'Vui lòng nhập chuỗi ký tự.',
            '*.max' => 'Giá trị vượt giới hạn cho phép.',
            '*.array' => 'Dữ liệu phải là danh sách.',
            '*.list' => 'Thứ tự danh sách không hợp lệ.',
            '*.present' => 'Thiếu danh sách dữ liệu.',
            '*.integer' => 'Vui lòng nhập số nguyên.',
            'ma.regex' => 'Mã gồm chữ A–Z, số, gạch ngang hoặc gạch dưới.',
            'ma.unique' => 'Mã loại phòng đã được sử dụng.',
            'so_khach_toi_da.between' => 'Sức chứa phải từ 1 đến 65535 khách.',
            'gia_co_ban.between' => 'Giá phải từ 0 đến 99.999.999.999.999 đồng.',
            'dang_hoat_dong.boolean' => 'Trạng thái không hợp lệ.',
            'danh_sach_anh.*.required' => 'Vui lòng chọn ảnh.',
            'danh_sach_anh.max' => 'Tối đa 12 ảnh cho một loại phòng.',
            'tien_nghi.*.distinct' => 'Tiện nghi bị trùng sau khi chuẩn hóa.',
            'tien_nghi.*.required' => 'Vui lòng nhập tên tiện nghi.',
            'tien_nghi.*.max' => 'Tên tiện nghi tối đa 100 ký tự.',
        ];
    }
}
