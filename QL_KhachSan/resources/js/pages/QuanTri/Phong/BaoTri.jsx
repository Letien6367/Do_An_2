import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
export default function BaoTri({ phong, congViec, nhanVien, baoHong }) {
    const form = useForm({
        bao_hong_id: baoHong?.id ?? null,
        ngay_bat_dau: congViec?.ngay_bat_dau ?? '',
        ngay_ket_thuc: congViec?.ngay_ket_thuc ?? '',
        ghi_chu: congViec?.ghi_chu ?? baoHong?.noi_dung ?? '',
        nguoi_duoc_giao_id: congViec?.nguoi_duoc_giao_id ?? '',
        trang_thai: congViec?.trang_thai ?? 'cho_thuc_hien',
    });
    const root = '/quan-tri/phong/' + phong.id;
    return (
        <NhanVienLayout
            title={'Bảo trì phòng ' + phong.so_phong}
            description="Khóa bán từ ngày bắt đầu đến trước ngày mở lại. Kết thúc sớm bằng cách rút ngắn ngày mở lại."
        >
            <form
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    if (congViec) form.put(root + '/bao-tri/' + congViec.id);
                    else form.post(root + '/bao-tri');
                }}
            >
                <fieldset disabled={form.processing}>
                    <TruongNhap
                        name="ngay_bat_dau"
                        label="Ngày bắt đầu"
                        type="date"
                        value={form.data.ngay_bat_dau}
                        onChange={(e) => form.setData('ngay_bat_dau', e.target.value)}
                        error={form.errors.ngay_bat_dau}
                    />
                    <TruongNhap
                        name="ngay_ket_thuc"
                        label="Ngày mở lại"
                        type="date"
                        value={form.data.ngay_ket_thuc}
                        onChange={(e) => form.setData('ngay_ket_thuc', e.target.value)}
                        error={form.errors.ngay_ket_thuc}
                    />
                    <TruongNhap
                        name="ghi_chu"
                        label="Lý do bảo trì"
                        value={form.data.ghi_chu}
                        onChange={(e) => form.setData('ghi_chu', e.target.value)}
                        error={form.errors.ghi_chu}
                    />
                    <TruongChon
                        name="nguoi_duoc_giao_id"
                        label="Người phụ trách"
                        value={form.data.nguoi_duoc_giao_id}
                        onChange={(e) => form.setData('nguoi_duoc_giao_id', e.target.value)}
                        error={form.errors.nguoi_duoc_giao_id}
                    >
                        <option value="">Chưa phân công</option>
                        {nhanVien.map((user) => (
                            <option key={user.id} value={user.id}>
                                {user.ten}
                            </option>
                        ))}
                    </TruongChon>
                    <TruongChon
                        name="trang_thai"
                        label="Trạng thái"
                        value={form.data.trang_thai}
                        onChange={(e) => form.setData('trang_thai', e.target.value)}
                        error={form.errors.trang_thai}
                    >
                        <option value="cho_thuc_hien">Chờ thực hiện</option>
                        <option value="dang_thuc_hien">Đang thực hiện</option>
                        <option value="da_hoan_tat">Đã hoàn tất</option>
                        <option value="da_huy">Đã hủy</option>
                    </TruongChon>
                    {form.errors.bao_hong_id && <p role="alert" className="alert alert-danger">{form.errors.bao_hong_id}</p>}
                    {form.errors.cong_suat && (
                        <p role="alert" className="alert alert-danger">
                            {form.errors.cong_suat}
                        </p>
                    )}
                    <div className="form-actions">
                        <button className="btn btn-success">
                            {form.processing ? 'Đang lưu…' : 'Lưu lịch bảo trì'}
                        </button>
                        <Link href={root + '/sua'}>Về phòng</Link>
                    </div>
                </fieldset>
            </form>
        </NhanVienLayout>
    );
}
