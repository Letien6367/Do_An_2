import { useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';

export default function DanhSach({ thuong, vip }) {
    const form = useForm({
        thuong_so_dem_toi_thieu: thuong.so_dem_toi_thieu, thuong_phan_tram_giam: thuong.phan_tram_giam,
        vip_so_dem_toi_thieu: vip.so_dem_toi_thieu, vip_phan_tram_giam: vip.phan_tram_giam,
    });
    function submit(event) { event.preventDefault(); form.put('/quan-tri/hang-thanh-vien'); }
    return (
        <NhanVienLayout title="Hạng thành viên" description="Thiết lập ngưỡng số đêm và quyền lợi giảm giá tiền phòng.">
            <p className="alert alert-info">Tỷ lệ mới được sử dụng cho báo giá và xác nhận đơn mới. Ngưỡng số đêm được dùng khi xét hạng sau khi hoàn tất lưu trú.</p>
            <form onSubmit={submit} noValidate aria-busy={form.processing}>
                <fieldset disabled={form.processing}>
                    <div className="row gx-5">
                        {[['thuong', thuong], ['vip', vip]].map(([prefix, tier]) => <section className="col-md-6" key={tier.ma}>
                            <div className="section-heading"><h2 className="h5">{tier.ten}</h2><span className={prefix === 'vip' ? 'status-pill' : 'status-pill inactive'}>{tier.ma}</span></div>
                            <TruongNhap name={prefix + '_so_dem_toi_thieu'} label="Số đêm tối thiểu" type="number" min={prefix === 'thuong' ? 0 : 1}
                                readOnly={prefix === 'thuong'} value={form.data[prefix + '_so_dem_toi_thieu']}
                                onChange={e => form.setData(prefix + '_so_dem_toi_thieu', e.target.value)} error={form.errors[prefix + '_so_dem_toi_thieu']} />
                            <TruongNhap name={prefix + '_phan_tram_giam'} label="Giảm tiền phòng (%)" type="number" min="0" max="100" step="0.01"
                                value={form.data[prefix + '_phan_tram_giam']} onChange={e => form.setData(prefix + '_phan_tram_giam', e.target.value)} error={form.errors[prefix + '_phan_tram_giam']} />
                        </section>)}
                    </div>
                    <div className="form-actions"><button className="btn btn-success" disabled={form.processing}>{form.processing ? 'Đang lưu…' : 'Lưu hạng thành viên'}</button></div>
                </fieldset>
            </form>
        </NhanVienLayout>
    );
}
