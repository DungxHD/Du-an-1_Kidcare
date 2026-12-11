<?php
/**
 * AdminController - KidCare (Hợp nhất KidCare + cập nhật Duan1 29/11, SQL PDO 100%)
 */
class AdminController
{
    public function __construct()
    {
        $action = str_replace('-', '_', $_GET['action'] ?? 'index');
        if (!isLoggedIn()) {
            header('Location: index.php?page=auth&action=login&err=auth_required');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_csrf_for_post(false);
        }
        if ($action === 'stopImpersonate' || $action === 'stop_impersonate') {
            return;
        }
        if ($action === 'staff') {
            $postAct = $_POST['staff_action'] ?? '';
            $reqTab = $_GET['tab'] ?? 'list';
            if ($postAct === 'save_shifts' || ($_SERVER['REQUEST_METHOD'] === 'GET' && $reqTab === 'shifts')) {
                $this->requirePerm('adm_shifts');
            } elseif (ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission('adm_staff') && !ClinicService::hasPermission('adm_doctors')) {
                $this->requirePerm('adm_staff');
            }
            return;
        }
        $permMap = [
            'index' => 'adm_dashboard',
            'dashboard' => 'adm_dashboard',
            'schedules' => 'adm_dashboard',
            'invoices' => 'adm_dashboard',
            'rbac' => 'adm_settings',
            'impersonate' => 'adm_staff',
            'resetDemo' => 'adm_staff',
            'reset_demo' => 'adm_staff',
            'pharmacy' => 'adm_pharmacy',
            'services' => 'adm_services',
            'supplies' => 'adm_supplies',
            'customers' => 'adm_customers',
            'settings' => 'adm_settings',
            'feedback' => 'adm_feedback',
            'quality' => 'adm_feedback',
        ];
        if (isset($permMap[$action])) {
            $this->requirePerm($permMap[$action]);
        } else {
            $this->requirePerm('adm_dashboard');
        }
    }

    private function requirePerm($permKey)
    {
        if (ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission($permKey)) {
            http_response_code(403);
            renderDashboard('admin', 'forbidden', [
                'pageTitle' => 'Không có quyền truy cập',
                'permKey' => $permKey,
                'actor' => ClinicService::getCurrentStaff(),
            ]);
            exit;
        }
    }

    private function redirect($action, $params = [])
    {
        $query = array_merge(['page' => 'admin', 'action' => $action], $params);
        header('Location: index.php?' . http_build_query($query));
        exit;
    }

    public function impersonate()
    {
        $staffId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $target = ClinicService::getStaffById($staffId);
        if (!$target) {
            $this->redirect('staff', ['tab' => 'list', 'msg' => 'staff_not_found']);
        }
        $currentAdmin = ClinicService::getCurrentStaff();
        $_SESSION['impersonator_staff_id'] = (int)($currentAdmin['id'] ?? 1);
        unset($_SESSION['active_staff_id']);
        $_SESSION['auth_staff_id'] = (int)$target['id'];
        $_SESSION['role'] = $target['role'];
        $_SESSION['user'] = [
            'id' => $target['id'],
            'username' => $target['username'],
            'name' => $target['full_name'],
            'phone' => $target['phone'] ?? '',
            'email' => $target['email'] ?? '',
            'avatar' => $target['avatar'] ?? 'KC',
            'title' => $target['title'] ?? '',
            'role' => $target['role'],
        ];
        header('Location: ' . ClinicService::getLandingUrlForActor($target));
        exit;
    }

    public function stopImpersonate()
    {
        $originId = (int)($_SESSION['impersonator_staff_id'] ?? 1);
        unset($_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role']);
        $origin = ClinicService::getStaffById($originId);
        $_SESSION['auth_staff_id'] = $originId;
        $_SESSION['role'] = 'admin';
        if ($origin) {
            $_SESSION['user'] = [
                'id' => $origin['id'],
                'username' => $origin['username'],
                'name' => $origin['full_name'],
                'phone' => $origin['phone'] ?? '',
                'email' => $origin['email'] ?? '',
                'avatar' => $origin['avatar'] ?? 'AD',
                'title' => $origin['title'] ?? '',
                'role' => 'admin',
            ];
        }
        $this->redirect('staff', ['tab' => 'list', 'msg' => 'impersonate_stopped']);
    }

    public function forbidden()
    {
        http_response_code(403);
        renderDashboard('admin', 'forbidden', [
            'pageTitle' => 'Không có quyền truy cập',
            'permKey' => trim($_GET['perm'] ?? ''),
            'actor' => ClinicService::getActiveActor(),
        ]);
    }

    public function index()
    {
        $this->dashboard();
    }

    public function dashboard()
    {
        $period = $_GET['period'] ?? 'today';
        if (!in_array($period, ['today', 'week', 'month', 'all', 'custom'], true)) {
            $period = 'today';
        }
        $fromDate = trim($_GET['from'] ?? '');
        $toDate = trim($_GET['to'] ?? '');
        $report = ClinicService::getDashboardReport($period, $fromDate, $toDate);

        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportDashboardCsv($report);
        }

        renderDashboard('admin', 'dashboard', [
            'pageTitle' => 'Tổng quan hoạt động & Kết quả phòng khám',
            'report' => $report,
            'extras' => $this->buildOverviewExtras(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    private function buildOverviewExtras(): array
    {
        $allInvoices = InvoiceModel::all();
        $paidInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'paid'));

        $todayStr = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');
        $yearStart = date('Y-01-01');

        $revDay = $revWeek = $revMonth = $revYear = 0.0;
        foreach ($paidInvoices as $inv) {
            $amt = max(0.0, (float)($inv['total'] ?? 0) - (float)($inv['refund_amount'] ?? 0));
            $iso = substr((string)($inv['created_at_iso'] ?? $todayStr), 0, 10);
            if ($iso === $todayStr) $revDay += $amt;
            if ($iso >= $weekStart) $revWeek += $amt;
            if ($iso >= $monthStart) $revMonth += $amt;
            if ($iso >= $yearStart) $revYear += $amt;
        }

        $patDay = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE DATE(thoi_diem_kham) = ?", [$todayStr], 0);
        $patWeek = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE DATE(thoi_diem_kham) >= ?", [$weekStart], 0);
        $patMonth = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE DATE(thoi_diem_kham) >= ?", [$monthStart], 0);
        $patYear = (int)Database::fetchValue("SELECT COUNT(*) FROM benh_an_dien_tu_emr WHERE DATE(thoi_diem_kham) >= ?", [$yearStart], 0);

        $topServices = Database::fetchAll(
            "SELECT d.ten_dich_vu_ky_thuat AS name, d.nhom_dich_vu AS category, COUNT(c.ma_chi_dinh_id) AS use_count, COALESCE(SUM(c.thanh_tien_dich_vu), 0) AS total_rev
             FROM chi_dinh_dich_vu c
             JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
             WHERE c.trang_thai_thuc_hien <> 'DA_HUY'
             GROUP BY d.ma_dich_vu_id, d.ten_dich_vu_ky_thuat, d.nhom_dich_vu
             ORDER BY use_count DESC, total_rev DESC
             LIMIT 5"
        );

        $reexams = Database::fetchAll(
            "SELECT e.ma_dinh_danh_dot_kham AS code, e.ngay_hen_tai_kham AS re_date, e.ket_luan_chan_doan AS diagnosis,
                    b.ho_va_ten_cua_be AS child_name, b.so_dien_thoai_tra_cuu AS phone, u.ho_va_ten AS doctor_name
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             WHERE e.ngay_hen_tai_kham IS NOT NULL AND e.la_du_thao_nhap = 0
             ORDER BY e.ngay_hen_tai_kham ASC
             LIMIT 8"
        );

        $lowSupplies = Database::fetchAll(
            "SELECT ten_vat_tu AS name, don_vi_tinh AS unit, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= 25 ORDER BY ton_kho ASC LIMIT 6"
        );

        $doctors = DoctorModel::all();
        $queueAll = QueueModel::all();
        $workingDoctors = [];
        foreach ($doctors as $doc) {
            if (($doc['status'] ?? 'available') === 'off') continue;
            $dName = $doc['name'] ?? '';
            $docQueueCount = count(array_filter($queueAll, fn($q) => ClinicService::isSameDoctor($q['doctor'] ?? '', $dName)));
            $docDoneCount = count(array_filter($queueAll, fn($q) => ClinicService::isSameDoctor($q['doctor'] ?? '', $dName) && in_array((string)($q['status'] ?? ''), ['done', 'completed'], true)));
            $workingDoctors[] = [
                'name' => $dName,
                'specialty' => $doc['specialty'] ?? '',
                'room' => $doc['current_room'] ?? 'PK101',
                'status' => $doc['status'] ?? 'available',
                'total_today' => $docQueueCount,
                'done_today' => $docDoneCount,
            ];
        }

        return [
            'period_stats' => [
                'day' => ['label' => 'Hôm nay', 'revenue' => $revDay, 'patients' => $patDay],
                'week' => ['label' => 'Tuần này', 'revenue' => $revWeek, 'patients' => $patWeek],
                'month' => ['label' => 'Tháng này', 'revenue' => $revMonth, 'patients' => $patMonth],
                'year' => ['label' => 'Năm nay', 'revenue' => $revYear, 'patients' => $patYear],
            ],
            'recent_paid_invoices' => array_slice($paidInvoices, 0, 6),
            'today_queues' => array_slice($queueAll, 0, 8),
            'reexams' => $reexams,
            'med_alerts' => ClinicService::getMedicationSummary()['alerts'] ?? [],
            'low_supplies' => $lowSupplies,
            'top_services' => $topServices,
            'working_doctors' => $workingDoctors,
        ];
    }

    private function exportDashboardCsv($report)
    {
        $filename = 'KidCare_bao_cao_tong_quan_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['BÁO CÁO TỔNG QUAN HOẠT ĐỘNG & DOANH THU - KidCare']);
        fputcsv($out, ['Kỳ báo cáo', $report['period_label'] ?? $report['period'], 'Từ ngày', $report['from_date'], 'Đến ngày', $report['to_date']]);
        fputcsv($out, []);
        fputcsv($out, ['TỔNG HỢP DOANH THU THỰC THU (ĐÃ THANH TOÁN)', 'Số tiền (VNĐ)']);
        fputcsv($out, ['Tổng thực thu', $report['total_revenue']]);
        fputcsv($out, ['Nguồn 1: Tiền khám lâm sàng', $report['exam_revenue']]);
        fputcsv($out, ['Nguồn 2a: Dịch vụ kỹ thuật & CLS', $report['service_only_revenue'] ?? 0]);
        fputcsv($out, ['Nguồn 2b: Vật tư tiêu hao', $report['supply_revenue'] ?? 0]);
        fputcsv($out, ['Nguồn 3: Tiền bán thuốc', $report['drug_revenue']]);
        fputcsv($out, ['Tiền đang chờ thu tại quầy', $report['pending_revenue'] ?? 0]);
        fputcsv($out, []);
        fputcsv($out, ['DỊCH VỤ KỸ THUẬT SỬ DỤNG', 'Số lượt', 'Doanh thu']);
        foreach (($report['services_usage'] ?? []) as $su) {
            fputcsv($out, [$su['name'], $su['count'] ?? 0, $su['revenue']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['VẬT TƯ TIÊU HAO SỬ DỤNG', 'Số ca', 'Số lượng', 'Giá trị']);
        foreach (($report['supplies_usage'] ?? []) as $spu) {
            fputcsv($out, [$spu['name'], $spu['cases'] ?? 0, $spu['qty'] . ' ' . ($spu['unit'] ?? ''), $spu['revenue']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['THUỐC BÁN CHẠY NHẤT', 'Số đơn', 'Số lượng bán', 'Doanh thu']);
        foreach (($report['medications_usage'] ?? []) as $mu) {
            fputcsv($out, [$mu['name'], $mu['cases'] ?? 0, $mu['qty'] . ' ' . ($mu['unit'] ?? ''), $mu['revenue']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['HIỆU SUẤT THEO BÁC SĨ', 'Buồng', 'Số ca', 'Tiền khám', 'Tiền dịch vụ & VT', 'Tiền thuốc', 'Thực thu']);
        foreach (($report['doctor_stats'] ?? []) as $doc) {
            fputcsv($out, [$doc['name'], $doc['room'], $doc['cases'], $doc['exam_rev'], $doc['service_rev'], $doc['drug_rev'], $doc['total']]);
        }
        fputcsv($out, []);
        fputcsv($out, ['KẾT QUẢ KHÁM BỆNH BÁC SĨ', 'Bác sĩ', 'Buồng', 'Chẩn đoán', 'Số thuốc kê', 'Tái khám', 'Thời gian']);
        foreach (($report['doctor_records'] ?? []) as $rec) {
            fputcsv($out, [$rec['patient_name'], $rec['doctor_name'], $rec['room_code'], $rec['diagnosis'], count($rec['medications'] ?? []), $rec['follow_up'] ?? '', $rec['finished_at'] ?? '']);
        }
        fputcsv($out, []);
        fputcsv($out, ['HÓA ĐƠN QUẦY THU NGÂN', 'Bệnh nhi', 'Bác sĩ', 'Tổng tiền', 'Hình thức', 'Trạng thái', 'Thời gian']);
        foreach (($report['staff_operations']['invoices'] ?? []) as $inv) {
            fputcsv($out, [$inv['id'], $inv['patient'], $inv['doctor'], $inv['total'], $inv['payment_method'], $inv['status_text'], $inv['date']]);
        }
        fclose($out);
        exit;
    }

    public function staff()
    {
        $tab = $_GET['tab'] ?? 'list';
        $roleFilter = trim($_POST['role_filter'] ?? ($_GET['role'] ?? ''));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['staff_action'] ?? '';
            $tab = $_POST['return_tab'] ?? $tab;
            $redirectParams = ['tab' => $tab];
            if ($roleFilter !== '') {
                $redirectParams['role'] = $roleFilter;
            }
            if ($act === 'add') {
                $res = ClinicService::addStaff($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'staff_added']);
            } elseif ($act === 'update') {
                ClinicService::updateStaff($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => 'staff_updated']);
            } elseif ($act === 'permissions') {
                $res = ClinicService::updateStaffPermissions($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'perm_saved']);
            } elseif ($act === 'toggle_status') {
                $res = ClinicService::toggleStaffStatusDetailed((int)($_POST['id'] ?? 0));
                $redirectParams['msg'] = $res['msg'] ?? 'status_toggled';
                if (!empty($res['affected_appointments'])) {
                    $redirectParams['affected_appts'] = (int)$res['affected_appointments'];
                }
                if (!empty($res['affected_queue'])) {
                    $redirectParams['affected_queue'] = (int)$res['affected_queue'];
                }
                $this->redirect('staff', $redirectParams);
            } elseif ($act === 'save_shifts') {
                ClinicService::saveShiftMatrix($_POST['shifts'] ?? []);
                $this->redirect('staff', ['tab' => 'shifts', 'msg' => 'shifts_saved']);
            }
        }

        $pageTitle = match ($roleFilter) {
            'doctor' => 'Quản lý Bác sĩ & Chuyên khoa',
            'staff' => 'Quản lý Nhân viên Quầy & Dược',
            default => 'Quản trị Nhân sự, Phân quyền động 4 nhóm & Ca trực',
        };
        renderDashboard('admin', 'staff', [
            'pageTitle' => $pageTitle,
            'currentTab' => $tab,
            'roleFilter' => $roleFilter,
            'staffList' => ClinicService::getStaff(),
            'rooms' => ClinicService::getRooms(),
            'shifts' => ClinicService::getShifts(),
            'settings' => ClinicService::getSettings(),
            'permCatalog' => ClinicService::getPermissionCatalog(),
            'permLogs' => ClinicService::getPermissionLogs(),
            'activeActor' => ClinicService::getActiveActor(),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'affectedAppts' => (int)($_GET['affected_appts'] ?? 0),
            'affectedQueue' => (int)($_GET['affected_queue'] ?? 0),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function pharmacy()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['med_action'] ?? '';
            if ($act === 'add_med') {
                ClinicService::addMedication($_POST);
                $this->redirect('pharmacy', ['msg' => 'med_added']);
            } elseif ($act === 'update_med') {
                ClinicService::updateMedication($_POST);
                $this->redirect('pharmacy', ['msg' => 'med_updated']);
            } elseif ($act === 'import_lot') {
                ClinicService::importMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => 'lot_imported']);
            } elseif ($act === 'update_lot') {
                $ok = ClinicService::updateMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_updated' : 'lot_action_failed']);
            } elseif ($act === 'delete_lot') {
                $ok = ClinicService::deleteMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_deleted' : 'lot_action_failed']);
            } elseif ($act === 'dispose_lot') {
                $ok = ClinicService::disposeMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_disposed' : 'dispose_failed']);
            }
        }

        renderDashboard('admin', 'pharmacy', [
            'currentPortal' => 'admin',
            'pageTitle' => 'Kho Dược FEFO & Cảnh báo Hạn dùng',
            'medications' => ClinicService::getMedications(),
            'summary' => ClinicService::getMedicationSummary(),
            'disposalLogs' => ClinicService::getDisposalLogs(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function invoices()
    {
        renderDashboard('admin', 'invoices', [
            'contentView' => 'staff/billing',
            'pageTitle' => 'Quản lý Hóa đơn & Thu ngân',
            'invoices' => InvoiceModel::all(),
            'pendingInvoices' => InvoiceModel::all(['status' => 'pending']),
            'settings' => ClinicService::getSettings(),
            'servicesCatalog' => ClinicService::getServices(true),
        ]);
    }

    public function services()
    {
        $tab = $_GET['tab'] ?? 'services';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['catalog_action'] ?? '';
            $tab = $_POST['return_tab'] ?? $tab;
            if ($act === 'add_service') {
                ClinicService::addService($_POST);
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_added']);
            } elseif ($act === 'update_service') {
                ClinicService::updateService($_POST);
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_updated']);
            } elseif ($act === 'toggle_service') {
                ClinicService::toggleService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_toggled']);
            } elseif ($act === 'delete_service') {
                ClinicService::deleteService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_deleted']);
            } elseif ($act === 'add_supply') {
                ClinicService::addSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                ClinicService::updateSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                ClinicService::deleteSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_deleted']);
            } elseif ($act === 'add_template') {
                $ok = ClinicService::addPrescriptionTemplate($_POST);
                $this->redirect('services', ['tab' => 'templates', 'msg' => $ok ? 'tpl_added' : 'tpl_failed']);
            } elseif ($act === 'delete_template') {
                ClinicService::deletePrescriptionTemplate($_POST['id'] ?? '');
                $this->redirect('services', ['tab' => 'templates', 'msg' => 'tpl_deleted']);
            }
        }

        renderDashboard('admin', 'services', [
            'pageTitle' => 'Quản trị Dịch vụ & Đơn thuốc mẫu',
            'currentTab' => $tab,
            'services' => ClinicService::getServices(false),
            'supplies' => ClinicService::getSupplies(false),
            'templates' => ClinicService::getPrescriptionTemplates(),
            'medications' => ClinicService::getMedications(),
            'rooms' => ClinicService::getRooms(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function supplies()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['catalog_action'] ?? '';
            if ($act === 'add_supply') {
                ClinicService::addSupply($_POST);
                $this->redirect('supplies', ['msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                ClinicService::updateSupply($_POST);
                $this->redirect('supplies', ['msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('supplies', ['msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                ClinicService::deleteSupply((int)($_POST['id'] ?? 0));
                $this->redirect('supplies', ['msg' => 'sup_deleted']);
            }
        }

        renderDashboard('admin', 'supplies', [
            'pageTitle' => 'Quản trị Vật tư y tế tiêu hao',
            'supplies' => ClinicService::getSupplies(false),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function settings()
    {
        $tab = $_GET['tab'] ?? 'clinic';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['settings_action'] ?? 'save';
            $tab = $_POST['return_tab'] ?? $tab;
            if ($act === 'reset') {
                ClinicService::resetSettings();
                $this->redirect('settings', ['tab' => $tab, 'msg' => 'settings_reset']);
            } else {
                ClinicService::saveSettings($_POST);
                $this->redirect('settings', ['tab' => $tab, 'msg' => 'settings_saved']);
            }
        }

        renderDashboard('admin', 'settings', [
            'pageTitle' => 'Cấu hình Hệ thống Phòng khám',
            'currentTab' => $tab,
            'settings' => ClinicService::getSettings(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function feedback()
    {
        $tab = $_GET['tab'] ?? 'reviews';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['feedback_action'] ?? '';
            $tab = $_POST['return_tab'] ?? $tab;
            if ($act === 'moderate_review') {
                ClinicService::moderateFeedback((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'pending', null);
                $this->redirect('feedback', ['tab' => 'reviews', 'msg' => 'review_updated']);
            } elseif ($act === 'reply_review') {
                ClinicService::moderateFeedback((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'approved', $_POST['reply'] ?? '');
                $this->redirect('feedback', ['tab' => 'reviews', 'msg' => 'review_replied']);
            } elseif ($act === 'update_complaint') {
                ClinicService::updateComplaintStatus((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'processing', $_POST['resolution_note'] ?? '');
                $this->redirect('feedback', ['tab' => 'complaints', 'msg' => 'complaint_updated']);
            } elseif ($act === 'decide_cancel') {
                $resMsg = ClinicService::decideCancelRequest((int)($_POST['id'] ?? 0), $_POST['decision'] ?? 'rejected', $_POST['admin_note'] ?? '');
                $this->redirect('feedback', ['tab' => 'cancel_requests', 'msg' => $resMsg]);
            } elseif ($act === 'decide_refund') {
                $resMsg = ClinicService::decideRefundRequest((int)($_POST['id'] ?? 0), $_POST['decision'] ?? 'rejected', $_POST['admin_note'] ?? '');
                $this->redirect('feedback', ['tab' => 'refund_requests', 'msg' => $resMsg]);
            }
        }

        renderDashboard('admin', 'feedback', [
            'pageTitle' => 'Trung tâm Phản hồi & Kiểm duyệt',
            'currentTab' => $tab,
            'feedbacks' => ClinicService::getFeedbacks(),
            'complaints' => ClinicService::getComplaints(),
            'cancelRequests' => ClinicService::getCancelRequests(),
            'refundRequests' => ClinicService::getRefundRequests(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function quality()
    {
        $this->feedback();
    }

    public function customers()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['customer_action'] ?? '';
            if ($act === 'add_customer') {
                ClinicService::addCustomer($_POST);
                $this->redirect('customers', ['msg' => 'cust_added']);
            } elseif ($act === 'update_customer') {
                ClinicService::updateCustomer($_POST);
                $this->redirect('customers', ['msg' => 'cust_updated']);
            } elseif ($act === 'toggle_status') {
                ClinicService::toggleCustomerStatus((int)($_POST['id'] ?? 0));
                $this->redirect('customers', ['msg' => 'cust_toggled']);
            } elseif ($act === 'delete_customer') {
                ClinicService::deleteCustomer((int)($_POST['id'] ?? 0));
                $this->redirect('customers', ['msg' => 'cust_deleted']);
            } elseif ($act === 'add_child') {
                ClinicService::addCustomerChild($_POST);
                $this->redirect('customers', ['msg' => 'child_added']);
            } elseif ($act === 'update_child') {
                ClinicService::updateCustomerChild($_POST);
                $this->redirect('customers', ['msg' => 'child_updated']);
            } elseif ($act === 'delete_child') {
                ClinicService::deleteCustomerChild((int)($_POST['customer_id'] ?? 0), (int)($_POST['child_id'] ?? 0));
                $this->redirect('customers', ['msg' => 'child_deleted']);
            }
        }

        renderDashboard('admin', 'customers', [
            'pageTitle' => 'Quản lý Khách hàng & Hồ sơ Bệnh nhi',
            'customers' => ClinicService::getCustomers(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function schedules()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['schedule_action'] ?? '';
            $id = trim((string)($_POST['id'] ?? ''));
            if ($act === 'cancel_appt' && $id !== '') {
                AppointmentModel::cancel($id, [
                    'actor' => 'admin',
                    'reason' => trim((string)($_POST['reason'] ?? 'Admin hủy lịch hẹn')),
                ]);
                $this->redirect('schedules', ['tab' => 'appt', 'msg' => 'appt_cancelled']);
            }
        }

        $reexams = Database::fetchAll(
            "SELECT e.ma_dinh_danh_dot_kham AS code, e.ngay_hen_tai_kham AS re_date, e.ket_luan_chan_doan AS diagnosis,
                    e.loi_dan_do_bac_si AS advice, b.ho_va_ten_cua_be AS child_name, b.so_dien_thoai_tra_cuu AS phone, u.ho_va_ten AS doctor_name
             FROM benh_an_dien_tu_emr e
             JOIN ho_so_benh_nhi b ON b.ma_benh_nhi_id = e.ma_benh_nhi_id
             JOIN ho_so_bac_si bs ON bs.ma_bac_si_id = e.ma_bac_si_id
             JOIN nguoi_dung u ON u.ma_nguoi_dung_id = bs.ma_nguoi_dung_id
             WHERE e.ngay_hen_tai_kham IS NOT NULL AND e.la_du_thao_nhap = 0
             ORDER BY e.ngay_hen_tai_kham ASC"
        );

        renderDashboard('admin', 'schedules', [
            'pageTitle' => 'Quản lý Lịch khám',
            'appointments' => AppointmentModel::all(),
            'queueList' => QueueModel::all(),
            'reexams' => $reexams,
            'doctors' => DoctorModel::all(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function rbac()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['rbac_action'] ?? '';
            if ($act === 'toggle_enforce') {
                // Theo chính sách bảo mật chuẩn, RBAC luôn ở trạng thái BẬT (1)
                $next = '1';
                $exists = (int)Database::fetchValue("SELECT COUNT(*) FROM cau_hinh_he_thong WHERE khoa_cau_hinh='enforce_rbac'", [], 0);
                if ($exists > 0) {
                    Database::execute("UPDATE cau_hinh_he_thong SET gia_tri=? WHERE khoa_cau_hinh='enforce_rbac'", [$next]);
                } else {
                    Database::insert("INSERT INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES ('enforce_rbac', ?)", [$next]);
                }
                $actor = ClinicService::getActiveActor();
                Database::insert(
                    "INSERT INTO nhat_ky_phan_quyen (nguoi_thuc_hien, doi_tuong_nhan_su, hanh_dong, thoi_gian) VALUES (?, 'Hệ thống', ?, ?)",
                    [$actor['full_name'] ?? 'Admin', 'Duy trì kiểm tra phân quyền RBAC nghiêm ngặt (Bắt buộc)', date('Y-m-d H:i:s')]
                );
                $this->redirect('rbac', ['msg' => 'rbac_updated']);
            } elseif ($act === 'save_staff_perms') {
                $res = ClinicService::updateStaffPermissions($_POST);
                $sid = (int)($_POST['id'] ?? 0);
                $this->redirect('rbac', ['staff_id' => $sid, 'msg' => $res['msg'] ?? 'perm_saved']);
            }
        }

        $staffList = ClinicService::getStaff();
        $selectedId = (int)($_GET['staff_id'] ?? 0);
        $selectedStaff = $selectedId > 0 ? ClinicService::getStaffById($selectedId) : ($staffList[0] ?? null);
        if (!$selectedStaff && !empty($staffList)) {
            $selectedStaff = $staffList[0];
        }

        $catalogAll = ClinicService::getPermissionCatalog();
        $permGroups = [
            'staff' => [
                'label' => 'Nhóm Nhân viên (Quầy, Lịch hẹn, Hóa đơn & Kho Dược)',
                'items' => $catalogAll['staff']['items'] ?? [],
            ],
            'doctor' => [
                'label' => 'Nhóm Bác sĩ (Khám bệnh 3 bước, CLS & Kê đơn)',
                'items' => $catalogAll['doctor']['items'] ?? [],
            ],
            'admin' => [
                'label' => 'Nhóm Admin (Quản trị Hệ thống, Thuốc & Báo cáo)',
                'items' => $catalogAll['admin']['items'] ?? [],
            ],
        ];

        $roles = Database::fetchAll("SELECT * FROM vai_tro ORDER BY ma_vai_tro_id ASC");
        $logs = Database::fetchAll("SELECT * FROM nhat_ky_phan_quyen ORDER BY ma_log_id DESC LIMIT 30");
        renderDashboard('admin', 'rbac', [
            'pageTitle' => 'Phân quyền Hệ thống',
            'roles' => $roles,
            'logs' => $logs,
            'staffList' => $staffList,
            'selectedStaff' => $selectedStaff,
            'permGroups' => $permGroups,
            'enforceRbac' => ClinicService::shouldEnforceRbac(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function resetDemo()
    {
        ClinicService::resetAdminData();
        $returnAction = $_GET['return'] ?? 'dashboard';
        if (!in_array($returnAction, ['dashboard', 'staff', 'pharmacy', 'services', 'supplies', 'customers', 'settings', 'feedback'], true)) {
            $returnAction = 'dashboard';
        }
        $this->redirect($returnAction, ['msg' => 'reset']);
    }
}
