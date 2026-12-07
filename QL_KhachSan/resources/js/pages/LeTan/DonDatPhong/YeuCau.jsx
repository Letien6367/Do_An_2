import { Link, useForm } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import { tien } from "../../../components/TomTatBaoGia";

export default function YeuCau({ phieu, yeuCau, baoGia, khachDongY, phiHuyDuKien, daThuRong }) {
    const canApprove = phieu.trang_thai === "da_xac_nhan";
    const form = useForm({ quyet_dinh: canApprove ? "duyet" : "tu_choi", ly_do: "" });
    const send = event => {
        event.preventDefault();
        form.post(`/le-tan/don-dat-phong/${phieu.id}/yeu-cau/${yeuCau.id}`);
    };
    return <NhanVienLayout title={`Yêu cầu #${yeuCau.id}`} description={`Đơn ${phieu.ma} · ${yeuCau.loai === "huy" ? "Hủy phòng" : "Đổi ngày"}`} panel={false}>
        <Link href={`/le-tan/don-dat-phong/${phieu.id}`} className="d-inline-block mb-3">← Về đơn đặt phòng</Link>
        <section className="work-panel mb-4"><h2 className="h5">Thông tin yêu cầu</h2>
            <p>Phạm vi: {yeuCau.chi_tiet_dat_phong_id ? `Phòng #${yeuCau.chi_tiet_dat_phong_id}` : "Toàn bộ đơn"}</p>
            {yeuCau.loai === "doi_ngay" && <p>Ngày mới: {yeuCau.ngay_nhan_de_nghi} → {yeuCau.ngay_tra_de_nghi}</p>}
            <p>Lý do khách: {yeuCau.ly_do || "Không có"}</p><p>Trạng thái: {yeuCau.trang_thai === "cho_xu_ly" ? "Chờ xử lý" : yeuCau.trang_thai === "da_duyet" ? "Đã duyệt" : "Đã từ chối"}</p>
            {baoGia && <><h3 className="h6">Báo giá đổi ngày</h3><p>Giá cũ cho phạm vi đổi: {tien(baoGia.tong_cu)} · Giá mới: <strong>{tien(baoGia.tong_moi)}</strong> · Chênh lệch: {tien(baoGia.chenh_lech)}</p>
                <p className={baoGia.chenh_lech !== 0 && !khachDongY ? "alert alert-warning" : "alert alert-success"}>{baoGia.chenh_lech === 0 ? "Không đổi tổng tiền." : khachDongY ? "Khách đã đồng ý báo giá hiện tại." : "Khách chưa đồng ý báo giá hiện tại. Hãy đợi khách xác nhận trên trang đơn của họ."}</p></>}
            {yeuCau.loai === "huy" && <div className="alert alert-info"><p>Phí hủy theo thời điểm khách gửi yêu cầu: <strong>{phiHuyDuKien === null ? "Chưa có dữ liệu" : tien(phiHuyDuKien)}</strong>. Đã thu ròng: <strong>{tien(daThuRong)}</strong>.</p><p className="mb-0">Sau khi duyệt, kiểm tra tiền cần hoàn trong nhật ký/sổ thu và xử lý hoàn riêng. Duyệt hủy không tự ghi một khoản hoàn thành công.</p></div>}
        </section>
        {yeuCau.trang_thai === "cho_xu_ly" && <form onSubmit={send} className="work-panel" noValidate><h2 className="h5 mb-3">Xử lý yêu cầu</h2>
            {!canApprove && <p className="alert alert-warning" role="status">Đơn đã ở trạng thái {phieu.trang_thai === "khong_den" ? "Không đến" : "không còn hiệu lực"}, nên không thể duyệt yêu cầu này. Hãy từ chối và ghi rõ lý do để khách biết.</p>}
            <div className="mb-3"><label htmlFor="quyet-dinh-yeu-cau" className="form-label">Quyết định</label><select id="quyet-dinh-yeu-cau" className="form-select" value={form.data.quyet_dinh} onChange={e => form.setData("quyet_dinh", e.target.value)}>{canApprove && <option value="duyet">Duyệt</option>}<option value="tu_choi">Từ chối</option></select></div>
            {form.data.quyet_dinh === "tu_choi" && <div className="mb-3"><label htmlFor="ly-do-tu-choi" className="form-label">Lý do từ chối</label><textarea id="ly-do-tu-choi" className="form-control" maxLength="1000" value={form.data.ly_do} onChange={e => form.setData("ly_do", e.target.value)} /><small className="text-danger">{form.errors.ly_do}</small></div>}
            {form.errors.yeu_cau && <p className="alert alert-danger" role="alert">{form.errors.yeu_cau}</p>}
            <button className="btn btn-success" disabled={form.processing || (form.data.quyet_dinh === "duyet" && baoGia && baoGia.chenh_lech !== 0 && !khachDongY)}>{form.processing ? "Đang xử lý…" : "Xác nhận quyết định"}</button>
        </form>}
    </NhanVienLayout>;
}
