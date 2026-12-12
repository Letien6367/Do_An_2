import { useEffect, useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import TaiKhoanLayout from '../../layouts/TaiKhoanLayout';

export default function XacMinhOtp({ email, giayCho = 0 }) {
    const { status } = usePage().props;
    const form = useForm({ otp: '' });
    const resend = useForm({ email });

    const [remaining, setRemaining] = useState(giayCho);
    const [deadline, setDeadline] = useState(() => Date.now() + giayCho * 1000);
    useEffect(() => {
        const update = () => setRemaining(Math.max(0, Math.ceil((deadline - Date.now()) / 1000)));
        update();
        const timer = window.setInterval(update, 1000);
        return () => window.clearInterval(timer);
    }, [deadline]);

    function submit(event) {
        event.preventDefault();
        form.post('/xac-minh-otp', { onFinish: () => form.reset('otp') });
    }

    return <TaiKhoanLayout title="Xác minh mã OTP">
        {status && <p className="alert alert-info" role="status">{status}</p>}
        <p className="text-break">Nhập mã 6 chữ số gửi đến <strong>{email}</strong>. Mã có hiệu lực 10 phút.</p>
        <form onSubmit={submit}>
            <label className="form-label" htmlFor="otp">Mã OTP</label>
            <input className="form-control" id="otp" name="otp" type="text" inputMode="numeric" autoComplete="one-time-code"
                required pattern="[0-9]{6}" maxLength={6} value={form.data.otp} onChange={e => form.setData('otp', e.target.value)}
                aria-invalid={Boolean(form.errors.otp)} aria-describedby={form.errors.otp ? 'otp-error' : undefined} />
            {form.errors.otp && <p id="otp-error" role="alert" className="text-danger">{form.errors.otp}</p>}
            <button className="btn btn-success w-100 mt-3" disabled={form.processing || resend.processing}>Xác minh mã</button>
        </form>
        <p className="small mt-3">{remaining > 0 ? `Có thể gửi lại mã sau ${remaining} giây.` : 'Bạn có thể yêu cầu mã mới.'}</p>
        <div className="d-flex gap-3 align-items-center">
            <button className="btn btn-outline-success" type="button" disabled={remaining > 0 || resend.processing || form.processing}
                onClick={() => resend.post('/quen-mat-khau', { onSuccess: page => { setDeadline(Date.now() + page.props.giayCho * 1000); form.reset(); form.clearErrors(); } })}>Gửi lại mã</button>
            <Link href="/quen-mat-khau">Đổi email</Link>
        </div>
    </TaiKhoanLayout>;
}
