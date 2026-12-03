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

        renderView('home/index', [
            'pageTitle' => 'KidCare - Phòng Khám Chuyên Khoa Nhi Thông Minh',
            'doctors' => $doctors,
            'stats' => $stats,
            'services' => $services,
            'reviews' => $reviews,
            'settings' => $settings,
            'parent' => $parent,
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
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($name === '' || $phone === '' || $message === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng điền đầy đủ Họ tên, Số điện thoại và Nội dung liên hệ.'], 422);
        }
        jsonResponse(['success' => true, 'message' => 'Cảm ơn ' . $name . '! Bộ phận CSKH KidCare đã tiếp nhận thông tin và sẽ liên hệ lại qua số ' . $phone . ' trong vòng 15 phút.']);
    }

    /**
     * Đặt lịch nhanh từ form Landing Page (Khách vãng lai / Phụ huynh chưa đăng nhập)
     */
    public function guest_booking()
    {
        $parentName = trim((string)($_POST['parent_name'] ?? ''));
        $phone = preg_replace('/\s+/', '', trim((string)($_POST['phone'] ?? '')));
        $childName = trim((string)($_POST['child_name'] ?? ''));
        $childDob = trim((string)($_POST['child_dob'] ?? ''));
        $childWeight = trim((string)($_POST['child_weight'] ?? '12'));
        $doctorId = (int)($_POST['doctor_id'] ?? 1);
        $date = trim((string)($_POST['date'] ?? date('Y-m-d', strtotime('+1 day'))));
        $time = trim((string)($_POST['time'] ?? '09:00'));
        $reason = trim((string)($_POST['reason'] ?? 'Khám Nhi chuyên khoa'));

        if ($parentName === '' || $phone === '' || $childName === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập đầy đủ Tên phụ huynh, Số điện thoại và Họ tên của bé.'], 422);
        }

        // Tìm hoặc tạo tài khoản phụ huynh (Role = 5)
        $userRow = Database::fetchOne("SELECT * FROM nguoi_dung WHERE so_dien_thoai = ? LIMIT 1", [$phone]);
        if (!$userRow) {
            ClinicService::registerCustomerAccount([
                'full_name' => $parentName,
                'phone' => $phone,
                'child_name' => $childName,
                'child_dob' => $childDob ?: date('Y-m-d', strtotime('-2 years')),
            ]);
        }

        // Tìm hoặc tạo hồ sơ bé
        $childId = null;
        foreach (PatientModel::searchByPhone($phone) as $c) {
            if (mb_strtolower(trim($c['name']), 'UTF-8') === mb_strtolower($childName, 'UTF-8')) {
                $childId = (int)$c['id'];
                break;
            }
        }
        if (!$childId) {
            $pat = PatientModel::create([
                'name' => $childName,
                'dob' => $childDob ?: date('Y-m-d', strtotime('-2 years')),
                'weight' => $childWeight ?: '12.0',
                'guardian' => $parentName,
                'guardian_phone' => $phone,
                'condition' => $reason,
            ]);
            $childId = (int)($pat['id'] ?? 0);
        }

        $doc = DoctorModel::find($doctorId) ?: (DoctorModel::available()[0] ?? DoctorModel::all()[0]);
        $vnDate = ClinicService::toVnDate($date);
        if (AppointmentModel::isSlotTaken($doc['name'], $vnDate, $time)) {
            $time = AppointmentModel::findFirstAvailableSlot($doc['name'], $vnDate);
        }

        $appt = AppointmentModel::create([
            'patient_id' => $childId,
            'patient' => $childName,
            'parent_name' => $parentName,
            'phone' => $phone,
            'weight' => $childWeight,
            'doctor' => $doc['name'],
            'room' => $doc['current_room'] ?? 'PK101',
            'date' => $vnDate,
            'time' => $time,
            'type' => 'Đặt lịch online',
            'reason' => $reason,
            'notes' => trim((string)($_POST['notes'] ?? '')),
        ]);

        if (isset($appt['error'])) {
            jsonResponse(['success' => false, 'message' => $appt['error']], 422);
        }

        jsonResponse([
            'success' => true,
            'message' => 'Đặt lịch thành công! Mã lịch hẹn: ' . $appt['id'] . ' lúc ' . $appt['time'] . ' ngày ' . $appt['date'] . ' với ' . $appt['doctor'] . '.',
            'appointment' => $appt,
        ]);
    }

    /**
     * Chatbot KidBot AI cho khách truy cập Landing Page (lưu lịch sử theo session_id)
     */
    public function guest_ai_chat()
    {
        $message = trim((string)($_POST['message'] ?? ''));
        if ($message === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập triệu chứng hoặc câu hỏi của phụ huynh.'], 400);
        }
        $sessKey = 'guest_' . session_id();
        ClinicService::appendAiChatMessage($sessKey, 'user', $message);

        $lower = mb_strtolower($message, 'UTF-8');
        $reply = null;
        if (str_contains($lower, 'giờ') || str_contains($lower, 'mở cửa') || str_contains($lower, 'lịch')) {
            $reply = 'Dạ KidCare mở cửa từ 07:30 - 20:30 tất cả các ngày (kể cả Thứ 7 & Chủ Nhật). Phụ huynh có thể đặt lịch ngay tại mục Đặt lịch nhanh để chọn bác sĩ và khung giờ trống 15 phút ạ!';
        } elseif (str_contains($lower, 'sốt')) {
            $reply = 'Dạ khi bé sốt ≥ 38.5°C, phụ huynh dùng Paracetamol liều chuẩn 10-15 mg/kg/lần (cách 4-6 giờ), chườm ấm và theo dõi dấu hiệu cảnh báo (co giật, li bì, thở nhanh) để đưa bé đến khám kịp thời ạ.';
        } elseif (preg_match('/\bho\b|khò khè|đờm/u', $lower)) {
            $reply = 'Dạ với triệu chứng ho/khò khè, ThS.BS Trần Quốc Bảo (Phòng PK102) chuyên Hô hấp Nhi sẽ thăm khám và chỉ định khí dung / nội soi tai mũi họng nhẹ nhàng nếu cần ạ.';
        } elseif (defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '' && function_exists('openAIChatCompletion')) {
            $reply = openAIChatCompletion([
                ['role' => 'system', 'content' => 'Bạn là KidBot AI, trợ lý tư vấn Nhi khoa thân thiện của Phòng khám KidCare. Trả lời ngắn gọn bằng tiếng Việt (3-4 câu), không chẩn đoán thay bác sĩ.'],
                ['role' => 'user', 'content' => $message],
            ]);
        }
        if (!$reply) {
            $reply = 'Dạ KidBot đã ghi nhận câu hỏi "' . htmlspecialchars($message) . '". Phụ huynh hãy sử dụng Công cụ Tính Liều Hạ Sốt Chuẩn Y Khoa ở bên dưới hoặc đặt lịch khám trực tiếp với PGS.TS.BS Nguyễn Thị Thanh Hà (PK101) để được tư vấn chính xác nhất ạ.';
        }
        ClinicService::appendAiChatMessage($sessKey, 'bot', $reply);
        jsonResponse(['success' => true, 'reply' => $reply]);
    }
}
