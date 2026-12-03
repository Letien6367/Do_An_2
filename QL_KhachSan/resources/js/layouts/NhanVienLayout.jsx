import { Head, Link, usePage } from '@inertiajs/react';
import DieuHuongTaiKhoan from '../components/DieuHuongTaiKhoan';

export default function NhanVienLayout({ title, children }) {
    const { appName, status } = usePage().props;
    return (
        <>
            <Head title={title} />
            <header className="site-header">
                <div className="container py-4 d-flex justify-content-between gap-4 flex-wrap">
                    <Link href="/" className="brand-name text-decoration-none">{appName}</Link>
                    <DieuHuongTaiKhoan noiBo />
                </div>
            </header>
            <main className="container py-4 py-lg-5">
                <h1 className="h2 mb-4">{title}</h1>
                {status && <div className="alert alert-success" role="status">{status}</div>}
                <section className="card border-0 shadow-sm p-4">{children}</section>
            </main>
        </>
    );
}
