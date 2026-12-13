import Icon from '../../../components/BieuTuongTrangChu';
import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';

export default function BieuMau({ khuyenMai }) {
    const form = useForm({
        ma: khuyenMai?.ma ?? '', ngay_bat_dau: khuyenMai?.ngay_bat_dau ?? '', ngay_ket_thuc: khuyenMai?.ngay_ket_thuc ?? '',
        phan_tram_giam: khuyenMai?.phan_tram_giam ?? '', so_luot_dung_toi_da: khuyenMai?.so_luot_dung_toi_da ?? '',
        dang_hoat_dong: khuyenMai?.dang_hoat_dong ?? true,
    });
    function submit(event) {
        event.preventDefault();
        if (khuyenMai) form.put(`/quan-tri/khuyen-mai/${khuyenMai.id}`);
        else form.post('/quan-tri/khuyen-mai');
    }
    return (
        <NhanVienLayout title={khuyenMai ? 'Chỉnh sửa mã giảm giá' : 'Thêm mã giảm giá'}
            description="Thời hạn tính theo ngày Việt Nam, bao gồm ngày bắt đầu và kết thúc.">
            <form onSubmit={submit} noValidate aria-busy={form.processing}>
                <fieldset disabled={form.processing}>
                    <div className="row gx-4">
                        <div className="col-md-6"><TruongNhap name="ma" label="Mã khuyến mãi" maxLength={50} value={form.data.ma}
                            onChange={e => form.setData('ma', e.target.value)} error={form.errors.ma} /></div>
                        <div className="col-md-6"><TruongNhap name="phan_tram_giam" label="Tỷ lệ giảm (%)" type="number" min="0.01" max="100" step="0.01"
                            value={form.data.phan_tram_giam} onChange={e => form.setData('phan_tram_giam', e.target.value)} error={form.errors.phan_tram_giam} /></div>
                        <div className="col-md-6"><TruongNhap name="ngay_bat_dau" label="Ngày bắt đầu" type="date" value={form.data.ngay_bat_dau}
                            onChange={e => form.setData('ngay_bat_dau', e.target.value)} error={form.errors.ngay_bat_dau} /></div>
                        <div className="col-md-6"><TruongNhap name="ngay_ket_thuc" label="Ngày kết thúc" type="date" value={form.data.ngay_ket_thuc}
                            onChange={e => form.setData('ngay_ket_thuc', e.target.value)} error={form.errors.ngay_ket_thuc} /></div>
                        <div className="col-md-6"><TruongNhap name="so_luot_dung_toi_da" label="Số lượt tối đa (để trống để không giới hạn)" type="number" min="1" step="1"
                            value={form.data.so_luot_dung_toi_da} onChange={e => form.setData('so_luot_dung_toi_da', e.target.value)} error={form.errors.so_luot_dung_toi_da} /></div>
                    </div>
                    <div className="form-check mb-3"><input id="dang_hoat_dong" type="checkbox" className="form-check-input" checked={form.data.dang_hoat_dong}
                        onChange={e => form.setData('dang_hoat_dong', e.target.checked)} /><label className="form-check-label" htmlFor="dang_hoat_dong">Kích hoạt mã giảm giá</label>
                        {form.errors.dang_hoat_dong && <p role="alert" className="text-danger">{form.errors.dang_hoat_dong}</p>}
                    </div>
                    <p className="text-secondary small">Tỷ lệ thay đổi áp dụng khi báo giá cho lượt đặt mới. Mã đã bật được xét cùng thời hạn và giới hạn sử dụng.</p>
                    <div className="form-actions"><button className="btn btn-success" disabled={form.processing}>{form.processing ? 'Đang lưu…' : 'Lưu mã giảm giá'}</button>
                        <Link href="/quan-tri/khuyen-mai" className="btn btn-outline-secondary"><Icon name="left" size={15} />Quay lại danh sách</Link></div>
                </fieldset>
            </form>
        </NhanVienLayout>
    );
}
