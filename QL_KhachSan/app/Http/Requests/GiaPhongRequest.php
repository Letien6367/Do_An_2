<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GiaPhongRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isMethod('get') && ! $this->has('preview')) {
            return [];
        }

        return [
            'loai_phong_id' => ['required', 'integer', 'exists:loai_phong,id'],
            'tu_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay', 'before_or_equal:9999-12-31'],
            'ngay_trong_tuan' => ['required', 'array', 'min:1', 'list'],
            'ngay_trong_tuan.*' => ['required', 'integer', 'between:0,6', 'distinct'],
            'don_gia' => ['required', 'integer', 'between:0,99999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập đầy đủ trường này.',
            '*.integer' => 'Vui lòng nhập số nguyên.',
            '*.date_format' => 'Ngày chưa đúng định dạng.',
            'loai_phong_id.exists' => 'Loại phòng không tồn tại.',
            'tu_ngay.after_or_equal' => 'Ngày bắt đầu phải từ năm 1000.',
            'den_ngay.after_or_equal' => 'Đến ngày phải bằng hoặc sau Từ ngày.',
            'den_ngay.before_or_equal' => 'Ngày kết thúc tối đa 31/12/9999.',
            'ngay_trong_tuan.array' => 'Chọn các ngày trong tuần.',
            'ngay_trong_tuan.min' => 'Chọn ít nhất một ngày trong tuần.',
            'ngay_trong_tuan.list' => 'Danh sách ngày không hợp lệ.',
            'ngay_trong_tuan.*.between' => 'Ngày trong tuần không hợp lệ.',
            'ngay_trong_tuan.*.distinct' => 'Ngày trong tuần bị trùng.',
            'don_gia.between' => 'Giá phải từ 0 đến 99.999.999.999.999 đồng.',
        ];
    }
}
