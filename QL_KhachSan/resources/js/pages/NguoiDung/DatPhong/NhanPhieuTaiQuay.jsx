import { Link, useForm } from "@inertiajs/react";
import NguoiDungLayout from "../../../layouts/NguoiDungLayout";
import TruongNhap from "../../../components/TruongNhap";

export default function NhanPhieuTaiQuay() {
    const form = useForm({ ma: "", so_dien_thoai: "", current_password: "" });
    return (
        <NguoiDungLayout title="Nhận phiếu đặt tại quầy">
            <p>
                Nhập mã đặt, số điện thoại đã ghi tại quầy và mật khẩu tài
                khoản. Email của phiếu và hồ sơ khách vãng lai phải trùng email
                tài khoản.
            </p>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post("/ho-so/nhan-phieu-tai-quay", {
                        onFinish: () => form.reset("current_password"),
                    });
                }}
                noValidate
            >
                <TruongNhap
                    name="ma"
                    label="Mã đặt phòng"
                    value={form.data.ma}
                    onChange={(e) =>
                        form.setData("ma", e.target.value.toUpperCase())
                    }
                    error={form.errors.ma}
                    required
                />
                <TruongNhap
                    name="so_dien_thoai"
                    label="Số điện thoại tại quầy"
                    value={form.data.so_dien_thoai}
                    onChange={(e) =>
                        form.setData("so_dien_thoai", e.target.value)
                    }
                    error={form.errors.so_dien_thoai}
                    required
                />
                <TruongNhap
                    name="current_password"
                    label="Mật khẩu hiện tại"
                    type="password"
                    value={form.data.current_password}
                    onChange={(e) =>
                        form.setData("current_password", e.target.value)
                    }
                    error={form.errors.current_password}
                    required
                />
                <button
                    className="btn btn-success w-100"
                    disabled={form.processing}
                >
                    {form.processing
                        ? "Đang xác minh…"
                        : "Xác minh và nhận phiếu"}
                </button>
            </form>
            <Link href="/dat-phong-cua-toi" className="d-inline-block mt-3">
                Về lịch sử đặt phòng
            </Link>
        </NguoiDungLayout>
    );
}
