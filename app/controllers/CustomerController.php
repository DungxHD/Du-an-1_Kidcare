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
        if (preg_match('/^(\d{1,2})[:h](\d{2})$/', trim($text), $m)) {
            $h = (int)$m[1];
            $min = (int)$m[2];
            if ($h >= 8 && $h <= 17 && in_array($min, [0, 15, 30, 45], true)) {
                return sprintf('%02d:%02d', $h, $min);
            }
        }
        return null;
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
                if ($idx < 0 || !isset($children[$idx])) {
                    return ['reply' => 'Dạ anh/chị vui lòng nhập đúng số thứ tự của bé trong danh sách em đã gửi nhé.'];
                }
                $child = $children[$idx];
                $state['data']['child_id'] = $child['id'];
                $state['data']['child_name'] = $child['name'];
                $state['data']['age'] = $child['age'] ?? '';
                $state['data']['weight'] = $child['weight'] ?? '';
                $state['step'] = 'reason';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => 'Dạ, bé ' . $child['name'] . '. Anh/chị mô tả triệu chứng hoặc lý do khám giúp em nhé (ví dụ: sốt, ho, kiểm tra định kỳ...).'];

            case 'reason':
                if ($text === '') {
                    return ['reply' => 'Dạ anh/chị vui lòng mô tả ngắn gọn triệu chứng của bé nhé.'];
                }
                $state['data']['reason'] = $text;
                $doctors = DoctorModel::available();
                $state['doctors'] = $doctors;
                $state['step'] = 'doctor';
                $_SESSION['ai_booking'] = $state;
                $lines = [];
                foreach ($doctors as $i => $d) {
                    $lines[] = ($i + 1) . '. ' . $d['name'] . ' — ' . $d['specialty'];
                }
                return ['reply' => "Dạ anh/chị chọn bác sĩ khám cho bé nhé (nhập số thứ tự):\n" . implode("\n", $lines)];

            case 'doctor':
                $doctors = $state['doctors'] ?? [];
                $idx = ctype_digit($text) ? ((int)$text - 1) : -1;
                if ($idx < 0 || !isset($doctors[$idx])) {
                    return ['reply' => 'Dạ anh/chị vui lòng nhập đúng số thứ tự bác sĩ nhé.'];
                }
                $doc = $doctors[$idx];
                $state['data']['doctor_name'] = $doc['name'];
                $state['data']['room'] = $doc['current_room'] ?? 'PK101';
                $state['step'] = 'date';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => 'Dạ anh/chị muốn đặt lịch với ' . $doc['name'] . ' vào ngày nào? (gõ "hôm nay", "ngày mai" hoặc dd/mm/yyyy)'];

            case 'date':
                $date = $this->parseAiDate($text);
                if (!$date) {
                    return ['reply' => 'Dạ vui lòng nhập "hôm nay", "ngày mai" hoặc dd/mm/yyyy ạ.'];
                }
                $state['data']['date'] = $date;
                $state['step'] = 'time';
                $_SESSION['ai_booking'] = $state;
                return ['reply' => 'Dạ khung giờ nào trong ngày ' . $date . ' phù hợp ạ? (VD: 08:30, 09:00, 14:30...)'];

            case 'time':
                $time = $this->parseAiTime($text);
                if (!$time) {
                    return ['reply' => 'Dạ vui lòng nhập khung giờ hợp lệ từ 08:00 - 17:45 theo bội 15 phút (VD: 09:00, 14:15).'];
                }
                if (AppointmentModel::isSlotTaken($state['data']['doctor_name'], $state['data']['date'], $time)) {
                    return ['reply' => 'Dạ khung giờ ' . $time . ' đã kín lịch, anh/chị chọn khung giờ khác nhé.'];
                }
                $state['data']['time'] = $time;
                $state['step'] = 'confirm';
                $_SESSION['ai_booking'] = $state;
                $d = $state['data'];
                return ['reply' => "Dạ em xác nhận thông tin đặt lịch:\n- Bé: {$d['child_name']}\n- Lý do: {$d['reason']}\n- Bác sĩ: {$d['doctor_name']}\n- Ngày: {$d['date']} lúc {$d['time']}\n\nAnh/chị gõ \"xác nhận\" để hoàn tất, hoặc \"hủy\" để dừng."];

            case 'confirm':
                if (!in_array(mb_strtolower($text, 'UTF-8'), ['xác nhận', 'xac nhan', 'đồng ý', 'dong y', 'ok', 'oke', 'yes'], true)) {
                    return ['reply' => 'Dạ anh/chị gõ "xác nhận" để đặt lịch, hoặc "hủy" để dừng nhé.'];
                }
                $d = $state['data'];
                $result = AppointmentModel::create([
                    'patient_id' => $d['child_id'] ?? null,
                    'patient' => $d['child_name'],
                    'phone' => $this->phone(),
                    'age' => $d['age'],
                    'weight' => $d['weight'],
                    'doctor' => $d['doctor_name'],
                    'date' => $d['date'],
                    'time' => $d['time'],
                    'room' => $d['room'],
                    'type' => 'AI đặt lịch giúp',
                    'reason' => $d['reason'],
                ]);
                $_SESSION['ai_booking'] = ['active' => false];
                if (isset($result['error'])) {
                    return ['reply' => 'Dạ rất tiếc: ' . $result['error']];
                }
                return ['reply' => "Dạ em đã đặt lịch thành công cho bé {$d['child_name']} với {$d['doctor_name']} lúc {$d['time']} ngày {$d['date']}. Mã lịch hẹn: {$result['id']}."];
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
        $result = AppointmentModel::cancel($id, $reason !== '' ? $reason : null);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'appointment' => $result]);
    }

    public function booking()
    {
        $phone = $this->phone();
        $data = [
            'pageTitle' => 'Đặt lịch khám trực tuyến',
            'parent' => ProfileModel::customer(),
            'children' => PatientModel::childrenOf($phone),
            'doctors' => DoctorModel::all(),
            'services' => ClinicService::getServices(true),
            'settings' => ClinicService::getSettings(),
        ];
        extract($data);
        require VIEW_PATH . '/customer/booking.php';
    }

    public function booking_slots()
    {
        $doctorId = trim($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? '');
        $date = trim($_GET['date'] ?? $_POST['date'] ?? '');
        $doctor = DoctorModel::find($doctorId);
        if (!$doctor) {
            jsonResponse(['error' => 'Không tìm thấy bác sĩ.'], 404);
        }
        $vnDate = $this->toVnDate($date);
        $dateIso = ClinicService::toIsoDate($date) ?: date('Y-m-d');
        $isToday = ($dateIso === date('Y-m-d'));
        $isPastDate = ($dateIso < date('Y-m-d'));
        $currentHour = (int)date('G');
        $slots = [];
        for ($h = 7; $h <= 20; $h++) {
            if ($h === 12) continue; // Nghỉ trưa 12:00 - 13:00
            $slot = sprintf('%02d:00', $h);
            $label = sprintf('%02d:00 - %02d:00', $h, $h + 1);
            $isPast = $isPastDate || ($isToday && $h < $currentHour);
            $slots[] = [
                'time' => $slot,
                'label' => $label,
                'past' => $isPast,
                'booked' => $isPast || AppointmentModel::isSlotTaken($doctor['name'], $vnDate, $slot),
            ];
        }
        jsonResponse(['success' => true, 'slots' => $slots, 'room' => $doctor['current_room'] ?? '', 'slot_minutes' => 60]);
    }

    public function add_child()
    {
        $parent = ProfileModel::customer();
        $result = PatientModel::create([
            'name' => trim($_POST['name'] ?? ''),
            'dob' => $this->toVnDate($_POST['dob'] ?? ''),
            'gender' => in_array($_POST['gender'] ?? 'Nam', ['female', 'Nữ'], true) ? 'Nữ' : 'Nam',
            'weight' => trim($_POST['weight'] ?? ''),
            'height' => trim($_POST['height'] ?? ''),
            'allergy' => trim($_POST['allergy'] ?? ''),
            'condition' => trim($_POST['condition'] ?? ''),
            'guardian' => $parent['name'] ?? '',
            'guardian_phone' => $this->phone(),
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'child' => $result]);
    }

    public function update_child()
    {
        $id = trim($_POST['id'] ?? '');
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        $data = [];
        foreach (['name', 'weight', 'height', 'allergy', 'condition', 'dob', 'gender'] as $field) {
            if (isset($_POST[$field]) && trim($_POST[$field]) !== '') {
                $data[$field] = trim($_POST[$field]);
            }
        }
        $result = PatientModel::update($id, $data);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'child' => $result]);
    }

    public function delete_child()
    {
        $id = trim($_POST['id'] ?? '');
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        jsonResponse(['success' => PatientModel::delete($id)]);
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
        foreach (ClinicService::getCustomers() as $custRow) {
            if ($custRow['phone'] === $phone && $custRow['status'] === 'locked') {
                jsonResponse(['error' => 'Tài khoản phụ huynh đang bị tạm khóa. Vui lòng liên hệ quầy lễ tân.'], 403);
            }
        }
        $child = $this->ownsChild(trim($_POST['child_id'] ?? ''));
        if (!$child) {
            jsonResponse(['error' => 'Vui lòng chọn bệnh nhi hợp lệ.'], 400);
        }

        // Phụ huynh có thể tick chọn nhiều bác sĩ cùng lúc; mỗi bác sĩ tạo một phiếu hẹn riêng.
        $doctorIds = (array)($_POST['doctor_ids'] ?? []);
        if (empty($doctorIds) && !empty($_POST['doctor_id'])) {
            $doctorIds = [$_POST['doctor_id']];
        }
        $doctorIds = array_values(array_unique(array_filter(array_map('trim', $doctorIds), fn($v) => $v !== '')));
        if (empty($doctorIds)) {
            jsonResponse(['error' => 'Vui lòng chọn ít nhất một bác sĩ.'], 400);
        }

        $doctors = [];
        foreach ($doctorIds as $did) {
            $doc = DoctorModel::find($did);
            if (!$doc || $doc['status'] === 'off' || ClinicService::isDoctorOff($doc['name'])) {
                jsonResponse(['error' => 'Bác sĩ "' . ($doc['name'] ?? $did) . '" không khả dụng để đặt lịch, vui lòng chọn bác sĩ khác.'], 400);
            }
            $doctors[] = $doc;
        }

        $bookingDate = $this->toVnDate($_POST['booking_date'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $bookingGroup = count($doctors) > 1 ? ('BG-' . date('YmdHis') . '-' . rand(100, 999)) : '';

        $created = [];
        foreach ($doctors as $doc) {
            // Với bác sĩ đầu tiên dùng đúng khung giờ phụ huynh chọn trên lưới; các bác sĩ còn lại
            // (khi đặt nhiều bác sĩ) tự động xếp vào khung giờ trống gần nhất của bác sĩ đó.
            $time = (count($doctors) === 1)
                ? trim($_POST['slot_time'] ?? '')
                : AppointmentModel::findFirstAvailableSlot($doc['name'], $bookingDate, 'morning');

            $result = AppointmentModel::create([
                'patient_id' => $child['id'],
                'patient' => $child['name'],
                'phone' => $phone,
                'age' => $child['age'],
                'weight' => $child['weight'],
                'doctor' => $doc['name'],
                'date' => $bookingDate,
                'time' => $time,
                'room' => $doc['current_room'] ?? 'PK101',
                'type' => 'Đặt lịch online',
                'reason' => $reason,
                'notes' => $notes,
                'booking_group' => $bookingGroup,
            ]);
            if (isset($result['error'])) {
                jsonResponse(['error' => $doc['name'] . ': ' . $result['error']], 400);
            }
            $created[] = $result;
        }

        jsonResponse([
            'success' => true,
            'appointment' => $created[0],
            'appointments' => $created,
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
        $upcomingAppts = array_values(array_filter($appointments, fn($a) => !in_array($a['status'], ['cancelled', 'completed'], true)));
        $pastAppts = array_values(array_filter($appointments, fn($a) => $a['status'] === 'completed'));
        $cancelledAppts = array_values(array_filter($appointments, fn($a) => $a['status'] === 'cancelled'));

        $data = [
            'pageTitle' => 'Lịch hẹn khám của bé',
            'parent' => ProfileModel::customer(),
            'upcomingAppts' => $upcomingAppts,
            'pastAppts' => $pastAppts,
            'cancelledAppts' => $cancelledAppts,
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
        $result = AppointmentModel::reschedule($id, $this->toVnDate($_POST['date'] ?? ''), trim($_POST['time'] ?? ''));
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
        Database::execute("UPDATE phieu_hen_kham SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=?", [$note !== '' ? $note : null, $appt['db_id']]);
        Database::execute("UPDATE benh_an_dien_tu_emr SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=? AND trang_thai_ca!='HOAN_TAT'", [$note !== '' ? $note : null, $appt['db_id']]);
        jsonResponse(['success' => true, 'message' => 'Đã lưu ghi chú gửi bác sĩ.', 'notes' => $note]);
    }

    public function account()
    {
        $phone = $this->phone();
        $allAppts = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($allAppts, fn($a) => !in_array($a['status'] ?? '', ['cancelled', 'completed'], true)));
        $records = ClinicService::getCustomerMedicalRecords($phone);
        $reexams = [];
        foreach ($records as $rec) {
            if (!empty($rec['re_visit']) && $rec['re_visit'] !== 'Không hẹn tái khám') {
                $reexams[] = [
                    'id' => $rec['id'],
                    'child_name' => $rec['child_name'],
                    'doctor' => $rec['doctor'],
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
            'pageTitle' => 'Hồ sơ Khách hàng — KidCare',
            'parent' => ProfileModel::customer(),
            'children' => PatientModel::childrenOf($phone),
            'appointments' => $allAppts,
            'upcomingAppts' => $upcomingAppts,
            'reexams' => $reexams,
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
        $result = ProfileModel::updateCustomer([
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'address' => $_POST['address'] ?? '',
            'gender' => $_POST['gender'] ?? '',
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'profile' => $result]);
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
        $data = [
            'pageTitle' => $this->getPageTitle('medical_records'),
            'parent' => ProfileModel::customer(),
            'children' => PatientModel::childrenOf($this->phone()),
            'records' => ClinicService::getCustomerMedicalRecords($this->phone()),
        ];
        extract($data);
        require VIEW_PATH . '/customer/medical-records.php';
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
        $data = [
            'pageTitle' => $this->getPageTitle('ai_assistant'),
            'parent' => ProfileModel::customer(),
            'chatHistory' => ClinicService::getAiChatHistory($this->aiSessionKey()),
        ];
        extract($data);
        require VIEW_PATH . '/customer/ai-assistant.php';
    }

    public function ai_booking_start()
    {
        $children = PatientModel::childrenOf($this->phone());
        if (empty($children)) {
            $reply = 'Dạ hiện anh/chị chưa có hồ sơ bệnh nhi nào. Anh/chị vui lòng vào mục "Hồ sơ Bệnh nhi" để thêm thông tin cho bé trước khi đặt lịch nhé.';
            ClinicService::appendAiChatMessage($this->aiSessionKey(), 'bot', $reply);
            jsonResponse(['success' => true, 'reply' => $reply]);
        }
        $_SESSION['ai_booking'] = ['active' => true, 'step' => 'child', 'children' => $children, 'data' => []];
        $lines = [];
        foreach ($children as $i => $c) {
            $lines[] = ($i + 1) . '. ' . $c['name'] . ' (' . $c['age'] . ')';
        }
        $reply = "Dạ em sẽ hỗ trợ đặt lịch khám cho bé. Anh/chị cho em biết đặt lịch cho bé nào nhé (nhập số thứ tự):\n" . implode("\n", $lines) . "\n\n(Gõ \"hủy\" bất cứ lúc nào để dừng.)";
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
