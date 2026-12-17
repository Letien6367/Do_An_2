import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import AnhPhong from '../../components/AnhPhong';
import Icon from '../../components/BieuTuongTrangChu';
import TimPhongTrangChu from '../../components/TimPhongTrangChu';
import DauTrang from '../../components/DauTrang';
import ChanTrang from '../../components/ChanTrang';
import TroLyKhachSan from '../../components/TroLyKhachSan';
import courtyard from '../../../images/courtyard.webp';
import deluxe from '../../../images/deluxe.webp';
import veranda from '../../../images/veranda.webp';
import '../../../css/trang-chu-mau.css';

const slides = [
    { src: courtyard, alt: 'Khoảng sân vườn', title: 'Một khoảng lặng', sub: 'giữa miền xanh.', text: 'Gác lại nhịp sống thường ngày. Tìm một căn phòng ấm, một góc vườn xanh và thời gian cho riêng mình.' },
    { src: deluxe, alt: 'Không gian nghỉ', title: 'Thức dậy chậm rãi', sub: 'trong nắng sớm.', text: 'Một khung cửa nhìn ra vườn, sắc gỗ trầm và chiếc giường êm cho những ngày thảnh thơi.' },
    { src: veranda, alt: 'Hiên nhà An Nhiên', title: 'Ngồi bên hiên nhà', sub: 'đón ngày sang.', text: 'Ánh sáng xuyên qua tán lá, bóng nắng trên mặt nước và một chỗ ngồi yên tĩnh bên hiên.' },
];

export default function TrangChu({ appName, loaiPhong = [] }) {
    const { errors } = usePage().props;
    const [index, setIndex] = useState(0);
    const [playing, setPlaying] = useState(() => !window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    const gallery = useRef(null);

    useEffect(() => {
        if (!playing) return;
        const timer = window.setTimeout(() => {
            if (!document.hidden) setIndex(current => (current + 1) % slides.length);
        }, 6000);
        return () => window.clearTimeout(timer);
    }, [index, playing]);

    useEffect(() => {
        const resumeWhenVisible = () => {
            if (!document.hidden && playing) setIndex(current => (current + 1) % slides.length);
        };
        document.addEventListener('visibilitychange', resumeWhenVisible);
        return () => document.removeEventListener('visibilitychange', resumeWhenVisible);
    }, [playing]);
    const slide = slides[index];
    return <div className="an-home">
        <Head title={appName}><meta name="description" content={'Khám phá phòng nghỉ tại ' + appName} /></Head>
        <DauTrang />
        <main><section className="hero" aria-labelledby="welcome-title">
            <img className="heroimg" src={slide.src} alt={slide.alt} fetchPriority="high" /><div className="hero-grad" />
            <div className="hero-inner"><div className="herocopy">
                <div className="hero-k"><span />KHÁCH SẠN AN NHIÊN</div>
                <h1 id="welcome-title">{slide.title}<br /><em>{slide.sub}</em></h1><p>{slide.text}</p>
                <a className="hero-link" href="#khong-gian"><Icon name="pic" size={17} />Khám phá không gian</a>
            </div><div className="slidecontrol"><span><b>0{index + 1}</b> / 03</span>
                <button type="button" className="circle" aria-label={playing ? "Dừng tự chuyển ảnh" : "Bật tự chuyển ảnh"} onClick={() => setPlaying(!playing)}>{playing ? "Ⅱ" : "▶"}</button><button type="button" className="circle" aria-label="Ảnh trước" onClick={() => setIndex((index + 2) % slides.length)}><Icon name="left" size={16} /></button>
                <button type="button" className="circle" aria-label="Ảnh tiếp theo" onClick={() => setIndex((index + 1) % slides.length)}><Icon name="right" size={16} /></button>
            </div></div>
        </section>
        <TimPhongTrangChu errors={errors} />
        <section className="wrap rooms-home" id="phong-nghi"><div className="sectiontitle">
            <div><div className="overline"><i />BỘ SƯU TẬP PHÒNG</div><h2>Không gian nghỉ dưỡng</h2></div>
            <Link className="room-cta room-cta-all" href="/phong"><Icon name="grid" size={17} />Xem tất cả phòng</Link>
        </div>{loaiPhong.length === 0 ? <p role="status">Hiện chưa có loại phòng mở bán.</p> :
            <div className="roomgrid">{loaiPhong.slice(0, 3).map(room => {
                const href = '/phong/' + room.id;
                return <article className="roomcard" key={room.id}>
                    <Link className="roompic" href={href}><AnhPhong src={room.danh_sach_anh?.[0] || (room.ten.toLowerCase() === 'deluxe' ? deluxe : undefined)} alt={room.ten} loading="lazy" /></Link>
                    <div className="roomcopy"><div className="roomline"><h3><Link className="roomname" href={href}>{room.ten}</Link></h3><span className="capacity"><Icon name="users" size={16} /> {room.so_khach_toi_da} khách</span></div>
                        <p>{room.tien_nghi?.join(' · ')}</p><div className="roomprice"><div><span className="price">{Number(room.gia_co_ban).toLocaleString('vi-VN')} ₫</span><small> / đêm</small></div>
                        <Link className="room-cta room-cta-detail" href={href} aria-label={'Xem chi tiết phòng ' + room.ten}><Icon name="key" size={17} />Xem chi tiết</Link>
                    </div></div>
                </article>;
            })}</div>}
        </section>
        <section id="khong-gian" className="story wrap"><img src={veranda} alt="Hàng hiên mở ra khoảng sân xanh" loading="lazy" /><div>
            <div className="overline"><i />TRẢI NGHIỆM AN NHIÊN</div><h2>Một chốn thân quen<br /><em>để trở về.</em></h2>
            <p>Dưới mái hiên, nhìn khoảng sân xanh thay màu theo từng giờ trong ngày. Những góc nhỏ ấy làm nên nhịp sống ở An Nhiên.</p>
            <button className="btn ghost" onClick={() => gallery.current.showModal()}>Ghé thăm không gian</button>
        </div></section></main>
        <ChanTrang />
        <TroLyKhachSan />
        <dialog ref={gallery} className="gallery-dialog" aria-label="Không gian An Nhiên"><div className="gallery-content">
            <button className="btn ghost gallery-close" onClick={() => gallery.current.close()}>Đóng ảnh</button>
            {slides.map(item => <figure key={item.src}><img src={item.src} alt={item.alt} loading="lazy" /><figcaption>{item.alt}</figcaption></figure>)}
        </div></dialog>
    </div>;
}
