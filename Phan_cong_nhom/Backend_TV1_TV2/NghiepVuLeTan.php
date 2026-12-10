<?php
declare(strict_types=1);

/**
 * ============================================================================
 * TỆP 3/3: NghiepVuLeTan.php
 * DỰ ÁN: Hệ thống Quản lý Phòng khám Nhi khoa KidCare (Backend TV2)
 * NGUỒN ĐẶC TẢ DUY NHẤT: Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt
 * ============================================================================
 * Nhiệm vụ:
 *   - Hiện thực đầy đủ toàn bộ Trang 1 (Trang Tổng quan - phần TV2), Trang 2
 *     (Danh sách khám) và Trang 3 (Quản lý lịch hẹn) thuộc 5 Luồng của Lễ tân:
 *       + Trang 1 (Trang Tổng quan): Thống kê nhanh trong ngày (số lịch hẹn,
 *         số ca khám hôm nay theo từng trạng thái).
 *       + Luồng LT-1 (Form LT-01..04): Quản lý DS Lịch hẹn (ẩn cột trạng thái,
 *         Tab Lịch đã hủy + Hoàn tác/Đặt lại), Bộ lọc Lịch sử khám + Xóa/Hủy
 *         hàng loạt lịch spam, sửa/đổi/hủy & chuyển lịch khi BS nghỉ đột xuất.
 *       + Luồng LT-2 (Form LT-05..06): Tra cứu trực tiếp (Live Search & Phân trang),
 *         Đặt lịch hộ Offline (3 loại lịch, 1..N BS nối tiếp, khóa ca đang diễn ra).
 *       + Luồng LT-3 (Form LT-05, LT-07..09): Tiếp nhận khách có lịch hẹn/tái khám,
 *         linh động đến sớm/muộn/đi nhầm ngày, [ĐÃ ĐẾN - THIẾU THÔNG TIN], bổ sung
 *         hồ sơ cố định & đo MỚI sinh hiệu lần khám.
 *       + Luồng LT-4 (Form LT-05, LT-08..09): Tiếp nhận khách đến trực tiếp trong ca
 *         (Walk-in), Tra cứu chéo Tên+NS, thêm bé mới cho tài khoản & vào Danh sách khám.
 *       + Luồng LT-5 (Form LT-10): Quản lý Danh sách khám hôm nay đủ cột Trạng thái,
 *         gọi tên, chuyển BS (1 ca / hàng loạt), Hủy lượt [ĐÃ HỦY LƯỢT] khóa & ẩn bên Bác sĩ.
 * ============================================================================
 */

class NghiepVuLeTan
{
    /** Thời gian khám trung bình ước lượng mỗi ca (phút) để báo thời gian chờ */
    public const PHUT_KHAM_TRUNG_BINH_MOI_CA = 15;

    /**
     * ========================================================================
     * [TRANG 1 - TRANG TỔNG QUAN] THỐNG KÊ NHANH TRONG NGÀY (PHẠM VI TV2)
     * ========================================================================
     * Mục đích:
     *   Cung cấp bộ chỉ số tổng quan tức thời cho Trang 1 (Trang Tổng quan) của
     *   màn hình Nhân viên gồm: số lịch hẹn (trong ngày / ngày khác / chưa có
     *   lịch sử khám / đã hủy) và số ca khám hôm nay tách đủ theo từng trạng thái.
     * Logic:
     *   1. Gọi tu_dong_dong_bo_lich_trong_ngay() để bảo đảm số liệu đúng thực tế.
     *   2. Đếm số lịch hẹn đang hiệu lực và số lịch trong Tab Lịch đã hủy.
     *   3. Đếm số ca trên Danh sách khám hôm nay theo đầy đủ 8 trạng thái.
     *   4. Khóa 'doanh_thu_hoa_don' để null (chờ ghép Giai đoạn 4 - Quản lý hóa đơn).
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function lay_thong_ke_trang_tong_quan_hom_nay(
        PDO $ket_noi,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        self::tu_dong_dong_bo_lich_trong_ngay($ket_noi, 0, $thoi_diem_gia_lap);

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        // 1. Thống kê nhóm Quản lý lịch hẹn (Trang 3)
        $lich_hieu_luc = $ket_noi->query(
            "SELECT ngay_kham, nhan_lich_su_kham FROM lich_hen WHERE trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN')"
        )->fetchAll(PDO::FETCH_ASSOC);

        $tk_lich_hen = [
            'tong_dang_hieu_luc'   => count($lich_hieu_luc),
            'dat_trong_ngay'       => 0,
            'dat_ngay_khac'        => 0,
            'chua_co_lich_su_kham' => 0,
            'da_co_lich_su_kham'   => 0,
            'so_lich_da_huy'       => (int)$ket_noi->query("SELECT COUNT(*) FROM lich_hen WHERE trang_thai = 'DA_HUY'")->fetchColumn(),
        ];
        foreach ($lich_hieu_luc as $dong) {
            if ($dong['ngay_kham'] === $hom_nay) {
                $tk_lich_hen['dat_trong_ngay']++;
            } else {
                $tk_lich_hen['dat_ngay_khac']++;
            }
            if ($dong['nhan_lich_su_kham'] === 'CHUA_CO_LICH_SU_KHAM') {
                $tk_lich_hen['chua_co_lich_su_kham']++;
            } else {
                $tk_lich_hen['da_co_lich_su_kham']++;
            }
        }

        // 2. Thống kê nhóm Danh sách khám hôm nay theo đủ từng trạng thái (Trang 2)
        $theo_trang_thai = [
            'CHUA_DEN'               => 0,
            'DA_DEN_THIEU_THONG_TIN' => 0,
            'CHO_KHAM'               => 0,
            'DANG_KHAM'              => 0,
            'CHO_THANH_TOAN'         => 0,
            'DA_THANH_TOAN'          => 0,
            'DA_HUY_LUOT'            => 0,
            'KHACH_VANG_MAT'         => 0,
        ];

        $stmt_l = $ket_noi->prepare(
            "SELECT trang_thai, COUNT(*) AS sl FROM lich_hen
             WHERE ngay_kham = ? AND trang_thai IN ('CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'KHACH_VANG_MAT')
             GROUP BY trang_thai"
        );
        $stmt_l->execute([$hom_nay]);
        foreach ($stmt_l->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $theo_trang_thai[(string)$r['trang_thai']] = (int)$r['sl'];
        }

        $stmt_hd = $ket_noi->prepare(
            "SELECT trang_thai, COUNT(*) AS sl FROM luot_tiep_nhan_hang_doi
             WHERE ngay_kham = ?
             GROUP BY trang_thai"
        );
        $stmt_hd->execute([$hom_nay]);
        foreach ($stmt_hd->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $tt = (string)$r['trang_thai'];
            if (array_key_exists($tt, $theo_trang_thai)) {
                $theo_trang_thai[$tt] = (int)$r['sl'];
            }
        }

        $tong_ca_hom_nay = array_sum($theo_trang_thai);

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'THANH_CONG',
            "Tải thống kê Trang Tổng quan ngày {$hom_nay} thành công.",
            [
                'ngay_thong_ke'          => $hom_nay,
                'lich_hen'               => $tk_lich_hen,
                'danh_sach_kham_hom_nay' => [
                    'tong_so_ca'      => $tong_ca_hom_nay,
                    'theo_trang_thai' => $theo_trang_thai,
                ],
                // Dành chỗ đồng bộ Trang 4 (Quản lý hóa đơn - Giai đoạn 4)
                'doanh_thu_hoa_don'      => null,
            ]
        );
    }

    /**
     * ========================================================================
     * [HỆ THỐNG ĐỒNG BỘ NGÀY KHÁM] TỰ CHUYỂN LỊCH ĐẾN NGÀY & CẬP NHẬT VẮNG MẶT
     * ========================================================================
     * Mục đích:
     *   Tự động chuyển các lịch đến ngày khám (ngay_kham = hôm nay) từ [DA_DAT_LICH]
     *   sang [CHUA_DEN] trong Danh sách Tiếp nhận hôm nay (CHƯA đẩy lên Bác sĩ),
     *   đồng thời chuyển các lịch quá khung giờ không có mặt sang [KHACH_VANG_MAT].
     * Logic:
     *   1. UPDATE các lịch DA_DAT_LICH có ngay_kham = hôm nay -> CHUA_DEN.
     *   2. Kiểm tra các lịch CHUA_DEN hôm nay mà giờ hiện tại đã vượt qua cuối khung giờ
     *      (hoặc cuối khung + $phut_dem_vang_mat) -> chuyển sang KHACH_VANG_MAT & báo TV1.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $phut_dem_vang_mat : Thời gian đệm sau khung giờ hẹn (mặc định 0 phút theo cuối khung).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function tu_dong_dong_bo_lich_trong_ngay(
        PDO $ket_noi,
        int $phut_dem_vang_mat = 0,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        $thoi_gian_str = $hien_tai->format('Y-m-d H:i:s');

        // 1. Tự chuyển lịch đến ngày khám sang trạng thái [CHUA_DEN]
        $stmt_chuyen = $ket_noi->prepare(
            "UPDATE lich_hen SET trang_thai = 'CHUA_DEN', thoi_diem_cap_nhat = ?
             WHERE ngay_kham = ? AND trang_thai = 'DA_DAT_LICH'"
        );
        $stmt_chuyen->execute([$thoi_gian_str, $hom_nay]);
        $so_lich_chuyen_chua_den = $stmt_chuyen->rowCount();

        // 2. Chuyển lịch quá khung giờ hôm nay không đến sang [KHACH_VANG_MAT]
        $danh_sach_ca = BoKiemTraDuLieu::lay_cau_hinh_3_ca_kham($ket_noi);
        $phut_hien_tai = BoKiemTraDuLieu::chuyen_gio_thanh_phut($hien_tai->format('H:i'));

        $stmt_chua_den = $ket_noi->prepare(
            "SELECT ma_lich_hen, ma_tai_khoan_phu_huynh, so_dien_thoai, ma_ca, khung_gio
             FROM lich_hen WHERE ngay_kham = ? AND trang_thai = 'CHUA_DEN'"
        );
        $stmt_chua_den->execute([$hom_nay]);
        $cac_lich_chua_den = $stmt_chua_den->fetchAll(PDO::FETCH_ASSOC);

        $so_lich_vang_mat = 0;
        $stmt_vang = $ket_noi->prepare(
            "UPDATE lich_hen SET trang_thai = 'KHACH_VANG_MAT', thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
        );

        foreach ($cac_lich_chua_den as $lich) {
            $do_dai_khung = (int)($danh_sach_ca[$lich['ma_ca']]['do_dai_khung_phut'] ?? 60);
            $phut_ket_thuc_khung = BoKiemTraDuLieu::chuyen_gio_thanh_phut((string)$lich['khung_gio']) + $do_dai_khung + max(0, $phut_dem_vang_mat);

            if ($phut_hien_tai > $phut_ket_thuc_khung) {
                $stmt_vang->execute([$thoi_gian_str, (int)$lich['ma_lich_hen']]);
                $so_lich_vang_mat++;

                if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
                    BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                        $ket_noi,
                        'PHU_HUYNH',
                        (int)$lich['ma_tai_khoan_phu_huynh'],
                        (string)$lich['so_dien_thoai'],
                        'Lịch hẹn đã quá khung giờ (Vắng mặt)',
                        "Lịch hẹn hôm nay lúc {$lich['khung_gio']} đã quá khung giờ khám. Nếu bạn vẫn đến phòng khám trong ca, vui lòng gặp Lễ tân để được tiếp nhận trực tiếp."
                    );
                }
            }
        }

        return [
            'so_lich_chuyen_chua_den' => $so_lich_chuyen_chua_den,
            'so_lich_vang_mat'        => $so_lich_vang_mat,
        ];
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-01] LẤY DANH SÁCH LỊCH HẸN + LỌC LỊCH SỬ KHÁM & PHÂN TRANG
     * ========================================================================
     * Mục đích:
     *   Hiển thị bảng Danh sách Lịch hẹn của Lễ tân (KHÔNG hiện cột Trạng thái trên
     *   bảng chính; tách riêng Tab "Lịch đã hủy" để bấm Hoàn tác/Đặt lại), hỗ trợ
     *   Bộ lọc Lịch sử khám ([CHUA_CO_LICH_SU_KHAM] vs [DA_CO_LICH_SU_KHAM]) giúp
     *   Lễ tân lọc riêng lịch từ khách vãng lai / TK chưa khám để Xóa/Hủy hàng loạt.
     * Logic:
     *   1. Tách 2 Tab: 'HIEU_LUC' (DA_DAT_LICH / CHUA_DEN) và 'DA_HUY' (DA_HUY).
     *   2. Lọc đa điều kiện: Từ-Đến ngày, Trong ngày/Ngày khác, Lịch sử khám, Ca,
     *      Bác sĩ, Chuyên khoa, Loại lịch, Kênh đặt, và tìm nhanh không dấu (Tên bé /
     *      Người giám hộ / SĐT — hỗ trợ cả Live Search lẫn nhấn Enter).
     *   3. Phân trang chuẩn mặc định 15 dòng/trang, đánh STT dòng liên tục, kèm thống kê nhanh.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $bo_loc            : ['tab', 'tu_khoa', 'tu_ngay', 'den_ngay', 'phan_loai_ngay',
     *                           'nhan_lich_su_kham', 'ma_ca', 'ma_bac_si', 'ma_chuyen_khoa',
     *                           'loai_lich_hen', 'kenh_dat', 'trang', 'so_dong_moi_trang'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function lay_danh_sach_lich_hen_le_tan(
        PDO $ket_noi,
        array $bo_loc = [],
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        $tab = strtoupper(trim((string)($bo_loc['tab'] ?? 'HIEU_LUC')));

        $dieu_kien = [];
        $tham_so = [];

        if ($tab === 'DA_HUY') {
            $dieu_kien[] = "l.trang_thai = 'DA_HUY'";
        } else {
            $tab = 'HIEU_LUC';
            $dieu_kien[] = "l.trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN')";
        }

        if (!empty($bo_loc['tu_ngay'])) {
            $dieu_kien[] = 'l.ngay_kham >= ?';
            $tham_so[] = trim((string)$bo_loc['tu_ngay']);
        }
        if (!empty($bo_loc['den_ngay'])) {
            $dieu_kien[] = 'l.ngay_kham <= ?';
            $tham_so[] = trim((string)$bo_loc['den_ngay']);
        }

        $phan_loai_ngay = strtoupper(trim((string)($bo_loc['phan_loai_ngay'] ?? '')));
        if ($phan_loai_ngay === 'TRONG_NGAY') {
            $dieu_kien[] = 'l.ngay_kham = ?';
            $tham_so[] = $hom_nay;
        } elseif ($phan_loai_ngay === 'NGAY_KHAC') {
            $dieu_kien[] = 'l.ngay_kham > ?';
            $tham_so[] = $hom_nay;
        }

        // Bộ lọc chuyên biệt kiểm soát Spam theo Lịch sử khám (Quy ước 7)
        $nhan_lsk = strtoupper(trim((string)($bo_loc['nhan_lich_su_kham'] ?? '')));
        if (in_array($nhan_lsk, ['CHUA_CO_LICH_SU_KHAM', 'DA_CO_LICH_SU_KHAM'], true)) {
            $dieu_kien[] = 'l.nhan_lich_su_kham = ?';
            $tham_so[] = $nhan_lsk;
        }

        if (!empty($bo_loc['ma_ca'])) {
            $dieu_kien[] = 'l.ma_ca = ?';
            $tham_so[] = strtoupper(trim((string)$bo_loc['ma_ca']));
        }
        if (!empty($bo_loc['ma_bac_si'])) {
            $dieu_kien[] = 'l.ma_bac_si = ?';
            $tham_so[] = (int)$bo_loc['ma_bac_si'];
        }
        if (!empty($bo_loc['ma_chuyen_khoa'])) {
            $dieu_kien[] = 'l.ma_chuyen_khoa = ?';
            $tham_so[] = (int)$bo_loc['ma_chuyen_khoa'];
        }
        if (!empty($bo_loc['loai_lich_hen'])) {
            $dieu_kien[] = 'l.loai_lich_hen = ?';
            $tham_so[] = strtoupper(trim((string)$bo_loc['loai_lich_hen']));
        }
        if (!empty($bo_loc['kenh_dat'])) {
            $dieu_kien[] = 'l.kenh_dat = ?';
            $tham_so[] = strtoupper(trim((string)$bo_loc['kenh_dat']));
        }

        $menh_de_where = implode(' AND ', $dieu_kien);
        $sql_goc = "SELECT l.*, b.ho_ten_be, b.ho_ten_be_khong_dau, bs.ho_ten AS ten_bac_si, ck.ten_chuyen_khoa
                    FROM lich_hen l
                    LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = l.ma_benh_nhi
                    LEFT JOIN bac_si bs ON bs.ma_bac_si = l.ma_bac_si
                    LEFT JOIN chuyen_khoa ck ON ck.ma_chuyen_khoa = l.ma_chuyen_khoa
                    WHERE {$menh_de_where}
                    ORDER BY l.ngay_kham ASC, l.khung_gio ASC, l.ma_lich_hen ASC";
        $stmt = $ket_noi->prepare($sql_goc);
        $stmt->execute($tham_so);
        $tat_ca_dong = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Lọc từ khóa tìm kiếm trực tiếp không phân biệt dấu tiếng Việt (tương thích 100% MySQL & SQLite)
        $tu_khoa_tho = trim((string)($bo_loc['tu_khoa'] ?? ''));
        if ($tu_khoa_tho !== '') {
            $tu_khoa_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($tu_khoa_tho);
            $kt_sdt_tim = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($tu_khoa_tho, false);
            $sdt_tim = ($kt_sdt_tim['hop_le'] && $kt_sdt_tim['gia_tri'] !== null) ? (string)$kt_sdt_tim['gia_tri'] : $tu_khoa_khong_dau;

            $tat_ca_dong = array_values(array_filter(
                $tat_ca_dong,
                static function (array $dong) use ($tu_khoa_khong_dau, $sdt_tim): bool {
                    $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($dong['ho_ten_be'] ?? ''));
                    $ten_ph_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$dong['ho_ten_nguoi_giam_ho']);
                    $sdt_dong = (string)$dong['so_dien_thoai'];

                    return str_contains($ten_be_kd, $tu_khoa_khong_dau)
                        || str_contains($ten_ph_kd, $tu_khoa_khong_dau)
                        || str_contains($sdt_dong, $sdt_tim)
                        || str_contains($sdt_dong, $tu_khoa_khong_dau);
                }
            ));
        }

        // Thống kê nhanh số lượng lịch theo nhóm lịch sử khám & phân loại ngày
        $thong_ke = [
            'tong_so'               => count($tat_ca_dong),
            'chua_co_lich_su_kham'  => 0,
            'da_co_lich_su_kham'    => 0,
            'trong_ngay'            => 0,
            'ngay_khac'             => 0,
        ];
        foreach ($tat_ca_dong as $d) {
            if ($d['nhan_lich_su_kham'] === 'CHUA_CO_LICH_SU_KHAM') {
                $thong_ke['chua_co_lich_su_kham']++;
            } else {
                $thong_ke['da_co_lich_su_kham']++;
            }
            if ($d['ngay_kham'] === $hom_nay) {
                $thong_ke['trong_ngay']++;
            } else {
                $thong_ke['ngay_khac']++;
            }
        }

        $phan_trang = BoKiemTraDuLieu::chuan_hoa_phan_trang(
            (int)($bo_loc['trang'] ?? 1),
            (int)($bo_loc['so_dong_moi_trang'] ?? BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH),
            count($tat_ca_dong)
        );

        if (empty($tat_ca_dong)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANH_SACH_RONG',
                $tab === 'DA_HUY'
                    ? 'Hiện chưa có lịch hẹn nào trong Tab Lịch đã hủy.'
                    : 'Không tìm thấy lịch hẹn nào khớp bộ lọc hiện tại.',
                ['tab' => $tab, 'danh_sach' => [], 'thong_ke' => $thong_ke],
                [],
                $phan_trang
            );
        }

        $lat_cat = array_slice($tat_ca_dong, $phan_trang['vi_tri_bat_dau'], $phan_trang['so_dong_moi_trang']);
        $ds_chuan = [];

        foreach ($lat_cat as $chi_so => $dong) {
            $ds_chuan[] = [
                'stt_dong'              => $phan_trang['stt_bat_dau'] + $chi_so,
                'ma_lich_hen'           => (int)$dong['ma_lich_hen'],
                'ma_nhom_lich'          => $dong['ma_nhom_lich'],
                'phan_loai_ngay'        => ($dong['ngay_kham'] === $hom_nay) ? 'Đặt trong ngày' : 'Đặt ngày khác',
                'nhan_lich_su_kham'     => $dong['nhan_lich_su_kham'],
                'ngay_kham'             => $dong['ngay_kham'],
                'ma_ca'                 => $dong['ma_ca'],
                'khung_gio'             => $dong['khung_gio'],
                'ten_be'                => $dong['ho_ten_be'] ?: 'Chưa có thông tin bé',
                'ho_ten_nguoi_giam_ho'  => $dong['ho_ten_nguoi_giam_ho'],
                'so_dien_thoai'         => $dong['so_dien_thoai'],
                'loai_lich_hen'         => $dong['loai_lich_hen'],
                'ten_chuyen_khoa'       => $dong['ten_chuyen_khoa'],
                'ten_bac_si'            => $dong['ten_bac_si'] ?: 'Nhân viên tự sắp xếp',
                'kenh_dat'              => $dong['kenh_dat'],
                'ghi_chu_khach'         => $dong['ghi_chu_khach'],
                'ghi_chu_noi_bo'        => $dong['ghi_chu_noi_bo'],
                'co_khach_vua_cap_nhat' => ((int)$dong['co_khach_vua_cap_nhat'] === 1),
                'so_lan_doi_lich'       => (int)$dong['so_lan_doi_lich'],
                // Chỉ dùng ở Tab Lịch đã hủy để hiện nút [Hoàn tác / Đặt lại] (Quy ước 2)
                'ly_do_huy'             => $tab === 'DA_HUY' ? $dong['ly_do_huy'] : null,
                'hien_nut_hoan_tac'     => ($tab === 'DA_HUY'),
            ];
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'THANH_CONG',
            'Tải danh sách lịch hẹn thành công.',
            ['tab' => $tab, 'an_cot_trang_thai' => ($tab === 'HIEU_LUC'), 'danh_sach' => $ds_chuan, 'thong_ke' => $thong_ke],
            [],
            $phan_trang
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-02] NHÂN VIÊN SỬA / ĐỔI NGÀY-GIỜ-BS LỊCH HẸN
     * ========================================================================
     * Mục đích:
     *   Cho phép Lễ tân cập nhật thông tin, đổi ngày/giờ/BS theo lưới giờ trống
     *   3 ca (bao gồm hỗ trợ khách vãng lai gọi hotline) và đồng bộ tức thời lên TV1.
     * Logic:
     *   1. Tìm lịch hẹn; KHÓA đổi giờ nếu bé đã vào [CHO_KHAM] trở đi (Quy ước 3).
     *   2. Nếu có đổi ngày/giờ -> kiểm tra 3 ca động Admin (khóa ca đang diễn ra) & slot BS mới.
     *   3. Cập nhật DB, xóa cờ co_khach_vua_cap_nhat, ghi nhật ký & đồng bộ lên Cổng PH TV1.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $ma_lich_hen       : ID lịch hẹn cần sửa/đổi.
     *   - $du_lieu           : ['ho_ten_nguoi_giam_ho', 'so_dien_thoai', 'loai_lich_hen',
     *                           'ma_bac_si', 'ma_chuyen_khoa', 'ngay_kham', 'khung_gio',
     *                           'ghi_chu_khach', 'ghi_chu_noi_bo', 'ly_do_doi'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function sua_hoac_doi_lich_hen_tai_le_tan(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_lich_hen,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $stmt = $ket_noi->prepare('SELECT * FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
        $stmt->execute([$ma_lich_hen]);
        $lich = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn cần cập nhật.');
        }

        // Quy ước 3: Khóa đổi giờ khi bé đã vào [CHO_KHAM] trở đi
        if (in_array((string)$lich['trang_thai'], ['CHO_KHAM', 'DANG_KHAM', 'CHO_THANH_TOAN', 'DA_THANH_TOAN', 'DA_HUY_LUOT'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'KHOA_DOI_GIO_DA_VAO_HANG_DOI',
                'Bệnh nhi đã vào Hàng đợi chờ khám nên bị khóa đổi giờ hẹn (nếu cần đổi bác sĩ hoặc hủy lượt, vui lòng thao tác tại Danh sách Hàng đợi).'
            );
        }

        $loi = [];
        $kt_ten = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten_nguoi_giam_ho'] ?? $lich['ho_ten_nguoi_giam_ho']), 'Người giám hộ', true);
        if (!$kt_ten['hop_le']) {
            $loi['ho_ten_nguoi_giam_ho'] = $kt_ten['loi'];
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai'] ?? $lich['so_dien_thoai']), true);
        if (!$kt_sdt['hop_le']) {
            $loi['so_dien_thoai'] = $kt_sdt['loi'];
        }
        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thông tin cập nhật chưa hợp lệ.', null, $loi);
        }

        $ngay_moi = trim((string)($du_lieu['ngay_kham'] ?? $lich['ngay_kham']));
        $gio_moi = substr(trim((string)($du_lieu['khung_gio'] ?? $lich['khung_gio'])), 0, 5);
        $ma_bs_moi = array_key_exists('ma_bac_si', $du_lieu)
            ? (!empty($du_lieu['ma_bac_si']) ? (int)$du_lieu['ma_bac_si'] : null)
            : ($lich['ma_bac_si'] !== null ? (int)$lich['ma_bac_si'] : null);
        $co_doi_ngay_gio = ($ngay_moi !== $lich['ngay_kham'] || $gio_moi !== substr((string)$lich['khung_gio'], 0, 5));
        $co_doi_bs = ($ma_bs_moi !== ($lich['ma_bac_si'] !== null ? (int)$lich['ma_bac_si'] : null));

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $ma_ca_moi = (string)$lich['ma_ca'];

        if ($co_doi_ngay_gio) {
            $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_moi, $gio_moi, $thoi_diem_gia_lap);
            if (!$kt_tg['thanh_cong']) {
                return $kt_tg;
            }
            $ma_ca_moi = (string)$kt_tg['du_lieu']['ma_ca'];
        }

        if ($ma_bs_moi !== null && ($co_doi_ngay_gio || $co_doi_bs)) {
            $luoi = BoKiemTraDuLieu::lay_danh_sach_khung_gio_trong($ket_noi, $ma_bs_moi, $ngay_moi, $ma_lich_hen, $thoi_diem_gia_lap);
            $slot_hop_le = false;
            if ($luoi['thanh_cong']) {
                foreach ($luoi['du_lieu']['luoi_ca'] as $ca_info) {
                    foreach ($ca_info['danh_sach_khung'] as $slot) {
                        if ($slot['khung_gio'] === $gio_moi && $slot['co_the_chon']) {
                            $slot_hop_le = true;
                            break 2;
                        }
                    }
                }
            }
            if (!$slot_hop_le) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'KHUNG_GIO_KHONG_KHA_DUNG',
                    'Bác sĩ đang nghỉ hoặc khung giờ mới đã kín. Vui lòng chọn giờ/bác sĩ khác.',
                    null,
                    ['khung_gio' => 'Khung giờ mới không khả dụng.']
                );
            }
        }

        $loai_moi = strtoupper(trim((string)($du_lieu['loai_lich_hen'] ?? $lich['loai_lich_hen'])));
        $ma_ck_moi = array_key_exists('ma_chuyen_khoa', $du_lieu)
            ? (!empty($du_lieu['ma_chuyen_khoa']) ? (int)$du_lieu['ma_chuyen_khoa'] : null)
            : ($lich['ma_chuyen_khoa'] !== null ? (int)$lich['ma_chuyen_khoa'] : null);
        $trang_thai_moi = ($ngay_moi === $hien_tai->format('Y-m-d')) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_gian_str = $hien_tai->format('Y-m-d H:i:s');

        $ket_noi->prepare(
            'UPDATE lich_hen
             SET ho_ten_nguoi_giam_ho = ?, so_dien_thoai = ?, loai_lich_hen = ?, ma_chuyen_khoa = ?,
                 ma_bac_si = ?, ngay_kham = ?, ma_ca = ?, khung_gio = ?, trang_thai = ?,
                 ghi_chu_khach = ?, ghi_chu_noi_bo = ?, co_khach_vua_cap_nhat = 0,
                 so_lan_doi_lich = so_lan_doi_lich + ?, thoi_diem_cap_nhat = ?
             WHERE ma_lich_hen = ?'
        )->execute([
            $kt_ten['gia_tri'],
            $kt_sdt['gia_tri'],
            $loai_moi,
            $ma_ck_moi,
            $ma_bs_moi,
            $ngay_moi,
            $ma_ca_moi,
            $gio_moi,
            $trang_thai_moi,
            trim((string)($du_lieu['ghi_chu_khach'] ?? ($lich['ghi_chu_khach'] ?? ''))) ?: null,
            trim((string)($du_lieu['ghi_chu_noi_bo'] ?? ($lich['ghi_chu_noi_bo'] ?? ''))) ?: null,
            $co_doi_ngay_gio ? 1 : 0,
            $thoi_gian_str,
            $ma_lich_hen,
        ]);

        $ly_do_doi = trim((string)($du_lieu['ly_do_doi'] ?? 'Cập nhật theo yêu cầu khách'));

        if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$lich['ma_tai_khoan_phu_huynh'],
                (string)$kt_sdt['gia_tri'],
                'Lịch hẹn đã được Lễ tân cập nhật',
                "Lịch hẹn của bạn đã cập nhật sang ngày {$ngay_moi} lúc {$gio_moi}. Ghi chú: {$ly_do_doi}"
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'CAP_NHAT_LICH_THANH_CONG',
            'Đã cập nhật lịch hẹn và đồng bộ lên Cổng Phụ huynh.',
            ['ma_lich_hen' => $ma_lich_hen, 'ngay_kham' => $ngay_moi, 'khung_gio' => $gio_moi]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-03] HỦY 1 LỊCH HẸN TẠI LỄ TÂN
     * ========================================================================
     * Mục đích:
     *   Hủy lịch hẹn (bao gồm xử lý thay khách vãng lai qua hotline); chuyển lịch
     *   sang Tab "Lịch đã hủy" kèm khả năng Hoàn tác/Đặt lại; nếu bé đang ở [CHO_KHAM]
     *   thì tự động gọi huy_luot_hang_doi() để khóa & ẩn hoàn toàn bên Bác sĩ.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_nhan_vien : ID nhân viên thực hiện.
     *   - $ma_lich_hen  : ID lịch hẹn cần hủy.
     *   - $ly_do_huy    : Lý do hủy bắt buộc (*).
     *   - $ghi_chu_them : Ghi chú bổ sung (tùy chọn).
     */
    public static function huy_lich_hen_le_tan(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_lich_hen,
        string $ly_do_huy,
        ?string $ghi_chu_them = null
    ): array {
        $ly_do = trim($ly_do_huy);
        if ($ly_do === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn hoặc nhập lý do hủy lịch.', null, ['ly_do_huy' => 'Bắt buộc nhập lý do hủy.']);
        }

        $stmt = $ket_noi->prepare('SELECT * FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
        $stmt->execute([$ma_lich_hen]);
        $lich = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn.');
        }

        // Ngoại lệ Luồng LT-1: Nếu bé đã vào [CHO_KHAM] -> gọi Hủy lượt Hàng đợi để khóa & ẩn bên Bác sĩ
        if ($lich['trang_thai'] === 'CHO_KHAM') {
            $stmt_luot = $ket_noi->prepare("SELECT ma_luot FROM luot_tiep_nhan_hang_doi WHERE ma_lich_hen = ? AND trang_thai = 'CHO_KHAM' LIMIT 1");
            $stmt_luot->execute([$ma_lich_hen]);
            $ma_luot = $stmt_luot->fetchColumn();
            if ($ma_luot !== false) {
                return self::huy_luot_hang_doi($ket_noi, $ma_nhan_vien, (int)$ma_luot, $ly_do, $ghi_chu_them);
            }
        }

        if (in_array((string)$lich['trang_thai'], ['DANG_KHAM', 'CHO_THANH_TOAN', 'DA_THANH_TOAN'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_HUY_DA_VAO_KHAM', 'Ca khám đã bắt đầu hoặc đã thanh toán nên không thể hủy.');
        }

        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        $ly_do_day_du = trim($ly_do . (!empty($ghi_chu_them) ? ' - ' . trim($ghi_chu_them) : ''));

        $ket_noi->prepare(
            "UPDATE lich_hen SET trang_thai = 'DA_HUY', ly_do_huy = ?, thoi_diem_huy = ?, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
        )->execute([$ly_do_day_du, $thoi_diem, $thoi_diem, $ma_lich_hen]);

        if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$lich['ma_tai_khoan_phu_huynh'],
                (string)$lich['so_dien_thoai'],
                'Lịch hẹn đã được hủy',
                "Lịch hẹn ngày {$lich['ngay_kham']} lúc {$lich['khung_gio']} đã được hủy tại quầy Lễ tân. Lý do: {$ly_do_day_du}"
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'HUY_LICH_THANH_CONG',
            'Đã hủy lịch hẹn và chuyển sang Tab "Lịch đã hủy" (có thể bấm Hoàn tác / Đặt lại nếu cần).',
            ['ma_lich_hen' => $ma_lich_hen, 'hien_nut_hoan_tac' => true]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-01 & LT-03] XÓA / HỦY HÀNG LOẠT LỊCH SPAM (QUY ƯỚC 7)
     * ========================================================================
     * Mục đích:
     *   Cho phép Lễ tân tích chọn nhiều lịch (đặc biệt sau khi lọc nhóm
     *   [CHUA_CO_LICH_SU_KHAM]) và bấm Xóa/Hủy hàng loạt trong 1 giao dịch an toàn.
     * Logic:
     *   1. Kiểm tra danh sách mã lịch không rỗng & lý do hủy (*).
     *   2. Trong Transaction: duyệt từng lịch, chỉ hủy các lịch ở trạng thái hiệu lực
     *      (DA_DAT_LICH / CHUA_DEN), bỏ qua an toàn các lịch đã vào khám hoặc không tồn tại.
     *   3. Ghi nhật ký thao tác & trả thống kê rõ số lượng đã hủy / bỏ qua.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $danh_sach_ma_lich : Mảng ID lịch đã tích chọn trên Form LT-01.
     *   - $ly_do_huy         : Lý do hủy hàng loạt (VD: 'Lịch ảo / Spam').
     */
    public static function xoa_hoac_huy_hang_loat_lich_spam(
        PDO $ket_noi,
        int $ma_nhan_vien,
        array $danh_sach_ma_lich,
        string $ly_do_huy = 'Lịch ảo / Spam'
    ): array {
        $ds_id = array_values(array_unique(array_filter(array_map('intval', $danh_sach_ma_lich), static fn(int $id): bool => $id > 0)));
        if (empty($ds_id)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'CHUA_CHON_LICH', 'Vui lòng tích chọn ít nhất 1 lịch hẹn để hủy hàng loạt.');
        }

        $ly_do = trim($ly_do_huy);
        if ($ly_do === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng nhập lý do hủy hàng loạt.', null, ['ly_do_huy' => 'Bắt buộc có lý do hủy.']);
        }

        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        $ds_da_huy = [];
        $ds_bo_qua = [];

        try {
            $ket_noi->beginTransaction();

            $stmt_tim = $ket_noi->prepare('SELECT ma_lich_hen, trang_thai, nhan_lich_su_kham, ma_tai_khoan_phu_huynh, so_dien_thoai, ngay_kham, khung_gio FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
            $stmt_huy = $ket_noi->prepare(
                "UPDATE lich_hen SET trang_thai = 'DA_HUY', ly_do_huy = ?, thoi_diem_huy = ?, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
            );

            foreach ($ds_id as $ma_lich) {
                $stmt_tim->execute([$ma_lich]);
                $lich = $stmt_tim->fetch(PDO::FETCH_ASSOC);
                if (!$lich) {
                    $ds_bo_qua[] = ['ma_lich_hen' => $ma_lich, 'ly_do' => 'Không tồn tại'];
                    continue;
                }
                if (!in_array((string)$lich['trang_thai'], ['DA_DAT_LICH', 'CHUA_DEN'], true)) {
                    $ds_bo_qua[] = ['ma_lich_hen' => $ma_lich, 'ly_do' => "Trạng thái hiện tại ({$lich['trang_thai']}) không thể hủy hàng loạt"];
                    continue;
                }

                $stmt_huy->execute([$ly_do, $thoi_diem, $thoi_diem, $ma_lich]);
                $ds_da_huy[] = $ma_lich;

                if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
                    BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                        $ket_noi,
                        'PHU_HUYNH',
                        (int)$lich['ma_tai_khoan_phu_huynh'],
                        (string)$lich['so_dien_thoai'],
                        'Lịch hẹn đã bị hủy bởi phòng khám',
                        "Lịch hẹn ngày {$lich['ngay_kham']} lúc {$lich['khung_gio']} đã bị hủy. Lý do: {$ly_do}"
                    );
                }
            }

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'HUY_HANG_LOAT_THANH_CONG',
                'Đã hủy hàng loạt ' . count($ds_da_huy) . ' lịch hẹn' . (!empty($ds_bo_qua) ? ' (bỏ qua ' . count($ds_bo_qua) . ' lịch không hợp lệ).' : '.'),
                [
                    'so_luong_da_huy' => count($ds_da_huy),
                    'danh_sach_da_huy' => $ds_da_huy,
                    'danh_sach_bo_qua' => $ds_bo_qua,
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Không thể thực hiện hủy hàng loạt. Đã hoàn nguyên dữ liệu an toàn.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-03] HOÀN TÁC / ĐẶT LẠI TỪ TAB "LỊCH ĐÃ HỦY"
     * ========================================================================
     * Mục đích:
     *   Khôi phục lịch vừa hủy trong Tab "Lịch đã hủy" sau khi kiểm tra lại
     *   khung giờ 3 ca & độ trống slot; đồng bộ ngược lên Cổng Phụ huynh TV1.
     * Logic:
     *   1. Kiểm tra lịch đang ở trạng thái DA_HUY.
     *   2. Kiểm tra điều kiện 3 ca (khóa ca đang diễn ra) & bác sĩ có còn trống slot không.
     *      - Nếu slot cũ còn trống -> khôi phục sang DA_DAT_LICH (hoặc CHUA_DEN nếu hôm nay).
     *      - Nếu slot cũ đã bị người khác đặt hoặc ca đã bắt đầu -> trả mã
     *        'SLOT_CU_KHONG_KHA_DUNG' kèm toàn bộ dữ liệu cũ để UI mở Form đặt lại giờ mới.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $ma_lich_hen       : ID lịch trong Tab "Lịch đã hủy".
     *   - $ngay_moi          : Ngày mới nếu Lễ tân chọn Đặt lại sang ngày khác (tùy chọn).
     *   - $gio_moi           : Khung giờ mới nếu chọn Đặt lại (tùy chọn).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function hoan_tac_hoac_dat_lai_lich_da_huy(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_lich_hen,
        ?string $ngay_moi = null,
        ?string $gio_moi = null,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $stmt = $ket_noi->prepare('SELECT * FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
        $stmt->execute([$ma_lich_hen]);
        $lich = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$lich || $lich['trang_thai'] !== 'DA_HUY') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_THE_HOAN_TAC', 'Lịch hẹn không nằm trong danh sách Đã hủy.');
        }

        $ngay_dich = ($ngay_moi !== null && trim($ngay_moi) !== '') ? trim($ngay_moi) : (string)$lich['ngay_kham'];
        $gio_dich = ($gio_moi !== null && trim($gio_moi) !== '') ? substr(trim($gio_moi), 0, 5) : substr((string)$lich['khung_gio'], 0, 5);

        $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_dich, $gio_dich, $thoi_diem_gia_lap);
        if (!$kt_tg['thanh_cong']) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'SLOT_CU_KHONG_KHA_DUNG',
                $kt_tg['thong_bao'] . ' Bạn có thể chọn ngày/khung giờ mới để đặt lại từ thông tin cũ.',
                ['du_lieu_lich_cu' => $lich]
            );
        }

        if (!empty($lich['ma_bac_si'])) {
            $luoi = BoKiemTraDuLieu::lay_danh_sach_khung_gio_trong($ket_noi, (int)$lich['ma_bac_si'], $ngay_dich, $ma_lich_hen, $thoi_diem_gia_lap);
            $slot_con_trong = false;
            if ($luoi['thanh_cong']) {
                foreach ($luoi['du_lieu']['luoi_ca'] as $ca_info) {
                    foreach ($ca_info['danh_sach_khung'] as $slot) {
                        if ($slot['khung_gio'] === $gio_dich && $slot['co_the_chon']) {
                            $slot_con_trong = true;
                            break 2;
                        }
                    }
                }
            }
            if (!$slot_con_trong) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'SLOT_CU_KHONG_KHA_DUNG',
                    "Khung giờ {$gio_dich} ngày {$ngay_dich} hiện đã kín hoặc bác sĩ đang nghỉ. Vui lòng chọn giờ mới để đặt lại.",
                    ['du_lieu_lich_cu' => $lich]
                );
            }
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $trang_thai_khoi_phuc = ($ngay_dich === $hien_tai->format('Y-m-d')) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_diem = $hien_tai->format('Y-m-d H:i:s');

        $ket_noi->prepare(
            'UPDATE lich_hen
             SET ngay_kham = ?, ma_ca = ?, khung_gio = ?, trang_thai = ?,
                 ly_do_huy = NULL, thoi_diem_huy = NULL, thoi_diem_cap_nhat = ?
             WHERE ma_lich_hen = ?'
        )->execute([
            $ngay_dich,
            $kt_tg['du_lieu']['ma_ca'],
            $gio_dich,
            $trang_thai_khoi_phuc,
            $thoi_diem,
            $ma_lich_hen,
        ]);

        if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$lich['ma_tai_khoan_phu_huynh'],
                (string)$lich['so_dien_thoai'],
                'Lịch hẹn đã được khôi phục / đặt lại',
                "Lịch hẹn của bạn đã được Lễ tân khôi phục cho ngày {$ngay_dich} lúc {$gio_dich}."
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'HOAN_TAC_THANH_CONG',
            "Đã khôi phục lịch hẹn vào ngày {$ngay_dich} lúc {$gio_dich} và đồng bộ lên Cổng Phụ huynh.",
            ['ma_lich_hen' => $ma_lich_hen, 'trang_thai' => $trang_thai_khoi_phuc]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-1 | FORM LT-04] XỬ LÝ BÁC SĨ NGHỈ ĐỘT XUẤT & CHUYỂN LỊCH
     * ========================================================================
     * Mục đích:
     *   Đánh dấu bác sĩ nghỉ trong khoảng thời gian Từ-Đến, liệt kê toàn bộ lịch
     *   ảnh hưởng (kèm SĐT khách để gọi báo) và thực thi chuyển sang BS thay thế
     *   cùng chuyên khoa / dời ngày / hủy lịch, đồng bộ tức thời sang TV1.
     * Logic:
     *   - Nếu $ds_phuong_an rỗng -> đánh dấu BS nghỉ & trả bảng lịch ảnh hưởng + danh sách BS thay thế cùng chuyên khoa.
     *   - Nếu có $ds_phuong_an -> xử lý từng lịch theo phản hồi khách (CHUYEN_BS / DOI_NGAY / HUY) & báo TV1.
     * Biến đầu vào:
     *   - $ket_noi       : Kết nối PDO.
     *   - $ma_nhan_vien  : ID nhân viên Lễ tân.
     *   - $ma_bac_si_nghi: ID bác sĩ nghỉ đột xuất.
     *   - $nghi_tu       : Thời điểm bắt đầu nghỉ (YYYY-MM-DD HH:MM).
     *   - $nghi_den      : Thời điểm kết thúc nghỉ (YYYY-MM-DD HH:MM).
     *   - $ly_do_nghi    : Lý do nghỉ.
     *   - $ds_phuong_an  : Mảng các mục ['ma_lich_hen', 'hanh_dong' => CHUYEN_BS|DOI_NGAY|HUY, 'ma_bac_si_moi', 'ngay_moi', 'gio_moi'].
     */
    public static function xu_ly_bac_si_nghi_dot_xuat(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_bac_si_nghi,
        string $nghi_tu,
        string $nghi_den,
        string $ly_do_nghi,
        array $ds_phuong_an = []
    ): array {
        $stmt_bs = $ket_noi->prepare('SELECT * FROM bac_si WHERE ma_bac_si = ? LIMIT 1');
        $stmt_bs->execute([$ma_bac_si_nghi]);
        $bs_nghi = $stmt_bs->fetch(PDO::FETCH_ASSOC);
        if (!$bs_nghi) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_BAC_SI', 'Không tìm thấy bác sĩ cần đánh dấu nghỉ.');
        }

        if (trim($nghi_tu) === '' || trim($nghi_den) === '' || trim($nghi_den) < trim($nghi_tu)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Khoảng thời gian nghỉ Từ - Đến không hợp lệ.');
        }

        $ket_noi->prepare(
            "UPDATE bac_si SET trang_thai_truc = 'NGHI_CA', nghi_tu = ?, nghi_den = ?, ly_do_nghi = ? WHERE ma_bac_si = ?"
        )->execute([$nghi_tu, $nghi_den, trim($ly_do_nghi) ?: 'Nghỉ đột xuất', $ma_bac_si_nghi]);

        $ngay_tu = substr($nghi_tu, 0, 10);
        $ngay_den = substr($nghi_den, 0, 10);

        // Lấy bảng lịch hẹn ảnh hưởng (kèm SĐT để gọi báo khách)
        $stmt_ah = $ket_noi->prepare(
            "SELECT l.*, b.ho_ten_be
             FROM lich_hen l
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = l.ma_benh_nhi
             WHERE l.ma_bac_si = ? AND l.ngay_kham BETWEEN ? AND ?
               AND l.trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN')
             ORDER BY l.ngay_kham ASC, l.khung_gio ASC"
        );
        $stmt_ah->execute([$ma_bac_si_nghi, $ngay_tu, $ngay_den]);
        $lich_anh_huong = $stmt_ah->fetchAll(PDO::FETCH_ASSOC);

        // Lấy danh sách BS thay thế cùng chuyên khoa đang làm việc
        $stmt_tt = $ket_noi->prepare(
            "SELECT ma_bac_si, ho_ten, phong_kham FROM bac_si
             WHERE ma_chuyen_khoa = ? AND ma_bac_si != ? AND trang_thai_truc != 'NGHI_CA'"
        );
        $stmt_tt->execute([(int)$bs_nghi['ma_chuyen_khoa'], $ma_bac_si_nghi]);
        $ds_bs_thay_the = $stmt_tt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($ds_phuong_an)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DA_DANH_DAU_BS_NGHI',
                'Đã đánh dấu bác sĩ nghỉ đột xuất. Hiện có ' . count($lich_anh_huong) . ' lịch hẹn bị ảnh hưởng cần liên hệ khách.',
                [
                    'bac_si_nghi'    => $bs_nghi['ho_ten'],
                    'lich_anh_huong' => $lich_anh_huong,
                    'bs_thay_the'    => $ds_bs_thay_the,
                ]
            );
        }

        $ket_qua_xu_ly = [];
        foreach ($ds_phuong_an as $muc) {
            $ma_lich = (int)($muc['ma_lich_hen'] ?? 0);
            $hanh_dong = strtoupper(trim((string)($muc['hanh_dong'] ?? '')));

            if ($hanh_dong === 'CHUYEN_BS') {
                $ma_bs_moi = (int)($muc['ma_bac_si_moi'] ?? 0);
                $ket_qua_xu_ly[] = self::sua_hoac_doi_lich_hen_tai_le_tan($ket_noi, $ma_nhan_vien, $ma_lich, [
                    'ma_bac_si' => $ma_bs_moi,
                    'ly_do_doi' => "Chuyển bác sĩ do BS {$bs_nghi['ho_ten']} nghỉ đột xuất",
                ]);
            } elseif ($hanh_dong === 'DOI_NGAY') {
                $ket_qua_xu_ly[] = self::sua_hoac_doi_lich_hen_tai_le_tan($ket_noi, $ma_nhan_vien, $ma_lich, [
                    'ngay_kham' => (string)($muc['ngay_moi'] ?? ''),
                    'khung_gio' => (string)($muc['gio_moi'] ?? ''),
                    'ma_bac_si' => !empty($muc['ma_bac_si_moi']) ? (int)$muc['ma_bac_si_moi'] : null,
                    'ly_do_doi' => "Dời ngày do BS {$bs_nghi['ho_ten']} nghỉ đột xuất",
                ]);
            } elseif ($hanh_dong === 'HUY') {
                $ket_qua_xu_ly[] = self::huy_lich_hen_le_tan(
                    $ket_noi,
                    $ma_nhan_vien,
                    $ma_lich,
                    'BS nghỉ khách không đồng ý đổi',
                    "BS {$bs_nghi['ho_ten']} nghỉ đột xuất"
                );
            }
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'XU_LY_BS_NGHI_HOAN_TAT',
            'Đã xử lý xong ' . count($ket_qua_xu_ly) . ' lịch hẹn bị ảnh hưởng và đồng bộ lên Cổng Phụ huynh.',
            ['chi_tiet_xu_ly' => $ket_qua_xu_ly]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-2 / LT-3 / LT-4 | FORM LT-05] TRA CỨU KHÁCH HÀNG TRỰC TIẾP
     * ========================================================================
     * Mục đích:
     *   Tìm kiếm trực tiếp không phân biệt dấu tiếng Việt (gõ đâu hiện đó) theo
     *   Tên bé, SĐT (tự chuẩn hóa +84) hoặc Tên người giám hộ; hỗ trợ cả chế độ
     *   Live Search (LIMIT 15) lẫn chế độ xem Danh sách khách hàng có phân trang.
     * Biến đầu vào:
     *   - $ket_noi            : Kết nối PDO.
     *   - $tu_khoa            : Chuỗi gõ tìm kiếm (để rỗng nếu xem toàn bộ danh sách phân trang).
     *   - $che_do_live_search : true -> giới hạn tối đa 15 gợi ý nhanh; false -> phân trang chuẩn.
     *   - $trang              : Số trang hiện tại (khi không dùng Live Search).
     *   - $so_dong_moi_trang  : Số dòng/trang (mặc định 15).
     */
    public static function tra_cuu_khach_hang_truc_tiep(
        PDO $ket_noi,
        string $tu_khoa = '',
        bool $che_do_live_search = true,
        int $trang = 1,
        int $so_dong_moi_trang = BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH
    ): array {
        $sql = 'SELECT * FROM ho_so_benh_nhi ORDER BY ma_benh_nhi DESC';
        $ds_tho = $ket_noi->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $tu_khoa_sach = trim($tu_khoa);
        if ($tu_khoa_sach !== '') {
            $tk_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($tu_khoa_sach);
            $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($tu_khoa_sach, false);
            $sdt_tim = ($kt_sdt['hop_le'] && $kt_sdt['gia_tri'] !== null) ? (string)$kt_sdt['gia_tri'] : $tk_khong_dau;

            $ds_tho = array_values(array_filter(
                $ds_tho,
                static function (array $b) use ($tk_khong_dau, $sdt_tim): bool {
                    $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$b['ho_ten_be']);
                    $ten_ph_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$b['ho_ten_nguoi_giam_ho']);
                    $sdt_chinh = (string)$b['so_dien_thoai'];
                    $sdt_phu = (string)($b['so_dien_thoai_phu'] ?? '');

                    return str_contains($ten_be_kd, $tk_khong_dau)
                        || str_contains($ten_ph_kd, $tk_khong_dau)
                        || str_contains($sdt_chinh, $sdt_tim)
                        || str_contains($sdt_chinh, $tk_khong_dau)
                        || ($sdt_phu !== '' && str_contains($sdt_phu, $sdt_tim));
                }
            ));
        }

        if ($che_do_live_search) {
            $lat_cat = array_slice($ds_tho, 0, 15);
            $phan_trang = null;
            $stt_bat_dau = 1;
        } else {
            $phan_trang = BoKiemTraDuLieu::chuan_hoa_phan_trang($trang, $so_dong_moi_trang, count($ds_tho));
            $lat_cat = array_slice($ds_tho, $phan_trang['vi_tri_bat_dau'], $phan_trang['so_dong_moi_trang']);
            $stt_bat_dau = $phan_trang['stt_bat_dau'];
        }

        if (empty($lat_cat)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANH_SACH_RONG',
                $tu_khoa_sach !== ''
                    ? "Không tìm thấy hồ sơ nào khớp với \"{$tu_khoa_sach}\". Bạn có thể dùng Tra cứu chéo (Tên bé + Ngày sinh) hoặc Tạo mới hồ sơ."
                    : 'Chưa có hồ sơ khách hàng nào trong hệ thống.',
                [],
                [],
                $phan_trang
            );
        }

        $ket_qua = [];
        foreach ($lat_cat as $chi_so => $b) {
            $ket_qua[] = [
                'stt_dong'              => $stt_bat_dau + $chi_so,
                'ma_benh_nhi'           => (int)$b['ma_benh_nhi'],
                'ma_tai_khoan'          => $b['ma_tai_khoan_phu_huynh'] !== null ? (int)$b['ma_tai_khoan_phu_huynh'] : null,
                'ho_ten_be'             => $b['ho_ten_be'],
                'ngay_sinh'             => $b['ngay_sinh'],
                'tuoi_hien_thi'         => BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$b['ngay_sinh']),
                'gioi_tinh'             => $b['gioi_tinh'],
                'ho_ten_nguoi_giam_ho'  => $b['ho_ten_nguoi_giam_ho'],
                'so_dien_thoai'         => $b['so_dien_thoai'],
                'so_dien_thoai_phu'     => $b['so_dien_thoai_phu'],
                'tien_su_di_ung'        => $b['tien_su_di_ung'],
                'benh_nen'              => $b['benh_nen'],
                'so_lan_kham'           => (int)$b['so_lan_kham'],
                'lan_kham_cuoi'         => $b['lan_kham_cuoi'],
            ];
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Tìm thấy ' . count($ds_tho) . ' hồ sơ phù hợp.', $ket_qua, [], $phan_trang);
    }

    /**
     * ========================================================================
     * [LUỒNG LT-3 / LT-4 | FORM LT-05] TRA CỨU CHÉO (TÊN BÉ + NGÀY SINH)
     * ========================================================================
     * Mục đích:
     *   Chống tạo trùng hồ sơ khi người nhà khác (ông/bà/bố) đưa bé đi khám đọc
     *   SĐT khác với SĐT lần khám trước; trả về hồ sơ cũ kèm SĐT che giữa (090xxx4567)
     *   để bảo toàn tiền sử dị ứng.
     * Biến đầu vào:
     *   - $ket_noi   : Kết nối PDO.
     *   - $ho_ten_be : Họ tên bé cần tra cứu chéo (*).
     *   - $ngay_sinh : Ngày sinh của bé (*).
     */
    public static function tra_cuu_cheo_ten_va_ngay_sinh(PDO $ket_noi, string $ho_ten_be, string $ngay_sinh): array
    {
        $kt_ten = BoKiemTraDuLieu::kiem_tra_ho_ten($ho_ten_be, 'Họ tên bé', true);
        $kt_ns = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($ngay_sinh);
        $loi = [];
        if (!$kt_ten['hop_le']) {
            $loi['ho_ten_be'] = $kt_ten['loi'];
        }
        if (!$kt_ns['hop_le']) {
            $loi['ngay_sinh'] = $kt_ns['loi'];
        }
        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Cần nhập đúng Họ tên bé và Ngày sinh để tra cứu chéo.', null, $loi);
        }

        $ten_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$kt_ten['gia_tri']);
        $stmt = $ket_noi->prepare(
            'SELECT ma_benh_nhi, ho_ten_be, ngay_sinh, gioi_tinh, ho_ten_nguoi_giam_ho,
                    so_dien_thoai, tien_su_di_ung, benh_nen, so_lan_kham
             FROM ho_so_benh_nhi
             WHERE ho_ten_be_khong_dau = ? AND ngay_sinh = ?'
        );
        $stmt->execute([$ten_kd, $kt_ns['gia_tri']]);
        $cac_ho_so = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cac_ho_so)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'KHONG_TRUNG_HO_SO',
                'Không tìm thấy hồ sơ cũ trùng Tên và Ngày sinh. Bạn có thể yên tâm tạo hồ sơ bé mới.',
                []
            );
        }

        $ds_che_sdt = array_map(static fn(array $r): array => [
            'ma_benh_nhi'          => (int)$r['ma_benh_nhi'],
            'ho_ten_be'            => $r['ho_ten_be'],
            'ngay_sinh'            => $r['ngay_sinh'],
            'gioi_tinh'            => $r['gioi_tinh'],
            'ho_ten_nguoi_giam_ho' => $r['ho_ten_nguoi_giam_ho'],
            'sdt_che_giua'         => BoKiemTraDuLieu::che_giua_so_dien_thoai((string)$r['so_dien_thoai']),
            'tien_su_di_ung'       => $r['tien_su_di_ung'],
            'benh_nen'             => $r['benh_nen'],
            'so_lan_kham'          => (int)$r['so_lan_kham'],
        ], $cac_ho_so);

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'TIM_THAY_HO_SO_CU',
            'Phát hiện hồ sơ bé cũ trùng Tên và Ngày sinh! Hãy xác minh với phụ huynh để dùng lại hồ sơ cũ (bảo toàn tiền sử dị ứng) và thêm SĐT phụ.',
            $ds_che_sdt
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-2 | FORM LT-06] NHÂN VIÊN TẠO MỚI LỊCH HẸN HỘ (ĐIỆN THOẠI / QUẦY)
     * ========================================================================
     * Mục đích:
     *   Đặt lịch hẹn hộ cho khách (có TK hoặc vãng lai) với 3 loại lịch, chọn 1
     *   hoặc >= 2 BS nối tiếp, khóa ca đang diễn ra, cảnh báo trùng lịch bé, hỗ trợ
     *   ghi đè trùng giờ có lý do (*), tự động đồng bộ lên Cổng Phụ huynh TV1 và
     *   trả thông tin xác nhận lại ngày giờ hẹn với khách.
     * Logic:
     *   1. Kiểm tra Tên PH (*), SĐT (*), Ngày (*), Khung giờ (*), Loại lịch (*).
     *   2. Kiểm tra 3 ca động Admin: nếu ca ĐANG DIỄN RA -> CHẶN đặt lịch, trả mã
     *      'CHUYEN_WALK_IN_LT4' kèm danh sách số ca đang chờ của từng BS để Lễ tân
     *      báo thời gian chờ và mời tiếp nhận trực tiếp vào Luồng LT-4.
     *   3. Nếu đã chọn ma_benh_nhi và bé có lịch đang mở (chưa bật bo_qua_canh_bao_trung_be)
     *      -> cảnh báo hỏi dời lịch cũ thay vì tạo trùng.
     *   4. Nếu trùng giờ BS mà ghi_de_trung_gio = true -> bắt buộc có ly_do_ghi_de (*).
     *   5. Lưu DB (KHÔNG lưu cân nặng vào hồ sơ cố định) & tự động đồng bộ lên TV1 nếu có TK.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $du_lieu           : Toàn bộ trường của Form LT-06.
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function tao_moi_lich_hen_ho_offline(
        PDO $ket_noi,
        int $ma_nhan_vien,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $loi = [];
        $kt_ten = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten_nguoi_giam_ho'] ?? ''), 'Tên người giám hộ', true);
        if (!$kt_ten['hop_le']) {
            $loi['ho_ten_nguoi_giam_ho'] = $kt_ten['loi'];
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai'] ?? ''), true);
        if (!$kt_sdt['hop_le']) {
            $loi['so_dien_thoai'] = $kt_sdt['loi'];
        }

        $loai_lich = strtoupper(trim((string)($du_lieu['loai_lich_hen'] ?? 'KHAM_THUONG')));
        if (!in_array($loai_lich, ['KHAM_THUONG', 'DICH_DANH_BS', 'TAI_KHAM'], true)) {
            $loi['loai_lich_hen'] = 'Loại lịch hẹn phải là Khám thường, Đích danh BS hoặc Tái khám.';
        }

        $ds_bac_si = array_values(array_unique(array_filter(
            array_map('intval', (array)($du_lieu['danh_sach_bac_si'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));
        if ($loai_lich === 'DICH_DANH_BS' && empty($ds_bac_si)) {
            $loi['danh_sach_bac_si'] = 'Vui lòng chọn ít nhất 1 bác sĩ.';
        }

        $ghi_de_trung_gio = !empty($du_lieu['ghi_de_trung_gio']);
        $ly_do_ghi_de = trim((string)($du_lieu['ly_do_ghi_de'] ?? ''));
        if ($ghi_de_trung_gio && $ly_do_ghi_de === '') {
            $loi['ly_do_ghi_de'] = 'Bắt buộc nhập lý do khi bật Ghi đè trùng giờ.';
        }

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thông tin đặt lịch hộ chưa hợp lệ.', null, $loi);
        }

        $ngay_kham = trim((string)($du_lieu['ngay_kham'] ?? ''));
        $khung_gio = substr(trim((string)($du_lieu['khung_gio'] ?? '')), 0, 5);
        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        // Kiểm tra điều kiện 3 ca Admin: khóa đặt ca đang diễn ra -> trả kèm số ca chờ từng BS (Luồng LT-2)
        $kt_tg = BoKiemTraDuLieu::kiem_tra_dieu_kien_thoi_gian_dat_lich($ket_noi, $ngay_kham, $khung_gio, $thoi_diem_gia_lap);
        if (!$kt_tg['thanh_cong']) {
            if ($kt_tg['ma_ket_qua'] === 'CA_DANG_DIEN_RA') {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'CHUYEN_WALK_IN_LT4',
                    $kt_tg['thong_bao'],
                    ['so_ca_cho_theo_bac_si' => self::dem_so_ca_cho_cac_bac_si($ket_noi, $hom_nay)]
                );
            }
            return $kt_tg;
        }

        $sdt_chuan = (string)$kt_sdt['gia_tri'];
        $ma_benh_nhi = !empty($du_lieu['ma_benh_nhi']) ? (int)$du_lieu['ma_benh_nhi'] : null;

        // Tự tìm tài khoản phụ huynh gắn theo SĐT để đồng bộ 2 chiều sang TV1
        $stmt_tk = $ket_noi->prepare('SELECT ma_tai_khoan FROM tai_khoan_nguoi_dung WHERE so_dien_thoai = ? LIMIT 1');
        $stmt_tk->execute([$sdt_chuan]);
        $ma_tk_col = $stmt_tk->fetchColumn();
        $ma_tai_khoan_ph = ($ma_tk_col !== false) ? (int)$ma_tk_col : null;

        // Cảnh báo nếu bé đã có lịch mở (Luồng LT-2 Bước 2)
        if ($ma_benh_nhi !== null && empty($du_lieu['bo_qua_canh_bao_trung_be'])) {
            $stmt_trung_be = $ket_noi->prepare(
                "SELECT ma_lich_hen, ngay_kham, khung_gio, loai_lich_hen
                 FROM lich_hen
                 WHERE ma_benh_nhi = ? AND trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM')
                 LIMIT 1"
            );
            $stmt_trung_be->execute([$ma_benh_nhi]);
            $lich_cu = $stmt_trung_be->fetch(PDO::FETCH_ASSOC);
            if ($lich_cu) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'CANH_BAO_BE_DA_CO_LICH',
                    "Bé này hiện đã có lịch hẹn vào {$lich_cu['ngay_kham']} lúc {$lich_cu['khung_gio']}. Bạn nên dời lịch cũ thay vì tạo trùng!",
                    ['lich_cu' => $lich_cu]
                );
            }
        }

        // Xếp 1 BS hoặc >= 2 BS nối tiếp (cho phép ghi đè trùng giờ khi đặt 1 BS có lý do)
        $danh_sach_slot_luu = [];
        if (count($ds_bac_si) >= 2) {
            $kq_xep = BoKiemTraDuLieu::tu_dong_xep_khung_noi_tiep_nhieu_bac_si(
                $ket_noi,
                $ds_bac_si,
                $ngay_kham,
                $khung_gio,
                null,
                $thoi_diem_gia_lap
            );
            if (!$kq_xep['thanh_cong']) {
                return $kq_xep;
            }
            $danh_sach_slot_luu = $kq_xep['du_lieu'];
        } elseif (count($ds_bac_si) === 1) {
            $ma_bs = $ds_bac_si[0];
            $luoi = BoKiemTraDuLieu::lay_danh_sach_khung_gio_trong($ket_noi, $ma_bs, $ngay_kham, null, $thoi_diem_gia_lap);
            if (!$luoi['thanh_cong']) {
                return $luoi;
            }
            $ten_bs = (string)$luoi['du_lieu']['bac_si']['ho_ten'];
            $trang_thai_slot = 'DA_KIN';
            foreach ($luoi['du_lieu']['luoi_ca'] as $ca_info) {
                foreach ($ca_info['danh_sach_khung'] as $slot) {
                    if ($slot['khung_gio'] === $khung_gio) {
                        $trang_thai_slot = $slot['trang_thai_slot'];
                        break 2;
                    }
                }
            }

            if ($trang_thai_slot === 'BAC_SI_NGHI') {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'BAC_SI_DANG_NGHI', "Bác sĩ {$ten_bs} đang tạm nghỉ, không thể đặt lịch kể cả ghi đè.");
            }
            if ($trang_thai_slot === 'DA_KIN' && !$ghi_de_trung_gio) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'TRUNG_GIO_BAC_SI',
                    "Khung giờ {$khung_gio} của bác sĩ {$ten_bs} đã kín. Hãy chọn giờ khác hoặc bật Ghi đè trùng giờ kèm lý do."
                );
            }

            $danh_sach_slot_luu[] = [
                'ma_bac_si'  => $ma_bs,
                'ten_bac_si' => $ten_bs,
                'ma_ca'      => $kt_tg['du_lieu']['ma_ca'],
                'khung_gio'  => $khung_gio,
            ];
        } else {
            $danh_sach_slot_luu[] = [
                'ma_bac_si'  => null,
                'ten_bac_si' => 'Nhân viên tự sắp xếp',
                'ma_ca'      => $kt_tg['du_lieu']['ma_ca'],
                'khung_gio'  => $khung_gio,
            ];
        }

        $kenh_dat = strtoupper(trim((string)($du_lieu['kenh_dat'] ?? 'DIEN_THOAI')));
        if (!in_array($kenh_dat, ['DIEN_THOAI', 'TAI_QUAY'], true)) {
            $kenh_dat = 'DIEN_THOAI';
        }

        $nhan_lsk = BoKiemTraDuLieu::kiem_tra_co_lich_su_kham($ket_noi, $ma_tai_khoan_ph, $sdt_chuan);
        $trang_thai = ($ngay_kham === $hom_nay) ? 'CHUA_DEN' : 'DA_DAT_LICH';
        $thoi_diem = $hien_tai->format('Y-m-d H:i:s');
        $ma_nhom = (count($danh_sach_slot_luu) >= 2) ? ('NHOM-' . $hien_tai->format('YmdHis') . '-' . random_int(100, 999)) : null;

        // Cân nặng ước lượng khách đọc qua điện thoại chỉ lưu vào ghi chú tham khảo (Quy ước 5)
        $ghi_chu_goc = trim((string)($du_lieu['ghi_chu'] ?? ''));
        if (!empty($du_lieu['can_nang_tham_khao'])) {
            $ghi_chu_goc = trim($ghi_chu_goc . " [Cân nặng tham khảo khách báo: {$du_lieu['can_nang_tham_khao']}kg - cần đo lại tại quầy]");
        }

        try {
            $ket_noi->beginTransaction();

            $ds_id_tao = [];
            $stmt_chen = $ket_noi->prepare(
                'INSERT INTO lich_hen
                 (ma_nhom_lich, ma_tai_khoan_phu_huynh, ma_benh_nhi, ho_ten_nguoi_giam_ho, so_dien_thoai,
                  loai_lich_hen, ma_chuyen_khoa, ma_bac_si, ma_luot_kham_truoc, ngay_kham, ma_ca, khung_gio,
                  kenh_dat, nhan_lich_su_kham, trang_thai, trieu_chung, ghi_chu_khach,
                  ghi_de_trung_gio, ly_do_ghi_de, thoi_diem_dat, thoi_diem_cap_nhat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($danh_sach_slot_luu as $slot) {
                $stmt_chen->execute([
                    $ma_nhom,
                    $ma_tai_khoan_ph,
                    $ma_benh_nhi,
                    $kt_ten['gia_tri'],
                    $sdt_chuan,
                    $loai_lich,
                    !empty($du_lieu['ma_chuyen_khoa']) ? (int)$du_lieu['ma_chuyen_khoa'] : null,
                    $slot['ma_bac_si'],
                    !empty($du_lieu['ma_luot_kham_truoc']) ? (int)$du_lieu['ma_luot_kham_truoc'] : null,
                    $ngay_kham,
                    $slot['ma_ca'],
                    $slot['khung_gio'],
                    $kenh_dat,
                    $nhan_lsk,
                    $trang_thai,
                    trim((string)($du_lieu['trieu_chung'] ?? '')) ?: null,
                    $ghi_chu_goc !== '' ? $ghi_chu_goc : null,
                    $ghi_de_trung_gio ? 1 : 0,
                    $ghi_de_trung_gio ? $ly_do_ghi_de : null,
                    $thoi_diem,
                    $thoi_diem,
                ]);
                $ds_id_tao[] = (int)$ket_noi->lastInsertId();
            }

            // Đồng bộ 2 chiều lên Cổng Phụ huynh TV1 (Quy ước 8)
            if ($ma_tai_khoan_ph !== null) {
                BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                    $ket_noi,
                    'PHU_HUYNH',
                    $ma_tai_khoan_ph,
                    $sdt_chuan,
                    'Lễ tân vừa đặt lịch hẹn hộ cho gia đình',
                    "Lịch hẹn ngày {$ngay_kham} lúc {$khung_gio} đã được lưu và đồng bộ vào tài khoản của bạn."
                );
            }

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DAT_LICH_HO_THANH_CONG',
                'Đã lưu lịch hẹn hộ thành công (vui lòng nhắc lại ngày giờ hẹn với khách).',
                [
                    'danh_sach_ma_lich'       => $ds_id_tao,
                    'ma_nhom_lich'            => $ma_nhom,
                    'thong_tin_xac_nhan_lich' => [
                        'nguoi_giam_ho'      => $kt_ten['gia_tri'],
                        'so_dien_thoai'      => $sdt_chuan,
                        'ngay_kham'          => $ngay_kham,
                        'loai_lich_hen'      => $loai_lich,
                        'chi_tiet_khung_gio' => $danh_sach_slot_luu,
                        'kenh_dat'           => $kenh_dat,
                    ],
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Lỗi khi lưu lịch hẹn hộ.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG LT-3 BƯỚC 1-2] XÁC NHẬN KHÁCH CÓ MẶT THEO LỊCH HẸN TẠI QUẦY
     * ========================================================================
     * Mục đích:
     *   Xác nhận khách đã đến phòng khám (linh động cho phép khách đến sớm vào
     *   khám ngay trước khung giờ hẹn), chuyển sang [DA_DEN_THIEU_THONG_TIN] để
     *   bổ sung hồ sơ cố định / đo sinh hiệu, đồng thời KHÓA NGAY thao tác Đổi/Hủy
     *   bên TV1 và đồng bộ trạng thái lên Cổng Phụ huynh.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $ma_lich_hen       : ID lịch hẹn hôm nay (hoặc lịch đi nhầm ngày).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function xac_nhan_khach_co_mat_theo_lich(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_lich_hen,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $stmt = $ket_noi->prepare(
            'SELECT l.*, bs.ho_ten AS ten_bac_si, bs.trang_thai_truc
             FROM lich_hen l
             LEFT JOIN bac_si bs ON bs.ma_bac_si = l.ma_bac_si
             WHERE l.ma_lich_hen = ? LIMIT 1'
        );
        $stmt->execute([$ma_lich_hen]);
        $lich = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn này.');
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        // Phát hiện đi nhầm ngày hẹn -> hướng dẫn mở Form LT-07 (Luồng LT-3)
        if ($lich['ngay_kham'] !== $hom_nay) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'KHACH_DI_NHAM_NGAY',
                "Lịch hẹn này đặt cho ngày {$lich['ngay_kham']} (không phải hôm nay {$hom_nay}). Vui lòng chọn Dời về hôm nay hoặc Giữ lịch cũ.",
                ['ma_lich_hen' => $ma_lich_hen, 'ngay_hen_cu' => $lich['ngay_kham'], 'khung_gio_cu' => $lich['khung_gio']]
            );
        }

        if ($lich['trang_thai'] === 'CHO_KHAM') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'DA_O_TRONG_HANG_DOI', 'Ca khám này đã ở trạng thái [CHỜ KHÁM] trong Hàng đợi, không thể tiếp nhận trùng.');
        }
        if (in_array((string)$lich['trang_thai'], ['DA_HUY', 'DA_HUY_LUOT'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LICH_DA_HUY', 'Lịch hẹn này đã bị hủy trước đó.');
        }
        if ($lich['trang_thai'] === 'KHACH_VANG_MAT') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'DA_VANG_MAT', 'Lịch hẹn đã quá khung giờ và chuyển sang Khách vắng mặt. Nếu còn trong ca hãy tiếp nhận mới theo Luồng LT-4.');
        }
        if (!empty($lich['ma_bac_si']) && $lich['trang_thai_truc'] === 'NGHI_CA') {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'BAC_SI_VUA_NGHI',
                "Bác sĩ {$lich['ten_bac_si']} vừa báo nghỉ. Bắt buộc đổi sang bác sĩ cùng chuyên khoa trước khi tiếp nhận."
            );
        }

        // Tính chênh lệch sớm/trễ (phút); linh động nhận cả khách đến sớm vào khám ngay
        $phut_hen = BoKiemTraDuLieu::chuyen_gio_thanh_phut((string)$lich['khung_gio']);
        $phut_den = BoKiemTraDuLieu::chuyen_gio_thanh_phut($hien_tai->format('H:i'));
        $chenh_lech_phut = $phut_den - $phut_hen;
        $mo_ta_gio_den = $chenh_lech_phut < 0
            ? ('Đến sớm ' . abs($chenh_lech_phut) . ' phút (linh động nhận vào khám ngay trước khung giờ hẹn)')
            : ($chenh_lech_phut === 0 ? 'Đến đúng giờ' : "Đến sau mốc đầu khung {$chenh_lech_phut} phút");

        // Chuyển sang [DA_DEN_THIEU_THONG_TIN] (chờ bổ sung hồ sơ nếu thiếu & đo sinh hiệu Form LT-09)
        $thoi_diem = $hien_tai->format('Y-m-d H:i:s');
        $ket_noi->prepare(
            "UPDATE lich_hen SET trang_thai = 'DA_DEN_THIEU_THONG_TIN', thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
        )->execute([$thoi_diem, $ma_lich_hen]);

        if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$lich['ma_tai_khoan_phu_huynh'],
                (string)$lich['so_dien_thoai'],
                'Đã xác nhận có mặt tại phòng khám',
                'Lễ tân đã xác nhận bạn có mặt tại quầy (trạng thái: Đã đến - Thiếu thông tin). Vui lòng hoàn tất cân đo trước khi vào phòng bác sĩ.'
            );
        }

        $thieu_ho_so_be = empty($lich['ma_benh_nhi']);
        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'DA_XAC_NHAN_CO_MAT',
            $thieu_ho_so_be
                ? "Đã xác nhận khách có mặt ({$mo_ta_gio_den}). Hồ sơ bé đang trống — vui lòng bổ sung Form LT-08 rồi đo sinh hiệu tại Form LT-09."
                : "Đã xác nhận khách có mặt ({$mo_ta_gio_den}). Vui lòng đối chiếu hồ sơ và đo mới sinh hiệu tại Form LT-09.",
            [
                'ma_lich_hen'     => $ma_lich_hen,
                'trang_thai'      => 'DA_DEN_THIEU_THONG_TIN',
                'thieu_ho_so_be'  => $thieu_ho_so_be,
                'ma_benh_nhi'     => $lich['ma_benh_nhi'] !== null ? (int)$lich['ma_benh_nhi'] : null,
                'mo_ta_gio_den'   => $mo_ta_gio_den,
                'ghi_chu_khach'   => $lich['ghi_chu_khach'],
            ]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-3 | FORM LT-07] XỬ LÝ KHÁCH ĐI NHẦM NGÀY HẸN
     * ========================================================================
     * Mục đích:
     *   Khi khách có lịch ngày khác nhưng hôm nay đến quầy: cho phép Dời lịch về
     *   hôm nay (tránh tạo 2 lịch trùng & đồng bộ lên TV1) hoặc Giữ nguyên lịch cũ.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $ma_lich_hen       : ID lịch hẹn đi nhầm ngày.
     *   - $hanh_dong         : 'DOI_VE_HOM_NAY' hoặc 'GIU_LICH_CU'.
     *   - $ly_do             : Lý do ghi nhận.
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function xu_ly_lich_di_nham_ngay(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_lich_hen,
        string $hanh_dong,
        string $ly_do = 'Khách đi nhầm ngày hẹn',
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $hd = strtoupper(trim($hanh_dong));
        if (!in_array($hd, ['DOI_VE_HOM_NAY', 'GIU_LICH_CU'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn Dời về hôm nay hoặc Giữ lịch cũ.');
        }

        $stmt = $ket_noi->prepare('SELECT * FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
        $stmt->execute([$ma_lich_hen]);
        $lich = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lich) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LICH', 'Không tìm thấy lịch hẹn.');
        }

        if ($hd === 'GIU_LICH_CU') {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'GIU_NGUYEN_LICH_CU',
                "Đã giữ nguyên lịch hẹn cũ vào ngày {$lich['ngay_kham']} lúc {$lich['khung_gio']}.",
                ['ma_lich_hen' => $ma_lich_hen]
            );
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        $thoi_diem = $hien_tai->format('Y-m-d H:i:s');

        $ket_noi->prepare(
            "UPDATE lich_hen
             SET ngay_kham = ?, trang_thai = 'CHUA_DEN', ghi_chu_noi_bo = ?, thoi_diem_cap_nhat = ?
             WHERE ma_lich_hen = ?"
        )->execute([$hom_nay, trim($ly_do) ?: 'Dời nhầm ngày về hôm nay', $thoi_diem, $ma_lich_hen]);

        if (!empty($lich['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$lich['ma_tai_khoan_phu_huynh'],
                (string)$lich['so_dien_thoai'],
                'Đã dời lịch hẹn về hôm nay',
                "Lịch hẹn ngày {$lich['ngay_kham']} của bạn đã được Lễ tân dời về hôm nay ({$hom_nay}) để tiếp nhận khám ngay."
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'DOI_VE_HOM_NAY_THANH_CONG',
            "Đã dời lịch từ {$lich['ngay_kham']} về hôm nay ({$hom_nay}). Tiếp tục xác nhận có mặt & đo chỉ số tại Form LT-09.",
            ['ma_lich_hen' => $ma_lich_hen, 'ngay_kham' => $hom_nay]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-3 / LT-4 | FORM LT-08] TẠO / SỬA / THÊM BÉ MỚI (HỒ SƠ CỐ ĐỊNH)
     * ========================================================================
     * Mục đích:
     *   Quản lý Hồ sơ Bệnh nhi cố định tại quầy theo 3 chế độ (TAO_MOI, SUA,
     *   THEM_BE_MOI), đồng bộ 1-1 với Form KH-04, tự gắn chung tài khoản phụ huynh
     *   theo SĐT, cảnh báo trùng (Tên bé + Ngày sinh), hỗ trợ tùy chọn tạo tài
     *   khoản tại quầy [Đề xuất] và tự nối lại vào lịch hẹn đang thiếu hồ sơ.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_nhan_vien : ID nhân viên Lễ tân.
     *   - $du_lieu      : Toàn bộ trường của Form LT-08 (+ tùy chọn ma_lich_hen, tao_tai_khoan_phu_huynh).
     *   - $che_do       : 'TAO_MOI' | 'SUA' | 'THEM_BE_MOI'.
     *   - $ma_benh_nhi  : ID bé (khi SUA) hoặc ID bé cũ cùng nhà để lấy thông tin PH (khi THEM_BE_MOI).
     */
    public static function luu_ho_so_benh_nhi_tai_quay(
        PDO $ket_noi,
        int $ma_nhan_vien,
        array $du_lieu,
        string $che_do = 'TAO_MOI',
        ?int $ma_benh_nhi = null
    ): array {
        $che_do_chuan = strtoupper(trim($che_do));
        if (!in_array($che_do_chuan, ['TAO_MOI', 'SUA', 'THEM_BE_MOI'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Chế độ lưu hồ sơ không hợp lệ.');
        }

        // Chế độ THEM_BE_MOI ("Thêm bé cho tài khoản này"): tự điền & khóa sẵn thông tin người giám hộ (Luồng LT-4)
        if ($che_do_chuan === 'THEM_BE_MOI' && $ma_benh_nhi !== null) {
            $stmt_gd = $ket_noi->prepare('SELECT ho_ten_nguoi_giam_ho, so_dien_thoai, so_dien_thoai_phu, moi_quan_he, email, dia_chi, so_cccd FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? LIMIT 1');
            $stmt_gd->execute([$ma_benh_nhi]);
            $gd = $stmt_gd->fetch(PDO::FETCH_ASSOC);
            if ($gd) {
                $du_lieu['ho_ten_nguoi_giam_ho'] = $gd['ho_ten_nguoi_giam_ho'];
                $du_lieu['so_dien_thoai']        = $gd['so_dien_thoai'];
                $du_lieu['so_dien_thoai_phu']    = $du_lieu['so_dien_thoai_phu'] ?? $gd['so_dien_thoai_phu'];
                $du_lieu['moi_quan_he']          = $du_lieu['moi_quan_he'] ?? $gd['moi_quan_he'];
                $du_lieu['email']                = $du_lieu['email'] ?? $gd['email'];
                $du_lieu['dia_chi']              = $du_lieu['dia_chi'] ?? $gd['dia_chi'];
                $du_lieu['so_cccd']              = $du_lieu['so_cccd'] ?? $gd['so_cccd'];
            }
        }

        $loi = [];
        $kt_ten_ph = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($du_lieu['ho_ten_nguoi_giam_ho'] ?? ''), 'Họ tên người giám hộ', true);
        if (!$kt_ten_ph['hop_le']) {
            $loi['ho_ten_nguoi_giam_ho'] = $kt_ten_ph['loi'];
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai'] ?? ''), true);
        if (!$kt_sdt['hop_le']) {
            $loi['so_dien_thoai'] = $kt_sdt['loi'];
        }
        $kt_sdt_phu = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($du_lieu['so_dien_thoai_phu'] ?? ''), false);
        if (!$kt_sdt_phu['hop_le']) {
            $loi['so_dien_thoai_phu'] = $kt_sdt_phu['loi'];
        }
        $kt_email = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($du_lieu['email'] ?? null);
        if (!$kt_email['hop_le']) {
            $loi['email'] = $kt_email['loi'];
        }
        $kt_cccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($du_lieu['so_cccd'] ?? null);
        if (!$kt_cccd['hop_le']) {
            $loi['so_cccd'] = $kt_cccd['loi'];
        }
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

        if (!empty($loi)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thông tin hồ sơ bệnh nhi chưa hợp lệ.', null, $loi);
        }

        $sdt_chuan = (string)$kt_sdt['gia_tri'];
        $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$kt_ten_be['gia_tri']);

        // Cảnh báo chống trùng hồ sơ (Tên bé + Ngày sinh) khi TAO_MOI / THEM_BE_MOI
        if ($che_do_chuan !== 'SUA' && empty($du_lieu['bo_qua_canh_bao_trung'])) {
            $stmt_trung = $ket_noi->prepare(
                'SELECT ma_benh_nhi, so_dien_thoai, ho_ten_nguoi_giam_ho FROM ho_so_benh_nhi
                 WHERE ho_ten_be_khong_dau = ? AND ngay_sinh = ? LIMIT 1'
            );
            $stmt_trung->execute([$ten_be_kd, $kt_ns['gia_tri']]);
            $trung = $stmt_trung->fetch(PDO::FETCH_ASSOC);
            if ($trung) {
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'CANH_BAO_TRUNG_HO_SO_BE',
                    "Đã tồn tại hồ sơ bé {$kt_ten_be['gia_tri']} (sinh ngày {$kt_ns['gia_tri']}) dưới SĐT " . BoKiemTraDuLieu::che_giua_so_dien_thoai((string)$trung['so_dien_thoai']) . '. Hãy dùng lại hồ sơ cũ để giữ tiền sử dị ứng!',
                    ['ho_so_trung' => $trung]
                );
            }
        }

        // Tự gắn chung tài khoản phụ huynh theo SĐT (hoặc tạo mới TK nếu tích chọn [Đề xuất])
        $stmt_tk = $ket_noi->prepare('SELECT ma_tai_khoan FROM tai_khoan_nguoi_dung WHERE so_dien_thoai = ? LIMIT 1');
        $stmt_tk->execute([$sdt_chuan]);
        $id_tk_col = $stmt_tk->fetchColumn();
        $ma_tk_ph = ($id_tk_col !== false) ? (int)$id_tk_col : null;
        $mat_khau_cap_tai_quay = null;
        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');

        if ($ma_tk_ph === null && !empty($du_lieu['tao_tai_khoan_phu_huynh'])) {
            // Tạo tài khoản phụ huynh ngay tại quầy với mật khẩu mặc định là 6 số cuối SĐT
            $mat_khau_cap_tai_quay = substr($sdt_chuan, -6);
            $ket_noi->prepare(
                "INSERT INTO tai_khoan_nguoi_dung (ho_ten, so_dien_thoai, email, mat_khau_ma_hoa, vai_tro, trang_thai_hoat_dong, ngay_tao)
                 VALUES (?, ?, ?, ?, 'PHU_HUYNH', 1, ?)"
            )->execute([
                $kt_ten_ph['gia_tri'],
                $sdt_chuan,
                $kt_email['gia_tri'],
                BoKiemTraDuLieu::ma_hoa_mat_khau($mat_khau_cap_tai_quay),
                $thoi_diem,
            ]);
            $ma_tk_ph = (int)$ket_noi->lastInsertId();
        }

        if ($che_do_chuan === 'SUA') {
            if ($ma_benh_nhi === null || $ma_benh_nhi <= 0) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Thiếu mã hồ sơ bé cần chỉnh sửa.');
            }
            $ket_noi->prepare(
                'UPDATE ho_so_benh_nhi
                 SET ma_tai_khoan_phu_huynh = COALESCE(?, ma_tai_khoan_phu_huynh),
                     ho_ten_nguoi_giam_ho = ?, so_dien_thoai = ?, so_dien_thoai_phu = ?,
                     moi_quan_he = ?, email = ?, dia_chi = ?, so_cccd = ?,
                     ho_ten_be = ?, ho_ten_be_khong_dau = ?, ngay_sinh = ?, gioi_tinh = ?,
                     nhom_mau = ?, tien_su_di_ung = ?, benh_nen = ?, so_dinh_danh_ca_nhan = ?, ghi_chu_co_dinh = ?
                 WHERE ma_benh_nhi = ?'
            )->execute([
                $ma_tk_ph,
                $kt_ten_ph['gia_tri'],
                $sdt_chuan,
                $kt_sdt_phu['gia_tri'],
                trim((string)($du_lieu['moi_quan_he'] ?? '')) ?: null,
                $kt_email['gia_tri'],
                trim((string)($du_lieu['dia_chi'] ?? '')) ?: null,
                $kt_cccd['gia_tri'],
                $kt_ten_be['gia_tri'],
                $ten_be_kd,
                $kt_ns['gia_tri'],
                $gioi_tinh,
                trim((string)($du_lieu['nhom_mau'] ?? '')) ?: null,
                trim((string)($du_lieu['tien_su_di_ung'] ?? '')) ?: null,
                trim((string)($du_lieu['benh_nen'] ?? '')) ?: null,
                trim((string)($du_lieu['so_dinh_danh_ca_nhan'] ?? '')) ?: null,
                trim((string)($du_lieu['ghi_chu_co_dinh'] ?? '')) ?: null,
                $ma_benh_nhi,
            ]);

            return BoKiemTraDuLieu::tao_ket_qua(true, 'CAP_NHAT_HO_SO_THANH_CONG', "Đã cập nhật hồ sơ bé {$kt_ten_be['gia_tri']}.", ['ma_benh_nhi' => $ma_benh_nhi]);
        }

        // TAO_MOI hoặc THEM_BE_MOI
        $ket_noi->prepare(
            'INSERT INTO ho_so_benh_nhi
             (ma_tai_khoan_phu_huynh, ho_ten_nguoi_giam_ho, so_dien_thoai, so_dien_thoai_phu,
              moi_quan_he, email, dia_chi, so_cccd, ho_ten_be, ho_ten_be_khong_dau,
              ngay_sinh, gioi_tinh, nhom_mau, tien_su_di_ung, benh_nen, so_dinh_danh_ca_nhan,
              ghi_chu_co_dinh, ngay_tao)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $ma_tk_ph,
            $kt_ten_ph['gia_tri'],
            $sdt_chuan,
            $kt_sdt_phu['gia_tri'],
            trim((string)($du_lieu['moi_quan_he'] ?? '')) ?: null,
            $kt_email['gia_tri'],
            trim((string)($du_lieu['dia_chi'] ?? '')) ?: null,
            $kt_cccd['gia_tri'],
            $kt_ten_be['gia_tri'],
            $ten_be_kd,
            $kt_ns['gia_tri'],
            $gioi_tinh,
            trim((string)($du_lieu['nhom_mau'] ?? '')) ?: null,
            trim((string)($du_lieu['tien_su_di_ung'] ?? '')) ?: null,
            trim((string)($du_lieu['benh_nen'] ?? '')) ?: null,
            trim((string)($du_lieu['so_dinh_danh_ca_nhan'] ?? '')) ?: null,
            trim((string)($du_lieu['ghi_chu_co_dinh'] ?? '')) ?: null,
            $thoi_diem,
        ]);
        $ma_be_moi = (int)$ket_noi->lastInsertId();

        // Nếu đang bổ sung hồ sơ từ lịch hẹn thiếu thông tin -> gắn ngay ma_benh_nhi vào lịch hẹn đó
        if (!empty($du_lieu['ma_lich_hen'])) {
            $ket_noi->prepare('UPDATE lich_hen SET ma_benh_nhi = ?, ma_tai_khoan_phu_huynh = COALESCE(ma_tai_khoan_phu_huynh, ?) WHERE ma_lich_hen = ?')
                ->execute([$ma_be_moi, $ma_tk_ph, (int)$du_lieu['ma_lich_hen']]);
        }

        return BoKiemTraDuLieu::tao_ket_qua(
            true,
            'TAO_HO_SO_BE_THANH_CONG',
            "Đã tạo hồ sơ cố định cho bé {$kt_ten_be['gia_tri']} thành công!" . ($mat_khau_cap_tai_quay ? " (Đã cấp TK phụ huynh SĐT {$sdt_chuan}, mật khẩu ban đầu: {$mat_khau_cap_tai_quay})." : ''),
            [
                'ma_benh_nhi'           => $ma_be_moi,
                'ma_tai_khoan_ph'       => $ma_tk_ph,
                'mat_khau_cap_tai_quay' => $mat_khau_cap_tai_quay,
            ]
        );
    }

    /**
     * ========================================================================
     * [LUỒNG LT-3 & LT-4 | FORM LT-09] ĐO MỚI SINH HIỆU & ĐƯA VÀO DANH SÁCH KHÁM
     * ========================================================================
     * Mục đích:
     *   ĐIỂM HỘI TỤ DUY NHẤT đưa bệnh nhi (cả có hẹn lẫn Walk-in) vào Danh sách
     *   khám hôm nay ở trạng thái [CHO_KHAM] & đẩy lên màn hình Bác sĩ.
     * Logic:
     *   1. Kiểm tra hồ sơ bệnh nhi cố định đã tồn tại.
     *   2. Kiểm tra chỉ số đo MỚI của lần khám này (Cân nặng *, Chiều cao, Thân nhiệt *, Triệu chứng *).
     *   3. Kiểm tra 1..N bác sĩ đang trực (chặn BS nghỉ) & chặn bé đã có lượt [CHO_KHAM] hôm nay.
     *   4. Trong Transaction:
     *      - Chèn 1..N lượt vào luot_tiep_nhan_hang_doi (trang_thai = 'CHO_KHAM', hien_thi_ben_bac_si = 1).
     *      - Cập nhật "Cân nặng & Chiều cao lần khám gần nhất" (chỉ đọc) sang ho_so_benh_nhi (Quy ước 5).
     *      - Nếu đi từ lịch hẹn -> chuyển lịch hẹn sang 'CHO_KHAM' (khóa Đổi/Hủy TV1).
     *      - Gửi thông báo đồng bộ real-time lên Cổng Phụ huynh TV1.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_nhan_vien      : ID nhân viên Lễ tân.
     *   - $du_lieu           : ['ma_benh_nhi', 'ma_lich_hen', 'danh_sach_bac_si',
     *                           'can_nang_kg', 'chieu_cao_cm', 'than_nhiet_do_c',
     *                           'trieu_chung_hom_nay', 'mach', 'nhip_tho', 'spo2',
     *                           'nguoi_dua_di_ten', 'nguoi_dua_di_sdt', 'ghi_chu_gui_bac_si'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function tiep_nhan_do_chi_so_va_vao_hang_doi(
        PDO $ket_noi,
        int $ma_nhan_vien,
        array $du_lieu,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $ma_benh_nhi = (int)($du_lieu['ma_benh_nhi'] ?? 0);
        if ($ma_benh_nhi <= 0) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'THIEU_HO_SO_BE',
                'Bệnh nhi chưa có hồ sơ cố định. Vui lòng hoàn thiện Form LT-08 trước khi đưa vào Danh sách khám.'
            );
        }

        $stmt_be = $ket_noi->prepare('SELECT * FROM ho_so_benh_nhi WHERE ma_benh_nhi = ? LIMIT 1');
        $stmt_be->execute([$ma_benh_nhi]);
        $be = $stmt_be->fetch(PDO::FETCH_ASSOC);
        if (!$be) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_HO_SO', 'Không tìm thấy hồ sơ bệnh nhi.');
        }

        // Validate chỉ số đo MỚI của lần khám này
        $kt_sinh_hieu = BoKiemTraDuLieu::kiem_tra_chi_so_sinh_hieu($du_lieu);
        if (!$kt_sinh_hieu['hop_le']) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'LOI_DU_LIEU',
                'Vui lòng nhập đầy đủ và chính xác các chỉ số đo của lần khám này.',
                null,
                $kt_sinh_hieu['loi']
            );
        }
        $chi_so = $kt_sinh_hieu['du_lieu'];

        $ds_bs_id = array_values(array_unique(array_filter(
            array_map('intval', (array)($du_lieu['danh_sach_bac_si'] ?? [])),
            static fn(int $id): bool => $id > 0
        )));
        if (empty($ds_bs_id)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn ít nhất 1 bác sĩ khám.', null, ['danh_sach_bac_si' => 'Bắt buộc chọn bác sĩ.']);
        }

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        $thoi_diem = $hien_tai->format('Y-m-d H:i:s');

        // Chặn đưa trùng nếu bé đã có lượt đang CHO_KHAM hoặc DANG_KHAM hôm nay
        $stmt_trung_luot = $ket_noi->prepare(
            "SELECT COUNT(*) FROM luot_tiep_nhan_hang_doi
             WHERE ma_benh_nhi = ? AND ngay_kham = ? AND trang_thai IN ('CHO_KHAM', 'DANG_KHAM')"
        );
        $stmt_trung_luot->execute([$ma_benh_nhi, $hom_nay]);
        if ((int)$stmt_trung_luot->fetchColumn() > 0) {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'BE_DA_CO_LUOT_CHO_HOM_NAY',
                "Bé {$be['ho_ten_be']} hiện đã có lượt trong Hàng đợi hôm nay. Không thể tạo thêm lượt trùng!"
            );
        }

        // Kiểm tra từng bác sĩ có đang trực không
        $ds_bs_thong_tin = [];
        $stmt_bs = $ket_noi->prepare('SELECT ma_bac_si, ho_ten, phong_kham, trang_thai_truc FROM bac_si WHERE ma_bac_si = ? LIMIT 1');
        foreach ($ds_bs_id as $ma_bs) {
            $stmt_bs->execute([$ma_bs]);
            $bs = $stmt_bs->fetch(PDO::FETCH_ASSOC);
            if (!$bs || $bs['trang_thai_truc'] === 'NGHI_CA') {
                $ten = $bs ? $bs['ho_ten'] : "ID #{$ma_bs}";
                return BoKiemTraDuLieu::tao_ket_qua(
                    false,
                    'BAC_SI_DANG_NGHI',
                    "Bác sĩ {$ten} hiện đang nghỉ trực. Vui lòng chọn bác sĩ khác đang làm việc."
                );
            }
            $ds_bs_thong_tin[] = $bs;
        }

        // Lấy giờ hẹn gốc (nếu đi từ lịch hẹn) để xếp đúng thứ tự trong Hàng đợi
        $ma_lich_hen = !empty($du_lieu['ma_lich_hen']) ? (int)$du_lieu['ma_lich_hen'] : null;
        $gio_hen_goc = $hien_tai->format('H:i');
        if ($ma_lich_hen !== null) {
            $stmt_gio = $ket_noi->prepare('SELECT khung_gio FROM lich_hen WHERE ma_lich_hen = ? LIMIT 1');
            $stmt_gio->execute([$ma_lich_hen]);
            $g = $stmt_gio->fetchColumn();
            if ($g !== false) {
                $gio_hen_goc = substr((string)$g, 0, 5);
            }
        }

        $ma_nhom_kham = (count($ds_bs_thong_tin) >= 2) ? ('KHAM-' . $hien_tai->format('YmdHis') . '-' . random_int(100, 999)) : null;

        try {
            $ket_noi->beginTransaction();

            $ds_ma_luot_tao = [];
            $stmt_chen = $ket_noi->prepare(
                "INSERT INTO luot_tiep_nhan_hang_doi
                 (ma_nhom_kham, ma_lich_hen, ma_benh_nhi, ma_bac_si, phong_kham,
                  ngay_kham, gio_hen_goc, thoi_diem_tiep_nhan, can_nang_kg, chieu_cao_cm, than_nhiet_do_c,
                  trieu_chung_hom_nay, mach, nhip_tho, spo2, nguoi_dua_di_ten, nguoi_dua_di_sdt,
                  ghi_chu_gui_bac_si, trang_thai, hien_thi_ben_bac_si, ma_nhan_vien_tiep_nhan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CHO_KHAM', 1, ?)"
            );

            foreach ($ds_bs_thong_tin as $bs) {
                $stmt_chen->execute([
                    $ma_nhom_kham,
                    $ma_lich_hen,
                    $ma_benh_nhi,
                    (int)$bs['ma_bac_si'],
                    $bs['phong_kham'],
                    $hom_nay,
                    $gio_hen_goc,
                    $thoi_diem,
                    $chi_so['can_nang_kg'],
                    $chi_so['chieu_cao_cm'],
                    $chi_so['than_nhiet_do_c'],
                    $chi_so['trieu_chung_hom_nay'],
                    $chi_so['mach'],
                    $chi_so['nhip_tho'],
                    $chi_so['spo2'],
                    trim((string)($du_lieu['nguoi_dua_di_ten'] ?? '')) ?: null,
                    trim((string)($du_lieu['nguoi_dua_di_sdt'] ?? '')) ?: null,
                    trim((string)($du_lieu['ghi_chu_gui_bac_si'] ?? '')) ?: null,
                    $ma_nhan_vien,
                ]);
                $ds_ma_luot_tao[] = (int)$ket_noi->lastInsertId();
            }

            // Tự động đồng bộ Cân nặng & Chiều cao lần khám gần nhất (chỉ đọc bên TV1 - Quy ước 5)
            $ket_noi->prepare(
                'UPDATE ho_so_benh_nhi
                 SET can_nang_gan_nhat_kg = ?,
                     chieu_cao_gan_nhat_cm = COALESCE(?, chieu_cao_gan_nhat_cm)
                 WHERE ma_benh_nhi = ?'
            )->execute([$chi_so['can_nang_kg'], $chi_so['chieu_cao_cm'], $ma_benh_nhi]);

            // Cập nhật lịch hẹn gốc sang [CHO_KHAM] (khóa hoàn toàn Đổi/Hủy phía Khách hàng TV1)
            if ($ma_lich_hen !== null) {
                $ket_noi->prepare(
                    "UPDATE lich_hen SET trang_thai = 'CHO_KHAM', ma_benh_nhi = ?, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
                )->execute([$ma_benh_nhi, $thoi_diem, $ma_lich_hen]);
            }

            // Tính ước lượng thời gian chờ theo số ca đang chờ của bác sĩ đầu tiên
            $stmt_cho = $ket_noi->prepare(
                "SELECT COUNT(*) FROM luot_tiep_nhan_hang_doi WHERE ma_bac_si = ? AND ngay_kham = ? AND trang_thai = 'CHO_KHAM'"
            );
            $stmt_cho->execute([(int)$ds_bs_thong_tin[0]['ma_bac_si'], $hom_nay]);
            $so_ca_truoc = max(0, (int)$stmt_cho->fetchColumn() - 1);
            $phut_cho_du_kien = $so_ca_truoc * self::PHUT_KHAM_TRUNG_BINH_MOI_CA;

            if (!empty($be['ma_tai_khoan_phu_huynh'])) {
                BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                    $ket_noi,
                    'PHU_HUYNH',
                    (int)$be['ma_tai_khoan_phu_huynh'],
                    (string)$be['so_dien_thoai'],
                    "Bé {$be['ho_ten_be']} đã vào Hàng đợi Chờ khám",
                    "Bác sĩ: {$ds_bs_thong_tin[0]['ho_ten']} ({$ds_bs_thong_tin[0]['phong_kham']}). Thời gian chờ dự kiến khoảng {$phut_cho_du_kien} phút."
                );
            }

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'TIEP_NHAN_VAO_HANG_DOI_THANH_CONG',
                "Đã tiếp nhận bé {$be['ho_ten_be']} vào Danh sách khám [CHỜ KHÁM] và đẩy lên màn hình Bác sĩ (dự kiến chờ ~{$phut_cho_du_kien} phút).",
                [
                    'danh_sach_ma_luot' => $ds_ma_luot_tao,
                    'ma_nhom_kham'      => $ma_nhom_kham,
                    'trang_thai'        => 'CHO_KHAM',
                    'phut_cho_du_kien'  => $phut_cho_du_kien,
                ]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Lỗi khi đưa bệnh nhi vào Hàng đợi. Vui lòng thử lại.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG LT-5 | FORM LT-10] DANH SÁCH TIẾP NHẬN & HÀNG ĐỢI HÔM NAY
     * ========================================================================
     * Mục đích:
     *   Trả về bảng tổng hợp Danh sách Tiếp nhận & Hàng đợi hôm nay CÓ ĐẦY ĐỦ
     *   CỘT TRẠNG THÁI ([CHUA_DEN] | [DA_DEN_THIEU_THONG_TIN] | [CHO_KHAM] ->
     *   [DANG_KHAM] -> [CHO_THANH_TOAN] -> [DA_THANH_TOAN] | [DA_HUY_LUOT] +
     *   Tab Khách vắng mặt), sắp xếp chuẩn theo giờ hẹn / vào trước ở trên
     *   (không cấp phiếu STT; cột STT chỉ đếm dòng 1, 2, 3...).
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $bo_loc            : ['ma_bac_si', 'phong_kham', 'trang_thai', 'tu_khoa', 'trang', 'so_dong_moi_trang'].
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function lay_danh_sach_tiep_nhan_va_hang_doi_hom_nay(
        PDO $ket_noi,
        array $bo_loc = [],
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        self::tu_dong_dong_bo_lich_trong_ngay($ket_noi, 0, $thoi_diem_gia_lap);

        $hien_tai = BoKiemTraDuLieu::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        $tong_hop = [];

        // 1. Nhóm lịch hẹn hôm nay chưa vào Hàng đợi (CHUA_DEN, DA_DEN_THIEU_THONG_TIN, KHACH_VANG_MAT)
        $stmt_lich = $ket_noi->prepare(
            "SELECT l.*, b.ho_ten_be, b.ngay_sinh, b.tien_su_di_ung, bs.ho_ten AS ten_bac_si, bs.phong_kham
             FROM lich_hen l
             LEFT JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = l.ma_benh_nhi
             LEFT JOIN bac_si bs ON bs.ma_bac_si = l.ma_bac_si
             WHERE l.ngay_kham = ? AND l.trang_thai IN ('CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'KHACH_VANG_MAT')"
        );
        $stmt_lich->execute([$hom_nay]);
        foreach ($stmt_lich->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $tong_hop[] = [
                'nguon'               => 'LICH_HEN',
                'ma_lich_hen'         => (int)$l['ma_lich_hen'],
                'ma_luot'             => null,
                'gio_sap_xep'         => $l['khung_gio'] . ':00',
                'gio_hien_thi'        => $l['khung_gio'],
                'ten_be'              => $l['ho_ten_be'] ?: 'Chưa có thông tin bé',
                'tuoi_hien_thi'       => !empty($l['ngay_sinh']) ? BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$l['ngay_sinh'], $thoi_diem_gia_lap) : '—',
                'ho_ten_nguoi_giam_ho'=> $l['ho_ten_nguoi_giam_ho'],
                'so_dien_thoai'       => $l['so_dien_thoai'],
                'ma_bac_si'           => $l['ma_bac_si'] !== null ? (int)$l['ma_bac_si'] : null,
                'ten_bac_si'          => $l['ten_bac_si'] ?: 'Nhân viên tự sắp xếp',
                'phong_kham'          => $l['phong_kham'] ?: '—',
                'so_phut_da_cho'      => 0,
                'trang_thai'          => $l['trang_thai'],
                'nhan_trang_thai'     => BoKiemTraDuLieu::NHAN_TRANG_THAI_KHACH_HANG[$l['trang_thai']] ?? $l['trang_thai'],
                'canh_bao_di_ung'     => $l['tien_su_di_ung'],
            ];
        }

        // 2. Nhóm đã tiếp nhận vào Hàng đợi (CHO_KHAM -> DANG_KHAM -> CHO_THANH_TOAN -> DA_THANH_TOAN | DA_HUY_LUOT)
        $stmt_hd = $ket_noi->prepare(
            'SELECT h.*, b.ho_ten_be, b.ngay_sinh, b.ho_ten_nguoi_giam_ho, b.so_dien_thoai, b.tien_su_di_ung,
                    bs.ho_ten AS ten_bac_si
             FROM luot_tiep_nhan_hang_doi h
             INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
             INNER JOIN bac_si bs ON bs.ma_bac_si = h.ma_bac_si
             WHERE h.ngay_kham = ?'
        );
        $stmt_hd->execute([$hom_nay]);
        foreach ($stmt_hd->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $moc_vao = new DateTimeImmutable((string)$h['thoi_diem_tiep_nhan'], new DateTimeZone('Asia/Ho_Chi_Minh'));
            $so_phut_cho = ($h['trang_thai'] === 'CHO_KHAM')
                ? max(0, (int)floor(($hien_tai->getTimestamp() - $moc_vao->getTimestamp()) / 60))
                : 0;

            $tong_hop[] = [
                'nguon'               => 'HANG_DOI',
                'ma_lich_hen'         => $h['ma_lich_hen'] !== null ? (int)$h['ma_lich_hen'] : null,
                'ma_luot'             => (int)$h['ma_luot'],
                'gio_sap_xep'         => ($h['gio_hen_goc'] ?: substr((string)$h['thoi_diem_tiep_nhan'], 11, 5)) . '|' . $h['thoi_diem_tiep_nhan'],
                'gio_hien_thi'        => $h['gio_hen_goc'] ?: substr((string)$h['thoi_diem_tiep_nhan'], 11, 5),
                'ten_be'              => $h['ho_ten_be'],
                'tuoi_hien_thi'       => BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$h['ngay_sinh'], $thoi_diem_gia_lap),
                'ho_ten_nguoi_giam_ho'=> $h['ho_ten_nguoi_giam_ho'],
                'so_dien_thoai'       => $h['so_dien_thoai'],
                'ma_bac_si'           => (int)$h['ma_bac_si'],
                'ten_bac_si'          => $h['ten_bac_si'],
                'phong_kham'          => $h['phong_kham'],
                'so_phut_da_cho'      => $so_phut_cho,
                'trang_thai'          => $h['trang_thai'],
                'nhan_trang_thai'     => BoKiemTraDuLieu::NHAN_TRANG_THAI_KHACH_HANG[$h['trang_thai']] ?? $h['trang_thai'],
                'canh_bao_di_ung'     => $h['tien_su_di_ung'],
            ];
        }

        // Lọc theo bộ lọc của Form LT-10 (BS, Phòng, Trạng thái, Tìm tên bé/SĐT)
        $loc_bs = !empty($bo_loc['ma_bac_si']) ? (int)$bo_loc['ma_bac_si'] : null;
        $loc_phong = trim((string)($bo_loc['phong_kham'] ?? ''));
        $loc_tt = strtoupper(trim((string)($bo_loc['trang_thai'] ?? '')));
        $tu_khoa_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($bo_loc['tu_khoa'] ?? ''));

        $da_loc = array_values(array_filter(
            $tong_hop,
            static function (array $m) use ($loc_bs, $loc_phong, $loc_tt, $tu_khoa_kd): bool {
                if ($loc_bs !== null && $m['ma_bac_si'] !== $loc_bs) {
                    return false;
                }
                if ($loc_phong !== '' && strcasecmp((string)$m['phong_kham'], $loc_phong) !== 0) {
                    return false;
                }
                if ($loc_tt !== '' && $m['trang_thai'] !== $loc_tt) {
                    return false;
                }
                if ($tu_khoa_kd !== '') {
                    $ten_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$m['ten_be']);
                    $ph_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$m['ho_ten_nguoi_giam_ho']);
                    if (!str_contains($ten_kd, $tu_khoa_kd) && !str_contains($ph_kd, $tu_khoa_kd) && !str_contains((string)$m['so_dien_thoai'], $tu_khoa_kd)) {
                        return false;
                    }
                }
                return true;
            }
        ));

        // Sắp xếp chuẩn Quy ước 4: Ai đặt giờ sớm hơn / vào trước ở trên
        usort($da_loc, static fn(array $a, array $b): int => strcmp((string)$a['gio_sap_xep'], (string)$b['gio_sap_xep']));

        $phan_trang = BoKiemTraDuLieu::chuan_hoa_phan_trang(
            (int)($bo_loc['trang'] ?? 1),
            (int)($bo_loc['so_dong_moi_trang'] ?? BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH),
            count($da_loc)
        );

        if (empty($da_loc)) {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DANH_SACH_RONG',
                'Hiện chưa có ca bệnh nào trong Danh sách khám hôm nay khớp bộ lọc.',
                [],
                [],
                $phan_trang
            );
        }

        $lat_cat = array_slice($da_loc, $phan_trang['vi_tri_bat_dau'], $phan_trang['so_dong_moi_trang']);
        foreach ($lat_cat as $chi_so => &$dong) {
            $dong['stt_dong'] = $phan_trang['stt_bat_dau'] + $chi_so;
            unset($dong['gio_sap_xep']);
        }
        unset($dong);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Tải Danh sách khám hôm nay thành công.', $lat_cat, [], $phan_trang);
    }

    /**
     * ========================================================================
     * [LUỒNG LT-5] GỌI TÊN HOẶC XÁC NHẬN VÀO PHÒNG [ĐANG KHÁM]
     * ========================================================================
     * Mục đích:
     *   Điều phối gọi tên bệnh nhi trên Danh sách khám hôm nay:
     *   - GOI_TEN  : Trả thông tin gọi tên bé tại sảnh (tương thích tivi sảnh [Đề xuất]).
     *   - VAO_KHAM : Xác nhận có mặt vào phòng -> chuyển [DANG_KHAM], khóa đổi BS & hủy lượt,
     *                đồng bộ trạng thái [DANG_KHAM] lên lịch hẹn & Cổng Phụ huynh TV1.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_nhan_vien : ID nhân viên Lễ tân.
     *   - $ma_luot      : ID lượt trong Danh sách khám.
     *   - $hanh_dong    : 'GOI_TEN' | 'VAO_KHAM'.
     */
    public static function goi_ten_hoac_bat_dau_vao_kham(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_luot,
        string $hanh_dong
    ): array {
        $hd = strtoupper(trim($hanh_dong));
        if (!in_array($hd, ['GOI_TEN', 'VAO_KHAM'], true)) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Hành động gọi khám chỉ nhận GOI_TEN hoặc VAO_KHAM.');
        }

        $stmt = $ket_noi->prepare(
            'SELECT h.*, b.ho_ten_be, b.ma_tai_khoan_phu_huynh, b.so_dien_thoai
             FROM luot_tiep_nhan_hang_doi h
             INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
             WHERE h.ma_luot = ? LIMIT 1'
        );
        $stmt->execute([$ma_luot]);
        $luot = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$luot) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LUOT', 'Không tìm thấy lượt bệnh nhi trong Danh sách khám.');
        }
        if ($luot['trang_thai'] !== 'CHO_KHAM') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'TRANG_THAI_KHONG_HOP_LE', "Chỉ thao tác gọi khám khi bệnh nhi đang ở trạng thái [CHỜ KHÁM] (hiện tại: {$luot['trang_thai']}).");
        }

        if ($hd === 'GOI_TEN') {
            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'DA_GOI_TEN',
                "Mời bé {$luot['ho_ten_be']} vào phòng {$luot['phong_kham']}.",
                ['ma_luot' => $ma_luot, 'ho_ten_be' => $luot['ho_ten_be'], 'phong_kham' => $luot['phong_kham']]
            );
        }

        // VAO_KHAM: chuyển sang [DANG_KHAM] & đồng bộ lịch hẹn + Cổng Phụ huynh TV1
        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        $ket_noi->prepare("UPDATE luot_tiep_nhan_hang_doi SET trang_thai = 'DANG_KHAM' WHERE ma_luot = ?")
            ->execute([$ma_luot]);

        if (!empty($luot['ma_lich_hen'])) {
            $ket_noi->prepare("UPDATE lich_hen SET trang_thai = 'DANG_KHAM', thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?")
                ->execute([$thoi_diem, (int)$luot['ma_lich_hen']]);
        }

        if (!empty($luot['ma_tai_khoan_phu_huynh'])) {
            BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                $ket_noi,
                'PHU_HUYNH',
                (int)$luot['ma_tai_khoan_phu_huynh'],
                (string)$luot['so_dien_thoai'],
                "Mời bé {$luot['ho_ten_be']} vào phòng khám",
                "Bé {$luot['ho_ten_be']} đã bắt đầu vào phòng {$luot['phong_kham']} (Trạng thái: Đang khám)."
            );
        }

        return BoKiemTraDuLieu::tao_ket_qua(true, 'DA_VAO_KHAM', "Bé {$luot['ho_ten_be']} đã vào phòng khám [ĐANG KHÁM].");
    }

    /**
     * ========================================================================
     * [LUỒNG LT-5 | FORM LT-10] CHUYỂN BÁC SĨ / PHÒNG TRONG HÀNG ĐỢI (1 CA / HÀNG LOẠT)
     * ========================================================================
     * Mục đích:
     *   Chuyển 1 ca lẻ hoặc chuyển HÀNG LOẠT tất cả các ca đang [CHO_KHAM] của
     *   một bác sĩ sang bác sĩ đích đang trực (chặn BS nghỉ, chặn ca đã DANG_KHAM)
     *   và đồng bộ tức thời sang Cổng Phụ huynh TV1.
     * Biến đầu vào:
     *   - $ket_noi       : Kết nối PDO.
     *   - $ma_nhan_vien  : ID nhân viên Lễ tân.
     *   - $ma_bac_si_moi : ID bác sĩ đích (*).
     *   - $ly_do         : Lý do chuyển (*).
     *   - $pham_vi       : 'MOT_CA' hoặc 'HANG_LOAT'.
     *   - $ma_luot       : ID lượt (bắt buộc khi MOT_CA).
     *   - $ma_bac_si_cu  : ID bác sĩ cũ (bắt buộc khi HANG_LOAT).
     */
    public static function chuyen_bac_si_trong_hang_doi(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_bac_si_moi,
        string $ly_do,
        string $pham_vi = 'MOT_CA',
        ?int $ma_luot = null,
        ?int $ma_bac_si_cu = null
    ): array {
        if (trim($ly_do) === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng nhập lý do chuyển bác sĩ/phòng khám.', null, ['ly_do' => 'Bắt buộc có lý do chuyển.']);
        }

        $stmt_bs = $ket_noi->prepare('SELECT * FROM bac_si WHERE ma_bac_si = ? LIMIT 1');
        $stmt_bs->execute([$ma_bac_si_moi]);
        $bs_moi = $stmt_bs->fetch(PDO::FETCH_ASSOC);
        if (!$bs_moi || $bs_moi['trang_thai_truc'] === 'NGHI_CA') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'BAC_SI_DICH_DANG_NGHI', 'Bác sĩ đích không tồn tại hoặc đang nghỉ trực. Không thể chuyển ca!');
        }

        $pv = strtoupper(trim($pham_vi));
        $hom_nay = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d');
        $ds_luot_can_chuyen = [];

        if ($pv === 'MOT_CA') {
            $stmt = $ket_noi->prepare(
                'SELECT h.*, b.ho_ten_be, b.ma_tai_khoan_phu_huynh, b.so_dien_thoai
                 FROM luot_tiep_nhan_hang_doi h
                 INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
                 WHERE h.ma_luot = ? LIMIT 1'
            );
            $stmt->execute([(int)$ma_luot]);
            $luot = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$luot) {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LUOT', 'Không tìm thấy ca cần chuyển.');
            }
            if ($luot['trang_thai'] !== 'CHO_KHAM') {
                return BoKiemTraDuLieu::tao_ket_qua(false, 'KHOA_CHUYEN_BS', 'Chỉ được chuyển bác sĩ khi ca đang ở [CHỜ KHÁM] (đã khóa từ ĐANG KHÁM trở đi).');
            }
            $ds_luot_can_chuyen[] = $luot;
        } elseif ($pv === 'HANG_LOAT') {
            $stmt = $ket_noi->prepare(
                "SELECT h.*, b.ho_ten_be, b.ma_tai_khoan_phu_huynh, b.so_dien_thoai
                 FROM luot_tiep_nhan_hang_doi h
                 INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
                 WHERE h.ma_bac_si = ? AND h.ngay_kham = ? AND h.trang_thai = 'CHO_KHAM'"
            );
            $stmt->execute([(int)$ma_bac_si_cu, $hom_nay]);
            $ds_luot_can_chuyen = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($ds_luot_can_chuyen)) {
                return BoKiemTraDuLieu::tao_ket_qua(true, 'DANH_SACH_RONG', 'Bác sĩ hiện tại không còn ca nào đang [CHỜ KHÁM] để chuyển.');
            }
        } else {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Phạm vi chuyển phải là MOT_CA hoặc HANG_LOAT.');
        }

        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        try {
            $ket_noi->beginTransaction();

            $stmt_up = $ket_noi->prepare('UPDATE luot_tiep_nhan_hang_doi SET ma_bac_si = ?, phong_kham = ? WHERE ma_luot = ?');
            $stmt_up_lich = $ket_noi->prepare('UPDATE lich_hen SET ma_bac_si = ?, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?');

            foreach ($ds_luot_can_chuyen as $l) {
                $stmt_up->execute([$ma_bac_si_moi, $bs_moi['phong_kham'], (int)$l['ma_luot']]);
                if (!empty($l['ma_lich_hen'])) {
                    $stmt_up_lich->execute([$ma_bac_si_moi, $thoi_diem, (int)$l['ma_lich_hen']]);
                }
                if (!empty($l['ma_tai_khoan_phu_huynh'])) {
                    BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                        $ket_noi,
                        'PHU_HUYNH',
                        (int)$l['ma_tai_khoan_phu_huynh'],
                        (string)$l['so_dien_thoai'],
                        'Điều chuyển bác sĩ / phòng khám',
                        "Ca chờ khám của bé {$l['ho_ten_be']} đã được chuyển sang {$bs_moi['ho_ten']} ({$bs_moi['phong_kham']}). Lý do: {$ly_do}"
                    );
                }
            }

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'CHUYEN_BS_THANH_CONG',
                'Đã chuyển thành công ' . count($ds_luot_can_chuyen) . " ca sang {$bs_moi['ho_ten']} ({$bs_moi['phong_kham']}) và đồng bộ sang Cổng Phụ huynh.",
                ['so_ca_da_chuyen' => count($ds_luot_can_chuyen)]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Lỗi khi chuyển bác sĩ trong Hàng đợi.');
        }
    }

    /**
     * ========================================================================
     * [LUỒNG LT-5 | FORM LT-10] HỦY LƯỢT KHI ĐANG [CHỜ KHÁM] — KHÓA & ẨN BÊN BÁC SĨ
     * ========================================================================
     * Mục đích:
     *   Thực thi Quy ước 3: Cho phép Lễ tân hủy cả ca đã tiếp nhận khi bé đang
     *   ở [CHO_KHAM] -> chuyển sang [DA_HUY_LUOT], set hien_thi_ben_bac_si = 0
     *   để KHÓA nút & ẨN hoàn toàn khỏi danh sách ca khám của Bác sĩ, đồng bộ
     *   trạng thái [DA_HUY_LUOT] sang lịch hẹn gốc và Cổng Phụ huynh TV1.
     * Biến đầu vào:
     *   - $ket_noi      : Kết nối PDO.
     *   - $ma_nhan_vien : ID nhân viên Lễ tân.
     *   - $ma_luot      : ID lượt trong Hàng đợi.
     *   - $ly_do_huy    : Lý do hủy bắt buộc (*).
     *   - $ghi_chu      : Ghi chú thêm (tùy chọn).
     */
    public static function huy_luot_hang_doi(
        PDO $ket_noi,
        int $ma_nhan_vien,
        int $ma_luot,
        string $ly_do_huy,
        ?string $ghi_chu = null
    ): array {
        $ly_do = trim($ly_do_huy);
        if ($ly_do === '') {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_DU_LIEU', 'Vui lòng chọn hoặc nhập lý do hủy lượt.', null, ['ly_do_huy' => 'Bắt buộc có lý do hủy lượt.']);
        }

        $stmt = $ket_noi->prepare(
            'SELECT h.*, b.ho_ten_be, b.ma_tai_khoan_phu_huynh, b.so_dien_thoai
             FROM luot_tiep_nhan_hang_doi h
             INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
             WHERE h.ma_luot = ? LIMIT 1'
        );
        $stmt->execute([$ma_luot]);
        $luot = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$luot) {
            return BoKiemTraDuLieu::tao_ket_qua(false, 'KHONG_TIM_THAY_LUOT', 'Không tìm thấy lượt bệnh nhi.');
        }

        if ($luot['trang_thai'] !== 'CHO_KHAM') {
            return BoKiemTraDuLieu::tao_ket_qua(
                false,
                'KHOA_HUY_LUOT',
                "Chỉ được Hủy lượt khi bé đang ở [CHỜ KHÁM]. Trạng thái hiện tại ({$luot['trang_thai']}) đã bị khóa hủy."
            );
        }

        $thoi_diem = BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s');
        $ly_do_day_du = trim($ly_do . (!empty($ghi_chu) ? ' - ' . trim($ghi_chu) : ''));

        try {
            $ket_noi->beginTransaction();

            // Khóa nút & Ẩn hoàn toàn khỏi danh sách ca khám của Bác sĩ (hien_thi_ben_bac_si = 0)
            $ket_noi->prepare(
                "UPDATE luot_tiep_nhan_hang_doi
                 SET trang_thai = 'DA_HUY_LUOT', hien_thi_ben_bac_si = 0, ly_do_huy_luot = ?
                 WHERE ma_luot = ? AND trang_thai = 'CHO_KHAM'"
            )->execute([$ly_do_day_du, $ma_luot]);

            if (!empty($luot['ma_lich_hen'])) {
                $ket_noi->prepare(
                    "UPDATE lich_hen SET trang_thai = 'DA_HUY_LUOT', ly_do_huy = ?, thoi_diem_huy = ?, thoi_diem_cap_nhat = ? WHERE ma_lich_hen = ?"
                )->execute([$ly_do_day_du, $thoi_diem, $thoi_diem, (int)$luot['ma_lich_hen']]);
            }

            if (!empty($luot['ma_tai_khoan_phu_huynh'])) {
                BoKiemTraDuLieu::gui_thong_bao_dong_bo(
                    $ket_noi,
                    'PHU_HUYNH',
                    (int)$luot['ma_tai_khoan_phu_huynh'],
                    (string)$luot['so_dien_thoai'],
                    "Lượt chờ khám của bé {$luot['ho_ten_be']} đã bị hủy",
                    "Trạng thái cập nhật: Đã hủy lượt. Lý do: {$ly_do_day_du}"
                );
            }

            $ket_noi->commit();

            return BoKiemTraDuLieu::tao_ket_qua(
                true,
                'HUY_LUOT_THANH_CONG',
                "Đã hủy lượt của bé {$luot['ho_ten_be']} ([ĐÃ HỦY LƯỢT]), khóa & ẩn hoàn toàn khỏi màn hình Bác sĩ và đồng bộ lên Cổng Phụ huynh.",
                ['ma_luot' => $ma_luot, 'trang_thai' => 'DA_HUY_LUOT', 'hien_thi_ben_bac_si' => false]
            );
        } catch (Throwable $e) {
            if ($ket_noi->inTransaction()) {
                $ket_noi->rollBack();
            }
            return BoKiemTraDuLieu::tao_ket_qua(false, 'LOI_HE_THONG', 'Lỗi khi hủy lượt Hàng đợi.');
        }
    }

    /**
     * ========================================================================
     * [GIAO ĐIỂM BÀN GIAO SANG GIAI ĐOẠN 3 - BÁC SĨ]
     * ========================================================================
     * Mục đích:
     *   Trả danh sách ca khám cho màn hình Bác sĩ: CHỈ lấy các ca đã đủ thông tin
     *   ở [CHO_KHAM] / [DANG_KHAM] và có hien_thi_ben_bac_si = 1 (bảo đảm 100%
     *   ca [CHUA_DEN], [DA_DEN_THIEU_THONG_TIN] và [DA_HUY_LUOT] không hiển thị
     *   và Bác sĩ không thể click bắt đầu khám được nữa).
     * Biến đầu vào:
     *   - $ket_noi   : Kết nối PDO.
     *   - $ma_bac_si : ID bác sĩ đang xem danh sách ca khám.
     *   - $ngay_kham : Ngày khám (mặc định hôm nay).
     */
    public static function lay_danh_sach_ca_kham_cho_bac_si(
        PDO $ket_noi,
        int $ma_bac_si,
        ?string $ngay_kham = null
    ): array {
        $ngay = ($ngay_kham !== null && trim($ngay_kham) !== '')
            ? trim($ngay_kham)
            : BoKiemTraDuLieu::lay_thoi_diem_hien_tai()->format('Y-m-d');

        $stmt = $ket_noi->prepare(
            "SELECT h.*, b.ho_ten_be, b.ngay_sinh, b.gioi_tinh, b.tien_su_di_ung, b.benh_nen,
                    l.ghi_chu_khach
             FROM luot_tiep_nhan_hang_doi h
             INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = h.ma_benh_nhi
             LEFT JOIN lich_hen l ON l.ma_lich_hen = h.ma_lich_hen
             WHERE h.ma_bac_si = ? AND h.ngay_kham = ?
               AND h.hien_thi_ben_bac_si = 1
               AND h.trang_thai IN ('CHO_KHAM', 'DANG_KHAM')
             ORDER BY h.gio_hen_goc ASC, h.thoi_diem_tiep_nhan ASC"
        );
        $stmt->execute([$ma_bac_si, $ngay]);
        $ds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($ds)) {
            return BoKiemTraDuLieu::tao_ket_qua(true, 'DANH_SACH_RONG', 'Hiện chưa có bệnh nhi nào chờ khám.', []);
        }

        foreach ($ds as $chi_so => &$ca) {
            $ca['stt_dong'] = $chi_so + 1;
            $ca['tuoi_hien_thi'] = BoKiemTraDuLieu::tinh_tuoi_hien_thi((string)$ca['ngay_sinh']);
        }
        unset($ca);

        return BoKiemTraDuLieu::tao_ket_qua(true, 'THANH_CONG', 'Tải danh sách ca khám cho bác sĩ thành công.', $ds);
    }

    /**
     * Hàm nội bộ: Đếm số ca đang [CHO_KHAM] của từng bác sĩ trong ngày
     * để Lễ tân báo thời gian chờ dự kiến cho khách (Luồng LT-2 & LT-4).
     */
    private static function dem_so_ca_cho_cac_bac_si(PDO $ket_noi, string $ngay): array
    {
        $stmt = $ket_noi->prepare(
            "SELECT bs.ma_bac_si, bs.ho_ten, bs.phong_kham, bs.trang_thai_truc,
                    COUNT(h.ma_luot) AS so_ca_dang_cho
             FROM bac_si bs
             LEFT JOIN luot_tiep_nhan_hang_doi h
                    ON h.ma_bac_si = bs.ma_bac_si AND h.ngay_kham = ? AND h.trang_thai = 'CHO_KHAM'
             GROUP BY bs.ma_bac_si, bs.ho_ten, bs.phong_kham, bs.trang_thai_truc
             ORDER BY bs.ma_bac_si ASC"
        );
        $stmt->execute([$ngay]);
        $ds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ds as &$dong) {
            $dong['so_ca_dang_cho'] = (int)$dong['so_ca_dang_cho'];
            $dong['phut_cho_du_kien'] = $dong['so_ca_dang_cho'] * self::PHUT_KHAM_TRUNG_BINH_MOI_CA;
        }
        unset($dong);

        return $ds;
    }
}
