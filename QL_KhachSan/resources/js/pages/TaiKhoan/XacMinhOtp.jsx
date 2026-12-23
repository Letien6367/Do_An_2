import ONhap from '../../components/ONhap';
import { useEffect, useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import MatKhauLayout from '../../layouts/MatKhauLayout';

export default function XacMinhOtp({ email, giayCho = 0 }) {
    const { auth } = usePage().props;
    const form = useForm({ otp: '' });
    const resend = useForm(auth.user ? {} : { email });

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

    function sendAgain() {
        resend.post(auth.user ? '/doi-mat-khau/gui-ma' : '/quen-mat-khau', {
            onSuccess: page => setDeadline(Date.now() + page.props.giayCho * 1000),
            onError: () => setDeadline(Date.now() + 60000),
            onFinish: () => { form.reset(); form.clearErrors(); },
        });
    }

    return <MatKhauLayout title="Xác minh mã OTP">
        <p className="text-break">Nhập mã 6 chữ số trong email mới nhất gửi đến <strong>{email}</strong>. Mã có hiệu lực 10 phút.</p>
        <form onSubmit={submit}>
            <label className="form-label" htmlFor="otp">Mã OTP</label>
            <ONhap label="Mã OTP" patternError="Mã OTP phải gồm đúng 6 chữ số." error={form.errors.otp}
                className="form-control" id="otp" name="otp" type="text" inputMode="numeric" autoComplete="one-time-code"
                required pattern="[0-9]{6}" maxLength={6} value={form.data.otp} onChange={e => {
                    form.clearErrors('otp');
                    form.setData('otp', e.target.value);
                }} />
            <button className="btn btn-success w-100 mt-3" disabled={form.processing || resend.processing}>Xác minh mã</button>
        </form>
        <p className="small mt-3">{remaining > 0 ? `Có thể gửi lại mã sau ${remaining} giây.` : 'Bạn có thể yêu cầu mã mới.'}</p>
        <div className="d-flex flex-wrap gap-3 align-items-center">
            <button className="btn btn-outline-success" type="button" disabled={remaining > 0 || resend.processing || form.processing}
                onClick={sendAgain}>{resend.processing ? 'Đang gửi…' : 'Gửi lại mã'}</button>
            {auth.user ? <Link href="/doi-mat-khau">Quay lại đổi mật khẩu</Link> : <Link href="/quen-mat-khau">Đổi email</Link>}
        </div>
    </MatKhauLayout>;
}
