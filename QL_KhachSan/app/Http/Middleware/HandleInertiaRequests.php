<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => ['user' => $request->user()?->only('id', 'ten', 'vai_tro')],
            'quyen' => [
                'capNhatDonPhong' => Gate::allows('cap_nhat_don_phong'),
                'phong' => Gate::allows('quan_ly_phong'),
                'khuyenMai' => Gate::allows('quan_ly_khuyen_mai'),
                'hangThanhVien' => Gate::allows('quan_ly_hang_thanh_vien'),
                'xemHoSo' => Gate::allows('xem_ho_so'),
                'leTan' => Gate::allows('truy_cap_le_tan'),
                'quanTri' => Gate::allows('truy_cap_quan_tri'),
                'nhatKy' => Gate::allows('xem_nhat_ky'),
                'nhanVien' => Gate::allows('quan_ly_nhan_vien'),
                'loaiPhong' => Gate::allows('quan_ly_loai_phong'),
                'giaPhong' => Gate::allows('sua_gia'),
                'chinhSach' => Gate::allows('quan_ly_chinh_sach'),
            ],
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
