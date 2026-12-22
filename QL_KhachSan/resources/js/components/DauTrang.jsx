import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Icon from './BieuTuongTrangChu';
import DoiCheDoMau from './DoiCheDoMau';
import wordmark from '../../images/an-nhien-brand.webp';
import '../../css/trang-chu-mau.css';

export default function DauTrang() {
    const { props: { appName, auth, quyen }, url } = usePage();
    const [open, setOpen] = useState(false);
    const [accountOpen, setAccountOpen] = useState(false);
    const path = url.split(/[?#]/)[0];
    const staff = quyen.leTan || quyen.quanTri;
    const bookings = staff ? '/le-tan/don-dat-phong' : '/dat-phong-cua-toi';
    const account = staff ? { href: quyen.quanTri ? '/quan-tri' : '/le-tan', label: 'Khu vực làm việc' }
        : auth.user ? { href: '/ho-so', label: 'Hồ sơ' } : { href: '/dang-nhap', label: 'Đăng nhập' };

    const accountLabel = staff ? 'Tài khoản' : account.label;

    return (
        <div className="an-home">
            <header className="guesthead">
                <div className="headinner">
                    <Link className="brand" href="/" aria-label={appName + ' · Trang chủ'}>
                        <img src={wordmark} alt={appName} />
                    </Link>
                    <div className="mast-navigation"
                        onBlur={e => { if (!e.currentTarget.contains(e.relatedTarget)) setOpen(false); }}
                        onKeyDown={e => {
                            if (e.key === 'Escape' && open) {
                                setOpen(false);
                                e.currentTarget.querySelector('button').focus();
                            }
                        }}>
                        <button className="mast-menu-toggle" type="button" aria-label="Menu điều hướng"
                            aria-expanded={open} aria-controls="guest-navigation" onClick={() => setOpen(!open)}>
                            <Icon name="menu" size={21} />
                        </button>
                        <nav className="guestnav" id="guest-navigation" aria-label="Điều hướng chính">
                            <Link className="mast-tab" href="/" aria-current={path === '/' ? 'page' : undefined} onClick={() => setOpen(false)}>Trang chủ</Link>
                            <Link className="mast-tab" href="/phong" aria-current={path === '/phong' || path.startsWith('/phong/') ? 'page' : undefined} onClick={() => setOpen(false)}>Phòng nghỉ</Link>
                            <a className="mast-tab" href={path === '/' ? '#khong-gian' : '/#khong-gian'} onClick={() => setOpen(false)}>Trải nghiệm</a>
                            <Link className="mast-tab" href={bookings} aria-current={path === bookings ? 'page' : undefined} onClick={() => setOpen(false)}>Tra cứu đơn</Link>
                        </nav>
                    </div>
                    <div className="headtools">
                        <DoiCheDoMau />
                        {auth.user ? (
                            <div className="account-menu"
                                onBlur={e => { if (!e.currentTarget.contains(e.relatedTarget)) setAccountOpen(false); }}
                                onKeyDown={e => {
                                    if (e.key === 'Escape' && accountOpen) {
                                        setAccountOpen(false);
                                        e.currentTarget.querySelector('button').focus();
                                    }
                                }}>
                                <button className="mast-account" type="button" aria-label={accountLabel}
                                    aria-expanded={accountOpen} aria-controls={accountOpen ? 'account-navigation' : undefined}
                                    onClick={() => setAccountOpen(!accountOpen)}>
                                    <Icon name="user" size={17} />
                                    <span className="mast-account-name">{accountLabel}</span>
                                    <Icon name="chevron" size={14} />
                                </button>
                                {accountOpen && (
                                    <nav className="account-dropdown" id="account-navigation" aria-label="Tài khoản">
                                        <Link href={account.href}>{account.label}</Link>
                                        {!staff && <Link href="/dat-phong-cua-toi">Đặt phòng của tôi</Link>}
                                        <Link href="/doi-mat-khau">Đổi mật khẩu</Link>
                                        <Link href="/dang-xuat" method="post" as="button">Đăng xuất</Link>
                                    </nav>
                                )}
                            </div>
                        ) : (
                            <Link className="mast-account" href={account.href} aria-label={account.label}>
                                <Icon name="user" size={17} />
                                <span className="mast-account-name">{accountLabel}</span>
                            </Link>
                        )}
                        <a className="mast-reserve" href={path === '/' ? '#tim-phong' : '/#tim-phong'}>
                            <Icon name="search" size={17} />
                            Tìm phòng
                        </a>
                    </div>
                </div>
            </header>
        </div>
    );
}
