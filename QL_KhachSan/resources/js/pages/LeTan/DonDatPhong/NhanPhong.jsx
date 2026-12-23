import ONhap from '../../../components/ONhap';
import { useXacNhan } from '../../../components/XacNhanThaoTac';
import { hienNgay } from '../../../components/LichXepPhong';
import { Link, router, useForm } from "@inertiajs/react";
import { useState } from "react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";

export default function NhanPhong({ chiTiet: d, phongTrong, coTheNhan, coTheNhanSom, dieuKienNhan, phongChuyen = [], baoGiaGiaHan, dichVu = [], phieuDichVu = [] }) {
    const confirmAction = useXacNhan();
    const [tenNguoiO, setTenNguoiO] = useState((d.danh_sach_khach || []).join("\n"));
    const dangO = Boolean(d.thoi_diem_nhan_phong && !d.thoi_diem_tra_phong && d.trang_thai_don === "dang_luu_tru");
    const choNhan = !d.thoi_diem_nhan_phong && d.con_giu_cho && ["da_xac_nhan", "dang_luu_tru"].includes(d.trang_thai_don);
    const assign = useForm({ phong_id: "", danh_sach_khach: d.danh_sach_khach?.length ? d.danh_sach_khach : [""] });
    const checkin = useForm({ xac_nhan_som: false });
    const transfer = useForm({ phong_id: "", ly_do: "" });
    const extension = useForm({ ngay_tra_moi: "" });
    const confirmExtension = useForm({});
    const service = useForm({ dich_vu_id: "", so_luong: 1, ma_yeu_cau: crypto.randomUUID() });
    const [serviceError, setServiceError] = useState("");
    const checkout = useForm({});
    const base = `/le-tan/don-dat-phong/${d.phieu_id}/phong/${d.id}`;
    return <NhanVienLayout title={`Phòng đặt #${d.id}`} description={`${d.ma} · ${d.ten_loai_phong}`} panel={false}>
        <Link href={`/le-tan/don-dat-phong/${d.phieu_id}`} className="d-inline-block mb-3">← Về đơn đặt phòng</Link>
        <section className="work-panel mb-4">
            <h2 className="h5">Lịch ở</h2>
            <p>{hienNgay(d.ngay_nhan)} → {hienNgay(d.ngay_tra)} · {d.so_khach} khách</p>
            {d.so_phong && <p>Đã xếp phòng <strong>{d.so_phong}</strong></p>}
            {choNhan && !d.so_phong && <p>Chưa xếp số phòng</p>}
            <p>{d.thoi_diem_tra_phong ? `Đã trả lúc ${d.thoi_diem_tra_phong}` : d.thoi_diem_nhan_phong ?
                `Đã nhận lúc ${d.thoi_diem_nhan_phong}` : d.con_giu_cho ? "Chưa nhận phòng" : "Đã giải phóng phòng"}</p>
            {choNhan && <Link href={"/le-tan/bang-phong?ngay=" + d.ngay_nhan}>
                Xem bảng lễ tân ngày {hienNgay(d.ngay_nhan)}
            </Link>}
        </section>
        {!d.so_phong && choNhan && <form className="work-panel mb-4" noValidate onSubmit={e => { e.preventDefault(); assign.transform(data => ({ ...data, danh_sach_khach: tenNguoiO.split("\n").map(name => name.trim()).filter(Boolean) })); assign.post(`${base}/xep`); }}><h2 className="h5">Xếp phòng vật lý</h2>
            {phongTrong.length === 0 ? <p role="status" className="alert alert-warning">Chưa có phòng cùng loại sạch và trống cho toàn kỳ. Hãy kiểm tra lịch phòng hoặc bảo trì.</p> : <><div className="mb-3"><label htmlFor="phong-xep" className="form-label">Phòng trống</label><select id="phong-xep" className="form-select" value={assign.data.phong_id} onChange={e => assign.setData("phong_id", e.target.value)}><option value="">Chọn phòng</option>{phongTrong.map(room => <option key={room.id} value={room.id}>Phòng {room.so_phong} · tầng {room.tang}</option>)}</select><small className="text-danger">{assign.errors.phong_id}</small></div>
                <div className="mb-3"><label htmlFor="nguoi-o" className="form-label">Tên người ở, mỗi dòng một người</label><textarea id="nguoi-o" className="form-control" rows="4" value={tenNguoiO} onChange={e => setTenNguoiO(e.target.value)} /><small className="text-muted">Tối đa {d.so_khach} người.</small><small className="text-danger d-block">{Object.entries(assign.errors).filter(([key]) => key === "danh_sach_khach" || key.startsWith("danh_sach_khach.")).map(([, message]) => message).join(" ")}</small></div>
                <button className="btn btn-success" disabled={assign.processing || !assign.data.phong_id}>Xếp phòng</button></>}
        </form>}
        {choNhan && <section className="work-panel mb-4"><h2 className="h5">Nhận phòng</h2>
            <p className="small text-secondary">Giờ nhận chuẩn: {dieuKienNhan.gio_chuan} · Giờ kiểm tra: {dieuKienNhan.gio_hien_tai} (Việt Nam).</p>
            {coTheNhanSom ? <>
                <div className="alert alert-info"><strong>Phòng đã sẵn sàng, có thể nhận sớm trong hôm nay.</strong>
                    <p className="mb-0 mt-2">Nhận phòng sớm miễn phí (0 đ). Giữ nguyên ngày trả và giá các đêm đã đặt.</p></div>
                <p>Kiểm tra giấy tờ và xác nhận khách đã có mặt. Giờ nhận thực tế và người xác nhận sẽ được lưu vào nhật ký.</p>
                <button className="btn btn-success" type="button" disabled={checkin.processing} onClick={async () => {
                    if (await confirmAction('Cho nhận phòng sớm?', `Phòng ${d.so_phong} có giờ nhận chuẩn ${dieuKienNhan.gio_chuan}. Khách được nhận sớm miễn phí, giờ nhận thực tế sẽ được ghi lại.`, 'Cho nhận sớm')) {
                        checkin.transform(() => ({ xac_nhan_som: true }));
                        checkin.post(`${base}/nhan`);
                    }
                }}>{checkin.processing ? 'Đang xác nhận…' : 'Cho nhận phòng sớm'}</button>
            </> : coTheNhan ? <><p>Kiểm tra giấy tờ và xác nhận khách đã đến. Thao tác ghi giờ nhận thực tế và người xác nhận vào nhật ký.</p>
                <button className="btn btn-success" type="button" disabled={checkin.processing} onClick={async () => {
                    if (await confirmAction('Xác nhận nhận phòng?', `Khách đã có mặt và sẵn sàng nhận phòng ${d.so_phong}.`, 'Nhận phòng')) {
                        checkin.transform(() => ({ xac_nhan_som: false }));
                        checkin.post(`${base}/nhan`);
                    }
                }}>{checkin.processing ? 'Đang xác nhận…' : 'Xác nhận nhận phòng'}</button></>
                : <p className="alert alert-warning" role="status">{dieuKienNhan.ly_do}</p>}
            {Object.values(checkin.errors).map((message, i) => <p key={i} className="text-danger" role="alert">{message}</p>)}
        </section>}
        {dangO && <div className="row g-3 mt-1"><div className="col-lg-6"><form className="work-panel h-100" onSubmit={e => { e.preventDefault(); transfer.post(`${base}/chuyen`); }}><h2 className="h5">Chuyển phòng hôm nay</h2><p className="text-muted small">Chỉ chuyển các đêm từ hôm nay; phòng cũ sẽ cần dọn.</p><label className="form-label" htmlFor="phong-chuyen">Phòng mới cùng loại</label><select id="phong-chuyen" className="form-select mb-2" value={transfer.data.phong_id} onChange={e => transfer.setData("phong_id", e.target.value)}><option value="">Chọn phòng</option>{phongChuyen.map(room => <option key={room.id} value={room.id}>{room.so_phong}</option>)}</select><label className="form-label" htmlFor="ly-do-chuyen">Lý do</label><textarea id="ly-do-chuyen" className="form-control mb-2" value={transfer.data.ly_do} onChange={e => transfer.setData("ly_do", e.target.value)} />{Object.values(transfer.errors).map((error, i) => <p className="text-danger" key={i}>{error}</p>)}<button className="btn btn-outline-success" disabled={transfer.processing || !transfer.data.phong_id || !transfer.data.ly_do.trim()}>Chuyển phòng</button></form></div>
        <div className="col-lg-6"><div className="work-panel h-100"><h2 className="h5">Gia hạn lưu trú</h2><form onSubmit={e => { e.preventDefault(); extension.post(`${base}/gia-han/bao-gia`); }}><label className="form-label" htmlFor="ngay-tra-moi">Ngày trả mới</label><ONhap label="Ngày trả phòng mới" error={extension.errors.ngay_tra_moi} required id="ngay-tra-moi" type="date" min={d.ngay_tra} className="form-control mb-2" value={extension.data.ngay_tra_moi} onChange={e => extension.setData("ngay_tra_moi", e.target.value)} /><button className="btn btn-outline-success" disabled={extension.processing}>Xem giá gia hạn</button></form>{baoGiaGiaHan && <div className="alert alert-info mt-3"><p>Thêm {baoGiaGiaHan.dem_moi.length} đêm, từ {baoGiaGiaHan.ngay_tra_cu} đến {baoGiaGiaHan.ngay_tra_moi}.</p><strong>Tiền thêm: {Number(baoGiaGiaHan.tien_them).toLocaleString("vi-VN")} đ</strong><p className="small mb-2">Giá đêm cũ giữ nguyên. Chỉ xác nhận nếu khách đồng ý.</p><button className="btn btn-success" disabled={confirmExtension.processing} onClick={() => confirmExtension.post(`${base}/gia-han`)}>Xác nhận gia hạn</button>{confirmExtension.errors.ngay_tra_moi && <p className="text-danger">{confirmExtension.errors.ngay_tra_moi}</p>}</div>}</div></div></div>}
        <section className="work-panel mt-4"><h2 className="h5">Dịch vụ của phòng</h2>{phieuDichVu.length === 0 ? <p>Chưa có dịch vụ.</p> : <div className="table-responsive"><table className="table"><thead><tr><th>Dịch vụ</th><th>Số lượng</th><th>Đơn giá đã chốt</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>{phieuDichVu.map(item => <tr key={item.id}><td>{item.ten_dich_vu}</td><td>{item.so_luong}</td><td>{Number(item.don_gia).toLocaleString("vi-VN")} đ</td><td>{item.trang_thai === "da_yeu_cau" ? "Chờ phục vụ" : item.trang_thai === "da_phuc_vu" ? "Đã phục vụ" : "Đã hủy"}</td><td>{item.trang_thai === "da_yeu_cau" && (choNhan || dangO) && <div className="d-flex gap-2"><button type="button" className="btn btn-success btn-sm" onClick={() => router.post(`${base}/dich-vu/${item.id}`, { trang_thai: "da_phuc_vu" }, { onError: errors => setServiceError(Object.values(errors).join(" ")) })}>Đã phục vụ</button><button type="button" className="btn btn-outline-danger btn-sm" onClick={() => router.post(`${base}/dich-vu/${item.id}`, { trang_thai: "da_huy" }, { onError: errors => setServiceError(Object.values(errors).join(" ")) })}>Hủy</button></div>}</td></tr>)}</tbody></table></div>}{serviceError && <p className="alert alert-danger">{serviceError}</p>}
            {dangO && dichVu.length > 0 && <form className="row g-2 align-items-end" onSubmit={e => { e.preventDefault(); service.post(`${base}/dich-vu`, { onSuccess: () => service.setData({ dich_vu_id: "", so_luong: 1, ma_yeu_cau: crypto.randomUUID() }) }); }}><div className="col-md-6"><label className="form-label" htmlFor="dich-vu-moi">Thêm dịch vụ</label><select id="dich-vu-moi" className="form-select" value={service.data.dich_vu_id} onChange={e => service.setData("dich_vu_id", e.target.value)}><option value="">Chọn dịch vụ</option>{dichVu.map(item => <option key={item.id} value={item.id}>{item.ten} · {Number(item.don_gia).toLocaleString("vi-VN")} đ/{item.don_vi_tinh}</option>)}</select></div><div className="col-md-2"><label className="form-label" htmlFor="so-luong-dich-vu">Số lượng</label><ONhap label="Số lượng dịch vụ" error={service.errors.so_luong} required id="so-luong-dich-vu" type="number" min="1" className="form-control" value={service.data.so_luong} onChange={e => service.setData("so_luong", e.target.value)} /></div><div className="col-md-3"><button className="btn btn-outline-success" disabled={service.processing || !service.data.dich_vu_id}>Thêm yêu cầu</button></div>{Object.entries(service.errors).map(([key, error]) => key !== 'so_luong' && <p className="text-danger" key={key}>{error}</p>)}</form>}</section>
        {d.thoi_diem_nhan_phong && !d.thoi_diem_tra_phong && d.trang_thai_don === "dang_luu_tru" && <section className="work-panel mt-4"><h2 className="h5">Trả phòng</h2><p>Kiểm tra dịch vụ chờ phía trên trước khi chốt. Các đêm chưa ở sẽ được trả chỗ, phòng hiện tại chuyển sang cần dọn.</p><button type="button" className="btn btn-outline-danger" disabled={checkout.processing || phieuDichVu.some(item => item.trang_thai === "da_yeu_cau")} onClick={async () => { if (await confirmAction('Xác nhận trả phòng?', `Phòng ${d.so_phong} sẽ chuyển sang cần dọn. Các đêm chưa ở sẽ được giải phóng.`, 'Trả phòng')) checkout.post(`${base}/tra`); }}>Xác nhận trả phòng</button>{phieuDichVu.some(item => item.trang_thai === "da_yeu_cau") && <p className="text-warning mt-2">Còn dịch vụ chờ xử lý.</p>}{checkout.errors.tra_phong && <p className="text-danger">{checkout.errors.tra_phong}</p>}</section>}
    </NhanVienLayout>;
}
