<?php
declare(strict_types=1);

/**
 * ============================================================================
 * TỆP 1/3: BoKiemTraDuLieu.php
 * DỰ ÁN: Hệ thống Quản lý Phòng khám Nhi khoa KidCare (Backend TV1 + TV2)
 * NGUỒN ĐẶC TẢ DUY NHẤT: Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt
 * ============================================================================
 * Nhiệm vụ:
 *   - Chứa toàn bộ hàm chuẩn hóa dữ liệu, validate form, bảo mật mật khẩu,
 *     chống đăng nhập sai liên tiếp, cấu hình động 3 ca khám của Admin,
 *     xếp khung nối tiếp nhiều bác sĩ, phân trang, chuẩn hóa dữ liệu trả về
 *     và khởi tạo cấu trúc bảng CSDL sạch chuẩn hóa (MySQL 8.0 / SQLite PDO).
 *   - Quy ước đặt tên: 100% tiếng Việt không dấu (snake_case), sạch, dễ đọc.
 * ============================================================================
 */

class BoKiemTraDuLieu
{
    /** Danh sách 3 ca mặc định khi Admin chưa chỉnh sửa (Quy ước 1) */
    public const CA_MAC_DINH = [
        'SANG'  => ['ten_ca' => 'Ca sáng',  'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '11:00', 'do_dai_khung_phut' => 60],
        'CHIEU' => ['ten_ca' => 'Ca chiều', 'gio_bat_dau' => '14:00', 'gio_ket_thuc' => '17:00', 'do_dai_khung_phut' => 60],
        'TOI'   => ['ten_ca' => 'Ca tối',   'gio_bat_dau' => '18:00', 'gio_ket_thuc' => '20:00', 'do_dai_khung_phut' => 60],
    ];

    /** Mốc thời gian tối thiểu trước giờ hẹn để Khách Online được tự Đổi/Hủy (Quy ước 3) */
    public const PHUT_TOI_THIEU_TRUOC_HEN_DE_KHACH_SUA = 60;

    /** Ngưỡng chống dò mật khẩu: sai tối đa 5 lần liên tiếp -> khóa tạm 5 phút */
    public const SO_LAN_SAI_MAT_KHAU_TOI_DA = 5;
    public const SO_GIAY_KHOA_DANG_NHAP_TAM = 300;

    /** Giới hạn phân trang mặc định & tối đa */
    public const SO_DONG_MOI_TRANG_MAC_DINH = 15;
    public const SO_DONG_MOI_TRANG_TOI_DA   = 50;

    /** Nhóm trạng thái được coi là lịch hẹn đang mở / còn hiệu lực */
    public const TRANG_THAI_LICH_DANG_MO = [
        'DA_DAT_LICH',
        'CHUA_DEN',
        'DA_DEN_THIEU_THONG_TIN',
        'CHO_KHAM',
    ];

    /** Bản đồ nhãn tiếng Việt hiển thị trên Cổng Phụ huynh (TV1) */
    public const NHAN_TRANG_THAI_KHACH_HANG = [
        'DA_DAT_LICH'            => 'Đã đặt lịch',
        'DA_HUY'                 => 'Đã hủy',
        'CHUA_DEN'               => 'Chưa đến',
        'DA_DEN_THIEU_THONG_TIN' => 'Đã đến - Thiếu thông tin',
        'CHO_KHAM'               => 'Chờ khám',
        'DANG_KHAM'              => 'Đang khám',
        'CHO_THANH_TOAN'         => 'Chờ thanh toán',
        'DA_THANH_TOAN'          => 'Đã thanh toán',
        'DA_HUY_LUOT'            => 'Đã hủy lượt',
        'KHACH_VANG_MAT'         => 'Vắng mặt',
    ];

    /**
     * Mục đích:
     *   Tạo cấu trúc mảng phản hồi chuẩn duy nhất cho mọi hàm Backend TV1 & TV2
     *   để Frontend (thành viên G) luôn đọc theo 1 hợp đồng dữ liệu thống nhất.
     * Logic:
     *   Đóng gói 6 khóa cố định gồm cờ thành công, mã kết quả, thông báo tiếng Việt,
     *   danh sách lỗi gắn theo từng ô input, dữ liệu chính và thông tin phân trang.
     * Biến đầu vào:
     *   - $thanh_cong      : true nếu xử lý thành công (kể cả danh sách rỗng), false nếu lỗi.
     *   - $ma_ket_qua      : Mã định danh ngắn (VD: THANH_CONG, DANH_SACH_RONG, LOI_DU_LIEU...).
     *   - $thong_bao       : Câu thông báo thân thiện hiển thị trực tiếp cho người dùng.
     *   - $du_lieu         : Dữ liệu trả về (mảng bản ghi, đối tượng chi tiết hoặc null).
     *   - $loi_theo_truong : Mảng ánh xạ ['ten_truong' => 'Nội dung lỗi'] để tô đỏ từng ô form.
     *   - $phan_trang      : Thông tin phân trang (nếu hàm trả danh sách), ngược lại null.
     */
    public static function tao_ket_qua(
        bool $thanh_cong,
        string $ma_ket_qua,
        string $thong_bao,
        mixed $du_lieu = null,
        array $loi_theo_truong = [],
        ?array $phan_trang = null
    ): array {
        return [
            'thanh_cong'      => $thanh_cong,
            'ma_ket_qua'      => $ma_ket_qua,
            'thong_bao'       => $thong_bao,
            'loi_theo_truong' => $loi_theo_truong,
            'du_lieu'         => $du_lieu,
            'phan_trang'      => $phan_trang,
        ];
    }

    /**
     * Mục đích:
     *   Xuất mảng kết quả chuẩn thành chuỗi JSON UTF-8 cho các yêu cầu AJAX / Live Search.
     * Logic:
     *   Gán mã trạng thái HTTP phù hợp, thiết lập header JSON tiếng Việt và in JSON.
     * Biến đầu vào:
     *   - $ket_qua : Mảng trả về từ hàm tao_ket_qua().
     *   - $ma_http : Mã HTTP (mặc định 200; dùng 400/403/404/422/500 nếu gọi kiểu REST API).
     */
    public static function tra_ve_json(array $ket_qua, int $ma_http = 200): void
    {
        if (!headers_sent()) {
            http_response_code($ma_http);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($ket_qua, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Mục đích:
     *   Lấy thời điểm hiện tại chuẩn múi giờ Việt Nam (Asia/Ho_Chi_Minh).
     * Logic:
     *   Nếu có truyền $thoi_diem_gia_lap (phục vụ kiểm thử tự động) thì dùng luôn,
     *   ngược lại tạo DateTimeImmutable mới theo múi giờ Việt Nam.
     * Biến đầu vào:
     *   - $thoi_diem_gia_lap : Mốc thời gian tùy chọn để kiểm thử các ca Sáng/Chiều/Tối.
     */
    public static function lay_thoi_diem_hien_tai(?DateTimeImmutable $thoi_diem_gia_lap = null): DateTimeImmutable
    {
        $mui_gio_vn = new DateTimeZone('Asia/Ho_Chi_Minh');
        if ($thoi_diem_gia_lap !== null) {
            return $thoi_diem_gia_lap->setTimezone($mui_gio_vn);
        }
        return new DateTimeImmutable('now', $mui_gio_vn);
    }

    /**
     * Mục đích:
     *   Chuẩn hóa chuỗi tiếng Việt về chữ thường, không dấu, gọn khoảng trắng
     *   để phục vụ tìm kiếm Live Search (Form LT-01, LT-05) và chống tạo trùng hồ sơ (Form LT-08).
     * Logic:
     *   1. Bỏ khoảng trắng thừa đầu/cuối và gom nhiều khoảng trắng thành 1 dấu cách.
     *   2. Thay thế toàn bộ nguyên âm có dấu và chữ đ/Đ sang chữ Latin không dấu.
     *   3. Đưa toàn bộ chuỗi về chữ thường.
     * Biến đầu vào:
     *   - $chuoi_goc : Chuỗi văn bản tiếng Việt bất kỳ.
     */
    public static function chuan_hoa_chuoi_khong_dau(string $chuoi_goc): string
    {
        $chuoi = trim(preg_replace('/\s+/u', ' ', $chuoi_goc) ?? '');
        if ($chuoi === '') {
            return '';
        }

        $bang_thay_the = [
            '/[àáạảãâầấậẩẫăằắặẳẵÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ]/u' => 'a',
            '/[èéẹẻẽêềếệểễÈÉẸẺẼÊỀẾỆỂỄ]/u'             => 'e',
            '/[ìíịỉĩÌÍỊỈĨ]/u'                         => 'i',
            '/[òóọỏõôồốộổỗơờớợởỡÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ]/u' => 'o',
            '/[ùúụủũưừứựửữÙÚỤỦŨƯỪỨỰỬỮ]/u'             => 'u',
            '/[ỳýỵỷỹỲÝỴỶỸ]/u'                         => 'y',
            '/[đĐ]/u'                                 => 'd',
        ];

        $chuoi = (string)preg_replace(array_keys($bang_thay_the), array_values($bang_thay_the), $chuoi);
        return strtolower($chuoi);
    }

    /**
     * Mục đích:
     *   Làm sạch, chuẩn hóa và kiểm tra hợp lệ Số điện thoại di động Việt Nam.
     * Logic:
     *   - Xóa khoảng trắng, dấu chấm, dấu gạch ngang, ngoặc đơn mà phụ huynh hay nhập.
     *   - Tự động chuyển tiền tố '+84' hoặc '84' (11 chữ số) về đầu '0' để lưu 1 định dạng duy nhất.
     *   - Kiểm tra đúng 10 chữ số, bắt đầu bằng đầu số di động VN hợp lệ (03, 05, 07, 08, 09).
     *   - Nếu sai định dạng hoặc rỗng -> trả lỗi rõ ràng bằng tiếng Việt.
     * Biến đầu vào:
     *   - $sdt_tho  : Chuỗi SĐT người dùng nhập từ form.
     *   - $bat_buoc : true nếu trường bắt buộc, false nếu là SĐT phụ tùy chọn.
     */
    public static function chuan_hoa_va_kiem_tra_sdt(string $sdt_tho, bool $bat_buoc = true): array
    {
        $chuoi_sach = preg_replace('/[\s\.\-\(\)]+/', '', trim($sdt_tho)) ?? '';

        if ($chuoi_sach === '') {
            if (!$bat_buoc) {
                return ['hop_le' => true, 'gia_tri' => null, 'loi' => null];
            }
            return ['hop_le' => false, 'gia_tri' => '', 'loi' => 'Vui lòng nhập số điện thoại.'];
        }

        // Quy đổi định dạng quốc tế +84xxxxxxxxx hoặc 84xxxxxxxxx về 0xxxxxxxxx
        if (str_starts_with($chuoi_sach, '+84')) {
            $chuoi_sach = '0' . substr($chuoi_sach, 3);
        } elseif (str_starts_with($chuoi_sach, '84') && strlen($chuoi_sach) === 11) {
            $chuoi_sach = '0' . substr($chuoi_sach, 2);
        }

        if (!preg_match('/^0(3|5|7|8|9)[0-9]{8}$/', $chuoi_sach)) {
            return [
                'hop_le'  => false,
                'gia_tri' => $chuoi_sach,
                'loi'     => 'Số điện thoại không hợp lệ. Vui lòng nhập đúng 10 số di động Việt Nam (VD: 0909123456).',
            ];
        }

        return ['hop_le' => true, 'gia_tri' => $chuoi_sach, 'loi' => null];
    }

    /**
     * Mục đích:
     *   Che 3 chữ số ở giữa của SĐT (VD: 090xxx4567) để bảo mật thông tin phụ huynh
     *   khi hiển thị kết quả Thanh tra cứu hồ sơ (Form LT-05) ở Luồng LT-4 bước xác minh SĐT khác.
     * Logic:
     *   Giữ 3 ký tự đầu và 4 ký tự cuối, thay phần giữa bằng 'xxx'.
     * Biến đầu vào:
     *   - $sdt : Số điện thoại chuẩn 10 số.
     */
    public static function che_giua_so_dien_thoai(string $sdt): string
    {
        $sdt_sach = trim($sdt);
        if (strlen($sdt_sach) < 7) {
            return $sdt_sach;
        }
        return substr($sdt_sach, 0, 3) . 'xxx' . substr($sdt_sach, -4);
    }

    /**
     * Mục đích:
     *   Kiểm tra hợp lệ Họ tên phụ huynh hoặc Họ tên bệnh nhi.
     * Logic:
     *   - Gom khoảng trắng thừa, chặn rỗng, yêu cầu từ 2 đến 100 ký tự.
     *   - Chỉ cho phép chữ cái Unicode tiếng Việt, khoảng trắng, dấu chấm và dấu gạch nối.
     * Biến đầu vào:
     *   - $ho_ten      : Chuỗi họ tên cần kiểm tra.
     *   - $nhan_truong : Tên hiển thị trong thông báo lỗi (VD: 'Họ tên phụ huynh', 'Họ tên bé').
     *   - $bat_buoc    : true nếu bắt buộc nhập.
     */
    public static function kiem_tra_ho_ten(string $ho_ten, string $nhan_truong = 'Họ tên', bool $bat_buoc = true): array
    {
        $gia_tri = trim(preg_replace('/\s+/u', ' ', $ho_ten) ?? '');

        if ($gia_tri === '') {
            if (!$bat_buoc) {
                return ['hop_le' => true, 'gia_tri' => null, 'loi' => null];
            }
            return ['hop_le' => false, 'gia_tri' => '', 'loi' => "Vui lòng nhập {$nhan_truong}."];
        }

        $do_dai = mb_strlen($gia_tri, 'UTF-8');
        if ($do_dai < 2 || $do_dai > 100) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => "{$nhan_truong} phải dài từ 2 đến 100 ký tự."];
        }

        if (!preg_match('/^[\p{L}\s\.\-\']+$/u', $gia_tri)) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => "{$nhan_truong} chỉ được chứa chữ cái, không chứa số hoặc ký tự lạ."];
        }

        return ['hop_le' => true, 'gia_tri' => $gia_tri, 'loi' => null];
    }

    /**
     * Mục đích:
     *   Kiểm tra định dạng Email (trường tùy chọn trên Form Đăng ký & Hồ sơ).
     * Logic:
     *   Nếu rỗng thì chấp nhận null; nếu có nhập thì kiểm tra bằng filter_var chuẩn PHP.
     * Biến đầu vào:
     *   - $email : Chuỗi email người dùng nhập.
     */
    public static function kiem_tra_email_tuy_chon(?string $email): array
    {
        $gia_tri = trim((string)$email);
        if ($gia_tri === '') {
            return ['hop_le' => true, 'gia_tri' => null, 'loi' => null];
        }
        if (strlen($gia_tri) > 120 || filter_var($gia_tri, FILTER_VALIDATE_EMAIL) === false) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Email không đúng định dạng (VD: ten@gmail.com).'];
        }
        return ['hop_le' => true, 'gia_tri' => strtolower($gia_tri), 'loi' => null];
    }

    /**
     * Mục đích:
     *   Kiểm tra Số CCCD (12 chữ số, tùy chọn ở Form KH-04 & Form LT-08).
     * Logic:
     *   Xóa khoảng trắng; nếu rỗng trả null; nếu có nhập bắt buộc đúng 12 chữ số.
     * Biến đầu vào:
     *   - $so_cccd : Chuỗi số CCCD người dùng nhập.
     */
    public static function kiem_tra_cccd_tuy_chon(?string $so_cccd): array
    {
        $gia_tri = preg_replace('/\s+/', '', trim((string)$so_cccd)) ?? '';
        if ($gia_tri === '') {
            return ['hop_le' => true, 'gia_tri' => null, 'loi' => null];
        }
        if (!preg_match('/^[0-9]{12}$/', $gia_tri)) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Số CCCD phải gồm đúng 12 chữ số.'];
        }
        return ['hop_le' => true, 'gia_tri' => $gia_tri, 'loi' => null];
    }

    /**
     * Mục đích:
     *   Kiểm tra mật khẩu theo chính sách an toàn nhưng thân thiện với Phụ huynh.
     * Logic:
     *   - Độ dài bắt buộc từ 6 đến 64 ký tự (không ép chữ hoa hay ký tự đặc biệt phức tạp).
     *   - Không chấp nhận mật khẩu rỗng, toàn khoảng trắng hoặc có khoảng trắng thừa đầu/cuối.
     *   - Nếu truyền $nhap_lai_mat_khau -> kiểm tra khớp chính xác 100%.
     * Biến đầu vào:
     *   - $mat_khau          : Mật khẩu người dùng nhập.
     *   - $nhap_lai_mat_khau : Mật khẩu nhập lại (truyền null nếu chỉ kiểm tra 1 ô).
     */
    public static function kiem_tra_mat_khau(string $mat_khau, ?string $nhap_lai_mat_khau = null): array
    {
        if (trim($mat_khau) === '') {
            return ['hop_le' => false, 'loi' => 'Vui lòng nhập mật khẩu.', 'truong_loi' => 'mat_khau'];
        }

        if ($mat_khau !== trim($mat_khau)) {
            return ['hop_le' => false, 'loi' => 'Mật khẩu không được chứa khoảng trắng ở đầu hoặc cuối.', 'truong_loi' => 'mat_khau'];
        }

        $do_dai = mb_strlen($mat_khau, 'UTF-8');
        if ($do_dai < 6 || $do_dai > 64) {
            return ['hop_le' => false, 'loi' => 'Mật khẩu cần dài từ 6 đến 64 ký tự.', 'truong_loi' => 'mat_khau'];
        }

        if ($nhap_lai_mat_khau !== null && $mat_khau !== $nhap_lai_mat_khau) {
            return ['hop_le' => false, 'loi' => 'Mật khẩu nhập lại không khớp. Vui lòng kiểm tra lại.', 'truong_loi' => 'nhap_lai_mat_khau'];
        }

        return ['hop_le' => true, 'loi' => null, 'truong_loi' => null];
    }

    /**
     * Mục đích:
     *   Mã hóa mật khẩu một chiều (One-way Hashing) bằng thuật toán Bcrypt chuẩn PHP.
     * Logic:
     *   Dùng password_hash(..., PASSWORD_BCRYPT) có muối (salt) ngẫu nhiên từng tài khoản;
     *   không thể giải mã ngược để bảo vệ tuyệt đối mật khẩu của phụ huynh.
     * Biến đầu vào:
     *   - $mat_khau_goc : Mật khẩu thuần đã qua kiểm tra hợp lệ.
     */
    public static function ma_hoa_mat_khau(string $mat_khau_goc): string
    {
        return password_hash($mat_khau_goc, PASSWORD_BCRYPT);
    }

    /**
     * Mục đích:
     *   Đối chiếu mật khẩu người dùng nhập với chuỗi băm Bcrypt lưu trong CSDL.
     * Logic:
     *   Sử dụng hàm password_verify() chống tấn công đo thời gian (timing attack).
     * Biến đầu vào:
     *   - $mat_khau_nhap : Mật khẩu người dùng gửi lên lúc đăng nhập / đổi mật khẩu.
     *   - $mat_khau_bam  : Chuỗi Bcrypt đọc từ cột mat_khau_ma_hoa trong CSDL.
     */
    public static function kiem_tra_khop_mat_khau(string $mat_khau_nhap, string $mat_khau_bam): bool
    {
        if ($mat_khau_nhap === '' || $mat_khau_bam === '') {
            return false;
        }
        return password_verify($mat_khau_nhap, $mat_khau_bam);
    }

    /**
     * Mục đích:
     *   Kiểm tra định danh đăng nhập có đang bị khóa tạm 5 phút do nhập sai quá 5 lần hay không.
     * Logic:
     *   Đọc bộ đếm theo khóa định danh trong $_SESSION; nếu đã hết thời gian khóa thì tự xóa khóa.
     * Biến đầu vào:
     *   - $khoa_dinh_danh : SĐT / Username / Email đã chuẩn hóa chữ thường.
     */
    /**
     * Khóa lưu trạng thái chống dò mật khẩu bền vững trong bảng cau_hinh_he_thong.
     */
    private static function tao_khoa_luu_chong_do(string $khoa_dinh_danh): string
    {
        return 'chong_do_mk_' . md5(mb_strtolower(trim($khoa_dinh_danh), 'UTF-8'));
    }

    /**
     * Đọc bản ghi chống dò mật khẩu từ CSDL (bảng cau_hinh_he_thong), dự phòng $_SESSION nếu CSDL chưa sẵn sàng.
     */
    private static function doc_du_lieu_chong_do(string $khoa_dinh_danh): ?array
    {
        $khoa_db = self::tao_khoa_luu_chong_do($khoa_dinh_danh);
        if (class_exists('Database')) {
            try {
                $raw = Database::fetchValue('SELECT gia_tri FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ? LIMIT 1', [$khoa_db], '');
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
                return null;
            } catch (Throwable $e) {
                // Dự phòng đọc từ session bên dưới
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $du_lieu = $_SESSION['kidcare_chong_do_mk'][$khoa_dinh_danh] ?? null;
            return is_array($du_lieu) ? $du_lieu : null;
        }
        return null;
    }

    /**
     * Ghi bản ghi chống dò mật khẩu bền vững vào CSDL (cau_hinh_he_thong) và đồng bộ session.
     */
    private static function ghi_du_lieu_chong_do(string $khoa_dinh_danh, array $du_lieu): void
    {
        $khoa_db = self::tao_khoa_luu_chong_do($khoa_dinh_danh);
        if (class_exists('Database')) {
            try {
                $json = json_encode($du_lieu, JSON_UNESCAPED_UNICODE);
                if (Database::driver() === 'sqlite') {
                    Database::execute(
                        'INSERT OR REPLACE INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES (?, ?)',
                        [$khoa_db, $json]
                    );
                } else {
                    Database::execute(
                        'INSERT INTO cau_hinh_he_thong (khoa_cau_hinh, gia_tri) VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri)',
                        [$khoa_db, $json]
                    );
                }
            } catch (Throwable $e) {
                // Dự phòng lưu vào session bên dưới
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['kidcare_chong_do_mk'][$khoa_dinh_danh] = $du_lieu;
        }
    }

    /**
     * Mục đích:
     *   Kiểm tra định danh đăng nhập/quên mật khẩu có đang bị khóa tạm 5 phút hay không.
     * Logic:
     *   Đọc bộ đếm bền vững từ CSDL (cau_hinh_he_thong) thay vì chỉ dựa vào $_SESSION
     *   để chống vượt khóa bằng cách xóa cookie PHPSESSID.
     */
    public static function kiem_tra_khoa_dang_nhap_tam_thoi(string $khoa_dinh_danh): array
    {
        $du_lieu_khoa = self::doc_du_lieu_chong_do($khoa_dinh_danh);
        if (!is_array($du_lieu_khoa)) {
            return ['dang_bi_khoa' => false, 'so_giay_con_lai' => 0];
        }

        $moc_het_khoa = (int)($du_lieu_khoa['khoa_den'] ?? 0);
        $bay_gio = time();
        if ($moc_het_khoa > $bay_gio) {
            return ['dang_bi_khoa' => true, 'so_giay_con_lai' => $moc_het_khoa - $bay_gio];
        }

        // Hết thời gian khóa tạm hoặc quá cửa sổ 15 phút không thử lại -> đặt lại bộ đếm
        $lan_cuoi = (int)($du_lieu_khoa['cap_nhat_luc'] ?? 0);
        if (($moc_het_khoa > 0 && $moc_het_khoa <= $bay_gio) || ($lan_cuoi > 0 && ($bay_gio - $lan_cuoi) > 900)) {
            self::xoa_dem_dang_nhap_sai($khoa_dinh_danh);
        }

        return ['dang_bi_khoa' => false, 'so_giay_con_lai' => 0];
    }

    /**
     * Mục đích:
     *   Tăng bộ đếm nhập sai và bật khóa tạm 5 phút nếu chạm ngưỡng 5 lần liên tiếp.
     */
    public static function ghi_nhan_dang_nhap_sai(string $khoa_dinh_danh): array
    {
        $hien_tai = self::doc_du_lieu_chong_do($khoa_dinh_danh) ?? ['so_lan_sai' => 0, 'khoa_den' => 0];
        $bay_gio = time();
        $moc_cu = (int)($hien_tai['khoa_den'] ?? 0);
        if ($moc_cu > 0 && $moc_cu <= $bay_gio) {
            $hien_tai = ['so_lan_sai' => 0, 'khoa_den' => 0];
        }

        $so_lan_sai = (int)($hien_tai['so_lan_sai'] ?? 0) + 1;
        $da_bi_khoa = $so_lan_sai >= self::SO_LAN_SAI_MAT_KHAU_TOI_DA;

        self::ghi_du_lieu_chong_do($khoa_dinh_danh, [
            'so_lan_sai'   => $so_lan_sai,
            'khoa_den'     => $da_bi_khoa ? ($bay_gio + self::SO_GIAY_KHOA_DANG_NHAP_TAM) : 0,
            'cap_nhat_luc' => $bay_gio,
        ]);

        return ['so_lan_sai' => $so_lan_sai, 'da_bi_khoa' => $da_bi_khoa];
    }

    /**
     * Mục đích:
     *   Xóa bộ đếm nhập sai sau khi xác thực thành công hoặc hết thời gian khóa.
     */
    public static function xoa_dem_dang_nhap_sai(string $khoa_dinh_danh): void
    {
        $khoa_db = self::tao_khoa_luu_chong_do($khoa_dinh_danh);
        if (class_exists('Database')) {
            try {
                Database::execute('DELETE FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ?', [$khoa_db]);
            } catch (Throwable $e) {
                // Bỏ qua nếu CSDL chưa kết nối
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['kidcare_chong_do_mk'][$khoa_dinh_danh]);
        }
    }

    /**
     * Mục đích:
     *   Kiểm tra hợp lệ Ngày sinh của bệnh nhi (định dạng YYYY-MM-DD, <= ngày hôm nay).
     * Logic:
     *   Kiểm tra cấu trúc ngày chuẩn, kiểm tra ngày có thật trên lịch (chặn 30/02),
     *   chặn ngày trong tương lai và chặn tuổi bất hợp lý (> 18 tuổi tại phòng khám nhi).
     * Biến đầu vào:
     *   - $ngay_sinh         : Chuỗi ngày sinh (hỗ trợ 'YYYY-MM-DD' hoặc 'DD/MM/YYYY').
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function kiem_tra_ngay_sinh_be(string $ngay_sinh, ?DateTimeImmutable $thoi_diem_gia_lap = null): array
    {
        $gia_tri = trim($ngay_sinh);
        if ($gia_tri === '') {
            return ['hop_le' => false, 'gia_tri' => '', 'loi' => 'Vui lòng nhập ngày sinh của bé.'];
        }

        // Hỗ trợ chuyển nhanh DD/MM/YYYY sang YYYY-MM-DD nếu giao diện gửi định dạng Việt Nam
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $gia_tri, $khop)) {
            $gia_tri = "{$khop[3]}-{$khop[2]}-{$khop[1]}";
        }

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $gia_tri, $khop)) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Ngày sinh không đúng định dạng (YYYY-MM-DD).'];
        }

        $nam = (int)$khop[1];
        $thang = (int)$khop[2];
        $ngay = (int)$khop[3];
        if (!checkdate($thang, $ngay, $nam)) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Ngày sinh không tồn tại trên lịch.'];
        }

        $hom_nay = self::lay_thoi_diem_hien_tai($thoi_diem_gia_lap)->format('Y-m-d');
        if ($gia_tri > $hom_nay) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Ngày sinh của bé không được lớn hơn ngày hôm nay.'];
        }

        $gioi_han_tuoi_nhi = self::lay_thoi_diem_hien_tai($thoi_diem_gia_lap)->modify('-18 years')->format('Y-m-d');
        if ($gia_tri < $gioi_han_tuoi_nhi) {
            return ['hop_le' => false, 'gia_tri' => $gia_tri, 'loi' => 'Phòng khám Nhi KidCare tiếp nhận bệnh nhi dưới 18 tuổi. Vui lòng kiểm tra lại năm sinh.'];
        }

        return ['hop_le' => true, 'gia_tri' => $gia_tri, 'loi' => null];
    }

    /**
     * Mục đích:
     *   Tự động tính tuổi hoặc tháng tuổi của bệnh nhi từ ngày sinh (Form KH-04 & LT-08).
     * Logic:
     *   - Nếu bé dưới 12 tháng tuổi -> hiển thị theo tháng (VD: "8 tháng tuổi" hoặc "Dưới 1 tháng").
     *   - Nếu bé từ 1 tuổi trở lên -> hiển thị theo năm (VD: "3 tuổi").
     * Biến đầu vào:
     *   - $ngay_sinh_iso : Chuỗi ngày sinh chuẩn YYYY-MM-DD.
     */
    public static function tinh_tuoi_hien_thi(string $ngay_sinh_iso, ?DateTimeImmutable $thoi_diem_gia_lap = null): string
    {
        try {
            $ngay_sinh = new DateTimeImmutable($ngay_sinh_iso, new DateTimeZone('Asia/Ho_Chi_Minh'));
            $hom_nay = self::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
            $khoang_cach = $ngay_sinh->diff($hom_nay);
            if ($khoang_cach->y >= 1) {
                return $khoang_cach->y . ' tuổi';
            }
            if ($khoang_cach->m >= 1) {
                return $khoang_cach->m . ' tháng tuổi';
            }
            return 'Dưới 1 tháng tuổi';
        } catch (Throwable $e) {
            return '';
        }
    }

    /**
     * Mục đích:
     *   Đọc danh sách chỉ số đo mở rộng cấu hình động do Admin thiết lập (Quy ước 5 & Form LT-09).
     * Logic:
     *   - Tương tự lay_cau_hinh_3_ca_kham(), bộ Backend TV1+TV2 chỉ ĐỌC cấu hình từ bảng
     *     cau_hinh_chi_so_do (chức năng thêm/sửa/bật-tắt thuộc phân hệ Admin riêng).
     *   - Nếu Admin chưa cấu hình thêm chỉ số nào -> trả mảng rỗng [] và Form LT-09 dùng đúng
     *     4 trường mặc định cơ bản (Cân nặng *, Chiều cao, Thân nhiệt *, Triệu chứng *).
     * Biến đầu vào:
     *   - $ket_noi          : Đối tượng kết nối PDO.
     *   - $chi_lay_dang_bat : true chỉ lấy các mục đang bật (dang_bat = 1), false lấy tất cả.
     */
    public static function lay_cau_hinh_chi_so_do(PDO $ket_noi, bool $chi_lay_dang_bat = true): array
    {
        $sql = 'SELECT ma_chi_so, ten_hien_thi, don_vi, kieu_du_lieu,
                       gia_tri_toi_thieu, gia_tri_toi_da, bat_buoc, dang_bat, thu_tu_hien_thi
                FROM cau_hinh_chi_so_do';
        if ($chi_lay_dang_bat) {
            $sql .= ' WHERE dang_bat = 1';
        }
        $sql .= ' ORDER BY thu_tu_hien_thi ASC, ma_chi_so ASC';

        try {
            $cau_lenh = $ket_noi->query($sql);
            $cac_dong = $cau_lenh ? $cau_lenh->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            return [];
        }

        $ket_qua = [];
        foreach ($cac_dong as $dong) {
            $ket_qua[] = [
                'ma_chi_so'         => (string)$dong['ma_chi_so'],
                'ten_hien_thi'      => (string)$dong['ten_hien_thi'],
                'don_vi'            => $dong['don_vi'] !== null ? (string)$dong['don_vi'] : '',
                'kieu_du_lieu'      => strtoupper((string)$dong['kieu_du_lieu']),
                'gia_tri_toi_thieu' => $dong['gia_tri_toi_thieu'] !== null ? (float)$dong['gia_tri_toi_thieu'] : null,
                'gia_tri_toi_da'    => $dong['gia_tri_toi_da'] !== null ? (float)$dong['gia_tri_toi_da'] : null,
                'bat_buoc'          => ((int)$dong['bat_buoc'] === 1),
                'dang_bat'          => ((int)$dong['dang_bat'] === 1),
                'thu_tu_hien_thi'   => (int)$dong['thu_tu_hien_thi'],
            ];
        }

        return $ket_qua;
    }

    /**
     * Mục đích:
     *   Kiểm tra toàn bộ chỉ số đo nhập MỚI cho từng lần khám tại Form LT-09 (Quy ước 5).
     * Logic:
     *   - Mặc định cơ bản (khi Admin chưa cấu hình thêm):
     *     + Bắt buộc (*): Cân nặng (0.5 - 120 kg), Thân nhiệt (34.0 - 43.0 độ C), Triệu chứng hôm nay.
     *     + Tùy chọn: Chiều cao (30 - 200 cm).
     *   - Động hóa mở rộng: Nếu Admin có bật thêm chỉ số trong bảng cau_hinh_chi_so_do
     *     (VD: huyết áp kiểu CHUOI "110/70", nhịp tim kiểu SO_NGUYEN, SpO2...), tự động kiểm tra
     *     theo kiểu dữ liệu (SO_THUC / SO_NGUYEN / CHUOI), cờ bắt buộc & khoảng min-max,
     *     đồng thời đóng gói ảnh chụp {ma_chi_so, ten_hien_thi, gia_tri, don_vi} để lưu JSON.
     * Biến đầu vào:
     *   - $du_lieu_do       : Mảng dữ liệu đo tại quầy từ Form LT-09.
     *   - $cau_hinh_mo_rong : Danh sách mục đo đang bật lấy từ lay_cau_hinh_chi_so_do().
     */
    public static function kiem_tra_chi_so_sinh_hieu(array $du_lieu_do, array $cau_hinh_mo_rong = []): array
    {
        $loi = [];
        $du_lieu_sach = [];

        // 1. Cân nặng lần khám này (Tùy chọn)
        $can_nang_tho = $du_lieu_do['can_nang_kg'] ?? '';
        if ($can_nang_tho === '' || $can_nang_tho === null) {
            $du_lieu_sach['can_nang_kg'] = null;
        } elseif (!is_numeric($can_nang_tho)) {
            $loi['can_nang_kg'] = 'Vui lòng nhập cân nặng hợp lệ (kg).';
        } else {
            $can_nang = round((float)$can_nang_tho, 2);
            if ($can_nang < 0.5 || $can_nang > 120.0) {
                $loi['can_nang_kg'] = 'Cân nặng bệnh nhi phải nằm trong khoảng 0.5 đến 120 kg.';
            } else {
                $du_lieu_sach['can_nang_kg'] = $can_nang;
            }
        }

        // 2. Chiều cao lần khám này (Tùy chọn)
        $chieu_cao_tho = $du_lieu_do['chieu_cao_cm'] ?? '';
        if ($chieu_cao_tho === '' || $chieu_cao_tho === null) {
            $du_lieu_sach['chieu_cao_cm'] = null;
        } elseif (!is_numeric($chieu_cao_tho) || (float)$chieu_cao_tho < 30.0 || (float)$chieu_cao_tho > 200.0) {
            $loi['chieu_cao_cm'] = 'Chiều cao hợp lệ phải nằm trong khoảng 30 đến 200 cm.';
        } else {
            $du_lieu_sach['chieu_cao_cm'] = round((float)$chieu_cao_tho, 1);
        }

        // 3. Thân nhiệt (Tùy chọn) 34 - 43 độ C
        $than_nhiet_tho = $du_lieu_do['than_nhiet_do_c'] ?? '';
        if ($than_nhiet_tho === '' || $than_nhiet_tho === null) {
            $du_lieu_sach['than_nhiet_do_c'] = null;
        } elseif (!is_numeric($than_nhiet_tho)) {
            $loi['than_nhiet_do_c'] = 'Vui lòng nhập thân nhiệt hợp lệ (độ C).';
        } else {
            $than_nhiet = round((float)$than_nhiet_tho, 1);
            if ($than_nhiet < 34.0 || $than_nhiet > 43.0) {
                $loi['than_nhiet_do_c'] = 'Thân nhiệt phải nằm trong khoảng 34.0 đến 43.0 độ C.';
            } else {
                $du_lieu_sach['than_nhiet_do_c'] = $than_nhiet;
            }
        }

        // 4. Ghi chú / Triệu chứng ban đầu (Tùy chọn)
        $trieu_chung = trim((string)($du_lieu_do['trieu_chung_hom_nay'] ?? ''));
        if (mb_strlen($trieu_chung, 'UTF-8') > 500) {
            $loi['trieu_chung_hom_nay'] = 'Ghi chú tối đa 500 ký tự.';
        } else {
            $du_lieu_sach['trieu_chung_hom_nay'] = $trieu_chung;
        }

        // 5. Các mục chỉ số đo mở rộng cấu hình động bởi Admin (VD: huyết áp, nhịp tim...)
        $du_lieu_mo_rong_gui_len = is_array($du_lieu_do['chi_so_mo_rong'] ?? null)
            ? $du_lieu_do['chi_so_mo_rong']
            : [];
        $chi_so_mo_rong_sach = [];

        foreach ($cau_hinh_mo_rong as $muc) {
            $ma = (string)($muc['ma_chi_so'] ?? '');
            if ($ma === '' || empty($muc['dang_bat'])) {
                continue;
            }

            $ten_hien_thi = (string)($muc['ten_hien_thi'] ?? $ma);
            $don_vi = (string)($muc['don_vi'] ?? '');
            $kieu = strtoupper((string)($muc['kieu_du_lieu'] ?? 'SO_THUC'));
            $bat_buoc = !empty($muc['bat_buoc']);
            $min = isset($muc['gia_tri_toi_thieu']) && $muc['gia_tri_toi_thieu'] !== null ? (float)$muc['gia_tri_toi_thieu'] : null;
            $max = isset($muc['gia_tri_toi_da']) && $muc['gia_tri_toi_da'] !== null ? (float)$muc['gia_tri_toi_da'] : null;

            // Cho phép UI gửi trong mảng chi_so_mo_rong[$ma] hoặc trực tiếp ở khóa cấp 1 $du_lieu_do[$ma]
            $gia_tri_tho = array_key_exists($ma, $du_lieu_mo_rong_gui_len)
                ? $du_lieu_mo_rong_gui_len[$ma]
                : ($du_lieu_do[$ma] ?? null);

            $chuoi_gia_tri = is_scalar($gia_tri_tho) ? trim((string)$gia_tri_tho) : '';
            if ($chuoi_gia_tri === '') {
                if ($bat_buoc) {
                    $loi[$ma] = "Vui lòng nhập chỉ số {$ten_hien_thi}" . ($don_vi !== '' ? " ({$don_vi})" : '') . '.';
                }
                continue;
            }

            if ($kieu === 'CHUOI') {
                if (mb_strlen($chuoi_gia_tri, 'UTF-8') > 100) {
                    $loi[$ma] = "{$ten_hien_thi} tối đa 100 ký tự.";
                    continue;
                }
                $gia_tri_chuan = $chuoi_gia_tri;
            } else {
                if (!is_numeric($chuoi_gia_tri)) {
                    $loi[$ma] = "{$ten_hien_thi} phải là giá trị số hợp lệ.";
                    continue;
                }
                $so = ($kieu === 'SO_NGUYEN') ? (int)$chuoi_gia_tri : round((float)$chuoi_gia_tri, 2);
                if (($min !== null && $so < $min) || ($max !== null && $so > $max)) {
                    $khoang = ($min !== null ? $min : '...') . ' - ' . ($max !== null ? $max : '...');
                    $loi[$ma] = "{$ten_hien_thi}" . ($don_vi !== '' ? " ({$don_vi})" : '') . " phải nằm trong khoảng {$khoang}.";
                    continue;
                }
                $gia_tri_chuan = $so;
            }

            $chi_so_mo_rong_sach[] = [
                'ma_chi_so'    => $ma,
                'ten_hien_thi' => $ten_hien_thi,
                'gia_tri'      => $gia_tri_chuan,
                'don_vi'       => $don_vi,
            ];
        }

        $du_lieu_sach['chi_so_mo_rong'] = $chi_so_mo_rong_sach;

        return [
            'hop_le'  => empty($loi),
            'loi'     => $loi,
            'du_lieu' => $du_lieu_sach,
        ];
    }

    /**
     * Mục đích:
     *   Lấy cấu hình khung giờ 3 ca khám động từ bảng cau_hinh_ca_kham (Admin cấu hình).
     * Logic:
     *   Đọc từ CSDL; nếu bảng chưa có dữ liệu thì tự động trả về 3 ca mặc định:
     *   Ca sáng 08:00-11:00 | Ca chiều 14:00-17:00 | Ca tối 18:00-20:00 (Quy ước 1).
     * Biến đầu vào:
     *   - $ket_noi : Đối tượng kết nối PDO.
     */
    public static function lay_cau_hinh_3_ca_kham(PDO $ket_noi): array
    {
        $danh_sach_ca = self::CA_MAC_DINH;
        $cau_lenh = $ket_noi->query('SELECT ma_ca, ten_ca, gio_bat_dau, gio_ket_thuc, do_dai_khung_phut FROM cau_hinh_ca_kham WHERE dang_ap_dung = 1');
        $cac_dong = $cau_lenh ? $cau_lenh->fetchAll(PDO::FETCH_ASSOC) : [];

        if (!empty($cac_dong)) {
            $danh_sach_ca = [];
            foreach ($cac_dong as $dong) {
                $ma_ca = strtoupper((string)$dong['ma_ca']);
                $danh_sach_ca[$ma_ca] = [
                    'ten_ca'            => (string)$dong['ten_ca'],
                    'gio_bat_dau'       => substr((string)$dong['gio_bat_dau'], 0, 5),
                    'gio_ket_thuc'      => substr((string)$dong['gio_ket_thuc'], 0, 5),
                    'do_dai_khung_phut' => max(15, (int)$dong['do_dai_khung_phut']),
                ];
            }
        }

        return $danh_sach_ca;
    }

    /**
     * Mục đích:
     *   Tạo danh sách các mốc khung giờ chuẩn (VD: '08:00', '09:00', '10:00') thuộc một ca.
     * Logic:
     *   Cộng dồn bước nhảy do_dai_khung_phut từ gio_bat_dau tới trước gio_ket_thuc.
     * Biến đầu vào:
     *   - $thong_tin_ca : Mảng gồm gio_bat_dau, gio_ket_thuc, do_dai_khung_phut.
     */
    public static function tao_cac_khung_gio_trong_ca(array $thong_tin_ca): array
    {
        $cac_khung = [];
        $bat_dau = self::chuyen_gio_thanh_phut((string)$thong_tin_ca['gio_bat_dau']);
        $ket_thuc = self::chuyen_gio_thanh_phut((string)$thong_tin_ca['gio_ket_thuc']);
        $buoc_nhay = max(15, (int)($thong_tin_ca['do_dai_khung_phut'] ?? 60));

        for ($phut = $bat_dau; $phut + $buoc_nhay <= $ket_thuc; $phut += $buoc_nhay) {
            $gio_bd = sprintf('%02d:%02d', intdiv($phut, 60), $phut % 60);
            $phut_kt = $phut + $buoc_nhay;
            $gio_kt = sprintf('%02d:%02d', intdiv($phut_kt, 60), $phut_kt % 60);
            $cac_khung[] = [
                'khung_gio' => $gio_bd,
                'nhan_gio'  => "{$gio_bd} - {$gio_kt}",
            ];
        }

        return $cac_khung;
    }

    /**
     * Mục đích:
     *   Chuyển chuỗi giờ 'HH:MM' sang tổng số phút tính từ 00:00 để so sánh số học chính xác.
     * Biến đầu vào:
     *   - $gio_phut : Chuỗi giờ dạng 'HH:MM' hoặc 'HH:MM:SS'.
     */
    public static function chuyen_gio_thanh_phut(string $gio_phut): int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})/', trim($gio_phut), $khop)) {
            return -1;
        }
        $gio = (int)$khop[1];
        $phut = (int)$khop[2];
        if ($gio < 0 || $gio > 23 || $phut < 0 || $phut > 59) {
            return -1;
        }
        return $gio * 60 + $phut;
    }

    /**
     * Mục đích:
     *   Xác định khung giờ người dùng chọn thuộc ca nào (SANG / CHIEU / TOI) và có nằm đúng mốc slot không.
     * Logic:
     *   Duyệt qua 3 ca Admin cấu hình và đối chiếu danh sách khung giờ hợp lệ của từng ca.
     * Biến đầu vào:
     *   - $khung_gio    : Chuỗi giờ dạng 'HH:MM' (VD: '09:00').
     *   - $danh_sach_ca : Kết quả từ lay_cau_hinh_3_ca_kham().
     */
    public static function xac_dinh_ca_tu_khung_gio(string $khung_gio, array $danh_sach_ca): ?array
    {
        $gio_chuan = substr(trim($khung_gio), 0, 5);
        foreach ($danh_sach_ca as $ma_ca => $thong_tin_ca) {
            foreach (self::tao_cac_khung_gio_trong_ca($thong_tin_ca) as $khung) {
                if ($khung['khung_gio'] === $gio_chuan) {
                    return [
                        'ma_ca'        => $ma_ca,
                        'ten_ca'       => $thong_tin_ca['ten_ca'],
                        'gio_bat_dau'  => $thong_tin_ca['gio_bat_dau'],
                        'gio_ket_thuc' => $thong_tin_ca['gio_ket_thuc'],
                        'khung_gio'    => $gio_chuan,
                        'nhan_gio'     => $khung['nhan_gio'],
                    ];
                }
            }
        }
        return null;
    }

    /**
     * Mục đích:
     *   Kiểm tra đầy đủ Quy ước 1 về Ngày khám & Luật đặt lịch theo 3 ca động của Admin
     *   (áp dụng chung cho CẢ Khách hàng VÀ Nhân viên Lễ tân).
     * Logic:
     *   1. Kiểm tra định dạng ngày YYYY-MM-DD có hợp lệ và >= ngày hôm nay hay không.
     *   2. Kiểm tra khung giờ có thuộc 1 trong 3 ca đang cấu hình bởi Admin hay không.
     *   3. Nếu đặt cho ngày hôm nay:
     *      - Nếu giờ hiện tại >= gio_ket_thuc của ca -> báo ca đã kết thúc.
     *      - Nếu giờ hiện tại >= gio_bat_dau của ca -> KHÓA ĐẶT LỊCH CA ĐANG DIỄN RA,
     *        trả mã 'CA_DANG_DIEN_RA' hướng dẫn tiếp nhận trực tiếp vào Hàng đợi (Luồng LT-4).
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ngay_kham         : Ngày hẹn khám (YYYY-MM-DD).
     *   - $khung_gio         : Khung giờ bắt đầu (HH:MM).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn để kiểm thử).
     */
    public static function kiem_tra_dieu_kien_thoi_gian_dat_lich(
        PDO $ket_noi,
        string $ngay_kham,
        string $khung_gio,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $ngay_sach = trim($ngay_kham);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ngay_sach, $khop)
            || !checkdate((int)$khop[2], (int)$khop[3], (int)$khop[1])) {
            return self::tao_ket_qua(
                false,
                'NGAY_KHONG_HOP_LE',
                'Ngày khám không hợp lệ. Vui lòng chọn đúng ngày trên lịch.',
                null,
                ['ngay_kham' => 'Ngày khám không hợp lệ.']
            );
        }

        $hien_tai = self::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');
        if ($ngay_sach < $hom_nay) {
            return self::tao_ket_qua(
                false,
                'NGAY_QUA_KHU',
                'Không thể đặt lịch cho ngày đã qua. Vui lòng chọn từ ngày hôm nay trở đi.',
                null,
                ['ngay_kham' => 'Ngày khám phải từ ngày hôm nay trở đi.']
            );
        }

        $danh_sach_ca = self::lay_cau_hinh_3_ca_kham($ket_noi);
        $ca_chon = self::xac_dinh_ca_tu_khung_gio($khung_gio, $danh_sach_ca);
        if ($ca_chon === null) {
            return self::tao_ket_qua(
                false,
                'NGOAI_KHUNG_GIO_CA',
                'Khung giờ bạn chọn nằm ngoài giờ hoạt động 3 ca của phòng khám.',
                ['danh_sach_ca' => $danh_sach_ca],
                ['khung_gio' => 'Khung giờ không nằm trong các ca khám hiện hành.']
            );
        }

        // Luật cốt lõi (Quy ước 1): Đặt trong ngày chỉ cho đặt ca CHƯA ĐẾN giờ bắt đầu
        if ($ngay_sach === $hom_nay) {
            $phut_hien_tai = self::chuyen_gio_thanh_phut($hien_tai->format('H:i'));
            $phut_bat_dau_ca = self::chuyen_gio_thanh_phut($ca_chon['gio_bat_dau']);
            $phut_ket_thuc_ca = self::chuyen_gio_thanh_phut($ca_chon['gio_ket_thuc']);

            if ($phut_hien_tai >= $phut_ket_thuc_ca) {
                return self::tao_ket_qua(
                    false,
                    'CA_DA_KET_THUC',
                    "{$ca_chon['ten_ca']} ({$ca_chon['gio_bat_dau']}-{$ca_chon['gio_ket_thuc']}) hôm nay đã kết thúc. Vui lòng chọn ca sau hoặc ngày khác.",
                    ['ca_chon' => $ca_chon],
                    ['khung_gio' => "{$ca_chon['ten_ca']} hôm nay đã kết thúc."]
                );
            }

            if ($phut_hien_tai >= $phut_bat_dau_ca) {
                return self::tao_ket_qua(
                    false,
                    'CA_DANG_DIEN_RA',
                    "{$ca_chon['ten_ca']} đang diễn ra nên hệ thống khóa đặt lịch trước cho ca này. Nếu cần khám ngay, mời đưa bé đến trực tiếp quầy lễ tân (Luồng khám trực tiếp) hoặc chọn ca tiếp theo.",
                    ['ca_chon' => $ca_chon, 'goi_y_chuyen_walk_in' => true],
                    ['khung_gio' => "{$ca_chon['ten_ca']} đang diễn ra, không thể đặt lịch trước."]
                );
            }
        }

        return self::tao_ket_qua(true, 'HOP_LE', 'Khung giờ hợp lệ.', [
            'ngay_kham'       => $ngay_sach,
            'phan_loai_ngay'  => ($ngay_sach === $hom_nay) ? 'TRONG_NGAY' : 'NGAY_KHAC',
            'ma_ca'           => $ca_chon['ma_ca'],
            'ten_ca'          => $ca_chon['ten_ca'],
            'khung_gio'       => $ca_chon['khung_gio'],
            'nhan_gio'        => $ca_chon['nhan_gio'],
        ]);
    }

    /**
     * Mục đích:
     *   Lấy toàn bộ lưới khung giờ theo 3 ca của 1 bác sĩ trong 1 ngày kèm trạng thái từng khung
     *   để Frontend (thành viên G) tự động làm mờ ca đang chạy, giờ quá khứ, BS nghỉ và slot kín.
     * Logic:
     *   1. Kiểm tra thông tin bác sĩ & trạng thái tạm nghỉ trong ngày chọn.
     *   2. Lấy danh sách khung giờ đã bị đặt hiệu lực của bác sĩ đó trong ngày chọn.
     *   3. Gắn trạng thái từng khung: TRONG / DA_KIN / CA_DANG_DIEN_RA / CA_DA_KET_THUC / BAC_SI_NGHI.
     * Biến đầu vào:
     *   - $ket_noi           : Kết nối PDO.
     *   - $ma_bac_si         : ID bác sĩ cần xem lưới giờ.
     *   - $ngay_kham         : Ngày muốn xem (YYYY-MM-DD).
     *   - $bo_qua_ma_lich    : ID lịch hiện tại cần bỏ qua (khi đang đổi lịch của chính ca đó).
     *   - $thoi_diem_gia_lap : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function lay_danh_sach_khung_gio_trong(
        PDO $ket_noi,
        int $ma_bac_si,
        string $ngay_kham,
        ?int $bo_qua_ma_lich = null,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $ngay_sach = trim($ngay_kham);
        $hien_tai = self::lay_thoi_diem_hien_tai($thoi_diem_gia_lap);
        $hom_nay = $hien_tai->format('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay_sach) || $ngay_sach < $hom_nay) {
            return self::tao_ket_qua(false, 'NGAY_KHONG_HOP_LE', 'Vui lòng chọn ngày từ hôm nay trở đi.', []);
        }

        $stmt_bs = $ket_noi->prepare(
            'SELECT ma_bac_si, ho_ten, trang_thai_truc, nghi_tu, nghi_den FROM bac_si WHERE ma_bac_si = ?'
        );
        $stmt_bs->execute([$ma_bac_si]);
        $bac_si = $stmt_bs->fetch(PDO::FETCH_ASSOC);
        if (!$bac_si) {
            return self::tao_ket_qua(false, 'KHONG_TIM_THAY_BAC_SI', 'Không tìm thấy thông tin bác sĩ đã chọn.', []);
        }

        // Kiểm tra bác sĩ có đang nghỉ vào ngày chọn không
        $bac_si_dang_nghi = ($bac_si['trang_thai_truc'] === 'NGHI_CA')
            || (!empty($bac_si['nghi_tu']) && !empty($bac_si['nghi_den'])
                && $ngay_sach >= substr((string)$bac_si['nghi_tu'], 0, 10)
                && $ngay_sach <= substr((string)$bac_si['nghi_den'], 0, 10));

        // Lấy các khung giờ đã kín của bác sĩ trong ngày
        $sql_da_dat = "SELECT khung_gio FROM lich_hen
                       WHERE ma_bac_si = ? AND ngay_kham = ?
                         AND trang_thai IN ('DA_DAT_LICH', 'CHUA_DEN', 'DA_DEN_THIEU_THONG_TIN', 'CHO_KHAM', 'DANG_KHAM')";
        $tham_so = [$ma_bac_si, $ngay_sach];
        if ($bo_qua_ma_lich !== null) {
            $sql_da_dat .= ' AND ma_lich_hen != ?';
            $tham_so[] = $bo_qua_ma_lich;
        }
        $stmt_da_dat = $ket_noi->prepare($sql_da_dat);
        $stmt_da_dat->execute($tham_so);
        $tap_gio_da_kin = array_flip(array_map(
            static fn(string $gio): string => substr($gio, 0, 5),
            $stmt_da_dat->fetchAll(PDO::FETCH_COLUMN)
        ));

        $danh_sach_ca = self::lay_cau_hinh_3_ca_kham($ket_noi);
        $phut_hien_tai = self::chuyen_gio_thanh_phut($hien_tai->format('H:i'));
        $ket_qua_theo_ca = [];
        $tong_slot_trong = 0;

        foreach ($danh_sach_ca as $ma_ca => $thong_tin_ca) {
            $phut_bd_ca = self::chuyen_gio_thanh_phut($thong_tin_ca['gio_bat_dau']);
            $phut_kt_ca = self::chuyen_gio_thanh_phut($thong_tin_ca['gio_ket_thuc']);
            $ds_slot = [];

            foreach (self::tao_cac_khung_gio_trong_ca($thong_tin_ca) as $khung) {
                $gio = $khung['khung_gio'];
                $trang_thai_slot = 'TRONG';
                $co_the_chon = true;

                if ($bac_si_dang_nghi) {
                    $trang_thai_slot = 'BAC_SI_NGHI';
                    $co_the_chon = false;
                } elseif ($ngay_sach === $hom_nay && $phut_hien_tai >= $phut_kt_ca) {
                    $trang_thai_slot = 'CA_DA_KET_THUC';
                    $co_the_chon = false;
                } elseif ($ngay_sach === $hom_nay && $phut_hien_tai >= $phut_bd_ca) {
                    $trang_thai_slot = 'CA_DANG_DIEN_RA';
                    $co_the_chon = false;
                } elseif (isset($tap_gio_da_kin[$gio])) {
                    $trang_thai_slot = 'DA_KIN';
                    $co_the_chon = false;
                } else {
                    $tong_slot_trong++;
                }

                $ds_slot[] = [
                    'khung_gio'       => $gio,
                    'nhan_gio'        => $khung['nhan_gio'],
                    'trang_thai_slot' => $trang_thai_slot,
                    'co_the_chon'     => $co_the_chon,
                ];
            }

            $ket_qua_theo_ca[$ma_ca] = [
                'ten_ca'       => $thong_tin_ca['ten_ca'],
                'gio_bat_dau'  => $thong_tin_ca['gio_bat_dau'],
                'gio_ket_thuc' => $thong_tin_ca['gio_ket_thuc'],
                'danh_sach_khung' => $ds_slot,
            ];
        }

        if ($tong_slot_trong === 0) {
            return self::tao_ket_qua(
                true,
                'KHONG_CON_KHUNG_TRONG',
                $bac_si_dang_nghi
                    ? "Bác sĩ {$bac_si['ho_ten']} đang tạm nghỉ trong ngày này. Vui lòng chọn bác sĩ khác."
                    : "Bác sĩ {$bac_si['ho_ten']} hiện không còn khung giờ trống đặt trước trong ngày {$ngay_sach}.",
                ['bac_si' => $bac_si, 'luoi_ca' => $ket_qua_theo_ca, 'tong_slot_trong' => 0]
            );
        }

        return self::tao_ket_qua(
            true,
            'THANH_CONG',
            "Tìm thấy {$tong_slot_trong} khung giờ trống cho bác sĩ {$bac_si['ho_ten']}.",
            ['bac_si' => $bac_si, 'luoi_ca' => $ket_qua_theo_ca, 'tong_slot_trong' => $tong_slot_trong]
        );
    }

    /**
     * Mục đích:
     *   Tự động xếp khung giờ trống nối tiếp cho nhóm >= 2 bác sĩ trong cùng ngày (Quy ước 6).
     * Logic:
     *   - Loại bỏ ID trùng trong danh sách bác sĩ; kiểm tra từng bác sĩ có hoạt động không.
     *   - Duyệt theo thứ tự bác sĩ: bác sĩ thứ k phải nhận khung giờ trống sau hoặc nối tiếp
     *     khung giờ của bác sĩ thứ (k-1) để phụ huynh đưa bé đi lần lượt không bị trùng giờ.
     *   - Nếu bất kỳ bác sĩ nào hết khung trống hợp lệ -> trả lỗi đích danh bác sĩ đó (không lưu nửa vời).
     * Biến đầu vào:
     *   - $ket_noi                 : Kết nối PDO.
     *   - $ds_ma_bac_si            : Mảng ID các bác sĩ được chọn (>= 2).
     *   - $ngay_kham               : Ngày khám (YYYY-MM-DD).
     *   - $khung_gio_mong_muon     : Khung giờ bắt đầu mong muốn (tùy chọn).
     *   - $bo_qua_ma_nhom_lich     : Mã nhóm lịch cần bỏ qua khi đang đổi lịch nhóm.
     *   - $thoi_diem_gia_lap       : Mốc thời gian hiện tại (tùy chọn).
     */
    public static function tu_dong_xep_khung_noi_tiep_nhieu_bac_si(
        PDO $ket_noi,
        array $ds_ma_bac_si,
        string $ngay_kham,
        ?string $khung_gio_mong_muon = null,
        ?string $bo_qua_ma_nhom_lich = null,
        ?DateTimeImmutable $thoi_diem_gia_lap = null
    ): array {
        $ds_bs_duy_nhat = array_values(array_unique(array_map('intval', $ds_ma_bac_si)));
        if (count($ds_bs_duy_nhat) < 2) {
            return self::tao_ket_qua(false, 'SO_BAC_SI_KHONG_DU', 'Đặt nhóm nhiều bác sĩ cần chọn ít nhất 2 bác sĩ khác nhau.');
        }

        $phut_toi_thieu = ($khung_gio_mong_muon !== null && trim($khung_gio_mong_muon) !== '')
            ? self::chuyen_gio_thanh_phut($khung_gio_mong_muon)
            : 0;

        $ket_qua_xep = [];
        $cac_gio_da_dung_cho_be = [];

        foreach ($ds_bs_duy_nhat as $ma_bs) {
            // Bỏ qua các bản ghi của chính nhóm cũ nếu đang đổi lịch nhóm
            $bo_qua_id = null;
            if ($bo_qua_ma_nhom_lich !== null) {
                $stmt_cu = $ket_noi->prepare('SELECT ma_lich_hen FROM lich_hen WHERE ma_nhom_lich = ? AND ma_bac_si = ? LIMIT 1');
                $stmt_cu->execute([$bo_qua_ma_nhom_lich, $ma_bs]);
                $id_cu = $stmt_cu->fetchColumn();
                $bo_qua_id = $id_cu !== false ? (int)$id_cu : null;
            }

            $luoi = self::lay_danh_sach_khung_gio_trong($ket_noi, $ma_bs, $ngay_kham, $bo_qua_id, $thoi_diem_gia_lap);
            if (!$luoi['thanh_cong']) {
                return $luoi;
            }

            $ten_bs = (string)($luoi['du_lieu']['bac_si']['ho_ten'] ?? "Mã #{$ma_bs}");
            $slot_da_chon = null;

            foreach ($luoi['du_lieu']['luoi_ca'] as $ma_ca => $ca_info) {
                foreach ($ca_info['danh_sach_khung'] as $slot) {
                    $phut_slot = self::chuyen_gio_thanh_phut($slot['khung_gio']);
                    if ($slot['co_the_chon']
                        && $phut_slot >= $phut_toi_thieu
                        && !isset($cac_gio_da_dung_cho_be[$slot['khung_gio']])) {
                        $slot_da_chon = [
                            'ma_bac_si' => $ma_bs,
                            'ten_bac_si' => $ten_bs,
                            'ma_ca'     => $ma_ca,
                            'khung_gio' => $slot['khung_gio'],
                            'nhan_gio'  => $slot['nhan_gio'],
                        ];
                        $cac_gio_da_dung_cho_be[$slot['khung_gio']] = true;
                        $phut_toi_thieu = $phut_slot + 60; // Bác sĩ kế tiếp xếp nối tiếp sau đó
                        break 2;
                    }
                }
            }

            if ($slot_da_chon === null) {
                return self::tao_ket_qua(
                    false,
                    'KHONG_XEP_DUOC_NOI_TIEP',
                    "Không thể xếp khung giờ nối tiếp vì bác sĩ {$ten_bs} không còn khung giờ trống phù hợp trong ngày {$ngay_kham}. Vui lòng chọn ngày hoặc bác sĩ khác.",
                    ['ma_bac_si_het_gio' => $ma_bs],
                    ['danh_sach_bac_si' => "Bác sĩ {$ten_bs} hết khung giờ nối tiếp trong ngày chọn."]
                );
            }

            $ket_qua_xep[] = $slot_da_chon;
        }

        return self::tao_ket_qua(true, 'THANH_CONG', 'Đã tự động xếp khung giờ nối tiếp cho nhóm bác sĩ.', $ket_qua_xep);
    }

    /**
     * Mục đích:
     *   Xác định khách hàng thuộc nhóm [DA_CO_LICH_SU_KHAM] hay [CHUA_CO_LICH_SU_KHAM]
     *   để phục vụ phân luồng kiểm soát spam & luật 1 lịch mở/bé (Quy ước 7).
     * Logic:
     *   - Nếu khách vãng lai (chưa có tài khoản) -> luôn trả 'CHUA_CO_LICH_SU_KHAM'.
     *   - Nếu có tài khoản -> kiểm tra có ít nhất 1 hồ sơ bé với so_lan_kham > 0 HOẶC
     *     có ít nhất 1 lượt tiếp nhận/khám đã hoàn tất (DANG_KHAM / CHO_THANH_TOAN / DA_THANH_TOAN).
     * Biến đầu vào:
     *   - $ket_noi       : Kết nối PDO.
     *   - $ma_tai_khoan  : ID tài khoản phụ huynh (null nếu khách vãng lai).
     *   - $so_dien_thoai : SĐT chuẩn 10 số.
     */
    public static function kiem_tra_co_lich_su_kham(PDO $ket_noi, ?int $ma_tai_khoan, string $so_dien_thoai): string
    {
        if ($ma_tai_khoan === null || $ma_tai_khoan <= 0) {
            return 'CHUA_CO_LICH_SU_KHAM';
        }

        $stmt_be = $ket_noi->prepare(
            'SELECT COUNT(*) FROM ho_so_benh_nhi WHERE (ma_tai_khoan_phu_huynh = ? OR so_dien_thoai = ?) AND so_lan_kham > 0'
        );
        $stmt_be->execute([$ma_tai_khoan, $so_dien_thoai]);
        if ((int)$stmt_be->fetchColumn() > 0) {
            return 'DA_CO_LICH_SU_KHAM';
        }

        $stmt_luot = $ket_noi->prepare(
            "SELECT COUNT(*) FROM luot_tiep_nhan_hang_doi l
             INNER JOIN ho_so_benh_nhi b ON b.ma_benh_nhi = l.ma_benh_nhi
             WHERE (b.ma_tai_khoan_phu_huynh = ? OR b.so_dien_thoai = ?)
               AND l.trang_thai IN ('DANG_KHAM', 'CHO_THANH_TOAN', 'DA_THANH_TOAN')"
        );
        $stmt_luot->execute([$ma_tai_khoan, $so_dien_thoai]);
        return ((int)$stmt_luot->fetchColumn() > 0) ? 'DA_CO_LICH_SU_KHAM' : 'CHUA_CO_LICH_SU_KHAM';
    }

    /**
     * Mục đích:
     *   Chuẩn hóa tham số phân trang (mặc định 15 dòng/trang, tối đa 50 dòng/trang)
     *   và kẹp số trang an toàn để không bao giờ lỗi khi trang âm hoặc vượt tổng trang.
     * Logic:
     *   Tính tong_so_trang, ép trang_hien_tai vào [1..tong_so_trang], tính vi_tri_bat_dau (OFFSET)
     *   và stt_bat_dau để đánh số dòng STT liên tục (1, 2, 3...) qua từng trang.
     * Biến đầu vào:
     *   - $trang_yeu_cau     : Số trang client gửi lên (?trang=...).
     *   - $so_dong_moi_trang : Số bản ghi trên 1 trang.
     *   - $tong_so_dong      : Tổng số bản ghi khớp bộ lọc.
     */
    public static function chuan_hoa_phan_trang(int $trang_yeu_cau, int $so_dong_moi_trang, int $tong_so_dong): array
    {
        $kich_thuoc = $so_dong_moi_trang <= 0
            ? self::SO_DONG_MOI_TRANG_MAC_DINH
            : min($so_dong_moi_trang, self::SO_DONG_MOI_TRANG_TOI_DA);

        $tong_trang = max(1, (int)ceil($tong_so_dong / $kich_thuoc));
        $trang_an_toan = max(1, min($trang_yeu_cau, $tong_trang));
        $vi_tri_bat_dau = ($trang_an_toan - 1) * $kich_thuoc;

        return [
            'trang_hien_tai'    => $trang_an_toan,
            'so_dong_moi_trang' => $kich_thuoc,
            'tong_so_dong'      => $tong_so_dong,
            'tong_so_trang'     => $tong_trang,
            'vi_tri_bat_dau'    => $vi_tri_bat_dau,
            'stt_bat_dau'       => $vi_tri_bat_dau + 1,
            'co_trang_truoc'    => $trang_an_toan > 1,
            'co_trang_sau'      => $trang_an_toan < $tong_trang,
        ];
    }

    /**
     * Mục đích:
     *   Gửi bản ghi thông báo đồng bộ 2 chiều thời gian thực giữa Khách hàng (TV1) và Lễ tân (TV2) (Quy ước 8).
     * Logic:
     *   Chèn bản ghi vào bảng thong_bao_dong_bo kèm thời gian chuẩn Việt Nam.
     * Biến đầu vào:
     *   - $ket_noi          : Kết nối PDO.
     *   - $vai_tro_nhan     : 'PHU_HUYNH' hoặc 'LE_TAN'.
     *   - $ma_tai_khoan_nhan: ID tài khoản đích (null nếu gửi chung cho quầy Lễ tân).
     *   - $sdt_nhan         : SĐT đích (nếu gửi cho phụ huynh).
     *   - $tieu_de          : Tiêu đề ngắn của thông báo.
     *   - $noi_dung         : Nội dung chi tiết sự kiện đồng bộ.
     */
    public static function gui_thong_bao_dong_bo(
        PDO $ket_noi,
        string $vai_tro_nhan,
        ?int $ma_tai_khoan_nhan,
        ?string $sdt_nhan,
        string $tieu_de,
        string $noi_dung
    ): void {
        $stmt = $ket_noi->prepare(
            'INSERT INTO thong_bao_dong_bo (vai_tro_nhan, ma_tai_khoan_nhan, so_dien_thoai_nhan, tieu_de, noi_dung, da_doc, thoi_gian_tao)
             VALUES (?, ?, ?, ?, ?, 0, ?)'
        );
        $stmt->execute([
            $vai_tro_nhan,
            $ma_tai_khoan_nhan,
            $sdt_nhan,
            $tieu_de,
            $noi_dung,
            self::lay_thoi_diem_hien_tai()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mục đích:
     *   Khởi tạo toàn bộ cấu trúc bảng CSDL chuẩn hóa 100% theo đặc tả Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt
     *   (tương thích đồng thời cả MySQL 8.0 và SQLite PDO để kiểm thử độc lập hoặc triển khai mới).
     * Logic:
     *   - Phát hiện driver hiện hành ('mysql' hoặc 'sqlite') qua PDO::ATTR_DRIVER_NAME.
     *   - Tạo đầy đủ 9 bảng cốt lõi phục vụ 17 Form (KH-01..07 & LT-01..10):
     *     1. tai_khoan_nguoi_dung   2. cau_hinh_ca_kham   3. cau_hinh_chi_so_do (Admin cấu hình động)
     *     4. chuyen_khoa            5. bac_si             6. ho_so_benh_nhi (1 cột ghi_chu_ho_so gộp)
     *     7. lich_hen (cho phép ma_benh_nhi NULL!)
     *     8. luot_tiep_nhan_hang_doi (chỉ số đo MỚI từng lần khám + chi_so_mo_rong_json + hien_thi_ben_bac_si)
     *     9. thong_bao_dong_bo
     *   - Tự chèn sẵn 3 ca mặc định (Sáng 08:00-11:00, Chiều 14:00-17:00, Tối 18:00-20:00) nếu bảng rỗng.
     * Biến đầu vào:
     *   - $ket_noi : Kết nối PDO.
     */
    public static function tao_bang_csdl_chuan_tv1_tv2(PDO $ket_noi): void
    {
        $la_mysql = ($ket_noi->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
        $khoa_tu_tang = $la_mysql ? 'BIGINT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $duoi_bang = $la_mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $cac_lenh_tao_bang = [
            // 1. Tài khoản người dùng (Phụ huynh / Lễ tân / Bác sĩ / Admin)
            "CREATE TABLE IF NOT EXISTS tai_khoan_nguoi_dung (
                ma_tai_khoan {$khoa_tu_tang},
                ten_dang_nhap VARCHAR(60) NULL UNIQUE,
                ho_ten VARCHAR(100) NOT NULL,
                so_dien_thoai VARCHAR(15) NOT NULL UNIQUE,
                so_dien_thoai_phu VARCHAR(15) NULL,
                email VARCHAR(120) NULL,
                moi_quan_he VARCHAR(50) NULL,
                dia_chi VARCHAR(255) NULL,
                so_cccd VARCHAR(20) NULL,
                mat_khau_ma_hoa VARCHAR(255) NOT NULL,
                vai_tro VARCHAR(20) NOT NULL DEFAULT 'PHU_HUYNH',
                trang_thai_hoat_dong TINYINT NOT NULL DEFAULT 1,
                ly_do_khoa VARCHAR(255) NULL,
                ngay_tao DATETIME NOT NULL
            ){$duoi_bang}",

            // 2. Cấu hình khung giờ 3 ca động do Admin quản trị (Quy ước 1)
            "CREATE TABLE IF NOT EXISTS cau_hinh_ca_kham (
                ma_ca VARCHAR(20) PRIMARY KEY,
                ten_ca VARCHAR(60) NOT NULL,
                gio_bat_dau VARCHAR(5) NOT NULL,
                gio_ket_thuc VARCHAR(5) NOT NULL,
                do_dai_khung_phut INT NOT NULL DEFAULT 60,
                dang_ap_dung TINYINT NOT NULL DEFAULT 1
            ){$duoi_bang}",

            // 3. Cấu hình động các mục chỉ số đo mở rộng do Admin quản trị (Quy ước 5 & Form LT-09)
            "CREATE TABLE IF NOT EXISTS cau_hinh_chi_so_do (
                ma_chi_so VARCHAR(40) PRIMARY KEY,
                ten_hien_thi VARCHAR(100) NOT NULL,
                don_vi VARCHAR(30) NULL,
                kieu_du_lieu VARCHAR(20) NOT NULL DEFAULT 'SO_THUC',
                gia_tri_toi_thieu DECIMAL(10,2) NULL,
                gia_tri_toi_da DECIMAL(10,2) NULL,
                bat_buoc TINYINT NOT NULL DEFAULT 0,
                dang_bat TINYINT NOT NULL DEFAULT 1,
                thu_tu_hien_thi INT NOT NULL DEFAULT 1
            ){$duoi_bang}",

            // 4. Danh mục chuyên khoa nhi
            "CREATE TABLE IF NOT EXISTS chuyen_khoa (
                ma_chuyen_khoa {$khoa_tu_tang},
                ten_chuyen_khoa VARCHAR(120) NOT NULL,
                trang_thai TINYINT NOT NULL DEFAULT 1
            ){$duoi_bang}",

            // 5. Danh sách bác sĩ & trạng thái trực / nghỉ đột xuất
            "CREATE TABLE IF NOT EXISTS bac_si (
                ma_bac_si {$khoa_tu_tang},
                ho_ten VARCHAR(120) NOT NULL,
                ma_chuyen_khoa BIGINT NOT NULL,
                phong_kham VARCHAR(40) NOT NULL,
                trang_thai_truc VARCHAR(20) NOT NULL DEFAULT 'SAN_SANG',
                nghi_tu DATETIME NULL,
                nghi_den DATETIME NULL,
                ly_do_nghi VARCHAR(255) NULL
            ){$duoi_bang}",

            // 6. Hồ sơ bệnh nhi CỐ ĐỊNH (Form KH-04 đồng bộ 1-1 Form LT-08; gộp chung 1 cột ghi_chu_ho_so)
            "CREATE TABLE IF NOT EXISTS ho_so_benh_nhi (
                ma_benh_nhi {$khoa_tu_tang},
                ma_tai_khoan_phu_huynh BIGINT NULL,
                ho_ten_nguoi_giam_ho VARCHAR(100) NOT NULL,
                so_dien_thoai VARCHAR(15) NOT NULL,
                so_dien_thoai_phu VARCHAR(15) NULL,
                moi_quan_he VARCHAR(50) NULL,
                email VARCHAR(120) NULL,
                dia_chi VARCHAR(255) NULL,
                so_cccd VARCHAR(20) NULL,
                ho_ten_be VARCHAR(100) NOT NULL,
                ho_ten_be_khong_dau VARCHAR(100) NOT NULL,
                ngay_sinh DATE NOT NULL,
                gioi_tinh VARCHAR(10) NOT NULL,
                so_dinh_danh_ca_nhan VARCHAR(30) NULL,
                ghi_chu_ho_so TEXT NULL,
                can_nang_gan_nhat_kg DECIMAL(5,2) NULL,
                chieu_cao_gan_nhat_cm DECIMAL(5,1) NULL,
                so_lan_kham INT NOT NULL DEFAULT 0,
                lan_kham_cuoi DATE NULL,
                ngay_tao DATETIME NOT NULL
            ){$duoi_bang}",

            // 7. Lịch hẹn khám (ma_benh_nhi cho phép NULL để không tạo hồ sơ giả; không dùng mã lịch hẹn)
            "CREATE TABLE IF NOT EXISTS lich_hen (
                ma_lich_hen {$khoa_tu_tang},
                ma_nhom_lich VARCHAR(40) NULL,
                ma_tai_khoan_phu_huynh BIGINT NULL,
                ma_benh_nhi BIGINT NULL,
                ho_ten_nguoi_giam_ho VARCHAR(100) NOT NULL,
                so_dien_thoai VARCHAR(15) NOT NULL,
                loai_lich_hen VARCHAR(30) NOT NULL DEFAULT 'KHAM_THUONG',
                ma_chuyen_khoa BIGINT NULL,
                ma_bac_si BIGINT NULL,
                ma_luot_kham_truoc BIGINT NULL,
                ngay_kham DATE NOT NULL,
                ma_ca VARCHAR(20) NOT NULL,
                khung_gio VARCHAR(5) NOT NULL,
                kenh_dat VARCHAR(40) NOT NULL,
                nhan_lich_su_kham VARCHAR(30) NOT NULL DEFAULT 'CHUA_CO_LICH_SU_KHAM',
                trang_thai VARCHAR(30) NOT NULL DEFAULT 'DA_DAT_LICH',
                trieu_chung TEXT NULL,
                ghi_chu_khach TEXT NULL,
                ghi_chu_noi_bo TEXT NULL,
                co_khach_vua_cap_nhat TINYINT NOT NULL DEFAULT 0,
                so_lan_doi_lich INT NOT NULL DEFAULT 0,
                ghi_de_trung_gio TINYINT NOT NULL DEFAULT 0,
                ly_do_ghi_de VARCHAR(255) NULL,
                ly_do_huy VARCHAR(255) NULL,
                thoi_diem_huy DATETIME NULL,
                thoi_diem_dat DATETIME NOT NULL,
                thoi_diem_cap_nhat DATETIME NOT NULL
            ){$duoi_bang}",

            // 8. Danh sách khám hôm nay - Tiếp nhận & Hàng đợi (Form LT-09 & LT-10; lưu chỉ số đo MỚI + mở rộng động JSON)
            "CREATE TABLE IF NOT EXISTS luot_tiep_nhan_hang_doi (
                ma_luot {$khoa_tu_tang},
                ma_nhom_kham VARCHAR(40) NULL,
                ma_lich_hen BIGINT NULL,
                ma_benh_nhi BIGINT NOT NULL,
                ma_bac_si BIGINT NOT NULL,
                phong_kham VARCHAR(40) NOT NULL,
                ngay_kham DATE NOT NULL,
                gio_hen_goc VARCHAR(5) NULL,
                thoi_diem_tiep_nhan DATETIME NOT NULL,
                can_nang_kg DECIMAL(5,2) NOT NULL,
                chieu_cao_cm DECIMAL(5,1) NULL,
                than_nhiet_do_c DECIMAL(4,1) NOT NULL,
                trieu_chung_hom_nay TEXT NOT NULL,
                chi_so_mo_rong_json TEXT NULL,
                nguoi_dua_di_ten VARCHAR(100) NULL,
                nguoi_dua_di_sdt VARCHAR(15) NULL,
                ghi_chu_gui_bac_si TEXT NULL,
                trang_thai VARCHAR(30) NOT NULL DEFAULT 'CHO_KHAM',
                hien_thi_ben_bac_si TINYINT NOT NULL DEFAULT 1,
                ly_do_huy_luot VARCHAR(255) NULL,
                ma_nhan_vien_tiep_nhan BIGINT NOT NULL
            ){$duoi_bang}",

            // 9. Thông báo đồng bộ 2 chiều real-time TV1 <-> TV2
            "CREATE TABLE IF NOT EXISTS thong_bao_dong_bo (
                ma_thong_bao {$khoa_tu_tang},
                vai_tro_nhan VARCHAR(20) NOT NULL,
                ma_tai_khoan_nhan BIGINT NULL,
                so_dien_thoai_nhan VARCHAR(15) NULL,
                tieu_de VARCHAR(180) NOT NULL,
                noi_dung TEXT NOT NULL,
                da_doc TINYINT NOT NULL DEFAULT 0,
                thoi_gian_tao DATETIME NOT NULL
            ){$duoi_bang}",
        ];

        foreach ($cac_lenh_tao_bang as $sql) {
            $ket_noi->exec($sql);
        }

        // Khởi tạo 3 ca mặc định nếu bảng cau_hinh_ca_kham đang rỗng
        $so_ca = (int)$ket_noi->query('SELECT COUNT(*) FROM cau_hinh_ca_kham')->fetchColumn();
        if ($so_ca === 0) {
            $stmt_ca = $ket_noi->prepare(
                'INSERT INTO cau_hinh_ca_kham (ma_ca, ten_ca, gio_bat_dau, gio_ket_thuc, do_dai_khung_phut, dang_ap_dung)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            foreach (self::CA_MAC_DINH as $ma_ca => $ca) {
                $stmt_ca->execute([$ma_ca, $ca['ten_ca'], $ca['gio_bat_dau'], $ca['gio_ket_thuc'], $ca['do_dai_khung_phut']]);
            }
        }
    }
}
