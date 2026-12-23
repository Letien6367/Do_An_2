import ONhap from '../../../components/ONhap';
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

function ThuTien({ phieuId, coHoaDon, conThu }) {
    const khoiTao = () => ({
        ma_yeu_cau_giao_dich: maMoi(), loai: coHoaDon ? "thanh_toan" : "dat_coc",
        phuong_thuc: "tien_mat", so_tien: coHoaDon ? conThu : "", ma_tham_chieu: "", da_doi_chieu: false,
    });
    const form = useForm(khoiTao);
    const chuyenKhoan = form.data.phuong_thuc === "chuyen_khoan";
    const vuotMuc = Number(form.data.so_tien) > conThu;
    const doiThongTin = (thayDoi) => {
        form.clearErrors();
        form.setData({ ...form.data, ...thayDoi, da_doi_chieu: false });
    };
    const send = (event) => {
        event.preventDefault();
        if (form.processing || vuotMuc || !form.data.da_doi_chieu) return;
        form.post(`/le-tan/so-thu/${phieuId}/thu`, {
            preserveScroll: true,
            onSuccess: () => form.setData(khoiTao()),
        });
    };
    return <form onSubmit={send} className="row g-3">
        <div className="col-md-4">
            <label className="form-label" htmlFor="loai-thu">Loại khoản thu</label>
            <select id="loai-thu" className="form-select" value={form.data.loai} onChange={e => doiThongTin({ loai: e.target.value })}>
                {!coHoaDon && <option value="dat_coc">Tiền cọc</option>}
                <option value="thanh_toan">Thanh toán thêm</option>
            </select>
            <Loi form={form} name="loai" />
        </div>
        <div className="col-md-4">
            <label className="form-label" htmlFor="phuong-thuc-thu">Phương thức</label>
            <select id="phuong-thuc-thu" className="form-select" value={form.data.phuong_thuc}
                onChange={e => doiThongTin({ phuong_thuc: e.target.value, ma_tham_chieu: "" })}>
                <option value="tien_mat">Tiền mặt</option>
                <option value="chuyen_khoan">Chuyển khoản</option>
            </select>
            <Loi form={form} name="phuong_thuc" />
        </div>
        <div className="col-md-4">
            <label className="form-label" htmlFor="so-tien-thu">Số tiền (đ)</label>
            <ONhap id="so-tien-thu" label="Số tiền cần thu" currency type="number" min="1" max={conThu} className="form-control"
                value={form.data.so_tien} onChange={e => doiThongTin({ so_tien: e.target.value })} required
                error={vuotMuc ? `Số tiền vượt mức còn thu. Tối đa ${tien(conThu)}.` : form.errors.so_tien}
                aria-describedby={vuotMuc ? undefined : "han-muc-thu"} />
            {!vuotMuc && <div id="han-muc-thu" className="form-text">Tối đa {tien(conThu)}</div>}
        </div>
        {chuyenKhoan && <div className="col-md-6">
            <label className="form-label" htmlFor="chung-tu-thu">Mã giao dịch ngân hàng</label>
            <ONhap label="Mã giao dịch ngân hàng" error={form.errors.ma_tham_chieu} id="chung-tu-thu" className="form-control" maxLength="150" value={form.data.ma_tham_chieu}
                onChange={e => doiThongTin({ ma_tham_chieu: e.target.value })} required />
        </div>}
        <div className="col-md-6 d-flex align-items-end">
            <div className="form-check mb-2">
                <input id="doi-chieu-thu" type="checkbox" className="form-check-input" checked={form.data.da_doi_chieu}
                    onChange={e => form.setData("da_doi_chieu", e.target.checked)} />
                <label htmlFor="doi-chieu-thu" className="form-check-label">
                    {chuyenKhoan ? "Tôi đã đối chiếu và nhận được tiền" : "Tôi đã nhận đủ tiền mặt"}
                </label>
                <Loi form={form} name="da_doi_chieu" />
            </div>
        </div>
        <Loi form={form} name="giao_dich" />
        <div><button className="btn btn-success" disabled={form.processing || vuotMuc || !form.data.da_doi_chieu}>Ghi khoản thu</button></div>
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
        <div className="col-md-3"><label htmlFor={`hoan-${giaoDich.id}`} className="form-label">Số tiền hoàn (còn {tien(conLai)})</label><ONhap label="Số tiền hoàn" currency error={form.errors.so_tien} id={`hoan-${giaoDich.id}`} type="number" min="1" max={conLai} className="form-control" value={form.data.so_tien} onChange={e => form.setData("so_tien", e.target.value)} required /></div>
        <div className="col-md-6"><label htmlFor={`ly-do-${giaoDich.id}`} className="form-label">Lý do đề nghị</label><ONhap label="Lý do đề nghị hoàn" error={form.errors.ly_do} id={`ly-do-${giaoDich.id}`} className="form-control" minLength="10" maxLength="1000" value={form.data.ly_do} onChange={e => form.setData("ly_do", e.target.value)} required /></div>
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
        {form.data.quyet_dinh === "duyet" && <div className="col-md-4"><label htmlFor={`chung-tu-${giaoDich.id}`} className="form-label">Mã chứng từ hoàn</label><ONhap label="Mã chứng từ hoàn" error={form.errors.ma_tham_chieu} id={`chung-tu-${giaoDich.id}`} className="form-control" maxLength="150" value={form.data.ma_tham_chieu} onChange={e => form.setData("ma_tham_chieu", e.target.value)} required /></div>}
        <div className="col-md-5"><label htmlFor={`ghi-chu-${giaoDich.id}`} className="form-label">Ghi chú xử lý</label><ONhap label="Ghi chú xử lý" error={form.errors.ghi_chu} id={`ghi-chu-${giaoDich.id}`} className="form-control" minLength="10" maxLength="1000" value={form.data.ghi_chu} onChange={e => form.setData("ghi_chu", e.target.value)} required /></div>
        {form.data.quyet_dinh === "duyet" && <div className="col-12 form-check ms-2"><input id={`da-hoan-${giaoDich.id}`} type="checkbox" className="form-check-input" checked={form.data.da_thuc_hien} onChange={e => form.setData("da_thuc_hien", e.target.checked)} /><label htmlFor={`da-hoan-${giaoDich.id}`} className="form-check-label">Tôi đã thực hiện hoàn bằng {tenPhuongThuc[giaoDich.phuong_thuc]} và kiểm tra chứng từ</label><Loi form={form} name="da_thuc_hien" /></div>}
        <Loi form={form} name="giao_dich" />
        <div><button className="btn btn-primary" disabled={form.processing || (form.data.quyet_dinh === "duyet" && !form.data.da_thuc_hien)}>Lưu quyết định</button></div>
    </form>;
}

export default function ChiTiet({ phieu, daGiaiPhong, tongTienPhong, tongTamTinh: tamTinh, tienDichVuDaPhucVu, phiDaChot, tongHoaDon, coHoaDon, tongHop, giaoDich }) {
    const { quyen } = usePage().props;
    const [mo, setMo] = useState(null);
    const canQuyetToan = coHoaDon || ['da_huy', 'khong_den', 'da_hoan_tat'].includes(phieu.trang_thai);
    const conTamTinh = tamTinh - Number(tongHop.thu_rong);
    const conThu = coHoaDon ? Number(tongHoaDon) - Number(tongHop.thu_rong) : conTamTinh;
    const choPhepThu = !['cho_xu_ly', 'cho_xac_nhan', 'het_han'].includes(phieu.trang_thai)
        && (!canQuyetToan || coHoaDon) && conThu > 0;
    const reconcile = useForm({});
    const refunds = giaoDich.filter(item => item.loai === 'hoan_tien' && ['thanh_cong', 'cho_xu_ly'].includes(item.trang_thai));
    const pendingRefund = refunds.filter(item => item.trang_thai === 'cho_xu_ly').reduce((sum, item) => sum + Number(item.so_tien), 0);
    const hasGatewayCredit = giaoDich.some(item => item.loai === 'dat_coc' && item.trang_thai === 'thanh_cong' && item.phuong_thuc === 'cong_thanh_toan'
        && Number(item.so_tien) > refunds.filter(refund => refund.giao_dich_goc_id === item.id).reduce((sum, refund) => sum + Number(refund.so_tien), 0));
    const canReconcile = daGiaiPhong && hasGatewayCredit && -conThu > pendingRefund;
    return <NhanVienLayout title="Sổ thu đặt phòng" description={`Phiếu ${phieu.ma} · ${phieu.ten_khach}`} panel={false}>
        <Link href={`/le-tan/khach-hang/${phieu.khach_hang_id}`} className="d-inline-block mb-3">Về hồ sơ khách</Link>
        <div className="row g-3 mb-4">
            {[['Tiền phòng đã chốt', tongTienPhong], ['Đã thu', tongHop.thu], ['Đã hoàn', tongHop.hoan], ['Thu ròng', tongHop.thu_rong], [coHoaDon ? 'Tổng hóa đơn' : conTamTinh < 0 ? 'Cần hoàn tạm tính' : 'Còn thu tạm tính', coHoaDon ? tongHoaDon : Math.abs(conTamTinh)]].map(([label, amount]) => <div className="col-6 col-lg" key={label}><div className="work-panel h-100"><small>{label}</small><div className="fw-bold fs-5">{tien(amount)}</div></div></div>)}
        </div>
        {!coHoaDon && ['da_huy', 'da_xac_nhan', 'dang_luu_tru', 'da_hoan_tat'].includes(phieu.trang_thai) && <div className="alert alert-info">Dịch vụ đã phục vụ: <strong>{tien(tienDichVuDaPhucVu)}</strong>. Phí đã chốt: <strong>{tien(phiDaChot)}</strong>. Tổng tạm tính phòng còn hiệu lực + dịch vụ + phí: <strong>{tien(tamTinh)}</strong>. {conTamTinh >= 0 ? 'Còn thu tạm tính' : 'Cần hoàn tạm tính'}: <strong>{tien(Math.abs(conTamTinh))}</strong>. Số này chưa phải hóa đơn cuối; chỉ ghi vào “Đã thu” sau khi nhận tiền và tạo giao dịch.</div>}
        {coHoaDon && <div className="alert alert-info">Số dư hiện tại: <strong>{conThu >= 0 ? `Còn thu ${tien(conThu)}` : `Cần hoàn ${tien(-conThu)}`}</strong>. <Link href={`/hoa-don/${phieu.id}`}>Xem bảng kê hóa đơn</Link></div>}
        {choPhepThu ? <section className="work-panel mb-4">
            <h2 className="h5">{coHoaDon ? 'Thu khoản còn thiếu trên hóa đơn' : 'Ghi khoản thu'}</h2>
            <ThuTien key={coHoaDon ? conThu : 'tam-tinh'} phieuId={phieu.id} coHoaDon={coHoaDon} conThu={conThu} />
        </section> : <p className="alert alert-info">{canQuyetToan && !coHoaDon && conTamTinh > 0
            ? 'Lập hóa đơn từ chi tiết đơn trước khi thu khoản còn thiếu.' : 'Hiện không có khoản được thu thêm tại quầy.'}</p>}
        {canReconcile && <div className="alert alert-warning"><p>Có tiền cọc qua cổng cần đối soát sau khi giải phóng phòng.</p>
            <button type="button" className="btn btn-outline-primary" disabled={reconcile.processing} onClick={() => reconcile.post(`/le-tan/so-thu/${phieu.id}/doi-soat-cong`, { preserveScroll: true })}>Lập đề nghị đối soát khoản hoàn</button>
            <Loi form={reconcile} name="yeu_cau" /></div>}
        <section className="work-panel"><h2 className="h5 mb-3">Lịch sử giao dịch</h2>
            {giaoDich.length === 0 ? <p role="status">Chưa có khoản thu hoặc hoàn.</p> : giaoDich.map(g => {
                const daGiu = giaoDich.filter(h => h.giao_dich_goc_id === g.id && h.trang_thai !== 'that_bai').reduce((sum, h) => sum + Number(h.so_tien), 0);
                const conLai = Number(g.so_tien) - daGiu;
                return <article className="border rounded-3 p-3 mb-3" key={g.id}>
                    <div className="d-flex flex-wrap justify-content-between gap-2"><div><strong>#{g.id} · {tenLoai[g.loai]}</strong> · {tenPhuongThuc[g.phuong_thuc]}<br /><small>{g.ma_yeu_cau_giao_dich} {g.giao_dich_goc_id && `· Gốc #${g.giao_dich_goc_id}`}</small></div><div><strong>{g.loai === 'hoan_tien' ? '−' : '+'}{tien(g.so_tien)}</strong><br /><span className="badge text-bg-light">{tenTrangThai[g.trang_thai]}</span></div></div>
                    {g.ma_tham_chieu && <small className="d-block mt-2">{g.phuong_thuc === 'tien_mat' && g.loai !== 'hoan_tien' ? 'Mã phiếu thu' : 'Chứng từ'}: {g.ma_tham_chieu}</small>}
                    {g.loai !== 'hoan_tien' && g.trang_thai === 'thanh_cong' && g.phuong_thuc !== 'cong_thanh_toan' && conLai > 0 && <div className="mt-2"><button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => setMo(mo === g.id ? null : g.id)}>{mo === g.id ? 'Đóng' : 'Đề nghị hoàn'}</button>{mo === g.id && <DeNghiHoan phieuId={phieu.id} giaoDich={g} conLai={conLai} />}</div>}
                    {g.loai === 'hoan_tien' && g.trang_thai === 'cho_xu_ly' && quyen.duyetHoanTien && <XuLyHoan phieuId={phieu.id} giaoDich={g} />}
                </article>;
            })}
        </section>
    </NhanVienLayout>;
}
