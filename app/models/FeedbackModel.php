<?php
/**
 * FeedbackModel - Đánh giá & Góp ý của phụ huynh (SQL PDO).
 */
class FeedbackModel
{
    public static function all(): array
    {
        return ClinicService::getFeedbacks();
    }

    public static function publicReviews(): array
    {
        return array_values(array_filter(self::all(), fn($f) => ($f['status'] ?? '') === 'approved'));
    }

    public static function byDoctor($doctor): array
    {
        return array_values(array_filter(self::all(), fn($f) => ClinicService::isSameDoctor($f['doctor'] ?? '', (string)$doctor)));
    }

    public static function create(array $data): array
    {
        $rating = (int)($data['rating'] ?? 0);
        $comment = trim((string)($data['comment'] ?? ''));
        if ($rating < 1 || $rating > 5) {
            return ['error' => 'Vui lòng chọn số sao đánh giá (1-5).'];
        }
        if ($comment === '') {
            return ['error' => 'Vui lòng nhập nội dung góp ý.'];
        }
        $so_dien_thoai = trim((string)($data['phone'] ?? getActiveCustomerPhone()));
        $ma_nguoi_dung = getActiveCustomerId();
        if ($ma_nguoi_dung <= 0 && $so_dien_thoai !== '') {
            $ma_nguoi_dung = (int)Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? LIMIT 1", [$so_dien_thoai], 0);
        }
        if ($ma_nguoi_dung <= 0) {
            $ma_nguoi_dung = (int)Database::fetchValue("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE ma_vai_tro_id = 5 ORDER BY ma_nguoi_dung_id ASC LIMIT 1", [], 8);
        }
        $userId = $ma_nguoi_dung;
        $docName = trim((string)($data['doctor'] ?? ''));
        $docId = null;
        if ($docName !== '' && stripos($docName, 'Dịch vụ') === false) {
            $prof = ClinicService::resolveDoctorProfile($docName);
            $docId = $prof['id'] ?? null;
        }
        $criteria = json_encode(['bac_si' => $rating, 'tiep_don' => $rating, 'cho_kham' => $rating, 'co_so' => $rating]);
        $newId = Database::insert(
            "INSERT INTO danh_gia_va_phan_hoi (ma_phu_huynh_nguoi_dung_id, ma_bac_si_id, loai_phan_hoi, so_sao_danh_gia, tieu_chi_danh_gia, noi_dung_nhan_xet, trang_thai_kiem_duyet, thoi_diem_gui_phan_hoi)
             VALUES (?, ?, 'DANH_GIA_SAO_CONG_KHAI', ?, ?, ?, 'CHO_DUYET', ?)",
            [$userId, $docId, $rating, $criteria, $comment, date('Y-m-d H:i:s')]
        );
        return [
            'id' => $newId,
            'patient' => $data['patient'] ?? 'Phụ huynh',
            'doctor' => $docName ?: 'Dịch vụ phòng khám',
            'rating' => $rating,
            'comment' => $comment,
            'status' => 'pending',
            'date' => date('d/m/Y'),
        ];
    }

    public static function averageRating(): float
    {
        $rows = self::publicReviews();
        if (empty($rows)) {
            $rows = self::all();
        }
        if (empty($rows)) {
            return 4.9;
        }
        return round(array_sum(array_column($rows, 'rating')) / count($rows), 1);
    }
}
