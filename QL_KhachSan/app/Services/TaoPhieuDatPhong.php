<?php

namespace App\Services;

use App\Models\KhachHang;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class TaoPhieuDatPhong
{
    public function __construct(private GiaoDichTonPhong $transaction, private TonPhong $stock, private BaoGiaPhong $prices) {}

    public static function capMa(): string
    {
        return 'DP'.strtoupper(bin2hex(random_bytes(15)));
    }

    public static function soTienCoc(int $tongTien): int
    {
        $rate = (int) config('khach_san.phan_tram_coc');

        return intdiv($tongTien, 100) * $rate + intdiv(($tongTien % 100) * $rate + 50, 100);
    }

    public static function dauVanTayBaoGia(array $quote): string
    {
        return hash('sha256', json_encode($quote, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function chuanHoa(array $input, bool $requireHash = true): array
    {
        $today = CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString();
        $data = Validator::make($input, [
            'ten_lien_he' => ['required', 'string', 'max:150'],
            'email_lien_he' => ['nullable', 'email', 'max:254'],
            'so_dien_thoai_lien_he' => ['required', 'string', 'max:32'],
            'yeu_cau_dac_biet' => ['nullable', 'string', 'max:10000'],
            'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
            'phong' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'phong.*.loai_phong_id' => ['required', 'integer', 'exists:loai_phong,id'],
            'phong.*.ngay_nhan' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'phong.*.ngay_tra' => ['required', 'date_format:Y-m-d', 'after:phong.*.ngay_nhan'],
            'phong.*.so_luong' => ['required', 'integer', 'between:1,20'],
            'phong.*.so_khach' => ['required', 'integer', 'between:1,100'],
            'phong.*.danh_sach_khach' => ['required', 'array', 'list'],
            'phong.*.danh_sach_khach.*' => ['required', 'array', 'list'],
            'phong.*.danh_sach_khach.*.*' => ['required', 'string', 'max:150'],
            'phong.*.dich_vu' => ['sometimes', 'array', 'list', 'max:20'],
            'phong.*.dich_vu.*.vi_tri' => ['required', 'integer', 'min:0'],
            'phong.*.dich_vu.*.dich_vu_id' => ['required', 'integer', 'exists:dich_vu,id'],
            'phong.*.dich_vu.*.so_luong' => ['required', 'integer', 'between:1,1000'],
            'bao_gia_hash' => [$requireHash ? 'required' : 'sometimes', 'string', 'size:64', 'regex:/^[a-f0-9]+$/'],
            'chinh_sach_id_xac_nhan' => ['nullable', 'integer'],
        ], ['phong.*.ngay_tra.after' => 'Ngày trả phải sau ngày nhận.'])->validate();
        $data['ma_khuyen_mai'] = isset($data['ma_khuyen_mai']) ? mb_strtoupper(trim($data['ma_khuyen_mai'])) : null;
        foreach ($data['phong'] as $index => $line) {
            if (count($line['danh_sach_khach']) !== (int) $line['so_luong']) {
                throw ValidationException::withMessages(["phong.$index.danh_sach_khach" => 'Cần nhập danh sách khách cho từng phòng.']);
            }
            foreach ($line['danh_sach_khach'] as $roomIndex => $names) {
                if (count($names) < 1 || count($names) > (int) $line['so_khach']) {
                    throw ValidationException::withMessages(["phong.$index.danh_sach_khach.$roomIndex" => 'Số tên khách phải từ 1 đến số khách của phòng.']);
                }
            }
            foreach ($line['dich_vu'] ?? [] as $service) {
                if ($service['vi_tri'] >= $line['so_luong']) {
                    throw ValidationException::withMessages(["phong.$index.dich_vu" => 'Dịch vụ phải gắn với một phòng trong lượt đặt.']);
                }
            }
            if (CarbonImmutable::parse($line['ngay_nhan'])->diffInDays(CarbonImmutable::parse($line['ngay_tra'])) > 365) {
                throw ValidationException::withMessages(["phong.$index.ngay_tra" => 'Kỳ nghỉ tối đa 365 đêm.']);
            }
        }

        return $data;
    }

    public function baoGia(array $data, int $customerId): array
    {
        $quote = $this->prices->tinh(['phong' => array_map(fn ($line) => array_diff_key($line, ['danh_sach_khach' => true, 'dich_vu' => true]), $data['phong']),
            'ma_khuyen_mai' => $data['ma_khuyen_mai'] ?? null], null, $customerId);
        $services = app(DichVuLuuTru::class)->baoGia($data['phong']);
        if ($services !== []) {
            $quote['dich_vu'] = $services;
            $total = 0;
            foreach ($services as $line) {
                if ($line['don_gia'] > intdiv(PHP_INT_MAX - $quote['tong_tien'] - $total, $line['so_luong'])) {
                    throw ValidationException::withMessages(['phong' => 'Tổng tiền dịch vụ vượt giới hạn xử lý.']);
                }
                $total += $line['don_gia'] * $line['so_luong'];
            }
            $quote['tong_dich_vu'] = $total;
            $quote['tong_ca_don'] = $quote['tong_tien'] + $quote['tong_dich_vu'];
        }

        return $quote;
    }

    public function kiemTraTon(array $data): void
    {
        foreach ($data['phong'] as $index => $line) {
            $available = $this->stock->doc((int) $line['loai_phong_id'], $line['ngay_nhan'], $line['ngay_tra']);
            foreach ($available['dem'] as $night) {
                $requested = collect($data['phong'])->filter(fn ($item) => (int) $item['loai_phong_id'] === (int) $line['loai_phong_id']
                    && $item['ngay_nhan'] <= $night['ngay'] && $night['ngay'] < $item['ngay_tra'])
                    ->sum(fn ($item) => (int) $item['so_luong']);
                if ($night['con_lai'] < $requested) {
                    throw ValidationException::withMessages(["phong.$index.so_luong" => 'Không còn đủ phòng trong kỳ. Vui lòng tìm lại.']);
                }
            }
        }
    }

    public function tao(array $input, int $customerId, int $actorId, string $channel, string $code, bool $choCoc = false): array
    {
        if (! in_array($channel, ['truc_tuyen', 'tai_quay'], true) || ! preg_match('/^DP[A-F0-9]{30}$/', $code)) {
            throw new LogicException('Kênh hoặc mã yêu cầu không hợp lệ.');
        }
        if ($choCoc && $channel !== 'truc_tuyen') {
            throw new LogicException('Chỉ đơn trực tuyến được giữ chỗ chờ cọc.');
        }
        $data = $this->chuanHoa($input);
        $actor = User::findOrFail($actorId);
        $customer = KhachHang::findOrFail($customerId);
        if (! $actor->dang_hoat_dong || ($channel === 'truc_tuyen'
                ? $actor->vai_tro !== 'khach_hang' || (int) $customer->nguoi_dung_id !== $actorId
                : ! in_array($actor->vai_tro, ['le_tan', 'quan_tri_vien'], true))) {
            abort(403);
        }
        $payload = [$customerId, $channel, $data];
        if ($choCoc) {
            $payload[] = 'cho_coc';
        }
        $payloadHash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $typeIds = array_column($data['phong'], 'loai_phong_id');
        try {
            return $this->transaction->chay($typeIds, function () use ($data, $customerId, $actorId, $channel, $code, $payloadHash, $choCoc) {
                $existing = DB::table('phieu_dat_phong')->where('ma', $code)->first();
                if ($existing) {
                    return $this->phatLai($existing, $customerId, $channel, $payloadHash);
                }
                $promotion = null;
                if ($data['ma_khuyen_mai']) {
                    $promotion = DB::table('khuyen_mai')->where('ma', $data['ma_khuyen_mai'])->lockForUpdate()->first();
                    if (! $promotion) {
                        throw ValidationException::withMessages(['ma_khuyen_mai' => 'Mã ưu đãi không hợp lệ.']);
                    }
                }
                $lockedCustomer = KhachHang::whereKey($customerId)->lockForUpdate()->firstOrFail();
                DB::table('hang_thanh_vien')->where('id', $lockedCustomer->hang_thanh_vien_id)->lockForUpdate()->firstOrFail();
                $quote = $this->baoGia($data, $customerId);
                if (! hash_equals($data['bao_gia_hash'], self::dauVanTayBaoGia($quote))) {
                    throw ValidationException::withMessages(['bao_gia_hash' => 'Giá hoặc ưu đãi đã thay đổi. Vui lòng xem lại báo giá và xác nhận lần nữa.']);
                }
                $this->kiemTraTon($data);
                $policy = DB::table('chinh_sach_dat_phong')->where('dang_hoat_dong', true)->orderByDesc('id')->lockForUpdate()->first();
                if (! $policy) {
                    throw ValidationException::withMessages(['chinh_sach' => 'Khách sạn chưa công bố chính sách đặt phòng.']);
                }
                if (isset($data['chinh_sach_id_xac_nhan']) && (int) $data['chinh_sach_id_xac_nhan'] !== (int) $policy->id) {
                    throw ValidationException::withMessages(['chinh_sach' => 'Chính sách đã thay đổi. Vui lòng xem lại điều khoản trước khi xác nhận.']);
                }
                $bookingId = DB::table('phieu_dat_phong')->insertGetId([
                    'ma' => $code, 'khach_hang_id' => $customerId, 'kenh_dat' => $channel, 'nguoi_tao_id' => $actorId,
                    'trang_thai' => $choCoc ? 'cho_xu_ly' : ($channel === 'tai_quay' ? 'da_xac_nhan' : 'cho_xac_nhan'),
                    'han_giu_cho' => $choCoc ? now('UTC')->addMinutes((int) config('khach_san.so_phut_giu_cho'))->toDateTimeString() : null,
                    'ten_lien_he' => $data['ten_lien_he'],
                    'email_lien_he' => $data['email_lien_he'] ?? null, 'so_dien_thoai_lien_he' => $data['so_dien_thoai_lien_he'],
                    'yeu_cau_dac_biet' => $data['yeu_cau_dac_biet'] ?? null, 'chinh_sach_id' => $policy->id,
                    'ma_hang_khi_dat' => $quote['ma_hang'], 'phan_tram_giam_theo_hang_khi_dat' => $quote['phan_tram_hang'],
                    'khuyen_mai_id' => $quote['khuyen_mai_id'], 'phan_tram_khuyen_mai_khi_dat' => $quote['phan_tram_khuyen_mai'],
                ]);
                foreach ($quote['phong'] as $index => $line) {
                    foreach ($data['phong'][$index]['danh_sach_khach'] as $position => $names) {
                        $detailId = DB::table('chi_tiet_dat_phong')->insertGetId([
                            'phieu_dat_phong_id' => $bookingId, 'loai_phong_id' => $line['loai_phong_id'],
                            'ngay_nhan_phong' => $line['ngay_nhan'], 'ngay_tra_phong' => $line['ngay_tra'],
                            'so_khach' => $line['so_khach'], 'danh_sach_khach' => json_encode($names, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        ]);
                        foreach ($line['dem'] as $night) {
                            DB::table('dem_luu_tru')->insert([
                                'chi_tiet_dat_phong_id' => $detailId, 'loai_phong_id' => $line['loai_phong_id'],
                                'ngay_luu_tru' => $night['ngay'], 'trang_thai' => 'da_giu_cho',
                                'gia_goc' => $night['gia_goc'], 'tien_giam_theo_hang' => $night['giam_hang'],
                                'tien_giam_khuyen_mai' => $night['giam_ma'],
                            ]);
                        }
                        foreach ($quote['dich_vu'] ?? [] as $serviceLine) {
                            if ($serviceLine['phong_index'] === $index && $serviceLine['vi_tri'] === $position) {
                                app(DichVuLuuTru::class)->ghiMuaKem($detailId, $serviceLine);
                            }
                        }
                    }
                }
                app(NhatKyThaoTac::class)->ghi('tao_phieu_dat_phong', 'phieu_dat_phong', $bookingId, $actorId,
                    [], ['ma' => $code, 'payload_hash' => $payloadHash, 'tong_tien' => $quote['tong_tien']], $bookingId);
                if ($channel === 'tai_quay') {
                    app(EmailDatPhong::class)->ghiChoGui($bookingId, 'xac_nhan');
                }

                return ['id' => $bookingId, 'ma' => $code, 'tong_tien' => $quote['tong_tien'], 'tao_moi' => true];
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = DB::table('phieu_dat_phong')->where('ma', $code)->first();
            if ($existing) {
                return $this->phatLai($existing, $customerId, $channel, $payloadHash);
            }
            throw $exception;
        }
    }

    private function phatLai(object $existing, int $customerId, string $channel, string $payloadHash): array
    {
        $log = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'tao_phieu_dat_phong')->where('doi_tuong_id', $existing->id)
            ->where('loai_doi_tuong', 'phieu_dat_phong')->first();
        $saved = $log ? json_decode($log->noi_dung_thay_doi, true) : null;
        if ((int) $existing->khach_hang_id !== $customerId || $existing->kenh_dat !== $channel
            || ! hash_equals((string) ($saved['sau']['payload_hash'] ?? ''), $payloadHash)) {
            throw ValidationException::withMessages(['ma_yeu_cau' => 'Mã yêu cầu đã gắn với nội dung hoặc khách khác. Vui lòng bắt đầu lần đặt mới.']);
        }

        return ['id' => $existing->id, 'ma' => $existing->ma, 'tong_tien' => (int) $saved['sau']['tong_tien'], 'tao_moi' => false];
    }
}
