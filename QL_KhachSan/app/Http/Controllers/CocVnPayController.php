<?php

namespace App\Http\Controllers;

use App\Services\VnPaySandbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CocVnPayController extends Controller
{
    public function batDau(string $ma, Request $request, VnPaySandbox $gateway)
    {
        abort_unless($request->user()?->vai_tro === 'khach_hang', 403);
        $booking = DB::table('phieu_dat_phong')->where('ma', $ma)->firstOrFail();

        return Inertia::location($gateway->batDau($booking->id, $request->user()->id, $request->ip()));
    }

    public function ipn(Request $request, VnPaySandbox $gateway)
    {
        try {
            return response()->json($gateway->thongBao($request->query()));
        } catch (\Throwable $error) {
            report($error);

            return response()->json(['RspCode' => '99', 'Message' => 'Internal error']);
        }
    }

    public function quayVe(Request $request)
    {
        $code = $request->query('vnp_TxnRef');
        $payment = is_string($code) ? DB::table('giao_dich_thanh_toan')->where('ma_yeu_cau_giao_dich', $code)
            ->where('nha_cung_cap', 'VNPAY')->first() : null;
        abort_unless($payment, 404);
        $booking = DB::table('phieu_dat_phong')->where('id', $payment->phieu_dat_phong_id)->firstOrFail();

        return redirect()->route('bookings.show', $booking->ma);
    }
}
