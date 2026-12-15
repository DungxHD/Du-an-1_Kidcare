<?php
/**
 * KidCare - Unified System Configuration
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('APP_NAME', 'KidCare');
define('APP_TAGLINE', 'Phòng khám Chuyên khoa Nhi Thông minh');
define('APP_VERSION', '2.0 Unified');
define('BASE_URL', '');

// Paths
define('ROOT_PATH', dirname(dirname(__DIR__)));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', APP_PATH . '/config');
define('CONTROLLER_PATH', APP_PATH . '/controllers');
define('MODEL_PATH', APP_PATH . '/models');
define('VIEW_PATH', APP_PATH . '/views');
define('LAYOUT_PATH', VIEW_PATH . '/layouts');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// Khởi tạo tầng kết nối cơ sở dữ liệu PDO (MySQL chính / SQLite dự phòng)
if (file_exists(__DIR__ . '/Database.php')) {
    require_once __DIR__ . '/Database.php';
}

// Nạp bộ chuẩn hóa, validate, bảo mật mật khẩu, 3 ca động & chỉ số đo động chuẩn TV1+TV2
$boKiemTraPath = APP_PATH . '/helpers/BoKiemTraDuLieu.php';
if (!file_exists($boKiemTraPath)) {
    $boKiemTraPath = ROOT_PATH . '/Phan_cong_nhom/Backend_TV1_TV2/BoKiemTraDuLieu.php';
}
if (file_exists($boKiemTraPath)) {
    require_once $boKiemTraPath;
}

/**
 * Lấy SĐT phụ huynh đang đăng nhập thực tế (KHÔNG tự mạo danh tài khoản mẫu khi chưa đăng nhập)
 */
function getActiveCustomerPhone(): string
{
    if (($_SESSION['role'] ?? null) !== 'customer') {
        return '';
    }
    return trim((string) ($_SESSION['user']['phone'] ?? ''));
}

/**
 * Lấy ID tài khoản phụ huynh đang đăng nhập thực tế
 */
function getActiveCustomerId(): int
{
    if (($_SESSION['role'] ?? null) !== 'customer') {
        return 0;
    }
    return (int) ($_SESSION['user']['id'] ?? ($_SESSION['auth_staff_id'] ?? 0));
}

/**
 * Sinh / đọc CSRF token bảo vệ mọi yêu cầu POST & AJAX
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['kc_csrf_token']) || !is_string($_SESSION['kc_csrf_token'])) {
        $_SESSION['kc_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['kc_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(?string $token = null): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return true;
    }
    $expected = (string)($_SESSION['kc_csrf_token'] ?? '');
    if ($expected === '') {
        return false;
    }
    if ($token !== null) {
        $provided = $token;
    } else {
        $candidates = [
            $_POST['_csrf'] ?? '',
            $_POST['csrf_token'] ?? '',
            $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '',
        ];
        $provided = '';
        foreach ($candidates as $cand) {
            $cand = trim((string)$cand);
            if ($cand !== '') {
                $provided = $cand;
                break;
            }
        }
    }
    if ($provided === '') {
        return false;
    }
    return hash_equals($expected, $provided);
}

/**
 * Chặn yêu cầu POST thiếu hoặc sai CSRF token (hỗ trợ cả AJAX JSON và form truyền thống)
 */
function require_csrf_for_post(bool $expectJson = true): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (verify_csrf_token()) {
        return;
    }
    $msg = 'Phiên làm việc đã hết hạn hoặc thiếu mã bảo mật CSRF. Vui lòng tải lại trang và thử lại.';
    if ($expectJson) {
        apiResponse(false, 'LOI_CSRF', $msg, ['error' => $msg], [], null, 403);
    }
    header('Location: index.php?page=auth&err=csrf&msg=' . urlencode($msg));
    exit;
}

/**
 * Mã hóa JSON an toàn tuyệt đối để đặt trong thuộc tính HTML (onclick="..." hoặc onclick='...') — chống XSS & vỡ dấu ngoặc kép
 */
function json_attr($data): string
{
    $json = (string)json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP
    );
    return htmlspecialchars($json, ENT_QUOTES, 'UTF-8');
}

// Nạp cấu hình API cục bộ & Helper Trợ lý AI (nếu có)
if (file_exists(__DIR__ . '/env.local.php')) {
    require_once __DIR__ . '/env.local.php';
} elseif (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', '');
}
if (file_exists(APP_PATH . '/helpers/OpenAIClient.php')) {
    require_once APP_PATH . '/helpers/OpenAIClient.php';
}

// Polyfill cho môi trường PHP chưa bật mbstring
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($str, $encoding = 'UTF-8') {
        return strtolower($str);
    }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($str, $encoding = 'UTF-8') {
        return strtoupper($str);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = 'UTF-8') {
        return strlen($str);
    }
}
if (!function_exists('mb_strpos')) {
    function mb_strpos($haystack, $needle, $offset = 0, $encoding = 'UTF-8') {
        return strpos($haystack, $needle, $offset);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $encoding = 'UTF-8') {
        if (preg_match_all('/./us', (string)$str, $chars)) {
            $slice = $length === null ? array_slice($chars[0], (int)$start) : array_slice($chars[0], (int)$start, (int)$length);
            return implode('', $slice);
        }
        return $length === null ? substr((string)$str, (int)$start) : substr((string)$str, (int)$start, (int)$length);
    }
}

// Autoload Models & Controllers
spl_autoload_register(function ($class) {
    $fileList = [
        MODEL_PATH . '/' . $class . '.php',
        CONTROLLER_PATH . '/' . $class . '.php',
        CONFIG_PATH . '/' . $class . '.php'
    ];
    foreach ($fileList as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

/**
 * Trả về JSON cho các action API (gọi bằng fetch từ JS) rồi kết thúc request
 */
function jsonResponse($data, $statusCode = 200) {
    if (is_array($data)) {
        // Tự đồng bộ 2 chiều giữa contract Frontend (success/message/error) và contract Backend chuẩn (thanh_cong/ma_ket_qua/thong_bao)
        if (array_key_exists('success', $data) && !array_key_exists('thanh_cong', $data)) {
            $data['thanh_cong'] = (bool)$data['success'];
        } elseif (array_key_exists('thanh_cong', $data) && !array_key_exists('success', $data)) {
            $data['success'] = (bool)$data['thanh_cong'];
        }
        if (!array_key_exists('thong_bao', $data)) {
            $data['thong_bao'] = (string)($data['message'] ?? ($data['error'] ?? ''));
        }
        if (!array_key_exists('message', $data) && $data['thong_bao'] !== '') {
            $data['message'] = $data['thong_bao'];
        }
        if (empty($data['success']) && !array_key_exists('error', $data) && $data['thong_bao'] !== '') {
            $data['error'] = $data['thong_bao'];
        }
        if (!array_key_exists('ma_ket_qua', $data)) {
            $data['ma_ket_qua'] = !empty($data['success']) ? 'THANH_CONG' : 'LOI_XU_LY';
        }
        if (!array_key_exists('loi_theo_truong', $data)) {
            $data['loi_theo_truong'] = [];
        }
    }
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Helper phản hồi API hợp nhất chuẩn cả 2 tầng (Frontend JS & Backend TV1+TV2)
 */
function apiResponse(
    bool $ok,
    string $maKetQua,
    string $thongBao,
    array $duLieuBoSung = [],
    array $loiTheoTruong = [],
    ?array $phanTrang = null,
    int $statusCode = 200
): void {
    $payload = array_merge([
        'success'         => $ok,
        'thanh_cong'      => $ok,
        'ma_ket_qua'      => $maKetQua,
        'message'         => $thongBao,
        'thong_bao'       => $thongBao,
        'loi_theo_truong' => $loiTheoTruong,
        'phan_trang'      => $phanTrang,
    ], $duLieuBoSung);
    if (!$ok && !isset($payload['error'])) {
        $payload['error'] = $thongBao;
    }
    jsonResponse($payload, $statusCode);
}

/**
 * Render một view trực tiếp
 */
function renderView($view, $data = []) {
    extract($data);
    $viewFile = VIEW_PATH . '/' . $view . '.php';
    if (!file_exists($viewFile)) {
        $altView = str_replace('_', '-', $view);
        $altFile = VIEW_PATH . '/' . $altView . '.php';
        if (file_exists($altFile)) {
            $viewFile = $altFile;
        }
    }
    if (file_exists($viewFile)) {
        require $viewFile;
    } else {
        echo "<div style='color:red; padding:20px;'>Không tìm thấy view: " . htmlspecialchars($view) . "</div>";
    }
}

/**
 * Render layout Dashboard chung cho Admin, Bác sĩ và Nhân viên
 */
function renderDashboard($role, $view, $data = []) {
    $data['role'] = $role;
    $data['currentView'] = $view;
    extract($data);
    $dashboardLayout = LAYOUT_PATH . '/dashboard.php';
    if (file_exists($dashboardLayout)) {
        require $dashboardLayout;
    } else {
        renderView($role . '/' . $view, $data);
    }
}

function getCurrentRole() {
    return $_SESSION['role'] ?? null;
}

function isLoggedIn() {
    return isset($_SESSION['role']);
}

function formatMoney($amount) {
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function getRoleDisplayName($role) {
    $names = [
        'admin' => 'Chủ phòng khám (Admin)',
        'doctor' => 'Bác sĩ Nhi khoa',
        'staff' => 'Nhân viên (Lễ tân & Thu ngân)',
        'customer' => 'Phụ huynh bệnh nhi'
    ];
    return $names[$role] ?? $role;
}

/**
 * Định dạng tuổi bệnh nhi chuẩn y khoa:
 * - Bệnh nhi >= 1 tuổi: Chỉ hiển thị số tuổi (VD: "3 tuổi", "5 tuổi")
 * - Bệnh nhi < 1 tuổi: Hiển thị bằng tháng (VD: "8 tháng", "11 tháng")
 */
function formatChildAge($ageText) {
    if (empty($ageText)) return '';
    if (preg_match('/(\d+)\s*tuổi/iu', $ageText, $matches)) {
        return $matches[1] . ' tuổi';
    }
    if (preg_match('/(\d+)\s*tháng/iu', $ageText, $matches)) {
        $months = (int)$matches[1];
        if ($months < 12) {
            return $months . ' tháng';
        }
        $years = floor($months / 12);
        return $years . ' tuổi';
    }
    return $ageText;
}
