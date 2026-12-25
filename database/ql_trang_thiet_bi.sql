SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS ql_trang_thiet_bi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ql_trang_thiet_bi;

-- Người dùng
CREATE TABLE IF NOT EXISTS vaitro (
    MaVaiTro INT NOT NULL AUTO_INCREMENT,
    MaDinhDanh VARCHAR(20) NOT NULL,
    TenVaiTro VARCHAR(100) NOT NULL,
    MoTa VARCHAR(255) NULL,
    PRIMARY KEY (MaVaiTro),
    UNIQUE KEY uq_vaitro_madinhdanh (MaDinhDanh)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nguoidung (
    MaNguoiDung INT NOT NULL AUTO_INCREMENT,
    HoTen VARCHAR(100) NOT NULL,
    TenDangNhap VARCHAR(50) NOT NULL,
    MatKhau VARCHAR(255) NOT NULL,
    Email VARCHAR(100) NULL,
    SoDienThoai VARCHAR(15) NULL,
    ToChuyenMon VARCHAR(100) NULL,
    AnhDaiDien VARCHAR(255) NULL,
    MaVaiTro INT NOT NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    BatBuocDoiMatKhau TINYINT NOT NULL DEFAULT 1,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaNguoiDung),
    UNIQUE KEY uq_nguoidung_tendangnhap (TenDangNhap),
    UNIQUE KEY uq_nguoidung_email (Email),
    KEY ix_nguoidung_vaitro_trangthai (MaVaiTro, TrangThai),
    CONSTRAINT fk_nguoidung_vaitro FOREIGN KEY (MaVaiTro) REFERENCES vaitro (MaVaiTro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO vaitro (MaDinhDanh, TenVaiTro, MoTa) VALUES
    ('ADMIN', 'Quản trị viên', 'Quản lý tài khoản và thông tin cá nhân'),
    ('CANBO', 'Cán bộ phụ trách thiết bị', 'Quản lý thông tin cá nhân'),
    ('GIAOVIEN', 'Giáo viên', 'Quản lý thông tin cá nhân')
ON DUPLICATE KEY UPDATE MaDinhDanh = vaitro.MaDinhDanh;

-- Trang thiết bị
CREATE TABLE IF NOT EXISTS loaithietbi (
    MaLoai INT NOT NULL AUTO_INCREMENT,
    TenLoai VARCHAR(100) NOT NULL,
    MoTa VARCHAR(255) NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (MaLoai),
    UNIQUE KEY uq_loaithietbi_ten (TenLoai),
    CONSTRAINT ck_loaithietbi_trangthai CHECK (TrangThai IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS phonghoc (
    MaPhong INT NOT NULL AUTO_INCREMENT,
    KyHieuPhong VARCHAR(30) NOT NULL,
    TenPhong VARCHAR(100) NOT NULL,
    LoaiPhong VARCHAR(20) NOT NULL,
    ViTri VARCHAR(150) NULL,
    GhiChu VARCHAR(255) NULL,
    TrangThai TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (MaPhong),
    UNIQUE KEY uq_phonghoc_kyhieu (KyHieuPhong),
    CONSTRAINT ck_phonghoc_loai CHECK (LoaiPhong IN ('HOC', 'TIN_HOC', 'THI_NGHIEM', 'THU_VIEN', 'THIET_BI', 'CHUC_NANG')),
    CONSTRAINT ck_phonghoc_trangthai CHECK (TrangThai IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thietbi (
    MaThietBi INT NOT NULL AUTO_INCREMENT,
    MaQuanLy VARCHAR(50) NOT NULL,
    TenThietBi VARCHAR(150) NOT NULL,
    MaLoai INT NOT NULL,
    MaPhong INT NOT NULL,
    ThuongHieu VARCHAR(100) NULL,
    Model VARCHAR(100) NULL,
    SoSerial VARCHAR(100) NULL,
    NgayNhap DATE NULL,
    NguyenGia DECIMAL(15,2) NULL,
    NguonKinhPhi VARCHAR(150) NULL,
    TinhTrang VARCHAR(20) NOT NULL DEFAULT 'SAN_SANG',
    ChoPhepMuon TINYINT NOT NULL DEFAULT 0,
    HinhAnh VARCHAR(255) NULL,
    GhiChu VARCHAR(255) NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaThietBi),
    UNIQUE KEY uq_thietbi_maquanly (MaQuanLy),
    KEY ix_thietbi_loai_tinhtrang (MaLoai, TinhTrang),
    KEY ix_thietbi_phong_tinhtrang (MaPhong, TinhTrang),
    KEY ix_thietbi_tinhtrang (TinhTrang),
    CONSTRAINT fk_thietbi_loai FOREIGN KEY (MaLoai) REFERENCES loaithietbi (MaLoai),
    CONSTRAINT fk_thietbi_phong FOREIGN KEY (MaPhong) REFERENCES phonghoc (MaPhong),
    CONSTRAINT ck_thietbi_gia CHECK (NguyenGia IS NULL OR NguyenGia >= 0),
    CONSTRAINT ck_thietbi_muon CHECK (ChoPhepMuon IN (0, 1)),
    CONSTRAINT ck_thietbi_tinhtrang CHECK (TinhTrang IN ('SAN_SANG', 'DANG_MUON', 'HU_HONG', 'DANG_SUA_CHUA', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS phieunhap (
    MaPhieuNhap INT NOT NULL AUTO_INCREMENT,
    SoPhieu VARCHAR(50) NOT NULL,
    MaNguoiLap INT NOT NULL,
    NgayNhap DATE NOT NULL,
    NhaCungCap VARCHAR(150) NOT NULL,
    NguonKinhPhi VARCHAR(150) NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'NHAP',
    GhiChu VARCHAR(255) NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayXacNhan DATETIME NULL,
    PRIMARY KEY (MaPhieuNhap),
    UNIQUE KEY uq_phieunhap_sophieu (SoPhieu),
    KEY ix_phieunhap_ngay (NgayNhap),
    CONSTRAINT fk_phieunhap_nguoilap FOREIGN KEY (MaNguoiLap) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT ck_phieunhap_trangthai CHECK (TrangThai IN ('NHAP', 'DA_XAC_NHAN', 'DA_HUY')),
    CONSTRAINT ck_phieunhap_xacnhan CHECK ((TrangThai = 'DA_XAC_NHAN') = (NgayXacNhan IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chitietphieunhap (
    MaChiTiet INT NOT NULL AUTO_INCREMENT,
    MaPhieuNhap INT NOT NULL,
    MaThietBi INT NULL,
    MaQuanLy VARCHAR(50) NOT NULL,
    TenThietBi VARCHAR(150) NOT NULL,
    MaLoai INT NOT NULL,
    MaPhong INT NOT NULL,
    ThuongHieu VARCHAR(100) NULL,
    Model VARCHAR(100) NULL,
    SoSerial VARCHAR(100) NULL,
    DonGia DECIMAL(15,2) NOT NULL,
    ChoPhepMuon TINYINT NOT NULL DEFAULT 0,
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaChiTiet),
    UNIQUE KEY uq_chitiet_phieu_ma (MaPhieuNhap, MaQuanLy),
    UNIQUE KEY uq_chitiet_thietbi (MaThietBi),
    CONSTRAINT fk_chitiet_phieu FOREIGN KEY (MaPhieuNhap) REFERENCES phieunhap (MaPhieuNhap),
    CONSTRAINT fk_chitiet_thietbi FOREIGN KEY (MaThietBi) REFERENCES thietbi (MaThietBi),
    CONSTRAINT fk_chitiet_loai FOREIGN KEY (MaLoai) REFERENCES loaithietbi (MaLoai),
    CONSTRAINT fk_chitiet_phong FOREIGN KEY (MaPhong) REFERENCES phonghoc (MaPhong),
    CONSTRAINT ck_chitiet_gia CHECK (DonGia >= 0),
    CONSTRAINT ck_chitiet_muon CHECK (ChoPhepMuon IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO loaithietbi (TenLoai) VALUES
    ('Thiết bị tin học'),
    ('Thiết bị trình chiếu'),
    ('Thiết bị thí nghiệm'),
    ('Thiết bị điện tử'),
    ('Thiết bị thể dục thể thao'),
    ('Bàn ghế và nội thất'),
    ('Thiết bị khác')
ON DUPLICATE KEY UPDATE TenLoai = loaithietbi.TenLoai;

-- Mượn trả
CREATE TABLE IF NOT EXISTS phieumuon (
    MaPhieuMuon INT NOT NULL AUTO_INCREMENT,
    SoPhieuMuon VARCHAR(40) NOT NULL,
    MaNguoiMuon INT NOT NULL,
    MaNguoiXuLy INT NULL,
    MaNguoiBanGiao INT NULL,
    MaNguoiNhanTra INT NULL,
    NgayDangKy DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ThoiGianMuon DATETIME NOT NULL,
    ThoiGianTraDuKien DATETIME NOT NULL,
    ThoiGianXuLy DATETIME NULL,
    ThoiGianBanGiao DATETIME NULL,
    ThoiGianTraThucTe DATETIME NULL,
    MucDichMuon VARCHAR(500) NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'CHO_DUYET',
    LyDoTuChoi VARCHAR(500) NULL,
    LyDoHuy VARCHAR(500) NULL,
    MaNguoiHuy INT NULL,
    ThoiGianHuy DATETIME NULL,
    GhiChu VARCHAR(500) NULL,
    PRIMARY KEY (MaPhieuMuon),
    UNIQUE KEY uq_phieumuon_sophieu (SoPhieuMuon),
    KEY ix_phieumuon_nguoi_ngay (MaNguoiMuon, NgayDangKy),
    KEY ix_phieumuon_trangthai_lich (TrangThai, ThoiGianTraDuKien, ThoiGianMuon),
    KEY ix_phieumuon_batdau (ThoiGianMuon),
    CONSTRAINT fk_phieumuon_nguoimuon FOREIGN KEY (MaNguoiMuon) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT fk_phieumuon_nguoixuly FOREIGN KEY (MaNguoiXuLy) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT fk_phieumuon_nguoibangiao FOREIGN KEY (MaNguoiBanGiao) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT fk_phieumuon_nguoinhantra FOREIGN KEY (MaNguoiNhanTra) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT fk_phieumuon_nguoihuy FOREIGN KEY (MaNguoiHuy) REFERENCES nguoidung (MaNguoiDung),
    CONSTRAINT ck_phieumuon_lich CHECK (ThoiGianMuon < ThoiGianTraDuKien),
    CONSTRAINT ck_phieumuon_trangthai CHECK (TrangThai IN ('CHO_DUYET', 'DA_DUYET', 'TU_CHOI', 'DA_BAN_GIAO', 'DA_TRA', 'DA_HUY')),
    CONSTRAINT ck_phieumuon_xuly CHECK ((MaNguoiXuLy IS NULL) = (ThoiGianXuLy IS NULL)
        AND (TrangThai NOT IN ('DA_DUYET', 'TU_CHOI', 'DA_BAN_GIAO', 'DA_TRA') OR MaNguoiXuLy IS NOT NULL)
        AND (TrangThai <> 'TU_CHOI' OR (LyDoTuChoi IS NOT NULL AND CHAR_LENGTH(TRIM(LyDoTuChoi)) > 0))),
    CONSTRAINT ck_phieumuon_bangiao CHECK ((TrangThai IN ('DA_BAN_GIAO', 'DA_TRA')) = (MaNguoiBanGiao IS NOT NULL)
        AND (MaNguoiBanGiao IS NULL) = (ThoiGianBanGiao IS NULL)),
    CONSTRAINT ck_phieumuon_tra CHECK ((TrangThai = 'DA_TRA') = (MaNguoiNhanTra IS NOT NULL)
        AND (MaNguoiNhanTra IS NULL) = (ThoiGianTraThucTe IS NULL)),
    CONSTRAINT ck_phieumuon_huy CHECK ((TrangThai = 'DA_HUY') = (MaNguoiHuy IS NOT NULL)
        AND (MaNguoiHuy IS NULL) = (ThoiGianHuy IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chitietphieumuon (
    MaChiTiet INT NOT NULL AUTO_INCREMENT,
    MaPhieuMuon INT NOT NULL,
    MaThietBi INT NOT NULL,
    TinhTrangTruocMuon VARCHAR(20) NULL,
    TinhTrangSauMuon VARCHAR(20) NULL,
    GhiChuBanGiao VARCHAR(500) NULL,
    GhiChuTra VARCHAR(500) NULL,
    PRIMARY KEY (MaChiTiet),
    UNIQUE KEY uq_chitietmuon_phieu_thietbi (MaPhieuMuon, MaThietBi),
    KEY ix_chitietmuon_thietbi_phieu (MaThietBi, MaPhieuMuon),
    CONSTRAINT fk_chitietmuon_phieu FOREIGN KEY (MaPhieuMuon) REFERENCES phieumuon (MaPhieuMuon),
    CONSTRAINT fk_chitietmuon_thietbi FOREIGN KEY (MaThietBi) REFERENCES thietbi (MaThietBi),
    CONSTRAINT ck_chitietmuon_truoc CHECK (TinhTrangTruocMuon IS NULL OR TinhTrangTruocMuon = 'SAN_SANG'),
    CONSTRAINT ck_chitietmuon_sau CHECK (TinhTrangSauMuon IS NULL OR TinhTrangSauMuon IN ('SAN_SANG', 'HU_HONG')),
    CONSTRAINT ck_chitietmuon_huhong CHECK (TinhTrangSauMuon <> 'HU_HONG'
        OR (GhiChuTra IS NOT NULL AND CHAR_LENGTH(TRIM(GhiChuTra)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảo trì và sửa chữa
CREATE TABLE IF NOT EXISTS phieubaotri (
    MaBaoTri INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SoYeuCau VARCHAR(30) NOT NULL UNIQUE,
    SoPhieuBaoTri VARCHAR(30) NULL UNIQUE,
    MaThietBi INT NOT NULL,
    MaNguoiBaoCao INT NOT NULL,
    MaNguoiXuLy INT NULL,
    MaNguoiXacNhan INT NULL,
    MaChiTietPhieuMuon INT NULL UNIQUE,
    NguonBaoCao VARCHAR(15) NOT NULL DEFAULT 'TRUC_TIEP',
    NoiDungHuHong TEXT NOT NULL,
    NgayBaoCao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayTiepNhan DATETIME NULL,
    NgayBatDauSua DATETIME NULL,
    NgayHoanThanh DATETIME NULL,
    DonViSuaChua VARCHAR(150) NULL,
    ChiPhi DECIMAL(15,2) NULL,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'CHO_TIEP_NHAN',
    NoiDungXuLy TEXT NULL,
    GhiChuKyThuat TEXT NULL,
    KetQuaKiemTra TEXT NULL,
    KetQuaSuaChua TEXT NULL,
    LyDoTuChoi TEXT NULL,
    GhiChu TEXT NULL,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ThietBiDangXuLy INT GENERATED ALWAYS AS
        (CASE WHEN TrangThai IN ('CHO_TIEP_NHAN','DA_TIEP_NHAN','DANG_SUA_CHUA') THEN MaThietBi END) STORED UNIQUE,
    INDEX ix_baotri_trangthai_ngay (TrangThai, NgayBaoCao),
    INDEX ix_baotri_nguoibao_ngay (MaNguoiBaoCao, NgayBaoCao),
    FOREIGN KEY (MaThietBi) REFERENCES thietbi (MaThietBi),
    FOREIGN KEY (MaNguoiBaoCao) REFERENCES nguoidung (MaNguoiDung),
    FOREIGN KEY (MaNguoiXuLy) REFERENCES nguoidung (MaNguoiDung),
    FOREIGN KEY (MaNguoiXacNhan) REFERENCES nguoidung (MaNguoiDung),
    FOREIGN KEY (MaChiTietPhieuMuon) REFERENCES chitietphieumuon (MaChiTiet),
    CHECK (TrangThai IN ('CHO_TIEP_NHAN','DA_TIEP_NHAN','DANG_SUA_CHUA','HOAN_THANH','KHONG_THE_SUA','TU_CHOI')),
    CHECK (ChiPhi IS NULL OR ChiPhi >= 0),
    CHECK (NgayBatDauSua IS NULL OR (NgayTiepNhan IS NOT NULL AND NgayBatDauSua >= NgayTiepNhan)),
    CHECK (NgayHoanThanh IS NULL OR (NgayBatDauSua IS NOT NULL AND NgayHoanThanh >= NgayBatDauSua)),
    CHECK ((SoPhieuBaoTri IS NOT NULL) = (TrangThai IN ('DANG_SUA_CHUA','HOAN_THANH','KHONG_THE_SUA')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chỉ mục báo cáo, bổ sung cả khi nhập lại trên lược đồ Giai đoạn 4.
SET @them_chi_muc = CONCAT_WS(', ',
    IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'phieumuon' AND INDEX_NAME = 'ix_muon_dangky'), NULL, 'ADD INDEX ix_muon_dangky (NgayDangKy)'),
    IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'phieumuon' AND INDEX_NAME = 'ix_muon_bangiao'), NULL, 'ADD INDEX ix_muon_bangiao (ThoiGianBanGiao)'),
    IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'phieumuon' AND INDEX_NAME = 'ix_muon_trathucte'), NULL, 'ADD INDEX ix_muon_trathucte (ThoiGianTraThucTe)'));
SET @sql_chi_muc = IF(@them_chi_muc = '', 'DO 0', CONCAT('ALTER TABLE phieumuon ', @them_chi_muc));
PREPARE them_chi_muc FROM @sql_chi_muc;
EXECUTE them_chi_muc;
DEALLOCATE PREPARE them_chi_muc;

SET @them_chi_muc = CONCAT_WS(', ',
    IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'phieubaotri' AND INDEX_NAME = 'ix_baotri_ngaybao'), NULL, 'ADD INDEX ix_baotri_ngaybao (NgayBaoCao)'),
    IF(EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'phieubaotri' AND INDEX_NAME = 'ix_baotri_ngayketthuc'), NULL, 'ADD INDEX ix_baotri_ngayketthuc (NgayHoanThanh)'));
SET @sql_chi_muc = IF(@them_chi_muc = '', 'DO 0', CONCAT('ALTER TABLE phieubaotri ', @them_chi_muc));
PREPARE them_chi_muc FROM @sql_chi_muc;
EXECUTE them_chi_muc;
DEALLOCATE PREPARE them_chi_muc;

-- Dữ liệu mẫu. Đổi 1 thành 0 để cài đặt chỉ với danh mục và vai trò.
SET @nap_du_lieu_mau = 1;
START TRANSACTION;

-- Mã TTM- dành cho bộ mẫu. Bỏ qua cả bộ khi đã nạp hoặc trùng mã hiện có.
SET @tao_mau = @nap_du_lieu_mau
    AND NOT EXISTS (SELECT 1 FROM phieunhap WHERE SoPhieu = 'TTM-PN-01')
    AND NOT EXISTS (SELECT 1 FROM phieumuon WHERE SoPhieuMuon IN ('TTM-PM-01', 'TTM-PM-02'))
    AND NOT EXISTS (SELECT 1 FROM nguoidung WHERE TenDangNhap IN ('ttm_giaovien', 'ttm_canbo'))
    AND NOT EXISTS (SELECT 1 FROM phonghoc WHERE KyHieuPhong IN ('TTM-TIN', 'TTM-TN', 'TTM-KHO'))
    AND NOT EXISTS (SELECT 1 FROM thietbi WHERE MaQuanLy IN
        ('TTM-MT01', 'TTM-MC01', 'TTM-KHV01', 'TTM-CAN01', 'TTM-LOA01', 'TTM-VOT01'));

SET @bay_gio = UTC_TIMESTAMP() + INTERVAL 7 HOUR;
SET @ngay_nhap = DATE(@bay_gio) - INTERVAL 30 DAY;

-- Hai hồ sơ minh họa dùng mật khẩu ngẫu nhiên đã băm bằng password_hash().
-- Admin có thể cấp mật khẩu tạm qua giao diện quản lý tài khoản.
INSERT INTO nguoidung (HoTen, TenDangNhap, MatKhau, ToChuyenMon, MaVaiTro, NgayTao)
SELECT 'Giáo viên Sinh học (mẫu)', 'ttm_giaovien',
       '$2y$10$ZvC15YKTjAYTCGcFU3ykWuhfxXEU/FspA5kE3gLv6qiW0G9X5Gff6', 'Khoa học tự nhiên', MaVaiTro, @ngay_nhap
FROM vaitro WHERE MaDinhDanh = 'GIAOVIEN' AND @tao_mau
UNION ALL
SELECT 'Cán bộ thiết bị (mẫu)', 'ttm_canbo',
       '$2y$10$xdQls7jsOKuxeNAJ2xHxQeIdDIC.Rzgv8ZTVZeKgFDcgs/uNAaCB.', 'Thiết bị', MaVaiTro, @ngay_nhap
FROM vaitro WHERE MaDinhDanh = 'CANBO' AND @tao_mau;

INSERT INTO phonghoc (KyHieuPhong, TenPhong, LoaiPhong, ViTri, GhiChu)
SELECT p.*, 'Dữ liệu mẫu' FROM (
    SELECT 'TTM-TIN' AS ma, 'Phòng Tin học 1' AS ten, 'TIN_HOC' AS loai, 'Tầng 2, nhà A' AS vitri
    UNION ALL SELECT 'TTM-TN', 'Phòng thực hành Sinh học', 'THI_NGHIEM', 'Tầng 1, nhà B'
    UNION ALL SELECT 'TTM-KHO', 'Kho thiết bị dùng chung', 'THIET_BI', 'Tầng 1, nhà A'
) AS p WHERE @tao_mau;

INSERT INTO thietbi (MaQuanLy, TenThietBi, MaLoai, MaPhong, NguyenGia, TinhTrang, ChoPhepMuon, NgayNhap, GhiChu)
SELECT m.ma, m.ten, l.MaLoai, p.MaPhong, m.gia, m.tinhtrang, m.chomuon, @ngay_nhap, 'Dữ liệu mẫu'
FROM (
    SELECT 'TTM-MT01' AS ma, 'Máy tính để bàn' AS ten, 'Thiết bị tin học' AS loai, 'TTM-TIN' AS phong,
           12500000 AS gia, 'SAN_SANG' AS tinhtrang, 0 AS chomuon
    UNION ALL SELECT 'TTM-MC01', 'Máy chiếu di động', 'Thiết bị trình chiếu', 'TTM-KHO', 9800000, 'DANG_MUON', 1
    UNION ALL SELECT 'TTM-KHV01', 'Kính hiển vi quang học', 'Thiết bị thí nghiệm', 'TTM-TN', 3200000, 'SAN_SANG', 1
    UNION ALL SELECT 'TTM-CAN01', 'Cân điện tử thí nghiệm', 'Thiết bị thí nghiệm', 'TTM-TN', 850000, 'SAN_SANG', 1
    UNION ALL SELECT 'TTM-LOA01', 'Loa trợ giảng', 'Thiết bị điện tử', 'TTM-KHO', 650000, 'HU_HONG', 0
    UNION ALL SELECT 'TTM-VOT01', 'Bộ vợt cầu lông', 'Thiết bị thể dục thể thao', 'TTM-KHO', 420000, 'SAN_SANG', 1
) AS m
JOIN loaithietbi l ON l.TenLoai = m.loai
JOIN phonghoc p ON p.KyHieuPhong = m.phong
WHERE @tao_mau;

SET @can_bo = (SELECT MaNguoiDung FROM nguoidung WHERE TenDangNhap = 'ttm_canbo');
SET @giao_vien = (SELECT MaNguoiDung FROM nguoidung WHERE TenDangNhap = 'ttm_giaovien');

INSERT INTO phieunhap (SoPhieu, MaNguoiLap, NgayNhap, NhaCungCap, TrangThai, GhiChu, NgayTao, NgayXacNhan)
SELECT 'TTM-PN-01', @can_bo, @ngay_nhap, 'Nhà cung cấp học cụ (mẫu)', 'DA_XAC_NHAN',
       'Nhập thiết bị phục vụ dạy học (mẫu)', @ngay_nhap, @ngay_nhap WHERE @tao_mau;

INSERT INTO chitietphieunhap (MaPhieuNhap, MaThietBi, MaQuanLy, TenThietBi, MaLoai, MaPhong, DonGia, ChoPhepMuon)
SELECT p.MaPhieuNhap, t.MaThietBi, t.MaQuanLy, t.TenThietBi, t.MaLoai, t.MaPhong, t.NguyenGia, t.ChoPhepMuon
FROM phieunhap p CROSS JOIN thietbi t
WHERE @tao_mau AND p.SoPhieu = 'TTM-PN-01'
  AND t.MaQuanLy IN ('TTM-MT01', 'TTM-MC01', 'TTM-KHV01', 'TTM-CAN01', 'TTM-LOA01', 'TTM-VOT01');

INSERT INTO phieumuon (SoPhieuMuon, MaNguoiMuon, MaNguoiXuLy, MaNguoiBanGiao, MaNguoiNhanTra,
    NgayDangKy, ThoiGianMuon, ThoiGianTraDuKien, ThoiGianXuLy, ThoiGianBanGiao, ThoiGianTraThucTe, MucDichMuon, TrangThai)
SELECT 'TTM-PM-01', @giao_vien, @can_bo, @can_bo, @can_bo,
       @bay_gio - INTERVAL 8 DAY, @bay_gio - INTERVAL 7 DAY, @bay_gio - INTERVAL 6 DAY,
       @bay_gio - INTERVAL 8 DAY, @bay_gio - INTERVAL 7 DAY, @bay_gio - INTERVAL 6 DAY,
       'Quan sát tế bào thực vật (mẫu)', 'DA_TRA' WHERE @tao_mau
UNION ALL
SELECT 'TTM-PM-02', @giao_vien, @can_bo, @can_bo, NULL,
       @bay_gio - INTERVAL 1 DAY, @bay_gio - INTERVAL 1 HOUR, @bay_gio + INTERVAL 1 DAY,
       @bay_gio - INTERVAL 2 HOUR, @bay_gio - INTERVAL 1 HOUR, NULL,
       'Trình chiếu bài giảng Sinh học (mẫu)', 'DA_BAN_GIAO' WHERE @tao_mau;

INSERT INTO chitietphieumuon (MaPhieuMuon, MaThietBi, TinhTrangTruocMuon, TinhTrangSauMuon)
SELECT p.MaPhieuMuon, t.MaThietBi, 'SAN_SANG', m.sau_muon
FROM (
    SELECT 'TTM-PM-01' AS phieu, 'TTM-KHV01' AS ma, 'SAN_SANG' AS sau_muon
    UNION ALL SELECT 'TTM-PM-02', 'TTM-MC01', NULL
) AS m
JOIN phieumuon p ON p.SoPhieuMuon = m.phieu
JOIN thietbi t ON t.MaQuanLy = m.ma
WHERE @tao_mau;

COMMIT;
