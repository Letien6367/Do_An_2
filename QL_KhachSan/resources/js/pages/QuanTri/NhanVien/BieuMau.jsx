import Icon from '../../../components/BieuTuongTrangChu';
import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';

export default function BieuMau({ nhanVien }) {
    const form = useForm({
        ten: nhanVien?.ten ?? '', email: nhanVien?.email ?? '', vai_tro: nhanVien?.vai_tro ?? 'le_tan',
        dang_hoat_dong: nhanVien?.dang_hoat_dong ?? true, password: '', password_confirmation: '',
    });
    function submit(event) {
        event.preventDefault();
        const options = { onFinish: () => form.reset('password', 'password_confirmation') };
        if (nhanVien) form.put(`/quan-tri/tai-khoan/${nhanVien.id}`, options);
        else form.post('/quan-tri/tai-khoan', options);
    }
    return (
        <NhanVienLayout title={nhanVien ? 'Chỉnh sửa nhân viên' : 'Thêm nhân viên'}>
            <form onSubmit={submit} noValidate aria-busy={form.processing}>
                <fieldset disabled={form.processing}>
                    <div className="row gx-5">
                        <section className="col-lg-6">
                            <h2 className="h5 mb-4">Thông tin nhân viên</h2>
                            <TruongNhap name="ten" label="Họ và tên" value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                            <TruongNhap name="email" label="Email" type="email" autoComplete="off" value={form.data.email}
                                onChange={e => form.setData('email', e.target.value)} error={form.errors.email} />
                            <TruongChon name="vai_tro" label="Vai trò" value={form.data.vai_tro} onChange={e => form.setData('vai_tro', e.target.value)} error={form.errors.vai_tro}>
                                <option value="le_tan">Lễ tân</option><option value="quan_tri_vien">Quản trị viên</option>
                            </TruongChon>
                            <div className="form-check mb-4">
                                <input id="dang_hoat_dong" type="checkbox" className="form-check-input" checked={form.data.dang_hoat_dong}
                                    onChange={e => form.setData('dang_hoat_dong', e.target.checked)} />
                                <label htmlFor="dang_hoat_dong" className="form-check-label">Đang hoạt động</label>
                                {form.errors.dang_hoat_dong && <p role="alert" className="text-danger">{form.errors.dang_hoat_dong}</p>}
                            </div>
                        </section>
                        <section className="col-lg-6 security-column">
                            <h2 className="h5 mb-4">Bảo mật tài khoản</h2>
                            <TruongNhap name="password" label={nhanVien ? 'Mật khẩu mới (để trống để giữ mật khẩu hiện tại)' : 'Mật khẩu (ít nhất 8 ký tự)'}
                                type="password" autoComplete="new-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} error={form.errors.password} />
                            <TruongNhap name="password_confirmation" label="Xác nhận mật khẩu" type="password" autoComplete="new-password" value={form.data.password_confirmation}
                                onChange={e => form.setData('password_confirmation', e.target.value)} error={form.errors.password_confirmation} />
                        </section>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-success" disabled={form.processing}>{form.processing ? 'Đang lưu…' : 'Lưu nhân viên'}</button>
                        <Link href="/quan-tri/tai-khoan" className="btn btn-outline-secondary"><Icon name="left" size={15} />Quay lại danh sách</Link>
                    </div>
                </fieldset>
            </form>
        </NhanVienLayout>
    );
}
