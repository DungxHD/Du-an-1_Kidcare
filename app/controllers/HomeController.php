<?php
declare(strict_types=1);

/**
 * ============================================================================
 * FILE CONTROLLER 2/3: HomeController.php
 * Đường dẫn: app/controllers/HomeController.php
 * ============================================================================
 * Phục vụ Chức năng 1, 2, 3, 7 | Biểu mẫu 4 (Đặt lịch nhanh khách vãng lai), 12 (Hỏi đáp AI vãng lai).
 * - 100% tên hàm hành động và tên biến đặt theo tiếng Việt không dấu.
 * - Đã xóa hoàn toàn biểu mẫu liên hệ, đánh giá sao và gợi ý đặt lịch 6 bước AI.
 * ============================================================================
 */
class HomeController
{
    public function index(): void
    {
        $this->trang_chu();
    }

    /**
     * [Chức năng 1] Hiển thị Trang chủ phòng khám (đã bỏ mục đánh giá sao).
     * Route: GET index.php?page=home&action=trang_chu
     */
    public function trang_chu(): void
    {
        $cau_hinh = ClinicService::getSettings();
        $phu_huynh = (isLoggedIn() && getCurrentRole() === 'customer') ? KhachHangModel::lay_thong_tin_phu_huynh() : null;

        renderView('home/index', [
            'tieu_de_trang'         => 'KidCare - Phòng Khám Chuyên Khoa Nhi Thông Minh',
            'danh_sach_bac_si'      => DoctorModel::all(),
            'thong_ke'              => ClinicService::getDashboardStats(),
            'danh_sach_dich_vu'     => ClinicService::getServices(true),
            'cau_hinh_phong_kham'   => $cau_hinh,
            'phu_huynh'             => $phu_huynh,
            'cau_hinh_ca_kham'      => WorkflowStore::getShiftConfig($cau_hinh),
            'danh_sach_chuyen_khoa' => ClinicService::getSpecialties(),
        ]);
    }

    /**
     * [Chức năng 1] Trang Giới thiệu phòng khám.
     * Route: GET index.php?page=home&action=gioi_thieu
     */
    public function gioi_thieu(): void
    {
        renderView('home/about', [
            'tieu_de_trang'       => 'Giới thiệu — KidCare',
            'thong_ke'            => ClinicService::getDashboardStats(),
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 1] Trang Dịch vụ & Bảng giá.
     * Route: GET index.php?page=home&action=dich_vu
     */
    public function dich_vu(): void
    {
        renderView('home/services', [
            'tieu_de_trang'       => 'Dịch vụ & Bảng giá — KidCare',
            'danh_sach_dich_vu'   => ClinicService::getServices(true),
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 1] Trang Đội ngũ Bác sĩ.
     * Route: GET index.php?page=home&action=bac_si
     */
    public function bac_si(): void
    {
        renderView('home/doctors', [
            'tieu_de_trang'       => 'Đội ngũ Bác sĩ — KidCare',
            'danh_sach_bac_si'    => DoctorModel::all(),
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 2] Trang Liên hệ — CHỈ hiển thị số tổng đài, giờ làm việc và địa chỉ.
     * Route: GET index.php?page=home&action=lien_he
     */
    public function lien_he(): void
    {
        renderView('home/contact', [
            'tieu_de_trang'       => 'Liên hệ — KidCare',
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 3] API lấy khung giờ trống theo ngày/bác sĩ/chuyên khoa cho biểu mẫu đặt lịch nhanh.
     * Route: GET/POST index.php?page=home&action=lay_khung_gio
     */
    public function lay_khung_gio(): void
    {
        $ngay_kham = trim((string)($_GET['ngay_kham'] ?? $_POST['ngay_kham'] ?? $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d')));
        $bac_si_tho = $_GET['danh_sach_bac_si'] ?? $_POST['danh_sach_bac_si'] ?? $_GET['doctors'] ?? $_POST['doctors'] ?? [];
        if (is_string($bac_si_tho)) {
            $bac_si_tho = array_filter(array_map('trim', explode(',', $bac_si_tho)));
        }
        $chuyen_khoa = trim((string)($_GET['chuyen_khoa'] ?? $_POST['chuyen_khoa'] ?? $_GET['specialty'] ?? $_POST['specialty'] ?? ''));
        $id_loai_tru = (int)($_GET['ma_phieu_loai_tru'] ?? $_POST['ma_phieu_loai_tru'] ?? $_GET['exclude_id'] ?? $_POST['exclude_id'] ?? 0);

        $lich_ca = KhachHangModel::lay_khung_gio_trong($ngay_kham, (array)$bac_si_tho, $chuyen_khoa, $id_loai_tru);
        jsonResponse(['thanh_cong' => true] + $lich_ca);
    }

    /**
     * [Chức năng 3 | Biểu mẫu 4] Đặt lịch khám nhanh cho khách vãng lai tại Trang chủ.
     * Route: POST index.php?page=home&action=dat_lich_nhanh
     */
    public function dat_lich_nhanh(): void
    {
        require_csrf_for_post(true);

        $dia_chi_ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $ket_qua = KhachHangModel::dat_lich_nhanh_khach_vang_lai($_POST, $dia_chi_ip);

        if (!$ket_qua['thanh_cong']) {
            if ($ket_qua['ma_ket_qua'] === 'TRUNG_LICH_BE' && is_array($ket_qua['du_lieu'])) {
                apiResponse(false, 'TRUNG_LICH_BE', $ket_qua['thong_bao'], [
                    'trung_lich'    => true,
                    'conflict'      => true,
                    'lich_hien_tai' => $ket_qua['du_lieu']['lich_hien_tai'] ?? null,
                    'existing'      => $ket_qua['du_lieu']['lich_hien_tai'] ?? null,
                ], [], null, 200);
            }
            $ma_http = match ($ket_qua['ma_ket_qua']) {
                'GIOI_HAN_TAN_SUAT' => 429,
                'TAI_KHOAN_BI_KHOA' => 403,
                default             => 422,
            };
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], $ket_qua['loi_theo_truong'], null, $ma_http);
        }

        apiResponse(true, 'THANH_CONG', $ket_qua['thong_bao'], ['xac_nhan_dat_lich' => $ket_qua['du_lieu']]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 12] Nhắn tin hỏi đáp thông thường với Trợ lý ảo (khách vãng lai).
     * Route: POST index.php?page=home&action=tro_chuyen_tro_ly_ao
     */
    public function tro_chuyen_tro_ly_ao(): void
    {
        require_csrf_for_post(true);

        $noi_dung = (string)($_POST['noi_dung'] ?? $_POST['message'] ?? '');
        $khoa_phien = 'vang_lai_' . session_id();
        $ket_qua = KhachHangModel::xu_ly_tin_nhan_tro_ly_ao($khoa_phien, $noi_dung, false);

        if (!$ket_qua['thanh_cong']) {
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, 400);
        }

        apiResponse(true, 'THANH_CONG', 'Đã phản hồi.', [
            'cau_tra_loi' => (string)($ket_qua['du_lieu']['cau_tra_loi'] ?? ''),
        ]);
    }

    /**
     * [Chức năng 7] Xóa lịch sử trò chuyện Trợ lý ảo của khách vãng lai.
     * Route: POST index.php?page=home&action=xoa_lich_su_tro_ly_ao
     */
    public function xoa_lich_su_tro_ly_ao(): void
    {
        require_csrf_for_post(true);
        KhachHangModel::xoa_lich_su_tro_ly_ao('vang_lai_' . session_id());
        apiResponse(true, 'THANH_CONG', 'Đã xóa lịch sử trò chuyện.');
    }
}
