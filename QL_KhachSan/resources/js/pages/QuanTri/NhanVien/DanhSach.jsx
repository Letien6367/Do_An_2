import ONhap from '../../../components/ONhap';
import Icon from '../../../components/BieuTuongTrangChu';
import { useState } from 'react';
import { useXacNhan } from '../../../components/XacNhanThaoTac';
import ThaoTac from '../../../components/ThaoTac';
import { Link, useForm, router } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ nhanVien, boLoc }) {
    const [statusError, setStatusError] = useState('');
    const confirmAction = useXacNhan();
    const form = useForm({ q: boLoc.q ?? '', vai_tro: boLoc.vai_tro ?? '', trang_thai: boLoc.trang_thai ?? '' });
    function submit(e) { e.preventDefault(); form.get('/quan-tri/tai-khoan'); }
    return (
        <NhanVienLayout title="Quản lý tài khoản" description="Tra cứu tài khoản khách hàng, lễ tân và quản trị viên." action={
            <Link href="/quan-tri/tai-khoan/them" className="btn btn-success"><Icon name="plus" />Thêm nhân viên</Link>
        }>
            {statusError && <p className="alert alert-danger" role="alert">{statusError}</p>}
            <form onSubmit={submit} className="filter-bar">
                <div className="row gx-3">
                    <div className="col-md-4"><label htmlFor="tim-tai-khoan" className="form-label">Tên hoặc email</label><ONhap label="Tên hoặc email" id="tim-tai-khoan" className="form-control" maxLength={254} value={form.data.q} onChange={e => form.setData('q', e.target.value)} /></div>
                    <div className="col-md-3"><TruongChon name="vai_tro" label="Vai trò" value={form.data.vai_tro}
                        onChange={e => form.setData('vai_tro', e.target.value)} error={form.errors.vai_tro}>
                        <option value="">Tất cả vai trò</option><option value="khach_hang">Khách hàng</option><option value="le_tan">Lễ tân</option><option value="quan_tri_vien">Quản trị viên</option>
                    </TruongChon></div>
                    <div className="col-md-3"><TruongChon name="trang_thai" label="Trạng thái" value={form.data.trang_thai}
                        onChange={e => form.setData('trang_thai', e.target.value)} error={form.errors.trang_thai}>
                        <option value="">Tất cả trạng thái</option><option value="1">Đang hoạt động</option><option value="0">Đã khóa</option>
                    </TruongChon></div>
                    <div className="col-md-2 d-flex align-items-end"><button disabled={form.processing} className="btn btn-outline-success mb-3"><Icon name="filter" size={16} />Lọc</button></div>
                </div>
            </form>
            <div className="section-heading"><span className="text-secondary small">{nhanVien.total} tài khoản</span><Link href="/quan-tri/tai-khoan" className="btn btn-outline-secondary btn-sm"><Icon name="reset" size={15} />Xóa bộ lọc</Link></div>
            {nhanVien.data.length === 0 ? <p role="status">Không có tài khoản phù hợp.</p> : (
                <div className="table-responsive"><table className="table align-middle staff-table">
                    <thead><tr><th scope="col">Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>{nhanVien.data.map(user => <tr key={user.id}>
                        <td><div className="account-identity"><span className="avatar" aria-hidden="true">{user.ten.trim().slice(0, 1)}</span>
                            <div><strong>{user.ten}</strong><small className="text-break">{user.email}</small></div></div></td>
                        <td data-label="Vai trò">{user.vai_tro === 'quan_tri_vien' ? 'Quản trị viên' : user.vai_tro === 'le_tan' ? 'Lễ tân' : 'Khách hàng'}</td>
                        <td data-label="Trạng thái"><span className={user.dang_hoat_dong ? 'status-pill' : 'status-pill inactive'}>{user.dang_hoat_dong ? 'Đang hoạt động' : 'Đã khóa'}</span></td>
                        <td><ThaoTac ten={user.ten} lienKet={user.vai_tro !== 'khach_hang' ? [{href: `/quan-tri/tai-khoan/${user.id}/sua`}] : user.khach_hang_id ? [{href: `/le-tan/khach-hang/${user.khach_hang_id}`, nhan: 'Xem hồ sơ khách', icon: 'user'}] : []}
                            hanhDong={{ canhBao: user.dang_hoat_dong, nhan: user.dang_hoat_dong ? 'Khóa tài khoản' : 'Mở khóa tài khoản', chon: async () => {
                                setStatusError('');
                                const action = user.dang_hoat_dong ? 'Khóa' : 'Mở khóa';
                                if (await confirmAction(`${action} tài khoản?`, `${user.ten} (${user.email}) ${user.dang_hoat_dong ? 'sẽ bị tạm dừng quyền truy cập.' : 'sẽ có thể đăng nhập trở lại.'}`, `${action} tài khoản`, user.dang_hoat_dong)) {
                                    router.patch(`/quan-tri/tai-khoan/${user.id}/trang-thai`, { dang_hoat_dong: !user.dang_hoat_dong }, { preserveScroll: true, onError: errors => setStatusError(Object.values(errors).join(' ')) });
                                }
                            }}} /></td>
                    </tr>)}</tbody>
                </table></div>
            )}
            <PhanTrang data={nhanVien} />
        </NhanVienLayout>
    );
}
