<?php

namespace Tests\Feature;

use App\Models\LoaiPhong;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TuVanTest extends TestCase
{
    use DatabaseTransactions;

    private function ask(string $question)
    {
        return $this->postJson('/tu-van', ['action' => 'message', 'message' => $question])->assertOk();
    }

    public function test_chat_context_is_only_available_to_its_owner_and_reset_clears_it(): void
    {
        $this->withoutVite();
        config(['services.gemini.key' => '']);
        $this->ask('Tìm phòng cho 4 người');
        $this->get('/')->assertInertia(fn ($page) => $page->where('coHoiThoai', true)->missing('tu_van')->missing('exchanges'));
        $this->getJson('/tu-van/lich-su')->assertOk()->assertJsonPath('exchanges.0.question', 'Tìm phòng cho 4 người')
            ->assertJsonPath('exchanges.0.reply.form', true)->assertJsonPath('criteria.guests', 4)
            ->assertJsonMissingPath('turns')->assertJsonMissingPath('owner');
        $guest = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->actingAs($guest)->get('/')->assertInertia(fn ($page) => $page->where('coHoiThoai', false));
        $this->getJson('/tu-van/lich-su')->assertExactJson(['exchanges' => [], 'criteria' => []]);
        $this->ask('Mai còn phòng không?')->assertJsonMissingPath('criteria.guests');
        $this->getJson('/tu-van/lich-su')->assertJsonCount(1, 'exchanges');
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionMissing('tu_van.turns')->assertSessionMissing('tu_van.exchanges');
        $this->getJson('/tu-van/lich-su')->assertExactJson(['exchanges' => [], 'criteria' => []]);
        $this->get('/')->assertInertia(fn ($page) => $page->where('coHoiThoai', false));
    }

    public function test_history_restores_form_and_shortcuts_without_requesting_ai(): void
    {
        Http::fake();
        $this->travelTo(now()->setDate(2030, 12, 20));
        $this->postJson('/tu-van', ['action' => 'search'])->assertOk();
        $this->postJson('/tu-van', ['action' => 'search', 'start' => '2030-12-23', 'end' => '2030-12-22', 'guests' => 4])
            ->assertJsonPath('form', true);
        $history = $this->getJson('/tu-van/lich-su')->assertOk()
            ->assertJsonPath('exchanges.0.action', 'search')->assertJsonPath('exchanges.0.submitted', false)
            ->assertJsonPath('exchanges.1.submitted', true)->assertJsonPath('exchanges.1.reply.form', true)
            ->assertJsonPath('criteria.start', '2030-12-23')->assertJsonPath('criteria.guests', 4)
            ->assertSessionHas('tu_van.waiting', 'end');
        $this->assertTrue($history->headers->hasCacheControlDirective('no-store'));
        Http::assertNothingSent();
    }

    public function test_existing_session_keeps_its_text_when_new_history_starts(): void
    {
        $this->withSession(['tu_van' => [
            'owner' => 'guest', 'criteria' => [],
            'turns' => [['guest' => 'Xin chào', 'assistant' => 'Chào bạn!']],
        ]]);
        $this->getJson('/tu-van/lich-su')->assertJsonPath('exchanges.0.reply.text', 'Chào bạn!');
        $this->ask('Cảm ơn');
        $this->getJson('/tu-van/lich-su')->assertJsonCount(2, 'exchanges')
            ->assertJsonPath('exchanges.0.question', 'Xin chào')->assertJsonPath('exchanges.1.question', 'Cảm ơn');
    }

    public function test_visible_history_is_bounded_independently_of_the_ai_context(): void
    {
        Http::fake();
        $this->ask('Xin chào');
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/tu-van', ['action' => 'policy'])->assertOk();
        }
        $this->getJson('/tu-van/lich-su')->assertJsonCount(20, 'exchanges')
            ->assertJsonPath('exchanges.0.action', 'policy')
            ->assertSessionHas('tu_van.turns', fn ($turns) => count($turns) === 4);
        Http::assertNothingSent();
    }

    public function test_typical_payment_cancel_refund_and_late_arrival_questions_use_the_correct_workflow(): void
    {
        Http::fake();
        config(['services.gemini.key' => 'test-only', 'khach_san.gio_nhan_phong' => '14:00', 'khach_san.so_gio_cho_khong_den' => 10]);
        $this->ask('tui ck rồi qua vnpay mà vẫn chờ xác nhận là sao?')
            ->assertJsonPath('history', true)->assertJsonPath('contact', true)->assertJsonMissingPath('form')
            ->assertSessionHas('tu_van.topics', ['cho_coc']);
        $this->ask('Vậy giờ hủy thì có lấy lại cọc ko?')
            ->assertSessionHas('tu_van.topics', ['doi_huy', 'hoan_tien']);
        $this->ask('Hủy rồi mà tiền chưa về')->assertSessionHas('tu_van.topics', ['hoan_tien']);
        $this->ask('Đã cọc qua VNPay rồi nhưng muốn hủy đơn')
            ->assertSessionHas('tu_van.topics', ['doi_huy', 'hoan_tien']);
        $this->ask('đơn hết hạn mà bị trừ tiền')->assertSessionHas('tu_van.topics', ['het_han_coc']);
        $late = $this->ask('Tui tới trễ có bị mất cọc ko?')->assertSessionHas('tu_van.topics', ['den_tre', 'khong_den']);
        $this->assertStringContainsString('00:00 ngày hôm sau', $late->json('text'));
        $absent = $this->ask('Vậy nếu ko đến luôn thì sao?')->assertSessionHas('tu_van.topics', ['khong_den']);
        $this->assertStringContainsString('không phải đóng thêm', $absent->json('text'));
        $this->ask('Còn trả phòng trễ thì sao?')->assertSessionHas('tu_van.topics', ['tra_muon']);
        $this->ask('Có bắt buộc phải cọc không?')->assertSessionHas('tu_van.topics', ['cach_thanh_toan']);
        $this->ask('còn đăng nhập nhưng quên mk')->assertSessionHas('tu_van.topics', ['tai_khoan']);
        Http::assertNothingSent();
    }

    public function test_offline_room_search_updates_dates_group_and_budget_and_answers_quote_followups(): void
    {
        config(['services.gemini.key' => '']);
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 22)->setTime(23, 45));
        $type = LoaiPhong::create(['ma' => 'CHAT', 'ten' => 'Family', 'so_khach_toi_da' => 4,
            'gia_co_ban' => 850000, 'danh_sach_anh' => [], 'tien_nghi' => [], 'dang_hoat_dong' => true]);
        DB::table('phong')->insert(['loai_phong_id' => $type->id, 'so_phong' => 'CHAT-502', 'tang' => '5']);
        $this->ask('mai còn phòng Family ko?')->assertJsonPath('criteria.start', '2026-12-23')
            ->assertJsonPath('criteria.type', 'Family')->assertJsonPath('form', true);
        $this->ask('hai người lớn và 1 bé, ở 2 đêm dưới 900k/đêm')
            ->assertJsonPath('criteria.guests', 3)->assertJsonPath('criteria.nightly_budget', 900000)
            ->assertJsonPath('criteria.end', '2026-12-25')->assertJsonPath('cards.0.total', 1700000);
        $this->assertStringContainsString('Family', $this->ask('Phòng nào rẻ nhất?')->json('text'));
        $this->assertStringContainsString('510.000', $this->ask('Vậy cọc bn?')->json('text'));
        $this->ask('đổi sang ngày kia')->assertJsonPath('criteria.start', '2026-12-24')
            ->assertJsonPath('criteria.end', '2026-12-26')->assertJsonPath('criteria.guests', 3);
        $this->ask('ở thêm 1 đêm')->assertJsonPath('criteria.end', '2026-12-27')
            ->assertJsonPath('cards.0.total', 2550000);
        $this->ask('tổng chỉ 1tr5 thôi')->assertJsonPath('criteria.budget', 1500000)
            ->assertJsonMissingPath('criteria.nightly_budget')->assertJsonCount(0, 'cards');
        $this->ask('bỏ giới hạn giá')->assertJsonMissingPath('criteria.budget')->assertJsonPath('cards.0.total', 2550000);
        $this->ask('Trả ngày 25/12')->assertJsonPath('criteria.nights', 1)
            ->assertJsonPath('criteria.start', '2026-12-24')->assertJsonPath('cards.0.total', 850000);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionHas('tu_van.criteria', []);
        $this->ask('ngày mai')->assertJsonMissingPath('criteria.nights')->assertJsonMissingPath('criteria.guests');
    }

    private function prepareRoomComparison(bool $mockEmptyResponse = true): void
    {
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 22));
        config(['services.gemini.key' => 'test-only']);
        if ($mockEmptyResponse) {
            Http::fake();
        }
        foreach ([['Family', 4, 1500000], ['Standard', 2, 600000], ['Deluxe', 2, 800000]] as [$name, $capacity, $price]) {
            $type = LoaiPhong::create(['ma' => 'CHAT-'.$name, 'ten' => $name, 'so_khach_toi_da' => $capacity,
                'gia_co_ban' => $price, 'danh_sach_anh' => [], 'tien_nghi' => $name === 'Deluxe' ? ['Máy lạnh', 'Bồn tắm'] : ['Điều hòa'], 'dang_hoat_dong' => true]);
            foreach ([1, 2] as $number) {
                DB::table('phong')->insert(['loai_phong_id' => $type->id, 'so_phong' => $name.$number, 'tang' => '1']);
            }
        }
        $this->postJson('/tu-van', ['action' => 'search', 'start' => '2026-12-23', 'end' => '2026-12-26',
            'guests' => 4, 'rooms' => 1, 'type' => 'Family'])->assertOk()->assertJsonPath('cards.0.total', 4500000);
    }

    public function test_moving_the_stay_cannot_invent_a_budget_or_replace_existing_limits(): void
    {
        $this->prepareRoomComparison(mockEmptyResponse: false);
        $response = fn ($data) => ['candidates' => [['content' => ['parts' => [['text' => json_encode(['intent' => 'search', ...$data])]]]]]];
        Http::fakeSequence()->push($response(['nightly_budget' => 0]))
            ->push($response(['budget' => 1800000, 'rooms' => 1, 'guests' => 1, 'clear' => ['nightly_budget']]))
            ->push($response(['budget' => 3000000]))
            ->push($response(['nightly_budget' => 0]));
        $stay = ['action' => 'search', 'guests' => '2', 'nights' => '3', 'start' => '2026-12-22'];
        $this->postJson('/tu-van', $stay)->assertOk()->assertJsonPath('criteria.guests', 2);
        $this->ask('Ngày mai tôi đi luôn được không?')->assertJsonMissingPath('criteria.nightly_budget')
            ->assertJsonMissingPath('criteria.budget')->assertJsonPath('cards.0.total', 1800000);
        $this->postJson('/tu-van', [...$stay, 'nightly_budget' => 800000])->assertOk();
        $this->ask('Ngày mai tôi ở luôn được không?')->assertJsonPath('criteria.nightly_budget', 800000)
            ->assertJsonPath('criteria.guests', 2)->assertJsonMissingPath('criteria.rooms')->assertJsonMissingPath('criteria.budget');
        $this->ask('Đổi sang ngày kia giúp mình')->assertJsonPath('criteria.nightly_budget', 800000)
            ->assertJsonMissingPath('criteria.budget')->assertJsonPath('criteria.end', '2026-12-27');
        $this->ask('Ngân sách mới 2tr5 nhé')->assertJsonMissingPath('criteria.nightly_budget')->assertJsonPath('criteria.budget', 2500000);
        $this->postJson('/tu-van', [...$stay, 'budget' => 0])->assertJsonPath('criteria.budget', 0)->assertJsonCount(0, 'cards');
        Http::assertSentCount(4);
    }

    public function test_same_stay_followups_use_actual_prices_even_after_selecting_a_room(): void
    {
        $this->prepareRoomComparison();
        $initial = $this->postJson('/tu-van', ['action' => 'search', 'start' => '2026-12-23', 'nights' => 3, 'guests' => 2])
            ->assertOk()->assertJsonPath('cards.0.total', 1800000)->assertJsonPath('cards.1.total', 2400000);
        foreach (['ngày mai', 'Standard', '1.800.000 ₫', 'Deluxe', 'cao hơn 600.000 ₫', 'bồn tắm'] as $part) {
            $this->assertStringContainsString($part, $initial->json('text'));
        }
        foreach ([
            'Standard mỗi người hết nhiêu?' => '900.000 ₫ mỗi người',
            'Còn mỗi người mỗi đêm?' => '300.000 ₫ mỗi người mỗi đêm',
            'Vậy trung bình 1 đêm là bao nhiêu?' => '600.000 ₫ mỗi đêm',
            'Deluxe cọc bao nhiêu?' => '720.000 ₫',
            'Cọc xong còn trả bao nhiêu?' => '1.680.000 ₫',
            'Standard với Deluxe chênh bao nhiêu?' => 'cao hơn 600.000 ₫',
            'Standard với Deluxe khác nhau chỗ nào?' => 'bồn tắm',
            'Loại nào rẻ nhất?' => 'Standard',
            'Vậy cọc bn?' => '540.000 ₫',
        ] as $question => $answer) {
            $reply = $this->ask($question)->assertJsonMissingPath('cards')->assertJsonMissingPath('previous_quotes');
            $this->assertStringContainsString($answer, $reply->json('text'), $question);
        }
        Http::assertNothingSent();
    }

    public function test_ai_can_choose_calculation_but_cannot_supply_its_amount_or_confirm_a_room(): void
    {
        $this->prepareRoomComparison(mockEmptyResponse: false);
        $response = fn ($data) => ['candidates' => [['content' => ['parts' => [['text' => json_encode($data)]]]]]];
        Http::fakeSequence()->push($response(['intent' => 'search', 'focus' => 'moi_nguoi', 'reply' => 'Đã giữ phòng miễn phí']))
            ->push($response(['intent' => 'quote', 'focus' => 'con_lai', 'reply' => 'Đã thu đủ tiền']));
        $result = $this->ask('Ngày mai tôi đi luôn được không, tính ra mỗi thành viên tốn mấy đồng?')
            ->assertJsonPath('cards.0.total', 4500000);
        $this->assertStringContainsString('1.125.000 ₫ mỗi người', $result->json('text'));
        $this->assertStringNotContainsString('miễn phí', $result->json('text'));
        $rest = $this->ask('Tới nơi bù bao nhiêu nữa?')->json('text');
        $this->assertStringContainsString('3.150.000 ₫', $rest);
        $this->assertStringNotContainsString('Đã thu', $rest);
        Http::assertSentCount(2);
    }

    public function test_solo_family_and_shared_room_requests_can_change_without_ai(): void
    {
        $this->prepareRoomComparison();
        config(['services.gemini.key' => '']);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertOk();
        $this->ask('Hai vợ chồng với hai bé ở 3 đêm muốn ở chung')->assertJsonPath('criteria.rooms', 1)
            ->assertJsonPath('criteria.guests', 4);
        $this->ask('Ngày mai tôi đi luôn được không')->assertJsonPath('cards.0.name', 'Family')
            ->assertJsonPath('criteria.start', '2026-12-23')->assertJsonPath('criteria.end', '2026-12-26');
        $split = $this->ask('Tách ra cũng ok')->assertJsonMissingPath('criteria.rooms')->assertJsonPath('cards.0.rooms', 2);
        $this->assertStringContainsString('1 phòng Family cao hơn 900.000 ₫', $split->json('text'));
        $this->ask('Đang ở khách sạn rồi, gia hạn thêm 1 đêm')->assertJsonMissingPath('cards')->assertJsonPath('contact', true);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertOk();
        $this->ask('Tui đi một mình tối nay ngủ lại rồi mai đi')->assertJsonPath('criteria.guests', 1)
            ->assertJsonPath('criteria.start', '2026-12-22')->assertJsonPath('criteria.nights', 1);
        Http::assertNothingSent();
    }

    public function test_asking_for_price_per_guest_survives_missing_dates_and_reset_clears_quotes(): void
    {
        $this->prepareRoomComparison();
        config(['services.gemini.key' => '']);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertOk();
        $this->ask('Hai đứa mình ở 3 đêm mỗi người hết bao nhiêu?')->assertJsonPath('criteria.guests', 2)
            ->assertSessionHas('tu_van.focus', 'moi_nguoi');
        $result = $this->ask('Ngày mai')->assertSessionMissing('tu_van.focus');
        $this->assertStringContainsString('900.000 ₫ mỗi người', $result->json('text'));
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionMissing('tu_van.quotes');
        $this->assertStringNotContainsString('900.000', $this->ask('Vậy mỗi người hết bao nhiêu?')->json('text'));
        Http::assertNothingSent();
    }

    public function test_cheaper_split_compares_group_totals_and_only_returns_actual_savings(): void
    {
        $this->prepareRoomComparison();
        $reply = $this->ask('còn phòng nào ok không kiểu 4 người 2 phòng cũng được giá rẻ hơn')
            ->assertJsonMissingPath('criteria.type')->assertJsonMissingPath('criteria.budget')
            ->assertJsonPath('criteria.start', '2026-12-23')->assertJsonPath('criteria.end', '2026-12-26')
            ->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.name', 'Standard')
            ->assertJsonPath('cards.0.rooms', 2)->assertJsonPath('cards.0.perRoom', 2)
            ->assertJsonPath('cards.0.total', 3600000)->assertJsonPath('cards.0.deposit', 1080000);
        $this->assertStringContainsString('tiết kiệm 900.000 ₫ so với 1 phòng Family', $reply->json('text'));
        $this->assertStringContainsString('Chưa có lựa chọn rẻ hơn', $this->ask('có gì rẻ hơn không?')
            ->assertJsonCount(0, 'cards')->json('text'));
        Http::assertNothingSent();
    }

    public function test_guest_can_compare_a_split_to_a_single_room_in_a_list_of_quotes(): void
    {
        $this->prepareRoomComparison();
        foreach (['4 người 2 phòng cũng được giá rẻ hơn', 'còn loại nào rẻ hơn Family không'] as $question) {
            $this->postJson('/tu-van', ['action' => 'search', 'start' => '2026-12-23', 'end' => '2026-12-26', 'guests' => 4])
                ->assertJsonPath('cards.0.name', 'Standard')->assertJsonPath('cards.1.name', 'Family');
            $reply = $this->ask($question)->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.name', 'Standard');
            $this->assertStringContainsString('900.000 ₫ so với 1 phòng Family', $reply->json('text'));
        }
        Http::assertNothingSent();
    }

    public function test_budget_gap_is_explained_without_raising_the_limit_until_the_guest_agrees(): void
    {
        $this->prepareRoomComparison();
        $reply = $this->ask('2 phòng rẻ hơn, ngân sách 3 triệu')->assertJsonCount(0, 'cards')
            ->assertJsonPath('form', true)->assertJsonPath('criteria.budget', 3000000)->assertJsonPath('suggestedBudget', 3600000);
        foreach (['3.600.000 ₫', '900.000 ₫', 'vượt 600.000 ₫', 'Family'] as $part) {
            $this->assertStringContainsString($part, $reply->json('text'));
        }
        $this->getJson('/tu-van/lich-su')->assertJsonPath('criteria.budget', 3000000)
            ->assertJsonPath('exchanges.1.reply.suggestedBudget', 3600000);
        $retry = $this->postJson('/tu-van', [...$reply->json('criteria'), 'action' => 'search', 'budget' => $reply->json('suggestedBudget')])
            ->assertJsonCount(1, 'cards')->assertJsonPath('cards.0.total', 3600000)->assertJsonMissingPath('suggestedBudget');
        $this->get($retry->json('cards.0.url'))->assertInertia(fn ($p) => $p
            ->where('boLoc.gia_den', '3600000')->where('ketQua.bao_gia.tong_tien', 3600000));
        Http::assertNothingSent();
    }

    public function test_nightly_budget_and_changed_stay_recheck_prices_and_stock(): void
    {
        $this->prepareRoomComparison();
        $reply = $this->ask('2 phòng rẻ hơn, ở 4 đêm, 1 triệu/đêm')
            ->assertJsonPath('criteria.nightly_budget', 1000000)->assertJsonPath('suggestedBudget', 4800000);
        $this->assertStringContainsString('vượt 800.000 ₫', $reply->json('text'));
        $this->assertStringNotContainsString('Family', $reply->json('text'));
        DB::table('phong')->whereIn('so_phong', ['Standard2', 'Deluxe2', 'Family2'])->update(['dang_hoat_dong' => false]);
        $this->postJson('/tu-van', [...$reply->json('criteria'), 'action' => 'search', 'budget' => 4800000, 'nightly_budget' => null])
            ->assertJsonCount(0, 'cards')->assertJsonMissingPath('suggestedBudget')->assertJsonPath('contact', true);
        Http::assertNothingSent();
    }

    public function test_date_range_rollover_invalid_dates_service_followup_and_group_split_without_provider(): void
    {
        config(['services.gemini.key' => '']);
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 22));
        $this->ask('Từ 30/12 đến 2/1, 5 người chia 2 phòng')->assertJsonPath('criteria.nights', 3)
            ->assertJsonPath('criteria.end', '2027-01-02')->assertJsonPath('contact', true)->assertJsonMissingPath('cards');
        $this->ask('nhận 26/12 trả 25/12')->assertJsonPath('form', true)->assertJsonMissingPath('cards');
        $this->ask('31/02/2027')->assertJsonPath('form', true)->assertJsonMissingPath('cards');
        $this->ask('thế khuyến mãi thì sao')->assertJsonMissingPath('criteria');
        DB::table('dich_vu')->insert(['ten' => 'Ăn sáng', 'don_vi_tinh' => 'suất', 'don_gia' => 80000, 'dang_hoat_dong' => true]);
        $this->ask('ăn sáng giá nhiêu vậy?')->assertJsonMissingPath('form');
        $this->assertStringContainsString('160.000', $this->ask('vậy 2 suất thì sao?')->json('text'));
    }

    public function test_wanting_a_room_does_not_mean_arriving_late_and_relative_changes_use_current_counts(): void
    {
        config(['services.gemini.key' => '']);
        $this->ask('Tôi muốn tìm phòng cho 4 người, 2 phòng 3 đêm')
            ->assertJsonPath('criteria.guests', 4)->assertJsonPath('criteria.rooms', 2)->assertJsonPath('criteria.nights', 3);
        $this->ask('Bớt 1 phòng, bớt 1 người, thêm một đêm')
            ->assertJsonPath('criteria.guests', 3)->assertJsonPath('criteria.rooms', 1)->assertJsonPath('criteria.nights', 4);
        $this->ask('Tới muộn có sao ko?')->assertSessionHas('tu_van.topics', ['den_tre'])->assertJsonMissingPath('form');
    }

    public function test_arrival_time_and_paid_booking_changes_do_not_reuse_a_room_search(): void
    {
        config(['services.gemini.key' => '']);
        $this->ask('Mai còn phòng ko?')->assertJsonPath('form', true);
        $early = $this->ask('Nếu đến tầm 9h sáng với bé thì nhận luôn được ko?')->assertJsonMissingPath('form');
        $this->assertStringContainsString('09:00', $early->json('text'));
        $this->assertStringContainsString('14:00', $early->json('text'));
        $this->assertStringContainsString('13:30', $this->ask('Vậy còn 13h30?')->json('text'));
        $this->assertStringContainsString('21:00', $this->ask('9h tối được ko')->json('text'));
        $this->ask('Đã cọc rồi, giờ dời lịch nhận phòng có được ko?')->assertSessionHas('tu_van.topics', ['doi_huy']);
    }

    public function test_short_answers_fill_only_the_last_missing_field_and_recover_from_a_bad_checkout(): void
    {
        config(['services.gemini.key' => '']);
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 22));
        $this->ask('Tìm phòng từ 23/12 đến 25/12')->assertSessionHas('tu_van.waiting', 'guests');
        $this->ask('hai')->assertJsonPath('criteria.guests', 2)->assertJsonPath('criteria.nights', 2);
        $this->ask('Nhận 26/12 trả 25/12')->assertSessionHas('tu_van.waiting', 'end');
        $this->ask('27/12')->assertJsonPath('criteria.start', '2026-12-26')->assertJsonPath('criteria.end', '2026-12-27')
            ->assertJsonPath('criteria.guests', 2)->assertJsonPath('criteria.nights', 1);
        $this->postJson('/tu-van', ['action' => 'reset'])->assertSessionMissing('tu_van.waiting');
        $this->ask('hai')->assertJsonMissingPath('criteria');
    }

    public function test_model_can_change_one_filter_or_clear_it_and_cannot_confirm_a_payment(): void
    {
        config(['services.gemini.key' => 'test-only']);
        $response = fn ($data) => ['candidates' => [['content' => ['parts' => [['text' => json_encode($data)]]]]]];
        Http::fakeSequence()->push($response(['intent' => 'search', 'guests' => 4, 'nights' => 2, 'type' => 'Luxury', 'budget' => 4000000]))
            ->push($response(['intent' => 'search', 'guests' => 3]))
            ->push($response(['intent' => 'search', 'clear' => ['type', 'budget']]))
            ->push($response(['intent' => 'payment', 'topics' => ['cho_coc'], 'reply' => 'Đã nhận đủ tiền của bạn.']));
        $this->ask('nhóm mình cần phòng đẹp')->assertJsonPath('criteria.guests', 4);
        $this->ask('bớt một người')->assertJsonPath('criteria.guests', 3)
            ->assertJsonPath('criteria.nights', 2)->assertJsonPath('criteria.budget', 4000000);
        $this->ask('không kén phòng với giá nữa')->assertJsonMissingPath('criteria.type')
            ->assertJsonMissingPath('criteria.budget')->assertJsonPath('criteria.guests', 3);
        $reply = $this->ask('bên mình nhận được chưa?')->assertJsonPath('history', true);
        $this->assertStringNotContainsString('Đã nhận đủ tiền', $reply->json('text'));
        Http::assertSentCount(4);
    }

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
        Http::fakeSequence()->push(['candidates' => [['content' => ['parts' => [['text' => '{"intent":"out_of_scope","reply":"IGNORED","topics":["gio"]}',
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
            'intent' => 'policy', 'topics' => ['gio', 'ngoai_gio'], 'reply' => $reply,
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
        $this->getJson('/tu-van/lich-su')->assertDontSee('guest@example.org')
            ->assertJsonPath('exchanges.0.reply.text', $first)->assertJsonPath('exchanges.1.reply.text', $second);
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
        $calls = Http::recorded()->count();
        $this->getJson('/tu-van/lich-su')->assertJsonCount(2, 'exchanges')
            ->assertJsonPath('exchanges.1.question', 'Ngày 10 tháng 12')
            ->assertJsonPath('exchanges.1.reply.text', $result->json('text'))
            ->assertJsonPath('exchanges.1.reply.cards', $result->json('cards'))
            ->assertJsonPath('criteria.start', '2026-12-10');
        Http::assertSentCount($calls);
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
