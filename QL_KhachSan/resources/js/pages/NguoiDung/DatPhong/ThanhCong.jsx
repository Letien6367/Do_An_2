import ONhap from '../../../components/ONhap';
import { useXacNhan } from '../../../components/XacNhanThaoTac';
import { Link, useForm, usePage } from "@inertiajs/react";
import DanhGia, { ChonSao } from "../../../components/DanhGia";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import { tien } from "../../../components/TomTatBaoGia";
import YeuCauDoiHuy from "./YeuCauDoiHuy";

const loaiGiaoDich = { dat_coc: "Đặt cọc", thanh_toan: "Thanh toán", hoan_tien: "Hoàn tiền" };
const trangThaiGiaoDich = { cho_xu_ly: "Chờ xử lý", thanh_cong: "Thành công", that_bai: "Thất bại" };

const labels = {
    cho_xu_ly: "Chờ cọc",
    cho_xac_nhan: "Chờ xác nhận", da_xac_nhan: "Đã xác nhận",
    dang_luu_tru: "Đang lưu trú",
    da_hoan_tat: "Đã hoàn tất",
    da_huy: "Đã hủy",
    het_han: "Hết hạn",
    khong_den: "Không đến",
};

export default function ThanhCong({ phieu, luuTru, yeuCauDoiHuy = [], coTheGuiYeuCau = false, phiHuyUocTinh = {}, thoiDiemUocTinh, ngayDatLai, ngayTraDatLai }) {
    const confirmAction = useXacNhan();
    const withdrawal = useForm({});
    const payment = useForm({});
    const { auth } = usePage().props;
    const review = useForm({ so_sao: 0, binh_luan: '' });

    function submitReview(event) {
        event.preventDefault();
        if (!review.data.so_sao) {
            review.setError('so_sao', 'Vui lòng chọn từ 1 đến 5 sao.');
            event.currentTarget.elements.so_sao[0].focus();
            return;
        }
        review.post(`/dat-phong/${phieu.ma}/danh-gia`, { preserveScroll: true });
    }

    const latest = [...phieu.thanh_toan].reverse().find(item => item.loai === 'dat_coc' && item.phuong_thuc === 'cong_thanh_toan');
    return (
        <CongKhaiLayout title={`Đơn ${phieu.ma}`}>
            <Link href="/dat-phong-cua-toi" className="d-inline-block mb-3">
                Đặt phòng của tôi
            </Link>
            <div className="work-panel mb-4">
                <p className="text-success fw-semibold mb-2">
                    {labels[phieu.trang_thai] || phieu.trang_thai}
                </p>
                <h1 className="booking-code-title"><span>Mã đặt phòng</span><strong>{phieu.ma}</strong></h1>
                <p>
                    {phieu.kenh_dat === "tai_quay"
                        ? "Đặt tại quầy"
                        : phieu.trang_thai === 'cho_xu_ly' ? 'Chờ cọc online' : 'Đặt trực tuyến'}
                    . Vui lòng lưu mã để tra cứu tại quầy.
                </p>
                <p>
                    <strong>Người liên hệ:</strong> {phieu.ten_lien_he} ·{" "}
                    {phieu.so_dien_thoai_lien_he}
                </p>
                <p>
                    <strong>{phieu.trang_thai === 'khong_den' ? 'Giá phòng khi đặt' : 'Tổng tiền phòng'}</strong> {tien(phieu.tong_tien)}
                </p>
                <p>
                    <strong>Đã thu:</strong> {tien(phieu.tien_da_thu)} · Trong
                    đó cọc {tien(phieu.tien_coc)}
                </p>
                {(phieu.tien_phong_con_hieu_luc !== phieu.tong_tien || phieu.phi_huy_da_chot > 0) && <p className="alert alert-info">Tiền phòng còn hiệu lực: <strong>{tien(phieu.tien_phong_con_hieu_luc)}</strong> · Phí hủy hoặc không đến đã chốt: <strong>{tien(phieu.phi_huy_da_chot)}</strong> · Tiền có thể cần hoàn: <strong>{tien(phieu.tien_co_the_can_hoan)}</strong>. Khoản hoàn được xử lý riêng và chỉ tính khi giao dịch hoàn thành công.</p>}
                {phieu.trang_thai === 'cho_xu_ly' && <p className="alert alert-warning">Đang giữ chỗ chờ cọc {tien(phieu.tien_coc_can_tra)} đến {phieu.han_giu_cho} (giờ Việt Nam). Quá hạn, phòng sẽ được tự động giải phóng.</p>}
                {phieu.trang_thai === 'cho_xu_ly' && latest?.trang_thai === 'that_bai' && <p className="alert alert-danger">Lần thanh toán trước không thành công. Bạn có thể thử lại khi còn hạn.</p>}
                {phieu.trang_thai === 'cho_xu_ly' && phieu.co_cong_thanh_toan && <button type="button" className="btn btn-success" disabled={payment.processing} onClick={() => payment.post(`/dat-phong/${phieu.ma}/coc-vnpay`)}>{payment.processing ? 'Đang chuyển…' : latest?.trang_thai === 'that_bai' ? 'Thử thanh toán lại' : 'Thanh toán cọc qua VNPAY Sandbox'}</button>}
                {phieu.trang_thai === 'cho_xac_nhan' && <p className="alert alert-info">Khách sạn đã nhận đơn và đang chờ nhân viên xác nhận.</p>}
                {payment.errors.coc && <p className="text-danger" role="alert">{payment.errors.coc}</p>}
                {phieu.trang_thai === 'het_han' && phieu.thanh_toan.some(item => item.loai === 'hoan_tien' && item.trang_thai === 'cho_xu_ly') && <p className="alert alert-info">Cọc đến sau khi phiếu hết hạn đang được đối soát và xử lý hoàn. Phòng không còn được giữ.</p>}
            </div>
            {phieu.trang_thai === 'cho_xac_nhan' && phieu.kenh_dat === 'truc_tuyen' && !phieu.thanh_toan.some(item => item.loai !== "hoan_tien" && item.trang_thai === "thanh_cong") && <section className="mb-3">
                <button className="btn btn-outline-danger" disabled={withdrawal.processing} onClick={async () => {
                    if (await confirmAction('Rút yêu cầu đặt phòng?', `Chỗ đang giữ cho đơn ${phieu.ma} sẽ được trả lại.`, 'Rút yêu cầu', true)) withdrawal.post(`/dat-phong/${phieu.ma}/rut-yeu-cau`);
                }}>Rút yêu cầu đặt phòng</button>
                {withdrawal.errors.yeu_cau && <p role="alert">{withdrawal.errors.yeu_cau}</p>}
            </section>}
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
                    {phieu.dich_vu.filter(item => Number(item.chi_tiet_dat_phong_id) === Number(room.id)).map((item, i) => <p key={i} className="small mb-1">Dịch vụ: {item.ten_dich_vu} × {item.so_luong} · {item.trang_thai === "da_phuc_vu" ? "Đã phục vụ" : item.trang_thai === "da_huy" ? "Đã hủy" : "Chờ phục vụ"} · {tien(item.don_gia * item.so_luong)}</p>)}
                    <div className="table-responsive">
                        <table className="table table-sm">
                            <thead>
                                <tr>
                                    <th>Đêm</th>
                                    <th>Giá gốc</th>
                                    <th>Giảm hạng</th>
                                    <th>Giảm mã</th>
                                    <th>Giá sau giảm</th>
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
                            {loaiGiaoDich[item.loai] ?? item.loai} · {trangThaiGiaoDich[item.trang_thai] ?? item.trang_thai} ·{" "}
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
                            {tien(item.don_gia)} · {({ da_yeu_cau: "Chờ phục vụ", da_phuc_vu: "Đã phục vụ", da_huy: "Đã hủy" })[item.trang_thai] ?? item.trang_thai}
                        </p>
                    ))}
                </section>
            )}
            {phieu.hoa_don && (
                <section className="work-panel mb-4">
                    <h2 className="h5">Hóa đơn {phieu.hoa_don.so_hoa_don}</h2>
                    <Link href={`/hoa-don/${phieu.id}`}>Xem / in hóa đơn</Link>
                    {phieu.chi_tiet_hoa_don.map((item, index) => (
                        <p key={index}>
                            {item.mo_ta} · {item.so_luong} ×{" "}
                            {tien(item.don_gia)} · Giảm {tien(item.tien_giam)}
                        </p>
                    ))}
                </section>
            )}
            {phieu.trang_thai === 'da_hoan_tat' && <section className="work-panel mb-4">
                <h2 className="h5">Đánh giá kỳ nghỉ</h2>
                {phieu.so_sao ? <DanhGia item={phieu} author={auth.user.ten} /> :
                    <form onSubmit={submitReview}>
                        <ChonSao value={review.data.so_sao} error={review.errors.so_sao} onChange={score => {
                            review.setData('so_sao', score);
                            review.clearErrors('so_sao');
                        }} />
                        <label className="form-label" htmlFor="binh_luan">Bình luận (không bắt buộc)</label>
                        <ONhap as="textarea" label="Bình luận" id="binh_luan" className="form-control"
                            rows={3} maxLength={2000} placeholder="Chia sẻ cảm nhận của bạn về kỳ nghỉ…"
                            value={review.data.binh_luan} error={review.errors.binh_luan}
                            onChange={e => review.setData('binh_luan', e.target.value)} />
                        <p className="small text-body-secondary mt-2 text-break">
                            Đánh giá sẽ hiển thị công khai dưới tên <strong>{auth.user.ten}</strong>.
                        </p>
                        <button className="btn btn-success" disabled={review.processing}>Gửi đánh giá</button>
                    </form>}
            </section>}
            {phieu.phong.length > 0 && <section className="work-panel mb-4"><h2 className="h5">Đặt lại</h2><p>Xem giá và chỗ hiện tại cho ngày mai, sau đó bạn có thể chọn ngày khác. Chưa tạo đơn mới ở bước này.</p>
                {phieu.phong.map(room => room.loai_dang_mo_ban ? <Link key={room.id} className="btn btn-outline-success btn-sm me-2 mb-2" href={`/phong/${room.loai_phong_id}?ngay_nhan=${ngayDatLai}&ngay_tra=${ngayTraDatLai}&so_phong=1&so_khach=${room.so_khach}`}>Xem lại {room.ten_loai_phong}</Link>
                    : <span key={room.id} className="d-inline-block me-2 mb-2">{room.ten_loai_phong} hiện ngừng bán. <Link href="/phong">Xem loại khác</Link></span>)}</section>}
            <YeuCauDoiHuy key={`${phieu.trang_thai}-${phieu.phong_co_the_gui?.join("-")}`} phieu={phieu} yeuCau={yeuCauDoiHuy} coTheGui={coTheGuiYeuCau} phiHuyUocTinh={phiHuyUocTinh} thoiDiemUocTinh={thoiDiemUocTinh} />
            <Link href="/phong" className="btn btn-outline-success">
                Xem phòng khác
            </Link>
        </CongKhaiLayout>
    );
}
