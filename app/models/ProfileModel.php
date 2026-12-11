<?php
/**
 * ProfileModel - Hồ sơ tài khoản Phụ huynh & Nhân sự trên SQL PDO.
 * - Tuyệt đối KHÔNG fallback sang tài khoản phụ huynh khác khi chưa đăng nhập.
 * - Đồng bộ 4 trường mở rộng (Mối quan hệ, SĐT phụ, Địa chỉ, CCCD) giữa nguoi_dung và ho_so_benh_nhi.
 */
class ProfileModel
{
    public static function customer(): array
    {
        WorkflowStore::ensureUserDobColumn();
        $userId = getActiveCustomerId();
        $phone = getActiveCustomerPhone();
        if ($userId <= 0 && $phone === '') {
            return [
                'id' => 0,
                'name' => '',
                'phone' => '',
                'email' => '',
                'address' => '',
                'relation' => 'Cha/Mẹ',
                'secondary_phone' => '',
                'cccd' => '',
                'gender' => 'Nữ',
                'dob' => '',
                'is_locked' => false,
                'lock_reason' => '',
                'avatar' => 'PH',
            ];
        }
        $row = null;
        if ($userId > 0) {
            $row = Database::fetchOne("SELECT * FROM nguoi_dung WHERE ma_nguoi_dung_id = ? AND ma_vai_tro_id = 5 LIMIT 1", [$userId]);
        }
        if (!$row && $phone !== '') {
            $row = Database::fetchOne("SELECT * FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1", [$phone]);
        }
        if (!$row) {
            return [
                'id' => 0,
                'name' => '',
                'phone' => $phone,
                'email' => '',
                'address' => '',
                'relation' => 'Cha/Mẹ',
                'secondary_phone' => '',
                'cccd' => '',
                'gender' => 'Nữ',
                'dob' => '',
                'is_locked' => false,
                'lock_reason' => '',
                'avatar' => 'PH',
            ];
        }
        $id = (int)$row['ma_nguoi_dung_id'];
        $uMeta = WorkflowStore::getMeta('wf_user_' . $id, []);
        $relation = trim((string)($row['moi_quan_he'] ?? '')) ?: (string)($uMeta['relation'] ?? 'Cha/Mẹ');
        $secondaryPhone = trim((string)($row['so_dien_thoai_phu'] ?? '')) ?: (string)($uMeta['secondary_phone'] ?? '');
        $cccd = trim((string)($row['so_cccd'] ?? '')) ?: (string)($uMeta['cccd'] ?? '');
        $address = trim((string)($row['dia_chi'] ?? '')) ?: (string)($uMeta['address'] ?? '');
        $lockReason = trim((string)($row['ly_do_khoa'] ?? '')) ?: (string)($uMeta['lock_reason'] ?? '');

        $dob = trim((string)($row['ngay_sinh'] ?? '')) ?: trim((string)($uMeta['dob'] ?? ''));

        return [
            'id' => $id,
            'name' => $row['ho_va_ten'],
            'phone' => $row['so_dien_thoai'],
            'email' => $row['email_lien_he'] ?? '',
            'address' => $address,
            'relation' => $relation,
            'secondary_phone' => $secondaryPhone,
            'cccd' => $cccd,
            'gender' => ($row['gioi_tinh'] ?? 'NU') === 'NAM' ? 'Nam' : 'Nữ',
            'dob' => $dob,
            'is_locked' => empty($row['trang_thai_hoat_dong']),
            'lock_reason' => $lockReason,
            'avatar' => ClinicService::makeInitials((string)$row['ho_va_ten']),
        ];
    }

    public static function updateCustomer(array $data): array
    {
        $cur = self::customer();
        if (empty($cur['id'])) {
            return ['error' => 'Vui lòng đăng nhập tài khoản Phụ huynh để cập nhật thông tin.', 'code' => 'CHUA_DANG_NHAP'];
        }

        $ktTen = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($data['name'] ?? $cur['name']), 'Họ tên phụ huynh', true);
        if (!$ktTen['hop_le']) {
            return ['error' => $ktTen['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $name = (string)$ktTen['gia_tri'];

        $emailRaw = array_key_exists('email', $data) ? $data['email'] : $cur['email'];
        $ktEmail = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($emailRaw);
        if (!$ktEmail['hop_le']) {
            return ['error' => $ktEmail['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $email = $ktEmail['gia_tri'];

        $secRaw = array_key_exists('secondary_phone', $data) ? (string)$data['secondary_phone'] : (string)($cur['secondary_phone'] ?? '');
        $ktSec = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($secRaw, false);
        if (!$ktSec['hop_le']) {
            return ['error' => $ktSec['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $secondaryPhone = $ktSec['gia_tri'];

        $cccdRaw = array_key_exists('cccd', $data) ? $data['cccd'] : ($cur['cccd'] ?? null);
        $ktCccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($cccdRaw);
        if (!$ktCccd['hop_le']) {
            return ['error' => $ktCccd['loi'], 'code' => 'LOI_DU_LIEU'];
        }
        $cccd = $ktCccd['gia_tri'];

        $address = trim((string)(array_key_exists('address', $data) ? $data['address'] : $cur['address'])) ?: null;
        $relation = trim((string)(array_key_exists('relation', $data) ? $data['relation'] : ($cur['relation'] ?? 'Cha/Mẹ'))) ?: 'Cha/Mẹ';
        $genderRaw = trim((string)($data['gender'] ?? $cur['gender']));
        $dbGender = (stripos($genderRaw, 'Nam') !== false) ? 'NAM' : 'NU';

        $dobRaw = trim((string)(array_key_exists('dob', $data) ? $data['dob'] : ($cur['dob'] ?? '')));
        $dobIso = null;
        if ($dobRaw !== '') {
            $dobIso = ClinicService::toIsoDate($dobRaw);
            if (!$dobIso || $dobIso > date('Y-m-d')) {
                return ['error' => 'Ngày sinh phụ huynh không hợp lệ (không được vượt quá ngày hôm nay).', 'code' => 'LOI_DU_LIEU'];
            }
        }

        WorkflowStore::ensureUserDobColumn();
        Database::execute(
            "UPDATE nguoi_dung SET ho_va_ten=?, email_lien_he=?, dia_chi=?, gioi_tinh=?, ngay_sinh=?, moi_quan_he=?, so_dien_thoai_phu=?, so_cccd=? WHERE ma_nguoi_dung_id=?",
            [$name, $email, $address, $dbGender, $dobIso, $relation, $secondaryPhone, $cccd, $cur['id']]
        );
        WorkflowStore::patchMeta('wf_user_' . (int)$cur['id'], [
            'dob' => (string)($dobIso ?? ''),
            'relation' => $relation,
            'secondary_phone' => (string)($secondaryPhone ?? ''),
            'address' => (string)($address ?? ''),
            'cccd' => (string)($cccd ?? ''),
        ]);

        // Đồng bộ ngay thông tin người giám hộ sang toàn bộ hồ sơ bé thuộc tài khoản
        Database::execute(
            "UPDATE ho_so_benh_nhi
             SET ho_ten_nguoi_giam_ho = ?, moi_quan_he = ?, so_dien_thoai_phu = ?, email_lien_he = ?, dia_chi = ?, so_cccd = ?
             WHERE ma_phu_huynh_nguoi_dung_id = ? OR so_dien_thoai_tra_cuu = ?",
            [$name, $relation, $secondaryPhone, $email, $address, $cccd, $cur['id'], $cur['phone']]
        );
        foreach (PatientModel::childrenOf((string)$cur['phone'], (int)$cur['id']) as $child) {
            WorkflowStore::patchMeta('wf_pat_' . (int)$child['id'], [
                'parent_relation' => $relation,
                'secondary_phone' => (string)($secondaryPhone ?? ''),
                'email' => (string)($email ?? ''),
                'address' => (string)($address ?? ''),
                'parent_cccd' => (string)($cccd ?? ''),
            ]);
        }

        if (!empty($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === (int)$cur['id']) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = (string)($email ?? '');
        }
        WorkflowStore::bumpSyncTick('customer_profile_updated');
        return self::customer();
    }

    public static function staff(): array
    {
        $st = ClinicService::getCurrentStaff();
        return $st ?: [
            'id' => 0,
            'name' => '',
            'full_name' => '',
            'phone' => '',
            'email' => '',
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
