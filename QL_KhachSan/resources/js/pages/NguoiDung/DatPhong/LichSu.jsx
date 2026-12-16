import { Link } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import PhanTrang from "../../../components/PhanTrang";
import { tien } from "../../../components/TomTatBaoGia";

const labels = {
    cho_xu_ly: "Chờ cọc",
    cho_xac_nhan: "Chờ xác nhận", da_xac_nhan: "Đã xác nhận",
    dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất",
    da_huy: "Đã hủy",
    het_han: "Hết hạn",
    khong_den: "Không đến",
};
const groups = [
    ["", "Tất cả"],
    ["sap_toi", "Sắp tới"],
    ["dang_o", "Đang ở"],
    ["hoan_tat", "Hoàn tất"],
    ["da_dong", "Đã đóng"],
];

function ngay(value) {
    return value ? value.split("-").reverse().join("/") : "—";
}

function PhieuDatPhong({ item }) {
    const [year, month, day] = (item.ngay_nhan || "").split("-");
    return (
        <article className="stay-record">
            {day && <div className="stay-calendar" aria-hidden="true">
                <span>Tháng {Number(month)}</span><strong>{day}</strong><small>{year}</small>
            </div>}
            <div className="stay-info">
                <span className="stay-status" data-status={item.trang_thai}>
                    {labels[item.trang_thai] || item.trang_thai}
                </span>
                <h2>{item.ten_loai_phong.join(", ") || "Đơn đặt phòng"}</h2>
                <p>{item.so_phong} phòng · {item.kenh_dat === "tai_quay" ? "Tại quầy" : "Trực tuyến"}</p>
                <dl className="stay-dates">
                    <div><dt>Nhận phòng</dt><dd>{ngay(item.ngay_nhan)}</dd></div>
                    <div><dt>Trả phòng</dt><dd>{ngay(item.ngay_tra)}</dd></div>
                </dl>
                {item.han_giu_cho && item.trang_thai === "cho_xu_ly" &&
                    <small>Hạn giữ chỗ {item.han_giu_cho} (giờ Việt Nam)</small>}
            </div>
            <div className="stay-payment">
                <span>Tổng tiền phòng</span>
                <strong>{tien(item.tong_tien)}</strong>
                <Link href={`/dat-phong/${item.ma}`} className="btn btn-outline-success">Xem chi tiết <span aria-hidden="true">→</span></Link>
            </div>
            <details className="stay-breakdown">
                <summary>Mã đặt phòng và chi tiết giá</summary>
                <dl>
                    <div><dt>Mã đặt phòng</dt><dd>{item.ma}</dd></div>
                    <div><dt>Giá gốc</dt><dd>{tien(item.gia_goc)}</dd></div>
                    <div><dt>Giảm theo hạng</dt><dd>{tien(item.giam_hang)}</dd></div>
                    <div><dt>Giảm theo mã</dt><dd>{tien(item.giam_ma)}</dd></div>
                </dl>
            </details>
        </article>
    );
}

export default function LichSu({ phieu, nhom }) {
    return (
        <CongKhaiLayout title="Đặt phòng của tôi">
            <h1>Đặt phòng của tôi</h1>
            <nav aria-label="Nhóm đặt phòng" className="stay-filters">
                {groups.map(([key, text]) => (
                    <Link key={key} href={key ? `/dat-phong-cua-toi?nhom=${key}` : "/dat-phong-cua-toi"}
                        aria-current={(nhom || "") === key ? "page" : undefined}>
                        {text}
                    </Link>
                ))}
            </nav>
            {phieu.data.length ? (
                <div className="stay-records">
                    {phieu.data.map(item => <PhieuDatPhong key={item.ma} item={item} />)}
                </div>
            ) : (
                <div className="work-panel" role="status">
                    <p>Chưa có đặt phòng trong nhóm này.</p>
                    <Link href="/phong" className="btn btn-outline-success">Tìm phòng</Link>
                </div>
            )}
            <PhanTrang data={phieu} />
        </CongKhaiLayout>
    );
}
