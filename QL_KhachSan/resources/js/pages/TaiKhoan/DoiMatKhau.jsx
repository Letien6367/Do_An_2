import { useForm } from '@inertiajs/react';
import TruongNhap from '../../components/TruongNhap';
import MatKhauLayout from '../../layouts/MatKhauLayout';

export default function DoiMatKhau() {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    const otp = useForm({});
    const busy = form.processing || otp.processing;

    function submit(event) {
        event.preventDefault();
        if (busy) return;
        const fields = event.currentTarget.elements;
        form.patch('/doi-mat-khau', {
            onSuccess: () => form.reset(),
            onError: errors => {
                const first = Object.keys(errors)[0];
                fields.namedItem(first)?.focus();
            },
        });
    }

    return (
        <MatKhauLayout title="Đổi mật khẩu">
            <form onSubmit={submit} noValidate aria-busy={busy}>
                <TruongNhap name="current_password" label="Mật khẩu hiện tại" type="password"
                    autoComplete="current-password" required value={form.data.current_password}
                    onChange={e => form.setData('current_password', e.target.value)} error={form.errors.current_password} />
                <div className="text-end mb-3">
                    <button type="button" className="btn btn-link p-0" disabled={busy}
                        onClick={() => otp.post('/doi-mat-khau/gui-ma')}>
                        {otp.processing ? 'Đang gửi mã OTP…' : 'Quên mật khẩu hiện tại?'}
                    </button>
                </div>
                <TruongNhap name="password" label="Mật khẩu mới (ít nhất 8 ký tự)" type="password"
                    autoComplete="new-password" required value={form.data.password}
                    onChange={e => form.setData('password', e.target.value)} error={form.errors.password} />
                <TruongNhap name="password_confirmation" label="Nhập lại mật khẩu mới" type="password"
                    autoComplete="new-password" required value={form.data.password_confirmation}
                    onChange={e => form.setData('password_confirmation', e.target.value)} error={form.errors.password_confirmation} />
                <button type="submit" className="btn btn-success w-100 mt-2" disabled={busy}>
                    {form.processing ? 'Đang lưu…' : 'Lưu mật khẩu mới'}
                </button>
            </form>
        </MatKhauLayout>
    );
}
