<?php
/**
 * NotificationModel - Thông báo đa kênh (Website, Zalo ZNS, SMS) trên SQL PDO.
 */
class NotificationModel
{
    private static function formatRow(array $r): array
    {
        return [
            'id' => (int)$r['ma_thong_bao_id'],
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

    public static function all(?string $phone = null): array
    {
        if ($phone !== null && trim($phone) !== '') {
            $rows = Database::fetchAll(
                "SELECT * FROM thong_bao WHERE so_dien_thoai_nhan = ? ORDER BY ma_thong_bao_id DESC",
                [trim($phone)]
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

    public static function unread(?string $phone = null): array
    {
        return array_values(array_filter(self::all($phone), fn($n) => empty($n['is_read'])));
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

    public static function markAllRead(?string $phone = null): array
    {
        if ($phone !== null && trim($phone) !== '') {
            Database::execute("UPDATE thong_bao SET da_doc = 1 WHERE so_dien_thoai_nhan = ?", [trim($phone)]);
        } else {
            Database::execute("UPDATE thong_bao SET da_doc = 1");
        }
        return self::all($phone);
    }

    public static function create(array $data): array
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            return ['error' => 'Thiếu tiêu đề thông báo.'];
        }
        $phone = $data['phone'] ?? getActiveCustomerPhone();
        $id = Database::insert(
            "INSERT INTO thong_bao (so_dien_thoai_nhan, vai_tro_nhan, tieu_de, noi_dung, kenh_gui, da_doc, thoi_gian) VALUES (?, ?, ?, ?, ?, 0, ?)",
            [$phone, $data['role_target'] ?? 'PHU_HUYNH', $title, trim((string)($data['content'] ?? '')), trim((string)($data['channel'] ?? 'Website')), date('Y-m-d H:i:s')]
        );
        return self::find($id) ?? ['id' => $id, 'title' => $title];
    }
}
