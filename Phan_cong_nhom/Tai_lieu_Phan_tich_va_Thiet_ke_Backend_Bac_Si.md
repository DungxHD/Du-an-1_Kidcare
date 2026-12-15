# 🩺 TÀI LIỆU PHÂN TÍCH CHỨC NĂNG, BIỂU MẪU & THIẾT KẾ BACKEND VAI TRÒ BÁC SĨ

> **Dự án:** Hệ thống Quản lý Phòng khám Chuyên khoa Nhi Thông minh (**KidCare**)  
> **Vai trò phạm vi:** Bác sĩ Khám bệnh & Cận lâm sàng (`BAC_SI`)  
> **Trạng thái tài liệu:** Chỉ phân tích sâu & thiết kế kiến trúc/hàm Backend — **chưa sinh mã nguồn triển khai, không chỉnh sửa bất kỳ tệp nào của dự án**.  
> **Nguồn khảo sát thực tế:**
> - Giao diện (7 tệp): `app/views/doctor/dashboard.php`, `patient_info.php`, `examination.php`, `examination_record.php`, `prescription.php`, `cls_queue.php`, `cls_exam.php` + layout chung `app/views/layouts/dashboard.php`.
> - Điều khiển & Nghiệp vụ hiện hành: `app/controllers/DoctorController.php`, `app/models/DoctorModel.php`, `app/models/ClinicService.php`, `app/models/AttendanceModel.php`, `app/helpers/BoKiemTraDuLieu.php`, `public/js/ai_scribe.js`.
> - Cơ sở dữ liệu: `database.sql` (28 bảng chuẩn).
> - Tài liệu tham chiếu chuẩn nhóm: `Phan_cong_nhom/Tai_lieu_Thiet_ke_Ham_Backend_TV1_TV2.md`.

---

## 🎯 QUYẾT ĐỊNH THIẾT KẾ ĐÃ THỐNG NHẤT

1. **Phạm vi bao phủ 100%:** Thống kê toàn bộ chức năng & biểu mẫu trên giao diện hiện tại **và** thiết kế đầy đủ hàm Backend cho **toàn bộ 27 public action** (23 action lõi + 4 alias/redirect) đang tồn tại trong `DoctorController.php` (bao gồm cả điểm danh, đổi trạng thái trực và các action legacy/mô phỏng, có gắn nhãn phân loại rõ ràng).
2. **Kiến trúc Hybrid đồng bộ chuẩn nhóm:**
   - **Tầng điều phối mỏng (`DoctorController`):** Giữ nguyên toàn bộ route/action URL hiện hành (`index.php?page=doctor&action=...`) để khớp 100% với Frontend hiện tại mà **không sửa giao diện**.
   - **Tầng nghiệp vụ lõi (`NghiepVuBacSi`):** Tách toàn bộ logic nghiệp vụ khỏi `DoctorController` và `ClinicService` sang lớp riêng, đặt **100% tên hàm & tên biến bằng Tiếng Việt không dấu (`snake_case`)**, áp dụng thống nhất **hợp đồng phản hồi 6 khóa chuẩn** giống TV1+TV2 (`thanh_cong`, `ma_ket_qua`, `thong_bao`, `loi_theo_truong`, `du_lieu`, `phan_trang`).
3. **Bảo toàn 100% hành vi hiện trạng:** Mô tả đúng luồng nghiệp vụ mà mã nguồn đang thực thi; mọi lỗi tiềm ẩn hoặc điểm lệch thực tế được tách riêng vào **Phần VI — Cảnh báo Lỗi tồn đọng & Đề xuất gia cố**.

---

## 📊 PHẦN I: THỐNG KÊ CHỨC NĂNG HIỆN CÓ CỦA VAI TRÒ BÁC SĨ

### 1.1. Tổng quan số liệu kiểm toán mã nguồn

| Hạng mục kiểm toán | Số lượng thực tế | Ghi chú xác minh từ mã nguồn |
| :--- | :---: | :--- |
| **Màn hình giao diện (Views)** | **6 màn hình chính** (+1 wrapper) | `dashboard.php`, `patient_info.php`, `examination_record.php`, `prescription.php`, `cls_queue.php`, `cls_exam.php` (`examination.php` chỉ là tệp gọi lại `patient_info.php`). |
| **Quyền hạn RBAC riêng của Bác sĩ** | **5 quyền con** | `doc_queue`, `doc_patient_info`, `doc_exam`, `doc_cls_execute`, `doc_prescribe` (riêng `resetDemo` yêu cầu quyền `adm_settings`). |
| **Tổng số chức năng thực tế** | **27 chức năng** | Gồm **18 chức năng đang hoạt động trên UI** + **9 chức năng/action ẩn, nền hoặc legacy trong Controller**. |
| **Tổng số Public Action (`DoctorController`)** | **27 action** | Gồm **23 action lõi** + **4 action alias/redirect** (`index`, `transferToLab`, `simulateLabResult`, `examination`), kèm **7 hàm private hỗ trợ**. |
| **Tổng số Biểu mẫu HTML (`<form>`) trên UI** | **8 form (`BS-01` → `BS-08`)** | Chưa tính **2 cụm nhập liệu tương tác AJAX/Client-side** và **3 endpoint POST ẩn không có `<form>` trên UI**. |

---

### 1.2. Nhóm A — 18 Chức năng đang hiện hữu & hoạt động trực tiếp trên UI

| STT | Mã CN | Cụm màn hình | Tên chức năng | Mô tả tác dụng thực tế trên giao diện | Quyền RBAC |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 1 | `BS-CN01` | **Dashboard** (`dashboard.php`) | Xem danh sách ca khám hôm nay theo 5 tab | Hiển thị hàng chờ khám theo 5 tab (`waiting`: Chờ khám/CLS, `completed`: Đã hoàn tất, `cancelled`: Đã hủy lượt, `cls`: Khám CLS nhờ BS khác, `all`: Tất cả hôm nay), phân trang 15 dòng/trang, hiển thị cảnh báo dị ứng, nhóm BS, ghi chú PH/Quầy, tự nhận diện bước đang dở (`Tiếp tục` / `Bắt đầu khám` / `Xem lại`) và khóa ca `Đang khám nơi khác` khi bé đang nằm phòng bác sĩ khác trong cùng nhóm. | Bất kỳ quyền `doc_*` nào |
| 2 | `BS-CN02` | **Dashboard** (`dashboard.php`) | Tìm kiếm & Lọc ca khám | Tìm kiếm không dấu theo Tên bé, SĐT, Tên phụ huynh, Triệu chứng lâm sàng và lọc theo Buồng khám (`room`), hỗ trợ giữ nguyên bộ lọc khi chuyển tab/trang và nút `Xóa lọc`. | Bất kỳ quyền `doc_*` nào |
| 3 | `BS-CN03` | **Dashboard** (`dashboard.php`) | Giải phóng buồng khám | Chuyển nhanh trạng thái trực của bác sĩ từ `DANG_KHAM` về `SAN_SANG` (`available`) để sẵn sàng đón ca mới. | `doc_queue` |
| 4 | `BS-CN04` | **Bước 1** (`patient_info.php`) | Xem hồ sơ bệnh nhi chi tiết & Lịch sử khám | Tự chuyển trạng thái BS sang `busy`, chuyển ca `CHO_KHAM → DANG_KHAM`, mượn sinh hiệu dùng chung nếu bé thuộc nhóm nhiều BS (`ma_nhom_kham`), hiển thị cảnh báo đỏ tiền sử dị ứng, thông tin hành chính/lâm sàng (chỉ đọc) và danh sách các đợt khám trước (kèm sinh hiệu, CLS, đơn thuốc cũ). | `doc_patient_info` / `doc_exam` / `doc_prescribe` |
| 5 | `BS-CN05` | **Bước 1** (`patient_info.php`) | Cập nhật Sinh hiệu & Khám tổng quát | Lưu cân nặng, chiều cao, thân nhiệt, SpO2, nhịp thở, mã định danh/BHYT, triệu chứng lâm sàng, ghi chú ban đầu và chuyển sang Bước 2. Tự khóa chỉnh sửa khi bệnh án đã `HOAN_TAT`. | `doc_patient_info` |
| 6 | `BS-CN06` | **Bước 1** (`patient_info.php`) | Tự động lưu nháp Bước 1 (Autosave) | Gửi AJAX nền sau 1 giây ngừng gõ (`_autosave=1`) và gửi `navigator.sendBeacon` khi đóng/rời trang để tránh mất sinh hiệu đang nhập. | `doc_patient_info` |
| 7 | `BS-CN07` | **Bước 2** (`examination_record.php`) | Ghi nhận triệu chứng, Chẩn đoán ICD-10 & Chip nhanh | Nhập triệu chứng lâm sàng (*), chẩn đoán ICD-10 (*), hỗ trợ bấm 5 chip bệnh phổ biến để chèn nhanh và ghi chú chuyên môn. | `doc_exam` |
| 8 | `BS-CN08` | **Bước 2 & 3** (`ai_scribe.js`) | Hỗ trợ ghi âm khám AI Scribe (Client-side) | Ghi âm trực tiếp qua Web Speech API (`vi-VN`) hoặc nhập ghi chú nhanh, trích xuất từ khóa gợi ý Chẩn đoán, Dịch vụ CLS và Thuốc (lưu `sessionStorage` xuyên Bước 2 ↔ Bước 3, tự xóa khi kết thúc ca). | Client-side |
| 9 | `BS-CN09` | **Bước 2** (`examination_record.php`) | Chọn Dịch vụ CLS & Đồng bộ Vật tư tiêu hao | Tick chọn dịch vụ CLS/thủ thuật (có tìm nhanh), tự động đồng bộ vật tư tiêu hao bắt buộc/gợi ý theo định mức `dich_vu_vat_tu`, tính tạm tổng chi phí Bước 2 trực tiếp trên màn hình và lưu nháp chuyển sang Bước 3. | `doc_exam` |
| 10 | `BS-CN10` | **Bước 2** (`examination_record.php`) | Tự động lưu nháp Bước 2 (Autosave) | Gửi AJAX nền sau 0.9 giây ngừng thao tác (`_autosave=1`) và `sendBeacon` khi rời trang; giữ nguyên trạng thái các thẻ CLS đã xác nhận mà không tự xác nhận nhầm dịch vụ vừa tick. | `doc_exam` |
| 11 | `BS-CN11` | **Bước 2** (`examination_record.php`) | Phân công / Thu hồi người thực hiện CLS | Trên từng thẻ CLS: chọn `"Tôi tự thực hiện"` (chuyển thẻ sang `Đang khám`) hoặc chọn Bác sĩ khác đang trực (chuyển sang `Đang chờ BS` + gửi thông báo `BAC_SI`), và cho phép bấm `"Thu hồi — tự thực hiện"` khi BS khác chưa trả kết quả. | `doc_exam` |
| 12 | `BS-CN12` | **Bước 2** (`examination_record.php`) | Nhập & Lưu kết quả CLS tại chỗ (từng thẻ hoặc toàn bộ) | Nhập kết quả & dặn dò cho từng dịch vụ tự thực hiện (nút `"Đã khám"` qua AJAX `_ajax=1`) hoặc lưu đồng loạt nút `"Lưu Kết Quả CLS Vào Hồ Sơ"` (POST thường), tự cập nhật trạng thái ca `waiting_results` / `ready_results`. | `doc_exam` |
| 13 | `BS-CN13` | **Bước 2** (`examination_record.php`) | Hủy mục chỉ định CLS đang chờ | Xóa dịch vụ CLS chưa hoàn tất khỏi danh sách chỉ định (`chi_dinh_dich_vu`) và tính lại trạng thái chờ CLS của bệnh án. | `doc_exam` |
| 14 | `BS-CN14` | **Bước 2** (`examination_record.php`) | Chuyển hẳn bệnh nhi sang Bác sĩ khác | Dành cho ca ngoài chuyên khoa: chuyển chủ sở hữu bệnh án, hàng đợi và phiếu hẹn sang bác sĩ khác đang trực; tiền khám tính cho bác sĩ tiếp nhận; bác sĩ chuyển đi về trạng thái `available`; gửi thông báo sang Khách hàng và Lễ tân. | `doc_exam` |
| 15 | `BS-CN15` | **Bước 3** (`prescription.php`) | Tra cứu danh mục thuốc, Smart Dosing & Cảnh báo CDSS | Tìm nhanh thuốc theo tên/hoạt chất/nhóm, tự tính gợi ý liều theo cân nặng (`mg/kg` và `ml/lần`), kiểm tra thời gian thực 3 cảnh báo an toàn: dị ứng thuốc, trùng hoạt chất, hết/vượt tồn kho. | `doc_patient_info` / `doc_exam` / `doc_prescribe` |
| 16 | `BS-CN16` | **Bước 3** (`prescription.php`) | Kê đơn thuốc, Hẹn tái khám & Kết thúc chốt bệnh án | Rà soát bắt buộc đủ Bước 2 & không còn CLS chưa xong; kiểm tra tồn kho thuốc phía server (hết tồn → tự đánh dấu mua ngoài `duoc_chon_mua = 0`); khóa bệnh án `HOAN_TAT`, trừ kho vật tư, lưu đơn thuốc điện tử, chốt phần chi phí bác sĩ, tạo/gộp hóa đơn viện phí (hỗ trợ nhóm nhiều BS), tạo phiếu chờ cấp phát dược và bắn thông báo. | `doc_prescribe` |
| 17 | `BS-CN17` | **Phòng CLS** (`cls_queue.php`) | Hàng đợi Phòng CLS & Trả kết quả theo phòng | Liệt kê phiếu chỉ định chuyển phòng ngoài (`ma_buong_thuc_hien` không chứa `"Tại chỗ"` và chưa gán đích danh BS), lọc theo mã phòng (`PK202`...), nhập kết quả + ghi chú trả về buồng khám chính. | `doc_cls_execute` |
| 18 | `BS-CN18` | **Khám CLS nhờ BS** (`cls_exam.php`) | Thực hiện & Trả kết quả dịch vụ CLS được đồng nghiệp nhờ | Hiển thị thông tin bệnh nhi + chẩn đoán sơ bộ/ghi chú của BS chỉ định (chỉ đọc), nhập Chẩn đoán (*) + Ghi chú bác sĩ để trả kết quả trực tiếp vào bệnh án gốc (không tạo bệnh án mới, không tính thêm tiền khám). | `doc_cls_execute` |

---

### 1.3. Nhóm B — 9 Chức năng / Action tồn tại trong `DoctorController` nhưng KHÔNG gắn nút/form trên UI hiện tại

| STT | Mã CN | Action trong `DoctorController` | Phân loại | Tác dụng & Tình trạng thực tế trong mã nguồn | Quyền RBAC |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 19 | `BS-CN19` | `index()` | Wrapper | Chuyển tiếp trực tiếp vào `dashboard()`. | Bất kỳ `doc_*` |
| 20 | `BS-CN20` | `examination()` | Wrapper | Chuyển hướng HTTP `Location` sang `patientInfo&patient_id=...`. | `doc_patient_info` / `doc_exam` / `doc_prescribe` |
| 21 | `BS-CN21` | `sync_tick()` | API nền (JSON) | Trả về mốc `tick` đồng bộ realtime (`WorkflowStore::getSyncTick()`) và cờ `changed` so với tham số `?since=`. | Bất kỳ `doc_*` |
| 22 | `BS-CN22` | `save_attendance()` | API POST (đã bỏ bảng DB) | Nhận danh sách ca làm việc trong ngày (`morning`/`afternoon`/`evening`) và ghi chú để gọi `AttendanceModel::saveToday()`, tuy nhiên bảng `diem_danh_ca_lam` đã bị loại bỏ khỏi `database.sql` và `dashboard()` đang gán `todayAttendance => null`. | Không chặn (`null`, chỉ cần đăng nhập + CSRF) |
| 23 | `BS-CN23` | `setDutyStatus()` | POST (chưa gắn nút UI) | Cho phép đổi trạng thái trực của bác sĩ (`available` / `busy` / `off`); nếu chọn `off` sẽ gửi thông báo sang vai trò `NHAN_VIEN` để Lễ tân rà soát chuyển ca. | `doc_queue` |
| 24 | `BS-CN24` | `orderServices()` & alias `transferToLab()` | Legacy CLS (POST/GET) | Cơ chế chỉ định CLS phiên bản cũ: phân nhóm dịch vụ theo `service_rooms` (tại chỗ / chuyển phòng / nhờ BS), cập nhật `cls_items`, `cls_orders`, `cls_status` và bắn thông báo. Hiện UI Bước 2 đã chuyển sang thao tác từng thẻ qua `assignClsDoctor()`. | `doc_exam` |
| 25 | `BS-CN25` | `resetClsOrder()` | Legacy CLS (GET) | Xóa toàn bộ `cls_items` và `cls_status` trong bản nháp của bệnh án và đưa ca khám về trạng thái `waiting`. | `doc_exam` |
| 26 | `BS-CN26` | `simulateRoomAction()` & alias `simulateLabResult()` | Mô phỏng / Demo (GET) | Tự điền văn bản kết quả CLS mẫu theo tên dịch vụ (Cúm A, RSV, Nội soi, Khí dung...) cho 1 dịch vụ hoặc cả phòng để test luồng trả kết quả nhanh. | `doc_exam` |
| 27 | `BS-CN27` | `resetDemo()` | Quản trị / Demo (POST) | Gọi `ClinicService::resetData()` và đặt lại trạng thái bác sĩ về `available`. | `adm_settings` |

---

## 📝 PHẦN II: THỐNG KÊ ĐẦY ĐỦ CÁC BIỂU MẪU (FORM) ĐIỀN THÔNG TIN

Vai trò Bác sĩ hiện có **8 Biểu mẫu HTML (`<form>`)** hiển thị trực tiếp trên giao diện (`BS-01` → `BS-08`), kèm **2 cụm nhập liệu tương tác AJAX/Client-side** và **3 đầu vào POST ẩn** ở Backend.

### 2.1. Bảng tổng hợp 8 Biểu mẫu HTML trên UI (`BS-01` → `BS-08`)

| Mã Form | Tên Biểu mẫu | Tệp View nguồn | Method & Action đích | Cơ chế gửi | Số trường nhập liệu (không tính `_csrf`) |
| :---: | :--- | :--- | :--- | :--- | :---: |
| **BS-01** | Tìm kiếm & Lọc danh sách ca khám | `dashboard.php` (dòng 108) | `GET` `index.php` (`action=dashboard`) | Submit thường + `onchange` select phòng | **2 ô hiển thị** (`search`, `room`) + 3 hidden (`page`, `action`, `tab`) |
| **BS-02** | Khám Tổng Quát & Cập nhật Sinh hiệu (Bước 1) | `patient_info.php` (dòng 213, `#step1Form`) | `POST` `index.php?page=doctor&action=savePatientProfile` | Submit thường + Autosave AJAX 1s (`_autosave=1`) + `sendBeacon` | **8 ô hiển thị** + 2 hidden (`patient_id`, `emr_id`) + nút `next_step` |
| **BS-03** | Ghi Kết quả Khám, Chỉ định CLS & Vật tư (Bước 2) | `examination_record.php` (dòng 54, `#formExamStep2`) | `POST` `index.php?page=doctor&action=saveExamStep` | Submit thường + Autosave AJAX 0.9s (`_autosave=1`) + `sendBeacon` | **5 nhóm ô hiển thị** + 4 hidden (`patient_id`, `next_step`, `has_services_flag`, `has_supplies_flag`) |
| **BS-04** | Theo dõi & Lưu Kết quả CLS (Bước 2) | `examination_record.php` (dòng 254, `#cls-tracking-form`) | `POST` `index.php?page=doctor&action=saveClsResult` | Submit đồng loạt + Lưu từng thẻ AJAX (`_ajax=1`) | **2 mảng động** (`cls_results[sid]`, `cls_notes[sid]`) + 1 hidden (`patient_id`) |
| **BS-05** | Modal Chuyển Bác sĩ Phụ trách | `examination_record.php` (dòng 377, `#formReferDoctor`) | `POST` AJAX `index.php?page=doctor&action=transferToDoctor` | `fetch` FormData trả JSON | **2 ô nhập** (`doctor`, `reason`) + 1 ô readonly + 2 hidden (`patient_id`, `emr_id`) |
| **BS-06** | Kê đơn Smart Dosing, Tái khám & Kết thúc ca (Bước 3) | `prescription.php` (dòng 130, `#formPrescriptionStep3`) | `POST` `index.php?page=doctor&action=finishExamination` | Submit thường | **4 nhóm ô hiển thị** + mảng động `medications[i][...]` + 4 hidden |
| **BS-07** | Trả kết quả CLS tại Phòng Chức năng | `cls_queue.php` (dòng 68) | `POST` `index.php?page=doctor&action=completeClsOrder` | Submit thường (lặp theo từng phiếu chờ) | **2 ô nhập** (`result`, `cls_note`) + 2 hidden (`patient_id`, `service_id`) |
| **BS-08** | Kết thúc Khám CLS (Bác sĩ được nhờ) | `cls_exam.php` (dòng 120) | `POST` `index.php?page=doctor&action=finishClsExam` | Submit thường (có `confirm`) | **2 ô nhập** (`diagnosis`, `cls_note`) + 1 hidden (`order_id`) |

---

### 2.2. Chi tiết từng trường dữ liệu của 8 Biểu mẫu UI

#### 1) `Form BS-01` — Tìm kiếm & Lọc danh sách ca khám (`dashboard.php`)
- `page` (hidden = `doctor`), `action` (hidden = `dashboard`), `tab` (hidden = `waiting|completed|cancelled|cls|all`).
- `search` (`text`, tùy chọn): Từ khóa tìm theo tên bé, phụ huynh, SĐT, triệu chứng (tìm không dấu).
- `room` (`select`, tùy chọn): Mã buồng khám (`PK101`, `PK102`, `PK202`...), tự submit khi đổi.

#### 2) `Form BS-02` — Khám Tổng Quát & Sinh hiệu Bước 1 (`patient_info.php` — `#step1Form`)
- `patient_id` (hidden), `emr_id` (hidden, nếu có), `_csrf` (hidden), `_autosave` (gắn thêm bởi JS khi tự lưu).
- `weight` (`number`, **bắt buộc**, `step=0.1`, `min=0.5`, `max=150`): Cân nặng (kg).
- `height` (`number`, **bắt buộc trên UI**, `step=0.5`, `min=30`, `max=220`): Chiều cao (cm).
- `temp` (`number`, **bắt buộc**, `step=0.1`, `min=32`, `max=44`): Thân nhiệt (°C).
- `spo2` (`number`, tùy chọn, `min=50`, `max=100`, mặc định `98`): Chỉ số SpO2 (%).
- `nhip_tho` (`number`, tùy chọn, `min=10`, `max=90`, mặc định `28`): Nhịp thở (lần/phút).
- `national_id` (`text`, tùy chọn): Mã định danh cá nhân / BHYT.
- `clinical_symptoms` (`text`, tùy chọn trên UI): Triệu chứng lâm sàng khi tiếp nhận.
- `doctor_note` (`textarea`, tùy chọn): Ghi chú ban đầu của bác sĩ.
- `next_step` (giá trị nút submit = `examinationRecord`).

#### 3) `Form BS-03` — Khám lâm sàng, Chỉ định CLS & Vật tư Bước 2 (`examination_record.php` — `#formExamStep2`)
- `patient_id` (hidden), `next_step` (hidden = `prescription`), `has_services_flag` (`1`), `has_supplies_flag` (`1`), `_csrf` (hidden), `_autosave` + `emr_id` (thêm khi autosave JS).
- `clinical_symptoms` (`textarea`, **bắt buộc**): Triệu chứng lâm sàng thực thể.
- `diagnosis` (`textarea`, **bắt buộc**): Chẩn đoán bệnh (ICD-10), hỗ trợ chèn nhanh từ 5 chip gợi ý hoặc AI Scribe.
- `doctor_note` (`textarea`, tùy chọn): Ghi chú chuyên môn / dặn dò chuyển phòng.
- `supplies[{spId}][qty]` (`number`, `min=0`, tùy chọn nhưng tự ép tối thiểu với vật tư bắt buộc kèm dịch vụ): Số lượng từng vật tư y tế tiêu hao.
- `services[]` (`checkbox[]`, tùy chọn): Danh sách ID dịch vụ CLS / thủ thuật được chỉ định.

#### 4) `Form BS-04` — Theo dõi & Lưu kết quả CLS Bước 2 (`examination_record.php` — `#cls-tracking-form`)
- `patient_id` (hidden), `_csrf` (hidden); riêng AJAX từng thẻ (`kcSaveClsCard`) gửi thêm `_ajax=1` và `emr_id`.
- `cls_results[{sid}]` (`textarea`, tùy chọn trên HTML — rỗng sẽ mặc định `"Đã hoàn thành thực hiện."`): Kết quả thực hiện dịch vụ CLS tại chỗ.
- `cls_notes[{sid}]` (`textarea`, tùy chọn): Dặn dò / ghi chú kết quả CLS.

#### 5) `Form BS-05` — Modal Chuyển Bác sĩ Phụ trách (`examination_record.php` — `#formReferDoctor`)
- `patient_id` (hidden), `emr_id` (hidden) *(Lưu ý: cần gửi kèm CSRF token theo kiểm tra ở `__construct`)*.
- `doctor` (`select`, **bắt buộc**): Tên bác sĩ tiếp nhận (chỉ liệt kê bác sĩ khác đang trực hôm nay).
- `reason` (`textarea`, **bắt buộc**): Lý do chuyển & tóm tắt kết quả đã khám (có nút `+ Lấy từ nội dung khám`).

#### 6) `Form BS-06` — Kê đơn Smart Dosing & Kết thúc ca Bước 3 (`prescription.php` — `#formPrescriptionStep3`)
- `patient_id` (hidden), `emr_id` (hidden), `next_step` (`prescription`), `has_medications_flag` (`1`), `_csrf` (hidden).
- `diagnosis` (`textarea`, **bắt buộc**): Chẩn đoán cuối cùng.
- `medications[{i}]` (mảng động, tùy chọn — cho phép 0 hoặc nhiều thuốc):
  - `med_id` (hidden), `active_ingredient` (hidden)
  - `name` (`text`, **bắt buộc**, `readonly` nếu chọn từ danh mục)
  - `qty` (`number`, `min=1`, mặc định 1 hoặc 6)
  - `unit` (`text`, mặc định theo danh mục hoặc `Gói`)
  - `days` (`number`, `min=1`, `max=60`, mặc định `5`)
  - `usage` (`textarea`, **bắt buộc**): Liều dùng & cách uống
  - `note` (`textarea`, tùy chọn): Ghi chú thêm
- `follow_up_date` (`date`, tùy chọn, `min=hôm nay`): Ngày hẹn tái khám.
- `follow_up_slot` (`select`, tùy chọn): `"Không hẹn tái khám"` hoặc các khung giờ sinh động theo 3 ca của Admin.
- `advice` (`textarea`, tùy chọn): Lời dặn dò bác sĩ gửi phụ huynh.

#### 7) `Form BS-07` — Trả kết quả tại Phòng CLS (`cls_queue.php`)
- `patient_id` (hidden), `service_id` (hidden), `_csrf` (hidden).
- `result` (`text`, **bắt buộc**): Kết quả xét nghiệm / thủ thuật.
- `cls_note` (`text`, tùy chọn): Ghi chú / mô tả hình ảnh / tệp đính kèm.

#### 8) `Form BS-08` — Kết thúc Khám CLS của Bác sĩ được nhờ (`cls_exam.php`)
- `order_id` (hidden), `_csrf` (hidden).
- `diagnosis` (`textarea`, **bắt buộc**): Chẩn đoán / kết quả sau khi thực hiện dịch vụ CLS.
- `cls_note` (`textarea`, tùy chọn): Ghi chú chuyên môn gửi về bác sĩ chỉ định.

---

### 2.3. Các cụm nhập liệu ngoài thẻ `<form>` & Đầu vào POST ẩn

1. **Cụm AJAX Phân công / Thu hồi người thực hiện CLS (`examination_record.php`):** Select `#cls-assign-sel-{sid}` + nút `Xác nhận` / `Thu hồi — tự thực hiện` gửi `FormData` (`_csrf`, `patient_id`, `emr_id`, `srv_id`, `doctor`, `services[]`) qua `fetch` tới `assignClsDoctor`.
2. **Cụm nhập liệu Client-side:** Ô `#aiQuickNoteInput` (AI Scribe Bước 2), ô tìm dịch vụ `kcFilterCatalog` (Bước 2), ô tìm thuốc `kcFilterMeds` (Bước 3).
3. **3 Đầu vào POST ẩn hiện có trong `DoctorController` (không có `<form>` trên UI):**
   - `save_attendance`: nhận `shifts` / `selected_shifts` / `ca_sang` / `ca_chieu` / `ca_toi` + `note` / `ghi_chu`.
   - `setDutyStatus`: nhận `status` (`available`/`busy`/`off`) + `doctor_id` (tùy chọn).
   - `orderServices` (và `transferToLab`): nhận `patient_id`, `emr_id`, `clinical_symptoms`, `doctor_note`, `diagnosis`, `cls_request_note`, `assigned_doctor`, `services[]`, `supplies[]`, `service_rooms[]`, `service_doctors[]`.

---

## 🏗️ PHẦN III: KIẾN TRÚC BACKEND HYBRID & HỢP ĐỒNG DỮ LIỆU CHUẨN

### 3.1. Sơ đồ kiến trúc 3 tầng (Hybrid — Không sửa Frontend)

```mermaid
flowchart TD
    UI["Giao dien Bac si hien tai (app/views/doctor/*.php)\n6 man hinh · 8 Form (BS-01..BS-08) · AJAX Fetch"]
    CTRL["Tang Dieu phoi mong: DoctorController\nGiu nguyen 27 public action URL · Kiem tra Login, CSRF, RBAC\nChuyen doi ket qua 6 khoa thanh View / Redirect / JSON"]
    BIZ["Tang Nghiep vu loi: NghiepVuBacSi\n30 ham Tieng Viet khong dau (snake_case)\n22 ham nghiep vu chinh + 8 ham loi noi bo\nTra ve dung 1 hop dong 6 khoa chuan TV1+TV2"]
    HELPER["Tang Tien ich dung chung\nBoKiemTraDuLieu · DoctorModel · PatientModel\nInvoiceModel · DispensingModel · NotificationModel · WorkflowStore"]
    DB["CSDL MySQL PDO (database.sql)\n14 bang lien quan vai tro Bac si"]

    UI -->|"GET / POST / AJAX"| CTRL
    CTRL -->|"Goi ham nghiep vu"| BIZ
    BIZ -->|"Validate & Doc/Ghi"| HELPER
    HELPER -->|"SQL PDO Prepared Statements"| DB
    BIZ -->|"Mang 6 khoa chuan"| CTRL
    CTRL -->|"Render HTML / Redirect / JSON"| UI
```

### 3.2. Hợp đồng dữ liệu trả về chuẩn 6 khóa (Đồng bộ 100% TV1 + TV2)

Mọi hàm nghiệp vụ công khai trong lớp `NghiepVuBacSi` đều trả về đúng cấu trúc mảng chuẩn (tạo qua `BoKiemTraDuLieu::tao_ket_qua(...)`):

| Khóa phản hồi | Kiểu dữ liệu | Ý nghĩa & Quy ước sử dụng |
| :--- | :--- | :--- |
| `thanh_cong` | `bool` | `true` nếu xử lý hợp lệ (kể cả danh sách rỗng), `false` khi vi phạm nghiệp vụ/quyền/dữ liệu. |
| `ma_ket_qua` | `string` | Mã hằng định danh (VD: `THANH_CONG`, `DANH_SACH_RONG`, `CA_DA_BI_HUY`, `EMR_DA_KHOA`, `CON_CLS_CHUA_XONG`, `CHUA_DU_BUOC_2`...) để `DoctorController` quyết định redirect `msg`/`err` hoặc trả mã HTTP JSON. |
| `thong_bao` | `string` | Câu thông báo tiếng Việt rõ ràng hiển thị trực tiếp lên UI. |
| `loi_theo_truong` | `array` | Ánh xạ `['ten_truong' => 'Mô tả lỗi']` (VD: `weight`, `temp`, `diagnosis`, `reason`) phục vụ báo lỗi chính xác từng ô nhập. |
| `du_lieu` | `array \| null` | Gói dữ liệu kết quả (bệnh án, danh sách ca khám, phiếu CLS, hóa đơn gộp, bước tiếp theo...). |
| `phan_trang` | `array \| null` | Thông tin phân trang chuẩn (`trang_hien_tai`, `so_dong_moi_trang`, `tong_so_dong`, `tong_so_trang`, `vi_tri_bat_dau`, `stt_bat_dau`, `co_trang_truoc`, `co_trang_sau`) cho hàm trả danh sách; `null` cho hàm ghi/cập nhật. |

### 3.3. Lớp bảo vệ cửa ngõ tại `DoctorController::__construct()`

Trước khi chuyển lệnh xuống `NghiepVuBacSi`, `DoctorController` duy trì nguyên vẹn 3 chốt chặn:
1. **Nhận diện chế độ phản hồi JSON (`$la_yeu_cau_json`):** Áp dụng cho `transferToDoctor`, `assignClsDoctor`, `save_attendance`, `sync_tick`, `saveExamStep` (khi có `_autosave`), `savePatientProfile` (khi có `_autosave`), `saveClsResult` (khi có `_ajax`).
2. **Kiểm tra đăng nhập & CSRF:** Chưa đăng nhập → HTTP `401` (JSON) hoặc redirect `auth&action=login&err=auth_required` (HTML). Mọi yêu cầu `POST` bắt buộc xác thực CSRF qua `require_csrf_for_post($la_yeu_cau_json)`.
3. **Kiểm tra phân quyền RBAC theo từng nhóm action:**
   - Không kiểm quyền riêng (chỉ cần đăng nhập): `save_attendance`.
   - Bất kỳ quyền nào trong 5 quyền `doc_*`: `index`, `dashboard`, `sync_tick`.
   - `doc_queue`: `setDutyStatus`, `releaseRoom`.
   - Bất kỳ quyền nào trong 3 quyền khám (`doc_patient_info`, `doc_exam`, `doc_prescribe`): `patientInfo`, `examination`, `examinationRecord`, `prescription`.
   - `doc_patient_info`: `savePatientProfile`.
   - `doc_exam`: `orderServices`, `transferToLab`, `resetClsOrder`, `cancelClsItem`, `simulateRoomAction`, `saveClsResult`, `simulateLabResult`, `assignClsDoctor`, `transferToDoctor`, và `saveExamStep` (nhánh Bước 2).
   - `doc_cls_execute`: `clsQueue`, `completeClsOrder`, `clsExam`, `finishClsExam`.
   - `doc_prescribe`: `finishExamination`, và `saveExamStep` (nhánh Bước 3 khi có `has_medications_flag` hoặc chỉ có `medications`).
   - `adm_settings`: `resetDemo`.

---

## ⚙️ PHẦN IV: THIẾT KẾ CHI TIẾT 30 HÀM BACKEND (`NghiepVuBacSi`)

Toàn bộ tầng Backend Bác sĩ được chuẩn hóa thành **30 hàm** trong lớp `NghiepVuBacSi`, chia thành **7 nhóm nghiệp vụ**:
- **22 hàm công khai (Public)** ánh xạ 1-1 tới toàn bộ **23 action lõi** (4 alias `index`, `examination`, `transferToLab`, `simulateLabResult` gọi trực tiếp hàm tương ứng của action gốc; `save_attendance` là 1 trong 22 hàm; `orderServices` gộp chung cho `transferToLab`; `simulateRoomAction` gộp chung cho `simulateLabResult`).
- **8 hàm lõi nội bộ (Internal / Helper)** đảm nhiệm các quy tắc dùng chung (kiểm tra khóa/hủy ca, đồng bộ trạng thái BS, xác định bước đang dở, lọc BS nhận CLS, kiểm tra CLS chưa hoàn tất, gom chi phí nhóm nhiều BS, tính khung giờ tái khám, đồng bộ trạng thái EMR ↔ Hàng đợi ↔ Phiếu hẹn).

### 4.1. Bảng ánh xạ tổng hợp 3 chiều (UI / Form ↔ Controller Action ↔ Hàm `NghiepVuBacSi`)

| Nhóm | STT | Form / Màn hình UI | Action `DoctorController` | Tên hàm trong `NghiepVuBacSi` | Quyền RBAC | Bảng CSDL chính |
| :--- | :---: | :--- | :--- | :--- | :--- | :--- |
| **1. Điều phối & Dashboard** | 1 | `dashboard.php` + **Form BS-01** | `dashboard()` / `index()` | `lay_danh_sach_ca_kham_hom_nay()` | Bất kỳ `doc_*` | `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `ho_so_bac_si`, `buong_kham`, `phieu_hen_kham`, `hang_doi_kham_benh`, `chi_dinh_dich_vu` |
| | 2 | Nút `Giải phóng buồng` | `releaseRoom()` | `giai_phong_buong_kham()` | `doc_queue` | `ho_so_bac_si` |
| | 3 | *(Chưa gắn UI)* | `setDutyStatus()` | `cap_nhat_trang_thai_truc_bac_si()` | `doc_queue` | `ho_so_bac_si`, `thong_bao`, `cau_hinh_he_thong` |
| | 4 | *(API nền)* | `sync_tick()` | `lay_moc_dong_bo_he_thong()` | Bất kỳ `doc_*` | `cau_hinh_he_thong` |
| | 5 | *(Đã bỏ bảng DB)* | `save_attendance()` | `luu_diem_danh_ca_lam_bac_si()` | Đăng nhập | `diem_danh_ca_lam` *(đã loại bỏ trong SQL)* |
| **2. Bước 1 — Hồ sơ & Sinh hiệu** | 6 | `patient_info.php` | `patientInfo()` / `examination()` | `mo_man_hinh_ho_so_va_sinh_hieu()` | 3 quyền khám | `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `phieu_hen_kham`, `hang_doi_kham_benh`, `danh_muc_dich_vu`, `danh_muc_thuoc`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr`, `cau_hinh_he_thong` |
| | 7 | **Form BS-02** (+ Autosave) | `savePatientProfile()` | `luu_ho_so_va_sinh_hieu_buoc_1()` | `doc_patient_info` | `ho_so_benh_nhi`, `benh_an_dien_tu_emr`, `cau_hinh_he_thong` |
| **3. Bước 2 — Khám, CLS & Chuyển BS** | 8 | `examination_record.php` | `examinationRecord()` | `mo_man_hinh_kham_va_chi_dinh_cls()` | 3 quyền khám | `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `danh_muc_dich_vu`, `vat_tu_y_te`, `dich_vu_vat_tu`, `danh_muc_thuoc`, `buong_kham`, `ho_so_bac_si`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr` |
| | 9 | **Form BS-03** (+ Autosave) | `saveExamStep()` | `luu_du_thao_buoc_kham_va_cls()` | `doc_exam` / `doc_prescribe` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr`, `dich_vu_vat_tu`, `phieu_hen_kham`, `hang_doi_kham_benh` |
| | 10 | Cụm AJAX thẻ CLS | `assignClsDoctor()` | `phan_cong_hoac_thu_hoi_bac_si_cls()` | `doc_exam` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `ho_so_bac_si`, `thong_bao`, `cau_hinh_he_thong` |
| | 11 | **Form BS-04** (+ AJAX thẻ) | `saveClsResult()` | `luu_ket_qua_cls_tai_buong_kham()` | `doc_exam` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `phieu_hen_kham`, `hang_doi_kham_benh`, `thong_bao`, `cau_hinh_he_thong` |
| | 12 | Nút `Hủy` thẻ CLS / bỏ tick | `cancelClsItem()` | `huy_mot_muc_chi_dinh_cls()` | `doc_exam` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `phieu_hen_kham`, `hang_doi_kham_benh` |
| | 13 | **Form BS-05** (Modal) | `transferToDoctor()` | `chuyen_han_ca_kham_sang_bac_si_khac()` | `doc_exam` | `benh_an_dien_tu_emr`, `hang_doi_kham_benh`, `phieu_hen_kham`, `ho_so_bac_si`, `thong_bao`, `cau_hinh_he_thong` |
| **4. Bước 3 — Kê đơn & Kết thúc** | 14 | `prescription.php` | `prescription()` | `mo_man_hinh_ke_don_va_tai_kham()` | 3 quyền khám | `benh_an_dien_tu_emr`, `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `don_thuoc_mau`, `chi_dinh_dich_vu`, `cau_hinh_ca_kham` |
| | 15 | **Form BS-06** | `finishExamination()` | `chot_benh_an_ke_don_va_ket_thuc_ca()` | `doc_prescribe` | `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr`, `vat_tu_y_te`, `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `phieu_hen_kham`, `hang_doi_kham_benh`, `hoa_don_vien_phi`, `thong_bao`, `cau_hinh_he_thong` |
| **5. Thực hiện CLS độc lập** | 16 | `cls_queue.php` | `clsQueue()` | `lay_hang_doi_phong_cls()` | `doc_cls_execute` | `chi_dinh_dich_vu`, `danh_muc_dich_vu`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `buong_kham`, `dich_vu_vat_tu` |
| | 17 | **Form BS-07** | `completeClsOrder()` | `tra_ket_qua_phieu_cls_phong_chuc_nang()` | `doc_cls_execute` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `phieu_hen_kham`, `hang_doi_kham_benh`, `thong_bao`, `cau_hinh_he_thong` |
| | 18 | `cls_exam.php` | `clsExam()` | `mo_man_hinh_kham_cls_duoc_nho()` | `doc_cls_execute` | `chi_dinh_dich_vu`, `danh_muc_dich_vu`, `benh_an_dien_tu_emr`, `ho_so_benh_nhi`, `ho_so_bac_si`, `buong_kham` |
| | 19 | **Form BS-08** | `finishClsExam()` | `ket_thuc_kham_cls_duoc_nho()` | `doc_cls_execute` | `chi_dinh_dich_vu`, `benh_an_dien_tu_emr`, `phieu_hen_kham`, `hang_doi_kham_benh`, `thong_bao`, `cau_hinh_he_thong` |
| **6. Legacy, Mô phỏng & Quản trị** | 20 | *(Legacy CLS)* | `orderServices()` / `transferToLab()` | `chi_dinh_dich_vu_cls_hang_loat_cu()` | `doc_exam` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `chi_tiet_vat_tu_emr`, `thong_bao` |
| | 21 | *(Legacy CLS)* | `resetClsOrder()` | `dat_lai_toan_bo_chi_dinh_cls_cu()` | `doc_exam` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `phieu_hen_kham`, `hang_doi_kham_benh` |
| | 22 | *(Demo / Test)* | `simulateRoomAction()` / `simulateLabResult()` + `resetDemo()` | `mo_phong_tra_ket_qua_cls()` & `khoi_phuc_du_lieu_demo_bac_si()` | `doc_exam` / `adm_settings` | `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `thong_bao`, `ho_so_bac_si` |

*(Ghi chú số lượng: 22 mục trên gồm **23 hàm công khai** — do mục 22 gộp hiển thị 2 hàm `mo_phong_tra_ket_qua_cls` và `khoi_phuc_du_lieu_demo_bac_si` — cộng với **7 hàm lõi nội bộ** ở Mục 4.8 tạo thành đúng **30 hàm** trong lớp `NghiepVuBacSi`.)*

---

### 4.2. Chi tiết Nhóm 1 — Điều phối Hàng chờ & Dashboard (5 hàm công khai)

#### Hàm 1: `lay_danh_sach_ca_kham_hom_nay($ket_noi, $ma_nhan_su_hien_tai, $bo_loc)`
- **Ánh xạ:** `DoctorController::dashboard()` / `index()` · **Form BS-01** · Quyền: Bất kỳ `doc_*`.
- **Tham số đầu vào:** `$ma_nhan_su_hien_tai` (ID bác sĩ đăng nhập), `$bo_loc` (`tab`, `doctor`, `room`, `search`, `trang`).
- **Tác dụng:** Tổng hợp toàn bộ dữ liệu hiển thị cho màn hình làm việc chính của bác sĩ: hồ sơ bác sĩ trực, 5 tab trạng thái, danh sách ca khám phân trang 15 dòng/trang, danh sách phiếu CLS được đồng nghiệp nhờ, và trạng thái bận tại phòng khác của bé khám nhóm nhiều BS.
- **Logic hoạt động từng bước:**
  1. Nạp danh sách tất cả bác sĩ từ `ho_so_bac_si` + `nguoi_dung` + `chuyen_khoa`; đối chiếu tìm `$bac_si_hien_tai` theo `staff_id` (nếu không khớp lấy phần tử đầu tiên).
  2. Nếu `$bac_si_hien_tai` đang ở trạng thái `busy` khi quay về Dashboard → tự động gọi `dong_bo_trang_thai_truc_bac_si(..., 'available')` và nạp lại thông tin bác sĩ.
  3. Lấy danh sách ca khám hiệu lực hôm nay (`perDoctor = true`): chỉ nhận EMR có `DATE(thoi_diem_kham) = hôm nay`, `trang_thai_ca != 'DA_HUY'`, `hien_thi_ben_bac_si = 1`, phiếu hẹn không bị `DA_HUY`/`VANG_MAT` và không rơi vào trạng thái bị hủy toàn bộ hàng đợi hôm nay.
  4. Chuẩn hóa `$tab` trong `['waiting', 'completed', 'cancelled', 'all', 'cls']` (mặc định `'waiting'`).
  5. Nạp danh sách dịch vụ CLS mà bác sĩ khác nhờ `$bac_si_hien_tai` thực hiện (`getClsAssignmentsForDoctor`); tính `$so_cls_cho` là số phiếu có `is_done = false`.
  6. Xác định bộ lọc bác sĩ mặc định = tên chính bác sĩ đang đăng nhập (tránh hiện trùng lặp khi 1 bé đặt nhiều BS), trừ khi query có truyền `doctor`. Chuẩn hóa từ khóa `search` không dấu qua `BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau()`.
  7. Quét trước toàn bộ ca `in_progress` theo `patient_id` để lập bản đồ `$bs_dang_kham_theo_be`.
  8. Duyệt lọc từng ca theo `doctor`, `room` (so sánh không phân biệt hoa/thường), và chuỗi tìm kiếm không dấu ghép từ `patient_name + phone + parent_name + clinical_symptoms`:
     - Nếu ca chưa `in_progress`, chưa `completed`, nhưng cùng `patient_id` có bác sĩ khác đang `in_progress` → gán cờ `busy_elsewhere = true`, `status_text = 'Đang khám phòng khác'`.
     - Cộng dồn `totalCount`, `completedCount`, `waitingCount` (`cancelledCount` giữ nguyên = `0` theo hành vi hiện trạng).
     - Nhặt vào mảng `$danh_sach_loc` theo `$tab` (`waiting`: chưa `completed`; `completed`: đã `completed`; `all`: tất cả; `cancelled`: rỗng).
  9. Sắp xếp: ca chưa hoàn tất đứng trước (`completed` đứng sau), tiếp theo theo giờ hẹn/vào tăng dần, cuối cùng theo `emr_id` tăng dần.
  10. Phân trang chuẩn 15 dòng/trang (`SO_DONG_MOI_TRANG_MAC_DINH`); với mỗi ca trên trang hiện tại, truy vấn tối đa 6 dịch vụ CLS đã chỉ định (`trang_thai_thuc_hien <> 'DA_HUY'`) và gọi `xac_dinh_buoc_tiep_tuc_emr()` để gắn `resume_action`.
- **Đầu ra (`du_lieu` + `phan_trang`):** `bac_si_hien_tai`, `danh_sach_bac_si`, `danh_sach_phong`, `danh_sach_ca_kham`, `danh_sach_cls_duoc_nho`, `dem_so_luong` (`waiting`, `completed`, `cancelled`, `cls`, `all`), `sync_tick`, kèm `phan_trang`. Trả `DANH_SACH_RONG` nếu danh sách sau lọc rỗng.

#### Hàm 2: `giai_phong_buong_kham($ket_noi, $ma_nhan_su_hien_tai)`
- **Ánh xạ:** `DoctorController::releaseRoom()` · Quyền: `doc_queue`.
- **Tác dụng:** Đưa trạng thái bác sĩ đang đăng nhập về `SAN_SANG` (`available`) và cập nhật `$_SESSION['doctor_status'] = 'online'`.
- **Logic:** Gọi hàm nội bộ `dong_bo_trang_thai_truc_bac_si($ket_noi, $ma_nhan_su_hien_tai, 'available')` → trả `THANH_CONG`.

#### Hàm 3: `cap_nhat_trang_thai_truc_bac_si($ket_noi, $ma_nhan_su_hien_tai, $trang_thai_moi, $ma_bac_si_chi_dinh)`
- **Ánh xạ:** `DoctorController::setDutyStatus()` *(POST, hiện chưa gắn nút UI)* · Quyền: `doc_queue`.
- **Tác dụng:** Chuyển trạng thái trực của bác sĩ (`available` / `busy` / `off`); nếu báo nghỉ ca (`off`) sẽ phát thông báo điều phối sang Lễ tân.
- **Logic hoạt động:**
  1. Chuẩn hóa `$trang_thai_moi` trong `['available', 'busy', 'off']` (nếu ngoài danh sách đưa về `'available'`).
  2. Nếu có `$ma_bac_si_chi_dinh > 0`: tìm hồ sơ qua `DoctorModel::find()` và gọi `DoctorModel::setStatus($ma_bac_si_chi_dinh, $trang_thai_moi)`. Ngược lại gọi `dong_bo_trang_thai_truc_bac_si()` cho bác sĩ đang đăng nhập.
  3. Nếu `$trang_thai_moi === 'off'` và tìm thấy bác sĩ đích: ghi 1 bản ghi vào `thong_bao` gửi `vai_tro_nhan = 'NHAN_VIEN'` nhắc Lễ tân rà soát chuyển ca/đổi bác sĩ.
  4. Tăng `sync_tick` (`doctor_duty_changed`) và trả `THANH_CONG`.

#### Hàm 4: `lay_moc_dong_bo_he_thong($ket_noi, $moc_cu)`
- **Ánh xạ:** `DoctorController::sync_tick()` *(GET JSON)* · Quyền: Bất kỳ `doc_*`.
- **Tác dụng:** Kiểm tra hệ thống có thay đổi mới kể từ mốc `$moc_cu` hay không để phục vụ cơ chế polling realtime.
- **Logic:** Đọc `tick` từ `WorkflowStore::getSyncTick()` (`cau_hinh_he_thong`), tính `changed = ($moc_cu > 0 && $tick > $moc_cu)` → trả `du_lieu = ['tick' => $tick, 'changed' => $changed]`.

#### Hàm 5: `luu_diem_danh_ca_lam_bac_si($ket_noi, $ma_nhan_su_hien_tai, $du_lieu_post)`
- **Ánh xạ:** `DoctorController::save_attendance()` *(POST JSON — giữ đúng hành vi hiện trạng)* · Quyền: Đã đăng nhập.
- **Tác dụng:** Nhận danh sách ca làm việc trong ngày (`morning`/`afternoon`/`evening`) và ghi chú để lưu điểm danh.
- **Logic hoạt động:**
  1. Trích xuất và chuẩn hóa danh sách ca qua `AttendanceModel::extractShiftInput($du_lieu_post)`.
  2. Lấy `note` / `ghi_chu`, gọi `AttendanceModel::saveToday($ma_nhan_su_hien_tai, 'doctor', $ds_ca, $ghi_chu)`.
  3. Nếu có lỗi (chọn rỗng ca hoặc lỗi bảng DB) → trả `thanh_cong = false`, `ma_ket_qua = 'LOI_DU_LIEU'` (HTTP 422); nếu thành công → trả `THANH_CONG` kèm bản ghi `attendance`.

---

### 4.3. Chi tiết Nhóm 2 — Bước 1: Hồ sơ Bệnh nhi & Sinh hiệu (2 hàm công khai)

#### Hàm 6: `mo_man_hinh_ho_so_va_sinh_hieu($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_benh_an)`
- **Ánh xạ:** `DoctorController::patientInfo()` / `examination()` · Quyền: `doc_patient_info` / `doc_exam` / `doc_prescribe`.
- **Tác dụng:** Mở Bước 1 cho ca khám được chọn, tự động đánh dấu bắt đầu khám, nạp thông tin hồ sơ cố định, lịch sử khám chi tiết và mượn sinh hiệu dùng chung nếu bé khám nhiều bác sĩ.
- **Logic hoạt động:**
  1. Chuyển trạng thái bác sĩ đang đăng nhập sang `busy` (`dong_bo_trang_thai_truc_bac_si`).
  2. Nạp hồ sơ ca khám hiện tại qua `getPatientById($ma_benh_nhi, $ma_benh_an)`. Gọi `kiem_tra_ca_kham_hop_le_va_chua_huy()` — nếu không tồn tại hoặc bị Lễ tân hủy lượt (`cancelled_by_staff`) → trả `CA_DA_BI_HUY`.
  3. Chốt `$ma_benh_an_thuc` và ghi nhớ vào session hoạt động theo `$ma_benh_nhi`.
  4. Nếu ca đang ở trạng thái `waiting` (`CHO_KHAM`) → gọi `dong_bo_trang_thai_ca_kham(..., 'in_progress')` (cập nhật EMR `DANG_KHAM`, phiếu hẹn `DANG_KHAM`, hàng đợi `in-progress`) rồi tải lại ca khám.
  5. Nếu bệnh án thuộc nhóm nhiều bác sĩ (`visit_group !== ''`) và chính bệnh án này chưa từng lưu Bước 1 (`wf_emr_step1_saved_{emrId}`) → tự mượn `weight`, `height`, `temp`, `spo2`, `nhip_tho`, `clinical_symptoms` từ bệnh án anh em đã lưu trước trong cùng nhóm (`fillSharedVitalsFromGroup`), gắn `vitals_borrowed_from`.
  6. Tải đồng bộ: `PatientModel::find()`, lịch sử các đợt khám hoàn tất trước đây (`getPatientPastVisits`), cờ khóa `isEmrLocked()`, bệnh án đã lưu gần nhất, danh mục dịch vụ & thuốc → trả `THANH_CONG`.

#### Hàm 7: `luu_ho_so_va_sinh_hieu_buoc_1($ket_noi, $ma_benh_nhi, $ma_benh_an, $du_lieu_post, $la_tu_luu)`
- **Ánh xạ:** `DoctorController::savePatientProfile()` · **Form BS-02** (+ Autosave AJAX / `sendBeacon`) · Quyền: `doc_patient_info`.
- **Tác dụng:** Kiểm tra và lưu các chỉ số sinh hiệu, mã định danh, triệu chứng ban đầu và ghi chú khám Bước 1; đồng thời cập nhật chỉ số cân nặng/chiều cao gần nhất trên hồ sơ cố định của bé.
- **Validate đầu vào (qua `BoKiemTraDuLieu::kiem_tra_chi_so_sinh_hieu`):**
  - Chặn nếu ca khám đã bị hủy lượt (`CA_DA_BI_HUY`) hoặc bệnh án đã khóa (`EMR_DA_KHOA`).
  - Kiểm tra `weight` (cân nặng > 0, trong ngưỡng hợp lệ), `height` (chiều cao hợp lệ nếu nhập), `temp` (thân nhiệt hợp lệ), `clinical_symptoms` (mặc định fallback `'Khám nhi khoa'` nếu trống).
  - `spo2` tự kẹp trong `[50, 100]` nếu là số; `nhip_tho` tự kẹp trong `[10, 90]` nếu là số.
- **Logic hoạt động:**
  1. Xác minh tồn tại `ho_so_benh_nhi` và lấy (hoặc tạo) bệnh án đang mở `getOrCreateActiveEmrRow`.
  2. Kiểm tra khóa EMR (`isEmrLocked`); nếu đã khóa → trả `EMR_DA_KHOA`.
  3. Chạy kiểm tra sinh hiệu; nếu không hợp lệ → trả `DU_LIEU_SINH_HIEU_KHONG_HOP_LE` kèm `loi_theo_truong`.
  4. Cập nhật `ho_so_benh_nhi`: **chỉ** cập nhật `can_nang_kg`, `chieu_cao_cm`, `so_dinh_danh_ca_nhan` (tuyệt đối không ghi đè `ghi_chu_ho_so`, `co_do_tien_su_di_ung`, `benh_nen`).
  5. Cập nhật `benh_an_dien_tu_emr`: ghi `can_nang_thuc_te_kg`, `chieu_cao_cm`, `than_nhiet_do_c`, `spo2`, `nhip_tho`, `chi_so_mo_rong`, `trieu_chung_lam_sang`, `ghi_chu_kham`.
  6. Đánh dấu cờ `wf_emr_step1_saved_{emrId} = true` vào `cau_hinh_he_thong` để chia sẻ sinh hiệu cho các bác sĩ sau trong cùng nhóm khám.
  7. Xác định bước kế tiếp: nếu `$la_tu_luu = true` → trả JSON `THANH_CONG`; nếu submit thường → điều hướng tới `examinationRecord` (khi `next_step = 'examinationRecord'`) hoặc ở lại `patientInfo`.

---

### 4.4. Chi tiết Nhóm 3 — Bước 2: Khám Lâm sàng, Chỉ định CLS, Vật tư & Chuyển Bác sĩ (6 hàm công khai)

#### Hàm 8: `mo_man_hinh_kham_va_chi_dinh_cls($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_benh_an)`
- **Ánh xạ:** `DoctorController::examinationRecord()` · Quyền: 3 quyền khám.
- **Tác dụng:** Nạp toàn bộ dữ liệu cho màn hình Bước 2 gồm hồ sơ ca khám, bản nháp hiện tại, danh mục dịch vụ (kèm định mức vật tư), danh mục vật tư, danh mục thuốc (phục vụ AI Scribe), danh sách phòng, kết quả xét nghiệm và danh sách bác sĩ đang trực khác (cho cả mục phân công CLS và Modal chuyển bác sĩ).
- **Logic hoạt động:**
  1. Đặt trạng thái bác sĩ hiện tại sang `busy`.
  2. Tải ca khám qua `getPatientById` và kiểm tra chưa bị hủy (`CA_DA_BI_HUY`).
  3. Tải bản nháp hợp nhất từ `benh_an_dien_tu_emr.du_thao_kham_benh` + bảng `chi_dinh_dich_vu` + `chi_tiet_vat_tu_emr` (ưu tiên tiến độ CLS mới nhất từ `chi_dinh_dich_vu` vì đồng nghiệp trả kết quả ghi trực tiếp vào bảng này).
  4. Lọc danh sách `$ds_bac_si_kha_dung`: loại trừ chính bác sĩ đang đăng nhập và loại trừ các bác sĩ đang nghỉ/không trực hôm nay (`DoctorModel::isDoctorOffOnDate`).
  5. Trả `THANH_CONG` kèm đầy đủ gói dữ liệu view Bước 2 và cờ `isLocked`.

#### Hàm 9: `luu_du_thao_buoc_kham_va_cls($ket_noi, $ma_benh_nhi, $ma_benh_an, $du_lieu_post, $la_tu_luu)`
- **Ánh xạ:** `DoctorController::saveExamStep()` · **Form BS-03** (+ Autosave AJAX 0.9s / `sendBeacon`) · Quyền: `doc_exam` (hoặc `doc_prescribe` nếu chỉ lưu đơn thuốc).
- **Tác dụng:** Lưu nháp liên tục mọi trường thông tin ở Bước 2 (và hỗ trợ lưu nháp Bước 3): triệu chứng, chẩn đoán, ghi chú, dịch vụ CLS đã chọn, vật tư tiêu hao, thuốc/tái khám/lời dặn, đồng bộ xuống bảng `chi_dinh_dich_vu` và `chi_tiet_vat_tu_emr`.
- **Logic hoạt động:**
  1. Kiểm tra ca chưa hủy (`CA_DA_BI_HUY`) và bệnh án chưa khóa (`EMR_DA_KHOA`).
  2. Nạp bản nháp hiện hành (`getActiveConsultation`), trộn từng trường có mặt trong `$du_lieu_post`: `clinical_symptoms`, `doctor_note`, `diagnosis`, `services` (hoặc rỗng nếu có `has_services_flag`), `service_rooms`, `service_doctors` (lọc sạch qua `loc_bac_si_nhan_cls_hop_le()`).
  3. Chuẩn hóa danh sách `supplies`: lọc số lượng `> 0`, sau đó chạy `ClinicService::enforceSuppliesForServices()` để ép đủ số lượng tối thiểu cho mọi vật tư gắn cờ `bat_buoc = 1` theo dịch vụ đã tick.
  4. **Quy tắc bảo toàn trạng thái CLS khi lưu Bước 2:** Chỉ giữ lại các mục trong `cls_items` có `sid` vẫn nằm trong `services` mới; **tuyệt đối không tự khởi tạo trạng thái** cho dịch vụ mới tick nhưng chưa bấm `"Xác nhận"` người thực hiện. Nếu còn mục nào trong `cls_items` có `status !== 'done'` → cập nhật ca khám sang `waiting_results` (`CHO_CLS`).
  5. Nếu có trường Bước 3 (`medications`, `follow_up`, `follow_up_date`, `follow_up_slot`, `advice`) → ghi bổ sung vào nháp.
  6. Ghi `last_step` (`2` nếu autosave; `1`/`2`/`3` theo `next_step` nếu bấm chuyển bước) và đồng bộ xuống DB qua `saveActiveConsultation()`:
     - Cập nhật `benh_an_dien_tu_emr`.
     - Upsert tại chỗ bảng `chi_dinh_dich_vu` (update hàng đang có để **không đổi `ma_chi_dinh_id`** khi đồng nghiệp đang mở phiếu `cls_exam`; xóa các dịch vụ bị bỏ tick).
     - Ghi đè danh sách vật tư trong `chi_tiet_vat_tu_emr`.
  7. Trả `THANH_CONG` kèm `saved_at` (nếu autosave) hoặc `buoc_dich` + thông báo `draft_saved`.

#### Hàm 10: `phan_cong_hoac_thu_hoi_bac_si_cls($ket_noi, $ma_benh_nhi, $ma_benh_an, $ma_dich_vu, $ten_bac_si_nhan, $ds_dich_vu_dang_tick)`
- **Ánh xạ:** `DoctorController::assignClsDoctor()` *(POST AJAX JSON)* · Quyền: `doc_exam`.
- **Tác dụng:** Xác nhận người thực hiện cho đúng 1 dịch vụ CLS: giao cho đồng nghiệp (`$ten_bac_si_nhan` khác rỗng) hoặc tự thực hiện / thu hồi về tự làm (`$ten_bac_si_nhan` rỗng).
- **Validate & Điều kiện chặn:**
  - Chặn nếu ca đã hủy (`CA_DA_BI_HUY`), EMR đã khóa (`EMR_DA_KHOA`), hoặc `srv_id <= 0` (`THIEU_DICH_VU`).
  - Chặn nếu dịch vụ đã được bác sĩ khác hoàn tất (`status === 'done'` và `doctor !== ''` → `CLS_DA_HOAN_TAT_BOI_BS_KHAC`).
  - Nếu có `$ten_bac_si_nhan`: chạy `loc_bac_si_nhan_cls_hop_le()`; nếu không hợp lệ (không tồn tại, đang nghỉ, hoặc là chính mình) → trả `BAC_SI_NHAN_CLS_KHONG_HOP_LE`.
- **Logic hoạt động:**
  1. Gộp `$ds_dich_vu_dang_tick` và `$ma_dich_vu` vào `$draft['services']` để không mất các dịch vụ khác bác sĩ vừa tick chưa kịp autosave.
  2. Chỉ cập nhật trạng thái cho đúng `$ma_dich_vu`:
     - **Nhánh giao BS khác:** lưu `service_doctors[$sid] = $bs_hop_le`; đặt `cls_items[$sid]` ở trạng thái `'waiting'`, `doctor = $bs_hop_le`, `room = 'Tại chỗ (PK...)'`.
     - **Nhánh tự thực hiện / thu hồi:** xóa `service_doctors[$sid]`; đặt `cls_items[$sid]` ở trạng thái `'in_progress'` (chờ bác sĩ nhập kết quả và bấm `"Đã khám"`), `doctor = ''`.
  3. Lưu xuống DB (`saveActiveConsultation` → `chi_dinh_dich_vu.trang_thai_thuc_hien = 'DANG_THUC_HIEN'`).
  4. Rà toàn bộ `cls_items`: nếu còn mục chưa `done` → chuyển ca sang `waiting_results` (`CHO_CLS`); ngược lại `ready_results` (`DA_CO_KQ_CLS`).
  5. Nếu giao cho BS khác: tạo thông báo hệ thống gửi `vai_tro_nhan = 'BAC_SI'` nhắc mở tab `"Khám CLS"`.
  6. Tăng `sync_tick` (`cls_assignment_changed`) → trả JSON `THANH_CONG`.

#### Hàm 11: `luu_ket_qua_cls_tai_buong_kham($ket_noi, $ma_benh_nhi, $ma_benh_an, $du_lieu_post, $la_ajax)`
- **Ánh xạ:** `DoctorController::saveClsResult()` · **Form BS-04** (+ nút `"Đã khám"` AJAX `_ajax=1`) · Quyền: `doc_exam`.
- **Tác dụng:** Lưu kết quả và dặn dò cho một hoặc nhiều dịch vụ CLS mà bác sĩ tự thực hiện tại buồng khám, chuyển trạng thái dịch vụ sang `HOAN_TAT` (`done`).
- **Logic hoạt động:**
  1. Kiểm tra ca chưa hủy (`CA_DA_BI_HUY`) và EMR chưa khóa (`EMR_DA_KHOA`).
  2. Nếu có `diagnosis` gửi kèm → cập nhật vào `$draft['diagnosis']`.
  3. Duyệt mảng `cls_results[$sid] => $noi_dung`:
     - Bổ sung `$sid` vào `$draft['services']` nếu chưa có.
     - Gán `cls_items[$sid]` gồm `status = 'done'`, `result = trim($noi_dung) ?: 'Đã hoàn thành thực hiện.'`, `note = cls_notes[$sid]`, `updated_by = tên nhân sự hiện tại`, giữ nguyên `room` và `doctor`.
  4. Kiểm tra còn mục nào chưa `done` hay không (nhất là mục đang nhờ BS khác):
     - Nếu còn chờ → `cls_status = waiting`, trạng thái ca `waiting_results` (`CHO_CLS`).
     - Nếu đã xong hết → `cls_status = done`, trạng thái ca `ready_results` (`DA_CO_KQ_CLS`).
  5. Lưu xuống DB (`saveActiveConsultation`), cập nhật trạng thái ca, tăng `sync_tick` (`cls_saved`), tạo thông báo Website gửi SĐT phụ huynh → trả `THANH_CONG`.

#### Hàm 12: `huy_mot_muc_chi_dinh_cls($ket_noi, $ma_benh_nhi, $ma_benh_an, $ma_dich_vu)`
- **Ánh xạ:** `DoctorController::cancelClsItem()` · Quyền: `doc_exam`.
- **Tác dụng:** Hủy bỏ 1 mục dịch vụ CLS khỏi bản nháp và bảng `chi_dinh_dich_vu`, đồng thời khôi phục trạng thái ca phù hợp.
- **Logic hoạt động:**
  1. Kiểm tra ca chưa hủy (`CA_DA_BI_HUY`) và EMR chưa khóa (`EMR_DA_KHOA`).
  2. Xóa `$ma_dich_vu` khỏi `$draft['cls_items']` và lọc bỏ khỏi `$draft['services']`.
  3. Tính lại trạng thái ca:
     - Nếu `cls_items` rỗng → xóa `cls_items`, `cls_orders`, `cls_status` và đưa ca về `in_progress` (`DANG_KHAM`).
     - Nếu vẫn còn `cls_items` và tất cả đều đã `done` → đặt `cls_status = done` và chuyển ca sang `ready_results` (`DA_CO_KQ_CLS`).
  4. Lưu xuống DB (`saveActiveConsultation`), xóa cảnh báo session `doctor_cls_pending_names` → trả `THANH_CONG`.

#### Hàm 13: `chuyen_han_ca_kham_sang_bac_si_khac($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_benh_an, $ten_bac_si_dich, $ly_do)`
- **Ánh xạ:** `DoctorController::transferToDoctor()` · **Form BS-05** (Modal AJAX JSON) · Quyền: `doc_exam`.
- **Tác dụng:** Chuyển hẳn chủ sở hữu bệnh án sang bác sĩ chuyên khoa khác; tiền khám chuyển sang tính cho bác sĩ nhận, bác sĩ chuyển đi hết trách nhiệm ca này.
- **Validate & Điều kiện chặn:**
  - Chặn nếu ca bị hủy (`CA_DA_BI_HUY`), thiếu bệnh nhi/BS đích (`THIEU_DU_LIEU`), thiếu lý do (`THIEU_LY_DO`), chọn trùng chính mình (`TRUNG_BAC_SI`), BS đích không tồn tại (`KHONG_TIM_THAY_BS`), BS đích đang nghỉ/không trực (`BAC_SI_DANG_NGHI`), không tìm thấy bệnh án (`KHONG_CO_BENH_AN`), EMR đã khóa (`EMR_DA_KHOA`), hoặc bé đã có sẵn 1 bệnh án khác với đúng BS đích trong hôm nay (`DA_CO_BENH_AN`).
- **Logic hoạt động:**
  1. Giữ trạng thái `CHO_CLS` / `DA_CO_KQ_CLS` nếu ca đang có tiến độ CLS; ngược lại đưa trạng thái ca về `CHO_KHAM` để hiển thị chờ tại bác sĩ nhận.
  2. Nối ghi chú `'Chuyển từ <BS cũ>: <lý do>'` vào `benh_an_dien_tu_emr.ghi_chu_kham`; cập nhật `ma_bac_si_id`, `ma_buong_kham_id`, `chi_phi_kham_bac_si = giá khám BS mới`, `trang_thai_ca`.
  3. Đồng bộ `hang_doi_kham_benh` (cập nhật `ma_bac_si_id`, `ma_buong_kham_id`, `ma_benh_an_id` + metadata `wf_q_{stt}`) và `phieu_hen_kham` (nếu có `ma_phieu_hen_id` + metadata `wf_appt_{id}`).
  4. Tạo 2 thông báo: 1 thông báo Website tới SĐT phụ huynh và 1 thông báo Hệ thống tới vai trò `NHAN_VIEN`.
  5. Đặt lại bác sĩ chuyển đi về trạng thái `available`, xóa `$_SESSION['doctor_active_emr'][$ma_benh_nhi]`, tăng `sync_tick` (`doctor_case_transferred`) → trả JSON `THANH_CONG`.

---

### 4.5. Chi tiết Nhóm 4 — Bước 3: Kê đơn Smart Dosing, Tái khám & Kết thúc ca (2 hàm công khai)

#### Hàm 14: `mo_man_hinh_ke_don_va_tai_kham($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_benh_an)`
- **Ánh xạ:** `DoctorController::prescription()` · Quyền: 3 quyền khám.
- **Tác dụng:** Mở màn hình Bước 3, nạp danh mục thuốc kèm tồn kho/hạn dùng FEFO, đơn thuốc mẫu, danh sách CLS còn treo (để UI khóa nút Kết thúc ca nếu chưa xong), và sinh toàn bộ khung giờ tái khám theo cấu hình 3 ca động của Admin.
- **Logic hoạt động:**
  1. Đặt trạng thái bác sĩ sang `busy`, tải ca khám và kiểm tra chưa hủy (`CA_DA_BI_HUY`).
  2. Nạp bản nháp `getActiveConsultation` (fallback `savedRecord`), tải danh mục thuốc (`getMedications` gồm tồn lô khả dụng + hạn dùng gần nhất) và đơn thuốc mẫu (`getPrescriptionTemplates`).
  3. Gọi hàm nội bộ `lay_ds_cls_chua_hoan_tat()` để xác định `$pendingClsServices`.
  4. Đọc cấu hình 3 ca động từ `WorkflowStore::getShiftConfig()` (`cau_hinh_ca_kham`) và sinh danh sách khung giờ (`HH:MM - HH:MM`) theo độ dài slot (`slot_minutes`).
  5. Trả `THANH_CONG` kèm cờ `isLocked`.

#### Hàm 15: `chot_benh_an_ke_don_va_ket_thuc_ca($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_benh_an, $du_lieu_post)`
- **Ánh xạ:** `DoctorController::finishExamination()` · **Form BS-06** · Quyền: `doc_prescribe`.
- **Tác dụng:** Hoàn tất toàn bộ quy trình khám của bác sĩ: xác thực đủ Bước 2 & CLS, đối chiếu tồn kho thuốc, khóa cứng bệnh án EMR, trừ kho vật tư, lưu đơn thuốc điện tử, tính/gộp hóa đơn viện phí (đơn BS hoặc nhóm nhiều BS), tạo phiếu chờ cấp phát dược và gửi thông báo.
- **Validate & Điều kiện chặn đầu vào:**
  1. Ca chưa bị hủy (`CA_DA_BI_HUY`) và bệnh án chưa khóa (`EMR_DA_KHOA`).
  2. Hợp nhất dữ liệu POST với bản nháp hiện hành (lưu lại bản nháp trước khi kiểm tra để không mất công nhập nếu bị trả về Bước 2).
  3. Bắt buộc có cả `clinical_symptoms` và `diagnosis` khác rỗng; nếu thiếu → trả `CHUA_DU_BUOC_2` (điều hướng về Bước 2).
  4. Kiểm tra qua `lay_ds_cls_chua_hoan_tat()`; nếu còn bất kỳ dịch vụ nào đã tick mà chưa có trạng thái `'done'` → trả `CON_CLS_CHUA_XONG` kèm danh sách tên dịch vụ đang chờ (điều hướng về Bước 2).
- **Logic hoạt động từng bước:**
  1. **Đối chiếu danh mục & tồn kho thuốc (FEFO):**
     - Duyệt từng thuốc hợp lệ (`name !== ''`), khớp theo `med_id`, rồi khớp chính xác tên, rồi khớp từ đầu tiên.
     - Kiểm tra tồn kho khả dụng (`stock < qty` hoặc không thuộc danh mục → `$isOutOfStock = true`, `$buyOutside = true`, `duoc_chon_mua = 0`, tự nối ghi chú `"Mua ngoài (hết tồn kho phòng khám)"`).
     - Tách thành 3 mảng: `$formattedMeds` (lưu JSON bệnh án), `$invoiceMedications` (tính tiền hóa đơn — chỉ cộng tiền thuốc mua tại phòng khám), `$dispItems` (tạo phiếu cấp phát dược FEFO).
  2. **Xử lý thông tin hẹn tái khám:**
     - Nhận diện khung giờ chọn (`follow_up_slot`) → suy ra buổi (`morning`/`afternoon`/`evening`); nếu có ngày tái khám hợp lệ (`phan_tich_ngay_tai_kham()`) nhưng chưa chọn khung giờ thì gọi `AppointmentModel::findFirstAvailableSlot()`.
     - **Lưu ý quy ước:** Chỉ lưu thông tin tái khám vào EMR; lịch hẹn tái khám chính thức chỉ được sinh sang tài khoản Phụ huynh **sau khi hóa đơn được thanh toán**.
  3. **Chốt và khóa bệnh án (`saveExaminationRecord`):**
     - Ép đủ vật tư bắt buộc, ghi bản ghi cuối vào `benh_an_dien_tu_emr` (`trang_thai_ca = 'HOAN_TAT'`, `co_khoa_benh_an = 1`, `la_du_thao_nhap = 0`, lưu `ngay_hen_tai_kham`, `buoi_tai_kham`, `loi_dan_do_bac_si`, JSON `du_thao_kham_benh`).
     - Trừ tồn kho vật tư 1 lần duy nhất (`deductSupplyStockForEmr`, bảo vệ chống trừ đúp bằng cờ `supplies_deducted`).
     - Nếu có thuốc khớp danh mục: tạo/cập nhật `don_thuoc_dien_tu` (`CHO_THANH_TOAN`) và `chi_tiet_don_thuoc` (gắn lô FEFO gần hạn nhất nếu mua tại phòng khám).
     - Đồng bộ trạng thái `completed` sang `phieu_hen_kham` và `hang_doi_kham_benh` (nếu nhóm nhiều BS chưa xong hết thì hàng đợi giữ `in-progress`), tăng `so_lan_kham` và `lan_kham_cuoi` trên `ho_so_benh_nhi`.
  4. **Giải phóng bác sĩ:** Xóa phiên nháp session và đặt bác sĩ về `available`.
  5. **Ghi phần chi phí bác sĩ & Kiểm tra gộp hóa đơn nhóm nhiều BS:**
     - Lưu JSON `chi_tiet_thanh_toan` lên EMR (gồm tiền khám bác sĩ, danh sách dịch vụ CLS có giá, thuốc, `dispense_items`; **vật tư tiêu hao không tính tiền vào hóa đơn**).
     - **Nhánh nhóm nhiều BS chưa khám xong hết (`!isVisitGroupComplete`):** Chưa lập hóa đơn, gửi thông báo Website cho phụ huynh liệt kê các bác sĩ còn chờ → kết thúc và trả `HOAN_TAT_CHO_BS_KHAC`.
     - **Nhánh đơn BS hoặc nhóm nhiều BS đã khám xong toàn bộ:**
       - Nếu có nhóm → gọi `tong_hop_chi_phi_nhom_kham()` gộp toàn bộ tiền khám, dịch vụ, thuốc và phiếu cấp phát của tất cả BS trong nhóm.
       - Tìm hóa đơn `pending` hiện có theo `visit_group` hoặc bất kỳ `emr_id` nào trong nhóm: nếu chưa có → `InvoiceModel::create()`; nếu đã có → `InvoiceModel::syncFromExamination()`.
       - Nếu có thuốc mua tại phòng khám (`$invoiceDispItems` không rỗng) → gọi `DispensingModel::create()` với trạng thái `waiting_payment`.
       - Tạo 2 thông báo Website cho phụ huynh: (a) Hóa đơn viện phí mới kèm tổng tiền; (b) Có kết quả khám & đơn thuốc mới vào Sổ Y Bạ.
       - Tăng `sync_tick` (`exam_finished`) → trả `THANH_CONG`.

---

### 4.6. Chi tiết Nhóm 5 — Thực hiện Cận lâm sàng độc lập (4 hàm công khai)

#### Hàm 16: `lay_hang_doi_phong_cls($ket_noi, $ma_phong_loc)`
- **Ánh xạ:** `DoctorController::clsQueue()` (`cls_queue.php`) · Quyền: `doc_cls_execute`.
- **Tác dụng:** Lấy danh sách các phiếu chỉ định CLS chuyển phòng chức năng đang chờ thực hiện (`trang_thai_thuc_hien IN ('DA_CHI_DINH', 'DANG_THUC_HIEN')`, `ma_buong_thuc_hien` không chứa `"Tại chỗ"`, `bac_si_thuc_hien` rỗng, bệnh án chưa bị hủy/ẩn), hỗ trợ lọc theo mã phòng và đính kèm danh sách vật tư đi kèm.
- **Đầu ra:** Danh sách `clsOrders` + danh sách phòng; trả `DANH_SACH_RONG` nếu không còn phiếu chờ.

#### Hàm 17: `tra_ket_qua_phieu_cls_phong_chuc_nang($ket_noi, $ma_nhan_su_hien_tai, $ma_benh_nhi, $ma_dich_vu, $ket_qua, $ghi_chu_cls)`
- **Ánh xạ:** `DoctorController::completeClsOrder()` · **Form BS-07** · Quyền: `doc_cls_execute`.
- **Tác dụng:** Phòng CLS/Thủ thuật nhập kết quả và ghi chú trả về buồng khám chính.
- **Validate & Logic hoạt động:**
  1. Kiểm tra `patient_id > 0` và `service_id > 0`.
  2. Kiểm tra ca chưa hủy (`CA_DA_BI_HUY`), EMR chưa khóa (`EMR_DA_KHOA`), và `$ket_qua !== ''` (`THIEU_KET_QUA_CLS`).
  3. Nạp bản nháp của bệnh án, bổ sung `$ma_dich_vu` vào `services` nếu thiếu, cập nhật `cls_items[$ma_dich_vu]` sang `status = 'done'`, `result`, `note`, `updated_by`.
  4. Kiểm tra tất cả mục trong `cls_items`: nếu không còn mục nào `'waiting'` → đặt `cls_status = done`, cập nhật ca khám sang `ready_results` (`DA_CO_KQ_CLS`) và gửi thông báo Website cho phụ huynh.
  5. Lưu bản nháp (`saveActiveConsultation`), tăng `sync_tick` (`cls_completed`) → trả `THANH_CONG`.

#### Hàm 18: `mo_man_hinh_kham_cls_duoc_nho($ket_noi, $ten_bac_si_hien_tai, $ma_chi_dinh)`
- **Ánh xạ:** `DoctorController::clsExam()` (`cls_exam.php`) · Quyền: `doc_cls_execute`.
- **Tác dụng:** Tìm đúng phiếu chỉ định CLS theo `ma_chi_dinh_id` được giao đích danh cho bác sĩ đang đăng nhập (kèm cả phiếu đã xong để xem lại) và trả cờ khóa `isLocked = is_done || isEmrLocked`.
- **Ngoại lệ:** Không tìm thấy hoặc không đúng người được giao → trả `KHONG_TIM_THAY_PHIEU_CLS`.

#### Hàm 19: `ket_thuc_kham_cls_duoc_nho($ket_noi, $ten_bac_si_thuc_hien, $ma_chi_dinh, $chan_doan, $ghi_chu_cls)`
- **Ánh xạ:** `DoctorController::finishClsExam()` · **Form BS-08** · Quyền: `doc_cls_execute`.
- **Tác dụng:** Bác sĩ được nhờ thực hiện dịch vụ CLS ghi nhận Chẩn đoán & Ghi chú trả trực tiếp vào phiếu chỉ định của bệnh án gốc (không mở bệnh án mới, không tính thêm tiền khám).
- **Validate & Điều kiện chặn:**
  - Phiếu không tồn tại / không đúng người được giao (`KHONG_TIM_THAY`), đã trả kết quả trước đó (`DA_TRA_KQ`), bệnh án gốc đã khóa (`EMR_DA_KHOA`), hoặc thiếu chẩn đoán (`THIEU_CHAN_DOAN`).
- **Logic hoạt động:**
  1. Cập nhật trực tiếp bảng `chi_dinh_dich_vu` (`ket_qua_xet_nghiem_test`, `ghi_chu_cls`, `nguoi_cap_nhat`, `thoi_gian_cap_nhat`, `trang_thai_thuc_hien = 'HOAN_TAT'`).
  2. Cập nhật đồng bộ phần `cls_items[$sid]` trực tiếp trong JSON `benh_an_dien_tu_emr.du_thao_kham_benh` (không đi qua `saveActiveConsultation` để tránh ghi đè/xóa mất phiếu chỉ định khác).
  3. Đếm số phiếu `chi_dinh_dich_vu` còn chưa `HOAN_TAT`/`DA_HUY` trên bệnh án gốc: nếu bằng `0` → chuyển trạng thái ca sang `ready_results` (`DA_CO_KQ_CLS`).
  4. Tạo thông báo Hệ thống gửi `vai_tro_nhan = 'BAC_SI'` báo đã có kết quả CLS kèm tóm tắt chẩn đoán/ghi chú.
  5. Tăng `sync_tick` (`cls_assignment_done`) → trả `THANH_CONG`.

---

### 4.7. Chi tiết Nhóm 6 — Legacy CLS, Mô phỏng & Quản trị Demo (4 hàm công khai)

#### Hàm 20: `chi_dinh_dich_vu_cls_hang_loat_cu($ket_noi, $ma_benh_nhi, $ma_benh_an, $du_lieu_post, $phuong_thuc)`
- **Ánh xạ:** `DoctorController::orderServices()` & alias `transferToLab()` *(Legacy)* · Quyền: `doc_exam`.
- **Tác dụng:** Chỉ định hàng loạt dịch vụ CLS theo danh sách `service_rooms` và `service_doctors`: giữ nguyên dịch vụ đã `done`, gắn `'waiting'` cho dịch vụ chuyển phòng khác hoặc giao BS khác, gắn `'done'` ngay cho dịch vụ tại chỗ; đồng bộ vật tư bắt buộc, lưu nháp, cập nhật trạng thái `waiting_results` nếu có chuyển phòng/BS và phát thông báo.
- **Ngoại lệ:** Không chọn dịch vụ nào → `CHUA_CHON_DICH_VU_CLS`; ca đã hủy → `CA_DA_BI_HUY`; EMR khóa → `EMR_DA_KHOA`.

#### Hàm 21: `dat_lai_toan_bo_chi_dinh_cls_cu($ket_noi, $ma_benh_nhi, $ma_benh_an)`
- **Ánh xạ:** `DoctorController::resetClsOrder()` *(Legacy)* · Quyền: `doc_exam`.
- **Tác dụng:** Xóa sạch `cls_items` và `cls_status` trong bản nháp của bệnh án, lưu lại và đặt trạng thái ca khám về `waiting` (`CHO_KHAM`).

#### Hàm 22: `mo_phong_tra_ket_qua_cls($ket_noi, $ma_benh_nhi, $pham_vi_phong, $ma_dich_vu)`
- **Ánh xạ:** `DoctorController::simulateRoomAction()` & alias `simulateLabResult()` *(Mô phỏng)* · Quyền: `doc_exam`.
- **Tác dụng:** Tự động điền kết quả mẫu theo nhóm tên dịch vụ (Cúm A, RSV, Nội soi, Khí dung, mặc định) cho 1 dịch vụ (`srv_id > 0`) hoặc toàn bộ dịch vụ theo loại phòng (`all`/`lab`/`procedure`); nếu tất cả đã `done` → chuyển ca sang `ready_results` và gửi thông báo Website cho phụ huynh.

#### Hàm 23: `khoi_phuc_du_lieu_demo_bac_si($ket_noi, $ma_nhan_su_hien_tai)`
- **Ánh xạ:** `DoctorController::resetDemo()` *(Quản trị)* · Quyền: `adm_settings`.
- **Tác dụng:** Gọi `ClinicService::resetData()` và đặt bác sĩ hiện tại về trạng thái `available`.

---

### 4.8. Chi tiết Nhóm 7 — 7 Hàm Lõi Nội bộ (Internal Helpers) trong `NghiepVuBacSi`

| STT | Tên hàm nội bộ (`private` / `protected`) | Tác dụng & Logic cốt lõi | Thay thế cho đoạn mã hiện tại |
| :---: | :--- | :--- | :--- |
| 24 | `kiem_tra_ca_kham_hop_le_va_chua_huy($thong_tin_ca)` | Kiểm tra mảng ca khám không rỗng và không gắn cờ `cancelled_by_staff`; nếu vi phạm trả mã `CA_DA_BI_HUY`. | `DoctorController::guardCancelledCase()` |
| 25 | `dong_bo_trang_thai_truc_bac_si($ket_noi, $ma_nhan_su, $trang_thai)` | Chuẩn hóa `available`/`busy`/`off`, đồng bộ `$_SESSION['doctor_status']` (`online`/`busy`/`off`) và cập nhật `ho_so_bac_si.trang_thai_realtime`. | `DoctorController::syncDoctorStatus()` |
| 26 | `xac_dinh_buoc_tiep_tuc_emr($ket_noi, $ma_benh_an, $trang_thai_ca)` | Đọc `du_thao_kham_benh`: ưu tiên `last_step` (`1→patientInfo`, `2→examinationRecord`, `3→prescription`); fallback: có thuốc → Bước 3, có dịch vụ/CLS/chẩn đoán/triệu chứng hoặc ca đang `in_progress`/`waiting_results`/`ready_results` → Bước 2, còn lại → Bước 1. | `DoctorController::resumeActionForEmr()` |
| 27 | `loc_bac_si_nhan_cls_hop_le($ket_noi, $ds_tho, $ten_bs_hien_tai)` | Lọc mảng `[service_id => tên BS]`: bỏ trống, loại chính bác sĩ đang khám, đối chiếu tồn tại trong `ho_so_bac_si` và phải đang trực (`!isDoctorOffOnDate`). | `DoctorController::sanitizeClsDoctors()` |
| 28 | `lay_ds_cls_chua_hoan_tat($ket_noi, $ma_benh_nhi, $ban_nhap, $thong_tin_ca)` | So khớp `draft['services']` với `draft['cls_items']`: bất kỳ dịch vụ nào đã tick nhưng chưa có `status === 'done'` (kể cả chưa xác nhận người thực hiện) đều trả về mảng `[['id', 'name']]` để khóa nút Kết thúc ca. | `DoctorController::getPendingClsServices()` |
| 29 | `phan_tich_ngay_tai_kham($chuoi_tai_kham, $ngay_chon_tho)` | Ưu tiên chuyển đổi `follow_up_date` sang `dd/mm/YYYY`; nếu rỗng kiểm tra chuỗi `"không hẹn"` → `null`, tách regex `dd/mm/YYYY` hoặc `"sau N ngày"`. | `DoctorController::parseFollowUpDate()` |
| 30 | `dong_bo_trang_thai_ca_kham($ket_noi, $ma_benh_nhi, $trang_thai_ung_dung, $chan_doan, $ma_benh_an)` | Chuyển đổi trạng thái ứng dụng (`waiting`/`in_progress`/`waiting_results`/`ready_results`/`completed`) sang DB (`CHO_KHAM`/`DANG_KHAM`/`CHO_CLS`/`DA_CO_KQ_CLS`/`HOAN_TAT`) và cập nhật đồng bộ 3 bảng: `benh_an_dien_tu_emr`, `phieu_hen_kham`, `hang_doi_kham_benh` (giữ hàng đợi `in-progress` nếu nhóm nhiều BS chưa xong hết) + tăng `sync_tick`. | `ClinicService::updateAppointmentStatus()` |

---

## 🔄 PHẦN V: SƠ ĐỒ TRẠNG THÁI, MA TRẬN NGOẠI LỆ & CƠ SỞ DỮ LIỆU

### 5.1. Vòng đời trạng thái Bệnh án EMR & Phiếu chỉ định CLS

```mermaid
stateDiagram-v2
    [*] --> CHO_KHAM: Le tan tiep nhan (hang_doi + EMR nhap)
    CHO_KHAM --> DANG_KHAM: Bac si mo Buoc 1 (patientInfo)
    CHO_KHAM --> DA_HUY: Le tan huy luot (hien_thi_ben_bac_si = 0)
    DANG_KHAM --> CHO_CLS: Phan cong CLS (tu lam / nho BS / chuyen phong)
    DANG_KHAM --> CHO_KHAM: Chuyen han sang BS khac (transferToDoctor)
    CHO_CLS --> DA_CO_KQ_CLS: Tat ca muc CLS deu HOAN_TAT
    CHO_CLS --> DANG_KHAM: Huy het muc CLS dang cho (cancelClsItem)
    DA_CO_KQ_CLS --> CHO_CLS: Chi dinh/phan cong them CLS moi
    DANG_KHAM --> HOAN_TAT: Chot benh an Buoc 3 (khong co CLS treo)
    DA_CO_KQ_CLS --> HOAN_TAT: Chot benh an Buoc 3 (co_khoa_benh_an = 1)
    HOAN_TAT --> [*]: Khoa cung — chi xem lai
```

### 5.2. Ma trận xử lý toàn bộ nhánh `else` & Ngoại lệ nghiệp vụ

| Tình huống ngoại lệ / Nhánh `else` | Mã kết quả (`ma_ket_qua`) | Chế độ phản hồi hiện hành (HTML vs JSON) |
| :--- | :--- | :--- |
| Chưa đăng nhập tài khoản | `CHUA_DANG_NHAP` | JSON `401` hoặc redirect `auth&action=login&err=auth_required`. |
| Không đủ quyền RBAC (`doc_*` / `adm_settings`) | `KHONG_CO_QUYEN` | JSON `403` hoặc render `admin/forbidden` (HTTP `403`). |
| Sai hoặc thiếu CSRF token trên POST | `LOI_CSRF` | Chặn bởi `require_csrf_for_post()` (JSON hoặc thông báo lỗi phiên). |
| Ca khám không tồn tại hoặc bị Lễ tân hủy lượt | `CA_DA_BI_HUY` | JSON `422` hoặc redirect `dashboard&msg=cancelled_turn&err=case_cancelled` (hoặc `clsQueue&err=case_cancelled`). |
| Bệnh án đã chốt `HOAN_TAT` (`co_khoa_benh_an = 1`) | `EMR_DA_KHOA` | JSON `422` hoặc redirect kèm `err=emr_locked`, khóa toàn bộ nút lưu. |
| Sinh hiệu Bước 1 sai ngưỡng (cân nặng, chiều cao, thân nhiệt) | `DU_LIEU_SINH_HIEU_KHONG_HOP_LE` | Autosave trả JSON `success: false`; submit thường lưu `$_SESSION['doctor_step1_error']` và redirect `patientInfo&err=invalid_vitals`. |
| Kết thúc ca nhưng thiếu Triệu chứng hoặc Chẩn đoán Bước 2 | `CHUA_DU_BUOC_2` | Lưu lại nháp Bước 3, redirect `examinationRecord&err=incomplete_exam`. |
| Kết thúc ca khi còn dịch vụ CLS chưa có kết quả (`status !== 'done'`) | `CON_CLS_CHUA_XONG` | Lưu lại nháp Bước 3 + tên dịch vụ treo vào session, redirect `examinationRecord&msg=cls_pending`. |
| Thuốc kê hết tồn kho / không khớp kho phòng khám | `THUOC_CHUYEN_MUA_NGOAI` *(cảnh báo mềm)* | Không chặn chốt ca; tự chuyển `duoc_chon_mua = 0`, không cộng vào hóa đơn & phiếu cấp phát, ghi chú `"Mua ngoài (hết tồn kho phòng khám)"`. |
| Phân công CLS cho BS đã hoàn tất phiếu hoặc BS nghỉ/chính mình | `CLS_DA_HOAN_TAT_BOI_BS_KHAC` / `BAC_SI_NHAN_CLS_KHONG_HOP_LE` | JSON `422` kèm thông báo lý do cụ thể. |
| Chuyển BS: thiếu lý do / trùng BS / BS nghỉ / bé đã có EMR với BS đó | `THIEU_LY_DO` / `TRUNG_BAC_SI` / `BAC_SI_DANG_NGHI` / `DA_CO_BENH_AN` | JSON `422` hiển thị trong `#refer-modal-alert`. |
| Trả kết quả Phòng CLS hoặc Khám CLS nhờ BS nhưng để trống kết quả/chẩn đoán | `THIEU_KET_QUA_CLS` / `THIEU_CHAN_DOAN` | Redirect `clsQueue&err=empty_result` hoặc `clsExam&err=cls_need_diagnosis`. |
| Phiếu CLS nhờ BS đã trả kết quả hoặc bị BS chỉ định hủy mất | `DA_TRA_KQ` / `KHONG_TIM_THAY_PHIEU_CLS` | Redirect `clsExam&err=cls_already_done` hoặc `dashboard&tab=cls&err=cls_assignment_missing`. |
| Nhóm khám nhiều BS mới chỉ xong 1 phần | `HOAN_TAT_CHO_BS_KHAC` | Lưu phần chi phí vào `chi_tiet_thanh_toan`, **chưa lập hóa đơn**, gửi thông báo tiến độ, redirect `dashboard&tab=completed&msg=finished`. |
| Danh sách ca khám / Hàng đợi CLS rỗng | `DANH_SACH_RONG` | `thanh_cong = true`, trả mảng rỗng hiển thị Empty State thân thiện. |

### 5.3. 14 Bảng CSDL trong `database.sql` liên quan trực tiếp vai trò Bác sĩ

| STT | Tên bảng CSDL | Chế độ thao tác | Mục đích sử dụng ở phân hệ Bác sĩ |
| :---: | :--- | :---: | :--- |
| 1 | `nguoi_dung` | Đọc | Lấy thông tin tài khoản, tên bác sĩ, quyền hạn RBAC (`quyen_han`), trạng thái hoạt động. |
| 2 | `ho_so_bac_si` | Đọc / Ghi | Đọc hồ sơ chuyên môn, giá khám, phòng mặc định, lịch nghỉ; ghi `trang_thai_realtime` (`SAN_SANG`/`DANG_KHAM`/`NGHI_CA`). |
| 3 | `chuyen_khoa` | Đọc | Hiển thị chuyên khoa của bác sĩ khi lọc và khi chọn bác sĩ chuyển ca. |
| 4 | `buong_kham` | Đọc | Lấy danh sách buồng khám để lọc Dashboard, Phòng CLS và ánh xạ `ma_buong_kham_id`. |
| 5 | `ho_so_benh_nhi` | Đọc / Ghi | Đọc hồ sơ cố định, dị ứng, bệnh nền; ghi cập nhật `can_nang_kg`, `chieu_cao_cm`, `so_dinh_danh_ca_nhan`, `so_lan_kham`, `lan_kham_cuoi`. |
| 6 | `phieu_hen_kham` | Đọc / Ghi | Đọc giờ hẹn, ghi chú khách hàng; đồng bộ `trang_thai_lich_hen` (`DANG_KHAM`/`HOAN_TAT`) và đổi `ma_bac_si_id`/`ma_buong_kham_id` khi chuyển BS. |
| 7 | `hang_doi_kham_benh` | Đọc / Ghi | Kiểm tra ca bị hủy lượt, đồng bộ `trang_thai` (`in-progress`/`completed`) và đổi bác sĩ/buồng khi chuyển BS. |
| 8 | `benh_an_dien_tu_emr` | Đọc / Ghi | **Bảng trung tâm:** sinh hiệu, triệu chứng, chẩn đoán, ghi chú, lời dặn, tái khám, trạng thái ca, khóa bệnh án, bản nháp JSON `du_thao_kham_benh`, `chi_tiet_thanh_toan`, `ma_nhom_kham`. |
| 9 | `danh_muc_dich_vu` | Đọc | Danh mục dịch vụ CLS/thủ thuật và đơn giá niêm yết. |
| 10 | `chi_dinh_dich_vu` | Đọc / Ghi / Xóa | Quản lý từng phiếu chỉ định CLS, phòng thực hiện, `bac_si_thuc_hien`, kết quả, ghi chú CLS, trạng thái (`DA_CHI_DINH`/`DANG_THUC_HIEN`/`HOAN_TAT`/`DA_HUY`). |
| 11 | `vat_tu_y_te` & `dich_vu_vat_tu` & `chi_tiet_vat_tu_emr` | Đọc / Ghi / Xóa | Đọc định mức vật tư kèm dịch vụ, lưu chi tiết vật tư sử dụng trong EMR và trừ `ton_kho` 1 lần khi chốt ca. |
| 12 | `danh_muc_thuoc` & `kho_duoc_so_lo_han_dung` & `don_thuoc_mau` | Đọc | Nạp danh mục thuốc Smart Dosing, kiểm tra tồn kho khả dụng theo lô FEFO gần hạn nhất, nạp đơn mẫu. |
| 13 | `don_thuoc_dien_tu` & `chi_tiet_don_thuoc` | Đọc / Ghi / Xóa | Lưu đơn thuốc chính thức khi chốt ca (`CHO_THANH_TOAN`), gắn `ma_lo_kho_id` và cờ `duoc_chon_mua`, dùng lại cho lịch sử khám. |
| 14 | `hoa_don_vien_phi` & `thong_bao` & `cau_hinh_he_thong` & `cau_hinh_ca_kham` | Đọc / Ghi | Tạo/đồng bộ hóa đơn viện phí (đơn/nhóm BS), phát thông báo đa vai trò, lưu `sync_tick` & cờ `wf_emr_step1_saved_*`, đọc cấu hình 3 ca tái khám. |

*(Lưu ý: Phiếu cấp phát dược `DispensingModel::create()` ghi vào bảng đơn thuốc / metadata WorkflowStore tương ứng trong tầng Model.)*

---

## ⚠️ PHẦN VI: CẢNH BÁO LỖI TỒN ĐỌNG, ĐIỂM LỆCH HIỆN TRẠNG & ĐỀ XUẤT GIA CỐ

> **Lưu ý quan trọng:** Toàn bộ các hàm ở **Phần IV** được thiết kế bảo toàn 100% hành vi hiện trạng của mã nguồn theo yêu cầu đã chốt. Bảng dưới đây tổng hợp các **lỗ hổng thực tế phát hiện trong quá trình kiểm toán sâu** để bạn chủ động cân nhắc xử lý khi bước sang giai đoạn lập trình / nâng cấp.

### 6.1. Danh sách 10 điểm lệch & lỗ hổng kỹ thuật phát hiện

| Mức độ | STT | Vị trí mã nguồn | Mô tả thực trạng & Hệ quả | Đề xuất gia cố (không cần sửa UI nếu chưa muốn) |
| :---: | :---: | :--- | :--- | :--- |
| 🔴 **Nghiêm trọng** | 1 | `DoctorController::finishExamination()` (dòng 825–1176) & `ClinicService::saveExaminationRecord()` | **Thiếu Database Transaction:** Quá trình chốt ca thực hiện tuần tự 7 thao tác ghi DB (khóa EMR → trừ kho vật tư → lưu đơn thuốc → cập nhật lịch/hàng đợi → lưu `chi_tiet_thanh_toan` → tạo/gộp hóa đơn → tạo phiếu cấp phát). Nếu phát sinh lỗi ở bước giữa, EMR đã bị khóa cứng `HOAN_TAT` nhưng chưa sinh hóa đơn hoặc thiếu đơn thuốc. | Bọc toàn bộ chuỗi ghi chốt ca trong `PDO::beginTransaction()` / `commit()` / `rollBack()` và đưa thông báo ra sau khi commit thành công. |
| 🔴 **Nghiêm trọng** | 2 | `cls_queue.php` (dòng 68), `completeClsOrder()` (dòng 413), `examination_record.php` (dòng 254), `saveClsResult()` (dòng 1634) | **Thiếu `emr_id` / `order_id` ở Form BS-07 & BS-04 (POST thường):** `completeClsOrder()` chỉ nhận `patient_id` + `service_id` rồi gọi `getPatientById($patientId)` không truyền `emr_id`. Khi 1 bé khám nhóm nhiều BS cùng ngày, kết quả Phòng CLS có thể ghi nhầm sang bệnh án của bác sĩ khác. Tương tự, form submit thường `#cls-tracking-form` không có `<input type="hidden" name="emr_id">` (chỉ fallback qua session). | Ở `completeClsOrder()`: suy luận chính xác `ma_benh_an_id` từ bảng `chi_dinh_dich_vu` theo `ma_dich_vu_id` đang mở của bệnh nhi (hoặc bổ sung `order_id`/`emr_id` nếu được phép cập nhật view). |
| 🔴 **Nghiêm trọng** | 3 | `examination_record.php` (dòng 377 `#formReferDoctor`) vs `DoctorController::__construct()` (dòng 20) | **Thiếu trường `csrf_field()` trong Form Modal BS-05 (`#formReferDoctor`):** Trong `examination_record.php` dòng 377–422, `<form id="formReferDoctor">` **không có `<?= csrf_field() ?>`**, trong khi `kcSubmitTransferDoctor()` gửi thẳng `new FormData(form)` bằng `fetch` POST tới `transferToDoctor` mà `DoctorController::__construct()` bắt buộc `require_csrf_for_post(true)`! Trừ khi `kidcare-ui.js` có hook tự chèn header CSRF cho `fetch`, yêu cầu chuyển bác sĩ có nguy cơ bị chặn lỗi CSRF. | Kiểm tra xem `public/js/kidcare-ui.js` có interceptor gắn `X-CSRF-Token` vào mọi `fetch` hay không; nếu không có, bắt buộc bổ sung `csrf_field()` hoặc gửi `_csrf` khi sửa bug. |
| 🟠 **Cao** | 4 | `DoctorController::save_attendance()` (dòng 102) & `database.sql` (dòng 504) | **Bảng `diem_danh_ca_lam` đã bị xóa khỏi `database.sql`** nhưng `save_attendance()` vẫn gọi `AttendanceModel::saveToday()` truy vấn vào bảng này → gọi endpoint này sẽ ném lỗi SQL `Table doesn't exist`. | Quy ước rõ: hoặc lưu điểm danh dạng JSON vào `cau_hinh_he_thong`, hoặc trả mã `TINH_NANG_DA_TAT` an toàn, hoặc khôi phục bảng nếu cần dùng lại. |
| 🟠 **Cao** | 5 | `DoctorController::transferToDoctor()` / `ClinicService::transferCaseToDoctor()` (dòng 3284–3295) | **Ghi đè `doctors_list` trong nhóm khám nhiều BS:** Khi chuyển ca của 1 bác sĩ trong nhóm nhiều BS (`ma_nhom_kham`), đoạn `patchMeta` gán cứng `'doctors_list' => [$targetProf['name']]` có thể làm mất tên các bác sĩ khác trong cùng lượt khám trên giao diện Lễ tân. | Thay thế đúng tên bác sĩ cũ bằng tên bác sĩ mới trong mảng `doctors_list` thay vì ghi đè thành mảng 1 phần tử. |
| 🟠 **Cao** | 6 | `DoctorController::cancelClsItem()`, `resetClsOrder()`, `simulateRoomAction()` | **Thay đổi dữ liệu DB bằng HTTP `GET`:** Các action hủy/reset/mô phỏng CLS hiện cho phép kích hoạt qua đường dẫn `GET`, không đi qua chốt chặn `require_csrf_for_post()`. | Chuyển dần các thao tác làm thay đổi dữ liệu sang `POST` kèm CSRF token (khi được phép đồng bộ JS). |
| 🟡 **Trung bình** | 7 | `dashboard.php` (dòng 91) & `DoctorController::dashboard()` (dòng 228) | **Tab `"Đã hủy lượt"` luôn hiển thị 0:** Giao diện vẫn hiển thị tab `cancelled`, nhưng Controller hard-code `$cancelledCount = 0` và `getAppointments(true)` lọc bỏ toàn bộ ca bị hủy, gây cảm giác tab không hoạt động. | Quyết định rõ: giữ nguyên ẩn tuyệt đối theo Quy ước 10 (ghi chú rõ Empty State) hoặc truy vấn riêng danh sách ca hủy chỉ đọc (`can_start = false`) cho tab `cancelled`. |
| 🟡 **Trung bình** | 8 | `ClinicService::saveExaminationRecord()` (dòng 3704–3722) & `finishExamination()` (dòng 928–986) | **Thuốc nhập tự do (`med_id = 0`) không lưu vào `chi_tiet_don_thuoc`:** Nếu thuốc không khớp danh mục kho, vòng lặp tạo `chi_tiet_don_thuoc` chạy `continue` (bỏ qua), khiến lịch sử khám đọc từ bảng quan hệ thiếu thuốc đó trong khi JSON `du_thao_kham_benh` vẫn có. Đồng thời `follow_up_date` chưa chặn ngày quá khứ ở phía PHP (mới chỉ đặt `min` trên HTML). | Bổ sung kiểm tra `follow_up_date >= hôm nay` ở Backend; chặn thuốc không có `med_id` hợp lệ hoặc có cơ chế ghi rõ thuốc kê ngoài danh mục. |
| 🟡 **Trung bình** | 9 | `ClinicService::saveDoctorPatientProfile()` (dòng 3020–3036) | **Validate chưa chặt ở Bước 1:** `spo2` và `nhip_tho` nếu nhập sai biên (VD `spo2 = 200` hoặc `nhip_tho = 5`) đang bị kẹp âm thầm về `100`/`10` thay vì báo lỗi cho bác sĩ; `national_id` chưa kiểm tra định dạng số định danh/BHYT; `clinical_symptoms` khi để trống bị fallback thành `'Khám nhi khoa'` khi validate nhưng lại lưu chuỗi rỗng xuống EMR. | Trả lỗi rõ ràng trong `loi_theo_truong` khi `spo2` ngoài `[50..100]` hoặc `nhip_tho` ngoài `[10..90]`, đồng bộ giá trị triệu chứng trước và sau validate. |
| 🟢 **Thấp** | 10 | `dashboard.php` (dòng 219, 372), `layouts/dashboard.php` (dòng 47), `cls_queue.php` (dòng 84) | **Lệch thông số hiển thị & đường dẫn phụ:** Comment trong `dashboard.php` ghi `8 ca / 1 trang` nhưng Controller dùng `15 dòng/trang`; menu sidebar `Khám` mặc định `patient_id=1` nếu không có tham số trên URL; nút `Mở Ca Khám` trong `cls_queue.php` thiếu `&emr_id=`; `simulateRoomAction()` hard-code tên `'BS.CKII Phạm Minh Thư'`. | Đồng bộ comment hiển thị, truyền kèm `emr_id` vào link mở ca, và đọc động tên bác sĩ phụ trách phòng CLS thay vì hard-code. |

---

### 6.2. Bảng tổng hợp Đánh giá Phản biện Kiến trúc hiện tại của Phân hệ Bác sĩ

| Chiều đánh giá | Nội dung tổng hợp |
| :--- | :--- |
| ✅ **Ưu điểm & Điểm mạnh hiện có** | - Quy trình khám 3 bước (`Hồ sơ & Sinh hiệu → Khám & CLS → Kê đơn & Kết thúc`) mạch lạc, bám sát thực tế phòng khám Nhi khoa.<br>- Hỗ trợ tốt các nghiệp vụ khó: **nhóm khám nhiều bác sĩ gộp 1 hóa đơn**, **mượn sinh hiệu dùng chung giữa các bác sĩ trong nhóm**, **phân công/thu hồi CLS cho đồng nghiệp không phát sinh tiền khám mới**, **chuyển hẳn ca ngoài chuyên khoa**, **khóa cứng EMR sau khi chốt**, **Autosave + `sendBeacon`**, **Smart Dosing theo cân nặng + CDSS dị ứng/trùng hoạt chất/tồn kho**.<br>- Đã có lớp kiểm soát RBAC 5 quyền con rõ ràng (`doc_queue`, `doc_patient_info`, `doc_exam`, `doc_cls_execute`, `doc_prescribe`). |
| ❌ **Nhược điểm & Lỗ hổng chính** | - Logic đang bị phình to và phân tán giữa `DoctorController.php` (1.726 dòng) và `ClinicService.php` (5.184 dòng), chưa tách tầng nghiệp vụ riêng và chưa đồng bộ chuẩn phản hồi 6 khóa TV1+TV2.<br>- Thiếu `PDO Transaction` ở quy trình chốt ca phức tạp nhất (`finishExamination`).<br>- Còn lẫn nhiều mã legacy/mô phỏng (`orderServices`, `resetClsOrder`, `simulateRoomAction`, `save_attendance` trỏ vào bảng đã xóa) làm tăng bề mặt lỗi và khó bảo trì. |
| 🔍 **Kịch bản vận hành dễ bị bỏ sót** | - **Khám song song 2 tab trình duyệt:** Bác sĩ mở cùng 1 bệnh án ở 2 tab, autosave ở tab cũ có thể ghi đè lên thay đổi mới ở tab kia (chưa có `version`/`updated_at` optimistic lock).<br>- **Hai bác sĩ cùng kê 1 thuốc còn ít tồn kho:** Cùng kiểm tra kho thấy còn đủ 1 hộp trước khi chốt ca, bác sĩ thứ 2 chốt sau gây âm/thiếu thuốc tại quầy Dược.<br>- **Phụ huynh hủy hoặc đổi lịch tại quầy đúng lúc bác sĩ đang ở Bước 2:** Cần kiểm tra lại cờ hủy lượt trước mọi thao tác ghi (đã có `guardCancelledCase`, cần duy trì tuyệt đối ở mọi nhánh). |
| ⚡ **Edge Cases cần đặc biệt lưu ý khi triển khai** | - Bé khám nhóm 2 BS: BS1 đã chốt ca (EMR1 `HOAN_TAT`), BS2 chuyển ca của mình sang BS3 (`transferToDoctor`) → cần đảm bảo `ma_nhom_kham` vẫn nguyên vẹn để BS3 chốt xong sẽ gộp đủ tiền của cả BS1 và BS3.<br>- Bác sĩ chỉ định 2 CLS (1 tự làm đã `done`, 1 nhờ BS khác đang `waiting`), sau đó hủy mục nhờ BS khác → ca phải tự chuyển sang `ready_results` và mở khóa nút Kết thúc ca.<br>- Bác sĩ nhấn `F5` hoặc gửi đúp nút `"Kết thúc ca & Chốt bệnh án"` (double-submit) → cần khóa EMR + cờ `supplies_deducted` + kiểm tra `existingPendingInv` trong cùng Transaction để không nhân đôi hóa đơn hoặc trừ kho 2 lần. |
