<?php
/**
 * AppointmentModel - Quản lý Lịch hẹn khám đồng bộ đa vai trò trên SQL PDO.
 */
class AppointmentModel
{
    const STATUS_TEXT = [
        'waiting' => 'Chờ vào khám',
        'checked_in' => 'Đã đến phòng khám',
        'in_progress' => 'Đang khám',
        'completed' => 'Đã khám xong',
        'cancelled' => 'Đã hủy lịch',
    ];

    private static function mapDbStatus(string $dbStatus): string
    {
        return match ($dbStatus) {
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

    private static function formatRow(array $r): array
    {
        $st = self::mapDbStatus((string)$r['trang_thai_lich_hen']);
        $kenh = match ($r['kenh_dat_lich'] ?? 'WEB_ONLINE') {
            'TRO_LY_AI' => 'AI đặt lịch giúp',
            'TAI_QUAY_OFFLINE' => 'Trực tiếp tại quầy',
            default => 'Đặt lịch online',
        };
        return [
            'db_id' => (int)$r['ma_phieu_hen_id'],
            'stt' => sprintf('%02d', (int)($r['so_thu_tu_tiep_don'] ?? $r['ma_phieu_hen_id'])),
            'id' => $r['ma_dat_lich_checkin'],
            'patient_id' => (int)$r['ma_benh_nhi_id'],
            'patient' => $r['ho_va_ten_cua_be'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'age' => ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'weight' => (string)(float)$r['can_nang_kg'],
            'doctor' => $r['doctor_name'] ?? 'Đang phân công',
            'date' => ClinicService::toVnDate($r['ngay_hen_kham']),
            'date_iso' => $r['ngay_hen_kham'],
            'time' => substr((string)$r['khung_gio_hen'], 0, 5),
            'room' => $r['room_code'] ?? ($r['ten_buong_kham'] ?? 'Đang phân phòng'),
            'room_name' => $r['ten_buong_kham'] ?? 'Đang phân phòng',
            'type' => $kenh,
            'type_class' => $kenh === 'Đặt lịch online' ? 'primary' : 'info',
            'status' => $st,
            'status_text' => self::STATUS_TEXT[$st] ?? 'Chờ vào khám',
            'reason' => $r['trieu_chung_ban_dau'] ?? '',
            'notes' => $r['ghi_chu_khach_hang'] ?? ($r['ly_do_uu_tien'] ?? ''),
            'customer_note' => $r['ghi_chu_khach_hang'] ?? '',
            'priority_reason' => $r['ly_do_uu_tien'] ?? '',
            'cancel_reason' => $r['ly_do_huy'] ?? '',
            'priority' => !empty($r['muc_do_uu_tien']),
            'created_at' => ClinicService::formatVnDateTime($r['thoi_diem_dat_lich']),
        ];
    }

    public static function all(array $filters = []): array
    {
        $rows = Database::fetchAll(
            "SELECT p.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh, b.can_nang_kg,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM phieu_hen_kham p
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             ORDER BY p.ngay_hen_kham DESC, p.khung_gio_hen DESC, p.ma_phieu_hen_id DESC"
        );
        $list = array_map([self::class, 'formatRow'], $rows);
        if (!empty($filters['phone'])) {
            $list = array_values(array_filter($list, fn($r) => $r['phone'] === $filters['phone']));
        }
        if (!empty($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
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
            "SELECT p.*, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh, b.can_nang_kg,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM phieu_hen_kham p
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             WHERE {$where} LIMIT 1",
            [$param]
        );
        return $row ? self::formatRow($row) : null;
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
        $settings = ClinicService::getSettings();
        $slotMinutes = max(5, min(60, (int)($settings['slot_minutes'] ?? 15)));
        $stepSeconds = $slotMinutes * 60;
        $ranges = ($preferredPeriod === 'afternoon') ? [['13:30', '17:00'], ['08:00', '11:30']] : [['08:00', '11:30'], ['13:30', '17:00']];
        $isToday = (ClinicService::toVnDate($vnDate) === date('d/m/Y'));
        $nowTime = date('H:i');

        foreach ($ranges as [$rStart, $rEnd]) {
            for ($t = strtotime($rStart); $t < strtotime($rEnd); $t += $stepSeconds) {
                $slot = date('H:i', $t);
                if ($isToday && $slot <= $nowTime) {
                    continue;
                }
                if (!self::isSlotTaken($doctor, $vnDate, $slot)) {
                    return $slot;
                }
            }
        }
        return ($preferredPeriod === 'afternoon') ? '13:30' : '08:00';
    }

    public static function nextFreeSlot($doctor, $vnDate): string
    {
        return self::findFirstAvailableSlot($doctor, $vnDate, 'morning');
    }

    public static function create(array $data): array
    {
        foreach (['patient', 'phone', 'doctor', 'date', 'time'] as $field) {
            if (empty($data[$field])) {
                return ['error' => 'Vui lòng điền đầy đủ thông tin đặt lịch (bệnh nhi, SĐT, bác sĩ, ngày, giờ).'];
            }
        }
        if (empty($data['force_override']) && self::isSlotTaken($data['doctor'], $data['date'], $data['time'])) {
            return ['error' => 'Khung giờ này của bác sĩ đã có người đặt. Vui lòng chọn khung giờ khác.'];
        }
        $pid = !empty($data['patient_id']) ? (int)$data['patient_id'] : 0;
        if ($pid <= 0) {
            foreach (PatientModel::searchByPhone($data['phone']) as $c) {
                if (mb_strtolower(trim($c['name']), 'UTF-8') === mb_strtolower(trim($data['patient']), 'UTF-8')) {
                    $pid = (int)$c['id'];
                    break;
                }
            }
        }
        if ($pid <= 0) {
            $newPat = PatientModel::create([
                'name' => $data['patient'],
                'dob' => date('Y-m-d', strtotime('-2 years')),
                'weight' => $data['weight'] ?? '12.0',
                'guardian' => $data['parent_name'] ?? 'Phụ huynh',
                'guardian_phone' => $data['phone'],
            ]);
            $pid = (int)($newPat['id'] ?? 1);
        }

        $docProf = ClinicService::resolveDoctorProfile($data['doctor']);
        $roomCode = trim((string)($data['room'] ?? '')) ?: $docProf['room'];
        $roomId = ClinicService::getRoomIdByLabel($roomCode);
        $dateIso = ClinicService::toIsoDate($data['date']) ?: date('Y-m-d');
        $timeDb = substr(trim((string)$data['time']), 0, 5) . ':00';

        $typeRaw = mb_strtolower((string)($data['type'] ?? ''), 'UTF-8');
        $kenh = str_contains($typeRaw, 'ai') ? 'TRO_LY_AI' : (str_contains($typeRaw, 'quầy') || str_contains($typeRaw, 'trực tiếp') ? 'TAI_QUAY_OFFLINE' : 'WEB_ONLINE');
        $code = 'BOOK-' . rand(1000, 9999);
        while (Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ma_dat_lich_checkin=?", [$code]) > 0) {
            $code = 'BOOK-' . rand(1000, 9999);
        }
        $stt = ((int)Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ngay_hen_kham=?", [$dateIso])) + 1;

        $custNote = trim((string)($data['notes'] ?? ($data['customer_note'] ?? '')));
        $prioFlag = !empty($data['priority']) ? 1 : 0;
        $prioReason = trim((string)($data['priority_reason'] ?? ''));

        $id = Database::insert(
            "INSERT INTO phieu_hen_kham (ma_dat_lich_checkin, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, kenh_dat_lich, hinh_thuc_kham, ngay_hen_kham, khung_gio_hen, trieu_chung_ban_dau, ghi_chu_khach_hang, muc_do_uu_tien, ly_do_uu_tien, so_thu_tu_tiep_don, trang_thai_lich_hen, thoi_diem_dat_lich)
             VALUES (?, ?, ?, ?, ?, 'DICH_DANH_BAC_SI', ?, ?, ?, ?, ?, ?, ?, 'DA_XAC_NHAN', ?)",
            [$code, $pid, $docProf['id'], $roomId, $kenh, $dateIso, $timeDb, trim((string)($data['reason'] ?? '')), $custNote !== '' ? $custNote : null, $prioFlag, $prioReason !== '' ? $prioReason : null, $stt, date('Y-m-d H:i:s')]
        );
        $created = self::find($id);

        if ($dateIso === date('Y-m-d') && empty($data['skip_clinical_sync'])) {
            ClinicService::ensureClinicalCaseForVisit([
                'appointment_id' => $code,
                'patient_id' => $pid,
                'patient_name' => $data['patient'],
                'phone' => $data['phone'],
                'doctor' => $docProf['name'],
                'room' => $roomCode,
                'symptoms' => trim((string)($data['reason'] ?? '')),
                'customer_note' => $custNote,
                'priority_reason' => $prioReason,
            ]);
        }

        if (empty($data['skip_notification'])) {
            NotificationModel::create([
                'title' => 'Xác nhận lịch hẹn ' . $code . ' cho bé ' . $data['patient'],
                'content' => 'Lịch khám với ' . $docProf['name'] . ' lúc ' . substr($timeDb, 0, 5) . ' ngày ' . ClinicService::toVnDate($dateIso) . ' tại ' . $roomCode . '.',
                'channel' => 'Zalo ZNS',
                'phone' => $data['phone'],
            ]);
        }

        return $created ?? ['id' => $code];
    }

    public static function cancel($id, ?string $reason = null): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if ($appt['status'] === 'completed') {
            return ['error' => 'Lịch hẹn đã khám xong, không thể hủy.'];
        }
        Database::execute(
            "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy=? WHERE ma_phieu_hen_id=?",
            [$reason ?: 'Khách hàng / nhân viên hủy lịch', $appt['db_id']]
        );
        NotificationModel::create([
            'title' => 'Đã hủy lịch hẹn ' . $appt['id'],
            'content' => 'Lịch hẹn của bé ' . $appt['patient'] . ' lúc ' . $appt['time'] . ' ngày ' . $appt['date'] . ' đã được hủy.',
            'channel' => 'SMS',
            'phone' => $appt['phone'],
        ]);
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function reschedule($id, $date, $time): array
    {
        if (empty($date) || empty($time)) {
            return ['error' => 'Vui lòng chọn ngày và giờ mới.'];
        }
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (self::isSlotTaken($appt['doctor'], $date, $time, $appt['id'])) {
            return ['error' => 'Khung giờ mới đã có người đặt. Vui lòng chọn khung giờ khác.'];
        }
        $dateIso = ClinicService::toIsoDate($date) ?: date('Y-m-d');
        $timeDb = substr(trim((string)$time), 0, 5) . ':00';
        Database::execute(
            "UPDATE phieu_hen_kham SET ngay_hen_kham=?, khung_gio_hen=?, trang_thai_lich_hen='DA_XAC_NHAN' WHERE ma_phieu_hen_id=?",
            [$dateIso, $timeDb, $appt['db_id']]
        );
        NotificationModel::create([
            'title' => 'Đã dời lịch hẹn ' . $appt['id'],
            'content' => 'Lịch khám của bé ' . $appt['patient'] . ' đã chuyển sang ' . substr($timeDb, 0, 5) . ' ngày ' . ClinicService::toVnDate($dateIso) . '.',
            'channel' => 'Zalo ZNS',
            'phone' => $appt['phone'],
        ]);
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function update($id, array $data): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (in_array($appt['status'], ['completed', 'cancelled'], true)) {
            return ['error' => 'Lịch hẹn đã hoàn tất hoặc hủy, không thể sửa.'];
        }
        $doctor = trim((string)($data['doctor'] ?? '')) ?: $appt['doctor'];
        $date = trim((string)($data['date'] ?? '')) ?: $appt['date'];
        $time = trim((string)($data['time'] ?? '')) ?: $appt['time'];
        $docChanged = !ClinicService::isSameDoctor($doctor, $appt['doctor']);
        $slotChanged = $docChanged || $date !== $appt['date'] || $time !== $appt['time'];

        if ($docChanged && $appt['status'] === 'in_progress') {
            return ['error' => 'Ca hẹn đang được bác sĩ thăm khám trực tiếp, không thể đổi bác sĩ lúc này.'];
        }
        if ($slotChanged && empty($data['force_override']) && self::isSlotTaken($doctor, $date, $time, $appt['id'])) {
            return ['error' => "Khung giờ {$time} ngày {$date} của {$doctor} đã có người đặt.", 'code' => 'SLOT_CONFLICT'];
        }

        $docProf = ClinicService::resolveDoctorProfile($doctor);
        $roomId = ClinicService::getRoomIdByLabel($data['room'] ?? $docProf['room']);
        $dateIso = ClinicService::toIsoDate($date) ?: $appt['date_iso'];
        $timeDb = substr($time, 0, 5) . ':00';

        Database::execute(
            "UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=?, ngay_hen_kham=?, khung_gio_hen=?, trieu_chung_ban_dau=? WHERE ma_phieu_hen_id=?",
            [$docProf['id'], $roomId, $dateIso, $timeDb, $data['reason'] ?? $appt['reason'], $appt['db_id']]
        );
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function checkIn($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) {
            return null;
        }
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        ClinicService::ensureClinicalCaseForVisit([
            'appointment_id' => $appt['id'],
            'patient_id' => $appt['patient_id'],
            'patient_name' => $appt['patient'],
            'phone' => $appt['phone'],
            'doctor' => $appt['doctor'],
            'room' => $appt['room'],
            'symptoms' => $appt['reason'] ?? '',
            'customer_note' => $appt['customer_note'] ?? '',
            'priority_reason' => $appt['priority_reason'] ?? '',
        ]);
        return self::find($appt['db_id']);
    }

    public static function start($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) return null;
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DANG_KHAM' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        return self::find($appt['db_id']);
    }

    public static function complete($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) return null;
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='HOAN_TAT' WHERE ma_phieu_hen_id=?", [$appt['db_id']]);
        return self::find($appt['db_id']);
    }

    public static function setPriority($id, bool $flag, ?string $reason = null): ?array
    {
        $appt = self::find($id);
        if (!$appt) return null;
        Database::execute("UPDATE phieu_hen_kham SET muc_do_uu_tien=?, ly_do_uu_tien=? WHERE ma_phieu_hen_id=?", [$flag ? 1 : 0, $reason, $appt['db_id']]);
        return self::find($appt['db_id']);
    }

    public static function assignRoom($id, string $room): ?array
    {
        $appt = self::find($id);
        if (!$appt) return null;
        $roomId = ClinicService::getRoomIdByLabel($room);
        Database::execute("UPDATE phieu_hen_kham SET ma_buong_kham_id=? WHERE ma_phieu_hen_id=?", [$roomId, $appt['db_id']]);
        return self::find($appt['db_id']);
    }

    public static function assignDoctor($id, string $doctorName, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.'];
        }
        if (in_array($appt['status'], ['completed', 'cancelled'], true)) {
            return ['error' => 'Lịch hẹn đã kết thúc hoặc hủy, không thể phân công.'];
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
                'title' => 'Phân công bác sĩ cho lịch hẹn ' . $appt['id'],
                'content' => 'Lịch hẹn của bé ' . $appt['patient'] . ' lúc ' . $appt['time'] . ' ngày ' . $appt['date'] . ' đã phân công cho ' . $docProf['name'] . ' (' . $roomCode . ').',
                'channel' => 'Zalo ZNS',
                'phone' => $appt['phone'],
            ]);
        }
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
