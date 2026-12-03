import { Link, usePage } from '@inertiajs/react';

export default function DieuHuongTaiKhoan() {
    const { auth, quyen } = usePage().props;
    return (
        <nav aria-label="Tài khoản" className="guest-nav">
            {auth.user ? <>
                {quyen.xemHoSo && <Link href="/ho-so">Hồ sơ</Link>}
                {quyen.xemHoSo && <Link href="/dat-phong-cua-toi">Đặt phòng của tôi</Link>}
                {(quyen.quanTri || quyen.leTan) && <Link href={quyen.quanTri ? '/quan-tri' : '/le-tan'}>Khu vực làm việc</Link>}
                <Link href="/dang-xuat" method="post" as="button" className="btn btn-outline-success">Đăng xuất</Link>
            </> : <>
                <Link href="/dang-nhap">Đăng nhập</Link>
                <Link href="/dang-ky" className="btn btn-success">Đăng ký</Link>
            </>}
        </nav>
    );
}
