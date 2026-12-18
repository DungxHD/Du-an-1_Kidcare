-- ===================================================================================
-- HE THONG QUAN LY PHONG KHAM CHUYEN KHOA NHI THONG MINH (KIDCARE AI)
-- DATABASE SCHEMA TOI UU (28 BANG CHUAN - DA LOAI BO BANG & COT THUA)
-- Phien ban chuan 28 bang da dong bo toan he thong
-- ===================================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS `kidcare_ai_db`;
CREATE DATABASE `kidcare_ai_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kidcare_ai_db`;

-- ===================================================================================
-- NHOM 1: NGUOI DUNG & PHAN QUYEN CHI TIET (49 QUYEN CON + 4 QUYEN DOC QUYEN ADMIN)
-- ===================================================================================

-- Bang 1: Vai tro he thong (RBAC)
CREATE TABLE `vai_tro` (
    `ma_vai_tro_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ten_ma_vai_tro` VARCHAR(50) NOT NULL UNIQUE COMMENT 'ADMIN, BAC_SI, LE_TAN, DUOC_SI, PHU_HUYNH',
    `ten_hien_thi` VARCHAR(100) NOT NULL,
    `mo_ta_quyen_han` VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Bang 2: Nguoi dung (Dang nhap bang So dien thoai hoac Username)
CREATE TABLE `nguoi_dung` (
    `ma_nguoi_dung_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ten_dang_nhap` VARCHAR(50) NULL UNIQUE COMMENT 'Username cho nhan su (admin, maihuong, lannguyen...)',
    `so_dien_thoai` VARCHAR(15) NOT NULL UNIQUE COMMENT 'Dinh danh dang nhap toan he thong',
    `moi_quan_he` VARCHAR(50) NULL,
    `so_cccd` VARCHAR(20) NULL,
    `mat_khau_ma_hoa` VARCHAR(255) NULL COMMENT 'Mat khau ma hoa Bcrypt',
    `ho_va_ten` VARCHAR(100) NOT NULL,
    `email_lien_he` VARCHAR(100) NULL,
    `dia_chi` VARCHAR(255) NULL,
    `gioi_tinh` ENUM('NAM', 'NU', 'KHAC') DEFAULT 'KHAC',
    `ngay_sinh` DATE NULL,
    `ma_vai_tro_id` INT NOT NULL,
    `chuc_danh_hien_thi` VARCHAR(100) NULL,
    `phong_mac_dinh` VARCHAR(50) NULL,
    `quyen_han` TEXT NULL COMMENT 'Phan quyen chi tiet 13 nhom (49 quyen con)',
    `trang_thai_hoat_dong` BOOLEAN DEFAULT TRUE COMMENT '1: Hoat dong, 0: Tam khoa/Nghi dot xuat',
    `ly_do_khoa` VARCHAR(255) NULL,
    `ngay_tao_tai_khoan` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_nguoidung_vaitro` FOREIGN KEY (`ma_vai_tro_id`) REFERENCES `vai_tro` (`ma_vai_tro_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 2: CHUYEN MON BAC SI, BUONG KHAM & PHAN CA TRUC
-- ===================================================================================

-- Bang 3: Chuyen khoa nhi (Da loai bo cot thua: trang_thai_khoa)
CREATE TABLE `chuyen_khoa` (
    `ma_chuyen_khoa_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ten_chuyen_khoa` VARCHAR(100) NOT NULL,
    `mo_ta_chuyen_khoa` VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Bang 4: Ho so chuyen mon Bac si
CREATE TABLE `ho_so_bac_si` (
    `ma_bac_si_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_nguoi_dung_id` BIGINT NOT NULL UNIQUE,
    `ma_chuyen_khoa_id` INT NOT NULL,
    `so_chung_chi_hanh_nghe` VARCHAR(50) NOT NULL UNIQUE,
    `hoc_ham_hoc_vi` VARCHAR(50) DEFAULT 'BSCKI',
    `gia_kham_niem_yet` DECIMAL(12, 2) NOT NULL DEFAULT 200000.00,
    `trang_thai_realtime` ENUM('SAN_SANG', 'DANG_KHAM', 'NGHI_CA') DEFAULT 'SAN_SANG',
    `nghi_tu` DATETIME NULL,
    `nghi_den` DATETIME NULL,
    `ly_do_nghi` VARCHAR(255) NULL,
    `diem_danh_gia_sao` DECIMAL(3, 2) DEFAULT 5.00,
    `buong_kham_mac_dinh` VARCHAR(50) DEFAULT 'PK101',
    `lich_kham_tuan` VARCHAR(150) DEFAULT 'Thu 2 - Thu 7 (08:00 - 20:00)',
    CONSTRAINT `fk_bacsi_nguoidung` FOREIGN KEY (`ma_nguoi_dung_id`) REFERENCES `nguoi_dung` (`ma_nguoi_dung_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bacsi_chuyenkhoa` FOREIGN KEY (`ma_chuyen_khoa_id`) REFERENCES `chuyen_khoa` (`ma_chuyen_khoa_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Bang 5: Buong kham vat ly
CREATE TABLE `buong_kham` (
    `ma_buong_kham_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_buong` VARCHAR(20) NOT NULL UNIQUE,
    `ten_buong_kham` VARCHAR(100) NOT NULL,
    `loai_buong` ENUM('KHAM_BENH', 'CAN_LAM_SANG', 'THU_THUAT') DEFAULT 'KHAM_BENH',
    `bac_si_phu_trach` VARCHAR(100) NULL,
    `chuyen_khoa_hien_tai` VARCHAR(100) NULL,
    `trang_thai_van_hanh` ENUM('SAN_SANG', 'DANG_KHAM', 'TAM_NGHI') DEFAULT 'SAN_SANG',
    `benh_nhi_hien_tai` VARCHAR(100) NULL,
    `trang_thai_buong` BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- [DA LOAI BO] Bang lich_lam_viec_bac_si (0 truy van trong du an; dung ca_truc_tuan_mau + cau_hinh_ca_kham)

-- Bang 6: Phan ca truc tuan mau (Thu 2 -> Chu nhat, ca Sang & ca Chieu theo UI hien tai)
-- Da loai bo cot thua: ca_toi_bac_si_id
CREATE TABLE `ca_truc_tuan_mau` ( -- bảng phân công lịch cố định hàng tuần
    `ma_ca_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_buong_kham_id` INT NOT NULL,
    `thu_trong_tuan` TINYINT NOT NULL COMMENT '2=T2 ... 8=CN',
    `ca_sang_bac_si_id` BIGINT NULL,
    `ca_chieu_bac_si_id` BIGINT NULL,
    UNIQUE KEY `uk_buong_thu` (`ma_buong_kham_id`, `thu_trong_tuan`),
    CONSTRAINT `fk_catruc_buong` FOREIGN KEY (`ma_buong_kham_id`) REFERENCES `buong_kham` (`ma_buong_kham_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 3: BENH NHI, DAT LICH & HANG DOI KHAM BENH
-- ===================================================================================

-- Bang 7: Ho so Benh nhi (Da bo phan so tiem chung)
CREATE TABLE `ho_so_benh_nhi` (
    `ma_benh_nhi_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_y_te_pid` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Ma noi bo, KHONG hien thi ra UI',
    `ma_phu_huynh_nguoi_dung_id` BIGINT NULL,
    `ho_ten_nguoi_giam_ho` VARCHAR(100) NOT NULL,
    `so_dien_thoai_tra_cuu` VARCHAR(15) NOT NULL,
    `moi_quan_he` VARCHAR(50) NULL,
    `email_lien_he` VARCHAR(120) NULL,
    `dia_chi` VARCHAR(255) NULL,
    `so_cccd` VARCHAR(20) NULL,
    `ho_va_ten_cua_be` VARCHAR(100) NOT NULL,
    `ho_ten_be_khong_dau` VARCHAR(100) NULL,
    `ngay_thang_nam_sinh` DATE NOT NULL,
    `gioi_tinh_cua_be` ENUM('NAM', 'NU') NOT NULL,
    `can_nang_kg` DECIMAL(5, 2) NULL COMMENT 'Cap nhat tu lan kham gan nhat',
    `chieu_cao_cm` DECIMAL(5, 1) NULL COMMENT 'Cap nhat tu lan kham gan nhat',
    `nhom_mau` VARCHAR(10) NULL,
    `co_do_tien_su_di_ung` TEXT NULL COMMENT 'Dong bo tu ghi_chu_ho_so cho canh bao CDSS Bac si',
    `benh_nen` VARCHAR(255) NULL,
    `so_dinh_danh_ca_nhan` VARCHAR(30) NULL,
    `ghi_chu_ho_so` TEXT NULL COMMENT 'Di ung, benh nen va luu y suc khoe co dinh cua be',
    `so_lan_kham` INT DEFAULT 0,
    `lan_kham_cuoi` DATE NULL,
    `ngay_tao_ho_so` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sdt_tracuu` (`so_dien_thoai_tra_cuu`),
    INDEX `idx_ten_be_kd` (`ho_ten_be_khong_dau`),
    CONSTRAINT `fk_benhnhi_phuhuynh` FOREIGN KEY (`ma_phu_huynh_nguoi_dung_id`) REFERENCES `nguoi_dung` (`ma_nguoi_dung_id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- [DA LOAI BO] Bang so_tiem_chung (Da bo tinh nang So tiem chung khoi UI)

-- Bang 8: Phieu hen kham benh
-- Da loai bo cot & FK thua: ma_lich_lam_viec_id
CREATE TABLE `phieu_hen_kham` (
    `ma_phieu_hen_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dat_lich_checkin` VARCHAR(20) NOT NULL UNIQUE,
    `ma_nhom_dat_lich` VARCHAR(30) NULL,
    `ma_tai_khoan_phu_huynh` BIGINT NULL,
    `ma_benh_nhi_id` BIGINT NULL,
    `ho_ten_nguoi_giam_ho` VARCHAR(100) NULL,
    `so_dien_thoai_dat` VARCHAR(15) NULL,
    `ma_chuyen_khoa_id` INT NULL,
    `ma_bac_si_id` BIGINT NULL,
    `ma_buong_kham_id` INT NULL,
    `ma_luot_kham_truoc` BIGINT NULL,
    `kenh_dat_lich` ENUM('WEB_ONLINE', 'TRO_LY_AI', 'TAI_QUAY_OFFLINE', 'KHACH_VANG_LAI') NOT NULL DEFAULT 'WEB_ONLINE',
    `hinh_thuc_kham` ENUM('DICH_DANH_BAC_SI', 'KHAM_THUONG', 'TAI_KHAM') NOT NULL DEFAULT 'DICH_DANH_BAC_SI',
    `ngay_hen_kham` DATE NOT NULL,
    `khung_gio_hen` TIME NOT NULL,
    `trieu_chung_ban_dau` VARCHAR(255) NULL,
    `ghi_chu_khach_hang` TEXT NULL,
    `ghi_chu_noi_bo` TEXT NULL,
    `co_khach_vua_cap_nhat` BOOLEAN NOT NULL DEFAULT FALSE,
    `so_lan_doi_lich` INT NOT NULL DEFAULT 0,
    `ghi_de_trung_gio` BOOLEAN NOT NULL DEFAULT FALSE,
    `ly_do_ghi_de` VARCHAR(255) NULL,
    `muc_do_uu_tien` BOOLEAN DEFAULT FALSE,
    `ly_do_uu_tien` VARCHAR(100) NULL,
    `so_thu_tu_tiep_don` INT NULL,
    `trang_thai_lich_hen` ENUM('CHO_XAC_NHAN', 'DA_XAC_NHAN', 'DA_CHECK_IN', 'DANG_KHAM', 'HOAN_TAT', 'DA_HUY') DEFAULT 'DA_XAC_NHAN',
    `ly_do_huy` VARCHAR(255) NULL,
    `thoi_diem_huy` DATETIME NULL,
    `thoi_diem_dat_lich` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `thoi_diem_cap_nhat` DATETIME NULL,
    CONSTRAINT `fk_phieuhen_benhnhi` FOREIGN KEY (`ma_benh_nhi_id`) REFERENCES `ho_so_benh_nhi` (`ma_benh_nhi_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_phieuhen_bacsi` FOREIGN KEY (`ma_bac_si_id`) REFERENCES `ho_so_bac_si` (`ma_bac_si_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_phieuhen_buong` FOREIGN KEY (`ma_buong_kham_id`) REFERENCES `buong_kham` (`ma_buong_kham_id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Bang 9: Hang doi kham benh trong ngay
CREATE TABLE `hang_doi_kham_benh` (
    `ma_hang_doi_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `so_thu_tu` VARCHAR(20) NOT NULL,
    `ma_nhom_kham` VARCHAR(30) NULL,
    `ma_benh_nhi_id` BIGINT NOT NULL,
    `ma_phieu_hen_id` BIGINT NULL,
    `ma_benh_an_id` BIGINT NULL,
    `ma_bac_si_id` BIGINT NULL,
    `ma_buong_kham_id` INT NULL,
    `loai_tiep_nhan` VARCHAR(60) DEFAULT 'Dat lich online',
    `gio_hen_goc` VARCHAR(5) NULL,
    `gio_tiep_nhan` TIME NOT NULL,
    `chi_so_mo_rong` TEXT NULL COMMENT 'Chi so sinh hieu bo sung khi do tai quay',
    `ghi_chu_gui_bac_si` TEXT NULL,
    `muc_do_uu_tien` BOOLEAN DEFAULT FALSE,
    `ly_do_uu_tien` VARCHAR(120) NULL,
    `da_xac_nhan` BOOLEAN DEFAULT TRUE,
    `trang_thai` ENUM('waiting', 'in-progress', 'completed', 'cancelled') DEFAULT 'waiting',
    `hien_thi_ben_bac_si` BOOLEAN NOT NULL DEFAULT TRUE,
    `ly_do_huy_luot` VARCHAR(255) NULL,
    `ma_nhan_vien_tiep_nhan` BIGINT NULL,
    `ngay_hang_doi` DATE NOT NULL,
    UNIQUE KEY `uk_ngay_stt` (`ngay_hang_doi`, `so_thu_tu`),
    CONSTRAINT `fk_hd_benhnhi` FOREIGN KEY (`ma_benh_nhi_id`) REFERENCES `ho_so_benh_nhi` (`ma_benh_nhi_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 4: BENH AN DIEN TU & DICH VU CAN LAM SANG (EMR CORE)
-- ===================================================================================

-- Bang 10: Benh an dien tu EMR
-- Da loai bo cot thua: ma_benh_quoc_te_icd10 (ICD-10 luu trong ket_luan_chan_doan / du_thao_kham_benh)
CREATE TABLE `benh_an_dien_tu_emr` (
    `ma_benh_an_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_dot_kham` VARCHAR(30) NOT NULL UNIQUE,
    `ma_nhom_kham` VARCHAR(30) NULL,
    `ma_phieu_hen_id` BIGINT NULL,
    `ma_benh_nhi_id` BIGINT NOT NULL,
    `ma_bac_si_id` BIGINT NOT NULL,
    `ma_buong_kham_id` INT NOT NULL,
    `can_nang_thuc_te_kg` DECIMAL(5, 2) NULL,
    `chieu_cao_cm` DECIMAL(5, 1) NULL,
    `than_nhiet_do_c` DECIMAL(3, 1) NULL DEFAULT NULL,
    `nhip_tho` INT NULL,
    `chi_so_mo_rong` TEXT NULL COMMENT 'Chi so sinh hieu bo sung dong bo tu hang doi',
    `ket_luan_chan_doan` VARCHAR(255) NOT NULL DEFAULT '',
    `trieu_chung_lam_sang` TEXT NULL,
    `ghi_chu_tiep_don` TEXT NULL,
    `ghi_chu_khach_hang` TEXT NULL,
    `ghi_chu_kham` TEXT NULL,
    `loi_dan_do_bac_si` TEXT NULL,
    `ngay_hen_tai_kham` DATE NULL,
    `buoi_tai_kham` ENUM('SANG', 'CHIEU', 'TOI', 'KHONG') DEFAULT 'SANG',
    `trang_thai_ca` ENUM('CHO_KHAM', 'DANG_KHAM', 'CHO_CLS', 'DA_CO_KQ_CLS', 'HOAN_TAT', 'DA_HUY') DEFAULT 'CHO_KHAM',
    `hien_thi_ben_bac_si` BOOLEAN NOT NULL DEFAULT TRUE COMMENT '0 khi bi Le tan huy luot',
    `chi_phi_kham_bac_si` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `chi_tiet_thanh_toan` LONGTEXT NULL,
    `co_khoa_benh_an` BOOLEAN DEFAULT FALSE,
    `la_du_thao_nhap` BOOLEAN DEFAULT FALSE,
    `du_thao_kham_benh` LONGTEXT NULL,
    `thoi_diem_kham` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_emr_phieuhen` FOREIGN KEY (`ma_phieu_hen_id`) REFERENCES `phieu_hen_kham` (`ma_phieu_hen_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_emr_benhnhi` FOREIGN KEY (`ma_benh_nhi_id`) REFERENCES `ho_so_benh_nhi` (`ma_benh_nhi_id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_emr_bacsi` FOREIGN KEY (`ma_bac_si_id`) REFERENCES `ho_so_bac_si` (`ma_bac_si_id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_emr_buong` FOREIGN KEY (`ma_buong_kham_id`) REFERENCES `buong_kham` (`ma_buong_kham_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Bang 11: Danh muc Dich vu Ky thuat & Can lam sang
CREATE TABLE `danh_muc_dich_vu` (
    `ma_dich_vu_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_ky_hieu_dich_vu` VARCHAR(20) NOT NULL UNIQUE,
    `ten_dich_vu_ky_thuat` VARCHAR(150) NOT NULL,
    `nhom_dich_vu` VARCHAR(60) DEFAULT 'Can lam sang',
    `buong_mac_dinh` VARCHAR(50) DEFAULT 'PK202',
    `don_gia_niem_yet` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `trang_thai_ap_dung` BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Bang 12: Chi dinh Dich vu CLS & Thu thuat
CREATE TABLE `chi_dinh_dich_vu` (
    `ma_chi_dinh_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_benh_an_id` BIGINT NOT NULL,
    `ma_dich_vu_id` INT NOT NULL,
    `ma_buong_thuc_hien` VARCHAR(50) DEFAULT 'PK202',
    `bac_si_thuc_hien` VARCHAR(100) NULL,
    `ghi_chu_yeu_cau` VARCHAR(255) NULL,
    `so_luong_thuc_hien` INT DEFAULT 1,
    `don_gia_tai_thoi_diem_kham` DECIMAL(12, 2) NOT NULL,
    `thanh_tien_dich_vu` DECIMAL(12, 2) NOT NULL,
    `ket_qua_xet_nghiem_test` VARCHAR(255) NULL,
    `ghi_chu_cls` TEXT NULL,
    `nguoi_cap_nhat` VARCHAR(100) NULL,
    `thoi_gian_cap_nhat` DATETIME NULL,
    `trang_thai_thuc_hien` ENUM('DA_CHI_DINH', 'DANG_THUC_HIEN', 'HOAN_TAT', 'DA_HUY') DEFAULT 'DA_CHI_DINH',
    CONSTRAINT `fk_chidinh_emr` FOREIGN KEY (`ma_benh_an_id`) REFERENCES `benh_an_dien_tu_emr` (`ma_benh_an_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_chidinh_dichvu` FOREIGN KEY (`ma_dich_vu_id`) REFERENCES `danh_muc_dich_vu` (`ma_dich_vu_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 5: NHA THUOC, DON THUOC & KHO DUOC FEFO
-- ===================================================================================

-- Bang 13: Danh muc Thuoc nhi khoa
CREATE TABLE `danh_muc_thuoc` (
    `ma_thuoc_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_thuoc` VARCHAR(30) NOT NULL UNIQUE,
    `ten_biet_duoc_thuong_mai` VARCHAR(150) NOT NULL,
    `ten_hoat_chat_chinh` VARCHAR(150) NOT NULL,
    `nhom_thuoc` VARCHAR(80) DEFAULT 'Nhi khoa',
    `don_vi_tinh` VARCHAR(30) DEFAULT 'Goi',
    `dang_bao_che_thuoc` ENUM('SIRO_NUOC', 'BOT_PHA_HON_DICH', 'VIEN_NEN', 'ONG_UONG') NOT NULL DEFAULT 'BOT_PHA_HON_DICH',
    `nong_do_hoat_chat_mg_ml` DECIMAL(6, 2) NULL,
    `dinh_muc_lieu_chuan_mg_kg` DECIMAL(6, 2) NULL,
    `huong_dan_mac_dinh` VARCHAR(255) NULL,
    `gia_ban_le_niem_yet` DECIMAL(12, 2) NOT NULL,
    `trang_thai_luu_hanh` BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Bang 14: Kho Duoc quan ly theo So Lo & Han dung (FEFO)
CREATE TABLE `kho_duoc_so_lo_han_dung` (
    `ma_lo_kho_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_thuoc_id` BIGINT NOT NULL,
    `so_lo_san_xuat` VARCHAR(50) NOT NULL,
    `han_su_dung_fefo` DATE NOT NULL,
    `so_luong_ton_kho_thuc_te` INT NOT NULL DEFAULT 0,
    `trang_thai_lo_thuoc` ENUM('KHA_DUNG', 'HET_HAN', 'DA_HUY') DEFAULT 'KHA_DUNG',
    INDEX `idx_kho_fefo` (`ma_thuoc_id`, `han_su_dung_fefo`),
    CONSTRAINT `fk_kholo_thuoc` FOREIGN KEY (`ma_thuoc_id`) REFERENCES `danh_muc_thuoc` (`ma_thuoc_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Bang 15: Don thuoc Dien tu & Cap phat quay Duoc
CREATE TABLE `don_thuoc_dien_tu` (
    `ma_don_thuoc_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_don_thuoc` VARCHAR(30) NOT NULL UNIQUE,
    `ma_benh_an_id` BIGINT NOT NULL,
    `tong_tien_thuoc_trong_don` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `trang_thai_cap_phat` ENUM('CHO_THANH_TOAN', 'CHO_CAP_PHAT', 'DA_CAP_PHAT', 'THIEU_THUOC') DEFAULT 'CHO_THANH_TOAN',
    `nguoi_cap_thuoc` VARCHAR(100) NULL,
    `thoi_gian_cap_phat` DATETIME NULL,
    `ghi_chu_duoc` VARCHAR(255) NULL,
    `thoi_diem_ke_don` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donthuoc_emr` FOREIGN KEY (`ma_benh_an_id`) REFERENCES `benh_an_dien_tu_emr` (`ma_benh_an_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Bang 16: Chi tiet Thuoc trong Don
CREATE TABLE `chi_tiet_don_thuoc` (
    `ma_chi_tiet_don_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_don_thuoc_id` BIGINT NOT NULL,
    `ma_thuoc_id` BIGINT NOT NULL,
    `ma_lo_kho_id` BIGINT NULL,
    `so_luong_cap_phat` INT NOT NULL,
    `don_gia_tai_thoi_diem_ke` DECIMAL(12, 2) NOT NULL,
    `lieu_uong_mot_lan_tinh_ml` VARCHAR(100) NOT NULL,
    `tan_suat_uong_trong_ngay` VARCHAR(100) NOT NULL,
    `so_ngay_uong_thuoc` INT NOT NULL DEFAULT 3,
    `duoc_chon_mua` BOOLEAN DEFAULT TRUE,
    `thanh_tien_dong_thuoc` DECIMAL(12, 2) NOT NULL,
    CONSTRAINT `fk_ctdon_donthuoc` FOREIGN KEY (`ma_don_thuoc_id`) REFERENCES `don_thuoc_dien_tu` (`ma_don_thuoc_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ctdon_thuoc` FOREIGN KEY (`ma_thuoc_id`) REFERENCES `danh_muc_thuoc` (`ma_thuoc_id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ctdon_kholo` FOREIGN KEY (`ma_lo_kho_id`) REFERENCES `kho_duoc_so_lo_han_dung` (`ma_lo_kho_id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Bang 17: Don thuoc mau chuan y khoa
CREATE TABLE `don_thuoc_mau` (
    `ma_mau_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ten_phac_do` VARCHAR(150) NOT NULL,
    `nhom_benh` VARCHAR(100) NOT NULL,
    `danh_sach_thuoc` TEXT NOT NULL,
    `loi_dan_mau` TEXT NULL
) ENGINE=InnoDB;

-- Bang 18: Nhat ky xuat huy kho FEFO
CREATE TABLE `nhat_ky_xuat_huy_kho` (
    `ma_huy_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_lo_kho_id` BIGINT NULL,
    `ten_thuoc` VARCHAR(150) NOT NULL,
    `so_lo` VARCHAR(50) NOT NULL,
    `so_luong_huy` INT NOT NULL,
    `ly_do_huy` VARCHAR(255) NOT NULL,
    `nguoi_thuc_hien` VARCHAR(100) NOT NULL,
    `thoi_gian_huy` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 6: VAT TU TIEU HAO (THEO DOI KHO), HOA DON VIEN PHI & PHAN HOI
-- ===================================================================================

-- Bang 19: Vat tu y te tieu hao
CREATE TABLE `vat_tu_y_te` (
    `ma_vat_tu_id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_ky_hieu_vat_tu` VARCHAR(20) NOT NULL UNIQUE,
    `ten_vat_tu` VARCHAR(150) NOT NULL,
    `nhom_vat_tu` VARCHAR(80) DEFAULT 'Vat tu chung',
    `don_vi_tinh` VARCHAR(30) DEFAULT 'Chiec',
    `so_luong_mac_dinh` INT DEFAULT 1,
    `don_gia` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `ton_kho` INT NOT NULL DEFAULT 100,
    `trang_thai_ap_dung` BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Bang 20: Dinh muc Vat tu gan voi Dich vu
CREATE TABLE `dich_vu_vat_tu` (
    `ma_lien_ket_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dich_vu_id` INT NOT NULL,
    `ma_vat_tu_id` INT NOT NULL,
    `so_luong_mac_dinh` INT NOT NULL DEFAULT 1,
    `bat_buoc` BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY `uk_dv_vt` (`ma_dich_vu_id`, `ma_vat_tu_id`),
    CONSTRAINT `fk_dvvt_dichvu` FOREIGN KEY (`ma_dich_vu_id`) REFERENCES `danh_muc_dich_vu` (`ma_dich_vu_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dvvt_vattu` FOREIGN KEY (`ma_vat_tu_id`) REFERENCES `vat_tu_y_te` (`ma_vat_tu_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Bang 21: Chi tiet vat tu su dung trong ca kham (phuc vu tru ton kho vat tu)
CREATE TABLE `chi_tiet_vat_tu_emr` (
    `ma_ct_vat_tu_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_benh_an_id` BIGINT NOT NULL,
    `ma_vat_tu_id` INT NOT NULL,
    `so_luong` INT NOT NULL DEFAULT 1,
    `don_gia` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `thanh_tien` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_ctvt_emr` FOREIGN KEY (`ma_benh_an_id`) REFERENCES `benh_an_dien_tu_emr` (`ma_benh_an_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ctvt_vt` FOREIGN KEY (`ma_vat_tu_id`) REFERENCES `vat_tu_y_te` (`ma_vat_tu_id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Bang 22: Hoa don vien phi (Chi tinh Kham + CLS + Thuoc; vat tu tieu hao khong tinh len hoa don)
CREATE TABLE `hoa_don_vien_phi` (
    `ma_hoa_don_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_dinh_danh_hoa_don` VARCHAR(30) NOT NULL UNIQUE,
    `ma_nhom_kham` VARCHAR(30) NULL,
    `ma_benh_an_id` BIGINT NOT NULL,
    `ma_thu_ngan_nguoi_dung_id` BIGINT NULL,
    `tien_kham_bac_si` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `tien_dich_vu_ky_thuat` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `tien_vat_tu_tieu_hao` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Mac dinh 0 (vat tu di kem khong tinh phi hoa don)',
    `tien_thuoc_phong_kham` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `tong_tien_phai_thanh_toan` DECIMAL(12, 2) NOT NULL,
    `tien_hoan_tra` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Chi hoan tien thuoc',
    `hinh_thuc_thanh_toan` ENUM('VIETQR_CHUYEN_KHOAN', 'TIEN_MAT_TAI_QUAY', 'THE_NGAN_HANG') DEFAULT 'VIETQR_CHUYEN_KHOAN',
    `trang_thai_thanh_toan` ENUM('CHO_THANH_TOAN', 'DA_THANH_TOAN', 'CHO_DUYET_HUY', 'DA_HUY', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN') DEFAULT 'CHO_THANH_TOAN',
    `ly_do_huy_hoan` VARCHAR(255) NULL,
    `ghi_chu_quan_tri` VARCHAR(255) NULL,
    `chi_tiet_hoa_don` LONGTEXT NULL,
    `thoi_diem_xac_nhan_thu_tien` DATETIME NULL,
    CONSTRAINT `fk_hoadon_emr` FOREIGN KEY (`ma_benh_an_id`) REFERENCES `benh_an_dien_tu_emr` (`ma_benh_an_id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_hoadon_thungan` FOREIGN KEY (`ma_thu_ngan_nguoi_dung_id`) REFERENCES `nguoi_dung` (`ma_nguoi_dung_id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Bang 23: Danh gia & Phan hoi sau kham
CREATE TABLE `danh_gia_va_phan_hoi` (
    `ma_phan_hoi_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_benh_an_id` BIGINT NULL,
    `ma_phu_huynh_nguoi_dung_id` BIGINT NOT NULL,
    `ma_bac_si_id` BIGINT NULL,
    `loai_phan_hoi` ENUM('DANH_GIA_SAO_CONG_KHAI', 'KHIEU_NAI_BAO_MAT') NOT NULL DEFAULT 'DANH_GIA_SAO_CONG_KHAI',
    `chu_de_khieu_nai` VARCHAR(100) NULL,
    `so_sao_danh_gia` TINYINT NULL,
    `tieu_chi_danh_gia` TEXT NULL,
    `noi_dung_nhan_xet` TEXT NOT NULL,
    `phan_hoi_quan_tri` TEXT NULL,
    `thong_tin_bo_sung` LONGTEXT NULL,
    `trang_thai_kiem_duyet` ENUM('CHO_DUYET', 'DA_DUYET', 'TU_CHOI_AN', 'DANG_XU_LY', 'DA_GIAI_QUYET') DEFAULT 'CHO_DUYET',
    `thoi_diem_gui_phan_hoi` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_phanhoi_emr` FOREIGN KEY (`ma_benh_an_id`) REFERENCES `benh_an_dien_tu_emr` (`ma_benh_an_id`) ON DELETE SET NULL,
    CONSTRAINT `fk_phanhoi_phuhuynh` FOREIGN KEY (`ma_phu_huynh_nguoi_dung_id`) REFERENCES `nguoi_dung` (`ma_nguoi_dung_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_phanhoi_bacsi` FOREIGN KEY (`ma_bac_si_id`) REFERENCES `ho_so_bac_si` (`ma_bac_si_id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ===================================================================================
-- NHOM 7: HE THONG, THONG BAO, CAU HINH & TRO LY AI
-- ===================================================================================

-- Bang 24: Nhat ky phan quyen nhan su
CREATE TABLE `nhat_ky_phan_quyen` (
    `ma_log_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `nguoi_thuc_hien` VARCHAR(100) NOT NULL,
    `doi_tuong_nhan_su` VARCHAR(100) NOT NULL,
    `hanh_dong` TEXT NOT NULL,
    `thoi_gian` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bang 25: Thong bao lien thong da vai tro
CREATE TABLE `thong_bao` (
    `ma_thong_bao_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `ma_tai_khoan_nhan` BIGINT NULL,
    `so_dien_thoai_nhan` VARCHAR(15) NULL,
    `vai_tro_nhan` VARCHAR(30) DEFAULT 'ALL',
    `tieu_de` VARCHAR(180) NOT NULL,
    `noi_dung` TEXT NOT NULL,
    `kenh_gui` VARCHAR(50) DEFAULT 'He thong',
    `da_doc` BOOLEAN DEFAULT FALSE,
    `thoi_gian` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bang 26: Cau hinh he thong & metadata WorkflowStore
CREATE TABLE `cau_hinh_he_thong` (
    `khoa_cau_hinh` VARCHAR(80) PRIMARY KEY,
    `gia_tri` LONGTEXT NOT NULL
) ENGINE=InnoDB;

-- Bang 27: Cau hinh 3 ca kham dong
CREATE TABLE `cau_hinh_ca_kham` (
    `ma_ca` VARCHAR(20) PRIMARY KEY,
    `ten_ca` VARCHAR(60) NOT NULL,
    `gio_bat_dau` VARCHAR(5) NOT NULL,
    `gio_ket_thuc` VARCHAR(5) NOT NULL,
    `do_dai_khung_phut` INT NOT NULL DEFAULT 60,
    `dang_ap_dung` BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- [DA LOAI BO] Bang cau_hinh_chi_so_do (0 dong du lieu, khong co UI Admin quan ly)

-- Bang 28: Lich su hoi thoai Tro ly AI KidBot
CREATE TABLE `lich_su_chat_ai` (
    `ma_chat_id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `session_key` VARCHAR(100) NOT NULL,
    `vai_tro_gui` ENUM('user', 'assistant') NOT NULL,
    `noi_dung` TEXT NOT NULL,
    `thoi_gian` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- [DA LOAI BO] Bang diem_danh_ca_lam (0 giao dien su dung trong views/js)

-- ===================================================================================
-- DU LIEU KHOI TAO DONG BO 100% VOI PHIEN BAN CODE MOI NHAT
-- ===================================================================================

INSERT INTO `vai_tro` (`ma_vai_tro_id`, `ten_ma_vai_tro`, `ten_hien_thi`, `mo_ta_quyen_han`) VALUES
(1, 'ADMIN', 'Quản trị viên', 'Toàn quyền quản lý phòng khám'),
(2, 'BAC_SI', 'Bác sĩ Nhi khoa', 'Khám lâm sàng, chỉ định CLS, kê đơn Smart Dosing'),
(3, 'LE_TAN', 'Nhân viên Lễ tân & Thu ngân', 'Tiếp đón, hàng đợi, xếp ca, thu ngân VietQR'),
(4, 'DUOC_SI', 'Dược sĩ Quầy thuốc', 'Cấp phát thuốc FEFO & kiểm kê lô thuốc'),
(5, 'PHU_HUYNH', 'Phụ huynh / Khách hàng', 'Đặt lịch khám, bệnh án điện tử, thanh toán viện phí');

INSERT INTO `chuyen_khoa` (`ma_chuyen_khoa_id`, `ten_chuyen_khoa`, `mo_ta_chuyen_khoa`) VALUES
(1, 'Nhi Tổng Quát', 'Khám và điều trị bệnh lý nhi thông thường, sốt cấp tính, hạn chế kháng sinh'),
(2, 'Hô Hấp & Tai Mũi Họng', 'Nội soi ống mềm, điều trị viêm phế quản, hen phế quản, viêm tai giữa'),
(3, 'Tiêu Hóa & Dinh Dưỡng', 'Rối loạn tiêu hóa, đánh giá Z-Score WHO, tư vấn vi chất dinh dưỡng'),
(4, 'Cận Lâm Sàng & Thủ Thuật', 'Test nhanh Cúm A/B, RSV, khí dung và hút đờm mũi trẻ em');

INSERT INTO `nguoi_dung` (`ma_nguoi_dung_id`, `ten_dang_nhap`, `so_dien_thoai`, `moi_quan_he`, `so_cccd`, `mat_khau_ma_hoa`, `ho_va_ten`, `email_lien_he`, `dia_chi`, `gioi_tinh`, `ngay_sinh`, `ma_vai_tro_id`, `chuc_danh_hien_thi`, `phong_mac_dinh`, `quyen_han`, `trang_thai_hoat_dong`) VALUES
(1, 'admin', '0909999000', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'Trần Hoàng Phúc (Admin)', 'admin@KidCare.vn', '86 Hoa Lan, Q. Phú Nhuận, TP.HCM', 'NAM', '1985-06-15', 1, 'Quản trị viên Hệ thống', '', '{"adm_dashboard":true,"adm_settings":true,"adm_rbac":true,"adm_impersonate":true,"adm_pharmacy_view":true,"adm_pharmacy_add":true,"adm_pharmacy_import":true,"adm_pharmacy_edit":true,"adm_pharmacy_dispose":true,"adm_services_view":true,"adm_services_add":true,"adm_services_edit":true,"adm_services_delete":true,"adm_supplies_view":true,"adm_supplies_add":true,"adm_supplies_edit":true,"adm_supplies_delete":true,"adm_staff_view":true,"adm_staff_add":true,"adm_staff_edit":true,"adm_staff_lock":true,"adm_shifts":true,"adm_customers_view":true,"adm_customers_account_add":true,"adm_customers_account_edit":true,"adm_customers_account_lock":true,"adm_customers_profile_manage":true,"adm_feedback_view":true,"adm_feedback_reply":true,"adm_feedback_approve_cancel":true,"adm_feedback_approve_refund":true,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(2, 'maihuong', '0909111222', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'PGS.TS.BS Nguyễn Thị Thanh Hà', 'thanhha.bs@KidCare.vn', 'TP.HCM', 'NU', '1978-03-20', 2, 'Giám đốc Chuyên môn - Nhi Tổng Quát', 'PK101', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":true,"doc_patient_info":true,"doc_exam":true,"doc_cls_execute":true,"doc_prescribe":true,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(3, 'quocbao', '0909555666', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'ThS.BS Trần Quốc Bảo', 'quocbao.bs@KidCare.vn', 'TP.HCM', 'NAM', '1984-09-10', 2, 'Bác sĩ Hô hấp & Dinh dưỡng', 'PK102', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":true,"doc_patient_info":true,"doc_exam":true,"doc_cls_execute":true,"doc_prescribe":true,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(4, 'maianh', '0909333444', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'BS.CKII Phạm Minh Thư', 'minhthu.bs@KidCare.vn', 'TP.HCM', 'NU', '1982-12-05', 2, 'Bác sĩ Tai Mũi Họng & CLS', 'PK202', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":true,"doc_patient_info":true,"doc_exam":true,"doc_cls_execute":true,"doc_prescribe":true,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(5, 'thutrang', '0909444555', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'ThS.BS Lê Thu Trang', 'thutrang.bs@KidCare.vn', 'TP.HCM', 'NU', '1986-07-18', 2, 'Bác sĩ Dị ứng & Miễn dịch Nhi', 'PK103', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":true,"doc_patient_info":true,"doc_exam":true,"doc_cls_execute":true,"doc_prescribe":true,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(6, 'lannguyen', '0909777888', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'ĐD. Lê Thị Mai Hương', 'maihuong.dd@KidCare.vn', 'TP.HCM', 'NU', '1992-02-14', 3, 'Điều dưỡng Tiếp đón & Thu ngân', '', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":true,"adm_pharmacy_add":true,"adm_pharmacy_import":true,"adm_pharmacy_edit":true,"adm_pharmacy_dispose":true,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":true,"stf_reception_view":true,"stf_reception_checkin":true,"stf_reception_queue_ops":true,"stf_appointments_view":true,"stf_appointments_create":true,"stf_appointments_edit":true,"stf_appointments_cancel":true,"stf_cashier_view":true,"stf_cashier_create":true,"stf_cashier_pay":true,"stf_cashier_cancel_refund":true,"stf_services_supplies_view":true,"stf_services_supplies_restock":true,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(7, 'hoale', '0909888999', NULL, NULL, '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'DS. Lê Thị Hoa', 'hoale.ds@KidCare.vn', 'TP.HCM', 'NU', '1990-10-22', 4, 'Dược sĩ Quầy thuốc FEFO', '', '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":true,"adm_pharmacy_add":true,"adm_pharmacy_import":true,"adm_pharmacy_edit":true,"adm_pharmacy_dispose":true,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":true,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":false,"cus_records":false,"cus_payments":false,"cus_ai":false}', 1),
(8, 'phuhuynh1', '0987654001', 'Mẹ', '079191001234', '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'Trần Lan Anh', 'lananh.tran@gmail.com', '245 Lê Văn Sỹ, Q.3, TP.HCM', 'NU', '1991-04-12', 5, 'Phụ huynh', NULL, '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":true,"cus_records":true,"cus_payments":true,"cus_ai":true}', 1),
(9, 'phuhuynh2', '0912345678', 'Ba/Bố', '079089004567', '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'Lê Hoàng Tuấn', 'hoangtuan.le@gmail.com', '18 Phan Xích Long, Phú Nhuận, TP.HCM', 'NAM', '1989-08-25', 5, 'Phụ huynh', NULL, '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":true,"cus_records":true,"cus_payments":true,"cus_ai":true}', 1),
(10, 'phuhuynh3', '0988777666', 'Mẹ', '079193007890', '$2y$10$9U3TotNaycFDEjZW3SHhpOZWArb/3936yXyw8qAUuu5cKexdfsGam', 'Phạm Thu Thảo', 'thuthao.pham@gmail.com', '52 Nguyễn Văn Trỗi, Phú Nhuận, TP.HCM', 'NU', '1993-11-08', 5, 'Phụ huynh', NULL, '{"adm_dashboard":false,"adm_settings":false,"adm_rbac":false,"adm_impersonate":false,"adm_pharmacy_view":false,"adm_pharmacy_add":false,"adm_pharmacy_import":false,"adm_pharmacy_edit":false,"adm_pharmacy_dispose":false,"adm_services_view":false,"adm_services_add":false,"adm_services_edit":false,"adm_services_delete":false,"adm_supplies_view":false,"adm_supplies_add":false,"adm_supplies_edit":false,"adm_supplies_delete":false,"adm_staff_view":false,"adm_staff_add":false,"adm_staff_edit":false,"adm_staff_lock":false,"adm_shifts":false,"adm_customers_view":false,"adm_customers_account_add":false,"adm_customers_account_edit":false,"adm_customers_account_lock":false,"adm_customers_profile_manage":false,"adm_feedback_view":false,"adm_feedback_reply":false,"adm_feedback_approve_cancel":false,"adm_feedback_approve_refund":false,"stf_dashboard":false,"stf_reception_view":false,"stf_reception_checkin":false,"stf_reception_queue_ops":false,"stf_appointments_view":false,"stf_appointments_create":false,"stf_appointments_edit":false,"stf_appointments_cancel":false,"stf_cashier_view":false,"stf_cashier_create":false,"stf_cashier_pay":false,"stf_cashier_cancel_refund":false,"stf_services_supplies_view":false,"stf_services_supplies_restock":false,"doc_queue":false,"doc_patient_info":false,"doc_exam":false,"doc_cls_execute":false,"doc_prescribe":false,"cus_booking":true,"cus_records":true,"cus_payments":true,"cus_ai":true}', 1);

INSERT INTO `ho_so_bac_si` (`ma_bac_si_id`, `ma_nguoi_dung_id`, `ma_chuyen_khoa_id`, `so_chung_chi_hanh_nghe`, `hoc_ham_hoc_vi`, `gia_kham_niem_yet`, `trang_thai_realtime`, `diem_danh_gia_sao`, `buong_kham_mac_dinh`, `lich_kham_tuan`) VALUES
(1, 2, 1, 'CCHN-NHI-00128', 'PGS.TS.BS', 200000.00, 'SAN_SANG', 4.95, 'PK101', 'Thứ 2, 4, 6 & Sáng Thứ 7 (08:00 - 17:00)'),
(2, 3, 2, 'CCHN-NHI-00215', 'ThS.BS', 220000.00, 'DANG_KHAM', 4.90, 'PK102', 'Thứ 2 - Thứ 6 (08:00 - 17:30)'),
(3, 4, 4, 'CCHN-TMH-00304', 'BS.CKII', 250000.00, 'SAN_SANG', 4.88, 'PK202', 'Thứ 2 - Thứ 7 (07:30 - 17:00)'),
(4, 5, 3, 'CCHN-DD-00419', 'ThS.BS', 250000.00, 'NGHI_CA', 4.90, 'PK103', 'Thứ 3, 5, 7 (08:00 - 17:00)');

INSERT INTO `buong_kham` (`ma_buong_kham_id`, `ma_dinh_danh_buong`, `ten_buong_kham`, `loai_buong`, `bac_si_phu_trach`, `chuyen_khoa_hien_tai`, `trang_thai_van_hanh`, `benh_nhi_hien_tai`, `trang_thai_buong`) VALUES
(1, 'PK101', 'Phòng Khám Nhi 01 (Tầng 1)', 'KHAM_BENH', 'PGS.TS.BS Nguyễn Thị Thanh Hà', 'Nhi Tổng Quát', 'SAN_SANG', NULL, 1),
(2, 'PK102', 'Phòng Khám Nhi 02 (Tầng 1)', 'KHAM_BENH', 'ThS.BS Trần Quốc Bảo', 'Hô Hấp & Dinh Dưỡng', 'DANG_KHAM', 'Bé Phạm Gia Huy', 1),
(3, 'PK202', 'Phòng Xét Nghiệm & Nội Soi PK202', 'CAN_LAM_SANG', 'BS.CKII Phạm Minh Thư', 'Tai Mũi Họng & CLS', 'SAN_SANG', NULL, 1),
(4, 'PK103', 'Phòng Khám Dinh Dưỡng PK103', 'KHAM_BENH', 'ThS.BS Lê Thu Trang', 'Dị ứng & Miễn dịch', 'TAM_NGHI', NULL, 1);

INSERT INTO `ca_truc_tuan_mau` (`ma_buong_kham_id`, `thu_trong_tuan`, `ca_sang_bac_si_id`, `ca_chieu_bac_si_id`) VALUES
(1, 2, 1, 1), (1, 3, 1, 1), (1, 4, 1, 1), (1, 5, 1, 1), (1, 6, 1, 1), (1, 7, 1, NULL),
(2, 2, 2, 2), (2, 3, 2, 2), (2, 4, 2, 2), (2, 5, 2, 2), (2, 6, 2, 2),
(3, 2, 3, 3), (3, 3, 3, 3), (3, 4, 3, 3), (3, 5, 3, 3), (3, 6, 3, 3), (3, 7, 3, 3);

INSERT INTO `ho_so_benh_nhi` (`ma_benh_nhi_id`, `ma_dinh_danh_y_te_pid`, `ma_phu_huynh_nguoi_dung_id`, `ho_ten_nguoi_giam_ho`, `so_dien_thoai_tra_cuu`, `moi_quan_he`, `email_lien_he`, `dia_chi`, `so_cccd`, `ho_va_ten_cua_be`, `ho_ten_be_khong_dau`, `ngay_thang_nam_sinh`, `gioi_tinh_cua_be`, `can_nang_kg`, `chieu_cao_cm`, `co_do_tien_su_di_ung`, `benh_nen`, `so_dinh_danh_ca_nhan`, `ghi_chu_ho_so`, `so_lan_kham`, `lan_kham_cuoi`) VALUES
(1, 'PID-2026-001', 8, 'Trần Lan Anh', '0987654001', 'Mẹ', 'lananh.tran@gmail.com', '245 Lê Văn Sỹ, Q.3, TP.HCM', '079191001234', 'Bé Nguyễn Minh Khôi', 'be nguyen minh khoi', '2025-05-14', 'NAM', 11.40, 82.5, 'Dị ứng Đạm sữa bò nhẹ', 'Cơ địa hô hấp nhạy cảm', '079225001122', 'Dị ứng Đạm sữa bò nhẹ; Cơ địa hô hấp nhạy cảm', 4, '2026-11-22'),
(2, 'PID-2026-002', 8, 'Trần Lan Anh', '0987654001', 'Mẹ', 'lananh.tran@gmail.com', '245 Lê Văn Sỹ, Q.3, TP.HCM', '079191001234', 'Bé Nguyễn Minh Châu', 'be nguyen minh chau', '2022-08-20', 'NU', 16.20, 103.0, NULL, NULL, '079322003344', NULL, 3, '2026-11-22'),
(3, 'PID-2026-003', 9, 'Lê Hoàng Tuấn', '0912345678', 'Ba/Bố', 'hoangtuan.le@gmail.com', '18 Phan Xích Long, Phú Nhuận, TP.HCM', '079089004567', 'Bé Lê Bảo Hân', 'be le bao han', '2023-10-12', 'NU', 14.50, 96.0, 'Dị ứng kháng sinh nhóm Penicillin', 'Viêm tai giữa tái phát', '079323005566', 'Dị ứng kháng sinh nhóm Penicillin; Viêm tai giữa tái phát', 2, '2026-10-18'),
(4, 'PID-2026-004', 10, 'Phạm Thu Thảo', '0988777666', 'Mẹ', 'thuthao.pham@gmail.com', '52 Nguyễn Văn Trỗi, Phú Nhuận, TP.HCM', '079193007890', 'Bé Phạm Gia Huy', 'be pham gia huy', '2026-02-10', 'NAM', 9.10, 72.0, NULL, NULL, '079226007788', NULL, 1, '2026-11-29');

INSERT INTO `danh_muc_dich_vu` (`ma_dich_vu_id`, `ma_ky_hieu_dich_vu`, `ten_dich_vu_ky_thuat`, `nhom_dich_vu`, `buong_mac_dinh`, `don_gia_niem_yet`, `trang_thai_ap_dung`) VALUES
(1, 'DV_KHAMNHI', 'Khám Chuyên khoa Nhi Tiêu chuẩn', 'Khám lâm sàng', 'Tại chỗ', 200000.00, 1),
(2, 'DV_NOISOI', 'Nội soi Tai Mũi Họng ống mềm Nhi', 'Cận lâm sàng', 'PK202', 250000.00, 1),
(3, 'DV_TESTCUM', 'Test nhanh virus Cúm A/B tại chỗ', 'Cận lâm sàng', 'PK202', 150000.00, 1),
(4, 'DV_TESTRSV', 'Test nhanh virus hợp bào hô hấp RSV', 'Cận lâm sàng', 'PK202', 180000.00, 1),
(5, 'DV_KHIDUNG', 'Xông khí dung giãn phế quản trẻ em', 'Thủ thuật', 'PK202', 120000.00, 1),
(6, 'DV_HUTDOM', 'Hút rửa mũi xoang áp lực nhẹ', 'Thủ thuật', 'PK202', 80000.00, 1);

INSERT INTO `vat_tu_y_te` (`ma_vat_tu_id`, `ma_ky_hieu_vat_tu`, `ten_vat_tu`, `nhom_vat_tu`, `don_vi_tinh`, `so_luong_mac_dinh`, `don_gia`, `ton_kho`, `trang_thai_ap_dung`) VALUES
(1, 'VT_MATNA', 'Bộ dây thở & Mặt nạ khí dung trẻ em', 'Thủ thuật', 'Bộ', 1, 35000.00, 85, 1),
(2, 'VT_QUETEST', 'Que lấy mẫu dịch tỵ hầu vô trùng', 'Xét nghiệm', 'Que', 1, 0.00, 190, 1),
(3, 'VT_DELUOI', 'Que đè lưỡi gỗ tiệt trùng & Bông gạc', 'Vật tư chung', 'Bộ', 1, 15000.00, 320, 1),
(4, 'VT_ONGHUT', 'Ống hút mũi silicon vô trùng một lần', 'Thủ thuật', 'Cái', 1, 20000.00, 150, 1),
(5, 'VT_GANGTAY', 'Găng tay y tế khám bệnh vô trùng', 'Vật tư chung', 'Đôi', 1, 5000.00, 500, 1);

INSERT INTO `dich_vu_vat_tu` (`ma_dich_vu_id`, `ma_vat_tu_id`, `so_luong_mac_dinh`, `bat_buoc`) VALUES
(1, 3, 1, 0),
(2, 3, 1, 1),
(2, 5, 1, 0),
(3, 2, 1, 1),
(3, 3, 1, 0),
(4, 2, 1, 1),
(4, 3, 1, 0),
(5, 1, 1, 1),
(6, 4, 1, 1),
(6, 3, 1, 0);

INSERT INTO `danh_muc_thuoc` (`ma_thuoc_id`, `ma_dinh_danh_thuoc`, `ten_biet_duoc_thuong_mai`, `ten_hoat_chat_chinh`, `nhom_thuoc`, `don_vi_tinh`, `dang_bao_che_thuoc`, `nong_do_hoat_chat_mg_ml`, `dinh_muc_lieu_chuan_mg_kg`, `huong_dan_mac_dinh`, `gia_ban_le_niem_yet`, `trang_thai_luu_hanh`) VALUES
(1, 'MED01', 'Hapacol 150mg (Gói sủi vị cam)', 'Paracetamol', 'Hạ sốt - Giảm đau', 'Gói', 'BOT_PHA_HON_DICH', NULL, 15.00, 'Pha nước ấm uống khi sốt >= 38.5°C, cách 4-6 giờ', 5000.00, 1),
(2, 'MED02', 'Siro Doliprane 2.4% (100ml)', 'Paracetamol', 'Hạ sốt - Giảm đau', 'Chai', 'SIRO_NUOC', 24.00, 15.00, 'Bơm theo vạch cân nặng (kg) mỗi 6 giờ khi sốt', 115000.00, 1),
(3, 'MED03', 'Augmentin 250mg/31.25mg', 'Amoxicillin + Clavulanic (Penicillin)', 'Kháng sinh', 'Gói', 'BOT_PHA_HON_DICH', NULL, 25.00, 'Uống ngay trước ăn, sáng và tối cách nhau 12 giờ', 12000.00, 1),
(4, 'MED04', 'Men vi sinh Enterogermina 2 tỷ', 'Bacillus clausii', 'Tiêu hóa', 'Ống', 'ONG_UONG', NULL, NULL, 'Uống 1-2 ống/ngày, lắc kỹ trước khi uống', 9000.00, 1),
(5, 'MED05', 'Nước muối sinh lý Fysoline (Tép hồng)', 'NaCl 0.9%', 'Vệ sinh mũi họng', 'Hộp 20 tép', 'SIRO_NUOC', NULL, NULL, 'Nhỏ rửa mũi 2-3 lần/ngày trước khi ăn', 130000.00, 1),
(6, 'MED06', 'Siro Ho Thảo Dược Prospan (100ml)', 'Cao lá thường xuân', 'Hô hấp', 'Chai', 'SIRO_NUOC', NULL, NULL, 'Trẻ dưới 6 tuổi uống 2.5 ml x 2-3 lần/ngày sau ăn', 185000.00, 1);

INSERT INTO `kho_duoc_so_lo_han_dung` (`ma_lo_kho_id`, `ma_thuoc_id`, `so_lo_san_xuat`, `han_su_dung_fefo`, `so_luong_ton_kho_thuc_te`, `trang_thai_lo_thuoc`) VALUES
(1, 1, 'LO-HP-2026A', '2026-12-28', 45, 'KHA_DUNG'),
(2, 2, 'LO-DL-2027B', '2027-08-15', 68, 'KHA_DUNG'),
(3, 3, 'LO-AG-2027A', '2027-01-10', 14, 'KHA_DUNG'),
(4, 4, 'LO-EG-2027D', '2027-11-20', 92, 'KHA_DUNG'),
(5, 5, 'LO-FY-2028E', '2028-03-01', 120, 'KHA_DUNG'),
(6, 6, 'LO-PS-2027F', '2027-09-12', 8, 'KHA_DUNG');

INSERT INTO `don_thuoc_mau` (`ten_phac_do`, `nhom_benh`, `danh_sach_thuoc`, `loi_dan_mau`) VALUES
('Viêm mũi họng cấp / Sốt siêu vi', 'Hô hấp trên', '[{"med_id":1,"qty":8,"usage":"Uống khi sốt >= 38.5 độ C"},{"med_id":5,"qty":1,"usage":"Rửa mũi trước ăn"}]', 'Bù đủ nước, theo dõi nhiệt độ mỗi 4 giờ.'),
('Viêm phế quản co thắt nhẹ', 'Hô hấp dưới', '[{"med_id":6,"qty":1,"usage":"Uống 2.5ml x 3 lần/ngày"},{"med_id":2,"qty":1,"usage":"Hạ sốt theo cân nặng"}]', 'Tái khám ngay nếu thở nhanh, rút lõm lồng ngực.'),
('Rối loạn tiêu hóa cấp', 'Tiêu hóa', '[{"med_id":4,"qty":10,"usage":"Uống 1 ống x 2 lần/ngày"}]', 'Ăn thức ăn mềm dễ tiêu, bù Oresol.');

INSERT INTO `phieu_hen_kham` (`ma_phieu_hen_id`, `ma_dat_lich_checkin`, `ma_tai_khoan_phu_huynh`, `ma_benh_nhi_id`, `ho_ten_nguoi_giam_ho`, `so_dien_thoai_dat`, `ma_bac_si_id`, `ma_buong_kham_id`, `kenh_dat_lich`, `hinh_thuc_kham`, `ngay_hen_kham`, `khung_gio_hen`, `trieu_chung_ban_dau`, `ghi_chu_khach_hang`, `muc_do_uu_tien`, `ly_do_uu_tien`, `so_thu_tu_tiep_don`, `trang_thai_lich_hen`) VALUES
(1, 'BOOK-9012', 8, 1, 'Trần Lan Anh', '0987654001', 1, 1, 'WEB_ONLINE', 'DICH_DANH_BAC_SI', CURRENT_DATE, '09:00:00', 'Bé sốt 38.6°C từ chiều, ho khan về đêm', 'Bé hay nôn trớ khi uống thuốc gói, nhờ bác sĩ ưu tiên tư vấn siro.', 1, 'Sốt cao >= 38.5°C', 1, 'DA_CHECK_IN'),
(2, 'BOOK-9015', 9, 3, 'Lê Hoàng Tuấn', '0912345678', 3, 3, 'TAI_QUAY_OFFLINE', 'DICH_DANH_BAC_SI', CURRENT_DATE, '14:00:00', 'Đau tai phải, ho có đờm về đêm', 'Bé có tiền sử dị ứng Penicillin, phụ huynh đã nhắc quầy.', 0, NULL, NULL, 'DA_XAC_NHAN'),
(3, 'BOOK-9008', 10, 4, 'Phạm Thu Thảo', '0988777666', 2, 2, 'WEB_ONLINE', 'DICH_DANH_BAC_SI', CURRENT_DATE, '08:00:00', 'Khò khè nhẹ, sổ mũi 2 ngày', NULL, 0, NULL, 2, 'HOAN_TAT'),
(4, 'BOOK-8995', 8, 2, 'Trần Lan Anh', '0987654001', 1, 1, 'WEB_ONLINE', 'DICH_DANH_BAC_SI', DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY), '09:00:00', 'Rối loạn tiêu hóa nhẹ sau ăn', NULL, 0, NULL, 1, 'HOAN_TAT');

INSERT INTO `benh_an_dien_tu_emr` (`ma_benh_an_id`, `ma_dinh_danh_dot_kham`, `ma_phieu_hen_id`, `ma_benh_nhi_id`, `ma_bac_si_id`, `ma_buong_kham_id`, `can_nang_thuc_te_kg`, `chieu_cao_cm`, `than_nhiet_do_c`, `nhip_tho`, `chi_so_mo_rong`, `ket_luan_chan_doan`, `trieu_chung_lam_sang`, `ghi_chu_tiep_don`, `ghi_chu_khach_hang`, `ghi_chu_kham`, `loi_dan_do_bac_si`, `ngay_hen_tai_kham`, `buoi_tai_kham`, `trang_thai_ca`, `co_khoa_benh_an`, `la_du_thao_nhap`, `thoi_diem_kham`) VALUES
(1, 'EMR-2026-001', 1, 1, 1, 1, 11.40, 82.5, 38.6, 32, '{"spo2":"98%"}', 'J00 - Viêm mũi họng cấp / Theo dõi Cúm A', 'Sốt 38.6°C, ho khan về đêm, họng xung huyết đỏ nhẹ', 'Triage ưu tiên sốt >= 38.5°C tại quầy lúc 08:55', 'Bé hay nôn trớ khi uống thuốc gói, nhờ bác sĩ ưu tiên tư vấn siro.', 'Họng đỏ nhẹ, phổi chưa có ran ẩm, đã test nhanh Cúm A', 'Theo dõi sốt mỗi 4 giờ, cho uống đủ nước ấm.', DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY), 'SANG', 'DA_CO_KQ_CLS', 0, 1, CURRENT_TIMESTAMP),
(2, 'EMR-2026-002', 3, 4, 2, 2, 9.10, 72.0, 37.2, 36, '{"spo2":"98%"}', 'J21 - Viêm tiểu phế quản cấp mức độ nhẹ', 'Khò khè nhẹ, sổ mũi 2 ngày', 'Tiếp đón đặt lịch online', NULL, 'Phổi ran rít rải rác nhẹ', 'Rửa mũi nước muối sinh lý trước khi bú.', DATE_ADD(CURRENT_DATE, INTERVAL 5 DAY), 'SANG', 'HOAN_TAT', 1, 0, CURRENT_TIMESTAMP),
(3, 'EMR-2026-003', 4, 2, 1, 1, 16.20, 103.0, 36.9, 24, '{"spo2":"99%"}', 'A09 - Rối loạn tiêu hóa cấp ở trẻ em', 'Đi ngoài phân lỏng 3 lần sau ăn', NULL, NULL, 'Bụng mềm, không chướng', 'Bù nước Oresol từng ngụm nhỏ, ăn cháo loãng.', NULL, 'KHONG', 'HOAN_TAT', 1, 0, DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)),
(4, 'EMR-2026-000', NULL, 1, 1, 1, 11.10, 81.5, 37.4, 28, '{"spo2":"99%"}', 'J06 - Viêm mũi họng xuất tiết nhẹ', 'Sổ mũi trong 3 ngày, ho nhẹ buổi sáng', 'Khám tái kiểm định kỳ', 'Phụ huynh xin kiểm tra thêm cân nặng.', 'Amidan không sưng mủ, phổi thông khí đều hai bên.', 'Rửa mũi bằng Fysoline trước khi ngủ, uống đủ nước.', NULL, 'KHONG', 'HOAN_TAT', 1, 0, DATE_SUB(CURRENT_DATE, INTERVAL 14 DAY));

INSERT INTO `chi_dinh_dich_vu` (`ma_benh_an_id`, `ma_dich_vu_id`, `ma_buong_thuc_hien`, `bac_si_thuc_hien`, `so_luong_thuc_hien`, `don_gia_tai_thoi_diem_kham`, `thanh_tien_dich_vu`, `ket_qua_xet_nghiem_test`, `nguoi_cap_nhat`, `trang_thai_thuc_hien`) VALUES
(1, 3, 'PK202', 'BS.CKII Phạm Minh Thư', 1, 150000.00, 150000.00, 'Dương tính Cúm A (+) · Ct: 21.4', 'BS.CKII Phạm Minh Thư', 'HOAN_TAT'),
(2, 5, 'PK202', 'BS.CKII Phạm Minh Thư', 1, 120000.00, 120000.00, 'Bé hợp tác tốt, thở êm hơn sau khí dung', 'BS.CKII Phạm Minh Thư', 'HOAN_TAT'),
(4, 2, 'PK202', 'BS.CKII Phạm Minh Thư', 1, 250000.00, 250000.00, 'Niêm mạc mũi phù nề nhẹ, tai sạch', 'BS.CKII Phạm Minh Thư', 'HOAN_TAT');

INSERT INTO `chi_tiet_vat_tu_emr` (`ma_benh_an_id`, `ma_vat_tu_id`, `so_luong`, `don_gia`, `thanh_tien`) VALUES
(2, 1, 1, 0.00, 0.00),
(4, 3, 1, 0.00, 0.00);

INSERT INTO `don_thuoc_dien_tu` (`ma_don_thuoc_id`, `ma_dinh_danh_don_thuoc`, `ma_benh_an_id`, `tong_tien_thuoc_trong_don`, `trang_thai_cap_phat`, `nguoi_cap_thuoc`) VALUES
(1, 'PRES-2026-002', 2, 315000.00, 'CHO_THANH_TOAN', NULL),
(2, 'PRES-2026-003', 3, 90000.00, 'DA_CAP_PHAT', 'DS. Lê Thị Hoa'),
(3, 'PRES-2026-000', 4, 315000.00, 'DA_CAP_PHAT', 'DS. Lê Thị Hoa');

INSERT INTO `chi_tiet_don_thuoc` (`ma_don_thuoc_id`, `ma_thuoc_id`, `ma_lo_kho_id`, `so_luong_cap_phat`, `don_gia_tai_thoi_diem_ke`, `lieu_uong_mot_lan_tinh_ml`, `tan_suat_uong_trong_ngay`, `so_ngay_uong_thuoc`, `duoc_chon_mua`, `thanh_tien_dong_thuoc`) VALUES
(1, 5, 5, 1, 130000.00, '1 tép/lần', 'Sáng, Trưa, Tối trước ăn', 5, 1, 130000.00),
(1, 6, 6, 1, 185000.00, '2.5 ml/lần', 'Sáng & Tối sau ăn', 5, 1, 185000.00),
(2, 4, 4, 10, 9000.00, '1 ống/lần', 'Sáng 1 ống - Chiều 1 ống', 5, 1, 90000.00),
(3, 5, 5, 1, 130000.00, 'Nhỏ mũi 2-3 giọt/bên', 'Sáng, Trưa, Tối trước ăn', 5, 1, 130000.00),
(3, 6, 6, 1, 185000.00, '2.5 ml/lần', 'Uống sau ăn sáng - tối', 5, 1, 185000.00);

INSERT INTO `hoa_don_vien_phi` (`ma_hoa_don_id`, `ma_dinh_danh_hoa_don`, `ma_benh_an_id`, `ma_thu_ngan_nguoi_dung_id`, `tien_kham_bac_si`, `tien_dich_vu_ky_thuat`, `tien_vat_tu_tieu_hao`, `tien_thuoc_phong_kham`, `tong_tien_phai_thanh_toan`, `hinh_thuc_thanh_toan`, `trang_thai_thanh_toan`, `thoi_diem_xac_nhan_thu_tien`) VALUES
(1, 'INV-2026-002', 2, NULL, 220000.00, 120000.00, 0.00, 315000.00, 655000.00, 'VIETQR_CHUYEN_KHOAN', 'CHO_THANH_TOAN', NULL),
(2, 'INV-2026-003', 3, 6, 200000.00, 0.00, 0.00, 90000.00, 290000.00, 'VIETQR_CHUYEN_KHOAN', 'DA_THANH_TOAN', CURRENT_TIMESTAMP),
(3, 'INV-2026-000', 4, 6, 200000.00, 250000.00, 0.00, 315000.00, 765000.00, 'TIEN_MAT_TAI_QUAY', 'DA_THANH_TOAN', DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 14 DAY));

INSERT INTO `hang_doi_kham_benh` (`so_thu_tu`, `ma_benh_nhi_id`, `ma_phieu_hen_id`, `ma_benh_an_id`, `ma_bac_si_id`, `ma_buong_kham_id`, `loai_tiep_nhan`, `gio_hen_goc`, `gio_tiep_nhan`, `muc_do_uu_tien`, `ly_do_uu_tien`, `da_xac_nhan`, `trang_thai`, `hien_thi_ben_bac_si`, `ngay_hang_doi`) VALUES
('Q-01', 1, 1, 1, 1, 1, 'Cổng Phụ huynh', '09:00', '08:55:00', 1, 'Sốt cao 38.6°C', 1, 'waiting', 1, CURRENT_DATE),
('Q-02', 4, 3, 2, 2, 2, 'Cổng Phụ huynh', '08:00', '07:55:00', 0, NULL, 1, 'completed', 1, CURRENT_DATE);

INSERT INTO `danh_gia_va_phan_hoi` (`ma_benh_an_id`, `ma_phu_huynh_nguoi_dung_id`, `ma_bac_si_id`, `loai_phan_hoi`, `so_sao_danh_gia`, `tieu_chi_danh_gia`, `noi_dung_nhan_xet`, `phan_hoi_quan_tri`, `trang_thai_kiem_duyet`) VALUES
(3, 8, 1, 'DANH_GIA_SAO_CONG_KHAI', 5, '{"bac_si":5,"tiep_don":5,"cho_kham":5,"co_so":5}', 'Bác sĩ Hà khám rất nhẹ nhàng, giải thích rõ nguyên nhân bé sốt siêu vi nên không cần dùng kháng sinh.', 'KidCare chân thành cảm ơn gia đình đã tin tưởng!', 'DA_DUYET'),
(2, 10, 2, 'DANH_GIA_SAO_CONG_KHAI', 5, '{"bac_si":5,"tiep_don":4,"cho_kham":5,"co_so":5}', 'Đặt lịch trước nên tới quầy cân đo xong là vào khám ngay.', NULL, 'CHO_DUYET');

INSERT INTO `thong_bao` (`ma_tai_khoan_nhan`, `so_dien_thoai_nhan`, `vai_tro_nhan`, `tieu_de`, `noi_dung`, `kenh_gui`, `da_doc`) VALUES
(8, '0987654001', 'PHU_HUYNH', 'Đã có kết quả Test nhanh Cúm A/B', 'Kết quả CLS cho bé Nguyễn Minh Khôi tại PK202 đã được chuyển về bác sĩ Thanh Hà.', 'Hệ thống', 0),
(10, '0988777666', 'PHU_HUYNH', 'Hóa đơn INV-2026-002 đang chờ thanh toán', 'Lượt khám của bé Phạm Gia Huy đã hoàn tất. Quý phụ huynh có thể mở mục Lịch sử khám & Hóa đơn để quét mã VietQR hoặc thanh toán tại quầy thu ngân.', 'Hệ thống', 0),
(NULL, NULL, 'ADMIN', 'Cảnh báo lô thuốc cận date FEFO', 'Hapacol 150mg (LO-HP-2026A) sắp hết hạn ngày 28/12/2026.', 'Kho Dược FEFO', 0);

INSERT INTO `cau_hinh_ca_kham` (`ma_ca`, `ten_ca`, `gio_bat_dau`, `gio_ket_thuc`, `do_dai_khung_phut`, `dang_ap_dung`) VALUES
('SANG', 'Ca sáng', '08:00', '11:00', 60, 1),
('CHIEU', 'Ca chiều', '14:00', '17:00', 60, 1),
('TOI', 'Ca tối', '18:00', '20:00', 60, 1);

INSERT INTO `cau_hinh_he_thong` (`khoa_cau_hinh`, `gia_tri`) VALUES
('clinic_name', 'Phòng Khám Chuyên Khoa Nhi KidCare'),
('license_no', '08686/HCM-GPHĐ'),
('phone', '1900 8668'),
('email', 'cskh@kidcare.vn'),
('address', 'Số 86 Hoa Lan, Phường 2, Quận Phú Nhuận, TP. Hồ Chí Minh'),
('exam_fee', '200000'),
('morning_hours', '08:00 - 11:00'),
('afternoon_hours', '14:00 - 17:00'),
('evening_hours', '18:00 - 20:00'),
('slot_minutes', '60'),
('max_per_slot', '1'),
('no_show_grace_minutes', '30'),
('fefo_alert_days', '60'),
('low_stock_threshold', '20'),
('vietqr_enabled', '1'),
('vietqr_bank', 'TPBank (TPB)'),
('vietqr_bank_code', 'TPB'),
('vietqr_account', '10004885897'),
('vietqr_owner', 'TRAN QUANG TUAN'),
('vietqr_template', 'compact2'),
('zns_enabled', '1'),
('zns_oa_id', 'KidCare-OA-8668'),
('sms_brandname', 'KidCare');

SET FOREIGN_KEY_CHECKS = 1;
