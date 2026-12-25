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
