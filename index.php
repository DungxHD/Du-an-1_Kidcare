<?php
/**
 * KidCare - Hệ thống quản lý phòng khám Nhi khoa thông minh
 * Unified MVC Front Controller / Router (Customer, Staff, Doctor, Admin)
 */

session_start();

// Nạp cấu hình hệ thống, kết nối PDO, CSRF, Bộ kiểm tra chuẩn TV1+TV2
require_once __DIR__ . '/app/config/config.php';
ClinicService::initSessionData();
// Đảm bảo phiên làm việc luôn có CSRF token sẵn sàng
csrf_token();

// Tiếp nhận tham số định tuyến từ URL
$page = trim((string)($_GET['page'] ?? 'home'));
$action = trim((string)($_GET['action'] ?? 'index'));

// Chuẩn hóa route kiểu 'role/action' hoặc 'role_action' (VD: customer/booking, staff_reception)
if (strpos($page, '/') !== false) {
    $parts = explode('/', $page, 2);
    $page = $parts[0];
    $action = $parts[1];
} elseif (preg_match('/^(staff|customer|admin|doctor|auth)_(.+)$/', $page, $matches)) {
    $page = $matches[1];
    $action = $matches[2];
}

// Chỉ cho phép tên controller gồm ký tự chữ cái hợp lệ (chống path traversal)
$page = preg_replace('/[^a-zA-Z]/', '', $page) ?: 'home';
$action = preg_replace('/[^a-zA-Z0-9_\-]/', '', $action) ?: 'index';

// Điều hướng tới Controller tương ứng theo kiến trúc MVC thuần
$controllerName = ucfirst(strtolower($page)) . 'Controller';
$controllerFile = CONTROLLER_PATH . '/' . $controllerName . '.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $controller = new $controllerName();

    $normalizedAction = str_replace('-', '_', $action);
    if (method_exists($controller, $action)) {
        $controller->$action();
    } elseif ($normalizedAction !== $action && method_exists($controller, $normalizedAction)) {
        $controller->$normalizedAction();
    } else {
        $controller->index();
    }
} else {
    require_once CONTROLLER_PATH . '/HomeController.php';
    $controller = new HomeController();
    $controller->index();
}
