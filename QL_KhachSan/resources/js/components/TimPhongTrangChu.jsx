import ONhap from './ONhap';
import { useRef, useState } from 'react';
import Icon from './BieuTuongTrangChu';

function nextDay(iso) {
    const day = new Date(iso + 'T12:00:00Z');
    day.setUTCDate(day.getUTCDate() + 1);
    return day.toISOString().slice(0, 10);
}

function DateField({ label, name, value, min, onChange }) {
    return <label className="searchfield datefield">
        <Icon name="calendar" size={21} />
        <span>
            <small>{label}</small>
            <strong>{value ? value.split('-').reverse().join('/') : 'Chọn ngày'}</strong>
            <ONhap label={`Ngày ${label.toLowerCase()}`} type="date" aria-label={label} name={name} value={value} min={min} required
                onClick={e => e.currentTarget.showPicker?.()} onChange={e => onChange(e.target.value)} />
        </span>
        <Icon name="chevron" size={15} />
    </label>;
}

export default function TimPhongTrangChu({ errors }) {
    const today = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
    const [arrival, setArrival] = useState(() => nextDay(today));
    const [departure, setDeparture] = useState(() => nextDay(nextDay(today)));
    const [rooms, setRooms] = useState(1);
    const [guests, setGuests] = useState(2);
    const picker = useRef(null);
    function updateArrival(value) {
        setArrival(value);
        if (value && departure <= value) setDeparture(nextDay(value));
    }
    return <div className="wrap homebar"><form id="tim-phong" tabIndex={-1} className="searchbar" method="get" action="/phong" aria-label="Tìm phòng theo ngày">
        <div className="searchparts">
            <DateField label="Nhận phòng" name="ngay_nhan" value={arrival} min={today} onChange={updateArrival} />
            <DateField label="Trả phòng" name="ngay_tra" value={departure} min={nextDay(arrival || today)} onChange={setDeparture} />
            <details className="guestpicker" ref={picker} onBlur={e => { if (!e.currentTarget.contains(e.relatedTarget)) picker.current.open = false; }}
                onKeyDown={e => { if (e.key === 'Escape') { picker.current.open = false; picker.current.querySelector('summary').focus(); } }}>
                <summary className="searchfield"><Icon name="users" size={22} /><span><small>Khách &amp; phòng</small><strong>{rooms * guests} khách, {rooms} phòng</strong></span><Icon name="chevron" size={15} /></summary>
                <div className="popover">
                    {[[rooms, setRooms, 20, 'Số phòng'], [guests, setGuests, 100, 'Khách mỗi phòng']].map(([count, setCount, max, label]) =>
                        <div className="steprow" key={label}><span>{label}</span><div>
                            <button type="button" className="step" aria-label={'Giảm ' + label} disabled={count <= 1} onClick={() => setCount(count - 1)}>−</button>
                            <b>{count}</b>
                            <button type="button" className="step" aria-label={'Tăng ' + label} disabled={count >= max} onClick={() => setCount(count + 1)}>+</button>
                        </div></div>)}
                    <button className="btn primary small" type="button" onClick={() => { picker.current.open = false; picker.current.querySelector('summary').focus(); }}>Xong</button>
                </div>
            </details>
        </div>
        <input type="hidden" name="so_phong" value={rooms} /><input type="hidden" name="so_khach" value={guests} />
        <button className="btn primary"><Icon name="search" /> Tìm phòng</button>
    </form>{Object.values(errors || {}).map((message, i) => <p className="alert alert-danger" role="alert" key={i}>{message}</p>)}</div>;
}
