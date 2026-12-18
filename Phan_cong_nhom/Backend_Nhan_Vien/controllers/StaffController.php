<?php
/**
 * ============================================================================
 * FILE CONTROLLER: StaffController.php
 * Vị trí trong dự án: app/controllers/StaffController.php
 * ============================================================================
 * Nhiệm vụ:
 *   Tiếp nhận yêu cầu từ giao diện Nhân viên (GET mở trang / POST gửi biểu mẫu),
 *   kiểm tra đăng nhập, phân quyền, CSRF, rồi gọi sang NhanVienModel xử lý.
 *
 * Cấu trúc dễ nhớ khi bảo vệ:
 *   - Phần 1: Các hàm mở trang giao diện trong app/views/staff/
 *   - Phần 2: Các hàm xử lý biểu mẫu và nút bấm nghiệp vụ (tên tiếng Việt không dấu)
 *   - Phần 3: Các hàm phụ trợ ngắn (kiểm tra quyền, đọc dữ liệu, trả kết quả, thông báo)
 * ============================================================================
 */
class StaffController
{
    /**
     * Hàm khởi tạo: Tự động chạy trước mọi chức năng của Nhân viên.
     *   1. Bắt buộc đã đăng nhập đúng tài khoản nhân sự (chặn Phụ huynh).
     *   2. Kiểm tra mã bảo mật CSRF cho mọi yêu cầu gửi biểu mẫu POST.
     */
    public function __construct()
    {
        $la_ajax = $this->la_yeu_cau_ajax();

        if (!isLoggedIn() || getCurrentRole() == 'customer') {
            if ($la_ajax) {
                apiResponse(false, 'CHUA_DANG_NHAP', 'Vui lòng đăng nhập tài khoản Nhân viên.', [], [], null, 401);
            }
            header('Location: index.php?page=auth&action=dang_nhap');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            require_csrf_for_post($la_ajax);
        }
    }

    /** Mặc định khi vào ?page=staff sẽ mở Trang Tổng quan */
    public function index()
    {
        $this->tong_quan();
    }

    /* =========================================================================
     * PHẦN 1: CÁC HÀM MỞ TRANG GIAO DIỆN (app/views/staff/*.php)
     * ========================================================================= */

    /** [Chức năng 1] Mở Trang Tổng quan vận hành (app/views/staff/dashboard.php) */
    public function tong_quan()
    {
        $this->kiem_tra_quyen('stf_dashboard');
        $nhan_su = ClinicService::getCurrentStaff();
        $ma_nhan_su = isset($nhan_su['id']) ? (int)$nhan_su['id'] : 0;

        $du_lieu = NhanVienModel::lay_du_lieu_tong_quan($ma_nhan_su);
        $chi_so = $du_lieu['chi_so_tong_quan'];
        $thu_ngan = $du_lieu['tong_hop_thu_ngan'];

        renderDashboard('staff', 'dashboard', [
            'tieu_de_trang'       => 'Trang Tổng quan — Nhân viên',
            'pageTitle'           => 'Trang Tổng quan — Nhân viên',
            'thong_bao_tam'       => $this->lay_thong_bao_tam(),
            'stats'               => [
                'waiting'            => $chi_so['so_cho_kham'],
                'in_progress'        => $chi_so['so_dang_kham'],
                'completed_today'    => $chi_so['so_da_kham_hom_nay'],
                'pending_billing'    => $chi_so['so_hoa_don_cho_thu'],
                'pending_dispensing' => $chi_so['so_don_cho_cap_phat'],
            ],
            'statusBreakdown'     => $du_lieu['thong_ke_trang_thai'],
            'todayApptStats'      => $du_lieu['thong_ke_lich_hen_hom_nay'],
            'nextQueue'           => $du_lieu['hang_cho_ke_tiep'],
            'rooms'               => $du_lieu['danh_sach_buong_kham'],
            'urgentBills'         => $du_lieu['hoa_don_can_thu_gap'],
            'pendingCheckinAppts' => $du_lieu['lich_chua_tiep_nhan'],
            'cashierSummary'      => [
                'cash'   => $thu_ngan['tien_mat'],
                'vietqr' => $thu_ngan['chuyen_khoan'],
                'total'  => $thu_ngan['tong_thu'],
            ],
            'lowStockMeds'        => $du_lieu['thuoc_sap_het'],
            'lowSupplies'         => $du_lieu['vat_tu_sap_het'],
            'todayAttendance'     => $du_lieu['cham_cong_hom_nay'],
            'todayRoster'         => $du_lieu['bang_cham_cong_ngay'],
        ]);
    }

    /** [Chức năng 2, 3, 4, 5] Mở Trang Quản lý Lịch khám - Tab Danh sách khám (app/views/staff/reception.php) */
    public function tiep_nhan()
    {
        if (ClinicService::shouldEnforceRbac()
            && !ClinicService::hasPermission('stf_reception')
            && ClinicService::hasPermission('stf_appointments')) {
            $this->lich_hen();
            return;
        }
        $this->kiem_tra_quyen('stf_reception');
        $du_lieu = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();

        renderDashboard('staff', 'reception', [
            'tieu_de_trang'            => 'Quản lý Lịch khám',
            'pageTitle'                => 'Quản lý Lịch khám',
            'thong_bao_tam'            => $this->lay_thong_bao_tam(),
            'consultationActiveTab'    => 'reception',
            'consultationTabCounts'    => $du_lieu['so_luong_tab'],
            'doctors'                  => $du_lieu['danh_sach_bac_si'],
            'rooms'                    => $du_lieu['danh_sach_buong_kham'],
            'specialties'              => $du_lieu['danh_sach_chuyen_khoa'],
            'queueList'                => $du_lieu['danh_sach_hang_cho'],
            'todayAppointments'        => $du_lieu['lich_hen_hom_nay'],
            'todayPendingAppointments' => $du_lieu['lich_hen_chua_den'],
            'noShowAppointments'       => $du_lieu['lich_hen_vang_mat'],
            'unifiedCases'             => $du_lieu['danh_sach_hop_nhat'],
            'sectionCounts'            => $du_lieu['bo_dem_nhom'],
            'recentCheckins'           => array_slice(array_reverse($du_lieu['danh_sach_hang_cho']), 0, 6),
            'medications'              => $du_lieu['danh_sach_thuoc'],
            'lockedDoctorAlerts'       => $du_lieu['canh_bao_bac_si_nghi'],
            'doctorWaitCounts'         => $du_lieu['dem_cho_theo_bac_si'],
            'dynamicVitals'            => $du_lieu['chi_so_sinh_hieu_dong'],
            'settings'                 => $du_lieu['cau_hinh_phong_kham'],
            'shiftsConfig'             => $du_lieu['cau_hinh_ca_kham'],
            'syncTick'                 => $du_lieu['moc_dong_bo'],
        ]);
    }

    /** [Chức năng 3, 4] Mở Trang Thêm ca khám mới & Tạo hồ sơ (app/views/staff/new_visit.php) */
    public function tao_luot_kham()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $du_lieu = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();

        renderDashboard('staff', 'new_visit', [
            'tieu_de_trang'    => 'Thêm ca khám mới & Tạo hồ sơ',
            'pageTitle'        => 'Thêm ca khám mới & Tạo hồ sơ',
            'thong_bao_tam'    => $this->lay_thong_bao_tam(),
            'doctors'          => $du_lieu['danh_sach_bac_si'],
            'rooms'            => $du_lieu['danh_sach_buong_kham'],
            'specialties'      => $du_lieu['danh_sach_chuyen_khoa'],
            'doctorWaitCounts' => $du_lieu['dem_cho_theo_bac_si'],
            'dynamicVitals'    => $du_lieu['chi_so_sinh_hieu_dong'],
            'settings'         => $du_lieu['cau_hinh_phong_kham'],
            'shiftsConfig'     => $du_lieu['cau_hinh_ca_kham'],
            'syncTick'         => $du_lieu['moc_dong_bo'],
        ]);
    }

    /** [Chức năng 5] Giữ tương thích đường dẫn hang_cho -> mở chung trang Quản lý Lịch khám */
    public function hang_cho()
    {
        $this->tiep_nhan();
    }

    /** [Chức năng 6, 7] Mở Trang Quản lý Lịch khám - Tab Lịch hẹn trước (app/views/staff/appointments.php) */
    public function lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments');
        $du_lieu_tn = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();
        $cau_hinh = $du_lieu_tn['cau_hinh_phong_kham'];
        $gioi_han_slot = isset($cau_hinh['max_per_slot']) ? (int)$cau_hinh['max_per_slot'] : 1;
        if ($gioi_han_slot < 1) {
            $gioi_han_slot = 1;
        }

        renderDashboard('staff', 'appointments', [
            'tieu_de_trang'        => 'Quản lý Lịch khám',
            'pageTitle'            => 'Quản lý Lịch khám',
            'thong_bao_tam'        => $this->lay_thong_bao_tam(),
            'consultationActiveTab'=> 'appointments',
            'consultationTabCounts'=> $du_lieu_tn['so_luong_tab'],
            'appointments'         => AppointmentModel::all(),
            'doctors'              => $du_lieu_tn['danh_sach_bac_si'],
            'rooms'                => $du_lieu_tn['danh_sach_buong_kham'],
            'specialties'          => $du_lieu_tn['danh_sach_chuyen_khoa'],
            'shiftsConfig'         => $du_lieu_tn['cau_hinh_ca_kham'],
            'maxPerSlot'           => $gioi_han_slot,
            'selectedDoctorFilter' => isset($_GET['doctor']) ? trim((string)$_GET['doctor']) : '',
            'selectedRoomFilter'   => isset($_GET['room']) ? trim((string)$_GET['room']) : '',
            'lockedDoctorAlerts'   => $du_lieu_tn['canh_bao_bac_si_nghi'],
            'doctorWaitCounts'     => $du_lieu_tn['dem_cho_theo_bac_si'],
            'syncTick'             => $du_lieu_tn['moc_dong_bo'],
        ]);
    }

    /** [Chức năng 8] Mở Trang Phân công buồng khám & Trạng thái bác sĩ (app/views/staff/scheduling.php) */
    public function phan_cong_buong()
    {
        $this->kiem_tra_quyen('stf_dashboard');
        renderDashboard('staff', 'scheduling', [
            'tieu_de_trang' => 'Phân công buồng khám & Bác sĩ',
            'pageTitle'     => 'Phân công buồng khám & Bác sĩ',
            'thong_bao_tam' => $this->lay_thong_bao_tam(),
            'rooms'         => RoomModel::all(),
            'doctors'       => DoctorModel::all(),
        ]);
    }

    /** [Chức năng 9, 11] Mở Trang Quầy thu ngân & Hóa đơn (app/views/staff/billing.php) */
    public function thu_ngan()
    {
        $this->kiem_tra_quyen('stf_cashier');
        renderDashboard('staff', 'billing', [
            'tieu_de_trang'   => 'Quản lý Hóa đơn & Thu ngân',
            'pageTitle'       => 'Quản lý Hóa đơn & Thu ngân',
            'thong_bao_tam'   => $this->lay_thong_bao_tam(),
            'invoices'        => InvoiceModel::all(),
            'pendingInvoices' => InvoiceModel::all(['status' => 'pending']),
            'settings'        => ClinicService::getSettings(),
            'servicesCatalog' => ClinicService::getServices(true),
            'medications'     => MedicationModel::all(),
        ]);
    }

    /** [Chức năng 12] Mở Trang Dịch vụ kỹ thuật & Kho vật tư (app/views/staff/services_supplies.php) */
    public function dich_vu_vat_tu()
    {
        $this->kiem_tra_quyen('stf_services_supplies');
        renderDashboard('staff', 'services_supplies', [
            'tieu_de_trang' => 'Quản lý Dịch vụ & Vật tư',
            'pageTitle'     => 'Quản lý Dịch vụ & Vật tư',
            'thong_bao_tam' => $this->lay_thong_bao_tam(),
            'services'      => ClinicService::getServices(false),
            'supplies'      => ClinicService::getSupplies(false),
            'msg'           => isset($_GET['msg']) ? $_GET['msg'] : null,
        ]);
    }

    /** [Chức năng 13] Mở Trang Quầy dược & Cấp phát thuốc FEFO (app/views/staff/dispensing.php) */
    public function quay_duoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy');
        renderDashboard('staff', 'dispensing', [
            'tieu_de_trang'   => 'Cấp phát thuốc FEFO',
            'pageTitle'       => 'Cấp phát thuốc FEFO',
            'thong_bao_tam'   => $this->lay_thong_bao_tam(),
            'dispensingQueue' => DispensingModel::all(['status' => 'pending']),
            'dispensedOrders' => array_slice(DispensingModel::all(['status' => 'dispensed']), 0, 20),
            'medications'     => MedicationModel::all(),
            'lowStock'        => MedicationModel::lowStockList(),
        ]);
    }

    /* =========================================================================
     * PHẦN 2: CÁC HÀM XỬ LÝ BIỂU MẪU & NÚT BẤM NGHIỆP VỤ
     * ========================================================================= */

    /** [CN 14] Lưu chấm công ca làm việc */
    public function luu_cham_cong()
    {
        $ds_ca = $this->lay_truong('ca_lam', 'shifts', []);
        $ghi_chu = $this->lay_truong('ghi_chu', 'note', '');
        $ket_qua = NhanVienModel::luu_cham_cong($ds_ca, $ghi_chu, ClinicService::getCurrentStaff());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tong_quan');
    }

    /** [CN 14] Xem tiến độ khám theo từng bác sĩ của một lượt khám */
    public function xem_tien_do()
    {
        $this->kiem_tra_quyen('stf_reception');
        $so_thu_tu = $this->lay_truong('so_thu_tu', 'number', '');
        $this->tra_ket_qua(NhanVienModel::xem_tien_do_luot_kham($so_thu_tu));
    }

    /** [CN 2 | Biểu mẫu 1] Tra cứu nhanh hồ sơ bệnh nhi & lịch hẹn */
    public function tra_cuu_ho_so()
    {
        $this->kiem_tra_quyen('stf_reception');
        $tu_khoa = $this->lay_truong('tu_khoa', 'q', '');
        $che_do = $this->lay_truong('che_do', 'mode', 'live');
        $this->tra_ket_qua(NhanVienModel::tra_cuu_ho_so_va_lich_hen($tu_khoa, $che_do));
    }

    /** [CN 2] Xem chi tiết hồ sơ bệnh nhi cố định phục vụ hộp thoại tiếp nhận */
    public function xem_ho_so_benh_nhi()
    {
        $this->kiem_tra_quyen('stf_reception');
        $ma_benh_nhi = $this->lay_truong('ma_benh_nhi', 'id', 0);
        $this->tra_ket_qua(NhanVienModel::xem_ho_so_benh_nhi($ma_benh_nhi));
    }

    /** [CN 3 | Biểu mẫu 2] Tạo mới hoặc cập nhật hồ sơ bệnh nhi & phụ huynh */
    public function luu_ho_so_benh_nhi()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $du_lieu = [
            'ma_benh_nhi'             => $this->lay_truong('ma_benh_nhi', 'patient_id', 0),
            'ma_phieu_hen'            => $this->lay_truong('ma_phieu_hen', 'appointment_db_id', 0),
            'ho_ten_be'               => $this->lay_truong('ho_ten_be', 'child_name', ''),
            'ngay_sinh_be'            => $this->lay_truong('ngay_sinh_be', 'dob', ''),
            'gioi_tinh_be'            => $this->lay_truong('gioi_tinh_be', 'gender', 'Nam'),
            'giay_khai_sinh'          => $this->lay_truong('giay_khai_sinh', 'national_id', ''),
            'ghi_chu_ho_so'           => $this->lay_truong('ghi_chu_ho_so', 'ghi_chu_ho_so', ''),
            'ho_ten_phu_huynh' => $this->lay_truong('ho_ten_phu_huynh', 'parent_name', ''),
            'so_dien_thoai'    => $this->lay_truong('so_dien_thoai', 'phone', ''),
            'email_lien_he'    => $this->lay_truong('email_lien_he', 'email', ''),
            'dia_chi'          => $this->lay_truong('dia_chi', 'address', ''),
            'so_cccd'          => $this->lay_truong('so_cccd', 'parent_cccd', ''),
        ];
        $ket_qua = NhanVienModel::luu_ho_so_benh_nhi($du_lieu);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4] Xác nhận khách đặt lịch đã đến phòng khám */
    public function xac_nhan_khach_den()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $chi_chuan_bi = !empty($_POST['prepare_only']) || !empty($_POST['chi_chuan_bi']);
        $ket_qua = NhanVienModel::xac_nhan_khach_den($ma_lich, $this->lay_ten_nhan_vien(), $chi_chuan_bi);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4] Xử lý khách đặt lịch đi nhầm ngày hẹn */
    public function xu_ly_sai_ngay_hen()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $che_do = $this->lay_truong('che_do', 'mode', '');
        $ly_do = $this->lay_truong('ly_do', 'reason', '');
        $ket_qua = NhanVienModel::xu_ly_sai_ngay_hen($ma_lich, $che_do, $ly_do);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4] Khôi phục lượt đã hủy hoặc khách vắng mặt quay lại tiếp nhận */
    public function khoi_phuc_luot_vang_mat()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $ma_hang_cho = $this->lay_truong('ma_hang_cho', 'queue_id', '');
        $ket_qua = NhanVienModel::khoi_phuc_luot_vang_mat($ma_lich, $ma_hang_cho);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4 | Biểu mẫu 3 & 4] Đo chỉ số đầu vào, chọn bác sĩ và xếp vào hàng chờ khám */
    public function tiep_nhan_va_do_chi_so()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $du_lieu = [
            'ma_benh_nhi'       => $this->lay_truong('ma_benh_nhi', 'patient_id', 0),
            'ma_phieu_hen'      => $this->lay_truong('ma_phieu_hen', 'appointment_db_id', 0),
            'danh_sach_bac_si'  => $this->lay_truong('danh_sach_bac_si', 'doctors', []),
            'bac_si'            => $this->lay_truong('bac_si', 'doctor', ''),
            'can_nang'          => $this->lay_truong('can_nang', 'weight', ''),
            'chieu_cao'         => $this->lay_truong('chieu_cao', 'height', ''),
            'than_nhiet'        => $this->lay_truong('than_nhiet', 'temp', ''),
            'trieu_chung'       => $this->lay_truong('trieu_chung', 'symptoms', ''),
            'ghi_chu_tiep_nhan' => $this->lay_truong('ghi_chu_tiep_nhan', 'notes', ''),
            'chi_so_mo_rong'    => isset($_POST['chi_so_mo_rong']) && is_array($_POST['chi_so_mo_rong']) ? $_POST['chi_so_mo_rong'] : [],
        ];
        $ket_qua = NhanVienModel::do_chi_so_va_xep_hang_cho($du_lieu, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 5] Chuyển trạng thái lượt trong hàng chờ */
    public function doi_trang_thai_hang_cho()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $so_thu_tu = $this->lay_truong('so_thu_tu', 'number', '');
        $thao_tac = $this->lay_truong('thao_tac', 'status', '');
        $ket_qua = NhanVienModel::doi_trang_thai_hang_cho($so_thu_tu, $thao_tac);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 5 | Biểu mẫu 6] Hủy lượt khám trong ngày kèm lý do */
    public function huy_luot_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = $this->lay_truong('so_thu_tu', 'number', '');
        $ly_do = $this->lay_truong('ly_do_huy', 'reason', '');
        $ket_qua = NhanVienModel::huy_luot_kham($so_thu_tu, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 5] Chuyển buồng khám cho lượt đang chờ */
    public function chuyen_buong_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = $this->lay_truong('so_thu_tu', 'number', '');
        $buong_moi = $this->lay_truong('buong_kham', 'room', '');
        $bac_si = $this->lay_truong('bac_si', 'doctor', '');
        $ket_qua = NhanVienModel::chuyen_buong_kham($so_thu_tu, $buong_moi, $bac_si);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 5 | Biểu mẫu 5] Đổi bác sĩ cho lượt khám trong hàng chờ */
    public function doi_bac_si_hang_cho()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = $this->lay_truong('so_thu_tu', 'number', '');
        $ds_bac_si = $this->lay_truong('danh_sach_bac_si', 'doctors', []);
        if (empty($ds_bac_si) && !empty($_POST['bac_si_moi'])) {
            $ds_bac_si = [$_POST['bac_si_moi']];
        }
        $ghi_chu = $this->lay_truong('ghi_chu', 'reason', '');
        $ket_qua = NhanVienModel::doi_bac_si_hang_cho($so_thu_tu, $ds_bac_si, $ghi_chu);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 5] Kiểm tra dữ liệu cập nhật mới (đồng bộ 2 chiều real-time) */
    public function kiem_tra_cap_nhat_moi()
    {
        $this->kiem_tra_quyen('stf_reception');
        $moc_cu = isset($_GET['since']) ? (int)$_GET['since'] : 0;
        $this->tra_ket_qua(NhanVienModel::kiem_tra_cap_nhat_moi($moc_cu));
    }

    /** [CN 6, 7] Lấy khung giờ 3 ca còn trống theo ngày và bác sĩ */
    public function lay_khung_gio()
    {
        $this->kiem_tra_quyen('stf_appointments');
        $ngay_kham = $this->lay_truong('ngay_kham', 'date', date('Y-m-d'));
        $ds_bac_si = $this->lay_truong('danh_sach_bac_si', 'doctors', []);
        $this->tra_ket_qua(NhanVienModel::lay_khung_gio_trong($ngay_kham, $ds_bac_si));
    }

    /** [CN 6 | Biểu mẫu 7] Tạo lịch hẹn khám mới tại quầy */
    public function tao_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_create');
        $ds_bs = $this->lay_truong('danh_sach_bac_si', 'doctor_ids', []);
        if (empty($ds_bs) && !empty($_POST['doctor'])) {
            $ds_bs = [$_POST['doctor']];
        }
        $du_lieu = [
            'ma_benh_nhi'      => $this->lay_truong('ma_benh_nhi', 'patient_id', 0),
            'ho_ten_be'        => $this->lay_truong('ho_ten_be', 'patient', ''),
            'ho_ten_phu_huynh' => $this->lay_truong('ho_ten_phu_huynh', 'parent_name', ''),
            'so_dien_thoai'    => $this->lay_truong('so_dien_thoai', 'phone', ''),
            'ngay_sinh_be'     => $this->lay_truong('ngay_sinh_be', 'dob', ''),
            'gioi_tinh_be'     => $this->lay_truong('gioi_tinh_be', 'gender', 'Nam'),
            'ngay_hen_kham'    => $this->lay_truong('ngay_hen_kham', 'date', ''),
            'khung_gio_hen'    => $this->lay_truong('khung_gio_hen', 'time', ''),
            'danh_sach_bac_si' => $ds_bs,
            'chuyen_khoa'      => $this->lay_truong('chuyen_khoa', 'specialty', ''),
            'ghi_chu'          => $this->lay_truong('ghi_chu', 'notes', ''),
        ];
        $ket_qua = NhanVienModel::tao_lich_hen_tai_quay($du_lieu, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 8] Chỉnh sửa thông tin và đổi ngày giờ lịch hẹn */
    public function sua_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        $du_lieu = [
            'ma_lich_hen'   => $this->lay_truong('ma_lich_hen', 'id', ''),
            'ngay_hen_kham' => $this->lay_truong('ngay_hen_kham', 'date', ''),
            'khung_gio_hen' => $this->lay_truong('khung_gio_hen', 'time', ''),
            'bac_si'        => $this->lay_truong('bac_si', 'doctor', ''),
            'ghi_chu'       => $this->lay_truong('ghi_chu', 'notes', ''),
        ];
        $ket_qua = NhanVienModel::sua_lich_hen($du_lieu, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 9] Khôi phục lịch hẹn đã hủy */
    public function khoi_phuc_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_cancel');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $ngay_moi = $this->lay_truong('ngay_hen_kham', 'date', '');
        $gio_moi = $this->lay_truong('khung_gio_hen', 'time', '');
        $ket_qua = NhanVienModel::khoi_phuc_lich_hen($ma_lich, $ngay_moi, $gio_moi, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 10] Hủy 1 lịch hẹn hoặc hủy hàng loạt kèm lý do */
    public function huy_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_cancel');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $ds_ma_lich = $this->lay_truong('danh_sach_ma_lich_hen', 'ids', []);
        if (empty($ds_ma_lich) && !empty($_POST['selected_ids'])) {
            $ds_ma_lich = $_POST['selected_ids'];
        }
        $ly_do = $this->lay_truong('ly_do_huy', 'reason', '');
        $ket_qua = NhanVienModel::huy_lich_hen($ma_lich, $ds_ma_lich, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 11] Đổi bác sĩ cho 1 lịch hẹn hoặc điều phối hàng loạt khi bác sĩ nghỉ ca */
    public function doi_bac_si_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        if (!empty($_POST['absent_doctor']) || !empty($_POST['absent_doctor_id'])) {
            $ket_qua = NhanVienModel::dieu_phoi_bac_si_nghi_ca($_POST, $this->lay_ten_nhan_vien());
            $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
            return;
        }
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $bac_si_moi = $this->lay_truong('bac_si_moi', 'doctor', '');
        $ly_do = $this->lay_truong('ly_do', 'reason', '');
        $ket_qua = NhanVienModel::doi_bac_si_lich_hen($ma_lich, $bac_si_moi, $ly_do);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 5, 7] Đánh dấu khách vắng mặt */
    public function danh_dau_vang_mat()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $ma_lich = $this->lay_truong('ma_lich_hen', 'id', '');
        $ket_qua = NhanVienModel::danh_dau_vang_mat($ma_lich, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 8] Phân công bác sĩ trực buồng khám */
    public function phan_cong_buong_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $ma_buong = $this->lay_truong('ma_buong_kham', 'room_id', '');
        $ten_bac_si = $this->lay_truong('ten_bac_si', 'doctor_name', '');
        $ket_qua = NhanVienModel::phan_cong_buong_kham($ma_buong, $ten_bac_si);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=phan_cong_buong');
    }

    /** [CN 8] Đổi trạng thái làm việc của bác sĩ */
    public function doi_trang_thai_bac_si()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        $ma_bac_si = $this->lay_truong('ma_bac_si', 'doctor_id', '');
        $trang_thai = $this->lay_truong('trang_thai', 'status', '');
        $ly_do_nghi = $this->lay_truong('ly_do_nghi', 'reason', '');
        $ket_qua = NhanVienModel::doi_trang_thai_bac_si($ma_bac_si, $trang_thai, $ly_do_nghi);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=phan_cong_buong');
    }

    /** [CN 9] Tìm hóa đơn gắn với bệnh nhi khi mở cửa sổ thanh toán từ Danh sách khám */
    public function tim_hoa_don_benh_nhi()
    {
        $this->kiem_tra_quyen('stf_cashier');
        $du_lieu = [
            'ma_hoa_don'    => $this->lay_truong('ma_hoa_don', 'invoice_id', ''),
            'ma_benh_an'    => $this->lay_truong('ma_benh_an', 'emr_id', 0),
            'ho_ten_be'     => $this->lay_truong('ho_ten_be', 'patient', ''),
            'so_dien_thoai' => $this->lay_truong('so_dien_thoai', 'phone', ''),
        ];
        $this->tra_ket_qua(NhanVienModel::tim_hoa_don_benh_nhi($du_lieu));
    }

    /** [CN 9] Chọn các thuốc phụ huynh mua tại quầy để tính lại tổng hóa đơn 3 khoản */
    public function chon_thuoc_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier_pay');
        $ma_hoa_don = $this->lay_truong('ma_hoa_don', 'id', '');
        $ds_thuoc = $this->lay_truong('danh_sach_thuoc', 'medications', []);
        $ket_qua = NhanVienModel::chon_thuoc_mua_tren_hoa_don($ma_hoa_don, $ds_thuoc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 9] Xác nhận thu tiền hóa đơn (tiền mặt hoặc chuyển khoản) */
    public function thu_tien_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier_pay');
        $ma_hoa_don = $this->lay_truong('ma_hoa_don', 'id', '');
        $phuong_thuc = $this->lay_truong('phuong_thuc', 'method', 'chuyen_khoan');
        $ket_qua = NhanVienModel::xac_nhan_thu_tien($ma_hoa_don, $phuong_thuc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 9] Kiểm tra trạng thái hóa đơn cho tự động đối soát VietQR */
    public function trang_thai_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier');
        $ma_hoa_don = $this->lay_truong('ma_hoa_don', 'id', '');
        $this->tra_ket_qua(NhanVienModel::kiem_tra_trang_thai_hoa_don($ma_hoa_don));
    }

    /** [CN 11 | Biểu mẫu 12] Gửi yêu cầu hoàn tiền thuốc cho hóa đơn đã thanh toán (chờ Admin duyệt) */
    public function yeu_cau_hoan_tien_thuoc()
    {
        $this->kiem_tra_quyen('stf_cashier_cancel_refund');
        $ma_hoa_don = $this->lay_truong('ma_hoa_don', 'id', '');
        $so_tien = $this->lay_truong('so_tien_hoan', 'amount', 0);
        $hinh_thuc = $this->lay_truong('hinh_thuc_hoan', 'method', 'tien_mat');
        $ly_do = $this->lay_truong('ly_do_hoan', 'reason', '');

        $ket_qua = NhanVienModel::gui_yeu_cau_hoan_tien_thuoc($ma_hoa_don, $so_tien, $hinh_thuc, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 12 | Biểu mẫu 13] Nhập bổ sung số lượng vật tư y tế vào kho */
    public function nhap_bo_sung_vat_tu()
    {
        $this->kiem_tra_quyen('stf_services_supplies_restock');
        $ma_vat_tu = $this->lay_truong('ma_vat_tu', 'supply_id', 0);
        $so_luong = $this->lay_truong('so_luong_nhap', 'add_qty', 0);
        $ket_qua = NhanVienModel::nhap_bo_sung_vat_tu($ma_vat_tu, $so_luong);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=dich_vu_vat_tu&tab=supplies&msg=supply_restocked');
    }

    /** [CN 13] Xác nhận cấp phát thuốc tại Quầy dược (FEFO) */
    public function cap_phat_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_dispense');
        $ma_don = $this->lay_truong('ma_don_thuoc', 'id', '');
        $ket_qua = NhanVienModel::cap_phat_thuoc_fefo($ma_don);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /** [CN 13] Nhập nhanh thêm số lượng thuốc tại Quầy dược */
    public function nhap_nhanh_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_import');
        $ma_thuoc = $this->lay_truong('ma_thuoc', 'id', '');
        $so_luong = $this->lay_truong('so_luong_nhap', 'qty', 0);
        $ket_qua = NhanVienModel::nhap_nhanh_thuoc($ma_thuoc, $so_luong);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /** [CN 13] Gửi cảnh báo thuốc sắp hết từ Quầy dược lên Quản trị viên */
    public function canh_bao_thieu_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_edit');
        $ma_thuoc = $this->lay_truong('ma_thuoc', 'id', '');
        $ket_qua = NhanVienModel::gui_canh_bao_thieu_thuoc($ma_thuoc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /* =========================================================================
     * PHẦN 3: CÁC HÀM PHỤ TRỢ NGẮN CỦA CONTROLLER
     * ========================================================================= */

    /** Đọc tham số từ POST hoặc GET (ưu tiên tên tiếng Việt, tương thích tên trường của giao diện) */
    private function lay_truong($ten_tieng_viet, $ten_giao_dien = '', $mac_dinh = '')
    {
        if (isset($_POST[$ten_tieng_viet])) {
            return $_POST[$ten_tieng_viet];
        }
        if ($ten_giao_dien != '' && isset($_POST[$ten_giao_dien])) {
            return $_POST[$ten_giao_dien];
        }
        if (isset($_GET[$ten_tieng_viet])) {
            return $_GET[$ten_tieng_viet];
        }
        if ($ten_giao_dien != '' && isset($_GET[$ten_giao_dien])) {
            return $_GET[$ten_giao_dien];
        }
        return $mac_dinh;
    }

    /** Kiểm tra tài khoản hiện tại có quyền RBAC tương ứng hay không */
    private function kiem_tra_quyen($ma_quyen)
    {
        if (ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission($ma_quyen)) {
            if ($this->la_yeu_cau_ajax()) {
                apiResponse(false, 'KHONG_CO_QUYEN', 'Bạn không có quyền thực hiện chức năng này.', [], [], null, 403);
            }
            http_response_code(403);
            renderDashboard('staff', 'forbidden', [
                'contentView'   => 'admin/forbidden',
                'tieu_de_trang' => 'Không có quyền truy cập',
                'ma_quyen'      => $ma_quyen,
            ]);
            exit;
        }
    }

    /** Trả kết quả về giao diện (JSON nếu là AJAX, hoặc chuyển trang kèm thông báo tạm nếu là form HTML) */
    private function tra_ket_qua($ket_qua, $trang_chuyen_huong = '')
    {
        $thanh_cong = !empty($ket_qua['thanh_cong']);
        $thong_bao = isset($ket_qua['thong_bao']) ? $ket_qua['thong_bao'] : '';
        $du_lieu = isset($ket_qua['du_lieu']) ? $ket_qua['du_lieu'] : [];

        if ($trang_chuyen_huong != '' && $_SERVER['REQUEST_METHOD'] == 'POST' && !$this->la_yeu_cau_ajax()) {
            $_SESSION['thong_bao_nhan_vien'] = [
                'thanh_cong' => $thanh_cong,
                'noi_dung'   => $thong_bao,
            ];
            header('Location: ' . $trang_chuyen_huong);
            exit;
        }

        $ma_ket_qua = $thanh_cong ? 'THANH_CONG' : 'LOI_XU_LY';
        $ma_http = $thanh_cong ? 200 : 422;
        apiResponse($thanh_cong, $ma_ket_qua, $thong_bao, $du_lieu, [], null, $ma_http);
    }

    /** Kiểm tra xem yêu cầu có phải gọi bằng AJAX / Fetch hay không */
    private function la_yeu_cau_ajax()
    {
        $xrw = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) : '';
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? strtolower($_SERVER['HTTP_ACCEPT']) : '';
        return ($xrw == 'xmlhttprequest' || strpos($accept, 'application/json') !== false);
    }

    /** Lấy họ tên nhân viên đang đăng nhập */
    private function lay_ten_nhan_vien()
    {
        $nhan_su = ClinicService::getCurrentStaff();
        return !empty($nhan_su['full_name']) ? $nhan_su['full_name'] : 'Nhân viên';
    }

    /** Đọc và xóa thông báo tạm sau khi chuyển trang từ form HTML */
    private function lay_thong_bao_tam()
    {
        if (empty($_SESSION['thong_bao_nhan_vien'])) {
            return null;
        }
        $thong_bao = $_SESSION['thong_bao_nhan_vien'];
        unset($_SESSION['thong_bao_nhan_vien']);
        return $thong_bao;
    }
}
