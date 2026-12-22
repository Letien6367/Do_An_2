<?php

namespace Tests\Feature;

use App\Models\ChinhSachDatPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CauHoiTuVanTest extends TestCase
{
    use DatabaseTransactions;

    public static function cauHoi(): iterable
    {
        $groups = [
            'dat_online' => ['Gửi đơn đặt phòng', 'Chưa có tài khoản có coi được giá ko?', 'Đặt phòng có cần đăng nhập không?', 'Chi minh cach dat phong voi', 'Đặt phòng kiểu gì vậy bạn?'],
            'giu_phong' => ['chưa giữ phòng', 'Chat có giữ phòng không?', 'Chốt phòng giúp tui', 'Xem giá thì đã giữ chỗ chưa?'],
            'dat_ho' => ['người sẽ lưu trú', 'Đặt giùm bạn được ko?', 'Mình đặt cho ba mẹ được khum?'],
            'yeu_cau_rieng' => ['Yêu cầu đặc biệt', 'Có thể xếp phòng cạnh nhau ko?', 'Tôi muốn phòng tầng cao', 'Mình chọn số phòng được chứ?', 'Có phòng yên tĩnh không?'],
            'gia_phong' => ['một phòng một đêm', 'Giá cơ bản là sao?', 'Sao giá thay đổi vậy?'],
            'giam_gia' => ['hạng thành viên trước', 'Nhập mã ở đâu vậy?', 'VIP có được dùng mã không?', 'Mã không áp dụng thì sao?'],
            'dich_vu_them' => ['khi đã phục vụ', 'Tính phí dịch vụ lúc nào?', 'Tôi muốn đặt thêm dịch vụ'],
            'gia_han' => ['ngày trả mới', 'Mình đang ở muốn ở thêm 2 đêm', 'Tui đã nhận phòng rồi giờ muốn gia hạn', 'Gia hạn phòng thế nào?'],
            'dat_lai' => ['Đặt lại', 'Muốn đặt giống lần trước', 'Đặt lại đơn cũ được không?'],
            'rut_don' => ['Rút yêu cầu đặt phòng', 'Bị đặt trùng đơn thì làm sao?', 'Mình lỡ đặt nhầm rồi', 'Tui muốn rút đơn'],
            'nhan_phieu' => ['Nhận lịch sử đặt vào tài khoản', 'Sao không thấy đơn đặt tại quầy?', 'Đặt ở quầy không thấy trong hồ sơ'],
            'otp' => ['Không gửi mã OTP', 'Tui chưa nhận được OTP', 'OTP hết hạn rồi', 'Gửi lại mã ở đâu?'],
            'lich_su' => ['Đặt phòng của tôi', 'Quên mã đặt phòng rồi xem sao?', 'Xem lại đơn bằng cách nào?'],
            'gui_xe' => ['chưa có thông tin', 'Có chỗ để xe không?', 'Đậu ô tô được không?'],
            'hanh_ly' => ['chưa có thông tin', 'Cho mình gửi vali sớm nha', 'Giữ đồ được không?'],
            'thu_cung' => ['chưa có thông tin', 'Cho dẫn cún theo được không?', 'Khách sạn pet friendly ko?'],
            'dua_don' => ['chưa có thông tin', 'Có xe đưa đón không?', 'Bên mình đón ở sân bay chứ?'],
            'hut_thuoc' => ['chưa có thông tin', 'Có được hút thuốc trong phòng không?'],
            'theo_gio' => ['chưa có thông tin', 'Cho thuê theo giờ không?', 'Có phòng theo giờ ko?'],
            'giay_to' => ['chưa có thông tin', 'Nhận phòng cần giấy tờ gì?', 'Hộ chiếu được không?'],
            'wifi' => ['chưa có thông tin', 'Pass wifi là gì?'],
        ];
        foreach ($groups as $topic => [$expected]) {
            foreach (array_slice($groups[$topic], 1) as $message) {
                yield $message => [$topic, $expected, $message];
            }
        }
    }

    #[DataProvider('cauHoi')]
    public function test_common_questions_when_provider_is_offline(string $topic, string $expected, string $message): void
    {
        Http::fake();
        config(['services.gemini.key' => '']);
        $reply = $this->postJson('/tu-van', ['action' => 'message', 'message' => $message])->assertOk()
            ->assertSessionHas('tu_van.topics', fn ($topics) => in_array($topic, $topics, true))
            ->assertJsonMissingPath('cards');
        $this->assertStringContainsString($expected, $reply->json('text'));
        if ($expected === 'chưa có thông tin') {
            $reply->assertJsonPath('contact', true);
        }
        Http::assertNothingSent();
    }

    public function test_cancellation_refers_to_current_terms_only_for_new_bookings(): void
    {
        ChinhSachDatPhong::create(['ten' => 'Điều khoản thử', 'dieu_khoan' => 'Thử nghiệm', 'dang_hoat_dong' => true,
            'so_gio_huy_mien_phi_truoc_khi_nhan' => 37, 'phan_tram_phi_huy_muon' => 23]);
        Http::fake();
        $reply = $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Hủy miễn phí trước bao lâu?'])
            ->assertOk()->assertJsonPath('history', true);
        foreach (['điều khoản đã áp dụng', 'đơn mới', '37 giờ', '23%'] as $text) {
            $this->assertStringContainsString($text, $reply->json('text'));
        }
        Http::assertNothingSent();
    }
}
