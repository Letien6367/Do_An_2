import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import Icon from '../components/BieuTuongTrangChu';
import DoiCheDoMau from '../components/DoiCheDoMau';
import ThuongHieu from '../components/ThuongHieu';
import '../../css/quan-tri.css';

const reports = [
    ['baoCao', '/quan-tri/bao-cao/doanh-thu', 'Doanh thu', 'chart'],
    ['baoCao', '/quan-tri/bao-cao/cong-suat', 'Công suất', 'pie'],
];

const groups = [
    ['Vận hành', [
        ['capNhatDonPhong', '/le-tan/bang-phong', 'Bảng lễ tân', 'calendar'],
        ['capNhatDonPhong', '/le-tan/don-dat-phong', 'Đơn đặt phòng', 'document'],
        ['capNhatDonPhong', '/le-tan/don-phong', 'Dọn phòng và báo hỏng', 'tool'],
        ['capNhatDonPhong', '/le-tan/khach-hang', 'Khách và đặt tại quầy', 'users'],
    ]],
    ['Phòng & kinh doanh', [
        ['phong', '/quan-tri/phong', 'Phòng và bảo trì', 'bed'],
        ['loaiPhong', '/quan-tri/loai-phong', 'Loại phòng', 'key'],
        ['giaPhong', '/quan-tri/gia-phong', 'Giá theo ngày', 'calendar'],
        ['dichVu', '/quan-tri/dich-vu', 'Dịch vụ', 'cup'],
        ['khuyenMai', '/quan-tri/khuyen-mai', 'Mã giảm giá', 'ticket'],
        ['hangThanhVien', '/quan-tri/hang-thanh-vien', 'Hạng thành viên', 'star'],
        ['chinhSach', '/quan-tri/chinh-sach', 'Chính sách hủy', 'document'],
    ]],
    ['Hệ thống', [
        ['nhanVien', '/quan-tri/tai-khoan', 'Tài khoản', 'user'],
        ['nhatKy', '/quan-tri/nhat-ky', 'Nhật ký', 'clock'],
    ]],
];

function isCurrent(path, href, home) {
    return path === href || (href !== home && path.startsWith(href + '/'));
}

export default function NhanVienLayout({ title, description, action, panel = true, overview = false, children }) {
    const { props: { auth, quyen, status }, url } = usePage();
    const [open, setOpen] = useState(false);
    const toggle = useRef(null);
    const navigation = useRef(null);
    const path = url.split('?')[0];
    const admin = quyen.quanTri;
    const home = admin ? '/quan-tri' : '/le-tan';
    const role = admin ? 'Quản trị viên' : 'Lễ tân';
    const name = auth.user.ten.trim();
    const avatar = name.split(/\s+/).slice(-2).map(word => Array.from(word)[0]).join('').toLocaleUpperCase('vi-VN');
    const date = new Intl.DateTimeFormat('vi-VN', {
        day: '2-digit', month: 'long', year: 'numeric', timeZone: 'Asia/Ho_Chi_Minh',
    }).format(new Date());
    const visibleGroups = [['Điều hành', [[null, home, 'Tổng quan', 'grid'], ...reports]], ...groups]
        .map(([label, links]) => [label, links.filter(([permission]) => !permission || quyen[permission])])
        .filter(([, links]) => links.length > 0);
    const activePage = visibleGroups.flatMap(([, links]) => links)
        .find(([, href]) => isCurrent(path, href, home));

    useEffect(() => {
        if (!admin || !window.matchMedia('(min-width: 901px)').matches) return;
        const menu = navigation.current;
        const active = menu.querySelector('[aria-current="page"]');
        if (!active) return;
        const menuBox = menu.getBoundingClientRect();
        const linkBox = active.getBoundingClientRect();
        if (linkBox.bottom > menuBox.bottom) menu.scrollTop += linkBox.bottom - menuBox.bottom + 12;
        if (linkBox.top < menuBox.top) menu.scrollTop -= menuBox.top - linkBox.top + 12;
    }, [admin, path]);

    return (
        <div className={admin ? 'work-shell work-shell-admin' : 'work-shell'}>
            <Head title={title} />
            <aside className="work-sidebar" onKeyDown={event => {
                if (event.key === 'Escape' && open) {
                    setOpen(false);
                    toggle.current?.focus();
                }
            }}>
                <div className="sidebar-header">
                    <ThuongHieu />
                    <button ref={toggle} className="menu-toggle" type="button" aria-controls="work-menu"
                        aria-expanded={open} onClick={() => setOpen(!open)}>
                        {admin && <Icon name={open ? 'close' : 'menu'} size={18} />}
                        {open ? 'Đóng menu' : 'Menu'}
                    </button>
                </div>
                <div id="work-menu" className={'sidebar-body' + (open ? ' is-open' : '')}>
                    <nav aria-label="Điều hướng nội bộ" className="work-nav" ref={navigation}>
                        {visibleGroups.map(([label, links]) => (
                            <div key={label} className="nav-group">
                                {(admin || label !== 'Điều hành') && <p>{label}</p>}
                                {links.map(([, href, text, icon]) => (
                                    <Link key={href} href={href} onClick={() => setOpen(false)}
                                        aria-current={isCurrent(path, href, home) ? 'page' : undefined}>
                                        {admin && <Icon name={icon} size={18} />}
                                        {text}
                                    </Link>
                                ))}
                            </div>
                        ))}
                    </nav>
                    {!admin && (
                        <div className="sidebar-account">
                            <div className="account-identity">
                                <span className="avatar" aria-hidden="true">{name.slice(0, 1)}</span>
                                <div><strong>{name}</strong><small>{role}</small></div>
                            </div>
                            <Link method="post" as="button" href="/dang-xuat">Đăng xuất</Link>
                        </div>
                    )}
                </div>
            </aside>
            <div className="work-content">
                <div className="work-topbar">
                    {admin ? <>
                        <nav className="admin-breadcrumb" aria-label="Vị trí hiện tại">
                            <Link href={home}>Quản trị</Link>
                            {path !== home && <><Icon name="right" size={13} /><span>{activePage?.[2] ?? title}</span></>}
                        </nav>
                        <div className="admin-toolbar">
                            <time><Icon name="calendar" size={16} />{date}</time>
                            <DoiCheDoMau />
                            <div className="admin-identity" aria-label={role + ' · ' + name}>
                                <span aria-hidden="true">{avatar}</span>
                                <strong>{name}</strong>
                            </div>
                            <Link className="btn btn-outline-success admin-logout" href="/dang-xuat" method="post" as="button">
                                <Icon name="logout" size={16} />Đăng xuất
                            </Link>
                        </div>
                    </> : <><span>Khu vực làm việc · {role}</span><div className="admin-toolbar"><time>{date}</time><DoiCheDoMau /></div></>}
                </div>
                <main className="work-main">
                    <header className={overview ? 'page-heading admin-overview-heading' : 'page-heading'}>
                        <div>
                            <h1>{title}</h1>
                            {description && <p>{description}</p>}
                        </div>
                        {action}
                    </header>
                    {status && <div className="alert alert-success" role="status">{status}</div>}
                    {panel ? <div className="work-panel">{children}</div> : children}
                </main>
            </div>
        </div>
    );
}
