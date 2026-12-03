const tien = (value) => `${Number(value).toLocaleString("vi-VN")} ₫`;

export default function TomTatBaoGia({ ketQua, gon = false }) {
    const {
        bao_gia: quote,
        con_ca_ky: available,
        du_cho: enough,
        so_dem: nights,
    } = ketQua;
    return (
        <div className="quote-summary">
            <p className="mb-2">
                <strong>
                    {enough
                        ? `Còn ${available} phòng trong cả kỳ`
                        : `Hết chỗ cho số lượng yêu cầu · còn ${available} phòng`}
                </strong>
                {" · "}
                {nights} đêm
            </p>
            <p className="mb-1">
                Giá gốc <strong>{tien(quote.gia_goc)}</strong>
            </p>
            <p className="mb-1">
                Giảm hạng {quote.ma_hang} {quote.phan_tram_hang}%:{" "}
                {tien(quote.giam_hang)}
            </p>
            <p className="mb-1">
                Giảm mã {quote.phan_tram_khuyen_mai}%: {tien(quote.giam_ma)}
            </p>
            <p className="h5 mt-2 mb-0">
                Tổng kỳ nghỉ <strong>{tien(quote.tong_tien)}</strong>
            </p>
            {!gon && (
                <p className="small text-secondary mt-2 mb-0">
                    Giá tính cho toàn bộ số phòng và số đêm đã chọn, được kiểm
                    tra lại khi xác nhận đặt.
                </p>
            )}
        </div>
    );
}

export { tien };
