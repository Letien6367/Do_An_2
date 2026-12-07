import { Link, useForm } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import { tien } from "../../../components/TomTatBaoGia";

export default function BaoGiaDoiNgay({ ma, yeuCau, baoGia }) {
    const form = useForm({ ma_bao_gia: baoGia.ma_bao_gia });
    return <CongKhaiLayout title="Xác nhận báo giá đổi ngày">
        <Link href={`/dat-phong/${ma}`} className="d-inline-block mb-3">← Về đơn đặt phòng</Link>
        <div className="work-panel"><h1 className="h3">Báo giá đổi ngày</h1><p>Yêu cầu #{yeuCau.id} · {baoGia.ngay_nhan} đến {baoGia.ngay_tra}</p>
            <p>Tiền phòng phạm vi đổi trước đây: {tien(baoGia.tong_cu)}</p><p>Tiền phòng theo ngày mới: <strong>{tien(baoGia.tong_moi)}</strong></p><p>Chênh lệch: <strong>{tien(baoGia.chenh_lech)}</strong></p>
            <p className="text-muted">Giá và chỗ trống được kiểm tra lại khi lễ tân duyệt. Nếu báo giá đổi, bạn cần xem và đồng ý lần nữa.</p>
            {baoGia.phong.map((room, index) => <section key={room.id} className="mb-3"><h2 className="h6">Phòng {index + 1}</h2><div className="table-responsive"><table className="table table-sm"><thead><tr><th>Đêm</th><th>Giá gốc</th><th>Giảm hạng</th><th>Giảm mã</th><th>Thành tiền</th></tr></thead><tbody>{room.dem.map(n => <tr key={n.ngay}><td>{n.ngay}</td><td>{tien(n.gia_goc)}</td><td>{tien(n.giam_hang)}</td><td>{tien(n.giam_ma)}</td><td>{tien(n.gia_goc - n.giam_hang - n.giam_ma)}</td></tr>)}</tbody></table></div></section>)}
            {form.errors.yeu_cau && <p className="alert alert-danger" role="alert">{form.errors.yeu_cau}</p>}
            <button type="button" className="btn btn-success" disabled={form.processing} onClick={() => form.post(`/dat-phong/${ma}/yeu-cau/${yeuCau.id}/dong-y`)}>{form.processing ? "Đang lưu…" : "Tôi đồng ý báo giá này"}</button>
        </div>
    </CongKhaiLayout>;
}
