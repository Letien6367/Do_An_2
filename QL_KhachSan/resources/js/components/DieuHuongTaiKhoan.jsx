import { Link, usePage } from '@inertiajs/react';

export default function DieuHuongTaiKhoan() {
    const { auth, quyen } = usePage().props;
    return (
        <nav aria-label="Tài khoản" className="d-flex align-items-center gap-3 flex-wrap">
            {auth.user ? (
                <>
                    <span className="account-name">{auth.user.ten}</span>
                    {quyen.xemHoSo && <Link href="/ho-so" className="text-success">Hồ sơ</Link>}
                    {quyen.leTan && <Link href="/le-tan" className="text-success">Lễ tân</Link>}
                    {quyen.quanTri && <Link href="/quan-tri" className="text-success">Quản trị</Link>}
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
