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

// Demo identity mặc định cho cổng Phụ huynh (Khách hàng)
define('CUSTOMER_DEMO_PHONE', '0987654001');

// Khởi tạo tầng kết nối cơ sở dữ liệu PDO (MySQL chính / SQLite dự phòng)
if (file_exists(__DIR__ . '/Database.php')) {
    require_once __DIR__ . '/Database.php';
}

function getActiveCustomerPhone(): string
{
    $phone = trim((string) ($_SESSION['user']['phone'] ?? ''));
    return $phone !== '' ? $phone : CUSTOMER_DEMO_PHONE;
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
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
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
