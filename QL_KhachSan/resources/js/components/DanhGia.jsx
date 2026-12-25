import { useState } from 'react';
import Icon from './BieuTuongTrangChu';
import '../../css/danh-gia.css';

const scores = [1, 2, 3, 4, 5];
const captions = ['Chọn số sao', 'Rất không hài lòng', 'Không hài lòng', 'Bình thường', 'Hài lòng', 'Rất hài lòng'];
const hotelTime = new Intl.DateTimeFormat('vi-VN', {
    timeZone: 'Asia/Ho_Chi_Minh', day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
});

export function SoSao({ value }) {
    return <span className="review-stars" role="img" aria-label={`${value} trên 5 sao`}>
        {scores.map(score => <span key={score} className={score <= value ? 'star-filled' : ''}>
            <Icon name="star" size={20} />
        </span>)}
    </span>;
}

export function ChonSao({ value, onChange, error }) {
    const [preview, setPreview] = useState(null);
    const active = preview ?? value;

    return <fieldset className="mb-3" aria-describedby={error ? 'loi-so-sao' : undefined}>
        <legend className="visually-hidden">Số sao</legend>
        <div className="d-flex flex-wrap align-items-center gap-2">
            <div className="review-stars star-picker" onPointerLeave={() => setPreview(null)}
                onKeyDown={() => setPreview(null)}>
                {scores.map(score => <label key={score} className={score <= active ? 'star-filled' : ''}
                    onPointerEnter={e => { if (e.pointerType === 'mouse') setPreview(score); }}>
                    <input className="visually-hidden" type="radio" name="so_sao" value={score}
                        aria-label={`${score} sao`} checked={value === score}
                        onChange={() => onChange(score)} />
                    <Icon name="star" size={36} />
                </label>)}
            </div>
            <span className="fw-semibold small text-body-secondary">{captions[active]}</span>
        </div>
        {error && <span id="loi-so-sao" className="invalid-feedback d-block" role="alert">{error}</span>}
    </fieldset>;
}

export default function DanhGia({ item, author = item.ten_nguoi_danh_gia }) {
    const name = author?.trim() || 'Khách lưu trú';
    const initials = name.split(/\s+/).filter((_, i, words) => i === 0 || i === words.length - 1)
        .map(word => Array.from(word)[0]).join('').toUpperCase();
    const date = item.thoi_diem_danh_gia?.replace(' ', 'T');

    return <article className="guest-review">
        <div className="review-avatar" aria-hidden="true">{initials}</div>
        <div>
            <strong>{name}</strong>
            <div className="d-flex flex-wrap align-items-center gap-2 mt-1">
                <SoSao value={item.so_sao} />
                {date && <time className="small text-body-secondary" dateTime={date + 'Z'}>
                    {hotelTime.format(new Date(date + 'Z'))}
                </time>}
            </div>
        </div>
        <div className="review-content">
            <p className="mb-0">{item.binh_luan || 'Khách không để lại bình luận.'}</p>
            {item.noi_dung_phan_hoi && <div className="review-reply mt-3 ps-3 small">
                <strong>Phản hồi từ khách sạn</strong>
                <p className="mb-0">{item.noi_dung_phan_hoi}</p>
            </div>}
        </div>
    </article>;
}
