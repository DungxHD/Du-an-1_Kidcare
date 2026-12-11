<?php
/**
 * MedicationModel - Kho dược quản lý theo Lô FEFO trên SQL PDO.
 */
class MedicationModel
{
    public static function all(): array
    {
        return ClinicService::getMedications();
    }

    public static function find($id): ?array
    {
        $idInt = (int)$id;
        foreach (self::all() as $m) {
            if ((int)$m['id'] === $idInt) {
                return $m;
            }
        }
        return null;
    }

    public static function findByNameContains($keyword): ?array
    {
        $needle = mb_strtolower(trim((string)$keyword), 'UTF-8');
        if ($needle === '') {
            return null;
        }
        foreach (self::all() as $m) {
            if (mb_strpos(mb_strtolower($m['name'], 'UTF-8'), $needle) !== false) {
                return $m;
            }
        }
        return null;
    }

    /**
     * Xuất kho theo nguyên tắc FEFO: chỉ xuất lô KHA_DUNG CÒN HẠN (han_su_dung_fefo >= hôm nay),
     * ưu tiên trừ lô có HSD gần nhất trước; chặn tuyệt đối xuất lô hết hạn.
     */
    public static function dispense($id, $qty): array
    {
        $qty = (int)$qty;
        if ($qty <= 0) {
            return ['error' => 'Số lượng cấp phát không hợp lệ.'];
        }
        $med = self::find($id);
        if (!$med) {
            return ['error' => 'Không tìm thấy thuốc trong kho.'];
        }
        $todayIso = date('Y-m-d');
        $lots = Database::fetchAll(
            "SELECT * FROM kho_duoc_so_lo_han_dung
             WHERE ma_thuoc_id = ?
               AND trang_thai_lo_thuoc = 'KHA_DUNG'
               AND so_luong_ton_kho_thuc_te > 0
               AND han_su_dung_fefo >= ?
             ORDER BY han_su_dung_fefo ASC, ma_lo_kho_id ASC",
            [(int)$id, $todayIso]
        );
        $validTotal = array_sum(array_map(fn($l) => max(0, (int)$l['so_luong_ton_kho_thuc_te']), $lots));
        if ($validTotal < $qty) {
            return ['error' => 'Kho không đủ lô còn hạn cho "' . $med['name'] . '" (tồn còn hạn: ' . $validTotal . ', cần: ' . $qty . ').'];
        }

        $remaining = $qty;
        foreach ($lots as $lot) {
            if ($remaining <= 0) {
                break;
            }
            $avail = (int)$lot['so_luong_ton_kho_thuc_te'];
            $take = min($avail, $remaining);
            $newQty = $avail - $take;
            Database::execute(
                "UPDATE kho_duoc_so_lo_han_dung SET so_luong_ton_kho_thuc_te = ? WHERE ma_lo_kho_id = ?",
                [$newQty, (int)$lot['ma_lo_kho_id']]
            );
            $remaining -= $take;
        }
        if ($remaining > 0) {
            return ['error' => 'Không thể khấu trừ đủ tồn kho FEFO cho "' . $med['name'] . '".'];
        }
        return self::find($id) ?? $med;
    }

    public static function restock($id, $qty): array
    {
        $med = self::find($id);
        if (!$med) {
            return ['error' => 'Không tìm thấy thuốc trong kho.'];
        }
        $qty = (int)$qty;
        if ($qty <= 0) {
            return ['error' => 'Số lượng nhập kho không hợp lệ.'];
        }
        ClinicService::importMedicationLot([
            'med_id' => (int)$id,
            'lot_no' => 'LOT-' . date('ymdHi'),
            'expiry' => date('Y-m-d', strtotime('+240 days')),
            'qty' => $qty,
        ]);
        return self::find($id) ?? $med;
    }

    public static function lowStockList(): array
    {
        return array_values(array_filter(self::all(), fn($m) => in_array($m['status'], ['low_stock', 'out_of_stock'], true)));
    }
}
