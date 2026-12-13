import Icon from '../../../components/BieuTuongTrangChu';
import { useForm } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";

function BieuMau({ item }) {
    const form = useForm({ ten: item?.ten || "", don_vi_tinh: item?.don_vi_tinh || "", don_gia: item?.don_gia || 0, dang_hoat_dong: item ? Boolean(item.dang_hoat_dong) : true });
    const submit = e => { e.preventDefault(); if (item) form.put(`/quan-tri/dich-vu/${item.id}`); else form.post("/quan-tri/dich-vu", { onSuccess: () => form.reset() }); };
    return <form onSubmit={submit} className="row g-2 align-items-end mb-3" noValidate>
        <div className="col-md-4"><label className="form-label">Tên dịch vụ<input className="form-control" value={form.data.ten} onChange={e => form.setData("ten", e.target.value)} /></label></div>
        <div className="col-md-2"><label className="form-label">Đơn vị tính<input className="form-control" value={form.data.don_vi_tinh} onChange={e => form.setData("don_vi_tinh", e.target.value)} /></label></div>
        <div className="col-md-2"><label className="form-label">Giá (đ)<input type="number" min="0" className="form-control" value={form.data.don_gia} onChange={e => form.setData("don_gia", e.target.value)} /></label></div>
        <div className="col-md-2"><label className="form-label">Trạng thái<select className="form-select" value={form.data.dang_hoat_dong ? "1" : "0"} onChange={e => form.setData("dang_hoat_dong", e.target.value === "1")}><option value="1">Đang bán</option><option value="0">Ngừng bán</option></select></label></div>
        <div className="col-md-2"><button className="btn btn-success" disabled={form.processing}><Icon name={item ? "edit" : "plus"} size={16} />{item ? "Lưu thay đổi" : "Thêm dịch vụ"}</button></div>
        {Object.values(form.errors).map((error, i) => <p className="text-danger mb-0" key={i}>{error}</p>)}
    </form>;
}

export default function DanhSach({ dichVu }) {
    return <NhanVienLayout title="Danh mục dịch vụ" description="Giá hiện hành áp dụng cho yêu cầu mới; phiếu đã ghi giữ nguyên đơn giá." panel={false}>
        <section className="work-panel mb-4"><h2 className="h5">Thêm dịch vụ</h2><BieuMau /></section>
        <section className="work-panel"><h2 className="h5">Dịch vụ hiện có</h2>{dichVu.length === 0 ? <p>Chưa có dịch vụ.</p> : dichVu.map(item => <div className="border-top pt-3" key={item.id}><BieuMau item={item} /></div>)}</section>
    </NhanVienLayout>;
}
