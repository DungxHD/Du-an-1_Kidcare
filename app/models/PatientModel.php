<?php
/**
 * PatientModel - Hồ sơ bệnh nhi & Sổ tiêm chủng trên SQL PDO.
 */
class PatientModel
{
    private static function formatRow(array $r, array $vaccines = []): array
    {
        $pid = (int)$r['ma_benh_nhi_id'];
        $allergy = trim((string)($r['co_do_tien_su_di_ung'] ?? '')) ?: 'Không ghi nhận';
        $gender = ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam';
        $hasAllergy = !in_array(mb_strtolower($allergy, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'không có', 'none', ''], true);
        return [
            'id' => $pid,
            'code' => $r['ma_dinh_danh_y_te_pid'] ?: ('PID-' . date('Y') . '-' . sprintf('%03d', $pid)),
            'name' => $r['ho_va_ten_cua_be'],
            'dob' => ClinicService::toVnDate($r['ngay_thang_nam_sinh']),
            'dob_iso' => $r['ngay_thang_nam_sinh'],
            'gender' => $gender,
            'age' => ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'age_years' => ClinicService::calcAgeYears($r['ngay_thang_nam_sinh']),
            'weight' => (string)(float)$r['can_nang_kg'],
            'height' => (string)(float)($r['chieu_cao_cm'] ?? 85.0),
            'blood_type' => $r['nhom_mau'] ?? 'O+',
            'guardian' => $r['ho_ten_nguoi_giam_ho'],
            'guardian_phone' => $r['so_dien_thoai_tra_cuu'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'allergy' => $allergy,
            'allergies_list' => $hasAllergy ? [$allergy] : [],
            'condition' => $r['benh_nen'] ?: 'Không có',
            'medical_history' => $r['benh_nen'] ?: '',
            'visit_count' => (int)($r['so_lan_kham'] ?? 0),
            'last_visit' => $r['lan_kham_cuoi'] ? ClinicService::toVnDate($r['lan_kham_cuoi']) : '—',
            'avatar' => ClinicService::makeInitials((string)$r['ho_va_ten_cua_be']),
            'vaccines' => $vaccines,
        ];
    }

    private static function loadVaccinesMap(): array
    {
        $map = [];
        foreach (Database::fetchAll("SELECT * FROM so_tiem_chung ORDER BY ngay_tiem DESC, ma_tiem_id DESC") as $v) {
            $map[(int)$v['ma_benh_nhi_id']][] = [
                'id' => (int)$v['ma_tiem_id'],
                'name' => $v['ten_vac_xin'],
                'dose' => $v['mui_thu'],
                'date' => ClinicService::toVnDate($v['ngay_tiem']),
                'location' => $v['noi_tiem'],
                'status' => ($v['trang_thai'] ?? 'DA_TIEM') === 'SAP_DEN_HAN' ? 'Sắp đến hạn' : 'Đã tiêm',
            ];
        }
        return $map;
    }

    public static function all(): array
    {
        $rows = Database::fetchAll("SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi_id ASC");
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? []), $rows);
    }

    public static function find($id): ?array
    {
        $raw = trim((string)$id);
        if ($raw === '') {
            return null;
        }
        $row = ctype_digit($raw)
            ? Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi_id=?", [(int)$raw])
            : Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_dinh_danh_y_te_pid=?", [$raw]);
        if (!$row) {
            return null;
        }
        $vMap = self::loadVaccinesMap();
        return self::formatRow($row, $vMap[(int)$row['ma_benh_nhi_id']] ?? []);
    }

    public static function findByCode($code): ?array
    {
        return self::find($code);
    }

    public static function childrenOf($phone): array
    {
        $rows = Database::fetchAll("SELECT * FROM ho_so_benh_nhi WHERE so_dien_thoai_tra_cuu = ? ORDER BY ma_benh_nhi_id ASC", [trim((string)$phone)]);
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? []), $rows);
    }

    public static function searchByPhone($phone): array
    {
        $needle = trim((string)$phone);
        if ($needle === '') {
            return [];
        }
        $rows = Database::fetchAll("SELECT * FROM ho_so_benh_nhi WHERE so_dien_thoai_tra_cuu LIKE ? ORDER BY ma_benh_nhi_id ASC", ['%' . $needle . '%']);
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? []), $rows);
    }

    public static function searchByName($name): array
    {
        $needle = trim((string)$name);
        if ($needle === '') {
            return [];
        }
        $like = '%' . $needle . '%';
        $prefix = $needle . '%';
        // Ưu tiên kết quả khớp tên bé, rồi mã PID, cuối cùng mới tới tên phụ huynh.
        $rows = Database::fetchAll(
            "SELECT * FROM ho_so_benh_nhi
             WHERE LOWER(ho_va_ten_cua_be) LIKE LOWER(?) OR LOWER(ho_ten_nguoi_giam_ho) LIKE LOWER(?) OR LOWER(ma_dinh_danh_y_te_pid) LIKE LOWER(?)
             ORDER BY
                CASE
                    WHEN LOWER(ho_va_ten_cua_be) LIKE LOWER(?) THEN 0
                    WHEN LOWER(ma_dinh_danh_y_te_pid) LIKE LOWER(?) THEN 1
                    ELSE 2
                END ASC,
                CASE WHEN LOWER(ho_va_ten_cua_be) LIKE LOWER(?) THEN 0 ELSE 1 END ASC,
                ma_benh_nhi_id ASC",
            [$like, $like, $like, $like, $like, $prefix]
        );
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? []), $rows);
    }

    public static function create(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $dobIso = ClinicService::toIsoDate($data['dob'] ?? '') ?: date('Y-m-d', strtotime('-2 years'));
        if ($name === '') {
            return ['error' => 'Vui lòng nhập Họ tên của bé.'];
        }
        $phone = trim((string)($data['guardian_phone'] ?? $data['phone'] ?? getActiveCustomerPhone()));
        $parentId = Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_vai_tro_id=5 LIMIT 1", [$phone]);
        $parentName = trim((string)($data['guardian'] ?? ''));
        if ($parentName === '' && $parentId) {
            $parentName = (string)Database::fetchValue("SELECT ho_va_ten FROM nguoi_dung WHERE ma_nguoi_dung_id=?", [$parentId], 'Phụ huynh');
        }
        $nextNum = ((int)Database::fetchValue("SELECT COALESCE(MAX(ma_benh_nhi_id),0) FROM ho_so_benh_nhi")) + 1;
        $pidCode = 'PID-' . date('Y') . '-' . sprintf('%03d', $nextNum);
        $gender = (($data['gender'] ?? 'Nam') === 'Nữ' || ($data['gender'] ?? '') === 'female') ? 'NU' : 'NAM';

        $newId = Database::insert(
            "INSERT INTO ho_so_benh_nhi (ma_dinh_danh_y_te_pid, ma_phu_huynh_nguoi_dung_id, ho_ten_nguoi_giam_ho, so_dien_thoai_tra_cuu, ho_va_ten_cua_be, ngay_thang_nam_sinh, gioi_tinh_cua_be, can_nang_kg, chieu_cao_cm, co_do_tien_su_di_ung, benh_nen)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $pidCode,
                $parentId ?: null,
                $parentName ?: 'Phụ huynh',
                $phone,
                $name,
                $dobIso,
                $gender,
                !empty($data['weight']) ? (float)$data['weight'] : 12.0,
                !empty($data['height']) ? (float)$data['height'] : 85.0,
                trim((string)($data['allergy'] ?? '')) ?: 'Không ghi nhận',
                trim((string)($data['condition'] ?? '')) ?: 'Không có',
            ]
        );
        return self::find($newId) ?? ['id' => $newId, 'code' => $pidCode, 'name' => $name];
    }

    public static function update($id, array $data): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['error' => 'Không tìm thấy hồ sơ bệnh nhi.'];
        }
        $sets = [];
        $params = [];
        $map = [
            'name' => 'ho_va_ten_cua_be',
            'weight' => 'can_nang_kg',
            'height' => 'chieu_cao_cm',
            'allergy' => 'co_do_tien_su_di_ung',
            'condition' => 'benh_nen',
            'guardian' => 'ho_ten_nguoi_giam_ho',
            'guardian_phone' => 'so_dien_thoai_tra_cuu',
        ];
        foreach ($map as $k => $col) {
            if (isset($data[$k]) && trim((string)$data[$k]) !== '') {
                $sets[] = "{$col} = ?";
                $params[] = in_array($k, ['weight', 'height'], true) ? (float)$data[$k] : trim((string)$data[$k]);
            }
        }
        if (!empty($data['dob'])) {
            $iso = ClinicService::toIsoDate($data['dob']);
            if ($iso) {
                $sets[] = "ngay_thang_nam_sinh = ?";
                $params[] = $iso;
            }
        }
        if (!empty($data['gender'])) {
            $sets[] = "gioi_tinh_cua_be = ?";
            $params[] = ($data['gender'] === 'Nữ' || $data['gender'] === 'female') ? 'NU' : 'NAM';
        }
        if (empty($sets)) {
            return ['error' => 'Không có dữ liệu để cập nhật.'];
        }
        $params[] = $pat['id'];
        Database::execute("UPDATE ho_so_benh_nhi SET " . implode(', ', $sets) . " WHERE ma_benh_nhi_id = ?", $params);
        return self::find($pat['id']) ?? $pat;
    }

    public static function delete($id): bool
    {
        $pat = self::find($id);
        if (!$pat) {
            return false;
        }
        try {
            return Database::execute("DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$pat['id']]) > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function addVaccine($id, array $vaccine): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['error' => 'Không tìm thấy hồ sơ bệnh nhi.'];
        }
        $name = trim((string)($vaccine['name'] ?? ''));
        $dateIso = ClinicService::toIsoDate($vaccine['date'] ?? '');
        if ($name === '' || !$dateIso) {
            return ['error' => 'Vui lòng nhập Tên vắc-xin và Ngày tiêm.'];
        }
        Database::insert(
            "INSERT INTO so_tiem_chung (ma_benh_nhi_id, ten_vac_xin, mui_thu, ngay_tiem, noi_tiem, trang_thai) VALUES (?, ?, ?, ?, 'Phòng khám KidCare', 'DA_TIEM')",
            [$pat['id'], $name, trim((string)($vaccine['dose'] ?? 'Mũi 1')), $dateIso]
        );
        return self::find($pat['id']) ?? $pat;
    }

    public static function recordVisit($id, $date = null): ?array
    {
        $iso = $date ? (ClinicService::toIsoDate($date) ?: date('Y-m-d')) : date('Y-m-d');
        Database::execute("UPDATE ho_so_benh_nhi SET so_lan_kham = so_lan_kham + 1, lan_kham_cuoi = ? WHERE ma_benh_nhi_id = ?", [$iso, (int)$id]);
        return self::find($id);
    }
}
