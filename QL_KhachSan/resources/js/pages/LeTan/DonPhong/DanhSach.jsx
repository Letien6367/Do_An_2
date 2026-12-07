import { Link, useForm, usePage } from '@inertiajs/react';
import NhanVienLayout from '../../../layouts/NhanVienLayout';

function DongViec({ item, nhanVien, quanTri }) {
    const assign = useForm({ nguoi_duoc_giao_id: item.nguoi_duoc_giao_id || '' });
    const progress = useForm({ trang_thai: 'dang_thuc_hien' });
    const currentUserId = usePage().props.auth?.user?.id;
    const open = ['cho_thuc_hien', 'dang_thuc_hien'].includes(item.trang_thai);
    return <tr><td>{item.so_phong}</td><td>{item.ghi_chu || 'Dọn phòng'}</td><td>{item.trang_thai}</td><td>{item.nguoi_duoc_giao || 'Chưa giao'}</td><td>
        {open && <div className="d-flex gap-2 flex-wrap">{quanTri && <form onSubmit={e => { e.preventDefault(); assign.post(`/le-tan/don-phong/${item.id}/giao`); }}>
            <select className="form-select form-select-sm" aria-label={`Nhân viên dọn phòng ${item.so_phong}`} value={assign.data.nguoi_duoc_giao_id} onChange={e => assign.setData('nguoi_duoc_giao_id', e.target.value)}><option value="">Chọn nhân viên</option>{nhanVien.map(u => <option key={u.id} value={u.id}>{u.ten}</option>)}</select>
            <button className="btn btn-outline-success btn-sm mt-1" disabled={assign.processing}>Giao việc</button>{assign.errors.nguoi_duoc_giao_id && <p role="alert" className="text-danger">{assign.errors.nguoi_duoc_giao_id}</p>}</form>}
            {item.nguoi_duoc_giao_id && (quanTri || Number(item.nguoi_duoc_giao_id) === Number(currentUserId)) && <form onSubmit={e => { e.preventDefault(); progress.post(`/le-tan/don-phong/${item.id}/trang-thai`); }}>
                <select className="form-select form-select-sm" aria-label={`Tiến độ phòng ${item.so_phong}`} value={progress.data.trang_thai} onChange={e => progress.setData('trang_thai', e.target.value)}><option value="dang_thuc_hien">Đang dọn</option><option value="da_hoan_tat">Hoàn tất</option></select>
                <button className="btn btn-success btn-sm mt-1" disabled={progress.processing}>Cập nhật</button>{progress.errors.viec && <p role="alert" className="text-danger">{progress.errors.viec}</p>}</form>}</div>}
    </td></tr>;
}

export default function DanhSach({ viec, nhanVien, phong, baoHong, quanTri }) {
    const incident = useForm({ phong_id: '', noi_dung: '' });
    return <NhanVienLayout title="Dọn phòng và báo hỏng" panel={false}>
        <section className="work-panel mb-4"><h2 className="h5">Việc dọn phòng</h2><div className="table-responsive"><table className="table"><thead><tr><th>Phòng</th><th>Ghi chú</th><th>Trạng thái</th><th>Phụ trách</th><th>Thao tác</th></tr></thead><tbody>
            {viec.data.map(item => <DongViec key={item.id} item={item} nhanVien={nhanVien} quanTri={quanTri} />)}</tbody></table></div>
            {viec.data.length === 0 && <p>Chưa có việc dọn.</p>}{viec.links?.filter(link => link.url).map((link, i) => <Link key={i} className="me-2" href={link.url} preserveScroll dangerouslySetInnerHTML={{ __html: link.label }} />)}
        </section><section className="work-panel mb-4"><h2 className="h5">Báo hỏng</h2><form onSubmit={e => { e.preventDefault(); incident.post('/le-tan/don-phong/bao-hong', { onSuccess: () => incident.reset() }); }}>
            <label className="form-label" htmlFor="incident-room">Phòng</label><select id="incident-room" className="form-select mb-2" value={incident.data.phong_id} onChange={e => incident.setData('phong_id', e.target.value)}><option value="">Chọn phòng</option>{phong.map(p => <option key={p.id} value={p.id}>{p.so_phong}</option>)}</select>
            <label className="form-label" htmlFor="incident-text">Nội dung sự cố</label><textarea id="incident-text" className="form-control mb-2" value={incident.data.noi_dung} onChange={e => incident.setData('noi_dung', e.target.value)} />
            {Object.values(incident.errors).map((error, i) => <p key={i} role="alert" className="text-danger">{error}</p>)}<button className="btn btn-outline-danger" disabled={incident.processing}>Gửi báo hỏng</button></form></section>
        {quanTri && <section className="work-panel"><h2 className="h5">Báo hỏng mới</h2>{baoHong.map(row => <p key={row.id}>Phòng #{row.phong_id}: {row.noi_dung} · {row.thoi_diem} · <Link href={`/quan-tri/phong/${row.phong_id}/bao-tri/them`}>Tạo lịch bảo trì</Link></p>)}</section>}
    </NhanVienLayout>;
}
