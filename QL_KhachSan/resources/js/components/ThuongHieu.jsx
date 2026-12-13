import { Link, usePage } from '@inertiajs/react';
import bieuTrung from '../../images/an-nhien-brand.webp';

export default function ThuongHieu() {
    const { appName } = usePage().props;
    return (
        <Link href="/" className="brand-name" aria-label={appName + ' · Trang chủ'}>
            <img className="brand-wordmark" src={bieuTrung} alt={appName} />
        </Link>
    );
}
