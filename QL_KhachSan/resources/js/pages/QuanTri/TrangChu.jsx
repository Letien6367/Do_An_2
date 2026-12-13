import { Link } from '@inertiajs/react';
import Icon from '../../components/BieuTuongTrangChu';
import NhanVienLayout from '../../layouts/NhanVienLayout';
import { tenHanhDong } from '../../nhatKy';

const number = new Intl.NumberFormat('vi-VN');
const currency = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });
const activityDate = new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short', timeStyle: 'short', timeZone: 'Asia/Ho_Chi_Minh',
});
const shortcuts = [
    ['/quan-tri/phong', 'bed', 'Phòng và bảo trì', 'Xem tình trạng phòng và lịch bảo trì.'],
    ['/quan-tri/gia-phong', 'calendar', 'Giá theo ngày', 'Thiết lập giá phòng theo từng giai đoạn.'],
    ['/quan-tri/bao-cao/doanh-thu', 'chart', 'Báo cáo doanh thu', 'Theo dõi doanh thu và dòng tiền.'],
];

export default function TrangChu({ tongQuan, hoatDong, ngayBaoCao }) {
    const bookings = '/le-tan/don-dat-phong';
    const metrics = [
        { href: '/quan-tri/phong', icon: 'bed', tone: 'jade', label: 'Phòng đang mở',
            value: number.format(tongQuan.phong_dang_mo), note: 'Phòng vật lý đang hoạt động' },
        { href: bookings + '?ngay_dat=' + ngayBaoCao, icon: 'key', tone: 'gold', label: 'Đêm phòng đặt hôm nay',
            value: number.format(tongQuan.dem_phong_hom_nay), note: 'Từ các đơn tạo hôm nay đã được xác nhận' },
        { href: '/quan-tri/bao-cao/doanh-thu?tu_ngay=' + ngayBaoCao + '&den_ngay=' + ngayBaoCao,
            icon: 'wallet', tone: 'blue', label: 'Thực thu hôm nay',
            value: currency.format(tongQuan.thuc_thu_hom_nay), note: 'Tiền cọc và thanh toán sau khi trừ tiền hoàn' },
    ];

    return (
        <NhanVienLayout title="Tổng quan vận hành" description="Theo dõi phòng, đơn đặt và dòng tiền tại An Nhiên."
            panel={false} overview action={
                <Link href={bookings} className="btn admin-hero-action">Xem đơn đặt phòng <Icon name="right" size={16} /></Link>
            }>
            <section className="admin-metrics" aria-label="Chỉ số vận hành">
                {metrics.map(({ href, icon, tone, label, value, note }) => (
                    <Link href={href} className="admin-metric" key={label}>
                        <div>
                            <h2>{label}</h2>
                            <strong>{value}</strong>
                            <small>{note}</small>
                        </div>
                        <span className="admin-metric-icon" data-tone={tone}><Icon name={icon} size={22} /></span>
                    </Link>
                ))}
            </section>
            <section className="admin-quick" aria-labelledby="admin-quick-title">
                <h2 id="admin-quick-title">Truy cập nhanh</h2>
                <div className="admin-shortcuts">
                    {shortcuts.map(([href, icon, label, detail]) => (
                        <Link href={href} className="admin-shortcut" key={href}>
                            <span className="admin-shortcut-icon"><Icon name={icon} size={20} /></span>
                            <div><h3>{label}</h3><p>{detail}</p></div>
                            <Icon name="right" size={16} />
                        </Link>
                    ))}
                </div>
            </section>
            <section className="work-panel admin-activity" aria-labelledby="admin-activity-title">
                <div className="section-heading">
                    <h2 id="admin-activity-title">Hoạt động gần đây</h2>
                    <Link href="/quan-tri/nhat-ky">Xem nhật ký <Icon name="right" size={15} /></Link>
                </div>
                {hoatDong.length === 0 ? <p role="status" className="empty-state">Chưa có thao tác được ghi nhận.</p> : (
                    <ul className="admin-activity-list">
                        {hoatDong.map(log => (
                            <li key={log.id}>
                                <span className="admin-log-icon"><Icon name="clock" size={17} /></span>
                                <div>
                                    <strong>{tenHanhDong[log.hanh_dong] ?? log.hanh_dong}</strong>
                                    <small>{log.nguoi_thuc_hien ?? 'Hệ thống'}</small>
                                </div>
                                <time dateTime={log.thoi_diem_tao}>{activityDate.format(new Date(log.thoi_diem_tao))}</time>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </NhanVienLayout>
    );
}
