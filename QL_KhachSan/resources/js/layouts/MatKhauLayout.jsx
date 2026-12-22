import { usePage } from '@inertiajs/react';
import NguoiDungLayout from './NguoiDungLayout';
import NhanVienLayout from './NhanVienLayout';
import TaiKhoanLayout from './TaiKhoanLayout';

export default function MatKhauLayout({ title, children }) {
    const { auth, quyen, errors, status } = usePage().props;
    if (!auth.user) {
        return (
            <TaiKhoanLayout title={title}>
                {status && <p className="alert alert-info" role="status">{status}</p>}
                {children}
            </TaiKhoanLayout>
        );
    }

    const Layout = quyen.xemHoSo ? NguoiDungLayout : NhanVienLayout;
    return (
        <Layout title={title} description={null} sectionTitle={null} panel={false}>
            <div className={quyen.xemHoSo ? undefined : 'work-panel'} style={{ maxWidth: 560 }}>
                {errors.guiMa && <p className="alert alert-danger" role="alert">{errors.guiMa}</p>}
                {children}
            </div>
        </Layout>
    );
}
