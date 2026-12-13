import { useEffect, useState } from 'react';
import Icon from './BieuTuongTrangChu';

const storageKey = 'an-nhien-theme';

export default function DoiCheDoMau() {
    const [dark, setDark] = useState(() => document.documentElement.dataset.bsTheme === 'dark');

    function applyTheme(value) {
        document.documentElement.dataset.bsTheme = value;
        setDark(value === 'dark');
    }

    useEffect(() => {
        function sync(event) {
            if (event.storageArea === window.localStorage && (event.key === storageKey || event.key === null)) {
                applyTheme(event.newValue === 'dark' ? 'dark' : 'light');
            }
        }
        window.addEventListener('storage', sync);
        return () => window.removeEventListener('storage', sync);
    }, []);

    function toggle() {
        const next = dark ? 'light' : 'dark';
        applyTheme(next);
        try {
            window.localStorage.setItem(storageKey, next);
        } catch {
            // Vẫn cho đổi màu trong trang khi trình duyệt chặn lưu tùy chọn.
        }
    }

    return <button type="button" className="theme-switch" aria-label="Chế độ tối"
        aria-pressed={dark} title={dark ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối'} onClick={toggle}>
        <Icon name={dark ? 'sun' : 'moon'} size={20} />
    </button>;
}
