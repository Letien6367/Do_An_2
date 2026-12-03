import { Head, Link, usePage } from '@inertiajs/react';
import roomImage from '../../images/phong-nghi.jpg';

export default function TaiKhoanLayout({ title, children }) {
    const { appName } = usePage().props;
    return (
        <main className="container py-4 py-lg-5">
            <Head title={title} />
            <Link href="/" className="brand-name text-decoration-none">{appName} · Trang chủ</Link>
            <div className="row align-items-center gx-0 gx-lg-5 gy-5 mt-1">
                <div className="col-lg-6 d-none d-lg-block">
                    <img src={roomImage} className="img-fluid auth-image" alt="Không gian phòng nghỉ tại khách sạn" />
                </div>
                <section className="col-12 col-lg-6">
                    <div className="auth-form mx-auto">
                        <h1 className="h2 mb-4">{title}</h1>
                        {children}
                    </div>
                </section>
            </div>
        </main>
    );
}
