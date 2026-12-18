# Tài Liệu Đặc Tả Và Xử Lý Phía Máy Chủ Cho Vai Trò Nhân Viên

Tài liệu này tổng hợp đầy đủ các chức năng, biểu mẫu và quy định xử lý dữ liệu phía máy chủ của vai trò Nhân viên (gồm lễ tân, thu ngân và hỗ trợ dược sĩ) trong hệ thống phòng khám nhi khoa KidCare. Khi thành viên làm giao diện hoàn thiện xong hoặc khi có thêm yêu cầu chỉnh sửa nghiệp vụ, sẽ dựa trực tiếp vào tài liệu này để đồng bộ mã nguồn phía máy chủ.

---

## 1. Danh Sách 14 Nhóm Chức Năng Hiện Có Của Nhân Viên

1. **Xem trang tổng quan vận hành trong ngày:** Theo dõi số ca chờ khám, đang khám, đã khám xong, số hóa đơn chờ thu, cảnh báo thuốc sắp hết, trạng thái từng buồng khám và các hóa đơn cần thu gấp.
2. **Tra cứu nhanh hồ sơ bệnh nhi và lịch hẹn:** Tìm theo tên bé không dấu hoặc số điện thoại để xem thông tin hồ sơ, lịch sử khám và tiếp nhận vào hàng chờ.
3. **Tạo và cập nhật hồ sơ bệnh nhi cùng phụ huynh:** Lập hồ sơ mới cho khách đến trực tiếp, bổ sung thông tin còn thiếu cho khách đặt lịch trực tuyến và có thể cấp kèm tài khoản đăng nhập cho phụ huynh.
4. **Tiếp nhận khách đến khám và đo chỉ số đầu vào:** Xác nhận khách đã đến phòng khám, xử lý trường hợp đi nhầm ngày hoặc đến muộn, đo cân nặng, chiều cao, thân nhiệt cùng các chỉ số mở rộng, sau đó chọn bác sĩ phụ trách để đưa bé vào hàng chờ khám.
5. **Điều phối hàng chờ khám trong ngày:** Xem danh sách khám theo từng trạng thái (chưa đến, chờ khám, đang khám, chờ thanh toán, đã thanh toán, hủy lượt, vắng mặt), gọi vào phòng khám, chuyển buồng khám, đổi bác sĩ phụ trách, đánh dấu vắng mặt hoặc hủy lượt khám.
6. **Tạo lịch hẹn khám mới tại quầy:** Đặt lịch hẹn trước giúp phụ huynh với một hoặc nhiều bác sĩ theo ngày và khung giờ còn trống.
7. **Quản lý toàn bộ lịch hẹn trước:** Xem, lọc, chỉnh sửa thông tin, đổi ngày giờ, gán hoặc đổi bác sĩ, hủy từng lịch hoặc hủy hàng loạt, khôi phục lịch đã hủy và tiếp nhận lịch hẹn vào hàng chờ.
8. **Phân công buồng khám và trạng thái bác sĩ:** Chọn bác sĩ phụ trách từng buồng khám và cập nhật trạng thái làm việc của bác sĩ (sẵn sàng, đang khám, nghỉ ca).
9. **Quản lý và thu tiền hóa đơn viện phí:** Xem danh sách hóa đơn chờ thu và đã thu, xem chi tiết các khoản phí, chọn danh sách thuốc phụ huynh mua tại quầy theo đơn bác sĩ kê, và xác nhận thu tiền bằng tiền mặt hoặc chuyển khoản ngân hàng.
10. **Tạo hóa đơn lẻ tại quầy:** Lập hóa đơn mới trực tiếp cho bệnh nhi khi phát sinh thu lẻ.
11. **Gửi yêu cầu hoàn tiền thuốc:** Gửi yêu cầu hoàn lại tiền thuốc cho hóa đơn đã thanh toán để quản trị viên phê duyệt.
12. **Quản lý danh mục dịch vụ kỹ thuật và kho vật tư y tế:** Xem danh sách dịch vụ kỹ thuật kèm đơn giá, xem tồn kho vật tư y tế tiêu hao, tìm kiếm nhanh và nhập bổ sung số lượng vật tư sắp hết.
13. **Cấp phát thuốc tại quầy dược và quản lý tồn kho thuốc (khi được cấp quyền):** Xem danh sách đơn thuốc đã thanh toán chờ phát, xác nhận cấp phát thuốc ưu tiên lô có hạn dùng gần nhất, nhập thêm số lượng thuốc nhanh và gửi cảnh báo thiếu thuốc.
14. **Chấm công và xem tiến độ lượt khám:** Ghi nhận chấm công ca làm việc của nhân viên và theo dõi chi tiết tiến độ của từng lượt khám.

---

## 2. Danh Sách 14 Loại Biểu Mẫu Nhân Viên Có Thể Điền

Tính theo từng loại biểu mẫu riêng biệt, vai trò Nhân viên có **14 loại biểu mẫu** (nếu tính cả các biểu mẫu được đặt lặp lại ở hai trang khác nhau thì tổng cộng là **16 biểu mẫu** trên giao diện):

1. **Biểu mẫu tra cứu nhanh hồ sơ bệnh nhi và lịch hẹn:** Nhập tên bé hoặc số điện thoại để tìm hồ sơ.
2. **Biểu mẫu tạo mới hoặc cập nhật hồ sơ bệnh nhi và phụ huynh:** Nhập thông tin bé (họ tên, ngày sinh, giới tính, giấy khai sinh, lưu ý dị ứng hoặc bệnh nền) và thông tin phụ huynh (họ tên, số điện thoại, quan hệ với bé, số căn cước, thư điện tử, địa chỉ, tùy chọn cấp tài khoản phụ huynh). Biểu mẫu này đang xuất hiện ở 2 nơi là khung tạo hồ sơ trực tiếp và hộp thoại tiếp nhận.
3. **Biểu mẫu đo chỉ số đầu vào và xếp hàng chờ khám:** Nhập cân nặng, chiều cao, thân nhiệt, các chỉ số mở rộng, ghi chú triệu chứng và chọn ít nhất một bác sĩ phụ trách.
4. **Biểu mẫu tiếp nhận nhanh vào hàng chờ:** Chọn hồ sơ hoặc nhập nhanh thông tin để đưa bé vào danh sách chờ khám.
5. **Biểu mẫu đổi bác sĩ cho lượt khám trong hàng chờ:** Chọn bác sĩ mới và ghi chú chuyển ca khi cần điều phối lại. Biểu mẫu này đang xuất hiện ở 2 trang là trang tiếp nhận và trang hàng chờ.
6. **Biểu mẫu hủy lượt khám trong ngày:** Nhập lý do hủy lượt khám của bé.
7. **Biểu mẫu tạo lịch hẹn khám mới tại quầy:** Nhập thông tin phụ huynh, thông tin bé, chọn ngày khám, khung giờ, hình thức khám, bác sĩ và ghi chú.
8. **Biểu mẫu chỉnh sửa và đổi ngày giờ lịch hẹn:** Cập nhật ngày khám, khung giờ, bác sĩ và ghi chú cho lịch hẹn có sẵn.
9. **Biểu mẫu khôi phục lịch hẹn đã hủy:** Chọn ngày giờ phù hợp để mở lại lịch hẹn trước đó đã bị hủy.
10. **Biểu mẫu hủy lịch hẹn:** Nhập lý do hủy lịch hẹn của khách.
11. **Biểu mẫu đổi bác sĩ cho lịch hẹn:** Chuyển lịch hẹn sang một bác sĩ khác còn trống lịch.
12. **Biểu mẫu tạo hóa đơn lẻ mới:** Nhập họ tên bé, số điện thoại phụ huynh và tiền khám.
13. **Biểu mẫu gửi yêu cầu hoàn tiền thuốc:** Nhập số tiền thuốc đề nghị hoàn, hình thức hoàn trả (tiền mặt hoặc chuyển khoản) và lý do hoàn tiền.
14. **Biểu mẫu nhập bổ sung vật tư y tế:** Nhập số lượng cần cộng thêm vào kho vật tư.

Ngoài 14 loại biểu mẫu trên, giao diện còn có một số thao tác chọn nhanh như hộp thoại chọn thuốc mua theo đơn ở quầy thu ngân, ô chọn đổi bác sĩ trực buồng khám và ô tìm kiếm nhanh dịch vụ hoặc vật tư.

---

## 3. Quy Định Xử Lý Phía Máy Chủ Theo Từng Nhóm Nghiệp Vụ

### 3.1. Kiểm tra đăng nhập và phân quyền
- Mọi thao tác của Nhân viên đều phải kiểm tra đã đăng nhập đúng vai trò nhân sự phòng khám và có quyền tương ứng với từng nút bấm.
- Mọi yêu cầu gửi dữ liệu thay đổi trạng thái đều phải kiểm tra mã bảo vệ phiên làm việc để tránh gửi yêu cầu giả mạo.

### 3.2. Tiếp nhận, hồ sơ bệnh nhi và đo chỉ số đầu vào
- Khi tra cứu hồ sơ, tự động chuẩn hóa tên bé sang chữ không dấu và chuẩn hóa số điện thoại về dạng 10 chữ số để tìm chính xác.
- Khi lưu hồ sơ cố định của bé, kiểm tra tránh tạo trùng hồ sơ cùng tên bé và ngày sinh dưới cùng một số điện thoại; không cho lưu cân nặng hay chiều cao vào thông tin cố định mà chỉ đo theo từng lượt khám.
- Khi hoàn tất đo chỉ số đầu vào và chọn bác sĩ, hệ thống tự cấp số thứ tự khám trong ngày, tạo lượt trong hàng chờ và khởi tạo hồ sơ lượt khám cho bác sĩ.
- Nếu khách đặt lịch trước đi nhầm ngày hoặc đến muộn, hỗ trợ chuyển ngày hẹn hoặc tiếp nhận trực tiếp sang lượt khám trong ngày.

### 3.3. Quản lý lịch hẹn và điều phối hàng chờ
- Khi tạo, sửa hoặc đổi giờ lịch hẹn, tự động kiểm tra lịch làm việc 3 ca (ca sáng, ca chiều, ca tối) và kiểm tra bác sĩ có đang nghỉ ca hay bị kín khung giờ hay không.
- Cho phép hủy một lịch hẹn, hủy hàng loạt hoặc khôi phục lịch hẹn đã hủy kèm lưu lại lý do rõ ràng.
- Trong hàng chờ trong ngày, hỗ trợ chuyển trạng thái tuần tự từ chưa đến sang chờ khám, đang khám, hoàn tất hoặc hủy lượt; cho phép đổi bác sĩ hoặc đổi buồng khám khi buồng quá tải.

### 3.4. Quầy thu ngân và quản lý hóa đơn
- Hóa đơn chỉ tính đúng 3 khoản là tiền khám bác sĩ, tiền dịch vụ kỹ thuật và tiền thuốc mua tại quầy; vật tư tiêu hao đi kèm dịch vụ không tính thêm tiền lên hóa đơn.
- Trước khi thu tiền, thu ngân có thể chọn những loại thuốc phụ huynh đồng ý mua tại quầy để hệ thống tự tính lại tổng tiền thuốc và tổng tiền hóa đơn.
- Khi thu ngân xác nhận đã thu tiền (tiền mặt hoặc chuyển khoản ngân hàng), hệ thống cập nhật trạng thái hóa đơn thành đã thanh toán, đồng bộ trạng thái đơn thuốc sang chờ cấp phát tại quầy dược và gửi thông báo cho phụ huynh.
- Khi có yêu cầu hủy hóa đơn chờ thu hoặc hoàn tiền thuốc cho hóa đơn đã thanh toán, hệ thống chuyển trạng thái sang chờ quản trị viên phê duyệt chứ không tự xóa hay tự hoàn tiền trực tiếp.

### 3.5. Dịch vụ kỹ thuật, vật tư y tế và quầy dược
- Với kho vật tư y tế, cho phép nhân viên xem danh sách tồn kho, lọc vật tư sắp hết (tồn từ 25 đơn vị trở xuống) và cộng thêm số lượng khi nhập hàng mới.
- Với quầy dược (khi nhân viên có quyền cấp phát thuốc), chỉ hiển thị các đơn thuốc đã thanh toán; khi xác nhận cấp phát sẽ tự trừ tồn kho theo đúng lô thuốc có hạn sử dụng gần nhất.

---

## 4. Danh Sách Tệp Tin Và Bảng Dữ Liệu Cần Đồng Bộ

### Các bảng cơ sở dữ liệu liên quan trong `database.sql`
- `nguoi_dung`, `ho_so_bac_si`, `buong_kham`, `ca_truc_tuan_mau`: Quản lý tài khoản nhân sự, trạng thái bác sĩ và phân công buồng khám.
- `ho_so_benh_nhi`, `phieu_hen_kham`, `hang_doi_kham_benh`: Quản lý hồ sơ bé, lịch hẹn trước và hàng chờ tiếp nhận trong ngày.
- `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `danh_muc_dich_vu`: Lưu chỉ số đo đầu vào, lượt khám và danh mục dịch vụ kỹ thuật.
- `hoa_don_vien_phi`, `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`, `kho_duoc_so_lo_han_dung`: Quản lý thu tiền hóa đơn 3 khoản, cấp phát thuốc theo lô và tồn kho dược.
- `vat_tu_y_te`, `dich_vu_vat_tu`, `chi_tiet_vat_tu_emr`: Quản lý kho vật tư y tế tiêu hao.
- `thong_bao`, `cau_hinh_ca_kham`, `cau_hinh_he_thong`: Lưu thông báo, cấu hình 3 ca khám và thông số phòng khám.

### Các tệp mã nguồn phía máy chủ của vai trò Nhân viên
1. `app/controllers/StaffController.php`: Tập trung toàn bộ luồng xử lý của nhân viên (tổng quan, tiếp nhận, hàng chờ, lịch hẹn, phân công buồng, thu ngân, dịch vụ và vật tư, quầy dược).
2. `app/models/PatientModel.php`, `app/models/AppointmentModel.php`, `app/models/QueueModel.php`: Xử lý dữ liệu hồ sơ bệnh nhi, lịch hẹn và hàng chờ khám.
3. `app/models/InvoiceModel.php`, `app/models/DispensingModel.php`, `app/models/MedicationModel.php`: Xử lý dữ liệu hóa đơn viện phí, cấp phát thuốc và kho dược.
4. `app/models/RoomModel.php`, `app/models/DoctorModel.php`, `app/models/AttendanceModel.php`: Xử lý dữ liệu buồng khám, bác sĩ và chấm công.
5. `app/models/WorkflowStore.php`, `app/models/ClinicService.php`, `app/helpers/BoKiemTraDuLieu.php`: Xử lý kiểm tra dữ liệu đầu vào, lịch 3 ca khám, đồng bộ trạng thái và phân quyền.

### Các tệp giao diện hiện có của vai trò Nhân viên
- `app/views/staff/dashboard.php`: Trang tổng quan vận hành.
- `app/views/staff/reception.php`, `app/views/staff/new_visit.php`, `app/views/staff/queue.php`, `app/views/staff/_create_visit_panel.php`, `app/views/staff/_intake_modals.php`, `app/views/staff/_consultation_tabs.php`: Nhóm giao diện tiếp nhận, tạo hồ sơ, đo chỉ số và hàng chờ khám.
- `app/views/staff/appointments.php`: Trang quản lý lịch hẹn trước.
- `app/views/staff/scheduling.php`: Trang phân công buồng khám và trạng thái bác sĩ.
- `app/views/staff/billing.php`: Trang quầy thu ngân và quản lý hóa đơn.
- `app/views/staff/services_supplies.php`: Trang dịch vụ kỹ thuật và kho vật tư y tế.
- `app/views/staff/dispensing.php`: Trang cấp phát thuốc tại quầy dược.

---

## 5. Ghi Nhận Các Yêu Cầu Chỉnh Sửa Riêng Cho Vai Trò Nhân Viên

Các quyết định thiết kế đã chốt cho bộ Backend mới tại `Phan_cong_nhom/Backend_Nhan_Vien/` (`Ban_do_Backend_Nhan_vien.md`, `models/NhanVienModel.php`, `controllers/StaffController.php`):

1. **Lược bỏ 2 nghiệp vụ tại Quầy thu ngân:**
   - **Bỏ Chức năng 10 & Biểu mẫu 12 (Tạo hóa đơn lẻ tại quầy):** Mọi hóa đơn phải phát sinh trực tiếp từ lượt khám bệnh nhi, không cho lập hóa đơn tự do bên ngoài.
   - **Bỏ Hủy hóa đơn ở Chức năng 11:** Chỉ giữ lại **Gửi yêu cầu hoàn tiền thuốc** cho hóa đơn **đã thanh toán** để Quản trị viên phê duyệt.
2. **Xử lý trực tiếp Chức năng 13 (Quầy dược & Cấp phát thuốc FEFO):** Không chuyển hướng sang trang Admin; nhân viên có quyền Quầy dược thực hiện trực tiếp xem đơn đã thanh toán, xác nhận cấp phát trừ tồn kho theo lô hạn dùng gần nhất (FEFO), nhập nhanh số lượng thuốc và gửi cảnh báo thiếu thuốc ngay tại vai trò Nhân viên.
3. **Tinh gọn kiến trúc & chuẩn sinh viên dễ bảo vệ:**
   - Gom toàn bộ xử lý phía máy chủ Nhân viên vào đúng **2 file** (`NhanVienModel.php` + `StaffController.php`) đặt an toàn trong `Phan_cong_nhom/Backend_Nhan_Vien/`, chưa ghi đè `app/` cho đến khi đồng bộ Frontend.
   - Viết bằng **PHP thuần dễ hiểu** (`if / else`, `foreach`, `switch`; bỏ toàn bộ cú pháp phức tạp như arrow function, `array_filter` lồng nhau, `match`), mỗi chức năng/biểu mẫu là **1 hàm ngắn riêng biệt** chia rõ 3 bước (Lấy dữ liệu → Kiểm tra → Xử lý & trả kết quả) và đặt dòng kiểm tra quyền ngay đầu từng hàm Controller.
   - Chuẩn hóa **100% tên hàm, biến, `action=` URL, tên ô `$_POST`/`$_GET` và biến View sang tiếng Việt không dấu** (`snake_case`).
   - Lược bỏ các luồng phụ rườm rà không phục vụ bảo vệ (polling `sync_tick`, điều phối hàng loạt phức tạp khi BS nghỉ, gộp ca nhiều tầng), tập trung tròn trịa vào các chức năng & 13 biểu mẫu chính.
