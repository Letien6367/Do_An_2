import Icon from '../../../components/BieuTuongTrangChu';
import ThaoTac from '../../../components/ThaoTac';
import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ khuyenMai, boLoc }) {
    const form = useForm({ tu_khoa: boLoc.tu_khoa ?? '', trang_thai: boLoc.trang_thai ?? '' });
    function submit(event) { event.preventDefault(); form.get('/quan-tri/khuyen-mai'); }
    return (
        <NhanVienLayout title="Mã giảm giá" description="Cấu hình tỷ lệ giảm, thời hạn và giới hạn sử dụng cho mã ưu đãi."
            action={<Link href="/quan-tri/khuyen-mai/them" className="btn btn-success"><Icon name="plus" />Thêm mã giảm giá</Link>}>
            <form onSubmit={submit} className="filter-bar">
                <div className="row gx-3">
                    <div className="col-md-5"><TruongNhap name="tu_khoa" label="Mã khuyến mãi" value={form.data.tu_khoa}
                        onChange={e => form.setData('tu_khoa', e.target.value)} error={form.errors.tu_khoa} /></div>
                    <div className="col-md-5"><TruongChon name="trang_thai" label="Trạng thái kích hoạt" value={form.data.trang_thai}
                        onChange={e => form.setData('trang_thai', e.target.value)} error={form.errors.trang_thai}>
                        <option value="">Tất cả</option><option value="1">Đã bật</option><option value="0">Đã tắt</option>
                    </TruongChon></div>
                    <div className="col-md-2 d-flex align-items-end"><button className="btn btn-outline-success mb-3" disabled={form.processing}><Icon name="search" size={16} />Tìm</button></div>
                </div>
            </form>
            <div className="section-heading"><span>{khuyenMai.total} mã giảm giá</span><Link href="/quan-tri/khuyen-mai" className="btn btn-outline-secondary btn-sm"><Icon name="reset" size={15} />Xóa bộ lọc</Link></div>
            {khuyenMai.data.length === 0 ? <p role="status" className="empty-state">Không có mã giảm giá phù hợp.</p> :
                <div className="table-responsive"><table className="table align-middle room-table">
                    <thead><tr>{['Mã', 'Thời hạn áp dụng', 'Tỷ lệ giảm', 'Lượt tối đa', 'Kích hoạt', 'Thao tác'].map(label => <th scope="col" key={label}>{label}</th>)}</tr></thead>
                    <tbody>{khuyenMai.data.map(item => <tr key={item.id}>
                        <td><strong>{item.ma}</strong></td>
                        <td data-label="Thời hạn">{item.ngay_bat_dau.split('-').reverse().join('/')} – {item.ngay_ket_thuc.split('-').reverse().join('/')}</td>
                        <td data-label="Giảm">{Number(item.phan_tram_giam)}%</td>
                        <td data-label="Lượt tối đa">{item.so_luot_dung_toi_da ?? 'Không giới hạn'}</td>
                        <td data-label="Kích hoạt"><span className={item.dang_hoat_dong ? 'status-pill' : 'status-pill inactive'}>{item.dang_hoat_dong ? 'Đã bật' : 'Đã tắt'}</span></td>
                        <td><ThaoTac ten={item.ma} lienKet={[{href: `/quan-tri/khuyen-mai/${item.id}/sua`}]} xoa={{url: `/quan-tri/xoa/khuyen-mai/${item.id}`, lyDo: item.xoa_ly_do}} /></td>
                    </tr>)}</tbody>
                </table></div>}
            <PhanTrang data={khuyenMai} />
        </NhanVienLayout>
    );
}
