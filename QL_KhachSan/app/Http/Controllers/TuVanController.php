<?php

namespace App\Http\Controllers;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use App\Services\BaoGiaPhong;
use App\Services\GeminiTuVan;
use App\Services\TaoPhieuDatPhong;
use App\Services\ThongTinTuVan;
use App\Services\TieuChiTuVan;
use App\Services\TimPhong;
use App\Services\TonPhong;
use App\Services\TuVanBaoGia;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TuVanController extends Controller
{
    private const MAX_EXCHANGES = 20;

    private function exchanges(array $state): array
    {
        // Phiên tạo trước khi có lịch sử chỉ còn phần chữ của các lượt gần nhất.
        return $state['exchanges'] ?? array_map(static fn ($turn) => [
            'question' => $turn['guest'],
            'reply' => ['text' => $turn['assistant']],
        ], $state['turns'] ?? []);
    }

    public function lichSu(Request $request): JsonResponse
    {
        $state = $request->session()->get('tu_van', []);
        if (($state['owner'] ?? null) !== ($request->user()?->id ?? 'guest')) {
            $state = [];
        }

        return response()->json([
            'exchanges' => $this->exchanges($state),
            'criteria' => $state['criteria'] ?? [],
        ])->header('Cache-Control', 'private, no-store');
    }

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
        $session->forget('tu_van.waiting');
        $reply = $this->respond($request, $gemini, $input, $state);
        if ($input['action'] === 'reset') {
            return $reply;
        }

        $question = GeminiTuVan::redact($input['message'] ?? $input['action']);
        if (empty($reply['outside_scope'])) {
            $turn = [
                'guest' => $question,
                'assistant' => mb_substr(GeminiTuVan::redact($reply['text']), 0, 900),
            ];
            if (! empty($reply['cards'])) {
                foreach ($reply['cards'] as $index => $card) {
                    $turn['previous_quotes'][] = Arr::only($card, ['name', 'rooms', 'perRoom', 'total', 'deposit', 'amenities']);
                    unset($reply['cards'][$index]['amenities']);
                }
                $session->put('tu_van.quotes', $turn['previous_quotes']);
            } elseif (isset($reply['previous_quotes'])) {
                $turn['previous_quotes'] = $reply['previous_quotes'];
                unset($reply['previous_quotes']);
            }
            $session->put('tu_van.turns', array_slice([...($state['turns'] ?? []), $turn], -4));
        }

        // Lịch sử hiển thị giữ thẻ phòng và liên kết, tách khỏi 4 lượt gửi cho Gemini.
        $exchange = [
            'action' => $input['action'],
            'question' => $input['action'] === 'message' ? $question : null,
            'submitted' => $input['action'] === 'search' && $request->filled('start'),
            'reply' => Arr::only($reply, ['text', 'form', 'cards', 'history', 'contact', 'suggestedBudget']),
        ];
        $session->put('tu_van.exchanges', array_slice([...$this->exchanges($state), $exchange], -self::MAX_EXCHANGES));

        return $reply;
    }

    private function respond(Request $request, GeminiTuVan $gemini, array $input, array $state): array
    {
        $session = $request->session();
        $owner = $state['owner'];
        $action = $input['action'];
        $criteria = [];
        $reference = null;
        $focus = null;
        if ($action === 'message') {
            $limit = 'chat.session.'.$session->getId();
            abort_if(RateLimiter::tooManyAttempts($limit, 12), 429);
            RateLimiter::hit($limit, 60);
            $normalized = TieuChiTuVan::chuanHoa($input['message']);
            $words = trim(preg_replace('/[^a-z0-9]+/', ' ', $normalized));
            if (preg_match('/^(?:cam on|cam on nhe|thank you|thanks|ok cam on)(?: (?:ban|em|nhe|a|an nhien|shop))*$/', $words)) {
                return ['text' => 'Dạ, rất vui được hỗ trợ anh/chị!'];
            }
            if (preg_match('/^(?:xin chao|chao|hello|hi)(?: (?:ban|em|nhe|a|an nhien|shop))*$/', $words)) {
                return ['text' => 'Chào anh/chị! Em có thể hỗ trợ gì về khách sạn hoặc website An Nhiên ạ?'];
            }
            if (in_array($words, ['tim phong', 'tim phong trong', 'xem phong trong'], true)) {
                return $this->search($request, [], $owner);
            }
            if (preg_match('/^(?:(?:cho (?:tui|toi|minh|em) (?:xin|hoi)|xin|hoi) )?(?:hot\s*line|duong day nong|tong dai|sdt|sddt|so dien thoai|so dt|so lien he|goi so nao)(?: (?:cua )?(?:khach san|le tan|an nhien))?(?: (?:la gi|bao nhieu|voi|nhe|a))*[?!. ]*$/', trim($normalized))) {
                $session->put('tu_van.topics', ['lien_he']);

                return $this->contact();
            }
            if ($this->clearlyUnrelated($words)) {
                return $this->scopeReply();
            }
            $guide = app(ThongTinTuVan::class);
            $previous = $state['criteria'];
            $topics = $state['topics'] ?? [];
            $matched = $guide->match($words);
            $situation = $guide->tinhHuong($words, $topics);
            $lastTurn = Arr::last($state['turns'] ?? []);
            $roomNames = array_map(fn ($key) => $guide->topics()[$key][0], preg_grep('/^phong_/', $matched));
            $focus = TuVanBaoGia::trongTam($words);
            $quotes = $lastTurn['previous_quotes'] ?? [];
            if ($roomNames || in_array($focus, ['so_sanh', 'tiet_kiem'], true)) {
                $quotes = $state['quotes'] ?? $quotes;
            }
            if ($quotes && $focus === 'con_lai' && $situation === ['cho_coc']
                && ! preg_match('/\b(?:da coc|da chuyen|bi tru|don|van cho|chua nhan|loi)\b/', $words)) {
                $situation = [];
            }
            if ($situation) {
                $session->put('tu_van.topics', $situation);

                return $guide->answer($situation);
            }

            $basic = $guide->basicTopic($words);
            $askDeposit = $quotes && $basic === 'coc' && $focus === 'coc' && ! str_contains($words, 'phan tram') && ! str_contains($normalized, '%');
            if ($basic !== null && ! $askDeposit && ! ($previous && str_starts_with($basic, 'phong_'))) {
                $session->put('tu_van.topics', [$basic]);

                return $guide->answer([$basic]);
            }

            $waiting = $state['waiting'] ?? null;
            $shortAnswer = TieuChiTuVan::traLoiNgan($normalized, $waiting);
            try {
                $hints = TieuChiTuVan::doc($shortAnswer ?? $normalized, $previous, Arr::only($guide->topics(), $matched));
            } catch (ValidationException $error) {
                $session->put('tu_van.waiting', $waiting);

                return ['text' => collect($error->errors())->flatten()->first(), 'form' => true, 'criteria' => $previous];
            }
            $requestRooms = (bool) preg_match('/\b(?:tim phong|phong trong|con (?:loai )?phong|phong (?:nao )?con|bao gia phong|gia phong|muon (?:dat|thue) phong|kiem tra (?:cho|phong)|phong cho \d+|phong nao (?:hop|phu hop))\b/', $words);
            $hasStay = isset($hints['guests']) || isset($hints['nights']) || isset($hints['rooms']);
            $refine = $previous && (isset($hints['start']) || isset($hints['end']) || preg_match('/\b(?:bo (?:loc|ngan sach|gia|gioi han|so phong)|chia sao cung duoc|(?:chia|tach)(?: ra| phong)? (?:cung )?(?:duoc|ok)|loai nao cung duoc|khong (?:can|gioi han) (?:gia|ngan sach))\b/', $words));
            $onlyRoomTopics = ! preg_grep('/^(?!phong_|gio$|doi_huy$)/', $matched);
            $quoteFollowUp = $quotes && ! array_diff($roomNames, array_column($quotes, 'name'))
                && ! Arr::except($hints, 'type') && ! $refine
                && ! preg_grep('/^(?!phong_|coc$)/', $matched)
                && ! preg_match('/\b(?:phan tram|tim lai|kiem tra lai|con trong|dat lai|doi ngay)\b/', $words)
                && ! str_contains($normalized, '%');
            if ($quoteFollowUp && ($answer = TuVanBaoGia::hoiTiep($roomNames, $quotes, $previous, $focus))) {
                return $answer;
            }
            $faq = array_values(array_intersect($matched, array_keys(config('tu_van'))));
            if ($faq && ! $hints && ! $requestRooms && ! array_diff($matched, $faq, ['tai_khoan', 'lich_su'])) {
                $session->put('tu_van.topics', $faq);

                return $guide->answer($faq);
            }
            // "Rẻ hơn" là so với báo giá trước, không phải một mức ngân sách mới.
            $cheaper = $previous && $onlyRoomTopics && preg_match('/\b(?:re hon|tiet kiem hon|it ton hon|bot ton|(?:gia|chi phi) (?:mem|thap|tot) hon)\b/', $words);
            $parsed = ($shortAnswer && $hints) || $cheaper
                ? ['intent' => 'search']
                : $gemini->doc($input['message'], $previous, $guide->publicGuide(), $topics, $state['turns'] ?? []);
            $action = is_string($parsed['intent'] ?? null) ? $parsed['intent'] : 'help';
            if (in_array($parsed['focus'] ?? null, TuVanBaoGia::FOCUS, true)) {
                $focus ??= $parsed['focus'];
            }
            if ($action === 'quote') {
                if ($quoteFollowUp && ($answer = TuVanBaoGia::hoiTiep($roomNames, $quotes, $previous, $focus))) {
                    return $answer;
                }
                $action = 'search';
            }
            if ($action === 'out_of_scope') {
                return $this->scopeReply();
            }
            if ($parsed === null) {
                if (! $requestRooms && ! $hasStay && ($time = $guide->gioDen($normalized, $topics))) {
                    $session->put('tu_van.topics', [$time['topic']]);

                    return Arr::except($time, 'topic');
                }
                $serviceTopics = $matched ?: $topics;
                if ($service = $guide->giaDichVu($words, $serviceTopics)) {
                    $session->put('tu_van.topics', $serviceTopics);

                    return $service;
                }
                $action = match (true) {
                    (bool) preg_match('/\b(?:khuyen mai|ma giam gia|ma uu dai)\b/', $words) && ! $hasStay => 'promo',
                    (bool) preg_match('/\b(?:lien he|goi le tan|hotline|zalo)\b/', $words) => 'contact',
                    (bool) preg_match('/\b(?:thanh toan|vnpay)\b/', $words) => 'cach_thanh_toan',
                    (bool) preg_match('/\b(?:doi|doi lai|doi sang|doi qua|sua|chuyen) (?:ngay|lich)\b/', $words) && ! $previous => 'doi_huy',
                    $requestRooms, ($refine || $hasStay || $focus === 'o_chung') && $onlyRoomTopics => 'search',
                    isset($hints['type']) && ($previous || isset($hints['start'])) && ! preg_match('/\b(?:tien nghi|toi da|co gi)\b/', $words) => 'search',
                    ! empty($matched) => 'hotel',
                    (bool) preg_match('/\b(?:coc|chinh sach|huy|doi ngay|gio (nhan|tra))\b/', $words) => 'policy',
                    ! empty($hints) => 'search',
                    (bool) preg_match('/\b(?:loai phong|tien nghi|co phong nao)\b/', $words) => 'catalog',
                    default => 'offline',
                };
            } elseif (in_array($action, ['help', 'catalog'], true) && ($requestRooms || ($onlyRoomTopics && ($hasStay || $refine)))) {
                $action = 'search';
            }
            if ($action === 'search') {
                $criteria = TieuChiTuVan::capNhat($previous, $parsed ?? [], $hints, $words);
                if ($focus === 'o_chung' && ! isset($hints['rooms'])) {
                    $criteria['rooms'] = 1;
                }
                if ($cheaper) {
                    $reference = $quotes[0] ?? $state['comparison'] ?? null;
                    // "Rẻ hơn Family" dùng Family làm mốc, còn "Standard có rẻ hơn" lọc Standard.
                    $compareType = isset($hints['type']) && preg_match('/\bhon (?:loai )?(?:phong )?'.preg_quote(TieuChiTuVan::chuanHoa($hints['type']), '/').'\b/', $words);
                    if ($compareType) {
                        $reference = collect($quotes)->firstWhere('name', $hints['type']);
                    } elseif (($hints['rooms'] ?? 0) > 1 && str_contains($words, 'phong cung duoc')) {
                        $reference = collect($quotes)->firstWhere('rooms', 1) ?? $reference;
                    }
                    if (! isset($hints['type']) || $compareType) {
                        unset($criteria['type']);
                    }
                }
            }
            $generated = $parsed['reply'] ?? null;
            $hasReply = is_string($generated) && trim($generated) !== '' && mb_strlen($generated) <= 1800;
            if (! in_array($action, ['search', 'payment'], true) && ($action === 'hotel' || ($hasReply && ! empty($parsed['topics'])) || ($matched && in_array($action, ['help', 'offline'], true)))) {
                $ids = $parsed['topics'] ?? [];
                $ids = array_values(array_intersect(array_filter(is_array($ids) ? $ids : [], 'is_string'), array_keys($guide->topics())));
                $ids = $ids ?: $matched;
                $session->put('tu_van.topics', $ids);
                $serviceDetails = $parsed === null && (bool) preg_grep('/^dv_/', $ids)
                    && preg_match('/\b(?:may gio|bao gom|bao an|mien phi|di kem|o dau|thuc don|mon gi)\b/', $normalized);
                $answer = $guide->answer($ids, ($parsed['unconfirmed'] ?? false) === true || $serviceDetails);
                $protected = array_intersect($ids, ['cho_coc', 'het_han_coc', 'hoan_tien', 'khong_den', 'doi_huy', 'coc', 'cach_thanh_toan', 'rut_don', 'otp', 'giam_gia', 'giu_phong']);
                $unknown = array_filter($ids, fn ($id) => config("tu_van.$id") && blank(config("tu_van.$id.noi_dung")));
                if (! $protected && ! $unknown && $hasReply && ($ids || ($parsed['unconfirmed'] ?? false) === true)) {
                    $answer['text'] = trim($generated);
                }

                return $answer;
            }
            $session->forget('tu_van.topics');
            if ($hasReply && in_array($action, ['greeting', 'help', 'advice'], true) && empty($parsed['topics'])) {
                return ['text' => trim($generated), 'contact' => ($parsed['unconfirmed'] ?? false) === true];
            }
        } elseif ($action === 'search') {
            $criteria = $request->only(TieuChiTuVan::FIELDS);
            $reference = $state['comparison'] ?? null;
        }
        if ($action === 'payment') {
            $action = 'cho_coc';
        }
        if (in_array($action, ['dich_vu', 'doi_huy', 'cho_coc', 'cach_thanh_toan'], true)) {
            $session->put('tu_van.topics', [$action]);

            return app(ThongTinTuVan::class)->answer([$action]);
        }
        if ($action === 'search') {
            try {
                return $this->search($request, $criteria, $owner, $reference, $focus ?? $state['focus'] ?? null);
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
            'promo' => ['text' => 'Nếu có mã ưu đãi, nhập mã cùng ngày ở bên dưới để xem giá sau giảm. Quyền lợi thành viên được tính theo tài khoản đang đăng nhập.', 'form' => true],
            'reset' => ['text' => 'Đã bắt đầu lại.'],
            'greeting' => ['text' => 'Chào anh/chị! Em có thể hỗ trợ gì cho chuyến đi của mình ạ?'],
            'offline' => ['text' => 'Anh/chị đang muốn tìm phòng, hỏi về dịch vụ hay cần hỗ trợ đơn đã đặt ạ? Nếu đang gặp lỗi, anh/chị cho em biết bước nào và thông báo trên màn hình nhé.', 'contact' => true],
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

    private function search(Request $request, array $criteria, mixed $owner, ?array $reference = null, ?string $focus = null): array
    {
        $data = Validator::make($criteria, [
            'start' => 'nullable|date_format:Y-m-d|after_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString(), 'end' => 'nullable|date_format:Y-m-d',
            'guests' => 'nullable|integer|between:1,100', 'rooms' => 'nullable|integer|between:1,20',
            'budget' => 'nullable|integer|between:0,999999999999', 'nightly_budget' => 'nullable|integer|between:0,999999999999',
            'nights' => 'nullable|integer|between:1,365', 'coupon' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:120', 'amenity' => 'nullable|string|max:100',
        ], ['integer' => 'Vui lòng nhập số nguyên hợp lệ.', 'between' => 'Số lượng hoặc ngân sách vượt phạm vi tìm kiếm.',
            'start.after_or_equal' => 'Ngày nhận đã qua. Anh/chị muốn nhận phòng ngày nào từ hôm nay trở đi?',
            'date_format' => 'Vui lòng chọn lại ngày nhận và ngày trả.'])->validate();
        $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
        // Form gửi chuỗi, còn câu hỏi qua Gemini thường trả số.
        foreach (['guests', 'rooms', 'nights', 'budget', 'nightly_budget'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = (int) $data[$field];
            }
        }
        if (isset($data['start'], $data['nights']) && ! isset($data['end'])) {
            $data['end'] = CarbonImmutable::parse($data['start'])->addDays($data['nights'])->toDateString();
        }
        if (isset($data['start'], $data['end'])) {
            $days = (int) CarbonImmutable::parse($data['start'])->diffInDays($data['end']);
            if ($days < 1 || $days > 365) {
                unset($data['end'], $data['nights']);
                $request->session()->put('tu_van', ['owner' => $owner, 'criteria' => $data, 'waiting' => 'end']);

                return ['text' => $days < 1 ? 'Ngày trả phải sau ngày nhận. Anh/chị muốn trả phòng ngày nào?' : 'Kỳ nghỉ tối đa 365 đêm.', 'form' => true, 'criteria' => $data];
            }
            $data['nights'] = $days;
        }
        $previous = $request->session()->get('tu_van.criteria', []);
        $stayKeys = ['start', 'end', 'guests'];
        if (Arr::only($data, $stayKeys) != Arr::only($previous, $stayKeys)) {
            $reference = null;
        }
        $request->session()->put('tu_van', ['owner' => $owner, 'criteria' => $data]);
        $missing = array_diff_key(['start' => 'ngày nhận', 'end' => 'ngày trả', 'guests' => 'số khách'], $data);
        if (isset($data['nights'])) {
            unset($missing['end']);
        }
        if ($missing) {
            if ($focus) {
                $request->session()->put('tu_van.focus', $focus);
            }
            if (count($missing) === 1) {
                $request->session()->put('tu_van.waiting', array_key_first($missing));
            }

            return ['text' => 'Anh/chị cho em biết '.implode(', ', $missing).' nhé.', 'form' => true, 'criteria' => $data];
        }

        if (isset($data['rooms']) && $data['guests'] % $data['rooms'] !== 0) {
            return ['text' => "Nhóm {$data['guests']} khách không chia đều được cho {$data['rooms']} phòng. Anh/chị có thể bỏ giới hạn số phòng để tìm lại hoặc nhờ lễ tân hỗ trợ chia riêng.", 'form' => true, 'criteria' => $data, 'contact' => true];
        }
        $search = app(TimPhong::class);
        $prices = app(BaoGiaPhong::class);
        $stock = app(TonPhong::class);
        $common = $search->boLoc(['ngay_nhan' => $data['start'], 'ngay_tra' => $data['end'], 'so_phong' => 1, 'so_khach' => 1,
            'ma_khuyen_mai' => $data['coupon'] ?? null]);
        $nights = $data['nights'];
        $budget = $data['budget'] ?? (isset($data['nightly_budget']) ? $data['nightly_budget'] * $nights : null);
        $cards = [];
        foreach (LoaiPhong::where('dang_hoat_dong', true)->get() as $room) {
            if (isset($data['type']) && ! Str::contains($room->ten, $data['type'], true)) {
                continue;
            }
            if (isset($data['amenity']) && ! Str::contains(implode(', ', $room->tien_nghi ?? []), $data['amenity'], true)) {
                continue;
            }
            $minimum = (int) ceil($data['guests'] / max(1, $room->so_khach_toi_da));
            $count = $data['rooms'] ?? $minimum;
            if ($count > 20 || $data['guests'] % $count !== 0 || $count < $minimum) {
                continue;
            }
            // Tra tồn và giá sau giảm trước để phân biệt thiếu phòng với thiếu ngân sách.
            $filter = [...$common, 'so_phong' => $count, 'so_khach' => intdiv($data['guests'], $count)];
            $result = $search->ketQua($room, $filter, $prices, $stock, $request->user());
            if (! ($result['du_cho'] ?? false)) {
                continue;
            }
            $total = $result['bao_gia']['tong_tien'];
            $filter['gia_den'] = $budget;
            $cards[] = ['name' => $room->ten, 'image' => $room->danh_sach_anh[0] ?? null, 'amenities' => $room->tien_nghi ?? [],
                'rooms' => $count, 'perRoom' => $filter['so_khach'], 'total' => $total, 'deposit' => TaoPhieuDatPhong::soTienCoc($total),
                'url' => '/phong/'.$room->id.'?'.http_build_query(Arr::except($filter, ['tien_nghi']))];
        }
        $options = collect($cards)->sortBy('total');
        $arrival = CarbonImmutable::parse($data['start'])->format('d/m/Y');
        $departure = CarbonImmutable::parse($data['end'])->format('d/m/Y');
        $stay = "Từ $arrival đến $departure · $nights đêm · {$data['guests']} khách.";
        $empty = ['form' => true, 'criteria' => $data, 'cards' => [], 'contact' => false];
        if ($options->isEmpty()) {
            $rooms = isset($data['rooms']) ? "{$data['rooms']} phòng" : 'phòng';

            return [...$empty, 'contact' => true, 'text' => "$stay\nEm chưa tìm được $rooms đủ chỗ theo yêu cầu. Anh/chị muốn đổi ngày hoặc cách chia phòng không ạ?"];
        }

        $best = $options->first();
        $money = static fn ($amount) => number_format($amount, 0, ',', '.').' ₫';
        $price = $money($best['total']);
        $summary = "{$best['rooms']} phòng {$best['name']} hết $price cho cả nhóm";
        if ($reference) {
            $prior = "{$reference['rooms']} phòng {$reference['name']} (".$money($reference['total']).')';
            $saving = $reference['total'] - $best['total'];
            if ($saving <= 0) {
                return [...$empty, 'text' => "$stay Chưa có lựa chọn rẻ hơn $prior. Giá thấp nhất theo yêu cầu hiện tại là $price cho cả nhóm."];
            }
            $summary .= ', tiết kiệm '.$money($saving)." so với $prior";
            $options = $options->where('total', '<', $reference['total']);
        }
        if ($budget !== null) {
            if ($best['total'] > $budget) {
                if ($reference) {
                    $request->session()->put('tu_van.comparison', $reference);
                }
                $gap = $money($best['total'] - $budget);
                $limit = $money($budget);
                $text = "$stay\n$summary.\nMức thấp nhất này vẫn vượt $gap so với ngân sách $limit cho cả kỳ.";

                return [...$empty, 'text' => $text, 'suggestedBudget' => $best['total']];
            }
            $options = $options->where('total', '<=', $budget);
        }

        $cards = $options->take(4)->values()->all();
        $text = $reference ? "$stay\n$summary." : TuVanBaoGia::goiY($cards, $data, $focus);

        return ['text' => $text, 'cards' => $cards, 'contact' => false, 'form' => false, 'criteria' => $data];
    }
}
