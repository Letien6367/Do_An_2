import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import Icon from '../../../components/BieuTuongTrangChu';

import { tenHanhDong, tenDoiTuong } from '../../../nhatKy';

export default function DanhSach({ nhatKy, boLoc, hanhDong, loaiDoiTuong, tacNhan }) {
    const form = useForm({
        ma_phieu: boLoc.ma_phieu ?? '', hanh_dong: boLoc.hanh_dong ?? '',
        loai_doi_tuong: boLoc.loai_doi_tuong ?? '',
        nguoi_thuc_hien_id: boLoc.nguoi_thuc_hien_id ?? '',
        tu_ngay: boLoc.tu_ngay ?? '', den_ngay: boLoc.den_ngay ?? '',
    });

    function submit(event) {
        event.preventDefault();
        form.get('/quan-tri/nhat-ky', { preserveState: true, preserveScroll: true });
    }

    return (
        <NhanVienLayout title="Nhật ký thao tác" description="Tra cứu các thay đổi quan trọng về đặt phòng, thanh toán, vận hành và tài khoản theo giờ Việt Nam.">
            <form onSubmit={submit} noValidate className="filter-bar">
                <div className="row gx-3">
                    <div className="col-md-4">
                        <TruongNhap name="ma_phieu" label="Mã đặt phòng" maxLength={32}
                            value={form.data.ma_phieu} onChange={e => form.setData('ma_phieu', e.target.value)} error={form.errors.ma_phieu} />
                    </div>
                    <div className="col-md-4 mb-3">
                        <label className="form-label" htmlFor="hanh_dong">Hành động</label>
                        <select id="hanh_dong" className="form-select" value={form.data.hanh_dong}
                            onChange={e => form.setData('hanh_dong', e.target.value)}>
                            <option value="">Tất cả hành động</option>
                            {hanhDong.map(value => <option key={value} value={value}>{tenHanhDong[value] ?? value}</option>)}
                        </select>
                    </div>
                    <div className="col-md-4 mb-3">
                        <label className="form-label" htmlFor="loai_doi_tuong">Loại đối tượng</label>
                        <select id="loai_doi_tuong" className="form-select" value={form.data.loai_doi_tuong}
                            onChange={e => form.setData('loai_doi_tuong', e.target.value)}>
                            <option value="">Tất cả loại đối tượng</option>
                            {loaiDoiTuong.map(value => <option key={value} value={value}>{tenDoiTuong[value] ?? value}</option>)}
                        </select>
                    </div>
                    <div className="col-md-4 mb-3">
                        <label className="form-label" htmlFor="nguoi_thuc_hien_id">Người thực hiện</label>
                        <select id="nguoi_thuc_hien_id" className="form-select" value={form.data.nguoi_thuc_hien_id}
                            onChange={e => form.setData('nguoi_thuc_hien_id', e.target.value)}>
                            <option value="">Tất cả người thực hiện</option>
                            {tacNhan.map(person => <option key={person.id} value={person.id}>{person.ten} (#{person.id})</option>)}
                        </select>
                    </div>
                    <div className="col-md-4">
                        <TruongNhap name="tu_ngay" label="Từ ngày" type="date" value={form.data.tu_ngay}
                            onChange={e => form.setData('tu_ngay', e.target.value)} error={form.errors.tu_ngay} />
                    </div>
                    <div className="col-md-4">
                        <TruongNhap name="den_ngay" label="Đến ngày" type="date" value={form.data.den_ngay}
                            onChange={e => form.setData('den_ngay', e.target.value)} error={form.errors.den_ngay} />
                    </div>
                </div>
                <div className="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <button className="btn btn-success" disabled={form.processing}><Icon name="filter" size={16} />Lọc nhật ký</button>
                    <Link href="/quan-tri/nhat-ky" preserveScroll className="btn btn-outline-success d-inline-flex align-items-center gap-2">
                        <Icon name="reset" size={16} />Xóa bộ lọc
                    </Link>
                    <span className="text-secondary">{nhatKy.total} sự kiện</span>
                </div>
                {form.errors.page && <p className="text-danger" role="alert">{form.errors.page}</p>}
            </form>
            {nhatKy.data.length === 0 ? (
                <p role="status" className="mb-0">Không có nhật ký phù hợp.</p>
            ) : (
                <div className="table-responsive">
                    <table className="table align-middle">
                        <caption>Thời gian theo múi giờ Việt Nam</caption>
                        <thead>
                            <tr><th scope="col">Thời điểm</th><th scope="col">Người thực hiện</th><th scope="col">Hành động</th>
                                <th scope="col">Đối tượng</th><th scope="col">Mã đặt phòng</th><th scope="col">Thay đổi</th></tr>
                        </thead>
                        <tbody>
                            {nhatKy.data.map(log => (
                                <tr key={log.id}>
                                    <td className="text-nowrap">{new Date(log.thoi_diem_tao).toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' })}</td>
                                    <td>{log.ten_nguoi_thuc_hien ?? 'Hệ thống'}</td>
                                    <td>{tenHanhDong[log.hanh_dong] ?? log.hanh_dong}</td>
                                    <td className="text-break">{tenDoiTuong[log.loai_doi_tuong] ?? log.loai_doi_tuong} #{log.doi_tuong_id}</td>
                                    <td>{log.ma_phieu ?? '—'}</td>
                                    <td>
                                        <details className="log-detail">
                                            <summary>Xem thay đổi</summary>
                                            <div className="mt-2" style={{ minWidth: '180px', maxWidth: '360px' }}>
                                                <strong>Trước</strong>
                                                <pre className="small text-wrap text-break">{JSON.stringify(log.noi_dung_thay_doi.truoc ?? {}, null, 2)}</pre>
                                                <strong>Sau</strong>
                                                <pre className="small text-wrap text-break">{JSON.stringify(log.noi_dung_thay_doi.sau ?? {}, null, 2)}</pre>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            {nhatKy.last_page > 1 && (
                <nav aria-label="Phân trang nhật ký" className="d-flex flex-wrap gap-3 align-items-center mt-3">
                    {nhatKy.prev_page_url && <Link href={nhatKy.prev_page_url} className="btn btn-outline-success btn-sm">Trang trước</Link>}
                    <span>Trang {nhatKy.current_page} / {nhatKy.last_page}</span>
                    {nhatKy.next_page_url && <Link href={nhatKy.next_page_url} className="btn btn-outline-success btn-sm">Trang sau</Link>}
                </nav>
            )}
        </NhanVienLayout>
    );
}
