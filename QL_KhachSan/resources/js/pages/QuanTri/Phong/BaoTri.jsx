import { Link, useForm } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';
import TruongNhap from '../../../components/TruongNhap';
import { useXacNhan } from '../../../components/XacNhanThaoTac';

const labels = { cho_thuc_hien: 'Đã lên lịch', dang_thuc_hien: 'Đang bảo trì', da_hoan_tat: 'Đã hoàn tất', da_huy: 'Đã hủy' };

export default function BaoTri({ phong, congViec, baoHong, homNay, donAnhHuong = [] }) {
    const ask = useXacNhan();
    const progress = useForm({});
    const form = useForm({
        bao_hong_id: baoHong?.id ?? null,
        ngay_bat_dau: congViec?.ngay_bat_dau ?? homNay,
        ngay_ket_thuc: congViec?.ngay_ket_thuc ?? '',
        ghi_chu: congViec?.ghi_chu ?? baoHong?.noi_dung ?? '',
        trang_thai: congViec?.trang_thai ?? 'cho_thuc_hien',
    });
    const root = '/quan-tri/phong/' + phong.id;
    const closed = ['da_hoan_tat', 'da_huy'].includes(congViec?.trang_thai);
    const overdue = congViec && !closed && congViec.ngay_ket_thuc <= homNay;
    async function advance(status, label) {
        const message = status === 'da_hoan_tat'
            ? 'Xác nhận sửa chữa đã xong. Phòng sẽ được gỡ khóa bảo trì và chuyển sang cần dọn, kiểm tra trước khi nhận khách.'
            : status === 'da_huy' ? 'Hủy lịch đã lập. Báo hỏng liên quan vẫn cần được kiểm tra và xử lý.'
            : 'Xác nhận bắt đầu sửa chữa phòng này.';
        if (await ask(label + '?', message, label, status === 'da_huy')) {
            progress.transform(() => ({ trang_thai: status }));
            progress.post(root + '/bao-tri/' + congViec.id + '/tien-do', { preserveScroll: true });
        }
    }
    return <NhanVienLayout title={'Bảo trì phòng ' + phong.so_phong}
        description="Quản trị viên theo dõi sửa chữa. Lễ tân kiểm tra vệ sinh trước khi bàn giao lại phòng.">
        {congViec && <section className="mb-4">
            <p><strong>{labels[congViec.trang_thai]}</strong></p>
            {overdue && <p className="alert alert-warning">Quá hạn bảo trì dự kiến. Phòng tiếp tục bị khóa cho đến khi xác nhận hoàn tất.</p>}
            {congViec.thoi_diem_hoan_tat && <p>Đã ghi nhận thời điểm hoàn tất trong lịch sử xử lý.</p>}
            <div className="d-flex flex-wrap gap-2">
                {congViec.trang_thai === 'cho_thuc_hien' && <>
                    <button className="btn btn-success" disabled={progress.processing || congViec.ngay_bat_dau > homNay} onClick={() => advance('dang_thuc_hien', 'Bắt đầu bảo trì')}>Bắt đầu bảo trì</button>
                    <button className="btn btn-outline-danger" disabled={progress.processing} onClick={() => advance('da_huy', 'Hủy lịch bảo trì')}>Hủy lịch</button>
                </>}
                {congViec.trang_thai === 'dang_thuc_hien' && <button className="btn btn-success" disabled={progress.processing} onClick={() => advance('da_hoan_tat', 'Xác nhận hoàn tất bảo trì')}>Xác nhận hoàn tất bảo trì</button>}
            </div>
            {Object.values(progress.errors).map((error, i) => <p key={i} role="alert" className="text-danger mt-2">{error}</p>)}
        </section>}
        {donAnhHuong.length > 0 && !closed && <details className="alert alert-warning mb-4">
            <summary>Đơn đã xếp vào phòng này · kiểm tra trước khi lập hoặc sửa lịch</summary>
            {donAnhHuong.map((order, i) => <p key={i} className="mt-2 mb-0"><Link href={'/le-tan/don-dat-phong/' + order.id}>{order.ma}</Link> · {order.ngay_luu_tru}</p>)}
        </details>}
        <form noValidate onSubmit={e => {
            e.preventDefault();
            if (congViec) form.put(root + '/bao-tri/' + congViec.id);
            else form.post(root + '/bao-tri');
        }}>
            <fieldset disabled={closed || form.processing || progress.processing}>
                <TruongNhap name="ngay_bat_dau" label="Ngày bắt đầu" type="date" value={form.data.ngay_bat_dau} onChange={e => form.setData('ngay_bat_dau', e.target.value)} error={form.errors.ngay_bat_dau} />
                <TruongNhap name="ngay_ket_thuc" label="Ngày hoàn tất dự kiến" type="date" value={form.data.ngay_ket_thuc} onChange={e => form.setData('ngay_ket_thuc', e.target.value)} error={form.errors.ngay_ket_thuc} />
                <TruongNhap name="ghi_chu" label="Sự cố và ghi chú sửa chữa" value={form.data.ghi_chu} onChange={e => form.setData('ghi_chu', e.target.value)} error={form.errors.ghi_chu} />
                {Object.entries(form.errors).filter(([key]) => !['ngay_bat_dau', 'ngay_ket_thuc', 'ghi_chu'].includes(key)).map(([key, message]) => <p key={key} role="alert" className="text-danger">{message}</p>)}
                {!closed && <button className="btn btn-success" type="submit">{form.processing ? 'Đang lưu…' : congViec ? 'Lưu thay đổi lịch' : 'Lập lịch bảo trì'}</button>}
            </fieldset>
        </form>
        <Link href={root + '/sua'} className="d-inline-block mt-3">Về phòng</Link>
    </NhanVienLayout>;
}
