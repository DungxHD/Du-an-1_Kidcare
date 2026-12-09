<?php
/**
 * CustomerController - Cổng Phụ Huynh KidCare (100% SQL PDO, hỗ trợ đa tài khoản khách hàng).
 */
class CustomerController
{
    private function phone(): string
    {
        return getActiveCustomerPhone();
    }

    private function aiSessionKey(): string
    {
        return 'cust_' . $this->phone();
    }

    private function getPageTitle(string $action): string
    {
        $titles = [
            'account' => 'Tài khoản Phụ huynh',
            'children' => 'Hồ sơ Bệnh nhi & Sổ tiêm chủng',
            'medical_records' => 'Bệnh án Điện tử & Đơn thuốc',
            'payments' => 'Hóa đơn & Thanh toán VietQR',
            'ai_assistant' => 'Trợ lý Nhi khoa KidBot AI',
            'feedback' => 'Đánh giá & Hòm thư Khiếu nại',
        ];
        return $titles[$action] ?? 'Cổng Phụ huynh KidCare';
    }

    private function toVnDate($date): string
    {
        return ClinicService::toVnDate((string)$date);
    }

    private function ownsChild($id): ?array
    {
        foreach (PatientModel::childrenOf($this->phone()) as $c) {
            if ((string)$c['id'] === (string)$id) {
                return $c;
            }
        }
        return null;
    }

    private function deriveNotifMeta(array $n): array
    {
        $haystack = mb_strtolower(($n['title'] ?? '') . ' ' . ($n['content'] ?? ''), 'UTF-8');
        if (str_contains($haystack, 'lịch') || str_contains($haystack, 'hẹn') || str_contains($haystack, 'tái khám')) {
            return ['category' => 'appointment', 'icon' => 'calendar-check', 'color' => 'primary', 'action_url' => 'index.php?page=customer&action=home_appointments', 'action_label' => 'Xem chi tiết lịch hẹn'];
        }
        if (str_contains($haystack, 'kết quả') || str_contains($haystack, 'test') || str_contains($haystack, 'bệnh án')) {
            return ['category' => 'result', 'icon' => 'flask-conical', 'color' => 'danger', 'action_url' => 'index.php?page=customer&action=medical_records', 'action_label' => 'Xem kết quả & Đơn thuốc'];
        }
        if (str_contains($haystack, 'hóa đơn') || str_contains($haystack, 'thanh toán') || str_contains($haystack, 'viện phí')) {
            return ['category' => 'payment', 'icon' => 'receipt', 'color' => 'success', 'action_url' => 'index.php?page=customer&action=payments', 'action_label' => 'Xem hóa đơn'];
        }
        if (str_contains($haystack, 'thuốc') || str_contains($haystack, 'dược')) {
            return ['category' => 'medicine', 'icon' => 'pill', 'color' => 'warning', 'action_url' => 'index.php?page=customer&action=medical_records', 'action_label' => 'Xem đơn thuốc'];
        }
        return ['category' => 'system', 'icon' => 'bell', 'color' => 'info', 'action_url' => 'index.php?page=customer&action=home_notifications', 'action_label' => 'Xem thêm'];
    }

    private function aiReply(string $message): array
    {
        $ruleResult = $this->aiReplyRuleBased($message);
        if ($ruleResult['matched']) {
            return $ruleResult;
        }
        if (defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '' && function_exists('openAIChatCompletion')) {
            $systemPrompt = 'Bạn là Trợ lý ảo của phòng khám Nhi khoa KidCare. Giúp phụ huynh tìm hiểu triệu chứng của bé, '
                . 'gợi ý chuyên khoa/bác sĩ phù hợp và hướng dẫn quy trình đặt lịch khám. Trả lời ngắn gọn, thân thiện, xưng "em", gọi "anh/chị". '
                . 'Luôn nhắc rõ bạn không thay thế chẩn đoán của bác sĩ và cảnh báo dấu hiệu nặng cần đi khám ngay.';
            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach (ClinicService::getAiChatHistory($this->aiSessionKey()) as $h) {
                $messages[] = ['role' => ($h['role'] ?? 'user') === 'user' ? 'user' : 'assistant', 'content' => $h['message'] ?? ''];
            }
            $messages[] = ['role' => 'user', 'content' => $message];
            $reply = openAIChatCompletion($messages);
            if ($reply !== null && $reply !== '') {
                return ['reply' => $reply, 'actions' => $ruleResult['actions']];
            }
        }
        return $ruleResult;
    }

    private function aiReplyRuleBased(string $message): array
    {
        $text = mb_strtolower(trim($message), 'UTF-8');
        $bookingActions = [
            ['type' => 'self_booking', 'label' => 'Tự đặt lịch khám', 'url' => 'index.php?page=customer&action=booking'],
            ['type' => 'ai_booking', 'label' => 'Để AI đặt lịch giúp', 'trigger' => 'ai_booking_start'],
        ];
        if ($text === '') {
            return ['reply' => 'Dạ anh/chị vui lòng nhập triệu chứng hoặc câu hỏi để em hỗ trợ nhé.', 'actions' => null, 'matched' => true];
        }
        if (str_contains($text, 'mở cửa') || str_contains($text, 'giờ làm việc') || str_contains($text, 'mấy giờ')) {
            return ['reply' => 'Dạ phòng khám KidCare làm việc từ 07:30 đến 20:30 tất cả các ngày trong tuần, kể cả Thứ Bảy & Chủ Nhật. Anh/chị nên đặt lịch trước để được ưu tiên vào khám ngay không phải chờ lâu ạ.', 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($text, 'sốt')) {
            return ['reply' => 'Dạ khi bé sốt ≥ 38.5°C, anh/chị có thể cho bé uống Paracetamol liều chuẩn 10-15 mg/kg/lần (cách 4-6 giờ), chườm ấm và bù nước. Nếu sốt cao liên tục > 48h, li bì, thở nhanh hoặc co giật cần đưa bé khám ngay với PGS.TS.BS Nguyễn Thị Thanh Hà (Nhi Tổng Quát).', 'actions' => $bookingActions, 'matched' => true];
        }
        if (preg_match('/\bho\b/u', $text) || str_contains($text, 'ho đờm') || str_contains($text, 'khò khè')) {
            return ['reply' => 'Dạ với triệu chứng ho/khò khè, anh/chị nên theo dõi nhịp thở và dấu hiệu rút lõm lồng ngực của bé. ThS.BS Trần Quốc Bảo (Hô hấp & Dinh dưỡng) sẽ giúp thăm khám phổi & nội soi mũi họng nhẹ nhàng cho bé.', 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($text, 'tiêu chảy') || str_contains($text, 'nôn') || str_contains($text, 'đau bụng')) {
            return ['reply' => 'Dạ với triệu chứng tiêu hóa (tiêu chảy/nôn/đau bụng), anh/chị cho bé uống Oresol pha đúng tỷ lệ từng ngụm nhỏ để chống mất nước và tránh đồ nhiều dầu mỡ. Nếu bé đi phân lỏng > 6 lần/ngày hoặc sốt cao, vui lòng đặt lịch khám sớm ạ.', 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($text, 'đặt lịch') || str_contains($text, 'lịch khám') || str_contains($text, 'đặt hẹn')) {
            return ['reply' => 'Dạ anh/chị có thể chọn "Tự đặt lịch khám" để tự chọn khung giờ 15 phút, hoặc nhấn "Để AI đặt lịch giúp" ngay bên dưới nhé!', 'actions' => $bookingActions, 'matched' => true];
        }
        return [
            'reply' => 'Dạ em đã ghi nhận triệu chứng: "' . htmlspecialchars($message) . '". Để chẩn đoán chính xác và an toàn cho bé, anh/chị có thể đặt lịch khám trực tuyến ngay trên hệ thống ạ.',
            'actions' => $bookingActions,
            'matched' => false,
        ];
    }

    private function parseAiDate(string $text): ?string
    {
        $t = mb_strtolower(trim($text), 'UTF-8');
        if ($t === 'hôm nay' || $t === 'hom nay') return date('d/m/Y');
        if ($t === 'ngày mai' || $t === 'ngay mai') return date('d/m/Y', strtotime('+1 day'));
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $t, $m)) {
            $c = sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
            $d = DateTime::createFromFormat('d/m/Y', $c);
            return ($d && $d->format('d/m/Y') === $c) ? $c : null;
        }
        return null;
    }

    private function parseAiTime(string $text): ?string
    {
        $min = WorkflowStore::parseTimeToMinutes($text);
        if ($min === null) {
            return null;
        }
        return WorkflowStore::minutesToTime($min);
    }

    private function continueAiBooking(string $message): array
    {
        $state = $_SESSION['ai_booking'];
        $step = $state['step'] ?? '';
        $text = trim($message);

        switch ($step) {
            case 'child':
                $children = $state['children'] ?? [];
                $idx = ctype_digit($text) ? ((int)$text - 1) : -1;
                if ($text === '0') {
                    $state['data']['child_id'] = 0;
                    $state['data']['child_name'] = 'Chưa có thông tin bé';
                    $state['data']['allow_placeholder'] = true;
                } elseif ($idx >= 0 && isset($children[$idx])) {
                    $child = $children[$idx];
                    $state['data']['child_id'] = $child['id'];
                    $state['data']['child_name'] = $child['name'];
                    $state['data']['age'] = $child['age'] ?? '';
                } else {
                    return ['reply' => 'Dạ anh/chị vui lòng nhập đúng số thứ tự của bé (hoặc nhập 0 nếu chưa tạo hồ sơ bé) nhé.'];
                }
                $state['step'] = 'reason';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => 'Dạ, ' . ($state['data']['child_name'] === 'Chưa có thông tin bé' ? 'em ghi nhận đặt lịch trước (Lễ tân bổ sung hồ sơ bé tại quầy)' : 'bé ' . $state['data']['child_name']) . '. Anh/chị mô tả triệu chứng hoặc lý do khám giúp em nhé (ví dụ: sốt, ho, kiểm tra định kỳ...).'];

            case 'reason':
                if ($text === '') {
                    return ['reply' => 'Dạ anh/chị vui lòng mô tả ngắn gọn triệu chứng của bé nhé.'];
                }
                $state['data']['reason'] = $text;
                $doctors = DoctorModel::available();
                $state['doctors'] = $doctors;
                $state['step'] = 'doctor';
                $_SESSION['ai_booking'] = $state;
                $lines = ['0. Khám thường (Nhân viên tự sắp xếp bác sĩ phù hợp)'];
                foreach ($doctors as $i => $d) {
                    $lines[] = ($i + 1) . '. ' . $d['name'] . ' — ' . $d['specialty'];
                }
                return ['reply' => "Dạ anh/chị chọn hình thức / bác sĩ khám cho bé nhé (nhập số thứ tự):\n" . implode("\n", $lines)];

            case 'doctor':
                $doctors = $state['doctors'] ?? [];
                if ($text === '0') {
                    $state['data']['doctor_id'] = 0;
                    $state['data']['doctor_name'] = 'Nhân viên tự sắp xếp';
                    $state['data']['appointment_type'] = 'Khám thường';
                } else {
                    $idx = ctype_digit($text) ? ((int)$text - 1) : -1;
                    if ($idx < 0 || !isset($doctors[$idx])) {
                        return ['reply' => 'Dạ anh/chị vui lòng nhập đúng số thứ tự (0 hoặc 1, 2...) nhé.'];
                    }
                    $doc = $doctors[$idx];
                    $state['data']['doctor_id'] = (int)$doc['id'];
                    $state['data']['doctor_name'] = $doc['name'];
                    $state['data']['room'] = $doc['current_room'] ?? 'PK101';
                    $state['data']['appointment_type'] = 'Đích danh BS';
                }
                $state['step'] = 'date';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => 'Dạ anh/chị muốn đặt lịch (' . $state['data']['doctor_name'] . ') vào ngày nào? (gõ "hôm nay", "ngày mai" hoặc dd/mm/yyyy)'];

            case 'date':
                $date = $this->parseAiDate($text);
                if (!$date) {
                    return ['reply' => 'Dạ vui lòng nhập "hôm nay", "ngày mai" hoặc dd/mm/yyyy ạ.'];
                }
                $docInputs = !empty($state['data']['doctor_id']) ? [(int)$state['data']['doctor_id']] : [];
                $sch = WorkflowStore::buildShiftSchedule($date, $docInputs);
                if (!empty($sch['all_shifts_locked'])) {
                    return ['reply' => 'Dạ tất cả các ca đặt trước ngày ' . $date . ' đã bắt đầu hoặc hết giờ. Nếu cần khám ngay anh/chị vui lòng đến trực tiếp quầy Lễ tân hoặc chọn ngày tiếp theo ạ.'];
                }
                $openHints = [];
                foreach ($sch['shifts'] as $sh) {
                    if (!empty($sh['locked'])) {
                        continue;
                    }
                    $availLabels = array_values(array_map(fn($sl) => $sl['time_start'], array_filter($sh['slots'], fn($sl) => !empty($sl['available']))));
                    if (!empty($availLabels)) {
                        $openHints[] = "{$sh['label']}: " . implode(', ', $availLabels);
                    }
                }
                $state['data']['date'] = $date;
                $state['step'] = 'time';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => "Dạ các khung giờ còn trống ngày {$date}:\n" . implode("\n", $openHints) . "\n\nAnh/chị nhập giờ muốn bắt đầu (VD: 08:00, 14:00, 18:00):"];

            case 'time':
                $time = $this->parseAiTime($text);
                if (!$time) {
                    return ['reply' => 'Dạ vui lòng nhập đúng giờ bắt đầu khung khám (VD: 08:00, 09:00, 14:00, 18:00).'];
                }
                $docInputs = !empty($state['data']['doctor_id']) ? [(int)$state['data']['doctor_id']] : [];
                $chk = WorkflowStore::validateAndPlanBookingSlots($state['data']['date'], $time, $docInputs);
                if (empty($chk['ok'])) {
                    return ['reply' => 'Dạ chưa đặt được: ' . ($chk['error'] ?? 'Khung giờ không hợp lệ') . ' Anh/chị vui lòng chọn giờ khác còn trống nhé.'];
                }
                $state['data']['time'] = $time;
                $state['data']['slot_label'] = $chk['slot']['label'];
                $state['step'] = 'confirm';
                $_SESSION['ai_booking'] = $state;
                $d = $state['data'];
                return ['reply' => "Dạ em xác nhận tóm tắt thông tin đặt lịch:\n- Bé: {$d['child_name']}\n- Triệu chứng: {$d['reason']}\n- Hình thức / BS: {$d['doctor_name']}\n- Ngày: {$d['date']} · Khung giờ {$d['slot_label']}\n\nAnh/chị gõ \"xác nhận\" để hoàn tất đặt lịch, hoặc \"hủy\" để dừng."];

            case 'confirm':
                if (!in_array(mb_strtolower($text, 'UTF-8'), ['xác nhận', 'xac nhan', 'đồng ý', 'dong y', 'ok', 'oke', 'yes'], true)) {
                    return ['reply' => 'Dạ anh/chị gõ "xác nhận" để đặt lịch, hoặc "hủy" để dừng nhé.'];
                }
                $d = $state['data'];
                $parent = ProfileModel::customer();
                $docInputs = !empty($d['doctor_id']) ? [(int)$d['doctor_id']] : [];
                $result = AppointmentModel::createBookingGroup([
                    'patient_id' => (int)($d['child_id'] ?? 0),
                    'allow_placeholder' => !empty($d['allow_placeholder']),
                    'patient' => $d['child_name'],
                    'parent_name' => $parent['name'] ?? '',
                    'phone' => $this->phone(),
                    'doctors' => $docInputs,
                    'date' => $d['date'],
                    'time' => $d['time'],
                    'channel_label' => 'KidBot AI',
                    'appointment_type' => $d['appointment_type'] ?? 'Đích danh BS',
                    'reason' => $d['reason'],
                    'notes' => 'Tóm tắt KidBot AI: ' . $d['reason'],
                    'enforce_single_open_rule' => true,
                ]);
                $_SESSION['ai_booking'] = ['active' => false];
                if (!empty($result['conflict'])) {
                    $ex = $result['existing_appointment'];
                    return ['reply' => "Dạ bé {$d['child_name']} hiện đã có lịch hẹn ngày {$ex['date']} ({$ex['slot_label']}). Anh/chị vui lòng vào mục Lịch hẹn để đổi ngày/giờ cho lịch hiện tại giúp em nhé."];
                }
                if (isset($result['error'])) {
                    return ['reply' => 'Dạ rất tiếc: ' . $result['error']];
                }
                return ['reply' => "Dạ lịch hẹn đã có hiệu lực ngay (Trạng thái: Đã đặt lịch)!\n- Bé: {$result['patient']}\n- Ngày: {$result['date']} · Khung {$result['time_range']}\n- Hình thức / BS: {$result['doctor']}\nĐến phòng khám anh/chị chỉ cần đọc Tên bé & SĐT tại quầy Lễ tân trước 10 phút ạ."];
        }
        $_SESSION['ai_booking'] = ['active' => false];
        return ['reply' => 'Dạ có lỗi phiên đặt lịch, anh/chị gõ "đặt lịch" để bắt đầu lại nhé.'];
    }

    public function index() { $this->account(); }

    public function dashboard()
    {
        $this->account();
    }

    public function cancel_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $appt = AppointmentModel::find($id);
        if (!$appt || $appt['phone'] !== $this->phone()) {
            jsonResponse(['error' => 'Không tìm thấy lịch hẹn.'], 404);
        }
        $reason = trim($_POST['reason'] ?? '');
        $result = AppointmentModel::cancel($id, $reason !== '' ? $reason : 'Phụ huynh chủ động hủy lịch', [
            'is_customer' => true,
            'actor' => 'customer',
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'appointment' => $result]);
    }

    public function booking()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $records = ClinicService::getCustomerMedicalRecords($phone);
        $reexams = [];
        foreach ($records as $rec) {
            if (!empty($rec['re_visit']) && $rec['re_visit'] !== 'Không hẹn tái khám') {
                $reexams[] = [
                    'id' => $rec['id'],
                    'patient_id' => $rec['patient_id'] ?? 0,
                    'child_name' => $rec['child_name'],
                    'doctor' => $rec['doctor'],
                    'doctor_id' => $rec['doctor_id'] ?? 0,
                    'room' => $rec['room'],
                    'date' => $rec['re_visit'],
                    'diagnosis' => $rec['diagnosis'],
                    'advice' => $rec['advice'],
                ];
            }
        }
        $allAppts = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($allAppts, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $data = [
            'pageTitle' => 'Đặt lịch khám trực tuyến',
            'parent' => $parent,
            'children' => PatientModel::childrenOf($phone),
            'upcomingAppts' => $upcomingAppts,
            'doctors' => DoctorModel::all(),
            'specialties' => ClinicService::getSpecialties(),
            'services' => ClinicService::getServices(true),
            'settings' => ClinicService::getSettings(),
            'shiftsConfig' => WorkflowStore::getShiftConfig(),
            'hasVisitHistory' => WorkflowStore::hasVisitHistory($phone, (int)($parent['id'] ?? 0)),
            'pastVisits' => $records,
            'reexams' => $reexams,
        ];
        extract($data);
        require VIEW_PATH . '/customer/booking.php';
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

    public function booking_slots()
    {
        $doctorId = trim($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? '');
        $rawDocs = $_GET['doctors'] ?? $_POST['doctors'] ?? [];
        if (is_string($rawDocs)) {
            $rawDocs = array_filter(array_map('trim', explode(',', $rawDocs)));
        }
        if (empty($rawDocs) && $doctorId !== '' && $doctorId !== 'any') {
            $rawDocs = [$doctorId];
        }
        $date = trim($_GET['date'] ?? $_POST['date'] ?? date('Y-m-d'));
        $specialty = trim((string)($_GET['specialty'] ?? $_POST['specialty'] ?? ''));
        $excludeId = (int)($_GET['exclude_id'] ?? $_POST['exclude_id'] ?? 0);

        $schedule = WorkflowStore::buildShiftSchedule($date, (array)$rawDocs, $specialty, $excludeId);
        $flatSlots = [];
        foreach ($schedule['shifts'] as $sh) {
            foreach ($sh['slots'] as $sl) {
                $flatSlots[] = [
                    'time' => $sl['time_start'],
                    'label' => $sl['label'],
                    'shift_key' => $sh['key'],
                    'shift_label' => $sh['label'],
                    'past' => !empty($sh['locked']),
                    'booked' => !empty($sl['disabled']),
                    'reason' => $sl['reason'],
                    'sequential_plan' => $sl['sequential_plan'],
                ];
            }
        }
        jsonResponse(['success' => true, 'slots' => $flatSlots, 'slot_minutes' => $schedule['slot_minutes']] + $schedule);
    }

    public function add_child()
    {
        $parent = ProfileModel::customer();
        $result = PatientModel::create([
            'name' => trim($_POST['name'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'gender' => in_array($_POST['gender'] ?? 'Nam', ['female', 'Nữ', 'NU'], true) ? 'Nữ' : 'Nam',
            'weight' => trim($_POST['weight'] ?? ''),
            'height' => trim($_POST['height'] ?? ''),
            'blood_type' => trim($_POST['blood_type'] ?? ''),
            'national_id' => trim($_POST['national_id'] ?? ''),
            'allergy' => trim($_POST['allergy'] ?? ''),
            'condition' => trim($_POST['condition'] ?? ''),
            'fixed_notes' => trim($_POST['fixed_notes'] ?? ($_POST['notes'] ?? '')),
            'guardian' => trim($_POST['guardian'] ?? '') ?: ($parent['name'] ?? ''),
            'guardian_phone' => $this->phone(),
            'parent_relation' => trim($_POST['parent_relation'] ?? ($parent['relation'] ?? 'Cha/Mẹ')),
            'secondary_phone' => trim($_POST['secondary_phone'] ?? ($parent['secondary_phone'] ?? '')),
            'address' => trim($_POST['address'] ?? ($parent['address'] ?? '')),
            'parent_cccd' => trim($_POST['parent_cccd'] ?? ($parent['cccd'] ?? '')),
            'parent_user_id' => (int)($parent['id'] ?? 0),
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        WorkflowStore::bumpSyncTick('customer_child_added');
        jsonResponse(['success' => true, 'child' => $result]);
    }

    public function update_child()
    {
        $id = trim($_POST['id'] ?? '');
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        $data = [];
        $nullableFields = ['allergy', 'condition', 'fixed_notes', 'blood_type', 'national_id', 'parent_relation', 'secondary_phone', 'address', 'parent_cccd', 'weight', 'height'];
        foreach (array_merge(['name', 'dob', 'gender', 'guardian'], $nullableFields) as $field) {
            if (array_key_exists($field, $_POST)) {
                $val = trim((string)$_POST[$field]);
                if (in_array($field, ['weight', 'height'], true) && $val !== '' && (!is_numeric($val) || (float)$val < 0)) {
                    jsonResponse(['error' => 'Cân nặng và chiều cao phải là số hợp lệ.'], 400);
                }
                if ($val !== '' || in_array($field, $nullableFields, true)) {
                    $data[$field] = $val;
                }
            }
        }
        $result = PatientModel::update($id, $data, true);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        WorkflowStore::bumpSyncTick('customer_child_updated');
        jsonResponse(['success' => true, 'child' => $result]);
    }

    public function delete_child()
    {
        $id = trim($_POST['id'] ?? '');
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        $res = PatientModel::deleteWithReason($id);
        if (empty($res['ok'])) {
            jsonResponse(['error' => $res['error'] ?? 'Không thể xóa hồ sơ bé.'], 400);
        }
        WorkflowStore::bumpSyncTick('customer_child_deleted');
        jsonResponse(['success' => true]);
    }

    public function add_vaccine()
    {
        $id = trim($_POST['id'] ?? '');
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        $result = PatientModel::addVaccine($id, [
            'name' => trim($_POST['name'] ?? ''),
            'date' => $this->toVnDate($_POST['date'] ?? ''),
            'dose' => trim($_POST['dose'] ?? ''),
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'child' => $result]);
    }

    public function booking_submit()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $parentId = (int)($parent['id'] ?? 0);

        if ($locked = WorkflowStore::isUserAccountLocked($phone, $parentId)) {
            jsonResponse(['error' => $locked['reason']], 403);
        }

        $children = PatientModel::childrenOf($phone);
        $rawChildId = trim((string)($_POST['child_id'] ?? ''));
        $allowPlaceholder = false;
        $child = null;

        if ($rawChildId === '' || $rawChildId === '0') {
            if (!empty($children)) {
                jsonResponse(['error' => 'Vui lòng chọn bé cần đặt lịch.'], 400);
            }
            $allowPlaceholder = true;
        } else {
            $child = $this->ownsChild($rawChildId);
            if (!$child) {
                jsonResponse(['error' => 'Vui lòng chọn hồ sơ bệnh nhi hợp lệ.'], 400);
            }
        }

        $doctorIds = (array)($_POST['doctor_ids'] ?? []);
        if (empty($doctorIds) && !empty($_POST['doctors']) && is_array($_POST['doctors'])) {
            $doctorIds = $_POST['doctors'];
        }
        if (empty($doctorIds) && !empty($_POST['doctor_id']) && $_POST['doctor_id'] !== 'any') {
            $doctorIds = [$_POST['doctor_id']];
        }
        $doctorIds = array_values(array_unique(array_filter(array_map('trim', $doctorIds), fn($v) => $v !== '' && $v !== 'any')));

        $apptTypeRaw = trim((string)($_POST['appointment_type'] ?? ''));
        $requestedType = $apptTypeRaw !== '' ? AppointmentModel::mapHinhThucKham($apptTypeRaw) : '';
        if ($requestedType === 'TAI_KHAM') {
            $hasScheduled = WorkflowStore::hasScheduledFollowUp($phone, $parentId, $child ? (int)$child['id'] : 0);
            if (!$hasScheduled) {
                jsonResponse(['error' => 'Đặt lịch tái khám chỉ khả dụng khi đã có lịch hẹn tái khám từ Bác sĩ hoặc Nhân viên phòng khám.'], 400);
            }
            $hinhThucDb = 'TAI_KHAM';
        } else {
            // Tự phân loại dựa trên việc phụ huynh có chọn bác sĩ cụ thể hay không
            $hinhThucDb = !empty($doctorIds) ? 'DICH_DANH_BAC_SI' : 'KHAM_THUONG';
        }
        $hinhThucLabel = AppointmentModel::formatHinhThucKham($hinhThucDb);
        $specialty = trim((string)($_POST['specialty'] ?? ''));

        $bookingDate = trim((string)($_POST['booking_date'] ?? ($_POST['date'] ?? '')));
        $slotTime = trim((string)($_POST['slot_time'] ?? ($_POST['time'] ?? '')));
        $reasonInput = trim((string)($_POST['reason'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $reason = $reasonInput !== '' ? $reasonInput : ($notes !== '' ? $notes : 'Khám Nhi chuyên khoa');
        if ($bookingDate === '' || $slotTime === '') {
            jsonResponse(['error' => 'Vui lòng chọn ngày khám và khung giờ dự kiến.'], 400);
        }

        if ($child) {
            $openAppts = WorkflowStore::findOpenAppointmentsForChild((int)$child['id']);
            if (!empty($openAppts)) {
                $existing = $openAppts[0];
                $confirmReplace = !empty($_POST['confirm_replace']);
                if (!$confirmReplace) {
                    $docText = !empty($existing['doctors']) ? implode(', ', $existing['doctors']) : 'Nhân viên tự sắp xếp';
                    $msg = "Bé {$child['name']} hiện đã có lịch hẹn vào ngày {$existing['date']}, khung giờ {$existing['slot_label']} (Loại lịch: {$existing['type']}, Bác sĩ: {$docText}). Bạn có muốn chỉnh sửa / đổi lịch hiện tại sang ngày mới không?";
                    if ($existing['is_follow_up']) {
                        $msg .= " (Lưu ý: đây là lịch Tái khám theo hẹn của bác sĩ)";
                    }
                    jsonResponse([
                        'success' => false,
                        'conflict' => true,
                        'existing' => $existing,
                        'message' => $msg,
                    ], 200);
                }

                $res = AppointmentModel::reschedule((int)$existing['id'], $bookingDate, $slotTime, [
                    'is_customer' => true,
                    'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : $doctorIds,
                    'appointment_type' => $hinhThucLabel,
                    'specialty' => $specialty,
                    'notes' => $notes !== '' ? $notes : ($existing['notes'] ?? ''),
                ]);
                if (!empty($res['error'])) {
                    jsonResponse(['error' => $res['error']], 400);
                }
                if ($reason !== '') {
                    Database::execute("UPDATE phieu_hen_kham SET trieu_chung_ban_dau=? WHERE ma_phieu_hen_id=?", [$reason, (int)$res['db_id']]);
                    $res = AppointmentModel::find((int)$res['db_id']) ?? $res;
                }
                jsonResponse([
                    'success' => true,
                    'replaced' => true,
                    'message' => 'Đã cập nhật lịch hẹn mới thành công!',
                    'appointment' => $res,
                    'appointments' => [$res],
                ]);
            }
        }

        $result = AppointmentModel::createBookingGroup([
            'patient_id' => $child ? (int)$child['id'] : 0,
            'allow_placeholder' => $allowPlaceholder,
            'patient' => $child ? $child['name'] : 'Chưa có thông tin bé',
            'parent_name' => $parent['name'] ?? '',
            'parent_user_id' => $parentId,
            'phone' => $phone,
            'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : $doctorIds,
            'specialty' => $specialty,
            'date' => $bookingDate,
            'time' => $slotTime,
            'channel_label' => 'Cổng Phụ huynh',
            'appointment_type' => $hinhThucLabel,
            'reason' => $reason,
            'notes' => $notes,
        ]);

        if (!empty($result['error'])) {
            jsonResponse(['error' => $result['error']], 400);
        }

        $legs = $result['group_appointments'] ?? [$result];
        jsonResponse([
            'success' => true,
            'message' => 'Đặt lịch thành công! Lịch hẹn đã có hiệu lực ngay.',
            'appointment' => $result,
            'appointments' => $legs,
        ]);
    }

    public function appointments()
    {
        header('Location: index.php?page=customer&action=home_appointments');
        exit;
    }

    public function home_appointments()
    {
        $phone = $this->phone();
        $appointments = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($appointments, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $pastAppts = array_values(array_filter($appointments, fn($a) => in_array($a['workflow_status'] ?? '', ['da_thanh_toan'], true)));
        $cancelledAppts = array_values(array_filter($appointments, fn($a) => in_array($a['workflow_status'] ?? '', ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));

        $data = [
            'pageTitle' => 'Lịch hẹn khám của bé',
            'parent' => ProfileModel::customer(),
            'upcomingAppts' => $upcomingAppts,
            'pastAppts' => $pastAppts,
            'cancelledAppts' => $cancelledAppts,
            'specialties' => ClinicService::getSpecialties(),
            'doctors' => DoctorModel::all(),
            'syncTick' => WorkflowStore::getSyncTick(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/home-appointments.php';
    }

    public function home_doctors()
    {
        $data = [
            'pageTitle' => 'Đội ngũ Bác sĩ KidCare',
            'parent' => ProfileModel::customer(),
            'doctors' => DoctorModel::all(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/home-doctors.php';
    }

    public function home_notifications()
    {
        $phone = $this->phone();
        $notificationsList = NotificationModel::all($phone);
        foreach ($notificationsList as &$n) {
            $n = array_merge($n, $this->deriveNotifMeta($n));
        }
        unset($n);
        $data = [
            'pageTitle' => 'Thông báo & Nhắc hẹn',
            'parent' => ProfileModel::customer(),
            'notificationsList' => $notificationsList,
        ];
        extract($data);
        require VIEW_PATH . '/customer/home-notifications.php';
    }

    public function reschedule_appointment()
    {
        $id = trim($_POST['id'] ?? '');
        $appt = AppointmentModel::find($id);
        if (!$appt || $appt['phone'] !== $this->phone()) {
            jsonResponse(['error' => 'Không tìm thấy lịch hẹn.'], 404);
        }
        $opts = [
            'is_customer' => true,
        ];
        if (array_key_exists('notes', $_POST)) {
            $opts['notes'] = trim((string)$_POST['notes']);
        }
        if (array_key_exists('appointment_type', $_POST)) {
            $opts['appointment_type'] = trim((string)$_POST['appointment_type']);
        }
        if (!empty($_POST['doctor_ids'])) {
            $opts['doctors'] = is_array($_POST['doctor_ids']) ? $_POST['doctor_ids'] : explode(',', (string)$_POST['doctor_ids']);
        }
        $result = AppointmentModel::reschedule($id, trim((string)($_POST['date'] ?? '')), trim((string)($_POST['time'] ?? '')), $opts);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'appointment' => $result]);
    }

    public function update_booking_note()
    {
        $id = trim($_POST['id'] ?? '');
        $note = trim($_POST['notes'] ?? '');
        $appt = AppointmentModel::find($id);
        if (!$appt || $appt['phone'] !== $this->phone()) {
            jsonResponse(['error' => 'Không tìm thấy lịch hẹn.'], 404);
        }
        $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
        if (!$guard['allowed']) {
            jsonResponse(['error' => $guard['reason']], 400);
        }
        Database::execute("UPDATE phieu_hen_kham SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=?", [$note !== '' ? $note : null, $appt['db_id']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=? AND trang_thai_ca!='HOAN_TAT'", [$note !== '' ? $note : null, $appt['db_id']]);
        WorkflowStore::patchMeta('wf_appt_' . (int)$appt['db_id'], [
            'customer_updated_at' => date('d/m/Y H:i'),
        ]);
        WorkflowStore::bumpSyncTick('customer_note_updated');
        jsonResponse(['success' => true, 'message' => 'Đã lưu ghi chú gửi bác sĩ & lễ tân.', 'notes' => $note]);
    }

    public function account()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $allAppts = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($allAppts, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $records = ClinicService::getCustomerMedicalRecords($phone);
        $reexams = [];
        $pastDoctorsByChild = [];
        foreach ($records as $rec) {
            $cName = (string)($rec['child_name'] ?? '');
            if ($cName !== '' && !empty($rec['doctor'])) {
                $pastDoctorsByChild[$cName] = (string)$rec['doctor'];
            }
            if (!empty($rec['re_visit']) && $rec['re_visit'] !== 'Không hẹn tái khám') {
                $reexams[] = [
                    'id' => $rec['id'],
                    'patient_id' => $rec['patient_id'] ?? 0,
                    'child_name' => $rec['child_name'],
                    'doctor' => $rec['doctor'],
                    'doctor_id' => $rec['doctor_id'] ?? 0,
                    'room' => $rec['room'],
                    'date' => $rec['re_visit'],
                    'diagnosis' => $rec['diagnosis'],
                    'advice' => $rec['advice'],
                ];
            }
        }
        $invoices = InvoiceModel::byPhone($phone);
        $paidInvoices = array_values(array_filter($invoices, fn($i) => ($i['status'] ?? '') === 'paid'));
        $pendingInvoices = array_values(array_filter($invoices, fn($i) => ($i['status'] ?? '') === 'pending'));
        $totalSpent = array_sum(array_map(fn($i) => max(0.0, (float)($i['total'] ?? 0) - (float)($i['refund_amount'] ?? 0)), $paidInvoices));

        $data = [
            'pageTitle' => 'Cổng Phụ Huynh — KidCare',
            'parent' => $parent,
            'children' => PatientModel::childrenOf($phone),
            'appointments' => $allAppts,
            'upcomingAppts' => $upcomingAppts,
            'reexams' => $reexams,
            'pastVisits' => $records,
            'pastDoctorsByChild' => $pastDoctorsByChild,
            'hasVisitHistory' => WorkflowStore::hasVisitHistory($phone, (int)($parent['id'] ?? 0)),
            'specialties' => ClinicService::getSpecialties(),
            'shiftsConfig' => WorkflowStore::getShiftConfig(),
            'syncTick' => WorkflowStore::getSyncTick(),
            'medicalRecords' => $records,
            'invoices' => $invoices,
            'paidInvoices' => $paidInvoices,
            'pendingInvoices' => $pendingInvoices,
            'totalSpent' => $totalSpent,
            'doctors' => DoctorModel::all(),
            'aiHistory' => ClinicService::getAiChatHistory($phone),
            'feedbacks' => FeedbackModel::publicReviews(),
            'settings' => ClinicService::getSettings(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/account.php';
    }

    public function update_account()
    {
        $secPhone = preg_replace('/\D+/', '', trim((string)($_POST['secondary_phone'] ?? '')));
        $cccd = preg_replace('/\D+/', '', trim((string)($_POST['cccd'] ?? '')));
        if ($secPhone !== '' && !preg_match('/^0\d{9}$/', $secPhone)) {
            jsonResponse(['error' => 'SĐT phụ phải gồm đúng 10 chữ số bắt đầu bằng số 0.'], 400);
        }
        if ($cccd !== '' && !preg_match('/^\d{12}$/', $cccd)) {
            jsonResponse(['error' => 'Số CCCD phải gồm đúng 12 chữ số.'], 400);
        }
        $result = ProfileModel::updateCustomer([
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'address' => $_POST['address'] ?? '',
            'gender' => $_POST['gender'] ?? '',
            'relation' => $_POST['relation'] ?? '',
            'secondary_phone' => $secPhone,
            'cccd' => $cccd,
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'profile' => $result]);
    }

    public function change_password()
    {
        $parent = ProfileModel::customer();
        $res = ClinicService::changeUserPassword(
            (int)($parent['id'] ?? 0),
            (string)($_POST['old_password'] ?? ''),
            (string)($_POST['new_password'] ?? '')
        );
        if (!empty($res['error'])) {
            jsonResponse(['success' => false, 'error' => $res['error']], 400);
        }
        jsonResponse(['success' => true, 'message' => $res['message']]);
    }

    public function sync_state()
    {
        $since = (int)($_GET['since'] ?? 0);
        WorkflowStore::sweepNoShowAppointments();
        $state = WorkflowStore::getSyncState();
        if ($since > 0 && $since === (int)$state['tick']) {
            jsonResponse(['success' => true, 'changed' => false, 'tick' => $state['tick']]);
        }
        $phone = $this->phone();
        $allAppts = AppointmentModel::byPhone($phone);
        jsonResponse([
            'success' => true,
            'changed' => true,
            'tick' => $state['tick'],
            'updated_at' => $state['updated_at'],
            'appointments' => $allAppts,
            'children' => PatientModel::childrenOf($phone),
            'parent' => ProfileModel::customer(),
        ]);
    }

    public function children()
    {
        $data = [
            'pageTitle' => $this->getPageTitle('children'),
            'parent' => ProfileModel::customer(),
            'children' => PatientModel::childrenOf($this->phone()),
        ];
        extract($data);
        require VIEW_PATH . '/customer/children.php';
    }

    public function medical_records()
    {
        header('Location: index.php?page=customer&action=account&tab=booking');
        exit;
    }

    public function payments()
    {
        $phone = $this->phone();
        $invoices = InvoiceModel::byPhone($phone);
        $pendingInvoices = array_values(array_filter($invoices, fn($i) => $i['status'] === 'pending'));
        $paidInvoices = array_values(array_filter($invoices, fn($i) => $i['status'] === 'paid'));
        $totalPaid = array_sum(array_map(fn($i) => max(0.0, $i['total'] - $i['refund_amount']), $paidInvoices));

        $data = [
            'pageTitle' => $this->getPageTitle('payments'),
            'parent' => ProfileModel::customer(),
            'invoices' => $invoices,
            'pendingInvoices' => $pendingInvoices,
            'totalPaid' => $totalPaid,
            'settings' => ClinicService::getSettings(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/payments.php';
    }

    public function pay_invoice()
    {
        $id = trim($_POST['id'] ?? '');
        $invoice = InvoiceModel::find($id);
        if (!$invoice || $invoice['phone'] !== $this->phone()) {
            jsonResponse(['error' => 'Không tìm thấy hóa đơn.'], 404);
        }
        $result = InvoiceModel::pay($id, trim($_POST['method'] ?? 'vietqr'));
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'invoice' => $result]);
    }

    public function notifications()
    {
        header('Location: index.php?page=customer&action=home_notifications');
        exit;
    }

    public function mark_notification_read()
    {
        $id = trim($_POST['id'] ?? '');
        $notif = NotificationModel::find($id);
        if (!$notif || ($notif['phone'] !== '' && $notif['phone'] !== $this->phone())) {
            jsonResponse(['error' => 'Không tìm thấy thông báo.'], 404);
        }
        NotificationModel::markRead($id);
        jsonResponse(['success' => true]);
    }

    public function mark_all_notifications_read()
    {
        NotificationModel::markAllRead($this->phone());
        jsonResponse(['success' => true]);
    }

    public function ai_assistant()
    {
        header('Location: index.php?page=customer&action=account&tab=booking');
        exit;
    }

    public function ai_booking_start()
    {
        $children = PatientModel::childrenOf($this->phone());
        $_SESSION['ai_booking'] = ['active' => true, 'step' => 'child', 'children' => $children, 'data' => []];
        $lines = ['0. Chưa có thông tin bé (Bổ sung hồ sơ bé tại quầy Lễ tân)'];
        foreach ($children as $i => $c) {
            $lines[] = ($i + 1) . '. ' . $c['name'] . ' (' . $c['age'] . ')';
        }
        $reply = "Dạ em sẽ hỗ trợ đặt lịch khám cho bé. Anh/chị chọn bé cần khám nhé (nhập số thứ tự):\n" . implode("\n", $lines) . "\n\n(Gõ \"hủy\" bất cứ lúc nào để dừng.)";
        ClinicService::appendAiChatMessage($this->aiSessionKey(), 'bot', $reply);
        jsonResponse(['success' => true, 'reply' => $reply]);
    }

    public function ai_chat()
    {
        $message = trim($_POST['message'] ?? '');
        if ($message === '') {
            jsonResponse(['error' => 'Vui lòng nhập nội dung câu hỏi.'], 400);
        }
        ClinicService::appendAiChatMessage($this->aiSessionKey(), 'user', $message);

        if (!empty($_SESSION['ai_booking']['active']) && in_array(mb_strtolower($message, 'UTF-8'), ['hủy', 'huỷ', 'thoát', 'dừng', 'dừng lại'], true)) {
            $_SESSION['ai_booking'] = ['active' => false];
            $reply = 'Dạ em đã dừng việc đặt lịch tự động. Anh/chị cần hỗ trợ gì thêm không?';
            ClinicService::appendAiChatMessage($this->aiSessionKey(), 'bot', $reply);
            jsonResponse(['success' => true, 'reply' => $reply, 'actions' => null]);
        }

        $result = !empty($_SESSION['ai_booking']['active'])
            ? $this->continueAiBooking($message)
            : $this->aiReply($message);

        ClinicService::appendAiChatMessage($this->aiSessionKey(), 'bot', $result['reply']);
        jsonResponse(['success' => true, 'reply' => $result['reply'], 'actions' => $result['actions'] ?? null]);
    }

    public function ai_chat_clear()
    {
        ClinicService::clearAiChatHistory($this->aiSessionKey());
        $_SESSION['ai_booking'] = ['active' => false];
        jsonResponse(['success' => true]);
    }

    public function feedback()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $myFeedbacks = array_values(array_filter(FeedbackModel::all(), fn($f) => $f['phone'] === $phone));
        $myComplaints = array_values(array_filter(ClinicService::getComplaints(), fn($c) => $c['phone'] === $phone));
        $myAppointments = array_values(array_filter(AppointmentModel::byPhone($phone), fn($a) => $a['status'] === 'completed'));

        $data = [
            'pageTitle' => $this->getPageTitle('feedback'),
            'parent' => $parent,
            'myFeedbacks' => $myFeedbacks,
            'myComplaints' => $myComplaints,
            'myAppointments' => $myAppointments,
            'doctors' => DoctorModel::all(),
            'invoices' => InvoiceModel::byPhone($phone),
            'averageRating' => FeedbackModel::averageRating(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/feedback.php';
    }

    public function submit_feedback()
    {
        $parent = ProfileModel::customer();
        $apptId = trim($_POST['appointment_id'] ?? '');
        $doctor = trim($_POST['doctor'] ?? '');
        $patientName = '';
        if ($apptId !== '') {
            $appt = AppointmentModel::find($apptId);
            if ($appt && $appt['phone'] === $this->phone()) {
                $doctor = $appt['doctor'];
                $patientName = $appt['patient'];
            }
        }
        $result = FeedbackModel::create([
            'patient' => $parent['name'],
            'patient_name' => $patientName ?: 'Bệnh nhi',
            'phone' => $this->phone(),
            'doctor' => $doctor,
            'rating' => (int)($_POST['rating'] ?? 0),
            'comment' => trim($_POST['comment'] ?? ''),
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'feedback' => $result]);
    }

    public function submit_complaint()
    {
        $parent = ProfileModel::customer();
        $phone = trim($_POST['phone'] ?? $this->phone());
        $topic = trim($_POST['topic'] ?? 'Lĩnh vực khác');
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            jsonResponse(['error' => 'Vui lòng mô tả chi tiết nội dung phản ánh / khiếu nại.'], 400);
        }
        $row = ClinicService::createComplaint([
            'phone' => $phone ?: $this->phone(),
            'topic' => $topic,
            'content' => $content,
            'invoice_ref' => trim($_POST['invoice_ref'] ?? ''),
            'invoice_amount' => (float)($_POST['invoice_amount'] ?? 0),
        ]);
        NotificationModel::create([
            'title' => 'Phiếu khiếu nại mới (' . $row['code'] . ')',
            'content' => ($parent['name'] ?? 'Phụ huynh') . ' phản ánh về "' . $topic . '".',
            'channel' => 'Hệ thống',
            'role_target' => 'ADMIN',
            'phone' => $row['phone'],
        ]);
        jsonResponse(['success' => true, 'complaint' => $row]);
    }
}
