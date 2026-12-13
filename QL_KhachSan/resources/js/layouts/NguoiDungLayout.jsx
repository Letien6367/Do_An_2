import { Head, Link, usePage } from '@inertiajs/react';
import DauTrang from '../components/DauTrang';
import ChanTrang from '../components/ChanTrang';

export default function NguoiDungLayout({ title, children }) {
    const { status, auth } = usePage().props;
    return (
        <>
            <Head title={title} />
            <DauTrang />
            <main className="profile-shell">
                <aside className="profile-heading">
                    <span className="avatar" aria-hidden="true">{auth.user.ten.trim().slice(0, 1)}</span>
                    <h1>{title}</h1>
                    <p>{auth.user.ten}</p>
                    <small>Cập nhật thông tin liên hệ để khách sạn có thể hỗ trợ bạn trong kỳ nghỉ.</small>
                    <nav className="profile-nav" aria-label="Tài khoản khách">
                        <Link href="/ho-so" aria-current={title === 'Hồ sơ của tôi' ? 'page' : undefined}>Thông tin cá nhân</Link>
                        <Link href="/dat-phong-cua-toi">Đặt phòng của tôi</Link>
                        <Link href="/dang-xuat" method="post" as="button">Đăng xuất</Link>
                    </nav>
                </aside>
                <section className="profile-body" aria-label="Thông tin cá nhân">
                    <h2 className="h5 mb-4">Thông tin liên hệ</h2>
                    {status && <p className="alert alert-success" role="status">{status}</p>}
                    {children}
                </section>
            </main>
            <ChanTrang />
        </>
    );
}
