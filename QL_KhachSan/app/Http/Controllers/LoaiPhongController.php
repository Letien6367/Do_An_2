<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoaiPhongRequest;
use App\Models\LoaiPhong;
use App\Services\NhatKyThaoTac;
use App\Services\XoaDanhMuc;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class LoaiPhongController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tu_khoa' => ['nullable', 'string', 'max:120'],
            'trang_thai' => ['nullable', Rule::in(['0', '1'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = LoaiPhong::query();
        if ($request->filled('tu_khoa')) {
            $query->where(function ($query) use ($filters) {
                $query->where('ten', 'like', '%'.$filters['tu_khoa'].'%')->orWhere('ma', 'like', '%'.$filters['tu_khoa'].'%');
            });
        }
        if ($request->filled('trang_thai')) {
            $query->where('dang_hoat_dong', $filters['trang_thai']);
        }

        return Inertia::render('QuanTri/LoaiPhong/DanhSach', [
            'loaiPhong' => $query->orderBy('id')->paginate(20)->withQueryString()->through(function ($row) {
                $row->xoa_ly_do = app(XoaDanhMuc::class)->lyDo('loai_phong', $row);

                return $row;
            }),
            'boLoc' => $request->only('tu_khoa', 'trang_thai'),
        ]);
    }

    public function create()
    {
        return Inertia::render('QuanTri/LoaiPhong/BieuMau', ['loaiPhong' => null]);
    }

    public function edit(int $loaiPhong)
    {
        return Inertia::render('QuanTri/LoaiPhong/BieuMau', ['loaiPhong' => LoaiPhong::findOrFail($loaiPhong)]);
    }

    public function store(LoaiPhongRequest $request)
    {
        return $this->save($request);
    }

    public function update(LoaiPhongRequest $request, int $loaiPhong)
    {
        return $this->save($request, $loaiPhong);
    }

    private function save(LoaiPhongRequest $request, ?int $id = null)
    {
        $stored = [];
        $removed = [];
        try {
            DB::transaction(function () use ($request, $id, &$stored, &$removed) {
                $type = $id === null ? new LoaiPhong : LoaiPhong::lockForUpdate()->findOrFail($id);
                $before = $type->exists ? $type->getAttributes() : [];
                $data = $request->validated();
                $data['danh_sach_anh'] = array_map(function ($photo) use (&$stored) {
                    if (! $photo instanceof UploadedFile) {
                        return $photo;
                    }
                    $path = $photo->store('loai-phong', 'public');
                    if ($path === false) {
                        throw ValidationException::withMessages(['danh_sach_anh' => 'Không lưu được ảnh. Vui lòng thử lại.']);
                    }
                    $stored[] = $path;

                    return '/storage/'.$path;
                }, $data['danh_sach_anh']);
                $removed = array_diff($type->danh_sach_anh ?? [], $data['danh_sach_anh']);
                $type->fill($data)->save();
                app(NhatKyThaoTac::class)->ghi($id === null ? 'tao_loai_phong' : 'cap_nhat_loai_phong',
                    'loai_phong', $type->id, $request->user()->id, $before, $type->getAttributes());
            });
        } catch (UniqueConstraintViolationException $exception) {
            Storage::disk('public')->delete($stored);
            throw ValidationException::withMessages(['ma' => 'Mã loại phòng đã được sử dụng.']);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($stored);
            throw $exception;
        }
        foreach ($removed as $url) {
            if (preg_match('~^/storage/(loai-phong/[A-Za-z0-9._-]+)$~', $url, $match)
                && ! LoaiPhong::whereJsonContains('danh_sach_anh', $url)->exists()) {
                Storage::disk('public')->delete($match[1]);
            }
        }

        return to_route('admin.room-types')->with('status', 'Đã lưu loại phòng.');
    }
}
