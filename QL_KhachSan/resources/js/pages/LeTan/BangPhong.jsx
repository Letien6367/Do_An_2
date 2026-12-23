import ONhap from '../../components/ONhap';
import { Link, usePage } from "@inertiajs/react";
import { useState } from "react";
import NhanVienLayout from "../../layouts/NhanVienLayout";
import { DotDenKeTiep, hienNgay, LichKeTiep } from "../../components/LichXepPhong";
import PhanTrang from "../../components/PhanTrang";

function HanTra({ ngayTra, homNay, ngayMai }) {
    const quaHan = ngayTra < homNay;
    const denHan = ngayTra === homNay;
    const nhan = quaHan ? "Quá ngày trả" : denHan ? "Trả hôm nay" : ngayTra === ngayMai ? "Trả ngày mai" : "Dự kiến trả";
    return <div className="d-flex flex-wrap align-items-center gap-2 mt-2">
        <span className={`badge ${quaHan ? "text-bg-danger" : denHan ? "text-bg-warning" : "text-bg-success"}`}>
            {quaHan || denHan ? nhan : "Đang lưu trú"}
        </span>
        <small>{!quaHan && !denHan && nhan + " "}{hienNgay(ngayTra)}</small>
    </div>;
}

function Lich({ data, departure = false, ngay, homNay, ngayMai }) {
    const future = ngay > homNay;
    const dangO = departure && ngay === homNay;
    const action = departure ? "trả" : "nhận";
    const title = (future ? "Dự kiến " : "Chờ ") + action + " phòng";
    return <section className="work-panel h-100">
        <h2 className="h5 mb-0">{title} <span className="text-muted">({data.total})</span></h2>
        {data.data.length === 0 ? <p className="small text-muted mt-2 mb-0">
            {future ? `Không có lịch ${action} phòng.` : `Không có khách chờ ${action} phòng.`}
        </p> : (
            <ul className="desk-stays mt-3">
                {data.data.map(item => {
                    const order = `/le-tan/don-dat-phong/${item.phieu_dat_phong_id}`;
                    return <li key={item.id}>
                        <strong>{item.ten_lien_he}</strong> <small>· {item.so_dien_thoai_lien_he}</small>
                        <p>{item.ten_loai_phong} · {item.so_phong ? `Phòng ${item.so_phong}` : "Chưa xếp phòng"}</p>
                        {dangO ? <HanTra ngayTra={item.ngay_tra_phong} homNay={homNay} ngayMai={ngayMai} />
                            : <small>Lịch đặt {hienNgay(item.ngay_nhan_phong)} → {hienNgay(item.ngay_tra_phong)}</small>}
                        <div className="desk-stay-actions">
                            <Link href={order} aria-label={`Xem đơn ${item.ma}`}>{item.ma}</Link>
                            <Link className="btn btn-outline-success btn-sm" href={`${order}/phong/${item.id}/nhan`}>{dangO ? "Quản lý lưu trú" : "Xem phòng"}</Link>
                        </div>
                    </li>;
                })}
            </ul>
        )}
        <PhanTrang data={data} />
    </section>;
}

function LichSu({ data, ngay }) {
    if (!data.total) return null;
    return <section className="work-panel mb-4">
        <h2 className="h5 mb-3">Lịch sử nhận và trả phòng · {hienNgay(ngay)}</h2>
        <ul className="desk-stays">
            {data.data.map(item => {
                const order = `/le-tan/don-dat-phong/${item.phieu_dat_phong_id}`;
                const traSom = item.gio_tra && ngay < item.ngay_tra_phong;
                return <li key={item.id}>
                    <div className="row align-items-center g-2">
                        <div className="col-12 col-md-4">
                            <strong>{item.ten_lien_he}</strong>
                            <small className="d-block">{item.so_dien_thoai_lien_he}</small>
                        </div>
                        <div className="col-12 col-md-3">
                            <Link href={`${order}/phong/${item.id}/nhan`}>
                                {item.so_phong ? `Phòng ${item.so_phong} · ` : ""}{item.ten_loai_phong}
                            </Link>
                        </div>
                        <div className="col-12 col-md">
                            {item.gio_nhan && <div>Đã nhận lúc <strong>{item.gio_nhan}</strong></div>}
                            {item.gio_tra && <div>Đã trả lúc <strong>{item.gio_tra}</strong></div>}
                            {traSom && <small>Trả sớm · Dự kiến trả {hienNgay(item.ngay_tra_phong)}</small>}
                        </div>
                        <div className="col-12 col-md-auto">
                            <Link className="btn btn-outline-success btn-sm" href={order} aria-label={`Xem đơn ${item.ma}`}>Xem đơn</Link>
                        </div>
                    </div>
                </li>;
            })}
        </ul>
        <PhanTrang data={data} />
    </section>;
}

const board = "/le-tan/bang-phong";
const cleaning = { sach: "Sạch", dang_don: "Đang dọn", can_don: "Cần dọn" };

function Phong({ room, ngay, homNay }) {
    const today = ngay === homNay;
    const occupied = today ? "Đang ở" : ngay < homNay ? "Đã ở" : "Dự kiến ở";
    const vacant = today ? "Trống hôm nay" : "Trống đêm " + hienNgay(ngay).slice(0, 5);
    const blocked = !room.dang_hoat_dong || room.bao_tri || room.su_co;

    return (
        <article className="room-tile border rounded-3 p-3 h-100" data-stay={room.tinh_trang_luu_tru}>
            <h3 className="h6">Phòng {room.so_phong}</h3>
            <p className="small mb-2">Tầng {room.tang} · {room.ten_loai_phong}</p>
            <div className="d-flex flex-wrap gap-1">
                {room.dang_o && <span className="badge text-bg-success">{occupied}</span>}
                {room.da_xep && <span className="badge text-bg-info">{room.dang_o ? "Đã xếp lượt tiếp" : "Đã xếp"}</span>}
                {!room.dang_o && !room.da_xep && !blocked && <span className="badge text-bg-secondary">{vacant}</span>}
                <span className="badge border text-body">{cleaning[room.trang_thai_ve_sinh]}{!today && " hiện tại"}</span>
                {room.bao_tri && <span className="badge text-bg-danger">Bảo trì ngày này</span>}
                {room.su_co && <span className="badge text-bg-danger">Có sự cố chưa xử lý</span>}
                {!room.dang_hoat_dong && <span className="badge text-bg-dark">Ngừng hoạt động</span>}
            </div>
            {room.phieu_id && <div className="d-flex gap-3 flex-wrap small mt-2">
                <Link href={"/le-tan/don-dat-phong/" + room.phieu_id}>
                    {room.dang_o && room.da_xep ? "Đơn khách đang ở" : "Xem đơn"}
                </Link>
                {room.dang_o && room.da_xep &&
                    <Link href={"/le-tan/don-dat-phong/" + room.phieu_den_id}>Đơn khách sắp đến</Link>}
            </div>}
            {room.lich_ke_tiep && <div className="mt-2"><LichKeTiep room={room} /></div>}
        </article>
    );
}

export default function BangPhong({ ngay, homNay, ngayMai, tim, khachDen, khachDi, lichSu, phong, chuaXep, dotDenKeTiep }) {
    const { errors = {} } = usePage().props;
    const [floor, setFloor] = useState("");
    const floors = [...new Set(phong.map(item => item.tang))];
    const selected = floor ? phong.filter(item => String(item.tang) === floor) : phong;
    const date = hienNgay(ngay);
    const url = day => board + "?ngay=" + day + (tim ? "&tim=" + encodeURIComponent(tim) : "");

    return (
        <NhanVienLayout title="Bảng lễ tân" description={"Lịch ngày " + date + " theo giờ Việt Nam."} panel={false}>
            <section className="work-panel mb-4">
                <form key={ngay + tim} method="get" action={board} className="row g-3 align-items-end">
                    <div className="col-md-3">
                        <label htmlFor="ngay-bang" className="form-label">Ngày xem lịch</label>
                        <ONhap label="Ngày xem lịch" id="ngay-bang" name="ngay" type="date" className="form-control" defaultValue={ngay} />
                    </div>
                    <div className="col-md-6">
                        <label htmlFor="tim-bang" className="form-label">Tìm khách đến hoặc đi theo mã đơn, tên, số điện thoại</label>
                        <ONhap label="Từ khóa tìm khách" id="tim-bang" name="tim" className="form-control" maxLength="100" defaultValue={tim} />
                    </div>
                    <div className="col-md-3"><button className="btn btn-success w-100">Xem lịch</button></div>
                    {Object.keys(errors).length > 0 && <p className="col-12 text-danger mb-0" role="alert">{Object.values(errors).join(" ")}</p>}
                </form>
                <div className="d-flex flex-wrap align-items-center gap-2 mt-3">
                    {[[homNay, "Hôm nay"], [ngayMai, "Ngày mai"]].map(([day, label]) => (
                        <Link key={day} href={url(day)} aria-current={day === ngay ? "date" : undefined}
                            className={"btn btn-sm " + (day === ngay ? "btn-success" : "btn-outline-success")}>
                            {label} · {hienNgay(day).slice(0, 5)}
                        </Link>
                    ))}
                    {tim && <Link className="small" href={board + "?ngay=" + ngay}>Xóa tìm kiếm</Link>}
                </div>
            </section>
            <div className="row g-3 mb-4">
                <div className="col-md-6"><Lich data={khachDen} ngay={ngay} homNay={homNay} /></div>
                <div className="col-md-6"><Lich data={khachDi} ngay={ngay} homNay={homNay} ngayMai={ngayMai} departure /></div>
            </div>
            <LichSu data={lichSu} ngay={ngay} />
            <section className="work-panel">
                <div className="d-flex flex-wrap justify-content-between gap-3 align-items-end mb-3">
                    <div>
                        <h2 className="h5 mb-1">Sơ đồ phòng · {date}</h2>
                        <p className="text-muted small mb-1">
                            {ngay === homNay ? "Phòng trống hôm nay vẫn có thể đã được xếp cho ngày tới." :
                                "Lịch ở theo đêm đã chọn. Vệ sinh và sự cố hiển thị theo hiện trạng."}
                        </p>
                        <DotDenKeTiep lich={dotDenKeTiep} />
                    </div>
                    <div>
                        <label htmlFor="tang-bang" className="form-label">Tầng</label>
                        <select id="tang-bang" className="form-select" value={floor} onChange={e => setFloor(e.target.value)}>
                            <option value="">Tất cả</option>
                            {floors.map(item => <option key={item} value={item}>{item}</option>)}
                        </select>
                    </div>
                </div>
                {chuaXep.length > 0 && <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <strong>Đặt phòng chưa có số phòng</strong>
                    {chuaXep.map(item => <span key={item.loai_phong_id} className="badge text-bg-warning">
                        {item.ten_loai_phong} · {item.so_phong_chua_xep} phòng
                    </span>)}
                </div>}
                {selected.length === 0 ? <p role="status">Chưa có phòng vật lý.</p> :
                    <div className="row g-3">
                        {selected.map(room => (
                            <div className="col-xl-3 col-md-4 col-sm-6" key={room.id}>
                                <Phong room={room} ngay={ngay} homNay={homNay} />
                            </div>
                        ))}
                    </div>}
            </section>
        </NhanVienLayout>
    );
}
