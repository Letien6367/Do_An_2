import ONhap from '../../../components/ONhap';
import { Link } from "@inertiajs/react";
import CongKhaiLayout from "../../../layouts/CongKhaiLayout";
import AnhPhong from "../../../components/AnhPhong";
import Icon from "../../../components/BieuTuongTrangChu";
import PhanTrang from "../../../components/PhanTrang";
import TomTatBaoGia, { tien } from "../../../components/TomTatBaoGia";

export default function DanhSach({ loaiPhong, boLoc, tienNghi }) {
    const params = boLoc
        ? new URLSearchParams({
              ngay_nhan: boLoc.ngay_nhan,
              ngay_tra: boLoc.ngay_tra,
              so_phong: boLoc.so_phong,
              so_khach: boLoc.so_khach,
              ...(boLoc.gia_tu != null ? { gia_tu: boLoc.gia_tu } : {}),
              ...(boLoc.gia_den != null
                  ? { gia_den: boLoc.gia_den }
                  : {}),
              ...(boLoc.ma_khuyen_mai
                  ? { ma_khuyen_mai: boLoc.ma_khuyen_mai }
                  : {}),
          })
        : null;
    boLoc?.tien_nghi.forEach((item) => params.append("tien_nghi[]", item));
    return (
        <CongKhaiLayout title="Phòng nghỉ">
            <h1 className="mb-3">Chọn không gian cho kỳ nghỉ của bạn</h1>
            <p className="text-secondary mb-4">
                Tìm theo ngày để xem tồn phòng và tổng tiền đã tính giá từng
                đêm, ưu đãi và số phòng.
            </p>
            <form
                method="get"
                action="/phong"
                className="work-panel room-search-panel mb-4"
                aria-label="Tìm phòng"
            >
                <div className="row g-3">
                    <div className="col-6 col-lg-3">
                        <label htmlFor="ngay_nhan" className="form-label">
                            Ngày nhận
                        </label>
                        <ONhap
                            label="Ngày nhận phòng"
                            required
                            id="ngay_nhan"
                            name="ngay_nhan"
                            type="date"
                            className="form-control"
                            defaultValue={boLoc?.ngay_nhan || ""}
                        />
                    </div>
                    <div className="col-6 col-lg-3">
                        <label htmlFor="ngay_tra" className="form-label">
                            Ngày trả
                        </label>
                        <ONhap
                            label="Ngày trả phòng"
                            required
                            id="ngay_tra"
                            name="ngay_tra"
                            type="date"
                            className="form-control"
                            defaultValue={boLoc?.ngay_tra || ""}
                        />
                    </div>
                    <div className="col-6 col-lg-3">
                        <label htmlFor="so_phong" className="form-label">
                            Số phòng
                        </label>
                        <ONhap
                            label="Số phòng"
                            required
                            id="so_phong"
                            name="so_phong"
                            type="number"
                            min="1"
                            max="20"
                            className="form-control"
                            defaultValue={boLoc?.so_phong || 1}
                        />
                    </div>
                    <div className="col-6 col-lg-3">
                        <label htmlFor="so_khach" className="form-label">
                            Khách mỗi phòng
                        </label>
                        <ONhap
                            label="Số khách mỗi phòng"
                            required
                            id="so_khach"
                            name="so_khach"
                            type="number"
                            min="1"
                            max="100"
                            className="form-control"
                            defaultValue={boLoc?.so_khach || 2}
                        />
                    </div>
                    <div className="col-6 col-lg-4">
                        <label htmlFor="gia_tu" className="form-label">
                            Tổng giá từ (₫)
                        </label>
                        <ONhap
                            label="Giá thấp nhất" currency
                            id="gia_tu"
                            name="gia_tu"
                            type="number"
                            min="0"
                            className="form-control"
                            defaultValue={boLoc?.gia_tu || ""}
                        />
                    </div>
                    <div className="col-6 col-lg-4">
                        <label htmlFor="gia_den" className="form-label">
                            Tổng giá đến (₫)
                        </label>
                        <ONhap
                            label="Giá cao nhất" currency
                            id="gia_den"
                            name="gia_den"
                            type="number"
                            min="0"
                            className="form-control"
                            defaultValue={boLoc?.gia_den || ""}
                        />
                    </div>
                    <div className="col-lg-4">
                        <label htmlFor="ma_khuyen_mai" className="form-label">
                            Mã ưu đãi
                        </label>
                        <input
                            id="ma_khuyen_mai"
                            name="ma_khuyen_mai"
                            type="text"
                            className="form-control"
                            defaultValue={boLoc?.ma_khuyen_mai || ""}
                        />
                    </div>
                    {tienNghi.length > 0 && (
                        <fieldset className="col-12">
                            <legend className="fs-6">Tiện nghi cần có</legend>
                            <div className="d-flex flex-wrap gap-3">
                                {tienNghi.map((item, index) => (
                                    <label className="form-check" key={item}>
                                        <input
                                            className="form-check-input"
                                            type="checkbox"
                                            name="tien_nghi[]"
                                            value={item}
                                            defaultChecked={
                                                boLoc?.tien_nghi.includes(
                                                    item,
                                                ) || false
                                            }
                                        />
                                        <span className="form-check-label">
                                            {item}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    )}
                    <div className="col-12 room-filter-actions">
                        <button className="btn btn-success" type="submit">
                            Tìm phòng
                        </button>
                        {boLoc && (
                            <Link href="/phong" className="btn room-filter-reset">
                                <Icon name="reset" size={17} />
                                Xóa bộ lọc
                            </Link>
                        )}
                    </div>
                </div>
            </form>
            {loaiPhong.data.length === 0 ? (
                <p role="status">
                    {boLoc
                        ? "Không có loại phòng phù hợp. Hãy đổi ngày hoặc bộ lọc."
                        : "Hiện chưa có loại phòng mở bán."}
                </p>
            ) : (
                <div className={`row row-cols-1 row-cols-md-2 g-4${loaiPhong.data.length > 4 || loaiPhong.data.length === 3 ? " row-cols-xl-3" : ""}`}>
                    {loaiPhong.data.map((item) => {
                        const room = boLoc ? item.loai_phong : item;
                        return (
                            <article className="col" key={room.id}>
                                <div className="card home-room-card h-100">
                                    <AnhPhong
                                        src={room.danh_sach_anh[0]}
                                        alt={room.ten}
                                        className="catalog-photo"
                                        loading="lazy"
                                    />
                                    <div className="card-body d-flex flex-column">
                                        <h2 className="h4">{room.ten}</h2>
                                        <p className="mb-2">
                                            Tối đa {room.so_khach_toi_da} khách
                                            / phòng
                                        </p>
                                        {room.tien_nghi.length > 0 && (
                                            <p className="text-secondary">
                                                {room.tien_nghi.join(" · ")}
                                            </p>
                                        )}
                                        <div className="room-card-footer mt-auto">
                                            {boLoc && (
                                                <TomTatBaoGia ketQua={item} gon />
                                            )}
                                            <div className="room-card-actions">
                                                <p className="mb-0">
                                                    {boLoc && <span className="text-secondary small d-block">Giá cơ bản</span>}
                                                    <strong>{tien(room.gia_co_ban)}</strong>{" "}
                                                    <span className="text-secondary small">/ đêm</span>
                                                </p>
                                                <Link
                                                    href={`/phong/${room.id}${params ? `?${params}` : ""}`}
                                                    className="btn btn-outline-success"
                                                    aria-label={"Xem phòng " + room.ten}
                                                >
                                                    Xem chi tiết <span aria-hidden="true">→</span>
                                                </Link>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}
            <PhanTrang data={loaiPhong} />
        </CongKhaiLayout>
    );
}
