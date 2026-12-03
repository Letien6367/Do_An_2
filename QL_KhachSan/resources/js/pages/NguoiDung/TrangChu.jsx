import { Head, Link } from '@inertiajs/react';
import roomImage from '../../../images/phong-nghi.jpg';

export default function TrangChu({ appName, auth }) {
    return (
        <>
            <Head title={appName}>
                <meta name="description" content={`Chào mừng bạn đến với ${appName}.`} />
            </Head>
            <header className="site-header">
                <div className="container py-4 d-flex align-items-center gap-3 flex-wrap">
                    <span className="brand-symbol" aria-hidden="true">A</span>
                    <a className="brand-name text-decoration-none" href="/" aria-label={`${appName} — Trang chủ`}>
                        {appName}
                    </a>
                    <nav aria-label="Tài khoản" className="ms-auto d-flex align-items-center gap-3 flex-wrap">
                        {auth.user ? (
                            <>
                                <span className="account-name">{auth.user.ten}</span>
                                {auth.user.vai_tro === 'khach_hang' && <Link href="/ho-so" className="text-success">Hồ sơ</Link>}
                                <Link href="/dang-xuat" method="post" as="button" className="btn btn-outline-success btn-sm">Đăng xuất</Link>
                            </>
                        ) : (
                            <>
                                <Link href="/dang-nhap" className="text-success">Đăng nhập</Link>
                                <Link href="/dang-ky" className="btn btn-outline-success btn-sm">Đăng ký</Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>
            <main className="container py-4 py-lg-5">
                <div className="row align-items-center gx-4 gy-5 gx-lg-5">
                    <section className="col-lg-5 hero-copy" aria-labelledby="welcome-title">
                        <p className="eyebrow">Chào mừng bạn</p>
                        <h1 id="welcome-title">Một khoảng lặng<br />cho kỳ nghỉ<br /><em>của bạn.</em></h1>
                        <p className="intro mt-4">
                            Tạm gác nhịp sống thường ngày, dành thời gian cho bản thân
                            và những người bạn yêu thương.
                        </p>
                        <div className="welcome-note mt-5">
                            <span className="note-line" aria-hidden="true" />
                            <p className="mb-0">Hẹn gặp bạn tại {appName}.</p>
                        </div>
                    </section>
                    <figure className="col-lg-7 mb-0">
                        <img className="hero-image img-fluid w-100" src={roomImage}
                            alt="Phòng nghỉ với nội thất gỗ ấm áp, giường đôi và cửa sổ nhìn ra cây xanh"
                            width="1640" height="1093" fetchPriority="high" />
                        <figcaption className="photo-caption mt-3">Ảnh minh họa không gian lưu trú</figcaption>
                    </figure>
                </div>
            </main>
            <footer className="container py-4 mt-lg-4">
                <div className="footer-content pt-3">
                    <small>{appName}</small>
                    <small>Một kỳ nghỉ, nhiều kỷ niệm.</small>
                </div>
            </footer>
        </>
    );
}
