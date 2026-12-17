<?php

namespace App\Services;

use App\Models\ChinhSachDatPhong;
use App\Models\LoaiPhong;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ThongTinTuVan
{
    private array $facts = [];

    public function __construct()
    {
        $this->add('gio', ['giờ nhận phòng', 'giờ trả phòng', 'nhận phòng mấy giờ', 'trả phòng mấy giờ', 'mấy giờ nhận phòng', 'mấy giờ trả phòng', 'check in', 'check out', 'check-in', 'check-out'],
            'Giờ nhận phòng là '.config('khach_san.gio_nhan_phong').', giờ trả phòng là '.config('khach_san.gio_tra_phong').' theo giờ Việt Nam.');
        $this->add('ngoai_gio', ['nhận phòng sớm', 'trả phòng muộn', 'trả phòng trễ', 'early check', 'late check'],
            'Khả năng nhận sớm hoặc trả muộn và phụ phí phụ thuộc vào ngày ở và tình trạng phòng.', true);
        $this->add('coc', ['tiền cọc', 'đặt cọc', 'cọc bao nhiêu', 'cọc bao nhiêu phần trăm'], 'Nếu chọn cọc online, tiền cọc là '.config('khach_san.phan_tram_coc').'% tiền phòng sau giảm. Thời gian giữ chỗ chờ cọc là '.config('khach_san.so_phut_giu_cho').' phút.');
        $policy = ChinhSachDatPhong::where('dang_hoat_dong', true)->latest('id')->value('dieu_khoan');
        $this->add('doi_huy', ['đổi ngày', 'dời ngày', 'hủy đơn', 'hủy phòng', 'phí hủy', 'hoàn cọc'],
            'Trong Đặt phòng của tôi, mở đơn cần đổi hoặc hủy để xem điều khoản đã áp dụng và gửi yêu cầu nếu đủ điều kiện. Theo dõi kết quả trong chi tiết đơn.'.($policy ? ' Điều khoản cho đơn mới: '.$policy : ''), history: true);
        $this->add('hoa_don', ['hóa đơn', 'bảng kê', 'biên lai'], 'Khi khách sạn đã lập hóa đơn, anh/chị mở chi tiết đơn và chọn Xem / in hóa đơn.', history: true);
        $this->add('tai_khoan', ['quên mật khẩu', 'đặt lại mật khẩu', 'đăng nhập', 'tài khoản'], 'Anh/chị chọn Đăng nhập trên đầu trang. Nếu quên mật khẩu, chọn Quên mật khẩu và dùng email đăng ký để nhận mã xác minh.');
        $this->add('lich_su', ['lịch sử đặt', 'tra cứu đơn', 'đơn của tôi'], 'Đăng nhập bằng tài khoản đã đặt, rồi mở Đặt phòng của tôi để xem ngày ở, số tiền đã thu và trạng thái đơn.', history: true);
        $this->add('kiem_tra_tao_don', ['đơn đã tạo chưa', 'đơn đã được tạo chưa'], 'Anh/chị mở Đặt phòng của tôi bằng tài khoản vừa đặt, làm mới danh sách rồi tìm đơn theo ngày nhận và trả phòng. Nếu thấy đơn có mã đặt phòng, đơn đã được tạo. Mở chi tiết để xem trạng thái và số tiền đã thu. Nếu vẫn chưa thấy đơn, anh/chị khoan đặt hoặc thanh toán lại và nhắn Zalo khách sạn để kiểm tra.', contact: true, history: true);
        $this->add('danh_gia', ['đánh giá', 'chấm sao'], 'Sau khi đơn hoàn tất, chủ đơn có thể mở chi tiết đơn để chấm sao và viết nhận xét.', history: true);
        $this->add('ho_tro', ['thất lạc', 'để quên', 'báo hỏng', 'khiếu nại', 'mất đồ', 'máy lạnh hư'], 'Anh/chị có thể ghi lại thời điểm, vị trí và mô tả sự việc để khách sạn kiểm tra.', true);
        $this->add('email', ['email khách sạn', 'email lễ tân', 'email liên hệ'], 'Anh/chị có thể gửi email cho khách sạn qua '.config('khach_san.email').'.');
        $this->add('lien_he', ['hotline', 'số điện thoại', 'sđt', 'tổng đài', 'zalo'], 'Số điện thoại và Zalo của khách sạn là '.config('khach_san.hotline').'.', true);
        foreach (config('tu_van') as $id => $item) {
            $this->add($id, $item['tu_khoa'], $item['noi_dung'] ?: 'Về '.$item['tu_khoa'][0].', em chưa có thông tin chính thức.', !$item['noi_dung']);
        }
        $services = DB::table('dich_vu')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id','ten','don_gia','don_vi_tinh']);
        $lines = [];
        foreach ($services as $service) {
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
        $this->add('dich_vu', ['dịch vụ', 'phục vụ gì'], $lines ? "Các dịch vụ đang mở:\n".implode("\n", $lines) : 'Danh mục hiện chưa có dịch vụ đang mở.', !$lines);
        $tiers = DB::table('hang_thanh_vien')->orderBy('so_dem_toi_thieu')->get(['ten','so_dem_toi_thieu','phan_tram_giam']);
        $this->add('thanh_vien', ['hạng thành viên', 'vip', 'tích đêm', 'lên hạng'], "Quyền lợi theo số đêm tích lũy:\n".$tiers->map(fn ($t) => "$t->ten · từ $t->so_dem_toi_thieu đêm · giảm ".(float) $t->phan_tram_giam.'% tiền phòng')->implode("\n"));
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

    public function answer(array $ids, bool $unconfirmed = false): array
    {
        $facts = array_intersect_key($this->facts, array_flip(array_filter($ids, 'is_string')));
        $lines = array_column($facts, 'answer');
        if (!$lines || $unconfirmed) {
            $lines[] = 'Phần này em chưa có thông tin đã xác nhận.';
        }
        return ['text' => implode("\n\n", $lines), 'contact' => !$facts || $unconfirmed || in_array(true, array_column($facts, 'contact'), true),
            'history' => in_array(true, array_column($facts, 'history'), true)];
    }
}
