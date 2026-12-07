<?php

namespace App\Http\Controllers;

use App\Http\Requests\HangThanhVienRequest;
use App\Models\HangThanhVien;
use App\Services\NhatKyThaoTac;
use App\Services\TichLuyThanhVien;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HangThanhVienController extends Controller
{
    public function index()
    {
        return Inertia::render('QuanTri/HangThanhVien/DanhSach', [
            'thuong' => HangThanhVien::where('ma', 'THUONG')->firstOrFail(),
            'vip' => HangThanhVien::where('ma', 'VIP')->firstOrFail(),
        ]);
    }

    public function update(HangThanhVienRequest $request)
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $data) {
            $tiers = HangThanhVien::orderBy('id')->lockForUpdate()->get()->keyBy('ma');
            foreach (['THUONG' => 'thuong', 'VIP' => 'vip'] as $code => $prefix) {
                $tier = $tiers->get($code);
                abort_unless($tier, 404);
                $before = $tier->getAttributes();
                $tier->fill([
                    'so_dem_toi_thieu' => $data[$prefix.'_so_dem_toi_thieu'],
                    'phan_tram_giam' => $data[$prefix.'_phan_tram_giam'],
                ])->save();
                if ($before !== $tier->getAttributes()) {
                    app(NhatKyThaoTac::class)->ghi('cap_nhat_hang_thanh_vien', 'hang_thanh_vien',
                        $tier->id, $request->user()->id, $before, $tier->getAttributes());
                }
            }
            DB::table('khach_hang')->orderBy('id')->pluck('id')->each(fn ($id) => app(TichLuyThanhVien::class)->capNhat($id, $request->user()->id));
        }, 3);

        return to_route('admin.tiers')->with('status', 'Đã lưu cấu hình hạng thành viên.');
    }
}
