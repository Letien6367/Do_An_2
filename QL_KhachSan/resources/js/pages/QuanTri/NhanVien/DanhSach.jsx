import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ nhanVien, boLoc }) {
    const form = useForm({ vai_tro: boLoc.vai_tro ?? '', trang_thai: boLoc.trang_thai ?? '' });
    function submit(e) { e.preventDefault(); form.get('/quan-tri/nhan-vien'); }
    return (
        <NhanVienLayout title="Quản lý nhân viên" description="Tài khoản làm việc, vai trò và trạng thái truy cập." action={
            <Link href="/quan-tri/nhan-vien/them" className="btn btn-success">Thêm nhân viên</Link>
        }>
            <form onSubmit={submit} className="filter-bar">
                <div className="row gx-3">
                    <div className="col-md-5"><TruongChon name="vai_tro" label="Vai trò" value={form.data.vai_tro}
                        onChange={e => form.setData('vai_tro', e.target.value)} error={form.errors.vai_tro}>
                        <option value="">Tất cả vai trò</option><option value="le_tan">Lễ tân</option><option value="quan_tri_vien">Quản trị viên</option>
                    </TruongChon></div>
                    <div className="col-md-5"><TruongChon name="trang_thai" label="Trạng thái" value={form.data.trang_thai}
                        onChange={e => form.setData('trang_thai', e.target.value)} error={form.errors.trang_thai}>
                        <option value="">Tất cả trạng thái</option><option value="1">Đang hoạt động</option><option value="0">Đã khóa</option>
                    </TruongChon></div>
                    <div className="col-md-2 d-flex align-items-end"><button disabled={form.processing} className="btn btn-outline-success mb-3">Lọc</button></div>
                </div>
            </form>
            <div className="section-heading"><span className="text-secondary small">{nhanVien.total} nhân viên</span><Link href="/quan-tri/nhan-vien" className="subtle-link">Xóa bộ lọc</Link></div>
            {nhanVien.data.length === 0 ? <p role="status">Không có nhân viên phù hợp.</p> : (
                <div className="table-responsive"><table className="table align-middle staff-table">
                    <thead><tr><th scope="col">Nhân viên</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>{nhanVien.data.map(user => <tr key={user.id}>
                        <td><div className="account-identity"><span className="avatar" aria-hidden="true">{user.ten.trim().slice(0, 1)}</span>
                            <div><strong>{user.ten}</strong><small className="text-break">{user.email}</small></div></div></td>
                        <td data-label="Vai trò">{user.vai_tro === 'quan_tri_vien' ? 'Quản trị viên' : 'Lễ tân'}</td>
                        <td data-label="Trạng thái"><span className={user.dang_hoat_dong ? 'status-pill' : 'status-pill inactive'}>{user.dang_hoat_dong ? 'Đang hoạt động' : 'Đã khóa'}</span></td>
                        <td><Link aria-label={`Chỉnh sửa nhân viên ${user.ten}`} className="btn btn-outline-success btn-sm" href={`/quan-tri/nhan-vien/${user.id}/sua`}>Chỉnh sửa</Link></td>
                    </tr>)}</tbody>
                </table></div>
            )}
            <PhanTrang data={nhanVien} />
        </NhanVienLayout>
    );
}
