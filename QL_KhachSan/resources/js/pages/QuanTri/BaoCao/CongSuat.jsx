import ONhap from '../../../components/ONhap';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';

export default function CongSuat({ boLoc, congSuat, don, loaiPhoBien, khachQuayLai }) {
    const [from, setFrom] = useState(boLoc.tu_ngay);
    const [to, setTo] = useState(boLoc.den_ngay);
    const submit = event => { event.preventDefault(); router.get('/quan-tri/bao-cao/cong-suat', { tu_ngay: from, den_ngay: to }); };
    return <NhanVienLayout title="Báo cáo công suất và khách hàng" panel={false}>
        <form className="work-panel row g-3 mb-4" onSubmit={submit}>
            <div className="col-md-5"><label className="form-label" htmlFor="tu_ngay">Từ ngày</label><ONhap label="Ngày bắt đầu báo cáo" className="form-control" id="tu_ngay" type="date" value={from} onChange={e => setFrom(e.target.value)} required /></div>
            <div className="col-md-5"><label className="form-label" htmlFor="den_ngay">Đến ngày</label><ONhap label="Ngày kết thúc báo cáo" className="form-control" id="den_ngay" type="date" value={to} onChange={e => setTo(e.target.value)} required /></div>
            <div className="col-md-2 d-flex align-items-end"><button className="btn btn-success w-100">Xem báo cáo</button></div>
        </form><p>Khoảng {boLoc.tu_ngay} đến hết {boLoc.den_ngay}. <Link href="/quan-tri/bao-cao/doanh-thu">Xem doanh thu và dòng tiền</Link></p>
        <div className="row g-4"><section className="col-lg-6"><div className="work-panel h-100"><h2 className="h5">Công suất phòng</h2>
            <p><strong>{congSuat.phong_dem_da_o}</strong> phòng đêm đã ở / <strong>{congSuat.phong_dem_mo_ban}</strong> phòng đêm mở bán.</p>
            <p className="h3">{congSuat.ty_le === null ? 'Chưa có công suất trong kỳ' : `${congSuat.ty_le}%`}</p>
            <p className="small text-secondary mb-0">Mỗi ngày tại giờ nhận phòng: đếm phòng đang hoạt động, trừ phòng có bảo trì bao phủ ngày đó. Số đêm đã ở được chốt khi khách trả phòng. Kỳ lưu trú đang diễn ra sẽ được cập nhật sau khi trả phòng. Nhật ký tạo/sửa/xóa phòng và bảo trì được dùng để dựng trạng thái lịch sử; phòng nhập trực tiếp không có nhật ký được xem như tồn tại cả kỳ.</p>
        </div></section><section className="col-lg-6"><div className="work-panel h-100"><h2 className="h5">Đơn và khách</h2>
            <p>Tổng đơn tạo trong kỳ: <strong>{don.tong}</strong> · Online: {don.online} · Tại quầy: {don.tai_quay}</p>
            <p>Đơn hủy: <strong>{don.huy}</strong> · Tỷ lệ hủy: {don.ty_le_huy === null ? 'Chưa có đơn' : `${don.ty_le_huy}%`}</p>
            <p>Khách quay lại: <strong>{khachQuayLai}</strong></p>
            <p className="small text-secondary mb-0">Tỷ lệ hủy = đơn ở trạng thái đã hủy / tổng đơn tạo trong kỳ. Khách quay lại là chủ hồ sơ có đơn hoàn tất thứ hai trở đi được tạo trong kỳ; một đơn nhiều phòng vẫn tính một đơn.</p>
        </div></section></div>
        <section className="work-panel mt-4"><h2 className="h5">Loại phòng được đặt nhiều</h2>
            {loaiPhoBien.length === 0 ? <p>Chưa có phòng đặt hợp lệ trong kỳ.</p> : <div className="table-responsive"><table className="table"><thead><tr><th>Loại phòng</th><th>Số phòng đặt</th></tr></thead><tbody>{loaiPhoBien.map(row => <tr key={row.loai_phong_id}><td>{row.ten}</td><td>{row.so_phong}</td></tr>)}</tbody></table></div>}
            <p className="small text-secondary mb-0">Đếm chi tiết phòng của đơn tạo trong kỳ còn hiệu lực hoặc đã hoàn tất; phòng đã trả chỗ không tính.</p>
        </section><section className="work-panel mt-4"><h2 className="h5">Công suất từng ngày</h2><div className="table-responsive"><table className="table"><thead><tr><th>Ngày</th><th>Đêm đã ở</th><th>Phòng đêm mở bán</th></tr></thead><tbody>{congSuat.theo_ngay.map(row => <tr key={row.ngay}><td>{row.ngay}</td><td>{row.phong_dem_da_o}</td><td>{row.phong_dem_mo_ban}</td></tr>)}</tbody></table></div></section>
    </NhanVienLayout>;
}
