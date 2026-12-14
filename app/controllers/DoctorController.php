<?php
/**
 * DoctorController - Quy trình 3 bước Khám bệnh nhi, CLS đa phòng & Smart Dosing (100% SQL PDO).
 */
class DoctorController
{
    public function __construct()
    {
        $action = $_GET['action'] ?? 'index';
        $isJson = in_array($action, ['transferToDoctor', 'assignClsDoctor', 'save_attendance', 'sync_tick'], true)
            || ($action === 'saveExamStep' && !empty($_POST['_autosave']));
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
        $clsExecActions = ['clsQueue', 'completeClsOrder', 'clsExam', 'finishClsExam'];
        $examActions = ['orderServices', 'transferToLab', 'resetClsOrder', 'cancelClsItem', 'simulateRoomAction', 'saveClsResult', 'simulateLabResult', 'assignClsDoctor', 'transferToDoctor'];
        $anyDoctorPerms = ['doc_queue', 'doc_patient_info', 'doc_exam', 'doc_cls_execute', 'doc_prescribe'];
        $stepViewPerms = ['doc_patient_info', 'doc_exam', 'doc_prescribe'];
        $permKey = 'doc_queue';
        if ($action === 'save_attendance') {
            $permKey = null;
        } elseif (in_array($action, ['index', 'dashboard', 'sync_tick'], true)) {
            $permKey = $anyDoctorPerms;
        } elseif (in_array($action, ['setDutyStatus', 'releaseRoom'], true)) {
            $permKey = 'doc_queue';
        } elseif (in_array($action, ['patientInfo', 'examination', 'examinationRecord', 'prescription'], true)) {
            $permKey = $stepViewPerms;
        } elseif ($action === 'savePatientProfile') {
            $permKey = 'doc_patient_info';
        } elseif (in_array($action, $examActions, true)) {
            $permKey = 'doc_exam';
        } elseif (in_array($action, $clsExecActions, true)) {
            $permKey = 'doc_cls_execute';
        } elseif ($action === 'finishExamination') {
            $permKey = 'doc_prescribe';
        } elseif ($action === 'resetDemo') {
            $permKey = 'adm_settings';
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

    private function requirePerm($permKey, bool $isJson = false): void
    {
        $allowed = is_array($permKey)
            ? ClinicService::hasAnyPermission($permKey)
            : ClinicService::hasPermission((string)$permKey);
        $labelKey = is_array($permKey) ? ($permKey[0] ?? 'doc_queue') : (string)$permKey;
        if (ClinicService::shouldEnforceRbac() && !$allowed) {
            if ($isJson) {
                jsonResponse(['success' => false, 'message' => 'Tài khoản hiện tại không có quyền thực hiện nghiệp vụ: ' . $labelKey], 403);
            }
            http_response_code(403);
            renderDashboard('doctor', 'forbidden', [
                'contentView' => 'admin/forbidden',
                'pageTitle' => 'Không có quyền truy cập',
                'permKey' => $labelKey,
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
        $rawShifts = AttendanceModel::extractShiftInput($_POST);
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
        if (!in_array($tab, ['waiting', 'completed', 'cancelled', 'all', 'cls'], true)) {
            $tab = 'waiting';
        }
        // Dịch vụ CLS mà bác sĩ khác nhờ bác sĩ đang đăng nhập trực tiếp thực hiện
        $myDoctorName = (string)($currentDoctor['name'] ?? ClinicService::currentDoctorName());
        $clsAssignments = ClinicService::getClsAssignmentsForDoctor($myDoctorName, $tab === 'cls');
        $clsAssignmentCount = 0;
        foreach ($clsAssignments as $ca) {
            if (empty($ca['is_done'])) {
                $clsAssignmentCount++;
            }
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
            $appItem['resume_action'] = 'patientInfo';
            if ($eid > 0) {
                $appItem['ordered_services'] = Database::fetchAll(
                    "SELECT d.ten_dich_vu_ky_thuat AS name, c.ma_buong_thuc_hien AS room, c.trang_thai_thuc_hien AS status
                     FROM chi_dinh_dich_vu c
                     JOIN danh_muc_dich_vu d ON d.ma_dich_vu_id = c.ma_dich_vu_id
                     WHERE c.ma_benh_an_id = ? AND c.trang_thai_thuc_hien <> 'DA_HUY'
                     ORDER BY c.ma_chi_dinh_id DESC LIMIT 6",
                    [$eid]
                );
                $appItem['resume_action'] = $this->resumeActionForEmr($eid, (string)($appItem['status'] ?? 'waiting'));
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
            'clsAssignments' => $clsAssignments,
            'clsAssignmentCount' => $clsAssignmentCount,
            'waitingCount' => $waitingCount,
            'completedCount' => $completedCount,
            'cancelledCount' => $cancelledCount,
            'totalCount' => $totalCount,
            'perPage' => $perPage,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalFiltered' => $totalFiltered,
            'sttStart' => $sttStart,
            'todayAttendance' => null,
            'needsAttendanceCheckIn' => false,
            'syncTick' => WorkflowStore::getSyncTick(),
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
        ]);
    }

    /**
     * Bác sĩ bấm "Tiếp tục khám" phải quay lại đúng bước đang dở: ưu tiên bước đã lưu trong
     * bản nháp, nếu chưa có thì suy ra từ trạng thái ca (đang khám / chờ CLS => Bước 2).
     */
    private function resumeActionForEmr(int $emrId, string $status): string
    {
        $map = [1 => 'patientInfo', 2 => 'examinationRecord', 3 => 'prescription'];
        $raw = Database::fetchValue("SELECT du_thao_kham_benh FROM benh_an_dien_tu_emr WHERE ma_benh_an_id = ?", [$emrId]);
        $draft = json_decode((string)$raw, true);
        if (is_array($draft)) {
            $lastStep = (int)($draft['last_step'] ?? 0);
            if (isset($map[$lastStep])) {
                return $map[$lastStep];
            }
            // Bản nháp cũ chưa ghi last_step: có thuốc là đang ở bước kê đơn
            if (!empty($draft['medications'])) {
                return 'prescription';
            }
            $hasStep2Data = !empty($draft['services']) || !empty($draft['cls_items'])
                || trim((string)($draft['diagnosis'] ?? '')) !== ''
                || trim((string)($draft['clinical_symptoms'] ?? '')) !== '';
            if ($hasStep2Data) {
                return 'examinationRecord';
            }
        }
        return in_array($status, ['in_progress', 'waiting_results', 'ready_results'], true)
            ? 'examinationRecord'
            : 'patientInfo';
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
                'doctor' => $clsItems[$srvId]['doctor'] ?? '',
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
            'dynamicVitals' => [],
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
            $isAutosave = !empty($_POST['_autosave']);
            $patientId = (int)($_POST['patient_id'] ?? 1);
            $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
            $patient = ClinicService::getPatientById($patientId, $emrId);
            if ($isAutosave && (empty($patient) || !empty($patient['cancelled_by_staff']))) {
                jsonResponse(['success' => false, 'message' => 'Ca khám đã bị hủy lượt.'], 422);
            }
            $this->guardCancelledCase($patient);
            $emrId = (int)($patient['emr_id'] ?? $emrId);
            $emrParam = $emrId > 0 ? '&emr_id=' . $emrId : '';
            if (ClinicService::isEmrLocked($emrId)) {
                if ($isAutosave) {
                    jsonResponse(['success' => false, 'message' => 'Bệnh án đã khóa, không thể lưu thêm.'], 422);
                }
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
            if (isset($_POST['service_doctors']) && is_array($_POST['service_doctors'])) {
                $draft['service_doctors'] = $this->sanitizeClsDoctors($_POST['service_doctors']);
            }
            if (isset($_POST['supplies'])) {
                $savedSupplies = [];
                foreach ($_POST['supplies'] as $supKey => $supVal) {
                    if (is_array($supVal)) {
                        $q = (int)($supVal['qty'] ?? 0);
                        if ($q > 0) {
                            $savedSupplies[(int)$supKey] = $q;
                        }
                    } elseif (is_numeric($supVal)) {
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
                $clsDoctors = (array)($draft['service_doctors'] ?? []);
                $newCls = [];
                $hasWaitingTransfer = false;
                foreach ($selIds as $sid) {
                    $rm = $draft['service_rooms'][$sid] ?? 'Tại chỗ (' . $docRoomCode . ')';
                    $assignedDoc = trim((string)($clsDoctors[$sid] ?? ''));
                    if (isset($prevCls[$sid]) && ($prevCls[$sid]['status'] ?? '') === 'done') {
                        $newCls[$sid] = $prevCls[$sid];
                        $newCls[$sid]['room'] = $rm;
                        $newCls[$sid]['doctor'] = $prevCls[$sid]['doctor'] ?? $assignedDoc;
                    } elseif ($assignedDoc !== '') {
                        // Nhờ bác sĩ khác trực tiếp khám dịch vụ này: chờ tới khi bác sĩ đó trả kết quả
                        $hasWaitingTransfer = true;
                        $newCls[$sid] = [
                            'status' => 'waiting',
                            'result' => '',
                            'note' => $prevCls[$sid]['note'] ?? '',
                            'updated_by' => '',
                            'room' => $rm,
                            'doctor' => $assignedDoc,
                        ];
                    } elseif ($isLocal($rm)) {
                        $newCls[$sid] = [
                            'status' => 'done',
                            'result' => $prevCls[$sid]['result'] ?? ('Thực hiện tại chỗ (' . $docRoomCode . ').'),
                            'note' => $prevCls[$sid]['note'] ?? '',
                            'updated_by' => $currentStaff['full_name'] ?? 'Bác sĩ khám',
                            'room' => $rm,
                            'doctor' => '',
                        ];
                    } else {
                        $hasWaitingTransfer = true;
                        $newCls[$sid] = [
                            'status' => 'waiting',
                            'result' => '',
                            'note' => $prevCls[$sid]['note'] ?? '',
                            'updated_by' => '',
                            'room' => $rm,
                            'doctor' => '',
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

            if ($isAutosave) {
                // Tự lưu nền: chỉ ghi nháp, không đổi bước và không đụng trạng thái điều hướng
                $draft['last_step'] = 2;
                ClinicService::saveActiveConsultation($patientId, $draft);
                jsonResponse(['success' => true, 'saved_at' => date('H:i')]);
            }
            $target = in_array($nextStep, ['patientInfo', 'examinationRecord', 'prescription'], true) ? $nextStep : 'examinationRecord';
            $draft['last_step'] = $target === 'prescription' ? 3 : ($target === 'patientInfo' ? 1 : 2);
            ClinicService::saveActiveConsultation($patientId, $draft);
            $savedMsg = (($_POST['save_mode'] ?? '') === 'draft') ? '&msg=draft_saved' : '';
            header("Location: index.php?page=doctor&action={$target}&patient_id={$patientId}{$emrParam}{$savedMsg}");
            exit;
        }
    }

    /**
     * Lọc danh sách "nhờ bác sĩ khác làm CLS" gửi lên từ form: chỉ nhận bác sĩ có thật,
     * đang trực hôm nay và không phải chính bác sĩ đang khám.
     *
     * @return array<int,string> [service_id => tên bác sĩ chuẩn hóa]
     */
    private function sanitizeClsDoctors(array $raw): array
    {
        $currentDoctor = ClinicService::currentDoctorName();
        $todayIso = date('Y-m-d');
        $nowTime = date('H:i');
        $out = [];
        foreach ($raw as $sidKey => $docName) {
            $sid = (int)$sidKey;
            $name = trim((string)$docName);
            if ($sid <= 0 || $name === '') {
                continue;
            }
            if ($currentDoctor !== '' && ClinicService::isSameDoctor($name, $currentDoctor)) {
                continue;
            }
            foreach (DoctorModel::all() as $d) {
                if (!ClinicService::isSameDoctor((string)$d['name'], $name)) {
                    continue;
                }
                if (!DoctorModel::isDoctorOffOnDate($d, $todayIso, $nowTime)) {
                    $out[$sid] = (string)$d['name'];
                }
                break;
            }
        }
        return $out;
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

        $clinicalSymptoms = trim((string)($_POST['clinical_symptoms'] ?? ($draft['clinical_symptoms'] ?? ($patient['clinical_symptoms'] ?? ''))));
        $diagnosis = trim((string)($_POST['diagnosis'] ?? ($draft['diagnosis'] ?? '')));
        $services = $_POST['services'] ?? $draft['services'] ?? [];
        $supplies = $_POST['supplies'] ?? $draft['supplies'] ?? [];
        $supplies = ClinicService::enforceSuppliesForServices(array_map('intval', (array)$services), (array)$supplies);
        $medications = $_POST['medications'] ?? $draft['medications'] ?? [];
        $validMedsInput = array_values(array_filter(
            (array)$medications,
            static fn($m) => is_array($m) && trim((string)($m['name'] ?? '')) !== ''
        ));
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
            'clinical_symptoms' => $clinicalSymptoms,
            'diagnosis' => $diagnosis,
            'medications' => $validMedsInput,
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

        $emrParam = $ownEmrIdCheck > 0 ? '&emr_id=' . $ownEmrIdCheck : '';
        // Quy định bắt buộc hoàn tất thủ tục Bước 2 (triệu chứng + chẩn đoán) & CLS & Kê đơn trước khi kết thúc ca
        if ($clinicalSymptoms === '' || $diagnosis === '') {
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&err=incomplete_exam");
            exit;
        }

        $pendingCls = $this->getPendingClsServices($patientId, $mergedDraft, $patient);
        if (!empty($pendingCls)) {
            $_SESSION['doctor_cls_pending_names'][$patientId] = array_column($pendingCls, 'name');
            header("Location: index.php?page=doctor&action=examinationRecord&patient_id={$patientId}{$emrParam}&msg=cls_pending");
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
                'usage' => $usage,
                'note' => $note,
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

        $docProfile = ClinicService::resolveDoctorProfile($doctorName);
        $followUpAppointmentId = '';
        $followUpDate = !$isNoFollowUp ? $this->parseFollowUpDate($followUp, $followUpDateRaw) : null;
        $followUpTime = (!$isNoFollowUp && $followUpDate !== null)
            ? ($followUpTimePicked !== '' ? $followUpTimePicked : AppointmentModel::findFirstAvailableSlot($docProfile['name'], $followUpDate, $followUpPeriod))
            : '';

        $docNoteVal = trim((string)($_POST['doctor_note'] ?? ($draft['doctor_note'] ?? ($patient['doctor_note'] ?? ''))));
        $symVal = $clinicalSymptoms;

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
            'follow_up' => $followUpDate ?: ($isNoFollowUp ? 'Không hẹn tái khám' : $followUp),
            'follow_up_date' => $followUpDate ?? '',
            'follow_up_time' => $followUpTime,
            'follow_up_slot' => $followUpSlotRaw,
            'follow_up_period' => $followUpPeriod,
            'follow_up_appointment_id' => $followUpAppointmentId,
            'advice' => $advice,
            'finished_at' => date('H:i d/m/Y'),
        ]);
        // Lịch tái khám chỉ được tạo & hiển thị vào tài khoản Khách hàng SAU KHI thanh toán hóa đơn hoàn tất.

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
        // Vật tư tiêu hao đi kèm không tính tiền và không đưa vào hóa đơn (chỉ hiển thị dịch vụ & đơn thuốc)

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
            // Ca nhiều bác sĩ: hóa đơn trước đó có thể đã được tạo rời rạc cho BẤT KỲ bệnh án nào trong
            // cùng nhóm (vd: quầy mở phiếu thanh toán trước khi đủ bác sĩ hoàn tất), không chỉ bệnh án
            // của riêng bác sĩ đang chốt ca này. Phải dò theo toàn bộ nhóm để gộp đúng, tránh phát sinh
            // hóa đơn thứ hai hoặc để sót tiền khám của bác sĩ đã chốt trước đó.
            $candidateEmrIds = [$ownEmrId];
            if ($visitGroup !== '') {
                foreach (ClinicService::getVisitGroupEmrs($visitGroup) as $ge) {
                    $candidateEmrIds[] = (int)$ge['ma_benh_an_id'];
                }
            }
            $candidateEmrIds = array_values(array_unique(array_filter($candidateEmrIds, fn($i) => $i > 0)));
            if (!empty($candidateEmrIds)) {
                foreach (InvoiceModel::all(['status' => 'pending']) as $inv) {
                    if (in_array((int)($inv['emr_id'] ?? 0), $candidateEmrIds, true)) {
                        $existingPendingInv = $inv;
                        break;
                    }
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
                'visit_group' => $visitGroup,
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
     * Bác sĩ phát hiện bệnh ngoài chuyên khoa của mình: chuyển hẳn hồ sơ bệnh nhi sang
     * bác sĩ khác. Bác sĩ nhận thấy bé trong danh sách khám của mình, quầy Lễ tân được
     * cập nhật trạng thái, và tiền khám tính cho bác sĩ nhận (bác sĩ chuyển đi không tính).
     */
    public function transferToDoctor()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $targetDoctor = trim($_POST['doctor'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        $patient = ClinicService::getPatientById($patientId, $emrId);
        if (empty($patient) || !empty($patient['cancelled_by_staff'])) {
            jsonResponse(['success' => false, 'message' => 'Ca khám này đã bị hủy lượt tại quầy Tiếp nhận.'], 422);
        }
        $currentDoctor = ClinicService::currentDoctorName();
        $res = ClinicService::transferCaseToDoctor($patientId, $emrId, $targetDoctor, $reason, $currentDoctor);
        if (empty($res['ok'])) {
            jsonResponse(['success' => false, 'code' => $res['code'] ?? 'LOI', 'message' => $res['error'] ?? 'Không chuyển được bác sĩ.'], 422);
        }

        $targetProf = $res['doctor'];
        $patientName = $patient['patient_name'] ?? 'Bệnh nhi';
        $phone = $patient['phone'] ?? getActiveCustomerPhone();

        NotificationModel::create([
            'title' => 'Chuyển bác sĩ khám cho bé ' . $patientName,
            'content' => $currentDoctor . ' đã chuyển bé sang ' . $targetProf['name'] . ' tại ' . $targetProf['room']
                . '. Lý do: ' . $reason . '. Tiền khám được tính theo bác sĩ tiếp nhận.',
            'channel' => 'Website',
            'phone' => $phone,
        ]);
        NotificationModel::create([
            'title' => 'Bé ' . $patientName . ' đã đổi bác sĩ phụ trách',
            'content' => 'Ca khám chuyển từ ' . $currentDoctor . ' sang ' . $targetProf['name'] . ' (' . $targetProf['room'] . '). Lý do: ' . $reason,
            'channel' => 'Hệ thống',
            'role_target' => 'NHAN_VIEN',
        ]);

        // Bác sĩ chuyển đi không còn giữ ca này nữa
        $this->syncDoctorStatus('available');
        unset($_SESSION['doctor_active_emr'][$patientId]);

        jsonResponse([
            'success' => true,
            'message' => 'Đã chuyển bé ' . $patientName . ' sang ' . $targetProf['name'] . ' (' . $targetProf['room'] . '). Tiền khám sẽ tính cho bác sĩ tiếp nhận.',
            'data' => ['emr_id' => $res['emr_id'] ?? 0, 'doctor' => $targetProf['name']],
        ]);
    }

    /**
     * Giao (hoặc thu hồi) một dịch vụ CLS cho bác sĩ khác ngay tại mục Theo dõi CLS.
     * Gửi doctor rỗng = thu hồi về tự thực hiện.
     */
    public function assignClsDoctor()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $emrId = (int)($_POST['emr_id'] ?? $_SESSION['doctor_active_emr'][$patientId] ?? 0);
        $srvId = (int)($_POST['srv_id'] ?? 0);
        $doctorName = trim((string)($_POST['doctor'] ?? ''));

        $patient = ClinicService::getPatientById($patientId, $emrId);
        if (empty($patient) || !empty($patient['cancelled_by_staff'])) {
            jsonResponse(['success' => false, 'message' => 'Ca khám này đã bị hủy lượt tại quầy Tiếp nhận.'], 422);
        }
        $emrId = (int)($patient['emr_id'] ?? $emrId);
        if (ClinicService::isEmrLocked($emrId)) {
            jsonResponse(['success' => false, 'message' => 'Bệnh án đã hoàn tất và khóa, không thể đổi bác sĩ thực hiện.'], 422);
        }
        if ($srvId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Thiếu dịch vụ cần chuyển.'], 422);
        }

        $draft = ClinicService::getActiveConsultation($patientId, $emrId) ?? [];
        $draft['emr_id'] = $emrId;
        $item = (array)($draft['cls_items'][$srvId] ?? []);
        if (($item['status'] ?? '') === 'done' && trim((string)($item['doctor'] ?? '')) !== '') {
            jsonResponse(['success' => false, 'message' => 'Dịch vụ này đã được bác sĩ khác khám xong, không thể chuyển lại.'], 422);
        }

        $currentStaff = ClinicService::getCurrentStaff();
        $docRoomCode = trim((string)($currentStaff['default_room'] ?? 'PK101')) ?: 'PK101';
        $assigned = '';
        if ($doctorName !== '') {
            $clean = $this->sanitizeClsDoctors([$srvId => $doctorName]);
            $assigned = (string)($clean[$srvId] ?? '');
            if ($assigned === '') {
                jsonResponse(['success' => false, 'message' => 'Bác sĩ không hợp lệ: không tồn tại, đang nghỉ ca, hoặc chính là bạn.'], 422);
            }
        }

        // Gộp các dịch vụ đang tick ở form (có thể chưa kịp lưu) để không làm mất lựa chọn của bác sĩ
        $services = array_map('intval', (array)($draft['services'] ?? []));
        foreach ((array)($_POST['services'] ?? []) as $postedSid) {
            $postedSid = (int)$postedSid;
            if ($postedSid > 0 && !in_array($postedSid, $services, true)) {
                $services[] = $postedSid;
            }
        }
        if (!in_array($srvId, $services, true)) {
            $services[] = $srvId;
        }
        $draft['services'] = $services;
        // Dịch vụ mới tick nhưng chưa có trạng thái: mặc định bác sĩ hiện tại tự thực hiện
        foreach ($services as $otherSid) {
            if ($otherSid !== $srvId && !isset($draft['cls_items'][$otherSid])) {
                $draft['cls_items'][$otherSid] = [
                    'status' => 'done',
                    'result' => 'Thực hiện tại chỗ (' . $docRoomCode . ').',
                    'note' => '',
                    'updated_by' => $currentStaff['full_name'] ?? 'Bác sĩ khám',
                    'room' => 'Tại chỗ (' . $docRoomCode . ')',
                    'doctor' => '',
                ];
            }
        }
        $draft['service_doctors'] = (array)($draft['service_doctors'] ?? []);
        if ($assigned !== '') {
            $draft['service_doctors'][$srvId] = $assigned;
            $draft['cls_items'][$srvId] = [
                'status' => 'waiting',
                'result' => '',
                'note' => $item['note'] ?? '',
                'updated_by' => '',
                'room' => $item['room'] ?? ('Tại chỗ (' . $docRoomCode . ')'),
                'doctor' => $assigned,
            ];
        } else {
            unset($draft['service_doctors'][$srvId]);
            $draft['cls_items'][$srvId] = [
                'status' => 'done',
                'result' => $item['result'] ?? ('Thực hiện tại chỗ (' . $docRoomCode . ').'),
                'note' => $item['note'] ?? '',
                'updated_by' => $currentStaff['full_name'] ?? 'Bác sĩ khám',
                'room' => $item['room'] ?? ('Tại chỗ (' . $docRoomCode . ')'),
                'doctor' => '',
            ];
        }
        ClinicService::saveActiveConsultation($patientId, $draft);

        $hasWaiting = false;
        foreach ((array)$draft['cls_items'] as $it) {
            if (($it['status'] ?? '') !== 'done') {
                $hasWaiting = true;
                break;
            }
        }
        ClinicService::updateAppointmentStatus($patientId, $hasWaiting ? 'waiting_results' : 'ready_results', null, $emrId);

        if ($assigned !== '') {
            NotificationModel::create([
                'title' => 'Có dịch vụ CLS cần bạn thực hiện — bé ' . ($patient['patient_name'] ?? ''),
                'content' => ClinicService::currentDoctorName() . ' nhờ ' . $assigned . ' khám dịch vụ CLS cho bé. Xem tại mục "Khám CLS" trong danh sách ca khám.',
                'channel' => 'Hệ thống',
                'role_target' => 'BAC_SI',
            ]);
        }
        WorkflowStore::bumpSyncTick('cls_assignment_changed');

        jsonResponse([
            'success' => true,
            'message' => $assigned !== ''
                ? 'Đã chuyển dịch vụ cho ' . $assigned . '. Kết quả sẽ trả về mục Theo dõi CLS khi bác sĩ khám xong.'
                : 'Đã thu hồi dịch vụ về tự thực hiện.',
        ]);
    }

    /**
     * Màn hình Khám CLS: bác sĩ được nhờ thực hiện dịch vụ CLS chỉ nhập Chẩn đoán & Ghi chú,
     * không mở bệnh án riêng nên không phát sinh tiền khám cho bác sĩ này.
     */
    public function clsExam()
    {
        $orderId = (int)($_GET['order_id'] ?? 0);
        $doctorName = ClinicService::currentDoctorName();
        $assignment = ClinicService::findClsAssignment($orderId, $doctorName);
        if (!$assignment) {
            header('Location: index.php?page=doctor&action=dashboard&tab=cls&err=cls_assignment_missing');
            exit;
        }
        renderDashboard('doctor', 'cls_exam', [
            'pageTitle' => 'Khám CLS: ' . $assignment['service_name'] . ' — ' . $assignment['patient_name'],
            'assignment' => $assignment,
            'isLocked' => !empty($assignment['is_done']) || ClinicService::isEmrLocked((int)$assignment['emr_id']),
            'msg' => $_GET['msg'] ?? null,
            'err' => $_GET['err'] ?? null,
        ]);
    }

    /** Kết thúc khám CLS: trả Chẩn đoán + Ghi chú về đúng bác sĩ đã chỉ định dịch vụ. */
    public function finishClsExam()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=doctor&action=dashboard&tab=cls');
            exit;
        }
        $orderId = (int)($_POST['order_id'] ?? 0);
        $diagnosis = trim((string)($_POST['diagnosis'] ?? ''));
        $note = trim((string)($_POST['cls_note'] ?? ''));
        $staff = ClinicService::getCurrentStaff();
        $performer = ClinicService::currentDoctorName() ?: (string)($staff['full_name'] ?? 'Bác sĩ thực hiện');

        $res = ClinicService::completeClsAssignment($orderId, $diagnosis, $note, $performer);
        if (empty($res['ok'])) {
            $code = $res['code'] ?? 'LOI';
            $errKey = match ($code) {
                'THIEU_CHAN_DOAN' => 'cls_need_diagnosis',
                'DA_TRA_KQ' => 'cls_already_done',
                'EMR_DA_KHOA' => 'emr_locked',
                default => 'cls_assignment_missing',
            };
            $back = ($code === 'KHONG_TIM_THAY')
                ? 'index.php?page=doctor&action=dashboard&tab=cls'
                : 'index.php?page=doctor&action=clsExam&order_id=' . $orderId;
            header('Location: ' . $back . '&err=' . $errKey);
            exit;
        }

        $a = $res['assignment'];
        NotificationModel::create([
            'title' => 'Đã có kết quả CLS: ' . $a['service_name'] . ' — bé ' . $a['patient_name'],
            'content' => $performer . ' đã khám xong dịch vụ "' . $a['service_name'] . '" cho bé ' . $a['patient_name']
                . '. Chẩn đoán: ' . $diagnosis . ($note !== '' ? '. Ghi chú: ' . $note : '') . '.',
            'channel' => 'Hệ thống',
            'role_target' => 'BAC_SI',
        ]);

        header('Location: index.php?page=doctor&action=dashboard&tab=cls&msg=cls_exam_done');
        exit;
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
                if (is_array($sv)) {
                    $q = (int)($sv['qty'] ?? 0);
                    if ($q > 0) $savedSupplies[(int)$sk] = $q;
                } elseif (is_numeric($sv)) {
                    $savedSupplies[(int)$sv] = 1;
                }
            }
            $draft['supplies'] = ClinicService::enforceSuppliesForServices($selectedServices, $savedSupplies);
            if (isset($_POST['service_rooms']) && is_array($_POST['service_rooms'])) {
                foreach ($_POST['service_rooms'] as $sidK => $rm) {
                    $draft['service_rooms'][(int)$sidK] = trim((string)$rm);
                }
            }
            if (isset($_POST['service_doctors']) && is_array($_POST['service_doctors'])) {
                $draft['service_doctors'] = $this->sanitizeClsDoctors($_POST['service_doctors']);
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
        $postedDoctors = (array)($draft['service_doctors'] ?? []);
        $prevClsItems = (array)($draft['cls_items'] ?? []);
        $clsItems = [];
        $roomGroups = [];
        $hasTransfer = false;
        $transferRooms = [];
        $assignedDoctors = [];

        foreach ($selectedServices as $sid) {
            $rawRoom = $postedRooms[$sid] ?? $localRoomLabel;
            $assignedDoc = trim((string)($postedDoctors[$sid] ?? ''));
            if (($prevClsItems[$sid]['status'] ?? '') === 'done') {
                // Giữ nguyên kết quả đã có, không chỉ định lại gây mất dữ liệu đã trả về
                $clsItems[$sid] = array_merge($prevClsItems[$sid], ['room' => $rawRoom]);
            } elseif ($assignedDoc !== '') {
                $hasTransfer = true;
                $assignedDoctors[$assignedDoc] = true;
                $clsItems[$sid] = ['status' => 'waiting', 'result' => '', 'note' => $prevClsItems[$sid]['note'] ?? '', 'updated_by' => '', 'room' => $rawRoom, 'doctor' => $assignedDoc];
            } elseif (!$isLocal($rawRoom)) {
                $hasTransfer = true;
                $transferRooms[$rawRoom] = true;
                $roomGroups[$rawRoom]['room'] = $rawRoom;
                $roomGroups[$rawRoom]['service_ids'][] = $sid;
                $clsItems[$sid] = ['status' => 'waiting', 'result' => '', 'updated_by' => '', 'room' => $rawRoom, 'doctor' => ''];
            } else {
                $clsItems[$sid] = ['status' => 'done', 'result' => 'Thực hiện tại chỗ (' . $docRoomCode . ').', 'updated_by' => $localDoctorLabel, 'room' => $localRoomLabel, 'doctor' => ''];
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
            $targets = array_merge(array_keys($transferRooms), array_keys($assignedDoctors));
            NotificationModel::create([
                'title' => 'Chỉ định cận lâm sàng cho bé ' . ($patient['patient_name'] ?? ''),
                'content' => 'Bác sĩ đã gửi yêu cầu tới: ' . implode(', ', $targets) . '.',
                'channel' => 'Website',
                'phone' => $patient['phone'] ?? getActiveCustomerPhone(),
            ]);
            if (!empty($assignedDoctors)) {
                NotificationModel::create([
                    'title' => 'Có dịch vụ CLS cần bạn thực hiện — bé ' . ($patient['patient_name'] ?? ''),
                    'content' => ClinicService::currentDoctorName() . ' nhờ ' . implode(', ', array_keys($assignedDoctors))
                        . ' khám dịch vụ CLS cho bé. Xem tại mục "Khám CLS" trong danh sách ca khám.',
                    'channel' => 'Hệ thống',
                    'role_target' => 'BAC_SI',
                ]);
            }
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
                    'doctor' => $prev['doctor'] ?? '',
                ];
            }
            $draft['services'] = $selectedServices;
            $draft['cls_items'] = $clsItems;
            // Dịch vụ đang nhờ bác sĩ khác khám vẫn còn chờ thì ca chưa thể coi là đã đủ kết quả
            $stillWaiting = false;
            foreach ($clsItems as $it) {
                if (($it['status'] ?? '') !== 'done') {
                    $stillWaiting = true;
                    break;
                }
            }
            $draft['cls_status'] = $stillWaiting ? ['lab' => 'waiting', 'procedure' => 'waiting'] : ['lab' => 'done', 'procedure' => 'done'];
            ClinicService::saveActiveConsultation($patientId, $draft);
            ClinicService::updateAppointmentStatus($patientId, $stillWaiting ? 'waiting_results' : 'ready_results', null, $emrId);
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
