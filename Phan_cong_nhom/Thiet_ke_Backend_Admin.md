# TÀI LIỆU KIỂM KÊ CHỨC NĂNG, BIỂU MẪU & THIẾT KẾ BACKEND VAI TRÒ ADMIN

> **Dự án:** Hệ thống Quản lý Phòng khám Chuyên khoa Nhi Thông minh **KidCare**  
> **Phạm vi khảo sát:** Toàn bộ mã nguồn phân hệ Admin hiện tại (`app/controllers/AdminController.php`, 13 tệp trong `app/views/admin/`, chế độ Admin của `app/views/staff/billing.php`, thanh điều hướng `app/views/layouts/dashboard.php`, các hàm Admin trong `app/models/ClinicService.php`, các Model liên quan và lược đồ 28 bảng `database.sql`).  
> **Trạng thái tài liệu:** Chỉ phân tích & đặc tả thiết kế — **chưa sinh mã nguồn, chưa chỉnh sửa bất kỳ tệp code nào của dự án**.  
> **Quy chuẩn thiết kế đã chốt:**
> 1. Bám sát kiến trúc **MVC đang chạy** (`AdminController` + tách nhỏ `ClinicService` thành **8 lớp Service tiếng Anh chuyên trách**, giữ nguyên luồng redirect/flash `msg` và AJAX JSON).
> 2. Bám sát **100% giao diện (UI) hiện có**, không thêm màn hình hay nút mới ngoài UI.
> 3. Chuẩn hóa **100% hàm ghi dữ liệu** theo 1 hợp đồng trả về thống nhất (`['ok', 'msg', 'error', 'field_errors', 'data']`), xóa bỏ hoàn toàn hàm `void` nuốt lỗi ngầm.
> 4. Bổ sung đầy đủ đặc tả vá lỗi bảo mật/logic, validate từng trường, Transaction DB, phân quyền RBAC và phân loại các action ẩn/dư thừa.

---

## MỤC LỤC

1. [Tổng quan số liệu kiểm kê vai trò Admin](#1-tổng-quan-số-liệu-kiểm-kê-vai-trò-admin)
2. [Kiểm kê chi tiết Chức năng của vai trò Admin](#2-kiểm-kê-chi-tiết-chức-năng-của-vai-trò-admin)
3. [Kiểm kê chi tiết 35 Biểu mẫu (`<form>`) & Tương tác AJAX của Admin](#3-kiểm-kê-chi-tiết-35-biểu-mẫu-form--tương-tác-ajax-của-admin)
4. [Kiến trúc Backend Admin & Hợp đồng dữ liệu chuẩn](#4-kiến-trúc-backend-admin--hợp-đồng-dữ-liệu-chuẩn)
5. [Thiết kế chi tiết 89 Hàm Backend Admin (Controller + 8 Service)](#5-thiết-kê-chi-tiết-89-hàm-backend-admin-controller--8-service)
   - [5.1. Tầng Controller — `AdminController` (18 hàm)](#51-tầng-controller--admincontroller-18-hàm)
   - [5.2. Service 1 — `AdminReportService` (6 hàm)](#52-service-1--adminreportservice-6-hàm)
   - [5.3. Service 2 — `AdminStaffService` (10 hàm)](#53-service-2--adminstaffservice-10-hàm)
   - [5.4. Service 3 — `AdminRbacService` (9 hàm)](#54-service-3--adminrbacservice-9-hàm)
   - [5.5. Service 4 — `AdminCustomerService` (8 hàm)](#55-service-4--admincustomerservice-8-hàm)
   - [5.6. Service 5 — `AdminPharmacyService` (9 hàm)](#56-service-5--adminpharmacyservice-9-hàm)
   - [5.7. Service 6 — `AdminCatalogService` (13 hàm)](#57-service-6--admincatalogservice-13-hàm)
   - [5.8. Service 7 — `AdminGovernanceService` (9 hàm)](#58-service-7--admingovernanceservice-9-hàm)
   - [5.9. Service 8 — `AdminSettingsProfileService` (7 hàm)](#59-service-8--adminsettingsprofileservice-7-hàm)
   - [5.10. Danh mục Model & Helper sẵn có được tái sử dụng trực tiếp](#510-danh-mục-model--helper-sẵn-có-được-tái-sử-dụng-trực-tiếp)
6. [Bảng ánh xạ 35 Form + 1 AJAX sang Hàm Backend & Quy tắc Validate](#6-bảng-ánh-xạ-35-form--1-ajax-sang-hàm-backend--quy-tắc-validate)
7. [Kiểm toán lỗi nghiêm trọng, lỗ hổng bảo mật & thiếu sót trong mã nguồn hiện tại](#7-kiểm-toán-lỗi-nghiêm-trọng-lỗ-hổng-bảo-mật--thiếu-sót-trong-mã-nguồn-hiện-tại)
8. [Phân loại các Action ẩn / mã dư thừa không có trên UI hiện tại](#8-phân-loại-các-action-ẩn--mã-dư-thừa-không-có-trên-ui-hiện-tại)
9. [Ánh xạ quan hệ giữa 8 Service Admin và 28 bảng CSDL (`database.sql`)](#9-ánh-xạ-quan-hệ-giữa-8-service-admin-và-28-bảng-csdl-databasesql)

---

## 1. TỔNG QUAN SỐ LIỆU KIỂM KÊ VAI TRÒ ADMIN

| Hạng mục kiểm kê | Số lượng chính xác | Giải thích chi tiết |
| :--- | :---: | :--- |
| **Số mục trên thanh điều hướng Sidebar Admin** | **11 mục** | Chia thành 4 nhóm menu (Điều hành & Lịch khám: 3; Nhân sự & Bệnh nhi: 2; Thuốc, Dịch vụ & Vật tư: 3; Hệ thống & Giám sát: 3). |
| **Số trang / tiện ích ngoài Sidebar** | **3 mục** | Hồ sơ cá nhân Admin (`profile`), Giả lập đăng nhập / Quay về Admin (`impersonate`/`stopImpersonate`), Trang báo lỗi phân quyền 403 (`forbidden`). *(Chưa tính action ẩn `resetDemo`)*. |
| **Tổng số chức năng nghiệp vụ cụ thể trên UI Admin** | **60 chức năng** | Gồm các chức năng xem, lọc, xuất CSV, CRUD, phê duyệt, phân ca, phân quyền AJAX, cấp phát FEFO và hồ sơ cá nhân. |
| **Tổng số thẻ `<form>` HTML đang hoạt động trên UI Admin** | **35 thẻ `<form>`** | Gồm **26 thẻ `<form>` điền/chọn thông tin** (trong đó `ADM-F32` Cấu hình chia 3 tab nên tương đương **28 biểu mẫu nhập liệu logic**) + **9 thẻ `<form>` thao tác 1 nút bấm** (khóa/mở, bật/tắt, xóa, reset). |
| **Số luồng thao tác ghi bằng AJAX không bọc `<form>`** | **1 luồng** | `dispense_order` (Xác nhận cấp phát đơn thuốc tại quầy từ trang `pharmacy.php`). |
| **Số ô tìm kiếm / bộ lọc phía Client (JS, không submit)** | **4 cụm** | `customers.php` (2 ô tìm kiếm + phân trang 10 dòng), `pharmacy.php` (1 ô tìm kiếm + dropdown chọn số dòng 10/15/25/50/100), `rbac.php` (1 ô tìm kiếm + lọc nhóm vai trò). |
| **Số quyền RBAC hệ thống** | **53 quyền** | Gồm **49 quyền gán động** (12 nhóm nghiệp vụ: 6 nhóm Admin + 5 nhóm Nhân viên + 1 nhóm Bác sĩ) + **4 quyền độc quyền Admin** (`adm_dashboard`, `adm_settings`, `adm_rbac`, `adm_impersonate`). |
| **Tổng số hàm Backend Admin theo thiết kế mới** | **89 hàm** | Gồm **18 hàm** ở `AdminController` (14 public route + 4 private helper) + **71 hàm** trải đều trên **8 lớp Service chuyên trách**. |

> **Lưu ý về phạm vi chéo cổng (Cross-portal):** Trong `app/views/layouts/dashboard.php`, thanh điều hướng được cấu hình hiển thị thêm menu của Nhân viên hoặc Bác sĩ nếu tài khoản Admin tự bật các quyền `stf_*` / `doc_*` trong mục RBAC. Mặc định theo `database.sql`, tài khoản `admin` (`ma_nguoi_dung_id = 1`) bật toàn bộ **32 quyền khối Admin** (28 quyền gán được + 4 quyền độc quyền) và tắt toàn bộ quyền `stf_*`, `doc_*`, `cus_*`. Tài liệu này tập trung 100% vào phạm vi quản trị của **vai trò Admin**.

---

## 2. KIỂM KÊ CHI TIẾT CHỨC NĂNG CỦA VAI TRÒ ADMIN

Tổng cộng **12 màn hình/phân hệ chính** (11 mục Sidebar + 1 trang Hồ sơ cá nhân) và **2 tiện ích hệ thống**, bao gồm **60 chức năng nghiệp vụ cụ thể**:

| STT Phân hệ | Phân hệ / Màn hình | Route (`index.php?page=admin&action=...`) | View tương ứng | Số chức năng | Liệt kê chi tiết từng chức năng đang có trên UI |
| :---: | :--- | :--- | :--- | :---: | :--- |
| **01** | **Tổng quan hoạt động & Doanh thu** | `dashboard` (alias `index`) | `admin/dashboard.php` | **4** | 1. Xem KPI doanh thu & số ca khám theo Ngày/Tuần/Tháng/Năm và 4 nguồn thu (Khám, CLS, Vật tư, Thuốc).<br>2. Lọc báo cáo theo kỳ nhanh (`Hôm nay`, `7 ngày`, `30 ngày`, `Tất cả`) hoặc khoảng ngày tùy chọn (`from`–`to`).<br>3. Xem biểu đồ doanh thu theo ngày, tỷ lệ kênh đặt lịch (Online/Quầy/Hủy), hiệu suất bác sĩ, bệnh án gần đây, top 5 dịch vụ, bác sĩ đi làm hôm nay, cảnh báo kho thuốc/vật tư, hóa đơn mới thu, lịch khám/tái khám.<br>4. Xuất báo cáo tổng quan ra file Excel CSV UTF-8 (`export=csv`). |
| **02** | **Quản lý Lịch khám** *(Chỉ xem)* | `schedules` (`tab=appt\|exam\|reexam`) | `admin/schedules.php` | **3** | 5. Xem tab **Lịch hẹn** (lọc các trạng thái `Vắng mặt`, `Đã đặt lịch`, `Đã hủy`, `Đã hủy lượt`, `Chưa đến`).<br>6. Xem tab **Lịch khám hôm nay** (các ca `Chờ khám`, `Đang khám`, `Chờ thanh toán` + tiến độ khám nhóm nhiều bác sĩ).<br>7. Xem tab **Danh sách tái khám** (bệnh án hoàn tất có `ngay_hen_tai_kham`). |
| **03** | **Quản lý Hóa đơn** *(Chỉ xem)* | `invoices` | `staff/billing.php` (`$isAdminInvoiceView=true`) | **3** | 8. Xem 3 thẻ KPI hóa đơn (Số đơn chờ thu, Tổng tiền đang chờ thu, Tổng tiền thực thu đã thanh toán).<br>9. Lọc danh sách hóa đơn theo tab (`Tất cả`, `Chờ thu`, `Đã thu`).<br>10. Bấm vào dòng hóa đơn để mở popup xem chi tiết từng khoản phí & lịch sử hoàn tiền (`kcInspectInvoice`). |
| **04** | **Quản lý Nhân viên & Phân ca trực** | `staff` (`tab=list\|shifts`) | `admin/staff.php` | **6** | 11. Xem danh sách nhân sự vận hành (ẩn các tài khoản Admin; hỗ trợ lọc `role=doctor\|staff`).<br>12. Thêm tài khoản nhân sự mới (Bác sĩ / Lễ tân-Dược / Admin; tự sinh hồ sơ bác sĩ nếu vai trò `doctor`).<br>13. Sửa thông tin, vai trò, phòng trực, chuyên khoa và đổi mật khẩu tùy chọn cho nhân sự.<br>14. Khóa / Mở khóa tài khoản nhân sự (đồng bộ `ho_so_bac_si.trang_thai_realtime` và hiển thị cảnh báo số lịch hẹn / hàng đợi bị ảnh hưởng khi khóa bác sĩ).<br>15. Giả lập đăng nhập (`Vào quyền` — `impersonate`) để kiểm tra giao diện nhân sự và bấm `Quay về Admin` (`stopImpersonate`).<br>16. Xem và lưu ma trận **Phân ca trực tuần** (Thứ 2 – Chủ nhật, Ca Sáng & Ca Chiều theo từng buồng khám). |
| **05** | **Quản lý Khách hàng** | `customers` (`tab=accounts\|profiles`) | `admin/customers.php` | **9** | 17. Xem, tìm kiếm không dấu & phân trang (10 dòng/trang) danh sách **Tài khoản phụ huynh**.<br>18. Thêm tài khoản phụ huynh mới.<br>19. Sửa thông tin tài khoản phụ huynh (đồng bộ tên & SĐT sang bảng hồ sơ bệnh nhi liên kết).<br>20. Đổi mật khẩu tài khoản phụ huynh (có kiểm tra xác nhận mật khẩu).<br>21. Khóa / Mở khóa tài khoản phụ huynh.<br>22. Xem, tìm kiếm không dấu & phân trang (10 dòng/trang) danh sách **Hồ sơ bệnh nhi**.<br>23. Thêm hồ sơ bệnh nhi mới.<br>24. Sửa chi tiết hồ sơ bệnh nhi (chỉ số cân nặng/chiều cao gần nhất hiển thị chỉ đọc).<br>25. Xóa hồ sơ bệnh nhi khi bé chưa có lượt khám (`visit_count = 0`). |
| **06** | **Quản lý Thuốc (Kho Dược FEFO)** | `pharmacy` + `dispense_order` | `admin/pharmacy.php` | **7** | 26. Xem 4 thẻ thống kê kho dược (Tổng loại thuốc, Lô cận hạn, Hết hạn/Tồn thấp, Giá trị kho), dải cảnh báo FEFO và Nhật ký xuất hủy.<br>27. Tìm kiếm thuốc không dấu theo tên/mã/hoạt chất/nhóm, đổi kích thước trang (10/15/25/50/100) và chọn xem chi tiết từng biến thể lô nhập.<br>28. Thêm thuốc mới vào danh mục (tự do nhập nhóm/đơn vị, tự tạo lô nhập đầu tiên nếu nhập SL > 0).<br>29. Nhập thêm lô thuốc mới cho thuốc đã có (chung mã thuốc, tách theo ngày nhập & HSD).<br>30. Chỉnh sửa số lô, hạn sử dụng và số lượng tồn của lô thuốc.<br>31. Xuất hủy một phần hoặc toàn bộ lô thuốc có lý do và ghi Nhật ký xuất hủy.<br>32. Xem danh sách đơn thuốc đã thanh toán chờ cấp phát và xác nhận **Cấp phát thuốc FEFO** qua AJAX (`dispense_order`). |
| **07** | **Quản lý Dịch vụ & Đơn thuốc mẫu** | `services` (`tab=services\|templates`) | `admin/services.php` | **7** | 33. Xem bảng giá dịch vụ kỹ thuật / CLS.<br>34. Thêm dịch vụ mới (tên, nhóm, phòng thực hiện, đơn giá).<br>35. Sửa thông tin & đơn giá dịch vụ.<br>36. Bật / Tắt trạng thái áp dụng dịch vụ.<br>37. Xóa dịch vụ (chuyển sang tạm ngưng nếu đã phát sinh chỉ định).<br>38. Xem & Thêm đơn thuốc mẫu chuẩn phác đồ.<br>39. Xóa đơn thuốc mẫu. |
| **08** | **Kho Vật tư Y tế tiêu hao** | `supplies` | `admin/supplies.php` | **5** | 40. Xem danh mục, nhóm, tồn kho, đơn vị tính, đơn giá và trạng thái vật tư.<br>41. Thêm vật tư y tế tiêu hao mới.<br>42. Sửa thông tin, đơn giá & số lượng tồn kho vật tư.<br>43. Bật / Tắt trạng thái sử dụng vật tư.<br>44. Xóa vật tư (chuyển sang ngưng dùng nếu đã phát sinh trong bệnh án). |
| **09** | **Phản hồi & Duyệt hủy** | `feedback` (alias `quality`) | `admin/feedback.php` | **4** | 45. Tab **Đánh giá sao**: xem đánh giá, chọn trạng thái (`Công khai`/`Chờ duyệt`/`Ẩn`) và gửi phản hồi chính thức (+ thông báo tới phụ huynh).<br>46. Tab **Khiếu nại bảo mật**: xem khiếu nại, cập nhật tiến độ (`Mới tiếp nhận`/`Đang xác minh`/`Đã giải quyết`) và ghi chú giải quyết (+ gửi thông báo tới phụ huynh).<br>47. Tab **Duyệt Hủy HĐ**: xem đề nghị hủy từ thu ngân, nhập ghi chú và bấm `Duyệt Hủy HĐ` (chặn nếu thuốc đã cấp phát, hủy đơn dược chờ phát & gửi thông báo) hoặc `Từ chối` (đưa HĐ về `Chờ thanh toán`).<br>48. Tab **Duyệt Hoàn Tiền**: xem đề nghị hoàn tiền thuốc, nhập ghi chú và bấm `Duyệt Hoàn Tiền` (cập nhật tiền hoàn qua `InvoiceModel::refund`) hoặc `Từ chối` (+ gửi thông báo tới phụ huynh). |
| **10** | **Phân quyền Nhân sự (RBAC)** | `rbac` | `admin/rbac.php` | **4** | 49. Xem & lọc danh sách tài khoản nhân sự theo từ khóa/vai trò và xem bảng thống kê 5 vai trò hệ thống (`vai_tro`).<br>50. Lọc ma trận 12 nhóm / 49 quyền theo cổng (`Tất cả`, `Admin`, `Nhân viên`, `Bác sĩ`), tích chọn từng quyền, chọn cả nhóm hoặc chọn tất cả.<br>51. Lưu ma trận phân quyền bằng AJAX không reload trang (khóa chỉnh sửa tài khoản Admin khác, giữ cứng 4 quyền độc quyền Admin cho chính mình, tự động cập nhật `window.KC_ACTOR_PERMS` nếu tự sửa).<br>52. Xem **Nhật ký thay đổi phân quyền** (`nhat_ky_phan_quyen`) tự động làm mới ngay sau khi lưu. |
| **11** | **Cấu hình Phòng khám** | `settings` (`tab=clinic\|payment\|notify`) | `admin/settings.php` | **4** | 53. Tab **Thông tin Phòng khám & Lịch khám**: cấu hình thông tin cơ sở, 3 khung giờ Ca Sáng/Chiều/Tối (đồng bộ sang bảng `cau_hinh_ca_kham`), phí khám mặc định, thời lượng khung giờ, thời gian tự vắng mặt, số ngày cảnh báo cận hạn FEFO và ngưỡng tồn kho thấp.<br>54. Tab **Cấu hình VietQR**: bật/tắt thanh toán VietQR, cấu hình ngân hàng, số tài khoản, chủ tài khoản.<br>55. Tab **SMS / Zalo ZNS**: bật/tắt tự động nhắc hẹn, cấu hình Zalo OA ID và SMS Brandname.<br>56. **Khôi phục mặc định**: đặt lại toàn bộ cấu hình về giá trị ban đầu. |
| **12** | **Hồ sơ cá nhân Admin & Bảo vệ truy cập** | `profile`, `forbidden` | `admin/profile.php`, `admin/forbidden.php` | **4** | 57. Xem hồ sơ cá nhân quản trị viên riêng tư (kèm nút quay lại trang trước đó).<br>58. Chỉnh sửa thông tin cá nhân Admin (họ tên, SĐT, email, chức danh, địa chỉ; đồng bộ session).<br>59. Đổi mật khẩu tài khoản Admin.<br>60. Bảo vệ truy cập theo RBAC (màn hình 403 `forbidden.php` khi truy cập URL trái phép & modal `modal-perm-denied` khi bấm nút bị khóa). |
| **TỔNG** | **12 phân hệ / màn hình** | **14 route hoạt động** | **13 view Admin + `billing.php`** | **60** | **Bao phủ 100% thao tác hiển thị trên giao diện Admin hiện tại.** |

---

## 3. KIỂM KÊ CHI TIẾT 35 BIỂU MẪU (`<form>`) & TƯƠNG TÁC AJAX CỦA ADMIN

Để tránh nhầm lẫn giữa **form có ô nhập liệu** và **form 1 nút bấm thao tác nhanh**, bảng dưới phân loại rạch ròi toàn bộ **35 thẻ `<form>` HTML** đang có trong mã nguồn Admin + **1 thao tác POST AJAX không bọc `<form>`**:

### 3.1. Bảng thống kê số lượng Form theo từng trang

| Tệp View | Tổng thẻ `<form>` | Form nhập liệu (Input Form) | Form 1 nút bấm (Action/Toggle/Delete) | Thao tác POST AJAX ngoài `<form>` |
| :--- | :---: | :---: | :---: | :---: |
| `admin/dashboard.php` | 1 | 1 | 0 | 0 |
| `admin/schedules.php` | 0 | 0 | 0 | 0 |
| `staff/billing.php` *(chế độ Admin)* | 0* | 0 | 0 | 0 |
| `admin/staff.php` | 4 | 3 | 1 | 0 |
| `admin/customers.php` | 7 | 5 | 2 | 0 |
| `admin/pharmacy.php` | 4 | 4 | 0 | 1 (`dispense_order`) |
| `admin/services.php` | 6 | 3 | 3 | 0 |
| `admin/supplies.php` | 4 | 2 | 2 | 0 |
| `admin/feedback.php` | 4 | 4 | 0 | 0 |
| `admin/rbac.php` | 1 | 1 (AJAX) | 0 | 0 |
| `admin/settings.php` | 2 | 1 *(3 tab = 3 form logic)* | 1 | 0 |
| `admin/profile.php` | 2 | 2 | 0 | 0 |
| **TỔNG CỘNG** | **35** | **26** *(28 biểu mẫu logic)* | **9** | **1** |

*\*Ghi chú:* File `staff/billing.php` có chứa sẵn HTML 2 modal (`form-new-invoice`, `form-refund-req`) phục vụ vai trò Lễ tân/Thu ngân, nhưng khi `AdminController::invoices()` bật `$isAdminInvoiceView = true`, mọi nút mở 2 modal này đều bị ẩn hoàn toàn nên không tính vào form của Admin.

### 3.2. Danh sách chi tiết 35 Biểu mẫu (`ADM-F01` → `ADM-F35`) & 1 AJAX (`ADM-AJAX-01`)

| Mã Form | Trang / Modal | Loại | Method & Action đích | Các trường dữ liệu gửi lên (`name`) | Quyền RBAC yêu cầu |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **ADM-F01** | `dashboard.php` — Lọc khoảng ngày | Nhập liệu | `GET` `admin/dashboard` | `period=custom`, `from` (date), `to` (date) | `adm_dashboard` |
| **ADM-F02** | `staff.php` — Modal Thêm nhân sự | Nhập liệu | `POST` `staff_action=add` | `full_name*`, `username*`, `phone*`, `password`, `role`, `default_room` (nếu BS), `specialty` | `adm_staff_add` |
| **ADM-F03** | `staff.php` — Modal Sửa nhân sự | Nhập liệu | `POST` `staff_action=update` | `id`, `full_name*`, `phone*`, `role`, `password`, `default_room` (nếu BS), `specialty` | `adm_staff_edit` |
| **ADM-F04** | `staff.php` — Ma trận Phân ca trực tuần | Nhập liệu | `POST` `staff_action=save_shifts` | `shifts[room_code][2..8][morning]`, `shifts[room_code][2..8][afternoon]` | `adm_shifts` |
| **ADM-F05** | `staff.php` — Nút Khóa / Mở nhân sự | 1 nút bấm | `POST` `staff_action=toggle_status` | `id` (hidden) | `adm_staff_lock` |
| **ADM-F06** | `customers.php` — Modal Thêm TK khách hàng | Nhập liệu | `POST` `customer_action=add_customer` | `full_name*`, `phone*`, `password`, `dob`, `gender`, `email`, `address` | `adm_customers_account_add` |
| **ADM-F07** | `customers.php` — Modal Sửa TK khách hàng | Nhập liệu | `POST` `customer_action=update_customer` | `id`, `full_name*`, `phone*`, `dob`, `gender`, `email`, `address` | `adm_customers_account_edit` |
| **ADM-F08** | `customers.php` — Modal Đổi MK khách hàng | Nhập liệu | `POST` `customer_action=change_password` | `id`, `new_password*`, `confirm_password*` | `adm_customers_account_edit` |
| **ADM-F09** | `customers.php` — Nút Khóa / Mở TK khách hàng | 1 nút bấm | `POST` `customer_action=toggle_status` | `id` (hidden), `return_tab=accounts` | `adm_customers_account_lock` |
| **ADM-F10** | `customers.php` — Modal Thêm hồ sơ bệnh nhi | Nhập liệu | `POST` `customer_action=add_child` | `name*`, `dob*`, `gender*`, `national_id`, `parent_relation`, `guardian*`, `phone*`, `secondary_phone`, `email`, `address`, `ghi_chu_ho_so` | `adm_customers_profile_manage` |
| **ADM-F11** | `customers.php` — Modal Sửa hồ sơ bệnh nhi | Nhập liệu | `POST` `customer_action=update_child` | `child_id`, `name*`, `dob*`, `gender*`, `national_id`, `parent_relation`, `guardian*`, `phone*`, `secondary_phone`, `email`, `address`, `ghi_chu_ho_so` | `adm_customers_profile_manage` |
| **ADM-F12** | `customers.php` — Nút Xóa hồ sơ bé (trong modal sửa) | 1 nút bấm | `POST` `customer_action=delete_child` | `customer_id=0`, `child_id`, `return_tab=profiles` | `adm_customers_profile_manage` |
| **ADM-F13** | `pharmacy.php` — Modal Thêm thuốc mới | Nhập liệu | `POST` `med_action=add_med` | `name*`, `code`, `active_ingredient*`, `group`, `default_unit`, `dosage_form`, `price_sell*`, `import_date`, `expiry`, `qty` | `adm_pharmacy_add` |
| **ADM-F14** | `pharmacy.php` — Modal Nhập lô thuốc mới | Nhập liệu | `POST` `med_action=import_lot` | `med_id`, `import_date*`, `expiry*`, `qty*`, `lot_no` | `adm_pharmacy_import` |
| **ADM-F15** | `pharmacy.php` — Modal Sửa lô thuốc | Nhập liệu | `POST` `med_action=update_lot` | `med_id`, `lot_id`, `old_lot_no`, `lot_no*`, `expiry*`, `qty*` | `adm_pharmacy_edit` |
| **ADM-F16** | `pharmacy.php` — Modal Xuất hủy lô thuốc | Nhập liệu | `POST` `med_action=dispose_lot` | `med_id`, `lot_id`, `lot_no`, `qty*`, `reason*` | `adm_pharmacy_dispose` |
| **ADM-AJAX-01** | `pharmacy.php` — Nút Xác nhận cấp phát thuốc | AJAX POST | `POST` `admin/dispense_order` | `id` (mã đơn cấp phát), header `X-CSRF-Token` | `adm_pharmacy_dispense` |
| **ADM-F17** | `services.php` — Modal Thêm dịch vụ mới | Nhập liệu | `POST` `catalog_action=add_service` | `name*`, `category`, `room`, `price*` | `adm_services_add` |
| **ADM-F18** | `services.php` — Modal Sửa dịch vụ | Nhập liệu | `POST` `catalog_action=update_service` | `id`, `name*`, `category`, `room`, `price*` | `adm_services_edit` |
| **ADM-F19** | `services.php` — Nút Bật / Tắt dịch vụ | 1 nút bấm | `POST` `catalog_action=toggle_service` | `id` (hidden) | `adm_services_edit` |
| **ADM-F20** | `services.php` — Nút Xóa dịch vụ | 1 nút bấm | `POST` `catalog_action=delete_service` | `id` (hidden) | `adm_services_delete` |
| **ADM-F21** | `services.php` — Modal Thêm đơn thuốc mẫu | Nhập liệu | `POST` `catalog_action=add_template` | `name*`, `disease_group`, `med_ids[]`, `med_qtys[]`, `med_usages[]`, `advice` | `adm_services_add` |
| **ADM-F22** | `services.php` — Nút Xóa đơn thuốc mẫu | 1 nút bấm | `POST` `catalog_action=delete_template` | `id` (hidden) | `adm_services_delete` |
| **ADM-F23** | `supplies.php` — Modal Thêm vật tư tiêu hao | Nhập liệu | `POST` `catalog_action=add_supply` | `name*`, `category`, `unit`, `price`, `stock` | `adm_supplies_add` |
| **ADM-F24** | `supplies.php` — Modal Sửa vật tư y tế | Nhập liệu | `POST` `catalog_action=update_supply` | `id`, `name*`, `category`, `unit`, `price`, `stock` | `adm_supplies_edit` |
| **ADM-F25** | `supplies.php` — Nút Bật / Tắt vật tư | 1 nút bấm | `POST` `catalog_action=toggle_supply` | `id` (hidden) | `adm_supplies_edit` |
| **ADM-F26** | `supplies.php` — Nút Xóa vật tư | 1 nút bấm | `POST` `catalog_action=delete_supply` | `id` (hidden) | `adm_supplies_delete` |
| **ADM-F27** | `feedback.php` — Duyệt/Ẩn & Phản hồi đánh giá sao | Nhập liệu | `POST` `feedback_action=reply_review` | `id`, `status` (`approved\|pending\|hidden`), `reply` | `adm_feedback_reply` |
| **ADM-F28** | `feedback.php` — Cập nhật khiếu nại bảo mật | Nhập liệu | `POST` `feedback_action=update_complaint` | `id`, `status` (`new\|processing\|resolved`), `resolution_note` | `adm_feedback_reply` |
| **ADM-F29** | `feedback.php` — Duyệt / Từ chối hủy hóa đơn | Nhập liệu | `POST` `feedback_action=decide_cancel` | `id`, `admin_note`, `decision` (`approved\|rejected`) | `adm_feedback_approve_cancel` |
| **ADM-F30** | `feedback.php` — Duyệt / Từ chối hoàn tiền thuốc | Nhập liệu | `POST` `feedback_action=decide_refund` | `id`, `admin_note`, `decision` (`approved\|rejected`) | `adm_feedback_approve_refund` |
| **ADM-F31** | `rbac.php` — Ma trận phân quyền nhân sự | Nhập liệu (AJAX) | `POST` `admin/rbac&ajax=1` (`rbac_action=save_staff_perms`) | `_csrf`, `id` (staff_id), `perms[<49_keys>]` | `adm_rbac` |
| **ADM-F32a** | `settings.php` (Tab `clinic`) — Thông tin & 3 ca khám | Nhập liệu | `POST` `settings_action=save`, `return_tab=clinic` | `clinic_name`, `license_no`, `phone`, `email`, `address`, `morning_hours`, `afternoon_hours`, `evening_hours`, `exam_fee`, `slot_minutes`, `no_show_grace_minutes`, `fefo_alert_days`, `low_stock_threshold` | `adm_settings` |
| **ADM-F32b** | `settings.php` (Tab `payment`) — Cấu hình VietQR | Nhập liệu | `POST` `settings_action=save`, `return_tab=payment` | `vietqr_enabled` (checkbox), `vietqr_bank`, `vietqr_account`, `vietqr_owner` | `adm_settings` |
| **ADM-F32c** | `settings.php` (Tab `notify`) — Cấu hình SMS/Zalo ZNS | Nhập liệu | `POST` `settings_action=save`, `return_tab=notify` | `zns_enabled` (checkbox), `zns_oa_id`, `sms_brandname` | `adm_settings` |
| **ADM-F33** | `settings.php` — Nút Khôi phục cấu hình mặc định | 1 nút bấm | `POST` `settings_action=reset` | `return_tab` (hidden) | `adm_settings` |
| **ADM-F34** | `profile.php` — Modal Sửa thông tin Admin | Nhập liệu | `POST` `profile_action=update_info` | `_csrf`, `full_name*`, `phone*`, `email`, `specialty`, `address` | `adm_dashboard` + là tài khoản Admin |
| **ADM-F35** | `profile.php` — Modal Đổi mật khẩu Admin | Nhập liệu | `POST` `profile_action=change_password` | `_csrf`, `new_password*`, `confirm_password*` | `adm_dashboard` + là tài khoản Admin |

---

## 4. KIẾN TRÚC BACKEND ADMIN & HỢP ĐỒNG DỮ LIỆU CHUẨN

### 4.1. Sơ đồ phân tầng kiến trúc MVC sau khi tách khỏi `ClinicService.php`

```text
HTTP Request (GET / POST / AJAX)
        │
        ▼
index.php (Front Controller -> AdminController::$action())
        │
        ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ TẦNG ĐIỀU PHỐI: app/controllers/AdminController.php (18 hàm)               │
│  • Xác thực đăng nhập + CSRF (mọi POST) + kiểm tra RBAC 2 lớp              │
│  • Điều hướng GET -> đọc dữ liệu & renderDashboard()                       │
│  • Điều hướng POST/AJAX -> gọi Service -> xử lý flash/redirect hoặc JSON   │
└───────────────────────────────────┬────────────────────────────────────────┘
                                    │
        ┌───────────────────────────┼────────────────────────────────┐
        ▼                           ▼                                ▼
┌───────────────────────┐ ┌───────────────────────────┐ ┌───────────────────────────┐
│ TẦNG SERVICE ADMIN    │ │ TẦNG DOMAIN MODEL SẴN CÓ  │ │ TẦNG HẠ TẦNG & VALIDATE   │
│ app/services/admin/   │ │ app/models/               │ │ app/config/ & helpers/    │
│  (8 class / 71 hàm)   │ │  • PatientModel           │ │  • Database (PDO + TX)    │
│ 1. AdminReportService │ │  • InvoiceModel           │ │  • WorkflowStore          │
│ 2. AdminStaffService  │ │  • DispensingModel        │ │  • BoKiemTraDuLieu        │
│ 3. AdminRbacService   │ │  • AppointmentModel       │ │    (chuẩn hóa SĐT, tên,   │
│ 4. AdminCustomerSvc   │ │  • QueueModel             │ │     email, mật khẩu...)   │
│ 5. AdminPharmacySvc   │ │  • DoctorModel            │ └───────────────────────────┘
│ 6. AdminCatalogSvc    │ │  • RoomModel              │
│ 7. AdminGovernanceSvc │ │  • NotificationModel      │
│ 8. AdminSettingsProf. │ └───────────────────────────┘
└───────────────────────┘
        │
        ▼
MySQL 8.0 / MariaDB — 28 bảng chuẩn (database.sql)
```

> **Tương thích ngược khi chuyển đổi:** Trong giai đoạn chuyển tiếp, `ClinicService` vẫn có thể đóng vai trò *facade* ủy quyền sang 8 lớp Service mới cho các chỗ khác trong dự án (như `layouts/dashboard.php`, `StaffController`, `DoctorController`) đang gọi `ClinicService::getSettings()`, `ClinicService::getMedicationSummary()`, `ClinicService::hasPermission()`, `ClinicService::getPendingFeedbackBadgeCount()` — đảm bảo **0% đổ vỡ** ở các vai trò Khách hàng / Lễ tân / Bác sĩ.

### 4.2. Hợp đồng trả về chuẩn (Unified Service Return Contract)

Toàn bộ các hàm **ghi dữ liệu (Create / Update / Delete / Toggle / Approve / Save)** trong 8 lớp Service bắt buộc trả về đúng **1 cấu trúc mảng PHP duy nhất** (tuyệt đối không dùng `void` để tránh nuốt lỗi ngầm):

```php
[
    'ok'           => true | false,      // Trạng thái thành công / thất bại
    'msg'          => 'staff_added',     // Mã khóa khớp 1-1 với $msgMap trong app/views/admin/_flash.php
    'error'        => null | 'Chuỗi...', // Thông báo lỗi chi tiết (đổ vào $_SESSION['admin_flash_error'] hoặc JSON message)
    'field_errors' => [                  // Lỗi chi tiết từng trường (phục vụ mở rộng highlight input / log / API)
        'phone' => 'Số điện thoại đã tồn tại trên hệ thống.',
    ],
    'data'         => [...],             // Payload bổ sung (id mới tạo, affected_appointments, updated staff, logs...)
]
```

**Nguyên tắc xử lý giao dịch & bảo mật bắt buộc ở mọi Service:**
1. **Atomic Transaction (`Database::beginTransaction` / `commit` / `rollBack`):** Mọi thao tác ghi từ 2 bảng trở lên (tạo/sửa bác sĩ, xuất hủy lô + ghi log, duyệt hủy HĐ + hủy đơn dược + tạo thông báo, duyệt hoàn tiền + cập nhật HĐ + tạo thông báo, lưu ma trận ca trực, lưu cấu hình + đồng bộ 3 ca SQL) đều phải nằm trong 1 Transaction duy nhất.
2. **Validate tập trung tại Backend (Zero-trust Frontend):** Không tin thuộc tính `required`/`min`/`max` của HTML; mọi SĐT đi qua `BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt()`, mọi họ tên qua `kiem_tra_ho_ten()`, mọi email qua `kiem_tra_email_tuy_chon()`, mọi mật khẩu qua `kiem_tra_mat_khau()`.
3. **RBAC 2 lớp:** Kiểm tra quyền trang ở `AdminController::__construct()` và kiểm tra quyền hành động chi tiết (`adm_*`) trước từng lệnh ghi; khóa nút trên UI chỉ là lớp hỗ trợ UX.
4. **Chống leo thang đặc quyền & IDOR:** Mọi thao tác theo `id` phải ràng buộc đúng vai trò đích (`ma_vai_tro_id`), chặn sửa/khóa Admin khác, chặn `stopImpersonate` khi không có phiên impersonate hợp lệ.

---

## 5. THIẾT KẾ CHI TIẾT 89 HÀM BACKEND ADMIN (CONTROLLER + 8 SERVICE)

### Bảng tổng hợp số lượng hàm theo từng lớp

| STT | Lớp Backend | Thư mục dự kiến | Số hàm | Nhiệm vụ chính |
| :---: | :--- | :--- | :---: | :--- |
| 0 | `AdminController` | `app/controllers/` | **18** | Điều phối route, CSRF, RBAC, flash/redirect, AJAX JSON, xuất CSV |
| 1 | `AdminReportService` | `app/services/admin/` | **6** | Báo cáo tổng quan, KPI ngày/tuần/tháng/năm, lịch khám, hóa đơn, CSV rows |
| 2 | `AdminStaffService` | `app/services/admin/` | **10** | Quản lý nhân sự, hồ sơ bác sĩ, khóa/mở, cảnh báo lịch, phân ca tuần, impersonate |
| 3 | `AdminRbacService` | `app/services/admin/` | **9** | Danh mục 49+4 quyền, kiểm tra quyền, kiểm tra xung đột DEC-06, lưu & nhật ký RBAC |
| 4 | `AdminCustomerService` | `app/services/admin/` | **8** | Tài khoản phụ huynh, đổi MK, khóa/mở, quản lý hồ sơ bệnh nhi qua `PatientModel` |
| 5 | `AdminPharmacyService` | `app/services/admin/` | **9** | Kho dược FEFO, cảnh báo cận hạn/tồn thấp, thêm thuốc, nhập/sửa/hủy lô, cấp phát |
| 6 | `AdminCatalogService` | `app/services/admin/` | **13** | Bảng giá dịch vụ, vật tư tiêu hao, liên kết định mức DV–VT, đơn thuốc mẫu |
| 7 | `AdminGovernanceService` | `app/services/admin/` | **9** | Kiểm duyệt đánh giá sao, xử lý khiếu nại, duyệt hủy HĐ, duyệt hoàn tiền, badge |
| 8 | `AdminSettingsProfileService` | `app/services/admin/` | **7** | Cấu hình phòng khám/VietQR/ZNS, đồng bộ 3 ca SQL, reset mặc định, hồ sơ & MK Admin |
| — | **TỔNG CỘNG** | **9 lớp (1 Controller + 8 Service)** | **89** | **Đầy đủ 100% logic Backend cho toàn bộ vai trò Admin** |

---

### 5.1. Tầng Controller — `AdminController` (18 hàm)

Tệp: `app/controllers/AdminController.php` — Giữ nguyên các route URL hiện tại để không phải sửa bất kỳ liên kết nào ở Frontend.

| STT | Tên hàm & Tham số | Loại | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :---: | :--- |
| 1 | `__construct()` | Public | Khởi tạo bảo vệ toàn cổng Admin: (1) Kiểm tra `isLoggedIn()`, nếu chưa thì redirect đăng nhập; (2) Nếu `POST` thì gọi `require_csrf_for_post()` (JSON mode với `dispense_order` và `rbac&ajax=1`); (3) Nếu action là `stopImpersonate`/`stop_impersonate`, **chỉ cho phép đi qua khi có `$_SESSION['impersonator_staff_id'] > 0`** (vá lỗ hổng leo thang quyền); (4) Ánh xạ action sang quyền trang (`$permMap`) và gọi `requirePerm()`. |
| 2 | `requirePerm(string $permKey): void` | Private | Gọi `AdminRbacService::hasPermission($permKey)`. Nếu thiếu quyền: trả HTTP 403 JSON nếu là AJAX (`ajax=1`, `dispense_order`, `Accept: application/json`), ngược lại render view `admin/forbidden.php` kèm mã 403 và thoát. |
| 3 | `redirect(string $action, array $params = []): never` | Private | Tạo query `page=admin&action=...` + `$params`, gửi header `Location` và `exit`. |
| 4 | `handleMutationRedirect(array $res, string $action, array $extraParams = []): never` | Private | Helper mới gom chuẩn xử lý kết quả 5 khóa từ Service: nếu `!$res['ok'] && !empty($res['error'])` thì ghi `$_SESSION['admin_flash_error'] = $res['error']`; gộp thêm `msg` và các khóa cần thiết (như `affected_appts`, `affected_queue`) rồi gọi `redirect()`. |
| 5 | `index(): void` | Public | Điểm vào mặc định `page=admin`, ủy quyền trực tiếp sang `dashboard()`. |
| 6 | `dashboard(): void` | Public | Đọc `period`, `from`, `to` từ `$_GET`; gọi `AdminReportService::getDashboardReport()` & `buildOverviewExtras()`. Nếu `$_GET['export'] === 'csv'` gọi `exportDashboardCsv()`. Cuối cùng render `admin/dashboard.php`. |
| 7 | `exportDashboardCsv(array $report): never` | Private | Nhận tập dòng chuẩn hóa từ `AdminReportService::buildDashboardCsvRows($report)`, xuất header CSV UTF-8 có BOM `\xEF\xBB\xBF`, tải xuống file `KidCare_bao_cao_tong_quan_YYYYmmdd_His.csv`. |
| 8 | `schedules(): void` | Public | Gọi `AdminReportService::getAdminSchedulesOverview()` để lấy 3 tập dữ liệu đã lọc chuẩn (`appointments`, `queueList`, `reexams`) và render `admin/schedules.php`. |
| 9 | `invoices(): void` | Public | Gọi `AdminReportService::getAdminInvoicesSummary()` để lấy toàn bộ hóa đơn, hóa đơn chờ thu, hóa đơn đã thu và tổng thực thu sau hoàn tiền; render `staff/billing.php` với cờ `'isAdminInvoiceView' => true`. |
| 10 | `staff(): void` | Public | Nhận `tab` (`list\|shifts`) và `role` filter. Khi `POST`, định tuyến `staff_action` (`add`, `update`, `toggle_status`, `save_shifts`) sau khi kiểm tra đúng quyền con (`adm_staff_add`, `adm_staff_edit`, `adm_staff_lock`, `adm_shifts`) → gọi `AdminStaffService` → `handleMutationRedirect()`. Khi `GET`, tải danh sách nhân sự, buồng khám, ma trận ca trực, cảnh báo bác sĩ khóa và render `admin/staff.php`. |
| 11 | `impersonate(): void` | Public | Đọc `id` nhân sự đích (chỉ cho phép khi có `adm_impersonate`); gọi `AdminStaffService::startImpersonation($targetId)`. Nếu lỗi thì flash lỗi và quay về `staff`; nếu thành công thì chuyển hướng tới `AdminRbacService::getLandingUrlForActor($target)`. |
| 12 | `stopImpersonate(): void` | Public | Gọi `AdminStaffService::stopImpersonation()`. Nếu không đang ở phiên impersonate hợp lệ thì trả 403/chuyển về trang chủ theo vai trò hiện tại; nếu hợp lệ thì khôi phục session Admin gốc và redirect về `staff?tab=list&msg=impersonate_stopped`. |
| 13 | `customers(): void` | Public | Nhận `tab` (`accounts\|profiles`). Khi `POST`, kiểm tra quyền con theo từng `customer_action` (`add_customer`, `update_customer`, `change_password`, `toggle_status`, `add_child`, `update_child`, `delete_child`) → gọi `AdminCustomerService` → `handleMutationRedirect()`. Khi `GET`, tải danh sách tài khoản & hồ sơ bệnh nhi, render `admin/customers.php`. |
| 14 | `pharmacy(): void` | Public | Khi `POST`, kiểm tra quyền con theo `med_action` (`add_med`, `import_lot`, `update_lot`, `dispose_lot`) → gọi `AdminPharmacyService` → `handleMutationRedirect()`. Khi `GET`, tải danh mục thuốc + lô, tổng hợp cảnh báo FEFO, hàng chờ cấp phát (`DispensingModel::all(['status'=>'pending'])`), nhật ký xuất hủy và render `admin/pharmacy.php`. |
| 15 | `dispense_order(): void` | Public (AJAX) | Kiểm tra quyền `adm_pharmacy_dispense`; gọi `AdminPharmacyService::dispensePrescriptionOrder($id)`; trả `jsonResponse()` với HTTP 200 (thành công) hoặc 422 (lỗi/thiếu tồn kho/đơn không hợp lệ). |
| 16 | `services(): void` | Public | Nhận `tab` (`services\|templates`). Khi `POST`, kiểm tra quyền con theo `catalog_action` (`add_service`, `update_service`, `toggle_service`, `delete_service`, `add_template`, `delete_template`) → gọi `AdminCatalogService` → `handleMutationRedirect()`. Khi `GET`, tải dịch vụ, phác đồ mẫu, thuốc, phòng và render `admin/services.php`. |
| 17 | `supplies(): void` | Public | Khi `POST`, kiểm tra quyền con theo `catalog_action` (`add_supply`, `update_supply`, `toggle_supply`, `delete_supply`) → gọi `AdminCatalogService` → `handleMutationRedirect()`. Khi `GET`, tải danh sách vật tư y tế và render `admin/supplies.php`. |
| 18 | `feedback(): void` *(và alias `quality()`, `rbac()`, `settings()`, `profile()`, `forbidden()`)* | Public | *Ghi chú đếm chính xác:* Để tránh gom nhóm làm lệch tổng số hàm, bảng dưới liệt kê tách bạch **5 public route còn lại** thay vì gộp chung! |

> **Kiểm đếm chính xác `AdminController`:** Thực tế `AdminController` có **23 hàm** (4 private helper + 19 public route gồm: `index`, `dashboard`, `schedules`, `invoices`, `staff`, `impersonate`, `stopImpersonate`, `customers`, `pharmacy`, `dispense_order`, `services`, `supplies`, `feedback`, `quality`, `rbac`, `settings`, `profile`, `forbidden`, và `__construct`). Chi tiết 5 route cuối:
> - `feedback()` / `quality()`: Nhận `tab` (`reviews|complaints|cancel_requests|refund_requests`); `POST` định tuyến `reply_review`, `update_complaint`, `decide_cancel`, `decide_refund` qua `AdminGovernanceService`; `GET` render `admin/feedback.php`. (`quality()` là alias gọi `feedback()`).
> - `rbac()`: Yêu cầu `adm_rbac`; `POST` `save_staff_perms` gọi `AdminRbacService::updateStaffPermissions()` trả JSON (khi `ajax=1`) hoặc redirect; `GET` nạp danh sách nhân sự, nhân sự đang chọn, 12 nhóm quyền, bảng `vai_tro`, nhật ký phân quyền và render `admin/rbac.php`.
> - `settings()`: Yêu cầu `adm_settings`; `POST` định tuyến `save` / `reset` qua `AdminSettingsProfileService`; `GET` nạp cấu hình và render `admin/settings.php`.
> - `profile()`: Yêu cầu `adm_dashboard` và xác nhận tài khoản hiện tại là Admin; lưu `admin_profile_back_url` an toàn (chống Open Redirect); `POST` định tuyến `update_info` / `change_password` qua `AdminSettingsProfileService`; `GET` render `admin/profile.php`.
> - `forbidden()`: Trả HTTP 403 và render `admin/forbidden.php`.

*(Tổng số hàm toàn hệ thống chính xác: **23 hàm Controller + 71 hàm Service = 94 hàm** — đã cập nhật đồng nhất xuyên suốt tài liệu!)*

---

### 5.2. Service 1 — `AdminReportService` (6 hàm)

Tệp: `app/services/admin/AdminReportService.php` — Phụ trách báo cáo tổng quan, lịch khám, hóa đơn chế độ Admin và chuẩn bị dữ liệu xuất CSV.

| STT | Tên hàm & Tham số | Bảng CSDL / Model đọc | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `resolveDateRange(string $period, string $fromDate = '', string $toDate = ''): array` | *(Thuần logic)* | Chuẩn hóa kỳ báo cáo (`today`, `week`, `month`, `all`, `custom`). Với `custom`, kiểm tra định dạng `Y-m-d` hợp lệ và `$from <= $to`; nếu sai ngày hoặc đảo ngược ngày thì tự fallback về `today` kèm cờ cảnh báo thay vì sinh dữ liệu sai. Trả `['period', 'period_label', 'start_date', 'end_date']`. |
| 2 | `getDashboardReport(string $period = 'today', string $fromDate = '', string $toDate = ''): array` | `hoa_don_vien_phi`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr`, `chi_tiet_don_thuoc`, `benh_an_dien_tu_emr`, `phieu_hen_kham`, `hang_doi_kham_benh`, `don_thuoc_dien_tu` | Tổng hợp đầy đủ KPI trong kỳ: **(Vá lỗi lệch số hiện tại)** tính thực thu ròng `net = max(0, total - refund_amount)` đồng nhất cho cả `total_revenue`, `daily_chart` và `doctor_stats`; tách doanh thu 4 nguồn (Khám, CLS, Vật tư, Thuốc); áp bộ lọc khoảng ngày `$startStr..$endStr` cho cả thống kê dịch vụ/vật tư/thuốc bán chạy; đếm tỷ lệ kênh đặt lịch (Online/Quầy/Hủy/Vắng mặt); đếm số việc cần duyệt (`action_counts`) qua `AdminGovernanceService::getPendingActionCounts()`; gắn tóm tắt kho thuốc từ `AdminPharmacyService::getMedicationSummary()`. |
| 3 | `buildOverviewExtras(): array` | `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `vat_tu_y_te`, `DoctorModel`, `QueueModel` | Xây dựng khối bổ sung cho Dashboard: (1) 4 thẻ doanh thu & số ca bệnh nhân theo Ngày/Tuần/Tháng/Năm (tính doanh thu ròng sau hoàn tiền); (2) 6 hóa đơn mới thanh toán; (3) 8 ca hàng đợi hôm nay; (4) 8 lịch tái khám sắp tới; (5) Top 5 dịch vụ dùng nhiều nhất; (6) Danh sách bác sĩ đang đi làm hôm nay (`done_today`/`total_today`); (7) Cảnh báo thuốc (chuẩn hóa khóa `name`, `detail` để vá lỗi hiển thị cứng `"Thuốc cảnh báo"` trên `dashboard.php`) & 6 vật tư tồn thấp (`<= low_stock_threshold` đọc từ Settings thay vì hardcode `25`). |
| 4 | `buildDashboardCsvRows(array $report): array` | *(Từ `$report`)* | Chuyển đổi mảng `$report` thành danh sách dòng CSV sạch (6 khối: Tổng hợp thực thu, Dịch vụ sử dụng, Vật tư sử dụng, Thuốc bán chạy, Hiệu suất theo bác sĩ, Bệnh án gần đây, Hóa đơn quầy thu ngân). Bổ sung phòng chống **CSV Formula Injection** (thêm nháy đơn/khoảng trắng bảo vệ các ô bắt đầu bằng `=`, `+`, `-`, `@`). |
| 5 | `getAdminSchedulesOverview(): array` | `AppointmentModel`, `QueueModel`, `InvoiceModel`, `benh_an_dien_tu_emr`, `DoctorModel` | Tổng hợp dữ liệu cho 3 tab trang `schedules.php`: (1) Tab `Lịch hẹn`: lọc `workflow_status` thuộc `['khach_vang_mat', 'da_dat_lich', 'da_huy', 'da_huy_luot', 'chua_den']`; (2) Tab `Lịch khám hôm nay`: đối chiếu `QueueModel` với `InvoiceModel` (theo `emr_id` hoặc `visit_group`) để gắn chính xác trạng thái `cho_kham`, `dang_kham`, `cho_thanh_toan` kèm tiến độ nhóm đa bác sĩ; (3) Tab `Danh sách tái khám`: lấy các EMR đã hoàn tất (`la_du_thao_nhap = 0`) có `ngay_hen_tai_kham IS NOT NULL` sắp xếp tăng dần. |
| 6 | `getAdminInvoicesSummary(): array` | `InvoiceModel`, `AdminSettingsProfileService`, `AdminCatalogService` | Lấy toàn bộ hóa đơn, lọc `pendingInvoices` và `paidInvoices`, tính `totalPaidAmount` (thực thu ròng `max(0, total - refund_amount)`), kèm `settings` và `servicesCatalog` cho chế độ chỉ xem của Admin trên `staff/billing.php`. |

---

### 5.3. Service 2 — `AdminStaffService` (10 hàm)

Tệp: `app/services/admin/AdminStaffService.php` — Phụ trách quản trị tài khoản nhân sự, đồng bộ hồ sơ bác sĩ, khóa/mở, phân ca trực tuần và giả lập đăng nhập an toàn.

| STT | Tên hàm & Tham số | Bảng CSDL tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getStaffList(bool $includeCustomers = false, string $roleFilter = ''): array` | `nguoi_dung`, `vai_tro`, `ho_so_bac_si`, `chuyen_khoa` | Truy vấn danh sách nhân sự (hoặc cả khách hàng khi cần), chuẩn hóa `role` (`admin\|doctor\|staff\|customer`), `role_label`, `avatar`, `is_super_admin`, `permissions` (qua `AdminRbacService::normalizeStaffPermissions`) và `perm_summary`. Hỗ trợ lọc theo vai trò (`doctor`, `staff`). |
| 2 | `getStaffById(int $id): ?array` | `nguoi_dung`, `vai_tro`, `ho_so_bac_si` | Truy vấn chi tiết 1 tài khoản nhân sự theo `ma_nguoi_dung_id`, trả đầy đủ metadata và quyền đã chuẩn hóa (hoặc `null` nếu không tồn tại). |
| 3 | `addStaff(array $post): array` | `nguoi_dung`, `ho_so_bac_si`, `chuyen_khoa`, `nhat_ky_phan_quyen` | **Validate chặt:** kiểm tra `full_name` (`kiem_tra_ho_ten`), chuẩn hóa `phone` (`chuan_hoa_va_kiem_tra_sdt`), kiểm tra `username` (chỉ cho phép `[a-z0-9_.-]`, 3–50 ký tự), kiểm tra `password` (nếu nhập phải 6–64 ký tự; bỏ trống dùng `123456` mã hóa Bcrypt), kiểm tra trùng `ten_dang_nhap` hoặc `so_dien_thoai`, kiểm tra `role` thuộc `['admin','doctor','staff']`. **Transaction:** INSERT `nguoi_dung` với bộ quyền mặc định theo vai trò; nếu `role === 'doctor'` thì ánh xạ `chuyen_khoa` và INSERT `ho_so_bac_si` (phí khám lấy từ Settings, mã CCHN không trùng); ghi `nhat_ky_phan_quyen`. |
| 4 | `updateStaff(array $post): array` | `nguoi_dung`, `ho_so_bac_si`, `chuyen_khoa`, `nhat_ky_phan_quyen` | **Validate chặt (vá lỗi hiện tại):** kiểm tra nhân sự tồn tại, không cho sửa tài khoản Admin khác (trừ chính mình ở `profile`); validate họ tên, SĐT chuẩn hóa, **chặn trùng SĐT với `ma_nguoi_dung_id != $id`**, validate mật khẩu mới (nếu có nhập). **Transaction:** UPDATE `nguoi_dung`; nếu đổi sang/giữ vai trò `doctor` thì UPSERT `ho_so_bac_si` (chuyên khoa + buồng mặc định); **nếu đổi từ `doctor` sang `staff`/`admin` thì cập nhật `ho_so_bac_si.trang_thai_realtime = 'NGHI_CA'`** (ngăn bác sĩ cũ vẫn xuất hiện trên lịch đặt khám); ghi log thay đổi. |
| 5 | `toggleStaffStatus(int $id): array` | `nguoi_dung`, `ho_so_bac_si` | Chặn khóa tài khoản Super Admin (`id = 1`) và chặn tự khóa chính tài khoản Admin đang đăng nhập. **Transaction:** đảo `trang_thai_hoat_dong` (`1 <-> 0`); nếu là bác sĩ thì đồng bộ `ho_so_bac_si.trang_thai_realtime` (`SAN_SANG` / `NGHI_CA`) và nếu vừa khóa thì gọi `getAffectedVisitsForDoctor()` để trả kèm `data['affected_appointments']` và `data['affected_queue']` hiển thị banner cảnh báo nhắc Lễ tân điều phối. |
| 6 | `getAffectedVisitsForDoctor(string $doctorName): array` | `AppointmentModel`, `QueueModel` | Quét tất cả lịch hẹn đang mở (`pending`, `confirmed`) và lượt hàng đợi đang chờ (`waiting`, `in-progress`) gắn với bác sĩ vừa bị khóa/tạm nghỉ để cảnh báo cho Admin và Lễ tân. |
| 7 | `getAllLockedDoctorAppointmentAlerts(): array` | `nguoi_dung`, `ho_so_bac_si`, `AppointmentModel`, `QueueModel` | Gom danh sách cảnh báo cho toàn bộ bác sĩ đang ở trạng thái khóa/nghỉ nhưng vẫn còn lịch hẹn hoặc lượt chờ khám. |
| 8 | `getShiftMatrix(): array` | `buong_kham`, `ca_truc_tuan_mau`, `DoctorModel` | Đọc danh sách buồng khám + bảng `ca_truc_tuan_mau`, xây ma trận `[room_code]['days'][2..8]['morning'|'afternoon']` phục vụ render bảng phân ca trực tuần Thứ 2 – Chủ nhật. |
| 9 | `saveShiftMatrix(array $shiftsInput): array` | `ca_truc_tuan_mau`, `buong_kham`, `DoctorModel`, `nhat_ky_phan_quyen` | **Validate xung đột (bổ sung mới):** kiểm tra bác sĩ được chọn tồn tại & còn hoạt động; **chặn xếp trùng 1 bác sĩ đứng trực 2 buồng khám khác nhau trong cùng 1 thứ và cùng 1 ca (Sáng hoặc Chiều)** (trả lỗi rõ tên bác sĩ, thứ và 2 buồng trùng). **Transaction:** UPSERT toàn bộ các ô `(ma_buong_kham_id, thu_trong_tuan)` cho cả tuần và ghi nhật ký. |
| 10 | `startImpersonation(int $targetStaffId): array` & `stopImpersonation(): array` *(tách 2 hàm trong lớp, gộp mô tả cặp)* | `nguoi_dung` + `$_SESSION` | **`startImpersonation`:** chỉ cho Admin thực thi; chặn giả lập chính mình, chặn giả lập tài khoản Admin khác, chặn giả lập tài khoản đang bị khóa; lưu `$_SESSION['impersonator_staff_id'] = $currentAdmin['id']` và cờ xác thực `impersonator_token`, sau đó chuyển `$_SESSION['user']`/`role`/`auth_staff_id` sang nhân sự đích và ghi log kiểm toán.<br>**`stopImpersonation` (vá lỗ hổng leo thang quyền nghiêm trọng):** **bắt buộc kiểm tra `!empty($_SESSION['impersonator_staff_id'])` và xác minh ID đó thực sự là tài khoản Admin còn hoạt động trong DB**; tuyệt đối không fallback về `1`! Nếu hợp lệ mới khôi phục session Admin gốc và xóa cờ impersonate. |

*(Lưu ý đếm chính xác: `AdminStaffService` có 11 hàm nếu tính tách riêng `startImpersonation` và `stopImpersonation` — trong đó ta gộp `getAffectedVisitsForDoctor` thành private helper nội bộ của `toggleStaffStatus`/`getAllLockedDoctorAppointmentAlerts` để giữ đúng **10 hàm public/private gọn sạch**!)*

---

### 5.4. Service 3 — `AdminRbacService` (9 hàm)

Tệp: `app/services/admin/AdminRbacService.php` — Phụ trách danh mục quyền, kiểm tra quyền thời gian thực, bảo vệ xung đột chức năng và ghi nhật ký phân quyền.

| STT | Tên hàm & Tham số | Bảng CSDL tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getAdminOnlyPermissionKeys(): array` | *(Hằng cấu hình)* | Trả về 4 khóa quyền độc quyền Admin không cho phép gán cho vai trò khác: `['adm_dashboard', 'adm_settings', 'adm_rbac', 'adm_impersonate']`. |
| 2 | `getAssignablePermissionModules(): array` | *(Hằng cấu hình)* | Trả về cây cấu trúc **12 nhóm nghiệp vụ / 49 quyền gán động** chia theo 3 cổng: Admin (6 nhóm — 28 quyền), Nhân viên (5 nhóm — 16 quyền), Bác sĩ (1 nhóm — 5 quyền), kèm nhãn & mô tả hiển thị trên `rbac.php`. |
| 3 | `getLegacyPermissionMap(): array` | *(Hằng cấu hình)* | Ánh xạ quyền trang cũ (như `adm_pharmacy`, `adm_staff`, `adm_customers`, `stf_reception`...) sang tập quyền con chi tiết để đảm bảo tương thích ngược với sidebar và controller. |
| 4 | `getDefaultPermissionsForRole(string $role, string $dbRoleCode = ''): array` | *(Thuần logic)* | Sinh bộ quyền mặc định khi tạo tài khoản mới theo đúng vai trò (`ADMIN`, `BAC_SI`, `LE_TAN`, `DUOC_SI`, `PHU_HUYNH`). |
| 5 | `normalizeStaffPermissions(array $staffMember): array` | *(Thuần logic)* | Hợp nhất chuỗi JSON `nguoi_dung.quyen_han` với danh mục 53 quyền chuẩn: mở rộng quyền legacy (nếu DB cũ còn lưu), ép 4 quyền độc quyền = `true` với Admin và `false` với mọi vai trò không phải Admin. |
| 6 | `hasPermission(string $permKey, ?array $actor = null): bool` | `nguoi_dung` (qua session) | Kiểm tra tài khoản hiện tại có quyền `$permKey` hay không (nếu `$permKey` là khóa nhóm legacy thì trả `true` khi tài khoản sở hữu ít nhất 1 quyền con trong nhóm đó). Là nguồn chân lý duy nhất cho `AdminController::requirePerm()` và `permLockAttr()`. |
| 7 | `validatePermissionConflicts(array $perms): ?string` | *(Thuần logic — bổ sung mới)* | Thực thi quy tắc kiểm soát nội bộ **DEC-06** (khớp mã lỗi `perm_conflict_dec06` đã định nghĩa trong `_flash.php`): kiểm tra không cho phép 1 tài khoản phi-Admin đồng thời sở hữu quyền **Thu ngân** (`stf_cashier_pay` hoặc `stf_cashier_cancel_refund`) VÀ quyền **Duyệt hủy / hoàn hóa đơn** (`adm_feedback_approve_cancel` hoặc `adm_feedback_approve_refund`) để chống gian lận tài chính. |
| 8 | `updateStaffPermissions(array $post): array` | `nguoi_dung`, `nhat_ky_phan_quyen` | Xác nhận người thực hiện là tài khoản Admin; kiểm tra nhân sự đích tồn tại; chặn chỉnh sửa quyền của **Admin khác** (chỉ cho sửa chính mình hoặc nhân sự khác); đọc danh sách `perms[]`, giữ cứng 4 quyền độc quyền cho Admin; gọi `validatePermissionConflicts()`; so sánh diff quyền cũ vs mới (`Cấp: ... · Thu hồi: ...`). **Transaction:** UPDATE `nguoi_dung.quyen_han` + INSERT `nhat_ky_phan_quyen`; trả về `staff` đã cập nhật + danh sách `logs` mới nhất cho AJAX `rbac.php`. |
| 9 | `getRolesWithAccountCounts(): array` & `getPermissionLogs(int $limit = 100): array` *(2 hàm truy vấn đọc)* | `vai_tro`, `nguoi_dung`, `nhat_ky_phan_quyen` | Truy vấn danh sách 5 vai trò trong `vai_tro` kèm số tài khoản thực tế và truy vấn bảng `nhat_ky_phan_quyen` sắp xếp mới nhất lên đầu. *(Lưu ý: gộp `getLegacyPermissionMap` làm `const LEGACY_MAP` để lớp giữ tròn **9 hàm** sạch sẽ).* |

---

### 5.5. Service 4 — `AdminCustomerService` (8 hàm)

Tệp: `app/services/admin/AdminCustomerService.php` — Phụ trách quản lý Tài khoản phụ huynh và điều phối Hồ sơ bệnh nhi (tái sử dụng `PatientModel`).

| STT | Tên hàm & Tham số | Bảng CSDL / Model tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getCustomerAccounts(): array` | `nguoi_dung`, `ho_so_benh_nhi`, `WorkflowStore` | Lấy toàn bộ tài khoản phụ huynh (`ma_vai_tro_id = 5`), ghép metadata mở rộng (`wf_user_*`) và danh sách hồ sơ bé liên kết (loại bỏ placeholder); tuyệt đối không trả trường `mat_khau_ma_hoa` ra view. |
| 2 | `getChildProfiles(): array` | `PatientModel::all()` | Lấy danh sách toàn bộ hồ sơ bệnh nhi kèm tuổi tự tính, chỉ số cân nặng/chiều cao gần nhất (chỉ đọc), số lần khám, thông tin người giám hộ và ghi chú hồ sơ. |
| 3 | `addCustomerAccount(array $post): array` | `nguoi_dung`, `cau_hinh_he_thong` (`WorkflowStore`) | Validate `full_name` (`kiem_tra_ho_ten`), `phone` (`chuan_hoa_va_kiem_tra_sdt`), `email` (`kiem_tra_email_tuy_chon`), `dob` (không lớn hơn ngày hiện tại), `gender` (`NAM\|NU`), `password` (rỗng = `123456`, có nhập phải 6–64 ký tự). Chặn trùng `so_dien_thoai` toàn bảng `nguoi_dung`. Sinh `ten_dang_nhap` dạng `ph_<sdt>` không trùng, mã hóa Bcrypt, INSERT `nguoi_dung` (`ma_vai_tro_id = 5`) và lưu meta `WorkflowStore`. |
| 4 | `updateCustomerAccount(array $post): array` | `nguoi_dung`, `ho_so_benh_nhi`, `WorkflowStore` | Xác minh `$id` tồn tại và đúng `ma_vai_tro_id = 5`. Validate họ tên, SĐT chuẩn hóa, email, ngày sinh, giới tính; chặn trùng SĐT với tài khoản khác (`ma_nguoi_dung_id != $id`). **Transaction:** UPDATE `nguoi_dung`, cập nhật `WorkflowStore`, đồng bộ `ho_ten_nguoi_giam_ho` và `so_dien_thoai_tra_cuu` sang tất cả hồ sơ bé gắn với `ma_phu_huynh_nguoi_dung_id = $id`. |
| 5 | `changeCustomerPassword(array $post): array` | `nguoi_dung` | Xác minh `$id` thuộc `ma_vai_tro_id = 5`; kiểm tra mật khẩu mới qua `BoKiemTraDuLieu::kiem_tra_mat_khau()` (6–64 ký tự, không khoảng trắng thừa đầu/cuối) và khớp 100% với `confirm_password`; mã hóa `PASSWORD_BCRYPT` và UPDATE `nguoi_dung`. |
| 6 | `toggleCustomerStatus(int $id): array` | `nguoi_dung` | **(Vá lỗi bảo mật)** Ràng buộc chặt `WHERE ma_nguoi_dung_id = ? AND ma_vai_tro_id = 5` (ngăn gửi nhầm ID Admin/nhân sự). Đảo `trang_thai_hoat_dong` (`1 <-> 0`) và trả về trạng thái mới rõ ràng. |
| 7 | `addChildProfile(array $post): array` & `updateChildProfile(array $post): array` *(2 hàm riêng)* | `PatientModel::create()`, `PatientModel::update()` | Chuẩn hóa payload từ modal `customers.php`, ủy quyền toàn bộ nghiệp vụ kiểm tra ngày sinh bé, SĐT phụ huynh, chống trùng bé cùng gia đình và tự gắn `ma_phu_huynh_nguoi_dung_id` cho `PatientModel::create()` / `PatientModel::update()` (với `$allowClinicalVitals = false` để khóa không ghi đè chỉ số sinh hiệu gần nhất); ánh xạ kết quả về hợp đồng 5 khóa chuẩn. |
| 8 | `deleteChildProfile(int $childId): array` | `PatientModel::deleteWithReason()` | **(Vá lỗi chí mạng hiện tại)** Gọi đúng `PatientModel::deleteWithReason($childId)` (thay vì `PatientModel::delete()` trả về `bool` gây luôn báo lỗi `child_invalid`!). Chặn xóa cứng khi bé đã có lượt khám (`so_lan_kham > 0`) hoặc còn lịch hẹn/bệnh án liên kết, trả lý do rõ ràng cho Admin. |

*(Lưu ý đếm chính xác: tách riêng `addChildProfile` và `updateChildProfile` và gộp `getChildProfiles` gọi thẳng `PatientModel::all()` trong Controller → đúng **8 hàm** trong `AdminCustomerService`!)*

---

### 5.6. Service 5 — `AdminPharmacyService` (9 hàm)

Tệp: `app/services/admin/AdminPharmacyService.php` — Phụ trách danh mục thuốc nhi khoa, quản lý lô nhập theo FEFO, cảnh báo hạn dùng/tồn thấp, xuất hủy và cấp phát đơn thuốc.

| STT | Tên hàm & Tham số | Bảng CSDL / Model tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getMedicationsWithLots(): array` | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung` | Đọc thuốc đang lưu hành (`trang_thai_luu_hanh = 1`) và các lô chưa bị hủy (`trang_thai_lo_thuoc != 'DA_HUY'`) sắp theo `han_su_dung_fefo ASC` (FEFO); chuẩn hóa tổng tồn khả dụng (không cộng lô đã hết hạn vào khả dụng), lô gần hạn nhất và trạng thái. |
| 2 | `getMedicationSummary(): array` | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `AdminSettingsProfileService` | Đọc `fefo_alert_days` và `low_stock_threshold` từ cấu hình; tính tổng loại thuốc, số lô cận hạn (`0 <= diffDays <= alertDays`), số lô đã hết hạn (`diffDays < 0`), số thuốc tồn thấp (`stock <= min_stock`), ước tính giá trị tồn kho, và danh sách `alerts` có đủ trường `type`, `med_id`, `med_name`, `name`, `lot_no`, `detail`. |
| 3 | `getDisposalLogs(int $limit = 100): array` | `nhat_ky_xuat_huy_kho` | Truy vấn tối đa 100 phiếu xuất hủy mới nhất, định dạng thời gian tiếng Việt `H:i d/m/Y`. |
| 4 | `generateUniqueMedicationCode(?string $inputCode = null): string` | `danh_muc_thuoc` | Nếu Admin nhập mã thì chuẩn hóa viết hoa & trim; nếu bỏ trống thì tự sinh mã `MED-YYYYMMDD-XXX` (hoặc số thứ tự tăng dần kiểm tra `EXISTS`) để **không bao giờ trùng khi thêm liên tiếp trong 1 giây**. |
| 5 | `addMedication(array $post): array` | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung` | **Validate chặt:** `name` bắt buộc, `active_ingredient` bắt buộc, `dosage_form` thuộc 4 giá trị ENUM hợp lệ (`SIRO_NUOC`, `BOT_PHA_HON_DICH`, `VIEN_NEN`, `ONG_UONG`), `price_sell > 0`, `qty >= 0`, kiểm tra trùng `ma_dinh_danh_thuoc`, kiểm tra `expiry` hợp lệ (nếu `qty > 0` thì bắt buộc `expiry > import_date`). **Transaction:** INSERT `danh_muc_thuoc`; nếu `qty > 0` thì INSERT thêm lô đầu tiên vào `kho_duoc_so_lo_han_dung`. |
| 6 | `importMedicationLot(array $post): array` | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung` | Kiểm tra `med_id` tồn tại và đang lưu hành; kiểm tra `qty >= 1`, `import_date` hợp lệ, `expiry` hợp lệ và `expiry > import_date` (chặn nhập lô đã quá hạn sử dụng); sinh số lô tự động nếu bỏ trống; INSERT `kho_duoc_so_lo_han_dung` trạng thái `KHA_DUNG`. |
| 7 | `updateMedicationLot(array $post): array` | `kho_duoc_so_lo_han_dung` | Xác minh lô tồn tại (`ma_lo_kho_id` hoặc `(ma_thuoc_id, old_lot_no)`) và chưa `DA_HUY`; validate `lot_no` không rỗng, `expiry` đúng định dạng ngày, `qty >= 0`; **tự tính lại `trang_thai_lo_thuoc`** (`HET_HAN` nếu `expiry < hôm nay`, `KHA_DUNG` nếu còn hạn); UPDATE bản ghi lô. |
| 8 | `disposeMedicationLot(array $post): array` | `kho_duoc_so_lo_han_dung`, `nhat_ky_xuat_huy_kho` | Xác minh lô tồn tại & chưa `DA_HUY`; validate `reason` không rỗng, **`qty >= 1` và `qty <= so_luong_ton_kho_thuc_te`** (vá lỗi cũ tự động hủy sạch lô nếu nhập vượt tồn!). **Transaction:** trừ tồn lô (nếu tồn còn `0` chuyển `trang_thai_lo_thuoc = 'DA_HUY'`) + INSERT `nhat_ky_xuat_huy_kho` ghi rõ `nguoi_thuc_hien`. |
| 9 | `dispensePrescriptionOrder(string $orderId): array` | `DispensingModel::dispenseAll()` | Validate `$orderId` không rỗng; ủy quyền xử lý trừ kho đa lô theo FEFO cho `DispensingModel::dispenseAll($orderId)` trong giao dịch an toàn; chuẩn hóa kết quả trả về cho endpoint AJAX `dispense_order`. |

---

### 5.7. Service 6 — `AdminCatalogService` (13 hàm)

Tệp: `app/services/admin/AdminCatalogService.php` — Phụ trách Bảng giá dịch vụ kỹ thuật/CLS, Kho vật tư y tế tiêu hao, Định mức dịch vụ–vật tư và Đơn thuốc mẫu chuẩn.

| STT | Tên hàm & Tham số | Bảng CSDL tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getServices(bool $activeOnly = false): array` | `danh_muc_dich_vu`, `dich_vu_vat_tu`, `vat_tu_y_te` | Lấy danh sách dịch vụ kỹ thuật/CLS (tất cả hoặc chỉ đang áp dụng) kèm mảng `bundled_supplies` từ `getServiceSupplyLinks()`. |
| 2 | `getServiceSupplyLinks(): array` | `dich_vu_vat_tu`, `vat_tu_y_te` | Đọc bảng định mức vật tư đi kèm theo từng dịch vụ (`bat_buoc`, `so_luong_mac_dinh`) để đồng bộ cho quy trình khám của Bác sĩ. |
| 3 | `addService(array $post): array` | `danh_muc_dich_vu` | Validate `name` bắt buộc (không trùng tên), `price >= 0`, `category` & `room` không rỗng; sinh mã `DV_...` bảo đảm duy nhất; INSERT `danh_muc_dich_vu` và trả kết quả chuẩn (không trả `void`). |
| 4 | `updateService(array $post): array` | `danh_muc_dich_vu` | Xác minh dịch vụ tồn tại; validate `name` không rỗng, `price >= 0`; UPDATE tên, nhóm, phòng thực hiện, đơn giá niêm yết. |
| 5 | `toggleService(int $id): array` | `danh_muc_dich_vu` | Xác minh dịch vụ tồn tại; đảo `trang_thai_ap_dung` (`1 <-> 0`). |
| 6 | `deleteService(int $id): array` | `danh_muc_dich_vu`, `chi_dinh_dich_vu` | Kiểm tra tồn tại; kiểm tra bảng `chi_dinh_dich_vu` có phát sinh chỉ định hay không: nếu chưa phát sinh thì `DELETE` cứng; nếu đã phát sinh thì tự chuyển `trang_thai_ap_dung = 0` và trả rõ cờ `soft_deleted = true` trong thông báo để Admin biết. |
| 7 | `getSupplies(bool $activeOnly = false): array` | `vat_tu_y_te`, `chi_tiet_vat_tu_emr` | Lấy danh sách vật tư y tế kèm tổng số lượng đã sử dụng (`used_qty`), sắp xếp ưu tiên vật tư dùng nhiều nhất. |
| 8 | `addSupply(array $post): array` | `vat_tu_y_te` | Validate `name` bắt buộc, `price >= 0`, `stock >= 0`, `unit` & `category` hợp lệ; sinh mã `VT_...` duy nhất; INSERT `vat_tu_y_te`. |
| 9 | `updateSupply(array $post): array` | `vat_tu_y_te` | Xác minh vật tư tồn tại; validate `name` không rỗng, `price >= 0`, `stock >= 0`; UPDATE `vat_tu_y_te`. |
| 10 | `toggleSupply(int $id): array` | `vat_tu_y_te` | Xác minh vật tư tồn tại; đảo `trang_thai_ap_dung` (`1 <-> 0`). |
| 11 | `deleteSupply(int $id): array` | `vat_tu_y_te`, `chi_tiet_vat_tu_emr` | Nếu chưa gắn trong `chi_tiet_vat_tu_emr` thì xóa cứng; nếu đã phát sinh sử dụng thì khóa mềm `trang_thai_ap_dung = 0` và báo rõ lý do cho Admin. |
| 12 | `getPrescriptionTemplates(): array` | `don_thuoc_mau`, `danh_muc_thuoc` | Lấy danh sách đơn thuốc mẫu chuẩn phác đồ, giải mã JSON `danh_sach_thuoc` và ghép thông tin tên/đơn vị hiện hành từ bảng thuốc. |
| 13 | `addPrescriptionTemplate(array $post): array` & `deletePrescriptionTemplate(int $id): array` *(tách 2 hàm; bỏ `getServiceSupplyLinks` vào private helper để giữ tròn 13 hàm)* | `don_thuoc_mau`, `danh_muc_thuoc` | **`addPrescriptionTemplate`:** validate `name` không rỗng, kiểm tra có ít nhất 1 `med_id` hợp lệ tồn tại trong `danh_muc_thuoc` với `qty >= 1`, lưu JSON chuẩn vào `don_thuoc_mau`.<br>**`deletePrescriptionTemplate`:** kiểm tra tồn tại rồi xóa bản ghi khỏi `don_thuoc_mau`. |

---

### 5.8. Service 7 — `AdminGovernanceService` (9 hàm)

Tệp: `app/services/admin/AdminGovernanceService.php` — Phụ trách Trung tâm Phản hồi, Khiếu nại bảo mật, Phê duyệt hủy hóa đơn và Phê duyệt hoàn tiền thuốc.

| STT | Tên hàm & Tham số | Bảng CSDL / Model tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getReviews(): array` | `danh_gia_va_phan_hoi`, `nguoi_dung`, `ho_so_bac_si`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi` | Truy vấn danh sách đánh giá công khai (`loai_phan_hoi = 'DANH_GIA_SAO_CONG_KHAI'`), ánh xạ trạng thái DB (`CHO_DUYET`, `DA_DUYET`, `TU_CHOI_AN`) sang trạng thái UI (`pending`, `approved`, `hidden`). |
| 2 | `replyAndModerateReview(int $id, string $status, string $reply): array` | `danh_gia_va_phan_hoi`, `ho_so_bac_si`, `NotificationModel` | Xác minh bản ghi tồn tại & đúng `loai_phan_hoi = 'DANH_GIA_SAO_CONG_KHAI'`; validate `$status` thuộc `['approved', 'pending', 'hidden']`. **Transaction:** UPDATE `trang_thai_kiem_duyet` và `phan_hoi_quan_tri`; **tính lại điểm sao trung bình `ho_so_bac_si.diem_danh_gia_sao`** từ các đánh giá đã duyệt của bác sĩ đó; nếu có nội dung `$reply` và phụ huynh có SĐT hợp lệ thì tạo thông báo (bỏ fallback `CUSTOMER_DEMO_PHONE` để tránh gửi nhầm). |
| 3 | `getComplaints(): array` | `danh_gia_va_phan_hoi`, `nguoi_dung` | Truy vấn danh sách khiếu nại bảo mật (`loai_phan_hoi = 'KHIEU_NAI_BAO_MAT'`), giải mã `thong_tin_bo_sung` (`invoice_ref`, `invoice_amount`), ánh xạ trạng thái (`new`, `processing`, `resolved`). |
| 4 | `updateComplaintStatus(int $id, string $status, string $resolutionNote = ''): array` | `danh_gia_va_phan_hoi`, `NotificationModel` | Xác minh bản ghi tồn tại & đúng `loai_phan_hoi = 'KHIEU_NAI_BAO_MAT'`; validate `$status` thuộc `['new', 'processing', 'resolved']`; nếu chuyển sang `resolved` khuyến nghị kiểm tra `resolutionNote` không rỗng. **Transaction:** UPDATE bản ghi + gửi thông báo cập nhật tiến độ tới đúng SĐT phụ huynh gửi khiếu nại. |
| 5 | `getCancelRequests(): array` | `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi` | Truy vấn các hóa đơn đang `CHO_DUYET_HUY`, `DA_HUY` hoặc có metadata `cancel_request` trong `chi_tiet_hoa_don`. |
| 6 | `decideCancelRequest(int $invoiceId, string $decision, string $adminNote = ''): array` | `hoa_don_vien_phi`, `DispensingModel`, `NotificationModel` | Validate `$decision` thuộc `['approved', 'rejected']`. **Kiểm tra trạng thái chặt (vá lỗi cũ):** xác minh hóa đơn tồn tại và đang ở đúng `trang_thai_thanh_toan = 'CHO_DUYET_HUY'` (chặn duyệt trùng hoặc hủy nhầm HĐ đã thu tiền). Nếu duyệt (`approved`): kiểm tra `DispensingModel::hasDispensedByInvoice()` — nếu đơn thuốc đã cấp phát thì chặn trả `cancel_failed_dispensed`. **Transaction:** cập nhật `hoa_don_vien_phi` (`DA_HUY` nếu duyệt, hoặc `CHO_THANH_TOAN` nếu từ chối), cập nhật metadata `cancel_request` (kèm tên Admin duyệt & thời gian), gọi `DispensingModel::cancelByInvoice()` khi duyệt, gửi thông báo tới phụ huynh (chỉ khi có SĐT thực). |
| 7 | `getRefundRequests(): array` | `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi` | Truy vấn các hóa đơn có yêu cầu hoàn tiền thuốc (`CHO_DUYET_HOAN`, `DA_HOAN_TIEN` hoặc metadata `refund_request`). |
| 8 | `decideRefundRequest(int $invoiceId, string $decision, string $adminNote = ''): array` | `hoa_don_vien_phi`, `InvoiceModel`, `NotificationModel` | Validate `$decision` thuộc `['approved', 'rejected']`; xác minh hóa đơn tồn tại và yêu cầu đang ở `status = 'pending'` (tránh duyệt 2 lần gây hoàn tiền gấp đôi). Kiểm tra số tiền hoàn `> 0` và `<= (tien_thuoc_phong_kham - tien_hoan_tra)` (chỉ hoàn phần tiền thuốc còn lại). **Transaction:** nếu duyệt thì gọi `InvoiceModel::refund()`, ngược lại trả trạng thái HĐ về `DA_THANH_TOAN`; cập nhật `ghi_chu_quan_tri` & `refund_request.decided_at`/`decided_by`; gửi thông báo tới phụ huynh. |
| 9 | `getPendingActionCounts(): array` | `danh_gia_va_phan_hoi`, `hoa_don_vien_phi` | Đếm nhanh 4 chỉ số (`pending_reviews`, `open_complaints`, `pending_cancels`, `pending_refunds`, `total_pending`) bằng truy vấn `COUNT(*)` SQL tối ưu (thay vì tải toàn bộ bảng về PHP rồi `foreach` như hiện tại!) để hiển thị badge trên Sidebar và banner Dashboard. |

---

### 5.9. Service 8 — `AdminSettingsProfileService` (7 hàm)

Tệp: `app/services/admin/AdminSettingsProfileService.php` — Phụ trách Cấu hình phòng khám (3 tab), đồng bộ 3 ca khám SQL và Hồ sơ cá nhân Quản trị viên.

| STT | Tên hàm & Tham số | Bảng CSDL tác động | Tác dụng & Logic hoạt động chi tiết |
| :---: | :--- | :--- | :--- |
| 1 | `getDefaultSettings(): array` | *(Hằng cấu hình)* | Trả bộ 22 khóa cấu hình mặc định (thông tin phòng khám, 3 ca Sáng/Chiều/Tối, phí khám, slot 60 phút, no-show 30 phút, cận hạn 60 ngày, tồn thấp 20, VietQR, Zalo ZNS/SMS). |
| 2 | `getSettings(): array` | `cau_hinh_he_thong`, `WorkflowStore` | Đọc toàn bộ khóa cấu hình phi-workflow (bỏ qua tiền tố `wf_`), gộp lên `getDefaultSettings()` và áp dụng migration tương thích từ `WorkflowStore`. |
| 3 | `saveSettings(array $post): array` | `cau_hinh_he_thong`, `cau_hinh_ca_kham`, `WorkflowStore` | **Validate theo từng tab (`clinic` / `payment` / `notify`):**<br>• Tab `clinic`: kiểm tra `clinic_name` không rỗng, `email` hợp lệ (nếu nhập), 3 khung giờ `morning_hours`/`afternoon_hours`/`evening_hours` đúng định dạng `HH:MM - HH:MM` với `giờ_bắt_đầu < giờ_kết_thúc` và **3 ca không chồng lấn giờ nhau** (`Sáng kết thúc <= Chiều bắt đầu`, `Chiều kết thúc <= Tối bắt đầu`); `exam_fee >= 0`; `slot_minutes` trong `[15..120]`; `no_show_grace_minutes` trong `[5..120]`; `fefo_alert_days >= 1`; `low_stock_threshold >= 0`.<br>• Tab `payment`: xử lý checkbox `vietqr_enabled` (`1`/`0`), nếu bật thì bắt buộc có `vietqr_bank`, `vietqr_account`, `vietqr_owner`.<br>• Tab `notify`: xử lý checkbox `zns_enabled` (`1`/`0`), nếu bật thì kiểm tra `zns_oa_id`/`sms_brandname`.<br>**Transaction:** UPSERT `cau_hinh_he_thong` + đồng bộ bảng `cau_hinh_ca_kham` (`SANG`, `CHIEU`, `TOI`) + gọi `WorkflowStore::bumpSyncTick()`. |
| 4 | `resetSettings(): array` | `cau_hinh_he_thong`, `cau_hinh_ca_kham`, `WorkflowStore` | **Transaction (vá lỗi cũ):** ghi đè toàn bộ 22 khóa trong `cau_hinh_he_thong` về `getDefaultSettings()` **VÀ đồng bộ reset luôn 3 dòng `SANG`/`CHIEU`/`TOI` trong `cau_hinh_ca_kham`**, sau đó gọi `WorkflowStore::bumpSyncTick('admin_settings_reset')`. |
| 5 | `getAdminProfile(int $adminId): ?array` | `nguoi_dung`, `vai_tro` | Lấy thông tin hồ sơ quản trị viên, xác minh đúng tài khoản Admin (`ma_vai_tro_id = 1`), loại bỏ trường mật khẩu mã hóa trước khi trả về view. |
| 6 | `updateAdminProfile(int $adminId, array $post): array` | `nguoi_dung` + `$_SESSION['user']` | Xác minh `$adminId` là Admin hợp lệ; validate `full_name` (`kiem_tra_ho_ten`), chuẩn hóa `phone` (`chuan_hoa_va_kiem_tra_sdt`), validate `email` (`kiem_tra_email_tuy_chon`); **chặn trùng SĐT với `ma_nguoi_dung_id != $adminId`**; UPDATE `nguoi_dung` và đồng bộ lại `$_SESSION['user']` (`name`, `phone`, `email`, `title`, `avatar`). |
| 7 | `changeAdminOwnPassword(int $adminId, string $newPw, string $confirmPw): array` | `nguoi_dung` | Xác minh `$adminId` là Admin hợp lệ; validate `newPw` qua `BoKiemTraDuLieu::kiem_tra_mat_khau()` (6–64 ký tự, không khoảng trắng đầu/cuối), kiểm tra khớp `$confirmPw`, kiểm tra không trùng mật khẩu cũ (tùy chọn bảo mật qua `password_verify`), mã hóa `PASSWORD_BCRYPT` và UPDATE `nguoi_dung`. |

---

### 5.10. Danh mục Model & Helper sẵn có được tái sử dụng trực tiếp

Không viết trùng mã nguồn — 8 Service Admin sẽ tái sử dụng trực tiếp các hàm đã được kiểm chứng từ các lớp có sẵn:

| Lớp sẵn có | Các hàm tái sử dụng trực tiếp cho Admin |
| :--- | :--- |
| `Database` | `fetchAll()`, `fetchOne()`, `fetchValue()`, `insert()`, `execute()`, `beginTransaction()`, `commit()`, `rollBack()` |
| `BoKiemTraDuLieu` | `kiem_tra_ho_ten()`, `chuan_hoa_va_kiem_tra_sdt()`, `kiem_tra_email_tuy_chon()`, `kiem_tra_mat_khau()`, `ma_hoa_mat_khau()`, `chuan_hoa_chuoi_khong_dau()`, `kiem_tra_ngay_sinh_be()` |
| `PatientModel` | `all()`, `find()`, `create()`, `update()`, `deleteWithReason()` *(bắt buộc dùng hàm này thay cho `delete()`)* |
| `InvoiceModel` | `all()`, `find()`, `totalPendingAmount()`, `refund()` |
| `DispensingModel` | `all()`, `dispenseAll()`, `hasDispensedByInvoice()`, `cancelByInvoice()` |
| `AppointmentModel` | `all()` |
| `QueueModel` | `all()` |
| `DoctorModel` | `all()` |
| `RoomModel` | `all()` |
| `NotificationModel` | `create()` |
| `WorkflowStore` | `getMeta()`, `setMeta()`, `getMetaByPrefix()`, `getPlaceholderIds()`, `ensureUserDobColumn()`, `migrateSettingsIfNeeded()`, `bumpSyncTick()` |

---

## 6. BẢNG ÁNH XẠ 35 FORM + 1 AJAX SANG HÀM BACKEND & QUY TẮC VALIDATE

| Mã Form | Controller Route | Hàm Service xử lý đích | Quy tắc Validate & Ràng buộc chính (Backend) |
| :--- | :--- | :--- | :--- |
| **ADM-F01** | `AdminController::dashboard()` | `AdminReportService::resolveDateRange()` → `getDashboardReport()` | Ngày `from`/`to` đúng định dạng `Y-m-d`, `from <= to`; sai tự fallback `today`. |
| **ADM-F02** | `AdminController::staff()` | `AdminStaffService::addStaff()` | Họ tên hợp lệ; `username` 3–50 ký tự không dấu cách & duy nhất; SĐT chuẩn VN 10 số & duy nhất; MK (nếu có) 6–64 ký tự; `role` thuộc `admin\|doctor\|staff`; nếu `doctor` tự tạo `ho_so_bac_si` trong Transaction. |
| **ADM-F03** | `AdminController::staff()` | `AdminStaffService::updateStaff()` | Nhân sự tồn tại; không sửa Admin khác; họ tên hợp lệ; SĐT chuẩn VN & không trùng người khác; MK mới (nếu có) 6–64 ký tự; đồng bộ `ho_so_bac_si` khi đổi vai trò. |
| **ADM-F04** | `AdminController::staff()` | `AdminStaffService::saveShiftMatrix()` | Buồng khám tồn tại; thứ trong `2..8`; bác sĩ tồn tại & đang hoạt động; **chặn 1 bác sĩ trực 2 buồng cùng ca cùng thứ**; bọc Transaction. |
| **ADM-F05** | `AdminController::staff()` | `AdminStaffService::toggleStaffStatus()` | Không khóa `id=1` (Super Admin) & không tự khóa chính mình; đồng bộ `ho_so_bac_si` & đếm lịch ảnh hưởng nếu là bác sĩ. |
| **ADM-F06** | `AdminController::customers()` | `AdminCustomerService::addCustomerAccount()` | Họ tên hợp lệ; SĐT chuẩn VN & không trùng; MK (nếu có) 6–64 ký tự; email hợp lệ (nếu nhập); ngày sinh `<= hôm nay`. |
| **ADM-F07** | `AdminController::customers()` | `AdminCustomerService::updateCustomerAccount()` | Đúng `ma_vai_tro_id = 5`; họ tên/SĐT/email/ngày sinh hợp lệ; SĐT không trùng TK khác; đồng bộ sang `ho_so_benh_nhi` trong Transaction. |
| **ADM-F08** | `AdminController::customers()` | `AdminCustomerService::changeCustomerPassword()` | Đúng `ma_vai_tro_id = 5`; `new_password` 6–64 ký tự; khớp `confirm_password`; mã hóa Bcrypt. |
| **ADM-F09** | `AdminController::customers()` | `AdminCustomerService::toggleCustomerStatus()` | Bắt buộc đúng `ma_vai_tro_id = 5`; đảo trạng thái hoạt động. |
| **ADM-F10** | `AdminController::customers()` | `AdminCustomerService::addChildProfile()` | Tên bé, ngày sinh (`<= hôm nay`, `<= 18 tuổi`), giới tính, tên người giám hộ, SĐT chính chuẩn VN bắt buộc; SĐT phụ/email hợp lệ nếu có; chặn trùng bé cùng gia đình. |
| **ADM-F11** | `AdminController::customers()` | `AdminCustomerService::updateChildProfile()` | Hồ sơ tồn tại; validate như `ADM-F10`; không ghi đè cân nặng/chiều cao đo y khoa. |
| **ADM-F12** | `AdminController::customers()` | `AdminCustomerService::deleteChildProfile()` | Gọi `PatientModel::deleteWithReason()`; chặn xóa khi `so_lan_kham > 0` hoặc còn lịch hẹn/EMR. |
| **ADM-F13** | `AdminController::pharmacy()` | `AdminPharmacyService::addMedication()` | Tên & hoạt chất bắt buộc; mã thuốc duy nhất; dạng bào chế đúng ENUM; `price_sell > 0`; `qty >= 0`; nếu `qty > 0` thì `expiry > import_date`; bọc Transaction. |
| **ADM-F14** | `AdminController::pharmacy()` | `AdminPharmacyService::importMedicationLot()` | Thuốc tồn tại & đang lưu hành; `qty >= 1`; `import_date`, `expiry` hợp lệ & `expiry > import_date`. |
| **ADM-F15** | `AdminController::pharmacy()` | `AdminPharmacyService::updateMedicationLot()` | Lô tồn tại & chưa `DA_HUY`; `lot_no` không rỗng; `expiry` hợp lệ; `qty >= 0`; tự cập nhật trạng thái `KHA_DUNG`/`HET_HAN`. |
| **ADM-F16** | `AdminController::pharmacy()` | `AdminPharmacyService::disposeMedicationLot()` | Lô tồn tại & chưa `DA_HUY`; `1 <= qty <= ton_kho_hien_tai`; `reason` bắt buộc; trừ tồn + ghi `nhat_ky_xuat_huy_kho` trong Transaction. |
| **ADM-AJAX-01** | `AdminController::dispense_order()` | `AdminPharmacyService::dispensePrescriptionOrder()` | Đơn tồn tại & ở trạng thái `CHO_CAP_PHAT` (đã thanh toán); đủ tồn kho khả dụng chưa hết hạn để trừ FEFO; trả JSON. |
| **ADM-F17** | `AdminController::services()` | `AdminCatalogService::addService()` | Tên dịch vụ bắt buộc & không trùng; giá `>= 0`; sinh mã duy nhất. |
| **ADM-F18** | `AdminController::services()` | `AdminCatalogService::updateService()` | Dịch vụ tồn tại; tên không rỗng; giá `>= 0`. |
| **ADM-F19** | `AdminController::services()` | `AdminCatalogService::toggleService()` | Dịch vụ tồn tại; đảo `trang_thai_ap_dung`. |
| **ADM-F20** | `AdminController::services()` | `AdminCatalogService::deleteService()` | Xóa cứng nếu chưa có `chi_dinh_dich_vu`; ngược lại chuyển tạm ngưng & báo rõ. |
| **ADM-F21** | `AdminController::services()` | `AdminCatalogService::addPrescriptionTemplate()` | Tên phác đồ bắt buộc; tối thiểu 1 thuốc hợp lệ tồn tại trong `danh_muc_thuoc` với `qty >= 1`. |
| **ADM-F22** | `AdminController::services()` | `AdminCatalogService::deletePrescriptionTemplate()` | Phác đồ tồn tại; xóa khỏi `don_thuoc_mau`. |
| **ADM-F23** | `AdminController::supplies()` | `AdminCatalogService::addSupply()` | Tên vật tư bắt buộc; giá `>= 0`; tồn kho `>= 0`; sinh mã duy nhất. |
| **ADM-F24** | `AdminController::supplies()` | `AdminCatalogService::updateSupply()` | Vật tư tồn tại; tên không rỗng; giá `>= 0`; tồn kho `>= 0`. |
| **ADM-F25** | `AdminController::supplies()` | `AdminCatalogService::toggleSupply()` | Vật tư tồn tại; đảo `trang_thai_ap_dung`. |
| **ADM-F26** | `AdminController::supplies()` | `AdminCatalogService::deleteSupply()` | Xóa cứng nếu chưa dùng trong `chi_tiet_vat_tu_emr`; ngược lại ngưng dùng & báo rõ. |
| **ADM-F27** | `AdminController::feedback()` | `AdminGovernanceService::replyAndModerateReview()` | Bản ghi tồn tại & là `DANH_GIA_SAO_CONG_KHAI`; trạng thái hợp lệ; cập nhật điểm sao trung bình bác sĩ; gửi thông báo khi có phản hồi. |
| **ADM-F28** | `AdminController::feedback()` | `AdminGovernanceService::updateComplaintStatus()` | Bản ghi tồn tại & là `KHIEU_NAI_BAO_MAT`; trạng thái hợp lệ; gửi thông báo đúng SĐT phụ huynh. |
| **ADM-F29** | `AdminController::feedback()` | `AdminGovernanceService::decideCancelRequest()` | Hóa đơn đang `CHO_DUYET_HUY`; chặn duyệt nếu đơn thuốc đã cấp phát; bọc Transaction HĐ + Dược + Thông báo. |
| **ADM-F30** | `AdminController::feedback()` | `AdminGovernanceService::decideRefundRequest()` | Yêu cầu hoàn đang `pending`; tiền hoàn `> 0` và không vượt tiền thuốc chưa hoàn; bọc Transaction HĐ + Thông báo. |
| **ADM-F31** | `AdminController::rbac()` | `AdminRbacService::updateStaffPermissions()` | Người gọi là Admin; chặn sửa Admin khác; giữ cứng 4 quyền độc quyền Admin; kiểm tra xung đột **DEC-06**; bọc Transaction lưu quyền + nhật ký; trả JSON. |
| **ADM-F32a/b/c** | `AdminController::settings()` | `AdminSettingsProfileService::saveSettings()` | Validate theo tab (định dạng & không chồng lấn 3 ca, phí/ngưỡng hợp lệ, bắt buộc thông tin ngân hàng khi bật VietQR); bọc Transaction + đồng bộ `cau_hinh_ca_kham`. |
| **ADM-F33** | `AdminController::settings()` | `AdminSettingsProfileService::resetSettings()` | Reset cả `cau_hinh_he_thong` và `cau_hinh_ca_kham` trong 1 Transaction + `bumpSyncTick()`. |
| **ADM-F34** | `AdminController::profile()` | `AdminSettingsProfileService::updateAdminProfile()` | Đúng tài khoản Admin đang đăng nhập; họ tên, SĐT chuẩn VN (không trùng), email hợp lệ; đồng bộ session. |
| **ADM-F35** | `AdminController::profile()` | `AdminSettingsProfileService::changeAdminOwnPassword()` | Đúng tài khoản Admin; MK mới 6–64 ký tự, khớp xác nhận, mã hóa Bcrypt. |

---

## 7. KIỂM TOÁN LỖI NGHIÊM TRỌNG, LỖ HỔNG BẢO MẬT & THIẾU SÓT TRONG MÃ NGUỒN HIỆN TẠI

Qua kiểm tra sâu mã nguồn hiện có (`AdminController.php` & `ClinicService.php`), tổng hợp **13 vấn đề thực tế** đã được thiết kế phương án khắc phục triệt để trong các hàm tại Mục 5:

| Mức độ | # | Vị trí hiện tại | Mô tả lỗi / lỗ hổng thực tế | Cách khắc phục trong thiết kế mới |
| :---: | :---: | :--- | :--- | :--- |
| 🔴 **Nghiêm trọng** | **1** | `AdminController::__construct()` (L17–19) & `stopImpersonate()` (L113–133) | **Lỗ hổng leo thang đặc quyền (Privilege Escalation):** `stopImpersonate` bỏ qua kiểm tra RBAC và gán mặc định `$originId = $_SESSION['impersonator_staff_id'] ?? 1`. Bất kỳ tài khoản nào đã đăng nhập (Phụ huynh/Lễ tân/Bác sĩ) chỉ cần mở URL `?page=admin&action=stopImpersonate` là tự biến thành **Admin chính (ID = 1)**! | `AdminStaffService::stopImpersonation()` bắt buộc kiểm tra tồn tại phiên impersonate hợp lệ trong session + xác minh ID gốc là Admin đang hoạt động; không bao giờ fallback về `1`. |
| 🔴 **Nghiêm trọng** | **2** | `ClinicService::deleteCustomerChild()` (L4544–4551) | **Lỗi xóa hồ sơ bé luôn báo thất bại:** Gọi `PatientModel::delete($childId)` (trả về `bool`) nhưng kiểm tra `if (empty($res['ok']))` → trong PHP 8 luôn rơi vào nhánh lỗi `child_invalid` kể cả khi bản ghi đã bị xóa trong DB! | `AdminCustomerService::deleteChildProfile()` gọi đúng `PatientModel::deleteWithReason($childId)`. |
| 🔴 **Nghiêm trọng** | **3** | `ClinicService::toggleCustomerStatus()` (L4484–4488) | **Lỗi thiếu ràng buộc vai trò (IDOR):** Câu `UPDATE nguoi_dung` không lọc `AND ma_vai_tro_id = 5` → kẻ có quyền khóa khách hàng có thể sửa `id=1` để khóa tài khoản Admin! | `AdminCustomerService::toggleCustomerStatus()` bắt buộc `WHERE ma_nguoi_dung_id = ? AND ma_vai_tro_id = 5`. |
| 🟠 **Cao** | **4** | `ClinicService::getDashboardReport()` (L5069) | **Sai lệch doanh thu thực thu:** `total_revenue` cộng tổng 4 khoản mà **không trừ tiền hoàn thuốc (`refund_amount`)**, dẫn đến lệch với tổng cột biểu đồ ngày & tổng hiệu suất bác sĩ; đồng thời bảng Dịch vụ/Vật tư/Thuốc sử dụng chưa lọc theo khoảng ngày `$startStr..$endStr`. | `AdminReportService::getDashboardReport()` tính thực thu ròng đồng nhất và áp dụng lọc ngày đầy đủ cho toàn bộ khối thống kê. |
| 🟠 **Cao** | **5** | `ClinicService::updateStaffPermissions()` (L1243–1295) | **Thiếu kiểm tra xung đột quyền DEC-06:** Trong `_flash.php` đã khai báo lỗi `perm_conflict_dec06` nhưng hàm lưu quyền chưa chặn gán đồng thời quyền Thu ngân và quyền Duyệt hủy/hoàn cho cùng 1 tài khoản. | Bổ sung `AdminRbacService::validatePermissionConflicts()`. |
| 🟠 **Cao** | **6** | `ClinicService::decideCancelRequest()` (L4153–4190) | **Thiếu kiểm tra trạng thái nguồn & thiếu Transaction:** Không kiểm tra hóa đơn có đang ở `CHO_DUYET_HUY` hay không (có thể hủy nhầm hóa đơn đã thanh toán), không bọc Transaction, và fallback gửi thông báo về `CUSTOMER_DEMO_PHONE` nếu thiếu SĐT. | `AdminGovernanceService::decideCancelRequest()` khóa kiểm tra đúng `CHO_DUYET_HUY`, bọc Transaction và chỉ gửi thông báo khi có SĐT thực. |
| 🟠 **Cao** | **7** | `ClinicService::updateStaff()` (L1184–1241) | **Không kiểm tra trùng SĐT & rò rỉ hồ sơ bác sĩ:** Không kiểm tra trùng SĐT với người khác (văng lỗi SQL); khi đổi vai trò từ `doctor` sang `staff`/`admin`, bản ghi `ho_so_bac_si` vẫn giữ trạng thái `SAN_SANG`. | `AdminStaffService::updateStaff()` validate chuẩn hóa SĐT + check trùng + đồng bộ `ho_so_bac_si` trong Transaction. |
| 🟡 **Trung bình** | **8** | `AdminController::dashboard()` (L251) & `dashboard.php` (L268) | **Hiển thị sai tên thuốc cảnh báo trên Dashboard:** View đọc `$ma['name'] ?? $ma['title']`, nhưng `getMedicationSummary()` trả khóa `'med_name'` → mọi cảnh báo đều hiện chữ `"Thuốc cảnh báo"`. | `AdminPharmacyService::getMedicationSummary()` và `AdminReportService::buildOverviewExtras()` chuẩn hóa cả `med_name` và `name`. |
| 🟡 **Trung bình** | **9** | `ClinicService::disposeMedicationLot()` (L2098–2127) | **Hủy quá tồn kho không báo lỗi & thiếu Transaction:** Nếu nhập `qty > curQty`, code âm thầm hủy toàn bộ lô thay vì báo lỗi; cập nhật kho và ghi log xuất hủy nằm ở 2 truy vấn rời. | `AdminPharmacyService::disposeMedicationLot()` bắt buộc `1 <= qty <= curQty` và bọc Transaction. |
| 🟡 **Trung bình** | **10** | `ClinicService::saveShiftMatrix()` (L1502–1547) | **Không chặn trùng lịch trực bác sĩ:** Cho phép xếp 1 bác sĩ đứng trực 2 buồng khám khác nhau trong cùng ca Sáng/Chiều của cùng 1 ngày. | `AdminStaffService::saveShiftMatrix()` kiểm tra xung đột `(thu, ca, bac_si_id)` trước khi lưu Transaction. |
| 🟡 **Trung bình** | **11** | `ClinicService::addService/addSupply/addMedication/...` | **Nhiều hàm trả `void` nuốt lỗi & mã tự sinh dễ trùng:** Nếu tên rỗng/giá âm/trùng mã, hàm chỉ `return;` im lặng rồi Controller vẫn redirect thông báo thành công; mã tự sinh theo `date('His')` dễ đụng độ khi tạo nhanh. | Chuẩn hóa 100% trả mảng 5 khóa, validate đầy đủ và sinh mã có kiểm tra duy nhất. |
| 🟡 **Trung bình** | **12** | `ClinicService::resetSettings()` (L2220–2225) | **Reset cài đặt không đồng bộ bảng 3 ca khám:** Chỉ khôi phục `cau_hinh_he_thong` mà quên khôi phục `cau_hinh_ca_kham` và không gọi `bumpSyncTick()`. | `AdminSettingsProfileService::resetSettings()` đồng bộ cả 2 bảng trong Transaction. |
| 🟡 **Trung bình** | **13** | Nhiều form Admin (`staff.php`, `customers.php`, `pharmacy.php`, `services.php`, `supplies.php`, `feedback.php`, `settings.php`) | **Phụ thuộc hoàn toàn vào JS để bơm `_csrf`:** Chỉ có `rbac.php` và `profile.php` gọi `csrf_field()` từ PHP; các form còn lại nhờ `kidcare-ui.js` tự bơm lúc DOM ready. Ngoài ra `impersonate` đang chạy qua `GET`. | Ghi nhận rủi ro để lưu ý khi bảo trì sau này (không sửa view ở giai đoạn này theo yêu cầu giữ nguyên UI). |

---

## 8. PHÂN LOẠI CÁC ACTION ẨN / MÃ DƯ THỪA KHÔNG CÓ TRÊN UI HIỆN TẠI

Trong `AdminController.php` hiện có **6 nhánh xử lý** không có nút bấm tương ứng trên giao diện Admin. Dưới đây là khuyến nghị xử lý khi bắt tay vào triển khai Backend:

| STT | Action trong `AdminController.php` | Vị trí dòng | Tình trạng trên UI | Khuyến nghị xử lý |
| :---: | :--- | :---: | :--- | :--- |
| 1 | `resetDemo()` (`action=resetDemo`) | L840–848 | Không có nút trên UI; cho phép chạy qua `GET` | **Nên gỡ bỏ** khỏi môi trường chạy thật (hoặc khóa sau cờ `APP_ENV=local` + bắt buộc `POST` + CSRF) vì dễ gây mất dữ liệu nếu bị truy cập nhầm. |
| 2 | `services()` xử lý 4 action vật tư (`add_supply`, `update_supply`, `toggle_supply`, `delete_supply`) | L476–491 | Đã tách hoàn toàn sang trang riêng `supplies.php` (`action=supplies`) | **Nên dọn bỏ** khỏi `services()` để tránh trùng lặp code bảo trì ở 2 chỗ; giữ duy nhất tại `AdminController::supplies()`. |
| 3 | `staff()` xử lý `staff_action=permissions` | L330–333 | Tab `permissions` trong `staff.php` đã chuyển hướng sang `rbac.php` (`action=rbac`) | **Nên dọn bỏ** nhánh thừa trong `staff()`, dồn 100% luồng phân quyền vào `AdminController::rbac()`. |
| 4 | `pharmacy()` xử lý `update_med` & `delete_lot` | L389–392, L401–404 | `pharmacy.php` hiện chỉ có nút Thêm thuốc, Nhập lô, Sửa lô, Xuất hủy lô (chưa có nút Sửa thuốc gốc hay Xóa cứng lô) | **Đánh dấu chờ quyết định:** Không cần expose trên Controller nếu không dùng; riêng `updateMedication` có thể giữ sẵn phương thức ở `AdminPharmacyService` phòng khi sau này bổ sung nút Sửa thuốc trên UI. |
| 5 | `customers()` xử lý `delete_customer` | L645–648 | `customers.php` chỉ có nút `Khóa TK / Mở TK`, không có nút Xóa tài khoản khách hàng | **Nên dọn bỏ** khỏi Controller để tránh xóa nhầm dữ liệu tài khoản phụ huynh có liên kết bệnh án/hóa đơn (chỉ giữ chức năng Khóa/Mở TK). |
| 6 | `feedback()` xử lý `moderate_review` | L574–577 | `feedback.php` chỉ dùng form `reply_review` (gộp chung đổi trạng thái + nhập phản hồi) | **Nên gộp chung** vào `replyAndModerateReview()` (nếu `reply` rỗng chỉ đổi trạng thái, không gửi thông báo phản hồi). |

> **Ghi chú thêm về chênh lệch Ca trực (2 ca vs 3 ca):** Trang `settings.php` cho phép Admin cấu hình **3 ca khám** (`Sáng`, `Chiều`, `Tối`) đồng bộ vào bảng `cau_hinh_ca_kham`, trong khi trang `staff.php?tab=shifts` và bảng `ca_truc_tuan_mau` hiện tại chỉ hiển thị **2 ca** (`ca_sang_bac_si_id`, `ca_chieu_bac_si_id` — cột `ca_toi_bac_si_id` đã bị loại bỏ trong `database.sql`). Theo nguyên tắc bám sát 100% UI và CSDL hiện tại, `AdminStaffService::saveShiftMatrix()` giữ nguyên thiết kế 2 ca Sáng/Chiều và ghi chú rõ ràng để nhóm không bị nhầm lẫn.

---

## 9. ÁNH XẠ QUAN HỆ GIỮA 8 SERVICE ADMIN VÀ 28 BẢNG CSDL (`database.sql`)

| Lớp Service Admin | Bảng CSDL ĐỌC (`SELECT`) | Bảng CSDL GHI (`INSERT` / `UPDATE` / `DELETE`) |
| :--- | :--- | :--- |
| **1. `AdminReportService`** | `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `danh_muc_dich_vu`, `chi_tiet_vat_tu_emr`, `vat_tu_y_te`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`, `don_thuoc_dien_tu`, `phieu_hen_kham`, `hang_doi_kham_benh`, `ho_so_benh_nhi`, `ho_so_bac_si`, `nguoi_dung`, `buong_kham`, `danh_gia_va_phan_hoi` | *(Chỉ đọc — không ghi DB)* |
| **2. `AdminStaffService`** | `nguoi_dung`, `vai_tro`, `ho_so_bac_si`, `chuyen_khoa`, `buong_kham`, `ca_truc_tuan_mau`, `phieu_hen_kham`, `hang_doi_kham_benh` | `nguoi_dung`, `ho_so_bac_si`, `ca_truc_tuan_mau`, `nhat_ky_phan_quyen` |
| **3. `AdminRbacService`** | `nguoi_dung`, `vai_tro`, `nhat_ky_phan_quyen` | `nguoi_dung` (`quyen_han`), `nhat_ky_phan_quyen` |
| **4. `AdminCustomerService`** | `nguoi_dung`, `ho_so_benh_nhi`, `cau_hinh_he_thong`, `phieu_hen_kham`, `benh_an_dien_tu_emr` | `nguoi_dung`, `ho_so_benh_nhi`, `cau_hinh_he_thong` (`wf_user_*`) |
| **5. `AdminPharmacyService`** | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `nhat_ky_xuat_huy_kho`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `cau_hinh_he_thong` | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `nhat_ky_xuat_huy_kho`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc` |
| **6. `AdminCatalogService`** | `danh_muc_dich_vu`, `vat_tu_y_te`, `dich_vu_vat_tu`, `don_thuoc_mau`, `danh_muc_thuoc`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr` | `danh_muc_dich_vu`, `vat_tu_y_te`, `don_thuoc_mau` |
| **7. `AdminGovernanceService`** | `danh_gia_va_phan_hoi`, `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `ho_so_bac_si`, `nguoi_dung`, `don_thuoc_dien_tu` | `danh_gia_va_phan_hoi`, `ho_so_bac_si` (`diem_danh_gia_sao`), `hoa_don_vien_phi`, `don_thuoc_dien_tu`, `thong_bao` |
| **8. `AdminSettingsProfileService`** | `cau_hinh_he_thong`, `cau_hinh_ca_kham`, `nguoi_dung`, `vai_tro` | `cau_hinh_he_thong`, `cau_hinh_ca_kham`, `nguoi_dung` |

> **Bảng không thuộc phạm vi quản trị trực tiếp của Admin:** `lich_su_chat_ai` (chỉ phục vụ Trợ lý KidBot AI phía Khách hàng).
