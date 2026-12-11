<?php
/**
 * AuthController - Quản lý Đăng nhập, Đăng ký Phụ huynh (KH-01, KH-03) & Đăng xuất chuẩn bảo mật.
 * - Mã hóa mật khẩu 1 chiều Bcrypt (PASSWORD_BCRYPT).
 * - Chống dò mật khẩu: sai 5 lần liên tiếp -> khóa tạm 5 phút (300 giây).
 * - Xác thực CSRF token cho mọi yêu cầu POST, tái tạo Session ID sau khi đăng nhập/đăng ký.
 * - Tuyệt đối không cho phép đăng nhập không mật khẩu qua URL hay đặt lại mật khẩu không xác minh.
 */
class AuthController
{
    public function index(): void
    {
        $this->login();
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            require_csrf_for_post(false);

            $ident = trim((string)($_POST['username'] ?? ($_POST['identifier'] ?? '')));
            $pass = (string)($_POST['password'] ?? '');

            if ($ident === '' || trim($pass) === '') {
                $this->redirectAuth('login', 'empty_credentials', 'Vui lòng nhập đầy đủ Số điện thoại / Email và mật khẩu.', $ident);
            }

            // Chuẩn hóa khóa định danh chống dò mật khẩu
            $khoaDinhDanh = strtolower($ident);
            $ktSdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($ident, false);
            if ($ktSdt['hop_le'] && !empty($ktSdt['gia_tri'])) {
                $khoaDinhDanh = (string)$ktSdt['gia_tri'];
            }

            $khoaTam = BoKiemTraDuLieu::kiem_tra_khoa_dang_nhap_tam_thoi($khoaDinhDanh);
            if ($khoaTam['dang_bi_khoa']) {
                $phut = (int)ceil($khoaTam['so_giay_con_lai'] / 60);
                $this->redirectAuth(
                    'login',
                    'locked_temp',
                    "Bạn đã nhập sai mật khẩu quá 5 lần liên tiếp. Vui lòng thử lại sau khoảng {$phut} phút.",
                    $ident
                );
            }

            $authRes = ClinicService::authenticateUser($ident, $pass);
            if (!empty($authRes['ok']) && !empty($authRes['user'])) {
                BoKiemTraDuLieu::xoa_dem_dang_nhap_sai($khoaDinhDanh);
                $this->establishSession($authRes['user']);
                header('Location: ' . ClinicService::getLandingUrlForActor($authRes['user']));
                exit;
            }

            $errCode = (string)($authRes['err'] ?? 'wrong_credentials');
            if ($errCode === 'inactive') {
                $lyDo = trim((string)($authRes['ly_do_khoa'] ?? ''));
                $msg = 'Tài khoản của bạn hiện đang bị tạm khóa.' . ($lyDo !== '' ? " Lý do: {$lyDo}." : '') . ' Vui lòng liên hệ Quầy Lễ tân hoặc Quản trị viên để được hỗ trợ.';
                $this->redirectAuth('login', 'inactive', $msg, $ident);
            }

            $ghiNhan = BoKiemTraDuLieu::ghi_nhan_dang_nhap_sai($khoaDinhDanh);
            if ($ghiNhan['da_bi_khoa']) {
                $this->redirectAuth(
                    'login',
                    'locked_temp',
                    'Bạn đã nhập sai thông tin đăng nhập 5 lần liên tiếp. Tài khoản tạm khóa đăng nhập trong 5 phút để đảm bảo an toàn.',
                    $ident
                );
            }
            $conLai = max(0, BoKiemTraDuLieu::SO_LAN_SAI_MAT_KHAU_TOI_DA - (int)$ghiNhan['so_lan_sai']);
            $this->redirectAuth(
                'login',
                'wrong_credentials',
                "Thông tin tài khoản hoặc mật khẩu chưa chính xác (còn {$conLai} lần thử).",
                $ident
            );
        }

        renderView('auth/login', [
            'pageTitle' => 'Đăng nhập & Đăng ký Hệ thống KidCare',
            'staffAccounts' => ClinicService::getStaff(),
            'customerAccounts' => ClinicService::getCustomers(),
            'settings' => ClinicService::getSettings(),
        ]);
    }

    public function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: index.php?page=auth&action=login&tab=register');
            exit;
        }
        require_csrf_for_post(false);

        $regRes = ClinicService::registerCustomerAccount($_POST);
        if (!empty($regRes['ok']) && !empty($regRes['user'])) {
            $this->establishSession($regRes['user']);
            header('Location: index.php?page=customer&action=account&tab=booking');
            exit;
        }

        $errCode = (string)($regRes['err'] ?? 'register_failed');
        $msg = (string)($regRes['message'] ?? 'Đăng ký tài khoản chưa thành công. Vui lòng kiểm tra lại thông tin.');
        $phone = trim((string)($_POST['phone'] ?? ''));
        $targetTab = ($errCode === 'phone_exists') ? 'login' : 'register';
        $this->redirectAuth($targetTab, $errCode, $msg, $phone);
    }

    public function forgot_password(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            require_csrf_for_post(false);
        }
        $settings = ClinicService::getSettings();
        $hotline = $settings['phone'] ?? '1900 8668';
        $this->redirectAuth(
            'forgot',
            'manual_verification_required',
            "Để bảo vệ an toàn hồ sơ bệnh nhi, hệ thống không cho phép đặt lại mật khẩu tự do chỉ bằng số điện thoại. Vui lòng gọi Hotline {$hotline} hoặc đến trực tiếp Quầy Lễ tân để xác minh và cấp lại mật khẩu."
        );
    }

    public function csrf_token(): void
    {
        jsonResponse([
            'success' => true,
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: index.php');
        exit;
    }

    private function establishSession(array $u): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['role'] = $u['role'] ?? 'customer';
        $_SESSION['auth_staff_id'] = (int)$u['id'];
        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'username' => (string)($u['username'] ?? ''),
            'name' => (string)($u['full_name'] ?? ''),
            'phone' => (string)($u['phone'] ?? ''),
            'email' => (string)($u['email'] ?? ''),
            'avatar' => (string)($u['avatar'] ?? 'KC'),
            'title' => (string)($u['title'] ?? ''),
            'role' => (string)($u['role'] ?? 'customer'),
        ];
        unset($_SESSION['active_staff_id'], $_SESSION['impersonator_staff_id'], $_SESSION['impersonator_origin_role'], $_SESSION['impersonate_staff_id']);
        // Giữ ổn định CSRF token nếu đã có trong phiên để tránh làm lỗi các tab đang mở
        if (empty($_SESSION['kc_csrf_token']) || !is_string($_SESSION['kc_csrf_token'])) {
            $_SESSION['kc_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function redirectAuth(string $tab, string $err, string $msg = '', string $u = ''): void
    {
        $qs = http_build_query(array_filter([
            'page' => 'auth',
            'action' => 'login',
            'tab' => $tab,
            'err' => $err,
            'msg' => $msg,
            'u' => $u,
        ], static fn($v) => $v !== ''));
        header('Location: index.php?' . $qs);
        exit;
    }
}
