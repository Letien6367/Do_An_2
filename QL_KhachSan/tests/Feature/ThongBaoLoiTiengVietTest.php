<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ThongBaoLoiTiengVietTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_customer_and_invalid_booking_filters_show_vietnamese_messages(): void
    {
        $staff = User::factory()->create(['vai_tro' => 'le_tan']);
        $this->actingAs($staff)->get('/le-tan/dat-phong')->assertSessionHasErrors([
            'khach_hang_id' => 'Vui lòng nhập khách hàng.',
        ]);
        $this->get('/le-tan/don-dat-phong?tim[]=a&ngay_nhan=khong-phai-ngay')->assertSessionHasErrors([
            'tim' => 'từ khóa tìm kiếm phải là chuỗi ký tự.',
            'ngay_nhan' => 'ngày nhận phòng chưa đúng định dạng ngày Y-m-d.',
        ]);
    }

    public function test_common_rules_do_not_expose_translation_keys(): void
    {
        $errors = validator(['ten' => 'a', 'email' => 'sai', 'so_luong' => 0], [
            'ten' => 'min:2', 'email' => 'email', 'so_luong' => 'numeric|between:1,5',
            'phuong_thuc' => 'required',
        ])->errors();

        $this->assertSame('tên phải dài ít nhất 2 ký tự.', $errors->first('ten'));
        $this->assertSame('email phải là địa chỉ email hợp lệ.', $errors->first('email'));
        $this->assertSame('số lượng phải từ 1 đến 5.', $errors->first('so_luong'));
        $this->assertSame('Vui lòng nhập phương thức thanh toán.', $errors->first('phuong_thuc'));
    }
}
