import { Link, useForm } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import PhanTrang from "../../../components/PhanTrang";
import { tien } from "../../../components/TomTatBaoGia";

const trangThai = {
    cho_xu_ly: "Chờ cọc", cho_xac_nhan: "Chờ xác nhận", da_xac_nhan: "Đã xác nhận", dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất", da_huy: "Đã hủy", het_han: "Hết hạn", khong_den: "Không đến",
};

function hienNgay(date) {
    return date.split('-').reverse().join('/');
}

const cheDo = { dang_xu_ly: 'Đang xử lý', tat_ca: 'Tất cả', den_hom_nay: 'Đến hôm nay', yeu_cau: 'Yêu cầu đổi/hủy' };

export default function DanhSach({ phieu, boLoc, homNay, traMa }) {
    const form = useForm({ tim: boLoc.tim, kenh: boLoc.kenh, trang_thai: boLoc.trang_thai,
        yeu_cau_cho: boLoc.yeu_cau_cho, che_do: boLoc.che_do, loai_ngay: boLoc.loai_ngay,
        tu_ngay: boLoc.tu_ngay, den_ngay: boLoc.den_ngay });
    const { errors } = form;
    const change = event => form.setData(event.target.name, event.target.value);
    const submit = event => {
        event.preventDefault();
        form.get('/le-tan/don-dat-phong', { preserveState: 'errors' });
    };
    const summary = [cheDo[boLoc.che_do],
        boLoc.tu_ngay && `${boLoc.loai_ngay === 'ngay_nhan' ? 'Nhận phòng' : 'Đặt đơn'}: ${hienNgay(boLoc.tu_ngay)}${boLoc.den_ngay && boLoc.den_ngay !== boLoc.tu_ngay ? ` – ${hienNgay(boLoc.den_ngay)}` : ''}`,
        boLoc.che_do === 'den_hom_nay' && `Ngày ${hienNgay(homNay)}`,
        boLoc.tim && `Tìm: ${boLoc.tim}`, boLoc.kenh && (boLoc.kenh === 'tai_quay' ? 'Tại quầy' : 'Online'),
        boLoc.trang_thai && trangThai[boLoc.trang_thai], boLoc.yeu_cau_cho && 'Có yêu cầu chờ'].filter(Boolean).join(' · ');
    return <NhanVienLayout title="Đơn đặt phòng" description="Theo dõi chung đơn online và tại quầy, tiền đã thu và yêu cầu đang chờ." panel={false}
        action={<Link href="/le-tan/dat-phong" className="btn btn-success">Tạo đơn tại quầy</Link>}>
        <nav className="d-flex flex-wrap gap-2 mb-3" aria-label="Danh sách đơn đặt phòng">
            {Object.entries(cheDo).map(([key, label]) => <Link key={key} href={`/le-tan/don-dat-phong?che_do=${key}`}
                className={`btn ${boLoc.che_do === key ? 'btn-success' : 'btn-outline-success'}`}
                aria-current={boLoc.che_do === key ? 'page' : undefined}>{label}</Link>)}
        </nav>
        <section className="work-panel mb-4">
            <form onSubmit={submit} className="row g-3 align-items-end" noValidate aria-busy={form.processing}>
                <div className="col-lg-4 col-md-6"><label className="form-label" htmlFor="tim-don">Mã đơn, tên hoặc số điện thoại</label>
                    <input id="tim-don" name="tim" className="form-control" maxLength="100" value={form.data.tim} onChange={change} aria-describedby="goi-y-tim" /></div>
                <div className="col-lg-2 col-md-3"><label className="form-label" htmlFor="kenh-don">Kênh đặt</label>
                    <select id="kenh-don" name="kenh" className="form-select" value={form.data.kenh} onChange={change}><option value="">Tất cả</option><option value="truc_tuyen">Online</option><option value="tai_quay">Tại quầy</option></select></div>
                <div className="col-lg-2 col-md-3"><label className="form-label" htmlFor="trang-thai-don">Trạng thái</label>
                    <select id="trang-thai-don" name="trang_thai" className="form-select" value={form.data.trang_thai} onChange={change}><option value="">{boLoc.che_do === 'dang_xu_ly' ? 'Các trạng thái đang xử lý' : 'Tất cả'}</option>{Object.entries(trangThai).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></div>
                <div className="col-lg-4 col-md-6"><label className="form-label" htmlFor="yeu-cau-don">Yêu cầu đổi/hủy</label>
                    <select id="yeu-cau-don" name="yeu_cau_cho" className="form-select" value={form.data.yeu_cau_cho} onChange={change}><option value="">Tất cả</option><option value="1">Đang chờ</option></select></div>
                <p id="goi-y-tim" className="small text-secondary mb-0">Nhập đầy đủ mã đơn để tìm trong toàn bộ lịch sử, bỏ qua các bộ lọc khác. Tìm tên/số điện thoại kết hợp với bộ lọc đang chọn.</p>
                <div className="col-md-4"><label className="form-label" htmlFor="loai-ngay">Lọc theo</label>
                    <select id="loai-ngay" name="loai_ngay" className="form-select" value={form.data.loai_ngay} onChange={change}>
                        <option value="ngay_dat">Ngày đặt đơn</option><option value="ngay_nhan">Ngày nhận phòng</option></select></div>
                {[['tu_ngay', 'Từ ngày'], ['den_ngay', 'Đến ngày (tùy chọn)']].map(([key, label]) => <div className="col-md-4" key={key}>
                    <label className="form-label" htmlFor={key}>{label}</label>
                    <input id={key} name={key} type="date" className={`form-control${errors[key] ? ' is-invalid' : ''}`} value={form.data[key]} onChange={change}
                        aria-invalid={Boolean(errors[key])} aria-describedby={errors[key] ? `${key}-error` : 'goi-y-ngay'} />
                    {errors[key] && <p id={`${key}-error`} className="invalid-feedback" role="alert">{errors[key]}</p>}</div>)}
                <p id="goi-y-ngay" className="small text-secondary mb-0">Bỏ trống để xem mọi ngày. Chỉ chọn Từ ngày để xem một ngày; thêm Đến ngày để xem khoảng ngày. Các lựa chọn xem nhanh sẽ đặt lại bộ lọc.</p>
                {Object.keys(errors).length > 0 && <p className="col-12 text-danger mb-0" role="alert">{Object.values(errors).join(" ")}</p>}
                <div className="col-12 d-flex flex-wrap gap-2"><button className="btn btn-success" type="submit" disabled={form.processing}>{form.processing ? 'Đang tìm…' : 'Áp dụng bộ lọc'}</button><Link href="/le-tan/don-dat-phong?che_do=tat_ca" className="btn btn-outline-secondary">Xóa bộ lọc</Link></div>
            </form>
        </section>
        <section className="work-panel">
            <div className="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3"><h2 className="h5 mb-0">Danh sách đơn đặt phòng</h2><span className="text-muted">{phieu.total} đơn</span></div>
            <p className="small text-secondary">{summary}</p>
            {traMa && <p className="alert alert-info" role="status">Đã tìm theo đúng mã đơn trong toàn bộ lịch sử. Các bộ lọc khác đã được bỏ qua.</p>}
            {phieu.data.length === 0 ? <div role="status"><p>Không có đơn phù hợp với điều kiện phía trên.</p><Link href="/le-tan/don-dat-phong?che_do=tat_ca" className="btn btn-outline-success btn-sm">Xóa bộ lọc và xem tất cả</Link></div> :
                <div className="table-responsive"><table className="table align-middle"><thead><tr><th>Mã đơn</th><th>Khách và liên hệ</th><th>Kênh · trạng thái</th><th>Lưu trú</th><th>Tiền phòng</th><th>Đã thu ròng</th><th>Chi tiết</th></tr></thead>
                    <tbody>{phieu.data.map(p => <tr key={p.id}><td><strong style={{ overflowWrap: 'anywhere' }}>{p.ma}</strong><br /><small className="text-muted">{hienNgay(p.ngay_dat)} · {p.gio_dat}</small></td>
                        <td>{p.ten_khach}<br /><small>{p.so_dien_thoai_lien_he}</small></td>
                        <td>
                            {p.kenh_dat === "tai_quay" ? "Tại quầy" : "Online"}<br />
                            <span className="booking-status" data-status={p.trang_thai}>{trangThai[p.trang_thai] || p.trang_thai}</span>
                            {p.cho_lau && <div className="text-danger small fw-semibold">Chờ lâu · cần duyệt</div>}
                            {p.yeu_cau_cho > 0 && <div><span className="badge text-bg-warning">{p.yeu_cau_cho} yêu cầu chờ</span></div>}
                        </td>
                        <td>{p.so_phong} phòng<br /><small>{p.ngay_nhan} → {p.ngay_tra}</small></td><td>{tien(p.tong_tien_phong)}</td><td>{tien(p.tien_da_thu)}</td>
                        <td><Link className="btn btn-outline-success btn-sm" href={`/le-tan/don-dat-phong/${p.id}`}>Xem đơn</Link></td></tr>)}</tbody></table></div>}
            <PhanTrang data={phieu} />
        </section>
    </NhanVienLayout>;
}
