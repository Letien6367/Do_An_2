import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import TruongChon from '../../../components/TruongChon';
import PhanTrang from '../../../components/PhanTrang';
export default function BieuMau({ phong, loaiPhong, baoTri }) {
    const form = useForm({
        so_phong: phong?.so_phong ?? '',
        tang: phong?.tang ?? '',
        loai_phong_id: phong?.loai_phong_id ?? '',
        dang_hoat_dong: Boolean(phong?.dang_hoat_dong ?? true),
    });
    return (
        <NhanVienLayout title={phong ? 'Phòng ' + phong.so_phong : 'Thêm phòng'}>
            <form
                noValidate
                onSubmit={(e) => {
                    e.preventDefault();
                    if (phong) form.put('/quan-tri/phong/' + phong.id);
                    else form.post('/quan-tri/phong');
                }}
            >
                <fieldset disabled={form.processing}>
                    <div className="row gx-4">
                        <div className="col-md-6">
                            <TruongNhap
                                name="so_phong"
                                label="Số phòng"
                                value={form.data.so_phong}
                                onChange={(e) => form.setData('so_phong', e.target.value)}
                                error={form.errors.so_phong}
                            />
                        </div>
                        <div className="col-md-6">
                            <TruongNhap
                                name="tang"
                                label="Tầng"
                                value={form.data.tang}
                                onChange={(e) => form.setData('tang', e.target.value)}
                                error={form.errors.tang}
                            />
                        </div>
                    </div>
                    <TruongChon
                        name="loai_phong_id"
                        label="Loại phòng"
                        value={form.data.loai_phong_id}
                        onChange={(e) => form.setData('loai_phong_id', e.target.value)}
                        error={form.errors.loai_phong_id}
                    >
                        <option value="">Chọn loại phòng</option>
                        {loaiPhong.map((room) => (
                            <option key={room.id} value={room.id}>
                                {room.ten}
                            </option>
                        ))}
                    </TruongChon>
                    <label className="form-check">
                        <input
                            className="form-check-input"
                            type="checkbox"
                            checked={form.data.dang_hoat_dong}
                            onChange={(e) => form.setData('dang_hoat_dong', e.target.checked)}
                        />
                        <span className="form-check-label">Mở phục vụ</span>
                    </label>
                    {form.errors.dang_hoat_dong && (
                        <p role="alert" className="text-danger">
                            {form.errors.dang_hoat_dong}
                        </p>
                    )}
                    {form.errors.cong_suat && (
                        <p role="alert" className="alert alert-danger">
                            {form.errors.cong_suat}
                        </p>
                    )}
                    <div className="form-actions">
                        <button className="btn btn-success">
                            {form.processing ? 'Đang lưu…' : 'Lưu phòng'}
                        </button>
                        <Link href="/quan-tri/phong">Danh sách phòng</Link>
                    </div>
                </fieldset>
            </form>
            {phong && (
                <section className="mt-5">
                    <div className="section-heading">
                        <h2 className="h5">Lịch bảo trì</h2>
                        <Link
                            className="btn btn-outline-success"
                            href={`/quan-tri/phong/${phong.id}/bao-tri/them`}
                        >
                            Thêm lịch bảo trì
                        </Link>
                    </div>
                    {baoTri.data.length === 0 ? (
                        <p role="status">Chưa có lịch bảo trì.</p>
                    ) : (
                        baoTri.data.map((job) => (
                            <article key={job.id} className="border rounded p-3 mb-3">
                                <p>
                                    {job.ngay_bat_dau} đến trước {job.ngay_ket_thuc}
                                </p>
                                <p className="text-break">{job.ghi_chu}</p>
                                <p>
                                    {
                                        {
                                            cho_thuc_hien: 'Chờ thực hiện',
                                            dang_thuc_hien: 'Đang thực hiện',
                                            da_hoan_tat: 'Đã hoàn tất',
                                            da_huy: 'Đã hủy',
                                        }[job.trang_thai]
                                    }
                                </p>
                                <Link href={`/quan-tri/phong/${phong.id}/bao-tri/${job.id}/sua`}>
                                    Chỉnh sửa, kết thúc sớm hoặc hủy
                                </Link>
                            </article>
                        ))
                    )}
                    <PhanTrang data={baoTri} />
                </section>
            )}
        </NhanVienLayout>
    );
}
