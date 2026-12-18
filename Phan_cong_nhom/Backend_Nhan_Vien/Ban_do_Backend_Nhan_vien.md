# 🗺️ Bản Đồ Backend Vai Trò Nhân Viên (Chuẩn Sinh Viên — Dễ Đọc, Dễ Bảo Vệ)

Tài liệu này giúp bạn **tra cứu ngay trong 5 giây** khi giảng viên hỏi bất kỳ chức năng, biểu mẫu hay luồng lưu dữ liệu nào của vai trò **Nhân viên** trong bộ mã nguồn tại `Phan_cong_nhom/Backend_Nhan_Vien/`.

> [!IMPORTANT]
> **5 Điểm dễ hiểu nhất của bản thiết kế này:**
> 1. **Chỉ gồm đúng 2 file code PHP:** [StaffController.php](controllers/StaffController.php) (507 dòng) và [NhanVienModel.php](models/NhanVienModel.php) (1.106 dòng) — **đã áp dụng trực tiếp vào `app/` và đồng bộ đủ 9 màn hình giao diện**.
> 2. **100% cú pháp PHP cơ bản chuẩn sinh viên:** Chỉ dùng `if / else`, `foreach`, `switch` (đã loại bỏ hoàn toàn arrow function `static fn`, `array_filter`/`array_map` lồng nhau, `match`, `<=>`).
> 3. **100% tên hàm, tên biến và ô Form (`$_POST`/`$_GET`) tiếng Việt không dấu:** Đọc tên hàm biết ngay chức năng.
> 4. **1 chức năng / 1 biểu mẫu = 1 hàm ngắn riêng biệt (chia rõ Bước 1 → Bước 2 → Bước 3):** Kiểm tra quyền nằm ngay dòng đầu mỗi hàm Controller để mở ra là chỉ được ngay cho giảng viên.
> 5. **Đúng phạm vi nghiệp vụ đã chốt:** Đã lược bỏ **Tạo hóa đơn lẻ** và **Hủy hóa đơn**; xử lý **Quầy dược (FEFO)** trực tiếp trong vai trò Nhân viên.

---

## 1. Sơ Đồ Luồng Chạy MVC (Cực Dễ Giải Thích)

```mermaid
flowchart LR
    V["1. Giao diện Views<br/>(app/views/staff/*.php)<br/>Gửi GET / POST + CSRF"] --> R["2. Router<br/>(index.php)<br/>?page=staff&action=..."]
    R --> C["3. StaffController.php<br/>Kiểm tra đăng nhập, CSRF, quyền<br/>Bắt $_POST / $_GET"]
    C --> M["4. NhanVienModel.php<br/>Kiểm tra dữ liệu hợp lệ<br/>Gọi hàm có sẵn của hệ thống"]
    M --> DB[("5. Cơ sở dữ liệu<br/>database.sql<br/>(PDO MySQL / SQLite)")]
```

---

## 2. Tổng Quan File, Vị Trí Áp Dụng & Số Lượng Hàm

| STT | File trong `Backend_Nhan_Vien/` | Vị trí sẽ chép vào dự án (`app/`) | Số dòng | Tổng số hàm | Nhiệm vụ chính |
| :-: | :--- | :--- | :-: | :-: | :--- |
| 1 | [controllers/StaffController.php](controllers/StaffController.php) | `app/controllers/StaffController.php` | 499 | **42 hàm** (`__construct`, `index`, 9 mở trang View, 26 xử lý Form/nút bấm, 5 phụ trợ) | Tiếp nhận yêu cầu từ giao diện, kiểm tra quyền/CSRF, gọi `NhanVienModel` và trả kết quả (JSON hoặc Redirect + Thông báo) |
| 2 | [models/NhanVienModel.php](models/NhanVienModel.php) | `app/models/NhanVienModel.php` | 1.072 | **31 hàm** (30 hàm nghiệp vụ `public` + 1 hàm phụ trợ `tao_phan_hoi`) | Kiểm tra dữ liệu đầu vào (`BoKiemTraDuLieu`) và xử lý lưu/đọc CSDL qua các Model lõi có sẵn |
| — | **Tổng cộng** | **2 file code tinh gọn** | **1.571** | **73 hàm** *(30 hàm nghiệp vụ cốt lõi)* | **Giảm một nửa so với bản nặng trước đó; 0 lỗi cú pháp (`php -l`)** |

---

## 3. Bản Đồ 13 Biểu Mẫu (Form → View → Controller → Model → Bảng CSDL)

*(Đã bỏ Biểu mẫu Tạo hóa đơn lẻ & Hủy hóa đơn theo chốt ở Đặc tả mục 5).*

| # | Tên Biểu mẫu | File View (`app/views/staff/...`) | Đường dẫn gửi Form (`action=`) | Hàm Controller (`StaffController`) | Các ô `$_POST` / `$_GET` bắt vào | Hàm Model (`NhanVienModel`) | Bảng CSDL tác động |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **1** | **Tra cứu nhanh hồ sơ & lịch hẹn** | `reception.php`, `new_visit.php` | `tra_cuu_ho_so` | `tra_cuu_ho_so()` (L195) | `tu_khoa` | `tra_cuu_ho_so_va_lich_hen()` (L165) | `ho_so_benh_nhi`, `phieu_hen_kham` (SELECT) |
| **2** | **Tạo mới / sửa hồ sơ bé & phụ huynh** | `new_visit.php`, `_intake_modals.php` | `luu_ho_so_benh_nhi` | `luu_ho_so_benh_nhi()` (L203) | `ma_benh_nhi`, `ma_phieu_hen`, `ho_ten_be`, `ngay_sinh_be`, `gioi_tinh_be`, `giay_khai_sinh`, `ghi_chu_ho_so`, `ho_ten_phu_huynh`, `so_dien_thoai`, `moi_quan_he`, `so_cccd`, `email_lien_he`, `dia_chi`, `tao_tai_khoan_phu_huynh` | `luu_ho_so_benh_nhi()` (L211) | `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham` |
| **3** | **Đo chỉ số đầu vào & xếp hàng chờ** | `_intake_modals.php`, `reception.php` | `tiep_nhan_va_do_chi_so` | `tiep_nhan_va_do_chi_so()` (L220) | `ma_benh_nhi`, `ma_phieu_hen`, `can_nang`, `chieu_cao`, `than_nhiet`, `chi_so_mo_rong[]`, `trieu_chung`, `ghi_chu_tiep_nhan`, `danh_sach_bac_si[]` | `do_chi_so_va_xep_hang_cho()` (L353) | `hang_doi_kham_benh`, `benh_an_dien_tu_emr`, `phieu_hen_kham` |
| **4** | **Tiếp nhận nhanh vào hàng chờ** | `new_visit.php`, `_create_visit_panel.php` | `tiep_nhan_va_do_chi_so` | `tiep_nhan_va_do_chi_so()` (L220) | `ma_benh_nhi`, `can_nang`, `chieu_cao`, `than_nhiet`, `trieu_chung`, `danh_sach_bac_si[]` | `do_chi_so_va_xep_hang_cho()` (L353) | `hang_doi_kham_benh`, `benh_an_dien_tu_emr` |
| **5** | **Đổi bác sĩ cho lượt trong hàng chờ** | `reception.php`, `queue.php` | `doi_bac_si_hang_cho` | `doi_bac_si_hang_cho()` (L259) | `so_thu_tu`, `danh_sach_bac_si[]` (hoặc `bac_si_moi`), `ghi_chu` | `doi_bac_si_hang_cho()` (L523) | `hang_doi_kham_benh`, `benh_an_dien_tu_emr` |
| **6** | **Hủy lượt khám trong ngày** | `reception.php`, `queue.php` | `huy_luot_kham` | `huy_luot_kham()` (L238) | `so_thu_tu`, `ly_do_huy` *(bắt buộc)* | `huy_luot_kham()` (L482) | `hang_doi_kham_benh`, `phieu_hen_kham` |
| **7** | **Tạo lịch hẹn khám mới tại quầy** | `appointments.php` | `tao_lich_hen` | `tao_lich_hen()` (L279) | `ho_ten_phu_huynh`, `so_dien_thoai`, `ma_benh_nhi`/`ho_ten_be`, `ngay_sinh_be`, `gioi_tinh_be`, `ngay_hen_kham`, `khung_gio_hen`, `chuyen_khoa`, `danh_sach_bac_si[]`, `ghi_chu` | `tao_lich_hen_tai_quay()` (L598) | `phieu_hen_kham`, `ho_so_benh_nhi` |
| **8** | **Chỉnh sửa & đổi ngày giờ lịch hẹn** | `appointments.php` | `sua_lich_hen` | `sua_lich_hen()` (L287) | `ma_lich_hen`, `ngay_hen_kham`, `khung_gio_hen`, `bac_si`, `ghi_chu` | `sua_lich_hen()` (L667) | `phieu_hen_kham` (UPDATE) |
| **9** | **Khôi phục lịch hẹn đã hủy** | `appointments.php` | `khoi_phuc_lich_hen` | `khoi_phuc_lich_hen()` (L295) | `ma_lich_hen`, `ngay_hen_kham`, `khung_gio_hen` | `khoi_phuc_lich_hen()` (L705) | `phieu_hen_kham` (UPDATE mở lại) |
| **10** | **Hủy lịch hẹn (lẻ & hàng loạt)** | `appointments.php` | `huy_lich_hen` | `huy_lich_hen()` (L306) | `ma_lich_hen` (hoặc `danh_sach_ma_lich_hen[]`), `ly_do_huy` | `huy_lich_hen()` (L731) | `phieu_hen_kham` (UPDATE `DA_HUY`) |
| **11** | **Đổi bác sĩ cho lịch hẹn** | `appointments.php` | `doi_bac_si_lich_hen` | `doi_bac_si_lich_hen()` (L317) | `ma_lich_hen`, `bac_si_moi`, `ly_do` | `doi_bac_si_lich_hen()` (L762) | `phieu_hen_kham` (UPDATE) |
| **12** | **Gửi yêu cầu hoàn tiền thuốc** | `billing.php` | `yeu_cau_hoan_tien_thuoc` | `yeu_cau_hoan_tien_thuoc()` (L378) | `ma_hoa_don`, `so_tien_hoan`, `hinh_thuc_hoan` (`tien_mat`/`chuyen_khoan`), `ly_do_hoan` | `gui_yeu_cau_hoan_tien_thuoc()` (L903) | `hoa_don_vien_phi` (UPDATE `CHO_DUYET_HOAN`) |
| **13** | **Nhập bổ sung vật tư y tế** | `services_supplies.php` | `nhap_bo_sung_vat_tu` | `nhap_bo_sung_vat_tu()` (L391) | `ma_vat_tu`, `so_luong_nhap` (1..5000) | `nhap_bo_sung_vat_tu()` (L979) | `vat_tu_y_te` (UPDATE `ton_kho`) |

---

## 4. Danh Sách Đầy Đủ Các Hàm Theo 6 Nhóm Nghiệp Vụ

### 4.1. [models/NhanVienModel.php](models/NhanVienModel.php) — 31 hàm (30 hàm nghiệp vụ + 1 hàm phụ trợ)

| Nhóm | Dòng | Tên hàm | Chức năng phục vụ | Hàm có sẵn tái sử dụng |
| :--- | :-: | :--- | :--- | :--- |
| **1. Tổng quan & Chấm công** | L33 | `lay_du_lieu_tong_quan()` | CN 1: Số ca khám, doanh thu ngày, hàng chờ, phòng, hóa đơn gấp, thuốc/vật tư sắp hết | `QueueModel`, `InvoiceModel`, `DispensingModel`, `RoomModel`, `MedicationModel`, `AttendanceModel` |
| **1. Tổng quan & Chấm công** | L112 | `luu_cham_cong()` | CN 14: Ghi nhận chấm công ca làm việc của nhân sự | `AttendanceModel::saveToday()` |
| **1. Tổng quan & Chấm công** | L135 | `xem_tien_do_luot_kham()` | CN 14: Xem tiến độ khám từng bác sĩ của một lượt | `QueueModel::find()`, `ClinicService::getVisitGroupProgress()` |
| **2. Tra cứu & Tiếp nhận** | L165 | `tra_cuu_ho_so_va_lich_hen()` | CN 2, Form 1: Tìm bé theo tên không dấu / SĐT | `BoKiemTraDuLieu`, `PatientModel::searchUnified()`, `AppointmentModel::all()` |
| **2. Tra cứu & Tiếp nhận** | L211 | `luu_ho_so_benh_nhi()` | CN 3, Form 2: Tạo/sửa hồ sơ cố định (không lưu cân nặng/chiều cao) + tùy chọn cấp TK phụ huynh | `BoKiemTraDuLieu`, `PatientModel::create/update()`, `Database` |
| **2. Tra cứu & Tiếp nhận** | L325 | `xac_nhan_khach_den()` | CN 4: Xác nhận khách đặt lịch đã đến quầy (kiểm tra BS nghỉ) | `AppointmentModel::markArrived()`, `DoctorModel::isDoctorOffOnDate()` |
| **2. Tra cứu & Tiếp nhận** | L353 | `do_chi_so_va_xep_hang_cho()` | CN 4, Form 3 & 4: Đo chỉ số đầu vào, chọn BS, cấp STT & đưa vào hàng chờ | `QueueModel::checkIn()`, `PatientModel`, `DoctorModel` |
| **3. Hàng chờ** | L417 | `lay_du_lieu_tiep_nhan_va_hang_cho()` | CN 2–5: Dữ liệu cho trang Tiếp nhận, Tạo lượt & Hàng chờ | `QueueModel`, `AppointmentModel`, `DoctorModel`, `RoomModel` |
| **3. Hàng chờ** | L443 | `doi_trang_thai_hang_cho()` | CN 5: Xác nhận / Gọi vào phòng / Bắt đầu khám / Hoàn tất (`switch`) | `QueueModel::confirm/callPatient/start/complete()` |
| **3. Hàng chờ** | L482 | `huy_luot_kham()` | CN 5, Form 6: Hủy lượt khám trong ngày kèm lý do | `QueueModel::cancel()` |
| **3. Hàng chờ** | L502 | `chuyen_buong_kham()` | CN 5: Chuyển buồng khám cho lượt đang chờ | `QueueModel::assignRoom()` |
| **3. Hàng chờ** | L523 | `doi_bac_si_hang_cho()` | CN 5, Form 5: Đổi bác sĩ cho lượt trong hàng chờ | `QueueModel::reassignDoctors()` |
| **4. Lịch hẹn & Buồng** | L553 | `lay_danh_sach_lich_hen()` | CN 7: Lấy & lọc danh sách lịch hẹn theo tên/SĐT/trạng thái | `AppointmentModel::all()`, `BoKiemTraDuLieu` |
| **4. Lịch hẹn & Buồng** | L585 | `lay_khung_gio_trong()` | CN 6, 7: Lấy khung giờ trống theo 3 ca (sáng/chiều/tối) | `WorkflowStore::buildShiftSchedule()` |
| **4. Lịch hẹn & Buồng** | L598 | `tao_lich_hen_tai_quay()` | CN 6, Form 7: Đặt lịch hẹn mới tại quầy (1 hoặc nhiều BS) | `AppointmentModel::createBookingGroup()`, `WorkflowStore`, `DoctorModel` |
| **4. Lịch hẹn & Buồng** | L667 | `sua_lich_hen()` | CN 7, Form 8: Sửa thông tin & đổi ngày giờ lịch hẹn | `AppointmentModel::update()`, `DoctorModel` |
| **4. Lịch hẹn & Buồng** | L705 | `khoi_phuc_lich_hen()` | CN 7, Form 9: Mở lại lịch hẹn đã hủy | `AppointmentModel::restore()` |
| **4. Lịch hẹn & Buồng** | L731 | `huy_lich_hen()` | CN 7, Form 10: Hủy 1 lịch hoặc hủy hàng loạt kèm lý do | `AppointmentModel::cancel()`, `AppointmentModel::bulkCancel()` |
| **4. Lịch hẹn & Buồng** | L762 | `doi_bac_si_lich_hen()` | CN 7, Form 11: Đổi bác sĩ cho lịch hẹn trước | `AppointmentModel::assignDoctor()` |
| **4. Lịch hẹn & Buồng** | L782 | `danh_dau_vang_mat()` | CN 5, 7: Đánh dấu khách vắng mặt | `AppointmentModel::cancel(..., ['no_show' => true])` |
| **4. Lịch hẹn & Buồng** | L802 | `phan_cong_buong_kham()` | CN 8: Phân công bác sĩ trực buồng khám | `RoomModel::assignDoctor()` |
| **4. Lịch hẹn & Buồng** | L820 | `doi_trang_thai_bac_si()` | CN 8: Cập nhật trạng thái bác sĩ (`san_sang`/`dang_kham`/`nghi_ca`) | `DoctorModel::setStatus()` |
| **5. Thu ngân** | L857 | `chon_thuoc_mua_tren_hoa_don()` | CN 9: Chọn thuốc mua tại quầy để tự tính lại tổng 3 khoản | `InvoiceModel::setMedications()` |
| **5. Thu ngân** | L882 | `xac_nhan_thu_tien()` | CN 9: Thu tiền (tiền mặt/chuyển khoản), chuyển đơn sang Quầy dược | `InvoiceModel::pay()` |
| **5. Thu ngân** | L903 | `gui_yeu_cau_hoan_tien_thuoc()` | CN 11, Form 12: Gửi yêu cầu hoàn tiền thuốc chờ Admin duyệt | `InvoiceModel::requestRefund()` |
| **6. Vật tư & Dược** | L936 | `lay_dich_vu_va_vat_tu()` | CN 12: Xem dịch vụ & tồn kho vật tư, tìm nhanh, lọc tồn ≤ 25 | `ClinicService::getServices/getSupplies()` |
| **6. Vật tư & Dược** | L979 | `nhap_bo_sung_vat_tu()` | CN 12, Form 13: Nhập thêm số lượng vật tư y tế (1..5000) | `Database::fetchOne/execute()` |
| **6. Vật tư & Dược** | L1008 | `cap_phat_thuoc_fefo()` | CN 13: Cấp phát thuốc trừ tồn kho ưu tiên lô hạn gần nhất | `DispensingModel::dispenseAll()` |
| **6. Vật tư & Dược** | L1025 | `nhap_nhanh_thuoc()` | CN 13: Nhập nhanh thêm số lượng thuốc tại Quầy dược | `MedicationModel::restock()` |
| **6. Vật tư & Dược** | L1043 | `gui_canh_bao_thieu_thuoc()` | CN 13: Gửi cảnh báo thuốc sắp hết tới Quản trị viên | `MedicationModel::find()`, `NotificationModel::create()` |
| **Phụ trợ** | L1064 | `tao_phan_hoi()` | Đóng gói mảng `['thanh_cong', 'thong_bao', 'du_lieu']` thống nhất | — |

### 4.2. [controllers/StaffController.php](controllers/StaffController.php) — 42 hàm

- **Bảo vệ đầu vào (L24–L45):** `__construct()` (L24 — kiểm tra đăng nhập đúng nhân sự + kiểm tra CSRF khi `POST`), `index()` (L42).
- **9 hàm mở trang View (L52–L171):** `tong_quan` (L52), `tiep_nhan` (L66), `tao_luot_kham` (L77), `hang_cho` (L88), `lich_hen` (L99), `phan_cong_buong` (L120), `thu_ngan` (L132), `dich_vu_vat_tu` (L146), `quay_duoc` (L160).
- **26 hàm xử lý Biểu mẫu & Nút bấm (L178–L425):** `luu_cham_cong` (L178), `xem_tien_do` (L187), `tra_cuu_ho_so` (L195), `luu_ho_so_benh_nhi` (L203), `xac_nhan_khach_den` (L211), `tiep_nhan_va_do_chi_so` (L220), `doi_trang_thai_hang_cho` (L228), `huy_luot_kham` (L238), `chuyen_buong_kham` (L248), `doi_bac_si_hang_cho` (L259), `lay_khung_gio` (L270), `tao_lich_hen` (L279), `sua_lich_hen` (L287), `khoi_phuc_lich_hen` (L295), `huy_lich_hen` (L306), `doi_bac_si_lich_hen` (L317), `danh_dau_vang_mat` (L328), `phan_cong_buong_kham` (L337), `doi_trang_thai_bac_si` (L347), `chon_thuoc_hoa_don` (L358), `thu_tien_hoa_don` (L368), `yeu_cau_hoan_tien_thuoc` (L378), `nhap_bo_sung_vat_tu` (L391), `cap_phat_thuoc` (L401), `nhap_nhanh_thuoc` (L410), `canh_bao_thieu_thuoc` (L420).
- **5 hàm phụ trợ `private` (L433–L498):** `kiem_tra_quyen` (L433), `tra_ket_qua` (L454), `la_yeu_cau_ajax` (L475), `lay_ten_nhan_vien` (L483), `lay_thong_bao_tam` (L490).

---

## 5. Cẩm Nang Trả Lời Nhanh Khi Giảng Viên Hỏi Bảo Vệ

| Câu hỏi giảng viên hay hỏi | Mở đúng chỗ này | Cách trả lời ngắn gọn, dễ nhớ |
| :--- | :--- | :--- |
| **1. Đăng nhập, chống giả mạo CSRF & phân quyền chạy ở đâu?** | `StaffController::__construct()` (L24) & dòng 1 mỗi hàm (`kiem_tra_quyen`) | `__construct()` chặn khách hàng (`customer`) và bắt buộc `require_csrf_for_post()` với mọi `POST`. Mỗi chức năng gọi ngay `$this->kiem_tra_quyen('...')` ở dòng đầu để kiểm tra quyền RBAC. |
| **2. Tìm tên bé không dấu xử lý thế nào?** | `NhanVienModel::tra_cuu_ho_so_va_lich_hen()` (L165) | Dùng `BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau()` đổi chuỗi tìm kiếm sang chữ thường không dấu, rồi gọi `PatientModel::searchUnified()` và dùng 1 vòng `foreach` lọc thêm lịch hẹn. |
| **3. Lưu hồ sơ bé ở đâu, sao không lưu cân nặng vào hồ sơ cố định?** | `NhanVienModel::luu_ho_so_benh_nhi()` (L211) | Validate họ tên/SĐT/ngày sinh/CCCD bằng `BoKiemTraDuLieu`, truyền tham số thứ 3 `false` vào `PatientModel::create/update()` nên không ghi cân nặng/chiều cao vào hồ sơ cố định; nếu tích cấp tài khoản sẽ mã hóa Bcrypt và `INSERT INTO nguoi_dung`. |
| **4. Đo chỉ số đầu vào và cấp số thứ tự chạy ở đâu?** | `NhanVienModel::do_chi_so_va_xep_hang_cho()` (L353) | Kiểm tra hồ sơ bé đầy đủ, dùng `foreach` kiểm tra từng bác sĩ có nghỉ ca không, sau đó gọi `QueueModel::checkIn()` tự cấp số thứ tự trong ngày và tạo lượt khám cho bác sĩ. |
| **5. Chuyển trạng thái hàng chờ & hủy lượt chạy ở đâu?** | `doi_trang_thai_hang_cho()` (L443) & `huy_luot_kham()` (L482) | Dùng `switch ($thao_tac)` gọi 4 hàm có sẵn của `QueueModel`; riêng hủy lượt tách thành hàm riêng `huy_luot_kham()` bắt buộc phải có `ly_do_huy`. |
| **6. Đặt lịch hẹn kiểm tra ca khám & bác sĩ nghỉ ở đâu?** | `NhanVienModel::tao_lich_hen_tai_quay()` (L598) | Kiểm tra `DoctorModel::isDoctorOffOnDate()` và khóa 3 ca bằng `WorkflowStore::isShiftLockedForDate()`, hợp lệ mới gọi `AppointmentModel::createBookingGroup()`. |
| **7. Thu tiền hóa đơn & hoàn tiền thuốc chạy ở đâu? Sao không có tạo hóa đơn lẻ & hủy hóa đơn?** | `xac_nhan_thu_tien()` (L882) & `gui_yeu_cau_hoan_tien_thuoc()` (L903) | Thu tiền gọi `InvoiceModel::pay()` tự đẩy đơn thuốc sang Quầy dược & báo phụ huynh. Hệ thống bỏ tạo hóa đơn lẻ và hủy hóa đơn để tránh thất thoát; hoàn tiền chỉ cho **tiền thuốc** của hóa đơn đã thanh toán qua `InvoiceModel::requestRefund()` chờ Admin duyệt. |
| **8. Lọc vật tư sắp hết (≤ 25) & nhập kho vật tư nằm ở đâu?** | `lay_dich_vu_va_vat_tu()` (L936) & `nhap_bo_sung_vat_tu()` (L979) | Duyệt `foreach` lọc `ton_kho <= 25`; khi nhập kho kiểm tra `1..5000` và chạy `UPDATE vat_tu_y_te SET ton_kho = ton_kho + ?`. |
| **9. Cấp phát thuốc ưu tiên lô gần hết hạn (FEFO) nằm ở đâu?** | `StaffController::quay_duoc()` (L160) & `NhanVienModel::cap_phat_thuoc_fefo()` (L1008) | Chỉ lấy đơn `status = 'pending'` (đã thanh toán); khi bấm cấp phát gọi `DispensingModel::dispenseAll()` tự trừ số lượng ở lô có hạn dùng gần nhất trong `kho_duoc_so_lo_han_dung`. |

---

## 6. Bảng Biến Truyền Từ Controller Sang 9 File View

| File View (`app/views/staff/...`) | Route mở trang | Biến PHP nhận được |
| :--- | :--- | :--- |
| `dashboard.php` | `?page=staff&action=tong_quan` | `$tieu_de_trang`, `$thong_bao_tam`, `$chi_so_tong_quan`, `$tong_hop_thu_ngan`, `$hang_cho_ke_tiep`, `$danh_sach_buong_kham`, `$hoa_don_can_thu_gap`, `$thuoc_sap_het`, `$vat_tu_sap_het`, `$cham_cong_hom_nay`, `$bang_cham_cong_ngay` |
| `reception.php` | `?page=staff&action=tiep_nhan` | `$tieu_de_trang`, `$thong_bao_tam`, `$danh_sach_hang_cho`, `$lich_hen_hom_nay`, `$danh_sach_bac_si`, `$danh_sach_buong_kham`, `$danh_sach_chuyen_khoa`, `$chi_so_sinh_hieu_dong`, `$cau_hinh_ca_kham` |
| `new_visit.php` | `?page=staff&action=tao_luot_kham` | Dùng chung bộ biến với `reception.php` |
| `queue.php` | `?page=staff&action=hang_cho` | Dùng chung bộ biến với `reception.php` |
| `appointments.php` | `?page=staff&action=lich_hen` | `$tieu_de_trang`, `$thong_bao_tam`, `$danh_sach_lich_hen`, `$danh_sach_bac_si`, `$danh_sach_buong_kham`, `$danh_sach_chuyen_khoa`, `$cau_hinh_ca_kham`, `$tu_khoa`, `$trang_thai` |
| `scheduling.php` | `?page=staff&action=phan_cong_buong` | `$tieu_de_trang`, `$thong_bao_tam`, `$danh_sach_buong_kham`, `$danh_sach_bac_si` |
| `billing.php` | `?page=staff&action=thu_ngan` | `$tieu_de_trang`, `$thong_bao_tam`, `$danh_sach_hoa_don`, `$hoa_don_cho_thu`, `$danh_sach_thuoc`, `$cau_hinh_phong_kham` |
| `services_supplies.php` | `?page=staff&action=dich_vu_vat_tu` | `$tieu_de_trang`, `$thong_bao_tam`, `$danh_muc_dich_vu`, `$danh_sach_vat_tu`, `$vat_tu_sap_het`, `$tu_khoa`, `$chi_sap_het` |
| `dispensing.php` | `?page=staff&action=quay_duoc` | `$tieu_de_trang`, `$thong_bao_tam`, `$don_cho_cap_phat`, `$don_da_cap_phat`, `$danh_sach_thuoc`, `$thuoc_sap_het` |

---

## 7. Cách Áp Dụng Vào `app/` Khi Hoàn Thiện Giao Diện

1. Chép `Phan_cong_nhom/Backend_Nhan_Vien/models/NhanVienModel.php` → `app/models/NhanVienModel.php`.
2. Chép đè `Phan_cong_nhom/Backend_Nhan_Vien/controllers/StaffController.php` → `app/controllers/StaffController.php`.
3. Gắn đúng `action=` và `name="..."` trong các file `app/views/staff/*.php` theo bảng **Mục 3** và **Mục 6** (gỡ nút Tạo hóa đơn lẻ & Hủy hóa đơn ở `billing.php`).
4. Kiểm thử lần lượt 13 biểu mẫu và quyền Quầy dược trước buổi bảo vệ.
