<?php
/**
 * DispensingModel - Cấp phát thuốc theo đơn FEFO tại Quầy Dược (SQL PDO).
 */
class DispensingModel
{
    private static function mapDbStatus(string $dbStatus): array
    {
        return match ($dbStatus) {
            'CHO_THANH_TOAN' => ['status' => 'waiting_payment', 'text' => 'Chờ thu ngân thanh toán'],
            'DA_CAP_PHAT' => ['status' => 'dispensed', 'text' => 'Đã cấp phát'],
            'THIEU_THUOC' => ['status' => 'cancelled', 'text' => 'Khách không mua / Đã hủy'],
            default => ['status' => 'pending', 'text' => 'Chờ cấp phát'],
        };
    }

    private static function formatRow(array $r): array
    {
        $st = self::mapDbStatus((string)$r['trang_thai_cap_phat']);
        $itemsRows = Database::fetchAll(
            "SELECT c.*, t.ten_biet_duoc_thuong_mai, t.don_vi_tinh, l.so_lo_san_xuat, l.han_su_dung_fefo
             FROM chi_tiet_don_thuoc c
             JOIN danh_muc_thuoc t ON t.ma_thuoc_id = c.ma_thuoc_id
             LEFT JOIN kho_duoc_so_lo_han_dung l ON l.ma_lo_kho_id = c.ma_lo_kho_id
             WHERE c.ma_don_thuoc_id = ?",
            [(int)$r['ma_don_thuoc_id']]
        );
        $items = [];
        $original = [];
        foreach ($itemsRows as $it) {
            $doseGuide = trim((string)$it['lieu_uong_mot_lan_tinh_ml']);
            $noteTxt = trim((string)$it['tan_suat_uong_trong_ngay']);
            if ($noteTxt !== '' && !str_contains($doseGuide, $noteTxt)) {
                $doseGuide .= ($doseGuide !== '' ? ' · ' : '') . $noteTxt;
            }
            $entry = [
                'med_id' => (int)$it['ma_thuoc_id'],
                'name' => $it['ten_biet_duoc_thuong_mai'],
                'qty' => (int)$it['so_luong_cap_phat'],
                'unit' => $it['don_vi_tinh'],
                'lot' => $it['so_lo_san_xuat'] ?? 'FEFO-AUTO',
                'expiry' => $it['han_su_dung_fefo'] ? date('m/Y', strtotime((string)$it['han_su_dung_fefo'])) : '—',
                'dose_guide' => $doseGuide ?: 'Theo chỉ dẫn bác sĩ',
                'selected' => !empty($it['duoc_chon_mua']),
            ];
            $original[] = $entry;
            if (!empty($it['duoc_chon_mua'])) {
                $items[] = $entry;
            }
        }
        return [
            'db_id' => (int)$r['ma_don_thuoc_id'],
            'id' => $r['ma_dinh_danh_don_thuoc'],
            'code' => $r['ma_dinh_danh_don_thuoc'],
            'invoice_id' => $r['invoice_code'] ?? '',
            'patient_id' => (int)$r['ma_benh_nhi_id'],
            'patient_name' => $r['ho_va_ten_cua_be'],
            'parent_name' => $r['ho_ten_nguoi_giam_ho'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'age' => ClinicService::calcAge($r['ngay_thang_nam_sinh']),
            'doctor' => $r['doctor_name'] ?? 'Bác sĩ Nhi khoa',
            'room' => $r['room_code'] ?? 'PK101',
            'items_count' => count($items),
            'status' => $st['status'],
            'status_text' => $r['ghi_chu_duoc'] ?: $st['text'],
            'time' => date('H:i', strtotime((string)$r['thoi_diem_ke_don'])),
            'dispensed_at' => $r['thoi_gian_cap_phat'] ? ClinicService::formatVnDateTime($r['thoi_gian_cap_phat']) : '',
            'pharmacist' => $r['nguoi_cap_thuoc'] ?? '',
            'items' => $items,
            'original_items' => $original,
        ];
    }

    public static function all(array $filters = []): array
    {
        $rows = Database::fetchAll(
            "SELECT d.*, b.ma_benh_nhi_id, b.ho_va_ten_cua_be, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai_tra_cuu, b.ngay_thang_nam_sinh,
                    u.ho_va_ten AS doctor_name, pk.ma_dinh_danh_buong AS room_code,
                    COALESCE(
                        h.ma_dinh_danh_hoa_don,
                        (SELECT hg.ma_dinh_danh_hoa_don FROM hoa_don_vien_phi hg
                         WHERE e.ma_nhom_kham IS NOT NULL AND e.ma_nhom_kham != '' AND hg.ma_nhom_kham = e.ma_nhom_kham AND hg.trang_thai_thanh_toan != 'DA_HUY'
                         ORDER BY hg.ma_hoa_don_id DESC LIMIT 1)
                    ) AS invoice_code
             FROM don_thuoc_dien_tu d
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = d.ma_benh_an_id
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             LEFT JOIN hoa_don_vien_phi h ON h.ma_benh_an_id = d.ma_benh_an_id AND h.trang_thai_thanh_toan != 'DA_HUY'
             ORDER BY d.ma_don_thuoc_id DESC"
        );
        $list = array_map([self::class, 'formatRow'], $rows);
        if (isset($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
        }
        if (isset($filters['phone'])) {
            $list = array_values(array_filter($list, fn($r) => $r['phone'] === $filters['phone']));
        }
        return $list;
    }

    public static function find($id): ?array
    {
        $raw = trim((string)$id);
        foreach (self::all() as $d) {
            if ($d['id'] === $raw || (string)$d['db_id'] === $raw) {
                return $d;
            }
        }
        return null;
    }

    public static function byPhone($phone): array
    {
        return self::all(['phone' => trim((string)$phone)]);
    }

    /**
     * Lấy toàn bộ ma_benh_an_id gắn với hóa đơn (hỗ trợ cả ca 1 BS lẫn ca gộp nhóm nhiều BS ma_nhom_kham)
     */
    private static function resolveGroupEmrIdsByInvoice(string $invoiceId): array
    {
        if ($invoiceId === '') return [];
        $inv = Database::fetchOne(
            "SELECT ma_benh_an_id, ma_nhom_kham FROM hoa_don_vien_phi WHERE ma_dinh_danh_hoa_don = ? LIMIT 1",
            [$invoiceId]
        );
        if (!$inv) return [];
        $ids = [];
        $emrId = (int)($inv['ma_benh_an_id'] ?? 0);
        if ($emrId > 0) $ids[$emrId] = true;
        $grp = trim((string)($inv['ma_nhom_kham'] ?? ''));
        if ($grp === '' && $emrId > 0) {
            $grp = trim((string)Database::fetchValue("SELECT ma_nhom_kham FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]));
        }
        if ($grp !== '') {
            foreach (Database::fetchAll("SELECT ma_benh_an_id FROM benh_an_dien_tu_emr WHERE ma_nhom_kham = ?", [$grp]) as $r) {
                $ids[(int)$r['ma_benh_an_id']] = true;
            }
        }
        return array_keys($ids);
    }

    public static function activateByInvoice(string $invoiceId): void
    {
        $emrIds = self::resolveGroupEmrIdsByInvoice($invoiceId);
        if (empty($emrIds)) return;
        $in = implode(',', array_fill(0, count($emrIds), '?'));
        Database::execute(
            "UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat='CHO_CAP_PHAT', ghi_chu_duoc=NULL WHERE ma_benh_an_id IN ({$in}) AND trang_thai_cap_phat='CHO_THANH_TOAN'",
            $emrIds
        );
    }

    /**
     * Trừ tồn kho FEFO tự động & đánh dấu DA_CAP_PHAT ngay khi thanh toán hóa đơn thành công.
     * Bỏ qua bước xác nhận cấp phát tại quầy thuốc; an toàn chống trừ kho lặp (idempotent).
     */
    public static function dispenseByInvoice(string $invoiceId, array $selectedMeds = [], ?array $actor = null): array
    {
        $emrIds = self::resolveGroupEmrIdsByInvoice($invoiceId);
        $alreadyDispensed = self::hasDispensedByInvoice($invoiceId);
        if ($alreadyDispensed) {
            return ['ok' => true, 'dispensed_count' => 0, 'already_dispensed' => true];
        }

        $itemsToDispense = [];
        foreach ($selectedMeds as $m) {
            if (!is_array($m) || (isset($m['selected']) && !$m['selected'])) {
                continue;
            }
            $qty = max(1, (int)($m['qty'] ?? 1));
            $medId = (int)($m['med_id'] ?? 0);
            $name = trim((string)($m['name'] ?? ''));
            if ($medId > 0 || $name !== '') {
                $itemsToDispense[] = ['med_id' => $medId, 'name' => $name, 'qty' => $qty];
            }
        }

        // Fallback đọc từ chi_tiet_don_thuoc nếu hóa đơn chưa lưu danh sách thuốc chi tiết trong JSON
        if (empty($itemsToDispense) && !empty($emrIds)) {
            $in = implode(',', array_fill(0, count($emrIds), '?'));
            $rows = Database::fetchAll(
                "SELECT c.ma_thuoc_id, c.so_luong_cap_phat, t.ten_biet_duoc_thuong_mai
                 FROM chi_tiet_don_thuoc c
                 JOIN don_thuoc_dien_tu d ON d.ma_don_thuoc_id = c.ma_don_thuoc_id
                 JOIN danh_muc_thuoc t ON t.ma_thuoc_id = c.ma_thuoc_id
                 WHERE d.ma_benh_an_id IN ({$in}) AND c.duoc_chon_mua = 1 AND d.trang_thai_cap_phat != 'DA_CAP_PHAT'",
                $emrIds
            );
            foreach ($rows as $r) {
                $itemsToDispense[] = [
                    'med_id' => (int)$r['ma_thuoc_id'],
                    'name' => (string)$r['ten_biet_duoc_thuong_mai'],
                    'qty' => max(1, (int)$r['so_luong_cap_phat']),
                ];
            }
        }

        $dispCount = 0;
        foreach ($itemsToDispense as $it) {
            $med = $it['med_id'] > 0
                ? MedicationModel::find($it['med_id'])
                : MedicationModel::findByNameContains($it['name']);
            if (!$med) {
                continue;
            }
            if ((int)($med['stock'] ?? 0) <= 0) {
                return ['error' => 'Thuốc đã hết: "' . $med['name'] . '" hiện còn 0 trong kho. Vui lòng bỏ chọn thuốc này trước khi thanh toán.'];
            }
            $res = MedicationModel::dispense((int)$med['id'], (int)$it['qty']);
            if (isset($res['error'])) {
                return ['error' => (string)$res['error']];
            }
            $dispCount++;
        }

        if (!empty($emrIds)) {
            $in = implode(',', array_fill(0, count($emrIds), '?'));
            $actorName = trim((string)($actor['full_name'] ?? 'Hệ thống Thu ngân'));
            $now = date('Y-m-d H:i:s');
            if ($dispCount > 0) {
                Database::execute(
                    "UPDATE don_thuoc_dien_tu
                     SET trang_thai_cap_phat='DA_CAP_PHAT', nguoi_cap_thuoc=?, thoi_gian_cap_phat=?, ghi_chu_duoc='Tự động trừ tồn FEFO khi thanh toán'
                     WHERE ma_benh_an_id IN ({$in}) AND trang_thai_cap_phat NOT IN ('DA_CAP_PHAT', 'THIEU_THUOC')",
                    array_merge([$actorName, $now], $emrIds)
                );
            } else {
                Database::execute(
                    "UPDATE don_thuoc_dien_tu
                     SET trang_thai_cap_phat='THIEU_THUOC', ghi_chu_duoc='Khách không mua thuốc tại phòng khám'
                     WHERE ma_benh_an_id IN ({$in}) AND trang_thai_cap_phat != 'DA_CAP_PHAT'",
                    $emrIds
                );
            }
        }

        return ['ok' => true, 'dispensed_count' => $dispCount];
    }

    public static function cancelByInvoice(string $invoiceId, string $statusText = 'Khách không mua tại phòng khám'): void
    {
        $emrIds = self::resolveGroupEmrIdsByInvoice($invoiceId);
        if (empty($emrIds)) return;
        $in = implode(',', array_fill(0, count($emrIds), '?'));
        Database::execute(
            "UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat='THIEU_THUOC', ghi_chu_duoc=? WHERE ma_benh_an_id IN ({$in}) AND trang_thai_cap_phat!='DA_CAP_PHAT'",
            array_merge([$statusText], $emrIds)
        );
    }

    public static function hasDispensedByInvoice(string $invoiceId): bool
    {
        $emrIds = self::resolveGroupEmrIdsByInvoice($invoiceId);
        if (empty($emrIds)) return false;
        $in = implode(',', array_fill(0, count($emrIds), '?'));
        $cnt = (int)Database::fetchValue(
            "SELECT COUNT(*) FROM don_thuoc_dien_tu WHERE ma_benh_an_id IN ({$in}) AND trang_thai_cap_phat='DA_CAP_PHAT'",
            $emrIds
        );
        return $cnt > 0;
    }

    public static function syncSelectedByInvoice(string $invoiceId, array $medications): void
    {
        $emrIds = self::resolveGroupEmrIdsByInvoice($invoiceId);
        if (empty($emrIds)) return;
        $in = implode(',', array_fill(0, count($emrIds), '?'));
        $presList = Database::fetchAll("SELECT * FROM don_thuoc_dien_tu WHERE ma_benh_an_id IN ({$in})", $emrIds);
        if (empty($presList)) return;

        $selectedIds = [];
        $selectedNames = [];
        foreach ($medications as $m) {
            if (!isset($m['selected']) || !empty($m['selected'])) {
                if (!empty($m['med_id'])) $selectedIds[(int)$m['med_id']] = true;
                if (!empty($m['name'])) $selectedNames[mb_strtolower(trim((string)$m['name']), 'UTF-8')] = true;
            }
        }
        $invPaid = (string)Database::fetchValue("SELECT trang_thai_thanh_toan FROM hoa_don_vien_phi WHERE ma_dinh_danh_hoa_don = ?", [$invoiceId]) === 'DA_THANH_TOAN';
        foreach ($presList as $pres) {
            if ($pres['trang_thai_cap_phat'] === 'DA_CAP_PHAT') continue;
            $rows = Database::fetchAll("SELECT c.*, t.ten_biet_duoc_thuong_mai FROM chi_tiet_don_thuoc c JOIN danh_muc_thuoc t ON t.ma_thuoc_id=c.ma_thuoc_id WHERE c.ma_don_thuoc_id=?", [$pres['ma_don_thuoc_id']]);
            $anySel = false;
            foreach ($rows as $r) {
                $sel = isset($selectedIds[(int)$r['ma_thuoc_id']]) || isset($selectedNames[mb_strtolower($r['ten_biet_duoc_thuong_mai'], 'UTF-8')]);
                if ($sel) $anySel = true;
                Database::execute("UPDATE chi_tiet_don_thuoc SET duoc_chon_mua=? WHERE ma_chi_tiet_don_id=?", [$sel ? 1 : 0, $r['ma_chi_tiet_don_id']]);
            }
            if (!$anySel) {
                Database::execute("UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat='THIEU_THUOC', ghi_chu_duoc='Khách không mua tại phòng khám' WHERE ma_don_thuoc_id=?", [$pres['ma_don_thuoc_id']]);
            } elseif ($pres['trang_thai_cap_phat'] === 'THIEU_THUOC') {
                $reopenSt = $invPaid ? 'CHO_CAP_PHAT' : 'CHO_THANH_TOAN';
                Database::execute("UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat=?, ghi_chu_duoc=NULL WHERE ma_don_thuoc_id=?", [$reopenSt, $pres['ma_don_thuoc_id']]);
            }
        }
    }

    public static function dispenseAll($id): array
    {
        $order = self::find($id);
        if (!$order) {
            return ['error' => 'Không tìm thấy đơn cấp phát.'];
        }
        if ($order['status'] === 'dispensed') {
            return ['error' => 'Đơn này đã được cấp phát trước đó.'];
        }
        if ($order['status'] === 'waiting_payment') {
            return ['error' => 'Hóa đơn chưa được thanh toán (CHỜ THANH TOÁN), không thể cấp phát thuốc tại Quầy Dược.'];
        }
        if ($order['status'] === 'cancelled') {
            return ['error' => 'Đơn thuốc đã hủy / khách không mua tại phòng khám.'];
        }
        if (empty($order['items'])) {
            return ['error' => 'Đơn thuốc không có dòng thuốc mua tại phòng khám nào cần cấp phát.'];
        }

        // Giao dịch nguyên tử (atomic) theo Luồng TN-3: lỗi 1 thuốc sẽ rollback toàn bộ tồn kho lô FEFO
        $startedTx = Database::beginTransaction();
        try {
            foreach ($order['items'] as $item) {
                $med = !empty($item['med_id']) ? MedicationModel::find((int)$item['med_id']) : MedicationModel::findByNameContains($item['name']);
                if (!$med) {
                    throw new RuntimeException('Không tìm thấy thuốc "' . ($item['name'] ?? '') . '" trong kho dược.');
                }
                $res = MedicationModel::dispense($med['id'], (int)$item['qty']);
                if (isset($res['error'])) {
                    throw new RuntimeException((string)$res['error']);
                }
            }
            $actor = ClinicService::getCurrentStaff();
            Database::execute(
                "UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat='DA_CAP_PHAT', nguoi_cap_thuoc=?, thoi_gian_cap_phat=? WHERE ma_don_thuoc_id=?",
                [$actor['full_name'] ?? 'DS. Lê Thị Hoa', date('Y-m-d H:i:s'), $order['db_id']]
            );
            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => $e->getMessage()];
        }

        if (!empty($order['phone'])) {
            NotificationModel::create([
                'title' => 'Đã cấp phát thuốc cho bé ' . $order['patient_name'],
                'content' => 'Đơn thuốc ' . $order['code'] . ' đã được Dược sĩ kiểm tra và cấp phát kèm hướng dẫn liều dùng.',
                'channel' => 'Website',
                'phone' => $order['phone'],
            ]);
        }
        WorkflowStore::bumpSyncTick('dispensed');
        return self::find($order['id']) ?? $order;
    }

    public static function create(array $data): array
    {
        if (empty($data['patient_name']) || empty($data['items'])) {
            return ['error' => 'Thiếu thông tin bệnh nhi hoặc danh sách thuốc.'];
        }
        $pid = (int)($data['patient_id'] ?? 1);
        $emrId = !empty($data['invoice_id'])
            ? (int)Database::fetchValue("SELECT ma_benh_an_id FROM hoa_don_vien_phi WHERE ma_dinh_danh_hoa_don = ?", [$data['invoice_id']])
            : 0;
        if ($emrId <= 0) {
            $emrId = (int)Database::fetchValue("SELECT ma_benh_an_id FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id=? ORDER BY ma_benh_an_id DESC LIMIT 1", [$pid], 1);
        }
        $existing = Database::fetchOne("SELECT * FROM don_thuoc_dien_tu WHERE ma_benh_an_id=? LIMIT 1", [$emrId]);
        if ($existing) {
            $dbSt = ($data['status'] ?? 'pending') === 'waiting_payment' ? 'CHO_THANH_TOAN' : 'CHO_CAP_PHAT';
            Database::execute("UPDATE don_thuoc_dien_tu SET trang_thai_cap_phat=? WHERE ma_don_thuoc_id=?", [$dbSt, $existing['ma_don_thuoc_id']]);
            return self::find($existing['ma_dinh_danh_don_thuoc']) ?? ['id' => $existing['ma_dinh_danh_don_thuoc']];
        }
        $code = 'PRES-' . date('Ymd') . '-' . $emrId;
        $dbSt = ($data['status'] ?? 'pending') === 'waiting_payment' ? 'CHO_THANH_TOAN' : 'CHO_CAP_PHAT';
        $presId = Database::insert(
            "INSERT INTO don_thuoc_dien_tu (ma_dinh_danh_don_thuoc, ma_benh_an_id, tong_tien_thuoc_trong_don, trang_thai_cap_phat, thoi_diem_ke_don) VALUES (?, ?, 0, ?, ?)",
            [$code, $emrId, $dbSt, date('Y-m-d H:i:s')]
        );
        $tot = 0.0;
        foreach ($data['items'] as $it) {
            $med = !empty($it['med_id']) ? MedicationModel::find((int)$it['med_id']) : MedicationModel::findByNameContains($it['name'] ?? '');
            if (!$med) continue;
            $qty = max(1, (int)($it['qty'] ?? 1));
            $line = $med['price_sell'] * $qty;
            $tot += $line;
            Database::insert(
                "INSERT INTO chi_tiet_don_thuoc (ma_don_thuoc_id, ma_thuoc_id, ma_lo_kho_id, so_luong_cap_phat, don_gia_tai_thoi_diem_ke, lieu_uong_mot_lan_tinh_ml, tan_suat_uong_trong_ngay, so_ngay_uong_thuoc, duoc_chon_mua, thanh_tien_dong_thuoc)
                 VALUES (?, ?, ?, ?, ?, ?, 'Theo đơn BS', 5, 1, ?)",
                [$presId, $med['id'], $med['lots'][0]['id'] ?? null, $qty, $med['price_sell'], $it['dose_guide'] ?? 'Theo hướng dẫn', $line]
            );
        }
        Database::execute("UPDATE don_thuoc_dien_tu SET tong_tien_thuoc_trong_don=? WHERE ma_don_thuoc_id=?", [$tot, $presId]);
        return self::find($code) ?? ['id' => $code];
    }
}
