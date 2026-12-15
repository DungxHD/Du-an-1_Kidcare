<?php
/**
 * Database - Lớp kết nối & điều phối SQL PDO duy nhất cho KidCare / KidCare
 * Ưu tiên MySQL 8.0 (database.sql); tự động chuyển SQLite 3 quan hệ tương đương
 * nếu máy chủ MySQL chưa được cài đặt/khởi chạy trên cổng 3306.
 */
class Database
{
    private static ?PDO $pdo = null;
    private static string $activeDriver = 'mysql';
    private static ?string $connectionError = null;
    private static bool $schemaChecked = false;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = require __DIR__ . '/db_config.php';

        // 1. Thử kết nối MySQL thật trước (kèm thăm dò TCP 150ms & cache 30s tránh trễ 2s/request khi MySQL tắt)
        $mysqlRetryBlocked = (session_status() === PHP_SESSION_ACTIVE)
            && !empty($_SESSION['__kc_mysql_down_until'])
            && time() < (int)$_SESSION['__kc_mysql_down_until'];
        if (($cfg['driver'] ?? 'mysql') === 'mysql' && extension_loaded('pdo_mysql') && !$mysqlRetryBlocked) {
            $m = $cfg['mysql'];
            $errno = 0;
            $errstr = '';
            $sock = @fsockopen((string)$m['host'], (int)$m['port'], $errno, $errstr, 0.15);
            if ($sock) {
                @fclose($sock);
                if (session_status() === PHP_SESSION_ACTIVE) {
                    unset($_SESSION['__kc_mysql_down_until']);
                }
            } else {
                self::$connectionError = $errstr ?: 'MySQL port unreachable';
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['__kc_mysql_down_until'] = time() + 30;
                }
                $m = null;
            }
            if ($m !== null) {
                try {
                    $dsn = sprintf(
                        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                        $m['host'],
                        $m['port'],
                        $m['dbname'],
                        $m['charset']
                    );
                    $pdo = new PDO($dsn, $m['username'], $m['password'], [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 2,
                    ]);
                    self::$pdo = $pdo;
                    self::$activeDriver = 'mysql';
                    self::ensureMysqlSchemaIfEmpty($pdo);
                    self::ensureUpgradedSchema($pdo, 'mysql');
                    return self::$pdo;
                } catch (Throwable $e) {
                    // Thử tạo database từ database.sql nếu chỉ thiếu schema trên MySQL đang chạy
                    if (str_contains($e->getMessage(), 'Unknown database') || str_contains($e->getMessage(), '1049')) {
                        try {
                            $rootDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $m['host'], $m['port'], $m['charset']);
                            $rootPdo = new PDO($rootDsn, $m['username'], $m['password'], [
                                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                PDO::ATTR_TIMEOUT => 2,
                            ]);
                            self::importSqlFile($rootPdo, ROOT_PATH . '/database.sql');
                            return self::pdo();
                        } catch (Throwable $inner) {
                            self::$connectionError = $inner->getMessage();
                        }
                    } else {
                        self::$connectionError = $e->getMessage();
                    }
                }
            }
        }

        // 2. Fallback sang SQLite PDO với cấu trúc bảng quan hệ đồng nhất 100%
        $sqlitePath = $cfg['sqlite']['path'] ?? (APP_PATH . '/data/kidcare.sqlite');
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $needSeed = !file_exists($sqlitePath) || filesize($sqlitePath) === 0;
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        self::$pdo = $pdo;
        self::$activeDriver = 'sqlite';

        if ($needSeed) {
            self::bootstrapSqliteSchema($pdo);
        } else {
            // Đảm bảo bảng tồn tại nếu file rỗng
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='nguoi_dung'")->fetchColumn();
            if ($cnt === 0) {
                self::bootstrapSqliteSchema($pdo);
            }
        }
        self::ensureUpgradedSchema($pdo, 'sqlite');

        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$pdo === null) {
            self::pdo();
        }
        return self::$activeDriver;
    }

    public static function isMysql(): bool
    {
        return self::driver() === 'mysql';
    }

    public static function lastFallbackReason(): ?string
    {
        return self::$connectionError;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public static function fetchValue(string $sql, array $params = [], $default = null)
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int)self::pdo()->lastInsertId();
    }

    public static function beginTransaction(): bool
    {
        $pdo = self::pdo();
        return $pdo->inTransaction() ? false : $pdo->beginTransaction();
    }

    public static function commit(): bool
    {
        $pdo = self::pdo();
        return $pdo->inTransaction() ? $pdo->commit() : false;
    }

    public static function rollBack(): bool
    {
        $pdo = self::pdo();
        return $pdo->inTransaction() ? $pdo->rollBack() : false;
    }

    public static function inTransaction(): bool
    {
        return self::pdo()->inTransaction();
    }

    public static function reseed(): void
    {
        $cfg = require __DIR__ . '/db_config.php';
        if (self::$pdo !== null && self::$activeDriver === 'mysql') {
            self::importSqlFile(self::$pdo, ROOT_PATH . '/database.sql');
            return;
        }
        $sqlitePath = $cfg['sqlite']['path'] ?? (APP_PATH . '/data/kidcare.sqlite');
        self::$pdo = null;
        gc_collect_cycles();
        if (file_exists($sqlitePath) && @unlink($sqlitePath)) {
            self::pdo();
            return;
        }
        // Fallback nếu Windows giữ lock file SQLite: drop tất cả bảng và seed lại trực tiếp
        $pdo = self::pdo();
        if (self::$activeDriver === 'mysql') {
            self::importSqlFile($pdo, ROOT_PATH . '/database.sql');
            return;
        }
        $pdo->exec('PRAGMA foreign_keys = OFF;');
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $t) {
            $pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '""', $t) . '"');
        }
        $pdo->exec('PRAGMA foreign_keys = ON;');
        self::bootstrapSqliteSchema($pdo);
    }

    private static function ensureMysqlSchemaIfEmpty(PDO $pdo): void
    {
        $exists = $pdo->query("SHOW TABLES LIKE 'nguoi_dung'")->fetchColumn();
        if (!$exists) {
            self::importSqlFile($pdo, ROOT_PATH . '/database.sql');
        }
    }

    private static function ensureUpgradedSchema(PDO $pdo, string $driver): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;
        try {
            $hasCol = function (string $tbl, string $col) use ($pdo, $driver): bool {
                if ($driver === 'mysql') {
                    return (bool)$pdo->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'")->fetchColumn();
                }
                $cols = $pdo->query("PRAGMA table_info(\"{$tbl}\")")->fetchAll();
                foreach ($cols as $c) {
                    if (($c['name'] ?? '') === $col) return true;
                }
                return false;
            };
            if ($driver === 'mysql') {
                $colKenh = $pdo->query("SHOW COLUMNS FROM `phieu_hen_kham` LIKE 'kenh_dat_lich'")->fetch(PDO::FETCH_ASSOC);
                if ($colKenh && stripos((string)($colKenh['Type'] ?? ''), 'KHACH_VANG_LAI') === false) {
                    $pdo->exec("ALTER TABLE phieu_hen_kham MODIFY kenh_dat_lich ENUM('WEB_ONLINE','TRO_LY_AI','TAI_QUAY_OFFLINE','KHACH_VANG_LAI') NOT NULL DEFAULT 'WEB_ONLINE'");
                }
                $colHt = $pdo->query("SHOW COLUMNS FROM `phieu_hen_kham` LIKE 'hinh_thuc_kham'")->fetch(PDO::FETCH_ASSOC);
                if ($colHt && stripos((string)($colHt['Type'] ?? ''), 'TAI_KHAM') === false) {
                    $pdo->exec("ALTER TABLE phieu_hen_kham MODIFY hinh_thuc_kham ENUM('DICH_DANH_BAC_SI','KHAM_THUONG','TAI_KHAM') NOT NULL DEFAULT 'DICH_DANH_BAC_SI'");
                }
                $colLog = $pdo->query("SHOW COLUMNS FROM `nhat_ky_phan_quyen` LIKE 'hanh_dong'")->fetch(PDO::FETCH_ASSOC);
                if ($colLog && stripos((string)($colLog['Type'] ?? ''), 'text') === false) {
                    $pdo->exec("ALTER TABLE nhat_ky_phan_quyen MODIFY hanh_dong TEXT NOT NULL");
                }
                $colEmrSt = $pdo->query("SHOW COLUMNS FROM `benh_an_dien_tu_emr` LIKE 'trang_thai_ca'")->fetch(PDO::FETCH_ASSOC);
                if ($colEmrSt && stripos((string)($colEmrSt['Type'] ?? ''), 'DA_HUY') === false) {
                    $pdo->exec("ALTER TABLE benh_an_dien_tu_emr MODIFY trang_thai_ca ENUM('CHO_KHAM','DANG_KHAM','CHO_CLS','DA_CO_KQ_CLS','HOAN_TAT','DA_HUY') NOT NULL DEFAULT 'CHO_KHAM'");
                }
                $colBuoiTk = $pdo->query("SHOW COLUMNS FROM `benh_an_dien_tu_emr` LIKE 'buoi_tai_kham'")->fetch(PDO::FETCH_ASSOC);
                if ($colBuoiTk && stripos((string)($colBuoiTk['Type'] ?? ''), 'TOI') === false) {
                    $pdo->exec("ALTER TABLE benh_an_dien_tu_emr MODIFY buoi_tai_kham ENUM('SANG','CHIEU','TOI','KHONG') DEFAULT 'SANG'");
                }
                $colPatFk = $pdo->query("SHOW COLUMNS FROM `phieu_hen_kham` LIKE 'ma_benh_nhi_id'")->fetch(PDO::FETCH_ASSOC);
                if ($colPatFk && strtoupper((string)($colPatFk['Null'] ?? '')) === 'NO') {
                    $pdo->exec("ALTER TABLE phieu_hen_kham MODIFY ma_benh_nhi_id BIGINT NULL");
                }
                $colCfgVal = $pdo->query("SHOW COLUMNS FROM `cau_hinh_he_thong` LIKE 'gia_tri'")->fetch(PDO::FETCH_ASSOC);
                if ($colCfgVal && stripos((string)($colCfgVal['Type'] ?? ''), 'longtext') === false) {
                    $pdo->exec("ALTER TABLE cau_hinh_he_thong MODIFY gia_tri LONGTEXT NOT NULL");
                }
                $colCanNang = $pdo->query("SHOW COLUMNS FROM `ho_so_benh_nhi` LIKE 'can_nang_kg'")->fetch(PDO::FETCH_ASSOC);
                if ($colCanNang && strtoupper((string)($colCanNang['Null'] ?? '')) === 'NO') {
                    $pdo->exec("ALTER TABLE ho_so_benh_nhi MODIFY can_nang_kg DECIMAL(5,2) NULL");
                }
                $colEmrWeight = $pdo->query("SHOW COLUMNS FROM `benh_an_dien_tu_emr` LIKE 'can_nang_thuc_te_kg'")->fetch(PDO::FETCH_ASSOC);
                if ($colEmrWeight && strtoupper((string)($colEmrWeight['Null'] ?? '')) === 'NO') {
                    $pdo->exec("ALTER TABLE benh_an_dien_tu_emr MODIFY can_nang_thuc_te_kg DECIMAL(5,2) NULL");
                }
                $colEmrTemp = $pdo->query("SHOW COLUMNS FROM `benh_an_dien_tu_emr` LIKE 'than_nhiet_do_c'")->fetch(PDO::FETCH_ASSOC);
                if ($colEmrTemp && strtoupper((string)($colEmrTemp['Null'] ?? '')) === 'NO') {
                    $pdo->exec("ALTER TABLE benh_an_dien_tu_emr MODIFY than_nhiet_do_c DECIMAL(3,1) NULL DEFAULT NULL");
                }
                $colEmrDiag = $pdo->query("SHOW COLUMNS FROM `benh_an_dien_tu_emr` LIKE 'ket_luan_chan_doan'")->fetch(PDO::FETCH_ASSOC);
                if ($colEmrDiag && $colEmrDiag['Default'] === null) {
                    $pdo->exec("ALTER TABLE benh_an_dien_tu_emr MODIFY ket_luan_chan_doan VARCHAR(255) NOT NULL DEFAULT ''");
                }
            } else {
                // SQLite: nếu file DB cũ có phieu_hen_kham.ma_benh_nhi_id NOT NULL -> tái tạo bảng giữ nguyên dữ liệu
                $pkCols = $pdo->query('PRAGMA table_info("phieu_hen_kham")')->fetchAll(PDO::FETCH_ASSOC);
                foreach ($pkCols as $c) {
                    if (($c['name'] ?? '') === 'ma_benh_nhi_id' && (int)($c['notnull'] ?? 0) === 1) {
                        $pdo->exec('PRAGMA foreign_keys = OFF;');
                        $colNames = array_map(fn($x) => '"' . $x['name'] . '"', $pkCols);
                        $colDefs = [];
                        foreach ($pkCols as $x) {
                            $def = '"' . $x['name'] . '" ' . ($x['type'] ?: 'TEXT');
                            if ((int)$x['pk'] === 1) {
                                $def .= ' PRIMARY KEY AUTOINCREMENT';
                            } elseif ($x['name'] !== 'ma_benh_nhi_id' && (int)$x['notnull'] === 1) {
                                $def .= ' NOT NULL';
                            }
                            if ($x['dflt_value'] !== null) {
                                $def .= ' DEFAULT ' . $x['dflt_value'];
                            }
                            $colDefs[] = $def;
                        }
                        $pdo->exec('CREATE TABLE phieu_hen_kham__new (' . implode(', ', $colDefs) . ')');
                        $colsCsv = implode(', ', $colNames);
                        $pdo->exec("INSERT INTO phieu_hen_kham__new ({$colsCsv}) SELECT {$colsCsv} FROM phieu_hen_kham");
                        $pdo->exec('DROP TABLE phieu_hen_kham');
                        $pdo->exec('ALTER TABLE phieu_hen_kham__new RENAME TO phieu_hen_kham');
                        $pdo->exec('PRAGMA foreign_keys = ON;');
                        break;
                    }
                }
            }

            $addColIfMissing = function (string $tbl, string $col, string $mysqlDef, ?string $sqliteDef = null) use ($pdo, $driver, $hasCol): void {
                if (!$hasCol($tbl, $col)) {
                    $def = ($driver === 'mysql') ? $mysqlDef : ($sqliteDef ?? $mysqlDef);
                    $pdo->exec("ALTER TABLE {$tbl} ADD COLUMN {$col} {$def}");
                }
            };

            // Nâng cấp nguoi_dung (đã bỏ so_dien_thoai_phu)
            $addColIfMissing('nguoi_dung', 'moi_quan_he', 'VARCHAR(50) NULL', 'TEXT NULL');
            $addColIfMissing('nguoi_dung', 'so_cccd', 'VARCHAR(20) NULL', 'TEXT NULL');
            $addColIfMissing('nguoi_dung', 'ly_do_khoa', 'VARCHAR(255) NULL', 'TEXT NULL');
            $addColIfMissing('nguoi_dung', 'quyen_han', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('nguoi_dung', 'ngay_sinh', 'DATE NULL', 'TEXT NULL');

            // Nâng cấp ho_so_bac_si (lịch nghỉ có thời hạn)
            $addColIfMissing('ho_so_bac_si', 'nghi_tu', 'DATETIME NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_bac_si', 'nghi_den', 'DATETIME NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_bac_si', 'ly_do_nghi', 'VARCHAR(255) NULL', 'TEXT NULL');

            // Đã loại bỏ cột thừa ca_toi_bac_si_id khỏi ca_truc_tuan_mau

            // Nâng cấp ho_so_benh_nhi (gộp ghi_chu_ho_so, đã bỏ so_dien_thoai_phu)
            $addColIfMissing('ho_so_benh_nhi', 'moi_quan_he', 'VARCHAR(50) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'email_lien_he', 'VARCHAR(120) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'dia_chi', 'VARCHAR(255) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'so_cccd', 'VARCHAR(20) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'ho_ten_be_khong_dau', 'VARCHAR(100) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'so_dinh_danh_ca_nhan', 'VARCHAR(30) NULL', 'TEXT NULL');
            $addColIfMissing('ho_so_benh_nhi', 'ghi_chu_ho_so', 'TEXT NULL', 'TEXT NULL');

            // Nâng cấp phieu_hen_kham
            $addColIfMissing('phieu_hen_kham', 'ma_nhom_dat_lich', 'VARCHAR(30) NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'ma_tai_khoan_phu_huynh', 'BIGINT NULL', 'INTEGER NULL');
            $addColIfMissing('phieu_hen_kham', 'ho_ten_nguoi_giam_ho', 'VARCHAR(100) NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'so_dien_thoai_dat', 'VARCHAR(15) NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'ma_chuyen_khoa_id', 'INT NULL', 'INTEGER NULL');
            $addColIfMissing('phieu_hen_kham', 'ma_luot_kham_truoc', 'BIGINT NULL', 'INTEGER NULL');
            $addColIfMissing('phieu_hen_kham', 'ghi_chu_khach_hang', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'ghi_chu_noi_bo', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'co_khach_vua_cap_nhat', 'TINYINT NOT NULL DEFAULT 0', 'INTEGER NOT NULL DEFAULT 0');
            $addColIfMissing('phieu_hen_kham', 'so_lan_doi_lich', 'INT NOT NULL DEFAULT 0', 'INTEGER NOT NULL DEFAULT 0');
            $addColIfMissing('phieu_hen_kham', 'ghi_de_trung_gio', 'TINYINT NOT NULL DEFAULT 0', 'INTEGER NOT NULL DEFAULT 0');
            $addColIfMissing('phieu_hen_kham', 'ly_do_ghi_de', 'VARCHAR(255) NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'thoi_diem_huy', 'DATETIME NULL', 'TEXT NULL');
            $addColIfMissing('phieu_hen_kham', 'thoi_diem_cap_nhat', 'DATETIME NULL', 'TEXT NULL');

            // Nâng cấp hang_doi_kham_benh
            $addColIfMissing('hang_doi_kham_benh', 'ma_nhom_kham', 'VARCHAR(30) NULL', 'TEXT NULL');
            $addColIfMissing('hang_doi_kham_benh', 'gio_hen_goc', 'VARCHAR(5) NULL', 'TEXT NULL');
            $addColIfMissing('hang_doi_kham_benh', 'chi_so_mo_rong', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('hang_doi_kham_benh', 'ghi_chu_gui_bac_si', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('hang_doi_kham_benh', 'hien_thi_ben_bac_si', 'TINYINT NOT NULL DEFAULT 1', 'INTEGER NOT NULL DEFAULT 1');
            $addColIfMissing('hang_doi_kham_benh', 'ly_do_huy_luot', 'VARCHAR(255) NULL', 'TEXT NULL');
            $addColIfMissing('hang_doi_kham_benh', 'ma_nhan_vien_tiep_nhan', 'BIGINT NULL', 'INTEGER NULL');

            // Nâng cấp benh_an_dien_tu_emr
            $addColIfMissing('benh_an_dien_tu_emr', 'trieu_chung_lam_sang', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'ghi_chu_tiep_don', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'ghi_chu_khach_hang', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'ma_nhom_kham', 'VARCHAR(30) NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'chi_phi_kham_bac_si', 'DECIMAL(12,2) NOT NULL DEFAULT 0', 'REAL NOT NULL DEFAULT 0');
            $addColIfMissing('benh_an_dien_tu_emr', 'chi_tiet_thanh_toan', 'LONGTEXT NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'chi_so_mo_rong', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('benh_an_dien_tu_emr', 'hien_thi_ben_bac_si', 'TINYINT NOT NULL DEFAULT 1', 'INTEGER NOT NULL DEFAULT 1');
            $addColIfMissing('benh_an_dien_tu_emr', 'du_thao_kham_benh', 'LONGTEXT NULL', 'TEXT NULL');

            // Nâng cấp chi_dinh_dich_vu (Form BS-04 ghi chú / tệp đính kèm CLS)
            $addColIfMissing('chi_dinh_dich_vu', 'ghi_chu_cls', 'TEXT NULL', 'TEXT NULL');

            // Nâng cấp hoa_don_vien_phi & thong_bao
            $addColIfMissing('hoa_don_vien_phi', 'ma_nhom_kham', 'VARCHAR(30) NULL', 'TEXT NULL');
            $addColIfMissing('hoa_don_vien_phi', 'chi_tiet_hoa_don', 'LONGTEXT NULL', 'TEXT NULL');
            $addColIfMissing('thong_bao', 'ma_tai_khoan_nhan', 'BIGINT NULL', 'INTEGER NULL');

            // Nâng cấp don_thuoc_mau & danh_gia_va_phan_hoi
            $addColIfMissing('don_thuoc_mau', 'danh_sach_thuoc', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('danh_gia_va_phan_hoi', 'tieu_chi_danh_gia', 'TEXT NULL', 'TEXT NULL');
            $addColIfMissing('danh_gia_va_phan_hoi', 'thong_tin_bo_sung', 'LONGTEXT NULL', 'TEXT NULL');

            // Di trú dữ liệu từ các cột cũ đã đổi tên sang cột mới (chỉ copy các dòng cột mới còn rỗng,
            // tránh mất dữ liệu hóa đơn/chia sẻ chi phí bác sĩ/nháp khám bệnh đã lưu trước khi đổi tên cột).
            $migrateRenamedCol = function (string $tbl, string $oldCol, string $newCol) use ($pdo, $hasCol): void {
                if (!$hasCol($tbl, $oldCol) || !$hasCol($tbl, $newCol)) {
                    return;
                }
                $pdo->exec(
                    "UPDATE {$tbl} SET {$newCol} = {$oldCol} " .
                    "WHERE ({$newCol} IS NULL OR {$newCol} = '') AND {$oldCol} IS NOT NULL AND {$oldCol} != ''"
                );
            };
            $migrateRenamedCol('hoa_don_vien_phi', 'chi_tiet_json', 'chi_tiet_hoa_don');
            $migrateRenamedCol('benh_an_dien_tu_emr', 'chi_tiet_thanh_toan_json', 'chi_tiet_thanh_toan');
            $migrateRenamedCol('benh_an_dien_tu_emr', 'du_thao_json', 'du_thao_kham_benh');
            $migrateRenamedCol('nguoi_dung', 'quyen_han_json', 'quyen_han');
            $migrateRenamedCol('don_thuoc_mau', 'danh_sach_thuoc_json', 'danh_sach_thuoc');
            $migrateRenamedCol('danh_gia_va_phan_hoi', 'tieu_chi_json', 'tieu_chi_danh_gia');
            $migrateRenamedCol('danh_gia_va_phan_hoi', 'ghi_chu_json', 'thong_tin_bo_sung');

            // Đảm bảo bảng cấu hình ca khám động của Admin tồn tại (cau_hinh_ca_kham)
            $hasTable = function (string $t) use ($pdo, $driver): bool {
                return $driver === 'mysql'
                    ? (bool)$pdo->query("SHOW TABLES LIKE '{$t}'")->fetchColumn()
                    : ((int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='{$t}'")->fetchColumn() > 0);
            };
            if (!$hasTable('cau_hinh_ca_kham')) {
                $ddlCa = $driver === 'mysql'
                    ? "CREATE TABLE IF NOT EXISTS cau_hinh_ca_kham (ma_ca VARCHAR(20) PRIMARY KEY, ten_ca VARCHAR(60) NOT NULL, gio_bat_dau VARCHAR(5) NOT NULL, gio_ket_thuc VARCHAR(5) NOT NULL, do_dai_khung_phut INT NOT NULL DEFAULT 60, dang_ap_dung TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB"
                    : "CREATE TABLE IF NOT EXISTS cau_hinh_ca_kham (ma_ca TEXT PRIMARY KEY, ten_ca TEXT NOT NULL, gio_bat_dau TEXT NOT NULL, gio_ket_thuc TEXT NOT NULL, do_dai_khung_phut INTEGER NOT NULL DEFAULT 60, dang_ap_dung INTEGER NOT NULL DEFAULT 1)";
                $pdo->exec($ddlCa);
                $stmtCa = $pdo->prepare("INSERT INTO cau_hinh_ca_kham (ma_ca, ten_ca, gio_bat_dau, gio_ket_thuc, do_dai_khung_phut, dang_ap_dung) VALUES (?, ?, ?, ?, 60, 1)");
                foreach ([['SANG', 'Ca sáng', '08:00', '11:00'], ['CHIEU', 'Ca chiều', '14:00', '17:00'], ['TOI', 'Ca tối', '18:00', '20:00']] as $r) {
                    try { $stmtCa->execute($r); } catch (Throwable $e) {}
                }
            }
            // Bảng cau_hinh_chi_so_do & diem_danh_ca_lam đã được lược bỏ khỏi schema chuẩn 28 bảng
            // Loại bỏ cột spo2 khỏi benh_an_dien_tu_emr theo yêu cầu đồng bộ chỉ số sinh hiệu
            if ($driver === 'mysql' && $hasCol('benh_an_dien_tu_emr', 'spo2')) {
                try { $pdo->exec("ALTER TABLE benh_an_dien_tu_emr DROP COLUMN spo2"); } catch (Throwable $e) {}
            }
            $hasLinkTable = $hasTable('dich_vu_vat_tu');
            if (!$hasLinkTable) {
                $ddl = $driver === 'mysql'
                    ? "CREATE TABLE IF NOT EXISTS dich_vu_vat_tu (ma_lien_ket_id BIGINT AUTO_INCREMENT PRIMARY KEY, ma_dich_vu_id INT NOT NULL, ma_vat_tu_id INT NOT NULL, so_luong_mac_dinh INT NOT NULL DEFAULT 1, bat_buoc BOOLEAN NOT NULL DEFAULT TRUE, UNIQUE KEY uk_dv_vt (ma_dich_vu_id, ma_vat_tu_id)) ENGINE=InnoDB"
                    : "CREATE TABLE IF NOT EXISTS dich_vu_vat_tu (ma_lien_ket_id INTEGER PRIMARY KEY AUTOINCREMENT, ma_dich_vu_id INTEGER NOT NULL, ma_vat_tu_id INTEGER NOT NULL, so_luong_mac_dinh INTEGER NOT NULL DEFAULT 1, bat_buoc INTEGER NOT NULL DEFAULT 1, UNIQUE(ma_dich_vu_id, ma_vat_tu_id))";
                $pdo->exec($ddl);
                $links = [[1,3,1,0],[2,3,1,1],[2,5,1,0],[3,2,1,1],[3,3,1,0],[4,2,1,1],[4,3,1,0],[5,1,1,1],[6,4,1,1],[6,3,1,0]];
                $stmt = $pdo->prepare("INSERT IGNORE INTO dich_vu_vat_tu (ma_dich_vu_id, ma_vat_tu_id, so_luong_mac_dinh, bat_buoc) VALUES (?, ?, ?, ?)");
                if ($driver !== 'mysql') {
                    $stmt = $pdo->prepare("INSERT OR IGNORE INTO dich_vu_vat_tu (ma_dich_vu_id, ma_vat_tu_id, so_luong_mac_dinh, bat_buoc) VALUES (?, ?, ?, ?)");
                }
                foreach ($links as $lk) {
                    try { $stmt->execute($lk); } catch (Throwable $e) {}
                }
            }
        } catch (Throwable $e) {
            // Silent upgrade guard
        }
    }

    private static function importSqlFile(PDO $pdo, string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }
        $sql = file_get_contents($filePath);
        // Tách câu lệnh an toàn theo dấu ; ở cuối dòng
        $lines = preg_split("/\r\n|\n|\r/", $sql);
        $buffer = '';
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with($trimmed, ';')) {
                $pdo->exec($buffer);
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $pdo->exec($buffer);
        }
    }

    /**
     * Chuyển đổi database.sql (MySQL DDL + Seed) sang cú pháp SQLite tương thích 100% bảng & cột
     */
    private static function bootstrapSqliteSchema(PDO $pdo): void
    {
        $sqlFile = ROOT_PATH . '/database.sql';
        if (!file_exists($sqlFile)) {
            return;
        }
        $raw = file_get_contents($sqlFile);
        $lines = preg_split("/\r\n|\n|\r/", $raw);
        $cleaned = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '' || str_starts_with($t, '--')) {
                continue;
            }
            if (preg_match('/^(SET FOREIGN_KEY_CHECKS|DROP DATABASE|CREATE DATABASE|USE )/i', $t)) {
                continue;
            }
            $cleaned[] = $line;
        }
        $sql = implode("\n", $cleaned);

        // Chuyển các cú pháp MySQL-only sang SQLite chuẩn
        $sql = preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/\bBIGINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/\bINT\b/i', 'INTEGER', $sql);
        $sql = preg_replace('/\bBIGINT\b/i', 'INTEGER', $sql);
        $sql = preg_replace('/\bTINYINT\b/i', 'INTEGER', $sql);
        $sql = preg_replace('/\bBOOLEAN\b/i', 'INTEGER', $sql);
        $sql = preg_replace('/\bDECIMAL\s*\([^)]+\)/i', 'REAL', $sql);
        $sql = preg_replace('/\bENUM\s*\([^)]+\)/i', 'TEXT', $sql);
        $sql = preg_replace('/\bDATETIME\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bDATE\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bTIME\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bLONGTEXT\b/i', 'TEXT', $sql);
        $sql = preg_replace('/\bVARCHAR\s*\(\d+\)/i', 'TEXT', $sql);
        $sql = preg_replace("/\s+COMMENT\s+'[^']*'/i", '', $sql);
        $sql = preg_replace('/\)\s*ENGINE=InnoDB\s*;?/i', ');', $sql);
        $sql = preg_replace('/,\s*INDEX\s+`[^`]+`\s*\([^)]+\)/i', '', $sql);
        $sql = preg_replace('/,\s*UNIQUE\s+KEY\s+`[^`]+`\s*\(([^)]+)\)/i', ', UNIQUE($1)', $sql);
        $sql = preg_replace('/\bTRUE\b/i', '1', $sql);
        $sql = preg_replace('/\bFALSE\b/i', '0', $sql);
        $sql = preg_replace("/DATE_SUB\(\s*CURRENT_DATE\s*,\s*INTERVAL\s+(\d+)\s+DAY\s*\)/i", "date('now','localtime','-$1 days')", $sql);
        $sql = preg_replace("/DATE_ADD\(\s*CURRENT_DATE\s*,\s*INTERVAL\s+(\d+)\s+DAY\s*\)/i", "date('now','localtime','+$1 days')", $sql);
        $sql = str_replace('CURRENT_DATE', "date('now','localtime')", $sql);

        // Thực thi từng câu lệnh SQL
        $pdo->beginTransaction();
        try {
            foreach (explode(";\n", $sql) as $stmt) {
                $stmt = trim($stmt);
                if ($stmt !== '') {
                    try {
                        $pdo->exec($stmt);
                    } catch (Throwable $ex) {
                        throw new RuntimeException($ex->getMessage() . " | SQL: " . $stmt);
                    }
                }
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
