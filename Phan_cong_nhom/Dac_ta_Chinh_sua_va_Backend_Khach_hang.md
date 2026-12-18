# Tài Liệu Chỉnh Sửa Và Xử Lý Phía Máy Chủ Cho Vai Trò Khách Hàng

Tài liệu này ghi lại toàn bộ 8 nội dung cần chỉnh sửa và cách xử lý dữ liệu phía máy chủ cho vai trò khách hàng của hệ thống phòng khám nhi khoa KidCare. Khi thành viên làm giao diện hoàn thiện xong, sẽ dựa trực tiếp vào tài liệu này để viết lại và đồng bộ mã nguồn xử lý phía máy chủ.

---

## 1. Tóm Tắt 8 Nội Dung Cần Chỉnh Sửa

1. **Đăng ký tài khoản mới gọn nhẹ:** Chỉ yêu cầu nhập 4 ô bắt buộc gồm Họ tên phụ huynh, Số điện thoại, Mật khẩu và Nhập lại mật khẩu. Bỏ hoàn toàn phần nhập sẵn thông tin của bé lúc đăng ký.
2. **Đăng nhập bằng số điện thoại:** Khách hàng chỉ đăng nhập bằng Số điện thoại và Mật khẩu, không dùng tên đăng nhập hay thư điện tử. Nếu nhập sai mật khẩu 5 lần liên tiếp sẽ bị tạm khóa trong 5 phút.
3. **Quên mật khẩu bằng cách đối chiếu thông tin cá nhân:** Không gửi mã qua tin nhắn điện thoại. Khách hàng nhập đủ 4 thông tin đã lưu trong hồ sơ gồm Số điện thoại, Họ tên, Ngày sinh và Số căn cước 12 số để đặt lại mật khẩu mới ngay trên trang web. Nếu nhập sai 5 lần liên tiếp sẽ bị tạm khóa 5 phút. Trường hợp tài khoản mới tạo chưa từng cập nhật Ngày sinh hoặc Số căn cước thì hệ thống hiển thị hướng dẫn liên hệ quầy Lễ tân để xác minh trực tiếp.
4. **Hồ sơ bệnh nhi chỉ được xem:** Khách hàng không được thêm, sửa hay xóa hồ sơ của bé. Khi đặt lịch khám, phụ huynh có thể chọn nhanh bé đã từng khám xong hoặc nhập thông tin bé mới ngay trên biểu mẫu đặt lịch. Chỉ sau khi bé đến phòng khám và khám xong, hồ sơ bé mới chính thức hiện trong mục Hồ sơ bệnh nhi để phụ huynh xem.
5. **Gộp Lịch sử khám và Hóa đơn thành một mục duy nhất:** Hiển thị đầy đủ trong cùng một màn hình gồm chỉ số sức khỏe lúc khám, triệu chứng, kết luận chẩn đoán, kết quả xét nghiệm hoặc siêu âm, đơn thuốc đã kê, lịch hẹn tái khám nếu có và chi tiết hóa đơn 3 khoản gồm tiền khám, tiền dịch vụ và tiền thuốc. Với lượt khám đang chờ thanh toán, hiển thị sẵn mã chuyển khoản ngân hàng để phụ huynh quét trả tiền, nhưng phụ huynh không tự bấm xác nhận đã thanh toán mà do nhân viên thu ngân hoặc ngân hàng xác nhận.
6. **Bỏ đặt lịch tự động qua Trợ lý ảo:** Xóa hoàn toàn quy trình đặt lịch 6 bước trong khung trò chuyện. Chỉ giữ lại khung nhắn tin hỏi đáp triệu chứng và thông tin giờ làm việc thông thường.
7. **Sửa mục Liên hệ chỉ hiển thị số tổng đài:** Bỏ hoàn toàn biểu mẫu gửi lời nhắn liên hệ. Trang liên hệ chỉ hiển thị số điện thoại tổng đài, giờ làm việc và địa chỉ phòng khám để khách gọi trực tiếp.
8. **Xóa hoàn toàn Đánh giá, Khiếu nại và Biểu mẫu liên hệ:** Gỡ bỏ toàn bộ trang và chức năng gửi đánh giá sao, gửi khiếu nại bảo mật và gửi lời nhắn liên hệ khỏi vai trò khách hàng.

---

## 2. Danh Sách Chức Năng Và Biểu Mẫu Sau Khi Tinh Gọn

### Các chức năng còn lại của khách hàng (13 chức năng)
1. Xem thông tin phòng khám gồm trang chủ, giới thiệu, dịch vụ, bảng giá và đội ngũ bác sĩ.
2. Xem thông tin liên hệ và số tổng đài phòng khám.
3. Đặt lịch khám nhanh tại trang chủ cho khách chưa có tài khoản.
4. Đăng ký tài khoản phụ huynh mới với 4 ô cơ bản.
5. Đăng nhập bằng số điện thoại và đăng xuất tài khoản.
6. Đặt lại mật khẩu khi quên bằng cách đối chiếu 4 thông tin cá nhân.
7. Nhắn tin hỏi đáp thông thường với Trợ lý ảo.
8. Đặt lịch khám cho bé sau khi đăng nhập (chọn bé đã khám xong hoặc nhập thông tin bé mới ngay lúc đặt lịch) và xem lịch tái khám do bác sĩ hẹn.
9. Quản lý lịch hẹn khám gồm xem danh sách, lọc lịch hẹn, đổi ngày giờ, bổ sung ghi chú và hủy lịch trước giờ khám ít nhất 60 phút.
10. Xem Hồ sơ bệnh nhi của các bé đã từng khám xong (chỉ xem, không chỉnh sửa).
11. Xem màn hình gộp Lịch sử khám và Hóa đơn kèm mã chuyển khoản ngân hàng cho hóa đơn chưa thanh toán.
12. Xem thông báo, đánh dấu đã đọc và cập nhật thông tin hồ sơ cá nhân của phụ huynh.
13. Đổi mật khẩu tài khoản khi đang đăng nhập.

### Các biểu mẫu khách hàng có thể điền (12 biểu mẫu)
1. Biểu mẫu đăng nhập (Số điện thoại, Mật khẩu).
2. Biểu mẫu đăng ký tài khoản (Họ tên, Số điện thoại, Mật khẩu, Nhập lại mật khẩu).
3. Biểu mẫu quên mật khẩu (Số điện thoại, Họ tên, Ngày sinh, Số căn cước 12 số, Mật khẩu mới, Nhập lại mật khẩu mới).
4. Biểu mẫu đặt lịch khám nhanh cho khách chưa đăng nhập tại trang chủ.
5. Biểu mẫu đặt lịch khám cho phụ huynh đã đăng nhập (chọn bé đã khám hoặc nhập thông tin bé mới).
6. Biểu mẫu đổi ngày giờ lịch hẹn.
7. Biểu mẫu hủy lịch hẹn (bắt buộc nhập lý do hủy).
8. Biểu mẫu bổ sung ghi chú gửi bác sĩ và lễ tân.
9. Biểu mẫu lọc danh sách lịch hẹn theo bé và theo trạng thái.
10. Biểu mẫu cập nhật thông tin cá nhân phụ huynh (Họ tên, Ngày sinh, Giới tính, Số căn cước, Thư điện tử, Địa chỉ, Quan hệ với bé).
11. Biểu mẫu đổi mật khẩu (Mật khẩu hiện tại, Mật khẩu mới, Nhập lại mật khẩu mới).
12. Biểu mẫu nhắn tin hỏi đáp với Trợ lý ảo.

---

## 3. Quy Định Xử Lý Phía Máy Chủ Cho Từng Chức Năng

### 3.1. Đăng ký tài khoản mới
- Chỉ nhận và kiểm tra 4 ô gồm Họ tên phụ huynh, Số điện thoại đủ 10 số, Mật khẩu từ 6 đến 64 ký tự và Nhập lại mật khẩu trùng khớp.
- Kiểm tra xem số điện thoại đã tồn tại trong bảng `nguoi_dung` chưa. Nếu đã có thì báo lỗi và mời chuyển sang đăng nhập.
- Lưu tài khoản mới với vai trò phụ huynh, mật khẩu được mã hóa an toàn trước khi lưu.
- Không lưu hay tạo bất kỳ hồ sơ bé nào trong lúc đăng ký.

### 3.2. Đăng nhập
- Với tài khoản khách hàng (vai trò phụ huynh), chỉ cho phép đăng nhập khi khớp đúng số điện thoại và mật khẩu, không chấp nhận tên đăng nhập hay thư điện tử.
- Với tài khoản nhân viên phòng khám (quản trị viên, bác sĩ, lễ tân, dược sĩ) vẫn giữ nguyên cách đăng nhập hiện tại để không ảnh hưởng công việc nội bộ.
- Đếm số lần nhập sai mật khẩu liên tiếp theo số điện thoại. Sai đủ 5 lần thì tạm khóa đăng nhập trong 5 phút. Đăng nhập thành công thì xóa bộ đếm sai.

### 3.3. Quên mật khẩu
- Kiểm tra xem số điện thoại có đang bị tạm khóa do thử sai quá 5 lần hay không.
- Tìm tài khoản phụ huynh theo số điện thoại.
- Nếu tài khoản chưa có Ngày sinh hoặc chưa có Số căn cước lưu trong hệ thống thì dừng lại và thông báo hướng dẫn phụ huynh liên hệ quầy Lễ tân hoặc gọi tổng đài để được hỗ trợ xác minh trực tiếp.
- Nếu tài khoản đã có đủ dữ liệu thì so sánh chính xác 3 thông tin gồm Họ tên, Ngày sinh và Số căn cước 12 số.
- Nếu sai bất kỳ thông tin nào thì tăng bộ đếm sai (đủ 5 lần khóa 5 phút) và trả về thông báo chung là thông tin xác minh chưa khớp, không chỉ rõ sai ở ô nào để tránh bị dò thông tin cá nhân.
- Nếu khớp hoàn toàn và mật khẩu mới hợp lệ thì mã hóa mật khẩu mới, lưu vào bảng `nguoi_dung`, xóa bộ đếm sai và thông báo thành công.

### 3.4. Đổi mật khẩu (khi đang đăng nhập)
- Chỉ cho phép phụ huynh đã đăng nhập tự đổi mật khẩu cho chính tài khoản của mình.
- Yêu cầu nhập đủ 3 ô gồm Mật khẩu hiện tại, Mật khẩu mới (từ 6 đến 64 ký tự) và Nhập lại mật khẩu mới.
- Kiểm tra Mật khẩu hiện tại có khớp với mật khẩu đã mã hóa trong bảng `nguoi_dung` hay không; nếu sai thì báo lỗi ngay.
- Kiểm tra Mật khẩu mới và Nhập lại mật khẩu mới phải trùng khớp hoàn toàn, đồng thời Mật khẩu mới không được giống hệt Mật khẩu hiện tại.
- Mã hóa mật khẩu mới an toàn trước khi cập nhật vào bảng `nguoi_dung` và trả về thông báo đổi mật khẩu thành công.

### 3.5. Hồ sơ bệnh nhi và đặt lịch khám
- Mục Hồ sơ bệnh nhi chỉ đọc dữ liệu từ bảng `ho_so_benh_nhi` kèm điều kiện bé đó thuộc đúng phụ huynh đang đăng nhập và đã có ít nhất một lượt khám hoàn tất.
- Xóa toàn bộ chức năng cho phép phụ huynh tự thêm bé, sửa thông tin bé, xóa bé và thêm mũi tiêm.
- Ở biểu mẫu đặt lịch khám sau khi đăng nhập, hỗ trợ 2 lựa chọn:
  - Chọn một bé đã có trong danh sách bé đã khám xong.
  - Chọn nhập thông tin bé mới gồm Họ tên bé, Ngày sinh, Giới tính, mã định danh hoặc giấy khai sinh nếu có và lưu ý sức khỏe nếu có.
- Thông tin bé mới nhập khi đặt lịch chỉ gắn với phiếu hẹn để lễ tân tiếp đón khi bé đến khám, chưa hiển thị ở mục Hồ sơ bệnh nhi cho đến khi bác sĩ hoàn tất lượt khám đầu tiên của bé.
- Khi phụ huynh chọn từ 2 bác sĩ trở lên trong cùng một lần đặt lịch, hệ thống tự động xếp các khung giờ khám nối tiếp trong cùng ca (tính tổng phí theo từng lượt bác sĩ và hiển thị rõ chú thích khung giờ nối tiếp + tổng phí dự kiến trước khi xác nhận đặt lịch).

### 3.6. Màn hình gộp Lịch sử khám và Hóa đơn
- Lấy danh sách các lượt khám của các bé thuộc đúng phụ huynh đang đăng nhập, ghép nối sẵn thông tin từ các bảng: bệnh án điện tử, chỉ định dịch vụ, đơn thuốc và hóa đơn viện phí.
- Mỗi lượt khám trả về đầy đủ 7 nhóm thông tin:
  1. Chỉ số sức khỏe lúc khám gồm cân nặng, chiều cao, nhiệt độ, nhịp thở và chỉ số oxy trong máu.
  2. Triệu chứng lúc đến khám.
  3. Kết luận chẩn đoán và lời dặn của bác sĩ.
  4. Danh sách và kết quả các dịch vụ xét nghiệm hoặc siêu âm đã làm.
  5. Danh sách thuốc đã kê gồm tên thuốc, liều dùng, cách uống và số lượng.
  6. Lịch hẹn tái khám của bác sĩ nếu có.
  7. Chi tiết hóa đơn gồm 3 khoản là tiền khám bác sĩ, tiền dịch vụ kỹ thuật, tiền thuốc, tổng tiền phải trả, tiền hoàn trả nếu có và trạng thái thanh toán.
- Nếu hóa đơn đang ở trạng thái chờ thanh toán thì tự tạo thông tin mã chuyển khoản ngân hàng theo đúng số tiền và mã hóa đơn để hiển thị lên màn hình.
- Xóa hoàn toàn chức năng cho phép khách hàng tự bấm xác nhận đã thanh toán.

### 3.7. Trợ lý ảo, Liên hệ, Đánh giá và Khiếu nại
- **Trợ lý ảo:** Chỉ giữ lại chức năng nhắn tin hỏi đáp và xóa lịch sử trò chuyện. Xóa hoàn toàn các hàm khởi động đặt lịch tự động, xử lý đặt lịch 6 bước, phân tích ngày giờ trong khung chat và nút gợi ý đặt lịch bằng trợ lý ảo.
- **Liên hệ:** Chỉ giữ trang hiển thị thông tin tổng đài, giờ mở cửa và địa chỉ. Xóa hàm tiếp nhận biểu mẫu liên hệ.
- **Đánh giá và Khiếu nại:** Xóa toàn bộ hàm xem trang đánh giá, gửi đánh giá sao và gửi khiếu nại ở phía khách hàng. Bỏ phần tải danh sách đánh giá ở trang chủ và trang tài khoản khách hàng.

---

## 4. Danh Sách Tệp Tin Và Bảng Dữ Liệu Cần Đồng Bộ

### Các bảng cơ sở dữ liệu liên quan trong `database.sql`
Không cần tạo thêm bảng mới, sử dụng đúng các bảng hiện có:
- `nguoi_dung`: Lưu thông tin đăng nhập, mật khẩu mã hóa, ngày sinh và số căn cước của phụ huynh.
- `ho_so_benh_nhi`: Lưu hồ sơ các bé, chỉ hiển thị cho phụ huynh khi bé đã có lượt khám hoàn tất.
- `phieu_hen_kham`: Lưu lịch hẹn đặt khám, đổi lịch, hủy lịch và ghi chú của phụ huynh.
- `benh_an_dien_tu_emr`, `chi_dinh_dich_vu`, `danh_muc_dich_vu`: Lưu sinh hiệu, chẩn đoán, kết quả xét nghiệm, siêu âm và lịch tái khám.
- `don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`: Lưu đơn thuốc đã kê trong lượt khám.
- `hoa_don_vien_phi`: Lưu hóa đơn 3 khoản và trạng thái thanh toán.
- `thong_bao`: Lưu thông báo gửi cho phụ huynh.
- `lich_su_chat_ai`: Lưu lịch sử nhắn tin hỏi đáp với Trợ lý ảo.

Lưu ý: Chưa xóa bảng `danh_gia_va_phan_hoi` trong cơ sở dữ liệu để tránh gây lỗi nếu trang của Quản trị viên vẫn đang đọc bảng này.

### Các tệp mã nguồn phía máy chủ cần chỉnh sửa khi đồng bộ
1. `app/controllers/AuthController.php`: Sửa đăng nhập, đăng ký 4 ô và bổ sung xử lý quên mật khẩu đối chiếu 4 thông tin.
2. `app/controllers/HomeController.php`: Xóa phần nhận biểu mẫu liên hệ, bỏ tải đánh giá ở trang chủ và bỏ gợi ý đặt lịch 6 bước ở khung chat khách vãng lai.
3. `app/controllers/CustomerController.php`:
   - Xóa các phần: thêm bé, sửa bé, xóa bé, thêm mũi tiêm, tự xác nhận thanh toán hóa đơn, đặt lịch 6 bước qua trợ lý ảo, xem và gửi đánh giá, gửi khiếu nại.
   - Sửa các phần: đặt lịch hỗ trợ chọn bé cũ hoặc nhập bé mới, trang hồ sơ bé chỉ xem các bé đã khám xong, trợ lý ảo chỉ hỏi đáp.
   - Gộp Lịch sử khám và Hóa đơn thành một chức năng duy nhất.
   - Giữ và kiểm tra đồng bộ các phần: cập nhật thông tin cá nhân phụ huynh, đổi mật khẩu, quản lý lịch hẹn và thông báo.
4. `app/models/ClinicService.php`: Sửa hàm đăng ký 4 ô, sửa hàm đăng nhập theo vai trò, giữ hàm đổi mật khẩu khi đang đăng nhập, thêm hàm đặt lại mật khẩu bằng đối chiếu 4 thông tin và thêm hàm lấy dữ liệu gộp Lịch sử khám kèm Hóa đơn.
5. `app/models/PatientModel.php`: Thêm hàm chỉ lấy danh sách các bé đã hoàn tất ít nhất một lượt khám.

### Các tệp giao diện sẽ bỏ hoặc gộp sau khi thành viên giao diện hoàn tất
- Bỏ hoàn toàn giao diện đánh giá và khiếu nại (`app/views/customer/feedback.php`).
- Bỏ biểu mẫu liên hệ trong trang liên hệ (`app/views/home/contact.php`).
- Gộp hai trang bệnh án và thanh toán (`app/views/customer/medical-records.php` và `app/views/customer/payments.php`) vào chung một mục Lịch sử khám và Hóa đơn.
