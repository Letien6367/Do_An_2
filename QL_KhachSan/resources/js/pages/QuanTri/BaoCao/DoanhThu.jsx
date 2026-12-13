import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import { tien } from '../../../components/TomTatBaoGia';
import '../../../../css/bao-cao.css';

const types = [
    { key: 'phong', label: 'Tiền phòng', color: '#194b40' },
    { key: 'dich_vu', label: 'Dịch vụ', color: '#b07828' },
    { key: 'phi_huy', label: 'Phí hủy / không đến', color: '#5275a0' },
];
const ngay = value => value.split('-').reverse().join('/');
const tenKy = value => value.length === 7 ? `Tháng ${value.slice(5)}/${value.slice(0, 4)}` : ngay(value);
const fields = ['phong', 'dich_vu', 'phi_huy', 'doanh_thu', 'coc', 'thu_them', 'hoan', 'thu_rong'];

function CoCau({ doanhThu }) {
    let offset = 0;
    const segments = types.map(type => {
        const share = doanhThu.tong > 0 ? doanhThu[type.key] * 100 / doanhThu.tong : 0;
        const segment = `${type.color} ${offset}% ${offset + share}%`;
        offset += share;
        return segment;
    });
    return <section className="work-panel h-100">
        <h2 className="h5">Cơ cấu doanh thu</h2>
        {doanhThu.tong === 0 ? <p className="text-secondary py-4" role="status">Chưa có doanh thu từ hóa đơn trong kỳ này.</p> :
            <div className="revenue-donut" role="img" aria-label={`Tổng doanh thu ${tien(doanhThu.tong)}, chi tiết theo loại ở bên dưới.`}
                style={{ background: `conic-gradient(${segments.join(', ')})` }}>
                <div><small>Tổng doanh thu</small><strong>{tien(doanhThu.tong)}</strong></div>
            </div>}
        <ul className="list-unstyled mb-0">{types.map(type => <li className="revenue-legend" key={type.key}>
            <span><i style={{ background: type.color }} aria-hidden="true" />{type.label}</span>
            <span><strong>{tien(doanhThu[type.key])}</strong><small className="text-secondary d-block text-end">
                {doanhThu.tong > 0 ? (doanhThu[type.key] * 100 / doanhThu.tong).toLocaleString('vi-VN', { maximumFractionDigits: 1 }) : 0}%
            </small></span></li>)}</ul>
    </section>;
}

function BieuDo({ rows }) {
    const [selected, setSelected] = useState(null);
    const current = rows.find(row => row.ky === selected);
    const max = Math.max(0, ...rows.map(row => row.doanh_thu));
    return <section className="work-panel h-100">
        <h2 className="h5">Doanh thu theo thời gian</h2>
        <p className="small text-secondary">Chọn một cột để xem số tiền. Doanh thu tính theo ngày lập hóa đơn.</p>
        {max === 0 ? <p className="text-secondary py-5" role="status">Chưa có doanh thu để vẽ biểu đồ trong kỳ này.</p> : <>
            <div className="revenue-chart-layout">
                <div className="revenue-axis" aria-hidden="true">{[max, max / 2, 0].map((tick, i) => <small key={i}>{Math.round(tick).toLocaleString('vi-VN')} ₫</small>)}</div>
                <div className="revenue-chart-scroll" role="region" aria-label="Biểu đồ doanh thu, cuộn ngang để xem các kỳ" tabIndex={0}>
                    <div className="revenue-bars" style={{ minWidth: Math.max(360, rows.length * 64) }}>
                        {rows.map(row => <div className="revenue-bar-column" key={row.ky}>
                            <div className="revenue-bar-track"><button type="button" className="revenue-bar"
                                style={{ height: `${row.doanh_thu * 100 / max}%` }}
                                aria-label={`${tenKy(row.ky)}, doanh thu ${tien(row.doanh_thu)}`}
                                aria-pressed={selected === row.ky} title={`${tenKy(row.ky)} · ${tien(row.doanh_thu)}`}
                                onClick={() => setSelected(row.ky)} /></div>
                            <small>{row.ky.length === 7 ? row.ky.slice(5) + '/' + row.ky.slice(0, 4) : row.ky.slice(8) + '/' + row.ky.slice(5, 7)}</small>
                        </div>)}
                    </div>
                </div>
            </div>
            <p className="small mt-3 mb-0" role="status">{current
                ? `${tenKy(current.ky)} · Doanh thu ${tien(current.doanh_thu)} · ${current.so_hoa_don} hóa đơn`
                : 'Số tiền từng kỳ được liệt kê đầy đủ trong bảng chi tiết.'}</p>
        </>}
    </section>;
}

export default function DoanhThu({ boLoc, doanhThu, dongTien, chiTiet, soHoaDon, locNhanh }) {
    const form = useForm({ tu_ngay: boLoc.tu_ngay, den_ngay: boLoc.den_ngay, nhom: boLoc.nhom });
    const submit = event => {
        event.preventDefault();
        const start = form.data.tu_ngay;
        const end = form.data.den_ngay;
        if (start && end && (end < start || Date.parse(end) - Date.parse(start) > 366 * 86_400_000)) {
            form.setError('den_ngay', 'Khoảng ngày phải tăng dần và không quá 366 ngày.');
            return;
        }
        form.get('/quan-tri/bao-cao/doanh-thu', { preserveState: 'errors' });
    };
    const quickLink = key => `/quan-tri/bao-cao/doanh-thu?${new URLSearchParams({ ...locNhanh[key], nhom: form.data.nhom })}`;
    return <NhanVienLayout title="Báo cáo doanh thu và dòng tiền" panel={false}>
        <nav className="d-flex flex-wrap gap-2 mb-4" aria-label="Loại báo cáo">
            <Link href="/quan-tri/bao-cao/doanh-thu" className="btn btn-success" aria-current="page">Doanh thu và dòng tiền</Link>
            <Link href="/quan-tri/bao-cao/cong-suat" className="btn btn-outline-success">Công suất và khách hàng</Link>
        </nav>
        <section className="work-panel mb-4">
            <form className="row g-3 align-items-start" onSubmit={submit} noValidate aria-busy={form.processing}>
                {[['tu_ngay', 'Từ ngày'], ['den_ngay', 'Đến ngày']].map(([key, label]) => <div className="col-md-4" key={key}>
                    <label className="form-label" htmlFor={key}>{label}</label>
                    <input className={`form-control${form.errors[key] ? ' is-invalid' : ''}`} id={key} type="date" value={form.data[key]}
                        onChange={e => form.setData(key, e.target.value)} aria-invalid={Boolean(form.errors[key])}
                        aria-describedby={form.errors[key] ? `${key}-error` : undefined} />
                    {form.errors[key] && <p id={`${key}-error`} className="invalid-feedback" role="alert">{form.errors[key]}</p>}
                </div>)}
                <div className="col-md-2"><label className="form-label" htmlFor="nhom-bao-cao">Thống kê theo</label>
                    <select id="nhom-bao-cao" className="form-select" value={form.data.nhom} onChange={e => form.setData('nhom', e.target.value)}>
                        <option value="ngay">Ngày</option><option value="thang">Tháng</option>
                    </select>{form.errors.nhom && <p className="text-danger" role="alert">{form.errors.nhom}</p>}</div>
                <div className="col-md-2"><span className="form-label d-none d-md-block" aria-hidden="true">&nbsp;</span>
                    <button className="btn btn-success w-100" disabled={form.processing}>{form.processing ? 'Đang tải…' : 'Xem báo cáo'}</button></div>
            </form>
            <div className="d-flex gap-2 flex-wrap mt-3">{[['hom_nay', 'Hôm nay'], ['bay_ngay', '7 ngày qua'], ['thang_nay', 'Tháng này']].map(([key, label]) =>
                <Link key={key} className="btn btn-outline-success btn-sm" href={quickLink(key)}>{label}</Link>)}</div>
        </section>
        <p className="text-secondary">Từ {ngay(boLoc.tu_ngay)} đến hết {ngay(boLoc.den_ngay)}, theo giờ Việt Nam.
            {boLoc.nhom === 'thang' && ' Tháng đầu/cuối chỉ tính các ngày thuộc khoảng đã chọn.'}</p>
        <div className="row g-3 mb-4">{[['Tổng doanh thu', tien(doanhThu.tong)], ['Thu ròng', tien(dongTien.thu_rong)], ['Đã hoàn', tien(dongTien.hoan)], ['Hóa đơn phát hành', soHoaDon]].map(([label, value]) =>
            <div className="col-sm-6 col-xl-3" key={label}><section className="work-panel h-100 revenue-metric"><span>{label}</span><strong>{value}</strong></section></div>)}</div>
        <div className="row g-4 mb-4"><div className="col-xl-8"><BieuDo key={`${boLoc.tu_ngay}-${boLoc.den_ngay}-${boLoc.nhom}`} rows={chiTiet} /></div>
            <div className="col-xl-4"><CoCau doanhThu={doanhThu} /></div></div>
        <section className="work-panel mb-4"><h2 className="h5">Dòng tiền giao dịch thành công</h2>
            <div className="d-flex flex-wrap gap-4"><span>Đặt cọc <strong>{tien(dongTien.coc)}</strong></span>
                <span>Thanh toán thêm <strong>{tien(dongTien.thu_them)}</strong></span><span>Đã hoàn <strong>{tien(dongTien.hoan)}</strong></span></div>
            <p className="small text-secondary mt-3 mb-0">Thu ròng = đặt cọc + thanh toán thêm − hoàn tiền. Doanh thu lấy từ hóa đơn phát hành, dòng tiền lấy theo ngày giao dịch thành công.</p>
        </section>
        <section className="work-panel"><h2 className="h5">Chi tiết theo {boLoc.nhom === 'thang' ? 'tháng' : 'ngày'}</h2>
            <div className="table-responsive" tabIndex={0} role="region" aria-label="Bảng chi tiết doanh thu và dòng tiền">
                <table className="table align-middle revenue-detail"><caption className="small">Các kỳ không phát sinh vẫn hiển thị 0. Tiền cọc được tính trong dòng tiền.</caption>
                    <thead><tr>{['Kỳ', 'Hóa đơn', 'Tiền phòng', 'Dịch vụ', 'Phí hủy / không đến', 'Doanh thu', 'Đặt cọc', 'Thu thêm', 'Hoàn tiền', 'Thu ròng'].map(label => <th scope="col" key={label}>{label}</th>)}</tr></thead>
                    <tbody>{chiTiet.map(row => <tr key={row.ky}><th scope="row">{tenKy(row.ky)}</th><td>{row.so_hoa_don}</td>
                        {fields.map(key => <td key={key} className={key === 'doanh_thu' ? 'fw-bold' : undefined}>{tien(row[key])}</td>)}</tr>)}</tbody>
                    <tfoot><tr><th scope="row">Tổng</th><td>{soHoaDon}</td>{[doanhThu.phong, doanhThu.dich_vu, doanhThu.phi_huy, doanhThu.tong, dongTien.coc, dongTien.thu_them, dongTien.hoan, dongTien.thu_rong].map((value, i) => <td key={i}>{tien(value)}</td>)}</tr></tfoot>
                </table>
            </div>
        </section>
    </NhanVienLayout>;
}
