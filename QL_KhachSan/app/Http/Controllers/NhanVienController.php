<?php

namespace App\Http\Controllers;

use App\Http\Requests\NhanVienRequest;
use App\Models\User;
use App\Services\QuanLyNhanVien;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class NhanVienController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'vai_tro' => ['nullable', Rule::in(['le_tan', 'quan_tri_vien'])],
            'trang_thai' => ['nullable', Rule::in(['0', '1'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien']);
        if ($request->filled('vai_tro')) {
            $query->where('vai_tro', $filters['vai_tro']);
        }
        if ($request->filled('trang_thai')) {
            $query->where('dang_hoat_dong', $filters['trang_thai']);
        }

        return Inertia::render('QuanTri/NhanVien/DanhSach', [
            'nhanVien' => $query->select('id', 'ten', 'email', 'vai_tro', 'dang_hoat_dong')->orderBy('id')->paginate(20)->withQueryString(),
            'boLoc' => $request->only('vai_tro', 'trang_thai'),
        ]);
    }

    public function create()
    {
        return Inertia::render('QuanTri/NhanVien/BieuMau', ['nhanVien' => null]);
    }

    public function edit(int $nhanVien)
    {
        $user = User::whereIn('vai_tro', ['le_tan', 'quan_tri_vien'])->findOrFail($nhanVien);

        return Inertia::render('QuanTri/NhanVien/BieuMau', ['nhanVien' => $user->only('id', 'ten', 'email', 'vai_tro', 'dang_hoat_dong')]);
    }

    public function store(NhanVienRequest $request, QuanLyNhanVien $service)
    {
        $service->luu($request->user()->id, $request->validated());

        return to_route('admin.staff')->with('status', 'Đã tạo tài khoản nhân viên.');
    }

    public function update(NhanVienRequest $request, QuanLyNhanVien $service, int $nhanVien)
    {
        $updated = $service->luu($request->user()->id, $request->validated(), $nhanVien);
        if ($updated->id === $request->user()->id && $updated->vai_tro === 'le_tan' && $updated->dang_hoat_dong) {
            return to_route('reception.home')->with('status', 'Đã cập nhật tài khoản nhân viên.');
        }

        return to_route('admin.staff')->with('status', 'Đã cập nhật tài khoản nhân viên.');
    }
}
