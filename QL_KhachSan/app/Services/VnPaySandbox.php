<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VnPaySandbox
{
    public function __construct(private GiaoDichTonPhong $locks, private NhatKyThaoTac $audit) {}

    public static function sanSang(): bool
    {
        return filled(config('vnpay.tmn_code')) && filled(config('vnpay.hash_secret'));
    }

    private function ky(array $fields): string
    {
        unset($fields['vnp_SecureHash'], $fields['vnp_SecureHashType']);
        ksort($fields);

        return hash_hmac('sha512', http_build_query($fields, '', '&', PHP_QUERY_RFC1738), config('vnpay.hash_secret'));
    }

    public function batDau(int $bookingId, int $ownerId, string $ip): string
    {
        abort_unless(self::sanSang(), 503, 'Cổng thanh toán chưa được cấu hình.');
        $typeIds = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)->pluck('loai_phong_id')->all();
        abort_if($typeIds === [], 404);

        $payment = $this->locks->chay($typeIds, function () use ($bookingId, $ownerId) {
            $booking = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
                ->where('p.id', $bookingId)->select('p.*', 'k.nguoi_dung_id')->lockForUpdate()->first();
            abort_unless($booking && (int) $booking->nguoi_dung_id === $ownerId, 404);
            if ($booking->trang_thai !== 'cho_xu_ly' || $booking->han_giu_cho <= now('UTC')->toDateTimeString()) {
                throw ValidationException::withMessages(['coc' => 'Phiếu không còn trong thời gian chờ cọc.']);
            }
            $paid = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
                ->where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->exists();
            if ($paid) {
                throw ValidationException::withMessages(['coc' => 'Phiếu đã ghi nhận cọc.']);
            }
            $pending = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $bookingId)
                ->where('loai', 'dat_coc')->where('phuong_thuc', 'cong_thanh_toan')
                ->where('trang_thai', 'cho_xu_ly')->orderByDesc('id')->first();
            if ($pending) {
                return [$booking, $pending];
            }
            $total = (int) DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
                ->where('d.phieu_dat_phong_id', $bookingId)
                ->selectRaw('SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai) AS tong')->value('tong');
            $amount = TaoPhieuDatPhong::soTienCoc($total);
            if ($amount <= 0 || $amount > 9999999999) {
                throw ValidationException::withMessages(['coc' => 'Số tiền cọc không hợp lệ cho cổng thanh toán.']);
            }
            $code = 'C'.strtoupper(Str::random(30));
            $id = DB::table('giao_dich_thanh_toan')->insertGetId([
                'phieu_dat_phong_id' => $bookingId, 'ma_yeu_cau_giao_dich' => $code,
                'loai' => 'dat_coc', 'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => 'VNPAY',
                'so_tien' => $amount, 'trang_thai' => 'cho_xu_ly',
            ]);
            $this->audit->ghi('tao_yeu_cau_coc_online', 'giao_dich_thanh_toan', $id, $ownerId, [],
                ['ma_yeu_cau_giao_dich' => $code, 'so_tien' => $amount], $bookingId);

            return [$booking, DB::table('giao_dich_thanh_toan')->find($id)];
        });

        [$booking, $row] = $payment;
        $created = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $expires = CarbonImmutable::parse($booking->han_giu_cho, 'UTC')->setTimezone('Asia/Ho_Chi_Minh');
        $fields = [
            'vnp_Version' => '2.1.0', 'vnp_Command' => 'pay', 'vnp_TmnCode' => config('vnpay.tmn_code'),
            'vnp_Amount' => (string) ((int) $row->so_tien * 100), 'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $row->ma_yeu_cau_giao_dich, 'vnp_OrderInfo' => 'Coc phong '.$booking->ma,
            'vnp_OrderType' => 'other', 'vnp_Locale' => 'vn', 'vnp_ReturnUrl' => route('payment.vnpay.return'),
            'vnp_IpAddr' => $ip, 'vnp_CreateDate' => $created->format('YmdHis'),
            'vnp_ExpireDate' => $expires->format('YmdHis'),
        ];
        $fields['vnp_SecureHash'] = $this->ky($fields);

        return config('vnpay.pay_url').'?'.http_build_query($fields, '', '&', PHP_QUERY_RFC1738);
    }

    public function thongBao(array $fields): array
    {
        if (! self::sanSang() || ! preg_match('/^[a-f0-9]{128}$/i', (string) ($fields['vnp_SecureHash'] ?? ''))
            || ! hash_equals($this->ky($fields), strtolower($fields['vnp_SecureHash']))) {
            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }
        if (($fields['vnp_TmnCode'] ?? null) !== config('vnpay.tmn_code')
            || ! preg_match('/^\d{1,12}$/', (string) ($fields['vnp_Amount'] ?? ''))
            || empty($fields['vnp_TxnRef']) || ! isset($fields['vnp_ResponseCode'], $fields['vnp_TransactionStatus'])) {
            return ['RspCode' => '99', 'Message' => 'Invalid input'];
        }
        $row = DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', $fields['vnp_TxnRef'])->first();
        if (! $row || $row->nha_cung_cap !== 'VNPAY' || $row->loai !== 'dat_coc') {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }
        if ((string) ((int) $row->so_tien * 100) !== (string) $fields['vnp_Amount']) {
            return ['RspCode' => '04', 'Message' => 'Invalid amount'];
        }
        $success = $fields['vnp_ResponseCode'] === '00' && $fields['vnp_TransactionStatus'] === '00';
        if ($success && ! preg_match('/^[A-Za-z0-9]{1,150}$/', (string) ($fields['vnp_TransactionNo'] ?? ''))) {
            return ['RspCode' => '99', 'Message' => 'Missing transaction number'];
        }
        $typeIds = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $row->phieu_dat_phong_id)->pluck('loai_phong_id')->all();
        if ($typeIds === []) {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }

        return $this->locks->chay($typeIds, function () use ($row, $fields, $success) {
            $booking = DB::table('phieu_dat_phong')->where('id', $row->phieu_dat_phong_id)->lockForUpdate()->first();
            $payment = DB::table('giao_dich_thanh_toan')->where('id', $row->id)->lockForUpdate()->first();
            if (! $booking || ! $payment || $payment->trang_thai === 'thanh_cong') {
                return ['RspCode' => '02', 'Message' => 'Already processed'];
            }
            if ($payment->trang_thai === 'that_bai' && ! $success) {
                return ['RspCode' => '02', 'Message' => 'Already processed'];
            }
            if ($success) {
                $reference = $fields['vnp_TransactionNo'];
                if (DB::table('giao_dich_thanh_toan')->where('nha_cung_cap', 'VNPAY')->where('ma_tham_chieu', $reference)->exists()) {
                    return ['RspCode' => '02', 'Message' => 'Transaction already used'];
                }
            }
            $status = $success ? 'thanh_cong' : 'that_bai';
            DB::table('giao_dich_thanh_toan')->where('id', $row->id)->update([
                'trang_thai' => $status, 'ma_tham_chieu' => $success ? $fields['vnp_TransactionNo'] : null,
                'thoi_diem_thanh_toan' => $success ? now('UTC') : null,
            ]);
            $this->audit->ghi('ket_qua_coc_vnpay', 'giao_dich_thanh_toan', $row->id, null,
                ['trang_thai' => $payment->trang_thai], ['trang_thai' => $status,
                    'ma_tham_chieu' => $success ? $fields['vnp_TransactionNo'] : null], $booking->id);
            if ($success) {
                $onTime = $booking->trang_thai === 'cho_xu_ly' && $booking->han_giu_cho > now('UTC')->toDateTimeString();
                $alreadyPaid = DB::table('giao_dich_thanh_toan')->where('phieu_dat_phong_id', $booking->id)
                    ->where('loai', 'dat_coc')->where('trang_thai', 'thanh_cong')->where('id', '<>', $row->id)->exists();
                if ($onTime && ! $alreadyPaid) {
                    DB::table('phieu_dat_phong')->where('id', $booking->id)->update(['trang_thai' => 'cho_xac_nhan', 'han_giu_cho' => null]);
                    $this->audit->ghi('xac_nhan_coc', 'phieu_dat_phong', $booking->id, null,
                        ['trang_thai' => 'cho_xu_ly'], ['trang_thai' => 'cho_xac_nhan'], $booking->id);
                } else {
                    if ($booking->trang_thai === 'cho_xu_ly' && $booking->han_giu_cho <= now('UTC')->toDateTimeString()) {
                        $details = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $booking->id)->pluck('id');
                        DB::table('dem_luu_tru')->whereIn('chi_tiet_dat_phong_id', $details)
                            ->where('trang_thai', 'da_giu_cho')->update(['trang_thai' => 'da_tra_cho', 'phong_duoc_xep_id' => null]);
                        DB::table('phieu_dat_phong')->where('id', $booking->id)->update(['trang_thai' => 'het_han']);
                        $this->audit->ghi('het_han_giu_cho', 'phieu_dat_phong', $booking->id, null,
                            ['trang_thai' => 'cho_xu_ly'], ['trang_thai' => 'het_han'], $booking->id);
                    }
                    $refundId = DB::table('giao_dich_thanh_toan')->insertGetId([
                        'phieu_dat_phong_id' => $booking->id, 'ma_yeu_cau_giao_dich' => 'R'.Str::random(30),
                        'loai' => 'hoan_tien', 'phuong_thuc' => 'cong_thanh_toan', 'nha_cung_cap' => 'VNPAY',
                        'giao_dich_goc_id' => $row->id, 'so_tien' => $row->so_tien, 'trang_thai' => 'cho_xu_ly',
                    ]);
                    $this->audit->ghi('doi_soat_coc_muon', 'giao_dich_thanh_toan', $refundId, null, [],
                        ['giao_dich_goc_id' => $row->id, 'so_tien' => $row->so_tien,
                            'ly_do' => 'Cọc đến sau hạn hoặc trùng cọc; cần đối soát và hoàn qua cổng'], $booking->id);
                }
            }

            return ['RspCode' => '00', 'Message' => 'Confirm Success'];
        });
    }
}
