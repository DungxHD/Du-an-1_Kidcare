<?php
/**
 * AppointmentModel - Quản lý Lịch hẹn khám đồng bộ đa vai trò trên SQL PDO.
 */
class AppointmentModel
{
    const STATUS_TEXT = [
        'pending' => 'Đã đặt lịch',
        'waiting' => 'Đã đặt lịch',
        'checked_in' => 'Đã đến - Thiếu thông tin',
        'in_progress' => 'Đang khám',
        'completed' => 'Đã khám xong',
        'cancelled' => 'Đã hủy',
    ];

    private static function mapDbStatus(string $dbStatus): string
    {
        return match ($dbStatus) {
            'CHO_XAC_NHAN' => 'waiting',
            'DA_CHECK_IN' => 'checked_in',
            'DANG_KHAM' => 'in_progress',
            'HOAN_TAT' => 'completed',
            'DA_HUY' => 'cancelled',
            default => 'waiting',
        };
    }

    private static function mapAppStatusToDb(string $appStatus): string
    {
        return match ($appStatus) {
            'checked_in' => 'DA_CHECK_IN',
            'in_progress' => 'DANG_KHAM',
            'completed' => 'HOAN_TAT',
            'cancelled' => 'DA_HUY',
            default => 'DA_XAC_NHAN',
        };
    }

    public static function validateFutureSlot(string $dateIso, string $timeShort): ?string
    {
        $shiftKey = WorkflowStore::detectShiftKey($timeShort);
        $lock = WorkflowStore::isShiftLockedForDate($dateIso, $shiftKey);
        if (!empty($lock['locked'])) {
            return (string)$lock['reason'];
        }
        return null;
    }

    public static function formatHourRange(string $time): string
    {
        return WorkflowStore::formatSlotLabel($time);
    }

    public static function mapHinhThucKham(string $raw): string
    {
        $v = mb_strtolower(trim($raw), 'UTF-8');
        if ($v === 'kham_thuong' || str_contains($v, 'thường')) {
            return 'KHAM_THUONG';
        }
        if ($v === 'tai_kham' || str_contains($v, 'tái khám')) {
            return 'TAI_KHAM';
        }
        return 'DICH_DANH_BAC_SI';
    }

    public static function formatHinhThucKham(string $dbVal): string
    {
        return match ($dbVal) {
            'KHAM_THUONG' => 'Khám thường',
            'TAI_KHAM' => 'Tái khám',
            default => 'Đích danh BS',
        };
    }

    private static function formatRow(
        array $r,
        ?array $apptMeta = null,
        ?array $patMeta = null,
        ?array $queueRow = null,
        ?array $invoiceRow = null,
        array $phoneHistoryMap = []
    ): array {
        $dbId = (int)$r['ma_phieu_hen_id'];
        $patId = (int)($r['ma_benh_nhi_id'] ?? 0);
        $apptMeta = $apptMeta ?? WorkflowStore::getMeta('wf_appt_' . $dbId, []);
        $patMeta = $patMeta ?? ($patId > 0 ? WorkflowStore::getMeta('wf_pat_' . $patId, []) : []);

        $st = self::mapDbStatus((string)$r['trang_thai_lich_hen']);
        $kenhRaw = (string)($r['kenh_dat_lich'] ?? 'WEB_ONLINE');
        $channelLabel = trim((string)($apptMeta['channel_label'] ?? ''));
        if ($channelLabel === '') {
            $channelLabel = match ($kenhRaw) {
                'TRO_LY_AI' => 'KidBot AI',
                'TAI_QUAY_OFFLINE' => 'Tại quầy',
                'KHACH_VANG_LAI' => 'Website - Đặt nhanh',
                default => 'Cổng Phụ huynh',
            };
        }

        $timeShort = substr((string)$r['khung_gio_hen'], 0, 5);
        $shiftKey = WorkflowStore::detectShiftKey($timeShort);
        $shiftLabel = match ($shiftKey) {
            'afternoon' => 'Ca chiều',
            'evening' => 'Ca tối',
            default => 'Ca sáng',
        };

        $wfStatus = WorkflowStore::resolveAppointmentWorkflowStatus($r, $queueRow, $invoiceRow, $apptMeta, $patMeta);
        $modGuard = WorkflowStore::canCustomerModifyAppointment($wfStatus['key'], (string)$r['ngay_hen_kham'], $timeShort, 60);
        $isPlaceholderChild = ($patId <= 0) || !empty($patMeta['is_placeholder']) || !empty($apptMeta['is_placeholder_child']);

        $parentNameResolved = trim((string)($r['ho_ten_nguoi_giam_ho'] ?? '')) ?: trim((string)($apptMeta['guest_parent_name'] ?? ''));
        $phoneResolved = trim((string)($r['so_dien_thoai_tra_cuu'] ?? '')) ?: trim((string)($apptMeta['guest_phone'] ?? ''));
        $phoneClean = preg_replace('/\s+/', '', $phoneResolved);
        $parentUserId = (int)($r['ma_phu_huynh_nguoi_dung_id'] ?? ($apptMeta['parent_user_id'] ?? 0));
        $hasHistory = isset($phoneHistoryMap[$phoneClean])
            ? !empty($phoneHistoryMap[$phoneClean])
            : WorkflowStore::hasVisitHistory($phoneClean, $parentUserId);

        $doctorDisplay = $r['doctor_name'] ?? '';
        if ($doctorDisplay === '') {
            $doctorDisplay = !empty($apptMeta['specialty'])
                ? ('Chưa gán BS (' . $apptMeta['specialty'] . ')')
                : 'Nhân viên tự sắp xếp';
        }

        return [
            'db_id' => $dbId,
            'stt' => sprintf('%02d', (int)($r['so_thu_tu_tiep_don'] ?? $dbId)),
            'id' => $r['ma_dat_lich_checkin'],
            'patient_id' => $patId,
            'is_placeholder_child' => $isPlaceholderChild,
            'patient' => $isPlaceholderChild ? 'Chưa có thông tin bé' : (string)($r['ho_va_ten_cua_be'] ?? ''),
            'parent_name' => $parentNameResolved,
            'phone' => $phoneResolved,
            'dob' => $isPlaceholderChild ? '' : ($r['ngay_thang_nam_sinh'] ?? ''),
            'dob_vn' => $isPlaceholderChild ? '' : ClinicService::toVnDate((string)($r['ngay_thang_nam_sinh'] ?? '')),
            'gender' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
            'age' => $isPlaceholderChild ? '—' : ClinicService::calcAge((string)($r['ngay_thang_nam_sinh'] ?? '')),
            'weight' => ((float)($r['can_nang_kg'] ?? 0) > 0 && !$isPlaceholderChild) ? (string)(float)$r['can_nang_kg'] : '',
            'doctor' => $doctorDisplay,
            'doctor_id' => (int)($r['ma_bac_si_id'] ?? 0),
            'specialty' => (string)($apptMeta['specialty'] ?? ''),
            'date' => ClinicService::toVnDate($r['ngay_hen_kham']),
            'date_iso' => $r['ngay_hen_kham'],
            'time' => $timeShort,
            'time_range' => self::formatHourRange($timeShort),
            'shift_key' => $shiftKey,
            'shift_label' => $shiftLabel,
            'room' => $r['room_code'] ?? ($r['ten_buong_kham'] ?? 'Chờ điều phối'),
            'room_name' => $r['ten_buong_kham'] ?? 'Chờ điều phối',
            'type' => $channelLabel,
            'channel_label' => $channelLabel,
            'kenh_raw' => $kenhRaw,
            'appointment_type' => self::formatHinhThucKham((string)($r['hinh_thuc_kham'] ?? 'DICH_DANH_BAC_SI')),
            'hinh_thuc_kham' => (string)($r['hinh_thuc_kham'] ?? 'DICH_DANH_BAC_SI'),
            'type_class' => in_array($kenhRaw, ['TAI_QUAY_OFFLINE'], true) ? 'info' : 'primary',
            'status' => $st,
            'status_text' => $wfStatus['label'],
            'workflow_status' => $wfStatus['key'],
            'workflow_status_label' => $wfStatus['label'],
            'workflow_badge_class' => $wfStatus['badge_class'],
            'workflow_stage' => $wfStatus['stage'],
            'can_customer_modify' => $modGuard['allowed'],
            'modify_lock_reason' => $modGuard['reason'],
            'minutes_to_slot' => $modGuard['minutes_left'],
            'has_visit_history' => $hasHistory,
            'history_group' => $hasHistory ? 'has_history' : 'no_history',
            'time_group' => ($r['ngay_hen_kham'] === date('Y-m-d')) ? 'today' : (($r['ngay_hen_kham'] > date('Y-m-d')) ? 'other_day' : 'past'),
            'reason' => $r['trieu_chung_ban_dau'] ?? '',
            'notes' => $r['ghi_chu_khach_hang'] ?? ($r['ly_do_uu_tien'] ?? ''),
            'customer_note' => $r['ghi_chu_khach_hang'] ?? '',
            'priority_reason' => $r['ly_do_uu_tien'] ?? '',
            'cancel_reason' => $r['ly_do_huy'] ?? '',
            'priority' => false,
            'created_at' => ClinicService::formatVnDateTime($r['thoi_diem_dat_lich']),
            'created_at_raw' => $r['thoi_diem_dat_lich'],
            'booking_group' => trim((string)($r['ma_nhom_dat_lich'] ?? '')),
            'customer_updated_at' => (string)($apptMeta['customer_updated_at'] ?? ''),
            'reschedule_count' => (int)($apptMeta['reschedule_count'] ?? 0),
            'no_show' => ($wfStatus['key'] === 'khach_vang_mat'),
            'arrived_at' => (string)($apptMeta['arrived_at'] ?? ''),
            'vitals_completed' => !empty($apptMeta['vitals_completed']),
            'queue_number' => (string)($queueRow['so_thu_tu'] ?? ($apptMeta['queue_number'] ?? '')),
        ];
    }

    public static function all(array $filters = []): array
    {
        WorkflowStore::sweepNoShowAppointments();
        $today = date('Y-m-d');
        $rows = Database::fetchAll(
            "SELECT p.*, b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh,
                    b.gioi_tinh_cua_be, b.can_nang_kg, b.so_lan_kham, b.ma_phu_huynh_nguoi_dung_id,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM phieu_hen_kham p
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             ORDER BY
                (CASE WHEN p.ngay_hen_kham = ? THEN 0 WHEN p.ngay_hen_kham > ? THEN 1 ELSE 2 END) ASC,
                p.ngay_hen_kham ASC,
                p.khung_gio_hen ASC,
                p.ma_phieu_hen_id DESC",
            [$today, $today]
        );

        $apptMetas = WorkflowStore::getMetaByPrefix('wf_appt_');
        $patMetas = WorkflowStore::getMetaByPrefix('wf_pat_');

        $queueByAppt = [];
        $queueByPatToday = [];
        foreach (Database::fetchAll("SELECT * FROM hang_doi_kham_benh ORDER BY ma_hang_doi_id DESC") as $q) {
            if (!empty($q['ma_phieu_hen_id']) && !isset($queueByAppt[(int)$q['ma_phieu_hen_id']])) {
                $queueByAppt[(int)$q['ma_phieu_hen_id']] = $q;
            }
            if (($q['ngay_hang_doi'] ?? '') === $today && !isset($queueByPatToday[(int)$q['ma_benh_nhi_id']])) {
                $queueByPatToday[(int)$q['ma_benh_nhi_id']] = $q;
            }
        }

        $invoiceByPat = [];
        foreach (Database::fetchAll(
            "SELECT hd.*, e.ma_benh_nhi_id FROM hoa_don_vien_phi hd
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
             WHERE hd.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY hd.ma_hoa_don_id DESC"
        ) as $inv) {
            $pid = (int)($inv['ma_benh_nhi_id'] ?? 0);
            if ($pid > 0 && !isset($invoiceByPat[$pid])) {
                $invoiceByPat[$pid] = $inv;
            }
        }

        // Precompute per-phone visit history in 1 query pass
        $phoneHistoryMap = [];
        $emrPatIds = [];
        foreach (Database::fetchAll("SELECT DISTINCT ma_benh_nhi_id FROM benh_an_dien_tu_emr WHERE trang_thai_ca = 'HOAN_TAT'") as $e) {
            $emrPatIds[(int)$e['ma_benh_nhi_id']] = true;
        }
        foreach ($rows as $r) {
            $dbId = (int)$r['ma_phieu_hen_id'];
            $aMeta = $apptMetas[(string)$dbId] ?? [];
            $ph = preg_replace('/\s+/', '', (string)($r['so_dien_thoai_tra_cuu'] ?? ($aMeta['guest_phone'] ?? '')));
            $pid = (int)($r['ma_benh_nhi_id'] ?? 0);
            if (!isset($phoneHistoryMap[$ph])) {
                $phoneHistoryMap[$ph] = false;
            }
            if ($pid > 0 && empty($patMetas[(string)$pid]['is_placeholder']) && ((int)($r['so_lan_kham'] ?? 0) > 0 || !empty($emrPatIds[$pid]))) {
                $phoneHistoryMap[$ph] = true;
            }
        }

        $list = array_map(function ($r) use ($apptMetas, $patMetas, $queueByAppt, $queueByPatToday, $invoiceByPat, $phoneHistoryMap, $today) {
            $dbId = (int)$r['ma_phieu_hen_id'];
            $pid = (int)($r['ma_benh_nhi_id'] ?? 0);
            $qRow = $queueByAppt[$dbId] ?? (($pid > 0 && $r['ngay_hen_kham'] === $today) ? ($queueByPatToday[$pid] ?? null) : null);
            $invRow = $pid > 0 ? ($invoiceByPat[$pid] ?? null) : null;
            return self::formatRow(
                $r,
                $apptMetas[(string)$dbId] ?? [],
                $pid > 0 ? ($patMetas[(string)$pid] ?? []) : [],
                $qRow,
                $invRow,
                $phoneHistoryMap
            );
        }, $rows);

        if (!empty($filters['phone'])) {
            $list = array_values(array_filter($list, fn($r) => $r['phone'] === $filters['phone']));
        }
        if (!empty($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
        }
        if (!empty($filters['workflow_status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['workflow_status'] === $filters['workflow_status']));
        }
        if (!empty($filters['date'])) {
            $vnDate = ClinicService::toVnDate($filters['date']);
            $list = array_values(array_filter($list, fn($r) => $r['date'] === $vnDate));
        }
        return $list;
    }

    public static function find($id): ?array
    {
        $raw = trim((string)$id);
        if ($raw === '') {
            return null;
        }
        $where = ctype_digit($raw) ? "p.ma_phieu_hen_id = ?" : "p.ma_dat_lich_checkin = ?";
        $param = ctype_digit($raw) ? (int)$raw : $raw;
        $row = Database::fetchOne(
            "SELECT p.*, b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh,
                    b.gioi_tinh_cua_be, b.can_nang_kg, b.so_lan_kham, b.ma_phu_huynh_nguoi_dung_id,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM phieu_hen_kham p
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             WHERE {$where} LIMIT 1",
            [$param]
        );
        if (!$row) {
            return null;
        }
        $pid = (int)($row['ma_benh_nhi_id'] ?? 0);
        $qRow = Database::fetchOne("SELECT * FROM hang_doi_kham_benh WHERE ma_phieu_hen_id = ? ORDER BY ma_hang_doi_id DESC LIMIT 1", [(int)$row['ma_phieu_hen_id']])
            ?: (($pid > 0 && $row['ngay_hen_kham'] === date('Y-m-d')) ? Database::fetchOne("SELECT * FROM hang_doi_kham_benh WHERE ma_benh_nhi_id = ? AND ngay_hang_doi = ? ORDER BY ma_hang_doi_id DESC LIMIT 1", [$pid, date('Y-m-d')]) : null);
        $invRow = $pid > 0 ? Database::fetchOne(
            "SELECT hd.*, e.ma_benh_nhi_id FROM hoa_don_vien_phi hd
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
             WHERE e.ma_benh_nhi_id = ? AND hd.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY hd.ma_hoa_don_id DESC LIMIT 1",
            [$pid]
        ) : null;
        return self::formatRow($row, null, null, $qRow, $invRow);
    }

    public static function byPhone($phone): array
    {
        return self::all(['phone' => trim((string)$phone)]);
    }

    public static function countSlotAppointments($doctor, $date, $time, $excludeId = null): int
    {
        $dateIso = ClinicService::toIsoDate($date) ?: date('Y-m-d');
        $timeShort = substr(trim((string)$time), 0, 5);
        $count = 0;
        foreach (self::all() as $a) {
            if ($excludeId !== null && $a['id'] === $excludeId) {
                continue;
            }
            if (ClinicService::isSameDoctor($a['doctor'], $doctor) && $a['date_iso'] === $dateIso && $a['time'] === $timeShort && $a['status'] !== 'cancelled') {
                $count++;
            }
        }
        return $count;
    }

    public static function isSlotTaken($doctor, $date, $time, $excludeId = null): bool
    {
        $maxPerSlot = max(1, (int)(ClinicService::getSettings()['max_per_slot'] ?? 1));
        return self::countSlotAppointments($doctor, $date, $time, $excludeId) >= $maxPerSlot;
    }

    public static function resolveDoctorProfile($doctorName): ?array
    {
        foreach (DoctorModel::all() as $d) {
            if (ClinicService::isSameDoctor($d['name'], (string)$doctorName)) {
                return $d;
            }
        }
        return null;
    }

    public static function resolveDoctorRoom($doctorName, $fallbackRoom = ''): string
    {
        $doc = self::resolveDoctorProfile($doctorName);
        if ($doc && !empty($doc['current_room'])) {
            return $doc['current_room'];
        }
        return $fallbackRoom;
    }

    public static function findFirstAvailableSlot($doctor, $vnDate, string $preferredPeriod = 'morning'): string
    {
        $dateIso = ClinicService::toIsoDate((string)$vnDate) ?: date('Y-m-d');
        $docInputs = ($doctor && !str_contains(mb_strtolower((string)$doctor), 'tự sắp xếp') && strtolower((string)$doctor) !== 'any')
            ? [$doctor]
            : [];
        $schedule = WorkflowStore::buildShiftSchedule($dateIso, $docInputs);
        $preferredOrder = ($preferredPeriod === 'afternoon')
            ? ['afternoon', 'evening', 'morning']
            : (($preferredPeriod === 'evening') ? ['evening', 'morning', 'afternoon'] : ['morning', 'afternoon', 'evening']);
        foreach ($preferredOrder as $sKey) {
            foreach ($schedule['shifts'] as $sh) {
                if ($sh['key'] !== $sKey || !empty($sh['locked'])) {
                    continue;
                }
                foreach ($sh['slots'] as $sl) {
                    if (!empty($sl['available'])) {
                        return (string)$sl['time_start'];
                    }
                }
            }
        }
        return '';
    }

    public static function nextFreeSlot($doctor, $vnDate): string
    {
        return self::findFirstAvailableSlot($doctor, $vnDate, 'morning');
    }

    private static function resolveChannelEnum(string $rawType): array
    {
        $raw = trim($rawType);
        $low = mb_strtolower($raw, 'UTF-8');
        if (str_contains($low, 'kidbot') || str_contains($low, 'ai')) {
            return ['kenh' => 'TRO_LY_AI', 'label' => 'KidBot AI'];
        }
        if (str_contains($low, 'điện thoại') || str_contains($low, 'dien thoai')) {
            return ['kenh' => 'TAI_QUAY_OFFLINE', 'label' => 'Điện thoại'];
        }
        if (str_contains($low, 'quầy') || str_contains($low, 'trực tiếp') || str_contains($low, 'offline')) {
            return ['kenh' => 'TAI_QUAY_OFFLINE', 'label' => 'Tại quầy'];
        }
        if (str_contains($low, 'vãng lai') || str_contains($low, 'đặt nhanh')) {
            return ['kenh' => 'KHACH_VANG_LAI', 'label' => 'Website - Đặt nhanh'];
        }
        return ['kenh' => 'WEB_ONLINE', 'label' => ($raw !== '' && !str_contains($low, 'online')) ? $raw : 'Cổng Phụ huynh'];
    }

    public static function createBookingGroup(array $data): array
    {
        $phone = preg_replace('/\s+/', '', trim((string)($data['phone'] ?? '')));
        $parentName = trim((string)($data['parent_name'] ?? ''));
        $dateRaw = trim((string)($data['date'] ?? ''));
        $timeRaw = trim((string)($data['time'] ?? ''));
        if ($phone === '' || $dateRaw === '' || $timeRaw === '') {
            return ['error' => 'Vui lòng điền đầy đủ thông tin đặt lịch (SĐT, ngày khám, khung giờ).'];
        }

        $hinhThuc = self::mapHinhThucKham((string)($data['appointment_type'] ?? ($data['hinh_thuc_kham'] ?? 'KHAM_THUONG')));
        $specialty = trim((string)($data['specialty'] ?? ''));
        $doctorInputs = (array)($data['doctors'] ?? []);
        if (empty($doctorInputs) && !empty($data['doctor'])) {
            $doctorInputs = [(string)$data['doctor']];
        }
        $selectedDocs = ($hinhThuc === 'KHAM_THUONG') ? [] : WorkflowStore::resolveDoctorListFromInput($doctorInputs);
        if ($hinhThuc === 'DICH_DANH_BAC_SI' && empty($selectedDocs)) {
            return ['error' => 'Vui lòng chọn ít nhất 1 bác sĩ khi đặt theo hình thức Đích danh bác sĩ.'];
        }

        $forceOverride = !empty($data['booked_by_staff']) && !empty($data['force_override']);
        $planRes = WorkflowStore::validateAndPlanBookingSlots(
            $dateRaw,
            $timeRaw,
            $selectedDocs ? array_column($selectedDocs, 'id') : [],
            $specialty,
            0,
            [],
            $forceOverride
        );
        if (empty($planRes['ok'])) {
            return ['error' => $planRes['error'] ?? 'Khung giờ đặt lịch không hợp lệ hoặc đã khóa.'];
        }

        $pid = !empty($data['patient_id']) ? (int)$data['patient_id'] : 0;
        $childNameInput = trim((string)($data['patient'] ?? ''));
        $isPlaceholderOrigin = false;
        if ($pid <= 0) {
            // Chỉ khớp hồ sơ sẵn có theo tên + SĐT; tuyệt đối không tự động tạo tài khoản hay hồ sơ bé mới khi đặt lịch
            if ($childNameInput !== '' && !str_contains(mb_strtolower($childNameInput), 'chưa có thông tin bé')) {
                foreach (PatientModel::searchByPhone($phone) as $c) {
                    if (mb_strtolower(trim($c['name']), 'UTF-8') === mb_strtolower($childNameInput, 'UTF-8')) {
                        $pid = (int)$c['id'];
                        break;
                    }
                }
            }
            if ($pid <= 0) {
                $isPlaceholderOrigin = true;
            }
        } else {
            $isPlaceholderOrigin = WorkflowStore::isPlaceholderPatient($pid);
        }

        if (!$isPlaceholderOrigin && !empty($data['enforce_single_open_rule'])) {
            $conflicts = WorkflowStore::findOpenAppointmentsForChild($pid);
            if (!empty($conflicts)) {
                return [
                    'conflict' => true,
                    'existing_appointment' => $conflicts[0],
                    'error' => 'Bé hiện đã có lịch hẹn chưa hoàn tất.',
                ];
            }
        }

        $channelInfo = self::resolveChannelEnum((string)($data['channel_label'] ?? ($data['type'] ?? '')));
        $dateIso = $planRes['date_iso'];
        $custNote = trim((string)($data['notes'] ?? ($data['customer_note'] ?? '')));
        $reason = trim((string)($data['reason'] ?? ''));
        $isGuest = !empty($data['is_guest']);
        $createdByStaff = !empty($data['booked_by_staff']);
        $staffActor = trim((string)($data['staff_actor'] ?? ''));

        $legs = !empty($selectedDocs) ? $planRes['plan'] : [null];
        $bookingGroup = trim((string)($data['booking_group'] ?? ''));
        if (count($legs) >= 2 && $bookingGroup === '') {
            $bookingGroup = 'GRP-' . date('YmdHis') . '-' . rand(100, 999);
        }

        $createdRows = [];
        foreach ($legs as $legIndex => $leg) {
            $docId = $leg ? (int)$leg['doctor_id'] : null;
            $roomCode = $leg ? (string)$leg['room'] : '';
            $roomId = $roomCode !== '' ? ClinicService::getRoomIdByLabel($roomCode) : null;
            $slotStart = $leg ? (string)$leg['time_start'] : substr($timeRaw, 0, 5);
            $timeDb = $slotStart . ':00';

            $code = 'BOOK-' . rand(1000, 9999);
            while (Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ma_dat_lich_checkin=?", [$code]) > 0) {
                $code = 'BOOK-' . rand(1000, 9999);
            }
            $stt = ((int)Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ngay_hen_kham=?", [$dateIso])) + 1;

            $id = (int)Database::insert(
                "INSERT INTO phieu_hen_kham
                    (ma_dat_lich_checkin, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, kenh_dat_lich, hinh_thuc_kham,
                     ngay_hen_kham, khung_gio_hen, trieu_chung_ban_dau, ghi_chu_khach_hang, muc_do_uu_tien, ly_do_uu_tien,
                     so_thu_tu_tiep_don, trang_thai_lich_hen, ma_nhom_dat_lich, thoi_diem_dat_lich)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, ?, 'DA_XAC_NHAN', ?, ?)",
                [
                    $code,
                    $pid > 0 ? $pid : null,
                    $docId,
                    $roomId,
                    $channelInfo['kenh'],
                    $hinhThuc,
                    $dateIso,
                    $timeDb,
                    $reason,
                    $custNote !== '' ? $custNote : null,
                    $stt,
                    $bookingGroup !== '' ? $bookingGroup : null,
                    date('Y-m-d H:i:s'),
                ]
            );

            WorkflowStore::setMeta('wf_appt_' . $id, [
                'channel_label' => $channelInfo['label'],
                'specialty' => $specialty,
                'is_guest_origin' => $isGuest,
                'is_placeholder_child' => $isPlaceholderOrigin,
                'guest_parent_name' => $parentName !== '' ? $parentName : 'Phụ huynh',
                'guest_phone' => $phone,
                'guest_child_name' => $childNameInput,
                'parent_user_id' => (int)($data['parent_user_id'] ?? 0),
                'multi_doctor_group' => $bookingGroup,
                'leg_index' => $legIndex,
                'booked_by_staff' => $createdByStaff,
                'staff_actor' => $staffActor,
                'override_reason' => trim((string)($data['override_reason'] ?? '')),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $row = self::find($id);
            if ($row) {
                $createdRows[] = $row;
            }
        }

        if (empty($createdRows)) {
            return ['error' => 'Không thể tạo phiếu hẹn khám.'];
        }

        $primary = $createdRows[0];
        $primary['group_appointments'] = $createdRows;
        $primary['group_doctors'] = array_values(array_map(fn($r) => $r['doctor'], $createdRows));
        $primary['group_slots'] = array_values(array_map(fn($r) => $r['time_range'], $createdRows));

        if (empty($data['skip_notification'])) {
            $docDesc = !empty($selectedDocs)
                ? implode(', ', array_map(fn($r) => $r['doctor'] . ' (' . $r['time_range'] . ')', $createdRows))
                : ('Nhân viên tự sắp xếp (' . $primary['time_range'] . ')');
            NotificationModel::create([
                'title' => 'Đặt lịch thành công cho ' . ($isPlaceholderOrigin ? ('PH ' . ($parentName ?: $phone)) : ('bé ' . $primary['patient'])),
                'content' => 'Lịch hẹn ngày ' . $primary['date'] . ' - ' . $docDesc . '.',
                'channel' => 'Zalo ZNS',
                'phone' => $phone,
            ]);
        }

        if ($createdByStaff) {
            WorkflowStore::appendStaffLog(
                $staffActor ?: 'Lễ tân',
                'nhan_vien',
                'Tạo lịch hẹn offline',
                ($primary['patient'] !== 'Chưa có thông tin bé' ? $primary['patient'] : $parentName) . ' (' . $phone . ')',
                $primary['date'] . ' · ' . $primary['time_range'] . ' · ' . $primary['appointment_type']
            );
        }
        WorkflowStore::bumpSyncTick('appointment_created');
        return $primary;
    }

    public static function create(array $data): array
    {
        if (empty($data['doctors']) && !empty($data['doctor'])) {
            $docRaw = trim((string)$data['doctor']);
            if ($docRaw === '' || strtolower($docRaw) === 'any' || str_contains(mb_strtolower($docRaw), 'tự sắp xếp')) {
                $data['appointment_type'] = $data['appointment_type'] ?? 'KHAM_THUONG';
            } else {
                $data['doctors'] = [$docRaw];
            }
        }
        return self::createBookingGroup($data);
    }

    /**
     * Nhân viên xác nhận lịch hẹn đang "Chờ xác nhận": chuyển sang "Đã xác nhận".
     * Nếu phụ huynh đặt nhiều bác sĩ cùng lúc (chung booking_group), xác nhận một phiếu
     * sẽ xác nhận luôn cả nhóm, để nhân viên chỉ cần tiếp nhận một lần cho toàn bộ ca.
     */
    public static function confirm($id): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if ($appt['status'] === 'cancelled') {
            return ['error' => 'Lịch hẹn đã bị hủy, không thể xác nhận.'];
        }
        $group = trim((string)($appt['booking_group'] ?? ''));
        $dbIds = [(int)$appt['db_id']];
        if ($group !== '') {
            foreach (Database::fetchAll("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen IN ('CHO_XAC_NHAN','DA_XAC_NHAN')", [$group]) as $r) {
                $dbIds[] = (int)$r['ma_phieu_hen_id'];
            }
            $dbIds = array_values(array_unique($dbIds));
        }
        $doctors = [];
        foreach ($dbIds as $dbId) {
            Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_XAC_NHAN' WHERE ma_phieu_hen_id=?", [$dbId]);
            $row = self::find($dbId);
            if ($row) {
                $doctors[] = $row['doctor'];
            }
        }
        WorkflowStore::bumpSyncTick('appointment_confirmed');
        $updated = self::find($appt['db_id']) ?? $appt;
        $updated['group_doctors'] = array_values(array_unique($doctors));
        $updated['group_count'] = count($dbIds);
        return $updated;
    }

    public static function cancel($id, ?string $reason = null, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (!empty($options['is_customer'])) {
            $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
            if (!$guard['allowed']) {
                return ['error' => $guard['reason']];
            }
        }
        if (in_array($appt['workflow_status'], ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return ['error' => 'Ca khám đang diễn ra hoặc đã hoàn tất, không thể hủy lịch.'];
        }

        $cancelReason = trim((string)$reason) !== '' ? trim((string)$reason) : (!empty($options['no_show']) ? 'Khách vắng mặt' : 'Khách hàng / nhân viên hủy lịch');
        $targetIds = [(int)$appt['db_id']];
        if (!empty($appt['booking_group']) && empty($options['single_only'])) {
            foreach (Database::fetchAll("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen NOT IN ('HOAN_TAT','DA_HUY')", [$appt['booking_group']]) as $r) {
                $targetIds[] = (int)$r['ma_phieu_hen_id'];
            }
            $targetIds = array_values(array_unique($targetIds));
        }

        foreach ($targetIds as $dbId) {
            Database::execute(
                "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy=? WHERE ma_phieu_hen_id=?",
                [$cancelReason, $dbId]
            );
            WorkflowStore::patchMeta('wf_appt_' . $dbId, [
                'cancelled_at' => date('Y-m-d H:i:s'),
                'cancelled_by' => $options['actor'] ?? (!empty($options['is_customer']) ? 'customer' : 'staff'),
                'no_show' => !empty($options['no_show']),
                'customer_updated_at' => !empty($options['is_customer']) ? date('d/m/Y H:i') : ($appt['customer_updated_at'] ?? ''),
            ]);
        }

        if (!empty($options['staff_actor']) && empty($options['skip_individual_log'])) {
            WorkflowStore::appendStaffLog(
                (string)$options['staff_actor'],
                'nhan_vien',
                !empty($options['no_show']) ? 'Đánh dấu vắng mặt' : 'Hủy lịch hẹn',
                $appt['patient'] . ' (' . $appt['phone'] . ')',
                $appt['date'] . ' · ' . $appt['time_range'] . ' — Lý do: ' . $cancelReason
            );
        }
        WorkflowStore::bumpSyncTick('appointment_cancelled');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function bulkCancel(array $ids, string $reason, array $options = []): array
    {
        $cancelledCount = 0;
        foreach ($ids as $id) {
            $res = self::cancel($id, $reason, array_merge($options, ['single_only' => true, 'skip_individual_log' => true]));
            if (empty($res['error'])) {
                $cancelledCount++;
            }
        }
        if ($cancelledCount > 0 && !empty($options['staff_actor'])) {
            WorkflowStore::appendStaffLog(
                (string)$options['staff_actor'],
                'nhan_vien',
                'Hủy hàng loạt lịch rác / chưa đến',
                "{$cancelledCount} lịch hẹn",
                'Lý do: ' . $reason
            );
        }
        WorkflowStore::bumpSyncTick('appointment_bulk_cancelled');
        return ['ok' => true, 'count' => $cancelledCount];
    }

    public static function reschedule($id, $date, $time, array $options = []): array
    {
        if (empty($date) || empty($time)) {
            return ['error' => 'Vui lòng chọn ngày và giờ mới.'];
        }
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (!empty($options['is_customer'])) {
            $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
            if (!$guard['allowed']) {
                return ['error' => $guard['reason']];
            }
        }

        $groupIds = [(int)$appt['db_id']];
        $docIds = [];
        if (!empty($appt['booking_group'])) {
            $gRows = Database::fetchAll(
                "SELECT ma_phieu_hen_id, ma_bac_si_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen != 'DA_HUY' ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
                [$appt['booking_group']]
            );
            if (!empty($gRows)) {
                $groupIds = array_map(fn($x) => (int)$x['ma_phieu_hen_id'], $gRows);
                $docIds = array_values(array_filter(array_map(fn($x) => (int)($x['ma_bac_si_id'] ?? 0), $gRows)));
            }
        } elseif (!empty($appt['doctor_id'])) {
            $docIds = [(int)$appt['doctor_id']];
        }

        if (!empty($options['doctors']) && is_array($options['doctors'])) {
            $resolved = WorkflowStore::resolveDoctorListFromInput($options['doctors']);
            $docIds = array_column($resolved, 'id');
        }

        $hinhThuc = isset($options['appointment_type'])
            ? self::mapHinhThucKham((string)$options['appointment_type'])
            : ($appt['hinh_thuc_kham'] ?? 'DICH_DANH_BAC_SI');
        if ($hinhThuc === 'KHAM_THUONG') {
            $docIds = [];
        }

        $planRes = WorkflowStore::validateAndPlanBookingSlots(
            (string)$date,
            (string)$time,
            $docIds,
            (string)($options['specialty'] ?? $appt['specialty'] ?? ''),
            (int)$appt['db_id'],
            $groupIds
        );
        if (empty($planRes['ok'])) {
            return ['error' => $planRes['error'] ?? 'Khung giờ mới không khả dụng.'];
        }

        $dateIso = $planRes['date_iso'];
        $legs = !empty($docIds) ? $planRes['plan'] : [null];

        foreach ($legs as $idx => $leg) {
            $targetDbId = $groupIds[$idx] ?? null;
            $slotTimeDb = ($leg ? (string)$leg['time_start'] : substr((string)$time, 0, 5)) . ':00';
            $docId = $leg ? (int)$leg['doctor_id'] : null;
            $roomId = ($leg && !empty($leg['room'])) ? ClinicService::getRoomIdByLabel((string)$leg['room']) : null;
            if ($targetDbId) {
                $extraSets = "ngay_hen_kham=?, khung_gio_hen=?, hinh_thuc_kham=?, ma_bac_si_id=?, ma_buong_kham_id=?, trang_thai_lich_hen='DA_XAC_NHAN', ly_do_huy=NULL";
                Database::execute("UPDATE phieu_hen_kham SET {$extraSets} WHERE ma_phieu_hen_id=?", [$dateIso, $slotTimeDb, $hinhThuc, $docId, $roomId, $targetDbId]);
                Database::execute("UPDATE hang_doi_kham_benh SET ma_phieu_hen_id=NULL WHERE ma_phieu_hen_id=? AND trang_thai='cancelled'", [$targetDbId]);

                $metaPatch = [
                    'no_show' => false,
                    'cancelled_from_queue' => false,
                    'arrived_at' => '',
                    'vitals_completed' => false,
                    'queue_number' => '',
                    'reschedule_count' => (int)($appt['reschedule_count'] ?? 0) + 1,
                    'last_rescheduled_at' => date('Y-m-d H:i:s'),
                ];
                if (!empty($options['is_customer'])) {
                    $metaPatch['customer_updated_at'] = date('d/m/Y H:i');
                }
                if (array_key_exists('specialty', $options)) {
                    $metaPatch['specialty'] = trim((string)$options['specialty']);
                }
                WorkflowStore::patchMeta('wf_appt_' . $targetDbId, $metaPatch);
            }
        }

        if (array_key_exists('notes', $options)) {
            $newNote = trim((string)$options['notes']);
            Database::execute("UPDATE phieu_hen_kham SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=?", [$newNote !== '' ? $newNote : null, $appt['db_id']]);
        }

        if (!empty($options['staff_actor'])) {
            WorkflowStore::appendStaffLog(
                (string)$options['staff_actor'],
                'nhan_vien',
                'Đổi lịch / hoàn tác lịch hẹn',
                $appt['patient'] . ' (' . $appt['phone'] . ')',
                'Sang ' . ClinicService::toVnDate($dateIso) . ' · ' . substr((string)$time, 0, 5)
            );
        }

        NotificationModel::create([
            'title' => 'Đã cập nhật giờ khám cho ' . ($appt['patient'] !== 'Chưa có thông tin bé' ? 'bé ' . $appt['patient'] : $appt['parent_name']),
            'content' => 'Lịch hẹn mới: ' . WorkflowStore::formatSlotLabel(substr((string)$time, 0, 5)) . ' ngày ' . ClinicService::toVnDate($dateIso) . '.',
            'channel' => 'Zalo ZNS',
            'phone' => $appt['phone'],
        ]);
        WorkflowStore::bumpSyncTick('appointment_rescheduled');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function restore($id, ?string $newDate = null, ?string $newTime = null, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn cần hoàn tác.'];
        }
        $targetDate = trim((string)($newDate ?: $appt['date_iso']));
        $targetTime = trim((string)($newTime ?: $appt['time']));
        if (!$appt['is_placeholder_child'] && !empty($appt['patient_id'])) {
            $conflicts = WorkflowStore::findOpenAppointmentsForChild((int)$appt['patient_id'], (int)$appt['db_id']);
            if (!empty($conflicts)) {
                return [
                    'error' => "Bé {$appt['patient']} hiện đang có lịch hẹn khác chưa hoàn tất ngày {$conflicts[0]['date']} ({$conflicts[0]['slot_label']}). Vui lòng hủy lịch kia trước hoặc sửa trực tiếp lịch kia.",
                ];
            }
        }
        return self::reschedule($appt['db_id'], $targetDate, $targetTime, array_merge($options, [
            'staff_actor' => $options['staff_actor'] ?? 'Lễ tân',
        ]));
    }

    public static function confirmGuest($id, array $data): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if ($appt['status'] === 'cancelled') {
            return ['error' => 'Lịch hẹn đã bị hủy.'];
        }
        $childName = trim((string)($data['patient'] ?? ''));
        if ($childName === '') {
            return ['error' => 'Vui lòng nhập họ tên của Bé.'];
        }
        if ((int)($appt['patient_id'] ?? 0) > 0) {
            WorkflowStore::promotePlaceholderPatient((int)$appt['patient_id'], [
                'name' => $childName,
                'dob' => $data['dob'] ?? date('Y-m-d', strtotime('-2 years')),
                'gender' => $data['gender'] ?? 'Nam',
                'parent_name' => $data['parent_name'] ?? $appt['parent_name'],
                'phone' => $data['phone'] ?? $appt['phone'],
            ]);
        }
        return self::update($appt['db_id'], $data);
    }

    public static function update($id, array $data): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (in_array($appt['workflow_status'], ['cho_thanh_toan', 'da_thanh_toan', 'da_huy', 'da_huy_luot'], true)) {
            return ['error' => 'Lịch hẹn đã kết thúc hoặc hủy, không thể sửa.'];
        }

        $date = trim((string)($data['date'] ?? '')) ?: $appt['date_iso'];
        $time = trim((string)($data['time'] ?? '')) ?: $appt['time'];
        $dateIso = ClinicService::toIsoDate($date) ?: $appt['date_iso'];
        $timeShort = substr($time, 0, 5);
        $slotChanged = ($dateIso !== $appt['date_iso']) || ($timeShort !== $appt['time']);

        $hinhThuc = isset($data['appointment_type']) && trim((string)$data['appointment_type']) !== ''
            ? self::mapHinhThucKham((string)$data['appointment_type'])
            : ($appt['hinh_thuc_kham'] ?? 'DICH_DANH_BAC_SI');
        $specialty = array_key_exists('specialty', $data) ? trim((string)$data['specialty']) : $appt['specialty'];

        $doctorRaw = trim((string)($data['doctor'] ?? ''));
        $isUnassignedDoc = ($hinhThuc === 'KHAM_THUONG' && ($doctorRaw === '' || strtolower($doctorRaw) === 'any' || str_contains(mb_strtolower($doctorRaw), 'tự sắp xếp') || str_contains(mb_strtolower($doctorRaw), 'chưa gán')));

        $docId = $appt['doctor_id'] ?: null;
        $roomId = $appt['room'] ? ClinicService::getRoomIdByLabel($appt['room']) : null;
        $docChanged = false;

        if ($isUnassignedDoc) {
            $docChanged = ($docId !== null);
            $docId = null;
            $roomId = null;
        } elseif ($doctorRaw !== '' && !str_contains(mb_strtolower($doctorRaw), 'chưa gán') && !str_contains(mb_strtolower($doctorRaw), 'tự sắp xếp')) {
            $docProf = ClinicService::resolveDoctorProfile($doctorRaw);
            if ($docProf) {
                $docChanged = ((int)$docProf['id'] !== (int)$docId);
                $docId = (int)$docProf['id'];
                $roomId = ClinicService::getRoomIdByLabel($data['room'] ?? $docProf['room']);
            }
        }

        if ($docChanged && $appt['workflow_status'] === 'dang_kham') {
            return ['error' => 'Ca hẹn đang được bác sĩ thăm khám trực tiếp, không thể đổi bác sĩ lúc này.'];
        }

        if ($slotChanged || $docChanged) {
            $checkDocs = ($docId && !$isUnassignedDoc) ? [$docId] : [];
            $planRes = WorkflowStore::validateAndPlanBookingSlots($dateIso, $timeShort, $checkDocs, $specialty, (int)$appt['db_id']);
            if (empty($planRes['ok'])) {
                return ['error' => $planRes['error'] ?? 'Khung giờ hoặc bác sĩ không khả dụng.'];
            }
        }

        $reason = array_key_exists('reason', $data) ? trim((string)$data['reason']) : $appt['reason'];
        $notes = array_key_exists('notes', $data) ? trim((string)$data['notes']) : $appt['customer_note'];

        Database::execute(
            "UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=?, hinh_thuc_kham=?, ngay_hen_kham=?, khung_gio_hen=?, trieu_chung_ban_dau=?, ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=?",
            [$docId, $roomId, $hinhThuc, $dateIso, $timeShort . ':00', $reason, $notes !== '' ? $notes : null, $appt['db_id']]
        );

        $metaPatch = ['specialty' => $specialty];
        if (!empty($data['is_customer'])) {
            $metaPatch['customer_updated_at'] = date('d/m/Y H:i');
        }
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], $metaPatch);

        $patName = trim((string)($data['patient'] ?? ''));
        $parName = trim((string)($data['parent_name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $dob = trim((string)($data['dob'] ?? ''));
        $gender = trim((string)($data['gender'] ?? ''));
        $existingPatId = (int)($appt['patient_id'] ?? 0);

        if ($patName !== '' && ($existingPatId <= 0 || !empty($appt['is_placeholder_child']))) {
            if ($existingPatId <= 0) {
                $createdPat = PatientModel::create([
                    'name' => $patName,
                    'dob' => $dob !== '' ? $dob : date('Y-m-d', strtotime('-2 years')),
                    'gender' => $gender !== '' ? $gender : 'Nam',
                    'guardian' => $parName !== '' ? $parName : ($appt['parent_name'] ?: 'Phụ huynh'),
                    'guardian_phone' => $phone !== '' ? $phone : $appt['phone'],
                ]);
                if (!empty($createdPat['error'])) {
                    return ['error' => $createdPat['error']];
                }
                $newPatId = (int)($createdPat['id'] ?? 0);
                if ($newPatId > 0) {
                    if (!empty($appt['booking_group'])) {
                        Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_nhom_dat_lich = ?", [$newPatId, $appt['booking_group']]);
                    } else {
                        Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_phieu_hen_id = ?", [$newPatId, (int)$appt['db_id']]);
                    }
                    WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], ['is_placeholder_child' => false]);
                }
            } else {
                WorkflowStore::promotePlaceholderPatient($existingPatId, [
                    'name' => $patName,
                    'dob' => $dob !== '' ? $dob : date('Y-m-d', strtotime('-2 years')),
                    'gender' => $gender !== '' ? $gender : 'Nam',
                    'parent_name' => $parName !== '' ? $parName : $appt['parent_name'],
                    'phone' => $phone !== '' ? $phone : $appt['phone'],
                ]);
                WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], ['is_placeholder_child' => false]);
            }
        } elseif ($patName !== '' && empty($appt['is_placeholder_child']) && $existingPatId > 0) {
            PatientModel::update($existingPatId, array_filter([
                'name' => $patName,
                'guardian' => $parName,
                'guardian_phone' => $phone,
                'dob' => $dob,
                'gender' => $gender,
            ], fn($v) => $v !== ''));
        } elseif ($parName !== '' || $phone !== '') {
            if ($existingPatId > 0) {
                Database::execute(
                    "UPDATE ho_so_benh_nhi SET ho_ten_nguoi_giam_ho=?, so_dien_thoai_tra_cuu=? WHERE ma_benh_nhi_id=?",
                    [$parName !== '' ? $parName : $appt['parent_name'], $phone !== '' ? $phone : $appt['phone'], $existingPatId]
                );
            } else {
                WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], [
                    'guest_parent_name' => $parName !== '' ? $parName : $appt['parent_name'],
                    'guest_phone' => $phone !== '' ? $phone : $appt['phone'],
                ]);
            }
        }

        if (!empty($data['staff_actor'])) {
            WorkflowStore::appendStaffLog(
                (string)$data['staff_actor'],
                'nhan_vien',
                'Sửa lịch hẹn',
                $appt['patient'] . ' (' . $appt['phone'] . ')',
                ClinicService::toVnDate($dateIso) . ' · ' . $timeShort
            );
        }
        WorkflowStore::bumpSyncTick('appointment_updated');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function markArrived($id, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if ($appt['status'] === 'cancelled') {
            return ['error' => 'Lịch hẹn đã bị hủy hoặc vắng mặt. Nếu khách quay lại, vui lòng chọn [Tiếp nhận lại].'];
        }
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], [
            'arrived_at' => date('Y-m-d H:i:s'),
            'no_show' => false,
            'early_checkin_note' => trim((string)($options['early_note'] ?? '')),
        ]);
        if (!empty($options['staff_actor'])) {
            WorkflowStore::appendStaffLog(
                (string)$options['staff_actor'],
                'nhan_vien',
                'Đánh dấu khách đã đến quầy',
                $appt['patient'] . ' (' . $appt['phone'] . ')',
                'Chuyển sang [Đã đến - Thiếu thông tin] để hoàn thiện LT-08 & LT-09'
            );
        }
        WorkflowStore::bumpSyncTick('appointment_arrived');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function checkIn($id): ?array
    {
        $res = self::markArrived($id);
        return empty($res['error']) ? $res : null;
    }

    public static function start($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) {
            return null;
        }
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DANG_KHAM' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        WorkflowStore::bumpSyncTick('appointment_started');
        return self::find($appt['db_id']);
    }

    public static function complete($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) {
            return null;
        }
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='HOAN_TAT' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        WorkflowStore::bumpSyncTick('appointment_completed');
        return self::find($appt['db_id']);
    }

    public static function setPriority($id, bool $flag, ?string $reason = null): ?array
    {
        return self::find($id);
    }

    public static function assignRoom($id, string $room): ?array
    {
        $appt = self::find($id);
        if (!$appt) {
            return null;
        }
        $roomId = ClinicService::getRoomIdByLabel($room);
        Database::execute("UPDATE phieu_hen_kham SET ma_buong_kham_id=? WHERE ma_phieu_hen_id=?", [$roomId, $appt['db_id']]);
        WorkflowStore::bumpSyncTick('appointment_room_assigned');
        return self::find($appt['db_id']);
    }

    public static function assignDoctor($id, string $doctorName, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (in_array($appt['workflow_status'], ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan', 'da_huy', 'da_huy_luot'], true)) {
            return ['error' => 'Lịch hẹn đã vào khám hoặc đã kết thúc, không thể đổi bác sĩ.'];
        }
        $docProf = self::resolveDoctorProfile($doctorName);
        if (!$docProf) {
            return ['error' => 'Không tìm thấy bác sĩ trong hệ thống.'];
        }
        $force = !empty($options['force_override']);
        if (!$force && ($docProf['status'] === 'off')) {
            return ['error' => $docProf['name'] . ' hiện đang tạm nghỉ.', 'code' => 'SLOT_CONFLICT'];
        }
        if (!$force && self::isSlotTaken($docProf['name'], $appt['date'], $appt['time'], $appt['id'])) {
            return ['error' => $docProf['name'] . ' đã có lịch trùng giờ.', 'code' => 'SLOT_CONFLICT'];
        }
        $roomCode = !empty($options['room']) ? trim((string)$options['room']) : $docProf['current_room'];
        $roomId = ClinicService::getRoomIdByLabel($roomCode);

        Database::execute("UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=?", [$docProf['id'], $roomId, $appt['db_id']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=? AND trang_thai_ca!='HOAN_TAT'", [$docProf['id'], $roomId, $appt['db_id']]);
        Database::execute("UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=? AND trang_thai NOT IN ('completed','cancelled')", [$docProf['id'], $roomId, $appt['db_id']]);

        if (!isset($options['notify']) || $options['notify']) {
            NotificationModel::create([
                'title' => 'Phân công bác sĩ cho lịch hẹn',
                'content' => 'Lịch hẹn của bé ' . $appt['patient'] . ' lúc ' . $appt['time_range'] . ' ngày ' . $appt['date'] . ' đã được phân công ' . $docProf['name'] . ' (' . $roomCode . ').',
                'channel' => 'Zalo ZNS',
                'phone' => $appt['phone'],
            ]);
        }
        WorkflowStore::bumpSyncTick('appointment_doctor_assigned');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function reassignDoctor($id, string $doctor, ?string $newRoom = null): array
    {
        return self::assignDoctor($id, $doctor, [
            'room' => $newRoom,
            'force_override' => true,
            'reason' => 'Điều phối thay thế bác sĩ nghỉ',
        ]);
    }
}
