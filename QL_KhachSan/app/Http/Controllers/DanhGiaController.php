<?php

namespace App\Http\Controllers;

use App\Services\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DanhGiaController extends Controller
{
    public function danhGia(Request $request, string $ma)
    {
        abort_unless($request->user()->vai_tro === 'khach_hang', 403);
        $data = $request->validate(['so_sao' => ['required', 'integer', 'between:1,5'],
            'binh_luan' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $ma, $data) {
            $booking = DB::table('phieu_dat_phong')->where('ma', $ma)->lockForUpdate()->firstOrFail();
            $owned = DB::table('khach_hang')->where('id', $booking->khach_hang_id)
                ->where('nguoi_dung_id', $request->user()->id)->exists();
            abort_unless($owned, 403);
            if ($booking->trang_thai !== 'da_hoan_tat' || $booking->so_sao !== null) {
                throw ValidationException::withMessages(['so_sao' => 'Chỉ đánh giá một lần cho đơn đã hoàn tất.']);
            }
            DB::table('phieu_dat_phong')->where('id', $booking->id)->update([...$data,
                'thoi_diem_danh_gia' => now('UTC')]);
            app(NhatKyThaoTac::class)->ghi('danh_gia_don', 'phieu_dat_phong', $booking->id,
                $request->user()->id, [], $data, $booking->id);
        });

        return back()->with('status', 'Đã gửi đánh giá.');
    }

    public function phanHoi(Request $request, int $phieu)
    {
        $data = $request->validate(['noi_dung_phan_hoi' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $phieu, $data) {
            $booking = DB::table('phieu_dat_phong')->where('id', $phieu)->lockForUpdate()->firstOrFail();
            if ($booking->so_sao === null) {
                throw ValidationException::withMessages(['noi_dung_phan_hoi' => 'Đơn chưa có đánh giá.']);
            }
            DB::table('phieu_dat_phong')->where('id', $phieu)->update([...$data,
                'nguoi_phan_hoi_id' => $request->user()->id]);
            app(NhatKyThaoTac::class)->ghi('phan_hoi_danh_gia', 'phieu_dat_phong', $phieu,
                $request->user()->id, ['noi_dung' => $booking->noi_dung_phan_hoi], $data, $phieu);
        });

        return back()->with('status', 'Đã lưu phản hồi.');
    }
}
