# 🗺️ Bản Đồ Thiết Kế Backend Vai Trò Khách Hàng (100% Tên Hàm & Biến Tiếng Việt Không Dấu)

Tài liệu này là **bản đồ tra cứu nhanh 100% đồng bộ** với bộ mã nguồn mẫu trong thư mục `Phan_cong_nhom/Backend_Khach_Hang/`, được thiết kế dựa trên [Dac_ta_Chinh_sua_va_Backend_Khach_hang.md](../Dac_ta_Chinh_sua_va_Backend_Khach_hang.md) và cấu trúc 28 bảng của [database.sql](../../database.sql).

> [!IMPORTANT]
> **Trạng thái & Chuẩn đặt tên:**
> 1. Toàn bộ **tên hàm, tên tham số, tên biến cục bộ và khóa dữ liệu trả về** trong cả 4 file đều đã chuẩn hóa **100% tiếng Việt không dấu (`snake_case`)** (chỉ giữ hàm khởi tạo `__construct()` của PHP, hàm mặc định `index()` theo `index.php`, và gọi lại các hàm lõi sẵn có của hệ thống như `BoKiemTraDuLieu`, `Database`, `AppointmentModel`, `WorkflowStore`).
> 2. Bộ mã nguồn mẫu đang đặt an toàn trong `Phan_cong_nhom/Backend_Khach_Hang/`, **chưa ghi đè** thư mục `app/` đang chạy.

> [!WARNING]
> **Lưu ý đồng bộ với thành viên Frontend:** Do toàn bộ tên action URL ở Controller (VD: `action=dang_nhap`, `action=gui_dat_lich`, `action=huy_lich_hen`) và biến truyền sang View (`$phu_huynh`, `$danh_sach_be`, `$danh_sach_lich_hen`, `$lich_su_kham_va_hoa_don`) đã chuẩn hóa **100% tiếng Việt không dấu**, thành viên Frontend cần gắn đúng bảng Route URL và tên biến ở **Mục 3** và **Mục 6** trước khi chép vào `app/`.

---

## 1. Kiến Trúc Tổng Quan & Luồng Chạy MVC

Toàn bộ Backend vai trò Khách hàng được gom lại thành **đúng 4 file MVC tinh gọn** (thay vì rải rác ở 6 file cũ hơn 7.800 dòng):

```mermaid
flowchart LR
    V["Views / Biểu mẫu HTML + JS<br/>(app/views/auth, home, customer)"] -->|GET / POST + CSRF| R["Router chính<br/>(index.php)"]
    R -->|page=auth| C1["AuthController.php<br/>(Xác thực)"]
    R -->|page=home| C2["HomeController.php<br/>(Trang công khai & Vãng lai)"]
    R -->|page=customer| C3["CustomerController.php<br/>(Cổng Phụ huynh)"]
    C1 & C2 & C3 -->|100% hàm tiếng Việt không dấu| M["KhachHangModel.php<br/>(1 Model trung tâm duy nhất)"]
    M -->|Tái sử dụng hàm lõi sẵn có| H["Lõi hệ thống sẵn có<br/>(BoKiemTraDuLieu, Database,<br/>AppointmentModel, WorkflowStore,<br/>ProfileModel, NotificationModel)"]
    H -->|PDO Prepared Statements| DB[("MySQL / SQLite<br/>database.sql")]
```

---

## 2. Thống Kê Số Lượng File, Vị Trí Áp Dụng & Tổng Số Hàm

| STT | File mẫu trong `Backend_Khach_Hang/` | Vị trí sẽ chép vào dự án (`app/`) | Số dòng | Tổng số hàm | Vai trò chính |
| :-: | :--- | :--- | :-: | :-: | :--- |
| 1 | `models/KhachHangModel.php` | `app/models/KhachHangModel.php` | 1.466 | **28 hàm** (19 nghiệp vụ `public` + 9 phụ trợ `private`) | Lõi xử lý toàn bộ 13 chức năng, 12 biểu mẫu & truy vấn CSDL của Khách hàng |
| 2 | `controllers/AuthController.php` | `app/controllers/AuthController.php` | 200 | **9 hàm** (6 `public` + 3 `private`) | Tiếp nhận Đăng nhập, Đăng ký 4 ô, Quên mật khẩu 4 thông tin (`<form POST>` + Session Flash), CSRF, Đăng xuất |
| 3 | `controllers/HomeController.php` | `app/controllers/HomeController.php` | 155 | **9 hàm** (`public`) | Trang chủ, Giới thiệu, Dịch vụ, Bác sĩ, Liên hệ tổng đài, Khung giờ, Đặt lịch nhanh & AI vãng lai |
| 4 | `controllers/CustomerController.php` | `app/controllers/CustomerController.php` | 425 | **23 hàm** (21 `public` + 2 `private`) | Cổng phụ huynh, Đặt/Lọc/Đổi/Hủy/Ghi chú lịch, Hồ sơ bé chỉ xem, Gộp Lịch sử & Hóa đơn + VietQR, Hồ sơ cá nhân, Đổi mật khẩu, Thông báo, Trợ lý ảo |
| — | **Tổng cộng** | **4 file (1 Model + 3 Controller)** | **2.246** | **69 hàm** *(19 hàm nghiệp vụ cốt lõi)* | **100% tên hàm & biến tiếng Việt không dấu, 0 lỗi cú pháp (`php -l`)** |

---

## 3. Bản Đồ Chi Tiết 12 Biểu Mẫu (Form → Controller → Model → CSDL)

| # | Tên Biểu mẫu (Form) | View hiển thị (`app/views/...`) | Route URL & Method | Hàm Controller tiếp nhận | Ô dữ liệu bắt vào (`$_POST` / `$_GET` ưu tiên tiếng Việt không dấu) | Hàm Model xử lý (`KhachHangModel`) | Bảng CSDL tác động | Kiểu phản hồi |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1** | **Đăng nhập** | `auth/login.php` | `POST ?page=auth&action=dang_nhap` | `AuthController::dang_nhap()` | `so_dien_thoai`, `mat_khau` *(hỗ trợ thêm `username`/`password`)* | `dang_nhap_tai_khoan()` | `nguoi_dung` (SELECT) + `$_SESSION` (khóa tạm `dn_{sdt}`) | Redirect + `$_SESSION` Flash (`$thong_bao_tam`) |
| **2** | **Đăng ký tài khoản (4 ô)** | `auth/login.php` (tab đăng ký) | `POST ?page=auth&action=dang_ky` | `AuthController::dang_ky()` | `ho_va_ten`, `so_dien_thoai`, `mat_khau`, `nhap_lai_mat_khau` | `dang_ky_tai_khoan()` | `nguoi_dung` (INSERT), `ho_so_benh_nhi` & `phieu_hen_kham` (UPDATE liên kết SĐT cũ) | Redirect + `$_SESSION` Flash (`$thong_bao_tam`) |
| **3** | **Quên mật khẩu (4 thông tin)** | `auth/login.php` (tab quên MK) | `POST ?page=auth&action=quen_mat_khau` | `AuthController::quen_mat_khau()` | `so_dien_thoai`, `ho_va_ten`, `ngay_sinh`, `so_cccd`, `mat_khau_moi`, `nhap_lai_mat_khau_moi` | `dat_lai_mat_khau_khi_quen()` | `nguoi_dung` (SELECT đối chiếu + UPDATE `mat_khau_ma_hoa`) + `$_SESSION` (`qmk_{sdt}`) | Redirect + `$_SESSION` Flash (`$thong_bao_tam`) |
| **4** | **Đặt lịch nhanh khách vãng lai** | `home/index.php` | `POST ?page=home&action=dat_lich_nhanh` | `HomeController::dat_lich_nhanh()` | `ho_ten_phu_huynh`, `so_dien_thoai`, `ho_ten_be`, `ngay_sinh_be`, `gioi_tinh_be`, `so_dinh_danh_ca_nhan`, `ngay_hen_kham`, `khung_gio_hen`, `danh_sach_bac_si`, `ghi_chu` | `dat_lich_nhanh_khach_vang_lai()` | `phieu_hen_kham` (INSERT), `ho_so_benh_nhi` (gắn thông tin bé để lễ tân tiếp đón) | AJAX JSON (`apiResponse`) |
| **5** | **Đặt lịch sau đăng nhập** | `customer/booking.php` & `customer/account.php` | `POST ?page=customer&action=gui_dat_lich` | `CustomerController::gui_dat_lich()` | Chọn bé cũ: `ma_benh_nhi`; hoặc bé mới: `ho_ten_be_moi`, `ngay_sinh_be_moi`, `gioi_tinh_be_moi`, `ma_dinh_danh_be_moi`, `luu_y_suc_khoe_be_moi` + `ngay_hen_kham`, `khung_gio_hen`, `hinh_thuc_kham`, `danh_sach_bac_si`, `ghi_chu` | `dat_lich_kham_phu_huynh()` | `phieu_hen_kham` (INSERT/UPDATE nếu xác nhận đổi lịch trùng), `ho_so_benh_nhi` (tạo bản ghi gắn phiếu hẹn nếu bé mới, chưa hiện ở Hồ sơ bé) | AJAX JSON (`apiResponse`) |
| **6** | **Đổi ngày giờ lịch hẹn** | `customer/account.php` (tab lịch hẹn) | `POST ?page=customer&action=doi_lich_hen` | `CustomerController::doi_lich_hen()` | `ma_phieu_hen`, `ngay_hen_moi`, `khung_gio_moi`, `ghi_chu` | `doi_lich_hen()` | `phieu_hen_kham` (UPDATE ngày giờ & tăng `so_lan_doi_lich`) | AJAX JSON (`apiResponse`) |
| **7** | **Hủy lịch hẹn** | `customer/account.php` (tab lịch hẹn) | `POST ?page=customer&action=huy_lich_hen` | `CustomerController::huy_lich_hen()` | `ma_phieu_hen`, `ly_do_huy` *(bắt buộc)* | `huy_lich_hen()` | `phieu_hen_kham` (UPDATE `trang_thai_lich_hen = 'DA_HUY'`, `ly_do_huy`, `thoi_diem_huy`) | AJAX JSON (`apiResponse`) |
| **8** | **Bổ sung ghi chú lịch hẹn** | `customer/account.php` (tab lịch hẹn) | `POST ?page=customer&action=bo_sung_ghi_chu` | `CustomerController::bo_sung_ghi_chu()` | `ma_phieu_hen`, `ghi_chu` | `bo_sung_ghi_chu_lich_hen()` | `phieu_hen_kham` (UPDATE `ghi_chu_khach_hang`), `benh_an_dien_tu_emr` (UPDATE nếu chưa hoàn tất), `thong_bao` (INSERT gửi `LE_TAN`) | AJAX JSON (`apiResponse`) |
| **9** | **Lọc danh sách lịch hẹn** | `customer/account.php` (tab lịch hẹn) | `GET ?page=customer&action=tai_khoan&tab=lich_hen` | `CustomerController::tai_khoan()` | `be_id`, `trang_thai` (`da_dat_lich` / `da_huy` / `tat_ca`) | `lay_danh_sach_lich_hen()` | `phieu_hen_kham` (SELECT lọc theo SĐT + bé + trạng thái) | Render View kèm `$danh_sach_lich_hen` & `$bo_loc_lich_hen` |
| **10** | **Cập nhật thông tin phụ huynh** | `customer/account.php` (tab hồ sơ) | `POST ?page=customer&action=cap_nhat_tai_khoan` | `CustomerController::cap_nhat_tai_khoan()` | `ho_va_ten`, `ngay_sinh`, `gioi_tinh`, `so_cccd`, `email_lien_he`, `dia_chi`, `moi_quan_he` | `cap_nhat_thong_tin_phu_huynh()` | `nguoi_dung` (UPDATE) + đồng bộ sang `ho_so_benh_nhi` | AJAX JSON (`apiResponse`) |
| **11** | **Đổi mật khẩu** | `customer/account.php` (tab bảo mật) | `POST ?page=customer&action=doi_mat_khau` | `CustomerController::doi_mat_khau()` | `mat_khau_hien_tai`, `mat_khau_moi`, `nhap_lai_mat_khau_moi` | `doi_mat_khau()` | `nguoi_dung` (SELECT kiểm tra Bcrypt + UPDATE `mat_khau_ma_hoa`) | AJAX JSON (`apiResponse`) |
| **12** | **Nhắn tin Trợ lý ảo** | `customer/ai-assistant.php` & `partials/ai_widget.php` | `POST ?page=customer&action=gui_tin_nhan_tro_ly_ao` *(vãng lai: `page=home&action=tro_chuyen_tro_ly_ao`)* | `CustomerController::gui_tin_nhan_tro_ly_ao()` / `HomeController::tro_chuyen_tro_ly_ao()` | `noi_dung` *(hỗ trợ thêm `message`)* | `xu_ly_tin_nhan_tro_ly_ao()` | `lich_su_chat_ai` (INSERT tin nhắn `user` & `assistant`) | AJAX JSON (`apiResponse`) |

---

## 4. Danh Mục Chi Tiết Từng Hàm Theo File (Kèm Vị Trí Dòng Chính Xác)

### 4.1. `models/KhachHangModel.php` (28 hàm — 19 nghiệp vụ + 9 phụ trợ)

| Nhóm | Dòng | Tên hàm | Phục vụ chức năng | Hàm lõi sẵn có tái sử dụng |
| :--- | :-: | :--- | :--- | :--- |
| **A. Xác thực** | L31 | `dang_ky_tai_khoan()` | CN 4, Form 2: Đăng ký 4 ô, không tạo hồ sơ bé | `BoKiemTraDuLieu`, `Database`, `ClinicService` |
| **A. Xác thực** | L116 | `dang_nhap_tai_khoan()` | CN 5, Form 1: Phụ huynh chỉ dùng SĐT; khóa 5 phút sau 5 lần sai | `BoKiemTraDuLieu`, `Database`, `ClinicService` |
| **A. Xác thực** | L185 | `dat_lai_mat_khau_khi_quen()` | CN 6, Form 3: Đối chiếu SĐT + Họ tên + Ngày sinh + CCCD 12 số | `BoKiemTraDuLieu`, `Database`, `ClinicService` |
| **A. Xác thực** | L284 | `doi_mat_khau()` | CN 13, Form 11: Đổi mật khẩu khi đang đăng nhập | `BoKiemTraDuLieu`, `ClinicService::changeUserPassword()` |
| **B. Hồ sơ** | L315 | `lay_thong_tin_phu_huynh()` | CN 12: Đọc hồ sơ cá nhân phụ huynh (khóa tiếng Việt không dấu) | `ProfileModel::customer()` |
| **B. Hồ sơ** | L338 | `cap_nhat_thong_tin_phu_huynh()` | CN 12, Form 10: Cập nhật 7 trường hồ sơ phụ huynh | `ProfileModel::updateCustomer()` |
| **B. Hồ sơ** | L368 | `lay_danh_sach_be_da_kham_xong()` | CN 8 & 10: Chỉ trả về các bé đã có ít nhất 1 lượt `HOAN_TAT` | `PatientModel::childrenOf()`, `Database` |
| **C. Đặt lịch** | L431 | `lay_khung_gio_trong()` | CN 3, 8, 9: Trả khung giờ 3 ca trống (có gom nhóm nhiều BS) | `WorkflowStore::buildShiftSchedule()`, `AppointmentModel` |
| **C. Đặt lịch** | L473 | `dat_lich_nhanh_khach_vang_lai()` | CN 3, Form 4: Đặt lịch nhanh tại Trang chủ | `BoKiemTraDuLieu`, `WorkflowStore`, `AppointmentModel` |
| **C. Đặt lịch** | L618 | `dat_lich_kham_phu_huynh()` | CN 8, Form 5: Đặt lịch chọn bé cũ hoặc nhập bé mới ngay trên form | `BoKiemTraDuLieu`, `WorkflowStore`, `AppointmentModel` |
| **C. Đặt lịch** | L785 | `lay_danh_sach_lich_hen()` | CN 9, Form 9: Lấy & lọc danh sách lịch hẹn theo bé và trạng thái | `AppointmentModel::byPhone()` |
| **C. Đặt lịch** | L852 | `doi_lich_hen()` | CN 9, Form 6: Đổi ngày giờ lịch hẹn (khóa < 60 phút) | `AppointmentModel::reschedule()` |
| **C. Đặt lịch** | L884 | `huy_lich_hen()` | CN 9, Form 7: Hủy lịch hẹn bắt buộc lý do (khóa < 60 phút) | `AppointmentModel::cancel()` |
| **C. Đặt lịch** | L918 | `bo_sung_ghi_chu_lich_hen()` | CN 9, Form 8: Ghi chú chống lặp & báo về `LE_TAN` | `WorkflowStore`, `Database`, `NotificationModel` |
| **D. Lịch sử & HĐ** | L988 | `lay_lich_su_kham_va_hoa_don()` | CN 11: Màn hình gộp đủ 7 nhóm thông tin + tự tạo VietQR | `Database`, `ClinicService` |
| **E. Thông báo** | L1164 | `lay_danh_sach_thong_bao()` | CN 12: Lấy thông báo của phụ huynh (ẩn thông báo nội bộ) | `NotificationModel::all()` |
| **E. Thông báo** | L1204 | `danh_dau_da_doc_thong_bao()` | CN 12: Đánh dấu đã đọc 1 hoặc tất cả (chống IDOR) | `NotificationModel` |
| **F. Trợ lý ảo** | L1235 | `xu_ly_tin_nhan_tro_ly_ao()` | CN 7, Form 12: Hỏi đáp triệu chứng & giờ làm việc (bỏ đặt lịch 6 bước) | `BoKiemTraDuLieu`, `WorkflowStore`, `ClinicService`, `openAIChatCompletion` |
| **F. Trợ lý ảo** | L1286 | `xoa_lich_su_tro_ly_ao()` | CN 7: Xóa lịch sử hội thoại theo phiên | `ClinicService::clearAiChatHistory()` |
| **G. Phụ trợ** | L1298–L1457 | 9 hàm `private static` | `lay_gia_tri_form`, `chuan_hoa_ho_ten_so_khop`, `tra_loi_sai_xac_minh_quen_mat_khau`, `chuan_hoa_gioi_tinh`, `trich_xuat_danh_sach_bac_si`, `gop_ghi_chu_chong_lap`, `tao_thong_tin_vietqr`, `tach_spo2_tu_chi_so_mo_rong`, `nhan_trang_thai_hoa_don` | Tách nhỏ để hàm nghiệp vụ ngắn gọn, rõ ý |

### 4.2. Các hàm Controller theo từng file

- **`controllers/AuthController.php` (9 hàm):** `index()` (L18) → `dang_nhap()` (L27), `dang_ky()` (L61), `quen_mat_khau()` (L86), `lay_ma_csrf()` (L109), `dang_xuat()` (L121) + 3 hàm phụ trợ `khoi_tao_phien_dang_nhap()` (L136), `chuyen_huong_kem_thong_bao()` (L168), `lay_va_xoa_thong_bao_tam()` (L194).
- **`controllers/HomeController.php` (9 hàm):** `index()` (L17) → `trang_chu()` (L26), `gioi_thieu()` (L47), `dich_vu()` (L60), `bac_si()` (L73), `lien_he()` (L86), `lay_khung_gio()` (L98), `dat_lich_nhanh()` (L116), `tro_chuyen_tro_ly_ao()` (L139).
- **`controllers/CustomerController.php` (23 hàm):** `__construct()` (L36), `index()` (L56) → `tai_khoan()` (L67), `dat_lich()` (L125), `lay_khung_gio()` (L158), `gui_dat_lich()` (L182), `doi_lich_hen()` (L200), `huy_lich_hen()` (L215), `bo_sung_ghi_chu()` (L234), `ho_so_benh_nhi()` (L253), `lich_su_kham_va_hoa_don()` (L267), `danh_sach_bac_si()` (L277), `thong_bao()` (L290), `danh_dau_da_doc_thong_bao()` (L303), `danh_dau_da_doc_tat_ca_thong_bao()` (L317), `cap_nhat_tai_khoan()` (L327), `doi_mat_khau()` (L340), `tro_ly_ao()` (L354), `gui_tin_nhan_tro_ly_ao()` (L370), `xoa_lich_su_tro_ly_ao()` (L384), `dong_bo_trang_thai()` (L394) + 2 hàm phụ trợ `lay_sdt_hien_tai()` (L416), `lay_khoa_phien_ai()` (L421).

---

## 5. Cẩm Nang Trả Lời Nhanh Khi Giảng Viên Hỏi Bảo Vệ

| Câu hỏi giảng viên hay hỏi | Mở ngay file & dòng này | Ý chính trả lời gọn gàng |
| :--- | :--- | :--- |
| **1. Đăng ký chỉ 4 ô xử lý & mã hóa mật khẩu ở đâu?** | `AuthController::dang_ky()` (L61) → `KhachHangModel::dang_ky_tai_khoan()` (L31) | Validate 4 ô bằng `BoKiemTraDuLieu`, kiểm tra trùng `so_dien_thoai`, băm 1 chiều Bcrypt (`password_hash`) trước khi `INSERT INTO nguoi_dung`, tuyệt đối không tạo hồ sơ bé. |
| **2. Chặn khách hàng đăng nhập bằng email/username & khóa 5 lần sai ở đâu?** | `KhachHangModel::dang_nhap_tai_khoan()` (L116–L179) | SQL tách rõ: `ma_vai_tro_id = 5` (Phụ huynh) **chỉ** khớp `so_dien_thoai`; nhân viên vẫn giữ nguyên. Đếm sai bằng `BoKiemTraDuLieu::ghi_nhan_dang_nhap_sai('dn_' . $sdt)` đủ 5 lần khóa 5 phút. |
| **3. Quên mật khẩu đối chiếu 4 thông tin bảo mật thế nào?** | `KhachHangModel::dat_lai_mat_khau_khi_quen()` (L185–L279) | Kiểm tra đủ `ngay_sinh` & `so_cccd` 12 số (thiếu thì hướng dẫn liên hệ Lễ tân/tổng đài). So khớp Họ tên (không phân biệt hoa/thường), Ngày sinh và CCCD (`hash_equals`). Sai trả 1 thông báo chung, khóa 5 phút sau 5 lần thử (`qmk_{sdt}`). |
| **4. Tại sao bé mới đặt lịch chưa hiện ở Hồ sơ bệnh nhi?** | `KhachHangModel::lay_danh_sach_be_da_kham_xong()` (L368–L423) | Chỉ trả về các bé thuộc đúng phụ huynh và đã có ít nhất 1 bệnh án `trang_thai_ca = 'HOAN_TAT'` trong `benh_an_dien_tu_emr`. |
| **5. Màn hình gộp Lịch sử khám & Hóa đơn ghép từ bảng nào, mã VietQR tạo ở đâu?** | `KhachHangModel::lay_lich_su_kham_va_hoa_don()` (L988–L1156) & `tao_thong_tin_vietqr()` (L1395) | Ghép đủ 7 nhóm thông tin từ `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `hoa_don_vien_phi`. Hóa đơn `CHO_THANH_TOAN` tự sinh ảnh VietQR từ cấu hình ngân hàng; đã xóa hàm tự xác nhận thanh toán. |
| **6. Quy tắc khóa đổi/hủy trước 60 phút & bắt buộc lý do hủy chạy ở đâu?** | `KhachHangModel::doi_lich_hen()` (L852), `huy_lich_hen()` (L884), `bo_sung_ghi_chu_lich_hen()` (L918) | Kiểm tra đúng quyền sở hữu theo SĐT đang đăng nhập (chống IDOR), khóa khi đang khám hoặc < 60 phút trước giờ khám qua `WorkflowStore::canCustomerModifyAppointment(..., 60)` và `AppointmentModel::cancel(..., ['require_reason' => true])`. |
| **7. Form lọc lịch hẹn chạy ở đâu?** | `CustomerController::tai_khoan()` (L75) → `KhachHangModel::lay_danh_sach_lich_hen()` (L785) | Bắt `be_id` và `trang_thai` từ `$_GET`, lọc ngay trên Backend và trả lại `$danh_sach_lich_hen` cùng `$bo_loc_lich_hen` cho View. |

---

## 6. Bảng Biến Truyền Từ Controller Sang View (Hợp Đồng Cho Thành Viên Frontend)

| View (`app/views/...`) | Các biến PHP tiếng Việt không dấu nhận được |
| :--- | :--- |
| `auth/login.php` | `$tieu_de_trang`, `$thong_bao_tam` *(gồm `thanh_cong`, `noi_dung`, `tab`, `so_dien_thoai`, `loi_theo_truong`)*, `$danh_sach_nhan_vien`, `$danh_sach_khach_hang`, `$cau_hinh_phong_kham` |
| `home/index.php` | `$tieu_de_trang`, `$danh_sach_bac_si`, `$thong_ke`, `$danh_sach_dich_vu`, `$cau_hinh_phong_kham`, `$phu_huynh`, `$cau_hinh_ca_kham`, `$danh_sach_chuyen_khoa` |
| `home/contact.php` | `$tieu_de_trang`, `$cau_hinh_phong_kham` *(chỉ hiển thị tổng đài, địa chỉ, giờ làm việc)* |
| `customer/account.php` | `$tieu_de_trang`, `$phu_huynh`, `$danh_sach_be`, `$danh_sach_lich_hen`, `$lich_hen_sap_toi`, `$bo_loc_lich_hen`, `$lich_tai_kham`, `$lich_su_kham_va_hoa_don`, `$bac_si_gan_nhat_theo_be`, `$tong_da_chi_tieu`, `$tong_cho_thanh_toan`, `$co_lich_su_kham`, `$danh_sach_chuyen_khoa`, `$cau_hinh_ca_kham`, `$moc_dong_bo`, `$danh_sach_bac_si`, `$lich_su_tro_ly_ao`, `$cau_hinh_phong_kham` |
| `customer/booking.php` | `$tieu_de_trang`, `$phu_huynh`, `$danh_sach_be`, `$lich_hen_sap_toi`, `$danh_sach_bac_si`, `$danh_sach_chuyen_khoa`, `$danh_sach_dich_vu`, `$cau_hinh_phong_kham`, `$cau_hinh_ca_kham`, `$co_lich_su_kham`, `$lich_su_kham_va_hoa_don`, `$lich_tai_kham` |
| `customer/children.php` | `$tieu_de_trang`, `$phu_huynh`, `$danh_sach_be` |
| `customer/home-notifications.php` | `$tieu_de_trang`, `$phu_huynh`, `$danh_sach_thong_bao` |
| `customer/ai-assistant.php` | `$tieu_de_trang`, `$phu_huynh`, `$danh_sach_be`, `$lich_su_tro_ly_ao`, `$cau_hinh_ca_kham` |

---

## 7. Hướng Dẫn Áp Dụng Vào `app/` Sau Khi Đồng Bộ Giao Diện

1. Chép `Phan_cong_nhom/Backend_Khach_Hang/models/KhachHangModel.php` → `app/models/KhachHangModel.php` *(tự động nạp qua `spl_autoload_register` trong `config.php`)*.
2. Chép đè 3 file Controller tương ứng vào `app/controllers/` (`AuthController.php`, `HomeController.php`, `CustomerController.php`).
3. Xóa file giao diện không dùng nữa: `app/views/customer/feedback.php` (và gộp `medical-records.php`, `payments.php` vào `customer/account.php`).
4. Cập nhật các đường dẫn `action=` và tên biến trong View theo bảng Mục 3 & Mục 6 rồi kiểm thử lần lượt 12 biểu mẫu.
