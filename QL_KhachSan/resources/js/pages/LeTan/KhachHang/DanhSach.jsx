import ONhap from '../../../components/ONhap';
import { Link } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import PhanTrang from "../../../components/PhanTrang";

export default function DanhSach({ khachHang, tim, chonKhach }) {
    return (
        <NhanVienLayout
            title={chonKhach ? "Chọn khách để đặt phòng tại quầy" : "Khách hàng"}
            description="Tìm theo mã đặt, tên, email hoặc số điện thoại. Hồ sơ trùng tên hay dùng chung số được hiển thị riêng."
            action={
                <Link
                    href={chonKhach ? "/le-tan/khach-hang/them?chon_khach=1" : "/le-tan/khach-hang/them"}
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
                {chonKhach && <input type="hidden" name="chon_khach" value="1" />}
                <div className="col-md-9">
                    <label htmlFor="tim" className="form-label">
                        Mã đặt, tên, email hoặc số điện thoại
                    </label>
                    <ONhap
                        label="Từ khóa tìm khách"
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
                                <th>{chonKhach ? "Đặt phòng" : "Hồ sơ"}</th>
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
                                            className={chonKhach ? "btn btn-outline-success btn-sm" : undefined}
                                            href={chonKhach ? `/le-tan/dat-phong?khach_hang_id=${k.id}` : `/le-tan/khach-hang/${k.id}`}
                                        >
                                            {chonKhach ? "Chọn khách" : "Xem hồ sơ"}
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
