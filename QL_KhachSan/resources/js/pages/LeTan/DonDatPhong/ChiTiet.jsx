import ONhap from '../../../components/ONhap';
import { SoSao } from '../../../components/DanhGia';
import { useXacNhan } from '../../../components/XacNhanThaoTac';
import { Link, useForm, usePage } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import { tien } from "../../../components/TomTatBaoGia";

const nhanTrangThai = { cho_xu_ly: "Chờ xử lý", cho_xac_nhan: "Chờ xác nhận", da_xac_nhan: "Đã xác nhận", dang_luu_tru: "Đang lưu trú", da_hoan_tat: "Đã hoàn tất", da_huy: "Đã hủy", het_han: "Hết hạn", khong_den: "Không đến", da_duyet: "Đã duyệt", tu_choi: "Từ chối" };
const nhanGiaoDich = { dat_coc: "Đặt cọc", thanh_toan: "Thanh toán", hoan_tien: "Hoàn tiền" };
const nhanPhuongThuc = { tien_mat: "Tiền mặt", chuyen_khoan: "Chuyển khoản", cong_thanh_toan: "Cổng thanh toán" };

function XuLyPhong({ bookingId, room }) {
    const confirmAction = useXacNhan();
    const form = useForm({ chi_tiet_id: room.id, hanh_dong: 'huy_theo_khach', ly_do: '' });
    const absent = form.data.hanh_dong === 'khong_den';
    const fee = absent ? room.phi_khong_den
        : form.data.hanh_dong === 'huy_theo_khach' ? room.phi_huy : 0;
    return <details className="mb-3"><summary>Xử lý riêng phòng chưa nhận</summary>
        <form className="mt-2" onSubmit={async e => {
            e.preventDefault();
            if (await confirmAction(absent ? 'Ghi nhận khách không đến?' : 'Hủy phòng đã chọn?', `Giải phóng phòng đặt #${room.id}. Phí dự kiến ${tien(fee)}.`, absent ? 'Đánh dấu không đến' : 'Hủy phòng', true)) form.post(`/le-tan/don-dat-phong/${bookingId}/${absent ? 'khong-den' : 'quyet-dinh'}`, { preserveScroll: true });
        }}>
            <label>Quyết định<select className="form-select" value={form.data.hanh_dong} onChange={e => form.setData('hanh_dong', e.target.value)}>
                <option value="huy_theo_khach">Hủy theo yêu cầu khách</option><option value="huy_tu_khach_san">Khách sạn chủ động hủy</option>
                {room.co_the_khong_den && <option value="khong_den">Khách không đến</option>}
            </select></label>
            {!absent && <label className="d-block my-2">Lý do<ONhap as="textarea" label="Lý do hủy phòng" error={form.errors.ly_do} className="form-control" required maxLength={1000} value={form.data.ly_do} onChange={e => form.setData('ly_do', e.target.value)} /></label>}
            <p>{absent ? 'Tiền cọc giữ lại cho phòng này' : 'Phí dự kiến cho phòng này'} <strong>{tien(fee)}</strong></p>
            <button disabled={form.processing} className="btn btn-sm btn-outline-danger">Xác nhận xử lý phòng</button>
            {Object.entries(form.errors).map(([field, error]) => field !== 'yeu_cau' && field !== 'ly_do' && <p key={field} role="alert">{error}</p>)}
        </form></details>;
}

export default function ChiTiet({ phieu: p, phong, giaoDich, yeuCau, phiHuy = [], phiHuyTheoKhach = 0, danhGia = {}, coTheKhongDen = false, phiKhongDenDuKien = 0 }) {
    const confirmAction = useXacNhan();
    const decision = useForm({ hanh_dong: "", ly_do: "" });
    const pending = ["cho_xac_nhan", "cho_xu_ly"].includes(p.trang_thai);
    const confirmed = p.trang_thai === "da_xac_nhan";
    const hasRequest = yeuCau.some(item => item.trang_thai === "cho_xu_ly");
    function submitDecision(event) {
        event.preventDefault();
        decision.post('/le-tan/don-dat-phong/' + p.id + '/quyet-dinh', { preserveScroll: true, onSuccess: () => decision.reset() });
    }
    const noShow = useForm({});
    const invoiceForm = useForm({});
    const reply = useForm({ noi_dung_phan_hoi: danhGia.noi_dung_phan_hoi || '' });
    const { quyen, errors } = usePage().props;
    const canReply = quyen?.quanTri;
    return <NhanVienLayout title={`Đơn ${p.ma}`} description={`${p.kenh_dat === "tai_quay" ? "Đặt tại quầy" : "Đặt online"} · ${p.trang_thai === "cho_xu_ly" ? "Chờ cọc" : nhanTrangThai[p.trang_thai] || p.trang_thai}`} panel={false}>
        <Link href="/le-tan/don-dat-phong" className="d-inline-block mb-3">← Danh sách đơn</Link>
        {errors.yeu_cau && <div className="alert alert-danger" role="alert">{errors.yeu_cau}</div>}
        {(pending || confirmed) && !hasRequest && <section className="work-panel mb-4">
            <h2 className="h5">Xử lý đơn</h2>
            {p.trang_thai === "cho_xu_ly" && <p>Đang chờ khách thanh toán cọc. Sau khi nhận cọc, nhân viên có thể xác nhận đơn.</p>}
            <p>Đã thu ròng <strong>{tien(p.tien_da_thu)}</strong></p>
            <form onSubmit={submitDecision}>
                <div className="d-flex flex-wrap gap-2 mb-3">
                    {p.trang_thai === "cho_xac_nhan" && <button type="button" className="btn btn-success" disabled={decision.processing} onClick={() => {
                        decision.transform(() => ({ hanh_dong: "xac_nhan" }));
                        decision.post('/le-tan/don-dat-phong/' + p.id + '/quyet-dinh', { preserveScroll: true, onFinish: () => decision.transform(data => data) });
                    }}>Xác nhận đơn</button>}
                    <button type="button" className="btn btn-outline-danger" disabled={decision.processing}
                        onClick={() => decision.setData("hanh_dong", pending ? "tu_choi" : "huy_theo_khach")}>{pending ? "Từ chối đơn" : "Hủy đơn"}</button>
                </div>
                {confirmed && decision.data.hanh_dong && <label className="form-label">Bên đề nghị hủy
                    <select className="form-select" value={decision.data.hanh_dong} onChange={e => decision.setData("hanh_dong", e.target.value)}>
                        <option value="huy_theo_khach">Khách yêu cầu</option><option value="huy_tu_khach_san">Khách sạn chủ động</option>
                    </select></label>}
                {decision.data.hanh_dong && decision.data.hanh_dong !== "xac_nhan" && <>
                    <label htmlFor="booking-reason">Lý do hiển thị cho khách</label>
                    <ONhap as="textarea" label={pending ? "Lý do từ chối đơn" : "Lý do hủy đơn"} error={decision.errors.ly_do} id="booking-reason" required maxLength={1000} className="form-control mb-2" value={decision.data.ly_do} onChange={e => decision.setData("ly_do", e.target.value)} />
                    <p>{decision.data.hanh_dong === "huy_theo_khach" ? `Phí hủy dự kiến theo chính sách: ${tien(phiHuyTheoKhach)}.` : "Khách sạn chịu trách nhiệm, phí hủy bằng 0."} Kiểm tra khoản hoàn trong sổ thu.</p>
                </>}
                {Object.entries(decision.errors).map(([field, error]) => field !== 'yeu_cau' && field !== 'ly_do' && <p key={field} role="alert" className="text-danger">{error}</p>)}
                {decision.data.hanh_dong && <button className="btn btn-danger" disabled={decision.processing}>{pending ? "Xác nhận từ chối" : "Xác nhận hủy đơn"}</button>}
            </form>
        </section>}
        <div className="row g-4"><div className="col-xl-8">
            <section className="work-panel mb-4"><h2 className="h5 mb-3">Phòng và giá đã chốt</h2>
                {phong.map((room, index) => <div key={room.id} className="border-bottom pb-3 mb-3"><h3 className="h6">Phòng {index + 1} · {room.ten_loai_phong}</h3>
                    <p className="mb-2">{room.ngay_nhan} → {room.ngay_tra} · {room.so_khach} khách</p>
                    <Link className="btn btn-outline-success btn-sm mb-3" href={`/le-tan/don-dat-phong/${p.id}/phong/${room.id}/nhan`}>{room.da_tra ? "Xem chi tiết phòng đã trả" : room.da_nhan ? "Quản lý lưu trú và dịch vụ" : room.co_the_huy ? "Xếp / nhận phòng" : "Xem chi tiết phòng"}</Link>
                    {phong.length > 1 && room.co_the_huy && !hasRequest && <XuLyPhong bookingId={p.id} room={room} />}
                    {room.danh_sach_khach?.length > 0 && <p className="mb-2 text-muted">Người ở: {room.danh_sach_khach.join(", ")}</p>}
                    <div className="table-responsive"><table className="table table-sm"><thead><tr><th>Đêm</th><th>Phòng xếp</th><th>Giá gốc</th><th>Giảm hạng</th><th>Giảm mã</th><th>Thành tiền</th></tr></thead><tbody>
                        {room.dem.map(day => <tr key={day.ngay}><td>{day.ngay}</td><td>{day.so_phong || "Chưa xếp"}</td><td>{tien(day.gia_goc)}</td><td>{tien(day.giam_hang)}</td><td>{tien(day.giam_ma)}</td><td>{tien(day.tong_tien)}</td></tr>)}</tbody></table></div></div>)}
                <strong>Tổng tiền phòng: {tien(p.tong_tien_phong)}</strong></section>
            <section className="work-panel mb-4"><h2 className="h5 mb-3">Yêu cầu đổi hoặc hủy</h2>
                {yeuCau.length === 0 ? <p className="mb-0">Chưa có yêu cầu.</p> : <div className="table-responsive"><table className="table"><thead><tr><th>Loại</th><th>Phạm vi</th><th>Ngày đề nghị</th><th>Lý do</th><th>Trạng thái</th></tr></thead><tbody>
                    {yeuCau.map(y => <tr key={y.id}><td>{y.loai === "huy" ? "Hủy" : "Đổi ngày"}</td><td>{y.chi_tiet_dat_phong_id ? `Phòng #${y.chi_tiet_dat_phong_id}` : "Cả đơn"}</td><td>{y.ngay_nhan_de_nghi ? `${y.ngay_nhan_de_nghi} → ${y.ngay_tra_de_nghi}` : "—"}</td><td>{y.ly_do || "—"}</td><td><Link href={`/le-tan/don-dat-phong/${p.id}/yeu-cau/${y.id}`}>{nhanTrangThai[y.trang_thai] || y.trang_thai} · Xem</Link></td></tr>)}</tbody></table></div>}</section>
            <section className="work-panel"><h2 className="h5 mb-3">Giao dịch</h2>{giaoDich.length === 0 ? <p className="mb-0">Chưa ghi nhận giao dịch.</p> : <div className="table-responsive"><table className="table"><thead><tr><th>Loại</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th><th>Thời điểm</th></tr></thead><tbody>
                {giaoDich.map(g => <tr key={g.id}><td>{nhanGiaoDich[g.loai] || g.loai}</td><td>{nhanPhuongThuc[g.phuong_thuc] || g.phuong_thuc}</td><td>{tien(g.so_tien)}</td><td>{g.trang_thai === "thanh_cong" ? "Thành công" : nhanTrangThai[g.trang_thai] || g.trang_thai}</td><td>{g.thoi_diem_thanh_toan || "—"}</td></tr>)}</tbody></table></div>}</section>
        </div><div className="col-xl-4"><section className="work-panel mb-4"><h2 className="h5 mb-3">Khách và liên hệ</h2>
            <p><strong>Chủ hồ sơ:</strong> <Link href={`/le-tan/khach-hang/${p.khach_hang_id}`}>{p.ten_khach}</Link></p><p><strong>Người liên hệ:</strong> {p.ten_lien_he}</p>
            <p><strong>Điện thoại:</strong> {p.so_dien_thoai_lien_he}</p><p><strong>Email:</strong> {p.email_lien_he || "Chưa có"}</p>
            <p><strong>Tạo lúc:</strong> {p.thoi_diem_tao}</p>{p.han_giu_cho && <p><strong>Giữ chỗ đến:</strong> {p.han_giu_cho}</p>}
            <p><strong>Hạng khi đặt:</strong> {p.ma_hang} ({Number(p.phan_tram_hang)}%)</p><p><strong>Giảm mã khi đặt:</strong> {Number(p.phan_tram_ma)}%</p>
            <p className="mb-0"><strong>Yêu cầu đặc biệt:</strong> {p.yeu_cau_dac_biet || "Không có"}</p></section>
            <section className="work-panel mb-4"><h2 className="h5 mb-3">Tổng hợp tiền</h2><p>Tiền phòng: <strong>{tien(p.tong_tien_phong)}</strong></p><p>Dịch vụ đã phục vụ: <strong>{tien(p.tien_dich_vu_da_phuc_vu)}</strong></p><p>Đã thu ròng: <strong>{tien(p.tien_da_thu)}</strong></p>
                {!p.hoa_don && <p><strong>Tạm tính cần thanh toán:</strong> {tien(Number(p.tien_phong_con_hieu_luc) + Number(p.tien_dich_vu_da_phuc_vu) + Number(p.phi_huy_da_chot))} · {Number(p.tien_phong_con_hieu_luc) + Number(p.tien_dich_vu_da_phuc_vu) + Number(p.phi_huy_da_chot) >= Number(p.tien_da_thu) ? 'Còn thu' : 'Cần hoàn'}: <strong>{tien(Math.abs(Number(p.tien_phong_con_hieu_luc) + Number(p.tien_dich_vu_da_phuc_vu) + Number(p.phi_huy_da_chot) - Number(p.tien_da_thu)))}</strong></p>}
                {phiHuy.length > 0 && <p>Tiền phòng còn hiệu lực: <strong>{tien(p.tien_phong_con_hieu_luc)}</strong> · Phí đã chốt: <strong>{tien(p.phi_huy_da_chot)}</strong> · Tiền có thể cần hoàn: <strong>{tien(p.tien_can_hoan)}</strong></p>}
                {phiHuy.map((item, index) => <p key={index}>{item.loai === "duyet_huy" ? "Phí hủy" : "Phí không đến"} chốt lúc {item.thoi_diem}: <strong>{tien(item.phi_da_chot)}</strong> · Cần hoàn lúc xử lý: {tien(item.can_hoan_luc_xu_ly)}</p>)}
                <p className="text-muted small">Đã thu ròng chỉ tính giao dịch thành công, trừ tiền hoàn. Dịch vụ đã phục vụ được cộng vào tạm tính; số cuối cùng chốt khi lập hóa đơn.</p><Link className="btn btn-success" href={`/le-tan/so-thu/${p.id}`}>Mở sổ thu</Link></section>
            {coTheKhongDen && <section className="work-panel mb-4">
                <h2 className="h5">Khách không đến</h2>
                <p>Đã hết thời gian chờ nhận phòng. Khách sạn sẽ giải phóng các đêm đang giữ và chỉ giữ lại <strong>{tien(phiKhongDenDuKien)}</strong> tiền cọc.</p>
                <button type="button" className="btn btn-outline-danger" disabled={noShow.processing} onClick={async () => {
                    const message = `Giải phóng các đêm đang giữ của đơn ${p.ma}. Tiền cọc giữ lại ${tien(phiKhongDenDuKien)}.`;
                    if (await confirmAction('Đánh dấu cả đơn không đến?', message, 'Đánh dấu không đến', true)) {
                        noShow.post(`/le-tan/don-dat-phong/${p.id}/khong-den`);
                    }
                }}>Đánh dấu không đến</button>
            </section>}
            <section className="work-panel mb-4"><h2 className="h5 mb-3">Chính sách khi đặt</h2><p><strong>{p.chinh_sach?.ten || "Chưa có"}</strong></p><p className="mb-0">{p.chinh_sach?.dieu_khoan || "—"}</p></section>
            {p.hoa_don ? <section className="work-panel"><h2 className="h5 mb-3">Hóa đơn {p.hoa_don.so_hoa_don}</h2><Link href={`/hoa-don/${p.id}`}>Xem / in hóa đơn</Link></section>
                : ["da_hoan_tat", "da_huy", "khong_den"].includes(p.trang_thai) && <section className="work-panel"><h2 className="h5">Quyết toán</h2><p>Xem tiền phòng, dịch vụ và phí hủy trên hóa đơn. Thu hoặc hoàn tiền trong sổ thu.</p>
                    <button type="button" className="btn btn-success" disabled={invoiceForm.processing} onClick={() => invoiceForm.post(`/le-tan/don-dat-phong/${p.id}/hoa-don`)}>Lập hóa đơn</button>
                    {invoiceForm.errors.hoa_don && <p role="alert" className="text-danger">{invoiceForm.errors.hoa_don}</p>}</section>}
            {danhGia.so_sao && <section className="work-panel mt-4"><h2 className="h5">Đánh giá của khách</h2>
                <SoSao value={danhGia.so_sao} />
                <p className="text-break">{danhGia.binh_luan || 'Không có bình luận'}</p>
                {danhGia.noi_dung_phan_hoi && <p>Phản hồi hiện tại: {danhGia.noi_dung_phan_hoi}</p>}
                {canReply && <form onSubmit={e => { e.preventDefault(); reply.post(`/quan-tri/don-dat-phong/${p.id}/phan-hoi`); }}><label className="form-label" htmlFor="phan_hoi">Phản hồi của quản trị viên</label>
                    <ONhap as="textarea" label="Nội dung phản hồi" error={reply.errors.noi_dung_phan_hoi} id="phan_hoi" className="form-control mb-2" maxLength="2000" value={reply.data.noi_dung_phan_hoi} onChange={e => reply.setData('noi_dung_phan_hoi', e.target.value)} />
                    <button className="btn btn-outline-success" disabled={reply.processing}>Lưu phản hồi</button></form>}</section>}
        </div></div>
    </NhanVienLayout>;
}
