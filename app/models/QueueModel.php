<?php
/**
 * QueueModel - Hàng đợi tiếp đón tại phòng khám trên SQL PDO.
 */
class QueueModel
{
    private static function formatRow(array $r): array
    {
        $st = match ($r['trang_thai'] ?? 'waiting') {
            'completed' => 'done',
            'in-progress' => 'in-progress',
            'cancelled' => 'cancelled',
            default => 'waiting',
        };
        $stText = match ($st) {
            'in-progress' => 'Đang khám',
            'done' => 'Đã khám xong',
            'cancelled' => 'Đã hủy',
            default => 'Chờ khám',
        };
        $rawNum = (string)($r['so_thu_tu'] ?? '');
        if (preg_match('/(\d+)$/', $rawNum, $m)) {
            $displayStt = sprintf('%02d', (int)$m[1]);
        } else {
            $displayStt = sprintf('%02d', (int)($r['ma_hang_doi_id'] ?? 1));
        }
        return [
            'id' => (int)$r['ma_hang_doi_id'],
            'stt' => (int)$r['ma_hang_doi_id'],
            'display_stt' => $displayStt,
            'number' => $r['so_thu_tu'],
            'date' => $r['ngay_hang_doi'],
            'patient_id' => (int)$r['ma_benh_nhi_id'],
            'patient_name' => $r['ho_va_ten_cua_be'],
            'age' => ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'parent_name' => $r['ho_ten_nguoi_giam_ho'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'room' => $r['room_code'] ?? 'PK101',
            'room_name' => $r['ten_buong_kham'] ?? 'Phòng khám 01',
            'doctor' => $r['doctor_name'] ?? 'Bác sĩ Nhi khoa',
            'status' => $st,
            'status_text' => $stText,
            'confirmed' => !empty($r['da_xac_nhan']),
            'type' => $r['loai_tiep_nhan'] ?: 'Khách vãng lai',
            'time' => substr((string)$r['gio_tiep_nhan'], 0, 5),
            'wait_time' => '10 phút',
            'priority' => !empty($r['muc_do_uu_tien']),
            'priority_reason' => $r['ly_do_uu_tien'] ?? null,
        ];
    }

    public static function all(array $filters = []): array
    {
        $rows = Database::fetchAll(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             ORDER BY h.muc_do_uu_tien DESC, h.ma_hang_doi_id ASC"
        );
        $list = array_map([self::class, 'formatRow'], $rows);
        // Tự động tính lại thời gian dự kiến (estimated_time) theo từng buồng/bác sĩ:
        // nếu ca trước hoàn tất sớm, các ca chờ phía sau tự động được đẩy giờ dự kiến lên sớm theo thời gian thực.
        $slotCursorByRoom = [];
        $nowTs = time();
        foreach ($list as &$item) {
            if ($item['status'] !== 'waiting') {
                $item['estimated_time'] = $item['time'];
                continue;
            }
            $rk = $item['room'] ?: $item['doctor'];
            if (!isset($slotCursorByRoom[$rk])) {
                $checkinTs = strtotime(date('Y-m-d') . ' ' . ($item['time'] ?: date('H:i')));
                $baseTs = max($nowTs, $checkinTs ?: $nowTs);
                $slotCursorByRoom[$rk] = $baseTs;
            } else {
                $slotCursorByRoom[$rk] += 600; // +10 phút mỗi ca chờ
            }
            $item['estimated_time'] = date('H:i', $slotCursorByRoom[$rk]);
            $diffMin = max(0, (int)round(($slotCursorByRoom[$rk] - $nowTs) / 60));
            $item['wait_time'] = $diffMin <= 2 ? 'Sắp tới lượt' : ('~' . $diffMin . ' phút');
        }
        unset($item);
        if (isset($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
        }
        if (isset($filters['room'])) {
            $list = array_values(array_filter($list, fn($r) => $r['room'] === $filters['room'] || $r['room_name'] === $filters['room']));
        }
        return $list;
    }

    public static function find($number): ?array
    {
        $row = Database::fetchOne(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             WHERE h.so_thu_tu = ? LIMIT 1",
            [trim((string)$number)]
        );
        return $row ? self::formatRow($row) : null;
    }

    public static function nextDailyNumber(): string
    {
        $today = date('Y-m-d');
        $cnt = (int)Database::fetchValue("SELECT COUNT(*) FROM hang_doi_kham_benh WHERE ngay_hang_doi = ?", [$today]);
        $num = $cnt + 1;
        $code = 'STT-' . sprintf('%02d', $num);
        while (Database::fetchValue("SELECT COUNT(*) FROM hang_doi_kham_benh WHERE so_thu_tu = ?", [$code]) > 0) {
            $num++;
            $code = 'STT-' . sprintf('%02d', $num);
        }
        return $code;
    }

    public static function checkIn(array $data): array
    {
        if (empty($data['patient_name']) || empty($data['phone'])) {
            return ['error' => 'Vui lòng nhập Họ tên bé và Số điện thoại để tiếp nhận.'];
        }
        $type = $data['type'] ?? 'Khách vãng lai';
        $dailyNum = self::nextDailyNumber();

        // Lượt khám có thể gồm nhiều bác sĩ; bác sĩ đầu tiên là bác sĩ chính của số thứ tự.
        $doctorNames = [];
        foreach ((array)($data['doctors'] ?? []) as $dn) {
            $dn = trim((string)$dn);
            if ($dn !== '') $doctorNames[] = $dn;
        }
        if (empty($doctorNames)) {
            $doctorNames[] = trim((string)($data['doctor'] ?? ''));
        }
        $resolved = [];
        foreach ($doctorNames as $dn) {
            $prof = ClinicService::resolveDoctorProfile($dn);
            $resolved[(int)$prof['id']] = $prof;
        }
        $resolved = array_values($resolved);
        $docProf = $resolved[0];
        $roomCode = trim((string)($data['room'] ?? '')) ?: $docProf['room'];
        $roomId = ClinicService::getRoomIdByLabel($roomCode);

        $case = ClinicService::ensureClinicalCaseForVisit([
            'patient_id' => $data['patient_id'] ?? null,
            'patient_name' => $data['patient_name'],
            'phone' => $data['phone'],
            'parent_name' => $data['parent_name'] ?? '',
            'doctor' => $docProf['name'],
            'room' => $roomCode,
            'weight' => $data['weight'] ?? null,
            'height' => $data['height'] ?? null,
            'temp' => $data['temp'] ?? null,
            'symptoms' => $data['symptoms'] ?? ($data['reason'] ?? ''),
            'customer_note' => $data['customer_note'] ?? ($data['notes'] ?? ''),
            'priority_reason' => $data['priority_reason'] ?? '',
        ]);
        $pid = (int)($case['patient_id'] ?? 1);
        $emrId = $case['emr_id'] ?? null;
        $isPrio = ($type === 'Ưu tiên triage' || !empty($data['priority']) || !empty($data['priority_reason'])) ? 1 : 0;

        // Gắn mã nhóm khám (= số thứ tự) cho bệnh án của bác sĩ chính, rồi mở bệnh án cho các bác sĩ còn lại.
        $groupHint = [
            'weight' => $data['weight'] ?? null,
            'height' => $data['height'] ?? null,
            'temp' => $data['temp'] ?? null,
            'symptoms' => $data['symptoms'] ?? ($data['reason'] ?? ''),
            'customer_note' => $data['customer_note'] ?? ($data['notes'] ?? ''),
        ];
        if ($emrId) {
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET ma_nhom_kham=?, chi_phi_kham_bac_si=? WHERE ma_benh_an_id=?",
                [$dailyNum, (float)$docProf['price'], (int)$emrId]
            );
        }
        foreach (array_slice($resolved, 1) as $extra) {
            ClinicService::addDoctorToVisitGroup($pid, $extra['name'], $dailyNum, $groupHint + ['room' => $extra['room']]);
        }

        Database::insert(
            "INSERT INTO hang_doi_kham_benh (so_thu_tu, ma_benh_nhi_id, ma_benh_an_id, ma_bac_si_id, ma_buong_kham_id, loai_tiep_nhan, gio_tiep_nhan, muc_do_uu_tien, ly_do_uu_tien, da_xac_nhan, trang_thai, ngay_hang_doi)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting', ?)",
            [
                $dailyNum,
                $pid,
                $emrId,
                $docProf['id'],
                $roomId,
                $type,
                date('H:i:s'),
                $isPrio,
                $data['priority_reason'] ?? null,
                isset($data['confirmed']) ? ($data['confirmed'] ? 1 : 0) : 1,
                date('Y-m-d'),
            ]
        );
        return self::find($dailyNum) ?? ['number' => $dailyNum];
    }

    public static function confirm($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET da_xac_nhan = 1 WHERE so_thu_tu = ?", [$row['number']]);
        return self::find($row['number']) ?? $row;
    }

    public static function callNext($room = null): array
    {
        $rows = self::all(['status' => 'waiting']);
        if ($room) {
            $rows = array_values(array_filter($rows, fn($r) => $r['room'] === $room || $r['room_name'] === $room));
        }
        if (empty($rows)) {
            return ['error' => 'Không còn bệnh nhi nào đang chờ khám.'];
        }
        $confirmed = array_values(array_filter($rows, fn($r) => !empty($r['confirmed'])));
        $pool = !empty($confirmed) ? $confirmed : $rows;
        usort($pool, fn($a, $b) => ($b['priority'] <=> $a['priority']) ?: strcmp($a['time'], $b['time']));
        return self::start($pool[0]['number']);
    }

    public static function start($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='in-progress', da_xac_nhan=1 WHERE so_thu_tu=?", [$row['number']]);
        ClinicService::updateAppointmentStatus($row['patient_id'], 'in_progress');
        return self::find($row['number']) ?? $row;
    }

    public static function complete($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='completed' WHERE so_thu_tu=?", [$row['number']]);
        ClinicService::updateAppointmentStatus($row['patient_id'], 'completed');
        return self::find($row['number']) ?? $row;
    }

    public static function cancel($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='cancelled' WHERE so_thu_tu=?", [$row['number']]);
        if (!empty($row['patient_id'])) {
            $pid = (int)$row['patient_id'];
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', la_du_thao_nhap=0 WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT' AND DATE(thoi_diem_kham)=?",
                [$pid, date('Y-m-d')]
            );
            Database::execute(
                "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY' WHERE ma_benh_nhi_id=? AND ngay_hen_kham=? AND trang_thai_lich_hen NOT IN ('HOAN_TAT','DA_HUY')",
                [$pid, date('Y-m-d')]
            );
        }
        return self::find($row['number']) ?? $row;
    }

    public static function setPriority($number, bool $flag, ?string $reason = null): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        $prioVal = $flag ? 1 : 0;
        $reasonVal = $flag ? ($reason ?: 'Ưu tiên Triage điều phối tại quầy') : null;
        Database::execute("UPDATE hang_doi_kham_benh SET muc_do_uu_tien=?, ly_do_uu_tien=? WHERE so_thu_tu=?", [$prioVal, $reasonVal, $row['number']]);
        if (!empty($row['patient_id'])) {
            Database::execute("UPDATE phieu_hen_kham SET muc_do_uu_tien=?, ly_do_uu_tien=? WHERE ma_benh_nhi_id=? AND trang_thai_lich_hen NOT IN ('HOAN_TAT','DA_HUY')", [$prioVal, $reasonVal, $row['patient_id']]);
            Database::execute("UPDATE benh_an_dien_tu_emr SET ghi_chu_tiep_don=? WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT'", [$flag ? ('Ưu tiên Triage: ' . $reasonVal) : null, $row['patient_id']]);
        }
        return self::find($row['number']) ?? $row;
    }

    public static function assignRoom($number, string $room, ?string $doctor = null): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        $roomId = ClinicService::getRoomIdByLabel($room);
        if ($doctor) {
            $docProf = ClinicService::resolveDoctorProfile($doctor);
            Database::execute("UPDATE hang_doi_kham_benh SET ma_buong_kham_id=?, ma_bac_si_id=? WHERE so_thu_tu=?", [$roomId, $docProf['id'], $row['number']]);
            Database::execute("UPDATE benh_an_dien_tu_emr SET ma_buong_kham_id=?, ma_bac_si_id=? WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT'", [$roomId, $docProf['id'], $row['patient_id']]);
        } else {
            Database::execute("UPDATE hang_doi_kham_benh SET ma_buong_kham_id=? WHERE so_thu_tu=?", [$roomId, $row['number']]);
            Database::execute("UPDATE benh_an_dien_tu_emr SET ma_buong_kham_id=? WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT'", [$roomId, $row['patient_id']]);
        }
        return self::find($row['number']) ?? $row;
    }

    public static function reassignDoctors($number, array $doctorNames): array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $doctorNames), fn($n) => $n !== '')));
        if (empty($names)) {
            return ['error' => 'Vui lòng chọn ít nhất 1 bác sĩ mới.'];
        }
        if (count($names) === 1) {
            return self::reassignDoctor($number, $names[0]);
        }
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        if (in_array($row['status'], ['done', 'cancelled'], true)) {
            return ['error' => 'Ca khám này đã kết thúc, không thể đổi bác sĩ.'];
        }
        $pid = (int)$row['patient_id'];
        $primaryDoc = ClinicService::resolveDoctorProfile($names[0]);
        $primaryRoomId = ClinicService::getRoomIdByLabel($primaryDoc['room']);
        Database::execute(
            "UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE so_thu_tu=?",
            [$primaryDoc['id'], $primaryRoomId, $row['number']]
        );

        $existingEmrs = Database::fetchAll(
            "SELECT * FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id=? AND trang_thai_ca NOT IN ('HOAN_TAT','DA_HUY') ORDER BY ma_benh_an_id ASC",
            [$pid]
        );
        $groupCode = '';
        foreach ($existingEmrs as $ex) {
            if (!empty($ex['ma_nhom_kham'])) {
                $groupCode = $ex['ma_nhom_kham'];
                break;
            }
        }
        if ($groupCode === '') {
            $groupCode = 'GRP-' . date('Ymd') . '-' . $pid . '-' . rand(100, 999);
        }

        $targetDocIds = [];
        foreach ($names as $dn) {
            $dp = ClinicService::resolveDoctorProfile($dn);
            $targetDocIds[(int)$dp['id']] = $dp;
        }

        $keptDocIds = [];
        foreach ($existingEmrs as $ex) {
            $exDocId = (int)$ex['ma_bac_si_id'];
            if (isset($targetDocIds[$exDocId])) {
                Database::execute("UPDATE benh_an_dien_tu_emr SET ma_nhom_kham=? WHERE ma_benh_an_id=?", [$groupCode, $ex['ma_benh_an_id']]);
                $keptDocIds[$exDocId] = true;
            } else {
                Database::execute("UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', la_du_thao_nhap=0 WHERE ma_benh_an_id=?", [$ex['ma_benh_an_id']]);
            }
        }

        $pat = Database::fetchOne("SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi_id=?", [$pid]);
        foreach ($targetDocIds as $did => $dp) {
            if (!empty($keptDocIds[$did])) continue;
            $rId = ClinicService::getRoomIdByLabel($dp['room']);
            $code = 'EMR-' . date('Ymd') . '-' . sprintf('%03d', rand(100, 999)) . '-' . $pid;
            Database::insert(
                "INSERT INTO benh_an_dien_tu_emr (ma_dinh_danh_dot_kham, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, ma_nhom_kham, can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, ket_luan_chan_doan, trang_thai_ca, la_du_thao_nhap, thoi_diem_kham)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 37.5, 'Đang chờ thăm khám', 'CHO_KHAM', 1, ?)",
                [$code, $pid, $did, $rId, $groupCode, (float)($pat['can_nang_kg'] ?? 12.0), (float)($pat['chieu_cao_cm'] ?? 85.0), date('Y-m-d H:i:s')]
            );
        }

        NotificationModel::create([
            'title' => 'Đổi bác sĩ cho số thứ tự ' . $row['number'],
            'content' => 'Bệnh nhi ' . $row['patient_name'] . ' đã được phân công khám bởi: ' . implode(', ', $names) . '.',
            'channel' => 'Zalo ZNS',
            'phone' => $row['phone'] ?: CUSTOMER_DEMO_PHONE,
        ]);
        return self::find($row['number']) ?? $row;
    }

    public static function reassignDoctor($number, string $doctorName): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy số thứ tự này.'];
        }
        if (in_array($row['status'], ['done', 'cancelled'], true)) {
            return ['error' => 'Ca khám này đã kết thúc, không thể đổi bác sĩ.'];
        }
        $docProf = ClinicService::resolveDoctorProfile($doctorName);
        $roomId = ClinicService::getRoomIdByLabel($docProf['room']);
        Database::execute("UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE so_thu_tu=?", [$docProf['id'], $roomId, $row['number']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT'", [$docProf['id'], $roomId, $row['patient_id']]);

        NotificationModel::create([
            'title' => 'Đổi bác sĩ cho số thứ tự ' . $row['number'],
            'content' => 'Bệnh nhi ' . $row['patient_name'] . ' được chuyển sang ' . $docProf['name'] . ' tại ' . $docProf['room'] . '.',
            'channel' => 'Zalo ZNS',
            'phone' => $row['phone'] ?: CUSTOMER_DEMO_PHONE,
        ]);
        return self::find($row['number']) ?? $row;
    }
}
