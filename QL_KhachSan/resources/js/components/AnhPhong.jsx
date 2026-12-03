import { useEffect, useState } from 'react';

export default function AnhPhong({ src, alt, className = '', ...props }) {
    const [failed, setFailed] = useState(false);
    useEffect(() => setFailed(false), [src]);
    if (!src || failed) {
        return <span className={'image-fallback ' + className} role="img" aria-label={alt || 'Ảnh phòng chưa có'}>
            <span>{failed ? 'Ảnh lỗi' : 'Chưa có ảnh'}</span>
        </span>;
    }
    return <img src={src} alt={alt} className={className} onError={() => setFailed(true)} referrerPolicy="no-referrer" {...props} />;
}
