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
            require_csrf_for_post($action === 'dispense_order');
        }
        if ($action === 'stopImpersonate' || $action === 'stop_impersonate') {
            return;
        }
        if ($action === 'staff') {
            $postAct = $_POST['staff_action'] ?? '';
            $reqTab = $_GET['tab'] ?? 'list';
            if ($postAct === 'save_shifts') {
                $this->requirePerm('adm_shifts');
            } elseif ($reqTab === 'shifts' && $_SERVER['REQUEST_METHOD'] === 'GET') {
                $this->requirePerm('adm_staff');
            } else {
                $this->requirePerm('adm_staff');
            }
            return;
        }
        $permMap = [
            'index' => 'adm_dashboard',
            'dashboard' => 'adm_dashboard',
            'schedules' => 'adm_dashboard',
            'invoices' => 'adm_dashboard',
            'rbac' => 'adm_rbac',
            'profile' => 'adm_dashboard',
            'impersonate' => 'adm_impersonate',
            'resetDemo' => 'adm_settings',
            'reset_demo' => 'adm_settings',
            'pharmacy' => 'adm_pharmacy',
            'dispense_order' => 'adm_pharmacy_dispense',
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
            $isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
                || (($_GET['action'] ?? '') === 'dispense_order')
                || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            if ($isAjax) {
                jsonResponse([
                    'success' => false,
                    'message' => 'Bạn không đủ quyền hạn: ' . (ClinicService::getPermissionMeta((string)$permKey)['label'] ?? $permKey),
                ], 403);
            }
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
                $this->requirePerm('adm_staff_add');
                $res = ClinicService::addStaff($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'staff_added']);
            } elseif ($act === 'update') {
                $this->requirePerm('adm_staff_edit');
                $res = ClinicService::updateStaff($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'staff_updated']);
            } elseif ($act === 'permissions') {
                $this->requirePerm('adm_rbac');
                $res = ClinicService::updateStaffPermissions($_POST);
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'perm_saved']);
            } elseif ($act === 'toggle_status') {
                $this->requirePerm('adm_staff_lock');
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
                $this->requirePerm('adm_shifts');
                ClinicService::saveShiftMatrix($_POST['shifts'] ?? []);
                $this->redirect('staff', ['tab' => 'shifts', 'msg' => 'shifts_saved']);
            }
        }

        if ($tab === 'permissions') {
            $tab = 'list';
        }
        if ($tab === 'list' && !ClinicService::hasAnyPermission(['adm_staff_view', 'adm_staff_add', 'adm_staff_edit', 'adm_staff_lock']) && ClinicService::can('adm_shifts')) {
            $tab = 'shifts';
        }
        $pageTitle = match ($roleFilter) {
            'doctor' => 'Quản lý Bác sĩ & Chuyên khoa',
            'staff' => 'Quản lý Nhân viên Quầy & Dược',
            default => 'Quản trị Nhân sự & Phân ca trực',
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
                $this->requirePerm('adm_pharmacy_add');
                ClinicService::addMedication($_POST);
                $this->redirect('pharmacy', ['msg' => 'med_added']);
            } elseif ($act === 'update_med') {
                $this->requirePerm('adm_pharmacy_edit');
                ClinicService::updateMedication($_POST);
                $this->redirect('pharmacy', ['msg' => 'med_updated']);
            } elseif ($act === 'import_lot') {
                $this->requirePerm('adm_pharmacy_import');
                ClinicService::importMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => 'lot_imported']);
            } elseif ($act === 'update_lot') {
                $this->requirePerm('adm_pharmacy_edit');
                $ok = ClinicService::updateMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_updated' : 'lot_action_failed']);
            } elseif ($act === 'delete_lot') {
                $this->requirePerm('adm_pharmacy_dispose');
                $ok = ClinicService::deleteMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_deleted' : 'lot_action_failed']);
            } elseif ($act === 'dispose_lot') {
                $this->requirePerm('adm_pharmacy_dispose');
                $ok = ClinicService::disposeMedicationLot($_POST);
                $this->redirect('pharmacy', ['msg' => $ok ? 'lot_disposed' : 'dispose_failed']);
            }
        }

        renderDashboard('admin', 'pharmacy', [
            'currentPortal' => 'admin',
            'pageTitle' => 'Kho Dược FEFO & Cảnh báo Hạn dùng',
            'medications' => ClinicService::getMedications(),
            'summary' => ClinicService::getMedicationSummary(),
            'dispensingQueue' => DispensingModel::all(['status' => 'pending']),
            'disposalLogs' => ClinicService::getDisposalLogs(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function dispense_order()
    {
        $this->requirePerm('adm_pharmacy_dispense');
        $id = trim((string)($_POST['id'] ?? ''));
        $result = DispensingModel::dispenseAll($id);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cấp phát thuốc cho đơn ' . $id . ' và trừ tồn kho FEFO.', 'data' => $result]);
    }

    public function invoices()
    {
        $allInvoices = InvoiceModel::all();
        $pendingInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'pending'));
        $paidInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'paid'));
        $totalPaidAmount = array_sum(array_map(fn($i) => max(0.0, (float)($i['total'] ?? 0) - (float)($i['refund_amount'] ?? 0)), $paidInvoices));

        renderDashboard('admin', 'invoices', [
            'contentView' => 'staff/billing',
            'pageTitle' => 'Quản lý Hóa đơn & Doanh thu',
            'isAdminInvoiceView' => true,
            'invoices' => $allInvoices,
            'pendingInvoices' => $pendingInvoices,
            'paidInvoices' => $paidInvoices,
            'totalPaidAmount' => $totalPaidAmount,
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
                $this->requirePerm('adm_services_add');
                ClinicService::addService($_POST);
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_added']);
            } elseif ($act === 'update_service') {
                $this->requirePerm('adm_services_edit');
                ClinicService::updateService($_POST);
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_updated']);
            } elseif ($act === 'toggle_service') {
                $this->requirePerm('adm_services_edit');
                ClinicService::toggleService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_toggled']);
            } elseif ($act === 'delete_service') {
                $this->requirePerm('adm_services_delete');
                ClinicService::deleteService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_deleted']);
            } elseif ($act === 'add_supply') {
                $this->requirePerm('adm_supplies_add');
                ClinicService::addSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                $this->requirePerm('adm_supplies_edit');
                ClinicService::updateSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                $this->requirePerm('adm_supplies_edit');
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                $this->requirePerm('adm_supplies_delete');
                ClinicService::deleteSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_deleted']);
            } elseif ($act === 'add_template') {
                $this->requirePerm('adm_services_add');
                $ok = ClinicService::addPrescriptionTemplate($_POST);
                $this->redirect('services', ['tab' => 'templates', 'msg' => $ok ? 'tpl_added' : 'tpl_failed']);
            } elseif ($act === 'delete_template') {
                $this->requirePerm('adm_services_delete');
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
                $this->requirePerm('adm_supplies_add');
                ClinicService::addSupply($_POST);
                $this->redirect('supplies', ['msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                $this->requirePerm('adm_supplies_edit');
                ClinicService::updateSupply($_POST);
                $this->redirect('supplies', ['msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                $this->requirePerm('adm_supplies_edit');
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('supplies', ['msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                $this->requirePerm('adm_supplies_delete');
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
                $this->requirePerm('adm_feedback_reply');
                ClinicService::moderateFeedback((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'pending', null);
                $this->redirect('feedback', ['tab' => 'reviews', 'msg' => 'review_updated']);
            } elseif ($act === 'reply_review') {
                $this->requirePerm('adm_feedback_reply');
                ClinicService::moderateFeedback((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'approved', $_POST['reply'] ?? '');
                $this->redirect('feedback', ['tab' => 'reviews', 'msg' => 'review_replied']);
            } elseif ($act === 'update_complaint') {
                $this->requirePerm('adm_feedback_reply');
                ClinicService::updateComplaintStatus((int)($_POST['id'] ?? 0), $_POST['status'] ?? 'processing', $_POST['resolution_note'] ?? '');
                $this->redirect('feedback', ['tab' => 'complaints', 'msg' => 'complaint_updated']);
            } elseif ($act === 'decide_cancel') {
                $this->requirePerm('adm_feedback_approve_cancel');
                $resMsg = ClinicService::decideCancelRequest((int)($_POST['id'] ?? 0), $_POST['decision'] ?? 'rejected', $_POST['admin_note'] ?? '');
                $this->redirect('feedback', ['tab' => 'cancel_requests', 'msg' => $resMsg]);
            } elseif ($act === 'decide_refund') {
                $this->requirePerm('adm_feedback_approve_refund');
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
        $tab = $_GET['tab'] ?? 'accounts';
        if (!in_array($tab, ['accounts', 'profiles'], true)) {
            $tab = 'accounts';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['customer_action'] ?? '';
            $tab = $_POST['return_tab'] ?? $tab;
            if (!in_array($tab, ['accounts', 'profiles'], true)) {
                $tab = 'accounts';
            }
            $handleRes = function (array $res) use ($tab) {
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
                $this->redirect('customers', ['tab' => $tab, 'msg' => $res['msg'] ?? 'cust_invalid']);
            };

            if ($act === 'add_customer') {
                $this->requirePerm('adm_customers_account_add');
                $handleRes(ClinicService::addCustomer($_POST));
            } elseif ($act === 'update_customer') {
                $this->requirePerm('adm_customers_account_edit');
                $handleRes(ClinicService::updateCustomer($_POST));
            } elseif ($act === 'change_password') {
                $this->requirePerm('adm_customers_account_edit');
                $handleRes(ClinicService::changeCustomerPassword($_POST));
            } elseif ($act === 'toggle_status') {
                $this->requirePerm('adm_customers_account_lock');
                ClinicService::toggleCustomerStatus((int)($_POST['id'] ?? 0));
                $this->redirect('customers', ['tab' => $tab, 'msg' => 'cust_toggled']);
            } elseif ($act === 'delete_customer') {
                $this->requirePerm('adm_customers_account_lock');
                ClinicService::deleteCustomer((int)($_POST['id'] ?? 0));
                $this->redirect('customers', ['tab' => $tab, 'msg' => 'cust_deleted']);
            } elseif ($act === 'add_child') {
                $this->requirePerm('adm_customers_profile_manage');
                $handleRes(ClinicService::addCustomerChild($_POST));
            } elseif ($act === 'update_child') {
                $this->requirePerm('adm_customers_profile_manage');
                $handleRes(ClinicService::updateCustomerChild($_POST));
            } elseif ($act === 'delete_child') {
                $this->requirePerm('adm_customers_profile_manage');
                $handleRes(ClinicService::deleteCustomerChild((int)($_POST['customer_id'] ?? 0), (int)($_POST['child_id'] ?? 0)));
            }
        }

        renderDashboard('admin', 'customers', [
            'pageTitle' => 'Quản lý Khách hàng',
            'currentTab' => $tab,
            'customers' => ClinicService::getCustomers(),
            'patients' => PatientModel::all(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function schedules()
    {
        // Tab Lịch hẹn: chỉ hiển thị Vắng mặt / Đã đặt lịch / Đã hủy / Chưa đến
        $allAppointments = AppointmentModel::all();
        $filteredAppointments = array_values(array_filter($allAppointments, static function ($a) {
            return in_array((string)($a['workflow_status'] ?? ''), ['khach_vang_mat', 'da_dat_lich', 'da_huy', 'da_huy_luot', 'chua_den'], true);
        }));

        // Tab Lịch khám hôm nay: chỉ hiển thị Chờ khám / Đang khám / Chờ thanh toán
        $allInvoices = InvoiceModel::all();
        $queueAll = QueueModel::all();
        foreach ($queueAll as &$q) {
            if (($q['status'] ?? '') !== 'waiting') {
                $matched = null;
                $emrId = (int)($q['emr_id'] ?? 0);
                $visitGroup = trim((string)($q['visit_group'] ?? ($q['number'] ?? '')));
                foreach ($allInvoices as $inv) {
                    if (($inv['status'] ?? '') === 'cancelled') continue;
                    if (($emrId > 0 && (int)($inv['emr_id'] ?? 0) === $emrId) || ($visitGroup !== '' && trim((string)($inv['visit_group'] ?? '')) === $visitGroup)) {
                        $matched = $inv;
                        break;
                    }
                }
                $invStatus = $matched['status'] ?? 'none';
                if (($q['status'] ?? '') === 'done' && $invStatus === 'pending') {
                    $q['workflow_status'] = 'cho_thanh_toan';
                    $q['status_text'] = 'Chờ thanh toán';
                } elseif (($q['status'] ?? '') === 'done' && $invStatus === 'paid') {
                    $q['workflow_status'] = 'da_thanh_toan';
                    $q['status_text'] = 'Đã thanh toán';
                }
            }
        }
        unset($q);
        $filteredQueues = array_values(array_filter($queueAll, static function ($q) {
            return in_array((string)($q['workflow_status'] ?? ''), ['cho_kham', 'dang_kham', 'cho_thanh_toan'], true);
        }));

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
            'appointments' => $filteredAppointments,
            'queueList' => $filteredQueues,
            'reexams' => $reexams,
            'doctors' => DoctorModel::all(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function rbac()
    {
        $this->requirePerm('adm_rbac');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['rbac_action'] ?? 'save_staff_perms';
            $isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
                || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            if ($act === 'save_staff_perms') {
                $res = ClinicService::updateStaffPermissions($_POST);
                if ($isAjax) {
                    jsonResponse([
                        'success' => !empty($res['ok']),
                        'message' => !empty($res['ok'])
                            ? 'Đã lưu phân quyền mới và ghi nhật ký thành công.'
                            : ($res['error'] ?? 'Không thể cập nhật phân quyền.'),
                        'staff' => $res['staff'] ?? null,
                        'logs' => $res['logs'] ?? [],
                    ], !empty($res['ok']) ? 200 : 400);
                }
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
                $this->redirect('rbac', ['staff_id' => (int)($_POST['id'] ?? 0), 'msg' => $res['msg'] ?? 'perm_saved']);
            }
        }

        $staffList = ClinicService::getStaff();
        $reqStaffId = (int)($_GET['staff_id'] ?? 0);
        $selectedStaff = null;
        foreach ($staffList as $st) {
            if ($reqStaffId > 0 && (int)$st['id'] === $reqStaffId) {
                $selectedStaff = $st;
                break;
            }
        }
        if (!$selectedStaff) {
            foreach ($staffList as $st) {
                if (empty($st['is_super_admin'])) {
                    $selectedStaff = $st;
                    break;
                }
            }
        }
        if (!$selectedStaff && !empty($staffList)) {
            $selectedStaff = $staffList[0];
        }

        $roles = Database::fetchAll("SELECT * FROM vai_tro ORDER BY ma_vai_tro_id ASC");
        renderDashboard('admin', 'rbac', [
            'pageTitle' => 'Phân quyền Nhân sự Chi tiết',
            'staffList' => $staffList,
            'selectedStaff' => $selectedStaff,
            'permModules' => ClinicService::getAssignablePermissionModules(),
            'roles' => $roles,
            'logs' => ClinicService::getPermissionLogs(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function profile()
    {
        $this->requirePerm('adm_dashboard');
        $actor = ClinicService::getCurrentStaff();
        if (!$actor || !ClinicService::isAdminAccount($actor)) {
            $this->requirePerm('adm_rbac');
        }
        $adminId = (int)$actor['id'];

        $reqFrom = trim((string)($_GET['from'] ?? ''));
        if ($reqFrom !== '' && str_starts_with($reqFrom, 'index.php?') && !str_contains($reqFrom, 'action=profile')) {
            $_SESSION['admin_profile_back_url'] = $reqFrom;
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['msg'])) {
            $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
            if ($ref !== '' && str_contains($ref, 'index.php') && !str_contains($ref, 'action=profile')) {
                $pos = strpos($ref, 'index.php');
                if ($pos !== false) {
                    $_SESSION['admin_profile_back_url'] = substr($ref, $pos);
                }
            }
        }
        $backUrl = (string)($_SESSION['admin_profile_back_url'] ?? 'index.php?page=admin&action=dashboard');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['profile_action'] ?? '';
            if ($act === 'update_info') {
                $res = ClinicService::updateAdminProfile($adminId, $_POST);
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
                $this->redirect('profile', ['msg' => $res['msg'] ?? 'admin_profile_invalid']);
            } elseif ($act === 'change_password') {
                $res = ClinicService::changeAdminOwnPassword(
                    $adminId,
                    (string)($_POST['new_password'] ?? ''),
                    (string)($_POST['confirm_password'] ?? '')
                );
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
                $this->redirect('profile', ['msg' => $res['msg'] ?? 'admin_profile_invalid']);
            }
        }

        renderDashboard('admin', 'profile', [
            'pageTitle' => 'Hồ Sơ Cá Nhân Quản Trị Viên',
            'adminProfile' => ClinicService::getStaffById($adminId),
            'backUrl' => $backUrl,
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
