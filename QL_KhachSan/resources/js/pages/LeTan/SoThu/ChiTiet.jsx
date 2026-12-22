import { Link, useForm, usePage } from "@inertiajs/react";
import { useState } from "react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import { tien } from "../../../components/TomTatBaoGia";

const maMoi = () => crypto.randomUUID();
const tenLoai = { dat_coc: "Cọc", thanh_toan: "Thu thêm", hoan_tien: "Hoàn tiền" };
const tenPhuongThuc = { tien_mat: "Tiền mặt", chuyen_khoan: "Chuyển khoản", cong_thanh_toan: "Cổng thanh toán" };
const tenTrangThai = { cho_xu_ly: "Chờ duyệt", thanh_cong: "Thành công", that_bai: "Từ chối / thất bại" };

function Loi({ form, name }) {
    return form.errors[name] && <div className="text-danger small mt-1" role="alert">{form.errors[name]}</div>;
}

function ThuTien({ phieuId, conThu }) {
    const form = useForm({ ma_yeu_cau_giao_dich: maMoi(), loai: conThu == null ? "dat_coc" : "thanh_toan", phuong_thuc: "tien_mat", so_tien: conThu ?? "", ma_tham_chieu: "", da_doi_chieu: false });
    const send = (event) => {
        event.preventDefault();
        form.post(`/le-tan/so-thu/${phieuId}/thu`, {
            preserveScroll: true,
            onSuccess: () => form.setData({ ma_yeu_cau_giao_dich: maMoi(), loai: conThu == null ? "dat_coc" : "thanh_toan", phuong_thuc: "tien_mat", so_tien: "", ma_tham_chieu: "", da_doi_chieu: false }),
        });
    };
    return <form onSubmit={send} className="row g-3">
        <div className="col-md-4"><label className="form-label" htmlFor="loai-thu">Loại khoản thu</label><select id="loai-thu" className="form-select" value={form.data.loai} onChange={e => form.setData("loai", e.target.value)}>{conThu == null && <option value="dat_coc">Tiền cọc</option>}<option value="thanh_toan">Thanh toán thêm</option></select><Loi form={form} name="loai" /></div>
        <div className="col-md-4"><label className="form-label" htmlFor="phuong-thuc-thu">Phương thức</label><select id="phuong-thuc-thu" className="form-select" value={form.data.phuong_thuc} onChange={e => form.setData("phuong_thuc", e.target.value)}><option value="tien_mat">Tiền mặt</option><option value="chuyen_khoan">Chuyển khoản</option></select><Loi form={form} name="phuong_thuc" /></div>
        <div className="col-md-4"><label className="form-label" htmlFor="so-tien-thu">Số tiền (đ)</label><input id="so-tien-thu" type="number" min="1" step="1" className="form-control" value={form.data.so_tien} onChange={e => form.setData("so_tien", e.target.value)} required /><Loi form={form} name="so_tien" /></div>
        <div className="col-md-6"><label className="form-label" htmlFor="chung-tu-thu">Mã biên nhận / tham chiếu ngân hàng</label><input id="chung-tu-thu" className="form-control" maxLength="150" value={form.data.ma_tham_chieu} onChange={e => form.setData("ma_tham_chieu", e.target.value)} required /><Loi form={form} name="ma_tham_chieu" /></div>
        <div className="col-md-6 d-flex align-items-end"><div className="form-check mb-2"><input id="doi-chieu-thu" type="checkbox" className="form-check-input" checked={form.data.da_doi_chieu} onChange={e => form.setData("da_doi_chieu", e.target.checked)} /><label htmlFor="doi-chieu-thu" className="form-check-label">Tôi đã nhận tiền và đối chiếu chứng từ</label></div></div>
        <Loi form={form} name="da_doi_chieu" /><Loi form={form} name="giao_dich" />
        <div><button className="btn btn-success" disabled={form.processing || !form.data.da_doi_chieu}>Ghi khoản thu</button></div>
    </form>;
}

function DeNghiHoan({ phieuId, giaoDich, conLai }) {
    const form = useForm({ ma_yeu_cau_giao_dich: maMoi(), so_tien: "", ly_do: "" });
    const send = (event) => {
        event.preventDefault();
        form.post(`/le-tan/so-thu/${phieuId}/hoan/${giaoDich.id}`, {
            preserveScroll: true,
            onSuccess: () => form.setData({ ma_yeu_cau_giao_dich: maMoi(), so_tien: "", ly_do: "" }),
        });
    };
    return <form onSubmit={send} className="row g-2 mt-2">
        <div className="col-md-3"><label htmlFor={`hoan-${giaoDich.id}`} className="form-label">Số tiền hoàn (còn {tien(conLai)})</label><input id={`hoan-${giaoDich.id}`} type="number" min="1" max={conLai} className="form-control" value={form.data.so_tien} onChange={e => form.setData("so_tien", e.target.value)} required /><Loi form={form} name="so_tien" /></div>
        <div className="col-md-6"><label htmlFor={`ly-do-${giaoDich.id}`} className="form-label">Lý do đề nghị</label><input id={`ly-do-${giaoDich.id}`} className="form-control" minLength="10" maxLength="1000" value={form.data.ly_do} onChange={e => form.setData("ly_do", e.target.value)} required /><Loi form={form} name="ly_do" /></div>
        <div className="col-md-3 d-flex align-items-end"><button className="btn btn-outline-primary w-100" disabled={form.processing}>Đề nghị hoàn</button></div>
        <Loi form={form} name="giao_dich" />
    </form>;
}

function XuLyHoan({ phieuId, giaoDich }) {
    const form = useForm({ quyet_dinh: "duyet", ma_tham_chieu: "", ghi_chu: "", da_thuc_hien: false });
    const send = (event) => {
        event.preventDefault();
        form.post(`/le-tan/so-thu/${phieuId}/hoan/${giaoDich.id}/xu-ly`, { preserveScroll: true });
    };
    return <form onSubmit={send} className="row g-2 mt-2">
        <div className="col-md-3"><label htmlFor={`quyet-dinh-${giaoDich.id}`} className="form-label">Quyết định</label><select id={`quyet-dinh-${giaoDich.id}`} className="form-select" value={form.data.quyet_dinh} onChange={e => form.setData("quyet_dinh", e.target.value)}><option value="duyet">Xác nhận đã hoàn</option><option value="tu_choi">Từ chối</option></select></div>
        {form.data.quyet_dinh === "duyet" && <div className="col-md-4"><label htmlFor={`chung-tu-${giaoDich.id}`} className="form-label">Mã chứng từ hoàn</label><input id={`chung-tu-${giaoDich.id}`} className="form-control" maxLength="150" value={form.data.ma_tham_chieu} onChange={e => form.setData("ma_tham_chieu", e.target.value)} required /><Loi form={form} name="ma_tham_chieu" /></div>}
        <div className="col-md-5"><label htmlFor={`ghi-chu-${giaoDich.id}`} className="form-label">Ghi chú xử lý</label><input id={`ghi-chu-${giaoDich.id}`} className="form-control" minLength="10" maxLength="1000" value={form.data.ghi_chu} onChange={e => form.setData("ghi_chu", e.target.value)} required /><Loi form={form} name="ghi_chu" /></div>
        {form.data.quyet_dinh === "duyet" && <div className="col-12 form-check ms-2"><input id={`da-hoan-${giaoDich.id}`} type="checkbox" className="form-check-input" checked={form.data.da_thuc_hien} onChange={e => form.setData("da_thuc_hien", e.target.checked)} /><label htmlFor={`da-hoan-${giaoDich.id}`} className="form-check-label">Tôi đã thực hiện hoàn bằng {tenPhuongThuc[giaoDich.phuong_thuc]} và kiểm tra chứng từ</label><Loi form={form} name="da_thuc_hien" /></div>}
        <Loi form={form} name="giao_dich" />
        <div><button className="btn btn-primary" disabled={form.processing || (form.data.quyet_dinh === "duyet" && !form.data.da_thuc_hien)}>Lưu quyết định</button></div>
    </form>;
}

export default function ChiTiet({ phieu, daGiaiPhong, tongTienPhong, tienPhongConHieuLuc, tienDichVuDaPhucVu, phiDaChot, tongHoaDon, coHoaDon, tongHop, giaoDich }) {
    const { quyen } = usePage().props;
    const [mo, setMo] = useState(null);
    const tamTinh = Number(tienPhongConHieuLuc) + Number(tienDichVuDaPhucVu) + Number(phiDaChot);
    const canQuyetToan = coHoaDon || ['da_huy', 'khong_den', 'da_hoan_tat'].includes(phieu.trang_thai);
    const conThu = coHoaDon ? Number(tongHoaDon) - Number(tongHop.thu_rong) : null;
    const conTamTinh = tamTinh - Number(tongHop.thu_rong);
    const reconcile = useForm({});
    const refunds = giaoDich.filter(item => item.loai === 'hoan_tien' && ['thanh_cong', 'cho_xu_ly'].includes(item.trang_thai));
    const pendingRefund = refunds.filter(item => item.trang_thai === 'cho_xu_ly').reduce((sum, item) => sum + Number(item.so_tien), 0);
    const hasGatewayCredit = giaoDich.some(item => item.loai === 'dat_coc' && item.trang_thai === 'thanh_cong' && item.phuong_thuc === 'cong_thanh_toan'
        && Number(item.so_tien) > refunds.filter(refund => refund.giao_dich_goc_id === item.id).reduce((sum, refund) => sum + Number(refund.so_tien), 0));
    const canReconcile = daGiaiPhong && hasGatewayCredit && -(conThu ?? conTamTinh) > pendingRefund;
    return <NhanVienLayout title="Sổ thu đặt phòng" description={`Phiếu ${phieu.ma} · ${phieu.ten_khach}`} panel={false}>
        <Link href={`/le-tan/khach-hang/${phieu.khach_hang_id}`} className="d-inline-block mb-3">Về hồ sơ khách</Link>
        <div className="row g-3 mb-4">
            {[['Tiền phòng đã chốt', tongTienPhong], ['Đã thu', tongHop.thu], ['Đã hoàn', tongHop.hoan], ['Thu ròng', tongHop.thu_rong], [coHoaDon ? 'Tổng hóa đơn' : conTamTinh < 0 ? 'Cần hoàn tạm tính' : 'Còn thu tạm tính', coHoaDon ? tongHoaDon : Math.abs(conTamTinh)]].map(([label, amount]) => <div className="col-6 col-lg" key={label}><div className="work-panel h-100"><small>{label}</small><div className="fw-bold fs-5">{tien(amount)}</div></div></div>)}
        </div>
        {!coHoaDon && ['da_huy', 'da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'].includes(phieu.trang_thai) && <div className="alert alert-info">Dịch vụ đã phục vụ: <strong>{tien(tienDichVuDaPhucVu)}</strong>. Phí đã chốt: <strong>{tien(phiDaChot)}</strong>. Tổng tạm tính phòng còn hiệu lực + dịch vụ + phí: <strong>{tien(tamTinh)}</strong>. {conTamTinh >= 0 ? 'Còn thu tạm tính' : 'Cần hoàn tạm tính'}: <strong>{tien(Math.abs(conTamTinh))}</strong>. Số này chưa phải hóa đơn cuối; chỉ ghi vào “Đã thu” sau khi nhận tiền và tạo giao dịch.</div>}
        {coHoaDon && <div className="alert alert-info">Số dư hiện tại: <strong>{tongHoaDon - tongHop.thu_rong >= 0 ? `Còn thu ${tien(tongHoaDon - tongHop.thu_rong)}` : `Cần hoàn ${tien(tongHop.thu_rong - tongHoaDon)}`}</strong>. <Link href={`/hoa-don/${phieu.id}`}>Xem bảng kê hóa đơn</Link></div>}
        {['cho_xu_ly', 'cho_xac_nhan', 'het_han'].includes(phieu.trang_thai) || (canQuyetToan && (!coHoaDon || conThu <= 0)) ? <p className="alert alert-info">{canQuyetToan && !coHoaDon && conTamTinh > 0 ? 'Lập hóa đơn từ chi tiết đơn trước khi thu khoản còn thiếu.' : 'Hiện không có khoản được thu thêm tại quầy.'}</p> : <section className="work-panel mb-4"><h2 className="h5">{canQuyetToan ? 'Thu khoản còn thiếu trên hóa đơn' : 'Ghi khoản thu'}</h2><ThuTien key={conThu ?? 'tam-tinh'} phieuId={phieu.id} conThu={conThu} /></section>}
        {canReconcile && <div className="alert alert-warning"><p>Có tiền cọc qua cổng cần đối soát sau khi giải phóng phòng.</p>
            <button type="button" className="btn btn-outline-primary" disabled={reconcile.processing} onClick={() => reconcile.post(`/le-tan/so-thu/${phieu.id}/doi-soat-cong`, { preserveScroll: true })}>Lập đề nghị đối soát khoản hoàn</button>
            <Loi form={reconcile} name="yeu_cau" /></div>}
        <section className="work-panel"><h2 className="h5 mb-3">Lịch sử giao dịch</h2>
            {giaoDich.length === 0 ? <p role="status">Chưa có khoản thu hoặc hoàn.</p> : giaoDich.map(g => {
                const daGiu = giaoDich.filter(h => h.giao_dich_goc_id === g.id && h.trang_thai !== 'that_bai').reduce((sum, h) => sum + Number(h.so_tien), 0);
                const conLai = Number(g.so_tien) - daGiu;
                return <article className="border rounded-3 p-3 mb-3" key={g.id}>
                    <div className="d-flex flex-wrap justify-content-between gap-2"><div><strong>#{g.id} · {tenLoai[g.loai]}</strong> · {tenPhuongThuc[g.phuong_thuc]}<br /><small>{g.ma_yeu_cau_giao_dich} {g.giao_dich_goc_id && `· Gốc #${g.giao_dich_goc_id}`}</small></div><div><strong>{g.loai === 'hoan_tien' ? '−' : '+'}{tien(g.so_tien)}</strong><br /><span className="badge text-bg-light">{tenTrangThai[g.trang_thai]}</span></div></div>
                    {g.ma_tham_chieu && <small className="d-block mt-2">Chứng từ: {g.ma_tham_chieu}</small>}
                    {g.loai !== 'hoan_tien' && g.trang_thai === 'thanh_cong' && g.phuong_thuc !== 'cong_thanh_toan' && conLai > 0 && <div className="mt-2"><button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => setMo(mo === g.id ? null : g.id)}>{mo === g.id ? 'Đóng' : 'Đề nghị hoàn'}</button>{mo === g.id && <DeNghiHoan phieuId={phieu.id} giaoDich={g} conLai={conLai} />}</div>}
                    {g.loai === 'hoan_tien' && g.trang_thai === 'cho_xu_ly' && quyen.duyetHoanTien && <XuLyHoan phieuId={phieu.id} giaoDich={g} />}
                </article>;
            })}
        </section>
    </NhanVienLayout>;
}
