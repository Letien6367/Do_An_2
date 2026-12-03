import { Link } from '@inertiajs/react';
import NhanVienLayout from '../../layouts/NhanVienLayout';
import gardenImage from '../../../images/san-vuon.jpg';

export default function TrangChu({ taiKhoan }) {
    return (
        <NhanVienLayout title="Khu vực lễ tân" panel={false}>
            <section className="reception-welcome">
                <div><h2>Chào {taiKhoan.ten}.</h2><p>Chúc bạn một ca làm việc thuận lợi tại An Nhiên.</p>
                    <Link href="/" className="btn btn-light">Xem trang khách sạn</Link></div>
                <img src={gardenImage} alt="Sân vườn khách sạn minh họa" />
            </section>
            <section className="work-panel mt-4">
                <h2 className="h5 mb-4">Tài khoản làm việc</h2>
                <dl className="account-details">
                    <div><dt>Họ và tên</dt><dd>{taiKhoan.ten}</dd></div>
                    <div><dt>Email</dt><dd>{taiKhoan.email}</dd></div>
                    <div><dt>Vai trò</dt><dd>Lễ tân</dd></div>
                </dl>
            </section>
        </NhanVienLayout>
    );
}
