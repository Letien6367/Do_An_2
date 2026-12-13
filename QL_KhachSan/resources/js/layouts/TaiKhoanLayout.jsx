import { Head } from '@inertiajs/react';
import DauTrang from '../components/DauTrang';
import ChanTrang from '../components/ChanTrang';
import veranda from '../../images/veranda.webp';

const descriptions = {
    'Đăng nhập': 'Chào mừng bạn trở lại. Đăng nhập để tiếp tục.',
    'Tạo tài khoản': 'Bắt đầu với thông tin của bạn để tạo tài khoản.',
    'Quên mật khẩu': 'Nhập email đã đăng ký để nhận mã OTP qua email.',
    'Xác minh mã OTP': 'Mở thư mới nhất từ khách sạn để lấy mã xác minh.',
    'Đặt lại mật khẩu': 'Chọn mật khẩu mới để bảo vệ tài khoản của bạn.',
};

export default function TaiKhoanLayout({ title, children }) {
    return (
        <>
            <Head title={title} />
            <DauTrang />
            <main className="account-shell">
                <div className="account-photo">
                    <img src={veranda} alt="Hiên nghỉ nhìn ra sân vườn An Nhiên" />
                </div>
                <section className="account-body">
                    <div className="auth-form">
                        <p className="guest-eyebrow">Khách sạn An Nhiên</p>
                        <h1>{title}</h1>
                        <p className="text-secondary mb-4">{descriptions[title]}</p>
                        {children}
                    </div>
                </section>
            </main>
            <ChanTrang />
        </>
    );
}
