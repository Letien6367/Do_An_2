import { Head, Link } from '@inertiajs/react';
import ThuongHieu from '../components/ThuongHieu';
import gardenImage from '../../images/san-vuon.jpg';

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
            <header className="guest-header"><ThuongHieu /><Link href="/" className="subtle-link">Về trang chủ</Link></header>
            <main className="account-shell">
                <div className="account-photo">
                    <img src={gardenImage} alt="Sân vườn khách sạn minh họa" />
                    <div><p>Một kỳ nghỉ, nhiều kỷ niệm.</p><span>Bình yên bắt đầu<br />từ những điều nhỏ.</span></div>
                </div>
                <section className="account-body">
                    <div className="auth-form">
                        <h1>{title}</h1>
                        <p className="text-secondary mb-4">{descriptions[title]}</p>
                        {children}
                    </div>
                </section>
            </main>
        </>
    );
}
