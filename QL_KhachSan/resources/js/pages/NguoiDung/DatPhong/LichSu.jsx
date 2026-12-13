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

export default function LichSu({ phieu, nhom }) {
    return (
        <CongKhaiLayout title="Đặt phòng của tôi">
            <h1>Đặt phòng của tôi</h1>
            <p className="text-secondary mb-4">
                Xem các phiếu đã đặt và số tiền phòng được lưu tại thời điểm xác
                nhận.
            </p>
            <nav
                aria-label="Nhóm đặt phòng"
                className="d-flex flex-wrap gap-2 mb-4"
            >
                {groups.map(([key, text]) => (
                    <Link
                        key={key}
                        href={
                            key
                                ? `/dat-phong-cua-toi?nhom=${key}`
                                : "/dat-phong-cua-toi"
                        }
                        className={`btn btn-sm ${(!nhom && !key) || nhom === key ? "btn-success" : "btn-outline-success"}`}
                        aria-current={
                            (!nhom && !key) || nhom === key ? "page" : undefined
                        }
                    >
                        {text}
                    </Link>
                ))}
            </nav>
            {phieu.data.length === 0 ? (
                <div className="work-panel" role="status">
                    Chưa có phiếu đặt phòng trong nhóm này.{" "}
                    <Link href="/phong">Tìm phòng</Link>
                </div>
            ) : (
                <div className="row g-3">
                    {phieu.data.map((item) => (
                        <article className="col-12" key={item.ma}>
                            <div className="work-panel booking-history-card">
                                <div className="d-flex flex-wrap justify-content-between gap-2">
                                    <h2 className="h5 mb-0">Mã {item.ma}</h2>
                                    <span className="badge text-bg-light">
                                        {labels[item.trang_thai] ||
                                            item.trang_thai}
                                    </span>
                                </div>
                                <p className="mt-3 mb-2">
                                    {item.ten_loai_phong.join(", ")} ·{" "}
                                    {item.so_phong} phòng
                                </p>
                                <p className="text-secondary mb-2">
                                    {item.ngay_nhan} đến {item.ngay_tra} ·{" "}
                                    {item.kenh_dat === "tai_quay"
                                        ? "Tại quầy"
                                        : "Trực tuyến"}
                                </p>
                                <p className="mb-1">
                                    Giá gốc {tien(item.gia_goc)} · Giảm hạng{" "}
                                    {tien(item.giam_hang)} · Giảm mã{" "}
                                    {tien(item.giam_ma)}
                                </p>
                                <p className="h5 mt-2">
                                    Tổng tiền phòng {tien(item.tong_tien)}
                                </p>
                                {item.han_giu_cho && (
                                    <p className="small">
                                        Hạn giữ chỗ {item.han_giu_cho} (giờ Việt Nam)
                                    </p>
                                )}
                                <Link
                                    href={`/dat-phong/${item.ma}`}
                                    className="btn btn-outline-success"
                                >
                                    Xem chi tiết
                                </Link>
                            </div>
                        </article>
                    ))}
                </div>
            )}
            <PhanTrang data={phieu} />
        </CongKhaiLayout>
    );
}
