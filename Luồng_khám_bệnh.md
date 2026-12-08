# 🏥 Sơ Đồ Luồng Hoạt Động Khám Bệnh Chuẩn (Dạng Văn Bản Thuần)

> **Mục tiêu tài liệu:** Thể hiện trọn vẹn **1 chu trình khám bệnh hoàn chỉnh từ khi bắt đầu đến khi kết thúc** theo đúng luồng nghiệp vụ yêu cầu:
> **Đặt lịch (Khách vãng lai / Đã có tài khoản · Online / Offline đặt hộ) → Nhân viên (Kiểm tra/Xác nhận Online hoặc Bỏ qua xác nhận Offline → Tiếp nhận → Thu thập dữ liệu tạo hồ sơ nếu chưa có → Hàng đợi) → Bác sĩ (Danh sách ca → Khám 3 bước + Chuyển tiếp phòng/bác sĩ khác quay lại chu trình khám) → Quay lại Nhân viên (Kiểm tra/Sửa/Thêm dịch vụ & đơn thuốc → Tổng thanh toán → Thanh toán → In đơn & Hoàn tất)**.

---

## 1. Sơ Đồ Tổng Quan Chu Trình Khám Bệnh Khép Kín (Bắt Đầu → Kết Thúc)

```text
[BẮT ĐẦU: Khách hàng có nhu cầu khám bệnh]
        │
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 1: ĐẶT LỊCH KHÁM (2 Đối tượng × 2 Kênh đặt lịch)                 │
│ • Đối tượng: (1) Khách vãng lai (chưa có TK) hoặc (2) Khách đã có tài khoản │
│ • Kênh đặt:  [A] Đặt Online trên hệ thống  |  [B] Nhân viên đặt hộ Offline  │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        │ (Đặt lịch xong ──> Chuyển toàn bộ sang phần Nhân viên xử lý)
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Kiểm soát lịch → Tạo hồ sơ → Hàng đợi)         │
│ ├── Nếu đặt [ONLINE]:  Nhân viên KIỂM TRA thông tin & XÁC NHẬN lịch hẹn     │
│ └── Nếu đặt [OFFLINE]: BỎ QUA bước xác nhận (do nhân viên trực tiếp tạo)    │
│        │                                                                    │
│        ▼                                                                    │
│ • Tiếp nhận lịch hẹn ──> Thu thập dữ liệu từ khách hàng:                    │
│   ├── Chưa có hồ sơ ──> Tạo hồ sơ khách hàng / bệnh nhi mới                 │
│   └── Đã có hồ sơ   ──> Đối chiếu & cập nhật thông tin mới (nếu có)         │
│        │                                                                    │
│        ▼                                                                    │
│ • Chuyển vào mục HÀNG ĐỢI (Cấp STT, gắn ưu tiên nếu có, phân buồng/BS)      │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        │ (Gọi số vào khám)
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Danh sách ca → Khám 3 bước)              │
│ • Xem Danh sách các ca khám → Tiếp nhận bệnh nhân vào phòng khám            │
│ • Quy trình khám 3 bước:                                                    │
│   ├── Bước 1: Xem thông tin bệnh nhi (sinh hiệu, dị ứng, lịch sử khám)      │
│   ├── Bước 2: Khám lâm sàng & ghi kết quả khám (chỉ định CLS nếu cần)       │
│   └── Bước 3: Kê đơn thuốc, hẹn tái khám & Kết thúc ca                      │
│ • Rẽ nhánh chuyển tiếp (nếu cần):                                           │
│   └── Chuyển tiếp ca bệnh sang Phòng khác / Bác sĩ khác                     │
│       ──> Quay lại chu trình khám của Bác sĩ tiếp nhận (Xem → Khám → Kê đơn)│
└─────────────────────────────────────────────────────────────────────────────┘
        │
        │ (Hoàn tất chu trình khám ──> Chuyển hồ sơ ca bệnh về lại Nhân viên)
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN (Kiểm tra · Chỉnh sửa · Thanh toán)    │
│ • Kiểm tra lại danh sách Dịch vụ & Đơn thuốc của ca bệnh                    │
│ • Chỉnh sửa hoặc Thêm dịch vụ khác / Đơn thuốc khác vào ca bệnh (nếu cần)   │
│ • Tính TỔNG THANH TOÁN (Tiền khám + Dịch vụ + Thuốc)                        │
│ • Thực hiện THANH TOÁN (Tiền mặt / Chuyển khoản VietQR / Thẻ)               │
│ • IN ĐƠN (In hóa đơn / phiếu thu / đơn thuốc)                               │
│ • (Nếu có mua thuốc tại PK) ──> Quầy Dược cấp phát thuốc theo đơn           │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        ▼
[KẾT THÚC CHU TRÌNH KHÁM BỆNH — Khách nhận đơn/thuốc & lịch tái khám (nếu có)]
```

---

## 2. Sơ Đồ Chi Tiết Luồng Hoạt Động, Thao Tác & Nhánh Rẽ Từng Giai Đoạn

### GIAI ĐOẠN 1: ĐẶT LỊCH KHÁM (Khách vãng lai / Đã có tài khoản · Online / Offline)

```text
[1. KHỞI TẠO ĐẶT LỊCH KHÁM]
│
├── Xác định đối tượng khách hàng:
│   ├── (A) Khách vãng lai (Chưa có tài khoản trên hệ thống)
│   └── (B) Khách hàng đã có tài khoản (Đã đăng ký tài khoản Phụ huynh)
│
└── Chọn 1 trong 2 kênh đặt lịch:
    │
    ├── KÊNH 1A — ĐẶT LỊCH ONLINE TRÊN HỆ THỐNG (Khách tự thao tác)
    │   ├── Đối với Khách vãng lai:
    │   │   ├── Thao tác: Vào Trang chủ → Nhập thông tin liên hệ (Tên phụ huynh, SĐT), ngày/giờ dự kiến, chọn BS (hoặc để trống), ghi chú
    │   │   └── Kết quả: Sinh phiếu đặt lịch kênh [ONLINE - KHÁCH VÃNG LAI] ở trạng thái [CHỜ XÁC NHẬN]
    │   │
    │   └── Đối với Khách đã có tài khoản:
    │       ├── Thao tác: Đăng nhập → Chọn bé (hoặc chọn trong hồ sơ), chọn BS (1 hoặc nhiều BS), chọn ngày/khung giờ trống, nhập lý do khám
    │       │   (Có thể tự đặt qua Form Đặt lịch hoặc đặt từng bước qua Trợ lý KidBot AI)
    │       ├── Nhánh kiểm tra: Chặn nếu tài khoản bị khóa, BS tạm nghỉ hoặc khung giờ đã kín/quá khứ
    │       └── Kết quả: Sinh phiếu đặt lịch kênh [ONLINE - ĐÃ CÓ TÀI KHOẢN] ở trạng thái [CHỜ XÁC NHẬN]
    │
    │   ──> Cả 2 trường hợp đặt Online đều chuyển sang Giai đoạn 2 (Bước 2.1A: Nhân viên kiểm tra & xác nhận)
    │
    └── KÊNH 1B — NHÂN VIÊN ĐẶT LỊCH HỘ (OFFLINE) (Qua điện thoại hoặc trực tiếp tại quầy)
        ├── Đối với Khách vãng lai:
        │   └── Nhân viên nhập thông tin đặt hẹn hộ khách (Tên PH, SĐT, thông tin bé nếu có, bác sĩ, ngày/giờ khám)
        └── Đối với Khách đã có tài khoản:
            └── Nhân viên tra cứu SĐT/tài khoản khách → chọn hồ sơ bé có sẵn (hoặc thêm bé mới), chọn BS, ngày/giờ khám
        └── Kết quả: Sinh phiếu đặt lịch kênh [OFFLINE - NHÂN VIÊN ĐẶT HỘ]
            ──> Chuyển sang Giai đoạn 2 (Bước 2.1B: BỎ QUA bước xác nhận, vào thẳng Tiếp nhận)
```

---

### GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Kiểm soát lịch → Tiếp nhận & Tạo hồ sơ → Hàng đợi)

```text
[2. LUỒNG XỬ LÝ CỦA NHÂN VIÊN]
│
├── Bước 2.1: Phân luồng kiểm soát lịch hẹn theo kênh đặt
│   │
│   ├── Nhánh 2.1A — Lịch đặt [ONLINE] (Từ Kênh 1A):
│   │   ├── Mục đích: Kiểm soát tính chính xác của các thông tin đặt lịch online
│   │   ├── Thao tác Nhân viên: Kiểm tra SĐT, thông tin bé, bác sĩ chọn, khung giờ trống & tránh trùng lịch
│   │   └── Rẽ nhánh quyết định:
│   │       ├── [Thông tin sai / Khách hủy / Không liên hệ được] ──> Hủy lịch hẹn [ĐÃ HỦY] ──> [KẾT THÚC]
│   │       ├── [Cần điều chỉnh giờ / đổi bác sĩ] ──> Nhân viên sửa lại giờ hoặc gán bác sĩ phù hợp
│   │       └── [Thông tin hợp lệ] ──> Nhân viên bấm [XÁC NHẬN LỊCH HẸN] ──> Sang Bước 2.2
│   │
│   └── Nhánh 2.1B — Lịch đặt [OFFLINE] (Từ Kênh 1B — Nhân viên đặt hộ):
│       └── Vì do chính nhân viên tạo nên BỎ QUA bước xác nhận ──> Chuyển thẳng sang Bước 2.2 (Tiếp nhận lịch hẹn)
│
├── Bước 2.2: Tiếp nhận lịch hẹn & Thu thập dữ liệu tạo hồ sơ (nếu chưa có)
│   ├── Nhân viên mở phiếu lịch hẹn để tiếp nhận khi khách hàng đến (hoặc khi hoàn tất tiếp nhận thông tin)
│   ├── Kiểm tra hồ sơ khách hàng / bệnh nhi trên hệ thống (tra cứu theo SĐT / Mã / Tên):
│   │   │
│   │   ├── [Trường hợp 1: CHƯA CÓ HỒ SƠ] (Thường gặp ở Khách vãng lai hoặc bé mới chưa từng khám)
│   │   │   ├── Thao tác: Nhân viên tiến hành thu thập đầy đủ dữ liệu từ khách hàng:
│   │   │   │   └── Họ tên phụ huynh, SĐT, Họ tên bé, Ngày sinh, Giới tính, Cân nặng, Chiều cao, Tiền sử dị ứng, Bệnh nền, Triệu chứng
│   │   │   └── Hệ thống: TẠO HỒ SƠ BỆNH NHI MỚI (và gắn/tạo tài khoản phụ huynh nếu cần)
│   │   │
│   │   └── [Trường hợp 2: ĐÃ CÓ HỒ SƠ] (Khách có tài khoản hoặc khách cũ đã từng khám)
│   │       └── Thao tác: Đối chiếu thông tin cũ, thu thập & cập nhật lại chỉ số mới lần khám này (cân nặng, nhiệt độ, triệu chứng)
│   │
│   └── Kết quả Bước 2.2: Lịch hẹn chuyển trạng thái [ĐÃ TIẾP NHẬN], hồ sơ khách hàng/bé đã đầy đủ & chuẩn hóa
│
└── Bước 2.3: Chuyển vào mục HÀNG ĐỢI
    ├── Kiểm tra bác sĩ được phân công:
    │   ├── [Nếu BS đang tạm nghỉ / bận đột xuất] ──> Điều phối chọn BS thay thế hoặc chuyển buồng khác
    │   └── [Nếu BS sẵn sàng] ──> Tiếp tục đưa vào hàng đợi
    ├── Thao tác: Gắn STT tự động, phân loại mức độ ưu tiên Triage (nếu bé sốt cao/cấp cứu đẩy lên đầu), gán Buồng khám
    ├── Rẽ nhánh trên Hàng đợi:
    │   ├── [Khách vắng mặt / Hủy chờ] ──> Hủy STT hàng đợi ──> [KẾT THÚC]
    │   └── [Khách có mặt] ──> Nhân viên xác nhận có mặt, gọi số / gọi lại & chuyển trạng thái [ĐANG CHỜ / ĐANG KHÁM]
    └── Kết quả: Bệnh nhi xuất hiện trong Danh sách ca khám của Bác sĩ ──> Chuyển sang Giai đoạn 3
```

---

### GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Danh sách ca → Khám 3 bước & Chuyển tiếp)

```text
[3. LUỒNG XỬ LÝ CỦA BÁC SĨ]
│
├── Bước 3.0: Xem danh sách ca khám & Tiếp nhận bệnh nhân
│   ├── Thao tác: Bác sĩ xem Danh sách các ca khám trên màn hình (lọc theo trạng thái chờ/đã xong, ưu tiên ca khẩn)
│   └── Chọn ca bệnh nhi ──> Bấm tiếp nhận bắt đầu khám (trạng thái ca chuyển sang [ĐANG KHÁM])
│
├── QUÁ TRÌNH KHÁM 3 BƯỚC:
│   │
│   ├── BƯỚC 1 — Xem thông tin bệnh nhi
│   │   ├── Xem hồ sơ hành chính, cân nặng, chiều cao, nhiệt độ, SpO2
│   │   ├── Xem Cảnh báo tiền sử dị ứng thuốc/thực phẩm, bệnh nền & lịch sử các lần khám trước
│   │   └── Cập nhật bổ sung sinh hiệu hoặc ghi nhận khám ban đầu (nếu cần)
│   │
│   ├── BƯỚC 2 — Ghi kết quả khám lâm sàng (& Chỉ định dịch vụ/CLS nếu cần)
│   │   ├── Thao tác: Ghi triệu chứng, nhận định lâm sàng, chẩn đoán (có thể dùng AI Scribe hỗ trợ ghi nhanh)
│   │   ├── Chọn các dịch vụ kỹ thuật / cận lâm sàng thực hiện tại chỗ (và vật tư tiêu hao đi kèm nếu có)
│   │   │
│   │   └── [RẼ NHÁNH CHUYỂN TIẾP CA BỆNH (NẾU CẦN)]:
│   │       ├── Trường hợp A: Cần làm xét nghiệm / thủ thuật ở Phòng chức năng (CLS, nội soi, khí dung...)
│   │       │   └── Chuyển phiếu sang Phòng thực hiện (VD: PK202) ──> Ca sang trạng thái [CHỜ KẾT QUẢ]
│   │       │       ──> Bác sĩ / KTV phòng đó thực hiện theo chu trình (Xem thông tin → Thực hiện & ghi kết quả → Trả kết quả)
│   │       │       ──> Trả kết quả về bác sĩ chính để tiếp tục Bước 3
│   │       │
│   │       └── Trường hợp B: Phát hiện bệnh lý cần Bác sĩ chuyên khoa khác khám thêm / hội chẩn
│   │           └── Chuyển tiếp ca bệnh sang Bác sĩ khác (kèm lý do chuyển tiếp)
│   │               ──> QUAY LẠI CHU TRÌNH KHÁM CỦA BÁC SĨ TIẾP NHẬN:
│   │                   [BS mới xem danh sách ca → Tiếp nhận → Bước 1: Xem thông tin → Bước 2: Khám & ghi kết quả → Bước 3: Kê đơn/Kết luận]
│   │
│   └── BƯỚC 3 — Kê đơn thuốc, Hẹn tái khám & Kết thúc ca
│       ├── Thao tác kê đơn: Chọn thuốc (tìm tên/hoạt chất hoặc áp dụng Đơn thuốc mẫu), xem gợi ý liều theo cân nặng (Smart Dosing)
│       ├── Kiểm tra an toàn: Đối chiếu cảnh báo dị ứng / tương tác thuốc & tồn kho hiện tại
│       ├── Thao tác hẹn tái khám:
│       │   ├── [Nếu cần theo dõi lại] ──> Chọn ngày hẹn tái khám & buổi (Sáng/Chiều) để tạo lịch tái khám
│       │   └── [Nếu không cần tái khám] ──> Chọn "Không hẹn tái khám"
│       └── Bấm [KẾT THÚC CA]:
│           ├── Chặn nếu vẫn còn chỉ định phòng khác đang chờ chưa trả kết quả
│           ├── Lưu chính thức kết quả khám, bệnh án, danh sách dịch vụ đã dùng & đơn thuốc đã kê
│           └── Giải phóng trạng thái buồng khám bác sĩ về [SẴN SÀNG]
│
└── Kết quả Giai đoạn 3: Hồ sơ ca bệnh, danh sách dịch vụ & đơn thuốc được đẩy ngược lại phần Nhân viên
    ──> Chuyển sang Giai đoạn 4 (Quay lại Nhân viên)
```

---

### GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN (Kiểm tra · Chỉnh sửa/Thêm · Thanh toán · In đơn)

```text
[4. NHÂN VIÊN TIẾP NHẬN LẠI CA BỆNH TỪ BÁC SĨ]
│
├── Bước 4.1: Kiểm tra lại Dịch vụ & Đơn thuốc của ca bệnh
│   ├── Nhân viên mở chi tiết ca bệnh / hóa đơn chờ xử lý do bác sĩ chuyển về
│   ├── Kiểm tra đầy đủ 3 phần:
│   │   ├── (1) Phí khám bác sĩ (bao gồm các bác sĩ đã khám nếu có chuyển tiếp)
│   │   ├── (2) Danh sách Dịch vụ kỹ thuật / Cận lâm sàng & Vật tư đã thực hiện
│   │   └── (3) Danh sách Đơn thuốc bác sĩ đã kê
│   │
│   └── [RẼ NHÁNH CHỈNH SỬA / THÊM MỚI TRƯỚC KHI THANH TOÁN]:
│       ├── [Khách phát sinh / bổ sung dịch vụ] ──> Nhân viên CHỈNH SỬA hoặc THÊM DỊCH VỤ khác vào ca bệnh
│       ├── [Khách đổi thuốc / bỏ bớt thuốc / thêm đơn thuốc] ──> Nhân viên CHỈNH SỬA hoặc THÊM ĐƠN THUỐC khác cho ca bệnh
│       │   └── (Ví dụ: Khách không mua thuốc tại PK → bỏ chọn thuốc để tiền thuốc về 0đ)
│       └── [Không phát sinh thay đổi] ──> Giữ nguyên danh sách từ bác sĩ
│
├── Bước 4.2: Tính Tổng thanh toán
│   └── Hệ thống tự động cộng dồn lại chính xác sau khi nhân viên kiểm tra/chỉnh sửa:
│       [TỔNG THANH TOÁN = Tiền khám + Tổng tiền Dịch vụ/Vật tư + Tổng tiền Đơn thuốc]
│
├── Bước 4.3: Thực hiện Thanh toán
│   ├── Chọn hình thức thanh toán:
│   │   ├── Tiền mặt tại quầy
│   │   ├── Chuyển khoản / Quét mã VietQR
│   │   └── Thẻ ngân hàng
│   ├── Rẽ nhánh ngoại lệ tài chính (nếu phát sinh):
│   │   ├── [Cần hủy hóa đơn lập sai trước khi thu] ──> Gửi yêu cầu hủy (hoặc duyệt hủy theo quy trình phân quyền)
│   │   └── [Khách đã trả tiền nhưng đổi ý / trả dịch vụ/thuốc] ──> Thực hiện quy trình Hoàn tiền / Điều chỉnh sau thu
│   └── Xác nhận hoàn tất thu tiền ──> Trạng thái chuyển sang [ĐÃ THANH TOÁN]
│
├── Bước 4.4: In đơn & Bàn giao cho Khách hàng
│   ├── Nhân viên bấm [IN ĐƠN]:
│   │   ├── In Hóa đơn / Phiếu thu tiền chi tiết
│   │   └── In Đơn thuốc / Phiếu hướng dẫn sử dụng (và phiếu kết quả khám nếu khách cần)
│   └── Nhánh cấp phát thuốc:
│       ├── [Nếu có mua thuốc tại phòng khám] ──> Mở khóa sang Quầy Dược cấp phát thuốc theo lô (FEFO) giao khách
│       └── [Nếu không mua thuốc tại phòng khám] ──> Bàn giao hóa đơn/đơn thuốc giấy cho khách tự mua ngoài
│
└── [KẾT THÚC CHU TRÌNH KHÁM BỆNH HOÀN CHỈNH]
```

---

## 3. Bảng Tổng Hợp Các Điểm Rẽ Nhánh Chính Trong Luồng Mới

| Giai đoạn | Điểm rẽ nhánh | Điều kiện | Hướng xử lý tiếp theo |
| :--- | :--- | :--- | :--- |
| **1. Đặt lịch** | Đối tượng khách | Khách vãng lai vs Đã có tài khoản | Khách vãng lai nhập thông tin liên hệ mới; Khách có tài khoản chọn sẵn hồ sơ bé (hoặc nhờ nhân viên đặt hộ). |
| **1 → 2. Kênh đặt** | Online vs Offline | Khách tự đặt Online hay Nhân viên đặt hộ Offline? | **Online:** Bắt buộc qua Nhân viên kiểm tra & xác nhận.<br>**Offline:** Bỏ qua bước xác nhận, vào thẳng bước Tiếp nhận. |
| **2. Tiếp nhận** | Kiểm tra hồ sơ | Đã có hồ sơ hay Chưa có hồ sơ? | **Chưa có:** Thu thập đầy đủ dữ liệu khách để tạo hồ sơ mới.<br>**Đã có:** Đối chiếu & cập nhật chỉ số mới → Chuyển vào Hàng đợi. |
| **2. Hàng đợi** | Tình trạng chờ | BS nghỉ đột xuất / Khách vắng mặt / Ưu tiên Triage? | BS nghỉ → đổi BS; Vắng mặt → hủy lượt; Ưu tiên → đẩy đầu hàng chờ → Gọi vào khám. |
| **3. Khám bệnh** | Cần chuyển tiếp? | Có cần chuyển Phòng CLS hoặc Bác sĩ chuyên khoa khác? | **Có:** Chuyển tiếp phòng/bác sĩ khác → **Quay lại chu trình khám của bác sĩ tiếp nhận**.<br>**Không:** Hoàn tất đủ 3 bước → Kết thúc ca trả về Nhân viên. |
| **4. Sau khám (Nhân viên)** | Dịch vụ & Đơn thuốc | Có cần sửa hoặc thêm dịch vụ/đơn thuốc khác không? | **Có:** Nhân viên chỉnh sửa/thêm dịch vụ hoặc đơn thuốc → Cập nhật lại Tổng thanh toán.<br>**Không:** Chốt tổng tiền → Thanh toán → In đơn → Kết thúc. |
