import { Link, useForm } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';
import TruongNhap from '../../components/TruongNhap';

export default function DangKy() {
    const { data, setData, post, processing, errors, reset } = useForm({
        ten: '', email: '', password: '', password_confirmation: '',
    });
    function submit(event) {
        event.preventDefault();
        post('/dang-ky', { onFinish: () => reset('password', 'password_confirmation') });
    }
    return (
        <TaiKhoanLayout title="Tạo tài khoản">
            <form onSubmit={submit} noValidate>
                <TruongNhap name="ten" label="Họ và tên" autoComplete="name" maxLength={150} required
                    value={data.ten} onChange={e => setData('ten', e.target.value)} error={errors.ten} />
                <TruongNhap name="email" label="Email" type="email" autoComplete="email" required
                    value={data.email} onChange={e => setData('email', e.target.value)} error={errors.email} />
                <TruongNhap name="password" label="Mật khẩu (ít nhất 8 ký tự)" type="password" autoComplete="new-password" required
                    value={data.password} onChange={e => setData('password', e.target.value)} error={errors.password} />
                <TruongNhap name="password_confirmation" label="Xác nhận mật khẩu" type="password" autoComplete="new-password" required
                    value={data.password_confirmation} onChange={e => setData('password_confirmation', e.target.value)} />
                <button className="btn btn-success w-100 mt-2" disabled={processing}>
                    {processing ? 'Đang tạo tài khoản…' : 'Đăng ký'}
                </button>
            </form>
            <p className="mt-4 mb-0">Bạn đã có tài khoản? <Link href="/dang-nhap">Đăng nhập</Link></p>
        </TaiKhoanLayout>
    );
}
