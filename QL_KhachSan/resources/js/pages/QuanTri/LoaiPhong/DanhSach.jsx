import Icon from '../../../components/BieuTuongTrangChu';
import ThaoTac from '../../../components/ThaoTac';
import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
import AnhPhong from '../../../components/AnhPhong';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ loaiPhong, boLoc }) {
    const form = useForm({ tu_khoa: boLoc.tu_khoa ?? '', trang_thai: boLoc.trang_thai ?? '' });
    function submit(e) { e.preventDefault(); form.get('/quan-tri/loai-phong'); }
    return (
        <NhanVienLayout title="Quản lý loại phòng" description="Thông tin phòng nghỉ, sức chứa và giá cơ bản." action={
            <Link href="/quan-tri/loai-phong/them" className="btn btn-success"><Icon name="plus" />Thêm loại phòng</Link>
        }>
            <form onSubmit={submit} className="filter-bar">
                <div className="row gx-3">
                    <div className="col-md-5"><TruongNhap name="tu_khoa" label="Tên hoặc mã loại phòng" placeholder="Nhập tên hoặc mã loại phòng…" value={form.data.tu_khoa}
                        onChange={e => form.setData('tu_khoa', e.target.value)} error={form.errors.tu_khoa} /></div>
                    <div className="col-md-5"><TruongChon name="trang_thai" label="Trạng thái mở bán" value={form.data.trang_thai}
                        onChange={e => form.setData('trang_thai', e.target.value)} error={form.errors.trang_thai}>
                        <option value="">Tất cả</option><option value="1">Đang mở bán</option><option value="0">Ngừng bán</option>
                    </TruongChon></div>
                    <div className="col-md-2 d-flex align-items-end"><button className="btn btn-outline-success mb-3" disabled={form.processing}><Icon name="search" size={16} />{form.processing ? 'Đang tìm…' : 'Tìm'}</button></div>
                </div>
            </form>
            <div className="section-heading"><span className="text-secondary small">{loaiPhong.total} loại phòng</span><Link href="/quan-tri/loai-phong" className="btn btn-outline-secondary btn-sm"><Icon name="reset" size={15} />Xóa bộ lọc</Link></div>
            {loaiPhong.data.length === 0 ? <p role="status">Không có loại phòng phù hợp.</p> : (
                <div className="table-responsive"><table className="table align-middle room-table">
                    <thead><tr><th scope="col">Loại phòng</th><th>Sức chứa</th><th className="price-cell">Giá cơ bản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>{loaiPhong.data.map(type => <tr key={type.id}>
                        <td><div className="room-identity">
                            <AnhPhong src={type.danh_sach_anh[0]} alt={'Ảnh ' + type.ten} className="room-photo" loading="lazy" />
                            <div><strong>{type.ten}</strong><small className="d-block text-secondary">{type.ma}</small></div>
                        </div></td>
                        <td data-label="Sức chứa">{type.so_khach_toi_da} khách</td>
                        <td className="price-cell" data-label="Giá cơ bản"><span>{Number(type.gia_co_ban).toLocaleString('vi-VN')} ₫ <small>/ đêm</small></span></td>
                        <td data-label="Trạng thái"><span className={type.dang_hoat_dong ? 'status-pill' : 'status-pill inactive'}>{type.dang_hoat_dong ? 'Đang mở bán' : 'Ngừng bán'}</span></td>
                        <td><ThaoTac ten={type.ten} lienKet={[{href: `/quan-tri/loai-phong/${type.id}/sua`}]} xoa={{url: `/quan-tri/xoa/loai-phong/${type.id}`, lyDo: type.xoa_ly_do}} /></td>
                    </tr>)}</tbody>
                </table></div>
            )}
            <PhanTrang data={loaiPhong} />
        </NhanVienLayout>
    );
}
