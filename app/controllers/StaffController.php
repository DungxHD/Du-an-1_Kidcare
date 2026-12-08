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
            'search_patient' => ['stf_reception', true],
            'visit_progress' => ['stf_reception', true],
            'patient_profile' => ['stf_reception', true],
            'register_patient' => ['stf_reception', true],
            'checkin_patient' => ['stf_reception', true],
            'patient_history' => ['stf_reception', true],
            'queue' => ['stf_queue', false],
            'queue_list' => ['stf_queue', true],
            'queue_confirm' => ['stf_queue', true],
            'queue_call_next' => ['stf_queue', true],
            'queue_start' => ['stf_queue', true],
            'queue_complete' => ['stf_queue', true],
            'queue_cancel' => ['stf_queue', true],
            'queue_priority' => ['stf_queue', true],
            'queue_assign_room' => ['stf_queue', true],
            'queue_reassign_doctor' => ['stf_queue', true],
            'scheduling' => ['stf_scheduling', false],
            'appointments' => ['stf_appointments', false],
            'appointments_list' => ['stf_appointments', true],
            'assign_room' => ['stf_scheduling', true],
            'set_doctor_status' => ['stf_scheduling', true],
            'create_appointment' => ['stf_appointments', true],
            'cancel_appointment' => ['stf_appointments', true],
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
        $waiting = array_values(array_filter($queue, fn($q) => $q['status'] === 'waiting'));
        usort($waiting, fn($a, $b) => ($b['priority'] <=> $a['priority']) ?: strcmp($a['time'], $b['time']));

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

        $todayAppts = AppointmentModel::all();
        $pendingCheckinAppts = array_values(array_filter($todayAppts, fn($a) => in_array($a['status'] ?? '', ['pending', 'waiting'], true)));

        $lowSupplies = Database::fetchAll("SELECT ten_vat_tu AS name, don_vi_tinh AS unit, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= 25 ORDER BY ton_kho ASC LIMIT 5");

        renderDashboard('staff', 'dashboard', [
            'pageTitle' => $this->getPageTitle('dashboard'),
            'stats' => [
                'waiting' => count($waiting),
                'in_progress' => count(array_filter($queue, fn($q) => $q['status'] === 'in-progress')),
                'completed_today' => count(array_filter($queue, fn($q) => in_array($q['status'], ['done', 'waiting_payment', 'paid'], true))),
                'pending_billing' => count(InvoiceModel::all(['status' => 'pending'])),
                'pending_dispensing' => count(DispensingModel::all(['status' => 'pending'])),
            ],
            'nextQueue' => array_slice($waiting, 0, 5),
            'rooms' => RoomModel::all(),
            'urgentBills' => array_slice(InvoiceModel::all(['status' => 'pending']), 0, 5),
            'pendingCheckinAppts' => array_slice($pendingCheckinAppts, 0, 5),
            'cashierSummary' => ['cash' => $cashTotal, 'vietqr' => $vietqrTotal, 'total' => $cashTotal + $vietqrTotal],
            'lowStockMeds' => array_slice(MedicationModel::lowStockList(), 0, 5),
            'lowSupplies' => $lowSupplies,
        ]);
    }

    public function reception()
    {
        $queueAll = $this->enrichQueueWithInvoices(QueueModel::all());
        $recent = array_reverse($queueAll);
        renderDashboard('staff', 'reception', [
            'pageTitle' => $this->getPageTitle('reception'),
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'queueList' => $queueAll,
            'recentCheckins' => array_slice($recent, 0, 6),
            'medications' => MedicationModel::all(),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'settings' => ClinicService::getSettings(),
        ]);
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
        $settings = ClinicService::getSettings();
        renderDashboard('staff', 'appointments', [
            'pageTitle' => $this->getPageTitle('appointments'),
            'appointments' => AppointmentModel::all(),
            'doctors' => DoctorModel::all(),
            'rooms' => RoomModel::all(),
            'maxPerSlot' => max(1, (int)($settings['max_per_slot'] ?? 1)),
            'selectedDoctorFilter' => trim($_GET['doctor'] ?? ''),
            'selectedRoomFilter' => trim($_GET['room'] ?? ''),
            'lockedDoctorAlerts' => ClinicService::getAllLockedDoctorAppointmentAlerts(),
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
            'reception' => 'Hàng đợi & Tiếp nhận bệnh nhi',
            'queue' => 'Hàng đợi & Tiếp đón',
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
        $phone = trim($_GET['phone'] ?? $_POST['phone'] ?? '');
        $name = trim($_GET['name'] ?? $_POST['name'] ?? '');
        if ($phone === '' && $name === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập số điện thoại hoặc tên bệnh nhi cần tra cứu.'], 422);
        }
        $patients = $phone !== '' ? PatientModel::searchByPhone($phone) : PatientModel::searchByName($name);
        $today = date('d/m/Y');
        $appointments = [];
        $allAppts = AppointmentModel::all();
        foreach ($patients as &$p) {
            $pPhone = $p['guardian_phone'] ?? $p['phone'] ?? '';
            $pNameLower = mb_strtolower(trim((string)($p['name'] ?? '')), 'UTF-8');
            $matchedPending = null;
            foreach ($allAppts as $a) {
                if (($a['phone'] ?? '') !== $pPhone) continue;
                if (($a['date'] ?? '') === $today && ($a['status'] ?? '') !== 'cancelled') {
                    $appointments[] = $a;
                }
                if ($matchedPending === null && ($a['status'] ?? '') === 'waiting') {
                    $sameChild = (!empty($a['patient_id']) && (int)$a['patient_id'] === (int)$p['id'])
                        || (mb_strtolower(trim((string)$a['patient']), 'UTF-8') === $pNameLower);
                    if ($sameChild) $matchedPending = $a;
                }
            }
            $p['pending_appointment'] = $matchedPending;
        }
        unset($p);
        jsonResponse(['success' => true, 'patients' => $patients, 'appointments' => $appointments]);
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
        $result = QueueModel::cancel($number);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hủy/ghi nhận vắng mặt số ' . $number, 'data' => $result]);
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
        $result = QueueModel::reassignDoctors($number, $doctors);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã chuyển số ' . $number . ' sang: ' . implode(', ', $doctors), 'data' => $result]);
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
        $doctor = trim($_POST['doctor'] ?? '');
        if ($doctor !== '' && ClinicService::isDoctorOff($doctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $doctor . ' hiện đang tạm nghỉ. Vui lòng chọn bác sĩ khác.'], 422);
        }
        $result = AppointmentModel::create([
            'patient_id' => !empty($_POST['patient_id']) ? (int)$_POST['patient_id'] : null,
            'patient' => trim($_POST['patient'] ?? ''),
            'parent_name' => trim($_POST['parent_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'age' => trim($_POST['age'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'doctor' => $doctor,
            'date' => trim($_POST['date'] ?? ''),
            'time' => trim($_POST['time'] ?? ''),
            'room' => trim($_POST['room'] ?? ''),
            'type' => trim($_POST['type'] ?? 'Trực tiếp tại quầy'),
            'appointment_type' => trim($_POST['appointment_type'] ?? 'Đặt đích danh'),
            'reason' => trim($_POST['reason'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'force_override' => !empty($_POST['force_override']),
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã tạo lịch hẹn ' . $result['id'] . ' thành công!', 'data' => $result]);
    }

    public function cancel_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $result = AppointmentModel::cancel($id, $reason !== '' ? $reason : null);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hủy lịch hẹn ' . $id, 'data' => $result]);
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
        $result = AppointmentModel::reschedule($id, $date, $time);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'message' => $result['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã dời lịch hẹn ' . $id . ' sang ' . $date . ' ' . $time, 'data' => $result]);
    }

    public function update_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        if ($doctor !== '' && ClinicService::isDoctorOff($doctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $doctor . ' hiện đang tạm nghỉ.'], 422);
        }
        $result = AppointmentModel::update($id, [
            'patient' => trim($_POST['patient'] ?? ''),
            'parent_name' => trim($_POST['parent_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'appointment_type' => trim($_POST['appointment_type'] ?? ''),
            'doctor' => $doctor,
            'date' => trim($_POST['date'] ?? ''),
            'time' => trim($_POST['time'] ?? ''),
            'reason' => trim($_POST['reason'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'force_override' => !empty($_POST['force_override']) && $_POST['force_override'] !== '0',
        ]);
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'code' => $result['code'] ?? null, 'message' => $result['error']], ($result['code'] ?? '') === 'SLOT_CONFLICT' ? 409 : 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật lịch hẹn ' . $id, 'data' => $result]);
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
        jsonResponse(['success' => true, 'message' => 'Đã phân công lịch hẹn ' . $id . ' cho ' . $result['doctor'] . ' (' . ($result['room'] ?? '') . ').', 'data' => $result]);
    }

    public function appointment_checkin()
    {
        $id = trim($_POST['id'] ?? '');
        $appt = AppointmentModel::find($id);
        if ($appt && ClinicService::isDoctorOff($appt['doctor'] ?? '')) {
            jsonResponse(['success' => false, 'doctor_off' => true, 'message' => 'Bác sĩ ' . $appt['doctor'] . ' đang tạm nghỉ. Vui lòng đổi bác sĩ trước khi check-in.'], 422);
        }
        $result = AppointmentModel::checkIn($id);
        if (!$result) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy lịch hẹn.'], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Đã check-in lịch hẹn ' . $id, 'data' => $result]);
    }

    public function reassign_doctor()
    {
        $absentDoctor = trim($_POST['absent_doctor'] ?? '');
        $replacementDoctor = trim($_POST['replacement_doctor'] ?? '');
        $absentDoctorId = trim($_POST['absent_doctor_id'] ?? '');
        $scope = trim($_POST['scope'] ?? 'all_upcoming');

        if ($absentDoctor === '' || $replacementDoctor === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng chọn bác sĩ nghỉ và bác sĩ thay thế.'], 422);
        }
        if (ClinicService::isSameDoctor($absentDoctor, $replacementDoctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế phải khác bác sĩ đang tạm nghỉ.'], 422);
        }
        if (ClinicService::isDoctorOff($replacementDoctor)) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ thay thế đang ở trạng thái tạm nghỉ.'], 422);
        }

        $repProfile = ClinicService::resolveDoctorProfile($replacementDoctor);
        $newRoom = $repProfile['room'] ?? '';
        $today = date('d/m/Y');
        $count = 0;

        foreach (AppointmentModel::all() as $a) {
            if (!in_array($a['status'] ?? '', ['waiting', 'checked_in'], true)) continue;
            if (!ClinicService::isSameDoctor($a['doctor'] ?? '', $absentDoctor)) continue;
            if ($scope === 'today' && ($a['date'] ?? '') !== $today) continue;
            AppointmentModel::reassignDoctor($a['id'], $replacementDoctor, $newRoom);
            $count++;
        }

        $queueCount = 0;
        foreach (QueueModel::all() as $q) {
            if (in_array($q['status'] ?? '', ['waiting', 'in-progress'], true) && ClinicService::isSameDoctor($q['doctor'] ?? '', $absentDoctor)) {
                $qRes = QueueModel::reassignDoctor($q['number'], $replacementDoctor);
                if (!isset($qRes['error'])) $queueCount++;
            }
        }

        ClinicService::reassignOpenClinicalCases($absentDoctor, $replacementDoctor);
        if ($absentDoctorId !== '') {
            DoctorModel::setStatus($absentDoctorId, 'off');
        }
        jsonResponse([
            'success' => true,
            'message' => 'Đã chuyển ' . $count . ' lịch hẹn' . ($queueCount > 0 ? (' và ' . $queueCount . ' số hàng đợi') : '') . ' sang ' . $replacementDoctor . ' và gửi thông báo cho phụ huynh.',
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
