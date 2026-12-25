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
