<?php
declare(strict_types=1);

/**
 * ============================================================================
 * TỆP 2/3: NghiepVuKhachHang.php
 * DỰ ÁN: Hệ thống Quản lý Phòng khám Nhi khoa KidCare (Backend TV1)
 * NGUỒN ĐẶC TẢ DUY NHẤT: Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt
 * ============================================================================
 * Nhiệm vụ:
 *   - Hiện thực đầy đủ toàn bộ nghiệp vụ phía Khách hàng (Thành viên 1):
 *       + Luồng KH-1 (Form KH-01, KH-02): Đăng ký TK Phụ huynh & Đặt lịch nhanh vãng lai.
 *       + Luồng KH-2 (Form KH-03, KH-04, KH-05): Đăng nhập, Đổi mật khẩu, Quản lý
 *         Hồ sơ Bệnh nhi cố định, Đặt lịch Online 3 loại (1..N BS nối tiếp, kiểm soát
 *         Lịch sử khám & luật 1 lịch mở/bé kèm Popup đổi lịch) & KidBot AI 6 bước.
 *       + Luồng KH-3 (Form KH-06, KH-07): Xem danh sách lịch đồng bộ 2 chiều, Đổi giờ,
 *         Thêm ghi chú & Chủ động Hủy lịch (>= 60 phút, khóa ngay khi quầy check-in).
 * ============================================================================
 */

class NghiepVuKhachHang
{
    /**
     * ========================================================================
     * [LUỒNG KH-1 | FORM KH-01] ĐĂNG KÝ TÀI KHOẢN PHỤ HUYNH MỚI
     * ========================================================================
     * Mục đích:
     *   Tạo tài khoản Phụ huynh mới (có thể kèm hồ sơ bé ban đầu tùy chọn) và
     *   tự động liên kết lại các lịch hẹn vãng lai cũ đặt bằng cùng SĐT.
     * Logic:
     *   1. Kiểm tra Họ tên (*), chuẩn hóa & kiểm tra SĐT (*), Email tùy chọn, Mật khẩu (*).
     *   2. Nếu có nhập Tên bé ban đầu -> kiểm tra thêm Ngày sinh (<= hôm nay) & Giới tính.
     *   3. Kiểm tra trùng SĐT trong bảng tai_khoan_nguoi_dung -> nếu đã tồn tại trả mã
     *      'TRUNG_SO_DIEN_THOAI' kèm cờ điều hướng sang trang Đăng nhập.
     *   4. Mã hóa mật khẩu một chiều Bcrypt -> mở Transaction chèn tài khoản, chèn bé ban đầu
     *      (nếu có) và cập nhật ma_tai_khoan_phu_huynh cho các lịch vãng lai cũ trùng SĐT.
     * Biến đầu vào:
     *   - $ket_noi : Kết nối PDO.
     *   - $du_lieu : ['ho_ten', 'so_dien_thoai', 'email', 'mat_khau', 'nhap_lai_mat_khau',
     *                 'ten_be_ban_dau', 'ngay_sinh_be', 'gioi_tinh_be'].
     */
    public static function dang_ky_tai_khoan_phu_huynh(PDO $ket_noi, array $du_lieu): array
    {
        $loi = [];

        $kt_ten = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten'] ?? ''), 'Họ tên phụ huynh', true);
        if (!$kt_ten['hop_le']) {
            $loi['ho_ten'] = $kt_ten['loi'];
        }

        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai'] ?? ''), true);
        if (!$kt_sdt['hop_le']) {
            $loi['so_dien_thoai'] = $kt_sdt['loi'];
        }

        $kt_email = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($du_lieu['email'] ?? null);
        if (!$kt_email['hop_le']) {
            $loi['email'] = $kt_email['loi'];
        }

        $kt_mk = BoKiemTraDuLieu::kiem_tra_mat_khau(
            (string)($du_lieu['mat_khau'] ?? ''),
            (string)($du_lieu['nhap_lai_mat_khau'] ?? '')
        );
        if (!$kt_mk['hop_le']) {
            $loi[(string)$kt_mk['truong_loi']] = $kt_mk['loi'];
        }

        // Kiểm tra thông tin bé ban đầu (tùy chọn; nếu khách có nhập tên bé thì phải hợp lệ)
        $ten_be_tho = trim((string)($du_lieu['ten_be_ban_dau'] ?? ''));
        $co_tao_be_ban_dau = ($ten_be_tho !== '');
        $ten_be_sach = '';
        $ngay_sinh_be_sach = '';
        $gioi_tinh_be_sach = 'NAM';

        if ($co_tao_be_ban_dau) {
            $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten($ten_be_tho, 'Họ tên bé', true);
            if (!$kt_ten_be['hop_le']) {
                $loi['ten_be_ban_dau'] = $kt_ten_be['loi'];
            } else {
                $ten_be_sach = (string)$kt_ten_be['gia_tri'];
            }

            $kt_ns = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be((string)($du_lieu['ngay_sinh_be'] ?? ''));
            if (!$kt_ns['hop_le']) {
                $loi['ngay_sinh_be'] = $kt_ns['loi'];
            } else {
                $ngay_sinh_be_sach = (string)$kt_ns['gia_tri'];
            }

            $gt_tho = strtoupper(trim((string)($du_lieu['gioi_tinh_be'] ?? 'NAM')));
            if (!in_array($gt_tho, ['NAM', 'NU'], true)) {
                $loi['gioi_tinh_be'] = 'Giới tính của bé chỉ nhận Nam hoặc Nữ.';
            } else {
                $gioi_tinh_be_sach = $gt_tho;
            }
        }

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_DU_LIEU',
                'Thông tin đăng ký chưa hợp lệ. Vui lòng kiểm tra các ô được đánh dấu.',
                null,
                $loi
            );
        }

        $sdt_chuan = (string)$kt_sdt['gia_tri'];

        // Kiểm tra trùng SĐT đã tồn tại -> điều hướng sang Đăng nhập (Luồng KH-1 Ngả A)
        $stmt_trung = $ket_noi->prepare('SELECT ma_tai_khoan FROM tai_khoan_nguoi_dung WHERE so_dien_thoai = ? LIMIT 1');
        $stmt_trung->execute([$sdt_chuan]);
        if ($stmt_trung->fetchColumn() !== false) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TRUNG_SO_DIEN_THOAI',
                'Số điện thoại này đã có tài khoản trong hệ thống. Vui lòng chuyển sang trang Đăng nhập.',
                ['chuyen_sang_dang_nhap' => true, 'so_dien_thoai' => $sdt_chuan],
                ['so_dien_thoai' => 'Số điện thoại đã được đăng ký trước đó.']
            );
        }

        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        $mat_khau_bam = BoKiemTraDuLieu::ma_hoa_mat_khau((string)$du_lieu['mat_khau']);

        try {
            $ket_noi->beginTransaction();

            $stmt_tao_tk = $ket_noi->prepare(
                "INSERT INTO tai_khoan_nguoi_dung
                 (ho_ten, so_dien_thoai, email, mat_khau_ma_hoa, vai_tro, trang_thai_hoat_dong, ngay_tao)
                 VALUES (?, ?, ?, ?, 'PHU_HUYNH', 1, ?)"
            );
            $stmt_tao_tk->execute([
                $kt_ten['gia_tri'],
                $sdt_chuan,
                $kt_email['gia_tri'],
                $mat_khau_bam,
                $thoi_diem,
            ]);
            $ma_tai_khoan = (int)$ket_noi->lastInsertId();

            // Tạo hồ sơ bé ban đầu nếu phụ huynh có nhập
            $ma_benh_nhi_moi = null;
            if ($co_tao_be_ban_dau) {
                $stmt_be = $ket_noi->prepare(
                    'INSERT INTO ho_so_benh_nhi
                     (ma_tai_khoan_phu_huynh, ho_ten_nguoi_giam_ho, so_dien_thoai, email,
                      ho_ten_be, ho_ten_be_khong_dau, ngay_sinh, gioi_tinh, ngay_tao)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt_be->execute([
                    $ma_tai_khoan,
                    $kt_ten['gia_tri'],
                    $sdt_chuan,
                    $kt_email['gia_tri'],
                    $ten_be_sach,
                    BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($ten_be_sach),
                    $ngay_sinh_be_sach,
                    $gioi_tinh_be_sach,
                    $thoi_diem,
                ]);
                $ma_benh_nhi_moi = (int)$ket_noi->lastInsertId();
            }

            // Tự động gắn lại hồ sơ bé & lịch hẹn trước đó cùng SĐT vào tài khoản mới tạo
            $ket_noi->prepare(
                'UPDATE ho_so_benh_nhi SET ma_tai_khoan_phu_huynh = ? WHERE so_dien_thoai = ? AND ma_tai_khoan_phu_huynh IS NULL'
            )->execute([$ma_tai_khoan, $sdt_chuan]);

            $ket_noi->prepare(
                'UPDATE lich_hen SET ma_tai_khoan_phu_huynh = ? WHERE so_dien_thoai = ? AND ma_tai_khoan_phu_huynh IS NULL'
            )->execute([$ma_tai_khoan, $sdt_chuan]);

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANG_KY_THANH_CONG',
                'Đăng ký tài khoản Phụ huynh thành công! Đang chuyển vào Cổng Phụ huynh.',
                [
                    'ma_tai_khoan'    => $ma_tai_khoan,
                    'ho_ten'          => $kt_ten['gia_tri'],
                    'so_dien_thoai'   => $sdt_chuan,
                    'email'           => $kt_email['gia_tri'],
                    'ma_benh_nhi_moi' => $ma_benh_nhi_moi,
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_HE_THONG',
                'Không thể hoàn tất đăng ký lúc này. Vui lòng thử lại sau ít phút.'
            );
        }
    }

    /**
     * ========================================================================
     * [LUỒNG KH-1 | FORM KH-02] ĐẶT LỊCH NHANH TRANG CHỦ - KHÁCH VÃNG LAI
     * ========================================================================
     * Mục đích:
     *   Cho phép khách chưa đăng nhập đặt lịch nhanh với thông tin tối thiểu mà
     *   KHÔNG tạo hồ sơ bé giả, KHÔNG dùng mã lịch hẹn và bỏ bước duyệt Online.
     * Logic:
     *   1. Kiểm tra Họ tên phụ huynh (*), SĐT (*), Loại lịch (*) [KHAM_THUONG / DICH_DANH_BS],
     *      Ngày khám (*), Khung giờ (*) theo 3 ca động Admin (khóa ca đang diễn ra).
     *   2. Nếu chọn KHAM_THUONG -> ma_bac_si = NULL ("Nhân viên tự sắp xếp"), có thể kèm ma_chuyen_khoa tùy chọn.
     *   3. Nếu chọn DICH_DANH_BS -> 1 BS kiểm tra slot trống & BS nghỉ; >= 2 BS tự động xếp khung nối tiếp gom 1 nhóm.
     *   4. Mở Transaction lưu bản ghi lich_hen (ma_benh_nhi = NULL, nhan_lich_su_kham = 'CHUA_CO_LICH_SU_KHAM',
     *      kenh_dat = 'WEBSITE_DAT_NHANH', trang_thai = 'DA_DAT_LICH' hoặc 'CHUA_DEN' nếu hôm nay).
     *   5. Gửi thông báo real-time sang quầy Lễ tân và trả thông tin xác nhận trực tiếp trên màn hình.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $du_lieu           : ['ho_ten_nguoi_giam_ho', 'so_dien_thoai', 'loai_lich_hen',
     *                           'ma_chuyen_khoa', 'danh_sach_bac_si', 'ngay_kham', 'khung_gio', 'ghi_chu'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn để kiểm thử).
     */
    public static function dat_lich_nhanh_khach_vang_lai(
        PDO $ket_noi,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $loi = [];

        $kt_ten = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten_nguoi_giam_ho'] ?? ''), 'Họ tên phụ huynh', true);
        if (!$kt_ten['hop_le']) {
            $loi['ho_ten_nguoi_giam_ho'] = $kt_ten['loi'];
        }

        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai'] ?? ''), true);
        if (!$kt_sdt['hop_le']) {
            $loi['so_dien_thoai'] = $kt_sdt['loi'];
        }

        $loai_lich = strtoupper(trim((string)($du_lieu['loai_lich_hen'] ?? 'KHAM_THUONG')));
        if (!in_array($loai_lich, ['KHAM_THUONG', 'DICH_DANH_BS'], true)) {
            $loi['loai_lich_hen'] = 'Khách vãng lai chỉ chọn Khám thường hoặc Đích danh bác sĩ.';
        }

        $ngay_kham = trim((string)($du_lieu['ngay_kham'] ?? ''));
        $khung_gio = substr(trim((string)($du_lieu['khung_gio'] ?? '')), 0, 5);

        $ds_bac_si = array_values(array_unique(array_filter(
            array_map('intval', (array)($du_lieu['danh_sach_bac_si'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));

        if ($loai_lich === 'DICH_DANH_BS' && empty($ds_bac_si)) {
            $loi['danh_sach_bac_si'] = 'Vui lòng chọn ít nhất 1 bác sĩ khi đặt lịch Đích danh.';
        }

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_DU_LIEU',
                'Thông tin đặt lịch chưa đầy đủ hoặc chưa đúng định dạng.',
                null,
                $loi
            );
        }

        // Kiểm tra điều kiện thời gian & 3 ca động Admin (trường hợp chọn >= 2 BS sẽ kiểm tra theo từng khung nối tiếp)
        $danh_sach_slot_can_luu = [];
        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        if ($loai_lich === 'DICH_DANH_BS' && count($ds_bac_si) >= 2) {
            $kq_xep = BoKiemTraDuLieu::tu_dong_xep_khung_noi_tiep_nhieu_bac_si(
                $ket_noi,
                $ds_bac_si,
                $ngay_kham,
                $khung_gio !== '' ? $khung_gio : null,
                null,
                $thoi_diem_gia_lap
            );
            if (!$kq_xep['thanh_cong']) {
                return $kq_xep;
            }
            $danh_sach_slot_can_luu = $kq_xep['du_lieu'];
        } else {
            $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_kham, $khung_gio, $thoi_diem_gia_lap);
            if (!$kt_tg['thanh_cong']) {
                return $kt_tg;
            }
            $thong_tin_tg = $kt_tg['du_lieu'];

            if ($loai_lich === 'DICH_DANH_BS') {
                $ma_bs = $ds_bac_si[0];
                $kt_slot = self::kiem_tra_slot_bac_si_don($ket_noi, $ma_bs, $ngay_kham, $thong_tin_tg['khung_gio'], null);
                if (!$kt_slot['thanh_cong']) {
                    return $kt_slot;
                }
                $danh_sach_slot_can_luu[] = [
                    'ma_bac_si'  => $ma_bs,
                    'ten_bac_si' => $kt_slot['du_lieu']['ten_bac_si'],
                    'ma_ca'      => $thong_tin_tg['ma_ca'],
                    'khung_gio'  => $thong_tin_tg['khung_gio'],
                ];
            } else {
                $danh_sach_slot_can_luu[] = [
                    'ma_bac_si'  => null,
                    'ten_bac_si' => 'Nhân viên tự sắp xếp',
                    'ma_ca'      => $thong_tin_tg['ma_ca'],
                    'khung_gio'  => $thong_tin_tg['khung_gio'],
                ];
            }
        }

        $ma_nhom_lich = (count($danh_sach_slot_can_luu) >= 2) ? ('NHOM-' . $hien_tai->format('YmdHis') . '-' . random_int(100, 999)) : null;
        $trang_thai_luu = ($ngay_kham === $hom_nay) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_diem_luu = $hien_tai->format('Y-m-d H:i:s');
        $ma_chuyen_khoa = !empty($du_lieu['ma_chuyen_khoa']) ? (int)$du_lieu['ma_chuyen_khoa'] : null;
        $ghi_chu = trim((string)($du_lieu['ghi_chu'] ?? '')) ?: null;

        try {
            $ket_noi->beginTransaction();

            $ds_ma_lich_da_tao = [];
            $stmt_chen = $ket_noi->prepare(
                "INSERT INTO lich_hen
                 (ma_nhom_lich, ma_tai_khoan_phu_huynh, ma_benh_nhi, ho_ten_nguoi_giam_ho, so_dien_thoai,
                  loai_lich_hen, ma_chuyen_khoa, ma_bac_si, ngay_kham, ma_ca, khung_gio,
                  kenh_dat, nhan_lich_su_kham, trang_thai, ghi_chu_khach, thoi_diem_dat, thoi_diem_cap_nhat)
                 VALUES (?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, 'WEBSITE_DAT_NHANH', 'CHUA_CO_LICH_SU_KHAM', ?, ?, ?, ?)"
            );

            foreach ($danh_sach_slot_can_luu as $slot) {
                // Kiểm tra lại slot bên trong Transaction để chặn tranh chấp đồng thời (Race Condition)
                if ($slot['ma_bac_si'] !== null) {
                    $kt_lai = self::kiem_tra_slot_bac_si_don($ket_noi, (int)$slot['ma_bac_si'], $ngay_kham, $slot['khung_gio'], null);
                    if (!$kt_lai['thanh_cong']) {
                        $ket_noi->rollBack();
                        return $kt_lai;
                    }
                }

                $stmt_chen->execute([
                    $ma_nhom_lich,
                    $kt_ten['gia_tri'],
                    $kt_sdt['gia_tri'],
                    $loai_lich,
                    $ma_chuyen_khoa,
                    $slot['ma_bac_si'],
                    $ngay_kham,
                    $slot['ma_ca'],
                    $slot['khung_gio'],
                    $trang_thai_luu,
                    $ghi_chu,
                    $thoi_diem_luu,
                    $thoi_diem_luu,
                ]);
                $ds_ma_lich_da_tao[] = (int)$ket_noi->lastInsertId();
            }

            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'LE_TAN',
                null,
                null,
                'Lịch hẹn mới từ Khách vãng lai',
                "Phụ huynh {$kt_ten['gia_tri']} ({$kt_sdt['gia_tri']}) vừa đặt lịch ngày {$ngay_kham} [Chưa có lịch sử khám]."
            );

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DAT_LICH_THANH_CONG',
                'Đặt lịch thành công! Khi đến phòng khám bạn chỉ cần đọc Tên bé và Số điện thoại tại quầy. Nếu cần đổi hoặc hủy lịch, vui lòng gọi hotline để Lễ tân hỗ trợ.',
                [
                    'danh_sach_ma_lich'    => $ds_ma_lich_da_tao,
                    'ma_nhom_lich'         => $ma_nhom_lich,
                    'ho_ten_nguoi_giam_ho' => $kt_ten['gia_tri'],
                    'so_dien_thoai'        => $kt_sdt['gia_tri'],
                    'ten_be'               => 'Chưa có thông tin bé',
                    'ngay_kham'            => $ngay_kham,
                    'loai_lich_hen'        => $loai_lich,
                    'chi_tiet_khung_gio'   => $danh_sach_slot_can_luu,
                    'huong_dan_doi_huy'    => 'Khách chưa có tài khoản vui lòng gọi hotline phòng khám khi cần đổi hoặc hủy lịch.',
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_HE_THONG',
                'Không thể lưu lịch hẹn do sự cố kết nối. Vui lòng thử lại.'
            );
        }
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2 | FORM KH-03] ĐĂNG NHẬP CỔNG PHỤ HUYNH & TIỀN KIỂM
     * ========================================================================
     * Mục đích:
     *   Xác thực Phụ huynh bằng SĐT / Tên đăng nhập / Email + Mật khẩu Bcrypt,
     *   chống dò mật khẩu 5 lần/5 phút và kiểm tra trạng thái khóa tài khoản.
     * Logic:
     *   1. Kiểm tra không rỗng ở định danh và mật khẩu.
     *   2. Tự chuẩn hóa nếu người dùng nhập SĐT dạng +84 / 84 / có khoảng trắng.
     *   3. Kiểm tra khóa tạm thời do nhập sai quá 5 lần liên tiếp -> chặn ngay.
     *   4. Tìm tài khoản trong CSDL -> so khớp password_verify().
     *      - Sai -> ghi nhận sai & trả thông báo chung (tránh lộ SĐT nào tồn tại).
     *      - Đúng nhưng trang_thai_hoat_dong == 0 -> báo lỗi TK bị khóa kèm lý do,
     *        trả mã 'TAI_KHOAN_BI_KHOA' (chặn thao tác đặt lịch).
     *      - Đúng & hoạt động -> xóa đếm sai, kiểm tra sẵn số bé và nhãn lịch sử khám.
     * Biến đầu vào:
     *   - $ket_noi   : Kết nối PDO.
     *   - $dinh_danh : SĐT, tên đăng nhập hoặc email.
     *   - $mat_khau  : Mật khẩu thuần người dùng nhập.
     */
    public static function dang_nhap_cong_phu_huynh(PDO $ket_noi, string $dinh_danh, string $mat_khau): array
    {
        $loi = [];
        $dinh_danh_sach = trim($dinh_danh);

        if ($dinh_danh_sach === '') {
            $loi['dinh_danh'] = 'Vui lòng nhập Số điện thoại, Tên đăng nhập hoặc Email.';
        }
        if (trim($mat_khau) === '') {
            $loi['mat_khau'] = 'Vui lòng nhập mật khẩu.';
        }
        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng điền đủ thông tin đăng nhập.', null, $loi);
        }

        // Nếu người dùng nhập số điện thoại có +84/khoảng trắng thì tự chuẩn hóa về 0xxxxxxxxx
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($dinh_danh_sach, false);
        $dinh_danh_tim = ($kt_sdt['hop_le'] && $kt_sdt['gia_tri'] !== null)
            ? (string)$kt_sdt['gia_tri']
            : strtolower($dinh_danh_sach);

        // Chống brute-force: kiểm tra khóa tạm 5 phút
        $trang_thai_khoa_tam = BoKiemTraDuLieu::kiem_tra_khoa_dang_nhap_tam_thoi($dinh_danh_tim);
        if ($trang_thai_khoa_tam['dang_bi_khoa']) {
            $so_phut_con = (int)ceil($trang_thai_khoa_tam['so_giay_con_lai'] / 60);
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'KHOA_DANG_NHAP_TAM_THOI',
                "Bạn đã nhập sai mật khẩu quá nhiều lần. Vui lòng thử lại sau khoảng {$so_phut_con} phút.",
                ['so_giay_con_lai' => $trang_thai_khoa_tam['so_giay_con_lai']]
            );
        }

        $stmt = $ket_noi->prepare(
            "SELECT * FROM tai_khoan_nguoi_dung
             WHERE vai_tro = 'PHU_HUYNH'
               AND (so_dien_thoai = ? OR LOWER(ten_dang_nhap) = ? OR LOWER(email) = ?)
             LIMIT 1"
        );
        $stmt->execute([$dinh_danh_tim, $dinh_danh_tim, $dinh_danh_tim]);
        $tai_khoan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tai_khoan || !BoKiemTraDuLieu::kiem_tra_khop_mat_khau($mat_khau, (string)$tai_khoan['mat_khau_ma_hoa'])) {
            $kq_sai = BoKiemTraDuLieu::ghi_nhan_dang_nhap_sai($dinh_danh_tim);
            $so_lan_con_lai = max(0, BoKiemTraDuLieu::SO_LAN_SAI_MAT_KHAU_TOI_DA - $kq_sai['so_lan_sai']);
            $thong_bao_sai = $kq_sai['da_bi_khoa']
                ? 'Bạn đã nhập sai 5 lần liên tiếp. Chức năng đăng nhập tạm khóa 5 phút để bảo vệ tài khoản.'
                : "Thông tin đăng nhập hoặc mật khẩu không chính xác (còn {$so_lan_con_lai} lần thử).";

            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'SAI_THONG_TIN_DANG_NHAP',
                $thong_bao_sai,
                ['so_lan_con_lai' => $so_lan_con_lai],
                ['mat_khau' => 'Tài khoản hoặc mật khẩu chưa đúng.']
            );
        }

        BoKiemTraDuLieu::xoa_dem_dang_nhap_sai($dinh_danh_tim);

        // Tiền kiểm điều kiện tài khoản bị khóa (Luồng KH-2 Bước 1)
        if ((int)$tai_khoan['trang_thai_hoat_dong'] !== 1) {
            $ly_do = trim((string)($tai_khoan['ly_do_khoa'] ?? '')) ?: 'Tài khoản đang tạm khóa theo quy định của phòng khám.';
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TAI_KHOAN_BI_KHOA',
                "Tài khoản của bạn hiện đang bị khóa ({$ly_do}). Không thể thực hiện đặt lịch Online, vui lòng liên hệ phòng khám để được hỗ trợ.",
                ['ly_do_khoa' => $ly_do]
            );
        }

        $ma_tk = (int)$tai_khoan['ma_tai_khoan'];
        $stmt_dem_be = $ket_noi->prepare('SELECT COUNT(*) FROM ho_so_benh_nhi WHERE ma_tai_khoan_phu_huynh = ?');
        $stmt_dem_be->execute([$ma_tk]);
        $so_ho_so_be = (int)$stmt_dem_be->fetchColumn();

        $nhan_lich_su = BoKiemTraDuLieu::kiem_tra_co_lich_su_kham($ket_noi, $ma_tk, (string)$tai_khoan['so_dien_thoai']);

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'DANG_NHAP_THANH_CONG',
            "Chào mừng {$tai_khoan['ho_ten']} quay trở lại KidCare!",
            [
                'ma_tai_khoan'       => $ma_tk,
                'ho_ten'             => $tai_khoan['ho_ten'],
                'so_dien_thoai'      => $tai_khoan['so_dien_thoai'],
                'email'              => $tai_khoan['email'],
                'so_ho_so_be'        => $so_ho_so_be,
                'da_co_ho_so_be'     => $so_ho_so_be > 0,
                'nhan_lich_su_kham'  => $nhan_lich_su,
            ]
        );
    }

    /**
     * ========================================================================
     * [BỔ SUNG BẢO MẬT TÀI KHOẢN] ĐỔI MẬT KHẨU PHỤ HUYNH
     * ========================================================================
     * Mục đích:
     *   Cho phép phụ huynh đổi mật khẩu an toàn, xử lý đầy đủ mọi nhánh lỗi
     *   (sai mật khẩu cũ, mật khẩu mới trùng mật khẩu cũ, nhập lại không khớp).
     * Biến đầu vào:
     *   - $ket_noi                : Kết nối PDO.
     *   - $ma_tai_khoan           : ID tài khoản phụ huynh đang đăng nhập.
     *   - $mat_khau_cu            : Mật khẩu hiện tại.
     *   - $mat_khau_moi           : Mật khẩu mới (6-64 ký tự).
     *   - $nhap_lai_mat_khau_moi  : Xác nhận mật khẩu mới.
     */
    public static function doi_mat_khau_phu_huynh(
        PDO $ket_noi,
        int $ma_tai_khoan,
        string $mat_khau_cu,
        string $mat_khau_moi,
        string $nhap_lai_mat_khau_moi
    ): array {
        $loi = [];
        if (trim($mat_khau_cu) === '') {
            $loi['mat_khau_cu'] = 'Vui lòng nhập mật khẩu hiện tại.';
        }

        $kt_moi = BoKiemTraDuLieu::kiem_tra_mat_khau($mat_khau_moi, $nhap_lai_mat_khau_moi);
        if (!$kt_moi['hop_le']) {
            $truong_loi = ($kt_moi['truong_loi'] === 'nhap_lai_mat_khau') ? 'nhap_lai_mat_khau_moi' : 'mat_khau_moi';
            $loi[$truong_loi] = $kt_moi['loi'];
        }

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thông tin đổi mật khẩu chưa hợp lệ.', null, $loi);
        }

        $stmt = $ket_noi->prepare('SELECT mat_khau_ma_hoa, trang_thai_hoat_dong FROM tai_khoan_nguoi_dung WHERE ma_tai_khoan = ? LIMIT 1');
        $stmt->execute([$ma_tai_khoan]);
        $tk = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tk) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_TAI_KHOAN', 'Không tìm thấy tài khoản.');
        }
        if ((int)$tk['trang_thai_hoat_dong'] !== 1) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'TAI_KHOAN_BI_KHOA', 'Tài khoản đang bị khóa, không thể đổi mật khẩu.');
        }
        if (!BoKiemTraDuLieu::kiem_tra_khop_mat_khau($mat_khau_cu, (string)$tk['mat_khau_ma_hoa'])) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'SAI_MAT_KHAU_CU',
                'Mật khẩu hiện tại không đúng.',
                null,
                ['mat_khau_cu' => 'Mật khẩu hiện tại không chính xác.']
            );
        }
        if ($mat_khau_cu === $mat_khau_moi) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'MAT_KHAU_MOI_TRUNG_CU',
                'Mật khẩu mới phải khác mật khẩu hiện tại.',
                null,
                ['mat_khau_moi' => 'Vui lòng chọn mật khẩu mới khác mật khẩu cũ.']
            );
        }

        $ket_noi->prepare('UPDATE tai_khoan_nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_tai_khoan = ?')
            ->execute([BoKiemTraDuLieu::ma_hoa_mat_khau($mat_khau_moi), $ma_tai_khoan]);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'DOI_MAT_KHAU_THANH_CONG', 'Đổi mật khẩu thành công!');
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2] LẤY DANH SÁCH HỒ SƠ BỆNH NHI CỦA PHỤ HUYNH
     * ========================================================================
     * Mục đích:
     *   Trả danh sách các bé thuộc gia đình kèm tuổi tự tính và Cân nặng/Chiều cao
     *   lần khám gần nhất ở chế độ chỉ đọc; xử lý sạch trường hợp chưa có bé nào.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_tai_khoan : ID tài khoản phụ huynh.
     */
    public static function lay_danh_sach_ho_so_be(PDO $ket_noi, int $ma_tai_khoan): array
    {
        $stmt = $ket_noi->prepare(
            'SELECT * FROM ho_so_benh_nhi WHERE ma_tai_khoan_phu_huynh = ? ORDER BY ma_benh_nhi ASC'
        );
        $stmt->execute([$ma_tai_khoan]);
        $ds_tho = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($ds_tho)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANH_SACH_RONG',
                'Bạn chưa có hồ sơ bệnh nhi nào. Bạn có thể bấm "+ Thêm hồ sơ bé" hoặc đặt lịch nhanh ngay.',
                []
            );
        }

        $ds_chuan = [];
        foreach ($ds_tho as $chi_so => $be) {
            $ds_chuan[] = [
                'stt_dong'              => $chi_so + 1,
                'ma_benh_nhi'           => (int)$be['ma_benh_nhi'],
                'ho_ten_be'             => $be['ho_ten_be'],
                'ngay_sinh'             => $be['ngay_sinh'],
                'tuoi_hien_thi'         => BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$be['ngay_sinh']),
                'gioi_tinh'             => $be['gioi_tinh'],
                'tien_su_di_ung'        => $be['tien_su_di_ung'],
                'benh_nen'              => $be['benh_nen'],
                'ghi_chu_co_dinh'       => $be['ghi_chu_co_dinh'],
                // Chỉ đọc bên TV1 — cập nhật tự động từ Form LT-09 (Quy ước 5)
                'can_nang_gan_nhat_kg'  => $be['can_nang_gan_nhat_kg'],
                'chieu_cao_gan_nhat_cm' => $be['chieu_cao_gan_nhat_cm'],
                'so_lan_kham'           => (int)$be['so_lan_kham'],
                'lan_kham_cuoi'         => $be['lan_kham_cuoi'],
                'duoc_phep_xoa'         => ((int)$be['so_lan_kham'] === 0),
                'nguoi_giam_ho'         => [
                    'ho_ten'            => $be['ho_ten_nguoi_giam_ho'],
                    'so_dien_thoai'     => $be['so_dien_thoai'],
                    'so_dien_thoai_phu' => $be['so_dien_thoai_phu'],
                    'moi_quan_he'       => $be['moi_quan_he'],
                    'email'             => $be['email'],
                    'dia_chi'           => $be['dia_chi'],
                    'so_cccd'           => $be['so_cccd'],
                ],
            ];
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Tải danh sách hồ sơ bé thành công.', $ds_chuan);
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2 | FORM KH-04] THÊM HOẶC SỬA HỒ SƠ BỆNH NHI CỐ ĐỊNH
     * ========================================================================
     * Mục đích:
     *   Lưu thông tin cố định của bé và 4 trường mở rộng tùy chọn của phụ huynh
     *   (Mối quan hệ, SĐT phụ, Địa chỉ, CCCD — khớp 1-1 Form LT-08); KHÔNG cho sửa
     *   Cân nặng/Chiều cao đo y khoa tại đây (Quy ước 5).
     * Logic:
     *   1. Kiểm tra tài khoản phụ huynh hợp lệ & lấy Họ tên/SĐT gốc.
     *   2. Validate Họ tên bé (*), Ngày sinh (*), Giới tính (*), Email, SĐT phụ, CCCD.
     *   3. Chặn tạo trùng (Tên bé không dấu + Ngày sinh) trong cùng gia đình.
     *   4. Nếu $ma_benh_nhi === null -> INSERT mới; ngược lại -> kiểm tra sở hữu & UPDATE.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_tai_khoan : ID tài khoản phụ huynh.
     *   - $du_lieu      : Dữ liệu Form KH-04.
     *   - $ma_benh_nhi  : null nếu thêm mới, ID bé nếu cập nhật.
     */
    public static function luu_ho_so_benh_nhi_co_dinh(
        PDO $ket_noi,
        int $ma_tai_khoan,
        array $du_lieu,
        ?int $ma_benh_nhi = null
    ): array {
        $stmt_tk = $ket_noi->prepare('SELECT * FROM tai_khoan_nguoi_dung WHERE ma_tai_khoan = ? LIMIT 1');
        $stmt_tk->execute([$ma_tai_khoan]);
        $tk = $stmt_tk->fetch(PDO::FETCH_ASSOC);
        if (!$tk) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_TAI_KHOAN', 'Tài khoản phụ huynh không tồn tại.');
        }

        $loi = [];
        $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten_be'] ?? ''), 'Họ tên bé', true);
        if (!$kt_ten_be['hop_le']) {
            $loi['ho_ten_be'] = $kt_ten_be['loi'];
        }

        $kt_ns = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be((string)($du_lieu['ngay_sinh'] ?? ''));
        if (!$kt_ns['hop_le']) {
            $loi['ngay_sinh'] = $kt_ns['loi'];
        }

        $gioi_tinh = strtoupper(trim((string)($du_lieu['gioi_tinh'] ?? '')));
        if (!in_array($gioi_tinh, ['NAM', 'NU'], true)) {
            $loi['gioi_tinh'] = 'Vui lòng chọn giới tính của bé (Nam hoặc Nữ).';
        }

        $kt_email = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($du_lieu['email'] ?? ($tk['email'] ?? null));
        if (!$kt_email['hop_le']) {
            $loi['email'] = $kt_email['loi'];
        }

        $kt_sdt_phu = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai_phu'] ?? ''), false);
        if (!$kt_sdt_phu['hop_le']) {
            $loi['so_dien_thoai_phu'] = $kt_sdt_phu['loi'];
        }

        $kt_cccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($du_lieu['so_cccd'] ?? null);
        if (!$kt_cccd['hop_le']) {
            $loi['so_cccd'] = $kt_cccd['loi'];
        }

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thông tin hồ sơ bé chưa hợp lệ.', null, $loi);
        }

        $ten_be_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$kt_ten_be['gia_tri']);

        // Kiểm tra trùng hồ sơ bé trong cùng tài khoản (chống bấm lưu đúp)
        $sql_trung = 'SELECT ma_benh_nhi FROM ho_so_benh_nhi WHERE ma_tai_khoan_phu_huynh = ? AND ho_ten_be_khong_dau = ? AND ngay_sinh = ?';
        $tham_so_trung = [$ma_tai_khoan, $ten_be_khong_dau, $kt_ns['gia_tri']];
        if ($ma_benh_nhi !== null) {
            $sql_trung .= ' AND ma_benh_nhi != ?';
            $tham_so_trung[] = $ma_benh_nhi;
        }
        $stmt_trung = $ket_noi->prepare($sql_trung . ' LIMIT 1');
        $stmt_trung->execute($tham_so_trung);
        if ($stmt_trung->fetchColumn() !== false) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TRUNG_HO_SO_BE',
                'Hồ sơ bé có cùng Họ tên và Ngày sinh đã tồn tại trong tài khoản của bạn.',
                null,
                ['ho_ten_be' => 'Bé này đã có hồ sơ trong gia đình.']
            );
        }

        $moi_quan_he = trim((string)($du_lieu['moi_quan_he'] ?? '')) ?: null;
        $dia_chi = trim((string)($du_lieu['dia_chi'] ?? '')) ?: null;
        $di_ung = trim((string)($du_lieu['tien_su_di_ung'] ?? '')) ?: null;
        $benh_nen = trim((string)($du_lieu['benh_nen'] ?? '')) ?: null;
        $ghi_chu = trim((string)($du_lieu['ghi_chu_co_dinh'] ?? '')) ?: null;

        if ($ma_benh_nhi === null) {
            $stmt_chen = $ket_noi->prepare(
                'INSERT INTO ho_so_benh_nhi
                 (ma_tai_khoan_phu_huynh, ho_ten_nguoi_giam_ho, so_dien_thoai, so_dien_thoai_phu,
                  moi_quan_he, email, dia_chi, so_cccd, ho_ten_be, ho_ten_be_khong_dau,
                  ngay_sinh, gioi_tinh, tien_su_di_ung, benh_nen, ghi_chu_co_dinh, ngay_tao)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt_chen->execute([
                $ma_tai_khoan,
                $tk['ho_ten'],
                $tk['so_dien_thoai'],
                $kt_sdt_phu['gia_tri'],
                $moi_quan_he,
                $kt_email['gia_tri'],
                $dia_chi,
                $kt_cccd['gia_tri'],
                $kt_ten_be['gia_tri'],
                $ten_be_khong_dau,
                $kt_ns['gia_tri'],
                $gioi_tinh,
                $di_ung,
                $benh_nen,
                $ghi_chu,
                BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s'),
            ]);
            $id_moi = (int)$ket_noi->lastInsertId();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'THEM_HO_SO_BE_THANH_CONG',
                "Đã thêm hồ sơ bé {$kt_ten_be['gia_tri']} thành công!",
                ['ma_benh_nhi' => $id_moi, 'ho_ten_be' => $kt_ten_be['gia_tri']]
            );
        }

        // Kiểm tra đúng quyền sở hữu trước khi sửa
        $stmt_so_huu = $ket_noi->prepare('SELECT ma_benh_nhi FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? AND ma_tai_khoan_phu_huynh = ? LIMIT 1');
        $stmt_so_huu->execute([$ma_benh_nhi, $ma_tai_khoan]);
        if ($stmt_so_huu->fetchColumn() === false) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_CO_QUYEN', 'Bạn không có quyền chỉnh sửa hồ sơ bệnh nhi này.');
        }

        $stmt_sua = $ket_noi->prepare(
            'UPDATE ho_so_benh_nhi
             SET so_dien_thoai_phu = ?, moi_quan_he = ?, email = ?, dia_chi = ?, so_cccd = ?,
                 ho_ten_be = ?, ho_ten_be_khong_dau = ?, ngay_sinh = ?, gioi_tinh = ?,
                 tien_su_di_ung = ?, benh_nen = ?, ghi_chu_co_dinh = ?
             WHERE ma_benh_nhi = ? AND ma_tai_khoan_phu_huynh = ?'
        );
        $stmt_sua->execute([
            $kt_sdt_phu['gia_tri'],
            $moi_quan_he,
            $kt_email['gia_tri'],
            $dia_chi,
            $kt_cccd['gia_tri'],
            $kt_ten_be['gia_tri'],
            $ten_be_khong_dau,
            $kt_ns['gia_tri'],
            $gioi_tinh,
            $di_ung,
            $benh_nen,
            $ghi_chu,
            $ma_benh_nhi,
            $ma_tai_khoan,
        ]);

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'CAP_NHAT_HO_SO_BE_THANH_CONG',
            "Đã cập nhật hồ sơ bé {$kt_ten_be['gia_tri']} thành công!",
            ['ma_benh_nhi' => $ma_benh_nhi, 'ho_ten_be' => $kt_ten_be['gia_tri']]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2] XÓA HỒ SƠ BỆNH NHI (CHẶN XÓA CỨNG KHI ĐÃ CÓ LỊCH SỬ KHÁM)
     * ========================================================================
     * Mục đích:
     *   Xóa hồ sơ bé khi tạo nhầm và chưa phát sinh lịch sử khám/lịch hẹn đang mở.
     * Logic:
     *   Kiểm tra quyền sở hữu -> chặn xóa nếu so_lan_kham > 0 hoặc đã có lượt khám/lịch mở.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_tai_khoan : ID tài khoản phụ huynh.
     *   - $ma_benh_nhi  : ID hồ sơ bé cần xóa.
     */
    public static function xoa_ho_so_benh_nhi(PDO $ket_noi, int $ma_tai_khoan, int $ma_benh_nhi): array
    {
        $stmt = $ket_noi->prepare('SELECT ho_ten_be, so_lan_kham FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? AND ma_tai_khoan_phu_huynh = ? LIMIT 1');
        $stmt->execute([$ma_benh_nhi, $ma_tai_khoan]);
        $be = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$be) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY', 'Không tìm thấy hồ sơ bé thuộc tài khoản của bạn.');
        }

        $stmt_luot = $ket_noi->prepare('SELECT COUNT(*) FROM luot_tiep_nhan_hang_doi WHERE ma_benh_nhi = ?');
        $stmt_luot->execute([$ma_benh_nhi]);
        $da_co_luot_kham = ((int)$be['so_lan_kham'] > 0) || ((int)$stmt_luot->fetchColumn() > 0);

        if ($da_co_luot_kham) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'CHAN_XOA_DA_CO_LICH_SU',
                "Không thể xóa hồ sơ bé {$be['ho_ten_be']} vì bé đã có lịch sử khám bệnh cần được bảo toàn."
            );
        }

        $stmt_lich_mo = $ket_noi->prepare(
            "SELECT COUNT(*) FROM lich_hen WHERE ma_benh_nhi = ? AND trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM')"
        );
        $stmt_lich_mo->execute([$ma_benh_nhi]);
        if ((int)$stmt_lich_mo->fetchColumn() > 0) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'CHAN_XOA_CO_LICH_DANG_MO',
                "Bé {$be['ho_ten_be']} đang có lịch hẹn chờ khám. Vui lòng hủy lịch trước khi xóa hồ sơ."
            );
        }

        $ket_noi->prepare('DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? AND ma_tai_khoan_phu_huynh = ?')
            ->execute([$ma_benh_nhi, $ma_tai_khoan]);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'XOA_HO_SO_BE_THANH_CONG', "Đã xóa hồ sơ bé {$be['ho_ten_be']}.");
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2 | FORM KH-05] ĐẶT LỊCH ONLINE CHO KHÁCH ĐÃ ĐĂNG NHẬP
     * ========================================================================
     * Mục đích:
     *   Xử lý đặt lịch qua Trang chủ / Tab Hồ sơ / KidBot AI với đầy đủ 3 Loại lịch,
     *   hỗ trợ tài khoản chưa có hồ sơ bé vẫn đặt nhanh được, kiểm soát spam theo
     *   Lịch sử khám và áp dụng luật 1 lịch mở / 1 bé kèm Popup xác nhận đổi lịch cũ.
     * Logic:
     *   1. Kiểm tra tài khoản tồn tại & không bị khóa.
     *   2. Nếu có chọn ma_benh_nhi -> kiểm tra đúng bé của tài khoản; nếu chưa có hồ sơ bé
     *      -> chấp nhận ma_benh_nhi = NULL ("Chưa có thông tin bé", bổ sung ở quầy).
     *   3. Xác thực Loại lịch (KHAM_THUONG / DICH_DANH_BS / TAI_KHAM), 3 ca động Admin
     *      (khóa ca đang diễn ra), slot trống 1 BS hoặc xếp nối tiếp >= 2 BS.
     *   4. Xác định phân nhóm [DA_CO_LICH_SU_KHAM] vs [CHUA_CO_LICH_SU_KHAM]:
     *      - Nếu DA_CO_LICH_SU_KHAM và đã chọn ma_benh_nhi:
     *          * Kiểm tra bé đó đã có lịch hẹn đang mở chưa (nhóm nhiều BS tính 1 cụm).
     *          * Nếu ĐÃ CÓ và chưa xác nhận đổi ($du_lieu['xac_nhan_doi_lich_cu'] != true):
     *            -> KHÔNG tạo mới! Trả ma_ket_qua = 'TRUNG_LICH_BE' kèm chi tiết lịch cũ
     *               (ngày, giờ, loại lịch, bác sĩ) để UI bật hộp thoại hỏi đổi lịch.
     *          * Nếu ĐÃ CÓ và phụ huynh bấm [Đồng ý đổi lịch] (xac_nhan_doi_lich_cu == true):
     *            -> Cập nhật trực tiếp lịch cũ sang ngày/giờ/BS mới (nhả slot cũ) & báo TV2.
     *      - Nếu CHUA_CO_LICH_SU_KHAM:
     *          * Lưu lịch mới, tự gắn nhãn CHUA_CO_LICH_SU_KHAM đổ vào bộ lọc spam Lễ tân.
     *   5. Bỏ duyệt Online -> lưu thẳng DA_DAT_LICH (hoặc CHUA_DEN nếu hôm nay) & đồng bộ TV2.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_tai_khoan      : ID tài khoản phụ huynh đang đăng nhập.
     *   - $du_lieu           : ['ma_benh_nhi', 'loai_lich_hen', 'ma_chuyen_khoa',
     *                           'danh_sach_bac_si', 'ma_luot_kham_truoc', 'ngay_kham',
     *                           'khung_gio', 'trieu_chung', 'ghi_chu_khach', 'kenh_dat',
     *                           'xac_nhan_doi_lich_cu'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function dat_lich_online_da_dang_nhap(
        PDO $ket_noi,
        int $ma_tai_khoan,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $stmt_tk = $ket_noi->prepare('SELECT * FROM tai_khoan_nguoi_dung WHERE ma_tai_khoan = ? LIMIT 1');
        $stmt_tk->execute([$ma_tai_khoan]);
        $tk = $stmt_tk->fetch(PDO::FETCH_ASSOC);

        if (!$tk) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_TAI_KHOAN', 'Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.');
        }
        if ((int)$tk['trang_thai_hoat_dong'] !== 1) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'TAI_KHOAN_BI_KHOA',
                'Tài khoản của bạn hiện đang bị khóa nên không thể đặt lịch Online.',
                ['ly_do_khoa' => $tk['ly_do_khoa']]
            );
        }

        // Kiểm tra bé được chọn (cho phép NULL nếu tài khoản chưa có hồ sơ bé - Quy ước 5)
        $ma_benh_nhi = !empty($du_lieu['ma_benh_nhi']) ? (int)$du_lieu['ma_benh_nhi'] : null;
        $thong_tin_be = null;
        if ($ma_benh_nhi !== null) {
            $stmt_be = $ket_noi->prepare('SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? AND ma_tai_khoan_phu_huynh = ? LIMIT 1');
            $stmt_be->execute([$ma_benh_nhi, $ma_tai_khoan]);
            $thong_tin_be = $stmt_be->fetch(PDO::FETCH_ASSOC);
            if (!$thong_tin_be) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'BE_KHONG_THUOC_TAI_KHOAN',
                    'Hồ sơ bệnh nhi đã chọn không thuộc tài khoản của bạn.',
                    null,
                    ['ma_benh_nhi' => 'Vui lòng chọn lại hồ sơ bé hợp lệ.']
                );
            }
        }

        $loai_lich = strtoupper(trim((string)($du_lieu['loai_lich_hen'] ?? 'KHAM_THUONG')));
        if (!in_array($loai_lich, ['KHAM_THUONG', 'DICH_DANH_BS', 'TAI_KHAM'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Loại lịch hẹn không hợp lệ.', null, ['loai_lich_hen' => 'Chọn Khám thường, Đích danh BS hoặc Tái khám.']);
        }

        $ds_bac_si = array_values(array_unique(array_filter(
            array_map('intval', (array)($du_lieu['danh_sach_bac_si'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));

        $ma_luot_kham_truoc = !empty($du_lieu['ma_luot_kham_truoc']) ? (int)$du_lieu['ma_luot_kham_truoc'] : null;
        if ($loai_lich === 'TAI_KHAM' && empty($ds_bac_si) && $ma_luot_kham_truoc !== null) {
            // Tự gợi ý bác sĩ cũ từ lần khám trước (Quy ước 6)
            $stmt_cu = $ket_noi->prepare('SELECT ma_bac_si FROM luot_tiep_nhan_hang_doi WHERE ma_luot = ? LIMIT 1');
            $stmt_cu->execute([$ma_luot_kham_truoc]);
            $bs_cu = $stmt_cu->fetchColumn();
            if ($bs_cu !== false) {
                $ds_bac_si = [(int)$bs_cu];
            }
        }

        if ($loai_lich === 'DICH_DANH_BS' && empty($ds_bac_si)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_DU_LIEU',
                'Vui lòng chọn ít nhất 1 bác sĩ cho lịch khám Đích danh.',
                null,
                ['danh_sach_bac_si' => 'Bắt buộc chọn 1 hoặc nhiều bác sĩ.']
            );
        }

        $ngay_kham = trim((string)($du_lieu['ngay_kham'] ?? ''));
        $khung_gio = substr(trim((string)($du_lieu['khung_gio'] ?? '')), 0, 5);
        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        // Kiểm tra phân nhóm lịch sử khám (Quy ước 7)
        $nhan_lich_su = BoKiemTraDuLieu::kiem_tra_co_lich_su_kham($ket_noi, $ma_tai_khoan, (string)$tk['so_dien_thoai']);
        $lich_dang_mo_cua_be = null;
        $xac_nhan_doi_lich_cu = !empty($du_lieu['xac_nhan_doi_lich_cu']);

        if ($nhan_lich_su === 'DA_CO_LICH_SU_KHAM' && $ma_benh_nhi !== null) {
            $stmt_mo = $ket_noi->prepare(
                "SELECT l.*, bs.ho_ten AS ten_bac_si
                 FROM lich_hen l
                 LEFT JOIN bac_si bs ON bs.ma_bac_si = l.ma_bac_si
                 WHERE l.ma_benh_nhi = ?
                   AND l.trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM')
                 ORDER BY l.ngay_kham ASC, l.khung_gio ASC
                 LIMIT 1"
            );
            $stmt_mo->execute([$ma_benh_nhi]);
            $lich_dang_mo_cua_be = $stmt_mo->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($lich_dang_mo_cua_be !== null) {
                // Nếu bé đã check-in / vào hàng đợi tại quầy -> không cho đổi qua form đặt mới
                if (in_array((string)$lich_dang_mo_cua_be['trang_thai'], ['DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM'], true)) {
                    return BoKiemTraDuLieu::tao_ket_qua(
                        false,
                        'BE_DANG_TAI_PHONG_KHAM',
                        "Bé {$thong_tin_be['ho_ten_be']} hiện đã được tiếp nhận tại phòng khám nên không thể đặt thêm hoặc đổi lịch Online."
                    );
                }

                // Nếu phụ huynh chưa xác nhận đổi lịch cũ -> trả mã TRUNG_LICH_BE để UI bật Popup hỏi đổi lịch
                if (!$xac_nhan_doi_lich_cu) {
                    $ten_bs_cu = $lich_dang_mo_cua_be['ten_bac_si'] ?: 'Nhân viên tự sắp xếp';
                    $nhan_loai_cu = match ($lich_dang_mo_cua_be['loai_lich_hen']) {
                        'TAI_KHAM'     => 'Tái khám',
                        'DICH_DANH_BS' => 'Đích danh bác sĩ',
                        default        => 'Khám thường',
                    };
                    return BoKiemTraDuLieu::tao_ket_qua(
                        false,
                        'TRUNG_LICH_BE',
                        "Bé {$thong_tin_be['ho_ten_be']} hiện đã có lịch hẹn vào ngày {$lich_dang_mo_cua_be['ngay_kham']}, khung giờ {$lich_dang_mo_cua_be['khung_gio']} (Loại lịch: {$nhan_loai_cu}, Bác sĩ: {$ten_bs_cu}). Bạn có muốn chỉnh sửa / đổi lịch hiện tại sang ngày {$ngay_kham}, khung giờ {$khung_gio} không?",
                        [
                            'can_xac_nhan_doi_lich' => true,
                            'lich_cu' => [
                                'ma_lich_hen'   => (int)$lich_dang_mo_cua_be['ma_lich_hen'],
                                'ma_nhom_lich'  => $lich_dang_mo_cua_be['ma_nhom_lich'],
                                'ngay_kham'     => $lich_dang_mo_cua_be['ngay_kham'],
                                'khung_gio'     => $lich_dang_mo_cua_be['khung_gio'],
                                'loai_lich_hen' => $lich_dang_mo_cua_be['loai_lich_hen'],
                                'ten_bac_si'    => $ten_bs_cu,
                            ],
                            'lich_moi_de_xuat' => [
                                'ngay_kham' => $ngay_kham,
                                'khung_gio' => $khung_gio,
                            ],
                        ]
                    );
                }
            }
        }

        // Bỏ qua lịch cũ của chính bé này khi kiểm tra slot trống nếu đang xác nhận đổi lịch cũ
        $bo_qua_id_cu = ($lich_dang_mo_cua_be !== null && $xac_nhan_doi_lich_cu) ? (int)$lich_dang_mo_cua_be['ma_lich_hen'] : null;
        $bo_qua_nhom_cu = ($lich_dang_mo_cua_be !== null && $xac_nhan_doi_lich_cu) ? ($lich_dang_mo_cua_be['ma_nhom_lich'] ?: null) : null;

        // Xác thực 3 ca Admin & tìm slot trống cho 1 BS hoặc xếp nối tiếp >= 2 BS
        $danh_sach_slot_can_luu = [];
        if (count($ds_bac_si) >= 2) {
            $kq_xep = BoKiemTraDuLieu::tu_dong_xep_khung_noi_tiep_nhieu_bac_si(
                $ket_noi,
                $ds_bac_si,
                $ngay_kham,
                $khung_gio !== '' ? $khung_gio : null,
                $bo_qua_nhom_cu,
                $thoi_diem_gia_lap
            );
            if (!$kq_xep['thanh_cong']) {
                return $kq_xep;
            }
            $danh_sach_slot_can_luu = $kq_xep['du_lieu'];
        } else {
            $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_kham, $khung_gio, $thoi_diem_gia_lap);
            if (!$kt_tg['thanh_cong']) {
                return $kt_tg;
            }
            $tg = $kt_tg['du_lieu'];

            if (count($ds_bac_si) === 1) {
                $kt_slot = self::kiem_tra_slot_bac_si_don($ket_noi, $ds_bac_si[0], $ngay_kham, $tg['khung_gio'], $bo_qua_id_cu);
                if (!$kt_slot['thanh_cong']) {
                    return $kt_slot;
                }
                $danh_sach_slot_can_luu[] = [
                    'ma_bac_si'  => $ds_bac_si[0],
                    'ten_bac_si' => $kt_slot['du_lieu']['ten_bac_si'],
                    'ma_ca'      => $tg['ma_ca'],
                    'khung_gio'  => $tg['khung_gio'],
                ];
            } else {
                $danh_sach_slot_can_luu[] = [
                    'ma_bac_si'  => null,
                    'ten_bac_si' => 'Nhân viên tự sắp xếp',
                    'ma_ca'      => $tg['ma_ca'],
                    'khung_gio'  => $tg['khung_gio'],
                ];
            }
        }

        $kenh_dat = strtoupper(trim((string)($du_lieu['kenh_dat'] ?? 'CONG_PHU_HUYNH')));
        if (!in_array($kenh_dat, ['CONG_PHU_HUYNH', 'KIDBOT_AI'], true)) {
            $kenh_dat = 'CONG_PHU_HUYNH';
        }

        $ma_chuyen_khoa = !empty($du_lieu['ma_chuyen_khoa']) ? (int)$du_lieu['ma_chuyen_khoa'] : null;
        $trieu_chung = trim((string)($du_lieu['trieu_chung'] ?? '')) ?: null;
        $ghi_chu_khach = trim((string)($du_lieu['ghi_chu_khach'] ?? '')) ?: null;
        $trang_thai_luu = ($ngay_kham === $hom_nay) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_diem_luu = $hien_tai->format('Y-m-d H:i:s');
        $ma_nhom_lich = (count($danh_sach_slot_can_luu) >= 2) ? ('NHOM-' . $hien_tai->format('YmdHis') . '-' . random_int(100, 999)) : null;

        try {
            $ket_noi->beginTransaction();

            // Nếu là nhánh phụ huynh đồng ý ĐỔI lịch cũ trùng bé -> hủy/nhả lịch cũ trước khi ghi lịch mới
            $la_doi_lich_trung_be = ($lich_dang_mo_cua_be !== null && $xac_nhan_doi_lich_cu);
            $so_lan_doi_moi = 0;

            if ($la_doi_lich_trung_be) {
                $so_lan_doi_moi = (int)$lich_dang_mo_cua_be['so_lan_doi_lich'] + 1;
                if (!empty($lich_dang_mo_cua_be['ma_nhom_lich'])) {
                    $ket_noi->prepare('DELETE FROM lich_hen WHERE ma_nhom_lich = ?')
                        ->execute([$lich_dang_mo_cua_be['ma_nhom_lich']]);
                } else {
                    $ket_noi->prepare('DELETE FROM lich_hen WHERE ma_lich_hen = ?')
                        ->execute([(int)$lich_dang_mo_cua_be['ma_lich_hen']]);
                }
            }

            $ds_ma_lich_da_tao = [];
            $stmt_chen = $ket_noi->prepare(
                'INSERT INTO lich_hen
                 (ma_nhom_lich, ma_tai_khoan_phu_huynh, ma_benh_nhi, ho_ten_nguoi_giam_ho, so_dien_thoai,
                  loai_lich_hen, ma_chuyen_khoa, ma_bac_si, ma_luot_kham_truoc, ngay_kham, ma_ca, khung_gio,
                  kenh_dat, nhan_lich_su_kham, trang_thai, trieu_chung, ghi_chu_khach,
                  co_khach_vua_cap_nhat, so_lan_doi_lich, thoi_diem_dat, thoi_diem_cap_nhat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($danh_sach_slot_can_luu as $slot) {
                if ($slot['ma_bac_si'] !== null) {
                    $kt_lai = self::kiem_tra_slot_bac_si_don($ket_noi, (int)$slot['ma_bac_si'], $ngay_kham, $slot['khung_gio'], null);
                    if (!$kt_lai['thanh_cong']) {
                        $ket_noi->rollBack();
                        return $kt_lai;
                    }
                }

                $stmt_chen->execute([
                    $ma_nhom_lich,
                    $ma_tai_khoan,
                    $ma_benh_nhi,
                    $tk['ho_ten'],
                    $tk['so_dien_thoai'],
                    $loai_lich,
                    $ma_chuyen_khoa,
                    $slot['ma_bac_si'],
                    $ma_luot_kham_truoc,
                    $ngay_kham,
                    $slot['ma_ca'],
                    $slot['khung_gio'],
                    $kenh_dat,
                    $nhan_lich_su,
                    $trang_thai_luu,
                    $trieu_chung,
                    $ghi_chu_khach,
                    $la_doi_lich_trung_be ? 1 : 0,
                    $so_lan_doi_moi,
                    $thoi_diem_luu,
                    $thoi_diem_luu,
                ]);
                $ds_ma_lich_da_tao[] = (int)$ket_noi->lastInsertId();
            }

            $ten_be_hien_thi = $thong_tin_be ? $thong_tin_be['ho_ten_be'] : 'Chưa có thông tin bé';
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'LE_TAN',
                null,
                null,
                $la_doi_lich_trung_be ? 'Phụ huynh vừa đổi lịch hẹn Online' : 'Lịch hẹn Online mới từ Cổng Phụ huynh',
                "Bé {$ten_be_hien_thi} (PH: {$tk['ho_ten']} - {$tk['so_dien_thoai']}) đặt ngày {$ngay_kham} [{$nhan_lich_su}]."
            );

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                $la_doi_lich_trung_be ? 'DOI_LICH_TRUNG_BE_THANH_CONG' : 'DAT_LICH_THANH_CONG',
                $la_doi_lich_trung_be
                    ? "Đã cập nhật chuyển lịch hẹn của bé {$ten_be_hien_thi} sang ngày {$ngay_kham} thành công!"
                    : "Đặt lịch khám cho {$ten_be_hien_thi} ngày {$ngay_kham} thành công! Đến phòng khám chỉ cần đọc Tên bé và SĐT.",
                [
                    'danh_sach_ma_lich'  => $ds_ma_lich_da_tao,
                    'ma_nhom_lich'       => $ma_nhom_lich,
                    'ten_be'             => $ten_be_hien_thi,
                    'ngay_kham'          => $ngay_kham,
                    'loai_lich_hen'      => $loai_lich,
                    'nhan_lich_su_kham'  => $nhan_lich_su,
                    'chi_tiet_khung_gio' => $danh_sach_slot_can_luu,
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Có lỗi xảy ra khi lưu lịch hẹn. Vui lòng thử lại.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG KH-2 | KÊNH KIDBOT AI] MÁY TRẠNG THÁI ĐẶT LỊCH 6 BƯỚC
     * ========================================================================
     * Mục đích:
     *   Điều phối tuần tự 6 bước đặt lịch qua chat KidBot AI:
     *   (1) Chọn bé -> (2) Triệu chứng -> (3) Loại lịch/Bác sĩ -> (4) Ngày -> (5) Giờ -> (6) Xác nhận.
     *   Gõ "hủy" hoặc "dừng" ở bất kỳ bước nào để thoát ngay quy trình đặt lịch.
     * Logic:
     *   - Lưu trạng thái hiện hành trong mảng tham chiếu &$phien_chat_ai (thường đặt trong $_SESSION).
     *   - Bước 6 khi khách gõ "xác nhận" -> tự động gọi dat_lich_online_da_dang_nhap()
     *     với kenh_dat = 'KIDBOT_AI' và đổ tóm tắt triệu chứng AI vào ghi chú gửi Lễ tân/Bác sĩ.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_tai_khoan      : ID tài khoản phụ huynh.
     *   - $tin_nhan_khach    : Câu trả lời khách vừa gửi trong khung chat.
     *   - $phien_chat_ai     : Mảng lưu trạng thái phiên đặt lịch AI (truyền tham chiếu).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function xu_ly_dat_lich_kidbot_ai(
        PDO $ket_noi,
        int $ma_tai_khoan,
        string $tin_nhan_khach,
        array &$phien_chat_ai,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $tin_nhan = trim($tin_nhan_khach);
        $tin_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($tin_nhan);

        // Thoát ở bất kỳ bước nào khi khách gõ "hủy" hoặc "dừng"
        if (in_array($tin_khong_dau, ['huy', 'dung', 'thoat'], true)) {
            $phien_chat_ai = [];
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DA_THOAT_KIDBOT',
                'KidBot đã dừng quy trình đặt lịch. Bạn có thể bắt đầu lại bất kỳ lúc nào!'
            );
        }

        // Bước 0 -> Khởi tạo phiên & hỏi Bước 1 (Chọn bé)
        if (empty($phien_chat_ai) || empty($phien_chat_ai['buoc'])) {
            $kq_be = self::lay_danh_sach_ho_so_be($ket_noi, $ma_tai_khoan);
            $ds_be = is_array($kq_be['du_lieu']) ? $kq_be['du_lieu'] : [];
            $phien_chat_ai = [
                'buoc'          => 1,
                'danh_sach_be'  => $ds_be,
                'du_lieu_thu_thap' => [],
            ];

            if (empty($ds_be)) {
                $phien_chat_ai['du_lieu_thu_thap']['ma_benh_nhi'] = null;
                $phien_chat_ai['buoc'] = 2;
                return BoKiemTraDuLieu::tao_ket_qua(
                    true,
                    'KIDBOT_BUOC_2',
                    'Bước 2/6: Tài khoản chưa có hồ sơ bé (hệ thống sẽ ghi nhận bổ sung tại quầy). Vui lòng nhập triệu chứng hiện tại của bé (hoặc gõ "hủy" để dừng):',
                    ['buoc' => 2]
                );
            }

            $goi_y = array_map(
                static fn(array $b): string => "{$b['stt_dong']}. {$b['ho_ten_be']} ({$b['tuoi_hien_thi']})",
                $ds_be
            );
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_1',
                'Bước 1/6: Bạn muốn đặt lịch cho bé nào? Vui lòng nhập số thứ tự: ' . implode(' | ', $goi_y),
                ['buoc' => 1, 'danh_sach_be' => $ds_be]
            );
        }

        $buoc = (int)$phien_chat_ai['buoc'];

        // Bước 1: Nhận chọn bé -> sang Bước 2 (Triệu chứng)
        if ($buoc === 1) {
            $stt_chon = (int)$tin_nhan;
            $ds_be = $phien_chat_ai['danh_sach_be'] ?? [];
            if ($stt_chon < 1 || $stt_chon > count($ds_be)) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KIDBOT_NHAP_LAI', 'Vui lòng nhập đúng số thứ tự của bé trong danh sách (hoặc gõ "hủy").', ['buoc' => 1]);
            }
            $be_chon = $ds_be[$stt_chon - 1];
            $phien_chat_ai['du_lieu_thu_thap']['ma_benh_nhi'] = $be_chon['ma_benh_nhi'];
            $phien_chat_ai['du_lieu_thu_thap']['ten_be'] = $be_chon['ho_ten_be'];
            $phien_chat_ai['buoc'] = 2;

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_2',
                "Bước 2/6: Bé {$be_chon['ho_ten_be']} hiện đang có triệu chứng gì? Vui lòng mô tả ngắn gọn:",
                ['buoc' => 2]
            );
        }

        // Bước 2: Nhận triệu chứng -> sang Bước 3 (Bác sĩ / Khám thường)
        if ($buoc === 2) {
            if ($tin_nhan === '') {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KIDBOT_NHAP_LAI', 'Vui lòng mô tả triệu chứng của bé (hoặc gõ "hủy").', ['buoc' => 2]);
            }
            $phien_chat_ai['du_lieu_thu_thap']['trieu_chung'] = $tin_nhan;

            $ds_bs = $ket_noi->query("SELECT ma_bac_si, ho_ten, phong_kham FROM bac_si WHERE trang_thai_truc != 'NGHI_CA' ORDER BY ma_bac_si ASC")->fetchAll(PDO::FETCH_ASSOC);
            $phien_chat_ai['danh_sach_bs'] = $ds_bs;
            $phien_chat_ai['buoc'] = 3;

            $goi_y_bs = ['0. Khám thường (Phòng khám tự sắp xếp)'];
            foreach ($ds_bs as $chi_so => $bs) {
                $stt = $chi_so + 1;
                $goi_y_bs[] = "{$stt}. {$bs['ho_ten']} ({$bs['phong_kham']})";
            }

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_3',
                'Bước 3/6: Chọn bác sĩ khám bằng số thứ tự: ' . implode(' | ', $goi_y_bs),
                ['buoc' => 3, 'danh_sach_bs' => $ds_bs]
            );
        }

        // Bước 3: Nhận bác sĩ -> sang Bước 4 (Ngày khám)
        if ($buoc === 3) {
            $ds_bs = $phien_chat_ai['danh_sach_bs'] ?? [];
            if ($tin_nhan === '0') {
                $phien_chat_ai['du_lieu_thu_thap']['loai_lich_hen'] = 'KHAM_THUONG';
                $phien_chat_ai['du_lieu_thu_thap']['danh_sach_bac_si'] = [];
                $phien_chat_ai['du_lieu_thu_thap']['ten_bac_si'] = 'Nhân viên tự sắp xếp';
            } else {
                $stt_bs = (int)$tin_nhan;
                if ($stt_bs < 1 || $stt_bs > count($ds_bs)) {
                    return BoKiemTraDuLieu::tao_ket_qua(false, 'KIDBOT_NHAP_LAI', 'Số thứ tự bác sĩ không hợp lệ. Nhập 0 để khám thường hoặc đúng số của bác sĩ.', ['buoc' => 3]);
                }
                $bs_chon = $ds_bs[$stt_bs - 1];
                $phien_chat_ai['du_lieu_thu_thap']['loai_lich_hen'] = 'DICH_DANH_BS';
                $phien_chat_ai['du_lieu_thu_thap']['danh_sach_bac_si'] = [(int)$bs_chon['ma_bac_si']];
                $phien_chat_ai['du_lieu_thu_thap']['ten_bac_si'] = $bs_chon['ho_ten'];
            }

            $phien_chat_ai['buoc'] = 4;
            $hom_nay = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap)->format('Y-m-d');
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_4',
                "Bước 4/6: Bạn muốn đặt khám ngày nào? Nhập theo định dạng YYYY-MM-DD (VD: {$hom_nay}):",
                ['buoc' => 4]
            );
        }

        // Bước 4: Nhận ngày khám -> sang Bước 5 (Khung giờ)
        if ($buoc === 4) {
            $hom_nay = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap)->format('Y-m-d');
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tin_nhan, $khop)
                || !checkdate((int)$khop[2], (int)$khop[3], (int)$khop[1])
                || $tin_nhan < $hom_nay) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KIDBOT_NHAP_LAI', "Ngày khám không hợp lệ hoặc đã qua. Vui lòng nhập từ {$hom_nay} trở đi (YYYY-MM-DD).", ['buoc' => 4]);
            }
            $phien_chat_ai['du_lieu_thu_thap']['ngay_kham'] = $tin_nhan;
            $phien_chat_ai['buoc'] = 5;

            $ca_kham = BoKiemTraDuLieu::lay_cau_hinh_3_ca_kham($ket_noi);
            $mo_ta_ca = [];
            foreach ($ca_kham as $ca) {
                $mo_ta_ca[] = "{$ca['ten_ca']} ({$ca['gio_bat_dau']}-{$ca['gio_ket_thuc']})";
            }

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_5',
                'Bước 5/6: Nhập khung giờ bắt đầu bạn muốn khám (VD: 09:00, 14:00, 18:00). Lưu ý khóa ca đang diễn ra: ' . implode(', ', $mo_ta_ca),
                ['buoc' => 5]
            );
        }

        // Bước 5: Nhận khung giờ -> kiểm tra hợp lệ 3 ca & sang Bước 6 (Xác nhận)
        if ($buoc === 5) {
            $ngay_chon = (string)$phien_chat_ai['du_lieu_thu_thap']['ngay_kham'];
            $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_chon, $tin_nhan, $thoi_diem_gia_lap);
            if (!$kt_tg['thanh_cong']) {
                return BoKiemTraDuLieu::tao_ket_qua(false, $kt_tg['ma_ket_qua'], $kt_tg['thong_bao'], ['buoc' => 5]);
            }

            $phien_chat_ai['du_lieu_thu_thap']['khung_gio'] = $kt_tg['du_lieu']['khung_gio'];
            $phien_chat_ai['buoc'] = 6;
            $tt = $phien_chat_ai['du_lieu_thu_thap'];
            $ten_be = $tt['ten_be'] ?? 'Chưa có thông tin bé';

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KIDBOT_BUOC_6',
                "Bước 6/6 - Xác nhận đặt lịch:\n- Bé: {$ten_be}\n- Triệu chứng: {$tt['trieu_chung']}\n- Bác sĩ: {$tt['ten_bac_si']}\n- Thời gian: {$tt['ngay_kham']} lúc {$tt['khung_gio']}\nGõ \"xác nhận\" để hoàn tất (hoặc \"hủy\" để dừng).",
                ['buoc' => 6, 'tom_tat' => $tt]
            );
        }

        // Bước 6: Chốt đặt lịch & đổ tóm tắt triệu chứng AI vào ghi chú gửi Lễ tân/Bác sĩ
        if ($buoc === 6) {
            if (!in_array($tin_khong_dau, ['xac nhan', 'dong y', 'ok'], true)) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KIDBOT_NHAP_LAI', 'Vui lòng gõ "xác nhận" để hoàn tất đặt lịch hoặc gõ "hủy" để dừng.', ['buoc' => 6]);
            }

            $tt = $phien_chat_ai['du_lieu_thu_thap'];
            $kq_dat = self::dat_lich_online_da_dang_nhap(
                $ket_noi,
                $ma_tai_khoan,
                [
                    'ma_benh_nhi'          => $tt['ma_benh_nhi'] ?? null,
                    'loai_lich_hen'        => $tt['loai_lich_hen'],
                    'danh_sach_bac_si'     => $tt['danh_sach_bac_si'] ?? [],
                    'ngay_kham'            => $tt['ngay_kham'],
                    'khung_gio'            => $tt['khung_gio'],
                    'trieu_chung'          => $tt['trieu_chung'],
                    'ghi_chu_khach'        => '[Tóm tắt KidBot AI] Triệu chứng: ' . $tt['trieu_chung'],
                    'kenh_dat'             => 'KIDBOT_AI',
                    'xac_nhan_doi_lich_cu' => ($tin_khong_dau === 'dong y'),
                ],
                $thoi_diem_gia_lap
            );

            if ($kq_dat['thanh_cong']) {
                $phien_chat_ai = [];
            }
            return $kq_dat;
        }

        $phien_chat_ai = [];
        return BoKiemTraDuLieu::tao_ket_qua(false, 'PHIEN_KHONG_HOP_LE', 'Phiên KidBot không hợp lệ, đã tự động làm mới.');
    }

    /**
     * ========================================================================
     * [LUỒNG KH-3] XEM DANH SÁCH LỊCH HẸN ĐỒNG BỘ 2 CHIỀU (CÓ PHÂN TRANG)
     * ========================================================================
     * Mục đích:
     *   Hiển thị toàn bộ lịch hẹn của các con (tự đặt Online + Lễ tân đặt hộ + Tái khám)
     *   kèm nhãn trạng thái rõ ràng đồng bộ real-time từ TV2 và cờ tự khóa Đổi/Hủy.
     * Logic:
     *   1. Lọc theo tài khoản hoặc SĐT phụ huynh, tùy chọn lọc theo bé hoặc trạng thái.
     *   2. Phân trang chuẩn (mặc định 15 dòng/trang), tự đánh STT dòng liên tục.
     *   3. Với mỗi lịch, tự tính cờ duoc_phep_doi_lich và duoc_phep_huy_lich:
     *      chỉ true khi trạng thái thuộc [DA_DAT_LICH, CHUA_DEN] VÀ còn >= 60 phút trước giờ hẹn.
     *   4. Nếu rỗng -> trả DANH_SACH_RONG kèm thông báo thân thiện (không bắn lỗi).
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_tai_khoan      : ID tài khoản phụ huynh.
     *   - $bo_loc            : ['ma_benh_nhi', 'trang_thai', 'trang', 'so_dong_moi_trang'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function lay_danh_sach_lich_hen_cua_khach(
        PDO $ket_noi,
        int $ma_tai_khoan,
        array $bo_loc = [],
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $stmt_tk = $ket_noi->prepare('SELECT so_dien_thoai FROM tai_khoan_nguoi_dung WHERE ma_tai_khoan = ? LIMIT 1');
        $stmt_tk->execute([$ma_tai_khoan]);
        $sdt = $stmt_tk->fetchColumn();
        if ($sdt === false) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_TAI_KHOAN', 'Không tìm thấy tài khoản phụ huynh.');
        }

        $dieu_kien = ['(l.ma_tai_khoan_phu_huynh = ? OR l.so_dien_thoai = ?)'];
        $tham_so = [$ma_tai_khoan, (string)$sdt];

        if (!empty($bo_loc['ma_benh_nhi'])) {
            $dieu_kien[] = 'l.ma_benh_nhi = ?';
            $tham_so[] = (int)$bo_loc['ma_benh_nhi'];
        }
        if (!empty($bo_loc['trang_thai'])) {
            $dieu_kien[] = 'l.trang_thai = ?';
            $tham_so[] = strtoupper(trim((string)$bo_loc['trang_thai']));
        }

        $menh_de_where = implode(' AND ', $dieu_kien);
        $stmt_dem = $ket_noi->prepare("SELECT COUNT(*) FROM lich_hen l WHERE {$menh_de_where}");
        $stmt_dem->execute($tham_so);
        $tong_so_dong = (int)$stmt_dem->fetchColumn();

        $phan_trang = BoKiemTraDuLieu::chuan_hoa_phan_trang(
            (int)($bo_loc['trang'] ?? 1),
            (int)($bo_loc['so_dong_moi_trang'] ?? BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH),
            $tong_so_dong
        );

        if ($tong_so_dong === 0) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANH_SACH_RONG',
                'Bạn chưa có lịch hẹn nào phù hợp với bộ lọc hiện tại.',
                [],
                [],
                $phan_trang
            );
        }

        $sql = "SELECT l.*, b.ho_ten_be, bs.ho_ten AS ten_bac_si, bs.phong_kham, ck.ten_chuyen_khoa
                FROM lich_hen l
                LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = l.ma_benh_nhi
                LEFT JOIN bac_si bs ON bs.ma_bac_si = l.ma_bac_si
                LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa = l.ma_chuyen_khoa
                WHERE {$menh_de_where}
                ORDER BY l.ngay_kham DESC, l.khung_gio ASC, l.ma_lich_hen DESC
                LIMIT {$phan_trang['so_dong_moi_trang']} OFFSET {$phan_trang['vi_tri_bat_dau']}";
        $stmt_ds = $ket_noi->prepare($sql);
        $stmt_ds->execute($tham_so);
        $cac_dong = $stmt_ds->fetchAll(PDO::FETCH_ASSOC);

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $ket_qua_ds = [];

        foreach ($cac_dong as $chi_so => $dong) {
            $co_the_tu_thao_tac = self::kiem_tra_khach_con_quyen_doi_huy($dong, $hien_tai);
            $ket_qua_ds[] = [
                'stt_dong'            => $phan_trang['stt_bat_dau'] + $chi_so,
                'ma_lich_hen'         => (int)$dong['ma_lich_hen'],
                'ma_nhom_lich'        => $dong['ma_nhom_lich'],
                'ten_be'              => $dong['ho_ten_be'] ?: 'Chưa có thông tin bé',
                'loai_lich_hen'       => $dong['loai_lich_hen'],
                'ten_chuyen_khoa'     => $dong['ten_chuyen_khoa'],
                'ten_bac_si'          => $dong['ten_bac_si'] ?: 'Nhân viên tự sắp xếp',
                'phong_kham'          => $dong['phong_kham'],
                'ngay_kham'           => $dong['ngay_kham'],
                'ma_ca'               => $dong['ma_ca'],
                'khung_gio'           => $dong['khung_gio'],
                'kenh_dat'            => $dong['kenh_dat'],
                'trang_thai'          => $dong['trang_thai'],
                'nhan_trang_thai'     => BoKiemTraDuLieu::NHAN_TRANG_THAI_KHACH_HANG[$dong['trang_thai']] ?? $dong['trang_thai'],
                'trieu_chung'         => $dong['trieu_chung'],
                'ghi_chu_khach'       => $dong['ghi_chu_khach'],
                'ly_do_huy'           => $dong['ly_do_huy'],
                'duoc_phep_doi_lich'  => $co_the_tu_thao_tac['duoc_phep'],
                'duoc_phep_huy_lich'  => $co_the_tu_thao_tac['duoc_phep'],
                'ly_do_khoa_thao_tac' => $co_the_tu_thao_tac['ly_do'],
            ];
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Tải danh sách lịch hẹn thành công.', $ket_qua_ds, [], $phan_trang);
    }

    /**
     * ========================================================================
     * [LUỒNG KH-3 | FORM KH-06] ĐỔI NGÀY/GIỜ KHÁM HOẶC THÊM GHI CHÚ GỬI BÁC SĨ
     * ========================================================================
     * Mục đích:
     *   Cho phép phụ huynh đổi ngày/giờ khám (hoặc chỉ thêm ghi chú diễn biến như
     *   giờ uống thuốc hạ sốt) và đẩy thông báo real-time về màn hình Lễ tân TV2.
     * Logic:
     *   1. Kiểm tra lịch thuộc quyền sở hữu của phụ huynh.
     *   2. Kiểm tra điều kiện khóa (Quy ước 3): khóa ngay khi quầy đã chuyển
     *      DA_DEN_THIEU_THONG_TIN / CHO_KHAM trở đi hoặc sát giờ hẹn < 60 phút.
     *   3. Nếu thao tác là thêm ghi chú -> bắt buộc nội dung ghi chú không rỗng.
     *   4. Nếu có đổi ngày/giờ -> kiểm tra 3 ca động Admin (khóa ca đang diễn ra) &
     *      slot trống mới (nếu là nhóm >= 2 BS thì tự xếp nối tiếp lại cả nhóm).
     *   5. Cập nhật DB, bật co_khach_vua_cap_nhat = 1 & gửi thông báo real-time sang TV2.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_tai_khoan      : ID tài khoản phụ huynh.
     *   - $ma_lich_hen       : ID lịch hẹn cần thao tác.
     *   - $du_lieu           : ['ngay_kham_moi', 'khung_gio_moi', 'ghi_chu_gui_bac_si', 'chi_them_ghi_chu'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function doi_lich_hoac_them_ghi_chu_cua_khach(
        PDO $ket_noi,
        int $ma_tai_khoan,
        int $ma_lich_hen,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $lich = self::tim_lich_cua_khach($ket_noi, $ma_tai_khoan, $ma_lich_hen);
        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn thuộc tài khoản của bạn.');
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $chi_them_ghi_chu = !empty($du_lieu['chi_them_ghi_chu']);
        $ghi_chu_moi = trim((string)($du_lieu['ghi_chu_gui_bac_si'] ?? ''));

        // Thêm ghi chú vẫn chặn nếu ca đã kết thúc hoặc đã hủy; Đổi lịch siết chặt >= 60 phút & chưa check-in
        if ($chi_them_ghi_chu) {
            if (in_array((string)$lich['trang_thai'], ['DA_HUY', 'DA_HUY_LUOT', 'KHACH_VANG_MAT', 'DA_THANH_TOAN'], true)) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_THAO_TAC', 'Lịch hẹn này đã kết thúc hoặc đã hủy, không thể thêm ghi chú.');
            }
            if ($ghi_chu_moi === '') {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'LOI_DU_LIEU',
                    'Vui lòng nhập nội dung ghi chú gửi bác sĩ.',
                    null,
                    ['ghi_chu_gui_bac_si' => 'Nội dung ghi chú không được để trống.']
                );
            }

            $ghi_chu_gop = empty($lich['ghi_chu_khach'])
                ? $ghi_chu_moi
                : ($lich['ghi_chu_khach'] . "\n[" . $hien_tai->format('H:i d/m') . '] ' . $ghi_chu_moi);

            $ket_noi->prepare(
                'UPDATE lich_hen SET ghi_chu_khach = ?, co_khach_vua_cap_nhat = 1, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?'
            )->execute([$ghi_chu_gop, $hien_tai->format('Y-m-d H:i:s'), $ma_lich_hen]);

            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'LE_TAN',
                null,
                null,
                'Khách vừa bổ sung ghi chú y khoa Online',
                "Phụ huynh {$lich['ho_ten_nguoi_giam_ho']} ({$lich['so_dien_thoai']}) vừa bổ sung ghi chú cho lịch ngày {$lich['ngay_kham']} {$lich['khung_gio']}: {$ghi_chu_moi}"
            );

            return BoKiemTraDuLieu::tao_ket_qua(true, 'THEM_GHI_CHU_THANH_CONG', 'Đã lưu ghi chú gửi bác sĩ và đồng bộ tới quầy lễ tân.');
        }

        // Nhánh ĐỔI NGÀY/GIỜ KHÁM -> kiểm tra chặt điều kiện khóa Quy ước 3
        $kt_quyen = self::kiem_tra_khach_con_quyen_doi_huy($lich, $hien_tai);
        if (!$kt_quyen['duoc_phep']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_DOI_LICH', (string)$kt_quyen['ly_do']);
        }

        $ngay_moi = trim((string)($du_lieu['ngay_kham_moi'] ?? ''));
        $gio_moi = substr(trim((string)($du_lieu['khung_gio_moi'] ?? '')), 0, 5);
        $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_moi, $gio_moi, $thoi_diem_gia_lap);
        if (!$kt_tg['thanh_cong']) {
            return $kt_tg;
        }
        $tg_moi = $kt_tg['du_lieu'];
        $trang_thai_moi = ($ngay_moi === $hien_tai->format('Y-m-d')) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_diem_luu = $hien_tai->format('Y-m-d H:i:s');

        try {
            $ket_noi->beginTransaction();

            // Nếu lịch thuộc cụm nhóm >= 2 BS -> tự xếp nối tiếp lại cả nhóm
            if (!empty($lich['ma_nhom_lich'])) {
                $stmt_nhom = $ket_noi->prepare('SELECT ma_lich_hen, ma_bac_si FROM lich_hen WHERE ma_nhom_lich = ? ORDER BY khung_gio ASC');
                $stmt_nhom->execute([$lich['ma_nhom_lich']]);
                $ds_trong_nhom = $stmt_nhom->fetchAll(PDO::FETCH_ASSOC);
                $ds_bs_nhom = array_map(static fn(array $r): int => (int)$r['ma_bac_si'], $ds_trong_nhom);

                $kq_xep = BoKiemTraDuLieu::tu_dong_xep_khung_noi_tiep_nhieu_bac_si(
                    $ket_noi,
                    $ds_bs_nhom,
                    $ngay_moi,
                    $tg_moi['khung_gio'],
                    (string)$lich['ma_nhom_lich'],
                    $thoi_diem_gia_lap
                );
                if (!$kq_xep['thanh_cong']) {
                    $ket_noi->rollBack();
                    return $kq_xep;
                }

                $stmt_up = $ket_noi->prepare(
                    'UPDATE lich_hen
                     SET ngay_kham = ?, ma_ca = ?, khung_gio = ?, trang_thai = ?,
                         ghi_chu_khach = COALESCE(NULLIF(?, \'\'), ghi_chu_khach),
                         co_khach_vua_cap_nhat = 1, so_lan_doi_lich = so_lan_doi_lich + 1, thoi_diem_cap_nhat = ?
                     WHERE ma_lich_hen = ?'
                );
                foreach ($ds_trong_nhom as $chi_so => $item) {
                    $slot_moi = $kq_xep['du_lieu'][$chi_so];
                    $stmt_up->execute([
                        $ngay_moi,
                        $slot_moi['ma_ca'],
                        $slot_moi['khung_gio'],
                        $trang_thai_moi,
                        $ghi_chu_moi,
                        $thoi_diem_luu,
                        (int)$item['ma_lich_hen'],
                    ]);
                }
            } else {
                // Lịch 1 bác sĩ hoặc khám thường
                if (!empty($lich['ma_bac_si'])) {
                    $kt_slot = self::kiem_tra_slot_bac_si_don($ket_noi, (int)$lich['ma_bac_si'], $ngay_moi, $tg_moi['khung_gio'], $ma_lich_hen);
                    if (!$kt_slot['thanh_cong']) {
                        $ket_noi->rollBack();
                        return $kt_slot;
                    }
                }

                $ket_noi->prepare(
                    'UPDATE lich_hen
                     SET ngay_kham = ?, ma_ca = ?, khung_gio = ?, trang_thai = ?,
                         ghi_chu_khach = COALESCE(NULLIF(?, \'\'), ghi_chu_khach),
                         co_khach_vua_cap_nhat = 1, so_lan_doi_lich = so_lan_doi_lich + 1, thoi_diem_cap_nhat = ?
                     WHERE ma_lich_hen = ?'
                )->execute([
                    $ngay_moi,
                    $tg_moi['ma_ca'],
                    $tg_moi['khung_gio'],
                    $trang_thai_moi,
                    $ghi_chu_moi,
                    $thoi_diem_luu,
                    $ma_lich_hen,
                ]);
            }

            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'LE_TAN',
                null,
                null,
                'Khách hàng vừa tự đổi lịch hẹn Online',
                "Phụ huynh {$lich['ho_ten_nguoi_giam_ho']} ({$lich['so_dien_thoai']}) đổi lịch từ {$lich['ngay_kham']} {$lich['khung_gio']} sang {$ngay_moi} {$tg_moi['khung_gio']}."
            );

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DOI_LICH_THANH_CONG',
                "Đã đổi lịch hẹn sang ngày {$ngay_moi} lúc {$tg_moi['khung_gio']} thành công!",
                ['ngay_kham_moi' => $ngay_moi, 'khung_gio_moi' => $tg_moi['khung_gio']]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Không thể cập nhật đổi lịch lúc này. Vui lòng thử lại.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG KH-3 | FORM KH-07] KHÁCH CHỦ ĐỘNG HỦY LỊCH HẸN ONLINE
     * ========================================================================
     * Mục đích:
     *   Cho phép phụ huynh đã đăng nhập tự hủy lịch trước giờ hẹn >= 60 phút và
     *   trước khi quầy tiếp nhận; tự động nhả slot và đẩy vào Tab "Lịch đã hủy" TV2.
     * Logic:
     *   1. Kiểm tra lịch thuộc tài khoản & lý do hủy (*) không rỗng.
     *   2. Kiểm tra điều kiện khóa (Quy ước 3): khóa ngay khi < 60p hoặc đã check-in.
     *   3. Cập nhật trạng thái sang DA_HUY (toàn bộ cụm nếu là nhóm nhiều BS) & báo TV2.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_tai_khoan      : ID tài khoản phụ huynh.
     *   - $ma_lich_hen       : ID lịch hẹn cần hủy.
     *   - $ly_do_huy         : Lý do hủy bắt buộc (*).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function huy_lich_hen_cua_khach(
        PDO $ket_noi,
        int $ma_tai_khoan,
        int $ma_lich_hen,
        string $ly_do_huy,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $ly_do_sach = trim($ly_do_huy);
        if ($ly_do_sach === '') {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_DU_LIEU',
                'Vui lòng chọn hoặc nhập lý do hủy lịch hẹn.',
                null,
                ['ly_do_huy' => 'Lý do hủy lịch không được để trống.']
            );
        }

        $lich = self::tim_lich_cua_khach($ket_noi, $ma_tai_khoan, $ma_lich_hen);
        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn thuộc tài khoản của bạn.');
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $kt_quyen = self::kiem_tra_khach_con_quyen_doi_huy($lich, $hien_tai);
        if (!$kt_quyen['duoc_phep']) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_HUY_LICH', (string)$kt_quyen['ly_do']);
        }

        $thoi_diem_huy = $hien_tai->format('Y-m-d H:i:s');
        if (!empty($lich['ma_nhom_lich'])) {
            $ket_noi->prepare(
                "UPDATE lich_hen
                 SET trang_thai = 'DA_HUY', ly_do_huy = ?, thoi_diem_huy = ?, co_khach_vua_cap_nhat = 1, thoi_diem_cap_nhat = ?
                 WHERE ma_nhom_lich = ?"
            )->execute([$ly_do_sach, $thoi_diem_huy, $thoi_diem_huy, $lich['ma_nhom_lich']]);
        } else {
            $ket_noi->prepare(
                "UPDATE lich_hen
                 SET trang_thai = 'DA_HUY', ly_do_huy = ?, thoi_diem_huy = ?, co_khach_vua_cap_nhat = 1, thoi_diem_cap_nhat = ?
                 WHERE ma_lich_hen = ?"
            )->execute([$ly_do_sach, $thoi_diem_huy, $thoi_diem_huy, $ma_lich_hen]);
        }

        BoKiemTraDuLieu::gui_thong_bao_dong_bo(
            $ket_noi,
            'LE_TAN',
            null,
            null,
            'Khách hàng vừa tự hủy lịch Online',
            "Phụ huynh {$lich['ho_ten_nguoi_giam_ho']} ({$lich['so_dien_thoai']}) vừa hủy lịch ngày {$lich['ngay_kham']} lúc {$lich['khung_gio']}. Lý do: {$ly_do_sach}"
        );

        return BoKiemTraDuLieu::tao_ket_qua(true, 'HUY_LICH_THANH_CONG', 'Đã hủy lịch hẹn thành công và giải phóng khung giờ khám.');
    }

    /**
     * ========================================================================
     * CÁC HÀM NỘI BỘ HỖ TRỢ KIỂM TRA QUYỀN & SLOT BÁC SĨ
     * ========================================================================
     */

    /**
     * Mục đích:
     *   Tìm một bản ghi lịch hẹn thuộc đúng tài khoản hoặc SĐT của phụ huynh đang đăng nhập.
     */
    private static function tim_lich_cua_khach(PDO $ket_noi, int $ma_tai_khoan, int $ma_lich_hen): ?array
    {
        $stmt_sdt = $ket_noi->prepare('SELECT so_dien_thoai FROM tai_khoan_nguoi_dung WHERE ma_tai_khoan = ? LIMIT 1');
        $stmt_sdt->execute([$ma_tai_khoan]);
        $sdt = $stmt_sdt->fetchColumn();
        if ($sdt === false) {
            return null;
        }

        $stmt = $ket_noi->prepare(
            'SELECT * FROM lich_hen WHERE ma_lich_hen = ? AND (ma_tai_khoan_phu_huynh = ? OR so_dien_thoai = ?) LIMIT 1'
        );
        $stmt->execute([$ma_lich_hen, $ma_tai_khoan, (string)$sdt]);
        $dong = $stmt->fetch(PDO::FETCH_ASSOC);
        return $dong ?: null;
    }

    /**
     * Mục đích:
     *   Kiểm tra Quy ước 3: Khách Online chỉ được Đổi/Hủy khi trạng thái còn [DA_DAT_LICH]/[CHUA_DEN]
     *   VÀ cách thời điểm hẹn khám ít nhất 60 phút.
     */
    private static function kiem_tra_khach_con_quyen_doi_huy(array $lich, DateTimeImmutable $hien_tai): array
    {
        $trang_thai = (string)$lich['trang_thai'];

        if (in_array($trang_thai, ['DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM', 'DANG_KHAM', 'CHO_THANH_TOAN', 'DA_THANH_TOAN'], true)) {
            return [
                'duoc_phep' => false,
                'ly_do'     => 'Lịch hẹn đã được tiếp nhận tại quầy nên thao tác tự Đổi/Hủy Online đã bị khóa. Vui lòng trao đổi trực tiếp với nhân viên Lễ tân.',
            ];
        }

        if (!in_array($trang_thai, ['DA_DAT_LICH', 'CHUA_DEN'], true)) {
            return [
                'duoc_phep' => false,
                'ly_do'     => 'Lịch hẹn đã hủy hoặc quá giờ vắng mặt nên không thể thao tác.',
            ];
        }

        $moc_gio_hen = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i',
            "{$lich['ngay_kham']} " . substr((string)$lich['khung_gio'], 0, 5),
            new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        if ($moc_gio_hen !== false) {
            $so_phut_con_lai = (int)floor(($moc_gio_hen->getTimestamp() - $hien_tai->getTimestamp()) / 60);
            if ($so_phut_con_lai < BoKiemTraDuLieu::PHUT_TOI_THIEU_TRUOC_HEN_DE_KHACH_SUA) {
                return [
                    'duoc_phep' => false,
                    'ly_do'     => 'Chỉ được tự Đổi/Hủy Online trước giờ hẹn tối thiểu 60 phút. Vui lòng gọi hotline nhờ Lễ tân hỗ trợ.',
                ];
            }
        }

        return ['duoc_phep' => true, 'ly_do' => null];
    }

    /**
     * Mục đích:
     *   Kiểm tra bác sĩ đơn lẻ có đang nghỉ hoặc đã kín khung giờ trong ngày chọn hay không.
     */
    private static function kiem_tra_slot_bac_si_don(
        PDO $ket_noi,
        int $ma_bac_si,
        string $ngay_kham,
        string $khung_gio,
        ?int $bo_qua_ma_lich
    ): array {
        $stmt_bs = $ket_noi->prepare('SELECT ho_ten, trang_thai_truc, nghi_tu, nghi_den FROM bac_si WHERE ma_bac_si = ? LIMIT 1');
        $stmt_bs->execute([$ma_bac_si]);
        $bs = $stmt_bs->fetch(PDO::FETCH_ASSOC);
        if (!$bs) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_BAC_SI', 'Bác sĩ được chọn không tồn tại trong hệ thống.');
        }

        $dang_nghi = ($bs['trang_thai_truc'] === 'NGHI_CA')
            || (!empty($bs['nghi_tu']) && !empty($bs['nghi_den'])
                && $ngay_kham >= substr((string)$bs['nghi_tu'], 0, 10)
                && $ngay_kham <= substr((string)$bs['nghi_den'], 0, 10));
        if ($dang_nghi) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'BAC_SI_DANG_NGHI',
                "Bác sĩ {$bs['ho_ten']} hiện đang tạm nghỉ trong ngày {$ngay_kham}. Vui lòng chọn bác sĩ khác.",
                null,
                ['danh_sach_bac_si' => "Bác sĩ {$bs['ho_ten']} đang tạm nghỉ."]
            );
        }

        $sql_trung = "SELECT COUNT(*) FROM lich_hen
                      WHERE ma_bac_si = ? AND ngay_kham = ? AND khung_gio = ?
                        AND trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM', 'DANG_KHAM')";
        $tham_so = [$ma_bac_si, $ngay_kham, $khung_gio];
        if ($bo_qua_ma_lich !== null) {
            $sql_trung .= ' AND ma_lich_hen != ?';
            $tham_so[] = $bo_qua_ma_lich;
        }
        $stmt_trung = $ket_noi->prepare($sql_trung);
        $stmt_trung->execute($tham_so);
        if ((int)$stmt_trung->fetchColumn() > 0) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'KHUNG_GIO_DA_KIN',
                "Khung giờ {$khung_gio} ngày {$ngay_kham} của bác sĩ {$bs['ho_ten']} đã kín. Vui lòng chọn khung giờ hoặc bác sĩ khác.",
                null,
                ['khung_gio' => 'Khung giờ này đã kín.']
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'SLOT_TRONG', 'Khung giờ còn trống.', ['ten_bac_si' => $bs['ho_ten']]);
    }
}
