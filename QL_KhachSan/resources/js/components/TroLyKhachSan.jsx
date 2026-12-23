import ONhap from './ONhap';
import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import axios from 'axios';
import AnhPhong from './AnhPhong';
import Icon from './BieuTuongTrangChu';
import useKichThuocTroLy from './useKichThuocTroLy';
import veranda from '../../images/veranda.webp';
import '../../css/tro-ly-khach-san.css';

const money = value => Number(value).toLocaleString('vi-VN') + ' ₫';
const shortcuts = { dich_vu: 'Dịch vụ khách sạn', policy: 'Chính sách lưu trú', doi_huy: 'Đổi hoặc hủy đơn', search: 'Tìm phòng' };
const shortcutIcons = { dich_vu: 'cup', policy: 'document', doi_huy: 'calendar', search: 'bed' };
const blank = { start: '', end: '', guests: '', budget: '', rooms: '', coupon: '' };
const checkRooms = 'Kiểm tra phòng trống';

function restoreExchange({ question, action, submitted, reply }) {
    const label = question ?? (submitted ? checkRooms : shortcuts[action] ?? 'Tư vấn khách sạn');
    return [{ question: label }, reply];
}

export default function TroLyKhachSan() {
    const owner = usePage().props.auth?.user?.id || 'guest';
    return <Chat key={owner} />;
}

function Chat() {
    const { hotline, coHoiThoai } = usePage().props;
    const [historyState, setHistoryState] = useState('pending');
    const [open, setOpen] = useState(false);
    const { panel, limits, step, grip } = useKichThuocTroLy(open);
    const [messages, setMessages] = useState([]);
    const [draft, setDraft] = useState('');
    const [busy, setBusy] = useState(false);
    const [showForm, setShowForm] = useState(false);
    const [criteria, setCriteria] = useState(blank);
    const suggestedBudget = messages.at(-1)?.suggestedBudget;
    const budget = criteria.nightly_budget != null ? ['nightly_budget', 'Ngân sách mỗi đêm (₫)', 'number'] :
        ['budget', 'Ngân sách cả kỳ (₫)', 'number'];
    const fields = [
        ['start', 'Ngày nhận', 'date'], ['end', 'Ngày trả', 'date'],
        ['guests', 'Tổng số khách', 'number'], ['rooms', 'Số phòng (tùy chọn)', 'number'],
        budget, ['coupon', 'Mã ưu đãi', 'text'],
    ];
    if (criteria.type != null) fields.push(['type', 'Loại phòng', 'text']);
    if (criteria.amenity != null) fields.push(['amenity', 'Tiện nghi', 'text']);
    const body = useRef(null);
    const input = useRef(null);
    const toggle = useRef(null);
    const closeButton = useRef(null);
    useEffect(() => {
        // Khi trình duyệt phục hồi trang cũ, phiên có thể đã đổi tài khoản hoặc xóa hội thoại.
        function onPageShow(event) {
            if (!event.persisted) return;
            setHistoryState('pending');
            setMessages([]);
            setCriteria(blank);
            setShowForm(false);
            setDraft('');
        }
        window.addEventListener('pageshow', onPageShow);
        return () => window.removeEventListener('pageshow', onPageShow);
    }, []);
    useEffect(() => {
        if (!open || historyState !== 'pending') return;
        const controller = new AbortController();
        axios.get('/tu-van/lich-su', {
            signal: controller.signal, timeout: 35000,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(({ data }) => {
                if (controller.signal.aborted) return;
                setMessages(data.exchanges.flatMap(restoreExchange));
                setCriteria({ ...blank, ...data.criteria });
                setShowForm(Boolean(data.exchanges.at(-1)?.reply.form));
                setHistoryState('ready');
            })
            .catch(() => {
                if (!controller.signal.aborted) setHistoryState('failed');
            });
        return () => controller.abort();
    }, [open, historyState]);
    useEffect(() => {
        if (open) (window.matchMedia('(pointer: coarse)').matches ? closeButton : input).current?.focus();
    }, [open]);
    useEffect(() => {
        const panel = body.current;
        if (!panel || !messages.length) return;
        const question = panel.querySelector('[role="log"] > .assistant-question:last-of-type');
        if (!busy && (!showForm || suggestedBudget) && question) {
            panel.scrollTop += question.getBoundingClientRect().top - panel.getBoundingClientRect().top - 12;
            // Giữ trọn thẻ và liên kết xem phòng nếu câu trả lời vừa khung.
            if (messages.at(-1)?.cards?.length === 1 && question.nextElementSibling?.offsetHeight <= panel.clientHeight) {
                panel.scrollTop = panel.scrollHeight;
            }
        } else {
            panel.scrollTop = panel.scrollHeight;
        }
    }, [open, messages, busy, showForm, suggestedBudget]);

    function close() { setOpen(false); requestAnimationFrame(() => toggle.current?.focus()); }
    function updateCriteria(key, value) {
        setCriteria(current => {
            const next = { ...current, [key]: value };
            if (key === 'start' && current.nights) {
                const date = new Date(value + 'T00:00:00Z');
                if (Number.isFinite(date.getTime())) {
                    date.setUTCDate(date.getUTCDate() + Number(current.nights));
                    next.end = date.toISOString().slice(0, 10);
                }
            }
            if (key === 'end') delete next.nights;
            return next;
        });
    }
    async function send(payload, question) {
        if (busy || historyState !== 'ready') return;
        setBusy(true);
        setDraft('');
        if (question) setMessages(current => [...current.slice(-38), { question }]);
        try {
            const { data } = await axios.post('/tu-van', payload, { timeout: 32000, headers: { Accept: 'application/json' } });
            if (payload.action === 'reset') {
                setMessages([]);
                setCriteria(blank);
                setShowForm(false);
            } else {
                setMessages(current => [...current, data]);
                setShowForm(Boolean(data.form));
                if (data.criteria) setCriteria({ ...blank, ...data.criteria });
            }
        } catch (error) {
            const status = error.response?.status;
            setMessages(current => [...current, { text: status === 429 ? 'Anh/chị chờ một phút rồi gửi tiếp nhé.' :
                status === 419 ? 'Phiên đã hết hạn. Anh/chị tải lại trang để nhắn tiếp nhé.' : 'Kết nối bị gián đoạn. Anh/chị thử gửi lại sau ít phút nhé.', contact: true }]);
        } finally { setBusy(false); }
    }
    const suggestions = <div className="assistant-actions">{Object.entries(shortcuts).map(([action, label]) =>
        <button type="button" key={action} disabled={busy} onClick={() => send({ action }, label)}>
            <Icon name={shortcutIcons[action]} size={18} /><span>{label}</span>
        </button>)}</div>;
    return <aside className="hotel-assistant" aria-label="Hỗ trợ khách hàng" onKeyDown={e => { if (e.key === 'Escape' && open) close(); }}>
        {open && <section className="assistant-panel" aria-label="Trợ lý An Nhiên" ref={panel}>
            <span className="assistant-grip assistant-grip-width" title="Kéo để đổi chiều rộng" aria-hidden="true" {...grip('width')} />
            <span className="assistant-grip assistant-grip-height" title="Kéo để đổi chiều cao" aria-hidden="true" {...grip('height')} />
            <span className="assistant-grip assistant-grip-corner" title="Kéo để đổi kích thước khung chat" aria-hidden="true" {...grip('both')}>
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round">
                    <path d="M3 10 10 3M3 16 16 3" />
                </svg>
            </span>
            <header className="assistant-header"><div><strong>Trợ lý An Nhiên</strong><small>Chăm sóc khách hàng · AI</small></div>
                <div className="assistant-tools">{messages.length > 0 && <button title="Bắt đầu lại" aria-label="Bắt đầu lại" disabled={busy} onClick={() => send({ action: 'reset' })}><Icon name="reset" /></button>}
                <button type="button" title="Thu nhỏ khung chat" aria-label="Thu nhỏ khung chat" aria-disabled={limits.min} onClick={() => !limits.min && step(-1)}><Icon name="minus" /></button>
                <button type="button" title="Phóng to khung chat" aria-label="Phóng to khung chat" aria-disabled={limits.max} onClick={() => !limits.max && step(1)}><Icon name="plus" /></button>
                <button ref={closeButton} type="button" aria-label="Đóng trợ lý" onClick={close}><Icon name="close" /></button></div></header>
            <div ref={body} className="assistant-body">
                {historyState === 'pending' ? <p role="status">{coHoiThoai ? 'Đang tải cuộc trò chuyện…' : 'Đang mở trợ lý…'}</p>
                    : historyState === 'failed' ? <div className="assistant-resume" role="alert">
                        <span>Chưa tải được cuộc trò chuyện.</span>
                        <button type="button" onClick={() => setHistoryState('pending')}>Thử lại</button>
                    </div> : !messages.length ? <div className="assistant-welcome">
                    <div className="assistant-cover"><img src={veranda} alt="" /><h2>An Nhiên có thể<br />giúp gì cho bạn?</h2></div>
                    {suggestions}
                </div> : <details className="assistant-topics"><summary>Chủ đề gợi ý</summary>{suggestions}</details>}
                <div role="log" aria-live="polite">{messages.map((m, i) => m.question ? <p key={i} className="assistant-question">{m.question}</p> :
                    <div key={i} className="assistant-message"><div>{m.text}</div>
                        {m.cards?.map(card => <article className="assistant-room" key={card.url}>
                            <AnhPhong src={card.image} alt={card.name} /><strong>{card.name}</strong>
                            <span>{card.rooms} phòng · {card.perRoom} khách/phòng</span>
                            <b>{money(card.total)} cả kỳ</b><span>Cọc online {money(card.deposit)}</span><a href={card.url}>Xem phòng →</a>
                        </article>)}
                        {m.history && <a href="/dat-phong-cua-toi">Đặt phòng của tôi</a>}
                        {m.contact && hotline && <div className="assistant-contact">
                            {!m.text.includes(hotline) && <>Điện thoại <a href={'tel:' + hotline}>{hotline}</a> · </>}
                            <a href={'https://zalo.me/' + hotline} target="_blank" rel="noreferrer">Zalo</a>
                        </div>}
                    </div>)}
                    {busy && <p role="status">Đang kiểm tra…</p>}</div>
                {showForm && <form className="assistant-search" onSubmit={e => { e.preventDefault(); send({ ...criteria, action: 'search' }, checkRooms); }}>
                    {suggestedBudget != null && <button type="button" disabled={busy}
                        onClick={() => send({ ...criteria, action: 'search', nightly_budget: null, budget: suggestedBudget },
                            `Tìm lại với ${money(suggestedBudget)} cả kỳ`)}>
                        Tìm lại với {money(suggestedBudget)} cả kỳ
                    </button>}
                    {fields.map(([key,label,type]) =>
                        <label key={key}>{label}<ONhap label={label} currency={key === budget[0]} type={type} required={['start','end','guests'].includes(key)} value={criteria[key] ?? ''}
                            min={type === 'number' ? (key === budget[0] ? 0 : 1) : undefined} maxLength={key === 'type' ? 120 : key === 'amenity' ? 100 : 50}
                            onChange={e => updateCriteria(key, e.target.value)} /></label>)}
                    <button disabled={busy}>Xem phòng trống</button>
                </form>}
            </div>
            <footer className="assistant-compose"><form noValidate onSubmit={e => { e.preventDefault(); if (draft.trim()) send({ action: 'message', message: draft.trim() }, draft.trim()); }}>
                <input ref={input} aria-label="Tin nhắn" placeholder="Hỏi An Nhiên về kỳ nghỉ của bạn…" value={draft} maxLength={600} onChange={e => setDraft(e.target.value)} />
                <button disabled={historyState !== 'ready' || busy || !draft.trim()} aria-label="Gửi" title="Gửi tin nhắn">↑</button></form>
                <small>Vui lòng giữ riêng thông tin cá nhân.</small>
            </footer>
        </section>}
        <button className="assistant-toggle" ref={toggle} hidden={open} type="button" aria-expanded={open} onClick={() => setOpen(true)}><Icon name="chat" size={20} /> Cần tư vấn?</button>
    </aside>;
}
