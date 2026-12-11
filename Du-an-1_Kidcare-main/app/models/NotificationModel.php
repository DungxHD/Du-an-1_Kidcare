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

    public static function all(?string $phone = null, int $userId = 0): array
    {
        $cond = [];
        $params = [];
        if ($phone !== null && trim($phone) !== '') {
            $cond[] = "so_dien_thoai_nhan = ?";
            $params[] = trim($phone);
        }
        if ($userId > 0) {
            $cond[] = "ma_tai_khoan_nhan = ?";
            $params[] = $userId;
        }
        if (!empty($cond)) {
            $rows = Database::fetchAll(
                "SELECT * FROM thong_bao WHERE (" . implode(' OR ', $cond) . ") ORDER BY ma_thong_bao_id DESC",
                $params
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

    public static function markAllRead(?string $phone = null, int $userId = 0): array
    {
        if ($phone !== null && trim($phone) !== '') {
            if ($userId > 0) {
                Database::execute("UPDATE thong_bao SET da_doc = 1 WHERE so_dien_thoai_nhan = ? OR ma_tai_khoan_nhan = ?", [trim($phone), $userId]);
            } else {
                Database::execute("UPDATE thong_bao SET da_doc = 1 WHERE so_dien_thoai_nhan = ?", [trim($phone)]);
            }
        } elseif ($userId > 0) {
            Database::execute("UPDATE thong_bao SET da_doc = 1 WHERE ma_tai_khoan_nhan = ?", [$userId]);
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
