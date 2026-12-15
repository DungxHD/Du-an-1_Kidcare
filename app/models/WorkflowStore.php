<?php
/**
 * WorkflowStore - Kho lưu trữ mở rộng & động cơ nghiệp vụ hợp nhất TV1 + TV2 trên SQL (`cau_hinh_he_thong`).
 * Không làm vỡ schema cũ, tương thích 100% MySQL PDO & SQLite fallback.
 */
class WorkflowStore
{
    private static array $cache = [];
    private static bool $userDobChecked = false;

    public static function ensureUserDobColumn(): void
    {
        if (self::$userDobChecked) {
            return;
        }
        self::$userDobChecked = true;
        try {
            $hasCol = (int)Database::fetchValue(
                "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nguoi_dung' AND COLUMN_NAME = 'ngay_sinh'",
                [],
                0
            );
            if ($hasCol === 0) {
                Database::execute("ALTER TABLE nguoi_dung ADD COLUMN ngay_sinh DATE NULL AFTER gioi_tinh");
            }
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] ensureUserDobColumn: ' . $e->getMessage());
        }
    }

    public static function ensureTimezone(): void
    {
        if (date_default_timezone_get() !== 'Asia/Ho_Chi_Minh') {
            date_default_timezone_set('Asia/Ho_Chi_Minh');
        }
    }

    public static function getMeta(string $key, array $default = []): array
    {
        self::ensureTimezone();
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        try {
            $raw = Database::fetchValue(
                "SELECT gia_tri FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ?",
                [$key]
            );
            if ($raw !== null && $raw !== '') {
                $decoded = json_decode((string)$raw, true);
                if (is_array($decoded)) {
                    self::$cache[$key] = $decoded;
                    return $decoded;
                }
            }
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] getMeta failed: ' . $e->getMessage());
        }
        return $default;
    }

    public static function setMeta(string $key, array $data): void
    {
        self::ensureTimezone();
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }
        self::$cache[$key] = $data;
        try {
            $exists = (int)Database::fetchValue(
                "SELECT COUNT(*) FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ?",
                [$key]
            );
            if ($exists > 0) {
                Database::execute(
                    "UPDATE cau_hinh_he_thong SET gia_tri = ? WHERE khoa_cau_hinh = ?",
                    [$json, $key]
                );
            } else {
                Database::insert(
                    "INSERT INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES (?, ?)",
                    [$key, $json]
                );
            }
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] setMeta failed: ' . $e->getMessage());
        }
    }

    public static function patchMeta(string $key, array $patch): array
    {
        $current = self::getMeta($key, []);
        $merged = array_merge($current, $patch);
        self::setMeta($key, $merged);
        return $merged;
    }

    public static function deleteMeta(string $key): void
    {
        unset(self::$cache[$key]);
        try {
            Database::execute("DELETE FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ?", [$key]);
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] deleteMeta failed: ' . $e->getMessage());
        }
    }

    public static function getMetaByPrefix(string $prefix): array
    {
        self::ensureTimezone();
        $result = [];
        try {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix);
            $rows = Database::fetchAll(
                "SELECT khoa_cau_hinh, gia_tri FROM cau_hinh_he_thong WHERE khoa_cau_hinh LIKE ? ESCAPE '\\'",
                [$escaped . '%']
            );
            $prefixLen = strlen($prefix);
            foreach ($rows as $row) {
                $k = (string)($row['khoa_cau_hinh'] ?? '');
                if (!str_starts_with($k, $prefix)) {
                    continue;
                }
                $decoded = json_decode((string)($row['gia_tri'] ?? ''), true);
                if (!is_array($decoded)) {
                    $decoded = [];
                }
                self::$cache[$k] = $decoded;
                $suffix = substr($k, $prefixLen);
                $result[$suffix] = $decoded;
            }
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] getMetaByPrefix failed: ' . $e->getMessage());
        }
        return $result;
    }

    public static function invalidateCache(?string $prefix = null): void
    {
        if ($prefix === null) {
            self::$cache = [];
            return;
        }
        foreach (array_keys(self::$cache) as $k) {
            if (str_starts_with($k, $prefix)) {
                unset(self::$cache[$k]);
            }
        }
    }

    /* =========================================================================
     * ĐỒNG BỘ 2 CHIỀU REAL-TIME & NHẬT KÝ THAO TÁC
     * ========================================================================= */

    public static function getSyncState(): array
    {
        self::invalidateCache('wf_sync_state');
        $state = self::getMeta('wf_sync_state', []);
        if (empty($state)) {
            $state = [
                'tick' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
                'reason' => 'init',
            ];
        }
        return [
            'tick' => (int)($state['tick'] ?? 1),
            'updated_at' => (string)($state['updated_at'] ?? date('Y-m-d H:i:s')),
            'reason' => (string)($state['reason'] ?? ''),
        ];
    }

    public static function getSyncTick(): int
    {
        return (int)self::getSyncState()['tick'];
    }

    public static function bumpSyncTick(string $reason = 'update'): int
    {
        $state = self::getSyncState();
        $nextTick = (int)$state['tick'] + 1;
        self::setMeta('wf_sync_state', [
            'tick' => $nextTick,
            'updated_at' => date('Y-m-d H:i:s'),
            'reason' => $reason,
        ]);
        return $nextTick;
    }

    public static function checkGuestRateLimit(
        string $phone,
        string $ip = '',
        int $maxAttempts = 6,
        int $windowSeconds = 900
    ): array {
        self::invalidateCache('wf_rate_guest');
        $key = 'wf_rate_guest';
        $bucket = self::getMeta($key, []);
        $now = time();
        $cutoff = $now - $windowSeconds;
        $cleaned = [];
        foreach ($bucket as $id => $timestamps) {
            if (!is_array($timestamps)) {
                continue;
            }
            $valid = array_values(array_filter($timestamps, fn($ts) => (int)$ts >= $cutoff));
            if (!empty($valid)) {
                $cleaned[$id] = $valid;
            }
        }
        $identity = 'p_' . md5(preg_replace('/\D+/', '', $phone) . '|' . $ip);
        $hits = $cleaned[$identity] ?? [];
        if (count($hits) >= $maxAttempts) {
            self::setMeta($key, $cleaned);
            return [
                'allowed' => false,
                'message' => 'Bạn đã gửi quá nhiều yêu cầu đặt lịch trong 15 phút qua. Vui lòng thử lại sau ít phút hoặc liên hệ hotline phòng khám.',
            ];
        }
        return ['allowed' => true, 'identity' => $identity, 'bucket' => $cleaned];
    }

    public static function recordGuestRateHit(string $phone, string $ip = ''): void
    {
        $state = self::checkGuestRateLimit($phone, $ip, 999);
        $bucket = $state['bucket'] ?? [];
        $identity = $state['identity'] ?? ('p_' . md5(preg_replace('/\D+/', '', $phone) . '|' . $ip));
        $bucket[$identity][] = time();
        self::setMeta('wf_rate_guest', $bucket);
    }

    /* =========================================================================
     * CẤU HÌNH 3 CA KHÁM ĐỘNG & KHÓA CA THEO THỜI GIAN THỰC (PHẦN I.1)
     * ========================================================================= */

    public static function migrateSettingsIfNeeded(array $rawSettings): array
    {
        self::ensureTimezone();
        $migrated = (int)($rawSettings['wf_shifts_v2_migrated'] ?? 0);
        if ($migrated === 1) {
            return $rawSettings;
        }
        $updates = [];
        $oldMorning = trim((string)($rawSettings['morning_hours'] ?? ''));
        $oldAfternoon = trim((string)($rawSettings['afternoon_hours'] ?? ''));
        $oldEvening = trim((string)($rawSettings['evening_hours'] ?? ''));
        $oldSlot = (string)($rawSettings['slot_minutes'] ?? '');

        if ($oldMorning === '' || $oldMorning === '07:30 - 11:30') {
            $updates['morning_hours'] = '08:00 - 11:00';
        }
        if ($oldAfternoon === '' || $oldAfternoon === '13:30 - 17:30') {
            $updates['afternoon_hours'] = '14:00 - 17:00';
        }
        if ($oldEvening === '' || $oldEvening === '17:30 - 20:30') {
            $updates['evening_hours'] = '18:00 - 20:00';
        }
        if ($oldSlot === '' || $oldSlot === '15') {
            $updates['slot_minutes'] = '60';
        }
        if (empty($rawSettings['max_per_slot'])) {
            $updates['max_per_slot'] = '1';
        }
        if (empty($rawSettings['no_show_grace_minutes'])) {
            $updates['no_show_grace_minutes'] = '30';
        }
        $updates['wf_shifts_v2_migrated'] = '1';

        try {
            foreach ($updates as $k => $v) {
                $exists = (int)Database::fetchValue(
                    "SELECT COUNT(*) FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ?",
                    [$k]
                );
                if ($exists > 0) {
                    Database::execute("UPDATE cau_hinh_he_thong SET gia_tri = ? WHERE khoa_cau_hinh = ?", [$v, $k]);
                } else {
                    Database::insert("INSERT INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES (?, ?)", [$k, $v]);
                }
                $rawSettings[$k] = $v;
            }
        } catch (Throwable $e) {
            error_log('[KidCare WorkflowStore] migrateSettingsIfNeeded failed: ' . $e->getMessage());
        }
        return $rawSettings;
    }

    public static function parseTimeToMinutes(string $raw): ?int
    {
        $raw = trim(str_replace(['h', 'H', '.'], [':', ':', ':'], $raw));
        if (preg_match('/^(\d{1,2}):(\d{1,2})/', $raw, $m)) {
            $h = (int)$m[1];
            $i = (int)$m[2];
            if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59) {
                return $h * 60 + $i;
            }
        }
        return null;
    }

    public static function minutesToTime(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return sprintf('%02d:%02d', $h, $m);
    }

    public static function parseShiftRange(string $range, string $defaultStart, string $defaultEnd): array
    {
        $parts = preg_split('/\s*[-–~]\s*/u', trim($range));
        $startMin = isset($parts[0]) ? self::parseTimeToMinutes($parts[0]) : null;
        $endMin = isset($parts[1]) ? self::parseTimeToMinutes($parts[1]) : null;
        if ($startMin === null) {
            $startMin = self::parseTimeToMinutes($defaultStart) ?? 480;
        }
        if ($endMin === null || $endMin <= $startMin) {
            $endMin = self::parseTimeToMinutes($defaultEnd) ?? ($startMin + 180);
        }
        return [
            'start_min' => $startMin,
            'end_min' => $endMin,
            'start_str' => self::minutesToTime($startMin),
            'end_str' => self::minutesToTime($endMin),
            'range' => self::minutesToTime($startMin) . ' - ' . self::minutesToTime($endMin),
        ];
    }

    public static function getShiftConfig(?array $settings = null): array
    {
        self::ensureTimezone();
        $settings = $settings ?? ClinicService::getSettings();
        $slotMinutes = max(15, min(120, (int)($settings['slot_minutes'] ?? 60)));
        $maxPerSlot = max(1, min(20, (int)($settings['max_per_slot'] ?? 1)));
        $graceMinutes = max(5, min(120, (int)($settings['no_show_grace_minutes'] ?? 30)));

        $defs = [
            'morning' => array_merge(
                ['key' => 'morning', 'label' => 'Ca sáng', 'short_label' => 'Sáng'],
                self::parseShiftRange((string)($settings['morning_hours'] ?? '08:00 - 11:00'), '08:00', '11:00')
            ),
            'afternoon' => array_merge(
                ['key' => 'afternoon', 'label' => 'Ca chiều', 'short_label' => 'Chiều'],
                self::parseShiftRange((string)($settings['afternoon_hours'] ?? '14:00 - 17:00'), '14:00', '17:00')
            ),
            'evening' => array_merge(
                ['key' => 'evening', 'label' => 'Ca tối', 'short_label' => 'Tối'],
                self::parseShiftRange((string)($settings['evening_hours'] ?? '18:00 - 20:00'), '18:00', '20:00')
            ),
        ];

        // Ưu tiên đồng bộ bảng cau_hinh_ca_kham nếu Admin đã cấu hình động trực tiếp
        try {
            $caRows = Database::fetchAll("SELECT ma_ca, ten_ca, gio_bat_dau, gio_ket_thuc, do_dai_khung_phut FROM cau_hinh_ca_kham WHERE dang_ap_dung = 1");
            $keyMap = ['SANG' => 'morning', 'CHIEU' => 'afternoon', 'TOI' => 'evening'];
            foreach ($caRows as $cr) {
                $k = $keyMap[strtoupper((string)$cr['ma_ca'])] ?? null;
                if ($k !== null && isset($defs[$k])) {
                    $parsed = self::parseShiftRange($cr['gio_bat_dau'] . ' - ' . $cr['gio_ket_thuc'], $defs[$k]['start_str'], $defs[$k]['end_str']);
                    $defs[$k] = array_merge($defs[$k], ['label' => (string)$cr['ten_ca']], $parsed);
                    if (!empty($cr['do_dai_khung_phut'])) {
                        $slotMinutes = max(15, min(120, (int)$cr['do_dai_khung_phut']));
                    }
                }
            }
        } catch (Throwable $e) {
            // Bỏ qua nếu bảng chưa khởi tạo
        }

        return [
            'slot_minutes' => $slotMinutes,
            'max_per_slot' => $maxPerSlot,
            'no_show_grace_minutes' => $graceMinutes,
            'shifts' => $defs,
        ];
    }

    public static function detectShiftKey(string $timeStr, ?array $settings = null): string
    {
        $min = self::parseTimeToMinutes($timeStr);
        if ($min === null) {
            return 'morning';
        }
        $cfg = self::getShiftConfig($settings);
        foreach ($cfg['shifts'] as $key => $shift) {
            if ($min >= $shift['start_min'] && $min < $shift['end_min']) {
                return $key;
            }
        }
        $bestKey = 'morning';
        $bestDist = PHP_INT_MAX;
        foreach ($cfg['shifts'] as $key => $shift) {
            $dist = abs($min - $shift['start_min']);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestKey = $key;
            }
        }
        return $bestKey;
    }

    public static function formatSlotLabel(string $timeStart, ?array $settings = null): string
    {
        $min = self::parseTimeToMinutes($timeStart);
        if ($min === null) {
            return $timeStart;
        }
        $cfg = self::getShiftConfig($settings);
        $endMin = $min + $cfg['slot_minutes'];
        foreach ($cfg['shifts'] as $shift) {
            if ($min >= $shift['start_min'] && $min < $shift['end_min']) {
                $endMin = min($shift['end_min'], $endMin);
                break;
            }
        }
        return self::minutesToTime($min) . ' - ' . self::minutesToTime($endMin);
    }

    public static function isShiftLockedForDate(string $dateIso, string $shiftKey, ?array $settings = null): array
    {
        self::ensureTimezone();
        $cfg = self::getShiftConfig($settings);
        $shift = $cfg['shifts'][$shiftKey] ?? null;
        if (!$shift) {
            return ['locked' => true, 'reason' => 'Ca khám không hợp lệ.'];
        }
        $todayIso = date('Y-m-d');
        if ($dateIso < $todayIso) {
            return ['locked' => true, 'reason' => 'Không thể đặt lịch cho ngày trong quá khứ.'];
        }
        if ($dateIso === $todayIso) {
            $nowMin = (int)date('H') * 60 + (int)date('i');
            $periodPhrase = match ($shiftKey) {
                'morning' => 'buổi sáng',
                'afternoon' => 'buổi chiều',
                'evening' => 'buổi tối',
                default => mb_strtolower($shift['label'], 'UTF-8'),
            };
            if ($nowMin >= $shift['end_min']) {
                return [
                    'locked' => true,
                    'code' => 'CA_DA_KET_THUC',
                    'period_phrase' => $periodPhrase,
                    'reason' => "Ca {$periodPhrase} ({$shift['range']}) đã kết thúc. Vui lòng chọn các ca còn lại trong ngày hoặc chọn ngày khác.",
                ];
            }
            if ($nowMin >= $shift['start_min']) {
                return [
                    'locked' => true,
                    'code' => 'CA_DANG_DIEN_RA',
                    'period_phrase' => $periodPhrase,
                    'reason' => "Không thể đặt lịch {$periodPhrase} khi ca đang diễn ra ({$shift['range']}). Vui lòng chọn ca sau / ngày khác, hoặc đến trực tiếp phòng khám để tiếp nhận ngay (Walk-in).",
                ];
            }
        }
        return ['locked' => false, 'code' => '', 'period_phrase' => '', 'reason' => ''];
    }

    private static function fetchActiveBookingsOnDate(string $dateIso): array
    {
        return Database::fetchAll(
            "SELECT ph.ma_phieu_hen_id, ph.ma_bac_si_id, ph.khung_gio_hen, ph.trang_thai_lich_hen,
                    u.ho_va_ten AS ten_bac_si
             FROM phieu_hen_kham ph
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = ph.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             WHERE ph.ngay_hen_kham = ? AND ph.trang_thai_lich_hen != 'DA_HUY'",
            [$dateIso]
        );
    }

    private static function countBookedForDoctorSlot(
        array $dateBookings,
        int $doctorId,
        string $doctorName,
        string $slotStart,
        int $excludeApptId = 0,
        array $excludeGroupIds = []
    ): int {
        $count = 0;
        foreach ($dateBookings as $b) {
            $bId = (int)($b['ma_phieu_hen_id'] ?? 0);
            if ($excludeApptId > 0 && $bId === $excludeApptId) {
                continue;
            }
            if (!empty($excludeGroupIds) && in_array($bId, $excludeGroupIds, true)) {
                continue;
            }
            $bTime = substr((string)($b['khung_gio_hen'] ?? ''), 0, 5);
            if ($bTime !== $slotStart) {
                continue;
            }
            $bDocId = (int)($b['ma_bac_si_id'] ?? 0);
            $bDocName = (string)($b['ten_bac_si'] ?? '');
            if (($doctorId > 0 && $bDocId === $doctorId) || ($doctorName !== '' && ClinicService::isSameDoctor($bDocName, $doctorName))) {
                $count++;
            }
        }
        return $count;
    }

    public static function resolveDoctorListFromInput($doctorsInput): array
    {
        $allDoctors = DoctorModel::all();
        $resolved = [];
        $seenIds = [];
        $items = is_array($doctorsInput) ? $doctorsInput : [$doctorsInput];

        foreach ($items as $item) {
            $raw = trim((string)$item);
            if ($raw === '' || strtolower($raw) === 'any' || str_contains(mb_strtolower($raw), 'tự sắp xếp')) {
                continue;
            }
            foreach ($allDoctors as $doc) {
                if (
                    (is_numeric($raw) && (int)$raw === (int)$doc['id']) ||
                    ClinicService::isSameDoctor((string)$doc['name'], $raw)
                ) {
                    if (!isset($seenIds[(int)$doc['id']])) {
                        $seenIds[(int)$doc['id']] = true;
                        $resolved[] = $doc;
                    }
                    break;
                }
            }
        }
        return $resolved;
    }

    /**
     * Dựng ma trận 3 ca khám động + kiểm tra slot trống (hỗ trợ 1 BS, nhiều BS nối tiếp, hoặc Khám thường theo chuyên khoa).
     */
    public static function buildShiftSchedule(
        string $dateInput,
        array $doctorInputs = [],
        string $specialty = '',
        int $excludeApptId = 0,
        ?array $settings = null,
        array $excludeGroupIds = []
    ): array {
        self::ensureTimezone();
        $cfg = self::getShiftConfig($settings);
        $dateIso = ClinicService::toIsoDate($dateInput) ?: date('Y-m-d');
        $dateVn = ClinicService::toVnDate($dateIso);
        $todayIso = date('Y-m-d');
        $isPastDate = ($dateIso < $todayIso);
        $isToday = ($dateIso === $todayIso);
        $nowMin = (int)date('H') * 60 + (int)date('i');

        $allDoctors = DoctorModel::all();
        $selectedDoctors = self::resolveDoctorListFromInput($doctorInputs);
        $dateBookings = $isPastDate ? [] : self::fetchActiveBookingsOnDate($dateIso);

        $activeDoctors = array_values(array_filter($allDoctors, function ($doc) use ($dateIso) {
            if (DoctorModel::isDoctorOffOnDate($doc, $dateIso)) {
                return false;
            }
            return true;
        }));

        $specialtyClean = trim($specialty);
        if ($specialtyClean !== '' && mb_strtolower($specialtyClean) !== 'tất cả chuyên khoa') {
            $specialtyDoctors = array_values(array_filter($activeDoctors, function ($doc) use ($specialtyClean) {
                return mb_stripos((string)$doc['specialty'], $specialtyClean) !== false;
            }));
        } else {
            $specialtyDoctors = $activeDoctors;
        }

        $specialties = [];
        foreach (ClinicService::getSpecialties() as $sp) {
            $specialties[] = [
                'id' => (int)($sp['id'] ?? $sp['ma_chuyen_khoa_id'] ?? 0),
                'name' => (string)($sp['name'] ?? $sp['ten_chuyen_khoa'] ?? ''),
            ];
        }

        $shiftsOut = [];
        $openShiftCount = 0;
        $lockedPeriods = [];
        $lockedShiftInfos = [];

        foreach ($cfg['shifts'] as $shiftKey => $shift) {
            $lockInfo = self::isShiftLockedForDate($dateIso, $shiftKey, $settings);
            $shiftLocked = (bool)$lockInfo['locked'];
            if (!$shiftLocked) {
                $openShiftCount++;
            } elseif (!empty($lockInfo['period_phrase'])) {
                $lockedPeriods[] = $lockInfo['period_phrase'];
                $lockedShiftInfos[] = [
                    'code' => (string)($lockInfo['code'] ?? ''),
                    'period' => (string)$lockInfo['period_phrase'],
                    'reason' => (string)($lockInfo['reason'] ?? ''),
                ];
            }

            $rawSlots = [];
            for ($t = $shift['start_min']; $t < $shift['end_min']; $t += $cfg['slot_minutes']) {
                $endSlot = min($shift['end_min'], $t + $cfg['slot_minutes']);
                if ($endSlot <= $t) {
                    continue;
                }
                $rawSlots[] = [
                    'start_min' => $t,
                    'end_min' => $endSlot,
                    'time_start' => self::minutesToTime($t),
                    'time_end' => self::minutesToTime($endSlot),
                    'label' => self::minutesToTime($t) . ' - ' . self::minutesToTime($endSlot),
                ];
            }

            $slotsOut = [];
            foreach ($rawSlots as $idx => $slot) {
                $timeStart = $slot['time_start'];
                $slotAvailable = !$shiftLocked;
                $slotReason = $shiftLocked ? $lockInfo['reason'] : '';
                $sequentialPlan = [];
                $freeDoctors = [];

                if (!$shiftLocked) {
                    if (count($selectedDoctors) >= 2) {
                        // Phân bổ các BS nối tiếp nhau trong cùng 1 ca từ khung giờ bắt đầu $idx
                        $cursorIdx = $idx;
                        $allPlaced = true;
                        foreach ($selectedDoctors as $doc) {
                            if (DoctorModel::isDoctorOffOnDate($doc, $dateIso, $timeStart)) {
                                $allPlaced = false;
                                $slotReason = "Bác sĩ {$doc['name']} đang tạm nghỉ vào thời gian này.";
                                break;
                            }
                            $placed = false;
                            while ($cursorIdx < count($rawSlots)) {
                                $cand = $rawSlots[$cursorIdx];
                                $cnt = self::countBookedForDoctorSlot(
                                    $dateBookings,
                                    (int)$doc['id'],
                                    (string)$doc['name'],
                                    $cand['time_start'],
                                    $excludeApptId,
                                    $excludeGroupIds
                                );
                                $cursorIdx++;
                                if ($cnt < $cfg['max_per_slot']) {
                                    $sequentialPlan[] = [
                                        'doctor_id' => (int)$doc['id'],
                                        'doctor_name' => (string)$doc['name'],
                                        'specialty' => (string)$doc['specialty'],
                                        'room' => (string)$doc['current_room'],
                                        'time_start' => $cand['time_start'],
                                        'time_end' => $cand['time_end'],
                                        'slot_label' => $cand['label'],
                                    ];
                                    $placed = true;
                                    break;
                                }
                            }
                            if (!$placed) {
                                $allPlaced = false;
                                if ($slotReason === '') {
                                    $slotReason = 'Không đủ khung giờ nối tiếp còn trống trong ca cho tất cả bác sĩ đã chọn.';
                                }
                                break;
                            }
                        }
                        $slotAvailable = $allPlaced;
                        if (!$allPlaced) {
                            $sequentialPlan = [];
                        }
                    } elseif (count($selectedDoctors) === 1) {
                        $doc = $selectedDoctors[0];
                        if (DoctorModel::isDoctorOffOnDate($doc, $dateIso, $timeStart)) {
                            $slotAvailable = false;
                            $slotReason = "Bác sĩ {$doc['name']} đang tạm nghỉ trực.";
                        } else {
                            $cnt = self::countBookedForDoctorSlot(
                                $dateBookings,
                                (int)$doc['id'],
                                (string)$doc['name'],
                                $timeStart,
                                $excludeApptId,
                                $excludeGroupIds
                            );
                            if ($cnt >= $cfg['max_per_slot']) {
                                $slotAvailable = false;
                                $slotReason = "Bác sĩ {$doc['name']} đã kín lịch giờ {$slot['label']}.";
                            } else {
                                $sequentialPlan[] = [
                                    'doctor_id' => (int)$doc['id'],
                                    'doctor_name' => (string)$doc['name'],
                                    'specialty' => (string)$doc['specialty'],
                                    'room' => (string)$doc['current_room'],
                                    'time_start' => $timeStart,
                                    'time_end' => $slot['time_end'],
                                    'slot_label' => $slot['label'],
                                ];
                            }
                        }
                    } else {
                        // Khám thường / Nhân viên tự sắp xếp theo chuyên khoa
                        $pool = !empty($specialtyDoctors) ? $specialtyDoctors : $activeDoctors;
                        foreach ($pool as $doc) {
                            $cnt = self::countBookedForDoctorSlot(
                                $dateBookings,
                                (int)$doc['id'],
                                (string)$doc['name'],
                                $timeStart,
                                $excludeApptId,
                                $excludeGroupIds
                            );
                            if ($cnt < $cfg['max_per_slot']) {
                                $freeDoctors[] = [
                                    'id' => (int)$doc['id'],
                                    'name' => (string)$doc['name'],
                                    'specialty' => (string)$doc['specialty'],
                                    'room' => (string)$doc['current_room'],
                                    'booked' => $cnt,
                                ];
                            }
                        }
                        if (empty($freeDoctors)) {
                            $slotAvailable = false;
                            $slotReason = 'Tất cả bác sĩ phù hợp đã kín lịch khung giờ này.';
                        }
                    }
                }

                $slotsOut[] = [
                    'time_start' => $timeStart,
                    'time_end' => $slot['time_end'],
                    'label' => $slot['label'],
                    'available' => $slotAvailable,
                    'disabled' => !$slotAvailable,
                    'reason' => $slotReason,
                    'free_doctors_count' => count($freeDoctors),
                    'free_doctors' => $freeDoctors,
                    'sequential_plan' => $sequentialPlan,
                ];
            }

            $shiftsOut[] = [
                'key' => $shiftKey,
                'label' => $shift['label'],
                'short_label' => $shift['short_label'],
                'range' => $shift['range'],
                'start_str' => $shift['start_str'],
                'end_str' => $shift['end_str'],
                'locked' => $shiftLocked,
                'lock_code' => (string)($lockInfo['code'] ?? ''),
                'lock_reason' => $lockInfo['reason'],
                'slots' => $slotsOut,
            ];
        }

        $allLocked = ($openShiftCount === 0);
        $walkinNotice = '';
        if ($isToday) {
            if ($allLocked) {
                $hasInProgress = false;
                foreach ($lockedShiftInfos as $lsi) {
                    if ($lsi['code'] === 'CA_DANG_DIEN_RA') {
                        $hasInProgress = true;
                        break;
                    }
                }
                $walkinNotice = $hasInProgress
                    ? 'Các ca khám hôm nay đều đang diễn ra hoặc đã kết thúc. Vui lòng chọn sang ngày mới hoặc đến trực tiếp tại phòng khám để khám.'
                    : 'Tất cả các ca khám hôm nay đều đã kết thúc. Vui lòng chọn sang ngày mới để đặt lịch.';
            } elseif (!empty($lockedShiftInfos)) {
                $firstInfo = $lockedShiftInfos[0];
                $walkinNotice = $firstInfo['reason'] ?: "Bạn không thể đặt lịch {$firstInfo['period']} khi ca đang diễn ra hoặc đã kết thúc. Vui lòng chọn các ca còn lại hoặc chọn sang ngày mới.";
            }
        }
        return [
            'date_iso' => $dateIso,
            'date_vn' => $dateVn,
            'is_past' => $isPastDate,
            'is_today' => $isToday,
            'now_time' => sprintf('%02d:%02d', intdiv($nowMin, 60), $nowMin % 60),
            'slot_minutes' => $cfg['slot_minutes'],
            'max_per_slot' => $cfg['max_per_slot'],
            'all_shifts_locked' => $allLocked,
            'walkin_notice' => $walkinNotice,
            'shifts' => $shiftsOut,
            'specialties' => $specialties,
            'doctors' => array_map(fn($d) => [
                'id' => (int)$d['id'],
                'name' => (string)$d['name'],
                'specialty' => (string)$d['specialty'],
                'room' => (string)$d['current_room'],
                'status' => (string)$d['status'],
                'status_text' => (string)$d['status_text'],
            ], $allDoctors),
        ];
    }

    public static function validateAndPlanBookingSlots(
        string $dateInput,
        string $startTimeInput,
        array $doctorInputs = [],
        string $specialty = '',
        int $excludeApptId = 0,
        array $excludeGroupIds = [],
        bool $forceOverrideSlot = false
    ): array {
        $timeShort = substr(trim($startTimeInput), 0, 5);
        $schedule = self::buildShiftSchedule($dateInput, $doctorInputs, $specialty, $excludeApptId, null, $excludeGroupIds);
        if ($schedule['is_past']) {
            return ['ok' => false, 'error' => 'Không thể đặt lịch cho ngày trong quá khứ.'];
        }
        $matchedShift = null;
        $matchedSlot = null;
        foreach ($schedule['shifts'] as $shift) {
            foreach ($shift['slots'] as $slot) {
                if ($slot['time_start'] === $timeShort) {
                    $matchedShift = $shift;
                    $matchedSlot = $slot;
                    break 2;
                }
            }
        }
        if (!$matchedSlot || !$matchedShift) {
            return ['ok' => false, 'error' => "Khung giờ {$timeShort} không nằm trong 3 ca khám quy định (Sáng/Chiều/Tối)."];
        }
        if ($matchedShift['locked']) {
            return ['ok' => false, 'error' => $matchedShift['lock_reason']];
        }
        if (!$matchedSlot['available']) {
            if (!$forceOverrideSlot) {
                return ['ok' => false, 'error' => $matchedSlot['reason'] ?: 'Khung giờ đã kín lịch hoặc bác sĩ nghỉ trực.'];
            }
            $selectedDocs = self::resolveDoctorListFromInput($doctorInputs);
            foreach ($selectedDocs as $sd) {
                if (($sd['status'] ?? '') === 'off') {
                    return ['ok' => false, 'error' => "Bác sĩ {$sd['name']} đang tạm nghỉ trực, không thể ghi đè."];
                }
            }
            if (empty($selectedDocs)) {
                return ['ok' => false, 'error' => $matchedSlot['reason'] ?: 'Không có bác sĩ khả dụng trong khung giờ này.'];
            }
            $plan = [];
            foreach ($selectedDocs as $sd) {
                $plan[] = [
                    'doctor_id' => (int)$sd['id'],
                    'doctor_name' => (string)$sd['name'],
                    'specialty' => (string)$sd['specialty'],
                    'room' => (string)$sd['current_room'],
                    'time_start' => $matchedSlot['time_start'],
                    'time_end' => $matchedSlot['time_end'],
                    'slot_label' => $matchedSlot['label'],
                    'override_slot' => true,
                ];
            }
            return [
                'ok' => true,
                'date_iso' => $schedule['date_iso'],
                'date_vn' => $schedule['date_vn'],
                'shift' => $matchedShift,
                'slot' => $matchedSlot,
                'plan' => $plan,
            ];
        }

        $plan = $matchedSlot['sequential_plan'] ?? [];
        if (empty($plan) && !empty($matchedSlot['free_doctors'])) {
            $chosen = $matchedSlot['free_doctors'][0];
            $plan = [[
                'doctor_id' => (int)$chosen['id'],
                'doctor_name' => (string)$chosen['name'],
                'specialty' => (string)$chosen['specialty'],
                'room' => (string)$chosen['room'],
                'time_start' => $matchedSlot['time_start'],
                'time_end' => $matchedSlot['time_end'],
                'slot_label' => $matchedSlot['label'],
                'auto_assigned' => true,
            ]];
        }

        return [
            'ok' => true,
            'date_iso' => $schedule['date_iso'],
            'date_vn' => $schedule['date_vn'],
            'shift' => $matchedShift,
            'slot' => $matchedSlot,
            'plan' => $plan,
        ];
    }

    /* =========================================================================
     * HỒ SƠ ẨN CHỜ LT-08, LỊCH SỬ KHÁM & QUY TẮC 1 BÉ / 1 LỊCH MỞ (PHẦN I.5, I.7)
     * ========================================================================= */

    public static function isPlaceholderPatient(int $patientId): bool
    {
        if ($patientId <= 0) {
            return false;
        }
        $meta = self::getMeta('wf_pat_' . $patientId, []);
        return !empty($meta['is_placeholder']);
    }

    public static function getPlaceholderIds(): array
    {
        $all = self::getMetaByPrefix('wf_pat_');
        $map = [];
        foreach ($all as $id => $meta) {
            if (!empty($meta['is_placeholder'])) {
                $map[(int)$id] = true;
            }
        }
        return $map;
    }

    public static function createPlaceholderPatient(
        string $phone,
        string $parentName,
        int $parentUserId = 0,
        bool $isGuest = true
    ): int {
        self::ensureTimezone();
        $pid = 'PID-WAIT-' . strtoupper(substr(md5(uniqid((string)$phone, true)), 0, 8));
        $id = (int)Database::insert(
            "INSERT INTO ho_so_benh_nhi
                (ma_dinh_danh_y_te_pid, ma_phu_huynh_nguoi_dung_id, ho_ten_nguoi_giam_ho,
                 so_dien_thoai_tra_cuu, ho_va_ten_cua_be, ngay_thang_nam_sinh,
                 gioi_tinh_cua_be, can_nang_kg, chieu_cao_cm, nhom_mau,
                 co_do_tien_su_di_ung, benh_nen, so_lan_kham, lan_kham_cuoi)
             VALUES (?, ?, ?, ?, 'Chưa có thông tin bé', '2024-01-01', 'NAM', 0.00, 0.0, '', '', '', 0, NULL)",
            [
                $pid,
                $parentUserId > 0 ? $parentUserId : null,
                trim($parentName) !== '' ? trim($parentName) : 'Phụ huynh',
                trim($phone),
            ]
        );
        self::setMeta('wf_pat_' . $id, [
            'is_placeholder' => true,
            'is_guest_origin' => $isGuest,
            'guest_parent_name' => trim($parentName),
            'guest_phone' => trim($phone),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return $id;
    }

    public static function promotePlaceholderPatient(int $placeholderPatientId, array $childData): int
    {
        $realName = trim((string)($childData['name'] ?? ''));
        $dobIso = ClinicService::toIsoDate((string)($childData['dob'] ?? '')) ?: date('Y-m-d');
        $gender = strtoupper(trim((string)($childData['gender'] ?? 'NAM')));
        $genderDb = ($gender === 'NU' || str_contains(mb_strtolower($gender), 'nữ') || $gender === 'FEMALE') ? 'NU' : 'NAM';
        $parentName = trim((string)($childData['parent_name'] ?? ''));
        $phone = trim((string)($childData['phone'] ?? ''));
        $parentUserId = (int)($childData['parent_user_id'] ?? 0);

        $newPid = 'PID-' . date('Y') . '-' . str_pad((string)$placeholderPatientId, 3, '0', STR_PAD_LEFT);
        $dup = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM ho_so_benh_nhi WHERE ma_dinh_danh_y_te_pid = ? AND ma_benh_nhi_id != ?",
            [$newPid, $placeholderPatientId]
        );
        if ($dup > 0) {
            $newPid .= '-' . rand(10, 99);
        }

        $natId = trim((string)($childData['national_id'] ?? ''));
        Database::execute(
            "UPDATE ho_so_benh_nhi
             SET ma_dinh_danh_y_te_pid = ?,
                 ma_phu_huynh_nguoi_dung_id = COALESCE(?, ma_phu_huynh_nguoi_dung_id),
                 ho_ten_nguoi_giam_ho = CASE WHEN ? != '' THEN ? ELSE ho_ten_nguoi_giam_ho END,
                 so_dien_thoai_tra_cuu = CASE WHEN ? != '' THEN ? ELSE so_dien_thoai_tra_cuu END,
                 ho_va_ten_cua_be = ?,
                 ngay_thang_nam_sinh = ?,
                 gioi_tinh_cua_be = ?,
                 so_dinh_danh_ca_nhan = CASE WHEN ? != '' THEN ? ELSE so_dinh_danh_ca_nhan END,
                 nhom_mau = ?,
                 co_do_tien_su_di_ung = ?,
                 benh_nen = ?
             WHERE ma_benh_nhi_id = ?",
            [
                $newPid,
                $parentUserId > 0 ? $parentUserId : null,
                $parentName,
                $parentName,
                $phone,
                $phone,
                $realName,
                $dobIso,
                $genderDb,
                $natId,
                $natId,
                trim((string)($childData['blood_type'] ?? '')),
                trim((string)($childData['allergies'] ?? 'Không có')),
                trim((string)($childData['conditions'] ?? ($childData['chronic_conditions'] ?? 'Không có'))),
                $placeholderPatientId,
            ]
        );

        self::patchMeta('wf_pat_' . $placeholderPatientId, [
            'is_placeholder' => false,
            'promoted_at' => date('Y-m-d H:i:s'),
            'fixed_notes' => trim((string)($childData['fixed_notes'] ?? ($childData['notes'] ?? ''))),
            'national_id' => trim((string)($childData['national_id'] ?? '')),
            'parent_relation' => trim((string)($childData['parent_relation'] ?? '')),
            'address' => trim((string)($childData['address'] ?? '')),
            'parent_cccd' => trim((string)($childData['parent_cccd'] ?? '')),
        ]);
        return $placeholderPatientId;
    }

    public static function hasVisitHistory(string $phone, int $userId = 0, bool $isGuestOrigin = false): bool
    {
        // Quy ước 7: Khách vãng lai chưa có tài khoản luôn thuộc nhóm [Chưa có lịch sử khám]
        if ($isGuestOrigin) {
            return false;
        }
        $cleanPhone = preg_replace('/\s+/', '', trim($phone));
        if ($userId <= 0 && $cleanPhone !== '') {
            $uid = Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1", [$cleanPhone]);
            if (!$uid) {
                return false;
            }
            $userId = (int)$uid;
        }
        if ($userId <= 0) {
            return false;
        }
        $placeholders = self::getPlaceholderIds();

        $cond = ["bn.ma_phu_huynh_nguoi_dung_id = ?"];
        $params = [$userId];
        if ($cleanPhone !== '') {
            $cond[] = "bn.so_dien_thoai_tra_cuu = ?";
            $params[] = $cleanPhone;
        }
        $where = '(' . implode(' OR ', $cond) . ')';

        $rows = Database::fetchAll(
            "SELECT bn.ma_benh_nhi_id,
                    (SELECT COUNT(*)
                     FROM benh_an_dien_tu_emr e
                     JOIN hoa_don_vien_phi h
                       ON (h.ma_benh_an_id = e.ma_benh_an_id
                           OR (e.ma_nhom_kham IS NOT NULL AND e.ma_nhom_kham <> '' AND h.ma_nhom_kham = e.ma_nhom_kham))
                     WHERE e.ma_benh_nhi_id = bn.ma_benh_nhi_id
                       AND e.trang_thai_ca = 'HOAN_TAT'
                       AND h.trang_thai_thanh_toan IN ('DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN')) AS paid_emr
             FROM ho_so_benh_nhi bn
             WHERE {$where}",
            $params
        );
        foreach ($rows as $r) {
            $id = (int)$r['ma_benh_nhi_id'];
            if (!empty($placeholders[$id])) {
                continue;
            }
            if ((int)$r['paid_emr'] > 0) {
                return true;
            }
        }
        return false;
    }

    public static function hasScheduledFollowUp(string $phone, int $userId = 0, int $patientId = 0): bool
    {
        $cleanPhone = preg_replace('/\s+/', '', trim($phone));
        $cond = [];
        $params = [];
        if ($patientId > 0) {
            $cond[] = "e.ma_benh_nhi_id = ?";
            $params[] = $patientId;
        }
        if ($cleanPhone !== '') {
            $cond[] = "bn.so_dien_thoai_tra_cuu = ?";
            $params[] = $cleanPhone;
        }
        if ($userId > 0) {
            $cond[] = "bn.ma_phu_huynh_nguoi_dung_id = ?";
            $params[] = $userId;
        }
        if (empty($cond)) {
            return false;
        }
        $where = '(' . implode(' OR ', $cond) . ')';
        $emrFollow = (int)Database::fetchValue(
            "SELECT COUNT(*)
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi bn ON bn.ma_benh_nhi_id = e.ma_benh_nhi_id
             WHERE {$where} AND e.la_du_thao_nhap = 0 AND e.ngay_hen_tai_kham IS NOT NULL",
            $params
        );
        if ($emrFollow > 0) {
            return true;
        }

        // Trường hợp nhân viên tạo lịch tái khám / đánh dấu chỉ định tái khám cho phụ huynh
        $staffFollowRows = Database::fetchAll(
            "SELECT ph.ma_phieu_hen_id
             FROM phieu_hen_kham ph
             LEFT JOIN ho_so_benh_nhi bn ON bn.ma_benh_nhi_id = ph.ma_benh_nhi_id
             WHERE ph.hinh_thuc_kham = 'TAI_KHAM'
               AND ph.trang_thai_lich_hen != 'DA_HUY'"
        );
        $apptMetas = self::getMetaByPrefix('wf_appt_');
        foreach ($staffFollowRows as $r) {
            $meta = $apptMetas[(string)$r['ma_phieu_hen_id']] ?? [];
            if (empty($meta['booked_by_staff'])) {
                continue;
            }
            $mPhone = preg_replace('/\s+/', '', (string)($meta['guest_phone'] ?? ''));
            if ($cleanPhone !== '' && $mPhone === $cleanPhone) {
                return true;
            }
        }
        return false;
    }

    public static function hasChildCompletedVisit(int $patientId): bool
    {
        if ($patientId <= 0 || self::isPlaceholderPatient($patientId)) {
            return false;
        }
        $row = Database::fetchOne(
            "SELECT bn.so_lan_kham,
                    (SELECT COUNT(*) FROM benh_an_dien_tu_emr e WHERE e.ma_benh_nhi_id = bn.ma_benh_nhi_id AND e.trang_thai_ca = 'HOAN_TAT') AS done_emr,
                    (SELECT COUNT(*) FROM phieu_hen_kham ph WHERE ph.ma_benh_nhi_id = bn.ma_benh_nhi_id AND ph.trang_thai_lich_hen = 'HOAN_TAT') AS done_appt
             FROM ho_so_benh_nhi bn WHERE bn.ma_benh_nhi_id = ?",
            [$patientId]
        );
        if (!$row) {
            return false;
        }
        return ((int)$row['so_lan_kham'] > 0 || (int)$row['done_emr'] > 0 || (int)$row['done_appt'] > 0);
    }

    public static function findOpenAppointmentsForChild(int $patientId, int $excludeApptId = 0): array
    {
        if ($patientId <= 0 || self::isPlaceholderPatient($patientId)) {
            return [];
        }
        $excludeGroup = '';
        if ($excludeApptId > 0) {
            $excludeGroup = (string)(Database::fetchValue(
                "SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?",
                [$excludeApptId]
            ) ?? '');
        }
        $todayIso = date('Y-m-d');
        $rows = Database::fetchAll(
            "SELECT ph.*, bn.ho_va_ten_cua_be, u.ho_va_ten AS ten_bac_si
             FROM phieu_hen_kham ph
             JOIN ho_so_benh_nhi bn ON bn.ma_benh_nhi_id = ph.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = ph.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             WHERE ph.ma_benh_nhi_id = ?
               AND ph.ngay_hen_kham >= ?
               AND (
                    ph.trang_thai_lich_hen IN ('CHO_XAC_NHAN', 'DA_XAC_NHAN')
                    OR (
                        ph.trang_thai_lich_hen = 'DA_CHECK_IN'
                        AND ph.ngay_hen_kham = ?
                        AND NOT EXISTS (
                            SELECT 1 FROM hang_doi_kham_benh hq
                            WHERE hq.ma_phieu_hen_id = ph.ma_phieu_hen_id
                              AND hq.trang_thai IN ('completed', 'cancelled')
                        )
                    )
               )
             ORDER BY ph.ngay_hen_kham ASC, ph.khung_gio_hen ASC",
            [$patientId, $todayIso, $todayIso]
        );

        $grouped = [];
        foreach ($rows as $r) {
            $id = (int)$r['ma_phieu_hen_id'];
            if ($excludeApptId > 0 && $id === $excludeApptId) {
                continue;
            }
            $grp = trim((string)($r['ma_nhom_dat_lich'] ?? ''));
            if ($excludeGroup !== '' && $grp === $excludeGroup) {
                continue;
            }
            $key = $grp !== '' ? ('grp_' . $grp) : ('single_' . $id);
            if (!isset($grouped[$key])) {
                $meta = self::getMeta('wf_appt_' . $id, []);
                $typeDb = (string)($r['hinh_thuc_kham'] ?? 'DICH_DANH_BAC_SI');
                $typeText = $typeDb === 'KHAM_THUONG' ? 'Khám thường' : ($typeDb === 'TAI_KHAM' ? 'Tái khám' : 'Đích danh BS');
                $timeShort = substr((string)$r['khung_gio_hen'], 0, 5);
                $dateVn = ClinicService::toVnDate((string)$r['ngay_hen_kham']);
                $grouped[$key] = [
                    'id' => $id,
                    'group_code' => $grp,
                    'group_ids' => [$id],
                    'patient_id' => (int)$r['ma_benh_nhi_id'],
                    'child_name' => (string)$r['ho_va_ten_cua_be'],
                    'date' => $dateVn,
                    'date_iso' => (string)$r['ngay_hen_kham'],
                    'date_vn' => $dateVn,
                    'time' => $timeShort,
                    'slot_label' => self::formatSlotLabel($timeShort),
                    'doctors' => array_filter([(string)($r['ten_bac_si'] ?? ($meta['assigned_doctor_placeholder'] ?? 'Nhân viên tự sắp xếp'))]),
                    'type' => $typeText,
                    'loai_lich_hen' => $typeDb,
                    'is_follow_up' => $typeDb === 'TAI_KHAM',
                    'is_checked_in' => ((string)$r['trang_thai_lich_hen'] === 'DA_CHECK_IN' || !empty($meta['arrived_at'])),
                    'db_status' => (string)$r['trang_thai_lich_hen'],
                    'notes' => (string)($r['ghi_chu_khach_hang'] ?? ''),
                ];
            } else {
                $grouped[$key]['group_ids'][] = $id;
                $docName = (string)($r['ten_bac_si'] ?? '');
                if ($docName !== '' && !in_array($docName, $grouped[$key]['doctors'], true)) {
                    $grouped[$key]['doctors'][] = $docName;
                }
            }
        }
        return array_values($grouped);
    }

    public static function isChildProfileComplete(array $patientRow): bool
    {
        $id = (int)($patientRow['id'] ?? $patientRow['ma_benh_nhi_id'] ?? 0);
        if ($id <= 0 || self::isPlaceholderPatient($id)) {
            return false;
        }
        $name = trim((string)($patientRow['name'] ?? $patientRow['ho_va_ten_cua_be'] ?? ''));
        $dob = trim((string)($patientRow['dob'] ?? $patientRow['ngay_thang_nam_sinh'] ?? ''));
        if ($name === '' || str_contains(mb_strtolower($name), 'chưa có thông tin bé') || str_starts_with(mb_strtolower($name), 'bé của ')) {
            return false;
        }
        if ($dob === '' || $dob === '0000-00-00') {
            return false;
        }
        return true;
    }

    public static function hasVisitVitalsComplete(int $apptId = 0, int $queueNumber = 0): bool
    {
        if ($apptId > 0) {
            $meta = self::getMeta('wf_appt_' . $apptId, []);
            if (!empty($meta['vitals_completed'])) {
                return true;
            }
        }
        if ($queueNumber > 0) {
            $qMeta = self::getMeta('wf_q_' . $queueNumber, []);
            if (!empty($qMeta['vitals_completed'])) {
                return true;
            }
        }
        return false;
    }

    public static function isUserAccountLocked(string $phone, int $userId = 0): ?array
    {
        $cleanPhone = preg_replace('/\s+/', '', trim($phone));
        $row = null;
        if ($userId > 0) {
            $row = Database::fetchOne(
                "SELECT ma_nguoi_dung_id, ho_va_ten, so_dien_thoai, trang_thai_hoat_dong, ly_do_khoa FROM nguoi_dung WHERE ma_nguoi_dung_id = ?",
                [$userId]
            );
        } elseif ($cleanPhone !== '') {
            $row = Database::fetchOne(
                "SELECT ma_nguoi_dung_id, ho_va_ten, so_dien_thoai, trang_thai_hoat_dong, ly_do_khoa
                 FROM nguoi_dung
                 WHERE so_dien_thoai = ?
                 ORDER BY ma_nguoi_dung_id DESC LIMIT 1",
                [$cleanPhone]
            );
        }
        if ($row && empty($row['trang_thai_hoat_dong'])) {
            $uMeta = self::getMeta('wf_user_' . (int)$row['ma_nguoi_dung_id'], []);
            $lyDo = trim((string)($row['ly_do_khoa'] ?? '')) ?: trim((string)($uMeta['lock_reason'] ?? ''));
            return [
                'locked' => true,
                'user_id' => (int)$row['ma_nguoi_dung_id'],
                'name' => (string)$row['ho_va_ten'],
                'reason' => $lyDo !== '' ? $lyDo : 'Tài khoản phụ huynh đang bị khóa quyền đặt lịch online. Vui lòng liên hệ quầy Lễ tân để được hỗ trợ.',
            ];
        }
        return null;
    }

    /* =========================================================================
     * ÁNH XẠ TRẠNG THÁI 10 MỐC THỐNG NHẤT & QUÉT QUÁ HẠN VẮNG MẶT (PHẦN I.2, I.3)
     * ========================================================================= */

    public static function canCustomerModifyAppointment(
        string $workflowKey,
        string $dateIso,
        string $timeShort,
        int $minMinutes = 60
    ): array {
        self::ensureTimezone();
        if (in_array($workflowKey, ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return [
                'allowed' => false,
                'minutes_left' => 0,
                'in_exam_process' => true,
                'reason' => 'Bạn đang trong quy trình khám, không thể hủy hoặc đổi lịch.',
            ];
        }
        if ($workflowKey === 'cho_kham') {
            return [
                'allowed' => true,
                'minutes_left' => 0,
                'in_exam_process' => false,
                'reason' => '',
            ];
        }
        if (!in_array($workflowKey, ['da_dat_lich', 'chua_den'], true)) {
            return [
                'allowed' => false,
                'minutes_left' => 0,
                'in_exam_process' => false,
                'reason' => 'Lịch hẹn đã hủy hoặc không còn hiệu lực để đổi/hủy online.',
            ];
        }
        $slotTs = strtotime($dateIso . ' ' . substr($timeShort, 0, 5) . ':00');
        if ($slotTs === false) {
            return ['allowed' => false, 'minutes_left' => 0, 'in_exam_process' => false, 'reason' => 'Không xác định được giờ hẹn.'];
        }
        $diffMinutes = (int)floor(($slotTs - time()) / 60);
        if ($diffMinutes < $minMinutes) {
            return [
                'allowed' => false,
                'minutes_left' => max(0, $diffMinutes),
                'in_exam_process' => false,
                'reason' => "Đã cận giờ khám (còn dưới {$minMinutes} phút). Quý khách vui lòng gọi hotline phòng khám hoặc báo trực tiếp quầy Lễ tân.",
            ];
        }
        return ['allowed' => true, 'minutes_left' => $diffMinutes, 'in_exam_process' => false, 'reason' => ''];
    }

    public static function resolveAppointmentWorkflowStatus(
        array $apptRow,
        ?array $queueRow = null,
        ?array $invoiceRow = null,
        ?array $apptMeta = null,
        ?array $patMeta = null
    ): array {
        self::ensureTimezone();
        $id = (int)($apptRow['ma_phieu_hen_id'] ?? $apptRow['id'] ?? 0);
        $apptMeta = $apptMeta ?? ($id > 0 ? self::getMeta('wf_appt_' . $id, []) : []);
        $patId = (int)($apptRow['ma_benh_nhi_id'] ?? $apptRow['patient_id'] ?? 0);
        $patMeta = $patMeta ?? ($patId > 0 ? self::getMeta('wf_pat_' . $patId, []) : []);

        $dbStatus = (string)($apptRow['trang_thai_lich_hen'] ?? '');
        $dateIso = (string)($apptRow['ngay_hen_kham'] ?? $apptRow['date_iso'] ?? '');
        $timeShort = substr((string)($apptRow['khung_gio_hen'] ?? $apptRow['time'] ?? '08:00'), 0, 5);
        $todayIso = date('Y-m-d');

        // 1. Đã hủy / Khách vắng mặt
        if ($dbStatus === 'DA_HUY' || ($apptRow['status'] ?? '') === 'cancelled') {
            if (!empty($apptMeta['cancelled_from_queue']) || ($queueRow && ($queueRow['status'] ?? ($queueRow['trang_thai'] ?? '')) === 'cancelled')) {
                return [
                    'key' => 'da_huy_luot',
                    'label' => 'Đã hủy lượt',
                    'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'stage' => 'cancelled_queue',
                ];
            }
            if (!empty($apptMeta['no_show']) || str_contains(mb_strtolower((string)($apptRow['ly_do_huy'] ?? '')), 'vắng mặt')) {
                return [
                    'key' => 'khach_vang_mat',
                    'label' => 'Vắng mặt',
                    'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
                    'stage' => 'no_show',
                ];
            }
            return [
                'key' => 'da_huy',
                'label' => 'Đã hủy',
                'badge_class' => 'bg-rose-50 text-rose-600 border-rose-200',
                'stage' => 'cancelled',
            ];
        }

        // 2. Có bản ghi hàng đợi thực tế hôm nay (nếu lịch chưa bị khôi phục về DA_XAC_NHAN)
        if ($queueRow && !($dbStatus === 'DA_XAC_NHAN' && ($queueRow['status'] ?? ($queueRow['trang_thai'] ?? '')) === 'cancelled')) {
            $qStatus = (string)($queueRow['status'] ?? $queueRow['trang_thai'] ?? '');
            if ($qStatus === 'cancelled') {
                return [
                    'key' => 'da_huy_luot',
                    'label' => 'Đã hủy lượt',
                    'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'stage' => 'cancelled_queue',
                ];
            }
            if ($qStatus === 'completed' || $qStatus === 'da_kham') {
                $invStatus = (string)($invoiceRow['status'] ?? $invoiceRow['trang_thai_thanh_toan'] ?? '');
                if ($invStatus === 'paid' || $invStatus === 'DA_THANH_TOAN') {
                    return [
                        'key' => 'da_thanh_toan',
                        'label' => 'Đã thanh toán',
                        'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'stage' => 'completed',
                    ];
                }
                return [
                    'key' => 'cho_thanh_toan',
                    'label' => 'Chờ thanh toán',
                    'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
                    'stage' => 'billing',
                ];
            }
            if ($qStatus === 'in-progress' || $qStatus === 'dang_kham' || $dbStatus === 'DANG_KHAM') {
                return [
                    'key' => 'dang_kham',
                    'label' => 'Đang khám',
                    'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'stage' => 'in_progress',
                ];
            }
            if ($qStatus === 'waiting' || $qStatus === 'cho_kham') {
                return [
                    'key' => 'cho_kham',
                    'label' => 'Chờ khám',
                    'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'stage' => 'queued',
                ];
            }
        }

        // 3. Hoàn tất từ DB (khi chưa/không join queue)
        if ($dbStatus === 'HOAN_TAT') {
            $invStatus = (string)($invoiceRow['status'] ?? $invoiceRow['trang_thai_thanh_toan'] ?? '');
            if ($invStatus === 'paid' || $invStatus === 'DA_THANH_TOAN') {
                return [
                    'key' => 'da_thanh_toan',
                    'label' => 'Đã thanh toán',
                    'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'stage' => 'completed',
                ];
            }
            return [
                'key' => 'cho_thanh_toan',
                'label' => 'Chờ thanh toán',
                'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'stage' => 'billing',
            ];
        }

        if ($dbStatus === 'DANG_KHAM') {
            return [
                'key' => 'dang_kham',
                'label' => 'Đang khám',
                'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'stage' => 'in_progress',
            ];
        }

        // 4. Chỉ chuyển sang [Chờ khám] khi đã hoàn tất đo sinh hiệu (vitals_completed) hoặc đã có bản ghi hàng đợi ở bước 2.
        // Nếu đã bấm tiếp nhận / check-in nhưng CHƯA đo sinh hiệu -> giữ nguyên trạng thái [Chưa đến] (hoặc [Đã đặt lịch]).
        if (($dbStatus === 'DA_CHECK_IN' || !empty($apptMeta['arrived_at'])) && !empty($apptMeta['vitals_completed'])) {
            return [
                'key' => 'cho_kham',
                'label' => 'Chờ khám',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'stage' => 'queued',
            ];
        }

        // 5. Trong ngày vs Đặt trước tương lai (CHO_XAC_NHAN cũ hoặc DA_XAC_NHAN đều là Đã đặt lịch / Chưa đến)
        if ($dateIso === $todayIso) {
            return [
                'key' => 'chua_den',
                'label' => 'Chưa đến',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'stage' => 'today_pending',
            ];
        }

        return [
            'key' => 'da_dat_lich',
            'label' => 'Đã đặt lịch',
            'badge_class' => 'bg-teal-50 text-teal-700 border-teal-200',
            'stage' => 'future_booked',
        ];
    }

    /**
     * Tự động quét & chuyển các lịch hôm nay/trước đó quá hạn +30p (chưa đến) sang [KHÁCH VẮNG MẶT].
     */
    public static function sweepNoShowAppointments(): int
    {
        self::ensureTimezone();
        $cfg = self::getShiftConfig();
        $graceMin = (int)$cfg['no_show_grace_minutes'];
        $slotMinutes = (int)$cfg['slot_minutes'];
        $todayIso = date('Y-m-d');
        $nowMin = (int)date('H') * 60 + (int)date('i');

        $rows = Database::fetchAll(
            "SELECT ph.ma_phieu_hen_id, ph.ngay_hen_kham, ph.khung_gio_hen, ph.trang_thai_lich_hen
             FROM phieu_hen_kham ph
             LEFT JOIN hang_doi_kham_benh h ON h.ma_phieu_hen_id = ph.ma_phieu_hen_id
             WHERE ph.trang_thai_lich_hen IN ('CHO_XAC_NHAN', 'DA_XAC_NHAN')
               AND ph.ngay_hen_kham <= ?
               AND h.ma_hang_doi_id IS NULL",
            [$todayIso]
        );

        if (empty($rows)) {
            return 0;
        }
        $apptMetas = self::getMetaByPrefix('wf_appt_');
        $swept = 0;

        foreach ($rows as $r) {
            $id = (int)$r['ma_phieu_hen_id'];
            $meta = $apptMetas[(string)$id] ?? [];
            $da_khoi_phuc_hom_nay = !empty($meta['rechecked_at']) && substr((string)$meta['rechecked_at'], 0, 10) === $todayIso;
            if (!empty($meta['arrived_at']) || $da_khoi_phuc_hom_nay) {
                continue;
            }
            $dateIso = (string)$r['ngay_hen_kham'];
            $startMin = self::parseTimeToMinutes((string)$r['khung_gio_hen']) ?? 0;
            $endMin = $startMin + $slotMinutes;

            $isOverdue = ($dateIso < $todayIso) || ($dateIso === $todayIso && $nowMin > ($endMin + $graceMin));
            if (!$isOverdue) {
                continue;
            }

            $reason = "Khách vắng mặt (quá giờ hẹn {$graceMin} phút chưa check-in)";
            Database::execute(
                "UPDATE phieu_hen_kham SET trang_thai_lich_hen = 'DA_HUY', ly_do_huy = ? WHERE ma_phieu_hen_id = ?",
                [$reason, $id]
            );
            self::patchMeta('wf_appt_' . $id, [
                'no_show' => true,
                'no_show_at' => date('Y-m-d H:i:s'),
                'no_show_reason' => $reason,
            ]);
            $swept++;
        }

        if ($swept > 0) {
            self::bumpSyncTick('no_show_sweep');
        }
        return $swept;
    }

    public static function maskPhoneMiddle(string $phone): string
    {
        $clean = preg_replace('/\D+/', '', $phone);
        if (strlen($clean) >= 7) {
            return substr($clean, 0, 3) . str_repeat('x', strlen($clean) - 7) . substr($clean, -4);
        }
        return $phone;
    }
}
