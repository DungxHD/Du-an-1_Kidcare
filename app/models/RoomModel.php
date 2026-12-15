<?php
/**
 * RoomModel - Quản lý Buồng khám & Điều phối phòng chức năng (SQL PDO).
 */
class RoomModel
{
    public static function all(): array
    {
        return ClinicService::getRooms();
    }

    public static function find($id): ?array
    {
        $needle = (string)$id;
        foreach (self::all() as $r) {
            if ((string)$r['id'] === $needle || strcasecmp($r['code'], $needle) === 0 || strcasecmp($r['name'], $needle) === 0) {
                return $r;
            }
        }
        return null;
    }

    public static function setStatus($id, string $status, ?string $statusLabel = null, ?string $currentPatient = null): array
    {
        $room = self::find($id);
        if (!$room) {
            return ['error' => 'Không tìm thấy phòng khám.'];
        }
        $dbSt = match ($status) {
            'busy' => 'DANG_KHAM',
            'paused', 'off' => 'TAM_NGHI',
            default => 'SAN_SANG',
        };
        if ($currentPatient !== null) {
            Database::execute("UPDATE buong_kham SET trang_thai_van_hanh=?, benh_nhi_hien_tai=? WHERE ma_buong_kham_id=?", [$dbSt, $currentPatient, $room['id']]);
        } else {
            Database::execute("UPDATE buong_kham SET trang_thai_van_hanh=? WHERE ma_buong_kham_id=?", [$dbSt, $room['id']]);
        }
        return self::find($room['id']) ?? ['error' => 'Lỗi cập nhật phòng khám.'];
    }

    /**
     * Tác dụng: Phân công bác sĩ phụ trách cho một buồng khám và đồng bộ buồng mặc định của bác sĩ đó.
     * Logic chạy:
     *   1. Kiểm tra buồng khám tồn tại và xác minh bác sĩ có thật trong danh sách bác sĩ hệ thống.
     *   2. Cập nhật tên bác sĩ (và chuyên khoa nếu truyền) trên bảng buong_kham.
     *   3. Cập nhật buong_kham_mac_dinh cho bác sĩ tương ứng trên bảng ho_so_bac_si.
     * Các biến chính:
     *   - $id: Mã ID hoặc mã ký hiệu buồng khám (VD: PK101).
     *   - $doctorName: Tên bác sĩ cần phân công.
     *   - $specialty: Tên chuyên khoa (tùy chọn).
     *   - $phong_kham: Thông tin buồng khám tìm được.
     *   - $ho_so_bac_si: Hồ sơ bác sĩ khớp từ bảng ho_so_bac_si.
     */
    public static function assignDoctor($id, string $doctorName, ?string $specialty = null): array
    {
        $phong_kham = self::find($id);
        if (!$phong_kham) {
            return ['error' => 'Không tìm thấy phòng khám.'];
        }
        $ho_so_bac_si = AppointmentModel::resolveDoctorProfile($doctorName);
        if (!$ho_so_bac_si) {
            return ['error' => 'Không tìm thấy bác sĩ phù hợp trong hệ thống.'];
        }
        $ten_bac_si_chuan = (string)$ho_so_bac_si['name'];
        if ($specialty !== null) {
            Database::execute("UPDATE buong_kham SET bac_si_phu_trach=?, chuyen_khoa_hien_tai=? WHERE ma_buong_kham_id=?", [$ten_bac_si_chuan, $specialty, $phong_kham['id']]);
        } else {
            Database::execute("UPDATE buong_kham SET bac_si_phu_trach=? WHERE ma_buong_kham_id=?", [$ten_bac_si_chuan, $phong_kham['id']]);
        }
        Database::execute("UPDATE ho_so_bac_si SET buong_kham_mac_dinh=? WHERE ma_bac_si_id=?", [$phong_kham['code'], (int)$ho_so_bac_si['id']]);
        return self::find($phong_kham['id']) ?? $phong_kham;
    }

    public static function setWaiting($id, int $count): array
    {
        return self::find($id) ?: ['error' => 'Không tìm thấy phòng khám.'];
    }
}
