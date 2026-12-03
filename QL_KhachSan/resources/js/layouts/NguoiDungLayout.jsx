import { Head, Link, usePage } from '@inertiajs/react';
import DieuHuongTaiKhoan from '../components/DieuHuongTaiKhoan';

export default function NguoiDungLayout({ title, children }) {
    const { appName, status } = usePage().props;
    return (
        <>
            <Head title={title} />
            <header className="site-header">
                <div className="container py-4 d-flex justify-content-between gap-4 flex-wrap">
                    <Link href="/" className="brand-name text-decoration-none">{appName} · Trang chủ</Link>
                    <DieuHuongTaiKhoan />
                </div>
            </header>
            <main className="container py-4 py-lg-5">
                <section className="auth-form mx-auto">
                    <h1 className="h2 mb-4">{title}</h1>
                    {status && <p className="alert alert-success" role="status">{status}</p>}
                    {children}
                </section>
            </main>
        </>
    );
}
