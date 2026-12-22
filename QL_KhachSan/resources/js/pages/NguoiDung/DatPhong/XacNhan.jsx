import { Link, useForm, usePage } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import NhanVienLayout from "../../../layouts/NhanVienLayout";
import { tien } from "../../../components/TomTatBaoGia";

export default function XacNhan({
    duLieu,
    baoGia,
    chinhSach,
    luuTru,
    ma,
    kenh = "truc_tuyen",
    khachHang,
    tienCocDuKien,
    coCongThanhToan = false,
}) {
    const taiQuay = kenh === "tai_quay";
    const Layout = taiQuay ? NhanVienLayout : CongKhaiLayout;
    const suaUrl = taiQuay
        ? `/le-tan/dat-phong?khach_hang_id=${khachHang.id}`
        : "/dat-phong";
    const { data, setData, post, processing } = useForm({ hinh_thuc: 'tai_khach_san' });
    const { errors } = usePage().props;
    return (
        <Layout
            title={taiQuay ? "Xác nhận tại quầy" : "Gửi đơn đặt phòng"}
            panel={false}
        >
            <Link href={suaUrl} className="d-inline-block mb-3">
                Sửa thông tin
            </Link>
            <h1>Xác nhận đặt phòng</h1>
            <p className="text-secondary">
                Mã lần đặt {ma}. Kiểm tra kỹ người ở, ngày và tổng tiền trước
                khi gửi.
            </p>
            {Object.keys(errors || {}).length > 0 && (
                <div className="alert alert-danger" role="alert">
                    <strong>Thông tin đã thay đổi.</strong>{" "}
                    {Object.values(errors).join(" ")}{" "}
                    <Link href={suaUrl} className="alert-link">
                        Sửa thông tin và xem báo giá mới
                    </Link>
                    .
                </div>
            )}
            <div className="row g-4">
                <div className="col-lg-7">
                    {baoGia.phong.map((line, index) => (
                        <section className="work-panel mb-3" key={index}>
                            <h2 className="h4">
                                {line.ten} · {line.so_luong} phòng
                            </h2>
                            <p>
                                {line.ngay_nhan} đến {line.ngay_tra} ·{" "}
                                {line.so_khach} khách/phòng
                            </p>
                            {duLieu.phong[index].danh_sach_khach.map(
                                (names, room) => (
                                    <p key={room}>
                                        <strong>Phòng {room + 1}:</strong>{" "}
                                        {names.join(", ")}
                                    </p>
                                ),
                            )}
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
                                        {line.dem.map((night) => (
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
                </div>
                <div className="col-lg-5">
                    <div className="work-panel">
                        <h2 className="h4">Tóm tắt</h2>
                        <p>
                            Người liên hệ: <strong>{duLieu.ten_lien_he}</strong>
                            <br />
                            Điện thoại: {duLieu.so_dien_thoai_lien_he}
                            <br />
                            Email: {duLieu.email_lien_he || "Chưa cung cấp"}
                        </p>
                        {duLieu.yeu_cau_dac_biet && (
                            <p>Yêu cầu: {duLieu.yeu_cau_dac_biet}</p>
                        )}
                        <p>
                            Giá gốc: {tien(baoGia.gia_goc)}
                            <br />
                            Giảm hạng {baoGia.ma_hang} {baoGia.phan_tram_hang}%:{" "}
                            {tien(baoGia.giam_hang)}
                            <br />
                            Giảm mã {baoGia.phan_tram_khuyen_mai}%:{" "}
                            {tien(baoGia.giam_ma)}
                        </p>
                        {baoGia.dich_vu?.length > 0 && <div><h3 className="h6">Dịch vụ mua kèm (chưa tính phí đến khi phục vụ)</h3>{baoGia.dich_vu.map((line, index) => <p key={index} className="mb-1">Phòng {line.phong_index + 1}: {line.ten} × {line.so_luong} · {tien(line.don_gia * line.so_luong)}</p>)}<p>Tạm tính dịch vụ: {tien(baoGia.tong_dich_vu)}</p></div>}
                        <p className="h4">Tiền phòng: {tien(baoGia.tong_tien)}</p>
                        {baoGia.dich_vu?.length > 0 && <p>Tổng nếu mọi dịch vụ được phục vụ: {tien(baoGia.tong_ca_don)}</p>}
                        <hr />
                        <h3 className="h5">Chính sách {chinhSach.ten}</h3>
                        <p className="policy-terms">{chinhSach.dieu_khoan}</p>
                        <p>
                            Nhận từ {luuTru.gio_nhan_phong}, trả trước{" "}
                            {luuTru.gio_tra_phong}, giờ Việt Nam. Hủy miễn phí
                            trước giờ nhận{" "}
                            {chinhSach.so_gio_huy_mien_phi_truoc_khi_nhan} giờ.
                            Phí hủy muộn{" "}
                            {Number(chinhSach.phan_tram_phi_huy_muon)}%.
                        </p>
                        <p>Nếu quá {luuTru.so_gio_cho_khong_den} giờ kể từ giờ nhận phòng mà khách vẫn chưa đến, khách sạn có thể giải phóng phòng và chỉ giữ tiền cọc của phòng đó.</p>
                        {taiQuay ? <p className="alert alert-info">Thanh toán tại khách sạn. Chưa thu tiền trong bước đặt phòng này.</p> : <fieldset className="mb-3">
                            <legend className="h6">Hình thức thanh toán</legend>
                            <label className="d-block mb-2"><input type="radio" name="hinh_thuc" value="tai_khach_san" checked={data.hinh_thuc === 'tai_khach_san'} onChange={e => setData('hinh_thuc', e.target.value)} /> Thanh toán tại khách sạn</label>
                            {coCongThanhToan && <label className="d-block"><input type="radio" name="hinh_thuc" value="cho_coc" checked={data.hinh_thuc === 'cho_coc'} onChange={e => setData('hinh_thuc', e.target.value)} /> Giữ phòng chờ cọc online trong {luuTru.so_phut_giu_cho} phút qua VNPAY Sandbox</label>}
                            {coCongThanhToan && data.hinh_thuc === 'cho_coc' && <p className="small text-secondary mt-2 mb-0">Cần cọc {tien(tienCocDuKien)}. Sau khi tạo phiếu, bấm Thanh toán cọc để sang VNPAY Sandbox trước khi hết hạn giữ chỗ.</p>}
                        </fieldset>}
                        <button
                            type="button"
                            className="btn btn-success w-100"
                            disabled={
                                processing ||
                                Object.keys(errors || {}).length > 0
                            }
                            onClick={() =>
                                post(
                                    taiQuay
                                        ? "/le-tan/dat-phong/xac-nhan"
                                        : "/dat-phong/xac-nhan",
                                )
                            }
                        >
                            {processing
                                ? "Đang tạo phiếu…"
                                : "Gửi đơn đặt phòng"}
                        </button>
                    </div>
                </div>
            </div>
        </Layout>
    );
}
