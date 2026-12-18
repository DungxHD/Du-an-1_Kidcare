<?php
/**
 * ============================================================================
 * FILE CONTROLLER: StaffController.php
 * Vị trí sẽ chép vào dự án: app/controllers/StaffController.php
 * ============================================================================
 * Nhiệm vụ:
 *   Tiếp nhận yêu cầu từ giao diện Nhân viên (GET mở trang / POST gửi biểu mẫu),
 *   kiểm tra đăng nhập, phân quyền, CSRF, rồi gọi sang NhanVienModel xử lý.
 *
 * Cấu trúc dễ nhớ khi bảo vệ:
 *   - Phần 1: 9 hàm mở 9 trang giao diện trong app/views/staff/
 *   - Phần 2: 27 hàm xử lý 13 biểu mẫu và nút bấm nghiệp vụ (mỗi hàm 6-10 dòng)
 *   - Phần 3: 5 hàm phụ trợ ngắn (kiểm tra quyền, trả kết quả, kiểm tra AJAX, tên NV, thông báo)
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
     * PHẦN 1: 9 HÀM MỞ 9 TRANG GIAO DIỆN (app/views/staff/*.php)
     * ========================================================================= */

    /** [Chức năng 1] Mở Trang Tổng quan vận hành (app/views/staff/dashboard.php) */
    public function tong_quan()
    {
        $this->kiem_tra_quyen('stf_dashboard');
        $nhan_su = ClinicService::getCurrentStaff();
        $ma_nhan_su = isset($nhan_su['id']) ? (int)$nhan_su['id'] : 0;

        $du_lieu = NhanVienModel::lay_du_lieu_tong_quan($ma_nhan_su);
        $du_lieu['tieu_de_trang'] = 'Trang Tổng quan — Nhân viên';
        $du_lieu['thong_bao_tam'] = $this->lay_thong_bao_tam();

        renderDashboard('staff', 'dashboard', $du_lieu);
    }

    /** [Chức năng 2, 3, 4, 5] Mở Trang Tiếp nhận khách khám (app/views/staff/reception.php) */
    public function tiep_nhan()
    {
        $this->kiem_tra_quyen('stf_reception');
        $du_lieu = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();
        $du_lieu['tieu_de_trang'] = 'Tiếp nhận bệnh nhi';
        $du_lieu['thong_bao_tam'] = $this->lay_thong_bao_tam();

        renderDashboard('staff', 'reception', $du_lieu);
    }

    /** [Chức năng 3, 4] Mở Trang Tạo hồ sơ & Lượt khám trực tiếp (app/views/staff/new_visit.php) */
    public function tao_luot_kham()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $du_lieu = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();
        $du_lieu['tieu_de_trang'] = 'Tạo hồ sơ & Lượt khám mới';
        $du_lieu['thong_bao_tam'] = $this->lay_thong_bao_tam();

        renderDashboard('staff', 'new_visit', $du_lieu);
    }

    /** [Chức năng 5] Mở Trang Hàng chờ khám trong ngày (app/views/staff/queue.php) */
    public function hang_cho()
    {
        $this->kiem_tra_quyen('stf_reception');
        $du_lieu = NhanVienModel::lay_du_lieu_tiep_nhan_va_hang_cho();
        $du_lieu['tieu_de_trang'] = 'Điều phối hàng chờ khám';
        $du_lieu['thong_bao_tam'] = $this->lay_thong_bao_tam();

        renderDashboard('staff', 'queue', $du_lieu);
    }

    /** [Chức năng 6, 7] Mở Trang Quản lý toàn bộ lịch hẹn (app/views/staff/appointments.php) */
    public function lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments');
        $tu_khoa = isset($_GET['tu_khoa']) ? $_GET['tu_khoa'] : '';
        $trang_thai = isset($_GET['trang_thai']) ? $_GET['trang_thai'] : '';
        $cau_hinh = ClinicService::getSettings();

        renderDashboard('staff', 'appointments', [
            'tieu_de_trang'         => 'Quản lý lịch hẹn trước',
            'thong_bao_tam'         => $this->lay_thong_bao_tam(),
            'danh_sach_lich_hen'    => NhanVienModel::lay_danh_sach_lich_hen($tu_khoa, $trang_thai),
            'danh_sach_bac_si'      => DoctorModel::all(),
            'danh_sach_buong_kham'  => RoomModel::all(),
            'danh_sach_chuyen_khoa' => ClinicService::getSpecialties(),
            'cau_hinh_ca_kham'      => WorkflowStore::getShiftConfig($cau_hinh),
            'tu_khoa'               => $tu_khoa,
            'trang_thai'            => $trang_thai,
        ]);
    }

    /** [Chức năng 8] Mở Trang Phân công buồng khám & Bác sĩ (app/views/staff/scheduling.php) */
    public function phan_cong_buong()
    {
        $this->kiem_tra_quyen('stf_dashboard');
        renderDashboard('staff', 'scheduling', [
            'tieu_de_trang'        => 'Phân công buồng khám & Trạng thái bác sĩ',
            'thong_bao_tam'        => $this->lay_thong_bao_tam(),
            'danh_sach_buong_kham' => RoomModel::all(),
            'danh_sach_bac_si'     => DoctorModel::all(),
        ]);
    }

    /** [Chức năng 9, 11] Mở Trang Quầy thu ngân & Hóa đơn (app/views/staff/billing.php) */
    public function thu_ngan()
    {
        $this->kiem_tra_quyen('stf_cashier');
        renderDashboard('staff', 'billing', [
            'tieu_de_trang'       => 'Quầy thu ngân & Hóa đơn viện phí',
            'thong_bao_tam'       => $this->lay_thong_bao_tam(),
            'danh_sach_hoa_don'   => InvoiceModel::all(),
            'hoa_don_cho_thu'     => InvoiceModel::all(['status' => 'pending']),
            'danh_sach_thuoc'     => MedicationModel::all(),
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /** [Chức năng 12] Mở Trang Dịch vụ kỹ thuật & Kho vật tư (app/views/staff/services_supplies.php) */
    public function dich_vu_vat_tu()
    {
        $this->kiem_tra_quyen('stf_services_supplies');
        $tu_khoa = isset($_GET['tu_khoa']) ? $_GET['tu_khoa'] : '';
        $chi_sap_het = !empty($_GET['chi_sap_het']);

        $du_lieu = NhanVienModel::lay_dich_vu_va_vat_tu($tu_khoa, $chi_sap_het);
        $du_lieu['tieu_de_trang'] = 'Dịch vụ kỹ thuật & Kho vật tư y tế';
        $du_lieu['thong_bao_tam'] = $this->lay_thong_bao_tam();

        renderDashboard('staff', 'services_supplies', $du_lieu);
    }

    /** [Chức năng 13] Mở Trang Quầy dược & Cấp phát thuốc FEFO (app/views/staff/dispensing.php) */
    public function quay_duoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy');
        renderDashboard('staff', 'dispensing', [
            'tieu_de_trang'    => 'Quầy dược & Cấp phát thuốc (FEFO)',
            'thong_bao_tam'    => $this->lay_thong_bao_tam(),
            'don_cho_cap_phat' => DispensingModel::all(['status' => 'pending']),
            'don_da_cap_phat'  => array_slice(DispensingModel::all(['status' => 'dispensed']), 0, 20),
            'danh_sach_thuoc'  => MedicationModel::all(),
            'thuoc_sap_het'    => MedicationModel::lowStockList(),
        ]);
    }

    /* =========================================================================
     * PHẦN 2: 27 HÀM XỬ LÝ 13 BIỂU MẪU & CÁC NÚT BẤM NGHIỆP VỤ
     * ========================================================================= */

    /** [CN 14] Lưu chấm công ca làm việc */
    public function luu_cham_cong()
    {
        $ds_ca = isset($_POST['ca_lam']) ? $_POST['ca_lam'] : [];
        $ghi_chu = isset($_POST['ghi_chu']) ? $_POST['ghi_chu'] : '';
        $ket_qua = NhanVienModel::luu_cham_cong($ds_ca, $ghi_chu, ClinicService::getCurrentStaff());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tong_quan');
    }

    /** [CN 14] Xem tiến độ khám theo từng bác sĩ của một lượt khám */
    public function xem_tien_do()
    {
        $this->kiem_tra_quyen('stf_reception');
        $so_thu_tu = isset($_GET['so_thu_tu']) ? $_GET['so_thu_tu'] : '';
        $this->tra_ket_qua(NhanVienModel::xem_tien_do_luot_kham($so_thu_tu));
    }

    /** [CN 2 | Biểu mẫu 1] Tra cứu nhanh hồ sơ bệnh nhi & lịch hẹn */
    public function tra_cuu_ho_so()
    {
        $this->kiem_tra_quyen('stf_reception');
        $tu_khoa = isset($_POST['tu_khoa']) ? $_POST['tu_khoa'] : (isset($_GET['tu_khoa']) ? $_GET['tu_khoa'] : '');
        $this->tra_ket_qua(NhanVienModel::tra_cuu_ho_so_va_lich_hen($tu_khoa));
    }

    /** [CN 3 | Biểu mẫu 2] Tạo mới hoặc cập nhật hồ sơ bệnh nhi & phụ huynh */
    public function luu_ho_so_benh_nhi()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ket_qua = NhanVienModel::luu_ho_so_benh_nhi($_POST);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4] Xác nhận khách đặt lịch đã đến phòng khám */
    public function xac_nhan_khach_den()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ma_lich = isset($_POST['ma_lich_hen']) ? $_POST['ma_lich_hen'] : '';
        $ket_qua = NhanVienModel::xac_nhan_khach_den($ma_lich, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 4 | Biểu mẫu 3 & 4] Đo chỉ số đầu vào, chọn bác sĩ và xếp vào hàng chờ khám */
    public function tiep_nhan_va_do_chi_so()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $ket_qua = NhanVienModel::do_chi_so_va_xep_hang_cho($_POST, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=hang_cho');
    }

    /** [CN 5] Chuyển trạng thái lượt trong hàng chờ (xac_nhan / goi_vao_phong / bat_dau_kham / hoan_tat) */
    public function doi_trang_thai_hang_cho()
    {
        $this->kiem_tra_quyen('stf_reception_checkin');
        $so_thu_tu = isset($_POST['so_thu_tu']) ? $_POST['so_thu_tu'] : '';
        $thao_tac = isset($_POST['thao_tac']) ? $_POST['thao_tac'] : '';
        $ket_qua = NhanVienModel::doi_trang_thai_hang_cho($so_thu_tu, $thao_tac);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=hang_cho');
    }

    /** [CN 5 | Biểu mẫu 6] Hủy lượt khám trong ngày kèm lý do */
    public function huy_luot_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = isset($_POST['so_thu_tu']) ? $_POST['so_thu_tu'] : '';
        $ly_do = isset($_POST['ly_do_huy']) ? $_POST['ly_do_huy'] : '';
        $ket_qua = NhanVienModel::huy_luot_kham($so_thu_tu, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=hang_cho');
    }

    /** [CN 5] Chuyển buồng khám cho lượt đang chờ */
    public function chuyen_buong_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = isset($_POST['so_thu_tu']) ? $_POST['so_thu_tu'] : '';
        $buong_moi = isset($_POST['buong_kham']) ? $_POST['buong_kham'] : '';
        $bac_si = isset($_POST['bac_si']) ? $_POST['bac_si'] : '';
        $ket_qua = NhanVienModel::chuyen_buong_kham($so_thu_tu, $buong_moi, $bac_si);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=hang_cho');
    }

    /** [CN 5 | Biểu mẫu 5] Đổi bác sĩ cho lượt khám trong hàng chờ */
    public function doi_bac_si_hang_cho()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $so_thu_tu = isset($_POST['so_thu_tu']) ? $_POST['so_thu_tu'] : '';
        $ds_bac_si = isset($_POST['danh_sach_bac_si']) ? $_POST['danh_sach_bac_si'] : (isset($_POST['bac_si_moi']) ? [$_POST['bac_si_moi']] : []);
        $ghi_chu = isset($_POST['ghi_chu']) ? $_POST['ghi_chu'] : '';
        $ket_qua = NhanVienModel::doi_bac_si_hang_cho($so_thu_tu, $ds_bac_si, $ghi_chu);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=hang_cho');
    }

    /** [CN 6, 7] Lấy khung giờ 3 ca còn trống theo ngày và bác sĩ */
    public function lay_khung_gio()
    {
        $this->kiem_tra_quyen('stf_appointments');
        $ngay_kham = isset($_GET['ngay_kham']) ? $_GET['ngay_kham'] : date('Y-m-d');
        $ds_bac_si = isset($_GET['danh_sach_bac_si']) ? $_GET['danh_sach_bac_si'] : [];
        $this->tra_ket_qua(NhanVienModel::lay_khung_gio_trong($ngay_kham, $ds_bac_si));
    }

    /** [CN 6 | Biểu mẫu 7] Tạo lịch hẹn khám mới tại quầy */
    public function tao_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_create');
        $ket_qua = NhanVienModel::tao_lich_hen_tai_quay($_POST, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 8] Chỉnh sửa thông tin và đổi ngày giờ lịch hẹn */
    public function sua_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        $ket_qua = NhanVienModel::sua_lich_hen($_POST, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 9] Khôi phục lịch hẹn đã hủy */
    public function khoi_phuc_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_cancel');
        $ma_lich = isset($_POST['ma_lich_hen']) ? $_POST['ma_lich_hen'] : '';
        $ngay_moi = isset($_POST['ngay_hen_kham']) ? $_POST['ngay_hen_kham'] : '';
        $gio_moi = isset($_POST['khung_gio_hen']) ? $_POST['khung_gio_hen'] : '';
        $ket_qua = NhanVienModel::khoi_phuc_lich_hen($ma_lich, $ngay_moi, $gio_moi, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 10] Hủy 1 lịch hẹn hoặc hủy hàng loạt kèm lý do */
    public function huy_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_cancel');
        $ma_lich = isset($_POST['ma_lich_hen']) ? $_POST['ma_lich_hen'] : '';
        $ds_ma_lich = isset($_POST['danh_sach_ma_lich_hen']) ? $_POST['danh_sach_ma_lich_hen'] : [];
        $ly_do = isset($_POST['ly_do_huy']) ? $_POST['ly_do_huy'] : '';
        $ket_qua = NhanVienModel::huy_lich_hen($ma_lich, $ds_ma_lich, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 7 | Biểu mẫu 11] Đổi bác sĩ cho lịch hẹn trước */
    public function doi_bac_si_lich_hen()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        $ma_lich = isset($_POST['ma_lich_hen']) ? $_POST['ma_lich_hen'] : '';
        $bac_si_moi = isset($_POST['bac_si_moi']) ? $_POST['bac_si_moi'] : '';
        $ly_do = isset($_POST['ly_do']) ? $_POST['ly_do'] : '';
        $ket_qua = NhanVienModel::doi_bac_si_lich_hen($ma_lich, $bac_si_moi, $ly_do);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=lich_hen');
    }

    /** [CN 5, 7] Đánh dấu khách vắng mặt */
    public function danh_dau_vang_mat()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $ma_lich = isset($_POST['ma_lich_hen']) ? $_POST['ma_lich_hen'] : '';
        $ket_qua = NhanVienModel::danh_dau_vang_mat($ma_lich, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=tiep_nhan');
    }

    /** [CN 8] Phân công bác sĩ trực buồng khám */
    public function phan_cong_buong_kham()
    {
        $this->kiem_tra_quyen('stf_reception_queue_ops');
        $ma_buong = isset($_POST['ma_buong_kham']) ? $_POST['ma_buong_kham'] : '';
        $ten_bac_si = isset($_POST['ten_bac_si']) ? $_POST['ten_bac_si'] : '';
        $ket_qua = NhanVienModel::phan_cong_buong_kham($ma_buong, $ten_bac_si);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=phan_cong_buong');
    }

    /** [CN 8] Đổi trạng thái làm việc của bác sĩ (san_sang / dang_kham / nghi_ca) */
    public function doi_trang_thai_bac_si()
    {
        $this->kiem_tra_quyen('stf_appointments_edit');
        $ma_bac_si = isset($_POST['ma_bac_si']) ? $_POST['ma_bac_si'] : '';
        $trang_thai = isset($_POST['trang_thai']) ? $_POST['trang_thai'] : '';
        $ly_do_nghi = isset($_POST['ly_do_nghi']) ? $_POST['ly_do_nghi'] : '';
        $ket_qua = NhanVienModel::doi_trang_thai_bac_si($ma_bac_si, $trang_thai, $ly_do_nghi);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=phan_cong_buong');
    }

    /** [CN 9] Chọn các thuốc phụ huynh mua tại quầy để tính lại tổng hóa đơn 3 khoản */
    public function chon_thuoc_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier_pay');
        $ma_hoa_don = isset($_POST['ma_hoa_don']) ? $_POST['ma_hoa_don'] : '';
        $ds_thuoc = isset($_POST['danh_sach_thuoc']) ? $_POST['danh_sach_thuoc'] : [];
        $ket_qua = NhanVienModel::chon_thuoc_mua_tren_hoa_don($ma_hoa_don, $ds_thuoc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 9] Xác nhận thu tiền hóa đơn (tiền mặt hoặc chuyển khoản) */
    public function thu_tien_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier_pay');
        $ma_hoa_don = isset($_POST['ma_hoa_don']) ? $_POST['ma_hoa_don'] : '';
        $phuong_thuc = isset($_POST['phuong_thuc']) ? $_POST['phuong_thuc'] : 'chuyen_khoan';
        $ket_qua = NhanVienModel::xac_nhan_thu_tien($ma_hoa_don, $phuong_thuc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 9] Kiểm tra trạng thái hóa đơn cho tự động đối soát VietQR */
    public function trang_thai_hoa_don()
    {
        $this->kiem_tra_quyen('stf_cashier');
        $ma_hoa_don = isset($_GET['ma_hoa_don']) ? $_GET['ma_hoa_don'] : (isset($_GET['id']) ? $_GET['id'] : '');
        $this->tra_ket_qua(NhanVienModel::kiem_tra_trang_thai_hoa_don($ma_hoa_don));
    }

    /** [CN 11 | Biểu mẫu 12] Gửi yêu cầu hoàn tiền thuốc cho hóa đơn đã thanh toán (chờ Admin duyệt) */
    public function yeu_cau_hoan_tien_thuoc()
    {
        $this->kiem_tra_quyen('stf_cashier_cancel_refund');
        $ma_hoa_don = isset($_POST['ma_hoa_don']) ? $_POST['ma_hoa_don'] : '';
        $so_tien = isset($_POST['so_tien_hoan']) ? $_POST['so_tien_hoan'] : 0;
        $hinh_thuc = isset($_POST['hinh_thuc_hoan']) ? $_POST['hinh_thuc_hoan'] : 'tien_mat';
        $ly_do = isset($_POST['ly_do_hoan']) ? $_POST['ly_do_hoan'] : '';

        $ket_qua = NhanVienModel::gui_yeu_cau_hoan_tien_thuoc($ma_hoa_don, $so_tien, $hinh_thuc, $ly_do, $this->lay_ten_nhan_vien());
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=thu_ngan');
    }

    /** [CN 12 | Biểu mẫu 13] Nhập bổ sung số lượng vật tư y tế vào kho */
    public function nhap_bo_sung_vat_tu()
    {
        $this->kiem_tra_quyen('stf_services_supplies_restock');
        $ma_vat_tu = isset($_POST['ma_vat_tu']) ? $_POST['ma_vat_tu'] : 0;
        $so_luong = isset($_POST['so_luong_nhap']) ? $_POST['so_luong_nhap'] : 0;
        $ket_qua = NhanVienModel::nhap_bo_sung_vat_tu($ma_vat_tu, $so_luong);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=dich_vu_vat_tu');
    }

    /** [CN 13] Xác nhận cấp phát thuốc tại Quầy dược (ưu tiên lô hạn dùng gần nhất FEFO) */
    public function cap_phat_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_dispense');
        $ma_don = isset($_POST['ma_don_thuoc']) ? $_POST['ma_don_thuoc'] : '';
        $ket_qua = NhanVienModel::cap_phat_thuoc_fefo($ma_don);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /** [CN 13] Nhập nhanh thêm số lượng thuốc tại Quầy dược */
    public function nhap_nhanh_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_import');
        $ma_thuoc = isset($_POST['ma_thuoc']) ? $_POST['ma_thuoc'] : '';
        $so_luong = isset($_POST['so_luong_nhap']) ? $_POST['so_luong_nhap'] : 0;
        $ket_qua = NhanVienModel::nhap_nhanh_thuoc($ma_thuoc, $so_luong);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /** [CN 13] Gửi cảnh báo thuốc sắp hết từ Quầy dược lên Quản trị viên */
    public function canh_bao_thieu_thuoc()
    {
        $this->kiem_tra_quyen('adm_pharmacy_edit');
        $ma_thuoc = isset($_POST['ma_thuoc']) ? $_POST['ma_thuoc'] : '';
        $ket_qua = NhanVienModel::gui_canh_bao_thieu_thuoc($ma_thuoc);
        $this->tra_ket_qua($ket_qua, 'index.php?page=staff&action=quay_duoc');
    }

    /* =========================================================================
     * PHẦN 3: 5 HÀM PHỤ TRỢ NGẮN CỦA CONTROLLER
     * ========================================================================= */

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

    /**
     * Trả kết quả về giao diện:
     *   - Nếu gọi bằng AJAX / JS (fetch) -> trả JSON.
     *   - Nếu gửi bằng thẻ <form> HTML bình thường -> lưu thông báo tạm vào Session rồi chuyển trang.
     */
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
