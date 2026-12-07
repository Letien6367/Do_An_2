<?php

namespace App\Http\Controllers;

use App\Http\Requests\KhuyenMaiRequest;
use App\Models\KhuyenMai;
use App\Services\NhatKyThaoTac;
use App\Services\XoaDanhMuc;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class KhuyenMaiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tu_khoa' => ['nullable', 'string', 'max:50'],
            'trang_thai' => ['nullable', Rule::in(['0', '1'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = KhuyenMai::query();
        if ($request->filled('tu_khoa')) {
            $query->where('ma', 'like', '%'.$filters['tu_khoa'].'%');
        }
        if ($request->filled('trang_thai')) {
            $query->where('dang_hoat_dong', $filters['trang_thai']);
        }

        return Inertia::render('QuanTri/KhuyenMai/DanhSach', [
            'khuyenMai' => $query->orderByDesc('id')->paginate(20)->withQueryString()->through(function ($row) {
                $row->xoa_ly_do = app(XoaDanhMuc::class)->lyDo('khuyen_mai', $row);

                return $row;
            }),
            'boLoc' => $request->only('tu_khoa', 'trang_thai'),
        ]);
    }

    public function create()
    {
        return Inertia::render('QuanTri/KhuyenMai/BieuMau', ['khuyenMai' => null]);
    }

    public function edit(int $khuyenMai)
    {
        return Inertia::render('QuanTri/KhuyenMai/BieuMau', ['khuyenMai' => KhuyenMai::findOrFail($khuyenMai)]);
    }

    public function store(KhuyenMaiRequest $request)
    {
        return $this->save($request);
    }

    public function update(KhuyenMaiRequest $request, int $khuyenMai)
    {
        return $this->save($request, $khuyenMai);
    }

    private function save(KhuyenMaiRequest $request, ?int $id = null)
    {
        try {
            DB::transaction(function () use ($request, $id) {
                $promotion = $id === null ? new KhuyenMai : KhuyenMai::lockForUpdate()->findOrFail($id);
                $before = $promotion->getAttributes();
                $promotion->fill($request->validated())->save();
                app(NhatKyThaoTac::class)->ghi($id === null ? 'tao_khuyen_mai' : 'cap_nhat_khuyen_mai',
                    'khuyen_mai', $promotion->id, $request->user()->id, $before, $promotion->getAttributes());
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['ma' => 'Mã khuyến mãi đã được sử dụng.']);
        }

        return to_route('admin.promotions')->with('status', 'Đã lưu mã khuyến mãi.');
    }
}
