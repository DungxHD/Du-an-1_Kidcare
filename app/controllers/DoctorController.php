<?php
/**
 * DoctorController - Quy trình 3 bước Khám bệnh nhi, CLS đa phòng & Smart Dosing (100% SQL PDO).
 */
class DoctorController
{
    public function __construct()
    {
        $action = $_GET['action'] ?? 'index';
        $examActions = ['examinationRecord', 'orderServices', 'transferToLab', 'resetClsOrder', 'cancelClsItem', 'simulateRoomAction', 'saveClsResult', 'releaseRoom', 'simulateLabResult', 'clsQueue', 'completeClsOrder'];
        $permKey = null;
        if (in_array($action, ['index', 'dashboard', 'setDutyStatus'], true)) {
            $permKey = 'doc_queue';
        } elseif (in_array($action, ['patientInfo', 'examination', 'savePatientProfile'], true)) {
            $permKey = 'doc_patient_info';
        } elseif (in_array($action, $examActions, true)) {
            $permKey = 'doc_exam';
        } elseif (in_array($action, ['prescription', 'finishExamination'], true)) {
            $permKey = 'doc_prescribe';
        } elseif ($action === 'referToDoctor') {
            $permKey = 'doc_exam';
        } elseif ($action === 'saveExamStep') {
            $isPrescribeSave = isset($_POST['has_medications_flag']) || (isset($_POST['medications']) && !isset($_POST['services']) && !isset($_POST['has_services_flag']));
            $permKey = $isPrescribeSave ? 'doc_prescribe' : 'doc_exam';
        }
        if ($permKey !== null) {
            $this->requirePerm($permKey, $action === 'referToDoctor');
        }
    }

    private function requirePerm(string $permKey, bool $isJson = false): void
    {
        if (ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission($permKey)) {
            if ($isJson) {
                jsonResponse(['success' => false, 'message' => 'Tài khoản hiện tại không có quyền thực hiện nghiệp vụ: ' . $permKey], 403);
            }
            http_response_code(403);
            renderDashboard('doctor', 'forbidden', [
                'contentView' => 'admin/forbidden',
                'pageTitle' => 'Không có quyền truy cập',
                'permKey' => $permKey,
                'actor' => ClinicService::getCurrentStaff(),
            ]);
            exit;
        }
    }

    public function index() { $this->dashboard(); }

    private function syncDoctorStatus(string $status): void
    {
        $validStatus = in_array($status, ['available', 'busy', 'off'], true) ? $status : 'available';
        $_SESSION['doctor_status'] = $validStatus === 'busy' ? 'busy' : ($validStatus === 'off' ? 'off' : 'online');
        $currentStaff = ClinicService::getCurrentStaff();
        $staffId = (int)($currentStaff['id'] ?? 0);
        foreach (DoctorModel::all() as $doc) {
            if ($staffId > 0 && (int)$doc['staff_id'] === $staffId) {
                DoctorModel::setStatus($doc['id'], $validStatus);
                break;
            }
        }
    }

    public function setDutyStatus()
    {
        $st = trim((string)($_POST['status'] ?? $_GET['status'] ?? 'available'));
        if (!in_array($st, ['available', 'busy', 'off'], true)) {
            $st = 'available';
        }
        $docId = (int)($_POST['doctor_id'] ?? 0);
        if ($docId > 0) {
            DoctorModel::setStatus($docId, $st);
        } else {
            $this->syncDoctorStatus($st);
        }
        header('Location: index.php?page=doctor&action=dashboard&msg=duty_updated');
        exit;
    }

    public function dashboard()
    {
        $allDocs = DoctorModel::all();
        $currentStaff = ClinicService::getCurrentStaff();
        $currentDoctor = null;
        foreach ($allDocs as $d) {
            if ($currentStaff && (int)$d['staff_id'] === (int)($currentStaff['id'] ?? 0)) {
                $currentDoctor = $d;
                break;
            }
        }
        if ($currentDoctor === null && !empty($allDocs)) {
            $currentDoctor = $allDocs[0];
        }
        if ($currentDoctor && ($currentDoctor['status'] ?? '') === 'busy') {
            $this->syncDoctorStatus('available');
            $allDocs = DoctorModel::all();
            foreach ($allDocs as $d) {
                if ((int)$d['id'] === (int)$currentDoctor['id']) {
                    $currentDoctor = $d;
                    break;
                }
            }
        }

        // Ca khám nhiều bác sĩ: mỗi bác sĩ có bệnh án riêng nên liệt kê theo từng bệnh án.
        $appointments = ClinicService::getAppointments(true);
        $cancelledCases = ClinicService::getCancelledDoctorQueueCases();
        $tab = $_GET['tab'] ?? 'waiting';
        $doctorFilter = trim($_GET['doctor'] ?? '');
        $roomFilter = trim($_GET['room'] ?? '');
        $searchQuery = trim($_GET['search'] ?? '');
        $needle = mb_strtolower($searchQuery, 'UTF-8');

        $matchesCommon = function (array $app) use ($doctorFilter, $roomFilter, $needle): bool {
            if ($doctorFilter !== '' && !ClinicService::isSameDoctor($app['doctor'] ?? '', $doctorFilter)) {
                return false;
            }
            if ($roomFilter !== '' && strcasecmp((string)($app['room'] ?? ''), $roomFilter) !== 0) {
                return false;
            }
            if ($needle !== '') {
                $hay = mb_strtolower(
                    ($app['patient_name'] ?? '') . ' ' . ($app['phone'] ?? '') . ' ' . ($app['patient_code'] ?? '') . ' ' . ($app['parent_name'] ?? ''),
                    'UTF-8'
                );
                if (!str_contains($hay, $needle)) {
                    return false;
                }
            }
            return true;
        };

        $filtered = [];
        $waitingCount = 0;
        $completedCount = 0;
        $cancelledCount = 0;
        $totalCount = 0;

        foreach ($appointments as $app) {
            if (!$matchesCommon($app)) {
                continue;
            }
            $totalCount++;
            $st = $app['status'] ?? 'waiting';
            if ($st === 'completed') {
                $completedCount++;
            } else {
                $waitingCount++;
            }
            if ($tab === 'waiting' && $st !== 'completed') {
                $filtered[] = $app;
            } elseif ($tab === 'completed' && $st === 'completed') {
                $filtered[] = $app;
            } elseif ($tab === 'all') {
                $filtered[] = $app;
            }
        }

        foreach ($cancelledCases as $cc) {
            if (!$matchesCommon($cc)) {
                continue;
            }
            $cancelledCount++;
            $totalCount++;
            if ($tab === 'cancelled' || $tab === 'all') {
                $filtered[] = $cc;
            }
        }

        // Bỏ Ca ưu tiên: sắp xếp đồng bộ TV2 theo ca mở trước, giờ hẹn/tiếp đón sớm nhất ở trên
        usort($filtered, function ($a, $b) {
            $rank = fn($st) => match ($st) {
                'in_progress', 'ready_results', 'waiting_results', 'waiting' => 0,
                'completed' => 1,
                default => 2,
            };
            $ra = $rank($a['status'] ?? 'waiting');
            $rb = $rank($b['status'] ?? 'waiting');
            if ($ra !== $rb) return $ra <=> $rb;
            $tc = strcmp((string)($a['time'] ?? ''), (string)($b['time'] ?? ''));
            return $tc !== 0 ? $tc : strcmp((string)($a['stt'] ?? ''), (string)($b['stt'] ?? ''));
        });

        $perPage = 8;
        $totalFiltered = count($filtered);
        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['p'] ?? 1)));
        $pagedAppointments = array_slice($filtered, ($currentPage - 1) * $perPage, $perPage);

        foreach ($pagedAppointments as &$appItem) {
            $pId = (int)($appItem['patient_id'] ?? 0);
            if (!isset($appItem['ordered_services'])) {
                $appItem['ordered_services'] = [];
            }
            if ($pId > 0 && ($appItem['status'] ?? '') !== 'cancelled_turn') {
                $appItem['ordered_services'] = Database::fetchAll(
                    "SELECT d.ten_dich_vu_ky_thuat AS name, c.ma_buong_thuc_hien AS room, c.trang_thai_thuc_hien AS status
                     FROM chi_dinh_dich_vu c
                     JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                     JOIN benh_an_dien_tu_emr e ON e.ma_benh_an_id = c.ma_benh_an_id
                     WHERE e.ma_benh_nhi_id = ? AND c.trang_thai_thuc_hien <> 'DA_HUY'
                     ORDER BY c.ma_chi_dinh_id DESC LIMIT 6",
                    [$pId]
                );
            }
        }
        unset($appItem);

        renderDashboard('doctor', 'dashboard', [
            'pageTitle' => 'Danh sách Ca khám hôm nay',
            'appointments' => $pagedAppointments,
            'doctors' => $allDocs,
            'currentDoctor' => $currentDoctor,
            'rooms' => ClinicService::getRooms(),
            'doctorFilter' => $doctorFilter,
            'roomFilter' => $roomFilter,
            'searchQuery' => $searchQuery,
            'currentTab' => $tab,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'totalFiltered' => $totalFiltered,
            'waitingCount' => $waitingCount,
            'completedCount' => $completedCount,
            'cancelledCount' => $cancelledCount,
            'totalCount' => $totalCount,
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function savePatientProfile()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard');
            exit;
        }
        $patientId = (int)($_POST['patient_id'] ?? 1);
        ClinicService::saveDoctorPatientProfile($patientId, $_POST);
        $nextStep = ($_POST['next_step'] ?? '') === 'examinationRecord' ? 'examinationRecord' : 'patientInfo';
        header("Location: index.php?page=doctor&action={$nextStep}&patient_id={$patientId}&msg=profile_saved");
        exit;
    }

    public function clsQueue()
    {
        $roomFilter = trim((string)($_GET['room'] ?? ''));
        $orders = ClinicService::getExternalClsQueue();
        if ($roomFilter !== '') {
            $orders = array_values(array_filter($orders, fn($o) => stripos((string)$o['target_room'], $roomFilter) !== false));
        }
        renderDashboard('doctor', 'cls_queue', [
            'pageTitle' => 'Hàng Đợi Phòng CLS & Thủ Thuật',
            'clsOrders' => $orders,
            'rooms' => ClinicService::getRooms(),
            'roomFilter' => $roomFilter,
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function completeClsOrder()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=clsQueue');
            exit;
        }
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $srvId = (int)($_POST['service_id'] ?? 0);
        $resultText = trim((string)($_POST['result'] ?? ''));
        $clsNote = trim((string)($_POST['cls_note'] ?? ''));
        $staff = ClinicService::getCurrentStaff();
        $updater = $staff ? $staff['full_name'] : 'BS Phòng chức năng';

        if ($patientId > 0 && $srvId > 0) {
            $draft = ClinicService::getActiveConsultation($patientId) ?? [];
            $selectedServices = array_map('intval', (array)($draft['services'] ?? []));
            if (!in_array($srvId, $selectedServices, true)) {
                $selectedServices[] = $srvId;
            }
            $clsItems = (array)($draft['cls_items'] ?? []);
            $prevRoom = $clsItems[$srvId]['room'] ?? ($draft['service_rooms'][$srvId] ?? 'PK202');
            $clsItems[$srvId] = [
                'status' => 'done',
                'result' => $resultText !== '' ? $resultText : 'Đã hoàn thành thực hiện.',
                'note' => $clsNote,
                'updated_by' => $updater,
                'room' => $prevRoom,
            ];
            $draft['services'] = $selectedServices;
            $draft['cls_items'] = $clsItems;
            $allDone = true;
            foreach ($clsItems as $item) {
                if (($item['status'] ?? '') === 'waiting') $allDone = false;
            }
            if ($allDone) {
                $draft['cls_status'] = ['lab' => 'done', 'procedure' => 'done'];
                ClinicService::updateAppointmentStatus($patientId, 'ready_results');
                $pat = ClinicService::getPatientById($patientId);
                NotificationModel::create([
                    'title' => 'Đã có kết quả CLS cho bé ' . ($pat['patient_name'] ?? ''),
                    'content' => 'Phòng thực hiện (' . $updater . ') vừa trả kết quả xét nghiệm/thủ thuật về phòng khám.',
                    'channel' => 'Website',
                    'phone' => $pat['phone'] ?? getActiveCustomerPhone(),
                ]);
            }
            ClinicService::saveActiveConsultation($patientId, $draft);
        }
        header('Location: index.php?page=doctor&action=clsQueue&msg=cls_completed');
        exit;
    }

    public function patientInfo()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 1;
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) {
            $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        }
        $this->syncDoctorStatus('busy');
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        if ($emrId > 0) {
            $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        }
        // Bác sĩ mở hồ sơ bệnh nhi đang "Chờ khám" thì tự động chuyển sang "Đang khám",
        // thay cho nút "Mời vào" đã bỏ ở Tiếp nhận & Hàng đợi.
        if (($patient['status'] ?? '') === 'waiting') {
            ClinicService::updateAppointmentStatus($patientId, 'in_progress', null, $emrId);
            $patient = ClinicService::getPatientById($patientId, $emrId);
        }
        renderDashboard('doctor', 'patient_info', [
            'pageTitle' => 'Bước 1: Hồ sơ Bệnh nhi — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'patientFull' => PatientModel::find($patientId),
            'pastVisits' => ClinicService::getPatientPastVisits($patientId),
            'groupPriorDoctors' => !empty($patient['visit_group'])
                ? ClinicService::getGroupPriorDoctorServices((string)$patient['visit_group'], (int)($patient['emr_id'] ?? 0))
                : [],
            'savedRecord' => ClinicService::getExaminationRecord($patientId),
            'services' => ClinicService::getServices(true),
            'medications' => ClinicService::getMedications(),
            'currentStep' => 1,
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function examinationRecord()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 1;
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        $this->syncDoctorStatus('busy');

        $patient = ClinicService::getPatientById($patientId, $emrId);
        $services = ClinicService::getServices(true);
        $supplies = ClinicService::getSupplies(true);
        $rooms = ClinicService::getRooms();
        $labResult = ClinicService::getLabResult($patientId);
        $savedRecord = ClinicService::getExaminationRecord($patientId);
        $draft = ClinicService::getActiveConsultation($patientId) ?? $savedRecord ?? [];
        $curDocName = ClinicService::currentDoctorName() ?: ($patient['doctor'] ?? '');
        $availableDoctors = array_values(array_filter(
            DoctorModel::available(),
            fn($d) => !ClinicService::isSameDoctor($d['name'] ?? '', $curDocName)
        ));

        renderDashboard('doctor', 'examination_record', [
            'pageTitle' => 'Bước 2: Ghi Kết quả Khám & Chỉ định CLS — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'services' => $services,
            'supplies' => $supplies,
            'medications' => ClinicService::getMedications(),
            'rooms' => $rooms,
            'availableDoctors' => $availableDoctors,
            'currentDoctorName' => $curDocName,
            'labResult' => $labResult,
            'savedRecord' => $savedRecord,
            'draft' => $draft,
            'currentStep' => 2,
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function prescription()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 1;
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        $this->syncDoctorStatus('busy');

        $patient = ClinicService::getPatientById($patientId, $emrId);
        $savedRecord = ClinicService::getExaminationRecord($patientId);
        $draft = ClinicService::getActiveConsultation($patientId) ?? $savedRecord ?? [];
        $shiftCfg = WorkflowStore::getShiftConfig();
        $followUpSlots = [];
        $slotStep = max(15, (int)($shiftCfg['slot_minutes'] ?? 60));
        foreach ($shiftCfg['shifts'] as $shift) {
            for ($t = (int)$shift['start_min']; $t < (int)$shift['end_min']; $t += $slotStep) {
                $endSlot = min((int)$shift['end_min'], $t + $slotStep);
                if ($endSlot > $t) {
                    $followUpSlots[] = WorkflowStore::minutesToTime($t) . ' - ' . WorkflowStore::minutesToTime($endSlot);
                }
            }
        }
        if (empty($followUpSlots)) {
            $followUpSlots = ['08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '14:00 - 15:00', '15:00 - 16:00', '16:00 - 17:00', '18:00 - 19:00', '19:00 - 20:00'];
        }

        renderDashboard('doctor', 'prescription', [
            'pageTitle' => 'Bước 3: Kê đơn Smart Dosing & Tái khám — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'medications' => ClinicService::getMedications(),
            'templates' => ClinicService::getPrescriptionTemplates(),
            'savedRecord' => $savedRecord,
            'draft' => $draft,
            'followUpSlots' => $followUpSlots,
            'pendingClsServices' => $this->getPendingClsServices($patientId, $draft, $patient),
            'currentStep' => 3,
            'msg' => $_GET['msg'] ?? null,
        ]);
    }

    public function saveExamStep()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $patientId = (int)($_POST['patient_id'] ?? 1);
            $nextStep = $_POST['next_step'] ?? 'prescription';
            $draft = ClinicService::getActiveConsultation($patientId) ?? [];

            if (isset($_POST['clinical_symptoms'])) {
                $draft['clinical_symptoms'] = trim($_POST['clinical_symptoms']);
            }
            if (isset($_POST['doctor_note'])) {
                $draft['doctor_note'] = trim($_POST['doctor_note']);
            }
            if (isset($_POST['diagnosis'])) {
                $draft['diagnosis'] = trim($_POST['diagnosis']);
            }
            if (isset($_POST['services'])) {
                $draft['services'] = array_map('intval', (array)$_POST['services']);
            } elseif (isset($_POST['has_services_flag'])) {
                $draft['services'] = [];
            }
            if (isset($_POST['service_rooms']) && is_array($_POST['service_rooms'])) {
                $cleanRooms = [];
                foreach ($_POST['service_rooms'] as $sidKey => $roomVal) {
                    if ((int)$sidKey > 0 && trim((string)$roomVal) !== '') {
                        $cleanRooms[(int)$sidKey] = trim((string)$roomVal);
                    }
                }
                $draft['service_rooms'] = $cleanRooms;
            }
            if (isset($_POST['supplies'])) {
                $savedSupplies = [];
                foreach ($_POST['supplies'] as $supKey => $supVal) {
                    if (is_array($supVal) && !empty($supVal['selected'])) {
                        $savedSupplies[(int)$supKey] = max(1, (int)($supVal['qty'] ?? 1));
                    } elseif (is_numeric($supVal) && !is_array($supVal)) {
                        $savedSupplies[(int)$supVal] = 1;
                    }
                }
                $draft['supplies'] = ClinicService::enforceSuppliesForServices(array_map('intval', (array)($draft['services'] ?? [])), $savedSupplies);
            } elseif (isset($_POST['has_supplies_flag'])) {
                $draft['supplies'] = ClinicService::enforceSuppliesForServices(array_map('intval', (array)($draft['services'] ?? [])), []);
            }
            if (isset($_POST['services']) || isset($_POST['has_services_flag'])) {
                $currentStaff = ClinicService::getCurrentStaff();
                $docRoomCode = trim((string)($currentStaff['default_room'] ?? 'PK101')) ?: 'PK101';
                $isLocal = fn($r) => trim((string)$r) === '' || stripos((string)$r, 'Tại chỗ') !== false || stripos((string)$r, $docRoomCode) !== false;
                $selIds = array_map('intval', (array)($draft['services'] ?? []));
                $prevCls = (array)($draft['cls_items'] ?? []);
                $newCls = [];
                $hasWaitingTransfer = false;
                foreach ($selIds as $sid) {
                    $rm = $draft['service_rooms'][$sid] ?? 'Tại chỗ (' . $docRoomCode . ')';
                    if (isset($prevCls[$sid]) && ($prevCls[$sid]['status'] ?? '') === 'done') {
                        $newCls[$sid] = $prevCls[$sid];
                        $newCls[$sid]['room'] = $rm;
                    } elseif ($isLocal($rm)) {
                        $newCls[$sid] = [
                            'status' => 'done',
                            'result' => $prevCls[$sid]['result'] ?? ('Thực hiện tại chỗ (' . $docRoomCode . ').'),
                            'updated_by' => $currentStaff['full_name'] ?? 'Bác sĩ khám',
                            'room' => $rm,
                        ];
                    } else {
                        $hasWaitingTransfer = true;
                        $newCls[$sid] = [
                            'status' => 'waiting',
                            'result' => '',
                            'updated_by' => '',
                            'room' => $rm,
                        ];
                    }
                }
                $draft['cls_items'] = $newCls;
                if ($hasWaitingTransfer) {
                    ClinicService::updateAppointmentStatus($patientId, 'waiting_results');
                }
            }
            if (isset($_POST['medications'])) {
                $draft['medications'] = $_POST['medications'];
            } elseif (isset($_POST['has_medications_flag'])) {
                $draft['medications'] = [];
            }
            if (isset($_POST['follow_up'])) {
                $draft['follow_up'] = trim($_POST['follow_up']);
            }
            if (isset($_POST['follow_up_date'])) {
                $draft['follow_up_date'] = trim((string)$_POST['follow_up_date']);
            }
            if (isset($_POST['follow_up_slot'])) {
                $draft['follow_up_slot'] = trim((string)$_POST['follow_up_slot']);
            }
            if (isset($_POST['advice'])) {
                $draft['advice'] = trim($_POST['advice']);
            }

            ClinicService::saveActiveConsultation($patientId, $draft);
            $target = in_array($nextStep, ['patientInfo', 'examinationRecord', 'prescription'], true) ? $nextStep : 'examinationRecord';
            $msgQ = (($_POST['save_mode'] ?? '') === 'draft' && $target === 'prescription') ? '&msg=draft_saved' : '';
            header("Location: index.php?page=doctor&action={$target}&patient_id={$patientId}{$msgQ}");
            exit;
        }
    }

    private function getPendingClsServices(int $patientId, array $draft, array $patient): array
    {
        $clsItems = $draft['cls_items'] ?? [];
        $pendingIds = [];
        if (is_array($clsItems) && !empty($clsItems)) {
            foreach ($clsItems as $sid => $st) {
                if (($st['status'] ?? '') === 'waiting') {
                    $pendingIds[] = (int)$sid;
                }
            }
        } elseif (($patient['status'] ?? '') === 'waiting_results') {
            $pendingIds = array_map('intval', (array)($draft['services'] ?? []));
        }
        if (empty($pendingIds)) {
            return [];
        }
        $srvMap = [];
        foreach (ClinicService::getServices(false) as $s) {
            $srvMap[(int)$s['id']] = $s['name'];
        }
        $result = [];
        foreach (array_unique($pendingIds) as $sid) {
            if ($sid > 0) {
                $result[] = ['id' => $sid, 'name' => $srvMap[$sid] ?? ('Dịch vụ #' . $sid)];
            }
        }
        return $result;
    }

    private function parseFollowUpDate(string $followUp, string $followUpDateRaw = ''): ?string
    {
        if ($followUpDateRaw !== '') {
            $iso = ClinicService::toIsoDate($followUpDateRaw);
            if ($iso) return ClinicService::toVnDate($iso);
        }
        $text = trim($followUp);
        if ($text === '' || mb_stripos($text, 'không hẹn', 0, 'UTF-8') !== false) {
            return null;
        }
        if (preg_match('/\b(\d{2}\/\d{2}\/\d{4})\b/', $text, $m)) {
            return $m[1];
        }
        if (preg_match('/sau\s+(\d+)\s+ng[aà]y/iu', $text, $m)) {
            return date('d/m/Y', strtotime('+' . max(1, (int)$m[1]) . ' days'));
        }
        return null;
    }

    public function finishExamination()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard');
            exit;
        }
        $patientId = (int)($_POST['patient_id'] ?? 1);
        $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $draft = ClinicService::getActiveConsultation($patientId) ?? [];
        $patient = ClinicService::getPatientById($patientId, $emrId);

        $diagnosis = trim($_POST['diagnosis'] ?? $draft['diagnosis'] ?? 'Viêm đường hô hấp trên');
        $services = $_POST['services'] ?? $draft['services'] ?? [];
        $supplies = $_POST['supplies'] ?? $draft['supplies'] ?? [];
        $supplies = ClinicService::enforceSuppliesForServices(array_map('intval', (array)$services), (array)$supplies);
        $medications = $_POST['medications'] ?? $draft['medications'] ?? [];
        $followUp = trim($_POST['follow_up'] ?? $draft['follow_up'] ?? 'Không hẹn tái khám');
        $followUpDateRaw = trim($_POST['follow_up_date'] ?? '');
        $followUpSlotRaw = trim($_POST['follow_up_slot'] ?? '');
        $followUpTimePicked = '';
        if ($followUpSlotRaw !== '' && preg_match('/^(\d{2}:\d{2})/', $followUpSlotRaw, $sm)) {
            $followUpTimePicked = $sm[1];
            $hourNum = (int)substr($followUpTimePicked, 0, 2);
            $followUpPeriod = $hourNum >= 18 ? 'evening' : ($hourNum >= 13 ? 'afternoon' : 'morning');
        } else {
            $followUpPeriod = (($_POST['follow_up_period'] ?? $draft['follow_up_period'] ?? 'morning') === 'afternoon') ? 'afternoon' : 'morning';
        }
        $isNoFollowUp = ($followUpDateRaw === '' || $followUpSlotRaw === 'Không hẹn tái khám');
        $advice = trim($_POST['advice'] ?? $draft['advice'] ?? '');

        $mergedDraft = array_merge($draft, [
            'diagnosis' => $diagnosis,
            'medications' => $medications,
            'follow_up' => $followUp,
            'follow_up_period' => $followUpPeriod,
            'advice' => $advice,
        ]);
        if (isset($_POST['services'])) {
            $mergedDraft['services'] = array_map('intval', (array)$services);
        }
        if (isset($_POST['supplies'])) {
            $mergedDraft['supplies'] = $supplies;
        }
        ClinicService::saveActiveConsultation($patientId, $mergedDraft);

        $pendingCls = $this->getPendingClsServices($patientId, $mergedDraft, $patient);
        if (!empty($pendingCls)) {
            $_SESSION['doctor_cls_pending_names'][$patientId] = array_column($pendingCls, 'name');
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_pending");
            exit;
        }
        unset($_SESSION['doctor_cls_pending_names'][$patientId]);

        $medCatalog = ClinicService::getMedications();
        $medById = [];
        foreach ($medCatalog as $m) {
            $medById[(int)$m['id']] = $m;
        }
        $resolveMed = function ($item) use ($medCatalog, $medById) {
            if (!empty($item['med_id']) && isset($medById[(int)$item['med_id']])) {
                return $medById[(int)$item['med_id']];
            }
            $needle = mb_strtolower(trim((string)($item['name'] ?? '')), 'UTF-8');
            if ($needle === '') return null;
            foreach ($medCatalog as $m) {
                if (mb_strtolower($m['name'], 'UTF-8') === $needle) return $m;
            }
            $firstWord = explode(' ', $needle)[0];
            foreach ($medCatalog as $m) {
                if ($firstWord !== '' && mb_strpos(mb_strtolower($m['name'], 'UTF-8'), $firstWord) !== false) return $m;
            }
            return null;
        };

        $formattedMeds = [];
        $dispItems = [];
        $invoiceMedications = [];
        $medFee = 0.0;

        foreach ((array)$medications as $k => $item) {
            if (!is_array($item) || empty($item['name'])) continue;
            $qty = max(1, (int)($item['qty'] ?? 1));
            $matchedMed = $resolveMed($item);
            $unit = $item['unit'] ?? ($matchedMed['default_unit'] ?? 'Gói');
            $usage = $item['usage'] ?? 'Uống theo chỉ dẫn';
            $note = trim($item['note'] ?? '');

            $days = max(1, (int)($item['days'] ?? 5));
            $formattedMeds[$k] = [
                'med_id' => $matchedMed ? (int)$matchedMed['id'] : (int)($item['med_id'] ?? 0),
                'name' => $item['name'],
                'qty' => $qty,
                'days' => $days,
                'unit' => $unit,
                'usage' => $usage,
                'note' => $note,
            ];
            $unitPrice = $matchedMed ? (float)$matchedMed['price_sell'] : 0.0;
            $linePrice = $unitPrice * $qty;
            $medFee += $linePrice;

            $invoiceMedications[] = [
                'med_id' => $matchedMed ? (int)$matchedMed['id'] : (int)($item['med_id'] ?? 0),
                'name' => $item['name'],
                'qty' => $qty,
                'unit' => $unit,
                'price' => $linePrice,
                'selected' => true,
            ];
            $dispItems[] = [
                'med_id' => $matchedMed ? (int)$matchedMed['id'] : (int)($item['med_id'] ?? 0),
                'name' => $item['name'],
                'qty' => $qty,
                'unit' => $unit,
                'lot' => $matchedMed['nearest_lot'] ?? 'FEFO-AUTO',
                'expiry' => $matchedMed['nearest_expiry'] ?? '',
                'dose_guide' => $usage . ($note !== '' ? " ({$note})" : ''),
            ];
        }

        $ownEmrId = (int)($patient['emr_id'] ?? $emrId);
        $doctorName = trim((string)($patient['doctor'] ?? '')) ?: ($ClinicCurrent = ClinicService::getCurrentStaff()['full_name'] ?? 'Bác sĩ Nhi khoa');
        $roomName = trim((string)($patient['room'] ?? '')) ?: 'PK101';
        $patientPhone = $patient['phone'] ?? getActiveCustomerPhone();

        $prevRecord = ClinicService::getExaminationRecord($patientId);
        $followUpAppointmentId = $prevRecord['follow_up_appointment_id'] ?? '';
        $followUpDate = $this->parseFollowUpDate($followUp, $followUpDateRaw);
        $followUpTime = $prevRecord['follow_up_time'] ?? '';
        $docProfile = ClinicService::resolveDoctorProfile($doctorName);

        $docNoteVal = trim((string)($_POST['doctor_note'] ?? ($draft['doctor_note'] ?? ($patient['doctor_note'] ?? ''))));
        $symVal = trim((string)($_POST['clinical_symptoms'] ?? ($draft['clinical_symptoms'] ?? ($patient['clinical_symptoms'] ?? ($patient['reason'] ?? 'Thăm khám lâm sàng')))));

        ClinicService::saveExaminationRecord($patientId, [
            'emr_id' => $ownEmrId,
            'patient_name' => $patient['patient_name'] ?? 'Bệnh nhi',
            'phone' => $patientPhone,
            'doctor' => $docProfile['name'],
            'room' => $roomName,
            'temp' => $patient['temp'] ?? '37.5',
            'symptoms' => $symVal,
            'doctor_note' => $docNoteVal,
            'diagnosis' => $diagnosis,
            'services' => $services,
            'supplies' => $supplies,
            'cls_items' => $draft['cls_items'] ?? [],
            'medications' => $formattedMeds,
            'follow_up' => $followUpDate ?: $followUp,
            'follow_up_date' => $followUpDate ?? '',
            'follow_up_time' => $followUpTime,
            'follow_up_period' => $followUpPeriod,
            'follow_up_appointment_id' => $followUpAppointmentId,
            'advice' => $advice,
            'finished_at' => date('H:i d/m/Y'),
        ]);

        if (!$isNoFollowUp && $followUpDate !== null) {
            $existingAppt = ($followUpAppointmentId !== '') ? AppointmentModel::find($followUpAppointmentId) : null;
            if ($existingAppt && $existingAppt['status'] === 'waiting') {
                if ($existingAppt['date'] !== $followUpDate || ($followUpTimePicked !== '' && ($existingAppt['time'] ?? '') !== $followUpTimePicked)) {
                    $followUpTime = $followUpTimePicked !== '' ? $followUpTimePicked : AppointmentModel::findFirstAvailableSlot($docProfile['name'], $followUpDate, $followUpPeriod);
                    AppointmentModel::reschedule($followUpAppointmentId, $followUpDate, $followUpTime);
                } else {
                    $followUpTime = $existingAppt['time'];
                }
                AppointmentModel::update($followUpAppointmentId, ['reason' => 'Tái khám: ' . $diagnosis]);
            } else {
                $followUpTime = $followUpTimePicked !== '' ? $followUpTimePicked : AppointmentModel::findFirstAvailableSlot($docProfile['name'], $followUpDate, $followUpPeriod);
                $created = AppointmentModel::create([
                    'patient_id' => $patientId,
                    'patient' => $patient['patient_name'] ?? 'Bệnh nhi',
                    'phone' => $patientPhone,
                    'doctor' => $docProfile['name'],
                    'date' => $followUpDate,
                    'time' => $followUpTime,
                    'room' => $docProfile['room'],
                    'type' => 'Tái khám',
                    'reason' => 'Tái khám: ' . $diagnosis,
                    'skip_notification' => true,
                    'skip_clinical_sync' => true,
                ]);
                if (!empty($created['id'])) {
                    $followUpAppointmentId = $created['id'];
                }
            }
            ClinicService::updateSavedExaminationFollowUp($patientId, $followUpAppointmentId, $followUpTime);
        }

        ClinicService::clearActiveConsultation($patientId);
        $this->syncDoctorStatus('available');

        $srvCatalog = [];
        foreach (ClinicService::getServices(false) as $s) $srvCatalog[(int)$s['id']] = $s;
        $supCatalog = [];
        foreach (ClinicService::getSupplies(false) as $sp) $supCatalog[(int)$sp['id']] = $sp;

        $srvEntries = [];
        foreach ((array)$services as $sid) {
            $sid = (int)$sid;
            if (isset($srvCatalog[$sid])) {
                $srvEntries[] = [
                    'name' => $srvCatalog[$sid]['name'],
                    'price' => (float)$srvCatalog[$sid]['price'],
                    'result' => $draft['cls_items'][$sid]['result'] ?? 'Đã thực hiện',
                ];
            }
        }
        $supArr = (array)$supplies;
        $isSupList = !empty($supArr) && array_is_list($supArr);
        foreach ($supArr as $sk => $sv) {
            $supId = ($isSupList && is_numeric($sv)) ? (int)$sv : (int)$sk;
            $qty = ($isSupList && is_numeric($sv)) ? 1 : (is_array($sv) ? max(1, (int)($sv['qty'] ?? 1)) : max(1, (int)$sv));
            if ($supId > 0 && isset($supCatalog[$supId])) {
                $srvEntries[] = [
                    'name' => $supCatalog[$supId]['name'] . ($qty > 1 ? " (x{$qty})" : ''),
                    'price' => (float)$supCatalog[$supId]['price'] * $qty,
                    'result' => 'Vật tư tiêu hao',
                ];
            }
        }

        // Ghi lại phần chi phí bác sĩ này chốt, để nhóm khám nhiều bác sĩ gộp hóa đơn sau.
        $ownEmr = ClinicService::findActiveEmrRow($patientId, $docProfile['name'], $ownEmrId);
        $ownEmrId = (int)($ownEmr['ma_benh_an_id'] ?? $ownEmrId);
        $visitGroup = trim((string)($ownEmr['ma_nhom_kham'] ?? ''));
        if ($ownEmrId > 0) {
            ClinicService::saveEmrBillingShare($ownEmrId, [
                'doctor' => $docProfile['name'],
                'exam_fee' => (float)$docProfile['price'],
                'services' => $srvEntries,
                'medications' => $invoiceMedications,
                'dispense_items' => $dispItems,
            ]);
        }

        // Ca nhiều bác sĩ chưa khám xong: chưa lập hóa đơn, chỉ báo tiến độ cho quầy.
        if ($visitGroup !== '' && !ClinicService::isVisitGroupComplete($visitGroup)) {
            $remaining = array_values(array_filter(
                ClinicService::getVisitGroupProgress($visitGroup),
                fn($d) => $d['status'] !== 'done'
            ));
            NotificationModel::create([
                'title' => 'Bé ' . ($patient['patient_name'] ?? '') . ' đã khám xong ' . $docProfile['name'],
                'content' => 'Còn chờ: ' . implode(', ', array_column($remaining, 'doctor')) . '. Chưa lập hóa đơn cho tới khi khám xong tất cả bác sĩ.',
                'channel' => 'Website',
                'phone' => $patientPhone,
            ]);
            header('Location: index.php?page=doctor&action=dashboard&tab=completed&msg=finished');
            exit;
        }

        if ($visitGroup !== '') {
            // Đã khám xong toàn bộ bác sĩ: gộp chi phí khám + dịch vụ + thuốc của từng bác sĩ vào một hóa đơn.
            $agg = ClinicService::aggregateVisitGroupBilling($visitGroup);
            $invoiceExamFee = $agg['exam_fee'];
            $invoiceServices = $agg['services'];
            $invoiceMeds = $agg['medications'];
            $invoiceMedFee = $agg['med_fee'];
            $invoiceDispItems = $agg['dispense_items'];
            $invoicePerDoctor = $agg['per_doctor'];
        } else {
            $invoiceExamFee = (float)$docProfile['price'];
            $invoiceServices = $srvEntries;
            $invoiceMeds = $invoiceMedications;
            $invoiceMedFee = $medFee;
            $invoiceDispItems = $dispItems;
            $invoicePerDoctor = [];
        }

        $existingPendingInv = $visitGroup !== '' ? InvoiceModel::findByVisitGroup($visitGroup) : null;
        if ($existingPendingInv === null) {
            foreach (InvoiceModel::all(['status' => 'pending']) as $inv) {
                if ((int)$inv['source_exam_pid'] === $patientId) {
                    $existingPendingInv = $inv;
                    break;
                }
            }
        }

        if ($existingPendingInv === null) {
            $invoice = InvoiceModel::create([
                'patient' => $patient['patient_name'] ?? 'Bệnh nhi',
                'phone' => $patientPhone,
                'doctor' => $docProfile['name'],
                'exam_fee' => $invoiceExamFee,
                'services' => $invoiceServices,
                'medications' => $invoiceMeds,
                'med_choice' => !empty($invoiceDispItems) ? 'full' : 'none',
                'med_fee' => $invoiceMedFee,
                'source_exam_pid' => $patientId,
                'visit_group' => $visitGroup,
                'per_doctor' => $invoicePerDoctor,
            ]);
        } else {
            $invoice = InvoiceModel::syncFromExamination($existingPendingInv['id'], [
                'exam_fee' => $invoiceExamFee,
                'services' => $invoiceServices,
                'medications' => $invoiceMeds,
                'med_choice' => !empty($invoiceDispItems) ? 'full' : 'none',
                'med_fee' => $invoiceMedFee,
                'per_doctor' => $invoicePerDoctor,
            ]);
        }

        if (!empty($invoiceDispItems) && !empty($invoice['id'])) {
            DispensingModel::create([
                'invoice_id' => $invoice['id'],
                'patient_id' => $patientId,
                'patient_name' => $patient['patient_name'] ?? 'Bệnh nhi',
                'phone' => $patientPhone,
                'status' => 'waiting_payment',
                'items' => $invoiceDispItems,
            ]);
        }
        NotificationModel::create([
            'title' => 'Hóa đơn viện phí mới (' . ($invoice['id'] ?? 'Mới') . ')',
            'content' => 'Ca khám bé ' . ($patient['patient_name'] ?? '')
                . ($visitGroup !== '' ? ' (' . count($invoicePerDoctor) . ' bác sĩ)' : '')
                . ' tổng chi phí ' . formatMoney($invoice['total'] ?? 0) . '.',
            'channel' => 'Website',
            'phone' => $patientPhone,
        ]);

        NotificationModel::create([
            'title' => 'Có kết quả khám & đơn thuốc mới cho bé ' . ($patient['patient_name'] ?? ''),
            'content' => 'Chẩn đoán: ' . $diagnosis . (!empty($formattedMeds) ? '. Đã lưu ' . count($formattedMeds) . ' thuốc vào Sổ Y Bạ.' : '.'),
            'channel' => 'Website',
            'phone' => $patientPhone,
        ]);

        header('Location: index.php?page=doctor&action=dashboard&tab=completed&msg=finished');
        exit;
    }

    /**
     * Bác sĩ phát hiện bệnh ngoài chuyên khoa của mình: chuyển tiếp bệnh nhi sang
     * bác sĩ khác trong cùng lượt khám. Bác sĩ nhận sẽ thấy bé trong hàng chờ,
     * quầy Lễ tân được báo, và tiền khám của bác sĩ đó được cộng vào hóa đơn cuối.
     */
    public function referToDoctor()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $targetDoctor = trim($_POST['doctor'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        if ($patientId <= 0 || $targetDoctor === '') {
            jsonResponse(['success' => false, 'message' => 'Thiếu bệnh nhi hoặc bác sĩ cần chuyển tiếp.'], 422);
        }

        $currentDoctor = ClinicService::currentDoctorName();
        if (ClinicService::isSameDoctor($currentDoctor, $targetDoctor)) {
            jsonResponse(['success' => false, 'message' => 'Không thể chuyển tiếp cho chính bác sĩ đang khám.'], 422);
        }

        $ownEmr = ClinicService::findActiveEmrRow($patientId, $currentDoctor);
        if (!$ownEmr) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy bệnh án đang khám của bệnh nhi.'], 404);
        }
        $group = ClinicService::ensureVisitGroupForEmr((int)$ownEmr['ma_benh_an_id'], $patientId);

        $targetProf = ClinicService::resolveDoctorProfile($targetDoctor);
        $newEmrId = ClinicService::addDoctorToVisitGroup($patientId, $targetProf['name'], $group, [
            'room' => $targetProf['room'],
            'symptoms' => $reason !== '' ? $reason : 'Chuyển tiếp từ ' . $currentDoctor,
            'staff_note' => 'Chuyển tiếp từ ' . $currentDoctor . ($reason !== '' ? ': ' . $reason : ''),
        ]);
        if (!$newEmrId) {
            jsonResponse(['success' => false, 'message' => 'Không mở được bệnh án cho bác sĩ tiếp nhận.'], 422);
        }

        $patient = ClinicService::getPatientById($patientId);
        $patientName = $patient['patient_name'] ?? 'Bệnh nhi';
        $phone = $patient['phone'] ?? getActiveCustomerPhone();

        NotificationModel::create([
            'title' => 'Chuyển tiếp bệnh nhi ' . $patientName . ' sang ' . $targetProf['name'],
            'content' => $currentDoctor . ' chuyển tiếp bé sang ' . $targetProf['name'] . ' tại ' . $targetProf['room']
                . ($reason !== '' ? '. Lý do: ' . $reason : '') . '. Tiền khám của bác sĩ tiếp nhận sẽ được cộng vào hóa đơn cuối lượt.',
            'channel' => 'Website',
            'phone' => $phone,
        ]);

        jsonResponse([
            'success' => true,
            'message' => 'Đã chuyển tiếp bé ' . $patientName . ' sang ' . $targetProf['name'] . ' (' . $targetProf['room'] . ').',
            'data' => ['visit_group' => $group, 'progress' => ClinicService::getVisitGroupProgress($group)],
        ]);
    }

    public function orderServices()
    {
        $patientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 1);
        $draft = ClinicService::getActiveConsultation($patientId) ?? [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['clinical_symptoms'])) $draft['clinical_symptoms'] = trim($_POST['clinical_symptoms']);
            if (isset($_POST['doctor_note'])) $draft['doctor_note'] = trim($_POST['doctor_note']);
            $draft['diagnosis'] = trim($_POST['diagnosis'] ?? '');
            $draft['cls_request_note'] = trim($_POST['cls_request_note'] ?? '');
            $draft['assigned_doctor'] = trim($_POST['assigned_doctor'] ?? 'BS.CKII Phạm Minh Thư — PK202');
            $selectedServices = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['services'] ?? [])), fn($id) => $id > 0)));
            $draft['services'] = $selectedServices;

            $savedSupplies = [];
            foreach ((array)($_POST['supplies'] ?? []) as $sk => $sv) {
                if (is_array($sv) && !empty($sv['selected'])) $savedSupplies[(int)$sk] = max(1, (int)($sv['qty'] ?? 1));
                elseif (is_numeric($sv) && !is_array($sv)) $savedSupplies[(int)$sv] = 1;
            }
            $draft['supplies'] = ClinicService::enforceSuppliesForServices($selectedServices, $savedSupplies);
            if (isset($_POST['service_rooms']) && is_array($_POST['service_rooms'])) {
                foreach ($_POST['service_rooms'] as $sidK => $rm) {
                    $draft['service_rooms'][(int)$sidK] = trim((string)$rm);
                }
            }
        } else {
            $selectedServices = (array)($draft['services'] ?? []);
        }

        if (empty($selectedServices)) {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_empty");
            exit;
        }

        $currentStaff = ClinicService::getCurrentStaff();
        $docRoomCode = trim((string)($currentStaff['default_room'] ?? 'PK101')) ?: 'PK101';
        $localRoomLabel = 'Tại chỗ (' . $docRoomCode . ')';
        $localDoctorLabel = ($currentStaff['full_name'] ?? 'Bác sĩ khám') . ' (' . $docRoomCode . ')';
        $isLocal = fn($r) => trim((string)$r) === '' || stripos((string)$r, 'Tại chỗ') !== false || stripos((string)$r, $docRoomCode) !== false;

        $postedRooms = $draft['service_rooms'] ?? [];
        $clsItems = [];
        $roomGroups = [];
        $hasTransfer = false;
        $transferRooms = [];

        foreach ($selectedServices as $sid) {
            $rawRoom = $postedRooms[$sid] ?? $localRoomLabel;
            if (!$isLocal($rawRoom)) {
                $hasTransfer = true;
                $transferRooms[$rawRoom] = true;
                $roomGroups[$rawRoom]['room'] = $rawRoom;
                $roomGroups[$rawRoom]['service_ids'][] = $sid;
                $clsItems[$sid] = ['status' => 'waiting', 'result' => '', 'updated_by' => '', 'room' => $rawRoom];
            } else {
                $clsItems[$sid] = ['status' => 'done', 'result' => 'Thực hiện tại chỗ (' . $docRoomCode . ').', 'updated_by' => $localDoctorLabel, 'room' => $localRoomLabel];
            }
        }

        $draft['cls_items'] = $clsItems;
        $draft['cls_orders'] = array_values($roomGroups);
        $draft['cls_ordered_at'] = date('H:i');
        $draft['cls_status'] = $hasTransfer ? ['lab' => 'waiting', 'procedure' => 'waiting'] : ['lab' => 'done', 'procedure' => 'done'];

        ClinicService::saveActiveConsultation($patientId, $draft);
        if ($hasTransfer) {
            ClinicService::updateAppointmentStatus($patientId, 'waiting_results');
            $patient = ClinicService::getPatientById($patientId);
            NotificationModel::create([
                'title' => 'Chỉ định cận lâm sàng cho bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Bác sĩ đã gửi yêu cầu tới: ' . implode(', ', array_keys($transferRooms)) . '.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_ordered");
        } else {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_local_saved");
        }
        exit;
    }

    public function transferToLab() { $this->orderServices(); }

    public function resetClsOrder()
    {
        $patientId = (int)($_GET['patient_id'] ?? 1);
        $draft = ClinicService::getActiveConsultation($patientId) ?? [];
        unset($draft['cls_items'], $draft['cls_status']);
        ClinicService::saveActiveConsultation($patientId, $draft);
        ClinicService::updateAppointmentStatus($patientId, 'waiting');
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}");
        exit;
    }

    public function cancelClsItem()
    {
        $patientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 1);
        $srvId = (int)($_POST['srv_id'] ?? $_GET['srv_id'] ?? 0);
        $draft = ClinicService::getActiveConsultation($patientId) ?? [];
        unset($draft['cls_items'][$srvId]);
        $draft['services'] = array_values(array_filter(array_map('intval', (array)($draft['services'] ?? [])), fn($id) => $id !== $srvId));

        if (empty($draft['cls_items'])) {
            unset($draft['cls_items'], $draft['cls_orders'], $draft['cls_status']);
            ClinicService::updateAppointmentStatus($patientId, 'in_progress');
        } else {
            $hasWait = false;
            foreach ($draft['cls_items'] as $item) {
                if (($item['status'] ?? '') === 'waiting') $hasWait = true;
            }
            if (!$hasWait) {
                $draft['cls_status'] = ['lab' => 'done', 'procedure' => 'done'];
                ClinicService::updateAppointmentStatus($patientId, 'ready_results');
            }
        }
        ClinicService::saveActiveConsultation($patientId, $draft);
        unset($_SESSION['doctor_cls_pending_names'][$patientId]);
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_item_cancelled");
        exit;
    }

    public function simulateRoomAction()
    {
        $patientId = (int)($_GET['patient_id'] ?? 1);
        $room = $_GET['room'] ?? 'all';
        $srvId = isset($_GET['srv_id']) ? (int)$_GET['srv_id'] : 0;
        $redirect = $_GET['redirect'] ?? 'examinationRecord';

        $draft = ClinicService::getActiveConsultation($patientId) ?? [];
        $selectedServices = (array)($draft['services'] ?? [3]);
        $clsItems = $draft['cls_items'] ?? [];
        $srvMap = [];
        foreach (ClinicService::getServices(false) as $s) $srvMap[(int)$s['id']] = $s;

        $sampleText = function ($sid) use ($srvMap) {
            $name = $srvMap[$sid]['name'] ?? '';
            if (stripos($name, 'Cúm') !== false) return 'Dương tính Cúm A (+) · Chỉ số Ct: 21.4.';
            if (stripos($name, 'RSV') !== false) return 'Âm tính Virus hợp bào RSV (-).';
            if (stripos($name, 'Nội soi') !== false) return 'Niêm mạc mũi họng xung huyết nhẹ, hai màng nhĩ bình thường.';
            if (stripos($name, 'Khí dung') !== false) return 'Hoàn tất khí dung, nhịp thở êm, SpO2 98%.';
            return 'Đã hoàn thành thực hiện, các chỉ số trong ngưỡng an toàn.';
        };

        if ($srvId > 0) {
            $clsItems[$srvId] = ['status' => 'done', 'result' => $sampleText($srvId), 'updated_by' => 'BS.CKII Phạm Minh Thư', 'room' => $srvMap[$srvId]['room'] ?? 'PK202'];
        } else {
            foreach ($selectedServices as $sid) {
                $sid = (int)$sid;
                $cat = $srvMap[$sid]['category'] ?? '';
                if ($room === 'all' || ($room === 'lab' && str_contains($cat, 'Cận lâm sàng')) || ($room === 'procedure' && !str_contains($cat, 'Cận lâm sàng'))) {
                    $clsItems[$sid] = ['status' => 'done', 'result' => ($clsItems[$sid]['result'] ?? '') ?: $sampleText($sid), 'updated_by' => 'BS.CKII Phạm Minh Thư', 'room' => $srvMap[$sid]['room'] ?? 'PK202'];
                }
            }
        }
        $draft['cls_items'] = $clsItems;
        $allDone = !empty($clsItems);
        foreach ($clsItems as $item) {
            if (($item['status'] ?? '') !== 'done') $allDone = false;
        }
        if ($allDone) {
            $draft['cls_status'] = ['lab' => 'done', 'procedure' => 'done'];
            ClinicService::updateAppointmentStatus($patientId, 'ready_results');
            $patient = ClinicService::getPatientById($patientId);
            NotificationModel::create([
                'title' => 'Đã có kết quả cận lâm sàng cho bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Toàn bộ kết quả CLS đã sẵn sàng, mời quay lại buồng khám.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
        }
        ClinicService::saveActiveConsultation($patientId, $draft);
        header('Location: index.php?page=doctor&action=' . ($redirect === 'dashboard' ? 'dashboard&tab=waiting' : "examinationRecord&patient_id={$patientId}") . '&msg=room_updated');
        exit;
    }

    public function saveClsResult()
    {
        $patientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 1);
        $draft = ClinicService::getActiveConsultation($patientId) ?? [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['diagnosis'])) $draft['diagnosis'] = trim($_POST['diagnosis']);
            $selectedServices = (array)($draft['services'] ?? []);
            $clsItems = $draft['cls_items'] ?? [];
            $staff = ClinicService::getCurrentStaff();
            $updater = $staff ? $staff['full_name'] : 'Bác sĩ khám';
            foreach ((array)($_POST['cls_results'] ?? []) as $sid => $txt) {
                $sid = (int)$sid;
                if (!in_array($sid, $selectedServices, true)) $selectedServices[] = $sid;
                $prev = $clsItems[$sid] ?? [];
                $clsItems[$sid] = [
                    'status' => 'done',
                    'result' => trim((string)$txt) ?: 'Đã hoàn thành thực hiện.',
                    'note' => trim((string)($_POST['cls_notes'][$sid] ?? ($prev['note'] ?? ''))),
                    'room' => $prev['room'] ?? ($draft['service_rooms'][$sid] ?? 'PK202'),
                    'updated_by' => $updater,
                ];
            }
            $draft['services'] = $selectedServices;
            $draft['cls_items'] = $clsItems;
            $draft['cls_status'] = ['lab' => 'done', 'procedure' => 'done'];
            ClinicService::saveActiveConsultation($patientId, $draft);
            ClinicService::updateAppointmentStatus($patientId, 'ready_results');
            $patient = ClinicService::getPatientById($patientId);
            NotificationModel::create([
                'title' => 'Cập nhật kết quả cận lâm sàng bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Kết quả xét nghiệm/dịch vụ đã được cập nhật vào hồ sơ khám.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
        }
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}&msg=cls_saved");
        exit;
    }

    public function releaseRoom()
    {
        $this->syncDoctorStatus('available');
        header('Location: index.php?page=doctor&action=dashboard&tab=waiting&msg=room_released');
        exit;
    }

    public function simulateLabResult() { $this->simulateRoomAction(); }

    public function examination()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 1;
        header('Location: index.php?page=doctor&action=patientInfo&patient_id=' . $patientId);
        exit;
    }

    public function resetDemo()
    {
        ClinicService::resetData();
        $this->syncDoctorStatus('available');
        header('Location: index.php?page=doctor&action=dashboard&tab=waiting&msg=reset');
        exit;
    }
}
