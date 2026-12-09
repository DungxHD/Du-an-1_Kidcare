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
                'name' => 'Phụ huynh KidCare',
                'phone' => $phone,
                'email' => '',
                'address' => '',
                'gender' => 'Nữ',
                'dob' => '',
                'avatar' => 'PH',
            ];
        }
        $id = (int)$row['ma_nguoi_dung_id'];
        $uMeta = WorkflowStore::getMeta('wf_user_' . $id, []);
        return [
            'id' => $id,
            'name' => $row['ho_va_ten'],
            'phone' => $row['so_dien_thoai'],
            'email' => $row['email_lien_he'] ?? '',
            'address' => ($uMeta['address'] ?? '') !== '' ? (string)$uMeta['address'] : ($row['dia_chi'] ?? ''),
            'relation' => (string)($uMeta['relation'] ?? 'Cha/Mẹ'),
            'secondary_phone' => (string)($uMeta['secondary_phone'] ?? ''),
            'cccd' => (string)($uMeta['cccd'] ?? ''),
            'gender' => ($row['gioi_tinh'] ?? 'NU') === 'NAM' ? 'Nam' : 'Nữ',
            'dob' => '',
            'is_locked' => empty($row['trang_thai_hoat_dong']),
            'lock_reason' => (string)($uMeta['lock_reason'] ?? ''),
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
        $email = array_key_exists('email', $data) ? trim((string)$data['email']) : $cur['email'];
        $address = array_key_exists('address', $data) ? trim((string)$data['address']) : $cur['address'];
        $genderRaw = trim((string)($data['gender'] ?? $cur['gender']));
        $dbGender = (stripos($genderRaw, 'Nam') !== false) ? 'NAM' : 'NU';

        Database::execute(
            "UPDATE nguoi_dung SET ho_va_ten=?, email_lien_he=?, dia_chi=?, gioi_tinh=? WHERE ma_nguoi_dung_id=?",
            [$name, $email, $address, $dbGender, $cur['id']]
        );
        WorkflowStore::patchMeta('wf_user_' . (int)$cur['id'], [
            'relation' => array_key_exists('relation', $data) ? trim((string)$data['relation']) : ($cur['relation'] ?? 'Cha/Mẹ'),
            'secondary_phone' => array_key_exists('secondary_phone', $data) ? preg_replace('/\D+/', '', trim((string)$data['secondary_phone'])) : ($cur['secondary_phone'] ?? ''),
            'address' => $address,
            'cccd' => array_key_exists('cccd', $data) ? trim((string)$data['cccd']) : ($cur['cccd'] ?? ''),
        ]);
        if (!empty($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === (int)$cur['id']) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
        }
        WorkflowStore::bumpSyncTick('customer_profile_updated');
        return self::customer();
    }

    public static function staff(): array
    {
        $st = ClinicService::getCurrentStaff();
        return $st ?: [
            'id' => 6,
            'name' => 'Nhân viên KidCare',
            'full_name' => 'Nhân viên KidCare',
            'phone' => '0909777888',
            'email' => 'cskh@KidCare.vn',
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
