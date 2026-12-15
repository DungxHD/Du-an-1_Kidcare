<?php
/**
 * InvoiceModel - Hóa đơn viện phí bóc tách 3 nguồn & Duyệt hủy/hoàn trên SQL PDO.
 */
class InvoiceModel
{
    private static function mapDbStatus(string $dbSt): array
    {
        return match ($dbSt) {
            'DA_THANH_TOAN' => ['status' => 'paid', 'text' => 'Đã thanh toán'],
            'CHO_DUYET_HUY' => ['status' => 'cancel_pending', 'text' => 'Chờ Admin duyệt hủy'],
            'DA_HUY' => ['status' => 'cancelled', 'text' => 'Đã hủy hóa đơn'],
            'DA_HOAN_TIEN' => ['status' => 'refunded', 'text' => 'Đã hoàn tiền'],
            default => ['status' => 'pending', 'text' => 'Chờ thanh toán tại quầy'],
        };
    }

    private static function formatRow(array $r): array
    {
        $meta = json_decode((string)($r['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $emrId = (int)$r['ma_benh_an_id'];
        $dbSt = (string)($r['trang_thai_thanh_toan'] ?? 'CHO_THANH_TOAN');
        $mapped = self::mapDbStatus($dbSt);
        $payLabel = match ($r['hinh_thuc_thanh_toan'] ?? 'VIETQR_CHUYEN_KHOAN') {
            'TIEN_MAT_TAI_QUAY' => 'Tiền mặt',
            'THE_NGAN_HANG' => 'Thẻ ngân hàng',
            default => 'VietQR (Chuyển khoản)',
        };
        if ($mapped['status'] === 'pending') {
            $payLabel = 'Chờ phụ huynh chọn hình thức';
        } elseif ($mapped['status'] === 'paid') {
            $mapped['text'] = 'Đã thanh toán ' . ($payLabel === 'Tiền mặt' ? 'tiền mặt' : 'VietQR');
        }

        // Tải danh sách dịch vụ (bỏ vật tư tiêu hao — không tính tiền và không hiển thị trên hóa đơn)
        $services = array_values(array_filter(
            (array)($meta['services'] ?? []),
            static fn($s) => stripos((string)($s['result'] ?? ''), 'Vật tư') === false
        ));
        if (empty($services)) {
            foreach (Database::fetchAll("SELECT c.*, d.ten_dich_vu_ky_thuat FROM chi_dinh_dich_vu c JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id=c.ma_dich_vu_id WHERE c.ma_benh_an_id=?", [$emrId]) as $sr) {
                $services[] = [
                    'name' => $sr['ten_dich_vu_ky_thuat'],
                    'price' => (float)$sr['thanh_tien_dich_vu'],
                    'result' => $sr['ket_qua_xet_nghiem_test'] ?: 'Đã thực hiện',
                ];
            }
        }

        $medications = $meta['medications'] ?? [];
        if (empty($medications)) {
            $medRows = Database::fetchAll(
                "SELECT c.*, t.ten_biet_duoc_thuong_mai, t.don_vi_tinh, t.gia_ban_le_niem_yet FROM chi_tiet_don_thuoc c JOIN don_thuoc_dien_tu d ON d.ma_don_thuoc_id=c.ma_don_thuoc_id JOIN danh_muc_thuoc t ON t.ma_thuoc_id=c.ma_thuoc_id WHERE d.ma_benh_an_id=?",
                [$emrId]
            );
            foreach ($medRows as $mr) {
                $qty = max(1, (int)$mr['so_luong_cap_phat']);
                $rawLine = (float)$mr['thanh_tien_dong_thuoc'];
                $catalogUnit = (float)($mr['don_gia_tai_thoi_diem_ke'] ?? ($mr['gia_ban_le_niem_yet'] ?? 0));
                $linePrice = $rawLine > 0 ? $rawLine : ($catalogUnit * $qty);
                $unitPrice = $rawLine > 0 ? round($rawLine / $qty) : $catalogUnit;
                $medications[] = [
                    'med_id' => (int)$mr['ma_thuoc_id'],
                    'name' => $mr['ten_biet_duoc_thuong_mai'],
                    'qty' => $qty,
                    'unit' => $mr['don_vi_tinh'],
                    'unit_price' => $unitPrice,
                    'price' => $linePrice,
                    'usage' => (string)($mr['lieu_uong_mot_lan_tinh_ml'] ?? ''),
                    'note' => (string)($mr['tan_suat_uong_trong_ngay'] ?? ''),
                    'selected' => !empty($mr['duoc_chon_mua']),
                ];
            }
        } else {
            $medications = array_map(static function ($m) {
                $qty = max(1, (int)($m['qty'] ?? 1));
                $linePrice = (float)($m['price'] ?? 0);
                $unitPrice = isset($m['unit_price']) && (float)$m['unit_price'] > 0
                    ? (float)$m['unit_price']
                    : ($linePrice > 0 ? round($linePrice / $qty) : 0.0);
                return [
                    'med_id' => (int)($m['med_id'] ?? 0),
                    'name' => (string)($m['name'] ?? 'Thuốc'),
                    'qty' => $qty,
                    'unit' => (string)($m['unit'] ?? 'Gói'),
                    'unit_price' => $unitPrice,
                    'price' => $linePrice > 0 ? $linePrice : ($unitPrice * $qty),
                    'usage' => (string)($m['usage'] ?? ''),
                    'note' => (string)($m['note'] ?? ''),
                    'selected' => array_key_exists('selected', $m) ? !empty($m['selected']) : true,
                ];
            }, $medications);
        }

        $refundAmt = (float)($r['tien_hoan_tra'] ?? 0);
        $refundStatus = ($dbSt === 'CHO_DUYET_HOAN') ? 'refund_pending' : ($meta['refund_status'] ?? ($refundAmt > 0 ? 'approved' : ''));
        if ($dbSt === 'CHO_DUYET_HOAN') {
            $mapped['status'] = 'paid';
            $mapped['text'] = 'Đã thanh toán (Chờ duyệt hoàn)';
        }

        return [
            'db_id' => (int)$r['ma_hoa_don_id'],
            'id' => $r['ma_dinh_danh_hoa_don'],
            'emr_id' => $emrId,
            'source_exam_pid' => (int)$r['ma_benh_nhi_id'],
            'patient' => $r['ho_va_ten_cua_be'],
            'phone' => $r['so_dien_thoai_tra_cuu'],
            'doctor' => $r['doctor_name'] ?? 'Bác sĩ Nhi khoa',
            'date' => ClinicService::formatVnDateTime($r['thoi_diem_xac_nhan_thu_tien'] ?: $r['thoi_diem_kham']),
            'created_at_iso' => substr((string)($r['thoi_diem_xac_nhan_thu_tien'] ?: $r['thoi_diem_kham']), 0, 10),
            'exam_fee' => (float)$r['tien_kham_bac_si'],
            'services' => $services,
            'service_only_fee' => (float)$r['tien_dich_vu_ky_thuat'],
            'supply_fee' => 0.0,
            'service_fee' => (float)$r['tien_dich_vu_ky_thuat'],
            'medications' => $medications,
            'visit_group' => trim((string)($r['ma_nhom_kham'] ?? '')),
            'per_doctor' => (array)($meta['per_doctor'] ?? []),
            'med_choice' => $meta['med_choice'] ?? (!empty($medications) ? self::deriveMedChoice($medications) : 'none'),
            'med_fee' => (float)$r['tien_thuoc_phong_kham'],
            'total' => $mapped['status'] === 'pending'
                ? ((float)$r['tien_kham_bac_si'] + (float)$r['tien_dich_vu_ky_thuat'] + (float)$r['tien_thuoc_phong_kham'])
                : (float)$r['tong_tien_phai_thanh_toan'],
            'refund_amount' => $refundAmt,
            'refund_status' => $refundStatus,
            'refund_status_text' => $meta['refund_status_text'] ?? '',
            'payment_method' => $payLabel,
            'status' => $mapped['status'],
            'status_text' => $mapped['text'],
            'cancel_reason' => $r['ly_do_huy_hoan'] ?? '',
            'paid_at' => $r['thoi_diem_xac_nhan_thu_tien'] ? ClinicService::formatVnDateTime($r['thoi_diem_xac_nhan_thu_tien']) : '',
            'edit_history' => $meta['edit_history'] ?? [],
        ];
    }

    public static function all(array $filters = []): array
    {
        $rows = Database::fetchAll(
            "SELECT h.*, e.ma_benh_nhi_id, e.thoi_diem_kham, b.ho_va_ten_cua_be, b.so_dien_thoai_tra_cuu, u.ho_va_ten AS doctor_name
             FROM hoa_don_vien_phi h
             JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = h.ma_benh_an_id
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             ORDER BY h.ma_hoa_don_id DESC"
        );
        $list = array_map([self::class, 'formatRow'], $rows);
        if (isset($filters['phone'])) {
            $list = array_values(array_filter($list, fn($r) => $r['phone'] === $filters['phone']));
        }
        if (isset($filters['status'])) {
            $list = array_values(array_filter($list, fn($r) => $r['status'] === $filters['status']));
        }
        return $list;
    }

    public static function find($id): ?array
    {
        $raw = trim((string)$id);
        foreach (self::all() as $inv) {
            if ($inv['id'] === $raw || (string)$inv['db_id'] === $raw) {
                return $inv;
            }
        }
        return null;
    }

    public static function byPhone($phone): array
    {
        return self::all(['phone' => trim((string)$phone)]);
    }

    public static function create(array $data): array
    {
        if (empty($data['patient']) || empty($data['phone'])) {
            return ['error' => 'Vui lòng chọn bệnh nhi để tạo hóa đơn.'];
        }
        $pid = (int)($data['source_exam_pid'] ?? 0);
        if ($pid <= 0) {
            foreach (PatientModel::searchByPhone($data['phone']) as $c) {
                if (mb_strtolower(trim($c['name']), 'UTF-8') === mb_strtolower(trim($data['patient']), 'UTF-8')) {
                    $pid = (int)$c['id'];
                    break;
                }
            }
        }
        if ($pid <= 0) {
            $newPat = PatientModel::create(['name' => $data['patient'], 'dob' => date('Y-m-d', strtotime('-2 years')), 'guardian_phone' => $data['phone']]);
            $pid = (int)($newPat['id'] ?? 1);
        }
        $emrId = !empty($data['emr_id']) ? (int)$data['emr_id'] : 0;
        if ($emrId > 0) {
            $existsEmr = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
            if ($existsEmr <= 0) {
                $emrId = 0;
            }
        }
        $visitGroupCode = trim((string)($data['visit_group'] ?? ''));
        if ($emrId <= 0 && $visitGroupCode !== '') {
            $emrId = (int)Database::fetchValue(
                "SELECT ma_benh_an_id FROM benh_an_dien_tu_emr WHERE ma_nhom_kham = ? AND trang_thai_ca != 'DA_HUY' ORDER BY ma_benh_an_id DESC LIMIT 1",
                [$visitGroupCode]
            );
        }
        if ($emrId <= 0) {
            $emrId = (int)Database::fetchValue(
                "SELECT ma_benh_an_id FROM benh_an_dien_tu_emr WHERE ma_benh_nhi_id = ? AND DATE(thoi_diem_kham) = ? AND trang_thai_ca != 'DA_HUY' ORDER BY ma_benh_an_id DESC LIMIT 1",
                [$pid, date('Y-m-d')]
            );
        }
        if ($emrId <= 0) {
            $case = ClinicService::ensureClinicalCaseForVisit([
                'patient_id' => $pid,
                'patient_name' => $data['patient'],
                'phone' => $data['phone'],
                'doctor' => $data['doctor'] ?? '',
            ]);
            $emrId = (int)($case['emr_id'] ?? 0);
        }

        $settings = ClinicService::getSettings();
        $examFee = isset($data['exam_fee']) ? (float)$data['exam_fee'] : (float)($settings['exam_fee'] ?? 200000);
        $services = array_values(array_filter(
            (array)($data['services'] ?? []),
            static fn($s) => stripos((string)($s['result'] ?? ''), 'Vật tư') === false
        ));
        $serviceFee = 0.0;
        $supplyFee = 0.0;
        foreach ($services as $s) {
            $serviceFee += (float)($s['price'] ?? 0);
        }
        $meds = self::normalizeMedications($data['medications'] ?? []);
        $medFee = !empty($meds) ? self::sumSelected($meds) : (float)($data['med_fee'] ?? 0);
        $total = $examFee + $serviceFee + $medFee;
        $code = 'INV-' . date('Ymd') . '-' . sprintf('%03d', ((int)Database::fetchValue("SELECT COUNT(*) FROM hoa_don_vien_phi")) + 1);
        while (Database::fetchValue("SELECT COUNT(*) FROM hoa_don_vien_phi WHERE ma_dinh_danh_hoa_don=?", [$code]) > 0) {
            $code = 'INV-' . date('Ymd') . '-' . rand(100, 999);
        }
        $meta = [
            'services' => $services,
            'medications' => $meds,
            'med_choice' => $data['med_choice'] ?? self::deriveMedChoice($meds),
        ];
        if (!empty($data['per_doctor'])) {
            $meta['per_doctor'] = $data['per_doctor'];
        }
        $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE);

        Database::insert(
            "INSERT INTO hoa_don_vien_phi (ma_dinh_danh_hoa_don, ma_benh_an_id, ma_nhom_kham, tien_kham_bac_si, tien_dich_vu_ky_thuat, tien_vat_tu_tieu_hao, tien_thuoc_phong_kham, tong_tien_phai_thanh_toan, trang_thai_thanh_toan, chi_tiet_hoa_don)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'CHO_THANH_TOAN', ?)",
            [$code, $emrId, trim((string)($data['visit_group'] ?? '')) ?: null, $examFee, $serviceFee, $supplyFee, $medFee, $total, $metaJson]
        );
        return self::find($code) ?? ['id' => $code, 'total' => $total];
    }

    /** Hóa đơn gộp của một nhóm khám nhiều bác sĩ. */
    public static function findByVisitGroup(string $groupCode): ?array
    {
        $groupCode = trim($groupCode);
        if ($groupCode === '') {
            return null;
        }
        $code = Database::fetchValue(
            "SELECT ma_dinh_danh_hoa_don FROM hoa_don_vien_phi WHERE ma_nhom_kham = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
            [$groupCode]
        );
        return $code ? self::find($code) : null;
    }

    private static function normalizeMedications(array $medications): array
    {
        $out = [];
        foreach ($medications as $m) {
            if (!is_array($m) || empty($m['name'])) continue;
            $out[] = [
                'med_id' => (int)($m['med_id'] ?? 0),
                'name' => $m['name'],
                'qty' => max(1, (int)($m['qty'] ?? 1)),
                'unit' => (string)($m['unit'] ?? 'Gói'),
                'price' => (float)($m['price'] ?? 0),
                'usage' => (string)($m['usage'] ?? ($m['dose_guide'] ?? '')),
                'note' => (string)($m['note'] ?? ''),
                'selected' => !isset($m['selected']) || filter_var($m['selected'], FILTER_VALIDATE_BOOLEAN),
            ];
        }
        return $out;
    }

    private static function sumSelected(array $meds): float
    {
        return array_sum(array_map(fn($m) => !empty($m['selected']) ? (float)$m['price'] : 0, $meds));
    }

    private static function deriveMedChoice(array $meds): string
    {
        if (empty($meds)) return 'none';
        $sel = count(array_filter($meds, fn($m) => !empty($m['selected'])));
        return $sel === 0 ? 'none' : ($sel === count($meds) ? 'full' : 'partial');
    }

    private static function validateSelectedMedicationsStock(array $meds): ?string
    {
        foreach ($meds as $m) {
            if (!empty($m['selected']) === false) {
                continue;
            }
            $medId = (int)($m['med_id'] ?? 0);
            $name = trim((string)($m['name'] ?? ''));
            $med = $medId > 0 ? MedicationModel::find($medId) : ($name !== '' ? MedicationModel::findByNameContains($name) : null);
            if (!$med) {
                continue;
            }
            $stock = (int)($med['stock'] ?? 0);
            $qty = max(1, (int)($m['qty'] ?? 1));
            if ($stock <= 0) {
                return 'Thuốc đã hết: "' . $med['name'] . '" hiện còn 0 trong kho, không thể chọn.';
            }
            if ($stock < $qty) {
                return 'Thuốc "' . $med['name'] . '" không đủ tồn kho (tồn còn hạn: ' . $stock . ' ' . ($med['unit'] ?? '') . ', đang chọn: ' . $qty . ').';
            }
        }
        return null;
    }

    public static function setMedications($id, array $medications): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if (in_array($inv['status'], ['paid', 'cancelled', 'cancel_pending', 'refunded'], true)) {
            return ['error' => 'Hóa đơn đã khóa/thanh toán, không thể sửa thuốc.'];
        }
        $meds = self::normalizeMedications($medications);
        if ($stockErr = self::validateSelectedMedicationsStock($meds)) {
            return ['error' => $stockErr];
        }
        $medFee = self::sumSelected($meds);
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $meta['medications'] = $meds;
        $meta['med_choice'] = self::deriveMedChoice($meds);
        $total = $inv['exam_fee'] + $inv['service_fee'] + $medFee;
        Database::execute(
            "UPDATE hoa_don_vien_phi SET tien_thuoc_phong_kham=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$medFee, $total, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        DispensingModel::syncSelectedByInvoice($inv['id'], $meds);
        return self::find($inv['id']) ?? $inv;
    }

    public static function syncFromExamination($id, array $data): array
    {
        $inv = self::find($id);
        if (!$inv || $inv['status'] !== 'pending') {
            return ['error' => 'Hóa đơn không ở trạng thái chờ thanh toán để đồng bộ từ bác sĩ.'];
        }
        $examFee = isset($data['exam_fee']) ? (float)$data['exam_fee'] : $inv['exam_fee'];
        $services = array_values(array_filter(
            (array)($data['services'] ?? []),
            static fn($s) => stripos((string)($s['result'] ?? ''), 'Vật tư') === false
        ));
        $serviceFee = 0.0;
        $supplyFee = 0.0;
        foreach ($services as $s) {
            $serviceFee += (float)($s['price'] ?? 0);
        }
        $meds = self::normalizeMedications($data['medications'] ?? []);
        $medFee = !empty($meds) ? self::sumSelected($meds) : (float)($data['med_fee'] ?? 0);
        $total = $examFee + $serviceFee + $medFee;

        $meta = [
            'services' => $services,
            'medications' => $meds,
            'med_choice' => $data['med_choice'] ?? self::deriveMedChoice($meds),
        ];
        $perDoctor = (array)($data['per_doctor'] ?? $inv['per_doctor'] ?? []);
        if (!empty($perDoctor)) {
            $meta['per_doctor'] = $perDoctor;
        }
        $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE);

        // Gắn/sửa mã nhóm khám nếu hóa đơn này chưa thuộc nhóm (vd: hóa đơn được tạo rời rạc trước khi
        // đủ bác sĩ hoàn tất ca khám), để lần đồng bộ kế tiếp tìm đúng hóa đơn gộp của cả nhóm.
        $visitGroup = trim((string)($data['visit_group'] ?? ''));
        $sql = "UPDATE hoa_don_vien_phi SET tien_kham_bac_si=?, tien_dich_vu_ky_thuat=?, tien_vat_tu_tieu_hao=?, tien_thuoc_phong_kham=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=?";
        $params = [$examFee, $serviceFee, $supplyFee, $medFee, $total, $metaJson];
        if ($visitGroup !== '') {
            $sql .= ", ma_nhom_kham=?";
            $params[] = $visitGroup;
        }
        $sql .= " WHERE ma_hoa_don_id=?";
        $params[] = $inv['db_id'];
        Database::execute($sql, $params);
        return self::find($inv['id']) ?? $inv;
    }

    public static function updatePaidMedications($id, array $medications, string $reason = ''): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if ($inv['status'] !== 'paid') return ['error' => 'Chỉ điều chỉnh được hóa đơn đã thanh toán.'];
        if ($inv['refund_status'] === 'refund_pending') return ['error' => 'Hóa đơn đang chờ duyệt hoàn tiền.'];
        if (DispensingModel::hasDispensedByInvoice($inv['id'])) {
            return ['error' => 'Đơn thuốc đã được Quầy Dược cấp phát (ĐÃ CẤP PHÁT), đã khóa cứng không thể sửa thuốc trên hóa đơn.'];
        }

        $meds = self::normalizeMedications($medications);
        if ($stockErr = self::validateSelectedMedicationsStock($meds)) {
            return ['error' => $stockErr];
        }
        $medFee = self::sumSelected($meds);
        // Lưu ý: $inv['service_fee'] đã bằng service_only_fee + supply_fee (tránh cộng trùng supply_fee)
        $newTotal = $inv['exam_fee'] + $inv['service_fee'] + $medFee;
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $meta['medications'] = $meds;
        $meta['med_choice'] = self::deriveMedChoice($meds);
        $meta['edit_history'][] = [
            'edited_at' => date('d/m/Y H:i'),
            'old_total' => $inv['total'],
            'new_total' => $newTotal,
            'diff' => $newTotal - $inv['total'],
            'reason' => $reason ?: 'Điều chỉnh / đổi trả thuốc tại quầy',
        ];
        Database::execute(
            "UPDATE hoa_don_vien_phi SET tien_thuoc_phong_kham=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$medFee, $newTotal, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        DispensingModel::syncSelectedByInvoice($inv['id'], $meds);
        if ($medFee <= 0) DispensingModel::cancelByInvoice($inv['id']);
        else DispensingModel::activateByInvoice($inv['id']);

        NotificationModel::create([
            'title' => 'Điều chỉnh hóa đơn ' . $inv['id'],
            'content' => 'Hóa đơn của bé ' . $inv['patient'] . ' cập nhật thành ' . formatMoney($newTotal) . '.',
            'channel' => 'Website',
            'phone' => $inv['phone'],
        ]);
        WorkflowStore::bumpSyncTick('invoice_updated');
        return self::find($inv['id']) ?? $inv;
    }

    public static function addService($id, array $service): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if (in_array($inv['status'], ['paid', 'cancelled', 'cancel_pending', 'refunded'], true)) {
            return ['error' => 'Hóa đơn đã khóa, không thể thêm dịch vụ.'];
        }
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $services = $inv['services'];
        $services[] = ['name' => $service['name'], 'price' => (float)$service['price'], 'result' => $service['result'] ?? 'Đã thực hiện'];
        $meta['services'] = $services;
        $srvFee = $inv['service_only_fee'] + (float)$service['price'];
        $total = $inv['exam_fee'] + $srvFee + $inv['med_fee'];
        Database::execute(
            "UPDATE hoa_don_vien_phi SET tien_dich_vu_ky_thuat=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$srvFee, $total, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        return self::find($inv['id']) ?? $inv;
    }

    public static function setMedChoice($id, string $choice, float $fee): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if (in_array($inv['status'], ['paid', 'cancelled', 'cancel_pending', 'refunded'], true)) {
            return ['error' => 'Hóa đơn đã khóa, không thể cập nhật.'];
        }
        $medFee = ($choice === 'none') ? 0.0 : $fee;
        if ($choice === 'none') {
            DispensingModel::cancelByInvoice($inv['id']);
        }
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $meta['med_choice'] = $choice;
        $total = $inv['exam_fee'] + $inv['service_fee'] + $medFee;
        Database::execute(
            "UPDATE hoa_don_vien_phi SET tien_thuoc_phong_kham=?, tong_tien_phai_thanh_toan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$medFee, $total, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        return self::find($inv['id']) ?? $inv;
    }

    /**
     * Tác dụng: Xác nhận thanh toán hóa đơn tại quầy thu ngân (Tiền mặt / VietQR / Thẻ) và kích hoạt đơn thuốc FEFO.
     * Logic chạy:
     *   1. Kiểm tra hóa đơn tồn tại và đang ở trạng thái chờ thanh toán (chặn đã thanh toán, chờ hủy, đã hủy, đã hoàn tiền).
     *   2. Quy đổi phương thức thanh toán sang mã chuẩn DB và ghi nhận thu ngân, thời điểm thu tiền.
     *   3. Đồng bộ danh sách thuốc chọn mua sang Quầy Dược, kích hoạt trạng thái CHO_CAP_PHAT và sinh lịch tái khám (nếu có).
     *   4. Gửi thông báo cho phụ huynh và tăng sync tick.
     * Các biến chính:
     *   - $id: Mã hóa đơn (VD: INV-...) hoặc ID số nguyên.
     *   - $method: Phương thức thanh toán gửi từ quầy (cash / vietqr / card).
     *   - $hoa_don: Thông tin hóa đơn tìm được.
     *   - $phuong_thuc_db: Mã phương thức lưu CSDL.
     *   - $ma_thu_ngan: ID nhân viên thu ngân thực hiện.
     */
    public static function pay($id, $method): array
    {
        $hoa_don = self::find($id);
        if (!$hoa_don) return ['error' => 'Không tìm thấy hóa đơn.'];
        if ($hoa_don['status'] === 'paid') return ['error' => 'Hóa đơn này đã được thanh toán trước đó.'];
        if (in_array($hoa_don['status'], ['cancel_pending', 'cancelled', 'refunded'], true)) {
            return ['error' => 'Hóa đơn đang chờ hủy, đã hủy hoặc đã hoàn tiền nên không thể thanh toán.'];
        }
        if (empty($method)) return ['error' => 'Vui lòng chọn hình thức thanh toán.'];

        $phuong_thuc_chuan = mb_strtolower(trim((string)$method), 'UTF-8');
        if (in_array($phuong_thuc_chuan, ['cash', 'tien_mat', 'tien_mat_tai_quay', 'tiền mặt', 'tien mat'], true)) {
            $phuong_thuc_db = 'TIEN_MAT_TAI_QUAY';
        } elseif (in_array($phuong_thuc_chuan, ['card', 'the', 'thẻ', 'thẻ ngân hàng', 'the_ngan_hang', 'pos'], true)) {
            $phuong_thuc_db = 'THE_NGAN_HANG';
        } else {
            $phuong_thuc_db = 'VIETQR_CHUYEN_KHOAN';
        }
        $nhan_su = ClinicService::getCurrentStaff();
        $ma_thu_ngan = ($nhan_su && $nhan_su['role'] !== 'customer') ? $nhan_su['id'] : null;

        $startedTx = Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE hoa_don_vien_phi SET trang_thai_thanh_toan='DA_THANH_TOAN', hinh_thuc_thanh_toan=?, ma_thu_ngan_nguoi_dung_id=?, thoi_diem_xac_nhan_thu_tien=? WHERE ma_hoa_don_id=?",
                [$phuong_thuc_db, $ma_thu_ngan, date('Y-m-d H:i:s'), $hoa_don['db_id']]
            );
            $dispRes = DispensingModel::dispenseByInvoice($hoa_don['id'], (array)($hoa_don['medications'] ?? []), $nhan_su);
            if (!empty($dispRes['error'])) {
                throw new RuntimeException((string)$dispRes['error']);
            }
            ClinicService::materializeFollowUpAppointmentsForInvoice((int)$hoa_don['db_id']);
            if ($startedTx) {
                Database::commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && Database::inTransaction()) {
                Database::rollBack();
            }
            return ['error' => $e->getMessage()];
        }

        NotificationModel::create([
            'title' => 'Thanh toán hóa đơn ' . $hoa_don['id'] . ' thành công',
            'content' => 'Đã ghi nhận thanh toán ' . formatMoney($hoa_don['total']) . ' cho bé ' . $hoa_don['patient'] . '.',
            'channel' => 'Website',
            'phone' => $hoa_don['phone'],
        ]);
        WorkflowStore::bumpSyncTick('invoice_paid');
        return self::find($hoa_don['id']) ?? $hoa_don;
    }

    public static function totalPendingAmount(): float
    {
        return array_sum(array_column(self::all(['status' => 'pending']), 'total'));
    }

    public static function cancel($id, ?string $reason = null): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if (in_array($inv['status'], ['paid', 'refunded'], true)) {
            return ['error' => 'Hóa đơn đã thanh toán, không thể hủy. Vui lòng yêu cầu hoàn tiền.'];
        }
        if ($inv['status'] === 'cancel_pending') {
            return ['error' => 'Hóa đơn này đã có yêu cầu hủy đang chờ Admin duyệt.'];
        }
        if ($inv['status'] === 'cancelled') {
            return ['error' => 'Hóa đơn này đã bị hủy trước đó.'];
        }
        if (DispensingModel::hasDispensedByInvoice($inv['id'])) {
            return ['error' => 'Đơn thuốc đã cấp phát, không thể hủy hóa đơn.'];
        }
        $staff = ClinicService::getCurrentStaff();
        $reasonText = $reason ?: 'Thu ngân đề nghị hủy hóa đơn';
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $meta['cancel_request'] = [
            'requested_by' => $staff['full_name'] ?? 'Thu ngân',
            'reason' => $reasonText,
            'requested_at' => date('H:i d/m/Y'),
            'status' => 'pending',
        ];
        Database::execute(
            "UPDATE hoa_don_vien_phi SET trang_thai_thanh_toan='CHO_DUYET_HUY', ly_do_huy_hoan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$reasonText, json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        WorkflowStore::bumpSyncTick('invoice_cancel_requested');
        return self::find($inv['id']) ?? $inv;
    }

    public static function requestRefund($id, $amount, $method, ?string $reason = null, ?string $requestedBy = null): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if ($inv['status'] !== 'paid') return ['error' => 'Chỉ yêu cầu hoàn tiền cho hóa đơn đã thanh toán.'];
        if ($inv['refund_status'] === 'refund_pending') return ['error' => 'Hóa đơn đang chờ duyệt hoàn tiền.'];

        $medMax = (float)($inv['med_fee'] ?? 0);
        if ($medMax <= 0) {
            return ['error' => 'Hóa đơn này không có tiền thuốc. Quy định chỉ cho phép hoàn tiền thuốc, không hoàn phí khám/dịch vụ.'];
        }
        $remain = max(0.0, $medMax - (float)$inv['refund_amount']);
        $amt = (float)$amount;
        if ($remain <= 0) {
            return ['error' => 'Tiền thuốc của hóa đơn này đã được hoàn hết trước đó.'];
        }
        if ($amt <= 0 || $amt > $remain) {
            return ['error' => 'Số tiền hoàn trả không hợp lệ (chỉ hoàn tiền thuốc, tối đa ' . formatMoney($remain) . ').'];
        }
        $staff = ClinicService::getCurrentStaff();
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $methodKey = ($method === 'bank') ? 'bank' : 'cash';
        $meta['refund_status'] = 'refund_pending';
        $meta['refund_status_text'] = 'Chờ Admin duyệt hoàn ' . formatMoney($amt);
        $meta['refund_request'] = [
            'refund_amount' => $amt,
            'refund_method_key' => $methodKey,
            'refund_method' => $methodKey === 'bank' ? 'Chuyển khoản' : 'Tiền mặt',
            'requested_by' => $requestedBy ?: ($staff['full_name'] ?? 'Thu ngân'),
            'reason' => trim((string)$reason) ?: 'Thu ngân đề nghị hoàn tiền',
            'requested_at' => date('H:i d/m/Y'),
            'status' => 'pending',
        ];
        Database::execute(
            "UPDATE hoa_don_vien_phi SET trang_thai_thanh_toan='CHO_DUYET_HOAN', ly_do_huy_hoan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$meta['refund_request']['reason'], json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        WorkflowStore::bumpSyncTick('invoice_refund_requested');
        return self::find($inv['id']) ?? $inv;
    }

    public static function refund($id, $amount, $method, ?string $reason = null): array
    {
        $inv = self::find($id);
        if (!$inv) return ['error' => 'Không tìm thấy hóa đơn.'];
        if ($inv['status'] !== 'paid') return ['error' => 'Chỉ hoàn tiền cho hóa đơn đã thanh toán.'];

        $medMax = (float)($inv['med_fee'] ?? 0);
        $amt = (float)$amount;
        $newTotalRefund = (float)$inv['refund_amount'] + $amt;
        if ($medMax <= 0 || $amt <= 0 || $newTotalRefund > $medMax) {
            return ['error' => 'Số tiền hoàn trả vượt quá tiền thuốc trong hóa đơn (chỉ hoàn tiền thuốc).'];
        }
        $isFullInvoice = $newTotalRefund >= (float)$inv['total'];
        $isFullMed = $newTotalRefund >= $medMax;
        $rawRow = Database::fetchOne("SELECT chi_tiet_hoa_don FROM hoa_don_vien_phi WHERE ma_hoa_don_id=?", [$inv['db_id']]);
        $meta = json_decode((string)($rawRow['chi_tiet_hoa_don'] ?? ''), true) ?: [];
        $meta['refund_status'] = 'approved';
        $meta['refund_status_text'] = $isFullMed ? 'Admin đã duyệt hoàn toàn bộ tiền thuốc' : 'Admin đã duyệt hoàn một phần tiền thuốc';

        Database::execute(
            "UPDATE hoa_don_vien_phi SET tien_hoan_tra=?, trang_thai_thanh_toan=?, ly_do_huy_hoan=?, chi_tiet_hoa_don=? WHERE ma_hoa_don_id=?",
            [$newTotalRefund, $isFullInvoice ? 'DA_HOAN_TIEN' : 'DA_THANH_TOAN', $reason ?: 'Hoàn tiền thuốc', json_encode($meta, JSON_UNESCAPED_UNICODE), $inv['db_id']]
        );
        WorkflowStore::bumpSyncTick('invoice_refunded');
        return self::find($inv['id']) ?? $inv;
    }
}
