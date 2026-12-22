<?php

namespace App\Services;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ThongTinTuVan
{
    private array $facts = [];

    private array $services = [];

    public function __construct()
    {
        $this->add('gio', ['giờ nhận phòng', 'giờ trả phòng', 'nhận phòng mấy giờ', 'trả phòng mấy giờ', 'mấy giờ nhận phòng', 'mấy giờ trả phòng', 'check in', 'check out', 'check-in', 'check-out'],
            'Giờ nhận phòng là '.config('khach_san.gio_nhan_phong').', giờ trả phòng là '.config('khach_san.gio_tra_phong').' theo giờ Việt Nam.');
        $checkIn = config('khach_san.gio_nhan_phong');
        $hours = (int) config('khach_san.so_gio_cho_khong_den');
        $start = CarbonImmutable::parse($checkIn, 'Asia/Ho_Chi_Minh');
        $cutoff = $start->addHours($hours);
        $limit = $cutoff->format('H:i').($cutoff->isSameDay($start) ? ' ngày nhận phòng' : ' ngày hôm sau');
        $this->add('ngoai_gio', ['nhận phòng sớm', 'đến sớm', 'check in sớm', 'early check in'],
            "Giờ nhận phòng là $checkIn. Nếu đến sớm trong ngày nhận, lễ tân có thể kiểm tra phòng đã trống và dọn sạch để hỗ trợ. Nếu đến từ ngày hôm trước, anh/chị cần kiểm tra lại lịch và giá cho đêm ở thêm.", true);
        $this->add('tra_muon', ['trả phòng muộn', 'trả phòng trễ', 'check out trễ', 'late check out'],
            'Giờ trả phòng là '.config('khach_san.gio_tra_phong').'. Anh/chị báo lễ tân giờ muốn trả để kiểm tra lịch khách tiếp theo và phụ phí nếu có trước khi ở thêm.', true);
        $this->add('den_tre', ['đến trễ', 'đến muộn', 'nhận phòng trễ', 'nhận phòng muộn', 'check in trễ', 'trễ hẹn'],
            "Đến sau $checkIn chưa đồng nghĩa với mất cọc. Anh/chị nên báo lễ tân giờ dự kiến đến. Sau $hours giờ chờ, tức từ $limit, lễ tân mới có thể đánh dấu khách không đến.", true, true);
        $this->add('khong_den', ['không đến', 'không tới', 'bỏ phòng', 'no show'],
            'Khi lễ tân xác nhận khách không đến, khách sạn chỉ giữ tối đa phần cọc còn lại của phòng đó. Anh/chị không phải đóng thêm phần tiền phòng còn thiếu cho lượt không đến.', history: true);
        $this->add('cho_coc', ['đã cọc', 'cọc rồi', 'đã chuyển khoản', 'bị trừ tiền', 'chờ cọc', 'chờ xác nhận'],
            'Anh/chị mở Đặt phòng của tôi và xem giao dịch đặt cọc. “Chờ xác nhận” là đang đợi nhân viên duyệt đơn. Nếu tài khoản đã bị trừ tiền mà đơn vẫn “Chờ cọc” hoặc chưa ghi nhận tiền, anh/chị khoan thanh toán lại và nhờ lễ tân đối soát.', true, true);
        $this->add('het_han_coc', ['cọc trễ', 'cọc muộn', 'cọc quá hạn', 'đơn hết hạn'],
            'Khi đơn hết hạn giữ chỗ, phòng có thể đã được giải phóng. Nếu đã bị trừ tiền, anh/chị khoan thanh toán lại. Hãy kiểm tra giao dịch trong Đặt phòng của tôi và nhờ lễ tân đối soát khoản cọc đến muộn.', true, true);
        $this->add('hoan_tien', ['hoàn tiền', 'hoàn cọc', 'trả lại cọc', 'lấy lại cọc'],
            'Hủy đơn và hoàn tiền là hai bước riêng. Khoản được hoàn phụ thuộc điều khoản của đơn và số tiền đã thu. Trong chi tiết đơn, anh/chị xem giao dịch “Hoàn tiền”. Nếu còn “Chờ xử lý” hoặc chưa thấy khoản hoàn, lễ tân có thể kiểm tra giúp.', true, true);
        $this->add('cach_thanh_toan', ['cách thanh toán', 'trả tại quầy', 'thanh toán tại quầy', 'có bắt buộc cọc'],
            'Khi đặt trực tuyến, anh/chị có thể chọn trả tại quầy hoặc đặt cọc qua VNPay. Cọc online là '.config('khach_san.phan_tram_coc').'% tiền phòng sau giảm và được trừ vào số tiền cần trả.');
        $this->add('coc', ['tiền cọc', 'đặt cọc', 'cọc bao nhiêu', 'cọc bao nhiêu phần trăm'], 'Nếu chọn cọc online, tiền cọc là '.config('khach_san.phan_tram_coc').'% tiền phòng sau giảm. Thời gian giữ chỗ chờ cọc là '.config('khach_san.so_phut_giu_cho').' phút.');
        $policy = ChinhSachDatPhong::where('dang_hoat_dong', true)->latest('id')->first();
        $terms = $policy ? " Với đơn mới, mốc tính phí là {$policy->so_gio_huy_mien_phi_truoc_khi_nhan} giờ trước giờ nhận phòng. Hủy trước mốc này được miễn phí. Từ mốc này, phí hủy muộn là ".(float) $policy->phan_tram_phi_huy_muon.'% tiền phòng sau giảm.' : '';
        $this->add('doi_huy', ['đổi ngày', 'dời ngày', 'hủy đơn', 'hủy phòng', 'phí hủy', 'hủy đặt phòng', 'hủy miễn phí', 'hủy mất tiền', 'đổi lịch đặt'],
            'Trong Đặt phòng của tôi, mở đơn cần đổi hoặc hủy để xem điều khoản đã áp dụng và gửi yêu cầu nếu đủ điều kiện. Theo dõi kết quả trong chi tiết đơn.'.$terms, history: true);
        $this->add('hoa_don', ['hóa đơn', 'bảng kê', 'biên lai'], 'Khi khách sạn đã lập hóa đơn, anh/chị mở chi tiết đơn và chọn Xem / in hóa đơn.', history: true);
        $this->add('tai_khoan', ['quên mật khẩu', 'đổi mật khẩu', 'đặt lại mật khẩu', 'đăng nhập', 'tài khoản'], 'Nếu đang đăng nhập, anh/chị mở Đổi mật khẩu rồi chọn “Quên mật khẩu hiện tại?” để nhận mã qua email. Nếu đã đăng xuất, chọn “Quên mật khẩu” trên trang Đăng nhập. Chỉ nhập mã trên trang xác minh của website.');
        $this->add('lich_su', ['lịch sử đặt', 'tra cứu đơn', 'đơn của tôi', 'xem đơn ở đâu', 'xem lại đơn', 'quên mã đặt phòng', 'mất mã đặt phòng', 'kiểm tra đơn', 'không thấy đơn', 'xem mã đặt phòng'], 'Đăng nhập bằng tài khoản đã đặt, mở “Đặt phòng của tôi” và chọn đơn để xem mã đặt phòng cùng trạng thái giao dịch.', history: true);
        $this->add('kiem_tra_tao_don', ['đơn đã tạo chưa', 'đơn đã được tạo chưa'], 'Anh/chị mở Đặt phòng của tôi bằng tài khoản vừa đặt, làm mới danh sách rồi tìm đơn theo ngày nhận và trả phòng. Nếu thấy đơn có mã đặt phòng, đơn đã được tạo. Mở chi tiết để xem trạng thái và số tiền đã thu. Nếu vẫn chưa thấy đơn, anh/chị khoan đặt hoặc thanh toán lại và nhắn Zalo khách sạn để kiểm tra.', contact: true, history: true);
        $this->add('danh_gia', ['đánh giá', 'chấm sao'], 'Sau khi đơn hoàn tất, chủ đơn có thể mở chi tiết đơn để chấm sao và viết nhận xét.', history: true);
        $this->add('ho_tro', ['thất lạc', 'để quên', 'báo hỏng', 'khiếu nại', 'mất đồ', 'máy lạnh hư'], 'Anh/chị có thể ghi lại thời điểm, vị trí và mô tả sự việc để khách sạn kiểm tra.', true);
        $this->add('email', ['email khách sạn', 'email lễ tân', 'email liên hệ'], 'Anh/chị có thể gửi email cho khách sạn qua '.config('khach_san.email').'.');
        $this->add('lien_he', ['hotline', 'số điện thoại', 'sđt', 'tổng đài', 'zalo'], 'Số điện thoại và Zalo của khách sạn là '.config('khach_san.hotline').'.', true);
        foreach (config('tu_van') as $id => $item) {
            $this->add($id, $item['tu_khoa'], $item['noi_dung'] ?: 'Em chưa có thông tin xác nhận về '.$item['tu_khoa'][0].'.',
                ! $item['noi_dung'] || ($item['lien_he'] ?? false), $item['lich_su'] ?? false);
        }
        $services = DB::table('dich_vu')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten', 'don_gia', 'don_vi_tinh']);
        $lines = [];
        foreach ($services as $service) {
            $this->services['dv_'.$service->id] = $service;
            $line = $service->ten.' · '.number_format($service->don_gia, 0, ',', '.').' ₫/'.$service->don_vi_tinh;
            $lines[] = $line;
            $name = trim(preg_replace('/\s*\(demo\)/iu', '', $service->ten));
            $aliases = match (Str::lower(Str::ascii($name))) {
                'an sang' => ['bữa sáng', 'breakfast'],
                'giat ui', 'giat la' => ['giặt ủi', 'giặt là', 'giặt đồ', 'laundry'],
                default => [],
            };
            $this->add('dv_'.$service->id, [$name, ...$aliases], $line);
        }
        $this->add('dich_vu', ['dịch vụ', 'phục vụ gì'], $lines ? "Các dịch vụ đang mở:\n".implode("\n", $lines) : 'Danh mục hiện chưa có dịch vụ đang mở.', ! $lines);
        $tiers = DB::table('hang_thanh_vien')->orderBy('so_dem_toi_thieu')->get(['ten', 'so_dem_toi_thieu', 'phan_tram_giam']);
        $this->add('thanh_vien', ['hạng thành viên', 'vip', 'tích đêm', 'lên hạng', 'quyền lợi thành viên', 'đêm tích lũy', 'xem hạng'], "Mở “Hồ sơ” để xem số đêm đã tích lũy và hạng hiện tại.\n".$tiers->map(fn ($t) => "$t->ten · từ $t->so_dem_toi_thieu đêm · giảm ".(float) $t->phan_tram_giam.'% tiền phòng')->implode("\n"));
        $rooms = LoaiPhong::where('dang_hoat_dong', true)->get(['id', 'ten', 'so_khach_toi_da', 'tien_nghi']);
        foreach ($rooms as $room) {
            $this->add('phong_'.$room->id, [$room->ten], $room->ten.' ở tối đa '.$room->so_khach_toi_da.' khách/phòng. Tiện nghi đã công bố: '.implode(', ', $room->tien_nghi ?? []).'.');
        }
        foreach ($rooms->flatMap(fn ($room) => $room->tien_nghi ?? [])->unique()->values() as $amenity) {
            $names = $rooms->filter(fn ($room) => in_array($amenity, $room->tien_nghi ?? [], true))->pluck('ten');
            $this->add('tn_'.substr(sha1($amenity), 0, 12), [$amenity], $amenity.' được liệt kê ở các loại phòng: '.$names->implode(', ').'.');
        }
    }

    private function add(string $id, array $keywords, string $answer, bool $contact = false, bool $history = false): void
    {
        $this->facts[$id] = compact('keywords', 'answer', 'contact', 'history');
    }

    public function topics(): array
    {
        return array_map(fn ($fact) => $fact['keywords'], $this->facts);
    }

    public function publicGuide(): array
    {
        return array_map(fn ($fact) => [$fact['keywords'], $fact['answer']], $this->facts);
    }

    public function match(string $message): array
    {
        $normalize = fn ($s) => ' '.trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($s)))).' ';
        $text = $normalize($message);
        $ids = [];
        foreach ($this->topics() as $id => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $normalize($keyword))) {
                    $ids[] = $id;
                    break;
                }
            }
        }

        return $ids;
    }

    public function basicTopic(string $text): ?string
    {
        // Match the whole question. Extra constraints and follow-up questions need interpretation.
        $text = preg_replace('/^(?:(?:cho (?:toi|tui|minh|em) (?:hoi|biet|xin)|xin hoi|an nhien|khach san|ben minh|hotel) )+/', '', $text);
        $text = preg_replace('/(?: (?:cua khach san|cua an nhien|the|vay|voi|nhe|a|shop))+$/', '', $text);
        $forms = [
            'kiem_tra_tao_don' => '/^(?:(?:(?:tui|toi|minh|em) )?(?:bam|nhan) xac nhan (?:xong )?(?:ma )?man hinh (?:dung im|bi do|bi treo) )?(?:(?:lam sao|cach nao) (?:de )?biet )?don(?: dat phong)? (?:da )?(?:duoc )?(?:tao|ghi nhan)(?: thanh cong)? chua$/',
            'gio' => '/^(?:(?:may gio|may h|khi nao) (?:duoc )?(?:nhan phong|tra phong|check in|check out)|(?:gio )?(?:nhan phong|tra phong|check in|check out|ck in|ck out)(?: (?:la|luc|tu|vao))* (?:may (?:gio|h)|bao nhieu gio)|(?:gio )?(?:check in|nhan phong) (?:va )?(?:check out|tra phong)(?: (?:la )?may gio)?)$/',
            'coc' => '/^(?:(?:tien |dat |phai )?coc(?: truoc)? (?:la )?bao nhieu(?: phan tram)?)$/',
            'dich_vu' => '/^(?:co (?:nhung )?dich vu (?:gi|nao)|danh sach dich vu)$/',
            'hoa_don' => '/^(?:xem|in|lay) hoa don (?:o dau|nhu the nao)$/',
            'tai_khoan' => '/^(?:quen mat khau|dat lai mat khau)(?: (?:thi lam sao|nhu the nao|lam sao))?$/',
        ];
        foreach ($forms as $id => $pattern) {
            if (preg_match($pattern, $text)) {
                return $id;
            }
        }
        foreach ($this->topics() as $id => $keywords) {
            if (config("tu_van.$id") !== null && blank(config("tu_van.$id.noi_dung"))) {
                continue;
            }
            foreach ($keywords as $keyword) {
                $alias = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($keyword))));
                $phrases = [$alias];
                if (str_starts_with($id, 'dv_') || str_starts_with($id, 'tn_')) {
                    $phrases[] = 'co '.$alias.' khong';
                }
                if (str_starts_with($id, 'tn_') && $alias === 'wi fi') {
                    $phrases[] = 'wifi';
                    $phrases[] = 'co wifi khong';
                }
                if (str_starts_with($id, 'dv_')) {
                    $phrases[] = 'gia '.$alias;
                    if (preg_match('/^'.preg_quote($alias, '/').' (?:gia |het )?(?:bao nhieu|nhieu)(?: tien)?$/', $text)) {
                        return $id;
                    }
                }
                if (in_array($text, $phrases, true)) {
                    return $id;
                }
            }
        }

        return null;
    }

    public function tinhHuong(string $text, array $previous): array
    {
        if (preg_match('/\b(?:dang (?:o|luu tru)|da (?:nhan phong|check in))\b.*\b(?:o them|gia han|keo dai)\b/', $text)) {
            return ['gia_han'];
        }
        if (preg_match('/\b(?:otp|gui lai ma|chua nhan duoc ma dat lai mat khau)\b/', $text) && ! str_contains($text, 'vnpay')) {
            return ['otp'];
        }
        if (preg_match('/\b(?:rut yeu cau dat phong|rut don|dat trung don)\b/', $text)) {
            return ['rut_don'];
        }
        if (preg_match('/\b(?:don dat tai quay|da dat tai quay|nhan lich su dat|dat o quay khong thay)\b/', $text)) {
            return ['nhan_phieu'];
        }
        $afterPayment = array_intersect($previous, ['cho_coc', 'het_han_coc', 'doi_huy', 'hoan_tien']);
        $paid = preg_match('/\b(?:(?:da|vua) (?:dat coc|coc|chuyen (?:khoan|tien|coc)|tra tien|thanh toan)|(?:coc|chuyen tien|chuyen khoan|thanh toan|vnpay)(?: qua vnpay)? (?:roi|xong)|tru tien|tru tk|cho coc|cho xac nhan)\b/', $text);
        $cancel = preg_match('/\b(?:huy (?:phong|don|dat|lich)|phi huy|(?:muon|xin|neu|gio|da|toi|tui|minh|ma|khi) huy|huy (?:thi|co|roi|tre|muon|som|duoc))\b/', $text);
        $refund = preg_match('/\b(?:hoan (?:lai |tien |tien dat )?(?:coc|tien)|duoc hoan|lay lai (?:tien )?coc|tien (?:ve|chua ve)|tra lai coc)\b/', $text);
        if ($refund && preg_match('/\b(?:da huy|huy .*roi|bao lau|khi nao|chua|cho xu ly|may ngay)\b/', $text)) {
            return ['hoan_tien'];
        }
        if ($cancel || str_contains($text, 'huy mien phi') || (($afterPayment || $paid) && preg_match('/\bhuy\b/', $text))) {
            return $paid || $refund || $afterPayment || str_contains($text, 'coc') ? ['doi_huy', 'hoan_tien'] : ['doi_huy'];
        }
        if (($paid || $afterPayment || str_contains($text, 'da dat')) && preg_match('/\b(?:doi|doi lai|chuyen|lui) (?:ngay|lich)\b/', $text)) {
            return ['doi_huy'];
        }
        if ($refund || ($afterPayment && preg_match('/\b(?:hoan|lay lai duoc|khi nao tien ve)\b/', $text))) {
            return ['hoan_tien'];
        }
        if (preg_match('/\b(?:het han|qua han|coc (?:tre|muon)|qua \d+ phut)\b/', $text)
            && ($paid || $afterPayment || preg_match('/\b(?:don|coc|giu cho|vnpay)\b/', $text))) {
            return ['het_han_coc'];
        }
        if (preg_match('/\b(?:tra phong|check out)\b.*\b(?:tre|muon|sau \d+|qua gio)\b|\blate check out\b|\btra (?:tre|muon)\b/', $text)) {
            return ['tra_muon'];
        }
        if (preg_match('/\b(?:nhan phong|check in|den|toi) som\b/', $text) && ! preg_match('/\d+ *(?:h|gio)\b/', $text)) {
            return ['ngoai_gio'];
        }
        if (preg_match('/\b(?:(?:den|nhan phong|check in) (?:hoi |bi )?(?:tre|muon)|toi (?:hoi |bi )?tre|tre (?:hen|gio nhan)|sau gio nhan phong|khong kip gio nhan)\b/', $text)) {
            return str_contains($text, 'coc') ? ['den_tre', 'khong_den'] : ['den_tre'];
        }
        if (preg_match('/\b(?:khong (?:den|toi|di duoc|nhan phong)|no show|bo phong)\b/', $text)
            && ! preg_match('/\b(?:khong (?:den|toi) (?:kip|som|muon|tre)|khong nhan phong (?:som|tre))\b/', $text)) {
            return ['khong_den'];
        }
        if (preg_match('/\b(?:quen|doi|dat lai|khong nho|mat) (?:mat khau|pass)\b/', $text)) {
            return ['tai_khoan'];
        }
        if (preg_match('/\b(?:bat buoc (?:phai )?(?:dat )?coc|khong (?:can |muon )?coc|co (?:can|phai) (?:dat )?coc|thanh toan (?:the nao|kieu gi|nhu the nao|tai quay)|tra (?:tien )?tai quay)\b/', $text)) {
            return ['cach_thanh_toan'];
        }
        if (($paid && ! preg_match('/\b(?:den|toi|nhan phong|check in) (?:luc |tam )?\d+/', $text))
            || ($afterPayment && preg_match('/\b(?:van cho|chua thay|chua xac nhan|bi tru|dong lai|chuyen lai)\b/', $text))) {
            return ['cho_coc'];
        }

        return [];
    }

    public function gioDen(string $text, array $previous): ?array
    {
        $arrival = preg_match('/\b(?:den|toi|nhan phong|check in|co mat)\b/', $text);
        $followUp = array_intersect($previous, ['gio', 'ngoai_gio', 'den_tre']);
        if ((! $arrival && ! $followUp) || preg_match('/\b(?:tra phong|check out|an sang|dich vu|gia|thanh toan)\b/', $text)
            || ! preg_match('/\b([01]?\d|2[0-3])\s*(?:h|gio|:)\s*([0-5]\d)?\s*(sang|chieu|toi|dem)?\b/', $text, $time)) {
            return null;
        }
        $hour = (int) $time[1];
        if ($hour < 12 && in_array($time[3] ?? '', ['chieu', 'toi', 'dem'], true)) {
            $hour += 12;
        }
        $clock = sprintf('%02d:%02d', $hour, (int) ($time[2] ?? 0));
        $start = config('khach_san.gio_nhan_phong');
        if ($clock < $start) {
            return ['topic' => 'ngoai_gio', 'text' => "$clock còn sớm hơn giờ nhận phòng $start. Lễ tân cần kiểm tra phòng trống và đã dọn sạch trước khi có thể cho anh/chị nhận sớm.", 'contact' => true];
        }

        return ['topic' => 'den_tre', 'text' => "Nếu đến lúc $clock trong ngày nhận phòng, anh/chị đã đến giờ làm thủ tục từ $start. Anh/chị nên báo trước giờ đến để lễ tân kiểm tra đơn và chuẩn bị đón mình.", 'contact' => true];
    }

    public function giaDichVu(string $text, array $topics): ?array
    {
        $options = array_intersect_key($this->services, array_flip($topics));
        if (count($options) !== 1) {
            return null;
        }
        $service = reset($options);
        $unit = preg_quote(Str::lower(Str::ascii($service->don_vi_tinh)), '/');
        if (! preg_match('/\b(\d{1,3})\s*'.$unit.'\b/', $text, $m) || (int) $m[1] < 1) {
            return null;
        }
        $total = number_format((float) $service->don_gia * (int) $m[1], 0, ',', '.');

        return ['text' => "{$service->ten} · {$m[1]} {$service->don_vi_tinh} hết $total ₫."];
    }

    public function answer(array $ids, bool $unconfirmed = false): array
    {
        $facts = [];
        foreach ($ids as $id) {
            if (is_string($id) && isset($this->facts[$id])) {
                $facts[$id] = $this->facts[$id];
            }
        }
        $lines = array_column($facts, 'answer');
        if (! $lines || $unconfirmed) {
            $lines[] = 'Phần này em chưa có thông tin đã xác nhận.';
        }

        return ['text' => implode("\n\n", $lines), 'contact' => ! $facts || $unconfirmed || in_array(true, array_column($facts, 'contact'), true),
            'history' => in_array(true, array_column($facts, 'history'), true)];
    }
}
