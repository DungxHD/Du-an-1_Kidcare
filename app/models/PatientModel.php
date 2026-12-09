<?php
/**
 * PatientModel - Hồ sơ bệnh nhi & Sổ tiêm chủng trên SQL PDO.
 */
class PatientModel
{
    private static function formatRow(array $r, array $vaccines = [], ?array $patMeta = null): array
    {
        $pid = (int)$r['ma_benh_nhi_id'];
        $patMeta = $patMeta ?? WorkflowStore::getMeta('wf_pat_' . $pid, []);
        $allergy = trim((string)($r['co_do_tien_su_di_ung'] ?? '')) ?: 'Không ghi nhận';
        $gender = ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam';
        $hasAllergy = !in_array(mb_strtolower($allergy, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'không có', 'none', ''], true);
        $rawW = (float)($r['can_nang_kg'] ?? 0);
        $rawH = (float)($r['chieu_cao_cm'] ?? 0);
        $isPlaceholder = !empty($patMeta['is_placeholder']);

        return [
            'id' => $pid,
            'parent_user_id' => (int)($r['ma_phu_huynh_nguoi_dung_id'] ?? 0),
            'code' => $r['ma_dinh_danh_y_te_pid'] ?: ('PID-' . date('Y') . '-' . sprintf('%03d', $pid)),
            'name' => $isPlaceholder ? 'Chưa có thông tin bé' : $r['ho_va_ten_cua_be'],
            'dob' => $isPlaceholder ? '' : ClinicService::toVnDate($r['ngay_thang_nam_sinh']),
            'dob_iso' => $isPlaceholder ? '' : $r['ngay_thang_nam_sinh'],
            'gender' => $gender,
            'age' => $isPlaceholder ? '—' : ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'age_years' => $isPlaceholder ? 0 : ClinicService::calcAgeYears($r['ngay_thang_nam_sinh']),
            'weight' => $rawW > 0 ? (string)$rawW : '',
            'height' => $rawH > 0 ? (string)$rawH : '',
            'blood_type' => (string)($r['nhom_mau'] ?? ''),
            'guardian' => $r['ho_ten_nguoi_giam_ho'],
            'guardian_phone' => $r['so_dien_thoai_tra_cuu'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'allergy' => $allergy,
            'allergies_list' => $hasAllergy ? [$allergy] : [],
            'condition' => $r['benh_nen'] ?: 'Không có',
            'medical_history' => $r['benh_nen'] ?: '',
            'visit_count' => (int)($r['so_lan_kham'] ?? 0),
            'last_visit' => $r['lan_kham_cuoi'] ? ClinicService::toVnDate($r['lan_kham_cuoi']) : '—',
            'last_vitals_date' => (string)($patMeta['last_vitals_date'] ?? ($r['lan_kham_cuoi'] ? ClinicService::toVnDate($r['lan_kham_cuoi']) : '')),
            'fixed_notes' => (string)($patMeta['fixed_notes'] ?? ''),
            'national_id' => (string)($patMeta['national_id'] ?? ''),
            'parent_relation' => (string)($patMeta['parent_relation'] ?? 'Cha/Mẹ'),
            'secondary_phone' => (string)($patMeta['secondary_phone'] ?? ''),
            'address' => (string)($patMeta['address'] ?? ''),
            'parent_cccd' => (string)($patMeta['parent_cccd'] ?? ''),
            'is_placeholder' => $isPlaceholder,
            'avatar' => $isPlaceholder ? '?' : ClinicService::makeInitials((string)$r['ho_va_ten_cua_be']),
            'vaccines' => $vaccines,
        ];
    }

    private static function filterRealRows(array $rows): array
    {
        $patMetas = WorkflowStore::getMetaByPrefix('wf_pat_');
        $out = [];
        foreach ($rows as $r) {
            $pid = (int)$r['ma_benh_nhi_id'];
            $meta = $patMetas[(string)$pid] ?? [];
            if (!empty($meta['is_placeholder'])) {
                continue;
            }
            $r['_meta'] = $meta;
            $out[] = $r;
        }
        return $out;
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
        $rows = self::filterRealRows(Database::fetchAll("SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi_id ASC"));
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']), $rows);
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
        $clean = preg_replace('/\s+/', '', trim((string)$phone));
        $rows = self::filterRealRows(Database::fetchAll(
            "SELECT * FROM ho_so_benh_nhi WHERE so_dien_thoai_tra_cuu = ? ORDER BY ma_benh_nhi_id ASC",
            [$clean]
        ));
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']), $rows);
    }

    public static function searchByPhone($phone): array
    {
        $needle = trim((string)$phone);
        if ($needle === '') {
            return [];
        }
        $rows = self::filterRealRows(Database::fetchAll(
            "SELECT * FROM ho_so_benh_nhi WHERE so_dien_thoai_tra_cuu LIKE ? ORDER BY ma_benh_nhi_id ASC",
            ['%' . $needle . '%']
        ));
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']), $rows);
    }

    public static function findCrossMatch(string $childName, string $dobInput = ''): array
    {
        $name = trim($childName);
        $dobIso = $dobInput !== '' ? ClinicService::toIsoDate($dobInput) : null;
        if ($name === '' && !$dobIso) {
            return [];
        }
        $where = [];
        $params = [];
        if ($name !== '') {
            $where[] = "LOWER(ho_va_ten_cua_be) LIKE LOWER(?)";
            $params[] = '%' . $name . '%';
        }
        if ($dobIso) {
            $where[] = "ngay_thang_nam_sinh = ?";
            $params[] = $dobIso;
        }
        $sql = "SELECT * FROM ho_so_benh_nhi WHERE " . implode(' AND ', $where) . " ORDER BY ma_benh_nhi_id ASC LIMIT 10";
        $rows = self::filterRealRows(Database::fetchAll($sql, $params));
        $vMap = self::loadVaccinesMap();
        return array_map(function ($r) use ($vMap) {
            $item = self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']);
            $item['masked_phone'] = WorkflowStore::maskPhoneMiddle((string)$item['phone']);
            return $item;
        }, $rows);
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
        $dobRaw = trim((string)($data['dob'] ?? ''));
        $dobIso = ClinicService::toIsoDate($dobRaw);
        if ($name === '') {
            return ['error' => 'Vui lòng nhập Họ tên của bé.'];
        }
        if ($dobRaw !== '' && !$dobIso) {
            return ['error' => 'Ngày sinh không đúng định dạng.'];
        }
        if (!$dobIso) {
            $dobIso = date('Y-m-d', strtotime('-2 years'));
        }
        if ($dobIso > date('Y-m-d')) {
            return ['error' => 'Ngày sinh của bé không thể lớn hơn ngày hôm nay.'];
        }
        $phone = preg_replace('/\s+/', '', trim((string)($data['guardian_phone'] ?? $data['phone'] ?? getActiveCustomerPhone())));
        $parentId = !empty($data['parent_user_id'])
            ? (int)$data['parent_user_id']
            : Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_vai_tro_id=5 LIMIT 1", [$phone]);
        $parentName = trim((string)($data['guardian'] ?? ($data['parent_name'] ?? '')));
        if ($parentName === '' && $parentId) {
            $parentName = (string)Database::fetchValue("SELECT ho_va_ten FROM nguoi_dung WHERE ma_nguoi_dung_id=?", [$parentId], 'Phụ huynh');
        }
        $nextNum = ((int)Database::fetchValue("SELECT COALESCE(MAX(ma_benh_nhi_id),0) FROM ho_so_benh_nhi")) + 1;
        $pidCode = 'PID-' . date('Y') . '-' . sprintf('%03d', $nextNum);
        while ((int)Database::fetchValue("SELECT COUNT(*) FROM ho_so_benh_nhi WHERE ma_dinh_danh_y_te_pid=?", [$pidCode]) > 0) {
            $nextNum++;
            $pidCode = 'PID-' . date('Y') . '-' . sprintf('%03d', $nextNum);
        }
        $gRaw = mb_strtolower(trim((string)($data['gender'] ?? 'Nam')), 'UTF-8');
        $gender = ($gRaw === 'nữ' || $gRaw === 'nu' || $gRaw === 'female') ? 'NU' : 'NAM';

        // Chỉ lưu cân nặng/chiều cao nếu thực sự truyền từ LT-09/dữ liệu lâm sàng; tạo hồ sơ cố định mặc định là 0
        $initWeight = !empty($data['weight']) && is_numeric($data['weight']) ? (float)$data['weight'] : 0.0;
        $initHeight = !empty($data['height']) && is_numeric($data['height']) ? (float)$data['height'] : 0.0;

        $newId = Database::insert(
            "INSERT INTO ho_so_benh_nhi (ma_dinh_danh_y_te_pid, ma_phu_huynh_nguoi_dung_id, ho_ten_nguoi_giam_ho, so_dien_thoai_tra_cuu, ho_va_ten_cua_be, ngay_thang_nam_sinh, gioi_tinh_cua_be, can_nang_kg, chieu_cao_cm, nhom_mau, co_do_tien_su_di_ung, benh_nen)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $pidCode,
                $parentId ?: null,
                $parentName ?: 'Phụ huynh',
                $phone,
                $name,
                $dobIso,
                $gender,
                $initWeight,
                $initHeight,
                trim((string)($data['blood_type'] ?? '')),
                trim((string)($data['allergy'] ?? '')) ?: 'Không ghi nhận',
                trim((string)($data['condition'] ?? '')) ?: 'Không có',
            ]
        );
        WorkflowStore::setMeta('wf_pat_' . (int)$newId, [
            'is_placeholder' => false,
            'fixed_notes' => trim((string)($data['fixed_notes'] ?? ($data['notes'] ?? ''))),
            'national_id' => trim((string)($data['national_id'] ?? '')),
            'parent_relation' => trim((string)($data['parent_relation'] ?? 'Cha/Mẹ')),
            'secondary_phone' => preg_replace('/\D+/', '', trim((string)($data['secondary_phone'] ?? ''))),
            'address' => trim((string)($data['address'] ?? '')),
            'parent_cccd' => trim((string)($data['parent_cccd'] ?? '')),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return self::find($newId) ?? ['id' => $newId, 'code' => $pidCode, 'name' => $name];
    }

    public static function update($id, array $data, bool $allowClinicalVitals = false): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['error' => 'Không tìm thấy hồ sơ bệnh nhi.'];
        }
        $sets = [];
        $params = [];
        $map = [
            'name' => 'ho_va_ten_cua_be',
            'blood_type' => 'nhom_mau',
            'allergy' => 'co_do_tien_su_di_ung',
            'condition' => 'benh_nen',
            'guardian' => 'ho_ten_nguoi_giam_ho',
            'guardian_phone' => 'so_dien_thoai_tra_cuu',
        ];
        if ($allowClinicalVitals) {
            $map['weight'] = 'can_nang_kg';
            $map['height'] = 'chieu_cao_cm';
        }
        foreach ($map as $k => $col) {
            if (array_key_exists($k, $data)) {
                $val = trim((string)$data[$k]);
                if ($val !== '' || in_array($k, ['blood_type', 'allergy', 'condition', 'weight', 'height'], true)) {
                    $sets[] = "{$col} = ?";
                    $params[] = in_array($k, ['weight', 'height'], true) ? ($val === '' ? 0.0 : (float)$val) : $val;
                }
            }
        }
        if (!empty($data['dob'])) {
            $iso = ClinicService::toIsoDate($data['dob']);
            if (!$iso || $iso > date('Y-m-d')) {
                return ['error' => 'Ngày sinh không hợp lệ hoặc lớn hơn ngày hiện tại.'];
            }
            $sets[] = "ngay_thang_nam_sinh = ?";
            $params[] = $iso;
        }
        if (!empty($data['gender'])) {
            $gRaw = mb_strtolower(trim((string)$data['gender']), 'UTF-8');
            $sets[] = "gioi_tinh_cua_be = ?";
            $params[] = ($gRaw === 'nữ' || $gRaw === 'nu' || $gRaw === 'female') ? 'NU' : 'NAM';
        }
        if (!empty($sets)) {
            $params[] = $pat['id'];
            Database::execute("UPDATE ho_so_benh_nhi SET " . implode(', ', $sets) . " WHERE ma_benh_nhi_id = ?", $params);
        }

        $metaPatch = [];
        foreach (['fixed_notes', 'national_id', 'parent_relation', 'secondary_phone', 'address', 'parent_cccd', 'last_vitals_date'] as $mk) {
            if (array_key_exists($mk, $data)) {
                $metaPatch[$mk] = trim((string)$data[$mk]);
            }
        }
        if (array_key_exists('notes', $data) && !array_key_exists('fixed_notes', $data)) {
            $metaPatch['fixed_notes'] = trim((string)$data['notes']);
        }
        if ($allowClinicalVitals && (!empty($data['weight']) || !empty($data['height']))) {
            $metaPatch['last_vitals_date'] = date('d/m/Y H:i');
        }
        if (!empty($metaPatch)) {
            WorkflowStore::patchMeta('wf_pat_' . (int)$pat['id'], $metaPatch);
        }

        if (empty($sets) && empty($metaPatch)) {
            return ['error' => 'Không có dữ liệu để cập nhật.'];
        }
        return self::find($pat['id']) ?? $pat;
    }

    public static function deleteWithReason($id): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['ok' => false, 'error' => 'Không tìm thấy hồ sơ bệnh nhi.'];
        }
        if (($pat['visit_count'] ?? 0) > 0) {
            return ['ok' => false, 'error' => 'Bé đã từng khám tại phòng khám, không thể xóa hồ sơ y tế (theo quy định lưu trữ).'];
        }
        $emrCount = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id = ?", [$pat['id']]);
        if ($emrCount > 0) {
            return ['ok' => false, 'error' => 'Bé đã có bệnh án điện tử, không thể xóa hồ sơ.'];
        }
        $openAppts = WorkflowStore::findOpenAppointmentsForChild((int)$pat['id']);
        if (!empty($openAppts)) {
            return ['ok' => false, 'error' => 'Bé đang có lịch hẹn chưa hoàn tất. Vui lòng hủy lịch hẹn trước khi xóa hồ sơ bé.'];
        }
        try {
            $deleted = Database::execute("DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$pat['id']]) > 0;
            if ($deleted) {
                WorkflowStore::deleteMeta('wf_pat_' . (int)$pat['id']);
                return ['ok' => true];
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'Hồ sơ bé đang liên kết dữ liệu lịch sử không thể xóa trực tiếp.'];
        }
        return ['ok' => false, 'error' => 'Không thể xóa hồ sơ bé.'];
    }

    public static function delete($id): bool
    {
        $res = self::deleteWithReason($id);
        return !empty($res['ok']);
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
