<?php
/**
 * QueueModel - Danh sách khám & Hàng đợi tiếp nhận hôm nay (Form LT-09 & LT-10) trên SQL PDO.
 * - Quy ước 4: KHÔNG phát phiếu STT ra giao diện; sắp xếp thuần theo giờ đặt / vào trước ở trên.
 * - Quy ước 5: Validate 4 chỉ số mặc định + các chỉ số mở rộng (nếu có);
 *   lưu chi_so_mo_rong và tự động đồng bộ Cân nặng/Chiều cao gần nhất (chỉ đọc) sang ho_so_benh_nhi.
 * - Quy ước 3: Hủy lượt lúc CHO_KHAM -> set hien_thi_ben_bac_si = 0 (KHÓA & ẨN bên Bác sĩ) + báo TV1.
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
        $visitGroup = trim((string)($r['emr_visit_group'] ?? ($r['ma_nhom_kham'] ?? '')));
        if ($st === 'in-progress' && ($r['emr_trang_thai_ca'] ?? '') === 'HOAN_TAT') {
            if ($visitGroup === '' || ClinicService::isVisitGroupComplete($visitGroup)) {
                $st = 'done';
            }
        }
        $invStatus = (string)($invoiceRow['trang_thai_thanh_toan'] ?? '');
        $wfKey = match ($st) {
            'in-progress' => 'dang_kham',
            'cancelled' => 'da_huy_luot',
            'done' => in_array($invStatus, ['DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN'], true) ? 'da_thanh_toan' : 'cho_thanh_toan',
            default => 'cho_kham',
        };
        $stText = match ($wfKey) {
            'dang_kham' => 'Đang khám',
            'da_huy_luot' => 'Đã hủy lượt',
            'da_thanh_toan' => 'Đã thanh toán',
            'cho_thanh_toan' => 'Chờ thanh toán',
            default => 'Chờ khám',
        };

        $apptTime = !empty($r['gio_hen_goc'])
            ? substr((string)$r['gio_hen_goc'], 0, 5)
            : (!empty($r['khung_gio_hen']) ? substr((string)$r['khung_gio_hen'], 0, 5) : '');
        $checkinTime = substr((string)$r['gio_tiep_nhan'], 0, 5);
        $hinhThuc = (string)($qMeta['appointment_type'] ?? AppointmentModel::formatHinhThucKham((string)($r['hinh_thuc_kham'] ?? 'KHAM_THUONG')));

        $ghiChuHoSo = trim((string)($r['ghi_chu_ho_so'] ?? ''));
        if ($ghiChuHoSo === '' && !empty($r['co_do_tien_su_di_ung'])) {
            $aRaw = trim((string)$r['co_do_tien_su_di_ung']);
            if (!in_array(mb_strtolower($aRaw, 'UTF-8'), ['không ghi nhận', 'không có', 'none'], true)) {
                $ghiChuHoSo = $aRaw;
            }
        }

        $chiSoMoRong = [];
        $rawJson = trim((string)($r['chi_so_mo_rong'] ?? ($r['emr_chi_so_mo_rong'] ?? '')));
        if ($rawJson !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $chiSoMoRong = $decoded;
            }
        }

        $mocVao = strtotime(($r['ngay_hang_doi'] ?: date('Y-m-d')) . ' ' . ($r['gio_tiep_nhan'] ?: date('H:i:s')));
        $soPhutCho = ($st === 'waiting' && $mocVao) ? max(0, (int)floor((time() - $mocVao) / 60)) : 0;

        $groupProgress = null;
        if ($visitGroup !== '' && ($st === 'in-progress' || count($qMeta['doctors_list'] ?? []) >= 2)) {
            $progRows = ClinicService::getVisitGroupProgress($visitGroup);
            if (count($progRows) >= 2) {
                $doneDocs = [];
                $pendingDocs = [];
                foreach ($progRows as $pr) {
                    if (($pr['status'] ?? '') === 'done') {
                        $doneDocs[] = (string)$pr['doctor'];
                    } else {
                        $pendingDocs[] = (string)$pr['doctor'];
                    }
                }
                $groupProgress = [
                    'done_count' => count($doneDocs),
                    'total_count' => count($progRows),
                    'done_doctors' => $doneDocs,
                    'pending_doctors' => $pendingDocs,
                ];
            }
        }

        return [
            'id' => (int)$r['ma_hang_doi_id'],
            'emr_id' => !empty($r['ma_benh_an_id']) ? (int)$r['ma_benh_an_id'] : null,
            'visit_group' => $visitGroup,
            'number' => $number,
            'date' => $r['ngay_hang_doi'],
            'appointment_id' => !empty($r['ma_phieu_hen_id']) ? (int)$r['ma_phieu_hen_id'] : null,
            'patient_id' => (int)$r['ma_benh_nhi_id'],
            'patient_name' => $r['ho_va_ten_cua_be'],
            'dob' => ClinicService::toVnDate((string)($r['ngay_thang_nam_sinh'] ?? '')),
            'age' => BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)($r['ngay_thang_nam_sinh'] ?? '')),
            'gender' => ($r['gioi_tinh_cua_be'] ?? 'NAM') === 'NU' ? 'Nữ' : 'Nam',
            'parent_name' => $r['ho_ten_nguoi_giam_ho'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'ghi_chu_ho_so' => $ghiChuHoSo,
            'co_ghi_chu_ho_so' => ($ghiChuHoSo !== ''),
            'room' => $r['room_code'] ?? 'PK101',
            'room_name' => $r['ten_buong_kham'] ?? 'Phòng khám 01',
            'doctor_id' => (int)($r['ma_bac_si_id'] ?? 0),
            'doctor' => $r['doctor_name'] ?? 'Bác sĩ Nhi khoa',
            'doctors_list' => $qMeta['doctors_list'] ?? [$r['doctor_name'] ?? 'Bác sĩ Nhi khoa'],
            'group_progress' => $groupProgress,
            'status' => $st,
            'status_text' => $stText,
            'workflow_status' => $wfKey,
            'workflow_status_label' => $stText,
            'hien_thi_ben_bac_si' => !array_key_exists('hien_thi_ben_bac_si', $r) || !empty($r['hien_thi_ben_bac_si']),
            'confirmed' => !empty($r['da_xac_nhan']),
            'type' => $r['loai_tiep_nhan'] ?: 'Khám tại quầy',
            'appointment_type' => $hinhThuc,
            'time' => $apptTime ?: $checkinTime,
            'checkin_time' => $checkinTime,
            'slot_label' => $apptTime !== '' ? WorkflowStore::formatSlotLabel($apptTime) : '',
            'so_phut_da_cho' => $soPhutCho,
            'wait_time' => $st === 'waiting' ? ($soPhutCho <= 1 ? 'Vừa tiếp nhận' : ("Đã chờ {$soPhutCho} phút")) : '—',
            'visit_weight' => (string)($qMeta['visit_weight'] ?? ((float)($r['can_nang_thuc_te_kg'] ?? 0) ?: '')),
            'visit_height' => (string)($qMeta['visit_height'] ?? ((float)($r['chieu_cao_cm'] ?? 0) ?: '')),
            'visit_temp' => (string)($qMeta['visit_temp'] ?? ((float)($r['than_nhiet_do_c'] ?? 0) ?: '')),
            'chi_so_mo_rong' => $chiSoMoRong,
            'nguoi_dua_di_ten' => (string)($r['nguoi_dua_di_ten'] ?? ($qMeta['escort'] ?? '')),
            'nguoi_dua_di_sdt' => (string)($r['nguoi_dua_di_sdt'] ?? ''),
            'ghi_chu_gui_bac_si' => (string)($r['ghi_chu_gui_bac_si'] ?? ''),
            'symptoms' => (string)($qMeta['symptoms'] ?? ($r['trieu_chung_lam_sang'] ?? ($r['trieu_chung_ban_dau'] ?? ''))),
            'vitals_completed' => !empty($qMeta['vitals_completed']) || ((float)($r['than_nhiet_do_c'] ?? 0) > 0),
            'can_modify_doctor' => ($st === 'waiting'),
            'can_cancel_turn' => ($st === 'waiting'),
            'cancel_reason' => (string)($r['ly_do_huy_luot'] ?? ($qMeta['cancel_reason'] ?? '')),
        ];
    }

    /**
     * Lấy danh sách hàng đợi (mặc định lọc ĐÚNG NGÀY HÔM NAY để không trộn lẫn ngày cũ)
     */
    public static function all(array $filters = []): array
    {
        $targetDate = array_key_exists('date', $filters)
            ? trim((string)$filters['date'])
            : date('Y-m-d');
        $whereSql = '';
        $params = [];
        if ($targetDate !== '' && $targetDate !== 'ALL') {
            $whereSql = 'WHERE h.ngay_hang_doi = ?';
            $params[] = $targetDate;
        }

        $rows = Database::fetchAll(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ghi_chu_ho_so, b.co_do_tien_su_di_ung,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ph.khung_gio_hen, ph.hinh_thuc_kham, ph.trieu_chung_ban_dau,
                    emr.can_nang_thuc_te_kg, emr.chieu_cao_cm, emr.than_nhiet_do_c,
                    emr.trieu_chung_lam_sang, emr.chi_so_mo_rong AS emr_chi_so_mo_rong,
                    emr.ma_nhom_kham AS emr_visit_group, emr.trang_thai_ca AS emr_trang_thai_ca
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = h.ma_phieu_hen_id
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = h.ma_benh_an_id
             {$whereSql}
             ORDER BY COALESCE(h.gio_hen_goc, ph.khung_gio_hen, h.gio_tiep_nhan) ASC, h.gio_tiep_nhan ASC, h.ma_hang_doi_id ASC",
            $params
        );

        $qMetas = WorkflowStore::getMetaByPrefix('wf_q_');

        // Map hóa đơn chính xác theo ma_benh_an_id & ma_nhom_kham (hỗ trợ cả ca gộp nhiều BS)
        $invByEmr = [];
        $invByGroup = [];
        foreach (Database::fetchAll(
            "SELECT * FROM hoa_don_vien_phi WHERE trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC"
        ) as $inv) {
            $emrId = (int)($inv['ma_benh_an_id'] ?? 0);
            if ($emrId > 0 && !isset($invByEmr[$emrId])) {
                $invByEmr[$emrId] = $inv;
            }
            $grp = trim((string)($inv['ma_nhom_kham'] ?? ''));
            if ($grp !== '' && !isset($invByGroup[$grp])) {
                $invByGroup[$grp] = $inv;
            }
        }

        $list = array_map(function ($r) use ($qMetas, $invByEmr, $invByGroup) {
            $num = (string)($r['so_thu_tu'] ?? '');
            $emrId = (int)($r['ma_benh_an_id'] ?? 0);
            $grp = trim((string)($r['emr_visit_group'] ?? ''));
            $invRow = ($emrId > 0 && isset($invByEmr[$emrId]))
                ? $invByEmr[$emrId]
                : ($grp !== '' ? ($invByGroup[$grp] ?? null) : null);
            return self::formatRow($r, $qMetas[$num] ?? [], $invRow);
        }, $rows);

        // Quy ước 4: Sắp xếp thuần theo giờ đặt / vào trước ở trên (không có tạm hoãn/triage thủ công)
        usort($list, static function (array $a, array $b): int {
            $cmp = strcmp((string)$a['time'], (string)$b['time']);
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmpIn = strcmp((string)$a['checkin_time'], (string)$b['checkin_time']);
            return $cmpIn !== 0 ? $cmpIn : ($a['id'] <=> $b['id']);
        });

        if (isset($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
        }
        if (isset($filters['room'])) {
            $list = array_values(array_filter($list, fn($r) => $r['room'] === $filters['room'] || $r['room_name'] === $filters['room']));
        }
        return $list;
    }

    public static function find($numberOrId): ?array
    {
        $raw = trim((string)$numberOrId);
        if ($raw === '') {
            return null;
        }
        $where = ctype_digit($raw) ? "h.ma_hang_doi_id = ?" : "h.so_thu_tu = ? AND h.ngay_hang_doi = ?";
        $params = ctype_digit($raw) ? [(int)$raw] : [$raw, date('Y-m-d')];
        $row = Database::fetchOne(
            "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                    b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ghi_chu_ho_so, b.co_do_tien_su_di_ung,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                    ph.khung_gio_hen, ph.hinh_thuc_kham, ph.trieu_chung_ban_dau,
                    emr.can_nang_thuc_te_kg, emr.chieu_cao_cm, emr.than_nhiet_do_c,
                    emr.trieu_chung_lam_sang, emr.chi_so_mo_rong AS emr_chi_so_mo_rong,
                    emr.ma_nhom_kham AS emr_visit_group, emr.trang_thai_ca AS emr_trang_thai_ca
             FROM hang_doi_kham_benh h
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
             LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
             LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = h.ma_phieu_hen_id
             LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = h.ma_benh_an_id
             WHERE {$where}
             ORDER BY h.ma_hang_doi_id DESC LIMIT 1",
            $params
        );
        if (!$row && !ctype_digit($raw)) {
            $row = Database::fetchOne(
                "SELECT h.*, b.ho_va_ten_cua_be, b.ngay_thang_nam_sinh, b.gioi_tinh_cua_be,
                        b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ghi_chu_ho_so, b.co_do_tien_su_di_ung,
                        u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code, pk.ten_buong_kham,
                        ph.khung_gio_hen, ph.hinh_thuc_kham, ph.trieu_chung_ban_dau,
                        emr.can_nang_thuc_te_kg, emr.chieu_cao_cm, emr.than_nhiet_do_c,
                        emr.trieu_chung_lam_sang, emr.chi_so_mo_rong AS emr_chi_so_mo_rong
                 FROM hang_doi_kham_benh h
                 JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = h.ma_benh_nhi_id
                 LEFT JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = h.ma_bac_si_id
                 LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
                 LEFT JOIN buong_kham pk ON pk.ma_buong_kham_id = h.ma_buong_kham_id
                 LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = h.ma_phieu_hen_id
                 LEFT JOIN benh_an_dien_tu_emr emr ON emr.ma_benh_an_id = h.ma_benh_an_id
                 WHERE h.so_thu_tu = ? ORDER BY h.ma_hang_doi_id DESC LIMIT 1",
                [$raw]
            );
        }
        if (!$row) {
            return null;
        }
        $emrId = (int)($row['ma_benh_an_id'] ?? 0);
        $grp = trim((string)($row['emr_visit_group'] ?? ''));
        $invRow = $emrId > 0 ? Database::fetchOne(
            "SELECT * FROM hoa_don_vien_phi WHERE ma_benh_an_id = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
            [$emrId]
        ) : null;
        if (!$invRow && $grp !== '') {
            $invRow = Database::fetchOne(
                "SELECT * FROM hoa_don_vien_phi WHERE ma_nhom_kham = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
                [$grp]
            );
        }
        return self::formatRow($row, null, $invRow);
    }

    public static function nextDailyNumber(): string
    {
        $today = date('Y-m-d');
        $cnt = (int)Database::fetchValue("SELECT COUNT(*) FROM hang_doi_kham_benh WHERE ngay_hang_doi = ?", [$today]);
        $num = $cnt + 1;
        $code = 'Q-' . date('md') . '-' . sprintf('%02d', $num);
        while ((int)Database::fetchValue("SELECT COUNT(*) FROM hang_doi_kham_benh WHERE ngay_hang_doi = ? AND so_thu_tu = ?", [$today, $code]) > 0) {
            $num++;
            $code = 'Q-' . date('md') . '-' . sprintf('%02d', $num);
        }
        return $code;
    }

    /**
     * Form LT-09: Điểm hội tụ duy nhất đo sinh hiệu MỚI (4 mục cơ bản + các mục động từ cau_hinh_chi_so_do) & đưa vào [CHO_KHAM]
     */
    public static function checkIn(array $data): array
    {
        $pid = (int)($data['patient_id'] ?? 0);
        if ($pid <= 0) {
            return ['error' => 'Bệnh nhi chưa có hồ sơ cố định. Vui lòng hoàn thiện Form LT-08 trước khi đưa vào Danh sách khám.', 'code' => 'THIEU_HO_SO_BE'];
        }
        $pat = PatientModel::find($pid);
        if (!$pat || !empty($pat['is_placeholder'])) {
            return ['error' => 'Không tìm thấy hồ sơ bệnh nhi hợp lệ.', 'code' => 'KHONG_TIM_THAY_HO_SO'];
        }

        // Chặn tạo trùng lượt đang chờ/đang khám cho cùng 1 bé trong ngày
        $today = date('Y-m-d');
        $dupTurn = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM hang_doi_kham_benh WHERE ma_benh_nhi_id = ? AND ngay_hang_doi = ? AND trang_thai IN ('waiting', 'in-progress')",
            [$pid, $today]
        );
        if ($dupTurn > 0) {
            return [
                'error' => "Bé {$pat['name']} hiện đã có lượt trong Danh sách khám hôm nay. Không thể tạo thêm lượt trùng!",
                'code' => 'BE_DA_CO_LUOT_CHO_HOM_NAY',
            ];
        }

        // Validate 4 chỉ số cơ bản & chỉ số mở rộng động (nếu Admin có cấu hình trong cau_hinh_chi_so_do)
        $cauHinhMoRong = BoKiemTraDuLieu::lay_cau_hinh_chi_so_do(Database::pdo(), true);
        $ktSinhHieu = BoKiemTraDuLieu::kiem_tra_chi_so_sinh_hieu([
            'can_nang_kg' => $data['weight'] ?? ($data['can_nang_kg'] ?? ''),
            'chieu_cao_cm' => $data['height'] ?? ($data['chieu_cao_cm'] ?? ''),
            'than_nhiet_do_c' => $data['temp'] ?? ($data['than_nhiet_do_c'] ?? ''),
            'trieu_chung_hom_nay' => $data['symptoms'] ?? ($data['trieu_chung_hom_nay'] ?? ($data['reason'] ?? '')),
            'chi_so_mo_rong' => is_array($data['chi_so_mo_rong'] ?? null) ? $data['chi_so_mo_rong'] : [],
        ] + $data, $cauHinhMoRong);

        if (!$ktSinhHieu['hop_le']) {
            $firstErr = reset($ktSinhHieu['loi']);
            return [
                'error' => (string)($firstErr ?: 'Vui lòng nhập đầy đủ và chính xác chỉ số sinh hiệu của lần khám này.'),
                'code' => 'LOI_DU_LIEU',
                'field_errors' => $ktSinhHieu['loi'],
                'loi_theo_truong' => $ktSinhHieu['loi'],
            ];
        }
        $chiSo = $ktSinhHieu['du_lieu'];

        // Validate SĐT người đưa đi (tùy chọn)
        $escortName = trim((string)($data['nguoi_dua_di_ten'] ?? ($data['escort'] ?? ''))) ?: null;
        $ktEscortSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($data['nguoi_dua_di_sdt'] ?? ($data['escort_phone'] ?? '')), false);
        if (!$ktEscortSdt['hop_le']) {
            return ['error' => $ktEscortSdt['loi'], 'code' => 'LOI_DU_LIEU', 'field_errors' => ['nguoi_dua_di_sdt' => $ktEscortSdt['loi']]];
        }
        $escortPhone = $ktEscortSdt['gia_tri'];

        // Kiểm tra danh sách 1..N bác sĩ đang trực (chặn BS nghỉ!)
        $doctorInputs = (array)($data['doctors'] ?? []);
        if (empty($doctorInputs) && !empty($data['doctor'])) {
            $doctorInputs = [(string)$data['doctor']];
        }
        $resolvedDocs = WorkflowStore::resolveDoctorListFromInput($doctorInputs);
        if (empty($resolvedDocs)) {
            $availDocs = DoctorModel::available();
            if (empty($availDocs)) {
                return ['error' => 'Hiện không có bác sĩ nào đang trực. Vui lòng chuyển sang đặt lịch ca sau.', 'code' => 'KHONG_CO_BAC_SI_TRUC'];
            }
            $resolvedDocs = [$availDocs[0]];
        }
        foreach ($resolvedDocs as $dCheck) {
            if (DoctorModel::isDoctorOffOnDate($dCheck, $today, date('H:i'))) {
                return ['error' => "Bác sĩ {$dCheck['name']} hiện đang tạm nghỉ. Vui lòng chọn bác sĩ khác đang làm việc.", 'code' => 'BAC_SI_DANG_NGHI'];
            }
        }

        $docProf = $resolvedDocs[0];
        $roomCode = trim((string)($data['room'] ?? '')) ?: (string)$docProf['current_room'];
        $roomId = ClinicService::getRoomIdByLabel($roomCode);
        $apptDbId = !empty($data['appointment_db_id'])
            ? (int)$data['appointment_db_id']
            : (!empty($data['appointment_id']) ? (int)$data['appointment_id'] : null);
        $type = trim((string)($data['type'] ?? 'Khám trực tiếp tại quầy'));
        $dailyNum = self::nextDailyNumber();

        $gioHenGoc = date('H:i');
        $ghiChuKhachGoc = trim((string)($data['customer_note'] ?? ''));
        if ($apptDbId) {
            $apRow = Database::fetchOne("SELECT khung_gio_hen, ghi_chu_khach_hang FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?", [$apptDbId]);
            if ($apRow) {
                if (!empty($apRow['khung_gio_hen'])) {
                    $gioHenGoc = substr((string)$apRow['khung_gio_hen'], 0, 5);
                }
                if ($ghiChuKhachGoc === '' && !empty($apRow['ghi_chu_khach_hang'])) {
                    $ghiChuKhachGoc = (string)$apRow['ghi_chu_khach_hang'];
                }
            }
        }
        $ghiChuGuiBs = trim((string)($data['ghi_chu_gui_bac_si'] ?? ($data['reception_note'] ?? ($data['notes'] ?? '')))) ?: null;
        $chiSoMoRongJson = !empty($chiSo['chi_so_mo_rong'])
            ? json_encode($chiSo['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;
        $staffActorId = (int)(ClinicService::getCurrentStaff()['id'] ?? 0) ?: null;

        $startedTx = Database::beginTransaction();
        try {
            $case = ClinicService::ensureClinicalCaseForVisit([
                'phieu_hen_id' => $apptDbId,
                'patient_id' => $pid,
                'patient_name' => $pat['name'],
                'phone' => $pat['phone'],
                'parent_name' => $pat['guardian'],
                'doctor' => $docProf['name'],
                'room' => $roomCode,
                'weight' => $chiSo['can_nang_kg'],
                'height' => $chiSo['chieu_cao_cm'],
                'temp' => $chiSo['than_nhiet_do_c'],
                'symptoms' => $chiSo['trieu_chung_hom_nay'],
                'customer_note' => $ghiChuKhachGoc,
                'reception_note' => $ghiChuGuiBs ?: '',
                'chi_so_mo_rong' => $chiSoMoRongJson,
            ]);
            $emrId = $case['emr_id'] ?? null;

            $groupHint = [
                'weight' => $chiSo['can_nang_kg'],
                'height' => $chiSo['chieu_cao_cm'],
                'temp' => $chiSo['than_nhiet_do_c'],
                'symptoms' => $chiSo['trieu_chung_hom_nay'],
                'customer_note' => $ghiChuKhachGoc,
                'reception_note' => $ghiChuGuiBs ?: '',
                'chi_so_mo_rong' => $chiSoMoRongJson,
            ];
            if ($emrId) {
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr
                     SET ma_nhom_kham=?, chi_phi_kham_bac_si=?, ma_phieu_hen_id=COALESCE(?, ma_phieu_hen_id),
                         chi_so_mo_rong=?, ghi_chu_tiep_don=?, hien_thi_ben_bac_si=1
                     WHERE ma_benh_an_id=?",
                    [$dailyNum, (float)$docProf['price'], $apptDbId, $chiSoMoRongJson, $ghiChuGuiBs, (int)$emrId]
                );
            }
            foreach (array_slice($resolvedDocs, 1) as $extra) {
                ClinicService::addDoctorToVisitGroup($pid, $extra['name'], $dailyNum, $groupHint + ['room' => $extra['current_room']]);
            }

            Database::insert(
                "INSERT INTO hang_doi_kham_benh
                 (so_thu_tu, ma_nhom_kham, ma_benh_nhi_id, ma_phieu_hen_id, ma_benh_an_id, ma_bac_si_id, ma_buong_kham_id,
                  loai_tiep_nhan, gio_hen_goc, gio_tiep_nhan, chi_so_mo_rong, nguoi_dua_di_ten, nguoi_dua_di_sdt,
                  ghi_chu_gui_bac_si, muc_do_uu_tien, ly_do_uu_tien, da_xac_nhan, trang_thai, hien_thi_ben_bac_si,
                  ma_nhan_vien_tiep_nhan, ngay_hang_doi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NULL, 1, 'waiting', 1, ?, ?)",
                [
                    $dailyNum,
                    count($resolvedDocs) >= 2 ? $dailyNum : null,
                    $pid,
                    $apptDbId,
                    $emrId,
                    (int)$docProf['id'],
                    $roomId,
                    $type,
                    $gioHenGoc,
                    date('H:i:s'),
                    $chiSoMoRongJson,
                    $escortName,
                    $escortPhone,
                    $ghiChuGuiBs,
                    $staffActorId,
                    $today,
                ]
            );

            WorkflowStore::setMeta('wf_q_' . $dailyNum, [
                'appointment_type' => trim((string)($data['appointment_type'] ?? 'Khám thường')),
                'doctors_list' => array_map(fn($d) => $d['name'], $resolvedDocs),
                'visit_weight' => (string)$chiSo['can_nang_kg'],
                'visit_height' => $chiSo['chieu_cao_cm'] !== null ? (string)$chiSo['chieu_cao_cm'] : '',
                'visit_temp' => (string)$chiSo['than_nhiet_do_c'],
                'escort' => (string)($escortName ?? ''),
                'symptoms' => (string)$chiSo['trieu_chung_hom_nay'],
                'vitals_completed' => true,
            ]);

            // Quy ước 5: Tự động cập nhật Cân nặng & Chiều cao lần khám gần nhất (chỉ đọc bên Cổng Phụ huynh TV1)
            PatientModel::update($pid, array_filter([
                'weight' => (string)$chiSo['can_nang_kg'],
                'height' => $chiSo['chieu_cao_cm'] !== null ? (string)$chiSo['chieu_cao_cm'] : null,
            ], fn($v) => $v !== null), true);

            if ($apptDbId) {
                $thoi_diem_hien_tai = date('Y-m-d H:i:s');
                $ma_nhom_dat_lich = trim((string)Database::fetchValue(
                    "SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?",
                    [$apptDbId]
                ));
                $ds_phieu_hen_dong_bo = [$apptDbId];
                if ($ma_nhom_dat_lich !== '') {
                    foreach (Database::fetchAll(
                        "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich = ? AND ngay_hen_kham = ? AND trang_thai_lich_hen NOT IN ('DA_HUY','HOAN_TAT')",
                        [$ma_nhom_dat_lich, $today]
                    ) as $dong_nhom) {
                        $ds_phieu_hen_dong_bo[] = (int)$dong_nhom['ma_phieu_hen_id'];
                    }
                    $ds_phieu_hen_dong_bo = array_values(array_unique($ds_phieu_hen_dong_bo));
                }

                Database::execute(
                    "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN', ma_benh_nhi_id=?, ma_bac_si_id=?, ma_buong_kham_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                    [$pid, (int)$docProf['id'], $roomId, $thoi_diem_hien_tai, $apptDbId]
                );
                foreach ($ds_phieu_hen_dong_bo as $id_phieu_con) {
                    if ($id_phieu_con !== $apptDbId) {
                        Database::execute(
                            "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_CHECK_IN', ma_benh_nhi_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                            [$pid, $thoi_diem_hien_tai, $id_phieu_con]
                        );
                    }
                    $meta_cu = WorkflowStore::getMeta('wf_appt_' . $id_phieu_con, []);
                    WorkflowStore::patchMeta('wf_appt_' . $id_phieu_con, [
                        'arrived_at' => !empty($meta_cu['arrived_at']) ? $meta_cu['arrived_at'] : $thoi_diem_hien_tai,
                        'vitals_completed' => true,
                        'queue_number' => $dailyNum,
                        'no_show' => false,
                    ]);
                }
            }

            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => 'Lỗi hệ thống khi tiếp nhận bệnh nhi vào Hàng đợi: ' . $e->getMessage(), 'code' => 'LOI_HE_THONG'];
        }

        // Thông báo 2 chiều sang Cổng Phụ huynh TV1 (Quy ước 8)
        NotificationModel::create([
            'title' => "Bé {$pat['name']} đã vào Hàng đợi Chờ khám",
            'content' => "Bác sĩ phụ trách: " . implode(', ', array_map(fn($d) => $d['name'], $resolvedDocs)) . " ({$roomCode}). Cân nặng đo hôm nay: {$chiSo['can_nang_kg']} kg, thân nhiệt: {$chiSo['than_nhiet_do_c']}°C.",
            'role_target' => 'PHU_HUYNH',
            'phone' => $pat['phone'],
            'user_id' => $pat['parent_user_id'] ?: null,
        ]);

        WorkflowStore::bumpSyncTick('queue_checkin');
        return self::find($dailyNum) ?? ['number' => $dailyNum];
    }

    /**
     * Xác nhận bệnh nhi đã có mặt tại quầy (chỉ áp dụng khi đang [Chờ khám]).
     * StaffController::queue_confirm() gọi method này — trước đây chưa tồn tại gây Fatal error.
     */
    public static function confirm($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt trong Danh sách khám.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể xác nhận bệnh nhi đang ở trạng thái [Chờ khám].'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET da_xac_nhan=1 WHERE ma_hang_doi_id=?", [$row['id']]);
        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['confirmed_at' => date('H:i:s')]);
        WorkflowStore::bumpSyncTick('queue_confirmed');
        return self::find($row['id']) ?? $row;
    }

    /**
     * Điều chuyển lượt đang [Chờ khám] sang buồng khám khác.
     * StaffController::queue_assign_room() gọi method này (doctor tùy chọn):
     * nếu đổi bác sĩ thì chuyển qua reassignDoctors() sẵn có để đồng bộ EMR/nhóm khám,
     * sau đó áp dụng buồng được chỉ định lên hàng đợi/EMR/lịch hẹn gốc.
     */
    public static function assignRoom($number, string $room, ?string $doctor = null): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt trong Danh sách khám.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể điều chuyển buồng khi bệnh nhi đang [Chờ khám].'];
        }

        $roomLabel = trim($room);
        $matchedRoom = null;
        foreach (ClinicService::getRooms() as $r) {
            $code = (string)($r['code'] ?? '');
            $name = (string)($r['name'] ?? '');
            if ($roomLabel === $code || $roomLabel === $name || ($code !== '' && stripos($roomLabel, $code) !== false)) {
                $matchedRoom = $r;
                break;
            }
        }
        if (!$matchedRoom) {
            return ['error' => 'Buồng khám "' . $roomLabel . '" không tồn tại.'];
        }

        $targetDoctor = trim((string)$doctor);
        if ($targetDoctor !== '' && !ClinicService::isSameDoctor($targetDoctor, (string)($row['doctor'] ?? ''))) {
            $res = self::reassignDoctors($number, [$targetDoctor]);
            if (isset($res['error'])) {
                return $res;
            }
            $row = self::find($number) ?? $row;
        }

        $roomId = (int)$matchedRoom['id'];
        Database::execute("UPDATE hang_doi_kham_benh SET ma_buong_kham_id=? WHERE ma_hang_doi_id=?", [$roomId, $row['id']]);
        if (!empty($row['emr_id'])) {
            Database::execute("UPDATE benh_an_dien_tu_emr SET ma_buong_kham_id=? WHERE ma_benh_an_id=? AND trang_thai_ca='CHO_KHAM'", [$roomId, (int)$row['emr_id']]);
        }
        if (!empty($row['appointment_id'])) {
            Database::execute("UPDATE phieu_hen_kham SET ma_buong_kham_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?", [$roomId, date('Y-m-d H:i:s'), (int)$row['appointment_id']]);
        }
        WorkflowStore::bumpSyncTick('queue_room_assigned');
        return self::find($row['id']) ?? $row;
    }

    /**
     * Gọi tên bệnh nhi tại sảnh (không phát số thứ tự, không tạm hoãn)
     */
    public static function callPatient($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt trong Danh sách khám.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể gọi tên bệnh nhi đang ở trạng thái [Chờ khám].'];
        }
        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['last_called_at' => date('H:i:s')]);
        WorkflowStore::bumpSyncTick('queue_called');
        return self::find($row['number']) ?? $row;
    }

    public static function start($number): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt khám này.'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Chỉ có thể chuyển [Đang khám] khi bệnh nhi đang [Chờ khám].'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='in-progress', da_xac_nhan=1 WHERE ma_hang_doi_id=?", [$row['id']]);
        ClinicService::updateAppointmentStatus($row['patient_id'], 'in_progress', null, $row['emr_id']);
        WorkflowStore::bumpSyncTick('queue_started');
        return self::find($row['id']) ?? $row;
    }

    /**
     * Tác dụng: Đánh dấu hoàn tất một lượt khám trong hàng đợi (chặn hoàn tất lượt đã hủy hoặc đã xong).
     * Logic chạy:
     *   1. Tìm lượt khám theo mã số thứ tự hoặc ID.
     *   2. Kiểm tra trạng thái hiện tại phải là waiting hoặc in-progress.
     *   3. Cập nhật bảng hang_doi_kham_benh sang completed và đồng bộ trạng thái bệnh án/phiếu hẹn.
     * Các biến chính:
     *   - $number: Mã lượt hàng đợi hoặc ID bản ghi.
     *   - $luot_kham: Dữ liệu lượt khám tìm được.
     */
    public static function complete($number): array
    {
        $luot_kham = self::find($number);
        if (!$luot_kham) {
            return ['error' => 'Không tìm thấy lượt khám này.'];
        }
        if (!in_array($luot_kham['status'], ['waiting', 'in-progress'], true)) {
            return ['error' => 'Lượt khám đã kết thúc hoặc đã bị hủy, không thể đánh dấu hoàn tất.'];
        }
        Database::execute("UPDATE hang_doi_kham_benh SET trang_thai='completed' WHERE ma_hang_doi_id=?", [$luot_kham['id']]);
        ClinicService::updateAppointmentStatus($luot_kham['patient_id'], 'completed', null, (int)($luot_kham['emr_id'] ?? 0));
        WorkflowStore::bumpSyncTick('queue_completed');
        return self::find($luot_kham['id']) ?? $luot_kham;
    }

    /**
     * Quy ước 3 & LT-5: Hủy lượt khi đang [CHỜ KHÁM] -> chuyển [ĐÃ HỦY LƯỢT], đặt hien_thi_ben_bac_si = 0 (KHÓA & ẨN bên Bác sĩ), đồng bộ TV1
     */
    public static function cancel($number, ?string $reason = null, string $staffActor = 'Lễ tân'): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt khám này.', 'code' => 'KHONG_TIM_THAY_LUOT'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền hủy lượt tại quầy.', 'code' => 'KHOA_HUY_LUOT'];
        }
        $cancelReason = trim((string)$reason);
        if ($cancelReason === '') {
            return ['error' => 'Vui lòng chọn hoặc nhập Lý do hủy lượt.', 'code' => 'LOI_DU_LIEU'];
        }

        $startedTx = Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE hang_doi_kham_benh SET trang_thai='cancelled', hien_thi_ben_bac_si=0, ly_do_huy_luot=? WHERE ma_hang_doi_id=?",
                [$cancelReason, $row['id']]
            );
            WorkflowStore::patchMeta('wf_q_' . $row['number'], [
                'cancel_reason' => $cancelReason,
                'cancelled_at' => date('Y-m-d H:i:s'),
            ]);

            // Chỉ hủy đúng bệnh án của lượt này (hoặc nhóm khám ma_nhom_kham của lượt này) — KHÔNG đụng bệnh án khác!
            if (!empty($row['emr_id'])) {
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0 WHERE (ma_benh_an_id=? OR ma_nhom_kham=?) AND trang_thai_ca='CHO_KHAM'",
                    [(int)$row['emr_id'], $row['number']]
                );
            } else {
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0 WHERE ma_nhom_kham=? AND trang_thai_ca='CHO_KHAM'",
                    [$row['number']]
                );
            }

            // Đồng bộ lịch hẹn gốc (và toàn bộ chân lịch cùng nhóm nếu khám nhiều BS) sang DA_HUY (cancelled_from_queue = true)
            if (!empty($row['appointment_id'])) {
                $aid = (int)$row['appointment_id'];
                $thoi_diem_huy = date('Y-m-d H:i:s');
                $ds_phieu_can_huy = [$aid];
                $ma_nhom_lich = trim((string)Database::fetchValue("SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?", [$aid]));
                if ($ma_nhom_lich !== '') {
                    foreach (Database::fetchAll(
                        "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen IN ('DA_CHECK_IN','DA_XAC_NHAN','CHO_XAC_NHAN')",
                        [$ma_nhom_lich]
                    ) as $dong_nhom) {
                        $ds_phieu_can_huy[] = (int)$dong_nhom['ma_phieu_hen_id'];
                    }
                    $ds_phieu_can_huy = array_values(array_unique($ds_phieu_can_huy));
                }
                foreach ($ds_phieu_can_huy as $id_phieu_huy) {
                    Database::execute(
                        "UPDATE phieu_hen_kham SET trang_thai_lich_hen='DA_HUY', ly_do_huy=?, thoi_diem_huy=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                        [$cancelReason, $thoi_diem_huy, $thoi_diem_huy, $id_phieu_huy]
                    );
                    WorkflowStore::patchMeta('wf_appt_' . $id_phieu_huy, [
                        'cancelled_from_queue' => true,
                        'cancelled_at' => $thoi_diem_huy,
                    ]);
                }
            }

            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => 'Lỗi hệ thống khi hủy lượt khám.', 'code' => 'LOI_HE_THONG'];
        }

        // Thông báo đồng bộ 2 chiều sang TV1
        if (!empty($row['phone'])) {
            NotificationModel::create([
                'title' => "Lượt khám của bé {$row['patient_name']} đã bị hủy",
                'content' => "Lễ tân đã chuyển lượt khám sang [Đã hủy lượt]. Lý do: {$cancelReason}",
                'role_target' => 'PHU_HUYNH',
                'phone' => $row['phone'],
            ]);
        }

        WorkflowStore::bumpSyncTick('queue_cancelled');
        $updated = self::find($row['id']) ?? $row;
        $updated['hien_thi_ben_bac_si'] = false;
        return $updated;
    }

    public static function reassignDoctors($number, array $doctorNames, string $reason = ''): array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $doctorNames), fn($n) => $n !== '')));
        if (empty($names)) {
            return ['error' => 'Vui lòng chọn ít nhất 1 bác sĩ mới.', 'code' => 'LOI_DU_LIEU'];
        }
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt khám.', 'code' => 'KHONG_TIM_THAY_LUOT'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền đổi bác sĩ.', 'code' => 'KHOA_CHUYEN_BS'];
        }
        $today = date('Y-m-d');
        $targetDocs = WorkflowStore::resolveDoctorListFromInput($names);
        if (empty($targetDocs)) {
            return ['error' => 'Không tìm thấy bác sĩ đích hợp lệ.', 'code' => 'KHONG_TIM_THAY_BS'];
        }
        foreach ($targetDocs as $td) {
            if (DoctorModel::isDoctorOffOnDate($td, $today)) {
                return ['error' => "Bác sĩ {$td['name']} đang tạm nghỉ, không thể chuyển ca sang.", 'code' => 'BAC_SI_DANG_NGHI'];
            }
        }
        if (count($targetDocs) === 1) {
            return self::reassignDoctor($row['id'], $targetDocs[0]['name'], $reason);
        }

        $pid = (int)$row['patient_id'];
        $primaryDoc = $targetDocs[0];
        $primaryDocId = (int)$primaryDoc['id'];
        $primaryRoomId = ClinicService::getRoomIdByLabel($primaryDoc['current_room']);
        $groupCode = $row['number'];

        $existingEmrs = Database::fetchAll(
            "SELECT * FROM benh_an_dien_tu_emr WHERE (ma_nhom_kham=? OR ma_benh_an_id=?) AND trang_thai_ca='CHO_KHAM' AND DATE(thoi_diem_kham)=? ORDER BY ma_benh_an_id ASC",
            [$groupCode, (int)($row['emr_id'] ?? 0), $today]
        );

        $targetById = [];
        foreach ($targetDocs as $td) {
            $targetById[(int)$td['id']] = $td;
        }
        $keptDocIds = [];
        $primaryEmrId = 0;
        $firstActiveEmrId = 0;
        foreach ($existingEmrs as $ex) {
            $exId = (int)$ex['ma_benh_an_id'];
            $exDocId = (int)$ex['ma_bac_si_id'];
            if (isset($targetById[$exDocId]) && empty($keptDocIds[$exDocId])) {
                $rId = ClinicService::getRoomIdByLabel($targetById[$exDocId]['current_room']);
                Database::execute(
                    "UPDATE benh_an_dien_tu_emr SET ma_nhom_kham=?, ma_buong_kham_id=?, chi_phi_kham_bac_si=? WHERE ma_benh_an_id=?",
                    [$groupCode, $rId, (float)($targetById[$exDocId]['price'] ?? 200000), $exId]
                );
                $keptDocIds[$exDocId] = true;
                if ($exDocId === $primaryDocId) {
                    $primaryEmrId = $exId;
                }
                if ($firstActiveEmrId === 0) {
                    $firstActiveEmrId = $exId;
                }
            } else {
                Database::execute("UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0 WHERE ma_benh_an_id=?", [$exId]);
            }
        }

        $seq = 0;
        foreach ($targetById as $did => $td) {
            if (!empty($keptDocIds[$did])) {
                continue;
            }
            $seq++;
            $rId = ClinicService::getRoomIdByLabel($td['current_room']);
            $code = 'EMR-' . date('YmdHis') . '-' . $did . '-' . $pid . '-' . $seq . random_int(10, 99);
            $chi_so_json_sao_chep = !empty($row['chi_so_mo_rong'])
                ? json_encode($row['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            $trieu_chung_sao_chep = trim((string)($row['symptoms'] ?? '')) ?: 'Đang chờ thăm khám';
            $ghi_chu_bs_sao_chep = trim((string)($row['ghi_chu_gui_bac_si'] ?? '')) ?: null;
            $newEmrId = Database::insert(
                "INSERT INTO benh_an_dien_tu_emr
                    (ma_dinh_danh_dot_kham, ma_phieu_hen_id, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, ma_nhom_kham,
                     chi_phi_kham_bac_si, can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, chi_so_mo_rong,
                     trieu_chung_lam_sang, ghi_chu_tiep_don, ket_luan_chan_doan, trang_thai_ca, hien_thi_ben_bac_si, la_du_thao_nhap, thoi_diem_kham)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Đang chờ thăm khám', 'CHO_KHAM', 1, 1, ?)",
                [
                    $code,
                    $row['appointment_id'] ?: null,
                    $pid,
                    $did,
                    $rId,
                    $groupCode,
                    (float)($td['price'] ?? 200000),
                    (float)($row['visit_weight'] ?: 0),
                    $row['visit_height'] !== '' ? (float)$row['visit_height'] : null,
                    (float)($row['visit_temp'] ?: 37.0),
                    $chi_so_json_sao_chep,
                    $trieu_chung_sao_chep,
                    $ghi_chu_bs_sao_chep,
                    date('Y-m-d H:i:s'),
                ]
            );
            if ($did === $primaryDocId) {
                $primaryEmrId = (int)$newEmrId;
            }
            if ($firstActiveEmrId === 0) {
                $firstActiveEmrId = (int)$newEmrId;
            }
        }
        $finalEmrId = $primaryEmrId ?: ($firstActiveEmrId ?: ($row['emr_id'] ? (int)$row['emr_id'] : null));

        Database::execute(
            "UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=?, ma_nhom_kham=?, ma_benh_an_id=? WHERE ma_hang_doi_id=?",
            [$primaryDocId, $primaryRoomId, $groupCode, $finalEmrId, $row['id']]
        );
        if (!empty($row['appointment_id'])) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$primaryDocId, $primaryRoomId, date('Y-m-d H:i:s'), (int)$row['appointment_id']]
            );
        }

        $docListNames = array_map(fn($d) => $d['name'], $targetDocs);
        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['doctors_list' => $docListNames, 'reassign_reason' => trim($reason)]);
        if (!empty($row['appointment_id'])) {
            WorkflowStore::patchMeta('wf_appt_' . (int)$row['appointment_id'], ['doctors_list' => $docListNames]);
        }

        if (!empty($row['phone'])) {
            NotificationModel::create([
                'title' => "Đã cập nhật bác sĩ khám cho bé {$row['patient_name']}",
                'content' => 'Bác sĩ phụ trách mới: ' . implode(', ', $docListNames) . (trim($reason) !== '' ? " (Lý do: {$reason})" : ''),
                'role_target' => 'PHU_HUYNH',
                'phone' => $row['phone'],
            ]);
        }

        WorkflowStore::bumpSyncTick('queue_reassign_doctors');
        return self::find($row['id']) ?? $row;
    }

    public static function reassignDoctor($number, string $doctorName, string $reason = ''): array
    {
        $row = self::find($number);
        if (!$row) {
            return ['error' => 'Không tìm thấy lượt khám.', 'code' => 'KHONG_TIM_THAY_LUOT'];
        }
        if ($row['status'] !== 'waiting') {
            return ['error' => 'Bác sĩ đã bắt đầu khám hoặc ca đã kết thúc, đã khóa quyền đổi bác sĩ.', 'code' => 'KHOA_CHUYEN_BS'];
        }
        $docProf = AppointmentModel::resolveDoctorProfile($doctorName);
        if (!$docProf) {
            return ['error' => 'Không tìm thấy bác sĩ đích.', 'code' => 'KHONG_TIM_THAY_BS'];
        }
        $today = date('Y-m-d');
        if (DoctorModel::isDoctorOffOnDate($docProf, $today)) {
            return ['error' => "Bác sĩ {$docProf['name']} hiện đang tạm nghỉ, không thể chuyển ca sang.", 'code' => 'BAC_SI_DANG_NGHI'];
        }
        $roomId = ClinicService::getRoomIdByLabel($docProf['current_room']);
        $targetDocId = (int)$docProf['id'];
        $groupCode = $row['number'];

        // CHỈ đổi bác sĩ cho đúng bệnh án đang CHO_KHAM của hôm nay — hủy các EMR thừa nếu trước đó chọn >=2 BS
        $openEmrs = Database::fetchAll(
            "SELECT ma_benh_an_id, ma_bac_si_id FROM benh_an_dien_tu_emr WHERE (ma_nhom_kham=? OR ma_benh_an_id=?) AND trang_thai_ca='CHO_KHAM' AND DATE(thoi_diem_kham)=? ORDER BY ma_benh_an_id ASC",
            [$groupCode, (int)($row['emr_id'] ?? 0), $today]
        );
        $keepEmrId = 0;
        foreach ($openEmrs as $ex) {
            if ((int)$ex['ma_bac_si_id'] === $targetDocId) {
                $keepEmrId = (int)$ex['ma_benh_an_id'];
                break;
            }
        }
        if ($keepEmrId === 0 && !empty($openEmrs)) {
            $keepEmrId = (int)$openEmrs[0]['ma_benh_an_id'];
        }

        if ($keepEmrId > 0) {
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET ma_bac_si_id=?, ma_buong_kham_id=?, chi_phi_kham_bac_si=?, ma_nhom_kham=NULL WHERE ma_benh_an_id=? AND trang_thai_ca='CHO_KHAM'",
                [$targetDocId, $roomId, (float)($docProf['price'] ?? 200000), $keepEmrId]
            );
            foreach ($openEmrs as $ex) {
                $exId = (int)$ex['ma_benh_an_id'];
                if ($exId !== $keepEmrId) {
                    Database::execute(
                        "UPDATE benh_an_dien_tu_emr SET trang_thai_ca='DA_HUY', hien_thi_ben_bac_si=0, la_du_thao_nhap=0 WHERE ma_benh_an_id=?",
                        [$exId]
                    );
                }
            }
        } else {
            $pid = (int)$row['patient_id'];
            $code = 'EMR-' . date('YmdHis') . '-' . $targetDocId . '-' . $pid . '-' . random_int(10, 99);
            $chi_so_json_moi = !empty($row['chi_so_mo_rong'])
                ? json_encode($row['chi_so_mo_rong'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            $keepEmrId = (int)Database::insert(
                "INSERT INTO benh_an_dien_tu_emr
                    (ma_dinh_danh_dot_kham, ma_phieu_hen_id, ma_benh_nhi_id, ma_bac_si_id, ma_buong_kham_id, chi_phi_kham_bac_si,
                     can_nang_thuc_te_kg, chieu_cao_cm, than_nhiet_do_c, chi_so_mo_rong, trieu_chung_lam_sang, ghi_chu_tiep_don,
                     ket_luan_chan_doan, trang_thai_ca, hien_thi_ben_bac_si, la_du_thao_nhap, thoi_diem_kham)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Đang chờ thăm khám', 'CHO_KHAM', 1, 1, ?)",
                [
                    $code,
                    $row['appointment_id'] ?: null,
                    $pid,
                    $targetDocId,
                    $roomId,
                    (float)($docProf['price'] ?? 200000),
                    (float)($row['visit_weight'] ?: 0),
                    $row['visit_height'] !== '' ? (float)$row['visit_height'] : null,
                    (float)($row['visit_temp'] ?: 37.0),
                    $chi_so_json_moi,
                    trim((string)($row['symptoms'] ?? '')) ?: 'Đang chờ thăm khám',
                    trim((string)($row['ghi_chu_gui_bac_si'] ?? '')) ?: null,
                    date('Y-m-d H:i:s'),
                ]
            );
        }

        Database::execute(
            "UPDATE hang_doi_kham_benh SET ma_bac_si_id=?, ma_buong_kham_id=?, ma_nhom_kham=NULL, ma_benh_an_id=? WHERE ma_hang_doi_id=?",
            [$targetDocId, $roomId, $keepEmrId ?: ($row['emr_id'] ?: null), $row['id']]
        );
        if (!empty($row['appointment_id'])) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ma_bac_si_id=?, ma_buong_kham_id=?, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$targetDocId, $roomId, date('Y-m-d H:i:s'), (int)$row['appointment_id']]
            );
            WorkflowStore::patchMeta('wf_appt_' . (int)$row['appointment_id'], ['doctors_list' => [$docProf['name']]]);
        }

        WorkflowStore::patchMeta('wf_q_' . $row['number'], ['doctors_list' => [$docProf['name']], 'reassign_reason' => trim($reason)]);
        if (!empty($row['phone'])) {
            NotificationModel::create([
                'title' => "Đã chuyển bác sĩ khám cho bé {$row['patient_name']}",
                'content' => "Ca khám đã chuyển sang {$docProf['name']} ({$docProf['current_room']})." . (trim($reason) !== '' ? " Lý do: {$reason}" : ''),
                'role_target' => 'PHU_HUYNH',
                'phone' => $row['phone'],
            ]);
        }

        WorkflowStore::bumpSyncTick('queue_reassign_doctor');
        return self::find($row['id']) ?? $row;
    }
}
