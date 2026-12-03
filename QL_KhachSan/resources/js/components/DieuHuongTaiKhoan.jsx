import { Link, usePage } from '@inertiajs/react';

export default function DieuHuongTaiKhoan({ noiBo = false }) {
    const { auth, quyen } = usePage().props;
    return (
        <nav aria-label="Tài khoản" className="d-flex align-items-center gap-3 flex-wrap">
            {auth.user ? (
                <>
                    <span className="account-name">{auth.user.ten}</span>
                    {quyen.xemHoSo && <Link href="/ho-so" className="text-success">Hồ sơ</Link>}
                    {!noiBo && (quyen.quanTri || quyen.leTan) && (
                        <Link href={quyen.quanTri ? '/quan-tri' : '/le-tan'} className="text-success">Khu vực làm việc</Link>
                    )}
                    {quyen.nhatKy && <Link href="/quan-tri/nhat-ky" className="text-success">Nhật ký</Link>}
                    {quyen.nhanVien && <Link href="/quan-tri/nhan-vien" className="text-success">Nhân viên</Link>}
                    {quyen.loaiPhong && <Link href="/quan-tri/loai-phong" className="text-success">Loại phòng</Link>}
                    {quyen.giaPhong && <Link href="/quan-tri/gia-phong" className="text-success">Giá theo ngày</Link>}
                    {quyen.chinhSach && <Link href="/quan-tri/chinh-sach" className="text-success">Chính sách hủy</Link>}
                    <Link href="/dang-xuat" method="post" as="button" className="btn btn-outline-success btn-sm">Đăng xuất</Link>
                </>
            ) : (
                <>
                    <Link href="/dang-nhap" className="text-success">Đăng nhập</Link>
                    <Link href="/dang-ky" className="btn btn-outline-success btn-sm">Đăng ký</Link>
                </>
            )}
        </nav>
    );
}
