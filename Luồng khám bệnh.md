# LUỒNG HOẠT ĐỘNG QUY TRÌNH KHÁM BỆNH

---

## 1. SƠ ĐỒ TỔNG QUAN CHU TRÌNH KHÁM BỆNH (TỪ BẮT ĐẦU ĐẾN KẾT THÚC)

```text
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 1: KHỞI TẠO NHU CẦU KHÁM BỆNH                         [KHÁCH HÀNG] |
|  - Nhánh 1: Đặt lịch hẹn trước (ngày khác hoặc đặt từ xa trong ngày)         |
|             (Khách vãng lai / Khách có tài khoản x Online / Nhân viên đặt hộ)|
|  - Nhánh 2: Đến trực tiếp quầy lễ tân muốn khám ngay trong buổi (Walk-in)    |
+--------------------------------------+---------------------------------------+
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 2: KIỂM SOÁT LỊCH ĐẶT & TIẾP NHẬN TẠI QUẦY              [NHÂN VIÊN]|
|  - Lịch đặt trước: Chuyển vào Trang quản lý lịch đặt (kiểm tra & CRUD)       |
|    + Đặt Online : Bắt buộc nhân viên kiểm tra, xác nhận giữ chỗ              |
|    + Đặt Offline: Do nhân viên đặt hộ -> Bỏ qua bước xác nhận                |
|  - Khi khách có mặt tại quầy: Tra cứu SĐT -> Tạo/bổ sung hồ sơ (nếu thiếu)   |
|    -> Cập nhật sinh hiệu -> Chọn bác sĩ & phân loại ưu tiên -> Vào Hàng đợi  |
+--------------------------------------+---------------------------------------+
                                       |
  ================== ĐIỂM HỘI TỤ: DANH SÁCH HÀNG ĐỢI CHỜ KHÁM =================
  (Chỉ đẩy lên Bác sĩ sau khi đã vào danh sách hàng đợi; từ bước này trở đi,
   mọi trường hợp đặt lịch và tiếp nhận đều đi chung một luồng khám thống nhất)
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 3: KHÁM BỆNH CÙNG BÁC SĨ (3 BƯỚC & CHUYỂN TIẾP)           [BÁC SĨ] |
|  - Tiếp nhận bệnh nhi từ Danh sách ca khám                                   |
|  - Bước 1: Xem thông tin bệnh nhi, sinh hiệu, dị ứng, lịch sử khám cũ        |
|  - Bước 2: Khám lâm sàng, ghi kết quả (AI Scribe) & chỉ định dịch vụ / CLS   |
|    + Chuyển phòng Cận lâm sàng (CLS) -> Chờ kết quả -> Quay lại bác sĩ chính |
|    + Chuyển tiếp bác sĩ khác         -> Quay lại chu trình khám 3 bước mới   |
|  - Bước 3: Kê đơn thuốc (Smart Dosing), hẹn tái khám & Kết thúc ca           |
+--------------------------------------+---------------------------------------+
                  (Chuyển ca bệnh, dịch vụ & đơn thuốc về quầy)
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 4: KIỂM TRA, CHỈNH SỬA, THANH TOÁN & IN ĐƠN            [NHÂN VIÊN] |
|  - Kiểm tra 3 khoản: Tiền khám (1..N BS) + Dịch vụ/CLS + Đơn thuốc           |
|  - Chỉnh sửa hoặc thêm dịch vụ / điều chỉnh đơn thuốc theo thực tế           |
|  - Tính tổng thanh toán -> Thanh toán (Tiền mặt / Thẻ / VietQR)              |
|  - In hóa đơn / phiếu thu / đơn thuốc -> Cấp phát thuốc (FEFO) -> Hoàn tất   |
+------------------------------------------------------------------------------+
```

---

## 2. CHI TIẾT GIAI ĐOẠN 1 & 2: ĐẶT LỊCH, KIỂM SOÁT VÀ TIẾP NHẬN VÀO HÀNG ĐỢI

### 2.1. Cây phân loại nhánh đầu vào

```text
[BẮT ĐẦU: PHỤ HUYNH CÓ NHU CẦU ĐƯA BÉ ĐI KHÁM]
 |
 +-- NHÁNH 1: ĐẶT LỊCH HẸN TRƯỚC (Chưa có mặt tại quầy để khám ngay)
 |    |       (Áp dụng cho cả đặt ngày khác và đặt hẹn từ xa trong ngày)
 |    |
 |    +-- Đối tượng 1: Khách vãng lai (Chưa có tài khoản / Chưa đăng nhập)
 |    |    +-- [1.1] Tự đặt Online trên Website
 |    |    +-- [1.2] Nhờ nhân viên đặt hộ Offline (Điện thoại / Tại quầy)
 |    |
 |    +-- Đối tượng 2: Khách đã có tài khoản (Cổng Phụ huynh)
 |         +-- [1.3] Tự đặt Online (Website / Đặt lịch chuyên sâu / KidBot AI)
 |         +-- [1.4] Nhờ nhân viên đặt hộ Offline (Điện thoại / Tại quầy)
 |
 +-- NHÁNH 2: KHÁCH ĐÃ CÓ MẶT TẠI QUẦY LỄ TÂN (Tiếp nhận để khám ngay)
      |
      +-- Đã có lịch hẹn / lịch tái khám hôm nay?
      |    +-- CÓ  ---------------------------------------------> [Nhánh 2.4]
      |    +-- CHƯA (Khách đến khám trực tiếp trong ngày - Walk-in):
      |         Tra cứu SĐT / Thông tin bé trên hệ thống:
      |         +-- Chưa có tài khoản & Chưa có hồ sơ bé -------> [Nhánh 2.1]
      |         +-- Đã có tài khoản & Đã có hồ sơ bé này -------> [Nhánh 2.2]
      |         +-- Đã có tài khoản nhưng đưa BÉ MỚI đi khám ---> [Nhánh 2.3]
```

---

### 2.2. Sơ đồ rẽ nhánh Nhánh 1 — Đặt lịch hẹn trước & Kiểm soát lịch đặt

#### a) Bốn kịch bản đặt lịch đầu vào

```text
[NHÁNH 1.1: KHÁCH VÃNG LAI - TỰ ĐẶT ONLINE TRÊN WEBSITE]
 |
 +-- Ngả A: Chủ động đăng ký tài khoản mới
 |    |-- Nhập Họ tên, SĐT, Email, Mật khẩu (tùy chọn thêm thông tin bé)
 |    |-- Trùng SĐT đã tồn tại -> Báo lỗi, chuyển sang Đăng nhập
 |    +-- Thành công           -> Đăng nhập -> Chuyển sang [Nhánh 1.3]
 |
 +-- Ngả B: Đặt lịch nhanh trên Trang chủ (không cần đăng nhập)
 |    |-- Nhập: Họ tên phụ huynh (*), SĐT (*), Ngày khám (*), Khung giờ (*),
 |    |         Chọn bác sĩ (hoặc để nhân viên tự sắp xếp), Ghi chú
 |    |-- Nếu chọn ngày hôm nay: Ẩn giờ đã qua; áp dụng giới hạn đặt sát giờ
 |    |   (khung hiện tại còn >= 20 phút mới cho đặt, ngược lại chuyển khung sau)
 |    |-- Rẽ nhánh kiểm tra khi gửi:
 |    |    |-- Thiếu Họ tên phụ huynh hoặc SĐT -> Báo lỗi, không cho đặt
 |    |    |-- Không chọn bác sĩ               -> Ghi nhận để nhân viên sắp xếp
 |    |    |-- Khung giờ đã kín                -> Báo kín, yêu cầu chọn giờ khác
 |    |    +-- Hợp lệ -> Lưu phiếu hẹn [CHỜ XÁC NHẬN] (chưa tạo hồ sơ chính thức)
 |    |                  -> Chuyển vào Trang quản lý lịch đặt của Nhân viên
 |
 +-- Ngả C: Hỏi đáp qua Trợ lý KidBot AI (khi chưa đăng nhập)
      +-- Tư vấn triệu chứng, giờ mở cửa, liều hạ sốt -> Hướng dẫn quay về Ngả A/B


[NHÁNH 1.2: KHÁCH VÃNG LAI - NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE (ĐIỆN THOẠI / QUẦY)]
 |
 +-- Khách gọi điện hoặc trao đổi trực tiếp tại quầy
 +-- Nhân viên nhập nhanh: Tên phụ huynh, SĐT, thông tin bé (nếu có), BS, ngày/giờ
 +-- Rẽ nhánh kiểm tra điều kiện:
 |    |-- Bác sĩ chọn đang tạm nghỉ    -> Báo khách chọn bác sĩ khác
 |    |-- Giờ chọn ở quá khứ           -> Chặn đặt, chọn lại khung giờ tương lai
 |    |-- Khung giờ đã trùng lịch      -> Chọn giờ khác (hoặc ghi đè khi cần)
 |    +-- Bé đã có lịch trong ngày     -> Hỏi khách dời lịch cũ (tránh tạo 2 phiếu)
 +-- Nếu đặt cùng ngày & hỏi "qua khám ngay được không?":
 |    +-- Nhân viên kiểm tra tải buồng hiện tại, báo thời gian chờ & giữ khung gần nhất
 +-- Do nhân viên đặt hộ (Offline) -> BỎ QUA bước chờ xác nhận Online
      -> Lưu thẳng [ĐÃ XÁC NHẬN] tại Trang quản lý lịch đặt (chưa đẩy lên Bác sĩ)


[NHÁNH 1.3: KHÁCH ĐÃ CÓ TÀI KHOẢN - TỰ ĐẶT ONLINE]
 |
 +-- Bước tiền kiểm khi đăng nhập:
 |    |-- Tài khoản đang bị khóa           -> Chặn thao tác đặt lịch
 |    +-- Chưa có hồ sơ bệnh nhi nào       -> Yêu cầu thêm hồ sơ bé trước khi đặt
 |
 +-- Đủ điều kiện -> Khách chọn 1 trong 3 kênh đặt Online:
 |    |-- Kênh 1 (Form Trang chủ / Tab Đặt lịch): Chọn bé, 1 hoặc nhiều BS, ngày/giờ
 |    |-- Kênh 2 (Trang Đặt lịch chuyên sâu):
 |    |    |-- Chọn 1 bác sĩ       -> Xem lưới giờ trống (07:00-21:00, nghỉ 12:00-13:00)
 |    |    +-- Chọn >= 2 bác sĩ    -> Tự xếp khung nối tiếp & gom chung 1 nhóm lịch
 |    +-- Kênh 3 (Trợ lý KidBot AI):
 |         |-- Đặt qua 6 bước: Chọn bé -> Triệu chứng -> BS -> Ngày -> Giờ -> Xác nhận
 |         +-- Gõ "hủy" / "dừng" ở bất kỳ bước nào -> Thoát quy trình đặt lịch
 |
 +-- Nếu đặt trong ngày: Áp dụng quy tắc ẩn giờ đã qua & giới hạn sát giờ (>= 20 phút)
 +-- Gửi thành công -> Lưu phiếu hẹn (hoặc nhóm lịch) [CHỜ XÁC NHẬN] + báo Zalo ZNS
                       -> Chuyển vào Trang quản lý lịch đặt của Nhân viên


[NHÁNH 1.4: KHÁCH ĐÃ CÓ TÀI KHOẢN - NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE]
 |
 +-- Khách gọi điện / nhắn tới quầy, cung cấp SĐT hoặc Tên
 +-- Nhân viên tra cứu SĐT -> Chọn đúng hồ sơ bé cũ (hoặc ghi nhận bé mới nếu có)
 +-- Chọn bác sĩ, ngày/giờ khám, triệu chứng & kiểm tra điều kiện như [Nhánh 1.2]
 +-- Do nhân viên đặt hộ (Offline) -> BỎ QUA bước chờ xác nhận Online
      -> Lưu thẳng [ĐÃ XÁC NHẬN] tại Trang quản lý lịch đặt (chưa đẩy lên Bác sĩ)
```

#### b) Kiểm soát lịch đặt tại Nhân viên và các biến động trước giờ khám

```text
[TRANG QUẢN LÝ LỊCH ĐẶT CỦA NHÂN VIÊN - KIỂM TRA & CRUD THÔNG TIN]
 |
 +-- 1. Phân luồng kiểm soát theo kênh đặt:
 |    |-- Kênh OFFLINE (1.2, 1.4) -> Đã ở trạng thái [ĐÃ XÁC NHẬN] -> Chờ khách tới
 |    +-- Kênh ONLINE  (1.1, 1.3) -> Nhân viên BẮT BUỘC kiểm tra & xác nhận:
 |         |-- Không liên hệ được / Thông tin ảo / Khách đổi ý:
 |         |    -> Hủy lịch (ghi lý do) -> [ĐÃ HỦY] + báo SMS -> [KẾT THÚC]
 |         |-- Khách vãng lai thiếu thông tin bé / giờ chưa khớp:
 |         |    -> Gọi điện chốt thông tin chuẩn (Tên bé, ngày sinh, BS, giờ) -> Xác nhận
 |         +-- Hợp lệ (1 BS hoặc nhóm nhiều BS):
 |              -> Bấm [Xác nhận] (nhóm lịch xác nhận đồng bộ) -> [ĐÃ XÁC NHẬN]
 |              -> Báo Zalo ZNS (LƯU Ý: Chỉ giữ chỗ, CHƯA đẩy lên màn hình Bác sĩ)
 |
 +-- 2. Các tình huống rẽ nhánh TRƯỚC GIỜ KHÁM:
 |    |-- Trước giờ hẹn (VD: 60 phút với lịch trong ngày): Nhắc lịch Zalo/SMS
 |    |-- Khách đổi ngày/giờ khám -> Kiểm tra slot trống tương lai -> Cập nhật + báo ZNS
 |    |-- Khách bổ sung ghi chú   -> Lưu ghi chú gửi bác sĩ (VD: giờ uống thuốc hạ sốt)
 |    |-- Khách chủ động hủy lịch -> Ghi lý do -> [ĐÃ HỦY] -> [KẾT THÚC]
 |    |-- Bác sĩ nghỉ đột xuất    -> Nhân viên điều phối chuyển sang BS thay thế & báo khách:
 |    |    |-- Khách đồng ý BS mới      -> Cập nhật BS trên lịch hẹn, giữ nguyên lịch
 |    |    +-- Khách không đồng ý       -> Dời sang buổi/ngày khác hoặc Hủy lịch
 |    +-- Khách không đến quá giờ quy định (quá khung hẹn + 30 phút):
 |         -> Đánh dấu [HỦY VẮNG] để nhả chỗ cho khách tại quầy -> [KẾT THÚC]
 |
 +-- 3. Khi khách thực tế ĐẾN PHÒNG KHÁM -> Chuyển sang [Nhánh 2.4]
```

---

### 2.3. Sơ đồ rẽ nhánh Nhánh 2 — Tiếp nhận tại quầy & Hội tụ vào Hàng đợi

#### a) Xử lý theo tình trạng tài khoản, hồ sơ và lịch hẹn của khách tại quầy

```text
[NHÁNH 2.1: KHÁCH ĐẾN TRỰC TIẾP - CHƯA CÓ TÀI KHOẢN & CHƯA CÓ HỒ SƠ]
 |
 +-- Lễ tân tra cứu SĐT -> Không tìm thấy dữ liệu
 +-- [AI Bổ sung - tránh tạo trùng hồ sơ khi người nhà khác đưa bé đi dùng SĐT khác]:
 |    Tra cứu chéo lại theo (Họ tên bé + Ngày sinh) trước khi tạo mới:
 |    |-- Tìm thấy hồ sơ bé cũ thuộc SĐT phụ huynh khác:
 |    |    -> Xác minh thông tin, mở đúng hồ sơ cũ (bảo toàn lịch sử dị ứng)
 |    |       và ghi nhận thêm SĐT người đưa đi hôm nay -> Sang [Bước chốt tiếp nhận]
 |    +-- Không tìm thấy hồ sơ nào:
 |         -> Mở form Tạo hồ sơ bệnh nhi mới (bỏ qua bước đặt lịch giữ chỗ):
 |            - Thu thập Phụ huynh : Họ tên (*), SĐT (*)
 |            - Thu thập Bệnh nhi  : Họ tên (*), Ngày sinh (*), Giới tính (*),
 |                                   Cân nặng, Chiều cao, Tiền sử dị ứng, Bệnh nền
 |            -> Lưu hồ sơ chính thức (+ tạo/gắn tài khoản nếu khách có nhu cầu)
 |            -> Sang [Bước chốt tiếp nhận]


[NHÁNH 2.2: KHÁCH ĐẾN TRỰC TIẾP - ĐÃ CÓ TÀI KHOẢN & ĐÃ CÓ HỒ SƠ BÉ NÀY]
 |
 +-- Lễ tân tra cứu SĐT / Tên bé / Mã bệnh nhi -> Hiện danh sách các bé thuộc gia đình
 +-- Đối chiếu đúng [Tên bé + Ngày sinh] (tránh chọn nhầm anh/chị/em cùng SĐT)
 +-- Kiểm tra trạng thái tài khoản:
 |    |-- Tài khoản đang bị khóa -> Báo quản lý xử lý trước khi tiếp nhận
 |    +-- Tài khoản bình thường  -> Mở hồ sơ bé (kế thừa sẵn dị ứng & lịch sử cũ)
 |                                  -> Sang [Bước chốt tiếp nhận]


[NHÁNH 2.3: KHÁCH ĐẾN TRỰC TIẾP - ĐÃ CÓ TÀI KHOẢN NHƯNG ĐƯA BÉ MỚI ĐI KHÁM]
 |
 +-- Lễ tân tra cứu SĐT -> Chỉ thấy hồ sơ bé cũ, chưa có tên bé mới
 +-- Không tiếp nhận đè lên hồ sơ bé cũ
 +-- Bấm Tạo hồ sơ bệnh nhi mới với ĐÚNG SĐT phụ huynh hiện có + thông tin bé mới
 +-- Hệ thống tự gắn hồ sơ bé mới vào chung tài khoản phụ huynh cũ (không tạo trùng TK)
 +-- Chọn đúng hồ sơ bé mới vừa tạo -> Sang [Bước chốt tiếp nhận]


[NHÁNH 2.4: KHÁCH ĐẾN QUẦY ĐÃ CÓ LỊCH HẸN / LỊCH TÁI KHÁM]
 |   (Gồm lịch hẹn từ Nhánh 1 và lịch tái khám bác sĩ hẹn trước
 |    [AI Bổ sung - nối vòng tái khám từ Giai đoạn 3])
 |
 +-- Lễ tân tra cứu SĐT / Mã đặt lịch -> Kiểm tra phiếu hẹn tìm thấy:
 |
 +-- (A) Phiếu hẹn hôm nay ở trạng thái [ĐÃ XÁC NHẬN]:
 |    |-- Đến đúng giờ (+/- 15 phút) -> Tiếp nhận ngay, ưu tiên thứ tự theo lịch hẹn
 |    |-- Đến sớm (> 30 phút)        -> BS rảnh: tiếp nhận luôn | BS đông: hẹn chờ gần giờ
 |    |-- Đến trễ khung giờ hẹn      -> Xếp cuối hàng đợi khung thực tế hoặc đổi BS trống
 |    +-- Lịch đặt nhóm nhiều bác sĩ -> Nạp đầy đủ toàn bộ các bác sĩ vào 1 lượt tiếp nhận
 |
 +-- (B) Phiếu đặt Online sát giờ đang [CHỜ XÁC NHẬN] (chưa kịp duyệt):
 |    +-- Thực hiện [CHECK-IN GỘP 1 BƯỚC]: Xác nhận phiếu + kiểm tra/bổ sung hồ sơ
 |        và tiếp nhận trực tiếp (không tạo thêm ca trùng)
 |
 +-- (C) [AI Bổ sung - xử lý khách đi nhầm ngày hẹn (đến sớm hơn hoặc trễ sang ngày khác)]:
 |    |-- Khách muốn khám ngay hôm nay -> Đóng/dời phiếu hẹn ngày khác về hôm nay
 |    |                                   và tiếp nhận như khám trong ngày (tránh trùng lịch)
 |    +-- Khách quay lại đúng ngày hẹn -> Giữ nguyên phiếu hẹn cũ -> [KẾT THÚC]
 |
 +-- Kiểm tra hồ sơ trên phiếu hẹn trước khi chốt:
      |-- Chưa có hồ sơ chính thức (vãng lai) -> Thu thập đủ thông tin tạo hồ sơ bé
      +-- Đã có hồ sơ                         -> Đối chiếu đúng bé -> Sang [Bước chốt tiếp nhận]
```

#### b) Bước chốt tiếp nhận — Hội tụ mọi nhánh vào Danh sách Hàng đợi

```text
[BƯỚC CHỐT TIẾP NHẬN TẠI QUẦY LỄ TÂN]
 |
 +-- [AI Bổ sung - phụ huynh đưa đồng thời nhiều bé (2-3 anh/chị/em) cùng đi khám]:
 |    Tách riêng mỗi bé thành 1 hồ sơ và 1 lượt tiếp nhận/STT độc lập
 |    (có thể xếp liền kề cùng 1 bác sĩ để phụ huynh thuận tiện chăm sóc)
 |
 +-- 1. Đo và cập nhật sinh hiệu thực tế: Thân nhiệt, cân nặng, chiều cao, triệu chứng
 |
 +-- 2. Chọn Bác sĩ & kiểm tra điều kiện buồng khám:
 |    |-- Bác sĩ trên lịch vừa nghỉ/khóa -> Chặn tiếp nhận, đổi BS cùng chuyên khoa
 |    |-- Khách muốn khám thêm chuyên khoa khác -> Chọn >= 2 BS, gom chung 1 nhóm khám
 |    |-- [AI Bổ sung - phòng khám hết công suất buổi / sát giờ đóng cửa / giờ nghỉ trưa]:
 |    |    Nếu không phải cấp cứu -> Tư vấn đặt lịch hẹn sang buổi sau hoặc ngày khác
 |    |                              (chuyển về [Nhánh 1.2 / 1.4]) -> [KẾT THÚC]
 |    +-- Đủ điều kiện -> Báo rõ thời gian chờ dự kiến cho phụ huynh
 |
 +-- 3. Đánh giá phân loại ưu tiên (Triage):
 |    |-- [AI Bổ sung - ca cấp cứu nặng vượt khả năng chuyên môn phòng khám]:
 |    |    (VD: suy hô hấp nặng, co giật liên tục, sốc phản vệ)
 |    |    -> Sơ cứu khẩn cấp + lập giấy chuyển tuyến bệnh viện -> [KẾT THÚC]
 |    |-- Bé sốt cao (>= 39 độ C), khó thở, mệt lả cần khám gấp:
 |    |    -> Gắn cờ [ƯU TIÊN TRIAGE] kèm lý do -> Đẩy lên đầu Hàng đợi
 |    +-- Khám thông thường:
 |         -> Xếp vào Hàng đợi theo quy tắc thứ tự (ưu tiên xen kẽ khách hẹn đúng giờ)
 |
 +-- 4. Xác nhận tiếp nhận:
      -> Mở bệnh án nháp [CHỜ KHÁM] (1 hoặc nhiều bệnh án chung nhóm nếu khám nhiều BS)
      -> Cấp STT & đưa vào [DANH SÁCH HÀNG ĐỢI]
      -> HỘI TỤ TOÀN BỘ SANG [MỤC 3: LUỒNG KHÁM BỆNH THỐNG NHẤT]
```

---

## 3. LUỒNG KHÁM BỆNH THỐNG NHẤT (SAU KHI ĐÃ VÀO HÀNG ĐỢI)

### 3.1. Giai đoạn 3 — Hàng đợi và Quá trình khám bệnh cùng Bác sĩ

```text
[DANH SÁCH HÀNG ĐỢI CHỜ KHÁM (ĐÃ CÓ ĐỦ HỒ SƠ & STT)]
 |
 +-- Các nhánh ngoại lệ phát sinh TRONG LÚC CHỜ:
 |    |-- Bé trở nặng đột ngột tại sảnh -> Lễ tân bật [ƯU TIÊN TRIAGE] -> Đẩy đầu hàng
 |    |-- Bác sĩ nghỉ đột xuất / quá tải -> Lễ tân chuyển ca hàng loạt sang BS khác
 |    |                                     hoặc đổi buổi khám theo yêu cầu khách
 |    |-- Khách cần đổi buồng / bác sĩ   -> Lễ tân điều chuyển BS/buồng trên STT
 |    +-- Khách vắng mặt / tự bỏ về      -> Lễ tân hủy STT (đồng bộ hủy bệnh án nháp
 |                                          & lịch hẹn trong ngày) -> [KẾT THÚC]
 |
 +-- Đến lượt khám: Lễ tân xác nhận có mặt, gọi số (gọi lại nếu cần) -> [ĐANG KHÁM]
 |
 v
[BÁC SĨ TIẾP NHẬN BỆNH NHI TỪ DANH SÁCH CA KHÁM (CA ƯU TIÊN NẰM TRÊN)]
 |
 +-- BƯỚC 1: Xem thông tin bệnh nhi
 |    +-- Xem hồ sơ, cân nặng, thân nhiệt, cảnh báo dị ứng, bệnh nền, lịch sử khám cũ
 |        và cập nhật bổ sung sinh hiệu nếu cần
 |
 +-- BƯỚC 2: Khám lâm sàng, ghi kết quả khám & chỉ định
 |    |-- Khám thực thể, ghi triệu chứng, chẩn đoán (có thể hỗ trợ bằng AI Scribe)
 |    |   và chỉ định dịch vụ thực hiện tại chỗ
 |    +-- Rẽ nhánh xử lý chuyên môn trong Bước 2:
 |         |-- Nhánh A (Cấp cứu chuyển tuyến giữa buổi)
 |         |    [AI Bổ sung - đồng bộ an toàn y khoa]:
 |         |    -> Sơ cứu, lập giấy chuyển viện, chốt hồ sơ -> [KẾT THÚC]
 |         |-- Nhánh B (Không cần chuyển phòng / bác sĩ khác):
 |         |    -> Đi thẳng sang Bước 3
 |         |-- Nhánh C (Cần Xét nghiệm / Thủ thuật tại phòng Cận lâm sàng - CLS):
 |         |    -> Đẩy phiếu chỉ định sang phòng CLS; ca chuyển [CHỜ KẾT QUẢ]
 |         |       (chặn bác sĩ kết thúc ca sớm; có thể hủy mục CLS nếu thay đổi)
 |         |    -> Khách đưa bé sang phòng CLS thực hiện & nhận kết quả
 |         |    -> Quay lại phòng bác sĩ chính đọc kết quả -> Sang Bước 3
 |         +-- Nhánh D (Cần chuyển tiếp Bác sĩ / chuyên khoa khác):
 |              -> Bác sĩ bấm Chuyển tiếp bác sĩ khác -> Mở thêm bệnh án chung nhóm
 |                 cho bác sĩ tiếp nhận
 |              -> QUAY LẠI CHU TRÌNH KHÁM 3 BƯỚC TẠI BÁC SĨ MỚI (Bước 1 -> 2 -> 3)
 |
 +-- BƯỚC 3: Kê đơn thuốc, Hẹn tái khám & Kết thúc ca
      |-- Kê đơn thuốc (hỗ trợ gợi ý liều Smart Dosing theo cân nặng & cảnh báo dị ứng)
      |-- Hẹn tái khám:
      |    |-- Cần tái khám   -> Tự chọn khung giờ trống tạo Lịch tái khám cho bé
      |    +-- Không tái khám -> Bỏ qua bước hẹn
      +-- Chốt kết thúc ca:
           |-- Khám nhiều bác sĩ & còn bác sĩ chưa khám xong:
           |    -> Chưa xuất hóa đơn; chuyển bé sang khám tiếp bác sĩ còn lại
           +-- Khám 1 bác sĩ HOẶC tất cả bác sĩ trong nhóm đã khám xong:
                -> Lưu bệnh án & đẩy toàn bộ dịch vụ, đơn thuốc về lại Nhân viên
                -> Chuyển sang [Giai đoạn 4]
```

---

### 3.2. Giai đoạn 4 — Quay lại Nhân viên: Kiểm tra, Chỉnh sửa, Thanh toán, In đơn & Kết thúc

```text
[NHÂN VIÊN TIẾP NHẬN HỒ SƠ CA BỆNH SAU KHI BÁC SĨ HOÀN TẤT]
 |
 +-- BƯỚC 4.1: Kiểm tra & chỉnh sửa chi phí trước khi thu tiền
 |    |-- Rà soát đầy đủ 3 khoản:
 |    |    (1) Tiền khám (1 hoặc nhiều bác sĩ trong nhóm)
 |    |    (2) Dịch vụ / Cận lâm sàng / Vật tư y tế
 |    |    (3) Đơn thuốc bác sĩ đã kê
 |    +-- Rẽ nhánh chỉnh sửa / bổ sung:
 |         |-- Giữ nguyên -> Tính tổng thanh toán cuối cùng
 |         |-- Khách phát sinh thêm dịch vụ -> Nhân viên chỉnh sửa / thêm dịch vụ
 |         +-- Khách đổi, bỏ bớt hoặc không mua thuốc tại phòng khám:
 |              -> Nhân viên điều chỉnh đơn thuốc (bỏ chọn thuốc để tiền thuốc về 0đ)
 |                 hoặc bổ sung đơn thuốc theo quy định -> Tính lại tổng thanh toán
 |
 +-- BƯỚC 4.2: Thanh toán
 |    |-- Ngoại lệ trước khi thu (hóa đơn lập sai):
 |    |    -> Gửi yêu cầu hủy hóa đơn (Admin duyệt) -> [ĐÃ HỦY] (lập lại hoặc kết thúc)
 |    +-- Thanh toán hợp lệ:
 |         -> Khách thanh toán bằng Tiền mặt / Thẻ tại quầy hoặc quét mã VietQR
 |         -> Xác nhận trạng thái [ĐÃ THANH TOÁN]
 |         -> (Ngoại lệ sau khi đã thu: phát sinh đổi trả/sai sót -> Gửi yêu cầu Hoàn tiền
 |             để Admin phê duyệt)
 |
 +-- BƯỚC 4.3: In đơn & Cấp phát thuốc
 |    |-- Nhân viên bấm In đơn: In Hóa đơn / Phiếu thu / Đơn thuốc giao cho khách
 |    +-- Rẽ nhánh nhận thuốc:
 |         |-- Không có thuốc hoặc không mua thuốc tại phòng khám:
 |         |    -> Khách nhận hóa đơn, đơn thuốc, lịch tái khám -> Sang [Bước 4.4]
 |         +-- Có mua thuốc tại phòng khám:
 |              -> Hóa đơn đã thanh toán mở khóa sang Quầy Dược
 |              -> Dược sĩ kiểm tra tồn kho theo nguyên tắc lô gần hạn nhất (FEFO):
 |                   |-- Đủ thuốc -> Xuất kho, trừ tồn theo lô, giao thuốc & hướng dẫn dùng
 |                   |               -> Sang [Bước 4.4]
 |                   +-- Thiếu / hết thuốc:
 |                        -> Dừng xuất kho, báo Admin/Bác sĩ & xử lý:
 |                           [AI Bổ sung - khép kín dòng tiền khi thiếu thuốc sau thanh toán]:
 |                           + Đổi thuốc thay thế cùng hoạt chất (có xác nhận bác sĩ)
 |                           + Hoặc giao đơn mua ngoài & lập hoàn tiền phần thuốc thiếu
 |
 +-- BƯỚC 4.4: Hoàn tất chu trình & Chăm sóc sau khám
      |-- Đồng bộ Sổ Y bạ điện tử, đơn thuốc, hóa đơn & lịch tái khám lên tài khoản
      |   phụ huynh (với khách đã có tài khoản hoặc vừa đăng ký)
      |-- Khách hàng có thể xem lại hồ sơ, gửi đánh giá chất lượng hoặc khiếu nại
      +-- [KẾT THÚC CHU TRÌNH KHÁM BỆNH]
```

---

## 4. BẢNG TỔNG HỢP CÁC TRƯỜNG HỢP ĐẦU VÀO VÀ ĐIỂM HỘI TỤ

| Nhóm / Nhánh | Đối tượng & Kênh tiếp cận | Bước kiểm soát lịch hẹn | Thao tác chính của Nhân viên Lễ tân | Điểm hội tụ |
| :--- | :--- | :--- | :--- | :--- |
| **1.1** | Khách vãng lai · Đặt Online | Bắt buộc nhân viên kiểm tra & xác nhận | Xác minh thông tin qua điện thoại, duyệt giữ chỗ (hoặc hủy nếu ảo); đến quầy thu thập dữ liệu tạo hồ sơ chính thức | Vào **Hàng đợi** (qua 2.4) |
| **1.2** | Khách vãng lai · Đặt hộ Offline | Bỏ qua bước duyệt xác nhận | Kiểm tra BS nghỉ/trùng giờ/trùng lịch ngày -> Xác nhận ngay; đến quầy bổ sung đủ hồ sơ & sinh hiệu | Vào **Hàng đợi** (qua 2.4) |
| **1.3** | Khách có TK · Đặt Online | Bắt buộc nhân viên kiểm tra & xác nhận | Tiền kiểm TK khóa/có bé; duyệt 1 phiếu hoặc cả nhóm nhiều BS -> Giữ chỗ; đến quầy đối chiếu bé & đo sinh hiệu | Vào **Hàng đợi** (qua 2.4) |
| **1.4** | Khách có TK · Đặt hộ Offline | Bỏ qua bước duyệt xác nhận | Tra SĐT chọn đúng bé cũ (hoặc ghi nhận bé mới), kiểm tra lịch -> Xác nhận ngay; đến quầy đo sinh hiệu | Vào **Hàng đợi** (qua 2.4) |
| **2.1** | Đến trực tiếp · Chưa TK & chưa hồ sơ | Không qua đặt hẹn giữ chỗ | Tra cứu SĐT (và tra chéo Tên + Ngày sinh `[AI Bổ sung]`) -> Tạo hồ sơ bé mới -> Đo sinh hiệu, chọn BS, Triage | Vào thẳng **Hàng đợi** |
| **2.2** | Đến trực tiếp · Có TK & có hồ sơ bé | Không qua đặt hẹn giữ chỗ | Tra SĐT chọn đúng bé -> Kiểm tra trạng thái TK -> Cập nhật sinh hiệu/triệu chứng, chọn BS, Triage | Vào thẳng **Hàng đợi** |
| **2.3** | Đến trực tiếp · Có TK, đưa bé mới | Không qua đặt hẹn giữ chỗ | Không chọn đè bé cũ -> Tạo hồ sơ bé mới gắn chung SĐT tài khoản phụ huynh -> Đo sinh hiệu, chọn BS | Vào thẳng **Hàng đợi** |
| **2.4** | Đến quầy · Đã có lịch hẹn / tái khám | Đã duyệt hoặc Check-in gộp 1 bước | Xử lý đến đúng giờ/sớm/trễ/nhầm ngày `[AI Bổ sung]`; bổ sung hồ sơ nếu thiếu -> Đo sinh hiệu -> Nạp đủ BS | Vào **Hàng đợi** |
| **Mục 3** | Mọi ca bệnh đã vào **Hàng đợi** | Thống nhất 1 luồng duy nhất | Xử lý ngoại lệ lúc chờ -> Bác sĩ khám 3 bước (+ CLS / chuyển BS) -> Quay lại Nhân viên sửa/thêm, thu tiền, in đơn & phát thuốc | **Hoàn tất chu trình** |
