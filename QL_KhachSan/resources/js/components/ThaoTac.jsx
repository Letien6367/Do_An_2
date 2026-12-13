import { Link, router } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import Icon from './BieuTuongTrangChu';
import { useEffect, useId, useLayoutEffect, useRef, useState } from 'react';
import '../../css/thao-tac.css';

export default function ThaoTac({ ten, lienKet = [], hanhDong, xoa, trucTiep = false }) {
    const id = useId();
    const trigger = useRef(null);
    const menu = useRef(null);
    const dialog = useRef(null);
    const [open, setOpen] = useState(false);
    const [confirm, setConfirm] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [position, setPosition] = useState({ top: 0, left: 0 });

    function closeMenu(restore = false) {
        setOpen(false);
        if (restore) trigger.current?.focus();
    }
    function toggle() {
        const next = !open;
        window.dispatchEvent(new CustomEvent('hotel:action-menu', { detail: id }));
        setOpen(next);
    }
    useEffect(() => {
        const other = (event) => { if (event.detail !== id) setOpen(false); };
        window.addEventListener('hotel:action-menu', other);
        return () => window.removeEventListener('hotel:action-menu', other);
    }, [id]);

    useLayoutEffect(() => {
        if (!open) return;
        const place = () => {
            const rect = trigger.current.getBoundingClientRect();
            const height = menu.current.offsetHeight;
            const width = menu.current.offsetWidth;
            setPosition({
                left: Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8)),
                top: rect.bottom + height + 8 > window.innerHeight
                    ? Math.max(8, rect.top - height - 6) : rect.bottom + 6,
            });
        };
        place();
        menu.current.querySelector('[role="menuitem"]')?.focus({ preventScroll: true });
        const outside = (event) => {
            if (!menu.current?.contains(event.target) && !trigger.current?.contains(event.target)) closeMenu();
        };
        document.addEventListener('pointerdown', outside);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        return () => {
            document.removeEventListener('pointerdown', outside);
            window.removeEventListener('resize', place);
            window.removeEventListener('scroll', place, true);
        };
    }, [open]);

    useEffect(() => {
        if (!confirm) return;
        dialog.current.showModal();
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => { document.body.style.overflow = previous; trigger.current?.focus(); };
    }, [confirm]);

    function askDelete() {
        closeMenu();
        setError('');
        setConfirm(true);
    }
    function remove() {
        if (busy) return;
        setBusy(true);
        router.delete(xoa.url, {
            preserveScroll: true,
            onSuccess: () => setConfirm(false),
            onError: (errors) => setError(Object.values(errors).join(' ')),
            onFinish: () => setBusy(false),
        });
    }
    function keys(event) {
        if (event.key === 'Escape') { event.preventDefault(); closeMenu(true); }
        if (event.key === 'Tab') closeMenu();
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const items = [...menu.current.querySelectorAll('[role="menuitem"]:not(:disabled)')];
        const index = items.indexOf(document.activeElement);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? items.length - 1
            : (index + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items[next]?.focus({ preventScroll: true });
    }

    return <>
        {trucTiep ? <button ref={trigger} type="button" className="action-direct" disabled={Boolean(xoa.lyDo)}
            title={xoa.lyDo || undefined} onClick={askDelete}>{xoa.nhan || 'Xóa'}</button>
            : <button ref={trigger} type="button" className="action-trigger" aria-label={`Thao tác ${ten}`}
                aria-haspopup="menu" aria-expanded={open} aria-controls={open ? id : undefined}
                onClick={toggle} onKeyDown={(event) => {
                    if (['ArrowDown', 'ArrowUp'].includes(event.key)) { event.preventDefault(); if (!open) toggle(); }
                }}><Icon name="more" size={22} /></button>}
        {open && createPortal(<div ref={menu} id={id} role="menu" aria-label={`Thao tác ${ten}`}
            className="action-menu" style={position} onKeyDown={keys}
            onBlur={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) closeMenu(); }}>
            {lienKet.map((item) => <Link key={item.href} href={item.href} role="menuitem" tabIndex={-1}
                className="action-menu-item" onClick={() => closeMenu()}>
                <span className="action-symbol"><Icon name={item.icon || 'edit'} /></span>{item.nhan || 'Chỉnh sửa'}
            </Link>)}
            {hanhDong && <button type="button" role="menuitem" tabIndex={-1}
                className={hanhDong.canhBao ? 'action-menu-item action-danger' : 'action-menu-item'}
                onClick={() => { closeMenu(true); hanhDong.chon(); }}>
                <span className="action-symbol"><Icon name="key" /></span>{hanhDong.nhan}
            </button>}
            {xoa && <>
                {lienKet.length > 0 && <div className="action-divider" role="separator" />}
                <button type="button" role="menuitem" tabIndex={-1} className="action-menu-item action-danger"
                    aria-disabled={Boolean(xoa.lyDo)} onClick={() => { if (!xoa.lyDo) askDelete(); }}>
                    <span className="action-symbol"><Icon name="trash" /></span>{xoa.nhan || 'Xóa'}
                </button>
                {xoa.lyDo && <p className="action-reason">{xoa.lyDo}</p>}
            </>}
        </div>, document.body)}
        {trucTiep && xoa.lyDo && <small className="d-block text-secondary mt-1">{xoa.lyDo}</small>}
        {confirm && createPortal(<dialog ref={dialog} className="action-dialog" aria-labelledby={`${id}-title`}
            aria-describedby={`${id}-description`} onCancel={(event) => { event.preventDefault(); if (!busy) setConfirm(false); }}>
            <div className="action-dialog-content">
                <span className="action-warning" aria-hidden="true">!</span>
                <h2 id={`${id}-title`} className="h4">{xoa.nhan || 'Xóa'} {ten}?</h2>
                <p id={`${id}-description`} className="text-secondary">{xoa.moTa || 'Dữ liệu sẽ được xóa vĩnh viễn. Hãy kiểm tra đúng mục trước khi xác nhận.'}</p>
                {error && <div role="alert" className="alert alert-danger">{error}</div>}
                <div className="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" className="btn btn-light border" autoFocus disabled={busy} onClick={() => setConfirm(false)}>Quay lại</button>
                    <button type="button" className="btn btn-danger" disabled={busy} onClick={remove}>{busy ? 'Đang xử lý…' : xoa.nhan || 'Xóa'}</button>
                </div>
            </div>
        </dialog>, document.body)}
    </>;
}
