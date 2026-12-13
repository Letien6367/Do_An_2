import { Link, usePage } from '@inertiajs/react';
import logo from '../../images/an-nhien-logo.webp';
import '../../css/trang-chu-mau.css';

export default function ChanTrang() {
    const { appName } = usePage().props;
    return <div className="an-home"><footer className="guestfoot">
        <div><Link className="brand brand-stacked" href="/"><img src={logo} alt={appName} /></Link><span className="footsub">Một khoảng lặng cho kỳ nghỉ của bạn.</span></div>
        <address className="hotel-contact">
            <strong>Liên hệ khách sạn</strong>
            <a href="mailto:letienminh304@gmail.com">Email · letienminh304@gmail.com</a>
            <a href="tel:0328343771">Điện thoại · 0328343771</a>
            <a href="https://www.facebook.com/anan.ngyuen.79" target="_blank" rel="noopener noreferrer">Facebook · An Nhiên</a>
            <a href="https://zalo.me/0328343771" target="_blank" rel="noopener noreferrer">Zalo · 0328343771</a>
        </address>
    </footer></div>;
}
