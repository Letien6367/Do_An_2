import ONhap from '../../components/ONhap';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { DotDenKeTiep, hienNgay, LichKeTiep } from '../../components/LichXepPhong';
import Icon from '../../components/BieuTuongTrangChu';
import NhanVienLayout from '../../layouts/NhanVienLayout';
import '../../../css/tong-quan-le-tan.css';

const orders = '/le-tan/don-dat-phong';
const board = '/le-tan/bang-phong';
const cleaning = '/le-tan/don-phong';

function trangThai(room) {
    const states = [];
    if (room.trong_sach) states.push('Trống sạch');
    if (room.dang_o) states.push('Đang ở');
    if (room.da_xep) states.push('Đã xếp');
    if (room.trang_thai_ve_sinh === 'can_don') states.push('Cần dọn');
    if (room.trang_thai_ve_sinh === 'dang_don') states.push('Đang dọn');
    if (room.bao_tri) states.push('Bảo trì');
    if (room.su_co) states.push('Có sự cố');
    return states;
}

function Phong({ room }) {
    const state = room.states.join(' · ');
    const Current = room.phieu_id ? Link : 'div';

    return (
        <div className="shift-room" data-state={room.states[0]}>
            <Current className="shift-room-main" href={room.phieu_id ? orders + '/' + room.phieu_id : undefined}
                title={room.ten_loai_phong + ' · ' + state}>
                <span className="shift-dot" />
                <strong>{room.so_phong}</strong>
                <small>{state === 'Trống sạch' && !room.lich_ke_tiep ? room.ten_loai_phong : state}</small>
                {state === 'Trống sạch' && !room.lich_ke_tiep && <span className="visually-hidden">Trống sạch</span>}
            </Current>
            {room.dang_o && room.da_xep && <Link href={orders + '/' + room.phieu_den_id}>Đơn khách sắp đến</Link>}
            <LichKeTiep room={room} compact />
        </div>
    );
}

function SoDo({ rooms, chuaXep, dotDenKeTiep, ngay }) {
    const [filter, setFilter] = useState('Tất cả');
    const matches = (room, label) => label === 'Có lịch sắp tới' ? Boolean(room.lich_ke_tiep) :
        label === 'Tất cả' || room.states.includes(label);
    const counts = ['Tất cả', 'Trống sạch', 'Đang ở', 'Đã xếp', 'Cần dọn', 'Đang dọn', 'Bảo trì', 'Có sự cố', 'Có lịch sắp tới']
        .map(label => [label, rooms.filter(room => matches(room, label)).length]);
    const floors = new Map();
    for (const room of rooms) {
        if (!matches(room, filter)) continue;
        if (!floors.has(room.tang)) floors.set(room.tang, []);
        floors.get(room.tang).push(room);
    }
    return (
        <section className="work-panel shift-map" aria-label="Tình trạng phòng">
            <div className="shift-title">
                <h2>Tình trạng phòng · {hienNgay(ngay)}</h2>
                <Link href={board}>Bảng lễ tân <Icon name="right" size={15} /></Link>
            </div>
            {dotDenKeTiep && <div className="mt-2"><DotDenKeTiep lich={dotDenKeTiep} /></div>}
            <div className="shift-filters" role="group" aria-label="Lọc theo tình trạng phòng">
                {counts.filter(([label, count]) => count || label === 'Tất cả').map(([label, count]) => (
                    <button type="button" key={label} aria-pressed={filter === label} data-state={label}
                        onClick={() => setFilter(label)}>
                        {label !== 'Tất cả' && <span className="shift-dot" />}
                        {label} <strong>{count}</strong>
                    </button>
                ))}
            </div>
            {chuaXep > 0 && <Link className="shift-notice" href={orders + '?che_do=den_hom_nay'}>
                Còn {chuaXep} phòng chưa xếp cho khách đến hôm nay. Xem đơn
            </Link>}
            {!rooms.length && <p className="empty-state">Chưa có phòng hoạt động.</p>}
            {[...floors].map(([floor, items]) => (
                <div className="shift-floor" key={floor}>
                    <h3>Tầng {floor}</h3>
                    <div className="shift-rooms">
                        {items.map(room => <Phong key={room.id} room={room} />)}
                    </div>
                </div>
            ))}
        </section>
    );
}

function Lich({ title, items, href }) {
    return (
        <section className="work-panel shift-schedule">
            <div className="shift-title">
                <h2>{title}</h2>
                <Link href={href}>Xem lịch <Icon name="right" size={15} /></Link>
            </div>
            {items.length === 0 ? <p className="shift-empty"><Icon name="calendar" size={17} /> Không còn phòng nào chờ xử lý.</p> :
                items.map(item => (
                    <Link className="shift-row" key={item.id} href={orders + '/' + item.phieu_id + '/phong/' + item.id + '/nhan'}>
                        <span><strong>{item.ten_lien_he}</strong><small>{item.ten_loai_phong}</small></span>
                        <strong>{item.so_phong ? 'Phòng ' + item.so_phong : 'Chưa xếp phòng'}</strong>
                        <Icon name="right" size={15} />
                    </Link>
                ))}
        </section>
    );
}

export default function TrangChu({ taiKhoan, capNhat, ngay, dotDenKeTiep, phong, choDuyet, choNhan, choTra, daNhan, daTra, donDoiHuy, chuaXep, lichNhan, lichTra, quaNgayTra }) {
    const rooms = phong.map(room => ({ ...room, states: trangThai(room) }));
    const count = state => rooms.filter(room => room.states.includes(state)).length;
    const arrivals = orders + '?che_do=den_hom_nay';
    const metrics = [
        ['Phòng hoạt động', rooms.length, count('Trống sạch') + ' trống sạch · ' + count('Đang ở') + ' đang ở', board, 'bed', 'jade'],
        ['Đơn chờ xác nhận', choDuyet, 'Bao gồm cả đơn đặt trước', orders + '?trang_thai=cho_xac_nhan', 'document', 'gold'],
        ['Phòng chờ nhận hôm nay', choNhan, 'Đã nhận ' + daNhan + ' phòng', arrivals, 'key', 'blue'],
        ['Phòng chờ trả hôm nay', choTra, 'Đã trả ' + daTra + ' phòng', board, 'logout', 'jade'],
    ];
    const tasks = [
        ['Đơn chờ đổi hoặc hủy', donDoiHuy, orders + '?che_do=yeu_cau', 'calendar'],
        ['Phòng cần dọn', count('Cần dọn'), cleaning, 'house'],
        ['Phòng đang dọn', count('Đang dọn'), cleaning, 'clock'],
        ['Phòng bảo trì', count('Bảo trì'), board, 'tool'],
    ];
    return (
        <NhanVienLayout title="Tổng quan ca lễ tân" description={`Chào ${taiKhoan.ten}. Cập nhật lúc ${capNhat} hôm nay.`}
            panel={false} overview action={
                <Link href="/le-tan/khach-hang?chon_khach=1" className="btn admin-hero-action">
                    <Icon name="plus" size={18} /> Đặt phòng tại quầy
                </Link>
            }>
            <div className="shift-home">
                <section className="shift-metrics" aria-label="Tổng quan phòng và đơn đặt">
                    {metrics.map(([label, value, detail, link, icon, tone]) => (
                        <Link className="admin-metric" href={link} key={label}>
                            <div><h2>{label}</h2><strong>{value}</strong><small>{detail}</small></div>
                            <span className="admin-metric-icon" data-tone={tone}><Icon name={icon} size={22} /></span>
                        </Link>
                    ))}
                </section>
                {quaNgayTra.length > 0 && <Lich title="Đã quá ngày trả phòng" items={quaNgayTra} href={orders + '?trang_thai=dang_luu_tru'} />}
                <div className="shift-main">
                    <SoDo rooms={rooms} chuaXep={chuaXep} dotDenKeTiep={dotDenKeTiep} ngay={ngay} />
                    <div className="shift-side">
                        <section className="work-panel">
                            <h2>Tra cứu đơn</h2>
                            <form className="shift-search" method="get" action={orders} role="search">
                                <input type="hidden" name="che_do" value="tat_ca" />
                                <div className="flex-grow-1">
                                    <ONhap label="Mã đơn, tên hoặc số điện thoại" className="form-control" name="tim" aria-label="Mã đơn, tên hoặc số điện thoại"
                                        placeholder="Mã đơn, tên hoặc số điện thoại" maxLength={100} required pattern=".*\S.*"
                                        patternError="Vui lòng nhập mã đơn, tên hoặc số điện thoại." />
                                </div>
                                <button className="btn btn-success align-self-start" aria-label="Tìm đơn"><Icon name="search" /></button>
                            </form>
                        </section>
                        <section className="work-panel shift-tasks">
                            <h2>Công việc trong ca</h2>
                            {tasks.map(([label, total, href, icon]) => (
                                <Link key={label} href={href} className="shift-row">
                                    <Icon name={icon} /><span>{label}</span>
                                    <strong className={total ? 'shift-count active' : 'shift-count'}>{total}</strong>
                                    <Icon name="right" size={15} />
                                </Link>
                            ))}
                        </section>
                    </div>
                </div>
                <div className="shift-agenda">
                    <Lich title="Chờ nhận phòng hôm nay" items={lichNhan} href={board} />
                    <Lich title="Chờ trả phòng hôm nay" items={lichTra} href={board} />
                </div>
            </div>
        </NhanVienLayout>
    );
}
