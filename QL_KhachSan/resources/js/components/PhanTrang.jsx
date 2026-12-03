import { Link } from '@inertiajs/react';

export default function PhanTrang({ data }) {
    if (data.last_page <= 1) return null;
    return (
        <nav aria-label="Phân trang" className="d-flex flex-wrap gap-3 align-items-center mt-3">
            {data.prev_page_url && <Link href={data.prev_page_url} className="btn btn-outline-success btn-sm">Trang trước</Link>}
            <span>Trang {data.current_page} / {data.last_page}</span>
            {data.next_page_url && <Link href={data.next_page_url} className="btn btn-outline-success btn-sm">Trang sau</Link>}
        </nav>
    );
}
