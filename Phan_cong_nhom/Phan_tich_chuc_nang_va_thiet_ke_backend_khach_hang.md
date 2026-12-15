# PHÂN TÍCH CHỨC NĂNG VÀ THIẾT KẾ BACKEND VAI TRÒ KHÁCH HÀNG — KIDCARE

**Ngày lập:** 15/12/2026  
**Phạm vi:** Luồng khám bệnh của vai trò Khách hàng / Phụ huynh  
**Nguồn đối chiếu:** `index.php`, `CustomerController`, `AuthController`, các view `customer/*`, `auth/login.php`, các model `ProfileModel`, `PatientModel`, `AppointmentModel`, `InvoiceModel`, `NotificationModel`, `FeedbackModel`, `ClinicService`, `WorkflowStore`, `BoKiemTraDuLieu` và `database.sql`.  
**Tính chất:** Chỉ phân tích và thiết kế; không sửa mã nguồn, không sinh mã triển khai.

---

## 0. CÁCH ĐẾM VÀ PHẠM VI

### 0.1. Đơn vị đếm

- **Một chức năng** là một mục tiêu nghiệp vụ hoàn chỉnh mà phụ huynh thực hiện được. Các action alias, action redirect, action trùng chức năng hoặc endpoint chết được gộp/loại để không đếm trùng.
- **Một biểu mẫu** là một loại form nhập liệu duy nhất. Cùng một loại form xuất hiện ở nhiều màn hình vẫn chỉ tính là 1 loại; số lần xuất hiện trên giao diện được thống kê riêng.
- Chức năng **hỗ trợ kỹ thuật** là các endpoint phục vụ trực tiếp một bước nghiệp vụ nhưng người dùng không nhập liệu trực tiếp (xem khung giờ trống, đồng bộ trạng thái).

### 0.2. Phạm vi bao gồm

- Đăng nhập, đăng ký, đăng xuất, hỗ trợ quên mật khẩu.
- Hồ sơ phụ huynh và hồ sơ bệnh nhi.
- Đặt lịch khám, xem khung giờ, đặt lịch bằng AI, chat tư vấn AI.
- Xem, đổi giờ, hủy lịch hẹn, ghi chú lịch hẹn.
- Xem bệnh án điện tử, đơn thuốc, hóa đơn và thanh toán.
- Thông báo, đánh giá dịch vụ, khiếu nại.
- Đồng bộ trạng thái realtime phục vụ cổng phụ huynh.

### 0.3. Phạm vi loại trừ

- Trang chủ, giới thiệu, dịch vụ, đội ngũ bác sĩ, liên hệ, tin tức và các trang marketing.
- Form đặt lịch khách vãng lai trên trang chủ.
- Sổ tiêm chủng (đã ngừng áp dụng, không có bảng dữ liệu và không còn UI).
- Các action alias/redirect, endpoint chết, endpoint trùng, view không có route, CSRF token nội bộ.

---

## 1. KẾT QUẢ KIỂM KÊ HIỆN TRẠNG

### 1.1. Con số tổng hợp

| Chỉ tiêu | Số lượng |
|---|---:|
| Chức năng nghiệp vụ trực tiếp | 25 |
| Chức năng hỗ trợ kỹ thuật | 2 |
| **Tổng chức năng hiện có** | **27** |
| **Biểu mẫu nhập liệu duy nhất** | **13** |
| Thể hiện form trên giao diện | 21 |
| Public method trong `CustomerController` | 35 |
| Public method trong `AuthController` | 6 |
| Tổng public method của 2 controller | 41 |
| Endpoint khách hàng có thể gọi (gồm alias/redirect) | 39 |
| Hàm backend đề xuất (công khai + nội bộ) | 37 (30 + 7) |

**Giải thích nhanh:**

- 41 public method gồm 35 action của `CustomerController` và 6 method của `AuthController` (`index`, `login`, `register`, `forgot_password`, `csrf_token`, `logout`).
- 39 endpoint khách hàng có thể gọi = 35 action Customer + 4 method Auth (`login`, `register`, `forgot_password`, `logout`); loại `auth/index` (redirect) và `auth/csrf_token` (nội bộ). Con số này còn gồm alias/redirect/endpoint chết; sau khi gộp và loại trừ còn 27 chức năng.
- 27 chức năng là con số sau khi gộp alias/redirect/trùng và loại endpoint chết. Chi tiết ở mục 1.2 và 1.6.

### 1.2. Danh mục 27 chức năng hiện có

| STT | Nhóm | Chức năng | Điểm vào hiện tại | Loại |
|---:|---|---|---|---|
| 1 | Tài khoản | Đăng nhập | `auth/login` | Nghiệp vụ |
| 2 | Tài khoản | Đăng ký tài khoản phụ huynh | `auth/register` | Nghiệp vụ |
| 3 | Tài khoản | Đăng xuất | `auth/logout` | Nghiệp vụ |
| 4 | Tài khoản | Hỗ trợ quên / cấp lại mật khẩu | `auth/forgot_password` (chỉ hướng dẫn) | Nghiệp vụ |
| 5 | Tài khoản | Xem cổng tài khoản tổng hợp 7 tab | `customer/account` (+ `index`, `dashboard`) | Nghiệp vụ |
| 6 | Tài khoản | Cập nhật hồ sơ phụ huynh | `customer/update_account` | Nghiệp vụ |
| 7 | Tài khoản | Đổi mật khẩu | `customer/change_password` | Nghiệp vụ |
| 8 | Hồ sơ bé | Xem danh sách hồ sơ bé | `customer/children` + tab `children` | Nghiệp vụ |
| 9 | Hồ sơ bé | Thêm hồ sơ bé | `customer/add_child` | Nghiệp vụ |
| 10 | Hồ sơ bé | Sửa hồ sơ bé | `customer/update_child` | Nghiệp vụ |
| 11 | Hồ sơ bé | Xóa hồ sơ bé | `customer/delete_child` | Nghiệp vụ |
| 12 | Đặt lịch | Xem khung giờ / ca khám còn trống | `customer/slots_schedule` | Hỗ trợ |
| 13 | Đặt lịch | Đặt lịch khám đơn hoặc nhóm nhiều bác sĩ | `customer/booking`, `customer/booking_submit` | Nghiệp vụ |
| 14 | Đặt lịch | Chat tư vấn với trợ lý AI | `customer/ai_assistant`, `customer/ai_chat`, `customer/ai_chat_clear` | Nghiệp vụ |
| 15 | Đặt lịch | Đặt lịch bằng AI theo từng bước | `customer/ai_booking_start` + phiên `ai_chat` | Nghiệp vụ |
| 16 | Lịch hẹn | Xem danh sách / chi tiết lịch hẹn | `customer/home_appointments` (+ `appointments` redirect) + tab `appointments` | Nghiệp vụ |
| 17 | Lịch hẹn | Đổi giờ lịch hẹn | `customer/reschedule_appointment` | Nghiệp vụ |
| 18 | Lịch hẹn | Hủy lịch hẹn | `customer/cancel_appointment` | Nghiệp vụ |
| 19 | Lịch hẹn | Cập nhật ghi chú gửi bác sĩ / lễ tân | `customer/update_booking_note` | Nghiệp vụ |
| 20 | Lịch hẹn | Đồng bộ trạng thái realtime | `customer/sync_state` | Hỗ trợ |
| 21 | Bệnh án | Xem lịch sử khám / bệnh án / đơn thuốc | Tab `history` + `customer/medical_records` (redirect) | Nghiệp vụ |
| 22 | Hóa đơn | Xem danh sách / chi tiết hóa đơn | `customer/payments` + tab `invoices` | Nghiệp vụ |
| 23 | Hóa đơn | Thanh toán hóa đơn VietQR | `customer/pay_invoice` | Nghiệp vụ |
| 24 | Thông báo | Xem thông báo | `customer/home_notifications` (+ `notifications` redirect) | Nghiệp vụ |
| 25 | Thông báo | Đánh dấu đã đọc một hoặc tất cả thông báo | `customer/mark_notification_read`, `customer/mark_all_notifications_read` | Nghiệp vụ |
| 26 | Phản hồi | Gửi đánh giá dịch vụ | `customer/feedback`, `customer/submit_feedback` | Nghiệp vụ |
| 27 | Phản hồi | Gửi khiếu nại | `customer/submit_complaint` | Nghiệp vụ |

### 1.3. Danh mục 13 biểu mẫu nhập liệu

| STT | Biểu mẫu | Trường dữ liệu chính | Số thể hiện UI | Vị trí |
|---:|---|---|---:|---|
| 1 | Đăng nhập | `username` (SĐT/email), `password` | 1 | `auth/login.php` tab Đăng nhập |
| 2 | Đăng ký phụ huynh | `full_name`, `phone`, `dob`, `gender`, `email`, `password`, `confirm_password`, `child_name`, `child_dob`, `child_gender` | 1 | `auth/login.php` tab Đăng ký |
| 3 | Đặt lịch khám | `child_id`, `specialty`, `doctor_ids`, `appointment_type`, `booking_date`, `slot_time`, `reason`, `notes`, `ma_luot_kham_truoc` | 2 | `customer/booking.php`; tab `booking` của `account.php` |
| 4 | Thêm hồ sơ bé | `name`, `dob`, `gender`, `national_id`, `ghi_chu_ho_so` | 3 | `children.php`; modal trong `booking.php`; modal trong `account.php` |
| 5 | Sửa hồ sơ bé | `id`, `name`, `dob`, `gender`, `national_id`, `ghi_chu_ho_so` | 2 | `children.php`; tab `children` của `account.php` |
| 6 | Đổi giờ lịch hẹn | `date`, `time`, `notes` | 2 | `home-appointments.php`; tab `appointments` của `account.php` |
| 7 | Hủy lịch hẹn | `reason` | 2 | `home-appointments.php`; tab `appointments` của `account.php` |
| 8 | Ghi chú lịch hẹn | `notes` | 2 | `home-appointments.php`; tab `appointments` của `account.php` |
| 9 | Cập nhật hồ sơ phụ huynh | `name`, `dob`, `gender`, `relation`, `secondary_phone`, `cccd`, `email`, `address` | 1 | Tab `info` của `account.php` |
| 10 | Đổi mật khẩu | `old_password`, `new_password`, `confirm_password` | 1 | Tab `info` của `account.php` |
| 11 | Đánh giá dịch vụ | `doctor`, `rating`, `comment` | 2 | `feedback.php`; tab `feedback` của `account.php` |
| 12 | Khiếu nại | `topic`, `invoice_ref`, `content` | 1 | `feedback.php` |
| 13 | Chat với AI | `message` | 1 | `ai-assistant.php` |

**Tổng số thể hiện form:** 21. Có 7 loại form bị lặp giao diện: đặt lịch (2), thêm bé (3), sửa bé (2), đổi giờ (2), hủy lịch (2), ghi chú (2), đánh giá (2).

**Không tính vào 13 loại form:** form lọc danh sách lịch hẹn (`GET` theo trạng thái/từ khóa) vì chỉ lọc dữ liệu, không tạo thông tin mới; modal xác nhận VietQR vì chỉ có nút xác nhận, không có trường nhập liệu.

### 1.4. Đối chiếu nhanh hiện trạng

| Nhóm | Chức năng | Biểu mẫu |
|---|---:|---:|
| Tài khoản & xác thực | 7 | 4 (đăng nhập, đăng ký, cập nhật hồ sơ, đổi mật khẩu) |
| Hồ sơ bệnh nhi | 4 | 2 (thêm, sửa) |
| Đặt lịch & AI | 4 | 2 (đặt lịch, chat AI) |
| Quản lý lịch hẹn | 5 | 3 (đổi giờ, hủy, ghi chú) |
| Bệnh án & hóa đơn | 3 | 0 (chỉ xem/thanh toán) |
| Thông báo | 2 | 0 |
| Đánh giá & khiếu nại | 2 | 2 |
| **Tổng** | **27** | **13** |

### 1.5. Điểm mạnh và hạn chế hiện tại

#### Điểm mạnh

- Toàn bộ POST đều đi qua kiểm tra CSRF tập trung.
- Mật khẩu được băm Bcrypt; có khóa tạm sau 5 lần đăng nhập sai trong 5 phút.
- Đặt lịch có kiểm tra quyền sở hữu hồ sơ bé, kiểm tra trùng khung giờ, kiểm tra bác sĩ nghỉ và khóa ca đang diễn ra.
- Có quy tắc mỗi bé tối đa một lịch mở khi tài khoản đã có lịch sử khám; có cơ chế gợi ý đổi lịch thay vì tạo trùng.
- Có giới hạn 60 phút trước giờ hẹn đối với thao tác đổi/hủy/ghi chú của khách.
- Đặt lịch nhóm nhiều bác sĩ có mã nhóm, cập nhật ghi chú đồng bộ cho cả nhóm.
- Có thông báo nội bộ cho lễ tân/bác sĩ và cơ chế `sync_tick` để đồng bộ trạng thái.
- Validation tập trung trong `BoKiemTraDuLieu`; chuẩn hóa SĐT, CCCD, email, ngày sinh, họ tên khá đầy đủ.

#### Hạn chế và điểm cần sửa

1. **Đếm action chưa phản ánh đúng số chức năng.** `CustomerController` có 35 action nhưng chỉ tương ứng 23 chức năng của cổng khách hàng; cộng 4 chức năng xác thực ở `AuthController` thành 27 chức năng toàn hệ thống. Phần action còn lại là alias, redirect, endpoint trùng hoặc endpoint chết.
2. **Endpoint chết:** `add_vaccine` không có UI, không có bảng dữ liệu; `PatientModel::addVaccine()` trả thông báo tính năng đã ngừng.
3. **Endpoint trùng:** `booking_slots` trùng chức năng với `slots_schedule`; không view nào gọi `booking_slots`.
4. **View mồ côi:** `customer/medical-records.php` không có action; `customer/home-doctors.php` có action `home_doctors` nhưng không menu nào trỏ tới; `home/customer_home.php` chỉ được include bởi `customer/dashboard.php` đã bị alias về `account`.
5. **Redirect sai đích:** `customer/medical_records` chuyển về `account&tab=booking` thay vì `tab=history`; trong khi tab `history` mới là nơi xem bệnh án.
6. **Thanh toán tự xác nhận:** `InvoiceModel::pay()` đánh dấu `DA_THANH_TOAN` ngay khi khách bấm nút, không có webhook ngân hàng hay bước thu ngân xác nhận. Với VietQR, khách có thể bấm "đã thanh toán" dù chưa chuyển khoản.
7. **Nút thanh toán trong tab hóa đơn bị chết:** hàm JS `profPayInvoice()` có định nghĩa nhưng không có nút nào gọi; tab `invoices` chỉ hiển thị hóa đơn đã thanh toán, hóa đơn chờ chỉ có ở `payments.php` (truy cập trực tiếp hoặc qua liên kết trong thông báo), nên luồng thanh toán từ cổng tài khoản bị gián đoạn.
8. **Quên mật khẩu chưa phải chức năng thật:** chỉ hiển thị hướng dẫn hotline/quầy lễ tân, không có form gửi yêu cầu, không có luồng cấp lại.
9. **Rủi ro IDOR tiềm ẩn:** `PatientModel::childrenOf()` lọc theo `so_dien_thoai_tra_cuu` hoặc `ma_phu_huynh_nguoi_dung_id`; nếu SĐT bị dùng lại hoặc hồ sơ cũ chưa gắn chủ, có thể lộ hồ sơ giữa các tài khoản.
10. **`FeedbackModel::create()` có fallback nguy hiểm:** nếu không xác định được người dùng, tự gán về tài khoản phụ huynh đầu tiên (`ma_vai_tro_id = 5`).
11. **`submit_complaint()` tin `phone` từ POST:** không bắt buộc SĐT gửi phải trùng SĐT tài khoản đang đăng nhập.
12. **`NotificationModel::markRead()` không tự kiểm tra chủ sở hữu:** controller hiện kiểm tra bù, nhưng nếu gọi thẳng model từ nơi khác sẽ có rủi ro.
13. **Chat AI chưa có giới hạn tần suất:** có thể bị spam; lịch sử chat khóa theo `session_key = cust_<phone>`, nên nếu SĐT tái sử dụng có thể lộ lịch sử.
14. **Nhiều danh sách chưa phân trang:** lịch hẹn, hóa đơn, đánh giá, khiếu nại tải toàn bộ.
15. **Trùng lặp form:** 7 loại form xuất hiện ở 2–3 nơi, dễ lệch validation và hành vi.
16. **Trạng thái DB và trạng thái ứng dụng không đồng nhất:** DB dùng `DA_XAC_NHAN`, `DA_CHECK_IN`, `HOAN_TAT`; ứng dụng ánh xạ sang `da_dat_lich`, `chua_den`, `cho_kham`, `dang_kham`, `cho_thanh_toan`, `da_thanh_toan`... Cần một bảng ánh xạ duy nhất.

### 1.6. Các mục loại khỏi kiểm kê

| Mục | Lý do loại |
|---|---|
| `home`, `about`, `services`, `doctors`, `contact` | Trang marketing, không thuộc luồng khám |
| Form đặt lịch trên `home/index.php` | Đặt lịch khách vãng lai / trang chủ |
| `auth/index` | Chỉ redirect |
| `auth/csrf_token` | Endpoint kỹ thuật nội bộ |
| `customer/index`, `customer/dashboard` | Alias của `account` |
| `customer/appointments` | Redirect sang `home_appointments` |
| `customer/notifications` | Redirect sang `home_notifications` |
| `customer/medical_records` | Redirect; chức năng thật nằm ở tab `history` |
| `customer/booking_slots` | Trùng `slots_schedule`, không có UI gọi |
| `customer/add_vaccine` | Chết, không bảng dữ liệu, không UI |
| `customer/home_doctors` | View không được nối vào menu/luồng khám |
| `customer/medical-records.php` | View không có route |
| `home/customer_home.php` | View không có route |
| `profPayInvoice()` trong `account.php` | JS chết, không có nút gọi |
| Sổ tiêm chủng | Đã ngừng áp dụng, không có bảng |

---

## 2. THIẾT KẾ BACKEND VAI TRÒ KHÁCH HÀNG

### 2.1. Nguyên tắc thiết kế

1. **Tách lớp rõ ràng:** Controller mỏng chỉ nhận request, kiểm tra CSRF, gọi Service, trả JSON; Service xử lý nghiệp vụ; Model/Repository làm việc với SQL.
2. **Đặt tên tiếng Việt không dấu, snake_case:** `xac_thuc_dang_nhap`, `dat_lich_kham`, `lay_hoa_don_cua_toi`... đúng quy ước của `BoKiemTraDuLieu`.
3. **Một hợp đồng phản hồi duy nhất:**
   - `thanh_cong` (bool)
   - `ma_ket_qua` (string)
   - `thong_bao` (string tiếng Việt)
   - `du_lieu` (object/array)
   - `loi_theo_truong` (map field → message)
4. **Mọi hàm ghi dữ liệu phải có:** CSRF, kiểm tra đăng nhập, kiểm tra quyền sở hữu, validate, transaction khi chạm nhiều bảng, ghi log, phát thông báo và bump `sync_tick`.
5. **Không tin dữ liệu từ client:** không nhận `phone`, `user_id`, `role`, `status`, `total`, `paid_at` từ form khách; luôn suy ra từ phiên đăng nhập và dữ liệu DB.
6. **Ưu tiên khóa theo `ma_nguoi_dung_id`:** SĐT chỉ dùng để tương thích hồ sơ cũ chưa gắn chủ; không dùng SĐT làm khóa chính cho quyền sở hữu.
7. **Trạng thái là nguồn sự thật duy nhất:** mọi thao tác đổi/hủy/ghi chú phải kiểm tra trạng thái workflow và cửa sổ 60 phút.
8. **Thanh toán VietQR không tự xác nhận:** khách chỉ tạo yêu cầu/QR; trạng thái `DA_THANH_TOAN` do webhook ngân hàng hoặc thu ngân xác nhận.
9. **Không xóa cứng dữ liệu y tế:** hồ sơ đã có lịch sử khám chỉ được lưu trữ/ẩn, không xóa.
10. **Phân trang mặc định 15–20 dòng,** tối đa 50 dòng cho mọi danh sách.

### 2.2. Tổng hợp số lượng hàm đề xuất

| Nhóm chức năng | Hàm công khai | Hàm nội bộ dùng chung |
|---|---:|---:|
| A. Tài khoản & xác thực | 7 | 1 |
| B. Hồ sơ bệnh nhi | 4 | 1 |
| C. Đặt lịch & trợ lý AI | 5 | 1 |
| D. Quản lý lịch hẹn | 4 | 3 |
| E. Bệnh án & hóa đơn | 4 | 1 |
| F. Thông báo | 3 | 0 |
| G. Đánh giá & khiếu nại | 2 | 0 |
| H. Đồng bộ trạng thái | 1 | 0 |
| **Tổng** | **30** | **7** |

**Tổng số hàm backend đề xuất: 37 (30 công khai + 7 nội bộ).**

**Vì sao 30 so với 27 hiện tại:** giữ nguyên 27 chức năng, tách thêm 3 điểm đang gộp để kiểm soát tốt hơn:

- Tách `xoa_lich_su_tu_van_ai` khỏi nhóm chat AI.
- Tách `tao_ma_vietqr_thanh_toan` và `xac_nhan_thanh_toan` khỏi `pay_invoice`.
- Tách `danh_dau_thong_bao_da_doc` và `danh_dau_tat_ca_thong_bao_da_doc`.

### 2.3. Ma trận biểu mẫu → hàm backend

| Biểu mẫu | Hàm công khai phục vụ | Hàm nội bộ / tái sử dụng |
|---|---|---|
| Đăng nhập | `xac_thuc_dang_nhap` | `bat_buoc_dang_nhap_khach_hang` |
| Đăng ký phụ huynh | `tao_tai_khoan_phu_huynh` | `them_ho_so_be` (gọi nội bộ) |
| Đặt lịch khám | `lay_khung_gio_trong`, `dat_lich_kham` | `kiem_tra_khung_gio_con_trong` |
| Thêm hồ sơ bé | `them_ho_so_be` | — |
| Sửa hồ sơ bé | `cap_nhat_ho_so_be` | `kiem_tra_quyen_so_huu_be` |
| Đổi giờ lịch hẹn | `lay_khung_gio_trong`, `doi_gio_lich_hen` | `kiem_tra_quyen_so_huu_lich_hen`, `kiem_tra_cua_so_cho_phep_sua`, `kiem_tra_khung_gio_con_trong` |
| Hủy lịch hẹn | `huy_lich_hen` | `kiem_tra_quyen_so_huu_lich_hen`, `kiem_tra_cua_so_cho_phep_sua` |
| Ghi chú lịch hẹn | `cap_nhat_ghi_chu_lich_hen` | `kiem_tra_quyen_so_huu_lich_hen`, `kiem_tra_cua_so_cho_phep_sua` |
| Cập nhật hồ sơ phụ huynh | `cap_nhat_ho_so_phu_huynh` | `bat_buoc_dang_nhap_khach_hang` |
| Đổi mật khẩu | `doi_mat_khau_phu_huynh` | `bat_buoc_dang_nhap_khach_hang` |
| Đánh giá dịch vụ | `gui_danh_gia_dich_vu` | `kiem_tra_quyen_so_huu_hoa_don` (nếu gắn hóa đơn) |
| Khiếu nại | `gui_khieu_nai` | `kiem_tra_quyen_so_huu_hoa_don` (nếu gắn hóa đơn) |
| Chat với AI | `gui_tin_nhan_tu_van_ai` | — |

---

### 2.4. ĐẶC TẢ 30 HÀM CÔNG KHAI

#### A. TÀI KHOẢN & XÁC THỰC (7 hàm)

##### A.1. `xac_thuc_dang_nhap($tai_khoan, $mat_khau, $ma_csrf)`

- **Mục đích:** xác thực phụ huynh và mở phiên đăng nhập an toàn.
- **Đầu vào:** tài khoản (SĐT, email hoặc tên đăng nhập), mật khẩu, CSRF.
- **Logic:**
  1. Kiểm tra CSRF và giới hạn tần suất theo IP + tài khoản (5 lần sai/5 phút).
  2. Chuẩn hóa SĐT: bỏ khoảng trắng, dấu chấm, `+84`/`84` về `0`.
  3. Tìm `nguoi_dung` theo `ten_dang_nhap`, `so_dien_thoai` hoặc `email_lien_he`, join `vai_tro`.
  4. Xác thực Bcrypt **trước** khi kiểm tra trạng thái khóa để tránh lộ tài khoản.
  5. Nếu `trang_thai_hoat_dong = 0`, trả thông báo khóa kèm lý do.
  6. `session_regenerate_id(true)`, gán `auth_customer_id`, `auth_customer_phone`, `auth_role`, `auth_login_at`.
  7. Xóa bộ đếm sai, cập nhật lần đăng nhập cuối, ghi log.
- **Đầu ra:** hồ sơ an toàn (không có hash), mã lỗi `empty_credentials`, `wrong_credentials`, `inactive`, `rate_limited`.
- **Bảng:** `nguoi_dung`, `vai_tro`, `cau_hinh_he_thong`.

##### A.2. `tao_tai_khoan_phu_huynh($du_lieu, $ma_csrf)`

- **Mục đích:** đăng ký tài khoản phụ huynh và tạo bé đầu tiên nếu có.
- **Đầu vào:** các trường đang có trên form `full_name`, `phone`, `password`, `confirm_password`, `email`, `dob`, `gender`, `child_name`, `child_dob`, `child_gender`; backend vẫn chấp nhận tùy chọn `address`, `relation`, `secondary_phone`, `cccd` để đồng bộ hồ sơ cũ.
- **Logic:**
  1. Kiểm tra CSRF; validate họ tên 2–100 ký tự, SĐT 10 số Việt Nam, email tùy chọn, mật khẩu 6–64 ký tự và khớp xác nhận, CCCD 12 số, SĐT phụ, ngày sinh phụ huynh không vượt hôm nay, bé từ 0 đến dưới 18 tuổi.
  2. Kiểm tra SĐT chưa tồn tại; tên đăng nhập tự sinh `ph_<phone>`.
  3. Mở transaction: insert `nguoi_dung` với vai trò 5, mật khẩu Bcrypt, quyền mặc định, trạng thái hoạt động.
  4. Lưu meta mở rộng `wf_user_<id>` gồm ngày sinh, quan hệ, SĐT phụ, CCCD, địa chỉ.
  5. Liên kết hồ sơ bé và phiếu hẹn cũ cùng SĐT chưa có chủ về tài khoản mới.
  6. Nếu có thông tin bé, gọi nội bộ `them_ho_so_be` để tạo hồ sơ.
  7. Commit; gửi thông báo chào mừng; ghi log.
  8. Tạo phiên đăng nhập ngay sau khi đăng ký (tái tạo session ID) và chuyển về `account&tab=booking`, giữ đúng trải nghiệm hiện tại.
- **Đầu ra:** `user_id`, hồ sơ tóm tắt; lỗi theo từng trường.
- **Bảng:** `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham`, `cau_hinh_he_thong`, `thong_bao`.

##### A.3. `dang_xuat_phien($ma_csrf)`

- **Mục đích:** kết thúc phiên đăng nhập an toàn.
- **Logic:**
  1. Chỉ chấp nhận POST + CSRF (khuyến nghị thay cho link GET hiện tại).
  2. Xóa `auth_customer_id`, `auth_customer_phone`, `auth_role`, `ai_booking` và dữ liệu tạm.
  3. `session_destroy()` và `session_regenerate_id(true)`.
  4. Ghi log, chuyển về trang đăng nhập.
- **Đầu ra:** redirect hoặc JSON thành công.
- **Bảng:** `cau_hinh_he_thong`.

##### A.4. `gui_yeu_cau_cap_lai_mat_khau($so_dien_thoai, $ghi_chu, $ma_csrf)`

- **Mục đích:** tiếp nhận yêu cầu quên mật khẩu nhưng không tự đổi mật khẩu.
- **Logic:**
  1. Kiểm tra CSRF; chuẩn hóa SĐT; giới hạn 3 yêu cầu/ngày/SĐT.
  2. Luôn trả thông báo trung tính "Đã ghi nhận, lễ tân sẽ liên hệ" để tránh dò tài khoản.
  3. Nếu tài khoản tồn tại, tạo `thong_bao` cho `LE_TAN`/`ADMIN` kèm SĐT, thời gian và ghi chú.
  4. Không tạo mật khẩu tạm, không gửi mật khẩu qua chat/email không xác minh.
- **Đầu ra:** thông báo trung tính.
- **Bảng:** `nguoi_dung`, `thong_bao`, `cau_hinh_he_thong`.

##### A.5. `lay_tong_quan_khach_hang($ma_nguoi_dung)`

- **Mục đích:** trả dữ liệu tổng hợp cho cổng tài khoản 7 tab.
- **Logic:**
  1. Kiểm tra đăng nhập; lấy hồ sơ `nguoi_dung` + meta.
  2. Đếm và lấy: số bé, lịch hẹn sắp tới, lịch hẹn hôm nay, hóa đơn chờ, thông báo chưa đọc, lịch tái khám.
  3. Lấy lượt khám gần nhất, tổng đã thanh toán, trạng thái khóa đặt lịch.
  4. Trả DTO gọn; không trả ghi chú nội bộ, giá vốn, thông tin nhân sự nội bộ.
- **Đầu ra:** object tổng quan.
- **Bảng:** `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham`, `hoa_don_vien_phi`, `thong_bao`, `benh_an_dien_tu_emr`.

##### A.6. `cap_nhat_ho_so_phu_huynh($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** cập nhật thông tin liên hệ và nhân khẩu của phụ huynh.
- **Logic:**
  1. Kiểm tra CSRF; validate họ tên, email, địa chỉ ≤ 255, giới tính, ngày sinh, quan hệ trong danh sách cho phép, SĐT phụ, CCCD.
  2. Transaction cập nhật `nguoi_dung` và meta `wf_user_<id>`.
  3. Đồng bộ 7 trường liên hệ xuống tất cả `ho_so_benh_nhi` của phụ huynh: người giám hộ, SĐT, quan hệ, SĐT phụ, email, địa chỉ, CCCD.
  4. Không cho sửa cân nặng, chiều cao, nhóm máu, bệnh nền, ghi chú y tế.
  5. Không cho đổi SĐT chính nếu chưa xác minh; ghi log thay đổi.
- **Đầu ra:** hồ sơ mới.
- **Bảng:** `nguoi_dung`, `ho_so_benh_nhi`, `cau_hinh_he_thong`.

##### A.7. `doi_mat_khau_phu_huynh($ma_nguoi_dung, $mat_khau_cu, $mat_khau_moi, $xac_nhan, $ma_csrf)`

- **Mục đích:** đổi mật khẩu khi đã đăng nhập.
- **Logic:**
  1. Kiểm tra CSRF; giới hạn 5 lần/giờ.
  2. Xác thực mật khẩu cũ bằng Bcrypt.
  3. Validate mật khẩu mới 6–64 ký tự, không trùng mật khẩu cũ, khớp xác nhận.
  4. Cập nhật hash; thu hồi các phiên khác nếu có bảng phiên, hoặc rotate phiên hiện tại.
  5. Gửi thông báo bảo mật; ghi log.
- **Đầu ra:** thành công; lỗi `SAI_MAT_KHAU_CU`, `MAT_KHAU_MOI_TRUNG_CU`.
- **Bảng:** `nguoi_dung`, `thong_bao`, `cau_hinh_he_thong`.

#### B. HỒ SƠ BỆNH NHI (4 hàm)

##### B.1. `lay_danh_sach_be($ma_nguoi_dung, $tu_khoa = '')`

- **Mục đích:** lấy danh sách bé thuộc phụ huynh.
- **Logic:**
  1. Kiểm tra đăng nhập; lấy SĐT từ tài khoản.
  2. Query theo `ma_phu_huynh_nguoi_dung_id` (ưu tiên) hoặc `so_dien_thoai_tra_cuu` (chỉ hồ sơ legacy chưa có chủ).
  3. Dedupe theo ID; bỏ hồ sơ đã lưu trữ; tính tuổi; lấy lần khám cuối, lịch mở, hóa đơn chờ.
  4. Tìm không dấu theo tên; sắp xếp theo tên hoặc lần khám gần nhất.
- **Đầu ra:** danh sách DTO bé.
- **Bảng:** `ho_so_benh_nhi`, `benh_an_dien_tu_emr`, `phieu_hen_kham`.

##### B.2. `them_ho_so_be($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** thêm hồ sơ bệnh nhi mới.
- **Logic:**
  1. Kiểm tra CSRF; validate họ tên bé, ngày sinh (0–18 tuổi), giới tính, số định danh nếu có, ghi chú sức khỏe ≤ 500 ký tự.
  2. Kiểm tra trùng tên + ngày sinh trong cùng gia đình; cảnh báo nếu trùng ngoài gia đình.
  3. Sinh mã `PID-<năm>-<số>` duy nhất.
  4. Insert với snapshot người giám hộ và `parent_user_id`.
  5. Ghi log; bump `sync_tick`.
- **Đầu ra:** hồ sơ bé mới.
- **Bảng:** `ho_so_benh_nhi`, `cau_hinh_he_thong`.

##### B.3. `cap_nhat_ho_so_be($ma_nguoi_dung, $ma_be, $du_lieu, $ma_csrf)`

- **Mục đích:** sửa thông tin hành chính của bé.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu bé.
  2. Whitelist trường được sửa: họ tên, ngày sinh, giới tính, số định danh, ghi chú sức khỏe.
  3. Chặn phụ huynh sửa cân nặng, chiều cao, nhóm máu, bệnh nền, sinh hiệu.
  4. Kiểm tra trùng tên + ngày sinh; cập nhật; ghi log; bump `sync_tick`.
- **Đầu ra:** hồ sơ bé mới.
- **Bảng:** `ho_so_benh_nhi`, `cau_hinh_he_thong`.

##### B.4. `xoa_ho_so_be($ma_nguoi_dung, $ma_be, $ly_do, $ma_csrf)`

- **Mục đích:** xóa hoặc lưu trữ hồ sơ bé.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu.
  2. Chặn nếu bé có lịch mở (`da_dat_lich`, `chua_den`, `cho_kham`, `dang_kham`) hoặc hóa đơn chưa thanh toán.
  3. Nếu bé đã có lịch sử khám/bệnh án: chỉ lưu trữ (mềm), giữ nguyên EMR và hóa đơn.
  4. Nếu chưa có giao dịch: xóa cứng theo quy định hiện tại.
  5. Ghi log; bump `sync_tick`.
- **Đầu ra:** thành công; lỗi `BE_CON_LICH_HEN_MO`, `DA_CO_LICH_SU_KHAM`.
- **Bảng:** `ho_so_benh_nhi`, `phieu_hen_kham`, `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `cau_hinh_he_thong`.

#### C. ĐẶT LỊCH & TRỢ LÝ AI (5 hàm)

##### C.1. `lay_khung_gio_trong($ngay, $chuyen_khoa, $danh_sach_bac_si, $hinh_thuc, $ma_lich_hen_loai_tru = 0)`

- **Mục đích:** trả về các ca và khung giờ còn trống cho form đặt lịch/đổi giờ.
- **Logic:**
  1. Validate ngày không nhỏ hơn hôm nay; đọc cấu hình 3 ca từ `cau_hinh_ca_kham` hoặc `cau_hinh_he_thong`.
  2. Nếu là hôm nay: khóa ca đã kết thúc và ca đang diễn ra.
  3. Resolve bác sĩ theo chuyên khoa/id/tên; loại bác sĩ nghỉ.
  4. Tải các lịch đang hoạt động trong ngày (trừ `DA_HUY`).
  5. Sinh khung giờ theo `slot_minutes`; đánh dấu `available`, `disabled`, `reason`; kiểm tra `max_per_slot`.
  6. Với lịch nhiều bác sĩ nối tiếp: tính chuỗi khung giờ liên tiếp còn trống và gợi ý giờ bắt đầu phù hợp.
  7. Loại trừ lịch hiện tại và cả nhóm khi đang đổi giờ.
- **Đầu ra:** `shifts`, `slots`, `slot_minutes`, `all_shifts_locked`, giờ máy chủ.
- **Bảng:** `cau_hinh_ca_kham`, `cau_hinh_he_thong`, `phieu_hen_kham`, `ho_so_bac_si`, `nguoi_dung`, `chuyen_khoa`, `ca_truc_tuan_mau`.

##### C.2. `dat_lich_kham($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** tạo lịch hẹn đơn hoặc nhóm nhiều bác sĩ.
- **Đầu vào:** `child_id`, `specialty`, `doctor_ids`, `appointment_type`, `booking_date`, `slot_time`, `reason`, `notes`, `ma_luot_kham_truoc`, `confirm_replace`.
- **Logic:**
  1. Kiểm tra CSRF; guard đăng nhập; kiểm tra tài khoản có bị khóa đặt lịch online.
  2. Validate bé thuộc phụ huynh; nếu chưa có bé nào thì cho phép placeholder, nếu đã có bé thì bắt buộc chọn.
  3. Xác định hình thức: `KHAM_THUONG` (bỏ chọn bác sĩ), `DICH_DANH_BAC_SI` (bắt buộc bác sĩ), `TAI_KHAM` (chỉ khi có lịch sử khám hoặc lịch tái khám).
  4. Validate ngày/giờ, lý do, ghi chú.
  5. Nếu bé đã có lịch mở và tài khoản đã có lịch sử khám: trả `TRUNG_LICH_BE` kèm lịch cũ; nếu `confirm_replace` thì gọi `doi_gio_lich_hen` thay vì tạo mới.
  6. Mở transaction; gọi `kiem_tra_khung_gio_con_trong`; khóa dòng/khung giờ; kiểm tra lại sức chứa và bác sĩ nghỉ.
  7. Insert `phieu_hen_kham` trạng thái `DA_XAC_NHAN`; nếu nhiều bác sĩ, sinh mã nhóm và từng chân lịch.
  8. Gửi thông báo cho phụ huynh và lễ tân; bump `sync_tick`; commit.
- **Đầu ra:** mã lịch, ngày, khung giờ, bác sĩ, phòng, hướng dẫn.
- **Bảng:** `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `buong_kham`, `thong_bao`, `cau_hinh_he_thong`.

##### C.3. `dat_lich_kham_bang_ai($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** hoàn tất đặt lịch từ phiên hội thoại AI đã được xác nhận.
- **Logic:**
  1. Kiểm tra CSRF; chỉ nhận dữ liệu có cấu trúc đã được người dùng xác nhận.
  2. Đối chiếu bác sĩ/chuyên khoa với DB; từ chối nếu AI bịa ID hoặc tên không tồn tại.
  3. Hiển thị tóm tắt (bé, bác sĩ, ngày, giờ, lý do) và yêu cầu gõ "xác nhận".
  4. Gọi `dat_lich_kham` với kênh `TRO_LY_AI`; giới hạn 1 lịch/lần phiên AI.
  5. Ghi log và lưu lịch sử hội thoại.
- **Đầu ra:** giống `dat_lich_kham`.
- **Bảng:** `phieu_hen_kham`, `cau_hinh_he_thong`, `lich_su_chat_ai`.

##### C.4. `gui_tin_nhan_tu_van_ai($ma_nguoi_dung, $noi_dung, $ma_csrf)`

- **Mục đích:** trả lời tư vấn và hỗ trợ điều hướng đặt lịch.
- **Logic:**
  1. Kiểm tra CSRF; giới hạn 20 tin/10 phút; độ dài 1–1000; loại bỏ HTML.
  2. Phân loại ý định: chào hỏi, thông tin phòng khám, triệu chứng, đặt lịch, cấp cứu, khiếu nại.
  3. Nếu có dấu hiệu cấp cứu (co giật, khó thở, sốt cao ở trẻ nhỏ): trả hướng dẫn đi khám ngay, không chẩn đoán.
  4. Gọi nhà cung cấp AI với system prompt giới hạn trong thông tin phòng khám; không gửi PII không cần thiết; có timeout và fallback.
  5. Lưu tin nhắn người dùng + trả lời vào `lich_su_chat_ai` với khóa `cust_<user_id>` (khuyến nghị thay vì SĐT).
  6. Trả về `reply` và `actions` gợi ý (đặt lịch, xem lịch sử, gọi hotline).
- **Đầu ra:** phản hồi + hành động gợi ý.
- **Bảng:** `lich_su_chat_ai`, `cau_hinh_he_thong`.

##### C.5. `xoa_lich_su_tu_van_ai($ma_nguoi_dung, $ma_csrf)`

- **Mục đích:** xóa lịch sử chat của chính người dùng.
- **Logic:** kiểm tra CSRF; xóa theo `session_key` của người dùng hiện tại; đặt lại trạng thái đặt lịch AI; ghi log.
- **Đầu ra:** thành công.
- **Bảng:** `lich_su_chat_ai`, session.

#### D. QUẢN LÝ LỊCH HẸN (4 hàm)

##### D.1. `lay_lich_hen_cua_toi($ma_nguoi_dung, $bo_loc = 'upcoming', $ma_lich_hen = null)`

- **Mục đích:** xem danh sách hoặc chi tiết lịch hẹn.
- **Logic:**
  1. Guard đăng nhập; nếu có `ma_lich_hen` thì kiểm tra quyền sở hữu và trả chi tiết.
  2. Nếu không, lọc theo `upcoming`, `history`, `cancelled`, `all`; join bác sĩ, phòng, chuyên khoa, bé, hóa đơn, hàng đợi.
  3. Tính `workflow_status`, `status_text`, `can_customer_modify`, `modify_lock_reason`.
  4. Phân trang 10–20 dòng; sắp xếp theo ngày giờ.
- **Đầu ra:** danh sách hoặc chi tiết lịch hẹn.
- **Bảng:** `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `nguoi_dung`, `chuyen_khoa`, `buong_kham`, `hoa_don_vien_phi`, `hang_doi_kham_benh`.

##### D.2. `doi_gio_lich_hen($ma_nguoi_dung, $ma_lich_hen, $ngay_moi, $gio_moi, $ghi_chu, $ma_csrf)`

- **Mục đích:** đổi ngày/giờ của lịch hẹn đang mở.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu; trạng thái chỉ cho phép `da_dat_lich` hoặc `chua_den`.
  2. Kiểm tra còn ít nhất 60 phút trước giờ hẹn; giới hạn số lần đổi (khuyến nghị tối đa 3).
  3. Validate ngày/giờ mới; giữ nguyên bác sĩ/chuyên khoa; kiểm tra khung giờ trống (loại trừ chính lịch và cả nhóm).
  4. Transaction: cập nhật ngày/giờ, tăng `so_lan_doi_lich`, gộp ghi chú, cập nhật EMR nếu chưa hoàn tất.
  5. Ghi log trước/sau; gửi thông báo; bump `sync_tick`.
  6. Nếu là lịch nhóm, cập nhật đồng bộ tất cả chân lịch.
- **Đầu ra:** lịch hẹn mới.
- **Bảng:** `phieu_hen_kham`, `benh_an_dien_tu_emr`, `thong_bao`, `cau_hinh_he_thong`.

##### D.3. `huy_lich_hen($ma_nguoi_dung, $ma_lich_hen, $ly_do, $ma_csrf)`

- **Mục đích:** hủy lịch hẹn đang mở.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu; trạng thái `da_dat_lich` hoặc `chua_den`.
  2. Kiểm tra còn ít nhất 60 phút; lý do 5–255 ký tự.
  3. Transaction: đặt `DA_HUY`, lưu `ly_do_huy`, `thoi_diem_huy`; nếu là nhóm thì hủy tất cả chân lịch.
  4. Giải phóng khung giờ; gửi thông báo cho lễ tân/bác sĩ; ghi log; bump `sync_tick`.
  5. Không xóa cứng phiếu hẹn để giữ đối soát.
- **Đầu ra:** thành công.
- **Bảng:** `phieu_hen_kham`, `thong_bao`, `cau_hinh_he_thong`.

##### D.4. `cap_nhat_ghi_chu_lich_hen($ma_nguoi_dung, $ma_lich_hen, $ghi_chu, $ma_csrf)`

- **Mục đích:** bổ sung ghi chú gửi bác sĩ/lễ tân trước giờ khám.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu; trạng thái đang mở; còn ít nhất 60 phút.
  2. Ghi chú 1–500 ký tự; gộp thông minh với ghi chú cũ để tránh lặp.
  3. Cập nhật `ghi_chu_khach_hang`, `co_khach_vua_cap_nhat`, `thoi_diem_cap_nhat`.
  4. Đồng bộ cho cả nhóm nhiều bác sĩ; cập nhật EMR nếu chưa hoàn tất.
  5. Gửi thông báo nội bộ cho `LE_TAN`; ghi log; bump `sync_tick`.
- **Đầu ra:** nội dung ghi chú mới.
- **Bảng:** `phieu_hen_kham`, `benh_an_dien_tu_emr`, `thong_bao`, `cau_hinh_he_thong`.

#### E. BỆNH ÁN & HÓA ĐƠN (4 hàm)

##### E.1. `lay_lich_su_kham_benh($ma_nguoi_dung, $ma_be = 0, $ma_benh_an = '')`

- **Mục đích:** xem lịch sử khám, chi tiết bệnh án và đơn thuốc.
- **Logic:**
  1. Guard đăng nhập; nếu có `ma_benh_an` thì kiểm tra quyền sở hữu qua bé/EMR.
  2. Chỉ trả bệnh án đã hoàn tất (`la_du_thao_nhap = 0`).
  3. Trả các trường công khai: chẩn đoán, sinh hiệu, dịch vụ/CLS, đơn thuốc, lời dặn, ngày tái khám.
  4. Không trả ghi chú nội bộ, giá vốn, thông tin nhân sự.
  5. Danh sách có phân trang; ghi log lượt xem.
- **Đầu ra:** danh sách hoặc chi tiết bệnh án.
- **Bảng:** `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `ho_so_bac_si`, `nguoi_dung`, `chuyen_khoa`, `buong_kham`, `phieu_hen_kham`, `chi_dinh_dich_vu`, `danh_muc_dich_vu`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`.

##### E.2. `lay_hoa_don_cua_toi($ma_nguoi_dung, $trang_thai = 'all', $ma_hoa_don = '')`

- **Mục đích:** xem danh sách hoặc chi tiết hóa đơn.
- **Logic:**
  1. Guard đăng nhập; nếu có `ma_hoa_don` thì kiểm tra quyền sở hữu qua EMR → bé → phụ huynh.
  2. Lọc theo trạng thái: chờ thanh toán, đã thanh toán, đã hủy, chờ hoàn tiền, đã hoàn tiền.
  3. Trả tổng tiền, chi tiết dịch vụ/thuốc, hình thức thanh toán, trạng thái hoàn tiền.
  4. Phân trang; không trả thông tin thu ngân nội bộ.
- **Đầu ra:** danh sách hoặc chi tiết hóa đơn.
- **Bảng:** `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi`.

##### E.3. `tao_ma_vietqr_thanh_toan($ma_nguoi_dung, $ma_hoa_don)`

- **Mục đích:** sinh mã VietQR cho hóa đơn đang chờ.
- **Logic:**
  1. Guard đăng nhập; kiểm tra quyền sở hữu; trạng thái `CHO_THANH_TOAN`; tổng tiền > 0.
  2. Lấy cấu hình ngân hàng (BIN, số tài khoản, tên chủ tài khoản, template) từ `cau_hinh_he_thong`.
  3. Tạo chuỗi VietQR với số tiền và nội dung chuyển khoản là mã hóa đơn.
  4. Trả URL/chuỗi QR, thời gian hết hạn, hướng dẫn.
  5. Không cập nhật trạng thái hóa đơn; ghi log yêu cầu.
- **Đầu ra:** dữ liệu QR.
- **Bảng:** `hoa_don_vien_phi`, `cau_hinh_he_thong`.

##### E.4. `xac_nhan_thanh_toan($ma_nguoi_dung, $ma_hoa_don, $phuong_thuc, $ma_giao_dich, $ma_csrf)`

- **Mục đích:** ghi nhận thanh toán đúng cách, không tự xác nhận khi chưa có tiền.
- **Logic:**
  1. Kiểm tra CSRF; guard quyền sở hữu; hóa đơn đang `CHO_THANH_TOAN`.
  2. Kiểm tra idempotency theo `ma_giao_dich` để tránh ghi nhận trùng.
  3. Với `vietqr`: **không** đánh dấu đã thanh toán ngay; tạo bản ghi chờ xác nhận, đối chiếu webhook ngân hàng hoặc thu ngân.
  4. Với tiền mặt/thẻ tại quầy: khách chỉ chọn hình thức; trạng thái vẫn chờ đến khi thu ngân xác nhận.
  5. Khi có xác nhận: cập nhật `DA_THANH_TOAN`, hình thức, thời điểm, mã thu ngân; kích hoạt cấp phát thuốc; tạo lịch tái khám nếu có; gửi thông báo; bump `sync_tick`; ghi log.
- **Đầu ra:** trạng thái `pending` hoặc `paid` + biên nhận.
- **Bảng:** `hoa_don_vien_phi`, `thong_bao`, `cau_hinh_he_thong`; khuyến nghị bổ sung bảng `giao_dich_thanh_toan`.

#### F. THÔNG BÁO (3 hàm)

##### F.1. `lay_thong_bao_cua_toi($ma_nguoi_dung, $chi_chua_doc = false, $trang = 1)`

- **Mục đích:** lấy thông báo dành cho phụ huynh.
- **Logic:**
  1. Guard đăng nhập; query theo `ma_tai_khoan_nhan` hoặc SĐT.
  2. Chỉ lấy `vai_tro_nhan IN ('PHU_HUYNH', 'ALL', 'CUSTOMER')` hoặc NULL; ẩn thông báo nội bộ.
  3. Lọc chưa đọc nếu cần; sắp xếp mới nhất; phân trang 20.
  4. Trả kèm số chưa đọc và phân loại/hành động gợi ý.
- **Đầu ra:** danh sách + số chưa đọc.
- **Bảng:** `thong_bao`.

##### F.2. `danh_dau_thong_bao_da_doc($ma_nguoi_dung, $ma_thong_bao)`

- **Mục đích:** đánh dấu một thông báo đã đọc.
- **Logic:** guard; tìm thông báo; xác minh thuộc người dùng hiện tại và đúng vai trò khách; cập nhật `da_doc = 1`; trả số chưa đọc; 404 nếu không thuộc.
- **Đầu ra:** thành công + số chưa đọc.
- **Bảng:** `thong_bao`.

##### F.3. `danh_dau_tat_ca_thong_bao_da_doc($ma_nguoi_dung)`

- **Mục đích:** đánh dấu tất cả thông báo của chính mình đã đọc.
- **Logic:** guard; bulk update theo user/SĐT và vai trò khách; không chạm thông báo nội bộ; trả số chưa đọc = 0.
- **Đầu ra:** thành công.
- **Bảng:** `thong_bao`.

#### G. ĐÁNH GIÁ & KHIẾU NẠI (2 hàm)

##### G.1. `gui_danh_gia_dich_vu($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** gửi đánh giá sao công khai sau khám.
- **Logic:**
  1. Guard; CSRF; validate `rating` 1–5, `comment` 10–1000 ký tự.
  2. Nếu có bác sĩ/bệnh án, kiểm tra thuộc quyền của phụ huynh.
  3. Giới hạn 1 đánh giá/bệnh án (hoặc cho sửa trong 7 ngày).
  4. Insert `DANH_GIA_SAO_CONG_KHAI`, trạng thái `CHO_DUYET`; gửi thông báo admin; ghi log.
- **Đầu ra:** mã đánh giá + trạng thái.
- **Bảng:** `danh_gia_va_phan_hoi`, `benh_an_dien_tu_emr`, `ho_so_bac_si`, `thong_bao`.

##### G.2. `gui_khieu_nai($ma_nguoi_dung, $du_lieu, $ma_csrf)`

- **Mục đích:** gửi khiếu nại bảo mật/dịch vụ.
- **Logic:**
  1. Guard; CSRF; dùng SĐT từ phiên, **không** nhận SĐT từ POST.
  2. Validate chủ đề trong danh sách cho phép, nội dung 10–2000 ký tự.
  3. Nếu có `invoice_ref`, kiểm tra hóa đơn thuộc phụ huynh.
  4. Insert `KHIEU_NAI_BAO_MAT`, trạng thái `CHO_DUYET` hoặc `DANG_XU_LY`; sinh mã phiếu.
  5. Gửi thông báo cho `ADMIN`; ghi log.
- **Đầu ra:** mã phiếu khiếu nại.
- **Bảng:** `danh_gia_va_phan_hoi`, `hoa_don_vien_phi`, `thong_bao`.

#### H. ĐỒNG BỘ TRẠNG THÁI (1 hàm)

##### H.1. `lay_trang_thai_dong_bo($ma_nguoi_dung, $moc_dong_bo)`

- **Mục đích:** polling nhẹ để cập nhật trạng thái lịch hẹn/bé/hồ sơ.
- **Logic:**
  1. Guard đăng nhập; gọi quét no-show trước khi trả trạng thái.
  2. Đọc `wf_sync_state`; nếu `tick` không đổi thì trả `changed = false`.
  3. Nếu đổi, trả lịch hẹn, bé, hồ sơ phụ huynh và số thông báo chưa đọc.
  4. Không trả toàn bộ danh sách nếu không có thay đổi.
- **Đầu ra:** `tick`, `changed`, dữ liệu liên quan.
- **Bảng:** `cau_hinh_he_thong`, `phieu_hen_kham`, `ho_so_benh_nhi`, `thong_bao`.

---

### 2.5. BẢY HÀM NỘI BỘ DÙNG CHUNG

| STT | Hàm | Mục đích | Logic chính |
|---:|---|---|---|
| 1 | `bat_buoc_dang_nhap_khach_hang()` | Chặn truy cập trái phép | Kiểm tra session `auth_customer_id`, vai trò `customer`, tài khoản còn hoạt động; nếu sai trả 401/redirect |
| 2 | `kiem_tra_quyen_so_huu_be($ma_nguoi_dung, $ma_be)` | Chống IDOR hồ sơ bé | Tìm bé theo `ma_phu_huynh_nguoi_dung_id`; chỉ fallback SĐT cho hồ sơ legacy chưa có chủ; trả 404 nếu không thuộc |
| 3 | `kiem_tra_quyen_so_huu_lich_hen($ma_nguoi_dung, $ma_lich_hen)` | Chống IDOR lịch hẹn | Join `phieu_hen_kham` với bé/người dùng; so khớp `ma_tai_khoan_phu_huynh` hoặc SĐT; trả 404 nếu không thuộc |
| 4 | `kiem_tra_quyen_so_huu_hoa_don($ma_nguoi_dung, $ma_hoa_don)` | Chống IDOR hóa đơn | Join `hoa_don_vien_phi` → `benh_an_dien_tu_emr` → `ho_so_benh_nhi`; so khớp phụ huynh; trả 404 nếu không thuộc |
| 5 | `kiem_tra_cua_so_cho_phep_sua($workflow_status, $ngay, $gio, $phut = 60)` | Khóa thao tác cận giờ | Chỉ cho `da_dat_lich`/`chua_den`; tính số phút còn lại; chặn nếu < 60 phút |
| 6 | `kiem_tra_khung_gio_con_trong($ngay, $gio, $bac_si, $loai_tru)` | Chống trùng khung giờ | Ca không bị khóa, bác sĩ không nghỉ, số lịch < `max_per_slot`, chuỗi nhiều bác sĩ còn trống |
| 7 | `ghi_nhat_ky_thao_tac($ma_nguoi_dung, $hanh_dong, $doi_tuong, $truoc, $sau)` | Truy vết | Ghi thời gian, IP, user agent, hành động, đối tượng, giá trị trước/sau vào `cau_hinh_he_thong` hoặc bảng nhật ký riêng |

---

### 2.6. QUY TẮC TRẠNG THÁI

#### Lịch hẹn

| Trạng thái DB / hàng đợi | Trạng thái ứng dụng | Khách được sửa? |
|---|---|---|
| `CHO_XAC_NHAN` hoặc `DA_XAC_NHAN` + ngày tương lai | `da_dat_lich` | Có, nếu còn ≥ 60 phút |
| `CHO_XAC_NHAN` hoặc `DA_XAC_NHAN` + hôm nay, chưa đến | `chua_den` | Có, nếu còn ≥ 60 phút |
| Hàng đợi `waiting` + đã đo sinh hiệu | `cho_kham` | Không |
| `DANG_KHAM` | `dang_kham` | Không |
| `HOAN_TAT` + hóa đơn chưa trả | `cho_thanh_toan` | Không |
| `HOAN_TAT` + hóa đơn đã trả | `da_thanh_toan` | Không |
| `DA_HUY` | `da_huy` | Không |
| Hàng đợi `cancelled` | `da_huy_luot` | Không |
| Quá giờ + quá grace | `khach_vang_mat` | Không |

#### Hóa đơn

| Trạng thái DB | Trạng thái ứng dụng |
|---|---|
| `CHO_THANH_TOAN` | `pending` |
| `DA_THANH_TOAN` | `paid` |
| `CHO_DUYET_HUY` | `cancel_pending` |
| `DA_HUY` | `cancelled` |
| `CHO_DUYET_HOAN` | `refund_pending` |
| `DA_HOAN_TIEN` | `refunded` |

#### Nguyên tắc chuyển trạng thái

- Khách chỉ được đổi/hủy/ghi chú khi trạng thái là `da_dat_lich` hoặc `chua_den` và còn ≥ 60 phút.
- Không được nhảy trạng thái trực tiếp từ `da_dat_lich` sang `da_thanh_toan`; phải qua khám và hóa đơn.
- Hủy lịch nhóm phải hủy toàn bộ chân lịch trong cùng `ma_nhom_dat_lich`.
- Thanh toán chỉ chuyển `paid` khi có xác nhận của ngân hàng hoặc thu ngân.
- Mọi chuyển trạng thái phải ghi log và bump `sync_tick`.

---

### 2.7. MA TRẬN KIỂM SOÁT

| Nhóm hàm | Đăng nhập | CSRF | Quyền sở hữu | Kiểm tra trạng thái | Cửa sổ 60 phút | Transaction | Ghi log |
|---|---|---|---|---|---|---|---|
| Đăng nhập / đăng ký / quên mật khẩu | Không | Có | Không | Không | Không | Có (đăng ký) | Có |
| Hồ sơ phụ huynh | Có | Có | Theo tài khoản | Không | Không | Có | Có |
| Hồ sơ bé | Có | Có | Có | Có (khi xóa) | Không | Có | Có |
| Đặt lịch | Có | Có | Có | Có | Không | Có | Có |
| Đổi giờ / hủy / ghi chú | Có | Có | Có | Có | Có | Có | Có |
| Bệnh án | Có | Không (chỉ đọc) | Có | Có | Không | Không | Có |
| Hóa đơn / thanh toán | Có | Có (ghi) | Có | Có | Không | Có | Có |
| Thông báo | Có | Có (ghi) | Có | Không | Không | Không | Có |
| Đánh giá / khiếu nại | Có | Có | Có | Không | Không | Không | Có |
| Đồng bộ | Có | Không (chỉ đọc) | Có | Không | Không | Không | Không |

---

### 2.8. ÁNH XẠ BẢNG DỮ LIỆU

| Nhóm chức năng | Bảng chính |
|---|---|
| Tài khoản & xác thực | `nguoi_dung`, `vai_tro`, `cau_hinh_he_thong`, `thong_bao` |
| Hồ sơ bé | `ho_so_benh_nhi`, `cau_hinh_he_thong` |
| Đặt lịch | `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `buong_kham`, `chuyen_khoa`, `cau_hinh_ca_kham`, `ca_truc_tuan_mau` |
| Lịch hẹn | `phieu_hen_kham`, `hang_doi_kham_benh`, `hoa_don_vien_phi`, `thong_bao` |
| Bệnh án | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `danh_muc_dich_vu`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc` |
| Hóa đơn | `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi` |
| Thông báo | `thong_bao` |
| Đánh giá / khiếu nại | `danh_gia_va_phan_hoi`, `thong_bao` |
| AI | `lich_su_chat_ai`, `cau_hinh_he_thong` |
| Đồng bộ | `cau_hinh_he_thong` |

---

### 2.9. LUỒNG NGHIỆP VỤ CHÍNH

#### Luồng đăng nhập

1. Khách nhập SĐT/email + mật khẩu.
2. Hệ thống kiểm tra CSRF, rate limit, chuẩn hóa SĐT.
3. Tìm tài khoản, xác thực Bcrypt, kiểm tra trạng thái.
4. Tạo phiên mới, gán quyền khách, chuyển về cổng tài khoản.
5. Nếu sai quá 5 lần, khóa tạm 5 phút.

#### Luồng đặt lịch

1. Khách chọn bé, chuyên khoa, bác sĩ, hình thức khám.
2. Hệ thống tải khung giờ trống theo ca, bác sĩ, sức chứa.
3. Khách chọn ngày/giờ, nhập lý do/ghi chú.
4. Hệ thống kiểm tra quy tắc một lịch mở, quyền sở hữu bé, trùng khung giờ.
5. Nếu hợp lệ, tạo phiếu hẹn trong transaction, gửi thông báo, bump sync.
6. Nếu trùng lịch cũ, hệ thống gợi ý đổi lịch thay vì tạo mới.

#### Luồng đổi/hủy lịch

1. Khách mở chi tiết lịch hẹn.
2. Hệ thống kiểm tra trạng thái `da_dat_lich`/`chua_den` và còn ≥ 60 phút.
3. Khách chọn giờ mới hoặc nhập lý do hủy.
4. Hệ thống kiểm tra khung giờ mới, cập nhật transaction, gửi thông báo, ghi log.
5. Nếu là lịch nhóm, cập nhật/hủy toàn bộ chân lịch.

#### Luồng thanh toán

1. Khách xem hóa đơn chờ thanh toán.
2. Hệ thống sinh VietQR với nội dung là mã hóa đơn.
3. Khách chuyển khoản hoặc chọn thanh toán tại quầy.
4. Hệ thống ghi nhận "chờ xác nhận", không tự đánh dấu đã trả.
5. Webhook ngân hàng hoặc thu ngân xác nhận.
6. Hóa đơn chuyển `DA_THANH_TOAN`, kích hoạt cấp phát thuốc, gửi thông báo.

#### Luồng đánh giá/khiếu nại

1. Khách chọn bác sĩ/hóa đơn liên quan (nếu có).
2. Nhập số sao/nội dung hoặc chủ đề/nội dung khiếu nại.
3. Hệ thống kiểm tra quyền sở hữu, giới hạn nội dung, chống trùng.
4. Lưu bản ghi `CHO_DUYET`/`DANG_XU_LY`, gửi thông báo admin.
5. Khách xem lại trạng thái trong tab đánh giá.

---

### 2.10. KIỂM THỬ BẮT BUỘC

| STT | Tình huống | Kỳ vọng |
|---:|---|---|
| 1 | Đăng nhập sai 5 lần | Khóa tạm 5 phút, thông báo rõ |
| 2 | Đăng ký trùng SĐT | Từ chối, gợi ý đăng nhập |
| 3 | Thêm bé trùng tên + ngày sinh trong nhà | Từ chối, báo trùng hồ sơ |
| 4 | Đặt lịch vào khung đã kín | Từ chối, gợi ý giờ khác |
| 5 | Đặt lịch khi bé đã có lịch mở | Trả conflict + gợi ý đổi lịch |
| 6 | Đổi giờ còn dưới 60 phút | Từ chối, hướng dẫn gọi hotline |
| 7 | Hủy lịch nhóm | Hủy toàn bộ chân lịch |
| 8 | Thanh toán VietQR khi chưa có tiền | Không chuyển `paid`; chỉ ghi nhận chờ xác nhận |
| 9 | Truy cập hồ sơ bé của người khác | 404, không lộ dữ liệu |
| 10 | Truy cập hóa đơn của người khác | 404, không lộ dữ liệu |
| 11 | Đánh dấu thông báo của người khác | 404 |
| 12 | Gửi khiếu nại với SĐT khác | Dùng SĐT phiên, bỏ qua SĐT POST |
| 13 | Xóa bé đã có lịch sử khám | Chỉ lưu trữ, không xóa cứng |
| 14 | Spam chat AI | Giới hạn tần suất, trả thông báo |
| 15 | Đổi mật khẩu sai mật khẩu cũ | Từ chối, không đổi |

---

## 3. KẾT LUẬN

### 3.1. Con số cuối cùng

- **Hiện tại:** 27 chức năng (25 nghiệp vụ + 2 hỗ trợ) và 13 biểu mẫu nhập liệu duy nhất, xuất hiện 21 lần trên giao diện.
- **Backend đề xuất:** 30 hàm công khai + 7 hàm nội bộ = **37 hàm**, chia thành 8 nhóm.
- **Chênh lệch 27 → 30:** tách 3 điểm đang gộp (xóa lịch sử AI, QR/thanh toán, đánh dấu đọc một/tất cả) để kiểm soát quyền và trạng thái rõ hơn.

### 3.2. Ưu tiên sửa

1. **Thanh toán:** bỏ cơ chế khách tự xác nhận `DA_THANH_TOAN`; thêm bước webhook/thu ngân.
2. **Quyền sở hữu:** chuyển toàn bộ kiểm tra sang `ma_nguoi_dung_id`; chỉ fallback SĐT cho hồ sơ legacy.
3. **Dọn endpoint chết/trùng:** `add_vaccine`, `booking_slots`, `home_doctors`, `medical-records.php`, `profPayInvoice()`.
4. **Sửa redirect bệnh án:** `medical_records` phải về `account&tab=history`.
5. **Hợp nhất form:** dùng chung component cho đặt lịch, thêm/sửa bé, đổi giờ, hủy, ghi chú, đánh giá.
6. **Bổ sung phân trang** cho lịch hẹn, hóa đơn, thông báo, đánh giá, khiếu nại.
7. **Siết AI:** rate limit, emergency guard, khóa lịch sử theo user ID thay vì SĐT.
8. **Chuẩn hóa trạng thái:** một bảng ánh xạ DB ↔ ứng dụng duy nhất, dùng chung cho mọi màn hình.
9. **Ghi log:** bổ sung nhật ký thao tác khách hàng để đối soát khiếu nại.
10. **Quên mật khẩu:** chuyển từ hướng dẫn tĩnh thành form gửi yêu cầu có trạng thái xử lý.

### 3.3. Kết quả bàn giao

Báo cáo này cung cấp:

- Số liệu kiểm kê hiện trạng có thể đối chiếu với mã nguồn.
- Danh mục đầy đủ 27 chức năng và 13 biểu mẫu.
- Thiết kế 37 hàm backend kèm mục đích, đầu vào, logic, đầu ra và bảng dữ liệu.
- Quy tắc trạng thái, ma trận kiểm soát, luồng nghiệp vụ và kịch bản kiểm thử.
- Danh sách loại trừ rõ ràng để không đội số do trang marketing, alias, endpoint chết hoặc form trùng.
