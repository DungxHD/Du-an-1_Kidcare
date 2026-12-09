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
            'reception' => ['stf_reception', false],
            'new_visit' => ['stf_reception', false],
            'search_patient' => ['stf_reception', true],
            'cross_search_patient' => ['stf_reception', true],
            'visit_progress' => ['stf_reception', true],
            'patient_profile' => ['stf_reception', true],
            'register_patient' => ['stf_reception', true],
            'checkin_patient' => ['stf_reception', true],
            'mark_arrived' => ['stf_reception', true],
            'save_fixed_profile' => ['stf_reception', true],
            'complete_checkin_vitals' => ['stf_reception', true],
            'mark_no_show' => ['stf_reception', true],
            'walkin_no_show_recheck' => ['stf_reception', true],
            'patient_history' => ['stf_reception', true],
            'sync_tick' => ['stf_reception', true],
            'queue' => ['stf_queue', false],
            'queue_list' => ['stf_queue', true],
            'queue_confirm' => ['stf_queue', true],
            'queue_call_next' => ['stf_queue', true],
            'queue_call_again' => ['stf_queue', true],
            'queue_toggle_hold' => ['stf_queue', true],
            'queue_toggle_family' => ['stf_queue', true],
            'queue_start' => ['stf_queue', true],
            'queue_complete' => ['stf_queue', true],
            'queue_cancel' => ['stf_queue', true],
            'queue_priority' => ['stf_queue', true],
            'queue_assign_room' => ['stf_queue', true],
            'queue_reassign_doctor' => ['stf_queue', true],
            'scheduling' => ['stf_scheduling', false],
            'appointments' => ['stf_appointments', false],
            'appointments_list' => ['stf_appointments', true],
            'slots_schedule' => ['stf_appointments', true],
            'staff_logs' => ['stf_appointments', true],
            'assign_room' => ['stf_scheduling', true],
            'set_doctor_status' => ['stf_scheduling', true],
            'create_appointment' => ['stf_appointments', true],
            'cancel_appointment' => ['stf_appointments', true],
            'bulk_cancel_appointments' => ['stf_appointments', true],
            'restore_appointment' => ['stf_appointments', true],
            'confirm_appointment' => ['stf_appointments', true],
            'reschedule_appointment' => ['stf_appointments', true],
            'update_appointment' => ['stf_appointments', true],
            'assign_appointment_doctor' => ['stf_appointments', true],
            'appointment_checkin' => ['stf_appointments', true],
            'reassign_doctor' => ['stf_appointments', true],
            'billing' => ['stf_cashier', false],
            'invoice_for_patient' => ['stf_cashier', true],
            'invoice_create' => ['stf_cashier', true],
            'invoice_add_service' => ['stf_cashier', true],
            'invoice_set_med_choice' => ['stf_cashier', true],
            'invoice_set_medications' => ['stf_cashier', true],
            'invoice_pay' => ['stf_cashier', true],
            'invoice_update_paid' => ['stf_cashier', true],
            'invoice_cancel' => ['stf_cashier', true],
            'invoice_request_cancel' => ['stf_cashier', true],
            'invoice_refund' => ['stf_cashier', true],
            'pharmacy' => ['stf_dispense', false],
            'dispensing' => ['stf_dispense', false],
            'dispense_order' => ['stf_dispense', true],
            'restock_medication' => ['stf_dispense', true],
            'medication_shortage' => ['stf_dispense', true],
        ];
        if (isset($map[$action])) {
            [$permKey, $isJson] = $map[$action];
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
        $queue = $this->enrichQueueWithInvoices(QueueModel::all());
        $waiting = array_values(array_filter($queue, fn($q) => ($q['status'] ?? '') === 'waiting'));
        usort($waiting, fn($a, $b) => strcmp((string)($a['estimated_time'] ?? $a['time'] ?? ''), (string)($b['estimated_time'] ?? $b['time'] ?? '')) ?: ((int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0)));

        $allInvoices = InvoiceModel::all();
        $paidToday = array_filter($allInvoices, fn($i) => ($i['status'] ?? '') === 'paid');
        $cashTotal = 0.0;
        $vietqrTotal = 0.0;
        foreach ($paidToday as $inv) {
            $amt = max(0.0, (float)($inv['total'] ?? 0) - (float)($inv['refund_amount'] ?? 0));
            if (strtolower((string)($inv['payment_method'] ?? '')) === 'cash') {
                $cashTotal += $amt;
            } else {
                $vietqrTotal += $amt;
            }
        }

        $todayIso = date('Y-m-d');
        $todayAppts = AppointmentModel::all();
        $pendingCheckinAppts = array_values(array_filter(
            $todayAppts,
            fn($a) => ($a['date_iso'] ?? '') === $todayIso && in_array($a['workflow_status'] ?? '', ['chua_den', 'da_den_thieu_thong_tin'], true)
        ));
        usort($pendingCheckinAppts, fn($a, $b) => strcmp((string)($a['time'] ?? ''), (string)($b['time'] ?? '')));

        $lowSupplies = Database::fetchAll("SELECT ten_vat_tu AS name, don_vi_tinh AS unit, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= 25 ORDER BY ton_kho ASC LIMIT 5");

        renderDashboard('staff', 'dashboard', [
            'pageTitle' => $this->getPageTitle('dashboard'),
            'stats' => [
                'waiting' => count($waiting),
                'in_progress' => count(array_filter($queue, fn($q) => ($q['status'] ?? '') === 'in-progress')),
                'completed_today' => count(array_filter($queue, fn($q) => in_array($q['status'] ?? '', ['done', 'waiting_payment', 'paid'], true))),
                'pending_billing' => count(InvoiceModel::all(['status' => 'pending'])),
                'pending_dispensing' => count(DispensingModel::all(['status' => 'pending'])),
            ],
            'nextQueue' => array_slice($waiting, 0, 8),
            'rooms' => RoomModel::all(),
            'urgentBills' => array_slice(InvoiceModel::all(['status' => 'pending']), 0, 5),
            'pendingCheckinAppts' => array_slice($pendingCheckinAppts, 0, 5),
            'cashierSummary' => ['cash' => $cashTotal, 'vietqr' => $vietqrTotal, 'total' => $cashTotal + $vietqrTotal],
            'lowStockMeds' => array_slice(MedicationModel::lowStockList(), 0, 5),
            'lowSupplies' => $lowSupplies,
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
        $todayPending = array_values(array_filter($todayAppointments, fn($a) => in_array($a['workflow_status'] ?? '', ['chua_den', 'da_den_thieu_thong_tin'], true)));
        $noShowList = array_values(array_filter($allAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat'));
        $unifiedPack = $this->buildUnifiedReceptionCases($queueAll, $todayAppointments, $noShowList);
        $settings = ClinicService::getSettings();
        renderDashboard('staff', 'reception', [
            'pageTitle' => $this->getPageTitle('reception'),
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
            'settings' => $settings,
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'syncTick' => WorkflowStore::getSyncTick(),
        ]);
    }

    public function new_visit()
    {
        $settings = ClinicService::getSettings();
        renderDashboard('staff', 'new_visit', [
            'pageTitle' => $this->getPageTitle('new_visit'),
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'doctorWaitCounts' => $this->buildDoctorWaitCounts(),
            'settings' => $settings,
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'syncTick' => WorkflowStore::getSyncTick(),
        ]);
    }

    /**
     * Hợp nhất hàng đợi khám, lịch hẹn hôm nay và khách vắng mặt (khử trùng lặp theo ID)
     * phục vụ 5 mục lọc: Tất cả / Chờ khám / Chưa đến / Đã khám & Thanh toán / Hủy lịch.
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
            $timeShort = substr((string)($q['time'] ?? '08:00'), 0, 5);
            $shiftKey = WorkflowStore::detectShiftKey($timeShort);
            $sections = ['all'];
            if ($wfKey === 'cho_kham') {
                $sections[] = 'waiting';
            } elseif ($wfKey === 'da_thanh_toan') {
                $sections[] = 'paid';
            } elseif ($wfKey === 'da_huy_luot') {
                $sections[] = 'cancelled';
            }
            $items[] = [
                'uid' => 'q_' . (int)($q['id'] ?? 0),
                'source' => 'queue',
                'wf_key' => $wfKey,
                'shift_key' => $shiftKey,
                'sections' => $sections,
                'search_text' => mb_strtolower(trim(
                    ($q['patient_name'] ?? '') . ' ' . ($q['parent_name'] ?? '') . ' ' . ($q['phone'] ?? '')
                    . ' ' . implode(' ', $q['doctors_list'] ?? [$q['doctor'] ?? '']) . ' ' . ($q['symptoms'] ?? '')
                ), 'UTF-8'),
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
            $shiftKey = (string)($ap['shift_key'] ?? WorkflowStore::detectShiftKey((string)($ap['time'] ?? '08:00')));
            $sections = ['all'];
            if (in_array($wfKey, ['chua_den', 'da_dat_lich'], true)) {
                $sections[] = 'not_arrived';
            } elseif ($wfKey === 'da_thanh_toan') {
                $sections[] = 'paid';
            } elseif (in_array($wfKey, ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)) {
                $sections[] = 'cancelled';
            } elseif ($wfKey === 'cho_kham') {
                $sections[] = 'waiting';
            }
            $items[] = [
                'uid' => 'a_' . $apId,
                'source' => 'appt',
                'wf_key' => $wfKey,
                'shift_key' => $shiftKey,
                'sections' => $sections,
                'search_text' => mb_strtolower(trim(
                    ($ap['patient'] ?? '') . ' ' . ($ap['parent_name'] ?? '') . ' ' . ($ap['phone'] ?? '')
                    . ' ' . ($ap['doctor'] ?? '') . ' ' . ($ap['reason'] ?? '')
                ), 'UTF-8'),
                'raw' => $ap,
            ];
        }

        foreach ($noShowList as $ns) {
            $nsId = (int)($ns['db_id'] ?? 0);
            if ($nsId > 0 && (isset($linkedApptIds[$nsId]) || isset($seenApptIds[$nsId]))) {
                continue;
            }
            $shiftKey = (string)($ns['shift_key'] ?? WorkflowStore::detectShiftKey((string)($ns['time'] ?? '08:00')));
            $items[] = [
                'uid' => 'ns_' . $nsId,
                'source' => 'appt',
                'wf_key' => 'khach_vang_mat',
                'shift_key' => $shiftKey,
                'sections' => ['cancelled'],
                'search_text' => mb_strtolower(trim(
                    ($ns['patient'] ?? '') . ' ' . ($ns['parent_name'] ?? '') . ' ' . ($ns['phone'] ?? '')
                    . ' ' . ($ns['doctor'] ?? '') . ' ' . ($ns['cancel_reason'] ?? '')
                ), 'UTF-8'),
                'raw' => $ns,
            ];
        }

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
        renderDashboard('staff', 'queue', [
            'pageTitle' => $this->getPageTitle('queue'),
            'queueList' => $this->enrichQueueWithInvoices(QueueModel::all()),
            'rooms' => RoomModel::all(),
            'medications' => MedicationModel::all(),
            'doctors' => DoctorModel::all(),
            'settings' => ClinicService::getSettings(),
        ]);
    }

    private function enrichQueueWithInvoices(array $queueList): array
    {
        $invoices = InvoiceModel::all();
        foreach ($queueList as &$q) {
            $matched = null;
            $pid = (int)($q['patient_id'] ?? 0);
            $qPhone = $q['phone'] ?? '';
            $qName = $q['patient_name'] ?? '';
            foreach ($invoices as $inv) {
                if (($inv['status'] ?? '') === 'cancelled') continue;
                if ($pid > 0 && (int)($inv['source_exam_pid'] ?? 0) === $pid) {
                    $matched = $inv;
                    break;
                }
                if ($qPhone !== '' && ($inv['phone'] ?? '') === $qPhone && ($inv['patient'] ?? '') === $qName) {
                    $matched = $inv;
                    break;
                }
            }
            $q['invoice_id'] = $matched['id'] ?? null;
            $q['invoice_status'] = $matched['status'] ?? 'none';
            if (($q['status'] ?? '') === 'done' && ($q['invoice_status'] ?? '') === 'pending') {
                $q['status'] = 'waiting_payment';
                $q['status_text'] = 'Chờ thanh toán';
            } elseif (($q['status'] ?? '') === 'done' && ($q['invoice_status'] ?? '') === 'paid') {
                $q['status'] = 'paid';
                $q['status_text'] = 'Đã thanh toán';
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
        renderDashboard('staff', 'scheduling', [
            'pageTitle' => $this->getPageTitle('scheduling'),
            'rooms' => RoomModel::all(),
            'doctors' => DoctorModel::all(),
            'queueWaiting' => QueueModel::all(['status' => 'waiting']),
            'queueInProgress' => QueueModel::all(['status' => 'in-progress']),
            'appointmentsToday' => AppointmentModel::all(['date' => date('d/m/Y')]),
        ]);
    }

    public function appointments()
    {
        WorkflowStore::sweepNoShowAppointments();
        $settings = ClinicService::getSettings();
        renderDashboard('staff', 'appointments', [
            'pageTitle' => $this->getPageTitle('appointments'),
            'appointments' => AppointmentModel::all(),
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'shiftsConfig' => WorkflowStore::getShiftConfig($settings),
            'maxPerSlot' => max(1, (int)($settings['max_per_slot'] ?? 1)),
            'selectedDoctorFilter' => trim($_GET['doctor'] ?? ''),
            'selectedRoomFilter' => trim($_GET['room'] ?? ''),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'doctorWaitCounts' => $this->buildDoctorWaitCounts(),
            'staffLogs' => WorkflowStore::getStaffLogs(60),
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
        ]);
    }

    public function pharmacy()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['med_action'] ?? '';
            $msg = '';
            if ($act === 'add_med') {
                ClinicService::addMedication($_POST);
                $msg = 'med_added';
            } elseif ($act === 'update_med') {
                ClinicService::updateMedication($_POST);
                $msg = 'med_updated';
            } elseif ($act === 'import_lot') {
                ClinicService::importMedicationLot($_POST);
                $msg = 'lot_imported';
            } elseif ($act === 'update_lot') {
                $ok = ClinicService::updateMedicationLot($_POST);
                $msg = $ok ? 'lot_updated' : 'lot_action_failed';
            } elseif ($act === 'delete_lot') {
                $ok = ClinicService::deleteMedicationLot($_POST);
                $msg = $ok ? 'lot_deleted' : 'lot_action_failed';
            } elseif ($act === 'dispose_lot') {
                $ok = ClinicService::disposeMedicationLot($_POST);
                $msg = $ok ? 'lot_disposed' : 'dispose_failed';
            }
            header('Location: index.php?page=staff&action=pharmacy' . ($msg !== '' ? '&msg=' . urlencode($msg) : ''));
            exit;
        }

        renderDashboard('staff', 'pharmacy', [
            'contentView' => 'admin/pharmacy',
            'currentPortal' => 'staff',
            'pageTitle' => $this->getPageTitle('pharmacy'),
            'medications' => ClinicService::getMedications(),
            'summary' => ClinicService::getMedicationSummary(),
            'disposalLogs' => ClinicService::getDisposalLogs(),
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function dispensing()
    {
        renderDashboard('staff', 'dispensing', [
            'pageTitle' => $this->getPageTitle('dispensing'),
            'dispensingQueue' => DispensingModel::all(['status' => 'pending']),
            'dispensedHistory' => DispensingModel::all(['status' => 'dispensed']),
            'waitingPaymentQueue' => DispensingModel::all(['status' => 'waiting_payment']),
            'medications' => MedicationModel::all(),
            'lowStock' => MedicationModel::lowStockList(),
        ]);
    }

    private function getPageTitle(string $action): string
    {
        return match ($action) {
            'reception' => 'Danh sách khám',
            'new_visit' => 'Thêm ca khám mới & Tạo hồ sơ',
            'queue' => 'Danh sách khám',
            'scheduling' => 'Phân ca & Phòng khám',
            'appointments' => 'Quản lý Lịch hẹn',
            'billing' => 'Quản lý Hóa đơn & Thu ngân',
            'pharmacy' => 'Quản lý Thuốc & Kho Dược',
            'dispensing' => 'Quầy Dược & Cấp phát FEFO',
            default => 'Dashboard Vận hành Quầy',
        };
    }

    public function search_patient()
    {
        $phone = preg_replace('/\s+/', '', trim((string)($_GET['phone'] ?? $_POST['phone'] ?? '')));
        $name = trim((string)($_GET['name'] ?? $_POST['name'] ?? ''));
        $query = $phone !== '' ? $phone : $name;
        if ($query === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập số điện thoại hoặc tên bệnh nhi cần tra cứu.'], 422);
        }
        $isDigits = preg_match('/^\d{3,}$/', $query) === 1;
        $patients = $isDigits ? PatientModel::searchByPhone($query) : PatientModel::searchByName($query);
        $todayIso = date('Y-m-d');
        $allAppts = AppointmentModel::all();
        $matchedAppts = [];

        foreach ($allAppts as $a) {
            if (($a['status'] ?? '') === 'cancelled') {
                continue;
            }
            $aPhone = preg_replace('/\s+/', '', (string)($a['phone'] ?? ''));
            $aName = mb_strtolower((string)($a['patient'] ?? '') . ' ' . (string)($a['parent_name'] ?? ''), 'UTF-8');
            $hit = ($isDigits && str_contains($aPhone, $query)) || (!$isDigits && str_contains($aName, mb_strtolower($query, 'UTF-8')));
            if ($hit) {
                $matchedAppts[] = $a;
            }
        }

        foreach ($patients as &$p) {
            $pPhone = preg_replace('/\s+/', '', (string)($p['guardian_phone'] ?? $p['phone'] ?? ''));
            $pNameLower = mb_strtolower(trim((string)($p['name'] ?? '')), 'UTF-8');
            $matchedToday = null;
            $matchedOtherDay = null;
            foreach ($allAppts as $a) {
                if (($a['phone'] ?? '') !== $pPhone || ($a['status'] ?? '') === 'cancelled') {
                    continue;
                }
                $sameChild = (!empty($a['patient_id']) && (int)$a['patient_id'] === (int)$p['id'])
                    || (mb_strtolower(trim((string)$a['patient']), 'UTF-8') === $pNameLower);
                if (!$sameChild) {
                    continue;
                }
                if (($a['date_iso'] ?? '') === $todayIso && $matchedToday === null) {
                    $matchedToday = $a;
                } elseif (($a['date_iso'] ?? '') > $todayIso && $matchedOtherDay === null) {
                    $matchedOtherDay = $a;
                }
            }
            $p['pending_appointment'] = $matchedToday;
            $p['other_day_appointment'] = $matchedOtherDay;
            $p['locked_account'] = WorkflowStore::isUserAccountLocked($pPhone);
            $p['has_history'] = WorkflowStore::hasChildCompletedVisit((int)$p['id']) || WorkflowStore::hasVisitHistory($pPhone);
            $p['past_visits'] = array_values(array_filter(
                ClinicService::getCustomerMedicalRecords($pPhone),
                fn($rec) => ((int)($rec['patient_id'] ?? 0) === (int)$p['id'])
                    || (mb_strtolower(trim((string)($rec['child_name'] ?? '')), 'UTF-8') === $pNameLower)
            ));
        }
        unset($p);

        $lockedPhoneWarning = $isDigits ? WorkflowStore::isUserAccountLocked($query) : null;
        jsonResponse([
            'success' => true,
            'patients' => $patients,
            'appointments' => $matchedAppts,
            'locked_warning' => $lockedPhoneWarning,
        ]);
    }

    public function cross_search_patient()
    {
        $name = trim((string)($_GET['name'] ?? $_POST['name'] ?? ''));
        $dob = trim((string)($_GET['dob'] ?? $_POST['dob'] ?? ''));
        $matches = PatientModel::findCrossMatch($name, $dob);
        jsonResponse(['success' => true, 'matches' => $matches]);
    }

    public function slots_schedule()
    {
        $date = trim((string)($_GET['date'] ?? $_POST['date'] ?? date('Y-m-d')));
        $rawDocs = $_GET['doctors'] ?? $_POST['doctors'] ?? [];
        if (is_string($rawDocs)) {
            $rawDocs = array_filter(array_map('trim', explode(',', $rawDocs)));
        }
        $specialty = trim((string)($_GET['specialty'] ?? $_POST['specialty'] ?? ''));
        $excludeId = (int)($_GET['exclude_id'] ?? $_POST['exclude_id'] ?? 0);
        $payload = WorkflowStore::buildShiftSchedule($date, (array)$rawDocs, $specialty, $excludeId);
        jsonResponse(['success' => true] + $payload);
    }

    public function mark_arrived()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu mã lịch hẹn.'], 422);
        }
        $res = AppointmentModel::markArrived($id, ['staff_actor' => $this->staffActorName()]);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        $pat = PatientModel::find($res['patient_id'] ?? 0);
        $needsLt08 = empty($pat) || !WorkflowStore::isChildProfileComplete($pat);
        $needsLt09 = empty($res['vitals_completed']);
        jsonResponse([
            'success' => true,
            'message' => 'Đã ghi nhận khách đến quầy ([Đã đến - Thiếu thông tin]).',
            'appointment' => $res,
            'patient' => $pat,
            'needs_lt08' => $needsLt08,
            'needs_lt09' => $needsLt09,
        ]);
    }

    /**
     * Form LT-08: Hoàn thiện / Chỉnh sửa / Thêm mới hồ sơ cố định Phụ huynh & Bé (không ghi sinh hiệu lượt vào đây)
     */
    public function save_fixed_profile()
    {
        $mode = trim((string)($_POST['mode'] ?? 'edit')); // 'new', 'edit', 'add_child'
        $parentName = trim((string)($_POST['parent_name'] ?? ''));
        $phone = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? '')));
        $childName = trim((string)($_POST['child_name'] ?? ''));
        $dobRaw = trim((string)($_POST['dob'] ?? ''));
        $gender = str_contains(mb_strtolower((string)($_POST['gender'] ?? '')), 'nữ') ? 'Nữ' : 'Nam';
        $allergy = trim((string)($_POST['allergy'] ?? 'Không ghi nhận'));
        $condition = trim((string)($_POST['condition'] ?? 'Không có'));
        $bloodType = trim((string)($_POST['blood_type'] ?? ''));
        $nationalId = trim((string)($_POST['national_id'] ?? ''));
        $fixedNotes = trim((string)($_POST['fixed_notes'] ?? ''));
        $relation = trim((string)($_POST['relation'] ?? 'Cha/Mẹ'));
        $secondaryPhone = preg_replace('/\D+/', '', trim((string)($_POST['secondary_phone'] ?? '')));
        $address = trim((string)($_POST['address'] ?? ''));
        $parentCccd = trim((string)($_POST['parent_cccd'] ?? ''));

        if ($secondaryPhone !== '' && !preg_match('/^0\d{9}$/', $secondaryPhone)) {
            jsonResponse(['success' => false, 'message' => 'SĐT phụ phải gồm đúng 10 chữ số bắt đầu bằng 0.'], 422);
        }
        if ($parentCccd !== '' && !preg_match('/^\d{12}$/', $parentCccd)) {
            jsonResponse(['success' => false, 'message' => 'Số CCCD phụ huynh phải gồm đúng 12 chữ số.'], 422);
        }
        $relinkPatientId = (int)($_POST['relink_patient_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $weightInput = trim((string)($_POST['weight'] ?? ''));
        $heightInput = trim((string)($_POST['height'] ?? ''));
        $hasVitalsInput = ($weightInput !== '' || $heightInput !== '');

        if ($phone === '' || $parentName === '' || $childName === '' || $dobRaw === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập đầy đủ Họ tên phụ huynh, SĐT, Họ tên bé và Ngày sinh.'], 422);
        }
        $dobIso = ClinicService::toIsoDate($dobRaw);
        if (!$dobIso || $dobIso > date('Y-m-d')) {
            jsonResponse(['success' => false, 'message' => 'Ngày sinh của bé không hợp lệ hoặc lớn hơn hôm nay.'], 422);
        }

        // Chỉ gắn với tài khoản phụ huynh có sẵn (nếu có); không tự động tạo tài khoản đăng nhập mới
        $parentUserRow = Database::fetchOne("SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1", [$phone]);
        $parentUserId = (int)($parentUserRow['ma_nguoi_dung_id'] ?? 0);
        $accountCreated = false;
        if ($parentUserId > 0) {
            WorkflowStore::patchMeta('wf_user_' . $parentUserId, array_filter([
                'relation' => $relation,
                'secondary_phone' => $secondaryPhone,
                'address' => $address,
                'cccd' => $parentCccd,
            ], fn($v) => $v !== ''));
        }

        $savedPatient = null;
        if ($relinkPatientId > 0) {
            // Liên kết chéo sang hồ sơ bé đã tồn tại từ SĐT khác
            $oldPatId = $patientId;
            if ($apptId > 0) {
                Database::execute("UPDATE phieu_hen_kham SET ma_benh_nhi_id = ? WHERE ma_phieu_hen_id = ?", [$relinkPatientId, $apptId]);
            }
            if ($oldPatId > 0 && $oldPatId !== $relinkPatientId && WorkflowStore::isPlaceholderPatient($oldPatId)) {
                try {
                    Database::execute("DELETE FROM ho_so_benh_nhi WHERE ma_benh_nhi_id = ?", [$oldPatId]);
                    WorkflowStore::deleteMeta('wf_pat_' . $oldPatId);
                } catch (Throwable $e) {
                }
            }
            $savedPatient = PatientModel::update($relinkPatientId, [
                'name' => $childName,
                'dob' => $dobIso,
                'gender' => $gender,
                'weight' => $weightInput,
                'height' => $heightInput,
                'allergy' => $allergy,
                'condition' => $condition,
                'blood_type' => $bloodType,
                'national_id' => $nationalId,
                'fixed_notes' => $fixedNotes,
                'parent_relation' => $relation,
                'secondary_phone' => $secondaryPhone,
                'address' => $address,
                'parent_cccd' => $parentCccd,
            ], $hasVitalsInput);
        } elseif ($patientId > 0 && WorkflowStore::isPlaceholderPatient($patientId)) {
            WorkflowStore::promotePlaceholderPatient($patientId, [
                'name' => $childName,
                'dob' => $dobIso,
                'gender' => $gender,
                'parent_name' => $parentName,
                'phone' => $phone,
                'parent_user_id' => $parentUserId,
                'allergy' => $allergy,
                'condition' => $condition,
                'blood_type' => $bloodType,
                'national_id' => $nationalId,
                'fixed_notes' => $fixedNotes,
                'parent_relation' => $relation,
                'secondary_phone' => $secondaryPhone,
                'address' => $address,
                'parent_cccd' => $parentCccd,
            ]);
            if ($hasVitalsInput) {
                PatientModel::update($patientId, ['weight' => $weightInput, 'height' => $heightInput], true);
            }
            $savedPatient = PatientModel::find($patientId);
        } elseif ($mode === 'edit' && $patientId > 0) {
            $savedPatient = PatientModel::update($patientId, [
                'name' => $childName,
                'dob' => $dobIso,
                'gender' => $gender,
                'weight' => $weightInput,
                'height' => $heightInput,
                'guardian' => $parentName,
                'guardian_phone' => $phone,
                'allergy' => $allergy,
                'condition' => $condition,
                'blood_type' => $bloodType,
                'national_id' => $nationalId,
                'fixed_notes' => $fixedNotes,
                'parent_relation' => $relation,
                'secondary_phone' => $secondaryPhone,
                'address' => $address,
                'parent_cccd' => $parentCccd,
            ], $hasVitalsInput);
        } else {
            $savedPatient = PatientModel::create([
                'name' => $childName,
                'dob' => $dobIso,
                'gender' => $gender,
                'weight' => $weightInput,
                'height' => $heightInput,
                'guardian' => $parentName,
                'guardian_phone' => $phone,
                'parent_user_id' => $parentUserId,
                'allergy' => $allergy,
                'condition' => $condition,
                'blood_type' => $bloodType,
                'national_id' => $nationalId,
                'fixed_notes' => $fixedNotes,
                'parent_relation' => $relation,
                'secondary_phone' => $secondaryPhone,
                'address' => $address,
                'parent_cccd' => $parentCccd,
            ]);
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
            jsonResponse(['success' => false, 'message' => $savedPatient['error']], 422);
        }
        if ($apptId > 0) {
            WorkflowStore::patchMeta('wf_appt_' . $apptId, ['is_placeholder_child' => false]);
        }

        WorkflowStore::appendStaffLog(
            $this->staffActorName(),
            'nhan_vien',
            'Cập nhật hồ sơ cố định',
            $childName . ' (' . $phone . ')',
            $accountCreated ? 'Đã cấp kèm tài khoản Phụ huynh mới' : 'Chuẩn hóa hồ sơ cố định'
        );
        WorkflowStore::bumpSyncTick('fixed_profile_saved');

        jsonResponse([
            'success' => true,
            'message' => 'Đã lưu hồ sơ cố định thành công!' . ($accountCreated ? ' Đã tạo kèm tài khoản Phụ huynh (mật khẩu mặc định 123456).' : ''),
            'patient' => $savedPatient,
            'account_created' => $accountCreated,
        ]);
    }

    /**
     * Form LT-09: Nhập chỉ số sinh hiệu theo lượt khám & đẩy chính thức vào Hàng đợi [CHỜ KHÁM]
     */
    public function complete_checkin_vitals()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $apptDbId = (int)($_POST['appointment_db_id'] ?? 0);
        $weight = trim((string)($_POST['weight'] ?? ''));
        $height = trim((string)($_POST['height'] ?? ''));
        $temp = trim((string)($_POST['temp'] ?? ''));
        $symptoms = trim((string)($_POST['symptoms'] ?? ''));
        $pulse = trim((string)($_POST['pulse'] ?? ''));
        $resp = trim((string)($_POST['resp'] ?? ''));
        $spo2 = trim((string)($_POST['spo2'] ?? ''));
        $escort = trim((string)($_POST['escort'] ?? ''));
        $notes = trim((string)($_POST['customer_note'] ?? $_POST['notes'] ?? ''));
        $familyGroup = trim((string)($_POST['family_group'] ?? ''));
        $actionMode = trim((string)($_POST['action_mode'] ?? ''));

        $pat = $patientId > 0 ? PatientModel::find($patientId) : null;
        if (!$pat || !WorkflowStore::isChildProfileComplete($pat)) {
            jsonResponse([
                'success' => false,
                'needs_lt08' => true,
                'message' => 'Hồ sơ bé chưa đầy đủ thông tin cố định (Tên bé, Ngày sinh). Vui lòng hoàn thiện hồ sơ trước.',
            ], 422);
        }
        if ($weight === '' || !is_numeric($weight) || (float)$weight <= 0) {
            jsonResponse(['success' => false, 'message' => 'Cân nặng thực tế (kg) là thông tin bắt buộc trong lượt khám hôm nay.'], 422);
        }
        if ($temp === '' || !is_numeric($temp) || (float)$temp <= 0) {
            jsonResponse(['success' => false, 'message' => 'Nhiệt độ (°C) là thông tin bắt buộc trong lượt khám hôm nay.'], 422);
        }
        if ($symptoms === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Lý do khám / Triệu chứng hôm nay.'], 422);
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
            if ($dRaw !== '' && !str_contains(mb_strtolower($dRaw), 'chưa gán') && !str_contains(mb_strtolower($dRaw), 'tự sắp xếp')) {
                $pickedDoctors[] = $dRaw;
            }
        }
        foreach ($pickedDoctors as $dn) {
            if (ClinicService::isDoctorOff($dn)) {
                jsonResponse(['success' => false, 'doctor_off' => true, 'message' => "Bác sĩ {$dn} đang tạm nghỉ trực. Vui lòng chọn bác sĩ thay thế."], 422);
            }
        }
        if (empty($pickedDoctors)) {
            $avail = DoctorModel::available();
            if (empty($avail)) {
                jsonResponse(['success' => false, 'message' => 'Hiện không có bác sĩ trực khả dụng.'], 422);
            }
            $pickedDoctors[] = $avail[0]['name'];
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
            'pulse' => $pulse,
            'resp' => $resp,
            'spo2' => $spo2,
            'escort' => $escort,
            'symptoms' => $symptoms,
            'customer_note' => $notes !== '' ? $notes : ($matchedAppt['customer_note'] ?? ''),
            'family_group' => $familyGroup,
            'staff_actor' => $this->staffActorName(),
        ]);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'message' => $res['error']], 422);
        }
        jsonResponse([
            'success' => true,
            'message' => 'Hoàn tất tiếp nhận! Bé đã vào danh sách chờ khám gửi tới ' . implode(', ', $pickedDoctors) . '.',
            'data' => $res,
        ]);
    }

    public function walkin_no_show_recheck()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        $appt = AppointmentModel::find($id);
        if (!$appt) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy lịch hẹn vắng mặt.'], 404);
        }
        Database::execute("UPDATE phieu_hen_kham SET ngay_hen_kham=?, trang_thai_lich_hen='DA_CHECK_IN', ly_do_huy=NULL WHERE ma_phieu_hen_id=?", [date('Y-m-d'), $appt['db_id']]);
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], [
            'no_show' => false,
            'arrived_at' => date('Y-m-d H:i:s'),
        ]);
        WorkflowStore::appendStaffLog($this->staffActorName(), 'nhan_vien', 'Tiếp nhận lại khách vắng mặt', $appt['patient'] . ' (' . $appt['phone'] . ')', 'Chuyển vào bước bổ sung thông tin hôm nay');
        WorkflowStore::bumpSyncTick('no_show_recheck');
        $updated = AppointmentModel::find($appt['db_id']);
        $pat = PatientModel::find($updated['patient_id'] ?? 0);
        jsonResponse([
            'success' => true,
            'message' => 'Đã khôi phục khách vắng mặt sang bước Tiếp nhận quầy.',
            'appointment' => $updated,
            'patient' => $pat,
            'needs_lt08' => empty($pat) || !WorkflowStore::isChildProfileComplete($pat),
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
        jsonResponse(['success' => true, 'message' => 'Đã chuyển vào tab Khách vắng mặt.', 'data' => $res]);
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
            $payload['todayPendingAppointments'] = array_values(array_filter($allAppts, fn($a) => ($a['date_iso'] ?? '') === $todayIso && in_array($a['workflow_status'] ?? '', ['chua_den', 'da_den_thieu_thong_tin'], true)));
            $payload['noShowAppointments'] = array_values(array_filter($allAppts, fn($a) => ($a['workflow_status'] ?? '') === 'khach_vang_mat'));
        }
        jsonResponse($payload);
    }

    public function staff_logs()
    {
        jsonResponse(['success' => true, 'logs' => WorkflowStore::getStaffLogs(100)]);
    }

    /** Tiến độ khám của từng bác sĩ trong một số thứ tự (ca khám nhiều bác sĩ). */
    public function visit_progress()
    {
        $number = trim($_GET['number'] ?? $_POST['number'] ?? '');
        if ($number === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu số thứ tự cần xem.'], 422);
        }
        $queue = QueueModel::find($number);
        if (!$queue) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy số thứ tự này.'], 404);
        }
        $progress = ClinicService::getVisitGroupProgress($number);
        if (empty($progress)) {
            // Ca cũ chưa gắn nhóm khám: hiển thị đúng một bác sĩ của số thứ tự.
            $progress = [[
                'emr_id' => 0,
                'doctor' => $queue['doctor'],
                'room' => $queue['room'],
                'status' => $queue['status'] === 'done' ? 'done' : $queue['status'],
                'status_text' => $queue['status_text'],
                'exam_fee' => 0,
                'diagnosis' => '',
            ]];
        }
        jsonResponse([
            'success' => true,
            'data' => [
                'number' => $queue['number'],
                'display_stt' => $queue['display_stt'],
                'patient_name' => $queue['patient_name'],
                'queue_status' => $queue['status'],
                'queue_status_text' => $queue['status_text'],
                'all_done' => ClinicService::isVisitGroupComplete($number),
                'progress' => $progress,
            ],
        ]);
    }

    public function patient_profile()
    {
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu mã bệnh nhi.'], 422);
        }
        $patient = PatientModel::find($id);
        if (!$patient) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        $phone = $patient['guardian_phone'] ?? $patient['phone'] ?? '';
        jsonResponse([
            'success' => true,
            'patient' => $patient,
            'visits' => ClinicService::getPatientPastVisits($patient['id']),
            'invoices' => InvoiceModel::byPhone($phone),
        ]);
    }

    public function register_patient()
    {
        $result = PatientModel::create([
            'name' => trim($_POST['patient_name'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'gender' => (trim($_POST['gender'] ?? '') === 'female') ? 'Nữ' : 'Nam',
            'weight' => trim($_POST['weight'] ?? ''),
            'height' => trim($_POST['height'] ?? ''),
            'allergy' => trim($_POST['allergies'] ?? ''),
            'condition' => trim($_POST['reason'] ?? ''),
            'guardian' => trim($_POST['parent_name'] ?? ''),
            'guardian_phone' => trim($_POST['phone'] ?? ''),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Tạo hồ sơ bệnh nhi thành công! Mã BN: ' . $result['code'], 'data' => $result]);
    }

    public function checkin_patient()
    {
        $patientName = trim($_POST['patient_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $age = trim($_POST['age'] ?? '');
        $parentName = trim($_POST['parent_name'] ?? '');
        $appointmentId = trim($_POST['appointment_id'] ?? '');
        $priorityReason = trim($_POST['priority_reason'] ?? '');
        $room = trim($_POST['room'] ?? '');
        // Một lượt khám có thể đăng ký nhiều bác sĩ; bác sĩ đầu tiên là bác sĩ chính.
        $pickedDoctors = [];
        foreach ((array)($_POST['doctors'] ?? []) as $dn) {
            $dn = trim((string)$dn);
            if ($dn !== '' && !in_array($dn, $pickedDoctors, true)) {
                $pickedDoctors[] = $dn;
            }
        }
        $doctor = $pickedDoctors[0] ?? trim($_POST['doctor'] ?? '');

        if ($patientName === '' || $phone === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Họ tên bé và Số điện thoại để tiếp nhận.'], 422);
        }

        $matchedAppointment = null;
        if ($appointmentId !== '') {
            $appt = AppointmentModel::find($appointmentId);
            if ($appt && ($appt['status'] ?? '') !== 'cancelled') {
                $matchedAppointment = $appt;
            }
        } else {
            $today = date('d/m/Y');
            foreach (AppointmentModel::all(['phone' => $phone, 'date' => $today]) as $a) {
                if (($a['status'] ?? '') === 'waiting') {
                    $matchedAppointment = $a;
                    break;
                }
            }
        }

        $matchedPatientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null;
        if (!$matchedPatientId) {
            foreach (PatientModel::searchByPhone($phone) as $cand) {
                if (mb_strtolower(trim($cand['name']), 'UTF-8') === mb_strtolower($patientName, 'UTF-8')) {
                    $matchedPatientId = (int)$cand['id'];
                    break;
                }
            }
        }

        $type = ($priorityReason !== '' || !empty($_POST['priority'])) ? 'Ưu tiên triage' : ($matchedAppointment ? 'Đặt lịch online' : 'Khách vãng lai');
        $chosenDoctor = $doctor !== '' ? $doctor : ($matchedAppointment['doctor'] ?? '');
        foreach (($pickedDoctors ?: array_filter([$chosenDoctor])) as $dn) {
            if (ClinicService::isDoctorOff($dn)) {
                jsonResponse([
                    'success' => false,
                    'doctor_off' => true,
                    'off_doctor' => $dn,
                    'message' => 'Bác sĩ ' . $dn . ' hiện đang tạm nghỉ / bị khóa. Vui lòng chọn bác sĩ thay thế.',
                ], 422);
            }
        }

        if ($chosenDoctor !== '' && $room === '') {
            $room = AppointmentModel::resolveDoctorRoom($chosenDoctor, '');
        }

        $checkinData = [
            'patient_id' => $matchedPatientId,
            'patient_name' => $patientName,
            'phone' => $phone,
            'age' => $age,
            'height' => trim($_POST['height'] ?? ''),
            'temp' => trim($_POST['temp'] ?? ''),
            'symptoms' => trim($_POST['symptoms'] ?? $_POST['reason'] ?? ($matchedAppointment['reason'] ?? '')),
            'customer_note' => trim($_POST['customer_note'] ?? ($matchedAppointment['customer_note'] ?? '')),
            'parent_name' => $parentName,
            'type' => $type,
            'priority' => !empty($_POST['priority']) || $priorityReason !== '',
            'priority_reason' => $priorityReason !== '' ? $priorityReason : (!empty($_POST['priority']) ? 'Ưu tiên tiếp đón tại quầy' : null),
            'doctor' => $doctor !== '' ? $doctor : ($matchedAppointment['doctor'] ?? ''),
            'doctors' => $pickedDoctors,
            'room' => $room !== '' ? $room : ($matchedAppointment['room'] ?? ''),
        ];

        $result = QueueModel::checkIn($checkinData);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }

        if ($matchedAppointment) {
            if ($doctor !== '' && !ClinicService::isSameDoctor($matchedAppointment['doctor'] ?? '', $doctor)) {
                AppointmentModel::reassignDoctor($matchedAppointment['id'], $doctor, $room !== '' ? $room : null);
            }
            AppointmentModel::checkIn($matchedAppointment['id']);
        }

        jsonResponse([
            'success' => true,
            'message' => 'Check-in thành công! Số thứ tự: ' . $result['number'],
            'data' => $result,
            'appointment' => $matchedAppointment,
        ]);
    }

    public function queue_list()
    {
        jsonResponse(['success' => true, 'data' => $this->enrichQueueWithInvoices(QueueModel::all())]);
    }

    public function appointments_list()
    {
        jsonResponse(['success' => true, 'data' => AppointmentModel::all()]);
    }

    public function patient_history()
    {
        $phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
        if ($phone === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu số điện thoại để tra cứu.'], 422);
        }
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
        jsonResponse(['success' => true, 'message' => 'Đã xác nhận bé có mặt cho số ' . $number, 'data' => $result]);
    }

    public function queue_call_next()
    {
        $room = trim($_POST['room'] ?? '');
        $result = QueueModel::callNext($room !== '' ? $room : null);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã gọi số ' . $result['number'] . ' vào khám.', 'data' => $result]);
    }

    public function queue_start()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::start($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã bắt đầu khám cho số ' . $number, 'data' => $result]);
    }

    public function queue_complete()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::complete($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hoàn thành ca khám số ' . $number, 'data' => $result]);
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

    public function queue_call_again()
    {
        $number = trim($_POST['number'] ?? '');
        $result = QueueModel::callAgain($number, $this->staffActorName());
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        $msg = 'Đã gọi lại lượt khám (' . ($result['patient_name'] ?? '') . ') — Lần thứ ' . ($result['call_count'] ?? 1);
        if (!empty($result['max_calls_reached'])) {
            $msg .= ' (Cảnh báo: đã gọi từ 3 lần trở lên — cân nhắc Tạm hoãn hoặc Đánh dấu Vắng mặt)';
        }
        jsonResponse(['success' => true, 'message' => $msg, 'data' => $result]);
    }

    public function queue_toggle_hold()
    {
        $number = trim($_POST['number'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $result = QueueModel::toggleHold($number, $reason, $this->staffActorName());
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse([
            'success' => true,
            'message' => !empty($result['is_held']) ? 'Đã tạm hoãn lượt khám (giữ chỗ).' : 'Đã đưa bệnh nhi trở lại danh sách chờ khám.',
            'data' => $result,
        ]);
    }

    public function queue_toggle_family()
    {
        $number = trim($_POST['number'] ?? '');
        $label = trim($_POST['family_label'] ?? '');
        $result = QueueModel::toggleFamilyGroup($number, $label, $this->staffActorName());
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse([
            'success' => true,
            'message' => !empty($result['family_group']) ? ('Đã gắn nhóm ' . $result['family_group']) : 'Đã gỡ nhóm gia đình.',
            'data' => $result,
        ]);
    }

    public function queue_priority()
    {
        $number = trim($_POST['number'] ?? '');
        $flag = isset($_POST['flag']) && $_POST['flag'] === '1';
        $reason = trim($_POST['reason'] ?? '');
        $result = QueueModel::setPriority($number, $flag, $reason !== '' ? $reason : null);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => $flag ? 'Đã đánh dấu ưu tiên cho số ' . $number : 'Đã bỏ ưu tiên cho số ' . $number, 'data' => $result]);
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
        jsonResponse(['success' => true, 'message' => 'Đã điều chuyển số ' . $number . ' sang ' . $room, 'data' => $result]);
    }

    public function queue_reassign_doctor()
    {
        $number = trim($_POST['number'] ?? '');
        $scope = trim($_POST['scope'] ?? 'single');
        $oldDoctor = trim($_POST['old_doctor'] ?? '');
        $doctors = $_POST['doctors'] ?? [];
        if (!is_array($doctors)) {
            $doctors = [$doctors];
        }
        $singleDoctor = trim($_POST['doctor'] ?? '');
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
                    $r = QueueModel::reassignDoctors($q['number'], $doctors);
                    if (empty($r['error'])) $moved++;
                }
            }
            jsonResponse(['success' => true, 'message' => "Đã chuyển {$moved} lượt đang chờ của {$oldDoctor} sang: " . implode(', ', $doctors)]);
        }
        $result = QueueModel::reassignDoctors($number, $doctors);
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

    public function set_doctor_status()
    {
        $result = DoctorModel::setStatus(trim($_POST['doctor_id'] ?? ''), trim($_POST['status'] ?? ''));
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật trạng thái: ' . $result['status_text'], 'data' => $result]);
    }

    public function create_appointment()
    {
        $phone = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? '')));
        $parentName = trim((string)($_POST['parent_name'] ?? ''));
        $patientId = !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
        $childName = trim((string)($_POST['patient'] ?? ''));
        $apptType = trim((string)($_POST['appointment_type'] ?? 'Đích danh BS'));
        $hinhThucDb = AppointmentModel::mapHinhThucKham($apptType);
        $specialty = trim((string)($_POST['specialty'] ?? ''));
        $date = trim((string)($_POST['date'] ?? ''));
        $time = trim((string)($_POST['time'] ?? ''));
        $channel = trim((string)($_POST['type'] ?? 'Tại quầy'));

        $doctors = (array)($_POST['doctors'] ?? []);
        if (empty($doctors) && !empty($_POST['doctor_ids']) && is_array($_POST['doctor_ids'])) {
            $doctors = $_POST['doctor_ids'];
        }
        if (empty($doctors) && !empty($_POST['doctor'])) {
            $dRaw = trim((string)$_POST['doctor']);
            if ($dRaw !== '' && strtolower($dRaw) !== 'any' && !str_contains(mb_strtolower($dRaw), 'tự sắp xếp')) {
                $doctors = [$dRaw];
            }
        }
        $doctors = array_values(array_filter(array_map('trim', $doctors), fn($d) => $d !== '' && strtolower($d) !== 'any'));

        if ($phone === '' || $date === '' || $time === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập SĐT phụ huynh, Ngày khám và Khung giờ.'], 422);
        }

        if ($hinhThucDb === 'TAI_KHAM' && !WorkflowStore::hasVisitHistory($phone, 0)) {
            jsonResponse(['success' => false, 'message' => 'Chỉ khách đã có lịch sử khám mới được chọn loại Tái khám.'], 422);
        }

        $resolvedDocs = WorkflowStore::resolveDoctorListFromInput($doctors);
        foreach ($resolvedDocs as $rd) {
            if (($rd['status'] ?? '') === 'off' || ClinicService::isDoctorOff((string)$rd['name'])) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $rd['name'] . ' hiện đang tạm nghỉ. Vui lòng chọn bác sĩ khác.'], 422);
            }
        }

        // Nếu bé đã có hồ sơ thật và đang có lịch mở: bật popup xác nhận đổi lịch trừ phi confirm_replace=1
        if ($patientId > 0 && !WorkflowStore::isPlaceholderPatient($patientId)) {
            $open = WorkflowStore::findOpenAppointmentsForChild($patientId);
            if (!empty($open)) {
                $existing = $open[0];
                if (empty($_POST['confirm_replace'])) {
                    jsonResponse([
                        'success' => false,
                        'conflict' => true,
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

        // Cân nặng tạm khai nếu nhân viên hỏi thêm qua điện thoại chỉ lưu vào ghi chú, không ghi vào hồ sơ cố định
        $notes = trim((string)($_POST['notes'] ?? ''));
        $tempWeightNote = trim((string)($_POST['temp_weight_note'] ?? ''));
        if ($tempWeightNote !== '') {
            $notes = trim($notes . ($notes !== '' ? ' · ' : '') . 'Cân nặng khai báo đặt lịch: ' . $tempWeightNote . ' kg');
        }
        $forceOverride = !empty($_POST['force_override']);
        $overrideReason = trim((string)($_POST['override_reason'] ?? ''));
        if ($forceOverride && $overrideReason === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Lý do ghi đè trùng giờ.'], 422);
        }

        $result = AppointmentModel::createBookingGroup([
            'patient_id' => $patientId,
            'allow_placeholder' => ($patientId <= 0),
            'patient' => $childName,
            'parent_name' => $parentName,
            'phone' => $phone,
            'dob' => trim((string)($_POST['dob'] ?? '')),
            'gender' => trim((string)($_POST['gender'] ?? 'Nam')),
            'allergy' => trim((string)($_POST['allergy'] ?? '')),
            'condition' => trim((string)($_POST['condition'] ?? '')),
            'parent_relation' => trim((string)($_POST['relation'] ?? 'Cha/Mẹ')),
            'secondary_phone' => preg_replace('/\D+/', '', trim((string)($_POST['secondary_phone'] ?? ''))),
            'address' => trim((string)($_POST['address'] ?? '')),
            'parent_cccd' => trim((string)($_POST['parent_cccd'] ?? '')),
            'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : array_column($resolvedDocs, 'id'),
            'specialty' => $specialty,
            'date' => $date,
            'time' => $time,
            'channel_label' => $channel,
            'appointment_type' => AppointmentModel::formatHinhThucKham($hinhThucDb),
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
        jsonResponse(['success' => true, 'message' => 'Đã tạo lịch hẹn offline thành công!', 'data' => $result]);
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

    public function confirm_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $result = AppointmentModel::confirm($id);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã xác nhận lịch hẹn ' . $id, 'data' => $result]);
    }

    public function confirm_guest_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($doctor !== '' && ClinicService::isDoctorOff($doctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $doctor . ' hiện đang tạm nghỉ. Vui lòng chọn bác sĩ khác.'], 422);
        }
        $result = AppointmentModel::confirmGuest($id, [
            'patient' => trim($_POST['patient'] ?? ''),
            'parent_name' => trim($_POST['parent_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'gender' => trim($_POST['gender'] ?? 'NAM'),
            'weight' => trim($_POST['weight'] ?? '12'),
            'doctor' => $doctor,
            'date' => trim($_POST['date'] ?? ''),
            'time' => trim($_POST['time'] ?? ''),
            'appointment_type' => trim($_POST['appointment_type'] ?? 'Đặt thường'),
            'reason' => trim($_POST['reason'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        $isToday = !empty($result['is_today']);
        jsonResponse([
            'success' => true,
            'message' => $isToday
                ? ('Đã xác nhận lịch hẹn ' . $id . ' (khám hôm nay) — Đang đẩy vào Tiếp nhận & Hàng đợi!')
                : ('Đã xác nhận lịch hẹn ' . $id . ' — Đã chuyển sang Lịch hẹn Chính thức!'),
            'is_today' => $isToday,
            'redirect' => $isToday ? ('index.php?page=staff&action=reception&phone=' . urlencode($result['phone'] ?? '') . '&tab=checkin') : null,
            'data' => $result,
        ]);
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

    public function update_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($doctor !== '' && !str_contains(mb_strtolower($doctor), 'tự sắp xếp') && !str_contains(mb_strtolower($doctor), 'chưa gán') && ClinicService::isDoctorOff($doctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $doctor . ' hiện đang tạm nghỉ.'], 422);
        }
        $result = AppointmentModel::update($id, [
            'patient' => trim($_POST['patient'] ?? ''),
            'parent_name' => trim($_POST['parent_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'gender' => trim($_POST['gender'] ?? ''),
            'appointment_type' => trim($_POST['appointment_type'] ?? ''),
            'specialty' => trim($_POST['specialty'] ?? ''),
            'doctor' => $doctor,
            'date' => trim($_POST['date'] ?? ''),
            'time' => trim($_POST['time'] ?? ''),
            'reason' => trim($_POST['reason'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'staff_actor' => $this->staffActorName(),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'code' => $result['code'] ?? null, 'message' => $result['error']], ($result['code'] ?? '') === 'SLOT_CONFLICT' ? 409 : 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật lịch hẹn thành công.', 'data' => $result]);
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
        WorkflowStore::appendStaffLog($this->staffActorName(), 'nhan_vien', 'Phân công bác sĩ', $result['patient'] . ' (' . $result['phone'] . ')', $result['doctor']);
        jsonResponse(['success' => true, 'message' => 'Đã phân công cho ' . $result['doctor'] . ' (' . ($result['room'] ?? '') . ').', 'data' => $result]);
    }

    public function appointment_checkin()
    {
        $id = trim($_POST['id'] ?? '');
        $appt = AppointmentModel::find($id);
        if ($appt && !empty($appt['doctor_id']) && ClinicService::isDoctorOff($appt['doctor'] ?? '')) {
            jsonResponse(['success' => false, 'doctor_off' => true, 'message' => 'Bác sĩ ' . $appt['doctor'] . ' đang tạm nghỉ. Vui lòng đổi bác sĩ trước khi check-in.'], 422);
        }
        $result = AppointmentModel::markArrived($id, ['staff_actor' => $this->staffActorName()]);
        if (!empty($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        $pat = PatientModel::find($result['patient_id'] ?? 0);
        jsonResponse([
            'success' => true,
            'message' => 'Đã ghi nhận khách đến quầy ([Đã đến - Thiếu thông tin]).',
            'data' => $result,
            'patient' => $pat,
            'needs_lt08' => empty($pat) || !WorkflowStore::isChildProfileComplete($pat),
            'needs_lt09' => empty($result['vitals_completed']),
        ]);
    }

    public function reassign_doctor()
    {
        $absentDoctor = trim($_POST['absent_doctor'] ?? '');
        $replacementDoctor = trim($_POST['replacement_doctor'] ?? '');
        $absentDoctorId = trim($_POST['absent_doctor_id'] ?? '');
        $scope = trim($_POST['scope'] ?? 'all_upcoming');
        $actionMode = trim($_POST['reassign_action'] ?? 'reassign'); // reassign | reschedule | cancel
        $dateFrom = ClinicService::toIsoDate($_POST['date_from'] ?? '');
        $dateTo = ClinicService::toIsoDate($_POST['date_to'] ?? '');
        $absentReason = trim($_POST['absent_reason'] ?? '');
        $newDate = trim($_POST['new_date'] ?? '');
        $newTime = trim($_POST['new_time'] ?? '');
        $selectedIds = array_map('intval', array_filter((array)($_POST['selected_ids'] ?? [])));

        if ($absentDoctor === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn bác sĩ đang nghỉ.'], 422);
        }
        if ($actionMode === 'reassign') {
            if ($replacementDoctor === '') {
                jsonResponse(['success' => false, 'message' => 'Vui lòng chọn bác sĩ thay thế cùng chuyên khoa.'], 422);
            }
            if (ClinicService::isSameDoctor($absentDoctor, $replacementDoctor)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế phải khác bác sĩ đang tạm nghỉ.'], 422);
            }
            if (ClinicService::isDoctorOff($replacementDoctor)) {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế đang ở trạng thái tạm nghỉ.'], 422);
            }
        } elseif ($actionMode === 'reschedule' && ($newDate === '' || $newTime === '')) {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn ngày mới và khung giờ mới để dời lịch.'], 422);
        }

        $repProfile = $replacementDoctor !== '' ? ClinicService::resolveDoctorProfile($replacementDoctor) : null;
        $newRoom = $repProfile['room'] ?? '';
        $todayIso = date('Y-m-d');
        $count = 0;

        foreach (AppointmentModel::all() as $a) {
            if (!in_array($a['status'] ?? '', ['waiting', 'checked_in'], true)) continue;
            if (!ClinicService::isSameDoctor($a['doctor'] ?? '', $absentDoctor)) continue;
            if (!empty($selectedIds) && !in_array((int)$a['db_id'], $selectedIds, true)) continue;
            $aIso = $a['date_iso'] ?? '';
            if ($scope === 'today' && $aIso !== $todayIso) continue;
            if ($dateFrom && $aIso < $dateFrom) continue;
            if ($dateTo && $aIso > $dateTo) continue;

            if ($actionMode === 'cancel') {
                AppointmentModel::cancel($a['db_id'], $absentReason !== '' ? ("BS nghỉ đột xuất: {$absentReason}") : 'Bác sĩ nghỉ đột xuất — khách không đồng ý đổi lịch', [
                    'actor' => 'staff',
                    'staff_actor' => $this->staffActorName(),
                    'single_only' => true,
                ]);
                $count++;
            } elseif ($actionMode === 'reschedule') {
                $rRes = AppointmentModel::reschedule($a['db_id'], $newDate, $newTime, ['staff_actor' => $this->staffActorName()]);
                if (empty($rRes['error'])) $count++;
            } else {
                AppointmentModel::reassignDoctor($a['id'], $replacementDoctor, $newRoom);
                $count++;
            }
        }

        $queueCount = 0;
        if ($actionMode === 'reassign') {
            foreach (QueueModel::all() as $q) {
                if (in_array($q['status'] ?? '', ['waiting', 'in-progress'], true) && ClinicService::isSameDoctor($q['doctor'] ?? '', $absentDoctor)) {
                    $qRes = QueueModel::reassignDoctor($q['number'], $replacementDoctor);
                    if (!isset($qRes['error'])) $queueCount++;
                }
            }
            ClinicService::reassignOpenClinicalCases($absentDoctor, $replacementDoctor);
        }
        if ($absentDoctorId !== '') {
            DoctorModel::setStatus($absentDoctorId, 'off');
        }
        WorkflowStore::bumpSyncTick('doctor_absent_handled');
        $msgVerb = match ($actionMode) {
            'cancel' => "Đã hủy {$count} lịch hẹn ảnh hưởng do BS nghỉ" . ($absentReason !== '' ? " ({$absentReason})" : ''),
            'reschedule' => "Đã dời {$count} lịch hẹn sang ngày {$newDate} ({$newTime})",
            default => "Đã chuyển {$count} lịch hẹn" . ($queueCount > 0 ? " và {$queueCount} lượt khám" : '') . " sang {$replacementDoctor}",
        };
        jsonResponse([
            'success' => true,
            'message' => $msgVerb . ' và đồng bộ thông báo lên Cổng Phụ huynh.',
        ]);
    }

    public function invoice_for_patient()
    {
        $patient = trim($_POST['patient'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($patient === '' || $phone === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu thông tin bệnh nhi để tạo hóa đơn.'], 422);
        }

        $pendingByPhone = InvoiceModel::all(['phone' => $phone, 'status' => 'pending']);
        $matchedPending = $pendingByPhone[0] ?? null;
        if (!$matchedPending) {
            $cancelPend = InvoiceModel::all(['phone' => $phone, 'status' => 'cancel_pending']);
            $matchedPending = $cancelPend[0] ?? null;
        }
        if ($matchedPending) {
            jsonResponse(['success' => true, 'data' => $matchedPending]);
        }

        $docProf = ClinicService::resolveDoctorProfile($doctor);
        $result = InvoiceModel::create([
            'patient' => $patient,
            'phone' => $phone,
            'doctor' => $docProf['name'],
            'exam_fee' => $docProf['price'],
            'medications' => [],
        ]);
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

    public function invoice_create()
    {
        $result = InvoiceModel::create([
            'patient' => trim($_POST['patient'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'doctor' => trim($_POST['doctor'] ?? ''),
            'exam_fee' => (float)($_POST['exam_fee'] ?? 200000),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã tạo hóa đơn ' . $result['id'], 'data' => $result]);
    }

    public function invoice_add_service()
    {
        $service = [
            'name' => trim($_POST['name'] ?? ''),
            'price' => (float)($_POST['price'] ?? 0),
            'result' => trim($_POST['result'] ?? 'Đã thực hiện'),
        ];
        $result = InvoiceModel::addService(trim($_POST['id'] ?? ''), $service);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã thêm dịch vụ "' . $service['name'] . '" vào hóa đơn.', 'data' => $result]);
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

    public function dispense_order()
    {
        $id = trim($_POST['id'] ?? '');
        $result = DispensingModel::dispenseAll($id);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cấp phát thuốc cho đơn ' . $id . ' và trừ tồn kho FEFO.', 'data' => $result]);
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
        ]);
        jsonResponse(['success' => true, 'message' => 'Đã gửi cảnh báo thiếu thuốc "' . $med['name'] . '" tới Admin & Bác sĩ.']);
    }
}
