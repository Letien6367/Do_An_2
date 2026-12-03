import { Head, Link, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import DauTrang from '../../components/DauTrang';
import ChanTrang from '../../components/ChanTrang';
import AnhPhong from '../../components/AnhPhong';
import roomImage from '../../../images/phong-nghi.jpg';
import gardenImage from '../../../images/san-vuon.jpg';

const photos = [
    { src: roomImage, title: 'Ấm áp trong từng góc nhỏ', alt: 'Phòng ngủ với nội thất gỗ và ánh sáng tự nhiên' },
    { src: gardenImage, title: 'Bình yên giữa màu xanh', alt: 'Sân vườn với cây xanh, hồ nước và ghế thư giãn' },
];

export default function TrangChu({ appName, loaiPhong = [] }) {
    const { auth, quyen } = usePage().props;
    const [photo, setPhoto] = useState(photos[0]);
    const gallery = useRef(null);
    const destination = auth.user ? (quyen.xemHoSo ? '/ho-so' : quyen.quanTri ? '/quan-tri' : '/le-tan') : '/dang-ky';
    return (
        <>
            <Head title={appName}><meta name="description" content={`Khám phá không gian nghỉ ngơi tại ${appName}.`} /></Head>
            <DauTrang />
            <main>
                <section className="home-hero" aria-labelledby="welcome-title">
                    <img src={roomImage} alt="Phòng nghỉ với cửa sổ nhìn ra cây xanh" width="1640" height="1093" fetchPriority="high" />
                    <div className="hero-copy">
                        <h1 id="welcome-title">Một khoảng lặng<br /><em>cho kỳ nghỉ của bạn.</em></h1>
                        <p>Tạm gác nhịp sống thường ngày. Tìm về một không gian ấm áp, nơi bạn có thể chậm lại và tận hưởng.</p>
                        <a href="#phong-nghi" className="btn btn-light">Khám phá phòng nghỉ</a>
                    </div>
                </section>
                <section id="phong-nghi" className="home-rooms" aria-labelledby="rooms-title">
                    <div className="section-heading">
                        <div><p className="text-uppercase small text-secondary mb-2">Nghỉ ngơi tại An Nhiên</p>
                            <h2 id="rooms-title">Không gian dành cho bạn</h2></div>
                        <Link href="/phong" className="btn btn-outline-success">Xem tất cả & tìm phòng</Link>
                    </div>
                    <p className="text-secondary mb-4">Chọn loại phòng bạn yêu thích. Giá cơ bản mỗi đêm, giá kỳ nghỉ và ưu đãi được tính khi chọn ngày.</p>
                    {loaiPhong.length === 0 ? <p className="work-panel" role="status">Hiện chưa có loại phòng mở bán.</p> :
                        <div className="row g-4">
                            {loaiPhong.map(room => <article className="col-md-6 col-xl-4" key={room.id}>
                                <div className="card home-room-card h-100 border-0 shadow-sm">
                                    <AnhPhong src={room.danh_sach_anh?.[0]} alt={room.ten} className="catalog-photo" loading="lazy" />
                                    <div className="card-body p-4 d-flex flex-column">
                                        <h3 className="h4">{room.ten}</h3>
                                        <p className="mb-2">Tối đa {room.so_khach_toi_da} khách / phòng</p>
                                        <p className="small text-secondary">{room.tien_nghi?.slice(0, 4).join(' · ') || 'Tiện nghi đang cập nhật'}</p>
                                        <p className="mt-auto"><strong className="fs-5">{Number(room.gia_co_ban).toLocaleString('vi-VN')} ₫</strong> / đêm</p>
                                        <Link href={`/phong/${room.id}`} className="btn btn-outline-success" aria-label={`Xem chi tiết phòng ${room.ten}`}>Xem chi tiết</Link>
                                    </div>
                                </div>
                            </article>)}
                        </div>}
                </section>
                <section id="khong-gian" className="home-space" aria-labelledby="space-title">
                    <div className="space-heading">
                        <h2 id="space-title">Cảm giác thân quen.<br /><em>Một nơi để trở về.</em></h2>
                        <p>Ánh sáng dịu qua khung cửa, sắc gỗ ấm và một góc xanh yên tĩnh. Những điều giản dị tạo nên cảm hứng cho không gian An Nhiên.</p>
                    </div>
                    <div className="space-gallery">
                        {photos.map(item => <button key={item.src} className="space-photo" onClick={() => { setPhoto(item); gallery.current.showModal(); }}
                            aria-label={'Xem ảnh ' + item.title.toLowerCase()}>
                            <img src={item.src} alt={item.alt} width="1536" height="1024" loading="lazy" />
                            <span>{item.title}<small>Xem ảnh</small></span>
                        </button>)}
                    </div>
                </section>
                <section className="home-invitation">
                    <div><h2>Hẹn gặp bạn<br /><em>tại An Nhiên.</em></h2>
                        <p>Tạo tài khoản để quản lý thông tin cá nhân cho những kỳ nghỉ sắp tới.</p></div>
                    <Link href={destination} className="btn btn-light">{auth.user ? (quyen.xemHoSo ? 'Hồ sơ của tôi' : 'Khu vực làm việc') : 'Tạo tài khoản'}</Link>
                </section>
            </main>
            <ChanTrang />
            <dialog ref={gallery} className="gallery-dialog" aria-labelledby="gallery-title" onClick={e => { if (e.target === e.currentTarget) gallery.current.close(); }}>
                <div className="gallery-content">
                    <button type="button" className="btn btn-light gallery-close" onClick={() => gallery.current.close()}>Đóng ảnh</button>
                    <img src={photo.src} alt={photo.alt} />
                    <h2 id="gallery-title" className="h5">{photo.title}</h2>
                </div>
            </dialog>
        </>
    );
}
