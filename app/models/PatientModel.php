<?php
/**
 * PatientModel - Hồ sơ bệnh nhi cố định (đồng bộ 1-1 Form KH-04 & LT-08) & Sổ tiêm chủng trên SQL PDO.
 * - Quy ước 5: Gộp chung 1 trường ghi_chu_ho_so (dị ứng, bệnh nền, lưu ý sức khỏe cố định);
 *   KHÔNG cho sửa Cân nặng / Chiều cao tại KH-04 & LT-08 (chỉ cập nhật từ Form LT-09).
 * - Form LT-05: Một thanh tra cứu hồ sơ thống nhất theo Tên bé (không dấu) & SĐT (chính/phụ, tự đổi +84),
 *   trả kèm sdt_che_giua (090xxx4567), hỗ trợ Live Search (LIMIT 15) & phân trang chuẩn 15 dòng/trang.
 */
class PatientModel
{
    private static function buildUnifiedNote(array $r, array $patMeta): string
    {
        $note = trim((string)($r['ghi_chu_ho_so'] ?? ''));
        if ($note !== '') {
            return $note;
        }
        $metaNote = trim((string)($patMeta['fixed_notes'] ?? ''));
        if ($metaNote !== '') {
            return $metaNote;
        }
        $parts = [];
        $allergy = trim((string)($r['co_do_tien_su_di_ung'] ?? ''));
        if ($allergy !== '' && !in_array(mb_strtolower($allergy, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan', 'không có', 'none'], true)) {
            $parts[] = $allergy;
        }
        $cond = trim((string)($r['benh_nen'] ?? ''));
        if ($cond !== '' && !in_array(mb_strtolower($cond, 'UTF-8'), ['không có', 'khong co', 'không ghi nhận', 'none'], true)) {
            $parts[] = $cond;
        }
        return implode('; ', $parts);
    }

    private static function formatRow(array $r, array $vaccines = [], ?array $patMeta = null): array
    {
        $pid = (int)$r['ma_benh_nhi_id'];
        $patMeta = $patMeta ?? WorkflowStore::getMeta('wf_pat_' . $pid, []);
        $isPlaceholder = !empty($patMeta['is_placeholder']);
        $gender = ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam';
        $rawW = (float)($r['can_nang_kg'] ?? 0);
        $rawH = (float)($r['chieu_cao_cm'] ?? 0);
        $unifiedNote = self::buildUnifiedNote($r, $patMeta);
        $hasNote = ($unifiedNote !== '');
        $phone = (string)($r['so_dien_thoai_tra_cuu'] ?? '');
        $secondaryPhone = trim((string)($r['so_dien_thoai_phu'] ?? '')) ?: trim((string)($patMeta['secondary_phone'] ?? ''));
        $relation = trim((string)($r['moi_quan_he'] ?? '')) ?: trim((string)($patMeta['parent_relation'] ?? 'Cha/Mẹ'));
        $email = trim((string)($r['email_lien_he'] ?? '')) ?: trim((string)($patMeta['email'] ?? ''));
        $address = trim((string)($r['dia_chi'] ?? '')) ?: trim((string)($patMeta['address'] ?? ''));
        $cccd = trim((string)($r['so_cccd'] ?? '')) ?: trim((string)($patMeta['parent_cccd'] ?? ''));
        $nationalId = trim((string)($r['so_dinh_danh_ca_nhan'] ?? '')) ?: trim((string)($patMeta['national_id'] ?? ''));

        return [
            'id' => $pid,
            'ma_benh_nhi' => $pid,
            'parent_user_id' => (int)($r['ma_phu_huynh_nguoi_dung_id'] ?? 0),
            'code' => $r['ma_dinh_danh_y_te_pid'] ?: ('PID-' . date('Y') . '-' . sprintf('%03d', $pid)),
            'name' => $isPlaceholder ? 'Chưa có thông tin bé' : $r['ho_va_ten_cua_be'],
            'ho_ten_be' => $isPlaceholder ? 'Chưa có thông tin bé' : $r['ho_va_ten_cua_be'],
            'dob' => $isPlaceholder ? '' : ClinicService::toVnDate($r['ngay_thang_nam_sinh']),
            'dob_iso' => $isPlaceholder ? '' : $r['ngay_thang_nam_sinh'],
            'ngay_sinh' => $isPlaceholder ? '' : $r['ngay_thang_nam_sinh'],
            'gender' => $gender,
            'gioi_tinh' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'NU' : 'NAM',
            'age' => $isPlaceholder ? '—' : BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$r['ngay_thang_nam_sinh']),
            'tuoi_hien_thi' => $isPlaceholder ? '—' : BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$r['ngay_thang_nam_sinh']),
            'age_years' => $isPlaceholder ? 0 : ClinicService::calcAgeYears($r['ngay_thang_nam_sinh']),
            // Chỉ đọc bên TV1 — cập nhật tự động từ Form LT-09 (Quy ước 5)
            'weight' => $rawW > 0 ? (string)$rawW : '',
            'height' => $rawH > 0 ? (string)$rawH : '',
            'can_nang_gan_nhat_kg' => $rawW > 0 ? $rawW : null,
            'chieu_cao_gan_nhat_cm' => $rawH > 0 ? $rawH : null,
            'guardian' => (string)($r['ho_ten_nguoi_giam_ho'] ?? ''),
            'ho_ten_nguoi_giam_ho' => (string)($r['ho_ten_nguoi_giam_ho'] ?? ''),
            'guardian_phone' => $phone,
            'phone' => $phone,
            'so_dien_thoai' => $phone,
            'sdt_che_giua' => BoKiemTraDuLieu::che_giua_so_dien_thoai($phone),
            'masked_phone' => BoKiemTraDuLieu::che_giua_so_dien_thoai($phone),
            // 1 trường Ghi chú hồ sơ duy nhất (đồng bộ ngược allergy cho CDSS Bác sĩ)
            'ghi_chu_ho_so' => $unifiedNote,
            'fixed_notes' => $unifiedNote,
            'co_ghi_chu_ho_so' => $hasNote,
            'allergy' => $hasNote ? $unifiedNote : 'Không ghi nhận',
            'allergies_list' => $hasNote ? [$unifiedNote] : [],
            'condition' => $hasNote ? $unifiedNote : 'Không có',
            'medical_history' => $unifiedNote,
            'visit_count' => (int)($r['so_lan_kham'] ?? 0),
            'so_lan_kham' => (int)($r['so_lan_kham'] ?? 0),
            'last_visit' => $r['lan_kham_cuoi'] ? ClinicService::toVnDate($r['lan_kham_cuoi']) : '—',
            'last_vitals_date' => (string)($patMeta['last_vitals_date'] ?? ($r['lan_kham_cuoi'] ? ClinicService::toVnDate($r['lan_kham_cuoi']) : '')),
            'national_id' => $nationalId,
            'so_dinh_danh_ca_nhan' => $nationalId,
            'parent_relation' => $relation,
            'moi_quan_he' => $relation,
            'secondary_phone' => $secondaryPhone,
            'so_dien_thoai_phu' => $secondaryPhone,
            'email' => $email,
            'address' => $address,
            'dia_chi' => $address,
            'parent_cccd' => $cccd,
            'so_cccd' => $cccd,
            'duoc_phep_xoa' => ((int)($r['so_lan_kham'] ?? 0) === 0),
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
        $rows = self::filterRealRows(Database::fetchAll("SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi_id DESC"));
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

    public static function childrenOf(string $phone, int $parentUserId = 0): array
    {
        $clean = preg_replace('/\s+/', '', trim($phone));
        $cond = [];
        $params = [];
        if ($clean !== '') {
            $cond[] = "so_dien_thoai_tra_cuu = ?";
            $params[] = $clean;
        }
        if ($parentUserId > 0) {
            $cond[] = "ma_phu_huynh_nguoi_dung_id = ?";
            $params[] = $parentUserId;
        }
        if (empty($cond)) {
            return [];
        }
        $rows = self::filterRealRows(Database::fetchAll(
            "SELECT * FROM ho_so_benh_nhi WHERE (" . implode(' OR ', $cond) . ") ORDER BY ma_benh_nhi_id ASC",
            $params
        ));
        $vMap = self::loadVaccinesMap();
        return array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']), $rows);
    }

    /**
     * Form LT-05: Thanh tra cứu hồ sơ thống nhất theo Tên bé (không dấu) & Số điện thoại (chính/phụ, tự đổi +84).
     * Hỗ trợ đồng thời Live Search (LIMIT 15) và bảng Danh sách khách hàng phân trang chuẩn 15 dòng/trang.
     */
    public static function searchUnified(
        string $keyword = '',
        bool $liveMode = true,
        int $page = 1,
        int $perPage = BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH
    ): array {
        $rows = self::filterRealRows(Database::fetchAll("SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi_id DESC"));
        $vMap = self::loadVaccinesMap();
        $formatted = array_map(fn($r) => self::formatRow($r, $vMap[(int)$r['ma_benh_nhi_id']] ?? [], $r['_meta']), $rows);

        $q = trim($keyword);
        if ($q !== '') {
            $qNoAccent = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($q);
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($q, false);
            $sdtSearch = ($ktSdt['hop_le'] && !empty($ktSdt['gia_tri'])) ? (string)$ktSdt['gia_tri'] : preg_replace('/[\s\.\-\(\)]+/', '', $q);
            if (str_starts_with($sdtSearch, '+84')) {
                $sdtSearch = '0' . substr($sdtSearch, 3);
            }

            $formatted = array_values(array_filter($formatted, static function (array $p) use ($qNoAccent, $sdtSearch): bool {
                $tenBeKd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$p['name']);
                $tenPhKd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($p['guardian'] ?? ''));
                $maDinhDanh = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($p['national_id'] ?? ''));
                $sdtChinh = (string)$p['phone'];
                $sdtPhu = (string)($p['secondary_phone'] ?? '');

                return ($qNoAccent !== '' && (str_contains($tenBeKd, $qNoAccent) || ($tenPhKd !== '' && str_contains($tenPhKd, $qNoAccent)) || ($maDinhDanh !== '' && str_contains($maDinhDanh, $qNoAccent))))
                    || ($sdtSearch !== '' && str_contains($sdtChinh, $sdtSearch))
                    || ($qNoAccent !== '' && str_contains($sdtChinh, $qNoAccent))
                    || ($sdtPhu !== '' && (($sdtSearch !== '' && str_contains($sdtPhu, $sdtSearch)) || ($qNoAccent !== '' && str_contains($sdtPhu, $qNoAccent))));
            }));
        }

        if ($liveMode) {
            $slice = array_slice($formatted, 0, 15);
            $pagination = null;
            $sttStart = 1;
        } else {
            $pagination = BoKiemTraDuLieu::chuan_hoa_phan_trang($page, $perPage, count($formatted));
            $slice = array_slice($formatted, $pagination['vi_tri_bat_dau'], $pagination['so_dong_moi_trang']);
            $sttStart = $pagination['stt_bat_dau'];
        }

        foreach ($slice as $idx => &$item) {
            $item['stt_dong'] = $sttStart + $idx;
        }
        unset($item);

        return [
            'items' => $slice,
            'total' => count($formatted),
            'pagination' => $pagination,
        ];
    }

    public static function searchByPhone($phone): array
    {
        return self::searchUnified((string)$phone, true)['items'];
    }

    public static function searchByName($name): array
    {
        return self::searchUnified((string)$name, true)['items'];
    }

    /**
     * Kiểm tra trùng (Tên bé không dấu + Ngày sinh) phục vụ cảnh báo tạo trùng ở Form LT-08 (Spec L994)
     */
    public static function findDuplicateByNameDob(string $childName, string $dobIso, int $excludeId = 0): array
    {
        $nameKd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($childName);
        if ($nameKd === '' || $dobIso === '') {
            return [];
        }
        $rows = self::filterRealRows(Database::fetchAll(
            "SELECT * FROM ho_so_benh_nhi WHERE ngay_thang_nam_sinh = ?",
            [$dobIso]
        ));
        $vMap = self::loadVaccinesMap();
        $matches = [];
        foreach ($rows as $r) {
            $pid = (int)$r['ma_benh_nhi_id'];
            if ($excludeId > 0 && $pid === $excludeId) {
                continue;
            }
            $rowKd = trim((string)($r['ho_ten_be_khong_dau'] ?? '')) ?: BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$r['ho_va_ten_cua_be']);
            if ($rowKd === $nameKd) {
                $matches[] = self::formatRow($r, $vMap[$pid] ?? [], $r['_meta']);
            }
        }
        return $matches;
    }

    public static function create(array $data, bool $allowClinicalVitals = false): array
    {
        $ktTenBe = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($data['name'] ?? ($data['ho_ten_be'] ?? '')), 'Họ tên bé', true);
        if (!$ktTenBe['hop_le']) {
            return ['error' => $ktTenBe['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['name' => $ktTenBe['loi']]];
        }
        $name = (string)$ktTenBe['gia_tri'];

        $ktNs = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be((string)($data['dob'] ?? ($data['ngay_sinh'] ?? '')));
        if (!$ktNs['hop_le']) {
            return ['error' => $ktNs['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['dob' => $ktNs['loi']]];
        }
        $dobIso = (string)$ktNs['gia_tri'];

        $rawPhone = (string)($data['guardian_phone'] ?? ($data['phone'] ?? getActiveCustomerPhone()));
        $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($rawPhone, true);
        if (!$ktSdt['hop_le']) {
            return ['error' => $ktSdt['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['phone' => $ktSdt['loi']]];
        }
        $phone = (string)$ktSdt['gia_tri'];

        $ktSdtPhu = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($data['secondary_phone'] ?? ($data['so_dien_thoai_phu'] ?? '')), false);
        if (!$ktSdtPhu['hop_le']) {
            return ['error' => $ktSdtPhu['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['secondary_phone' => $ktSdtPhu['loi']]];
        }
        $secondaryPhone = $ktSdtPhu['gia_tri'];

        $ktEmail = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($data['email'] ?? null);
        if (!$ktEmail['hop_le']) {
            return ['error' => $ktEmail['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['email' => $ktEmail['loi']]];
        }
        $email = $ktEmail['gia_tri'];

        $ktCccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($data['parent_cccd'] ?? ($data['so_cccd'] ?? ($data['cccd'] ?? null)));
        if (!$ktCccd['hop_le']) {
            return ['error' => $ktCccd['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['parent_cccd' => $ktCccd['loi']]];
        }
        $cccd = $ktCccd['gia_tri'];

        $parentId = !empty($data['parent_user_id'])
            ? (int)$data['parent_user_id']
            : (int)Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_vai_tro_id=5 LIMIT 1", [$phone], 0);

        $parentNameRaw = trim((string)($data['guardian'] ?? ($data['parent_name'] ?? '')));
        if ($parentNameRaw === '' && $parentId > 0) {
            $parentNameRaw = (string)Database::fetchValue("SELECT ho_va_ten FROM nguoi_dung WHERE ma_nguoi_dung_id=?", [$parentId], 'Phụ huynh');
        }
        $ktTenPh = BoKiemTraDuLieu::kiem_tra_ho_ten($parentNameRaw ?: 'Phụ huynh', 'Họ tên người giám hộ', true);
        if (!$ktTenPh['hop_le']) {
            return ['error' => $ktTenPh['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['parent_name' => $ktTenPh['loi']]];
        }
        $parentName = (string)$ktTenPh['gia_tri'];

        // Cảnh báo / chặn trùng (Tên bé không dấu + Ngày sinh)
        $duplicates = self::findDuplicateByNameDob($name, $dobIso);
        if (!empty($duplicates)) {
            $sameFamily = array_values(array_filter($duplicates, static fn(array $d) => $d['phone'] === $phone || ($parentId > 0 && (int)$d['parent_user_id'] === $parentId)));
            if (!empty($sameFamily)) {
                return [
                    'error' => "Bé {$name} (sinh ngày " . ClinicService::toVnDate($dobIso) . ') đã có hồ sơ trong gia đình này.',
                    'code' => 'TRUNG_HO_SO_BE',
                    'duplicates' => $sameFamily,
                ];
            }
            if (empty($data['skip_duplicate_check'])) {
                return [
                    'error' => "Phát hiện hồ sơ bé cùng tên {$name} và ngày sinh " . ClinicService::toVnDate($dobIso) . " (SĐT: {$duplicates[0]['sdt_che_giua']}). Hãy xác minh lại với phụ huynh để tránh tạo trùng hồ sơ!",
                    'code' => 'CANH_BAO_TRUNG_HO_SO_BE',
                    'duplicate_warning' => true,
                    'duplicates' => $duplicates,
                ];
            }
        }

        $nextNum = ((int)Database::fetchValue("SELECT COALESCE(MAX(ma_benh_nhi_id),0) FROM ho_so_benh_nhi")) + 1;
        $pidCode = 'PID-' . date('Y') . '-' . sprintf('%03d', $nextNum);
        while ((int)Database::fetchValue("SELECT COUNT(*) FROM ho_so_benh_nhi WHERE ma_dinh_danh_y_te_pid=?", [$pidCode]) > 0) {
            $nextNum++;
            $pidCode = 'PID-' . date('Y') . '-' . sprintf('%03d', $nextNum);
        }

        $gRaw = mb_strtolower(trim((string)($data['gender'] ?? 'Nam')), 'UTF-8');
        $gender = ($gRaw === 'nữ' || $gRaw === 'nu' || $gRaw === 'female') ? 'NU' : 'NAM';
        $tenBeKhongDau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($name);

        // Gộp chung 1 trường ghi_chu_ho_so (đồng thời đồng bộ sang co_do_tien_su_di_ung cho CDSS Bác sĩ)
        $ghiChuHoSo = trim((string)($data['ghi_chu_ho_so'] ?? ($data['fixed_notes'] ?? ($data['notes'] ?? ''))));
        if ($ghiChuHoSo === '') {
            $legacyParts = array_filter([
                trim((string)($data['allergy'] ?? '')),
                trim((string)($data['condition'] ?? '')),
            ], static fn($v) => $v !== '' && !in_array(mb_strtolower($v, 'UTF-8'), ['không ghi nhận', 'không có'], true));
            $ghiChuHoSo = implode('; ', $legacyParts);
        }
        $ghiChuDb = $ghiChuHoSo !== '' ? $ghiChuHoSo : null;

        // Quy ước 5: CHỈ lưu Cân nặng / Chiều cao khi truyền từ Form LT-09 ($allowClinicalVitals = true)
        $initWeight = ($allowClinicalVitals && !empty($data['weight']) && is_numeric($data['weight'])) ? (float)$data['weight'] : null;
        $initHeight = ($allowClinicalVitals && !empty($data['height']) && is_numeric($data['height'])) ? (float)$data['height'] : null;

        $relation = trim((string)($data['parent_relation'] ?? ($data['moi_quan_he'] ?? ($data['relation'] ?? 'Cha/Mẹ')))) ?: 'Cha/Mẹ';
        $address = trim((string)($data['address'] ?? ($data['dia_chi'] ?? ''))) ?: null;
        $nationalId = trim((string)($data['national_id'] ?? ($data['so_dinh_danh_ca_nhan'] ?? ''))) ?: null;

        $newId = Database::insert(
            "INSERT INTO ho_so_benh_nhi
             (ma_dinh_danh_y_te_pid, ma_phu_huynh_nguoi_dung_id, ho_ten_nguoi_giam_ho, so_dien_thoai_tra_cuu,
              so_dien_thoai_phu, moi_quan_he, email_lien_he, dia_chi, so_cccd,
              ho_va_ten_cua_be, ho_ten_be_khong_dau, ngay_thang_nam_sinh, gioi_tinh_cua_be,
              can_nang_kg, chieu_cao_cm, co_do_tien_su_di_ung, so_dinh_danh_ca_nhan, ghi_chu_ho_so)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $pidCode,
                $parentId > 0 ? $parentId : null,
                $parentName,
                $phone,
                $secondaryPhone,
                $relation,
                $email,
                $address,
                $cccd,
                $name,
                $tenBeKhongDau,
                $dobIso,
                $gender,
                $initWeight,
                $initHeight,
                $ghiChuDb,
                $nationalId,
                $ghiChuDb,
            ]
        );
        WorkflowStore::setMeta('wf_pat_' . (int)$newId, [
            'is_placeholder' => false,
            'fixed_notes' => (string)($ghiChuDb ?? ''),
            'national_id' => (string)($nationalId ?? ''),
            'parent_relation' => $relation,
            'secondary_phone' => (string)($secondaryPhone ?? ''),
            'email' => (string)($email ?? ''),
            'address' => (string)($address ?? ''),
            'parent_cccd' => (string)($cccd ?? ''),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return self::find($newId) ?? ['id' => $newId, 'code' => $pidCode, 'name' => $name];
    }

    public static function update($id, array $data, bool $allowClinicalVitals = false): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['error' => 'Không tìm thấy hồ sơ bệnh nhi.', 'code' => 'KHONG_TIM_THAY_HO_SO'];
        }
        $sets = [];
        $params = [];

        if (array_key_exists('name', $data) || array_key_exists('ho_ten_be', $data)) {
            $ktTenBe = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($data['name'] ?? $data['ho_ten_be']), 'Họ tên bé', true);
            if (!$ktTenBe['hop_le']) {
                return ['error' => $ktTenBe['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "ho_va_ten_cua_be = ?";
            $params[] = $ktTenBe['gia_tri'];
            $sets[] = "ho_ten_be_khong_dau = ?";
            $params[] = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$ktTenBe['gia_tri']);
        }

        if (array_key_exists('guardian', $data) || array_key_exists('parent_name', $data)) {
            $ktTenPh = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($data['guardian'] ?? $data['parent_name']), 'Họ tên người giám hộ', true);
            if (!$ktTenPh['hop_le']) {
                return ['error' => $ktTenPh['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "ho_ten_nguoi_giam_ho = ?";
            $params[] = $ktTenPh['gia_tri'];
        }

        if (array_key_exists('guardian_phone', $data) || array_key_exists('phone', $data)) {
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($data['guardian_phone'] ?? $data['phone']), true);
            if (!$ktSdt['hop_le']) {
                return ['error' => $ktSdt['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "so_dien_thoai_tra_cuu = ?";
            $params[] = $ktSdt['gia_tri'];
        }

        if (array_key_exists('secondary_phone', $data) || array_key_exists('so_dien_thoai_phu', $data)) {
            $ktSdtPhu = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($data['secondary_phone'] ?? $data['so_dien_thoai_phu']), false);
            if (!$ktSdtPhu['hop_le']) {
                return ['error' => $ktSdtPhu['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "so_dien_thoai_phu = ?";
            $params[] = $ktSdtPhu['gia_tri'];
        }

        if (array_key_exists('email', $data)) {
            $ktEmail = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($data['email']);
            if (!$ktEmail['hop_le']) {
                return ['error' => $ktEmail['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "email_lien_he = ?";
            $params[] = $ktEmail['gia_tri'];
        }

        if (array_key_exists('parent_cccd', $data) || array_key_exists('so_cccd', $data) || array_key_exists('cccd', $data)) {
            $ktCccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($data['parent_cccd'] ?? ($data['so_cccd'] ?? ($data['cccd'] ?? null)));
            if (!$ktCccd['hop_le']) {
                return ['error' => $ktCccd['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "so_cccd = ?";
            $params[] = $ktCccd['gia_tri'];
        }

        if (array_key_exists('parent_relation', $data) || array_key_exists('moi_quan_he', $data) || array_key_exists('relation', $data)) {
            $sets[] = "moi_quan_he = ?";
            $params[] = trim((string)($data['parent_relation'] ?? ($data['moi_quan_he'] ?? ($data['relation'] ?? '')))) ?: null;
        }

        if (array_key_exists('address', $data) || array_key_exists('dia_chi', $data)) {
            $sets[] = "dia_chi = ?";
            $params[] = trim((string)($data['address'] ?? $data['dia_chi'])) ?: null;
        }

        if (array_key_exists('national_id', $data) || array_key_exists('so_dinh_danh_ca_nhan', $data)) {
            $sets[] = "so_dinh_danh_ca_nhan = ?";
            $params[] = trim((string)($data['national_id'] ?? $data['so_dinh_danh_ca_nhan'])) ?: null;
        }

        // Gộp 1 trường ghi_chu_ho_so (đồng bộ sang co_do_tien_su_di_ung; KHÔNG bao giờ xóa trắng nếu không truyền vào)
        if (array_key_exists('ghi_chu_ho_so', $data) || array_key_exists('fixed_notes', $data) || array_key_exists('notes', $data)) {
            $noteVal = trim((string)($data['ghi_chu_ho_so'] ?? ($data['fixed_notes'] ?? ($data['notes'] ?? ''))));
            $noteDb = $noteVal !== '' ? $noteVal : null;
            $sets[] = "ghi_chu_ho_so = ?";
            $params[] = $noteDb;
            $sets[] = "co_do_tien_su_di_ung = ?";
            $params[] = $noteDb;
        }

        // Quy ước 5: CHỈ cho phép cập nhật can_nang_kg / chieu_cao_cm khi đến từ Form LT-09 ($allowClinicalVitals = true)
        if ($allowClinicalVitals) {
            if (array_key_exists('weight', $data) && $data['weight'] !== '' && is_numeric($data['weight'])) {
                $sets[] = "can_nang_kg = ?";
                $params[] = round((float)$data['weight'], 2);
            }
            if (array_key_exists('height', $data) && $data['height'] !== '' && is_numeric($data['height'])) {
                $sets[] = "chieu_cao_cm = ?";
                $params[] = round((float)$data['height'], 1);
            }
        }

        if (!empty($data['dob']) || !empty($data['ngay_sinh'])) {
            $ktNs = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be((string)($data['dob'] ?? $data['ngay_sinh']));
            if (!$ktNs['hop_le']) {
                return ['error' => $ktNs['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $sets[] = "ngay_thang_nam_sinh = ?";
            $params[] = $ktNs['gia_tri'];
        }

        if (!empty($data['gender']) || !empty($data['gioi_tinh'])) {
            $gRaw = mb_strtolower(trim((string)($data['gender'] ?? $data['gioi_tinh'])), 'UTF-8');
            $sets[] = "gioi_tinh_cua_be = ?";
            $params[] = ($gRaw === 'nữ' || $gRaw === 'nu' || $gRaw === 'female') ? 'NU' : 'NAM';
        }

        if (!empty($sets)) {
            $params[] = $pat['id'];
            Database::execute("UPDATE ho_so_benh_nhi SET " . implode(', ', $sets) . " WHERE ma_benh_nhi_id = ?", $params);
        }

        $metaPatch = [];
        if (array_key_exists('ghi_chu_ho_so', $data) || array_key_exists('fixed_notes', $data) || array_key_exists('notes', $data)) {
            $metaPatch['fixed_notes'] = trim((string)($data['ghi_chu_ho_so'] ?? ($data['fixed_notes'] ?? ($data['notes'] ?? ''))));
        }
        foreach (['national_id', 'parent_relation', 'secondary_phone', 'email', 'address', 'parent_cccd', 'last_vitals_date'] as $mk) {
            if (array_key_exists($mk, $data)) {
                $metaPatch[$mk] = trim((string)$data[$mk]);
            }
        }
        if ($allowClinicalVitals && (!empty($data['weight']) || !empty($data['height']))) {
            $metaPatch['last_vitals_date'] = date('d/m/Y H:i');
        }
        if (!empty($metaPatch)) {
            WorkflowStore::patchMeta('wf_pat_' . (int)$pat['id'], $metaPatch);
        }

        if (empty($sets) && empty($metaPatch)) {
            return ['error' => 'Không có dữ liệu để cập nhật.', 'code' => 'LOI_DU_LIEU'];
        }
        return self::find($pat['id']) ?? $pat;
    }

    public static function deleteWithReason($id): array
    {
        $pat = self::find($id);
        if (!$pat) {
            return ['ok' => false, 'code' => 'KHONG_TIM_THAY_HO_SO', 'error' => 'Không tìm thấy hồ sơ bệnh nhi.'];
        }
        if (($pat['visit_count'] ?? 0) > 0) {
            return ['ok' => false, 'code' => 'CHAN_XOA_DA_CO_LICH_SU', 'error' => 'Bé đã có lịch sử khám tại phòng khám, không thể xóa cứng hồ sơ y tế (theo quy định lưu trữ).'];
        }
        $emrCount = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id = ?", [$pat['id']]);
        if ($emrCount > 0) {
            return ['ok' => false, 'code' => 'CHAN_XOA_DA_CO_LICH_SU', 'error' => 'Bé đã có bệnh án điện tử, không thể xóa hồ sơ.'];
        }
        $openAppts = WorkflowStore::findOpenAppointmentsForChild((int)$pat['id']);
        if (!empty($openAppts)) {
            return ['ok' => false, 'code' => 'BE_CON_LICH_HEN_MO', 'error' => 'Bé đang có lịch hẹn chưa hoàn tất. Vui lòng hủy lịch hẹn trước khi xóa hồ sơ bé.'];
        }
        try {
            $deleted = Database::execute("DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$pat['id']]) > 0;
            if ($deleted) {
                WorkflowStore::deleteMeta('wf_pat_' . (int)$pat['id']);
                return ['ok' => true, 'code' => 'XOA_HO_SO_THANH_CONG'];
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'code' => 'LOI_HE_THONG', 'error' => 'Hồ sơ bé đang liên kết dữ liệu lịch sử không thể xóa trực tiếp.'];
        }
        return ['ok' => false, 'code' => 'LOI_HE_THONG', 'error' => 'Không thể xóa hồ sơ bé.'];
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
