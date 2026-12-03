import { Link } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import { tien } from "../../../components/TomTatBaoGia";

const labels = {
    cho_xu_ly: "Chờ xử lý",
    da_xac_nhan: "Đã xác nhận",
    dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất",
    da_huy: "Đã hủy",
    het_han: "Hết hạn",
    khong_den: "Không đến",
};

export default function ThanhCong({ phieu, luuTru }) {
    return (
        <CongKhaiLayout title={`Đơn ${phieu.ma}`}>
            <Link href="/dat-phong-cua-toi" className="d-inline-block mb-3">
                Đặt phòng của tôi
            </Link>
            <div className="work-panel mb-4">
                <p className="text-success fw-semibold mb-2">
                    {labels[phieu.trang_thai] || phieu.trang_thai}
                </p>
                <h1 className="h2">Mã đặt phòng {phieu.ma}</h1>
                <p>
                    {phieu.kenh_dat === "tai_quay"
                        ? "Đặt tại quầy"
                        : "Thanh toán tại khách sạn khi đến"}
                    . Vui lòng lưu mã để tra cứu tại quầy.
                </p>
                <p>
                    <strong>Người liên hệ:</strong> {phieu.ten_lien_he} ·{" "}
                    {phieu.so_dien_thoai_lien_he}
                </p>
                <p>
                    <strong>Tổng tiền phòng:</strong> {tien(phieu.tong_tien)}
                </p>
                <p>
                    <strong>Đã thu:</strong> {tien(phieu.tien_da_thu)} · Trong
                    đó cọc {tien(phieu.tien_coc)}
                </p>
                {phieu.han_giu_cho && <p>Giữ chỗ đến {phieu.han_giu_cho}</p>}
            </div>
            {phieu.phong.map((room, index) => (
                <section className="work-panel mb-3" key={index}>
                    <h2 className="h4">
                        Phòng {index + 1} · {room.ten_loai_phong}
                    </h2>
                    <p>
                        {room.ngay_nhan} đến {room.ngay_tra} · {room.so_khach}{" "}
                        khách
                    </p>
                    <p>
                        <strong>Người lưu trú:</strong>{" "}
                        {room.danh_sach_khach.join(", ")}
                    </p>
                    <div className="table-responsive">
                        <table className="table table-sm">
                            <thead>
                                <tr>
                                    <th>Đêm</th>
                                    <th>Giá gốc</th>
                                    <th>Giảm hạng</th>
                                    <th>Giảm mã</th>
                                    <th>Phải trả</th>
                                </tr>
                            </thead>
                            <tbody>
                                {room.dem.map((night) => (
                                    <tr key={night.ngay}>
                                        <td>{night.ngay}</td>
                                        <td>{tien(night.gia_goc)}</td>
                                        <td>{tien(night.giam_hang)}</td>
                                        <td>{tien(night.giam_ma)}</td>
                                        <td>{tien(night.tong_tien)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            ))}
            <section className="work-panel mb-4">
                <h2 className="h5">Điều khoản khi đặt</h2>
                <p>{phieu.chinh_sach.ten}</p>
                <p className="policy-terms">{phieu.chinh_sach.dieu_khoan}</p>
                <p>
                    Nhận phòng từ {luuTru.gio_nhan_phong}, trả phòng trước{" "}
                    {luuTru.gio_tra_phong} giờ Việt Nam.
                </p>
            </section>
            {phieu.thanh_toan.length > 0 && (
                <section className="work-panel mb-4">
                    <h2 className="h5">Giao dịch thanh toán</h2>
                    {phieu.thanh_toan.map((item, index) => (
                        <p key={index}>
                            {item.loai} · {item.trang_thai} ·{" "}
                            {tien(item.so_tien)}
                        </p>
                    ))}
                </section>
            )}
            {phieu.dich_vu.length > 0 && (
                <section className="work-panel mb-4">
                    <h2 className="h5">Dịch vụ</h2>
                    {phieu.dich_vu.map((item, index) => (
                        <p key={index}>
                            {item.ten_dich_vu} · {item.so_luong} ×{" "}
                            {tien(item.don_gia)} · {item.trang_thai}
                        </p>
                    ))}
                </section>
            )}
            {phieu.hoa_don && (
                <section className="work-panel mb-4">
                    <h2 className="h5">Hóa đơn {phieu.hoa_don.so_hoa_don}</h2>
                    {phieu.chi_tiet_hoa_don.map((item, index) => (
                        <p key={index}>
                            {item.mo_ta} · {item.so_luong} ×{" "}
                            {tien(item.don_gia)} · Giảm {tien(item.tien_giam)}
                        </p>
                    ))}
                </section>
            )}
            <Link href="/phong" className="btn btn-outline-success">
                Xem phòng khác
            </Link>
        </CongKhaiLayout>
    );
}
