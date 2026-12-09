<?php
/**
 * QueueModel - Hàng đợi tiếp đón tại phòng khám trên SQL PDO.
 */
class QueueModel
{
    private static function formatRow(array $r, ?array $qMeta = null, ?array $invoiceRow = null): array
    {
        $number = (string)($r['so_thu_tu'] ?? '');
        $qMeta = $qMeta ?? WorkflowStore::getMeta('wf_q_' . $number, []);
        $st = match ($r['trang_thai'] ?? 'waiting') {
            'completed' => 'done',
            'in-progress' => 'in-progress',
            'cancelled' => 'cancelled',
            default => 'waiting',
        };
        $invStatus = (string)($invoiceRow['trang_thai_thanh_toan'] ?? '');
        $wfKey = match ($st) {
            'in-progress' => 'dang_kham',
            'cancelled' => 'da_huy_luot',
            'done' => ($invStatus === 'DA_THANH_TOAN') ? 'da_thanh_toan' : 'cho_thanh_toan',
            default => 'cho_kham',
        };
        $stText = match ($wfKey) {
            'dang_kham' => 'Đang khám',
            'da_huy_luot' => 'Đã hủy lượt',
            'da_thanh_toan' => 'Đã thanh toán',
            'cho_thanh_toan' => 'Chờ thanh toán',
            default => 'Chờ khám',
        };

        $rawNum = $number;
        if (preg_match('/(\d+)$/', $rawNum, $m)) {
            $displayStt = sprintf('%02d', (int)$m[1]);
        } else {
            $displayStt = sprintf('%02d', (int)($r['ma_hang_doi_id'] ?? 1));
        }

        $apptTime = !empty($r['khung_gio_hen']) ? substr((string)$r['khung_gio_hen'], 0, 5) : '';
        $checkinTime = substr((string)$r['gio_tiep_nhan'], 0, 5);
        $hinhThuc = (string)($qMeta['appointment_type'] ?? AppointmentModel::formatHinhThucKham((string)($r['hinh_thuc_kham'] ?? 'KHAM_THUONG')));

        return [
            'id' => (int)$r['ma_hang_doi_id'],
            'stt' => (int)$r['ma_hang_doi_id'],
            'display_stt' => $displayStt,
            'number' => $number,
            'date' => $r['ngay_hang_doi'],
            'appointment_id' => !empty($r['ma_phieu_hen_id']) ? (int)$r['ma_phieu_hen_id'] : null,
            'patient_id' => (int)$r['ma_benh_nhi_id'],
            'patient_name' => $r['ho_va_ten_cua_be'],
            'dob' => ClinicService::toVnDate((string)($r['ngay_thang_nam_sinh'] ?? '')),
            'age' => ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'gender' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
            'parent_name' => $r['ho_ten_nguoi_giam_ho'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'room' => $r['room_code'] ?? 'PK101',
            'room_name' => $r['ten_buong_kham'] ?? 'Phòng khám 01',
            'doctor' => $r['doctor_name'] ?? 'Bác sĩ Nhi khoa',
            'doctors_list' => $qMeta['doctors_list'] ?? [$r['doctor_name'] ?? 'Bác sĩ Nhi khoa'],
            'status' => $st,
            'status_text' => $stText,
            'workflow_status' => $wfKey,
            'workflow_status_label' => $stText,
            'confirmed' => !empty($r['da_xac_nhan']),
            'type' => $r['loai_tiep_nhan'] ?: 'Khám tại quầy',
            'appointment_type' => $hinhThuc,
            'time' => $apptTime ?: $checkinTime,
            'checkin_time' => $checkinTime,
            'slot_label' => $apptTime !== '' ? WorkflowStore::formatSlotLabel($apptTime) : '',
            'wait_time' => '10 phút',
            'priority' => false,
            'priority_reason' => null,
            'call_count' => (int)($qMeta['call_count'] ?? 0),
            'last_called_at' => (string)($qMeta['last_called_at'] ?? ''),
            'is_held' => !empty($qMeta['is_held']),
            'held_at' => (string)($qMeta['held_at'] ?? ''),
            'family_group' => (string)($qMeta['family_group'] ?? ''),
            'visit_weight' => (string)($qMeta['visit_weight'] ?? ((float)($r['can_nang_thuc_te_kg'] ?? 0) ?: '')),
            'visit_height' => (string)($qMeta['visit_height'] ?? ((float)($r['chieu_cao_cm'] ?? 0) ?: '')),
            'visit_temp' => (string)($qMeta['visit_temp'] ?? ((float)($r['than_nhiet_do_c'] ?? 0) ?: '')),
            'pulse' => (string)($qMeta['pulse'] ?? ''),
            'resp' => (string)($qMeta['resp'] ?? ''),
            'spo2' => (string)($qMeta['spo2'] ?? ''),
            'escort' => (string)($qMeta['escort'] ?? ''),
            'symptoms' => (string)($qMeta['symptoms'] ?? ($r['trieu_chung_ban_dau'] ?? '')),
            'vitals_completed' => !empty($qMeta['vitals_completed']) || ((float)($r['than_nhiet_do_c'] ?? 0) > 0),
            'can_modify_doctor' => ($st === 'waiting'),
            'can_cancel_turn' => ($st === 'waiting'),
            'cancel_reason' => (string)($qMeta['cancel_reason'] ?? ''),
        ];
    }

    public static function all(array $filters = []): array
    {
        $rows = Database::fetchAll(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ph.khung_gio_hen, ph.hinh_thuc_kham, ph.trieu_chung_ban_dau,
                    emr.can_nang_thuc_te_kg, emr.chieu_cao_cm, emr.than_nhiet_do_c
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = h.ma_phieu_hen_id
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = h.ma_benh_an_id
             ORDER BY COALESCE(ph.khung_gio_hen, h.gio_tiep_nhan) ASC, h.ma_hang_doi_id ASC"
        );
        $qMetas = WorkflowStore::getMetaByPrefix('wf_q_');
        $invByPat = [];
        foreach (Database::fetchAll(
            "SELECT hd.*, e.ma_benh_nhi_id FROM hoa_don_vien_phi hd
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
             WHERE hd.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY hd.ma_hoa_don_id DESC"
        ) as $inv) {
            $pid = (int)($inv['ma_benh_nhi_id'] ?? 0);
            if ($pid > 0 && !isset($invByPat[$pid])) {
                $invByPat[$pid] = $inv;
            }
        }

        $list = array_map(function ($r) use ($qMetas, $invByPat) {
            $num = (string)($r['so_thu_tu'] ?? '');
            $pid = (int)$r['ma_benh_nhi_id'];
            return self::formatRow($r, $qMetas[$num] ?? [], $invByPat[$pid] ?? null);
        }, $rows);

        // Không còn ưu tiên triage thủ công: xếp theo giờ hẹn sớm nhất / giờ đến quầy ASC; ca Tạm hoãn lùi xuống sau ca đang chờ.
        usort($list, function ($a, $b) {
            $aHeld = ($a['status'] === 'waiting' && !empty($a['is_held'])) ? 1 : 0;
            $bHeld = ($b['status'] === 'waiting' && !empty($b['is_held'])) ? 1 : 0;
            if ($aHeld !== $bHeld) {
                return $aHeld <=> $bHeld;
            }
            $cmp = strcmp((string)$a['time'], (string)$b['time']);
            return $cmp !== 0 ? $cmp : ($a['id'] <=> $b['id']);
        });

        $slotCursorByRoom = [];
        $nowTs = time();
        foreach ($list as &$item) {
            if ($item['status'] !== 'waiting') {
                $item['estimated_time'] = $item['time'];
                continue;
            }
            $rk = $item['room'] ?: $item['doctor'];
            if (!isset($slotCursorByRoom[$rk])) {
                $checkinTs = strtotime(date('Y-m-d') . ' ' . ($item['checkin_time'] ?: date('H:i')));
                $baseTs = max($nowTs, $checkinTs ?: $nowTs);
                $slotCursorByRoom[$rk] = $baseTs;
            } else {
                $slotCursorByRoom[$rk] += 600;
            }
            $item['estimated_time'] = date('H:i', $slotCursorByRoom[$rk]);
            $diffMin = max(0, (int)round(($slotCursorByRoom[$rk] - $nowTs) / 60));
            $item['wait_time'] = !empty($item['is_held'])
                ? 'Đang tạm hoãn'
                : ($diffMin <= 2 ? 'Sắp tới lượt' : ('~' . $diffMin . ' phút'));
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
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ph.khung_gio_hen, ph.hinh_thuc_kham, ph.trieu_chung_ban_dau,
                    emr.can_nang_thuc_te_kg, emr.chieu_cao_cm, emr.than_nhiet_do_c
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = h.ma_phieu_hen_id
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = h.ma_benh_an_id
             WHERE h.so_thu_tu = ? LIMIT 1",
            [trim((string)$number)]
        );
        if (!$row) {
            return null;
        }
        $invRow = Database::fetchOne(
            "SELECT hd.*, e.ma_benh_nhi_id FROM hoa_don_vien_phi hd
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
             WHERE e.ma_benh_nhi_id = ? AND hd.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY hd.ma_hoa_don_id DESC LIMIT 1",
            [(int)$row['ma_benh_nhi_id']]
        );
        return self::formatRow($row, null, $invRow);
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
        $type = $data['type'] ?? 'Khám tại quầy';
        $dailyNum = self::nextDailyNumber();

        $doctorNames = [];
        foreach ((array)($data['doctors'] ?? []) as $dn) {
            $dn = trim((string)$dn);
            if ($dn !== '') {
                $doctorNames[] = $dn;
            }
        }
        if (empty($doctorNames) && !empty($data['doctor'])) {
            $doctorNames[] = trim((string)$data['doctor']);
        }
        if (empty($doctorNames)) {
            $availDocs = DoctorModel::available();
            $doctorNames[] = !empty($availDocs[0]['name']) ? (string)$availDocs[0]['name'] : 'PGS.TS.BS Nguyễn Thị Thanh Hà';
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
        $apptDbId = !empty($data['appointment_db_id']) ? (int)$data['appointment_db_id'] : null;

        $weightVal = is_numeric($data['weight'] ?? null) ? (float)$data['weight'] : null;
        $heightVal = is_numeric($data['height'] ?? null) ? (float)$data['height'] : null;
        $tempVal = is_numeric($data['temp'] ?? null) ? (float)$data['temp'] : null;
        $symptomsText = trim((string)($data['symptoms'] ?? ($data['reason'] ?? '')));

        $extraVitalLines = [];
        if (!empty($data['pulse'])) $extraVitalLines[] = 'Mạch: ' . trim((string)$data['pulse']) . ' l/p';
        if (!empty($data['resp'])) $extraVitalLines[] = 'Nhịp thở: ' . trim((string)$data['resp']) . ' l/p';
        if (!empty($data['spo2'])) $extraVitalLines[] = 'SpO2: ' . trim((string)$data['spo2']) . '%';
        if (!empty($data['escort'])) $extraVitalLines[] = 'Người đưa đi: ' . trim((string)$data['escort']);
        $combinedNote = trim((string)($data['customer_note'] ?? ($data['notes'] ?? '')));
        if (!empty($extraVitalLines)) {
            $combinedNote = trim($combinedNote . ($combinedNote !== '' ? ' | ' : '') . implode(' · ', $extraVitalLines));
        }

        $case = ClinicService::ensureClinicalCaseForVisit([
            'phieu_hen_id' => $apptDbId,
            'patient_id' => $data['patient_id'] ?? null,
            'patient_name' => $data['patient_name'],
            'phone' => $data['phone'],
            'parent_name' => $data['parent_name'] ?? '',
            'doctor' => $docProf['name'],
            'room' => $roomCode,
            'weight' => $weightVal,
            'height' => $heightVal,
            'temp' => $tempVal,
            'symptoms' => $symptomsText,
            'customer_note' => $combinedNote,
        ]);
        $pid = (int)($case['patient_id'] ?? 1);
        $emrId = $case['emr_id'] ?? null;

        $groupHint = [
            'weight' => $weightVal,
            'height' => $heightVal,
            'temp' => $tempVal,
            'symptoms' => $symptomsText,
            'customer_note' => $combinedNote,
        ];
        if ($emrId) {
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET ma_nhom_kham=?, chi_phi_kham_bac_si=?, ma_phieu_hen_id=COALESCE(?, ma_phieu_hen_id) WHERE ma_benh_an_id=?",
                [$dailyNum, (float)$docProf['price'], $apptDbId, (int)$emrId]
            );
        }
        foreach (array_slice($resolved, 1) as $extra) {
            ClinicService::addDoctorToVisitGroup($pid, $extra['name'], $dailyNum, $groupHint + ['room' => $extra['room']]);
        }

        Database::insert(
            "INSERT INTO hang_doi_kham_benh (so_thu_tu, ma_benh_nhi_id, ma_phieu_hen_id, ma_benh_an_id, ma_bac_si_id, ma_buong_kham_id, loai_tiep_nhan, gio_tiep_nhan, muc_do_uu_tien, ly_do_uu_tien, da_xac_nhan, trang_thai, ngay_hang_doi)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, ?, 'waiting', ?)",
            [
                $dailyNum,
                $pid,
                $apptDbId,
                $emrId,
                $docProf['id'],
                $roomId,
                $type,
                date('H:i:s'),
                isset($data['confirmed']) ? ($data['confirmed'] ? 1 : 0) : 1,
                date('Y-m-d'),
            ]
        );

        // Lưu sinh hiệu theo lượt vào wf_q_* & đồng bộ chiều cao/cân nặng lần khám gần nhất về hồ sơ cố định (chỉ đọc ở TV1)
        WorkflowStore::setMeta('wf_q_' . $dailyNum, [
            'call_count' => 0,
            'is_held' => false,
            'family_group' => trim((string)($data['family_group'] ?? '')),
            'appointment_type' => trim((string)($data['appointment_type'] ?? 'Khám thường')),
            'doctors_list' => array_map(fn($d) => $d['name'], $resolved),
            'visit_weight' => $weightVal ? (string)$weightVal : '',
            'visit_height' => $heightVal ? (string)$heightVal : '',
            'visit_temp' => $tempVal ? (string)$tempVal : '',
            'pulse' => trim((string)($data['pulse'] ?? '')),
            'resp' => trim((string)($data['resp'] ?? '')),
            'spo2' => trim((string)($data['spo2'] ?? '')),
            'escort' => trim((string)($data['escort'] ?? '')),
            'symptoms' => $symptomsText,
            'vitals_completed' => true,
        ]);

        if ($weightVal || $heightVal) {
            PatientModel::update($pid, array_filter([
                'weight' => $weightVal ? (string)$weightVal : null,
                'height' => $heightVal ? (string)$heightVal : null,
            ], fn($v) => $v !== null), true);
        }

        if ($apptDbId) {
            Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN', ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=?", [$docProf['id'], $roomId, $apptDbId]);
            WorkflowStore::patchMeta('wf_appt_' . $apptDbId, [
                'arrived_at' => WorkflowStore::getMeta('wf_appt_' . $apptDbId, [])['arrived_at'] ?? date('Y-m-d H:i:s'),
                'vitals_completed' => true,
                'queue_number' => $dailyNum,
                'no_show' => false,
            ]);
        }

        WorkflowStore::appendStaffLog(
            (string)($data['staff_actor'] ?? 'Lễ tân'),
            'nhan_vien',
            'Hoàn tất tiếp nhận & đẩy hàng đợi',
            $data['patient_name'] . ' (' . $data['phone'] . ')',
            implode(', ', array_map(fn($d) => $d['name'], $resolved)) . ($weightVal ? " · {$weightVal}kg" : '') . ($tempVal ? " · {$tempVal}°C" : '')
        );
        WorkflowStore::bumpSyncTick('queue_checkin');
        return self::find($dailyNum) ?? ['number' => $dailyNum];
    }

    public static function confirm($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET da_xac_nhan = 1 WHERE so_thu_tu = ?", [$row['number']]);
        WorkflowStore::bumpSyncTick('queue_confirm');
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
        $confirmed = array_values(array_filter($rows, fn($r) => !empty($r['confirmed']) && empty($r['is_held'])));
        $pool = !empty($confirmed) ? $confirmed : $rows;
        return self::start($pool[0]['number']);
    }

    public static function callAgain($number, string $staffActor = 'Lễ tân'): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể gọi lại bệnh nhi đang ở trạng thái Chờ khám.'];
        }
        $meta = WorkflowStore::getMeta('wf_q_' . $row['number'], []);
        $count = (int)($meta['call_count'] ?? 0) + 1;
        WorkflowStore::patchMeta('wf_q_' . $row['number'], [
            'call_count' => $count,
            'last_called_at' => date('H:i:s'),
        ]);
        WorkflowStore::appendStaffLog(
            $staffActor,
            'nhan_vien',
            "Gọi lại bệnh nhi lần {$count}",
            $row['patient_name'] . ' (' . $row['phone'] . ')',
            "Buồng {$row['room']} — {$row['doctor']}"
        );
        WorkflowStore::bumpSyncTick('queue_call_again');
        $updated = self::find($row['number']) ?? $row;
        $updated['max_calls_reached'] = ($count >= 3);
        return $updated;
    }

    public static function toggleHold($number, string $reason = '', string $staffActor = 'Lễ tân'): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể tạm hoãn khi bệnh nhi đang ở trạng thái Chờ khám.'];
        }
        $newHeld = empty($row['is_held']);
        WorkflowStore::patchMeta('wf_q_' . $row['number'], [
            'is_held' => $newHeld,
            'held_at' => $newHeld ? date('H:i:s') : '',
            'hold_reason' => $newHeld ? ($reason ?: 'Khách xin đi vệ sinh / nghe điện thoại') : '',
        ]);
        WorkflowStore::appendStaffLog(
            $staffActor,
            'nhan_vien',
            $newHeld ? 'Tạm hoãn lượt khám' : 'Mở lại lượt tạm hoãn',
            $row['patient_name'] . ' (' . $row['phone'] . ')',
            $newHeld ? ($reason ?: 'Lùi xuống sau các ca đang chờ') : 'Đưa trở lại hàng đợi chờ khám'
        );
        WorkflowStore::bumpSyncTick('queue_hold_toggled');
        return self::find($row['number']) ?? $row;
    }

    public static function toggleFamilyGroup($number, string $familyLabel = '', string $staffActor = 'Lễ tân'): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        $currentlyGrouped = !empty($row['family_group']);
        $newGroup = $currentlyGrouped ? '' : ($familyLabel !== '' ? $familyLabel : ('Gia đình ' . $row['phone']));
        WorkflowStore::patchMeta('wf_q_' . $row['number'], [
            'family_group' => $newGroup,
        ]);
        WorkflowStore::appendStaffLog(
            $staffActor,
            'nhan_vien',
            $newGroup !== '' ? 'Gắn nhóm Cùng gia đình' : 'Gỡ nhóm Cùng gia đình',
            $row['patient_name'] . ' (' . $row['phone'] . ')',
            $newGroup !== '' ? $newGroup : ''
        );
        WorkflowStore::bumpSyncTick('queue_family_toggled');
        return self::find($row['number']) ?? $row;
    }

    public static function start($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='in-progress', da_xac_nhan=1 WHERE so_thu_tu=?", [$row['number']]);
        ClinicService::updateAppointmentStatus($row['patient_id'], 'in_progress');
        WorkflowStore::bumpSyncTick('queue_started');
        return self::find($row['number']) ?? $row;
    }

    public static function complete($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi này.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='completed' WHERE so_thu_tu=?", [$row['number']]);
        ClinicService::updateAppointmentStatus($row['patient_id'], 'completed');
        WorkflowStore::bumpSyncTick('queue_completed');
        return self::find($row['number']) ?? $row;
    }

    public static function cancel($number, ?string $reason = null, string $staffActor = 'Lễ tân'): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi này.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền hủy lượt tại quầy.'];
        }
        $cancelReason = trim((string)$reason) !== '' ? trim((string)$reason) : 'Hủy lượt khám tại quầy (chưa vào khám)';
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='cancelled' WHERE so_thu_tu=?", [$row['number']]);
        WorkflowStore::patchMeta('wf_q_' . $row['number'], [
            'cancel_reason' => $cancelReason,
            'cancelled_at' => date('Y-m-d H:i:s'),
        ]);
        if (!empty($row['patient_id'])) {
            $pid = (int)$row['patient_id'];
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', la_du_thao_nhap=0 WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT' AND DATE(thoi_diem_kham)=?",
                [$pid, date('Y-m-d')]
            );
            $apptsToday = Database::fetchAll(
                "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_benh_nhi_id=? AND ngay_hen_kham=? AND trang_thai_lich_hen NOT IN ('HOAN_TAT','DA_HUY')",
                [$pid, date('Y-m-d')]
            );
            foreach ($apptsToday as $ap) {
                $aid = (int)$ap['ma_phieu_hen_id'];
                Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy=? WHERE ma_phieu_hen_id=?", [$cancelReason, $aid]);
                WorkflowStore::patchMeta('wf_appt_' . $aid, [
                    'cancelled_from_queue' => true,
                    'cancelled_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        WorkflowStore::appendStaffLog(
            $staffActor,
            'nhan_vien',
            'Hủy lượt hàng đợi & khóa trên màn hình BS',
            $row['patient_name'] . ' (' . $row['phone'] . ')',
            $cancelReason
        );
        WorkflowStore::bumpSyncTick('queue_cancelled');
        return self::find($row['number']) ?? $row;
    }

    public static function setPriority($number, bool $flag, ?string $reason = null): array
    {
        $row = self::find($number);
        return $row ?: ['error' => 'Không tìm thấy lượt hàng đợi.'];
    }

    public static function assignRoom($number, string $room, ?string $doctor = null): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Ca đã vào khám hoặc kết thúc, đã khóa điều phối buồng/bác sĩ.'];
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
        WorkflowStore::bumpSyncTick('queue_room_assigned');
        return self::find($row['number']) ?? $row;
    }

    public static function reassignDoctors($number, array $doctorNames): array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $doctorNames), fn($n) => $n !== '')));
        if (empty($names)) {
            return ['error' => 'Vui lòng chọn ít nhất 1 bác sĩ mới.'];
        }
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền đổi bác sĩ.'];
        }
        if (count($names) === 1) {
            return self::reassignDoctor($number, $names[0]);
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
            if (!empty($keptDocIds[$did])) {
                continue;
            }
            $rId = ClinicService::getRoomIdByLabel($dp['room']);
            $code = 'EMR-' . date('Ymd') . '-' . sprintf('%03d', rand(100, 999)) . '-' . $pid;
            Database::insert(
                "INSERT INTO benh_an_dien_tu_emr (ma_dinh_danh_dot_kham, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, ma_nhom_kham, can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, ket_luan_chan_doan, trang_thai_ca, la_du_thao_nhap, thoi_diem_kham)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Đang chờ thăm khám', 'CHO_KHAM', 1, ?)",
                [$code, $pid, $did, $rId, $groupCode, (float)($row['visit_weight'] ?: ($pat['can_nang_kg'] ?? 0)), (float)($row['visit_height'] ?: ($pat['chieu_cao_cm'] ?? 0)), (float)($row['visit_temp'] ?: 37.0), date('Y-m-d H:i:s')]
            );
        }

        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['doctors_list' => $names]);
        WorkflowStore::bumpSyncTick('queue_reassign_doctors');
        return self::find($row['number']) ?? $row;
    }

    public static function reassignDoctor($number, string $doctorName): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt hàng đợi.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền đổi bác sĩ.'];
        }
        $docProf = ClinicService::resolveDoctorProfile($doctorName);
        $roomId = ClinicService::getRoomIdByLabel($docProf['room']);
        Database::execute("UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE so_thu_tu=?", [$docProf['id'], $roomId, $row['number']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_benh_nhi_id=? AND trang_thai_ca!='HOAN_TAT'", [$docProf['id'], $roomId, $row['patient_id']]);

        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['doctors_list' => [$docProf['name']]]);
        WorkflowStore::bumpSyncTick('queue_reassign_doctor');
        return self::find($row['number']) ?? $row;
    }
}
