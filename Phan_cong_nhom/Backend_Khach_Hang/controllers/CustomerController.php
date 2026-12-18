<?php
declare(strict_types=1);

/**
 * ============================================================================
 * FILE CONTROLLER 3/3: CustomerController.php
 * Vị trí áp dụng vào dự án: app/controllers/CustomerController.php
 * ============================================================================
 * Phục vụ Chức năng 7, 8, 9, 10, 11, 12, 13 | Biểu mẫu 5, 6, 7, 8, 9, 10, 11, 12.
 * - 100% tên hàm hành động và tên biến đặt theo tiếng Việt không dấu.
 * - Đã xóa sạch toàn bộ: thêm/sửa/xóa bé, thêm mũi tiêm, tự xác nhận thanh toán,
 *   đặt lịch 6 bước AI, đánh giá sao và gửi khiếu nại theo Đặc tả.
 * ============================================================================
 */
class CustomerController
{
    /** Danh sách các hành động trả về JSON (AJAX) để kiểm soát mã lỗi 401/403 */
    private const CAC_HANH_DONG_JSON = [
        'lay_khung_gio',
        'gui_dat_lich',
        'doi_lich_hen',
        'huy_lich_hen',
        'bo_sung_ghi_chu',
        'cap_nhat_tai_khoan',
        'doi_mat_khau',
        'danh_dau_da_doc_thong_bao',
        'danh_dau_da_doc_tat_ca_thong_bao',
        'gui_tin_nhan_tro_ly_ao',
        'xoa_lich_su_tro_ly_ao',
        'dong_bo_trang_thai',
    ];

    /**
     * Hàm khởi tạo: Kiểm tra bắt buộc đăng nhập đúng vai trò Phụ huynh và xác thực CSRF cho POST.
     */
    public function __construct()
    {
        $hanh_dong = str_replace('-', '_', (string)($_GET['action'] ?? 'index'));
        $la_json = in_array($hanh_dong, self::CAC_HANH_DONG_JSON, true)
            || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        if (!isLoggedIn() || getCurrentRole() !== 'customer' || getActiveCustomerPhone() === '') {
            if ($la_json) {
                apiResponse(false, 'CHUA_DANG_NHAP', 'Vui lòng đăng nhập tài khoản Phụ huynh để thực hiện thao tác này.', [], [], null, 401);
            }
            header('Location: index.php?page=auth&action=dang_nhap&ma_loi=yeu_cau_dang_nhap');
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            require_csrf_for_post($la_json);
        }
    }

    /** Điểm vào mặc định của Router index.php */
    public function index(): void
    {
        $this->tai_khoan();
    }

    /**
     * [Chức năng 8, 9, 10, 11, 12 | Biểu mẫu 9] Màn hình Cổng Phụ Huynh tổng hợp.
     * - Bắt tham số lọc danh sách lịch hẹn trực tiếp qua GET (?be_id=...&trang_thai=...).
     * - Gộp Lịch sử khám & Hóa đơn thành 1 nguồn dữ liệu duy nhất kèm mã VietQR.
     * Route: GET index.php?page=customer&action=tai_khoan
     */
    public function tai_khoan(): void
    {
        $so_dien_thoai = $this->lay_sdt_hien_tai();
        $phu_huynh = KhachHangModel::lay_thong_tin_phu_huynh();
        $ma_phu_huynh = (int)$phu_huynh['ma_nguoi_dung'];

        // Biểu mẫu 9: Lọc danh sách lịch hẹn theo bé & trạng thái ngay trên Backend
        $bo_loc_lich_hen = [
            'be_id'      => $_GET['be_id'] ?? $_GET['child_id'] ?? 0,
            'trang_thai' => $_GET['trang_thai'] ?? $_GET['status'] ?? '',
        ];
        $danh_sach_lich_hen = KhachHangModel::lay_danh_sach_lich_hen($so_dien_thoai, $bo_loc_lich_hen);
        $lich_hen_sap_toi = array_values(array_filter(
            $danh_sach_lich_hen,
            static fn(array $lich): bool => ($lich['trang_thai'] ?? '') === 'da_dat_lich'
        ));

        // Màn hình gộp Lịch sử khám & Hóa đơn (kèm mã VietQR cho hóa đơn CHO_THANH_TOAN)
        $du_lieu_lich_su = KhachHangModel::lay_lich_su_kham_va_hoa_don($so_dien_thoai, $ma_phu_huynh);
        $lich_su_kham_va_hoa_don = $du_lieu_lich_su['danh_sach'];

        $tat_ca_lich_goc = AppointmentModel::byPhone($so_dien_thoai);
        $lich_tai_kham = ClinicService::getCustomerFollowUpSchedules($so_dien_thoai, null, $tat_ca_lich_goc);

        $bac_si_gan_nhat_theo_be = [];
        foreach ($lich_su_kham_va_hoa_don as $ho_so) {
            $ten_be = (string)($ho_so['ho_ten_be'] ?? '');
            if ($ten_be !== '' && !empty($ho_so['ten_bac_si'])) {
                $bac_si_gan_nhat_theo_be[$ten_be] = (string)$ho_so['ten_bac_si'];
            }
        }

        renderView('customer/account', [
            'tieu_de_trang'           => 'Cổng Phụ Huynh — KidCare',
            'phu_huynh'               => $phu_huynh,
            'danh_sach_be'            => KhachHangModel::lay_danh_sach_be_da_kham_xong($so_dien_thoai, $ma_phu_huynh),
            'danh_sach_lich_hen'      => $danh_sach_lich_hen,
            'lich_hen_sap_toi'        => $lich_hen_sap_toi,
            'bo_loc_lich_hen'         => $bo_loc_lich_hen,
            'lich_tai_kham'           => $lich_tai_kham,
            'lich_su_kham_va_hoa_don' => $lich_su_kham_va_hoa_don,
            'bac_si_gan_nhat_theo_be' => $bac_si_gan_nhat_theo_be,
            'tong_da_chi_tieu'        => $du_lieu_lich_su['tong_da_chi_tieu'],
            'tong_cho_thanh_toan'     => $du_lieu_lich_su['tong_cho_thanh_toan'],
            'co_lich_su_kham'         => WorkflowStore::hasVisitHistory($so_dien_thoai, $ma_phu_huynh),
            'danh_sach_chuyen_khoa'   => ClinicService::getSpecialties(),
            'cau_hinh_ca_kham'        => WorkflowStore::getShiftConfig(),
            'moc_dong_bo'             => WorkflowStore::getSyncTick(),
            'danh_sach_bac_si'        => DoctorModel::all(),
            'lich_su_tro_ly_ao'       => ClinicService::getAiChatHistory($this->lay_khoa_phien_ai()),
            'cau_hinh_phong_kham'     => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 8] Trang đặt lịch khám trực tuyến cho phụ huynh đã đăng nhập.
     * Route: GET index.php?page=customer&action=dat_lich
     */
    public function dat_lich(): void
    {
        $so_dien_thoai = $this->lay_sdt_hien_tai();
        $phu_huynh = KhachHangModel::lay_thong_tin_phu_huynh();
        $ma_phu_huynh = (int)$phu_huynh['ma_nguoi_dung'];

        $du_lieu_lich_su = KhachHangModel::lay_lich_su_kham_va_hoa_don($so_dien_thoai, $ma_phu_huynh);
        $tat_ca_lich_goc = AppointmentModel::byPhone($so_dien_thoai);
        $lich_hen_sap_toi = array_values(array_filter(
            KhachHangModel::lay_danh_sach_lich_hen($so_dien_thoai),
            static fn(array $lich): bool => ($lich['trang_thai'] ?? '') === 'da_dat_lich'
        ));

        renderView('customer/booking', [
            'tieu_de_trang'           => 'Đặt lịch khám trực tuyến',
            'phu_huynh'               => $phu_huynh,
            'danh_sach_be'            => KhachHangModel::lay_danh_sach_be_da_kham_xong($so_dien_thoai, $ma_phu_huynh),
            'lich_hen_sap_toi'        => $lich_hen_sap_toi,
            'danh_sach_bac_si'        => DoctorModel::all(),
            'danh_sach_chuyen_khoa'   => ClinicService::getSpecialties(),
            'danh_sach_dich_vu'       => ClinicService::getServices(true),
            'cau_hinh_phong_kham'     => ClinicService::getSettings(),
            'cau_hinh_ca_kham'        => WorkflowStore::getShiftConfig(),
            'co_lich_su_kham'         => WorkflowStore::hasVisitHistory($so_dien_thoai, $ma_phu_huynh),
            'lich_su_kham_va_hoa_don' => $du_lieu_lich_su['danh_sach'],
            'lich_tai_kham'           => ClinicService::getCustomerFollowUpSchedules($so_dien_thoai, null, $tat_ca_lich_goc),
        ]);
    }

    /**
     * [Chức năng 8, 9] API lấy danh sách khung giờ 3 ca trống.
     * Route: GET/POST index.php?page=customer&action=lay_khung_gio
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

        $lich_ca = KhachHangModel::lay_khung_gio_trong(
            $ngay_kham,
            (array)$bac_si_tho,
            $chuyen_khoa,
            $id_loai_tru,
            $this->lay_sdt_hien_tai()
        );
        jsonResponse(['thanh_cong' => true] + $lich_ca);
    }

    /**
     * [Chức năng 8 | Biểu mẫu 5] Tiếp nhận đặt lịch khám cho phụ huynh (chọn bé cũ hoặc nhập bé mới).
     * Route: POST index.php?page=customer&action=gui_dat_lich
     */
    public function gui_dat_lich(): void
    {
        $ket_qua = KhachHangModel::dat_lich_kham_phu_huynh($this->lay_sdt_hien_tai(), $_POST);
        if (!$ket_qua['thanh_cong']) {
            if ($ket_qua['ma_ket_qua'] === 'TRUNG_LICH_BE') {
                apiResponse(false, 'TRUNG_LICH_BE', $ket_qua['thong_bao'], (array)$ket_qua['du_lieu'], [], null, 200);
            }
            $ma_http = ($ket_qua['ma_ket_qua'] === 'TAI_KHOAN_BI_KHOA') ? 403 : 400;
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], $ket_qua['loi_theo_truong'], null, $ma_http);
        }

        apiResponse(true, 'THANH_CONG', $ket_qua['thong_bao'], (array)$ket_qua['du_lieu']);
    }

    /**
     * [Chức năng 9 | Biểu mẫu 6] Đổi ngày giờ lịch hẹn.
     * Route: POST index.php?page=customer&action=doi_lich_hen
     */
    public function doi_lich_hen(): void
    {
        $ket_qua = KhachHangModel::doi_lich_hen($this->lay_sdt_hien_tai(), $_POST);
        if (!$ket_qua['thanh_cong']) {
            $ma_http = ($ket_qua['ma_ket_qua'] === 'KHONG_TIM_THAY') ? 404 : 400;
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, $ma_http);
        }

        apiResponse(true, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], ['lich_hen' => $ket_qua['du_lieu']]);
    }

    /**
     * [Chức năng 9 | Biểu mẫu 7] Hủy lịch hẹn (bắt buộc nhập lý do hủy, trước giờ khám >= 60 phút).
     * Route: POST index.php?page=customer&action=huy_lich_hen
     */
    public function huy_lich_hen(): void
    {
        $ket_qua = KhachHangModel::huy_lich_hen($this->lay_sdt_hien_tai(), $_POST);
        if (!$ket_qua['thanh_cong']) {
            $ma_http = match ($ket_qua['ma_ket_qua']) {
                'KHONG_TIM_THAY'  => 404,
                'THIEU_LY_DO_HUY' => 422,
                default           => 400,
            };
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], $ket_qua['loi_theo_truong'], null, $ma_http);
        }

        apiResponse(true, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], ['lich_hen' => $ket_qua['du_lieu']]);
    }

    /**
     * [Chức năng 9 | Biểu mẫu 8] Bổ sung ghi chú gửi bác sĩ và lễ tân.
     * Route: POST index.php?page=customer&action=bo_sung_ghi_chu
     */
    public function bo_sung_ghi_chu(): void
    {
        $ket_qua = KhachHangModel::bo_sung_ghi_chu_lich_hen($this->lay_sdt_hien_tai(), $_POST);
        if (!$ket_qua['thanh_cong']) {
            $ma_http = match ($ket_qua['ma_ket_qua']) {
                'KHONG_TIM_THAY' => 404,
                'THIEU_GHI_CHU'  => 422,
                default          => 400,
            };
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, $ma_http);
        }

        apiResponse(true, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], (array)$ket_qua['du_lieu']);
    }

    /**
     * [Chức năng 10] Trang Hồ sơ bệnh nhi CHỈ XEM (chỉ hiện bé đã khám xong HOAN_TAT).
     * Route: GET index.php?page=customer&action=ho_so_benh_nhi
     */
    public function ho_so_benh_nhi(): void
    {
        $phu_huynh = KhachHangModel::lay_thong_tin_phu_huynh();
        renderView('customer/children', [
            'tieu_de_trang' => 'Hồ sơ Bệnh nhi (Chỉ xem)',
            'phu_huynh'     => $phu_huynh,
            'danh_sach_be'  => KhachHangModel::lay_danh_sach_be_da_kham_xong($this->lay_sdt_hien_tai(), (int)$phu_huynh['ma_nguoi_dung']),
        ]);
    }

    /**
     * [Chức năng 11] Điều hướng tới tab gộp Lịch sử khám & Hóa đơn.
     * Route: GET index.php?page=customer&action=lich_su_kham_va_hoa_don
     */
    public function lich_su_kham_va_hoa_don(): void
    {
        header('Location: index.php?page=customer&action=tai_khoan&tab=lich_su_hoa_don');
        exit;
    }

    /**
     * [Chức năng 1] Xem danh sách Bác sĩ trong Cổng khách hàng.
     * Route: GET index.php?page=customer&action=danh_sach_bac_si
     */
    public function danh_sach_bac_si(): void
    {
        renderView('customer/home-doctors', [
            'tieu_de_trang'    => 'Đội ngũ Bác sĩ KidCare',
            'phu_huynh'        => KhachHangModel::lay_thong_tin_phu_huynh(),
            'danh_sach_bac_si' => DoctorModel::all(),
        ]);
    }

    /**
     * [Chức năng 12] Trang danh sách Thông báo & Nhắc hẹn của phụ huynh.
     * Route: GET index.php?page=customer&action=thong_bao
     */
    public function thong_bao(): void
    {
        renderView('customer/home-notifications', [
            'tieu_de_trang'       => 'Thông báo & Nhắc hẹn',
            'phu_huynh'           => KhachHangModel::lay_thong_tin_phu_huynh(),
            'danh_sach_thong_bao' => KhachHangModel::lay_danh_sach_thong_bao($this->lay_sdt_hien_tai(), getActiveCustomerId()),
        ]);
    }

    /**
     * [Chức năng 12] Đánh dấu đã đọc 1 thông báo.
     * Route: POST index.php?page=customer&action=danh_dau_da_doc_thong_bao
     */
    public function danh_dau_da_doc_thong_bao(): void
    {
        $ma_thong_bao = (int)($_POST['ma_thong_bao'] ?? $_POST['id'] ?? 0);
        $ket_qua = KhachHangModel::danh_dau_da_doc_thong_bao($this->lay_sdt_hien_tai(), getActiveCustomerId(), $ma_thong_bao);
        if (!$ket_qua['thanh_cong']) {
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, 404);
        }
        apiResponse(true, 'THANH_CONG', $ket_qua['thong_bao']);
    }

    /**
     * [Chức năng 12] Đánh dấu đã đọc toàn bộ thông báo của phụ huynh.
     * Route: POST index.php?page=customer&action=danh_dau_da_doc_tat_ca_thong_bao
     */
    public function danh_dau_da_doc_tat_ca_thong_bao(): void
    {
        $ket_qua = KhachHangModel::danh_dau_da_doc_thong_bao($this->lay_sdt_hien_tai(), getActiveCustomerId(), 0);
        apiResponse(true, 'THANH_CONG', $ket_qua['thong_bao']);
    }

    /**
     * [Chức năng 12 | Biểu mẫu 10] Cập nhật thông tin cá nhân phụ huynh (7 trường).
     * Route: POST index.php?page=customer&action=cap_nhat_tai_khoan
     */
    public function cap_nhat_tai_khoan(): void
    {
        $ket_qua = KhachHangModel::cap_nhat_thong_tin_phu_huynh($_POST);
        if (!$ket_qua['thanh_cong']) {
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, 400);
        }
        apiResponse(true, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], ['ho_so_phu_huynh' => $ket_qua['du_lieu']]);
    }

    /**
     * [Chức năng 13 | Biểu mẫu 11] Đổi mật khẩu khi đang đăng nhập.
     * Route: POST index.php?page=customer&action=doi_mat_khau
     */
    public function doi_mat_khau(): void
    {
        $phu_huynh = KhachHangModel::lay_thong_tin_phu_huynh();
        $ket_qua = KhachHangModel::doi_mat_khau((int)$phu_huynh['ma_nguoi_dung'], $_POST);
        if (!$ket_qua['thanh_cong']) {
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, 400);
        }
        apiResponse(true, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao']);
    }

    /**
     * [Chức năng 7] Trang Trợ lý ảo chỉ hỏi đáp thông thường (bỏ hoàn toàn đặt lịch 6 bước).
     * Route: GET index.php?page=customer&action=tro_ly_ao
     */
    public function tro_ly_ao(): void
    {
        $lich_su_chat = ClinicService::getAiChatHistory($this->lay_khoa_phien_ai());
        renderView('customer/ai-assistant', [
            'tieu_de_trang'     => 'Trợ lý Nhi khoa KidBot AI',
            'phu_huynh'         => KhachHangModel::lay_thong_tin_phu_huynh(),
            'danh_sach_be'      => KhachHangModel::lay_danh_sach_be_da_kham_xong($this->lay_sdt_hien_tai(), getActiveCustomerId()),
            'lich_su_tro_ly_ao' => $lich_su_chat,
            'cau_hinh_ca_kham'  => WorkflowStore::getShiftConfig(),
        ]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 12] Nhắn tin hỏi đáp với Trợ lý ảo.
     * Route: POST index.php?page=customer&action=gui_tin_nhan_tro_ly_ao
     */
    public function gui_tin_nhan_tro_ly_ao(): void
    {
        $noi_dung = (string)($_POST['noi_dung'] ?? $_POST['message'] ?? '');
        $ket_qua = KhachHangModel::xu_ly_tin_nhan_tro_ly_ao($this->lay_khoa_phien_ai(), $noi_dung, true);
        if (!$ket_qua['thanh_cong']) {
            apiResponse(false, $ket_qua['ma_ket_qua'], $ket_qua['thong_bao'], [], [], null, 400);
        }
        apiResponse(true, 'THANH_CONG', 'Đã phản hồi.', (array)$ket_qua['du_lieu']);
    }

    /**
     * [Chức năng 7] Xóa lịch sử trò chuyện Trợ lý ảo.
     * Route: POST index.php?page=customer&action=xoa_lich_su_tro_ly_ao
     */
    public function xoa_lich_su_tro_ly_ao(): void
    {
        KhachHangModel::xoa_lich_su_tro_ly_ao($this->lay_khoa_phien_ai());
        apiResponse(true, 'THANH_CONG', 'Đã xóa lịch sử trò chuyện.');
    }

    /**
     * Đồng bộ trạng thái realtime (lịch hẹn, hồ sơ bé đã khám xong, hồ sơ phụ huynh).
     * Route: GET index.php?page=customer&action=dong_bo_trang_thai
     */
    public function dong_bo_trang_thai(): void
    {
        $moc_cu = (int)($_GET['moc_cu'] ?? $_GET['since'] ?? 0);
        WorkflowStore::sweepNoShowAppointments();
        $trang_thai = WorkflowStore::getSyncState();

        if ($moc_cu > 0 && $moc_cu === (int)$trang_thai['tick']) {
            jsonResponse(['thanh_cong' => true, 'co_thay_doi' => false, 'moc_dong_bo' => $trang_thai['tick']]);
        }

        $so_dien_thoai = $this->lay_sdt_hien_tai();
        jsonResponse([
            'thanh_cong'         => true,
            'co_thay_doi'        => true,
            'moc_dong_bo'        => $trang_thai['tick'],
            'thoi_diem_cap_nhat' => $trang_thai['updated_at'],
            'danh_sach_lich_hen' => KhachHangModel::lay_danh_sach_lich_hen($so_dien_thoai),
            'danh_sach_be'       => KhachHangModel::lay_danh_sach_be_da_kham_xong($so_dien_thoai, getActiveCustomerId()),
            'phu_huynh'          => KhachHangModel::lay_thong_tin_phu_huynh(),
        ]);
    }

    private function lay_sdt_hien_tai(): string
    {
        return getActiveCustomerPhone();
    }

    private function lay_khoa_phien_ai(): string
    {
        return 'khach_' . $this->lay_sdt_hien_tai();
    }
}
