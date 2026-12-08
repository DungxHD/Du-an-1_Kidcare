# 📋 KẾT QUẢ PHÂN TÍCH NGHIỆP VỤ — THÀNH VIÊN 1
## Phần Việc: Luồng Phía Khách Hàng (Đặt Lịch Online & Tự Quản Lý Lịch)

## TỔNG QUAN PHẠM VI & SƠ ĐỒ LUỒNG PHÍA KHÁCH HÀNG

```text
[BẮT ĐẦU: PHỤ HUYNH CÓ NHU CẦU ĐẶT LỊCH KHÁM ONLINE]
 │
 ├── NHÁNH 1.1: KHÁCH VÃNG LAI (Chưa đăng nhập / Chưa có tài khoản)
 │    ├── Ngả A: Đăng ký tài khoản Phụ huynh mới ──> Chuyển sang [Nhánh 1.3]
 │    ├── Ngả B: Đặt lịch nhanh trực tiếp trên Trang chủ ──> [CHỜ XÁC NHẬN] (Bàn giao TV2)
 │    └── Ngả C: Hỏi đáp qua Trợ lý KidBot AI (hướng dẫn về Ngả A hoặc Ngả B)
 │
 └── NHÁNH 1.3: KHÁCH ĐÃ CÓ TÀI KHOẢN (Cổng Phụ huynh)
      ├── Đăng nhập (TK bị khóa -> Chặn | Chưa có hồ sơ bé -> Yêu cầu thêm bé)
      ├── Quản lý Hồ sơ Bệnh nhi của gia đình (Xem / Thêm bé mới / Sửa thông tin bé)
      ├── Đặt lịch Online qua 3 kênh:
      │    ├── Kênh 1: Form Trang chủ / Tab Đặt lịch trong Tài khoản (1..N BS)
      │    ├── Kênh 2: Trang Đặt lịch chuyên sâu (1 BS xem lưới giờ / >= 2 BS gom nhóm)
      │    └── Kênh 3: Trợ lý KidBot AI (đối thoại 6 bước có thoát hủy/dừng)
      │    └── Kết quả: Sinh phiếu / nhóm phiếu [CHỜ XÁC NHẬN] (Bàn giao TV2)
      │
      └── Thao tác tự quản lý TRƯỚC GIỜ KHÁM (khi chưa bị khóa sau tiếp nhận):
           ├── Xem danh sách & trạng thái lịch hẹn (Sắp tới / Đã khám / Đã hủy)
           ├── Đổi ngày/giờ khám (trong khung hợp lệ, kiểm tra giờ trống)
           ├── Bổ sung ghi chú gửi Bác sĩ
           └── Chủ động Hủy lịch hẹn (nhập lý do) ──> [ĐÃ HỦY]
```

---

## ĐẦU VIỆC 1: PHÂN TÍCH ĐẦY ĐỦ CÁC CHỨC NĂNG TRONG LUỒNG (THEO MẪU 1)

Tổng cộng chu trình phía Khách hàng gồm **10 chức năng** (gom theo 7 nhóm nghiệp vụ cốt lõi + tách rõ phần Quên/Đổi mật khẩu & Tra cứu cho khách vãng lai ở Đầu việc 4).

### Nhóm 1: Đăng ký & Đăng nhập Tài khoản Phụ huynh

#### Chức năng 1: Đăng ký tài khoản Phụ huynh mới (Ngả A — Nhánh 1.1)
- **Mục đích:** Tạo tài khoản Cổng Phụ huynh cho khách vãng lai muốn quản lý lâu dài hồ sơ con, sổ tiêm chủng, đặt nhiều bác sĩ và xem lại lịch sử khám.
- **Đối tượng sử dụng:** Khách vãng lai (chưa có tài khoản).
- **Thông tin đầu vào:** Họ tên phụ huynh (\*), Số điện thoại (\*), Mật khẩu (\*), Nhập lại mật khẩu (\*), Email (tùy chọn), Thông tin bé ban đầu (tùy chọn).
- **Các trường hợp xử lý / rẽ nhánh:**
  + SĐT nhập vào chưa tồn tại trong hệ thống -> Tạo tài khoản (Vai trò Phụ huynh), tự động đăng nhập và tạo hồ sơ bé kèm theo (nếu có nhập).
  + SĐT đã tồn tại trong hệ thống -> Báo lỗi trùng SĐT, gợi ý chuyển sang màn hình **Đăng nhập** (hoặc **Quên mật khẩu**).
  + Nhập mật khẩu xác nhận không khớp hoặc thiếu trường bắt buộc -> Báo lỗi tại ô nhập, chưa cho gửi.
- **Kết quả đầu ra:** Tài khoản Phụ huynh mới được tạo + tự động chuyển sang trạng thái đã đăng nhập (vào Nhánh 1.3 để đặt lịch).
- **Thông tin / Quy tắc còn thiếu (nếu có):** Chưa quy định **xác thực SĐT bằng mã OTP** khi đăng ký (dễ bị đăng ký bằng SĐT giả của người khác) và chưa quy định chuẩn độ mạnh mật khẩu (VD: tối thiểu 6 ký tự).

#### Chức năng 2: Đăng nhập & Tiền kiểm quyền đặt lịch (Nhánh 1.3)
- **Mục đích:** Xác thực danh tính phụ huynh vào Cổng Phụ huynh và kiểm tra điều kiện tiên quyết trước khi cho đặt lịch.
- **Đối tượng sử dụng:** Khách hàng đã có tài khoản Phụ huynh.
- **Thông tin đầu vào:** Số điện thoại hoặc Tên đăng nhập/Email (\*), Mật khẩu (\*).
- **Các trường hợp xử lý / rẽ nhánh:**
  + Sai SĐT/tài khoản hoặc sai mật khẩu -> Báo lỗi xác thực rõ ràng, không cho vào cổng.
  + Đăng nhập thành công nhưng tài khoản đang ở trạng thái **Bị khóa** -> Cho phép xem thông tin cơ bản hoặc chặn thao tác đặt lịch kèm thông báo *"Tài khoản đang bị tạm khóa, vui lòng liên hệ quầy lễ tân"*.
  + Đăng nhập thành công, tài khoản hoạt động nhưng **chưa có hồ sơ Bệnh nhi nào** -> Tạm khóa nút gửi form đặt lịch và điều hướng sang chức năng **Thêm Hồ sơ Bệnh nhi**.
  + Đăng nhập thành công, tài khoản hợp lệ & có ≥ 1 hồ sơ bé -> Mở khóa toàn bộ các kênh đặt lịch của Cổng Phụ huynh (bao gồm tự động chuyển Form Trang chủ sang đặt lịch theo hồ sơ bé).
- **Kết quả đầu ra:** Phiên đăng nhập hợp lệ + danh sách hồ sơ bé của gia đình sẵn sàng cho đặt lịch.
- **Thông tin / Quy tắc còn thiếu (nếu có):** Chưa có luồng **Quên mật khẩu / Cấp lại mật khẩu qua SĐT/Email** và chức năng **Đổi mật khẩu** khi phụ huynh quên hoặc muốn bảo mật.

---

### Nhóm 2: Quản lý Hồ sơ Bệnh nhi của tài khoản

#### Chức năng 3: Xem, Thêm mới & Cập nhật Hồ sơ Bệnh nhi (Nhánh 1.3)
- **Mục đích:** Giúp phụ huynh chủ động quản lý danh sách các con trong gia đình để chọn chính xác bé cần khám khi đặt lịch, bảo đảm an toàn kê đơn (cân nặng, dị ứng).
- **Đối tượng sử dụng:** Phụ huynh đã đăng nhập.
- **Thông tin đầu vào:**
  + *Thêm mới:* Họ tên bé (\*), Ngày sinh (\*), Giới tính (\*), Cân nặng, Chiều cao, Tiền sử dị ứng, Bệnh nền, Ghi chú nhóm máu (nếu biết).
  + *Cập nhật:* Chỉnh sửa chỉ số cân nặng/chiều cao, bổ sung tiền sử dị ứng, bệnh nền.
- **Các trường hợp xử lý / rẽ nhánh:**
  + Tài khoản chưa có bé nào -> Bắt buộc thêm ít nhất 1 bé mới dùng được form đặt lịch chính thức.
  + Nhà có 2–3 bé -> Cho phép bấm **Thêm bé mới** gắn chung cùng tài khoản/SĐT phụ huynh.
  + Ngày sinh lớn hơn ngày hiện tại hoặc cân nặng <= 0 -> Báo lỗi dữ liệu sinh trắc không hợp lệ.
  + Bé đã từng có lịch khám / bệnh án -> Khi bấm Xóa (nếu có) phải **chặn xóa cứng** để bảo toàn lịch sử y khoa (chỉ cho sửa/cập nhật).
- **Kết quả đầu ra:** Hồ sơ bệnh nhi được lưu/cập nhật vào danh sách con của tài khoản và hiển thị ngay trong dropdown/thẻ chọn bé ở các màn hình đặt lịch.
- **Thông tin / Quy tắc còn thiếu (nếu có):** Chưa lưu rõ **Mối quan hệ của người giám hộ** với bé (Bố / Mẹ / Ông / Bà / Người giám hộ hợp pháp) và cảnh báo khi cân nặng chưa được cập nhật trong > 3 tháng (ảnh hưởng Smart Dosing).

---

### Nhóm 3: Đặt lịch nhanh cho Khách vãng lai

#### Chức năng 4: Đặt lịch nhanh trên Trang chủ không cần đăng nhập (Ngả B — Nhánh 1.1)
- **Mục đích:** Giúp khách mới hoặc người dùng ngại đăng ký tài khoản đặt được lịch khám nhanh nhất ngoài Trang chủ với số lượng thông tin tối thiểu.
- **Đối tượng sử dụng:** Khách vãng lai (chưa đăng nhập).
- **Thông tin đầu vào:** Họ tên phụ huynh (\*), Số điện thoại (\*), Ngày khám (\*), Khung giờ dự kiến (\*), Tùy chọn Bác sĩ (hoặc *"Nhân viên tự sắp xếp bác sĩ"*), Ghi chú triệu chứng (tùy chọn).
- **Các trường hợp xử lý / rẽ nhánh:**
  + Thiếu Họ tên phụ huynh hoặc SĐT -> Báo lỗi, không cho gửi.
  + Ngày khám < ngày hôm nay -> Báo lỗi / chặn chọn trên lịch.
  + Chọn ngày hôm nay -> Giao diện tự ẩn các khung giờ đã qua (`giờ bắt đầu < giờ hiện tại`) và áp dụng ngưỡng **sát giờ** (khung hiện tại phải còn **≥ 20 phút**, nếu < 20 phút chuyển sang khung kế tiếp).
  + Khách không chọn Bác sĩ -> Hệ thống ghi nhận *"Chưa chọn BS — Nhân viên tự sắp xếp"* để chuyển sang Thành viên 2 phân bổ.
  + Bác sĩ khách chọn đang Tạm nghỉ -> Ẩn/khóa không cho chọn hoặc báo chọn bác sĩ khác.
  + Khung giờ khách chọn đã kín chỗ -> Báo khung giờ đã kín và yêu cầu khách chọn khung giờ khác (tránh tự động nhảy giờ mà khách không hay biết).
  + SĐT khách nhập trùng với 1 tài khoản đang bị khóa -> Chặn đặt lịch hoặc cảnh báo để tránh lách khóa tài khoản qua form vãng lai.
- **Kết quả đầu ra:** Phiếu đặt lịch vãng lai kèm Mã đặt lịch (`BOOK-xxxx`), trạng thái **`[CHỜ XÁC NHẬN]`**, **CHƯA** tạo hồ sơ bệnh nhi giả (chờ Thành viên 2 xác minh & thu thập thông tin bé ở Giai đoạn 2).
- **Thông tin / Quy tắc còn thiếu (nếu có):**
  + Chưa có trường tùy chọn **Tên bé / Tuổi (Tháng tuổi)** và **Chuyên khoa cần khám** khi khách để nhân viên tự xếp BS.
  + Chưa có cơ chế **chống đặt lịch rác (OTP hoặc giới hạn tối đa N lượt đặt/ngày/SĐT)**.
  + Chưa có kênh để khách vãng lai tự tra cứu/hủy lại phiếu `BOOK-xxxx` vừa đặt nếu chưa có tài khoản.

---

### Nhóm 4: Đặt lịch chuyên sâu cho Khách đã có tài khoản

#### Chức năng 5: Đặt lịch Online cho Khách đã đăng nhập — 1 Bác sĩ hoặc Nhiều Bác sĩ (Nhánh 1.3 — Kênh 1 & Kênh 2)
- **Mục đích:** Cho phép phụ huynh đã có tài khoản đặt lịch khám cho đúng hồ sơ bé thông qua Form Trang chủ/Tab Đặt lịch (nhanh) hoặc Trang Đặt lịch chuyên sâu (kiểm tra slot trống trực tiếp theo bác sĩ, hỗ trợ đặt nhiều bác sĩ cùng ngày).
- **Đối tượng sử dụng:** Phụ huynh đã đăng nhập (tài khoản không bị khóa & có ≥ 1 hồ sơ bé).
- **Thông tin đầu vào:** Chọn Bé (\*), Chọn 1 hoặc nhiều Bác sĩ (\*), Ngày khám (\*), Khung giờ trống (\* - khi chọn 1 BS), Lý do khám / Triệu chứng (\*), Ghi chú thêm cho bác sĩ (tùy chọn).
- **Các trường hợp xử lý / rẽ nhánh:**
  + Tài khoản bị khóa hoặc chưa có hồ sơ bé -> Chặn đặt theo Bước tiền kiểm (Chức năng 2).
  + Chưa chọn bé hoặc chưa chọn bác sĩ nào hoặc để trống Lý do khám -> Báo lỗi, không cho gửi.
  + **Rẽ nhánh 1 Bác sĩ (Trang Đặt lịch chuyên sâu):** Tải **lưới khung giờ trống thực tế** của bác sĩ đó trong ngày chọn (`07:00 - 21:00`, bỏ nghỉ trưa `12:00 - 13:00`). Các khung đã qua trong ngày hôm nay, khung sát giờ `< 20 phút`, hoặc khung đã đủ định mức người đặt bị **khóa/gạch ngang**, tự chọn trước slot trống hợp lệ đầu tiên.
  + **Rẽ nhánh ≥ 2 Bác sĩ (Đặt nhiều chuyên khoa cùng ngày):** Ẩn lưới chọn giờ thủ công để tránh xung đột; hệ thống tự động xếp khung giờ trống sớm nhất (bước 1 tiếng `07:00 - 21:00`) cho từng bác sĩ sao cho nối tiếp hợp lý trong ngày, đồng thời **gom tất cả các phiếu hẹn vào chung 1 Mã nhóm đặt lịch (`BG-...`)**.
  + Bác sĩ bận/tạm nghỉ ngay lúc gửi -> Báo lỗi cụ thể bác sĩ nào không khả dụng để phụ huynh bỏ chọn/đổi bác sĩ khác.
  + Form Đặt nhanh Trang chủ / Tab Hồ sơ -> Kiểm tra thêm trạng thái kín slot trước khi gửi (không để trùng khi 2 người đặt cùng lúc).
- **Kết quả đầu ra:** 1 phiếu đặt lịch (hoặc 1 nhóm `N` phiếu liên kết cùng Mã nhóm `BG-...`) trạng thái **`[CHỜ XÁC NHẬN]`** + thông báo xác nhận gửi qua Zalo ZNS / giao diện web, bàn giao sang Thành viên 2.
- **Thông tin / Quy tắc còn thiếu (nếu có):**
  + Khi chọn **1 BS ở Form Trang chủ / Tab Đặt lịch trong Tài khoản**, cần đồng bộ hiển thị trạng thái kín/trống slot y như Trang Đặt lịch chuyên sâu (tránh chọn xong bấm gửi mới báo trùng giờ).
  + Khi chọn **≥ 2 BS cùng ngày**, cần hiển thị rõ ngay cho khách biết từng BS được tự động xếp vào khung giờ mấy giờ trước khi khách bấm xác nhận đặt (và tránh xếp 2 BS trùng đè lên cùng 1 giờ làm khách không phân thân kịp).

---

### Nhóm 5: Trợ lý KidBot AI

#### Chức năng 6: Hỏi đáp thông tin & Hỗ trợ cho Khách vãng lai qua KidBot AI (Ngả C — Nhánh 1.1)
- **Mục đích:** Giải đáp nhanh câu hỏi thường gặp của khách chưa đăng nhập (triệu chứng thường gặp ở trẻ, gợi ý liều hạ sốt tham khảo theo cân nặng, giờ làm việc, bảng giá dịch vụ, đội ngũ bác sĩ).
- **Đối tượng sử dụng:** Khách vãng lai (chưa đăng nhập).
- **Thông tin đầu vào:** Câu hỏi văn bản tự nhiên của khách trong khung chat AI.
- **Các trường hợp xử lý / rẽ nhánh:**
  + Khách hỏi triệu chứng/giá/giờ mở cửa -> AI trả lời thông tin tham khảo + cảnh báo dấu hiệu nguy hiểm cần đi cấp cứu ngay.
  + Khách yêu cầu *"đặt lịch giúp tôi"* trong chat khi chưa đăng nhập -> AI thông báo cần dùng **Form Đặt lịch nhanh** ngoài Trang chủ hoặc **Đăng nhập tài khoản Phụ huynh** để dùng tính năng đặt lịch 6 bước qua chat.
- **Kết quả đầu ra:** Câu trả lời tư vấn tức thời + đường dẫn/hướng dẫn quay về Ngả A hoặc Ngả B.
- **Thông tin / Quy tắc còn thiếu (nếu có):** Cần nút bấm chuyển hướng nhanh ngay trong khung chat AI đưa thẳng khách xuống `#booking` hoặc trang Đăng nhập.

#### Chức năng 7: Đặt lịch 6 bước qua Trợ lý KidBot AI (Nhánh 1.3 — Kênh 3)
- **Mục đích:** Cho phép phụ huynh đã đăng nhập đặt lịch bằng hội thoại tuần tự 6 bước ngay trong khung chat AI mà không phải tự tìm chọn nhiều màn hình.
- **Đối tượng sử dụng:** Phụ huynh đã đăng nhập (không bị khóa & có ≥ 1 hồ sơ bé).
- **Thông tin đầu vào (qua 6 bước hội thoại):**
  + Bước 1: Chọn STT/tên Bé khám (\*)
  + Bước 2: Mô tả Triệu chứng / Lý do khám (\*)
  + Bước 3: Chọn STT Bác sĩ đang sẵn sàng (\*)
  + Bước 4: Chọn Ngày khám (\*)
  + Bước 5: Chọn Khung giờ khám trống (\*)
  + Bước 6: Nhập `"xác nhận"` để chốt đặt lịch (\*)
- **Các trường hợp xử lý / rẽ nhánh:**
  + Khách gõ từ khóa **`"hủy"`** hoặc **`"dừng"`** ở bất kỳ bước nào (1→6) -> Thoát ngay quy trình đặt lịch chat, xóa phiên nháp AI và quay về chat thường.
  + Khách chọn sai STT bé/bác sĩ, ngày quá khứ, hoặc giờ đã qua/đã kín -> AI báo không hợp lệ tại chính bước đó và liệt kê lại danh sách hợp lệ để khách nhập lại (không bị văng mất bước trước).
  + Ở Bước 6 khách xác nhận -> Sinh phiếu đặt lịch trạng thái **`[CHỜ XÁC NHẬN]`** bàn giao sang Thành viên 2.
- **Kết quả đầu ra:** Phiếu đặt lịch `BOOK-xxxx` trạng thái `[CHỜ XÁC NHẬN]` tạo từ kênh `AI đặt lịch giúp` (`TRO_LY_AI`).
- **Thông tin / Quy tắc còn thiếu (nếu có):** **CỰC KỲ QUAN TRỌNG:** Khung giờ trên KidBot AI phải đồng bộ hoàn toàn với **khung giờ 1 tiếng (`07:00 - 21:00`, nghỉ `12:00 - 13:00`, ngưỡng sát giờ `>= 20 phút`)** thay vì hiển thị giờ lẻ 15 phút hay dừng lúc 17:45.

---

### Nhóm 6: Xem danh sách lịch hẹn & Đổi ngày/giờ khám

#### Chức năng 8: Tra cứu & Xem danh sách lịch hẹn của gia đình (Nhánh 1.3 / 2.2.b)
- **Mục đích:** Giúp phụ huynh theo dõi toàn bộ lịch khám của các con theo từng trạng thái rõ ràng để chủ động sắp xếp thời gian hoặc thực hiện đổi/hủy/bổ sung ghi chú.
- **Đối tượng sử dụng:** Phụ huynh đã đăng nhập *(và đề xuất bổ sung cho Khách vãng lai tra cứu bằng Mã đặt lịch + SĐT)*.
- **Thông tin đầu vào:** ID tài khoản / SĐT phụ huynh (+ tùy chọn bộ lọc theo Bé / Trạng thái).
- **Các trường hợp xử lý / rẽ nhánh:**
  + Phân nhóm hiển thị 3 tab rõ ràng: **Lịch sắp tới** (`[CHỜ XÁC NHẬN]`, `[ĐÃ XÁC NHẬN]`, `[ĐÃ TIẾP NHẬN]`), **Lịch sử đã khám** (`[HOÀN TẤT]`), **Lịch đã hủy** (`[ĐÃ HỦY]`, `[HỦY VẮNG]`).
  + Nếu lịch thuộc nhóm đặt nhiều bác sĩ (`BG-...`) -> Hiển thị liên kết các bác sĩ trong nhóm để khách biết tổng lịch trình.
  + Nếu lịch đã chuyển sang `[ĐÃ TIẾP NHẬN]` hoặc `[ĐANG KHÁM]` / `[HOÀN TẤT]` -> **Khóa** các nút *Đổi giờ / Hủy lịch* từ phía khách, chỉ cho phép *Xem*.
- **Kết quả đầu ra:** Danh sách phiếu đặt lịch đầy đủ: Mã hẹn, Tên bé, Bác sĩ, Buồng khám, Ngày, Khung giờ 1 tiếng, Loại lịch hẹn, Ghi chú, Trạng thái.
- **Thông tin / Quy tắc còn thiếu (nếu có):** Khách vãng lai chưa có tài khoản hiện **không có màn hình tự tra cứu lại** lịch hẹn bằng SĐT + Mã `BOOK-xxxx`.

#### Chức năng 9: Đổi ngày / khung giờ khám trước khi tới quầy (2.2.b — Rẽ 1)
- **Mục đích:** Cho phép phụ huynh chủ động dời lịch sang ngày hoặc khung giờ khác khi gia đình có việc bận mà không cần hủy đặt lại từ đầu.
- **Đối tượng sử dụng:** Phụ huynh sở hữu lịch hẹn.
- **Thông tin đầu vào:** Mã lịch hẹn (khóa sửa), Ngày khám mới (\*), Khung giờ mới (\*), Ghi chú bổ sung (tùy chọn).
- **Các trường hợp xử lý / rẽ nhánh:**
  + Phiếu đang ở `[CHỜ XÁC NHẬN]` hoặc `[ĐÃ XÁC NHẬN]` -> Cho phép đổi.
  + Phiếu đã sang `[ĐÃ TIẾP NHẬN]` (khách đã check-in tại quầy) hoặc `[ĐANG KHÁM]`, `[HOÀN TẤT]`, `[ĐÃ HỦY]` -> **Chặn đổi**, yêu cầu liên hệ trực tiếp quầy lễ tân.
  + Ngày mới < hôm nay hoặc giờ mới trong ngày đã qua / sát giờ `< 20 phút` hoặc đã kín chỗ với bác sĩ đó -> Báo lỗi và bắt buộc chọn khung giờ trống thực tế.
  + Bác sĩ trên phiếu hiện đang Tạm nghỉ vào ngày mới -> Cảnh báo để khách chọn ngày khác hoặc chọn sang bác sĩ khác.
  + Đổi thành công -> Cập nhật ngày/giờ mới, gửi thông báo Zalo ZNS (nếu đã từng xác nhận có giữ nguyên `[ĐÃ XÁC NHẬN]` hay quay về `[CHỜ XÁC NHẬN]` phải thống nhất với TV2 — khuyến nghị nếu đổi ngày/giờ cần giữ trạng thái rõ ràng hoặc thông báo cho quầy biết).
- **Kết quả đầu ra:** Phiếu hẹn cập nhật Ngày mới + Khung giờ mới + giải phóng slot cũ để người khác đặt.
- **Thông tin / Quy tắc còn thiếu (nếu có):**
  + Chưa quy định **giới hạn số lần được đổi** (VD: tối đa 2 lần/phiếu) và **thời hạn tối thiểu trước giờ hẹn** được tự đổi trên web (VD: trước ≥ 60 phút, sát giờ hơn phải gọi hotline).
  + Form đổi giờ phải tải **lưới slot trống thực tế** của bác sĩ theo ngày mới thay vì dropdown giờ tĩnh.

---

### Nhóm 7: Bổ sung ghi chú & Chủ động Hủy lịch hẹn

#### Chức năng 10: Bổ sung ghi chú gửi Bác sĩ & Chủ động Hủy lịch hẹn (2.2.b — Rẽ 2 & Rẽ 3)
- **Mục đích:**
  + *Ghi chú:* Cập nhật diễn biến mới của bé trước giờ khám (VD: *"Bé mới uống hạ sốt Paracetamol 5ml lúc 07:30"* hoặc *"Bé dị ứng mới nổi mẩn"*).
  + *Hủy lịch:* Cho phép phụ huynh tự hủy khi bé khỏe lại hoặc đổi kế hoạch, giúp phòng khám kịp thời nhả slot cho bệnh nhi khác.
- **Đối tượng sử dụng:** Phụ huynh sở hữu lịch hẹn.
- **Thông tin đầu vào:**
  + *Ghi chú:* Mã lịch hẹn (khóa sửa), Nội dung ghi chú gửi bác sĩ (\*).
  + *Hủy lịch:* Mã lịch hẹn (khóa sửa), Lý do hủy (\*).
- **Các trường hợp xử lý / rẽ nhánh:**
  + **Ghi chú:** Cho phép cập nhật khi lịch chưa hoàn tất/hủy (`[CHỜ XÁC NHẬN]`, `[ĐÃ XÁC NHẬN]`, thậm chí `[ĐÃ TIẾP NHẬN]` trước khi bác sĩ kết thúc khám để bác sĩ nắm kịp liều thuốc phụ huynh vừa cho uống ở nhà).
  + **Hủy lịch:** Chỉ cho phép tự hủy khi trạng thái là `[CHỜ XÁC NHẬN]` hoặc `[ĐÃ XÁC NHẬN]`. Nếu đã `[ĐÃ TIẾP NHẬN]` tại quầy -> **Chặn tự hủy online**, báo liên hệ lễ tân xử lý hủy số thứ tự.
  + Hủy phiếu thuộc nhóm nhiều bác sĩ (`BG-...`) -> Hỏi khách muốn *Hủy riêng lịch của 1 bác sĩ* hay *Hủy toàn bộ nhóm lịch*.
- **Kết quả đầu ra:**
  + Ghi chú được lưu và hiển thị ở màn hình tiếp nhận & Bước 1 khám bệnh của Bác sĩ.
  + Hủy lịch chuyển phiếu sang trạng thái **`[ĐÃ HỦY]`**, ghi nhận lý do hủy + giải phóng slot giờ đó + gửi thông báo SMS/ZNS xác nhận hủy.
- **Thông tin / Quy tắc còn thiếu (nếu có):** Chưa quy định ngưỡng thời gian được phép tự hủy online (VD: trước giờ hẹn tối thiểu 60 phút) và chưa có lựa chọn rõ khi hủy 1 phiếu trong nhóm `BG-...`.

---

## ĐẦU VIỆC 2: DANH SÁCH TOÀN BỘ FORM / BIỂU MẪU TRONG LUỒNG KHÁCH HÀNG

Tổng hợp từ 10 chức năng trên, luồng phía Khách hàng có **7 Form hiện hành** + **2 Form đề xuất bổ sung** để khép kín quy trình thực tế:

| STT | Tên Form | Xuất hiện ở màn hình / luồng nào? | Chức năng phục vụ |
| :---: | :--- | :--- | :--- |
| **Form 1A** | **Form Đăng ký tài khoản Phụ huynh** | Trang Đăng ký (Ngả A — Nhánh 1.1) | Chức năng 1 |
| **Form 1B** | **Form Đăng nhập Cổng Phụ huynh** | Trang Đăng nhập (Nhánh 1.3) | Chức năng 2 |
| **Form 2** | **Form Thêm / Sửa Hồ sơ Bệnh nhi** | Trang Hồ sơ Bé / Tài khoản Phụ huynh | Chức năng 3 |
| **Form 3** | **Form Đặt lịch nhanh Trang chủ (Khách vãng lai)** | Mục `#booking` Trang chủ (khi chưa đăng nhập) | Chức năng 4 |
| **Form 4** | **Form Đặt lịch chuyên sâu / Đặt nhanh (Khách đã đăng nhập)** | Trang Đặt lịch (`booking`), Form Trang chủ khi đã đăng nhập, Tab Đặt lịch trong Hồ sơ | Chức năng 5 |
| **Form 5** | **Kịch bản nhập liệu 6 bước trên KidBot AI** | Khung Chat Trợ lý KidBot AI (khi đã đăng nhập) | Chức năng 7 *(+ Hỏi đáp ở CN 6)* |
| **Form 6** | **Form Đổi ngày/giờ khám & Bổ sung ghi chú** | Modal thao tác trên từng thẻ lịch hẹn ở Trang Lịch hẹn của bé | Chức năng 9 & 10 |
| **Form 7** | **Form Hủy lịch hẹn** | Modal Xác nhận Hủy trên từng thẻ lịch hẹn của bé | Chức năng 10 |
| **Form 8 *(Đề xuất thêm)*** | **Form Quên mật khẩu / Lấy lại mật khẩu & Đổi mật khẩu** | Link *"Quên mật khẩu?"* tại Form Đăng nhập & Tab Bảo mật Tài khoản | Bù khuyết bảo mật tài khoản |
| **Form 9 *(Đề xuất thêm)*** | **Form Tra cứu & Tự hủy lịch hẹn cho Khách vãng lai** | Mục *"Tra cứu lịch đã đặt"* trên Header / Trang chủ (không cần đăng nhập) | Bù khuyết cho Khách vãng lai |

---

## ĐẦU VIỆC 3: PHÂN TÍCH CHI TIẾT TỪNG TRƯỜNG THÔNG TIN TRONG MỖI FORM (THEO MẪU 2)

### Form 1A: Form Đăng ký tài khoản Phụ huynh (Màn hình: Đăng ký tài khoản)
- **Trường 1:** `Họ và tên Phụ huynh` | **Bắt buộc (\*)** | Chuỗi chữ, 2–100 ký tự, không chỉ chứa khoảng trắng | Lỗi: *"Vui lòng nhập họ và tên phụ huynh hợp lệ (tối thiểu 2 ký tự)."*
- **Trường 2:** `Số điện thoại` | **Bắt buộc (\*)** | Số di động VN đủ 10 số, bắt đầu bằng `0` (VD: `09/03/07/08/05...`), không trùng SĐT đã có trong DB | Lỗi: *"Số điện thoại không đúng định dạng 10 số."* / *"Số điện thoại này đã được đăng ký, vui lòng đăng nhập."*
- **Trường 3:** `Email` | Tùy chọn | Đúng định dạng email `name@domain.ext` (nếu có nhập) | Lỗi: *"Địa chỉ email không đúng định dạng."*
- **Trường 4:** `Mật khẩu` | **Bắt buộc (\*)** | Tối thiểu 6 ký tự, không toàn khoảng trắng | Lỗi: *"Mật khẩu phải có ít nhất 6 ký tự."*
- **Trường 5:** `Nhập lại mật khẩu` | **Bắt buộc (\*)** | Phải khớp 100% với ô Mật khẩu | Lỗi: *"Mật khẩu nhập lại không khớp."*
- **Trường 6:** `Họ tên Bé (nếu tạo kèm)` | Tùy chọn | Chuỗi 2–100 ký tự (nếu nhập thì nên yêu cầu kèm Ngày sinh bé) | Lỗi: *"Vui lòng nhập đầy đủ họ tên và ngày sinh bé."*
- **Trường 7:** `Ngày sinh Bé (nếu tạo kèm)` | Tùy chọn | `YYYY-MM-DD`, `<= ngày hôm nay` | Lỗi: *"Ngày sinh của bé không được lớn hơn ngày hôm nay."*
- **Các nút thao tác trên Form:** `[Đăng ký tài khoản]`, `[Chuyển sang Đăng nhập]`.
- **Thông tin còn thiếu cần bổ sung:** Trường `Mã xác thực OTP` gửi qua SMS/Zalo để xác minh đúng chủ SĐT; trường `Mối quan hệ với bé` (Bố / Mẹ / Người giám hộ).

---

### Form 1B: Form Đăng nhập Cổng Phụ huynh (Màn hình: Đăng nhập)
- **Trường 1:** `Số điện thoại / Tên đăng nhập` | **Bắt buộc (\*)** | Không rỗng | Lỗi: *"Vui lòng nhập số điện thoại hoặc tên đăng nhập."*
- **Trường 2:** `Mật khẩu` | **Bắt buộc (\*)** | Không rỗng | Lỗi: *"Vui lòng nhập mật khẩu."*
- **Các nút thao tác trên Form:** `[Đăng nhập]`, `[Đăng ký ngay]`, *(Đề xuất thêm: `[Quên mật khẩu?]`)*.
- **Thông tin còn thiếu cần bổ sung:** Thiếu cơ chế giới hạn số lần nhập sai mật khẩu (VD: khóa tạm 5 phút nếu sai > 5 lần) và link khôi phục mật khẩu.

---

### Form 2: Form Thêm / Sửa Hồ sơ Bệnh nhi (Màn hình: Hồ sơ Bệnh nhi trong Cổng Phụ huynh)
- **Trường 1:** `Mã định danh bé / ID` *(khi Sửa)* | **Hệ thống tự cấp & Khóa sửa** | Mã duy nhất `PAT-xxxx` | *(Không cho sửa)*.
- **Trường 2:** `Họ và tên Bé` | **Bắt buộc (\*)** | Chuỗi chữ 2–100 ký tự | Lỗi: *"Vui lòng nhập họ và tên của bé."*
- **Trường 3:** `Ngày sinh` | **Bắt buộc (\*)** | Định dạng ngày hợp lệ, `<= ngày hôm nay` và tuổi phù hợp Nhi khoa (0–16 tuổi) | Lỗi: *"Ngày sinh không được ở tương lai."* / *"Vui lòng chọn ngày sinh hợp lệ."*
- **Trường 4:** `Giới tính` | **Bắt buộc (\*)** | Giá trị thuộc `{Nam, Nữ}` | Lỗi: *"Vui lòng chọn giới tính của bé."*
- **Trường 5:** `Cân nặng (kg)` | Tùy chọn *(Khuyến nghị nhập)* | Số thập phân `> 0.5` và `<= 120` kg | Lỗi: *"Cân nặng không hợp lệ (0.5 - 120 kg)."*
- **Trường 6:** `Chiều cao (cm)` | Tùy chọn | Số thập phân `>= 30` và `<= 200` cm | Lỗi: *"Chiều cao không hợp lệ (30 - 200 cm)."*
- **Trường 7:** `Tiền sử dị ứng` | Tùy chọn *(Mặc định: "Không ghi nhận")* | Văn bản tối đa 500 ký tự | *(Cảnh báo kiểm tra kỹ nếu bé từng dị ứng thuốc)*.
- **Trường 8:** `Bệnh nền / Tiền sử y khoa` | Tùy chọn *(Mặc định: "Không có")* | Văn bản tối đa 500 ký tự | *(Không báo lỗi nếu bỏ trống)*.
- **Các nút thao tác trên Form:** `[Lưu Hồ sơ Bé]`, `[Hủy / Đóng]`.
- **Thông tin còn thiếu cần bổ sung:** Thiếu trường `Mối quan hệ người giám hộ` (Bố/Mẹ/Ông/Bà) và `Nhóm máu` đồng bộ với bước khám của Bác sĩ.

---

### Form 3: Form Đặt lịch nhanh Trang chủ — Khách vãng lai (Màn hình: Trang chủ `#booking` khi chưa đăng nhập)
- **Trường 1:** `Họ tên Phụ huynh` | **Bắt buộc (\*)** | Chuỗi 2–100 ký tự | Lỗi: *"Vui lòng nhập họ tên phụ huynh."*
- **Trường 2:** `Số điện thoại` | **Bắt buộc (\*)** | Đúng 10 số di động VN (`0xxxxxxxxx`), không nằm trong danh sách tài khoản bị khóa | Lỗi: *"Số điện thoại phải đủ 10 chữ số hợp lệ."* / *"Tài khoản gắn với SĐT này đang bị tạm khóa."*
- **Trường 3:** `Ngày khám` | **Bắt buộc (\*)** | `>= ngày hiện tại` (`min = hôm nay`) | Lỗi: *"Không thể đặt lịch cho ngày trong quá khứ."*
- **Trường 4:** `Khung giờ dự kiến` | **Bắt buộc (\*)** | Bước 1 giờ trong `[07:00 - 21:00]` (trừ nghỉ trưa `12:00 - 13:00`). Nếu `Ngày = hôm nay`: `giờ bắt đầu >= giờ hiện tại` VÀ nếu là khung giờ đang chạy thì thời gian còn lại trong khung **≥ 20 phút** | Lỗi: *"Khung giờ này đã qua hoặc đã sát giờ hết khung, vui lòng chọn khung giờ tiếp theo."*
- **Trường 5:** `Tùy chọn Bác sĩ` | Tùy chọn *(Mặc định: "-- Nhân viên tự sắp xếp bác sĩ --")* | ID bác sĩ đang `Sẵn sàng` (loại bỏ BS đang `Tạm nghỉ`) hoặc rỗng | Lỗi: *"Bác sĩ này hiện đang tạm nghỉ, vui lòng chọn bác sĩ khác hoặc để nhân viên sắp xếp."*
- **Trường 6:** `Ghi chú / Triệu chứng sơ bộ` | Tùy chọn | Văn bản tối đa 255 ký tự | Lỗi: *"Ghi chú tối đa 255 ký tự."*
- **Các nút thao tác trên Form:** `[Xác nhận Đặt lịch khám]`.
- **Thông tin còn thiếu cần bổ sung:**
  + Trường tùy chọn `Tên Bé` và `Độ tuổi / Tháng tuổi` (giúp bác sĩ/lễ tân chuẩn bị đúng chuyên khoa sơ sinh hay nhi lớn).
  + Trường tùy chọn `Chuyên khoa / Nhu cầu khám` (Nhi tổng quát / Hô hấp / Tiêu hóa / Dinh dưỡng...) để khi khách chọn *"Nhân viên tự sắp xếp"* vẫn phân đúng bác sĩ chuyên môn.
  + Trường `Mã OTP xác nhận` (hoặc Captcha/Giới hạn lượt/SĐT) để chống đặt lịch ảo.
  + Khi khách chọn bác sĩ + ngày + khung giờ đã kín chỗ: cần trả về cảnh báo kín lịch rõ ràng để khách chọn giờ khác (không tự âm thầm dời sang giờ lạ).

---

### Form 4: Form Đặt lịch cho Khách đã đăng nhập (Màn hình: Đặt lịch chuyên sâu / Trang chủ đã đăng nhập / Tab Đặt lịch)
- **Trường 1:** `Phụ huynh & SĐT liên hệ` | **Hệ thống tự điền & Khóa sửa** | Lấy từ tài khoản đang đăng nhập | *(Khóa sửa để đảm bảo chính chủ)*.
- **Trường 2:** `Chọn Bé khám` | **Bắt buộc (\*)** | Phải thuộc danh sách hồ sơ bé của đúng tài khoản đang đăng nhập | Lỗi: *"Vui lòng chọn hồ sơ bé hợp lệ (hoặc thêm hồ sơ bé trước)."*
- **Trường 3:** `Chọn Bác sĩ` | **Bắt buộc (\*)** | Tick chọn **≥ 1 Bác sĩ** đang hoạt động (các BS tạm nghỉ bị khóa/làm mờ) | Lỗi: *"Vui lòng chọn ít nhất một bác sĩ."* / *"Bác sĩ [Tên] hiện đang tạm nghỉ."*
- **Trường 4:** `Ngày khám` | **Bắt buộc (\*)** | `>= ngày hôm nay` | Lỗi: *"Không thể đặt lịch cho ngày trong quá khứ."*
- **Trường 5:** `Khung giờ khám` | **Bắt buộc (\*) khi chọn 1 BS** *(Tự ẩn & tự phân bổ khi chọn ≥ 2 BS)* | Lưới slot 1 tiếng `07:00 - 21:00` (trừ `12:00 - 13:00`); chặn slot quá khứ, slot sát giờ `< 20 phút` và slot đã kín chỗ | Lỗi: *"Khung giờ này đã kín hoặc đã qua, vui lòng chọn khung giờ khác."*
- **Trường 6:** `Lý do khám / Triệu chứng` | **Bắt buộc (\*)** | Chuỗi 2–255 ký tự, không để trống | Lỗi: *"Vui lòng nhập triệu chứng hoặc lý do khám của bé."*
- **Trường 7:** `Ghi chú thêm gửi Bác sĩ` | Tùy chọn | Văn bản tối đa 500 ký tự | *(Không bắt buộc)*.
- **Các nút thao tác trên Form:** `[Xác Nhận Đặt Lịch Hẹn]`, `[+ Thêm hồ sơ bé]` (khi cần thêm bé).
- **Thông tin còn thiếu cần bổ sung:**
  + Khi chọn **≥ 2 Bác sĩ**: Cần hiển thị **khung giờ dự kiến cho từng BS** (tránh trùng cùng 1 giờ) và cảnh báo khách xác nhận trước khi gửi.
  + Cần bổ sung check **trùng lịch chính bé đó** trong cùng khung giờ/ngày (tránh phụ huynh bấm đúp gửi tạo 2 lịch giống hệt nhau cho cùng 1 bé).
  + Trên Form Đặt nhanh Trang chủ (khi đã đăng nhập) & Tab Hồ sơ: Cần gọi API kiểm tra slot kín/trống đồng bộ với Trang Đặt lịch chuyên sâu.

---

### Form 5: Kịch bản nhập liệu 6 bước trên Trợ lý KidBot AI (Màn hình: Khung Chat KidBot AI — đã đăng nhập)
*(Khách có thể gõ **`hủy`** hoặc **`dừng`** ở bất kỳ bước nào để thoát quy trình)*

- **Bước 1 — Chọn Bé:**
  + *Câu hỏi AI:* Hiển thị danh sách đánh số `1, 2...` các bé của tài khoản → yêu cầu nhập STT hoặc tên bé.
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)**, khớp với 1 hồ sơ bé thuộc tài khoản | *Lỗi:* *"Không tìm thấy bé theo lựa chọn, vui lòng nhập đúng STT trong danh sách (hoặc gõ 'hủy')."*
- **Bước 2 — Triệu chứng / Lý do khám:**
  + *Câu hỏi AI:* *"Bé đang gặp triệu chứng hay cần khám vấn đề gì ạ?"*
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)**, chuỗi 2–255 ký tự | *Lỗi:* *"Vui lòng mô tả ngắn gọn lý do khám cho bé."*
- **Bước 3 — Chọn Bác sĩ:**
  + *Câu hỏi AI:* Hiển thị danh sách đánh số các BS đang sẵn sàng (kèm chuyên khoa) → yêu cầu chọn STT BS.
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)**, đúng 1 BS đang mở nhận lịch | *Lỗi:* *"Bác sĩ không hợp lệ hoặc đang tạm nghỉ, vui lòng chọn STT khác."*
- **Bước 4 — Chọn Ngày khám:**
  + *Câu hỏi AI:* *"Quý phụ huynh muốn đưa bé đến khám vào ngày nào? (VD: hôm nay, ngày mai, dd/mm/yyyy)"*
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)**, chuyển chuẩn thành ngày `>= hôm nay` | *Lỗi:* *"Không thể đặt ngày trong quá khứ, vui lòng chọn từ hôm nay trở đi."*
- **Bước 5 — Chọn Khung giờ khám:**
  + *Câu hỏi AI:* Liệt kê các khung giờ còn trống hợp lệ của BS đã chọn trong ngày đó → yêu cầu chọn khung giờ.
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)**, khớp khung giờ 1 tiếng `07:00 - 21:00` (trừ `12:00 - 13:00`), còn trống, chưa qua và sát giờ `>= 20p` | *Lỗi:* *"Khung giờ này đã kín hoặc không hợp lệ, vui lòng chọn 1 trong các khung còn trống phía trên."*
- **Bước 6 — Xác nhận chốt lịch:**
  + *Câu hỏi AI:* Tóm tắt đầy đủ (Bé, Bác sĩ, Ngày, Khung giờ, Triệu chứng) → yêu cầu gõ **`"xác nhận"`**.
  + *Kiểu & Hợp lệ:* **Bắt buộc (\*)** đúng xác nhận (hoặc `"hủy"`/`"dừng"`) | *Lỗi:* *"Vui lòng gõ 'xác nhận' để hoàn tất hoặc 'hủy' để thoát."*
- **Thông tin còn thiếu cần bổ sung:** Đồng bộ bước nhảy khung giờ trên AI về **1 giờ (`07:00 - 21:00`)** & quy tắc **sát giờ 20p**; hỗ trợ đặt ≥ 2 bác sĩ qua AI (nếu cần) và thêm nút bấm chọn nhanh trên chat thay vì bắt gõ tay toàn bộ.

---

### Form 6: Form Đổi ngày / giờ khám & Bổ sung ghi chú (Màn hình: Modal trên Trang Lịch hẹn của bé)
- **Trường 1:** `Mã lịch hẹn & Tên Bé & Bác sĩ` | **Hệ thống tự điền & Khóa sửa** | Hiển thị cố định để khách không đổi nhầm phiếu | *(Khóa sửa)*.
- **Trường 2:** `Ngày khám mới` | **Bắt buộc (\*)** *(khi dời lịch)* | `>= ngày hôm nay` | Lỗi: *"Ngày dời lịch không được ở trong quá khứ."*
- **Trường 3:** `Khung giờ trống mới` | **Bắt buộc (\*)** *(khi dời lịch)* | Lưới slot trống thực tế theo **Bác sĩ & Ngày mới** (`07:00 - 21:00`, trừ `12:00 - 13:00`, còn trống, không quá khứ, sát giờ `>= 20p`) | Lỗi: *"Khung giờ mới đã kín hoặc đã qua, vui lòng chọn khung giờ khác."*
- **Trường 4:** `Ghi chú gửi Bác sĩ` | Tùy chọn *(Bắt buộc nếu chỉ dùng modal thêm ghi chú)* | Tối đa 500 ký tự | Lỗi: *"Nội dung ghi chú không được vượt quá 500 ký tự."*
- **Các nút thao tác trên Form:** `[Xác nhận Đổi lịch / Lưu ghi chú]`, `[Đóng]`.
- **Thông tin còn thiếu cần bổ sung:** Quy định khóa nút đổi giờ nếu phiếu đã sang `[ĐÃ TIẾP NHẬN]` hoặc cách giờ hẹn `< 60 phút`; quy định giới hạn số lần tự đổi; hiển thị cảnh báo nếu bác sĩ đó nghỉ vào ngày mới.

---

### Form 7: Form Hủy lịch hẹn (Màn hình: Modal Xác nhận Hủy trên Trang Lịch hẹn của bé)
- **Trường 1:** `Mã lịch hẹn` | **Hệ thống tự điền & Khóa sửa** | Mã `BOOK-xxxx` | *(Khóa sửa)*.
- **Trường 2:** `Thông tin tóm tắt lịch (Bé, Bác sĩ, Ngày/Giờ)` | **Hệ thống tự điền & Khóa sửa** | Chỉ đọc để khách đối chiếu trước khi hủy | *(Khóa sửa)*.
- **Trường 3:** `Lý do hủy lịch` | **Bắt buộc (\*)** | Có các gợi ý nhanh (Bé đã đỡ / Gia đình bận đột xuất / Đặt nhầm giờ) + ô nhập tự do 3–255 ký tự | Lỗi: *"Vui lòng chọn hoặc nhập lý do hủy lịch hẹn."*
- **Trường 4 *(Nếu thuộc nhóm nhiều BS `BG-...`)*:** `Phạm vi hủy` | **Bắt buộc (\*) khi là nhóm** | `Hủy riêng phiếu BS này` hoặc `Hủy toàn bộ nhóm lịch` | *(Bắt buộc chọn 1)*.
- **Các nút thao tác trên Form:** `[Xác nhận Hủy lịch]`, `[Quay lại]`.
- **Thông tin còn thiếu cần bổ sung:** Chặn hủy online khi lịch đã sang `[ĐÃ TIẾP NHẬN]` (khách đã đến quầy nhận STT) và quy định thời gian tối thiểu trước giờ hẹn được tự hủy.

---

## ĐẦU VIỆC 4: BẢNG RÀ SOÁT CÁC DỮ LIỆU & QUY TẮC CÒN THIẾU TOÀN LUỒNG (THEO MẪU 3)

| STT | Điểm thiếu / Bất cập phát hiện | Ảnh hưởng nếu không bổ sung khi thiết kế / vận hành | Đề xuất bổ sung cụ thể |
| :-: | :--- | :--- | :--- |
| **1** | **Form Đặt nhanh Khách vãng lai thiếu `Tên bé / Tháng tuổi` (tùy chọn) & `Chuyên khoa`** | Khi khách chọn *"Nhân viên tự sắp xếp bác sĩ"*, TV2 không biết bé là trẻ sơ sinh hay trẻ lớn và cần khám Hô hấp, Tiêu hóa hay Dinh dưỡng để chọn đúng bác sĩ ngay mà không phải gọi hỏi lại nhiều lần. | Thêm 2 trường tùy chọn vào **Form 3**: `Tên / Tuổi bé` và `Chuyên khoa mong muốn` (Nhi tổng quát, Hô hấp, Tiêu hóa, Dinh dưỡng, Tai Mũi Họng...). |
| **2** | **Chưa có cơ chế chống đặt lịch rác (Spam) cho Khách vãng lai** | Khách vãng lai không cần đăng nhập; kẻ xấu hoặc người thử nghiệm có thể gửi hàng loạt lịch giả làm kín hết slot trống thực tế của bác sĩ, ảnh hưởng khách thật. | Bổ sung **giới hạn tối đa 2–3 lịch chờ xác nhận/ngày trên 1 SĐT** và/hoặc yêu cầu **xác thực OTP SMS/Zalo** hoặc Captcha với khách vãng lai; đồng thời **không gắn tạo hồ sơ bé thật** trước khi TV2 duyệt. |
| **3** | **Khách vãng lai chưa có cách tự tra cứu / hủy lại lịch vừa đặt** | Khách vãng lai đặt nhầm giờ hoặc bận đột xuất không có tài khoản nên không tự xem mã lịch hay tự hủy được (dẫn đến lịch ảo/No-show hoặc phải gọi hotline). | Thêm **Form 9: Tra cứu lịch vãng lai** ở mục Đặt lịch/Header: nhập **`SĐT` + `Mã BOOK-xxxx`** (+ OTP ngắn nếu cần) để xem trạng thái, thêm ghi chú hoặc hủy lịch trước khi tiếp nhận. |
| **4** | **Chưa thống nhất giới hạn thời gian & số lần được phép Đổi / Hủy lịch** | Khách có thể sát giờ khám 5 phút mới bấm hủy hoặc đổi lịch 5–6 lần liên tục làm phòng khám mất cơ hội nhận khách khác, khó điều phối buồng trực. | Quy định rõ: Tự đổi/hủy online **trước giờ hẹn ≥ 60 phút** và tối đa **2 lần đổi/phiếu**; dưới 60 phút chỉ cho gọi Hotline để TV2 xử lý. |
| **5** | **Chưa có trường `Mối quan hệ người giám hộ` trong Đăng ký & Hồ sơ bé** | Thực tế ông/bà hoặc người thân đưa bé đi khám rất phổ biến; nếu chỉ lưu mặc định "Phụ huynh" dễ nhầm vai trò khi đối chiếu ở quầy hoặc ký xác nhận thủ thuật. | Bổ sung trường `Vai trò / Mối quan hệ với bé` (`Bố`, `Mẹ`, `Ông/Bà`, `Người giám hộ khác`) tại **Form 1A / Form 2**. |
| **6** | **Thiếu luồng `Quên mật khẩu` & `Đổi mật khẩu`** | Phụ huynh cũ quên mật khẩu không thể tự lấy lại tài khoản, buộc phải tạo tài khoản mới bằng SĐT khác (gây phân mảnh hồ sơ bệnh nhi cũ) hoặc đặt lại qua vãng lai. | Bổ sung **Form 8: Quên mật khẩu (qua OTP SĐT / Email) & Đổi mật khẩu** ngay tại màn hình Đăng nhập & Tài khoản. |
| **7** | **Khung giờ trên KidBot AI chưa đồng bộ chuẩn Web (`07:00–21:00`, bước 1h, sát giờ `>= 20p`)** | Nếu Web đặt theo khung 1 tiếng (`07:00 - 21:00`, nghỉ `12:00 - 13:00`) còn KidBot AI lại hiển thị bước 15 phút (hoặc dừng ở 17:45) sẽ gây lệch slot kiểm tra trùng với thành viên 2 và Bác sĩ. | Thống nhất **1 bộ hàm lấy slot trống duy nhất** cho cả Form Web, Form Đổi giờ và KidBot AI (`07:00 - 21:00`, trừ `12:00 - 13:00`, bước 1 tiếng, sát giờ `>= 20p`). |
| **8** | **Chưa chốt quy tắc khóa thao tác của Khách khi TV2 chuyển sang `[ĐÃ TIẾP NHẬN]` & trường hợp đặt ≥ 2 BS** | Nếu TV2 đã tiếp nhận và phát STT tại quầy mà trên Web khách vẫn bấm *Đổi giờ* hoặc *Hủy* được sẽ làm hỏng trạng thái hàng đợi và mất ca bên Bác sĩ; hoặc khi đặt trùng giờ 1 bé với nhiều BS trong cùng 1 lúc. | Khi phiếu sang **`[ĐÃ TIẾP NHẬN]`**: Hiển thị badge *"Đã tiếp nhận tại quầy — Đang chờ khám"*, **khóa vĩnh viễn nút Đổi giờ & Hủy**, chỉ giữ quyền **Xem chi tiết** và **Xem ghi chú**. Chặn đặt 2 lịch trùng khung giờ cho cùng 1 bé. |
| **9** | **Xử lý khi khung giờ khách vãng lai chọn đã kín chỗ & kiểm tra TK bị khóa theo SĐT** | Nếu hệ thống tự âm thầm đẩy sang giờ khác mà không báo khách, khách sẽ đi nhầm giờ. Nếu tài khoản phụ huynh đang bị khóa mà vẫn đặt được qua form vãng lai sẽ lọt qua kiểm soát khóa tài khoản. | Khung giờ kín phải **báo lỗi rõ ràng** để khách chọn giờ khác (hoặc hiện gợi ý *"Khung giờ trống gần nhất: 10:00 - 11:00 — Bạn có muốn chuyển không?"*); đồng thời check `SĐT bị khóa` ngay ở Form Vãng lai. |

---

## BÀN GIAO RANH GIỚI & THỐNG NHẤT VỚI THÀNH VIÊN 2 (NHÂN VIÊN)

### 1. Bộ dữ liệu Phiếu đặt lịch Thành viên 1 bàn giao sang Thành viên 2 (`[CHỜ XÁC NHẬN]`)

| Nhóm dữ liệu | Trường bàn giao | Giá trị từ Khách Vãng lai (Nhánh 1.1) | Giá trị từ Khách có Tài khoản (Nhánh 1.3) | Thành viên 2 dùng để làm gì? |
| :--- | :--- | :--- | :--- | :--- |
| **Định danh phiếu** | `ma_dat_lich`, `ma_nhom_dat_lich`, `kenh_dat` | `BOOK-xxxx`, `NULL`, `KHACH_VANG_LAI` | `BOOK-xxxx`, `BG-...` (nếu ≥ 2 BS), `WEB_ONLINE` / `TRO_LY_AI` | Tách tab *Khách vãng lai* vs *Lịch hẹn chính thức*; xác nhận gộp nhóm nhiều BS |
| **Liên hệ** | `ten_phu_huynh`, `sdt_lien_he`, `moi_quan_he` | Khách nhập bắt buộc | Lấy từ tài khoản (khóa sửa) | Gọi điện xác thực lịch Online / Tra cứu khi tới quầy |
| **Bệnh nhi** | `ma_benh_nhi` *(nullable)*, `ten_be_tam`, `tuoi_so_bo` | `NULL` (hoặc tên/tuổi sơ bộ nếu nhập) — **chưa tạo hồ sơ giả** | Bắt buộc có `ma_benh_nhi` chính thức | TV2 thu thập đủ thông tin tạo hồ sơ chính thức cho vãng lai khi duyệt/tiếp nhận |
| **Lịch khám** | `chuyen_khoa`, `danh_sach_bac_si` *(nullable)*, `ngay_kham`, `khung_gio` | Có thể trống BS (*"NV tự xếp"*) + Chuyên khoa mong muốn | Bắt buộc có 1 hoặc N Bác sĩ + Ngày + Khung giờ 1h | Phân bổ BS (nếu vãng lai chưa chọn), kiểm tra BS nghỉ đột xuất |
| **Lâm sàng & Trạng thái** | `ly_do_kham`, `ghi_chu_khach_hang`, `trang_thai` | Ghi chú triệu chứng (tùy chọn), **`[CHỜ XÁC NHẬN]`** | Lý do khám (\*), Ghi chú, **`[CHỜ XÁC NHẬN]`** | Xem trước triệu chứng, duyệt xác nhận hoặc hủy lịch ảo |

### 2. Bảng thống nhất 5 Trạng thái Phiếu đặt lịch giữa Thành viên 1 & Thành viên 2

| Mã trạng thái thống nhất | Ai chuyển vào trạng thái này? | Khách hàng (TV1) nhìn thấy & được làm gì? | Nhân viên (TV2) xử lý gì tiếp theo? |
| :--- | :--- | :--- | :--- |
| **`[CHỜ XÁC NHẬN]`** | Khách gửi đặt Online (Nhánh 1.1, 1.3) | Được **Xem**, **Đổi ngày/giờ**, **Thêm ghi chú**, **Hủy lịch** (trước hạn quy định) | Kiểm tra thông tin → Bấm **Xác nhận** (thu thập tên bé nếu vãng lai) hoặc **Hủy** nếu lịch ảo |
| **`[ĐÃ XÁC NHẬN]`** | TV2 duyệt lịch Online (hoặc đặt hộ Offline 1.2, 1.4 tạo thẳng) | Thấy *"Đã giữ chỗ thành công"* · Vẫn được **Đổi giờ / Ghi chú / Hủy** trước hạn quy định *(giải phóng slot)* | Giữ chỗ tại Quản lý lịch hẹn *(CHƯA đẩy lên Bác sĩ)* → Đợi khách tới quầy để bấm **Tiếp nhận** (hoặc báo *Quá giờ* sau 30p) |
| **`[ĐÃ TIẾP NHẬN]`** | TV2 bấm **Tiếp nhận** khi khách có mặt tại quầy | **KHÓA** nút Đổi giờ & Hủy · Hiển thị *"Đã check-in tại quầy — Chờ gọi số"*; chỉ còn xem & cập nhật ghi chú bổ sung | Cấp STT vào **Danh sách Hàng đợi** → Đẩy lên Giai đoạn 3 (Bác sĩ) |
| **`[ĐÃ HỦY]`** | Khách tự hủy ở TV1 hoặc TV2 hủy theo yêu cầu/lịch ảo | Chuyển sang tab *Lịch đã hủy* (kèm lý do hủy); giữ làm lịch sử đối chiếu | Giải phóng slot giờ cho người khác; có thể bấm *Đặt lại* nếu khách đổi ý |
| **`[HỦY VẮNG]`** | TV2 đánh dấu khi khách quá khung hẹn + 30 phút không tới | Hiển thị *"Hủy do quá giờ không đến khám"*; giữ lịch sử nhắc nhở hạn chế bùng lịch | Giải phóng slot giờ trống cho khách tại quầy / lượt đặt mới |

---

## CHECKLIST TỰ RÀ SOÁT TRƯỚC KHI NỘP (PHẦN 6)

- [x] Đã phủ hết 100% nhánh 1.1 (Ngả A, B, C), nhánh 1.3 (Đăng nhập, Tiền kiểm, Quản lý bé, 3 kênh đặt Online) và các thao tác đổi/hủy/ghi chú của khách (2.2.b)?
- [x] Mỗi chức năng (tổng 10 chức năng theo Mẫu 1) đều nêu rõ: Mục đích, Đối tượng sử dụng, Thông tin đầu vào, Các nhánh rẽ/báo lỗi, Kết quả đầu ra và Điểm thiếu?
- [x] Mỗi Form (7 Form hiện hành + 2 Form đề xuất bổ sung theo Mẫu 2) đều ghi rõ từng ô nhập: Bắt buộc (\*), Tùy chọn, Hệ thống tự điền / Khóa sửa, Kiểu dữ liệu & Thông báo lỗi cụ thể?
- [x] Đã ghi rõ toàn bộ điều kiện hợp lệ (SĐT 10 số, ngày >= hôm nay, khung giờ 1h `07:00 - 21:00` nghỉ `12:00 - 13:00`, sát giờ `>= 20p`, BS tạm nghỉ, TK bị khóa, chưa có hồ sơ bé, từ khóa `"hủy"`/`"dừng"` trên AI)?
- [x] Đã rà soát đầy đủ cả 8 điểm nghi vấn + thêm lỗ hổng thực tế theo Mẫu 3 kèm ảnh hưởng và đề xuất khắc phục cụ thể?
- [x] Đã chốt rõ bảng dữ liệu bàn giao & bộ 5 trạng thái (`[CHỜ XÁC NHẬN]`, `[ĐÃ XÁC NHẬN]`, `[ĐÃ TIẾP NHẬN]`, `[ĐÃ HỦY]`, `[HỦY VẮNG]`) để khớp 100% với Thành viên 2?
