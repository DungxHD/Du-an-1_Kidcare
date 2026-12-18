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
        return null;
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
        return ['error' => 'Tính năng điểm danh ca làm không còn hoạt động trên phiên bản hệ thống hiện tại.', 'code' => 'KHONG_HO_TRO'];
    }

    /**
     * Trả map [ma_nguoi_dung_id => attendanceArray] cho tất cả nhân sự đã điểm danh ngày chỉ định
     */
    public static function getMapByDate(?string $dateIso = null): array
    {
        return [];
    }

    /**
     * Danh sách nhân sự & bác sĩ đã điểm danh hôm nay (hiển thị trên Trang 1 Tổng quan)
     */
    public static function getTodayRoster(): array
    {
        return array_values(self::getMapByDate(date('Y-m-d')));
    }
}
