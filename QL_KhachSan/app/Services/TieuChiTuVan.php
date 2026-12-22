<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TieuChiTuVan
{
    public const FIELDS = ['start', 'end', 'guests', 'rooms', 'nights', 'budget', 'nightly_budget', 'type', 'amenity', 'coupon'];

    public static function chuanHoa(string $message): string
    {
        // Giữ nghĩa của "tới muộn" trước khi bỏ dấu vì "tôi muốn" cũng thành "toi muon".
        $text = Str::ascii(str_replace('tới muộn', 'đến muộn', Str::lower($message)));
        $text = preg_replace('/(?<=\d)\s+k\b/', 'k', $text);
        $text = preg_replace('/\b(?:ko|kh|k|hok|hong|khongg|hem|khum|khoong|k0)\b/', 'khong', $text);
        $text = preg_replace('/\b(?:hom nay|toi nay|dem nay) (?:o|ngu) (?:lai|qua dem) (?:roi )?(?:sang )?mai (?:di|ve|tra phong)\b/', 'hom nay tra phong ngay mai', $text);
        $text = preg_replace('/\b(?:bao tien|nhieu tien|het nhieu|may dong)\b/', 'bao nhieu', $text);
        $text = preg_replace('/\b(?:ck |check-?)(in|out)\b/', 'check $1', $text);

        return Str::squish(preg_replace_callback('/\b(bn|ks|mk|dc|mn|ng|ntn|ck)\b/', fn ($m) => [
            'bn' => 'bao nhieu', 'ks' => 'khach san', 'mk' => 'mat khau', 'dc' => 'duoc',
            'mn' => 'moi nguoi', 'ng' => 'nguoi', 'ntn' => 'nhu the nao', 'ck' => 'chuyen khoan',
        ][$m[1]], $text));
    }

    public static function traLoiNgan(string $text, ?string $waiting): ?string
    {
        if ($waiting === 'guests' && preg_match('/^(\d{1,3}|mot|hai|ba|bon|nam|sau|bay|tam|chin|muoi)(?: thoi| a)?[.! ]*$/', $text, $answer)) {
            return $answer[1].' nguoi';
        }
        if ($waiting === 'end' && preg_match('~^(?:(?:ngay )?mai|ngay (?:kia|mot)|(?:ngay )?\d{1,2}(?:[/-]| thang )\d{1,2}(?:[/-]\d{4})?|\d{4}-\d{2}-\d{2})[.! ]*$~', $text)) {
            return 'tra phong '.$text;
        }

        return null;
    }

    public static function doc(string $text, array $previous, array $topics): array
    {
        $numbers = ['mot' => 1, 'hai' => 2, 'ba' => 3, 'bon' => 4, 'nam' => 5, 'sau' => 6, 'bay' => 7, 'tam' => 8, 'chin' => 9, 'muoi' => 10];
        if (isset($previous['nights'])) {
            $text = preg_replace('/\b(?:trung binh|binh quan|tinh ra) (?:mot|1) dem\b/', 'moi dem', $text);
        }
        $text = preg_replace('~(?<=\d)(\s*(?:trieu|tr|k|nghin|ngan)) (?:mot|1) dem\b~', '$1/dem', $text);
        $text = preg_replace_callback('/\b('.implode('|', array_keys($numbers)).')(?= (?:khach(?! san)|nguoi|be|tre em|con nho|phong|dem|trieu)\b)/',
            fn ($m) => (string) $numbers[$m[1]], $text);
        $hints = self::ngayO($text, $previous);
        $adults = preg_match('/\b(\d{1,3})\s*(?:nguoi lon|nglon)\b/', $text, $a);
        $children = preg_match('/\b(\d{1,3})\s*(?:be|tre(?: em)?|con nho)\b/', $text, $c);
        $couple = preg_match('/\b(?:(?:2|hai) vo chong|vo chong (?:toi|tui|minh|em)|cap doi|(?:2|hai) dua (?:minh|em|toi|tui)|(?:2|hai) chung (?:minh|em|toi|tui))\b/', $text);
        if (preg_match('/\b(?:(them|bot|giam) )?(\d{1,3})\s*(?:nguoi(?! lon)|ng|khach(?! san))\b/', $text, $m)) {
            $hints['guests'] = self::soLuong($m, $previous['guests'] ?? null);
        } elseif (($adults || $couple) && ($children || ! preg_match('/\b(?:cac con|di cung|co con|va con|be|tre|them nguoi|bo me|ban be|khong phai)\b|\+/', $text))) {
            $hints['guests'] = ($adults ? (int) $a[1] : 2) + ($children ? (int) $c[1] : 0);
        } elseif (preg_match('/\b(?:di|o|chi co) (?:mot|1) minh\b/', $text) && ! $children) {
            $hints['guests'] = 1;
        }
        if (preg_match('/\b(?:(them|bot|giam) )?(\d{1,3})\s*phong\b/', $text, $m)) {
            $hints['rooms'] = self::soLuong($m, $previous['rooms'] ?? null);
        }
        if (preg_match('/\b(?:(them|bot|giam) )?(\d{1,3})\s*dem\b/', $text, $m)) {
            $hints['nights'] = self::soLuong($m, $previous['nights'] ?? null);
        } elseif (preg_match('/\b\d+n(\d+)d\b/', $text, $m)) {
            $hints['nights'] = (int) $m[1];
        }
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(trieu|tr|k|nghin|ngan)(\d{1,3})?\b/', $text, $m)) {
            $value = (float) str_replace(',', '.', $m[1]);
            if (isset($m[3])) {
                $value += (float) ('0.'.$m[3]);
            }
            $money = (int) round($value * (str_starts_with($m[2], 'tr') ? 1000000 : 1000));
        } elseif (preg_match('/\b(\d{1,3}(?:[.,]\d{3})+|\d{5,9})\s*(?:d|vnd|dong)\b/', $text, $m)) {
            $money = (int) preg_replace('/\D/', '', $m[1]);
        }
        if (isset($money)) {
            $perNight = preg_match('~(?:/|moi |mot )\s*(?:1 )?(?:dem|ngay)\b~', $text);
            $hints[$perNight ? 'nightly_budget' : 'budget'] = $money;
        }
        $types = array_filter($topics, fn ($id) => str_starts_with($id, 'phong_'), ARRAY_FILTER_USE_KEY);
        if (count($types) === 1) {
            $hints['type'] = reset($types)[0];
        }

        return $hints;
    }

    private static function soLuong(array $match, ?int $previous): int
    {
        $number = (int) $match[2];

        return match ($match[1]) {
            'them' => $previous + $number,
            'bot', 'giam' => $previous - $number,
            default => $number,
        };
    }

    private static function ngayO(string $text, array $previous): array
    {
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
        $pattern = '~\b(?:\d{4}-\d{1,2}-\d{1,2}|\d{1,2}(?:[/-]| thang )\d{1,2}(?:(?:[/-]| nam )\d{4})?|hom nay|toi nay|dem nay|(?<!khuyen )(?<!ngay )mai|ngay mai|ngay (?:mot|kia))\b~';
        preg_match_all($pattern, $text, $dates, PREG_OFFSET_CAPTURE);
        if (count($dates[0]) > 2 || preg_match('/\b(?:hay|hoac) (?:ngay |hom |mai\b)/', $text)) {
            return [];
        }
        $result = [];
        foreach ($dates[0] as [$token, $offset]) {
            $before = substr($text, 0, $offset);
            $isEnd = isset($result['start']) || preg_match('/\b(?:tra(?: phong)?|check out|den het|o den)(?: vao| ngay| hom)* $/', $before);
            $value = match ($token) {
                'hom nay', 'toi nay', 'dem nay' => $today,
                'mai', 'ngay mai' => $today->addDay(),
                'ngay mot', 'ngay kia' => $today->addDays(2),
                default => null,
            };
            if (! $value) {
                $parts = array_map('intval', preg_split('/\D+/', $token));
                if (preg_match('/^\d{4}-/', $token)) {
                    [$year, $month, $day] = $parts;
                } else {
                    [$day, $month] = $parts;
                    $year = $parts[2] ?? $today->year;
                }
                if (! checkdate($month, $day, $year)) {
                    throw ValidationException::withMessages(['start' => 'Ngày này không hợp lệ. Anh/chị cho em xin lại ngày theo dạng ngày/tháng/năm nhé.']);
                }
                $value = $today->setDate($year, $month, $day);
                $base = $isEnd ? ($result['start'] ?? $previous['start'] ?? $today->toDateString()) : $today->toDateString();
                if (count($parts) === 2) {
                    $year = (int) substr($base, 0, 4);
                    if ((! $isEnd && $value->isBefore($today)) || ($isEnd && $month < (int) substr($base, 5, 2))) {
                        $year++;
                    }
                    if (! checkdate($month, $day, $year)) {
                        throw ValidationException::withMessages(['start' => 'Anh/chị vui lòng kiểm tra lại ngày và năm của chuyến đi.']);
                    }
                    $value = $value->setYear($year);
                }
            }
            $result[$isEnd ? 'end' : 'start'] = $value->toDateString();
        }

        return $result;
    }

    public static function capNhat(array $previous, array $parsed, array $hints, string $text): array
    {
        // Gemini có thể chỉ trả các trường thay đổi. Giữ tiêu chí cũ trừ khi khách bỏ hoặc thay thế.
        $changes = array_filter(Arr::only($parsed, self::FIELDS), fn ($v) => $v !== null && $v !== '');
        $clear = is_array($parsed['clear'] ?? null) ? array_intersect(self::FIELDS, array_filter($parsed['clear'], 'is_string')) : [];
        // Đôi khi mô hình điền 0 cho trường không được hỏi hoặc suy ra hạn mức từ báo giá cũ.
        $mentionsMoney = preg_match('/\b(?:trieu|nghin|ngan|dong|vnd|tr|[0-9]+(?:tr\d*|k|d)|\d{5,12}|\d{1,3}(?: \d{3})+)\b/', $text);
        foreach (['budget', 'nightly_budget'] as $field) {
            if (($previous && ! $mentionsMoney) || (isset($changes[$field]) && (int) $changes[$field] === 0)) {
                unset($changes[$field]);
            }
        }
        if ($previous && isset($hints['start']) && preg_match('/^(?:vay |the )?(?:ngay mai|mai|hom nay|toi nay|ngay kia)(?: (?:toi|tui|minh|em|di|o|nhan|phong|luon|duoc|khong|nhe|a))*$/', $text)) {
            $changes = $clear = [];
        }
        if (preg_match('/\b(?:bo|khong (?:can|gioi han)) (?:(?:loc|gioi han) )?(?:gia|ngan sach)|gia nao cung (?:duoc|ok)\b/', $text)) {
            $clear = [...$clear, 'budget', 'nightly_budget'];
        }
        if (preg_match('/\b(?:loai (?:nao|gi) cung duoc|bo (?:loai phong|loc phong))\b/', $text)) {
            $clear[] = 'type';
        }
        if (preg_match('/\b(?:bo (?:gioi han )?so phong|chia sao cung duoc|(?:chia|tach)(?: ra| phong)? (?:cung )?(?:duoc|ok))\b/', $text) && ! isset($hints['rooms'])) {
            $clear[] = 'rooms';
        }
        $data = Arr::except(array_replace($previous, $changes, $hints), $clear);
        if (isset($hints['nightly_budget']) || (! isset($hints['budget']) && isset($changes['nightly_budget']))) {
            unset($data['budget']);
        } elseif (isset($changes['budget']) || isset($hints['budget'])) {
            unset($data['nightly_budget']);
        }
        $newStart = ($data['start'] ?? null) !== ($previous['start'] ?? null);
        $newNights = ($data['nights'] ?? null) !== ($previous['nights'] ?? null);
        $newEnd = isset($changes['end']) && $changes['end'] !== ($previous['end'] ?? null);
        if (isset($hints['end']) || ($newEnd && ! isset($hints['nights']))) {
            unset($data['nights']);
        } elseif ($newStart || $newNights) {
            unset($data['end']);
        }

        return $data;
    }
}
