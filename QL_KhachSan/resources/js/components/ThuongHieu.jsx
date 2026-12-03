import { Link, usePage } from '@inertiajs/react';

export default function ThuongHieu() {
    const { appName } = usePage().props;
    return (
        <Link href="/" className="brand-name" aria-label={appName + ' · Trang chủ'}>
            <span className="brand-symbol" aria-hidden="true">A</span>
            <span>{appName}</span>
        </Link>
    );
}
