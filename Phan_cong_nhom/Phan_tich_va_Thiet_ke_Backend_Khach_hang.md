# PHÂN TÍCH CHỨC NĂNG, BIỂU MẪU VÀ THIẾT KẾ PHẦN XỬ LÝ PHÍA MÁY CHỦ CHO VAI TRÒ KHÁCH HÀNG (CHU TRÌNH KHÁM BỆNH)

Dự án: Hệ thống Quản lý Phòng khám Nhi khoa KidCare  
Phạm vi kiểm tra: Toàn bộ chu trình khám bệnh của Khách hàng — từ lúc tạo tài khoản, đăng nhập, quản lý thông tin gia đình và các bé, đặt lịch khám, đi khám, xem kết quả và đơn thuốc, đóng tiền khám, đánh giá, gửi phản ánh cho đến nhận thông báo nhắc lịch. Các trang chỉ để xem thông tin giới thiệu (như Trang chủ, Giới thiệu, xem Dịch vụ, xem Đội ngũ bác sĩ, Liên hệ, tính liều thuốc tham khảo) đã được loại bỏ theo yêu cầu.  
Nguyên tắc thực hiện: Kiểm tra trực tiếp và bám sát 100 phần trăm mã nguồn hiện tại cùng 28 bảng dữ liệu trong tệp `database.sql`. Tài liệu này chỉ phân tích và mô tả thiết kế, không chỉnh sửa mã nguồn dự án và chưa viết mã nguồn triển khai.

---

## MỤC LỤC

1. Tóm tắt nhanh các con số chính của vai trò Khách hàng
2. Danh sách đầy đủ 27 chức năng trong chu trình khám bệnh của Khách hàng
3. Thống kê toàn bộ các biểu mẫu điền thông tin (15 loại biểu mẫu, 26 biểu mẫu trên màn hình)
4. Cách sắp xếp phần xử lý phía máy chủ
5. Danh sách và giải thích chi tiết 160 hàm xử lý phía máy chủ
   - Phần 5.1: Lớp 1 — Nhóm hàm đón yêu cầu từ màn hình (59 hàm)
   - Phần 5.2: Lớp 2 — Nhóm hàm xử lý công việc chính và đọc ghi dữ liệu (74 hàm)
   - Phần 5.3: Lớp 3 — Nhóm hàm kiểm tra dữ liệu, bảo mật và gọi Trợ lý ảo (27 hàm)
6. Danh sách 20 bảng dữ liệu mà vai trò Khách hàng có dùng tới
7. Các lỗi thực tế, điểm chưa khớp giữa màn hình và máy chủ, cùng rủi ro cần lưu ý

---

## PHẦN 1: TÓM TẮT NHANH CÁC CON SỐ CHÍNH CỦA VAI TRÒ KHÁCH HÀNG

Sau khi kiểm tra kỹ toàn bộ các màn hình và mã nguồn nằm trong chu trình khám bệnh của Khách hàng, các con số thực tế như sau:

- **Tổng số chức năng khách hàng trực tiếp nhìn thấy và sử dụng:** **27 chức năng**, chia theo đúng 4 chặng của một lần đi khám:
  - Chặng 1 — Tài khoản và đăng nhập: 4 chức năng.
  - Chặng 2 — Quản lý thông tin phụ huynh và hồ sơ các bé: 7 chức năng.
  - Chặng 3 — Đặt lịch và quản lý lịch hẹn khám: 9 chức năng.
  - Chặng 4 — Theo dõi khi đi khám, xem kết quả, đóng tiền và sau khám: 7 chức năng.
  *(Ngoài 27 chức năng trên, hệ thống còn có 1 hàm chạy ngầm cấp mã kiểm tra an toàn cho trình duyệt khi gửi dữ liệu để tránh bị trang web lạ giả mạo.)*
- **Số mục xem thông tin ngoài chu trình khám bệnh đã loại bỏ:** 8 mục (xem Trang chủ, xem Giới thiệu, xem Dịch vụ và Bảng giá, xem Đội ngũ bác sĩ công khai, tìm kiếm Bác sĩ trong khu vực khách hàng, trang Liên hệ chăm sóc khách hàng, Trợ lý ảo hỏi đáp vãng lai không đặt lịch, và công cụ tính liều hạ sốt tham khảo trên trình duyệt).
- **Số phần cũ, đường dẫn chuyển trang hoặc tính năng đã bỏ nhưng vẫn còn trong mã nguồn:** 6 mục (kèm 3 tệp màn hình cũ không còn mở lên và 1 hàm lấy lịch kiểu cũ).
- **Tổng số biểu mẫu điền thông tin:**
  - Nếu tính theo **từng loại biểu mẫu khác nhau** (gộp các biểu mẫu giống nhau đặt ở nhiều trang): **15 biểu mẫu** (14 biểu mẫu điền thông tin để gửi đi và 1 biểu mẫu chọn lọc lịch hẹn theo từng bé).
  - Nếu đếm **tất cả biểu mẫu đang đặt trên các màn hình** (kể cả chỗ bị lặp lại): **26 biểu mẫu** nằm trên 9 tệp giao diện.
- **Số chỗ bấm xác nhận nhanh không dùng khung biểu mẫu điền chữ:** 2 nhóm (bảng bấm xác nhận chuyển khoản thanh toán hóa đơn và nhóm nút bấm gửi lệnh trực tiếp như xóa hồ sơ bé, đánh dấu đã đọc thông báo).
- **Tổng số hàm xử lý phía máy chủ phục vụ chu trình khám bệnh của Khách hàng:** **160 hàm**, chia thành 3 lớp:
  - Lớp 1 — Đón yêu cầu từ màn hình và kiểm tra quyền truy cập: 59 hàm.
  - Lớp 2 — Xử lý công việc chính và đọc ghi cơ sở dữ liệu: 74 hàm.
  - Lớp 3 — Kiểm tra dữ liệu nhập vào, giữ an toàn mật khẩu và gọi Trợ lý ảo: 27 hàm.
- **Số bảng dữ liệu trong tệp `database.sql` mà Khách hàng có dùng tới:** **20 bảng trên tổng số 28 bảng** của cả phòng khám (8 bảng còn lại chỉ dùng cho kho thuốc, vật tư y tế, lịch trực mẫu và nhật ký nội bộ của nhân viên).

---

## PHẦN 2: DANH SÁCH ĐẦY ĐỦ 27 CHỨC NĂNG TRONG CHU TRÌNH KHÁM BỆNH CỦA KHÁCH HÀNG

### 2.1. Chặng 1 — Tài khoản và đăng nhập (4 chức năng)

1. **Đăng ký tài khoản mới:** Phụ huynh tạo tài khoản bằng số điện thoại 10 số và mật khẩu từ 6 đến 64 ký tự; có thể nhập sẵn thông tin của bé ngay lúc đăng ký. Nếu trước đó phụ huynh từng đặt lịch nhanh bằng số điện thoại này, hệ thống tự động gom lịch cũ và hồ sơ bé cũ vào tài khoản vừa tạo.
2. **Đăng nhập:** Vào hệ thống bằng số điện thoại (tự đổi đầu số quốc tế sang đầu số 0), thư điện tử hoặc tên đăng nhập kèm mật khẩu. Nếu nhập sai 5 lần liên tiếp sẽ bị tạm khóa đăng nhập trong 5 phút để tránh bị người khác dò mật khẩu.
3. **Xem hướng dẫn khi Quên mật khẩu:** Hiển thị hướng dẫn gọi điện cho phòng khám hoặc ra quầy lễ tân để nhân viên kiểm tra đúng chủ tài khoản rồi cấp lại mật khẩu (không cho tự đổi mật khẩu chỉ bằng số điện thoại để tránh lộ hồ sơ khám bệnh của trẻ).
4. **Đăng xuất:** Thoát khỏi tài khoản hiện tại, xóa thông tin đang đăng nhập trên trình duyệt và quay về trang chủ.

*(Lưu ý kỹ thuật: Ngoài 4 chức năng người dùng bấm trực tiếp ở trên, nhóm Xác thực còn có 1 hàm chạy ngầm cấp mã bảo vệ cho trình duyệt mỗi khi gửi dữ liệu để tránh yêu cầu giả mạo từ bên ngoài.)*

### 2.2. Chặng 2 — Quản lý thông tin phụ huynh và hồ sơ các bé (7 chức năng)

5. **Mở trang quản lý chung của Phụ huynh:** Màn hình chính gom 7 mục hay dùng nhất trên cùng một trang để phụ huynh bấm qua lại cho tiện, gồm: Đặt lịch, Lịch hẹn, Lịch sử khám, Hồ sơ bé, Hóa đơn, Đánh giá và Thông tin cá nhân.
6. **Sửa thông tin cá nhân phụ huynh:** Cho phép sửa họ tên, ngày sinh, giới tính, mối quan hệ với bé (bố, mẹ hoặc người giám hộ), số điện thoại phụ, số căn cước, thư điện tử và địa chỉ nhà. Khi lưu xong, hệ thống tự cập nhật theo sang toàn bộ hồ sơ các bé trong nhà.
7. **Đổi mật khẩu:** Cho phép tự đổi mật khẩu mới sau khi nhập đúng mật khẩu đang dùng, kiểm tra độ dài 6 đến 64 ký tự và không cho đặt mật khẩu mới giống hệt mật khẩu cũ.
8. **Xem danh sách hồ sơ các bé:** Hiển thị thông tin cơ bản của từng bé, tuổi hoặc tháng tuổi tự tính, mã định danh, lưu ý sức khỏe (dị ứng, bệnh nền), số lần đã đi khám, cùng cân nặng và chiều cao đo ở lần khám gần nhất (chỉ xem, không tự sửa).
9. **Thêm hồ sơ cho bé mới:** Tạo hồ sơ mới cho từng bé trong gia đình với thông tin cơ bản và ô lưu ý dị ứng, bệnh nền. Hệ thống không cho phụ huynh tự gõ cân nặng hay chiều cao (vì đây là số đo do nhân viên y tế nhập lúc khám), đồng thời kiểm tra để tránh tạo trùng hai hồ sơ giống tên và ngày sinh của cùng một bé.
10. **Sửa hồ sơ của bé:** Cho phép chỉnh lại thông tin cơ bản và lưu ý sức khỏe của bé thuộc tài khoản mình, giữ nguyên cân nặng và chiều cao ở chế độ chỉ đọc.
11. **Xóa hồ sơ của bé:** Chỉ cho xóa khi bé thuộc tài khoản của mình, chưa từng đi khám lần nào, chưa có hồ sơ khám bệnh và không có lịch hẹn nào sắp tới. Trước khi xóa, hệ thống gỡ tên bé khỏi các lịch đã hủy trước đó để phòng khám vẫn giữ được sổ theo dõi.

### 2.3. Chặng 3 — Đặt lịch và quản lý lịch hẹn khám (9 chức năng)

12. **Xem lịch trống theo 3 buổi (Sáng, Chiều, Tối):** Khi chọn ngày khám và bác sĩ, màn hình tự báo buổi nào còn nhận đặt, buổi nào đã khóa (vì đang khám hoặc đã hết giờ), khung giờ nào đã kín chỗ, bác sĩ nào đang nghỉ và tự xếp giờ nối tiếp nếu phụ huynh chọn từ hai bác sĩ trở lên.
13. **Đặt lịch khám nhanh (khi chưa đăng nhập):** Khách chưa có tài khoản vẫn điền thông tin bé, thông tin phụ huynh, chọn ngày giờ và chọn Khám thường hoặc chọn một đến nhiều bác sĩ khám nối tiếp nhau trong cùng một buổi. Hệ thống có kiểm tra chống gửi rác tự động, giới hạn tối đa 6 lần đặt trong 15 phút và hiện phiếu xác nhận ngay khi đặt xong.
14. **Đặt lịch khám (khi đã đăng nhập):** Chọn nhanh bé từ danh sách đã lưu (hoặc vẫn cho đặt trước nếu chưa kịp tạo hồ sơ bé), chọn ngày giờ, chọn Khám thường, chọn đích danh một đến nhiều bác sĩ, hoặc đặt Tái khám. Nếu phụ huynh đã từng khám và bé đang có một lịch hẹn sắp tới chưa đi khám, màn hình sẽ hỏi phụ huynh muốn đổi sang lịch mới hay giữ lịch cũ.
15. **Đặt lịch qua khung trò chuyện Trợ lý ảo (6 bước):** Phụ huynh đã đăng nhập có thể nhắn hỏi triệu chứng của bé rồi bấm để trợ lý hỏi lần lượt 6 bước (chọn bé, nhập triệu chứng, chọn bác sĩ, chọn ngày, chọn giờ, xác nhận) để tự tạo lịch hẹn. Có thể nhắn chữ hủy hoặc dừng bất cứ lúc nào và có thể xóa sạch lịch sử trò chuyện.
16. **Xem và lọc danh sách lịch hẹn:** Xem toàn bộ lịch hẹn của các bé đang ở bước nào (mới đặt, chưa đến, đang chờ khám, đang khám, chờ đóng tiền, đã đóng tiền, đã hủy, đã hủy lượt hay vắng mặt). Trang lịch hẹn riêng có chia 3 nhóm rõ ràng và có ô chọn lọc xem riêng từng bé.
17. **Xem danh sách lịch tái khám:** Xem gộp tất cả các ngày bác sĩ đã hẹn đưa bé đi khám lại sau lần khám trước hoặc lịch tái khám nhân viên đã tạo sẵn (chỉ hiện sau khi đã đóng xong tiền khám lần trước).
18. **Đổi ngày và giờ khám:** Phụ huynh tự dời lịch sang ngày giờ khác nếu còn trước giờ hẹn ít nhất 60 phút và chưa báo có mặt ở quầy lễ tân (không cho tự đổi sang bác sĩ khác). Nếu lịch có nhiều bác sĩ, hệ thống tự dời nối tiếp cả nhóm và báo cho quầy lễ tân biết.
19. **Hủy lịch khám:** Phụ huynh tự hủy lịch khi còn trước giờ hẹn ít nhất 60 phút và chưa tiếp nhận tại quầy; bắt buộc chọn hoặc viết lý do hủy. Hệ thống hủy cả nhóm nếu đặt nhiều bác sĩ, trả lại giờ trống và báo về quầy lễ tân.
20. **Nhắn thêm dặn dò cho bác sĩ và lễ tân:** Viết thêm lưu ý về tình trạng của bé trước giờ đi khám (khi còn ít nhất 60 phút và chưa tiếp nhận); hệ thống tự nối thêm mốc giờ để không bị lặp chữ, đồng bộ sang cả nhóm lịch và gửi thông báo riêng cho lễ tân.

### 2.4. Chặng 4 — Theo dõi khi đi khám, xem kết quả, đóng tiền và sau khám (7 chức năng)

21. **Tự cập nhật trạng thái lịch hẹn khi đang đi khám:** Trình duyệt tự kiểm tra định kỳ xem phòng khám có cập nhật gì mới cho lịch hẹn, hồ sơ bé hay thông tin phụ huynh không để tự làm mới màn hình; đồng thời máy chủ tự quét các lịch quá giờ mà không đến để chuyển sang trạng thái Vắng mặt.
22. **Xem lại lịch sử khám và đơn thuốc:** Xem danh sách tất cả các lần bé đã đi khám xong; bấm vào từng lần sẽ thấy chỉ số đo (cân nặng, chiều cao, nhiệt độ, độ bão hòa oxy trong máu), triệu chứng, kết luận của bác sĩ, kết quả xét nghiệm hoặc siêu âm, danh sách thuốc đã kê và lời dặn dò.
23. **Xem danh sách hóa đơn và tổng tiền đã chi:** Tính tổng số tiền gia đình đã thanh toán (đã trừ khoản hoàn tiền nếu có), hiển thị chi tiết từng hóa đơn tách rõ 3 phần: tiền khám, tiền xét nghiệm hoặc dịch vụ và tiền từng loại thuốc.
24. **Thanh toán hóa đơn bằng chuyển khoản ngân hàng:** Trên trang hóa đơn riêng, với các hóa đơn đang chờ đóng tiền, phụ huynh mở bảng mã chuyển khoản ngân hàng đúng số tiền và bấm nút xác nhận thanh toán để chuyển hóa đơn sang Đã thanh toán, báo quầy thuốc chuẩn bị cấp thuốc và tự tạo lịch tái khám nếu bác sĩ có hẹn.
25. **Đánh giá bác sĩ và chất lượng khám:** Chọn bác sĩ hoặc chất lượng chung của phòng khám, chấm số sao và viết nhận xét sau khi khám; đánh giá mới gửi lên sẽ chờ quản lý duyệt rồi mới hiện ra ngoài.
26. **Gửi phản ánh hoặc khiếu nại riêng tư:** Trên trang đánh giá và khiếu nại riêng, phụ huynh chọn chủ đề cần phản ánh, có thể chọn kèm một hóa đơn của mình để hệ thống tự lấy số tiền đối chiếu, gửi riêng cho quản lý giải quyết và xem lại câu trả lời phản hồi.
27. **Xem và đánh dấu đã đọc thông báo:** Xem toàn bộ thông báo nhắc lịch khám, báo kết quả, báo đóng tiền dành riêng cho mình (không bị lẫn thông báo nội bộ của nhân viên), có nút bấm đi nhanh tới mục liên quan, hỗ trợ bấm đánh dấu đã đọc từng tin hoặc đọc tất cả.

### 2.5. Các trang lẻ đang chạy song song, đường dẫn chuyển trang và phần cũ

- **Bảy trang lẻ thuộc chu trình khám bệnh đang chạy song song với trang quản lý chung của Phụ huynh:**
  - Trang đặt lịch riêng (`app/views/customer/booking.php`).
  - Trang quản lý lịch hẹn chi tiết (`app/views/customer/home-appointments.php`) — có thêm ô lọc theo bé và tự cập nhật khi phòng khám đổi trạng thái.
  - Trang quản lý hồ sơ bé riêng (`app/views/customer/children.php`).
  - Trang hóa đơn và thanh toán (`app/views/customer/payments.php`) — có thêm danh sách hóa đơn chờ đóng tiền và bảng bấm xác nhận chuyển khoản ngân hàng.
  - Trang đánh giá và hòm thư khiếu nại (`app/views/customer/feedback.php`) — có đủ mức từ 1 đến 5 sao, có biểu mẫu khiếu nại riêng tư và hiện lịch sử đánh giá cùng khiếu nại.
  - Trang thông báo nhắc hẹn (`app/views/customer/home-notifications.php`).
  - Trang Trợ lý ảo và đặt lịch tự động toàn màn hình (`app/views/customer/ai-assistant.php`).
- **Năm đường dẫn chỉ dùng để chuyển sang trang khác (không có màn hình riêng):**
  - Đường dẫn mặc định và đường dẫn bảng điều khiển cũ đều tự mở sang trang quản lý chung của Phụ huynh.
  - Đường dẫn lịch hẹn ngắn tự chuyển sang trang lịch hẹn chi tiết.
  - Đường dẫn thông báo ngắn tự chuyển sang trang thông báo chi tiết.
  - Đường dẫn sổ khám bệnh cũ tự chuyển về trang quản lý chung (thẻ Đặt lịch).
- **Ba tệp màn hình cũ không còn được mở lên nữa:**
  - `app/views/customer/dashboard.php`
  - `app/views/home/customer_home.php`
  - `app/views/customer/medical-records.php`
- **Một đường dẫn lấy khung giờ kiểu cũ vẫn còn song song:** Hàm `booking_slots` (trả danh sách giờ dạng phẳng) vẫn còn song song với hàm lấy lịch 3 buổi mới (`slots_schedule`).
- **Một tính năng đã bỏ nhưng vẫn còn hàm trên máy chủ:** Chức năng thêm mũi tiêm vào Sổ tiêm chủng (`add_vaccine`) đã xóa khỏi màn hình; nếu gọi thẳng vào máy chủ sẽ luôn báo đã ngừng áp dụng.

### 2.6. Danh sách 8 mục ngoài chu trình khám bệnh đã được loại bỏ theo yêu cầu

1. Xem Trang chủ giới thiệu tổng quan (`HomeController::index`).
2. Xem trang Giới thiệu phòng khám (`HomeController::about`).
3. Xem và lọc trang Dịch vụ cùng Bảng giá công khai (`HomeController::services`).
4. Xem trang Đội ngũ Bác sĩ công khai (`HomeController::doctors`).
5. Xem và tìm kiếm Đội ngũ Bác sĩ trong khu vực Khách hàng (`CustomerController::home_doctors`).
6. Xem trang Liên hệ và gửi tin nhắn Chăm sóc khách hàng (`HomeController::contact` và `HomeController::contact_submit`).
7. Trợ lý ảo hỏi đáp vãng lai cho khách chưa đăng nhập không có quy trình đặt lịch (`HomeController::guest_ai_chat`).
8. Công cụ tính liều thuốc hạ sốt tham khảo chạy trực tiếp trên trình duyệt.

---

## PHẦN 3: THỐNG KÊ TOÀN BỘ CÁC BIỂU MẪU ĐIỀN THÔNG TIN

### 3.1. Tính theo từng loại biểu mẫu khác nhau: 15 biểu mẫu

| Số thứ tự | Tên biểu mẫu | Dùng để làm gì và gửi về đâu | Các ô thông tin khách cần điền hoặc chọn | Xuất hiện ở mấy chỗ |
| :-: | :--- | :--- | :--- | :-: |
| 1 | **Biểu mẫu Đăng nhập** | Vào tài khoản (`login`) | Mã bảo vệ trang, Số điện thoại hoặc thư điện tử, Mật khẩu. | 1 |
| 2 | **Biểu mẫu Đăng ký tài khoản** | Tạo tài khoản phụ huynh mới (`register`) | Mã bảo vệ trang, Họ tên phụ huynh, Số điện thoại, Ngày sinh, Giới tính, Thư điện tử, Mật khẩu, Nhập lại mật khẩu, và thông tin bé ban đầu tùy chọn (Tên bé, Ngày sinh bé, Giới tính bé). | 1 |
| 3 | **Biểu mẫu Đặt lịch nhanh (chưa đăng nhập)** | Đặt lịch không cần tạo tài khoản (`guest_booking`) | Ô ẩn chống gửi rác, Tên bé, Ngày sinh bé, Giới tính bé, Mã định danh bé, Tên phụ huynh, Số điện thoại, Ngày khám, Giờ khám, Chọn bác sĩ (tùy chọn), Ghi chú. | 1 |
| 4 | **Biểu mẫu Đặt lịch khám (đã đăng nhập)** | Đặt lịch khi đã vào tài khoản (`booking_submit`) | Hình thức khám (tự chọn theo điều kiện), Chọn bé, Ngày khám, Giờ khám, Chọn bác sĩ (tùy chọn), Ghi chú. | 3 |
| 5 | **Biểu mẫu Thêm hồ sơ bé** | Tạo hồ sơ cho bé mới (`add_child`) | Tên bé, Ngày sinh, Giới tính, Mã định danh hoặc giấy khai sinh (tùy chọn), Lưu ý dị ứng hoặc bệnh nền (tùy chọn). | 4 |
| 6 | **Biểu mẫu Sửa hồ sơ bé** | Chỉnh thông tin của bé (`update_child`) | Mã bé (ẩn), Tên bé, Ngày sinh, Giới tính, Mã định danh, Lưu ý sức khỏe. | 2 |
| 7 | **Biểu mẫu Đổi lịch hẹn** | Dời ngày giờ khám (`reschedule_appointment`) | Mã lịch hẹn (ẩn), Ngày khám mới, Giờ khám mới, Ghi chú gửi bác sĩ (tùy chọn). | 2 |
| 8 | **Biểu mẫu Hủy lịch hẹn** | Hủy lịch đã đặt (`cancel_appointment`) | Mã lịch hẹn (ẩn), Lý do hủy lịch (bắt buộc, có nút gợi ý bấm nhanh). | 2 |
| 9 | **Biểu mẫu Nhắn thêm ghi chú lịch hẹn** | Gửi thêm dặn dò trước giờ khám (`update_booking_note`) | Mã lịch hẹn (ẩn), Nội dung dặn dò gửi bác sĩ và lễ tân. | 2 |
| 10 | **Biểu mẫu Sửa thông tin phụ huynh** | Cập nhật hồ sơ cá nhân (`update_account`) | Họ tên, Ngày sinh, Giới tính, Quan hệ với bé, Số điện thoại phụ, Số căn cước 12 số, Thư điện tử, Địa chỉ nhà. | 1 |
| 11 | **Biểu mẫu Đổi mật khẩu** | Đổi mật khẩu đăng nhập (`change_password`) | Mật khẩu đang dùng, Mật khẩu mới, Nhập lại mật khẩu mới. | 1 |
| 12 | **Biểu mẫu Gửi đánh giá** | Chấm sao sau khi khám (`submit_feedback`) | Chọn bác sĩ hoặc chất lượng chung, Chọn số sao, Viết nhận xét. | 2 |
| 13 | **Biểu mẫu Gửi phản ánh và khiếu nại** | Gửi góp ý riêng cho quản lý (`submit_complaint`) | Chủ đề phản ánh, Chọn hóa đơn liên quan (tùy chọn), Nội dung chi tiết. | 1 |
| 14 | **Biểu mẫu Nhắn tin với Trợ lý ảo** | Hỏi triệu chứng và đặt lịch qua 6 bước (`ai_chat`) | Ô nhập câu hỏi hoặc câu trả lời theo từng bước đặt lịch tự động. | 2 |
| 15 | **Biểu mẫu Lọc lịch hẹn theo bé** | Chỉ xem lịch của một bé (`home_appointments`) | Ô chọn "Tất cả các bé" hoặc chọn tên một bé cụ thể. | 1 |

Tổng cộng: **15 loại biểu mẫu khác nhau** (14 biểu mẫu gửi thông tin đi xử lý và 1 biểu mẫu lọc danh sách), tương ứng với **26 biểu mẫu thực tế** đang đặt trên 9 tệp màn hình.

### 3.2. Bảng đối chiếu đầy đủ 26 biểu mẫu thực tế trên 9 tệp màn hình

| Số thứ tự | Thuộc loại biểu mẫu | Tệp màn hình | Dòng | Tên định danh trên trang | Cách gửi đi |
| :-: | :--- | :--- | :-: | :--- | :--- |
| 1 | Biểu mẫu 1: Đăng nhập | `app/views/auth/login.php` | Dòng 69 | `auth-form-login` | Gửi tải lại trang |
| 2 | Biểu mẫu 2: Đăng ký | `app/views/auth/login.php` | Dòng 94 | `auth-form-register` | Gửi tải lại trang |
| 3 | Biểu mẫu 4: Đặt lịch (đã đăng nhập) | `app/views/home/index.php` | Dòng 208 | `kc-home-customer-booking-form` | Gửi ngầm không tải lại trang |
| 4 | Biểu mẫu 3: Đặt lịch (chưa đăng nhập) | `app/views/home/index.php` | Dòng 331 | `kc-guest-booking-form` | Gửi ngầm không tải lại trang |
| 5 | Biểu mẫu 5: Thêm hồ sơ bé | `app/views/home/index.php` | Dòng 432 | `kc-home-add-child-form` | Hộp thoại, gửi ngầm |
| 6 | Biểu mẫu 4: Đặt lịch (đã đăng nhập) | `app/views/customer/account.php` | Dòng 116 | `prof-booking-form` | Gửi ngầm không tải lại trang |
| 7 | Biểu mẫu 12: Đánh giá | `app/views/customer/account.php` | Dòng 443 | `prof-feedback-form` | Gửi ngầm không tải lại trang |
| 8 | Biểu mẫu 10: Sửa thông tin phụ huynh | `app/views/customer/account.php` | Dòng 480 | `form-update-account` | Gửi ngầm không tải lại trang |
| 9 | Biểu mẫu 11: Đổi mật khẩu | `app/views/customer/account.php` | Dòng 534 | `form-change-password` | Gửi ngầm không tải lại trang |
| 10 | Biểu mẫu 5: Thêm hồ sơ bé | `app/views/customer/account.php` | Dòng 590 | `prof-quick-child-form` | Hộp thoại, gửi ngầm |
| 11 | Biểu mẫu 6: Sửa hồ sơ bé | `app/views/customer/account.php` | Dòng 613 | `prof-edit-child-form` | Hộp thoại, gửi ngầm |
| 12 | Biểu mẫu 7: Đổi lịch hẹn | `app/views/customer/account.php` | Dòng 638 | `prof-resched-form` | Hộp thoại, gửi ngầm |
| 13 | Biểu mẫu 8: Hủy lịch hẹn | `app/views/customer/account.php` | Dòng 657 | `prof-cancel-form` | Hộp thoại, gửi ngầm |
| 14 | Biểu mẫu 9: Ghi chú lịch hẹn | `app/views/customer/account.php` | Dòng 683 | `prof-note-form` | Hộp thoại, gửi ngầm |
| 15 | Biểu mẫu 14: Nhắn tin Trợ lý ảo | `app/views/customer/ai-assistant.php` | Dòng 46 | `full-ai-form` | Gửi ngầm không tải lại trang |
| 16 | Biểu mẫu 4: Đặt lịch (đã đăng nhập) | `app/views/customer/booking.php` | Dòng 18 | `kc-cust-booking-form` | Gửi ngầm không tải lại trang |
| 17 | Biểu mẫu 5: Thêm hồ sơ bé | `app/views/customer/booking.php` | Dòng 164 | `cust-book-add-child-form` | Hộp thoại, gửi ngầm |
| 18 | Biểu mẫu 5: Thêm hồ sơ bé | `app/views/customer/children.php` | Dòng 83 | `form-add-child` | Hộp thoại, gửi ngầm |
| 19 | Biểu mẫu 6: Sửa hồ sơ bé | `app/views/customer/children.php` | Dòng 120 | `form-edit-child` | Hộp thoại, gửi ngầm |
| 20 | Biểu mẫu 12: Đánh giá | `app/views/customer/feedback.php` | Dòng 23 | `form-cust-feedback` | Gửi ngầm không tải lại trang |
| 21 | Biểu mẫu 13: Phản ánh và khiếu nại | `app/views/customer/feedback.php` | Dòng 52 | `form-cust-complaint` | Gửi ngầm không tải lại trang |
| 22 | Biểu mẫu 15: Lọc lịch hẹn theo bé | `app/views/customer/home-appointments.php` | Dòng 34 | Không đặt tên định danh | Tự gửi khi đổi lựa chọn |
| 23 | Biểu mẫu 7: Đổi lịch hẹn | `app/views/customer/home-appointments.php` | Dòng 120 | `reschedule-form` | Hộp thoại, gửi ngầm |
| 24 | Biểu mẫu 8: Hủy lịch hẹn | `app/views/customer/home-appointments.php` | Dòng 152 | `cancel-appt-form` | Hộp thoại, gửi ngầm |
| 25 | Biểu mẫu 9: Ghi chú lịch hẹn | `app/views/customer/home-appointments.php` | Dòng 182 | `cust-note-form` | Hộp thoại, gửi ngầm |
| 26 | Biểu mẫu 14: Nhắn tin Trợ lý ảo (khi đã đăng nhập) | `app/views/partials/ai_widget.php` | Dòng 57 | `kc-ai-form` | Gửi ngầm không tải lại trang |

### 3.3. Hai nhóm bấm xác nhận nhanh không dùng khung biểu mẫu điền chữ

1. **Bảng xác nhận thanh toán bằng chuyển khoản ngân hàng** (tại `app/views/customer/payments.php`, dòng 103 đến 122): Chỉ có mã chuyển khoản và nút bấm xác nhận gửi thẳng lệnh lên máy chủ để đánh dấu đã đóng tiền.
2. **Các nút bấm gửi lệnh trực tiếp:** Nút xóa hồ sơ bé, nút đánh dấu đã đọc một tin hoặc tất cả thông báo, nút bắt đầu đặt lịch qua Trợ lý ảo, nút xóa lịch sử trò chuyện, hộp thoại bấm đồng ý đổi lịch khi bé bị trùng lịch, và thẻ Quên mật khẩu (chỉ là khung chữ hướng dẫn, không có ô điền).

---

## PHẦN 4: CÁCH SẮP XẾP PHẦN XỬ LÝ PHÍA MÁY CHỦ

### 4.1. Đường đi của một yêu cầu khi khách bấm nút trên màn hình

Mỗi khi phụ huynh bấm mở trang hoặc bấm nút gửi biểu mẫu, yêu cầu luôn đi qua đúng 4 bước gọn gàng:

1. **Cửa vào chung (`index.php`):**
   - Khởi động phiên đăng nhập, nạp cài đặt chung của phòng khám và chuẩn bị sẵn mã bảo vệ trang.
   - Xem khách đang muốn vào mục nào, lọc sạch ký tự lạ rồi chuyển đúng về bộ điều khiển phụ trách (Xác thực, Đặt lịch nhanh hoặc Khu vực Phụ huynh).
2. **Lớp 1 — Bộ điều khiển đón yêu cầu (59 hàm):**
   - Với mọi thao tác trong khu vực Phụ huynh (`CustomerController`), hệ thống luôn kiểm tra trước 2 điều kiện: đã đăng nhập đúng tài khoản Phụ huynh chưa, và thao tác gửi dữ liệu có kèm đúng mã bảo vệ trang hay không. Nếu thiếu sẽ chặn ngay.
   - Kiểm tra đúng chủ sở hữu (đảm bảo phụ huynh chỉ sửa hoặc xóa hồ sơ bé, lịch hẹn, hóa đơn và thông báo của chính nhà mình) rồi giao việc cho Lớp 2.
3. **Lớp 2 — Xử lý công việc chính và đọc ghi dữ liệu (74 hàm):**
   - Chứa toàn bộ quy định khám bệnh của phòng khám: chia giờ theo 3 buổi (Sáng, Chiều, Tối), khóa buổi đang khám, xếp giờ nối tiếp nhiều bác sĩ, kiểm tra trùng lịch của bé, lưu lịch khám trọn gói (nếu lỗi giữa chừng sẽ hủy toàn bộ để không bị lưu dở dang), quản lý hồ sơ bé, hóa đơn, kết quả khám, đánh giá, khiếu nại và gửi thông báo.
4. **Lớp 3 — Các hàm kiểm tra dữ liệu và tiện ích dùng chung (27 hàm):**
   - Làm sạch số điện thoại, kiểm tra họ tên, thư điện tử, số căn cước, ngày sinh của bé, tự tính tuổi hiển thị, kiểm tra và mã hóa mật khẩu, đếm số lần nhập sai mật khẩu, chia trang danh sách, đóng gói kết quả trả về màn hình và gọi dịch vụ Trợ lý ảo.

### 4.2. Cách máy chủ trả kết quả về màn hình

Mọi thao tác gửi ngầm đều dùng chung hàm đóng gói (`jsonResponse` và `apiResponse` trong `app/config/config.php`) để màn hình luôn nhận được bộ thông tin đồng nhất gồm:
- **Báo thành công hay thất bại** (luôn có cả khóa tiếng Anh `success` và tiếng Việt `thanh_cong`).
- **Mã tình huống cụ thể** giúp màn hình biết phải làm gì tiếp (ví dụ: chưa đăng nhập, dữ liệu nhập sai, đặt quá nhiều lần, tài khoản bị khóa, bé bị trùng lịch để hiện hộp thoại hỏi đổi lịch, lịch đã quá giờ đổi hoặc hủy).
- **Câu thông báo tiếng Việt rõ ràng** để hiện thẳng lên cho phụ huynh đọc.
- **Chi tiết lỗi theo từng ô nhập** để báo đỏ đúng ô phụ huynh gõ sai.
- **Dữ liệu đi kèm** như phiếu hẹn vừa tạo, thông tin bé, bảng giờ trống 3 buổi hoặc câu trả lời của Trợ lý ảo.

---

## PHẦN 5: DANH SÁCH VÀ GIẢI THÍCH CHI TIẾT 160 HÀM XỬ LÝ PHÍA MÁY CHỦ

### 5.1. Lớp 1 — Nhóm hàm đón yêu cầu từ màn hình (59 hàm)

#### Nhóm 5.1.1: Bộ điều khiển Đăng nhập và Đăng ký — Tệp `app/controllers/AuthController.php` (8 hàm)

1. **Mở màn hình đăng nhập mặc định** (`index`) — Chuyển thẳng sang hàm `login` để hiện trang đăng nhập.
2. **Xử lý Đăng nhập** (`login`)
   - **Tác dụng:** Mở trang đăng nhập khi khách mới vào, và kiểm tra tài khoản cùng mật khẩu khi khách bấm nút đăng nhập.
   - **Cách hoạt động:** Kiểm tra mã bảo vệ trang và không cho để trống tài khoản hay mật khẩu. Kiểm tra xem tài khoản này có đang bị khóa tạm 5 phút do nhập sai 5 lần liên tiếp không. Nếu đúng mật khẩu thì xóa bộ đếm sai, tạo phiên đăng nhập mới và đưa phụ huynh vào trang chủ. Nếu tài khoản bị quản lý khóa thì báo rõ lý do. Nếu sai mật khẩu thì cộng thêm 1 lần sai (đủ 5 lần sẽ khóa 5 phút, chưa đủ sẽ báo còn mấy lần thử).
   - **Bảng dữ liệu liên quan:** Đọc `nguoi_dung`, `vai_tro`, `ho_so_bac_si`, `chuyen_khoa`, `ho_so_benh_nhi`, `cau_hinh_he_thong`.
3. **Xử lý Đăng ký tài khoản Phụ huynh** (`register`)
   - **Tác dụng:** Tạo tài khoản mới cho phụ huynh, tự đăng nhập luôn và đưa thẳng vào mục Đặt lịch.
   - **Cách hoạt động:** Kiểm tra mã bảo vệ trang rồi giao toàn bộ thông tin phụ huynh và thông tin bé (nếu có nhập) cho lớp xử lý đăng ký. Nếu số điện thoại đã có tài khoản từ trước, tự chuyển sang thẻ Đăng nhập kèm sẵn số điện thoại đó; nếu lỗi nhập liệu khác thì giữ nguyên ở thẻ Đăng ký và báo rõ lỗi.
   - **Bảng dữ liệu liên quan:** Đọc và ghi `nguoi_dung`, `ho_so_benh_nhi`, `phieu_hen_kham`, `cau_hinh_he_thong`.
4. **Xử lý mục Quên mật khẩu** (`forgot_password`)
   - **Tác dụng:** Đọc số điện thoại đường dây nóng của phòng khám trong bảng `cau_hinh_he_thong` rồi chuyển về thẻ Quên mật khẩu kèm lời hướng dẫn gọi điện hoặc ra quầy lễ tân xác minh để được cấp lại mật khẩu.
5. **Cấp mã bảo vệ trang cho trình duyệt** (`csrf_token`) — Lấy hoặc tạo mã ngẫu nhiên của phiên đang mở rồi gửi về cho trình duyệt dùng khi gửi các biểu mẫu ngầm.
6. **Xử lý Đăng xuất** (`logout`) — Xóa sạch thông tin đăng nhập hiện tại, hủy thẻ lưu phiên trên trình duyệt rồi đưa về trang chủ.
7. **Hàm nội bộ lưu thông tin sau khi đăng nhập thành công** (`establishSession`) — Đổi mã phiên mới để chống bị lấy cắp phiên, lưu vai trò và thông tin cơ bản (mã tài khoản, họ tên, số điện thoại, thư điện tử) vào bộ nhớ phiên.
8. **Hàm nội bộ chuyển hướng kèm câu thông báo** (`redirectAuth`) — Ghép sẵn đường dẫn quay về đúng thẻ Đăng nhập, Đăng ký hoặc Quên mật khẩu kèm câu báo lỗi.

---

#### Nhóm 5.1.2: Bộ điều khiển Đặt lịch nhanh cho Khách chưa đăng nhập — Tệp `app/controllers/HomeController.php` (2 hàm)

*(Đã loại trừ 7 hàm hiển thị trang thông tin công khai và hỏi đáp vãng lai gồm `index`, `about`, `services`, `doctors`, `contact`, `contact_submit` và `guest_ai_chat`.)*

9. **Lấy bảng lịch trống 3 buổi công khai** (`slots_schedule`)
   - **Tác dụng:** Trả về toàn bộ lịch 3 buổi (Sáng, Chiều, Tối), buổi nào đang khóa, khung giờ nào còn trống và bác sĩ nào còn trống theo ngày khách chọn.
   - **Bảng dữ liệu liên quan:** Đọc `cau_hinh_ca_kham`, `cau_hinh_he_thong`, `ho_so_bac_si`, `phieu_hen_kham`, `chuyen_khoa`.
10. **Đặt lịch khám nhanh cho khách chưa đăng nhập** (`guest_booking`)
    - **Tác dụng:** Tạo phiếu hẹn khám ngay cho phụ huynh chưa có tài khoản, hỗ trợ cả Khám thường lẫn chọn một đến nhiều bác sĩ khám nối tiếp trong cùng một buổi.
    - **Cách hoạt động:** Kiểm tra mã bảo vệ trang; kiểm tra ô ẩn chống gửi rác tự động; kiểm tra từng ô nhập (tên phụ huynh, số điện thoại 10 số, tên bé, ngày sinh bé dưới 18 tuổi, giới tính, ngày khám, giờ khám); kiểm tra giới hạn tối đa 6 lần đặt trong 15 phút; kiểm tra số điện thoại có bị khóa quyền đặt lịch không. Sau đó gọi tạo phiếu hẹn, cộng thêm 1 lượt vào bộ đếm tần suất và gửi lại thông tin phiếu xác nhận cho màn hình.
    - **Bảng dữ liệu liên quan:** Đọc và ghi `cau_hinh_he_thong`, `ho_so_benh_nhi`, `phieu_hen_kham`, `thong_bao`; đọc `nguoi_dung`.

---

#### Nhóm 5.1.3: Bộ điều khiển Khu vực Phụ huynh đã đăng nhập — Tệp `app/controllers/CustomerController.php` (49 hàm)

*(Đã loại trừ 1 hàm xem và tìm kiếm đội ngũ bác sĩ thuần túy `home_doctors`.)*

##### Nhóm con 1: Hàm bảo vệ đầu vào và các hàm phụ trợ bên trong (15 hàm)

11. **Hàm kiểm tra quyền truy cập cho toàn bộ khu vực Phụ huynh** (`__construct`) — Tự động chạy trước mọi thao tác để chắc chắn người đang dùng đã đăng nhập đúng vai trò Khách hàng, có số điện thoại hợp lệ và gửi đúng mã bảo vệ trang khi bấm gửi dữ liệu.
12. **Lấy số điện thoại phụ huynh đang đăng nhập** (`phone`) — Trả về số điện thoại hiện tại để làm căn cứ kiểm tra đúng chủ hồ sơ.
13. **Tạo khóa lưu lịch sử trò chuyện Trợ lý ảo** (`aiSessionKey`) — Ghép số điện thoại phụ huynh thành mã riêng để lịch sử trò chuyện của nhà này không bị lẫn với nhà khác.
14. **Lấy tiêu đề tiếng Việt của từng trang** (`getPageTitle`) — Trả về tên trang đẹp mắt như Tài khoản Phụ huynh, Hồ sơ Bệnh nhi, Hóa đơn và Thanh toán, Trợ lý Nhi khoa, Đánh giá và Khiếu nại.
15. **Đổi ngày sang kiểu Việt Nam** (`toVnDate`) — Chuyển ngày lưu trên máy chủ sang kiểu ngày/tháng/năm dễ đọc.
16. **Kiểm tra bé có đúng thuộc tài khoản phụ huynh đang đăng nhập không** (`ownsChild`) — Chặn việc phụ huynh này sửa hoặc xóa nhầm hồ sơ bé của người khác.
17. **Phân loại biểu tượng và nút bấm cho từng thông báo** (`deriveNotifMeta`) — Đọc nội dung thông báo để tự gắn nhóm (lịch hẹn, xét nghiệm, thanh toán, đơn thuốc, hệ thống), màu sắc và đường dẫn bấm đi tới đúng trang.
18. **Tạo câu trả lời Trợ lý ảo cho Phụ huynh** (`aiReply`) — Ưu tiên trả lời nhanh theo kịch bản có sẵn; nếu câu hỏi mới chưa có sẵn và phòng khám đã gắn khóa trí tuệ nhân tạo thì gửi kèm lịch sử trò chuyện để lấy câu trả lời tư vấn thân thiện (luôn nhắc chỉ mang tính tham khảo, không thay thế bác sĩ).
19. **Trả lời Trợ lý ảo theo kịch bản có sẵn** (`aiReplyRuleBased`) — Đổi câu hỏi sang chữ không dấu để bắt nhanh các chủ đề hay hỏi (giờ mở cửa 3 buổi, sốt cao, ho khò khè, tiêu chảy hoặc nôn đau bụng, cách đặt lịch) và gửi kèm 2 nút gợi ý đặt lịch.
20. **Đọc ngày khám trong tin nhắn tự nhiên** (`parseAiDate`) — Hiểu các câu như "hôm nay", "ngày mai", "mai" hoặc kiểu viết ngày/tháng/năm và kiểm tra ngày đó có thật trên lịch không.
21. **Đọc giờ khám trong tin nhắn tự nhiên** (`parseAiTime`) — Hiểu các kiểu nhắn như "8h", "14h", "18 giờ", "14h30", "14:00" và đổi về đúng kiểu giờ phút chuẩn.
22. **Gom cả nhóm lịch nhiều bác sĩ để loại trừ khi đổi lịch** (`lay_thong_tin_nhom_de_loai_tru`) — Khi phụ huynh bấm đổi lịch cho một phiếu nằm trong nhóm đặt nhiều bác sĩ, hàm gom toàn bộ các phiếu cùng nhóm để khi kiểm tra giờ trống không bị tính nhầm là đang bận bởi chính lịch cũ của mình.
23. **Lấy đủ tất cả các phiếu trong cùng một nhóm đặt nhiều bác sĩ** (`lay_tat_ca_chan_lich_trong_nhom`) — Đọc bảng `phieu_hen_kham` lấy đủ các phiếu chưa hủy trong cùng nhóm theo thứ tự giờ để hiện đầy đủ trên bảng xác nhận.
24. **Gộp ghi chú dặn dò của phụ huynh chống lặp chữ** (`gop_ghi_chu_khach_hang_thong_minh`) — Nếu phụ huynh viết thêm vào cuối lời nhắn cũ, chỉ tách phần viết thêm nối xuống dòng kèm mốc giờ mới; nếu xóa viết lại thì lưu thẳng nội dung mới.
25. **Điều khiển quy trình đặt lịch 6 bước qua Trợ lý ảo** (`continueAiBooking`) — Lưu tiến độ vào bộ nhớ phiên và hỏi lần lượt từng bước: Bước 1 chọn bé (hoặc chọn 0 nếu chưa có hồ sơ bé), Bước 2 nhập triệu chứng, Bước 3 chọn bác sĩ (hoặc chọn 0 để Khám thường), Bước 4 chọn ngày (kiểm tra giờ trống), Bước 5 chọn giờ, Bước 6 hiện bảng tóm tắt để phụ huynh nhắn "xác nhận" hoặc "đồng ý" rồi tự tạo lịch hẹn.

##### Nhóm con 2: Các hàm mở màn hình và chuyển trang (13 hàm)

26. **Mở trang mặc định của Khách hàng** (`index`) — Chuyển thẳng vào trang quản lý chung của Phụ huynh (`account`).
27. **Đường dẫn bảng điều khiển cũ** (`dashboard`) — Chuyển thẳng vào trang quản lý chung của Phụ huynh (`account`).
28. **Mở trang quản lý chung của Phụ huynh 7 mục** (`account`) — Tải đủ dữ liệu cho cả 7 thẻ (thông tin phụ huynh, danh sách bé, toàn bộ lịch hẹn, lịch sắp tới, lịch tái khám, lịch sử khám, bác sĩ từng khám, chuyên khoa, giờ 3 buổi, hóa đơn, tổng chi tiêu, bác sĩ, lịch sử trò chuyện, đánh giá) rồi mở `app/views/customer/account.php`.
29. **Mở trang Đặt lịch riêng** (`booking`) — Tải thông tin phụ huynh, danh sách bé, lịch sắp tới, bác sĩ, chuyên khoa, dịch vụ, giờ 3 buổi và lịch tái khám để mở `app/views/customer/booking.php`.
30. **Chuyển trang sang Lịch hẹn chi tiết** (`appointments`) — Chuyển sang hàm `home_appointments`.
31. **Mở trang Quản lý Lịch hẹn chi tiết** (`home_appointments`) — Tải toàn bộ lịch hẹn của phụ huynh, lọc theo bé nếu có chọn, chia 3 nhóm trạng thái (Đang theo dõi và Sắp tới, Đã thanh toán, Đã hủy và Vắng mặt), tính chia trang (mặc định 15 dòng mỗi trang) và gửi kèm số phiên bản dữ liệu để màn hình tự cập nhật.
32. **Mở trang Thông báo nhắc hẹn** (`home_notifications`) — Tải toàn bộ thông báo của riêng phụ huynh, tự gắn biểu tượng và nút xem nhanh để mở `app/views/customer/home-notifications.php`.
33. **Chuyển trang sang Thông báo chi tiết** (`notifications`) — Chuyển sang hàm `home_notifications`.
34. **Mở trang Hồ sơ Bệnh nhi riêng** (`children`) — Tải thông tin phụ huynh và danh sách bé để mở `app/views/customer/children.php`.
35. **Chuyển trang mục Sổ khám bệnh cũ** (`medical_records`) — Chuyển về trang quản lý chung của Phụ huynh (thẻ Đặt lịch).
36. **Mở trang Hóa đơn và Thanh toán riêng** (`payments`) — Tải toàn bộ hóa đơn, tách riêng hóa đơn chờ đóng tiền và đã đóng tiền, tính tổng tiền đã chi (trừ phần hoàn tiền) kèm số tài khoản ngân hàng phòng khám để mở `app/views/customer/payments.php`.
37. **Mở trang Trợ lý ảo toàn màn hình** (`ai_assistant`) — Kiểm tra tệp `app/views/customer/ai-assistant.php` có tồn tại thì nạp thông tin phụ huynh, danh sách bé, lịch sử trò chuyện và giờ 3 buổi để mở; nếu không thì quay về trang quản lý chung.
38. **Mở trang Đánh giá và Hòm thư Khiếu nại riêng** (`feedback`) — Tải đánh giá của phụ huynh, khiếu nại đã gửi, các lịch đã khám xong, danh sách bác sĩ, danh sách hóa đơn để đính kèm khiếu nại và điểm sao trung bình để mở `app/views/customer/feedback.php`.

##### Nhóm con 3: Các hàm xử lý khi khách bấm nút gửi dữ liệu (21 hàm)

39. **Lấy bảng lịch trống 3 buổi cho Phụ huynh** (`slots_schedule`) — Nếu đang đổi lịch thì loại trừ cả nhóm lịch cũ để không báo bận nhầm, rồi trả về bảng giờ trống 3 buổi.
40. **Lấy danh sách giờ trống kiểu cũ** (`booking_slots`) — Giống hàm lấy lịch 3 buổi nhưng trả thêm một danh sách phẳng để tương thích phần cũ.
41. **Xử lý Đặt lịch khám cho Phụ huynh đã đăng nhập** (`booking_submit`)
    - **Cách hoạt động:** Kiểm tra tài khoản có bị khóa đặt lịch không; kiểm tra đúng bé của nhà mình (hoặc cho đặt trước nếu chưa có hồ sơ bé); kiểm tra điều kiện loại lịch (Tái khám phải từng khám hoặc có hẹn tái khám; Đích danh phải chọn ít nhất 1 bác sĩ; Khám thường thì bỏ chọn bác sĩ). Nếu tài khoản đã từng khám mà bé đang có 1 lịch hẹn sắp tới chưa xong: chặn nếu bé đang có mặt tại phòng khám hôm nay hoặc lịch cũ đã khóa đổi; nếu chưa bấm đồng ý thì trả tín hiệu để màn hình hỏi phụ huynh có muốn đổi lịch cũ sang ngày giờ mới không; nếu đã đồng ý thì dời lịch cũ sang lịch mới. Còn không trùng thì tạo lịch mới và trả phiếu hẹn về màn hình.
    - **Bảng dữ liệu liên quan:** `phieu_hen_kham`, `cau_hinh_he_thong`, `thong_bao`, `nguoi_dung`, `ho_so_benh_nhi`, `benh_an_dien_tu_emr`, `hang_doi_kham_benh`, `cau_hinh_ca_kham`.
42. **Xử lý Đổi ngày và giờ khám** (`reschedule_appointment`) — Kiểm tra đúng lịch của phụ huynh, khóa không cho tự đổi bác sĩ hay loại lịch, kiểm tra còn ít nhất 60 phút trước giờ hẹn và chưa tiếp nhận ở quầy; dời cả nhóm nếu đặt nhiều bác sĩ và báo cho lễ tân.
43. **Xử lý Hủy lịch khám** (`cancel_appointment`) — Kiểm tra đúng lịch của phụ huynh, bắt buộc có lý do hủy, kiểm tra còn ít nhất 60 phút và chưa tiếp nhận ở quầy; hủy cả nhóm, nhả giờ trống và báo cho lễ tân.
44. **Xử lý Nhắn thêm ghi chú lịch hẹn** (`update_booking_note`) — Kiểm tra ghi chú không rỗng, đúng chủ lịch, còn ít nhất 60 phút và chưa tiếp nhận; gộp ghi chú chống lặp chữ, cập nhật cho cả nhóm lịch và hồ sơ khám đang mở, rồi gửi thông báo riêng cho lễ tân.
45. **Xử lý Thêm hồ sơ bé mới** (`add_child`) — Tự lấy thông tin người giám hộ từ tài khoản phụ huynh, chặn không nhận cân nặng và chiều cao từ phụ huynh, kiểm tra hợp lệ và chặn trùng bé cùng gia đình rồi lưu hồ sơ bé mới.
46. **Xử lý Sửa hồ sơ bé** (`update_child`) — Kiểm tra đúng bé của phụ huynh, chỉ cho sửa các thông tin cơ bản và khóa cứng không cho sửa cân nặng hay chiều cao.
47. **Xử lý Xóa hồ sơ bé** (`delete_child`) — Kiểm tra đúng bé của phụ huynh; chỉ cho xóa khi bé chưa khám lần nào, chưa có hồ sơ khám và không có lịch hẹn sắp tới; nếu vướng sẽ báo rõ lý do.
48. **Hàm thêm mũi tiêm Sổ tiêm chủng đã ngừng dùng** (`add_vaccine`) — Kiểm tra chủ hồ sơ bé rồi trả thông báo tính năng Sổ tiêm chủng đã ngừng áp dụng.
49. **Xử lý Sửa thông tin tài khoản Phụ huynh** (`update_account`) — Kiểm tra hợp lệ thông tin cá nhân, lưu vào bảng `nguoi_dung` và tự động cập nhật theo sang toàn bộ hồ sơ các bé trong nhà.
50. **Xử lý Đổi mật khẩu** (`change_password`) — Kiểm tra mật khẩu mới khớp với ô nhập lại, kiểm tra đúng mật khẩu đang dùng, kiểm tra độ dài 6 đến 64 ký tự và chặn đặt mật khẩu mới trùng mật khẩu cũ.
51. **Tự cập nhật trạng thái lịch hẹn theo thời gian thực** (`sync_state`) — Chạy quét các lịch quá giờ chưa đến sang Vắng mặt, sau đó so sánh số phiên bản dữ liệu của trình duyệt với máy chủ: nếu chưa đổi thì báo gọn không có gì mới; nếu đã có thay đổi thì tải lại lịch hẹn, hồ sơ bé và thông tin phụ huynh gửi về màn hình.
52. **Xử lý Thanh toán hóa đơn của Phụ huynh** (`pay_invoice`) — Kiểm tra hóa đơn đúng số điện thoại của phụ huynh đang đăng nhập, rồi chuyển hóa đơn sang Đã thanh toán, báo quầy thuốc chuẩn bị thuốc và tự tạo lịch tái khám nếu bác sĩ có hẹn.
53. **Đánh dấu đã đọc một thông báo** (`mark_notification_read`) — Kiểm tra thông báo đúng của phụ huynh và thuộc nhóm Khách hàng (chặn chạm vào thông báo nội bộ của nhân viên) rồi đánh dấu đã đọc.
54. **Đánh dấu đã đọc tất cả thông báo** (`mark_all_notifications_read`) — Đánh dấu đã đọc toàn bộ thông báo của riêng phụ huynh hiện tại.
55. **Bắt đầu đặt lịch tự động qua Trợ lý ảo** (`ai_booking_start`) — Chặn nếu tài khoản bị khóa đặt lịch; nạp danh sách bé, mở bước 1 (hỏi chọn bé) và lưu vào lịch sử trò chuyện.
56. **Xử lý tin nhắn Trợ lý ảo của Phụ huynh** (`ai_chat`) — Chặn tin nhắn rỗng; lưu tin nhắn vào `lich_su_chat_ai`; nếu đang trong quy trình đặt lịch 6 bước mà khách gõ "hủy", "thoát" hoặc "dừng" thì dừng quy trình; nếu đang đặt lịch thì đi tiếp 6 bước, còn bình thường thì trả lời tư vấn rồi lưu câu trả lời lại.
57. **Xóa lịch sử trò chuyện Trợ lý ảo** (`ai_chat_clear`) — Xóa sạch toàn bộ tin nhắn của phụ huynh trong bảng `lich_su_chat_ai` và tắt quy trình đặt lịch nếu đang dang dở.
58. **Xử lý Gửi đánh giá** (`submit_feedback`) — Nếu có gắn kèm mã lịch hẹn đúng của phụ huynh thì tự lấy tên bác sĩ và tên bé từ lịch đó, rồi lưu đánh giá mới ở trạng thái chờ quản lý duyệt.
59. **Xử lý Gửi phản ánh và khiếu nại riêng tư** (`submit_complaint`) — Chặn nội dung trống; nếu phụ huynh có chọn hóa đơn đính kèm thì tự tra đúng hóa đơn của phụ huynh để lấy số tiền; lưu phiếu khiếu nại vào bảng `danh_gia_va_phan_hoi` và gửi thông báo riêng cho Quản lý.

---

### 5.2. Lớp 2 — Nhóm hàm xử lý công việc chính và đọc ghi dữ liệu (74 hàm)

#### Nhóm 5.2.1: Dịch vụ Phòng khám trung tâm — Tệp `app/models/ClinicService.php` (19 hàm)

*(Đã loại trừ 1 hàm thống kê tổng quan chỉ dùng cho Trang chủ và trang Giới thiệu là `getDashboardStats`.)*

1. **Kiểm tra tài khoản và mật khẩu khi đăng nhập** (`authenticateUser`) — Tự đổi số điện thoại về đầu số 0 nếu khách nhập mã vùng; tìm tài khoản theo tên đăng nhập, số điện thoại hoặc thư điện tử trong `nguoi_dung` nối với `vai_tro`, `ho_so_bac_si`, `chuyen_khoa`. Kiểm tra đúng mật khẩu mã hóa trước rồi mới kiểm tra tài khoản có bị khóa hay không.
2. **Tạo tài khoản Phụ huynh mới** (`registerCustomerAccount`) — Kiểm tra hợp lệ họ tên, số điện thoại chưa trùng, thư điện tử, mật khẩu, ngày sinh và thông tin bé ban đầu (nếu có). Lưu trọn gói: tạo tài khoản mới (mã hóa mật khẩu một chiều), tự gắn toàn bộ hồ sơ bé (`ho_so_benh_nhi`) và lịch hẹn cũ (`phieu_hen_kham`) có cùng số điện thoại vào tài khoản vừa tạo, và tạo hồ sơ bé mới nếu có nhập. Nếu có bất kỳ lỗi nào giữa chừng sẽ hủy toàn bộ để dữ liệu không bị lệch.
3. **Đổi mật khẩu tài khoản** (`changeUserPassword`) — Kiểm tra mật khẩu cũ khớp trong bảng `nguoi_dung`, kiểm tra mật khẩu mới dài 6 đến 64 ký tự, khớp ô nhập lại, khác mật khẩu cũ rồi lưu mật khẩu mới đã mã hóa.
4. **Chặn tự đổi mật khẩu qua số điện thoại** (`resetCustomerPassword`) — Luôn từ chối và hướng dẫn liên hệ quầy lễ tân hoặc quản lý để bảo vệ thông tin khám bệnh của trẻ.
5. **Xác định trang mở ra sau khi đăng nhập** (`getLandingUrlForActor`) — Tùy vai trò mà trả về đường dẫn trang đích phù hợp (Phụ huynh về Trang chủ).
6. **Lấy danh sách dịch vụ đang hoạt động** (`getServices`) — Đọc bảng `danh_muc_dich_vu`, lọc lấy các dịch vụ đang mở kèm giá tiền và phòng thực hiện để nạp dữ liệu tham chiếu ở trang Đặt lịch.
7. **Lấy danh sách chuyên khoa Nhi** (`getSpecialties`) — Đọc toàn bộ chuyên khoa từ bảng `chuyen_khoa`.
8. **Đọc cài đặt chung của phòng khám** (`getSettings`) — Đọc đường dây nóng, địa chỉ, thư điện tử, giờ 3 buổi, tài khoản ngân hàng và phí khám trong bảng `cau_hinh_he_thong`.
9. **Lấy danh sách tài khoản nhân viên** (`getStaff`) — Đọc `nguoi_dung`, `vai_tro`, `ho_so_bac_si` để hiện danh sách chọn nhanh kiểm thử ở trang Đăng nhập.
10. **Lấy danh sách tài khoản Phụ huynh** (`getCustomers`) — Đọc danh sách phụ huynh từ `nguoi_dung` kèm số bé liên kết trong `ho_so_benh_nhi` để hiện ở trang Đăng nhập.
11. **Lấy lịch sử khám và đơn thuốc của Phụ huynh** (`getCustomerMedicalRecords`) — Đọc các hồ sơ khám đã hoàn tất thuộc số điện thoại phụ huynh từ bảng `benh_an_dien_tu_emr` nối với bé, bác sĩ, chuyên khoa, phòng khám và lịch hẹn; đọc thêm danh sách xét nghiệm hoặc siêu âm (`chi_dinh_dich_vu`, `danh_muc_dich_vu`), danh sách thuốc đã kê (`don_thuoc_dien_tu`, `chi_tiet_don_thuoc`, `danh_muc_thuoc`) và kiểm tra hóa đơn (`hoa_don_vien_phi`) đã trả tiền chưa (chỉ hiện ngày hẹn tái khám khi đã trả tiền xong).
12. **Gom danh sách lịch tái khám** (`getCustomerFollowUpSchedules`) — Gom từ 2 nguồn: các lịch hẹn Tái khám đang mở (khi lượt khám trước đã trả tiền) và ngày hẹn tái khám ghi trong hồ sơ khám đã trả tiền; tự bỏ dòng trùng theo tên bé và ngày hẹn.
13. **Tự tạo phiếu hẹn tái khám sau khi đóng tiền** (`materializeFollowUpAppointmentsForInvoice`) — Khi hóa đơn chuyển sang Đã thanh toán, kiểm tra hồ sơ khám gắn với hóa đơn xem bác sĩ có hẹn ngày khám lại không; nếu có mà chưa tạo lịch thì tự tìm giờ trống đầu tiên của bác sĩ đó trong buổi được hẹn để tạo lịch Tái khám chính thức.
14. **Đọc lịch sử trò chuyện Trợ lý ảo** (`getAiChatHistory`) — Đọc toàn bộ tin nhắn theo mã phiên từ bảng `lich_su_chat_ai` theo thứ tự thời gian.
15. **Lưu thêm một tin nhắn Trợ lý ảo** (`appendAiChatMessage`) — Ghi một dòng tin nhắn mới (của phụ huynh hoặc trợ lý) vào `lich_su_chat_ai`.
16. **Xóa sạch lịch sử trò chuyện Trợ lý ảo** (`clearAiChatHistory`) — Xóa toàn bộ tin nhắn của phiên đó trong `lich_su_chat_ai`.
17. **Lấy danh sách Đánh giá sao** (`getFeedbacks`) — Đọc các đánh giá công khai từ `danh_gia_va_phan_hoi` kèm tên phụ huynh, bác sĩ, bé và trạng thái duyệt.
18. **Lấy danh sách Khiếu nại riêng tư** (`getComplaints`) — Đọc các phản ánh riêng tư từ `danh_gia_va_phan_hoi`, tách thông tin hóa đơn đính kèm và gắn mã phiếu khiếu nại.
19. **Tạo mới phiếu Khiếu nại riêng tư** (`createComplaint`) — Gắn mã tài khoản phụ huynh đang đăng nhập cùng mã hóa đơn và số tiền (nếu có), lưu vào `danh_gia_va_phan_hoi` ở trạng thái chờ xử lý.

---

#### Nhóm 5.2.2: Hồ sơ Tài khoản Phụ huynh — Tệp `app/models/ProfileModel.php` (2 hàm)

20. **Đọc thông tin Phụ huynh đang đăng nhập** (`customer`) — Đọc đúng tài khoản Phụ huynh hiện tại trong `nguoi_dung` kèm phần thông tin bổ sung trong `cau_hinh_he_thong` (họ tên, số điện thoại, thư điện tử, địa chỉ, mối quan hệ, số điện thoại phụ, số căn cước, giới tính, ngày sinh, trạng thái khóa).
21. **Cập nhật thông tin Phụ huynh và đồng bộ sang các bé** (`updateCustomer`) — Kiểm tra hợp lệ họ tên, thư điện tử, số điện thoại phụ, căn cước 12 số và ngày sinh; lưu vào `nguoi_dung`, đồng thời tự cập nhật 6 thông tin người giám hộ sang tất cả hồ sơ bé trong bảng `ho_so_benh_nhi` của gia đình và cập nhật lại tên trong phiên đăng nhập.

---

#### Nhóm 5.2.3: Hồ sơ Bệnh nhi — Tệp `app/models/PatientModel.php` (7 hàm)

22. **Lấy danh sách các bé thuộc Phụ huynh** (`childrenOf`) — Đọc bảng `ho_so_benh_nhi` theo số điện thoại hoặc mã tài khoản phụ huynh, bỏ hồ sơ tạm, tự tính tuổi hoặc tháng tuổi hiển thị và gom lưu ý sức khỏe vào một mục duy nhất.
23. **Tìm một hồ sơ bé** (`find`) — Tìm đúng 1 bé theo mã số hoặc mã y tế trong `ho_so_benh_nhi`.
24. **Kiểm tra trùng hồ sơ bé theo tên và ngày sinh** (`findDuplicateByNameDob`) — So tên bé không dấu cùng ngày sinh trên bảng `ho_so_benh_nhi` để tránh tạo 2 hồ sơ cho cùng một bé.
25. **Tạo mới hồ sơ bé** (`create`) — Kiểm tra hợp lệ tên bé, ngày sinh dưới 18 tuổi, số điện thoại, thư điện tử, căn cước; chặn nếu trùng bé trong cùng gia đình (báo cảnh báo nếu trùng với nhà khác); tự sinh mã y tế mới; khóa cứng không nhận cân nặng và chiều cao từ phía Khách hàng; lưu đồng bộ lưu ý sức khỏe sang cột tiền sử dị ứng để bác sĩ thấy khi kê đơn.
26. **Sửa hồ sơ bé** (`update`) — Chỉ cập nhật các ô hợp lệ được gửi lên, đồng bộ lưu ý sức khỏe sang cột tiền sử dị ứng, và khóa cứng cân nặng, chiều cao khi gọi từ phía Khách hàng.
27. **Xóa hồ sơ bé có kiểm tra điều kiện** (`deleteWithReason`) — Chặn xóa nếu bé đã từng khám, đã có hồ sơ khám trong `benh_an_dien_tu_emr`, hoặc đang còn lịch hẹn chưa xong. Nếu đủ điều kiện, gỡ mã bé trên các lịch đã hủy trong `phieu_hen_kham` trước rồi mới xóa hồ sơ bé trong `ho_so_benh_nhi`.
28. **Hàm thêm mũi tiêm đã ngừng áp dụng** (`addVaccine`) — Luôn trả về thông báo Sổ tiêm chủng đã ngừng áp dụng.

---

#### Nhóm 5.2.4: Quản lý Lịch hẹn khám — Tệp `app/models/AppointmentModel.php` (7 hàm)

29. **Lấy toàn bộ lịch hẹn theo số điện thoại** (`byPhone`) — Đọc `phieu_hen_kham` nối với bé, bác sĩ, chuyên khoa, phòng khám, hàng đợi (`hang_doi_kham_benh`) và hóa đơn (`hoa_don_vien_phi`); tự tính trạng thái hiển thị rõ ràng và tính sẵn xem lịch đó còn được đổi hay hủy không.
30. **Tìm chi tiết một lịch hẹn** (`find`) — Tìm theo mã lịch hẹn hoặc mã đặt lịch và trả đầy đủ thông tin giống hàm trên.
31. **Tạo lịch hẹn khám trung tâm** (`createBookingGroup`)
    - **Cách hoạt động:** Kiểm tra số điện thoại, ngày giờ, hình thức khám và bác sĩ; kiểm tra lại buổi chưa khóa, bác sĩ không nghỉ và đủ giờ trống nối tiếp nếu chọn nhiều bác sĩ. Nếu chưa chọn mã bé thì tự tìm bé trùng tên trong nhà, hoặc tự tạo hồ sơ bé nếu khách nhập đủ tên và ngày sinh hợp lệ, ngược lại đánh dấu là chưa có hồ sơ bé để lễ tân bổ sung tại quầy. Kiểm tra quy tắc mỗi bé tối đa 1 lịch mở (nếu bật). Mở giao dịch trọn gói lưu 1 hoặc nhiều phiếu vào `phieu_hen_kham` (nếu lỗi sẽ hủy toàn bộ), gửi thông báo đặt lịch thành công vào `thong_bao` và tăng số phiên bản đồng bộ.
32. **Đổi ngày, giờ hoặc bác sĩ của lịch hẹn** (`reschedule`) — Nếu khách tự làm thì kiểm tra còn ít nhất 60 phút, chưa tiếp nhận và khóa không cho đổi bác sĩ (trừ khi bấm đồng ý đổi lịch trùng lúc đặt mới). Gom đủ cả nhóm nhiều bác sĩ, kiểm tra giờ mới (loại trừ chính lịch cũ), cập nhật trọn gói vào `phieu_hen_kham`, tăng số lần đổi, gửi thông báo cho Lễ tân và tăng số phiên bản đồng bộ.
33. **Hủy lịch hẹn** (`cancel`) — Kiểm tra điều kiện còn ít nhất 60 phút, chưa tiếp nhận và bắt buộc có lý do hủy; chặn hủy nếu đang khám hoặc đã thanh toán. Hủy cả nhóm trong `phieu_hen_kham`, dọn hàng đợi (`hang_doi_kham_benh`) và hồ sơ nháp (`benh_an_dien_tu_emr`), gửi thông báo cho Lễ tân và tăng số phiên bản đồng bộ.
34. **Đổi tên hình thức khám sang mã lưu trữ** (`mapHinhThucKham`) — Đưa về đúng 3 loại chuẩn: Khám thường, Đích danh bác sĩ, Tái khám.
35. **Đổi mã hình thức khám sang chữ tiếng Việt** (`formatHinhThucKham`) — Chuyển 3 mã lưu trữ thành chữ hiển thị dễ đọc trên màn hình.

---

#### Nhóm 5.2.5: Xử lý 3 buổi khám, trạng thái và cập nhật tự động — Tệp `app/models/WorkflowStore.php` (22 hàm)

36. **Đọc cài đặt 3 buổi khám** (`getShiftConfig`) — Đọc giờ bắt đầu và kết thúc của Buổi sáng, Buổi chiều, Buổi tối, độ dài mỗi khung giờ (mặc định 60 phút), số lượt tối đa mỗi khung và thời gian chờ trước khi tính vắng mặt (mặc định 30 phút) từ bảng `cau_hinh_ca_kham`.
37. **Kiểm tra một buổi khám có đang bị khóa không** (`isShiftLockedForDate`) — Chặn ngày đã qua; với ngày hôm nay sẽ khóa buổi đã hết giờ và khóa buổi đang diễn ra (nhắc khách chọn buổi sau hoặc tới thẳng phòng khám).
38. **Dựng bảng lịch trống 3 buổi theo ngày** (`buildShiftSchedule`) — Đọc danh sách bác sĩ, các lịch chưa hủy trong ngày và cài đặt 3 buổi; tính giờ còn trống cho cả 3 trường hợp: chọn nhiều bác sĩ (tự xếp giờ nối tiếp), chọn 1 bác sĩ (kiểm tra bác sĩ nghỉ hay kín giờ), và khám thường (tìm các bác sĩ còn trống).
39. **Kiểm tra và chốt khung giờ trước khi lưu lịch** (`validateAndPlanBookingSlots`) — Kiểm tra lần cuối ngày không quá khứ, giờ thuộc đúng 3 buổi, buổi chưa khóa và còn chỗ trống, rồi trả về lịch phân bổ từng bác sĩ và giờ cụ thể.
40. **Kiểm tra tài khoản phụ huynh có đang bị khóa không** (`isUserAccountLocked`) — Đọc trạng thái khóa và lý do trong `nguoi_dung` để chặn đặt lịch nếu bị khóa.
41. **Kiểm tra tài khoản đã từng đi khám chưa** (`hasVisitHistory`) — Khách chưa đăng nhập luôn tính là chưa từng khám; phụ huynh đã đăng nhập sẽ kiểm tra bé có số lần khám lớn hơn 0, hoặc đã có hồ sơ khám xong, hoặc lịch hẹn đã hoàn tất.
42. **Kiểm tra có lịch hẹn tái khám không** (`hasScheduledFollowUp`) — Kiểm tra có ngày hẹn tái khám trên hồ sơ khám hoặc có lịch Tái khám nhân viên tạo sẵn không để mở quyền chọn Tái khám.
43. **Tìm các lịch hẹn sắp tới chưa xong của một bé** (`findOpenAppointmentsForChild`) — Đọc `phieu_hen_kham` từ hôm nay trở đi tìm lịch chưa khám xong hoặc đang có mặt tại phòng khám để kiểm tra quy tắc mỗi bé tối đa 1 lịch mở.
44. **Kiểm tra phụ huynh còn được tự đổi hoặc hủy lịch không** (`canCustomerModifyAppointment`) — Chỉ cho phép khi lịch chưa tiếp nhận ở quầy và còn từ 60 phút trở lên trước giờ hẹn.
45. **Tính trạng thái hiển thị của lịch hẹn từ 3 bảng** (`resolveAppointmentWorkflowStatus`) — Gộp thông tin từ `phieu_hen_kham`, `hang_doi_kham_benh` và `hoa_don_vien_phi` để hiện đúng trạng thái dễ hiểu cho phụ huynh (Đã đặt lịch, Chưa đến, Chờ khám, Đang khám, Chờ thanh toán, Đã thanh toán, Đã hủy, Đã hủy lượt, Vắng mặt).
46. **Kiểm tra giới hạn đặt lịch của khách chưa đăng nhập** (`checkGuestRateLimit`) — Chặn nếu cùng số điện thoại và địa chỉ mạng đã đặt đủ 6 lần trong 15 phút gần nhất.
47. **Cộng thêm 1 lượt vào bộ đếm đặt lịch nhanh** (`recordGuestRateHit`) — Lưu dấu thời gian sau mỗi lần khách chưa đăng nhập đặt lịch thành công.
48. **Tự quét lịch quá giờ không đến sang Vắng mặt** (`sweepNoShowAppointments`) — Tìm lịch từ hôm nay trở về trước chưa tiếp nhận ở quầy; nếu đã quá giờ kết thúc khung khám cộng thêm 30 phút sẽ tự chuyển sang Vắng mặt.
49 đến 51. **Ba hàm quản lý số phiên bản dữ liệu để tự cập nhật màn hình** (`getSyncState`, `getSyncTick`, `bumpSyncTick`) — Đọc và tăng số phiên bản thêm 1 mỗi khi có thay đổi lịch hẹn, hồ sơ bé, hồ sơ phụ huynh hoặc thanh toán.
52 đến 55. **Bốn hàm đọc, ghi, sửa một phần và xóa dữ liệu phụ** (`getMeta`, `setMeta`, `patchMeta`, `deleteMeta`) — Lưu các thông tin bổ sung của phụ huynh, bé, phiếu hẹn và bộ đếm trong bảng `cau_hinh_he_thong`.
56 và 57. **Hai hàm đổi qua lại giữa chuỗi giờ và số phút** (`parseTimeToMinutes`, `minutesToTime`) — Giúp so sánh giờ sớm hay muộn chính xác.

---

#### Nhóm 5.2.6: Hồ sơ Bác sĩ — Tệp `app/models/DoctorModel.php` (4 hàm)

58. **Lấy danh sách tất cả bác sĩ** (`all`) — Đọc `ho_so_bac_si` nối `nguoi_dung`, `chuyen_khoa` và đếm đánh giá từ `danh_gia_va_phan_hoi`; tự tính bác sĩ đang Sẵn sàng, Đang khám hay Tạm nghỉ.
59. **Tìm thông tin một bác sĩ** (`find`) — Lấy đầy đủ thông tin một bác sĩ theo mã.
60. **Lấy danh sách bác sĩ đang làm việc** (`available`) — Lọc các bác sĩ không nghỉ để gợi ý khi đặt lịch qua Trợ lý ảo.
61. **Kiểm tra bác sĩ có nghỉ vào ngày giờ chọn không** (`isDoctorOffOnDate`) — Kiểm tra ngày giờ đặt có trùng lịch nghỉ đột xuất hoặc trạng thái tạm nghỉ của bác sĩ không.

---

#### Nhóm 5.2.7: Hóa đơn tiền khám — Tệp `app/models/InvoiceModel.php` (3 hàm)

62. **Lấy toàn bộ hóa đơn của Phụ huynh** (`byPhone`) — Đọc `hoa_don_vien_phi` nối hồ sơ khám, bé và bác sĩ; tách rõ tiền khám, tiền xét nghiệm hoặc dịch vụ (tự ẩn vật tư không tính tiền), tiền từng loại thuốc, tổng tiền và tiền hoàn (nếu có).
63. **Tìm một hóa đơn theo mã** (`find`) — Tìm hóa đơn theo mã hóa đơn hoặc mã số bảng.
64. **Xác nhận thanh toán hóa đơn** (`pay`) — Kiểm tra hóa đơn đang chờ đóng tiền; cập nhật `hoa_don_vien_phi` sang Đã thanh toán; bật trạng thái chờ lấy thuốc ở quầy dược (`don_thuoc_dien_tu`, `chi_tiet_don_thuoc`); tự tạo lịch tái khám nếu bác sĩ có hẹn; gửi thông báo thanh toán thành công cho phụ huynh và tăng số phiên bản đồng bộ.

---

#### Nhóm 5.2.8: Đánh giá dịch vụ — Tệp `app/models/FeedbackModel.php` (4 hàm)

65. **Lấy toàn bộ đánh giá sao** (`all`) — Gọi lấy danh sách đánh giá công khai.
66. **Lọc các đánh giá đã được duyệt** (`publicReviews`) — Chỉ giữ các đánh giá quản lý đã duyệt để hiện trên Cổng Phụ huynh.
67. **Lưu đánh giá sao mới** (`create`) — Kiểm tra số sao từ 1 đến 5 và nhận xét không trống, lưu vào `danh_gia_va_phan_hoi` ở trạng thái Chờ duyệt.
68. **Tính điểm sao trung bình** (`averageRating`) — Tính trung bình số sao làm tròn 1 chữ số thập phân từ các đánh giá đã duyệt (mặc định 4,9 nếu chưa có đánh giá).

---

#### Nhóm 5.2.9: Thông báo — Tệp `app/models/NotificationModel.php` (6 hàm)

69. **Lấy danh sách thông báo của Phụ huynh** (`all`) — Đọc `thong_bao` theo số điện thoại hoặc mã tài khoản, chỉ lấy thông báo dành cho Khách hàng để không lộ tin nội bộ của nhân viên.
70. **Lọc thông báo chưa đọc** (`unread`) — Đếm số tin chưa đọc hiện trên biểu tượng quả chuông.
71. **Tìm một thông báo theo mã** (`find`) — Đọc chi tiết 1 thông báo.
72. **Đánh dấu đã đọc một thông báo** (`markRead`) — Cập nhật đã đọc cho 1 dòng trong `thong_bao`.
73. **Đánh dấu đã đọc tất cả thông báo của Phụ huynh** (`markAllRead`) — Cập nhật đã đọc toàn bộ tin của phụ huynh (không đụng tới tin nội bộ nhân viên).
74. **Tạo mới một thông báo** (`create`) — Chèn thông báo chưa đọc mới vào `thong_bao` gửi đúng người nhận (Phụ huynh, Lễ tân hoặc Quản lý).

---

### 5.3. Lớp 3 — Nhóm hàm kiểm tra dữ liệu, bảo mật và gọi Trợ lý ảo (27 hàm)

#### Nhóm 5.3.1: Quản lý phiên đăng nhập, mã bảo vệ và phản hồi — Tệp `app/config/config.php` (11 hàm)

1. **Kiểm tra đã đăng nhập chưa** (`isLoggedIn`) — Xem phiên hiện tại đã có người đăng nhập chưa.
2. **Lấy vai trò người đang đăng nhập** (`getCurrentRole`) — Trả về vai trò hiện tại (khách hàng, nhân viên, bác sĩ, quản lý hoặc rỗng).
3. **Lấy số điện thoại phụ huynh đang đăng nhập** (`getActiveCustomerPhone`) — Chỉ trả số điện thoại khi đúng vai trò khách hàng đang đăng nhập.
4. **Lấy mã tài khoản phụ huynh đang đăng nhập** (`getActiveCustomerId`) — Chỉ trả mã tài khoản khi đang ở vai trò khách hàng.
5. **Tạo và đọc mã bảo vệ trang** (`csrf_token`) — Sinh chuỗi ngẫu nhiên 64 ký tự lưu trong phiên để bảo vệ các nút gửi dữ liệu.
6. **Tạo ô ẩn chứa mã bảo vệ cho biểu mẫu** (`csrf_field`) — Gắn sẵn ô ẩn mang mã bảo vệ vào biểu mẫu Đăng nhập và Đăng ký.
7. **Kiểm tra mã bảo vệ gửi lên có khớp không** (`verify_csrf_token`) — Đối chiếu mã từ trình duyệt gửi lên với mã lưu trên máy chủ.
8. **Chặn ngay nếu thiếu hoặc sai mã bảo vệ** (`require_csrf_for_post`) — Từ chối xử lý và báo phiên đã hết hạn nếu mã không khớp.
9. **Đóng gói dữ liệu trả về màn hình** (`jsonResponse`) — Tự đồng bộ các tên trường tiếng Anh và tiếng Việt rồi gửi về trình duyệt.
10. **Đóng gói phản hồi đầy đủ 7 phần** (`apiResponse`) — Gói đủ cờ thành công, mã tình huống, câu thông báo, dữ liệu, lỗi từng ô và chia trang.
11. **Mở tệp giao diện hiển thị** (`renderView`) — Truyền dữ liệu từ máy chủ sang tệp giao diện để hiện ra màn hình.

#### Nhóm 5.3.2: Bộ kiểm tra dữ liệu, mật khẩu và chia trang — Tệp `app/helpers/BoKiemTraDuLieu.php` (15 hàm)

12. **Đổi chữ tiếng Việt sang chữ thường không dấu** (`chuan_hoa_chuoi_khong_dau`) — Giúp so trùng tên bé chính xác và hiểu tin nhắn không dấu trong Trợ lý ảo.
13. **Làm sạch và kiểm tra số điện thoại di động Việt Nam** (`chuan_hoa_va_kiem_tra_sdt`) — Xóa dấu cách, dấu chấm, dấu gạch; tự đổi mã vùng quốc tế sang đầu 0; kiểm tra đủ 10 số bắt đầu bằng 03, 05, 07, 08, 09.
14. **Che 3 số giữa của số điện thoại** (`che_giua_so_dien_thoai`) — Đổi thành dạng 3 số đầu, chữ `xxx` ở giữa và 4 số cuối để giữ riêng tư khi hiện cảnh báo trùng hồ sơ.
15. **Kiểm tra Họ và tên** (`kiem_tra_ho_ten`) — Yêu cầu dài từ 2 đến 100 chữ cái tiếng Việt, chặn số và ký tự lạ.
16. **Kiểm tra Thư điện tử (không bắt buộc)** (`kiem_tra_email_tuy_chon`) — Cho phép để trống; nếu nhập thì kiểm tra đúng kiểu thư điện tử và không quá 120 ký tự.
17. **Kiểm tra Số căn cước công dân (không bắt buộc)** (`kiem_tra_cccd_tuy_chon`) — Cho phép để trống; nếu nhập thì phải đủ đúng 12 chữ số.
18. **Kiểm tra Mật khẩu** (`kiem_tra_mat_khau`) — Chặn để trống hoặc có khoảng trắng thừa ở hai đầu, yêu cầu dài 6 đến 64 ký tự và khớp với ô nhập lại mật khẩu.
19. **Mã hóa mật khẩu một chiều** (`ma_hoa_mat_khau`) — Biến mật khẩu gốc thành chuỗi mã hóa an toàn để không ai đọc ngược lại được mật khẩu gốc.
20. **So khớp mật khẩu khi đăng nhập** (`kiem_tra_khop_mat_khau`) — Đối chiếu mật khẩu khách vừa gõ với chuỗi mã hóa lưu trong cơ sở dữ liệu.
21. **Kiểm tra có đang bị tạm khóa đăng nhập 5 phút không** (`kiem_tra_khoa_dang_nhap_tam_thoi`) — Nếu đủ 5 lần sai sẽ chặn trong 5 phút và tự mở lại khi hết giờ.
22. **Ghi nhận thêm 1 lần đăng nhập sai** (`ghi_nhan_dang_nhap_sai`) — Cộng dồn số lần sai; chạm 5 lần sẽ bật khóa 5 phút.
23. **Xóa bộ đếm đăng nhập sai** (`xoa_dem_dang_nhap_sai`) — Xóa về 0 ngay khi đăng nhập đúng.
24. **Kiểm tra Ngày sinh của bé** (`kiem_tra_ngay_sinh_be`) — Kiểm tra ngày có thật trên lịch (chặn ngày vô lý như 30 tháng 2), không lớn hơn hôm nay và bé phải dưới 18 tuổi.
25. **Tự tính tuổi hiển thị của bé** (`tinh_tuoi_hien_thi`) — Từ 1 tuổi trở lên hiện số tuổi, từ 1 đến 11 tháng hiện số tháng, nhỏ hơn 1 tháng hiện "Dưới 1 tháng tuổi".
26. **Tính chia trang danh sách** (`chuan_hoa_phan_trang`) — Giới hạn mỗi trang mặc định 15 dòng (tối đa 50 dòng), tính sẵn vị trí bắt đầu và số thứ tự liên tục qua các trang.

#### Nhóm 5.3.3: Gọi dịch vụ Trợ lý ảo — Tệp `app/helpers/OpenAIClient.php` (1 hàm)

27. **Gửi câu hỏi và nhận câu trả lời từ Trợ lý trí tuệ nhân tạo** (`openAIChatCompletion`) — Kiểm tra hệ thống đã lắp khóa kết nối chưa, gửi lịch sử trò chuyện kèm câu hỏi mới (chờ tối đa 30 giây), lấy phần chữ trả lời sạch sẽ gửi lại cho Trợ lý ảo (nếu mất mạng thì trả rỗng để hệ thống tự trả lời bằng kịch bản có sẵn).

---

## PHẦN 6: DANH SÁCH 20 BẢNG DỮ LIỆU MÀ VAI TRÒ KHÁCH HÀNG CÓ DÙNG TỚI

Trong tổng số 28 bảng của tệp `database.sql`, chu trình khám bệnh của Khách hàng có đọc hoặc ghi trên **20 bảng** sau:

| Số thứ tự | Tên bảng | Bảng này lưu gì | Khách hàng làm gì trên bảng |
| :-: | :--- | :--- | :--- |
| 1 | `vai_tro` | Danh sách các vai trò | Chỉ đọc khi đăng nhập để nhận diện đúng vai trò. |
| 2 | `nguoi_dung` | Tài khoản người dùng | Đọc và ghi khi đăng nhập, đăng ký, sửa thông tin cá nhân, đổi mật khẩu, kiểm tra khóa tài khoản. |
| 3 | `chuyen_khoa` | Danh sách chuyên khoa Nhi | Chỉ đọc để hiện chuyên khoa khi đặt lịch và trong kết quả khám. |
| 4 | `ho_so_bac_si` | Thông tin và lịch nghỉ bác sĩ | Chỉ đọc để chọn bác sĩ và chặn đặt vào ngày bác sĩ nghỉ. |
| 5 | `buong_kham` | Danh sách phòng khám | Chỉ đọc để hiện phòng khám dự kiến và phòng đã khám. |
| 6 | `ho_so_benh_nhi` | Hồ sơ các bé | Đọc và ghi khi xem, thêm, sửa, xóa hồ sơ bé và tự đồng bộ thông tin bố mẹ. |
| 7 | `phieu_hen_kham` | Toàn bộ lịch hẹn khám | Đọc và ghi khi đặt lịch, đặt nhiều bác sĩ, xem, đổi, hủy, nhắn ghi chú, quét vắng mặt và tạo lịch tái khám. |
| 8 | `hang_doi_kham_benh` | Hàng đợi khám trong ngày | Đọc và ghi để hiện trạng thái Chờ khám, Đang khám và gỡ liên kết khi hủy hoặc đổi lịch. |
| 9 | `benh_an_dien_tu_emr` | Kết quả khám bệnh | Đọc và ghi để xem lịch sử khám, kiểm tra điều kiện tái khám hoặc chặn xóa bé, cập nhật ghi chú khách gửi thêm. |
| 10 | `danh_muc_dich_vu` | Danh sách dịch vụ và giá | Chỉ đọc để hiện tên và giá dịch vụ trong kết quả khám, hóa đơn và trang đặt lịch. |
| 11 | `chi_dinh_dich_vu` | Xét nghiệm, siêu âm đã làm | Chỉ đọc để hiện kết quả xét nghiệm trong lịch sử khám và hóa đơn. |
| 12 | `danh_muc_thuoc` | Danh sách thuốc và giá | Chỉ đọc để hiện tên thuốc, đơn vị và đơn giá trong đơn thuốc và hóa đơn. |
| 13 | `don_thuoc_dien_tu` | Đơn thuốc từng lần khám | Đọc và ghi để xem đơn thuốc và bật trạng thái chờ lấy thuốc sau khi đóng tiền. |
| 14 | `chi_tiet_don_thuoc` | Từng loại thuốc trong đơn | Đọc và ghi để hiện liều dùng, số lượng, thành tiền và đồng bộ lúc thanh toán. |
| 15 | `hoa_don_vien_phi` | Hóa đơn tiền khám | Đọc và ghi để xem hóa đơn, tổng chi tiêu, chi tiết 3 khoản phí, đính kèm khiếu nại và đánh dấu đã thanh toán. |
| 16 | `danh_gia_va_phan_hoi` | Đánh giá sao và Khiếu nại | Đọc và ghi để xem đánh giá đã duyệt, gửi đánh giá mới và gửi khiếu nại riêng tư. |
| 17 | `thong_bao` | Thông báo nhắc hẹn | Đọc và ghi để xem thông báo của mình, đánh dấu đã đọc và gửi báo cho Lễ tân hoặc Quản lý. |
| 18 | `cau_hinh_he_thong` | Cài đặt chung và dữ liệu phụ | Đọc và ghi đường dây nóng, tài khoản ngân hàng, dữ liệu mở rộng của khách, bé, lịch hẹn và bộ đếm. |
| 19 | `cau_hinh_ca_kham` | Giờ mở cửa 3 buổi khám | Chỉ đọc giờ Buổi sáng, Buổi chiều, Buổi tối và độ dài mỗi khung giờ. |
| 20 | `lich_su_chat_ai` | Lịch sử nhắn tin Trợ lý ảo | Đọc và ghi để lưu, xem và xóa hội thoại của phụ huynh. |

*(8 bảng còn lại chỉ dùng cho nhân viên và quản trị bên trong phòng khám gồm: `ca_truc_tuan_mau`, `kho_duoc_so_lo_han_dung`, `don_thuoc_mau`, `nhat_ky_xuat_huy_kho`, `vat_tu_y_te`, `dich_vu_vat_tu`, `chi_tiet_vat_tu_emr`, và `nhat_ky_phan_quyen`.)*

---

## PHẦN 7: CÁC LỖI THỰC TẾ, ĐIỂM CHƯA KHỚP GIỮA MÀN HÌNH VÀ MÁY CHỦ, CÙNG RỦI RO CẦN LƯU Ý

Toàn bộ nội dung từ Phần 1 đến Phần 6 mô tả đúng thực tế mã nguồn đang chạy. Dưới đây là những lỗi và rủi ro quan trọng tìm thấy trong quá trình kiểm tra sâu:

### 7.1. Các rủi ro bảo mật và sai lệch dữ liệu quan trọng

1. **Khách tự bấm xác nhận là hóa đơn chuyển thành Đã thanh toán ngay (Rủi ro rất cao):**
   - Ở trang Hóa đơn riêng (`app/views/customer/payments.php`), phụ huynh chỉ cần bấm nút **"Xác nhận Đã Chuyển Khoản"** là máy chủ (`pay_invoice` gọi `InvoiceModel::pay`) lập tức đổi hóa đơn sang **Đã thanh toán** và báo quầy thuốc phát thuốc mà không kiểm tra xem tiền đã vào tài khoản ngân hàng thật chưa và cũng không chờ thu ngân xác nhận.
2. **Hai người cùng bấm đặt một bác sĩ ở cùng một giờ có thể bị đặt trùng (Rủi ro cao):**
   - Trong `createBookingGroup` và `reschedule`, bước kiểm tra giờ trống chạy riêng trước khi lưu vào cơ sở dữ liệu và không khóa dòng dữ liệu đang kiểm tra. Nếu hai phụ huynh bấm đặt cùng một khoảnh khắc, cả hai đều có thể được chấp nhận vào chung một khung giờ.
3. **Khóa tạm 5 phút khi nhập sai mật khẩu dễ bị vượt qua (Rủi ro trung bình đến cao):**
   - Bộ đếm 5 lần nhập sai mật khẩu hiện chỉ lưu tạm trong phiên trình duyệt. Nếu ai đó xóa lịch sử phiên trình duyệt rồi gửi lại, bộ đếm quay về 0 và có thể thử dò mật khẩu tiếp.
4. **Hàm gửi Khiếu nại vẫn đọc số điện thoại từ dữ liệu gửi lên (Rủi ro trung bình):**
   - Trong `submit_complaint`, máy chủ lấy số điện thoại từ ô dữ liệu người dùng gửi lên thay vì lấy cứng từ tài khoản đang đăng nhập, nên người gửi có thể cố tình điền số điện thoại của người khác vào phiếu khiếu nại.
5. **Kết nối Trợ lý ảo đang tắt bước kiểm tra chứng chỉ an toàn đường truyền (Rủi ro trung bình):**
   - Trong tệp `app/helpers/OpenAIClient.php`, phần gọi dịch vụ trí tuệ nhân tạo đang tắt bước xác minh chứng chỉ an toàn của máy chủ đích.

### 7.2. Các điểm chưa khớp giữa màn hình và máy chủ

1. **Trang quản lý chung và các trang lẻ chưa đồng nhất với nhau:**
   - **Mục Hóa đơn:** Trang quản lý chung (`account.php`) chỉ hiện hóa đơn đã đóng tiền, không hiện hóa đơn đang chờ đóng tiền và không có nút thanh toán; còn trang Hóa đơn riêng (`payments.php`) lại có đủ.
   - **Mục Đánh giá và Khiếu nại:** Trang quản lý chung (`account.php`) chỉ cho chấm từ 3 đến 5 sao (thiếu 1 sao và 2 sao), không hiện lịch sử đánh giá và không có biểu mẫu khiếu nại; còn trang Đánh giá riêng (`feedback.php`) lại có đủ 1 đến 5 sao, có biểu mẫu khiếu nại và có lịch sử.
   - **Mục Lịch hẹn:** Trang Lịch hẹn riêng (`home-appointments.php`) có ô lọc theo từng bé và có tự cập nhật trạng thái; còn thẻ Lịch hẹn trên trang quản lý chung (`account.php`) không có lọc và không tự cập nhật.
2. **Viết lặp cùng một biểu mẫu ở quá nhiều chỗ:**
   - Chỉ có 15 loại biểu mẫu nhưng đang viết lặp thành 26 biểu mẫu riêng lẻ trên 9 màn hình (Thêm bé lặp 4 nơi, Đặt lịch lặp 3 nơi, các biểu mẫu Đổi lịch, Hủy lịch, Ghi chú, Sửa bé, Đánh giá, Nhắn tin Trợ lý ảo đều lặp 2 nơi), rất dễ sửa chỗ này nhưng quên sửa chỗ kia.
3. **Đặt lịch nhanh (chưa đăng nhập) vẫn tự tạo hồ sơ bé thật trái với ghi chú:**
   - Ghi chú đầu hàm `guest_booking` viết là không tạo hồ sơ bé trước, nhưng do biểu mẫu bắt nhập đủ tên bé và ngày sinh nên bên trong hàm tạo lịch (`createBookingGroup`) vẫn tự tạo luôn một hồ sơ bé thật trong bảng `ho_so_benh_nhi`.
4. **Chưa kiểm tra đã đi khám mới được đánh giá:**
   - Tài khoản mới đăng ký chưa từng khám lần nào vẫn có thể gửi đánh giá sao nhiều lần liên tiếp cho bất kỳ bác sĩ nào.
5. **Chia trang ở trang Lịch hẹn chi tiết đã làm trên máy chủ nhưng màn hình không dùng:**
   - Hàm `home_appointments` đã tính sẵn danh sách chia 15 dòng mỗi trang cùng nút qua trang, nhưng tệp giao diện `home-appointments.php` lại bỏ qua và in hết toàn bộ danh sách lên một trang.
6. **Khác biệt quy định chọn giờ và bác sĩ so với tài liệu cũ của nhóm:**
   - Tài liệu cũ ghi không kiểm tra khung giờ đầy và không lọc bác sĩ nghỉ, nhưng mã nguồn thực tế đang khóa khung giờ khi đủ số lượng tối đa, làm mờ bác sĩ đã bận ở giờ đó và chặn đặt khi bác sĩ đang nghỉ.

### 7.3. Các phần cũ dư thừa và điểm dễ gây chậm khi dữ liệu nhiều lên

1. **Tính năng Sổ tiêm chủng đã bỏ nhưng chưa xóa hết:** Hàm `add_vaccine` vẫn còn tồn tại nhưng chỉ trả về thông báo đã ngừng áp dụng.
2. **Ba tệp màn hình cũ không còn ai mở lên:** `app/views/customer/dashboard.php`, `app/views/home/customer_home.php` và `app/views/customer/medical-records.php`.
3. **Hai hàm lấy khung giờ chạy song song:** Hàm kiểu cũ `booking_slots` vẫn còn song song với hàm 3 buổi mới `slots_schedule`.
4. **Lỗi viết lặp khóa chiều cao khi đọc lịch sử khám:** Trong `ClinicService::getCustomerMedicalRecords`, đoạn đọc chiều cao bị viết lặp tên cột hai lần và tự điền mặc định 85 xentimét nếu chiều cao đang trống.
5. **Điểm dễ gây chậm khi phòng khám có nhiều dữ liệu:** Hàm tìm 1 hóa đơn (`InvoiceModel::find`) đang tải toàn bộ hóa đơn của cả phòng khám kèm nhiều lần đọc dịch vụ và thuốc rồi mới lọc tìm đúng 1 mã; tương tự, trang Đánh giá (`CustomerController::feedback`) cũng tải hết đánh giá và khiếu nại của cả phòng khám rồi mới lọc riêng theo số điện thoại phụ huynh.
