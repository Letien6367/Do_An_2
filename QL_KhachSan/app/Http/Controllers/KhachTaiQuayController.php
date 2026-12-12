<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Services\NhatKyThaoTac;
use App\Services\XoaDanhMuc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class KhachTaiQuayController extends Controller
{
    public function index(Request $request)
    {
        $input = $request->validate(['tim' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $term = trim($input['tim'] ?? '');
        $query = DB::table('khach_hang as k')->join('hang_thanh_vien as h', 'h.id', '=', 'k.hang_thanh_vien_id')
            ->select('k.id', 'k.ten', 'k.email', 'k.so_dien_thoai', 'k.nguoi_dung_id', 'h.ten as hang');
        if ($term !== '') {
            if (preg_match('/^DP[A-F0-9]{30}$/i', $term)) {
                $query->whereExists(fn ($q) => $q->selectRaw('1')->from('phieu_dat_phong as p')
                    ->whereColumn('p.khach_hang_id', 'k.id')->where('p.ma', mb_strtoupper($term)));
            } else {
                $escaped = addcslashes($term, '%_\\');
                $query->where(fn ($q) => $q->where('k.ten', 'like', "%$escaped%")
                    ->orWhere('k.so_dien_thoai', 'like', "%$escaped%")
                    ->orWhere('k.email', 'like', "%$escaped%"));
            }
        }

        return Inertia::render('LeTan/KhachHang/DanhSach', ['khachHang' => $query->orderByDesc('k.id')->paginate(20)->withQueryString(), 'tim' => $term, 'chonKhach' => $request->boolean('chon_khach')]);
    }

    public function create(Request $request)
    {
        return Inertia::render('LeTan/KhachHang/TaoMoi', ['chonKhach' => $request->boolean('chon_khach')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['ten' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:254'], 'so_dien_thoai' => ['required', 'string', 'max:32']]);
        $customer = DB::transaction(function () use ($data, $request) {
            $customer = KhachHang::create([...$data, 'hang_thanh_vien_id' => DB::table('hang_thanh_vien')->where('ma', 'THUONG')->value('id')]);
            app(NhatKyThaoTac::class)->ghi('tao_khach_vang_lai', 'khach_hang', $customer->id, $request->user()->id, [], $customer->only('ten', 'email', 'so_dien_thoai'));

            return $customer;
        });

        if ($request->boolean('chon_khach')) {
            return to_route('reception.bookings.create', ['khach_hang_id' => $customer->id]);
        }

        return to_route('reception.customers.show', $customer->id)->with('status', 'Đã tạo hồ sơ khách vãng lai.');
    }

    public function show(int $khachHang)
    {
        $customer = DB::table('khach_hang as k')->join('hang_thanh_vien as h', 'h.id', '=', 'k.hang_thanh_vien_id')
            ->where('k.id', $khachHang)->select('k.id', 'k.ten', 'k.email', 'k.so_dien_thoai', 'k.nguoi_dung_id',
                'h.ma as ma_hang', 'h.ten as hang', 'h.phan_tram_giam')->firstOrFail();
        $bookings = DB::table('phieu_dat_phong')->where('khach_hang_id', $customer->id)
            ->orderByDesc('thoi_diem_tao')->orderByDesc('id')->paginate(10);
        $ids = $bookings->getCollection()->pluck('id');
        $totals = DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->whereIn('d.phieu_dat_phong_id', $ids)
            ->selectRaw('d.phieu_dat_phong_id, COUNT(DISTINCT d.id) as so_phong, SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai) as tong_tien')
            ->groupBy('d.phieu_dat_phong_id')->get()->keyBy('phieu_dat_phong_id');
        $bookings->through(fn ($row) => ['id' => $row->id, 'ma' => $row->ma, 'trang_thai' => $row->trang_thai,
            'kenh_dat' => $row->kenh_dat, 'thoi_diem_tao' => $row->thoi_diem_tao,
            'so_phong' => (int) ($totals[$row->id]->so_phong ?? 0), 'tong_tien' => (int) ($totals[$row->id]->tong_tien ?? 0)]);

        $customer->xoa_ly_do = app(XoaDanhMuc::class)->lyDo('khach_hang', $customer);

        return Inertia::render('LeTan/KhachHang/ChiTiet', ['khachHang' => $customer, 'phieu' => $bookings]);
    }
}
