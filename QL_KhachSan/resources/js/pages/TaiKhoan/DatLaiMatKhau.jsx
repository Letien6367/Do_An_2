import { Link, useForm, usePage } from '@inertiajs/react';
import MatKhauLayout from '../../layouts/MatKhauLayout';
import TruongNhap from '../../components/TruongNhap';

export default function DatLaiMatKhau({ email }) {
    const { auth } = usePage().props;
    const form = useForm({
        password: '', password_confirmation: '',
    });

    function submit(event) {
        event.preventDefault();
        form.post('/dat-lai-mat-khau', {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    }

    return (
        <MatKhauLayout title="Đặt lại mật khẩu">
                <form onSubmit={submit} noValidate>
                    <p className="text-break">{email}</p>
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

            {auth.user
                ? <Link href="/doi-mat-khau" className="d-inline-block mt-4">Quay lại đổi mật khẩu</Link>
                : <Link href="/quen-mat-khau" className="d-inline-block mt-4">Yêu cầu mã OTP mới</Link>}
        </MatKhauLayout>
    );
}
