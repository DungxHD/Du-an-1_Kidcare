# 📅 Luồng Hoạt Động & Phân Tích Các Trường Hợp Rẽ Nhánh Khi Khách Hàng Đặt Lịch Khám

## 1. Tổng Quan Ma Trận Đặt Lịch (2 Đối Tượng × 2 Kênh) & Chu Trình Khép Kín

```text
[KHÁCH HÀNG CÓ NHU CẦU ĐẶT LỊCH KHÁM]
        │
        ├── Đối tượng 1: KHÁCH VÃNG LAI (Chưa có tài khoản / Chưa đăng nhập)
        │   ├── Kênh 1A: Tự đặt ONLINE trên Website
        │   └── Kênh 1B: Nhờ nhân viên đặt hộ OFFLINE (điện thoại / tại quầy)
        │
        └── Đối tượng 2: KHÁCH ĐÃ CÓ TÀI KHOẢN (Đã đăng nhập Cổng Phụ huynh)
            ├── Kênh 2A: Tự đặt ONLINE (Trang chủ / Trang Đặt lịch / KidBot AI)
            └── Kênh 2B: Nhờ nhân viên đặt hộ OFFLINE (điện thoại / tại quầy)
                    │
                    ▼
┌───────────────────────────────────────────────────────────────────────────                                                          ──┐
│ PHÂN LUỒNG KIỂM SOÁT SAU ĐẶT LỊCH                                                                                                     │
│ • Lịch đặt sẽ được chuyển vào phần trang quản lý lịch đặt của Nhân viên có thể kiểm tra và CRUD  thông tin │
└──────────────────────────────────────────────────────────────────────────────────────────────────────────────────                     ┘
                    │
                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ ĐẾN PHÒNG KHÁM: TIẾP NHẬN → TẠO HỒ SƠ (NẾU CHƯA CÓ) → VÀO HÀNG ĐỢI          │
│ • Kiểm tra bác sĩ trực / nghỉ, thu thập dữ liệu tạo hồ sơ (nếu chưa có)     │
│ • Cập nhật sinh hiệu                                                        │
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

#### Kịch bản A1: Khách vãng lai (Chưa có tài khoản) — Tự đặt ONLINE trên Website

```text
[A1. KHÁCH VÃNG LAI ĐẶT ONLINE]
│
├── Ngả 1: Khách chủ động bấm [Đăng ký tài khoản] trước khi đặt
│   ├── Thao tác: Nhập Họ tên, SĐT, Email, Mật khẩu (+ tùy chọn Tên bé, Ngày sinh)
│   ├── Rẽ nhánh trùng SĐT: Nếu SĐT đã tồn tại ──> Hệ thống báo lỗi, yêu cầu sang Đăng nhập
│   └── Thành công ──> Tự đăng nhập thành Khách đã có tài khoản ──> Chuyển sang [Kịch bản A3]
│
├── Ngả 2: Khách đặt nhanh trực tiếp trên Trang chủ (Không cần đăng nhập)
│   ├── Thao tác khách hàng:
│   │   ├── Nhập: Họ tên Phụ huynh *, SĐT *, Ngày khám *, Khung giờ dự kiến *
│   │   ├── Chọn Bác sĩ (hoặc để mặc định "Nhân viên tự sắp xếp bác sĩ") & Ghi chú (tùy chọn)
│   │   └── (Nếu chọn Ngày hôm nay: giao diện tự ẩn các khung giờ đã qua)
│   │
│   ├── Các trường hợp rẽ nhánh xảy ra ngay lúc gửi đơn:
│   │   ├── [Rẽ 1 - Thiếu Họ tên PH hoặc SĐT] ──> Hệ thống báo lỗi, không cho đặt
│   │   ├── [Rẽ 2 - Khách không chọn BS] ──> Tự gán tạm 1 BS đang sẵn sàng & ghi chú lại
│   │   ├── [Rẽ 3 - Khung giờ khách chọn đã kín]
│   │   │   ├── Luồng chuẩn: Nên báo rõ khung giờ kín để khách chọn giờ khác
│   │   │   └── [Code hiện tại]: Tự đẩy sang slot trống gần nhất mà chưa hỏi xác nhận lại khách
│   │   ├── [Rẽ 4 - Xử lý tài khoản & hồ sơ bé khi đặt Online]
│   │   │   ├── Luồng chuẩn (Luồng_khám_bệnh.md): Chỉ lưu phiếu đặt lịch tạm [CHỜ XÁC NHẬN], chưa tạo hồ sơ;
│   │   │   │   chờ tới bước Nhân viên tiếp nhận mới thu thập dữ liệu tạo hồ sơ chính thức
│   │   │   └── [Code hiện tại]: Vì CSDL bắt buộc lịch hẹn phải gắn mã bệnh nhi nên hệ thống TỰ ĐỘNG tạo
│   │   │       tài khoản mới + hồ sơ bé tạm ("Bé của <Tên PH>") ngay lúc bấm đặt; nếu SĐT đã từng đặt
│   │   │       thì gắn nhầm vào hồ sơ bé đầu tiên tìm thấy theo SĐT (và chưa chặn nếu TK đó đang bị khóa)
│   │   └── [Rẽ 5 - Đặt thành công] ──> Sinh mã BOOK-xxxx ở trạng thái [CHỜ XÁC NHẬN] ──> Chuyển sang Giai đoạn B
│
└── Ngả 3: Khách vãng lai bấm mở Trợ lý KidBot AI trên Website
    └── Chỉ hỏi đáp triệu chứng, giờ mở cửa & tính liều hạ sốt theo cân nặng (không đặt lịch trong chat)
        ──> AI hướng dẫn khách dùng Form đặt lịch nhanh trên Trang chủ hoặc Đăng nhập
```

#### Kịch bản A2: Khách vãng lai — Nhờ nhân viên đặt hộ OFFLINE (Điện thoại / Tại quầy)

```text
[A2. KHÁCH VÃNG LAI NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE]
│
├── Thao tác khách hàng: Gọi điện thoại tới phòng khám hoặc đứng trao đổi trực tiếp với Lễ tân tại quầy
├── Thao tác nhân viên đặt hộ:
│   ├── Nhập tên PH, SĐT, thông tin bé (nếu khách cung cấp ngay), chọn BS, ngày/giờ khám & lý do
│   ├── Rẽ nhánh kiểm tra khi đặt hộ:
│   │   ├── [BS chọn đang Tạm nghỉ] ──> Báo khách chọn bác sĩ khác
│   │   ├── [Khung giờ chọn bị trùng lịch] ──> Báo trùng giờ để chọn giờ khác (hoặc cho phép Ghi đè nếu cần)
│   │   └── [Giờ chọn nằm trong quá khứ] ──> Chặn đặt, yêu cầu chọn giờ tương lai
│   └── Kết quả: Sinh phiếu hẹn kênh [OFFLINE] ở trạng thái [ĐÃ XÁC NHẬN]
│       └── Vì do nhân viên đặt nên BỎ QUA bước xác nhận kiểm soát Online ──> Chuyển thẳng sang Giai đoạn C (Tiếp nhận)
│
└── [Chú thích Code hiện tại]:
    ├── Nếu đặt cho NGÀY HÔM NAY: Code tự mở sẵn bệnh án nháp [CHỜ KHÁM], nhưng vẫn cần thao tác tiếp nhận
    │   để phát STT vào Hàng đợi (và form tạo lịch tại quầy hiện chưa có nút gắn nhiều BS ngay lúc đặt).
```

#### Kịch bản A3: Khách đã có tài khoản — Tự đặt ONLINE trên Website

```text
[A3. KHÁCH ĐÃ CÓ TÀI KHOẢN ĐẶT ONLINE]
│
├── Bước tiền kiểm khi đăng nhập vào đặt lịch:
│   ├── [Rẽ 1 - Tài khoản bị Admin KHÓA] ──> Vẫn vào giao diện xem được, nhưng khi bấm đặt sẽ bị CHẶN (lỗi 403)
│   └── [Rẽ 2 - Tài khoản CHƯA có Hồ sơ Bệnh nhi nào] ──> Khóa form đặt lịch, yêu cầu vào [Hồ sơ Bệnh nhi] thêm bé trước
│
├── Nếu ĐÃ có ít nhất 1 hồ sơ bé — Khách có 3 kênh đặt Online:
│   │
│   ├── Kênh 1: Form Trang chủ hoặc Tab Đặt lịch trong Tài khoản
│   │   ├── Chọn bé, tick chọn 1 hoặc nhiều BS (BS đang nghỉ bị làm mờ/khóa), chọn ngày/giờ, nhập lý do & ghi chú
│   │   └── [Chú thích Code hiện tại]: Form này chỉ ẩn giờ đã qua trong ngày, CHƯA hiện slot đã kín của từng BS
│   │       trước khi bấm gửi (chỉ khi bấm gửi mới bị server báo lỗi nếu trùng giờ).
│   │
│   ├── Kênh 2: Trang Đặt lịch chuyên sâu (Cổng Phụ huynh)
│   │   ├── Bước 1: Chọn hồ sơ bé khám (hoặc bấm "+ Thêm hồ sơ bé" trước)
│   │   ├── Bước 2: Tick chọn Bác sĩ & Ngày khám:
│   │   │   ├── [Rẽ 2A - Chọn ĐÚNG 1 Bác sĩ] ──> Tải lưới khung giờ trống thực tế (07:00–21:00, bỏ 12:00–13:00);
│   │   │   │   các giờ đã qua hoặc đã kín bị gạch ngang/khóa, tự chọn sẵn slot trống đầu tiên
│   │   │   └── [Rẽ 2B - Chọn NHIỀU Bác sĩ (>= 2 BS)] ──> Ẩn lưới chọn giờ thủ công; hệ thống tự xếp slot trống
│   │   │       sớm nhất cho từng BS trong ngày chọn & gom chung thành 1 Mã nhóm đặt lịch (BG-...)
│   │   └── Bước 3: Nhập lý do khám & ghi chú gửi bác sĩ
│   │
│   └── Kênh 3: Đặt lịch từng bước qua Trợ lý KidBot AI
│       ├── Bấm "Để AI đặt lịch giúp" → Trả lời 6 bước: (1) STT bé → (2) Triệu chứng → (3) STT BS rảnh → (4) Ngày → (5) Giờ → (6) "xác nhận"
│       ├── [Rẽ nhánh thoát] ──> Gõ "hủy" / "dừng" ở bất kỳ bước nào để thoát chat đặt lịch
│       └── [Chú thích Code hiện tại]: KidBot AI kiểm tra khung giờ bước 15 phút (08:00–17:45), khác với bước 60 phút trên web.
│
└── Kết quả khi gửi thành công:
    └── Sinh 1 phiếu hẹn (hoặc nhóm phiếu BG-...) ở trạng thái [CHỜ XÁC NHẬN] + báo Zalo ZNS ──> Chuyển sang Giai đoạn B
```

#### Kịch bản A4: Khách đã có tài khoản — Nhờ nhân viên đặt hộ OFFLINE

```text
[A4. KHÁCH ĐÃ CÓ TÀI KHOẢN NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE]
│
├── Thao tác khách hàng: Gọi điện hoặc nhắn tới quầy, đọc SĐT / Tên để nhân viên đặt lịch giúp
├── Thao tác nhân viên:
│   ├── Tra cứu SĐT khách ──> Chọn đúng hồ sơ bé có sẵn (hoặc tạo hồ sơ bé mới nếu nhà có thêm bé)
│   ├── Chọn bác sĩ, ngày/giờ khám & nhập triệu chứng
│   └── [Rẽ nhánh trùng giờ / BS nghỉ] ──> Tương tự Kịch bản A2
└── Kết quả: Sinh phiếu hẹn kênh [OFFLINE] ở trạng thái [ĐÃ XÁC NHẬN] (Bỏ qua bước xác nhận) ──> Sang Giai đoạn C
```

---

### GIAI ĐOẠN B: KIỂM SOÁT LỊCH ONLINE & THAY ĐỔI TRƯỚC GIỜ KHÁM

```text
[B. GIAI ĐOẠN CHỜ TỚI GIỜ KHÁM]
│
├── B1. Luồng xử lý xác nhận theo kênh đặt (Nhân viên thực hiện)
│   ├── [Nếu đặt OFFLINE (A2, A4)] ──> BỎ QUA bước xác nhận ──> Chờ khách tới để Tiếp nhận (Giai đoạn C)
│   └── [Nếu đặt ONLINE (A1, A3)] ──> Nhân viên BẮT BUỘC kiểm tra thông tin & xác nhận:
│       ├── Trường hợp 1 — Không liên hệ được / Thông tin ảo / Khách đổi ý không khám:
│       │   └── Nhân viên bấm [Hủy lịch] (ghi lý do) ──> Lịch sang [ĐÃ HỦY] + báo SMS ──> [KẾT THÚC]
│       ├── Trường hợp 2 — Khách vãng lai A1 thiếu thông tin bé / chọn giờ chưa khớp:
│       │   └── Nhân viên gọi điện chốt thông tin chuẩn (Tên bé, Ngày sinh, Giới tính, Cân nặng, BS, Giờ) → Xác nhận
│       ├── Trường hợp 3 — Khách có tài khoản A3 đặt 1 hoặc nhiều BS (nhóm BG-...):
│       │   └── Nhân viên kiểm tra giờ/BS hợp lệ → Bấm [Xác nhận] (xác nhận 1 phiếu sẽ xác nhận cả nhóm) → Báo Zalo ZNS
│       └── Kết quả: Lịch hẹn chuyển sang [ĐÃ XÁC NHẬN]
│
├── B2. Các trường hợp rẽ nhánh từ phía KHÁCH HÀNG trước giờ đến khám
│   ├── [Rẽ 1 - Khách muốn đổi ngày/giờ khám]:
│   │   ├── Khách đã có TK tự đổi trên web (hoặc gọi quầy đổi) → Kiểm tra slot mới trống & giờ tương lai → Cập nhật + báo Zalo ZNS
│   │   └── [Chú thích Code hiện tại]: Code hiện CHƯA chặn khách tự đổi/hủy sau khi đã Check-in, và modal đổi giờ
│   │       trên trang lịch hẹn vẫn hiển thị danh sách giờ cố định thay vì gọi lưới slot trống thực tế.
│   ├── [Rẽ 2 - Khách bổ sung ghi chú cho bác sĩ] ──> Cập nhật ghi chú mới (VD: bé mới uống thuốc hạ sốt lúc mấy giờ)
│   └── [Rẽ 3 - Khách chủ động hủy lịch] ──> Nhập lý do hủy ──> Lịch sang [ĐÃ HỦY] ──> [KẾT THÚC]
│
└── B3. Ngoại lệ từ phía PHÒNG KHÁM trước giờ khám
    └── [Bác sĩ khách đã đặt bị ốm / nghỉ đột xuất]:
        └── Nhân viên dùng chức năng Điều phối thay thế → Chuyển lịch sang BS khác cùng chuyên khoa & gửi thông báo cho khách
            (Khách đồng ý BS thay thế thì tiếp tục; không đồng ý có thể dời lịch hoặc hủy)
```

---

### GIAI ĐOẠN C: KHÁCH TỚI PHÒNG KHÁM — TIẾP NHẬN, TẠO HỒ SƠ & VÀO HÀNG ĐỢI

```text
[C. KHÁCH HÀNG ĐẾN QUẦY THEO LỊCH HẸN]
│
├── Bước C1: Khách cung cấp SĐT / Mã đặt lịch cho Lễ tân
│   └── Lễ tân tra cứu lịch hẹn đã xác nhận của khách
│
├── Bước C2: Tiếp nhận lịch hẹn & Thu thập dữ liệu tạo hồ sơ (nếu chưa có)
│   ├── [Nếu là KHÁCH CHƯA CÓ HỒ SƠ (thường từ Khách vãng lai A1/A2)]:
│   │   ├── Nhân viên thu thập đầy đủ từ khách: Họ tên PH, SĐT, Họ tên bé, Ngày sinh, Giới tính, Cân nặng, Chiều cao, Dị ứng, Bệnh nền
│   │   └── Tạo hồ sơ bệnh nhi chính thức (+ tài khoản liên kết nếu cần)
│   │   (Chú thích [Code hiện tại]: Với A1, hồ sơ bé tạm đã được tạo lúc đặt online nên ở bước xác nhận/tiếp nhận
│   │    Lễ tân cập nhật đè lại từ tên tạm thành thông tin thật; chưa tách hẳn thành tạo mới sau tiếp nhận)
│   │
│   └── [Nếu là KHÁCH ĐÃ CÓ HỒ SƠ (từ A3/A4 hoặc khách cũ)]:
│       └── Đối chiếu đúng hồ sơ bé đã đặt & cập nhật chỉ số mới (cân nặng, chiều cao, nhiệt độ, triệu chứng hôm nay)
│
├── Bước C3: Kiểm tra điều kiện vào Hàng đợi & Rẽ nhánh phát sinh tại quầy
│   ├── [Rẽ 1 - BS trên lịch hẹn vừa nghỉ/bị khóa] ──> Hệ thống CHẶN Check-in ──> Lễ tân đổi sang BS thay thế trước khi cấp số
│   ├── [Rẽ 2 - Bé sốt cao / mệt nặng cần khám gấp] ──> Gắn cờ Ưu tiên Triage (+ lý do) ──> Đẩy lên đầu hàng đợi
│   ├── [Rẽ 3 - Khách muốn khám thêm BS chuyên khoa khác ngay lúc này] ──> Chọn nhiều BS, gom chung 1 Mã nhóm khám
│   └── [Chú thích Code hiện tại]: Nếu Lễ tân bấm nút Check-in trực tiếp trên danh sách Lịch hẹn thay vì qua màn hình
│       Tiếp nhận, hàm xử lý hiện chỉ đổi trạng thái lịch hẹn mà CHƯA tự động phát STT vào bảng Hàng đợi.
│
├── Bước C4: Vào Hàng đợi & Chờ gọi vào phòng
│   ├── Hệ thống phát STT (STT-xx), hiển thị ước lượng giờ chờ dự kiến
│   └── Rẽ nhánh trong lúc chờ:
│       ├── [Khách đổi ý về / Gọi nhiều lần không có mặt] ──> Hủy STT (đồng bộ hủy bệnh án nháp & lịch ngày) ──> [KẾT THÚC]
│       ├── [Khách cần chuyển buồng/BS khác] ──> Lễ tân điều chuyển BS/buồng trên STT
│       └── [Đến lượt] ──> Lễ tân xác nhận có mặt, gọi số / gọi lại & chuyển [ĐANG KHÁM] ──> Chuyển sang Giai đoạn D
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

| Giai đoạn | Trường hợp rẽ nhánh có thể xảy ra | Luồng chuẩn (`Luồng_khám_bệnh.md`) | Thực tế Code PHP hiện tại (Điểm khác / Thiếu chốt chặn) |
| :--- | :--- | :--- | :--- |
| **A1. Khách vãng lai đặt Online** | Chưa có TK & hồ sơ bé; chọn trùng giờ; trùng SĐT cũ; TK bị khóa. | Chỉ tạo phiếu đặt lịch chờ xác nhận; chưa tạo hồ sơ cho tới khi Nhân viên tiếp nhận; báo khách nếu trùng giờ. | Tự tạo TK + hồ sơ bé tạm `"Bé của ..."` ngay khi đặt; âm thầm dời sang slot gần nhất nếu kín; chưa chặn SĐT của TK đang bị khóa. |
| **A3. Khách có TK đặt Online** | Chưa có hồ sơ bé; TK bị khóa; chọn 1 BS vs nhiều BS; đặt qua Form vs KidBot AI. | Chặn nếu chưa có bé/TK khóa/BS nghỉ; lưới giờ thống nhất; đặt xong chờ NV xác nhận. | Trang chủ & Tab Tài khoản chưa báo slot kín trước khi bấm gửi; AI check khung giờ bước 15 phút trong khi Web dùng bước 60 phút. |
| **B. Chờ & trước khám** | Nhân viên duyệt Online vs bỏ qua Offline; khách đổi/hủy lịch; BS nghỉ đột xuất. | Online phải duyệt; Offline bỏ qua duyệt; chặn khách đổi/hủy sau Check-in. | Khách có thể tự đổi/hủy cả sau Check-in; modal dời giờ còn dùng khung giờ cố định; BS nghỉ có chức năng điều phối chuyển hàng loạt sang BS khác. |
| **C. Tiếp nhận & Hàng đợi** | Thu thập dữ liệu tạo hồ sơ nếu chưa có; BS nghỉ lúc check-in; ưu tiên Triage; vắng mặt. | Tiếp nhận lịch → Tạo hồ sơ nếu chưa có → Phát STT vào Hàng đợi. | Bấm Check-in trực tiếp trên trang Lịch hẹn chưa tự phát STT sang Hàng đợi; hồ sơ khách vãng lai được sửa đè từ bản tạm thay vì tạo mới sau tiếp nhận. |
| **D. Khám 3 bước & Chuyển tiếp** | Làm tại chỗ vs Chuyển phòng CLS (`PK202`) vs Chuyển tiếp BS chuyên khoa khác. | Đủ 3 bước; chuyển phòng/BS quay lại chu trình khám của BS tiếp nhận; xong hết mới gộp hóa đơn. | Chốt chặn CLS chỉ kiểm tra ở server khi bấm Kết thúc ca; nếu 1 BS trong nhóm nhiều BS nghỉ ngang chưa chốt thì nhóm có thể bị chờ chưa ra hóa đơn. |
| **E. Quay lại Nhân viên & In đơn** | Kiểm tra/sửa/thêm dịch vụ & đơn thuốc; bỏ mua thuốc; thanh toán; hoàn/hủy; phát thuốc FEFO. | Nhân viên kiểm tra, chỉnh sửa/thêm dịch vụ hoặc đơn thuốc → Tổng thanh toán → Thanh toán → In đơn. | Chưa có nút UI thêm dịch vụ ngay tại Thu ngân và chưa có UI thêm đơn thuốc mới ngoài đơn BS; sửa thuốc sau thu chưa khóa khi đã phát; chưa có nút in riêng Đơn thuốc tại quầy. |
