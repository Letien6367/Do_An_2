import { Link } from '@inertiajs/react';
import { tien } from '../../components/TomTatBaoGia';
import DoiCheDoMau from '../../components/DoiCheDoMau';

export default function ChiTiet({ hoaDon, dong, maDon, tong, conLucLap, soDuHienTai, laNhanVien }) {
    return <main className="container py-5"><div className="d-print-none d-flex gap-3 mb-4">
        <Link href={laNhanVien ? `/le-tan/don-dat-phong/${hoaDon.phieu_dat_phong_id}` : `/dat-phong/${maDon}`}>← Về đơn</Link>
        <button type="button" className="btn btn-outline-success" onClick={() => window.print()}>In hóa đơn</button>
        <DoiCheDoMau />
    </div><article className="bg-white border rounded p-4 p-md-5 mx-auto" style={{ maxWidth: 820 }}>
        <h1 className="h2">Hóa đơn {hoaDon.so_hoa_don}</h1><p>Đơn {maDon} · Lập lúc {hoaDon.thoi_diem_lap}</p>
        <p>Người nhận: <strong>{hoaDon.ten_nguoi_nhan}</strong></p>
        <div className="table-responsive"><table className="table"><thead><tr><th>Nội dung</th><th>Loại</th><th>Số lượng</th><th>Đơn giá</th><th>Giảm</th><th>Thành tiền</th></tr></thead><tbody>
            {dong.map(row => <tr key={row.id}><td>{row.mo_ta}</td><td>{row.loai}</td><td>{row.so_luong}</td><td>{tien(row.don_gia)}</td><td>{tien(row.tien_giam)}</td><td>{tien(Number(row.so_luong) * Number(row.don_gia) - Number(row.tien_giam))}</td></tr>)}
        </tbody></table></div>
        <p className="text-end fw-bold">Tổng cộng: {tien(tong)}</p><p>Đã thu ròng khi lập: {tien(hoaDon.tien_da_thu_khi_lap)}</p>
        <p>Còn phải thu khi lập: {tien(Math.max(0, conLucLap))} · Cần hoàn khi lập: {tien(Math.max(0, -conLucLap))}</p>
        <p className="border-top pt-3">Số dư hiện tại: <strong>{soDuHienTai >= 0 ? `Còn thu ${tien(soDuHienTai)}` : `Cần hoàn ${tien(-soDuHienTai)}`}</strong></p>
    </article></main>;
}
