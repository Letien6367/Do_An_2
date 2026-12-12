import { Link } from '@inertiajs/react';
import NhanVienLayout from '../../layouts/NhanVienLayout';


export default function TrangChu({ taiKhoan, choDuyet, choNhan, choTra }) {
    return (
        <NhanVienLayout title="Tổng quan ca lễ tân" description={`Chào ${taiKhoan.ten}. Tình hình cần xử lý trong ca hôm nay.`} panel={false}>
            <div className="summary-grid">
                {[
                    ['Đơn chờ xác nhận', choDuyet, '/le-tan/don-dat-phong?trang_thai=cho_xac_nhan'],
                    ['Phòng chờ nhận hôm nay', choNhan, '/le-tan/don-dat-phong?che_do=den_hom_nay'],
                    ['Phòng chờ trả hôm nay', choTra, '/le-tan/bang-phong'],
                ].map(([label, count, href]) => <Link className="summary-card" key={label} href={href}><span>{label}</span><strong>{count}</strong></Link>)}
            </div>
        </NhanVienLayout>
    );
}
