import { Link, useForm, usePage } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';
import TruongNhap from '../../components/TruongNhap';

export default function DangNhap() {
    const { status } = usePage().props;
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '' });
    function submit(event) {
        event.preventDefault();
        post('/dang-nhap', { onFinish: () => reset('password') });
    }
    return (
        <TaiKhoanLayout title="Đăng nhập">
            {status && <p className="alert alert-success" role="status">{status}</p>}
            <form onSubmit={submit} noValidate>
                <TruongNhap name="email" label="Email" type="email" autoComplete="username" required
                    value={data.email} onChange={e => setData('email', e.target.value)} error={errors.email} />
                <TruongNhap name="password" label="Mật khẩu" type="password" autoComplete="current-password" required
                    value={data.password} onChange={e => setData('password', e.target.value)} error={errors.password} />
                <Link href="/quen-mat-khau" className="d-inline-block mb-3">Quên mật khẩu?</Link>
                <button className="btn btn-success w-100 mt-2" disabled={processing}>
                    {processing ? 'Đang đăng nhập…' : 'Đăng nhập'}
                </button>
            </form>
            <p className="mt-4 mb-0">Bạn chưa có tài khoản? <Link href="/dang-ky">Đăng ký</Link></p>
        </TaiKhoanLayout>
    );
}
