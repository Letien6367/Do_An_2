<?php

namespace App\Http\Controllers;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use App\Services\BaoGiaPhong;
use App\Services\GeminiTuVan;
use App\Services\TaoPhieuDatPhong;
use App\Services\TimPhong;
use App\Services\ThongTinTuVan;
use App\Services\TonPhong;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TuVanController extends Controller
{
    public function __invoke(Request $request, GeminiTuVan $gemini)
    {
        $input = $request->validate([
            'action' => 'required|in:message,search,policy,contact,promo,catalog,dich_vu,doi_huy,reset',
            'message' => 'required_if:action,message|string|max:600',
        ]);
        $session = $request->session();
        $owner = $request->user()?->id ?? 'guest';
        $state = $session->get('tu_van', []);
        if (($state['owner'] ?? null) !== $owner || $input['action'] === 'reset') {
            $state = ['owner' => $owner, 'criteria' => []];
            $session->put('tu_van', $state);
        }
        $reply = $this->respond($request, $gemini, $input, $state);
        if ($input['action'] !== 'reset' && empty($reply['outside_scope'])) {
            $turn = [
                'guest' => GeminiTuVan::redact($input['message'] ?? $input['action']),
                'assistant' => mb_substr(GeminiTuVan::redact($reply['text']), 0, 900),
            ];
            if (!empty($reply['cards'])) {
                $turn['previous_quotes'] = array_map(fn ($card) => Arr::only($card, ['name','rooms','perRoom','total','deposit']), $reply['cards']);
            }
            $session->put('tu_van.turns', array_slice([...($state['turns'] ?? []), $turn], -4));
        }
        return $reply;
    }

    private function respond(Request $request, GeminiTuVan $gemini, array $input, array $state): array
    {
        $session = $request->session();
        $owner = $state['owner'];
        $action = $input['action'];
        $criteria = [];
        if ($action === 'message') {
            $limit = 'chat.session.'.$session->getId();
            abort_if(RateLimiter::tooManyAttempts($limit, 12), 429);
            RateLimiter::hit($limit, 60);
            $normalized = Str::lower(Str::ascii($input['message']));
            $words = trim(preg_replace('/[^a-z0-9]+/', ' ', $normalized));
            if (preg_match('/^(?:xin chao|chao|hello|hi|cam on)(?: (?:ban|em|nhe|a|an nhien|shop))*$/', $words)) {
                return ['text' => 'Chào anh/chị! Em có thể hỗ trợ gì về khách sạn hoặc website An Nhiên ạ?'];
            }
            if (in_array($words, ['tim phong', 'tim phong trong', 'xem phong trong'], true)) {
                return $this->search($request, [], $owner);
            }
            if (preg_match('/^(?:(?:cho (?:tui|toi|minh|em) (?:xin|hoi)|xin|hoi) )?(?:hot\s*line|duong day nong|tong dai|sdt|sddt|so dien thoai|so dt|so lien he|goi so nao)(?: (?:cua )?(?:khach san|le tan|an nhien))?(?: (?:la gi|bao nhieu|voi|nhe|a))*[?!. ]*$/', trim($normalized))) {
                return $this->contact();
            }
            $hints = $this->bookingHints($normalized);
            $guide = app(ThongTinTuVan::class);
            $basic = $guide->basicTopic($words);
            if ($basic !== null) {
                $session->put('tu_van.topics', [$basic]);
                return $guide->answer([$basic]);
            }
            $matched = $guide->match($input['message']);
            if ($this->clearlyUnrelated($words)) {
                return $this->scopeReply();
            }
            $parsed = $gemini->doc($input['message'], $state['criteria'], $guide->publicGuide(), $state['topics'] ?? [], $state['turns'] ?? []);
            if (($parsed['intent'] ?? null) === 'out_of_scope') {
                return $this->scopeReply();
            }
            if ($parsed === null) {
                $action = match (true) {
                    (bool) preg_match('/^(xin chao|chao|hello|hi|cam on)( (ban|em|nhe|a))*[.! ]*$/', $normalized) => 'greeting',
                    (bool) preg_match('/da (chuyen|coc)|thanh toan/', $normalized) => 'payment',
                    (bool) preg_match('/\b(?:tim phong|phong trong|bao gia phong)\b/', $normalized) => 'search',
                    $hints && collect($matched)->contains(fn ($id) => str_starts_with($id, 'phong_')) => 'search',
                    !empty($matched) => 'hotel',
                    (bool) preg_match('/coc|chinh sach|huy|doi ngay|gio (nhan|tra)/', $normalized) => 'policy',
                    (bool) preg_match('/lien he|le tan|dien thoai|zalo/', $normalized) => 'contact',
                    (bool) preg_match('/khuyen mai|giam gia/', $normalized) => 'promo',
                    !empty($hints) => 'search',
                    (bool) preg_match('/\b(?:tim phong|phong trong|bao gia)\b/', $normalized) => 'search',
                    (bool) preg_match('/loai phong|tien nghi/', $normalized) => 'catalog',
                    default => 'offline',
                };
                $criteria = [...$state['criteria'], ...$hints];
            } else {
                $action = is_string($parsed['intent']) ? $parsed['intent'] : 'help';
                if ($hints && in_array($action, ['help', 'catalog'], true) && isset($hints['nights'])) {
                    $action = 'search';
                }
                $criteria = array_filter($parsed, fn ($value) => $value !== null && $value !== '') + $hints;
                if (!isset($criteria['guests']) && isset($state['criteria']['guests'])) {
                    $criteria['guests'] = $state['criteria']['guests'];
                }
            }
            $generated = $parsed['reply'] ?? null;
            $hasReply = is_string($generated) && trim($generated) !== '' && mb_strlen($generated) <= 1800;
            if ($action !== 'search' && ($action === 'hotel' || ($hasReply && !empty($parsed['topics'])) || ($matched && in_array($action, ['help', 'offline'], true)))) {
                $ids = $parsed['topics'] ?? [];
                $ids = array_values(array_intersect(array_filter(is_array($ids) ? $ids : [], 'is_string'), array_keys($guide->topics())));
                $ids = $ids ?: $matched;
                $session->put('tu_van.topics', $ids);
                $serviceDetails = $parsed === null && (bool) preg_grep('/^dv_/', $ids)
                    && preg_match('/\b(?:may gio|bao gom|bao an|mien phi|di kem|o dau|thuc don|mon gi)\b/', $normalized);
                $answer = $guide->answer($ids, ($parsed['unconfirmed'] ?? false) === true || $serviceDetails);
                if ($hasReply && ($ids || ($parsed['unconfirmed'] ?? false) === true)) {
                    $answer['text'] = trim($generated);
                }
                return $answer;
            }
            $session->forget('tu_van.topics');
            if ($hasReply && in_array($action, ['greeting','help','advice'], true) && empty($parsed['topics'])) {
                return ['text' => trim($generated), 'contact' => ($parsed['unconfirmed'] ?? false) === true];
            }
        } elseif ($action === 'search') {
            $criteria = $request->only(['start','end','guests','nights','budget','rooms','coupon']);
        }
        if (in_array($action, ['dich_vu', 'doi_huy'], true)) {
            $session->put('tu_van.topics', [$action]);
            return app(ThongTinTuVan::class)->answer([$action]);
        }
        if ($action === 'search') {
            try {
                return $this->search($request, $criteria, $owner);
            } catch (ValidationException $error) {
                return ['text' => collect($error->errors())->flatten()->first(), 'form' => true];
            }
        }
        if ($action === 'policy') {
            $policy = ChinhSachDatPhong::where('dang_hoat_dong', true)->latest('id')->first();
            $config = config('khach_san');
            return ['text' => "Nhận phòng từ {$config['gio_nhan_phong']}, trả trước {$config['gio_tra_phong']}. Nếu chọn cọc online, tiền cọc là {$config['phan_tram_coc']}% tiền phòng sau giảm. ".($policy?->dieu_khoan ?? '').' Với đơn đã đặt, xem điều khoản trong chi tiết đơn.'];
        }
        if ($action === 'catalog') {
            $rooms = LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->get();
            return ['text' => $rooms->map(fn ($room) => $room->ten.' · tối đa '.$room->so_khach_toi_da.' khách · '.implode(', ', $room->tien_nghi ?? []))->implode("\n") ?: 'Hiện chưa có loại phòng mở bán.', 'form' => true];
        }
        return match ($action) {
            'contact' => $this->contact(),
            'payment' => ['text' => 'Anh/chị mở chi tiết đơn để xem số đã thu. Khi nhận cọc đúng hạn, đơn chuyển sang chờ nhân viên xác nhận. Nếu đã thanh toán mà số đã thu vẫn bằng 0, giao dịch cần được đối soát.', 'history' => true, 'contact' => true],
            'promo' => ['text' => 'Nếu có mã ưu đãi, nhập mã cùng ngày ở bên dưới để xem giá sau giảm. Quyền lợi thành viên được tính theo tài khoản đang đăng nhập.', 'form' => true],
            'reset' => ['text' => 'Đã bắt đầu lại.'],
            'greeting' => ['text' => 'Chào anh/chị! Em có thể hỗ trợ gì cho chuyến đi của mình ạ?'],
            'offline' => ['text' => 'Hiện em chưa kết nối được trợ lý AI để tư vấn tình huống này. Anh/chị thử gửi lại sau ít phút nhé.', 'contact' => true],
            default => ['text' => 'Em chưa có câu trả lời chắc chắn cho câu hỏi này. Anh/chị có thể nói rõ thêm một chút nhé.', 'contact' => true],
        };
    }

    private function contact(): array
    {
        $phone = config('khach_san.hotline');
        return ['text' => "Số điện thoại khách sạn An Nhiên là $phone.", 'contact' => true];
    }

    private function scopeReply(): array
    {
        return ['text' => 'Em hỗ trợ các câu hỏi về khách sạn An Nhiên và cách sử dụng website. Anh/chị muốn hỏi về phần nào của kỳ nghỉ hoặc gặp khó khăn ở bước nào trên web ạ?', 'outside_scope' => true];
    }

    private function clearlyUnrelated(string $text): bool
    {
        // Only short, unambiguous requests are answered locally. Let Gemini interpret the rest in context.
        return (bool) preg_match('/^(?:(?:vay |the )?(?:con )?(?:ai vo dich world cup|ket qua bong da)(?: nam [0-9]{4}| hom nay)?|viet (?:bai tho|bai van) ve khach san an nhien)$/', $text);
    }

    private function bookingHints(string $text): array
    {
        $hints = [];
        $couple = preg_match('/\b(?:2|hai)\s+vo chong\b|\bvo chong (?:toi|tui|minh|em)\b/', $text);
        if ($couple && !preg_match('/\b(?:con|be|tre em|nguoi lon|them|cung voi|di cung|bo me|ban be|cap|doi|khong phai)\b|\+|\b\d+\s*(?:nguoi|khach)\b/', $text)) {
            $hints['guests'] = 2;
        }
        if (preg_match('/\b(\d{1,3})\s*dem\b/', $text, $matches)) {
            $hints['nights'] = (int) $matches[1];
        }
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(?:trieu|tr)\b/', $text, $matches)) {
            $key = preg_match('~(?:/|moi|mot)\s*dem\b~', $text) ? 'nightly_budget' : 'budget';
            $hints[$key] = (int) round((float) str_replace(',', '.', $matches[1]) * 1000000);
        }
        if (preg_match('/^(?:ngay )?mai[.! ]*$/', trim($text))) {
            $hints['start'] = now('Asia/Ho_Chi_Minh')->addDay()->toDateString();
        }
        return $hints;
    }

    private function search(Request $request, array $criteria, mixed $owner): array
    {
        $data = Validator::make($criteria, [
            'start' => 'nullable|date_format:Y-m-d', 'end' => 'nullable|date_format:Y-m-d',
            'guests' => 'nullable|integer|between:1,100', 'rooms' => 'nullable|integer|between:1,20',
            'budget' => 'nullable|integer|between:0,999999999999', 'nightly_budget' => 'nullable|integer|between:0,999999999999',
            'nights' => 'nullable|integer|between:1,365', 'coupon' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:120', 'amenity' => 'nullable|string|max:100',
        ], ['integer' => 'Vui lòng nhập số nguyên hợp lệ.', 'between' => 'Số lượng hoặc ngân sách vượt phạm vi tìm kiếm.', 'date_format' => 'Vui lòng chọn lại ngày nhận và ngày trả.'])->validate();
        $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
        if (isset($data['start'], $data['nights']) && !isset($data['end'])) {
            $data['end'] = CarbonImmutable::parse($data['start'])->addDays($data['nights'])->toDateString();
        }
        $request->session()->put('tu_van', ['owner' => $owner, 'criteria' => $data]);
        $missing = array_diff_key(['start' => 'ngày nhận', 'end' => 'ngày trả', 'guests' => 'số khách'], $data);
        if (isset($data['nights'])) {
            unset($missing['end']);
        }
        if ($missing) {
            return ['text' => 'Anh/chị cho em biết '.implode(', ', $missing).' nhé.', 'form' => true, 'criteria' => $data];
        }

        $search = app(TimPhong::class);
        $prices = app(BaoGiaPhong::class);
        $stock = app(TonPhong::class);
        $common = $search->boLoc(['ngay_nhan' => $data['start'], 'ngay_tra' => $data['end'], 'so_phong' => 1, 'so_khach' => 1,
            'ma_khuyen_mai' => $data['coupon'] ?? null]);
        $nights = (int) CarbonImmutable::parse($data['start'])->diffInDays($data['end']);
        $budget = $data['budget'] ?? (isset($data['nightly_budget']) ? $data['nightly_budget'] * $nights : null);
        $cards = [];
        foreach (LoaiPhong::where('dang_hoat_dong', true)->get() as $room) {
            if (isset($data['type']) && !Str::contains($room->ten, $data['type'], true)) {
                continue;
            }
            if (isset($data['amenity']) && !Str::contains(implode(', ', $room->tien_nghi ?? []), $data['amenity'], true)) {
                continue;
            }
            $minimum = (int) ceil($data['guests'] / max(1, $room->so_khach_toi_da));
            $count = $data['rooms'] ?? $minimum;
            if ($count > 20 || $data['guests'] % $count !== 0 || $count < $minimum) {
                continue;
            }
            $filter = [...$common, 'so_phong' => $count, 'so_khach' => intdiv($data['guests'], $count), 'gia_den' => $budget];
            $result = $search->ketQua($room, $filter, $prices, $stock, $request->user());
            if (!($result['du_cho'] ?? false)) {
                continue;
            }
            $total = $result['bao_gia']['tong_tien'];
            $cards[] = ['name' => $room->ten, 'image' => $room->danh_sach_anh[0] ?? null,
                'rooms' => $count, 'perRoom' => $filter['so_khach'], 'total' => $total, 'deposit' => TaoPhieuDatPhong::soTienCoc($total),
                'url' => '/phong/'.$room->id.'?'.http_build_query(Arr::except($filter, ['tien_nghi']))];
        }
        $cards = collect($cards)->sortBy('total')->take(4)->values()->all();
        return ['text' => $cards ? "Từ {$data['start']} đến {$data['end']} · $nights đêm. Giá dưới đây cho toàn bộ nhóm tại thời điểm tra cứu."
            : 'Em chưa tìm thấy phương án cùng loại chia đều phù hợp. Anh/chị muốn thử ngày khác hoặc điều chỉnh ngân sách không ạ?',
            'cards' => $cards, 'contact' => !$cards, 'form' => !$cards, 'criteria' => $data];
    }
}
