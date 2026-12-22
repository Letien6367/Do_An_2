import { Link } from '@inertiajs/react';
import Icon from './BieuTuongTrangChu';

export function hienNgay(date) {
    return date.split('-').reverse().join('/');
}

export function DotDenKeTiep({ lich }) {
    if (!lich) return null;

    return (
        <Link className="d-inline-flex align-items-center gap-2 small fw-semibold" href={'/le-tan/bang-phong?ngay=' + lich.ngay}>
            <Icon name="calendar" size={16} />
            Đã xếp {lich.so_phong} phòng cho khách đến ngày {hienNgay(lich.ngay)}
            <Icon name="right" size={15} />
        </Link>
    );
}

export function LichKeTiep({ room, compact = false }) {
    const next = room.lich_ke_tiep;
    if (!next) return null;
    const arrival = hienNgay(next.ngay_nhan_phong);
    const departure = hienNgay(next.ngay_tra_phong);

    return (
        <Link className="small fw-semibold" href={'/le-tan/don-dat-phong/' + next.phieu_id + '/phong/' + next.id + '/nhan'}
            aria-label={'Phòng ' + room.so_phong + ' đã xếp từ ' + arrival + ' đến ' + departure}>
            Đã xếp {compact ? arrival : arrival + ' – ' + departure}
        </Link>
    );
}
