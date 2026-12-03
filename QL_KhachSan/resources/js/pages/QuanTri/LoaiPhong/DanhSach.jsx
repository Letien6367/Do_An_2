import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ loaiPhong, boLoc }) {
    const form = useForm({ tu_khoa: boLoc.tu_khoa ?? '', trang_thai: boLoc.trang_thai ?? '' });
    function submit(e) { e.preventDefault(); form.get('/quan-tri/loai-phong'); }
    return (
        <NhanVienLayout title="Quản lý loại phòng">
            <Link href="/quan-tri/loai-phong/them" className="btn btn-success align-self-start mb-4">Thêm loại phòng</Link>
            <form onSubmit={submit}>
                <div className="row gx-3">
                    <div className="col-md-5"><TruongNhap name="tu_khoa" label="Tên hoặc mã loại phòng" value={form.data.tu_khoa}
                        onChange={e => form.setData('tu_khoa', e.target.value)} error={form.errors.tu_khoa} /></div>
                    <div className="col-md-5"><TruongChon name="trang_thai" label="Trạng thái mở bán" value={form.data.trang_thai}
                        onChange={e => form.setData('trang_thai', e.target.value)} error={form.errors.trang_thai}>
                        <option value="">Tất cả</option><option value="1">Đang mở bán</option><option value="0">Ngừng bán</option>
                    </TruongChon></div>
                    <div className="col-md-2 d-flex align-items-center"><button className="btn btn-outline-success mb-3" disabled={form.processing}>Tìm</button></div>
                </div>
            </form>
            {loaiPhong.data.length === 0 ? <p role="status">Không có loại phòng phù hợp.</p> : (
                <div className="table-responsive"><table className="table align-middle">
                    <thead><tr><th>Ảnh đại diện</th><th>Loại phòng</th><th>Sức chứa</th><th>Giá cơ bản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>{loaiPhong.data.map(type => <tr key={type.id}>
                        <td>{type.danh_sach_anh[0] ? <img src={type.danh_sach_anh[0]} alt={type.ten} width="100" height="75" style={{ objectFit: 'cover' }} loading="lazy" referrerPolicy="no-referrer" /> : 'Chưa có ảnh'}</td>
                        <td>{type.ten}<small className="d-block text-secondary">{type.ma}</small></td><td>{type.so_khach_toi_da} khách</td>
                        <td className="text-nowrap">{Number(type.gia_co_ban).toLocaleString('vi-VN')}đ/đêm</td>
                        <td>{type.dang_hoat_dong ? 'Đang mở bán' : 'Ngừng bán'}</td>
                        <td><Link href={`/quan-tri/loai-phong/${type.id}/sua`}>Chỉnh sửa</Link></td>
                    </tr>)}</tbody>
                </table></div>
            )}
            <PhanTrang data={loaiPhong} />
        </NhanVienLayout>
    );
}
