import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import logo from '../../images/an-nhien-logo.webp';
import '../../css/dang-tai.css';

const showAfterMs = 180;

export default function DangTai() {
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const activeVisits = new Set();
        let showTimer;

        const stopListeningForStart = router.on('start', ({ detail: { visit } }) => {
            if (!visit.showProgress) return;

            activeVisits.add(visit);
            if (activeVisits.size === 1) {
                showTimer = window.setTimeout(() => setVisible(true), showAfterMs);
            }
        });

        const stopListeningForFinish = router.on('finish', ({ detail: { visit } }) => {
            if (!activeVisits.delete(visit) || activeVisits.size > 0) return;

            window.clearTimeout(showTimer);
            setVisible(false);
        });

        return () => {
            stopListeningForStart();
            stopListeningForFinish();
            window.clearTimeout(showTimer);
        };
    }, []);

    return (
        <>
            <span className="visually-hidden" role="status">{visible ? 'Đang tải…' : ''}</span>
            {visible && (
                <div className="site-loading" aria-hidden="true">
                    <div className="site-loading-card">
                        <div className="site-loading-mark"><img src={logo} alt="" /></div>
                        <span>Đang tải…</span>
                    </div>
                </div>
            )}
        </>
    );
}
