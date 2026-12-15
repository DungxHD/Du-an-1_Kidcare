<?php
/**
 * NotificationModel - Thông báo đồng bộ 2 chiều đa vai tro (Website, Zalo ZNS, SMS) trên SQL PDO.
 */
class NotificationModel
{
    private static function formatRow(array $r): array
    {
        return [
            'id' => (int)$r['ma_thong_bao_id'],
            'user_id' => !empty($r['ma_tai_khoan_nhan']) ? (int)$r['ma_tai_khoan_nhan'] : null,
            'phone' => $r['so_dien_thoai_nhan'] ?? '',
            'role_target' => $r['vai_tro_nhan'] ?? 'ALL',
            'title' => $r['tieu_de'],
            'content' => $r['noi_dung'],
            'channel' => $r['kenh_gui'] ?? 'Hệ thống',
            'is_read' => !empty($r['da_doc']),
            'time' => ClinicService::formatVnDateTime($r['thoi_gian']),
            'status' => 'sent',
        ];
    }

    /**
     * Tác dụng: Lấy danh sách thông báo; khi lọc theo SĐT/ID phụ huynh thì tự động ẩn thông báo nội bộ (Admin/Lễ tân).
     * Logic chạy:
     *   1. Nếu có $phone hoặc $userId, ghép điều kiện lọc theo người nhận.
     *   2. Chỉ lấy các thông báo dành cho phụ huynh (vai_tro_nhan là PHU_HUYNH, ALL, CUSTOMER hoặc NULL)
     *      nhằm tránh lộ thông báo nội bộ của Lễ tân/Admin sang chuông thông báo Khách hàng.
     * Các biến chính:
     *   - $phone: Số điện thoại phụ huynh cần xem thông báo.
     *   - $userId: ID tài khoản phụ huynh (tùy chọn).
     *   - $dieu_kien_nguoi_nhan: Mảng điều kiện SQL lọc theo SĐT hoặc ID tài khoản.
     *   - $tham_so: Mảng giá trị bind an toàn cho PDO.
     */
    public static function all(?string $phone = null, int $userId = 0): array
    {
        $dieu_kien_nguoi_nhan = [];
        $tham_so = [];
        if ($phone !== null && trim($phone) !== '') {
            $dieu_kien_nguoi_nhan[] = "so_dien_thoai_nhan = ?";
            $tham_so[] = trim($phone);
        }
        if ($userId > 0) {
            $dieu_kien_nguoi_nhan[] = "ma_tai_khoan_nhan = ?";
            $tham_so[] = $userId;
        }
        if (!empty($dieu_kien_nguoi_nhan)) {
            $rows = Database::fetchAll(
                "SELECT * FROM thong_bao
                 WHERE (" . implode(' OR ', $dieu_kien_nguoi_nhan) . ")
                   AND (vai_tro_nhan IS NULL OR vai_tro_nhan IN ('PHU_HUYNH', 'ALL', 'CUSTOMER'))
                 ORDER BY ma_thong_bao_id DESC",
                $tham_so
            );
        } else {
            $rows = Database::fetchAll("SELECT * FROM thong_bao ORDER BY ma_thong_bao_id DESC");
        }
        return array_map([self::class, 'formatRow'], $rows);
    }

    public static function find($id): ?array
    {
        $row = Database::fetchOne("SELECT * FROM thong_bao WHERE ma_thong_bao_id = ?", [(int)$id]);
        return $row ? self::formatRow($row) : null;
    }

    public static function unread(?string $phone = null, int $userId = 0): array
    {
        return array_values(array_filter(self::all($phone, $userId), fn($n) => empty($n['is_read'])));
    }

    public static function markRead($id): array
    {
        $idInt = (int)$id;
        $row = self::find($idInt);
        if (!$row) {
            return ['error' => 'Không tìm thấy thông báo.'];
        }
        Database::execute("UPDATE thong_bao SET da_doc = 1 WHERE ma_thong_bao_id = ?", [$idInt]);
        return self::find($idInt) ?? $row;
    }

    /**
     * Tác dụng: Đánh dấu đã đọc toàn bộ thông báo của phụ huynh (không đụng vào thông báo nội bộ Admin/Lễ tân).
     * Logic chạy:
     *   - Cập nhật da_doc = 1 theo SĐT/ID tài khoản kèm bộ lọc vai_tro_nhan dành cho khách hàng.
     * Các biến chính:
     *   - $phone: Số điện thoại phụ huynh.
     *   - $userId: ID tài khoản phụ huynh.
     *   - $dieu_kien_vai_tro: Điều kiện giới hạn chỉ đánh dấu thông báo phía khách hàng.
     */
    public static function markAllRead(?string $phone = null, int $userId = 0): array
    {
        $dieu_kien_vai_tro = "(vai_tro_nhan IS NULL OR vai_tro_nhan IN ('PHU_HUYNH', 'ALL', 'CUSTOMER'))";
        if ($phone !== null && trim($phone) !== '') {
            if ($userId > 0) {
                Database::execute(
                    "UPDATE thong_bao SET da_doc = 1 WHERE (so_dien_thoai_nhan = ? OR ma_tai_khoan_nhan = ?) AND {$dieu_kien_vai_tro}",
                    [trim($phone), $userId]
                );
            } else {
                Database::execute(
                    "UPDATE thong_bao SET da_doc = 1 WHERE so_dien_thoai_nhan = ? AND {$dieu_kien_vai_tro}",
                    [trim($phone)]
                );
            }
        } elseif ($userId > 0) {
            Database::execute(
                "UPDATE thong_bao SET da_doc = 1 WHERE ma_tai_khoan_nhan = ? AND {$dieu_kien_vai_tro}",
                [$userId]
            );
        } else {
            Database::execute("UPDATE thong_bao SET da_doc = 1");
        }
        return self::all($phone, $userId);
    }

    public static function create(array $data): array
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            return ['error' => 'Thiếu tiêu đề thông báo.'];
        }
        $phone = array_key_exists('phone', $data) ? $data['phone'] : (getActiveCustomerPhone() ?: null);
        $userId = !empty($data['user_id']) ? (int)$data['user_id'] : null;
        if ($userId === null && $phone !== null && trim((string)$phone) !== '') {
            $uid = Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? LIMIT 1", [trim((string)$phone)]);
            if ($uid) {
                $userId = (int)$uid;
            }
        }
        $id = Database::insert(
            "INSERT INTO thong_bao (ma_tai_khoan_nhan, so_dien_thoai_nhan, vai_tro_nhan, tieu_de, noi_dung, kenh_gui, da_doc, thoi_gian)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?)",
            [$userId, $phone, $data['role_target'] ?? 'PHU_HUYNH', $title, trim((string)($data['content'] ?? '')), trim((string)($data['channel'] ?? 'Hệ thống')), date('Y-m-d H:i:s')]
        );
        return self::find($id) ?? ['id' => $id, 'title' => $title];
    }
}
