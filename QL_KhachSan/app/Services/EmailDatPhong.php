<?php

namespace App\Services;

use App\Mail\ThongBaoDatPhong;
use App\Mail\ThongBaoLenHang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailDatPhong
{
    public function __construct(private NhatKyThaoTac $audit) {}

    public function ghiLenHang(object $customer, object $tier, int $nights): void
    {
        $email = $customer->nguoi_dung_id
            ? DB::table('nguoi_dung')->where('id', $customer->nguoi_dung_id)->value('email')
            : $customer->email;
        if (! filter_var($email ?? '', FILTER_VALIDATE_EMAIL)) {
            $this->audit->ghi('email_bo_qua', 'khach_hang', $customer->id, null, [],
                ['loai' => 'len_hang_vip', 'ly_do' => 'Thiếu email hợp lệ']);

            return;
        }
        $eventId = $this->audit->ghi('email_cho_gui', 'khach_hang', $customer->id, null, [], [
            'loai' => 'len_hang_vip', 'email' => $email, 'ten' => $customer->ten,
            'hang' => $tier->ten, 'so_dem' => $nights, 'phan_tram_giam' => $tier->phan_tram_giam,
        ]);
        DB::afterCommit(fn () => $this->guiDangCho($eventId));
    }

    public function ghiChoGui(int $bookingId, string $type): void
    {
        $booking = DB::table('phieu_dat_phong as p')->leftJoin('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
            ->where('p.id', $bookingId)->select('p.id', 'p.ma', 'p.email_lien_he', 'p.ten_lien_he',
                'p.trang_thai', 'k.nguoi_dung_id')->first();
        if (! $booking || ! $booking->email_lien_he) {
            return;
        }
        $period = DB::table('chi_tiet_dat_phong')->where('phieu_dat_phong_id', $bookingId)
            ->selectRaw('MIN(ngay_nhan_phong) as ngay_nhan, MAX(ngay_tra_phong) as ngay_tra')->first();
        $total = (int) DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('d.phieu_dat_phong_id', $bookingId)
            ->selectRaw('COALESCE(SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai), 0) as tong')->value('tong');
        $link = $booking->nguoi_dung_id ? route('bookings.show', $booking->ma) : url('/ho-so/nhan-phieu-tai-quay');
        $eventId = $this->audit->ghi('email_cho_gui', 'phieu_dat_phong', $bookingId, null, [], [
            'loai' => $type, 'email' => $booking->email_lien_he, 'ten' => $booking->ten_lien_he,
            'ma' => $booking->ma, 'ngay_nhan' => $period->ngay_nhan, 'ngay_tra' => $period->ngay_tra,
            'tong_tien_phong' => $total, 'lien_ket' => $link,
        ], $bookingId);
        DB::afterCommit(fn () => $this->guiDangCho($eventId));
    }

    public function guiDangCho(?int $eventId = null): array
    {
        $sent = 0;
        $failed = 0;
        $pending = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_cho_gui')
            ->when($eventId !== null, fn ($query) => $query->where('id', $eventId))->orderBy('id')->get();
        foreach ($pending as $event) {
            $lock = 'hotel-email-'.$event->id;
            $acquired = DB::selectOne('SELECT GET_LOCK(?, 0) as ok', [$lock]);
            if ((int) ($acquired->ok ?? 0) !== 1) {
                continue;
            }
            try {
                if (DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_da_gui')
                    ->where('loai_doi_tuong', 'email_cho_gui')->where('doi_tuong_id', $event->id)->exists()) {
                    continue;
                }
                if (DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'email_bo_qua')
                    ->where('loai_doi_tuong', 'email_cho_gui')->where('doi_tuong_id', $event->id)->exists()) {
                    continue;
                }
                $data = json_decode($event->noi_dung_thay_doi, true)['sau'] ?? [];
                if (! in_array($data['loai'] ?? null, ['xac_nhan', 'huy', 'len_hang_vip'], true)) {
                    DB::transaction(fn () => $this->audit->ghi('email_bo_qua', 'email_cho_gui', $event->id, null,
                        [], ['ly_do' => 'Loại email đã ngừng sử dụng'], $event->phieu_dat_phong_id));

                    continue;
                }
                if (! filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                    $failed++;

                    continue;
                }
                try {
                    $mail = $data['loai'] === 'len_hang_vip'
                        ? new ThongBaoLenHang($data) : new ThongBaoDatPhong($data);
                    Mail::to($data['email'])->send($mail);
                    DB::transaction(fn () => $this->audit->ghi('email_da_gui', 'email_cho_gui', $event->id, null,
                        [], ['loai' => $data['loai'], 'ma' => $data['ma'] ?? null, 'email' => $data['email']], $event->phieu_dat_phong_id));
                    $sent++;
                } catch (Throwable $exception) {
                    DB::transaction(fn () => $this->audit->ghi('email_gui_loi', 'email_cho_gui', $event->id, null,
                        [], ['ma' => $data['ma'] ?? null, 'loai_loi' => class_basename($exception)], $event->phieu_dat_phong_id));
                    $failed++;
                }
            } finally {
                DB::selectOne('SELECT RELEASE_LOCK(?) as ok', [$lock]);
            }
        }

        return ['da_gui' => $sent, 'loi' => $failed];
    }
}
