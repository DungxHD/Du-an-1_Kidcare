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
            'resetDemo' => 'adm_settings',
            'reset_demo' => 'adm_settings',
            'pharmacy' => 'adm_pharmacy',
            'services' => 'adm_services',
            'supplies' => 'adm_services',
            'customers' => 'adm_customers',
            'settings' => 'adm_settings',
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
        $lowSupplies = Database::fetchAll(
            "SELECT ten_vat_tu AS name, don_vi_tinh AS unit, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= 100 ORDER BY ton_kho ASC LIMIT 6"
        );

        $doctors = DoctorModel::all();
        $queueAll = QueueModel::all();
        $workingStaff = [];
        $doctorCount = 0;
        $staffCount = 0;

        foreach ($doctors as $doc) {
            if (($doc['status'] ?? 'available') === 'off') {
                continue;
            }
            $dName = (string)($doc['name'] ?? '');
            $docQueueCount = count(array_filter($queueAll, fn($q) => ClinicService::isSameDoctor($q['doctor'] ?? '', $dName)));
            $docDoneCount = count(array_filter($queueAll, fn($q) => ClinicService::isSameDoctor($q['doctor'] ?? '', $dName) && in_array((string)($q['status'] ?? ''), ['done', 'completed'], true)));
            $isBusy = (($doc['status'] ?? 'available') === 'busy');
            $doctorCount++;
            $workingStaff[] = [
                'name' => $dName,
                'role_type' => 'doctor',
                'role_label' => 'Bác sĩ Nhi khoa',
                'status_text' => $isBusy ? 'Đang khám' : 'Sẵn sàng',
                'is_busy' => $isBusy,
                'done_today' => $docDoneCount,
                'total_today' => $docQueueCount,
            ];
        }

        $nonDocRows = Database::fetchAll(
            "SELECT u.ho_va_ten, v.ten_ma_vai_tro, v.ten_hien_thi, u.chuc_danh_hien_thi
             FROM nguoi_dung u
             JOIN vai_tro v ON v.ma_vai_tro_id = u.ma_vai_tro_id
             WHERE u.ma_vai_tro_id IN (3, 4) AND u.trang_thai_hoat_dong = 1
             ORDER BY u.ma_vai_tro_id ASC, u.ma_nguoi_dung_id ASC"
        );
        foreach ($nonDocRows as $stRow) {
            $staffCount++;
            $roleLabel = trim((string)($stRow['chuc_danh_hien_thi'] ?? ''));
            if ($roleLabel === '') {
                $roleLabel = (string)($stRow['ten_hien_thi'] ?? 'Nhân viên phòng khám');
            }
            $workingStaff[] = [
                'name' => (string)$stRow['ho_va_ten'],
                'role_type' => 'staff',
                'role_label' => $roleLabel,
                'status_text' => 'Đang trực quầy',
                'is_busy' => false,
                'done_today' => null,
                'total_today' => null,
            ];
        }

        return [
            'med_alerts' => ClinicService::getMedicationSummary()['alerts'] ?? [],
            'low_supplies' => $lowSupplies,
            'working_staff' => $workingStaff,
            'working_doctor_count' => $doctorCount,
            'working_other_staff_count' => $staffCount,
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
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
                $this->redirect('staff', $redirectParams + ['msg' => $res['msg'] ?? 'staff_added']);
            } elseif ($act === 'update') {
                $this->requirePerm('adm_staff_edit');
                $res = ClinicService::updateStaff($_POST);
                if (empty($res['ok']) && !empty($res['error'])) {
                    $_SESSION['admin_flash_error'] = $res['error'];
                }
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
            'doctor' => 'Quản lý Bác sĩ',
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
            $isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
                || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
                || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            if ($act === 'add_med') {
                $this->requirePerm('adm_pharmacy_add');
                ClinicService::addMedication($_POST);
                $this->redirect('pharmacy', ['msg' => 'med_added']);
            } elseif ($act === 'update_med') {
                $this->requirePerm('adm_pharmacy_edit');
                $res = ClinicService::updateMedication($_POST);
                if ($isAjax) {
                    $ok = !empty($res['ok']);
                    $msgText = !$ok
                        ? ($res['error'] ?? 'Không thể cập nhật thông tin thuốc.')
                        : (!empty($res['price_scheduled'])
                            ? 'Đã lưu thông tin thuốc. Giá bán mới sẽ tự động áp dụng từ 00:00 ngày ' . ($res['effective_date_vn'] ?? 'mai') . ' (giữ nguyên giá hôm nay & lịch sử cũ).'
                            : 'Đã cập nhật thông tin thuốc thành công.');
                    jsonResponse([
                        'success' => $ok,
                        'message' => $msgText,
                        'price_scheduled' => !empty($res['price_scheduled']),
                        'effective_date_vn' => $res['effective_date_vn'] ?? null,
                        'medication' => $res['medication'] ?? null,
                    ], $ok ? 200 : 400);
                }
                $this->redirect('pharmacy', ['msg' => !empty($res['price_scheduled']) ? 'med_price_scheduled' : 'med_updated']);
            } elseif ($act === 'cancel_scheduled_price') {
                $this->requirePerm('adm_pharmacy_edit');
                $medId = (int)($_POST['id'] ?? 0);
                ClinicService::cancelScheduledPriceChange('medication', $medId);
                if ($isAjax) {
                    jsonResponse([
                        'success' => true,
                        'message' => 'Đã hủy lịch hẹn đổi giá bán thuốc cho ngày mai.',
                        'medication' => ClinicService::getMedicationById($medId),
                    ]);
                }
                $this->redirect('pharmacy', ['msg' => 'price_schedule_cancelled']);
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
            'disposalLogs' => ClinicService::getDisposalLogs(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function invoices()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['invoice_action'] ?? '';
            if ($act === 'decide_refund') {
                $resMsg = ClinicService::decideRefundRequest(
                    (int)($_POST['id'] ?? 0),
                    (string)($_POST['decision'] ?? 'rejected'),
                    (string)($_POST['admin_note'] ?? '')
                );
                $this->redirect('invoices', ['msg' => $resMsg]);
            }
        }

        $allInvoices = InvoiceModel::all();
        $pendingInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'pending'));
        $paidInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'paid'));
        $refundPendingInvoices = array_values(array_filter($allInvoices, fn($i) => ($i['refund_status'] ?? '') === 'refund_pending'));
        $totalPaidAmount = array_sum(array_map(fn($i) => max(0.0, (float)($i['total'] ?? 0) - (float)($i['refund_amount'] ?? 0)), $paidInvoices));

        renderDashboard('admin', 'invoices', [
            'pageTitle' => 'Quản lý Hóa đơn & Duyệt hoàn tiền',
            'invoices' => $allInvoices,
            'pendingInvoices' => $pendingInvoices,
            'paidInvoices' => $paidInvoices,
            'refundPendingInvoices' => $refundPendingInvoices,
            'totalPaidAmount' => $totalPaidAmount,
            'settings' => ClinicService::getSettings(),
            'servicesCatalog' => ClinicService::getServices(true),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function services()
    {
        $tab = $_GET['tab'] ?? 'services';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['catalog_action'] ?? '';
            $tab = $_POST['return_tab'] ?? $tab;
            $isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax'])
                || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
                || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            if ($act === 'add_service') {
                $this->requirePerm('adm_services_add');
                ClinicService::addService($_POST);
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_added']);
            } elseif ($act === 'update_service') {
                $this->requirePerm('adm_services_edit');
                $res = ClinicService::updateService($_POST);
                if ($isAjax) {
                    $ok = !empty($res['ok']);
                    $msgText = !$ok
                        ? ($res['error'] ?? 'Không thể cập nhật dịch vụ.')
                        : (!empty($res['price_scheduled'])
                            ? 'Đã lưu dịch vụ. Đơn giá mới sẽ tự động áp dụng từ 00:00 ngày ' . ($res['effective_date_vn'] ?? 'mai') . ' (giữ nguyên giá hôm nay & lịch sử cũ).'
                            : 'Đã cập nhật thông tin dịch vụ thành công.');
                    jsonResponse([
                        'success' => $ok,
                        'message' => $msgText,
                        'price_scheduled' => !empty($res['price_scheduled']),
                        'effective_date_vn' => $res['effective_date_vn'] ?? null,
                        'service' => $res['service'] ?? null,
                    ], $ok ? 200 : 400);
                }
                $this->redirect('services', ['tab' => 'services', 'msg' => !empty($res['price_scheduled']) ? 'srv_price_scheduled' : 'srv_updated']);
            } elseif ($act === 'cancel_scheduled_price') {
                $this->requirePerm('adm_services_edit');
                $srvId = (int)($_POST['id'] ?? 0);
                ClinicService::cancelScheduledPriceChange('service', $srvId);
                if ($isAjax) {
                    jsonResponse([
                        'success' => true,
                        'message' => 'Đã hủy lịch hẹn đổi giá dịch vụ cho ngày mai.',
                        'service' => ClinicService::getServiceById($srvId),
                    ]);
                }
                $this->redirect('services', ['tab' => 'services', 'msg' => 'price_schedule_cancelled']);
            } elseif ($act === 'toggle_service') {
                $this->requirePerm('adm_services_edit');
                ClinicService::toggleService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_toggled']);
            } elseif ($act === 'delete_service') {
                $this->requirePerm('adm_services_delete');
                ClinicService::deleteService((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'services', 'msg' => 'srv_deleted']);
            } elseif ($act === 'add_supply') {
                $this->requirePerm('adm_services_add');
                ClinicService::addSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                $this->requirePerm('adm_services_edit');
                ClinicService::updateSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                $this->requirePerm('adm_services_edit');
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                $this->requirePerm('adm_services_delete');
                ClinicService::deleteSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_deleted']);
            }
        }

        if (!in_array($tab, ['services', 'supplies'], true)) {
            $tab = 'services';
        }

        renderDashboard('admin', 'services', [
            'pageTitle' => 'Quản lý Dịch vụ & Kho Vật tư',
            'currentTab' => $tab,
            'services' => ClinicService::getServices(false),
            'supplies' => ClinicService::getSupplies(false),
            'rooms' => ClinicService::getRooms(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function supplies()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['catalog_action'] ?? '';
            if ($act === 'add_supply') {
                $this->requirePerm('adm_services_add');
                ClinicService::addSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_added']);
            } elseif ($act === 'update_supply') {
                $this->requirePerm('adm_services_edit');
                ClinicService::updateSupply($_POST);
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_updated']);
            } elseif ($act === 'toggle_supply') {
                $this->requirePerm('adm_services_edit');
                ClinicService::toggleSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_toggled']);
            } elseif ($act === 'delete_supply') {
                $this->requirePerm('adm_services_delete');
                ClinicService::deleteSupply((int)($_POST['id'] ?? 0));
                $this->redirect('services', ['tab' => 'supplies', 'msg' => 'sup_deleted']);
            }
        }

        $this->redirect('services', ['tab' => 'supplies']);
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
        if (!in_array($returnAction, ['dashboard', 'staff', 'pharmacy', 'services', 'supplies', 'customers', 'settings', 'invoices'], true)) {
            $returnAction = 'dashboard';
        }
        $this->redirect($returnAction, ['msg' => 'reset']);
    }
}
