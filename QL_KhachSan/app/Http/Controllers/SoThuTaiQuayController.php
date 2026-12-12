<?php

namespace App\Http\Controllers;

use App\Services\SoThuTaiQuay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SoThuTaiQuayController extends Controller
{
    private function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'required_if' => 'Vui lòng nhập :attribute. Giao dịch đã thực hiện cần có chứng từ.',
            'accepted' => 'Vui lòng xác nhận :attribute.',
            'accepted_if' => 'Vui lòng xác nhận :attribute trước khi duyệt.',
            'integer' => ':attribute phải là số nguyên.',
            'min' => ':attribute không đạt mức tối thiểu (:min).',
            'max' => ':attribute vượt giới hạn cho phép (:max).',
            'in' => ':attribute không hợp lệ.',
            'regex' => ':attribute chỉ được gồm chữ, số và dấu gạch nối.',
        ];
    }

    private function attributes(): array
    {
        return ['ma_yeu_cau_giao_dich' => 'mã yêu cầu', 'loai' => 'loại khoản thu',
            'phuong_thuc' => 'phương thức', 'so_tien' => 'số tiền', 'ma_tham_chieu' => 'mã chứng từ',
            'da_doi_chieu' => 'đã nhận tiền và đối chiếu chứng từ', 'ly_do' => 'lý do hoàn',
            'quyet_dinh' => 'quyết định', 'ghi_chu' => 'ghi chú xử lý', 'da_thuc_hien' => 'đã thực hiện hoàn'];
    }

    public function show(int $phieu, SoThuTaiQuay $ledger)
    {
        $booking = DB::table('phieu_dat_phong as p')->join('khach_hang as k', 'k.id', '=', 'p.khach_hang_id')
            ->where('p.id', $phieu)->select('p.id', 'p.ma', 'p.trang_thai', 'p.khach_hang_id', 'k.ten as ten_khach')->firstOrFail();
        $total = (int) DB::table('chi_tiet_dat_phong as d')->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('d.phieu_dat_phong_id', $phieu)
            ->selectRaw('COALESCE(SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai), 0) as tong')->value('tong');
        $activeRoomTotal = (int) DB::table('chi_tiet_dat_phong as d')
            ->join('dem_luu_tru as n', 'n.chi_tiet_dat_phong_id', '=', 'd.id')
            ->where('d.phieu_dat_phong_id', $phieu)->whereIn('n.trang_thai', ['da_o', 'da_giu_cho'])
            ->selectRaw('COALESCE(SUM(n.gia_goc - n.tien_giam_theo_hang - n.tien_giam_khuyen_mai), 0) as tong')->value('tong');
        $ledgerData = $ledger->tongHop($phieu);
        $invoice = DB::table('hoa_don')->where('phieu_dat_phong_id', $phieu)->first();
        $invoiceTotal = $invoice ? (int) DB::table('chi_tiet_hoa_don')->where('hoa_don_id', $invoice->id)
            ->selectRaw('COALESCE(SUM(so_luong * don_gia - tien_giam), 0) as tong')->value('tong') : null;
        $servedServices = (int) DB::table('phieu_dich_vu as s')
            ->join('chi_tiet_dat_phong as d', 'd.id', '=', 's.chi_tiet_dat_phong_id')
            ->where('d.phieu_dat_phong_id', $phieu)->where('s.trang_thai', 'da_phuc_vu')
            ->selectRaw('COALESCE(SUM(s.so_luong * s.don_gia), 0) as tong')->value('tong');
        $releases = DB::table('nhat_ky_thao_tac')->where('phieu_dat_phong_id', $phieu)
            ->whereIn('hanh_dong', ['duyet_huy', 'danh_dau_khong_den'])->get();
        $fees = $releases->sum(fn ($event) => (int) (json_decode($event->noi_dung_thay_doi, true)['sau']['phi_da_chot'] ?? 0));

        return Inertia::render('LeTan/SoThu/ChiTiet', [
            'daGiaiPhong' => $releases->isNotEmpty(), 'phieu' => $booking, 'tongTienPhong' => $total, 'tienPhongConHieuLuc' => $activeRoomTotal,
            'tienDichVuDaPhucVu' => $servedServices, 'phiDaChot' => $fees,
            'tongHoaDon' => $invoiceTotal, 'coHoaDon' => (bool) $invoice,
            'tongHop' => ['thu' => $ledgerData['thu'], 'hoan' => $ledgerData['hoan'], 'thu_rong' => $ledgerData['thu_rong']],
            'giaoDich' => $ledgerData['giao_dich'],
        ], $this->messages(), $this->attributes());
    }

    public function boSungDoiSoat(Request $request, int $phieu, \App\Services\XuLyHuyDon $service)
    {
        $service->boSungDoiSoat($phieu, $request->user()->id);

        return to_route('reception.ledger', $phieu)->with('status', 'Đã đối chiếu các khoản hoàn qua cổng trong sổ thu.');
    }

    public function thu(Request $request, int $phieu, SoThuTaiQuay $ledger)
    {
        $data = $request->validate([
            'ma_yeu_cau_giao_dich' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'loai' => ['required', Rule::in(['dat_coc', 'thanh_toan'])],
            'phuong_thuc' => ['required', Rule::in(['tien_mat', 'chuyen_khoan'])],
            'so_tien' => ['required', 'integer', 'min:1', 'max:99999999999999'],
            'ma_tham_chieu' => ['required', 'string', 'max:150'],
            'da_doi_chieu' => ['accepted'],
        ], $this->messages(), $this->attributes());
        $data['ma_tham_chieu'] = trim($data['ma_tham_chieu']);
        $ledger->thu($phieu, $data, $request->user()->id);

        return redirect()->route('reception.ledger', $phieu)->with('status', 'Đã ghi khoản thu.');
    }

    public function deNghiHoan(Request $request, int $phieu, int $giaoDich, SoThuTaiQuay $ledger)
    {
        $data = $request->validate([
            'ma_yeu_cau_giao_dich' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'so_tien' => ['required', 'integer', 'min:1', 'max:99999999999999'],
            'ly_do' => ['required', 'string', 'min:10', 'max:1000'],
        ], $this->messages(), $this->attributes());
        $ledger->deNghiHoan($phieu, $giaoDich, $data, $request->user()->id);

        return redirect()->route('reception.ledger', $phieu)->with('status', 'Đã gửi đề nghị hoàn.');
    }

    public function xuLyHoan(Request $request, int $phieu, int $giaoDich, SoThuTaiQuay $ledger)
    {
        $data = $request->validate([
            'quyet_dinh' => ['required', Rule::in(['duyet', 'tu_choi'])],
            'ma_tham_chieu' => ['required_if:quyet_dinh,duyet', 'nullable', 'string', 'max:150'],
            'ghi_chu' => ['required', 'string', 'min:10', 'max:1000'],
            'da_thuc_hien' => ['accepted_if:quyet_dinh,duyet'],
        ]);
        $data['ma_tham_chieu'] = trim($data['ma_tham_chieu'] ?? '');
        $ledger->xuLyHoan($phieu, $giaoDich, $data, $request->user()->id);

        return redirect()->route('reception.ledger', $phieu)->with('status', 'Đã xử lý đề nghị hoàn.');
    }
}
