# Tài Liệu Đặc Tả Và Xử Lý Phía Máy Chủ Cho Vai Trò Quản Trị Viên

Tài liệu này tổng hợp đầy đủ các chức năng, biểu mẫu và quy định xử lý dữ liệu phía máy chủ của vai trò Quản trị viên trong hệ thống phòng khám nhi khoa KidCare. Khi thành viên làm giao diện hoàn thiện xong hoặc khi có yêu cầu chỉnh sửa nghiệp vụ, sẽ dựa trực tiếp vào tài liệu này để đồng bộ mã nguồn phía máy chủ.

---

## 1. Danh Sách 13 Nhóm Chức Năng Hiện Có Của Quản Trị Viên

1. **Xem trang tổng quan và báo cáo thống kê:** Theo dõi doanh thu, số lượt khám, số hóa đơn chờ thu và đã thu, cảnh báo thuốc hoặc vật tư sắp hết và lọc báo cáo theo khoảng ngày.
2. **Quản lý lịch khám toàn phòng khám:** Xem và lọc danh sách lịch hẹn, lịch khám trong ngày theo trạng thái hoặc bác sĩ.
3. **Quản lý hóa đơn viện phí:** Xem toàn bộ danh sách hóa đơn, tổng tiền đã thu, đang chờ thu và chi tiết từng khoản của mỗi hóa đơn.
4. **Quản lý nhân viên và xếp lịch ca trực tuần:** Xem danh sách nhân sự, thêm nhân viên mới, cập nhật thông tin, khóa hoặc mở khóa tài khoản nhân viên, và phân công bác sĩ trực ca sáng cùng ca chiều cho từng buồng khám theo các ngày trong tuần.
5. **Quản lý khách hàng (phụ huynh và bệnh nhi):** Xem danh sách tài khoản phụ huynh và hồ sơ bệnh nhi; thêm, sửa, khóa hoặc mở khóa, đổi mật khẩu tài khoản phụ huynh; thêm, sửa hoặc xóa hồ sơ bệnh nhi.
6. **Quản lý kho thuốc và lô hạn dùng:** Theo dõi tồn kho, cảnh báo thuốc sắp hết hoặc gần hết hạn; thêm thuốc mới vào danh mục, nhập lô thuốc mới, chỉnh sửa lô thuốc, xuất hủy lô hết hạn hoặc hỏng và xem lịch sử xuất hủy.
7. **Quản lý dịch vụ kỹ thuật và đơn thuốc mẫu:** Thêm, sửa, bật hoặc tắt và xóa dịch vụ kỹ thuật kèm đơn giá; tạo mới và xóa các phác đồ đơn thuốc mẫu dùng cho bác sĩ.
8. **Quản lý kho vật tư y tế tiêu hao:** Xem tồn kho, thêm mới, chỉnh sửa, bật hoặc tắt và xóa vật tư y tế tiêu hao.
9. **Quản lý phản hồi, khiếu nại và phê duyệt hủy hoặc hoàn tiền:** Phản hồi đánh giá sao, cập nhật kết quả xử lý khiếu nại, phê duyệt hoặc từ chối yêu cầu hủy hóa đơn và yêu cầu hoàn tiền thuốc gửi từ quầy thu ngân.
10. **Phân quyền chi tiết cho nhân sự:** Cấp hoặc thu hồi từng nhóm quyền hạn chi tiết cho từng nhân sự và theo dõi nhật ký thay đổi phân quyền.
11. **Cấu hình phòng khám và 3 ca khám:** Thiết lập tên phòng khám, số tổng đài, địa chỉ, khung giờ 3 ca khám (ca sáng, ca chiều, ca tối), giá khám mặc định, thông tin tài khoản nhận chuyển khoản ngân hàng và khôi phục cài đặt mặc định.
12. **Quản lý hồ sơ cá nhân quản trị viên:** Cập nhật thông tin cá nhân và đổi mật khẩu tài khoản quản trị viên.
13. **Đóng vai kiểm tra giao diện nhân sự khác:** Chuyển tạm sang tài khoản của một nhân sự cụ thể để kiểm tra thực tế quyền hạn và bấm quay về quản trị viên bất cứ lúc nào.

---

## 2. Danh Sách 26 Biểu Mẫu Quản Trị Viên Có Thể Điền

Dưới đây là 26 biểu mẫu có ô nhập liệu hoặc lựa chọn trên giao diện quản trị (chưa tính các nút bấm xác nhận một chạm như xóa nhanh, bật tắt trạng thái hay khôi phục mặc định):

1. Biểu mẫu lọc báo cáo thống kê theo ngày trên trang tổng quan.
2. Biểu mẫu thêm nhân viên mới.
3. Biểu mẫu chỉnh sửa thông tin nhân viên.
4. Biểu mẫu xếp lịch ca trực tuần (ca sáng và ca chiều) cho từng buồng khám.
5. Biểu mẫu thêm tài khoản phụ huynh mới.
6. Biểu mẫu chỉnh sửa thông tin tài khoản phụ huynh.
7. Biểu mẫu cấp lại mật khẩu mới cho tài khoản phụ huynh.
8. Biểu mẫu thêm hồ sơ bệnh nhi mới.
9. Biểu mẫu chỉnh sửa hồ sơ bệnh nhi.
10. Biểu mẫu thêm thuốc mới vào danh mục dược.
11. Biểu mẫu nhập lô thuốc mới vào kho.
12. Biểu mẫu chỉnh sửa thông tin lô thuốc.
13. Biểu mẫu xuất hủy lô thuốc hết hạn hoặc hỏng.
14. Biểu mẫu thêm dịch vụ kỹ thuật mới.
15. Biểu mẫu chỉnh sửa dịch vụ kỹ thuật.
16. Biểu mẫu thêm phác đồ đơn thuốc mẫu.
17. Biểu mẫu thêm vật tư y tế mới.
18. Biểu mẫu chỉnh sửa vật tư y tế.
19. Biểu mẫu trả lời và duyệt đánh giá của khách hàng.
20. Biểu mẫu cập nhật trạng thái và nội dung xử lý khiếu nại.
21. Biểu mẫu phê duyệt hoặc từ chối yêu cầu hủy hóa đơn.
22. Biểu mẫu phê duyệt hoặc từ chối yêu cầu hoàn tiền thuốc.
23. Biểu mẫu chọn và lưu danh sách phân quyền chi tiết cho nhân sự.
24. Biểu mẫu cấu hình thông số phòng khám, 3 ca khám và tài khoản ngân hàng.
25. Biểu mẫu cập nhật thông tin cá nhân của quản trị viên.
26. Biểu mẫu đổi mật khẩu của quản trị viên.

---

## 3. Quy Định Xử Lý Phía Máy Chủ Theo Từng Nhóm Nghiệp Vụ

### 3.1. Bảo mật và kiểm soát truy cập
- Mọi trang quản trị đều kiểm tra đăng nhập đúng tài khoản có quyền quản trị hoặc quyền con tương ứng; nếu không đủ quyền sẽ chuyển về trang báo không có quyền truy cập.
- Mọi thao tác lưu, sửa, xóa hoặc phê duyệt đều kiểm tra mã bảo vệ phiên làm việc để tránh gửi yêu cầu giả mạo.
- Khi quản trị viên đóng vai kiểm tra tài khoản nhân sự khác, hệ thống lưu lại mã tài khoản quản trị gốc trong phiên để có thể quay lại ngay mà không cần đăng nhập lại.

### 3.2. Quản lý nhân sự, khách hàng và phân quyền
- Khi thêm nhân sự mới hoặc phụ huynh mới, kiểm tra trùng số điện thoại và tên đăng nhập, mã hóa mật khẩu an toàn trước khi lưu vào bảng `nguoi_dung`.
- Khi khóa tài khoản nhân sự hoặc phụ huynh, lưu kèm lý do khóa để hiển thị rõ khi người đó đăng nhập.
- Khi thay đổi phân quyền của bất kỳ nhân sự nào, hệ thống tự động ghi lại một dòng lịch sử vào bảng `nhat_ky_phan_quyen` gồm người thực hiện, đối tượng được sửa và thời điểm thay đổi.

### 3.3. Quản lý kho thuốc, dịch vụ kỹ thuật và vật tư y tế
- Kho thuốc quản lý theo từng số lô và hạn sử dụng; khi xuất hủy lô thuốc sẽ trừ tồn kho lô đó và lưu nhật ký vào bảng `nhat_ky_xuat_huy_kho` kèm lý do và người thực hiện.
- Dịch vụ kỹ thuật và vật tư y tế cho phép bật hoặc tắt áp dụng thay vì xóa cứng nếu đã từng được sử dụng trong bệnh án cũ để không làm mất lịch sử khám.

### 3.4. Phê duyệt hủy hóa đơn, hoàn tiền thuốc và cấu hình phòng khám
- Khi quản trị viên duyệt yêu cầu hủy hóa đơn hoặc hoàn tiền thuốc, hệ thống cập nhật trạng thái hóa đơn, ghi nhận số tiền hoàn trả (chỉ hoàn tiền thuốc) và lưu ghi chú quản trị.
- Khi thay đổi cấu hình 3 ca khám (giờ bắt đầu, giờ kết thúc, độ dài mỗi khung giờ) hoặc thông tin chuyển khoản ngân hàng, thay đổi sẽ áp dụng ngay lập tức cho cả trang đặt lịch khách hàng, quầy lễ tân và màn hình thu ngân.

### 3.5. Lưu ý đồng bộ với chỉnh sửa ở vai trò Khách hàng
- Theo quy định mới của vai trò Khách hàng, chức năng gửi đánh giá và khiếu nại đã bị xóa ở phía khách hàng. Khi đồng bộ giao diện mới, cần quyết định xem trang Quản trị viên chỉ giữ lại phần phê duyệt hủy hóa đơn và hoàn tiền thuốc (bỏ phần duyệt đánh giá và khiếu nại) hay giữ nguyên để xem dữ liệu cũ.

---

## 4. Danh Sách Tệp Tin Và Bảng Dữ Liệu Cần Đồng Bộ

### Các bảng cơ sở dữ liệu liên quan trong `database.sql`
- `vai_tro`, `nguoi_dung`, `nhat_ky_phan_quyen`: Lưu tài khoản, vai trò, quyền hạn chi tiết và lịch sử phân quyền.
- `ho_so_bac_si`, `chuyen_khoa`, `buong_kham`, `ca_truc_tuan_mau`: Lưu hồ sơ bác sĩ, chuyên khoa, buồng khám và lịch trực tuần.
- `ho_so_benh_nhi`, `phieu_hen_kham`, `benh_an_dien_tu_emr`, `hoa_don_vien_phi`: Phục vụ theo dõi khách hàng, lịch khám, hóa đơn và báo cáo doanh thu.
- `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`, `nhat_ky_xuat_huy_kho`, `don_thuoc_mau`: Quản lý kho dược, lô hạn dùng, xuất hủy và phác đồ mẫu.
- `danh_muc_dich_vu`, `vat_tu_y_te`, `dich_vu_vat_tu`: Quản lý bảng giá dịch vụ và kho vật tư y tế.
- `danh_gia_va_phan_hoi`, `cau_hinh_he_thong`, `cau_hinh_ca_kham`, `thong_bao`: Lưu phản hồi, cấu hình phòng khám, cấu hình 3 ca khám và thông báo.

### Các tệp mã nguồn phía máy chủ của vai trò Quản trị viên
1. `app/controllers/AdminController.php`: Tập trung toàn bộ luồng xử lý của quản trị viên (tổng quan, lịch khám, hóa đơn, nhân sự, khách hàng, thuốc, dịch vụ, vật tư, phản hồi và duyệt hủy, phân quyền, cấu hình, hồ sơ cá nhân, đóng vai kiểm tra).
2. `app/models/ClinicService.php`, `app/models/WorkflowStore.php`: Xử lý phân quyền, thống kê, cấu hình hệ thống, quản lý dịch vụ, vật tư và nhân sự.
3. `app/models/MedicationModel.php`, `app/models/InvoiceModel.php`, `app/models/PatientModel.php`, `app/models/AppointmentModel.php`, `app/models/FeedbackModel.php`, `app/models/ProfileModel.php`: Xử lý dữ liệu từng phân hệ tương ứng.

### Các tệp giao diện hiện có của vai trò Quản trị viên
- `app/views/admin/dashboard.php`: Trang tổng quan và báo cáo.
- `app/views/admin/schedules.php`: Trang quản lý lịch khám.
- `app/views/admin/staff.php`: Trang quản lý nhân sự và xếp ca trực tuần.
- `app/views/admin/customers.php`: Trang quản lý tài khoản phụ huynh và hồ sơ bệnh nhi.
- `app/views/admin/pharmacy.php`: Trang quản lý thuốc và kho lô hạn dùng.
- `app/views/admin/services.php` và `app/views/admin/supplies.php`: Trang quản lý dịch vụ kỹ thuật, đơn thuốc mẫu và kho vật tư y tế.
- `app/views/admin/feedback.php`: Trang phản hồi, khiếu nại và phê duyệt hủy hoặc hoàn tiền hóa đơn.
- `app/views/admin/rbac.php`: Trang phân quyền chi tiết nhân sự.
- `app/views/admin/settings.php`: Trang cấu hình phòng khám và 3 ca khám.
- `app/views/admin/profile.php`: Trang hồ sơ cá nhân quản trị viên.
- `app/views/admin/forbidden.php` và `app/views/admin/_flash.php`: Trang báo không có quyền và khung hiển thị thông báo.

---

## 5. Ghi Nhận Các Yêu Cầu Chỉnh Sửa Riêng Cho Vai Trò Quản Trị Viên

Hiện tại tài liệu đang lưu nguyên trạng đầy đủ phần xử lý phía máy chủ của vai trò Quản trị viên theo dự án hiện có. Khi bạn đưa ra danh sách các mục muốn thêm, sửa hoặc lược bỏ cho vai trò Quản trị viên, phần này sẽ được cập nhật ngay để làm chuẩn duy nhất khi đồng bộ với giao diện mới.
