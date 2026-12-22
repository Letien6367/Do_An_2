import { useLayoutEffect, useRef, useState } from 'react';

const storageKey = 'an-nhien.chat.size';

function savedSize() {
    try {
        const size = JSON.parse(sessionStorage.getItem(storageKey));
        if (Number.isFinite(size?.width) && Number.isFinite(size?.height)) {
            return { width: size.width, height: size.height };
        }
    } catch { /* Trình duyệt có thể chặn lưu trữ. */ }
    return null;
}

function applySize(element, { width, height }) {
    element.style.width = Math.max(0, width) + 'px';
    element.style.height = Math.max(0, height) + 'px';
}

export default function useKichThuocTroLy(open) {
    const panel = useRef(null);
    const drag = useRef(null);
    const lastSize = useRef(null);
    const [limits, setLimits] = useState({ min: false, max: false });

    useLayoutEffect(() => {
        if (!open) return;
        const element = panel.current;
        lastSize.current ??= savedSize();
        if (lastSize.current) applySize(element, lastSize.current);
        // CSS giới hạn theo vùng hiển thị, kể cả khi xoay điện thoại.
        function measure() {
            const css = getComputedStyle(element);
            const min = element.offsetWidth <= Math.round(parseFloat(css.minWidth))
                && element.offsetHeight <= Math.round(parseFloat(css.minHeight));
            const max = element.offsetWidth >= Math.round(parseFloat(css.maxWidth))
                && element.offsetHeight >= Math.round(parseFloat(css.maxHeight));
            setLimits(current => current.min === min && current.max === max ? current : { min, max });
        }
        measure();
        const observer = new ResizeObserver(measure);
        observer.observe(element);
        window.addEventListener('resize', measure);
        return () => {
            drag.current = null;
            observer.disconnect();
            window.removeEventListener('resize', measure);
        };
    }, [open]);

    function resize(width, height) {
        const element = panel.current;
        const body = element.querySelector('.assistant-body');
        const atBottom = body.scrollHeight - body.scrollTop - body.clientHeight < 2;
        applySize(element, { width, height });
        if (atBottom) body.scrollTop = body.scrollHeight;
    }

    function save() {
        const element = panel.current;
        const next = { width: element.offsetWidth, height: element.offsetHeight };
        // Ghi lại kích thước thực, kể cả khi con trỏ kéo quá giới hạn.
        applySize(element, next);
        lastSize.current = next;
        try { sessionStorage.setItem(storageKey, JSON.stringify(next)); } catch { /* Vẫn giữ cỡ khi đóng và mở lại. */ }
    }

    function step(direction) {
        resize(panel.current.offsetWidth + direction * 60, panel.current.offsetHeight + direction * 60);
        save();
    }

    function grip(axis) {
        return {
            onPointerDown(event) {
                if (!event.isPrimary || event.button !== 0 || drag.current) return;
                event.preventDefault();
                event.currentTarget.setPointerCapture(event.pointerId);
                drag.current = { id: event.pointerId, x: event.clientX, y: event.clientY,
                    width: panel.current.offsetWidth, height: panel.current.offsetHeight };
            },
            onPointerMove(event) {
                const start = drag.current;
                if (start?.id !== event.pointerId) return;
                const dx = axis === 'height' ? 0 : start.x - event.clientX;
                const dy = axis === 'width' ? 0 : start.y - event.clientY;
                if (!start.moved && !dx && !dy) return;
                start.moved = true;
                resize(start.width + dx, start.height + dy);
            },
            onLostPointerCapture(event) {
                if (drag.current?.id !== event.pointerId) return;
                if (drag.current.moved) save();
                drag.current = null;
            },
        };
    }

    return { panel, limits, step, grip };
}
