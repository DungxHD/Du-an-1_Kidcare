<?php
declare(strict_types=1);

/**
 * ============================================================================
 * FILE CONTROLLER 1/3: AuthController.php
 * Đường dẫn: app/controllers/AuthController.php
 * ============================================================================
 * Phục vụ Chức năng 4, 5, 6 | Biểu mẫu 1 (Đăng nhập), 2 (Đăng ký 4 ô), 3 (Quên mật khẩu 4 thông tin).
 * - Dùng Submit <form method="POST"> truyền thống + $_SESSION Flash Message.
 * - Giữ đúng 3 hàm cầu nối 1 dòng (login, logout, csrf_token) để 3 vai trò
 *   Admin / Bác sĩ / Nhân viên và kidcare-ui.js hoạt động nguyên vẹn.
 * ============================================================================
 */
class AuthController
{
    public function index(): void
    {
        $this->dang_nhap();
    }

    // 3 hàm cầu nối giữ tương thích cho Admin, Bác sĩ, Nhân viên và kidcare-ui.js
    public function login(): void { $this->dang_nhap(); }
    public function logout(): void { $this->dang_xuat(); }
    public function csrf_token(): void { $this->lay_ma_csrf(); }

    /**
     * [Chức năng 5 | Biểu mẫu 1] Hiển thị trang xác thực và xử lý đăng nhập.
     * Route: GET/POST index.php?page=auth&action=dang_nhap
     */
    public function dang_nhap(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            require_csrf_for_post(false);

            $dinh_danh = trim((string)($_POST['so_dien_thoai'] ?? $_POST['username'] ?? $_POST['identifier'] ?? ''));
            $mat_khau = (string)($_POST['mat_khau'] ?? $_POST['password'] ?? '');

            $ket_qua = KhachHangModel::dang_nhap_tai_khoan($dinh_danh, $mat_khau);
            if ($ket_qua['thanh_cong'] && is_array($ket_qua['du_lieu'])) {
                $this->khoi_tao_phien_dang_nhap($ket_qua['du_lieu']);
                $duong_dan_dich = (($ket_qua['du_lieu']['role'] ?? '') === 'customer')
                    ? 'index.php?page=customer&action=tai_khoan'
                    : ClinicService::getLandingUrlForActor($ket_qua['du_lieu']);
                header('Location: ' . $duong_dan_dich);
                exit;
            }

            $this->chuyen_huong_kem_thong_bao(false, $ket_qua['thong_bao'], 'dang_nhap', $dinh_danh, $ket_qua['loi_theo_truong']);
        }

        $thong_bao_tam = $this->lay_va_xoa_thong_bao_tam();
        if ($thong_bao_tam === null && (!empty($_GET['err']) || !empty($_GET['ma_loi']))) {
            $ma_loi_url = trim((string)($_GET['err'] ?? $_GET['ma_loi'] ?? ''));
            $noi_dung_url = trim((string)($_GET['msg'] ?? $_GET['thong_bao'] ?? ''));
            if ($noi_dung_url === '') {
                $noi_dung_url = match ($ma_loi_url) {
                    'auth_required', 'login_required', 'yeu_cau_dang_nhap' => 'Vui lòng đăng nhập tài khoản phù hợp để tiếp tục.',
                    'csrf' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                    default => 'Thao tác chưa thành công. Vui lòng kiểm tra lại thông tin.',
                };
            }
            $thong_bao_tam = [
                'thanh_cong'      => false,
                'noi_dung'        => $noi_dung_url,
                'tab'             => 'dang_nhap',
                'so_dien_thoai'   => trim((string)($_GET['sdt'] ?? $_GET['u'] ?? '')),
                'loi_theo_truong' => [],
            ];
        }

        renderView('auth/login', [
            'tieu_de_trang'       => 'Đăng nhập & Đăng ký — KidCare',
            'thong_bao_tam'       => $thong_bao_tam,
            'cau_hinh_phong_kham' => ClinicService::getSettings(),
        ]);
    }

    /**
     * [Chức năng 4 | Biểu mẫu 2] Xử lý đăng ký tài khoản phụ huynh mới gọn nhẹ (chỉ 4 ô bắt buộc).
     * Route: POST index.php?page=auth&action=dang_ky
     */
    public function dang_ky(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: index.php?page=auth&action=dang_nhap&tab=dang_ky');
            exit;
        }

        require_csrf_for_post(false);

        $ket_qua = KhachHangModel::dang_ky_tai_khoan($_POST);
        if ($ket_qua['thanh_cong'] && is_array($ket_qua['du_lieu'])) {
            $this->khoi_tao_phien_dang_nhap($ket_qua['du_lieu']);
            header('Location: index.php?page=customer&action=tai_khoan&tab=dat_lich');
            exit;
        }

        $so_dien_thoai = trim((string)($_POST['so_dien_thoai'] ?? $_POST['phone'] ?? ''));
        $du_lieu_cu = [
            'ho_va_ten'     => trim((string)($_POST['ho_va_ten'] ?? $_POST['ho_ten'] ?? '')),
            'so_dien_thoai' => $so_dien_thoai,
        ];
        $tab_dich = ($ket_qua['ma_ket_qua'] === 'SO_DIEN_THOAI_DA_TON_TAI') ? 'dang_nhap' : 'dang_ky';
        $this->chuyen_huong_kem_thong_bao(false, $ket_qua['thong_bao'], $tab_dich, $so_dien_thoai, $ket_qua['loi_theo_truong'], $du_lieu_cu);
    }

    /**
     * [Chức năng 6 | Biểu mẫu 3] Xử lý quên mật khẩu bằng đối chiếu 4 thông tin cá nhân đã lưu.
     * Route: POST index.php?page=auth&action=quen_mat_khau
     */
    public function quen_mat_khau(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: index.php?page=auth&action=dang_nhap&tab=quen_mat_khau');
            exit;
        }

        require_csrf_for_post(false);

        $ket_qua = KhachHangModel::dat_lai_mat_khau_khi_quen($_POST);
        $so_dien_thoai = trim((string)($_POST['so_dien_thoai'] ?? $_POST['phone'] ?? ''));

        if ($ket_qua['thanh_cong']) {
            $this->chuyen_huong_kem_thong_bao(true, $ket_qua['thong_bao'], 'dang_nhap', $so_dien_thoai);
        }

        $du_lieu_cu = [
            'so_dien_thoai' => $so_dien_thoai,
            'ho_va_ten'     => trim((string)($_POST['ho_va_ten'] ?? $_POST['ho_ten'] ?? '')),
            'ngay_sinh'     => trim((string)($_POST['ngay_sinh'] ?? '')),
            'so_cccd'       => trim((string)($_POST['so_cccd'] ?? '')),
        ];
        $this->chuyen_huong_kem_thong_bao(false, $ket_qua['thong_bao'], 'quen_mat_khau', $so_dien_thoai, $ket_qua['loi_theo_truong'], $du_lieu_cu);
    }

    /**
     * Cấp mã CSRF mới cho các biểu mẫu thao tác bên trong hệ thống.
     * Route: GET index.php?page=auth&action=lay_ma_csrf
     */
    public function lay_ma_csrf(): void
    {
        $ma_csrf = csrf_token();
        jsonResponse([
            'thanh_cong' => true,
            'ma_csrf'    => $ma_csrf,
            'csrf_token' => $ma_csrf,
        ]);
    }

    /**
     * [Chức năng 5] Đăng xuất an toàn, xóa sạch session và cookie phiên.
     * Route: GET index.php?page=auth&action=dang_xuat
     */
    public function dang_xuat(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $tham_so = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $tham_so['path'], $tham_so['domain'], $tham_so['secure'], $tham_so['httponly']);
        }
        session_destroy();
        header('Location: index.php');
        exit;
    }

    private function khoi_tao_phien_dang_nhap(array $tai_khoan): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['role'] = (string)($tai_khoan['role'] ?? 'customer');
        $_SESSION['auth_staff_id'] = (int)$tai_khoan['id'];
        $_SESSION['user'] = [
            'id'       => (int)$tai_khoan['id'],
            'username' => (string)($tai_khoan['username'] ?? ''),
            'name'     => (string)($tai_khoan['full_name'] ?? ''),
            'phone'    => (string)($tai_khoan['phone'] ?? ''),
            'email'    => (string)($tai_khoan['email'] ?? ''),
            'avatar'   => (string)($tai_khoan['avatar'] ?? 'KC'),
            'title'    => (string)($tai_khoan['title'] ?? ''),
            'role'     => (string)($tai_khoan['role'] ?? 'customer'),
        ];
        unset(
            $_SESSION['active_staff_id'],
            $_SESSION['impersonator_staff_id'],
            $_SESSION['impersonator_origin_role'],
            $_SESSION['impersonate_staff_id']
        );
        if (empty($_SESSION['kc_csrf_token']) || !is_string($_SESSION['kc_csrf_token'])) {
            $_SESSION['kc_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function chuyen_huong_kem_thong_bao(
        bool $thanh_cong,
        string $noi_dung,
        string $tab = 'dang_nhap',
        string $so_dien_thoai = '',
        array $loi_theo_truong = [],
        array $du_lieu_cu = []
    ): void {
        $_SESSION['thong_bao_xac_thuc'] = [
            'thanh_cong'      => $thanh_cong,
            'noi_dung'        => $noi_dung,
            'tab'             => $tab,
            'so_dien_thoai'   => $so_dien_thoai,
            'loi_theo_truong' => $loi_theo_truong,
            'du_lieu_cu'      => $du_lieu_cu,
        ];

        $duong_dan = 'index.php?page=auth&action=dang_nhap';
        if ($tab !== '' && $tab !== 'dang_nhap') {
            $duong_dan .= '&tab=' . urlencode($tab);
        }
        header('Location: ' . $duong_dan);
        exit;
    }

    private function lay_va_xoa_thong_bao_tam(): ?array
    {
        $thong_bao_tam = $_SESSION['thong_bao_xac_thuc'] ?? null;
        unset($_SESSION['thong_bao_xac_thuc']);
        return is_array($thong_bao_tam) ? $thong_bao_tam : null;
    }
}
