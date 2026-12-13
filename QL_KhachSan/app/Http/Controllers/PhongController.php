<?php

namespace App\Http\Controllers;

use App\Http\Requests\BaoTriRequest;
use App\Http\Requests\PhongRequest;
use App\Models\LoaiPhong;
use App\Models\Phong;
use App\Models\User;
use App\Services\QuanLyPhong;
use App\Services\XoaDanhMuc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PhongController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['tang' => ['nullable', 'string', 'max:20'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = DB::table('phong as p')->join('loai_phong as l', 'l.id', '=', 'p.loai_phong_id')
            ->select('p.*', 'l.ten as ten_loai_phong');
        if ($request->filled('tang')) {
            $query->where('p.tang', $data['tang']);
        }

        return Inertia::render('QuanTri/Phong/DanhSach', [
            'phong' => $query->orderBy('p.tang')->orderBy('p.so_phong')->paginate(20)->withQueryString()->through(function ($row) {
                $row->xoa_ly_do = app(XoaDanhMuc::class)->lyDo('phong', $row);

                return $row;
            }),
            'boLoc' => $request->only('tang'),
        ]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $phong)
    {
        return $this->form(Phong::findOrFail($phong));
    }

    private function form(?Phong $room = null)
    {
        return Inertia::render('QuanTri/Phong/BieuMau', [
            'phong' => $room, 'loaiPhong' => LoaiPhong::orderBy('ten')->get(['id', 'ten']),
            'baoTri' => $room ? DB::table('cong_viec_phong')->where('phong_id', $room->id)->where('loai', 'bao_tri')->orderByDesc('id')->paginate(10) : null,
        ]);
    }

    public function store(PhongRequest $request, QuanLyPhong $service)
    {
        $service->luu(null, $request->validated(), $request->user()->id);

        return to_route('admin.rooms')->with('status', 'Đã thêm phòng.');
    }

    public function update(PhongRequest $request, int $phong, QuanLyPhong $service)
    {
        $service->luu($phong, $request->validated(), $request->user()->id);

        return back()->with('status', 'Đã lưu phòng.');
    }

    public function maintenance(int $phong, ?int $congViec = null)
    {
        $incident = null;
        if (! $congViec && request()->filled('bao_hong_id')) {
            $incident = DB::table('nhat_ky_thao_tac')->where('id', request()->integer('bao_hong_id'))
                ->where('hanh_dong', 'bao_hong_phong')->where('doi_tuong_id', $phong)->firstOrFail();
        }
        return Inertia::render('QuanTri/Phong/BaoTri', [
            'baoHong' => $incident ? ['id' => $incident->id, 'noi_dung' => json_decode($incident->noi_dung_thay_doi, true)['sau']['noi_dung']] : null,
            'phong' => Phong::findOrFail($phong),
            'congViec' => $congViec ? DB::table('cong_viec_phong')->where('id', $congViec)->where('phong_id', $phong)->where('loai', 'bao_tri')->firstOrFail() : null,
            'homNay' => now('Asia/Ho_Chi_Minh')->toDateString(),
            'donAnhHuong' => app(\App\Services\TonPhong::class)->demHieuLuc(Phong::findOrFail($phong)->loai_phong_id)
                ->where('n.phong_duoc_xep_id', $phong)->where(fn ($query) => $query
                    ->where('n.ngay_luu_tru', '>=', now('Asia/Ho_Chi_Minh')->toDateString())
                    ->orWhere(fn ($stay) => $stay->whereNotNull('d.thoi_diem_nhan_phong')->whereNull('d.thoi_diem_tra_phong')))
                ->select('p.id', 'p.ma', 'n.ngay_luu_tru')->distinct()->orderBy('n.ngay_luu_tru')->get(),
        ]);
    }

    public function progressMaintenance(\Illuminate\Http\Request $request, int $phong, int $congViec, QuanLyPhong $service)
    {
        $data = $request->validate(['trang_thai' => ['required', \Illuminate\Validation\Rule::in(['dang_thuc_hien', 'da_hoan_tat', 'da_huy'])]]);
        $job = DB::table('cong_viec_phong')->where('id', $congViec)->where('phong_id', $phong)->where('loai', 'bao_tri')->firstOrFail();
        $service->baoTri($phong, ['ngay_bat_dau' => $job->ngay_bat_dau, 'ngay_ket_thuc' => $job->ngay_ket_thuc,
            'ghi_chu' => $job->ghi_chu, 'trang_thai' => $data['trang_thai']], $request->user()->id, $congViec, true);
        return back()->with('status', 'Đã cập nhật tiến độ bảo trì.');
    }

    public function saveMaintenance(BaoTriRequest $request, int $phong, QuanLyPhong $service, ?int $congViec = null)
    {
        $data = $request->validated();
        $data['thoi_diem_hoan_tat'] = $data['trang_thai'] === 'da_hoan_tat' ? now('UTC') : null;
        $service->baoTri($phong, $data, $request->user()->id, $congViec);

        return redirect('/quan-tri/phong/'.$phong.'/sua')->with('status', 'Đã lưu lịch bảo trì.');
    }
}
