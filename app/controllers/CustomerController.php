<?php
/**
 * CustomerController - Cổng Phụ Huynh KidCare (100% SQL PDO, hỗ trợ đa tài khoản khách hàng).
 */
class CustomerController
{
    private const JSON_ACTIONS = [
        'cancel_appointment', 'slots_schedule', 'booking_slots', 'add_child', 'update_child',
        'delete_child', 'add_vaccine', 'booking_submit', 'reschedule_appointment', 'update_booking_note',
        'update_account', 'change_password', 'sync_state', 'pay_invoice', 'mark_notification_read',
        'mark_all_notifications_read', 'ai_booking_start', 'ai_chat', 'ai_chat_clear',
        'submit_feedback', 'submit_complaint',
    ];

    public function __construct()
    {
        $action = str_replace('-', '_', $_GET['action'] ?? 'index');
        $isJson = in_array($action, self::JSON_ACTIONS, true)
            || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        if (!isLoggedIn() || getCurrentRole() !== 'customer' || getActiveCustomerPhone() === '') {
            if ($isJson) {
                jsonResponse([
                    'success' => false,
                    'ma_ket_qua' => 'CHUA_DANG_NHAP',
                    'message' => 'Vui lòng đăng nhập tài khoản Phụ huynh để thực hiện thao tác này.',
                ], 401);
            }
            header('Location: index.php?page=auth&action=login&err=auth_required');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_csrf_for_post($isJson);
        }
    }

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
        // Chuan hoa khong dau de bat tu khoa ca khi phu huynh go khong dau ("be sot 38 do")
        $norm = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($text);
        $bookingActions = [
            ['type' => 'self_booking', 'label' => 'Tự đặt lịch khám', 'url' => 'index.php?page=customer&action=booking'],
            ['type' => 'ai_booking', 'label' => 'Để AI đặt lịch giúp', 'trigger' => 'ai_booking_start'],
        ];
        if ($text === '') {
            return ['reply' => 'Dạ anh/chị vui lòng nhập triệu chứng hoặc câu hỏi để em hỗ trợ nhé.', 'actions' => null, 'matched' => true];
        }
        if (str_contains($norm, 'mo cua') || str_contains($norm, 'gio lam viec') || str_contains($norm, 'may gio')) {
            $sh = WorkflowStore::getShiftConfig()['shifts'];
            return ['reply' => "Dạ phòng khám KidCare làm việc 3 ca mỗi ngày: Ca sáng ({$sh['morning']['range']}), Ca chiều ({$sh['afternoon']['range']}) và Ca tối ({$sh['evening']['range']}). Phụ huynh có thể đặt trước ở các ca chưa bắt đầu; nếu cần khám ngay trong ca đang diễn ra vui lòng đến trực tiếp quầy Lễ tân ạ.", 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($norm, 'sot')) {
            return ['reply' => 'Dạ khi bé sốt ≥ 38.5°C, anh/chị có thể cho bé uống Paracetamol liều chuẩn 10-15 mg/kg/lần (cách 4-6 giờ), chườm ấm và bù nước. Nếu sốt cao liên tục > 48h, li bì, thở nhanh hoặc co giật cần đưa bé khám ngay với PGS.TS.BS Nguyễn Thị Thanh Hà (Nhi Tổng Quát).', 'actions' => $bookingActions, 'matched' => true];
        }
        if (preg_match('/\bho\b/u', $norm) || str_contains($norm, 'ho dom') || str_contains($norm, 'kho khe')) {
            return ['reply' => 'Dạ với triệu chứng ho/khò khè, anh/chị nên theo dõi nhịp thở và dấu hiệu rút lõm lồng ngực của bé. ThS.BS Trần Quốc Bảo (Hô hấp & Dinh dưỡng) sẽ giúp thăm khám phổi & nội soi mũi họng nhẹ nhàng cho bé.', 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($norm, 'tieu chay') || preg_match('/\bnon\b/u', $norm) || str_contains($norm, 'dau bung')) {
            return ['reply' => 'Dạ với triệu chứng tiêu hóa (tiêu chảy/nôn/đau bụng), anh/chị cho bé uống Oresol pha đúng tỷ lệ từng ngụm nhỏ để chống mất nước và tránh đồ nhiều dầu mỡ. Nếu bé đi phân lỏng > 6 lần/ngày hoặc sốt cao, vui lòng đặt lịch khám sớm ạ.', 'actions' => $bookingActions, 'matched' => true];
        }
        if (str_contains($norm, 'dat lich') || str_contains($norm, 'lich kham') || str_contains($norm, 'dat hen')) {
            $slotMin = (int)(WorkflowStore::getShiftConfig()['slot_minutes'] ?? 60);
            return ['reply' => "Dạ anh/chị có thể chọn \"Tự đặt lịch khám\" để chọn khung giờ ({$slotMin} phút/khung), hoặc nhấn \"Để AI đặt lịch giúp\" để KidBot hỗ trợ nhanh qua 6 bước ngay bên dưới nhé!", 'actions' => $bookingActions, 'matched' => true];
        }
        return [
            'reply' => 'Dạ em đã ghi nhận triệu chứng: "' . $message . '". Để chẩn đoán chính xác và an toàn cho bé, anh/chị có thể đặt lịch khám trực tuyến ngay trên hệ thống ạ.',
            'actions' => $bookingActions,
            'matched' => false,
        ];
    }

    /**
     * Tác dụng: Chuyển đổi văn bản ngày phụ huynh nhập trong KidBot AI sang chuẩn dd/mm/yyyy.
     * Logic chạy:
     *   - Nhận diện từ khóa tự nhiên ("hôm nay", "ngày mai", "mai") và các định dạng dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd.
     *   - Kiểm tra ngày hợp lệ thực tế trên lịch bằng DateTime::createFromFormat().
     * Các biến chính:
     *   - $text: Chuỗi ngày người dùng nhắn trong khung chat.
     *   - $van_ban_thuong: Chuỗi đã cắt khoảng trắng và đưa về chữ thường.
     *   - $ngay_chuan: Ngày chuẩn dd/mm/yyyy sau khi xác thực.
     */
    private function parseAiDate(string $text): ?string
    {
        $van_ban_thuong = mb_strtolower(trim($text), 'UTF-8');
        if (in_array($van_ban_thuong, ['hôm nay', 'hom nay'], true)) {
            return date('d/m/Y');
        }
        if (in_array($van_ban_thuong, ['ngày mai', 'ngay mai', 'mai'], true)) {
            return date('d/m/Y', strtotime('+1 day'));
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $van_ban_thuong, $khop)) {
            $ngay_chuan = sprintf('%02d/%02d/%04d', (int)$khop[1], (int)$khop[2], (int)$khop[3]);
            $doi_tuong_ngay = DateTime::createFromFormat('d/m/Y', $ngay_chuan);
            return ($doi_tuong_ngay && $doi_tuong_ngay->format('d/m/Y') === $ngay_chuan) ? $ngay_chuan : null;
        }
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $van_ban_thuong, $khop)) {
            $ngay_chuan = sprintf('%02d/%02d/%04d', (int)$khop[3], (int)$khop[2], (int)$khop[1]);
            $doi_tuong_ngay = DateTime::createFromFormat('d/m/Y', $ngay_chuan);
            return ($doi_tuong_ngay && $doi_tuong_ngay->format('d/m/Y') === $ngay_chuan) ? $ngay_chuan : null;
        }
        return null;
    }

    /**
     * Tác dụng: Chuyển đổi giờ phụ huynh nhắn trong KidBot AI sang định dạng HH:MM chuẩn.
     * Logic chạy:
     *   - Hỗ trợ cả kiểu nhắn ngắn tự nhiên như "8h", "14h", "18 giờ", "14h30", "14:00".
     *   - Chuyển sang số phút hợp lệ rồi định dạng lại thành HH:MM.
     * Các biến chính:
     *   - $text: Chuỗi giờ người dùng nhập.
     *   - $chuoi_gio_sach: Chuỗi đã cắt khoảng trắng.
     *   - $so_gio: Giá trị giờ (0..23) khi người dùng chỉ nhập giờ chẵn như "18h".
     *   - $tong_phut: Tổng số phút tính từ 00:00.
     */
    private function parseAiTime(string $text): ?string
    {
        $chuoi_gio_sach = trim($text);
        if (preg_match('/^(\d{1,2})\s*(?:h|giờ|gio)?$/iu', $chuoi_gio_sach, $khop)) {
            $so_gio = (int)$khop[1];
            if ($so_gio >= 0 && $so_gio <= 23) {
                return sprintf('%02d:00', $so_gio);
            }
            return null;
        }
        $tong_phut = WorkflowStore::parseTimeToMinutes($chuoi_gio_sach);
        if ($tong_phut === null) {
            return null;
        }
        return WorkflowStore::minutesToTime($tong_phut);
    }

    /**
     * Tác dụng: Lấy đầy đủ danh sách ID phiếu hẹn và bác sĩ trong cùng nhóm lịch nhiều bác sĩ
     *           khi phụ huynh mở form đổi lịch (exclude_id).
     * Logic chạy:
     *   1. Kiểm tra phiếu hẹn $ma_phieu_hen_loai_tru có thuộc ma_nhom_dat_lich nào không.
     *   2. Nếu có, gom toàn bộ các chân lịch còn hiệu lực trong nhóm để loại trừ đồng thời
     *      và bổ sung đủ danh sách bác sĩ của nhóm giúp tính khung giờ nối tiếp chính xác.
     * Các biến chính:
     *   - $ma_phieu_hen_loai_tru: ID phiếu hẹn đang được chọn để đổi giờ.
     *   - $danh_sach_bac_si_gui_len: Mảng ID/tên bác sĩ frontend truyền lên.
     *   - $phieu_hien_tai: Bản ghi phiếu hẹn hiện tại của khách hàng.
     *   - $cac_chan_nhom: Danh sách các chân lịch đang mở cùng ma_nhom_dat_lich.
     *   - $danh_sach_id_nhom: Danh sách ID phiếu hẹn cần loại trừ khi kiểm tra kín lịch.
     *   - $danh_sach_bac_si_nhom: Danh sách ID bác sĩ thực tế của cả nhóm lịch.
     */
    private function lay_thong_tin_nhom_de_loai_tru(int $ma_phieu_hen_loai_tru, array $danh_sach_bac_si_gui_len): array
    {
        $ket_qua = [
            'danh_sach_id_nhom' => [],
            'danh_sach_bac_si' => $danh_sach_bac_si_gui_len,
        ];
        if ($ma_phieu_hen_loai_tru <= 0) {
            return $ket_qua;
        }
        $phieu_hien_tai = AppointmentModel::find($ma_phieu_hen_loai_tru);
        if (!$phieu_hien_tai || $phieu_hien_tai['phone'] !== $this->phone()) {
            return $ket_qua;
        }
        $ma_nhom = trim((string)($phieu_hien_tai['booking_group'] ?? ''));
        if ($ma_nhom === '') {
            return $ket_qua;
        }
        $cac_chan_nhom = Database::fetchAll(
            "SELECT ma_phieu_hen_id, ma_bac_si_id
             FROM phieu_hen_kham
             WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen != 'DA_HUY'
             ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
            [$ma_nhom]
        );
        if (empty($cac_chan_nhom)) {
            return $ket_qua;
        }
        $ket_qua['danh_sach_id_nhom'] = array_map(static fn($dong) => (int)$dong['ma_phieu_hen_id'], $cac_chan_nhom);
        $danh_sach_bac_si_nhom = array_values(array_filter(array_map(static fn($dong) => (int)($dong['ma_bac_si_id'] ?? 0), $cac_chan_nhom)));
        if (count($danh_sach_bac_si_nhom) >= 2 && count($danh_sach_bac_si_gui_len) <= 1) {
            $ket_qua['danh_sach_bac_si'] = $danh_sach_bac_si_nhom;
        }
        return $ket_qua;
    }

    /**
     * Tác dụng: Lấy toàn bộ các chân lịch còn hiệu lực trong cùng nhóm đặt nhiều bác sĩ
     *           để trả về cho popup xác nhận đặt/đổi lịch trên giao diện.
     * Logic chạy:
     *   - Nếu phiếu hẹn không có booking_group thì trả mảng 1 phần tử chính nó.
     *   - Nếu có booking_group thì đọc tất cả chân lịch chưa hủy trong nhóm theo thứ tự giờ.
     * Các biến chính:
     *   - $phieu_hen_chinh: Mảng dữ liệu phiếu hẹn đã định dạng từ AppointmentModel.
     *   - $ma_nhom: Mã nhóm đặt lịch nhiều bác sĩ (ma_nhom_dat_lich).
     *   - $danh_sach_chan: Mảng đầy đủ các chân lịch trong nhóm.
     */
    private function lay_tat_ca_chan_lich_trong_nhom(array $phieu_hen_chinh): array
    {
        $ma_nhom = trim((string)($phieu_hen_chinh['booking_group'] ?? ''));
        if ($ma_nhom === '') {
            return [$phieu_hen_chinh];
        }
        $cac_dong_id = Database::fetchAll(
            "SELECT ma_phieu_hen_id
             FROM phieu_hen_kham
             WHERE ma_nhom_dat_lich = ? AND trang_thai_lich_hen != 'DA_HUY'
             ORDER BY khung_gio_hen ASC, ma_phieu_hen_id ASC",
            [$ma_nhom]
        );
        $danh_sach_chan = [];
        foreach ($cac_dong_id as $dong) {
            $chan = AppointmentModel::find((int)$dong['ma_phieu_hen_id']);
            if ($chan) {
                $danh_sach_chan[] = $chan;
            }
        }
        return !empty($danh_sach_chan) ? $danh_sach_chan : [$phieu_hen_chinh];
    }

    /**
     * Tác dụng: Gộp hoặc cập nhật ghi chú khách hàng thông minh, chống lặp nội dung cũ
     *           khi giao diện điền sẵn ghi chú cũ vào ô nhập liệu.
     * Logic chạy:
     *   1. Nếu chưa có ghi chú cũ -> gắn mốc thời gian [HH:mm dd/mm] vào nội dung mới.
     *   2. Nếu nội dung gửi lên giống hệt ghi chú cũ -> giữ nguyên, không lặp lại.
     *   3. Nếu nội dung gửi lên bắt đầu bằng toàn bộ ghi chú cũ -> tách đúng phần viết thêm
     *      ở phía sau rồi nối xuống dòng kèm mốc thời gian mới.
     *   4. Nếu phụ huynh chủ động xóa/chỉnh lại nội dung trong ô -> lưu thẳng nội dung đã sửa.
     * Các biến chính:
     *   - $ghi_chu_cu: Ghi chú hiện đang lưu trong CSDL.
     *   - $ghi_chu_gui_len: Chuỗi ghi chú người dùng vừa gửi từ form.
     *   - $moc_thoi_gian: Chuỗi thời điểm gắn đầu ghi chú mới (VD: [10:15 15/12] ).
     *   - $phan_bo_sung: Phần chữ mới viết thêm sau ghi chú cũ.
     */
    private function gop_ghi_chu_khach_hang_thong_minh(string $ghi_chu_cu, string $ghi_chu_gui_len): string
    {
        $cu = trim($ghi_chu_cu);
        $moi = trim($ghi_chu_gui_len);
        $moc_thoi_gian = '[' . date('H:i d/m') . '] ';

        if ($cu === '') {
            return str_starts_with($moi, '[') ? $moi : ($moc_thoi_gian . $moi);
        }
        if ($moi === $cu) {
            return $cu;
        }
        if (str_starts_with($moi, $cu)) {
            $phan_bo_sung = trim(ltrim(substr($moi, strlen($cu)), " \t\n\r,;-:"));
            if ($phan_bo_sung === '') {
                return $cu;
            }
            return $cu . "\n" . $moc_thoi_gian . $phan_bo_sung;
        }
        return $moi;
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
                if (empty($openHints)) {
                    return ['reply' => "Dạ các khung giờ ngày {$date} hiện đã kín chỗ. Anh/chị vui lòng chọn ngày khám tiếp theo giúp em nhé!"];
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
                $parentId = (int)($parent['id'] ?? 0);
                if ($locked = WorkflowStore::isUserAccountLocked($this->phone(), $parentId)) {
                    $_SESSION['ai_booking'] = ['active' => false];
                    return ['reply' => 'Dạ rất tiếc tài khoản của anh/chị đang bị khóa quyền đặt lịch online: ' . $locked['reason']];
                }
                $hasHistory = WorkflowStore::hasVisitHistory($this->phone(), $parentId, false);
                $docInputs = !empty($d['doctor_id']) ? [(int)$d['doctor_id']] : [];
                $result = AppointmentModel::createBookingGroup([
                    'patient_id' => (int)($d['child_id'] ?? 0),
                    'allow_placeholder' => !empty($d['allow_placeholder']),
                    'patient' => $d['child_name'],
                    'parent_name' => $parent['name'] ?? '',
                    'parent_user_id' => $parentId,
                    'phone' => $this->phone(),
                    'doctors' => $docInputs,
                    'date' => $d['date'],
                    'time' => $d['time'],
                    'channel_label' => 'KidBot AI',
                    'appointment_type' => $d['appointment_type'] ?? 'Đích danh BS',
                    'reason' => $d['reason'],
                    'notes' => 'Tóm tắt KidBot AI: ' . $d['reason'],
                    'enforce_single_open_rule' => $hasHistory,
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
        $reason = trim((string)($_POST['reason'] ?? ''));
        if ($reason === '') {
            jsonResponse(['error' => 'Vui lòng nhập Lý do hủy lịch hẹn (*).'], 422);
        }
        $result = AppointmentModel::cancel($id, $reason, [
            'is_customer' => true,
            'actor' => 'customer',
            'require_reason' => true,
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'message' => 'Đã hủy lịch hẹn thành công.', 'appointment' => $result]);
    }

    public function booking()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $records = ClinicService::getCustomerMedicalRecords($phone);
        $allAppts = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($allAppts, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $reexams = ClinicService::getCustomerFollowUpSchedules($phone, $records, $allAppts);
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
        $thong_tin_nhom = $this->lay_thong_tin_nhom_de_loai_tru($excludeId, (array)$rawDocs);
        $payload = WorkflowStore::buildShiftSchedule(
            $date,
            $thong_tin_nhom['danh_sach_bac_si'],
            $specialty,
            $excludeId,
            null,
            $thong_tin_nhom['danh_sach_id_nhom']
        );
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

        $thong_tin_nhom = $this->lay_thong_tin_nhom_de_loai_tru($excludeId, (array)$rawDocs);
        $schedule = WorkflowStore::buildShiftSchedule(
            $date,
            $thong_tin_nhom['danh_sach_bac_si'],
            $specialty,
            $excludeId,
            null,
            $thong_tin_nhom['danh_sach_id_nhom']
        );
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
        // KH-04: Tuyệt đối KHÔNG nhận cân nặng / chiều cao từ phụ huynh (chỉ đo tại quầy ở Form LT-09)
        $ghiChuHoSo = trim((string)($_POST['ghi_chu_ho_so'] ?? ($_POST['fixed_notes'] ?? ($_POST['notes'] ?? ''))));
        $result = PatientModel::create([
            'name' => trim((string)($_POST['name'] ?? '')),
            'dob' => trim((string)($_POST['dob'] ?? '')),
            'gender' => in_array($_POST['gender'] ?? 'Nam', ['female', 'Nữ', 'NU'], true) ? 'Nữ' : 'Nam',
            'national_id' => trim((string)($_POST['national_id'] ?? '')),
            'ghi_chu_ho_so' => $ghiChuHoSo,
            'guardian' => trim((string)($_POST['guardian'] ?? '')) ?: ($parent['name'] ?? ''),
            'guardian_phone' => $this->phone(),
            'parent_relation' => trim((string)($_POST['parent_relation'] ?? ($parent['relation'] ?? 'Cha/Mẹ'))),
            'secondary_phone' => trim((string)($_POST['secondary_phone'] ?? ($parent['secondary_phone'] ?? ''))),
            'email' => trim((string)($_POST['email'] ?? ($parent['email'] ?? ''))),
            'address' => trim((string)($_POST['address'] ?? ($parent['address'] ?? ''))),
            'parent_cccd' => trim((string)($_POST['parent_cccd'] ?? ($parent['cccd'] ?? ''))),
            'parent_user_id' => (int)($parent['id'] ?? 0),
        ], false);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        WorkflowStore::bumpSyncTick('customer_child_added');
        jsonResponse(['success' => true, 'message' => 'Đã thêm hồ sơ bệnh nhi thành công.', 'child' => $result]);
    }

    public function update_child()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        if (!$this->ownsChild($id)) {
            jsonResponse(['error' => 'Không tìm thấy hồ sơ bệnh nhi.'], 404);
        }
        // KH-04: Phụ huynh KHÔNG được sửa cân nặng / chiều cao; trường Ghi chú hợp nhất về 1 ô ghi_chu_ho_so
        $data = [];
        $nullableFields = ['ghi_chu_ho_so', 'fixed_notes', 'national_id', 'parent_relation', 'secondary_phone', 'email', 'address', 'parent_cccd'];
        foreach (array_merge(['name', 'dob', 'gender', 'guardian'], $nullableFields) as $field) {
            if (array_key_exists($field, $_POST)) {
                $val = trim((string)$_POST[$field]);
                if ($val !== '' || in_array($field, $nullableFields, true)) {
                    $data[$field] = $val;
                }
            }
        }
        if (isset($data['fixed_notes']) && !isset($data['ghi_chu_ho_so'])) {
            $data['ghi_chu_ho_so'] = $data['fixed_notes'];
        }
        $result = PatientModel::update($id, $data, false);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        WorkflowStore::bumpSyncTick('customer_child_updated');
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật hồ sơ bệnh nhi thành công.', 'child' => $result]);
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
        $hasAccountHistory = WorkflowStore::hasVisitHistory($phone, $parentId, false);
        $maLuotKhamTruoc = (int)($_POST['ma_luot_kham_truoc'] ?? 0);

        if ($requestedType === 'TAI_KHAM') {
            $hasScheduled = WorkflowStore::hasScheduledFollowUp($phone, $parentId, $child ? (int)$child['id'] : 0);
            if (!$hasAccountHistory && !$hasScheduled) {
                jsonResponse(['error' => 'Loại lịch Tái khám chỉ khả dụng khi bé đã có ít nhất 1 lượt khám trước đó hoặc có lịch hẹn tái khám từ Bác sĩ.'], 400);
            }
            $hinhThucDb = 'TAI_KHAM';
            // Nếu có chọn lượt khám trước nhưng chưa chọn bác sĩ, tự gợi ý bác sĩ cũ
            if (empty($doctorIds) && $maLuotKhamTruoc > 0) {
                $prevDocId = (int)Database::fetchValue("SELECT ma_bac_si_id FROM benh_an_dien_tu_emr WHERE ma_benh_an_id=?", [$maLuotKhamTruoc], 0);
                if ($prevDocId > 0) {
                    $doctorIds = [(string)$prevDocId];
                }
            }
        } elseif ($requestedType === 'KHAM_THUONG') {
            $hinhThucDb = 'KHAM_THUONG';
            $doctorIds = [];
        } elseif ($requestedType === 'DICH_DANH_BAC_SI') {
            if (empty($doctorIds)) {
                jsonResponse(['error' => 'Vui lòng chọn ít nhất 1 Bác sĩ cho hình thức Đích danh BS.'], 400);
            }
            $hinhThucDb = 'DICH_DANH_BAC_SI';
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

        // Quy ước 7: Chỉ áp dụng quy tắc "1 bé tối đa 1 lịch mở + Popup xác nhận đổi lịch" khi tài khoản ĐÃ CÓ LỊCH SỬ KHÁM.
        // Tài khoản chưa có lịch sử khám vẫn cho đặt (không bị chặn), được gắn nhãn CHUA_CO_LICH_SU_KHAM cho Lễ tân lọc quản lý.
        if ($child && $hasAccountHistory) {
            $openAppts = WorkflowStore::findOpenAppointmentsForChild((int)$child['id']);
            if (!empty($openAppts)) {
                $existing = $openAppts[0];
                if (!empty($existing['is_checked_in'])) {
                    jsonResponse([
                        'error' => "Bé {$child['name']} hiện đã có mặt / đang chờ khám tại phòng khám hôm nay. Không thể tạo thêm lịch hẹn mới.",
                        'ma_ket_qua' => 'BE_DANG_TAI_PHONG_KHAM',
                    ], 400);
                }
                $lich_cu_chi_tiet = AppointmentModel::find((int)$existing['id']);
                if ($lich_cu_chi_tiet && empty($lich_cu_chi_tiet['can_customer_modify'])) {
                    jsonResponse([
                        'error' => (string)($lich_cu_chi_tiet['modify_lock_reason'] ?: 'Lịch hẹn hiện tại của bé đã khóa thao tác đổi/hủy online.'),
                        'ma_ket_qua' => 'KHOA_DOI_LICH',
                    ], 400);
                }
                $confirmReplace = !empty($_POST['confirm_replace']);
                if (!$confirmReplace) {
                    $docText = !empty($existing['doctors']) ? implode(', ', $existing['doctors']) : 'Nhân viên tự sắp xếp';
                    $msg = "Bé {$child['name']} hiện đã có lịch hẹn vào ngày {$existing['date']}, khung giờ {$existing['slot_label']} (Loại lịch: {$existing['type']}, Bác sĩ: {$docText}). Bạn có muốn chỉnh sửa / đổi lịch hiện tại sang ngày mới không?";
                    if (!empty($existing['is_follow_up'])) {
                        $msg .= " (Lưu ý: đây là lịch Tái khám theo hẹn của bác sĩ)";
                    }
                    jsonResponse([
                        'success' => false,
                        'conflict' => true,
                        'ma_ket_qua' => 'TRUNG_LICH_BE',
                        'existing' => $existing,
                        'message' => $msg,
                    ], 200);
                }

                $res = AppointmentModel::reschedule((int)$existing['id'], $bookingDate, $slotTime, [
                    'is_customer' => true,
                    'allow_change_doctors' => true,
                    'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : $doctorIds,
                    'appointment_type' => $hinhThucLabel,
                    'specialty' => $specialty,
                    'notes' => $notes !== '' ? $notes : ($existing['notes'] ?? ''),
                ]);
                if (!empty($res['error'])) {
                    jsonResponse(['error' => $res['error']], 400);
                }
                if ($reason !== '') {
                    $ma_nhom_cap_nhat = trim((string)($res['booking_group'] ?? ''));
                    if ($ma_nhom_cap_nhat !== '') {
                        Database::execute(
                            "UPDATE phieu_hen_kham SET trieu_chung_ban_dau=? WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen != 'DA_HUY'",
                            [$reason, $ma_nhom_cap_nhat]
                        );
                    } else {
                        Database::execute(
                            "UPDATE phieu_hen_kham SET trieu_chung_ban_dau=? WHERE ma_phieu_hen_id=?",
                            [$reason, (int)$res['db_id']]
                        );
                    }
                    $res = AppointmentModel::find((int)$res['db_id']) ?? $res;
                }
                $danh_sach_chan_moi = $this->lay_tat_ca_chan_lich_trong_nhom($res);
                jsonResponse([
                    'success' => true,
                    'replaced' => true,
                    'ma_ket_qua' => 'THANH_CONG',
                    'message' => 'Đã cập nhật lịch hẹn mới thành công!',
                    'appointment' => $res,
                    'appointments' => $danh_sach_chan_moi,
                ]);
            }
        }

        $result = AppointmentModel::createBookingGroup([
            'patient_id' => $child ? (int)$child['id'] : 0,
            'allow_placeholder' => $allowPlaceholder,
            'patient' => $child ? $child['name'] : 'Chưa có thông tin bé',
            'dob' => $child ? ($child['dob_iso'] ?? '') : '',
            'gender' => $child ? ($child['gender'] ?? 'Nam') : 'Nam',
            'national_id' => $child ? ($child['national_id'] ?? '') : '',
            'parent_name' => $parent['name'] ?? '',
            'parent_user_id' => $parentId,
            'phone' => $phone,
            'doctors' => ($hinhThucDb === 'KHAM_THUONG') ? [] : $doctorIds,
            'specialty' => $specialty,
            'date' => $bookingDate,
            'time' => $slotTime,
            'channel_label' => 'Cổng Phụ huynh',
            'appointment_type' => $hinhThucLabel,
            'ma_luot_kham_truoc' => $maLuotKhamTruoc > 0 ? $maLuotKhamTruoc : null,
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
        $childFilter = (int)($_GET['child_id'] ?? 0);
        $statusFilter = trim((string)($_GET['status_filter'] ?? 'all'));
        $trangHienTai = max(1, (int)($_GET['trang'] ?? 1));
        $soDongMoiTrang = max(1, min(50, (int)($_GET['so_dong_moi_trang'] ?? 15)));

        $appointments = AppointmentModel::byPhone($phone);
        if ($childFilter > 0) {
            $appointments = array_values(array_filter($appointments, fn($a) => (int)($a['patient_id'] ?? 0) === $childFilter));
        }

        $upcomingAppts = array_values(array_filter($appointments, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $pastAppts = array_values(array_filter($appointments, fn($a) => in_array($a['workflow_status'] ?? '', ['da_thanh_toan'], true)));
        $cancelledAppts = array_values(array_filter($appointments, fn($a) => in_array($a['workflow_status'] ?? '', ['da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));

        $listForPaging = match ($statusFilter) {
            'past' => $pastAppts,
            'cancelled' => $cancelledAppts,
            'upcoming' => $upcomingAppts,
            default => $appointments,
        };
        $pt = BoKiemTraDuLieu::chuan_hoa_phan_trang($trangHienTai, $soDongMoiTrang, count($listForPaging));
        $pagedAppointments = array_slice($listForPaging, $pt['vi_tri_bat_dau'], $pt['so_dong_moi_trang']);
        foreach ($pagedAppointments as $idx => &$item) {
            $item['stt_dong'] = $pt['vi_tri_bat_dau'] + $idx + 1;
        }
        unset($item);

        $data = [
            'pageTitle' => 'Lịch hẹn khám của bé',
            'parent' => ProfileModel::customer(),
            'children' => PatientModel::childrenOf($phone),
            'upcomingAppts' => $upcomingAppts,
            'pastAppts' => $pastAppts,
            'cancelledAppts' => $cancelledAppts,
            'pagedAppointments' => $pagedAppointments,
            'phanTrang' => $pt,
            'childFilter' => $childFilter,
            'statusFilter' => $statusFilter,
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
        // Form KH-06: Phụ huynh chỉ tự đổi Ngày khám, Ca/Khung giờ và Ghi chú (khóa Loại lịch & Bác sĩ)
        $opts = [
            'is_customer' => true,
        ];
        if (array_key_exists('notes', $_POST)) {
            $opts['notes'] = trim((string)$_POST['notes']);
        }
        $result = AppointmentModel::reschedule($id, trim((string)($_POST['date'] ?? '')), trim((string)($_POST['time'] ?? '')), $opts);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'message' => 'Đã đổi lịch hẹn thành công.', 'appointment' => $result]);
    }

    /**
     * Tác dụng: Lưu bổ sung / cập nhật ghi chú gửi bác sĩ và lễ tân trước giờ khám (Form KH-06).
     * Logic chạy:
     *   1. Kiểm tra quyền sở hữu lịch hẹn và điều kiện khóa trước 60 phút / chưa tiếp nhận.
     *   2. Gộp ghi chú thông minh bằng gop_ghi_chu_khach_hang_thong_minh() để không bị lặp chữ.
     *   3. Đồng bộ ghi chú cho toàn bộ các chân lịch trong cùng nhóm nhiều bác sĩ (booking_group).
     *   4. Gửi thông báo nội bộ về vai trò LE_TAN (không gắn SĐT khách để tránh lộ sang chuông khách).
     * Các biến chính:
     *   - $id: Mã phiếu hẹn cần cập nhật ghi chú.
     *   - $note: Nội dung ghi chú phụ huynh gửi lên.
     *   - $ghi_chu_gop: Nội dung ghi chú chuẩn sau khi xử lý chống lặp.
     *   - $ma_nhom_dat_lich: Mã nhóm lịch nếu là lịch đặt nhiều bác sĩ.
     *   - $danh_sach_id_cap_nhat: Danh sách ID phiếu hẹn cần đồng bộ ghi chú.
     */
    public function update_booking_note()
    {
        $id = trim((string)($_POST['id'] ?? ''));
        $note = trim((string)($_POST['notes'] ?? ''));
        if ($note === '') {
            jsonResponse(['error' => 'Vui lòng nhập nội dung ghi chú muốn bổ sung.'], 422);
        }
        $appt = AppointmentModel::find($id);
        if (!$appt || $appt['phone'] !== $this->phone()) {
            jsonResponse(['error' => 'Không tìm thấy lịch hẹn.'], 404);
        }
        $guard = WorkflowStore::canCustomerModifyAppointment($appt['workflow_status'], $appt['date_iso'], $appt['time'], 60);
        if (!$guard['allowed']) {
            jsonResponse(['error' => $guard['reason']], 400);
        }

        $ghi_chu_cu = trim((string)($appt['notes'] ?? ''));
        $ghi_chu_gop = $this->gop_ghi_chu_khach_hang_thong_minh($ghi_chu_cu, $note);

        $ma_nhom_dat_lich = trim((string)($appt['booking_group'] ?? ''));
        $nowSql = date('Y-m-d H:i:s');
        if ($ma_nhom_dat_lich !== '') {
            $danh_sach_id_cap_nhat = array_map(
                static fn($r) => (int)$r['ma_phieu_hen_id'],
                Database::fetchAll(
                    "SELECT ma_phieu_hen_id FROM phieu_hen_kham WHERE ma_nhom_dat_lich=? AND trang_thai_lich_hen != 'DA_HUY'",
                    [$ma_nhom_dat_lich]
                )
            );
        } else {
            $danh_sach_id_cap_nhat = [(int)$appt['db_id']];
        }
        foreach ($danh_sach_id_cap_nhat as $sid) {
            Database::execute(
                "UPDATE phieu_hen_kham SET ghi_chu_khach_hang=?, co_khach_vua_cap_nhat=1, thoi_diem_cap_nhat=? WHERE ma_phieu_hen_id=?",
                [$ghi_chu_gop, $nowSql, $sid]
            );
            Database::execute(
                "UPDATE benh_an_dien_tu_emr SET ghi_chu_khach_hang=? WHERE ma_phieu_hen_id=? AND trang_thai_ca!='HOAN_TAT'",
                [$ghi_chu_gop, $sid]
            );
            WorkflowStore::patchMeta('wf_appt_' . $sid, [
                'customer_updated_at' => date('d/m/Y H:i'),
                'customer_updated_note' => true,
            ]);
        }
        NotificationModel::create([
            'title' => 'Phụ huynh vừa bổ sung ghi chú lịch hẹn',
            'content' => 'Phụ huynh bé ' . ($appt['patient'] ?? '') . ' (' . ($appt['phone'] ?? '') . ' · ' . ($appt['date'] ?? '') . ' ' . ($appt['time'] ?? '') . ') vừa bổ sung ghi chú: ' . $note,
            'channel' => 'Hệ thống',
            'role_target' => 'LE_TAN',
            'phone' => null,
            'user_id' => null,
        ]);
        WorkflowStore::bumpSyncTick('customer_note_updated');
        jsonResponse(['success' => true, 'message' => 'Đã lưu ghi chú gửi bác sĩ & lễ tân.', 'notes' => $ghi_chu_gop]);
    }

    public function account()
    {
        $phone = $this->phone();
        $parent = ProfileModel::customer();
        $allAppts = AppointmentModel::byPhone($phone);
        $upcomingAppts = array_values(array_filter($allAppts, fn($a) => !in_array($a['workflow_status'] ?? '', ['da_thanh_toan', 'da_huy', 'da_huy_luot', 'khach_vang_mat'], true)));
        $records = ClinicService::getCustomerMedicalRecords($phone);
        $pastDoctorsByChild = [];
        foreach ($records as $rec) {
            $cName = (string)($rec['child_name'] ?? '');
            if ($cName !== '' && !empty($rec['doctor'])) {
                $pastDoctorsByChild[$cName] = (string)$rec['doctor'];
            }
        }
        $reexams = ClinicService::getCustomerFollowUpSchedules($phone, $records, $allAppts);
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
            'aiHistory' => ClinicService::getAiChatHistory($this->aiSessionKey()),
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
            'dob' => $_POST['dob'] ?? '',
            'relation' => $_POST['relation'] ?? '',
            'secondary_phone' => $_POST['secondary_phone'] ?? '',
            'cccd' => $_POST['cccd'] ?? '',
        ]);
        if (isset($result['error'])) {
            jsonResponse($result, 400);
        }
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật thông tin tài khoản thành công.', 'profile' => $result]);
    }

    public function change_password()
    {
        $parent = ProfileModel::customer();
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        if (array_key_exists('confirm_password', $_POST)) {
            $confirmPass = (string)$_POST['confirm_password'];
            if ($newPass !== $confirmPass) {
                jsonResponse(['success' => false, 'error' => 'Mật khẩu mới và xác nhận mật khẩu không trùng khớp.'], 400);
            }
        }
        $res = ClinicService::changeUserPassword(
            (int)($parent['id'] ?? 0),
            $oldPass,
            $newPass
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

    /**
     * Tác dụng: Đánh dấu đã đọc 1 thông báo thuộc về phụ huynh đang đăng nhập (chống IDOR).
     * Logic chạy:
     *   1. Tìm thông báo theo ID.
     *   2. Xác minh thông báo đúng thuộc SĐT/ID của phụ huynh và có vai trò nhận là khách hàng.
     *   3. Cập nhật trạng thái da_doc = 1 trong CSDL.
     * Các biến chính:
     *   - $id: ID thông báo cần đánh dấu đã đọc.
     *   - $thong_bao: Bản ghi thông báo tìm được.
     *   - $thuoc_khach_hang: Cờ kiểm tra thông báo có đúng của phụ huynh hiện tại không.
     *   - $vai_tro_hop_le: Cờ kiểm tra không phải thông báo nội bộ ADMIN/LE_TAN.
     */
    public function mark_notification_read()
    {
        $id = trim($_POST['id'] ?? '');
        $thong_bao = NotificationModel::find($id);
        $ma_khach_hang = getActiveCustomerId();
        $thuoc_khach_hang = $thong_bao
            && (
                ($thong_bao['phone'] !== '' && $thong_bao['phone'] === $this->phone())
                || ($ma_khach_hang > 0 && (int)($thong_bao['user_id'] ?? 0) === $ma_khach_hang)
            );
        $vai_tro_nhan = strtoupper((string)($thong_bao['role_target'] ?? 'ALL'));
        $vai_tro_hop_le = in_array($vai_tro_nhan, ['', 'ALL', 'PHU_HUYNH', 'CUSTOMER'], true);
        if (!$thuoc_khach_hang || !$vai_tro_hop_le) {
            jsonResponse(['error' => 'Không tìm thấy thông báo.'], 404);
        }
        NotificationModel::markRead($id);
        jsonResponse(['success' => true]);
    }

    public function mark_all_notifications_read()
    {
        NotificationModel::markAllRead($this->phone(), getActiveCustomerId());
        jsonResponse(['success' => true]);
    }

    public function ai_assistant()
    {
        $viewFile = VIEW_PATH . '/customer/ai-assistant.php';
        if (file_exists($viewFile)) {
            $lich_su_chat = ClinicService::getAiChatHistory($this->aiSessionKey());
            $data = [
                'pageTitle' => $this->getPageTitle('ai_assistant'),
                'parent' => ProfileModel::customer(),
                'children' => PatientModel::childrenOf($this->phone()),
                'chatHistory' => $lich_su_chat,
                'aiHistory' => $lich_su_chat,
                'shiftsConfig' => WorkflowStore::getShiftConfig(),
            ];
            extract($data);
            require $viewFile;
            return;
        }
        header('Location: index.php?page=customer&action=account&tab=booking');
        exit;
    }

    public function ai_booking_start()
    {
        $parent = ProfileModel::customer();
        if ($locked = WorkflowStore::isUserAccountLocked($this->phone(), (int)($parent['id'] ?? 0))) {
            jsonResponse(['success' => false, 'error' => 'Tài khoản của bạn đang bị khóa quyền đặt lịch online: ' . $locked['reason']], 403);
        }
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

        $lowerClean = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($message);
        if (!empty($_SESSION['ai_booking']['active']) && in_array($lowerClean, ['huy', 'thoat', 'dung', 'dung lai', 'cancel'], true)) {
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

    /**
     * Tác dụng: Tiếp nhận phiếu khiếu nại bảo mật từ phụ huynh và gửi cảnh báo cho Quản trị viên.
     * Logic chạy:
     *   1. Kiểm tra nội dung khiếu nại không được bỏ trống.
     *   2. Nếu phụ huynh chọn hóa đơn liên kết (invoice_ref) mà chưa gửi số tiền thì tự tra cứu
     *      đúng tổng tiền hóa đơn thuộc SĐT phụ huynh đó.
     *   3. Lưu khiếu nại vào CSDL và gửi thông báo nội bộ riêng cho ADMIN (không gắn SĐT khách).
     * Các biến chính:
     *   - $parent: Thông tin tài khoản phụ huynh hiện tại.
     *   - $ma_hoa_don: Mã hóa đơn được phụ huynh chọn liên kết (tùy chọn).
     *   - $so_tien_hoa_don: Tổng tiền của hóa đơn liên kết (nếu có).
     *   - $row: Bản ghi khiếu nại vừa được tạo.
     */
    public function submit_complaint()
    {
        $parent = ProfileModel::customer();
        $phone = trim($_POST['phone'] ?? $this->phone()) ?: $this->phone();
        $topic = trim($_POST['topic'] ?? 'Lĩnh vực khác');
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            jsonResponse(['error' => 'Vui lòng mô tả chi tiết nội dung phản ánh / khiếu nại.'], 400);
        }
        $ma_hoa_don = trim((string)($_POST['invoice_ref'] ?? ''));
        $so_tien_hoa_don = (float)($_POST['invoice_amount'] ?? 0);
        if ($ma_hoa_don !== '' && $so_tien_hoa_don <= 0) {
            $hoa_don_lien_ket = InvoiceModel::find($ma_hoa_don);
            if ($hoa_don_lien_ket && ($hoa_don_lien_ket['phone'] ?? '') === $this->phone()) {
                $so_tien_hoa_don = (float)($hoa_don_lien_ket['total'] ?? 0);
            }
        }
        $row = ClinicService::createComplaint([
            'phone' => $phone,
            'topic' => $topic,
            'content' => $content,
            'invoice_ref' => $ma_hoa_don,
            'invoice_amount' => $so_tien_hoa_don,
        ]);
        NotificationModel::create([
            'title' => 'Phiếu khiếu nại mới (' . $row['code'] . ')',
            'content' => ($parent['name'] ?? 'Phụ huynh') . ' (' . $row['phone'] . ') phản ánh về "' . $topic . '".',
            'channel' => 'Hệ thống',
            'role_target' => 'ADMIN',
            'phone' => null,
            'user_id' => null,
        ]);
        jsonResponse(['success' => true, 'complaint' => $row]);
    }
}
