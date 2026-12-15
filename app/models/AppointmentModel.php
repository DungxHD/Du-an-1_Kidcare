<?php
/**
 * AppointmentModel - Quản lý Lịch hẹn khám đồng bộ 2 chiều TV1 <-> TV2 trên SQL PDO.
 * - Không duyệt Online [CHỜ XÁC NHẬN]: đặt thành công lưu trực tiếp DA_XAC_NHAN.
 * - Không tạo hồ sơ bé giả (ma_benh_nhi_id cho phép NULL).
 * - Join hóa đơn chính xác theo ma_benh_an_id (tránh ghi đè sai trạng thái thanh toán của lượt cũ).
 * - Giao dịch nguyên tử (Transaction) khi đặt/đổi nhiều bác sĩ nối tiếp.
 */
class AppointmentModel
{
    const STATUS_TEXT = [
        'pending' => 'Đã đặt lịch',
        'waiting' => 'Đã đặt lịch',
        'checked_in' => 'Chờ khám',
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
        array $accountHistoryMap = []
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

        $parentNameResolved = trim((string)($r['ho_ten_nguoi_giam_ho'] ?? ''))
            ?: (trim((string)($r['bn_nguoi_giam_ho'] ?? '')) ?: trim((string)($apptMeta['guest_parent_name'] ?? '')));
        $phoneResolved = trim((string)($r['so_dien_thoai_dat'] ?? ''))
            ?: (trim((string)($r['so_dien_thoai_tra_cuu'] ?? '')) ?: trim((string)($apptMeta['guest_phone'] ?? '')));
        $phoneClean = preg_replace('/\s+/', '', $phoneResolved);
        $parentUserId = (int)($r['ma_tai_khoan_phu_huynh'] ?? ($r['ma_phu_huynh_nguoi_dung_id'] ?? ($apptMeta['parent_user_id'] ?? 0)));
        $isGuestOrigin = ($kenhRaw === 'KHACH_VANG_LAI') || !empty($apptMeta['is_guest_origin']);

        if ($isGuestOrigin && $parentUserId <= 0) {
            $hasHistory = false;
        } elseif ($parentUserId > 0 && array_key_exists('u_' . $parentUserId, $accountHistoryMap)) {
            $hasHistory = !empty($accountHistoryMap['u_' . $parentUserId]);
        } elseif ($phoneClean !== '' && array_key_exists('p_' . $phoneClean, $accountHistoryMap)) {
            $hasHistory = !empty($accountHistoryMap['p_' . $phoneClean]);
        } else {
            $hasHistory = WorkflowStore::hasVisitHistory($phoneClean, $parentUserId, $isGuestOrigin && $parentUserId <= 0);
        }

        $specialtyName = trim((string)($r['ten_chuyen_khoa_dat'] ?? '')) ?: trim((string)($apptMeta['specialty'] ?? ''));
        $doctorDisplay = (string)($r['doctor_name'] ?? '');
        if ($doctorDisplay === '') {
            $doctorDisplay = $specialtyName !== ''
                ? ('Chưa gán BS (' . $specialtyName . ')')
                : 'Nhân viên tự sắp xếp';
        }

        $ghiChuHoSo = trim((string)($r['ghi_chu_ho_so'] ?? '')) ?: trim((string)($patMeta['fixed_notes'] ?? ''));
        if ($ghiChuHoSo === '' && !empty($r['co_do_tien_su_di_ung'])) {
            $rawAllergy = trim((string)$r['co_do_tien_su_di_ung']);
            if (!in_array(mb_strtolower($rawAllergy, 'UTF-8'), ['không ghi nhận', 'không có', 'none'], true)) {
                $ghiChuHoSo = $rawAllergy;
            }
        }

        $guestChildName = trim((string)($apptMeta['guest_child_name'] ?? ''));
        $guestChildDobRaw = trim((string)($apptMeta['guest_child_dob'] ?? ''));
        $guestChildDob = $guestChildDobRaw !== '' ? (ClinicService::toIsoDate($guestChildDobRaw) ?: $guestChildDobRaw) : '';
        $guestChildGender = trim((string)($apptMeta['guest_child_gender'] ?? ''));
        $guestChildNationalId = trim((string)($apptMeta['guest_child_national_id'] ?? ''));

        $resolvedChildName = $isPlaceholderChild
            ? ($guestChildName !== '' ? $guestChildName : 'Chưa có thông tin bé')
            : (string)($r['ho_va_ten_cua_be'] ?? '');
        $resolvedChildDob = $isPlaceholderChild
            ? $guestChildDob
            : (string)($r['ngay_thang_nam_sinh'] ?? '');
        $resolvedChildGender = $isPlaceholderChild
            ? ($guestChildGender !== '' ? (str_contains(mb_strtolower($guestChildGender, 'UTF-8'), 'nữ') ? 'Nữ' : 'Nam') : 'Nam')
            : ((($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU') ? 'Nữ' : 'Nam');
        $resolvedNationalId = $isPlaceholderChild
            ? $guestChildNationalId
            : (trim((string)($r['so_dinh_danh_ca_nhan'] ?? '')) ?: trim((string)($patMeta['national_id'] ?? $guestChildNationalId)));

        return [
            'db_id' => $dbId,
            'stt' => sprintf('%02d', (int)($r['so_thu_tu_tiep_don'] ?? $dbId)),
            'id' => $r['ma_dat_lich_checkin'],
            'patient_id' => $patId,
            'parent_user_id' => $parentUserId,
            'is_placeholder_child' => $isPlaceholderChild,
            'patient' => $resolvedChildName,
            'parent_name' => $parentNameResolved,
            'phone' => $phoneResolved,
            'dob' => $resolvedChildDob,
            'dob_vn' => $resolvedChildDob !== '' ? ClinicService::toVnDate($resolvedChildDob) : '',
            'gender' => $resolvedChildGender,
            'national_id' => $resolvedNationalId,
            'age' => $resolvedChildDob !== '' ? BoKiemTraDuLieu::tinh_tuoi_hien_thi($resolvedChildDob) : '—',
            'weight' => ((float)($r['can_nang_kg'] ?? 0) > 0 && !$isPlaceholderChild) ? (string)(float)$r['can_nang_kg'] : '',
            'ghi_chu_ho_so' => $ghiChuHoSo,
            'co_ghi_chu_ho_so' => ($ghiChuHoSo !== ''),
            'doctor' => $doctorDisplay,
            'doctor_id' => (int)($r['ma_bac_si_id'] ?? 0),
            'specialty_id' => (int)($r['ma_chuyen_khoa_id'] ?? 0),
            'specialty' => $specialtyName,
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
            'notes' => $r['ghi_chu_khach_hang'] ?? '',
            'customer_note' => $r['ghi_chu_khach_hang'] ?? '',
            'internal_note' => $r['ghi_chu_noi_bo'] ?? '',
            'co_khach_vua_cap_nhat' => !empty($r['co_khach_vua_cap_nhat']) || !empty($apptMeta['customer_updated_at']),
            'cancel_reason' => $r['ly_do_huy'] ?? '',
            'created_at' => ClinicService::formatVnDateTime($r['thoi_diem_dat_lich']),
            'created_at_raw' => $r['thoi_diem_dat_lich'],
            'booking_group' => trim((string)($r['ma_nhom_dat_lich'] ?? '')),
            'customer_updated_at' => (string)($apptMeta['customer_updated_at'] ?? ''),
            'reschedule_count' => max((int)($r['so_lan_doi_lich'] ?? 0), (int)($apptMeta['reschedule_count'] ?? 0)),
            'no_show' => ($wfStatus['key'] === 'khach_vang_mat'),
            'arrived_at' => (string)($apptMeta['arrived_at'] ?? ''),
            'vitals_completed' => !empty($apptMeta['vitals_completed']),
            'queue_number' => (string)($queueRow['so_thu_tu'] ?? ($apptMeta['queue_number'] ?? '')),
            'emr_id' => (int)($invoiceRow['ma_benh_an_id'] ?? ($queueRow['ma_benh_an_id'] ?? 0)),
            'invoice_id' => $invoiceRow['ma_dinh_danh_hoa_don'] ?? null,
            'invoice_status' => match ((string)($invoiceRow['trang_thai_thanh_toan'] ?? '')) {
                'DA_THANH_TOAN' => 'paid',
                'DA_HUY' => 'cancelled',
                'DA_HOAN_TIEN' => 'refunded',
                'CHO_THANH_TOAN', 'CHO_DUYET_HUY', 'CHO_DUYET_HOAN' => 'pending',
                default => 'none',
            },
        ];
    }

    public static function all(array $filters = []): array
    {
        if (empty($filters['skip_sweep'])) {
            WorkflowStore::sweepNoShowAppointments();
        }
        $today = date('Y-m-d');
        $rows = Database::fetchAll(
            "SELECT p.*,
                    b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho AS bn_nguoi_giam_ho,
                    b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.can_nang_kg, b.so_lan_kham, b.ma_phu_huynh_nguoi_dung_id,
                    b.ghi_chu_ho_so, b.co_do_tien_su_di_ung, b.so_dinh_danh_ca_nhan,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ck.ten_chuyen_khoa AS ten_chuyen_khoa_dat
             FROM phieu_hen_kham p
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = p.ma_chuyen_khoa_id
             ORDER BY
                (CASE WHEN p.ngay_hen_kham = ? THEN 0 WHEN p.ngay_hen_kham > ? THEN 1 ELSE 2 END) ASC,
                p.ngay_hen_kham ASC,
                p.khung_gio_hen ASC,
                p.ma_phieu_hen_id DESC",
            [$today, $today]
        );

        $apptMetas = WorkflowStore::getMetaByPrefix('wf_appt_');
        $patMetas = WorkflowStore::getMetaByPrefix('wf_pat_');

        // Map hàng đợi theo đúng ma_phieu_hen_id (chỉ fallback theo bé trong cùng ngày)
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

        // Map hóa đơn chính xác theo ma_benh_an_id, ma_phieu_hen_id & ma_nhom_kham (hỗ trợ cả ca gộp nhiều BS)
        $invoiceByEmr = [];
        $invoiceByAppt = [];
        $invoiceByGroup = [];
        foreach (Database::fetchAll(
            "SELECT hd.*, e.ma_phieu_hen_id, COALESCE(hd.ma_nhom_kham, e.ma_nhom_kham) AS eff_group
             FROM hoa_don_vien_phi hd
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
             WHERE hd.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY hd.ma_hoa_don_id DESC"
        ) as $inv) {
            $emrId = (int)($inv['ma_benh_an_id'] ?? 0);
            $apId = (int)($inv['ma_phieu_hen_id'] ?? 0);
            $grp = trim((string)($inv['eff_group'] ?? ''));
            if ($emrId > 0 && !isset($invoiceByEmr[$emrId])) {
                $invoiceByEmr[$emrId] = $inv;
            }
            if ($apId > 0 && !isset($invoiceByAppt[$apId])) {
                $invoiceByAppt[$apId] = $inv;
            }
            if ($grp !== '' && !isset($invoiceByGroup[$grp])) {
                $invoiceByGroup[$grp] = $inv;
            }
        }
        $emrGroupMap = [];
        if (!empty($invoiceByGroup)) {
            foreach (Database::fetchAll("SELECT ma_benh_an_id, ma_nhom_kham FROM benh_an_dien_tu_emr WHERE ma_nhom_kham IS NOT NULL AND ma_nhom_kham != ''") as $eg) {
                $emrGroupMap[(int)$eg['ma_benh_an_id']] = trim((string)$eg['ma_nhom_kham']);
            }
        }

        // Tính sẵn lịch sử khám của các tài khoản Phụ huynh trong 1 truy vấn
        $accountHistoryMap = [];
        $parentRows = Database::fetchAll(
            "SELECT u.ma_nguoi_dung_id, u.so_dien_thoai,
                    (SELECT COUNT(*) FROM ho_so_benh_nhi bn WHERE bn.ma_phu_huynh_nguoi_dung_id = u.ma_nguoi_dung_id AND bn.so_lan_kham > 0) AS cnt_kham,
                    (SELECT COUNT(*) FROM benh_an_dien_tu_emr e JOIN ho_so_benh_nhi bn2 ON bn2.ma_benh_nhi_id = e.ma_benh_nhi_id WHERE bn2.ma_phu_huynh_nguoi_dung_id = u.ma_nguoi_dung_id AND e.trang_thai_ca = 'HOAN_TAT') AS cnt_emr
             FROM nguoi_dung u WHERE u.ma_vai_tro_id = 5"
        );
        foreach ($parentRows as $pr) {
            $has = ((int)$pr['cnt_kham'] > 0 || (int)$pr['cnt_emr'] > 0);
            $accountHistoryMap['u_' . (int)$pr['ma_nguoi_dung_id']] = $has;
            $pClean = preg_replace('/\s+/', '', (string)$pr['so_dien_thoai']);
            if ($pClean !== '') {
                $accountHistoryMap['p_' . $pClean] = $has;
            }
        }

        $list = array_map(function ($r) use ($apptMetas, $patMetas, $queueByAppt, $queueByPatToday, $invoiceByEmr, $invoiceByAppt, $invoiceByGroup, $emrGroupMap, $accountHistoryMap, $today) {
            $dbId = (int)$r['ma_phieu_hen_id'];
            $pid = (int)($r['ma_benh_nhi_id'] ?? 0);
            $qRow = $queueByAppt[$dbId] ?? (($pid > 0 && $r['ngay_hen_kham'] === $today && ($r['trang_thai_lich_hen'] ?? '') === 'DA_CHECK_IN') ? ($queueByPatToday[$pid] ?? null) : null);
            $emrId = $qRow ? (int)($qRow['ma_benh_an_id'] ?? 0) : 0;
            $emrGrp = $emrId > 0 ? ($emrGroupMap[$emrId] ?? '') : '';
            $invRow = ($emrId > 0 && isset($invoiceByEmr[$emrId]))
                ? $invoiceByEmr[$emrId]
                : (($emrGrp !== '' && isset($invoiceByGroup[$emrGrp]))
                    ? $invoiceByGroup[$emrGrp]
                    : ($invoiceByAppt[$dbId] ?? null));
            return self::formatRow(
                $r,
                $apptMetas[(string)$dbId] ?? [],
                $pid > 0 ? ($patMetas[(string)$pid] ?? []) : [],
                $qRow,
                $invRow,
                $accountHistoryMap
            );
        }, $rows);

        if (!empty($filters['phone'])) {
            $pFilter = preg_replace('/\s+/', '', trim((string)$filters['phone']));
            $list = array_values(array_filter($list, fn($r) => preg_replace('/\s+/', '', (string)$r['phone']) === $pFilter));
        }
        if (!empty($filters['parent_user_id'])) {
            $uidF = (int)$filters['parent_user_id'];
            $pF = preg_replace('/\s+/', '', trim((string)($filters['phone_or_uid'] ?? '')));
            $list = array_values(array_filter($list, fn($r) => (int)$r['parent_user_id'] === $uidF || ($pF !== '' && $r['phone'] === $pF)));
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
            "SELECT p.*,
                    b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho AS bn_nguoi_giam_ho,
                    b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.can_nang_kg, b.so_lan_kham, b.ma_phu_huynh_nguoi_dung_id,
                    b.ghi_chu_ho_so, b.co_do_tien_su_di_ung, b.so_dinh_danh_ca_nhan,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ck.ten_chuyen_khoa AS ten_chuyen_khoa_dat
             FROM phieu_hen_kham p
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = p.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = p.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = p.ma_buong_kham_id
             LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = p.ma_chuyen_khoa_id
             WHERE {$where} LIMIT 1",
            [$param]
        );
        if (!$row) {
            return null;
        }
        $dbId = (int)$row['ma_phieu_hen_id'];
        $pid = (int)($row['ma_benh_nhi_id'] ?? 0);
        $qRow = Database::fetchOne("SELECT * FROM hang_doi_kham_benh WHERE ma_phieu_hen_id = ? ORDER BY ma_hang_doi_id DESC LIMIT 1", [$dbId])
            ?: (($pid > 0 && $row['ngay_hen_kham'] === date('Y-m-d') && ($row['trang_thai_lich_hen'] ?? '') === 'DA_CHECK_IN')
                ? Database::fetchOne("SELECT * FROM hang_doi_kham_benh WHERE ma_benh_nhi_id = ? AND ngay_hang_doi = ? ORDER BY ma_hang_doi_id DESC LIMIT 1", [$pid, date('Y-m-d')])
                : null);

        $invRow = null;
        $emrId = $qRow ? (int)($qRow['ma_benh_an_id'] ?? 0) : 0;
        if ($emrId > 0) {
            $invRow = Database::fetchOne(
                "SELECT * FROM hoa_don_vien_phi WHERE ma_benh_an_id = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
                [$emrId]
            );
            if (!$invRow) {
                $emrGrp = trim((string)Database::fetchValue("SELECT ma_nhom_kham FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]));
                if ($emrGrp !== '') {
                    $invRow = Database::fetchOne(
                        "SELECT * FROM hoa_don_vien_phi WHERE ma_nhom_kham = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
                        [$emrGrp]
                    );
                }
            }
        }
        if (!$invRow) {
            $invRow = Database::fetchOne(
                "SELECT hd.* FROM hoa_don_vien_phi hd
                 JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = hd.ma_benh_an_id
                 WHERE e.ma_phieu_hen_id = ? AND hd.trang_thai_thanh_toan != 'DA_HUY'
                 ORDER BY hd.ma_hoa_don_id DESC LIMIT 1",
                [$dbId]
            );
        }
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
        foreach (self::all(['skip_sweep' => true]) as $a) {
            if ($excludeId !== null && ((string)$a['id'] === (string)$excludeId || (int)$a['db_id'] === (int)$excludeId)) {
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
        $maxPerSlot = max(1, (int)(WorkflowStore::getShiftConfig()['max_per_slot'] ?? 1));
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

    private static function resolveSpecialtyId(string $specialtyName, int $explicitId = 0): ?int
    {
        if ($explicitId > 0) {
            return $explicitId;
        }
        $clean = trim($specialtyName);
        if ($clean === '') {
            return null;
        }
        foreach (ClinicService::getSpecialties() as $sp) {
            if (mb_stripos((string)$sp['name'], $clean, 0, 'UTF-8') !== false) {
                return (int)$sp['id'];
            }
        }
        return null;
    }

    public static function createBookingGroup(array $data): array
    {
        $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($data['phone'] ?? ''), true);
        if (!$ktSdt['hop_le']) {
            return ['error' => $ktSdt['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $phone = (string)$ktSdt['gia_tri'];

        $parentName = trim((string)($data['parent_name'] ?? ''));
        $dateRaw = trim((string)($data['date'] ?? ''));
        $timeRaw = trim((string)($data['time'] ?? ''));
        if ($dateRaw === '' || $timeRaw === '') {
            return ['error' => 'Vui lòng điền đầy đủ Ngày khám và Khung giờ.', 'code' => 'LOI_DU_LIEU'];
        }

        $hinhThuc = self::mapHinhThucKham((string)($data['appointment_type'] ?? ($data['hinh_thuc_kham'] ?? 'KHAM_THUONG')));
        $specialty = trim((string)($data['specialty'] ?? ''));
        $specialtyId = self::resolveSpecialtyId($specialty, (int)($data['specialty_id'] ?? ($data['ma_chuyen_khoa'] ?? 0)));
        $doctorInputs = (array)($data['doctors'] ?? []);
        if (empty($doctorInputs) && !empty($data['doctor'])) {
            $doctorInputs = [(string)$data['doctor']];
        }
        $selectedDocs = ($hinhThuc === 'KHAM_THUONG') ? [] : WorkflowStore::resolveDoctorListFromInput($doctorInputs);
        if ($hinhThuc === 'DICH_DANH_BAC_SI' && empty($selectedDocs)) {
            return ['error' => 'Vui lòng chọn ít nhất 1 bác sĩ khi đặt theo hình thức Đích danh bác sĩ.', 'code' => 'LOI_DU_LIEU'];
        }

        $forceOverride = !empty($data['booked_by_staff']) && !empty($data['force_override']);
        $overrideReason = trim((string)($data['override_reason'] ?? ''));
        if ($forceOverride && $overrideReason === '') {
            return ['error' => 'Vui lòng nhập Lý do ghi đè trùng giờ.', 'code' => 'LOI_DU_LIEU'];
        }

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
            return ['error' => $planRes['error'] ?? 'Khung giờ đặt lịch không hợp lệ hoặc đã khóa.', 'code' => 'KHUNG_GIO_KHONG_KHA_DUNG'];
        }

        $isGuest = !empty($data['is_guest']);
        $parentUserId = (int)($data['parent_user_id'] ?? 0);
        if ($parentUserId <= 0 && !$isGuest) {
            $parentUserId = (int)Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai=? AND ma_vai_tro_id=5 LIMIT 1", [$phone], 0);
        }

        $childDobInput = trim((string)($data['dob'] ?? ''));
        $childDobIso = $childDobInput !== '' ? (ClinicService::toIsoDate($childDobInput) ?: '') : '';
        $childGenderInput = trim((string)($data['gender'] ?? ''));
        $childGenderNorm = $childGenderInput !== ''
            ? (str_contains(mb_strtolower($childGenderInput, 'UTF-8'), 'nữ') || strcasecmp($childGenderInput, 'NU') === 0 ? 'Nữ' : 'Nam')
            : '';
        $childNationalIdInput = trim((string)($data['national_id'] ?? ''));

        $pid = !empty($data['patient_id']) ? (int)$data['patient_id'] : 0;
        $childNameInput = trim((string)($data['patient'] ?? ''));
        $isPlaceholderOrigin = false;
        if ($pid <= 0) {
            $hasRealChildName = ($childNameInput !== '' && !str_contains(mb_strtolower($childNameInput), 'chưa có thông tin bé'));
            if ($hasRealChildName) {
                $childKd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($childNameInput);
                foreach (PatientModel::childrenOf($phone) as $c) {
                    $nameHit = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$c['name']) === $childKd;
                    $dobHit = ($childDobIso === '' || empty($c['dob_iso']) || $c['dob_iso'] === $childDobIso);
                    if ($nameHit && $dobHit) {
                        $pid = (int)$c['id'];
                        break;
                    }
                }
            }
            // Đủ Tên + Ngày sinh hợp lệ nhưng chưa khớp hồ sơ nào -> tạo luôn hồ sơ bệnh nhi thật
            // (thay vì chỉ lưu tạm vào ghi chú lịch hẹn rồi làm mất dữ liệu bé đã nhập).
            if ($pid <= 0 && $hasRealChildName && $childDobIso !== '') {
                $createChildRes = PatientModel::create([
                    'name' => $childNameInput,
                    'dob' => $childDobIso,
                    'gender' => $childGenderNorm ?: 'Nam',
                    'national_id' => $childNationalIdInput,
                    'ghi_chu_ho_so' => trim((string)($data['ghi_chu_ho_so'] ?? '')),
                    'guardian' => $parentName,
                    'guardian_phone' => $phone,
                    'parent_relation' => trim((string)($data['parent_relation'] ?? 'Cha/Mẹ')),
                    'email' => trim((string)($data['email'] ?? '')),
                    'address' => trim((string)($data['address'] ?? '')),
                    'parent_cccd' => trim((string)($data['parent_cccd'] ?? '')),
                    'parent_user_id' => $parentUserId,
                    'skip_duplicate_check' => true,
                ], false);
                if (empty($createChildRes['error'])) {
                    $pid = (int)($createChildRes['id'] ?? 0);
                } elseif (($createChildRes['code'] ?? '') === 'TRUNG_HO_SO_BE' && !empty($createChildRes['duplicates'][0]['id'])) {
                    // Gia đình này đã có đúng bé (trùng tên + ngày sinh) -> dùng lại hồ sơ có sẵn thay vì tạo trùng.
                    $pid = (int)$createChildRes['duplicates'][0]['id'];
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
                if (!empty($conflicts[0]['is_checked_in'])) {
                    return [
                        'error' => "Bé {$conflicts[0]['child_name']} hiện đã có mặt / đang chờ khám tại phòng khám hôm nay. Không thể tạo thêm lịch hẹn mới.",
                        'code' => 'BE_DANG_TAI_PHONG_KHAM',
                    ];
                }
                return [
                    'conflict' => true,
                    'code' => 'TRUNG_LICH_BE',
                    'existing_appointment' => $conflicts[0],
                    'error' => "Bé {$conflicts[0]['child_name']} hiện đã có lịch hẹn ngày {$conflicts[0]['date']} ({$conflicts[0]['slot_label']}). Bạn có muốn đổi sang lịch mới không?",
                ];
            }
        }

        $channelInfo = self::resolveChannelEnum((string)($data['channel_label'] ?? ($data['type'] ?? '')));
        $dateIso = $planRes['date_iso'];
        $custNote = trim((string)($data['notes'] ?? ($data['customer_note'] ?? '')));
        $reason = trim((string)($data['reason'] ?? ''));
        $createdByStaff = !empty($data['booked_by_staff']);
        $staffActor = trim((string)($data['staff_actor'] ?? ''));
        $prevVisitId = !empty($data['ma_luot_kham_truoc']) ? (int)$data['ma_luot_kham_truoc'] : null;

        $legs = !empty($selectedDocs) ? $planRes['plan'] : [null];
        $bookingGroup = trim((string)($data['booking_group'] ?? ''));
        if (count($legs) >= 2 && $bookingGroup === '') {
            $bookingGroup = 'GRP-' . date('YmdHis') . '-' . random_int(100, 999);
        }

        $nowStr = date('Y-m-d H:i:s');
        $createdIds = [];
        $startedTx = Database::beginTransaction();
        try {
            foreach ($legs as $legIndex => $leg) {
                $docId = $leg ? (int)$leg['doctor_id'] : null;
                $roomCode = $leg ? (string)$leg['room'] : '';
                $roomId = $roomCode !== '' ? ClinicService::getRoomIdByLabel($roomCode) : null;
                $slotStart = $leg ? (string)$leg['time_start'] : substr($timeRaw, 0, 5);
                $timeDb = $slotStart . ':00';

                $code = 'BOOK-' . random_int(1000, 9999);
                while ((int)Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ma_dat_lich_checkin=?", [$code]) > 0) {
                    $code = 'BOOK-' . random_int(1000, 9999);
                }
                $stt = ((int)Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ngay_hen_kham=?", [$dateIso])) + 1;

                $id = (int)Database::insert(
                    "INSERT INTO phieu_hen_kham
                        (ma_dat_lich_checkin, ma_nhom_dat_lich, ma_tai_khoan_phu_huynh, ma_benh_nhi_id,
                         ho_ten_nguoi_giam_ho, so_dien_thoai_dat, ma_chuyen_khoa_id, ma_bac_si_id,
                         ma_buong_kham_id, ma_luot_kham_truoc, kenh_dat_lich, hinh_thuc_kham,
                         ngay_hen_kham, khung_gio_hen, trieu_chung_ban_dau, ghi_chu_khach_hang,
                         ghi_de_trung_gio, ly_do_ghi_de, muc_do_uu_tien, ly_do_uu_tien,
                         so_thu_tu_tiep_don, trang_thai_lich_hen, thoi_diem_dat_lich, thoi_diem_cap_nhat)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, ?, 'DA_XAC_NHAN', ?, ?)",
                    [
                        $code,
                        $bookingGroup !== '' ? $bookingGroup : null,
                        $parentUserId > 0 ? $parentUserId : null,
                        $pid > 0 ? $pid : null,
                        $parentName !== '' ? $parentName : 'Phụ huynh',
                        $phone,
                        $specialtyId,
                        $docId,
                        $roomId,
                        $prevVisitId,
                        $channelInfo['kenh'],
                        $hinhThuc,
                        $dateIso,
                        $timeDb,
                        $reason !== '' ? $reason : null,
                        $custNote !== '' ? $custNote : null,
                        $forceOverride ? 1 : 0,
                        $forceOverride ? $overrideReason : null,
                        $stt,
                        $nowStr,
                        $nowStr,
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
                    'guest_child_dob' => $childDobIso,
                    'guest_child_gender' => $childGenderNorm,
                    'guest_child_national_id' => $childNationalIdInput,
                    'parent_user_id' => $parentUserId,
                    'multi_doctor_group' => $bookingGroup,
                    'leg_index' => $legIndex,
                    'booked_by_staff' => $createdByStaff,
                    'staff_actor' => $staffActor,
                    'override_reason' => $overrideReason,
                    'created_at' => $nowStr,
                ]);
                $createdIds[] = $id;
            }
            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => 'Không thể lưu lịch hẹn do lỗi cơ sở dữ liệu. Vui lòng thử lại.', 'code' => 'LOI_HE_THONG'];
        }

        $createdRows = [];
        foreach ($createdIds as $cid) {
            $r = self::find($cid);
            if ($r) {
                $createdRows[] = $r;
            }
        }
        if (empty($createdRows)) {
            return ['error' => 'Không thể tạo phiếu hẹn khám.', 'code' => 'LOI_HE_THONG'];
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
                'title' => ($createdByStaff ? 'Lễ tân vừa đặt lịch hộ cho ' : 'Đặt lịch thành công cho ') . ($isPlaceholderOrigin ? ($parentName ?: $phone) : ('bé ' . $primary['patient'])),
                'content' => 'Lịch hẹn ngày ' . $primary['date'] . ' - ' . $docDesc . '.',
                'channel' => 'Hệ thống',
                'phone' => $phone,
                'user_id' => $parentUserId ?: null,
            ]);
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

    public static function cancel($id, ?string $reason = null, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if (!empty($options['is_customer'])) {
            $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
            if (!$guard['allowed']) {
                return ['error' => $guard['reason'], 'code' => 'KHOA_HUY_LICH'];
            }
        }
        if (in_array($appt['workflow_status'], ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return ['error' => 'Ca khám đang diễn ra hoặc đã hoàn tất, không thể hủy lịch.', 'code' => 'KHOA_HUY_LICH'];
        }
        if (in_array($appt['workflow_status'], ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
            return ['error' => 'Lịch hẹn này đã được hủy hoặc chuyển vắng mặt trước đó.', 'code' => 'LICH_DA_HUY'];
        }

        $cancelReason = trim((string)$reason);
        if ($cancelReason === '') {
            if (!empty($options['require_reason'])) {
                return ['error' => 'Vui lòng chọn hoặc nhập lý do hủy lịch.', 'code' => 'LOI_DU_LIEU'];
            }
            $cancelReason = !empty($options['no_show']) ? 'Khách vắng mặt' : 'Khách hàng / nhân viên hủy lịch';
        }

        // Nếu lịch đã vào Hàng đợi [CHO_KHAM] -> gọi hủy lượt để KHÓA & ẨN bên Bác sĩ & đồng bộ phieu_hen_kham sang DA_HUY!
        if ($appt['workflow_status'] === 'cho_kham' && !empty($appt['queue_number'])) {
            $actorLabel = !empty($options['is_customer']) ? 'Khách hàng (Online)' : (string)($options['staff_actor'] ?? 'Lễ tân');
            $qRes = QueueModel::cancel($appt['queue_number'], $cancelReason, $actorLabel);
            if (!empty($qRes['error'])) {
                return $qRes;
            }
            if (!empty($options['is_customer'])) {
                NotificationModel::create([
                    'title' => 'Khách vừa tự hủy lịch hẹn Online (đang chờ khám)',
                    'content' => "Phụ huynh {$appt['parent_name']} ({$appt['phone']}) đã hủy lịch ngày {$appt['date']} ({$appt['time_range']}). Lý do: {$cancelReason}",
                    'role_target' => 'LE_TAN',
                    'phone' => null,
                ]);
            }
            return self::find($appt['db_id']) ?? $appt;
        }

        $targetIds = [(int)$appt['db_id']];
        if (!empty($appt['booking_group']) && empty($options['single_only'])) {
            foreach (Database::fetchAll("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen NOT IN ('HOAN_TAT','DA_HUY')", [$appt['booking_group']]) as $r) {
                $targetIds[] = (int)$r['ma_phieu_hen_id'];
            }
            $targetIds = array_values(array_unique($targetIds));
        }

        $nowStr = date('Y-m-d H:i:s');
        foreach ($targetIds as $dbId) {
            Database::execute(
                "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy=?, thoi_diem_huy=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$cancelReason, $nowStr, $nowStr, $dbId]
            );
            // Đảm bảo dọn luôn hàng đợi/EMR nếu có gắn với phiếu hẹn này
            Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='cancelled', hien_thi_ben_bac_si=0, ly_do_huy_luot=? WHERE ma_phieu_hen_id=? AND trang_thai='waiting'", [$cancelReason, $dbId]);
            Database::execute("UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0 WHERE ma_phieu_hen_id=? AND trang_thai_ca='CHO_KHAM'", [$dbId]);
            WorkflowStore::patchMeta('wf_appt_' . $dbId, [
                'cancelled_at' => $nowStr,
                'cancelled_by' => $options['actor'] ?? (!empty($options['is_customer']) ? 'customer' : 'staff'),
                'no_show' => !empty($options['no_show']),
                'customer_updated_at' => !empty($options['is_customer']) ? date('d/m/Y H:i') : ($appt['customer_updated_at'] ?? ''),
            ]);
        }

        // Đồng bộ thông báo 2 chiều TV1 <-> TV2 (Quy ước 8)
        if (empty($options['skip_notification'])) {
            if (!empty($options['is_customer'])) {
                NotificationModel::create([
                    'title' => 'Khách vừa tự hủy lịch hẹn Online',
                    'content' => "Phụ huynh {$appt['parent_name']} ({$appt['phone']}) đã hủy lịch ngày {$appt['date']} ({$appt['time_range']}). Lý do: {$cancelReason}",
                    'role_target' => 'LE_TAN',
                    'phone' => null,
                ]);
            } elseif (!empty($appt['phone'])) {
                NotificationModel::create([
                    'title' => !empty($options['no_show']) ? 'Lịch hẹn đã chuyển Vắng mặt' : 'Lịch hẹn đã được hủy bởi Phòng khám',
                    'content' => "Lịch ngày {$appt['date']} ({$appt['time_range']}) của {$appt['patient']}. Lý do: {$cancelReason}",
                    'role_target' => 'PHU_HUYNH',
                    'phone' => $appt['phone'],
                    'user_id' => $appt['parent_user_id'] ?: null,
                ]);
            }
        }

        WorkflowStore::bumpSyncTick('appointment_cancelled');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function bulkCancel(array $ids, string $reason, array $options = []): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('trim', array_map('strval', $ids)), fn($x) => $x !== '')));
        if (empty($cleanIds)) {
            return ['ok' => false, 'error' => 'Vui lòng tích chọn ít nhất 1 lịch hẹn để hủy/xóa.'];
        }
        $cancelledCount = 0;
        $startedTx = Database::beginTransaction();
        try {
            foreach ($cleanIds as $id) {
                $res = self::cancel($id, $reason, array_merge($options, ['single_only' => true, 'skip_notification' => true]));
                if (empty($res['error'])) {
                    $cancelledCount++;
                }
            }
            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['ok' => false, 'error' => 'Lỗi hệ thống khi hủy hàng loạt lịch hẹn.'];
        }
        WorkflowStore::bumpSyncTick('appointment_bulk_cancelled');
        return ['ok' => true, 'count' => $cancelledCount];
    }

    public static function reschedule($id, $date, $time, array $options = []): array
    {
        if (empty($date) || empty($time)) {
            return ['error' => 'Vui lòng chọn ngày và giờ mới.', 'code' => 'LOI_DU_LIEU'];
        }
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if (!empty($options['is_customer'])) {
            $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
            if (!$guard['allowed']) {
                return ['error' => $guard['reason'], 'code' => 'KHOA_DOI_LICH'];
            }
        } elseif (in_array($appt['workflow_status'], ['cho_kham', 'dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return ['error' => 'Lịch hẹn đã vào Hàng đợi Chờ khám hoặc đã khám, đã khóa đổi ngày/giờ hẹn.', 'code' => 'KHOA_DOI_LICH'];
        } elseif (empty($options['allow_restore']) && in_array($appt['workflow_status'], ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
            return ['error' => 'Lịch hẹn đã hủy hoặc vắng mặt. Vui lòng dùng chức năng Hoàn tác / Đặt lại.', 'code' => 'LICH_DA_HUY'];
        }

        $groupIds = [(int)$appt['db_id']];
        $docIds = [];
        if (!empty($appt['booking_group'])) {
            $gRows = Database::fetchAll(
                "SELECT ma_phieu_hen_id, ma_bac_si_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen != 'DA_HUY' ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
                [$appt['booking_group']]
            );
            // Khi khôi phục từ Tab Lịch đã hủy, toàn bộ chân lịch trong nhóm đều ở DA_HUY -> truy vấn lại đủ chân lịch của nhóm để không mất bác sĩ
            if (empty($gRows) && !empty($options['allow_restore'])) {
                $gRows = Database::fetchAll(
                    "SELECT ma_phieu_hen_id, ma_bac_si_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
                    [$appt['booking_group']]
                );
            }
            if (!empty($gRows)) {
                $groupIds = array_map(fn($x) => (int)$x['ma_phieu_hen_id'], $gRows);
                $docIds = array_values(array_filter(array_map(fn($x) => (int)($x['ma_bac_si_id'] ?? 0), $gRows)));
            } elseif (!empty($appt['doctor_id'])) {
                $docIds = [(int)$appt['doctor_id']];
            }
        } elseif (!empty($appt['doctor_id'])) {
            $docIds = [(int)$appt['doctor_id']];
        }

        // Form KH-06: Khách hàng KHÔNG được tự đổi loại lịch/bác sĩ (trừ trường hợp xác nhận đổi lịch trùng bé ở Form KH-05)
        $allowChangeDoctors = empty($options['is_customer']) || !empty($options['allow_change_doctors']);
        if ($allowChangeDoctors && !empty($options['doctors']) && is_array($options['doctors'])) {
            $resolved = WorkflowStore::resolveDoctorListFromInput($options['doctors']);
            $docIds = array_column($resolved, 'id');
        }

        $hinhThuc = ($allowChangeDoctors && isset($options['appointment_type']))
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
            $groupIds,
            !empty($options['force_override'])
        );
        if (empty($planRes['ok'])) {
            return ['error' => $planRes['error'] ?? 'Khung giờ mới không khả dụng.', 'code' => 'KHUNG_GIO_KHONG_KHA_DUNG'];
        }

        $dateIso = $planRes['date_iso'];
        $legs = !empty($docIds) ? $planRes['plan'] : [null];
        $groupCode = $appt['booking_group'];
        if (count($legs) >= 2 && $groupCode === '') {
            $groupCode = 'GRP-' . date('YmdHis') . '-' . random_int(100, 999);
        } elseif (count($legs) <= 1) {
            $groupCode = '';
        }

        $nowStr = date('Y-m-d H:i:s');
        $isCust = !empty($options['is_customer']);
        $newNote = array_key_exists('notes', $options) ? trim((string)$options['notes']) : null;

        $startedTx = Database::beginTransaction();
        try {
            $activeTargetIds = [];
            foreach ($legs as $idx => $leg) {
                $targetDbId = $groupIds[$idx] ?? null;
                $gio_bat_dau_chuan = $leg
                    ? (string)$leg['time_start']
                    : (string)($planRes['slot']['time_start'] ?? substr((string)$time, 0, 5));
                $slotTimeDb = $gio_bat_dau_chuan . ':00';
                $docId = $leg ? (int)$leg['doctor_id'] : null;
                $roomId = ($leg && !empty($leg['room'])) ? ClinicService::getRoomIdByLabel((string)$leg['room']) : null;

                if ($targetDbId) {
                    Database::execute(
                        "UPDATE phieu_hen_kham
                         SET ngay_hen_kham=?, khung_gio_hen=?, hinh_thuc_kham=?, ma_bac_si_id=?, ma_buong_kham_id=?,
                             ma_nhom_dat_lich=?, trang_thai_lich_hen='DA_XAC_NHAN', ly_do_huy=NULL, thoi_diem_huy=NULL,
                             so_lan_doi_lich = so_lan_doi_lich + 1, co_khach_vua_cap_nhat = ?, thoi_diem_cap_nhat = ?
                         WHERE ma_phieu_hen_id=?",
                        [$dateIso, $slotTimeDb, $hinhThuc, $docId, $roomId, $groupCode !== '' ? $groupCode : null, $isCust ? 1 : 0, $nowStr, $targetDbId]
                    );
                    if ($newNote !== null) {
                        Database::execute("UPDATE phieu_hen_kham SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=?", [$newNote !== '' ? $newNote : null, $targetDbId]);
                    }
                    Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='cancelled', hien_thi_ben_bac_si=0, ly_do_huy_luot=COALESCE(ly_do_huy_luot, 'Đổi sang lịch hẹn mới'), ma_phieu_hen_id=NULL WHERE ma_phieu_hen_id=? AND trang_thai IN ('waiting','cancelled')", [$targetDbId]);
                    Database::execute("UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0, ma_phieu_hen_id=NULL WHERE ma_phieu_hen_id=? AND trang_thai_ca='CHO_KHAM'", [$targetDbId]);
                    $activeTargetIds[] = $targetDbId;
                } else {
                    // Đổi từ 1 BS lên >= 2 BS: chèn thêm chân lịch mới trong cùng nhóm (không làm rơi BS!)
                    $code = 'BOOK-' . random_int(1000, 9999);
                    while ((int)Database::fetchValue("SELECT COUNT(*) FROM phieu_hen_kham WHERE ma_dat_lich_checkin=?", [$code]) > 0) {
                        $code = 'BOOK-' . random_int(1000, 9999);
                    }
                    $newLegId = (int)Database::insert(
                        "INSERT INTO phieu_hen_kham
                            (ma_dat_lich_checkin, ma_nhom_dat_lich, ma_tai_khoan_phu_huynh, ma_benh_nhi_id,
                             ho_ten_nguoi_giam_ho, so_dien_thoai_dat, ma_chuyen_khoa_id, ma_bac_si_id, ma_buong_kham_id,
                             kenh_dat_lich, hinh_thuc_kham, ngay_hen_kham, khung_gio_hen, trieu_chung_ban_dau,
                             ghi_chu_khach_hang, trang_thai_lich_hen, co_khach_vua_cap_nhat, thoi_diem_dat_lich, thoi_diem_cap_nhat)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'DA_XAC_NHAN', ?, ?, ?)",
                        [
                            $code,
                            $groupCode !== '' ? $groupCode : null,
                            $appt['parent_user_id'] ?: null,
                            $appt['patient_id'] ?: null,
                            $appt['parent_name'],
                            $appt['phone'],
                            $appt['specialty_id'] ?: null,
                            $docId,
                            $roomId,
                            $appt['kenh_raw'],
                            $hinhThuc,
                            $dateIso,
                            $slotTimeDb,
                            $appt['reason'] ?: null,
                            $newNote !== null ? ($newNote !== '' ? $newNote : null) : ($appt['customer_note'] ?: null),
                            $isCust ? 1 : 0,
                            $nowStr,
                            $nowStr,
                        ]
                    );
                    $activeTargetIds[] = $newLegId;
                    $targetDbId = $newLegId;
                }

                $metaPatch = [
                    'channel_label' => $appt['channel_label'],
                    'is_placeholder_child' => $appt['is_placeholder_child'],
                    'guest_parent_name' => $appt['parent_name'],
                    'guest_phone' => $appt['phone'],
                    'guest_child_name' => $appt['patient'] !== 'Chưa có thông tin bé' ? $appt['patient'] : '',
                    'guest_child_dob' => $appt['dob'] ?? '',
                    'guest_child_gender' => $appt['gender'] ?? '',
                    'guest_child_national_id' => $appt['national_id'] ?? '',
                    'parent_user_id' => $appt['parent_user_id'],
                    'multi_doctor_group' => $groupCode,
                    'leg_index' => $idx,
                    'no_show' => false,
                    'cancelled_from_queue' => false,
                    'arrived_at' => '',
                    'vitals_completed' => false,
                    'queue_number' => '',
                    'reschedule_count' => (int)($appt['reschedule_count'] ?? 0) + 1,
                    'last_rescheduled_at' => $nowStr,
                ];
                if ($isCust) {
                    $metaPatch['customer_updated_at'] = date('d/m/Y H:i');
                }
                if (array_key_exists('specialty', $options)) {
                    $metaPatch['specialty'] = trim((string)$options['specialty']);
                }
                WorkflowStore::patchMeta('wf_appt_' . $targetDbId, $metaPatch);
            }

            // Đổi từ >= 2 BS xuống 1 BS: hủy sạch các chân dư thừa để không để lại lịch mồ côi
            foreach ($groupIds as $oldId) {
                if (!in_array($oldId, $activeTargetIds, true)) {
                    Database::execute(
                        "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy='Giảm số bác sĩ khi đổi lịch', thoi_diem_huy=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                        [$nowStr, $nowStr, $oldId]
                    );
                }
            }

            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => 'Lỗi hệ thống khi đổi lịch hẹn. Vui lòng thử lại.', 'code' => 'LOI_HE_THONG'];
        }

        $targetNotifyRole = $isCust ? 'LE_TAN' : 'PHU_HUYNH';
        NotificationModel::create([
            'title' => $isCust
                ? 'Phụ huynh vừa đổi lịch khám Online'
                : ('Đã cập nhật giờ khám cho ' . ($appt['patient'] !== 'Chưa có thông tin bé' ? 'bé ' . $appt['patient'] : $appt['parent_name'])),
            'content' => 'Lịch hẹn mới: ' . WorkflowStore::formatSlotLabel(substr((string)$time, 0, 5)) . ' ngày ' . ClinicService::toVnDate($dateIso) . '.',
            'role_target' => $targetNotifyRole,
            'channel' => 'Hệ thống',
            'phone' => $isCust ? null : $appt['phone'],
            'user_id' => $isCust ? null : ($appt['parent_user_id'] ?: null),
        ]);
        WorkflowStore::bumpSyncTick('appointment_rescheduled');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function restore($id, ?string $newDate = null, ?string $newTime = null, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn cần hoàn tác.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        // Chỉ cho phép hoàn tác từ Tab "Lịch đã hủy" ([DA_HUY]); ca vắng mặt/hủy lượt tiếp nhận mới qua LT-4
        if ($appt['workflow_status'] !== 'da_huy') {
            return ['error' => 'Chỉ có thể Hoàn tác / Đặt lại đối với lịch ở trạng thái [Đã hủy].', 'code' => 'TRANG_THAI_KHONG_HOP_LE'];
        }
        $targetDate = trim((string)($newDate ?: $appt['date_iso']));
        $targetTime = trim((string)($newTime ?: $appt['time']));
        if (!$appt['is_placeholder_child'] && !empty($appt['patient_id'])) {
            $conflicts = WorkflowStore::findOpenAppointmentsForChild((int)$appt['patient_id'], (int)$appt['db_id']);
            if (!empty($conflicts)) {
                return [
                    'error' => "Bé {$appt['patient']} hiện đang có lịch hẹn khác chưa hoàn tất ngày {$conflicts[0]['date']} ({$conflicts[0]['slot_label']}). Vui lòng sửa trực tiếp lịch kia.",
                    'code' => 'TRUNG_LICH_BE',
                ];
            }
        }
        $res = self::reschedule($appt['db_id'], $targetDate, $targetTime, array_merge($options, [
            'staff_actor' => $options['staff_actor'] ?? 'Lễ tân',
            'allow_restore' => true,
        ]));
        if (!empty($res['error'])) {
            $res['code'] = 'SLOT_CU_KHONG_KHA_DUNG';
            $res['du_lieu_lich_cu'] = $appt;
        }
        return $res;
    }

    /**
     * Tác dụng: Xử lý trường hợp khách đến quầy nhưng lịch hẹn thuộc ngày khác (Form LT-07).
     * Logic chạy:
     *   1. Kiểm tra lịch hẹn tồn tại và đang còn hiệu lực (chặn lịch đã hủy, vắng mặt, đã tiếp nhận hoặc đã hoàn tất).
     *   2. Kiểm tra phương án xử lý hợp lệ: GIU_LICH_CU (giữ lịch cũ) hoặc DOI_HOM_NAY / DOI_VE_HOM_NAY (dời về hôm nay).
     *   3. Nếu dời về hôm nay -> cập nhật ngày khám cho cả nhóm lịch (nếu nhiều bác sĩ), lưu ghi chú nội bộ và gửi thông báo sang Cổng Phụ huynh.
     * Các biến chính:
     *   - $id: Mã hoặc ID phiếu hẹn khám.
     *   - $action: Phương án xử lý (doi_hom_nay / doi_ve_hom_nay / giu_lich_cu / keep).
     *   - $reason: Lý do hoặc ghi chú lễ tân nhập.
     *   - $lich_hen: Dữ liệu lịch hẹn hiện tại.
     *   - $che_do_chuan: Chuỗi phương án đã chuẩn hóa in hoa.
     *   - $ds_id_cap_nhat: Danh sách ID các chân lịch trong nhóm cần dời ngày.
     */
    public static function handleWrongDate($id, string $action, string $reason = ''): array
    {
        $lich_hen = self::find($id);
        if (!$lich_hen) {
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if (!in_array($lich_hen['workflow_status'], ['da_dat_lich', 'chua_den'], true)) {
            return ['error' => 'Lịch hẹn đã được tiếp nhận, đã hủy hoặc đã hoàn tất nên không thể xử lý đi nhầm ngày.', 'code' => 'TRANG_THAI_KHONG_HOP_LE'];
        }

        $che_do_chuan = strtoupper(trim($action));
        if (in_array($che_do_chuan, ['GIU_LICH_CU', 'KEEP'], true)) {
            return [
                'ok' => true,
                'code' => 'GIU_LICH_CU',
                'message' => "Đã giữ nguyên lịch hẹn ngày {$lich_hen['date']} ({$lich_hen['time_range']}).",
                'appointment' => $lich_hen,
            ];
        }
        if (!in_array($che_do_chuan, ['DOI_HOM_NAY', 'DOI_VE_HOM_NAY', 'CONVERT_TO_TODAY'], true)) {
            return ['error' => 'Phương án xử lý lịch đi nhầm ngày không hợp lệ.', 'code' => 'LOI_DU_LIEU'];
        }

        $ngay_hom_nay = date('Y-m-d');
        if ($lich_hen['date_iso'] === $ngay_hom_nay) {
            return [
                'ok' => true,
                'code' => 'DA_LA_HOM_NAY',
                'message' => 'Lịch hẹn này đã thuộc ngày hôm nay, sẵn sàng tiếp nhận ngay.',
                'appointment' => $lich_hen,
            ];
        }
        $gio_hien_tai = date('H:i');
        $thoi_diem_hien_tai = date('Y-m-d H:i:s');
        $ly_do_ghi_nhan = trim($reason) !== '' ? trim($reason) : 'Khách đi nhầm ngày — dời lịch về hôm nay tại quầy';

        $ds_id_cap_nhat = [(int)$lich_hen['db_id']];
        if (!empty($lich_hen['booking_group'])) {
            foreach (Database::fetchAll("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen != 'DA_HUY'", [$lich_hen['booking_group']]) as $r) {
                $ds_id_cap_nhat[] = (int)$r['ma_phieu_hen_id'];
            }
            $ds_id_cap_nhat = array_values(array_unique($ds_id_cap_nhat));
        }

        foreach ($ds_id_cap_nhat as $dbId) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ngay_hen_kham=?, ghi_chu_noi_bo=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$ngay_hom_nay, $ly_do_ghi_nhan, $thoi_diem_hien_tai, $dbId]
            );
            WorkflowStore::patchMeta('wf_appt_' . $dbId, [
                'wrong_date_moved_from' => $lich_hen['date_iso'],
                'wrong_date_reason' => $ly_do_ghi_nhan,
                'moved_to_today_at' => $thoi_diem_hien_tai,
            ]);
        }

        if (!empty($lich_hen['phone'])) {
            NotificationModel::create([
                'title' => 'Lịch hẹn đã được dời về hôm nay',
                'content' => "Lịch hẹn ngày {$lich_hen['date']} của {$lich_hen['patient']} đã được Lễ tân dời về hôm nay (" . ClinicService::toVnDate($ngay_hom_nay) . ") lúc {$gio_hien_tai}. Lý do: {$ly_do_ghi_nhan}",
                'role_target' => 'PHU_HUYNH',
                'phone' => $lich_hen['phone'],
                'user_id' => $lich_hen['parent_user_id'] ?: null,
            ]);
        }
        WorkflowStore::bumpSyncTick('wrong_date_moved_today');
        return [
            'ok' => true,
            'code' => 'DOI_VE_HOM_NAY_THANH_CONG',
            'message' => 'Đã dời lịch hẹn về hôm nay và đồng bộ lên Cổng Phụ huynh.',
            'appointment' => self::find($lich_hen['db_id']) ?? $lich_hen,
        ];
    }

    public static function update($id, array $data): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if (in_array($appt['workflow_status'], ['cho_thanh_toan', 'da_thanh_toan', 'da_huy', 'da_huy_luot'], true)) {
            return ['error' => 'Lịch hẹn đã kết thúc hoặc hủy, không thể sửa.', 'code' => 'KHOA_SUA_LICH'];
        }

        $date = trim((string)($data['date'] ?? '')) ?: $appt['date_iso'];
        $time = trim((string)($data['time'] ?? '')) ?: $appt['time'];
        $dateIso = ClinicService::toIsoDate($date) ?: $appt['date_iso'];
        $timeShort = substr($time, 0, 5);
        $slotChanged = ($dateIso !== $appt['date_iso']) || ($timeShort !== $appt['time']);

        // Quy ước 3: Khóa đổi ngày/giờ hẹn ngay khi đã vào Hàng đợi [CHO_KHAM] trở đi
        if ($slotChanged && in_array($appt['workflow_status'], ['cho_kham', 'dang_kham'], true)) {
            return ['error' => 'Bệnh nhi đã vào Hàng đợi [Chờ khám] hoặc đang khám, đã khóa đổi ngày/giờ hẹn.', 'code' => 'KHOA_DOI_LICH'];
        }

        $doctorRaw = trim((string)($data['doctor'] ?? ''));
        $isBlankDoc = ($doctorRaw === '' || strtolower($doctorRaw) === 'any' || str_contains(mb_strtolower($doctorRaw, 'UTF-8'), 'tự sắp xếp') || str_contains(mb_strtolower($doctorRaw, 'UTF-8'), 'chưa gán'));

        $la_lich_tai_kham_goc = (($appt['hinh_thuc_kham'] ?? '') === 'TAI_KHAM');
        if (isset($data['appointment_type']) && trim((string)$data['appointment_type']) !== '') {
            $hinhThuc = self::mapHinhThucKham((string)$data['appointment_type']);
        } elseif ($la_lich_tai_kham_goc) {
            // Riêng Hẹn lịch tái khám luôn giữ nguyên loại gắn với ca khám gốc
            $hinhThuc = 'TAI_KHAM';
        } elseif ($isBlankDoc) {
            $hinhThuc = 'KHAM_THUONG';
        } else {
            $hinhThuc = 'DICH_DANH_BAC_SI';
        }
        $specialty = array_key_exists('specialty', $data) ? trim((string)$data['specialty']) : $appt['specialty'];
        $specialtyId = self::resolveSpecialtyId($specialty, (int)($data['specialty_id'] ?? $appt['specialty_id']));

        $isUnassignedDoc = $isBlankDoc;
        if (!$la_lich_tai_kham_goc) {
            if ($isUnassignedDoc) {
                $hinhThuc = 'KHAM_THUONG';
            } elseif ($hinhThuc === 'KHAM_THUONG') {
                $hinhThuc = 'DICH_DANH_BAC_SI';
            }
        }

        $docId = $appt['doctor_id'] ?: null;
        $roomId = ($appt['room'] && $appt['room'] !== 'Chờ điều phối') ? ClinicService::getRoomIdByLabel($appt['room']) : null;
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
            return ['error' => 'Ca hẹn đang được bác sĩ thăm khám trực tiếp, không thể đổi bác sĩ lúc này.', 'code' => 'KHOA_CHUYEN_BS'];
        }

        if ($slotChanged || $docChanged) {
            $checkDocs = ($docId && !$isUnassignedDoc) ? [$docId] : [];
            $ds_id_loai_tru_nhom = [(int)$appt['db_id']];
            if (!empty($appt['booking_group'])) {
                foreach (Database::fetchAll(
                    "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen != 'DA_HUY'",
                    [$appt['booking_group']]
                ) as $dong_nhom) {
                    $ds_id_loai_tru_nhom[] = (int)$dong_nhom['ma_phieu_hen_id'];
                }
                $ds_id_loai_tru_nhom = array_values(array_unique($ds_id_loai_tru_nhom));
            }
            $planRes = WorkflowStore::validateAndPlanBookingSlots($dateIso, $timeShort, $checkDocs, $specialty, (int)$appt['db_id'], $ds_id_loai_tru_nhom);
            if (empty($planRes['ok'])) {
                return ['error' => $planRes['error'] ?? 'Khung giờ hoặc bác sĩ không khả dụng.', 'code' => 'KHUNG_GIO_KHONG_KHA_DUNG'];
            }
        }

        $reason = array_key_exists('reason', $data) ? trim((string)$data['reason']) : $appt['reason'];
        $notes = array_key_exists('notes', $data) ? trim((string)$data['notes']) : $appt['customer_note'];
        $internalNote = array_key_exists('internal_note', $data) ? trim((string)$data['internal_note']) : $appt['internal_note'];

        $parName = trim((string)($data['parent_name'] ?? ''));
        if ($parName !== '') {
            $kt_ten_ph = BoKiemTraDuLieu::kiem_tra_ho_ten($parName, 'Họ tên phụ huynh', true);
            if (!$kt_ten_ph['hop_le']) {
                return ['error' => $kt_ten_ph['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $parName = (string)$kt_ten_ph['gia_tri'];
        }
        $patNameCheck = trim((string)($data['patient'] ?? ''));
        if ($patNameCheck !== '' && !str_contains(mb_strtolower($patNameCheck, 'UTF-8'), 'chưa có thông tin bé')) {
            $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten($patNameCheck, 'Họ tên bé', false);
            if (!$kt_ten_be['hop_le']) {
                return ['error' => $kt_ten_be['loi'], 'code' => 'LOI_DU_LIEU'];
            }
        }
        $dobCheck = trim((string)($data['dob'] ?? ''));
        if ($dobCheck !== '') {
            $kt_ngay_sinh = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($dobCheck);
            if (!$kt_ngay_sinh['hop_le']) {
                return ['error' => $kt_ngay_sinh['loi'], 'code' => 'LOI_DU_LIEU'];
            }
        }
        $phoneRaw = trim((string)($data['phone'] ?? ''));
        $phone = $appt['phone'];
        if ($phoneRaw !== '') {
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($phoneRaw, true);
            if (!$ktSdt['hop_le']) {
                return ['error' => $ktSdt['loi'], 'code' => 'LOI_DU_LIEU'];
            }
            $phone = (string)$ktSdt['gia_tri'];
        }

        Database::execute(
            "UPDATE phieu_hen_kham
             SET ma_chuyen_khoa_id=?, ma_bac_si_id=?, ma_buong_kham_id=?, hinh_thuc_kham=?,
                 ngay_hen_kham=?, khung_gio_hen=?, trieu_chung_ban_dau=?, ghi_chu_khach_hang=?,
                 ghi_chu_noi_bo=?, ho_ten_nguoi_giam_ho=?, so_dien_thoai_dat=?,
                 so_lan_doi_lich = so_lan_doi_lich + ?, thoi_diem_cap_nhat=?
             WHERE ma_phieu_hen_id=?",
            [
                $specialtyId,
                $docId,
                $roomId,
                $hinhThuc,
                $dateIso,
                $timeShort . ':00',
                $reason !== '' ? $reason : null,
                $notes !== '' ? $notes : null,
                $internalNote !== '' ? $internalNote : null,
                $parName !== '' ? $parName : $appt['parent_name'],
                $phone,
                $slotChanged ? 1 : 0,
                date('Y-m-d H:i:s'),
                $appt['db_id'],
            ]
        );

        $patName = trim((string)($data['patient'] ?? ''));
        $dob = trim((string)($data['dob'] ?? ''));
        $gender = trim((string)($data['gender'] ?? ''));
        $nationalId = trim((string)($data['national_id'] ?? ''));
        $existingPatId = (int)($appt['patient_id'] ?? 0);

        $metaPatch = [
            'specialty' => $specialty,
            'guest_parent_name' => $parName !== '' ? $parName : $appt['parent_name'],
            'guest_phone' => $phone,
        ];
        if ($patName !== '') {
            $metaPatch['guest_child_name'] = $patName;
        }
        if ($dob !== '') {
            $metaPatch['guest_child_dob'] = ClinicService::toIsoDate($dob) ?: $dob;
        }
        if ($gender !== '') {
            $metaPatch['guest_child_gender'] = str_contains(mb_strtolower($gender, 'UTF-8'), 'nữ') ? 'Nữ' : 'Nam';
        }
        if (array_key_exists('national_id', $data)) {
            $metaPatch['guest_child_national_id'] = $nationalId;
        }
        if (!empty($data['is_customer'])) {
            $metaPatch['customer_updated_at'] = date('d/m/Y H:i');
        }
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], $metaPatch);

        if ($patName !== '' && empty($appt['is_placeholder_child']) && $existingPatId > 0) {
            $patUpdPayload = array_filter([
                'name' => $patName,
                'guardian' => $parName,
                'guardian_phone' => $phone,
                'dob' => $dob,
                'gender' => $gender,
            ], fn($v) => $v !== '');
            if (array_key_exists('national_id', $data)) {
                $patUpdPayload['national_id'] = $nationalId;
            }
            $updPat = PatientModel::update($existingPatId, $patUpdPayload, false);
            if (!empty($updPat['error'])) {
                return ['error' => $updPat['error'], 'code' => 'LOI_DU_LIEU'];
            }
        }

        if (($slotChanged || $docChanged) && !empty($phone) && empty($data['is_customer'])) {
            $ten_be_thong_bao = $patName !== '' ? $patName : $appt['patient'];
            $ten_ph_thong_bao = $parName !== '' ? $parName : $appt['parent_name'];
            NotificationModel::create([
                'title' => 'Lễ tân vừa cập nhật thông tin lịch hẹn',
                'content' => 'Lịch hẹn ' . ($ten_be_thong_bao !== 'Chưa có thông tin bé' ? 'bé ' . $ten_be_thong_bao : $ten_ph_thong_bao) . ' — ' . ClinicService::toVnDate($dateIso) . ' · ' . WorkflowStore::formatSlotLabel($timeShort) . '.',
                'role_target' => 'PHU_HUYNH',
                'phone' => $phone,
                'user_id' => $appt['parent_user_id'] ?: null,
            ]);
        }

        WorkflowStore::bumpSyncTick('appointment_updated');
        return self::find($appt['db_id']) ?? $appt;
    }

    public static function markArrived($id, array $options = []): array
    {
        $appt = self::find($id);
        if (!$appt) {
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if ($appt['status'] === 'cancelled') {
            return ['error' => 'Lịch hẹn đã bị hủy hoặc vắng mặt. Nếu khách quay lại, vui lòng chọn [Tiếp nhận lại].', 'code' => 'LICH_DA_HUY'];
        }
        if (in_array($appt['workflow_status'], ['cho_kham', 'dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return ['error' => 'Lịch hẹn này đã được tiếp nhận vào Hàng đợi trước đó, không thể tiếp nhận trùng.', 'code' => 'DA_TIEP_NHAN_TRUNG'];
        }
        // Kiểm tra đi nhầm ngày (Form LT-07)
        $todayIso = date('Y-m-d');
        if ($appt['date_iso'] !== $todayIso) {
            return [
                'error' => "Lịch hẹn này thuộc ngày {$appt['date']} (không phải hôm nay). Vui lòng mở hộp xử lý đi nhầm ngày (Form LT-07).",
                'code' => 'KHACH_DI_NHAM_NGAY',
                'wrong_date' => true,
                'appointment' => $appt,
            ];
        }
        // Kiểm tra BS của lịch có vừa báo nghỉ đột xuất không
        if (!empty($appt['doctor_id'])) {
            $doc = DoctorModel::find((int)$appt['doctor_id']);
            if ($doc && DoctorModel::isDoctorOffOnDate($doc, $todayIso, $appt['time'])) {
                return [
                    'error' => "Bác sĩ {$doc['name']} vừa báo tạm nghỉ. Vui lòng đổi sang bác sĩ cùng chuyên khoa trước khi tiếp nhận!",
                    'code' => 'BAC_SI_DANG_NGHI',
                    'appointment' => $appt,
                ];
            }
        }

        // Tính chênh lệch sớm / trễ so với giờ hẹn
        $slotTs = strtotime($todayIso . ' ' . $appt['time'] . ':00');
        $diffMin = $slotTs ? (int)round((time() - $slotTs) / 60) : 0;
        $arrivalLabel = $diffMin < -5
            ? ('Đến sớm ' . abs($diffMin) . ' phút (linh động nhận vào khám ngay)')
            : ($diffMin > 10 ? ('Đến trễ ' . $diffMin . ' phút') : 'Đến đúng giờ');

        // Nếu chưa đo sinh hiệu (vitals_completed) và chưa có cờ prepare_only:
        // tuyệt đối không ghi nhận DA_CHECK_IN / arrived_at hay đẩy vào [Chờ khám].
        if (!empty($options['prepare_only']) || empty($options['vitals_completed'])) {
            $appt['arrival_diff_minutes'] = $diffMin;
            $appt['arrival_label'] = $arrivalLabel;
            $appt['needs_vitals'] = empty($appt['vitals_completed']);
            return $appt;
        }

        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN', thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?", [date('Y-m-d H:i:s'), $appt['db_id']]);
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], [
            'arrived_at' => date('Y-m-d H:i:s'),
            'vitals_completed' => true,
            'no_show' => false,
            'early_checkin_note' => trim((string)($options['early_note'] ?? $arrivalLabel)),
        ]);

        // Đồng bộ trạng thái [Chờ khám] sang Cổng Phụ huynh (chỉ khi đã đo sinh hiệu xong)
        if (!empty($appt['phone'])) {
            NotificationModel::create([
                'title' => 'Quầy Lễ tân đã tiếp nhận bạn vào Chờ khám',
                'content' => "Lịch hẹn {$appt['time_range']} hôm nay đã chuyển sang trạng thái [Chờ khám].",
                'role_target' => 'PHU_HUYNH',
                'phone' => $appt['phone'],
                'user_id' => $appt['parent_user_id'] ?: null,
            ]);
        }

        WorkflowStore::bumpSyncTick('appointment_arrived');
        $updated = self::find($appt['db_id']) ?? $appt;
        $updated['arrival_diff_minutes'] = $diffMin;
        $updated['arrival_label'] = $arrivalLabel;
        return $updated;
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
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='DANG_KHAM', thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?", [date('Y-m-d H:i:s'), $appt['db_id']]);
        WorkflowStore::bumpSyncTick('appointment_started');
        return self::find($appt['db_id']);
    }

    public static function complete($id): ?array
    {
        $appt = self::find($id);
        if (!$appt) {
            return null;
        }
        Database::execute("UPDATE phieu_hen_kham SET trang_thai_lich_hen='HOAN_TAT', thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?", [date('Y-m-d H:i:s'), $appt['db_id']]);
        WorkflowStore::bumpSyncTick('appointment_completed');
        return self::find($appt['db_id']);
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
            return ['error' => 'Không tìm thấy lịch hẹn.', 'code' => 'KHONG_TIM_THAY_LICH'];
        }
        if (in_array($appt['workflow_status'], ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan', 'da_huy', 'da_huy_luot'], true)) {
            return ['error' => 'Lịch hẹn đã vào khám hoặc đã kết thúc, không thể đổi bác sĩ.', 'code' => 'KHOA_CHUYEN_BS'];
        }
        $docProf = self::resolveDoctorProfile($doctorName);
        if (!$docProf) {
            return ['error' => 'Không tìm thấy bác sĩ trong hệ thống.', 'code' => 'KHONG_TIM_THAY_BS'];
        }
        $force = !empty($options['force_override']);
        if (!$force && DoctorModel::isDoctorOffOnDate($docProf, $appt['date_iso'], $appt['time'])) {
            return ['error' => $docProf['name'] . ' hiện đang tạm nghỉ.', 'code' => 'BAC_SI_DANG_NGHI'];
        }
        if (!$force && self::isSlotTaken($docProf['name'], $appt['date'], $appt['time'], $appt['id'])) {
            return ['error' => $docProf['name'] . ' đã có lịch trùng giờ.', 'code' => 'SLOT_CONFLICT'];
        }
        $roomCode = !empty($options['room']) ? trim((string)$options['room']) : $docProf['current_room'];
        $roomId = ClinicService::getRoomIdByLabel($roomCode);

        Database::execute("UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?", [$docProf['id'], $roomId, date('Y-m-d H:i:s'), $appt['db_id']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=? AND trang_thai_ca='CHO_KHAM'", [$docProf['id'], $roomId, $appt['db_id']]);
        Database::execute("UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=? WHERE ma_phieu_hen_id=? AND trang_thai='waiting'", [$docProf['id'], $roomId, $appt['db_id']]);

        if (!isset($options['notify']) || $options['notify']) {
            NotificationModel::create([
                'title' => 'Cập nhật bác sĩ khám cho lịch hẹn',
                'content' => 'Lịch hẹn của ' . ($appt['patient'] !== 'Chưa có thông tin bé' ? 'bé ' . $appt['patient'] : $appt['parent_name']) . ' lúc ' . $appt['time_range'] . ' ngày ' . $appt['date'] . ' đã được phân công ' . $docProf['name'] . ' (' . $roomCode . ').',
                'role_target' => 'PHU_HUYNH',
                'channel' => 'Hệ thống',
                'phone' => $appt['phone'],
                'user_id' => $appt['parent_user_id'] ?: null,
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
