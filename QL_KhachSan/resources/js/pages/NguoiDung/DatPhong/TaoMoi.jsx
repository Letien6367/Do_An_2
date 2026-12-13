import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import TruongNhap from "../../../components/TruongNhap";

const phongMoi = (room, start, end) => ({
    loai_phong_id: room?.id || "",
    ngay_nhan: start,
    ngay_tra: end,
    so_luong: 1,
    so_khach: 1,
    danh_sach_khach: [[""]],
    dich_vu: [],
});

export default function TaoMoi({
    loaiPhong,
    dichVu = [],
    duLieu,
    kenh = "truc_tuyen",
    khachHang,
    loaiPhongKhongMo = false,
}) {
    const [changingType, setChangingType] = useState(null);
    const taiQuay = kenh === "tai_quay";
    const Layout = taiQuay ? NhanVienLayout : CongKhaiLayout;
    const { data, setData, post, processing, errors, clearErrors } = useForm(duLieu);
    function doiPhong(index, key, value) {
        const rows = data.phong.map((row, position) => {
            if (position !== index) return row;
            if (key !== "so_khach") return { ...row, [key]: value };
            const count = Math.max(1, Math.min(100, Number(value) || 1));
            const names = Array.from(
                { length: count },
                (_, person) => row.danh_sach_khach?.[0]?.[person] || "",
            );
            return { ...row, so_khach: count, danh_sach_khach: [names] };
        });
        setData("phong", rows);
    }
    function doiTen(index, guest, value) {
        clearErrors(`phong.${index}.danh_sach_khach.0.${guest}`);
        const rows = data.phong.map((row, position) =>
            position === index
                ? {
                      ...row,
                      danh_sach_khach: [
                          row.danh_sach_khach[0].map((name, person) =>
                              person === guest ? value : name,
                          ),
                      ],
                  }
                : row,
        );
        setData("phong", rows);
    }
    function themPhong() {
        if (data.phong.length >= 20) return;
        const first = data.phong[0];
        setData("phong", [
            ...data.phong,
            phongMoi(
                loaiPhong[0],
                first?.ngay_nhan || "",
                first?.ngay_tra || "",
            ),
        ]);
    }
    function doiDichVu(index, services) {
        setData("phong", data.phong.map((room, position) => position === index ? { ...room, dich_vu: services } : room));
    }
    return (
        <Layout
            title={taiQuay ? "Đặt phòng tại quầy" : "Đặt phòng"}
            panel={false}
        >
            <Link
                href={taiQuay ? `/le-tan/khach-hang/${khachHang.id}` : "/phong"}
                className="d-inline-block mb-3"
            >
                {taiQuay ? `Hồ sơ ${khachHang.ten}` : "Về danh sách phòng"}
            </Link>
            <h1>Thông tin đặt phòng</h1>
            {loaiPhongKhongMo && <p className="alert alert-warning" role="status">Loại phòng của đơn cũ hiện không mở bán. Hãy chọn loại khác và ngày mới; hệ thống sẽ báo giá, kiểm tra chỗ trước khi xác nhận.</p>}
            <p className="text-secondary mb-4">
                Kiểm tra phòng đã chọn, nhập thông tin người ở và liên hệ.
                Bạn sẽ xem lại tổng tiền trước khi gửi đơn.
            </p>
            {loaiPhong.length === 0 && (
                <p className="alert alert-warning">
                    Hiện chưa có loại phòng mở bán.
                </p>
            )}
            {Object.keys(errors).length > 0 && (
                <div className="alert alert-danger" role="alert">
                    Vui lòng kiểm tra: {Object.values(errors).join(" ")}
                </div>
            )}
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    post(
                        taiQuay
                            ? "/le-tan/dat-phong/xem-truoc"
                            : "/dat-phong/xem-truoc",
                    );
                }}
                noValidate
            >
                <section className="work-panel mb-4">
                    <h2 className="h4 mb-3">Các phòng cần đặt</h2>
                    {data.phong.map((room, index) => {
                        const selected = loaiPhong.find(
                            (item) =>
                                Number(item.id) === Number(room.loai_phong_id),
                        );
                        return (
                            <div
                                className="border rounded-3 p-3 mb-3"
                                key={index}
                            >
                                <div className="d-flex justify-content-between align-items-center mb-2">
                                    <h3 className="h5 mb-0">
                                        Phòng {index + 1}
                                    </h3>
                                    {data.phong.length > 1 && (
                                        <button
                                            type="button"
                                            className="btn btn-outline-danger btn-sm"
                                            onClick={() =>
                                                setData(
                                                    "phong",
                                                    data.phong.filter(
                                                        (_, position) =>
                                                            position !== index,
                                                    ),
                                                )
                                            }
                                        >
                                            Bỏ phòng
                                        </button>
                                    )}
                                </div>
                                <div className="row g-3">
                                    <div className="col-md-6">
                                        <label
                                            className="form-label"
                                            htmlFor={`loai-${index}`}
                                        >
                                            Loại phòng
                                        </label>
                                        {!taiQuay && selected && changingType !== index ? <div className="border rounded-3 p-3">
                                            <output id={`loai-${index}`} className="d-block fw-semibold">{selected.ten}</output>
                                            <small className="d-block text-secondary">Tối đa {selected.so_khach_toi_da} khách/phòng</small>
                                            <button type="button" className="btn btn-link p-0 mt-2" onClick={() => setChangingType(index)}>Đổi loại phòng</button>
                                        </div> : <select
                                            id={`loai-${index}`}
                                            className="form-select"
                                            value={room.loai_phong_id}
                                            onChange={e => {
                                                doiPhong(index, "loai_phong_id", e.target.value);
                                                setChangingType(null);
                                            }}
                                            required
                                        >
                                            {loaiPhong.map((item) => (
                                                <option
                                                    key={item.id}
                                                    value={item.id}
                                                >
                                                    {item.ten} · tối đa{" "}
                                                    {item.so_khach_toi_da} khách
                                                </option>
                                            ))}
                                        </select>}
                                        {errors[
                                            `phong.${index}.loai_phong_id`
                                        ] && (
                                            <p className="text-danger small">
                                                {
                                                    errors[
                                                        `phong.${index}.loai_phong_id`
                                                    ]
                                                }
                                            </p>
                                        )}
                                    </div>
                                    <div className="col-md-2">
                                        <label
                                            className="form-label"
                                            htmlFor={`khach-${index}`}
                                        >
                                            Số khách
                                        </label>
                                        <input
                                            id={`khach-${index}`}
                                            type="number"
                                            min="1"
                                            max={
                                                selected?.so_khach_toi_da || 100
                                            }
                                            className="form-control"
                                            value={room.so_khach}
                                            onChange={(e) =>
                                                doiPhong(
                                                    index,
                                                    "so_khach",
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="col-md-2">
                                        <label
                                            className="form-label"
                                            htmlFor={`nhan-${index}`}
                                        >
                                            Ngày nhận
                                        </label>
                                        <input
                                            id={`nhan-${index}`}
                                            type="date"
                                            className="form-control"
                                            value={room.ngay_nhan}
                                            onChange={(e) =>
                                                doiPhong(
                                                    index,
                                                    "ngay_nhan",
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="col-md-2">
                                        <label
                                            className="form-label"
                                            htmlFor={`tra-${index}`}
                                        >
                                            Ngày trả
                                        </label>
                                        <input
                                            id={`tra-${index}`}
                                            type="date"
                                            className="form-control"
                                            value={room.ngay_tra}
                                            onChange={(e) =>
                                                doiPhong(
                                                    index,
                                                    "ngay_tra",
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                    </div>
                                </div>
                                <p className="small text-secondary mt-3 mb-2">
                                    Người lưu trú tại phòng này
                                </p>
                                <div className="row g-2">
                                    {room.danh_sach_khach?.[0]?.map(
                                        (name, person) => (
                                            <div
                                                className="col-md-6"
                                                key={person}
                                            >
                                                <label
                                                    className="form-label"
                                                    htmlFor={`ten-${index}-${person}`}
                                                >
                                                    Họ tên khách {person + 1}
                                                </label>
                                                <input
                                                    id={`ten-${index}-${person}`}
                                                    className="form-control"
                                                    value={name}
                                                    onChange={(e) =>
                                                        doiTen(
                                                            index,
                                                            person,
                                                            e.target.value,
                                                        )
                                                    }
                                                    maxLength="150"
                                                    required
                                                />
                                                {errors[
                                                    `phong.${index}.danh_sach_khach.0.${person}`
                                                ] && (
                                                    <p className="text-danger small">
                                                        {
                                                            errors[
                                                                `phong.${index}.danh_sach_khach.0.${person}`
                                                            ]
                                                        }
                                                    </p>
                                                )}
                                            </div>
                                        ),
                                    )}
                                </div>
                                {dichVu.length > 0 && <div className="border-top mt-3 pt-3"><h4 className="h6">Dịch vụ mua kèm</h4>{(room.dich_vu || []).map((line, serviceIndex) => <div className="row g-2 mb-2" key={serviceIndex}><div className="col-md-7"><select className="form-select" aria-label={`Dịch vụ phòng ${index + 1}`} value={line.dich_vu_id} onChange={e => doiDichVu(index, room.dich_vu.map((item, i) => i === serviceIndex ? { ...item, dich_vu_id: e.target.value } : item))}>{dichVu.map(item => <option key={item.id} value={item.id}>{item.ten} · {Number(item.don_gia).toLocaleString("vi-VN")} đ/{item.don_vi_tinh}</option>)}</select></div><div className="col-md-3"><input className="form-control" type="number" min="1" max="1000" aria-label="Số lượng" value={line.so_luong} onChange={e => doiDichVu(index, room.dich_vu.map((item, i) => i === serviceIndex ? { ...item, so_luong: e.target.value } : item))} /></div><div className="col-md-2"><button className="btn btn-outline-danger" type="button" onClick={() => doiDichVu(index, room.dich_vu.filter((_, i) => i !== serviceIndex))}>Bỏ</button></div></div>)}<button type="button" className="btn btn-outline-success btn-sm" onClick={() => doiDichVu(index, [...(room.dich_vu || []), { vi_tri: 0, dich_vu_id: dichVu[0].id, so_luong: 1 }])}>Thêm dịch vụ</button></div>}
                            </div>
                        );
                    })}
                    <button
                        type="button"
                        className="btn btn-outline-success"
                        onClick={themPhong}
                        disabled={
                            data.phong.length >= 20 || loaiPhong.length === 0
                        }
                    >
                        Thêm phòng
                    </button>
                </section>
                <section className="work-panel mb-4">
                    <h2 className="h4 mb-3">Liên hệ và ưu đãi</h2>
                    <div className="row">
                        <div className="col-md-6">
                            <TruongNhap
                                name="ten_lien_he"
                                label="Người liên hệ"
                                value={data.ten_lien_he || ""}
                                onChange={(e) =>
                                    setData("ten_lien_he", e.target.value)
                                }
                                error={errors.ten_lien_he}
                                required
                            />
                        </div>
                        <div className="col-md-6">
                            <TruongNhap
                                name="so_dien_thoai_lien_he"
                                label="Số điện thoại"
                                value={data.so_dien_thoai_lien_he || ""}
                                onChange={(e) =>
                                    setData(
                                        "so_dien_thoai_lien_he",
                                        e.target.value,
                                    )
                                }
                                error={errors.so_dien_thoai_lien_he}
                                required
                            />
                        </div>
                        <div className="col-md-6">
                            <TruongNhap
                                name="email_lien_he"
                                label="Email"
                                type="email"
                                value={data.email_lien_he || ""}
                                onChange={(e) =>
                                    setData("email_lien_he", e.target.value)
                                }
                                error={errors.email_lien_he}
                            />
                        </div>
                        <div className="col-md-6">
                            <TruongNhap
                                name="ma_khuyen_mai"
                                label="Mã ưu đãi nếu có"
                                value={data.ma_khuyen_mai || ""}
                                onChange={(e) =>
                                    setData("ma_khuyen_mai", e.target.value)
                                }
                                error={errors.ma_khuyen_mai}
                            />
                        </div>
                    </div>
                    <label htmlFor="yeu_cau_dac_biet" className="form-label">
                        Yêu cầu đặc biệt
                    </label>
                    <textarea
                        id="yeu_cau_dac_biet"
                        className="form-control"
                        rows="3"
                        value={data.yeu_cau_dac_biet || ""}
                        onChange={(e) =>
                            setData("yeu_cau_dac_biet", e.target.value)
                        }
                    />
                </section>
                <button
                    type="submit"
                    className="btn btn-success btn-lg"
                    disabled={processing || loaiPhong.length === 0}
                >
                    {processing ? "Đang kiểm tra…" : "Xem giá và xác nhận"}
                </button>
            </form>
        </Layout>
    );
}
