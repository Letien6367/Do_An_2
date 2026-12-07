<?php

namespace App\Http\Controllers;

use App\Http\Requests\DoiHuyRequest;
use App\Services\GuiYeuCauDoiHuy;
use Illuminate\Support\Facades\DB;

class YeuCauDoiHuyController extends Controller
{
    public function store(DoiHuyRequest $request, string $ma, GuiYeuCauDoiHuy $service)
    {
        $booking = DB::table('phieu_dat_phong')->where('ma', $ma)->firstOrFail();
        $service->gui($booking->id, $request->user()->id, $request->validated());

        return redirect()->route('bookings.show', $ma)->with('status', 'Đã gửi yêu cầu. Khách sạn sẽ xem xét và thông báo kết quả.');
    }
}
