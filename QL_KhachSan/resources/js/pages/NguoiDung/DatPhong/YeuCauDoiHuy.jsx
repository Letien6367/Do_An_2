import { Link, useForm } from "@inertiajs/react";
import { tien } from "../../../components/TomTatBaoGia";

const nhanTrangThai = { cho_xu_ly: "Đang chờ xử lý", da_duyet: "Đã duyệt", tu_choi: "Đã từ chối" };

export default function YeuCauDoiHuy({ phieu, yeuCau, coTheGui, phiHuyUocTinh, thoiDiemUocTinh }) {
    const eligible = phieu.phong_co_the_gui || [];
    const duringStay = phieu.trang_thai === "dang_luu_tru";
    const wholeBooking = !duringStay && eligible.length === phieu.phong.length;
    const form = useForm({ loai: duringStay ? "huy" : "doi_ngay", chi_tiet_dat_phong_id: wholeBooking ? "" : String(eligible[0] || ""), ngay_nhan_de_nghi: "", ngay_tra_de_nghi: "", ly_do: "" });
    const estimate = phiHuyUocTinh[form.data.chi_tiet_dat_phong_id || "ca_don"] ?? 0;
    const send = event => {
        event.preventDefault();
        form.post(`/dat-phong/${phieu.ma}/yeu-cau`, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };
    return <section className="work-panel mb-4">
        <h2 className="h4">Đổi ngày hoặc hủy</h2>
        <p className="text-secondary">Yêu cầu sẽ được khách sạn xem xét. Gửi yêu cầu chưa đổi lịch, giải phóng phòng hoặc hoàn tiền.</p>
        {coTheGui && <form onSubmit={send} className="row g-3 mb-4" noValidate>
            <div className="col-md-6"><label htmlFor="loai-yeu-cau" className="form-label">Loại yêu cầu</label><select id="loai-yeu-cau" className="form-select" value={form.data.loai} onChange={e => form.setData("loai", e.target.value)}>{!duringStay && <option value="doi_ngay">Đổi ngày</option>}<option value="huy">Hủy đặt phòng</option></select></div>
            <div className="col-md-6"><label htmlFor="pham-vi-yeu-cau" className="form-label">Phạm vi</label><select id="pham-vi-yeu-cau" className="form-select" value={form.data.chi_tiet_dat_phong_id} onChange={e => form.setData("chi_tiet_dat_phong_id", e.target.value)}>{wholeBooking && <option value="">Toàn bộ đơn</option>}{phieu.phong.map((room, index) => eligible.includes(room.id) && <option key={room.id} value={room.id}>Phòng {index + 1} · {room.ten_loai_phong}</option>)}</select></div>
            {form.data.loai === "doi_ngay" && <><div className="col-md-6"><label htmlFor="ngay-nhan-de-nghi" className="form-label">Ngày nhận đề nghị</label><input id="ngay-nhan-de-nghi" type="date" className="form-control" value={form.data.ngay_nhan_de_nghi} onChange={e => form.setData("ngay_nhan_de_nghi", e.target.value)} /><small className="text-danger">{form.errors.ngay_nhan_de_nghi}</small></div><div className="col-md-6"><label htmlFor="ngay-tra-de-nghi" className="form-label">Ngày trả đề nghị</label><input id="ngay-tra-de-nghi" type="date" className="form-control" value={form.data.ngay_tra_de_nghi} onChange={e => form.setData("ngay_tra_de_nghi", e.target.value)} /><small className="text-danger">{form.errors.ngay_tra_de_nghi}</small></div></>}
            <div className="col-12"><label htmlFor="ly-do-yeu-cau" className="form-label">Lý do</label><textarea id="ly-do-yeu-cau" className="form-control" rows="3" maxLength="1000" value={form.data.ly_do} onChange={e => form.setData("ly_do", e.target.value)} /><small className="text-danger">{form.errors.ly_do}</small></div>
            {form.data.loai === "huy" && <div className="col-12"><p className="alert alert-info mb-0">Phí hủy ước tính: <strong>{tien(estimate)}</strong> (tính lúc {thoiDiemUocTinh}, giờ Việt Nam). Chính sách lúc đặt: {phieu.chinh_sach.ten}. Số thực tế sẽ được xác định khi xử lý yêu cầu.</p></div>}
            {form.data.loai === "doi_ngay" && <p className="col-12 small text-secondary mb-0">Ngày và giá mới sẽ được kiểm tra tồn phòng trước khi duyệt.</p>}
            {form.errors.yeu_cau && <p className="col-12 text-danger mb-0" role="alert">{form.errors.yeu_cau}</p>}
            <div className="col-12"><button type="submit" className="btn btn-success" disabled={form.processing}>{form.processing ? "Đang gửi…" : "Gửi yêu cầu"}</button></div>
        </form>}
        {!coTheGui && yeuCau.some(item => item.trang_thai === "cho_xu_ly") && <p className="alert alert-warning">Đơn đang có yêu cầu chờ xử lý. Bạn có thể gửi yêu cầu khác sau khi có kết quả.</p>}
        <h3 className="h5">Lịch sử yêu cầu</h3>
        {yeuCau.length === 0 ? <p role="status">Chưa có yêu cầu đổi hoặc hủy.</p> : <div className="d-grid gap-3">{yeuCau.map(item => <article key={item.id} className="border rounded-3 p-3"><strong>#{item.id} · {item.loai === "huy" ? "Hủy" : "Đổi ngày"}</strong> · {nhanTrangThai[item.trang_thai]}<br /><small>{item.thoi_diem_tao} · {item.chi_tiet_dat_phong_id ? `Phòng #${item.chi_tiet_dat_phong_id}` : "Toàn bộ đơn"}</small>{item.loai === "doi_ngay" && <p className="mb-1">Đề nghị: {item.ngay_nhan_de_nghi} đến {item.ngay_tra_de_nghi}</p>}{item.loai === "huy" && item.phi_huy_uoc_tinh !== null && <p className="mb-1">Phí ước tính khi gửi: {tien(item.phi_huy_uoc_tinh)}</p>}{item.ly_do_tu_choi && <p className="alert alert-warning">Lý do từ chối: {item.ly_do_tu_choi}</p>}<p className="mb-1">Lý do: {item.ly_do}</p>{item.loai === "doi_ngay" && item.trang_thai === "cho_xu_ly" && <Link className="btn btn-outline-success btn-sm" href={`/dat-phong/${phieu.ma}/yeu-cau/${item.id}/bao-gia`}>Xem và đồng ý báo giá mới</Link>}</article>)}</div>}
    </section>;
}
