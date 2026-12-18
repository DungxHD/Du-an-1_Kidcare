<?php
declare(strict_types=1);

/**
 * ============================================================================
 * FILE MODEL TRUNG TÂM: KhachHangModel.php
 * Đường dẫn: app/models/KhachHangModel.php
 * ============================================================================
 * Nhiệm vụ:
 *   Gom toàn bộ logic nghiệp vụ và truy vấn CSDL của vai trò Khách hàng (Phụ huynh)
 *   vào 1 file duy nhất để tinh gọn mã nguồn, dễ bảo trì và dễ giải thích khi bảo vệ.
 *
 * Quy ước thiết kế:
 *   - 100% tên hàm, tên tham số, tên biến cục bộ và khóa dữ liệu trả về là
 *     tiếng Việt không dấu (snake_case).
 *   - Ưu tiên tái sử dụng các hàm lõi có sẵn của hệ thống (Database, BoKiemTraDuLieu,
 *     WorkflowStore, AppointmentModel, ProfileModel, NotificationModel, ClinicService).
 * ============================================================================
 */
class KhachHangModel
{
    /* =========================================================================
     * NHÓM A: XÁC THỰC & BẢO MẬT TÀI KHOẢN (CHỨC NĂNG 4, 5, 6, 13 | FORM 1, 2, 3, 11)
     * ========================================================================= */

    /**
     * [Chức năng 4 | Biểu mẫu 2] Đăng ký tài khoản phụ huynh mới gọn nhẹ (chỉ 4 ô bắt buộc).
     * Bảng tác động: nguoi_dung (INSERT), ho_so_benh_nhi & phieu_hen_kham (UPDATE liên kết SĐT cũ).
     */
    public static function dang_ky_tai_khoan(array $du_lieu): array
    {
        $ho_ten_tho = self::lay_gia_tri_form($du_lieu, ['ho_va_ten', 'ho_ten', 'full_name', 'name']);
        $sdt_tho = self::lay_gia_tri_form($du_lieu, ['so_dien_thoai', 'sdt', 'phone']);
        $mat_khau = (string)($du_lieu['mat_khau'] ?? $du_lieu['password'] ?? '');
        $nhap_lai_mk = (string)($du_lieu['nhap_lai_mat_khau'] ?? $du_lieu['confirm_password'] ?? '');

        $kiem_tra_ten = BoKiemTraDuLieu::kiem_tra_ho_ten($ho_ten_tho, 'Họ tên phụ huynh', true);
        if (!$kiem_tra_ten['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HO_TEN', (string)$kiem_tra_ten['loi'], null, ['ho_va_ten' => $kiem_tra_ten['loi']]);
        }

        $kiem_tra_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($sdt_tho, true);
        if (!$kiem_tra_sdt['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_SO_DIEN_THOAI', (string)$kiem_tra_sdt['loi'], null, ['so_dien_thoai' => $kiem_tra_sdt['loi']]);
        }

        $kiem_tra_mk = BoKiemTraDuLieu::kiem_tra_mat_khau($mat_khau, $nhap_lai_mk);
        if (!$kiem_tra_mk['hop_le']) {
            $truong_loi = (string)($kiem_tra_mk['truong_loi'] ?? 'mat_khau');
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_MAT_KHAU', (string)$kiem_tra_mk['loi'], null, [$truong_loi => $kiem_tra_mk['loi']]);
        }

        $ho_ten = (string)$kiem_tra_ten['gia_tri'];
        $so_dien_thoai = (string)$kiem_tra_sdt['gia_tri'];

        $tai_khoan_trung = Database::fetchOne(
            'SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? LIMIT 1',
            [$so_dien_thoai]
        );
        if ($tai_khoan_trung) {
            $thong_bao = 'Số điện thoại này đã được đăng ký tài khoản. Vui lòng chuyển sang Đăng nhập.';
            return BoKiemTraDuLieu::tao_ket_qua(false, 'SO_DIEN_THOAI_DA_TON_TAI', $thong_bao, null, ['so_dien_thoai' => $thong_bao]);
        }

        $ten_dang_nhap_noi_bo = 'ph_' . $so_dien_thoai;
        $mat_khau_bam = BoKiemTraDuLieu::ma_hoa_mat_khau($mat_khau);
        $quyen_mac_dinh = json_encode(ClinicService::getDefaultPermissionsForRole('customer'), JSON_UNESCAPED_UNICODE);

        $bat_dau_giao_dich = Database::beginTransaction();
        try {
            $ma_nguoi_dung = (int)Database::insert(
                "INSERT INTO nguoi_dung
                    (ten_dang_nhap, so_dien_thoai, mat_khau_ma_hoa, ho_va_ten, ma_vai_tro_id, chuc_danh_hien_thi, quyen_han, trang_thai_hoat_dong)
                 VALUES (?, ?, ?, ?, 5, 'Phụ huynh', ?, 1)",
                [$ten_dang_nhap_noi_bo, $so_dien_thoai, $mat_khau_bam, $ho_ten, $quyen_mac_dinh]
            );

            // Tự động liên kết hồ sơ bé và phiếu hẹn cũ (nếu phụ huynh từng đặt lịch vãng lai trước đó)
            Database::execute(
                "UPDATE ho_so_benh_nhi
                 SET ma_phu_huynh_nguoi_dung_id = ?,
                     ho_ten_nguoi_giam_ho = CASE WHEN ho_ten_nguoi_giam_ho = '' THEN ? ELSE ho_ten_nguoi_giam_ho END
                 WHERE so_dien_thoai_tra_cuu = ?
                   AND (ma_phu_huynh_nguoi_dung_id IS NULL OR ma_phu_huynh_nguoi_dung_id = 0)",
                [$ma_nguoi_dung, $ho_ten, $so_dien_thoai]
            );
            Database::execute(
                "UPDATE phieu_hen_kham
                 SET ma_tai_khoan_phu_huynh = ?
                 WHERE so_dien_thoai_dat = ?
                   AND (ma_tai_khoan_phu_huynh IS NULL OR ma_tai_khoan_phu_huynh = 0)",
                [$ma_nguoi_dung, $so_dien_thoai]
            );

            if ($bat_dau_giao_dich) {
                Database::commit();
            }
        } catch (Throwable $loi) {
            if ($bat_dau_giao_dich && Database::inTransaction()) {
                Database::rollBack();
            }
            error_log('[KidCare dang_ky_tai_khoan] ' . $loi->getMessage());
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau ít phút hoặc liên hệ Lễ tân.');
        }

        $tai_khoan = ClinicService::getStaffById($ma_nguoi_dung);
        return BoKiemTraDuLieu::tao_ket_qua(true, 'DANG_KY_THANH_CONG', 'Đăng ký tài khoản phụ huynh thành công!', $tai_khoan);
    }

    /**
     * [Chức năng 5 | Biểu mẫu 1] Đăng nhập hệ thống.
     * - Phụ huynh (ma_vai_tro_id = 5): CHỈ chấp nhận đăng nhập bằng Số điện thoại + Mật khẩu.
     * - Nhân viên (Admin/Bác sĩ/Lễ tân/Dược sĩ): Giữ nguyên đăng nhập bằng Username / SĐT / Email.
     * - Chống dò mật khẩu: Sai 5 lần liên tiếp -> khóa tạm 5 phút theo khóa 'dn_{dinh_danh}'.
     */
    public static function dang_nhap_tai_khoan(string $dinh_danh_tho, string $mat_khau): array
    {
        $dinh_danh = trim($dinh_danh_tho);
        if ($dinh_danh === '' || trim($mat_khau) === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'THIEU_THONG_TIN', 'Vui lòng nhập đầy đủ Số điện thoại và Mật khẩu.');
        }

        $kiem_tra_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($dinh_danh, false);
        $la_so_dien_thoai = $kiem_tra_sdt['hop_le'] && !empty($kiem_tra_sdt['gia_tri']);
        $sdt_chuan = $la_so_dien_thoai ? (string)$kiem_tra_sdt['gia_tri'] : '';
        $khoa_chong_do = 'dn_' . ($la_so_dien_thoai ? $sdt_chuan : strtolower($dinh_danh));

        $trang_thai_khoa = BoKiemTraDuLieu::kiem_tra_khoa_dang_nhap_tam_thoi($khoa_chong_do);
        if ($trang_thai_khoa['dang_bi_khoa']) {
            $so_phut = (int)ceil($trang_thai_khoa['so_giay_con_lai'] / 60);
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TAM_KHOA_DANG_NHAP',
                "Bạn đã nhập sai mật khẩu quá 5 lần liên tiếp. Vui lòng thử lại sau khoảng {$so_phut} phút."
            );
        }

        // Phụ huynh chỉ khớp đúng SĐT; nhân viên khớp username / SĐT / email
        $ban_ghi = Database::fetchOne(
            "SELECT u.*, v.ten_ma_vai_tro
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             WHERE (u.ma_vai_tro_id = 5 AND ? <> '' AND u.so_dien_thoai = ?)
                OR (u.ma_vai_tro_id <> 5 AND (LOWER(u.ten_dang_nhap) = LOWER(?) OR (? <> '' AND u.so_dien_thoai = ?) OR LOWER(u.email_lien_he) = LOWER(?)))
             LIMIT 1",
            [$sdt_chuan, $sdt_chuan, $dinh_danh, $sdt_chuan, $sdt_chuan, $dinh_danh]
        );

        $mat_khau_hop_le = $ban_ghi && BoKiemTraDuLieu::kiem_tra_khop_mat_khau($mat_khau, (string)($ban_ghi['mat_khau_ma_hoa'] ?? ''));
        if (!$mat_khau_hop_le) {
            $ghi_nhan = BoKiemTraDuLieu::ghi_nhan_dang_nhap_sai($khoa_chong_do);
            if ($ghi_nhan['da_bi_khoa']) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'TAM_KHOA_DANG_NHAP',
                    'Bạn đã nhập sai thông tin đăng nhập 5 lần liên tiếp. Tài khoản tạm khóa trong 5 phút.'
                );
            }
            $so_lan_con = max(0, BoKiemTraDuLieu::SO_LAN_SAI_MAT_KHAU_TOI_DA - (int)$ghi_nhan['so_lan_sai']);
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'SAI_THONG_TIN_DANG_NHAP',
                "Số điện thoại hoặc mật khẩu chưa chính xác (còn {$so_lan_con} lần thử)."
            );
        }

        if (empty($ban_ghi['trang_thai_hoat_dong'])) {
            $ly_do = trim((string)($ban_ghi['ly_do_khoa'] ?? ''));
            $thong_bao = 'Tài khoản của bạn hiện đang bị tạm khóa.'
                . ($ly_do !== '' ? " Lý do: {$ly_do}." : '')
                . ' Vui lòng liên hệ quầy Lễ tân để được hỗ trợ.';
            return BoKiemTraDuLieu::tao_ket_qua(false, 'TAI_KHOAN_BI_KHOA', $thong_bao);
        }

        BoKiemTraDuLieu::xoa_dem_dang_nhap_sai($khoa_chong_do);
        $tai_khoan = ClinicService::getStaffById((int)$ban_ghi['ma_nguoi_dung_id']);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'DANG_NHAP_THANH_CONG', 'Đăng nhập thành công!', $tai_khoan);
    }

    /**
     * [Chức năng 6 | Biểu mẫu 3] Quên mật khẩu bằng đối chiếu 4 thông tin cá nhân đã lưu.
     * Bảng tác động: nguoi_dung (SELECT đối chiếu + UPDATE mat_khau_ma_hoa).
     */
    public static function dat_lai_mat_khau_khi_quen(array $du_lieu): array
    {
        $sdt_tho = self::lay_gia_tri_form($du_lieu, ['so_dien_thoai', 'sdt', 'phone']);
        $ho_ten_tho = self::lay_gia_tri_form($du_lieu, ['ho_va_ten', 'ho_ten', 'full_name', 'name']);
        $ngay_sinh_tho = self::lay_gia_tri_form($du_lieu, ['ngay_sinh', 'dob']);
        $cccd_tho = self::lay_gia_tri_form($du_lieu, ['so_cccd', 'cccd']);
        $mat_khau_moi = (string)($du_lieu['mat_khau_moi'] ?? $du_lieu['new_password'] ?? '');
        $nhap_lai_mk_moi = (string)($du_lieu['nhap_lai_mat_khau_moi'] ?? $du_lieu['confirm_password'] ?? '');

        $kiem_tra_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($sdt_tho, true);
        if (!$kiem_tra_sdt['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_SO_DIEN_THOAI', (string)$kiem_tra_sdt['loi'], null, ['so_dien_thoai' => $kiem_tra_sdt['loi']]);
        }
        $so_dien_thoai = (string)$kiem_tra_sdt['gia_tri'];
        $khoa_chong_do = 'qmk_' . $so_dien_thoai;

        $trang_thai_khoa = BoKiemTraDuLieu::kiem_tra_khoa_dang_nhap_tam_thoi($khoa_chong_do);
        if ($trang_thai_khoa['dang_bi_khoa']) {
            $so_phut = (int)ceil($trang_thai_khoa['so_giay_con_lai'] / 60);
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TAM_KHOA_XAC_MINH',
                "Bạn đã nhập sai thông tin xác minh quá 5 lần liên tiếp. Vui lòng thử lại sau khoảng {$so_phut} phút."
            );
        }

        if ($ho_ten_tho === '' || $ngay_sinh_tho === '' || $cccd_tho === '') {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'THIEU_THONG_TIN',
                'Vui lòng nhập đầy đủ Số điện thoại, Họ tên, Ngày sinh và Số căn cước 12 số.'
            );
        }

        $kiem_tra_cccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($cccd_tho);
        if (!$kiem_tra_cccd['hop_le'] || empty($kiem_tra_cccd['gia_tri'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_CCCD', 'Số căn cước công dân phải gồm đúng 12 chữ số.', null, ['so_cccd' => 'Số căn cước phải gồm đúng 12 chữ số.']);
        }
        $cccd_nhap = (string)$kiem_tra_cccd['gia_tri'];

        $ngay_sinh_nhap = ClinicService::toIsoDate($ngay_sinh_tho);
        if (!$ngay_sinh_nhap) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_NGAY_SINH', 'Ngày sinh không đúng định dạng.', null, ['ngay_sinh' => 'Ngày sinh không hợp lệ.']);
        }

        $kiem_tra_mk = BoKiemTraDuLieu::kiem_tra_mat_khau($mat_khau_moi, $nhap_lai_mk_moi);
        if (!$kiem_tra_mk['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_MAT_KHAU', (string)$kiem_tra_mk['loi'], null, ['mat_khau_moi' => $kiem_tra_mk['loi']]);
        }

        $tai_khoan = Database::fetchOne(
            'SELECT ma_nguoi_dung_id, ho_va_ten, ngay_sinh, so_cccd, trang_thai_hoat_dong
             FROM nguoi_dung
             WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5
             LIMIT 1',
            [$so_dien_thoai]
        );

        if (!$tai_khoan) {
            return self::tra_loi_sai_xac_minh_quen_mat_khau($khoa_chong_do);
        }

        $ngay_sinh_luu = trim((string)($tai_khoan['ngay_sinh'] ?? ''));
        $cccd_luu = preg_replace('/\s+/', '', trim((string)($tai_khoan['so_cccd'] ?? ''))) ?? '';
        if ($ngay_sinh_luu === '' || $cccd_luu === '') {
            $cau_hinh = ClinicService::getSettings();
            $tong_dai = (string)($cau_hinh['phone'] ?? '1900 8668');
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'CHUA_CAP_NHAT_HO_SO_XAC_MINH',
                "Tài khoản của bạn chưa cập nhật đầy đủ Ngày sinh hoặc Số căn cước trên hệ thống. Vui lòng liên hệ quầy Lễ tân hoặc gọi tổng đài {$tong_dai} để được xác minh trực tiếp và cấp lại mật khẩu."
            );
        }

        $khop_ho_ten = self::chuan_hoa_ho_ten_so_khop($ho_ten_tho) === self::chuan_hoa_ho_ten_so_khop((string)$tai_khoan['ho_va_ten']);
        $khop_ngay_sinh = ($ngay_sinh_nhap === substr($ngay_sinh_luu, 0, 10));
        $khop_cccd = hash_equals($cccd_luu, $cccd_nhap);

        if (!$khop_ho_ten || !$khop_ngay_sinh || !$khop_cccd) {
            return self::tra_loi_sai_xac_minh_quen_mat_khau($khoa_chong_do);
        }

        Database::execute(
            'UPDATE nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_nguoi_dung_id = ?',
            [BoKiemTraDuLieu::ma_hoa_mat_khau($mat_khau_moi), (int)$tai_khoan['ma_nguoi_dung_id']]
        );
        BoKiemTraDuLieu::xoa_dem_dang_nhap_sai($khoa_chong_do);

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'DAT_LAI_MAT_KHAU_THANH_CONG',
            'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập ngay bằng mật khẩu mới.'
        );
    }

    /**
     * [Chức năng 13 | Biểu mẫu 11] Đổi mật khẩu khi phụ huynh đang đăng nhập.
     * Bảng tác động: nguoi_dung (SELECT + UPDATE mat_khau_ma_hoa).
     */
    public static function doi_mat_khau(int $ma_nguoi_dung, array $du_lieu): array
    {
        $mat_khau_cu = (string)($du_lieu['mat_khau_hien_tai'] ?? $du_lieu['old_password'] ?? '');
        $mat_khau_moi = (string)($du_lieu['mat_khau_moi'] ?? $du_lieu['new_password'] ?? '');
        $nhap_lai_mk = (string)($du_lieu['nhap_lai_mat_khau_moi'] ?? $du_lieu['confirm_password'] ?? '');

        if ($ma_nguoi_dung <= 0 || trim($mat_khau_cu) === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'THIEU_MAT_KHAU_CU', 'Vui lòng nhập mật khẩu hiện tại.');
        }

        $kiem_tra_mk = BoKiemTraDuLieu::kiem_tra_mat_khau($mat_khau_moi, $nhap_lai_mk);
        if (!$kiem_tra_mk['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_MAT_KHAU_MOI', (string)$kiem_tra_mk['loi']);
        }

        $ket_qua = ClinicService::changeUserPassword($ma_nguoi_dung, $mat_khau_cu, $mat_khau_moi, $nhap_lai_mk);
        if (!empty($ket_qua['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, (string)($ket_qua['code'] ?? 'LOI_DOI_MAT_KHAU'), (string)$ket_qua['error']);
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'DOI_MAT_KHAU_THANH_CONG', (string)($ket_qua['message'] ?? 'Đã đổi mật khẩu thành công.'));
    }

    /* =========================================================================
     * NHÓM B: HỒ SƠ CÁ NHÂN PHỤ HUYNH & HỒ SƠ BỆNH NHI CHỈ XEM (CHỨC NĂNG 10, 12 | FORM 10)
     * ========================================================================= */

    /**
     * [Chức năng 12] Đọc thông tin hồ sơ cá nhân của phụ huynh đang đăng nhập.
     * Bảng tác động: nguoi_dung (SELECT qua ProfileModel::customer()).
     */
    public static function lay_thong_tin_phu_huynh(): array
    {
        $ho_so = ProfileModel::customer();
        return [
            'ma_nguoi_dung' => (int)($ho_so['id'] ?? 0),
            'ho_va_ten'     => (string)($ho_so['name'] ?? ''),
            'so_dien_thoai' => (string)($ho_so['phone'] ?? ''),
            'email_lien_he' => (string)($ho_so['email'] ?? ''),
            'dia_chi'       => (string)($ho_so['address'] ?? ''),
            'so_cccd'       => (string)($ho_so['cccd'] ?? ''),
            'gioi_tinh'     => (string)($ho_so['gender'] ?? 'Nữ'),
            'ngay_sinh'     => (string)($ho_so['dob'] ?? ''),
            'dang_bi_khoa'  => !empty($ho_so['is_locked']),
            'ly_do_khoa'    => (string)($ho_so['lock_reason'] ?? ''),
            'anh_dai_dien'  => (string)($ho_so['avatar'] ?? 'PH'),
        ];
    }

    /**
     * [Chức năng 12 | Biểu mẫu 10] Cập nhật thông tin cá nhân phụ huynh (7 trường).
     * Bảng tác động: nguoi_dung (UPDATE) + đồng bộ người giám hộ sang ho_so_benh_nhi.
     */
    public static function cap_nhat_thong_tin_phu_huynh(array $du_lieu): array
    {
        $du_lieu_cap_nhat = [
            'name'     => self::lay_gia_tri_form($du_lieu, ['ho_va_ten', 'ho_ten', 'name']),
            'dob'      => self::lay_gia_tri_form($du_lieu, ['ngay_sinh', 'dob']),
            'gender'   => self::lay_gia_tri_form($du_lieu, ['gioi_tinh', 'gender']),
            'cccd'     => self::lay_gia_tri_form($du_lieu, ['so_cccd', 'cccd']),
            'email'    => self::lay_gia_tri_form($du_lieu, ['email_lien_he', 'email']),
            'address'  => self::lay_gia_tri_form($du_lieu, ['dia_chi', 'address']),
        ];

        $ket_qua = ProfileModel::updateCustomer($du_lieu_cap_nhat);
        if (!empty($ket_qua['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, (string)($ket_qua['code'] ?? 'LOI_CAP_NHAT_HO_SO'), (string)$ket_qua['error']);
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'CAP_NHAT_THANH_CONG',
            'Đã cập nhật thông tin tài khoản thành công.',
            self::lay_thong_tin_phu_huynh()
        );
    }

    /**
     * [Chức năng 8, 10] Lấy danh sách Hồ sơ bệnh nhi CHỈ XEM của phụ huynh.
     * Điều kiện: Bé thuộc đúng phụ huynh VÀ đã có ít nhất 1 lượt khám trạng thái HOAN_TAT.
     */
    public static function lay_danh_sach_be_da_kham_xong(string $so_dien_thoai, int $ma_phu_huynh = 0): array
    {
        $tat_ca_be = PatientModel::childrenOf($so_dien_thoai, $ma_phu_huynh);
        if (empty($tat_ca_be)) {
            return [];
        }

        $danh_sach_id = array_values(array_filter(
            array_map(static fn(array $be): int => (int)($be['id'] ?? 0), $tat_ca_be)
        ));
        if (empty($danh_sach_id)) {
            return [];
        }

        $dau_hoi = implode(',', array_fill(0, count($danh_sach_id), '?'));
        $cac_be_hoan_tat = Database::fetchAll(
            "SELECT DISTINCT ma_benh_nhi_id
             FROM benh_an_dien_tu_emr
             WHERE ma_benh_nhi_id IN ({$dau_hoi})
               AND trang_thai_ca = 'HOAN_TAT'
               AND la_du_thao_nhap = 0",
            $danh_sach_id
        );

        $ban_do_hoan_tat = [];
        foreach ($cac_be_hoan_tat as $dong) {
            $ban_do_hoan_tat[(int)$dong['ma_benh_nhi_id']] = true;
        }

        $danh_sach_ket_qua = [];
        foreach ($tat_ca_be as $be) {
            $ma_be = (int)($be['id'] ?? 0);
            if (empty($ban_do_hoan_tat[$ma_be])) {
                continue;
            }
            $danh_sach_ket_qua[] = [
                'ma_benh_nhi'          => $ma_be,
                'anh_dai_dien'         => (string)($be['avatar'] ?? 'BE'),
                'ho_ten_be'            => (string)($be['ho_ten_be'] ?? $be['name'] ?? ''),
                'ngay_sinh'            => (string)($be['dob'] ?? ''),
                'ngay_sinh_chuan'      => (string)($be['dob_iso'] ?? ''),
                'gioi_tinh'            => (string)($be['gender'] ?? 'Nam'),
                'tuoi_hien_thi'        => (string)($be['tuoi_hien_thi'] ?? ''),
                'can_nang_kg'          => $be['can_nang_gan_nhat_kg'] ?? null,
                'chieu_cao_cm'         => $be['chieu_cao_gan_nhat_cm'] ?? null,
                'so_dinh_danh_ca_nhan' => (string)($be['so_dinh_danh_ca_nhan'] ?? ''),
                'ghi_chu_ho_so'        => (string)($be['ghi_chu_ho_so'] ?? ''),
                'so_lan_kham'          => (int)($be['so_lan_kham'] ?? 0),
                'lan_kham_cuoi'        => (string)($be['last_visit'] ?? '—'),
                'ho_ten_nguoi_giam_ho' => (string)($be['ho_ten_nguoi_giam_ho'] ?? ''),
                'so_dien_thoai'        => (string)($be['so_dien_thoai'] ?? ''),
                'so_cccd'              => (string)($be['so_cccd'] ?? ''),
                'dia_chi'              => (string)($be['dia_chi'] ?? ''),
            ];
        }

        return $danh_sach_ket_qua;
    }

    /* =========================================================================
     * NHÓM C: ĐẶT LỊCH KHÁM & QUẢN LÝ LỊCH HẸN (CHỨC NĂNG 3, 8, 9 | FORM 4, 5, 6, 7, 8, 9)
     * ========================================================================= */

    /**
     * [Chức năng 3, 8, 9] Lấy lịch khung giờ 3 ca trống theo ngày, bác sĩ và chuyên khoa.
     */
    public static function lay_khung_gio_trong(
        string $ngay_kham,
        array $danh_sach_bac_si = [],
        string $chuyen_khoa = '',
        int $ma_phieu_loai_tru = 0,
        string $so_dien_thoai = ''
    ): array {
        $danh_sach_id_loai_tru = [];
        if ($ma_phieu_loai_tru > 0 && $so_dien_thoai !== '') {
            $phieu_cu = AppointmentModel::find($ma_phieu_loai_tru);
            if ($phieu_cu && ($phieu_cu['phone'] ?? '') === $so_dien_thoai && !empty($phieu_cu['booking_group'])) {
                $cac_chan = Database::fetchAll(
                    "SELECT ma_phieu_hen_id, ma_bac_si_id
                     FROM phieu_hen_kham
                     WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen <> 'DA_HUY'
                     ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
                    [(string)$phieu_cu['booking_group']]
                );
                $danh_sach_id_loai_tru = array_map(static fn(array $dong): int => (int)$dong['ma_phieu_hen_id'], $cac_chan);
                $bac_si_trong_nhom = array_values(array_filter(
                    array_map(static fn(array $dong): int => (int)($dong['ma_bac_si_id'] ?? 0), $cac_chan)
                ));
                if (count($bac_si_trong_nhom) >= 2 && count($danh_sach_bac_si) <= 1) {
                    $danh_sach_bac_si = $bac_si_trong_nhom;
                }
            }
        }

        return WorkflowStore::buildShiftSchedule(
            $ngay_kham,
            $danh_sach_bac_si,
            $chuyen_khoa,
            $ma_phieu_loai_tru,
            null,
            $danh_sach_id_loai_tru
        );
    }

    /**
     * [Chức năng 3 | Biểu mẫu 4] Đặt lịch khám nhanh cho khách vãng lai tại Trang chủ.
     * Bảng tác động: phieu_hen_kham (INSERT), ho_so_benh_nhi (gắn thông tin bé để lễ tân tiếp đón).
     */
    public static function dat_lich_nhanh_khach_vang_lai(array $du_lieu, string $dia_chi_ip = ''): array
    {
        if (!empty($du_lieu['website'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'YEU_CAU_KHONG_HOP_LE', 'Yêu cầu không hợp lệ.');
        }

        $kiem_tra_ten_ph = BoKiemTraDuLieu::kiem_tra_ho_ten(
            self::lay_gia_tri_form($du_lieu, ['ho_ten_phu_huynh', 'parent_name']),
            'Họ tên phụ huynh',
            true
        );
        if (!$kiem_tra_ten_ph['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_ten_ph['loi'], null, ['ho_ten_phu_huynh' => $kiem_tra_ten_ph['loi']]);
        }

        $kiem_tra_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt(
            self::lay_gia_tri_form($du_lieu, ['so_dien_thoai', 'phone']),
            true
        );
        if (!$kiem_tra_sdt['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_sdt['loi'], null, ['so_dien_thoai' => $kiem_tra_sdt['loi']]);
        }

        $kiem_tra_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten(
            self::lay_gia_tri_form($du_lieu, ['ho_ten_be', 'patient', 'child_name']),
            'Họ tên bé',
            true
        );
        if (!$kiem_tra_ten_be['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_ten_be['loi'], null, ['ho_ten_be' => $kiem_tra_ten_be['loi']]);
        }

        $kiem_tra_ngay_sinh = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be(
            self::lay_gia_tri_form($du_lieu, ['ngay_sinh_be', 'dob'])
        );
        if (!$kiem_tra_ngay_sinh['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_ngay_sinh['loi'], null, ['ngay_sinh_be' => $kiem_tra_ngay_sinh['loi']]);
        }

        $gioi_tinh_tho = self::lay_gia_tri_form($du_lieu, ['gioi_tinh_be', 'gender']);
        if ($gioi_tinh_tho === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn Giới tính của bé.', null, ['gioi_tinh_be' => 'Vui lòng chọn Giới tính của bé.']);
        }
        $gioi_tinh_be = self::chuan_hoa_gioi_tinh($gioi_tinh_tho);

        $ngay_kham = self::lay_gia_tri_form($du_lieu, ['ngay_hen_kham', 'ngay_kham', 'date']);
        $khung_gio = self::lay_gia_tri_form($du_lieu, ['khung_gio_hen', 'khung_gio', 'time']);
        if ($ngay_kham === '' || $khung_gio === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn Ngày khám và Khung giờ dự kiến trong ca đang mở.');
        }

        $so_dien_thoai = (string)$kiem_tra_sdt['gia_tri'];
        $phu_huynh_hien_tai = (isLoggedIn() && getCurrentRole() === 'customer') ? self::lay_thong_tin_phu_huynh() : null;
        $la_chinh_chu = $phu_huynh_hien_tai && !empty($phu_huynh_hien_tai['ma_nguoi_dung']) && ($phu_huynh_hien_tai['so_dien_thoai'] === $so_dien_thoai);

        if (!$la_chinh_chu) {
            $gioi_han = WorkflowStore::checkGuestRateLimit($so_dien_thoai, $dia_chi_ip);
            if (empty($gioi_han['allowed'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'GIOI_HAN_TAN_SUAT', (string)$gioi_han['message']);
            }
        }

        if ($bi_khoa = WorkflowStore::isUserAccountLocked($so_dien_thoai)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'TAI_KHOAN_BI_KHOA', 'Tài khoản gắn với SĐT này đang bị khóa đặt lịch online: ' . $bi_khoa['reason']);
        }

        $danh_sach_bac_si = self::trich_xuat_danh_sach_bac_si($du_lieu);
        $loai_kham_tho = self::lay_gia_tri_form($du_lieu, ['hinh_thuc_kham', 'appointment_type']);
        $loai_kham_db = $loai_kham_tho !== '' ? AppointmentModel::mapHinhThucKham($loai_kham_tho) : '';
        if ($loai_kham_db === 'DICH_DANH_BAC_SI' && empty($danh_sach_bac_si)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn ít nhất 1 Bác sĩ cho hình thức Đặt đích danh.');
        }
        if ($loai_kham_db === 'KHAM_THUONG') {
            $danh_sach_bac_si = [];
        }

        $ma_dinh_danh_be = preg_replace('/[^0-9A-Za-z\-]/', '', self::lay_gia_tri_form($du_lieu, ['so_dinh_danh_ca_nhan', 'national_id'])) ?? '';
        $ghi_chu = self::lay_gia_tri_form($du_lieu, ['ghi_chu', 'notes']);
        $ly_do_tho = self::lay_gia_tri_form($du_lieu, ['trieu_chung', 'reason']) ?: $ghi_chu;
        $ly_do = self::cat_gon_trieu_chung($ly_do_tho);
        $luu_y_suc_khoe = self::lay_gia_tri_form($du_lieu, ['ghi_chu_ho_so', 'luu_y_suc_khoe']);
        $ten_be_sach = (string)$kiem_tra_ten_be['gia_tri'];
        $ngay_sinh_sach = (string)$kiem_tra_ngay_sinh['gia_tri'];

        // [D12] Kiểm tra bé cùng SĐT + Họ tên + Ngày sinh đã có lịch hẹn mở hay chưa
        $lich_cu = self::tim_lich_mo_trung_be($so_dien_thoai, 0, $ten_be_sach, $ngay_sinh_sach);
        if ($lich_cu) {
            if (!empty($lich_cu['is_checked_in'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'BE_DANG_TAI_PHONG_KHAM', "Bé {$ten_be_sach} hiện đã có mặt tại phòng khám hôm nay.");
            }
            $chi_tiet_lich_cu = AppointmentModel::find((int)$lich_cu['id']);
            if ($chi_tiet_lich_cu && empty($chi_tiet_lich_cu['can_customer_modify'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_DOI_LICH', (string)($chi_tiet_lich_cu['modify_lock_reason'] ?: 'Lịch hẹn hiện tại đã khóa thao tác đổi online.'));
            }
            if (empty($du_lieu['xac_nhan_doi_lich']) && empty($du_lieu['confirm_replace'])) {
                $ten_bs = !empty($lich_cu['doctors']) ? implode(', ', $lich_cu['doctors']) : 'Nhân viên tự sắp xếp';
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'TRUNG_LICH_BE',
                    "Bé {$ten_be_sach} hiện đã có lịch ngày {$lich_cu['date']} ({$lich_cu['slot_label']} · {$ten_bs}). Bạn có muốn đổi lịch hiện tại sang thời gian mới không?",
                    ['trung_lich' => true, 'lich_hien_tai' => $lich_cu]
                );
            }
            try {
                $phieu_hen = AppointmentModel::reschedule((int)$lich_cu['id'], $ngay_kham, $khung_gio, [
                    'is_customer'          => true,
                    'allow_change_doctors' => true,
                    'doctors'              => $danh_sach_bac_si,
                    'appointment_type'     => !empty($danh_sach_bac_si) ? 'Đích danh BS' : 'Khám thường',
                    'specialty'            => self::lay_gia_tri_form($du_lieu, ['chuyen_khoa', 'specialty']),
                    'notes'                => $ghi_chu !== '' ? $ghi_chu : ($lich_cu['notes'] ?? ''),
                ]);
            } catch (Throwable $loi) {
                error_log('[KidCare dat_lich_nhanh_reschedule] ' . $loi->getMessage());
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Hệ thống tạm thời gián đoạn khi cập nhật lịch hẹn. Vui lòng thử lại sau ít phút.');
            }
        } else {
            try {
                $phieu_hen = AppointmentModel::createBookingGroup([
                    'patient_id'        => 0,
                    'allow_placeholder' => true,
                    'is_guest'          => !$la_chinh_chu,
                    'parent_user_id'    => $la_chinh_chu ? (int)$phu_huynh_hien_tai['ma_nguoi_dung'] : 0,
                    'patient'           => $ten_be_sach,
                    'dob'               => $ngay_sinh_sach,
                    'gender'            => $gioi_tinh_be,
                    'national_id'       => $ma_dinh_danh_be,
                    'ghi_chu_ho_so'     => $luu_y_suc_khoe,
                    'parent_name'       => (string)$kiem_tra_ten_ph['gia_tri'],
                    'phone'             => $so_dien_thoai,
                    'doctors'           => $danh_sach_bac_si,
                    'specialty'         => self::lay_gia_tri_form($du_lieu, ['chuyen_khoa', 'specialty']),
                    'date'              => $ngay_kham,
                    'time'              => $khung_gio,
                    'channel_label'     => $la_chinh_chu ? 'Cổng Phụ huynh' : 'Website - Đặt nhanh',
                    'appointment_type'  => !empty($danh_sach_bac_si) ? 'Đích danh BS' : 'Khám thường',
                    'reason'            => $ly_do !== '' ? $ly_do : 'Khám Nhi chuyên khoa',
                    'notes'             => $ghi_chu,
                ]);
            } catch (Throwable $loi) {
                error_log('[KidCare dat_lich_nhanh] ' . $loi->getMessage());
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Hệ thống tạm thời gián đoạn khi đặt lịch. Vui lòng thử lại sau ít phút.');
            }
        }

        if (!empty($phieu_hen['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DAT_LICH', (string)$phieu_hen['error']);
        }

        if (!$la_chinh_chu) {
            WorkflowStore::recordGuestRateHit($so_dien_thoai, $dia_chi_ip);
        }

        $cac_chan = self::lay_cac_chan_cung_nhom($phieu_hen);
        $tom_tat_bac_si = !empty($danh_sach_bac_si)
            ? implode(' → ', array_map(static fn(array $chan): string => $chan['doctor'] . ' (' . $chan['time_range'] . ')', $cac_chan))
            : ('Nhân viên tự sắp xếp bác sĩ (' . $phieu_hen['time_range'] . ')');

        $xac_nhan_dat_lich = [
            'ho_ten_be'            => (string)$kiem_tra_ten_be['gia_tri'],
            'ngay_sinh_be'         => ClinicService::toVnDate((string)$kiem_tra_ngay_sinh['gia_tri']),
            'gioi_tinh_be'         => $gioi_tinh_be,
            'so_dinh_danh_ca_nhan' => $ma_dinh_danh_be,
            'ho_ten_phu_huynh'     => (string)$kiem_tra_ten_ph['gia_tri'],
            'so_dien_thoai'        => $so_dien_thoai,
            'ngay_hen_kham'        => $phieu_hen['date'],
            'ten_ca_kham'          => $phieu_hen['shift_label'],
            'khung_gio_hien_thi'   => $phieu_hen['time_range'],
            'hinh_thuc_kham'       => $phieu_hen['appointment_type'],
            'tom_tat_bac_si'       => $tom_tat_bac_si,
            'ghi_chu'              => $ghi_chu,
            'nhan_trang_thai'      => 'Đã đặt lịch',
        ];

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'THANH_CONG',
            'Đặt lịch thành công! Đến phòng khám bạn chỉ cần đọc Tên bé & Số điện thoại tại quầy Lễ tân để hoàn tất tiếp nhận.',
            $xac_nhan_dat_lich
        );
    }

    /**
     * [Chức năng 8 | Biểu mẫu 5] Đặt lịch khám cho phụ huynh đã đăng nhập.
     * Hỗ trợ chọn bé đã từng khám xong hoặc nhập thông tin bé mới ngay trên biểu mẫu.
     */
    public static function dat_lich_kham_phu_huynh(string $so_dien_thoai, array $du_lieu): array
    {
        $phu_huynh = self::lay_thong_tin_phu_huynh();
        $ma_phu_huynh = (int)$phu_huynh['ma_nguoi_dung'];

        if ($bi_khoa = WorkflowStore::isUserAccountLocked($so_dien_thoai, $ma_phu_huynh)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'TAI_KHOAN_BI_KHOA', (string)$bi_khoa['reason']);
        }

        $danh_sach_be_da_kham = self::lay_danh_sach_be_da_kham_xong($so_dien_thoai, $ma_phu_huynh);
        $ban_do_be = [];
        foreach ($danh_sach_be_da_kham as $be) {
            $ban_do_be[(int)$be['ma_benh_nhi']] = $be;
        }

        $ma_be_gui_len = self::lay_gia_tri_form($du_lieu, ['ma_benh_nhi', 'child_id']);
        $be_da_chon = null;
        $ten_be_moi = self::lay_gia_tri_form($du_lieu, ['ho_ten_be_moi', 'new_child_name', 'child_name']);
        $ngay_sinh_be_moi = '';
        $gioi_tinh_be_moi = 'Nam';
        $dinh_danh_be_moi = self::lay_gia_tri_form($du_lieu, ['ma_dinh_danh_be_moi', 'new_child_national_id', 'child_national_id']);
        $luu_y_be_moi = self::lay_gia_tri_form($du_lieu, ['luu_y_suc_khoe_be_moi', 'ghi_chu_ho_so', 'new_child_notes']);

        if ($ma_be_gui_len === '' || $ma_be_gui_len === '0' || $ma_be_gui_len === 'moi' || $ma_be_gui_len === 'new') {
            $kiem_tra_ten = BoKiemTraDuLieu::kiem_tra_ho_ten($ten_be_moi, 'Họ tên bé', true);
            if (!$kiem_tra_ten['hop_le']) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_ten['loi'], null, ['ho_ten_be_moi' => $kiem_tra_ten['loi']]);
            }
            $ten_be_moi = (string)$kiem_tra_ten['gia_tri'];

            $kiem_tra_ns = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be(self::lay_gia_tri_form($du_lieu, ['ngay_sinh_be_moi', 'new_child_dob', 'child_dob']));
            if (!$kiem_tra_ns['hop_le']) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', (string)$kiem_tra_ns['loi'], null, ['ngay_sinh_be_moi' => $kiem_tra_ns['loi']]);
            }
            $ngay_sinh_be_moi = (string)$kiem_tra_ns['gia_tri'];
            $gioi_tinh_be_moi = self::chuan_hoa_gioi_tinh(self::lay_gia_tri_form($du_lieu, ['gioi_tinh_be_moi', 'new_child_gender', 'child_gender'], 'Nam'));
        } else {
            $be_da_chon = $ban_do_be[(int)$ma_be_gui_len] ?? null;
            if (!$be_da_chon) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_HOP_LE', 'Vui lòng chọn bé đã từng khám xong hoặc nhập thông tin bé mới.');
            }
        }

        $ngay_kham = self::lay_gia_tri_form($du_lieu, ['ngay_hen_kham', 'booking_date', 'date']);
        $khung_gio = self::lay_gia_tri_form($du_lieu, ['khung_gio_hen', 'slot_time', 'time']);
        if ($ngay_kham === '' || $khung_gio === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn ngày khám và khung giờ dự kiến.');
        }

        $danh_sach_bac_si = self::trich_xuat_danh_sach_bac_si($du_lieu);
        $loai_kham_tho = self::lay_gia_tri_form($du_lieu, ['hinh_thuc_kham', 'appointment_type']);
        $loai_kham_db = $loai_kham_tho !== '' ? AppointmentModel::mapHinhThucKham($loai_kham_tho) : '';
        $co_lich_su_kham = WorkflowStore::hasVisitHistory($so_dien_thoai, $ma_phu_huynh, false);
        $ma_luot_kham_truoc = (int)($du_lieu['ma_luot_kham_truoc'] ?? 0);

        if ($loai_kham_db === 'TAI_KHAM') {
            $co_hen_tai_kham = WorkflowStore::hasScheduledFollowUp($so_dien_thoai, $ma_phu_huynh, $be_da_chon ? (int)$be_da_chon['ma_benh_nhi'] : 0);
            if (!$co_lich_su_kham && !$co_hen_tai_kham) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'CHUA_DU_DIEU_KIEN_TAI_KHAM', 'Hình thức Tái khám chỉ dùng khi bé đã từng khám hoặc có lịch hẹn tái khám từ Bác sĩ.');
            }
            if (empty($danh_sach_bac_si) && $ma_luot_kham_truoc > 0) {
                $id_bs_cu = (int)Database::fetchValue('SELECT ma_bac_si_id FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?', [$ma_luot_kham_truoc], 0);
                if ($id_bs_cu > 0) {
                    $danh_sach_bac_si = [(string)$id_bs_cu];
                }
            }
        } elseif ($loai_kham_db === 'KHAM_THUONG') {
            $danh_sach_bac_si = [];
        } elseif ($loai_kham_db === 'DICH_DANH_BAC_SI') {
            if (empty($danh_sach_bac_si)) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn ít nhất 1 Bác sĩ cho hình thức Đích danh BS.');
            }
        } else {
            $loai_kham_db = !empty($danh_sach_bac_si) ? 'DICH_DANH_BAC_SI' : 'KHAM_THUONG';
        }

        $nhan_hinh_thuc = AppointmentModel::formatHinhThucKham($loai_kham_db);
        $chuyen_khoa = self::lay_gia_tri_form($du_lieu, ['chuyen_khoa', 'specialty']);
        $ghi_chu = self::lay_gia_tri_form($du_lieu, ['ghi_chu', 'notes']);
        $trieu_chung_tho = self::lay_gia_tri_form($du_lieu, ['trieu_chung', 'reason']) ?: ($ghi_chu !== '' ? $ghi_chu : 'Khám Nhi chuyên khoa');
        $trieu_chung = self::cat_gon_trieu_chung($trieu_chung_tho);

        // [E5] Kiểm tra trùng lịch mở cho MỌI bé (cả bé đã khám xong lẫn bé mới chưa khám)
        $ten_be_kiem_tra = $be_da_chon ? (string)$be_da_chon['ho_ten_be'] : $ten_be_moi;
        $ngay_sinh_kiem_tra = $be_da_chon ? (string)$be_da_chon['ngay_sinh_chuan'] : $ngay_sinh_be_moi;
        $ma_be_kiem_tra = $be_da_chon ? (int)$be_da_chon['ma_benh_nhi'] : 0;
        $lich_cu = self::tim_lich_mo_trung_be($so_dien_thoai, $ma_be_kiem_tra, $ten_be_kiem_tra, $ngay_sinh_kiem_tra);
        if ($lich_cu) {
            if (!empty($lich_cu['is_checked_in'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'BE_DANG_TAI_PHONG_KHAM', "Bé {$ten_be_kiem_tra} hiện đã có mặt tại phòng khám hôm nay.");
            }
            $chi_tiet_lich_cu = AppointmentModel::find((int)$lich_cu['id']);
            if ($chi_tiet_lich_cu && empty($chi_tiet_lich_cu['can_customer_modify'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_DOI_LICH', (string)($chi_tiet_lich_cu['modify_lock_reason'] ?: 'Lịch hẹn hiện tại đã khóa thao tác đổi online.'));
            }
            if (empty($du_lieu['xac_nhan_doi_lich']) && empty($du_lieu['confirm_replace'])) {
                $ten_bs = !empty($lich_cu['doctors']) ? implode(', ', $lich_cu['doctors']) : 'Nhân viên tự sắp xếp';
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'TRUNG_LICH_BE',
                    "Bé {$ten_be_kiem_tra} đã có lịch ngày {$lich_cu['date']} ({$lich_cu['slot_label']} · {$ten_bs}). Bạn có muốn đổi sang lịch mới không?",
                    ['trung_lich' => true, 'lich_hien_tai' => $lich_cu]
                );
            }

            try {
                $ket_qua_doi = AppointmentModel::reschedule((int)$lich_cu['id'], $ngay_kham, $khung_gio, [
                    'is_customer'          => true,
                    'allow_change_doctors' => true,
                    'doctors'              => ($loai_kham_db === 'KHAM_THUONG') ? [] : $danh_sach_bac_si,
                    'appointment_type'     => $nhan_hinh_thuc,
                    'specialty'            => $chuyen_khoa,
                    'notes'                => $ghi_chu !== '' ? $ghi_chu : ($lich_cu['notes'] ?? ''),
                ]);
            } catch (Throwable $loi) {
                error_log('[KidCare dat_lich_phu_huynh_reschedule] ' . $loi->getMessage());
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Hệ thống tạm thời gián đoạn khi cập nhật lịch hẹn. Vui lòng thử lại sau ít phút.');
            }
            if (!empty($ket_qua_doi['error'])) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DOI_LICH', (string)$ket_qua_doi['error']);
            }
            $cac_chan_doi = self::lay_cac_chan_cung_nhom($ket_qua_doi);
            NotificationModel::create([
                'user_id'     => $ma_phu_huynh ?: null,
                'phone'       => $so_dien_thoai,
                'role_target' => 'PHU_HUYNH',
                'title'       => 'Đã cập nhật lịch hẹn khám cho ' . $ten_be_kiem_tra,
                'content'     => 'Lịch khám của bé ' . $ten_be_kiem_tra . ' đã được đổi sang ' . (string)($ket_qua_doi['time_range'] ?? $khung_gio) . ' ngày ' . (string)($ket_qua_doi['date'] ?? $ngay_kham) . '.',
                'channel'     => 'Hệ thống',
            ]);
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'THANH_CONG',
                'Đã cập nhật lịch hẹn mới thành công!',
                ['da_thay_the' => true, 'lich_hen' => $ket_qua_doi, 'danh_sach_lich_hen' => $cac_chan_doi]
            );
        }

        try {
            $ket_qua_dat = AppointmentModel::createBookingGroup([
                'patient_id'         => $be_da_chon ? (int)$be_da_chon['ma_benh_nhi'] : 0,
                'allow_placeholder'  => false,
                'patient'            => $be_da_chon ? $be_da_chon['ho_ten_be'] : $ten_be_moi,
                'dob'                => $be_da_chon ? $be_da_chon['ngay_sinh_chuan'] : $ngay_sinh_be_moi,
                'gender'             => $be_da_chon ? $be_da_chon['gioi_tinh'] : $gioi_tinh_be_moi,
                'national_id'        => $be_da_chon ? $be_da_chon['so_dinh_danh_ca_nhan'] : $dinh_danh_be_moi,
                'ghi_chu_ho_so'      => $be_da_chon ? '' : $luu_y_be_moi,
                'parent_name'        => $phu_huynh['ho_va_ten'],
                'parent_user_id'     => $ma_phu_huynh,
                'email'              => $phu_huynh['email_lien_he'],
                'address'            => $phu_huynh['dia_chi'],
                'parent_cccd'        => $phu_huynh['so_cccd'],
                'phone'              => $so_dien_thoai,
                'doctors'            => ($loai_kham_db === 'KHAM_THUONG') ? [] : $danh_sach_bac_si,
                'specialty'          => $chuyen_khoa,
                'date'               => $ngay_kham,
                'time'               => $khung_gio,
                'channel_label'      => 'Cổng Phụ huynh',
                'appointment_type'   => $nhan_hinh_thuc,
                'ma_luot_kham_truoc' => $ma_luot_kham_truoc > 0 ? $ma_luot_kham_truoc : null,
                'reason'             => $trieu_chung,
                'notes'              => $ghi_chu,
            ]);
        } catch (Throwable $loi) {
            error_log('[KidCare dat_lich_phu_huynh] ' . $loi->getMessage());
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Hệ thống tạm thời gián đoạn khi đặt lịch. Vui lòng thử lại sau ít phút.');
        }

        if (!empty($ket_qua_dat['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DAT_LICH', (string)$ket_qua_dat['error']);
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'THANH_CONG',
            'Đặt lịch thành công! Lịch hẹn đã có hiệu lực ngay.',
            [
                'lich_hen'           => $ket_qua_dat,
                'danh_sach_lich_hen' => $ket_qua_dat['group_appointments'] ?? [$ket_qua_dat],
            ]
        );
    }

    /**
     * [Chức năng 9 | Biểu mẫu 9] Lấy & lọc danh sách lịch hẹn của phụ huynh theo bé và trạng thái.
     * Bảng truy vấn: phieu_hen_kham (qua AppointmentModel::byPhone()).
     */
    public static function lay_danh_sach_lich_hen(string $so_dien_thoai, array $bo_loc = []): array
    {
        $tat_ca_lich = AppointmentModel::byPhone($so_dien_thoai);
        $loc_be_id = (int)($bo_loc['be_id'] ?? $bo_loc['child_id'] ?? 0);
        $loc_trang_thai = strtolower(trim((string)($bo_loc['trang_thai'] ?? $bo_loc['status'] ?? '')));

        $ket_qua = [];
        foreach ($tat_ca_lich as $lich) {
            $trang_thai_goc = strtolower(trim((string)($lich['workflow_status'] ?? '')));
            if (in_array($trang_thai_goc, ['da_dat_lich', 'chua_den', 'cho_kham', 'dang_kham', 'cho_thanh_toan', 'pending', 'waiting'], true)) {
                $dang_trong_luong_kham = in_array($trang_thai_goc, ['dang_kham', 'cho_thanh_toan'], true);
                $trang_thai_hien_thi = 'da_dat_lich';
                $nhan_trang_thai = 'Đã đặt lịch';
                $duoc_phep_sua = !$dang_trong_luong_kham && !empty($lich['can_customer_modify']);
                $ly_do_khoa_sua = $dang_trong_luong_kham
                    ? 'Bé đang trong quy trình khám, không thể đổi hoặc hủy lịch.'
                    : (string)($lich['modify_lock_reason'] ?? '');
            } elseif (in_array($trang_thai_goc, ['da_huy', 'da_huy_luot', 'khach_vang_mat', 'cancelled'], true)) {
                $dang_trong_luong_kham = false;
                $trang_thai_hien_thi = 'da_huy';
                $nhan_trang_thai = 'Đã hủy';
                $duoc_phep_sua = false;
                $ly_do_khoa_sua = '';
            } else {
                continue;
            }

            if ($loc_be_id > 0 && (int)($lich['patient_id'] ?? 0) !== $loc_be_id) {
                continue;
            }
            if ($loc_trang_thai !== '' && $loc_trang_thai !== 'tat_ca' && $loc_trang_thai !== 'all' && $trang_thai_hien_thi !== $loc_trang_thai) {
                continue;
            }

            $ket_qua[] = [
                'ma_phieu_hen'       => (int)($lich['db_id'] ?? 0),
                'ma_dat_lich'        => (string)($lich['id'] ?? ''),
                'ma_nhom_dat_lich'   => (string)($lich['booking_group'] ?? ''),
                'ma_benh_nhi'        => (int)($lich['patient_id'] ?? 0),
                'ho_ten_be'          => (string)($lich['patient'] ?? ''),
                'ngay_sinh_be'       => (string)($lich['dob_vn'] ?? ''),
                'gioi_tinh_be'       => (string)($lich['gender'] ?? 'Nam'),
                'ma_bac_si'          => (int)($lich['doctor_id'] ?? 0),
                'ten_bac_si'         => (string)($lich['doctor'] ?? ''),
                'ten_buong_kham'     => (string)($lich['room'] ?? ''),
                'hinh_thuc_kham'     => (string)($lich['appointment_type'] ?? ''),
                'kenh_dat_lich'      => (string)($lich['channel_label'] ?? $lich['type'] ?? 'Cổng Phụ huynh'),
                'ngay_hen_kham'      => (string)($lich['date'] ?? ''),
                'ngay_hen_chuan'     => (string)($lich['date_iso'] ?? ''),
                'khung_gio_hen'      => (string)($lich['time'] ?? ''),
                'khung_gio_hien_thi' => (string)($lich['time_range'] ?? ''),
                'ten_ca_kham'        => (string)($lich['shift_label'] ?? ''),
                'trieu_chung'        => (string)($lich['reason'] ?? ''),
                'ghi_chu_khach_hang' => (string)($lich['customer_note'] ?? $lich['notes'] ?? ''),
                'ly_do_huy'          => (string)($lich['cancel_reason'] ?? ''),
                'trang_thai_goc'     => $trang_thai_goc,
                'trang_thai'         => $trang_thai_hien_thi,
                'nhan_trang_thai'    => $nhan_trang_thai,
                'dang_trong_kham'    => $dang_trong_luong_kham,
                'duoc_phep_sua_huy'  => $duoc_phep_sua,
                'ly_do_khoa_sua_huy' => $ly_do_khoa_sua,
            ];
        }

        return $ket_qua;
    }

    /**
     * [Chức năng 9 | Biểu mẫu 6] Đổi ngày giờ lịch hẹn (chỉ được đổi trước giờ khám >= 60 phút).
     * Bảng tác động: phieu_hen_kham (UPDATE qua AppointmentModel::reschedule()).
     */
    public static function doi_lich_hen(string $so_dien_thoai, array $du_lieu): array
    {
        $ma_phieu = self::lay_gia_tri_form($du_lieu, ['ma_phieu_hen', 'id']);
        $phieu_hen = AppointmentModel::find($ma_phieu);
        if (!$phieu_hen || ($phieu_hen['phone'] ?? '') !== $so_dien_thoai) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY', 'Không tìm thấy lịch hẹn.');
        }

        if (in_array($phieu_hen['workflow_status'] ?? '', ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_DOI_LICH', 'Bé đang trong quy trình khám, không thể đổi lịch.');
        }

        $tuy_chon = ['is_customer' => true];
        if (array_key_exists('ghi_chu', $du_lieu) || array_key_exists('notes', $du_lieu)) {
            $tuy_chon['notes'] = self::lay_gia_tri_form($du_lieu, ['ghi_chu', 'notes']);
        }

        $ngay_moi = self::lay_gia_tri_form($du_lieu, ['ngay_hen_moi', 'ngay_kham', 'date']);
        $gio_moi = self::lay_gia_tri_form($du_lieu, ['khung_gio_moi', 'khung_gio', 'time']);

        $ket_qua = AppointmentModel::reschedule($ma_phieu, $ngay_moi, $gio_moi, $tuy_chon);
        if (!empty($ket_qua['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DOI_LICH', (string)$ket_qua['error']);
        }

        // [F9] Gửi thông báo xác nhận đổi lịch về chuông Phụ huynh
        NotificationModel::create([
            'user_id'     => getActiveCustomerId() ?: null,
            'phone'       => $so_dien_thoai,
            'role_target' => 'PHU_HUYNH',
            'title'       => 'Đã đổi lịch hẹn khám cho ' . (string)($ket_qua['patient'] ?? $phieu_hen['patient'] ?? 'bé'),
            'content'     => 'Lịch khám mới đã được cập nhật sang ' . (string)($ket_qua['time_range'] ?? $gio_moi) . ' ngày ' . (string)($ket_qua['date'] ?? $ngay_moi) . '.',
            'channel'     => 'Hệ thống',
        ]);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'DOI_LICH_THANH_CONG', 'Đã đổi lịch hẹn thành công.', $ket_qua);
    }

    /**
     * [Chức năng 9 | Biểu mẫu 7] Hủy lịch hẹn (bắt buộc nhập lý do hủy, trước giờ khám >= 60 phút).
     * Bảng tác động: phieu_hen_kham (UPDATE trang_thai_lich_hen = 'DA_HUY').
     */
    public static function huy_lich_hen(string $so_dien_thoai, array $du_lieu): array
    {
        $ma_phieu = self::lay_gia_tri_form($du_lieu, ['ma_phieu_hen', 'id']);
        $ly_do_huy = self::lay_gia_tri_form($du_lieu, ['ly_do_huy', 'reason']);

        $phieu_hen = AppointmentModel::find($ma_phieu);
        if (!$phieu_hen || ($phieu_hen['phone'] ?? '') !== $so_dien_thoai) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY', 'Không tìm thấy lịch hẹn.');
        }

        if (in_array($phieu_hen['workflow_status'] ?? '', ['dang_kham', 'cho_thanh_toan', 'da_thanh_toan'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_HUY_LICH', 'Bé đang trong quy trình khám, không thể hủy lịch.');
        }

        if ($ly_do_huy === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'THIEU_LY_DO_HUY', 'Vui lòng nhập Lý do hủy lịch hẹn (*).', null, ['ly_do_huy' => 'Bắt buộc nhập lý do hủy.']);
        }

        $ket_qua = AppointmentModel::cancel($ma_phieu, $ly_do_huy, [
            'is_customer'    => true,
            'actor'          => 'customer',
            'require_reason' => true,
        ]);
        if (!empty($ket_qua['error'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HUY_LICH', (string)$ket_qua['error']);
        }

        // [F9] Gửi thông báo xác nhận hủy lịch về chuông Phụ huynh
        NotificationModel::create([
            'user_id'     => getActiveCustomerId() ?: null,
            'phone'       => $so_dien_thoai,
            'role_target' => 'PHU_HUYNH',
            'title'       => 'Đã hủy lịch hẹn khám của ' . (string)($phieu_hen['patient'] ?? 'bé'),
            'content'     => 'Lịch hẹn ' . (string)($phieu_hen['time_range'] ?? '') . ' ngày ' . (string)($phieu_hen['date'] ?? '') . ' đã được hủy. Lý do: ' . $ly_do_huy . '.',
            'channel'     => 'Hệ thống',
        ]);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'HUY_LICH_THANH_CONG', 'Đã hủy lịch hẹn thành công.', $ket_qua);
    }

    /**
     * [Chức năng 9 | Biểu mẫu 8] Bổ sung ghi chú gửi bác sĩ và lễ tân trước giờ khám.
     * Bảng tác động: phieu_hen_kham (UPDATE), benh_an_dien_tu_emr (UPDATE), thong_bao (INSERT gửi LE_TAN).
     */
    public static function bo_sung_ghi_chu_lich_hen(string $so_dien_thoai, array $du_lieu): array
    {
        $ma_phieu = self::lay_gia_tri_form($du_lieu, ['ma_phieu_hen', 'id']);
        $ghi_chu_moi = self::lay_gia_tri_form($du_lieu, ['ghi_chu', 'notes']);
        if ($ghi_chu_moi === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'THIEU_GHI_CHU', 'Vui lòng nhập nội dung ghi chú muốn bổ sung.');
        }

        $phieu_hen = AppointmentModel::find($ma_phieu);
        if (!$phieu_hen || ($phieu_hen['phone'] ?? '') !== $so_dien_thoai) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY', 'Không tìm thấy lịch hẹn.');
        }

        $kiem_tra_quyen_sua = WorkflowStore::canCustomerModifyAppointment(
            (string)$phieu_hen['workflow_status'],
            (string)$phieu_hen['date_iso'],
            (string)$phieu_hen['time'],
            BoKiemTraDuLieu::PHUT_TOI_THIEU_TRUOC_HEN_DE_KHACH_SUA
        );
        if (empty($kiem_tra_quyen_sua['allowed'])) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_CAP_NHAT', (string)$kiem_tra_quyen_sua['reason']);
        }

        $ghi_chu_gop = self::gop_ghi_chu_chong_lap((string)($phieu_hen['notes'] ?? ''), $ghi_chu_moi);
        $ma_nhom = trim((string)($phieu_hen['booking_group'] ?? ''));
        $thoi_diem_hien_tai = date('Y-m-d H:i:s');

        $danh_sach_id = $ma_nhom !== ''
            ? array_map(
                static fn(array $dong): int => (int)$dong['ma_phieu_hen_id'],
                Database::fetchAll("SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen <> 'DA_HUY'", [$ma_nhom])
            )
            : [(int)$phieu_hen['db_id']];

        foreach ($danh_sach_id as $id_phieu) {
            Database::execute(
                'UPDATE phieu_hen_kham SET ghi_chu_khach_hang = ?, co_khach_vua_cap_nhat = 1, thoi_diem_cap_nhat = ? WHERE ma_phieu_hen_id = ?',
                [$ghi_chu_gop, $thoi_diem_hien_tai, $id_phieu]
            );
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET ghi_chu_khach_hang = ? WHERE ma_phieu_hen_id = ? AND trang_thai_ca <> 'HOAN_TAT'",
                [$ghi_chu_gop, $id_phieu]
            );
            WorkflowStore::patchMeta('wf_appt_' . $id_phieu, [
                'customer_updated_at'   => date('d/m/Y H:i'),
                'customer_updated_note' => true,
            ]);
        }

        NotificationModel::create([
            'title'       => 'Phụ huynh vừa bổ sung ghi chú lịch hẹn',
            'content'     => 'Phụ huynh bé ' . ($phieu_hen['patient'] ?? '') . ' (' . $so_dien_thoai . ' · ' . ($phieu_hen['date'] ?? '') . ' ' . ($phieu_hen['time'] ?? '') . ') bổ sung ghi chú: ' . $ghi_chu_moi,
            'channel'     => 'Hệ thống',
            'role_target' => 'LE_TAN',
            'phone'       => null,
            'user_id'     => null,
        ]);
        WorkflowStore::bumpSyncTick('customer_note_updated');

        return BoKiemTraDuLieu::tao_ket_qua(true, 'CAP_NHAT_GHI_CHU_THANH_CONG', 'Đã lưu ghi chú gửi bác sĩ & lễ tân.', ['ghi_chu' => $ghi_chu_gop]);
    }

    /* =========================================================================
     * NHÓM D: MÀN HÌNH GỘP LỊCH SỬ KHÁM & HÓA ĐƠN KÈM MÃ VIETQR (CHỨC NĂNG 11)
     * ========================================================================= */

    /**
     * [Chức năng 11] Lấy toàn bộ Lịch sử khám gộp Hóa đơn viện phí (đủ 7 nhóm thông tin theo Đặc tả 3.6).
     * Hiển thị cả lượt khám HOAN_TAT đang CHO_THANH_TOAN (tự sinh mã VietQR) lẫn DA_THANH_TOAN / DA_HOAN_TIEN.
     */
    public static function lay_lich_su_kham_va_hoa_don(string $so_dien_thoai, int $ma_phu_huynh = 0): array
    {
        $cac_luot_kham = Database::fetchAll(
            "SELECT e.*, b.ho_va_ten_cua_be, u.ho_va_ten AS ten_bac_si,
                    ck.ten_chuyen_khoa, pk.ten_buong_kham, ph.trieu_chung_ban_dau
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa_id = bs.ma_chuyen_khoa_id
             JOIN buong_kham pk ON pk.ma_buong_kham_id = e.ma_buong_kham_id
             LEFT JOIN phieu_hen_kham ph ON ph.ma_phieu_hen_id = e.ma_phieu_hen_id
             WHERE (b.so_dien_thoai_tra_cuu = ? OR (? > 0 AND b.ma_phu_huynh_nguoi_dung_id = ?))
               AND e.la_du_thao_nhap = 0
               AND e.trang_thai_ca = 'HOAN_TAT'
             ORDER BY e.thoi_diem_kham DESC, e.ma_benh_an_id DESC",
            [$so_dien_thoai, $ma_phu_huynh, $ma_phu_huynh]
        );

        $danh_sach_gop = [];
        $tong_da_chi_tieu = 0.0;
        $tong_cho_thanh_toan = 0.0;
        if (empty($cac_luot_kham)) {
            return [
                'danh_sach'           => [],
                'tong_da_chi_tieu'    => 0.0,
                'tong_cho_thanh_toan' => 0.0,
            ];
        }

        // Khử N+1: nạp theo lô toàn bộ dịch vụ, thuốc và hóa đơn của các lượt khám bằng WHERE IN (...)
        $ds_ma_benh_an = array_values(array_unique(array_map(
            static fn(array $d): int => (int)$d['ma_benh_an_id'],
            $cac_luot_kham
        )));
        $ds_ma_nhom_kham = array_values(array_unique(array_filter(array_map(
            static fn(array $d): string => trim((string)($d['ma_nhom_kham'] ?? '')),
            $cac_luot_kham
        ))));
        $cho_giu_ba = implode(',', array_fill(0, count($ds_ma_benh_an), '?'));

        $dv_theo_benh_an = [];
        $tat_ca_dv = Database::fetchAll(
            "SELECT c.ma_benh_an_id, c.ket_qua_xet_nghiem_test, c.so_luong_thuc_hien,
                    c.don_gia_tai_thoi_diem_kham, c.thanh_tien_dich_vu,
                    d.ten_dich_vu_ky_thuat, d.nhom_dich_vu
             FROM chi_dinh_dich_vu c
             JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
             WHERE c.ma_benh_an_id IN ({$cho_giu_ba}) AND c.trang_thai_thuc_hien <> 'DA_HUY'",
            $ds_ma_benh_an
        );
        foreach ($tat_ca_dv as $dich_vu) {
            $dv_theo_benh_an[(int)$dich_vu['ma_benh_an_id']][] = $dich_vu;
        }

        $thuoc_theo_benh_an = [];
        $tat_ca_thuoc = Database::fetchAll(
            "SELECT dt.ma_benh_an_id, ct.so_luong_cap_phat, ct.don_gia_tai_thoi_diem_ke,
                    ct.thanh_tien_dong_thuoc, ct.lieu_uong_mot_lan_tinh_ml,
                    ct.tan_suat_uong_trong_ngay, ct.duoc_chon_mua,
                    t.ten_biet_duoc_thuong_mai, t.don_vi_tinh, t.gia_ban_le_niem_yet
             FROM chi_tiet_don_thuoc ct
             JOIN don_thuoc_dien_tu dt ON dt.ma_don_thuoc_id = ct.ma_don_thuoc_id
             JOIN danh_muc_thuoc t ON t.ma_thuoc_id = ct.ma_thuoc_id
             WHERE dt.ma_benh_an_id IN ({$cho_giu_ba})",
            $ds_ma_benh_an
        );
        foreach ($tat_ca_thuoc as $thuoc) {
            $thuoc_theo_benh_an[(int)$thuoc['ma_benh_an_id']][] = $thuoc;
        }

        $dk_hoa_don = "ma_benh_an_id IN ({$cho_giu_ba})";
        $tham_so_hd = $ds_ma_benh_an;
        if (!empty($ds_ma_nhom_kham)) {
            $cho_giu_nhom = implode(',', array_fill(0, count($ds_ma_nhom_kham), '?'));
            $dk_hoa_don .= " OR ma_nhom_kham IN ({$cho_giu_nhom})";
            $tham_so_hd = array_merge($tham_so_hd, $ds_ma_nhom_kham);
        }
        $tat_ca_hoa_don = Database::fetchAll(
            "SELECT ma_hoa_don_id, ma_benh_an_id, ma_nhom_kham, ma_dinh_danh_hoa_don,
                    trang_thai_thanh_toan, hinh_thuc_thanh_toan, tien_kham_bac_si,
                    tien_dich_vu_ky_thuat, tien_thuoc_phong_kham, tong_tien_phai_thanh_toan,
                    tien_hoan_tra, thoi_diem_xac_nhan_thu_tien
             FROM hoa_don_vien_phi
             WHERE trang_thai_thanh_toan <> 'DA_HUY' AND ({$dk_hoa_don})
             ORDER BY ma_hoa_don_id DESC",
            $tham_so_hd
        );
        $hd_theo_benh_an = [];
        $hd_theo_nhom = [];
        foreach ($tat_ca_hoa_don as $hd_dong) {
            $id_ba = (int)($hd_dong['ma_benh_an_id'] ?? 0);
            if ($id_ba > 0 && !isset($hd_theo_benh_an[$id_ba])) {
                $hd_theo_benh_an[$id_ba] = $hd_dong;
            }
            $nhom_hd = trim((string)($hd_dong['ma_nhom_kham'] ?? ''));
            if ($nhom_hd !== '' && !isset($hd_theo_nhom[$nhom_hd])) {
                $hd_theo_nhom[$nhom_hd] = $hd_dong;
            }
        }

        // Khử trùng cộng dồn hóa đơn khi 1 nhóm khám nhiều bác sĩ dùng chung 1 mã hóa đơn
        $hoa_don_da_cong_tong = [];

        foreach ($cac_luot_kham as $dong) {
            $ma_benh_an = (int)$dong['ma_benh_an_id'];

            // Nhóm 4: Danh sách & kết quả dịch vụ xét nghiệm / siêu âm
            $cac_dich_vu = $dv_theo_benh_an[$ma_benh_an] ?? [];
            $danh_sach_xet_nghiem = array_map(static fn(array $dich_vu): array => [
                'ten_dich_vu'  => (string)$dich_vu['ten_dich_vu_ky_thuat'],
                'ket_qua'      => (string)($dich_vu['ket_qua_xet_nghiem_test'] ?: 'Đã thực hiện'),
                'muc_canh_bao' => stripos((string)$dich_vu['ket_qua_xet_nghiem_test'], 'dương tính') !== false ? 'duong_tinh' : 'binh_thuong',
                'chi_so_chuan' => ($dich_vu['nhom_dich_vu'] === 'Cận lâm sàng') ? 'Âm tính / Bình thường' : 'Hoàn tất',
                'so_luong'     => max(1, (int)($dich_vu['so_luong_thuc_hien'] ?? 1)),
                'don_gia'      => (float)($dich_vu['don_gia_tai_thoi_diem_kham'] ?? 0),
                'thanh_tien'   => (float)($dich_vu['thanh_tien_dich_vu'] ?? 0),
            ], $cac_dich_vu);

            // Nhóm 5: Danh sách thuốc đã kê
            $cac_thuoc = $thuoc_theo_benh_an[$ma_benh_an] ?? [];
            $danh_sach_thuoc = array_map(static function (array $thuoc): array {
                $so_luong = max(1, (int)($thuoc['so_luong_cap_phat'] ?? 1));
                $thanh_tien = (float)($thuoc['thanh_tien_dong_thuoc'] ?? 0);
                $don_gia = (float)($thuoc['don_gia_tai_thoi_diem_ke'] ?? 0);
                if ($don_gia <= 0) {
                    $don_gia = $thanh_tien > 0 ? round($thanh_tien / $so_luong) : (float)($thuoc['gia_ban_le_niem_yet'] ?? 0);
                }
                if ($thanh_tien <= 0 && $don_gia > 0) {
                    $thanh_tien = $don_gia * $so_luong;
                }
                return [
                    'ten_thuoc'     => (string)$thuoc['ten_biet_duoc_thuong_mai'],
                    'lieu_dung'     => (string)($thuoc['lieu_uong_mot_lan_tinh_ml'] ?? ''),
                    'cach_uong'     => (string)($thuoc['tan_suat_uong_trong_ngay'] ?? ''),
                    'so_luong_text' => $so_luong . ' ' . (string)$thuoc['don_vi_tinh'],
                    'so_luong'      => $so_luong,
                    'don_vi_tinh'   => (string)$thuoc['don_vi_tinh'],
                    'don_gia'       => $don_gia,
                    'thanh_tien'    => $thanh_tien,
                    'duoc_chon_mua' => !empty($thuoc['duoc_chon_mua']),
                ];
            }, $cac_thuoc);

            // Nhóm 7: Chi tiết hóa đơn 3 khoản + mã VietQR nếu đang chờ thanh toán
            $ma_nhom_kham = trim((string)($dong['ma_nhom_kham'] ?? ''));
            $hoa_don_db = $hd_theo_benh_an[$ma_benh_an]
                ?? ($ma_nhom_kham !== '' ? ($hd_theo_nhom[$ma_nhom_kham] ?? null) : null);

            $hoa_don = null;
            $ma_vietqr = null;
            $da_thanh_toan = false;
            if ($hoa_don_db) {
                $trang_thai_hd = (string)$hoa_don_db['trang_thai_thanh_toan'];
                $tien_kham = (float)$hoa_don_db['tien_kham_bac_si'];
                $tien_dv = (float)$hoa_don_db['tien_dich_vu_ky_thuat'];
                $tien_thuoc = (float)$hoa_don_db['tien_thuoc_phong_kham'];
                $tong_tien = ($trang_thai_hd === 'CHO_THANH_TOAN')
                    ? ($tien_kham + $tien_dv + $tien_thuoc)
                    : (float)$hoa_don_db['tong_tien_phai_thanh_toan'];
                $tien_hoan = (float)$hoa_don_db['tien_hoan_tra'];
                $da_thanh_toan = in_array($trang_thai_hd, ['DA_THANH_TOAN', 'CHO_DUYET_HOAN', 'DA_HOAN_TIEN'], true);

                $hinh_thuc_tt = match ((string)($hoa_don_db['hinh_thuc_thanh_toan'] ?? 'VIETQR_CHUYEN_KHOAN')) {
                    'TIEN_MAT_TAI_QUAY' => 'Tiền mặt tại quầy',
                    'THE_NGAN_HANG'     => 'Thẻ ngân hàng',
                    default             => 'Chuyển khoản VietQR',
                };

                $ma_dinh_danh_hd = (string)$hoa_don_db['ma_dinh_danh_hoa_don'];
                $hoa_don = [
                    'ma_hoa_don'           => $ma_dinh_danh_hd,
                    'tien_kham_bac_si'     => $tien_kham,
                    'tien_dich_vu'         => $tien_dv,
                    'tien_thuoc'           => $tien_thuoc,
                    'tong_tien_phai_tra'   => $tong_tien,
                    'tien_hoan_tra'        => $tien_hoan,
                    'hinh_thuc_thanh_toan' => $trang_thai_hd === 'CHO_THANH_TOAN' ? 'Chờ thanh toán' : $hinh_thuc_tt,
                    'trang_thai_csdl'      => $trang_thai_hd,
                    'trang_thai'           => $trang_thai_hd === 'CHO_THANH_TOAN' ? 'cho_thanh_toan' : ($trang_thai_hd === 'DA_HOAN_TIEN' ? 'da_hoan_tien' : 'da_thanh_toan'),
                    'nhan_trang_thai'      => self::nhan_trang_thai_hoa_don($trang_thai_hd),
                    'thoi_diem_thanh_toan' => !empty($hoa_don_db['thoi_diem_xac_nhan_thu_tien'])
                        ? ClinicService::formatVnDateTime((string)$hoa_don_db['thoi_diem_xac_nhan_thu_tien'])
                        : '',
                ];

                $chua_cong = !isset($hoa_don_da_cong_tong[$ma_dinh_danh_hd]);
                if ($chua_cong) {
                    $hoa_don_da_cong_tong[$ma_dinh_danh_hd] = true;
                }

                if ($trang_thai_hd === 'CHO_THANH_TOAN') {
                    if ($chua_cong) {
                        $tong_cho_thanh_toan += $tong_tien;
                    }
                    $ma_vietqr = self::tao_thong_tin_vietqr($hoa_don);
                } elseif ($da_thanh_toan && $chua_cong) {
                    $tong_da_chi_tieu += max(0.0, $tong_tien - $tien_hoan);
                }
            }

            $danh_sach_gop[] = [
                'ma_dot_kham'        => (string)$dong['ma_dinh_danh_dot_kham'],
                'ma_benh_an'         => $ma_benh_an,
                'ma_benh_nhi'        => (int)$dong['ma_benh_nhi_id'],
                'ma_bac_si'          => (int)$dong['ma_bac_si_id'],
                'ngay_kham'          => ClinicService::toVnDate(substr((string)$dong['thoi_diem_kham'], 0, 10)),
                'ho_ten_be'          => (string)$dong['ho_va_ten_cua_be'],
                'ten_bac_si'         => (string)$dong['ten_bac_si'],
                'chuyen_khoa'        => (string)$dong['ten_chuyen_khoa'],
                'buong_kham'         => (string)$dong['ten_buong_kham'],
                // Nhóm 1: 5 chỉ số sức khỏe lúc khám
                'chi_so_sinh_hieu'   => [
                    'can_nang_kg'     => $dong['can_nang_thuc_te_kg'] !== null ? (float)$dong['can_nang_thuc_te_kg'] : null,
                    'chieu_cao_cm'    => $dong['chieu_cao_cm'] !== null ? (float)$dong['chieu_cao_cm'] : null,
                    'nhiet_do_c'      => $dong['than_nhiet_do_c'] !== null ? (float)$dong['than_nhiet_do_c'] : null,
                    'nhip_tho'        => $dong['nhip_tho'] !== null ? (int)$dong['nhip_tho'] : null,
                    'chi_so_oxy_spo2' => self::tach_spo2_tu_chi_so_mo_rong($dong['chi_so_mo_rong'] ?? null),
                ],
                // Nhóm 2: Triệu chứng lúc đến khám
                'trieu_chung'        => (string)($dong['trieu_chung_lam_sang'] ?: ($dong['trieu_chung_ban_dau'] ?: 'Khám nhi chuyên khoa')),
                // Nhóm 3: Kết luận chẩn đoán & lời dặn bác sĩ
                'ket_luan_chan_doan' => (string)$dong['ket_luan_chan_doan'],
                'loi_dan_bac_si'     => (string)($dong['loi_dan_do_bac_si'] ?: 'Theo dõi nhiệt độ và cho bé uống đủ nước.'),
                // Nhóm 4, 5, 6, 7
                'ket_qua_xet_nghiem' => $danh_sach_xet_nghiem,
                'don_thuoc'          => $danh_sach_thuoc,
                'ngay_tai_kham'      => !empty($dong['ngay_hen_tai_kham']) ? ClinicService::toVnDate((string)$dong['ngay_hen_tai_kham']) : 'Không hẹn tái khám',
                'hoa_don'            => $hoa_don,
                'da_thanh_toan'      => $da_thanh_toan,
                'ma_vietqr'          => $ma_vietqr,
            ];
        }

        return [
            'danh_sach'           => $danh_sach_gop,
            'tong_da_chi_tieu'    => $tong_da_chi_tieu,
            'tong_cho_thanh_toan' => $tong_cho_thanh_toan,
        ];
    }

    /* =========================================================================
     * NHÓM E: THÔNG BÁO PHỤ HUYNH (CHỨC NĂNG 12)
     * ========================================================================= */

    /**
     * [Chức năng 12] Lấy danh sách thông báo dành riêng cho phụ huynh (ẩn thông báo nội bộ nhân viên).
     */
    public static function lay_danh_sach_thong_bao(string $so_dien_thoai, int $ma_phu_huynh = 0): array
    {
        $danh_sach_goc = NotificationModel::all($so_dien_thoai, $ma_phu_huynh);
        $ket_qua = [];

        foreach ($danh_sach_goc as $muc) {
            $noi_dung_ghep = mb_strtolower(($muc['title'] ?? '') . ' ' . ($muc['content'] ?? ''), 'UTF-8');
            if (str_contains($noi_dung_ghep, 'lịch') || str_contains($noi_dung_ghep, 'hẹn') || str_contains($noi_dung_ghep, 'tái khám')) {
                $loai = 'lich_hen';
                $bieu_tuong = 'calendar-check';
                $duong_dan = 'index.php?page=customer&action=tai_khoan&tab=lich_hen';
                $nhan_nut = 'Xem lịch hẹn';
            } elseif (str_contains($noi_dung_ghep, 'hóa đơn') || str_contains($noi_dung_ghep, 'thanh toán') || str_contains($noi_dung_ghep, 'kết quả') || str_contains($noi_dung_ghep, 'thuốc')) {
                $loai = 'lich_su_hoa_don';
                $bieu_tuong = 'receipt';
                $duong_dan = 'index.php?page=customer&action=tai_khoan&tab=lich_su';
                $nhan_nut = 'Xem Lịch sử khám & Hóa đơn';
            } else {
                $loai = 'he_thong';
                $bieu_tuong = 'bell';
                $duong_dan = 'index.php?page=customer&action=thong_bao';
                $nhan_nut = 'Xem thêm';
            }

            $ket_qua[] = [
                'ma_thong_bao'   => (int)($muc['id'] ?? 0),
                'tieu_de'        => (string)($muc['title'] ?? ''),
                'noi_dung'       => (string)($muc['content'] ?? ''),
                'kenh_gui'       => (string)($muc['channel'] ?? 'Hệ thống'),
                'da_doc'         => !empty($muc['is_read']),
                'thoi_gian'      => (string)($muc['time'] ?? ''),
                'phan_loai'      => $loai,
                'bieu_tuong'     => $bieu_tuong,
                'duong_dan'      => $duong_dan,
                'nhan_hanh_dong' => $nhan_nut,
            ];
        }

        return $ket_qua;
    }

    /**
     * [Chức năng 12] Đánh dấu đã đọc 1 thông báo (có kiểm tra chống IDOR) hoặc tất cả thông báo.
     */
    public static function danh_dau_da_doc_thong_bao(string $so_dien_thoai, int $ma_phu_huynh, int $ma_thong_bao = 0): array
    {
        if ($ma_thong_bao <= 0) {
            NotificationModel::markAllRead($so_dien_thoai, $ma_phu_huynh);
            return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Đã đánh dấu tất cả thông báo là đã đọc.');
        }

        $thong_bao = NotificationModel::find($ma_thong_bao);
        $dung_chu_so_huu = $thong_bao && (
            (($thong_bao['phone'] ?? '') !== '' && $thong_bao['phone'] === $so_dien_thoai)
            || ($ma_phu_huynh > 0 && (int)($thong_bao['user_id'] ?? 0) === $ma_phu_huynh)
        );
        $vai_tro_nhan = strtoupper((string)($thong_bao['role_target'] ?? 'ALL'));
        $la_thong_bao_khach = in_array($vai_tro_nhan, ['', 'ALL', 'PHU_HUYNH', 'CUSTOMER'], true);

        if (!$dung_chu_so_huu || !$la_thong_bao_khach) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY', 'Không tìm thấy thông báo hợp lệ.');
        }

        NotificationModel::markRead($ma_thong_bao);
        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Đã đánh dấu đã đọc.');
    }

    /* =========================================================================
     * NHÓM F: TRỢ LÝ ẢO CHỈ HỎI ĐÁP (CHỨC NĂNG 7 | BIỂU MẪU 12)
     * ========================================================================= */

    /**
     * [Chức năng 7 | Biểu mẫu 12] Xử lý nhắn tin hỏi đáp triệu chứng & giờ làm việc với Trợ lý ảo.
     * Đã loại bỏ hoàn toàn đặt lịch tự động 6 bước theo Đặc tả 3.7.
     */
    public static function xu_ly_tin_nhan_tro_ly_ao(string $khoa_phien, string $noi_dung_tho, bool $da_dang_nhap = true): array
    {
        $noi_dung = trim($noi_dung_tho);
        if ($noi_dung === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'THIEU_NOI_DUNG', 'Vui lòng nhập triệu chứng hoặc câu hỏi của phụ huynh.');
        }

        ClinicService::appendAiChatMessage($khoa_phien, 'user', $noi_dung);

        $chuoi_thuong = mb_strtolower($noi_dung, 'UTF-8');
        $chuoi_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($noi_dung);
        $cau_tra_loi = null;
        $la_cap_cuu = false;

        // [J6] Ưu tiên số 1: Nhận diện đầy đủ dấu hiệu & biến thể cấp cứu nhi khoa
        $dau_hieu_co_dau = ['ngất', 'lịm đi', 'bất tỉnh', 'không tỉnh', 'mê man', 'hôn mê'];
        foreach ($dau_hieu_co_dau as $tu_co_dau) {
            if (str_contains($chuoi_thuong, $tu_co_dau)) {
                $la_cap_cuu = true;
                break;
            }
        }
        if (!$la_cap_cuu) {
            $dau_hieu_cap_cuu = [
                'kho tho', 'khong tho', 'ngung tho', 'ngung tim', 'tho rit', 'tho nhanh', 'rut lom long nguc',
                'tim tai', 'tim moi', 'moi tim', 'da tim', 'tim dau chi', 'co giat', 'dong kinh',
                'li bi', 'bat tinh', 'khong tinh', 'khong phan ung', 'me man', 'hon me', 'khong danh thuc',
                'ngat xiu', 'lim di', 'ngo doc', 'uong nham', 'hoc di vat', 'sac sua',
                'chay mau nhieu', 'oi ra mau', 'non ra mau', 'chan thuong dau', 'bong nang',
                'sot 40', 'sot 41', 'sot 42', 'cap cuu',
            ];
            foreach ($dau_hieu_cap_cuu as $tu_khoa) {
                if (str_contains($chuoi_khong_dau, $tu_khoa)) {
                    $la_cap_cuu = true;
                    break;
                }
            }
            // Hỗ trợ gõ không dấu "be ngat" nhưng không bắt nhầm "ngat mui" (ngạt mũi)
            if (!$la_cap_cuu && preg_match('/\bngat\b/u', $chuoi_khong_dau) && !str_contains($chuoi_khong_dau, 'ngat mui')) {
                $la_cap_cuu = true;
            }
        }

        if ($la_cap_cuu) {
            $tong_dai = (string)(ClinicService::getSettings()['phone'] ?? '1900 8668');
            $cau_tra_loi = "⚠️ CẢNH BÁO CẤP CỨU NHI KHOA: Các dấu hiệu bạn mô tả (như ngất/không tỉnh, khó thở, tím môi/tím tái, co giật, li bì, ngộ độc hoặc hóc dị vật) là tình huống NGUY HIỂM CẦN CẤP CỨU NGAY LẬP TỨC!\n"
                . "• Vui lòng GỌI CẤP CỨU 115 hoặc đưa bé đến khoa Cấp cứu bệnh viện gần nhất NGAY BÂY GIỜ.\n"
                . "• Không tự cho bé uống thuốc hay chờ đợi lịch khám thông thường. Tổng đài hỗ trợ khẩn phòng khám: {$tong_dai}.";
        } elseif (str_contains($chuoi_khong_dau, 'gio') || str_contains($chuoi_khong_dau, 'mo cua') || str_contains($chuoi_khong_dau, 'lam viec')) {
            $ca = WorkflowStore::getShiftConfig()['shifts'];
            $cau_tra_loi = "Dạ phòng khám KidCare làm việc 3 ca mỗi ngày: Ca sáng ({$ca['morning']['range']}), Ca chiều ({$ca['afternoon']['range']}) và Ca tối ({$ca['evening']['range']}). Phụ huynh có thể đặt trước ở các ca chưa bắt đầu hoặc đến trực tiếp quầy Lễ tân ạ.";
        } elseif (str_contains($chuoi_khong_dau, 'sot')) {
            $cau_tra_loi = 'Dạ khi bé sốt từ 38.5°C trở lên, phụ huynh cho bé dùng Paracetamol liều 10-15 mg/kg/lần (cách 4-6 giờ), chườm ấm và bù nước. Nếu sốt cao liên tục trên 48 giờ, li bì, thở nhanh hoặc co giật cần đưa bé đi cấp cứu/khám ngay ạ.';
        } elseif (preg_match('/\bho\b|kho khe|dom/u', $chuoi_khong_dau)) {
            $cau_tra_loi = 'Dạ với triệu chứng ho hoặc khò khè, phụ huynh theo dõi nhịp thở và dấu hiệu rút lõm lồng ngực của bé. Chuyên khoa Hô hấp & Tai Mũi Họng tại KidCare luôn sẵn sàng thăm khám trực tiếp cho bé ạ.';
        } elseif (str_contains($chuoi_khong_dau, 'tieu chay') || preg_match('/\bnon\b/u', $chuoi_khong_dau) || str_contains($chuoi_khong_dau, 'dau bung')) {
            $cau_tra_loi = 'Dạ khi bé tiêu chảy hoặc nôn, phụ huynh cho bé uống Oresol pha đúng tỷ lệ từng ngụm nhỏ để bù nước và tránh đồ nhiều dầu mỡ. Nếu bé đi lỏng nhiều lần hoặc mệt lả cần đưa bé đến khám sớm ạ.';
        } elseif (defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '' && function_exists('openAIChatCompletion')) {
            $tin_nhan_gui = [
                [
                    'role'    => 'system',
                    'content' => 'Bạn là Trợ lý ảo của phòng khám Nhi khoa KidCare. Chỉ hỏi đáp ngắn gọn bằng tiếng Việt (3-4 câu) về triệu chứng thường gặp và giờ làm việc; nếu có dấu hiệu nguy hiểm phải khuyến cáo gọi 115/cấp cứu ngay; luôn nhắc rõ không thay thế chẩn đoán bác sĩ và không thực hiện đặt lịch tự động trong khung chat.',
                ],
                ['role' => 'user', 'content' => $noi_dung],
            ];
            $cau_tra_loi = openAIChatCompletion($tin_nhan_gui);
        }

        if (!$cau_tra_loi) {
            $cau_tra_loi = 'Dạ KidBot đã ghi nhận câu hỏi "' . $noi_dung . '". Để bác sĩ thăm khám và chẩn đoán chính xác nhất cho bé, phụ huynh có thể đặt lịch khám trực tiếp trên hệ thống hoặc gọi tổng đài phòng khám ạ.';
        }

        ClinicService::appendAiChatMessage($khoa_phien, 'bot', $cau_tra_loi);

        $hanh_dong_goi_y = (!$la_cap_cuu && $da_dang_nhap)
            ? [['loai' => 'tu_dat_lich', 'nhan' => 'Đặt lịch khám trực tuyến', 'duong_dan' => 'index.php?page=customer&action=dat_lich']]
            : null;

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Đã phản hồi.', [
            'cau_tra_loi'     => $cau_tra_loi,
            'hanh_dong_goi_y' => $hanh_dong_goi_y,
        ]);
    }

    /**
     * [Chức năng 7] Xóa lịch sử trò chuyện Trợ lý ảo của phiên hiện tại.
     */
    public static function xoa_lich_su_tro_ly_ao(string $khoa_phien): void
    {
        ClinicService::clearAiChatHistory($khoa_phien);
    }

    /* =========================================================================
     * NHÓM G: HÀM PHỤ TRỢ NỘI BỘ (PRIVATE)
     * ========================================================================= */

    private static function lay_cac_chan_cung_nhom(array $phieu_chinh): array
    {
        if (!empty($phieu_chinh['group_appointments']) && is_array($phieu_chinh['group_appointments'])) {
            return $phieu_chinh['group_appointments'];
        }
        $ma_nhom = trim((string)($phieu_chinh['multi_doctor_group'] ?? $phieu_chinh['booking_group'] ?? ''));
        if ($ma_nhom === '' && !empty($phieu_chinh['db_id'])) {
            $ma_nhom = trim((string)Database::fetchValue(
                'SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ? LIMIT 1',
                [(int)$phieu_chinh['db_id']],
                ''
            ));
        }
        if ($ma_nhom === '') {
            return [$phieu_chinh];
        }
        $cac_id = Database::fetchAll(
            "SELECT ma_phieu_hen_id FROM phieu_hen_kham
             WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen <> 'DA_HUY'
             ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
            [$ma_nhom]
        );
        $ket_qua = [];
        foreach ($cac_id as $dong) {
            $item = AppointmentModel::find((int)$dong['ma_phieu_hen_id']);
            if ($item) {
                $ket_qua[] = $item;
            }
        }
        return !empty($ket_qua) ? $ket_qua : [$phieu_chinh];
    }

    private static function cat_gon_trieu_chung(string $chuoi): string
    {
        $sach = trim(preg_replace('/\s+/u', ' ', $chuoi) ?? '');
        if ($sach === '') {
            return '';
        }
        return mb_strlen($sach, 'UTF-8') > 240
            ? (rtrim(mb_substr($sach, 0, 237, 'UTF-8')) . '...')
            : $sach;
    }

    /**
     * Tìm lịch hẹn đang mở của cùng một bé (hỗ trợ cả bé đã khám xong theo ID lẫn bé mới/khách vãng lai theo SĐT + tên + ngày sinh).
     */
    private static function tim_lich_mo_trung_be(string $so_dien_thoai, int $ma_be, string $ho_ten_be, string $ngay_sinh_be): ?array
    {
        if ($ma_be > 0) {
            $lich_mo = WorkflowStore::findOpenAppointmentsForChild($ma_be);
            if (!empty($lich_mo)) {
                return $lich_mo[0];
            }
        }

        $ten_chuan = self::chuan_hoa_ho_ten_so_khop($ho_ten_be);
        $ten_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($ho_ten_be);
        if ($so_dien_thoai === '' || $ten_chuan === '') {
            return null;
        }

        $cac_be = Database::fetchAll(
            'SELECT ma_benh_nhi_id, ho_va_ten_cua_be, ho_ten_be_khong_dau, ngay_thang_nam_sinh
             FROM ho_so_benh_nhi
             WHERE so_dien_thoai_tra_cuu = ?',
            [$so_dien_thoai]
        );
        foreach ($cac_be as $dong_be) {
            $khop_ten = self::chuan_hoa_ho_ten_so_khop((string)$dong_be['ho_va_ten_cua_be']) === $ten_chuan
                || BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$dong_be['ho_va_ten_cua_be']) === $ten_khong_dau;
            $ns_db = substr((string)($dong_be['ngay_thang_nam_sinh'] ?? ''), 0, 10);
            $khop_ngay_sinh = ($ngay_sinh_be === '' || $ns_db === '' || $ns_db === substr($ngay_sinh_be, 0, 10));
            if ($khop_ten && $khop_ngay_sinh) {
                $lich_mo = WorkflowStore::findOpenAppointmentsForChild((int)$dong_be['ma_benh_nhi_id']);
                if (!empty($lich_mo)) {
                    return $lich_mo[0];
                }
            }
        }

        return null;
    }

    private static function lay_gia_tri_form(array $du_lieu, array $danh_sach_khoa, string $mac_dinh = ''): string
    {
        foreach ($danh_sach_khoa as $khoa) {
            if (isset($du_lieu[$khoa]) && !is_array($du_lieu[$khoa])) {
                $gia_tri = trim((string)$du_lieu[$khoa]);
                if ($gia_tri !== '') {
                    return $gia_tri;
                }
            }
        }
        return $mac_dinh;
    }

    private static function chuan_hoa_ho_ten_so_khop(string $ho_ten): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $ho_ten) ?? ''), 'UTF-8');
    }

    private static function tra_loi_sai_xac_minh_quen_mat_khau(string $khoa_chong_do): array
    {
        $ghi_nhan = BoKiemTraDuLieu::ghi_nhan_dang_nhap_sai($khoa_chong_do);
        if ($ghi_nhan['da_bi_khoa']) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TAM_KHOA_XAC_MINH',
                'Bạn đã nhập sai thông tin xác minh 5 lần liên tiếp. Chức năng đặt lại mật khẩu tạm khóa trong 5 phút.'
            );
        }
        $so_lan_con = max(0, BoKiemTraDuLieu::SO_LAN_SAI_MAT_KHAU_TOI_DA - (int)$ghi_nhan['so_lan_sai']);
        return BoKiemTraDuLieu::tao_ket_qua(
            false,
            'THONG_TIN_XAC_MINH_CHUA_KHOP',
            "Thông tin xác minh chưa khớp với hồ sơ đã lưu (còn {$so_lan_con} lần thử)."
        );
    }

    private static function chuan_hoa_gioi_tinh(string $gioi_tinh_tho): string
    {
        $chuoi_thuong = mb_strtolower(trim($gioi_tinh_tho), 'UTF-8');
        return (str_contains($chuoi_thuong, 'nữ') || $chuoi_thuong === 'nu' || $chuoi_thuong === 'female') ? 'Nữ' : 'Nam';
    }

    private static function trich_xuat_danh_sach_bac_si(array $du_lieu): array
    {
        $nguon = $du_lieu['danh_sach_bac_si'] ?? $du_lieu['doctor_ids'] ?? $du_lieu['doctors'] ?? [];
        if (is_string($nguon)) {
            $nguon = explode(',', $nguon);
        }
        if (empty($nguon)) {
            $ma_bac_si_don = self::lay_gia_tri_form($du_lieu, ['ma_bac_si', 'doctor_id']);
            if ($ma_bac_si_don !== '' && $ma_bac_si_don !== '0' && $ma_bac_si_don !== 'any') {
                $nguon = [$ma_bac_si_don];
            }
        }
        return array_values(array_unique(array_filter(
            array_map(static fn($gia_tri): string => trim((string)$gia_tri), (array)$nguon),
            static fn(string $gia_tri): bool => $gia_tri !== '' && $gia_tri !== '0' && $gia_tri !== 'any'
        )));
    }

    private static function gop_ghi_chu_chong_lap(string $ghi_chu_cu, string $ghi_chu_moi): string
    {
        $cu = trim($ghi_chu_cu);
        $moi = trim($ghi_chu_moi);
        $moc = '[' . date('H:i d/m') . '] ';

        if ($moi === '') {
            return $cu;
        }
        if ($cu === '') {
            return str_starts_with($moi, '[') ? $moi : ($moc . $moi);
        }
        if ($moi === $cu) {
            return $cu;
        }
        if (str_starts_with($moi, $cu)) {
            $phan_them = trim(ltrim(substr($moi, strlen($cu)), " \t\n\r,;-:"));
            return $phan_them === '' ? $cu : ($cu . "\n" . $moc . $phan_them);
        }
        // Chống gửi trùng đúng câu vừa bổ sung ở dòng cuối cùng
        $cac_dong = preg_split('/\r\n|\r|\n/', $cu) ?: [];
        $dong_cuoi = trim((string)end($cac_dong));
        $dong_cuoi_khong_moc = trim((string)preg_replace('/^\[[^\]]+\]\s*/', '', $dong_cuoi));
        if (mb_strtolower($dong_cuoi_khong_moc, 'UTF-8') === mb_strtolower($moi, 'UTF-8')) {
            return $cu;
        }
        // Luôn giữ nguyên lịch sử ghi chú cũ và nối thêm ghi chú bổ sung kèm mốc thời gian
        return $cu . "\n" . (str_starts_with($moi, '[') ? $moi : ($moc . $moi));
    }

    private static function tao_thong_tin_vietqr(array $hoa_don): ?array
    {
        $cau_hinh = ClinicService::getSettings();
        $ngan_hang_tho = (string)($cau_hinh['vietqr_bank'] ?? 'MB Bank (MB)');
        $ma_ngan_hang = preg_match('/\(([A-Za-z0-9]+)\)/', $ngan_hang_tho, $khop) ? strtoupper($khop[1]) : 'MB';
        $so_tai_khoan = preg_replace('/\s+/', '', (string)($cau_hinh['vietqr_account'] ?? '888866669999')) ?? '';
        $chu_tai_khoan = (string)($cau_hinh['vietqr_owner'] ?? 'PHONG KHAM CHUYEN KHOA NHI KIDCARE');
        $mau_qr = (string)($cau_hinh['vietqr_template'] ?? 'compact2');
        $so_tien = (int)round((float)($hoa_don['tong_tien_phai_tra'] ?? 0));
        $noi_dung_ck = 'KIDCARE ' . (string)($hoa_don['ma_hoa_don'] ?? '');

        if ($so_tai_khoan === '' || $so_tien <= 0) {
            return null;
        }

        $duong_dan_anh_qr = sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($ma_ngan_hang),
            rawurlencode($so_tai_khoan),
            rawurlencode($mau_qr),
            $so_tien,
            rawurlencode($noi_dung_ck),
            rawurlencode($chu_tai_khoan)
        );

        return [
            'ten_ngan_hang'         => $ngan_hang_tho,
            'ma_ngan_hang'          => $ma_ngan_hang,
            'so_tai_khoan'          => $so_tai_khoan,
            'chu_tai_khoan'         => $chu_tai_khoan,
            'so_tien'               => $so_tien,
            'noi_dung_chuyen_khoan' => $noi_dung_ck,
            'duong_dan_anh_qr'      => $duong_dan_anh_qr,
            'luu_y'                 => 'Quét mã để chuyển khoản. Nhân viên thu ngân hoặc ngân hàng sẽ xác nhận; phụ huynh không tự bấm xác nhận thanh toán.',
        ];
    }

    private static function tach_spo2_tu_chi_so_mo_rong(?string $du_lieu_mo_rong): ?string
    {
        $chuoi = trim((string)$du_lieu_mo_rong);
        if ($chuoi === '') {
            return null;
        }
        $mang = json_decode($chuoi, true);
        if (is_array($mang)) {
            foreach ($mang as $khoa => $muc) {
                if (is_array($muc)) {
                    $ma = strtolower((string)($muc['ma_chi_so'] ?? ''));
                    $ten = strtolower((string)($muc['ten_hien_thi'] ?? ''));
                    if (str_contains($ma, 'spo2') || str_contains($ten, 'spo2') || str_contains($ten, 'oxy')) {
                        $gt = trim((string)($muc['gia_tri'] ?? ''));
                        $dv = trim((string)($muc['don_vi'] ?? '%'));
                        return $gt === '' ? null : (str_ends_with($gt, '%') ? $gt : ($gt . ($dv !== '' ? $dv : '%')));
                    }
                } elseif (is_string($khoa) && (str_contains(strtolower($khoa), 'spo2') || str_contains(strtolower($khoa), 'oxy'))) {
                    $gt = trim((string)$muc);
                    return $gt === '' ? null : (str_ends_with($gt, '%') ? $gt : ($gt . '%'));
                }
            }
        }
        return null;
    }

    private static function nhan_trang_thai_hoa_don(string $trang_thai_db): string
    {
        return match ($trang_thai_db) {
            'DA_THANH_TOAN'  => 'Đã thanh toán',
            'CHO_DUYET_HOAN' => 'Đã thanh toán (Chờ duyệt hoàn)',
            'DA_HOAN_TIEN'   => 'Đã hoàn tiền',
            default          => 'Chờ thanh toán',
        };
    }
}
