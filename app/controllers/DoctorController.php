<?php
/**
 * DoctorController - Quy trình 3 bước Khám bệnh nhi, CLS đa phòng & Smart Dosing (100% SQL PDO).
 */
class DoctorController
{
    public function __construct()
    {
        $action = $_GET['action'] ?? 'index';
        $isJson = in_array($action, ['referToDoctor', 'save_attendance', 'sync_tick'], true);
        if (!isLoggedIn()) {
            if ($isJson) {
                jsonResponse(['success' => false, 'ma_ket_qua' => 'CHUA_DANG_NHAP', 'message' => 'Vui lòng đăng nhập tài khoản Bác sĩ để tiếp tục.'], 401);
            }
            header('Location: index.php?page=auth&action=login&err=auth_required');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_csrf_for_post($isJson);
        }
        $examActions = ['examinationRecord', 'orderServices', 'transferToLab', 'resetClsOrder', 'cancelClsItem', 'simulateRoomAction', 'saveClsResult', 'releaseRoom', 'simulateLabResult', 'clsQueue', 'completeClsOrder'];
        $permKey = 'doc_queue';
        if ($action === 'save_attendance') {
            $permKey = null;
        } elseif (in_array($action, ['index', 'dashboard', 'setDutyStatus', 'sync_tick'], true)) {
            $permKey = 'doc_queue';
        } elseif (in_array($action, ['patientInfo', 'examination', 'savePatientProfile'], true)) {
            $permKey = 'doc_patient_info';
        } elseif (in_array($action, $examActions, true)) {
            $permKey = 'doc_exam';
        } elseif (in_array($action, ['prescription', 'finishExamination'], true)) {
            $permKey = 'doc_prescribe';
        } elseif ($action === 'referToDoctor') {
            $permKey = 'doc_exam';
        } elseif ($action === 'resetDemo') {
            $permKey = 'adm_staff';
        } elseif ($action === 'saveExamStep') {
            $isPrescribeSave = isset($_POST['has_medications_flag']) || (isset($_POST['medications']) && !isset($_POST['services']) && !isset($_POST['has_services_flag']));
            $permKey = $isPrescribeSave ? 'doc_prescribe' : 'doc_exam';
        }
        if ($permKey !== null) {
            $this->requirePerm($permKey, $isJson);
        }
    }

    private function guardCancelledCase(array $patient): void
    {
        if (empty($patient) || !empty($patient['cancelled_by_staff'])) {
            header('Location: index.php?page=doctor&action=dashboard&msg=cancelled_turn&err=case_cancelled');
            exit;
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

    /**
     * Luồng LT-0 / Form LT-11: Lưu / cập nhật Điểm danh & Chọn ca làm việc trong ngày của Bác sĩ
     */
    public function save_attendance(): void
    {
        $actor = ClinicService::getCurrentStaff();
        $uid = (int)($actor['id'] ?? ($_SESSION['auth_staff_id'] ?? 0));
        $rawShifts = $_POST['shifts'] ?? [];
        if (is_string($rawShifts)) {
            $decoded = json_decode($rawShifts, true);
            $rawShifts = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $rawShifts)));
        }
        $note = trim((string)($_POST['note'] ?? ($_POST['ghi_chu'] ?? '')));
        $res = AttendanceModel::saveToday($uid, 'doctor', (array)$rawShifts, $note);
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'code' => $res['code'] ?? 'LOI_DU_LIEU', 'message' => $res['error']], 422);
        }
        jsonResponse(['success' => true, 'message' => $res['message'], 'attendance' => $res['attendance']]);
    }

    public function sync_tick(): void
    {
        $since = (int)($_GET['since'] ?? 0);
        $tick = WorkflowStore::getSyncTick();
        jsonResponse([
            'success' => true,
            'tick' => $tick,
            'changed' => $since > 0 && $tick > $since,
        ]);
    }

    public function setDutyStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard');
            exit;
        }
        $st = trim((string)($_POST['status'] ?? 'available'));
        if (!in_array($st, ['available', 'busy', 'off'], true)) {
            $st = 'available';
        }
        $docId = (int)($_POST['doctor_id'] ?? 0);
        $targetDoc = null;
        if ($docId > 0) {
            $targetDoc = DoctorModel::find($docId);
            DoctorModel::setStatus($docId, $st);
        } else {
            $this->syncDoctorStatus($st);
            $currentStaff = ClinicService::getCurrentStaff();
            $staffId = (int)($currentStaff['id'] ?? 0);
            foreach (DoctorModel::all() as $d) {
                if ($staffId > 0 && (int)$d['staff_id'] === $staffId) {
                    $targetDoc = $d;
                    break;
                }
            }
        }
        // Khi Bác sĩ báo nghỉ ca: thông báo sang Lễ tân (LT-04) điều phối lịch/ca chờ ảnh hưởng
        if ($st === 'off' && $targetDoc) {
            NotificationModel::create([
                'title' => 'Bác sĩ báo nghỉ ca: ' . $targetDoc['name'],
                'content' => $targetDoc['name'] . ' vừa chuyển trạng thái sang Báo nghỉ ca. Lễ tân vui lòng rà soát chuyển ca/đổi bác sĩ (Form LT-04 / LT-10) nếu có lịch ảnh hưởng.',
                'channel' => 'Hệ thống',
                'role_target' => 'NHAN_VIEN',
            ]);
        }
        WorkflowStore::bumpSyncTick('doctor_duty_changed');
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

        // Quy ước 10 (A2): Chỉ lấy các ca hiệu lực hôm nay (ca [ĐÃ HỦY LƯỢT] / hien_thi_ben_bac_si=0 ẨN TUYỆT ĐỐI 100%)
        $appointments = ClinicService::getAppointments(true);
        $tab = $_GET['tab'] ?? 'waiting';
        if (!in_array($tab, ['waiting', 'completed', 'cancelled', 'all'], true)) {
            $tab = 'waiting';
        }
        // Mặc định danh sách ca khám chỉ hiện ca của chính bác sĩ đang đăng nhập (tránh 1 bé đặt
        // nhiều bác sĩ bị hiện lặp lại ở từng bác sĩ); chỉ xem bác sĩ khác khi chủ động chọn lọc.
        $doctorFilter = isset($_GET['doctor'])
            ? trim($_GET['doctor'])
            : trim((string)($currentDoctor['name'] ?? ''));
        $roomFilter = trim($_GET['room'] ?? '');
        $searchQuery = trim($_GET['search'] ?? '');
        $needleKd = $searchQuery !== '' ? BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($searchQuery) : '';

        // Bệnh nhi đặt khám nhiều bác sĩ (Nhóm BS) đang được 1 bác sĩ khác khám trực tiếp ->
        // các bác sĩ còn lại trong nhóm chỉ cần thấy trạng thái "Đang khám phòng khác", không
        // phải "Chờ vào khám" gây hiểu nhầm có thể bắt đầu khám song song cùng lúc.
        $busyDoctorIdsByPatient = [];
        foreach ($appointments as $a) {
            if (($a['status'] ?? '') === 'in_progress') {
                $busyDoctorIdsByPatient[$a['patient_id']][] = (int)($a['doctor_id'] ?? 0);
            }
        }

        $filtered = [];
        $waitingCount = 0;
        $completedCount = 0;
        $cancelledCount = 0;
        $totalCount = 0;

        foreach ($appointments as $app) {
            if ($doctorFilter !== '' && !ClinicService::isSameDoctor($app['doctor'] ?? '', $doctorFilter)) {
                continue;
            }
            if ($roomFilter !== '' && strcasecmp((string)($app['room'] ?? ''), $roomFilter) !== 0) {
                continue;
            }
            if ($needleKd !== '') {
                $hay = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(
                    ($app['patient_name'] ?? '') . ' ' . ($app['phone'] ?? '') . ' ' . ($app['parent_name'] ?? '') . ' ' . ($app['clinical_symptoms'] ?? '')
                );
                if (!str_contains($hay, $needleKd)) {
                    continue;
                }
            }

            $st = $app['status'] ?? 'waiting';
            $otherBusyDocs = array_diff($busyDoctorIdsByPatient[$app['patient_id']] ?? [], [(int)($app['doctor_id'] ?? 0)]);
            if ($st !== 'in_progress' && $st !== 'completed' && !empty($otherBusyDocs)) {
                $app['busy_elsewhere'] = true;
                $app['status_text'] = 'Đang khám phòng khác';
            }

            $totalCount++;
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

        // Bỏ Ca ưu tiên Triage: sắp xếp đồng bộ TV2 theo ca mở trước, giờ hẹn/vào sớm hơn ở trên
        usort($filtered, function ($a, $b) {
            $rank = fn($st) => ($st === 'completed') ? 1 : 0;
            $ra = $rank($a['status'] ?? 'waiting');
            $rb = $rank($b['status'] ?? 'waiting');
            if ($ra !== $rb) return $ra <=> $rb;
            $tc = strcmp((string)($a['time'] ?? ''), (string)($b['time'] ?? ''));
            return $tc !== 0 ? $tc : ((int)($a['emr_id'] ?? 0) <=> (int)($b['emr_id'] ?? 0));
        });

        // Phân trang chuẩn 15 dòng/trang, đánh STT dòng liên tục
        $perPage = BoKiemTraDuLieu::SO_DONG_MOI_TRANG_MAC_DINH;
        $totalFiltered = count($filtered);
        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        $currentPage = max(1, min($totalPages, (int)($_GET['p'] ?? 1)));
        $sttStart = ($currentPage - 1) * $perPage + 1;
        $pagedAppointments = array_slice($filtered, ($currentPage - 1) * $perPage, $perPage);

        foreach ($pagedAppointments as &$appItem) {
            $eid = (int)($appItem['emr_id'] ?? 0);
            $appItem['ordered_services'] = [];
            if ($eid > 0) {
                $appItem['ordered_services'] = Database::fetchAll(
                    "SELECT d.ten_dich_vu_ky_thuat AS name, c.ma_buong_thuc_hien AS room, c.trang_thai_thuc_hien AS status
                     FROM chi_dinh_dich_vu c
                     JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                     WHERE c.ma_benh_an_id = ? AND c.trang_thai_thuc_hien <> 'DA_HUY'
                     ORDER BY c.ma_chi_dinh_id DESC LIMIT 6",
                    [$eid]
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
            'waitingCount' => $waitingCount,
            'completedCount' => $completedCount,
            'cancelledCount' => $cancelledCount,
            'totalCount' => $totalCount,
            'perPage' => $perPage,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'sttStart' => $sttStart,
            'todayAttendance' => AttendanceModel::getForUser((int)($currentStaff['id'] ?? 0)),
            'needsAttendanceCheckIn' => AttendanceModel::needsCheckInToday((int)($currentStaff['id'] ?? 0), 'doctor'),
            'syncTick' => WorkflowStore::getSyncTick(),
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
        ]);
    }

    public function savePatientProfile()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard');
            exit;
        }
        $patientId = (int)($_POST['patient_id'] ?? 1);
        $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';

        $res = ClinicService::saveDoctorPatientProfile($patientId, $_POST + ['emr_id' => $emrId]);
        $isAutosave = !empty($_POST['_autosave']);
        if (empty($res['ok'])) {
            if ($isAutosave) {
                jsonResponse(['success' => false, 'error' => (string)($res['error'] ?? 'Không thể lưu sinh hiệu.')]);
            }
            $errCode = ($res['code'] ?? '') === 'EMR_DA_KHOA' ? 'emr_locked' : 'invalid_vitals';
            $_SESSION['doctor_step1_error'] = (string)($res['error'] ?? 'Không thể lưu sinh hiệu.');
            header("Location: index.php?page=doctor&action=patientInfo&patient_id={$patientId}{$emrParam}&err={$errCode}");
            exit;
        }
        unset($_SESSION['doctor_step1_error']);
        if ($isAutosave) {
            jsonResponse(['success' => true]);
        }
        $nextStep = ($_POST['next_step'] ?? '') === 'examinationRecord' ? 'examinationRecord' : 'patientInfo';
        header("Location: index.php?page=doctor&action={$nextStep}&patient_id={$patientId}{$emrParam}&msg=profile_saved");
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
            $patientCheck = ClinicService::getPatientById($patientId);
            if (empty($patientCheck) || !empty($patientCheck['cancelled_by_staff'])) {
                header('Location: index.php?page=doctor&action=clsQueue&err=case_cancelled');
                exit;
            }
            $emrIdCheck = (int)($patientCheck['emr_id'] ?? 0);
            if (ClinicService::isEmrLocked($emrIdCheck)) {
                header('Location: index.php?page=doctor&action=clsQueue&err=emr_locked');
                exit;
            }
            if ($resultText === '') {
                header('Location: index.php?page=doctor&action=clsQueue&err=empty_result');
                exit;
            }
            $draft = ClinicService::getActiveConsultation($patientId, $emrIdCheck) ?? [];
            $draft['emr_id'] = $emrIdCheck;
            $selectedServices = array_map('intval', (array)($draft['services'] ?? []));
            if (!in_array($srvId, $selectedServices, true)) {
                $selectedServices[] = $srvId;
            }
            $clsItems = (array)($draft['cls_items'] ?? []);
            $prevRoom = $clsItems[$srvId]['room'] ?? ($draft['service_rooms'][$srvId] ?? 'PK202');
            $clsItems[$srvId] = [
                'status' => 'done',
                'result' => $resultText,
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
                ClinicService::updateAppointmentStatus($patientId, 'ready_results', null, $emrIdCheck);
                $pat = ClinicService::getPatientById($patientId, $emrIdCheck);
                NotificationModel::create([
                    'title' => 'Đã có kết quả CLS cho bé ' . ($pat['patient_name'] ?? ''),
                    'content' => 'Phòng thực hiện (' . $updater . ') vừa trả kết quả xét nghiệm/thủ thuật về phòng khám.',
                    'channel' => 'Website',
                    'phone' => $pat['phone'] ?? getActiveCustomerPhone(),
                ]);
            }
            ClinicService::saveActiveConsultation($patientId, $draft);
            WorkflowStore::bumpSyncTick('cls_completed');
        }
        header('Location: index.php?page=doctor&action=clsQueue&msg=cls_completed');
        exit;
    }

    public function patientInfo()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 1);
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) {
            $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        }
        $this->syncDoctorStatus('busy');
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        if ($emrId > 0) {
            $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        }
        if (($patient['status'] ?? '') === 'waiting') {
            ClinicService::updateAppointmentStatus($patientId, 'in_progress', null, $emrId);
            $patient = ClinicService::getPatientById($patientId, $emrId);
        }
        $visitGroup = trim((string)($patient['visit_group'] ?? ''));
        if ($visitGroup !== '') {
            $patient = ClinicService::fillSharedVitalsFromGroup($patient, $visitGroup, $emrId);
        }
        $step1Err = $_SESSION['doctor_step1_error'] ?? null;
        unset($_SESSION['doctor_step1_error']);

        renderDashboard('doctor', 'patient_info', [
            'pageTitle' => 'Bước 1: Hồ sơ Bệnh nhi & Sinh hiệu — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'patientFull' => PatientModel::find($patientId),
            'pastVisits' => ClinicService::getPatientPastVisits($patientId),
            'dynamicVitals' => BoKiemTraDuLieu::lay_cau_hinh_chi_so_do(Database::pdo(), true),
            'isLocked' => ClinicService::isEmrLocked($emrId),
            'savedRecord' => ClinicService::getExaminationRecord($patientId),
            'services' => ClinicService::getServices(true),
            'medications' => ClinicService::getMedications(),
            'currentStep' => 1,
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
            'step1Error' => $step1Err,
        ]);
    }

    public function examinationRecord()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 1);
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        $this->syncDoctorStatus('busy');

        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $services = ClinicService::getServices(true);
        $supplies = ClinicService::getSupplies(true);
        $rooms = ClinicService::getRooms();
        $labResult = ClinicService::getLabResult($patientId);
        $savedRecord = ClinicService::getExaminationRecord($patientId);
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? $savedRecord ?? [];
        $currentDoctorName = ClinicService::currentDoctorName() ?: (string)($patient['doctor'] ?? '');
        $todayIso = date('Y-m-d');
        $nowTime = date('H:i');
        $availableDoctors = array_values(array_filter(DoctorModel::all(), function ($d) use ($currentDoctorName, $todayIso, $nowTime) {
            if ($currentDoctorName !== '' && ClinicService::isSameDoctor((string)($d['name'] ?? ''), $currentDoctorName)) {
                return false;
            }
            return !DoctorModel::isDoctorOffOnDate($d, $todayIso, $nowTime);
        }));

        renderDashboard('doctor', 'examination_record', [
            'pageTitle' => 'Bước 2: Ghi Kết quả Khám & Chỉ định CLS — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'services' => $services,
            'supplies' => $supplies,
            'medications' => ClinicService::getMedications(),
            'rooms' => $rooms,
            'currentDoctorName' => $currentDoctorName,
            'availableDoctors' => $availableDoctors,
            'labResult' => $labResult,
            'savedRecord' => $savedRecord,
            'draft' => $draft,
            'isLocked' => ClinicService::isEmrLocked($emrId),
            'currentStep' => 2,
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
        ]);
    }

    public function prescription()
    {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 1);
        $emrId = isset($_GET['emr_id']) ? (int)$_GET['emr_id'] : (int)($_SESSION['doctor_active_emr'][$patientId] ?? 0);
        if ($emrId > 0) $_SESSION['doctor_active_emr'][$patientId] = $emrId;
        $this->syncDoctorStatus('busy');

        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $savedRecord = ClinicService::getExaminationRecord($patientId);
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? $savedRecord ?? [];
        $shiftsCfg = WorkflowStore::getShiftConfig();
        $followUpSlotGroups = [];
        $followUpSlots = [];
        foreach ($shiftsCfg['shifts'] as $sk => $sh) {
            $slots = [];
            for ($t = (int)$sh['start_min']; $t < (int)$sh['end_min']; $t += (int)$shiftsCfg['slot_minutes']) {
                $endT = min((int)$sh['end_min'], $t + (int)$shiftsCfg['slot_minutes']);
                if ($endT > $t) {
                    $label = sprintf('%02d:%02d - %02d:%02d', intdiv($t, 60), $t % 60, intdiv($endT, 60), $endT % 60);
                    $slots[] = $label;
                    $followUpSlots[] = $label;
                }
            }
            $followUpSlotGroups[$sk] = ['label' => $sh['label'] . ' (' . ($sh['range'] ?? '') . ')', 'slots' => $slots];
        }

        renderDashboard('doctor', 'prescription', [
            'pageTitle' => 'Bước 3: Kê đơn Smart Dosing & Tái khám — ' . ($patient['patient_name'] ?? 'Bệnh nhi'),
            'patient' => $patient,
            'medications' => ClinicService::getMedications(),
            'templates' => ClinicService::getPrescriptionTemplates(),
            'savedRecord' => $savedRecord,
            'draft' => $draft,
            'pendingClsServices' => $this->getPendingClsServices($patientId, $draft, $patient),
            'isLocked' => ClinicService::isEmrLocked($emrId),
            'shiftsConfig' => $shiftsCfg,
            'followUpSlots' => $followUpSlots,
            'followUpSlotGroups' => $followUpSlotGroups,
            'currentStep' => 3,
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
        ]);
    }

    public function saveExamStep()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $patientId = (int)($_POST['patient_id'] ?? 1);
            $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
            $patient = ClinicService::getPatientById($patientId, $emrId);
            $this->guardCancelledCase($patient);
            $emrId = (int)($patient['emr_id'] ?? $emrId);
            $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
            if (ClinicService::isEmrLocked($emrId)) {
                header("Location: index.php?page=doctor&action=prescription&patient_id={$patientId}{$emrParam}&err=emr_locked");
                exit;
            }

            $nextStep = $_POST['next_step'] ?? 'prescription';
            $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
            $draft['emr_id'] = $emrId;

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
                            'note' => $prevCls[$sid]['note'] ?? '',
                            'updated_by' => $currentStaff['full_name'] ?? 'Bác sĩ khám',
                            'room' => $rm,
                        ];
                    } else {
                        $hasWaitingTransfer = true;
                        $newCls[$sid] = [
                            'status' => 'waiting',
                            'result' => '',
                            'note' => $prevCls[$sid]['note'] ?? '',
                            'updated_by' => '',
                            'room' => $rm,
                        ];
                    }
                }
                $draft['cls_items'] = $newCls;
                if ($hasWaitingTransfer) {
                    ClinicService::updateAppointmentStatus($patientId, 'waiting_results', null, $emrId);
                }
            }
            if (isset($_POST['medications'])) {
                $draft['medications'] = $_POST['medications'];
            }
            if (isset($_POST['follow_up'])) {
                $draft['follow_up'] = trim($_POST['follow_up']);
            }
            if (isset($_POST['follow_up_date'])) {
                $draft['follow_up_date'] = trim($_POST['follow_up_date']);
            }
            if (isset($_POST['follow_up_slot'])) {
                $draft['follow_up_slot'] = trim($_POST['follow_up_slot']);
            }
            if (isset($_POST['advice'])) {
                $draft['advice'] = trim($_POST['advice']);
            }

            ClinicService::saveActiveConsultation($patientId, $draft);
            $target = in_array($nextStep, ['patientInfo', 'examinationRecord', 'prescription'], true) ? $nextStep : 'examinationRecord';
            $savedMsg = (($_POST['save_mode'] ?? '') === 'draft') ? '&msg=draft_saved' : '';
            header("Location: index.php?page=doctor&action={$target}&patient_id={$patientId}{$emrParam}{$savedMsg}");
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
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);

        $ownEmrIdCheck = (int)($patient['emr_id'] ?? $emrId);
        $draft = ClinicService::getActiveConsultation($patientId, $ownEmrIdCheck) ?? [];
        if (ClinicService::isEmrLocked($ownEmrIdCheck)) {
            $emrParam = $ownEmrIdCheck > 0 ? '&emr_id=' . $ownEmrIdCheck : '';
            header("Location: index.php?page=doctor&action=prescription&patient_id={$patientId}{$emrParam}&err=emr_locked");
            exit;
        }

        $diagnosis = trim($_POST['diagnosis'] ?? $draft['diagnosis'] ?? 'Viêm đường hô hấp trên');
        $services = $_POST['services'] ?? $draft['services'] ?? [];
        $supplies = $_POST['supplies'] ?? $draft['supplies'] ?? [];
        $supplies = ClinicService::enforceSuppliesForServices(array_map('intval', (array)$services), (array)$supplies);
        $medications = $_POST['medications'] ?? $draft['medications'] ?? [];
        $followUp = trim($_POST['follow_up'] ?? $draft['follow_up'] ?? 'Không hẹn tái khám');
        $followUpDateRaw = trim($_POST['follow_up_date'] ?? '');
        $followUpSlotRaw = trim((string)($_POST['follow_up_slot'] ?? ''));
        $followUpTimePicked = '';
        if ($followUpSlotRaw !== '' && preg_match('/^(\d{2}:\d{2})/', $followUpSlotRaw, $sm)) {
            $followUpTimePicked = $sm[1];
            $followUpPeriod = WorkflowStore::detectShiftKey($followUpTimePicked);
        } else {
            $rawPeriod = strtolower(trim((string)($_POST['follow_up_period'] ?? $draft['follow_up_period'] ?? 'morning')));
            $followUpPeriod = in_array($rawPeriod, ['morning', 'afternoon', 'evening'], true) ? $rawPeriod : 'morning';
        }
        $isNoFollowUp = ($followUpDateRaw === '' || $followUpSlotRaw === 'Không hẹn tái khám');
        $advice = trim($_POST['advice'] ?? $draft['advice'] ?? '');

        $mergedDraft = array_merge($draft, [
            'emr_id' => $ownEmrIdCheck,
            'diagnosis' => $diagnosis,
            'medications' => $medications,
            'follow_up' => $followUp,
            'follow_up_date' => $followUpDateRaw,
            'follow_up_slot' => $followUpSlotRaw,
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
            $days = max(1, (int)($item['days'] ?? 5));
            $matchedMed = $resolveMed($item);
            $unit = $item['unit'] ?? ($matchedMed['default_unit'] ?? 'Gói');
            $usage = $item['usage'] ?? 'Uống theo chỉ dẫn';
            $note = trim($item['note'] ?? '');

            // Quy ước 10 (A3): Kiểm tra tồn kho lô còn hạn phía PHP -> hết tồn kho cảnh báo đỏ & chuyển đơn mua ngoài (duoc_chon_mua = 0)
            $availStock = $matchedMed ? (int)($matchedMed['stock'] ?? 0) : 0;
            $isOutOfStock = !$matchedMed || $availStock < $qty;
            $buyOutside = $isOutOfStock || !empty($item['buy_outside']);
            if ($isOutOfStock && !str_contains(mb_strtolower($note, 'UTF-8'), 'mua ngoài')) {
                $note = trim($note . ($note !== '' ? ' · ' : '') . 'Mua ngoài (hết tồn kho phòng khám)');
            }

            $formattedMeds[$k] = [
                'med_id' => $matchedMed ? (int)$matchedMed['id'] : (int)($item['med_id'] ?? 0),
                'name' => $item['name'],
                'qty' => $qty,
                'days' => $days,
                'unit' => $unit,
                'usage' => $usage,
                'note' => $note,
                'buy_outside' => $buyOutside,
                'selected' => !$buyOutside,
                'out_of_stock' => $isOutOfStock,
            ];
            $unitPrice = $matchedMed ? (float)$matchedMed['price_sell'] : 0.0;
            $linePrice = $unitPrice * $qty;
            if (!$buyOutside) {
                $medFee += $linePrice;
            }

            $invoiceMedications[] = [
                'med_id' => $matchedMed ? (int)$matchedMed['id'] : (int)($item['med_id'] ?? 0),
                'name' => $item['name'],
                'qty' => $qty,
                'days' => $days,
                'unit' => $unit,
                'price' => $linePrice,
                'selected' => !$buyOutside,
                'buy_outside' => $buyOutside,
            ];
            if (!$buyOutside) {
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
                    'parent_name' => $patient['parent_name'] ?? 'Phụ huynh',
                    'doctor' => $docProfile['name'],
                    'doctors' => [$docProfile['name']],
                    'date' => $followUpDate,
                    'time' => $followUpTime,
                    'room' => $docProfile['room'],
                    'type' => 'Tái khám',
                    'appointment_type' => 'TAI_KHAM',
                    'ma_luot_kham_truoc' => $ownEmrId > 0 ? $ownEmrId : null,
                    'source' => 'STAFF',
                    'reason' => 'Tái khám: ' . $diagnosis,
                    'skip_notification' => false,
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
                'emr_id' => $ownEmrId,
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

        WorkflowStore::bumpSyncTick('exam_finished');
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
        if ($reason === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Lý do & Tóm tắt đã khám trước khi chuyển tiếp bác sĩ (Form BS-05).'], 422);
        }

        $currentDoctor = ClinicService::currentDoctorName();
        if (ClinicService::isSameDoctor($currentDoctor, $targetDoctor)) {
            jsonResponse(['success' => false, 'message' => 'Không thể chuyển tiếp cho chính bác sĩ đang khám.'], 422);
        }

        // Chặn chuyển tiếp sang bác sĩ đang nghỉ ca (Form BS-05)
        $targetDocModel = null;
        foreach (DoctorModel::all() as $dm) {
            if (ClinicService::isSameDoctor((string)$dm['name'], $targetDoctor)) {
                $targetDocModel = $dm;
                break;
            }
        }
        if ($targetDocModel && DoctorModel::isDoctorOffOnDate($targetDocModel, date('Y-m-d'), date('H:i'))) {
            jsonResponse(['success' => false, 'message' => 'Bác sĩ ' . $targetDocModel['name'] . ' hiện đang nghỉ ca / không trực. Vui lòng chọn bác sĩ đang Sẵn sàng.'], 422);
        }

        $ownEmr = ClinicService::findActiveEmrRow($patientId, $currentDoctor);
        if (!$ownEmr) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy bệnh án đang khám của bệnh nhi.'], 404);
        }
        if (ClinicService::isEmrLocked((int)$ownEmr['ma_benh_an_id'])) {
            jsonResponse(['success' => false, 'message' => 'Bệnh án đã hoàn tất và khóa cứng, không thể chuyển tiếp thêm.'], 422);
        }
        $group = ClinicService::ensureVisitGroupForEmr((int)$ownEmr['ma_benh_an_id'], $patientId);

        $targetProf = ClinicService::resolveDoctorProfile($targetDoctor);
        $newEmrId = ClinicService::addDoctorToVisitGroup($patientId, $targetProf['name'], $group, [
            'room' => $targetProf['room'],
            'symptoms' => $reason,
            'staff_note' => 'Chuyển tiếp từ ' . $currentDoctor . ': ' . $reason,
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
                . '. Lý do: ' . $reason . '. Tiền khám của bác sĩ tiếp nhận sẽ được cộng vào hóa đơn cuối lượt.',
            'channel' => 'Website',
            'phone' => $phone,
        ]);
        WorkflowStore::bumpSyncTick('doctor_referred');

        jsonResponse([
            'success' => true,
            'message' => 'Đã chuyển tiếp bé ' . $patientName . ' sang ' . $targetProf['name'] . ' (' . $targetProf['room'] . ').',
            'data' => ['visit_group' => $group, 'progress' => ClinicService::getVisitGroupProgress($group)],
        ]);
    }

    public function orderServices()
    {
        $patientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 1);
        $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
        if (ClinicService::isEmrLocked($emrId)) {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&err=emr_locked");
            exit;
        }
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
        $draft['emr_id'] = $emrId;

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
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_empty");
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
            ClinicService::updateAppointmentStatus($patientId, 'waiting_results', null, $emrId);
            $patient = ClinicService::getPatientById($patientId, $emrId);
            NotificationModel::create([
                'title' => 'Chỉ định cận lâm sàng cho bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Bác sĩ đã gửi yêu cầu tới: ' . implode(', ', array_keys($transferRooms)) . '.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_ordered");
        } else {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_local_saved");
        }
        exit;
    }

    public function transferToLab() { $this->orderServices(); }

    public function resetClsOrder()
    {
        $patientId = (int)($_GET['patient_id'] ?? 1);
        $emrId = (int)($_GET['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
        if (ClinicService::isEmrLocked($emrId)) {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&err=emr_locked");
            exit;
        }
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
        $draft['emr_id'] = $emrId;
        unset($draft['cls_items'], $draft['cls_status']);
        ClinicService::saveActiveConsultation($patientId, $draft);
        ClinicService::updateAppointmentStatus($patientId, 'waiting', null, $emrId);
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}");
        exit;
    }

    public function cancelClsItem()
    {
        $patientId = (int)($_POST['patient_id'] ?? $_GET['patient_id'] ?? 1);
        $emrId = (int)($_POST['emr_id'] ?? $_GET['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
        if (ClinicService::isEmrLocked($emrId)) {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&err=emr_locked");
            exit;
        }
        $srvId = (int)($_POST['srv_id'] ?? $_GET['srv_id'] ?? 0);
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
        $draft['emr_id'] = $emrId;
        unset($draft['cls_items'][$srvId]);
        $draft['services'] = array_values(array_filter(array_map('intval', (array)($draft['services'] ?? [])), fn($id) => $id !== $srvId));

        if (empty($draft['cls_items'])) {
            unset($draft['cls_items'], $draft['cls_orders'], $draft['cls_status']);
            ClinicService::updateAppointmentStatus($patientId, 'in_progress', null, $emrId);
        } else {
            $hasWait = false;
            foreach ($draft['cls_items'] as $item) {
                if (($item['status'] ?? '') === 'waiting') $hasWait = true;
            }
            if (!$hasWait) {
                $draft['cls_status'] = ['lab' => 'done', 'procedure' => 'done'];
                ClinicService::updateAppointmentStatus($patientId, 'ready_results', null, $emrId);
            }
        }
        ClinicService::saveActiveConsultation($patientId, $draft);
        unset($_SESSION['doctor_cls_pending_names'][$patientId]);
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_item_cancelled");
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
        $emrId = (int)($_POST['emr_id'] ?? $_GET['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $patient = ClinicService::getPatientById($patientId, $emrId);
        $this->guardCancelledCase($patient);
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
        if (ClinicService::isEmrLocked($emrId)) {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&err=emr_locked");
            exit;
        }
        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
        $draft['emr_id'] = $emrId;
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
            ClinicService::updateAppointmentStatus($patientId, 'ready_results', null, $emrId);
            WorkflowStore::bumpSyncTick('cls_saved');
            NotificationModel::create([
                'title' => 'Cập nhật kết quả cận lâm sàng bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Kết quả xét nghiệm/dịch vụ đã được cập nhật vào hồ sơ khám.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
        }
        header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_saved");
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
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard');
            exit;
        }
        ClinicService::resetData();
        $this->syncDoctorStatus('available');
        header('Location: index.php?page=doctor&action=dashboard&tab=waiting&msg=reset');
        exit;
    }
}
