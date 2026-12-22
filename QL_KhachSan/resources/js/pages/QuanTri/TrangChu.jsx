import { Link } from '@inertiajs/react';
import { DotDenKeTiep, hienNgay } from '../../components/LichXepPhong';
import Icon from '../../components/BieuTuongTrangChu';
import NhanVienLayout from '../../layouts/NhanVienLayout';
import { tenHanhDong } from '../../nhatKy';
import DongTien from '../../components/DongTienQuanTri';
import { tien } from '../../components/TomTatBaoGia';
import '../../../css/tong-quan-quan-tri.css';

const activityDate = new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short', timeStyle: 'short', timeZone: 'Asia/Ho_Chi_Minh',
});
const shortcuts = [
    ['/quan-tri/phong', 'bed', 'Phòng và bảo trì', 'Xem tình trạng phòng và lịch bảo trì.'],
    ['/quan-tri/gia-phong', 'calendar', 'Giá theo ngày', 'Thiết lập giá phòng theo từng giai đoạn.'],
    ['/quan-tri/bao-cao/doanh-thu', 'chart', 'Báo cáo doanh thu', 'Theo dõi doanh thu và dòng tiền.'],
];

const bookings = '/le-tan/don-dat-phong';
const board = '/le-tan/bang-phong';
const capacity = '/quan-tri/bao-cao/cong-suat';
const statuses = {
    cho_xac_nhan: 'Chờ xác nhận', cho_xu_ly: 'Chờ cọc', da_xac_nhan: 'Đã xác nhận',
    dang_luu_tru: 'Đang lưu trú', da_hoan_tat: 'Đã hoàn tất', da_huy: 'Đã hủy',
    khong_den: 'Không đến', het_han: 'Hết hạn',
};

function DonThang({ data, today }) {
    const total = data.truc_tuyen + data.tai_quay;
    const orders = bookings + '?che_do=tat_ca&loai_ngay=ngay_dat&tu_ngay=' + today.slice(0, 8) + '01&den_ngay=' + today;
    return (
        <section className="work-panel manager-orders">
            <div className="manager-heading">
                <h2>Đơn tạo tháng này</h2>
                <Link href={orders}>Xem đơn <Icon name="right" size={15} /></Link>
            </div>
            <strong className="manager-order-total">{total} đơn</strong>
            {total === 0 ? <p className="empty-state">Chưa có đơn đặt phòng trong tháng.</p> : <>
                <div className="manager-channels" aria-hidden="true">
                    <i style={{ width: data.truc_tuyen * 100 / total + '%' }} />
                </div>
                <div className="manager-channel-links">
                    <Link href={orders + '&kenh=truc_tuyen'}><i className="doanh_thu" />Trực tuyến <strong>{data.truc_tuyen}</strong></Link>
                    <Link href={orders + '&kenh=tai_quay'}><i className="thu_rong" />Tại quầy <strong>{data.tai_quay}</strong></Link>
                </div>
                {Object.entries(statuses).filter(([key]) => data.trang_thai[key]).map(([key, label]) => (
                    <Link key={key} href={orders + '&trang_thai=' + key} className="manager-line">
                        <span>{label}</span><strong>{data.trang_thai[key]}</strong><Icon name="right" size={15} />
                    </Link>
                ))}
            </>}
        </section>
    );
}

function TinhTrangPhong({ rooms, total, unassigned, next, today }) {
    const metrics = [
        ['Đang có khách', rooms.dang_o, board],
        ['Đã xếp, chờ nhận phòng', rooms.da_xep, board],
        ['Cần dọn hoặc đang dọn', rooms.don_phong, '/le-tan/don-phong'],
        ['Bảo trì hoặc có sự cố', rooms.bao_tri_su_co, '/quan-tri/phong'],
    ];
    return (
        <section className="work-panel manager-rooms">
            <div className="manager-heading">
                <h2>Tình trạng phòng · {hienNgay(today)}</h2>
                <Link href="/le-tan">Xem sơ đồ <Icon name="right" size={15} /></Link>
            </div>
            {total === 0 ? <p className="empty-state">Chưa có phòng hoạt động.</p> :
                <div className="manager-room-grid">
                    <div className="manager-ring" style={{ '--share': rooms.trong_sach * 100 / total + '%' }}>
                        <div><strong>{rooms.trong_sach} / {total}</strong><span>Trống sạch</span></div>
                    </div>
                    <div>{metrics.map(([label, count, href]) => (
                        <Link key={label} href={href} className="manager-line">
                            <span>{label}</span><strong>{count}</strong><Icon name="right" size={15} />
                        </Link>
                    ))}</div>
                </div>}
            {next && <div className="mb-3"><DotDenKeTiep lich={next} /></div>}
            <div className="manager-room-footer">
                <span>{unassigned} phòng chờ xếp hôm nay</span>
                <Link href={capacity}>Báo cáo công suất <Icon name="right" size={15} /></Link>
            </div>
        </section>
    );
}

function ChoXuLy({ tasks }) {
    const refunds = tasks.hoan_tien;
    const items = [
        ['Đơn chờ xác nhận', tasks.xac_nhan, bookings + '?trang_thai=cho_xac_nhan'],
        ['Đơn chờ đổi hoặc hủy', tasks.doi_huy, bookings + '?che_do=yeu_cau'],
        ['Phòng chờ nhận hôm nay', tasks.cho_nhan, bookings + '?che_do=den_hom_nay'],
        ['Phòng chờ trả hôm nay', tasks.cho_tra, board],
    ];
    if (tasks.qua_ngay_tra) items.unshift(['Phòng quá ngày trả', tasks.qua_ngay_tra, '/le-tan']);
    return (
        <section className="work-panel manager-tasks">
            <div className="manager-heading">
                <h2>Việc cần xử lý</h2>
                <Link href={board}>Bảng lễ tân <Icon name="right" size={15} /></Link>
            </div>
            {refunds.length > 0 ? <details className="manager-refunds" open={refunds.length <= 3}>
                <summary>{refunds.length} yêu cầu hoàn tiền chờ duyệt</summary>
                <div>{refunds.map(item => (
                    <Link key={item.id} href={'/le-tan/so-thu/' + item.phieu_dat_phong_id} className="manager-line">
                        <span>Mở sổ thu đơn #{item.phieu_dat_phong_id}</span>
                        <strong>{tien(item.so_tien)}</strong><Icon name="right" size={15} />
                    </Link>
                ))}</div>
            </details> : <div className="manager-line"><span>Hoàn tiền chờ duyệt</span><strong>0</strong></div>}
            {items.map(([label, count, href]) => (
                <Link key={label} href={href} className="manager-line">
                    <span>{label}</span><strong>{count}</strong><Icon name="right" size={15} />
                </Link>
            ))}
        </section>
    );
}

export default function TrangChu({ tongQuan, hoatDong, ngayBaoCao, capNhat, theoNgay, donThang, tinhTrang, choXuLy, dotDenKeTiep }) {
    const dailyReport = '/quan-tri/bao-cao/doanh-thu?tu_ngay=' + ngayBaoCao + '&den_ngay=' + ngayBaoCao;
    const metrics = [
        { href: dailyReport, icon: 'chart', tone: 'jade', label: 'Doanh thu hôm nay',
            value: tien(tongQuan.doanh_thu_hom_nay), note: tongQuan.so_hoa_don + ' hóa đơn phát hành' },
        { href: dailyReport, icon: 'wallet', tone: 'gold', label: 'Thu ròng hôm nay',
            value: tien(tongQuan.thuc_thu_hom_nay), note: 'Đã hoàn ' + tien(tongQuan.da_hoan) },
        { href: bookings + '?ngay_dat=' + ngayBaoCao, icon: 'document', tone: 'blue', label: 'Đơn tạo hôm nay',
            value: tongQuan.don_hom_nay, note: tongQuan.dem_phong_hom_nay + ' đêm phòng đã xác nhận' },
        { href: '/quan-tri/phong', icon: 'bed', tone: 'jade', label: 'Phòng hoạt động',
            value: tongQuan.phong_dang_mo, note: tinhTrang.trong_sach + ' trống sạch · ' + tinhTrang.dang_o + ' đang ở' },
        { href: '/quan-tri/tai-khoan?vai_tro=le_tan', icon: 'user', tone: 'gold', label: 'Tài khoản lễ tân',
            value: tongQuan.le_tan, note: `${tongQuan.le_tan_hoat_dong} đang hoạt động · ${tongQuan.le_tan - tongQuan.le_tan_hoat_dong} đã khóa` },
        { href: '/le-tan/khach-hang', icon: 'users', tone: 'blue', label: 'Hồ sơ khách hàng',
            value: tongQuan.khach_hang, note: `${tongQuan.khach_co_tai_khoan} có tài khoản · ${tongQuan.khach_hang - tongQuan.khach_co_tai_khoan} khách vãng lai` },
    ];

    return (
        <NhanVienLayout title="Tổng quan quản trị" description={`Khách sạn An Nhiên · Cập nhật lúc ${capNhat} hôm nay`}
            panel={false} overview action={
                <Link href={bookings} className="btn admin-hero-action">Xem đơn đặt phòng <Icon name="right" size={16} /></Link>
            }>
            <section className="admin-metrics manager-metrics" aria-label="Chỉ số vận hành">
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
            <div className="manager-layout">
                <DongTien days={theoNgay} today={ngayBaoCao} />
                <DonThang data={donThang} today={ngayBaoCao} />
                <TinhTrangPhong rooms={tinhTrang} total={tongQuan.phong_dang_mo} unassigned={choXuLy.chua_xep}
                    next={dotDenKeTiep} today={ngayBaoCao} />
                <ChoXuLy tasks={choXuLy} />
            </div>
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
