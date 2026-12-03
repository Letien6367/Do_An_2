<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Services\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NhanPhieuTaiQuayController extends Controller
{
    public function create(Request $request)
    {
        abort_unless($request->user()?->vai_tro === 'khach_hang', 403);

        return Inertia::render('NguoiDung/DatPhong/NhanPhieuTaiQuay');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->vai_tro === 'khach_hang', 403);
        $data = $request->validate(['ma' => ['required', 'string', 'regex:/^DP[A-F0-9]{30}$/'],
            'so_dien_thoai' => ['required', 'string', 'max:32'], 'current_password' => ['required', 'string']]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại chưa đúng.']);
        }
        $message = 'Không xác minh được phiếu. Hãy kiểm tra mã, số điện thoại và email đã ghi khi đặt tại quầy.';
        $booking = DB::table('phieu_dat_phong')->where('ma', $data['ma'])->first();
        if (! $booking) {
            throw ValidationException::withMessages(['ma' => $message]);
        }
        DB::transaction(function () use ($booking, $request, $data, $message) {
            $account = KhachHang::where('nguoi_dung_id', $request->user()->id)->firstOrFail();
            $ids = [$account->id, $booking->khach_hang_id];
            sort($ids);
            $locked = KhachHang::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $guest = $locked[$booking->khach_hang_id] ?? null;
            $account = $locked[$account->id] ?? null;
            $lockedBooking = DB::table('phieu_dat_phong')->where('id', $booking->id)->lockForUpdate()->first();
            $email = mb_strtolower(trim($request->user()->email));
            if (! $guest || ! $account || ! $lockedBooking || $guest->nguoi_dung_id !== null
                || (int) $lockedBooking->khach_hang_id !== $guest->id
                || mb_strtolower(trim($guest->email ?? '')) !== $email
                || mb_strtolower(trim($lockedBooking->email_lien_he ?? '')) !== $email
                || $guest->so_dien_thoai !== $data['so_dien_thoai']
                || $lockedBooking->so_dien_thoai_lien_he !== $data['so_dien_thoai']) {
                throw ValidationException::withMessages(['ma' => $message]);
            }
            $codes = DB::table('phieu_dat_phong')->where('khach_hang_id', $guest->id)->pluck('ma')->all();
            DB::table('phieu_dat_phong')->where('khach_hang_id', $guest->id)->update(['khach_hang_id' => $account->id]);
            $guest->delete();
            app(NhatKyThaoTac::class)->ghi('nhan_phieu_tai_quay', 'khach_hang', $account->id,
                $request->user()->id, ['khach_vang_lai_id' => $guest->id], ['ma_phieu' => $codes]);
        }, 3);

        return to_route('bookings.history')->with('status', 'Đã thêm lịch sử đặt tại quầy vào tài khoản.');
    }
}
