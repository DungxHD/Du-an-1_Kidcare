<?php
/**
 * KidCare - Hệ thống quản lý phòng khám Nhi khoa thông minh
 * Unified Front Controller / Router (Customer, Staff, Doctor, Admin)
 */

session_start();

// Nạp cấu hình hệ thống & dữ liệu hợp nhất
require_once __DIR__ . '/app/config/config.php';
ClinicService::initSessionData();

// Tiếp nhận tham số định tuyến từ URL
$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? 'index';

// Chuẩn hóa route nếu truyền kiểu 'role/action' hoặc 'role_action' (VD: customer/booking, staff_queue)
if (strpos($page, '/') !== false) {
    $parts = explode('/', $page, 2);
    $page = $parts[0];
    $action = $parts[1];
} elseif (preg_match('/^(staff|customer|admin|doctor)_(.+)$/', $page, $matches)) {
    $page = $matches[1];
    $action = $matches[2];
}

// Xử lý đăng nhập tài khoản thật hoặc chọn nhanh vai trò/nhân sự
if ($page === 'auth' && $action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $regRes = ClinicService::registerCustomerAccount($_POST);
    if (!empty($regRes['ok']) && !empty($regRes['user'])) {
        $u = $regRes['user'];
        $_SESSION['role'] = $u['role'] ?? 'customer';
        $_SESSION['user'] = [
            'id' => $u['id'],
            'username' => $u['username'],
            'name' => $u['full_name'],
            'phone' => $u['phone'] ?? '',
            'email' => $u['email'] ?? '',
            'avatar' => $u['avatar'] ?? 'PH',
            'title' => $u['title'] ?? 'Phụ huynh',
            'role' => $u['role'] ?? 'customer',
        ];
        unset($_SESSION['auth_staff_id'], $_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role'], $_SESSION['impersonate_staff_id']);
        $_SESSION['auth_staff_id'] = (int)$u['id'];
        header('Location: index.php?page=customer&action=dashboard');
        exit;
    }
    header('Location: index.php?page=auth&tab=register&err=' . urlencode($regRes['err'] ?? 'register_failed') . '&msg=' . urlencode($regRes['message'] ?? ''));
    exit;
}

if ($page === 'auth' && $action === 'forgot_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = ClinicService::resetCustomerPassword((string)($_POST['phone'] ?? ''), (string)($_POST['new_password'] ?? ''));
    if (!empty($res['ok'])) {
        header('Location: index.php?page=auth&tab=login&reset_ok=1&u=' . urlencode((string)($_POST['phone'] ?? '')));
        exit;
    }
    header('Location: index.php?page=auth&tab=forgot&err=reset_failed&msg=' . urlencode($res['error'] ?? 'Không thể đặt lại mật khẩu.'));
    exit;
}

if ($page === 'auth' && $action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password']) && trim((string) $_POST['password']) !== '') {
    $ident = trim((string) ($_POST['username'] ?? ($_POST['identifier'] ?? '')));
    $pass = (string) $_POST['password'];
    $authRes = ClinicService::authenticateUser($ident, $pass);
    if (!empty($authRes['ok']) && !empty($authRes['user'])) {
        $u = $authRes['user'];
        $_SESSION['role'] = $u['role'];
        $_SESSION['user'] = [
            'id' => $u['id'],
            'username' => $u['username'],
            'name' => $u['full_name'],
            'phone' => $u['phone'] ?? '',
            'email' => $u['email'] ?? '',
            'avatar' => $u['avatar'] ?? 'KC',
            'title' => $u['title'] ?? '',
            'role' => $u['role'],
        ];
        unset($_SESSION['auth_staff_id'], $_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role'], $_SESSION['impersonate_staff_id']);
        $_SESSION['auth_staff_id'] = (int)$u['id'];
        header('Location: ' . ClinicService::getLandingUrlForActor($u));
        exit;
    }
    header('Location: index.php?page=auth&err=' . urlencode($authRes['err'] ?? 'wrong_password') . '&u=' . urlencode($ident));
    exit;
}

if ($page === 'auth' && $action === 'login') {
    $staffTarget = null;
    $reqUsername = trim($_POST['username'] ?? $_GET['username'] ?? '');
    $reqStaffId = (int)($_POST['staff_id'] ?? $_GET['staff_id'] ?? 0);
    $reqRole = trim($_POST['role'] ?? $_GET['role'] ?? '');

    if ($reqUsername !== '') {
        $staffTarget = ClinicService::findStaffByUsername($reqUsername);
        if (!$staffTarget) {
            header('Location: index.php?page=auth&err=not_found&u=' . urlencode($reqUsername));
            exit;
        }
    } elseif ($reqStaffId > 0) {
        $staffTarget = ClinicService::getStaffById($reqStaffId);
        if (!$staffTarget) {
            header('Location: index.php?page=auth&err=not_found');
            exit;
        }
    }

    if ($staffTarget !== null) {
        if (($staffTarget['status'] ?? 'active') !== 'active') {
            header('Location: index.php?page=auth&err=inactive&name=' . urlencode($staffTarget['full_name']));
            exit;
        }
        unset($_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role'], $_SESSION['user']);
        $_SESSION['auth_staff_id'] = (int)$staffTarget['id'];
        $_SESSION['role'] = $staffTarget['role'];
        header('Location: ' . ClinicService::getLandingUrlForActor($staffTarget));
        exit;
    }

    $allowedRoles = ['admin', 'doctor', 'staff', 'customer'];
    if (in_array($reqRole, $allowedRoles, true)) {
        unset($_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role'], $_SESSION['user']);
        $_SESSION['role'] = $reqRole;
        if ($reqRole === 'customer') {
            unset($_SESSION['auth_staff_id']);
            header('Location: index.php');
            exit;
        }
        $defaultStaff = ClinicService::getStaffById(ClinicService::getDefaultStaffIdForRole($reqRole));
        if ($defaultStaff) {
            $_SESSION['auth_staff_id'] = (int)$defaultStaff['id'];
            header('Location: ' . ClinicService::getLandingUrlForActor($defaultStaff));
            exit;
        }
    }
}

// Xử lý đăng xuất
if ($page === 'auth' && $action === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Điều hướng tới Controller tương ứng
$controllerName = ucfirst($page) . 'Controller';
$controllerFile = CONTROLLER_PATH . '/' . $controllerName . '.php';

if (file_exists($controllerFile)) {
    require_once $controllerFile;
    $controller = new $controllerName();

    // Chuẩn hóa tên action có dấu gạch nối (VD: medical-records -> medical_records)
    $normalizedAction = str_replace('-', '_', $action);
    if (method_exists($controller, $action)) {
        $controller->$action();
    } elseif ($normalizedAction !== $action && method_exists($controller, $normalizedAction)) {
        $controller->$normalizedAction();
    } elseif (is_callable([$controller, $action])) {
        $controller->$action();
    } else {
        $controller->index();
    }
} else {
    require_once CONTROLLER_PATH . '/HomeController.php';
    $controller = new HomeController();
    $controller->index();
}
