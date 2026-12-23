import ONhap from '../../../components/ONhap';
import { Link, useForm, usePage } from '@inertiajs/react';
import { useXacNhan } from '../../../components/XacNhanThaoTac';
import NhanVienLayout from '../../../layouts/NhanVienLayout';

function DongViec({ item, nhanVien, quanTri }) {
    const ask = useXacNhan();
    const assign = useForm({ nguoi_duoc_giao_id: nhanVien.some(u => u.id === item.nguoi_duoc_giao_id) ? item.nguoi_duoc_giao_id : '' });
    const progress = useForm({});
    const next = item.trang_thai === 'cho_thuc_hien' ? 'dang_thuc_hien' : 'da_hoan_tat';
    const currentUserId = usePage().props.auth?.user?.id;
    const open = ['cho_thuc_hien', 'dang_thuc_hien'].includes(item.trang_thai);
    return <tr><td>{item.so_phong}</td><td>{item.ghi_chu || 'Dọn phòng'}</td><td>{{ cho_su_co: 'Chờ xử lý sự cố', cho_thuc_hien: 'Chờ dọn', dang_thuc_hien: 'Đang dọn', da_hoan_tat: 'Đã hoàn tất', da_huy: 'Đã hủy' }[item.cho_su_co && open ? 'cho_su_co' : item.trang_thai]}</td><td>{item.nguoi_duoc_giao || 'Chưa giao'}</td><td>
        {progress.errors.viec && <p role="alert" className="text-danger">{progress.errors.viec}</p>}{assign.errors.viec && <p role="alert" className="text-danger">{assign.errors.viec}</p>}{open && <div className="d-flex gap-2 flex-wrap">{quanTri && <form onSubmit={e => { e.preventDefault(); assign.post(`/le-tan/don-phong/${item.id}/giao`); }}>
            <select className="form-select form-select-sm" aria-label={`Nhân viên dọn phòng ${item.so_phong}`} value={assign.data.nguoi_duoc_giao_id} onChange={e => assign.setData('nguoi_duoc_giao_id', e.target.value)}><option value="">Chọn lễ tân</option>{nhanVien.map(u => <option key={u.id} value={u.id}>{u.ten}</option>)}</select>
            <button className="btn btn-outline-success btn-sm mt-1" disabled={assign.processing || !assign.data.nguoi_duoc_giao_id}>Giao việc</button>{assign.errors.nguoi_duoc_giao_id && <p role="alert" className="text-danger">{assign.errors.nguoi_duoc_giao_id}</p>}</form>}
            {!item.nguoi_duoc_giao_id && !quanTri && <button className="btn btn-outline-success btn-sm" disabled={progress.processing} onClick={() => progress.post(`/le-tan/don-phong/${item.id}/tiep-nhan`)}>Tiếp nhận theo dõi</button>}
            {item.nguoi_duoc_giao_id && (quanTri || Number(item.nguoi_duoc_giao_id) === Number(currentUserId)) && <form onSubmit={async e => { e.preventDefault(); if (next === 'da_hoan_tat' && !await ask('Xác nhận phòng sạch?', `Đã kiểm tra vệ sinh phòng ${item.so_phong} và sẵn sàng bàn giao khách.`, 'Xác nhận phòng sạch')) return; progress.transform(() => ({ trang_thai: next })); progress.post(`/le-tan/don-phong/${item.id}/trang-thai`); }}>
                <button className="btn btn-success btn-sm mt-1" disabled={progress.processing || item.cho_su_co}>{next === 'dang_thuc_hien' ? 'Bắt đầu theo dõi dọn' : 'Xác nhận phòng sạch'}</button>{progress.errors.viec && <p role="alert" className="text-danger">{progress.errors.viec}</p>}</form>}</div>}
    </td></tr>;
}

function XuLySuCo({ id }) {
    const form = useForm({ ket_qua: '' });
    const ask = useXacNhan();
    return <form className="mt-2" onSubmit={async e => {
        e.preventDefault();
        if (await ask('Xác nhận đã xử lý sự cố?', 'Ghi nhận kết quả kiểm tra và khắc phục. Phòng cần được kiểm tra vệ sinh trước khi bàn giao.', 'Xác nhận đã xử lý')) {
            form.post(`/quan-tri/bao-hong/${id}/xu-ly`, { preserveScroll: true });
        }
    }}><label htmlFor={`ket-qua-${id}`} className="form-label">Kết quả xử lý sự cố nhẹ hoặc lịch đã hủy</label>
        <ONhap label="Kết quả xử lý sự cố" error={form.errors.ket_qua} id={`ket-qua-${id}`} required minLength={5} maxLength={2000} className="form-control mb-2" value={form.data.ket_qua} onChange={e => form.setData('ket_qua', e.target.value)} />
        <button className="btn btn-outline-success btn-sm" disabled={form.processing}>Ghi nhận đã xử lý</button>
    </form>;
}

export default function DanhSach({ viec, nhanVien, phong, baoHong, quanTri }) {
    const incident = useForm({ phong_id: '', noi_dung: '', muc_do: 'anh_huong' });
    return <NhanVienLayout title="Dọn phòng và báo hỏng" panel={false}>
        <section className="work-panel mb-4"><h2 className="h5">Việc dọn phòng</h2><div className="table-responsive"><table className="table"><thead><tr><th>Phòng</th><th>Ghi chú</th><th>Trạng thái</th><th>Lễ tân theo dõi</th><th>Thao tác</th></tr></thead><tbody>
            {viec.data.map(item => <DongViec key={item.id} item={item} nhanVien={nhanVien} quanTri={quanTri} />)}</tbody></table></div>
            {viec.data.length === 0 && <p>Chưa có việc dọn.</p>}{viec.links?.filter(link => link.url).map((link, i) => <Link key={i} className="me-2" href={link.url} preserveScroll dangerouslySetInnerHTML={{ __html: link.label }} />)}
        </section><section className="work-panel mb-4"><h2 className="h5">Báo hỏng</h2><form onSubmit={e => { e.preventDefault(); incident.post('/le-tan/don-phong/bao-hong', { onSuccess: () => incident.reset() }); }}>
            <label className="form-label" htmlFor="incident-room">Phòng</label><select id="incident-room" className="form-select mb-2" value={incident.data.phong_id} onChange={e => incident.setData('phong_id', e.target.value)}><option value="">Chọn phòng</option>{phong.map(p => <option key={p.id} value={p.id}>{p.so_phong}</option>)}</select>
            <label className="form-label" htmlFor="incident-level">Mức độ ảnh hưởng</label><select id="incident-level" className="form-select mb-2" value={incident.data.muc_do} onChange={e => incident.setData('muc_do', e.target.value)}><option value="anh_huong">Ảnh hưởng sử dụng · cần xử lý trước khi bàn giao</option><option value="nhe">Nhẹ · phòng vẫn sử dụng được</option></select>
            <label className="form-label" htmlFor="incident-text">Nội dung sự cố</label><textarea id="incident-text" className="form-control mb-2" value={incident.data.noi_dung} onChange={e => incident.setData('noi_dung', e.target.value)} />
            {Object.values(incident.errors).map((error, i) => <p key={i} role="alert" className="text-danger">{error}</p>)}<button className="btn btn-outline-danger" disabled={incident.processing}>Gửi báo hỏng</button></form></section>
        <section className="work-panel"><h2 className="h5">{quanTri ? 'Báo hỏng gần đây' : 'Báo hỏng của tôi'}</h2>
            {baoHong.length === 0 && <p>Chưa có báo hỏng.</p>}
            {baoHong.map(row => <div key={row.id} className="border-bottom py-3"><strong>Phòng {row.so_phong}</strong> · {row.noi_dung} · {row.thoi_diem} · {row.da_xu_ly ? <span>Đã xử lý · {row.ket_qua}</span> : row.lich_id
                ? <>{({ cho_thuc_hien: 'Đã lên lịch bảo trì', dang_thuc_hien: 'Đang bảo trì', da_hoan_tat: 'Đã hoàn tất bảo trì', da_huy: 'Lịch bảo trì đã hủy' })[row.trang_thai_bao_tri] || 'Đã lên lịch bảo trì'} {quanTri && <Link href={`/quan-tri/phong/${row.phong_id}/bao-tri/${row.lich_id}/sua`}>Xem lịch</Link>}</>
                : quanTri ? <Link href={`/quan-tri/phong/${row.phong_id}/bao-tri/them?bao_hong_id=${row.id}`}>Tạo lịch bảo trì</Link> : 'Chờ quản trị viên tiếp nhận'}{quanTri && !row.da_xu_ly && (!row.lich_id || row.trang_thai_bao_tri === 'da_huy') && <XuLySuCo id={row.id} />}</div>)}
        </section>
    </NhanVienLayout>;
}
