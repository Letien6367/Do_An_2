import { Head } from '@inertiajs/react';
import DauTrang from '../components/DauTrang';
import ChanTrang from '../components/ChanTrang';
import TroLyKhachSan from '../components/TroLyKhachSan';

export default function CongKhaiLayout({ title, children }) {
    return (
        <>
            <Head title={title} />
            <DauTrang />
            <main className="guest-page container py-4 py-lg-5" data-page={title}>{children}</main>
            <ChanTrang />
            <TroLyKhachSan />
        </>
    );
}
