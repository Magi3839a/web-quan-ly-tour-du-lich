DROP DATABASE IF EXISTS ql_tourdulich;
CREATE DATABASE ql_tourdulich CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ql_tourdulich;

-- Nhan su va phan loai ke thua
CREATE TABLE NHAN_VIEN (
    MaNhanVien VARCHAR(20) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    NgaySinh DATE NULL,
    GioiTinh VARCHAR(10) NULL,
    SoDienThoai VARCHAR(15) NULL,
    Email VARCHAR(100) NULL,
    DiaChi VARCHAR(255) NULL,
    SoCCCD VARCHAR(20) NULL,
    TenDangNhap VARCHAR(50) NULL,
    MatKhau VARCHAR(255) NULL,
    VaiTro VARCHAR(30) NOT NULL DEFAULT 'Nhân viên',
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Đang làm việc',
    PRIMARY KEY (MaNhanVien),
    UNIQUE KEY uq_nhanvien_email (Email),
    UNIQUE KEY uq_nhanvien_cccd (SoCCCD),
    UNIQUE KEY uq_nhanvien_tendangnhap (TenDangNhap),
    CONSTRAINT ck_nhanvien_gioitinh CHECK (GioiTinh IS NULL OR GioiTinh IN ('Nam', 'Nữ', 'Khác')),
    CONSTRAINT ck_nhanvien_vaitro CHECK (VaiTro IN ('Quản trị', 'Điều hành', 'Hướng dẫn viên', 'Tài xế', 'Nhân viên'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE HUONG_DAN_VIEN (
    MaNhanVien VARCHAR(20) NOT NULL,
    BangCap VARCHAR(150) NULL,
    KinhNghiem INT NOT NULL DEFAULT 0,
    PRIMARY KEY (MaNhanVien),
    CONSTRAINT fk_hdv_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NHAN_VIEN (MaNhanVien) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_hdv_kinhnghiem CHECK (KinhNghiem >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE TAI_XE (
    MaNhanVien VARCHAR(20) NOT NULL,
    SoHieuBangLai VARCHAR(30) NOT NULL,
    ThoiHan DATE NOT NULL,
    PRIMARY KEY (MaNhanVien),
    UNIQUE KEY uq_taixe_banglai (SoHieuBangLai),
    CONSTRAINT fk_taixe_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NHAN_VIEN (MaNhanVien) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khach hang va tai khoan
CREATE TABLE KHACH_HANG (
    MaKH VARCHAR(20) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    NgaySinh DATE NULL,
    GioiTinh VARCHAR(10) NULL,
    SoDienThoai VARCHAR(15) NULL,
    DiaChi VARCHAR(255) NULL,
    Email VARCHAR(100) NULL,
    TenDangNhap VARCHAR(50) NOT NULL,
    MatKhau VARCHAR(255) NOT NULL,
    VaiTro VARCHAR(30) NOT NULL DEFAULT 'Khách hàng',
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Hoạt động',
    PRIMARY KEY (MaKH),
    UNIQUE KEY uq_khachhang_tendangnhap (TenDangNhap),
    UNIQUE KEY uq_khachhang_email (Email),
    CONSTRAINT ck_khachhang_gioitinh CHECK (GioiTinh IS NULL OR GioiTinh IN ('Nam', 'Nữ', 'Khác'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tour va hinh anh
CREATE TABLE TOUR (
    MaTour VARCHAR(20) NOT NULL,
    TenTour VARCHAR(200) NOT NULL,
    MoTa TEXT NULL,
    SoNgay INT NOT NULL DEFAULT 1,
    SoDem INT NOT NULL DEFAULT 0,
    GiaTour DECIMAL(15,2) NOT NULL DEFAULT 0,
    NgayKhoiHanh DATE NULL,
    NgayKetThuc DATE NULL,
    SoLuongToiDa INT NOT NULL DEFAULT 30,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Đang mở bán',
    PRIMARY KEY (MaTour),
    CONSTRAINT ck_tour_songay CHECK (SoNgay >= 1 AND SoDem >= 0),
    CONSTRAINT ck_tour_giatour CHECK (GiaTour >= 0),
    CONSTRAINT ck_tour_soluong CHECK (SoLuongToiDa > 0),
    CONSTRAINT ck_tour_ngay CHECK (NgayKetThuc IS NULL OR NgayKhoiHanh IS NULL OR NgayKetThuc >= NgayKhoiHanh)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE HINH_ANH_TOUR (
    MaHinhAnh VARCHAR(20) NOT NULL,
    DuongDan VARCHAR(255) NOT NULL,
    MoTa VARCHAR(255) NULL,
    MaTour VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaHinhAnh),
    CONSTRAINT fk_hinhanh_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh gia, dat tour, hoa don
CREATE TABLE DANH_GIA (
    MaDanhGia VARCHAR(20) NOT NULL,
    SoSao INT NOT NULL,
    NoiDung TEXT NULL,
    NgayDanhGia DATE NOT NULL DEFAULT CURDATE(),
    MaKH VARCHAR(20) NOT NULL,
    MaTour VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaDanhGia),
    CONSTRAINT ck_danhgia_sosao CHECK (SoSao BETWEEN 1 AND 5),
    CONSTRAINT fk_danhgia_khachhang FOREIGN KEY (MaKH)
        REFERENCES KHACH_HANG (MaKH) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_danhgia_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE DON_DAT_TOUR (
    MaDon VARCHAR(20) NOT NULL,
    NgayDat DATE NOT NULL DEFAULT CURDATE(),
    SoNguoi INT NOT NULL DEFAULT 1,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Chờ xác nhận',
    MaKH VARCHAR(20) NOT NULL,
    MaTour VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaDon),
    CONSTRAINT ck_dondattour_songuoi CHECK (SoNguoi > 0),
    CONSTRAINT fk_dondat_khachhang FOREIGN KEY (MaKH)
        REFERENCES KHACH_HANG (MaKH) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_dondat_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE HOA_DON (
    MaHoaDon VARCHAR(20) NOT NULL,
    NgayLap DATE NOT NULL DEFAULT CURDATE(),
    TongTien DECIMAL(15,2) NOT NULL DEFAULT 0,
    Thue DECIMAL(15,2) NOT NULL DEFAULT 0,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Hợp lệ',
    HinhThucThanhToan VARCHAR(50) NULL,
    NgayThanhToan DATE NULL,
    TrangThaiThanhToan VARCHAR(30) NOT NULL DEFAULT 'Chưa thanh toán',
    MaDon VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaHoaDon),
    UNIQUE KEY uq_hoadon_madon (MaDon),
    CONSTRAINT ck_hoadon_tien CHECK (TongTien >= 0 AND Thue >= 0),
    CONSTRAINT ck_hoadon_ngay CHECK (NgayThanhToan IS NULL OR NgayThanhToan >= NgayLap),
    CONSTRAINT fk_hoadon_dondat FOREIGN KEY (MaDon)
        REFERENCES DON_DAT_TOUR (MaDon) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phuong tien va phan cong dieu hanh
CREATE TABLE PHUONG_TIEN (
    MaPhuongTien VARCHAR(20) NOT NULL,
    TenPhuongTien VARCHAR(100) NOT NULL,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Sẵn sàng',
    BienSoXe VARCHAR(20) NOT NULL,
    LoaiPhuongTien VARCHAR(50) NULL,
    PRIMARY KEY (MaPhuongTien),
    UNIQUE KEY uq_phuongtien_bienso (BienSoXe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PHAN_CONG (
    MaTour VARCHAR(20) NOT NULL,
    MaNhanVien_HDV VARCHAR(20) NOT NULL,
    MaNhanVien_TX VARCHAR(20) NOT NULL,
    MaPhuongTien VARCHAR(20) NOT NULL,
    NgayPhanCong DATE NOT NULL DEFAULT CURDATE(),
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaTour, MaNhanVien_HDV, MaNhanVien_TX, MaPhuongTien),
    UNIQUE KEY uq_phancong_tour_pt (MaTour, MaPhuongTien),
    UNIQUE KEY uq_phancong_tour_tx (MaTour, MaNhanVien_TX),
    CONSTRAINT fk_phancong_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_phancong_hdv FOREIGN KEY (MaNhanVien_HDV)
        REFERENCES HUONG_DAN_VIEN (MaNhanVien) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_phancong_tx FOREIGN KEY (MaNhanVien_TX)
        REFERENCES TAI_XE (MaNhanVien) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_phancong_pt FOREIGN KEY (MaPhuongTien)
        REFERENCES PHUONG_TIEN (MaPhuongTien) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lich trinh tham quan
CREATE TABLE NGAY (
    NgayThu INT NOT NULL,
    TieuDe VARCHAR(150) NOT NULL,
    NoiDung TEXT NULL,
    PRIMARY KEY (NgayThu),
    CONSTRAINT ck_ngay_ngaythu CHECK (NgayThu >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE DIA_DIEM (
    MaDiaDiem VARCHAR(20) NOT NULL,
    TenDiaDiem VARCHAR(150) NOT NULL,
    TinhThanh VARCHAR(100) NOT NULL,
    MoTa TEXT NULL,
    PRIMARY KEY (MaDiaDiem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE THAM_QUAN (
    MaTour VARCHAR(20) NOT NULL,
    NgayThu INT NOT NULL,
    MaDiaDiem VARCHAR(20) NOT NULL,
    ThoiGianBatDau TIME NULL,
    ThoiGianKetThuc TIME NULL,
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaTour, NgayThu, MaDiaDiem),
    CONSTRAINT ck_thamquan_gio CHECK (ThoiGianBatDau IS NULL OR ThoiGianKetThuc IS NULL OR ThoiGianKetThuc > ThoiGianBatDau),
    CONSTRAINT fk_thamquan_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_thamquan_ngay FOREIGN KEY (NgayThu)
        REFERENCES NGAY (NgayThu) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_thamquan_diadiem FOREIGN KEY (MaDiaDiem)
        REFERENCES DIA_DIEM (MaDiaDiem) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Luu tru khach san va loai phong
CREATE TABLE LOAI_KHACH_SAN (
    MaLoaiKS VARCHAR(20) NOT NULL,
    TenLoaiKS VARCHAR(100) NOT NULL,
    MoTa VARCHAR(255) NULL,
    PRIMARY KEY (MaLoaiKS)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE KHACH_SAN (
    MaKhachSan VARCHAR(20) NOT NULL,
    TenKhachSan VARCHAR(150) NOT NULL,
    DiaChi VARCHAR(255) NULL,
    SoDienThoai VARCHAR(20) NULL,
    SoPhong INT NOT NULL DEFAULT 10,
    HangSao INT NOT NULL DEFAULT 3,
    MoTa TEXT NULL,
    MaLoaiKS VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaKhachSan),
    CONSTRAINT ck_khachsan_phong CHECK (SoPhong >= 0),
    CONSTRAINT ck_khachsan_sao CHECK (HangSao BETWEEN 1 AND 5),
    CONSTRAINT fk_khachsan_loaiks FOREIGN KEY (MaLoaiKS)
        REFERENCES LOAI_KHACH_SAN (MaLoaiKS) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE LOAI_PHONG (
    MaLoaiPhong VARCHAR(20) NOT NULL,
    TenLoaiPhong VARCHAR(100) NOT NULL,
    SucChua INT NOT NULL DEFAULT 2,
    DonGia DECIMAL(15,2) NOT NULL DEFAULT 0,
    MoTa VARCHAR(255) NULL,
    PRIMARY KEY (MaLoaiPhong),
    CONSTRAINT ck_loaiphong_succhua CHECK (SucChua > 0),
    CONSTRAINT ck_loaiphong_dongia CHECK (DonGia >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE O (
    MaTour VARCHAR(20) NOT NULL,
    MaKhachSan VARCHAR(20) NOT NULL,
    MaLoaiPhong VARCHAR(20) NOT NULL,
    NgayNhanPhong DATE NOT NULL,
    NgayTraPhong DATE NOT NULL,
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaTour, MaKhachSan, MaLoaiPhong),
    CONSTRAINT ck_o_ngay CHECK (NgayTraPhong >= NgayNhanPhong),
    CONSTRAINT fk_o_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_o_khachsan FOREIGN KEY (MaKhachSan)
        REFERENCES KHACH_SAN (MaKhachSan) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_o_loaiphong FOREIGN KEY (MaLoaiPhong)
        REFERENCES LOAI_PHONG (MaLoaiPhong) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Am thuc nha hang, thuc don, mon an
CREATE TABLE NHA_HANG (
    MaNhaHang VARCHAR(20) NOT NULL,
    TenNhaHang VARCHAR(150) NOT NULL,
    DiaChi VARCHAR(255) NULL,
    SoDienThoai VARCHAR(20) NULL,
    LoaiAmThuc VARCHAR(100) NULL,
    MoTa TEXT NULL,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Hoạt động',
    PRIMARY KEY (MaNhaHang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE THUC_DON (
    MaThucDon VARCHAR(20) NOT NULL,
    TenThucDon VARCHAR(150) NOT NULL,
    MoTa VARCHAR(255) NULL,
    PRIMARY KEY (MaThucDon)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE MON_AN (
    MaMonAn VARCHAR(20) NOT NULL,
    TenMonAn VARCHAR(150) NOT NULL,
    MoTa VARCHAR(255) NULL,
    DonGia DECIMAL(15,2) NOT NULL DEFAULT 0,
    MaThucDon VARCHAR(20) NOT NULL,
    PRIMARY KEY (MaMonAn),
    CONSTRAINT ck_monan_dongia CHECK (DonGia >= 0),
    CONSTRAINT fk_monan_thucdon FOREIGN KEY (MaThucDon)
        REFERENCES THUC_DON (MaThucDon) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE CHI_TIET_AN_UONG (
    MaTour VARCHAR(20) NOT NULL,
    NgayThu INT NOT NULL,
    MaNhaHang VARCHAR(20) NOT NULL,
    MaThucDon VARCHAR(20) NOT NULL,
    BuaAn VARCHAR(30) NOT NULL DEFAULT 'Trưa',
    NgayAn DATE NULL,
    SoLuongSuat INT NOT NULL DEFAULT 1,
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaTour, NgayThu, MaNhaHang, MaThucDon, BuaAn),
    CONSTRAINT ck_ctau_suat CHECK (SoLuongSuat > 0),
    CONSTRAINT fk_ctau_tour FOREIGN KEY (MaTour)
        REFERENCES TOUR (MaTour) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ctau_ngay FOREIGN KEY (NgayThu)
        REFERENCES NGAY (NgayThu) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_ctau_nhahang FOREIGN KEY (MaNhaHang)
        REFERENCES NHA_HANG (MaNhaHang) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_ctau_thucdon FOREIGN KEY (MaThucDon)
        REFERENCES THUC_DON (MaThucDon) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Trigger kiem tra rang buoc toan ven nghiep vu
DELIMITER $$

CREATE TRIGGER trg_hdv_insert BEFORE INSERT ON HUONG_DAN_VIEN
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM TAI_XE WHERE MaNhanVien = NEW.MaNhanVien) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nhan vien nay dang la tai xe, khong the kiem nhiem huong dan vien.';
    END IF;
END$$

CREATE TRIGGER trg_hdv_update BEFORE UPDATE ON HUONG_DAN_VIEN
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM TAI_XE WHERE MaNhanVien = NEW.MaNhanVien) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nhan vien nay dang la tai xe, khong the kiem nhiem huong dan vien.';
    END IF;
END$$

CREATE TRIGGER trg_taixe_insert BEFORE INSERT ON TAI_XE
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM HUONG_DAN_VIEN WHERE MaNhanVien = NEW.MaNhanVien) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nhan vien nay dang la huong dan vien, khong the kiem nhiem tai xe.';
    END IF;
END$$

CREATE TRIGGER trg_taixe_update BEFORE UPDATE ON TAI_XE
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM HUONG_DAN_VIEN WHERE MaNhanVien = NEW.MaNhanVien) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nhan vien nay dang la huong dan vien, khong the kiem nhiem tai xe.';
    END IF;
END$$

CREATE TRIGGER trg_dondattour_insert AFTER INSERT ON DON_DAT_TOUR
FOR EACH ROW
BEGIN
    DECLARE v_booked INT DEFAULT 0;
    DECLARE v_max INT DEFAULT 0;
    SELECT COALESCE(SUM(SoNguoi), 0) INTO v_booked
    FROM DON_DAT_TOUR
    WHERE MaTour = NEW.MaTour AND TrangThai <> 'Đã hủy';
    SELECT SoLuongToiDa INTO v_max FROM TOUR WHERE MaTour = NEW.MaTour;
    IF v_booked > v_max THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So luong khach dat vuot qua so cho toi da cua tour.';
    END IF;
END$$

CREATE TRIGGER trg_dondattour_update AFTER UPDATE ON DON_DAT_TOUR
FOR EACH ROW
BEGIN
    DECLARE v_booked INT DEFAULT 0;
    DECLARE v_max INT DEFAULT 0;
    SELECT COALESCE(SUM(SoNguoi), 0) INTO v_booked
    FROM DON_DAT_TOUR
    WHERE MaTour = NEW.MaTour AND TrangThai <> 'Đã hủy';
    SELECT SoLuongToiDa INTO v_max FROM TOUR WHERE MaTour = NEW.MaTour;
    IF v_booked > v_max THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So luong khach dat vuot qua so cho toi da cua tour.';
    END IF;
END$$

CREATE TRIGGER trg_phancong_insert BEFORE INSERT ON PHAN_CONG
FOR EACH ROW
BEGIN
    DECLARE v_ngaykh DATE;
    DECLARE v_ngaykt DATE;
    DECLARE v_thoihan DATE;
    SELECT NgayKhoiHanh, NgayKetThuc INTO v_ngaykh, v_ngaykt FROM TOUR WHERE MaTour = NEW.MaTour;
    SELECT ThoiHan INTO v_thoihan FROM TAI_XE WHERE MaNhanVien = NEW.MaNhanVien_TX;
    IF v_ngaykt IS NOT NULL AND v_thoihan < v_ngaykt THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bang lai tai xe het han truoc ngay ket thuc tour.';
    END IF;
    IF v_ngaykh IS NOT NULL AND v_ngaykt IS NOT NULL THEN
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaPhuongTien = NEW.MaPhuongTien
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phuong tien bi trung lich voi tour khac.';
        END IF;
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaNhanVien_TX = NEW.MaNhanVien_TX
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tai xe bi trung lich voi tour khac.';
        END IF;
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaNhanVien_HDV = NEW.MaNhanVien_HDV
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Huong dan vien bi trung lich voi tour khac.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_phancong_update BEFORE UPDATE ON PHAN_CONG
FOR EACH ROW
BEGIN
    DECLARE v_ngaykh DATE;
    DECLARE v_ngaykt DATE;
    DECLARE v_thoihan DATE;
    SELECT NgayKhoiHanh, NgayKetThuc INTO v_ngaykh, v_ngaykt FROM TOUR WHERE MaTour = NEW.MaTour;
    SELECT ThoiHan INTO v_thoihan FROM TAI_XE WHERE MaNhanVien = NEW.MaNhanVien_TX;
    IF v_ngaykt IS NOT NULL AND v_thoihan < v_ngaykt THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bang lai tai xe het han truoc ngay ket thuc tour.';
    END IF;
    IF v_ngaykh IS NOT NULL AND v_ngaykt IS NOT NULL THEN
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaPhuongTien = NEW.MaPhuongTien
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phuong tien bi trung lich voi tour khac.';
        END IF;
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaNhanVien_TX = NEW.MaNhanVien_TX
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tai xe bi trung lich voi tour khac.';
        END IF;
        IF EXISTS (
            SELECT 1 FROM PHAN_CONG pc
            JOIN TOUR t2 ON pc.MaTour = t2.MaTour
            WHERE pc.MaTour <> NEW.MaTour
              AND pc.MaNhanVien_HDV = NEW.MaNhanVien_HDV
              AND t2.NgayKhoiHanh IS NOT NULL AND t2.NgayKetThuc IS NOT NULL
              AND v_ngaykh <= t2.NgayKetThuc AND v_ngaykt >= t2.NgayKhoiHanh
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Huong dan vien bi trung lich voi tour khac.';
        END IF;
    END IF;
END$$

DELIMITER ;

-- Du lieu mau
INSERT INTO NHAN_VIEN (MaNhanVien, HoTen, NgaySinh, GioiTinh, SoDienThoai, Email, DiaChi, SoCCCD, TenDangNhap, MatKhau, VaiTro, TrangThai) VALUES
('NV01', 'Trần Văn Long', '1989-03-15', 'Nam', '0912345678', 'longtv@kakarottraval.vn', 'Quận Ninh Kiều, Cần Thơ', '092089001234', 'hdv_long', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Hướng dẫn viên', 'Đang làm việc'),
('NV02', 'Lê Thị Mai', '1993-07-20', 'Nữ', '0912345679', 'mailt@kakarottraval.vn', 'Quận Cái Răng, Cần Thơ', '092193005678', 'hdv_mai', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Hướng dẫn viên', 'Đang làm việc'),
('NV03', 'Huỳnh Minh Nhật', '1995-02-11', 'Nam', '0939887766', 'nhathm@kakarottraval.vn', 'Quận Ninh Kiều, Cần Thơ', '092095003456', 'hdv_nhat', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Hướng dẫn viên', 'Đang làm việc'),
('NV04', 'Nguyễn Hoàng Dũng', '1985-11-10', 'Nam', '0903112233', 'dungnh@kakarottraval.vn', 'Quận Bình Thủy, Cần Thơ', '092085009876', 'taixe_dung', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Tài xế', 'Đang làm việc'),
('NV05', 'Phạm Quốc Tuấn', '1983-05-25', 'Nam', '0903998877', 'tuanpq@kakarottraval.vn', 'Quận Ô Môn, Cần Thơ', '092083004321', 'taixe_tuan', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Tài xế', 'Đang làm việc'),
('NV06', 'Võ Thành Đạt', '1987-09-18', 'Nam', '0908445566', 'datvt@kakarottraval.vn', 'Quận Cái Răng, Cần Thơ', '092087006543', 'taixe_dat', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Tài xế', 'Đang làm việc'),
('NV07', 'Đặng Thanh Thảo', '1996-09-08', 'Nữ', '0939112233', 'thaodt@kakarottraval.vn', 'Quận Ninh Kiều, Cần Thơ', '092196007788', 'dieuhanh_thao', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Điều hành', 'Đang làm việc');

INSERT INTO HUONG_DAN_VIEN (MaNhanVien, BangCap, KinhNghiem) VALUES
('NV01', 'Thẻ HDV Quốc tế - Tiếng Anh', 8),
('NV02', 'Thẻ HDV Nội địa', 5),
('NV03', 'Cử nhân Việt Nam học - Du lịch', 4);

INSERT INTO TAI_XE (MaNhanVien, SoHieuBangLai, ThoiHan) VALUES
('NV04', 'GPLX-E-998811', '2029-12-31'),
('NV05', 'GPLX-E-445566', '2029-06-30'),
('NV06', 'GPLX-D-772233', '2030-03-15');

INSERT INTO KHACH_HANG (MaKH, HoTen, NgaySinh, GioiTinh, SoDienThoai, DiaChi, Email, TenDangNhap, MatKhau, VaiTro, TrangThai) VALUES
('KH01', 'Quản trị viên', '1995-01-10', 'Nam', '0909000111', 'Ninh Kiều, Cần Thơ', 'admin@kakarottraval.vn', 'admin', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Quản trị', 'Hoạt động'),
('KH02', 'Dương Thế Sang', '2005-04-26', 'Nam', '0945678901', 'Đường 3/2, Ninh Kiều, Cần Thơ', 'sangb2303778@student.ctu.edu.vn', 'thesang', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Khách hàng', 'Hoạt động'),
('KH03', 'Võ Thị Ngọc Ánh', '2001-10-24', 'Nữ', '0978123456', 'Phường An Hòa, Ninh Kiều, Cần Thơ', 'ngocanh@gmail.com', 'ngocanh', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Khách hàng', 'Hoạt động'),
('KH04', 'Phan Minh Khang', '1999-03-18', 'Nam', '0933557799', 'Quận 3, TP. Hồ Chí Minh', 'minhkhang@gmail.com', 'minhkhang', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Khách hàng', 'Hoạt động'),
('KH05', 'Nguyễn Thanh Thảo', '2002-08-12', 'Nữ', '0918445522', 'Long Xuyên, An Giang', 'thanhthao@gmail.com', 'thanhthao', '$2y$12$SVHS1sEmBP2cYZ3iipgsuOPpMtdJAH9wP52bcWZTrkhcGBdjlCcE6', 'Khách hàng', 'Hoạt động');

INSERT INTO PHUONG_TIEN (MaPhuongTien, TenPhuongTien, TrangThai, BienSoXe, LoaiPhuongTien) VALUES
('PT01', 'Xe Hyundai Universe 45 chỗ', 'Sẵn sàng', '65B-012.34', 'Xe khách 45 chỗ'),
('PT02', 'Xe Thaco Meadow 29 chỗ', 'Sẵn sàng', '65B-056.78', 'Xe khách 29 chỗ'),
('PT03', 'Xe Ford Transit 16 chỗ', 'Sẵn sàng', '65B-089.10', 'Xe du lịch 16 chỗ'),
('PT04', 'Tàu cao tốc Phú Quốc Express', 'Sẵn sàng', 'KG-1234', 'Tàu cao tốc'),
('PT05', 'Du thuyền Hạ Long Ambassador', 'Sẵn sàng', 'QN-5688', 'Du thuyền');

INSERT INTO TOUR (MaTour, TenTour, MoTa, SoNgay, SoDem, GiaTour, NgayKhoiHanh, NgayKetThuc, SoLuongToiDa, TrangThai) VALUES
('TOUR01', 'Phú Quốc Đảo Ngọc - Bãi Sao & Grand World 3 Ngày 2 Đêm', 'Trải nghiệm biển xanh cát trắng tại Bãi Sao, vui chơi tại Grand World, đi cáp treo Hòn Thơm và thưởng thức hải sản tươi sống.', 3, 2, 3850000, '2026-12-05', '2026-12-07', 30, 'Đang mở bán'),
('TOUR02', 'Đà Lạt Sương Mù - Đồi Chè Cầu Đất & Thung Lũng Tình Yêu 3N2Đ', 'Tận hưởng không khí cao nguyên se lạnh, săn mây sáng sớm tại Cầu Đất, tham quan Thung Lũng Tình Yêu và chợ đêm Đà Lạt.', 3, 2, 2950000, '2026-12-10', '2026-12-12', 25, 'Đang mở bán'),
('TOUR03', 'Miền Tây Sông Nước: Chợ Nổi Cái Răng - Rừng Tràm Trà Sư 2N1Đ', 'Khám phá nét văn hóa giao thương trên sông vào buổi sớm tại Chợ Nổi Cái Răng và đi xuồng xuyên rừng tràm Trà Sư xanh mát.', 2, 1, 1650000, '2026-12-12', '2026-12-13', 35, 'Đang mở bán'),
('TOUR04', 'Vịnh Hạ Long - Du Thuyền 5 Sao & Hang Sửng Sốt 2N1Đ', 'Ngắm cảnh vịnh di sản trên du thuyền, chèo kayak quanh đảo Ti Tốp, tham quan hang Sửng Sốt và nghỉ đêm trên vịnh.', 2, 1, 4200000, '2026-12-18', '2026-12-19', 20, 'Đang mở bán'),
('TOUR05', 'Đà Nẵng - Bà Nà Hills - Phố Cổ Hội An 4 Ngày 3 Đêm', 'Check-in Cầu Vàng Bà Nà Hills, dạo bước phố cổ Hội An lung linh đèn lồng về đêm và tắm biển Mỹ Khê.', 4, 3, 4890000, '2026-12-22', '2026-12-25', 28, 'Đang mở bán'),
('TOUR06', 'Nha Trang Biển Xanh - Đảo Hòn Mun & VinWonders 3N2Đ', 'Lặn ngắm san hô tại khu bảo tồn biển Hòn Mun, tắm bùn khoáng và vui chơi trọn ngày tại VinWonders Nha Trang.', 3, 2, 3450000, '2027-01-03', '2027-01-05', 30, 'Đang mở bán');

INSERT INTO HINH_ANH_TOUR (MaHinhAnh, DuongDan, MoTa, MaTour) VALUES
('IMG01', 'assets/images/tours/phuquoc.jpg', 'Bãi Sao nước trong xanh tại Phú Quốc', 'TOUR01'),
('IMG02', 'assets/images/tours/dalat.jpg', 'Đồi chè Cầu Đất mờ sương buổi sớm ở Đà Lạt', 'TOUR02'),
('IMG03', 'assets/images/tours/mientay.jpg', 'Chợ nổi Cái Răng nhộn nhịp sáng sớm', 'TOUR03'),
('IMG04', 'assets/images/tours/halong.jpg', 'Du thuyền giữa vịnh Hạ Long lúc hoàng hôn', 'TOUR04'),
('IMG05', 'assets/images/tours/hoian.jpg', 'Phố cổ Hội An rực rỡ đèn lồng bên sông Hoài', 'TOUR05'),
('IMG06', 'assets/images/tours/nhatrang.jpg', 'Vịnh biển Nha Trang nắng đẹp và đảo xanh', 'TOUR06'),
('IMG07', 'assets/images/tours/phuquoc-grandworld.jpg', 'Khu Grand World Phú Quốc lung linh ánh đèn bên kênh đào', 'TOUR01'),
('IMG08', 'assets/images/tours/danang-banahills.jpg', 'Cầu Vàng trên đỉnh Bà Nà Hills Đà Nẵng', 'TOUR05');

INSERT INTO NGAY (NgayThu, TieuDe, NoiDung) VALUES
(1, 'Khởi hành và tham quan điểm đến đầu tiên', 'Đón khách tại điểm hẹn, di chuyển đến địa phương, nhận phòng nghỉ ngơi và tham quan các điểm nổi bật.'),
(2, 'Khám phá cảnh điểm trọng tâm và văn hóa bản địa', 'Dành trọn ngày trải nghiệm danh thắng đặc sắc, hoạt động vui chơi ngoài trời và thưởng thức đặc sản địa phương.'),
(3, 'Tham quan mở rộng và mua sắm đặc sản', 'Tham quan làng nghề hoặc khu chợ đặc sản, dùng bữa trưa trước khi khởi hành về lại điểm đón.'),
(4, 'Kết thúc hành trình và tiễn đoàn', 'Dùng điểm tâm sáng, trả phòng khách sạn, mua quà lưu niệm và đưa đoàn trở về điểm xuất phát.');

INSERT INTO DIA_DIEM (MaDiaDiem, TenDiaDiem, TinhThanh, MoTa) VALUES
('DD01', 'Bãi Sao', 'Kiên Giang', 'Bãi biển cát trắng mịn và làn nước êm ả phía nam đảo Phú Quốc.'),
('DD02', 'Grand World Phú Quốc', 'Kiên Giang', 'Tổ hợp vui chơi giải trí, kiến trúc kênh đào và biểu diễn nghệ thuật buổi tối.'),
('DD03', 'Đồi chè Cầu Đất', 'Lâm Đồng', 'Đồi chè xanh ngát trên độ cao hơn 1.600m, thích hợp săn mây bình minh.'),
('DD04', 'Thung Lũng Tình Yêu', 'Lâm Đồng', 'Khu du lịch sinh thái với rừng thông, hồ Đa Thiện và vườn hoa nhiều sắc màu.'),
('DD05', 'Chợ nổi Cái Răng', 'Cần Thơ', 'Chợ nổi đặc trưng miền Tây Nam Bộ hoạt động tấp nập từ rạng sáng trên sông Cần Thơ.'),
('DD06', 'Rừng tràm Trà Sư', 'An Giang', 'Rừng ngập nước với thảm bèo xanh và hệ sinh thái chim nước phong phú.'),
('DD07', 'Hang Sửng Sốt & Đảo Ti Tốp', 'Quảng Ninh', 'Cụm thắng cảnh nổi tiếng thuộc vùng lõi di sản Vịnh Hạ Long.'),
('DD08', 'Bà Nà Hills & Cầu Vàng', 'Đà Nẵng', 'Quần thể nghỉ dưỡng trên đỉnh Núi Chúa với khí hậu bốn mùa trong ngày.'),
('DD09', 'Phố cổ Hội An', 'Quảng Nam', 'Đô thị cổ bên sông Thu Bồn nổi tiếng với kiến trúc gỗ truyền thống và đèn lồng.'),
('DD10', 'Đảo Hòn Mun', 'Khánh Hòa', 'Khu bảo tồn biển với rạn san hô đa dạng tại vịnh Nha Trang.');

INSERT INTO LOAI_KHACH_SAN (MaLoaiKS, TenLoaiKS, MoTa) VALUES
('LKS01', 'Resort nghỉ dưỡng ven biển', 'Khu nghỉ dưỡng có khuôn viên rộng, bãi biển riêng và hồ bơi ngoài trời.'),
('LKS02', 'Khách sạn trung tâm thành phố', 'Khách sạn nằm gần khu chợ đêm, khu mua sắm và thuận tiện di chuyển.'),
('LKS03', 'Khu nghỉ dưỡng sinh thái', 'Không gian gắn liền với thiên nhiên sông nước và vườn cây ăn trái.'),
('LKS04', 'Du thuyền lưu trú', 'Cabin nghỉ đêm tiêu chuẩn cao trên vịnh biển.');

INSERT INTO KHACH_SAN (MaKhachSan, TenKhachSan, DiaChi, SoDienThoai, SoPhong, HangSao, MoTa, MaLoaiKS) VALUES
('KS01', 'Novotel Phu Quoc Resort', 'Bãi Trường, Dương Tơ, Phú Quốc', '02976260999', 366, 5, 'Khu nghỉ dưỡng sát biển có hồ bơi lớn và nhà hàng buffet', 'LKS01'),
('KS02', 'Colline Dalat Hotel', '10 Phan Bội Châu, Phường 1, Đà Lạt', '02633665588', 150, 4, 'Khách sạn trung tâm liền kề chợ Đà Lạt', 'LKS02'),
('KS03', 'Can Tho Ecolodge', 'Ba Láng, Cái Răng, Cần Thơ', '02923787777', 48, 4, 'Khu nghỉ dưỡng sinh thái ven sông yên tĩnh', 'LKS03'),
('KS04', 'Ambassador Cruise Ha Long', 'Cảng tàu khách quốc tế Hạ Long, Quảng Ninh', '02033822888', 46, 5, 'Du thuyền ngủ đêm tiện nghi trên vịnh Hạ Long', 'LKS04'),
('KS05', 'Sông Hàn Boutique Hotel', '15 Bạch Đằng, Hải Châu, Đà Nẵng', '02363899777', 110, 4, 'Khách sạn hướng sông Hàn gần cầu Rồng', 'LKS02'),
('KS06', 'Havana Nha Trang Hotel', '38 Trần Phú, Lộc Thọ, Nha Trang', '02583889999', 240, 5, 'Khách sạn mặt biển đường Trần Phú có đường hầm ra biển', 'LKS01');

INSERT INTO LOAI_PHONG (MaLoaiPhong, TenLoaiPhong, SucChua, DonGia, MoTa) VALUES
('LP01', 'Phòng Standard Twin', 2, 950000, 'Phòng tiêu chuẩn 2 giường đơn, đầy đủ tiện nghi cơ bản'),
('LP02', 'Phòng Superior City View', 2, 1250000, 'Phòng 2 người hướng phố hoặc sân vườn, kèm bữa sáng'),
('LP03', 'Phòng Deluxe Ocean View', 2, 1850000, 'Phòng hạng sang ban công hướng biển'),
('LP04', 'Bungalow Garden View', 3, 1650000, 'Nhà gỗ riêng tư giữa khuôn viên cây xanh'),
('LP05', 'Phòng Family Suite', 4, 2400000, 'Phòng gia đình rộng rãi gồm 2 giường đôi lớn');

INSERT INTO O (MaTour, MaKhachSan, MaLoaiPhong, NgayNhanPhong, NgayTraPhong, GhiChu) VALUES
('TOUR01', 'KS01', 'LP03', '2026-12-05', '2026-12-07', 'Đã bao gồm ăn sáng buffet và sử dụng hồ bơi'),
('TOUR02', 'KS02', 'LP02', '2026-12-10', '2026-12-12', 'Phòng trung tâm, miễn phí trà gừng và ăn sáng'),
('TOUR03', 'KS03', 'LP04', '2026-12-12', '2026-12-13', 'Bungalow miệt vườn, tặng vé chèo xuồng kayak'),
('TOUR04', 'KS04', 'LP03', '2026-12-18', '2026-12-19', 'Cabin có ban công riêng ngắm vịnh'),
('TOUR05', 'KS05', 'LP02', '2026-12-22', '2026-12-25', 'Phòng hướng sông, hỗ trợ nhận phòng sớm nếu còn phòng'),
('TOUR06', 'KS06', 'LP03', '2027-01-03', '2027-01-05', 'Phòng hướng vịnh Nha Trang, gần quảng trường 2/4');

INSERT INTO NHA_HANG (MaNhaHang, TenNhaHang, DiaChi, SoDienThoai, LoaiAmThuc, MoTa, TrangThai) VALUES
('NH01', 'Nhà hàng Biển Xanh Phú Quốc', 'Trần Hưng Đạo, Dương Đông, Phú Quốc', '02973848484', 'Hải sản đảo ngọc', 'Phục vụ hải sản tươi sống đánh bắt trong ngày', 'Hoạt động'),
('NH02', 'Nhà hàng Cơm Lam Đồi Thông', 'Phù Đổng Thiên Vương, Đà Lạt', '02633556677', 'Đặc sản cao nguyên', 'Chuyên gà nướng lá é, cơm lam và lẩu rau Đà Lạt', 'Hoạt động'),
('NH03', 'Nhà hàng Dạ Cổ Hoài Lang', 'Bến Ninh Kiều, Cần Thơ', '02923889900', 'Ẩm thực Miền Tây', 'Thực đơn miệt vườn Nam Bộ bên bờ sông Hậu', 'Hoạt động'),
('NH04', 'Nhà hàng Vịnh Ngọc Hạ Long', 'Bãi Cháy, Hạ Long, Quảng Ninh', '02033665544', 'Hải sản vịnh Bắc Bộ', 'Chuyên chả mực giã tay và hải sản Quảng Ninh', 'Hoạt động'),
('NH05', 'Nhà hàng Phố Hội', 'Nguyễn Thái Học, Hội An, Quảng Nam', '02353911222', 'Đặc sản miền Trung', 'Cao lầu, mì Quảng và cơm gà phố cổ', 'Hoạt động'),
('NH06', 'Nhà hàng Hải Sản Làng Chài', 'Phạm Văn Đồng, Nha Trang', '02583554433', 'Hải sản Khánh Hòa', 'Không gian thoáng mát ven vịnh Nha Trang', 'Hoạt động');

INSERT INTO THUC_DON (MaThucDon, TenThucDon, MoTa) VALUES
('TD01', 'Thực đơn Hải sản Phú Quốc', 'Gồm các món đặc sản biển đảo phục vụ đoàn khách du lịch'),
('TD02', 'Thực đơn Ấm cúng Cao Nguyên', 'Các món nóng phù hợp thời tiết se lạnh tại Đà Lạt'),
('TD03', 'Thực đơn Mâm cơm Miền Tây', 'Hương vị dân dã sông nước Đồng bằng sông Cửu Long'),
('TD04', 'Thực đơn Hải vị Hạ Long', 'Đặc sản vùng biển vịnh Hạ Long'),
('TD05', 'Thực đơn Xứ Quảng - Hội An', 'Các món truyền thống đặc trưng của miền Trung'),
('TD06', 'Thực đơn Biển Nha Trang', 'Hải sản nướng và lẩu cá tươi Nha Trang');

INSERT INTO MON_AN (MaMonAn, TenMonAn, MoTa, DonGia, MaThucDon) VALUES
('MA01', 'Gỏi cá trích Phú Quốc', 'Cá trích tươi cuốn bánh tráng, dừa nạo và rau rừng', 140000, 'TD01'),
('MA02', 'Nhum biển nướng mỡ hành', 'Nhum tươi nướng thơm béo cùng hành phi đậu phộng', 120000, 'TD01'),
('MA03', 'Lẩu cá bớp nấu ngót', 'Cá bớp tươi nấu cà chua, cần tây dùng kèm bún', 180000, 'TD01'),
('MA04', 'Gà đồi nướng muối é', 'Gà thả vườn nướng vàng thơm lá é rừng', 160000, 'TD02'),
('MA05', 'Cơm lam nướng ống tre', 'Gạo nếp dẻo nướng trong ống tre non', 60000, 'TD02'),
('MA06', 'Lẩu bò atiso Đà Lạt', 'Bắp bò hầm hoa atiso thanh ngọt', 210000, 'TD02'),
('MA07', 'Cá lóc nướng trui rơm vàng', 'Cá lóc đồng nướng trui cuốn rau vườn và bánh tráng', 150000, 'TD03'),
('MA08', 'Canh chua cá linh bông điên điển', 'Món canh truyền thống mùa nước nổi miền Tây', 120000, 'TD03'),
('MA09', 'Lẩu mắm miền Tây', 'Lẩu mắm ăn kèm bông súng, kèo nèo, rau đắng', 190000, 'TD03'),
('MA10', 'Chả mực giã tay Hạ Long', 'Chả mực vàng giòn chấm tương ớt', 170000, 'TD04'),
('MA11', 'Bề bề rang muối', 'Bề bề chắc thịt rang muối sả ớt', 190000, 'TD04'),
('MA12', 'Cao lầu Hội An', 'Sợi cao lầu truyền thống ăn kèm thịt xá xíu và rau Trà Quế', 75000, 'TD05'),
('MA13', 'Cơm gà Hội An', 'Cơm nấu nước luộc gà ăn kèm gà xé phay và hành tím chua', 85000, 'TD05'),
('MA14', 'Tôm hùm nướng phô mai', 'Tôm biển Nha Trang nướng bơ tỏi phô mai', 260000, 'TD06'),
('MA15', 'Lẩu cá mú Nha Trang', 'Cá mú tươi nấu chua cay dùng kèm rau sống', 200000, 'TD06');

INSERT INTO THAM_QUAN (MaTour, NgayThu, MaDiaDiem, ThoiGianBatDau, ThoiGianKetThuc, GhiChu) VALUES
('TOUR01', 1, 'DD01', '08:30:00', '11:30:00', 'Tắm biển Bãi Sao và chụp ảnh'),
('TOUR01', 2, 'DD02', '14:30:00', '21:00:00', 'Tham quan khu Venice và xem nhạc nước'),
('TOUR02', 1, 'DD03', '06:00:00', '09:30:00', 'Săn mây sáng sớm và tham quan đồi chè'),
('TOUR02', 2, 'DD04', '13:30:00', '17:00:00', 'Tham quan hồ Đa Thiện và vườn hoa'),
('TOUR03', 1, 'DD05', '05:30:00', '08:00:00', 'Đi thuyền tham quan và ăn sáng trên chợ nổi'),
('TOUR03', 2, 'DD06', '09:00:00', '12:00:00', 'Chèo xuồng ba lá xuyên rừng tràm'),
('TOUR04', 1, 'DD07', '13:30:00', '17:00:00', 'Tham quan hang Sửng Sốt và leo đỉnh Ti Tốp'),
('TOUR05', 2, 'DD08', '08:00:00', '16:00:00', 'Đi cáp treo lên Cầu Vàng và làng Pháp'),
('TOUR05', 3, 'DD09', '16:00:00', '20:30:00', 'Tham quan chùa Cầu và dạo phố đèn lồng'),
('TOUR06', 2, 'DD10', '08:30:00', '12:00:00', 'Lặn ngắm san hô bằng ống thở hoặc tàu đáy kính');

INSERT INTO CHI_TIET_AN_UONG (MaTour, NgayThu, MaNhaHang, MaThucDon, BuaAn, NgayAn, SoLuongSuat, GhiChu) VALUES
('TOUR01', 1, 'NH01', 'TD01', 'Trưa', '2026-12-05', 30, 'Ăn trưa hải sản sau khi tham quan Bãi Sao'),
('TOUR01', 2, 'NH01', 'TD01', 'Tối', '2026-12-06', 30, 'Dùng bữa tối trước giờ xem nhạc nước'),
('TOUR02', 1, 'NH02', 'TD02', 'Trưa', '2026-12-10', 25, 'Cơm lam gà nướng sau buổi săn mây'),
('TOUR02', 2, 'NH02', 'TD02', 'Tối', '2026-12-11', 25, 'Lẩu bò atiso buổi tối'),
('TOUR03', 1, 'NH03', 'TD03', 'Trưa', '2026-12-12', 35, 'Thưởng thức mâm cơm miệt vườn bên sông Hậu'),
('TOUR04', 1, 'NH04', 'TD04', 'Tối', '2026-12-18', 20, 'Bữa tối hải sản vùng vịnh'),
('TOUR05', 3, 'NH05', 'TD05', 'Tối', '2026-12-24', 28, 'Ăn tối đặc sản Hội An trước khi dạo phố cổ'),
('TOUR06', 2, 'NH06', 'TD06', 'Trưa', '2027-01-04', 30, 'Bữa trưa hải sản sau chuyến đi đảo Hòn Mun');

INSERT INTO PHAN_CONG (MaTour, MaNhanVien_HDV, MaNhanVien_TX, MaPhuongTien, NgayPhanCong, GhiChu) VALUES
('TOUR01', 'NV01', 'NV04', 'PT01', '2026-11-20', 'Đưa đón sân bay và tham quan đảo Phú Quốc'),
('TOUR02', 'NV02', 'NV05', 'PT02', '2026-11-21', 'Đoàn khởi hành từ Cần Thơ đi Đà Lạt'),
('TOUR03', 'NV03', 'NV06', 'PT03', '2026-11-22', 'Tour miền Tây cuối tuần'),
('TOUR04', 'NV01', 'NV04', 'PT05', '2026-11-23', 'Phụ trách đoàn tham quan Vịnh Hạ Long'),
('TOUR05', 'NV02', 'NV05', 'PT01', '2026-11-24', 'Đoàn tham quan Đà Nẵng - Hội An'),
('TOUR06', 'NV03', 'NV06', 'PT02', '2026-11-24', 'Đoàn tham quan vịnh Nha Trang');

INSERT INTO DON_DAT_TOUR (MaDon, NgayDat, SoNguoi, TrangThai, MaKH, MaTour) VALUES
('DON01', '2026-11-15', 2, 'Đã thanh toán', 'KH02', 'TOUR01'),
('DON02', '2026-11-18', 3, 'Đã xác nhận', 'KH03', 'TOUR02'),
('DON03', '2026-11-20', 4, 'Chờ xác nhận', 'KH04', 'TOUR03'),
('DON04', '2026-11-22', 2, 'Đã thanh toán', 'KH05', 'TOUR05'),
('DON05', '2026-11-24', 2, 'Đã thanh toán', 'KH02', 'TOUR03');

INSERT INTO HOA_DON (MaHoaDon, NgayLap, TongTien, Thue, TrangThai, HinhThucThanhToan, NgayThanhToan, TrangThaiThanhToan, MaDon) VALUES
('HD01', '2026-11-15', 8470000, 770000, 'Hợp lệ', 'Chuyển khoản VietQR', '2026-11-15', 'Đã thanh toán', 'DON01'),
('HD02', '2026-11-18', 9735000, 885000, 'Hợp lệ', 'Ví MoMo', NULL, 'Chưa thanh toán', 'DON02'),
('HD03', '2026-11-20', 7260000, 660000, 'Hợp lệ', 'Tiền mặt', NULL, 'Chưa thanh toán', 'DON03'),
('HD04', '2026-11-22', 10758000, 978000, 'Hợp lệ', 'Chuyển khoản VietQR', '2026-11-22', 'Đã thanh toán', 'DON04'),
('HD05', '2026-11-24', 3630000, 330000, 'Hợp lệ', 'Ví MoMo', '2026-11-24', 'Đã thanh toán', 'DON05');

INSERT INTO DANH_GIA (MaDanhGia, SoSao, NoiDung, NgayDanhGia, MaKH, MaTour) VALUES
('DG01', 5, 'Lịch trình Phú Quốc sắp xếp hợp lý, hướng dẫn viên nhiệt tình, khách sạn sạch sẽ gần biển.', '2026-11-17', 'KH02', 'TOUR01'),
('DG02', 5, 'Đi Đà Lạt săn mây buổi sáng rất thích, bác tài chạy xe cẩn thận và đúng giờ.', '2026-11-19', 'KH03', 'TOUR02'),
('DG03', 4, 'Chợ nổi Cái Răng nhộn nhịp, bữa trưa miệt vườn ngon và vừa miệng.', '2026-11-21', 'KH04', 'TOUR03'),
('DG04', 5, 'Phố cổ Hội An buổi tối rất đẹp, thời gian tham quan thoải mái cho cả gia đình.', '2026-11-23', 'KH05', 'TOUR05'),
('DG05', 5, 'Du thuyền Hạ Long sạch đẹp, đồ ăn hải sản tươi và phong phú.', '2026-11-24', 'KH03', 'TOUR04');
