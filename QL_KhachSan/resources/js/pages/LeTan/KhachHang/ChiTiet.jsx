import ThaoTac from "../../../components/ThaoTac";
import { Link, usePage } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import PhanTrang from "../../../components/PhanTrang";
import { tien } from "../../../components/TomTatBaoGia";

const trangThai = {
    cho_xu_ly: "Chờ cọc",
    cho_xac_nhan: "Chờ xác nhận", da_xac_nhan: "Đã xác nhận",
    dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất",
    da_huy: "Đã hủy",
    het_han: "Hết hạn",
    khong_den: "Không đến",
};

export default function ChiTiet({ khachHang: k, phieu }) {
    const { quyen } = usePage().props;
    return (
        <NhanVienLayout
            title={k.ten}
            description={`Hồ sơ khách #${k.id}`}
            panel={false}
            action={
                <Link
                    href={`/le-tan/dat-phong?khach_hang_id=${k.id}`}
                    className="btn btn-success"
                >
                    Đặt phòng tại quầy
                </Link>
            }
        >
            <Link href="/le-tan/khach-hang" className="d-inline-block mb-3">
                Về danh sách khách
            </Link>
            <section className="work-panel mb-4">
                <div className="d-flex justify-content-between align-items-center mb-3">
                    <h2 className="h5 mb-0">Thông tin khách</h2>
                    {quyen.xoaDanhMuc && <ThaoTac ten={k.ten} xoa={{url: `/quan-tri/xoa/khach-hang/${k.id}`, nhan: 'Xóa hồ sơ', lyDo: k.xoa_ly_do}} />}
                </div>
                <p>
                    <strong>Hạng:</strong> {k.hang} ({Number(k.phan_tram_giam)}%
                    giảm tiền phòng khi đặt)
                </p>
                <p>
                    <strong>Điện thoại:</strong> {k.so_dien_thoai || "Chưa có"}
                </p>
                <p>
                    <strong>Email:</strong> {k.email || "Chưa có"}
                </p>
                <p>
                    {k.nguoi_dung_id
                        ? "Đã liên kết tài khoản"
                        : "Khách vãng lai · chưa liên kết tài khoản"}
                </p>
            </section>
            <section className="work-panel">
                <h2 className="h5 mb-3">Lịch sử đặt phòng</h2>
                {phieu.data.length === 0 ? (
                    <p role="status">Khách chưa có phiếu đặt.</p>
                ) : (
                    <div className="table-responsive">
                        <table className="table">
                            <thead>
                                <tr>
                                    <th>Mã</th>
                                    <th>Ngày tạo</th>
                                    <th>Trạng thái</th>
                                    <th>Kênh</th>
                                    <th>Phòng</th>
                                    <th>Tiền phòng</th>
                                    <th>Sổ thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                {phieu.data.map((item) => (
                                    <tr key={item.ma}>
                                        <td><Link href={`/le-tan/don-dat-phong/${item.id}`}>{item.ma}</Link></td>
                                        <td>{item.thoi_diem_tao}</td>
                                        <td>{trangThai[item.trang_thai] || item.trang_thai}</td>
                                        <td>
                                            {item.kenh_dat === "tai_quay"
                                                ? "Tại quầy"
                                                : "Trực tuyến"}
                                        </td>
                                        <td>{item.so_phong}</td>
                                        <td>{tien(item.tong_tien)}</td>
                                        <td><Link href={`/le-tan/so-thu/${item.id}`}>Xem sổ thu</Link></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <PhanTrang data={phieu} />
            </section>
        </NhanVienLayout>
    );
}
