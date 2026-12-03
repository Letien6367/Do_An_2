import { useForm, usePage } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';
import TruongNhap from '../../components/TruongNhap';

export default function HoSo({ hoSo }) {
    const { status } = usePage().props;
    const form = useForm({ ...hoSo, so_dien_thoai: hoSo.so_dien_thoai ?? '', current_password: '' });

    function submit(event) {
        event.preventDefault();
        form.patch('/ho-so', { onFinish: () => form.reset('current_password') });
    }

    return (
        <TaiKhoanLayout title="Hồ sơ của tôi">
            {status && <p className="alert alert-success" role="status">{status}</p>}
            <form onSubmit={submit} noValidate>
                <TruongNhap name="ten" label="Họ và tên" autoComplete="name" required
                    value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                <TruongNhap name="email" label="Email" type="email" autoComplete="email" required
                    value={form.data.email} onChange={e => form.setData('email', e.target.value)} error={form.errors.email} />
                <TruongNhap name="so_dien_thoai" label="Số điện thoại" type="tel" autoComplete="tel"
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
        </TaiKhoanLayout>
    );
}
