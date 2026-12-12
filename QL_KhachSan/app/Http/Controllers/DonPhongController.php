<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DonPhongController extends Controller
{
    public function index()
    {
        $jobs = DB::table('cong_viec_phong as j')->join('phong as p', 'p.id', '=', 'j.phong_id')
            ->leftJoin('nguoi_dung as u', 'u.id', '=', 'j.nguoi_duoc_giao_id')
            ->where('j.loai', 'don_phong')->orderByRaw("FIELD(j.trang_thai, 'cho_thuc_hien', 'dang_thuc_hien', 'da_hoan_tat', 'da_huy')")
            ->orderByDesc('j.id')->paginate(20, ['j.id', 'j.phong_id', 'j.nguoi_duoc_giao_id',
                'j.trang_thai', 'j.ghi_chu', 'j.thoi_diem_tao', 'p.so_phong', 'p.trang_thai_ve_sinh', 'u.ten as nguoi_duoc_giao']);
        $admin = auth()->user()->vai_tro === 'quan_tri_vien';
        $incidents = DB::table('nhat_ky_thao_tac as n')->join('phong as p', 'p.id', '=', 'n.doi_tuong_id')->where('n.hanh_dong', 'bao_hong_phong')
            ->when(! $admin, fn ($q) => $q->where('n.nguoi_thuc_hien_id', auth()->id()))
            ->leftJoin('nhat_ky_thao_tac as lien_ket', function ($join) {
                $join->on('lien_ket.doi_tuong_id', '=', 'n.id')->where('lien_ket.loai_doi_tuong', 'bao_hong')
                    ->where('lien_ket.hanh_dong', 'len_lich_bao_hong');
            })
            ->orderByDesc('n.id')->limit(20)->get(['n.id', 'n.doi_tuong_id', 'n.noi_dung_thay_doi', 'n.thoi_diem_tao', 'p.so_phong', 'lien_ket.noi_dung_thay_doi as lich'])
            ->map(fn ($row) => ['id' => $row->id, 'phong_id' => $row->doi_tuong_id, 'so_phong' => $row->so_phong,
                'noi_dung' => json_decode($row->noi_dung_thay_doi, true)['sau']['noi_dung'] ?? '',
                'lich_id' => json_decode($row->lich ?? '{}', true)['sau']['cong_viec_id'] ?? null,
                'thoi_diem' => \Carbon\CarbonImmutable::parse($row->thoi_diem_tao, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')]);

        $maintenance = DB::table('cong_viec_phong')->whereIn('id', $incidents->pluck('lich_id')->filter())
            ->where('loai', 'bao_tri')->pluck('trang_thai', 'id');
        $incidents = $incidents->map(fn ($incident) => $incident + ['trang_thai_bao_tri' => $maintenance->get($incident['lich_id'])]);

        return Inertia::render('LeTan/DonPhong/DanhSach', ['viec' => $jobs,
            'nhanVien' => User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten']),
            'phong' => DB::table('phong')->orderBy('so_phong')->get(['id', 'so_phong']),
            'baoHong' => $incidents, 'quanTri' => $admin]);
    }

    public function giao(Request $request, int $viec)
    {
        $data = $request->validate(['nguoi_duoc_giao_id' => ['required', 'integer', Rule::exists('nguoi_dung', 'id')->where('dang_hoat_dong', true)]]);
        $user = User::findOrFail($data['nguoi_duoc_giao_id']);
        if (! in_array($user->vai_tro, ['le_tan', 'quan_tri_vien'], true)) {
            throw ValidationException::withMessages(['nguoi_duoc_giao_id' => 'Chỉ giao việc cho nhân viên đang hoạt động.']);
        }
        DB::transaction(function () use ($viec, $data, $request) {
            $job = DB::table('cong_viec_phong')->where('id', $viec)->where('loai', 'don_phong')->lockForUpdate()->firstOrFail();
            if (! in_array($job->trang_thai, ['cho_thuc_hien', 'dang_thuc_hien'], true)) {
                throw ValidationException::withMessages(['viec' => 'Việc đã đóng, không thể phân công lại.']);
            }
            DB::table('cong_viec_phong')->where('id', $viec)->update(['nguoi_duoc_giao_id' => $data['nguoi_duoc_giao_id']]);
            app(NhatKyThaoTac::class)->ghi('giao_viec_don', 'cong_viec_phong', $viec, $request->user()->id,
                ['nguoi_duoc_giao_id' => $job->nguoi_duoc_giao_id], $data);
        });

        return back()->with('status', 'Đã phân công dọn phòng.');
    }

    public function capNhat(Request $request, int $viec)
    {
        $data = $request->validate(['trang_thai' => ['required', Rule::in(['dang_thuc_hien', 'da_hoan_tat'])]]);
        DB::transaction(function () use ($viec, $data, $request) {
            $job = DB::table('cong_viec_phong')->where('id', $viec)->where('loai', 'don_phong')->firstOrFail();
            DB::table('phong')->where('id', $job->phong_id)->lockForUpdate()->firstOrFail();
            $job = DB::table('cong_viec_phong')->where('id', $viec)->lockForUpdate()->firstOrFail();
            if ($request->user()->vai_tro !== 'quan_tri_vien' && (int) $job->nguoi_duoc_giao_id !== $request->user()->id) {
                abort(403);
            }
            if ($job->trang_thai === $data['trang_thai']) {
                return;
            }
            if (! in_array($job->trang_thai, ['cho_thuc_hien', 'dang_thuc_hien'], true)) {
                throw ValidationException::withMessages(['viec' => 'Việc đã đóng.']);
            }
            DB::table('cong_viec_phong')->where('id', $viec)->update(['trang_thai' => $data['trang_thai'],
                'thoi_diem_hoan_tat' => $data['trang_thai'] === 'da_hoan_tat' ? now('UTC') : null]);
            DB::table('phong')->where('id', $job->phong_id)->update(['trang_thai_ve_sinh' => $data['trang_thai'] === 'da_hoan_tat' ? 'sach' : 'dang_don']);
            app(NhatKyThaoTac::class)->ghi('cap_nhat_viec_don', 'cong_viec_phong', $viec, $request->user()->id,
                ['trang_thai' => $job->trang_thai], $data);
        });

        return back()->with('status', 'Đã cập nhật việc dọn phòng.');
    }

    public function baoHong(Request $request)
    {
        $data = $request->validate(['phong_id' => ['required', 'integer', 'exists:phong,id'],
            'noi_dung' => ['required', 'string', 'min:5', 'max:2000']]);
        DB::transaction(fn () => app(NhatKyThaoTac::class)->ghi('bao_hong_phong', 'phong', $data['phong_id'],
            $request->user()->id, [], ['noi_dung' => $data['noi_dung'], 'trang_thai' => 'cho_kiem_tra']));

        return back()->with('status', 'Đã gửi báo hỏng. Quản trị viên kiểm tra trước khi tạo lịch bảo trì.');
    }
}
