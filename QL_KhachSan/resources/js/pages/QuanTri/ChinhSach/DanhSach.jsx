import { useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ chinhSach, hienHanhId }) {
    const form = useForm({ ten: '', dieu_khoan: '', so_gio_huy_mien_phi_truoc_khi_nhan: 24, phan_tram_phi_huy_muon: 50 });
    function submit(e) { e.preventDefault(); form.post('/quan-tri/chinh-sach', { onSuccess: () => form.reset() }); }
    return (
        <NhanVienLayout title="Chính sách hủy">
            <h2 className="h5 mb-3">Xuất bản phiên bản mới</h2>
            <form onSubmit={submit} noValidate className="mb-5">
                <TruongNhap name="ten" label="Tên phiên bản" value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                <div className="mb-3"><label htmlFor="dieu_khoan" className="form-label">Điều khoản</label>
                    <textarea id="dieu_khoan" rows="5" className={`form-control${form.errors.dieu_khoan ? ' is-invalid' : ''}`} value={form.data.dieu_khoan}
                        onChange={e => form.setData('dieu_khoan', e.target.value)} aria-describedby={form.errors.dieu_khoan ? 'dieu_khoan-error' : undefined} />
                    {form.errors.dieu_khoan && <p id="dieu_khoan-error" className="invalid-feedback" role="alert">{form.errors.dieu_khoan}</p>}
                </div>
                <div className="row gx-3">
                    <div className="col-md-6"><TruongNhap name="so_gio_huy_mien_phi_truoc_khi_nhan" label="Hủy miễn phí trước giờ nhận phòng (giờ)" type="number" min="0" step="1"
                        value={form.data.so_gio_huy_mien_phi_truoc_khi_nhan} onChange={e => form.setData('so_gio_huy_mien_phi_truoc_khi_nhan', e.target.value)} error={form.errors.so_gio_huy_mien_phi_truoc_khi_nhan} /></div>
                    <div className="col-md-6"><TruongNhap name="phan_tram_phi_huy_muon" label="Phí hủy muộn (%)" type="number" min="0" max="100" step="0.01"
                        value={form.data.phan_tram_phi_huy_muon} onChange={e => form.setData('phan_tram_phi_huy_muon', e.target.value)} error={form.errors.phan_tram_phi_huy_muon} /></div>
                </div>
                <button className="btn btn-success" disabled={form.processing}>Xuất bản chính sách mới</button>
            </form>
            <h2 className="h5 mb-3">Các phiên bản đã xuất bản</h2>
            {chinhSach.data.length === 0 ? <p role="status">Chưa có chính sách hủy.</p> : chinhSach.data.map(policy => (
                <article key={policy.id} className="border rounded p-3 mb-3">
                    <h3 className="h6">{policy.ten} <small className="text-secondary">#{policy.id}</small></h3>
                    <p className="text-success">{policy.id === hienHanhId ? 'Hiện hành cho đơn mới' : 'Phiên bản lưu trữ'}</p>
                    <p className="text-break" style={{ whiteSpace: 'pre-wrap' }}>{policy.dieu_khoan}</p>
                    <p className="mb-0">Hủy miễn phí trước {policy.so_gio_huy_mien_phi_truoc_khi_nhan} giờ. Phí hủy muộn {Number(policy.phan_tram_phi_huy_muon)}%.</p>
                </article>
            ))}
            <PhanTrang data={chinhSach} />
        </NhanVienLayout>
    );
}
