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
