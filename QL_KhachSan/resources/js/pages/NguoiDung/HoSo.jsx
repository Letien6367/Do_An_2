import { Link, useForm } from '@inertiajs/react';
import NguoiDungLayout from '../../layouts/NguoiDungLayout';
import TruongNhap from '../../components/TruongNhap';

export default function HoSo({ hoSo, thanhVien }) {
    const form = useForm({ ...hoSo, so_dien_thoai: hoSo.so_dien_thoai ?? '', current_password: '' });

    function submit(event) {
        event.preventDefault();
        form.patch('/ho-so', { onFinish: () => form.reset('current_password') });
    }

    return (
        <NguoiDungLayout title="Hồ sơ của tôi">
            <section className="member-perks mb-4"><h2 className="h5">Quyền lợi thành viên</h2>
                <p className="mb-1">Hạng <strong>{thanhVien.hang}</strong> · Giảm {Number(thanhVien.phan_tram_giam)}% cho lần đặt mới</p>
                <p className="mb-0">Đã tích lũy {thanhVien.so_dem} đêm thực ở.{thanhVien.hang_tiep ? ` Còn ${thanhVien.con_thieu} đêm để đạt ${thanhVien.hang_tiep}.` : ' Bạn đang ở hạng cao nhất.'}</p>
            </section>
            <p>Bạn đã đặt phòng tại quầy? <Link href="/ho-so/nhan-phieu-tai-quay">Nhận lịch sử đặt vào tài khoản</Link></p>
            <form onSubmit={submit} noValidate aria-busy={form.processing}>
                <TruongNhap name="ten" label="Họ và tên" autoComplete="name" required
                    value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                <TruongNhap name="email" label="Email" type="email" autoComplete="email" required
                    value={form.data.email} onChange={e => form.setData('email', e.target.value)} error={form.errors.email} />
                <TruongNhap name="so_dien_thoai" label="Số điện thoại" placeholder="Nhập số điện thoại liên hệ" type="tel" autoComplete="tel"
                    value={form.data.so_dien_thoai} onChange={e => form.setData('so_dien_thoai', e.target.value)}
                    error={form.errors.so_dien_thoai} />
                {(form.data.email !== hoSo.email || form.errors.current_password) && (
                    <TruongNhap name="current_password" label="Mật khẩu hiện tại để đổi email" type="password"
                        autoComplete="current-password" required
                        value={form.data.current_password} onChange={e => form.setData('current_password', e.target.value)}
                        error={form.errors.current_password} />
                )}
                <button className="btn btn-success w-100" disabled={form.processing}>{form.processing ? 'Đang lưu…' : 'Lưu hồ sơ'}</button>
            </form>
        </NguoiDungLayout>
    );
}
