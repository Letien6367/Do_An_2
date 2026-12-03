import NhanVienLayout from '../../layouts/NhanVienLayout';

export default function TrangChu({ taiKhoan }) {
    return (
        <NhanVienLayout title="Khu vực quản trị">
            <h2 className="h5 mb-4">Tài khoản quản trị viên</h2>
            <dl className="row mb-0">
                <dt className="col-sm-3">Họ và tên</dt><dd className="col-sm-9 text-break">{taiKhoan.ten}</dd>
                <dt className="col-sm-3">Email</dt><dd className="col-sm-9 text-break">{taiKhoan.email}</dd>
            </dl>
        </NhanVienLayout>
    );
}
