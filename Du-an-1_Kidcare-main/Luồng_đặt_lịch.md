# 📅 Luồng Hoạt Động & Phân Tích Các Trường Hợp Rẽ Nhánh Khi Khách Hàng Đặt Lịch Khám

> **Nguồn đồng bộ Giai đoạn A–C:** [Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt](./Phan_cong_nhom/Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt) (Khung giờ 3 ca động do Admin cấu hình mặc định `08:00-11:00` / `14:00-17:00` / `18:00-20:00`, khóa ca đang diễn ra; bỏ duyệt Online; không dùng mã lịch hẹn/mã bệnh nhi/phát phiếu STT; kiểm soát spam theo Lịch sử khám & 1 lịch mở/bé; đồng bộ 2 chiều real-time TV1 ↔ TV2).

## 1. Tổng Quan Ma Trận Đặt Lịch (2 Đối Tượng × 2 Kênh) & Chu Trình Khép Kín

```text
[KHÁCH HÀNG CÓ NHU CẦU ĐẶT LỊCH KHÁM]
        │  (Áp dụng cho ngày khác HOẶC ca CHƯA BẮT ĐẦU trong ngày;
        │   KHÓA đặt lịch cho ca đang diễn ra -> chuyển Walk-in LT-4)
        │
        ├── Đối tượng 1: KHÁCH VÃNG LAI (Chưa có tài khoản / Chưa đăng nhập)
        │   ├── Kênh 1A: Tự đặt ONLINE trên Website (Luồng KH-1)
        │   └── Kênh 1B: Nhờ nhân viên đặt hộ OFFLINE (điện thoại / tại quầy - Luồng LT-2)
        │
        └── Đối tượng 2: KHÁCH ĐÃ CÓ TÀI KHOẢN (Đã đăng nhập Cổng Phụ huynh)
            ├── Kênh 2A: Tự đặt ONLINE (Trang chủ / Hồ sơ / KidBot AI - Luồng KH-2)
            └── Kênh 2B: Nhờ nhân viên đặt hộ OFFLINE (điện thoại / tại quầy - Luồng LT-2)
                    │
                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ QUẢN LÝ LỊCH HẸN & ĐỒNG BỘ 2 CHIỀU (BỎ BƯỚC DUYỆT ONLINE [CHỜ XÁC NHẬN])    │
│ • Mọi lịch hợp lệ đổ thẳng vào Danh sách Lịch hẹn Lễ tân (ẩn cột trạng thái,│
│   tách Tab "Lịch đã hủy" kèm [Hoàn tác / Đặt lại]); CHƯA đẩy lên Bác sĩ     │
│ • Phân loại Lịch sử khám: Lọc [Chưa có lịch sử khám] để Xóa/Hủy hàng loạt;  │
│   TK [Đã có lịch sử khám] giới hạn 1 lịch mở/bé (đặt trùng -> hỏi đổi lịch) │
└─────────────────────────────────────────────────────────────────────────────┘
                    │  (Đến ngày khám tự đổ sang DS Tiếp nhận & Hàng đợi [CHƯA ĐẾN])
                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ ĐẾN PHÒNG KHÁM: TIẾP NHẬN → BỔ SUNG HỒ SƠ CỐ ĐỊNH → ĐO MỚI SINH HIỆU        │
│ • Đọc Tên bé + SĐT (không dùng mã hẹn/mã bé); khóa Đổi/Hủy TV1 khi check-in │
│ • Thiếu hồ sơ -> [ĐÃ ĐẾN - THIẾU THÔNG TIN] -> Form LT-08 -> Đo mới LT-09   │
│ • Đủ hồ sơ & chỉ số -> [CHỜ KHÁM] (xếp theo giờ đặt / vào trước ở trên)     │
└─────────────────────────────────────────────────────────────────────────────┘
                    │
                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ KHÁM BỆNH CÙNG BÁC SĨ (3 BƯỚC + RẼ NHÁNH CHUYỂN TIẾP PHÒNG / BS KHÁC)       │
│ • BS tiếp nhận từ Danh sách ca → Xem thông tin → Khám/CLS → Kê đơn/Tái khám │
│ • Nếu chuyển phòng CLS hoặc BS khác ──> Quay lại chu trình khám của BS mới  │
└─────────────────────────────────────────────────────────────────────────────┘
                    │
                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ QUAY LẠI NHÂN VIÊN: KIỂM TRA/SỬA DỊCH VỤ & THUỐC → THANH TOÁN → IN ĐƠN      │
│ • Kiểm tra, chỉnh sửa hoặc thêm dịch vụ/đơn thuốc → Tính tổng → Thanh toán  │
│ • In hóa đơn/đơn thuốc     │
│           │
└─────────────────────────────────────────────────────────────────────────────┘
                    │
                    ▼
[HOÀN TẤT CHU TRÌNH KHÁM CỦA KHÁCH ĐẶT LỊCH]
```

---

## 2. Phân Tích Chi Tiết Hành Trình Khách Hàng & Mọi Trường Hợp Rẽ Nhánh

### GIAI ĐOẠN A: KHÁCH HÀNG ĐẶT LỊCH (4 Kịch Bản Đầu Vào)

#### Kịch bản A1: Khách vãng lai (Chưa có tài khoản) — Tự đặt ONLINE trên Website (Luồng KH-1)

```text
[A1. KHÁCH VÃNG LAI ĐẶT ONLINE]
│
├── Ngả 1: Khách chủ động bấm [Đăng ký tài khoản] trước khi đặt (Form KH-01)
│   ├── Thao tác: Nhập Họ tên (*), SĐT (*), Email (tùy chọn), Mật khẩu (*) & Nhập lại (*)
│   │             (+ tùy chọn thông tin bé ban đầu: Tên bé, Ngày sinh, Giới tính)
│   ├── Rẽ nhánh trùng SĐT: Nếu SĐT đã tồn tại ──> Hệ thống báo lỗi, điều hướng sang Đăng nhập
│   └── Thành công ──> Tự đăng nhập thành Khách đã có tài khoản ──> Chuyển sang [Kịch bản A3]
│
└── Ngả 2: Khách đặt nhanh trực tiếp trên Trang chủ — Không cần đăng nhập (Form KH-02)
    ├── Thao tác khách hàng:
    │   ├── Nhập: Họ tên Phụ huynh (*), SĐT (*), Ngày khám (*), Khung giờ khám (*)
    │   ├── Chọn Loại lịch hẹn (*):
    │   │   ├── Khám thường ──> Mặc định "Nhân viên tự sắp xếp" (Chuyên khoa tùy chọn)
    │   │   └── Đích danh BS ──> Chọn 1 hoặc >= 2 BS đang làm việc (nhiều BS tự xếp nối tiếp)
    │   ├── Ghi chú / Triệu chứng sơ bộ (tùy chọn)
    │   └── Quy tắc 3 ca trong ngày (Admin cấu hình: mặc định 08:00-11:00 / 14:00-17:00 / 18:00-20:00):
    │       KHÓA hoàn toàn ca đang diễn ra & ẩn giờ đã qua (muốn khám ngay trong ca hiện tại
    │       ──> mời đến quầy tiếp nhận trực tiếp theo Luồng LT-4 Walk-in)
    │
    └── Các trường hợp rẽ nhánh xảy ra ngay lúc gửi đơn:
        ├── [Rẽ 1 - Thiếu trường bắt buộc / SĐT sai 10 số] ──> Hệ thống báo lỗi, chặn đặt
        ├── [Rẽ 2 - Khung giờ khách chọn đã kín / BS nghỉ]
        │   ├── Luồng chuẩn: Báo rõ khung giờ kín / BS nghỉ để khách chọn giờ hoặc BS khác
        │   └── [Code hiện tại]: Tự đẩy sang slot trống gần nhất mà chưa hỏi xác nhận lại khách
        ├── [Rẽ 3 - Xử lý tài khoản & hồ sơ bé khi đặt Online]
        │   ├── Luồng chuẩn (Đồng bộ TV1-TV2): KHÔNG tạo hồ sơ bé giả, lưu "Chưa có thông tin bé";
        │   │   tới khi khách đến quầy (Luồng LT-3) mới bổ sung hồ sơ cố định chính thức tại Form LT-08
        │   └── [Code hiện tại]: Vì CSDL bắt buộc lịch hẹn phải gắn mã bệnh nhi nên hệ thống TỰ ĐỘNG tạo
        │       tài khoản mới + hồ sơ bé tạm ("Bé của <Tên PH>") ngay lúc bấm đặt; nếu SĐT đã từng đặt
        │       thì gắn nhầm vào hồ sơ bé đầu tiên tìm thấy theo SĐT (và chưa chặn nếu TK đó đang bị khóa)
        └── [Rẽ 4 - Đặt thành công (Bỏ bước duyệt Online)]:
            ├── Lưu trạng thái DB [ĐÃ ĐẶT LỊCH], tự gắn nhãn [Chưa có lịch sử khám] & Kênh [Website - Đặt nhanh]
            ├── Đổ thẳng vào Danh sách Lịch hẹn của Lễ tân (nằm trong bộ lọc kiểm soát spam / xóa hàng loạt)
            └── Hiển thị trực tiếp màn hình xác nhận (KHÔNG sinh mã BOOK-xxxx; đến quầy chỉ đọc Tên bé + SĐT;
                khách vãng lai muốn đổi/hủy gọi hotline nhờ Lễ tân xử lý) ──> Chuyển sang Giai đoạn B
```

#### Kịch bản A2: Khách vãng lai — Nhờ nhân viên đặt hộ OFFLINE (Điện thoại / Tại quầy — Luồng LT-2)

```text
[A2. KHÁCH VÃNG LAI NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE]
│
├── Thao tác khách hàng: Gọi điện thoại tới phòng khám hoặc đứng trao đổi trực tiếp với Lễ tân tại quầy
├── Thao tác nhân viên đặt hộ (Form LT-05 & Form LT-06):
│   ├── Tra cứu trực tiếp (Tên bé / SĐT / Tên PH) ──> Mở Form Tạo mới lịch hẹn hộ
│   ├── Nhập bắt buộc (*): Tên người giám hộ (*), SĐT (*), Ngày (*), Khung giờ (*), Loại lịch (*)
│   │   (Khám thường / Đích danh 1 hoặc >= 2 BS nối tiếp / Tái khám), Ghi chú (+ hỏi thêm thông tin cố định
│   │   nếu tiện; KHÔNG lưu cân nặng vào hồ sơ cố định, chỉ ghi tham khảo nếu khách nhắc)
│   ├── Rẽ nhánh kiểm tra khi đặt hộ:
│   │   ├── [BS tạm nghỉ / giờ đã qua / ca ĐÃ BẮT ĐẦU] ──> CHẶN đặt lịch (khóa ca đang diễn ra)
│   │   ├── [Khách muốn khám ngay trong ca hiện tại] ──> KHÔNG đặt lịch; báo số ca chờ & mời tới quầy (LT-4)
│   │   ├── [Khung giờ chọn bị trùng lịch] ──> Chọn giờ khác (hoặc bật Ghi đè có lý do *)
│   │   └── [Bé đã có lịch hẹn mở] ──> Cảnh báo lịch cũ, hỏi dời/đổi lịch cũ thay vì tạo trùng
│   └── Kết quả: Lưu thẳng vào Danh sách Lịch hẹn (ẩn cột trạng thái, gắn nhãn Lịch sử khám, Kênh Điện thoại/
│       Tại quầy; CHƯA đẩy lên màn hình Bác sĩ) ──> Xác nhận ngày giờ / In phiếu hẹn ──> Sang Giai đoạn B/C
│
└── [Chú thích Code hiện tại]:
    └── Nếu đặt cho NGÀY HÔM NAY: Code tự mở sẵn bệnh án nháp [CHỜ KHÁM], và form tạo lịch tại quầy
        hiện chưa có nút chọn nhiều BS nối tiếp ngay lúc đặt hay nút In phiếu hẹn.
```

#### Kịch bản A3: Khách đã có tài khoản — Tự đặt ONLINE trên Website (Luồng KH-2)

```text
[A3. KHÁCH ĐÃ CÓ TÀI KHOẢN ĐẶT ONLINE]
│
├── Bước tiền kiểm khi đăng nhập vào Cổng Phụ huynh (Form KH-03):
│   ├── [Rẽ 1 - Tài khoản bị Admin KHÓA] ──> Báo lỗi, CHẶN thao tác đặt lịch Online
│   ├── [Rẽ 2 - Tài khoản CHƯA có Hồ sơ Bệnh nhi nào]
│   │   ├── Luồng chuẩn (Đồng bộ TV1-TV2): KHÔNG khóa cứng; cho bấm [+ Thêm hồ sơ bé] ngay trên form
│   │   │   HOẶC vẫn cho đặt nhanh (lưu "Chưa có thông tin bé" để Lễ tân bổ sung tại [ĐÃ ĐẾN - THIẾU THÔNG TIN])
│   │   └── [Code hiện tại]: Khóa cứng form đặt lịch, bắt vào mục Hồ sơ Bệnh nhi thêm bé trước
│   └── [Rẽ 3 - Xác định phân nhóm kiểm soát]: [Đã có lịch sử khám] hay [Chưa có lịch sử khám]
│
├── Khách chọn 1 trong 3 kênh đặt Online (Form KH-05):
│   ├── Kênh 1: Form Trang chủ hoặc Tab Đặt lịch trong Cổng Hồ sơ Phụ huynh
│   │   ├── Chọn bé (hoặc [+ Thêm hồ sơ bé] / đặt nhanh nếu chưa có), chọn Loại lịch (*):
│   │   │   Khám thường (Chuyên khoa tùy chọn) / Đích danh 1 hoặc >= 2 BS nối tiếp / Tái khám
│   │   ├── Chọn Ngày (*) & Khung giờ (*) theo 3 ca Admin (KHÓA ca đang diễn ra, làm mờ BS nghỉ & slot kín)
│   │   └── [Chú thích Code hiện tại]: Form Trang chủ & Tab Tài khoản chưa hiện slot đã kín trước khi bấm gửi.
│   │
│   ├── Kênh 2: Giao diện Đặt lịch chọn bác sĩ theo lưới giờ trống thực tế
│   │   ├── [Rẽ 2A - Chọn 1 Bác sĩ] ──> Tải lưới khung giờ trống thực tế theo 3 ca Admin cấu hình
│   │   └── [Rẽ 2B - Chọn >= 2 Bác sĩ] ──> Tự xếp slot trống nối tiếp & gom chung thành 1 nhóm lịch duy nhất
│   │
│   └── Kênh 3: Đặt lịch từng bước qua Trợ lý KidBot AI (6 bước)
│       ├── Trả lời tuần tự: (1) Chọn bé → (2) Triệu chứng → (3) Loại lịch/BS → (4) Ngày → (5) Giờ → (6) Xác nhận
│       ├── [Rẽ nhánh thoát] ──> Gõ "hủy" / "dừng" ở bất kỳ bước nào để thoát; tóm tắt triệu chứng AI đổ vào Ghi chú
│       └── [Chú thích Code hiện tại]: KidBot AI kiểm tra khung giờ bước 15 phút (08:00–17:45), khác lưới web.
│
└── Kiểm soát chống spam & chống trùng lịch theo từng Bé khi gửi:
    ├── [Nhóm ĐÃ CÓ LỊCH SỬ KHÁM]:
    │   ├── Hạn mức: N hồ sơ bé = tối đa N lịch đang mở (1 lịch mở / 1 bé; cụm >= 2 BS tính là 1 lịch của bé)
    │   └── Nếu bé chọn ĐÃ CÓ lịch đang mở (VD Ngày 1, giờ X) mà đặt tiếp cho bé đó (Ngày 2, giờ Y):
    │       ──> KHÔNG tạo thêm lịch mới! Hiện Popup: "Bé [A] đã có lịch ngày 1 khung giờ X (Loại lịch...).
    │           Bạn có muốn đổi sang ngày 2 khung giờ Y không?" ──> [Đồng ý đổi lịch] / [Giữ nguyên lịch cũ]
    ├── [Nhóm CHƯA CÓ LỊCH SỬ KHÁM]:
    │   └── Không chặn cứng đầu vào; tự gắn nhãn [Chưa có lịch sử khám] đổ vào bộ lọc kiểm soát spam của Lễ tân
    └── Kết quả: BỎ bước duyệt Online ──> Lưu DB [ĐÃ ĐẶT LỊCH], đổ thẳng Danh sách Lịch hẹn Lễ tân (CHƯA đẩy BS)
        & hiển thị trực tiếp xác nhận + đồng bộ trên Cổng Phụ huynh (KHÔNG dùng mã BOOK-xxxx) ──> Sang Giai đoạn B
```

#### Kịch bản A4: Khách đã có tài khoản — Nhờ nhân viên đặt hộ OFFLINE (Luồng LT-2)

```text
[A4. KHÁCH ĐÃ CÓ TÀI KHOẢN NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE]
│
├── Thao tác khách hàng: Gọi điện hoặc đến quầy, đọc Tên bé / SĐT để nhân viên đặt lịch giúp
├── Thao tác nhân viên (Form LT-05 & Form LT-06):
│   ├── Tra cứu trực tiếp ──> Chọn đúng hồ sơ bé cũ (hoặc tạo hồ sơ bé mới nếu nhà có thêm bé)
│   ├── Chọn Loại lịch (*), 1 hoặc >= 2 BS nối tiếp, Ngày/Khung giờ thuộc ca chưa bắt đầu & nhập triệu chứng
│   └── [Rẽ nhánh trùng giờ / BS nghỉ / ca đang diễn ra / bé đã có lịch mở] ──> Tương tự Kịch bản A2
└── Kết quả: Lưu thẳng Danh sách Lịch hẹn & TỰ ĐỘNG ĐỒNG BỘ hiển thị lên Cổng Phụ huynh TV1
    (CHƯA đẩy lên Bác sĩ) ──> Xác nhận / In phiếu hẹn ──> Sang Giai đoạn B/C
```

---

### GIAI ĐOẠN B: QUẢN LÝ LỊCH HẸN & ĐỒNG BỘ 2 CHIỀU TRƯỚC GIỜ KHÁM (LUỒNG LT-1 ↔ KH-3)

```text
[B. GIAI ĐOẠN QUẢN LÝ LỊCH & CHỜ TỚI GIỜ KHÁM]
│
├── B1. Quản lý tập trung tại Danh sách Lịch hẹn Lễ tân (Form LT-01, LT-02, LT-03)
│   ├── Cả Online (A1, A3) & Offline (A2, A4) đều có hiệu lực ngay (BỎ bước duyệt [CHỜ XÁC NHẬN])
│   ├── Bảng chính ẨN cột Trạng thái (chỉ hiện lịch đang hiệu lực); tách Tab "Lịch đã hủy" kèm [Hoàn tác / Đặt lại]
│   ├── Bộ lọc theo Lịch sử khám ([Chưa có lịch sử khám] vs [Đã có lịch sử khám]):
│   │   └── Lễ tân lọc riêng nhóm [Chưa có lịch sử khám] -> Tích chọn nhiều dòng -> [Xóa / Hủy hàng loạt] lịch rác/spam
│   └── Khi ĐẾN NGÀY KHÁM: Lịch tự động chuyển sang "Danh sách Tiếp nhận & Hàng đợi hôm nay" ở [CHƯA ĐẾN]
│
├── B2. Thao tác phía KHÁCH HÀNG trước giờ khám & Đồng bộ 2 chiều real-time
│   ├── [Khách đã có tài khoản — Luồng KH-3 (Form KH-06 & KH-07)]:
│   │   ├── Xem toàn bộ lịch (tự đặt + Lễ tân đặt hộ + Tái khám) kèm trạng thái rõ ràng & cập nhật từ TV2
│   │   ├── Điều kiện được tự Đổi / Thêm ghi chú / Hủy: Còn [ĐÃ ĐẶT LỊCH]/[CHƯA ĐẾN] VÀ trước giờ hẹn >= 60 phút
│   │   │   ├── Đổi ngày/giờ (theo 3 ca Admin, khóa ca đang diễn ra) ──> Nhả slot cũ & báo real-time sang TV2
│   │   │   ├── Thêm ghi chú y khoa (VD: giờ uống thuốc hạ sốt) ──> Gắn cờ thông báo real-time sang TV2 & BS
│   │   │   └── Chủ động Hủy lịch (nhập lý do *) ──> Chuyển [ĐÃ HỦY], tự vào Tab "Lịch đã hủy" ở TV2
│   │   ├── Tự động KHÓA Đổi & Hủy ngay khi còn < 60 phút HOẶC quầy chuyển [ĐÃ ĐẾN - THIẾU THÔNG TIN] / [CHỜ KHÁM]
│   │   └── [Chú thích Code hiện tại]: Code hiện CHƯA chặn khách tự đổi/hủy sau Check-in và modal đổi giờ
│   │       vẫn hiển thị danh sách giờ cố định thay vì gọi lưới slot trống thực tế theo 3 ca Admin.
│   └── [Khách vãng lai — chưa có tài khoản]:
│       └── Không có cổng tự tra cứu/hủy Online ──> Gọi hotline hoặc tới quầy nhờ Lễ tân đổi/hủy trực tiếp (LT-1)
│
└── B3. Ngoại lệ từ phía PHÒNG KHÁM trước giờ khám (Đồng bộ tức thời lên Cổng Phụ huynh TV1)
    ├── [Bác sĩ bị ốm / nghỉ đột xuất — Form LT-04]:
    │   └── Liệt kê lịch ảnh hưởng ──> Gọi điện báo khách chọn BS thay thế cùng chuyên khoa:
    │       (Đồng ý: đổi BS & đồng bộ lên TV1 | Không đồng ý: dời ngày hoặc hủy vào Tab Lịch đã hủy)
    └── [Quá khung giờ hẹn khách không có mặt]:
        └── Chuyển sang mục [KHÁCH VẮNG MẶT] (Luồng LT-3/LT-5) & đồng bộ trạng thái Vắng mặt lên TV1
```

---

### GIAI ĐOẠN C: KHÁCH TỚI PHÒNG KHÁM — TIẾP NHẬN, HỒ SƠ & HÀNG ĐỢI (LUỒNG LT-3 & LT-5)

```text
[C. KHÁCH HÀNG ĐẾN QUẦY THEO LỊCH HẸN / LỊCH TÁI KHÁM]
│
├── Bước C1: Khách đọc Tên bé + SĐT tại quầy (KHÔNG dùng mã đặt lịch / mã bệnh nhi)
│   ├── Lễ tân tra cứu trực tiếp trên "Danh sách Tiếp nhận & Hàng đợi hôm nay" (đang ở [CHƯA ĐẾN])
│   └── Xác nhận khách ĐÃ CÓ MẶT (linh động theo giờ đến):
│       ├── Đến TRƯỚC khung giờ hẹn (sớm) ──> Linh động tiếp nhận & BẮT ĐẦU VÀO KHÁM NGAY trước khung giờ đó
│       ├── Đến ĐÚNG GIỜ ──> Tiếp nhận ngay, xếp theo giờ đặt
│       ├── Đến MUỘN (sau khung) ──> Linh động tiếp nhận nếu còn trong ca; quá khung không đến -> Khách vắng mặt
│       └── Khách đi NHẦM NGÀY hẹn (Form LT-07) ──> Dời lịch về hôm nay (+ đồng bộ TV1) hoặc giữ lịch cũ
│
├── Bước C2: Kiểm tra & Hoàn thiện Hồ sơ Bệnh nhi cố định (Form LT-08 — đồng bộ 1-1 Form KH-04)
│   ├── [Nếu THIẾU HỒ SƠ BÉ (Khách vãng lai A1/A2 HOẶC Tài khoản A3 chưa tạo hồ sơ bé)]:
│   │   ├── Chuyển trạng thái [ĐÃ ĐẾN - THIẾU THÔNG TIN] (KHÓA ngay Đổi/Hủy phía TV1 & đồng bộ trạng thái TV1)
│   │   ├── Tra cứu chéo (Tên bé + Ngày sinh) phòng người thân đọc SĐT khác để bảo toàn lịch sử dị ứng
│   │   └── Bổ sung đủ thông tin cố định Người giám hộ (Họ tên *, SĐT *, Mối quan hệ, SĐT phụ, Email, Địa chỉ, CCCD)
│   │       & Bệnh nhi cố định (Họ tên *, Ngày sinh *, Giới tính *, Dị ứng, Bệnh nền, Ghi chú, Nhóm máu)
│   │       ([Code hiện tại]: Với A1, hồ sơ bé tạm bị tạo sớm lúc đặt nên quầy phải sửa đè thay vì tạo mới)
│   └── [Nếu ĐÃ CÓ HỒ SƠ BÉ (Khách cũ)]:
│       └── RÚT GỌN: Đối chiếu đúng (Tên bé + Ngày sinh), đọc ghi chú khách vừa gửi từ TV1, sửa nhanh nếu đổi thông tin
│
├── Bước C3: Đo & Nhập MỚI Chỉ số lần khám + Điều phối Bác sĩ (Form LT-09)
│   ├── Bắt buộc đo & nhập MỚI mỗi lần khám: Cân nặng (*), Chiều cao, Thân nhiệt 34-43°C (*), Triệu chứng hôm nay (*)
│   │   (Tự động cập nhật "Cân nặng & Chiều cao lần khám gần nhất" ở chế độ chỉ đọc sang Cổng Phụ huynh TV1)
│   ├── [Rẽ 1 - BS trên lịch vừa nghỉ/khóa] ──> CHẶN Check-in ──> Đổi sang BS cùng chuyên khoa & đồng bộ TV1
│   ├── [Rẽ 2 - Nhóm >= 2 BS / muốn khám thêm chuyên khoa] ──> Nạp đủ 1..N BS gom chung 1 nhóm khám
│   ├── [Rẽ 3 - Đưa 2-3 bé cùng nhà] ──> Tách mỗi bé 1 lượt tiếp nhận độc lập, đánh dấu cùng gia đình để xếp liền nhau
│   └── [Chú thích Code hiện tại]: Bấm Check-in trực tiếp trên trang Lịch hẹn (`appointment_checkin`) hiện
│       chưa tự động nối sang Hàng đợi như màn hình Tiếp nhận (`checkin_patient`).
│
└── Bước C4: Đưa vào Danh sách Hàng đợi [CHỜ KHÁM] & Điều phối vào phòng Bác sĩ (Form LT-10)
    ├── Mở bệnh án nháp [CHỜ KHÁM] & đẩy lên màn hình Bác sĩ (xếp tự động theo giờ đặt / vào trước ở trên;
    │   KHÔNG cấp số hay phát phiếu STT cho khách; cột STT 1, 2, 3... chỉ đếm dòng bảng UI; đồng bộ TV1)
    └── Rẽ nhánh khi đang [CHỜ KHÁM] (KHÓA từ [ĐANG KHÁM] trở đi):
        ├── [BS nghỉ đột xuất / quá tải / khách đổi BS] ──> Chuyển 1 ca lẻ hoặc chuyển ca HÀNG LOẠT & đồng bộ TV1
        ├── [Khách vắng / tự bỏ về / hủy ca đã tiếp nhận] ──> Lễ tân bấm Hủy lượt: chuyển [ĐÃ HỦY LƯỢT],
        │   hủy bệnh án nháp, KHÓA nút & ẨN hoàn toàn khỏi danh sách Bác sĩ, đồng bộ sang TV1 ──> [KẾT THÚC]
        └── [Đến lượt] ──> Gọi tên (gọi lại đếm số lần / tạm hoãn [Đề xuất]) & xác nhận vào phòng [ĐANG KHÁM] ──> Sang Giai đoạn D
```

---

### GIAI ĐOẠN D: KHÁM BỆNH CÙNG BÁC SĨ (3 BƯỚC & CHUYỂN TIẾP PHÒNG/BS)

```text
[D. KHÁCH VÀO PHÒNG KHÁM GẶP BÁC SĨ]
│
├── Bác sĩ thấy bé trong Danh sách ca khám (ưu tiên nằm trên) ──> Tiếp nhận bắt đầu khám
│
├── BƯỚC 1: Bác sĩ xem thông tin bệnh nhi
│   └── Xem cân nặng, nhiệt độ, tiền sử dị ứng (cảnh báo đỏ nếu có), bệnh nền, lịch sử khám cũ & cập nhật sinh hiệu
│
├── BƯỚC 2: Bác sĩ khám lâm sàng & ghi kết quả khám
│   ├── Ghi triệu chứng, chẩn đoán (có thể dùng AI Scribe) & chỉ định dịch vụ thực hiện tại chỗ
│   └── [RẼ NHÁNH CHUYỂN TIẾP CA BỆNH]:
│       ├── [Nhánh D1 - Không chuyển phòng/BS khác] ──> Đi thẳng sang Bước 3
│       ├── [Nhánh D2 - Cần làm Xét nghiệm / Thủ thuật ở phòng khác (VD: PK202)]:
│       │   ├── Ca chuyển [CHỜ KẾT QUẢ CLS]; khách đưa bé sang phòng CLS thực hiện
│       │   ├── (Nếu BS hủy mục CLS giữa chừng → bỏ mục chờ; nếu chưa có kết quả BS bị CHẶN không được chốt ca)
│       │   └── Phòng CLS trả kết quả ──> Khách quay lại phòng bác sĩ ──> Sang Bước 3
│       └── [Nhánh D3 - Cần chuyển tiếp Bác sĩ chuyên khoa khác]:
│           └── Mở thêm ca khám gắn chung Mã nhóm cho BS tiếp nhận ──> Khách sang phòng BS mới,
│               QUAY LẠI CHU TRÌNH KHÁM CỦA BS MỚI (Xem thông tin → Khám & ghi kết quả → Kê đơn/Kết luận)
│
└── BƯỚC 3: Kê đơn thuốc, Hẹn tái khám & Kết thúc ca
    ├── Kê đơn thuốc (gợi ý liều Smart Dosing theo cân nặng, kiểm tra cảnh báo dị ứng)
    ├── Hẹn tái khám (nếu cần): Tự tìm khung giờ trống đầu tiên tạo Lịch tái khám; hoặc chọn Không hẹn tái khám
    └── Kết thúc ca:
        ├── [Nếu khám nhiều BS & CÒN BS khác chưa khám xong]: Chưa xuất hóa đơn, báo tiến độ chờ BS còn lại
        └── [Nếu khám 1 BS HOẶC TẤT CẢ BS trong nhóm đã xong]: Lưu bệnh án + đẩy hồ sơ ca bệnh về lại Nhân viên
            ──> Chuyển sang Giai đoạn E
```

---

### GIAI ĐOẠN E: QUAY LẠI NHÂN VIÊN — KIỂM TRA, SỬA/THÊM, THANH TOÁN, IN ĐƠN & KẾT THÚC

```text
[E. KHÁCH RA QUẦY NHÂN VIÊN HOÀN TẤT THANH TOÁN & NHẬN ĐƠN]
│
├── Bước E1: Nhân viên kiểm tra Dịch vụ & Đơn thuốc của ca bệnh
│   ├── Kiểm tra 3 khoản: Tiền khám (1 hoặc nhiều BS) + Dịch vụ/Vật tư + Đơn thuốc
│   └── Rẽ nhánh chỉnh sửa / bổ sung trước khi thu tiền:
│       ├── [Khách phát sinh dịch vụ / cần thêm dịch vụ khác] ──> Nhân viên chỉnh sửa / thêm dịch vụ
│       ├── [Khách đổi / bỏ bớt / không mua thuốc tại PK / thêm đơn thuốc] ──> Nhân viên điều chỉnh đơn thuốc
│       │   ([Chú thích Code hiện tại]: Hệ thống hiện cho phép bỏ chọn từng thuốc hoặc bỏ hết thuốc trước khi thu tiền
│       │    và có hàm thêm dịch vụ, nhưng chưa có nút UI thêm dịch vụ trực tiếp trên màn Thu ngân và chưa có UI
│       │    cho Thu ngân tự thêm một đơn thuốc mới hoàn toàn ngoài đơn BS đã kê)
│       └── [Giữ nguyên] ──> Tính Tổng thanh toán cuối cùng
│
├── Bước E2: Thực hiện Thanh toán
│   ├── [Rẽ 1 - Hủy hóa đơn lập sai trước khi thu tiền] ──> Gửi Admin duyệt hủy [ĐÃ HỦY] ──> [KẾT THÚC]
│   └── [Rẽ 2 - Thanh toán] ──> Khách chọn Tiền mặt / Thẻ tại quầy HOẶC quét VietQR (tại quầy hoặc trên Cổng Phụ huynh)
│       └── Xác nhận [ĐÃ THANH TOÁN]
│           └── (Nếu phát sinh đổi/trả sau khi đã trả tiền: gửi yêu cầu Hoàn tiền qua Admin duyệt)
│
├── Bước E3: In đơn & Nhận thuốc
│   ├── Nhân viên bấm [In đơn]: In Hóa đơn / Phiếu thu (hiện chưa có nút in riêng Đơn thuốc ngay trên màn Thu ngân trong code)
│   └── Nhánh nhận thuốc:
│       ├── [Không có thuốc hoặc không mua thuốc tại PK] ──> Khách nhận giấy tờ ra về
│       └── [Có mua thuốc tại PK] ──> Hóa đơn đã thu tự mở khóa đơn sang Quầy Dược:
│           ├── Dược sĩ kiểm tra tồn kho theo lô gần hạn nhất (FEFO):
│           │   ├── [Đủ thuốc] ──> Cấp phát & trừ tồn kho lô FEFO ──> Giao thuốc + hướng dẫn dùng cho khách
│           │   └── [Thiếu/hết thuốc] ──> Dừng xuất, nhập bổ sung hoặc báo thiếu thuốc tới Admin/BS
│
└── Bước E4: Khách hàng hoàn tất chu trình & Sau khám
    ├── Khách (đã có tài khoản / TK vừa tạo) xem lại Sổ Y bạ điện tử, đơn thuốc, hóa đơn & Lịch tái khám
    ├── Khách có thể gửi Đánh giá 1–5 sao hoặc gửi Khiếu nại (Admin kiểm duyệt/xử lý)
    └── [KẾT THÚC CHU TRÌNH KHÁM CỦA KHÁCH ĐẶT LỊCH]
```

---

## 3. Bảng Tổng Hợp Các Trường Hợp Rẽ Nhánh & Sai Lệch Cần Lưu Ý Với Code Hiện Tại

| Giai đoạn | Trường hợp rẽ nhánh có thể xảy ra | Luồng chuẩn (`Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt`) | Thực tế Code PHP hiện tại (Điểm khác / Thiếu chốt chặn) |
| :--- | :--- | :--- | :--- |
| **A1. Khách vãng lai đặt Online** | Chưa có TK & hồ sơ bé; chọn trùng giờ; ca đang diễn ra; kiểm soát spam; đổi/hủy. | Bỏ duyệt Online; không tạo hồ sơ bé giả (`Chưa có thông tin bé`); khóa ca đang diễn ra; gắn nhãn `[Chưa có lịch sử khám]` để Lễ tân lọc & xóa hàng loạt; không dùng mã lịch, đổi/hủy qua hotline. | Tự tạo TK + hồ sơ bé tạm `"Bé của ..."` ngay khi đặt; âm thầm dời sang slot gần nhất nếu kín; chưa có bộ lọc Lịch sử khám + xóa hàng loạt; chưa chặn SĐT của TK bị khóa. |
| **A3. Khách có TK đặt Online** | Chưa có hồ sơ bé; TK bị khóa; chọn 1 vs `>= 2` BS; trùng lịch bé (đã có lịch sử khám); KidBot AI. | Chặn TK bị khóa; chưa có hồ sơ bé vẫn đặt nhanh được hoặc thêm bé inline; 3 ca Admin khóa ca đang diễn ra; TK đã có lịch sử khám giới hạn `1 lịch mở/bé` (đặt trùng -> popup đổi lịch cũ); bỏ duyệt Online. | Khóa cứng nếu chưa có hồ sơ bé; Trang chủ & Tab Tài khoản chưa báo slot kín trước khi bấm gửi; AI check khung giờ bước 15 phút trong khi Web dùng bước 60 phút; chưa có cơ chế đổi lịch trùng bé. |
| **B. Quản lý lịch & Đồng bộ 2 chiều** | Bỏ duyệt Online; ẩn cột trạng thái + Tab Lịch đã hủy; lọc spam; khách đổi/hủy; BS nghỉ đột xuất. | Đổ thẳng vào DS Lịch hẹn (ẩn cột trạng thái, tách Tab Lịch đã hủy có Hoàn tác/Đặt lại); khóa khách đổi/hủy khi `< 60p` hoặc đã check-in; đồng bộ 2 chiều real-time TV1 ↔ TV2. | Còn giữ luồng xác nhận duyệt Online; khách vẫn tự đổi/hủy được sau Check-in; modal dời giờ còn dùng khung giờ cố định; chưa có Tab Lịch đã hủy + Hoàn tác/Đặt lại và bộ lọc Lịch sử khám. |
| **C. Tiếp nhận & Hàng đợi** | Bổ sung hồ sơ cố định (`Form LT-08`); đo mới sinh hiệu (`Form LT-09`); đến sớm/muộn/nhầm ngày; hủy lượt lúc `[CHỜ KHÁM]`. | Đọc Tên bé + SĐT (không dùng mã hẹn/mã bé/phát phiếu STT); thiếu hồ sơ vào `[ĐÃ ĐẾN - THIẾU THÔNG TIN]`; tách Cân nặng/Chiều cao đo mới mỗi lần khám; hủy lượt khi `[CHỜ KHÁM]` chuyển `[ĐÃ HỦY LƯỢT]`, khóa & ẩn bên BS. | Bấm Check-in trực tiếp trên trang Lịch hẹn chưa tự nối sang Hàng đợi; hồ sơ khách vãng lai sửa đè từ bản tạm; còn sinh mã `PID`/`BOOK`/`STT`; chưa tách riêng `[ĐÃ ĐẾN - THIẾU THÔNG TIN]` & khóa/ẩn bên BS khi hủy lượt. |
| **D. Khám 3 bước & Chuyển tiếp** | Làm tại chỗ vs Chuyển phòng CLS (`PK202`) vs Chuyển tiếp BS chuyên khoa khác. | Đủ 3 bước; chuyển phòng/BS quay lại chu trình khám của BS tiếp nhận; xong hết mới gộp hóa đơn. | Chốt chặn CLS chỉ kiểm tra ở server khi bấm Kết thúc ca; nếu 1 BS trong nhóm nhiều BS nghỉ ngang chưa chốt thì nhóm có thể bị chờ chưa ra hóa đơn. |
| **E. Quay lại Nhân viên & In đơn** | Kiểm tra/sửa/thêm dịch vụ & đơn thuốc; bỏ mua thuốc; thanh toán; hoàn/hủy; phát thuốc FEFO. | Nhân viên kiểm tra, chỉnh sửa/thêm dịch vụ hoặc đơn thuốc → Tổng thanh toán → Thanh toán → In đơn. | Chưa có nút UI thêm dịch vụ ngay tại Thu ngân và chưa có UI thêm đơn thuốc mới ngoài đơn BS; sửa thuốc sau thu chưa khóa khi đã phát; chưa có nút in riêng Đơn thuốc tại quầy. |
