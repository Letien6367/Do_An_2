import { Link } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import PhanTrang from "../../../components/PhanTrang";

export default function DanhSach({ khachHang, tim }) {
    return (
        <NhanVienLayout
            title="Khách hàng"
            description="Tìm theo mã đặt, tên, email hoặc số điện thoại. Hồ sơ trùng tên hay dùng chung số được hiển thị riêng."
            action={
                <Link
                    href="/le-tan/khach-hang/them"
                    className="btn btn-success"
                >
                    Tạo khách vãng lai
                </Link>
            }
        >
            <form
                method="get"
                action="/le-tan/khach-hang"
                className="row g-2 mb-4"
            >
                <div className="col-md-9">
                    <label htmlFor="tim" className="form-label">
                        Mã đặt, tên, email hoặc số điện thoại
                    </label>
                    <input
                        id="tim"
                        name="tim"
                        className="form-control"
                        defaultValue={tim}
                        maxLength="100"
                    />
                </div>
                <div className="col-md-3 align-self-end">
                    <button className="btn btn-outline-success w-100">
                        Tìm khách
                    </button>
                </div>
            </form>
            {khachHang.data.length === 0 ? (
                <p role="status">Không tìm thấy hồ sơ phù hợp.</p>
            ) : (
                <div className="table-responsive">
                    <table className="table align-middle">
                        <thead>
                            <tr>
                                <th>Khách</th>
                                <th>Liên hệ</th>
                                <th>Hạng</th>
                                <th>Hồ sơ</th>
                            </tr>
                        </thead>
                        <tbody>
                            {khachHang.data.map((k) => (
                                <tr key={k.id}>
                                    <td>
                                        <strong>{k.ten}</strong>
                                        <br />
                                        <small>
                                            ID {k.id} ·{" "}
                                            {k.nguoi_dung_id
                                                ? "Có tài khoản"
                                                : "Khách vãng lai"}
                                        </small>
                                    </td>
                                    <td>
                                        {k.so_dien_thoai || "Chưa có số"}
                                        <br />
                                        <small>{k.email || ""}</small>
                                    </td>
                                    <td>{k.hang}</td>
                                    <td>
                                        <Link
                                            href={`/le-tan/khach-hang/${k.id}`}
                                        >
                                            Xem hồ sơ
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <PhanTrang data={khachHang} />
        </NhanVienLayout>
    );
}
