<?php
/**
 * ClinicService - Tầng dịch vụ nghiệp vụ & truy vấn SQL PDO trung tâm cho KidCare.
 * Thay thế hoàn toàn DemoData & Store JSON cũ: 100% dữ liệu đọc/ghi trên DB quan hệ (28 bảng).
 */
class ClinicService
{
    /* =========================================================================
     * 1. TIỆN ÍCH CHUNG: NGÀY THÁNG, CHUẨN HÓA BÁC SĨ & VAI TRÒ
     * ========================================================================= */

    private static bool $scheduledPriceChecked = false;

    public static function initSessionData(): void
    {
        // Khởi tạo kết nối DB quan hệ (MySQL chính / SQLite dự phòng) ngay đầu request.
        Database::pdo();
        if (!self::$scheduledPriceChecked) {
            self::$scheduledPriceChecked = true;
            self::applyDueScheduledPriceChanges();
        }
    }

    public static function getScheduledPriceChanges(): array
    {
        try {
            $raw = Database::fetchValue(
                "SELECT gia_tri FROM cau_hinh_he_thong WHERE khoa_cau_hinh = 'kc_scheduled_price_changes' LIMIT 1"
            );
            if (!is_string($raw) || trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function saveScheduledPriceChanges(array $map): void
    {
        if (empty($map)) {
            Database::execute("DELETE FROM cau_hinh_he_thong WHERE khoa_cau_hinh = 'kc_scheduled_price_changes'");
            return;
        }
        self::upsertSetting('kc_scheduled_price_changes', json_encode($map, JSON_UNESCAPED_UNICODE));
    }

    public static function schedulePriceChange(string $type, int $id, float $oldPrice, float $newPrice, ?string $effectiveDate = null): array
    {
        $prefix = ($type === 'medication' || $type === 'med') ? 'med' : 'srv';
        $effIso = $effectiveDate ?: date('Y-m-d', strtotime('+1 day'));
        $map = self::getScheduledPriceChanges();
        $map[$prefix . '_' . $id] = [
            'type' => $prefix === 'med' ? 'medication' : 'service',
            'id' => $id,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'effective_date' => $effIso,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        self::saveScheduledPriceChanges($map);
        return [
            'effective_date' => $effIso,
            'effective_date_vn' => self::toVnDate($effIso),
            'new_price' => $newPrice,
        ];
    }

    public static function cancelScheduledPriceChange(string $type, int $id): bool
    {
        $prefix = ($type === 'medication' || $type === 'med') ? 'med' : 'srv';
        $key = $prefix . '_' . $id;
        $map = self::getScheduledPriceChanges();
        if (!isset($map[$key])) {
            return false;
        }
        unset($map[$key]);
        self::saveScheduledPriceChanges($map);
        WorkflowStore::bumpSyncTick('catalog_updated');
        return true;
    }

    /**
     * Tự động áp dụng các lịch thay đổi giá dịch vụ / thuốc khi đến ngày hiệu lực (00:00 ngày hôm sau).
     * Không đụng vào chi_dinh_dich_vu, chi_tiet_don_thuoc hoặc hoa_don_vien_phi cũ để bảo toàn 100% lịch sử.
     */
    public static function applyDueScheduledPriceChanges(?string $asOfDate = null): int
    {
        $map = self::getScheduledPriceChanges();
        if (empty($map)) {
            return 0;
        }
        $todayIso = $asOfDate ?: date('Y-m-d');
        $applied = 0;
        $remaining = [];
        foreach ($map as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $effDate = trim((string)($item['effective_date'] ?? ''));
            $id = (int)($item['id'] ?? 0);
            $newPrice = max(0.0, (float)($item['new_price'] ?? 0));
            $type = (string)($item['type'] ?? '');
            if ($id <= 0 || $effDate === '' || $effDate > $todayIso) {
                $remaining[$key] = $item;
                continue;
            }

            if ($type === 'service') {
                $curRow = Database::fetchOne(
                    "SELECT ma_dich_vu_id, ma_ky_hieu_dich_vu, don_gia_niem_yet FROM danh_muc_dich_vu WHERE ma_dich_vu_id=?",
                    [$id]
                );
                if ($curRow) {
                    $curPrice = (float)$curRow['don_gia_niem_yet'];
                    Database::execute("UPDATE danh_muc_dich_vu SET don_gia_niem_yet=? WHERE ma_dich_vu_id=?", [$newPrice, $id]);
                    $isDefaultExam = (($curRow['ma_ky_hieu_dich_vu'] ?? '') === 'DV_KHAMNHI') || ($id === 1);
                    if ($isDefaultExam) {
                        self::upsertSetting('exam_fee', (string)$newPrice);
                        Database::execute(
                            "UPDATE ho_so_bac_si SET gia_kham_niem_yet=? WHERE ABS(gia_kham_niem_yet - ?) < 0.01",
                            [$newPrice, $curPrice]
                        );
                    }
                    $applied++;
                }
            } elseif ($type === 'medication') {
                $curMed = Database::fetchOne("SELECT ma_thuoc_id FROM danh_muc_thuoc WHERE ma_thuoc_id=?", [$id]);
                if ($curMed) {
                    Database::execute("UPDATE danh_muc_thuoc SET gia_ban_le_niem_yet=? WHERE ma_thuoc_id=?", [$newPrice, $id]);
                    $applied++;
                }
            }
        }
        if ($applied > 0 || count($remaining) !== count($map)) {
            self::saveScheduledPriceChanges($remaining);
            if ($applied > 0) {
                WorkflowStore::bumpSyncTick('scheduled_price_applied');
            }
        }
        return $applied;
    }

    public static function resetData(): void
    {
        Database::reseed();
        unset($_SESSION['active_consultation'], $_SESSION['doctor_cls_pending_names'], $_SESSION['doctor_status']);
    }

    public static function resetAdminData(): void
    {
        self::resetData();
    }

    public static function toIsoDate(?string $dateStr): ?string
    {
        $raw = trim((string)$dateStr);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $raw, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    public static function toVnDate(?string $dateStr, string $fallback = ''): string
    {
        $raw = trim((string)$dateStr);
        if ($raw === '') {
            return $fallback;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
            return sprintf('%02d/%02d/%04d', (int)$m[1], (int)$m[2], (int)$m[3]);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2}))?/', $raw, $m)) {
            $d = "{$m[3]}/{$m[2]}/{$m[1]}";
            return !empty($m[4]) ? ($d . ' ' . $m[4]) : $d;
        }
        return $raw;
    }

    public static function formatVnDateTime(?string $dtStr): string
    {
        $raw = trim((string)$dtStr);
        if ($raw === '') {
            return '';
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('H:i d/m/Y', $ts) : $raw;
    }

    public static function calcAge(?string $dob): string
    {
        $iso = self::toIsoDate($dob);
        if (!$iso) {
            return '';
        }
        $date = DateTime::createFromFormat('Y-m-d', $iso);
        if (!$date) {
            return '';
        }
        $diff = $date->diff(new DateTime());
        if ($diff->y >= 1) {
            return $diff->y . ' tuổi';
        }
        $months = max(1, ($diff->y * 12) + $diff->m);
        return $months . ' tháng';
    }

    public static function calcAgeYears(?string $dob): float
    {
        $iso = self::toIsoDate($dob);
        if (!$iso) {
            return 2.0;
        }
        $date = DateTime::createFromFormat('Y-m-d', $iso);
        if (!$date) {
            return 2.0;
        }
        $diff = $date->diff(new DateTime());
        return round($diff->y + ($diff->m / 12), 1);
    }

    public static function makeInitials(string $fullName): string
    {
        $clean = preg_replace('/\s*\([^)]*\)/u', '', trim($fullName));
        $clean = preg_replace('/^(PGS\.TS\.BS|BS\.CKII|BS\.CKI|ThS\.BS|TS\.BS|BS\.|ĐD\.|DS\.|Chị|Anh)\s+/iu', '', trim((string)$clean));
        $parts = preg_split('/\s+/', trim((string)$clean));
        if (empty($parts)) {
            return 'KC';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
        }
        $first = mb_substr($parts[count($parts) - 2], 0, 1, 'UTF-8');
        $last = mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8');
        return mb_strtoupper($first . $last, 'UTF-8');
    }

    public static function normalizeDoctorName($name): string
    {
        $clean = mb_strtolower(trim((string)$name), 'UTF-8');
        $clean = preg_replace('/^(pgs\.ts\.bs|bs\.ckii|bs\.cki|ths\.bs|ts\.bs|bs\.|bs|bác sĩ)\s*/iu', '', $clean);
        return trim(preg_replace('/\s+/', ' ', (string)$clean));
    }

    public static function isSameDoctor($nameA, $nameB): bool
    {
        $a = self::normalizeDoctorName($nameA);
        $b = self::normalizeDoctorName($nameB);
        if ($a === '' || $b === '') {
            return false;
        }
        return $a === $b || mb_strpos($a, $b) !== false || mb_strpos($b, $a) !== false;
    }

    public static function isDoctorOff($doctorName): bool
    {
        $target = trim((string)$doctorName);
        if ($target === '') {
            return false;
        }
        foreach (DoctorModel::all() as $d) {
            if (self::isSameDoctor($d['name'] ?? '', $target)) {
                if (($d['status'] ?? '') === 'off') {
                    return true;
                }
                if (!empty($d['staff_id'])) {
                    $st = self::getStaffById((int)$d['staff_id']);
                    if ($st && ($st['status'] ?? 'active') !== 'active') {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    public static function resolveDoctorProfile($rawDoctorName, ?array $staffList = null, ?array $doctorsList = null): array
    {
        $raw = trim((string)$rawDoctorName);
        $doctors = $doctorsList ?? DoctorModel::all();
        foreach ($doctors as $d) {
            if ($raw !== '' && self::isSameDoctor($d['name'] ?? '', $raw)) {
                return [
                    'id' => (int)$d['id'],
                    'staff_id' => (int)($d['staff_id'] ?? 0),
                    'name' => $d['name'],
                    'room' => $d['current_room'] ?? 'PK101',
                    'room_id' => (int)($d['room_id'] ?? 1),
                    'status' => $d['status'] ?? 'available',
                    'price' => (float)($d['price'] ?? 200000),
                ];
            }
        }
        $first = $doctors[0] ?? null;
        if ($first && $raw === '') {
            return [
                'id' => (int)$first['id'],
                'staff_id' => (int)($first['staff_id'] ?? 0),
                'name' => $first['name'],
                'room' => $first['current_room'] ?? 'PK101',
                'room_id' => (int)($first['room_id'] ?? 1),
                'status' => $first['status'] ?? 'available',
                'price' => (float)($first['price'] ?? 200000),
            ];
        }
        return [
            'id' => (int)($first['id'] ?? 1),
            'staff_id' => (int)($first['staff_id'] ?? 2),
            'name' => $raw !== '' ? $raw : ($first['name'] ?? 'Bác sĩ Nhi khoa'),
            'room' => $first['current_room'] ?? 'PK101',
            'room_id' => (int)($first['room_id'] ?? 1),
            'status' => 'available',
            'price' => (float)($first['price'] ?? 200000),
        ];
    }

    public static function getRoomIdByLabel(?string $roomLabel): int
    {
        $needle = mb_strtolower(trim((string)$roomLabel), 'UTF-8');
        $rooms = self::getRooms();
        if ($needle !== '') {
            foreach ($rooms as $r) {
                $code = mb_strtolower((string)$r['code'], 'UTF-8');
                $name = mb_strtolower((string)$r['name'], 'UTF-8');
                if ($needle === $code || $needle === $name || str_contains($name, $needle) || str_contains($needle, $code)) {
                    return (int)$r['id'];
                }
            }
        }
        return (int)($rooms[0]['id'] ?? 1);
    }

    private static function mapDbRoleToApp(string $dbRoleCode, ?int $roleId = null): string
    {
        $code = strtoupper(trim($dbRoleCode));
        return match ($code) {
            'ADMIN' => 'admin',
            'BAC_SI' => 'doctor',
            'PHU_HUYNH' => 'customer',
            default => match ($roleId) {
                1 => 'admin',
                2 => 'doctor',
                5 => 'customer',
                default => 'staff',
            },
        };
    }

    /* =========================================================================
     * 2. PHÂN QUYỀN ĐỘNG (RBAC 4 NHÓM), ĐĂNG NHẬP & ĐĂNG KÝ TÀI KHOẢN
     * ========================================================================= */

    /** Các mã quyền độc quyền chỉ dành cho Quản trị viên (Admin) — không hiển thị trong bảng phân quyền nhân sự */
    public static function getAdminOnlyPermissionKeys(): array
    {
        return ['adm_dashboard', 'adm_settings', 'adm_rbac'];
    }

    /** Bản đồ kế thừa từ quyền trang cũ sang danh sách quyền con chi tiết */
    public static function getLegacyPermissionMap(): array
    {
        return [
            'adm_pharmacy' => ['adm_pharmacy_view', 'adm_pharmacy_add', 'adm_pharmacy_import', 'adm_pharmacy_edit', 'adm_pharmacy_dispose'],
            'adm_services' => ['adm_services_view', 'adm_services_add', 'adm_services_edit', 'adm_services_delete'],
            'adm_supplies' => ['adm_services_view', 'adm_services_add', 'adm_services_edit', 'adm_services_delete'],
            'adm_staff' => ['adm_staff_view', 'adm_staff_add', 'adm_staff_edit', 'adm_staff_lock', 'adm_shifts'],
            'adm_doctors' => ['adm_staff_view', 'adm_staff_add', 'adm_staff_edit', 'adm_staff_lock'],
            'adm_customers' => ['adm_customers_view', 'adm_customers_account_add', 'adm_customers_account_edit', 'adm_customers_account_lock', 'adm_customers_profile_manage'],
            'stf_reception' => ['stf_reception_view', 'stf_reception_checkin', 'stf_reception_queue_ops'],
            'stf_appointments' => ['stf_appointments_view', 'stf_appointments_create', 'stf_appointments_edit', 'stf_appointments_cancel'],
            'stf_cashier' => ['stf_cashier_view', 'stf_cashier_create', 'stf_cashier_pay', 'stf_cashier_cancel_refund'],
            'stf_services_supplies' => ['stf_services_supplies_view', 'stf_services_supplies_restock'],
        ];
    }

    /** Danh sách nhóm quyền chi tiết được phép phân quyền trên trang RBAC */
    public static function getAssignablePermissionModules(): array
    {
        return [
            [
                'id' => 'mod_adm_pharmacy',
                'portal' => 'admin',
                'portal_label' => 'Khối Quản trị (Admin)',
                'color' => 'purple',
                'label' => '1. Quản lý Thuốc',
                'desc' => 'Danh mục thuốc, lô nhập FEFO và xuất hủy cận date',
                'items' => [
                    'adm_pharmacy_view' => ['label' => 'Xem danh mục thuốc & lô nhập', 'desc' => 'Xem danh sách thuốc, chọn biến thể lô, tồn kho và cảnh báo HSD'],
                    'adm_pharmacy_add' => ['label' => 'Thêm thuốc mới', 'desc' => 'Sử dụng nút + Thêm thuốc mới'],
                    'adm_pharmacy_import' => ['label' => 'Nhập lô thuốc', 'desc' => 'Sử dụng nút + Nhập lô trên từng loại thuốc'],
                    'adm_pharmacy_edit' => ['label' => 'Sửa thuốc & lô', 'desc' => 'Sử dụng nút Sửa thông tin thuốc & lô nhập'],
                    'adm_pharmacy_dispose' => ['label' => 'Xuất hủy / Xóa lô', 'desc' => 'Sử dụng nút Hủy / xuất hủy hoặc xóa lô thuốc'],
                ],
            ],
            [
                'id' => 'mod_adm_services',
                'portal' => 'admin',
                'portal_label' => 'Khối Quản trị (Admin)',
                'color' => 'purple',
                'label' => '2. Quản lý Dịch vụ & Vật tư',
                'desc' => 'Bảng giá dịch vụ lâm sàng/CLS, định mức và kho vật tư y tế tiêu hao',
                'items' => [
                    'adm_services_view' => ['label' => 'Xem dịch vụ & kho vật tư', 'desc' => 'Xem Bảng giá Dịch vụ, tồn kho và định mức Vật tư y tế'],
                    'adm_services_add' => ['label' => 'Thêm dịch vụ / vật tư mới', 'desc' => 'Sử dụng nút + Thêm Dịch Vụ Mới và + Thêm Vật Tư Mới'],
                    'adm_services_edit' => ['label' => 'Sửa & bật/tắt dịch vụ, vật tư', 'desc' => 'Sử dụng nút Sửa và bật/tắt trạng thái dịch vụ & vật tư'],
                    'adm_services_delete' => ['label' => 'Xóa dịch vụ / vật tư', 'desc' => 'Sử dụng nút Xóa dịch vụ và Xóa vật tư y tế'],
                ],
            ],
            [
                'id' => 'mod_adm_staff',
                'portal' => 'admin',
                'portal_label' => 'Khối Quản trị (Admin)',
                'color' => 'purple',
                'label' => '3. Quản lý Nhân viên & Phân ca trực',
                'desc' => 'Thêm/sửa/khóa nhân viên và sắp xếp lịch ca trực tuần',
                'items' => [
                    'adm_staff_view' => ['label' => 'Xem nhân viên & lịch trực', 'desc' => 'Xem danh sách nhân viên và lịch phân ca tuần'],
                    'adm_staff_add' => ['label' => 'Thêm nhân viên mới', 'desc' => 'Sử dụng nút + Thêm Nhân sự Mới'],
                    'adm_staff_edit' => ['label' => 'Sửa thông tin & mật khẩu', 'desc' => 'Sử dụng nút Sửa thông tin, vai trò, phòng & đổi mật khẩu'],
                    'adm_staff_lock' => ['label' => 'Khóa / Mở khóa nhân viên', 'desc' => 'Sử dụng nút Khóa / Mở tài khoản nhân sự'],
                    'adm_shifts' => ['label' => 'Phân ca trực', 'desc' => 'Gán và lưu lịch ca trực tuần cho bác sĩ / nhân viên'],
                ],
            ],
            [
                'id' => 'mod_adm_customers',
                'portal' => 'admin',
                'portal_label' => 'Khối Quản trị (Admin)',
                'color' => 'purple',
                'label' => '4. Quản lý Khách hàng',
                'desc' => 'Tài khoản phụ huynh và hồ sơ bệnh nhi liên kết',
                'items' => [
                    'adm_customers_view' => ['label' => 'Xem khách hàng & hồ sơ bé', 'desc' => 'Xem danh sách tại tab Tài khoản và tab Hồ sơ'],
                    'adm_customers_account_add' => ['label' => 'Thêm tài khoản phụ huynh', 'desc' => 'Sử dụng nút + Thêm tài khoản ở tab Tài khoản'],
                    'adm_customers_account_edit' => ['label' => 'Sửa & đổi mật khẩu tài khoản', 'desc' => 'Sử dụng nút Sửa và Đổi mật khẩu tài khoản khách hàng'],
                    'adm_customers_account_lock' => ['label' => 'Khóa / Mở tài khoản khách hàng', 'desc' => 'Sử dụng nút Khóa TK / Mở TK'],
                    'adm_customers_profile_manage' => ['label' => 'Quản lý hồ sơ bệnh nhi', 'desc' => 'Sử dụng nút + Thêm hồ sơ bé, sửa chi tiết bé và Xóa hồ sơ chưa khám'],
                ],
            ],
            [
                'id' => 'mod_stf_dashboard',
                'portal' => 'staff',
                'portal_label' => 'Khối Nhân viên (Lễ tân / Thu ngân / Dược)',
                'color' => 'blue',
                'label' => '5. Tổng quan Nhân viên',
                'desc' => 'Thống kê nhanh lượt khám, lịch hẹn và thu ngân trong ngày',
                'items' => [
                    'stf_dashboard' => ['label' => 'Xem Tổng quan nhân viên', 'desc' => 'Xem số liệu tổng quan ca trực, lượt tiếp nhận & hóa đơn hôm nay'],
                ],
            ],
            [
                'id' => 'mod_stf_reception',
                'portal' => 'staff',
                'portal_label' => 'Khối Nhân viên (Lễ tân / Thu ngân / Dược)',
                'color' => 'blue',
                'label' => '6. Tiếp nhận & Hàng chờ khám',
                'desc' => 'Tiếp nhận bệnh nhi hôm nay, đo sinh hiệu và điều phối phòng',
                'items' => [
                    'stf_reception_view' => ['label' => 'Xem danh sách tiếp nhận hôm nay', 'desc' => 'Xem hàng chờ, lọc trạng thái/bác sĩ và xem hồ sơ bé'],
                    'stf_reception_checkin' => ['label' => 'Tiếp nhận & đo sinh hiệu', 'desc' => 'Bấm Tiếp nhận, Thêm ca khám mới, lưu sinh hiệu (LT-08/LT-09), Tiếp nhận lại'],
                    'stf_reception_queue_ops' => ['label' => 'Điều phối lượt chờ', 'desc' => 'Bấm Đổi BS, Hủy lượt, đánh dấu Vắng mặt'],
                ],
            ],
            [
                'id' => 'mod_stf_appointments',
                'portal' => 'staff',
                'portal_label' => 'Khối Nhân viên (Lễ tân / Thu ngân / Dược)',
                'color' => 'blue',
                'label' => '7. Quản lý Lịch hẹn',
                'desc' => 'Đặt lịch hộ, điều chỉnh ngày giờ và xử lý lịch hẹn',
                'items' => [
                    'stf_appointments_view' => ['label' => 'Xem & lọc lịch hẹn', 'desc' => 'Xem tab lịch hoạt động và tab lịch đã hủy'],
                    'stf_appointments_create' => ['label' => 'Tạo lịch hẹn mới', 'desc' => 'Bấm + Tạo lịch hẹn mới (đặt lịch hộ cho khách)'],
                    'stf_appointments_edit' => ['label' => 'Sửa lịch hẹn & đổi bác sĩ', 'desc' => 'Bấm Sửa lịch hẹn và xử lý điều chuyển BS khi BS nghỉ'],
                    'stf_appointments_cancel' => ['label' => 'Hủy & khôi phục lịch hẹn', 'desc' => 'Bấm Hủy lịch, Hủy hàng loạt và Khôi phục lịch đã hủy'],
                ],
            ],
            [
                'id' => 'mod_stf_cashier',
                'portal' => 'staff',
                'portal_label' => 'Khối Nhân viên (Lễ tân / Thu ngân / Dược)',
                'color' => 'blue',
                'label' => '8. Quản lý Hóa đơn & Thu ngân',
                'desc' => 'Thu tiền dịch vụ/thuốc VietQR hoặc tiền mặt và gửi yêu cầu hoàn tiền thuốc',
                'items' => [
                    'stf_cashier_view' => ['label' => 'Xem hóa đơn', 'desc' => 'Xem danh sách hóa đơn và mở popup Chi tiết / Xem hóa đơn'],
                    'stf_cashier_create' => ['label' => 'Tạo hóa đơn lẻ', 'desc' => 'Bấm + Tạo HĐ lẻ'],
                    'stf_cashier_pay' => ['label' => 'Thu tiền & chọn thuốc thanh toán', 'desc' => 'Bấm Thanh toán, Chọn thuốc, Tiền mặt/VietQR, In phiếu thu/hóa đơn'],
                    'stf_cashier_cancel_refund' => ['label' => 'Gửi yêu cầu hoàn tiền thuốc', 'desc' => 'Bấm Hoàn tiền thuốc đối với hóa đơn đã thanh toán để Admin xác nhận'],
                ],
            ],
            [
                'id' => 'mod_stf_services_supplies',
                'portal' => 'staff',
                'portal_label' => 'Khối Nhân viên (Lễ tân / Thu ngân / Dược)',
                'color' => 'blue',
                'label' => '9. Dịch vụ & Vật tư quầy',
                'desc' => 'Tra cứu bảng giá dịch vụ và bổ sung vật tư y tế tiêu hao',
                'items' => [
                    'stf_services_supplies_view' => ['label' => 'Xem dịch vụ & tồn kho vật tư', 'desc' => 'Xem danh mục dịch vụ khám/CLS và tồn kho vật tư y tế'],
                    'stf_services_supplies_restock' => ['label' => 'Nhập bổ sung vật tư', 'desc' => 'Bấm + Nhập bổ sung số lượng vật tư y tế'],
                ],
            ],
            [
                'id' => 'mod_doc_exam',
                'portal' => 'doctor',
                'portal_label' => 'Khối Bác sĩ (Khám chữa bệnh)',
                'color' => 'teal',
                'label' => '10. Quy trình Khám bệnh & CLS',
                'desc' => 'Hàng chờ khám, 3 bước khám chữa bệnh và thực hiện CLS',
                'items' => [
                    'doc_queue' => ['label' => 'Hàng chờ khám & chọn phòng', 'desc' => 'Xem danh sách bệnh nhi trong ngày, chọn/đổi phòng và mở ca khám'],
                    'doc_patient_info' => ['label' => 'Bước 1 — Hồ sơ & Sinh hiệu', 'desc' => 'Xem và lưu cập nhật sinh hiệu, cân nặng, dị ứng, thông tin bé'],
                    'doc_exam' => ['label' => 'Bước 2 — Khám lâm sàng & Chỉ định CLS', 'desc' => 'Lưu triệu chứng, chẩn đoán ICD-10, chỉ định CLS và chuyển bác sĩ'],
                    'doc_cls_execute' => ['label' => 'Phòng CLS — Thực hiện & trả kết quả', 'desc' => 'Xem hàng chờ phòng CLS và nhập/trả kết quả CLS'],
                    'doc_prescribe' => ['label' => 'Bước 3 — Kê đơn & Kết thúc ca', 'desc' => 'Kê đơn thuốc, hẹn tái khám và kết thúc ca khám'],
                ],
            ],
        ];
    }

    public static function getPermissionCatalog(): array
    {
        $groups = [
            'admin' => ['label' => 'Khối Quản trị (Admin)', 'color' => 'purple', 'items' => []],
            'staff' => ['label' => 'Khối Nhân viên Quầy & Kho Dược', 'color' => 'blue', 'items' => []],
            'doctor' => ['label' => 'Khối Bác sĩ Nhi khoa', 'color' => 'teal', 'items' => []],
            'customer' => [
                'label' => 'Phân hệ Cổng Phụ huynh',
                'color' => 'orange',
                'items' => [
                    'cus_booking' => ['label' => 'Đặt lịch khám trực tuyến', 'desc' => 'Chọn bé, bác sĩ, khung giờ trống và theo dõi lịch hẹn'],
                    'cus_records' => ['label' => 'Sổ Y bạ điện tử & Tiêm chủng', 'desc' => 'Xem bệnh án, kết quả CLS, đơn thuốc và lịch tiêm'],
                    'cus_payments' => ['label' => 'Thanh toán Viện phí & VietQR', 'desc' => 'Xem hóa đơn tách nguồn và thanh toán trực tuyến'],
                    'cus_ai' => ['label' => 'Trợ lý Nhi khoa KidBot AI', 'desc' => 'Hỏi triệu chứng, tính liều hạ sốt và đặt lịch qua chat'],
                ],
            ],
        ];
        foreach (self::getAssignablePermissionModules() as $mod) {
            $portal = $mod['portal'];
            foreach ($mod['items'] as $k => $meta) {
                $groups[$portal]['items'][$k] = $meta;
            }
        }
        return $groups;
    }

    public static function getAssignablePermissionKeys(): array
    {
        $keys = [];
        foreach (self::getAssignablePermissionModules() as $mod) {
            foreach (array_keys($mod['items']) as $k) {
                $keys[] = $k;
            }
        }
        return $keys;
    }

    public static function getAllPermissionKeys(): array
    {
        $keys = self::getAdminOnlyPermissionKeys();
        foreach (self::getPermissionCatalog() as $group) {
            foreach (array_keys($group['items']) as $k) {
                if (!in_array($k, $keys, true)) {
                    $keys[] = $k;
                }
            }
        }
        return $keys;
    }

    public static function getPermissionMeta(string $permKey): array
    {
        $adminOnlyMeta = [
            'adm_dashboard' => ['label' => 'Tổng quan, Lịch khám & Hóa đơn Admin', 'desc' => 'Độc quyền Quản trị viên'],
            'adm_settings' => ['label' => 'Cấu hình phòng khám', 'desc' => 'Độc quyền Quản trị viên'],
            'adm_rbac' => ['label' => 'Phân quyền nhân sự', 'desc' => 'Độc quyền Quản trị viên'],
        ];
        if (isset($adminOnlyMeta[$permKey])) {
            return array_merge($adminOnlyMeta[$permKey], ['group' => 'admin', 'group_label' => 'Độc quyền Admin']);
        }
        foreach (self::getPermissionCatalog() as $gk => $group) {
            if (isset($group['items'][$permKey])) {
                return array_merge($group['items'][$permKey], ['group' => $gk, 'group_label' => $group['label']]);
            }
        }
        return ['label' => $permKey, 'desc' => '', 'group' => 'system', 'group_label' => 'Hệ thống'];
    }

    public static function isAdminAccount(array $staffMember): bool
    {
        return !empty($staffMember['is_super_admin']) || ($staffMember['role'] ?? '') === 'admin';
    }

    public static function isAdminActor(?array $actor = null): bool
    {
        $actor = $actor ?? self::getCurrentStaff();
        return $actor ? self::isAdminAccount($actor) : false;
    }

    public static function getDefaultPermissionsForRole(string $role, string $dbRoleCode = ''): array
    {
        $perms = [];
        foreach (self::getAllPermissionKeys() as $k) {
            $perms[$k] = false;
        }
        $catalog = self::getPermissionCatalog();
        if ($role === 'admin') {
            foreach (self::getAdminOnlyPermissionKeys() as $k) {
                $perms[$k] = true;
            }
            foreach (array_keys($catalog['admin']['items']) as $k) {
                $perms[$k] = true;
            }
        } elseif ($role === 'doctor') {
            foreach (array_keys($catalog['doctor']['items']) as $k) {
                $perms[$k] = true;
            }
        } elseif ($role === 'customer') {
            foreach (array_keys($catalog['customer']['items']) as $k) {
                $perms[$k] = true;
            }
        } elseif ($dbRoleCode === 'DUOC_SI') {
            foreach (['stf_dashboard', 'adm_pharmacy_view', 'adm_pharmacy_add', 'adm_pharmacy_import', 'adm_pharmacy_edit', 'adm_pharmacy_dispose'] as $k) {
                $perms[$k] = true;
            }
        } else {
            foreach (array_keys($catalog['staff']['items']) as $k) {
                $perms[$k] = true;
            }
        }
        return $perms;
    }

    public static function normalizeStaffPermissions(array $staffMember): array
    {
        $role = $staffMember['role'] ?? 'staff';
        $dbRoleCode = (string)($staffMember['db_role_code'] ?? '');
        $defaults = self::getDefaultPermissionsForRole($role, $dbRoleCode);
        $raw = $staffMember['permissions'] ?? [];
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        $hasExplicitMap = is_array($raw) && count($raw) > 0;
        $normalized = [];
        foreach (self::getAllPermissionKeys() as $k) {
            $normalized[$k] = $hasExplicitMap ? !empty($raw[$k]) : ($defaults[$k] ?? false);
        }

        // Kế thừa tự động từ mã quyền trang cũ (nếu tài khoản chưa lưu danh sách quyền con mới)
        if ($hasExplicitMap) {
            foreach (self::getLegacyPermissionMap() as $legacyKey => $childKeys) {
                $hasAnyChildExplicit = false;
                foreach ($childKeys as $ck) {
                    if (array_key_exists($ck, $raw)) {
                        $hasAnyChildExplicit = true;
                        break;
                    }
                }
                if (!$hasAnyChildExplicit && !empty($raw[$legacyKey])) {
                    foreach ($childKeys as $ck) {
                        $normalized[$ck] = true;
                    }
                }
            }
            if (!array_key_exists('doc_cls_execute', $raw) && !empty($raw['doc_exam'])) {
                $normalized['doc_cls_execute'] = true;
            }

            // Kế thừa quyền Kho Vật tư cũ (adm_supplies / adm_supplies_*) sang nhóm quyền adm_services_* đã gộp
            $supplyActionSuffixes = ['view', 'add', 'edit', 'delete'];
            foreach ($supplyActionSuffixes as $sfx) {
                $oldSupKey = 'adm_supplies_' . $sfx;
                $newSrvKey = 'adm_services_' . $sfx;
                if (!array_key_exists($newSrvKey, $raw) && (!empty($raw[$oldSupKey]) || !empty($raw['adm_supplies']))) {
                    $normalized[$newSrvKey] = true;
                }
            }

            // Kế thừa quyền Dược sĩ cũ (stf_pharmacy / stf_dispense) sang nhóm quyền adm_pharmacy_* mới
            $cac_quyen_duoc_moi = ['adm_pharmacy_view', 'adm_pharmacy_add', 'adm_pharmacy_import', 'adm_pharmacy_edit', 'adm_pharmacy_dispose', 'adm_pharmacy_dispense'];
            $da_co_quyen_duoc_chi_tiet = false;
            foreach ($cac_quyen_duoc_moi as $ma_quyen_duoc) {
                if (array_key_exists($ma_quyen_duoc, $raw)) {
                    $da_co_quyen_duoc_chi_tiet = true;
                    break;
                }
            }
            if (!$da_co_quyen_duoc_chi_tiet) {
                if (!empty($raw['stf_pharmacy'])) {
                    foreach (['adm_pharmacy_view', 'adm_pharmacy_add', 'adm_pharmacy_import', 'adm_pharmacy_edit', 'adm_pharmacy_dispose'] as $ma_quyen_kho) {
                        $normalized[$ma_quyen_kho] = true;
                    }
                }
                if (!empty($raw['stf_dispense'])) {
                    $normalized['adm_pharmacy_view'] = true;
                    $normalized['adm_pharmacy_dispense'] = true;
                }
            }
        }

        // Bảo vệ tuyệt đối các quyền độc quyền Admin (Dashboard Admin, Cấu hình, Phân quyền)
        $isAdm = self::isAdminAccount($staffMember);
        foreach (self::getAdminOnlyPermissionKeys() as $admOnlyKey) {
            $normalized[$admOnlyKey] = $isAdm;
        }
        return $normalized;
    }

    public static function summarizeStaffPermissions(array $staffMember): array
    {
        $perms = self::normalizeStaffPermissions($staffMember);
        $activeCount = 0;
        $assignableKeys = self::getAssignablePermissionKeys();
        $byGroup = ['admin' => 0, 'doctor' => 0, 'staff' => 0, 'customer' => 0];
        foreach (self::getAssignablePermissionModules() as $mod) {
            $gk = $mod['portal'];
            foreach (array_keys($mod['items']) as $k) {
                if (!empty($perms[$k])) {
                    $activeCount++;
                    $byGroup[$gk]++;
                }
            }
        }
        return [
            'active_count' => $activeCount,
            'total_count' => count($assignableKeys),
            'by_group' => $byGroup,
        ];
    }

    private static function formatStaffRow(array $row): array
    {
        $role = self::mapDbRoleToApp($row['ten_ma_vai_tro'] ?? '', (int)($row['ma_vai_tro_id'] ?? 3));
        $perms = json_decode((string)($row['quyen_han'] ?? ''), true);
        $isSuper = (($row['ten_dang_nhap'] ?? '') === 'admin') || ((int)($row['ma_nguoi_dung_id'] ?? 0) === 1);
        $staffArr = [
            'id' => (int)$row['ma_nguoi_dung_id'],
            'username' => $row['ten_dang_nhap'] ?? $row['so_dien_thoai'],
            'full_name' => $row['ho_va_ten'],
            'phone' => $row['so_dien_thoai'],
            'email' => $row['email_lien_he'] ?? '',
            'address' => $row['dia_chi'] ?? '',
            'gender' => ($row['gioi_tinh'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
            'role' => $role,
            'db_role_code' => $row['ten_ma_vai_tro'] ?? 'LE_TAN',
            'role_label' => $row['chuc_danh_hien_thi'] ?: self::resolveRoleLabel($role),
            'title' => $row['chuc_danh_hien_thi'] ?: self::resolveRoleLabel($role),
            'specialty' => $row['ten_chuyen_khoa'] ?? ($row['chuc_danh_hien_thi'] ?? ''),
            'default_room' => $row['buong_kham_mac_dinh'] ?? ($row['phong_mac_dinh'] ?? ''),
            'exam_fee' => isset($row['gia_kham_niem_yet']) ? (float)$row['gia_kham_niem_yet'] : 200000.0,
            'status' => !empty($row['trang_thai_hoat_dong']) ? 'active' : 'off',
            'avatar' => self::makeInitials((string)$row['ho_va_ten']),
            'is_super_admin' => $isSuper,
            'permissions' => is_array($perms) ? $perms : [],
        ];
        $staffArr['permissions'] = self::normalizeStaffPermissions($staffArr);
        $staffArr['perm_summary'] = self::summarizeStaffPermissions($staffArr);
        return $staffArr;
    }

    public static function getStaff(bool $includeCustomers = false): array
    {
        $where = $includeCustomers ? '1=1' : 'u.ma_vai_tro_id != 5';
        $rows = Database::fetchAll(
            "SELECT u.*, v.ten_ma_vai_tro, bs.buong_kham_mac_dinh, bs.gia_kham_niem_yet, ck.ten_chuyen_khoa
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_nguoi_dung_id = u.ma_nguoi_dung_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             WHERE {$where}
             ORDER BY u.ma_vai_tro_id ASC, u.ma_nguoi_dung_id ASC"
        );
        return array_map([self::class, 'formatStaffRow'], $rows);
    }

    public static function getStaffById($id): ?array
    {
        $id = (int)$id;
        if ($id <= 0) {
            return null;
        }
        $row = Database::fetchOne(
            "SELECT u.*, v.ten_ma_vai_tro, bs.buong_kham_mac_dinh, bs.gia_kham_niem_yet, ck.ten_chuyen_khoa
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_nguoi_dung_id = u.ma_nguoi_dung_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             WHERE u.ma_nguoi_dung_id = ?",
            [$id]
        );
        return $row ? self::formatStaffRow($row) : null;
    }

    public static function getDefaultStaffIdForRole(?string $role = 'staff'): int
    {
        if ($role === null || $role === '') {
            return 1;
        }
        if ($role === 'customer') {
            return (int)(Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE ma_vai_tro_id = 5 AND trang_thai_hoat_dong = 1 ORDER BY ma_nguoi_dung_id ASC LIMIT 1") ?: 8);
        }
        $roleIds = match ($role) {
            'admin' => '1',
            'doctor' => '2',
            default => '3,4',
        };
        return (int)(Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE ma_vai_tro_id IN ({$roleIds}) AND trang_thai_hoat_dong = 1 ORDER BY ma_nguoi_dung_id ASC LIMIT 1") ?: 1);
    }

    public static function findStaffByUsername(string $username): ?array
    {
        $needle = trim($username);
        if ($needle === '') {
            return null;
        }
        $row = Database::fetchOne(
            "SELECT u.*, v.ten_ma_vai_tro, bs.buong_kham_mac_dinh, ck.ten_chuyen_khoa
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_nguoi_dung_id = u.ma_nguoi_dung_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             WHERE LOWER(u.ten_dang_nhap) = LOWER(?) OR u.so_dien_thoai = ? OR LOWER(u.email_lien_he) = LOWER(?)
             LIMIT 1",
            [$needle, $needle, $needle]
        );
        return $row ? self::formatStaffRow($row) : null;
    }

    public static function authenticateUser(string $identifier, string $password): array
    {
        $ident = trim($identifier);
        if ($ident === '' || trim($password) === '') {
            return ['ok' => false, 'err' => 'empty_credentials'];
        }
        // Tự động chuẩn hóa SĐT nếu người dùng nhập +84 / 84 / dấu chấm / khoảng trắng
        $sdtTim = $ident;
        if (class_exists('BoKiemTraDuLieu')) {
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($ident, false);
            if ($ktSdt['hop_le'] && !empty($ktSdt['gia_tri'])) {
                $sdtTim = (string)$ktSdt['gia_tri'];
            }
        }
        $row = Database::fetchOne(
            "SELECT u.*, v.ten_ma_vai_tro, bs.buong_kham_mac_dinh, ck.ten_chuyen_khoa
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_nguoi_dung_id = u.ma_nguoi_dung_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             WHERE LOWER(u.ten_dang_nhap) = LOWER(?) OR u.so_dien_thoai = ? OR LOWER(u.email_lien_he) = LOWER(?)
             LIMIT 1",
            [$ident, $sdtTim, $ident]
        );
        if (!$row) {
            return ['ok' => false, 'err' => 'wrong_credentials'];
        }
        // Xác thực mật khẩu 1 chiều Bcrypt TRƯỚC khi báo trạng thái khóa (tránh lộ tài khoản)
        $hash = (string)($row['mat_khau_ma_hoa'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return ['ok' => false, 'err' => 'wrong_credentials'];
        }
        if (empty($row['trang_thai_hoat_dong'])) {
            $userMeta = WorkflowStore::getMeta('wf_user_' . (int)$row['ma_nguoi_dung_id'], []);
            $lyDoKhoa = trim((string)($row['ly_do_khoa'] ?? ($userMeta['lock_reason'] ?? '')));
            return ['ok' => false, 'err' => 'inactive', 'ly_do_khoa' => $lyDoKhoa, 'user' => self::formatStaffRow($row)];
        }
        return ['ok' => true, 'user' => self::formatStaffRow($row)];
    }

    public static function getSpecialties(): array
    {
        return Database::fetchAll("SELECT ma_chuyen_khoa_id AS id, ten_chuyen_khoa AS name, mo_ta_chuyen_khoa AS description FROM chuyen_khoa ORDER BY ma_chuyen_khoa_id ASC");
    }

    public static function registerCustomerAccount(array $post): array
    {
        $ktTen = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($post['full_name'] ?? $post['name'] ?? ''), 'Họ tên phụ huynh', true);
        if (!$ktTen['hop_le']) {
            return ['ok' => false, 'err' => 'invalid_name', 'message' => $ktTen['loi']];
        }
        $name = (string)$ktTen['gia_tri'];

        $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($post['phone'] ?? ''), true);
        if (!$ktSdt['hop_le']) {
            return ['ok' => false, 'err' => 'invalid_phone', 'message' => $ktSdt['loi']];
        }
        $phone = (string)$ktSdt['gia_tri'];

        $ktEmail = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($post['email'] ?? null);
        if (!$ktEmail['hop_le']) {
            return ['ok' => false, 'err' => 'invalid_email', 'message' => $ktEmail['loi']];
        }
        $email = $ktEmail['gia_tri'];

        $password = (string)($post['password'] ?? '');
        $confirmPassword = isset($post['confirm_password']) ? (string)$post['confirm_password'] : (isset($post['nhap_lai_mat_khau']) ? (string)$post['nhap_lai_mat_khau'] : '');
        $ktMk = BoKiemTraDuLieu::kiem_tra_mat_khau($password, $confirmPassword);
        if (!$ktMk['hop_le']) {
            return ['ok' => false, 'err' => 'invalid_password', 'message' => $ktMk['loi']];
        }

        $address = trim((string)($post['address'] ?? '')) ?: null;

        $ktCccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($post['cccd'] ?? null);
        if (!$ktCccd['hop_le']) {
            return ['ok' => false, 'err' => 'invalid_cccd', 'message' => $ktCccd['loi']];
        }
        $cccd = $ktCccd['gia_tri'];

        // Validate bé ban đầu nếu người dùng nhập dở 1 trong 2 ô
        $childNameRaw = trim((string)($post['child_name'] ?? ''));
        $childDobRaw = trim((string)($post['child_dob'] ?? ''));
        $childName = '';
        $childDob = '';
        if ($childNameRaw !== '' || $childDobRaw !== '') {
            $ktBe = BoKiemTraDuLieu::kiem_tra_ho_ten($childNameRaw, 'Họ tên bé', true);
            if (!$ktBe['hop_le']) {
                return ['ok' => false, 'err' => 'invalid_child', 'message' => $ktBe['loi']];
            }
            $ktNs = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($childDobRaw);
            if (!$ktNs['hop_le']) {
                return ['ok' => false, 'err' => 'invalid_child_dob', 'message' => $ktNs['loi']];
            }
            $childName = (string)$ktBe['gia_tri'];
            $childDob = (string)$ktNs['gia_tri'];
        }

        $exists = Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? LIMIT 1", [$phone]);
        if ($exists) {
            return ['ok' => false, 'err' => 'phone_exists', 'message' => 'Số điện thoại này đã được đăng ký tài khoản Phụ huynh. Vui lòng chuyển sang Đăng nhập.'];
        }

        $uname = 'ph_' . $phone;
        $permsJson = json_encode(self::getDefaultPermissionsForRole('customer'), JSON_UNESCAPED_UNICODE);

        $parentDobRaw = trim((string)($post['dob'] ?? ''));
        $parentDobIso = null;
        if ($parentDobRaw !== '') {
            $parentDobIso = self::toIsoDate($parentDobRaw);
            if (!$parentDobIso || $parentDobIso > date('Y-m-d')) {
                return ['ok' => false, 'err' => 'invalid_dob', 'message' => 'Ngày sinh phụ huynh không hợp lệ.'];
            }
        }
        $parentGenderRaw = trim((string)($post['gender'] ?? 'Nữ'));
        $parentGenderDb = (stripos($parentGenderRaw, 'Nam') !== false) ? 'NAM' : 'NU';

        WorkflowStore::ensureUserDobColumn();
        $startedTx = Database::beginTransaction();
        try {
            $newId = Database::insert(
                "INSERT INTO nguoi_dung (ten_dang_nhap, so_dien_thoai, so_cccd, mat_khau_ma_hoa, ho_va_ten, email_lien_he, dia_chi, gioi_tinh, ngay_sinh, ma_vai_tro_id, chuc_danh_hien_thi, quyen_han, trang_thai_hoat_dong)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 5, 'Phụ huynh', ?, 1)",
                [$uname, $phone, $cccd, BoKiemTraDuLieu::ma_hoa_mat_khau($password), $name, $email, $address, $parentGenderDb, $parentDobIso, $permsJson]
            );
            WorkflowStore::setMeta('wf_user_' . (int)$newId, [
                'dob' => (string)($parentDobIso ?? ''),
                'cccd' => (string)($cccd ?? ''),
                'address' => (string)($address ?? ''),
            ]);
            // Tự động liên kết hồ sơ bé & phiếu hẹn cũ có cùng SĐT về tài khoản vừa tạo
            Database::execute(
                "UPDATE ho_so_benh_nhi SET ma_phu_huynh_nguoi_dung_id = ?, ho_ten_nguoi_giam_ho = CASE WHEN ho_ten_nguoi_giam_ho = '' THEN ? ELSE ho_ten_nguoi_giam_ho END WHERE so_dien_thoai_tra_cuu = ? AND (ma_phu_huynh_nguoi_dung_id IS NULL OR ma_phu_huynh_nguoi_dung_id = 0)",
                [(int)$newId, $name, $phone]
            );
            Database::execute(
                "UPDATE phieu_hen_kham SET ma_tai_khoan_phu_huynh = ? WHERE so_dien_thoai_dat = ? AND (ma_tai_khoan_phu_huynh IS NULL OR ma_tai_khoan_phu_huynh = 0)",
                [(int)$newId, $phone]
            );
            if ($childName !== '' && $childDob !== '') {
                $childRes = PatientModel::create([
                    'name' => $childName,
                    'dob' => $childDob,
                    'gender' => str_contains(mb_strtolower((string)($post['child_gender'] ?? '')), 'nữ') ? 'Nữ' : 'Nam',
                    'guardian' => $name,
                    'guardian_phone' => $phone,
                    'parent_user_id' => (int)$newId,
                    'relation' => $relation,
                    'email' => (string)($email ?? ''),
                    'address' => (string)($address ?? ''),
                    'parent_cccd' => (string)($cccd ?? ''),
                ]);
                if (!empty($childRes['error'])) {
                    throw new RuntimeException((string)$childRes['error']);
                }
            }
            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['ok' => false, 'err' => 'register_failed', 'message' => $e->getMessage()];
        }

        $user = self::getStaffById($newId);
        return ['ok' => true, 'user' => $user];
    }

    public static function changeUserPassword(int $userId, string $oldPassword, string $newPassword, ?string $confirmNewPassword = null): array
    {
        if ($userId <= 0 || trim($oldPassword) === '') {
            return ['error' => 'Vui lòng nhập mật khẩu hiện tại.', 'code' => 'LOI_DU_LIEU'];
        }
        $ktMk = BoKiemTraDuLieu::kiem_tra_mat_khau($newPassword, $confirmNewPassword);
        if (!$ktMk['hop_le']) {
            return ['error' => $ktMk['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $row = Database::fetchOne("SELECT ma_nguoi_dung_id, mat_khau_ma_hoa FROM nguoi_dung WHERE ma_nguoi_dung_id = ?", [$userId]);
        if (!$row) {
            return ['error' => 'Không tìm thấy tài khoản.', 'code' => 'KHONG_TIM_THAY_TAI_KHOAN'];
        }
        $hash = (string)($row['mat_khau_ma_hoa'] ?? '');
        if ($hash === '' || !password_verify($oldPassword, $hash)) {
            return ['error' => 'Mật khẩu hiện tại không chính xác.', 'code' => 'SAI_MAT_KHAU_CU'];
        }
        if ($oldPassword === $newPassword) {
            return ['error' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.', 'code' => 'MAT_KHAU_MOI_TRUNG_CU'];
        }
        Database::execute(
            "UPDATE nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_nguoi_dung_id = ?",
            [BoKiemTraDuLieu::ma_hoa_mat_khau($newPassword), $userId]
        );
        return ['ok' => true, 'code' => 'DOI_MAT_KHAU_THANH_CONG', 'message' => 'Đã đổi mật khẩu thành công.'];
    }

    public static function resetCustomerPassword(string $phone, string $newPassword): array
    {
        return [
            'error' => 'Chức năng tự đặt lại mật khẩu chỉ bằng SĐT đã bị khóa để bảo mật hồ sơ bệnh nhi. Vui lòng liên hệ Quầy Lễ tân hoặc Quản trị viên để xác minh và cấp lại mật khẩu.',
            'code' => 'CHUA_XAC_MINH',
        ];
    }

    public static function getCurrentStaff(): ?array
    {
        if (!isLoggedIn()) {
            return null;
        }
        if (!empty($_SESSION['auth_staff_id'])) {
            $found = self::getStaffById((int)$_SESSION['auth_staff_id']);
            if ($found) {
                return $found;
            }
        }
        if (!empty($_SESSION['user']['id'])) {
            $found = self::getStaffById((int)$_SESSION['user']['id']);
            if ($found) {
                return $found;
            }
        }
        return null;
    }

    public static function getActiveActor(): ?array
    {
        return self::getCurrentStaff();
    }

    /** Tên bác sĩ đang đăng nhập, rỗng nếu phiên hiện tại không phải bác sĩ. */
    public static function currentDoctorName(): string
    {
        if (getCurrentRole() !== 'doctor') {
            return '';
        }
        $staff = self::getCurrentStaff();
        return trim((string)($staff['full_name'] ?? ''));
    }

    /** Luôn bật kiểm soát RBAC — tuyệt đối không bỏ qua kiểm tra khi chưa đăng nhập */
    public static function shouldEnforceRbac(): bool
    {
        return true;
    }

    private static function checkActorPerm(array $actor, array $perms, string $permKey): bool
    {
        if (in_array($permKey, self::getAdminOnlyPermissionKeys(), true)) {
            return self::isAdminAccount($actor);
        }
        $legacyMap = self::getLegacyPermissionMap();
        if (isset($legacyMap[$permKey])) {
            foreach ($legacyMap[$permKey] as $ck) {
                if (!empty($perms[$ck])) {
                    return true;
                }
            }
            return false;
        }
        return !empty($perms[$permKey]);
    }

    public static function hasPermission(string $permKey): bool
    {
        $actor = self::getCurrentStaff();
        if (!$actor) {
            return false;
        }
        $perms = self::normalizeStaffPermissions($actor);
        return self::checkActorPerm($actor, $perms, $permKey);
    }

    public static function hasAnyPermission(array $permKeys): bool
    {
        $actor = self::getCurrentStaff();
        if (!$actor) {
            return false;
        }
        $perms = self::normalizeStaffPermissions($actor);
        foreach ($permKeys as $permKey) {
            if (self::checkActorPerm($actor, $perms, (string)$permKey)) {
                return true;
            }
        }
        return false;
    }

    public static function can(string $permKey): bool
    {
        return !self::shouldEnforceRbac() || self::hasPermission($permKey);
    }

    public static function permLockAttr(string $permKey, string $actionLabel = ''): string
    {
        if (self::can($permKey)) {
            return '';
        }
        $label = $actionLabel !== '' ? $actionLabel : (self::getPermissionMeta($permKey)['label'] ?? $permKey);
        return ' data-kc-locked-perm="' . htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-kc-locked-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"'
            . ' title="Bạn không đủ quyền hạn: ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '"';
    }

    public static function getLandingUrlForActor(array $actor): string
    {
        $perms = self::normalizeStaffPermissions($actor);
        $role = $actor['role'] ?? 'staff';
        $priorityMap = [
            'admin' => [
                'adm_dashboard' => 'index.php?page=admin&action=dashboard',
                'adm_staff' => 'index.php?page=admin&action=staff',
                'adm_shifts' => 'index.php?page=admin&action=staff&tab=shifts',
                'adm_customers' => 'index.php?page=admin&action=customers',
                'adm_pharmacy' => 'index.php?page=admin&action=pharmacy',
                'adm_services' => 'index.php?page=admin&action=services',
                'adm_settings' => 'index.php?page=admin&action=settings',
            ],
            'doctor' => [
                'doc_queue' => 'index.php?page=doctor&action=dashboard',
                'doc_patient_info' => 'index.php?page=doctor&action=patientInfo',
                'doc_exam' => 'index.php?page=doctor&action=examinationRecord',
                'doc_cls_execute' => 'index.php?page=doctor&action=clsQueue',
                'doc_prescribe' => 'index.php?page=doctor&action=prescription',
            ],
            'staff' => [
                'stf_dashboard' => 'index.php?page=staff&action=tong_quan',
                'stf_reception' => 'index.php?page=staff&action=tiep_nhan',
                'stf_appointments' => 'index.php?page=staff&action=lich_hen',
                'stf_cashier' => 'index.php?page=staff&action=thu_ngan',
                'stf_services_supplies' => 'index.php?page=staff&action=dich_vu_vat_tu',
                'adm_pharmacy' => 'index.php?page=admin&action=pharmacy',
            ],
            'customer' => [
                'cus_booking' => 'index.php?page=customer&action=tai_khoan',
                'cus_records' => 'index.php?page=customer&action=lich_su_kham_va_hoa_don',
                'cus_payments' => 'index.php?page=customer&action=lich_su_kham_va_hoa_don',
                'cus_ai' => 'index.php?page=customer&action=tro_ly_ao',
            ],
        ];
        if ($role === 'customer') {
            return 'index.php?page=customer&action=tai_khoan';
        }
        $order = array_merge($priorityMap[$role] ?? [], $priorityMap['staff'], $priorityMap['doctor'], $priorityMap['admin']);
        foreach ($order as $key => $url) {
            if (self::checkActorPerm($actor, $perms, $key)) {
                return $url;
            }
        }
        return 'index.php?page=admin&action=forbidden';
    }

    public static function getPermissionLogs(): array
    {
        $rows = Database::fetchAll("SELECT * FROM nhat_ky_phan_quyen ORDER BY ma_log_id DESC LIMIT 50");
        return array_map(fn($r) => [
            'id' => (int)$r['ma_log_id'],
            'time' => self::formatVnDateTime($r['thoi_gian']),
            'actor' => $r['nguoi_thuc_hien'],
            'target_name' => $r['doi_tuong_nhan_su'],
            'action_type' => 'Cập nhật quyền',
            'summary' => $r['hanh_dong'],
        ], $rows);
    }

    private static function appendPermissionLog(string $targetName, string $actionText): void
    {
        $actor = self::getActiveActor();
        $actorName = $actor ? $actor['full_name'] : 'Quản trị viên (Admin)';
        Database::insert(
            "INSERT INTO nhat_ky_phan_quyen (nguoi_thuc_hien, doi_tuong_nhan_su, hanh_dong, thoi_gian) VALUES (?, ?, ?, ?)",
            [$actorName, $targetName, $actionText, date('Y-m-d H:i:s')]
        );
    }

    private static function resolveRoleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Chủ phòng khám / Quản lý',
            'doctor' => 'Bác sĩ Nhi khoa',
            'customer' => 'Phụ huynh / Khách hàng',
            default => 'Nhân viên Quầy & Kho',
        };
    }

    public static function addStaff(array $post): array
    {
        $fullName = trim((string)($post['full_name'] ?? ''));
        $usernameRaw = strtolower(preg_replace('/\s+/', '', trim((string)($post['username'] ?? ''))));
        $username = $usernameRaw !== '' ? $usernameRaw : null;
        $phoneRaw = trim((string)($post['phone'] ?? ''));
        $phone = $phoneRaw;
        if (class_exists('BoKiemTraDuLieu')) {
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($phoneRaw, true);
            if (!$ktSdt['hop_le']) {
                return ['ok' => false, 'msg' => 'staff_invalid', 'error' => $ktSdt['loi']];
            }
            $phone = (string)$ktSdt['gia_tri'];
        }
        $role = $post['role'] ?? 'staff';
        $email = trim((string)($post['email'] ?? ''));
        $rawPw = trim((string)($post['password'] ?? ''));

        if ($fullName === '' || $phone === '') {
            return ['ok' => false, 'msg' => 'staff_invalid'];
        }
        if ($rawPw !== '' && mb_strlen($rawPw, 'UTF-8') < 6) {
            return ['ok' => false, 'msg' => 'staff_pw_short'];
        }
        $plainPw = $rawPw !== '' ? $rawPw : '123456';

        if ($username !== null) {
            $dup = Database::fetchOne(
                "SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE LOWER(ten_dang_nhap)=LOWER(?) OR so_dien_thoai=? LIMIT 1",
                [$username, $phone]
            );
        } else {
            $dup = Database::fetchOne(
                "SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? LIMIT 1",
                [$phone]
            );
        }
        if ($dup) {
            return ['ok' => false, 'msg' => 'staff_phone_exists'];
        }

        $roleId = match ($role) {
            'admin' => 1,
            'doctor' => 2,
            default => 3,
        };
        $roleTitle = self::resolveRoleLabel($role);
        $perms = self::getDefaultPermissionsForRole($role, '');
        $permsJson = json_encode($perms, JSON_UNESCAPED_UNICODE);
        $newUid = Database::insert(
            "INSERT INTO nguoi_dung (ten_dang_nhap, so_dien_thoai, mat_khau_ma_hoa, ho_va_ten, email_lien_he, ma_vai_tro_id, chuc_danh_hien_thi, phong_mac_dinh, quyen_han, trang_thai_hoat_dong)
             VALUES (?, ?, ?, ?, ?, ?, ?, '', ?, 1)",
            [$username, $phone, password_hash($plainPw, PASSWORD_BCRYPT), $fullName, $email, $roleId, $roleTitle, $permsJson]
        );

        if ($role === 'doctor') {
            $rawFee = isset($post['exam_fee']) && $post['exam_fee'] !== '' ? (float)$post['exam_fee'] : -1;
            $fee = $rawFee >= 0 ? $rawFee : (float)(self::getSettings()['exam_fee'] ?? 200000);
            Database::insert(
                "INSERT INTO ho_so_bac_si (ma_nguoi_dung_id, ma_chuyen_khoa_id, so_chung_chi_hanh_nghe, hoc_ham_hoc_vi, gia_kham_niem_yet, trang_thai_realtime, diem_danh_gia_sao, buong_kham_mac_dinh)
                 VALUES (?, 1, ?, 'BS.CKI', ?, 'SAN_SANG', 5.00, '')",
                [$newUid, 'CCHN-' . date('Y') . '-' . sprintf('%03d', $newUid), $fee]
            );
        }

        WorkflowStore::bumpSyncTick('staff_updated');
        self::appendPermissionLog($fullName, 'Tạo mới tài khoản vai trò ' . $roleTitle);
        return ['ok' => true, 'id' => $newUid, 'msg' => 'staff_added'];
    }

    public static function updateStaff(array $post): array
    {
        $id = (int)($post['id'] ?? 0);
        $existing = self::getStaffById($id);
        if (!$existing) {
            return ['ok' => false, 'msg' => 'staff_invalid'];
        }
        $fullName = trim((string)($post['full_name'] ?? $existing['full_name']));
        $phoneRaw = trim((string)($post['phone'] ?? $existing['phone']));
        $phone = $phoneRaw;
        if (class_exists('BoKiemTraDuLieu')) {
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($phoneRaw, true);
            if (!$ktSdt['hop_le']) {
                return ['ok' => false, 'msg' => 'staff_invalid', 'error' => $ktSdt['loi']];
            }
            $phone = (string)$ktSdt['gia_tri'];
        }
        $email = array_key_exists('email', $post) ? trim((string)$post['email']) : (string)($existing['email'] ?? '');
        $role = $post['role'] ?? $existing['role'];
        $rawPw = trim((string)($post['password'] ?? ''));

        if ($fullName === '' || $phone === '') {
            return ['ok' => false, 'msg' => 'staff_invalid'];
        }
        if ($rawPw !== '' && mb_strlen($rawPw, 'UTF-8') < 6) {
            return ['ok' => false, 'msg' => 'staff_pw_short'];
        }

        $dup = Database::fetchOne(
            "SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_nguoi_dung_id != ? LIMIT 1",
            [$phone, $id]
        );
        if ($dup) {
            return ['ok' => false, 'msg' => 'staff_phone_exists'];
        }

        $roleId = match ($role) {
            'admin' => 1,
            'doctor' => 2,
            default => 3,
        };
        $roleTitle = self::resolveRoleLabel($role);

        $sets = ['ho_va_ten=?', 'so_dien_thoai=?', 'email_lien_he=?', 'ma_vai_tro_id=?', 'chuc_danh_hien_thi=?', "phong_mac_dinh=''"];
        $params = [$fullName, $phone, $email, $roleId, $roleTitle];
        if ($rawPw !== '') {
            $sets[] = 'mat_khau_ma_hoa=?';
            $params[] = password_hash($rawPw, PASSWORD_BCRYPT);
        }
        $params[] = $id;
        Database::execute(
            "UPDATE nguoi_dung SET " . implode(', ', $sets) . " WHERE ma_nguoi_dung_id=?",
            $params
        );

        if ($role === 'doctor') {
            $docRow = Database::fetchOne("SELECT ma_bac_si_id, gia_kham_niem_yet FROM ho_so_bac_si WHERE ma_nguoi_dung_id=?", [$id]);
            $hasFeeInput = array_key_exists('exam_fee', $post) && $post['exam_fee'] !== '';
            $newDocFee = $hasFeeInput ? max(0.0, (float)$post['exam_fee']) : null;
            if ($docRow) {
                $oldDocFee = (float)($docRow['gia_kham_niem_yet'] ?? 200000);
                if ($newDocFee !== null) {
                    Database::execute(
                        "UPDATE ho_so_bac_si SET buong_kham_mac_dinh='', gia_kham_niem_yet=? WHERE ma_nguoi_dung_id=?",
                        [$newDocFee, $id]
                    );
                    if (abs($newDocFee - $oldDocFee) > 0.01) {
                        self::syncPendingDoctorFee((int)$docRow['ma_bac_si_id'], $fullName, $oldDocFee, $newDocFee);
                    }
                } else {
                    Database::execute(
                        "UPDATE ho_so_bac_si SET buong_kham_mac_dinh='' WHERE ma_nguoi_dung_id=?",
                        [$id]
                    );
                }
            } else {
                $fee = $newDocFee !== null ? $newDocFee : (float)(self::getSettings()['exam_fee'] ?? 200000);
                Database::insert(
                    "INSERT INTO ho_so_bac_si (ma_nguoi_dung_id, ma_chuyen_khoa_id, so_chung_chi_hanh_nghe, hoc_ham_hoc_vi, gia_kham_niem_yet, trang_thai_realtime, buong_kham_mac_dinh)
                     VALUES (?, 1, ?, 'BS.CKI', ?, 'SAN_SANG', '')",
                    [$id, 'CCHN-' . date('Y') . '-' . sprintf('%03d', $id), $fee]
                );
            }
        }
        WorkflowStore::bumpSyncTick('staff_updated');
        return ['ok' => true, 'msg' => 'staff_updated'];
    }

    public static function updateStaffPermissions(array $post): array
    {
        $actor = self::getCurrentStaff();
        if (!$actor || !self::isAdminAccount($actor)) {
            return ['ok' => false, 'msg' => 'forbidden', 'error' => 'Chỉ Quản trị viên (Admin) mới được phép thay đổi phân quyền.'];
        }
        $id = (int)($post['id'] ?? 0);
        $staff = self::getStaffById($id);
        if (!$staff) {
            return ['ok' => false, 'msg' => 'staff_not_found', 'error' => 'Không tìm thấy tài khoản nhân sự.'];
        }
        $isTargetAdmin = self::isAdminAccount($staff);
        $isSelf = ((int)$staff['id'] === (int)($actor['id'] ?? 0));
        if ($isTargetAdmin && !$isSelf) {
            return ['ok' => false, 'msg' => 'cannot_edit_other_admin', 'error' => 'Không thể thay đổi quyền của tài khoản Quản trị viên (Admin) khác.'];
        }
        $submitted = $post['perms'] ?? [];
        if (is_string($submitted)) {
            $submitted = json_decode($submitted, true) ?: [];
        }
        $perms = [];
        foreach (self::getAssignablePermissionKeys() as $k) {
            $perms[$k] = !empty($submitted[$k]);
        }
        $isTargetAdmin = self::isAdminAccount($staff);
        foreach (self::getAdminOnlyPermissionKeys() as $admOnlyKey) {
            $perms[$admOnlyKey] = $isTargetAdmin;
        }

        $oldPerms = $staff['permissions'] ?? [];
        $granted = [];
        $revoked = [];
        foreach (self::getAssignablePermissionKeys() as $k) {
            $v = !empty($perms[$k]);
            $was = !empty($oldPerms[$k]);
            if ($v && !$was) {
                $granted[] = self::getPermissionMeta($k)['label'];
            } elseif (!$v && $was) {
                $revoked[] = self::getPermissionMeta($k)['label'];
            }
        }

        Database::execute("UPDATE nguoi_dung SET quyen_han = ? WHERE ma_nguoi_dung_id = ?", [json_encode($perms, JSON_UNESCAPED_UNICODE), $id]);
        $summary = 'Cập nhật phân quyền' . (!empty($granted) ? (' · Cấp: ' . implode(', ', $granted)) : '') . (!empty($revoked) ? (' · Thu hồi: ' . implode(', ', $revoked)) : '');
        self::appendPermissionLog($staff['full_name'], $summary);
        $updated = self::getStaffById($id);
        return [
            'ok' => true,
            'msg' => 'perm_saved',
            'staff' => $updated,
            'logs' => self::getPermissionLogs(),
        ];
    }

    public static function updateAdminProfile(int $adminId, array $post): array
    {
        $existing = self::getStaffById($adminId);
        if (!$existing || !self::isAdminAccount($existing)) {
            return ['ok' => false, 'msg' => 'admin_profile_invalid', 'error' => 'Không tìm thấy tài khoản Quản trị viên hợp lệ.'];
        }
        $fullName = trim((string)($post['full_name'] ?? ''));
        $phone = trim((string)($post['phone'] ?? ''));
        $email = trim((string)($post['email'] ?? ''));
        $specialty = trim((string)($post['specialty'] ?? ''));
        $address = trim((string)($post['address'] ?? ''));

        if ($fullName === '' || $phone === '') {
            return ['ok' => false, 'msg' => 'admin_profile_invalid'];
        }
        $dup = Database::fetchOne(
            "SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_nguoi_dung_id != ? LIMIT 1",
            [$phone, $adminId]
        );
        if ($dup) {
            return ['ok' => false, 'msg' => 'admin_phone_exists'];
        }

        $titleVal = $specialty !== '' ? $specialty : self::resolveRoleLabel('admin');
        Database::execute(
            "UPDATE nguoi_dung SET ho_va_ten = ?, so_dien_thoai = ?, email_lien_he = ?, chuc_danh_hien_thi = ?, dia_chi = ? WHERE ma_nguoi_dung_id = ?",
            [$fullName, $phone, $email, $titleVal, $address, $adminId]
        );

        if ((int)($_SESSION['auth_staff_id'] ?? 0) === $adminId && isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['name'] = $fullName;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['title'] = $titleVal;
            $_SESSION['user']['avatar'] = self::makeInitials($fullName);
        }

        return ['ok' => true, 'msg' => 'admin_profile_updated'];
    }

    public static function changeAdminOwnPassword(int $adminId, string $newPw, string $confirmPw): array
    {
        $existing = self::getStaffById($adminId);
        if (!$existing || !self::isAdminAccount($existing)) {
            return ['ok' => false, 'msg' => 'admin_profile_invalid', 'error' => 'Không tìm thấy tài khoản Quản trị viên hợp lệ.'];
        }
        $newPw = trim($newPw);
        $confirmPw = trim($confirmPw);
        if (mb_strlen($newPw, 'UTF-8') < 6) {
            return ['ok' => false, 'msg' => 'admin_pw_short'];
        }
        if ($newPw !== $confirmPw) {
            return ['ok' => false, 'msg' => 'admin_pw_mismatch'];
        }
        Database::execute(
            "UPDATE nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_nguoi_dung_id = ?",
            [password_hash($newPw, PASSWORD_BCRYPT), $adminId]
        );
        return ['ok' => true, 'msg' => 'admin_pw_changed'];
    }

    public static function getAffectedVisitsForDoctor(string $doctorName): array
    {
        $appts = [];
        foreach (AppointmentModel::all() as $a) {
            if (self::isSameDoctor($a['doctor'] ?? '', $doctorName) && in_array($a['status'] ?? '', ['waiting', 'checked_in'], true)) {
                $appts[] = $a;
            }
        }
        $queue = [];
        foreach (QueueModel::all() as $q) {
            if (self::isSameDoctor($q['doctor'] ?? '', $doctorName) && in_array($q['status'] ?? '', ['waiting', 'in-progress'], true)) {
                $queue[] = $q;
            }
        }
        return ['appointments' => $appts, 'queue' => $queue];
    }

    public static function getAllLockedDoctorAppointmentAlerts(): array
    {
        $alerts = [];
        foreach (DoctorModel::all() as $doc) {
            if (($doc['status'] ?? '') === 'off') {
                $affected = self::getAffectedVisitsForDoctor($doc['name']);
                $cntA = count($affected['appointments']);
                $cntQ = count($affected['queue']);
                if ($cntA > 0 || $cntQ > 0) {
                    $alerts[] = [
                        'doctor_id' => $doc['id'],
                        'doctor_name' => $doc['name'],
                        'room' => $doc['current_room'] ?? '',
                        'appointment_count' => $cntA,
                        'queue_count' => $cntQ,
                        'appointments' => $affected['appointments'],
                    ];
                }
            }
        }
        return $alerts;
    }

    public static function toggleStaffStatusDetailed(int $id): array
    {
        $staff = self::getStaffById($id);
        if (!$staff) {
            return ['msg' => 'staff_not_found', 'affected_appointments' => 0, 'affected_queue' => 0];
        }
        if (!empty($staff['is_super_admin'])) {
            return ['msg' => 'cannot_lock_super_admin', 'affected_appointments' => 0, 'affected_queue' => 0];
        }
        $nextActive = ($staff['status'] === 'active') ? 0 : 1;
        Database::execute("UPDATE nguoi_dung SET trang_thai_hoat_dong = ? WHERE ma_nguoi_dung_id = ?", [$nextActive, $id]);

        $affAppts = 0;
        $affQueue = 0;
        if ($staff['role'] === 'doctor') {
            Database::execute(
                "UPDATE ho_so_bac_si SET trang_thai_realtime = ? WHERE ma_nguoi_dung_id = ?",
                [$nextActive ? 'SAN_SANG' : 'NGHI_CA', $id]
            );
            if ($nextActive === 0) {
                $aff = self::getAffectedVisitsForDoctor($staff['full_name']);
                $affAppts = count($aff['appointments']);
                $affQueue = count($aff['queue']);
            }
        }
        return [
            'msg' => $nextActive ? 'status_activated' : 'status_locked',
            'affected_appointments' => $affAppts,
            'affected_queue' => $affQueue,
        ];
    }

    public static function toggleStaffStatus(int $id): string
    {
        return self::toggleStaffStatusDetailed($id)['msg'];
    }

    /* =========================================================================
     * 3. BUỒNG KHÁM & MA TRẬN CA TRỰC (buong_kham, ca_truc_tuan_mau)
     * ========================================================================= */

    public static function getRooms(): array
    {
        $rows = Database::fetchAll("SELECT * FROM buong_kham ORDER BY ma_buong_kham_id ASC");
        $queueWaitCounts = [];
        foreach (Database::fetchAll("SELECT ma_buong_kham_id, COUNT(*) AS cnt FROM hang_doi_kham_benh WHERE trang_thai = 'waiting' GROUP BY ma_buong_kham_id") as $qc) {
            $queueWaitCounts[(int)$qc['ma_buong_kham_id']] = (int)$qc['cnt'];
        }
        return array_map(function ($r) use ($queueWaitCounts) {
            $stMap = [
                'SAN_SANG' => ['status' => 'active', 'label' => 'Đang hoạt động'],
                'DANG_KHAM' => ['status' => 'busy', 'label' => 'Đang có ca khám'],
                'TAM_NGHI' => ['status' => 'paused', 'label' => 'Tạm nghỉ / Bảo trì'],
            ];
            $st = $stMap[$r['trang_thai_van_hanh'] ?? 'SAN_SANG'] ?? ['status' => 'active', 'label' => 'Đang hoạt động'];
            return [
                'id' => (int)$r['ma_buong_kham_id'],
                'code' => $r['ma_dinh_danh_buong'],
                'name' => $r['ten_buong_kham'],
                'type' => $r['loai_buong'],
                'doctor' => $r['bac_si_phu_trach'] ?: 'Chưa phân công',
                'specialty' => $r['chuyen_khoa_hien_tai'] ?: 'Nhi khoa',
                'status' => $st['status'],
                'status_label' => $st['label'],
                'current_patient' => $r['benh_nhi_hien_tai'] ?? null,
                'waiting' => $queueWaitCounts[(int)$r['ma_buong_kham_id']] ?? 0,
                'active' => !empty($r['trang_thai_buong']),
            ];
        }, $rows);
    }

    public static function getShifts(): array
    {
        $rooms = self::getRooms();
        $docsById = [];
        foreach (DoctorModel::all() as $d) {
            $docsById[(int)$d['id']] = $d['name'];
        }
        $rows = Database::fetchAll("SELECT * FROM ca_truc_tuan_mau ORDER BY ma_buong_kham_id ASC, thu_trong_tuan ASC");
        $matrix = [];
        foreach ($rooms as $r) {
            $matrix[$r['code']] = [
                'room_id' => $r['id'],
                'room_name' => $r['name'],
                'days' => [],
            ];
            for ($thu = 2; $thu <= 8; $thu++) {
                $matrix[$r['code']]['days'][$thu] = ['morning' => '', 'afternoon' => ''];
            }
        }
        foreach ($rows as $row) {
            foreach ($rooms as $r) {
                if ((int)$r['id'] === (int)$row['ma_buong_kham_id']) {
                    $thu = (int)$row['thu_trong_tuan'];
                    $matrix[$r['code']]['days'][$thu] = [
                        'morning' => $docsById[(int)($row['ca_sang_bac_si_id'] ?? 0)] ?? '',
                        'afternoon' => $docsById[(int)($row['ca_chieu_bac_si_id'] ?? 0)] ?? '',
                    ];
                }
            }
        }
        return $matrix;
    }

    public static function saveShiftMatrix(array $shiftsInput): void
    {
        $rooms = self::getRooms();
        $roomCodeToId = [];
        foreach ($rooms as $r) {
            $roomCodeToId[$r['code']] = (int)$r['id'];
            $roomCodeToId[(string)$r['id']] = (int)$r['id'];
        }
        $doctors = DoctorModel::all();
        $findDocId = function ($name) use ($doctors) {
            $name = trim((string)$name);
            if ($name === '') {
                return null;
            }
            if (ctype_digit($name)) {
                return (int)$name;
            }
            foreach ($doctors as $d) {
                if (self::isSameDoctor($d['name'], $name)) {
                    return (int)$d['id'];
                }
            }
            return null;
        };

        foreach ($shiftsInput as $roomKey => $days) {
            $roomId = $roomCodeToId[(string)$roomKey] ?? null;
            if (!$roomId || !is_array($days)) {
                continue;
            }
            foreach ($days as $thu => $slots) {
                $thuInt = (int)$thu;
                if ($thuInt < 2 || $thuInt > 8) {
                    continue;
                }
                $mId = $findDocId($slots['morning'] ?? '');
                $aId = $findDocId($slots['afternoon'] ?? '');
                $existing = Database::fetchOne("SELECT ma_ca_id FROM ca_truc_tuan_mau WHERE ma_buong_kham_id=? AND thu_trong_tuan=?", [$roomId, $thuInt]);
                if ($existing) {
                    Database::execute("UPDATE ca_truc_tuan_mau SET ca_sang_bac_si_id=?, ca_chieu_bac_si_id=? WHERE ma_ca_id=?", [$mId, $aId, $existing['ma_ca_id']]);
                } else {
                    Database::insert("INSERT INTO ca_truc_tuan_mau (ma_buong_kham_id, thu_trong_tuan, ca_sang_bac_si_id, ca_chieu_bac_si_id) VALUES (?, ?, ?, ?)", [$roomId, $thuInt, $mId, $aId]);
                }
            }
        }
    }

    /* =========================================================================
     * 4. DỊCH VỤ, VẬT TƯ & ĐƠN THUỐC MẪU
     * ========================================================================= */

    public static function getServiceSupplyLinks(): array
    {
        try {
            $rows = Database::fetchAll(
                "SELECT l.ma_dich_vu_id, l.ma_vat_tu_id, l.so_luong_mac_dinh, l.bat_buoc,
                        v.ten_vat_tu, v.don_vi_tinh, v.don_gia, v.ton_kho
                 FROM dich_vu_vat_tu l
                 JOIN vat_tu_y_te v ON v.ma_vat_tu_id = l.ma_vat_tu_id
                 WHERE v.trang_thai_ap_dung = 1
                 ORDER BY l.bat_buoc DESC, l.ma_lien_ket_id ASC"
            );
            $byService = [];
            foreach ($rows as $r) {
                $sid = (int)$r['ma_dich_vu_id'];
                $byService[$sid][] = [
                    'supply_id' => (int)$r['ma_vat_tu_id'],
                    'name' => $r['ten_vat_tu'],
                    'unit' => $r['don_vi_tinh'],
                    'price' => (float)$r['don_gia'],
                    'stock' => (int)$r['ton_kho'],
                    'qty' => max(1, (int)$r['so_luong_mac_dinh']),
                    'mandatory' => !empty($r['bat_buoc']),
                ];
            }
            return $byService;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function enforceSuppliesForServices(array $serviceIds, array $postedSupplies): array
    {
        $clean = [];
        $isList = !empty($postedSupplies) && array_is_list($postedSupplies);
        foreach ($postedSupplies as $k => $v) {
            if ($isList && is_numeric($v)) {
                $clean[(int)$v] = max(1, (int)($clean[(int)$v] ?? 1));
            } elseif (is_array($v)) {
                $q = (int)($v['qty'] ?? 0);
                if ($q > 0) {
                    $clean[(int)$k] = $q;
                }
            } elseif ((int)$k > 0 && (int)$v > 0) {
                $clean[(int)$k] = (int)$v;
            }
        }
        $links = self::getServiceSupplyLinks();
        foreach ($serviceIds as $sid) {
            $sid = (int)$sid;
            foreach ($links[$sid] ?? [] as $lk) {
                if (!empty($lk['mandatory'])) {
                    $spId = (int)$lk['supply_id'];
                    $reqQty = max(1, (int)$lk['qty']);
                    $clean[$spId] = max($reqQty, (int)($clean[$spId] ?? 0));
                }
            }
        }
        return $clean;
    }

    public static function deductSupplyStockForEmr(int $emrId): void
    {
        if ($emrId <= 0) return;
        $emr = Database::fetchOne("SELECT du_thao_kham_benh FROM benh_an_dien_tu_emr WHERE ma_benh_an_id=?", [$emrId]);
        $meta = json_decode((string)($emr['du_thao_kham_benh'] ?? ''), true);
        if (!is_array($meta)) $meta = [];
        if (!empty($meta['supplies_deducted'])) {
            return;
        }
        $supRows = Database::fetchAll("SELECT ma_vat_tu_id, so_luong FROM chi_tiet_vat_tu_emr WHERE ma_benh_an_id=?", [$emrId]);
        if (empty($supRows)) {
            return;
        }
        foreach ($supRows as $sr) {
            $spId = (int)$sr['ma_vat_tu_id'];
            $qty = max(1, (int)$sr['so_luong']);
            Database::execute("UPDATE vat_tu_y_te SET ton_kho = CASE WHEN ton_kho > ? THEN ton_kho - ? ELSE 0 END WHERE ma_vat_tu_id=?", [$qty, $qty, $spId]);
        }
        $meta['supplies_deducted'] = true;
        Database::execute("UPDATE benh_an_dien_tu_emr SET du_thao_kham_benh=? WHERE ma_benh_an_id=?", [json_encode($meta, JSON_UNESCAPED_UNICODE), $emrId]);
    }

    public static function getServices(bool $activeOnly = false): array
    {
        $where = $activeOnly ? "WHERE trang_thai_ap_dung = 1" : "";
        $rows = Database::fetchAll("SELECT * FROM danh_muc_dich_vu {$where} ORDER BY ma_dich_vu_id ASC");
        $links = self::getServiceSupplyLinks();
        $scheduled = self::getScheduledPriceChanges();
        return array_map(function ($r) use ($links, $scheduled) {
            $sid = (int)$r['ma_dich_vu_id'];
            $pend = $scheduled['srv_' . $sid] ?? null;
            $effIso = is_array($pend) ? (string)($pend['effective_date'] ?? '') : '';
            return [
                'id' => $sid,
                'code' => $r['ma_ky_hieu_dich_vu'],
                'name' => $r['ten_dich_vu_ky_thuat'],
                'category' => $r['nhom_dich_vu'],
                'room' => $r['buong_mac_dinh'],
                'price' => (float)$r['don_gia_niem_yet'],
                'scheduled_price' => is_array($pend) ? (float)($pend['new_price'] ?? 0) : null,
                'scheduled_date' => $effIso !== '' ? $effIso : null,
                'scheduled_date_vn' => $effIso !== '' ? self::toVnDate($effIso) : null,
                'active' => !empty($r['trang_thai_ap_dung']),
                'bundled_supplies' => $links[$sid] ?? [],
            ];
        }, $rows);
    }

    public static function getServiceById(int $id): ?array
    {
        foreach (self::getServices(false) as $s) {
            if ((int)$s['id'] === $id) {
                return $s;
            }
        }
        return null;
    }

    public static function addService(array $post): void
    {
        $name = trim((string)($post['name'] ?? ''));
        if ($name === '') {
            return;
        }
        $code = trim((string)($post['code'] ?? ('DV_' . date('His'))));
        Database::insert(
            "INSERT INTO danh_muc_dich_vu (ma_ky_hieu_dich_vu, ten_dich_vu_ky_thuat, nhom_dich_vu, buong_mac_dinh, don_gia_niem_yet, trang_thai_ap_dung) VALUES (?, ?, ?, ?, ?, 1)",
            [$code, $name, trim((string)($post['category'] ?? 'Cận lâm sàng')), trim((string)($post['room'] ?? 'PK202')), max(0.0, (float)($post['price'] ?? 0))]
        );
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function updateService(array $post): array
    {
        $id = (int)($post['id'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Không tìm thấy dịch vụ cần cập nhật.'];
        }
        $oldRow = Database::fetchOne(
            "SELECT ma_dich_vu_id, ma_ky_hieu_dich_vu, ten_dich_vu_ky_thuat, don_gia_niem_yet FROM danh_muc_dich_vu WHERE ma_dich_vu_id=?",
            [$id]
        );
        if (!$oldRow) {
            return ['ok' => false, 'error' => 'Dịch vụ không tồn tại.'];
        }
        $newName = trim((string)($post['name'] ?? ''));
        $newCat = trim((string)($post['category'] ?? 'Cận lâm sàng'));
        $newRoom = trim((string)($post['room'] ?? 'PK202'));
        $newPrice = max(0.0, (float)($post['price'] ?? 0));
        $oldPrice = (float)($oldRow['don_gia_niem_yet'] ?? 0);

        // Cập nhật tên/nhóm/phòng ngay; giữ nguyên đơn giá hôm nay, giá mới hẹn 00:00 ngày mai mới áp dụng
        Database::execute(
            "UPDATE danh_muc_dich_vu SET ten_dich_vu_ky_thuat=?, nhom_dich_vu=?, buong_mac_dinh=? WHERE ma_dich_vu_id=?",
            [$newName, $newCat, $newRoom, $id]
        );

        $priceScheduled = false;
        $schedInfo = null;
        if (abs($newPrice - $oldPrice) >= 0.01) {
            $schedInfo = self::schedulePriceChange('service', $id, $oldPrice, $newPrice);
            $priceScheduled = true;
        } else {
            self::cancelScheduledPriceChange('service', $id);
        }

        WorkflowStore::bumpSyncTick('catalog_updated');
        return [
            'ok' => true,
            'price_scheduled' => $priceScheduled,
            'effective_date' => $schedInfo['effective_date'] ?? null,
            'effective_date_vn' => $schedInfo['effective_date_vn'] ?? null,
            'service' => self::getServiceById($id),
        ];
    }

    private static function syncPendingDoctorFee(int $docId, string $doctorName, float $oldFee, float $newFee): void
    {
        if ($docId <= 0) {
            return;
        }
        Database::execute(
            "UPDATE benh_an_dien_tu_emr emr
             SET emr.chi_phi_kham_bac_si = ?
             WHERE emr.ma_bac_si_id = ?
               AND NOT EXISTS (
                   SELECT 1 FROM hoa_don_vien_phi hd
                   WHERE hd.ma_benh_an_id = emr.ma_benh_an_id
                     AND hd.trang_thai_thanh_toan IN ('DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN', 'DA_HUY')
               )",
            [$newFee, $docId]
        );
        $pendingInvs = Database::fetchAll(
            "SELECT hd.ma_hoa_don_id, hd.ma_benh_an_id, hd.ma_nhom_kham, hd.tien_kham_bac_si, hd.tien_dich_vu_ky_thuat, hd.tien_thuoc_phong_kham, hd.chi_tiet_hoa_don,
                    emr.ma_bac_si_id
             FROM hoa_don_vien_phi hd
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = hd.ma_benh_an_id
             WHERE hd.trang_thai_thanh_toan = 'CHO_THANH_TOAN'"
        );
        foreach ($pendingInvs as $inv) {
            $meta = json_decode((string)($inv['chi_tiet_hoa_don'] ?? ''), true) ?: [];
            $changed = false;
            $examFee = (float)$inv['tien_kham_bac_si'];
            if (!empty($meta['per_doctor']) && is_array($meta['per_doctor'])) {
                $sumDoc = 0.0;
                foreach ($meta['per_doctor'] as &$pd) {
                    if (self::isSameDoctor((string)($pd['doctor'] ?? ''), $doctorName)) {
                        $pd['exam_fee'] = $newFee;
                        $changed = true;
                    }
                    $sumDoc += (float)($pd['exam_fee'] ?? 0);
                }
                unset($pd);
                if ($changed) {
                    $examFee = $sumDoc;
                }
            } elseif ((int)($inv['ma_bac_si_id'] ?? 0) === $docId) {
                $examFee = $newFee;
                $changed = true;
            }
            if ($changed) {
                $newTotal = $examFee + (float)$inv['tien_dich_vu_ky_thuat'] + (float)$inv['tien_thuoc_phong_kham'];
                Database::execute(
                    "UPDATE hoa_don_vien_phi SET tien_kham_bac_si=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
                    [$examFee, $newTotal, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['ma_hoa_don_id']]
                );
            }
        }
    }

    private static function syncPendingServiceAndExamFees(
        int $serviceId,
        string $oldName,
        string $newName,
        float $oldPrice,
        float $newPrice,
        bool $isDefaultExam
    ): void {
        Database::execute(
            "UPDATE chi_dinh_dich_vu cd
             JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = cd.ma_benh_an_id
             SET cd.don_gia_tai_thoi_diem_kham = ?,
                 cd.thanh_tien_dich_vu = COALESCE(cd.so_luong_thuc_hien, 1) * ?
             WHERE cd.ma_dich_vu_id = ?
               AND cd.trang_thai_thuc_hien <> 'DA_HUY'
               AND NOT EXISTS (
                   SELECT 1 FROM hoa_don_vien_phi hd
                   WHERE hd.ma_benh_an_id = emr.ma_benh_an_id
                     AND hd.trang_thai_thanh_toan IN ('DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN', 'DA_HUY')
               )",
            [$newPrice, $newPrice, $serviceId]
        );

        $affectedDoctorNames = [];
        if ($isDefaultExam) {
            self::upsertSetting('exam_fee', (string)$newPrice);
            $matchedDocs = Database::fetchAll(
                "SELECT bs.ma_bac_si_id, u.ho_va_ten
                 FROM ho_so_bac_si bs
                 JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
                 WHERE ABS(bs.gia_kham_niem_yet - ?) < 0.01",
                [$oldPrice]
            );
            foreach ($matchedDocs as $md) {
                $affectedDoctorNames[] = (string)$md['ho_va_ten'];
            }
            if (!empty($matchedDocs)) {
                Database::execute(
                    "UPDATE ho_so_bac_si SET gia_kham_niem_yet = ? WHERE ABS(gia_kham_niem_yet - ?) < 0.01",
                    [$newPrice, $oldPrice]
                );
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr emr
                     SET emr.chi_phi_kham_bac_si = ?
                     WHERE ABS(emr.chi_phi_kham_bac_si - ?) < 0.01
                       AND NOT EXISTS (
                           SELECT 1 FROM hoa_don_vien_phi hd
                           WHERE hd.ma_benh_an_id = emr.ma_benh_an_id
                             AND hd.trang_thai_thanh_toan IN ('DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN', 'DA_HUY')
                       )",
                    [$newPrice, $oldPrice]
                );
            }
        }

        // Cập nhật đơn giá trên các hóa đơn ĐANG CHỜ THANH TOÁN (không sửa hóa đơn đã thu/đã hoàn/đã hủy)
        $pendingInvs = Database::fetchAll(
            "SELECT hd.ma_hoa_don_id, hd.ma_benh_an_id, hd.tien_kham_bac_si, hd.tien_dich_vu_ky_thuat, hd.tien_thuoc_phong_kham, hd.chi_tiet_hoa_don,
                    u.ho_va_ten AS doctor_name, emr.chi_phi_kham_bac_si
             FROM hoa_don_vien_phi hd
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = hd.ma_benh_an_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = emr.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             WHERE hd.trang_thai_thanh_toan = 'CHO_THANH_TOAN'"
        );
        foreach ($pendingInvs as $inv) {
            $meta = json_decode((string)($inv['chi_tiet_hoa_don'] ?? ''), true) ?: [];
            $changed = false;
            $examFee = (float)$inv['tien_kham_bac_si'];
            $srvFee = (float)$inv['tien_dich_vu_ky_thuat'];

            if (!empty($meta['services']) && is_array($meta['services'])) {
                $newSrvSum = 0.0;
                foreach ($meta['services'] as &$sv) {
                    $svName = trim((string)($sv['name'] ?? ''));
                    if ($svName !== '' && ($svName === $oldName || $svName === $newName)) {
                        $sv['name'] = $newName !== '' ? $newName : $svName;
                        $sv['price'] = $newPrice;
                        $changed = true;
                    }
                    $newSrvSum += (float)($sv['price'] ?? 0);
                }
                unset($sv);
                if ($changed) {
                    $srvFee = $newSrvSum;
                }
            }

            if ($isDefaultExam && !empty($affectedDoctorNames)) {
                if (!empty($meta['per_doctor']) && is_array($meta['per_doctor'])) {
                    $sumDoc = 0.0;
                    $docChanged = false;
                    foreach ($meta['per_doctor'] as &$pd) {
                        $pdName = (string)($pd['doctor'] ?? '');
                        foreach ($affectedDoctorNames as $adn) {
                            if (self::isSameDoctor($pdName, $adn) && abs((float)($pd['exam_fee'] ?? 0) - $oldPrice) < 0.01) {
                                $pd['exam_fee'] = $newPrice;
                                $docChanged = true;
                            }
                        }
                        $sumDoc += (float)($pd['exam_fee'] ?? 0);
                    }
                    unset($pd);
                    if ($docChanged) {
                        $examFee = $sumDoc;
                        $changed = true;
                    }
                } elseif (abs($examFee - $oldPrice) < 0.01) {
                    $docName = (string)($inv['doctor_name'] ?? '');
                    foreach ($affectedDoctorNames as $adn) {
                        if (self::isSameDoctor($docName, $adn)) {
                            $examFee = $newPrice;
                            $changed = true;
                            break;
                        }
                    }
                }
            }

            if ($changed) {
                $newTotal = $examFee + $srvFee + (float)$inv['tien_thuoc_phong_kham'];
                Database::execute(
                    "UPDATE hoa_don_vien_phi SET tien_kham_bac_si=?, tien_dich_vu_ky_thuat=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
                    [$examFee, $srvFee, $newTotal, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['ma_hoa_don_id']]
                );
            }
        }
    }

    public static function toggleService(int $id): void
    {
        $cur = (int)Database::fetchValue("SELECT trang_thai_ap_dung FROM danh_muc_dich_vu WHERE ma_dich_vu_id=?", [$id], 1);
        Database::execute("UPDATE danh_muc_dich_vu SET trang_thai_ap_dung=? WHERE ma_dich_vu_id=?", [$cur ? 0 : 1, $id]);
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function deleteService(int $id): void
    {
        try {
            Database::execute("DELETE FROM danh_muc_dich_vu WHERE ma_dich_vu_id=?", [$id]);
        } catch (Throwable $e) {
            Database::execute("UPDATE danh_muc_dich_vu SET trang_thai_ap_dung=0 WHERE ma_dich_vu_id=?", [$id]);
        }
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function getSupplies(bool $activeOnly = false): array
    {
        $where = $activeOnly ? "WHERE v.trang_thai_ap_dung = 1" : "";
        $rows = Database::fetchAll(
            "SELECT v.*, COALESCE(SUM(c.so_luong), 0) AS used_qty
             FROM vat_tu_y_te v
             LEFT JOIN chi_tiet_vat_tu_emr c ON c.ma_vat_tu_id = v.ma_vat_tu_id
             {$where}
             GROUP BY v.ma_vat_tu_id
             ORDER BY used_qty DESC, v.ma_vat_tu_id ASC"
        );
        return array_map(fn($r) => [
            'id' => (int)$r['ma_vat_tu_id'],
            'code' => $r['ma_ky_hieu_vat_tu'],
            'name' => $r['ten_vat_tu'],
            'category' => $r['nhom_vat_tu'],
            'unit' => $r['don_vi_tinh'],
            'default_qty' => (int)($r['so_luong_mac_dinh'] ?? 1),
            'price' => (float)$r['don_gia'],
            'stock' => (int)$r['ton_kho'],
            'usage_count' => (int)$r['used_qty'],
            'active' => !empty($r['trang_thai_ap_dung']),
        ], $rows);
    }

    public static function addSupply(array $post): void
    {
        $name = trim((string)($post['name'] ?? ''));
        if ($name === '') {
            return;
        }
        $code = trim((string)($post['code'] ?? ('VT_' . date('His'))));
        Database::insert(
            "INSERT INTO vat_tu_y_te (ma_ky_hieu_vat_tu, ten_vat_tu, nhom_vat_tu, don_vi_tinh, so_luong_mac_dinh, don_gia, ton_kho, trang_thai_ap_dung) VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
            [$code, $name, trim((string)($post['category'] ?? 'Vật tư chung')), trim((string)($post['unit'] ?? 'Chiếc')), max(1, (int)($post['default_qty'] ?? 1)), max(0.0, (float)($post['price'] ?? 0)), (int)($post['stock'] ?? 100)]
        );
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function updateSupply(array $post): void
    {
        $id = (int)($post['id'] ?? 0);
        if ($id <= 0) {
            return;
        }
        Database::execute(
            "UPDATE vat_tu_y_te SET ten_vat_tu=?, nhom_vat_tu=?, don_vi_tinh=?, don_gia=?, ton_kho=? WHERE ma_vat_tu_id=?",
            [trim((string)($post['name'] ?? '')), trim((string)($post['category'] ?? 'Vật tư chung')), trim((string)($post['unit'] ?? 'Chiếc')), max(0.0, (float)($post['price'] ?? 0)), (int)($post['stock'] ?? 100), $id]
        );
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function toggleSupply(int $id): void
    {
        $cur = (int)Database::fetchValue("SELECT trang_thai_ap_dung FROM vat_tu_y_te WHERE ma_vat_tu_id=?", [$id], 1);
        Database::execute("UPDATE vat_tu_y_te SET trang_thai_ap_dung=? WHERE ma_vat_tu_id=?", [$cur ? 0 : 1, $id]);
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    public static function deleteSupply(int $id): void
    {
        try {
            Database::execute("DELETE FROM vat_tu_y_te WHERE ma_vat_tu_id=?", [$id]);
        } catch (Throwable $e) {
            Database::execute("UPDATE vat_tu_y_te SET trang_thai_ap_dung=0 WHERE ma_vat_tu_id=?", [$id]);
        }
        WorkflowStore::bumpSyncTick('catalog_updated');
    }

    /* =========================================================================
     * 5. KHO DƯỢC FEFO (danh_muc_thuoc, kho_duoc_so_lo_han_dung, nhat_ky_xuat_huy_kho)
     * ========================================================================= */

    public static function normalizeMedication(array $medRow, array $lots = []): array
    {
        usort($lots, fn($a, $b) => strcmp($a['expiry'] ?? '9999-12-31', $b['expiry'] ?? '9999-12-31'));
        $todayIso = date('Y-m-d');
        $totalStock = 0;
        $expiredStock = 0;
        $nearestValidLot = null;
        foreach ($lots as $l) {
            if (($l['status'] ?? 'KHA_DUNG') === 'DA_HUY') {
                continue;
            }
            $q = max(0, (int)($l['qty'] ?? 0));
            $exp = (string)($l['expiry'] ?? '');
            $isExpired = ($exp !== '' && $exp < $todayIso);
            if ($isExpired) {
                $expiredStock += $q;
            } else {
                $totalStock += $q;
                if ($nearestValidLot === null && $q > 0 && ($l['status'] ?? 'KHA_DUNG') === 'KHA_DUNG') {
                    $nearestValidLot = $l;
                }
            }
        }
        $minStock = (int)(self::getSettings()['low_stock_threshold'] ?? 20);
        $priceSell = (int)round((float)($medRow['gia_ban_le_niem_yet'] ?? 0));
        $nearestLot = $nearestValidLot['lot_no'] ?? ($lots[0]['lot_no'] ?? 'CHƯA NHẬP');
        $nearestExpiry = $nearestValidLot['expiry'] ?? ($lots[0]['expiry'] ?? '');

        return [
            'id' => (int)$medRow['ma_thuoc_id'],
            'code' => $medRow['ma_dinh_danh_thuoc'],
            'name' => $medRow['ten_biet_duoc_thuong_mai'],
            'active_ingredient' => $medRow['ten_hoat_chat_chinh'],
            'group' => $medRow['nhom_thuoc'],
            'default_unit' => $medRow['don_vi_tinh'],
            'unit' => $medRow['don_vi_tinh'],
            'dosage_form' => $medRow['dang_bao_che_thuoc'],
            'concentration_mg_ml' => (float)($medRow['nong_do_hoat_chat_mg_ml'] ?? 0),
            'dose_mg_per_kg' => (float)($medRow['dinh_muc_lieu_chuan_mg_kg'] ?? 0),
            'default_usage' => $medRow['huong_dan_mac_dinh'] ?? '',
            'calc_text' => $medRow['huong_dan_mac_dinh'] ?? '',
            'price_sell' => $priceSell,
            'price_out' => $priceSell,
            'price_in' => (int)round($priceSell * 0.65),
            'min_stock' => $minStock,
            'stock_qty' => $totalStock,
            'stock' => $totalStock,
            'expired_stock' => $expiredStock,
            'nearest_lot' => $nearestLot,
            'nearest_expiry' => $nearestExpiry,
            'lot' => $nearestLot,
            'expiry' => $nearestExpiry,
            'lots' => $lots,
            'active' => !empty($medRow['trang_thai_luu_hanh']),
            'status' => $totalStock <= 0 ? 'out_of_stock' : ($totalStock < $minStock ? 'low_stock' : 'available'),
        ];
    }

    public static function getMedications(): array
    {
        $medRows = Database::fetchAll("SELECT * FROM danh_muc_thuoc WHERE trang_thai_luu_hanh = 1 ORDER BY ma_thuoc_id ASC");
        $lotRows = Database::fetchAll("SELECT * FROM kho_duoc_so_lo_han_dung WHERE trang_thai_lo_thuoc != 'DA_HUY' ORDER BY han_su_dung_fefo ASC, ma_lo_kho_id ASC");
        $lotsByMed = [];
        foreach ($lotRows as $l) {
            $mid = (int)$l['ma_thuoc_id'];
            $lotsByMed[$mid][] = [
                'id' => (int)$l['ma_lo_kho_id'],
                'lot_no' => $l['so_lo_san_xuat'],
                'expiry' => $l['han_su_dung_fefo'],
                'qty' => (int)$l['so_luong_ton_kho_thuc_te'],
                'status' => $l['trang_thai_lo_thuoc'],
            ];
        }
        $scheduled = self::getScheduledPriceChanges();
        $result = [];
        foreach ($medRows as $m) {
            $norm = self::normalizeMedication($m, $lotsByMed[(int)$m['ma_thuoc_id']] ?? []);
            $pend = $scheduled['med_' . (int)$m['ma_thuoc_id']] ?? null;
            $effIso = is_array($pend) ? (string)($pend['effective_date'] ?? '') : '';
            $norm['scheduled_price'] = is_array($pend) ? (int)round((float)($pend['new_price'] ?? 0)) : null;
            $norm['scheduled_date'] = $effIso !== '' ? $effIso : null;
            $norm['scheduled_date_vn'] = $effIso !== '' ? self::toVnDate($effIso) : null;
            $result[] = $norm;
        }
        return $result;
    }

    public static function getMedicationById(int $id): ?array
    {
        foreach (self::getMedications() as $m) {
            if ((int)$m['id'] === $id) {
                return $m;
            }
        }
        return null;
    }

    public static function getMedicationSummary(): array
    {
        $meds = self::getMedications();
        $alertDays = max(1, (int)(self::getSettings()['fefo_alert_days'] ?? 60));
        $todayTs = strtotime(date('Y-m-d'));

        $nearExpiryCount = 0;
        $expiredCount = 0;
        $lowStockCount = 0;
        $totalInventoryValue = 0;
        $alerts = [];

        foreach ($meds as $med) {
            $stock = (int)$med['stock_qty'];
            $minStock = (int)$med['min_stock'];
            if ($stock <= $minStock) {
                $lowStockCount++;
                $alerts[] = [
                    'type' => 'low_stock',
                    'med_id' => $med['id'],
                    'med_name' => $med['name'],
                    'lot_no' => $med['nearest_lot'],
                    'detail' => "Tồn {$stock} {$med['default_unit']} (Định mức tối thiểu: {$minStock})",
                ];
            }
            foreach ($med['lots'] as $lot) {
                $qty = (int)$lot['qty'];
                if ($qty <= 0) {
                    continue;
                }
                $totalInventoryValue += $qty * (int)$med['price_in'];
                $expTs = strtotime((string)$lot['expiry']);
                if ($expTs !== false) {
                    $diffDays = (int)floor(($expTs - $todayTs) / 86400);
                    if ($diffDays < 0) {
                        $expiredCount++;
                        $alerts[] = [
                            'type' => 'expired',
                            'med_id' => $med['id'],
                            'med_name' => $med['name'],
                            'lot_no' => $lot['lot_no'],
                            'detail' => 'Đã hết hạn ' . abs($diffDays) . ' ngày (' . date('d/m/Y', $expTs) . ') · Còn ' . $qty . ' ' . $med['default_unit'],
                        ];
                    } elseif ($diffDays <= $alertDays) {
                        $nearExpiryCount++;
                        $alerts[] = [
                            'type' => 'near_expiry',
                            'med_id' => $med['id'],
                            'med_name' => $med['name'],
                            'lot_no' => $lot['lot_no'],
                            'detail' => "Còn {$diffDays} ngày hết hạn (" . date('d/m/Y', $expTs) . ") · Tồn {$qty} {$med['default_unit']}",
                        ];
                    }
                }
            }
        }

        return [
            'total_meds' => count($meds),
            'near_expiry_count' => $nearExpiryCount,
            'expired_count' => $expiredCount,
            'low_stock_count' => $lowStockCount,
            'total_value' => $totalInventoryValue,
            'alert_days' => $alertDays,
            'alerts' => $alerts,
        ];
    }

    public static function getDisposalLogs(): array
    {
        $rows = Database::fetchAll("SELECT * FROM nhat_ky_xuat_huy_kho ORDER BY ma_huy_id DESC LIMIT 100");
        return array_map(fn($r) => [
            'id' => (int)$r['ma_huy_id'],
            'med_name' => $r['ten_thuoc'],
            'lot_no' => $r['so_lo'],
            'qty' => (int)$r['so_luong_huy'],
            'reason' => $r['ly_do_huy'],
            'actor' => $r['nguoi_thuc_hien'],
            'disposed_at' => self::formatVnDateTime($r['thoi_gian_huy']),
        ], $rows);
    }

    public static function addMedication(array $post): void
    {
        $name = trim((string)($post['name'] ?? ''));
        if ($name === '') {
            return;
        }
        $code = trim((string)($post['code'] ?? ''));
        if ($code === '') {
            $code = 'MED-' . date('His');
        }
        $medId = Database::insert(
            "INSERT INTO danh_muc_thuoc (ma_dinh_danh_thuoc, ten_biet_duoc_thuong_mai, ten_hoat_chat_chinh, nhom_thuoc, don_vi_tinh, dang_bao_che_thuoc, nong_do_hoat_chat_mg_ml, dinh_muc_lieu_chuan_mg_kg, huong_dan_mac_dinh, gia_ban_le_niem_yet, trang_thai_luu_hanh)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
            [
                $code,
                $name,
                trim((string)($post['active_ingredient'] ?? $name)),
                trim((string)($post['group'] ?? 'Nhi khoa')),
                trim((string)($post['default_unit'] ?? 'Gói')),
                trim((string)($post['dosage_form'] ?? 'BOT_PHA_HON_DICH')),
                !empty($post['concentration_mg_ml']) ? (float)$post['concentration_mg_ml'] : null,
                !empty($post['dose_mg_per_kg']) ? (float)$post['dose_mg_per_kg'] : null,
                trim((string)($post['default_usage'] ?? 'Uống theo chỉ dẫn bác sĩ')),
                (float)($post['price_sell'] ?? 0),
            ]
        );
        $importDate = self::toIsoDate($post['import_date'] ?? '') ?: date('Y-m-d');
        $rawLot = trim((string)($post['lot_no'] ?? ''));
        $lotNo = $rawLot !== '' ? $rawLot : ('Nhập ' . date('d/m/Y', strtotime($importDate)));
        if (!empty($post['lot_no']) || (int)($post['qty'] ?? 0) > 0) {
            Database::insert(
                "INSERT INTO kho_duoc_so_lo_han_dung (ma_thuoc_id, so_lo_san_xuat, han_su_dung_fefo, so_luong_ton_kho_thuc_te, trang_thai_lo_thuoc) VALUES (?, ?, ?, ?, 'KHA_DUNG')",
                [$medId, $lotNo, self::toIsoDate($post['expiry'] ?? '') ?: date('Y-m-d', strtotime('+365 days')), max(0, (int)($post['qty'] ?? 0))]
            );
        }
    }

    public static function updateMedication(array $post): array
    {
        $id = (int)($post['id'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Không tìm thấy thuốc cần cập nhật.'];
        }
        $oldRow = Database::fetchOne("SELECT ma_thuoc_id, dang_bao_che_thuoc, gia_ban_le_niem_yet FROM danh_muc_thuoc WHERE ma_thuoc_id=?", [$id]);
        if (!$oldRow) {
            return ['ok' => false, 'error' => 'Thuốc không tồn tại.'];
        }
        $oldPrice = (float)($oldRow['gia_ban_le_niem_yet'] ?? 0);
        $newPrice = max(0.0, (float)($post['price_sell'] ?? $oldPrice));
        $dosageForm = trim((string)($post['dosage_form'] ?? ($oldRow['dang_bao_che_thuoc'] ?? 'BOT_PHA_HON_DICH')));
        if (!in_array($dosageForm, ['SIRO_NUOC', 'BOT_PHA_HON_DICH', 'VIEN_NEN', 'ONG_UONG'], true)) {
            $dosageForm = (string)($oldRow['dang_bao_che_thuoc'] ?? 'BOT_PHA_HON_DICH');
        }

        // Cập nhật tên/hoạt chất/nhóm/đơn vị/dạng bào chế ngay; giá bán mới hẹn 00:00 ngày mai mới áp dụng
        Database::execute(
            "UPDATE danh_muc_thuoc SET ten_biet_duoc_thuong_mai=?, ten_hoat_chat_chinh=?, nhom_thuoc=?, don_vi_tinh=?, dang_bao_che_thuoc=?, huong_dan_mac_dinh=? WHERE ma_thuoc_id=?",
            [
                trim((string)($post['name'] ?? '')),
                trim((string)($post['active_ingredient'] ?? '')),
                trim((string)($post['group'] ?? 'Nhi khoa')),
                trim((string)($post['default_unit'] ?? 'Gói')),
                $dosageForm,
                trim((string)($post['default_usage'] ?? '')),
                $id,
            ]
        );

        $priceScheduled = false;
        $schedInfo = null;
        if (abs($newPrice - $oldPrice) >= 0.01) {
            $schedInfo = self::schedulePriceChange('medication', $id, $oldPrice, $newPrice);
            $priceScheduled = true;
        } else {
            self::cancelScheduledPriceChange('medication', $id);
        }

        WorkflowStore::bumpSyncTick('catalog_updated');
        return [
            'ok' => true,
            'price_scheduled' => $priceScheduled,
            'effective_date' => $schedInfo['effective_date'] ?? null,
            'effective_date_vn' => $schedInfo['effective_date_vn'] ?? null,
            'medication' => self::getMedicationById($id),
        ];
    }

    public static function importMedicationLot(array $post): void
    {
        $medId = (int)($post['med_id'] ?? 0);
        $qty = max(1, (int)($post['qty'] ?? 0));
        $importDate = self::toIsoDate($post['import_date'] ?? '') ?: date('Y-m-d');
        $rawLot = trim((string)($post['lot_no'] ?? ''));
        $lotNo = $rawLot !== '' ? $rawLot : ('Nhập ' . date('d/m/Y', strtotime($importDate)) . ' #' . date('Hi'));
        $expiry = self::toIsoDate($post['expiry'] ?? '') ?: date('Y-m-d', strtotime('+300 days'));
        if ($medId <= 0) {
            return;
        }
        Database::insert(
            "INSERT INTO kho_duoc_so_lo_han_dung (ma_thuoc_id, so_lo_san_xuat, han_su_dung_fefo, so_luong_ton_kho_thuc_te, trang_thai_lo_thuoc) VALUES (?, ?, ?, ?, 'KHA_DUNG')",
            [$medId, $lotNo, $expiry, $qty]
        );
    }

    public static function updateMedicationLot(array $post): bool
    {
        $lotId = (int)($post['lot_id'] ?? 0);
        $medId = (int)($post['med_id'] ?? 0);
        $oldLot = trim((string)($post['old_lot_no'] ?? ''));
        $newLot = trim((string)($post['lot_no'] ?? $oldLot));
        $expiry = self::toIsoDate($post['expiry'] ?? '') ?: date('Y-m-d', strtotime('+180 days'));
        $qty = max(0, (int)($post['qty'] ?? 0));

        if ($lotId > 0) {
            return Database::execute(
                "UPDATE kho_duoc_so_lo_han_dung SET so_lo_san_xuat=?, han_su_dung_fefo=?, so_luong_ton_kho_thuc_te=? WHERE ma_lo_kho_id=?",
                [$newLot, $expiry, $qty, $lotId]
            ) > 0;
        }
        return Database::execute(
            "UPDATE kho_duoc_so_lo_han_dung SET so_lo_san_xuat=?, han_su_dung_fefo=?, so_luong_ton_kho_thuc_te=? WHERE ma_thuoc_id=? AND so_lo_san_xuat=?",
            [$newLot, $expiry, $qty, $medId, $oldLot]
        ) > 0;
    }

    public static function deleteMedicationLot(array $post): bool
    {
        $lotId = (int)($post['lot_id'] ?? 0);
        $medId = (int)($post['med_id'] ?? 0);
        $lotNo = trim((string)($post['lot_no'] ?? ''));
        if ($lotId > 0) {
            return Database::execute("UPDATE kho_duoc_so_lo_han_dung SET trang_thai_lo_thuoc='DA_HUY', so_luong_ton_kho_thuc_te=0 WHERE ma_lo_kho_id=?", [$lotId]) > 0;
        }
        return Database::execute("UPDATE kho_duoc_so_lo_han_dung SET trang_thai_lo_thuoc='DA_HUY', so_luong_ton_kho_thuc_te=0 WHERE ma_thuoc_id=? AND so_lo_san_xuat=?", [$medId, $lotNo]) > 0;
    }

    public static function disposeMedicationLot(array $post): bool
    {
        $lotId = (int)($post['lot_id'] ?? 0);
        $medId = (int)($post['med_id'] ?? 0);
        $lotNo = trim((string)($post['lot_no'] ?? ''));
        $qtyDispose = (int)($post['qty'] ?? 0);
        $reason = trim((string)($post['reason'] ?? 'Xuất hủy lô thuốc hết hạn / cận date'));

        $lotRow = $lotId > 0
            ? Database::fetchOne("SELECT l.*, m.ten_biet_duoc_thuong_mai FROM kho_duoc_so_lo_han_dung l JOIN danh_muc_thuoc m ON m.ma_thuoc_id=l.ma_thuoc_id WHERE l.ma_lo_kho_id=?", [$lotId])
            : Database::fetchOne("SELECT l.*, m.ten_biet_duoc_thuong_mai FROM kho_duoc_so_lo_han_dung l JOIN danh_muc_thuoc m ON m.ma_thuoc_id=l.ma_thuoc_id WHERE l.ma_thuoc_id=? AND l.so_lo_san_xuat=? AND l.trang_thai_lo_thuoc!='DA_HUY' LIMIT 1", [$medId, $lotNo]);

        if (!$lotRow) {
            return false;
        }
        $curQty = (int)$lotRow['so_luong_ton_kho_thuc_te'];
        $actualDispose = ($qtyDispose > 0 && $qtyDispose < $curQty) ? $qtyDispose : $curQty;
        $remain = max(0, $curQty - $actualDispose);
        $newStatus = $remain === 0 ? 'DA_HUY' : 'KHA_DUNG';
        Database::execute(
            "UPDATE kho_duoc_so_lo_han_dung SET so_luong_ton_kho_thuc_te=?, trang_thai_lo_thuoc=? WHERE ma_lo_kho_id=?",
            [$remain, $newStatus, $lotRow['ma_lo_kho_id']]
        );
        $actor = self::getActiveActor();
        Database::insert(
            "INSERT INTO nhat_ky_xuat_huy_kho (ma_lo_kho_id, ten_thuoc, so_lo, so_luong_huy, ly_do_huy, nguoi_thuc_hien, thoi_gian_huy) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$lotRow['ma_lo_kho_id'], $lotRow['ten_biet_duoc_thuong_mai'], $lotRow['so_lo_san_xuat'], $actualDispose, $reason, $actor['full_name'] ?? 'Admin', date('Y-m-d H:i:s')]
        );
        return true;
    }

    /* =========================================================================
     * 6. CẤU HÌNH PHÒNG KHÁM (cau_hinh_he_thong)
     * ========================================================================= */

    /**
     * Danh sách mã ngân hàng chuẩn VietQR (dùng cho ảnh QR img.vietqr.io) — chọn qua
     * dropdown thay vì gõ tay để tránh sai định dạng (gây lệch logo/ngân hàng trên mã QR).
     */
    public static function vietqrBankList(): array
    {
        return [
            'TPB' => 'TPBank',
            'MB' => 'MB Bank (Ngân hàng Quân đội)',
            'VCB' => 'Vietcombank',
            'ICB' => 'VietinBank',
            'BIDV' => 'BIDV',
            'VBA' => 'Agribank',
            'TCB' => 'Techcombank',
            'ACB' => 'ACB',
            'VPB' => 'VPBank',
            'STB' => 'Sacombank',
            'HDB' => 'HDBank',
            'VIB' => 'VIB',
            'SHB' => 'SHB',
            'EIB' => 'Eximbank',
            'MSB' => 'MSB',
            'OCB' => 'OCB',
            'SEAB' => 'SeABank',
            'NAB' => 'Nam A Bank',
            'ABB' => 'ABBANK',
            'SCB' => 'SCB',
            'LPB' => 'LPBank',
        ];
    }

    public static function defaultSettings(): array
    {
        return [
            'clinic_name' => 'Phòng Khám Chuyên Khoa Nhi KidCare',
            'license_no' => '08686/HCM-GPHĐ',
            'phone' => '1900 8668',
            'email' => 'cskh@KidCare.vn',
            'address' => 'Phan Đình Phùng, Thái Nguyên',
            'exam_fee' => '200000',
            'morning_hours' => '08:00 - 11:00',
            'afternoon_hours' => '14:00 - 17:00',
            'evening_hours' => '18:00 - 20:00',
            'slot_minutes' => '60',
            'max_per_slot' => '2',
            'no_show_grace_minutes' => '30',
            'fefo_alert_days' => '60',
            'low_stock_threshold' => '20',
            'vietqr_enabled' => '1',
            'vietqr_bank' => 'TPBank (TPB)',
            'vietqr_bank_code' => 'TPB',
            'vietqr_account' => '10004885897',
            'vietqr_owner' => 'TRAN QUANG TUAN',
            'vietqr_template' => 'compact2',
            'sepay_webhook_token' => '',
            'zns_enabled' => '1',
            'zns_oa_id' => 'KidCare-OA-8668',
            'sms_brandname' => 'KidCare',
        ];
    }

    public static function getSettings(): array
    {
        $res = self::defaultSettings();
        $rawRows = [];
        foreach (Database::fetchAll("SELECT khoa_cau_hinh, gia_tri FROM cau_hinh_he_thong") as $r) {
            $k = (string)$r['khoa_cau_hinh'];
            $rawRows[$k] = $r['gia_tri'];
            if (!str_starts_with($k, 'wf_')) {
                $res[$k] = $r['gia_tri'];
            }
        }
        $migrated = WorkflowStore::migrateSettingsIfNeeded(array_merge($res, $rawRows));
        foreach (array_keys($res) as $k) {
            if (isset($migrated[$k])) {
                $res[$k] = $migrated[$k];
            }
        }
        return $res;
    }

    public static function saveSettings(array $post): void
    {
        $prevSettings = self::getSettings();
        $oldExamFee = (float)($prevSettings['exam_fee'] ?? 200000);
        $defaults = self::defaultSettings();
        foreach ($defaults as $k => $v) {
            if (array_key_exists($k, $post)) {
                $val = is_bool($post[$k]) ? ($post[$k] ? '1' : '0') : trim((string)$post[$k]);
                self::upsertSetting($k, $val);
            }
        }
        if (array_key_exists('exam_fee', $post) && $post['exam_fee'] !== '') {
            $newExamFee = max(0.0, (float)$post['exam_fee']);
            if (abs($newExamFee - $oldExamFee) > 0.01) {
                // Giữ nguyên exam_fee hôm nay, hẹn 00:00 ngày mai áp dụng cho DV_KHAMNHI & exam_fee
                self::upsertSetting('exam_fee', (string)$oldExamFee);
                $examSrv = Database::fetchOne(
                    "SELECT ma_dich_vu_id, don_gia_niem_yet FROM danh_muc_dich_vu WHERE ma_ky_hieu_dich_vu='DV_KHAMNHI' OR ma_dich_vu_id=1 ORDER BY (ma_ky_hieu_dich_vu='DV_KHAMNHI') DESC LIMIT 1"
                );
                if ($examSrv) {
                    self::schedulePriceChange('service', (int)$examSrv['ma_dich_vu_id'], (float)$examSrv['don_gia_niem_yet'], $newExamFee);
                }
            }
        }
        // Mã ngân hàng chọn qua dropdown chuẩn hoá cả nhãn hiển thị "vietqr_bank" theo đúng
        // định dạng "Tên ngân hàng (MÃ)" — tránh gõ tay sai format làm lệch logo trên mã QR.
        if (array_key_exists('vietqr_bank_code', $post)) {
            $bankCode = strtoupper(trim((string)$post['vietqr_bank_code']));
            $bankList = self::vietqrBankList();
            if ($bankCode !== '' && isset($bankList[$bankCode])) {
                self::upsertSetting('vietqr_bank', $bankList[$bankCode] . ' (' . $bankCode . ')');
            }
        }
        foreach (['vietqr_enabled', 'zns_enabled'] as $cb) {
            if (($post['return_tab'] ?? '') === 'payment' && $cb === 'vietqr_enabled' && !isset($post[$cb])) {
                self::upsertSetting($cb, '0');
            }
            if (($post['return_tab'] ?? '') === 'notify' && $cb === 'zns_enabled' && !isset($post[$cb])) {
                self::upsertSetting($cb, '0');
            }
        }
        // Đồng bộ cấu hình 3 ca khám sang bảng SQL chuẩn cau_hinh_ca_kham
        $slotMin = max(15, min(120, (int)($post['slot_minutes'] ?? self::getSettings()['slot_minutes'] ?? 60)));
        $shiftMap = [
            'SANG'  => trim((string)($post['morning_hours'] ?? '')),
            'CHIEU' => trim((string)($post['afternoon_hours'] ?? '')),
            'TOI'   => trim((string)($post['evening_hours'] ?? '')),
        ];
        foreach ($shiftMap as $maCa => $range) {
            if ($range !== '' && preg_match('/^(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})$/', $range, $m)) {
                try {
                    Database::execute(
                        "UPDATE cau_hinh_ca_kham SET gio_bat_dau=?, gio_ket_thuc=?, do_dai_khung_phut=? WHERE ma_ca=?",
                        [$m[1], $m[2], $slotMin, $maCa]
                    );
                } catch (\Throwable $e) {
                    // Bỏ qua nếu bảng chưa tồn tại
                }
            }
        }
        WorkflowStore::bumpSyncTick('admin_settings_updated');
    }

    public static function resetSettings(): void
    {
        foreach (self::defaultSettings() as $k => $v) {
            self::upsertSetting($k, (string)$v);
        }
    }

    private static function upsertSetting(string $key, string $value): void
    {
        $exists = Database::fetchValue("SELECT COUNT(*) FROM cau_hinh_he_thong WHERE khoa_cau_hinh=?", [$key]);
        if ((int)$exists > 0) {
            Database::execute("UPDATE cau_hinh_he_thong SET gia_tri=? WHERE khoa_cau_hinh=?", [$value, $key]);
        } else {
            Database::insert("INSERT INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES (?, ?)", [$key, $value]);
        }
    }

    /* =========================================================================
     * 7. KHÁM LÂM SÀNG, CHỈ ĐỊNH CLS & HỒ SƠ BỆNH ÁN (benh_an_dien_tu_emr)
     * ========================================================================= */

    private static function mapDbEmrStatus(string $dbStatus, bool $isDraft = false): array
    {
        if ($dbStatus === 'HOAN_TAT' && !$isDraft) {
            return ['status' => 'completed', 'text' => 'Đã khám xong'];
        }
        return match ($dbStatus) {
            'DANG_KHAM' => ['status' => 'in_progress', 'text' => 'Đang khám'],
            'CHO_CLS' => ['status' => 'waiting_results', 'text' => 'Chờ kết quả CLS'],
            'DA_CO_KQ_CLS' => ['status' => 'ready_results', 'text' => 'Đã có kết quả CLS'],
            default => ['status' => 'waiting', 'text' => 'Chờ vào khám'],
        };
    }

    /**
     * @param bool $perDoctor true = mỗi bệnh án một dòng (ca khám nhiều bác sĩ);
     *                        false = gộp về một dòng cho mỗi bệnh nhi (hành vi cũ).
     */
    public static function getAppointments(bool $perDoctor = false): array
    {
        $todayIso = date('Y-m-d');
        $rows = Database::fetchAll(
            "SELECT e.*, b.ma_dinh_danh_y_te_pid, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.co_do_tien_su_di_ung, b.benh_nen, b.nhom_mau,
                    b.ghi_chu_ho_so, b.so_dinh_danh_ca_nhan,
                    u.ho_va_ten AS doctor_name, pk.ten_buong_kham, pk.ma_dinh_danh_buong,
                    ph.ma_dat_lich_checkin, ph.trieu_chung_ban_dau, ph.ghi_chu_khach_hang AS ph_customer_note,
                    ph.muc_do_uu_tien, ph.ly_do_uu_tien, ph.so_thu_tu_tiep_don, ph.khung_gio_hen, ph.ngay_hen_kham,
                    q.q_prio, q.q_reason, q.q_stt, q.q_chi_so_ext
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = e.ma_phieu_hen_id
             LEFT JOIN (
                 SELECT ma_benh_nhi_id,
                        MAX(muc_do_uu_tien) AS q_prio,
                        MAX(ly_do_uu_tien) AS q_reason,
                        MAX(so_thu_tu) AS q_stt,
                        MAX(chi_so_mo_rong) AS q_chi_so_ext
                 FROM hang_doi_kham_benh
                 WHERE ngay_hang_doi = ? AND trang_thai != 'cancelled' AND COALESCE(hien_thi_ben_bac_si, 1) = 1
                 GROUP BY ma_benh_nhi_id
             ) q ON q.ma_benh_nhi_id = e.ma_benh_nhi_id
             WHERE DATE(e.thoi_diem_kham) = ?
               AND e.trang_thai_ca != 'DA_HUY'
               AND COALESCE(e.hien_thi_ben_bac_si, 1) = 1
               AND (ph.ma_phieu_hen_id IS NULL OR ph.trang_thai_lich_hen NOT IN ('DA_HUY', 'VANG_MAT'))
               AND NOT (
                   e.trang_thai_ca != 'HOAN_TAT'
                   AND EXISTS (SELECT 1 FROM hang_doi_kham_benh hq WHERE hq.ngay_hang_doi = ? AND hq.ma_benh_nhi_id = e.ma_benh_nhi_id AND (hq.trang_thai = 'cancelled' OR COALESCE(hq.hien_thi_ben_bac_si, 1) = 0))
                   AND NOT EXISTS (SELECT 1 FROM hang_doi_kham_benh hq2 WHERE hq2.ngay_hang_doi = ? AND hq2.ma_benh_nhi_id = e.ma_benh_nhi_id AND hq2.trang_thai != 'cancelled' AND COALESCE(hq2.hien_thi_ben_bac_si, 1) = 1)
               )
             ORDER BY e.la_du_thao_nhap DESC, (CASE WHEN e.trang_thai_ca != 'HOAN_TAT' THEN 1 ELSE 0 END) DESC, e.ma_benh_an_id ASC",
            [$todayIso, $todayIso, $todayIso, $todayIso]
        );

        $seenPatients = [];
        $seenPerDoctor = [];
        $list = [];
        foreach ($rows as $r) {
            $pid = (int)$r['ma_benh_nhi_id'];
            if (!$perDoctor) {
                if (isset($seenPatients[$pid])) {
                    continue;
                }
                $seenPatients[$pid] = true;
            } else {
                $docKey = $pid . '|' . (int)$r['ma_bac_si_id'] . '|' . ($r['ma_nhom_kham'] ?: substr((string)$r['thoi_diem_kham'], 0, 10));
                if (isset($seenPerDoctor[$docKey])) {
                    continue;
                }
                $seenPerDoctor[$docKey] = true;
            }
            $st = self::mapDbEmrStatus((string)$r['trang_thai_ca'], !empty($r['la_du_thao_nhap']));
            $sttNum = (int)($r['so_thu_tu_tiep_don'] ?? $r['ma_benh_an_id']);
            $qStt = trim((string)($r['q_stt'] ?? ''));
            $isPriority = !empty($r['q_prio']) || !empty($r['muc_do_uu_tien']);
            $priorityReason = trim((string)($r['q_reason'] ?: ($r['ly_do_uu_tien'] ?? '')));
            $clinicalSymptoms = trim((string)($r['trieu_chung_lam_sang'] ?? '')) ?: trim((string)($r['trieu_chung_ban_dau'] ?? '')) ?: 'Khám bệnh chuyên khoa Nhi';
            $customerNote = trim((string)($r['ghi_chu_khach_hang'] ?? '')) ?: trim((string)($r['ph_customer_note'] ?? ''));
            $staffNote = trim((string)($r['ghi_chu_tiep_don'] ?? ''));
            $doctorNote = trim((string)($r['ghi_chu_kham'] ?? ''));
            $ghiChuHoSo = trim((string)($r['ghi_chu_ho_so'] ?? ''));
            if ($ghiChuHoSo === '') {
                $parts = [];
                $alg = trim((string)($r['co_do_tien_su_di_ung'] ?? ''));
                $cnd = trim((string)($r['benh_nen'] ?? ''));
                if ($alg !== '' && !in_array(mb_strtolower($alg, 'UTF-8'), ['không ghi nhận', 'khong ghi nhan'], true)) {
                    $parts[] = 'Dị ứng: ' . $alg;
                }
                if ($cnd !== '' && !in_array(mb_strtolower($cnd, 'UTF-8'), ['không có', 'khong co', 'không ghi nhận'], true)) {
                    $parts[] = 'Bệnh nền: ' . $cnd;
                }
                $ghiChuHoSo = implode(' | ', $parts);
            }
            $rawChiSoJson = (string)($r['chi_so_mo_rong'] ?: ($r['q_chi_so_ext'] ?? ''));
            $chiSoMoRong = json_decode($rawChiSoJson, true);
            if (!is_array($chiSoMoRong)) {
                $chiSoMoRong = [];
            }

            $rawAllergy = trim((string)($r['co_do_tien_su_di_ung'] ?? ''));
            $isDefaultNoAllergy = in_array(mb_strtolower($rawAllergy, 'UTF-8'), ['', 'không ghi nhận', 'khong ghi nhan', 'chưa ghi nhận', 'chua ghi nhan', 'không có', 'khong co'], true);
            $effectiveAllergy = (!$isDefaultNoAllergy) ? $rawAllergy : ($ghiChuHoSo !== '' ? $ghiChuHoSo : 'Không ghi nhận');

            $list[] = [
                'id' => $pid,
                'emr_id' => (int)$r['ma_benh_an_id'],
                'emr_code' => $r['ma_dinh_danh_dot_kham'],
                'patient_id' => $pid,
                'patient_code' => $r['ma_dinh_danh_y_te_pid'],
                'national_id' => (string)($r['so_dinh_danh_ca_nhan'] ?? ''),
                'appointment_id' => $r['ma_dat_lich_checkin'] ?? '',
                'stt' => $qStt !== '' ? str_replace('STT-', '', $qStt) : sprintf('%02d', $sttNum),
                'patient_name' => $r['ho_va_ten_cua_be'],
                'gender' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
                'age_text' => self::calcAge($r['ngay_thang_nam_sinh']),
                'dob' => self::toVnDate($r['ngay_thang_nam_sinh']),
                'blood_type' => $r['nhom_mau'] ?? 'O+',
                'weight' => ($r['can_nang_thuc_te_kg'] !== null && (float)$r['can_nang_thuc_te_kg'] > 0) ? (string)(float)$r['can_nang_thuc_te_kg'] : '',
                'height' => ($r['chieu_cao_cm'] !== null && (float)$r['chieu_cao_cm'] > 0) ? (string)(float)$r['chieu_cao_cm'] : '',
                'temp' => ($r['than_nhiet_do_c'] !== null && (float)$r['than_nhiet_do_c'] > 0) ? (string)(float)$r['than_nhiet_do_c'] : '',
                'nhip_tho' => (string)(int)($r['nhip_tho'] ?? 28),
                'chi_so_mo_rong' => $chiSoMoRong,
                'parent_name' => $r['ho_ten_nguoi_giam_ho'],
                'phone' => $r['so_dien_thoai_tra_cuu'],
                'allergy' => $effectiveAllergy,
                'condition' => $r['benh_nen'] ?: 'Không có',
                'ghi_chu_ho_so' => $ghiChuHoSo,
                'co_ghi_chu_ho_so' => $ghiChuHoSo !== '',
                'doctor' => $r['doctor_name'],
                'room' => $r['ma_dinh_danh_buong'],
                'room_name' => $r['ten_buong_kham'],
                'reason' => $clinicalSymptoms,
                'clinical_symptoms' => $clinicalSymptoms,
                'customer_note' => $customerNote,
                'staff_note' => $staffNote,
                'doctor_note' => $doctorNote,
                'diagnosis' => $r['ket_luan_chan_doan'],
                'visit_group' => trim((string)($r['ma_nhom_kham'] ?? '')),
                'exam_fee' => (float)($r['chi_phi_kham_bac_si'] ?? 0),
                'time' => $r['khung_gio_hen'] ? substr((string)$r['khung_gio_hen'], 0, 5) : date('H:i', strtotime((string)$r['thoi_diem_kham'])),
                'date' => self::toVnDate($r['ngay_hen_kham'] ?? substr((string)$r['thoi_diem_kham'], 0, 10)),
                'priority' => $isPriority,
                'priority_reason' => $priorityReason,
                'status' => $st['status'],
                'status_text' => $st['text'],
                'can_start' => true,
            ];
        }
        return $list;
    }

    public static function getPatientById($id, int $emrId = 0): array
    {
        $pid = (int)$id;
        if ($pid <= 0) {
            return [];
        }
        // Khóa cứng khi ca khám đã bị Lễ tân Hủy lượt (trang_thai_ca = 'DA_HUY' hoặc hien_thi_ben_bac_si = 0)
        if ($emrId > 0) {
            $rawEmr = Database::fetchOne(
                "SELECT trang_thai_ca, hien_thi_ben_bac_si FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ? AND ma_benh_nhi_id = ? LIMIT 1",
                [$emrId, $pid]
            );
            if ($rawEmr && (($rawEmr['trang_thai_ca'] ?? '') === 'DA_HUY' || (int)($rawEmr['hien_thi_ben_bac_si'] ?? 1) === 0)) {
                return [
                    'cancelled_by_staff' => true,
                    'error' => 'Ca khám này đã bị Lễ tân hủy lượt và khóa trên hệ thống.',
                ];
            }
            foreach (self::getAppointments(true) as $case) {
                if ((int)($case['emr_id'] ?? 0) === $emrId && (int)$case['patient_id'] === $pid) {
                    return $case;
                }
            }
        }
        foreach (self::getAppointments(true) as $case) {
            if ((int)$case['patient_id'] === $pid) {
                return $case;
            }
        }
        // Kiểm tra xem bệnh nhi có lượt khám hôm nay vừa bị hủy lượt hay không
        $todayIso = date('Y-m-d');
        $hasCancelledToday = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM benh_an_dien_tu_emr
             WHERE ma_benh_nhi_id = ? AND DATE(thoi_diem_kham) = ? AND (trang_thai_ca = 'DA_HUY' OR COALESCE(hien_thi_ben_bac_si, 1) = 0)",
            [$pid, $todayIso],
            0
        );
        $hasCancelledQueueToday = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM hang_doi_kham_benh
             WHERE ma_benh_nhi_id = ? AND ngay_hang_doi = ? AND (trang_thai = 'cancelled' OR COALESCE(hien_thi_ben_bac_si, 1) = 0)",
            [$pid, $todayIso],
            0
        );
        if ($hasCancelledToday > 0 || $hasCancelledQueueToday > 0) {
            return [
                'cancelled_by_staff' => true,
                'error' => 'Lượt khám hôm nay của bệnh nhi đã bị Lễ tân hủy lượt và khóa.',
            ];
        }
        return [];
    }

    /**
     * Tìm bệnh án đang dùng của một bệnh nhi (chỉ đọc, không tạo mới).
     * Một lượt khám có thể có nhiều bệnh án (mỗi bác sĩ một bệnh án), nên khi phiên
     * hiện tại là bác sĩ thì luôn lấy đúng bệnh án đang mở hôm nay của bác sĩ đó.
     */
    public static function findActiveEmrRow(int $patientId, string $scopeDoctor = '', int $emrId = 0): ?array
    {
        $todayIso = date('Y-m-d');
        if ($emrId > 0) {
            $exact = Database::fetchOne(
                "SELECT * FROM benh_an_dien_tu_emr
                 WHERE ma_benh_an_id = ? AND ma_benh_nhi_id = ?
                   AND trang_thai_ca != 'DA_HUY' AND COALESCE(hien_thi_ben_bac_si, 1) = 1
                 LIMIT 1",
                [$emrId, $patientId]
            );
            if ($exact) {
                return $exact;
            }
        }
        $scopeDoctor = trim($scopeDoctor) ?: self::currentDoctorName();
        if ($scopeDoctor !== '') {
            $prof = self::resolveDoctorProfile($scopeDoctor);
            $own = Database::fetchOne(
                "SELECT * FROM benh_an_dien_tu_emr
                 WHERE ma_benh_nhi_id = ? AND ma_bac_si_id = ?
                   AND DATE(thoi_diem_kham) = ?
                   AND trang_thai_ca != 'DA_HUY' AND COALESCE(hien_thi_ben_bac_si, 1) = 1
                 ORDER BY (CASE WHEN trang_thai_ca != 'HOAN_TAT' THEN 1 ELSE 0 END) DESC, ma_benh_an_id DESC LIMIT 1",
                [$patientId, (int)$prof['id'], $todayIso]
            );
            if ($own) {
                return $own;
            }
        }
        return Database::fetchOne(
            "SELECT * FROM benh_an_dien_tu_emr
             WHERE ma_benh_nhi_id = ?
               AND DATE(thoi_diem_kham) = ?
               AND trang_thai_ca != 'DA_HUY' AND COALESCE(hien_thi_ben_bac_si, 1) = 1
             ORDER BY (CASE WHEN trang_thai_ca != 'HOAN_TAT' THEN 1 ELSE 0 END) DESC, la_du_thao_nhap DESC, ma_benh_an_id DESC LIMIT 1",
            [$patientId, $todayIso]
        ) ?: null;
    }

    private static function getOrCreateActiveEmrRow(int $patientId, array $hint = []): ?array
    {
        $row = self::findActiveEmrRow($patientId, (string)($hint['scope_doctor'] ?? ''), (int)($hint['emr_id'] ?? 0));
        if ($row) {
            if (empty($hint['require_open']) || ($row['trang_thai_ca'] ?? '') !== 'HOAN_TAT') {
                return $row;
            }
        }
        $pat = Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$patientId]);
        if (!$pat) {
            return null;
        }
        $docProf = self::resolveDoctorProfile($hint['doctor'] ?? '');
        $roomId = self::getRoomIdByLabel($hint['room'] ?? $docProf['room']);
        $code = self::makeEmrCode($patientId, (int)$docProf['id']);
        $weightVal = !empty($hint['weight']) ? (float)$hint['weight'] : (array_key_exists('weight', $hint) ? null : (!empty($pat['can_nang_kg']) ? (float)$pat['can_nang_kg'] : null));
        $heightVal = !empty($hint['height']) ? (float)$hint['height'] : (array_key_exists('height', $hint) ? null : (!empty($pat['chieu_cao_cm']) ? (float)$pat['chieu_cao_cm'] : null));
        $tempVal = !empty($hint['temp']) ? (float)$hint['temp'] : null;
        $symVal = trim((string)($hint['symptoms'] ?? ($hint['reason'] ?? '')));
        $prioReason = trim((string)($hint['priority_reason'] ?? ''));
        $rawStaffNote = trim((string)($hint['reception_note'] ?? ($hint['staff_note'] ?? '')));
        $staffNote = $prioReason !== '' ? ('Ưu tiên Triage: ' . $prioReason . ($rawStaffNote !== '' ? ' | ' . $rawStaffNote : '')) : $rawStaffNote;
        $custNote = trim((string)($hint['customer_note'] ?? ''));
        $chiSoJson = is_string($hint['chi_so_mo_rong'] ?? null)
            ? $hint['chi_so_mo_rong']
            : (isset($hint['chi_so_mo_rong']) && is_array($hint['chi_so_mo_rong']) && !empty($hint['chi_so_mo_rong']) ? json_encode($hint['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE) : null);

        $emrId = Database::insert(
            "INSERT INTO benh_an_dien_tu_emr (ma_dinh_danh_dot_kham, ma_phieu_hen_id, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, chi_so_mo_rong, ket_luan_chan_doan, trieu_chung_lam_sang, ghi_chu_tiep_don, ghi_chu_khach_hang, trang_thai_ca, hien_thi_ben_bac_si, la_du_thao_nhap, thoi_diem_kham)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CHO_KHAM', 1, 1, ?)",
            [$code, $hint['phieu_hen_id'] ?? null, $patientId, $docProf['id'], $roomId, $weightVal, $heightVal, $tempVal, $chiSoJson, $symVal ?: 'Đang chờ thăm khám', $symVal ?: null, $staffNote !== '' ? $staffNote : null, $custNote !== '' ? $custNote : null, date('Y-m-d H:i:s')]
        );
        return Database::fetchOne("SELECT * FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
    }

    public static function ensureClinicalCaseForVisit(array $info): array
    {
        $pid = !empty($info['patient_id']) ? (int)$info['patient_id'] : 0;
        $phone = trim((string)($info['phone'] ?? ''));
        $name = trim((string)($info['patient_name'] ?? ''));

        if ($pid <= 0 && $phone !== '') {
            foreach (PatientModel::searchByPhone($phone) as $cand) {
                if (mb_strtolower(trim($cand['name']), 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                    $pid = (int)$cand['id'];
                    break;
                }
            }
        }
        if ($pid <= 0 && $name !== '') {
            $created = PatientModel::create([
                'name' => $name,
                'dob' => date('Y-m-d', strtotime('-2 years')),
                'gender' => 'Nam',
                'guardian' => !empty($info['parent_name']) ? $info['parent_name'] : 'Phụ huynh',
                'guardian_phone' => $phone,
            ], true);
            $pid = (int)($created['id'] ?? 0);
        }
        if ($pid <= 0) {
            return [];
        }

        $apptDbId = !empty($info['phieu_hen_id']) ? (int)$info['phieu_hen_id'] : null;
        if (!$apptDbId && !empty($info['appointment_id'])) {
            $apptDbId = Database::fetchValue("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_dat_lich_checkin = ?", [$info['appointment_id']]);
        }

        $todayIso = date('Y-m-d');
        $emr = Database::fetchOne(
            "SELECT * FROM benh_an_dien_tu_emr
             WHERE ma_benh_nhi_id = ? AND DATE(thoi_diem_kham) = ?
               AND trang_thai_ca NOT IN ('HOAN_TAT','DA_HUY') AND COALESCE(hien_thi_ben_bac_si, 1) = 1
             ORDER BY ma_benh_an_id DESC LIMIT 1",
            [$pid, $todayIso]
        );
        $docProf = self::resolveDoctorProfile($info['doctor'] ?? '');
        $roomId = self::getRoomIdByLabel($info['room'] ?? $docProf['room']);
        $symVal = trim((string)($info['symptoms'] ?? ($info['reason'] ?? '')));
        $custNote = trim((string)($info['customer_note'] ?? ''));
        $prioReason = trim((string)($info['priority_reason'] ?? ''));
        $rawStaffNote = trim((string)($info['reception_note'] ?? ($info['staff_note'] ?? '')));
        $staffNote = $prioReason !== '' ? ('Ưu tiên Triage: ' . $prioReason . ($rawStaffNote !== '' ? ' | ' . $rawStaffNote : '')) : $rawStaffNote;
        $chiSoJson = is_string($info['chi_so_mo_rong'] ?? null)
            ? $info['chi_so_mo_rong']
            : (isset($info['chi_so_mo_rong']) && is_array($info['chi_so_mo_rong']) && !empty($info['chi_so_mo_rong']) ? json_encode($info['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE) : null);

        if (!$emr) {
            $newEmr = self::getOrCreateActiveEmrRow($pid, [
                'require_open' => true,
                'doctor' => $docProf['name'],
                'room' => $info['room'] ?? $docProf['room'],
                'phieu_hen_id' => $apptDbId,
                'weight' => $info['weight'] ?? null,
                'height' => $info['height'] ?? null,
                'temp' => $info['temp'] ?? null,
                'chi_so_mo_rong' => $chiSoJson,
                'symptoms' => $symVal,
                'customer_note' => $custNote,
                'reception_note' => $rawStaffNote,
                'priority_reason' => $prioReason,
            ]);
            $emrId = (int)($newEmr['ma_benh_an_id'] ?? 0);
        } else {
            $emrId = (int)$emr['ma_benh_an_id'];
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET
                    ma_bac_si_id=?, ma_buong_kham_id=?,
                    ma_phieu_hen_id=COALESCE(?, ma_phieu_hen_id),
                    can_nang_thuc_te_kg=COALESCE(?, can_nang_thuc_te_kg),
                    chieu_cao_cm=COALESCE(?, chieu_cao_cm),
                    than_nhiet_do_c=COALESCE(?, than_nhiet_do_c),
                    chi_so_mo_rong=COALESCE(?, chi_so_mo_rong),
                    trieu_chung_lam_sang=COALESCE(?, trieu_chung_lam_sang),
                    ghi_chu_tiep_don=COALESCE(?, ghi_chu_tiep_don),
                    ghi_chu_khach_hang=COALESCE(?, ghi_chu_khach_hang),
                    hien_thi_ben_bac_si=1
                 WHERE ma_benh_an_id=?",
                [
                    $docProf['id'],
                    $roomId,
                    $apptDbId,
                    !empty($info['weight']) ? (float)$info['weight'] : null,
                    !empty($info['height']) ? (float)$info['height'] : null,
                    !empty($info['temp']) ? (float)$info['temp'] : null,
                    $chiSoJson,
                    $symVal !== '' ? $symVal : null,
                    $staffNote !== '' ? $staffNote : null,
                    $custNote !== '' ? $custNote : null,
                    $emrId,
                ]
            );
        }
        return self::getPatientById($pid, $emrId);
    }

    /* ============================================================
     * NHÓM KHÁM NHIỀU BÁC SĨ
     * Một lượt khám (một số thứ tự) có thể gồm nhiều bác sĩ. Mỗi bác sĩ
     * giữ một bệnh án riêng, các bệnh án dùng chung mã nhóm khám để
     * hệ thống biết khi nào bệnh nhi đã khám xong toàn bộ.
     * ============================================================ */

    private static function makeEmrCode(int $patientId, int $doctorId): string
    {
        do {
            $code = 'EMR-' . date('Ymd') . '-' . $patientId . '-' . $doctorId . '-' . sprintf('%03d', rand(1, 999));
        } while ((int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE ma_dinh_danh_dot_kham = ?", [$code]) > 0);
        return $code;
    }

    /**
     * Tạo bệnh án cho một bác sĩ trong nhóm khám. Nếu bác sĩ đó đã có bệnh án
     * chưa hoàn tất trong cùng nhóm thì trả lại bệnh án cũ, không tạo trùng.
     */
    public static function addDoctorToVisitGroup(int $patientId, string $doctorName, string $groupCode, array $hint = []): ?int
    {
        $groupCode = trim($groupCode);
        if ($patientId <= 0 || $groupCode === '') {
            return null;
        }
        $pat = Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$patientId]);
        if (!$pat) {
            return null;
        }
        $docProf = self::resolveDoctorProfile($doctorName);

        $existing = Database::fetchValue(
            "SELECT ma_benh_an_id FROM benh_an_dien_tu_emr WHERE ma_nhom_kham = ? AND ma_bac_si_id = ? ORDER BY ma_benh_an_id DESC LIMIT 1",
            [$groupCode, $docProf['id']]
        );
        if ($existing) {
            return (int)$existing;
        }

        $roomId = self::getRoomIdByLabel($hint['room'] ?? $docProf['room']);
        $symVal = trim((string)($hint['symptoms'] ?? ($hint['reason'] ?? '')));
        $staffNote = trim((string)($hint['reception_note'] ?? ($hint['staff_note'] ?? '')));
        $custNote = trim((string)($hint['customer_note'] ?? ''));
        $chiSoJson = is_string($hint['chi_so_mo_rong'] ?? null)
            ? $hint['chi_so_mo_rong']
            : (isset($hint['chi_so_mo_rong']) && is_array($hint['chi_so_mo_rong']) && !empty($hint['chi_so_mo_rong']) ? json_encode($hint['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE) : null);

        return Database::insert(
            "INSERT INTO benh_an_dien_tu_emr (ma_dinh_danh_dot_kham, ma_phieu_hen_id, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, chi_so_mo_rong, ket_luan_chan_doan, trieu_chung_lam_sang, ghi_chu_tiep_don, ghi_chu_khach_hang, trang_thai_ca, hien_thi_ben_bac_si, la_du_thao_nhap, ma_nhom_kham, chi_phi_kham_bac_si, thoi_diem_kham)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CHO_KHAM', 1, 1, ?, ?, ?)",
            [
                self::makeEmrCode($patientId, (int)$docProf['id']),
                $hint['phieu_hen_id'] ?? null,
                $patientId,
                $docProf['id'],
                $roomId,
                !empty($hint['weight']) ? (float)$hint['weight'] : (array_key_exists('weight', $hint) ? null : (!empty($pat['can_nang_kg']) ? (float)$pat['can_nang_kg'] : null)),
                !empty($hint['height']) ? (float)$hint['height'] : (array_key_exists('height', $hint) ? null : (!empty($pat['chieu_cao_cm']) ? (float)$pat['chieu_cao_cm'] : null)),
                !empty($hint['temp']) ? (float)$hint['temp'] : null,
                $chiSoJson,
                $symVal ?: 'Đang chờ thăm khám',
                $symVal ?: null,
                $staffNote !== '' ? $staffNote : null,
                $custNote !== '' ? $custNote : null,
                $groupCode,
                (float)$docProf['price'],
                date('Y-m-d H:i:s'),
            ]
        );
    }

    public static function getVisitGroupEmrs(string $groupCode): array
    {
        $groupCode = trim($groupCode);
        if ($groupCode === '') {
            return [];
        }
        return Database::fetchAll(
            "SELECT e.*, u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             WHERE e.ma_nhom_kham = ?
               AND e.trang_thai_ca != 'DA_HUY' AND COALESCE(e.hien_thi_ben_bac_si, 1) = 1
             ORDER BY e.ma_benh_an_id ASC",
            [$groupCode]
        );
    }

    /** Khóa lưu cờ "bác sĩ đã tự nhập & lưu sinh hiệu Bước 1 cho bệnh án này" (WorkflowStore meta). */
    private static function emrStep1SavedKey(int $emrId): string
    {
        return 'wf_emr_step1_saved_' . $emrId;
    }

    /** Đánh dấu bệnh án đã được chính bác sĩ phụ trách nhập & lưu sinh hiệu Bước 1 (gọi sau khi saveDoctorPatientProfile thành công). */
    public static function markEmrStep1Saved(int $emrId): void
    {
        if ($emrId <= 0) {
            return;
        }
        WorkflowStore::setMeta(self::emrStep1SavedKey($emrId), ['saved' => true, 'at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Khám nhiều bác sĩ (1 bé — nhiều bệnh án riêng theo từng bác sĩ): nếu bác sĩ hiện tại
     * chưa tự lưu sinh hiệu/triệu chứng cho bệnh án của mình, tự động mượn dữ liệu đã đo
     * từ bệnh án khác trong cùng nhóm (đã được bác sĩ trước đó lưu), tránh đo & nhập lại.
     */
    public static function fillSharedVitalsFromGroup(array $patient, string $groupCode, int $currentEmrId): array
    {
        $groupCode = trim($groupCode);
        if ($groupCode === '' || $currentEmrId <= 0) {
            return $patient;
        }
        $ownSaved = WorkflowStore::getMeta(self::emrStep1SavedKey($currentEmrId));
        if (!empty($ownSaved['saved'])) {
            return $patient;
        }
        foreach (self::getVisitGroupEmrs($groupCode) as $sib) {
            $sibId = (int)($sib['ma_benh_an_id'] ?? 0);
            if ($sibId === $currentEmrId || $sibId <= 0) {
                continue;
            }
            $sibSaved = WorkflowStore::getMeta(self::emrStep1SavedKey($sibId));
            if (empty($sibSaved['saved'])) {
                continue;
            }
            $sibSymptoms = trim((string)($sib['trieu_chung_lam_sang'] ?? ''));
            $patient['weight'] = ($sib['can_nang_thuc_te_kg'] !== null && (float)$sib['can_nang_thuc_te_kg'] > 0) ? (string)(float)$sib['can_nang_thuc_te_kg'] : '';
            $patient['height'] = ($sib['chieu_cao_cm'] !== null && (float)$sib['chieu_cao_cm'] > 0) ? (string)(float)$sib['chieu_cao_cm'] : '';
            $patient['temp'] = ($sib['than_nhiet_do_c'] !== null && (float)$sib['than_nhiet_do_c'] > 0) ? (string)(float)$sib['than_nhiet_do_c'] : '';
            $patient['nhip_tho'] = (string)(int)($sib['nhip_tho'] ?? 28);
            if ($sibSymptoms !== '') {
                $patient['clinical_symptoms'] = $sibSymptoms;
                $patient['reason'] = $sibSymptoms;
            }
            $patient['vitals_borrowed_from'] = (string)($sib['doctor_name'] ?? '');
            break;
        }
        return $patient;
    }

    /** Tiến độ khám của từng bác sĩ trong nhóm, dùng cho nút "Xem trạng thái" bên Lễ tân. */
    public static function getVisitGroupProgress(string $groupCode): array
    {
        $out = [];
        foreach (self::getVisitGroupEmrs($groupCode) as $r) {
            $db = (string)($r['trang_thai_ca'] ?? 'CHO_KHAM');
            $out[] = [
                'emr_id' => (int)$r['ma_benh_an_id'],
                'doctor' => $r['doctor_name'],
                'room' => $r['room_code'] ?? '',
                'status' => $db === 'HOAN_TAT' ? 'done' : ($db === 'DANG_KHAM' ? 'in-progress' : ($db === 'CHO_KHAM' ? 'waiting' : 'cls')),
                'status_text' => match ($db) {
                    'HOAN_TAT' => 'Đã khám xong',
                    'DANG_KHAM' => 'Đang khám',
                    'CHO_CLS' => 'Chờ kết quả CLS',
                    'DA_CO_KQ_CLS' => 'Đã có kết quả CLS',
                    default => 'Chờ khám',
                },
                'exam_fee' => (float)($r['chi_phi_kham_bac_si'] ?? 0),
                'diagnosis' => trim((string)($r['ket_luan_chan_doan'] ?? '')),
            ];
        }
        return $out;
    }

    /** Dịch vụ và chẩn đoán của bác sĩ khác trong cùng nhóm khám (Bước 1 BS-02 đối chiếu). */
    public static function getGroupPriorDoctorServices(string $groupCode, int $excludeEmrId = 0): array
    {
        if (trim($groupCode) === '') {
            return [];
        }
        $out = [];
        foreach (self::getVisitGroupEmrs($groupCode) as $r) {
            $eid = (int)($r['ma_benh_an_id'] ?? 0);
            if ($excludeEmrId > 0 && $eid === $excludeEmrId) {
                continue;
            }
            $srvs = Database::fetchAll(
                "SELECT dv.ten_dich_vu_ky_thuat AS name, cd.ma_buong_thuc_hien AS room,
                        cd.ket_qua_xet_nghiem_test AS result, cd.ghi_chu_cls AS cls_note, cd.trang_thai_thuc_hien AS status
                 FROM chi_dinh_dich_vu cd
                 JOIN danh_muc_dich_vu dv ON dv.ma_dich_vu_id = cd.ma_dich_vu_id
                 WHERE cd.ma_benh_an_id = ? AND cd.trang_thai_thuc_hien != 'DA_HUY'",
                [$eid]
            );
            $out[] = [
                'emr_id' => $eid,
                'doctor' => $r['doctor_name'],
                'room' => $r['room_code'] ?? '',
                'diagnosis' => trim((string)($r['ket_luan_chan_doan'] ?? '')),
                'symptoms' => trim((string)($r['trieu_chung_lam_sang'] ?? '')),
                'doctor_note' => trim((string)($r['ghi_chu_kham'] ?? '')),
                'services' => $srvs,
            ];
        }
        return $out;
    }

    /** Kiểm tra bệnh án EMR đã chốt HOAN_TAT / khóa cứng chưa (Quy ước 10). */
    public static function isEmrLocked(int $emrId): bool
    {
        if ($emrId <= 0) {
            return false;
        }
        $row = Database::fetchOne(
            "SELECT trang_thai_ca, co_khoa_benh_an FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ? LIMIT 1",
            [$emrId]
        );
        if (!$row) {
            return false;
        }
        return (($row['trang_thai_ca'] ?? '') === 'HOAN_TAT') || !empty($row['co_khoa_benh_an']);
    }

    /** Đã khám xong toàn bộ bác sĩ trong nhóm hay chưa. */
    public static function isVisitGroupComplete(string $groupCode): bool
    {
        $rows = self::getVisitGroupEmrs($groupCode);
        if (empty($rows)) {
            return false;
        }
        foreach ($rows as $r) {
            if (($r['trang_thai_ca'] ?? '') !== 'HOAN_TAT') {
                return false;
            }
        }
        return true;
    }

    /** Mã nhóm khám của một bệnh án (rỗng nếu bệnh án chưa thuộc nhóm nào). */
    public static function getVisitGroupOfEmr(int $emrId): string
    {
        return trim((string)Database::fetchValue("SELECT ma_nhom_kham FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]));
    }

    /**
     * Đảm bảo bệnh án đã thuộc một nhóm khám; bệnh án cũ (tạo trước khi có nhóm khám)
     * sẽ được gắn theo số thứ tự đang mở của bé, nếu không có thì sinh mã mới.
     */
    public static function ensureVisitGroupForEmr(int $emrId, int $patientId): string
    {
        $group = self::getVisitGroupOfEmr($emrId);
        if ($group !== '') {
            return $group;
        }
        $group = trim((string)Database::fetchValue(
            "SELECT so_thu_tu FROM hang_doi_kham_benh WHERE ma_benh_nhi_id = ? AND trang_thai NOT IN ('cancelled','completed') ORDER BY ma_hang_doi_id DESC LIMIT 1",
            [$patientId]
        ));
        if ($group === '') {
            $group = 'NK-' . date('Ymd') . '-' . $patientId . '-' . sprintf('%03d', rand(1, 999));
        }
        $docId = (int)Database::fetchValue("SELECT ma_bac_si_id FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
        $price = 0.0;
        foreach (DoctorModel::all() as $d) {
            if ((int)$d['id'] === $docId) {
                $price = (float)($d['price'] ?? 0);
                break;
            }
        }
        Database::execute(
            "UPDATE benh_an_dien_tu_emr SET ma_nhom_kham = ?, chi_phi_kham_bac_si = CASE WHEN chi_phi_kham_bac_si > 0 THEN chi_phi_kham_bac_si ELSE ? END WHERE ma_benh_an_id = ?",
            [$group, $price, $emrId]
        );
        return $group;
    }

    /** Lưu phần chi phí (tiền khám + dịch vụ + thuốc) mà một bác sĩ chốt cho bệnh án của mình. */
    public static function saveEmrBillingShare(int $emrId, array $share): void
    {
        Database::execute(
            "UPDATE benh_an_dien_tu_emr SET chi_tiet_thanh_toan = ? WHERE ma_benh_an_id = ?",
            [json_encode($share, JSON_UNESCAPED_UNICODE), $emrId]
        );
    }

    /**
     * Gộp chi phí của mọi bác sĩ trong nhóm khám thành một hóa đơn duy nhất.
     * @return array{exam_fee:float,services:array,medications:array,med_fee:float,per_doctor:array,dispense_items:array}
     */
    public static function aggregateVisitGroupBilling(string $groupCode): array
    {
        $examFee = 0.0;
        $medFee = 0.0;
        $services = [];
        $medications = [];
        $perDoctor = [];
        $dispenseItems = [];

        foreach (self::getVisitGroupEmrs($groupCode) as $r) {
            $share = json_decode((string)($r['chi_tiet_thanh_toan'] ?? ''), true);
            // Dù bác sĩ chưa kịp lưu chi_tiet_thanh_toan (vd: lỗi tạm thời), vẫn phải tính tiền khám
            // cơ bản của bác sĩ đó theo chi_phi_kham_bac_si trên bệnh án, tránh hóa đơn gộp mất hẳn 1 bác sĩ.
            if (!is_array($share)) {
                $share = [];
            }
            $doctorName = (string)($share['doctor'] ?? $r['doctor_name']);
            $docExam = (float)($share['exam_fee'] ?? $r['chi_phi_kham_bac_si'] ?? 0);
            $docSrv = array_values((array)($share['services'] ?? []));
            $docMeds = array_values((array)($share['medications'] ?? []));
            $docMedFee = 0.0;
            foreach ($docMeds as $m) {
                if (!isset($m['selected']) || !empty($m['selected'])) {
                    $docMedFee += (float)($m['price'] ?? 0);
                }
            }

            $examFee += $docExam;
            $medFee += $docMedFee;
            foreach ($docSrv as $s) {
                $s['doctor'] = $doctorName;
                $services[] = $s;
            }
            foreach ($docMeds as $m) {
                $m['doctor'] = $doctorName;
                $medications[] = $m;
            }
            foreach ((array)($share['dispense_items'] ?? []) as $d) {
                $dispenseItems[] = $d;
            }

            $perDoctor[] = [
                'doctor' => $doctorName,
                'room' => $r['room_code'] ?? '',
                'diagnosis' => trim((string)($r['ket_luan_chan_doan'] ?? '')),
                'exam_fee' => $docExam,
                'service_fee' => array_sum(array_map(fn($s) => (float)($s['price'] ?? 0), $docSrv)),
                'med_fee' => $docMedFee,
                'services' => $docSrv,
                'medications' => $docMeds,
            ];
        }

        return [
            'exam_fee' => $examFee,
            'services' => $services,
            'medications' => $medications,
            'med_fee' => $medFee,
            'per_doctor' => $perDoctor,
            'dispense_items' => $dispenseItems,
        ];
    }

    public static function saveDoctorPatientProfile(int $patientId, array $data): array
    {
        $pat = Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi_id=?", [$patientId]);
        if (!$pat) {
            return ['ok' => false, 'error' => 'Không tìm thấy bệnh nhi.'];
        }
        $emrIdHint = (int)($data['emr_id'] ?? 0);
        $emr = self::getOrCreateActiveEmrRow($patientId, $emrIdHint > 0 ? ['emr_id' => $emrIdHint] : []);
        if ($emr && self::isEmrLocked((int)$emr['ma_benh_an_id'])) {
            return ['ok' => false, 'code' => 'EMR_DA_KHOA', 'error' => 'Bệnh án đã hoàn tất và bị khóa cứng, không thể chỉnh sửa lại.'];
        }

        // Validate 3 chỉ số nền + chỉ số mở rộng động theo cấu hình Admin (Quy ước 5 & 10)
        // Đồng thời tương thích với input trực tiếp nhip_tho, clinical_symptoms từ giao diện Bước 1 (đã gỡ spo2)
        $cauHinhMoRong = [];
        $rawMoRong = is_array($data['chi_so_mo_rong'] ?? null) ? $data['chi_so_mo_rong'] : [];
        unset($rawMoRong['spo2']);
        if (isset($data['nhip_tho']) && trim((string)$data['nhip_tho']) !== '' && !isset($rawMoRong['nhip_tho'])) {
            $rawMoRong['nhip_tho'] = trim((string)$data['nhip_tho']);
        }
        $ktSinhHieu = BoKiemTraDuLieu::kiem_tra_chi_so_sinh_hieu([
            'can_nang_kg' => $data['weight'] ?? ($emr['can_nang_thuc_te_kg'] ?? ''),
            'chieu_cao_cm' => $data['height'] ?? ($emr['chieu_cao_cm'] ?? ''),
            'than_nhiet_do_c' => $data['temp'] ?? ($emr['than_nhiet_do_c'] ?? ''),
            'trieu_chung_hom_nay' => trim((string)($data['clinical_symptoms'] ?? ($emr['trieu_chung_lam_sang'] ?? ''))),
            'chi_so_mo_rong' => $rawMoRong,
        ], $cauHinhMoRong);
        if (!$ktSinhHieu['hop_le']) {
            $firstErr = reset($ktSinhHieu['loi']);
            return ['ok' => false, 'error' => (string)($firstErr ?: 'Chỉ số sinh hiệu không hợp lệ.'), 'field_errors' => $ktSinhHieu['loi']];
        }
        $chiSo = $ktSinhHieu['du_lieu'];
        $weight = $chiSo['can_nang_kg'] !== null ? (float)$chiSo['can_nang_kg'] : null;
        $height = $chiSo['chieu_cao_cm'] !== null ? (float)$chiSo['chieu_cao_cm'] : null;
        $temp = $chiSo['than_nhiet_do_c'] !== null ? (float)$chiSo['than_nhiet_do_c'] : null;
        $chiSoMoRongJson = !empty($chiSo['chi_so_mo_rong'])
            ? json_encode($chiSo['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : ($emr['chi_so_mo_rong'] ?? null);

        // Giữ khóa ghi_chu_ho_so / co_do_tien_su_di_ung / benh_nen (chống ghi đè sai thông tin cố định ở Bước 1);
        // chỉ cập nhật cân nặng/chiều cao gần nhất & mã định danh (nếu có)
        $nationalId = array_key_exists('national_id', $data)
            ? (trim((string)$data['national_id']) ?: null)
            : ($pat['so_dinh_danh_ca_nhan'] ?? null);
        Database::execute(
            "UPDATE ho_so_benh_nhi SET can_nang_kg=COALESCE(?, can_nang_kg), chieu_cao_cm=COALESCE(?, chieu_cao_cm), so_dinh_danh_ca_nhan=? WHERE ma_benh_nhi_id=?",
            [$weight, $height, $nationalId, $patientId]
        );

        if ($emr) {
            $nhipThoInput = $data['nhip_tho'] ?? ($rawMoRong['nhip_tho'] ?? null);
            $nhipTho = ($nhipThoInput !== null && $nhipThoInput !== '' && is_numeric($nhipThoInput))
                ? max(10, min(90, (int)$nhipThoInput))
                : ($emr['nhip_tho'] ?? null);
            $doctorNote = array_key_exists('doctor_note', $data)
                ? trim((string)$data['doctor_note'])
                : trim((string)($emr['ghi_chu_kham'] ?? ''));
            $clinicalSym = array_key_exists('clinical_symptoms', $data)
                ? trim((string)$data['clinical_symptoms'])
                : trim((string)($emr['trieu_chung_lam_sang'] ?? ''));

            Database::execute(
                "UPDATE benh_an_dien_tu_emr
                 SET can_nang_thuc_te_kg=?, chieu_cao_cm=?, than_nhiet_do_c=?, nhip_tho=?,
                     chi_so_mo_rong=?, trieu_chung_lam_sang=?, ghi_chu_kham=?
                 WHERE ma_benh_an_id=?",
                [$weight, $height, $temp, $nhipTho, $chiSoMoRongJson, $clinicalSym !== '' ? $clinicalSym : null, $doctorNote, (int)$emr['ma_benh_an_id']]
            );
            Database::execute(
                "UPDATE hang_doi_kham_benh SET chi_so_mo_rong=? WHERE ma_benh_an_id=?",
                [$chiSoMoRongJson, (int)$emr['ma_benh_an_id']]
            );
            self::markEmrStep1Saved((int)$emr['ma_benh_an_id']);
        }
        WorkflowStore::bumpSyncTick('doctor_vitals_saved');
        return ['ok' => true];
    }

    public static function getExternalClsQueue(): array
    {
        $rows = Database::fetchAll(
            "SELECT cd.*, dv.ten_dich_vu_ky_thuat, dv.nhom_dich_vu, dv.don_gia_niem_yet,
                    e.ma_benh_an_id, e.ma_dinh_danh_dot_kham, e.ma_benh_nhi_id, e.trieu_chung_lam_sang, e.ghi_chu_kham, e.du_thao_kham_benh,
                    b.ho_va_ten_cua_be, b.ma_dinh_danh_y_te_pid, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be, b.can_nang_kg,
                    u.ho_va_ten AS ordering_doctor, pk.ma_dinh_danh_buong AS ordering_room
             FROM chi_dinh_dich_vu cd
             JOIN danh_muc_dich_vu dv ON dv.ma_dich_vu_id = cd.ma_dich_vu_id
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = cd.ma_benh_an_id
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             WHERE cd.trang_thai_thuc_hien IN ('DA_CHI_DINH', 'DANG_THUC_HIEN')
               AND cd.ma_buong_thuc_hien NOT LIKE '%Tại chỗ%'
               AND (cd.bac_si_thuc_hien IS NULL OR TRIM(cd.bac_si_thuc_hien) = '')
               AND e.trang_thai_ca != 'DA_HUY'
               AND COALESCE(e.hien_thi_ben_bac_si, 1) = 1
             ORDER BY cd.ma_chi_dinh_id DESC"
        );
        $links = self::getServiceSupplyLinks();
        $out = [];
        foreach ($rows as $r) {
            $draft = json_decode((string)($r['du_thao_kham_benh'] ?? ''), true) ?: [];
            $out[] = [
                'order_id' => (int)$r['ma_chi_dinh_id'],
                'emr_id' => (int)$r['ma_benh_an_id'],
                'emr_code' => $r['ma_dinh_danh_dot_kham'],
                'patient_id' => (int)$r['ma_benh_nhi_id'],
                'patient_name' => $r['ho_va_ten_cua_be'],
                'patient_code' => $r['ma_dinh_danh_y_te_pid'],
                'age' => self::calcAge($r['ngay_thang_nam_sinh']),
                'weight' => (string)(float)$r['can_nang_kg'],
                'service_id' => (int)$r['ma_dich_vu_id'],
                'service_name' => $r['ten_dich_vu_ky_thuat'],
                'service_category' => $r['nhom_dich_vu'],
                'target_room' => $r['ma_buong_thuc_hien'],
                'ordering_doctor' => $r['ordering_doctor'],
                'ordering_room' => $r['ordering_room'],
                'request_note' => $draft['cls_request_note'] ?? ($r['ghi_chu_yeu_cau'] ?? ''),
                'cls_note' => (string)($r['ghi_chu_cls'] ?? ''),
                'symptoms' => $r['trieu_chung_lam_sang'] ?? '',
                'bundled_supplies' => $links[(int)$r['ma_dich_vu_id']] ?? [],
                'status' => $r['trang_thai_thuc_hien'],
            ];
        }
        return $out;
    }

    /**
     * Phiếu CLS mà bác sĩ chỉ định đã nhờ một bác sĩ khác trực tiếp thực hiện.
     * Chỉ lấy ca còn hiệu lực trong ngày; bệnh án đã hủy lượt / ẩn khỏi bác sĩ bị loại.
     *
     * @param string $doctorName Tên bác sĩ được nhờ thực hiện
     * @param bool   $includeDone Kèm cả phiếu đã trả kết quả (để xem lại)
     */
    public static function getClsAssignmentsForDoctor(string $doctorName, bool $includeDone = false): array
    {
        $needle = self::normalizeDoctorName($doctorName);
        if ($needle === '') {
            return [];
        }
        $rows = Database::fetchAll(
            "SELECT cd.ma_chi_dinh_id, cd.ma_benh_an_id, cd.ma_dich_vu_id, cd.ma_buong_thuc_hien,
                    cd.bac_si_thuc_hien, cd.ket_qua_xet_nghiem_test, cd.ghi_chu_cls, cd.nguoi_cap_nhat,
                    cd.thoi_gian_cap_nhat, cd.trang_thai_thuc_hien, cd.don_gia_tai_thoi_diem_kham,
                    dv.ten_dich_vu_ky_thuat, dv.nhom_dich_vu,
                    e.ma_dinh_danh_dot_kham, e.ma_benh_nhi_id, e.trieu_chung_lam_sang, e.ket_luan_chan_doan,
                    e.ghi_chu_kham, e.can_nang_thuc_te_kg, e.than_nhiet_do_c, e.thoi_diem_kham,
                    b.ho_va_ten_cua_be, b.ma_dinh_danh_y_te_pid, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.co_do_tien_su_di_ung,
                    u.ho_va_ten AS ordering_doctor, pk.ma_dinh_danh_buong AS ordering_room
             FROM chi_dinh_dich_vu cd
             JOIN danh_muc_dich_vu dv ON dv.ma_dich_vu_id = cd.ma_dich_vu_id
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = cd.ma_benh_an_id
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             WHERE cd.bac_si_thuc_hien IS NOT NULL AND TRIM(cd.bac_si_thuc_hien) <> ''
               AND cd.trang_thai_thuc_hien <> 'DA_HUY'
               AND e.trang_thai_ca <> 'DA_HUY'
               AND COALESCE(e.hien_thi_ben_bac_si, 1) = 1
               AND DATE(e.thoi_diem_kham) = ?
             ORDER BY (CASE WHEN cd.trang_thai_thuc_hien = 'HOAN_TAT' THEN 1 ELSE 0 END) ASC, cd.ma_chi_dinh_id DESC",
            [date('Y-m-d')]
        );
        $out = [];
        foreach ($rows as $r) {
            if (self::normalizeDoctorName((string)$r['bac_si_thuc_hien']) !== $needle) {
                continue;
            }
            $isDone = ($r['trang_thai_thuc_hien'] ?? '') === 'HOAN_TAT';
            if ($isDone && !$includeDone) {
                continue;
            }
            $out[] = [
                'order_id' => (int)$r['ma_chi_dinh_id'],
                'emr_id' => (int)$r['ma_benh_an_id'],
                'emr_code' => (string)$r['ma_dinh_danh_dot_kham'],
                'patient_id' => (int)$r['ma_benh_nhi_id'],
                'patient_name' => (string)$r['ho_va_ten_cua_be'],
                'patient_code' => (string)$r['ma_dinh_danh_y_te_pid'],
                'gender' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
                'age_text' => self::calcAge($r['ngay_thang_nam_sinh']),
                'parent_name' => (string)($r['ho_ten_nguoi_giam_ho'] ?? ''),
                'phone' => (string)($r['so_dien_thoai_tra_cuu'] ?? ''),
                'allergy' => trim((string)($r['co_do_tien_su_di_ung'] ?? '')),
                'weight' => ($r['can_nang_thuc_te_kg'] !== null && (float)$r['can_nang_thuc_te_kg'] > 0) ? (string)(float)$r['can_nang_thuc_te_kg'] : '',
                'temp' => ($r['than_nhiet_do_c'] !== null && (float)$r['than_nhiet_do_c'] > 0) ? (string)(float)$r['than_nhiet_do_c'] : '',
                'service_id' => (int)$r['ma_dich_vu_id'],
                'service_name' => (string)$r['ten_dich_vu_ky_thuat'],
                'service_category' => (string)($r['nhom_dich_vu'] ?? ''),
                'service_price' => (float)($r['don_gia_tai_thoi_diem_kham'] ?? 0),
                'room' => (string)($r['ma_buong_thuc_hien'] ?? ''),
                'assigned_doctor' => trim((string)$r['bac_si_thuc_hien']),
                'ordering_doctor' => (string)$r['ordering_doctor'],
                'ordering_room' => (string)$r['ordering_room'],
                'symptoms' => trim((string)($r['trieu_chung_lam_sang'] ?? '')),
                'ordering_diagnosis' => trim((string)($r['ket_luan_chan_doan'] ?? '')),
                'ordering_note' => trim((string)($r['ghi_chu_kham'] ?? '')),
                'result' => (string)($r['ket_qua_xet_nghiem_test'] ?? ''),
                'cls_note' => (string)($r['ghi_chu_cls'] ?? ''),
                'updated_by' => (string)($r['nguoi_cap_nhat'] ?? ''),
                'updated_at' => (string)($r['thoi_gian_cap_nhat'] ?? ''),
                'status' => $isDone ? 'done' : 'waiting',
                'is_done' => $isDone,
            ];
        }
        return $out;
    }

    /**
     * Chuyển hẳn ca khám sang bác sĩ khác (bệnh ngoài chuyên khoa của bác sĩ đang khám).
     * Giữ nguyên bệnh án và chuyển chủ sở hữu sang bác sĩ nhận nên tiền khám tính cho
     * bác sĩ nhận, bác sĩ chuyển đi không còn ca này và không phát sinh tiền khám.
     *
     * @return array{ok:bool,error?:string,code?:string,doctor?:array,emr_id?:int}
     */
    public static function transferCaseToDoctor(int $patientId, int $emrId, string $targetDoctorName, string $reason, string $fromDoctorName = ''): array
    {
        $targetDoctorName = trim($targetDoctorName);
        $reason = trim($reason);
        if ($patientId <= 0 || $targetDoctorName === '') {
            return ['ok' => false, 'code' => 'THIEU_DU_LIEU', 'error' => 'Thiếu bệnh nhi hoặc bác sĩ cần chuyển.'];
        }
        if ($reason === '') {
            return ['ok' => false, 'code' => 'THIEU_LY_DO', 'error' => 'Vui lòng nhập Lý do & Tóm tắt đã khám trước khi chuyển bác sĩ.'];
        }
        $fromDoctorName = trim($fromDoctorName) ?: self::currentDoctorName();
        if (self::isSameDoctor($fromDoctorName, $targetDoctorName)) {
            return ['ok' => false, 'code' => 'TRUNG_BAC_SI', 'error' => 'Không thể chuyển ca cho chính bác sĩ đang khám.'];
        }

        $targetDocModel = null;
        foreach (DoctorModel::all() as $dm) {
            if (self::isSameDoctor((string)$dm['name'], $targetDoctorName)) {
                $targetDocModel = $dm;
                break;
            }
        }
        if (!$targetDocModel) {
            return ['ok' => false, 'code' => 'KHONG_TIM_THAY_BS', 'error' => 'Không tìm thấy bác sĩ tiếp nhận.'];
        }
        if (DoctorModel::isDoctorOffOnDate($targetDocModel, date('Y-m-d'), date('H:i'))) {
            return ['ok' => false, 'code' => 'BAC_SI_DANG_NGHI', 'error' => 'Bác sĩ ' . $targetDocModel['name'] . ' hiện đang nghỉ ca / không trực. Vui lòng chọn bác sĩ đang Sẵn sàng.'];
        }

        $emr = self::findActiveEmrRow($patientId, $fromDoctorName, $emrId);
        if (!$emr) {
            return ['ok' => false, 'code' => 'KHONG_CO_BENH_AN', 'error' => 'Không tìm thấy bệnh án đang khám của bệnh nhi.'];
        }
        $emrId = (int)$emr['ma_benh_an_id'];
        if (self::isEmrLocked($emrId)) {
            return ['ok' => false, 'code' => 'EMR_DA_KHOA', 'error' => 'Bệnh án đã hoàn tất và khóa cứng, không thể chuyển bác sĩ.'];
        }

        $targetProf = self::resolveDoctorProfile($targetDocModel['name']);
        $targetDocId = (int)$targetProf['id'];
        if ((int)$emr['ma_bac_si_id'] === $targetDocId) {
            return ['ok' => false, 'code' => 'TRUNG_BAC_SI', 'error' => 'Bệnh án này đã thuộc về bác sĩ ' . $targetProf['name'] . '.'];
        }
        // Bé đặt nhiều bác sĩ: nếu bác sĩ nhận đã có bệnh án riêng trong cùng lượt thì không chuyển
        // (tránh tạo 2 bệnh án trùng cho cùng một bác sĩ trong một lượt khám).
        $dupEmr = Database::fetchOne(
            "SELECT ma_benh_an_id FROM benh_an_dien_tu_emr
              WHERE ma_benh_nhi_id = ? AND ma_bac_si_id = ? AND ma_benh_an_id <> ?
                AND DATE(thoi_diem_kham) = ? AND trang_thai_ca <> 'DA_HUY' AND COALESCE(hien_thi_ben_bac_si, 1) = 1
              LIMIT 1",
            [$patientId, $targetDocId, $emrId, date('Y-m-d')]
        );
        if ($dupEmr) {
            return ['ok' => false, 'code' => 'DA_CO_BENH_AN', 'error' => 'Bé đã có sẵn một bệnh án với bác sĩ ' . $targetProf['name'] . ' trong lượt khám này, không cần chuyển.'];
        }

        $roomId = self::getRoomIdByLabel($targetProf['room']);
        // Giữ nguyên tiến độ CLS nếu đang chờ kết quả; ca đang khám trở lại trạng thái chờ ở bác sĩ nhận.
        $curState = (string)($emr['trang_thai_ca'] ?? 'CHO_KHAM');
        $newState = in_array($curState, ['CHO_CLS', 'DA_CO_KQ_CLS'], true) ? $curState : 'CHO_KHAM';
        $transferNote = 'Chuyển từ ' . $fromDoctorName . ': ' . $reason;
        $mergedNote = trim((string)($emr['ghi_chu_kham'] ?? ''));
        $mergedNote = $mergedNote !== '' ? ($mergedNote . ' | ' . $transferNote) : $transferNote;

        Database::execute(
            "UPDATE benh_an_dien_tu_emr
                SET ma_bac_si_id = ?, ma_buong_kham_id = ?, chi_phi_kham_bac_si = ?, trang_thai_ca = ?, ghi_chu_kham = ?
              WHERE ma_benh_an_id = ?",
            [$targetDocId, $roomId, (float)$targetProf['price'], $newState, $mergedNote, $emrId]
        );

        // Đồng bộ hàng đợi & phiếu hẹn để quầy Lễ tân thấy đúng bác sĩ đang phụ trách bé.
        $qRow = Database::fetchOne(
            "SELECT ma_hang_doi_id, so_thu_tu, ma_phieu_hen_id FROM hang_doi_kham_benh
              WHERE ma_benh_nhi_id = ? AND ngay_hang_doi = ? AND trang_thai <> 'cancelled'
              ORDER BY (CASE WHEN ma_benh_an_id = ? THEN 0 ELSE 1 END) ASC, ma_hang_doi_id DESC LIMIT 1",
            [$patientId, date('Y-m-d'), $emrId]
        );
        if ($qRow) {
            Database::execute(
                "UPDATE hang_doi_kham_benh SET ma_bac_si_id = ?, ma_buong_kham_id = ?, ma_benh_an_id = ? WHERE ma_hang_doi_id = ?",
                [$targetDocId, $roomId, $emrId, (int)$qRow['ma_hang_doi_id']]
            );
            WorkflowStore::patchMeta('wf_q_' . $qRow['so_thu_tu'], [
                'doctors_list' => [$targetProf['name']],
                'reassign_reason' => $transferNote,
            ]);
        }
        $apptId = (int)($emr['ma_phieu_hen_id'] ?? ($qRow['ma_phieu_hen_id'] ?? 0));
        if ($apptId > 0) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ma_bac_si_id = ?, ma_buong_kham_id = ?, thoi_diem_cap_nhat = ? WHERE ma_phieu_hen_id = ?",
                [$targetDocId, $roomId, date('Y-m-d H:i:s'), $apptId]
            );
            WorkflowStore::patchMeta('wf_appt_' . $apptId, ['doctors_list' => [$targetProf['name']]]);
        }

        WorkflowStore::bumpSyncTick('doctor_case_transferred');
        return ['ok' => true, 'doctor' => $targetProf, 'emr_id' => $emrId];
    }

    /**
     * Bác sĩ được nhờ thực hiện CLS trả kết quả (chẩn đoán + ghi chú) về bác sĩ chỉ định.
     * Chỉ ghi vào phiếu chỉ định của bệnh án gốc nên toàn bộ tiền dịch vụ vẫn thuộc bác sĩ chỉ định,
     * bác sĩ thực hiện không phát sinh bệnh án mới và không phát sinh tiền khám.
     *
     * @return array{ok:bool,error?:string,code?:string,all_done?:bool,assignment?:array}
     */
    public static function completeClsAssignment(int $orderId, string $diagnosis, string $note, string $performerName): array
    {
        $assignment = self::findClsAssignment($orderId, $performerName);
        if (!$assignment) {
            return ['ok' => false, 'code' => 'KHONG_TIM_THAY', 'error' => 'Không tìm thấy phiếu CLS được giao cho bạn (có thể bác sĩ chỉ định đã hủy phiếu).'];
        }
        if (!empty($assignment['is_done'])) {
            return ['ok' => false, 'code' => 'DA_TRA_KQ', 'error' => 'Phiếu CLS này đã được trả kết quả trước đó.'];
        }
        $emrId = (int)$assignment['emr_id'];
        if (self::isEmrLocked($emrId)) {
            return ['ok' => false, 'code' => 'EMR_DA_KHOA', 'error' => 'Bệnh án của bệnh nhi đã hoàn tất và khóa, không thể trả kết quả thêm.'];
        }
        $diagnosis = trim($diagnosis);
        if ($diagnosis === '') {
            return ['ok' => false, 'code' => 'THIEU_CHAN_DOAN', 'error' => 'Vui lòng nhập Chẩn đoán trước khi kết thúc khám CLS.'];
        }
        $note = trim($note);

        Database::execute(
            "UPDATE chi_dinh_dich_vu
                SET ket_qua_xet_nghiem_test = ?, ghi_chu_cls = ?, nguoi_cap_nhat = ?, thoi_gian_cap_nhat = ?, trang_thai_thuc_hien = 'HOAN_TAT'
              WHERE ma_chi_dinh_id = ? AND trang_thai_thuc_hien <> 'DA_HUY'",
            [$diagnosis, $note !== '' ? $note : null, $performerName, date('Y-m-d H:i:s'), $orderId]
        );

        // Đồng bộ lại du_thao_kham_benh của bác sĩ chỉ định (ghi thẳng, không chạy qua saveActiveConsultation
        // để tránh xóa & tạo lại toàn bộ phiếu chỉ định làm đổi mã phiếu đang mở ở màn hình khác).
        $emrRow = Database::fetchOne("SELECT du_thao_kham_benh FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
        $draft = json_decode((string)($emrRow['du_thao_kham_benh'] ?? ''), true);
        if (is_array($draft)) {
            $sid = (int)$assignment['service_id'];
            $item = (array)($draft['cls_items'][$sid] ?? []);
            $draft['cls_items'][$sid] = array_merge($item, [
                'status' => 'done',
                'result' => $diagnosis,
                'note' => $note,
                'updated_by' => $performerName,
                'doctor' => $assignment['assigned_doctor'],
                'room' => $item['room'] ?? $assignment['room'],
            ]);
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET du_thao_kham_benh = ? WHERE ma_benh_an_id = ?",
                [json_encode($draft, JSON_UNESCAPED_UNICODE), $emrId]
            );
        }

        $stillWaiting = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM chi_dinh_dich_vu WHERE ma_benh_an_id = ? AND trang_thai_thuc_hien NOT IN ('HOAN_TAT', 'DA_HUY')",
            [$emrId]
        );
        $allDone = $stillWaiting === 0;
        if ($allDone) {
            self::updateAppointmentStatus((int)$assignment['patient_id'], 'ready_results', null, $emrId);
        }
        WorkflowStore::bumpSyncTick('cls_assignment_done');

        return ['ok' => true, 'all_done' => $allDone, 'assignment' => $assignment];
    }

    /** Một phiếu CLS được giao cho bác sĩ (theo mã chỉ định), kèm kiểm tra đúng người được giao. */
    public static function findClsAssignment(int $orderId, string $doctorName = ''): ?array
    {
        if ($orderId <= 0) {
            return null;
        }
        foreach (self::getClsAssignmentsForDoctor($doctorName !== '' ? $doctorName : self::currentDoctorName(), true) as $a) {
            if ($a['order_id'] === $orderId) {
                return $a;
            }
        }
        return null;
    }

    public static function updateAppointmentStatus($patientId, $status, $diagnosis = null, int $emrId = 0): void
    {
        $pid = (int)$patientId;
        $emr = self::getOrCreateActiveEmrRow($pid, ['emr_id' => $emrId]);
        if (!$emr) {
            return;
        }
        $dbStatus = match ($status) {
            'completed' => 'HOAN_TAT',
            'in_progress' => 'DANG_KHAM',
            'waiting_results' => 'CHO_CLS',
            'ready_results' => 'DA_CO_KQ_CLS',
            default => 'CHO_KHAM',
        };
        $sql = "UPDATE benh_an_dien_tu_emr SET trang_thai_ca = ?" . ($diagnosis !== null ? ", ket_luan_chan_doan = ?" : "") . ($status === 'completed' ? ", la_du_thao_nhap = 0, co_khoa_benh_an = 1" : "") . " WHERE ma_benh_an_id = ?";
        $params = $diagnosis !== null ? [$dbStatus, $diagnosis, $emr['ma_benh_an_id']] : [$dbStatus, $emr['ma_benh_an_id']];
        Database::execute($sql, $params);

        // Đồng bộ trạng thái phiếu hẹn hôm nay & hàng đợi
        if (!empty($emr['ma_phieu_hen_id'])) {
            $apptStatus = match ($status) {
                'completed' => 'HOAN_TAT',
                'in_progress', 'waiting_results', 'ready_results' => 'DANG_KHAM',
                default => 'DA_CHECK_IN',
            };
            Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen = ? WHERE ma_phieu_hen_id = ?", [$apptStatus, $emr['ma_phieu_hen_id']]);
        }
        $qStatus = match ($status) {
            'completed' => 'completed',
            'in_progress', 'waiting_results', 'ready_results' => 'in-progress',
            default => 'waiting',
        };
        // Ca khám nhiều bác sĩ: số thứ tự chỉ kết thúc khi mọi bác sĩ trong nhóm đã khám xong.
        $group = trim((string)($emr['ma_nhom_kham'] ?? ''));
        if ($qStatus === 'completed' && $group !== '' && !self::isVisitGroupComplete($group)) {
            $qStatus = 'in-progress';
        }
        $todayIso = date('Y-m-d');
        if ($group !== '') {
            Database::execute(
                "UPDATE hang_doi_kham_benh SET trang_thai = ? WHERE (ma_benh_an_id = ? OR ma_nhom_kham = ? OR (ngay_hang_doi = ? AND so_thu_tu = ?)) AND trang_thai != 'cancelled'",
                [$qStatus, (int)$emr['ma_benh_an_id'], $group, $todayIso, $group]
            );
        } else {
            Database::execute(
                "UPDATE hang_doi_kham_benh SET trang_thai = ? WHERE ma_benh_an_id = ? AND trang_thai != 'cancelled'",
                [$qStatus, (int)$emr['ma_benh_an_id']]
            );
        }
        WorkflowStore::bumpSyncTick('doctor_status_' . $status);
    }

    public static function getActiveConsultation($patientId, int $emrId = 0): ?array
    {
        $pid = (int)$patientId;
        $emr = self::findActiveEmrRow($pid, '', $emrId);
        if (!$emr) {
            return null;
        }
        $draft = json_decode((string)($emr['du_thao_kham_benh'] ?? ''), true);
        if (!is_array($draft)) {
            $draft = [];
        }
        $emrId = (int)$emr['ma_benh_an_id'];

        $clsRows = Database::fetchAll("SELECT * FROM chi_dinh_dich_vu WHERE ma_benh_an_id = ? AND trang_thai_thuc_hien != 'DA_HUY'", [$emrId]);
        if (!empty($clsRows)) {
            $services = [];
            $serviceRooms = [];
            $clsItems = [];
            foreach ($clsRows as $cr) {
                $sid = (int)$cr['ma_dich_vu_id'];
                $services[] = $sid;
                $serviceRooms[$sid] = $cr['ma_buong_thuc_hien'];
                $dbStatus = (string)$cr['trang_thai_thuc_hien'];
                $isDone = $dbStatus === 'HOAN_TAT';
                $doctorDb = trim((string)($cr['bac_si_thuc_hien'] ?? ''));
                // Dịch vụ mới được tick để tính tiền (trang_thai_thuc_hien = DA_CHI_DINH, chưa có bác sĩ)
                // nhưng CHƯA bấm "Xác nhận" ở thẻ CLS: không coi là đã có tiến độ CLS, để tránh hiện
                // nhầm thành thẻ "Chờ thực hiện"/"Đang khám" dù bác sĩ chưa quyết định ai thực hiện.
                // Đã bấm Xác nhận (trạng thái DB chuyển sang DANG_THUC_HIEN) hoặc đã có bác sĩ được
                // giao thì mới coi là có tiến độ CLS thật sự.
                if (!$isDone && $dbStatus !== 'DANG_THUC_HIEN' && $doctorDb === '') {
                    continue;
                }
                // Tự thực hiện (chưa nhập kết quả) => "in_progress" (Đang khám); đã giao bác sĩ khác
                // và đang chờ họ trả kết quả => "waiting" (Đang chờ BS); có kết quả rồi => "done".
                $clsItems[$sid] = [
                    'status' => $isDone ? 'done' : ($doctorDb !== '' ? 'waiting' : 'in_progress'),
                    'result' => $cr['ket_qua_xet_nghiem_test'] ?? '',
                    'note' => $cr['ghi_chu_cls'] ?? '',
                    'updated_by' => $cr['nguoi_cap_nhat'] ?? '',
                    'room' => $cr['ma_buong_thuc_hien'] ?? '',
                    'doctor' => $doctorDb,
                ];
            }
            $draft['services'] = $draft['services'] ?? $services;
            $draft['service_rooms'] = $draft['service_rooms'] ?? $serviceRooms;
            // Bảng chi_dinh_dich_vu là nguồn đúng nhất cho tiến độ CLS: bác sĩ được nhờ thực hiện
            // ghi kết quả trực tiếp vào đây, trong khi du_thao_kham_benh của bác sĩ chỉ định vẫn là bản cũ.
            $draftCls = (array)($draft['cls_items'] ?? []);
            foreach ($clsItems as $sid => $dbItem) {
                $draftCls[$sid] = array_merge($draftCls[$sid] ?? [], $dbItem);
            }
            $draft['cls_items'] = $draftCls;
        }

        $supRows = Database::fetchAll("SELECT * FROM chi_tiet_vat_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
        if (!empty($supRows) && !isset($draft['supplies'])) {
            $draft['supplies'] = [];
            foreach ($supRows as $sr) {
                $draft['supplies'][(int)$sr['ma_vat_tu_id']] = (int)$sr['so_luong'];
            }
        }

        $draft['diagnosis'] = $draft['diagnosis'] ?? ($emr['ket_luan_chan_doan'] ?? '');
        $draft['clinical_symptoms'] = $draft['clinical_symptoms'] ?? ($emr['trieu_chung_lam_sang'] ?? '');
        $draft['doctor_note'] = $draft['doctor_note'] ?? ($emr['ghi_chu_kham'] ?? '');
        $draft['advice'] = $draft['advice'] ?? ($emr['loi_dan_do_bac_si'] ?? '');
        if (empty($draft['follow_up']) && !empty($emr['ngay_hen_tai_kham'])) {
            $draft['follow_up'] = self::toVnDate($emr['ngay_hen_tai_kham']);
        }
        return $draft;
    }

    public static function saveActiveConsultation($patientId, array $draft): void
    {
        $pid = (int)$patientId;
        $emrHint = (int)($draft['emr_id'] ?? 0);
        $emr = self::getOrCreateActiveEmrRow($pid, $emrHint > 0 ? ['emr_id' => $emrHint] : []);
        if (!$emr) {
            return;
        }
        $emrId = (int)$emr['ma_benh_an_id'];
        if (self::isEmrLocked($emrId) && empty($draft['__allow_final_write'])) {
            return;
        }
        $diag = trim((string)($draft['diagnosis'] ?? $emr['ket_luan_chan_doan'] ?? 'Đang thăm khám'));
        $advice = trim((string)($draft['advice'] ?? $emr['loi_dan_do_bac_si'] ?? ''));
        $symptoms = array_key_exists('clinical_symptoms', $draft)
            ? trim((string)$draft['clinical_symptoms'])
            : ($emr['trieu_chung_lam_sang'] ?? null);
        $docNote = array_key_exists('doctor_note', $draft)
            ? trim((string)$draft['doctor_note'])
            : ($emr['ghi_chu_kham'] ?? null);

        Database::execute(
            "UPDATE benh_an_dien_tu_emr SET ket_luan_chan_doan=?, trieu_chung_lam_sang=?, ghi_chu_kham=?, loi_dan_do_bac_si=?, du_thao_kham_benh=? WHERE ma_benh_an_id=?",
            [$diag !== '' ? $diag : 'Đang thăm khám', $symptoms, $docNote, $advice, json_encode($draft, JSON_UNESCAPED_UNICODE), $emrId]
        );

        // Đồng bộ chi_dinh_dich_vu theo services + cls_items (bao gồm ghi_chu_cls từ Form BS-04)
        $srvPriceMap = [];
        foreach (self::getServices(false) as $s) {
            $srvPriceMap[(int)$s['id']] = $s;
        }
        if (isset($draft['services'])) {
            $clsItems = $draft['cls_items'] ?? [];
            $srvRooms = $draft['service_rooms'] ?? [];
            // Cập nhật tại chỗ theo từng dịch vụ (không xóa & tạo lại) để mã phiếu chỉ định giữ nguyên:
            // bác sĩ được nhờ thực hiện đang mở phiếu ở màn hình khác vẫn thao tác được bình thường.
            $existingRows = Database::fetchAll(
                "SELECT ma_chi_dinh_id, ma_dich_vu_id FROM chi_dinh_dich_vu WHERE ma_benh_an_id = ?",
                [$emrId]
            );
            $existingBySrv = [];
            foreach ($existingRows as $er) {
                $existingBySrv[(int)$er['ma_dich_vu_id']] = (int)$er['ma_chi_dinh_id'];
            }
            $keepSrvIds = [];
            foreach ((array)$draft['services'] as $sid) {
                $sid = (int)$sid;
                if (!isset($srvPriceMap[$sid])) {
                    continue;
                }
                $keepSrvIds[$sid] = true;
                $srv = $srvPriceMap[$sid];
                $item = $clsItems[$sid] ?? [];
                $room = $item['room'] ?? ($srvRooms[$sid] ?? ($srv['room'] ?? 'Tại chỗ'));
                // DA_CHI_DINH = mới tick để tính tiền, CHƯA xác nhận gì (không có cls_items);
                // DANG_THUC_HIEN = đã xác nhận (tự khám hoặc giao bác sĩ khác) nhưng chưa có kết quả;
                // HOAN_TAT = đã lưu kết quả xong.
                $itemStatus = (string)($item['status'] ?? '');
                $st = $itemStatus === 'done' ? 'HOAN_TAT' : ($itemStatus !== '' ? 'DANG_THUC_HIEN' : 'DA_CHI_DINH');
                $price = (float)$srv['price'];
                $clsNote = trim((string)($item['note'] ?? '')) ?: null;
                $clsDoctor = trim((string)($item['doctor'] ?? '')) ?: null;
                if (isset($existingBySrv[$sid])) {
                    Database::execute(
                        "UPDATE chi_dinh_dich_vu
                            SET ma_buong_thuc_hien = ?, bac_si_thuc_hien = ?, don_gia_tai_thoi_diem_kham = ?, thanh_tien_dich_vu = ?,
                                ket_qua_xet_nghiem_test = ?, ghi_chu_cls = ?, nguoi_cap_nhat = ?, trang_thai_thuc_hien = ?
                          WHERE ma_chi_dinh_id = ?",
                        [$room, $clsDoctor, $price, $price, $item['result'] ?? '', $clsNote, $item['updated_by'] ?? '', $st, $existingBySrv[$sid]]
                    );
                } else {
                    Database::insert(
                        "INSERT INTO chi_dinh_dich_vu (ma_benh_an_id, ma_dich_vu_id, ma_buong_thuc_hien, bac_si_thuc_hien, so_luong_thuc_hien, don_gia_tai_thoi_diem_kham, thanh_tien_dich_vu, ket_qua_xet_nghiem_test, ghi_chu_cls, nguoi_cap_nhat, trang_thai_thuc_hien)
                         VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)",
                        [$emrId, $sid, $room, $clsDoctor, $price, $price, $item['result'] ?? '', $clsNote, $item['updated_by'] ?? '', $st]
                    );
                }
            }
            foreach ($existingBySrv as $sid => $rowId) {
                if (!isset($keepSrvIds[$sid])) {
                    Database::execute("DELETE FROM chi_dinh_dich_vu WHERE ma_chi_dinh_id = ?", [$rowId]);
                }
            }
        }

        // Đồng bộ chi_tiet_vat_tu_emr
        if (isset($draft['supplies'])) {
            Database::execute("DELETE FROM chi_tiet_vat_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
            $supPriceMap = [];
            foreach (self::getSupplies(false) as $sp) {
                $supPriceMap[(int)$sp['id']] = (float)$sp['price'];
            }
            $rawSups = (array)$draft['supplies'];
            $isList = !empty($rawSups) && array_is_list($rawSups);
            foreach ($rawSups as $k => $v) {
                if ($isList && is_numeric($v)) {
                    $supId = (int)$v;
                    $qty = 1;
                } elseif (is_array($v)) {
                    if (empty($v['selected'])) continue;
                    $supId = (int)$k;
                    $qty = max(1, (int)($v['qty'] ?? 1));
                } else {
                    $supId = (int)$k;
                    $qty = max(1, (int)$v);
                }
                if ($supId > 0 && isset($supPriceMap[$supId])) {
                    $price = $supPriceMap[$supId];
                    Database::insert(
                        "INSERT INTO chi_tiet_vat_tu_emr (ma_benh_an_id, ma_vat_tu_id, so_luong, don_gia, thanh_tien) VALUES (?, ?, ?, ?, ?)",
                        [$emrId, $supId, $qty, $price, $price * $qty]
                    );
                }
            }
        }
    }

    public static function clearActiveConsultation($patientId): void
    {
        unset($_SESSION['active_consultation'][(int)$patientId]);
    }

    public static function saveExaminationRecord($patientId, array $data): void
    {
        $pid = (int)$patientId;
        $emr = self::getOrCreateActiveEmrRow($pid, [
            'emr_id' => (int)($data['emr_id'] ?? 0),
            'scope_doctor' => $data['doctor'] ?? '',
            'doctor' => $data['doctor'] ?? '',
            'room' => $data['room'] ?? '',
        ]);
        if (!$emr) {
            return;
        }
        $emrId = (int)$emr['ma_benh_an_id'];
        // Quy ước 10: Khóa cứng EMR sau khi đã HOAN_TAT (chặn chốt đè lại)
        if (self::isEmrLocked($emrId)) {
            return;
        }
        // Giữ nguyên ma_bac_si_id và ma_buong_kham_id của chính bệnh án đang khám, tránh ghi đè bác sĩ khác khi khám nhiều bác sĩ
        $docIdToSave = !empty($emr['ma_bac_si_id']) ? (int)$emr['ma_bac_si_id'] : (int)(self::resolveDoctorProfile($data['doctor'] ?? '')['id']);
        $roomId = !empty($emr['ma_buong_kham_id']) ? (int)$emr['ma_buong_kham_id'] : self::getRoomIdByLabel($data['room'] ?? 'PK101');

        $followDateIso = self::toIsoDate($data['follow_up_date'] ?? $data['follow_up'] ?? '');
        $periodRaw = strtolower(trim((string)($data['follow_up_period'] ?? 'morning')));
        $buoi = !$followDateIso
            ? 'KHONG'
            : match ($periodRaw) {
                'afternoon', 'chieu' => 'CHIEU',
                'evening', 'toi' => 'TOI',
                default => 'SANG',
            };
        $prevMeta = json_decode((string)($emr['du_thao_kham_benh'] ?? ''), true);
        if (!empty($prevMeta['supplies_deducted'])) {
            $data['supplies_deducted'] = true;
        }
        $data['supplies'] = self::enforceSuppliesForServices(array_map('intval', (array)($data['services'] ?? [])), (array)($data['supplies'] ?? []));
        $meta = $data;
        self::saveActiveConsultation($pid, $data + ['emr_id' => $emrId, '__allow_final_write' => true]);

        Database::execute(
            "UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=?, than_nhiet_do_c=?, ket_luan_chan_doan=?, trieu_chung_lam_sang=COALESCE(?, trieu_chung_lam_sang), ghi_chu_kham=?, loi_dan_do_bac_si=?, ngay_hen_tai_kham=?, buoi_tai_kham=?, trang_thai_ca='HOAN_TAT', co_khoa_benh_an=1, la_du_thao_nhap=0, du_thao_kham_benh=? WHERE ma_benh_an_id=?",
            [
                $docIdToSave,
                $roomId,
                (isset($data['temp']) && $data['temp'] !== '' ? (float)$data['temp'] : ($emr['than_nhiet_do_c'] !== null ? (float)$emr['than_nhiet_do_c'] : null)),
                $data['diagnosis'] ?? 'Khám nhi khoa',
                !empty($data['symptoms']) ? $data['symptoms'] : null,
                trim((string)($data['doctor_note'] ?? ($emr['ghi_chu_kham'] ?? ''))),
                $data['advice'] ?? '',
                $followDateIso,
                $buoi,
                json_encode($meta, JSON_UNESCAPED_UNICODE),
                $emrId,
            ]
        );
        self::deductSupplyStockForEmr($emrId);

        // Lưu đơn thuốc điện tử (don_thuoc_dien_tu + chi_tiet_don_thuoc) nếu có kê thuốc
        $meds = (array)($data['medications'] ?? []);
        if (!empty($meds)) {
            $medCatalog = [];
            foreach (self::getMedications() as $m) {
                $medCatalog[(int)$m['id']] = $m;
            }
            $existingPresId = Database::fetchValue("SELECT ma_don_thuoc_id FROM don_thuoc_dien_tu WHERE ma_benh_an_id = ? LIMIT 1", [$emrId]);
            if ($existingPresId) {
                Database::execute("DELETE FROM chi_tiet_don_thuoc WHERE ma_don_thuoc_id = ?", [$existingPresId]);
                $presId = (int)$existingPresId;
            } else {
                $presId = Database::insert(
                    "INSERT INTO don_thuoc_dien_tu (ma_dinh_danh_don_thuoc, ma_benh_an_id, tong_tien_thuoc_trong_don, trang_thai_cap_phat, thoi_diem_ke_don) VALUES (?, ?, 0, 'CHO_THANH_TOAN', ?)",
                    ['PRES-' . date('Ymd') . '-' . $emrId, $emrId, date('Y-m-d H:i:s')]
                );
            }
            $totalMed = 0.0;
            foreach ($meds as $m) {
                $mid = (int)($m['med_id'] ?? 0);
                if ($mid <= 0 || !isset($medCatalog[$mid])) {
                    continue;
                }
                $qty = max(1, (int)($m['qty'] ?? 1));
                $days = max(1, (int)($m['days'] ?? 5));
                $isBuyOutside = !empty($m['buy_outside']) || (isset($m['selected']) && !$m['selected']);
                $duocChonMua = $isBuyOutside ? 0 : 1;
                $unitPrice = (float)($medCatalog[$mid]['price_sell'] ?? 0);
                $lineTotal = $duocChonMua ? ($unitPrice * $qty) : 0.0;
                $totalMed += $lineTotal;
                $lotId = $duocChonMua ? ($medCatalog[$mid]['lots'][0]['id'] ?? null) : null;
                Database::insert(
                    "INSERT INTO chi_tiet_don_thuoc (ma_don_thuoc_id, ma_thuoc_id, ma_lo_kho_id, so_luong_cap_phat, don_gia_tai_thoi_diem_ke, lieu_uong_mot_lan_tinh_ml, tan_suat_uong_trong_ngay, so_ngay_uong_thuoc, duoc_chon_mua, thanh_tien_dong_thuoc)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$presId, $mid, $lotId, $qty, $unitPrice, $m['usage'] ?? 'Theo hướng dẫn', $m['note'] ?? 'Sau ăn', $days, $duocChonMua, $lineTotal]
                );
            }
            Database::execute("UPDATE don_thuoc_dien_tu SET tong_tien_thuoc_trong_don = ? WHERE ma_don_thuoc_id = ?", [$totalMed, $presId]);
        }

        self::updateAppointmentStatus($pid, 'completed', $data['diagnosis'] ?? 'Đã hoàn tất', $emrId);
        PatientModel::recordVisit($pid);
        WorkflowStore::bumpSyncTick('exam_finished');
    }

    public static function updateSavedExaminationFollowUp(int $patientId, string $followUpApptId, string $followUpTime): void
    {
        $rec = self::getExaminationRecord($patientId);
        if (!$rec) {
            return;
        }
        $rec['follow_up_appointment_id'] = $followUpApptId;
        $rec['follow_up_time'] = $followUpTime;
        Database::execute(
            "UPDATE benh_an_dien_tu_emr SET du_thao_kham_benh = ? WHERE ma_benh_an_id = ?",
            [json_encode($rec, JSON_UNESCAPED_UNICODE), $rec['emr_id']]
        );
    }

    /**
     * Tác dụng: Chuyển toàn bộ bệnh án đang ở trạng thái CHỜ KHÁM hôm nay của bác sĩ nghỉ sang bác sĩ thay thế.
     * Logic chạy:
     *   1. Xác định hồ sơ bác sĩ nghỉ và bác sĩ thay thế, cùng buồng khám và giá khám mới.
     *   2. Cập nhật mã bác sĩ, buồng khám và chi phí khám bác sĩ cho các EMR đang CHO_KHAM trong ngày.
     *   3. Tăng bộ đếm đồng bộ realtime (sync tick).
     * Các biến chính:
     *   - $absentDoctor: Tên bác sĩ đang nghỉ đột xuất.
     *   - $replacementDoctor: Tên bác sĩ thay thế.
     *   - $ho_so_bs_nghi, $ho_so_bs_thay_the: Hồ sơ bác sĩ nghỉ và bác sĩ thay thế.
     *   - $ma_buong_kham: ID buồng khám của bác sĩ thay thế.
     *   - $ngay_hom_nay: Ngày hiện tại dạng YYYY-MM-DD.
     */
    public static function reassignOpenClinicalCases(string $absentDoctor, string $replacementDoctor): void
    {
        $ho_so_bs_nghi = self::resolveDoctorProfile($absentDoctor);
        $ho_so_bs_thay_the = self::resolveDoctorProfile($replacementDoctor);
        $ma_buong_kham = self::getRoomIdByLabel($ho_so_bs_thay_the['room']);
        $ngay_hom_nay = date('Y-m-d');
        // Chỉ đổi bác sĩ cho các ca CHỜ KHÁM hôm nay đang hiển thị; tuyệt đối không đụng DANG_KHAM / HOAN_TAT / DA_HUY
        Database::execute(
            "UPDATE benh_an_dien_tu_emr
             SET ma_bac_si_id = ?, ma_buong_kham_id = ?, chi_phi_kham_bac_si = ?
             WHERE ma_bac_si_id = ?
               AND trang_thai_ca = 'CHO_KHAM'
               AND COALESCE(hien_thi_ben_bac_si, 1) = 1
               AND DATE(thoi_diem_kham) = ?",
            [$ho_so_bs_thay_the['id'], $ma_buong_kham, (float)($ho_so_bs_thay_the['price'] ?? 200000), $ho_so_bs_nghi['id'], $ngay_hom_nay]
        );
        WorkflowStore::bumpSyncTick('doctor_cases_reassigned');
    }

    public static function getExaminationRecord($patientId): ?array
    {
        $pid = (int)$patientId;
        $row = Database::fetchOne(
            "SELECT e.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             WHERE e.ma_benh_nhi_id = ? AND e.la_du_thao_nhap = 0
             ORDER BY e.ma_benh_an_id DESC LIMIT 1",
            [$pid]
        );
        if (!$row) {
            return null;
        }
        $meta = json_decode((string)($row['du_thao_kham_benh'] ?? ''), true) ?: [];
        $emrId = (int)$row['ma_benh_an_id'];

        $services = $meta['services'] ?? array_map(fn($c) => (int)$c['ma_dich_vu_id'], Database::fetchAll("SELECT ma_dich_vu_id FROM chi_dinh_dich_vu WHERE ma_benh_an_id=?", [$emrId]));
        $supplies = $meta['supplies'] ?? [];
        if (empty($supplies)) {
            foreach (Database::fetchAll("SELECT ma_vat_tu_id, so_luong FROM chi_tiet_vat_tu_emr WHERE ma_benh_an_id=?", [$emrId]) as $sr) {
                $supplies[(int)$sr['ma_vat_tu_id']] = (int)$sr['so_luong'];
            }
        }
        $meds = $meta['medications'] ?? [];
        if (empty($meds)) {
            $presRows = Database::fetchAll(
                "SELECT c.*, t.ten_biet_duoc_thuong_mai, t.don_vi_tinh FROM chi_tiet_don_thuoc c
                 JOIN don_thuoc_dien_tu d ON d.ma_don_thuoc_id = c.ma_don_thuoc_id
                 JOIN danh_muc_thuoc t ON t.ma_thuoc_id = c.ma_thuoc_id
                 WHERE d.ma_benh_an_id = ?",
                [$emrId]
            );
            foreach ($presRows as $pr) {
                $meds[] = [
                    'med_id' => (int)$pr['ma_thuoc_id'],
                    'name' => $pr['ten_biet_duoc_thuong_mai'],
                    'qty' => (int)$pr['so_luong_cap_phat'],
                    'unit' => $pr['don_vi_tinh'],
                    'usage' => $pr['lieu_uong_mot_lan_tinh_ml'] . ' · ' . $pr['tan_suat_uong_trong_ngay'],
                    'note' => '',
                ];
            }
        }

        return array_merge($meta, [
            'emr_id' => $emrId,
            'patient_id' => $pid,
            'patient_name' => $meta['patient_name'] ?? $row['ho_va_ten_cua_be'],
            'phone' => $meta['phone'] ?? $row['so_dien_thoai_tra_cuu'],
            'doctor' => $meta['doctor'] ?? $row['doctor_name'],
            'room' => $meta['room'] ?? $row['ma_dinh_danh_buong'],
            'temp' => ($row['than_nhiet_do_c'] !== null && (float)$row['than_nhiet_do_c'] > 0) ? (string)(float)$row['than_nhiet_do_c'] : '',
            'symptoms' => $meta['symptoms'] ?? ($row['ghi_chu_kham'] ?? ''),
            'diagnosis' => $meta['diagnosis'] ?? $row['ket_luan_chan_doan'],
            'services' => $services,
            'supplies' => $supplies,
            'medications' => $meds,
            'follow_up' => $meta['follow_up'] ?? ($row['ngay_hen_tai_kham'] ? self::toVnDate($row['ngay_hen_tai_kham']) : 'Không hẹn tái khám'),
            'advice' => $meta['advice'] ?? ($row['loi_dan_do_bac_si'] ?? ''),
            'finished_at' => $meta['finished_at'] ?? self::formatVnDateTime($row['thoi_diem_kham']),
        ]);
    }

    public static function getLabResult($patientId): array
    {
        $pid = (int)$patientId;
        $emr = Database::fetchOne("SELECT * FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id = ? ORDER BY ma_benh_an_id DESC LIMIT 1", [$pid]);
        $tests = [];
        if ($emr) {
            $clsRows = Database::fetchAll(
                "SELECT c.*, d.ten_dich_vu_ky_thuat, d.nhom_dich_vu
                 FROM chi_dinh_dich_vu c
                 JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                 WHERE c.ma_benh_an_id = ?",
                [$emr['ma_benh_an_id']]
            );
            foreach ($clsRows as $cr) {
                $resText = trim((string)($cr['ket_qua_xet_nghiem_test'] ?? ''));
                $tests[] = [
                    'name' => $cr['ten_dich_vu_ky_thuat'],
                    'technique' => $cr['nhom_dich_vu'],
                    'sample' => $cr['ma_buong_thuc_hien'],
                    'result' => $resText !== '' ? $resText : 'Đang thực hiện',
                    'result_type' => stripos($resText, 'dương tính') !== false ? 'positive' : ($cr['trang_thai_thuc_hien'] === 'HOAN_TAT' ? 'done' : 'pending'),
                    'reference' => 'Bình thường / Âm tính (-)',
                    'note' => $cr['nguoi_cap_nhat'] ? ('Cập nhật bởi: ' . $cr['nguoi_cap_nhat']) : '',
                ];
            }
        }
        return [
            'patient_id' => $pid,
            'test_code' => 'XN-' . date('Ymd') . '-' . sprintf('%03d', $pid),
            'order_time' => $emr ? self::formatVnDateTime($emr['thoi_diem_kham']) : date('H:i d/m/Y'),
            'result_time' => date('H:i d/m/Y'),
            'room' => 'Phòng Xét Nghiệm & Thủ Thuật PK202',
            'doctor_confirm' => 'BS.CKII Phạm Minh Thư',
            'tests' => $tests,
            'clinical_conclusion' => $emr['ket_luan_chan_doan'] ?? 'Chờ tổng hợp kết quả cận lâm sàng',
        ];
    }

    public static function getPatientPastVisits($patientId): array
    {
        $rows = Database::fetchAll(
            "SELECT e.*, u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham AS room_name
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             WHERE e.ma_benh_nhi_id = ? AND e.la_du_thao_nhap = 0
             ORDER BY e.thoi_diem_kham DESC, e.ma_benh_an_id DESC",
            [(int)$patientId]
        );
        $visits = [];
        foreach ($rows as $r) {
            $emrId = (int)$r['ma_benh_an_id'];
            $presItems = Database::fetchAll(
                "SELECT t.ten_biet_duoc_thuong_mai, t.ten_hoat_chat_chinh, c.so_luong_cap_phat, t.don_vi_tinh,
                        c.lieu_uong_mot_lan_tinh_ml, c.tan_suat_uong_trong_ngay, c.so_ngay_uong_thuoc, c.duoc_chon_mua
                 FROM chi_tiet_don_thuoc c
                 JOIN don_thuoc_dien_tu d ON d.ma_don_thuoc_id = c.ma_don_thuoc_id
                 JOIN danh_muc_thuoc t ON t.ma_thuoc_id = c.ma_thuoc_id
                 WHERE d.ma_benh_an_id = ?",
                [$emrId]
            );
            $clsItems = Database::fetchAll(
                "SELECT dv.ten_dich_vu_ky_thuat, cd.ma_buong_thuc_hien, cd.ket_qua_xet_nghiem_test, cd.ghi_chu_cls, cd.trang_thai_thuc_hien
                 FROM chi_dinh_dich_vu cd
                 JOIN danh_muc_dich_vu dv ON dv.ma_dich_vu_id = cd.ma_dich_vu_id
                 WHERE cd.ma_benh_an_id = ? AND cd.trang_thai_thuc_hien != 'DA_HUY'",
                [$emrId]
            );
            $supItems = Database::fetchAll(
                "SELECT v.ten_vat_tu, v.don_vi_tinh, ct.so_luong
                 FROM chi_tiet_vat_tu_emr ct
                 JOIN vat_tu_y_te v ON v.ma_vat_tu_id = ct.ma_vat_tu_id
                 WHERE ct.ma_benh_an_id = ?",
                [$emrId]
            );
            $medStrs = array_map(fn($m) => $m['ten_biet_duoc_thuong_mai'] . ' (' . $m['so_luong_cap_phat'] . ' ' . $m['don_vi_tinh'] . ')', $presItems);
            $visits[] = [
                'emr_id' => $emrId,
                'emr_code' => $r['ma_dinh_danh_dot_kham'],
                'date' => self::toVnDate(substr((string)$r['thoi_diem_kham'], 0, 10)),
                'visit_datetime' => self::formatVnDateTime($r['thoi_diem_kham']),
                'doctor' => $r['doctor_name'],
                'room' => $r['room_code'],
                'weight' => ($r['can_nang_thuc_te_kg'] !== null && (float)$r['can_nang_thuc_te_kg'] > 0) ? (string)(float)$r['can_nang_thuc_te_kg'] : '',
                'height' => ($r['chieu_cao_cm'] !== null && (float)$r['chieu_cao_cm'] > 0) ? (string)(float)$r['chieu_cao_cm'] : '',
                'temp' => ($r['than_nhiet_do_c'] !== null && (float)$r['than_nhiet_do_c'] > 0) ? (string)(float)$r['than_nhiet_do_c'] : '',
                'symptoms' => $r['trieu_chung_lam_sang'] ?? '',
                'diagnosis' => $r['ket_luan_chan_doan'],
                'doctor_note' => $r['ghi_chu_kham'] ?? '',
                'customer_note' => $r['ghi_chu_khach_hang'] ?? '',
                'staff_note' => $r['ghi_chu_tiep_don'] ?? '',
                'advice' => $r['loi_dan_do_bac_si'] ?? '',
                'follow_up' => !empty($r['ngay_hen_tai_kham']) ? self::toVnDate($r['ngay_hen_tai_kham']) : '',
                'prescription' => !empty($medStrs) ? implode(', ', $medStrs) : 'Không kê thuốc',
                'medications' => array_map(fn($m) => [
                    'name' => $m['ten_biet_duoc_thuong_mai'],
                    'active_ingredient' => $m['ten_hoat_chat_chinh'],
                    'qty' => (int)$m['so_luong_cap_phat'],
                    'unit' => $m['don_vi_tinh'],
                    'usage' => $m['lieu_uong_mot_lan_tinh_ml'],
                    'note' => $m['tan_suat_uong_trong_ngay'],
                    'days' => (int)$m['so_ngay_uong_thuoc'],
                    'bought_at_clinic' => !empty($m['duoc_chon_mua']),
                ], $presItems),
                'services' => array_map(fn($c) => [
                    'name' => $c['ten_dich_vu_ky_thuat'],
                    'room' => $c['ma_buong_thuc_hien'],
                    'result' => $c['ket_qua_xet_nghiem_test'] ?: 'Đã thực hiện',
                    'note' => (string)($c['ghi_chu_cls'] ?? ''),
                ], $clsItems),
                'supplies' => array_map(fn($s) => [
                    'name' => $s['ten_vat_tu'],
                    'qty' => (int)$s['so_luong'],
                    'unit' => $s['don_vi_tinh'],
                ], $supItems),
            ];
        }
        return $visits;
    }

    /* =========================================================================
     * 8. DUYỆT HOÀN TIỀN THUỐC TẠI QUẢN LÝ HÓA ĐƠN ADMIN
     * ========================================================================= */

    public static function getRefundRequests(): array
    {
        $rows = Database::fetchAll(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho
             FROM hoa_don_vien_phi h
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = h.ma_benh_an_id
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             WHERE h.chi_tiet_hoa_don LIKE '%refund_request%' OR h.trang_thai_thanh_toan IN ('CHO_DUYET_HOAN', 'DA_HOAN_TIEN')
             ORDER BY h.ma_hoa_don_id DESC"
        );
        $list = [];
        foreach ($rows as $r) {
            $meta = json_decode((string)($r['chi_tiet_hoa_don'] ?? ''), true) ?: [];
            $rr = $meta['refund_request'] ?? null;
            if (!$rr && !in_array($r['trang_thai_thanh_toan'], ['CHO_DUYET_HOAN', 'DA_HOAN_TIEN'], true)) {
                continue;
            }
            $list[] = [
                'id' => (int)$r['ma_hoa_don_id'],
                'invoice_code' => $r['ma_dinh_danh_hoa_don'],
                'patient_name' => $r['ho_va_ten_cua_be'],
                'parent_name' => $r['ho_ten_nguoi_giam_ho'],
                'invoice_total' => (int)round((float)$r['tong_tien_phai_thanh_toan']),
                'refund_amount' => (int)($rr['refund_amount'] ?? $r['tien_hoan_tra']),
                'refund_method_key' => $rr['refund_method_key'] ?? 'cash',
                'refund_method' => $rr['refund_method'] ?? 'Tiền mặt',
                'requested_by' => $rr['requested_by'] ?? 'Thu ngân quầy',
                'reason' => $rr['reason'] ?? ($r['ly_do_huy_hoan'] ?? 'Hoàn tiền viện phí'),
                'requested_at' => $rr['requested_at'] ?? date('H:i d/m/Y'),
                'status' => $rr['status'] ?? ($r['trang_thai_thanh_toan'] === 'DA_HOAN_TIEN' ? 'approved' : 'pending'),
                'admin_note' => $r['ghi_chu_quan_tri'] ?? '',
                'decided_at' => $rr['decided_at'] ?? '',
            ];
        }
        return $list;
    }

    public static function decideRefundRequest(int $id, string $decision, string $note = ''): string
    {
        $invRow = Database::fetchOne("SELECT * FROM hoa_don_vien_phi WHERE ma_hoa_don_id = ?", [$id]);
        if (!$invRow) {
            return 'refund_failed';
        }
        $meta = json_decode((string)($invRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $rr = $meta['refund_request'] ?? [];
        if (($rr['status'] ?? 'pending') !== 'pending') {
            return 'refund_already_decided';
        }
        $isApprove = ($decision === 'approved');
        $invCode = $invRow['ma_dinh_danh_hoa_don'];
        $noteClean = trim($note);

        if ($isApprove) {
            $res = InvoiceModel::refund(
                $invCode,
                (float)($rr['refund_amount'] ?? 0),
                $rr['refund_method_key'] ?? 'cash',
                ($rr['reason'] ?? 'Hoàn tiền viện phí') . ($noteClean !== '' ? ' · Admin: ' . $noteClean : '')
            );
            if (isset($res['error'])) {
                return 'refund_failed';
            }
            $invRow = Database::fetchOne("SELECT * FROM hoa_don_vien_phi WHERE ma_hoa_don_id = ?", [$id]);
            $meta = json_decode((string)($invRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        } else {
            $meta['refund_status'] = 'rejected';
            $meta['refund_status_text'] = 'Admin từ chối hoàn tiền' . ($noteClean !== '' ? " ({$noteClean})" : '');
            Database::execute(
                "UPDATE hoa_don_vien_phi SET trang_thai_thanh_toan='DA_THANH_TOAN', ghi_chu_quan_tri=? WHERE ma_hoa_don_id=?",
                [$noteClean, $id]
            );
        }

        $meta['refund_request']['status'] = $isApprove ? 'approved' : 'rejected';
        $meta['refund_request']['decided_at'] = date('H:i d/m/Y');
        Database::execute(
            "UPDATE hoa_don_vien_phi SET ghi_chu_quan_tri=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$noteClean, json_encode($meta, JSON_UNESCAPED_UNICODE), $id]
        );

        $inv = InvoiceModel::find($invCode);
        if ($inv) {
            NotificationModel::create([
                'title' => $isApprove ? ('Đã duyệt hoàn tiền hóa đơn ' . $invCode) : ('Từ chối hoàn tiền hóa đơn ' . $invCode),
                'content' => $isApprove
                    ? ('Quản lý đã phê duyệt hoàn trả ' . formatMoney($rr['refund_amount'] ?? 0) . ' cho bé ' . ($inv['patient'] ?? '') . '.')
                    : ('Yêu cầu hoàn tiền hóa đơn ' . $invCode . ' không được duyệt' . ($noteClean !== '' ? ": {$noteClean}." : '.')),
                'channel' => 'Website',
                'phone' => $inv['phone'] ?? CUSTOMER_DEMO_PHONE,
            ]);
        }
        return 'refund_decided';
    }

    public static function getPendingRefundBadgeCount(): int
    {
        return (int)Database::fetchValue(
            "SELECT COUNT(*) FROM hoa_don_vien_phi WHERE trang_thai_thanh_toan = 'CHO_DUYET_HOAN'",
            [],
            0
        );
    }

    /* =========================================================================
     * 9. KHÁCH HÀNG & HỒ SƠ BỆNH NHI LIÊN KẾT (CRUD)
     * ========================================================================= */

    public static function getCustomers(): array
    {
        $parents = Database::fetchAll("SELECT * FROM nguoi_dung WHERE ma_vai_tro_id = 5 ORDER BY ma_nguoi_dung_id ASC");
        $childrenRows = Database::fetchAll("SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi_id ASC");
        $placeholders = WorkflowStore::getPlaceholderIds();
        $userMetas = WorkflowStore::getMetaByPrefix('wf_user_');
        $childrenByPhone = [];
        foreach ($childrenRows as $c) {
            $cid = (int)$c['ma_benh_nhi_id'];
            if (!empty($placeholders[$cid])) {
                continue;
            }
            $childrenByPhone[$c['so_dien_thoai_tra_cuu']][] = [
                'id' => $cid,
                'code' => $c['ma_dinh_danh_y_te_pid'],
                'name' => $c['ho_va_ten_cua_be'],
                'dob' => self::toVnDate($c['ngay_thang_nam_sinh']),
                'age' => self::calcAge($c['ngay_thang_nam_sinh']),
                'gender' => ($c['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
                'weight' => (string)(float)$c['can_nang_kg'],
                'height' => (string)(float)($c['chieu_cao_cm'] ?? 85),
                'allergy' => $c['co_do_tien_su_di_ung'] ?? 'Không ghi nhận',
                'condition' => $c['benh_nen'] ?? 'Không có',
            ];
        }
        return array_map(function ($p) use ($childrenByPhone, $userMetas) {
            $uid = (int)$p['ma_nguoi_dung_id'];
            $uMeta = $userMetas[(string)$uid] ?? [];
            return [
                'id' => $uid,
                'code' => 'KH' . sprintf('%03d', $uid),
                'full_name' => $p['ho_va_ten'],
                'phone' => $p['so_dien_thoai'],
                'email' => $p['email_lien_he'] ?? '',
                'address' => $uMeta['address'] ?? ($p['dia_chi'] ?? ''),
                'relation' => $uMeta['relation'] ?? 'Cha/Mẹ',
                'cccd' => $uMeta['cccd'] ?? '',
                'lock_reason' => $uMeta['lock_reason'] ?? '',
                'dob' => trim((string)($p['ngay_sinh'] ?? '')) ?: ($uMeta['dob'] ?? ''),
                'gender' => ($p['gioi_tinh'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
                'status' => !empty($p['trang_thai_hoat_dong']) ? 'active' : 'locked',
                'created_at' => self::formatVnDateTime($p['ngay_tao_tai_khoan']),
                'children' => $childrenByPhone[$p['so_dien_thoai']] ?? [],
            ];
        }, $parents);
    }

    public static function addCustomer(array $post): array
    {
        $chkName = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($post['full_name'] ?? ''), 'Họ tên khách hàng', true);
        if (!$chkName['hop_le']) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => $chkName['loi']];
        }
        $name = (string)$chkName['gia_tri'];

        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($post['phone'] ?? ''), true);
        if (!$chkPhone['hop_le']) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => $chkPhone['loi']];
        }
        $phone = (string)$chkPhone['gia_tri'];

        $exists = Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=?", [$phone]);
        if ($exists) {
            return ['ok' => false, 'msg' => 'cust_phone_exists', 'error' => 'Số điện thoại này đã tồn tại trên hệ thống!'];
        }

        $rawPw = trim((string)($post['password'] ?? ''));
        if ($rawPw !== '' && mb_strlen($rawPw, 'UTF-8') < 6) {
            return ['ok' => false, 'msg' => 'cust_pw_short', 'error' => 'Mật khẩu phải có ít nhất 6 ký tự.'];
        }
        $plainPw = $rawPw !== '' ? $rawPw : '123456';

        WorkflowStore::ensureUserDobColumn();
        $dobIso = self::toIsoDate((string)($post['dob'] ?? '')) ?: null;
        $gRaw = mb_strtolower(trim((string)($post['gender'] ?? 'Nữ')), 'UTF-8');
        $gDb = ($gRaw === 'nam' || $gRaw === 'male') ? 'NAM' : 'NU';
        $perms = json_encode(self::getDefaultPermissionsForRole('customer'), JSON_UNESCAPED_UNICODE);
        $username = 'ph_' . preg_replace('/\D+/', '', $phone);
        if (Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE ten_dang_nhap=?", [$username])) {
            $username .= '_' . rand(10, 99);
        }
        $newId = Database::insert(
            "INSERT INTO nguoi_dung (ten_dang_nhap, so_dien_thoai, mat_khau_ma_hoa, ho_va_ten, email_lien_he, dia_chi, gioi_tinh, ngay_sinh, ma_vai_tro_id, chuc_danh_hien_thi, quyen_han, trang_thai_hoat_dong)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 5, 'Phụ huynh', ?, 1)",
            [$username, $phone, password_hash($plainPw, PASSWORD_BCRYPT), $name, trim((string)($post['email'] ?? '')), trim((string)($post['address'] ?? '')), $gDb, $dobIso, $perms]
        );
        if ($newId > 0) {
            WorkflowStore::setMeta('wf_user_' . $newId, [
                'dob' => $dobIso ?? '',
                'gender' => $gDb === 'NAM' ? 'Nam' : 'Nữ',
                'address' => trim((string)($post['address'] ?? '')),
            ]);
        }
        return ['ok' => true, 'msg' => 'cust_added'];
    }

    public static function updateCustomer(array $post): array
    {
        $id = (int)($post['id'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => 'Không tìm thấy tài khoản khách hàng.'];
        }
        $chkName = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($post['full_name'] ?? ''), 'Họ tên khách hàng', true);
        if (!$chkName['hop_le']) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => $chkName['loi']];
        }
        $name = (string)$chkName['gia_tri'];

        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($post['phone'] ?? ''), true);
        if (!$chkPhone['hop_le']) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => $chkPhone['loi']];
        }
        $phone = (string)$chkPhone['gia_tri'];

        $dup = Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_nguoi_dung_id!=?", [$phone, $id]);
        if ($dup) {
            return ['ok' => false, 'msg' => 'cust_phone_exists', 'error' => 'Số điện thoại mới đã được sử dụng bởi tài khoản khác!'];
        }

        WorkflowStore::ensureUserDobColumn();
        $meta = WorkflowStore::getMeta('wf_user_' . $id, []);
        $dobInput = array_key_exists('dob', $post) ? trim((string)$post['dob']) : null;
        $dobIso = $dobInput !== null ? (self::toIsoDate($dobInput) ?: null) : null;
        $gDb = null;
        if (isset($post['gender']) && trim((string)$post['gender']) !== '') {
            $gRaw = mb_strtolower(trim((string)$post['gender']), 'UTF-8');
            $gDb = ($gRaw === 'nam' || $gRaw === 'male') ? 'NAM' : 'NU';
        }
        $sets = ['ho_va_ten=?', 'so_dien_thoai=?', 'email_lien_he=?', 'dia_chi=?'];
        $params = [$name, $phone, trim((string)($post['email'] ?? '')), trim((string)($post['address'] ?? ''))];
        if ($dobInput !== null) {
            $sets[] = 'ngay_sinh=?';
            $params[] = $dobIso;
            $meta['dob'] = $dobIso ?? '';
        }
        if ($gDb !== null) {
            $sets[] = 'gioi_tinh=?';
            $params[] = $gDb;
            $meta['gender'] = $gDb === 'NAM' ? 'Nam' : 'Nữ';
        }
        $params[] = $id;
        Database::execute(
            "UPDATE nguoi_dung SET " . implode(', ', $sets) . " WHERE ma_nguoi_dung_id=?",
            $params
        );
        $meta['address'] = trim((string)($post['address'] ?? ''));
        WorkflowStore::setMeta('wf_user_' . $id, $meta);
        Database::execute(
            "UPDATE ho_so_benh_nhi SET ho_ten_nguoi_giam_ho=?, so_dien_thoai_tra_cuu=? WHERE ma_phu_huynh_nguoi_dung_id=?",
            [$name, $phone, $id]
        );
        return ['ok' => true, 'msg' => 'cust_updated'];
    }

    public static function changeCustomerPassword(array $post): array
    {
        $id = (int)($post['id'] ?? 0);
        $newPw = (string)($post['new_password'] ?? '');
        $confirmPw = (string)($post['confirm_password'] ?? '');
        if ($id <= 0) {
            return ['ok' => false, 'msg' => 'cust_invalid', 'error' => 'Không xác định được tài khoản cần đổi mật khẩu.'];
        }
        if (mb_strlen(trim($newPw), 'UTF-8') < 6) {
            return ['ok' => false, 'msg' => 'cust_pw_short', 'error' => 'Mật khẩu mới phải có ít nhất 6 ký tự.'];
        }
        if ($newPw !== $confirmPw) {
            return ['ok' => false, 'msg' => 'cust_pw_mismatch', 'error' => 'Xác nhận mật khẩu mới không khớp.'];
        }
        Database::execute(
            "UPDATE nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_nguoi_dung_id = ? AND ma_vai_tro_id = 5",
            [password_hash($newPw, PASSWORD_BCRYPT), $id]
        );
        return ['ok' => true, 'msg' => 'cust_pw_changed'];
    }

    public static function toggleCustomerStatus(int $id): void
    {
        $cur = (int)Database::fetchValue("SELECT trang_thai_hoat_dong FROM nguoi_dung WHERE ma_nguoi_dung_id=?", [$id], 1);
        Database::execute("UPDATE nguoi_dung SET trang_thai_hoat_dong=? WHERE ma_nguoi_dung_id=?", [$cur ? 0 : 1, $id]);
    }

    public static function deleteCustomer(int $id): void
    {
        try {
            Database::execute("DELETE FROM nguoi_dung WHERE ma_nguoi_dung_id=? AND ma_vai_tro_id=5", [$id]);
        } catch (Throwable $e) {
            Database::execute("UPDATE nguoi_dung SET trang_thai_hoat_dong=0 WHERE ma_nguoi_dung_id=?", [$id]);
        }
    }

    public static function addCustomerChild(array $post): array
    {
        $cid = (int)($post['customer_id'] ?? 0);
        $parent = $cid > 0 ? Database::fetchOne("SELECT * FROM nguoi_dung WHERE ma_nguoi_dung_id=?", [$cid]) : null;
        $res = PatientModel::create([
            'name' => trim((string)($post['name'] ?? '')),
            'dob' => trim((string)($post['dob'] ?? '')),
            'gender' => trim((string)($post['gender'] ?? 'Nam')),
            'national_id' => trim((string)($post['national_id'] ?? '')),
            'ghi_chu_ho_so' => trim((string)($post['ghi_chu_ho_so'] ?? ($post['allergy'] ?? ''))),
            'guardian' => trim((string)($post['guardian'] ?? ($parent['ho_va_ten'] ?? ''))),
            'guardian_phone' => trim((string)($post['phone'] ?? ($parent['so_dien_thoai'] ?? ''))),
            'email' => trim((string)($post['email'] ?? ($parent['email_lien_he'] ?? ''))),
            'address' => trim((string)($post['address'] ?? ($parent['dia_chi'] ?? ''))),
        ]);
        if (!empty($res['error'])) {
            return ['ok' => false, 'msg' => 'child_invalid', 'error' => $res['error']];
        }
        return ['ok' => true, 'msg' => 'child_added'];
    }

    public static function updateCustomerChild(array $post): array
    {
        $childId = (int)($post['child_id'] ?? ($post['id'] ?? 0));
        $res = PatientModel::update($childId, [
            'name' => trim((string)($post['name'] ?? '')),
            'dob' => trim((string)($post['dob'] ?? '')),
            'gender' => trim((string)($post['gender'] ?? 'Nam')),
            'national_id' => trim((string)($post['national_id'] ?? '')),
            'ghi_chu_ho_so' => trim((string)($post['ghi_chu_ho_so'] ?? '')),
            'guardian' => trim((string)($post['guardian'] ?? '')),
            'guardian_phone' => trim((string)($post['phone'] ?? '')),
            'email' => trim((string)($post['email'] ?? '')),
            'address' => trim((string)($post['address'] ?? '')),
        ]);
        if (!empty($res['error'])) {
            return ['ok' => false, 'msg' => 'child_invalid', 'error' => $res['error']];
        }
        return ['ok' => true, 'msg' => 'child_updated'];
    }

    public static function deleteCustomerChild(int $customerId, int $childId): array
    {
        $res = PatientModel::delete($childId);
        if (empty($res['ok'])) {
            return ['ok' => false, 'msg' => 'child_invalid', 'error' => $res['error'] ?? 'Không thể xóa hồ sơ bệnh nhi này.'];
        }
        return ['ok' => true, 'msg' => 'child_deleted'];
    }

    public static function syncPatientToCustomers(array $patient, string $action = 'upsert'): void
    {
        // Dữ liệu ho_so_benh_nhi và nguoi_dung đã liên kết trực tiếp bằng khóa ngoại, không cần sync mảng dư thừa.
    }

    public static function getCustomerMedicalRecords(?string $phone = null): array
    {
        $phone = $phone ?: getActiveCustomerPhone();
        $rows = Database::fetchAll(
            "SELECT e.*, b.ho_va_ten_cua_be, b.can_nang_kg, b.chieu_cao_cm, u.ho_va_ten AS doctor_name,
                    ck.ten_chuyen_khoa, pk.ten_buong_kham, pk.ma_dinh_danh_buong, ph.trieu_chung_ban_dau
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = e.ma_phieu_hen_id
             WHERE b.so_dien_thoai_tra_cuu = ? AND e.la_du_thao_nhap = 0 AND e.trang_thai_ca = 'HOAN_TAT'
             ORDER BY e.thoi_diem_kham DESC, e.ma_benh_an_id DESC",
            [$phone]
        );
        $records = [];
        foreach ($rows as $r) {
            $emrId = (int)$r['ma_benh_an_id'];
            $testsRows = Database::fetchAll(
                "SELECT c.*, d.ten_dich_vu_ky_thuat, d.nhom_dich_vu FROM chi_dinh_dich_vu c JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id=c.ma_dich_vu_id WHERE c.ma_benh_an_id=? AND c.trang_thai_thuc_hien <> 'DA_HUY'",
                [$emrId]
            );
            $tests = array_map(fn($t) => [
                'name' => $t['ten_dich_vu_ky_thuat'],
                'result' => $t['ket_qua_xet_nghiem_test'] ?: 'Đã thực hiện',
                'status' => stripos((string)$t['ket_qua_xet_nghiem_test'], 'dương tính') !== false ? 'positive' : 'normal',
                'normal' => $t['nhom_dich_vu'] === 'Cận lâm sàng' ? 'Âm tính / Bình thường' : 'Hoàn tất',
                'unit_price' => (float)($t['don_gia_tai_thoi_diem_kham'] ?? 0),
                'price' => (float)($t['thanh_tien_dich_vu'] ?? 0),
                'qty' => max(1, (int)($t['so_luong_thuc_hien'] ?? 1)),
            ], $testsRows);

            $medRows = Database::fetchAll(
                "SELECT c.*, t.ten_biet_duoc_thuong_mai, t.don_vi_tinh, t.gia_ban_le_niem_yet FROM chi_tiet_don_thuoc c
                 JOIN don_thuoc_dien_tu d ON d.ma_don_thuoc_id=c.ma_don_thuoc_id
                 JOIN danh_muc_thuoc t ON t.ma_thuoc_id=c.ma_thuoc_id
                 WHERE d.ma_benh_an_id=?",
                [$emrId]
            );
            $medList = array_map(function ($m) use ($r) {
                $qtyNum = max(1, (int)($m['so_luong_cap_phat'] ?? 1));
                $linePrice = (float)($m['thanh_tien_dong_thuoc'] ?? 0);
                $unitPrice = (float)($m['don_gia_tai_thoi_diem_ke'] ?? 0);
                if ($unitPrice <= 0) {
                    $unitPrice = $linePrice > 0 ? round($linePrice / $qtyNum) : (float)($m['gia_ban_le_niem_yet'] ?? 0);
                }
                if ($linePrice <= 0 && $unitPrice > 0) {
                    $linePrice = $unitPrice * $qtyNum;
                }
                return [
                    'name' => $m['ten_biet_duoc_thuong_mai'],
                    'dosage' => $m['lieu_uong_mot_lan_tinh_ml'] . (!empty($r['can_nang_thuc_te_kg']) ? ' (theo cân nặng ' . (float)$r['can_nang_thuc_te_kg'] . ' kg)' : ''),
                    'usage' => $m['tan_suat_uong_trong_ngay'],
                    'qty' => $qtyNum . ' ' . $m['don_vi_tinh'],
                    'raw_qty' => $qtyNum,
                    'unit' => (string)$m['don_vi_tinh'],
                    'unit_price' => $unitPrice,
                    'price' => $linePrice,
                    'selected' => !empty($m['duoc_chon_mua']),
                ];
            }, $medRows);

            $visitGroup = trim((string)($r['ma_nhom_kham'] ?? ''));
            $invIdRow = Database::fetchOne(
                "SELECT ma_dinh_danh_hoa_don, trang_thai_thanh_toan FROM hoa_don_vien_phi
                 WHERE trang_thai_thanh_toan != 'DA_HUY'
                   AND (ma_benh_an_id = ?" . ($visitGroup !== '' ? " OR ma_nhom_kham = ?" : "") . ")
                 ORDER BY ma_hoa_don_id DESC LIMIT 1",
                $visitGroup !== '' ? [$emrId, $visitGroup] : [$emrId]
            );
            $invStRaw = (string)($invIdRow['trang_thai_thanh_toan'] ?? '');
            if (!$invIdRow || !in_array($invStRaw, ['DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN'], true)) {
                continue;
            }
            $invObj = !empty($invIdRow['ma_dinh_danh_hoa_don'])
                ? InvoiceModel::find($invIdRow['ma_dinh_danh_hoa_don'])
                : null;
            $isInvoicePaid = true;

            $records[] = [
                'id' => $r['ma_dinh_danh_dot_kham'],
                'emr_id' => $emrId,
                'patient_id' => (int)$r['ma_benh_nhi_id'],
                'doctor_id' => (int)$r['ma_bac_si_id'],
                'date' => self::toVnDate(substr((string)$r['thoi_diem_kham'], 0, 10)),
                'child_name' => $r['ho_va_ten_cua_be'],
                'doctor' => $r['doctor_name'],
                'specialty' => $r['ten_chuyen_khoa'],
                'room' => $r['ten_buong_kham'],
                'vitals' => [
                    'weight' => $r['can_nang_thuc_te_kg'] !== null ? (float)$r['can_nang_thuc_te_kg'] : null,
                    'height' => $r['chieu_cao_cm'] !== null ? (float)$r['chieu_cao_cm'] : null,
                    'temp' => $r['than_nhiet_do_c'] !== null ? (float)$r['than_nhiet_do_c'] : null,
                ],
                'symptoms' => $r['trieu_chung_ban_dau'] ?: ($r['ghi_chu_kham'] ?: 'Khám nhi chuyên khoa'),
                'diagnosis' => $r['ket_luan_chan_doan'],
                'tests' => $tests,
                'medications' => $medList,
                'invoice' => $invObj,
                'advice' => $r['loi_dan_do_bac_si'] ?: 'Theo dõi nhiệt độ và uống đủ nước.',
                'invoice_paid' => $isInvoicePaid,
                're_visit' => ($isInvoicePaid && $r['ngay_hen_tai_kham']) ? self::toVnDate($r['ngay_hen_tai_kham']) : 'Không hẹn tái khám',
            ];
        }
        return $records;
    }

    /**
     * Hợp nhất danh sách Lịch tái khám do Bác sĩ / Nhân viên hẹn (EMR + Phiếu hẹn TAI_KHAM), chỉ đọc cho Khách hàng.
     */
    public static function getCustomerFollowUpSchedules(string $phone, ?array $records = null, ?array $allAppts = null): array
    {
        $records = $records ?? self::getCustomerMedicalRecords($phone);
        $allAppts = $allAppts ?? AppointmentModel::byPhone($phone);
        $reexams = [];
        $seenKeys = [];

        foreach ($allAppts as $a) {
            $wf = (string)($a['workflow_status'] ?? '');
            if (in_array($wf, ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
                continue;
            }
            $isFollowUp = (($a['hinh_thuc_kham'] ?? '') === 'TAI_KHAM')
                || str_contains(mb_strtolower((string)($a['appointment_type'] ?? ''), 'UTF-8'), 'tái khám');
            if (!$isFollowUp) {
                continue;
            }
            // Nếu lịch tái khám gắn với đợt khám trước chưa thanh toán -> chưa hiển thị vào tài khoản khách hàng
            $apptDbId = (int)($a['db_id'] ?? 0);
            if ($apptDbId > 0) {
                $prevEmrId = (int)Database::fetchValue("SELECT ma_luot_kham_truoc FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?", [$apptDbId], 0);
                if ($prevEmrId > 0) {
                    $prevGrp = trim((string)Database::fetchValue("SELECT ma_nhom_kham FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$prevEmrId], ''));
                    $paidPrev = Database::fetchOne(
                        "SELECT ma_hoa_don_id FROM hoa_don_vien_phi WHERE trang_thai_thanh_toan = 'DA_THANH_TOAN' AND (ma_benh_an_id = ?" . ($prevGrp !== '' ? " OR ma_nhom_kham = ?" : "") . ") LIMIT 1",
                        $prevGrp !== '' ? [$prevEmrId, $prevGrp] : [$prevEmrId]
                    );
                    if (!$paidPrev) {
                        continue;
                    }
                }
            }
            $cName = trim((string)($a['patient'] ?? ''));
            $dLabel = trim((string)($a['date'] ?? ''));
            $seenKeys[mb_strtolower($cName . '|' . $dLabel, 'UTF-8')] = true;
            $reexams[] = [
                'id' => 'appt_' . (int)($a['db_id'] ?? 0),
                'patient_id' => (int)($a['patient_id'] ?? 0),
                'child_name' => $cName,
                'doctor' => (string)($a['doctor'] ?? 'Bác sĩ sẽ sắp xếp'),
                'doctor_id' => (int)($a['doctor_id'] ?? 0),
                'room' => (string)($a['room'] ?? ''),
                'date' => $dLabel,
                'time_range' => (string)($a['time_range'] ?? ''),
                'shift_label' => (string)($a['shift_label'] ?? ''),
                'diagnosis' => trim((string)($a['reason'] ?? '')) ?: 'Tái khám theo lịch hẹn của phòng khám',
                'advice' => (string)($a['customer_note'] ?? ''),
                'status_label' => (string)($a['workflow_status_label'] ?? 'Đã đặt lịch'),
                'source_label' => 'Lịch tái khám do Nhân viên / Bác sĩ đặt',
            ];
        }

        foreach ($records as $rec) {
            if (empty($rec['invoice_paid'])) {
                continue;
            }
            $revDate = trim((string)($rec['re_visit'] ?? ''));
            if ($revDate === '' || $revDate === 'Không hẹn tái khám') {
                continue;
            }
            $cName = trim((string)($rec['child_name'] ?? ''));
            $dedupeKey = mb_strtolower($cName . '|' . $revDate, 'UTF-8');
            if (!empty($seenKeys[$dedupeKey])) {
                continue;
            }
            $seenKeys[$dedupeKey] = true;
            $reexams[] = [
                'id' => 'emr_' . (string)($rec['id'] ?? ''),
                'patient_id' => (int)($rec['patient_id'] ?? 0),
                'child_name' => $cName,
                'doctor' => (string)($rec['doctor'] ?? ''),
                'doctor_id' => (int)($rec['doctor_id'] ?? 0),
                'room' => (string)($rec['room'] ?? ''),
                'date' => $revDate,
                'time_range' => '',
                'shift_label' => '',
                'diagnosis' => (string)($rec['diagnosis'] ?? ''),
                'advice' => (string)($rec['advice'] ?? ''),
                'status_label' => 'Bác sĩ chỉ định tái khám',
                'source_label' => 'Chỉ định sau khám từ Bác sĩ',
            ];
        }

        return $reexams;
    }

    /**
     * Sau khi hóa đơn thanh toán thành công, tự động khởi tạo lịch hẹn tái khám (TAI_KHAM)
     * từ các bệnh án đã được bác sĩ chỉ định hẹn tái khám.
     */
    public static function materializeFollowUpAppointmentsForInvoice(int $invoiceDbId): void
    {
        $invRow = Database::fetchOne("SELECT ma_benh_an_id, ma_nhom_kham FROM hoa_don_vien_phi WHERE ma_hoa_don_id = ?", [$invoiceDbId]);
        if (!$invRow) {
            return;
        }
        $emrId = (int)($invRow['ma_benh_an_id'] ?? 0);
        $visitGroup = trim((string)($invRow['ma_nhom_kham'] ?? ''));
        $emrs = $visitGroup !== ''
            ? Database::fetchAll(
                "SELECT e.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, b.ho_ten_nguoi_giam_ho, u.ho_va_ten AS doctor_name
                 FROM benh_an_dien_tu_emr e
                 JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
                 JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
                 JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
                 WHERE (e.ma_nhom_kham = ? OR e.ma_benh_an_id = ?) AND e.ngay_hen_tai_kham IS NOT NULL",
                [$visitGroup, $emrId]
            )
            : Database::fetchAll(
                "SELECT e.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, b.ho_ten_nguoi_giam_ho, u.ho_va_ten AS doctor_name
                 FROM benh_an_dien_tu_emr e
                 JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
                 JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
                 JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
                 WHERE e.ma_benh_an_id = ? AND e.ngay_hen_tai_kham IS NOT NULL",
                [$emrId]
            );

        foreach ($emrs as $e) {
            $curEmrId = (int)$e['ma_benh_an_id'];
            $existingAppt = Database::fetchOne(
                "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_luot_kham_truoc = ? AND hinh_thuc_kham = 'TAI_KHAM' AND trang_thai_lich_hen != 'DA_HUY' LIMIT 1",
                [$curEmrId]
            );
            if ($existingAppt) {
                continue;
            }
            $meta = json_decode((string)($e['du_thao_kham_benh'] ?? ''), true);
            if (!is_array($meta)) {
                $meta = [];
            }
            $followUpDate = trim((string)($meta['follow_up_date'] ?? ''));
            if ($followUpDate === '' && !empty($e['ngay_hen_tai_kham'])) {
                $followUpDate = self::toVnDate((string)$e['ngay_hen_tai_kham']);
            }
            if ($followUpDate === '') {
                continue;
            }
            $docName = trim((string)($e['doctor_name'] ?? ($meta['doctor'] ?? '')));
            $docProf = self::resolveDoctorProfile($docName);
            $periodRaw = strtolower(trim((string)($meta['follow_up_period'] ?? 'morning')));
            $followUpPeriod = in_array($periodRaw, ['morning', 'afternoon', 'evening'], true) ? $periodRaw : 'morning';
            $followUpTime = trim((string)($meta['follow_up_time'] ?? ''));
            if ($followUpTime === '' && !empty($meta['follow_up_slot']) && preg_match('/^(\d{2}:\d{2})/', (string)$meta['follow_up_slot'], $sm)) {
                $followUpTime = $sm[1];
            }
            if ($followUpTime === '') {
                $followUpTime = AppointmentModel::findFirstAvailableSlot($docProf['name'], $followUpDate, $followUpPeriod);
            }
            $diag = trim((string)($e['ket_luan_chan_doan'] ?? ($meta['diagnosis'] ?? 'Theo dõi điều trị')));
            $created = AppointmentModel::create([
                'patient_id' => (int)$e['ma_benh_nhi_id'],
                'patient' => $e['ho_va_ten_cua_be'] ?? 'Bệnh nhi',
                'phone' => $e['so_dien_thoai_tra_cuu'] ?? '',
                'parent_name' => $e['ho_ten_nguoi_giam_ho'] ?? 'Phụ huynh',
                'doctor' => $docProf['name'],
                'doctors' => [$docProf['name']],
                'date' => $followUpDate,
                'time' => $followUpTime,
                'room' => $docProf['room'],
                'type' => 'Tại quầy',
                'channel_label' => 'Tại quầy',
                'booked_by_staff' => true,
                'appointment_type' => 'TAI_KHAM',
                'ma_luot_kham_truoc' => $curEmrId,
                'source' => 'STAFF',
                'reason' => 'Tái khám: ' . $diag,
                'skip_notification' => false,
                'skip_clinical_sync' => true,
            ]);
            if (!empty($created['id'])) {
                $meta['follow_up_appointment_id'] = $created['id'];
                $meta['follow_up_time'] = $followUpTime;
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr SET du_thao_kham_benh = ? WHERE ma_benh_an_id = ?",
                    [json_encode($meta, JSON_UNESCAPED_UNICODE), $curEmrId]
                );
            }
        }
    }

    /* =========================================================================
     * 10. LỊCH SỬ CHAT AI (lich_su_chat_ai)
     * ========================================================================= */

    public static function getAiChatHistory(string $sessionKey): array
    {
        $rows = Database::fetchAll("SELECT vai_tro_gui, noi_dung, thoi_gian FROM lich_su_chat_ai WHERE session_key = ? ORDER BY ma_chat_id ASC", [$sessionKey]);
        return array_map(fn($r) => [
            'role' => $r['vai_tro_gui'] === 'user' ? 'user' : 'bot',
            'message' => $r['noi_dung'],
            'time' => self::formatVnDateTime($r['thoi_gian']),
        ], $rows);
    }

    public static function appendAiChatMessage(string $sessionKey, string $role, string $content): void
    {
        Database::insert(
            "INSERT INTO lich_su_chat_ai (session_key, vai_tro_gui, noi_dung, thoi_gian) VALUES (?, ?, ?, ?)",
            [$sessionKey, $role === 'user' ? 'user' : 'assistant', $content, date('Y-m-d H:i:s')]
        );
    }

    public static function clearAiChatHistory(string $sessionKey): void
    {
        Database::execute("DELETE FROM lich_su_chat_ai WHERE session_key = ?", [$sessionKey]);
    }

    /* =========================================================================
     * 11. DASHBOARD BÁO CÁO QUẢN TRỊ (ADMIN DASHBOARD ANALYTICS 100% SQL)
     * ========================================================================= */

    public static function getDashboardReport(string $period = 'today', string $fromDate = '', string $toDate = ''): array
    {
        $todayStr = date('Y-m-d');
        if ($period === 'week') {
            $startStr = date('Y-m-d', strtotime('-6 days'));
            $endStr = $todayStr;
            $periodLabel = '7 ngày qua';
        } elseif ($period === 'month') {
            $startStr = date('Y-m-d', strtotime('-29 days'));
            $endStr = $todayStr;
            $periodLabel = '30 ngày qua';
        } elseif ($period === 'all') {
            $startStr = '2000-01-01';
            $endStr = '2099-12-31';
            $periodLabel = 'Toàn bộ dữ liệu SQL';
        } elseif ($period === 'custom' && $fromDate !== '' && $toDate !== '') {
            $t1 = strtotime($fromDate);
            $t2 = strtotime($toDate);
            if ($t1 !== false && $t2 !== false && $t2 >= $t1) {
                $startStr = date('Y-m-d', $t1);
                $endStr = date('Y-m-d', $t2);
                $periodLabel = date('d/m/Y', $t1) . ' - ' . date('d/m/Y', $t2);
            } else {
                $period = 'today';
                $startStr = $todayStr;
                $endStr = $todayStr;
                $periodLabel = 'Hôm nay';
            }
        } else {
            $period = 'today';
            $startStr = $todayStr;
            $endStr = $todayStr;
            $periodLabel = 'Hôm nay';
        }

        $allInvoices = InvoiceModel::all();
        $paidInvoices = [];
        $examRev = 0.0;
        $srvOnlyRev = 0.0;
        $supRev = 0.0;
        $drugRev = 0.0;
        $pendingRev = 0.0;
        $pendingInvCount = 0;

        $cashierSummary = ['paid_count' => 0, 'paid_total' => 0, 'vietqr_total' => 0, 'cash_total' => 0, 'pending_count' => 0, 'pending_total' => 0, 'cancel_pending_count' => 0, 'cancelled_count' => 0, 'refunded_count' => 0, 'refunded_total' => 0];
        $periodInvoiceSummary = ['total_count' => 0, 'paid_count' => 0, 'paid_total' => 0, 'vietqr_total' => 0, 'cash_total' => 0, 'pending_count' => 0, 'pending_total' => 0, 'refunded_count' => 0, 'refunded_total' => 0, 'cancelled_count' => 0];
        $doctorAgg = [];
        $dailyBuckets = [];
        $hourlyBuckets = [];
        $monthlyBuckets = [];

        foreach ($allInvoices as $inv) {
            $isoDate = substr((string)($inv['created_at_iso'] ?? date('Y-m-d')), 0, 10);
            $inRange = ($isoDate >= $startStr && $isoDate <= $endStr);
            $st = $inv['status'] ?? 'pending';
            $amt = (float)($inv['total'] ?? 0);
            $refund = (float)($inv['refund_amount'] ?? 0);

            if ($inRange) {
                $periodInvoiceSummary['total_count']++;
            }

            if ($st === 'paid') {
                $net = max(0, $amt - $refund);
                $cashierSummary['paid_count']++;
                $cashierSummary['paid_total'] += $net;
                $isVietQr = stripos((string)($inv['payment_method'] ?? ''), 'vietqr') !== false;
                if ($isVietQr) {
                    $cashierSummary['vietqr_total'] += $net;
                } else {
                    $cashierSummary['cash_total'] += $net;
                }
                if ($inRange) {
                    $periodInvoiceSummary['paid_count']++;
                    $periodInvoiceSummary['paid_total'] += $net;
                    if ($isVietQr) {
                        $periodInvoiceSummary['vietqr_total'] += $net;
                    } else {
                        $periodInvoiceSummary['cash_total'] += $net;
                    }

                    $paidInvoices[] = $inv;
                    $eR = (float)($inv['exam_fee'] ?? 0);
                    $sR = (float)($inv['service_only_fee'] ?? ($inv['service_fee'] ?? 0));
                    $spR = (float)($inv['supply_fee'] ?? 0);
                    $dR = (float)($inv['med_fee'] ?? 0);
                    $examRev += $eR;
                    $srvOnlyRev += $sR;
                    $supRev += $spR;
                    $drugRev += $dR;

                    $docName = $inv['doctor'] ?? 'Bác sĩ Nhi khoa';
                    if (!isset($doctorAgg[$docName])) {
                        $prof = self::resolveDoctorProfile($docName);
                        $doctorAgg[$docName] = ['id' => $prof['id'], 'name' => $prof['name'], 'room' => $prof['room'], 'cases' => 0, 'exam_rev' => 0, 'service_rev' => 0, 'drug_rev' => 0, 'total' => 0];
                    }
                    $doctorAgg[$docName]['cases']++;
                    $doctorAgg[$docName]['exam_rev'] += $eR;
                    $doctorAgg[$docName]['service_rev'] += ($sR + $spR);
                    $doctorAgg[$docName]['drug_rev'] += $dR;
                    $doctorAgg[$docName]['total'] += $net;

                    $lbl = date('d/m', strtotime($isoDate));
                    if (!isset($dailyBuckets[$isoDate])) {
                        $dailyBuckets[$isoDate] = ['key' => $isoDate, 'label' => $lbl, 'value' => 0, 'count' => 0];
                    }
                    $dailyBuckets[$isoDate]['value'] += $net;
                    $dailyBuckets[$isoDate]['count']++;

                    $ymKey = substr($isoDate, 0, 7);
                    if (!isset($monthlyBuckets[$ymKey])) {
                        $monthlyBuckets[$ymKey] = ['value' => 0, 'count' => 0];
                    }
                    $monthlyBuckets[$ymKey]['value'] += $net;
                    $monthlyBuckets[$ymKey]['count']++;

                    $hourNum = 9;
                    if (preg_match('/\b(\d{2}):\d{2}/', (string)($inv['paid_at'] ?: ($inv['date'] ?? '')), $hm)) {
                        $hourNum = (int)$hm[1];
                    }
                    $hourNum = max(8, min(20, $hourNum));
                    $hKey = sprintf('%02d', $hourNum);
                    if (!isset($hourlyBuckets[$hKey])) {
                        $hourlyBuckets[$hKey] = ['value' => 0, 'count' => 0];
                    }
                    $hourlyBuckets[$hKey]['value'] += $net;
                    $hourlyBuckets[$hKey]['count']++;
                }
            } elseif ($st === 'pending') {
                if ($inRange) {
                    $pendingRev += $amt;
                    $pendingInvCount++;
                    $periodInvoiceSummary['pending_count']++;
                    $periodInvoiceSummary['pending_total'] += $amt;
                }
                $cashierSummary['pending_count']++;
                $cashierSummary['pending_total'] += $amt;
            } elseif ($st === 'refunded') {
                $cashierSummary['refunded_count']++;
                $cashierSummary['refunded_total'] += ($refund ?: $amt);
                if ($inRange) {
                    $periodInvoiceSummary['refunded_count']++;
                    $periodInvoiceSummary['refunded_total'] += ($refund ?: $amt);
                }
            } else {
                $cashierSummary['cancelled_count']++;
                if ($inRange) {
                    $periodInvoiceSummary['cancelled_count']++;
                }
            }
        }

        // Thống kê dịch vụ, vật tư & thuốc từ DB thực tế
        $srvUsageRows = Database::fetchAll(
            "SELECT d.ten_dich_vu_ky_thuat AS name, COUNT(*) AS cnt, COALESCE(SUM(c.thanh_tien_dich_vu),0) AS rev
             FROM chi_dinh_dich_vu c JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id=c.ma_dich_vu_id
             WHERE c.trang_thai_thuc_hien != 'DA_HUY' GROUP BY c.ma_dich_vu_id ORDER BY cnt DESC"
        );
        $servicesUsage = array_map(fn($r) => ['name' => $r['name'], 'count' => (int)$r['cnt'], 'revenue' => (float)$r['rev']], $srvUsageRows);

        $supUsageRows = Database::fetchAll(
            "SELECT v.ten_vat_tu AS name, v.don_vi_tinh AS unit, COUNT(DISTINCT c.ma_benh_an_id) AS cases, COALESCE(SUM(c.so_luong),0) AS qty, COALESCE(SUM(c.thanh_tien),0) AS rev
             FROM chi_tiet_vat_tu_emr c JOIN vat_tu_y_te v ON v.ma_vat_tu_id=c.ma_vat_tu_id
             GROUP BY c.ma_vat_tu_id ORDER BY qty DESC"
        );
        $suppliesUsage = array_map(fn($r) => ['name' => $r['name'], 'unit' => $r['unit'], 'cases' => (int)$r['cases'], 'qty' => (int)$r['qty'], 'revenue' => (float)$r['rev']], $supUsageRows);

        $medUsageRows = Database::fetchAll(
            "SELECT t.ma_thuoc_id AS id, t.ma_dinh_danh_thuoc AS code, t.ten_biet_duoc_thuong_mai AS name, t.don_vi_tinh AS unit,
                    COUNT(DISTINCT c.ma_don_thuoc_id) AS cases, COALESCE(SUM(c.so_luong_cap_phat),0) AS qty, COALESCE(SUM(c.thanh_tien_dong_thuoc),0) AS rev
             FROM chi_tiet_don_thuoc c JOIN danh_muc_thuoc t ON t.ma_thuoc_id=c.ma_thuoc_id
             WHERE c.duoc_chon_mua = 1 GROUP BY t.ma_thuoc_id ORDER BY qty DESC"
        );
        $medsUsage = array_map(fn($r) => ['id' => (int)$r['id'], 'code' => $r['code'], 'name' => $r['name'], 'unit' => $r['unit'], 'cases' => (int)$r['cases'], 'qty' => (int)$r['qty'], 'revenue' => (float)$r['rev']], $medUsageRows);

        $todayQueue = self::getAppointments();
        $queueCounts = ['waiting' => 0, 'in_progress' => 0, 'waiting_results' => 0, 'ready_results' => 0, 'completed' => 0];
        foreach ($todayQueue as $q) {
            $k = $q['status'] ?? 'waiting';
            if (isset($queueCounts[$k])) $queueCounts[$k]++;
        }

        $doctorRecords = [];
        $emrDone = Database::fetchAll(
            "SELECT e.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id=e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id=e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id=bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id=e.ma_buong_kham_id
             WHERE e.la_du_thao_nhap = 0 ORDER BY e.ma_benh_an_id DESC LIMIT 20"
        );
        foreach ($emrDone as $er) {
            $rec = self::getExaminationRecord((int)$er['ma_benh_nhi_id']) ?? [];
            $doctorRecords[] = [
                'patient_id' => (int)$er['ma_benh_nhi_id'],
                'patient_name' => $er['ho_va_ten_cua_be'],
                'phone' => $er['so_dien_thoai_tra_cuu'],
                'doctor_name' => $er['doctor_name'],
                'room_code' => $er['ma_dinh_danh_buong'],
                'diagnosis' => $er['ket_luan_chan_doan'],
                'services' => array_map('strval', (array)($rec['services'] ?? [])),
                'supplies' => [],
                'medications' => (array)($rec['medications'] ?? []),
                'follow_up' => $er['ngay_hen_tai_kham'] ? self::toVnDate($er['ngay_hen_tai_kham']) : 'Không hẹn',
                'advice' => $er['loi_dan_do_bac_si'] ?? '',
                'finished_at' => self::formatVnDateTime($er['thoi_diem_kham']),
                'invoice_status_text' => 'Đã lưu EMR SQL',
            ];
        }

        $appts = AppointmentModel::all();
        $onlineList = [];
        $offlineList = [];
        $cancelList = [];
        $noshowList = [];
        foreach ($appts as $a) {
            $st = (string)($a['status'] ?? '');
            $wfSt = (string)($a['workflow_status'] ?? '');
            if ($st === 'cancelled' || $wfSt === 'da_huy') {
                $cancelList[] = $a;
            } elseif ($st === 'no_show' || $wfSt === 'khach_vang_mat') {
                $noshowList[] = $a;
            } elseif (($a['booking_channel'] ?? '') === 'online' || in_array((string)($a['source'] ?? ''), ['ONLINE', 'KIDBOT_AI'], true)) {
                $onlineList[] = $a;
            } else {
                $offlineList[] = $a;
            }
        }
        $totAppt = max(1, count($appts));

        $allQueue = QueueModel::all();
        $staffQSum = ['waiting' => 0, 'in_progress' => 0, 'done' => 0, 'cancelled' => 0];
        foreach ($allQueue as $qr) {
            if ($qr['status'] === 'in-progress') $staffQSum['in_progress']++;
            elseif (isset($staffQSum[$qr['status']])) $staffQSum[$qr['status']]++;
        }

        $allDisp = DispensingModel::all();
        $dispSum = ['waiting_payment' => 0, 'pending' => 0, 'dispensed' => 0, 'cancelled' => 0];
        foreach ($allDisp as $dp) {
            if (isset($dispSum[$dp['status']])) $dispSum[$dp['status']]++;
        }

        $periodIsToday = ($period === 'today') || ($startStr === $todayStr && $endStr === $todayStr);

        // Xây dựng cấu trúc Ca làm việc + Khoảng nghỉ động từ cau_hinh_ca_kham
        $shiftCfg = WorkflowStore::getShiftConfig();
        $slotMinutes = max(30, min(120, (int)($shiftCfg['slot_minutes'] ?? 60)));
        $rawShifts = array_values((array)($shiftCfg['shifts'] ?? []));
        usort($rawShifts, static fn($a, $b) => ((int)($a['start_min'] ?? 0)) <=> ((int)($b['start_min'] ?? 0)));

        $buildSlotList = static function (int $sMin, int $eMin, int $step): array {
            $list = [];
            for ($m = $sMin; $m < $eMin; $m += $step) {
                $mEnd = min($eMin, $m + $step);
                $sH = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
                $eH = sprintf('%02d:%02d', intdiv($mEnd, 60), $mEnd % 60);
                $list[] = [
                    'key' => $sH,
                    'label' => sprintf('%02dh–%02dh', intdiv($m, 60), intdiv($mEnd, 60)),
                    'full_label' => $sH . ' – ' . $eH,
                    'start_min' => $m,
                    'end_min' => $mEnd,
                ];
            }
            return $list;
        };

        $shiftTemplateBlocks = [];
        $prevEndMin = null;
        foreach ($rawShifts as $sh) {
            $sMin = (int)($sh['start_min'] ?? 480);
            $eMin = (int)($sh['end_min'] ?? 660);
            if ($prevEndMin !== null && $sMin > $prevEndMin) {
                $bStartStr = sprintf('%02d:%02d', intdiv($prevEndMin, 60), $prevEndMin % 60);
                $bEndStr = sprintf('%02d:%02d', intdiv($sMin, 60), $sMin % 60);
                $bLabelShort = 'Nghỉ ' . intdiv($prevEndMin, 60) . '–' . intdiv($sMin, 60) . 'h';
                $bTitle = ($prevEndMin <= 720 && $sMin >= 780) ? 'Nghỉ trưa' : 'Nghỉ giữa ca';
                $shiftTemplateBlocks[] = [
                    'key' => 'break_' . $prevEndMin . '_' . $sMin,
                    'label' => $bLabelShort,
                    'full_label' => $bTitle . ' (' . $bStartStr . ' – ' . $bEndStr . ')',
                    'is_break' => true,
                    'is_extra' => false,
                    'start_min' => $prevEndMin,
                    'end_min' => $sMin,
                    'slots' => $buildSlotList($prevEndMin, $sMin, $slotMinutes),
                ];
            }
            $sStr = (string)($sh['start_str'] ?? sprintf('%02d:%02d', intdiv($sMin, 60), $sMin % 60));
            $eStr = (string)($sh['end_str'] ?? sprintf('%02d:%02d', intdiv($eMin, 60), $eMin % 60));
            $shiftTemplateBlocks[] = [
                'key' => (string)($sh['key'] ?? ('shift_' . $sMin)),
                'label' => (string)($sh['label'] ?? 'Ca khám') . ' (' . intdiv($sMin, 60) . '–' . intdiv($eMin, 60) . 'h)',
                'full_label' => (string)($sh['label'] ?? 'Ca khám') . ' (' . $sStr . ' – ' . $eStr . ')',
                'is_break' => false,
                'is_extra' => false,
                'start_min' => $sMin,
                'end_min' => $eMin,
                'slots' => $buildSlotList($sMin, $eMin, $slotMinutes),
            ];
            $prevEndMin = $eMin;
        }
        $firstShiftStart = !empty($rawShifts) ? (int)$rawShifts[0]['start_min'] : 480;
        $lastShiftEnd = !empty($rawShifts) ? (int)$rawShifts[count($rawShifts) - 1]['end_min'] : 1200;
        $earlyBlockDef = [
            'key' => 'early_hours',
            'label' => 'Ngoài giờ (<' . intdiv($firstShiftStart, 60) . 'h)',
            'full_label' => 'Ngoài giờ trước ' . sprintf('%02d:%02d', intdiv($firstShiftStart, 60), $firstShiftStart % 60),
            'is_break' => true,
            'is_extra' => true,
            'start_min' => 0,
            'end_min' => $firstShiftStart,
            'slots' => $buildSlotList(0, $firstShiftStart, 60),
        ];
        $afterBlockDef = [
            'key' => 'after_hours',
            'label' => 'Ngoài giờ (>' . intdiv($lastShiftEnd, 60) . 'h)',
            'full_label' => 'Ngoài giờ sau ' . sprintf('%02d:%02d', intdiv($lastShiftEnd, 60), $lastShiftEnd % 60),
            'is_break' => true,
            'is_extra' => true,
            'start_min' => $lastShiftEnd,
            'end_min' => 1440,
            'slots' => $buildSlotList($lastShiftEnd, 1440, 60),
        ];

        // Tổng hợp chi tiết hóa đơn đã thanh toán theo Ngày -> Ca/Nghỉ -> Khung giờ (dữ liệu phục vụ Zoom đa tầng)
        $drillDayMap = [];
        foreach ($paidInvoices as $inv) {
            $isoDate = substr((string)($inv['created_at_iso'] ?? $todayStr), 0, 10);
            $net = max(0.0, (float)($inv['total'] ?? 0) - (float)($inv['refund_amount'] ?? 0));
            $minOfDay = 9 * 60;
            if (preg_match('/\b(\d{2}):(\d{2})/', (string)($inv['paid_at'] ?: ($inv['date'] ?? '')), $hmMatch)) {
                $minOfDay = ((int)$hmMatch[1]) * 60 + ((int)$hmMatch[2]);
            }
            $matchedBlock = null;
            foreach ($shiftTemplateBlocks as $blk) {
                if ($minOfDay >= $blk['start_min'] && $minOfDay < $blk['end_min']) {
                    $matchedBlock = $blk;
                    break;
                }
            }
            if ($matchedBlock === null) {
                $matchedBlock = ($minOfDay < $firstShiftStart) ? $earlyBlockDef : $afterBlockDef;
            }
            $matchedSlotKey = $matchedBlock['slots'][0]['key'] ?? sprintf('%02d:00', intdiv($minOfDay, 60));
            foreach ($matchedBlock['slots'] as $sl) {
                if ($minOfDay >= $sl['start_min'] && $minOfDay < $sl['end_min']) {
                    $matchedSlotKey = $sl['key'];
                    break;
                }
            }
            if (!isset($drillDayMap[$isoDate])) {
                $drillDayMap[$isoDate] = ['value' => 0.0, 'count' => 0, 'blocks' => []];
            }
            $drillDayMap[$isoDate]['value'] += $net;
            $drillDayMap[$isoDate]['count']++;
            $bk = $matchedBlock['key'];
            if (!isset($drillDayMap[$isoDate]['blocks'][$bk])) {
                $drillDayMap[$isoDate]['blocks'][$bk] = ['value' => 0.0, 'count' => 0, 'slots' => []];
            }
            $drillDayMap[$isoDate]['blocks'][$bk]['value'] += $net;
            $drillDayMap[$isoDate]['blocks'][$bk]['count']++;
            if (!isset($drillDayMap[$isoDate]['blocks'][$bk]['slots'][$matchedSlotKey])) {
                $drillDayMap[$isoDate]['blocks'][$bk]['slots'][$matchedSlotKey] = ['value' => 0.0, 'count' => 0];
            }
            $drillDayMap[$isoDate]['blocks'][$bk]['slots'][$matchedSlotKey]['value'] += $net;
            $drillDayMap[$isoDate]['blocks'][$bk]['slots'][$matchedSlotKey]['count']++;
        }

        // Xây dựng danh sách cột khởi đầu theo kỳ lọc & gói JSON chart_drilldown
        $diffDays = 999;
        if ($period !== 'all') {
            $ts1 = strtotime($startStr);
            $ts2 = strtotime($endStr);
            if ($ts1 !== false && $ts2 !== false && $ts2 >= $ts1) {
                $diffDays = (int)floor(($ts2 - $ts1) / 86400) + 1;
            }
        }
        $initialLevel = $periodIsToday ? 'day_shifts' : (($period !== 'all' && $diffDays <= 31) ? 'days_range' : 'months');

        $continuousBuckets = [];
        $monthsDrillList = [];
        $chartSubtitle = 'Biến động doanh thu liên tục';

        // Luôn dựng danh sách các tháng nếu initialLevel = months
        $yrCur = (int)date('Y');
        $minYm = $yrCur . '-01';
        $maxYm = $yrCur . '-12';
        if (!empty($monthlyBuckets)) {
            $ymKeys = array_keys($monthlyBuckets);
            sort($ymKeys);
            if ($ymKeys[0] < $minYm) $minYm = $ymKeys[0];
            if ($ymKeys[count($ymKeys) - 1] > $maxYm) $maxYm = $ymKeys[count($ymKeys) - 1];
        }
        if ($period === 'custom' && $startStr > '2000-01-01') {
            $minYm = substr($startStr, 0, 7);
            $maxYm = substr($endStr, 0, 7);
        }
        $curTs = strtotime($minYm . '-01');
        $endMonthTs = strtotime($maxYm . '-01');
        while ($curTs !== false && $endMonthTs !== false && $curTs <= $endMonthTs) {
            $ymKey = date('Y-m', $curTs);
            $b = $monthlyBuckets[$ymKey] ?? ['value' => 0, 'count' => 0];
            $monthsDrillList[] = [
                'key' => $ymKey,
                'label' => 'T' . (int)date('m', $curTs),
                'short_label' => 'T' . date('m/y', $curTs),
                'full_label' => 'Tháng ' . date('m/Y', $curTs),
                'days_in_month' => (int)date('t', $curTs),
                'value' => (float)$b['value'],
                'count' => (int)$b['count'],
            ];
            $curTs = strtotime('+1 month', $curTs);
        }

        if ($initialLevel === 'day_shifts') {
            $chartSubtitle = 'Doanh thu theo Ca làm việc & Thời gian nghỉ (' . date('d/m/Y') . ') · Lăn chuột lên vào Ca để xem từng giờ';
            $dayData = $drillDayMap[$todayStr] ?? ['blocks' => []];
            $blocksToShow = $shiftTemplateBlocks;
            if (!empty($dayData['blocks']['early_hours']['count'])) {
                array_unshift($blocksToShow, $earlyBlockDef);
            }
            if (!empty($dayData['blocks']['after_hours']['count'])) {
                $blocksToShow[] = $afterBlockDef;
            }
            foreach ($blocksToShow as $blk) {
                $bd = $dayData['blocks'][$blk['key']] ?? ['value' => 0, 'count' => 0];
                $continuousBuckets[] = [
                    'key' => $blk['key'],
                    'label' => $blk['label'],
                    'short_label' => $blk['label'],
                    'full_label' => $blk['full_label'],
                    'is_break' => !empty($blk['is_break']),
                    'value' => (float)$bd['value'],
                    'count' => (int)$bd['count'],
                ];
            }
        } elseif ($initialLevel === 'days_range') {
            $chartSubtitle = ($diffDays <= 7 ? 'Doanh thu liên tục 7 ngày' : 'Doanh thu liên tục từng ngày')
                . ' (' . date('d/m', strtotime($startStr)) . ' – ' . date('d/m', strtotime($endStr)) . ') · Lăn lên vào Ngày để xem các Ca';
            $idxDay = 0;
            for ($ts = strtotime($startStr); $ts <= strtotime($endStr); $ts += 86400) {
                $dIso = date('Y-m-d', $ts);
                $b = $dailyBuckets[$dIso] ?? ['value' => 0, 'count' => 0];
                $showTick = ($diffDays <= 10) || ($idxDay === 0) || ($idxDay === $diffDays - 1) || ($idxDay % 5 === 0);
                $continuousBuckets[] = [
                    'key' => $dIso,
                    'label' => $showTick ? date('d/m', $ts) : '',
                    'short_label' => date('d/m', $ts),
                    'full_label' => date('d/m/Y', $ts),
                    'is_break' => false,
                    'value' => (float)$b['value'],
                    'count' => (int)$b['count'],
                ];
                $idxDay++;
            }
        } else {
            $chartSubtitle = 'Doanh thu 12 tháng (' . substr($minYm, 5, 2) . '/' . substr($minYm, 0, 4) . ' – ' . substr($maxYm, 5, 2) . '/' . substr($maxYm, 0, 4) . ') · Lăn lên vào Tháng để xem 30 ngày';
            $continuousBuckets = $monthsDrillList;
        }

        $chartMaxVal = 0.0;
        $chartTotalVal = 0.0;
        $chartPeakLabel = '—';
        foreach ($continuousBuckets as $cb) {
            $chartTotalVal += (float)$cb['value'];
            if ((float)$cb['value'] > $chartMaxVal) {
                $chartMaxVal = (float)$cb['value'];
                $chartPeakLabel = (string)$cb['full_label'];
            }
        }
        $chartCount = max(1, count($continuousBuckets));
        $continuousChart = [
            'mode' => $initialLevel,
            'subtitle' => $chartSubtitle,
            'buckets' => $continuousBuckets,
            'max_value' => $chartMaxVal > 0 ? $chartMaxVal : 100000.0,
            'avg_value' => $chartTotalVal / $chartCount,
            'peak_label' => $chartMaxVal > 0 ? $chartPeakLabel : 'Chưa có phát sinh',
            'peak_value' => $chartMaxVal,
            'total_value' => $chartTotalVal,
        ];
        $chartDrilldown = [
            'initial_level' => $initialLevel,
            'period_label' => $periodLabel,
            'today_iso' => $todayStr,
            'range_start' => $startStr,
            'range_end' => $endStr,
            'months' => $monthsDrillList,
            'shift_blocks' => $shiftTemplateBlocks,
            'early_block' => $earlyBlockDef,
            'after_block' => $afterBlockDef,
            'day_map' => $drillDayMap,
        ];

        // Thống kê Lượt khám & Lượt hủy theo kỳ:
        // - Hôm nay: gồm Chờ khám / Đang khám / Hoàn tất / Đã hủy
        // - 7 ngày / 30 ngày / Tất cả / Tùy chọn: CHỈ gồm Đã khám hoàn tất & Đã hủy
        $apptStats = [
            'is_today' => $periodIsToday,
            'total' => 0,
            'waiting' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];
        foreach ($appts as $a) {
            $aDate = (string)($a['date_iso'] ?? '');
            if ($period !== 'all' && ($aDate < $startStr || $aDate > $endStr)) {
                continue;
            }
            $wfSt = strtolower((string)($a['workflow_status'] ?? ''));
            if (in_array($wfSt, ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
                $apptStats['cancelled']++;
                $apptStats['total']++;
            } elseif (in_array($wfSt, ['cho_thanh_toan', 'da_thanh_toan'], true)) {
                $apptStats['completed']++;
                $apptStats['total']++;
            } elseif ($periodIsToday) {
                if (in_array($wfSt, ['da_dat_lich', 'chua_den', 'cho_kham'], true)) {
                    $apptStats['waiting']++;
                    $apptStats['total']++;
                } elseif ($wfSt === 'dang_kham') {
                    $apptStats['in_progress']++;
                    $apptStats['total']++;
                }
            }
        }

        // Thống kê số bệnh nhân đã khám hoàn tất & Top 5 dịch vụ trong kỳ lọc
        if ($period === 'all') {
            $patExamRow = Database::fetchOne(
                "SELECT COUNT(DISTINCT ma_benh_nhi_id) AS bn_cnt, COUNT(*) AS emr_cnt
                 FROM benh_an_dien_tu_emr WHERE la_du_thao_nhap = 0 AND trang_thai_ca = 'HOAN_TAT'"
            ) ?: ['bn_cnt' => 0, 'emr_cnt' => 0];
            $topSrvPeriodRows = Database::fetchAll(
                "SELECT d.ten_dich_vu_ky_thuat AS name, d.nhom_dich_vu AS category, COUNT(c.ma_chi_dinh_id) AS use_count, COALESCE(SUM(c.thanh_tien_dich_vu), 0) AS total_rev
                 FROM chi_dinh_dich_vu c
                 JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                 JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = c.ma_benh_an_id
                 WHERE c.trang_thai_thuc_hien <> 'DA_HUY' AND e.la_du_thao_nhap = 0
                 GROUP BY d.ma_dich_vu_id, d.ten_dich_vu_ky_thuat, d.nhom_dich_vu
                 ORDER BY use_count DESC, total_rev DESC LIMIT 5"
            );
        } else {
            $patExamRow = Database::fetchOne(
                "SELECT COUNT(DISTINCT ma_benh_nhi_id) AS bn_cnt, COUNT(*) AS emr_cnt
                 FROM benh_an_dien_tu_emr
                 WHERE la_du_thao_nhap = 0 AND trang_thai_ca = 'HOAN_TAT' AND DATE(thoi_diem_kham) BETWEEN ? AND ?",
                [$startStr, $endStr]
            ) ?: ['bn_cnt' => 0, 'emr_cnt' => 0];
            $topSrvPeriodRows = Database::fetchAll(
                "SELECT d.ten_dich_vu_ky_thuat AS name, d.nhom_dich_vu AS category, COUNT(c.ma_chi_dinh_id) AS use_count, COALESCE(SUM(c.thanh_tien_dich_vu), 0) AS total_rev
                 FROM chi_dinh_dich_vu c
                 JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                 JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = c.ma_benh_an_id
                 WHERE c.trang_thai_thuc_hien <> 'DA_HUY' AND e.la_du_thao_nhap = 0 AND DATE(e.thoi_diem_kham) BETWEEN ? AND ?
                 GROUP BY d.ma_dich_vu_id, d.ten_dich_vu_ky_thuat, d.nhom_dich_vu
                 ORDER BY use_count DESC, total_rev DESC LIMIT 5",
                [$startStr, $endStr]
            );
        }
        $topSrvTotalRev = max(1.0, array_sum(array_map(fn($r) => (float)($r['total_rev'] ?? 0), $topSrvPeriodRows)));
        $topSrvTotalCnt = max(1, array_sum(array_map(fn($r) => (int)($r['use_count'] ?? 0), $topSrvPeriodRows)));
        $topServicesPeriod = array_map(static function (array $r) use ($topSrvTotalRev, $topSrvTotalCnt): array {
            $rev = (float)($r['total_rev'] ?? 0);
            $cnt = (int)($r['use_count'] ?? 0);
            return [
                'name' => (string)$r['name'],
                'category' => (string)$r['category'],
                'use_count' => $cnt,
                'total_rev' => $rev,
                'pct_rev' => round(($rev / $topSrvTotalRev) * 100, 1),
                'pct_cnt' => round(($cnt / $topSrvTotalCnt) * 100, 1),
            ];
        }, $topSrvPeriodRows);

        if (empty($dailyBuckets)) {
            $dailyBuckets[$todayStr] = ['key' => $todayStr, 'label' => date('d/m'), 'value' => 0, 'count' => 0];
        }
        ksort($dailyBuckets);

        $pendRefunds = self::getPendingRefundBadgeCount();

        return [
            'period' => $period,
            'period_is_today' => $periodIsToday,
            'period_label' => $periodLabel,
            'from_date' => $startStr === '2000-01-01' ? date('Y-m-d') : $startStr,
            'to_date' => $endStr === '2099-12-31' ? date('Y-m-d') : $endStr,
            'total_revenue' => $periodInvoiceSummary['paid_total'],
            'exam_revenue' => $examRev,
            'exam_count' => count($paidInvoices),
            'patients_examined_count' => (int)($patExamRow['bn_cnt'] ?? 0),
            'examined_visits_count' => (int)($patExamRow['emr_cnt'] ?? 0),
            'service_only_revenue' => $srvOnlyRev,
            'supply_revenue' => $supRev,
            'service_revenue' => $srvOnlyRev + $supRev,
            'drug_revenue' => $drugRev,
            'prev_total_revenue' => 0,
            'revenue_growth_pct' => 0,
            'visits_growth_pct' => 0,
            'pending_revenue' => $pendingRev,
            'pending_invoice_count' => $pendingInvCount,
            'total_visits' => count($paidInvoices),
            'inv_cancelled_count' => $periodInvoiceSummary['cancelled_count'],
            'period_invoice_summary' => $periodInvoiceSummary,
            'appointment_period_stats' => $apptStats,
            'continuous_chart' => $continuousChart,
            'chart_drilldown' => $chartDrilldown,
            'top_services_period' => $topServicesPeriod,
            'daily_chart' => array_values($dailyBuckets),
            'services_usage' => $servicesUsage,
            'supplies_usage' => $suppliesUsage,
            'medications_usage' => $medsUsage,
            'doctor_stats' => array_values($doctorAgg),
            'invoices' => $paidInvoices,
            'today_queue' => $todayQueue,
            'queue_counts' => $queueCounts,
            'doctor_records' => $doctorRecords,
            'staff_operations' => [
                'invoices' => $allInvoices,
                'cashier_summary' => $cashierSummary,
                'dispensing' => $allDisp,
                'dispensing_summary' => $dispSum,
                'queue' => $allQueue,
                'queue_summary' => $staffQSum,
                'disposal_count' => count(self::getDisposalLogs()),
            ],
            'online_count' => count($onlineList),
            'offline_count' => count($offlineList),
            'cancel_count' => count($cancelList),
            'noshow_count' => count($noshowList),
            'online_pct' => round((count($onlineList) / $totAppt) * 100),
            'offline_pct' => round((count($offlineList) / $totAppt) * 100),
            'cancel_pct' => round((count($cancelList) / $totAppt) * 100, 1),
            'noshow_pct' => round((count($noshowList) / $totAppt) * 100, 1),
            'channel_lists' => ['online' => $onlineList, 'offline' => $offlineList, 'cancel' => $cancelList, 'noshow' => $noshowList],
            'med_summary' => self::getMedicationSummary(),
            'action_counts' => [
                'pending_refunds' => $pendRefunds,
                'total_pending' => $pendRefunds,
            ],
        ];
    }

    /* =========================================================================
     * 12. LEGACY / HOME COMPATIBILITY HELPERS
     * ========================================================================= */

    public static function getDoctors(): array { return DoctorModel::all(); }
    public static function getPatients(): array { return PatientModel::all(); }
    public static function getInvoices(): array { return InvoiceModel::all(); }
    public static function getNotifications(): array { return NotificationModel::all(getActiveCustomerPhone()); }
    public static function getParentInfo(): array { return ProfileModel::customer(); }
    public static function getChildren(): array { return PatientModel::childrenOf(getActiveCustomerPhone()); }
    public static function getRoomStatus(): array { return RoomModel::all(); }
    public static function getQueueList(array $filter = []): array { return QueueModel::all($filter); }
    public static function getBillingList(array $filter = []): array { return InvoiceModel::all($filter); }
    public static function getDispensingList(array $filter = []): array { return DispensingModel::all($filter); }
    public static function getRecentCheckins(int $limit = 5): array { return array_slice(array_reverse(QueueModel::all()), 0, $limit); }
    public static function searchPatientByPhone(string $phone): array { return PatientModel::searchByPhone($phone); }

    public static function getDashboardStats(): array
    {
        return [
            'today_appointments' => count(AppointmentModel::all(['date' => date('d/m/Y')])),
            'waiting_queue' => count(QueueModel::all(['status' => 'waiting'])),
            'completed_today' => count(QueueModel::all(['status' => 'done'])),
            'total_doctors' => count(DoctorModel::all()),
            'total_patients' => count(PatientModel::all()),
            'low_stock_meds' => count(MedicationModel::lowStockList()),
            'pending_invoices' => count(InvoiceModel::all(['status' => 'pending'])),
        ];
    }

    public static function getTimeSlots($doctorId = 1, $date = 'today'): array
    {
        $doc = DoctorModel::find($doctorId);
        $vnDate = ($date === 'today') ? date('d/m/Y') : self::toVnDate($date, date('d/m/Y'));
        $slotMinutes = max(5, min(60, (int)(self::getSettings()['slot_minutes'] ?? 15)));
        $slots = [];
        for ($t = strtotime('08:00'); $t < strtotime('17:30'); $t += ($slotMinutes * 60)) {
            $slot = date('H:i', $t);
            $slots[] = ['time' => $slot, 'available' => !$doc || !AppointmentModel::isSlotTaken($doc['name'], $vnDate, $slot)];
        }
        return $slots;
    }

    public static function getAuditLogs(): array { return self::getPermissionLogs(); }
    public static function getAccounts(): array { return self::getStaff(true); }
    public static function getRecentDoctors(): array { return array_slice(DoctorModel::all(), 0, 3); }
    public static function getUpcomingAppointments(int $limit = 3): array
    {
        return array_slice(array_values(array_filter(AppointmentModel::byPhone(getActiveCustomerPhone()), fn($a) => !in_array($a['status'], ['cancelled', 'completed'], true))), 0, $limit);
    }
    public static function getUnreadNotifications(int $limit = 3): array { return array_slice(NotificationModel::unread(getActiveCustomerPhone()), 0, $limit); }
    public static function getCustomerStats(): array
    {
        $phone = getActiveCustomerPhone();
        $appts = AppointmentModel::byPhone($phone);
        $invs = InvoiceModel::byPhone($phone);
        return [
            'children_count' => count(PatientModel::childrenOf($phone)),
            'upcoming_appointments' => count(array_filter($appts, fn($a) => !in_array($a['status'], ['cancelled', 'completed'], true))),
            'pending_invoices' => count(array_filter($invs, fn($i) => $i['status'] === 'pending')),
            'unread_notifications' => count(NotificationModel::unread($phone)),
        ];
    }
}
