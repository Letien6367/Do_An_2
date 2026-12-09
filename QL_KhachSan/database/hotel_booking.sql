-- Chạy trong cơ sở dữ liệu MySQL mới, trống (ví dụ: quanlykhachsan). Dùng utf8mb4 cho kết nối.
SET NAMES utf8mb4;  

CREATE TABLE hang_thanh_vien (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma VARCHAR(32) NOT NULL UNIQUE,
    ten VARCHAR(80) NOT NULL,
    so_dem_toi_thieu INT UNSIGNED NOT NULL UNIQUE,
    phan_tram_giam DECIMAL(5,2) NOT NULL,
    CHECK (phan_tram_giam BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO hang_thanh_vien (ma, ten, so_dem_toi_thieu, phan_tram_giam)
VALUES ('THUONG', 'Thường', 0, 0), ('VIP', 'VIP', 10, 5);

CREATE TABLE nguoi_dung (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100),
    vai_tro ENUM('khach_hang','le_tan','quan_tri_vien') NOT NULL DEFAULT 'khach_hang',
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    thoi_diem_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    thoi_diem_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ma_dat_lai_mat_khau (
    email VARCHAR(254) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE khach_hang (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nguoi_dung_id BIGINT UNSIGNED UNIQUE,
    ten VARCHAR(150) NOT NULL,
    email VARCHAR(254),
    so_dien_thoai VARCHAR(32),
    hang_thanh_vien_id BIGINT UNSIGNED NOT NULL,
    INDEX (so_dien_thoai),
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id),
    FOREIGN KEY (hang_thanh_vien_id) REFERENCES hang_thanh_vien(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loai_phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma VARCHAR(32) NOT NULL UNIQUE,
    ten VARCHAR(120) NOT NULL,
    mo_ta TEXT,
    danh_sach_anh JSON NOT NULL DEFAULT (JSON_ARRAY()),
    tien_nghi JSON NOT NULL DEFAULT (JSON_ARRAY()),
    /*!80017 CHECK (JSON_SCHEMA_VALID('{"type":"array","items":{"type":"string","minLength":1,"maxLength":500}}', danh_sach_anh)), */
    /*!80017 CHECK (JSON_SCHEMA_VALID('{"type":"array","uniqueItems":true,"items":{"type":"string","minLength":1,"maxLength":100}}', tien_nghi)), */
    so_khach_toi_da SMALLINT UNSIGNED NOT NULL,
    gia_co_ban DECIMAL(14,0) NOT NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (so_khach_toi_da > 0 AND gia_co_ban >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loai_phong_id BIGINT UNSIGNED NOT NULL,
    so_phong VARCHAR(20) NOT NULL UNIQUE,
    tang VARCHAR(20) NOT NULL,
    trang_thai_ve_sinh ENUM('sach','can_don','dang_don') NOT NULL DEFAULT 'sach',
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE (id, loai_phong_id),
    INDEX (loai_phong_id, dang_hoat_dong),
    FOREIGN KEY (loai_phong_id) REFERENCES loai_phong(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nếu có giá riêng cho đêm lưu trú, dùng giá đó thay cho giá cơ bản.
CREATE TABLE gia_phong_theo_ngay (
    loai_phong_id BIGINT UNSIGNED NOT NULL,
    ngay_luu_tru DATE NOT NULL,
    don_gia DECIMAL(14,0) NOT NULL,
    PRIMARY KEY (loai_phong_id, ngay_luu_tru),
    FOREIGN KEY (loai_phong_id) REFERENCES loai_phong(id),
    CHECK (don_gia >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE chinh_sach_dat_phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(100) NOT NULL,
    dieu_khoan TEXT NOT NULL,
    so_gio_huy_mien_phi_truoc_khi_nhan INT UNSIGNED NOT NULL,
    phan_tram_phi_huy_muon DECIMAL(5,2) NOT NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (phan_tram_phi_huy_muon BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE khuyen_mai (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma VARCHAR(50) NOT NULL UNIQUE,
    ngay_bat_dau DATE NOT NULL,
    ngay_ket_thuc DATE NOT NULL,
    phan_tram_giam DECIMAL(5,2) NOT NULL,
    so_luot_dung_toi_da INT UNSIGNED,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (ngay_ket_thuc >= ngay_bat_dau AND phan_tram_giam > 0 AND phan_tram_giam <= 100),
    CHECK (so_luot_dung_toi_da IS NULL OR so_luot_dung_toi_da > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE phieu_dat_phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma VARCHAR(32) NOT NULL UNIQUE,
    khach_hang_id BIGINT UNSIGNED NOT NULL,
    kenh_dat ENUM('truc_tuyen','tai_quay') NOT NULL,
    nguoi_tao_id BIGINT UNSIGNED,
    trang_thai ENUM('cho_xu_ly','da_xac_nhan','dang_luu_tru','da_hoan_tat','da_huy','het_han','khong_den','cho_xac_nhan') NOT NULL,
    han_giu_cho DATETIME NULL,
    ten_lien_he VARCHAR(150) NOT NULL,
    email_lien_he VARCHAR(254),
    so_dien_thoai_lien_he VARCHAR(32) NOT NULL,
    yeu_cau_dac_biet TEXT,
    so_sao TINYINT UNSIGNED,
    binh_luan TEXT,
    thoi_diem_danh_gia DATETIME,
    noi_dung_phan_hoi TEXT,
    nguoi_phan_hoi_id BIGINT UNSIGNED,
    FOREIGN KEY (nguoi_phan_hoi_id) REFERENCES nguoi_dung(id),
    CHECK ((so_sao IS NULL AND thoi_diem_danh_gia IS NULL AND binh_luan IS NULL)
        OR (so_sao IS NOT NULL AND so_sao BETWEEN 1 AND 5 AND thoi_diem_danh_gia IS NOT NULL AND trang_thai = 'da_hoan_tat')),
    CHECK ((noi_dung_phan_hoi IS NULL AND nguoi_phan_hoi_id IS NULL)
        OR (so_sao IS NOT NULL AND noi_dung_phan_hoi IS NOT NULL AND nguoi_phan_hoi_id IS NOT NULL)),
    chinh_sach_id BIGINT UNSIGNED NOT NULL,
    ma_hang_khi_dat VARCHAR(32) NOT NULL,
    phan_tram_giam_theo_hang_khi_dat DECIMAL(5,2) NOT NULL,
    khuyen_mai_id BIGINT UNSIGNED,
    phan_tram_khuyen_mai_khi_dat DECIMAL(5,2) NOT NULL DEFAULT 0,
    thoi_diem_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    thoi_diem_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (khach_hang_id, thoi_diem_tao),
    INDEX (so_dien_thoai_lien_he),
    INDEX (trang_thai, han_giu_cho),
    INDEX (khuyen_mai_id, trang_thai),
    FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id),
    FOREIGN KEY (nguoi_tao_id) REFERENCES nguoi_dung(id),
    FOREIGN KEY (chinh_sach_id) REFERENCES chinh_sach_dat_phong(id),
    FOREIGN KEY (khuyen_mai_id) REFERENCES khuyen_mai(id),
    CHECK (trang_thai <> 'cho_xu_ly' OR han_giu_cho IS NOT NULL),
    CHECK (phan_tram_giam_theo_hang_khi_dat BETWEEN 0 AND 100 AND phan_tram_khuyen_mai_khi_dat BETWEEN 0 AND 100),
    CHECK (khuyen_mai_id IS NOT NULL OR phan_tram_khuyen_mai_khi_dat = 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Mỗi phòng được đặt có một dòng, kể cả khi nhiều phòng trong đơn cùng loại.
CREATE TABLE chi_tiet_dat_phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phieu_dat_phong_id BIGINT UNSIGNED NOT NULL,
    loai_phong_id BIGINT UNSIGNED NOT NULL,
    ngay_nhan_phong DATE NOT NULL,
    ngay_tra_phong DATE NOT NULL,
    so_khach SMALLINT UNSIGNED NOT NULL,
    danh_sach_khach JSON NOT NULL DEFAULT (JSON_ARRAY()),
    /*!80017 CHECK (JSON_SCHEMA_VALID('{"type":"array","items":{"type":"string","minLength":1,"maxLength":150}}', danh_sach_khach)), */
    CHECK (JSON_LENGTH(danh_sach_khach) <= so_khach),
    thoi_diem_nhan_phong DATETIME NULL,
    thoi_diem_tra_phong DATETIME NULL,
    UNIQUE (id, loai_phong_id),
    UNIQUE (id, phieu_dat_phong_id),
    INDEX (ngay_nhan_phong),
    INDEX (ngay_tra_phong),
    FOREIGN KEY (phieu_dat_phong_id) REFERENCES phieu_dat_phong(id),
    FOREIGN KEY (loai_phong_id) REFERENCES loai_phong(id),
    CHECK (ngay_tra_phong > ngay_nhan_phong AND so_khach > 0),
    CHECK (thoi_diem_tra_phong IS NULL OR (thoi_diem_nhan_phong IS NOT NULL AND thoi_diem_tra_phong >= thoi_diem_nhan_phong))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE dem_luu_tru (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chi_tiet_dat_phong_id BIGINT UNSIGNED NOT NULL,
    loai_phong_id BIGINT UNSIGNED NOT NULL,
    ngay_luu_tru DATE NOT NULL,
    phong_duoc_xep_id BIGINT UNSIGNED,
    trang_thai ENUM('da_giu_cho','da_o','da_tra_cho') NOT NULL DEFAULT 'da_giu_cho',
    gia_goc DECIMAL(14,0) NOT NULL,
    tien_giam_theo_hang DECIMAL(14,0) NOT NULL DEFAULT 0,
    tien_giam_khuyen_mai DECIMAL(14,0) NOT NULL DEFAULT 0,
    UNIQUE (chi_tiet_dat_phong_id, ngay_luu_tru),
    UNIQUE (phong_duoc_xep_id, ngay_luu_tru),
    INDEX (loai_phong_id, ngay_luu_tru, trang_thai),
    FOREIGN KEY (chi_tiet_dat_phong_id, loai_phong_id) REFERENCES chi_tiet_dat_phong(id, loai_phong_id),
    FOREIGN KEY (phong_duoc_xep_id, loai_phong_id) REFERENCES phong(id, loai_phong_id),
    CHECK (gia_goc >= 0 AND tien_giam_theo_hang >= 0 AND tien_giam_khuyen_mai >= 0
           AND tien_giam_theo_hang + tien_giam_khuyen_mai <= gia_goc),
    CHECK (trang_thai <> 'da_tra_cho' OR phong_duoc_xep_id IS NULL),
    CHECK (trang_thai <> 'da_o' OR phong_duoc_xep_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE yeu_cau_doi_huy (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phieu_dat_phong_id BIGINT UNSIGNED NOT NULL,
    chi_tiet_dat_phong_id BIGINT UNSIGNED,
    loai ENUM('doi_ngay','huy') NOT NULL,
    ngay_nhan_de_nghi DATE,
    ngay_tra_de_nghi DATE,
    ly_do TEXT,
    trang_thai ENUM('cho_xu_ly','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_xu_ly',
    nguoi_xu_ly_id BIGINT UNSIGNED,
    thoi_diem_xu_ly DATETIME,
    thoi_diem_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (phieu_dat_phong_id) REFERENCES phieu_dat_phong(id),
    FOREIGN KEY (chi_tiet_dat_phong_id, phieu_dat_phong_id) REFERENCES chi_tiet_dat_phong(id, phieu_dat_phong_id),
    FOREIGN KEY (nguoi_xu_ly_id) REFERENCES nguoi_dung(id),
    CHECK (loai <> 'doi_ngay' OR (ngay_nhan_de_nghi IS NOT NULL AND ngay_tra_de_nghi IS NOT NULL
           AND ngay_tra_de_nghi > ngay_nhan_de_nghi))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cong_viec_phong (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phong_id BIGINT UNSIGNED NOT NULL,
    loai ENUM('don_phong','bao_tri') NOT NULL,
    ngay_bat_dau DATE,
    ngay_ket_thuc DATE,
    thoi_diem_huy DATETIME,
    nguoi_duoc_giao_id BIGINT UNSIGNED,
    trang_thai ENUM('cho_thuc_hien','dang_thuc_hien','da_hoan_tat','da_huy') NOT NULL DEFAULT 'cho_thuc_hien',
    ghi_chu TEXT,
    thoi_diem_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    thoi_diem_hoan_tat DATETIME,
    CHECK ((loai = 'don_phong' AND ngay_bat_dau IS NULL AND ngay_ket_thuc IS NULL)
        OR (loai = 'bao_tri' AND ngay_bat_dau IS NOT NULL AND ngay_ket_thuc IS NOT NULL
            AND ngay_ket_thuc > ngay_bat_dau AND ghi_chu IS NOT NULL)),
    CHECK ((trang_thai = 'da_huy') = (thoi_diem_huy IS NOT NULL)),
    INDEX (phong_id, loai, ngay_bat_dau, ngay_ket_thuc),
    INDEX (nguoi_duoc_giao_id, trang_thai),
    FOREIGN KEY (phong_id) REFERENCES phong(id),
    FOREIGN KEY (nguoi_duoc_giao_id) REFERENCES nguoi_dung(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE dich_vu (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten VARCHAR(150) NOT NULL,
    don_vi_tinh VARCHAR(32) NOT NULL,
    don_gia DECIMAL(14,0) NOT NULL,
    dang_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    CHECK (don_gia >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE phieu_dich_vu (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chi_tiet_dat_phong_id BIGINT UNSIGNED NOT NULL,
    dich_vu_id BIGINT UNSIGNED NOT NULL,
    ten_dich_vu VARCHAR(150) NOT NULL,
    so_luong INT UNSIGNED NOT NULL,
    don_gia DECIMAL(14,0) NOT NULL,
    thoi_diem_du_kien DATETIME,
    trang_thai ENUM('da_yeu_cau','da_phuc_vu','da_huy') NOT NULL DEFAULT 'da_yeu_cau',
    thoi_diem_phuc_vu DATETIME,
    nguoi_ghi_nhan_id BIGINT UNSIGNED,
    FOREIGN KEY (chi_tiet_dat_phong_id) REFERENCES chi_tiet_dat_phong(id),
    FOREIGN KEY (dich_vu_id) REFERENCES dich_vu(id),
    FOREIGN KEY (nguoi_ghi_nhan_id) REFERENCES nguoi_dung(id),
    CHECK (so_luong > 0 AND don_gia >= 0),
    CHECK (trang_thai <> 'da_phuc_vu' OR thoi_diem_phuc_vu IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE giao_dich_thanh_toan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phieu_dat_phong_id BIGINT UNSIGNED NOT NULL,
    ma_yeu_cau_giao_dich VARCHAR(100) NOT NULL UNIQUE,
    loai ENUM('dat_coc','thanh_toan','hoan_tien') NOT NULL,
    phuong_thuc ENUM('tien_mat','chuyen_khoan','cong_thanh_toan') NOT NULL,
    nha_cung_cap VARCHAR(60),
    ma_tham_chieu VARCHAR(150),
    giao_dich_goc_id BIGINT UNSIGNED,
    so_tien DECIMAL(14,0) NOT NULL,
    trang_thai ENUM('cho_xu_ly','thanh_cong','that_bai') NOT NULL DEFAULT 'cho_xu_ly',
    thoi_diem_thanh_toan DATETIME,
    nguoi_ghi_nhan_id BIGINT UNSIGNED,
    UNIQUE (id, phieu_dat_phong_id),
    UNIQUE (nha_cung_cap, ma_tham_chieu),
    INDEX (phieu_dat_phong_id, trang_thai),
    FOREIGN KEY (phieu_dat_phong_id) REFERENCES phieu_dat_phong(id),
    FOREIGN KEY (giao_dich_goc_id, phieu_dat_phong_id) REFERENCES giao_dich_thanh_toan(id, phieu_dat_phong_id),
    FOREIGN KEY (nguoi_ghi_nhan_id) REFERENCES nguoi_dung(id),
    CHECK (so_tien > 0),
    CHECK ((loai = 'hoan_tien') = (giao_dich_goc_id IS NOT NULL)),
    CHECK (trang_thai <> 'thanh_cong' OR thoi_diem_thanh_toan IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE hoa_don (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phieu_dat_phong_id BIGINT UNSIGNED NOT NULL UNIQUE,
    so_hoa_don VARCHAR(50) NOT NULL UNIQUE,
    ten_nguoi_nhan VARCHAR(150) NOT NULL,
    nguoi_lap_id BIGINT UNSIGNED NOT NULL,
    thoi_diem_lap DATETIME NOT NULL,
    tien_da_thu_khi_lap DECIMAL(14,0) NOT NULL DEFAULT 0,
    FOREIGN KEY (phieu_dat_phong_id) REFERENCES phieu_dat_phong(id),
    FOREIGN KEY (nguoi_lap_id) REFERENCES nguoi_dung(id),
    CHECK (tien_da_thu_khi_lap >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE chi_tiet_hoa_don (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hoa_don_id BIGINT UNSIGNED NOT NULL,
    loai ENUM('tien_phong','dich_vu','phi_huy') NOT NULL,
    mo_ta VARCHAR(255) NOT NULL,
    so_luong INT UNSIGNED NOT NULL,
    don_gia DECIMAL(14,0) NOT NULL,
    tien_giam DECIMAL(14,0) NOT NULL DEFAULT 0,
    FOREIGN KEY (hoa_don_id) REFERENCES hoa_don(id),
    CHECK (so_luong > 0 AND don_gia >= 0 AND tien_giam >= 0
           AND tien_giam <= so_luong * don_gia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE nhat_ky_thao_tac (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nguoi_thuc_hien_id BIGINT UNSIGNED,
    phieu_dat_phong_id BIGINT UNSIGNED,
    hanh_dong VARCHAR(80) NOT NULL,
    loai_doi_tuong VARCHAR(80) NOT NULL,
    doi_tuong_id BIGINT UNSIGNED NOT NULL,
    noi_dung_thay_doi JSON NOT NULL,
    thoi_diem_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (loai_doi_tuong, doi_tuong_id, thoi_diem_tao),
    FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung(id),
    FOREIGN KEY (phieu_dat_phong_id) REFERENCES phieu_dat_phong(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER $$

/*M!100400 CREATE PROCEDURE kiem_tra_danh_sach(IN danh_sach LONGTEXT CHARACTER SET utf8mb4, IN do_dai INT, IN duy_nhat BOOLEAN)
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE gia_tri LONGTEXT CHARACTER SET utf8mb4;
    DECLARE da_gap LONGTEXT CHARACTER SET utf8mb4 DEFAULT '[]';

    IF JSON_VALID(danh_sach) <> 1 OR JSON_TYPE(danh_sach) <> 'ARRAY' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Danh sach phai la mang JSON';
    END IF;

    WHILE i < JSON_LENGTH(danh_sach) DO
        SET gia_tri = JSON_EXTRACT(danh_sach, CONCAT('$[', i, ']'));
        IF JSON_TYPE(gia_tri) <> 'STRING' OR CHAR_LENGTH(JSON_UNQUOTE(gia_tri)) NOT BETWEEN 1 AND do_dai THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phan tu trong danh sach khong hop le';
        END IF;
        IF duy_nhat THEN
            IF JSON_CONTAINS(da_gap, JSON_QUOTE(JSON_UNQUOTE(gia_tri))) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Danh sach co phan tu trung';
            END IF;
            SET da_gap = JSON_ARRAY_APPEND(da_gap, '$', JSON_UNQUOTE(gia_tri));
        END IF;
        SET i = i + 1;
    END WHILE;
END */$$

/*M!100400 CREATE TRIGGER loai_phong_insert_json BEFORE INSERT ON loai_phong
FOR EACH ROW
BEGIN
    CALL kiem_tra_danh_sach(NEW.danh_sach_anh, 500, FALSE);
    CALL kiem_tra_danh_sach(NEW.tien_nghi, 100, TRUE);
END */$$

/*M!100400 CREATE TRIGGER chi_tiet_dat_phong_insert_json BEFORE INSERT ON chi_tiet_dat_phong
FOR EACH ROW
CALL kiem_tra_danh_sach(NEW.danh_sach_khach, 150, FALSE) */$$

/*M!100400 CREATE TRIGGER loai_phong_update_json BEFORE UPDATE ON loai_phong
FOR EACH ROW
BEGIN
    CALL kiem_tra_danh_sach(NEW.danh_sach_anh, 500, FALSE);
    CALL kiem_tra_danh_sach(NEW.tien_nghi, 100, TRUE);
END */$$

/*M!100400 CREATE TRIGGER chi_tiet_dat_phong_update_json BEFORE UPDATE ON chi_tiet_dat_phong
FOR EACH ROW
CALL kiem_tra_danh_sach(NEW.danh_sach_khach, 150, FALSE) */$$

DELIMITER ;
