# PHÂN TÍCH CHỨC NĂNG, BIỂU MẪU VÀ THIẾT KẾ PHẦN XỬ LÝ PHÍA MÁY CHỦ CHO VAI TRÒ KHÁCH HÀNG (BẢN THIẾT KẾ ĐÃ ĐIỀU CHỈNH)

Dự án: Hệ thống Quản lý Phòng khám Nhi khoa KidCare  
Phạm vi: Toàn bộ chu trình khám bệnh của Khách hàng sau khi đã điều chỉnh lại 6 quy định nghiệp vụ trọng tâm (Đăng ký tối giản bỏ nhập bé, Đăng nhập chỉ bằng số điện thoại, Quên mật khẩu xác minh chéo thông tin cá nhân, Hồ sơ bệnh nhi chỉ xem sau khi khám xong, Gộp Lịch sử khám và Hóa đơn kèm mã chuyển khoản chờ Thu ngân xác nhận, và Xóa quy trình đặt lịch 6 bước qua Trợ lý ảo nhưng vẫn giữ khung hỏi đáp triệu chứng). Các trang chỉ để xem thông tin giới thiệu ngoài chu trình khám bệnh đã được loại bỏ.  
Nguyên tắc thực hiện: Tài liệu này chỉ cập nhật bản phân tích và thiết kế phần xử lý phía máy chủ bám sát 28 bảng dữ liệu của `database.sql`, chưa chỉnh sửa mã nguồn dự án và chưa viết mã nguồn triển khai.

---

## MỤC LỤC

1. Tóm tắt nhanh các con số chính và 6 thay đổi nghiệp vụ đã chốt
2. Danh sách đầy đủ 22 chức năng trong chu trình khám bệnh của Khách hàng
3. Thống kê toàn bộ các biểu mẫu điền thông tin (14 loại biểu mẫu, 21 biểu mẫu trên màn hình)
4. Cách sắp xếp phần xử lý phía máy chủ
5. Danh sách và giải thích chi tiết 142 hàm xử lý phía máy chủ
   - Phần 5.1: Lớp 1 — Nhóm hàm đón yêu cầu từ màn hình (49 hàm)
   - Phần 5.2: Lớp 2 — Nhóm hàm xử lý công việc chính và đọc ghi dữ liệu (67 hàm)
   - Phần 5.3: Lớp 3 — Nhóm hàm kiểm tra dữ liệu, bảo mật và gọi Trợ lý ảo (26 hàm)
6. Danh sách 20 bảng dữ liệu mà vai trò Khách hàng có dùng tới
7. Tổng hợp các rủi ro đã xử lý trong thiết kế mới và các điểm cần lưu ý khi lập trình

---

## PHẦN 1: TÓM TẮT NHANH CÁC CON SỐ CHÍNH VÀ 6 THAY ĐỔI NGHIỆP VỤ ĐÃ CHỐT

### 1.1. Sáu thay đổi nghiệp vụ đã thống nhất áp dụng

1. **Đăng ký tài khoản mới (tối giản):** Chỉ yêu cầu nhập 4 ô cơ bản gồm Họ tên phụ huynh, Số điện thoại, Mật khẩu và Nhập lại mật khẩu; bỏ hoàn toàn phần nhập sẵn thông tin của bé lúc đăng ký.
2. **Đăng nhập:** Khách hàng chỉ đăng nhập bằng **Số điện thoại và Mật khẩu** (không dùng tên đăng nhập). Nhập sai 5 lần liên tiếp bị tạm khóa 5 phút.
3. **Quên mật khẩu (không dùng gửi mã qua tin nhắn điện thoại):** Áp dụng cách **xác minh chéo thông tin cá nhân** đã lưu trong hồ sơ (nhập đúng Số điện thoại, Họ tên, Ngày sinh và Số căn cước 12 số) để cho phép đặt mật khẩu mới ngay trên trang web (nhập sai 5 lần sẽ bị khóa tạm). Nếu tài khoản mới tạo chưa từng cập nhật Ngày sinh và Số căn cước trong Hồ sơ cá nhân, hệ thống sẽ hướng dẫn liên hệ quầy Lễ tân xác minh thủ công.
4. **Hồ sơ Bệnh nhi (chỉ được xem):** Khách hàng **không được thêm, sửa hay xóa** hồ sơ bệnh nhi. Khi đặt lịch, phụ huynh chọn nhanh bé đã từng khám xong hoặc nhập thông tin bé mới ngay trên biểu mẫu đặt lịch (lưu tạm vào phiếu hẹn). Chỉ sau khi bé **đến khám và khám xong**, hồ sơ bé mới chính thức xuất hiện ở mục Hồ sơ bệnh nhi để phụ huynh xem (không thể chỉnh sửa).
5. **Gộp Lịch sử khám và Hóa đơn thành 1 chức năng duy nhất:** Hiển thị đầy đủ trong cùng một màn hình gồm chỉ số sinh hiệu lúc khám, triệu chứng, chẩn đoán bệnh, kết quả xét nghiệm hoặc siêu âm, đơn thuốc đã kê, lịch hẹn tái khám (nếu có) và chi tiết hóa đơn 3 khoản. Các lượt khám đang Chờ thanh toán hiện sẵn mã chuyển khoản ngân hàng ngay tại đây, nhưng việc xác nhận Đã thanh toán do Thu ngân hoặc hệ thống ngân hàng thực hiện (khách hàng không tự bấm duyệt).
6. **Bỏ quy trình Đặt lịch 6 bước qua Trợ lý ảo:** Xóa hoàn toàn phần đặt lịch tự động qua khung trò chuyện Trợ lý ảo, chỉ giữ lại khung nhắn tin hỏi đáp triệu chứng thông thường.

### 1.2. Các con số tổng quan sau khi thiết kế lại

- **Tổng số chức năng khách hàng trực tiếp sử dụng:** **22 chức năng**, chia theo 4 chặng đi khám:
  - Chặng 1 — Tài khoản và đăng nhập: 4 chức năng.
  - Chặng 2 — Thông tin phụ huynh và xem hồ sơ các bé: 4 chức năng.
  - Chặng 3 — Đặt lịch, hỏi đáp triệu chứng và quản lý lịch hẹn: 9 chức năng.
  - Chặng 4 — Theo dõi khi đi khám, Lịch sử khám và Hóa đơn (gộp), và Sau khám: 5 chức năng.
  *(Ngoài 22 chức năng trên, hệ thống còn có 1 hàm chạy ngầm cấp mã bảo vệ trang cho trình duyệt khi gửi dữ liệu.)*
- **Tổng số biểu mẫu điền thông tin:**
  - Tính theo **từng loại biểu mẫu khác nhau:** **14 biểu mẫu** (13 biểu mẫu gửi dữ liệu lên máy chủ và 1 biểu mẫu lọc lịch hẹn theo từng bé).
  - Tính theo **tổng số biểu mẫu đặt trên các màn hình:** **21 biểu mẫu** trên 8 tệp giao diện.
- **Số nhóm nút bấm xác nhận nhanh không dùng khung biểu mẫu điền chữ:** 1 nhóm (nút đánh dấu đã đọc thông báo, xóa lịch sử trò chuyện, hộp thoại bấm đồng ý đổi lịch khi bé trùng lịch).
- **Tổng số hàm xử lý phía máy chủ phục vụ Khách hàng:** **142 hàm**, chia làm 3 lớp:
  - Lớp 1 — Đón yêu cầu từ màn hình và kiểm tra quyền truy cập: 49 hàm.
  - Lớp 2 — Xử lý công việc chính và đọc ghi dữ liệu: 67 hàm.
  - Lớp 3 — Kiểm tra dữ liệu, bảo mật và gọi Trợ lý ảo: 26 hàm.
- **Số bảng dữ liệu trong tệp `database.sql` có liên quan:** **20 bảng trên tổng số 28 bảng** (trong đó các bảng hồ sơ bé, hóa đơn và đơn thuốc đều chuyển sang quyền **Chỉ đọc** đối với Khách hàng).

---

## PHẦN 2: DANH SÁCH ĐẦY ĐỦ 22 CHỨC NĂNG TRONG CHU TRÌNH KHÁM BỆNH CỦA KHÁCH HÀNG

### 2.1. Chặng 1 — Tài khoản và đăng nhập (4 chức năng)

1. **Đăng ký tài khoản mới:** Phụ huynh tạo tài khoản nhanh bằng 4 thông tin cơ bản: Họ tên, Số điện thoại di động 10 số, Mật khẩu (từ 6 đến 64 ký tự) và Nhập lại mật khẩu. Không nhập thông tin bé lúc đăng ký. Nếu trước đó số điện thoại này đã có phiếu hẹn hoặc hồ sơ bé từng khám xong, hệ thống tự động liên kết về tài khoản mới.
2. **Đăng nhập:** Chỉ đăng nhập bằng **Số điện thoại và Mật khẩu** (tự đổi đầu số quốc tế sang đầu số 0, không dùng tên đăng nhập). Nếu nhập sai 5 lần liên tiếp sẽ bị tạm khóa đăng nhập trong 5 phút để chống dò mật khẩu.
3. **Quên mật khẩu (xác minh chéo thông tin cá nhân):** Phụ huynh nhập Số điện thoại, Họ tên, Ngày sinh và Số căn cước 12 số để hệ thống đối chiếu với hồ sơ đã lưu. Nếu khớp hoàn toàn thì cho đặt mật khẩu mới ngay trên trang web (nhập sai 5 lần sẽ tạm khóa). Nếu tài khoản chưa từng cập nhật Ngày sinh và Số căn cước thì hệ thống hiển thị thông báo hướng dẫn gọi đường dây nóng hoặc đến quầy Lễ tân xác minh thủ công.
4. **Đăng xuất:** Thoát tài khoản hiện tại, xóa toàn bộ thông tin phiên đăng nhập trên trình duyệt và quay về trang chủ.

### 2.2. Chặng 2 — Quản lý thông tin phụ huynh và xem hồ sơ các bé (4 chức năng)

5. **Mở trang quản lý chung của Phụ huynh:** Màn hình trung tâm gom 6 mục chính trên cùng một trang để thao tác nhanh, gồm: Đặt lịch, Lịch hẹn, Lịch sử khám và Hóa đơn, Hồ sơ Bé (chỉ xem), Đánh giá và Thông tin cá nhân.
6. **Sửa thông tin cá nhân phụ huynh:** Cho phép cập nhật họ tên, ngày sinh, giới tính, mối quan hệ với bé (bố, mẹ hoặc người giám hộ), số điện thoại phụ, số căn cước 12 số và địa chỉ nhà. Đây cũng là nơi phụ huynh bổ sung Ngày sinh và Số căn cước để sử dụng được tính năng tự đặt lại mật khẩu khi quên.
7. **Đổi mật khẩu:** Cho phép tự đổi mật khẩu mới sau khi nhập đúng mật khẩu đang dùng, kiểm tra độ dài 6 đến 64 ký tự và không cho đặt trùng mật khẩu cũ.
8. **Xem danh sách và chi tiết Hồ sơ Bệnh nhi (chỉ xem):** Hiển thị các bé **đã từng đến khám và khám xong** thuộc tài khoản của phụ huynh, gồm thông tin cơ bản, tuổi hoặc tháng tuổi tự tính, mã định danh, lưu ý sức khỏe (dị ứng, bệnh nền), số lần đã khám, cùng cân nặng và chiều cao đo ở lần khám gần nhất. Phụ huynh **chỉ được xem**, tuyệt đối không có nút thêm mới, chỉnh sửa hay xóa hồ sơ bé.

### 2.3. Chặng 3 — Đặt lịch, hỏi đáp triệu chứng và quản lý lịch hẹn (9 chức năng)

9. **Xem lịch trống theo 3 buổi (Sáng, Chiều, Tối):** Khi chọn ngày khám và bác sĩ, màn hình tự báo buổi nào còn mở, buổi nào đã khóa (do đang khám hoặc đã hết giờ), khung giờ nào đã kín chỗ, bác sĩ nào đang nghỉ và tự xếp giờ nối tiếp nếu chọn từ hai bác sĩ trở lên.
10. **Đặt lịch khám nhanh (khi chưa đăng nhập):** Khách chưa có tài khoản điền thông tin bé (họ tên, ngày sinh, giới tính, mã định danh, lưu ý sức khỏe), thông tin phụ huynh, chọn ngày giờ và chọn Khám thường hoặc chọn một đến nhiều bác sĩ nối tiếp. Thông tin bé được lưu tạm gắn vào phiếu hẹn (chưa tạo hồ sơ chính thức ở mục Hồ sơ bệnh nhi trước khi bé đến khám xong). Có kiểm tra chống gửi rác tự động và giới hạn 6 lần đặt trong 15 phút.
11. **Đặt lịch khám (khi đã đăng nhập):** Cho phép phụ huynh chọn theo 2 cách ngay trên cùng một biểu mẫu: **chọn nhanh bé đã có hồ sơ** (đã từng khám xong) **hoặc nhập thông tin bé mới** (lưu tạm vào phiếu hẹn, chỉ hiện ở mục Hồ sơ bệnh nhi sau khi bé đến khám xong). Hỗ trợ chọn Khám thường, Đích danh một đến nhiều bác sĩ, hoặc Tái khám. Nếu bé đã có một lịch hẹn sắp tới chưa đi khám, màn hình sẽ hỏi phụ huynh muốn đổi sang lịch mới hay giữ lịch cũ.
12. **Hỏi đáp triệu chứng với Trợ lý ảo:** Khung trò chuyện giúp phụ huynh hỏi nhanh các triệu chứng thường gặp ở trẻ (sốt, ho, khò khè, tiêu chảy) và giờ mở cửa 3 buổi của phòng khám, hỗ trợ xem lại và xóa lịch sử trò chuyện. Đã xóa hoàn toàn quy trình đặt lịch 6 bước qua Trợ lý ảo.
13. **Xem và lọc danh sách lịch hẹn:** Xem đầy đủ trạng thái từng lịch hẹn của các bé (mới đặt, chưa đến, đang chờ khám, đang khám, chờ đóng tiền, đã đóng tiền, đã hủy, đã hủy lượt hoặc vắng mặt) và lọc xem riêng theo từng bé.
14. **Xem danh sách lịch tái khám:** Xem gộp tất cả các ngày bác sĩ đã hẹn đưa bé đi khám lại sau lần khám trước hoặc lịch tái khám nhân viên đã tạo sẵn (chỉ hiện sau khi đã đóng xong tiền khám lần trước).
15. **Đổi ngày và giờ khám:** Phụ huynh tự dời lịch sang ngày giờ khác nếu còn trước giờ hẹn ít nhất 60 phút và chưa báo có mặt tại quầy lễ tân (không tự đổi bác sĩ hoặc loại lịch). Nếu lịch có nhiều bác sĩ sẽ tự dời nối tiếp cả nhóm và báo cho lễ tân.
16. **Hủy lịch khám:** Phụ huynh tự hủy lịch khi còn trước giờ hẹn ít nhất 60 phút và chưa tiếp nhận tại quầy; bắt buộc chọn hoặc viết lý do hủy; hệ thống hủy cả nhóm nếu đặt nhiều bác sĩ, trả lại giờ trống và báo về lễ tân.
17. **Nhắn thêm dặn dò cho bác sĩ và lễ tân:** Viết thêm lưu ý về tình trạng của bé trước giờ khám (khi còn từ 60 phút trở lên và chưa tiếp nhận); hệ thống tự nối thêm mốc giờ để không bị lặp chữ, đồng bộ sang cả nhóm lịch và gửi thông báo riêng cho lễ tân.

### 2.4. Chặng 4 — Theo dõi khi đi khám, Lịch sử khám và Hóa đơn (gộp), và Sau khám (5 chức năng)

18. **Tự cập nhật trạng thái lịch hẹn khi đang đi khám:** Trình duyệt tự kiểm tra định kỳ xem phòng khám có cập nhật gì mới cho lịch hẹn hay hồ sơ không để tự làm mới màn hình; đồng thời máy chủ tự quét các lịch quá giờ không đến để chuyển sang Vắng mặt.
19. **Xem Lịch sử khám và Hóa đơn (chức năng gộp):** Gom trọn toàn bộ thông tin của từng lần khám và chi phí vào chung một màn hình duy nhất, bao gồm:
    - **Thông tin y khoa của lần khám:** Chỉ số sinh hiệu đo lúc khám (cân nặng, chiều cao, nhiệt độ, độ bão hòa oxy trong máu), triệu chứng ban đầu, chẩn đoán bệnh của bác sĩ, kết quả xét nghiệm hoặc siêu âm, danh sách thuốc đã kê đơn (tên thuốc, liều dùng, số lượng), lời dặn dò và lịch hẹn tái khám (nếu có).
    - **Thông tin hóa đơn và chi phí:** Tổng chi tiêu đã thanh toán của gia đình (đã trừ khoản hoàn tiền nếu có), chi tiết từng hóa đơn bóc tách rõ 3 khoản (tiền khám lâm sàng, tiền xét nghiệm hoặc dịch vụ và tiền từng loại thuốc).
    - **Mã chuyển khoản cho lượt đang Chờ thanh toán:** Nếu lượt khám chưa đóng tiền, màn hình hiện sẵn mã chuyển khoản ngân hàng đúng số tiền để phụ huynh quét chuyển khoản; trạng thái Đã thanh toán sẽ do Thu ngân hoặc hệ thống ngân hàng xác nhận (khách không tự bấm duyệt).
20. **Đánh giá bác sĩ và chất lượng khám:** Chọn bác sĩ hoặc chất lượng chung của phòng khám, chấm số sao (đủ từ 1 đến 5 sao) và viết nhận xét sau khám; đánh giá gửi lên sẽ chờ quản lý duyệt rồi mới hiện công khai.
21. **Gửi phản ánh hoặc khiếu nại riêng tư:** Chọn chủ đề cần phản ánh, tùy chọn gắn kèm một hóa đơn của mình để hệ thống tự lấy số tiền đối chiếu, gửi riêng cho quản lý giải quyết và xem lại câu trả lời phản hồi.
22. **Xem và đánh dấu đã đọc thông báo:** Xem toàn bộ thông báo nhắc lịch khám, báo kết quả, báo thanh toán dành riêng cho mình (ẩn hoàn toàn tin nội bộ của nhân viên), có nút đi nhanh tới mục liên quan và hỗ trợ đánh dấu đã đọc từng tin hoặc đọc tất cả.

### 2.5. Các trang lẻ thuộc chu trình và danh sách mục đã loại bỏ

- **Sáu trang lẻ thuộc chu trình khám bệnh đang chạy song song với trang quản lý chung của Phụ huynh:**
  - Trang đặt lịch riêng (`app/views/customer/booking.php`).
  - Trang quản lý lịch hẹn chi tiết (`app/views/customer/home-appointments.php`).
  - Trang xem hồ sơ bệnh nhi chỉ đọc (`app/views/customer/children.php`).
  - Trang Lịch sử khám và Hóa đơn gộp (`app/views/customer/medical-records.php` — thay cho 2 trang tách rời cũ là `medical-records.php` và `payments.php`).
  - Trang đánh giá và hòm thư khiếu nại (`app/views/customer/feedback.php`).
  - Trang thông báo nhắc hẹn (`app/views/customer/home-notifications.php`) và trang hỏi đáp Trợ lý ảo (`app/views/customer/ai-assistant.php`).
- **Các mục đã loại bỏ theo yêu cầu:**
  - Tám mục xem thông tin ngoài chu trình khám bệnh: Xem Trang chủ, Xem Giới thiệu, Xem Dịch vụ và Bảng giá, Xem Đội ngũ Bác sĩ công khai, Tìm kiếm Bác sĩ trong khu vực khách hàng, Trang Liên hệ chăm sóc khách hàng, Trợ lý ảo hỏi đáp vãng lai, Công cụ tính liều thuốc hạ sốt tham khảo.
  - Các tính năng đã gỡ khỏi vai trò Khách hàng ở bản thiết kế này: Thêm, Sửa, Xóa hồ sơ bệnh nhi; Nhập thông tin bé lúc đăng ký; Toàn bộ các trường liên quan đến địa chỉ hộp thư và đăng nhập bằng tên đăng nhập; Quy trình Đặt lịch 6 bước qua Trợ lý ảo; Nút khách tự bấm xác nhận thanh toán hóa đơn; Sổ tiêm chủng đã ngừng dùng (`add_vaccine`).

---

## PHẦN 3: THỐNG KÊ TOÀN BỘ CÁC BIỂU MẪU ĐIỀN THÔNG TIN

### 3.1. Tính theo từng loại biểu mẫu khác nhau: 14 biểu mẫu

| Số thứ tự | Tên biểu mẫu | Dùng để làm gì và gửi về đâu | Các ô thông tin khách cần điền hoặc chọn | Xuất hiện ở mấy chỗ |
| :-: | :--- | :--- | :--- | :-: |
| 1 | **Biểu mẫu Đăng nhập** | Vào tài khoản bằng số điện thoại (`login`) | Mã bảo vệ trang, Số điện thoại (10 số), Mật khẩu. | 1 |
| 2 | **Biểu mẫu Đăng ký tài khoản** | Tạo tài khoản phụ huynh tối giản (`register`) | Mã bảo vệ trang, Họ tên phụ huynh, Số điện thoại (10 số), Mật khẩu, Nhập lại mật khẩu. | 1 |
| 3 | **Biểu mẫu Quên mật khẩu** | Xác minh chéo hồ sơ để đặt mật khẩu mới (`forgot_password`) | Mã bảo vệ trang, Số điện thoại, Họ tên, Ngày sinh, Số căn cước 12 số, Mật khẩu mới, Nhập lại mật khẩu mới. | 1 |
| 4 | **Biểu mẫu Đặt lịch nhanh (chưa đăng nhập)** | Đặt lịch không cần tạo tài khoản (`guest_booking`) | Ô ẩn chống gửi rác, Tên bé, Ngày sinh bé, Giới tính bé, Mã định danh bé, Lưu ý sức khỏe bé, Tên phụ huynh, Số điện thoại, Ngày khám, Giờ khám, Chọn bác sĩ (tùy chọn), Ghi chú. | 1 |
| 5 | **Biểu mẫu Đặt lịch khám (đã đăng nhập)** | Đặt lịch chọn bé cũ hoặc nhập bé mới (`booking_submit`) | Chọn bé đã có hồ sơ hoặc nhập thông tin bé mới (Tên bé, Ngày sinh, Giới tính, Lưu ý sức khỏe), Hình thức khám, Ngày khám, Giờ khám, Chọn bác sĩ (tùy chọn), Ghi chú. | 3 |
| 6 | **Biểu mẫu Đổi lịch hẹn** | Dời ngày giờ khám (`reschedule_appointment`) | Mã lịch hẹn (ẩn), Ngày khám mới, Giờ khám mới, Ghi chú gửi bác sĩ (tùy chọn). | 2 |
| 7 | **Biểu mẫu Hủy lịch hẹn** | Hủy lịch đã đặt (`cancel_appointment`) | Mã lịch hẹn (ẩn), Lý do hủy lịch (bắt buộc, có nút gợi ý bấm nhanh). | 2 |
| 8 | **Biểu mẫu Nhắn thêm ghi chú lịch hẹn** | Gửi thêm dặn dò trước giờ khám (`update_booking_note`) | Mã lịch hẹn (ẩn), Nội dung dặn dò gửi bác sĩ và lễ tân. | 2 |
| 9 | **Biểu mẫu Sửa thông tin phụ huynh** | Cập nhật hồ sơ cá nhân (`update_account`) | Họ tên, Ngày sinh, Giới tính, Quan hệ với bé, Số điện thoại phụ, Số căn cước 12 số, Địa chỉ nhà. | 1 |
| 10 | **Biểu mẫu Đổi mật khẩu** | Đổi mật khẩu đăng nhập (`change_password`) | Mật khẩu đang dùng, Mật khẩu mới, Nhập lại mật khẩu mới. | 1 |
| 11 | **Biểu mẫu Gửi đánh giá** | Chấm sao sau khi khám (`submit_feedback`) | Chọn bác sĩ hoặc chất lượng chung, Chọn số sao (1 đến 5 sao), Viết nhận xét. | 2 |
| 12 | **Biểu mẫu Gửi phản ánh và khiếu nại** | Gửi góp ý riêng cho quản lý (`submit_complaint`) | Chủ đề phản ánh, Chọn hóa đơn liên quan (tùy chọn), Nội dung chi tiết. | 1 |
| 13 | **Biểu mẫu Nhắn tin hỏi đáp Trợ lý ảo** | Hỏi triệu chứng và giờ làm việc (`ai_chat`) | Ô nhập câu hỏi triệu chứng của bé hoặc giờ khám. | 2 |
| 14 | **Biểu mẫu Lọc lịch hẹn theo bé** | Chỉ xem lịch của một bé (`home_appointments`) | Ô chọn "Tất cả các bé" hoặc chọn tên một bé cụ thể. | 1 |

Tổng cộng: **14 loại biểu mẫu khác nhau** (13 biểu mẫu gửi dữ liệu lên máy chủ và 1 biểu mẫu lọc danh sách), tương ứng với **21 biểu mẫu thực tế** đặt trên 8 tệp giao diện. *(Trang xem hồ sơ bé `children.php` chuyển sang chỉ xem nên không còn biểu mẫu nào.)*

### 3.2. Bảng đối chiếu đầy đủ 21 biểu mẫu thực tế trên 8 tệp màn hình

| Số thứ tự | Thuộc loại biểu mẫu | Tệp màn hình | Cách gửi đi |
| :-: | :--- | :--- | :--- |
| 1 | Biểu mẫu 1: Đăng nhập | `app/views/auth/login.php` | Gửi tải lại trang |
| 2 | Biểu mẫu 2: Đăng ký | `app/views/auth/login.php` | Gửi tải lại trang |
| 3 | Biểu mẫu 3: Quên mật khẩu | `app/views/auth/login.php` | Gửi tải lại trang hoặc gửi ngầm |
| 4 | Biểu mẫu 5: Đặt lịch (đã đăng nhập) | `app/views/home/index.php` | Gửi ngầm không tải lại trang |
| 5 | Biểu mẫu 4: Đặt lịch (chưa đăng nhập) | `app/views/home/index.php` | Gửi ngầm không tải lại trang |
| 6 | Biểu mẫu 5: Đặt lịch (đã đăng nhập) | `app/views/customer/account.php` | Gửi ngầm không tải lại trang |
| 7 | Biểu mẫu 11: Đánh giá | `app/views/customer/account.php` | Gửi ngầm không tải lại trang |
| 8 | Biểu mẫu 9: Sửa thông tin phụ huynh | `app/views/customer/account.php` | Gửi ngầm không tải lại trang |
| 9 | Biểu mẫu 10: Đổi mật khẩu | `app/views/customer/account.php` | Gửi ngầm không tải lại trang |
| 10 | Biểu mẫu 6: Đổi lịch hẹn | `app/views/customer/account.php` | Hộp thoại, gửi ngầm |
| 11 | Biểu mẫu 7: Hủy lịch hẹn | `app/views/customer/account.php` | Hộp thoại, gửi ngầm |
| 12 | Biểu mẫu 8: Ghi chú lịch hẹn | `app/views/customer/account.php` | Hộp thoại, gửi ngầm |
| 13 | Biểu mẫu 13: Nhắn tin Trợ lý ảo | `app/views/customer/ai-assistant.php` | Gửi ngầm không tải lại trang |
| 14 | Biểu mẫu 5: Đặt lịch (đã đăng nhập) | `app/views/customer/booking.php` | Gửi ngầm không tải lại trang |
| 15 | Biểu mẫu 11: Đánh giá | `app/views/customer/feedback.php` | Gửi ngầm không tải lại trang |
| 16 | Biểu mẫu 12: Phản ánh và khiếu nại | `app/views/customer/feedback.php` | Gửi ngầm không tải lại trang |
| 17 | Biểu mẫu 14: Lọc lịch hẹn theo bé | `app/views/customer/home-appointments.php` | Tự gửi khi đổi lựa chọn |
| 18 | Biểu mẫu 6: Đổi lịch hẹn | `app/views/customer/home-appointments.php` | Hộp thoại, gửi ngầm |
| 19 | Biểu mẫu 7: Hủy lịch hẹn | `app/views/customer/home-appointments.php` | Hộp thoại, gửi ngầm |
| 20 | Biểu mẫu 8: Ghi chú lịch hẹn | `app/views/customer/home-appointments.php` | Hộp thoại, gửi ngầm |
| 21 | Biểu mẫu 13: Nhắn tin Trợ lý ảo (khi đã đăng nhập) | `app/views/partials/ai_widget.php` | Gửi ngầm không tải lại trang |

### 3.3. Nhóm nút bấm xác nhận nhanh không dùng khung biểu mẫu điền chữ

- **Các nút bấm gửi lệnh trực tiếp lên máy chủ:** Nút đánh dấu đã đọc một thông báo hoặc đọc tất cả thông báo, nút xóa lịch sử trò chuyện Trợ lý ảo, và hộp thoại bấm đồng ý đổi lịch cũ sang lịch mới khi bé bị trùng lịch hẹn. *(Đã gỡ nút xóa hồ sơ bé, nút bắt đầu đặt lịch 6 bước Trợ lý ảo và nút khách tự bấm xác nhận thanh toán.)*

---

## PHẦN 4: CÁCH SẮP XẾP PHẦN XỬ LÝ PHÍA MÁY CHỦ

### 4.1. Đường đi của một yêu cầu khi khách bấm nút trên màn hình

Mọi thao tác của khách hàng đều đi qua đúng 4 bước gọn gàng:

1. **Cửa vào chung (`index.php`):** Khởi động phiên đăng nhập, nạp cài đặt phòng khám, chuẩn bị sẵn mã bảo vệ trang, đọc địa chỉ yêu cầu và chuyển tới đúng bộ điều khiển phụ trách.
2. **Lớp 1 — Bộ điều khiển đón yêu cầu (49 hàm):** Với khu vực Phụ huynh (`CustomerController`), luôn kiểm tra trước 2 điều kiện: đã đăng nhập đúng tài khoản Phụ huynh chưa, và thao tác gửi dữ liệu có kèm mã bảo vệ trang hợp lệ không. Sau đó kiểm tra đúng chủ sở hữu dữ liệu rồi chuyển việc cho Lớp 2.
3. **Lớp 2 — Xử lý công việc chính và đọc ghi dữ liệu (67 hàm):** Chứa toàn bộ quy định khám bệnh (chia giờ 3 buổi, khóa buổi đang khám, xếp giờ nối tiếp nhiều bác sĩ, lưu tạm thông tin bé trên phiếu hẹn cho đến khi khám xong, xác minh chéo khi quên mật khẩu, gộp dữ liệu lịch sử khám với hóa đơn, gửi thông báo).
4. **Lớp 3 — Các hàm kiểm tra dữ liệu và tiện ích dùng chung (26 hàm):** Làm sạch số điện thoại, kiểm tra họ tên, căn cước, ngày sinh, tính tuổi hiển thị, kiểm tra và mã hóa mật khẩu, đếm số lần nhập sai, chia trang, đóng gói kết quả trả về màn hình và gọi dịch vụ Trợ lý ảo.

### 4.2. Quy chuẩn gói dữ liệu phản hồi giữa máy chủ và màn hình

Mọi thao tác gửi ngầm đều dùng chung hàm đóng gói (`jsonResponse` và `apiResponse` trong `app/config/config.php`) gồm 5 phần cố định: cờ báo thành công hay thất bại (`success` và `thanh_cong`), mã tình huống cụ thể, câu thông báo tiếng Việt thân thiện, lỗi chi tiết từng ô nhập liệu (nếu có) và phần dữ liệu nghiệp vụ đi kèm.

---

## PHẦN 5: DANH SÁCH VÀ GIẢI THÍCH CHI TIẾT 142 HÀM XỬ LÝ PHÍA MÁY CHỦ

### 5.1. Lớp 1 — Nhóm hàm đón yêu cầu từ màn hình (49 hàm)

#### Nhóm 5.1.1: Bộ điều khiển Đăng nhập, Đăng ký và Quên mật khẩu — Tệp `app/controllers/AuthController.php` (8 hàm)

1. **Mở màn hình đăng nhập mặc định** (`index`) — Chuyển thẳng sang hàm `login`.
2. **Xử lý Đăng nhập bằng Số điện thoại** (`login`)
   - **Tác dụng:** Mở trang đăng nhập và xác thực tài khoản khi khách bấm đăng nhập.
   - **Cách hoạt động (đã điều chỉnh):** Kiểm tra mã bảo vệ trang và chặn để trống; với vai trò Khách hàng chỉ chấp nhận **Số điện thoại di động 10 số** (tự chuẩn hóa đầu số quốc tế sang đầu 0, không nhận tên đăng nhập). Kiểm tra khóa tạm 5 phút nếu đã nhập sai 5 lần liên tiếp. Nếu đúng mật khẩu thì xóa bộ đếm sai, tạo phiên đăng nhập mới và đưa vào trang chủ; nếu sai thì cộng 1 lần sai (đủ 5 lần sẽ khóa 5 phút).
   - **Bảng dữ liệu liên quan:** Đọc `nguoi_dung`, `vai_tro`, `ho_so_bac_si`, `chuyen_khoa`, `ho_so_benh_nhi`, `cau_hinh_he_thong`.
3. **Xử lý Đăng ký tài khoản Phụ huynh tối giản** (`register`)
   - **Tác dụng:** Tạo tài khoản mới cho Phụ huynh chỉ với 4 ô thông tin (Họ tên, Số điện thoại, Mật khẩu, Nhập lại mật khẩu), bỏ hoàn toàn phần nhập thông tin bé lúc đăng ký.
   - **Cách hoạt động:** Kiểm tra mã bảo vệ trang, gọi hàm tạo tài khoản ở Lớp 2; nếu thành công thì tự đăng nhập luôn và đưa vào mục Đặt lịch; nếu số điện thoại đã tồn tại thì chuyển sang thẻ Đăng nhập kèm sẵn số điện thoại đó.
   - **Bảng dữ liệu liên quan:** Đọc và ghi `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham`, `cau_hinh_he_thong`.
4. **Xử lý Quên mật khẩu bằng xác minh chéo thông tin cá nhân** (`forgot_password`)
   - **Tác dụng:** Cho phép phụ huynh tự đặt lại mật khẩu mới ngay trên web mà không cần gửi mã qua tin nhắn điện thoại.
   - **Cách hoạt động (đã nâng cấp):** Kiểm tra mã bảo vệ trang và giới hạn nhập sai 5 lần sẽ tạm khóa; nhận Số điện thoại, Họ tên, Ngày sinh, Số căn cước 12 số cùng Mật khẩu mới và Nhập lại mật khẩu mới. Gọi hàm `resetCustomerPassword` ở Lớp 2 để đối chiếu chính xác với hồ sơ đã lưu: nếu tài khoản chưa từng cập nhật Ngày sinh và Số căn cước thì trả thông báo hướng dẫn gọi đường dây nóng hoặc đến quầy Lễ tân xác minh thủ công; nếu đối chiếu khớp 100 phần trăm thì cập nhật mật khẩu mã hóa mới và chuyển về thẻ Đăng nhập.
   - **Bảng dữ liệu liên quan:** Đọc và ghi `nguoi_dung`, `cau_hinh_he_thong`.
5. **Cấp mã bảo vệ trang cho trình duyệt** (`csrf_token`) — Trả mã bảo vệ phiên hiện tại cho các yêu cầu gửi ngầm.
6. **Xử lý Đăng xuất** (`logout`) — Xóa sạch phiên đăng nhập, hủy thẻ phiên trên trình duyệt và quay về trang chủ.
7. **Hàm nội bộ lưu thông tin phiên sau khi đăng nhập** (`establishSession`) — Cấp mã phiên mới chống chiếm phiên và lưu thông tin cơ bản của người dùng vào bộ nhớ phiên.
8. **Hàm nội bộ chuyển hướng kèm thông báo** (`redirectAuth`) — Đưa trình duyệt về đúng thẻ Đăng nhập, Đăng ký hoặc Quên mật khẩu kèm lời nhắn.

---

#### Nhóm 5.1.2: Bộ điều khiển Đặt lịch nhanh cho Khách chưa đăng nhập — Tệp `app/controllers/HomeController.php` (2 hàm)

9. **Lấy bảng lịch trống 3 buổi công khai** (`slots_schedule`) — Trả về lịch 3 buổi (Sáng, Chiều, Tối), buổi đang khóa, khung giờ còn trống và bác sĩ còn trống theo ngày chọn.
10. **Đặt lịch khám nhanh cho khách chưa đăng nhập** (`guest_booking`)
    - **Cách hoạt động (đã điều chỉnh):** Kiểm tra mã bảo vệ trang, ô ẩn chống gửi rác, kiểm tra 6 nhóm thông tin đầu vào (họ tên phụ huynh, số điện thoại 10 số, tên bé, ngày sinh dưới 18 tuổi, giới tính, ngày giờ khám), giới hạn 6 lần trong 15 phút và trạng thái khóa tài khoản. Gọi tạo phiếu hẹn với thông tin bé được **lưu tạm ngay trên phiếu hẹn** (chưa hiện sang mục Hồ sơ bệnh nhi trước khi bé đến khám xong), cộng 1 lượt vào bộ đếm tần suất và trả về phiếu xác nhận.

---

#### Nhóm 5.1.3: Bộ điều khiển Khu vực Phụ huynh đã đăng nhập — Tệp `app/controllers/CustomerController.php` (39 hàm)

*(Đã gỡ bỏ 10 hàm không còn dùng theo thiết kế mới gồm: `add_child`, `update_child`, `delete_child`, `add_vaccine`, `payments`, `pay_invoice`, `ai_booking_start`, `continueAiBooking`, `parseAiDate`, `parseAiTime`.)*

##### Nhóm con 1: Hàm bảo vệ đầu vào và các hàm phụ trợ bên trong (12 hàm)

11. **Hàm kiểm tra quyền truy cập toàn bộ khu vực Phụ huynh** (`__construct`) — Tự động chạy trước mọi thao tác để chắc chắn đã đăng nhập đúng vai trò Khách hàng và có mã bảo vệ trang hợp lệ khi gửi dữ liệu.
12. **Lấy số điện thoại phụ huynh đang đăng nhập** (`phone`) — Dùng làm căn cứ kiểm tra đúng chủ hồ sơ.
13. **Tạo khóa lưu lịch sử trò chuyện Trợ lý ảo** (`aiSessionKey`) — Tách biệt lịch sử trò chuyện của từng tài khoản theo số điện thoại.
14. **Lấy tiêu đề tiếng Việt của từng trang** (`getPageTitle`) — Ánh xạ tên trang hiển thị đẹp mắt.
15. **Đổi ngày sang kiểu Việt Nam** (`toVnDate`) — Chuyển ngày sang dạng ngày/tháng/năm.
16. **Kiểm tra bé có đúng thuộc tài khoản phụ huynh không** (`ownsChild`) — Dùng khi phụ huynh chọn nhanh bé đã khám xong lúc đặt lịch hoặc xem chi tiết hồ sơ bé.
17. **Phân loại biểu tượng và nút bấm cho thông báo** (`deriveNotifMeta`) — Gắn màu sắc, biểu tượng và đường dẫn đi nhanh cho từng loại thông báo.
18. **Tạo câu trả lời Trợ lý ảo hỏi đáp triệu chứng** (`aiReply`) — Ưu tiên trả lời theo kịch bản có sẵn; nếu câu hỏi mới chưa có sẵn và có khóa trí tuệ nhân tạo thì gửi hỏi để trả lời tư vấn ngắn gọn (nhắc không thay thế bác sĩ).
19. **Trả lời Trợ lý ảo theo kịch bản có sẵn** (`aiReplyRuleBased`) — Nhận diện câu hỏi không dấu về giờ mở cửa 3 buổi, sốt cao, ho khò khè, tiêu chảy hoặc nôn đau bụng và hướng dẫn tự bấm sang trang Đặt lịch.
20. **Gom cả nhóm lịch nhiều bác sĩ để loại trừ khi đổi lịch** (`lay_thong_tin_nhom_de_loai_tru`) — Gom các phiếu cùng nhóm để khi kiểm tra giờ trống không bị tính nhầm là đang bận bởi chính lịch cũ.
21. **Lấy đủ tất cả phiếu trong cùng nhóm nhiều bác sĩ** (`lay_tat_ca_chan_lich_trong_nhom`) — Lấy đủ danh sách phiếu chưa hủy trong nhóm theo thứ tự giờ.
22. **Gộp ghi chú dặn dò của phụ huynh chống lặp chữ** (`gop_ghi_chu_khach_hang_thong_minh`) — Tự tách phần mới viết thêm nối xuống dòng kèm mốc giờ mới để không lặp lại câu cũ.

##### Nhóm con 2: Các hàm mở màn hình và chuyển trang (12 hàm)

23. **Mở trang mặc định của Khách hàng** (`index`) — Chuyển sang trang quản lý chung (`account`).
24. **Đường dẫn bảng điều khiển cũ** (`dashboard`) — Chuyển sang trang quản lý chung (`account`).
25. **Mở trang quản lý chung của Phụ huynh 6 mục** (`account`) — Nạp tập trung dữ liệu cho 6 thẻ: Đặt lịch, Lịch hẹn, Lịch sử khám và Hóa đơn (đã gộp, kèm tổng chi tiêu và mã chuyển khoản cho lượt chờ đóng tiền), Hồ sơ Bé (chỉ những bé đã khám xong, chế độ chỉ xem), Đánh giá và Thông tin cá nhân.
26. **Mở trang Đặt lịch riêng** (`booking`) — Nạp thông tin phụ huynh, danh sách bé đã khám xong (để chọn nhanh nếu muốn), lịch sắp tới, bác sĩ, chuyên khoa, dịch vụ, giờ 3 buổi và lịch tái khám.
27. **Chuyển trang sang Lịch hẹn chi tiết** (`appointments`) — Chuyển sang `home_appointments`.
28. **Mở trang Quản lý Lịch hẹn chi tiết** (`home_appointments`) — Tải toàn bộ lịch hẹn, lọc theo bé nếu có chọn, chia 3 nhóm trạng thái, tính chia trang và gửi kèm số phiên bản dữ liệu để tự cập nhật.
29. **Mở trang Thông báo nhắc hẹn** (`home_notifications`) — Tải thông báo riêng của phụ huynh kèm biểu tượng và nút xem nhanh.
30. **Chuyển trang sang Thông báo chi tiết** (`notifications`) — Chuyển sang `home_notifications`.
31. **Mở trang Xem Hồ sơ Bệnh nhi (chỉ xem)** (`children`) — Chỉ nạp danh sách các bé đã khám xong thuộc tài khoản phụ huynh để hiển thị thông tin chỉ đọc, không có nút thêm, sửa hay xóa.
32. **Mở trang Lịch sử khám và Hóa đơn gộp** (`medical_records`) — Nạp đầy đủ toàn bộ các lần khám kèm chỉ số sinh hiệu, chẩn đoán, kết quả xét nghiệm hoặc siêu âm, đơn thuốc, lịch tái khám (nếu có), chi tiết hóa đơn 3 khoản, tổng chi tiêu và mã chuyển khoản ngân hàng cho các lượt đang Chờ thanh toán.
33. **Mở trang Trợ lý ảo hỏi đáp triệu chứng** (`ai_assistant`) — Nạp thông tin phụ huynh, lịch sử trò chuyện và giờ 3 buổi để hỏi đáp triệu chứng (đã bỏ quy trình đặt lịch 6 bước).
34. **Mở trang Đánh giá và Hòm thư Khiếu nại riêng** (`feedback`) — Nạp đánh giá của phụ huynh, khiếu nại đã gửi, lịch đã khám xong, danh sách bác sĩ, danh sách hóa đơn để đính kèm khiếu nại và điểm sao trung bình.

##### Nhóm con 3: Các hàm xử lý khi khách bấm nút gửi dữ liệu (15 hàm)

35. **Lấy bảng lịch trống 3 buổi cho Phụ huynh** (`slots_schedule`) — Loại trừ cả nhóm lịch cũ nếu đang đổi lịch rồi trả bảng giờ trống 3 buổi.
36. **Lấy danh sách giờ trống kiểu cũ** (`booking_slots`) — Giống hàm trên nhưng trả thêm danh sách phẳng để tương thích phần cũ.
37. **Xử lý Đặt lịch khám cho Phụ huynh đã đăng nhập** (`booking_submit`)
    - **Cách hoạt động (đã điều chỉnh):** Kiểm tra tài khoản không bị khóa đặt lịch; chấp nhận 1 trong 2 kiểu thông tin bé: chọn mã bé đã khám xong thuộc đúng tài khoản của mình, hoặc nhập thông tin bé mới ngay trong biểu mẫu (tên bé, ngày sinh dưới 18 tuổi, giới tính, lưu ý sức khỏe — lưu tạm gắn vào phiếu hẹn, chưa tạo hồ sơ bé chính thức cho tới khi khám xong). Kiểm tra điều kiện hình thức khám (Tái khám, Đích danh bác sĩ, Khám thường). Áp dụng luật kiểm tra trùng lịch nếu bé đã có lịch hẹn mở (hỏi đổi sang lịch mới hay giữ lịch cũ) rồi lưu phiếu hẹn.
38. **Xử lý Đổi ngày và giờ khám** (`reschedule_appointment`) — Kiểm tra đúng lịch của phụ huynh, khóa không cho tự đổi bác sĩ hay loại lịch, kiểm tra còn ít nhất 60 phút và chưa tiếp nhận tại quầy; dời cả nhóm và báo lễ tân.
39. **Xử lý Hủy lịch khám** (`cancel_appointment`) — Kiểm tra đúng lịch của phụ huynh, bắt buộc có lý do hủy, kiểm tra còn ít nhất 60 phút và chưa tiếp nhận; hủy cả nhóm, nhả giờ trống và báo lễ tân.
40. **Xử lý Nhắn thêm ghi chú lịch hẹn** (`update_booking_note`) — Kiểm tra ghi chú không rỗng, đúng chủ lịch, còn ít nhất 60 phút và chưa tiếp nhận; gộp ghi chú chống lặp chữ, đồng bộ sang cả nhóm lịch và hồ sơ khám đang mở, báo riêng cho lễ tân.
41. **Xử lý Sửa thông tin tài khoản Phụ huynh** (`update_account`) — Kiểm tra hợp lệ họ tên, ngày sinh, giới tính, quan hệ, số điện thoại phụ, căn cước 12 số, địa chỉ; lưu vào bảng `nguoi_dung` và đồng bộ thông tin người giám hộ sang hồ sơ các bé đã khám xong.
42. **Xử lý Đổi mật khẩu** (`change_password`) — Kiểm tra khớp mật khẩu xác nhận, đúng mật khẩu hiện tại, dài 6 đến 64 ký tự và khác mật khẩu cũ.
43. **Tự cập nhật trạng thái lịch hẹn theo thời gian thực** (`sync_state`) — Quét lịch quá giờ sang Vắng mặt, so sánh số phiên bản dữ liệu với trình duyệt; nếu có thay đổi thì tải lại lịch hẹn, hồ sơ bé đã khám xong và thông tin phụ huynh gửi về màn hình.
44. **Đánh dấu đã đọc một thông báo** (`mark_notification_read`) — Kiểm tra đúng chủ thông báo và thuộc nhóm Khách hàng rồi đánh dấu đã đọc.
45. **Đánh dấu đã đọc tất cả thông báo** (`mark_all_notifications_read`) — Đánh dấu đã đọc toàn bộ tin của riêng phụ huynh hiện tại.
46. **Xử lý tin nhắn hỏi đáp triệu chứng Trợ lý ảo** (`ai_chat`) — Chặn tin nhắn rỗng, lưu câu hỏi vào `lich_su_chat_ai`, gọi hàm `aiReply` tạo câu trả lời tư vấn triệu chứng hoặc giờ làm việc, lưu câu trả lời lại và gửi về màn hình (không còn nhánh đặt lịch 6 bước).
47. **Xóa lịch sử trò chuyện Trợ lý ảo** (`ai_chat_clear`) — Xóa sạch toàn bộ tin nhắn thuộc phiên của phụ huynh trong `lich_su_chat_ai`.
48. **Xử lý Gửi đánh giá** (`submit_feedback`) — Tự lấy tên bác sĩ và tên bé nếu có gắn kèm mã lịch hẹn đúng của phụ huynh, rồi lưu đánh giá mới ở trạng thái Chờ duyệt.
49. **Xử lý Gửi phản ánh và khiếu nại riêng tư** (`submit_complaint`) — Chặn nội dung trống; nếu có chọn hóa đơn đính kèm thì tự tra đúng hóa đơn thuộc số điện thoại phiên đăng nhập để lấy số tiền; lưu phiếu khiếu nại và gửi thông báo riêng cho Quản lý.

---

### 5.2. Lớp 2 — Nhóm hàm xử lý công việc chính và đọc ghi dữ liệu (67 hàm)

#### Nhóm 5.2.1: Dịch vụ Phòng khám trung tâm — Tệp `app/models/ClinicService.php` (19 hàm)

1. **Kiểm tra tài khoản và mật khẩu khi đăng nhập** (`authenticateUser`) — Với Khách hàng chỉ tra cứu đúng theo **Số điện thoại di động 10 số** trong bảng `nguoi_dung` (không cho đăng nhập bằng tên đăng nhập); kiểm tra khớp mật khẩu mã hóa trước rồi mới kiểm tra tài khoản có đang bị khóa không.
2. **Tạo tài khoản Phụ huynh mới tối giản** (`registerCustomerAccount`) — Kiểm tra hợp lệ họ tên, số điện thoại chưa tồn tại và mật khẩu (6 đến 64 ký tự, khớp ô nhập lại); bỏ hẳn phần tạo hồ sơ bé lúc đăng ký. Mở giao dịch trọn gói tạo tài khoản trong `nguoi_dung` và tự liên kết các phiếu hẹn (`phieu_hen_kham`) cùng hồ sơ bé từng khám xong (`ho_so_benh_nhi`) có cùng số điện thoại.
3. **Đổi mật khẩu tài khoản** (`changeUserPassword`) — Kiểm tra đúng mật khẩu cũ trong `nguoi_dung`, kiểm tra mật khẩu mới hợp lệ, khác mật khẩu cũ rồi lưu mật khẩu mã hóa mới.
4. **Đặt lại mật khẩu qua xác minh chéo thông tin cá nhân** (`resetCustomerPassword`) — Tìm tài khoản Khách hàng theo Số điện thoại; kiểm tra tài khoản đã có đủ dữ liệu đối chiếu (Ngày sinh và Số căn cước 12 số) hay chưa (nếu chưa có thì trả thông báo hướng dẫn liên hệ quầy Lễ tân xác minh thủ công). Nếu đã có đủ dữ liệu thì đối chiếu chính xác Họ tên (không dấu, không phân biệt hoa thường), Ngày sinh và Số căn cước; giới hạn sai 5 lần khóa tạm; nếu khớp hoàn toàn thì kiểm tra mật khẩu mới và cập nhật mật khẩu mã hóa vào `nguoi_dung`.
5. **Xác định trang mở ra sau khi đăng nhập** (`getLandingUrlForActor`) — Trả đường dẫn trang đích theo vai trò (Phụ huynh về Trang chủ).
6. **Lấy danh sách dịch vụ đang hoạt động** (`getServices`) — Đọc `danh_muc_dich_vu` nạp dữ liệu tham chiếu ở trang Đặt lịch.
7. **Lấy danh sách chuyên khoa Nhi** (`getSpecialties`) — Đọc bảng `chuyen_khoa`.
8. **Đọc cài đặt chung của phòng khám** (`getSettings`) — Đọc đường dây nóng, địa chỉ, giờ 3 buổi, thông tin tài khoản ngân hàng (dùng tạo mã chuyển khoản) và phí khám từ `cau_hinh_he_thong`.
9. **Lấy danh sách tài khoản nhân viên** (`getStaff`) — Đọc `nguoi_dung`, `vai_tro`, `ho_so_bac_si` phục vụ danh sách chọn nhanh kiểm thử trang Đăng nhập.
10. **Lấy danh sách tài khoản Phụ huynh** (`getCustomers`) — Đọc danh sách phụ huynh trong `nguoi_dung` kèm số bé liên kết trong `ho_so_benh_nhi`.
11. **Lấy dữ liệu gộp Lịch sử khám và Hóa đơn của Phụ huynh** (`getCustomerMedicalRecords`) — Đọc toàn bộ lượt khám đã hoàn tất hoặc chờ thanh toán thuộc số điện thoại phụ huynh từ `benh_an_dien_tu_emr` nối với bé, bác sĩ, chuyên khoa, phòng khám, lịch hẹn và `hoa_don_vien_phi`. Với từng lượt khám, ghép trọn bộ: chỉ số sinh hiệu lúc khám (cân nặng, chiều cao, nhiệt độ, độ bão hòa oxy), triệu chứng, chẩn đoán bệnh, kết quả xét nghiệm hoặc siêu âm (`chi_dinh_dich_vu`, `danh_muc_dich_vu`), đơn thuốc đã kê (`don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`), lời dặn dò, ngày hẹn tái khám (nếu có và đã thanh toán), chi tiết 3 khoản tiền của hóa đơn, tổng chi tiêu của gia đình và thông tin mã chuyển khoản ngân hàng nếu hóa đơn đang Chờ thanh toán.
12. **Gom danh sách lịch tái khám** (`getCustomerFollowUpSchedules`) — Gom từ các lịch Tái khám đang mở (khi lượt khám trước đã trả tiền) và ngày hẹn tái khám trên hồ sơ khám đã trả tiền; tự bỏ dòng trùng theo tên bé và ngày hẹn.
13. **Tự tạo phiếu hẹn tái khám sau khi Thu ngân xác nhận thanh toán** (`materializeFollowUpAppointmentsForInvoice`) — Khi hóa đơn được xác nhận Đã thanh toán, tự kiểm tra ngày hẹn tái khám trên hồ sơ khám và tìm giờ trống đầu tiên của bác sĩ đó trong buổi được hẹn để tạo phiếu hẹn Tái khám chính thức.
14. **Đọc lịch sử trò chuyện Trợ lý ảo** (`getAiChatHistory`) — Đọc tin nhắn theo mã phiên từ `lich_su_chat_ai`.
15. **Lưu thêm một tin nhắn Trợ lý ảo** (`appendAiChatMessage`) — Chèn 1 dòng tin nhắn mới vào `lich_su_chat_ai`.
16. **Xóa sạch lịch sử trò chuyện Trợ lý ảo** (`clearAiChatHistory`) — Xóa toàn bộ tin nhắn thuộc phiên đó trong `lich_su_chat_ai`.
17. **Lấy danh sách Đánh giá sao** (`getFeedbacks`) — Đọc các đánh giá công khai từ `danh_gia_va_phan_hoi`.
18. **Lấy danh sách Khiếu nại riêng tư** (`getComplaints`) — Đọc các phản ánh riêng tư từ `danh_gia_va_phan_hoi` kèm thông tin hóa đơn đính kèm.
19. **Tạo mới phiếu Khiếu nại riêng tư** (`createComplaint`) — Lưu phản ánh riêng tư kèm mã hóa đơn và số tiền đối chiếu (nếu có) vào `danh_gia_va_phan_hoi`.

---

#### Nhóm 5.2.2: Hồ sơ Tài khoản Phụ huynh — Tệp `app/models/ProfileModel.php` (2 hàm)

20. **Đọc thông tin Phụ huynh đang đăng nhập** (`customer`) — Đọc đúng tài khoản Phụ huynh hiện tại trong `nguoi_dung` kèm dữ liệu bổ sung từ `cau_hinh_he_thong`.
21. **Cập nhật thông tin Phụ huynh và đồng bộ sang các bé** (`updateCustomer`) — Kiểm tra hợp lệ họ tên, số điện thoại phụ, số căn cước 12 số và ngày sinh; lưu vào `nguoi_dung` (giúp đủ thông tin để dùng Quên mật khẩu xác minh chéo) và đồng bộ thông tin người giám hộ sang hồ sơ các bé đã khám xong trong `ho_so_benh_nhi`.

---

#### Nhóm 5.2.3: Hồ sơ Bệnh nhi (chế độ chỉ đọc cho Khách hàng) — Tệp `app/models/PatientModel.php` (2 hàm)

*(Đã gỡ 5 hàm ghi/xóa khỏi phạm vi Khách hàng gồm `findDuplicateByNameDob`, `create`, `update`, `deleteWithReason`, `addVaccine`. Việc tạo hoặc cập nhật hồ sơ bé chính thức chỉ do Lễ tân và Bác sĩ thực hiện khi bé đến khám và khám xong.)*

22. **Lấy danh sách các bé đã khám xong thuộc Phụ huynh** (`childrenOf`) — Truy vấn bảng `ho_so_benh_nhi` theo số điện thoại hoặc mã tài khoản phụ huynh, **chỉ lọc lấy các bé đã hoàn tất ít nhất 1 lượt khám** (có hồ sơ khám hoàn tất trong `benh_an_dien_tu_emr` hoặc số lần khám lớn hơn 0), tự tính tuổi hoặc tháng tuổi hiển thị và trả về ở chế độ chỉ đọc.
23. **Tìm chi tiết một hồ sơ bé để xem** (`find`) — Đọc thông tin chỉ đọc của 1 bé theo mã số trong `ho_so_benh_nhi`.

---

#### Nhóm 5.2.4: Quản lý Lịch hẹn khám — Tệp `app/models/AppointmentModel.php` (7 hàm)

24. **Lấy toàn bộ lịch hẹn theo số điện thoại** (`byPhone`) — Đọc `phieu_hen_kham` nối với bé, bác sĩ, chuyên khoa, phòng khám, hàng đợi (`hang_doi_kham_benh`) và hóa đơn (`hoa_don_vien_phi`); tự tính trạng thái hiển thị rõ ràng và quyền còn được đổi hay hủy lịch.
25. **Tìm chi tiết một lịch hẹn** (`find`) — Tìm theo mã lịch hẹn hoặc mã đặt lịch và định dạng đầy đủ thông tin.
26. **Tạo lịch hẹn khám trung tâm** (`createBookingGroup`)
    - **Cách hoạt động (đã điều chỉnh):** Kiểm tra số điện thoại, ngày giờ, hình thức khám và bác sĩ; kiểm tra buổi chưa khóa, bác sĩ không nghỉ và đủ giờ trống nối tiếp nếu chọn nhiều bác sĩ. Nếu phụ huynh chọn mã bé đã khám xong thì gắn thẳng mã bé đó; nếu phụ huynh nhập thông tin bé mới (hoặc đặt lịch nhanh chưa đăng nhập) thì **lưu tạm thông tin bé ngay vào dữ liệu phiếu hẹn** (tuyệt đối không tự tạo hồ sơ bé chính thức ở bảng `ho_so_benh_nhi` trước khi bé đến khám xong). Kiểm tra quy tắc mỗi bé tối đa 1 lịch mở (nếu bật), mở giao dịch trọn gói lưu phiếu vào `phieu_hen_kham`, gửi thông báo đặt lịch thành công vào `thong_bao` và tăng số phiên bản đồng bộ.
27. **Đổi ngày, giờ hoặc bác sĩ của lịch hẹn** (`reschedule`) — Nếu khách tự làm thì kiểm tra còn ít nhất 60 phút, chưa tiếp nhận và khóa không cho đổi bác sĩ (trừ khi đồng ý đổi lịch trùng lúc đặt mới); dời cả nhóm nhiều bác sĩ trọn gói trong `phieu_hen_kham`, báo cho Lễ tân và tăng số phiên bản đồng bộ.
28. **Hủy lịch hẹn** (`cancel`) — Kiểm tra còn ít nhất 60 phút, chưa tiếp nhận và bắt buộc có lý do hủy; hủy cả nhóm trong `phieu_hen_kham`, dọn hàng đợi (`hang_doi_kham_benh`) và hồ sơ nháp (`benh_an_dien_tu_emr`), báo cho Lễ tân và tăng số phiên bản đồng bộ.
29. **Đổi tên hình thức khám sang mã lưu trữ** (`mapHinhThucKham`) — Chuẩn hóa về 3 loại: Khám thường, Đích danh bác sĩ, Tái khám.
30. **Đổi mã hình thức khám sang chữ tiếng Việt** (`formatHinhThucKham`) — Chuyển 3 mã lưu trữ sang nhãn tiếng Việt hiển thị.

---

#### Nhóm 5.2.5: Xử lý 3 buổi khám, trạng thái và cập nhật tự động — Tệp `app/models/WorkflowStore.php` (22 hàm)

31. **Đọc cài đặt 3 buổi khám** (`getShiftConfig`) — Đọc giờ Buổi sáng, Buổi chiều, Buổi tối, độ dài khung giờ (mặc định 60 phút), sức chứa tối đa và thời gian đệm vắng mặt (30 phút) từ `cau_hinh_ca_kham`.
32. **Kiểm tra một buổi khám có đang bị khóa không** (`isShiftLockedForDate`) — Chặn ngày đã qua; khóa buổi đã hết giờ và buổi đang diễn ra trong ngày hôm nay.
33. **Dựng bảng lịch trống 3 buổi theo ngày** (`buildShiftSchedule`) — Tính giờ trống cho chọn nhiều bác sĩ (xếp giờ nối tiếp), chọn 1 bác sĩ và khám thường.
34. **Kiểm tra và chốt khung giờ trước khi lưu lịch** (`validateAndPlanBookingSlots`) — Xác thực lần cuối và trả về kế hoạch phân bổ từng bác sĩ và giờ cụ thể.
35. **Kiểm tra tài khoản phụ huynh có đang bị khóa không** (`isUserAccountLocked`) — Đọc trạng thái khóa trong `nguoi_dung`.
36. **Kiểm tra tài khoản đã từng đi khám chưa** (`hasVisitHistory`) — Kiểm tra bé đã có lượt khám hoàn tất hoặc hồ sơ khám hoàn tất chưa.
37. **Kiểm tra có lịch hẹn tái khám không** (`hasScheduledFollowUp`) — Kiểm tra có ngày hẹn tái khám trên hồ sơ khám hoặc lịch Tái khám nhân viên tạo không.
38. **Tìm các lịch hẹn sắp tới chưa xong của một bé** (`findOpenAppointmentsForChild`) — Phục vụ quy tắc mỗi bé tối đa 1 lịch mở.
39. **Kiểm tra phụ huynh còn được tự đổi hoặc hủy lịch không** (`canCustomerModifyAppointment`) — Chỉ cho phép khi chưa tiếp nhận ở quầy và còn từ 60 phút trở lên.
40. **Tính trạng thái hiển thị của lịch hẹn từ 3 bảng** (`resolveAppointmentWorkflowStatus`) — Gộp `phieu_hen_kham`, `hang_doi_kham_benh`, `hoa_don_vien_phi` thành trạng thái hiển thị dễ hiểu.
41. **Kiểm tra giới hạn đặt lịch của khách chưa đăng nhập** (`checkGuestRateLimit`) — Tối đa 6 lần trong 15 phút.
42. **Cộng thêm 1 lượt vào bộ đếm đặt lịch nhanh** (`recordGuestRateHit`) — Ghi dấu thời gian sau khi đặt nhanh thành công.
43. **Tự quét lịch quá giờ không đến sang Vắng mặt** (`sweepNoShowAppointments`) — Tự chuyển các lịch quá giờ kết thúc khung cộng 30 phút sang Vắng mặt.
44 đến 46. **Ba hàm quản lý số phiên bản dữ liệu để tự cập nhật màn hình** (`getSyncState`, `getSyncTick`, `bumpSyncTick`) — Đọc và tăng số phiên bản mỗi khi dữ liệu thay đổi.
47 đến 50. **Bốn hàm đọc, ghi, sửa một phần và xóa dữ liệu phụ** (`getMeta`, `setMeta`, `patchMeta`, `deleteMeta`) — Lưu dữ liệu mở rộng (bao gồm thông tin bé lưu tạm trên phiếu hẹn trước khi khám) trong `cau_hinh_he_thong`.
51 và 52. **Hai hàm đổi qua lại giữa chuỗi giờ và số phút** (`parseTimeToMinutes`, `minutesToTime`) — Giúp so sánh giờ sớm hay muộn chính xác.

---

#### Nhóm 5.2.6: Hồ sơ Bác sĩ — Tệp `app/models/DoctorModel.php` (3 hàm)

*(Đã bỏ hàm `available` vốn chỉ dùng để gợi ý bác sĩ trong quy trình đặt lịch 6 bước qua Trợ lý ảo.)*

53. **Lấy danh sách tất cả bác sĩ** (`all`) — Đọc `ho_so_bac_si` nối `nguoi_dung`, `chuyen_khoa` và đếm đánh giá từ `danh_gia_va_phan_hoi`.
54. **Tìm thông tin một bác sĩ** (`find`) — Lấy đầy đủ thông tin một bác sĩ theo mã.
55. **Kiểm tra bác sĩ có nghỉ vào ngày giờ chọn không** (`isDoctorOffOnDate`) — Kiểm tra lịch nghỉ đột xuất hoặc trạng thái tạm nghỉ của bác sĩ.

---

#### Nhóm 5.2.7: Hóa đơn tiền khám (chế độ chỉ đọc cho Khách hàng) — Tệp `app/models/InvoiceModel.php` (2 hàm)

*(Đã gỡ hàm `pay` khỏi phạm vi Khách hàng; việc xác nhận Đã thanh toán thuộc phạm vi Thu ngân hoặc hệ thống ngân hàng tự động.)*

56. **Lấy toàn bộ hóa đơn của Phụ huynh** (`byPhone`) — Đọc `hoa_don_vien_phi` nối hồ sơ khám, bé và bác sĩ; tách rõ tiền khám, tiền xét nghiệm hoặc dịch vụ, tiền từng loại thuốc, tổng tiền và tiền hoàn để gộp vào màn hình Lịch sử khám và Hóa đơn.
57. **Tìm một hóa đơn theo mã** (`find`) — Tra cứu chi tiết 1 hóa đơn (phục vụ xem chi tiết và đính kèm khiếu nại).

---

#### Nhóm 5.2.8: Đánh giá dịch vụ — Tệp `app/models/FeedbackModel.php` (4 hàm)

58. **Lấy toàn bộ đánh giá sao** (`all`) — Lấy danh sách đánh giá công khai.
59. **Lọc các đánh giá đã được duyệt** (`publicReviews`) — Chỉ giữ đánh giá đã được quản lý duyệt.
60. **Lưu đánh giá sao mới** (`create`) — Kiểm tra số sao từ 1 đến 5 và nhận xét không trống, lưu vào `danh_gia_va_phan_hoi` ở trạng thái Chờ duyệt.
61. **Tính điểm sao trung bình** (`averageRating`) — Tính trung bình số sao làm tròn 1 chữ số thập phân (mặc định 4,9 nếu chưa có đánh giá).

---

#### Nhóm 5.2.9: Thông báo — Tệp `app/models/NotificationModel.php` (6 hàm)

62. **Lấy danh sách thông báo của Phụ huynh** (`all`) — Đọc `thong_bao` chỉ lấy thông báo dành cho Khách hàng.
63. **Lọc thông báo chưa đọc** (`unread`) — Đếm số tin chưa đọc trên biểu tượng quả chuông.
64. **Tìm một thông báo theo mã** (`find`) — Đọc chi tiết 1 thông báo.
65. **Đánh dấu đã đọc một thông báo** (`markRead`) — Cập nhật đã đọc cho 1 dòng trong `thong_bao`.
66. **Đánh dấu đã đọc tất cả thông báo của Phụ huynh** (`markAllRead`) — Cập nhật đã đọc toàn bộ tin của phụ huynh.
67. **Tạo mới một thông báo** (`create`) — Chèn thông báo chưa đọc mới vào `thong_bao` theo đúng người nhận (Phụ huynh, Lễ tân hoặc Quản lý).

---

### 5.3. Lớp 3 — Nhóm hàm kiểm tra dữ liệu, bảo mật và gọi Trợ lý ảo (26 hàm)

#### Nhóm 5.3.1: Quản lý phiên đăng nhập, mã bảo vệ và phản hồi — Tệp `app/config/config.php` (11 hàm)

1. **Kiểm tra đã đăng nhập chưa** (`isLoggedIn`).
2. **Lấy vai trò người đang đăng nhập** (`getCurrentRole`).
3. **Lấy số điện thoại phụ huynh đang đăng nhập** (`getActiveCustomerPhone`).
4. **Lấy mã tài khoản phụ huynh đang đăng nhập** (`getActiveCustomerId`).
5. **Tạo và đọc mã bảo vệ trang** (`csrf_token`).
6. **Tạo ô ẩn chứa mã bảo vệ cho biểu mẫu** (`csrf_field`).
7. **Kiểm tra mã bảo vệ gửi lên có khớp không** (`verify_csrf_token`).
8. **Chặn ngay nếu thiếu hoặc sai mã bảo vệ** (`require_csrf_for_post`).
9. **Đóng gói dữ liệu trả về màn hình** (`jsonResponse`).
10. **Đóng gói phản hồi đầy đủ 7 phần** (`apiResponse`).
11. **Mở tệp giao diện hiển thị** (`renderView`).

#### Nhóm 5.3.2: Bộ kiểm tra dữ liệu, mật khẩu và chia trang — Tệp `app/helpers/BoKiemTraDuLieu.php` (14 hàm)

12. **Đổi chữ tiếng Việt sang chữ thường không dấu** (`chuan_hoa_chuoi_khong_dau`) — Dùng đối chiếu họ tên khi Quên mật khẩu và hiểu tin nhắn không dấu trong Trợ lý ảo.
13. **Làm sạch và kiểm tra số điện thoại di động Việt Nam** (`chuan_hoa_va_kiem_tra_sdt`) — Đổi đầu số quốc tế sang đầu 0, kiểm tra đủ 10 số di động hợp lệ.
14. **Che 3 số giữa của số điện thoại** (`che_giua_so_dien_thoai`) — Giữ riêng tư khi hiển thị cảnh báo.
15. **Kiểm tra Họ và tên** (`kiem_tra_ho_ten`) — Dài 2 đến 100 chữ cái tiếng Việt, chặn số và ký tự lạ.
16. **Kiểm tra Số căn cước công dân (không bắt buộc)** (`kiem_tra_cccd_tuy_chon`) — Kiểm tra đủ đúng 12 chữ số.
17. **Kiểm tra Mật khẩu** (`kiem_tra_mat_khau`) — Dài 6 đến 64 ký tự, không có khoảng trắng thừa hai đầu, khớp ô nhập lại mật khẩu.
18. **Mã hóa mật khẩu một chiều** (`ma_hoa_mat_khau`) — Lưu mật khẩu dạng mã hóa không thể dịch ngược.
19. **So khớp mật khẩu khi đăng nhập** (`kiem_tra_khop_mat_khau`).
20. **Kiểm tra có đang bị tạm khóa 5 phút không** (`kiem_tra_khoa_dang_nhap_tam_thoi`) — Dùng chung cho cả Đăng nhập và Quên mật khẩu xác minh chéo.
21. **Ghi nhận thêm 1 lần nhập sai** (`ghi_nhan_dang_nhap_sai`) — Chạm 5 lần bật khóa tạm 5 phút.
22. **Xóa bộ đếm nhập sai** (`xoa_dem_dang_nhap_sai`).
23. **Kiểm tra Ngày sinh của bé** (`kiem_tra_ngay_sinh_be`) — Kiểm tra ngày hợp lệ, không lớn hơn hôm nay và bé dưới 18 tuổi (dùng khi nhập thông tin bé lúc đặt lịch).
24. **Tự tính tuổi hiển thị của bé** (`tinh_tuoi_hien_thi`).
25. **Tính chia trang danh sách** (`chuan_hoa_phan_trang`) — Mặc định 15 dòng mỗi trang, tối đa 50 dòng.

#### Nhóm 5.3.3: Gọi dịch vụ Trợ lý ảo — Tệp `app/helpers/OpenAIClient.php` (1 hàm)

26. **Gửi câu hỏi và nhận câu trả lời từ Trợ lý trí tuệ nhân tạo** (`openAIChatCompletion`) — Phục vụ khung hỏi đáp triệu chứng thông thường khi câu hỏi không nằm trong kịch bản có sẵn.

---

## PHẦN 6: DANH SÁCH 20 BẢNG DỮ LIỆU MÀ VAI TRÒ KHÁCH HÀNG CÓ DÙNG TỚI

| Số thứ tự | Tên bảng | Bảng này lưu gì | Quyền của Khách hàng theo thiết kế mới |
| :-: | :--- | :--- | :--- |
| 1 | `vai_tro` | Danh sách vai trò | Chỉ đọc khi đăng nhập. |
| 2 | `nguoi_dung` | Tài khoản người dùng | Đọc và ghi (đăng nhập bằng số điện thoại, đăng ký tối giản, quên mật khẩu xác minh chéo, sửa thông tin cá nhân, đổi mật khẩu). |
| 3 | `chuyen_khoa` | Danh sách chuyên khoa Nhi | Chỉ đọc khi đặt lịch và xem kết quả khám. |
| 4 | `ho_so_bac_si` | Thông tin và lịch nghỉ bác sĩ | Chỉ đọc khi chọn bác sĩ và kiểm tra lịch nghỉ. |
| 5 | `buong_kham` | Danh sách phòng khám | Chỉ đọc trên lịch hẹn và kết quả khám. |
| 6 | `ho_so_benh_nhi` | Hồ sơ các bé đã khám xong | **Chỉ đọc** (xem danh sách bé đã khám xong; chọn nhanh khi đặt lịch; chỉ cập nhật gián tiếp thông tin người giám hộ khi phụ huynh sửa hồ sơ cá nhân). |
| 7 | `phieu_hen_kham` | Toàn bộ lịch hẹn khám | Đọc và ghi (đặt lịch, lưu tạm thông tin bé chưa khám, xem, đổi, hủy, nhắn ghi chú, quét vắng mặt). |
| 8 | `hang_doi_kham_benh` | Hàng đợi khám trong ngày | Đọc và ghi (tính trạng thái hiển thị, gỡ liên kết khi hủy hoặc đổi lịch). |
| 9 | `benh_an_dien_tu_emr` | Kết quả khám bệnh | Đọc và ghi (xem sinh hiệu, chẩn đoán, đơn thuốc, lịch tái khám; cập nhật ghi chú khách gửi thêm). |
| 10 | `danh_muc_dich_vu` | Danh sách dịch vụ và giá | Chỉ đọc trong Lịch sử khám và Hóa đơn gộp. |
| 11 | `chi_dinh_dich_vu` | Xét nghiệm, siêu âm đã làm | Chỉ đọc trong Lịch sử khám và Hóa đơn gộp. |
| 12 | `danh_muc_thuoc` | Danh sách thuốc và giá | Chỉ đọc trong đơn thuốc và chi tiết hóa đơn. |
| 13 | `don_thuoc_dien_tu` | Đơn thuốc từng lần khám | **Chỉ đọc** (xem danh sách đơn thuốc đã kê trong Lịch sử khám và Hóa đơn). |
| 14 | `chi_tiet_don_thuoc` | Từng loại thuốc trong đơn | **Chỉ đọc** (xem liều dùng, số lượng, thành tiền từng loại thuốc). |
| 15 | `hoa_don_vien_phi` | Hóa đơn tiền khám | **Chỉ đọc** (xem 3 khoản phí, tổng chi tiêu, mã chuyển khoản chờ đóng tiền và đính kèm khiếu nại; không tự ghi đổi trạng thái thanh toán). |
| 16 | `danh_gia_va_phan_hoi` | Đánh giá sao và Khiếu nại | Đọc và ghi (xem đánh giá đã duyệt, gửi đánh giá mới và gửi khiếu nại riêng tư). |
| 17 | `thong_bao` | Thông báo nhắc hẹn | Đọc và ghi (xem thông báo của mình, đánh dấu đã đọc, gửi báo Lễ tân và Quản lý). |
| 18 | `cau_hinh_he_thong` | Cài đặt chung và dữ liệu phụ | Đọc và ghi (đường dây nóng, tài khoản ngân hàng, thông tin bé lưu tạm trên phiếu hẹn, bộ đếm). |
| 19 | `cau_hinh_ca_kham` | Giờ mở cửa 3 buổi khám | Chỉ đọc giờ 3 buổi và độ dài khung giờ. |
| 20 | `lich_su_chat_ai` | Lịch sử hỏi đáp Trợ lý ảo | Đọc và ghi (lưu, xem và xóa lịch sử hỏi đáp triệu chứng). |

*(8 bảng còn lại chỉ dùng nội bộ cho nhân viên và quản trị phòng khám: `ca_truc_tuan_mau`, `kho_duoc_so_lo_han_dung`, `don_thuoc_mau`, `nhat_ky_xuat_huy_kho`, `vat_tu_y_te`, `dich_vu_vat_tu`, `chi_tiet_vat_tu_emr`, và `nhat_ky_phan_quyen`.)*

---

## PHẦN 7: CÁC RỦI RO ĐÃ XỬ LÝ TRONG THIẾT KẾ MỚI VÀ CÁC ĐIỂM CẦN LƯU Ý KHI LẬP TRÌNH

### 7.1. Năm vấn đề lớn của mã nguồn cũ đã được giải quyết gọn trong bản thiết kế mới

1. **Chấm dứt rủi ro khách tự bấm xác nhận thanh toán khống:** Bỏ hoàn toàn hàm `pay_invoice` phía Khách hàng; màn hình Lịch sử khám và Hóa đơn gộp chỉ hiện mã chuyển khoản ngân hàng cho lượt đang Chờ thanh toán, còn việc chốt Đã thanh toán giao cho Thu ngân hoặc hệ thống ngân hàng xác nhận.
2. **Chấm dứt việc đặt lịch nhanh tự tạo hồ sơ bé rác:** Thông tin bé nhập lúc đặt lịch được lưu tạm gắn với phiếu hẹn; chỉ khi bé thật sự đến khám và khám xong mới hiện sang mục Hồ sơ bệnh nhi ở chế độ chỉ xem, giúp hồ sơ y tế sạch và chính xác.
3. **Hết tình trạng lệch dữ liệu giữa trang Lịch sử khám và trang Hóa đơn:** Gộp hoàn toàn vào chung một màn hình duy nhất nên không còn cảnh một nơi hiện hóa đơn đã đóng, nơi khác lại hiện hóa đơn chờ đóng.
4. **Giải quyết trọn vẹn bài toán Quên mật khẩu không cần tin nhắn điện thoại:** Dùng xác minh chéo thông tin cá nhân (Số điện thoại, Họ tên, Ngày sinh và Số căn cước 12 số) kèm hướng dẫn chuyển về Lễ tân cho tài khoản mới chưa kịp bổ sung Ngày sinh và Số căn cước.
5. **Giảm mạnh số lượng biểu mẫu viết lặp:** Gỡ 6 biểu mẫu Thêm và Sửa hồ sơ bé lặp ở nhiều trang, giảm tổng số biểu mẫu trên giao diện từ 26 xuống còn 21 biểu mẫu.

### 7.2. Các điểm kỹ thuật vẫn cần xử lý khi bắt tay vào sửa mã nguồn

1. **Khóa chống đặt trùng giờ khi hai người bấm cùng lúc (Ưu tiên cao):** Khi sửa `createBookingGroup` và `reschedule`, cần đưa bước kiểm tra khung giờ trống vào bên trong giao dịch cơ sở dữ liệu có khóa dòng để tránh hai phụ huynh đặt đè vào chung một khung giờ của cùng một bác sĩ.
2. **Lưu bộ đếm nhập sai mật khẩu vào cơ sở dữ liệu (Ưu tiên cao):** Bộ đếm 5 lần sai khóa 5 phút cho cả Đăng nhập lẫn Quên mật khẩu cần lưu theo Số điện thoại trong cơ sở dữ liệu (hoặc `cau_hinh_he_thong`) thay vì chỉ lưu tạm trong phiên trình duyệt để tránh bị xóa phiên vượt qua giới hạn.
3. **Khóa cứng số điện thoại khi gửi Khiếu nại (Ưu tiên trung bình):** Trong `submit_complaint`, luôn lấy cứng số điện thoại từ tài khoản đang đăng nhập thay vì đọc từ dữ liệu gửi lên.
4. **Bật lại kiểm tra chứng chỉ an toàn trong `OpenAIClient.php` (Ưu tiên trung bình):** Đảm bảo đường truyền gọi dịch vụ Trợ lý ảo được xác minh chứng chỉ an toàn đầy đủ.
5. **Kiểm tra điều kiện đã từng khám mới được gửi Đánh giá sao và đồng bộ đủ 1 đến 5 sao:** Chặn tài khoản chưa từng khám gửi đánh giá hàng loạt, đồng thời đồng nhất mức 1 đến 5 sao giữa trang quản lý chung (`account.php`) và trang Đánh giá riêng (`feedback.php`).
6. **Tối ưu hiệu năng và hiển thị chia trang:** Viết lại truy vấn `InvoiceModel::find` để lọc thẳng 1 mã hóa đơn ngay trong câu lệnh thay vì tải hết toàn bộ hóa đơn phòng khám; sửa giao diện `home-appointments.php` để hiển thị thanh chuyển trang đã tính sẵn từ máy chủ; sửa lỗi lặp khóa chiều cao trong `getCustomerMedicalRecords`.
7. **Dọn sạch mã nguồn thừa khi triển khai:** Xóa hẳn `add_vaccine`, `booking_slots`, `payments.php`, `dashboard.php`, `customer_home.php` và các hàm đặt lịch 6 bước Trợ lý ảo để dự án gọn nhẹ, dễ bảo trì.
