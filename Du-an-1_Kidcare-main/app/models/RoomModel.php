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

    public static function assignDoctor($id, string $doctorName, ?string $specialty = null): array
    {
        $room = self::find($id);
        if (!$room) {
            return ['error' => 'Không tìm thấy phòng khám.'];
        }
        if ($specialty !== null) {
            Database::execute("UPDATE buong_kham SET bac_si_phu_trach=?, chuyen_khoa_hien_tai=? WHERE ma_buong_kham_id=?", [$doctorName, $specialty, $room['id']]);
        } else {
            Database::execute("UPDATE buong_kham SET bac_si_phu_trach=? WHERE ma_buong_kham_id=?", [$doctorName, $room['id']]);
        }
        $docProf = ClinicService::resolveDoctorProfile($doctorName);
        if (!empty($docProf['id'])) {
            Database::execute("UPDATE ho_so_bac_si SET buong_kham_mac_dinh=? WHERE ma_bac_si_id=?", [$room['code'], $docProf['id']]);
        }
        return self::find($room['id']) ?? $room;
    }

    public static function setWaiting($id, int $count): array
    {
        return self::find($id) ?: ['error' => 'Không tìm thấy phòng khám.'];
    }
}
