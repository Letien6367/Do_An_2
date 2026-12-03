import { Link } from '@inertiajs/react';
import NhanVienLayout from '../../layouts/NhanVienLayout';
import { tenHanhDong } from '../../nhatKy';

export default function TrangChu({ taiKhoan, tongQuan, hoatDong }) {
    const shortcuts = [
        ['/quan-tri/loai-phong/them', 'Thêm loại phòng', 'Thông tin, tiện nghi và bộ ảnh phòng nghỉ.'],
        ['/quan-tri/gia-phong', 'Cập nhật giá', 'Thiết lập giá theo ngày hoặc cuối tuần.'],
        ['/quan-tri/nhan-vien/them', 'Thêm nhân viên', 'Tài khoản và quyền truy cập khu vực làm việc.'],
    ];
    return (
        <NhanVienLayout title="Tổng quan" description={`Chào ${taiKhoan.ten}, chúc bạn một ngày làm việc hiệu quả.`} panel={false}>
            <div className="summary-grid">
                {[
                    ['/quan-tri/loai-phong', 'Loại phòng', tongQuan.loai_phong, 'Trong danh mục'],
                    ['/quan-tri/loai-phong?trang_thai=1', 'Đang mở bán', tongQuan.dang_mo_ban, 'Loại phòng đang hoạt động'],
                    ['/quan-tri/nhan-vien?trang_thai=1', 'Nhân viên hoạt động', tongQuan.nhan_vien, 'Quản trị viên và lễ tân'],
                ].map(([href, label, value, note]) => <Link href={href} className="summary-card" key={label}>
                    <span>{label}</span><strong>{value}</strong><small>{note}</small>
                </Link>)}
            </div>
            <section className="work-panel mb-4">
                <h2 className="h5">Thao tác nhanh</h2>
                <div className="shortcut-grid">{shortcuts.map(([href, label, detail]) => <Link href={href} className="shortcut-card" key={href}>
                    <h3>{label}</h3><p>{detail}</p>
                </Link>)}</div>
            </section>
            <section className="work-panel">
                <div className="section-heading"><h2 className="h5">Hoạt động gần đây</h2><Link href="/quan-tri/nhat-ky">Xem nhật ký</Link></div>
                {hoatDong.length === 0 ? <p role="status" className="empty-state">Chưa có thao tác được ghi nhận.</p> :
                    <ul className="activity-list">{hoatDong.map(log => <li key={log.id}>
                        <div><strong>{tenHanhDong[log.hanh_dong] ?? log.hanh_dong}</strong><span>{log.nguoi_thuc_hien ?? 'Hệ thống'}</span></div>
                        <time>{new Date(log.thoi_diem_tao).toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' })}</time>
                    </li>)}</ul>}
            </section>
        </NhanVienLayout>
    );
}
