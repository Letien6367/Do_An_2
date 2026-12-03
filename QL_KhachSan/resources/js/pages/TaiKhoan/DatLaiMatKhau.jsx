import { Link, useForm } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';
import TruongNhap from '../../components/TruongNhap';

export default function DatLaiMatKhau() {
    const link = new URLSearchParams(window.location.hash.slice(1));
    const form = useForm({
        email: link.get('email') ?? '', token: link.get('token') ?? '', password: '', password_confirmation: '',
    });
    const linkError = form.errors.token || form.errors.email;
    const hasLink = form.data.email && form.data.token;

    function submit(event) {
        event.preventDefault();
        form.post('/dat-lai-mat-khau', {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    }

    return (
        <TaiKhoanLayout title="Đặt lại mật khẩu">
            {hasLink && !linkError ? (
                <form onSubmit={submit} noValidate>
                    <p className="text-break">{form.data.email}</p>
                    <TruongNhap name="password" label="Mật khẩu mới (ít nhất 8 ký tự)" type="password"
                        autoComplete="new-password" required value={form.data.password}
                        onChange={e => form.setData('password', e.target.value)} error={form.errors.password} />
                    <TruongNhap name="password_confirmation" label="Xác nhận mật khẩu mới" type="password"
                        autoComplete="new-password" required value={form.data.password_confirmation}
                        onChange={e => form.setData('password_confirmation', e.target.value)} />
                    <button className="btn btn-success w-100" disabled={form.processing}>
                        {form.processing ? 'Đang lưu…' : 'Lưu mật khẩu mới'}
                    </button>
                </form>
            ) : (
                <p className="alert alert-warning" role="alert">{linkError || 'Hãy mở liên kết được gửi qua email để đặt lại mật khẩu.'}</p>
            )}
            <Link href="/quen-mat-khau" className="d-inline-block mt-4">Yêu cầu liên kết mới</Link>
        </TaiKhoanLayout>
    );
}
