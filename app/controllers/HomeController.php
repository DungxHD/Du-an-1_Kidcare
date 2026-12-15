<?php
/**
 * HomeController - Điều hướng Trang chủ & Cổng phụ huynh / Đặt lịch khách vãng lai (SQL PDO).
 */
class HomeController
{
    public function index()
    {
        $doctors = DoctorModel::all();
        $stats = ClinicService::getDashboardStats();
        $services = ClinicService::getServices(true);
        $reviews = FeedbackModel::publicReviews();
        $settings = ClinicService::getSettings();
        $parent = (isLoggedIn() && getCurrentRole() === 'customer') ? ProfileModel::customer() : null;
        $phone = $parent['phone'] ?? '';
        $children = $parent ? PatientModel::childrenOf($phone) : [];
        $pastVisits = $parent ? ClinicService::getCustomerMedicalRecords($phone) : [];
        $allCustomerAppts = $parent ? AppointmentModel::byPhone($phone) : [];
        $upcomingAppts = array_values(array_filter($allCustomerAppts, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $reexams = $parent ? ClinicService::getCustomerFollowUpSchedules($phone, $pastVisits, $allCustomerAppts) : [];
        $shiftsConfig = WorkflowStore::getShiftConfig($settings);
        $specialties = ClinicService::getSpecialties();

        renderView('home/index', [
            'pageTitle' => 'KidCare - Phòng Khám Chuyên Khoa Nhi Thông Minh',
            'doctors' => $doctors,
            'stats' => $stats,
            'services' => $services,
            'reviews' => $reviews,
            'settings' => $settings,
            'parent' => $parent,
            'children' => $children,
            'upcomingAppts' => $upcomingAppts,
            'pastVisits' => $pastVisits,
            'reexams' => $reexams,
            'shiftsConfig' => $shiftsConfig,
            'specialties' => $specialties,
        ]);
    }

    public function about()
    {
        renderView('home/about', [
            'pageTitle' => 'Giới thiệu — KidCare',
            'stats' => ClinicService::getDashboardStats(),
            'settings' => ClinicService::getSettings(),
        ]);
    }

    public function services()
    {
        renderView('home/services', [
            'pageTitle' => 'Dịch vụ & Bảng giá — KidCare',
            'services' => ClinicService::getServices(true),
            'settings' => ClinicService::getSettings(),
        ]);
    }

    public function doctors()
    {
        renderView('home/doctors', [
            'pageTitle' => 'Đội ngũ Bác sĩ — KidCare',
            'doctors' => DoctorModel::all(),
            'settings' => ClinicService::getSettings(),
        ]);
    }

    public function contact()
    {
        renderView('home/contact', [
            'pageTitle' => 'Liên hệ — KidCare',
            'settings' => ClinicService::getSettings(),
        ]);
    }

    public function contact_submit()
    {
        require_csrf_for_post(true);
        $name = trim((string)($_POST['name'] ?? ''));
        $phoneRaw = trim((string)($_POST['phone'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        $chkName = BoKiemTraDuLieu::kiem_tra_ho_ten($name, 'Họ tên');
        if (!$chkName['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkName['loi']], 422);
        }
        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($phoneRaw);
        if (!$chkPhone['hop_le']) {
            jsonResponse(['success' => false, 'message' => $chkPhone['loi']], 422);
        }
        if ($message === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập Nội dung liên hệ.'], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Cảm ơn ' . $chkName['gia_tri'] . '! Bộ phận CSKH KidCare đã tiếp nhận thông tin và sẽ liên hệ lại qua số ' . $chkPhone['gia_tri'] . ' trong vòng 15 phút.']);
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

    /**
     * Đặt lịch nhanh Website cho Khách vãng lai (KH-02: không tạo tài khoản ảo, không tạo hồ sơ bé ảo hiển thị trước)
     */
    public function guest_booking()
    {
        require_csrf_for_post(true);
        if (!empty($_POST['website'])) {
            jsonResponse(['success' => false, 'message' => 'Yêu cầu không hợp lệ.'], 422);
        }

        $parentNameRaw = trim((string)($_POST['parent_name'] ?? ''));
        $phoneRaw = trim((string)($_POST['phone'] ?? ''));
        $childNameRaw = trim((string)($_POST['patient'] ?? ($_POST['child_name'] ?? '')));
        $dobRaw = trim((string)($_POST['dob'] ?? ''));
        $genderRaw = trim((string)($_POST['gender'] ?? ''));
        $nationalId = preg_replace('/[^0-9A-Za-z\-]/', '', trim((string)($_POST['national_id'] ?? '')));
        $date = trim((string)($_POST['date'] ?? ''));
        $time = trim((string)($_POST['time'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $specialty = trim((string)($_POST['specialty'] ?? ''));
        $apptTypeRaw = trim((string)($_POST['appointment_type'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? '')) ?: $notes;

        $chkName = BoKiemTraDuLieu::kiem_tra_ho_ten($parentNameRaw, 'Họ tên phụ huynh');
        if (!$chkName['hop_le']) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => $chkName['loi'], 'loi_theo_truong' => ['parent_name' => $chkName['loi']]], 422);
        }
        $parentName = $chkName['gia_tri'];

        $chkPhone = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($phoneRaw);
        if (!$chkPhone['hop_le']) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => $chkPhone['loi'], 'loi_theo_truong' => ['phone' => $chkPhone['loi']]], 422);
        }
        $phone = $chkPhone['gia_tri'];

        $chkChild = BoKiemTraDuLieu::kiem_tra_ho_ten($childNameRaw, 'Họ tên bé', true);
        if (!$chkChild['hop_le']) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => $chkChild['loi'], 'loi_theo_truong' => ['patient' => $chkChild['loi']]], 422);
        }
        $childName = $chkChild['gia_tri'];

        $chkDob = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($dobRaw);
        if (!$chkDob['hop_le']) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => $chkDob['loi'], 'loi_theo_truong' => ['dob' => $chkDob['loi']]], 422);
        }
        $childDobIso = $chkDob['gia_tri'];

        if ($genderRaw === '') {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => 'Vui lòng chọn Giới tính của bé.', 'loi_theo_truong' => ['gender' => 'Vui lòng chọn Giới tính của bé.']], 422);
        }
        $childGender = (str_contains(mb_strtolower($genderRaw, 'UTF-8'), 'nữ') || strcasecmp($genderRaw, 'NU') === 0 || strcasecmp($genderRaw, 'female') === 0) ? 'Nữ' : 'Nam';

        if ($date === '' || $time === '') {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => 'Vui lòng chọn Ngày khám và Khung giờ dự kiến trong ca đang mở.'], 422);
        }

        $rate = WorkflowStore::checkGuestRateLimit($phone, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if (empty($rate['allowed'])) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'GIOI_HAN_TAN_SUAT', 'message' => $rate['message']], 429);
        }

        if ($locked = WorkflowStore::isUserAccountLocked($phone)) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'TAI_KHOAN_BI_KHOA', 'message' => 'Tài khoản gắn với SĐT này đang bị khóa quyền đặt lịch online: ' . $locked['reason']], 403);
        }

        $doctorIds = [];
        if (!empty($_POST['doctor_ids'])) {
            $doctorIds = is_array($_POST['doctor_ids']) ? $_POST['doctor_ids'] : array_filter(explode(',', (string)$_POST['doctor_ids']));
        } elseif (!empty($_POST['doctors']) && is_array($_POST['doctors'])) {
            $doctorIds = $_POST['doctors'];
        } elseif (!empty($_POST['doctor_id']) && (int)$_POST['doctor_id'] > 0) {
            $doctorIds = [(int)$_POST['doctor_id']];
        }
        $doctorIds = array_values(array_unique(array_filter(array_map('trim', $doctorIds), fn($v) => $v !== '' && $v !== '0' && $v !== 'any')));

        $requestedDbType = $apptTypeRaw !== '' ? AppointmentModel::mapHinhThucKham($apptTypeRaw) : '';
        if ($requestedDbType === 'DICH_DANH_BAC_SI' && empty($doctorIds)) {
            jsonResponse(['success' => false, 'ma_ket_qua' => 'DU_LIEU_KHONG_HOP_LE', 'message' => 'Vui lòng chọn ít nhất 1 Bác sĩ cho hình thức Đặt đích danh.'], 422);
        }
        if ($requestedDbType === 'KHAM_THUONG') {
            $doctorIds = [];
        }
        $hinhThuc = !empty($doctorIds) ? 'Đích danh BS' : 'Khám thường';

        $appt = AppointmentModel::createBookingGroup([
            'patient_id' => 0,
            'allow_placeholder' => true,
            'is_guest' => true,
            'patient' => $childName,
            'dob' => $childDobIso,
            'gender' => $childGender,
            'national_id' => $nationalId,
            'parent_name' => $parentName,
            'phone' => $phone,
            'doctors' => $doctorIds,
            'specialty' => $specialty,
            'date' => $date,
            'time' => $time,
            'channel_label' => 'Website - Đặt nhanh',
            'appointment_type' => $hinhThuc,
            'reason' => $reason !== '' ? $reason : 'Khám Nhi chuyên khoa',
            'notes' => $notes,
        ]);

        if (!empty($appt['error'])) {
            jsonResponse(['success' => false, 'message' => $appt['error']], 422);
        }

        WorkflowStore::recordGuestRateHit($phone, (string)($_SERVER['REMOTE_ADDR'] ?? ''));

        $legs = $appt['group_appointments'] ?? [$appt];
        $doctorSummary = !empty($doctorIds)
            ? implode(' → ', array_map(fn($l) => $l['doctor'] . ' (' . $l['time_range'] . ')', $legs))
            : ('Nhân viên tự sắp xếp bác sĩ (' . $appt['time_range'] . ')');

        jsonResponse([
            'success' => true,
            'ma_ket_qua' => 'THANH_CONG',
            'message' => 'Đặt lịch thành công! Đến phòng khám bạn chỉ cần đọc Tên bé (hoặc Tên phụ huynh) & Số điện thoại tại quầy Lễ tân để hoàn tất tiếp nhận.',
            'confirmation' => [
                'child_name' => $childName,
                'child_dob' => ClinicService::toVnDate($childDobIso),
                'child_gender' => $childGender,
                'national_id' => $nationalId,
                'parent_name' => $parentName,
                'phone' => $phone,
                'date' => $appt['date'],
                'shift_label' => $appt['shift_label'],
                'time_range' => $appt['time_range'],
                'appointment_type' => $appt['appointment_type'],
                'doctor_summary' => $doctorSummary,
                'notes' => $notes,
                'status_label' => 'Đã đặt lịch',
            ],
        ]);
    }

    /**
     * Tác dụng: Xử lý hội thoại Chatbot KidBot AI cho khách vãng lai trên Trang chủ.
     * Logic chạy:
     *   1. Kiểm tra CSRF token cho yêu cầu POST để đảm bảo bảo mật đồng bộ.
     *   2. Chuẩn hóa nội dung tiếng Việt không dấu để nhận diện từ khóa (giờ khám, sốt, ho...).
     *   3. Lưu tin nhắn người dùng và phản hồi của trợ lý vào lịch sử chat theo phiên.
     * Các biến chính:
     *   - $message: Câu hỏi hoặc mô tả triệu chứng khách vãng lai gửi lên.
     *   - $sessKey: Khóa phiên lưu hội thoại trong bảng lich_su_chat_ai.
     *   - $norm: Chuỗi không dấu chữ thường dùng bắt từ khóa nhanh.
     *   - $reply: Câu trả lời phản hồi gửi lại giao diện chat.
     */
    public function guest_ai_chat()
    {
        require_csrf_for_post(true);
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập triệu chứng hoặc câu hỏi của phụ huynh.'], 400);
        }
        $sessKey = 'guest_' . session_id();
        ClinicService::appendAiChatMessage($sessKey, 'user', $message);

        $lower = mb_strtolower($message, 'UTF-8');
        // Chuan hoa khong dau de bat tu khoa ca khi khach go khong dau ("be sot 38 do")
        $norm = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($lower);
        $reply = null;
        if (str_contains($norm, 'gio') || str_contains($norm, 'mo cua') || str_contains($norm, 'lich')) {
            $sh = WorkflowStore::getShiftConfig()['shifts'];
            $reply = "Dạ KidCare làm việc 3 ca: Ca sáng ({$sh['morning']['range']}), Ca chiều ({$sh['afternoon']['range']}) và Ca tối ({$sh['evening']['range']}). Phụ huynh có thể đặt lịch ngay ở các ca chưa bắt đầu; nếu muốn khám ngay trong ca đang chạy vui lòng đến trực tiếp quầy Lễ tân ạ!";
        } elseif (str_contains($norm, 'sot')) {
            $reply = 'Dạ khi bé sốt ≥ 38.5°C, phụ huynh dùng Paracetamol liều chuẩn 10-15 mg/kg/lần (cách 4-6 giờ), chườm ấm và theo dõi dấu hiệu cảnh báo (co giật, li bì, thở nhanh) để đưa bé đến khám kịp thời ạ.';
        } elseif (preg_match('/\bho\b|kho khe|dom/u', $norm)) {
            $reply = 'Dạ với triệu chứng ho/khò khè, ThS.BS Trần Quốc Bảo (Phòng PK102) chuyên Hô hấp Nhi sẽ thăm khám và chỉ định khí dung / nội soi tai mũi họng nhẹ nhàng nếu cần ạ.';
        } elseif (defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '' && function_exists('openAIChatCompletion')) {
            $reply = openAIChatCompletion([
                ['role' => 'system', 'content' => 'Bạn là KidBot AI, trợ lý tư vấn Nhi khoa thân thiện của Phòng khám KidCare. Trả lời ngắn gọn bằng tiếng Việt (3-4 câu), không chẩn đoán thay bác sĩ.'],
                ['role' => 'user', 'content' => $message],
            ]);
        }
        if (!$reply) {
            $reply = 'Dạ KidBot đã ghi nhận câu hỏi "' . $message . '". Phụ huynh có thể sử dụng Công cụ Tính Liều Hạ Sốt hoặc đăng nhập để KidBot AI hỗ trợ đặt lịch khám 6 bước nhanh gọn ạ.';
        }
        ClinicService::appendAiChatMessage($sessKey, 'bot', $reply);
        jsonResponse(['success' => true, 'reply' => $reply]);
    }
}
