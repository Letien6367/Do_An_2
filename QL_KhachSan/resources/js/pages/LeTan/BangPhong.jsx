import { Link, usePage } from "@inertiajs/react";
import { useState } from "react";
import NhanVienLayout from "../../layouts/NhanVienLayout";
import PhanTrang from "../../components/PhanTrang";

function Lich({ title, data, departure = false }) {
    return <section className="work-panel mb-4"><h2 className="h5 mb-3">{title} <span className="text-muted">({data.total})</span></h2>
        {data.data.length === 0 ? <p role="status" className="mb-0">Không có phòng nào trong danh sách.</p> : (
            <ul className="desk-stays">
                {data.data.map(item => {
                    const order = `/le-tan/don-dat-phong/${item.phieu_dat_phong_id}`;
                    return <li key={item.id}>
                        <div className="d-flex flex-wrap align-items-center gap-2">
                            <strong>{item.ten_lien_he}</strong>
                            {departure && <span className="badge text-bg-light">{item.thoi_diem_tra_phong ? "Đã trả phòng" : "Dự kiến trả"}</span>}
                        </div>
                        <small>{item.so_dien_thoai_lien_he}</small>
                        <p>{item.ten_loai_phong} · {item.so_phong ? `Phòng ${item.so_phong}` : "Chưa xếp phòng"}</p>
                        <small>{item.ngay_nhan_phong} → {item.ngay_tra_phong}</small>
                        <div className="desk-stay-actions">
                            <Link href={order} aria-label={`Xem đơn ${item.ma}`}>{item.ma}</Link>
                            <Link className="btn btn-outline-success btn-sm" href={`${order}/phong/${item.id}/nhan`}>Xem phòng</Link>
                        </div>
                    </li>;
                })}
            </ul>
        )}
        <PhanTrang data={data} /></section>;
}

export default function BangPhong({ ngay, tim, khachDen, khachDi, phong, chuaXep }) {
    const { errors = {} } = usePage().props;
    const [floor, setFloor] = useState("");
    const floors = [...new Set(phong.map(item => item.tang))];
    const selected = floor ? phong.filter(item => item.tang === floor) : phong;
    return <NhanVienLayout title="Bảng lễ tân" description="Khách đến, khách đi và trạng thái phòng theo ngày làm việc của khách sạn." panel={false}>
        <section className="work-panel mb-4"><form method="get" action="/le-tan/bang-phong" className="row g-3 align-items-end"><div className="col-md-3"><label htmlFor="ngay-bang" className="form-label">Ngày</label><input id="ngay-bang" name="ngay" type="date" className="form-control" defaultValue={ngay} /></div><div className="col-md-6"><label htmlFor="tim-bang" className="form-label">Mã đơn, tên hoặc số điện thoại</label><input id="tim-bang" name="tim" className="form-control" maxLength="100" defaultValue={tim} /></div><div className="col-md-3"><button className="btn btn-success w-100">Xem lịch</button></div>{Object.keys(errors).length > 0 && <p className="col-12 text-danger mb-0" role="alert">{Object.values(errors).join(" ")}</p>}</form></section>
        <div className="row g-4"><div className="col-xl-6"><Lich title="Khách đến" data={khachDen} /></div><div className="col-xl-6"><Lich title="Khách đi" data={khachDi} departure /></div></div>
        <section className="work-panel mb-4"><h2 className="h5">Chưa xếp số phòng</h2>{chuaXep.length === 0 ? <p className="mb-0">Không có phòng đặt nào chưa xếp trong ngày.</p> : <div className="d-flex flex-wrap gap-2">{chuaXep.map(item => <span key={item.loai_phong_id} className="badge text-bg-warning">{item.ten_loai_phong}: {item.so_phong_chua_xep} phòng</span>)}</div>}</section>
        <section className="work-panel"><div className="d-flex flex-wrap justify-content-between gap-3 align-items-end mb-3"><div><h2 className="h5 mb-1">Sơ đồ phòng</h2><p className="text-muted mb-0">Trạng thái lưu trú, vệ sinh và bảo trì được hiển thị riêng.</p></div><div><label htmlFor="tang-bang" className="form-label">Tầng</label><select id="tang-bang" className="form-select" value={floor} onChange={e => setFloor(e.target.value)}><option value="">Tất cả</option>{floors.map(item => <option key={item} value={item}>{item}</option>)}</select></div></div>
            {selected.length === 0 ? <p role="status">Chưa có phòng vật lý.</p> : <div className="row g-3">{selected.map(room => <div className="col-xl-3 col-md-4 col-sm-6" key={room.id}><article className="room-tile border rounded-3 p-3 h-100" data-stay={room.tinh_trang_luu_tru}><h3 className="h6">Phòng {room.so_phong}</h3><p className="small mb-2">Tầng {room.tang} · {room.ten_loai_phong}</p>
                <div className="d-flex flex-wrap gap-1 mb-2"><span className={`badge ${room.tinh_trang_luu_tru === "dang_o" ? "text-bg-success" : room.tinh_trang_luu_tru === "da_xep" ? "text-bg-info" : "text-bg-light"}`}>{room.tinh_trang_luu_tru === "dang_o" ? "Đang ở" : room.tinh_trang_luu_tru === "da_xep" ? "Đã xếp" : "Chưa xếp khách"}</span><span className="badge text-bg-secondary">{room.trang_thai_ve_sinh === "sach" ? "Sạch" : room.trang_thai_ve_sinh === "dang_don" ? "Đang dọn" : "Cần dọn"}</span>{room.bao_tri && <span className="badge text-bg-danger">Bảo trì ngày này</span>}{!room.dang_hoat_dong && <span className="badge text-bg-dark">Ngừng hoạt động</span>}</div>
                {room.phieu_id && <Link href={`/le-tan/don-dat-phong/${room.phieu_id}`}>Xem đơn</Link>}</article></div>)}</div>}
        </section>
    </NhanVienLayout>;
}
