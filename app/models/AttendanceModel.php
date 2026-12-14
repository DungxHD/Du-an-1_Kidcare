<?php
/**
 * AttendanceModel - Quản lý Điểm danh & Chọn ca làm việc trong ngày (Quy ước 9, Luồng LT-0, Form LT-11).
 * - Áp dụng cho toàn bộ Nhân viên (staff) và Bác sĩ (doctor).
 * - Khi mở tài khoản lần đầu trong ngày (chưa điểm danh) -> tự bật cửa sổ Form LT-11 chọn 1 hoặc nhiều ca làm
 *   theo khung giờ 3 ca động của Admin (Sáng / Chiều / Tối hoặc chọn nhanh Ban ngày / Chiều+Tối / Sáng+Tối / Cả ngày).
 * - Liên kết trực tiếp ca làm Bác sĩ đã điểm danh sang danh sách BS đang trực theo từng ca cho Lễ tân & Khách hàng.
 */
class AttendanceModel
{
    public const VALID_SHIFTS = ['morning', 'afternoon', 'evening'];

    /**
     * Chuẩn hóa mảng ca làm truyền vào (hỗ trợ morning/afternoon/evening hoặc SANG/CHIEU/TOI)
     */
    public static function normalizeShiftInput(array $rawShifts): array
    {
        $map = [
            'morning' => 'morning',
            'sang' => 'morning',
            'ca_sang' => 'morning',
            'afternoon' => 'afternoon',
            'chieu' => 'afternoon',
            'ca_chieu' => 'afternoon',
            'evening' => 'evening',
            'toi' => 'evening',
            'ca_toi' => 'evening',
        ];
        $out = [];
        foreach ($rawShifts as $s) {
            $k = strtolower(trim((string)$s));
            if (isset($map[$k]) && !in_array($map[$k], $out, true)) {
                $out[] = $map[$k];
            }
        }
        return $out;
    }

    /**
     * Trích danh sách ca từ POST của Form LT-11.
     * Hỗ trợ shifts[]/shift/selected_shifts (mảng, JSON hoặc chuỗi phẩy),
     * đồng thời chấp nhận checkbox ca_sang/ca_chieu/ca_toi hoặc morning/afternoon/evening.
     */
    public static function extractShiftInput(array $post): array
    {
        $raw = $post['shifts'] ?? $post['selected_shifts'] ?? $post['shift'] ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $raw)));
        }
        $raw = is_array($raw) ? array_values($raw) : [$raw];

        $flags = [
            'ca_sang' => 'morning',
            'morning' => 'morning',
            'ca_chieu' => 'afternoon',
            'afternoon' => 'afternoon',
            'ca_toi' => 'evening',
            'evening' => 'evening',
        ];
        foreach ($flags as $field => $shift) {
            if (array_key_exists($field, $post) && filter_var($post[$field], FILTER_VALIDATE_BOOLEAN)) {
                $raw[] = $shift;
            }
        }
        return self::normalizeShiftInput($raw);
    }

    /**
     * Định dạng bản ghi điểm danh kèm nhãn khung giờ động theo Admin
     */
    private static function formatRow(array $row, ?array $shiftCfg = null): array
    {
        $cfg = $shiftCfg ?? WorkflowStore::getShiftConfig();
        $shifts = [];
        $labels = [];
        $shortLabels = [];
        if (!empty($row['ca_sang'])) {
            $shifts[] = 'morning';
            $s = $cfg['shifts']['morning'] ?? ['label' => 'Ca sáng', 'range' => '08:00 - 11:00'];
            $labels[] = $s['label'] . ' (' . ($s['range'] ?? '08:00 - 11:00') . ')';
            $shortLabels[] = 'Sáng';
        }
        if (!empty($row['ca_chieu'])) {
            $shifts[] = 'afternoon';
            $s = $cfg['shifts']['afternoon'] ?? ['label' => 'Ca chiều', 'range' => '14:00 - 17:00'];
            $labels[] = $s['label'] . ' (' . ($s['range'] ?? '14:00 - 17:00') . ')';
            $shortLabels[] = 'Chiều';
        }
        if (!empty($row['ca_toi'])) {
            $shifts[] = 'evening';
            $s = $cfg['shifts']['evening'] ?? ['label' => 'Ca tối', 'range' => '18:00 - 20:00'];
            $labels[] = $s['label'] . ' (' . ($s['range'] ?? '18:00 - 20:00') . ')';
            $shortLabels[] = 'Tối';
        }

        $comboLabel = match (implode('+', $shifts)) {
            'morning+afternoon+evening' => 'Cả ngày (Sáng + Chiều + Tối)',
            'morning+afternoon' => 'Ban ngày (Sáng + Chiều)',
            'afternoon+evening' => 'Chiều + Tối',
            'morning+evening' => 'Sáng + Tối',
            default => implode(', ', $labels),
        };

        return [
            'id' => (int)($row['ma_diem_danh_id'] ?? 0),
            'user_id' => (int)($row['ma_nguoi_dung_id'] ?? 0),
            'user_name' => (string)($row['ho_va_ten'] ?? ''),
            'role' => (string)($row['vai_tro'] ?? ''),
            'date' => (string)($row['ngay_lam_viec'] ?? date('Y-m-d')),
            'ca_sang' => !empty($row['ca_sang']),
            'ca_chieu' => !empty($row['ca_chieu']),
            'ca_toi' => !empty($row['ca_toi']),
            'shifts' => $shifts,
            'labels' => $labels,
            'short_labels' => $shortLabels,
            'summary_text' => $comboLabel !== '' ? $comboLabel : 'Chưa chọn ca',
            'ghi_chu' => (string)($row['ghi_chu'] ?? ''),
            'checked_in_at' => (string)($row['thoi_diem_diem_danh'] ?? ''),
            'updated_at' => (string)($row['thoi_diem_cap_nhat'] ?? ''),
            'checked_in' => !empty($shifts),
        ];
    }

    /**
     * Lấy bản ghi điểm danh hôm nay (hoặc ngày chỉ định) của 1 tài khoản Nhân viên / Bác sĩ
     */
    public static function getForUser(int $userId, ?string $dateIso = null): ?array
    {
        if ($userId <= 0) {
            return null;
        }
        $date = $dateIso ?: date('Y-m-d');
        try {
            $row = Database::fetchOne(
                "SELECT d.*, u.ho_va_ten
                 FROM diem_danh_ca_lam d
                 LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = d.ma_nguoi_dung_id
                 WHERE d.ma_nguoi_dung_id = ? AND d.ngay_lam_viec = ?
                 LIMIT 1",
                [$userId, $date]
            );
            return $row ? self::formatRow($row) : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Kiểm tra tài khoản Nhân viên / Bác sĩ hôm nay đã điểm danh chưa (để tự bật popup Form LT-11)
     */
    public static function needsCheckInToday(int $userId, string $role = 'staff'): bool
    {
        if ($userId <= 0 || !in_array($role, ['staff', 'doctor'], true)) {
            return false;
        }
        $rec = self::getForUser($userId, date('Y-m-d'));
        return !$rec || empty($rec['checked_in']);
    }

    /**
     * Lưu hoặc cập nhật điểm danh ca làm hôm nay (Form LT-11)
     */
    public static function saveToday(int $userId, string $role, array $rawShifts, string $note = ''): array
    {
        if ($userId <= 0) {
            return ['error' => 'Không xác định được tài khoản đang đăng nhập.', 'code' => 'CHUA_DANG_NHAP'];
        }
        $shifts = self::normalizeShiftInput($rawShifts);
        if (empty($shifts)) {
            return [
                'error' => 'Vui lòng tích chọn ít nhất 1 ca làm việc cho hôm nay trước khi xác nhận điểm danh.',
                'code' => 'THIEU_CA_LAM',
            ];
        }

        $today = date('Y-m-d');
        $nowStr = date('Y-m-d H:i:s');
        $vaiTroDb = ($role === 'doctor') ? 'BAC_SI' : 'NHAN_VIEN';
        $caSang = in_array('morning', $shifts, true) ? 1 : 0;
        $caChieu = in_array('afternoon', $shifts, true) ? 1 : 0;
        $caToi = in_array('evening', $shifts, true) ? 1 : 0;
        $ghiChu = trim($note) !== '' ? mb_substr(trim($note), 0, 255, 'UTF-8') : null;

        try {
            $existing = Database::fetchOne(
                "SELECT ma_diem_danh_id FROM diem_danh_ca_lam WHERE ma_nguoi_dung_id = ? AND ngay_lam_viec = ? LIMIT 1",
                [$userId, $today]
            );
            if ($existing) {
                Database::execute(
                    "UPDATE diem_danh_ca_lam
                     SET vai_tro = ?, ca_sang = ?, ca_chieu = ?, ca_toi = ?, ghi_chu = ?, thoi_diem_cap_nhat = ?
                     WHERE ma_diem_danh_id = ?",
                    [$vaiTroDb, $caSang, $caChieu, $caToi, $ghiChu, $nowStr, (int)$existing['ma_diem_danh_id']]
                );
            } else {
                Database::insert(
                    "INSERT INTO diem_danh_ca_lam
                        (ma_nguoi_dung_id, vai_tro, ngay_lam_viec, ca_sang, ca_chieu, ca_toi, ghi_chu, thoi_diem_diem_danh, thoi_diem_cap_nhat)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$userId, $vaiTroDb, $today, $caSang, $caChieu, $caToi, $ghiChu, $nowStr, $nowStr]
                );
            }
        } catch (Throwable $e) {
            return ['error' => 'Tính năng điểm danh ca làm không còn hoạt động trên phiên bản hệ thống hiện tại.', 'code' => 'KHONG_HO_TRO'];
        }

        // Nếu là Bác sĩ điểm danh ca làm hôm nay -> đồng bộ trạng thái sẵn sàng trực nếu đang không bị khóa nghỉ dài ngày
        if ($role === 'doctor') {
            $docRow = Database::fetchOne(
                "SELECT ma_bac_si_id, trang_thai_realtime, nghi_tu, nghi_den FROM ho_so_bac_si WHERE ma_nguoi_dung_id = ? LIMIT 1",
                [$userId]
            );
            if ($docRow) {
                $inFutureLeave = !empty($docRow['nghi_tu']) && !empty($docRow['nghi_den'])
                    && $nowStr >= (string)$docRow['nghi_tu'] && $nowStr <= (string)$docRow['nghi_den'];
                if (!$inFutureLeave && ($docRow['trang_thai_realtime'] ?? '') === 'NGHI_CA') {
                    Database::execute(
                        "UPDATE ho_so_bac_si SET trang_thai_realtime = 'SAN_SANG' WHERE ma_bac_si_id = ?",
                        [(int)$docRow['ma_bac_si_id']]
                    );
                }
            }
        }

        WorkflowStore::bumpSyncTick('attendance_saved');
        $saved = self::getForUser($userId, $today);
        return [
            'ok' => true,
            'message' => 'Đã ghi nhận điểm danh: ' . ($saved['summary_text'] ?? 'Hôm nay') . '.',
            'attendance' => $saved,
        ];
    }

    /**
     * Trả map [ma_nguoi_dung_id => attendanceArray] cho tất cả nhân sự đã điểm danh ngày chỉ định
     */
    public static function getMapByDate(?string $dateIso = null): array
    {
        $date = $dateIso ?: date('Y-m-d');
        $cfg = WorkflowStore::getShiftConfig();
        try {
            $rows = Database::fetchAll(
                "SELECT d.*, u.ho_va_ten
                 FROM diem_danh_ca_lam d
                 LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung_id = d.ma_nguoi_dung_id
                 WHERE d.ngay_lam_viec = ?
                 ORDER BY d.thoi_diem_diem_danh ASC",
                [$date]
            );
            $map = [];
            foreach ($rows as $r) {
                $map[(int)$r['ma_nguoi_dung_id']] = self::formatRow($r, $cfg);
            }
            return $map;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Danh sách nhân sự & bác sĩ đã điểm danh hôm nay (hiển thị trên Trang 1 Tổng quan)
     */
    public static function getTodayRoster(): array
    {
        return array_values(self::getMapByDate(date('Y-m-d')));
    }
}
