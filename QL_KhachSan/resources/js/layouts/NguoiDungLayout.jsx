import { Head, Link, usePage } from '@inertiajs/react';
import DauTrang from '../components/DauTrang';
import ChanTrang from '../components/ChanTrang';

export default function NguoiDungLayout({
    title,
    description = 'Cập nhật thông tin liên hệ để khách sạn có thể hỗ trợ bạn trong kỳ nghỉ.',
    sectionTitle = 'Thông tin liên hệ',
    children,
}) {
    const { props: { status, auth }, url } = usePage();
    const path = url.split('?')[0];
    return (
        <>
            <Head title={title} />
            <DauTrang />
            <main className="profile-shell">
                <aside className="profile-heading">
                    <span className="avatar" aria-hidden="true">{auth.user.ten.trim().slice(0, 1)}</span>
                    <h1>{title}</h1>
                    <p>{auth.user.ten}</p>
                    {description && <small>{description}</small>}
                    <nav className="profile-nav" aria-label="Tài khoản khách">
                        <Link href="/ho-so" aria-current={path === '/ho-so' ? 'page' : undefined}>Thông tin cá nhân</Link>
                        <Link href="/doi-mat-khau" aria-current={path === '/doi-mat-khau' ? 'page' : undefined}>Đổi mật khẩu</Link>
                        <Link href="/dat-phong-cua-toi">Đặt phòng của tôi</Link>
                        <Link href="/dang-xuat" method="post" as="button">Đăng xuất</Link>
                    </nav>
                </aside>
                <section className="profile-body" aria-label={title}>
                    {sectionTitle && <h2 className="h5 mb-4">{sectionTitle}</h2>}
                    {status && <p className="alert alert-success" role="status">{status}</p>}
                    {children}
                </section>
            </main>
            <ChanTrang />
        </>
    );
}
