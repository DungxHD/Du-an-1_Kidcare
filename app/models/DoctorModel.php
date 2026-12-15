<?php
/**
 * DoctorModel - Hồ sơ chuyên môn, trạng thái trực & lịch nghỉ có thời hạn của Bác sĩ (SQL PDO).
 * - Đánh dấu BS nghỉ đột xuất (setStatus('off', nghi_tu, nghi_den, ly_do)) KHÔNG khóa tài khoản đăng nhập của BS.
 */
class DoctorModel
{
    const STATUS_MAP = [
        'available' => ['db' => 'SAN_SANG', 'text' => 'Đang rảnh (Sẵn sàng khám)', 'class' => 'success'],
        'busy' => ['db' => 'DANG_KHAM', 'text' => 'Đang khám bệnh nhi', 'class' => 'warning'],
        'off' => ['db' => 'NGHI_CA', 'text' => 'Tạm nghỉ', 'class' => 'danger'],
    ];

    private static function formatRow(array $r, int $reviewsCount = 0, ?array $todayAttendance = null): array
    {
        $dbSt = $r['trang_thai_realtime'] ?? 'SAN_SANG';
        $isActiveUser = !empty($r['trang_thai_hoat_dong']);
        $nghiTu = !empty($r['nghi_tu']) ? (string)$r['nghi_tu'] : null;
        $nghiDen = !empty($r['nghi_den']) ? (string)$r['nghi_den'] : null;
        $lyDoNghi = !empty($r['ly_do_nghi']) ? (string)$r['ly_do_nghi'] : '';

        $todayNow = date('Y-m-d H:i:s');
        $inLeaveWindow = ($nghiTu !== null && $nghiDen !== null && $todayNow >= $nghiTu && $todayNow <= $nghiDen);
        $appStatus = (!$isActiveUser || $dbSt === 'NGHI_CA' || $inLeaveWindow)
            ? 'off'
            : ($dbSt === 'DANG_KHAM' ? 'busy' : 'available');
        $meta = self::STATUS_MAP[$appStatus];
        $attendedShifts = ($todayAttendance && !empty($todayAttendance['shifts'])) ? $todayAttendance['shifts'] : null;

        return [
            'id' => (int)$r['ma_bac_si_id'],
            'staff_id' => (int)$r['ma_nguoi_dung_id'],
            'name' => $r['ho_va_ten'],
            'specialty_id' => (int)$r['ma_chuyen_khoa_id'],
            'specialty' => $r['ten_chuyen_khoa'],
            'title' => $r['chuc_danh_hien_thi'] ?: ($r['hoc_ham_hoc_vi'] . ' ' . $r['ten_chuyen_khoa']),
            'degree' => $r['hoc_ham_hoc_vi'] ?? 'BS.CKI',
            'license' => $r['so_chung_chi_hanh_nghe'] ?? '',
            'experience' => '10+ năm kinh nghiệm',
            'avatar' => ClinicService::makeInitials((string)$r['ho_va_ten']),
            'rating' => round((float)($r['diem_danh_gia_sao'] ?? 4.9), 1),
            'reviews' => max(12, $reviewsCount),
            'status' => $appStatus,
            'status_text' => $meta['text'],
            'status_class' => $meta['class'],
            'nghi_tu' => $nghiTu,
            'nghi_den' => $nghiDen,
            'ly_do_nghi' => $lyDoNghi,
            'attended_shifts_today' => $attendedShifts,
            'attended_summary_today' => $todayAttendance ? (string)($todayAttendance['summary_text'] ?? '') : '',
            'current_room' => $r['buong_kham_mac_dinh'] ?: 'PK101',
            'phone' => $r['so_dien_thoai'] ?? '',
            'email' => $r['email_lien_he'] ?? '',
            'work_days' => $r['lich_kham_tuan'] ?: 'Thứ 2 - Thứ 7 (08:00 - 20:00)',
            'price' => (float)($r['gia_kham_niem_yet'] ?? 200000),
            'bio' => $r['mo_ta_chuyen_khoa'] ?: ('Bác sĩ chuyên khoa ' . $r['ten_chuyen_khoa'] . ' tại KidCare.'),
        ];
    }

    public static function all(): array
    {
        $rows = Database::fetchAll(
            "SELECT bs.*, u.ho_va_ten, u.so_dien_thoai, u.email_lien_he, u.chuc_danh_hien_thi, u.trang_thai_hoat_dong,
                    ck.ten_chuyen_khoa, ck.mo_ta_chuyen_khoa
             FROM ho_so_bac_si bs
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             ORDER BY bs.ma_bac_si_id ASC"
        );
        $revCounts = [];
        foreach (Database::fetchAll("SELECT ma_bac_si_id, COUNT(*) AS cnt FROM danh_gia_va_phan_hoi WHERE ma_bac_si_id IS NOT NULL GROUP BY ma_bac_si_id") as $rc) {
            $revCounts[(int)$rc['ma_bac_si_id']] = (int)$rc['cnt'];
        }
        $attMap = [];
        return array_map(
            fn($r) => self::formatRow($r, $revCounts[(int)$r['ma_bac_si_id']] ?? 0, $attMap[(int)$r['ma_nguoi_dung_id']] ?? null),
            $rows
        );
    }

    public static function find($id): ?array
    {
        $row = Database::fetchOne(
            "SELECT bs.*, u.ho_va_ten, u.so_dien_thoai, u.email_lien_he, u.chuc_danh_hien_thi, u.trang_thai_hoat_dong,
                    ck.ten_chuyen_khoa, ck.mo_ta_chuyen_khoa
             FROM ho_so_bac_si bs
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             WHERE bs.ma_bac_si_id = ?",
            [(int)$id]
        );
        if (!$row) {
            return null;
        }
        $att = null;
        return self::formatRow($row, 0, $att);
    }

    public static function available(): array
    {
        return array_values(array_filter(self::all(), fn($d) => $d['status'] !== 'off'));
    }

    /**
     * Tác dụng: Kiểm tra bác sĩ có đang nghỉ vào ngày/khung giờ chỉ định hay không.
     * Logic chạy:
     *   1. Nếu đầu vào là ID số nguyên thì tìm hồ sơ bác sĩ qua self::find().
     *   2. Kiểm tra mốc thời gian đặt lịch có rơi vào khoảng nghỉ [nghi_tu, nghi_den] không.
     *   3. Nếu là hôm nay và bác sĩ có đăng ký ca trực cụ thể thì chặn ca không trực.
     *   4. Nếu không có khoảng nghỉ xác định thì xét theo trạng thái 'off'.
     * Các biến chính:
     *   - $doc: Mảng hồ sơ bác sĩ hoặc ID số nguyên của bác sĩ.
     *   - $dateIso: Ngày khám dạng YYYY-MM-DD.
     *   - $timeStart: Giờ bắt đầu khung khám dạng HH:MM (tùy chọn).
     *   - $ho_so_tim_duoc: Hồ sơ bác sĩ tìm được từ CSDL khi truyền vào ID.
     */
    public static function isDoctorOffOnDate(array|int $doc, string $dateIso, ?string $timeStart = null): bool
    {
        if (is_int($doc)) {
            $ho_so_tim_duoc = self::find($doc);
            if (!$ho_so_tim_duoc) {
                return false;
            }
            $doc = $ho_so_tim_duoc;
        }
        $nghiTu = trim((string)($doc['nghi_tu'] ?? ''));
        $nghiDen = trim((string)($doc['nghi_den'] ?? ''));
        $hasLeaveWindow = ($nghiTu !== '' && $nghiDen !== '');
        if ($hasLeaveWindow) {
            $checkPoint = $timeStart !== null
                ? ($dateIso . ' ' . substr($timeStart, 0, 5) . ':00')
                : ($dateIso . ' 12:00:00');
            if ($checkPoint >= $nghiTu && $checkPoint <= $nghiDen) {
                return true;
            }
        }
        // Quy ước 9 (Luồng LT-0): Nếu là hôm nay & BS đã điểm danh chọn ca cụ thể -> chặn đặt/phân vào ca BS không đăng ký trực
        if ($dateIso === date('Y-m-d') && $timeStart !== null && !empty($doc['attended_shifts_today']) && is_array($doc['attended_shifts_today'])) {
            $shiftKey = WorkflowStore::detectShiftKey($timeStart);
            if (!in_array($shiftKey, $doc['attended_shifts_today'], true)) {
                return true;
            }
        }
        // Nếu có khoảng nghỉ xác định và ngày/giờ đặt nằm ngoài khoảng nghỉ (và đã qua kiểm tra ca điểm danh hôm nay) -> KHÔNG chặn!
        if ($hasLeaveWindow) {
            return false;
        }
        return ($doc['status'] ?? '') === 'off';
    }

    public static function setStatus(
        $id,
        string $status,
        ?string $nghiTu = null,
        ?string $nghiDen = null,
        ?string $lyDoNghi = null
    ): array {
        if ($status === 'active' || $status === 'online') {
            $status = 'available';
        }
        if (!isset(self::STATUS_MAP[$status])) {
            return ['error' => 'Trạng thái bác sĩ không hợp lệ.'];
        }
        $doc = self::find($id);
        if (!$doc) {
            return ['error' => 'Không tìm thấy bác sĩ.'];
        }
        $dbSt = self::STATUS_MAP[$status]['db'];
        if ($status === 'off') {
            if ($nghiTu !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($nghiTu))) {
                $nghiTu = trim($nghiTu) . ' 00:00:00';
            }
            if ($nghiDen !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($nghiDen))) {
                $nghiDen = trim($nghiDen) . ' 23:59:59';
            }
            Database::execute(
                "UPDATE ho_so_bac_si SET trang_thai_realtime = ?, nghi_tu = ?, nghi_den = ?, ly_do_nghi = ? WHERE ma_bac_si_id = ?",
                [$dbSt, $nghiTu, $nghiDen, $lyDoNghi, (int)$id]
            );
        } else {
            Database::execute(
                "UPDATE ho_so_bac_si SET trang_thai_realtime = ?, nghi_tu = NULL, nghi_den = NULL, ly_do_nghi = NULL WHERE ma_bac_si_id = ?",
                [$dbSt, (int)$id]
            );
        }
        return self::find($id) ?? ['error' => 'Lỗi cập nhật bác sĩ.'];
    }
}
