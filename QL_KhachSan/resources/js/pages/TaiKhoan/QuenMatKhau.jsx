import { Link, useForm, usePage } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';
import TruongNhap from '../../components/TruongNhap';

export default function QuenMatKhau() {
    const { status } = usePage().props;
    const form = useForm({ email: '' });

    function submit(event) {
        event.preventDefault();
        form.post('/quen-mat-khau');
    }

    return (
        <TaiKhoanLayout title="Quên mật khẩu">
            {status && <p className="alert alert-success" role="status">{status}</p>}
            <form onSubmit={submit} noValidate>
                <TruongNhap name="email" label="Email tài khoản" type="email" autoComplete="email" required
                    value={form.data.email} onChange={e => form.setData('email', e.target.value)} error={form.errors.email} />
                <button className="btn btn-success w-100" disabled={form.processing}>
                    {form.processing ? 'Đang gửi…' : 'Gửi liên kết đặt lại'}
                </button>
            </form>
            <Link href="/dang-nhap" className="d-inline-block mt-4">Quay lại đăng nhập</Link>
        </TaiKhoanLayout>
    );
}
