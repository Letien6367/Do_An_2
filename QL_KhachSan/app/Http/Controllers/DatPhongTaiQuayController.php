<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Models\LoaiPhong;
use App\Services\TaoPhieuDatPhong;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DatPhongTaiQuayController extends Controller
{
    private const SESSION = 'dat_phong_tai_quay';

    public function create(Request $request)
    {
        if (! $request->filled('khach_hang_id')) {
            return to_route('reception.customers', ['chon_khach' => 1]);
        }

        $input = $request->validate(['khach_hang_id' => ['required', 'integer', 'exists:khach_hang,id']]);
        $customer = KhachHang::findOrFail($input['khach_hang_id']);
        $session = $request->session()->get(self::SESSION);
        if (! $session || (int) $session['khach_hang_id'] !== $customer->id || ! empty($session['hoan_tat'])) {
            $session = ['khach_hang_id' => $customer->id, 'nguoi_tao_id' => $request->user()->id, 'ma' => TaoPhieuDatPhong::capMa()];
            $request->session()->put(self::SESSION, $session);
        }
        $start = CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay()->toDateString();
        $type = LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->first();

        return Inertia::render('LeTan/DatPhong/TaoMoi', ['khachHang' => $customer->only('id', 'ten'),
            'loaiPhong' => LoaiPhong::where('dang_hoat_dong', true)->orderBy('gia_co_ban')->get(['id', 'ten', 'so_khach_toi_da', 'gia_co_ban']),
            'dichVu' => DB::table('dich_vu')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten', 'don_vi_tinh', 'don_gia']),
            'duLieu' => $session['data'] ?? ['ten_lien_he' => $customer->ten, 'email_lien_he' => $customer->email,
                'so_dien_thoai_lien_he' => $customer->so_dien_thoai, 'yeu_cau_dac_biet' => '', 'ma_khuyen_mai' => '',
                'phong' => [['loai_phong_id' => $type?->id ?? '', 'ngay_nhan' => $start,
                    'ngay_tra' => CarbonImmutable::parse($start)->addDay()->toDateString(),
                    'so_luong' => 1, 'so_khach' => 1, 'danh_sach_khach' => [['']]]]],
        ]);
    }

    public function preview(Request $request, TaoPhieuDatPhong $service)
    {
        $session = $request->session()->get(self::SESSION);
        abort_unless($session && (int) $session['nguoi_tao_id'] === $request->user()->id && empty($session['hoan_tat']), 404);
        $customer = KhachHang::findOrFail($session['khach_hang_id']);
        $data = $service->chuanHoa($request->all(), false);
        $quote = $service->baoGia($data, $customer->id);
        $service->kiemTraTon($data);
        $policy = DB::table('chinh_sach_dat_phong')->where('dang_hoat_dong', true)->orderByDesc('id')->first();
        if (! $policy) {
            throw ValidationException::withMessages(['chinh_sach' => 'Khách sạn chưa công bố chính sách đặt phòng.']);
        }
        $data['bao_gia_hash'] = TaoPhieuDatPhong::dauVanTayBaoGia($quote);
        $data['chinh_sach_id_xac_nhan'] = $policy->id;
        $request->session()->put(self::SESSION, [...$session, 'data' => $data, 'bao_gia' => $quote, 'chinh_sach' => $policy]);

        return to_route('reception.bookings.preview');
    }

    public function previewPage(Request $request)
    {
        $session = $request->session()->get(self::SESSION);
        abort_unless($session && isset($session['data']) && (int) $session['nguoi_tao_id'] === $request->user()->id, 404);
        $customer = KhachHang::findOrFail($session['khach_hang_id']);

        return Inertia::render('LeTan/DatPhong/XacNhan', ['khachHang' => $customer->only('id', 'ten'),
            'duLieu' => $session['data'], 'baoGia' => $session['bao_gia'], 'chinhSach' => $session['chinh_sach'],
            'luuTru' => config('khach_san'), 'ma' => $session['ma']]);
    }

    public function store(Request $request, TaoPhieuDatPhong $service)
    {
        $session = $request->session()->get(self::SESSION);
        abort_unless($session && isset($session['data']) && (int) $session['nguoi_tao_id'] === $request->user()->id, 404);
        $result = $service->tao($session['data'], $session['khach_hang_id'], $request->user()->id, 'tai_quay', $session['ma']);
        $request->session()->put(self::SESSION, [...$session, 'hoan_tat' => true]);

        return to_route('reception.customers.show', $session['khach_hang_id'])
            ->with('status', "Đã tạo phiếu {$result['ma']} · tổng tiền phòng ".number_format($result['tong_tien'], 0, ',', '.').' ₫.');
    }
}
