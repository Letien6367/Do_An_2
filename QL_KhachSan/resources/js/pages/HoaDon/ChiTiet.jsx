import { Head, Link, usePage } from '@inertiajs/react';
import { tien } from '../../components/TomTatBaoGia';
import DoiCheDoMau from '../../components/DoiCheDoMau';
import Icon from '../../components/BieuTuongTrangChu';
import logo from '../../../images/an-nhien-brand.webp';
import '../../../css/hoa-don.css';

const gioVietNam = new Intl.DateTimeFormat('vi-VN', {
    timeZone: 'Asia/Ho_Chi_Minh', day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
});

function HangMuc({ loai, mo_ta: moTa }) {
    // Các số sau dấu # do QuyetToanHoaDon ghi là ID nội bộ, không phải số phòng.
    let ten = moTa;
    let ghiChu;
    if (loai === 'tien_phong') {
        const dem = moTa.match(/^(.+) #\d+ · (\d{4})-(\d{2})-(\d{2})$/);
        if (dem) ten = dem[1];
        ghiChu = dem ? `Tiền phòng · Đêm ${dem[4]}/${dem[3]}/${dem[2]}` : 'Tiền phòng';
    } else if (loai === 'dich_vu') {
        ten = moTa.replace(/ #\d+$/, '');
        ghiChu = 'Dịch vụ';
    } else if (loai === 'phi_huy') {
        ten = moTa.replace(/ · sự kiện #\d+$/, '');
    }
    return <><strong>{ten}</strong>{ghiChu && <small>{ghiChu}</small>}</>;
}

function BangKe({ dong }) {
    return <table className="invoice-lines" aria-label="Chi tiết tiền phòng, dịch vụ và phí">
        <thead><tr>
            <th scope="col">Hạng mục</th>
            <th scope="col">Số lượng</th>
            <th scope="col">Đơn giá</th>
            <th scope="col">Giảm giá</th>
            <th scope="col">Thành tiền</th>
        </tr></thead>
        <tbody>
            {dong.map(row => <tr key={row.id}>
                <th scope="row"><HangMuc {...row} /></th>
                <td data-label="Số lượng">{row.so_luong}</td>
                <td data-label="Đơn giá">{tien(row.don_gia)}</td>
                <td data-label="Giảm giá">{Number(row.tien_giam) ? tien(row.tien_giam) : '—'}</td>
                <td data-label="Thành tiền">{tien(row.so_luong * row.don_gia - row.tien_giam)}</td>
            </tr>)}
            {!dong.length && <tr><td className="invoice-empty" colSpan={5}>Không phát sinh chi phí.</td></tr>}
        </tbody>
    </table>;
}

function ThanhToan({ tong, daThu, conLucLap, soDu }) {
    return <dl className="invoice-summary">
        <div><dt>Tổng cộng</dt><dd>{tien(tong)}</dd></div>
        <div><dt>Đã thu ròng khi lập</dt><dd>{tien(daThu)}</dd></div>
        <div><dt>{conLucLap < 0 ? 'Cần hoàn khi lập' : 'Còn thu khi lập'}</dt><dd>{tien(Math.abs(conLucLap))}</dd></div>
        {soDu !== conLucLap && <div><dt>Đã thu ròng hiện tại</dt><dd>{tien(tong - soDu)}</dd></div>}
        <div className="invoice-balance">
            <dt>{soDu < 0 ? 'Cần hoàn hiện tại' : soDu > 0 ? 'Còn phải thu hiện tại' : 'Thanh toán'}</dt>
            <dd>{soDu ? tien(Math.abs(soDu)) : tong ? 'Đã thanh toán đủ' : 'Không phát sinh'}</dd>
        </div>
    </dl>;
}

export default function ChiTiet({ hoaDon, dong, maDon, tong, conLucLap, soDuHienTai, laNhanVien }) {
    const { appName, hotline } = usePage().props;
    const lapLuc = hoaDon.thoi_diem_lap.replace(' ', 'T') + 'Z';
    return <main className="invoice-page">
        <Head title={`Hóa đơn ${hoaDon.so_hoa_don}`} />
        <nav className="invoice-tools d-print-none" aria-label="Thao tác hóa đơn">
            <Link href={laNhanVien ? `/le-tan/don-dat-phong/${hoaDon.phieu_dat_phong_id}` : `/dat-phong/${maDon}`}>
                <Icon name="left" /> Về đơn
            </Link>
            <DoiCheDoMau />
            <button type="button" className="btn btn-success" onClick={() => window.print()}>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinejoin="round" aria-hidden="true">
                    <path d="M6 8V3h12v5M6 17H2V8h20v9h-4M6 14h12v7H6zM17 11h2"/>
                </svg>
                In hóa đơn
            </button>
        </nav>
        <article className="invoice-sheet">
            <header className="invoice-heading">
                <img src={logo} alt={appName} />
                <div><h1>Hóa đơn</h1><strong>{hoaDon.so_hoa_don}</strong></div>
            </header>
            <dl className="invoice-meta">
                <div><dt>Người nhận</dt><dd>{hoaDon.ten_nguoi_nhan}</dd></div>
                <div><dt>Ngày lập</dt><dd><time dateTime={lapLuc}>{gioVietNam.format(new Date(lapLuc))}</time></dd></div>
                <div><dt>Mã đặt phòng</dt><dd>{maDon}</dd></div>
            </dl>
            <BangKe dong={dong} />
            <div className="invoice-end">
                <ThanhToan tong={tong} daThu={hoaDon.tien_da_thu_khi_lap} conLucLap={conLucLap} soDu={soDuHienTai} />
                <footer>
                    <p>Cảm ơn Quý khách đã lựa chọn An Nhiên.</p>
                    {hotline && <span>Liên hệ lễ tân · {hotline}</span>}
                </footer>
            </div>
        </article>
    </main>;
}
