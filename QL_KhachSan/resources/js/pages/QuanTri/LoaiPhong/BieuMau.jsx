import Icon from '../../../components/BieuTuongTrangChu';
import { Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import AnhPhong from '../../../components/AnhPhong';
import TruongNhap from '../../../components/TruongNhap';

export default function BieuMau({ loaiPhong }) {
    const form = useForm({
        ma: loaiPhong?.ma ?? '', ten: loaiPhong?.ten ?? '', mo_ta: loaiPhong?.mo_ta ?? '',
        so_khach_toi_da: loaiPhong?.so_khach_toi_da ?? 2, gia_co_ban: loaiPhong?.gia_co_ban ?? '',
        dang_hoat_dong: loaiPhong?.dang_hoat_dong ?? true,
        danh_sach_anh: loaiPhong?.danh_sach_anh ?? [], tien_nghi: loaiPhong?.tien_nghi ?? [],
        ...(loaiPhong ? { _method: 'put' } : {}),
    });
    const [previews, setPreviews] = useState([]);
    useEffect(() => {
        const urls = form.data.danh_sach_anh.map(photo => photo instanceof File ? URL.createObjectURL(photo) : photo);
        setPreviews(urls);
        return () => urls.forEach(url => { if (url.startsWith('blob:')) URL.revokeObjectURL(url); });
    }, [form.data.danh_sach_anh]);
    function submit(e) {
        e.preventDefault();
        form.post(loaiPhong ? `/quan-tri/loai-phong/${loaiPhong.id}` : '/quan-tri/loai-phong', { forceFormData: true });
    }
    function move(index, offset) {
        const photos = [...form.data.danh_sach_anh];
        [photos[index], photos[index + offset]] = [photos[index + offset], photos[index]];
        form.setData('danh_sach_anh', photos);
    }
    return (
        <NhanVienLayout title={loaiPhong ? 'Chỉnh sửa loại phòng' : 'Thêm loại phòng'}>
            <form onSubmit={submit} noValidate aria-busy={form.processing}>
                <fieldset disabled={form.processing}>
                <div className="row gx-4">
                    <div className="col-lg-6 photo-column">
                        <h2 className="h5 mb-4">Thông tin phòng nghỉ</h2>
                        <TruongNhap name="ma" label="Mã loại phòng" value={form.data.ma} onChange={e => form.setData('ma', e.target.value)} error={form.errors.ma} />
                        <TruongNhap name="ten" label="Tên loại phòng" value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                        <TruongNhap name="so_khach_toi_da" label="Sức chứa (khách)" type="number" min="1" value={form.data.so_khach_toi_da}
                            onChange={e => form.setData('so_khach_toi_da', e.target.value)} error={form.errors.so_khach_toi_da} />
                        <TruongNhap name="gia_co_ban" label="Giá cơ bản mỗi đêm (VND)" type="number" min="0" step="1" value={form.data.gia_co_ban}
                            onChange={e => form.setData('gia_co_ban', e.target.value)} error={form.errors.gia_co_ban} />
                        <label className="form-label" htmlFor="mo_ta">Mô tả</label>
                        <textarea id="mo_ta" aria-invalid={Boolean(form.errors.mo_ta)} aria-describedby={form.errors.mo_ta ? 'mo_ta-error' : undefined} className="form-control mb-3" rows="4" value={form.data.mo_ta} onChange={e => form.setData('mo_ta', e.target.value)} />
                        {form.errors.mo_ta && <p id="mo_ta-error" className="text-danger" role="alert">{form.errors.mo_ta}</p>}
                        <h2 className="h5 mt-4">Tiện nghi</h2>
                        <label className="form-label" htmlFor="tien_nghi">Tiện nghi (mỗi dòng một tiện nghi)</label>
                        <textarea id="tien_nghi" className="form-control mb-3" rows="4" value={form.data.tien_nghi.join('\n')}
                            onChange={e => form.setData('tien_nghi', e.target.value === '' ? [] : e.target.value.split('\n'))} />
                        {Object.entries(form.errors).filter(([key]) => key.startsWith('tien_nghi')).map(([key, error]) => <p key={key} className="text-danger" role="alert">{error}</p>)}
                        <div className="form-check mb-4"><input id="dang_hoat_dong" className="form-check-input" type="checkbox" checked={form.data.dang_hoat_dong}
                            onChange={e => form.setData('dang_hoat_dong', e.target.checked)} /><label htmlFor="dang_hoat_dong" className="form-check-label">Mở bán loại phòng</label></div>
                    </div>
                    <div className="col-lg-6">
                        <h2 className="h5">Bộ ảnh</h2>
                        <p className="text-secondary">Chọn tối đa 12 ảnh JPG, PNG hoặc WebP từ máy (mỗi ảnh tối đa 5 MB). Ảnh đầu tiên làm ảnh đại diện.</p>
                        <label className="form-label" htmlFor="chon-anh">Chọn ảnh từ máy</label>
                        <input id="chon-anh" className="form-control mb-3" type="file" accept="image/jpeg,image/png,image/webp" multiple
                            onChange={e => { form.setData('danh_sach_anh', [...form.data.danh_sach_anh, ...Array.from(e.target.files || [])]); e.target.value = ''; }} />
                        {form.data.danh_sach_anh.map((photo, index) => (
                            <div key={index} className="photo-editor border rounded p-3 mb-3">
                                <p className="small mb-2">Ảnh {index + 1}{index === 0 ? ' · Ảnh đại diện' : ''} · {photo instanceof File ? photo.name : 'Ảnh đã lưu'}</p>
                                <AnhPhong src={previews[index]} alt={`Xem trước ảnh ${index + 1}`} className="img-fluid mb-3" style={{ maxHeight: 150 }} />
                                {form.errors[`danh_sach_anh.${index}`] && <p className="text-danger" role="alert">{form.errors[`danh_sach_anh.${index}`]}</p>}
                                <div className="d-flex gap-2 flex-wrap">
                                    <button type="button" className="btn btn-outline-secondary btn-sm" disabled={index === 0} onClick={() => move(index, -1)}>Lên</button>
                                    <button type="button" className="btn btn-outline-secondary btn-sm" disabled={index === form.data.danh_sach_anh.length - 1} onClick={() => move(index, 1)}>Xuống</button>
                                    <button type="button" className="btn btn-outline-danger btn-sm" onClick={() => form.setData('danh_sach_anh', form.data.danh_sach_anh.filter((_, i) => i !== index))}>Bỏ ảnh</button>
                                </div>
                            </div>
                        ))}
                        {form.errors.danh_sach_anh && <p role="alert" className="text-danger">{form.errors.danh_sach_anh}</p>}
                    </div>
                </div>
                <div className="form-actions">
                    <button className="btn btn-success" disabled={form.processing}>{form.processing ? 'Đang lưu…' : 'Lưu loại phòng'}</button>
                    <Link href="/quan-tri/loai-phong" className="btn btn-outline-secondary"><Icon name="left" size={15} />Quay lại danh sách</Link>
                </div>
                </fieldset>
            </form>
        </NhanVienLayout>
    );
}
