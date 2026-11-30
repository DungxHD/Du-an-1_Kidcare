<?php
/**
 * ProfileModel - Hồ sơ tài khoản Phụ huynh & Nhân sự trên SQL PDO.
 */
class ProfileModel
{
    public static function customer(): array
    {
        $phone = getActiveCustomerPhone();
        $row = Database::fetchOne(
            "SELECT * FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1",
            [$phone]
        );
        if (!$row) {
            $row = Database::fetchOne("SELECT * FROM nguoi_dung WHERE ma_vai_tro_id = 5 ORDER BY ma_nguoi_dung_id ASC LIMIT 1");
        }
        if (!$row) {
            return [
                'id' => 0,
                'name' => 'Phụ huynh KiddieCare',
                'phone' => $phone,
                'email' => '',
                'address' => '',
                'gender' => 'Nữ',
                'dob' => '',
                'avatar' => 'PH',
            ];
        }
        return [
            'id' => (int)$row['ma_nguoi_dung_id'],
            'name' => $row['ho_va_ten'],
            'phone' => $row['so_dien_thoai'],
            'email' => $row['email_lien_he'] ?? '',
            'address' => $row['dia_chi'] ?? '',
            'gender' => ($row['gioi_tinh'] ?? 'NU') === 'NAM' ? 'Nam' : 'Nữ',
            'dob' => '',
            'avatar' => ClinicService::makeInitials((string)$row['ho_va_ten']),
        ];
    }

    public static function updateCustomer(array $data): array
    {
        $cur = self::customer();
        if (empty($cur['id'])) {
            return ['error' => 'Không tìm thấy hồ sơ phụ huynh.'];
        }
        $name = trim((string)($data['name'] ?? '')) ?: $cur['name'];
        $email = trim((string)($data['email'] ?? '')) ?: $cur['email'];
        $address = trim((string)($data['address'] ?? '')) ?: $cur['address'];
        $genderRaw = trim((string)($data['gender'] ?? $cur['gender']));
        $dbGender = (stripos($genderRaw, 'Nam') !== false) ? 'NAM' : 'NU';

        Database::execute(
            "UPDATE nguoi_dung SET ho_va_ten=?, email_lien_he=?, dia_chi=?, gioi_tinh=? WHERE ma_nguoi_dung_id=?",
            [$name, $email, $address, $dbGender, $cur['id']]
        );
        if (!empty($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === (int)$cur['id']) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
        }
        return self::customer();
    }

    public static function staff(): array
    {
        $st = ClinicService::getCurrentStaff();
        return $st ?: [
            'id' => 6,
            'name' => 'Nhân viên KiddieCare',
            'full_name' => 'Nhân viên KiddieCare',
            'phone' => '0909777888',
            'email' => 'cskh@kiddiecare.vn',
        ];
    }

    public static function updateStaff(array $data): array
    {
        $st = self::staff();
        $id = (int)($st['id'] ?? 0);
        if ($id <= 0) {
            return ['error' => 'Không tìm thấy tài khoản nhân viên.'];
        }
        $name = trim((string)($data['name'] ?? '')) ?: $st['full_name'];
        $phone = trim((string)($data['phone'] ?? '')) ?: $st['phone'];
        $email = trim((string)($data['email'] ?? '')) ?: $st['email'];
        Database::execute("UPDATE nguoi_dung SET ho_va_ten=?, so_dien_thoai=?, email_lien_he=? WHERE ma_nguoi_dung_id=?", [$name, $phone, $email, $id]);
        return self::staff();
    }
}
