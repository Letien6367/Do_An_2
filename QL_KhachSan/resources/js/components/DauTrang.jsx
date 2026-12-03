import { Link } from '@inertiajs/react';
import ThuongHieu from './ThuongHieu';
import DieuHuongTaiKhoan from './DieuHuongTaiKhoan';

export default function DauTrang() {
    return (
        <header className="guest-header">
            <ThuongHieu />
            <nav aria-label="Khám phá khách sạn" className="discovery-nav">
                <Link href="/#khong-gian">Không gian</Link>
            </nav>
            <DieuHuongTaiKhoan />
        </header>
    );
}
