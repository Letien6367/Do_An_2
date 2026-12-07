import { Link, usePage } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import PhanTrang from "../../../components/PhanTrang";
import { tien } from "../../../components/TomTatBaoGia";

const trangThai = {
    cho_xu_ly: "Chờ xử lý", da_xac_nhan: "Đã xác nhận", dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất", da_huy: "Đã hủy", het_han: "Hết hạn", khong_den: "Không đến",
};

export default function DanhSach({ phieu, boLoc }) {
    const { errors = {} } = usePage().props;
    return <NhanVienLayout title="Đơn đặt phòng" description="Theo dõi chung đơn online và tại quầy, tiền đã thu và yêu cầu đang chờ." panel={false}
        action={<Link href="/le-tan/dat-phong" className="btn btn-success">Tạo đơn tại quầy</Link>}>
        <section className="work-panel mb-4">
            <form method="get" action="/le-tan/don-dat-phong" className="row g-3 align-items-end">
                <div className="col-lg-4 col-md-6"><label className="form-label" htmlFor="tim-don">Mã đơn, tên hoặc số điện thoại</label>
                    <input id="tim-don" name="tim" className="form-control" maxLength="100" defaultValue={boLoc.tim} /></div>
                <div className="col-lg-2 col-md-3"><label className="form-label" htmlFor="kenh-don">Kênh đặt</label>
                    <select id="kenh-don" name="kenh" className="form-select" defaultValue={boLoc.kenh}><option value="">Tất cả</option><option value="truc_tuyen">Online</option><option value="tai_quay">Tại quầy</option></select></div>
                <div className="col-lg-2 col-md-3"><label className="form-label" htmlFor="trang-thai-don">Trạng thái</label>
                    <select id="trang-thai-don" name="trang_thai" className="form-select" defaultValue={boLoc.trang_thai}><option value="">Tất cả</option>{Object.entries(trangThai).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></div>
                <div className="col-lg-2 col-md-4"><label className="form-label" htmlFor="ngay-nhan-don">Ngày nhận phòng</label>
                    <input id="ngay-nhan-don" name="ngay_nhan" type="date" className="form-control" defaultValue={boLoc.ngay_nhan} /></div>
                <div className="col-lg-2 col-md-4"><label className="form-label" htmlFor="yeu-cau-don">Yêu cầu đổi/hủy</label>
                    <select id="yeu-cau-don" name="yeu_cau_cho" className="form-select" defaultValue={boLoc.yeu_cau_cho}><option value="">Tất cả</option><option value="1">Đang chờ</option></select></div>
                {Object.keys(errors).length > 0 && <p className="col-12 text-danger mb-0" role="alert">{Object.values(errors).join(" ")}</p>}
                <div className="col-12 d-flex gap-2"><button className="btn btn-success" type="submit">Áp dụng bộ lọc</button><Link href="/le-tan/don-dat-phong" className="btn btn-outline-secondary">Xóa bộ lọc</Link></div>
            </form>
        </section>
        <section className="work-panel">
            <div className="d-flex justify-content-between align-items-center mb-3"><h2 className="h5 mb-0">Danh sách đơn</h2><span className="text-muted">{phieu.total} đơn</span></div>
            {phieu.data.length === 0 ? <p role="status" className="mb-0">Không có đơn đặt phòng phù hợp. Hãy thử bỏ bớt bộ lọc.</p> :
                <div className="table-responsive"><table className="table align-middle"><thead><tr><th>Mã đơn</th><th>Khách và liên hệ</th><th>Kênh · trạng thái</th><th>Lưu trú</th><th>Tiền phòng</th><th>Đã thu ròng</th><th>Chi tiết</th></tr></thead>
                    <tbody>{phieu.data.map(p => <tr key={p.id}><td><strong>{p.ma}</strong><br /><small className="text-muted">{p.thoi_diem_tao}</small></td>
                        <td>{p.ten_khach}<br /><small>{p.so_dien_thoai_lien_he}</small></td>
                        <td>{p.kenh_dat === "tai_quay" ? "Tại quầy" : "Online"}<br /><span className="badge text-bg-light">{trangThai[p.trang_thai] || p.trang_thai}</span>{p.yeu_cau_cho > 0 && <div><span className="badge text-bg-warning">{p.yeu_cau_cho} yêu cầu chờ</span></div>}</td>
                        <td>{p.so_phong} phòng<br /><small>{p.ngay_nhan} → {p.ngay_tra}</small></td><td>{tien(p.tong_tien_phong)}</td><td>{tien(p.tien_da_thu)}</td>
                        <td><Link className="btn btn-outline-success btn-sm" href={`/le-tan/don-dat-phong/${p.id}`}>Xem đơn</Link></td></tr>)}</tbody></table></div>}
            <PhanTrang data={phieu} />
        </section>
    </NhanVienLayout>;
}
