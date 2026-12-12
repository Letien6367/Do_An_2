import { Link, useForm } from "@inertiajs/react";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import TruongNhap from "../../../components/TruongNhap";

export default function TaoMoi({ chonKhach }) {
    const { data, setData, post, errors, processing } = useForm({
        ten: "",
        email: "",
        so_dien_thoai: "",
    });
    return (
        <NhanVienLayout
            title="Tạo khách vãng lai"
            description="Tạo hồ sơ không cần tài khoản đăng nhập. Số điện thoại trùng vẫn được giữ thành hồ sơ riêng."
        >
            <Link href={chonKhach ? "/le-tan/khach-hang?chon_khach=1" : "/le-tan/khach-hang"} className="d-inline-block mb-3">
                Về danh sách khách
            </Link>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    post(chonKhach ? "/le-tan/khach-hang?chon_khach=1" : "/le-tan/khach-hang");
                }}
                noValidate
            >
                <TruongNhap
                    name="ten"
                    label="Họ và tên"
                    value={data.ten}
                    onChange={(e) => setData("ten", e.target.value)}
                    error={errors.ten}
                    required
                />
                <TruongNhap
                    name="so_dien_thoai"
                    label="Số điện thoại"
                    value={data.so_dien_thoai}
                    onChange={(e) => setData("so_dien_thoai", e.target.value)}
                    error={errors.so_dien_thoai}
                    required
                />
                <TruongNhap
                    name="email"
                    label="Email nếu có"
                    type="email"
                    value={data.email}
                    onChange={(e) => setData("email", e.target.value)}
                    error={errors.email}
                />
                <button className="btn btn-success" disabled={processing}>
                    {processing ? "Đang lưu…" : "Tạo hồ sơ"}
                </button>
            </form>
        </NhanVienLayout>
    );
}
