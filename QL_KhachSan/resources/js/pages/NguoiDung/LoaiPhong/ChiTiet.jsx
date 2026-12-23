import ONhap from '../../../components/ONhap';
import { Link, useForm } from "@inertiajs/react";
import { useState } from "react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import AnhPhong from "../../../components/AnhPhong";
import TomTatBaoGia from "../../../components/TomTatBaoGia";

export default function ChiTiet({
    loaiPhong: room,
    chinhSach,
    luuTru,
    boLoc,
    ketQua,
    danhGia = [],
}) {
    const [selected, setSelected] = useState(0);
    const stay = useForm({
        ngay_nhan: boLoc?.ngay_nhan ?? "",
        ngay_tra: boLoc?.ngay_tra ?? "",
        so_phong: boLoc?.so_phong ?? 1,
        so_khach: boLoc?.so_khach ?? 1,
        ma_khuyen_mai: boLoc?.ma_khuyen_mai ?? "",
    });
    const quoteMatches = boLoc && Object.entries(stay.data).every(([key, value]) => String(value) === String(boLoc[key] ?? ""));
    const back = boLoc
        ? `/phong?${new URLSearchParams({ ngay_nhan: boLoc.ngay_nhan, ngay_tra: boLoc.ngay_tra, so_phong: boLoc.so_phong, so_khach: boLoc.so_khach, ...(boLoc.gia_tu != null ? { gia_tu: boLoc.gia_tu } : {}), ...(boLoc.gia_den != null ? { gia_den: boLoc.gia_den } : {}), ...(boLoc.ma_khuyen_mai ? { ma_khuyen_mai: boLoc.ma_khuyen_mai } : {}) })}${boLoc.tien_nghi.map((item) => `&tien_nghi%5B%5D=${encodeURIComponent(item)}`).join("")}`
        : "/phong";
    const bookingParams = new URLSearchParams({ loai_phong_id: room.id });
    if (boLoc) {
        bookingParams.set("ngay_nhan", boLoc.ngay_nhan);
        bookingParams.set("ngay_tra", boLoc.ngay_tra);
        bookingParams.set("so_phong", boLoc.so_phong);
        bookingParams.set("so_khach", boLoc.so_khach);
        if (boLoc.ma_khuyen_mai) bookingParams.set("ma_khuyen_mai", boLoc.ma_khuyen_mai);
    }
    return (
        <CongKhaiLayout title={room.ten}>
            <Link href={back} className="d-inline-block mb-4">
                Về danh sách phòng
            </Link>
            <div className="row g-4 g-lg-5 room-detail">
                <section className="col-lg-7 room-detail-content">
                    <AnhPhong
                        src={room.danh_sach_anh[selected]}
                        alt={room.ten}
                        className="detail-photo"
                    />
                    <div className="d-flex gap-2 flex-wrap my-3">
                        {room.danh_sach_anh.map((src, index) => (
                            <button
                                key={index}
                                type="button"
                                className="btn btn-outline-success btn-sm"
                                aria-pressed={selected === index}
                                onClick={() => setSelected(index)}
                            >
                                Ảnh {index + 1}
                            </button>
                        ))}
                    </div>
                    <p style={{ whiteSpace: "pre-wrap" }}>{room.mo_ta}</p>
                    <h2 className="h4">Tiện nghi</h2>
                    {room.tien_nghi.length ? (
                        <ul>
                            {room.tien_nghi.map((item) => (
                                <li key={item}>{item}</li>
                            ))}
                        </ul>
                    ) : (
                        <p>Tiện nghi đang được cập nhật.</p>
                    )}
                </section>
                <section className="col-lg-5 room-detail-sidebar">
                    <div className="work-panel stay-panel">
                        <h1>{room.ten}</h1>
                        <p>Tối đa {room.so_khach_toi_da} khách / phòng</p>
                        <p className="h4 mt-4">
                            {Number(room.gia_co_ban).toLocaleString("vi-VN")} ₫{" "}
                            <small className="fs-6">/ đêm</small>
                        </p>
                        <p className="text-secondary small">
                            Giá cơ bản tham khảo, tổng tiền phụ thuộc ngày lưu
                            trú và ưu đãi áp dụng.
                        </p>
                        <form className="border-top pt-3 mb-3" onSubmit={event => {
                            event.preventDefault();
                            stay.get(`/phong/${room.id}`, { preserveScroll: true });
                        }}>
                            <div className="row g-3">
                                <div className="col-6"><label htmlFor="detail-checkin" className="form-label">Ngày nhận</label><ONhap label="Ngày nhận phòng" error={stay.errors.ngay_nhan} id="detail-checkin" type="date" className="form-control" required value={stay.data.ngay_nhan} onChange={e => stay.setData("ngay_nhan", e.target.value)} /></div>
                                <div className="col-6"><label htmlFor="detail-checkout" className="form-label">Ngày trả</label><ONhap label="Ngày trả phòng" error={stay.errors.ngay_tra} id="detail-checkout" type="date" className="form-control" required min={stay.data.ngay_nhan || undefined} value={stay.data.ngay_tra} onChange={e => stay.setData("ngay_tra", e.target.value)} /></div>
                                <div className="col-6"><label htmlFor="detail-count" className="form-label">Số phòng</label><ONhap label="Số phòng" error={stay.errors.so_phong} id="detail-count" type="number" className="form-control" required min="1" max="20" value={stay.data.so_phong} onChange={e => stay.setData("so_phong", e.target.value)} /></div>
                                <div className="col-6"><label htmlFor="detail-guests" className="form-label">Khách mỗi phòng</label><ONhap label="Số khách mỗi phòng" error={stay.errors.so_khach} id="detail-guests" type="number" className="form-control" required min="1" max={room.so_khach_toi_da} value={stay.data.so_khach} onChange={e => stay.setData("so_khach", e.target.value)} /></div>
                            </div>
                            {Object.entries(stay.errors).map(([field, message]) => !['ngay_nhan', 'ngay_tra', 'so_phong', 'so_khach'].includes(field) && <p key={field} role="alert" className="text-danger mt-2">{message}</p>)}
                            <button className="btn btn-outline-success w-100 mt-3" disabled={stay.processing}>{stay.processing ? "Đang kiểm tra…" : "Kiểm tra phòng trống và giá"}</button>
                        </form>
                        {ketQua && quoteMatches && (
                            <div className="border-top border-bottom py-3 mb-3">
                                <p className="mb-2">
                                    {boLoc.so_phong} phòng · {boLoc.so_khach}{" "}
                                    khách/phòng · {boLoc.ngay_nhan} đến{" "}
                                    {boLoc.ngay_tra}
                                </p>
                                <TomTatBaoGia ketQua={ketQua} />
                            </div>
                        )}
                        {quoteMatches && ketQua?.du_cho && (
                            <Link
                                className="btn btn-success w-100 mb-3"
                                href={`/dat-phong?${bookingParams}`}
                            >
                                Tiếp tục đặt {room.ten}
                            </Link>
                        )}
                        {boLoc && quoteMatches && !ketQua?.du_cho && (
                            <p className="alert alert-warning mb-3" role="status">Không thể đặt loại phòng này theo ngày và bộ lọc đã chọn. Hãy đổi ngày hoặc điều kiện tìm kiếm.</p>
                        )}
                        <hr />
                        <h2 className="h5">Thông tin lưu trú</h2>
                        <p>
                            Nhận phòng từ {luuTru.gio_nhan_phong}. Trả phòng
                            trước {luuTru.gio_tra_phong}. Giờ địa phương Việt
                            Nam ({luuTru.mui_gio}).
                        </p>
                        <h2 className="h5">Chính sách hủy hiện hành</h2>
                        {chinhSach ? (
                            <>
                                <h3 className="h6">{chinhSach.ten}</h3>
                                <p className="policy-terms">
                                    {chinhSach.dieu_khoan}
                                </p>
                                <p>
                                    Hủy miễn phí trước giờ nhận{" "}
                                    {
                                        chinhSach.so_gio_huy_mien_phi_truoc_khi_nhan
                                    }{" "}
                                    giờ. Phí hủy muộn{" "}
                                    {Number(chinhSach.phan_tram_phi_huy_muon)}%.
                                </p>
                            </>
                        ) : (
                            <p>Chính sách đang được cập nhật.</p>
                        )}
                    </div>
                </section>
            </div>
            <section className="work-panel mt-4"><h2 className="h4">Đánh giá của khách đã lưu trú</h2>
                {danhGia.length === 0 ? <p>Chưa có đánh giá.</p> : danhGia.map((item, index) => <div className="border-bottom py-3" key={index}>
                    <strong>{item.so_sao}/5 sao</strong> · <small>{item.thoi_diem_danh_gia}</small><p className="mb-1">{item.binh_luan || 'Khách không để lại bình luận.'}</p>
                    {item.noi_dung_phan_hoi && <p className="small mb-0">Khách sạn phản hồi: {item.noi_dung_phan_hoi}</p>}</div>)}</section>
        </CongKhaiLayout>
    );
}
