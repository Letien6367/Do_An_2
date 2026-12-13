import { Link, usePage } from '@inertiajs/react';
import bieuTrung from '../../images/Biểu trưng An Nhiên thanh lịch.png';

export default function ThuongHieu() {
    const { appName } = usePage().props;
    return (
        <Link href="/" className="brand-name" aria-label={appName + ' · Trang chủ'}>
            <img className="brand-logo" src={bieuTrung} alt="" />
            <span>{appName}</span>
        </Link>
    );
}
