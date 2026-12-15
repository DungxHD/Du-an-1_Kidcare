# Tài Liệu Đặc Tả Và Xử Lý Phía Máy Chủ Cho Vai Trò Bác Sĩ

Tài liệu này tổng hợp đầy đủ các chức năng, biểu mẫu và quy định xử lý dữ liệu phía máy chủ của vai trò Bác sĩ trong hệ thống phòng khám nhi khoa KidCare. Khi thành viên làm giao diện hoàn thiện xong hoặc khi có yêu cầu chỉnh sửa nghiệp vụ, sẽ dựa trực tiếp vào tài liệu này để đồng bộ mã nguồn phía máy chủ.

---

## 1. Danh Sách 11 Nhóm Chức Năng Hiện Có Của Bác Sĩ

1. **Xem và lọc danh sách ca khám:** Theo dõi danh sách bệnh nhi chờ khám, đang khám, đang chờ kết quả xét nghiệm hoặc siêu âm, đã có kết quả và đã hoàn tất; lọc nhanh theo ngày hoặc trạng thái.
2. **Cập nhật trạng thái làm việc và chấm công:** Tự chuyển trạng thái làm việc (sẵn sàng, đang khám, nghỉ ca) và ghi nhận chấm công ca trực.
3. **Xem thông tin bệnh nhi và lịch sử khám cũ (Bước 1):** Xem thông tin hành chính của bé, chỉ số sức khỏe do lễ tân đo, cảnh báo dị ứng hoặc bệnh nền và toàn bộ các đợt khám trước đây.
4. **Cập nhật thông tin lâm sàng của bé (Bước 1):** Chỉnh sửa hoặc bổ sung cân nặng, chiều cao, thân nhiệt, nhóm máu, tiền sử dị ứng và bệnh nền của bé trước khi khám.
5. **Khám bệnh, ghi triệu chứng và chẩn đoán (Bước 2):** Ghi nhận triệu chứng lâm sàng, kết luận chẩn đoán, ghi chú khám bệnh (hỗ trợ ghi âm chuyển giọng nói thành chữ) và lưu nháp từng bước.
6. **Chỉ định dịch vụ xét nghiệm, siêu âm và phân công bác sĩ thực hiện (Bước 2):** Chọn các dịch vụ xét nghiệm hoặc siêu âm cần làm, gán hoặc thu hồi bác sĩ thực hiện và hủy dịch vụ đã chỉ định nếu không còn cần thiết.
7. **Theo dõi và nhập kết quả xét nghiệm, siêu âm (Bước 2):** Theo dõi tiến độ thực hiện và nhập kết quả trả về cho từng dịch vụ.
8. **Chuyển bệnh nhi sang bác sĩ chuyên khoa khác:** Chuyển ca khám sang đồng nghiệp chuyên khoa phù hợp kèm ghi chú lý do chuyển.
9. **Thực hiện khám cận lâm sàng và trả kết quả cho bác sĩ chỉ định:** Xem hàng đợi các ca được phân công làm xét nghiệm hoặc siêu âm, nhập kết luận và gửi trả kết quả ngay về bác sĩ khám chính.
10. **Kê đơn thuốc tự động tính liều theo cân nặng (Bước 3):** Chọn thuốc từ danh mục hoặc áp dụng đơn thuốc mẫu có sẵn, tự động tính liều dùng theo cân nặng của bé, cảnh báo dị ứng thuốc và điều chỉnh số ngày uống hoặc cách dùng.
11. **Kết thúc ca khám, hẹn tái khám và chuyển sang quầy thu ngân (Bước 3):** Ghi lời dặn của bác sĩ, đặt ngày và buổi hẹn tái khám nếu cần, khóa hồ sơ ca khám và tự động tạo hóa đơn 3 khoản chuyển sang quầy thu ngân.

---

## 2. Danh Sách 8 Biểu Mẫu Bác Sĩ Có Thể Điền

Vai trò Bác sĩ có tổng cộng **8 biểu mẫu riêng biệt** (không bị trùng lặp giữa các trang):

1. **Biểu mẫu lọc danh sách ca khám:** Lọc danh sách bệnh nhi theo ngày hoặc trạng thái.
2. **Biểu mẫu cập nhật hồ sơ và chỉ số lâm sàng của bé (Bước 1):** Cập nhật cân nặng, chiều cao, thân nhiệt, nhóm máu, tiền sử dị ứng và bệnh nền.
3. **Biểu mẫu ghi nhận khám bệnh và chẩn đoán (Bước 2):** Nhập triệu chứng lâm sàng, kết luận chẩn đoán, ghi chú khám và chọn dịch vụ xét nghiệm hoặc siêu âm.
4. **Biểu mẫu cập nhật kết quả xét nghiệm và siêu âm (Bước 2):** Nhập kết quả và ghi chú cho từng dịch vụ cận lâm sàng ngay trên trang khám.
5. **Biểu mẫu chuyển bệnh nhi sang bác sĩ khác:** Chọn bác sĩ tiếp nhận mới và nhập lý do chuyển ca.
6. **Biểu mẫu kê đơn thuốc và hoàn tất ca khám (Bước 3):** Chọn danh sách thuốc, liều dùng, số ngày uống, nhập lời dặn của bác sĩ, ngày và buổi hẹn tái khám rồi xác nhận kết thúc ca khám.
7. **Biểu mẫu trả kết quả nhanh tại hàng đợi cận lâm sàng:** Nhập kết quả xét nghiệm hoặc siêu âm và xác nhận hoàn thành ngay trên danh sách chờ.
8. **Biểu mẫu kết thúc khám cận lâm sàng chi tiết:** Nhập chẩn đoán, kết quả và ghi chú chi tiết của bác sĩ cận lâm sàng rồi gửi trả về bác sĩ khám chính.

---

## 3. Quy Định Xử Lý Phía Máy Chủ Theo Từng Nhóm Nghiệp Vụ

### 3.1. Kiểm tra đăng nhập, phân quyền và đồng bộ trực tiếp
- Mọi thao tác của Bác sĩ đều kiểm tra đăng nhập đúng vai trò bác sĩ và kiểm tra quyền hạn chi tiết cho từng bước (xem hàng chờ, xem thông tin bé, khám bệnh, thực hiện cận lâm sàng, kê đơn thuốc).
- Mọi yêu cầu gửi dữ liệu thay đổi trạng thái đều kiểm tra mã bảo vệ phiên làm việc.
- Hệ thống tự động kiểm tra đồng bộ định kỳ để cập nhật ngay khi có ca mới từ lễ tân hoặc khi có kết quả xét nghiệm mới trả về.

### 3.2. Quy trình khám 3 bước và lưu nháp an toàn
- **Bước 1 (Thông tin bệnh nhi):** Khi bác sĩ cập nhật cân nặng, chiều cao, thân nhiệt hoặc tiền sử dị ứng, hệ thống lưu đồng thời vào hồ sơ lượt khám hiện tại và cập nhật chỉ số mới nhất lên hồ sơ cố định của bé.
- **Bước 2 (Khám bệnh và chỉ định dịch vụ):**
  - Cho phép lưu nháp nhiều lần để không bị mất dữ liệu khi chuyển bước hoặc khi chờ kết quả xét nghiệm.
  - Khi chỉ định dịch vụ xét nghiệm hoặc siêu âm, hệ thống chuyển trạng thái ca sang chờ kết quả, lưu danh sách dịch vụ kèm đơn giá tại thời điểm khám và tự động tính định mức vật tư tiêu hao đi kèm (không tính tiền vật tư vào hóa đơn khách).
  - Cho phép phân công bác sĩ chuyên trách làm cận lâm sàng, thu hồi phân công hoặc hủy dịch vụ chưa hoàn tất.
  - Khi chuyển bệnh nhi sang bác sĩ khác, hệ thống cập nhật bác sĩ phụ trách mới, chuyển sang buồng khám tương ứng và gửi thông báo cho bác sĩ tiếp nhận.
- **Bước 3 (Kê đơn thuốc và kết thúc ca khám):**
  - Kiểm tra tồn kho thuốc và đối chiếu tiền sử dị ứng của bé trước khi chốt đơn.
  - Khi bác sĩ bấm kết thúc ca khám, hệ thống khóa bệnh án điện tử, lưu đơn thuốc điện tử cùng chi tiết từng loại thuốc, lưu lịch hẹn tái khám nếu có, tăng số lần khám cho hồ sơ bé, trừ tồn kho vật tư tiêu hao đã dùng và tự động sinh hóa đơn 3 khoản (tiền khám, tiền dịch vụ, tiền thuốc) chuyển sang quầy thu ngân ở trạng thái chờ thanh toán.
  - Đồng thời giải phóng buồng khám về trạng thái sẵn sàng để đón bé tiếp theo.

### 3.3. Quy trình khám cận lâm sàng và trả kết quả
- Bác sĩ được phân công thực hiện dịch vụ cận lâm sàng nhìn thấy ca trong hàng đợi riêng.
- Khi bác sĩ cận lâm sàng nhập kết quả và xác nhận hoàn tất, hệ thống cập nhật kết quả vào từng dòng chỉ định dịch vụ, đổi trạng thái ca khám chính sang đã có kết quả và gửi thông báo về cho bác sĩ chỉ định.

---

## 4. Danh Sách Tệp Tin Và Bảng Dữ Liệu Cần Đồng Bộ

### Các bảng cơ sở dữ liệu liên quan trong `database.sql`
- `ho_so_bac_si`, `buong_kham`, `chuyen_khoa`, `nguoi_dung`: Lưu thông tin bác sĩ, trạng thái trực, giá khám và buồng khám mặc định.
- `ho_so_benh_nhi`, `hang_doi_kham_benh`, `phieu_hen_kham`: Lưu hồ sơ bé, hàng chờ khám trong ngày và liên kết phiếu hẹn.
- `benh_an_dien_tu_emr`: Lưu toàn bộ sinh hiệu, triệu chứng, chẩn đoán, lời dặn, lịch tái khám, dữ liệu nháp và trạng thái ca khám.
- `danh_muc_dich_vu`, `chi_dinh_dich_vu`, `vat_tu_y_te`, `dich_vu_vat_tu`, `chi_tiet_vat_tu_emr`: Lưu chỉ định dịch vụ, kết quả xét nghiệm hoặc siêu âm và vật tư tiêu hao.
- `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `don_thuoc_mau`: Lưu đơn thuốc, tồn kho thuốc và phác đồ đơn thuốc mẫu.
- `hoa_don_vien_phi`, `thong_bao`: Tạo hóa đơn 3 khoản sau khi kết thúc khám và gửi thông báo liên thông giữa các vai trò.

### Các tệp mã nguồn phía máy chủ của vai trò Bác sĩ
1. `app/controllers/DoctorController.php`: Tập trung toàn bộ luồng xử lý của bác sĩ (danh sách ca khám, trạng thái trực, khám 3 bước, chỉ định và trả kết quả cận lâm sàng, chuyển bác sĩ, kê đơn và kết thúc ca).
2. `app/models/ClinicService.php`, `app/models/WorkflowStore.php`: Xử lý dữ liệu bệnh án, phân quyền, đồng bộ thời gian thực và thông báo.
3. `app/models/PatientModel.php`, `app/models/QueueModel.php`, `app/models/DoctorModel.php`, `app/models/RoomModel.php`: Xử lý hồ sơ bé, hàng chờ, bác sĩ và buồng khám.
4. `app/models/InvoiceModel.php`, `app/models/MedicationModel.php`, `app/models/DispensingModel.php`, `app/models/AttendanceModel.php`: Xử lý tạo hóa đơn sau khám, tra cứu thuốc, cấp phát và chấm công.

### Các tệp giao diện hiện có của vai trò Bác sĩ
- `app/views/doctor/dashboard.php`: Trang danh sách ca khám trong ngày và trạng thái làm việc.
- `app/views/doctor/patient_info.php`: Màn hình Bước 1 xem và cập nhật thông tin bệnh nhi.
- `app/views/doctor/examination_record.php`: Màn hình Bước 2 khám bệnh, chẩn đoán, chỉ định dịch vụ, nhập kết quả và chuyển bác sĩ.
- `app/views/doctor/prescription.php`: Màn hình Bước 3 kê đơn thuốc, hẹn tái khám và hoàn tất ca khám.
- `app/views/doctor/cls_queue.php` và `app/views/doctor/cls_exam.php`: Màn hình hàng đợi và trang khám cận lâm sàng dành cho bác sĩ thực hiện dịch vụ.
- `public/js/ai_scribe.js`: Hỗ trợ ghi âm chuyển giọng nói thành chữ trong lúc bác sĩ nhập ghi chú khám và đơn thuốc.

---

## 5. Ghi Nhận Các Yêu Cầu Chỉnh Sửa Riêng Cho Vai Trò Bác Sĩ

Hiện tại tài liệu đang lưu nguyên trạng đầy đủ phần xử lý phía máy chủ của vai trò Bác sĩ theo dự án hiện có. Khi bạn đưa ra danh sách các mục muốn thêm, sửa hoặc lược bỏ cho vai trò Bác sĩ, phần này sẽ được cập nhật ngay để làm chuẩn duy nhất khi đồng bộ với giao diện mới.
