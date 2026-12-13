import { Head, Link, usePage } from "@inertiajs/react";
import { useState } from "react";
import ThuongHieu from "../components/ThuongHieu";

const groups = [
    {
        name: "Kinh doanh",
        items: [
            ["capNhatDonPhong", "/le-tan/bang-phong", "Bảng lễ tân"],
            ["capNhatDonPhong", "/le-tan/don-dat-phong", "Đơn đặt phòng"],
            ["capNhatDonPhong", "/le-tan/don-phong", "Dọn phòng và báo hỏng"],
            ["capNhatDonPhong", "/le-tan/khach-hang", "Khách và đặt tại quầy"],
            ["phong", "/quan-tri/phong", "Phòng và bảo trì"],
            ["dichVu", "/quan-tri/dich-vu", "Dịch vụ"],
            ["khuyenMai", "/quan-tri/khuyen-mai", "Mã giảm giá"],
            ["hangThanhVien", "/quan-tri/hang-thanh-vien", "Hạng thành viên"],
            ["loaiPhong", "/quan-tri/loai-phong", "Loại phòng"],
            ["giaPhong", "/quan-tri/gia-phong", "Giá theo ngày"],
            ["chinhSach", "/quan-tri/chinh-sach", "Chính sách hủy"],
            ["baoCao", "/quan-tri/bao-cao/doanh-thu", "Báo cáo"],
        ],
    },
    {
        name: "Hệ thống",
        items: [
            ["nhanVien", "/quan-tri/tai-khoan", "Tài khoản"],
            ["nhatKy", "/quan-tri/nhat-ky", "Nhật ký"],
        ],
    },
];

export default function NhanVienLayout({
    title,
    description,
    action,
    panel = true,
    children,
}) {
    const {
        props: { auth, quyen, status },
        url,
    } = usePage();
    const [open, setOpen] = useState(false);
    const path = url.split("?")[0];
    const home = quyen.quanTri ? "/quan-tri" : "/le-tan";
    const role = quyen.quanTri ? "Quản trị viên" : "Lễ tân";
    const date = new Intl.DateTimeFormat("vi-VN", {
        day: "2-digit",
        month: "long",
        year: "numeric",
        timeZone: "Asia/Ho_Chi_Minh",
    }).format(new Date());
    return (
        <div className="work-shell">
            <Head title={title} />
            <aside className="work-sidebar">
                <div className="sidebar-header">
                    <ThuongHieu />
                    <button
                        className="menu-toggle"
                        type="button"
                        aria-controls="work-menu"
                        aria-expanded={open}
                        onClick={() => setOpen(!open)}
                    >
                        {open ? "Đóng menu" : "Menu"}
                    </button>
                </div>
                <div
                    id="work-menu"
                    className={"sidebar-body" + (open ? " is-open" : "")}
                >
                    <nav aria-label="Điều hướng nội bộ" className="work-nav">
                        <Link
                            href={home}
                            aria-current={path === home ? "page" : undefined}
                        >
                            Tổng quan
                        </Link>
                        {groups.map((group) => {
                            const items = group.items.filter(
                                ([permission]) => quyen[permission],
                            );
                            return (
                                items.length > 0 && (
                                    <div key={group.name} className="nav-group">
                                        <p>{group.name}</p>
                                        {items.map(([, href, label]) => (
                                            <Link
                                                key={href}
                                                href={href}
                                                aria-current={
                                                    path === href ||
                                                    path.startsWith(href + "/")
                                                        ? "page"
                                                        : undefined
                                                }
                                            >
                                                {label}
                                            </Link>
                                        ))}
                                    </div>
                                )
                            );
                        })}
                    </nav>
                    <div className="sidebar-account">
                        <div className="account-identity">
                            <span className="avatar" aria-hidden="true">
                                {auth.user.ten.trim().slice(0, 1)}
                            </span>
                            <div>
                                <strong>{auth.user.ten}</strong>
                                <small>{role}</small>
                            </div>
                        </div>
                        <Link method="post" as="button" href="/dang-xuat">
                            Đăng xuất
                        </Link>
                    </div>
                </div>
            </aside>
            <div className="work-content">
                <div className="work-topbar">
                    <span>Khu vực làm việc · {role}</span>
                    <time>{date}</time>
                </div>
                <main className="work-main">
                    <header className="page-heading">
                        <div>
                            <h1>{title}</h1>
                            {description && <p>{description}</p>}
                        </div>
                        {action}
                    </header>
                    {status && (
                        <div className="alert alert-success" role="status">
                            {status}
                        </div>
                    )}
                    <div className={panel ? "work-panel" : undefined}>
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
