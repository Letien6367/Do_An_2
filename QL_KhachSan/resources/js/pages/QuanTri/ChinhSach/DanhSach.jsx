import { useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import PhanTrang from '../../../components/PhanTrang';

export default function DanhSach({ chinhSach, hienHanhId, hienHanh }) {
    const form = useForm({ ten: '', dieu_khoan: '', so_gio_huy_mien_phi_truoc_khi_nhan: 24, phan_tram_phi_huy_muon: 50 });
    function submit(event) {
        event.preventDefault();
        form.post('/quan-tri/chinh-sach', { onSuccess: () => form.reset() });
    }
    return (
        <NhanVienLayout title="Chính sách hủy" description="Quản lý điều khoản áp dụng cho các lượt đặt phòng mới." panel={false}>
            {hienHanh && <section className="current-policy">
                <div><span className="status-pill">Hiện hành cho đơn mới</span><h2>{hienHanh.ten}</h2>
                    <p className="policy-terms">{hienHanh.dieu_khoan}</p></div>
                <dl><div><dt>Hủy miễn phí trước giờ nhận</dt><dd>{hienHanh.so_gio_huy_mien_phi_truoc_khi_nhan} giờ</dd></div>
                    <div><dt>Phí hủy muộn</dt><dd>{Number(hienHanh.phan_tram_phi_huy_muon)}%</dd></div></dl>
            </section>}
            <div className="policy-grid">
                <section className="work-panel">
                    <h2 className="h5">Xuất bản phiên bản mới</h2>
                    <p className="text-secondary">Mỗi lần xuất bản tạo một phiên bản có điều khoản và mức phí riêng.</p>
                    <form onSubmit={submit} noValidate aria-busy={form.processing}>
                        <fieldset disabled={form.processing}>
                            <TruongNhap name="ten" label="Tên phiên bản" value={form.data.ten} onChange={e => form.setData('ten', e.target.value)} error={form.errors.ten} />
                            <div className="mb-3"><label htmlFor="dieu_khoan" className="form-label">Điều khoản</label>
                                <textarea id="dieu_khoan" rows="5" className={`form-control${form.errors.dieu_khoan ? ' is-invalid' : ''}`} value={form.data.dieu_khoan}
                                    onChange={e => form.setData('dieu_khoan', e.target.value)} aria-invalid={Boolean(form.errors.dieu_khoan)}
                                    aria-describedby={form.errors.dieu_khoan ? 'dieu_khoan-error' : undefined} />
                                {form.errors.dieu_khoan && <p id="dieu_khoan-error" className="invalid-feedback" role="alert">{form.errors.dieu_khoan}</p>}
                            </div>
                            <div className="row gx-3">
                                <div className="col-sm-6"><TruongNhap name="so_gio_huy_mien_phi_truoc_khi_nhan" label="Hủy miễn phí trước (giờ)" type="number" min="0" step="1"
                                    value={form.data.so_gio_huy_mien_phi_truoc_khi_nhan} onChange={e => form.setData('so_gio_huy_mien_phi_truoc_khi_nhan', e.target.value)} error={form.errors.so_gio_huy_mien_phi_truoc_khi_nhan} /></div>
                                <div className="col-sm-6"><TruongNhap name="phan_tram_phi_huy_muon" label="Phí hủy muộn (%)" type="number" min="0" max="100" step="0.01"
                                    value={form.data.phan_tram_phi_huy_muon} onChange={e => form.setData('phan_tram_phi_huy_muon', e.target.value)} error={form.errors.phan_tram_phi_huy_muon} /></div>
                            </div>
                            <button className="btn btn-success" disabled={form.processing}>{form.processing ? 'Đang xuất bản…' : 'Xuất bản chính sách mới'}</button>
                        </fieldset>
                    </form>
                </section>
                <section className="work-panel">
                    <h2 className="h5 mb-4">Lịch sử phiên bản</h2>
                    {chinhSach.data.length === 0 ? <p role="status" className="empty-state">Chưa có chính sách hủy.</p> : chinhSach.data.map(policy => (
                        <details key={policy.id} className="policy-version">
                            <summary><strong>{policy.ten}</strong>
                                <span className={policy.id === hienHanhId ? 'status-pill' : 'status-pill inactive'}>{policy.id === hienHanhId ? 'Hiện hành' : 'Lưu trữ'}</span></summary>
                            <div><p className="policy-terms">{policy.dieu_khoan}</p>
                                <p className="mb-0 small">Hủy miễn phí trước {policy.so_gio_huy_mien_phi_truoc_khi_nhan} giờ. Phí hủy muộn {Number(policy.phan_tram_phi_huy_muon)}%.</p></div>
                        </details>
                    ))}
                    <PhanTrang data={chinhSach} />
                </section>
            </div>
        </NhanVienLayout>
    );
}
