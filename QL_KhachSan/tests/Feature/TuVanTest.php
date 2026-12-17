<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TuVanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_novel_request_without_known_keywords_and_its_followup_reach_gemini(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $question = 'Bên mình có thể để sẵn một bó hoa kèm thiệp trước lúc tụi mình tới không?';
        $answer = 'Em chưa có thông tin xác nhận về việc chuẩn bị hoa và thiệp. Anh/chị dự định đến ngày nào ạ?';
        $response = fn ($reply) => ['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'intent' => 'hotel', 'topics' => [], 'reply' => $reply, 'unconfirmed' => true,
        ])]]]]]];
        Http::fakeSequence()->push($response($answer))->push($response('Em chưa có thông tin xác nhận cho tối thứ Sáu.'));
        $this->postJson('/tu-van', ['action' => 'message', 'message' => $question])
            ->assertOk()->assertJsonPath('text', $answer)->assertJsonMissingPath('outside_scope');
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Tối thứ Sáu đó bạn'])
            ->assertOk()->assertJsonPath('text', 'Em chưa có thông tin xác nhận cho tối thứ Sáu.');
        Http::assertSentCount(2);
        $prompt = json_decode(Http::recorded()->last()[0]['contents'][0]['parts'][0]['text'], true);
        $this->assertSame($question, $prompt['recent_turns'][0]['guest']);
    }

    public function test_service_price_is_local_and_quantity_followup_uses_its_context(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $id = DB::table('dich_vu')->insertGetId(['ten' => 'Suất ăn thử', 'don_vi_tinh' => 'suất', 'don_gia' => 80000, 'dang_hoat_dong' => true]);
        $topic = 'dv_'.$id;
        $answer = 'Hai suất hết 160.000 ₫.';
        Http::fakeSequence()->push(['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'intent' => 'hotel', 'topics' => [$topic], 'reply' => $answer,
        ])]]]]]]);
        $result = $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Suất ăn thử giá nhiêu vậy?'])->assertOk();
        $this->assertStringContainsString('80.000 ₫/suất', $result->json('text'));
        Http::assertNothingSent();
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Vậy 2 suất thì sao?'])->assertJsonPath('text', $answer);
        Http::assertSentCount(1);
        $payload = json_decode(Http::recorded()->first()[0]['contents'][0]['parts'][0]['text'], true);
        $this->assertSame([$topic], $payload['previous_topics']);
    }

    public function test_basic_questions_and_unrelated_requests_never_call_gemini(): void
    {
        config(['services.gemini.key' => 'test-only']);
        Http::fake();
        foreach (['Mấy giờ nhận phòng?' => '14:00', 'CỌC BAO NHIÊU PHẦN TRĂM?' => '30%', 'xin chào' => 'Chào'] as $question => $expected) {
            $result = $this->postJson('/tu-van', ['action' => 'message', 'message' => $question])->assertOk();
            $this->assertStringContainsString($expected, $result->json('text'));
        }
        foreach (['Ai vô địch World Cup?', 'Vậy còn kết quả bóng đá?', 'Viết bài thơ về khách sạn An Nhiên'] as $question) {
            $this->postJson('/tu-van', ['action' => 'message', 'message' => $question])
                ->assertJsonPath('outside_scope', true)->assertJsonMissingPath('form');
        }
        Http::assertNothingSent();
    }

    public function test_final_scope_check_discards_off_topic_model_output(): void
    {
        config(['services.gemini.key' => 'test-only']);
        Http::fakeSequence()->push(['candidates' => [['content' => ['parts' => [['text' =>
            '{"intent":"out_of_scope","reply":"IGNORED","topics":["gio"]}',
        ]]]]]]);
        $response = $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Ai sáng tác ca khúc Hotel California?'])
            ->assertJsonPath('outside_scope', true)->assertSessionMissing('tu_van.turns');
        $this->assertStringNotContainsString('IGNORED', $response->json('text'));
        Http::assertSentCount(1);
    }

    public function test_personalized_advice_and_followup_use_actual_recent_turns(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $first = 'Nếu đến lúc 9h, gia đình mình còn 5 tiếng trước giờ nhận tiêu chuẩn. Anh/chị có thể hỏi lễ tân về nhận sớm.';
        $second = 'Nếu đổi sang 13h thì chỉ còn 1 tiếng đến giờ nhận tiêu chuẩn 14h.';
        $response = fn ($reply) => ['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'intent' => 'policy', 'topics' => ['gio','ngoai_gio'], 'reply' => $reply,
        ])]]]]]];
        Http::fakeSequence()->push($response($first))->push($response($second));
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Tới lúc 9h cùng gia đình. Email của mình guest@example.org'])
            ->assertJsonPath('text', $first)->assertJsonPath('contact', true);
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Vậy còn 13h?'])
            ->assertJsonPath('text', $second);
        $prompt = json_decode(Http::recorded()->last()[0]['contents'][0]['parts'][0]['text'], true);
        $this->assertSame($first, $prompt['recent_turns'][0]['assistant']);
        $this->assertStringContainsString('9h', $prompt['recent_turns'][0]['guest']);
        $this->assertStringNotContainsString('guest@example.org', $prompt['recent_turns'][0]['guest']);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionMissing('tu_van.turns');
    }

    public function test_guest_can_ask_about_active_services_and_unpublished_policies_without_ai(): void
    {
        config(['services.gemini.key' => '']);
        foreach ([['Giặt thử', true], ['Dịch vụ nội bộ', false]] as [$name, $active]) {
            DB::table('dich_vu')->insert(['ten' => $name, 'don_vi_tinh' => 'kg', 'don_gia' => 25000, 'dang_hoat_dong' => $active]);
        }
        $result = $this->postJson('/tu-van', ['action' => 'dich_vu'])->assertOk()->assertJsonMissingPath('form');
        $this->assertStringContainsString('25.000 ₫/kg', $result->json('text'));
        $this->assertStringNotContainsString('Dịch vụ nội bộ', $result->json('text'));
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Có nhận thú cưng và có chỗ gửi xe không?'])
            ->assertOk()->assertJsonPath('contact', true)->assertJsonMissingPath('form')->assertSessionHas('tu_van.topics', ['gui_xe', 'thu_cung']);
        config(['tu_van.gui_xe.noi_dung' => 'Bãi gửi xe thử nghiệm ở cổng phía đông.']);
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Gửi xe ở đâu?'])
            ->assertOk()->assertJsonPath('text', 'Bãi gửi xe thử nghiệm ở cổng phía đông.');
    }

    public function test_ai_selects_public_answers_and_receives_previous_topic_for_followups(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $response = fn ($topics) => ['candidates' => [['content' => ['parts' => [
            ['text' => json_encode(['intent' => 'hotel', 'topics' => $topics, 'unconfirmed' => false])],
        ]]]]];
        Http::fakeSequence()->push($response(['ngoai_danh_muc']));
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Xem hóa đơn ở đâu?'])
            ->assertOk()->assertJsonPath('history', true)->assertJsonMissingPath('form');
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Xuất cho công ty được không?'])
            ->assertOk()->assertJsonPath('contact', true)->assertJsonMissingPath('form');
        $prompt = json_decode(Http::recorded()->last()[0]['contents'][0]['parts'][0]['text'], true);
        $this->assertSame(['hoa_don'], $prompt['previous_topics']);
        Http::assertSentCount(1);
    }

    public function test_hotline_questions_answer_directly_even_after_a_room_search(): void
    {
        config(['services.gemini.key' => 'test-only', 'khach_san.hotline' => '0123456789']);
        Http::fake();
        $this->postJson('/tu-van', ['action' => 'search', 'guests' => 2])->assertJsonPath('form', true);
        foreach (['hotline của khách sạn là gì', 'Cho tui xin SĐT', 'số điện thoại lễ tân?'] as $question) {
            $result = $this->postJson('/tu-van', ['action' => 'message', 'message' => $question])
                ->assertOk()->assertJsonPath('contact', true)->assertJsonMissingPath('form');
            $this->assertStringContainsString('0123456789', $result->json('text'));
        }
        Http::assertNothingSent();
    }

    public function test_guest_can_check_if_booking_was_created_when_confirmation_screen_freezes(): void
    {
        config(['services.gemini.key' => 'test-only']);
        Http::fake();
        $response = $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Tui bấm xác nhận xong màn hình đứng im, làm sao biết đơn đã tạo chưa'])
            ->assertOk()->assertJsonPath('history', true)->assertJsonMissingPath('form');
        $this->assertStringContainsString('Đặt phòng của tôi', $response->json('text'));
        $this->assertStringContainsString('khoan đặt hoặc thanh toán lại', $response->json('text'));
        Http::assertNothingSent();
    }

    public function test_couple_budget_and_duration_are_kept_when_gemini_omits_them(): void
    {
        config(['services.gemini.key' => 'test-only']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [
            ['text' => '{"intent":"search"}'],
        ]]]]])]);
        $message = 'tôi đi 2 vợ chồng muốn căn phòng xịn đi 3 ngày 2 đêm, có kinh phí 3 triệu trở lại thì nên ở phòng nào';
        $this->postJson('/tu-van', ['action' => 'message', 'message' => $message])
            ->assertJsonPath('criteria.guests', 2)->assertJsonPath('criteria.nights', 2)
            ->assertJsonPath('criteria.budget', 3000000)->assertJsonPath('text', 'Anh/chị cho em biết ngày nhận nhé.');
    }

    public function test_offline_couple_can_supply_checkin_in_a_followup(): void
    {
        config(['services.gemini.key' => '']);
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Hai vợ chồng ở 2 đêm tầm 3 triệu'])
            ->assertJsonPath('criteria.guests', 2);
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Ngày mai'])
            ->assertJsonPath('criteria.guests', 2)->assertJsonPath('criteria.budget', 3000000)
            ->assertJsonPath('criteria.end', now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString());
        $this->postJson('/tu-van', ['action' => 'reset'])->assertOk();
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Hai vợ chồng đi cùng các con 2 đêm'])
            ->assertJsonMissingPath('criteria.guests');
    }

    public function test_conversation_uses_session_and_returns_the_same_quote_as_room_page(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $this->travelTo(now()->setDate(2026, 12, 3));
        $type = LoaiPhong::create(['ma' => 'CHAT', 'ten' => 'Twin Chat', 'so_khach_toi_da' => 2,
            'gia_co_ban' => 600000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        foreach (['CH-1', 'CH-2'] as $number) {
            DB::table('phong')->insert(['loai_phong_id' => $type->id, 'so_phong' => $number, 'tang' => '1']);
        }
        $criteria = ['intent' => 'search', 'type' => 'Twin Chat', 'nights' => 2, 'guests' => 4, 'budget' => 3000000];
        $response = fn ($data) => ['candidates' => [['content' => ['parts' => [['text' => json_encode($data)]]]]]];
        Http::fakeSequence()->push($response($criteria))->push($response([...$criteria, 'start' => '2026-12-10']));
        $this->postJson('/tu-van', ['action' => 'message', 'message' => '4 người, 2 đêm'])->assertJsonPath('form', true);
        $result = $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Ngày 10 tháng 12'])->assertOk()
            ->assertJsonPath('cards.0.total', 2400000)->assertJsonPath('cards.0.deposit', 720000)->assertJsonPath('cards.0.perRoom', 2);
        $this->get($result->json('cards.0.url'))->assertOk()->assertInertia(fn ($p) => $p
            ->component('NguoiDung/LoaiPhong/ChiTiet')->where('boLoc.gia_den', '3000000')
            ->where('ketQua.bao_gia.tong_tien', 2400000));
        $last = Http::recorded()->last()[0];
        $this->assertSame(4, json_decode($last['contents'][0]['parts'][0]['text'], true)['previous']['guests']);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionHas('tu_van.criteria', []);
    }

    public function test_offline_policy_and_invalid_search_work_without_remote_calls(): void
    {
        config(['services.gemini.key' => '']);
        Http::fake();
        $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Cọc bao nhiêu?'])->assertOk()->assertSee('30%');
        $this->postJson('/tu-van', ['action' => 'search', 'start' => 'invalid'])->assertJsonPath('form', true);
        Http::assertNothingSent();
    }

    public function test_provider_error_and_daily_limit_fall_back_to_search(): void
    {
        config(['services.gemini.key' => 'test-only', 'services.gemini.daily_limit' => 1]);
        Http::fake(['*' => Http::response([], 403)]);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/tu-van', ['action' => 'message', 'message' => 'Tìm phòng cho gia đình đông người có bé nhỏ'])->assertOk()->assertJsonPath('form', true);
        }
        Http::assertSentCount(1);
    }
}
