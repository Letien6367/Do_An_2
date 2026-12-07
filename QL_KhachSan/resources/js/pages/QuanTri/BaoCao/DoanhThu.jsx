import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import { tien } from '../../../components/TomTatBaoGia';

export default function DoanhThu({ boLoc, doanhThu, dongTien }) {
    const [from, setFrom] = useState(boLoc.tu_ngay);
    const [to, setTo] = useState(boLoc.den_ngay);
    const submit = event => { event.preventDefault(); router.get('/quan-tri/bao-cao/doanh-thu', { tu_ngay: from, den_ngay: to }); };
    return <NhanVienLayout title="Báo cáo doanh thu và dòng tiền" panel={false}>
        <form className="work-panel row g-3 mb-4" onSubmit={submit}>
            <div className="col-md-5"><label className="form-label" htmlFor="tu_ngay">Từ ngày</label><input className="form-control" id="tu_ngay" type="date" value={from} onChange={e => setFrom(e.target.value)} required /></div>
            <div className="col-md-5"><label className="form-label" htmlFor="den_ngay">Đến ngày</label><input className="form-control" id="den_ngay" type="date" value={to} onChange={e => setTo(e.target.value)} required /></div>
            <div className="col-md-2 d-flex align-items-end"><button className="btn btn-success w-100">Xem báo cáo</button></div>
        </form><p>Khoảng {boLoc.tu_ngay} đến hết {boLoc.den_ngay}, theo giờ Việt Nam. <Link href="/quan-tri/bao-cao/cong-suat">Xem công suất và khách hàng</Link></p>
        <div className="row g-4"><section className="col-lg-6"><div className="work-panel h-100"><h2 className="h5">Doanh thu theo hóa đơn phát hành</h2>
            <dl className="row"><dt className="col-7">Tiền phòng</dt><dd className="col-5 text-end">{tien(doanhThu.phong)}</dd>
                <dt className="col-7">Dịch vụ</dt><dd className="col-5 text-end">{tien(doanhThu.dich_vu)}</dd>
                <dt className="col-7">Phí hủy / không đến</dt><dd className="col-5 text-end">{tien(doanhThu.phi_huy)}</dd>
                <dt className="col-7 border-top pt-2">Tổng doanh thu</dt><dd className="col-5 border-top pt-2 text-end fw-bold">{tien(doanhThu.tong)}</dd></dl>
            <p className="small text-secondary mb-0">Mỗi dòng hóa đơn tính số lượng × đơn giá − giảm. Cọc không cộng vào doanh thu.</p></div></section>
            <section className="col-lg-6"><div className="work-panel h-100"><h2 className="h5">Dòng tiền giao dịch thành công</h2>
                <dl className="row"><dt className="col-7">Đặt cọc</dt><dd className="col-5 text-end">{tien(dongTien.coc)}</dd>
                    <dt className="col-7">Thanh toán thêm</dt><dd className="col-5 text-end">{tien(dongTien.thu_them)}</dd>
                    <dt className="col-7">Đã hoàn</dt><dd className="col-5 text-end">−{tien(dongTien.hoan)}</dd>
                    <dt className="col-7 border-top pt-2">Thu ròng</dt><dd className="col-5 border-top pt-2 text-end fw-bold">{tien(dongTien.thu_rong)}</dd></dl>
                <p className="small text-secondary mb-0">Lọc theo thời điểm tiền được ghi nhận, có thể khác tháng phát hành hóa đơn.</p></div></section></div>
    </NhanVienLayout>;
}
