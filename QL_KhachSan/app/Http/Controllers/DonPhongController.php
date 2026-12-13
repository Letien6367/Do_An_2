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
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        $jobs->getCollection()->transform(function ($job) use ($today) {
            $job->cho_su_co = \App\Services\SuCoPhong::chuaXuLy($job->phong_id)
                || \App\Services\LichBaoTri::trongKhoang($today, now('Asia/Ho_Chi_Minh')->addDay()->toDateString())
                    ->where('phong_id', $job->phong_id)->exists();
            return $job;
        });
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

        $resolved = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'xu_ly_bao_hong')
            ->where('loai_doi_tuong', 'bao_hong')->whereIn('doi_tuong_id', $incidents->pluck('id'))
            ->get()->keyBy('doi_tuong_id');
        $incidents = $incidents->map(fn ($incident) => $incident + ['da_xu_ly' => isset($resolved[$incident['id']]),
            'ket_qua' => isset($resolved[$incident['id']]) ? json_decode($resolved[$incident['id']]->noi_dung_thay_doi, true)['sau']['ket_qua'] : null]);
        $maintenance = DB::table('cong_viec_phong')->whereIn('id', $incidents->pluck('lich_id')->filter())
            ->where('loai', 'bao_tri')->pluck('trang_thai', 'id');
        $incidents = $incidents->map(fn ($incident) => $incident + ['trang_thai_bao_tri' => $maintenance->get($incident['lich_id'])]);

        return Inertia::render('LeTan/DonPhong/DanhSach', ['viec' => $jobs,
            'nhanVien' => User::where('vai_tro', 'le_tan')->where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten']),
            'phong' => DB::table('phong')->orderBy('so_phong')->get(['id', 'so_phong']),
            'baoHong' => $incidents, 'quanTri' => $admin]);
    }

    public function tiepNhan(Request $request, int $viec)
    {
        abort_unless($request->user()->vai_tro === 'le_tan', 403);
        DB::transaction(function () use ($request, $viec) {
            $job = DB::table('cong_viec_phong')->where('id', $viec)->where('loai', 'don_phong')->lockForUpdate()->firstOrFail();
            if ($job->trang_thai !== 'cho_thuc_hien' || ($job->nguoi_duoc_giao_id && (int) $job->nguoi_duoc_giao_id !== $request->user()->id)) {
                throw ValidationException::withMessages(['viec' => 'Công việc đã được tiếp nhận hoặc phân công.']);
            }
            DB::table('cong_viec_phong')->where('id', $viec)->update(['nguoi_duoc_giao_id' => $request->user()->id]);
            app(NhatKyThaoTac::class)->ghi('giao_viec_don', 'cong_viec_phong', $viec, $request->user()->id,
                ['nguoi_duoc_giao_id' => $job->nguoi_duoc_giao_id], ['nguoi_duoc_giao_id' => $request->user()->id]);
        });
        return back()->with('status', 'Đã tiếp nhận theo dõi. Khi bắt đầu dọn, hãy cập nhật tiến độ.');
    }

    public function xuLySuCo(Request $request, int $baoHong)
    {
        $data = $request->validate(['ket_qua' => ['required', 'string', 'min:5', 'max:2000']]);
        DB::transaction(function () use ($request, $baoHong, $data) {
            $initial = DB::table('nhat_ky_thao_tac')->where('id', $baoHong)->where('hanh_dong', 'bao_hong_phong')->firstOrFail();
            DB::table('phong')->where('id', $initial->doi_tuong_id)->lockForUpdate()->firstOrFail();
            $incident = DB::table('nhat_ky_thao_tac')->where('id', $baoHong)->lockForUpdate()->firstOrFail();
            if (DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'xu_ly_bao_hong')->where('loai_doi_tuong', 'bao_hong')->where('doi_tuong_id', $baoHong)->exists()) {
                return;
            }
            $link = DB::table('nhat_ky_thao_tac')->where('hanh_dong', 'len_lich_bao_hong')->where('loai_doi_tuong', 'bao_hong')->where('doi_tuong_id', $baoHong)->first();
            $jobId = $link ? json_decode($link->noi_dung_thay_doi, true)['sau']['cong_viec_id'] : null;
            if ($jobId && DB::table('cong_viec_phong')->where('id', $jobId)->where('trang_thai', '<>', 'da_huy')->exists()) {
                throw ValidationException::withMessages(['ket_qua' => 'Sự cố đã có lịch. Hãy xử lý tiến độ tại lịch bảo trì.']);
            }
            app(NhatKyThaoTac::class)->ghi('xu_ly_bao_hong', 'bao_hong', $baoHong, $request->user()->id, [], $data);
        });
        return back()->with('status', 'Đã ghi nhận kết quả xử lý sự cố.');
    }

    public function giao(Request $request, int $viec)
    {
        $data = $request->validate(['nguoi_duoc_giao_id' => ['required', 'integer']]);
        DB::transaction(function () use ($viec, $data, $request) {
            $recipient = User::whereKey($data['nguoi_duoc_giao_id'])->where('vai_tro', 'le_tan')
                ->where('dang_hoat_dong', true)->lockForUpdate()->first(['id']);
            if (! $recipient) {
                throw ValidationException::withMessages(['nguoi_duoc_giao_id' => 'Vui lòng chọn lễ tân đang hoạt động.']);
            }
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
            $today = now('Asia/Ho_Chi_Minh')->toDateString();
            if (\App\Services\SuCoPhong::chuaXuLy($job->phong_id)
                || \App\Services\LichBaoTri::trongKhoang($today, now('Asia/Ho_Chi_Minh')->addDay()->toDateString())->where('phong_id', $job->phong_id)->exists()) {
                throw ValidationException::withMessages(['viec' => 'Phòng đang chờ xử lý sự cố hoặc bảo trì.']);
            }
            if ($data['trang_thai'] === 'da_hoan_tat' && $job->trang_thai !== 'dang_thuc_hien') {
                throw ValidationException::withMessages(['viec' => 'Hãy bắt đầu theo dõi dọn trước khi xác nhận sạch.']);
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
            'noi_dung' => ['required', 'string', 'min:5', 'max:2000'], 'muc_do' => ['sometimes', Rule::in(['nhe', 'anh_huong'])]]);
        DB::transaction(function () use ($data, $request) {
            DB::table('phong')->where('id', $data['phong_id'])->lockForUpdate()->firstOrFail();
            app(NhatKyThaoTac::class)->ghi('bao_hong_phong', 'phong', $data['phong_id'],
                $request->user()->id, [], ['noi_dung' => $data['noi_dung'], 'muc_do' => $data['muc_do'] ?? 'anh_huong', 'trang_thai' => 'cho_kiem_tra']);
        });

        return back()->with('status', 'Đã gửi báo hỏng. Quản trị viên kiểm tra trước khi tạo lịch bảo trì.');
    }
}
