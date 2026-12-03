import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';

const weekdays = [[1, 'Thứ hai'], [2, 'Thứ ba'], [3, 'Thứ tư'], [4, 'Thứ năm'], [5, 'Thứ sáu'], [6, 'Thứ bảy'], [0, 'Chủ nhật']];

export default function DanhSach({ loaiPhong, giaPhong, boLoc, xemTruoc }) {
    const form = useForm({
        loai_phong_id: boLoc.loai_phong_id ?? '', tu_ngay: boLoc.tu_ngay ?? '', den_ngay: boLoc.den_ngay ?? '',
        don_gia: boLoc.don_gia ?? '', ngay_trong_tuan: (boLoc.ngay_trong_tuan ?? [0, 1, 2, 3, 4, 5, 6]).map(Number),
    });
    const [ready, setReady] = useState(Boolean(xemTruoc));
    function change(name, value) { setReady(false); form.setData(name, value); }
    function preview(e) {
        e.preventDefault();
        form.transform(data => ({ ...data, preview: 1 }));
        form.get('/quan-tri/gia-phong', {
            preserveState: true, preserveScroll: true, onSuccess: () => setReady(true), onError: () => setReady(false),
        });
    }
    function apply() {
        form.transform(data => data);
        form.post('/quan-tri/gia-phong', { onSuccess: () => setReady(false) });
    }
    return (
        <NhanVienLayout title="Giá phòng theo ngày">
            {loaiPhong.length === 0 ? <p>Hãy <Link href="/quan-tri/loai-phong/them">tạo loại phòng</Link> trước khi áp giá.</p> : (
                <form onSubmit={preview} noValidate>
                    <fieldset disabled={form.processing}>
                    <div className="row gx-3">
                        <div className="col-md-6"><TruongChon name="loai_phong_id" label="Loại phòng" value={form.data.loai_phong_id}
                            onChange={e => change('loai_phong_id', e.target.value)} error={form.errors.loai_phong_id}>
                            <option value="">Chọn loại phòng</option>{loaiPhong.map(type => <option value={type.id} key={type.id}>{type.ten}</option>)}
                        </TruongChon></div>
                        <div className="col-md-6"><TruongNhap name="don_gia" label="Đơn giá mỗi đêm (VND)" type="number" min="0" step="1"
                            value={form.data.don_gia} onChange={e => change('don_gia', e.target.value)} error={form.errors.don_gia} /></div>
                        <div className="col-md-6"><TruongNhap name="tu_ngay" label="Từ ngày (bao gồm)" type="date"
                            value={form.data.tu_ngay} onChange={e => change('tu_ngay', e.target.value)} error={form.errors.tu_ngay} /></div>
                        <div className="col-md-6"><TruongNhap name="den_ngay" label="Đến ngày (bao gồm)" type="date"
                            value={form.data.den_ngay} onChange={e => change('den_ngay', e.target.value)} error={form.errors.den_ngay} /></div>
                    </div>
                    <fieldset className="mb-4">
                        <legend className="fs-6">Ngày áp dụng trong tuần</legend>
                        <div className="d-flex flex-wrap gap-3">
                            {weekdays.map(([day, label]) => <div key={day} className="form-check">
                                <input className="form-check-input" type="checkbox" id={`weekday_${day}`} checked={form.data.ngay_trong_tuan.includes(day)}
                                    onChange={e => change('ngay_trong_tuan', e.target.checked ? [...form.data.ngay_trong_tuan, day] : form.data.ngay_trong_tuan.filter(value => value !== day))} />
                                <label className="form-check-label" htmlFor={`weekday_${day}`}>{label}</label>
                            </div>)}
                        </div>
                        <div className="d-flex gap-3 mt-3 flex-wrap">
                            <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => change('ngay_trong_tuan', [6, 0])}>Chọn cuối tuần</button>
                            <button type="button" className="btn btn-outline-secondary btn-sm" onClick={() => change('ngay_trong_tuan', [0, 1, 2, 3, 4, 5, 6])}>Chọn cả tuần</button>
                        </div>
                        {Object.entries(form.errors).filter(([key]) => key.startsWith('ngay_trong_tuan')).map(([key, error]) => <p key={key} role="alert" className="text-danger">{error}</p>)}
                    </fieldset>
                    <div className="d-flex gap-3 flex-wrap mb-4">
                        <button className="btn btn-outline-success" disabled={form.processing}>Xem trước ngày áp dụng</button>
                        <button type="button" className="btn btn-success" disabled={!ready || form.processing} onClick={apply}>Áp giá</button>
                    </div>
                    </fieldset>
                    {ready && xemTruoc && <div className="alert alert-info" role="status">
                        <p><strong>{xemTruoc.so_ngay} ngày áp dụng</strong> với đơn giá {Number(form.data.don_gia).toLocaleString('vi-VN')}đ.</p>
                        <p className="mb-0 text-break">{xemTruoc.ngay.map(day => day.split('-').reverse().join('/')).join(', ')}
                            {xemTruoc.so_ngay > 50 && ' (hiển thị 50 ngày đầu)'}</p>
                    </div>}
                </form>
            )}
            <h2 className="h5">Giá riêng đã lưu</h2>
            {giaPhong.data.length === 0 ? <p role="status">Chưa có giá riêng trong khoảng đã chọn.</p> : (
                <div className="table-responsive"><table className="table">
                    <thead><tr><th>Loại phòng</th><th>Đêm lưu trú</th><th>Đơn giá</th></tr></thead>
                    <tbody>{giaPhong.data.map(row => <tr key={`${row.loai_phong_id}-${row.ngay_luu_tru}`}>
                        <td>{row.ten_loai_phong}</td><td>{row.ngay_luu_tru.split('-').reverse().join('/')}</td>
                        <td>{Number(row.don_gia).toLocaleString('vi-VN')}đ</td>
                    </tr>)}</tbody>
                </table></div>
            )}
            <PhanTrang data={giaPhong} />
        </NhanVienLayout>
    );
}
