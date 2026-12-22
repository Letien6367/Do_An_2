import { Link } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import Icon from './BieuTuongTrangChu';
import { tien } from './TomTatBaoGia';

const date = value => value.slice(5).split('-').reverse().join('/');
const amount = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });

function axisLimit(value) {
    if (!value) return 0;
    const unit = 10 ** Math.floor(Math.log10(value));
    return Math.ceil(value / unit) * unit;
}

function CotTheoNgay({ rows, selected, select }) {
    const scroll = useRef(null);
    const [overflow, setOverflow] = useState(false);
    const values = rows.flatMap(row => [row.doanh_thu, row.thu_rong]);
    const high = Math.max(0, ...values);
    const low = Math.min(0, ...values);
    const top = high ? axisLimit(Math.max(high, axisLimit(-low) * .15)) : 0;
    const bottom = low ? -axisLimit(Math.max(-low, axisLimit(high) * .15)) : 0;
    const range = top - bottom;
    const zero = range ? top * 100 / range : 100;
    const ticks = top && bottom ? [top, 0, bottom] : [top, (top + bottom) / 2, bottom];

    useEffect(() => {
        const node = scroll.current;
        if (!node) return;
        node.scrollLeft = node.scrollWidth;
        const observer = new ResizeObserver(() => setOverflow(node.scrollWidth > node.clientWidth));
        observer.observe(node);
        return () => observer.disconnect();
    }, [rows.length, range]);

    if (!range) return <p className="empty-state" role="status">Doanh thu và thu ròng đều bằng 0 ₫ trong kỳ này.</p>;

    return (
        <>
            <p className="manager-guide">Chọn một ngày để xem số tiền.{overflow && ' Cuộn ngang để xem thêm ngày.'}</p>
            <div className="manager-chart">
                <div className="manager-axis" aria-hidden="true">
                    <span>{amount.format(-Math.max(top, -bottom))}</span>
                    {ticks.map((tick, index) => (
                        <small key={index} style={{ top: (top - tick) * 100 / range + '%' }}>{amount.format(tick)}</small>
                    ))}
                </div>
                <div className="manager-scroll" ref={scroll}>
                    <div className="manager-plot" style={{ minWidth: rows.length * (rows.length <= 7 ? 38 : 23) }}>
                        {ticks.map((tick, index) => (
                            <div className={tick === 0 ? 'base-line' : 'guide-line'} aria-hidden="true"
                                style={{ top: (top - tick) * 100 / range + '%' }} key={index} />
                        ))}
                        {rows.map(row => (
                            <button key={row.ky} type="button" aria-pressed={row.ky === selected}
                                aria-label={date(row.ky) + ', doanh thu ' + tien(row.doanh_thu) + ', thu ròng ' + tien(row.thu_rong)}
                                onClick={() => select(row.ky)}>
                                {['doanh_thu', 'thu_rong'].map(key => (
                                    <i key={key} className={key} style={{
                                        height: Math.abs(row[key]) * 100 / range + '%',
                                        top: (zero - Math.max(0, row[key]) * 100 / range) + '%',
                                    }} />
                                ))}
                                <small>{rows.length <= 7 ? date(row.ky) : row.ky.slice(-2)}</small>
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

export default function DongTien({ days, today }) {
    const [week, setWeek] = useState(false);
    const [selected, select] = useState(today);
    const rows = week ? days.slice(-7) : days.filter(row => row.ky.slice(0, 7) === today.slice(0, 7));
    const current = rows.find(row => row.ky === selected) ?? rows[rows.length - 1];
    const report = '/quan-tri/bao-cao/doanh-thu?tu_ngay=' + rows[0].ky + '&den_ngay=' + today;
    return (
        <section className="work-panel manager-finance" aria-label="Doanh thu và thu ròng">
            <div className="manager-heading">
                <h2>Doanh thu và thu ròng</h2>
                <div className="manager-period" role="group" aria-label="Khoảng thời gian">
                    {['Tháng này', '7 ngày qua'].map((label, i) => (
                        <button type="button" key={label} aria-pressed={week === Boolean(i)}
                            onClick={() => { setWeek(Boolean(i)); select(today); }}>{label}</button>
                    ))}
                </div>
            </div>
            <div className="manager-totals">
                {[['doanh_thu', 'Doanh thu'], ['thu_rong', 'Thu ròng']].map(([key, label]) => (
                    <div key={key}>
                        <small><i className={key} />{label}</small>
                        <strong>{tien(rows.reduce((sum, day) => sum + day[key], 0))}</strong>
                    </div>
                ))}
            </div>
            <CotTheoNgay rows={rows} selected={current.ky} select={select} />
            <div className="manager-chart-detail">
                <span aria-live="polite">
                    <strong>{date(current.ky)}</strong> · Doanh thu {tien(current.doanh_thu)} · Thu ròng {tien(current.thu_rong)}
                </span>
                <Link href={report}>Xem báo cáo <Icon name="right" size={15} /></Link>
            </div>
        </section>
    );
}
