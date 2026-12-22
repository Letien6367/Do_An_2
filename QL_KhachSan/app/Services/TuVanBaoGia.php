<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class TuVanBaoGia
{
    public const FOCUS = ['so_sanh', 'tiet_kiem', 'moi_nguoi', 'moi_dem', 'nguoi_dem', 'coc', 'con_lai', 'o_chung'];

    private static function tien(int $amount): string
    {
        return number_format($amount, 0, ',', '.').' ₫';
    }

    private static function ten(array $card): string
    {
        return "{$card['rooms']} phòng {$card['name']}";
    }

    private static function soSanh(array $first, array $second): string
    {
        $gap = $second['total'] - $first['total'];
        $lead = '';
        if ($first['rooms'] > 1 && $second['rooms'] === 1) {
            $lead = 'Nếu muốn ở chung, ';
        } elseif ($first['rooms'] === $second['rooms']) {
            $normalize = static fn ($item) => str_replace(['máy lạnh', 'wi-fi'], ['điều hòa', 'wifi'], Str::lower(trim($item)));
            $included = array_map($normalize, $first['amenities'] ?? []);
            foreach ($second['amenities'] ?? [] as $item) {
                if (filled($item) && ! in_array($normalize($item), $included, true)) {
                    $lead = 'Nếu thích '.Str::lcfirst($item).', ';
                    break;
                }
            }
        }

        return $lead.self::ten($second).($gap === 0 ? ' cũng có giá này.' : ' cao hơn '.self::tien($gap).'.');
    }

    private static function tinh(array $card, string $focus, int $nights): string
    {
        $guests = $card['rooms'] * $card['perRoom'];
        $total = $card['total'];
        if ($focus === 'con_lai') {
            return 'Nếu cọc '.self::tien($card['deposit']).', tiền phòng còn lại là '.self::tien($total - $card['deposit']).'.';
        }
        if ($focus === 'coc') {
            return 'Cọc online '.self::tien($card['deposit']).'.';
        }
        [$divisor, $unit] = match ($focus) {
            'moi_nguoi' => [$guests, 'mỗi người cho cả kỳ'],
            'moi_dem' => [$nights, 'mỗi đêm cho cả nhóm'],
            'nguoi_dem' => [$guests * $nights, 'mỗi người mỗi đêm'],
        };

        return 'Trung bình '.($total % $divisor ? 'khoảng ' : '').self::tien((int) round($total / $divisor))." $unit.";
    }

    // Chỉ gọi sau khi đã kiểm tra tồn, giá sau giảm và ngân sách.
    public static function goiY(array $cards, array $data, ?string $focus): string
    {
        $start = CarbonImmutable::parse($data['start'], 'Asia/Ho_Chi_Minh');
        $end = CarbonImmutable::parse($data['end'])->format('d/m/Y');
        $when = $start->isTomorrow() ? 'ngày mai ' : ($start->isToday() ? 'hôm nay ' : '');
        $first = $cards[0];
        $intro = 'Dạ, '.$when.$start->format('d/m/Y')." còn phòng cho {$data['guests']} khách ở {$data['nights']} đêm, trả ngày $end.";
        $suggestion = self::ten($first).' hết '.self::tien($first['total']).' cho cả kỳ.';
        if (in_array($focus, ['moi_nguoi', 'moi_dem', 'nguoi_dem', 'coc', 'con_lai'], true)) {
            $suggestion .= ' '.self::tinh($first, $focus, $data['nights']);
        } elseif ($focus === 'tiet_kiem' && isset($cards[1])) {
            $suggestion = 'Nếu ưu tiên tiết kiệm, em gợi ý '.$suggestion;
        } elseif (isset($cards[1])) {
            $other = collect($cards)->first(fn ($item) => $item['rooms'] !== $first['rooms']) ?? $cards[1];
            $suggestion .= ' '.self::soSanh($first, $other);
        }

        return $intro."\n".$suggestion;
    }

    public static function trongTam(string $words): ?string
    {
        $perPerson = preg_match('/\b(?:moi nguoi|dau nguoi|chia deu tien|chia tien|moi ban|moi dua|mot nguoi het)\b/', $words);
        $perNight = preg_match('/\b(?:moi dem|mot dem bao nhieu|tinh theo dem|(?:trung binh|binh quan|tinh ra) (?:mot |1 )?dem|moi toi|mot toi bao nhieu)\b/', $words);

        return match (true) {
            (bool) preg_match('/\b(?:con (?:lai|phai tra|phai dong|tra|bao nhieu)|tra not|thanh toan not|bu them)\b/', $words)
                && preg_match('/\b(?:coc|tien phong|tra not|con phai tra|thanh toan not)\b/', $words) => 'con_lai',
            (bool) preg_match('/\bcoc\b/', $words) && preg_match('/\b(?:bao nhieu|nhieu|may tien|bao tien)\b/', $words) => 'coc',
            $perPerson && $perNight => 'nguoi_dem',
            (bool) $perPerson => 'moi_nguoi',
            (bool) $perNight => 'moi_dem',
            (bool) preg_match('/\b(?:so sanh gia|chenh|lech nhau|hon nhau|khac nhau (?:bao nhieu|the nao|cho nao|gi)|dat hon bao nhieu)\b/', $words) => 'so_sanh',
            (bool) preg_match('/\b(?:re nhat|tiet kiem nhat|thap nhat|chon phong nao cho re)\b/', $words) => 'tiet_kiem',
            (bool) preg_match('/\b(?:o chung|khong tach phong|chung mot phong)\b/', $words) => 'o_chung',
            default => null,
        };
    }

    public static function hoiTiep(array $roomNames, array $quotes, array $criteria, ?string $focus): ?array
    {
        if (! $quotes || ! in_array($focus, self::FOCUS, true) || empty($criteria['nights'])) {
            return null;
        }
        $named = array_values(array_filter($quotes, fn ($card) => in_array($card['name'], $roomNames, true)));
        $options = $named ?: $quotes;
        $best = $options[0];
        if ($focus === 'so_sanh') {
            if (count($named) === 1 && isset($quotes[1])) {
                $options = [$quotes[0], $best === $quotes[0] ? $quotes[1] : $best];
                $best = $quotes[0];
            }
            if (! isset($options[1])) {
                return ['text' => 'Anh/chị muốn so giá '.$best['name'].' với loại phòng nào ạ?', 'previous_quotes' => $quotes];
            }
            $text = self::ten($best).' hết '.self::tien($best['total']).' cho cả kỳ. '.self::soSanh($best, $options[1]);
        } elseif ($focus === 'tiet_kiem') {
            $text = self::ten($best).' có giá thấp nhất, tổng '.self::tien($best['total']).' cho cả kỳ.';
            $options = [$best];
        } elseif ($focus === 'o_chung') {
            return null;
        } else {
            $text = implode("\n", array_map(fn ($card) => $card['name'].' · '.self::tinh($card, $focus, $criteria['nights']), $options));
        }

        return ['text' => "Theo báo giá vừa tra\n".$text, 'previous_quotes' => $options];
    }
}
