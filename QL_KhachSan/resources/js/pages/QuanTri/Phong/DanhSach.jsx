import ThaoTac from '../../../components/ThaoTac';
import Icon from '../../../components/BieuTuongTrangChu';
import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import PhanTrang from '../../../components/PhanTrang';
export default function DanhSach({ phong, boLoc }) {
    const form = useForm({ tang: boLoc.tang ?? '' });
    return (
        <NhanVienLayout
            title="Phòng khách sạn"
            action={
                <Link href="/quan-tri/phong/them" className="btn btn-success">
                    <Icon name="plus" />Thêm phòng
                </Link>
            }
        >
            <form
                className="filter-bar"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.get('/quan-tri/phong');
                }}
            >
                <TruongNhap
                    name="tang"
                    label="Tầng"
                    value={form.data.tang}
                    onChange={(e) => form.setData('tang', e.target.value)}
                    error={form.errors.tang}
                />
                <button className="btn btn-outline-success" disabled={form.processing}>
                    <Icon name="filter" size={16} />Lọc
                </button>
            </form>
            {phong.data.length === 0 ? (
                <p role="status">Chưa có phòng phù hợp.</p>
            ) : (
                <div className="table-responsive">
                    <table className="table align-middle">
                        <thead>
                            <tr>
                                {['Số phòng', 'Tầng', 'Loại phòng', 'Hoạt động', 'Thao tác'].map((label) => (
                                    <th key={label}>{label}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {phong.data.map((room) => (
                                <tr key={room.id}>
                                    <td>{room.so_phong}</td>
                                    <td>{room.tang}</td>
                                    <td>{room.ten_loai_phong}</td>
                                    <td>{room.dang_hoat_dong ? 'Đang mở' : 'Ngừng phục vụ'}</td>
                                    <td>
                                        <ThaoTac ten={`phòng ${room.so_phong}`} lienKet={[
                                            {href: `/quan-tri/phong/${room.id}/sua`, nhan: 'Chỉnh sửa và bảo trì'},
                                            {href: `/quan-tri/phong/${room.id}/bao-tri/them`, nhan: 'Thêm lịch bảo trì', icon: 'calendar'},
                                        ]} xoa={{url: `/quan-tri/xoa/phong/${room.id}`, lyDo: room.xoa_ly_do,
                                            moTa: 'Chỉ xóa khi phòng chưa có lịch sử và số phòng còn lại đủ cho các đơn đã đặt.'}} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <PhanTrang data={phong} />
        </NhanVienLayout>
    );
}
