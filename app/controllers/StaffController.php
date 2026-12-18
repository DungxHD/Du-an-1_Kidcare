<?php
/**
 * StaffController - Vận hành Quầy Lễ tân, Hàng đợi, Lịch hẹn, Thu ngân & Kho Dược (Merged KidCare + Duan1 29/11, SQL PDO).
 */
class StaffController
{
    const AVG_EXAM_MINUTES = 15;

    public function __construct()
    {
        $action = str_replace('-', '_', $_GET['action'] ?? 'index');
        $map = [
            'index' => ['stf_dashboard', false],
            'dashboard' => ['stf_dashboard', false],
            'save_attendance' => [null, true],
            'reception' => ['stf_reception', false],
            'new_visit' => ['stf_reception_checkin', false],
            'search_patient' => ['stf_reception', true],
            'visit_progress' => ['stf_reception', true],
            'patient_profile' => ['stf_reception', true],
            'mark_arrived' => ['stf_reception_checkin', true],
            'handle_wrong_date' => ['stf_reception_checkin', true],
            'save_fixed_profile' => ['stf_reception_checkin', true],
            'complete_checkin_vitals' => ['stf_reception_checkin', true],
            'mark_no_show' => ['stf_reception_queue_ops', true],
            'walkin_no_show_recheck' => ['stf_reception_checkin', true],
            'patient_history' => ['stf_reception', true],
            'sync_tick' => ['stf_reception', true],
            'queue' => ['stf_reception', false],
            'queue_list' => ['stf_reception', true],
            'queue_confirm' => ['stf_reception_checkin', true],
            'queue_call' => ['stf_reception_checkin', true],
            'queue_start' => ['stf_reception_checkin', true],
            'queue_complete' => ['stf_reception_checkin', true],
            'queue_cancel' => ['stf_reception_queue_ops', true],
            'queue_assign_room' => ['stf_reception_queue_ops', true],
            'queue_reassign_doctor' => ['stf_reception_queue_ops', true],
            'scheduling' => ['stf_dashboard', false],
            'appointments' => ['stf_appointments', false],
            'appointments_list' => ['stf_appointments', true],
            'slots_schedule' => ['stf_appointments', true],
            'assign_room' => ['stf_reception_queue_ops', true],
            'set_doctor_status' => ['stf_appointments_edit', true],
            'create_appointment' => ['stf_appointments_create', true],
            'cancel_appointment' => ['stf_appointments_cancel', true],
            'bulk_cancel_appointments' => ['stf_appointments_cancel', true],
            'restore_appointment' => ['stf_appointments_cancel', true],
            'reschedule_appointment' => ['stf_appointments_edit', true],
            'update_appointment' => ['stf_appointments_edit', true],
            'assign_appointment_doctor' => ['stf_appointments_edit', true],
            'appointment_checkin' => ['stf_reception_checkin', true],
            'reassign_doctor' => ['stf_appointments_edit', true],
            'billing' => ['stf_cashier', false],
            'invoice_for_patient' => ['stf_cashier', true],
            'invoice_status' => ['stf_cashier', true],
            'invoice_create' => ['stf_cashier_create', true],
            'invoice_add_service' => ['stf_cashier_pay', true],
            'invoice_set_med_choice' => ['stf_cashier_pay', true],
            'invoice_set_medications' => ['stf_cashier_pay', true],
            'invoice_pay' => ['stf_cashier_pay', true],
            'invoice_update_paid' => ['stf_cashier_pay', true],
            'invoice_cancel' => ['stf_cashier_cancel_refund', true],
            'invoice_request_cancel' => ['stf_cashier_cancel_refund', true],
            'invoice_refund' => ['stf_cashier_cancel_refund', true],
            'pharmacy' => ['adm_pharmacy', false],
            'dispensing' => ['adm_pharmacy', false],
            'restock_medication' => ['adm_pharmacy_import', true],
            'medication_shortage' => ['adm_pharmacy_edit', true],
            'services_supplies' => ['stf_services_supplies', false],
        ];
        [$permKey, $isJson] = $map[$action] ?? ['stf_dashboard', false];
        if (!isLoggedIn()) {
            if ($isJson) {
                jsonResponse(['success' => false, 'ma_ket_qua' => 'CHUA_DANG_NHAP', 'message' => 'Vui lòng đăng nhập tài khoản Nhân viên để tiếp tục.'], 401);
            }
            header('Location: index.php?page=auth&action=login&err=auth_required');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_csrf_for_post($isJson);
        }
        if (!isset($map[$action])) {
            if ($isJson) {
                jsonResponse(['success' => false, 'ma_ket_qua' => 'KHONG_HO_TRO', 'message' => 'Chức năng không tồn tại hoặc đã bị gỡ bỏ theo quy trình chuẩn.'], 404);
            }
            $this->requirePerm('stf_dashboard', false);
            return;
        }
        if ($permKey !== null) {
            if ($action === 'reception' && ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission('stf_reception') && ClinicService::hasPermission('stf_appointments')) {
                header('Location: index.php?page=staff&action=appointments');
                exit;
            }
            $this->requirePerm($permKey, $isJson);
        }
    }

    private function requirePerm(string $permKey, bool $isJson = false): void
    {
        if (ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission($permKey)) {
            if ($isJson) {
                jsonResponse(['success' => false, 'message' => 'Tài khoản hiện tại không có quyền thực hiện nghiệp vụ: ' . $permKey], 403);
            }
            http_response_code(403);
            renderDashboard('staff', 'forbidden', [
                'contentView' => 'admin/forbidden',
                'pageTitle' => 'Không có quyền truy cập',
                'permKey' => $permKey,
                'actor' => ClinicService::getCurrentStaff(),
            ]);
            exit;
        }
    }

    public function index() { $this->dashboard(); }

    public function dashboard()
    {
        WorkflowStore::sweepNoShowAppointments();
        $todayIso = date('Y-m-d');
        $queue = $this->enrichQueueWithInvoices(QueueModel::all());
        $waiting = array_values(array_filter($queue, fn($q) => ($q['status'] ?? '') === 'waiting'));
        usort($waiting, fn($a, $b) => strcmp((string)($a['estimated_time'] ?? $a['time'] ?? ''), (string)($b['estimated_time'] ?? $b['time'] ?? '')) ?: ((int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0)));

        $allInvoices = InvoiceModel::all();
        $paidToday = array_filter(
            $allInvoices,
            fn($i) => ($i['status'] ?? '') === 'paid' && substr((string)($i['created_at_iso'] ?? ''), 0, 10) === $todayIso
        );
        $cashTotal = 0.0;
        $vietqrTotal = 0.0;
        foreach ($paidToday as $inv) {
            $amt = max(0.0, (float)($inv['total'] ?? 0) - (float)($inv['refund_amount'] ?? 0));
            if (strtolower((string)($inv['payment_method'] ?? '')) === 'cash' || str_contains(mb_strtolower((string)($inv['payment_method'] ?? ''), 'UTF-8'), 'tiền mặt')) {
                $cashTotal += $amt;
            } else {
                $vietqrTotal += $amt;
            }
        }

        $allAppts = AppointmentModel::all();
        $todayAppts = array_values(array_filter($allAppts, fn($a) => ($a['date_iso'] ?? '') === $todayIso));
        $pendingCheckinAppts = array_values(array_filter(
            $todayAppts,
            fn($a) => ($a['workflow_status'] ?? '') === 'chua_den'
        ));
        usort($pendingCheckinAppts, fn($a, $b) => strcmp((string)($a['time'] ?? ''), (string)($b['time'] ?? '')));

        // Thống kê chi tiết Trang 1 khớp 7 trạng thái thực (đã bỏ trạng thái Đã đến trung gian)
        $unifiedPack = $this->buildUnifiedReceptionCases($queue, $todayAppts, array_values(array_filter($todayAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat')));
        $statusBreakdown = [
            'chua_den' => 0,
            'cho_kham' => 0,
            'dang_kham' => 0,
            'cho_thanh_toan' => 0,
            'da_thanh_toan' => 0,
            'da_huy_luot' => 0,
            'khach_vang_mat' => 0,
        ];
        foreach ($unifiedPack['items'] as $it) {
            $k = (string)($it['wf_key'] ?? '');
            if ($k === 'da_dat_lich') $k = 'chua_den';
            if (isset($statusBreakdown[$k])) {
                $statusBreakdown[$k]++;
            }
        }
        $todayApptStats = [
            'tong_lich_hen_hom_nay' => count($todayAppts),
            'dang_hieu_luc' => count(array_filter($todayAppts, fn($a) => in_array($a['workflow_status'] ?? '', ['da_dat_lich', 'chua_den', 'cho_kham', 'dang_kham'], true))),
            'da_huy' => count(array_filter($todayAppts, fn($a) => ($a['workflow_status'] ?? '') === 'da_huy')),
            'chua_co_lich_su' => count(array_filter($todayAppts, fn($a) => empty($a['has_visit_history']) && ($a['workflow_status'] ?? '') !== 'da_huy')),
        ];

        $lowSupplies = Database::fetchAll("SELECT ten_vat_tu AS name, don_vi_tinh AS unit, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= 25 ORDER BY ton_kho ASC LIMIT 5");

        $nhan_su_hien_tai = ClinicService::getCurrentStaff();
        $ma_nhan_su = (int)($nhan_su_hien_tai['id'] ?? ($_SESSION['auth_staff_id'] ?? 0));

        renderDashboard('staff', 'dashboard', [
            'pageTitle' => $this->getPageTitle('dashboard'),
            'stats' => [
                'waiting' => $statusBreakdown['cho_kham'],
                'in_progress' => $statusBreakdown['dang_kham'],
                'completed_today' => $statusBreakdown['cho_thanh_toan'] + $statusBreakdown['da_thanh_toan'],
                'pending_billing' => count(InvoiceModel::all(['status' => 'pending'])),
                'pending_dispensing' => count(DispensingModel::all(['status' => 'pending'])),
            ],
            'statusBreakdown' => $statusBreakdown,
            'todayApptStats' => $todayApptStats,
            'nextQueue' => array_slice($waiting, 0, 8),
            'rooms' => RoomModel::all(),
            'urgentBills' => array_slice(InvoiceModel::all(['status' => 'pending']), 0, 5),
            'pendingCheckinAppts' => array_slice($pendingCheckinAppts, 0, 5),
            'cashierSummary' => ['cash' => $cashTotal, 'vietqr' => $vietqrTotal, 'total' => $cashTotal + $vietqrTotal],
            'lowStockMeds' => array_slice(MedicationModel::lowStockList(), 0, 5),
            'lowSupplies' => $lowSupplies,
            'todayAttendance' => $ma_nhan_su > 0 ? AttendanceModel::getForUser($ma_nhan_su) : null,
            'todayRoster' => AttendanceModel::getTodayRoster(),
        ]);
    }

    /**
     * Tác dụng: Lưu hoặc cập nhật điểm danh và chọn ca làm việc trong ngày của Nhân sự nội bộ (Form LT-11).
     * Logic chạy:
     *   1. Kiểm tra tài khoản đang đăng nhập thuộc khối nội bộ (chặn vai trò Phụ huynh/customer).
     *   2. Trích xuất danh sách ca làm từ POST và gọi AttendanceModel::saveToday().
     *   3. Trả về JSON kết quả điểm danh kèm thông tin ca làm đã ghi nhận.
     * Các biến chính:
     *   - $nhan_su: Thông tin tài khoản đang đăng nhập.
     *   - $ma_nguoi_dung: ID người dùng thực hiện điểm danh.
     *   - $vai_tro: Vai trò hiện tại (staff / doctor / admin).
     *   - $ds_ca_chon: Mảng mã ca làm đã chuẩn hóa (morning / afternoon / evening).
     *   - $ghi_chu: Ghi chú điểm danh (tùy chọn).
     */
    public function save_attendance()
    {
        $nhan_su = ClinicService::getCurrentStaff();
        $vai_tro = (string)($nhan_su['role'] ?? getCurrentRole() ?? '');
        if (!$nhan_su || $vai_tro === 'customer') {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'KHONG_CO_QUYEN', 'message' => 'Chỉ tài khoản nhân sự phòng khám mới được điểm danh ca làm.'], 403);
        }
        $ma_nguoi_dung = (int)($nhan_su['id'] ?? ($_SESSION['auth_staff_id'] ?? 0));
        $ds_ca_chon = AttendanceModel::extractShiftInput($_POST);
        $ghi_chu = trim((string)($_POST['note'] ?? ($_POST['ghi_chu'] ?? '')));
        $ket_qua = AttendanceModel::saveToday($ma_nguoi_dung, $vai_tro === 'doctor' ? 'doctor' : 'staff', (array)$ds_ca_chon, $ghi_chu);
        if (!empty($ket_qua['error'])) {
            jsonResponse(['success' => false, 'code' => $ket_qua['code'] ?? 'LOI_DU_LIEU', 'message' => $ket_qua['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => $ket_qua['message'], 'attendance' => $ket_qua['attendance']]);
    }

    /**
     * Tác dụng: Trả về tiến độ khám thực tế theo từng bác sĩ của một ca/nhóm khám (API JSON visit_progress).
     * Logic chạy:
     *   1. Nhận mã nhóm khám, số lượt hàng đợi hoặc ID bệnh án từ GET/POST.
     *   2. Nếu chưa có mã nhóm thì tự dò theo lượt hàng đợi hoặc bệnh án.
     *   3. Trả danh sách bác sĩ trong nhóm kèm trạng thái khám, chẩn đoán và số bác sĩ đã hoàn tất.
     * Các biến chính:
     *   - $ma_nhom_kham: Mã nhóm khám nhiều bác sĩ (VD: Q-1215-01).
     *   - $so_thu_tu: Số lượt hàng đợi cần tra cứu.
     *   - $ma_benh_an_id: ID bệnh án điện tử (tùy chọn).
     *   - $tien_do_nhom: Mảng tiến độ từng bác sĩ từ ClinicService::getVisitGroupProgress().
     */
    public function visit_progress()
    {
        $ma_nhom_kham = trim((string)($_GET['visit_group'] ?? $_POST['visit_group'] ?? ''));
        $so_thu_tu = trim((string)($_GET['number'] ?? $_POST['number'] ?? ''));
        $ma_benh_an_id = (int)($_GET['emr_id'] ?? $_POST['emr_id'] ?? 0);

        if ($ma_nhom_kham === '' && $so_thu_tu !== '') {
            $luot = QueueModel::find($so_thu_tu);
            if ($luot) {
                $ma_nhom_kham = (string)($luot['visit_group'] ?: $luot['number']);
                if ($ma_benh_an_id <= 0 && !empty($luot['emr_id'])) {
                    $ma_benh_an_id = (int)$luot['emr_id'];
                }
            }
        }
        if ($ma_nhom_kham === '' && $ma_benh_an_id > 0) {
            $ma_nhom_kham = ClinicService::getVisitGroupOfEmr($ma_benh_an_id);
        }
        if ($ma_nhom_kham === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu mã nhóm khám hoặc số lượt cần xem tiến độ.'], 422);
        }

        $tien_do_nhom = ClinicService::getVisitGroupProgress($ma_nhom_kham);
        $so_da_xong = count(array_filter($tien_do_nhom, fn($muc) => ($muc['status'] ?? '') === 'done'));
        jsonResponse([
            'success' => true,
            'visit_group' => $ma_nhom_kham,
            'total_count' => count($tien_do_nhom),
            'done_count' => $so_da_xong,
            'all_done' => count($tien_do_nhom) > 0 && $so_da_xong === count($tien_do_nhom),
            'doctors' => $tien_do_nhom,
        ]);
    }

    /**
     * Trả thông tin chi tiết hồ sơ bệnh nhi cố định phục vụ Modal LT-08 / LT-09 khi tiếp tục ca Thiếu thông tin
     */
    public function patient_profile()
    {
        $id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
        if ($id <= 0) {
            jsonResponse(['success' => true, 'patient' => null]);
        }
        $pat = PatientModel::find($id);
        jsonResponse([
            'success' => true,
            'patient' => $pat,
            'needs_lt08' => empty($pat) || !WorkflowStore::isChildProfileComplete($pat),
        ]);
    }

    private function buildDoctorWaitCounts(): array
    {
        $counts = [];
        foreach (QueueModel::all(['status' => 'waiting']) as $q) {
            $docs = !empty($q['doctors_list']) && is_array($q['doctors_list']) ? $q['doctors_list'] : [$q['doctor'] ?? ''];
            foreach ($docs as $dn) {
                $dn = trim((string)$dn);
                if ($dn !== '') {
                    $counts[$dn] = ($counts[$dn] ?? 0) + 1;
                }
            }
        }
        return $counts;
    }

    private function staffActorName(): string
    {
        $st = ClinicService::getCurrentStaff();
        return trim((string)($st['full_name'] ?? 'Lễ tân'));
    }

    public function reception()
    {
        WorkflowStore::sweepNoShowAppointments();
        $queueAll = $this->enrichQueueWithInvoices(QueueModel::all());
        $allAppts = AppointmentModel::all();
        $todayIso = date('Y-m-d');
        $todayAppointments = array_values(array_filter($allAppts, fn($a) => ($a['date_iso'] ?? '') === $todayIso));
        $todayPending = array_values(array_filter($todayAppointments, fn($a) => ($a['workflow_status'] ?? '') === 'chua_den'));
        $noShowList = array_values(array_filter($allAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat'));
        $unifiedPack = $this->buildUnifiedReceptionCases($queueAll, $todayAppointments, $noShowList);
        $settings = ClinicService::getSettings();
        $dynamicVitals = BoKiemTraDuLieu::lay_cau_hinh_chi_so_do(Database::pdo(), true);
        $activeApptsTabCount = count(array_filter($allAppts, fn($a) => in_array($a['workflow_status'] ?? 'da_dat_lich', ['da_dat_lich', 'chua_den'], true)));
        renderDashboard('staff', 'reception', [
            'pageTitle' => $this->getPageTitle('reception'),
            'consultationActiveTab' => 'reception',
            'consultationTabCounts' => [
                'reception' => count($unifiedPack['items']),
                'appointments' => $activeApptsTabCount,
            ],
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'queueList' => $queueAll,
            'todayAppointments' => $todayAppointments,
            'todayPendingAppointments' => $todayPending,
            'noShowAppointments' => $noShowList,
            'unifiedCases' => $unifiedPack['items'],
            'sectionCounts' => $unifiedPack['counts'],
            'recentCheckins' => array_slice(array_reverse($queueAll), 0, 6),
            'medications' => MedicationModel::all(),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'doctorWaitCounts' => $this->buildDoctorWaitCounts(),
            'dynamicVitals' => $dynamicVitals,
            'settings' => $settings,
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'syncTick' => WorkflowStore::getSyncTick(),
        ]);
    }

    public function new_visit()
    {
        $settings = ClinicService::getSettings();
        $dynamicVitals = BoKiemTraDuLieu::lay_cau_hinh_chi_so_do(Database::pdo(), true);
        renderDashboard('staff', 'new_visit', [
            'pageTitle' => $this->getPageTitle('new_visit'),
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'doctorWaitCounts' => $this->buildDoctorWaitCounts(),
            'dynamicVitals' => $dynamicVitals,
            'settings' => $settings,
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'syncTick' => WorkflowStore::getSyncTick(),
        ]);
    }

    /**
     * Hợp nhất hàng đợi khám, lịch hẹn hôm nay và khách vắng mặt (khử trùng lặp theo ID)
     * phục vụ ĐỦ 8 trạng thái Danh sách khám + Tab riêng Khách vắng mặt & Bộ lọc BS / Phòng / Trạng thái.
     */
    private function buildUnifiedReceptionCases(array $queueAll, array $todayAppointments, array $noShowList = []): array
    {
        $items = [];
        $linkedApptIds = [];
        $seenApptIds = [];

        foreach ($queueAll as $q) {
            $apptId = (int)($q['appointment_id'] ?? 0);
            if ($apptId > 0) {
                $linkedApptIds[$apptId] = true;
            }
            $wfKey = (string)($q['workflow_status'] ?? 'cho_kham');
            if (($q['status'] ?? '') === 'in-progress') $wfKey = 'dang_kham';
            elseif (($q['status'] ?? '') === 'waiting_payment') $wfKey = 'cho_thanh_toan';
            elseif (($q['status'] ?? '') === 'paid') $wfKey = 'da_thanh_toan';
            elseif (($q['status'] ?? '') === 'cancelled') $wfKey = 'da_huy_luot';

            $timeShort = substr((string)(!empty($q['gio_hen_goc']) ? $q['gio_hen_goc'] : ($q['time'] ?? '08:00')), 0, 5);
            $shiftKey = WorkflowStore::detectShiftKey($timeShort);
            $sections = ['all'];
            if (in_array($wfKey, ['cho_kham', 'dang_kham'], true)) {
                $sections[] = 'waiting';
            } elseif (in_array($wfKey, ['cho_thanh_toan', 'da_thanh_toan'], true)) {
                $sections[] = 'paid';
            } elseif ($wfKey === 'da_huy_luot') {
                $sections[] = 'cancelled';
            }
            $rawSearch = trim(
                ($q['patient_name'] ?? '') . ' ' . ($q['parent_name'] ?? '') . ' ' . ($q['phone'] ?? '')
                . ' ' . implode(' ', $q['doctors_list'] ?? [$q['doctor'] ?? '']) . ' ' . ($q['room'] ?? '') . ' ' . ($q['symptoms'] ?? '')
            );
            $items[] = [
                'uid' => 'q_' . (int)($q['id'] ?? 0),
                'source' => 'queue',
                'wf_key' => $wfKey,
                'shift_key' => $shiftKey,
                'doctor' => (string)($q['doctor'] ?? ''),
                'room' => (string)($q['room'] ?? ''),
                'sort_time' => $timeShort,
                'sections' => $sections,
                'search_text' => mb_strtolower($rawSearch, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($rawSearch),
                'raw' => $q,
            ];
        }

        foreach ($todayAppointments as $ap) {
            $apId = (int)($ap['db_id'] ?? 0);
            if ($apId > 0 && isset($linkedApptIds[$apId])) {
                continue;
            }
            if ($apId > 0) {
                $seenApptIds[$apId] = true;
            }
            $wfKey = (string)($ap['workflow_status'] ?? 'chua_den');
            if ($wfKey === 'cho_kham' && empty($ap['vitals_completed'])) {
                $wfKey = 'chua_den';
            }
            $timeShort = substr((string)($ap['time'] ?? '08:00'), 0, 5);
            $shiftKey = (string)($ap['shift_key'] ?? WorkflowStore::detectShiftKey($timeShort));
            $sections = ['all'];
            if (in_array($wfKey, ['chua_den', 'da_dat_lich'], true)) {
                $sections[] = 'not_arrived';
            } elseif (in_array($wfKey, ['cho_kham', 'dang_kham'], true)) {
                $sections[] = 'waiting';
            } elseif (in_array($wfKey, ['cho_thanh_toan', 'da_thanh_toan'], true)) {
                $sections[] = 'paid';
            } elseif (in_array($wfKey, ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
                $sections[] = 'cancelled';
            }
            $rawSearch = trim(
                ($ap['patient'] ?? '') . ' ' . ($ap['parent_name'] ?? '') . ' ' . ($ap['phone'] ?? '')
                . ' ' . ($ap['doctor'] ?? '') . ' ' . ($ap['room'] ?? '') . ' ' . ($ap['reason'] ?? '')
            );
            $items[] = [
                'uid' => 'a_' . $apId,
                'source' => 'appt',
                'wf_key' => $wfKey,
                'shift_key' => $shiftKey,
                'doctor' => (string)($ap['doctor'] ?? ''),
                'room' => (string)($ap['room'] ?? ''),
                'sort_time' => $timeShort,
                'sections' => $sections,
                'search_text' => mb_strtolower($rawSearch, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($rawSearch),
                'raw' => $ap,
            ];
        }

        foreach ($noShowList as $ns) {
            $nsId = (int)($ns['db_id'] ?? 0);
            if ($nsId > 0 && (isset($linkedApptIds[$nsId]) || isset($seenApptIds[$nsId]))) {
                continue;
            }
            $timeShort = substr((string)($ns['time'] ?? '08:00'), 0, 5);
            $shiftKey = (string)($ns['shift_key'] ?? WorkflowStore::detectShiftKey($timeShort));
            $rawSearch = trim(
                ($ns['patient'] ?? '') . ' ' . ($ns['parent_name'] ?? '') . ' ' . ($ns['phone'] ?? '')
                . ' ' . ($ns['doctor'] ?? '') . ' ' . ($ns['cancel_reason'] ?? '')
            );
            $items[] = [
                'uid' => 'ns_' . $nsId,
                'source' => 'appt',
                'wf_key' => 'khach_vang_mat',
                'shift_key' => $shiftKey,
                'doctor' => (string)($ns['doctor'] ?? ''),
                'room' => (string)($ns['room'] ?? ''),
                'sort_time' => $timeShort,
                'sections' => ['all', 'cancelled'],
                'search_text' => mb_strtolower($rawSearch, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($rawSearch),
                'raw' => $ns,
            ];
        }

        usort($items, fn($a, $b) => strcmp((string)($a['sort_time'] ?? '99:99'), (string)($b['sort_time'] ?? '99:99')));

        $counts = [
            'all' => 0,
            'waiting' => 0,
            'not_arrived' => 0,
            'paid' => 0,
            'cancelled' => 0,
        ];
        foreach ($items as $it) {
            foreach ($it['sections'] as $sec) {
                if (isset($counts[$sec])) {
                    $counts[$sec]++;
                }
            }
        }

        return ['items' => $items, 'counts' => $counts];
    }

    public function queue()
    {
        header('Location: index.php?page=staff&action=reception');
        exit;
    }

    private function enrichQueueWithInvoices(array $queueList): array
    {
        $invoices = InvoiceModel::all();
        foreach ($queueList as &$q) {
            if (($q['status'] ?? '') === 'waiting') {
                $q['invoice_id'] = null;
                $q['invoice_status'] = 'none';
                continue;
            }
            $matched = null;
            $emrId = (int)($q['emr_id'] ?? 0);
            $visitGroup = trim((string)($q['visit_group'] ?? ($q['number'] ?? '')));
            foreach ($invoices as $inv) {
                if (($inv['status'] ?? '') === 'cancelled') continue;
                if ($emrId > 0 && (int)($inv['emr_id'] ?? 0) === $emrId) {
                    $matched = $inv;
                    break;
                }
                if ($visitGroup !== '' && trim((string)($inv['visit_group'] ?? '')) === $visitGroup) {
                    $matched = $inv;
                    break;
                }
            }
            $q['invoice_id'] = $matched['id'] ?? null;
            $q['invoice_status'] = $matched['status'] ?? 'none';
            if (($q['status'] ?? '') === 'done' && ($q['invoice_status'] ?? '') === 'pending') {
                $q['status'] = 'waiting_payment';
                $q['status_text'] = 'Chờ thanh toán';
                $q['workflow_status'] = 'cho_thanh_toan';
                $q['workflow_status_label'] = 'Chờ thanh toán';
            } elseif (($q['status'] ?? '') === 'done' && in_array($q['invoice_status'] ?? '', ['paid', 'refunded'], true)) {
                $q['status'] = 'paid';
                $q['status_text'] = 'Đã thanh toán';
                $q['workflow_status'] = 'da_thanh_toan';
                $q['workflow_status_label'] = 'Đã thanh toán';
            }
        }
        unset($q);
        return $this->enrichQueueWithEstimates($queueList);
    }

    private function enrichQueueWithEstimates(array $queueList): array
    {
        $waitingByDoctor = [];
        $hasInProgress = [];
        foreach ($queueList as $idx => $q) {
            $doctor = $q['doctor'] ?? '';
            if (($q['status'] ?? '') === 'waiting') {
                $waitingByDoctor[$doctor][] = $idx;
            } elseif (($q['status'] ?? '') === 'in-progress') {
                $hasInProgress[$doctor] = true;
            }
        }
        foreach ($waitingByDoctor as $doctor => $idxs) {
            usort($idxs, fn($a, $b) => strcmp($queueList[$a]['time'] ?? '', $queueList[$b]['time'] ?? ''));
            $position = !empty($hasInProgress[$doctor]) ? 1 : 0;
            foreach ($idxs as $idx) {
                $position++;
                $queueList[$idx]['estimated_time'] = date('H:i', time() + $position * self::AVG_EXAM_MINUTES * 60);
            }
        }
        return $queueList;
    }

    public function scheduling()
    {
        header('Location: index.php?page=staff&action=dashboard');
        exit;
    }

    public function appointments()
    {
        WorkflowStore::sweepNoShowAppointments();
        $settings = ClinicService::getSettings();
        $allAppts = AppointmentModel::all();
        $queueAll = $this->enrichQueueWithInvoices(QueueModel::all());
        $todayIso = date('Y-m-d');
        $todayAppointments = array_values(array_filter($allAppts, fn($a) => ($a['date_iso'] ?? '') === $todayIso));
        $noShowList = array_values(array_filter($allAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat'));
        $unifiedPack = $this->buildUnifiedReceptionCases($queueAll, $todayAppointments, $noShowList);
        $activeApptsTabCount = count(array_filter($allAppts, fn($a) => in_array($a['workflow_status'] ?? 'da_dat_lich', ['da_dat_lich', 'chua_den'], true)));
        renderDashboard('staff', 'appointments', [
            'pageTitle' => $this->getPageTitle('appointments'),
            'consultationActiveTab' => 'appointments',
            'consultationTabCounts' => [
                'reception' => count($unifiedPack['items']),
                'appointments' => $activeApptsTabCount,
            ],
            'appointments' => $allAppts,
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'maxPerSlot' => max(1, (int)($settings['max_per_slot'] ?? 1)),
            'selectedDoctorFilter' => trim($_GET['doctor'] ?? ''),
            'selectedRoomFilter' => trim($_GET['room'] ?? ''),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'doctorWaitCounts' => $this->buildDoctorWaitCounts(),
            'syncTick' => WorkflowStore::getSyncTick(),
        ]);
    }

    public function billing()
    {
        renderDashboard('staff', 'billing', [
            'pageTitle' => $this->getPageTitle('billing'),
            'invoices' => InvoiceModel::all(),
            'pendingInvoices' => InvoiceModel::all(['status' => 'pending']),
            'settings' => ClinicService::getSettings(),
            'servicesCatalog' => ClinicService::getServices(true),
            'medications' => MedicationModel::all(),
        ]);
    }

    public function pharmacy()
    {
        header('Location: index.php?page=admin&action=pharmacy');
        exit;
    }

    public function dispensing()
    {
        header('Location: index.php?page=admin&action=pharmacy');
        exit;
    }

    /**
     * Trang 6 Nhân viên — Quản lý Dịch vụ & Vật tư Y tế
     */
    public function services_supplies()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $ssAct = trim((string)($_POST['ss_action'] ?? ''));
            $msg = '';
            if ($ssAct === 'restock_supply') {
                $this->requirePerm('stf_services_supplies_restock', false);
                $ma_vat_tu = (int)($_POST['supply_id'] ?? 0);
                $so_luong_nhap = (int)($_POST['add_qty'] ?? 0);
                if ($ma_vat_tu > 0 && $so_luong_nhap >= 1 && $so_luong_nhap <= 5000) {
                    $ton_tai_vat_tu = (int)Database::fetchValue("SELECT COUNT(*) FROM vat_tu_y_te WHERE ma_vat_tu_id = ?", [$ma_vat_tu]);
                    if ($ton_tai_vat_tu > 0) {
                        Database::execute("UPDATE vat_tu_y_te SET ton_kho = ton_kho + ? WHERE ma_vat_tu_id = ?", [$so_luong_nhap, $ma_vat_tu]);
                        $msg = 'supply_restocked';
                    }
                }
            }
            $tab = ($_GET['tab'] ?? 'supplies') === 'services' ? 'services' : 'supplies';
            header('Location: index.php?page=staff&action=services_supplies&tab=' . $tab . ($msg !== '' ? '&msg=' . $msg : ''));
            exit;
        }
        renderDashboard('staff', 'services_supplies', [
            'pageTitle' => $this->getPageTitle('services_supplies'),
            'services' => ClinicService::getServices(false),
            'supplies' => ClinicService::getSupplies(false),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    private function getPageTitle(string $action): string
    {
        return match ($action) {
            'reception' => 'Quản lý Lịch khám',
            'new_visit' => 'Thêm ca khám mới & Tạo hồ sơ',
            'appointments' => 'Quản lý Lịch khám',
            'billing' => 'Quản lý Hóa đơn & Thu ngân',
            'pharmacy' => 'Quản lý Thuốc & Kho Dược',
            'dispensing' => 'Cấp phát thuốc FEFO',
            'services_supplies' => 'Quản lý Dịch vụ & Vật tư',
            default => 'Trang Tổng quan — Nhân viên',
        };
    }

    /**
     * Form LT-05: 1 thanh tìm kiếm hợp nhất (Tên bé không dấu & SĐT chính/phụ) — Live Search LIMIT 15 hoặc phân trang 15 dòng/trang.
     * Tuyệt đối KHÔNG trả về banner / trạng thái khóa tài khoản tại quầy.
     */
    public function search_patient()
    {
        $query = trim((string)($_GET['q'] ?? $_POST['q'] ?? $_GET['phone'] ?? $_POST['phone'] ?? $_GET['name'] ?? $_POST['name'] ?? ''));
        $mode = trim((string)($_GET['mode'] ?? $_POST['mode'] ?? 'live'));
        if ($query === '' && $mode !== 'recent') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Tên bé, Tên phụ huynh hoặc Số điện thoại cần tra cứu.'], 422);
        }
        $isLive = !isset($_GET['trang']) && !isset($_POST['trang']) && ($mode !== 'full');
        $trang = max(1, (int)($_GET['trang'] ?? $_POST['trang'] ?? 1));
        $soDong = max(1, min(50, (int)($_GET['so_dong_moi_trang'] ?? $_POST['so_dong_moi_trang'] ?? 15)));

        $searchRes = PatientModel::searchUnified($query, $isLive, $trang, $soDong);
        $patients = $searchRes['items'];

        $todayIso = date('Y-m-d');
        $allAppts = AppointmentModel::all();
        $qClean = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($query);
        $qDigits = preg_replace('/\D+/', '', $query);
        $matchedAppts = [];

        foreach ($allAppts as $a) {
            if (($a['status'] ?? '') === 'cancelled' || ($a['workflow_status'] ?? '') === 'da_huy') {
                continue;
            }
            if ($query === '') {
                if (!empty($a['is_placeholder_child'])) {
                    $matchedAppts[] = $a;
                }
                continue;
            }
            $aPhone = preg_replace('/\D+/', '', (string)($a['phone'] ?? ''));
            $aTextClean = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($a['patient'] ?? '') . ' ' . (string)($a['parent_name'] ?? ''));
            $hit = ($qDigits !== '' && strlen($qDigits) >= 3 && str_contains($aPhone, $qDigits))
                || ($qClean !== '' && str_contains($aTextClean, $qClean));
            if ($hit) {
                $matchedAppts[] = $a;
            }
        }

        foreach ($patients as &$p) {
            $pPhone = preg_replace('/\D+/', '', (string)($p['guardian_phone'] ?? $p['phone'] ?? ''));
            $pNameClean = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($p['name'] ?? ''));
            $matchedToday = null;
            $matchedOtherDay = null;
            foreach ($allAppts as $a) {
                if (preg_replace('/\D+/', '', (string)($a['phone'] ?? '')) !== $pPhone || ($a['status'] ?? '') === 'cancelled') {
                    continue;
                }
                $sameChild = (!empty($a['patient_id']) && (int)$a['patient_id'] === (int)$p['id'])
                    || (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$a['patient']) === $pNameClean);
                if (!$sameChild) {
                    continue;
                }
                if (($a['date_iso'] ?? '') === $todayIso && $matchedToday === null) {
                    $matchedToday = $a;
                } elseif (($a['date_iso'] ?? '') !== $todayIso && $matchedOtherDay === null) {
                    $matchedOtherDay = $a;
                }
            }
            $p['pending_appointment'] = $matchedToday;
            $p['other_day_appointment'] = $matchedOtherDay;
            $p['has_history'] = WorkflowStore::hasChildCompletedVisit((int)$p['id']) || WorkflowStore::hasVisitHistory($pPhone);
            $p['past_visits'] = array_values(array_filter(
                ClinicService::getCustomerMedicalRecords($pPhone),
                fn($rec) => ((int)($rec['patient_id'] ?? 0) === (int)$p['id'])
                    || (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($rec['child_name'] ?? '')) === $pNameClean)
            ));
        }
        unset($p);

        jsonResponse([
            'success' => true,
            'ma_ket_qua' => (empty($patients) && empty($matchedAppts)) ? 'DANH_SACH_RONG' : 'THANH_CONG',
            'thong_bao' => (empty($patients) && empty($matchedAppts)) ? 'Không tìm thấy hồ sơ bệnh nhi hoặc lịch hẹn phù hợp.' : 'Tra cứu thành công.',
            'patients' => $patients,
            'appointments' => array_slice($matchedAppts, 0, $isLive ? 15 : 50),
            'phan_trang' => $searchRes['pagination'] ?? null,
        ]);
    }

    /**
     * Form LT-07: Xử lý khách đi nhầm ngày hẹn (Đổi sang khám hôm nay / Giữ nguyên lịch cũ / Dời ngày khác)
     */
    public function handle_wrong_date()
    {
        $id = trim((string)($_POST['id'] ?? $_POST['appointment_db_id'] ?? ''));
        $mode = trim((string)($_POST['mode'] ?? $_POST['action_mode'] ?? ''));
        $newDate = trim((string)($_POST['new_date'] ?? $_POST['date'] ?? ''));
        $newTime = trim((string)($_POST['new_time'] ?? $_POST['time'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));

        if ($id === '' || $mode === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu mã lịch hẹn hoặc phương án xử lý đi nhầm ngày.'], 422);
        }
        $res = AppointmentModel::handleWrongDate($id, $mode, $reason);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        jsonResponse([
            'success' => true,
            'message' => $res['message'] ?? 'Đã xử lý lịch hẹn đi nhầm ngày.',
            'appointment' => $res['appointment'] ?? null,
            'mode' => $mode,
        ]);
    }

    /**
     * Tác dụng: Lấy danh sách toàn bộ ID phiếu hẹn thuộc cùng một nhóm đặt lịch để loại trừ khỏi kiểm tra trùng giờ.
     * Logic chạy:
     *   1. Nếu ID phiếu hẹn <= 0 thì trả mảng rỗng.
     *   2. Tra cột ma_nhom_dat_lich của phiếu hẹn; nếu thuộc nhóm nhiều bác sĩ thì lấy tất cả ID cùng nhóm.
     * Các biến chính:
     *   - $ma_phieu_hen_id: ID phiếu hẹn đang sửa hoặc khôi phục.
     *   - $ma_nhom: Mã nhóm đặt lịch (ma_nhom_dat_lich).
     *   - $ds_id_nhom: Mảng các ID phiếu hẹn cần loại trừ.
     */
    private function lay_danh_sach_id_nhom_lich_hen(int $ma_phieu_hen_id): array
    {
        if ($ma_phieu_hen_id <= 0) {
            return [];
        }
        $ma_nhom = trim((string)Database::fetchValue(
            "SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?",
            [$ma_phieu_hen_id]
        ));
        if ($ma_nhom === '') {
            return [$ma_phieu_hen_id];
        }
        $cac_dong = Database::fetchAll(
            "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich = ?",
            [$ma_nhom]
        );
        $ds_id_nhom = array_map(fn($dong) => (int)$dong['ma_phieu_hen_id'], $cac_dong);
        if (!in_array($ma_phieu_hen_id, $ds_id_nhom, true)) {
            $ds_id_nhom[] = $ma_phieu_hen_id;
        }
        return array_values(array_unique($ds_id_nhom));
    }

    /**
     * Tác dụng: Trả về ma trận khung giờ 3 ca còn trống cho nhân viên khi tạo/sửa/khôi phục lịch hẹn.
     * Logic chạy:
     *   1. Nhận ngày khám, danh sách bác sĩ, chuyên khoa và ID lịch cần loại trừ.
     *   2. Tự mở rộng ID lịch loại trừ sang cả nhóm nhiều bác sĩ (nếu có) để không báo kín giả khung giờ cũ.
     *   3. Gọi WorkflowStore::buildShiftSchedule() và trả về JSON.
     * Các biến chính:
     *   - $ngay_kham: Ngày muốn xem khung giờ.
     *   - $ds_bac_si: Mảng tên/ID bác sĩ được chọn.
     *   - $chuyen_khoa: Chuyên khoa lọc (tùy chọn).
     *   - $ma_loai_tru: ID lịch hẹn đang sửa hoặc khôi phục.
     *   - $ds_id_loai_tru_nhom: Toàn bộ ID chân lịch cùng nhóm cần loại trừ.
     */
    public function slots_schedule()
    {
        $ngay_kham = trim((string)($_GET['date'] ?? $_POST['date'] ?? date('Y-m-d')));
        $ds_bac_si = $_GET['doctors'] ?? $_POST['doctors'] ?? [];
        if (is_string($ds_bac_si)) {
            $ds_bac_si = array_filter(array_map('trim', explode(',', $ds_bac_si)));
        }
        $chuyen_khoa = trim((string)($_GET['specialty'] ?? $_POST['specialty'] ?? ''));
        $ma_loai_tru = (int)($_GET['exclude_id'] ?? $_POST['exclude_id'] ?? 0);
        $ds_id_loai_tru_nhom = $this->lay_danh_sach_id_nhom_lich_hen($ma_loai_tru);
        $ket_qua_lich = WorkflowStore::buildShiftSchedule($ngay_kham, (array)$ds_bac_si, $chuyen_khoa, $ma_loai_tru, null, $ds_id_loai_tru_nhom);
        jsonResponse(['success' => true] + $ket_qua_lich);
    }

    public function mark_arrived()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu mã lịch hẹn.'], 422);
        }
        $prepareOnly = !empty($_POST['prepare_only']);
        $res = AppointmentModel::markArrived($id, ['staff_actor' => $this->staffActorName(), 'prepare_only' => $prepareOnly]);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        $pat = PatientModel::find($res['patient_id'] ?? 0);
        $needsLt08 = empty($pat) || !WorkflowStore::isChildProfileComplete($pat);
        $needsLt09 = empty($res['vitals_completed']);
        jsonResponse([
            'success' => true,
            'message' => ($needsLt08 || $needsLt09)
                ? 'Vui lòng điền đủ thông tin và đo chỉ số sinh hiệu để hoàn tất tiếp nhận vào Chờ khám.'
                : 'Đã ghi nhận khách đến quầy (Chờ khám).',
            'appointment' => $res,
            'patient' => $pat,
            'needs_lt08' => $needsLt08,
            'needs_lt09' => $needsLt09,
        ]);
    }

    /**
     * Form LT-08: Hoàn thiện / Chỉnh sửa / Thêm mới hồ sơ cố định Phụ huynh & Bé
     * - TUYỆT ĐỐI không nhận/ghi cân nặng & chiều cao ở Form LT-08
     * - Hợp nhất 1 ô ghi_chu_ho_so duy nhất
     * - Khởi tạo đúng $apptId để liên kết ma_benh_nhi_id cho lịch đặt nhanh vãng lai / chưa có hồ sơ bé
     * - Tùy chọn tạo kèm tài khoản Phụ huynh (tao_tai_khoan_phu_huynh = 1) bằng Bcrypt
     */
    public function save_fixed_profile()
    {
        $mode = trim((string)($_POST['mode'] ?? 'edit')); // 'new', 'edit', 'add_child'
        $apptId = (int)($_POST['appointment_db_id'] ?? $_POST['appointment_id'] ?? 0);
        $relinkPatientId = (int)($_POST['relink_patient_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);

        $chkParent = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($_POST['parent_name'] ?? ''), 'Họ tên phụ huynh');
        if (!$chkParent['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkParent['loi']], 422);
        }
        $parentName = $chkParent['gia_tri'];

        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($_POST['phone'] ?? ''));
        if (!$chkPhone['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkPhone['loi']], 422);
        }
        $phone = $chkPhone['gia_tri'];

        $chkChild = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($_POST['child_name'] ?? ''), 'Họ tên bé');
        if (!$chkChild['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkChild['loi']], 422);
        }
        $childName = $chkChild['gia_tri'];

        $dobRaw = trim((string)($_POST['dob'] ?? ''));
        $chkDob = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($dobRaw);
        if (!$chkDob['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkDob['loi']], 422);
        }
        $dobIso = $chkDob['gia_tri'];

        $gender = str_contains(mb_strtolower((string)($_POST['gender'] ?? ''), 'UTF-8'), 'nữ') || strtoupper((string)($_POST['gender'] ?? '')) === 'NU' ? 'Nữ' : 'Nam';
        $nationalId = trim((string)($_POST['national_id'] ?? ''));
        $ghiChuHoSo = trim((string)($_POST['ghi_chu_ho_so'] ?? ($_POST['fixed_notes'] ?? '')));
        $relation = trim((string)($_POST['relation'] ?? 'Cha/Mẹ'));
        $address = trim((string)($_POST['address'] ?? ''));

        $chkEmail = BoKiemTraDuLieu::kiem_tra_email_tuy_chon((string)($_POST['email'] ?? ''));
        if (!$chkEmail['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkEmail['loi']], 422);
        }
        $email = $chkEmail['gia_tri'];

        $chkCccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon((string)($_POST['parent_cccd'] ?? ''));
        if (!$chkCccd['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkCccd['loi']], 422);
        }
        $parentCccd = $chkCccd['gia_tri'];

        // Tìm hoặc tùy chọn tạo tài khoản Phụ huynh (khi nhân viên tích chọn tao_tai_khoan_phu_huynh)
        $parentUserRow = Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1", [$phone]);
        $parentUserId = (int)($parentUserRow['ma_nguoi_dung_id'] ?? 0);
        $accountCreated = false;
        $canh_bao_tai_khoan = '';
        $wantCreateAcc = !empty($_POST['tao_tai_khoan_phu_huynh']);
        if ($parentUserId === 0 && $wantCreateAcc) {
            $ton_tai_sdt_khac = (int)Database::fetchValue("SELECT COUNT(*) FROM nguoi_dung WHERE so_dien_thoai = ?", [$phone]);
            if ($ton_tai_sdt_khac > 0) {
                $canh_bao_tai_khoan = ' (Lưu ý: SĐT này đã thuộc tài khoản khác trên hệ thống nên chưa cấp thêm tài khoản Phụ huynh mới.)';
            } else {
                $ten_dang_nhap_moi = 'ph_' . $phone;
                while ((int)Database::fetchValue("SELECT COUNT(*) FROM nguoi_dung WHERE ten_dang_nhap = ?", [$ten_dang_nhap_moi]) > 0) {
                    $ten_dang_nhap_moi = 'ph_' . $phone . '_' . random_int(10, 99);
                }
                $mat_khau_bam = BoKiemTraDuLieu::ma_hoa_mat_khau('123456');
                $parentUserId = Database::insert(
                    "INSERT INTO nguoi_dung (ma_vai_tro_id, ten_dang_nhap, mat_khau_ma_hoa, ho_va_ten, so_dien_thoai, so_dien_thoai_phu, moi_quan_he, so_cccd, email_lien_he, dia_chi, trang_thai_hoat_dong)
                     VALUES (5, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
                    [$ten_dang_nhap_moi, $mat_khau_bam, $parentName, $phone, $secondaryPhone ?: null, $relation ?: 'Cha/Mẹ', $parentCccd ?: null, $email ?: null, $address ?: null]
                );
                $accountCreated = true;
            }
        } elseif ($parentUserId > 0) {
            Database::execute(
                "UPDATE nguoi_dung SET ho_va_ten=COALESCE(NULLIF(?, ''), ho_va_ten), moi_quan_he=COALESCE(NULLIF(?, ''), moi_quan_he), so_cccd=COALESCE(NULLIF(?, ''), so_cccd), email_lien_he=COALESCE(NULLIF(?, ''), email_lien_he), dia_chi=COALESCE(NULLIF(?, ''), dia_chi) WHERE ma_nguoi_dung_id=?",
                [$parentName, $relation, $parentCccd, $email, $address, $parentUserId]
            );
            WorkflowStore::patchMeta('wf_user_' . $parentUserId, array_filter([
                'relation' => $relation,
                'address' => $address,
                'cccd' => $parentCccd,
            ], fn($v) => $v !== ''));
        }

        $commonPayload = [
            'name' => $childName,
            'dob' => $dobIso,
            'gender' => $gender,
            'guardian' => $parentName,
            'guardian_phone' => $phone,
            'parent_user_id' => $parentUserId,
            'national_id' => $nationalId,
            'ghi_chu_ho_so' => $ghiChuHoSo,
            'parent_relation' => $relation,
            'email' => $email,
            'address' => $address,
            'parent_cccd' => $parentCccd,
        ];

        $savedPatient = null;
        if ($relinkPatientId > 0) {
            $oldPatId = $patientId;
            if ($apptId > 0) {
                $grp = (string)Database::fetchValue("SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?", [$apptId]);
                if ($grp !== '') {
                    Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_nhom_dat_lich = ?", [$relinkPatientId, $grp]);
                } else {
                    Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_phieu_hen_id = ?", [$relinkPatientId, $apptId]);
                }
            }
            if ($oldPatId > 0 && $oldPatId !== $relinkPatientId && WorkflowStore::isPlaceholderPatient($oldPatId)) {
                try {
                    Database::execute("DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$oldPatId]);
                    WorkflowStore::deleteMeta('wf_pat_' . $oldPatId);
                } catch (Throwable $e) {
                }
            }
            $savedPatient = PatientModel::update($relinkPatientId, $commonPayload, false);
        } elseif ($patientId > 0 && WorkflowStore::isPlaceholderPatient($patientId)) {
            WorkflowStore::promotePlaceholderPatient($patientId, $commonPayload + ['parent_name' => $parentName, 'phone' => $phone]);
            $savedPatient = PatientModel::update($patientId, $commonPayload, false);
        } elseif ($mode === 'edit' && $patientId > 0) {
            $savedPatient = PatientModel::update($patientId, $commonPayload, false);
        } else {
            $savedPatient = PatientModel::create($commonPayload, false);
            if (!empty($savedPatient['id']) && $apptId > 0) {
                $grp = (string)Database::fetchValue("SELECT ma_nhom_dat_lich FROM phieu_hen_kham WHERE ma_phieu_hen_id = ?", [$apptId]);
                if ($grp !== '') {
                    Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_nhom_dat_lich = ?", [(int)$savedPatient['id'], $grp]);
                } else {
                    Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_phieu_hen_id = ?", [(int)$savedPatient['id'], $apptId]);
                }
            }
        }

        if (!empty($savedPatient['error'])) {
            jsonResponse([
                'success' => false,
                'code' => $savedPatient['code'] ?? 'LOI_DU_LIEU',
                'message' => $savedPatient['error'],
                'duplicates' => $savedPatient['duplicates'] ?? [],
            ], 422);
        }
        if ($apptId > 0) {
            $ds_id_nhom = $this->lay_danh_sach_id_nhom_lich_hen($apptId);
            foreach ($ds_id_nhom as $id_lich_nhom) {
                Database::execute(
                    "UPDATE phieu_hen_kham SET ho_ten_nguoi_giam_ho = ?, so_dien_thoai_dat = ?, ma_tai_khoan_phu_huynh = COALESCE(?, ma_tai_khoan_phu_huynh), thoi_diem_cap_nhat = ? WHERE ma_phieu_hen_id = ?",
                    [$parentName, $phone, $parentUserId > 0 ? $parentUserId : null, date('Y-m-d H:i:s'), $id_lich_nhom]
                );
                WorkflowStore::patchMeta('wf_appt_' . $id_lich_nhom, [
                    'is_placeholder_child' => false,
                    'guest_parent_name' => $parentName,
                    'guest_phone' => $phone,
                    'guest_child_name' => $childName,
                    'guest_child_dob' => $dobIso,
                    'guest_child_gender' => $gender,
                    'guest_child_national_id' => $nationalId,
                ]);
            }
        }
        WorkflowStore::bumpSyncTick('fixed_profile_saved');

        jsonResponse([
            'success' => true,
            'message' => 'Đã lưu hồ sơ cố định thành công!'
                . ($accountCreated ? ' Đã cấp kèm tài khoản Phụ huynh (SĐT ' . $phone . ' / mật khẩu mặc định 123456).' : '')
                . $canh_bao_tai_khoan,
            'patient' => $savedPatient,
            'account_created' => $accountCreated,
        ]);
    }

    /**
     * Form LT-09: Nhập chỉ số sinh hiệu theo lượt khám (4 trường nền + chỉ số động Admin) & đẩy chính thức vào [CHỜ KHÁM]
     */
    public function complete_checkin_vitals()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $apptDbId = (int)($_POST['appointment_db_id'] ?? 0);
        $weight = trim((string)($_POST['weight'] ?? ''));
        $height = trim((string)($_POST['height'] ?? ''));
        $temp = trim((string)($_POST['temp'] ?? ''));
        $symptoms = trim((string)($_POST['symptoms'] ?? ''));
        $notes = trim((string)($_POST['customer_note'] ?? $_POST['notes'] ?? ''));
        $receptionNote = trim((string)($_POST['reception_note'] ?? ''));
        $familyGroup = trim((string)($_POST['family_group'] ?? ''));
        $actionMode = trim((string)($_POST['action_mode'] ?? ''));

        $pat = $patientId > 0 ? PatientModel::find($patientId) : null;
        if (!$pat || !WorkflowStore::isChildProfileComplete($pat)) {
            jsonResponse([
                'success' => false,
                'needs_lt08' => true,
                'message' => 'Hồ sơ bé chưa đầy đủ thông tin cố định (Tên bé, Ngày sinh). Vui lòng hoàn thiện hồ sơ ở Form LT-08 trước.',
            ], 422);
        }

        // Thu thập các chỉ số đo mở rộng theo cấu hình Admin (chi_so_mo_rong[ma_chi_so])
        $chiSoMoRongInput = [];
        if (isset($_POST['chi_so_mo_rong']) && is_array($_POST['chi_so_mo_rong'])) {
            $chiSoMoRongInput = $_POST['chi_so_mo_rong'];
        } else {
            // Tương thích nếu form gửi trực tiếp theo mã chỉ số (nhip_tim, huyet_ap, nhip_tho...)
            foreach (['nhip_tim', 'huyet_ap', 'nhip_tho', 'pulse', 'resp'] as $legacyKey) {
                if (isset($_POST[$legacyKey]) && trim((string)$_POST[$legacyKey]) !== '') {
                    $mapped = match ($legacyKey) {
                        'pulse' => 'nhip_tim',
                        'resp' => 'nhip_tho',
                        default => $legacyKey,
                    };
                    $chiSoMoRongInput[$mapped] = trim((string)$_POST[$legacyKey]);
                }
            }
        }

        $pickedDoctors = [];
        foreach ((array)($_POST['doctors'] ?? []) as $dn) {
            $dn = trim((string)$dn);
            if ($dn !== '' && !in_array($dn, $pickedDoctors, true)) {
                $pickedDoctors[] = $dn;
            }
        }
        if (empty($pickedDoctors) && !empty($_POST['doctor'])) {
            $dRaw = trim((string)$_POST['doctor']);
            if ($dRaw !== '' && !str_contains(mb_strtolower($dRaw, 'UTF-8'), 'chưa gán') && !str_contains(mb_strtolower($dRaw, 'UTF-8'), 'tự sắp xếp')) {
                $pickedDoctors[] = $dRaw;
            }
        }
        $ngay_hom_nay = date('Y-m-d');
        $gio_hien_tai = date('H:i');
        foreach ($pickedDoctors as $dn) {
            $ho_so_bs = AppointmentModel::resolveDoctorProfile($dn);
            if ($ho_so_bs && DoctorModel::isDoctorOffOnDate($ho_so_bs, $ngay_hom_nay, $gio_hien_tai)) {
                jsonResponse(['success' => false, 'doctor_off' => true, 'message' => "Bác sĩ {$ho_so_bs['name']} đang tạm nghỉ trực. Vui lòng chọn bác sĩ thay thế."], 422);
            }
        }
        if (empty($pickedDoctors)) {
            $avail = DoctorModel::available();
            if (empty($avail)) {
                jsonResponse(['success' => false, 'code' => 'KHONG_CO_BAC_SI_TRUC', 'message' => 'Hiện không có bác sĩ trực khả dụng.'], 422);
            }
            jsonResponse([
                'success' => false,
                'code' => 'CHUA_CHON_BAC_SI',
                'message' => 'Vui lòng chọn ít nhất 1 bác sĩ phụ trách trước khi xác nhận tiếp nhận.',
            ], 422);
        }

        $matchedAppt = $apptDbId > 0 ? AppointmentModel::find($apptDbId) : null;
        if ($matchedAppt && $actionMode === 'convert_to_today') {
            Database::execute("UPDATE phieu_hen_kham SET ngay_hen_kham=?, ly_do_uu_tien='Khách đổi sang khám sớm hôm nay' WHERE ma_phieu_hen_id=?", [date('Y-m-d'), $matchedAppt['db_id']]);
            $matchedAppt = AppointmentModel::find($matchedAppt['db_id']);
        }

        $checkinType = $matchedAppt
            ? ($matchedAppt['channel_label'] ?? 'Có lịch hẹn')
            : 'Khám tại quầy';

        $res = QueueModel::checkIn([
            'patient_id' => (int)$pat['id'],
            'patient_name' => $pat['name'],
            'phone' => $pat['phone'],
            'parent_name' => $pat['guardian'],
            'appointment_db_id' => $matchedAppt ? (int)$matchedAppt['db_id'] : null,
            'appointment_type' => $matchedAppt['appointment_type'] ?? 'Khám thường',
            'doctors' => $pickedDoctors,
            'type' => $checkinType,
            'weight' => $weight,
            'height' => $height,
            'temp' => $temp,
            'chi_so_mo_rong' => $chiSoMoRongInput,
            'symptoms' => $symptoms,
            'reception_note' => $receptionNote,
            'customer_note' => $notes !== '' ? $notes : ($matchedAppt['customer_note'] ?? ''),
            'family_group' => $familyGroup,
            'staff_actor' => $this->staffActorName(),
        ]);
        if (!empty($res['error'])) {
            jsonResponse([
                'success' => false,
                'message' => $res['error'],
                'loi_theo_truong' => $res['loi_theo_truong'] ?? [],
            ], 422);
        }
        jsonResponse([
            'success' => true,
            'message' => 'Hoàn tất tiếp nhận! Bé đã vào Danh sách [Chờ khám] gửi tới ' . implode(', ', $pickedDoctors) . '.',
            'data' => $res,
        ]);
    }

    /**
     * Tác dụng: Khôi phục lịch hẹn ở trạng thái Khách vắng mặt quay lại bước tiếp nhận tại quầy (Form LT-08/LT-09).
     * Logic chạy:
     *   1. Tìm lịch hẹn và kiểm tra bắt buộc đang ở trạng thái khach_vang_mat (chặn ghi đè lịch đang khám / đã hoàn tất).
     *   2. Đổi ngày hẹn về hôm nay, đưa trang_thai_lich_hen về DA_XAC_NHAN, xóa lý do hủy và gắn cờ rechecked_at để bộ quét vắng mặt không quét ngược lại trong ngày.
     *   3. Đồng bộ cho cả nhóm lịch (nếu lịch nhiều bác sĩ) và trả về thông tin hồ sơ bé để Frontend mở đúng Form LT-08 hoặc LT-09.
     * Các biến chính:
     *   - $ma_lich: ID hoặc mã phiếu hẹn cần tiếp nhận lại.
     *   - $lich_hen: Thông tin lịch hẹn tìm được.
     *   - $ds_id_nhom: Danh sách ID chân lịch cùng nhóm (nếu có).
     *   - $lich_sau_cap_nhat: Lịch hẹn sau khi khôi phục.
     *   - $ho_so_be: Hồ sơ bệnh nhi gắn với lịch hẹn.
     */
    public function walkin_no_show_recheck()
    {
        $ma_lich = trim((string)($_POST['id'] ?? ''));
        $queueRef = trim((string)($_POST['queue_id'] ?? ($_POST['queue_number'] ?? '')));
        $qRow = $queueRef !== '' ? QueueModel::find($queueRef) : null;
        if ($ma_lich === '' && $qRow && !empty($qRow['appointment_id'])) {
            $ma_lich = (string)$qRow['appointment_id'];
        }

        $ngay_hom_nay = date('Y-m-d');
        $thoi_diem_hien_tai = date('Y-m-d H:i:s');

        // Trường hợp 1: Hủy lượt vãng lai thuần túy (không gắn ma_phieu_hen_id)
        if ($ma_lich === '' && $qRow) {
            if (($qRow['status'] ?? '') !== 'cancelled') {
                jsonResponse(['success' => false, 'message' => 'Chỉ có thể Tiếp nhận lại lượt đang ở trạng thái [Đã hủy lượt].'], 422);
            }
            Database::execute(
                "DELETE FROM hang_doi_kham_benh WHERE ma_hang_doi_id=? AND trang_thai='cancelled'",
                [(int)$qRow['id']]
            );
            $ho_so_be = PatientModel::find($qRow['patient_id'] ?? 0);
            WorkflowStore::bumpSyncTick('no_show_recheck');
            jsonResponse([
                'success' => true,
                'message' => 'Đã khôi phục lượt đã hủy sang bước Tiếp nhận & đo sinh hiệu.',
                'appointment' => [
                    'db_id' => 0,
                    'doctor' => (string)($qRow['doctor'] ?? ''),
                    'doctors_list' => $qRow['doctors_list'] ?? (!empty($qRow['doctor']) ? [$qRow['doctor']] : []),
                    'reason' => (string)($qRow['symptoms'] ?? ''),
                    'notes' => (string)($qRow['notes'] ?? ''),
                ],
                'patient' => $ho_so_be,
                'needs_lt08' => empty($ho_so_be) || !WorkflowStore::isChildProfileComplete($ho_so_be),
            ]);
        }

        // Trường hợp 2: Lịch hẹn (Vắng mặt / Đã hủy / Đã hủy lượt)
        $lich_hen = AppointmentModel::find($ma_lich);
        if (!$lich_hen) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy lịch hẹn cần tiếp nhận lại.'], 404);
        }
        if (!in_array($lich_hen['workflow_status'] ?? '', ['khach_vang_mat', 'da_huy_luot', 'da_huy'], true)) {
            jsonResponse(['success' => false, 'message' => 'Chỉ có thể Tiếp nhận lại đối với lịch ở trạng thái [Vắng mặt], [Đã hủy lượt] hoặc [Đã hủy].'], 422);
        }
        $ds_id_nhom = $this->lay_danh_sach_id_nhom_lich_hen((int)$lich_hen['db_id']);

        foreach ($ds_id_nhom as $id_phieu_con) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ngay_hen_kham=?, trang_thai_lich_hen='DA_XAC_NHAN', ly_do_huy=NULL, thoi_diem_huy=NULL, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$ngay_hom_nay, $thoi_diem_hien_tai, $id_phieu_con]
            );
            Database::execute(
                "DELETE FROM hang_doi_kham_benh WHERE ma_phieu_hen_id=? AND trang_thai='cancelled'",
                [$id_phieu_con]
            );
            WorkflowStore::patchMeta('wf_appt_' . $id_phieu_con, [
                'no_show' => false,
                'cancelled_from_queue' => false,
                'arrived_at' => '',
                'rechecked_at' => $thoi_diem_hien_tai,
                'vitals_completed' => false,
            ]);
        }
        if ($qRow && !empty($qRow['id'])) {
            Database::execute(
                "DELETE FROM hang_doi_kham_benh WHERE ma_hang_doi_id=? AND trang_thai='cancelled'",
                [(int)$qRow['id']]
            );
        }
        WorkflowStore::bumpSyncTick('no_show_recheck');
        $lich_sau_cap_nhat = AppointmentModel::find($lich_hen['db_id']);
        $ho_so_be = PatientModel::find($lich_sau_cap_nhat['patient_id'] ?? 0);
        jsonResponse([
            'success' => true,
            'message' => 'Đã khôi phục lượt đã hủy sang bước Tiếp nhận quầy.',
            'appointment' => $lich_sau_cap_nhat,
            'patient' => $ho_so_be,
            'needs_lt08' => empty($ho_so_be) || !WorkflowStore::isChildProfileComplete($ho_so_be),
        ]);
    }

    public function mark_no_show()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        $res = AppointmentModel::cancel($id, 'Khách vắng mặt không đến theo lịch', [
            'no_show' => true,
            'actor' => 'staff',
            'staff_actor' => $this->staffActorName(),
        ]);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã chuyển vào tab Đã hủy (Khách vắng mặt).', 'data' => $res]);
    }

    public function sync_tick()
    {
        $since = (int)($_GET['since'] ?? 0);
        WorkflowStore::sweepNoShowAppointments();
        $state = WorkflowStore::getSyncState();
        if ($since > 0 && $since === (int)$state['tick']) {
            jsonResponse(['success' => true, 'changed' => false, 'tick' => $state['tick']]);
        }
        $payload = [
            'success' => true,
            'changed' => true,
            'tick' => $state['tick'],
            'updated_at' => $state['updated_at'],
        ];
        if (!empty($_GET['include_data'])) {
            $allAppts = AppointmentModel::all();
            $todayIso = date('Y-m-d');
            $payload['appointments'] = $allAppts;
            $payload['queueList'] = $this->enrichQueueWithInvoices(QueueModel::all());
            $payload['todayPendingAppointments'] = array_values(array_filter($allAppts, fn($a) => ($a['date_iso'] ?? '') === $todayIso && ($a['workflow_status'] ?? '') === 'chua_den'));
            $payload['noShowAppointments'] = array_values(array_filter($allAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat'));
        }
        jsonResponse($payload);
    }

    public function queue_list()
    {
        jsonResponse(['success' => true, 'data' => $this->enrichQueueWithInvoices(QueueModel::all())]);
    }

    public function appointments_list()
    {
        WorkflowStore::sweepNoShowAppointments();
        $all = AppointmentModel::all();
        $tab = trim((string)($_GET['tab'] ?? 'all')); // active | cancelled | all
        $q = trim((string)($_GET['q'] ?? ''));
        $specialty = trim((string)($_GET['specialty'] ?? ''));
        $trang = max(1, (int)($_GET['trang'] ?? 1));
        $soDong = max(1, min(50, (int)($_GET['so_dong_moi_trang'] ?? 15)));

        $filtered = array_values(array_filter($all, function ($a) use ($tab, $q, $specialty) {
            $wf = (string)($a['workflow_status'] ?? '');
            if ($tab === 'active' && !in_array($wf, ['da_dat_lich', 'chua_den'], true)) {
                return false;
            }
            if ($tab === 'cancelled' && $wf !== 'da_huy') {
                return false;
            }
            if ($specialty !== '' && mb_strtolower((string)($a['specialty'] ?? ''), 'UTF-8') !== mb_strtolower($specialty, 'UTF-8')) {
                return false;
            }
            if ($q !== '') {
                $qClean = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($q);
                $hay = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(
                    ($a['patient'] ?? '') . ' ' . ($a['parent_name'] ?? '') . ' ' . ($a['phone'] ?? '') . ' ' . ($a['doctor'] ?? '')
                );
                if (!str_contains($hay, $qClean)) {
                    return false;
                }
            }
            return true;
        }));

        if (isset($_GET['trang']) || isset($_GET['so_dong_moi_trang'])) {
            $pt = BoKiemTraDuLieu::chuan_hoa_phan_trang($trang, $soDong, count($filtered));
            $pageItems = array_slice($filtered, $pt['vi_tri_bat_dau'], $pt['so_dong_moi_trang']);
            foreach ($pageItems as $i => &$row) {
                $row['stt_dong'] = $pt['vi_tri_bat_dau'] + $i + 1;
            }
            unset($row);
            jsonResponse([
                'success' => true,
                'ma_ket_qua' => empty($pageItems) ? 'DANH_SACH_RONG' : 'THANH_CONG',
                'data' => $pageItems,
                'phan_trang' => $pt,
            ]);
        }
        jsonResponse(['success' => true, 'data' => $filtered]);
    }

    public function patient_history()
    {
        $sdt_tho = trim((string)($_GET['phone'] ?? $_POST['phone'] ?? ''));
        if ($sdt_tho === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu số điện thoại để tra cứu.'], 422);
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($sdt_tho, false);
        $phone = ($kt_sdt['hop_le'] && !empty($kt_sdt['gia_tri'])) ? (string)$kt_sdt['gia_tri'] : $sdt_tho;
        $invoices = InvoiceModel::byPhone($phone);
        $dispensing = DispensingModel::byPhone($phone);
        $visitCount = count($invoices);
        $totalSpent = array_sum(array_map(fn($i) => $i['status'] === 'paid' ? max(0.0, $i['total'] - $i['refund_amount']) : 0, $invoices));
        $medicineCount = count(array_filter($dispensing, fn($d) => $d['status'] === 'dispensed'));

        jsonResponse([
            'success' => true,
            'invoices' => $invoices,
            'dispensing' => $dispensing,
            'stats' => ['visit_count' => $visitCount, 'total_spent' => $totalSpent, 'medicine_count' => $medicineCount],
        ]);
    }

    public function queue_confirm()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::confirm($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã xác nhận bé có mặt.', 'data' => $result]);
    }

    public function queue_call()
    {
        $number = trim((string)($_POST['number'] ?? ''));
        $result = QueueModel::callPatient($number, $this->staffActorName());
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã phát loa gọi bệnh nhi ' . ($result['patient_name'] ?? '') . ' vào khám.', 'data' => $result]);
    }

    public function queue_start()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::start($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã chuyển trạng thái Đang khám.', 'data' => $result]);
    }

    public function queue_complete()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::complete($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hoàn thành ca khám.', 'data' => $result]);
    }

    public function queue_cancel()
    {
        $number = trim($_POST['number'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $result = QueueModel::cancel($number, $reason !== '' ? $reason : null, $this->staffActorName());
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hủy lượt khám & khóa hiển thị trên màn hình bác sĩ.', 'data' => $result]);
    }

    public function queue_assign_room()
    {
        $number = trim($_POST['number'] ?? '');
        $room = trim($_POST['room'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($room === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn buồng khám mới.'], 422);
        }
        $result = QueueModel::assignRoom($number, $room, $doctor !== '' ? $doctor : null);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã điều chuyển lượt khám sang ' . $room, 'data' => $result]);
    }

    public function queue_reassign_doctor()
    {
        $number = trim((string)($_POST['number'] ?? ''));
        $scope = trim((string)($_POST['scope'] ?? 'single'));
        $oldDoctor = trim((string)($_POST['old_doctor'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));
        $doctors = $_POST['doctors'] ?? [];
        if (!is_array($doctors)) {
            $doctors = [$doctors];
        }
        $singleDoctor = trim((string)($_POST['doctor'] ?? ''));
        if (empty($doctors) && $singleDoctor !== '') {
            $doctors = [$singleDoctor];
        }
        $doctors = array_values(array_unique(array_filter(array_map('trim', $doctors), fn($d) => $d !== '')));
        if (empty($doctors)) {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 bác sĩ mới.'], 422);
        }
        if ($scope === 'all_for_doctor' && $oldDoctor !== '') {
            $moved = 0;
            foreach (QueueModel::all(['status' => 'waiting']) as $q) {
                $qDocs = !empty($q['doctors_list']) ? $q['doctors_list'] : [$q['doctor'] ?? ''];
                $matchesOld = false;
                foreach ($qDocs as $qd) {
                    if (ClinicService::isSameDoctor((string)$qd, $oldDoctor)) {
                        $matchesOld = true;
                        break;
                    }
                }
                if ($matchesOld) {
                    $r = QueueModel::reassignDoctors($q['number'], $doctors, $reason !== '' ? $reason : 'Điều phối đổi bác sĩ hàng loạt');
                    if (empty($r['error'])) $moved++;
                }
            }
            jsonResponse(['success' => true, 'message' => "Đã chuyển {$moved} lượt đang chờ của {$oldDoctor} sang: " . implode(', ', $doctors)]);
        }
        $result = QueueModel::reassignDoctors($number, $doctors, $reason);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã chuyển lượt khám sang: ' . implode(', ', $doctors), 'data' => $result]);
    }

    public function assign_room()
    {
        $roomId = trim($_POST['room_id'] ?? '');
        $doctorName = trim($_POST['doctor_name'] ?? '');
        if ($roomId === '' || $doctorName === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn phòng khám và bác sĩ phụ trách.'], 422);
        }
        $result = RoomModel::assignDoctor($roomId, $doctorName);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã phân công ' . $doctorName . ' cho ' . ($result['name'] ?? ('phòng ' . $roomId)), 'data' => $result]);
    }

    /**
     * Tác dụng: Cập nhật trạng thái trực của bác sĩ (sẵn sàng / đang khám / tạm nghỉ kèm khoảng thời gian nghỉ).
     * Logic chạy:
     *   1. Đọc mã bác sĩ, trạng thái mới và thông tin thời gian/lý do nghỉ (nếu chuyển sang tạm nghỉ).
     *   2. Chuẩn hóa ngày nghỉ YYYY-MM-DD sang DATETIME trọn ngày (00:00:00 -> 23:59:59).
     *   3. Gọi DoctorModel::setStatus() và trả kết quả JSON.
     * Các biến chính:
     *   - $ma_bac_si: ID bác sĩ cần đổi trạng thái.
     *   - $trang_thai: Trạng thái đích (available / busy / off).
     *   - $nghi_tu, $nghi_den: Mốc bắt đầu và kết thúc nghỉ dạng DATETIME (tùy chọn).
     *   - $ly_do_nghi: Lý do nghỉ ca (tùy chọn).
     */
    public function set_doctor_status()
    {
        $ma_bac_si = trim((string)($_POST['doctor_id'] ?? ''));
        $trang_thai = trim((string)($_POST['status'] ?? ''));
        $nghi_tu_tho = trim((string)($_POST['nghi_tu'] ?? $_POST['date_from'] ?? ''));
        $nghi_den_tho = trim((string)($_POST['nghi_den'] ?? $_POST['date_to'] ?? ''));
        $ly_do_nghi = trim((string)($_POST['ly_do_nghi'] ?? $_POST['reason'] ?? ''));

        $nghi_tu = null;
        $nghi_den = null;
        if ($nghi_tu_tho !== '') {
            $ngay_tu = ClinicService::toIsoDate($nghi_tu_tho);
            $nghi_tu = str_contains($nghi_tu_tho, ':') ? $nghi_tu_tho : ($ngay_tu ? ($ngay_tu . ' 00:00:00') : null);
        }
        if ($nghi_den_tho !== '') {
            $ngay_den = ClinicService::toIsoDate($nghi_den_tho);
            $nghi_den = str_contains($nghi_den_tho, ':') ? $nghi_den_tho : ($ngay_den ? ($ngay_den . ' 23:59:59') : null);
        } elseif ($nghi_tu !== null) {
            $nghi_den = substr($nghi_tu, 0, 10) . ' 23:59:59';
        }

        $ket_qua = DoctorModel::setStatus($ma_bac_si, $trang_thai, $nghi_tu, $nghi_den, $ly_do_nghi !== '' ? $ly_do_nghi : null);
        if (isset($ket_qua['error'])) {
            jsonResponse(['success' => false, 'message' => $ket_qua['error']], 422);
        }
        WorkflowStore::bumpSyncTick('doctor_status_changed');
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật trạng thái: ' . $ket_qua['status_text'], 'data' => $ket_qua]);
    }

    public function create_appointment()
    {
        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($_POST['phone'] ?? ''));
        if (!$chkPhone['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkPhone['loi']], 422);
        }
        $phone = $chkPhone['gia_tri'];

        $parentNameRaw = trim((string)($_POST['parent_name'] ?? ''));
        if ($parentNameRaw !== '') {
            $chkParent = BoKiemTraDuLieu::kiem_tra_ho_ten($parentNameRaw, 'Họ tên phụ huynh');
            if (!$chkParent['hop_le']) {
                jsonResponse(['success' => false, 'message' => $chkParent['loi']], 422);
            }
            $parentName = $chkParent['gia_tri'];
        } else {
            $parentName = '';
        }

        $patientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
        $childName = trim((string)($_POST['patient'] ?? ''));
        $dobInput = trim((string)($_POST['dob'] ?? ''));
        if ($childName !== '' && !str_contains(mb_strtolower($childName, 'UTF-8'), 'chưa có thông tin bé')) {
            $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten($childName, 'Họ tên bé', false);
            if (!$kt_ten_be['hop_le']) {
                jsonResponse(['success' => false, 'message' => $kt_ten_be['loi']], 422);
            }
            $childName = (string)$kt_ten_be['gia_tri'];
        }
        if ($dobInput !== '') {
            $kt_ngay_sinh = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($dobInput);
            if (!$kt_ngay_sinh['hop_le']) {
                jsonResponse(['success' => false, 'message' => $kt_ngay_sinh['loi']], 422);
            }
            $dobInput = (string)$kt_ngay_sinh['gia_tri'];
        }
        // Tự khớp hồ sơ bé theo SĐT + Tên bé nếu nhân viên gõ tay thay vì bấm chọn từ danh sách tìm kiếm
        if ($patientId <= 0 && $childName !== '' && !str_contains(mb_strtolower($childName, 'UTF-8'), 'chưa có thông tin bé')) {
            $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($childName);
            foreach (PatientModel::childrenOf($phone) as $be_da_co) {
                if (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$be_da_co['name']) === $ten_be_kd) {
                    $patientId = (int)$be_da_co['id'];
                    break;
                }
            }
        }
        $specialty = trim((string)($_POST['specialty'] ?? ''));
        $date = trim((string)($_POST['date'] ?? ''));
        $time = trim((string)($_POST['time'] ?? ''));
        $channel = trim((string)($_POST['type'] ?? '')) ?: 'Tại quầy';
        $maLuotKhamTruoc = (int)($_POST['ma_luot_kham_truoc'] ?? 0);

        $doctors = (array)($_POST['doctors'] ?? []);
        if (empty($doctors) && !empty($_POST['doctor_ids']) && is_array($_POST['doctor_ids'])) {
            $doctors = $_POST['doctor_ids'];
        }
        if (empty($doctors) && !empty($_POST['doctor'])) {
            $dRaw = trim((string)$_POST['doctor']);
            if ($dRaw !== '' && strtolower($dRaw) !== 'any' && !str_contains(mb_strtolower($dRaw, 'UTF-8'), 'tự sắp xếp')) {
                $doctors = [$dRaw];
            }
        }
        $doctors = array_values(array_filter(array_map('trim', $doctors), fn($d) => $d !== '' && strtolower($d) !== 'any'));

        if ($date === '' || $time === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Ngày khám và Khung giờ dự kiến.'], 422);
        }

        // Bỏ chọn Loại lịch hẹn & Ghi đè: tự suy luận theo số bác sĩ được chọn (bỏ trống = Khám thường)
        $hinhThucDb = !empty($doctors) ? 'DICH_DANH_BAC_SI' : 'KHAM_THUONG';

        $resolvedDocs = WorkflowStore::resolveDoctorListFromInput($doctors);
        $dateIsoCheck = ClinicService::toIsoDate($date) ?: date('Y-m-d');
        foreach ($resolvedDocs as $rd) {
            if (DoctorModel::isDoctorOffOnDate($rd, $dateIsoCheck, $time)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $rd['name'] . ' hiện đang tạm nghỉ vào ngày/ca này. Vui lòng chọn bác sĩ khác.'], 422);
            }
        }

        // Kiểm tra khóa ca: nếu ca đang diễn ra/đã hết -> trả kèm số ca chờ từng BS để nhân viên tư vấn
        $shiftKeyCheck = WorkflowStore::detectShiftKey($time);
        $shiftLockCheck = WorkflowStore::isShiftLockedForDate($dateIsoCheck, $shiftKeyCheck);
        if (!empty($shiftLockCheck['locked'])) {
            jsonResponse([
                'success' => false,
                'ma_ket_qua' => $shiftLockCheck['code'] ?? 'CA_DANG_DIEN_RA',
                'message' => $shiftLockCheck['reason'],
                'so_ca_cho_theo_bac_si' => $this->buildDoctorWaitCounts(),
            ], 422);
        }

        // Nếu bé đã có hồ sơ thật và đang có lịch mở: chặn ngay nếu đã tiếp nhận, ngược lại bật popup xác nhận đổi lịch
        if ($patientId > 0 && !WorkflowStore::isPlaceholderPatient($patientId)) {
            $open = WorkflowStore::findOpenAppointmentsForChild($patientId);
            if (!empty($open)) {
                $existing = $open[0];
                if (!empty($existing['is_checked_in'])) {
                    jsonResponse([
                        'success' => false,
                        'ma_ket_qua' => 'BE_DANG_TAI_PHONG_KHAM',
                        'message' => "Bé {$existing['child_name']} hiện đã được tiếp nhận / đang chờ khám tại phòng khám hôm nay. Không thể tạo hoặc đổi lịch hẹn mới.",
                    ], 422);
                }
                if (empty($_POST['confirm_replace'])) {
                    jsonResponse([
                        'success' => false,
                        'conflict' => true,
                        'ma_ket_qua' => 'TRUNG_LICH_BE',
                        'existing' => $existing,
                        'message' => "Bé {$existing['child_name']} hiện đã có lịch hẹn vào ngày {$existing['date']} ({$existing['slot_label']}). Bạn có muốn đổi lịch hiện tại sang ngày/giờ mới không?",
                    ], 200);
                }
                $res = AppointmentModel::reschedule((int)$existing['id'], $date, $time, [
                    'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : array_column($resolvedDocs, 'id'),
                    'appointment_type' => AppointmentModel::formatHinhThucKham($hinhThucDb),
                    'specialty' => $specialty,
                    'notes' => trim((string)($_POST['notes'] ?? '')),
                    'staff_actor' => $this->staffActorName(),
                ]);
                if (!empty($res['error'])) {
                    jsonResponse(['success' => false, 'message' => $res['error']], 422);
                }
                jsonResponse(['success' => true, 'replaced' => true, 'message' => 'Đã cập nhật lại lịch hẹn cho bé!', 'data' => $res]);
            }
        }

        $notes = trim((string)($_POST['notes'] ?? ''));
        $tempWeightNote = trim((string)($_POST['temp_weight_note'] ?? ''));
        if ($tempWeightNote !== '') {
            $notes = trim($notes . ($notes !== '' ? ' · ' : '') . 'Cân nặng khai báo đặt lịch: ' . $tempWeightNote . ' kg');
        }
        $forceOverride = false;
        $overrideReason = '';

        $result = AppointmentModel::createBookingGroup([
            'patient_id' => $patientId,
            'allow_placeholder' => ($patientId <= 0),
            'patient' => $childName,
            'parent_name' => $parentName,
            'phone' => $phone,
            'dob' => $dobInput,
            'gender' => trim((string)($_POST['gender'] ?? 'Nam')),
            'national_id' => trim((string)($_POST['national_id'] ?? '')),
            'ghi_chu_ho_so' => trim((string)($_POST['ghi_chu_ho_so'] ?? '')),
            'parent_relation' => trim((string)($_POST['relation'] ?? 'Cha/Mẹ')),
            'address' => trim((string)($_POST['address'] ?? '')),
            'parent_cccd' => trim((string)($_POST['parent_cccd'] ?? '')),
            'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : array_column($resolvedDocs, 'id'),
            'specialty' => $specialty,
            'date' => $date,
            'time' => $time,
            'channel_label' => $channel,
            'appointment_type' => AppointmentModel::formatHinhThucKham($hinhThucDb),
            'ma_luot_kham_truoc' => $maLuotKhamTruoc > 0 ? $maLuotKhamTruoc : null,
            'reason' => trim((string)($_POST['reason'] ?? '')),
            'notes' => $notes,
            'booked_by_staff' => true,
            'force_override' => $forceOverride,
            'override_reason' => $overrideReason,
            'staff_actor' => $this->staffActorName(),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã tạo lịch hẹn thành công!', 'data' => $result]);
    }

    public function cancel_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $result = AppointmentModel::cancel($id, $reason !== '' ? $reason : null, [
            'actor' => 'staff',
            'staff_actor' => $this->staffActorName(),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hủy lịch hẹn thành công.', 'data' => $result]);
    }

    public function bulk_cancel_appointments()
    {
        $ids = (array)($_POST['ids'] ?? []);
        if (is_string($_POST['ids'] ?? null)) {
            $ids = array_filter(explode(',', $_POST['ids']));
        }
        $ids = array_values(array_filter($ids, fn($x) => trim((string)$x) !== ''));
        if (empty($ids)) {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 lịch hẹn cần hủy hàng loạt.'], 422);
        }
        $reason = trim((string)($_POST['reason'] ?? 'Lịch ảo / spam / không liên lạc được'));
        $res = AppointmentModel::bulkCancel($ids, $reason, [
            'actor' => 'staff',
            'staff_actor' => $this->staffActorName(),
        ]);
        if (empty($res['ok']) || (int)($res['count'] ?? 0) === 0) {
            jsonResponse([
                'success' => false,
                'message' => $res['error'] ?? 'Không có lịch hẹn hợp lệ nào có thể hủy trong danh sách đã chọn.',
            ], 422);
        }
        jsonResponse(['success' => true, 'message' => "Đã hủy {$res['count']} lịch hẹn đã chọn.", 'count' => $res['count']]);
    }

    public function restore_appointment()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        $newDate = trim((string)($_POST['date'] ?? ''));
        $newTime = trim((string)($_POST['time'] ?? ''));
        $notes = array_key_exists('notes', $_POST) ? trim((string)$_POST['notes']) : null;
        $opts = ['staff_actor' => $this->staffActorName()];
        if ($notes !== null) {
            $opts['notes'] = $notes;
        }
        $res = AppointmentModel::restore($id, $newDate !== '' ? $newDate : null, $newTime !== '' ? $newTime : null, $opts);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hoàn tác / đặt lại lịch hẹn thành công!', 'data' => $res]);
    }

    public function reschedule_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $date = trim($_POST['date'] ?? '');
        $time = trim($_POST['time'] ?? '');
        $result = AppointmentModel::reschedule($id, $date, $time, ['staff_actor' => $this->staffActorName()]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã dời lịch hẹn sang ' . ($result['date'] ?? $date) . ' ' . ($result['time_range'] ?? $time), 'data' => $result]);
    }

    /**
     * Tác dụng: Cập nhật thông tin lịch hẹn từ Modal Chỉnh Sửa tại quầy Lễ tân (Form LT-02).
     * Logic chạy:
     *   1. Kiểm tra bác sĩ đích theo đúng ngày/giờ hẹn mới (dùng isDoctorOffOnDate thay vì trạng thái cố định hôm nay).
     *   2. Chỉ gửi appointment_type khi Frontend truyền rõ; để trống cho AppointmentModel::update() tự bảo toàn loại lịch Tái khám (TAI_KHAM).
     *   3. Lưu cập nhật và trả JSON phản hồi.
     * Các biến chính:
     *   - $ma_lich: ID hoặc mã phiếu hẹn cần sửa.
     *   - $bac_si: Tên bác sĩ được chọn (hoặc 'any' nếu tự sắp xếp).
     *   - $ngay_hen, $gio_hen: Ngày và giờ khám mới gửi lên từ form.
     *   - $du_lieu_cap_nhat: Mảng dữ liệu gửi sang AppointmentModel::update().
     */
    public function update_appointment()
    {
        $ma_lich = trim((string)($_POST['id'] ?? ''));
        $bac_si = trim((string)($_POST['doctor'] ?? ''));
        $ngay_hen = trim((string)($_POST['date'] ?? ''));
        $gio_hen = trim((string)($_POST['time'] ?? ''));

        $bo_trong_bac_si = ($bac_si === '' || strtolower($bac_si) === 'any' || str_contains(mb_strtolower($bac_si, 'UTF-8'), 'tự sắp xếp') || str_contains(mb_strtolower($bac_si, 'UTF-8'), 'chưa gán'));
        if (!$bo_trong_bac_si) {
            $ho_so_bs = AppointmentModel::resolveDoctorProfile($bac_si);
            $ngay_kiem_tra = ClinicService::toIsoDate($ngay_hen) ?: date('Y-m-d');
            if ($ho_so_bs && DoctorModel::isDoctorOffOnDate($ho_so_bs, $ngay_kiem_tra, $gio_hen !== '' ? $gio_hen : null)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $ho_so_bs['name'] . ' hiện đang tạm nghỉ vào ngày/ca này.'], 422);
            }
        }

        $loai_lich_gui_len = trim((string)($_POST['appointment_type'] ?? ''));
        $du_lieu_cap_nhat = [
            'patient' => trim((string)($_POST['patient'] ?? '')),
            'parent_name' => trim((string)($_POST['parent_name'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'dob' => trim((string)($_POST['dob'] ?? '')),
            'gender' => trim((string)($_POST['gender'] ?? '')),
            'specialty' => trim((string)($_POST['specialty'] ?? '')),
            'doctor' => $bac_si,
            'date' => $ngay_hen,
            'time' => $gio_hen,
            'reason' => trim((string)($_POST['reason'] ?? '')),
            'notes' => trim((string)($_POST['notes'] ?? '')),
            'staff_actor' => $this->staffActorName(),
        ];
        if ($loai_lich_gui_len !== '') {
            $du_lieu_cap_nhat['appointment_type'] = $loai_lich_gui_len;
        }
        if (array_key_exists('national_id', $_POST)) {
            $du_lieu_cap_nhat['national_id'] = trim((string)$_POST['national_id']);
        }
        $ket_qua = AppointmentModel::update($ma_lich, $du_lieu_cap_nhat);
        if (isset($ket_qua['error'])) {
            jsonResponse(['success' => false, 'code' => $ket_qua['code'] ?? null, 'message' => $ket_qua['error']], ($ket_qua['code'] ?? '') === 'SLOT_CONFLICT' ? 409 : 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật lịch hẹn thành công.', 'data' => $ket_qua]);
    }

    public function assign_appointment_doctor()
    {
        $id = trim($_POST['id'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        $result = AppointmentModel::assignDoctor($id, $doctor, [
            'force_override' => !empty($_POST['force_override']) && $_POST['force_override'] !== '0',
            'reason' => trim($_POST['reason'] ?? ''),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'code' => $result['code'] ?? null, 'message' => $result['error']], ($result['code'] ?? '') === 'SLOT_CONFLICT' ? 409 : 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã phân công cho ' . $result['doctor'] . ' (' . ($result['room'] ?? '') . ').', 'data' => $result]);
    }

    public function appointment_checkin()
    {
        $id = trim($_POST['id'] ?? '');
        $appt = AppointmentModel::find($id);
        if ($appt && !empty($appt['doctor_id']) && DoctorModel::isDoctorOffOnDate((int)$appt['doctor_id'], $appt['date_iso'] ?: date('Y-m-d'), $appt['time'] ?: null)) {
            jsonResponse(['success' => false, 'doctor_off' => true, 'message' => 'Bác sĩ ' . $appt['doctor'] . ' đang tạm nghỉ. Vui lòng đổi bác sĩ trước khi check-in.'], 422);
        }
        $result = AppointmentModel::markArrived($id, ['staff_actor' => $this->staffActorName()]);
        if (!empty($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        $pat = PatientModel::find($result['patient_id'] ?? 0);
        $needsLt08 = empty($pat) || !WorkflowStore::isChildProfileComplete($pat);
        $needsLt09 = empty($result['vitals_completed']);
        jsonResponse([
            'success' => true,
            'message' => ($needsLt08 || $needsLt09)
                ? 'Vui lòng hoàn tất hồ sơ và đo sinh hiệu để chuyển vào Chờ khám.'
                : 'Đã ghi nhận khách đến quầy (Chờ khám).',
            'data' => $result,
            'patient' => $pat,
            'needs_lt08' => $needsLt08,
            'needs_lt09' => $needsLt09,
        ]);
    }

    public function reassign_doctor()
    {
        $absentDoctor = trim((string)($_POST['absent_doctor'] ?? ''));
        $replacementDoctor = trim((string)($_POST['replacement_doctor'] ?? ''));
        $absentDoctorId = trim((string)($_POST['absent_doctor_id'] ?? ''));
        $scope = trim((string)($_POST['scope'] ?? 'all_upcoming'));
        $actionMode = trim((string)($_POST['reassign_action'] ?? 'reassign')); // reassign | reschedule | cancel
        $dateFrom = ClinicService::toIsoDate($_POST['date_from'] ?? '');
        $dateTo = ClinicService::toIsoDate($_POST['date_to'] ?? '');
        $absentReason = trim((string)($_POST['absent_reason'] ?? ''));
        $newDate = trim((string)($_POST['new_date'] ?? ''));
        $newTime = trim((string)($_POST['new_time'] ?? ''));
        $selectedIds = array_map('intval', array_filter((array)($_POST['selected_ids'] ?? [])));

        if ($absentDoctor === '' && $absentDoctorId !== '') {
            $docFound = DoctorModel::find($absentDoctorId);
            if ($docFound) $absentDoctor = (string)$docFound['name'];
        }
        if ($absentDoctor === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn bác sĩ đang nghỉ.'], 422);
        }
        $absProfile = ClinicService::resolveDoctorProfile($absentDoctor);
        if ($absentDoctorId === '' && !empty($absProfile['id'])) {
            $absentDoctorId = (string)$absProfile['id'];
        }
        $reschedDoctor = trim((string)($_POST['resched_doctor'] ?? ''));

        if ($actionMode === 'reassign') {
            if ($replacementDoctor === '') {
                jsonResponse(['success' => false, 'message' => 'Vui lòng chọn bác sĩ thay thế.'], 422);
            }
            if (ClinicService::isSameDoctor($absentDoctor, $replacementDoctor)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế phải khác bác sĩ đang tạm nghỉ.'], 422);
            }
            if (ClinicService::isDoctorOff($replacementDoctor)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế đang ở trạng thái tạm nghỉ.'], 422);
            }
        } elseif ($actionMode === 'reschedule') {
            if ($newDate === '' || $newTime === '') {
                jsonResponse(['success' => false, 'message' => 'Vui lòng chọn ngày mới và khung giờ mới để dời lịch.'], 422);
            }
            if ($reschedDoctor !== '') {
                $rDocProf = ClinicService::resolveDoctorProfile($reschedDoctor);
                if (!$rDocProf) {
                    jsonResponse(['success' => false, 'message' => 'Không tìm thấy bác sĩ tiếp nhận đã chọn.'], 422);
                }
                if (ClinicService::isDoctorOffOnDate($rDocProf, $newDate)) {
                    jsonResponse(['success' => false, 'message' => "Bác sĩ {$rDocProf['name']} đang tạm nghỉ vào ngày {$newDate}."], 422);
                }
            }
        }

        $repProfile = $replacementDoctor !== '' ? ClinicService::resolveDoctorProfile($replacementDoctor) : null;
        $newRoom = $repProfile['room'] ?? '';
        $todayIso = date('Y-m-d');
        $matchedCandidates = [];
        foreach (AppointmentModel::all() as $a) {
            if (!in_array($a['status'] ?? '', ['waiting', 'checked_in'], true)) continue;
            if (!ClinicService::isSameDoctor($a['doctor'] ?? '', $absentDoctor)) continue;
            $aIso = $a['date_iso'] ?? '';
            if ($scope === 'today' && $aIso !== $todayIso) continue;
            if ($dateFrom && $aIso < $dateFrom) continue;
            if ($dateTo && $aIso > $dateTo) continue;
            $matchedCandidates[] = $a;
        }

        $hasAffectedFlag = isset($_POST['has_affected_list']) && (string)$_POST['has_affected_list'] === '1';
        if (($hasAffectedFlag || !empty($matchedCandidates)) && empty($selectedIds)) {
            jsonResponse(['success' => false, 'message' => 'Vui lòng tích chọn ít nhất 1 lịch hẹn cần điều phối.'], 422);
        }

        $targetAppts = !empty($selectedIds)
            ? array_values(array_filter($matchedCandidates, fn($a) => in_array((int)$a['db_id'], $selectedIds, true)))
            : $matchedCandidates;

        if (empty($targetAppts) && $absentReason === '') {
            $openQueueWait = ($actionMode === 'reassign')
                ? count(array_filter(QueueModel::all(['status' => 'waiting']), fn($q) => ClinicService::isSameDoctor($q['doctor'] ?? '', $absentDoctor)))
                : 0;
            if ($openQueueWait === 0) {
                jsonResponse(['success' => false, 'message' => 'Không có lịch hẹn nào được chọn và chưa nhập lý do nghỉ bác sĩ.'], 422);
            }
        }

        $count = 0;
        $errors = [];

        if ($actionMode === 'reschedule') {
            $newTimeShort = substr($newTime, 0, 5);
            $rDocProfile = $reschedDoctor !== '' ? ClinicService::resolveDoctorProfile($reschedDoctor) : null;
            $docInputsForSch = $rDocProfile ? [(int)$rDocProfile['id']] : [];
            $sch = WorkflowStore::buildShiftSchedule($newDate, $docInputsForSch);
            $slotQueue = [];
            foreach ($sch['shifts'] ?? [] as $sh) {
                if (!empty($sh['locked'])) continue;
                foreach ($sh['slots'] ?? [] as $sl) {
                    $ts = (string)($sl['time_start'] ?? '');
                    if ($ts >= $newTimeShort) {
                        $slotQueue[] = $sl;
                    }
                }
            }
            usort($slotQueue, fn($x, $y) => strcmp((string)$x['time_start'], (string)$y['time_start']));
            $isMultiBatch = count($targetAppts) > 1;
            $slotCursor = 0;

            foreach ($targetAppts as $a) {
                $placed = false;
                $lastErr = '';
                $tryTimes = [$newTimeShort];
                if ($isMultiBatch && !empty($slotQueue)) {
                    for ($i = $slotCursor; $i < count($slotQueue); $i++) {
                        $tCand = (string)$slotQueue[$i]['time_start'];
                        if (!in_array($tCand, $tryTimes, true) && !empty($slotQueue[$i]['available'])) {
                            $tryTimes[] = $tCand;
                        }
                    }
                }
                foreach ($tryTimes as $tTry) {
                    $opts = [
                        'staff_actor' => $this->staffActorName(),
                        'allow_change_doctors' => true,
                    ];
                    if ($rDocProfile) {
                        $opts['doctors'] = [$rDocProfile['name']];
                    } else {
                        // Nếu BS cũ nghỉ hoặc cùng khoảng nghỉ -> tự tìm BS còn trống đúng khung giờ đó
                        $isSameDocOffOnTarget = DoctorModel::isDoctorOffOnDate($absProfile ?: ['name' => $absentDoctor], $newDate)
                            || (($dateFrom && $newDate >= $dateFrom) && (!$dateTo || $newDate <= $dateTo));
                        $slotSch = WorkflowStore::buildShiftSchedule($newDate, []);
                        foreach ($slotSch['shifts'] ?? [] as $sh2) {
                            foreach ($sh2['slots'] ?? [] as $sl2) {
                                if (($sl2['time_start'] ?? '') !== $tTry) continue;
                                foreach ($sl2['free_doctors'] ?? [] as $fd) {
                                    if ($isSameDocOffOnTarget && ClinicService::isSameDoctor((string)$fd['name'], $absentDoctor)) {
                                        continue;
                                    }
                                    $opts['doctors'] = [$fd['name']];
                                    break 3;
                                }
                            }
                        }
                    }
                    $rRes = AppointmentModel::reschedule($a['db_id'], $newDate, $tTry, $opts);
                    if (empty($rRes['error'])) {
                        $count++;
                        $placed = true;
                        $slotCursor++;
                        break;
                    }
                    $lastErr = (string)$rRes['error'];
                }
                // Cho phép ghi đè nếu chọn riêng 1 lịch (hoặc không còn slot trống khác trong ngày khi chọn BS tiếp nhận hợp lệ)
                if (!$placed && !$isMultiBatch) {
                    $overrideOpts = [
                        'staff_actor' => $this->staffActorName(),
                        'allow_change_doctors' => true,
                        'force_override' => true,
                    ];
                    if ($rDocProfile) {
                        $overrideOpts['doctors'] = [$rDocProfile['name']];
                    } else {
                        $availFallback = DoctorModel::available();
                        foreach ($availFallback as $fbDoc) {
                            if (!ClinicService::isSameDoctor($fbDoc['name'], $absentDoctor)) {
                                $overrideOpts['doctors'] = [$fbDoc['name']];
                                break;
                            }
                        }
                    }
                    $rOv = AppointmentModel::reschedule($a['db_id'], $newDate, $newTimeShort, $overrideOpts);
                    if (empty($rOv['error'])) {
                        $count++;
                        $placed = true;
                    } else {
                        $lastErr = (string)$rOv['error'];
                    }
                }
                if (!$placed && $lastErr !== '') {
                    $errors[] = ($a['patient'] ?? ('#' . $a['db_id'])) . ': ' . $lastErr;
                }
            }
        } elseif ($actionMode === 'cancel') {
            $reasonMsg = $absentReason !== '' ? ("BS nghỉ đột xuất: {$absentReason}") : 'Bác sĩ nghỉ đột xuất — hủy lịch hẹn';
            foreach ($targetAppts as $a) {
                $cRes = AppointmentModel::cancel($a['db_id'], $reasonMsg, [
                    'actor' => 'staff',
                    'staff_actor' => $this->staffActorName(),
                    'single_only' => true,
                ]);
                if (empty($cRes['error'])) {
                    $count++;
                } else {
                    $errors[] = ($a['patient'] ?? ('#' . $a['db_id'])) . ': ' . $cRes['error'];
                }
            }
        } else {
            foreach ($targetAppts as $a) {
                $rsRes = AppointmentModel::reassignDoctor($a['id'], $replacementDoctor, $newRoom);
                if (empty($rsRes['error'])) {
                    $count++;
                } else {
                    $errors[] = ($a['patient'] ?? ('#' . $a['db_id'])) . ': ' . $rsRes['error'];
                }
            }
        }

        $queueCount = 0;
        if ($actionMode === 'reassign') {
            $allSelected = empty($selectedIds) || count($targetAppts) === count($matchedCandidates);
            // Chỉ đổi BS cho các lượt đang CHỜ KHÁM thuộc lịch đã chọn (giữ nguyên các bác sĩ đồng khám khác nếu lượt khám nhiều BS)
            $ly_do_chuyen_hang_doi = $absentReason !== '' ? "BS nghỉ đột xuất: {$absentReason}" : 'BS nghỉ đột xuất';
            foreach (QueueModel::all(['status' => 'waiting']) as $luot_cho) {
                $qApptId = (int)($luot_cho['appointment_id'] ?? 0);
                if (!empty($selectedIds) && $qApptId > 0 && !in_array($qApptId, $selectedIds, true)) {
                    continue;
                }
                $ds_bs_cua_luot = !empty($luot_cho['doctors_list']) && is_array($luot_cho['doctors_list'])
                    ? $luot_cho['doctors_list']
                    : [$luot_cho['doctor'] ?? ''];
                $co_bac_si_nghi = false;
                $ds_bs_moi = [];
                foreach ($ds_bs_cua_luot as $ten_bs_trong_luot) {
                    if (ClinicService::isSameDoctor((string)$ten_bs_trong_luot, $absentDoctor)) {
                        $co_bac_si_nghi = true;
                        $ds_bs_moi[] = $replacementDoctor;
                    } elseif (trim((string)$ten_bs_trong_luot) !== '') {
                        $ds_bs_moi[] = (string)$ten_bs_trong_luot;
                    }
                }
                if (!$co_bac_si_nghi) {
                    continue;
                }
                $ds_bs_moi = array_values(array_unique($ds_bs_moi));
                $ket_qua_chuyen_q = count($ds_bs_moi) >= 2
                    ? QueueModel::reassignDoctors($luot_cho['number'], $ds_bs_moi, $ly_do_chuyen_hang_doi)
                    : QueueModel::reassignDoctor($luot_cho['number'], $replacementDoctor, $ly_do_chuyen_hang_doi);
                if (!isset($ket_qua_chuyen_q['error'])) {
                    $queueCount++;
                }
            }
            if ($allSelected) {
                ClinicService::reassignOpenClinicalCases($absentDoctor, $replacementDoctor);
            }
        }
        if ($absentDoctorId !== '') {
            $ngay_nghi_bat_dau = $dateFrom ?: $todayIso;
            $ngay_nghi_ket_thuc = $dateTo ?: $ngay_nghi_bat_dau;
            $moc_nghi_tu = $ngay_nghi_bat_dau . ' 00:00:00';
            $moc_nghi_den = $ngay_nghi_ket_thuc . ' 23:59:59';
            $ly_do_nghi_chuan = $absentReason !== '' ? $absentReason : 'Bác sĩ báo nghỉ đột xuất';
            DoctorModel::setStatus($absentDoctorId, 'off', $moc_nghi_tu, $moc_nghi_den, $ly_do_nghi_chuan);
        }
        WorkflowStore::bumpSyncTick('doctor_absent_handled');
        $dateVn = ClinicService::toVnDate($newDate);
        $msgVerb = match ($actionMode) {
            'cancel' => "Đã hủy {$count} lịch hẹn ảnh hưởng do BS nghỉ" . ($absentReason !== '' ? " ({$absentReason})" : ''),
            'reschedule' => "Đã dời {$count} lịch hẹn sang ngày {$dateVn} (từ {$newTime})" . (!empty($errors) ? ' · Một số lịch chưa dời được: ' . implode('; ', $errors) : ''),
            default => "Đã chuyển {$count} lịch hẹn" . ($queueCount > 0 ? " và {$queueCount} lượt chờ khám" : '') . " sang {$replacementDoctor}",
        };
        jsonResponse([
            'success' => true,
            'count' => $count,
            'queue_count' => $queueCount,
            'message' => $msgVerb . ' và đồng bộ thông báo lên Cổng Phụ huynh.',
        ]);
    }

    public function invoice_for_patient()
    {
        $invoiceId = trim((string)($_POST['invoice_id'] ?? ''));
        $emrId = (int)($_POST['emr_id'] ?? 0);
        if ($invoiceId !== '') {
            $byId = InvoiceModel::find($invoiceId);
            if ($byId && ($byId['status'] ?? '') !== 'cancelled') {
                jsonResponse(['success' => true, 'data' => $byId]);
            }
        }

        // Ca nhiều bác sĩ: tra cứu theo TOÀN BỘ bệnh án trong cùng nhóm khám, không chỉ riêng bệnh án này,
        // để không tạo nhầm hóa đơn rời rạc khi hóa đơn gộp của nhóm đã tồn tại (hoặc ngược lại).
        $visitGroup = $emrId > 0 ? ClinicService::getVisitGroupOfEmr($emrId) : '';
        if ($visitGroup !== '') {
            $byGroup = InvoiceModel::findByVisitGroup($visitGroup);
            if ($byGroup) {
                jsonResponse(['success' => true, 'data' => $byGroup]);
            }
        }
        if ($emrId > 0) {
            $candidateEmrIds = [$emrId];
            if ($visitGroup !== '') {
                foreach (ClinicService::getVisitGroupEmrs($visitGroup) as $ge) {
                    $candidateEmrIds[] = (int)$ge['ma_benh_an_id'];
                }
            }
            $candidateEmrIds = array_values(array_unique(array_filter($candidateEmrIds, fn($i) => $i > 0)));
            $placeholders = implode(',', array_fill(0, count($candidateEmrIds), '?'));
            $rowByEmr = Database::fetchOne(
                "SELECT ma_hoa_don_id FROM hoa_don_vien_phi WHERE ma_benh_an_id IN ({$placeholders}) AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
                $candidateEmrIds
            );
            if ($rowByEmr) {
                $invByEmr = InvoiceModel::find((int)$rowByEmr['ma_hoa_don_id']);
                if ($invByEmr) {
                    jsonResponse(['success' => true, 'data' => $invByEmr]);
                }
            }
        }

        $patient = trim($_POST['patient'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($patient === '' || $phone === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu thông tin bệnh nhi để tạo hóa đơn.'], 422);
        }

        // Khi fallback theo SĐT, ưu tiên khớp đúng tên bé (tránh mở nhầm hóa đơn của anh/chị em dùng chung SĐT phụ huynh)
        $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($patient);
        $tim_hoa_don_khop_be = static function (array $ds_hoa_don) use ($ten_be_kd): ?array {
            foreach ($ds_hoa_don as $hd) {
                if (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)($hd['patient'] ?? '')) === $ten_be_kd) {
                    return $hd;
                }
            }
            return null;
        };
        $matchedPending = $tim_hoa_don_khop_be(InvoiceModel::all(['phone' => $phone, 'status' => 'pending']))
            ?? $tim_hoa_don_khop_be(InvoiceModel::all(['phone' => $phone, 'status' => 'cancel_pending']));
        if ($matchedPending) {
            jsonResponse(['success' => true, 'data' => $matchedPending]);
        }

        // Ca nhiều bác sĩ: gộp sẵn chi phí khám + dịch vụ + thuốc của mọi bác sĩ đã lưu trong nhóm,
        // thay vì chỉ lấy giá khám mặc định của 1 bác sĩ (nguyên nhân cũ gây mất tiền khám bác sĩ còn lại).
        if ($visitGroup !== '') {
            $agg = ClinicService::aggregateVisitGroupBilling($visitGroup);
            $docProf = ClinicService::resolveDoctorProfile($doctor);
            $result = InvoiceModel::create([
                'patient' => $patient,
                'phone' => $phone,
                'doctor' => $doctor ?: $docProf['name'],
                'emr_id' => $emrId,
                'visit_group' => $visitGroup,
                'exam_fee' => $agg['exam_fee'] > 0 ? $agg['exam_fee'] : $docProf['price'],
                'services' => $agg['services'],
                'medications' => $agg['medications'],
                'med_fee' => $agg['med_fee'],
                'med_choice' => !empty($agg['dispense_items']) ? 'full' : 'none',
                'per_doctor' => $agg['per_doctor'],
            ]);
        } else {
            $docProf = ClinicService::resolveDoctorProfile($doctor);
            $result = InvoiceModel::create([
                'patient' => $patient,
                'phone' => $phone,
                'doctor' => $docProf['name'],
                'emr_id' => $emrId > 0 ? $emrId : null,
                'exam_fee' => $docProf['price'],
                'medications' => [],
            ]);
        }
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã tạo hóa đơn ' . $result['id'], 'data' => $result]);
    }

    public function invoice_set_medications()
    {
        $medications = json_decode($_POST['medications'] ?? '[]', true);
        $result = InvoiceModel::setMedications(trim($_POST['id'] ?? ''), is_array($medications) ? $medications : []);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật danh sách thuốc.', 'data' => $result]);
    }

    /**
     * Tác dụng: Tạo hóa đơn lẻ tại Quầy Thu ngân sau khi kiểm tra hợp lệ tên bé, SĐT và phí khám.
     * Logic chạy:
     *   1. Kiểm tra họ tên bé và SĐT phụ huynh theo chuẩn BoKiemTraDuLieu.
     *   2. Kiểm tra tiền khám phải >= 0 (chặn số âm).
     *   3. Gọi InvoiceModel::create() và trả về JSON hóa đơn vừa tạo.
     * Các biến chính:
     *   - $kt_ten_be, $kt_sdt: Kết quả kiểm tra tên bé và số điện thoại.
     *   - $tien_kham: Phí khám nhập từ biểu mẫu (VNĐ).
     *   - $ket_qua: Bản ghi hóa đơn vừa tạo.
     */
    public function invoice_create()
    {
        $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten((string)($_POST['patient'] ?? ''), 'Họ tên bé', true);
        if (!$kt_ten_be['hop_le']) {
            jsonResponse(['success' => false, 'message' => $kt_ten_be['loi']], 422);
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt((string)($_POST['phone'] ?? ''), true);
        if (!$kt_sdt['hop_le']) {
            jsonResponse(['success' => false, 'message' => $kt_sdt['loi']], 422);
        }
        $tien_kham = (float)($_POST['exam_fee'] ?? 200000);
        if ($tien_kham < 0) {
            jsonResponse(['success' => false, 'message' => 'Tiền khám không được là số âm.'], 422);
        }
        $ket_qua = InvoiceModel::create([
            'patient' => $kt_ten_be['gia_tri'],
            'phone' => $kt_sdt['gia_tri'],
            'doctor' => trim((string)($_POST['doctor'] ?? '')),
            'exam_fee' => $tien_kham,
        ]);
        if (isset($ket_qua['error'])) {
            jsonResponse(['success' => false, 'message' => $ket_qua['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã tạo hóa đơn ' . $ket_qua['id'], 'data' => $ket_qua]);
    }

    /**
     * Tác dụng: Thêm một dịch vụ kỹ thuật (CLS) vào hóa đơn đang chờ thanh toán.
     * Logic chạy:
     *   1. Kiểm tra tên dịch vụ không rỗng và đơn giá >= 0.
     *   2. Gọi InvoiceModel::addService() và trả về JSON hóa đơn đã cập nhật.
     * Các biến chính:
     *   - $ten_dich_vu: Tên dịch vụ cần thêm.
     *   - $don_gia: Đơn giá dịch vụ (VNĐ).
     *   - $dich_vu: Mảng thông tin dịch vụ truyền sang InvoiceModel.
     */
    public function invoice_add_service()
    {
        $ten_dich_vu = trim((string)($_POST['name'] ?? ''));
        $don_gia = (float)($_POST['price'] ?? 0);
        if ($ten_dich_vu === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập tên dịch vụ kỹ thuật.'], 422);
        }
        if ($don_gia < 0) {
            jsonResponse(['success' => false, 'message' => 'Đơn giá dịch vụ không được là số âm.'], 422);
        }
        $dich_vu = [
            'name' => $ten_dich_vu,
            'price' => $don_gia,
            'result' => trim((string)($_POST['result'] ?? 'Đã thực hiện')),
        ];
        $ket_qua = InvoiceModel::addService(trim((string)($_POST['id'] ?? '')), $dich_vu);
        if (isset($ket_qua['error'])) {
            jsonResponse(['success' => false, 'message' => $ket_qua['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã thêm dịch vụ "' . $dich_vu['name'] . '" vào hóa đơn.', 'data' => $ket_qua]);
    }

    public function invoice_set_med_choice()
    {
        $result = InvoiceModel::setMedChoice(trim($_POST['id'] ?? ''), trim($_POST['choice'] ?? 'none'), (float)($_POST['fee'] ?? 0));
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật lựa chọn thuốc.', 'data' => $result]);
    }

    public function invoice_pay()
    {
        $result = InvoiceModel::pay(trim($_POST['id'] ?? ''), trim($_POST['method'] ?? 'vietqr'));
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Thanh toán thành công! Đã chuyển đơn thuốc sang quầy Dược.', 'data' => $result]);
    }

    /**
     * Tác dụng: API polling nhẹ cho modal QR tại quầy — FE gọi lặp lại vài giây/lần để
     * tự phát hiện hóa đơn đã được Webhook SePay đối soát & đánh dấu "paid" hay chưa,
     * nhờ đó không cần thu ngân bấm xác nhận tay khi phụ huynh đã chuyển khoản xong.
     */
    public function invoice_status()
    {
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        $inv = InvoiceModel::find($id);
        if (!$inv) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy hóa đơn.'], 404);
        }
        jsonResponse(['success' => true, 'data' => [
            'id' => $inv['id'],
            'status' => $inv['status'],
            'status_text' => $inv['status_text'],
            'total' => $inv['total'],
        ]]);
    }

    public function invoice_update_paid()
    {
        $id = trim($_POST['id'] ?? '');
        $meds = json_decode($_POST['medications'] ?? '[]', true);
        $result = InvoiceModel::updatePaidMedications($id, is_array($meds) ? $meds : [], trim($_POST['reason'] ?? ''));
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật lại hóa đơn ' . $id . '!', 'data' => $result]);
    }

    public function invoice_cancel()
    {
        $id = trim($_POST['id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $result = InvoiceModel::cancel($id, $reason !== '' ? $reason : null);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã gửi yêu cầu hủy hóa đơn ' . $id . ', chờ Admin phê duyệt.', 'data' => $result]);
    }

    public function invoice_request_cancel() { $this->invoice_cancel(); }

    public function invoice_refund()
    {
        $id = trim($_POST['id'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $result = InvoiceModel::requestRefund($id, $amount, trim($_POST['method'] ?? 'cash'), trim($_POST['reason'] ?? ''));
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã gửi yêu cầu hoàn trả ' . formatMoney($amount) . ' cho hóa đơn ' . $id . ', chờ Admin phê duyệt.', 'data' => $result]);
    }

    public function restock_medication()
    {
        $id = trim($_POST['id'] ?? '');
        $qty = (int)($_POST['qty'] ?? 0);
        $result = MedicationModel::restock($id, $qty);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã nhập kho thêm ' . $qty . ' ' . ($result['unit'] ?? '') . '. Tồn kho hiện tại: ' . $result['stock'], 'data' => $result]);
    }

    public function medication_shortage()
    {
        $id = trim($_POST['id'] ?? '');
        $med = MedicationModel::find($id);
        if (!$med) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy thuốc trong kho.'], 422);
        }
        NotificationModel::create([
            'title' => 'Cảnh báo thiếu thuốc tại Quầy Dược: ' . $med['name'],
            'content' => 'Thuốc "' . $med['name'] . '" chỉ còn ' . (int)$med['stock'] . ' ' . ($med['unit'] ?? '') . '. Đề nghị Admin nhập lô bổ sung.',
            'channel' => 'Hệ thống',
            'role_target' => 'ADMIN',
            'phone' => null,
        ]);
        jsonResponse(['success' => true, 'message' => 'Đã gửi cảnh báo thiếu thuốc "' . $med['name'] . '" tới Admin & Bác sĩ.']);
    }
}
