# 🛠️ TÀI LIỆU KHẢO SÁT CHỨC NĂNG, BIỂU MẪU & THIẾT KẾ BACKEND — VAI TRÒ NHÂN VIÊN

> **Dự án:** Hệ thống Quản lý Phòng khám Chuyên khoa Nhi Thông minh **KidCare**  
> **Phạm vi khảo sát:** Toàn bộ **5 phân hệ vận hành** của khối Nhân viên (`LE_TAN` — Lễ tân & Thu ngân, `DUOC_SI` — Dược sĩ Quầy thuốc) + đối chiếu tách biệt các thành phần cũ (legacy/redirect).  
> **Cơ sở khảo sát thực tế (Read-Only Audit):** `index.php`, `database.sql` (28 bảng chuẩn), `app/config/config.php`, `app/views/layouts/dashboard.php`, `app/controllers/StaffController.php`, `app/controllers/AdminController.php` (phân hệ Dược), toàn bộ 12 file trong `app/views/staff/`, `app/views/admin/pharmacy.php`, `public/js/kidcare-ui.js`, và các Model/Helper liên quan (`AppointmentModel`, `QueueModel`, `PatientModel`, `InvoiceModel`, `DispensingModel`, `MedicationModel`, `DoctorModel`, `RoomModel`, `AttendanceModel`, `WorkflowStore`, `ClinicService`, `BoKiemTraDuLieu`).  
> **Định hướng thiết kế:** Chuẩn hóa kiến trúc **PHP 8.x MVC** bám sát 100% schema **28 bảng `database.sql`**, phân tầng rõ `Router → Middleware (Auth/CSRF/RBAC) → Controller → Service/Model → Helper/PDO`, **chưa sinh mã nguồn triển khai**.

---

## 📊 TÓM TẮT ĐIỀU HÀNH (EXECUTIVE SUMMARY)

| Chỉ số khảo sát / thiết kế | Số lượng thực tế hiện tại | Ghi chú chuẩn hóa |
| :--- | :---: | :--- |
| **Nhóm vai trò Nhân viên trong `vai_tro`** | **2 vai trò** | `LE_TAN` (ID=3, 20 quyền con) & `DUOC_SI` (ID=4, 7 quyền con) |
| **Tổng quyền hạn RBAC khối Nhân viên** | **20 quyền con** / 6 nhóm | `stf_dashboard` (1), `stf_reception` (3), `stf_appointments` (4), `stf_cashier` (4), `stf_services_supplies` (2), `adm_pharmacy` (6) |
| **Phân hệ vận hành đang hoạt động** | **5 phân hệ** (7 màn hình/route) | 6 view trong `app/views/staff/` + 1 view dùng chung `app/views/admin/pharmacy.php` |
| **Tổng số Chức năng đang hoạt động** | **42 chức năng** | Tổng quan (6) · Lịch khám/Tiếp nhận (19) · Hóa đơn/Thu ngân (7) · Dịch vụ & Vật tư (3) · Kho Dược FEFO (7) |
| **Biểu mẫu Nhóm A (Ghi dữ liệu POST/AJAX)** | **21 biểu mẫu** *(20 nghiệp vụ độc lập)* | **17 thẻ `<form>` vật lý** (`#ip-form` & `#lt08-form` dùng chung 1 API) + **4 Modal/Popup/Prompt JS** |
| **Biểu mẫu Nhóm B (Tra cứu & Bộ lọc)** | **8 cụm** | **2 cụm tra cứu gọi Server** (gồm **1 thẻ `<form>`** LT-05) + **6 thanh lọc Client-side** |
| **Tổng số thẻ `<form>` vật lý đang chạy** | **18 thẻ `<form>`** | 17 form ghi dữ liệu + 1 form tra cứu LT-05 *(tính form `restock_supply` là 1 mẫu lặp theo dòng)* |
| **Thao tác 1-click POST (không có ô nhập)** | **5 thao tác** | `mark_arrived`, `mark_no_show`, `walkin_no_show_recheck`, `invoice_pay` (billing), `dispense_order` |
| **View / Endpoint cũ (Legacy & Orphaned)** | **3 view chết + 26 action dư/redirect** | 3 file view không bao giờ render (`queue.php`, `scheduling.php`, `dispensing.php`), 4 action redirect, 22 JSON endpoint không được UI đang chạy gọi |
| **Tổng số Hàm Backend thiết kế chuẩn hóa** | **62 hàm chuẩn hóa** | Tầng Controller: **31 action** · Tầng Service/Model chuyên trách: **23 hàm** · Tầng Guard/Helper lõi: **8 nhóm/hàm** *(gọn hơn ~40% so với hiện trạng phân mảnh)* |

---

## 🧭 PHẦN 1: THỐNG KÊ CHI TIẾT CHỨC NĂNG HIỆN TẠI CỦA VAI TRÒ NHÂN VIÊN

### 1.1. Ma trận Phân quyền RBAC & Phạm vi truy cập (`database.sql` + `ClinicService.php` + `dashboard.php`)

Khối Nhân viên sử dụng chung layout `app/views/layouts/dashboard.php` với cơ chế ẩn/hiện menu theo quyền (`ClinicService::hasPermission`) và khóa nút UI bằng thuộc tính `data-kc-locked-perm` kết hợp chặn cứng phía Server (`requirePerm`).

| STT | Nhóm quyền (`Group`) | Các khóa quyền con (`Permission Keys`) | `LE_TAN` (`lannguyen`) | `DUOC_SI` (`hoale`) | Route truy cập chính |
| :---: | :--- | :--- | :---: | :---: | :--- |
| 1 | **Tổng quan** | `stf_dashboard` | ✅ | ✅ | `index.php?page=staff&action=dashboard` |
| 2 | **Tiếp nhận & Hàng chờ** | `stf_reception_view`, `stf_reception_checkin`, `stf_reception_queue_ops` | ✅ | ❌ | `staff&action=reception`, `staff&action=new_visit` |
| 3 | **Quản lý Lịch hẹn** | `stf_appointments_view`, `stf_appointments_create`, `stf_appointments_edit`, `stf_appointments_cancel` | ✅ | ❌ | `staff&action=appointments` |
| 4 | **Thu ngân & Hóa đơn** | `stf_cashier_view`, `stf_cashier_create`, `stf_cashier_pay`, `stf_cashier_cancel_refund` | ✅ | ❌ | `staff&action=billing` (+ popup trên `reception`) |
| 5 | **Dịch vụ & Vật tư** | `stf_services_supplies_view`, `stf_services_supplies_restock` | ✅ | ❌ | `staff&action=services_supplies` |
| 6 | **Kho Dược & Cấp phát** | `adm_pharmacy_view`, `adm_pharmacy_add`, `adm_pharmacy_import`, `adm_pharmacy_edit`, `adm_pharmacy_dispose`, `adm_pharmacy_dispense` | ✅ | ✅ | `admin&action=pharmacy` *(dùng chung với Admin)* |

---

### 1.2. Danh mục 42 Chức năng đang hoạt động theo 5 Phân hệ

#### 🏥 Phân hệ 1: Trang Tổng quan Nhân viên (`app/views/staff/dashboard.php` — 6 chức năng)
1. **Hiển thị 5 thẻ KPI vận hành trong ngày:** Đang chờ vào khám, Đang khám tại buồng, Đã khám xong, Hóa đơn chờ thu (kèm link nhanh sang Thu ngân), Đơn chờ cấp thuốc (kèm link sang Kho Dược nếu có quyền `adm_pharmacy`).
2. **Toàn cảnh 7 trạng thái danh sách khám & thống kê lịch hẹn hôm nay:** Phân rã số ca theo 7 trạng thái thực (`Chưa đến`, `Chờ khám`, `Đang khám`, `Chờ TT`, `Đã TT`, `Hủy lượt`, `Vắng mặt`) + Tổng lịch hẹn hôm nay, Số lịch chưa có lịch sử khám, Số lịch đã hủy.
3. **Giám sát trạng thái Buồng khám:** Hiển thị mã buồng, tên buồng, bác sĩ trực, số bé đang chờ và trạng thái vận hành (`Sẵn sàng` / `Đang khám` / `Tạm nghỉ`).
4. **Hóa đơn chờ thu ngân & Doanh thu trong ca:** Liệt kê top 5 hóa đơn `pending` cần thu gấp và tổng doanh thu thực thu hôm nay (đã trừ `refund_amount`), tách rõ **Tiền mặt** vs **VietQR**.
5. **Lịch hẹn hôm nay chưa tiếp nhận & Cảnh báo tồn kho thấp:** Liệt kê top 5 lịch hẹn `chua_den` kèm nút chuyển thẳng sang trang Tiếp nhận theo SĐT; hiển thị top 5 thuốc tồn thấp và top 5 vật tư y tế có tồn kho `<= 25`.
6. **Danh sách khám sắp vào (Top 8):** Liệt kê tối đa 8 bé đang `waiting` sắp xếp theo giờ ước tính (`AVG_EXAM_MINUTES = 15` phút/ca), kèm lối tắt "Tiếp nhận ca mới" và "Chi tiết Danh sách khám".

#### 📋 Phân hệ 2: Quản lý Lịch khám (3 màn hình — 19 chức năng)

**Màn hình 2A — Danh sách khám hôm nay (`app/views/staff/reception.php` — 10 chức năng):**
7. **Phân nhóm 5 tab trạng thái hợp nhất & phân trang:** Hợp nhất dữ liệu từ `hang_doi_kham_benh` + `phieu_hen_kham` hôm nay + danh sách `khach_vang_mat` (khử trùng lặp theo ID lịch hẹn), chia 5 mục (`Tất cả`, `Chờ / Đang khám`, `Chưa đến`, `Thanh toán`, `Đã hủy`), phân trang 15 dòng/trang.
8. **Tìm kiếm không dấu & lọc đa chiều:** Tìm nhanh theo tên bé, phụ huynh, SĐT, bác sĩ, triệu chứng; lọc theo Bác sĩ, Phòng khám, Ca khám (`morning`/`afternoon`/`evening`), và dropdown Trạng thái con tự đổi theo tab.
9. **Tiếp nhận khách có lịch hẹn hôm nay (`Tiếp nhận`):** Gọi `mark_arrived` kiểm tra tình trạng hồ sơ bé & sinh hiệu để tự động mở Modal LT-08 (nếu thiếu thông tin cố định) hoặc Modal LT-09 (nếu đã đủ hồ sơ).
10. **Hoàn thiện tiếp ca thiếu thông tin (`Bổ sung hồ sơ bé` / `Đo chỉ số khám`):** Tải dữ liệu hồ sơ qua `patient_profile` và mở tiếp đúng bước còn thiếu.
11. **Xem / Sửa nhanh hồ sơ cố định khi bấm vào dòng:** Click bất kỳ dòng bệnh nhi nào trên bảng (trừ nút/input) sẽ mở Modal LT-08 ở chế độ `edit` để chỉnh sửa thông tin cố định của bé & phụ huynh.
12. **Điều chuyển Bác sĩ / Buồng khám (`Đổi BS`):** Cho phép đổi 1 hoặc nhiều bác sĩ đang trực (có tìm kiếm BS trong modal và hiển thị số ca đang chờ) khi ca ở trạng thái `Chờ khám`; **khóa cứng** khi bác sĩ đã chuyển `Đang khám`.
13. **Hủy lượt khám đang chờ (`Hủy lượt`):** Chuyển ca sang `Đã hủy lượt` kèm lý do và đặt `hien_thi_ben_bac_si = 0` để khóa & ẩn ngay trên màn hình Bác sĩ; đồng bộ trạng thái lịch hẹn.
14. **Đánh dấu Vắng mặt & Tiếp nhận lại:** Chuyển lịch `Chưa đến` sang `Khách vắng mặt` (`mark_no_show`), hoặc khôi phục lịch `Khách vắng mặt` quay lại tiếp nhận hôm nay (`walkin_no_show_recheck`).
15. **Thu ngân thanh toán & In phiếu ngay tại quầy Lễ tân:** Bấm `Thanh toán` / `Xem hóa đơn` mở Popup lớn gồm Danh mục thuốc đầy đủ (có thể tích thêm thuốc ngoài đơn/sửa số lượng) + Tóm tắt tiền khám (hỗ trợ bóc tách nhiều BS) + Dịch vụ CLS + Thanh toán Tiền mặt/VietQR + **In Hóa đơn & Đơn thuốc** (2 trang in tách biệt).
16. **Đồng bộ Real-time 2 chiều & Cảnh báo BS nghỉ ca:** Polling `sync_tick` mỗi 6 giây qua `KcSyncWatcher` (hiện banner tải lại an toàn, không làm mất dữ liệu đang nhập) + Banner cảnh báo khi có Bác sĩ tạm nghỉ còn ca mở.

**Màn hình 2B — Thêm ca khám mới & Tạo hồ sơ (`app/views/staff/new_visit.php`, `_create_visit_panel.php`, `_intake_modals.php` — 4 chức năng):**
17. **Tra cứu hồ sơ bệnh nhi & lịch hẹn hợp nhất (LT-05):** Live Search (debounce 180ms, giới hạn 15 kết quả) và nhấn Enter theo Tên bé (không dấu), Tên phụ huynh hoặc SĐT (chính/phụ, tự chuẩn hóa `+84`), hiển thị SĐT che giữa, badge lịch sử khám, lịch hôm nay và lịch khác ngày.
18. **Tạo mới / Sửa / Thêm bé mới vào hồ sơ cố định (LT-08):** Thu thập thông tin cố định Bé & Phụ huynh (1 ô `ghi_chu_ho_so` gộp dị ứng + bệnh nền, tuyệt đối không chứa Cân nặng/Chiều cao), hỗ trợ 3 chế độ (`new`, `edit`, `add_child`), tùy chọn **cấp kèm tài khoản Phụ huynh** (`tao_tai_khoan_phu_huynh = 1`), và chọn "Chỉ lưu hồ sơ" hoặc "Lưu & Đo chỉ số chờ khám".
19. **Xử lý khách đi nhầm ngày hẹn (LT-07):** Khi tra cứu phát hiện bé có lịch vào ngày khác, mở Modal chọn: (1) Đổi lịch về hôm nay & tiếp nhận ngay (`doi_hom_nay`), (2) Giữ nguyên lịch cũ (`giu_lich_cu`), hoặc (3) Chuyển sang Quản lý Lịch hẹn để dời ngày khác.
20. **Đo chỉ số sinh hiệu theo lượt khám & Xếp Chờ khám (LT-09):** Điểm hội tụ duy nhất đưa bé vào hàng chờ `CHO_KHAM`: xóa trắng sinh hiệu cũ, bắt buộc đo mới Cân nặng, Thân nhiệt, Triệu chứng (+ Chiều cao tùy chọn, Người đưa đi, SĐT người đưa đi, Ghi chú gửi BS), chọn 0/1/nhiều Bác sĩ (bỏ trống tự phân bổ BS khả dụng), đồng bộ Cân nặng/Chiều cao gần nhất sang `ho_so_benh_nhi`.

**Màn hình 2C — Quản lý Lịch hẹn (`app/views/staff/appointments.php` — 5 chức năng):**
21. **Xem & lọc danh sách lịch hẹn theo 2 tab (`Lịch hiệu lực` / `Lịch đã hủy`):** Ẩn cột Mã hẹn & Trạng thái đúng đặc tả LT-1; lọc theo từ khóa không dấu, Bác sĩ, Ca khám, Loại lịch (`Đích danh BS`, `Khám thường`, `Tái khám`), Khoảng ngày (`Tất cả`, `Hôm nay`, `Từ ngày – Đến ngày`); phân trang 15 dòng/trang; đánh dấu badge `Chưa có LS khám`, `Đã từng khám`, `Khách vừa cập nhật`; đồng bộ `sync_tick`.
22. **Tạo lịch hẹn hộ tại quầy / hotline (LT-06):** Tìm & tự điền khách đã có hồ sơ, nạp ma trận khung giờ trống 3 ca động (`slots_schedule`), chặn ca đang diễn ra/đã kết thúc, chọn 0 (tự sắp xếp) hoặc 1..N bác sĩ (xếp nối tiếp), tự phát hiện & mở Popup xác nhận khi bé trùng lịch mở (`TRUNG_LICH_BE`).
23. **Chỉnh sửa / Bổ sung thông tin & dời giờ lịch hẹn (LT-02):** Sửa thông tin phụ huynh/bé, đổi ngày, đổi khung giờ trống (tự loại trừ ID nhóm lịch hiện tại để không báo kín giả), đổi bác sĩ (kiểm tra lịch nghỉ BS theo ngày đích), bảo toàn loại lịch `TAI_KHAM`.
24. **Hủy 1 lịch / Hủy hàng loạt chống spam (LT-03) & Hoàn tác lịch đã hủy:** Hủy đơn lẻ hoặc tích chọn nhiều dòng để hủy hàng loạt kèm lý do chuẩn hóa; tại tab `Lịch đã hủy`, cho phép **Hoàn tác / Đặt lại** (`restore_appointment`) sau khi kiểm tra lại khung giờ còn mở.
25. **Điều phối lịch khi Bác sĩ nghỉ đột xuất (LT-04):** Chọn bác sĩ nghỉ, khoảng ngày nghỉ, lý do nghỉ; liệt kê danh sách lịch bị ảnh hưởng kèm SĐT liên hệ; thực thi 1 trong 3 phương án: **Chuyển sang BS thay thế cùng chuyên khoa** (đồng thời chuyển lượt đang `waiting` & ca lâm sàng mở), **Dời sang ngày/giờ mới**, hoặc **Hủy lịch** — tự cập nhật trạng thái nghỉ của bác sĩ (`NGHI_CA`) và đồng bộ thông báo lên Cổng Phụ huynh.

#### 💳 Phân hệ 3: Quản lý Hóa đơn & Thu ngân (`app/views/staff/billing.php` — 7 chức năng)
26. **Xem 4 thẻ tổng quan Thu ngân:** Số hóa đơn chờ thu, Tổng tiền đang chờ thu, Tổng tiền đã thanh toán (trừ hoàn tiền), Thông tin tài khoản VietQR MB Bank + nút `+ Tạo HĐ lẻ`.
27. **Liệt kê & lọc danh sách hóa đơn theo trạng thái:** 3 nút lọc nhanh (`Tất cả`, `Chờ thu`, `Đã thu`), hiển thị chi tiết bóc tách Tiền khám, CLS, Thuốc, Tổng tiền, Tiền hoàn trả và Trạng thái duyệt hủy/hoàn.
28. **Xem chi tiết hóa đơn (Modal `#global-modal`):** Bấm trực tiếp vào dòng hoặc nút `Chi tiết` để xem 3 khoản: Tiền khám, Danh sách dịch vụ CLS kèm kết quả, và Danh sách thuốc (gạch ngang thuốc mua ngoài).
29. **Tạo hóa đơn viện phí lẻ (`+ Tạo HĐ lẻ`):** Tạo hóa đơn mới cho bệnh nhi từ Họ tên bé, SĐT phụ huynh và Tiền khám.
30. **Chọn / Bỏ chọn thuốc mua tại phòng khám (`Chọn thuốc`):** Tích chọn từng thuốc theo đơn bác sĩ, tự tính lại tổng tiền thuốc dự kiến và đồng bộ sang đơn cấp phát Quầy Dược.
31. **Xác nhận thanh toán (`VietQR` / `Tiền mặt`):** Ghi nhận người thu ngân, thời điểm thu tiền, kích hoạt đơn thuốc sang trạng thái `CHO_CAP_PHAT`, tự sinh lịch hẹn tái khám (nếu bác sĩ có hẹn) và gửi thông báo cho phụ huynh.
32. **Gửi Yêu cầu Hủy hóa đơn & Yêu cầu Hoàn tiền thuốc:** Đối với hóa đơn `pending`, gửi yêu cầu hủy (`CHO_DUYET_HUY`); đối với hóa đơn `paid` còn tiền thuốc chưa hoàn, gửi yêu cầu hoàn trả tối đa bằng tiền thuốc còn lại (`CHO_DUYET_HOAN`) — cả hai đều chờ Admin phê duyệt.

#### 🧪 Phân hệ 4: Quản lý Dịch vụ & Vật tư Y tế (`app/views/staff/services_supplies.php` — 3 chức năng)
33. **Xem 4 thẻ KPI & Tìm kiếm nhanh:** Tổng dịch vụ, Dịch vụ đang mở áp dụng, Tổng vật tư y tế, Vật tư sắp hết (`<= 25`) + thanh lọc nhanh theo tên/nhóm/phòng/đơn vị.
34. **Tra cứu Danh mục Dịch vụ Kỹ thuật (chỉ đọc):** Xem tên dịch vụ, nhóm dịch vụ, phòng thực hiện mặc định, đơn giá niêm yết và trạng thái áp dụng.
35. **Theo dõi Kho Vật tư Y tế & Nhập bổ sung tồn kho:** Xem tồn kho hiện tại (cảnh báo đỏ khi `<= 25`) và nhập bổ sung trực tiếp số lượng (`1 – 5000`) cho từng vật tư (`restock_supply`).

#### 💊 Phân hệ 5: Quản lý Thuốc & Cấp phát FEFO (`app/views/admin/pharmacy.php` — dùng chung Lễ tân & Dược sĩ — 7 chức năng)
36. **Xem 4 thẻ tổng quan Kho Dược & Banner cảnh báo:** Tổng danh mục thuốc, Lô cận hạn, Đã hết hạn / Thiếu định mức, Giá trị tồn kho ước tính và danh sách chip cảnh báo cận hạn / tồn thấp.
37. **Tra cứu danh mục thuốc & Chuyển đổi biến thể lô nhập:** Live Search không dấu theo tên, mã thuốc, hoạt chất, nhóm; tùy chọn số mục/trang (`10/15/25/50/100`) & phân trang; dropdown chọn từng lô nhập để xem HSD và tồn kho riêng từng lô.
38. **Thêm thuốc mới vào danh mục (`+ Thêm thuốc mới`):** Nhập biệt dược, mã thuốc (tự sinh nếu bỏ trống), hoạt chất, nhóm thuốc, đơn vị tính, dạng bào chế, giá bán và thông tin lô nhập đầu tiên.
39. **Nhập lô thuốc mới (`+ Nhập Lô Mới` / `+ Nhập lô`):** Thêm lô mới cho thuốc đã có (chung mã thuốc, ghi nhận ngày nhập, HSD, số lượng, số lô).
40. **Cập nhật thông tin lô thuốc (`Sửa`):** Chỉnh sửa số lô, hạn sử dụng và số lượng tồn của từng lô cụ thể.
41. **Xuất hủy lô thuốc & Xem Nhật ký Xuất hủy (`Hủy`):** Xuất hủy toàn bộ hoặc một phần lô thuốc hết hạn/cận date kèm lý do, ghi nhận vào `nhat_ky_xuat_huy_kho` và hiển thị danh sách nhật ký.
42. **Cấp phát đơn thuốc đã thanh toán theo nguyên tắc FEFO (`Xác Nhận Cấp Phát Thuốc`):** Hiển thị hàng chờ các đơn `CHO_CAP_PHAT` (kèm số lô, HSD, liều dùng), xác nhận cấp phát trừ tồn kho nguyên tử (atomic transaction) ưu tiên lô còn hạn có HSD gần nhất trước.

---

### 1.3. Ghi chú tách biệt: 3 Màn hình & Chức năng Cũ (Legacy / Redirect)

Trong `app/views/staff/` vẫn tồn tại **3 file giao diện cũ** nhưng **không còn được mở trực tiếp** vì `StaffController` đã chuyển hướng (`302 Redirect`):

| File View cũ | Action trong `StaffController` | Hành vi thực tế hiện tại | Chức năng cũ bên trong (không còn dùng) |
| :--- | :--- | :--- | :--- |
| `app/views/staff/queue.php` | `staff&action=queue` | Redirect → `staff&action=reception` | Cấp số STT nhanh (`checkin_patient` — đã xóa), Gọi số tiếp theo (`queue_call_next` — đã xóa), Xác nhận/Hoàn tất lượt (`queue_confirm`, `queue_complete`) |
| `app/views/staff/scheduling.php` | `staff&action=scheduling` | Redirect → `staff&action=dashboard` | Đổi bác sĩ trực buồng (`assign_room`), Đổi trạng thái trực BS trực tiếp (`set_doctor_status`) |
| `app/views/staff/dispensing.php` | `staff&action=dispensing` (và `pharmacy`) | Redirect → `admin&action=pharmacy#dispensing-queue` | Cấp phát qua `staff&action=dispense_order`, Nhập nhanh +20 (`restock_medication`), Báo thiếu thuốc (`medication_shortage`) |
| *(Không còn view)* | `staff&action=save_attendance` | Tồn tại trong `$map` với quyền `null` | Điểm danh ca làm trong ngày (Form LT-11) — bảng `diem_danh_ca_lam` đã bị xóa khỏi `database.sql` |

---

## 📝 PHẦN 2: KIỂM ĐẾM & PHÂN LOẠI TOÀN BỘ BIỂU MẪU (FORMS) CỦA NHÂN VIÊN

### 2.1. Nhóm A — Form / Modal Nghiệp vụ GHI dữ liệu về Server (`POST / AJAX`)

> **Tổng cộng Nhóm A:** **21 điểm biểu mẫu ghi dữ liệu** (**20 nghiệp vụ ghi độc lập**), bao gồm **17 thẻ `<form>` vật lý** (`#ip-form` & `#lt08-form` dùng chung 1 API `save_fixed_profile`) + **4 Modal/Popup/Prompt JS** không bọc thẻ `<form>`.

| Mã | ID / Tên biểu mẫu | Phân hệ & File View | Kiểu HTML | Các trường dữ liệu đầu vào (Input Fields) | Endpoint đích & Phương thức |
| :-: | :--- | :--- | :---: | :--- | :--- |
| **A01** | `#ip-form` — Tạo hồ sơ mới inline *(Form LT-08)* | Thêm ca mới (`staff/_create_visit_panel.php`) | `<form>` (AJAX) | `mode=new`, `relink_patient_id`, `child_name*`, `dob*`, `gender*`, `national_id`, `ghi_chu_ho_so`, `parent_name*`, `phone*`, `relation`, `secondary_phone`, `parent_cccd`, `email`, `address`, `tao_tai_khoan_phu_huynh` | `POST staff&action=save_fixed_profile` |
| **A02** | `#lt08-form` — Modal Hồ sơ cố định Bé & PH *(dùng chung API với A01)* | Tiếp nhận & Thêm ca mới (`staff/_intake_modals.php`) | `<form>` (AJAX) | Giống A01 + `mode` (`new`/`edit`/`add_child`), `patient_id`, `appointment_db_id` | `POST staff&action=save_fixed_profile` |
| **A03** | `#lt09-form` — Modal Đo sinh hiệu & Xếp Chờ khám *(Form LT-09)* | Tiếp nhận & Thêm ca mới (`staff/_intake_modals.php`) | `<form>` (AJAX) | `patient_id`, `appointment_db_id`, `action_mode`, `weight*`, `height`, `temp*`, `chi_so_mo_rong[]` *(động)*, `escort`, `escort_phone`, `symptoms*`, `doctors[]`, `customer_note`, `reception_note` | `POST staff&action=complete_checkin_vitals` |
| **A04** | `#modal-lt07` — Modal Xử lý lịch đi nhầm ngày *(Form LT-07)* | Thêm ca mới (`staff/_intake_modals.php`) | Modal JS *(không `<form>`)* | `id` (`appt.db_id`), `mode` (`doi_hom_nay` / `giu_lich_cu`), `reason` (`#lt07-reason`) | `POST staff&action=handle_wrong_date` |
| **A05** | `#rec-swap-form` — Modal Điều chuyển Bác sĩ / Buồng khám | Danh sách khám (`staff/reception.php`) | `<form>` (AJAX) | `number`, `old_doctor`, `scope=single`, `doctors[]*`, `reason*` | `POST staff&action=queue_reassign_doctor` |
| **A06** | `#cancel-turn-form` — Modal Hủy lượt khám đang chờ | Danh sách khám (`staff/reception.php`) | `<form>` (AJAX) | `number`, `reason*` (`#ct-reason` + chip gợi ý + `#ct-notes` ghép chuỗi) | `POST staff&action=queue_cancel` |
| **A07** | Popup Thu ngân Thanh toán & Chọn/Thêm thuốc (`#global-modal`) | Danh sách khám (`staff/reception.php`) | Popup JS động *(không `<form>`)* | `id`, mảng `medications` (tích chọn từ `KC_MED_CATALOG`, `qty`, `unit_price`), `method` (`cash` / `vietqr`) | `POST staff&action=invoice_set_medications` → `POST staff&action=invoice_pay` |
| **A08** | `#new-appt-form` — Modal Tạo lịch hẹn mới *(Form LT-06)* | Quản lý Lịch hẹn (`staff/appointments.php`) | `<form>` (AJAX) | `patient_id`, `type=Tại quầy`, `patient`, `dob`, `gender`, `national_id`, `parent_name*`, `phone*`, `date*`, `time*`, `doctor_ids[]`, `notes`, `confirm_replace` *(khi trùng lịch)* | `POST staff&action=create_appointment` |
| **A09** | `#edit-appt-form` — Modal Chỉnh sửa Lịch hẹn *(Form LT-02)* | Quản lý Lịch hẹn (`staff/appointments.php`) | `<form>` (AJAX) | `id`, `parent_name*`, `phone*`, `patient`, `dob`, `gender`, `national_id`, `date*`, `time*`, `doctor`, `reason`, `notes` | `POST staff&action=update_appointment` |
| **A10** | `#restore-appt-form` — Modal Hoàn tác / Đặt lại Lịch đã hủy | Quản lý Lịch hẹn (`staff/appointments.php`) | `<form>` (AJAX) | `id`, `date*`, `time*`, `notes` | `POST staff&action=restore_appointment` |
| **A11** | `#staff-cancel-form` — Modal Hủy 1 hoặc Hàng loạt Lịch hẹn *(Form LT-03)* | Quản lý Lịch hẹn (`staff/appointments.php`) | `<form>` (AJAX) | `id` *(nếu 1 lịch)* hoặc `ids[]` *(nếu >1 lịch)*, `reason*` (`#sc-reason` + chip gợi ý + `#sc-extra`) | `POST staff&action=cancel_appointment` / `bulk_cancel_appointments` |
| **A12** | `#reassign-doc-form` — Modal Điều phối Bác sĩ nghỉ đột xuất *(Form LT-04)* | Quản lý Lịch hẹn (`staff/appointments.php`) | `<form>` (AJAX) | `scope=all_upcoming`, `absent_doctor_id`, `absent_doctor*`, `reassign_action*` (`reassign`/`reschedule`/`cancel`), `date_from`, `date_to`, `absent_reason`, `replacement_doctor`, `new_date`, `new_time`, `selected_ids[]` | `POST staff&action=reassign_doctor` |
| **A13** | `#form-new-invoice` — Modal Tạo Hóa đơn lẻ | Hóa đơn/Thu ngân (`staff/billing.php`) | `<form>` (AJAX) | `patient*`, `phone*`, `exam_fee` | `POST staff&action=invoice_create` |
| **A14** | `#modal-bill-meds` — Modal Chọn thuốc theo đơn BS | Hóa đơn/Thu ngân (`staff/billing.php`) | Modal JS *(không `<form>`)* | `id` (`kcBmActiveId`), `medications` (JSON mảng thuốc bật/tắt `selected`) | `POST staff&action=invoice_set_medications` |
| **A15** | `#form-refund-req` — Modal Gửi yêu cầu Hoàn tiền thuốc | Hóa đơn/Thu ngân (`staff/billing.php`) | `<form>` (AJAX) | `id`, `amount*` (`min=1`, `max=medRemain`), `method` (`bank`/`cash`), `reason*` | `POST staff&action=invoice_refund` |
| **A16** | Hộp thoại `prompt()` Yêu cầu Hủy hóa đơn (`kcReqCancelInv`) | Hóa đơn/Thu ngân (`staff/billing.php`) | Browser Prompt JS | `id`, `reason` | `POST staff&action=invoice_request_cancel` |
| **A17** | Form nhập bổ sung vật tư (`ss_action=restock_supply`) | Dịch vụ & Vật tư (`staff/services_supplies.php`) | `<form method="POST">` *(lặp theo dòng)* | `_csrf`, `ss_action=restock_supply`, `supply_id`, `add_qty` (`1..5000`) | `POST staff&action=services_supplies&tab=supplies` |
| **A18** | Form `#modal-add-med` — Thêm thuốc mới | Kho Dược (`admin/pharmacy.php`) | `<form method="POST">` | `med_action=add_med`, `name*`, `code`, `active_ingredient*`, `group`, `default_unit`, `dosage_form`, `price_sell*`, `import_date`, `expiry`, `qty` | `POST admin&action=pharmacy` |
| **A19** | Form `#modal-import-lot` — Nhập lô thuốc mới | Kho Dược (`admin/pharmacy.php`) | `<form method="POST">` | `med_action=import_lot`, `med_id*`, `import_date*`, `expiry*`, `qty*`, `lot_no` | `POST admin&action=pharmacy` |
| **A20** | Form `#modal-edit-lot` — Cập nhật lô thuốc | Kho Dược (`admin/pharmacy.php`) | `<form method="POST">` | `med_action=update_lot`, `med_id`, `lot_id`, `old_lot_no`, `lot_no*`, `expiry*`, `qty*` | `POST admin&action=pharmacy` |
| **A21** | Form `#modal-dispose-lot` — Xuất hủy lô thuốc | Kho Dược (`admin/pharmacy.php`) | `<form method="POST">` | `med_action=dispose_lot`, `med_id`, `lot_id`, `lot_no`, `qty*`, `reason*` | `POST admin&action=pharmacy` |

> **📌 Ghi chú thêm — 5 Thao tác 1-click gửi `POST` không có ô nhập liệu:**
> 1. `Tiếp nhận` (`mark_arrived`, `prepare_only=1`) trên `reception.php` & kết quả tìm kiếm `new_visit.php`.
> 2. `Vắng mặt` (`mark_no_show`, hộp thoại `confirm()`) trên `reception.php`.
> 3. `Tiếp nhận lại` (`walkin_no_show_recheck`) trên `reception.php`.
> 4. `VietQR` / `Tiền mặt` (`invoice_pay`) trực tiếp trên bảng `billing.php`.
> 5. `Xác Nhận Cấp Phát Thuốc` (`admin&action=dispense_order`) trên `admin/pharmacy.php`.

---

### 2.2. Nhóm B — Form Tra cứu & Cụm Bộ lọc (Search / Filter)

> **Tổng cộng Nhóm B:** **8 cụm tra cứu / lọc** (gồm **2 cụm gọi API Server** — trong đó có **1 thẻ `<form>` vật lý** — và **6 cụm lọc Client-side**).

| Mã | ID / Vị trí | Phân hệ & File View | Cơ chế xử lý | Thành phần đầu vào |
| :-: | :--- | :--- | :---: | :--- |
| **B01** | `#rec-search-form` *(Form LT-05)* | Thêm ca mới (`staff/_create_visit_panel.php`) | **`<form>` + API Server** (`GET staff&action=search_patient`) | `#rec-search-input` (Tên bé/PH/SĐT — Live Search 180ms + Enter) |
| **B02** | `#na-cust-lookup` (trong Modal Tạo lịch) | Quản lý Lịch hẹn (`staff/appointments.php`) | **Input + API Server** (`GET staff&action=search_patient`) | `#na-cust-lookup` (Live Search 220ms tự điền thông tin bé & phụ huynh) |
| **B03** | Thanh lọc Danh sách khám | Danh sách khám (`staff/reception.php`) | Client-side JS | `#rec-q-search`, `#rec-doc-filter`, `#rec-room-filter`, `#rec-wf-filter`, `#rec-shift-filter`, 5 nút tab section |
| **B04** | Ô tìm BS trong Modal Đổi BS | Danh sách khám (`staff/reception.php`) | Client-side JS | `#rec-swap-doc-search` (lọc không dấu theo tên BS, chuyên khoa, buồng) |
| **B05** | Ô tìm thuốc trong Popup Thanh toán | Danh sách khám (`staff/reception.php`) | Client-side JS | `#kc-pay-med-search` (lọc `KC_MED_CATALOG` theo tên & nhóm thuốc) |
| **B06** | Thanh lọc 3 tầng Quản lý Lịch hẹn | Quản lý Lịch hẹn (`staff/appointments.php`) | Client-side JS | `#appt-search`, `#appt-doc-filter`, `#appt-shift-filter`, `#appt-type-filter`, nút `Tất cả`/`Hôm nay`, `#appt-dt-from`, `#appt-dt-to`, 2 tab |
| **B07** | Thanh lọc Dịch vụ & Vật tư | Dịch vụ & Vật tư (`staff/services_supplies.php`) | Client-side JS | `#stf-ss-search` (lọc tên dịch vụ/vật tư, nhóm, phòng, đơn vị) |
| **B08** | Thanh tìm kiếm & phân trang Kho Dược | Kho Dược (`admin/pharmacy.php`) | Client-side JS | `#med-live-search`, `#med-page-size` (`10/15/25/50/100`), `#med-var-select-{id}` (chọn lô nhập) |

---

### 2.3. Tách biệt Form thuộc các Màn hình Legacy (không còn truy cập được)
- **`app/views/staff/queue.php` (bị redirect về `reception`):** Chứa **2 thẻ `<form>` chết**:
  1. `#q-quick-checkin-form` (Modal `#modal-quick-checkin` — gọi `staff&action=checkin_patient`, action này **đã bị xóa** khỏi `StaffController`).
  2. `#q-swap-form` (Modal `#modal-queue-swap` — gọi `staff&action=queue_reassign_doctor`).
- **`app/views/staff/scheduling.php`** & **`app/views/staff/dispensing.php`**: Không có thẻ `<form>`, chỉ có dropdown/nút gọi API cũ (`assign_room`, `set_doctor_status`, `dispense_order`, `restock_medication`, `medication_shortage`).

---

## 🔍 PHẦN 3: KIỂM TOÁN KỸ THUẬT MÃ NGUỒN HIỆN TẠI (DEEP CRITICAL AUDIT)

Trước khi thiết kế kiến trúc Backend chuẩn hóa, quá trình đọc sâu mã nguồn đã phát hiện **10 vấn đề kỹ thuật thực tế** đang tồn tại trong phần Nhân viên:

### 3.1. Danh mục Lỗ hổng, Bug & Điểm nghẽn thực tế trong Code hiện hữu

| Mức độ | Mã | Vị trí thực tế trong mã nguồn | Vấn đề phát hiện | Tác động & Hướng khắc phục trong thiết kế mới |
| :---: | :-: | :--- | :--- | :--- |
| 🔴 **Nghiêm trọng** | **AUD-01** | `app/views/admin/pharmacy.php` (dòng 450) | Gọi `kcToast(res.message, 'success')` sau khi cấp phát thuốc — **hàm `kcToast` không tồn tại** trong `public/js/*.js` (tên đúng là `showToast`). Lỗi `ReferenceError` bị nuốt trong `catch (e) {}`. | Thuốc đã bị trừ kho ở DB nhưng giao diện **không hiện thông báo và không reload**, gây rủi ro Dược sĩ bấm lại hoặc tưởng thao tác thất bại. Đổi sang `showToast` & bổ sung phản hồi lỗi chuẩn. |
| 🔴 **Nghiêm trọng** | **AUD-02** | `InvoiceModel::pay()` (dòng 471–509) & `ClinicService::addMedication()` / `disposeMedicationLot()` | Các thao tác ghi nhiều bảng quan trọng (**thanh toán hóa đơn + đồng bộ/kích hoạt đơn thuốc + sinh lịch tái khám**; **xuất hủy lô + ghi nhật ký**) **không bọc trong Transaction PDO** và không dùng khóa dòng `SELECT ... FOR UPDATE`. | Dễ phát sinh lệch trạng thái giữa `hoa_don_vien_phi` và `don_thuoc_dien_tu`, hoặc lỗi bấm đúp (double-click) tạo 2 lần thu/trừ kho. Bắt buộc bọc `Database::beginTransaction()` + khóa kiểm tra trạng thái. |
| 🟠 **Cao** | **AUD-03** | `StaffController::dashboard()` (dòng 197–198), `save_attendance()` (dòng 215), `reception()` (dòng 327) | Truy vấn 2 bảng **đã bị xóa khỏi `database.sql`**: `diem_danh_ca_lam` (dòng 504 SQL) và `cau_hinh_chi_so_do` (dòng 493 SQL). Hơn nữa `save_attendance` có `permKey = null`. | Mỗi lần tải Dashboard phát sinh 2 truy vấn lỗi bị nuốt âm thầm; endpoint `save_attendance` phơi bày thừa. Gỡ bỏ toàn bộ lời gọi tới bảng đã xóa. |
| 🟠 **Cao** | **AUD-04** | `InvoiceModel::find()` (dòng 158), `DispensingModel::find()` (dòng 104), `MedicationModel::find()` (dòng 12), `StaffController::dashboard()` (dòng 125, 185, 192) | **N+1 Query nghiêm trọng:** `find($id)` gọi lại `self::all()` — tải toàn bộ hóa đơn/đơn thuốc trong DB kèm 1–2 query phụ trên từng dòng chỉ để tìm **1 bản ghi**. `dashboard()` gọi `InvoiceModel::all()` **3 lần** trong cùng 1 request! | Khi dữ liệu lên vài trăm–vài nghìn hóa đơn, thời gian phản hồi tăng tuyến tính và gây nghẽn MySQL. Viết truy vấn `WHERE` đích danh có index cho `find()` và dùng 1 query `GROUP BY` cho KPI Dashboard. |
| 🟠 **Cao** | **AUD-05** | `ClinicService::addMedication()`, `importMedicationLot()`, `disposeMedicationLot()` (`ClinicService.php` dòng 1992–2127) | Thiếu Validate phía Server: không chặn trùng `ma_dinh_danh_thuoc` (gây crash PDO `Integrity constraint violation`), không chặn giá bán âm, cho phép nhập lô có `han_su_dung_fefo < hôm nay`, và `disposeMedicationLot` âm thầm hủy **toàn bộ tồn** nếu `qty <= 0` hoặc `qty > tồn`. | Dễ làm hỏng dữ liệu tồn kho FEFO hoặc gây lỗi 500 trắng trang. Bổ sung tầng Validate chuẩn trả thông báo lỗi rõ ràng. |
| 🟡 **Trung bình** | **AUD-06** | `StaffController.php` (`$map` dòng 12–70) & `app/views/staff/` | **Phình to & dư thừa:** `StaffController` dài **2.256 dòng** chứa **22 JSON endpoint không được bất kỳ view hoạt động nào gọi** + **4 action redirect** + **3 file view chết** (`queue.php`, `scheduling.php`, `dispensing.php`). | Tăng bề mặt tấn công (attack surface), khó bảo trì và dễ nhầm lẫn khi phân công nhóm (ví dụ tồn tại song song `staff&action=dispense_order` và `admin&action=dispense_order`). Cần quy hoạch và gỡ bỏ sạch. |
| 🟡 **Trung bình** | **AUD-07** | `app/views/admin/pharmacy.php` (dòng 231, 283, 311, 330) | 4 thẻ `<form method="POST">` không render sẵn `<?= csrf_field() ?>` từ PHP mà phụ thuộc hoàn toàn vào `kidcare-ui.js` (`ensureFormCsrf`) tiêm hidden input lúc chạy. | Nếu JS tải chậm hoặc gặp lỗi script, toàn bộ form Kho Dược sẽ bị chặn `403 CSRF`. Cần render sẵn `csrf_field()` từ Server. |
| 🟡 **Trung bình** | **AUD-08** | `StaffController::services_supplies()` (dòng 656–658) & `save_fixed_profile()` (dòng 953–979) | Viết trực tiếp câu SQL `UPDATE`/`INSERT` ngay trong Controller (vi phạm tách tầng MVC); `services_supplies` cộng tồn vật tư không có lịch sử nhập kho; `save_fixed_profile` gán cứng mật khẩu `'123456'`. | Khó tái sử dụng logic, không truy vết được ai nhập vật tư, và mật khẩu mặc định `'123456'` yếu nếu không bắt buộc đổi ở lần đăng nhập đầu. |
| 🟡 **Trung bình** | **AUD-09** | `reception.php`, `appointments.php`, `billing.php`, `pharmacy.php` | Toàn bộ danh sách (hàng trăm–nghìn dòng) được PHP đổ thẳng ra HTML DOM rồi mới lọc/phân trang bằng JS Client-side (dù Backend đã viết sẵn `appointments_list` phân trang nhưng UI không dùng). `billing.php` thậm chí chưa có tìm kiếm & phân trang. | Gây chậm tải trang & nặng RAM trình duyệt khi phòng khám vận hành lâu dài (>500 lịch hẹn/hóa đơn). Thiết kế mới hỗ trợ **Server-side Filtering & Pagination** thống nhất. |
| 🟡 **Trung bình** | **AUD-10** | `InvoiceModel::create()` (dòng 189) & sự thiếu đồng nhất giữa `reception.php` vs `billing.php` | Khi tạo hóa đơn lẻ mà chưa tìm thấy hồ sơ bé, `InvoiceModel::create()` âm thầm tạo hồ sơ bệnh nhi giả với `dob = -2 years` và bệnh án giả. Đồng thời, popup thu ngân ở `reception.php` cho phép thêm thuốc tự do từ toàn bộ kho, còn `billing.php` chỉ cho bật/tắt thuốc trong đơn BS. | Làm rác bảng `ho_so_benh_nhi` & `benh_an_dien_tu_emr`, tạo bất nhất nghiệp vụ giữa 2 màn hình cùng vai trò Thu ngân. |

### 3.2. Danh sách 22 Endpoint không sử dụng / Legacy trong `StaffController.php` đề xuất Dọn dẹp

| Phân loại | Số lượng | Danh sách Action trong `StaffController::$map` | Ghi chú lý do dọn dẹp |
| :--- | :---: | :--- | :--- |
| **Gắn với bảng/UI đã xóa** | 1 | `save_attendance` | Bảng `diem_danh_ca_lam` và Form LT-11 đã bỏ khỏi hệ thống |
| **Chỉ gọi từ 3 view chết (`queue.php`, `scheduling.php`, `dispensing.php`)** | 8 | `queue_confirm`, `queue_call`, `queue_complete`, `assign_room`, `set_doctor_status`, `dispense_order` *(bản copy trong StaffController)*, `restock_medication`, `medication_shortage` | 3 view đều đã bị redirect; cấp phát dùng thống nhất 1 endpoint duy nhất |
| **Không được bất kỳ view/JS nào gọi** | 13 | `visit_progress`, `patient_history`, `queue_list`, `queue_start`, `queue_assign_room`, `appointments_list` *(nên tái sử dụng cho phân trang server)*, `reschedule_appointment` *(chỉ CustomerController dùng)*, `assign_appointment_doctor`, `appointment_checkin`, `invoice_add_service`, `invoice_set_med_choice`, `invoice_update_paid`, `invoice_cancel` *(trùng alias `invoice_request_cancel`)* | Giữ lại duy nhất `appointments_list` (nâng cấp phân trang server) và gộp `invoice_cancel` ↔ `invoice_request_cancel`; gỡ bỏ các action thừa còn lại |
| **Action Redirect cũ** | 4 | `queue`, `scheduling`, `pharmacy`, `dispensing` | Chỉ giữ tạm alias redirect nếu cần tương thích bookmark cũ, không giữ view chết |

---

## 🏗️ PHẦN 4: THIẾT KẾ KIẾN TRÚC BACKEND CHUẨN HÓA CHO VAI TRÒ NHÂN VIÊN

### 4.1. Sơ đồ Kiến trúc Phân tầng & Dòng chảy Request

```mermaid
flowchart LR
    UI["Giao diện Nhân viên\n(5 Phân hệ / 7 Màn hình)"] --> FC["index.php\nFront Controller & Router"]
    FC --> MW["Tầng Bảo vệ (Middleware)\n1. Auth Session\n2. CSRF Token (POST)\n3. RBAC 20 quyền con"]
    MW --> CTL["Tầng Controller\n• StaffController (25 actions)\n• PharmacyController / Admin::pharmacy (6 actions)"]
    CTL --> SRV["Tầng Service / Model (23 hàm nghiệp vụ)\n• StaffDashboardService\n• PatientProfileService (PatientModel)\n• ReceptionQueueService (QueueModel)\n• AppointmentService (AppointmentModel)\n• BillingService (InvoiceModel)\n• SupplyService (ClinicService)\n• PharmacyFefoService (Medication & DispensingModel)"]
    SRV --> HLP["Tầng Helper & Đồng bộ\n• BoKiemTraDuLieu (Validate/Normalize/Pagination)\n• WorkflowStore (3 ca động, Slot, SyncTick)\n• NotificationModel (Thông báo 2 chiều)"]
    SRV --> DB[("MySQL PDO\n28 bảng database.sql\n+ ACID Transaction")]
```

### 4.2. Hợp đồng Phản hồi Chuẩn (Unified Response Contract)

Mọi endpoint AJAX/JSON của vai trò Nhân viên đều trả về qua `apiResponse()` / `jsonResponse()` với cấu trúc bất biến để Frontend không phải rẽ nhánh phức tạp:

- `success` / `thanh_cong`: `bool` (`true` khi hợp lệ kể cả danh sách rỗng, `false` khi lỗi nghiệp vụ/validate/quyền).
- `ma_ket_qua`: Chuỗi mã hóa trạng thái chuẩn (`THANH_CONG`, `DANH_SACH_RONG`, `LOI_DU_LIEU`, `LOI_CSRF`, `CHUA_DANG_NHAP`, `KHONG_CO_QUYEN`, `KHONG_TIM_THAY`, `CA_DANG_DIEN_RA`, `CA_DA_KET_THUC`, `BAC_SI_DANG_NGHI`, `KHUNG_GIO_DA_KIN`, `TRUNG_LICH_BE`, `BE_DANG_TAI_PHONG_KHAM`, `CAN_HO_SO_LT08`, `KHOA_THAO_TAC`, `THIEU_TON_KHO_FEFO`, `LOI_HE_THONG`).
- `message` / `thong_bao`: Chuỗi tiếng Việt hiển thị trực tiếp lên Toast/Alert.
- `loi_theo_truong`: Map `['ten_truong' => 'Thông báo lỗi']` để tô viền đỏ đúng ô input.
- `data` / `du_lieu`: Payload dữ liệu chính (bản ghi, danh sách, chi tiết lịch trùng...).
- `phan_trang`: Metadata phân trang (`trang_hien_tai`, `so_dong_moi_trang`, `tong_so_dong`, `tong_so_trang`, `vi_tri_bat_dau`, `stt_bat_dau`, `co_trang_truoc`, `co_trang_sau`) hoặc `null`.

### 4.3. Tổng hợp Quy mô Hệ thống Hàm Backend Thiết kế (62 Hàm chuẩn hóa)

| Tầng Kiến trúc | Số lượng hàm | Vai trò chịu trách nhiệm |
| :--- | :---: | :--- |
| **Tầng 0 — Bảo vệ & Điều phối lõi (Middleware / Guard)** | **4 hàm** | Xác thực phiên (`requireAuth`), Kiểm tra CSRF (`requireCsrf`), Phân quyền RBAC (`requirePerm`), Phản hồi chuẩn (`apiResponse`) |
| **Tầng 1 — Controller Endpoints (Entry Points)** | **31 hàm** | Tiếp nhận Request, áp RBAC, ủy quyền xuống Service/Model, render View hoặc trả JSON: Tổng quan (2) · Tiếp nhận & Hồ sơ (10) · Quản lý Lịch hẹn (8) · Hóa đơn & Thu ngân (7) · Dịch vụ & Vật tư (2) · Kho Dược FEFO (2 action chính gồm 5 nhánh POST + 1 AJAX cấp phát) |
| **Tầng 2 — Service / Model Nghiệp vụ** | **23 hàm** | Chứa 100% logic nghiệp vụ, kiểm tra ràng buộc chéo, Transaction PDO và thao tác trực tiếp trên 28 bảng `database.sql` |
| **Tầng 3 — Helper Dùng chung (Validation, 3 Ca, Sync)** | **4 nhóm lõi** *(8 hàm đại diện)* | Chuẩn hóa & Validate dữ liệu (`BoKiemTraDuLieu`), Động cơ 3 ca & Slot (`WorkflowStore`), Thông báo đa vai trò (`NotificationModel`), Đồng bộ real-time (`SyncTick`) |
| **TỔNG CỘNG THIẾT KẾ** | **62 hàm chuẩn hóa** | Đáp ứng 100% 42 chức năng & 29 biểu mẫu (Nhóm A + Nhóm B), loại bỏ 100% code chết & bảng đã xóa |

---

## ⚙️ PHẦN 5: ĐẶC TẢ CHI TIẾT TỪNG HÀM BACKEND THEO 5 PHÂN HỆ

### 🔐 TẦNG 0: BẢO VỆ & HẠ TẦNG CHUNG (4 Hàm Guard — Kế thừa & Chuẩn hóa)

| # | Hàm & Vị trí | Tác dụng & Logic xử lý | Mã lỗi / HTTP |
| :-: | :--- | :--- | :--- |
| **G01** | `StaffController::__construct()` & `AdminController::__construct()` *(Tối ưu)* | 1. Chuẩn hóa tên `$action` (đổi `-` → `_`).<br>2. Kiểm tra `isLoggedIn()`; nếu chưa đăng nhập → `401 CHUA_DANG_NHAP` (JSON) hoặc Redirect trang Login (HTML).<br>3. Nếu `REQUEST_METHOD === 'POST'` → gọi `require_csrf_for_post($isJson)`.<br>4. Tra bảng `$actionMap` lấy `[$permKey, $isJson]`; nếu không có trong map → trả `404 KHONG_HO_TRO` (không fallback ngầm sang dashboard với AJAX).<br>5. Chuyển hướng thông minh: nếu vào `reception` mà không có `stf_reception` nhưng có `stf_appointments` → redirect sang `appointments`.<br>6. Gọi `requirePerm($permKey, $isJson)`. | `401`, `403`, `404` |
| **G02** | `requirePerm(string $permKey, bool $isJson)` *(Kế thừa)* | Kiểm tra `ClinicService::shouldEnforceRbac() && !ClinicService::hasPermission($permKey)` (hỗ trợ cả khóa nhóm như `stf_reception` tự mở rộng thành 3 quyền con). Nếu không đủ quyền → JSON `403 KHONG_CO_QUYEN` hoặc render view `admin/forbidden.php`. | `403 KHONG_CO_QUYEN` |
| **G03** | `require_csrf_for_post(bool $expectJson)` *(Kế thừa)* | Đối chiếu `hash_equals($_SESSION['kc_csrf_token'], $provided)` từ `_POST['_csrf']`, `_POST['csrf_token']` hoặc header `X-CSRF-Token`. Sai/thiếu → chặn ngay trước khi chạm DB. | `403 LOI_CSRF` |
| **G04** | `StaffController::sync_tick()` *(Kế thừa)* | **GET `staff&action=sync_tick`** · Quyền: `stf_reception` hoặc `stf_appointments`.<br>• Nhận `since` (int). Chạy `WorkflowStore::sweepNoShowAppointments()` (chỉ quét nếu đã qua chu kỳ throttle 60 giây để tránh nặng DB).<br>• Đọc `cau_hinh_he_thong` (`wf_sync_state`). Nếu `since === tick` → trả `{changed: false, tick}`. Ngược lại trả `{changed: true, tick, updated_at}`. | `200 THANH_CONG` |

---

### 🏥 PHÂN HỆ 1: TRANG TỔNG QUAN NHÂN VIÊN (2 Hàm)

#### 1. `StaffController::dashboard()` *(Tối ưu — Gỡ AttendanceModel & gom SQL)*
- **Route & Method:** `GET index.php?page=staff&action=dashboard` (và alias `index`).
- **Quyền RBAC:** `stf_dashboard` · **CSRF:** Không (GET).
- **Đầu vào:** Không (lấy ngày hiện tại `date('Y-m-d')`).
- **Bảng DB tác động:** `phieu_hen_kham`, `hang_doi_kham_benh`, `buong_kham`, `hoa_don_vien_phi`, `don_thuoc_dien_tu`, `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `vat_tu_y_te` (chỉ `SELECT`; `UPDATE` ngầm nếu `sweepNoShowAppointments` phát hiện lịch quá giờ). **Loại bỏ hoàn toàn** truy vấn `diem_danh_ca_lam`.
- **Logic từng bước:**
  1. Gọi `WorkflowStore::sweepNoShowAppointments()` để tự động chuyển lịch hôm nay đã quá giờ chưa check-in sang `khach_vang_mat`.
  2. Gọi `StaffDashboardService::getOverviewData($todayIso)` (Hàm #2 bên dưới) để lấy toàn bộ số liệu chỉ bằng 1 lượt truy vấn tổng hợp (không gọi lặp `InvoiceModel::all()` 3 lần như hiện tại).
  3. Tính toán `estimated_time` cho tối đa 8 bé đang `waiting` dựa trên `AVG_EXAM_MINUTES = 15`.
  4. Render `renderDashboard('staff', 'dashboard', [...])`.
- **Nhánh `else` / Edge-case:** Nếu phòng khám chưa có ca nào trong ngày → toàn bộ bộ đếm trả `0`, danh sách trả `[]`, giao diện hiện Empty State thân thiện (không lỗi chia 0 hay null).

#### 2. `StaffDashboardService::getOverviewData(string $todayIso): array` *(Bổ sung mới — Tách từ Controller)*
- **Tác dụng:** Gom logic tổng hợp KPI, doanh thu ca, cảnh báo kho, buồng khám và 7 trạng thái danh sách khám hôm nay ra khỏi Controller.
- **Logic xử lý:**
  1. Truy vấn tổng hợp 1 lần trên `hoa_don_vien_phi` cho: (a) số hóa đơn `CHO_THANH_TOAN` + top 5 hóa đơn cần thu gấp; (b) tổng doanh thu `DA_THANH_TOAN` trong `$todayIso` tách `SUM(CASE WHEN hinh_thuc_thanh_toan='TIEN_MAT_TAI_QUAY' ...)` vs VietQR/Thẻ (trừ `tien_hoan_tra`).
  2. Gọi `ReceptionQueueService::buildUnifiedCases($todayIso)` để đếm chính xác 7 trạng thái (`chua_den`, `cho_kham`, `dang_kham`, `cho_thanh_toan`, `da_thanh_toan`, `da_huy_luot`, `khach_vang_mat`) không trùng lặp.
  3. Đếm số đơn `don_thuoc_dien_tu` ở trạng thái `CHO_CAP_PHAT`.
  4. Lấy top 5 thuốc tồn thấp (`MedicationModel::lowStockList()`) và top 5 vật tư tồn `<= 25` (`vat_tu_y_te`).
  5. Lấy danh sách `buong_kham` kèm số bé đang chờ theo từng buồng.

---

### 📋 PHÂN HỆ 2A: TIẾP NHẬN, HỒ SƠ BỆNH NHI & DANH SÁCH KHÁM (10 Controller Actions + 8 Hàm Service/Model)

#### 3. `StaffController::reception()` *(Kế thừa & Tối ưu)*
- **Route & Method:** `GET index.php?page=staff&action=reception` · **Quyền RBAC:** `stf_reception`.
- **Bảng DB:** `hang_doi_kham_benh`, `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `buong_kham`, `hoa_don_vien_phi`, `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `cau_hinh_ca_kham`, `cau_hinh_he_thong`. *(Gỡ bỏ truy vấn `cau_hinh_chi_so_do` đã xóa).*
- **Logic:** Chạy `sweepNoShowAppointments()` → gọi `ReceptionQueueService::buildUnifiedCases($todayIso)` để hợp nhất hàng đợi + lịch hôm nay + vắng mặt (khử trùng theo `ma_phieu_hen_id`) → gắn trạng thái hóa đơn & giờ dự kiến → lấy cảnh báo bác sĩ tạm nghỉ còn lịch mở → render `staff/reception.php`.

#### 4. `StaffController::new_visit()` *(Kế thừa & Tối ưu)*
- **Route & Method:** `GET index.php?page=staff&action=new_visit` · **Quyền RBAC:** `stf_reception_checkin`.
- **Logic:** Tải danh sách bác sĩ, số ca đang chờ của từng bác sĩ (`buildDoctorWaitCounts`), buồng khám, chuyên khoa, cấu hình 3 ca và `syncTick` → render `staff/new_visit.php` (nhúng `_create_visit_panel.php` & `_intake_modals.php`).

#### 5. `StaffController::search_patient()` → `PatientModel::searchUnified()` *(Phục vụ Form B01 LT-05 & B02)*
- **Route & Method:** `GET/POST index.php?page=staff&action=search_patient` · **Quyền RBAC:** `stf_reception`.
- **Input & Validate:**
  - `q` (string, bắt buộc trừ khi `mode=recent`), `mode` (`live` | `full` | `recent`), `trang` (`>= 1`), `so_dong_moi_trang` (`1..50`, mặc định `15`).
  - Chuẩn hóa từ khóa: `chuan_hoa_chuoi_khong_dau($q)` cho tên; lọc chữ số + tự chuyển `+84`/`84` → `0` cho SĐT.
- **Bảng DB:** `ho_so_benh_nhi`, `phieu_hen_kham`, `benh_an_dien_tu_emr`.
- **Logic từng bước:**
  1. Tìm các hồ sơ bé thật (loại trừ placeholder) khớp theo tên bé không dấu, tên phụ huynh không dấu, `so_dien_thoai_tra_cuu`, hoặc `so_dien_thoai_phu`.
  2. Chế độ `live`: giới hạn `LIMIT 15` phản hồi tức thì; chế độ `full`: áp dụng `BoKiemTraDuLieu::chuan_hoa_phan_trang()`.
  3. Tìm thêm các lịch hẹn đang hiệu lực (kể cả lịch đặt nhanh chưa có hồ sơ bé `is_placeholder_child = true`) khớp từ khóa.
  4. Với từng hồ sơ bé trả về, gắn kèm: `sdt_che_giua` (`090xxx4567`), `pending_appointment` (lịch hôm nay nếu có), `other_day_appointment` (lịch ngày khác nếu có → kích hoạt nút mở Form LT-07), `has_history` và `visit_count`.
  5. **Tuyệt đối không** trả cờ chặn tài khoản bị khóa tại quầy (khách bị khóa online vẫn được khám trực tiếp tại quầy).
- **Nhánh `else`:** Không khớp hồ sơ nào → `200`, `success: true`, `ma_ket_qua: 'DANH_SACH_RONG'`, `patients: []`, `appointments: []` để UI hiện nút tự điền tạo hồ sơ mới.

#### 6. `StaffController::patient_profile()` → `PatientModel::find()` *(Phục vụ click dòng & bước tiếp nối LT-08/LT-09)*
- **Route & Method:** `GET index.php?page=staff&action=patient_profile&id={id}` · **Quyền RBAC:** `stf_reception`.
- **Logic:** Tra cứu `ho_so_benh_nhi` theo `ma_benh_nhi_id`, tính cờ `needs_lt08 = empty($pat) || !WorkflowStore::isChildProfileComplete($pat)` (thiếu tên thật hoặc ngày sinh). Trả JSON `{success: true, patient, needs_lt08}`.

#### 7. `StaffController::mark_arrived()` → `AppointmentModel::markArrived()` *(Nút 1-click "Tiếp nhận" trên lịch hẹn)*
- **Route & Method:** `POST index.php?page=staff&action=mark_arrived` · **Quyền RBAC:** `stf_reception_checkin` · **CSRF:** Bắt buộc.
- **Input:** `id` (bắt buộc — `ma_phieu_hen_id`), `prepare_only` (`0`/`1`).
- **Bảng DB:** `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `cau_hinh_he_thong` (meta `wf_appt_{id}`).
- **Logic từng bước:**
  1. Tìm phiếu hẹn; nếu không tồn tại hoặc đã `DA_HUY`/`HOAN_TAT` → trả `422`.
  2. Kiểm tra nếu ngày hẹn khác hôm nay → trả mã `KHACH_DI_NHAM_NGAY` kèm ngày cũ để UI mở Form LT-07.
  3. Kiểm tra nếu bác sĩ chỉ định đang tạm nghỉ vào hôm nay → trả `422 BAC_SI_DANG_NGHI` yêu cầu đổi BS trước.
  4. Kiểm tra hồ sơ bé (`needs_lt08`) và sinh hiệu (`needs_lt09`). Nếu `prepare_only = 1` → không đổi sớm sang `CHO_KHAM`, trả ngay `{appointment, patient, needs_lt08, needs_lt09}` để UI bật Modal LT-08 hoặc LT-09; khi xác nhận có mặt chính thức → ghi `arrived_at` để **khóa ngay quyền Đổi/Hủy** phía Phụ huynh.

#### 8. `StaffController::handle_wrong_date()` → `AppointmentModel::handleWrongDate()` *(Phục vụ Form A04 — LT-07)*
- **Route & Method:** `POST index.php?page=staff&action=handle_wrong_date` · **Quyền RBAC:** `stf_reception_checkin` · **CSRF:** Bắt buộc.
- **Input:** `id*` (ID phiếu hẹn), `mode*` (`doi_hom_nay` | `giu_lich_cu`), `reason` (tùy chọn).
- **Bảng DB:** `phieu_hen_kham`, `thong_bao`, `cau_hinh_he_thong` — **Bọc Transaction PDO**.
- **Logic từng bước:**
  1. Validate `id` và `mode` hợp lệ; tìm lịch hẹn (chặn lịch đã hủy/đã khám xong/hoặc đã có ngày là hôm nay).
  2. Nếu `mode = 'doi_hom_nay'`: Cập nhật `ngay_hen_kham = hôm nay` (cho toàn bộ nhóm `ma_nhom_dat_lich` nếu nhiều BS), ghi `ghi_chu_noi_bo` & `ly_do_uu_tien`, gửi thông báo đồng bộ lên Cổng Phụ huynh, tăng `SyncTick` → trả `{appointment}` để UI chuyển thẳng sang Modal LT-09.
  3. Nếu `mode = 'giu_lich_cu'`: Ghi nhận ghi chú nội bộ khách đã được nhắc quay lại đúng ngày hẹn, không thay đổi `ngay_hen_kham`.

#### 9. `StaffController::save_fixed_profile()` → `PatientProfileService::saveFixedProfile()` *(Phục vụ Form A01 & A02 — LT-08)*
- **Route & Method:** `POST index.php?page=staff&action=save_fixed_profile` · **Quyền RBAC:** `stf_reception_checkin` · **CSRF:** Bắt buộc.
- **Input & Validate (`BoKiemTraDuLieu`):**
  - Bắt buộc: `parent_name` (`kiem_tra_ho_ten`), `phone` (`chuan_hoa_va_kiem_tra_sdt` → chuẩn `0xxxxxxxxx`), `child_name` (`kiem_tra_ho_ten`), `dob` (`kiem_tra_ngay_sinh_be`, không ở tương lai, tuổi nhi hợp lệ), `gender` (`Nam`/`Nữ`).
  - Tùy chọn: `national_id`, `ghi_chu_ho_so` *(1 ô gộp duy nhất)*, `relation`, `secondary_phone` (validate chuẩn SĐT VN nếu có), `parent_cccd` (`12 chữ số` nếu có), `email` (`kiem_tra_email_tuy_chon`), `address`, `tao_tai_khoan_phu_huynh` (`0`/`1`).
  - **Tuyệt đối bỏ qua/không ghi** `weight` & `height` tại hàm này (chỉ cập nhật từ LT-09).
- **Bảng DB:** `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham`, `cau_hinh_he_thong` — **Bắt buộc bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tìm tài khoản Phụ huynh trong `nguoi_dung` theo `so_dien_thoai = $phone AND ma_vai_tro_id = 5`.
  2. Nếu chưa có và `tao_tai_khoan_phu_huynh = 1`: kiểm tra SĐT chưa thuộc nhân sự/vai trò khác → tạo tài khoản `ma_vai_tro_id = 5`, sinh mật khẩu ngẫu nhiên 8 ký tự (hoặc mật khẩu tạm có cờ buộc đổi lần đầu thay cho `'123456'` cứng) băm bằng `password_hash(..., PASSWORD_BCRYPT)` và trả mật khẩu tạm 1 lần duy nhất cho Lễ tân đưa khách. Nếu đã có → cập nhật bổ sung các trường phụ (`so_dien_thoai_phu`, `moi_quan_he`, `so_cccd`, `email_lien_he`, `dia_chi`) bằng `COALESCE(NULLIF(?, ''), ...)`.
  3. Rẽ nhánh theo chế độ:
     - `relink_patient_id > 0`: Liên kết lại toàn bộ nhóm lịch hẹn `apptId` sang hồ sơ thật đã chọn, xóa hồ sơ placeholder tạm (nếu có), cập nhật hồ sơ thật.
     - `patient_id` là placeholder: Gọi `WorkflowStore::promotePlaceholderPatient()` nâng cấp thành hồ sơ thật.
     - `mode = 'edit'` & `patient_id > 0`: Gọi `PatientModel::update()`.
     - `mode = 'new'` hoặc `mode = 'add_child'`: Kiểm tra trùng bé cùng gia đình (cùng SĐT + tên không dấu + ngày sinh → trả `422 TRUNG_HO_SO_BE` kèm `duplicates[]`), nếu không trùng → `PatientModel::create()`.
  4. Đồng bộ `ghi_chu_ho_so` sang `co_do_tien_su_di_ung` (phục vụ cảnh báo CDSS bên Bác sĩ).
  5. Nếu có `apptId > 0`: cập nhật `ma_benh_nhi_id`, `ho_ten_nguoi_giam_ho`, `so_dien_thoai_dat`, `ma_tai_khoan_phu_huynh` cho toàn bộ chân lịch trong cùng `ma_nhom_dat_lich`, xóa cờ `is_placeholder_child`.
  6. Tăng `SyncTick`, commit Transaction, trả `{success: true, patient, account_created}`.

#### 10. `StaffController::complete_checkin_vitals()` → `QueueModel::checkIn()` *(Phục vụ Form A03 — LT-09)*
- **Route & Method:** `POST index.php?page=staff&action=complete_checkin_vitals` · **Quyền RBAC:** `stf_reception_checkin` · **CSRF:** Bắt buộc.
- **Input & Validate:**
  - `patient_id*`, `appointment_db_id` (tùy chọn nếu khám vãng lai), `weight*` (`0.5..120 kg`), `height` (`30..200 cm`, tùy chọn), `temp*` (`34..43 °C`), `symptoms*` (không rỗng), `escort`, `escort_phone` (validate SĐT nếu nhập), `doctors[]` (mảng 0..N tên bác sĩ), `customer_note`, `reception_note`, `chi_so_mo_rong[]` (nếu có).
- **Bảng DB:** `ho_so_benh_nhi`, `phieu_hen_kham`, `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `ho_so_bac_si`, `buong_kham`, `thong_bao` — **Bắt buộc bọc Transaction PDO**.
- **Logic từng bước:**
  1. Kiểm tra hồ sơ bé tồn tại và hoàn chỉnh (`isChildProfileComplete`); nếu thiếu → trả `422 CAN_HO_SO_LT08` (`needs_lt08: true`).
  2. Chặn tạo trùng lượt nếu bé đang có lượt `waiting`/`in-progress` hôm nay cho cùng nhóm bác sĩ.
  3. Validate 4 chỉ số nền qua `BoKiemTraDuLieu::kiem_tra_chi_so_sinh_hieu()`; sai trường nào trả `loi_theo_truong`.
  4. Xác định danh sách bác sĩ: kiểm tra từng BS được chọn qua `DoctorModel::isDoctorOffOnDate($bs, hôm nay, giờ hiện tại)` — nếu có BS đang nghỉ → chặn `422 BAC_SI_DANG_NGHI`. Nếu bỏ trống `doctors[]` → tự động chọn BS đang trực có ít ca chờ nhất (`DoctorModel::available()`).
  5. Sinh mã lượt duy nhất trong ngày (`so_thu_tu`, `ma_nhom_kham` dùng chung nếu >= 2 BS).
  6. Tạo bản ghi `benh_an_dien_tu_emr` cho **từng bác sĩ** được chọn (`trang_thai_ca = 'CHO_KHAM'`, `hien_thi_ben_bac_si = 1`, lưu sinh hiệu mới đo & triệu chứng) và tạo dòng `hang_doi_kham_benh` (`trang_thai = 'waiting'`, `hien_thi_ben_bac_si = 1`, `ma_nhan_vien_tiep_nhan = actor_id`).
  7. Cập nhật ngược chỉ số gần nhất (`can_nang_kg`, `chieu_cao_cm`) vào `ho_so_benh_nhi` (chỉ đọc bên Cổng Phụ huynh).
  8. Nếu có `appointment_db_id`: chuyển `phieu_hen_kham.trang_thai_lich_hen = 'DA_CHECK_IN'`, đánh dấu `vitals_completed = true`.
  9. Gửi thông báo cho Bác sĩ & Phụ huynh, tăng `SyncTick`, commit Transaction.

#### 11. `StaffController::queue_reassign_doctor()` → `QueueModel::reassignDoctors()` *(Phục vụ Form A05 — Đổi BS hàng đợi)*
- **Route & Method:** `POST index.php?page=staff&action=queue_reassign_doctor` · **Quyền RBAC:** `stf_reception_queue_ops` · **CSRF:** Bắt buộc.
- **Input:** `number*` (mã lượt), `doctors[]*` (ít nhất 1 BS mới), `reason*`, `scope` (`single` | `all_for_doctor`), `old_doctor`.
- **Bảng DB:** `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `phieu_hen_kham`, `ho_so_bac_si`, `buong_kham`, `thong_bao` — **Bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tìm lượt chờ; **chặn cứng (`422 KHOA_THAO_TAC`)** nếu `trang_thai !== 'waiting'` (đã `in-progress`, `completed` hoặc `cancelled`).
  2. Kiểm tra toàn bộ bác sĩ mới đều đang trực (không `NGHI_CA`).
  3. Cập nhật `ma_bac_si_id`, `ma_buong_kham_id` của `hang_doi_kham_benh`; đồng bộ danh sách `benh_an_dien_tu_emr` trong `ma_nhom_kham` (thêm EMR cho BS mới bổ sung, ẩn/chuyển EMR của BS bị thay ra khi chưa khám); cập nhật `phieu_hen_kham` liên kết (nếu có).
  4. Ghi nhận lý do chuyển, gửi thông báo đồng bộ cho Phụ huynh & Bác sĩ, tăng `SyncTick`.

#### 12. `StaffController::queue_cancel()` → `QueueModel::cancel()` *(Phục vụ Form A06 — Hủy lượt khám)*
- **Route & Method:** `POST index.php?page=staff&action=queue_cancel` · **Quyền RBAC:** `stf_reception_queue_ops` · **CSRF:** Bắt buộc.
- **Input:** `number*`, `reason*`.
- **Bảng DB:** `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `phieu_hen_kham`, `thong_bao` — **Bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tìm lượt; **chặn cứng (`422 KHOA_THAO_TAC`)** nếu `trang_thai !== 'waiting'` (bác sĩ đã vào khám không được hủy lượt).
  2. Cập nhật `hang_doi_kham_benh`: `trang_thai = 'cancelled'`, `hien_thi_ben_bac_si = 0`, `ly_do_huy_luot = $reason`.
  3. Cập nhật toàn bộ `benh_an_dien_tu_emr` thuộc ca/nhóm khám này: `trang_thai_ca = 'DA_HUY'`, `hien_thi_ben_bac_si = 0` (**khóa & ẩn tuyệt đối** khỏi màn hình Bác sĩ).
  4. Nếu có `ma_phieu_hen_id`: đồng bộ trạng thái hủy lượt sang `phieu_hen_kham`, gửi thông báo Phụ huynh, tăng `SyncTick`.

#### 13. `StaffController::mark_no_show()` *(Nút 1-click "Vắng mặt")*
- **Route & Method:** `POST index.php?page=staff&action=mark_no_show` · **Quyền RBAC:** `stf_reception_queue_ops` · **CSRF:** Bắt buộc.
- **Logic:** Gọi `AppointmentModel::cancel($id, 'Khách vắng mặt không đến theo lịch', ['no_show' => true, 'actor' => 'staff'])` → chặn nếu đã check-in vào khám; đặt `trang_thai_lich_hen = 'DA_HUY'` + cờ meta `no_show = true` để hiển thị đúng ở nhánh `Khách vắng mặt` (tab Đã hủy của Danh sách khám) chứ không lẫn vào Lịch đã hủy trước giờ khám.

#### 14. `StaffController::walkin_no_show_recheck()` → `AppointmentModel::recheckNoShow()` *(Nút 1-click "Tiếp nhận lại")*
- **Route & Method:** `POST index.php?page=staff&action=walkin_no_show_recheck` · **Quyền RBAC:** `stf_reception_checkin` · **CSRF:** Bắt buộc.
- **Logic:** Tách SQL ra khỏi Controller đưa vào `AppointmentModel::recheckNoShow($id)` (bọc Transaction):
  1. Kiểm tra bắt buộc `workflow_status === 'khach_vang_mat'` (chặn ghi đè lịch đang khám/hoàn tất).
  2. Mở rộng sang tất cả ID trong cùng `ma_nhom_dat_lich`, cập nhật `ngay_hen_kham = hôm nay`, `trang_thai_lich_hen = 'DA_XAC_NHAN'`, xóa `ly_do_huy`/`thoi_diem_huy`, gắn `no_show = false` và `rechecked_at = now` (chống bị `sweepNoShowAppointments` quét lại ngay lập tức).
  3. Tăng `SyncTick`, trả `{appointment, patient, needs_lt08}` để UI mở ngay Form LT-08 hoặc LT-09.

---

### 📅 PHÂN HỆ 2B: QUẢN LÝ LỊCH HẸN (8 Controller Actions + 7 Hàm Service/Model)

#### 15. `StaffController::appointments()` *(Kế thừa & Hỗ trợ phân trang Server)*
- **Route & Method:** `GET index.php?page=staff&action=appointments` · **Quyền RBAC:** `stf_appointments`.
- **Logic:** Chạy `sweepNoShowAppointments()` → tải dữ liệu lịch hẹn (2 nhóm `Lịch hiệu lực`: `da_dat_lich`, `chua_den`; `Lịch đã hủy`: `da_huy`), danh sách bác sĩ, chuyên khoa, cấu hình 3 ca, `maxPerSlot`, cảnh báo BS tạm nghỉ, số lượng tab Badge → render `staff/appointments.php`.

#### 16. `StaffController::appointments_list()` *(Tái sử dụng & Nâng cấp cho phân trang Server-side)*
- **Route & Method:** `GET index.php?page=staff&action=appointments_list` · **Quyền RBAC:** `stf_appointments`.
- **Input:** `tab` (`active` | `cancelled` | `all`), `q` (tìm không dấu), `doctor`, `shift`, `type`, `date_from`, `date_to`, `history` (`has_history` | `no_history`), `trang`, `so_dong_moi_trang` (`1..50`, mặc định `15`).
- **Logic:** Lọc trực tiếp bằng điều kiện SQL + `LIMIT/OFFSET`, tính `stt_dong` liên tục qua từng trang bằng `BoKiemTraDuLieu::chuan_hoa_phan_trang()`, trả `DANH_SACH_RONG` nếu 0 bản ghi. *(Giúp thay thế việc đổ toàn bộ lịch ra DOM khi dữ liệu > 500 dòng).*

#### 17. `StaffController::slots_schedule()` → `WorkflowStore::buildShiftSchedule()` *(API nạp khung giờ 3 ca động)*
- **Route & Method:** `GET/POST index.php?page=staff&action=slots_schedule` · **Quyền RBAC:** `stf_appointments`.
- **Input:** `date` (`YYYY-MM-DD`), `doctors[]` (mảng tên/ID BS), `specialty`, `exclude_id` (ID lịch đang sửa/hoàn tác).
- **Bảng DB:** `cau_hinh_ca_kham`, `phieu_hen_kham`, `ho_so_bac_si`, `ca_truc_tuan_mau`, `cau_hinh_he_thong`.
- **Logic từng bước:**
  1. Nếu `exclude_id > 0`, tự động gọi `lay_danh_sach_id_nhom_lich_hen($exclude_id)` lấy toàn bộ ID cùng `ma_nhom_dat_lich` để loại trừ khi đếm slot kín (tránh báo kín giả khung giờ hiện tại của chính lịch đang sửa).
  2. Đọc 3 ca khám động từ `cau_hinh_ca_kham` (`Sáng`, `Chiều`, `Tối`, `do_dai_khung_phut`).
  3. Kiểm tra khóa ca cho ngày yêu cầu: ngày quá khứ → khóa toàn bộ; hôm nay → khóa các ca đã kết thúc (`CA_DA_KET_THUC`) và ca đang diễn ra (`CA_DANG_DIEN_RA`).
  4. Tính số slot đã đặt của từng BS theo từng khung giờ so với `max_per_slot` và trạng thái nghỉ `isDoctorOffOnDate()`. Nếu chọn `>= 2 BS`, kiểm tra khả năng xếp khung nối tiếp liên hoàn.
  5. Trả JSON ma trận 3 ca + danh sách bác sĩ khả dụng từng khung giờ.

#### 18. `StaffController::create_appointment()` → `AppointmentModel::createBookingGroup()` *(Phục vụ Form A08 — LT-06)*
- **Route & Method:** `POST index.php?page=staff&action=create_appointment` · **Quyền RBAC:** `stf_appointments_create` · **CSRF:** Bắt buộc.
- **Input & Validate:**
  - Bắt buộc: `phone*` (chuẩn hóa SĐT VN 10 số), `parent_name*`, `date*` (`>= hôm nay`), `time*`.
  - Tùy chọn: `patient_id`, `patient` (tên bé), `dob` (validate ngày sinh nếu nhập), `gender`, `national_id`, `doctor_ids[]` (0..N BS), `specialty`, `type` (`Tại quầy`), `notes`, `confirm_replace` (`0`/`1`).
- **Bảng DB:** `ho_so_benh_nhi`, `phieu_hen_kham`, `ho_so_bac_si`, `buong_kham`, `thong_bao`, `cau_hinh_ca_kham` — **Bắt buộc bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tự khớp `patient_id` nếu nhân viên gõ tay tên bé trùng với hồ sơ hiện có cùng SĐT.
  2. Tự suy luận `hinh_thuc_kham`: có `ma_luot_kham_truoc` → `TAI_KHAM`; chọn `>= 1 BS` → `DICH_DANH_BAC_SI`; bỏ trống BS → `KHAM_THUONG`.
  3. Kiểm tra toàn bộ BS được chọn không tạm nghỉ vào ngày/giờ đặt (`isDoctorOffOnDate`).
  4. Kiểm tra khóa ca (`isShiftLockedForDate`): nếu ca đang diễn ra/đã kết thúc → trả `422 CA_DANG_DIEN_RA` kèm `so_ca_cho_theo_bac_si` để Lễ tân tư vấn khách khám trực tiếp tại quầy (chuyển `new_visit`).
  5. **Quy tắc 1 lịch mở / 1 bé (chống trùng lịch):** Nếu bé có hồ sơ thật và đang có lịch mở:
     - Đã check-in tại phòng khám → chặn cứng `422 BE_DANG_TAI_PHONG_KHAM`.
     - Chưa check-in & chưa xác nhận (`confirm_replace = 0`) → trả `200`, `conflict: true`, `ma_ket_qua: 'TRUNG_LICH_BE'` kèm `existing` để UI mở Popup xác nhận.
     - Đã xác nhận (`confirm_replace = 1`) → gọi `AppointmentModel::reschedule()` cập nhật thay thế lịch cũ.
  6. Nếu không trùng: trong Transaction PDO, xác thực slot trống & tự xếp khung giờ nối tiếp nếu `>= 2 BS` (`validateAndPlanBookingSlots`). Nếu bất kỳ BS nào kín slot → `rollBack()` toàn bộ (không lưu nửa vời).
  7. Tạo 1..N dòng trong `phieu_hen_kham` chung `ma_nhom_dat_lich`, không tạo hồ sơ bé giả nếu không có tên bé (`ma_benh_nhi_id = NULL` hoặc placeholder chuẩn), gửi thông báo lên Cổng Phụ huynh, tăng `SyncTick`.

#### 19. `StaffController::update_appointment()` → `AppointmentModel::update()` *(Phục vụ Form A09 — LT-02)*
- **Route & Method:** `POST index.php?page=staff&action=update_appointment` · **Quyền RBAC:** `stf_appointments_edit` · **CSRF:** Bắt buộc.
- **Input:** `id*`, `parent_name*`, `phone*`, `patient`, `dob`, `gender`, `national_id`, `date*`, `time*`, `doctor` (`any` hoặc tên BS), `reason`, `notes`.
- **Bảng DB:** `phieu_hen_kham`, `ho_so_benh_nhi`, `ho_so_bac_si`, `thong_bao` — **Bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tìm lịch hẹn; chặn sửa ngày/giờ/BS nếu lịch đã vào `CHO_KHAM`/`DANG_KHAM`/`HOAN_TAT`/`DA_HUY`.
  2. Kiểm tra BS mới (nếu khác `any`) không nghỉ vào ngày/giờ mới (`isDoctorOffOnDate`).
  3. Kiểm tra ca khám mới không bị khóa & slot còn trống (loại trừ chính nhóm lịch hiện tại). Nếu kín → trả `409 SLOT_CONFLICT`.
  4. Bảo toàn loại lịch `TAI_KHAM` nếu nhân viên không chủ động đổi loại lịch; tăng `so_lan_doi_lich` nếu thay đổi ngày/giờ.
  5. Ghi `thoi_diem_cap_nhat`, xóa cờ `co_khach_vua_cap_nhat`, gửi thông báo đồng bộ cho Phụ huynh, tăng `SyncTick`.

#### 20. `StaffController::cancel_appointment()` → `AppointmentModel::cancel()` *(Phục vụ Form A11 — Hủy 1 lịch)*
- **Route & Method:** `POST index.php?page=staff&action=cancel_appointment` · **Quyền RBAC:** `stf_appointments_cancel` · **CSRF:** Bắt buộc.
- **Input:** `id*`, `reason*`.
- **Bảng DB:** `phieu_hen_kham`, `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `thong_bao` — **Bọc Transaction PDO**.
- **Logic:** Kiểm tra lịch chưa `DANG_KHAM`/`HOAN_TAT` → hủy toàn bộ chân lịch trong cùng `ma_nhom_dat_lich` (`trang_thai_lich_hen = 'DA_HUY'`, `ly_do_huy`, `thoi_diem_huy`) → nếu đã lỡ tạo hàng chờ `waiting`, tự gọi `QueueModel::cancel()` để ẩn khỏi Bác sĩ → đẩy vào Tab `Lịch đã hủy` & thông báo Phụ huynh.

#### 21. `StaffController::bulk_cancel_appointments()` → `AppointmentModel::bulkCancel()` *(Phục vụ Form A11 — Hủy hàng loạt)*
- **Route & Method:** `POST index.php?page=staff&action=bulk_cancel_appointments` · **Quyền RBAC:** `stf_appointments_cancel` · **CSRF:** Bắt buộc.
- **Input:** `ids[]*` (mảng ID lịch cần hủy), `reason*`.
- **Logic:** Validate `ids` không rỗng → lặp hủy an toàn trong **1 Transaction PDO** (chỉ hủy các lịch ở trạng thái `DA_XAC_NHAN`/`CHO_XAC_NHAN`, bỏ qua/báo lỗi nếu có lịch đã vào khám) → trả số lượng thực hủy (`count`), tăng `SyncTick`.

#### 22. `StaffController::restore_appointment()` → `AppointmentModel::restore()` *(Phục vụ Form A10 — Hoàn tác lịch đã hủy)*
- **Route & Method:** `POST index.php?page=staff&action=restore_appointment` · **Quyền RBAC:** `stf_appointments_cancel` · **CSRF:** Bắt buộc.
- **Input:** `id*`, `date*`, `time*`, `notes`.
- **Logic:**
  1. Kiểm tra lịch đang ở trạng thái `DA_HUY` (không phải `khach_vang_mat`).
  2. Kiểm tra ngày/giờ đích không ở quá khứ, không rơi vào ca đang diễn ra/kết thúc, bác sĩ không nghỉ và slot còn trống. Nếu kín → trả `422 SLOT_CU_KHONG_KHA_DUNG` kèm dữ liệu cũ để chọn giờ khác.
  3. Kiểm tra quy tắc 1 lịch mở/bé tránh khôi phục đè lên lịch mới mà phụ huynh đã tự đặt lại.
  4. Khôi phục `trang_thai_lich_hen = 'DA_XAC_NHAN'`, xóa `ly_do_huy`/`thoi_diem_huy`, gửi thông báo Phụ huynh, tăng `SyncTick`.

#### 23. `StaffController::reassign_doctor()` → `DoctorAbsenceService::handleAbsence()` *(Phục vụ Form A12 — LT-04 BS nghỉ đột xuất)*
- **Route & Method:** `POST index.php?page=staff&action=reassign_doctor` · **Quyền RBAC:** `stf_appointments_edit` · **CSRF:** Bắt buộc.
- **Input:** `absent_doctor_id`, `absent_doctor*`, `reassign_action*` (`reassign` | `reschedule` | `cancel`), `date_from`, `date_to`, `absent_reason`, `replacement_doctor`, `new_date`, `new_time`, `selected_ids[]`.
- **Bảng DB:** `ho_so_bac_si`, `phieu_hen_kham`, `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `thong_bao` — **Bắt buộc bọc Transaction PDO**.
- **Logic từng bước:**
  1. Xác thực bác sĩ nghỉ tồn tại.
  2. Kiểm tra điều kiện theo `reassign_action`:
     - `reassign`: Bắt buộc có `replacement_doctor` khác BS nghỉ, không đang nghỉ, và **cùng chuyên khoa** (`ma_chuyen_khoa_id` trùng khớp trừ khi có cờ ghi đè rõ ràng).
     - `reschedule`: Bắt buộc có `new_date` + `new_time` hợp lệ & còn slot.
     - `cancel`: Hủy các lịch bị chọn kèm lý do BS nghỉ.
  3. Lọc toàn bộ lịch hẹn đang mở (`waiting`/`checked_in`) của BS nghỉ nằm trong `selected_ids[]` và khoảng `[date_from, date_to]`, áp dụng hành động tương ứng.
  4. Riêng nhánh `reassign`: đồng thời điều chuyển các lượt `hang_doi_kham_benh` đang `waiting` (bảo toàn các bác sĩ đồng khám khác nếu ca nhiều BS) và các ca lâm sàng mở (`reassignOpenClinicalCases`).
  5. Cập nhật `ho_so_bac_si`: `trang_thai_realtime = 'NGHI_CA'`, `nghi_tu`, `nghi_den`, `ly_do_nghi`.
  6. Gửi thông báo đồng bộ cho toàn bộ phụ huynh bị ảnh hưởng, tăng `SyncTick`, commit Transaction.

---

### 💳 PHÂN HỆ 3: QUẢN LÝ HÓA ĐƠN & THU NGÂN (7 Controller Actions + 6 Hàm Model)

#### 24. `StaffController::billing()` *(Tối ưu — Bổ sung bộ lọc & phân trang Server)*
- **Route & Method:** `GET index.php?page=staff&action=billing` · **Quyền RBAC:** `stf_cashier`.
- **Logic:** Truy vấn danh sách hóa đơn (hỗ trợ lọc `status`, `q`, phân trang), tính KPI tổng chờ thu & tổng đã thu thực tế (trừ hoàn tiền) bằng 1 câu SQL `SUM/COUNT` thay vì lặp mảng nhiều lần → render `staff/billing.php`.

#### 25. `StaffController::invoice_for_patient()` → `InvoiceModel::findOrBuildForVisit()` *(Phục vụ Popup Thu ngân A07 tại `reception.php`)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_for_patient` · **Quyền RBAC:** `stf_cashier` · **CSRF:** Bắt buộc.
- **Input:** `invoice_id`, `emr_id`, `patient`, `phone`, `doctor`.
- **Bảng DB:** `hoa_don_vien_phi`, `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`.
- **Logic từng bước:**
  1. Thứ tự tìm hóa đơn đã tồn tại (bỏ qua hóa đơn `DA_HUY`): theo `invoice_id` → theo `ma_nhom_kham` (hóa đơn gộp nhiều BS) → theo toàn bộ `ma_benh_an_id` cùng nhóm khám → fallback theo SĐT + **khớp chính xác tên bé không dấu** (tránh mở nhầm hóa đơn anh/chị em cùng SĐT).
  2. Nếu chưa có hóa đơn: tổng hợp đủ 3 nguồn phí (`ClinicService::aggregateVisitGroupBilling()` cho ca nhiều BS: tổng tiền khám các BS + dịch vụ CLS + thuốc; không tính tiền vật tư tiêu hao) và tạo mới hóa đơn `CHO_THANH_TOAN`.
  3. Trả JSON chi tiết hóa đơn kèm `per_doctor`, `services`, `medications`.

#### 26. `StaffController::invoice_create()` → `InvoiceModel::createStandalone()` *(Phục vụ Form A13 — Tạo HĐ lẻ)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_create` · **Quyền RBAC:** `stf_cashier_create` · **CSRF:** Bắt buộc.
- **Input & Validate:** `patient*` (`kiem_tra_ho_ten`), `phone*` (`chuan_hoa_va_kiem_tra_sdt`), `exam_fee*` (`>= 0`, mặc định theo cấu hình phòng khám), `doctor` (tùy chọn).
- **Bảng DB:** `ho_so_benh_nhi`, `benh_an_dien_tu_emr`, `hoa_don_vien_phi` — **Bọc Transaction PDO**.
- **Logic (khắc phục AUD-10):**
  1. Tìm hồ sơ bé khớp SĐT + tên không dấu. Nếu chưa có hồ sơ bé thật → yêu cầu truyền `patient_id` từ tìm kiếm hoặc đánh dấu rõ là hồ sơ thu lẻ thay vì tự bịa `dob = -2 years` làm rác dữ liệu y khoa.
  2. Tìm bệnh án trong ngày (hoặc tạo phiếu khám liên kết hợp lệ), sinh mã hóa đơn duy nhất `INV-YYYYMMDD-XXX` (chống trùng bằng sequence/lock), lưu `hoa_don_vien_phi` ở trạng thái `CHO_THANH_TOAN`.

#### 27. `StaffController::invoice_set_medications()` → `InvoiceModel::setMedications()` *(Phục vụ Form A07 & A14)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_set_medications` · **Quyền RBAC:** `stf_cashier_pay` · **CSRF:** Bắt buộc.
- **Input:** `id*` (mã hóa đơn), `medications*` (JSON mảng `{med_id, name, qty, selected}`).
- **Bảng DB:** `hoa_don_vien_phi`, `danh_muc_thuoc`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc` — **Bọc Transaction PDO**.
- **Logic từng bước:**
  1. Tra hóa đơn trực tiếp bằng `WHERE ma_dinh_danh_hoa_don = ?` (khắc phục N+1). Chặn cứng nếu hóa đơn không ở trạng thái `CHO_THANH_TOAN`.
  2. **Bảo mật giá:** Tra lại `gia_ban_le_niem_yet` từ bảng `danh_muc_thuoc` theo `med_id` ở phía Server (không tin tuyệt đối `price` gửi từ JS Client!), chuẩn hóa `qty >= 1` và kiểm tra tồn kho khả dụng cảnh báo sớm.
  3. Tính lại `tien_thuoc_phong_kham`, `tong_tien_phai_thanh_toan = tien_kham + tien_dv + tien_thuoc`, `med_choice` (`none`/`partial`/`full`) và cập nhật `hoa_don_vien_phi`.
  4. Gọi `DispensingModel::syncSelectedByInvoice()` đồng bộ chính xác danh sách thuốc chọn mua (kể cả thuốc mua thêm tại quầy hoặc bỏ mua) sang `don_thuoc_dien_tu` & `chi_tiet_don_thuoc`.

#### 28. `StaffController::invoice_pay()` → `InvoiceModel::pay()` *(Phục vụ A07 & nút VietQR/Tiền mặt trên `billing.php`)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_pay` · **Quyền RBAC:** `stf_cashier_pay` · **CSRF:** Bắt buộc.
- **Input:** `id*` (mã hóa đơn), `method*` (`cash` | `vietqr` | `card`).
- **Bảng DB:** `hoa_don_vien_phi`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `phieu_hen_kham`, `thong_bao` — **BẮT BUỘC bọc Transaction PDO + khóa dòng `FOR UPDATE`** (khắc phục AUD-02).
- **Logic từng bước:**
  1. `SELECT ... FROM hoa_don_vien_phi WHERE ma_dinh_danh_hoa_don = ? FOR UPDATE`.
  2. Kiểm tra trạng thái phải là `CHO_THANH_TOAN`; nếu đã `DA_THANH_TOAN`/`CHO_DUYET_HUY`/`DA_HUY`/`DA_HOAN_TIEN` → `rollBack()` và trả `422`.
  3. Quy đổi phương thức sang ENUM DB (`TIEN_MAT_TAI_QUAY` / `VIETQR_CHUYEN_KHOAN` / `THE_NGAN_HANG`), ghi `ma_thu_ngan_nguoi_dung_id`, `thoi_diem_xac_nhan_thu_tien = NOW()`, `trang_thai_thanh_toan = 'DA_THANH_TOAN'`.
  4. Đồng bộ thuốc mua và kích hoạt đơn thuốc sang `CHO_CAP_PHAT` (`DispensingModel::activateByInvoice`).
  5. Sinh tự động lịch hẹn tái khám nếu bác sĩ có điền `ngay_hen_tai_kham` trên bệnh án (`ClinicService::materializeFollowUpAppointmentsForInvoice`).
  6. Commit Transaction → gửi thông báo thanh toán thành công cho Phụ huynh & tăng `SyncTick`.

#### 29. `StaffController::invoice_request_cancel()` → `InvoiceModel::requestCancel()` *(Phục vụ Form A16)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_request_cancel` *(hợp nhất với `invoice_cancel`)* · **Quyền RBAC:** `stf_cashier_cancel_refund` · **CSRF:** Bắt buộc.
- **Input:** `id*`, `reason*`.
- **Bảng DB:** `hoa_don_vien_phi`, `don_thuoc_dien_tu`, `thong_bao`.
- **Logic:** Chặn nếu hóa đơn đã thanh toán (phải dùng quy trình hoàn tiền), đang chờ duyệt hủy, đã hủy, hoặc đơn thuốc đã `DA_CAP_PHAT` → chuyển `trang_thai_thanh_toan = 'CHO_DUYET_HUY'`, lưu `cancel_request` (người đề nghị, lý do, thời gian) vào `chi_tiet_hoa_don`, tạo thông báo cho `ADMIN`, tăng `SyncTick`.

#### 30. `StaffController::invoice_refund()` → `InvoiceModel::requestRefund()` *(Phục vụ Form A15)*
- **Route & Method:** `POST index.php?page=staff&action=invoice_refund` · **Quyền RBAC:** `stf_cashier_cancel_refund` · **CSRF:** Bắt buộc.
- **Input:** `id*`, `amount*`, `method*` (`bank` | `cash`), `reason*`.
- **Bảng DB:** `hoa_don_vien_phi`, `thong_bao`.
- **Logic:**
  1. Kiểm tra hóa đơn đang `DA_THANH_TOAN` và không ở trạng thái `CHO_DUYET_HOAN`.
  2. **Quy tắc tài chính cứng (Chỉ hoàn tiền thuốc):** Tính `remain = max(0, tien_thuoc_phong_kham - tien_hoan_tra)`. Nếu `tien_thuoc_phong_kham <= 0` hoặc `amount <= 0` hoặc `amount > remain` → từ chối `422` (không bao giờ hoàn tiền khám hay dịch vụ CLS).
  3. Chuyển `trang_thai_thanh_toan = 'CHO_DUYET_HOAN'`, lưu chi tiết yêu cầu hoàn vào `chi_tiet_hoa_don` (`refund_request`), gửi thông báo tới `ADMIN` chờ phê duyệt, tăng `SyncTick`.

---

### 🧪 PHÂN HỆ 4: QUẢN LÝ DỊCH VỤ & VẬT TƯ Y TẾ (2 Controller Actions + 2 Hàm Service)

#### 31. `StaffController::services_supplies()` *(Tái cấu trúc — Tách SQL ra SupplyService)*
- **Route & Method:** `GET/POST index.php?page=staff&action=services_supplies`
- **Quyền RBAC:** `GET` → `stf_services_supplies_view` · `POST (restock_supply)` → `stf_services_supplies_restock` · **CSRF:** Bắt buộc khi POST.
- **Phục vụ Form:** Form A17 (`ss_action=restock_supply`).
- **Logic GET:** Tải danh sách dịch vụ (`ClinicService::getServices(false)`) và danh sách vật tư (`ClinicService::getSupplies(false)`), tính 4 thẻ KPI, render `staff/services_supplies.php`.

#### 32. `SupplyService::restockSupply(int $supplyId, int $addQty, array $actor): array` *(Bổ sung mới — Tách từ Controller, khắc phục AUD-08)*
- **Input & Validate:** `supply_id > 0`, `add_qty` nguyên trong `[1, 5000]`.
- **Bảng DB:** `vat_tu_y_te`, `thong_bao` (hoặc nhật ký hệ thống) — **Bọc Transaction PDO**.
- **Logic:**
  1. Kiểm tra vật tư tồn tại (`SELECT ... FROM vat_tu_y_te WHERE ma_vat_tu_id = ? FOR UPDATE`).
  2. Cập nhật nguyên tử `UPDATE vat_tu_y_te SET ton_kho = ton_kho + ? WHERE ma_vat_tu_id = ?`.
  3. Ghi nhận người thực hiện & số lượng nhập bổ sung; tăng `SyncTick`; redirect PRG (`msg=supply_restocked`) hoặc trả JSON.

---

### 💊 PHÂN HỆ 5: QUẢN LÝ THUỐC & CẤP PHÁT FEFO — DÙNG CHUNG LỄ TÂN & DƯỢC SĨ (2 Controller Actions + 7 Hàm Service/Model)

> **Lưu ý kiến trúc:** Hiện tại phân hệ này được phục vụ qua `AdminController::pharmacy()` và `AdminController::dispense_order()` (đã mở quyền `adm_pharmacy_*` cho cả `LE_TAN` và `DUOC_SI`). Đề xuất **giữ 1 điểm vào thống nhất duy nhất** (tách logic vào `PharmacyFefoService`), gỡ bỏ hoàn toàn 3 endpoint trùng lặp cũ (`dispense_order`, `restock_medication`, `medication_shortage`) bên `StaffController`.

#### 33. `AdminController::pharmacy()` *(GET + POST Dispatcher — Tối ưu Validate & CSRF)*
- **Route & Method:** `GET/POST index.php?page=admin&action=pharmacy`
- **Quyền RBAC:** `GET` → `adm_pharmacy_view`; `POST` kiểm tra chi tiết theo từng `med_action`:
  - `add_med` → `adm_pharmacy_add` (Form A18)
  - `import_lot` → `adm_pharmacy_import` (Form A19)
  - `update_lot` → `adm_pharmacy_edit` (Form A20)
  - `dispose_lot` → `adm_pharmacy_dispose` (Form A21)
  - *(Ghi chú: 2 nhánh `update_med` & `delete_lot` hiện có trong Controller nhưng chưa có Form trên UI `pharmacy.php` — cần giữ có kiểm soát hoặc đồng bộ UI).*
- **Bắt buộc khắc phục AUD-07:** Thêm `<?= csrf_field() ?>` trực tiếp trong cả 4 thẻ `<form method="POST">` tại `app/views/admin/pharmacy.php`.

#### 34. `PharmacyFefoService::addMedication(array $data): array` *(Tối ưu từ `ClinicService::addMedication`, khắc phục AUD-05)*
- **Phục vụ Form A18** (`#modal-add-med`).
- **Input & Validate:** `name*`, `active_ingredient*`, `code` (nếu trống tự sinh `MED-XXXXXX`, **kiểm tra không trùng `ma_dinh_danh_thuoc`**), `price_sell*` (`>= 0`), `dosage_form` (thuộc ENUM 4 dạng bào chế hợp lệ), `qty` (`>= 0`), `expiry` (nếu `qty > 0` bắt buộc `expiry >= hôm nay`).
- **Bảng DB:** `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung` — **Bọc Transaction PDO**.
- **Logic:** Insert danh mục thuốc → nếu có số lượng đầu kỳ hoặc số lô thì Insert lô khởi tạo với `trang_thai_lo_thuoc = 'KHA_DUNG'` → Commit.

#### 35. `PharmacyFefoService::importLot(array $data): array` *(Tối ưu từ `ClinicService::importMedicationLot`)*
- **Phục vụ Form A19** (`#modal-import-lot`).
- **Input & Validate:** `med_id*` (phải tồn tại trong `danh_muc_thuoc`), `import_date*`, `expiry*` (**bắt buộc `expiry >= hôm nay`**, chặn nhập thuốc đã hết hạn), `qty*` (`>= 1`), `lot_no` (tự sinh theo ngày nhập nếu bỏ trống).
- **Bảng DB:** `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`.
- **Logic:** Chèn lô mới trạng thái `KHA_DUNG`, tăng `SyncTick`.

#### 36. `PharmacyFefoService::updateLot(array $data): array` *(Tối ưu từ `ClinicService::updateMedicationLot`)*
- **Phục vụ Form A20** (`#modal-edit-lot`).
- **Input & Validate:** `lot_id*`, `lot_no*` (không rỗng), `expiry*` (định dạng ngày hợp lệ), `qty*` (`>= 0`).
- **Bảng DB:** `kho_duoc_so_lo_han_dung`.
- **Logic:** Kiểm tra lô chưa bị `DA_HUY`; tự động cập nhật `trang_thai_lo_thuoc = 'HET_HAN'` nếu `expiry < hôm nay`, ngược lại giữ `KHA_DUNG`; lưu cập nhật.

#### 37. `PharmacyFefoService::disposeLot(array $data, array $actor): array` *(Tối ưu từ `ClinicService::disposeMedicationLot`, khắc phục AUD-02 & AUD-05)*
- **Phục vụ Form A21** (`#modal-dispose-lot`).
- **Input & Validate:** `lot_id*`, `qty*` (`1 <= qty <= so_luong_ton_kho_thuc_te` — **tuyệt đối không âm thầm hủy hết nếu vượt tồn**), `reason*` (không rỗng).
- **Bảng DB:** `kho_duoc_so_lo_han_dung`, `nhat_ky_xuat_huy_kho` — **Bắt buộc bọc Transaction PDO + `FOR UPDATE`**.
- **Logic:**
  1. Khóa dòng lô thuốc, kiểm tra `trang_thai_lo_thuoc !== 'DA_HUY'` và `qty <= so_luong_ton_kho_thuc_te`.
  2. Trừ tồn `remain = curQty - qty`; nếu `remain === 0` đặt `trang_thai_lo_thuoc = 'DA_HUY'`.
  3. Ghi dòng kiểm toán vào `nhat_ky_xuat_huy_kho` (kèm tên thuốc, số lô, số lượng hủy, lý do, `actor['full_name']`, thời gian).
  4. Commit Transaction & tăng `SyncTick`.

#### 38. `AdminController::dispense_order()` → `DispensingModel::dispenseAll()` + `MedicationModel::dispense()` *(Nút 1-click Cấp phát FEFO)*
- **Route & Method:** `POST index.php?page=admin&action=dispense_order` · **Quyền RBAC:** `adm_pharmacy_dispense` · **CSRF:** Bắt buộc.
- **Input:** `id*` (mã đơn thuốc `PRES-...` hoặc `ma_don_thuoc_id`).
- **Bảng DB:** `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `hoa_don_vien_phi`, `kho_duoc_so_lo_han_dung`, `thong_bao` — **Đã có Transaction PDO (bổ sung `FOR UPDATE` chống race-condition)**.
- **Logic từng bước:**
  1. Tìm đơn trực tiếp bằng `WHERE` (khắc phục N+1 `DispensingModel::find()`).
  2. Kiểm tra điều kiện tiên quyết: đơn đang ở `CHO_CAP_PHAT` (chặn `CHO_THANH_TOAN`, `DA_CAP_PHAT`, `THIEU_THUOC`), có ít nhất 1 dòng `duoc_chon_mua = 1`, và hóa đơn liên kết **không** ở trạng thái `CHO_DUYET_HUY`/`DA_HUY`/`DA_HOAN_TIEN`.
  3. Mở Transaction PDO, khóa các lô thuộc thuốc cần cấp phát: chỉ lấy lô `trang_thai_lo_thuoc = 'KHA_DUNG' AND so_luong_ton_kho_thuc_te > 0 AND han_su_dung_fefo >= hôm nay` sắp theo `ORDER BY han_su_dung_fefo ASC, ma_lo_kho_id ASC` (**chuẩn FEFO — chặn tuyệt đối xuất lô hết hạn**).
  4. Kiểm tra tổng tồn còn hạn `>= so_luong_cap_phat`. Nếu bất kỳ 1 thuốc nào thiếu tồn → `rollBack()` **toàn bộ đơn** và trả `422 THIEU_TON_KHO_FEFO`.
  5. Khấu trừ lần lượt qua từng lô gần hạn nhất; cập nhật `don_thuoc_dien_tu` sang `DA_CAP_PHAT`, ghi `nguoi_cap_thuoc`, `thoi_gian_cap_phat`.
  6. Commit Transaction → gửi thông báo cho Phụ huynh, tăng `SyncTick`.
- **Khắc phục Frontend đồng bộ (AUD-01):** Đổi `kcToast(...)` → `showToast(...)` tại `app/views/admin/pharmacy.php` dòng 450 để hiển thị toast & reload đúng sau cấp phát.

---

### 🧩 TẦNG 3: CÁC HÀM HELPER & ĐỘNG CƠ DÙNG CHUNG CHO NHÂN VIÊN (Kế thừa từ `BoKiemTraDuLieu` & `WorkflowStore`)

| Nhóm Helper | Các hàm lõi chính | Vai trò đối với khối Nhân viên |
| :--- | :--- | :--- |
| **1. Validate & Chuẩn hóa (`BoKiemTraDuLieu`)** | `chuan_hoa_chuoi_khong_dau`, `chuan_hoa_va_kiem_tra_sdt`, `che_giua_so_dien_thoai`, `kiem_tra_ho_ten`, `kiem_tra_ngay_sinh_be`, `kiem_tra_email_tuy_chon`, `kiem_tra_cccd_tuy_chon`, `kiem_tra_chi_so_sinh_hieu` | Chuẩn hóa 100% đầu vào từ 21 biểu mẫu Nhóm A & 2 tra cứu Server Nhóm B; tự quy đổi `+84`, chống trùng SĐT, tính tuổi hiển thị chuẩn y khoa, bảo mật mật khẩu Bcrypt. |
| **2. Phân trang (`BoKiemTraDuLieu`)** | `chuan_hoa_phan_trang` | Kẹp an toàn `trang` & `so_dong_moi_trang` (`1..50`), tính `offset` & `stt_dong` liên tục cho danh sách hồ sơ, lịch hẹn, danh sách khám, hóa đơn. |
| **3. Động cơ 3 Ca & Slot (`WorkflowStore`)** | `getShiftConfig`, `detectShiftKey`, `isShiftLockedForDate`, `buildShiftSchedule`, `validateAndPlanBookingSlots`, `sweepNoShowAppointments` | Đọc cấu hình 3 ca động từ `cau_hinh_ca_kham`, khóa ca đang diễn ra/kết thúc, tự động xếp nối tiếp cho nhóm `>= 2 BS`, tự quét lịch quá giờ sang `khach_vang_mat`. |
| **4. Đồng bộ & Thông báo (`WorkflowStore` + `NotificationModel`)** | `bumpSyncTick`, `getSyncState`, `NotificationModel::create` | Đồng bộ real-time 2 chiều giữa Cổng Phụ huynh, Màn hình Bác sĩ, Quầy Lễ tân/Thu ngân/Dược và Admin qua `cau_hinh_he_thong` & bảng `thong_bao`. |

---

## 🗄️ PHẦN 6: BẢN ĐỒ ÁNH XẠ BẢNG CSDL (`database.sql` — 28 BẢNG)

Vai trò Nhân viên tương tác trực tiếp với **17 / 28 bảng** trong `database.sql`:

| Nhóm nghiệp vụ | Bảng CSDL sử dụng | Quyền thao tác của Nhân viên |
| :--- | :--- | :--- |
| **Tài khoản & Phân quyền** | `vai_tro`, `nguoi_dung` | `SELECT` kiểm tra đăng nhập/RBAC; `INSERT`/`UPDATE` tài khoản Phụ huynh (`ma_vai_tro_id = 5`) tại Form LT-08 |
| **Bác sĩ & Buồng khám** | `chuyen_khoa`, `ho_so_bac_si`, `buong_kham`, `ca_truc_tuan_mau` | `SELECT` phân bổ BS/buồng; `UPDATE` trạng thái nghỉ đột xuất (`ho_so_bac_si`) tại Form LT-04 |
| **Bệnh nhi, Lịch hẹn, Hàng đợi** | `ho_so_benh_nhi`, `phieu_hen_kham`, `hang_doi_kham_benh` | `SELECT`/`INSERT`/`UPDATE` cốt lõi của phân hệ Tiếp nhận & Quản lý Lịch khám |
| **Bệnh án & CLS** | `benh_an_dien_tu_emr`, `danh_muc_dich_vu`, `chi_dinh_dich_vu` | `INSERT` ca khám mới từ LT-09; `UPDATE` ẩn/hủy/chuyển BS khi đang `CHO_KHAM`; `SELECT` tính viện phí & tra cứu danh mục dịch vụ |
| **Kho Dược & Đơn thuốc FEFO** | `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `nhat_ky_xuat_huy_kho` | `SELECT`/`INSERT`/`UPDATE` quản lý danh mục, lô nhập, xuất hủy, đồng bộ chọn thuốc và trừ tồn FEFO khi cấp phát |
| **Vật tư & Hóa đơn** | `vat_tu_y_te`, `hoa_don_vien_phi` | `SELECT`/`UPDATE` nhập bổ sung vật tư; `SELECT`/`INSERT`/`UPDATE` lập hóa đơn, thu tiền, gửi yêu cầu hủy/hoàn |
| **Hệ thống & Đồng bộ** | `thong_bao`, `cau_hinh_he_thong`, `cau_hinh_ca_kham` | `SELECT` cấu hình 3 ca & cài đặt; `INSERT`/`UPDATE` thông báo đa vai trò và `SyncTick` |
| **Bảng KHÔNG dùng bởi Nhân viên** | `don_thuoc_mau`, `dich_vu_vat_tu`, `chi_tiet_vat_tu_emr`, `danh_gia_va_phan_hoi`, `nhat_ky_phan_quyen`, `lich_su_chat_ai` | Thuộc phạm vi Bác sĩ, Khách hàng hoặc Quản trị viên (Admin) |
| **Bảng đã bị xóa — CẤM truy vấn** | ~~`diem_danh_ca_lam`~~, ~~`cau_hinh_chi_so_do`~~ | Cần gỡ bỏ sạch khỏi `StaffController` và `AttendanceModel` |

---

## 📋 PHẦN 7: MA TRẬN ĐÁNH GIÁ & TỔNG HỢP LỘ TRÌNH CHUẨN HÓA

### 7.1. Ma trận So sánh Kiến trúc Hiện tại (As-Is) vs Thiết kế Chuẩn hóa (To-Be)

| Khía cạnh đánh giá | Hiện trạng mã nguồn (As-Is) | Thiết kế chuẩn hóa (To-Be) |
| :--- | :--- | :--- |
| **Độ phủ nghiệp vụ & RBAC** | ✅ Đã phủ tốt 42 chức năng, có 20 quyền con chi tiết và cơ chế đồng bộ 2 chiều `SyncTick`. | ✅ Giữ trọn 100% nghiệp vụ và 20 quyền con; thống nhất 1 đầu mối Dược (bỏ trùng lặp `StaffController` vs `AdminController`). |
| **Cấu trúc & Độ gọn mã nguồn** | ⚠️ `StaffController` phình to **2.256 dòng**, lẫn SQL trực tiếp, tồn tại 3 view chết + 22 endpoint không dùng + truy vấn 2 bảng đã bị xóa. | ✅ Tách gọn thành **31 action Controller + 23 hàm Service/Model**, loại bỏ 100% dead code & dead table queries. |
| **Tính toàn vẹn dữ liệu (ACID)** | ❌ `InvoiceModel::pay()`, `save_fixed_profile()`, `addMedication()`, `disposeMedicationLot()` thiếu Transaction & khóa dòng `FOR UPDATE`. | ✅ 100% nghiệp vụ ghi đa bảng & tài chính/tồn kho đều bọc Transaction PDO + khóa kiểm tra trạng thái. |
| **Hiệu năng truy vấn (SQL)** | ❌ N+1 query tại `InvoiceModel::find()`, `DispensingModel::find()`, `MedicationModel::find()`; gọi 3x `InvoiceModel::all()` trên Dashboard; lọc/phân trang toàn bộ bằng DOM JS. | ✅ Truy vấn `WHERE` đích danh có index cho `find()`, 1 lượt query KPI Dashboard, hỗ trợ lọc & phân trang Server-side chuẩn `15 dòng/trang`. |
| **Bảo mật & Validate** | ⚠️ 4 form Kho Dược thiếu `csrf_field()` server-side; thiếu kiểm tra trùng mã thuốc, giá âm, HSD quá khứ; gán cứng mật khẩu `'123456'`; tin tưởng `price` thuốc từ JS khi sửa đơn tại quầy. | ✅ Server-side `csrf_field()` cho 100% form POST; luôn tính giá thuốc từ `danh_muc_thuoc` ở Server; chặn HSD quá khứ/giá âm/vượt tồn; mật khẩu tạm sinh ngẫu nhiên. |
| **Các tình huống ngoại lệ (Edge Cases)** | ❌ Lỗi `kcToast is not defined` làm treo UI sau khi cấp phát thuốc; tạo hóa đơn lẻ âm thầm sinh bé giả 2 tuổi; 2 màn hình Thu ngân (`reception` vs `billing`) lệch khả năng chọn thuốc. | ✅ Sửa triệt để `showToast`; chuẩn hóa quy tắc tạo hóa đơn lẻ không làm rác `ho_so_benh_nhi`; thống nhất logic chọn thuốc giữa 2 quầy. |

### 7.2. Thứ tự ưu tiên khi chuyển sang giai đoạn Triển khai (Chưa thực hiện ở bước này)
1. **Ưu tiên 1 (Sửa lỗi nghiêm trọng & An toàn dữ liệu):** Vá bug `kcToast` tại `pharmacy.php`; thêm Transaction + `FOR UPDATE` cho `InvoiceModel::pay()`, `save_fixed_profile()`, `disposeMedicationLot()`, `addMedication()`; vá Validate Kho Dược và tính lại giá thuốc phía Server trong `invoice_set_medications()`.
2. **Ưu tiên 2 (Tối ưu hiệu năng & Gỡ lỗi ngầm):** Loại bỏ truy vấn tới `diem_danh_ca_lam` và `cau_hinh_chi_so_do`; viết lại `find()` theo `WHERE` đích danh cho `InvoiceModel`, `DispensingModel`, `MedicationModel`; gom truy vấn Dashboard về 1 lượt.
3. **Ưu tiên 3 (Tái cấu trúc sạch & Dọn dẹp Legacy):** Tách SQL ra khỏi `StaffController` (`services_supplies`, `walkin_no_show_recheck`, `save_fixed_profile`); nâng cấp phân trang Server-side cho `appointments`, `reception`, `billing`; dọn dẹp 3 view chết và 22 endpoint dư thừa sau khi kiểm thử hồi quy.
