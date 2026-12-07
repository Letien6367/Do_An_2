<?php

namespace App\Http\Controllers;

use App\Services\NhatKyThaoTac;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DichVuController extends Controller
{
    public function index()
    {
        return Inertia::render('QuanTri/DichVu/DanhSach', [
            'dichVu' => DB::table('dich_vu')->orderBy('ten')->get(),
        ]);
    }

    public function store(Request $request, NhatKyThaoTac $audit)
    {
        $data = $request->validate(['ten' => ['required', 'string', 'max:150'],
            'don_vi_tinh' => ['required', 'string', 'max:32'], 'don_gia' => ['required', 'integer', 'min:0', 'max:99999999999999'],
            'dang_hoat_dong' => ['required', 'boolean']]);
        $data['ten'] = trim($data['ten']);
        $data['don_vi_tinh'] = trim($data['don_vi_tinh']);
        if ($data['ten'] === '' || $data['don_vi_tinh'] === '') {
            return back()->withErrors(['don_vi_tinh' => 'Tên và đơn vị tính không được để trống.']);
        }
        DB::transaction(function () use ($data, $request, $audit) {
            $id = DB::table('dich_vu')->insertGetId($data);
            $audit->ghi('them_dich_vu', 'dich_vu', $id, $request->user()->id, [], $data);
        });

        return back()->with('status', 'Đã thêm dịch vụ.');
    }

    public function update(Request $request, int $dichVu, NhatKyThaoTac $audit)
    {
        $data = $request->validate(['ten' => ['required', 'string', 'max:150'],
            'don_vi_tinh' => ['required', 'string', 'max:32'], 'don_gia' => ['required', 'integer', 'min:0', 'max:99999999999999'],
            'dang_hoat_dong' => ['required', 'boolean']]);
        $data['ten'] = trim($data['ten']);
        $data['don_vi_tinh'] = trim($data['don_vi_tinh']);
        if ($data['ten'] === '' || $data['don_vi_tinh'] === '') {
            return back()->withErrors(['don_vi_tinh' => 'Tên và đơn vị tính không được để trống.']);
        }
        DB::transaction(function () use ($dichVu, $data, $request, $audit) {
            $before = DB::table('dich_vu')->where('id', $dichVu)->lockForUpdate()->firstOrFail();
            DB::table('dich_vu')->where('id', $dichVu)->update($data);
            $audit->ghi('sua_dich_vu', 'dich_vu', $dichVu, $request->user()->id, (array) $before, $data);
        });

        return back()->with('status', 'Đã cập nhật dịch vụ.');
    }
}
