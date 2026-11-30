<?php
/**
 * DoctorModel - Hồ sơ chuyên môn & trạng thái realtime của Bác sĩ (SQL PDO).
 */
class DoctorModel
{
    const STATUS_MAP = [
        'available' => ['db' => 'SAN_SANG', 'text' => 'Đang rảnh (Sẵn sàng khám)', 'class' => 'success'],
        'busy' => ['db' => 'DANG_KHAM', 'text' => 'Đang khám bệnh nhi', 'class' => 'warning'],
        'off' => ['db' => 'NGHI_CA', 'text' => 'Tạm nghỉ hôm nay', 'class' => 'danger'],
    ];

    private static function formatRow(array $r, int $reviewsCount = 0): array
    {
        $dbSt = $r['trang_thai_realtime'] ?? 'SAN_SANG';
        $isActiveUser = !empty($r['trang_thai_hoat_dong']);
        $appStatus = !$isActiveUser || $dbSt === 'NGHI_CA' ? 'off' : ($dbSt === 'DANG_KHAM' ? 'busy' : 'available');
        $meta = self::STATUS_MAP[$appStatus];
        return [
            'id' => (int)$r['ma_bac_si_id'],
            'staff_id' => (int)$r['ma_nguoi_dung_id'],
            'name' => $r['ho_va_ten'],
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
            'current_room' => $r['buong_kham_mac_dinh'] ?: 'PK101',
            'phone' => $r['so_dien_thoai'] ?? '',
            'email' => $r['email_lien_he'] ?? '',
            'work_days' => $r['lich_kham_tuan'] ?: 'Thứ 2 - Thứ 7 (08:00 - 17:30)',
            'price' => (float)($r['gia_kham_niem_yet'] ?? 200000),
            'bio' => $r['mo_ta_chuyen_khoa'] ?: ('Bác sĩ chuyên khoa ' . $r['ten_chuyen_khoa'] . ' tại KiddieCare.'),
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
        return array_map(fn($r) => self::formatRow($r, $revCounts[(int)$r['ma_bac_si_id']] ?? 0), $rows);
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
        return $row ? self::formatRow($row) : null;
    }

    public static function available(): array
    {
        return array_values(array_filter(self::all(), fn($d) => $d['status'] !== 'off'));
    }

    public static function setStatus($id, string $status): array
    {
        if (!isset(self::STATUS_MAP[$status])) {
            return ['error' => 'Trạng thái bác sĩ không hợp lệ.'];
        }
        $doc = self::find($id);
        if (!$doc) {
            return ['error' => 'Không tìm thấy bác sĩ.'];
        }
        $dbSt = self::STATUS_MAP[$status]['db'];
        Database::execute("UPDATE ho_so_bac_si SET trang_thai_realtime = ? WHERE ma_bac_si_id = ?", [$dbSt, (int)$id]);
        Database::execute("UPDATE nguoi_dung SET trang_thai_hoat_dong = ? WHERE ma_nguoi_dung_id = ?", [$status === 'off' ? 0 : 1, $doc['staff_id']]);
        return self::find($id) ?? ['error' => 'Lỗi cập nhật bác sĩ.'];
    }
}
