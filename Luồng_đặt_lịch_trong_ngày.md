# 🏥 Luồng Đặt Lịch Trong Ngày & Phương Án Xử Lý Các Trường Hợp Thực Tế

> **Mục tiêu tài liệu:** Chuẩn hóa toàn bộ **các kịch bản đặt lịch khám phát sinh trong ngày hôm nay (`NGÀY KHÁM = HÔM NAY`)** dựa trên cấu trúc **4 Giai đoạn khép kín** ([Luồng_khám_bệnh.md](file:///C:/Du-an-1_Kidcare/Luồng_khám_bệnh.md)):
> **GIAI ĐOẠN 1 (Đặt lịch khám: Online / Offline) → GIAI ĐOẠN 2 (Nhân viên: Kiểm soát lịch → Tạo/Đối chiếu hồ sơ → Hàng đợi) → GIAI ĐOẠN 3 (Bác sĩ Nhi khoa: Danh sách ca → Khám 3 bước + Chuyển tiếp) → GIAI ĐOẠN 4 (Quay lại Nhân viên: Kiểm tra · Chỉnh sửa · Thanh toán · In đơn)**.

---

## 1. Sơ Đồ Tổng Quan Luồng Đặt Lịch Trong Ngày (Nguyên Tắc Tách Giữ Chỗ vs Hàng Đợi)

```text
[BẮT ĐẦU: Khách hàng phát sinh nhu cầu khám TRONG NGÀY HÔM NAY]
        │
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 1: ĐẶT LỊCH KHÁM TRONG NGÀY                                       │
│ • Nguyên tắc thời gian: Chỉ cho đặt khung 1 giờ (07:00 - 21:00) từ giờ      │
│   hiện tại trở đi (khóa toàn bộ ngày/giờ quá khứ + ngưỡng cắt sát giờ)     │
│ • Kênh đặt: [A] Đặt Online trên hệ thống  |  [B] Nhân viên đặt hộ Offline   │
│   ├── [A1] Khách vãng lai Web     | [A2] Khách đã có tài khoản              │
│   └── [B1] Đặt qua Số điện thoại  | [B2] Đặt trực tiếp tại Quầy (Walk-in)   │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        │ (Đặt lịch xong ──> Chuyển toàn bộ sang phần Nhân viên xử lý)
        ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Kiểm soát lịch → Tạo hồ sơ → Hàng đợi)         │
│ ├── Nếu đặt [ONLINE]:  Nhân viên KIỂM TRA thông tin & XÁC NHẬN lịch hẹn     │
│ ├── Nếu đặt [OFFLINE - Điện thoại]: BỎ QUA xác nhận ──> Giữ chỗ theo giờ    │
│ └── Nếu đặt [OFFLINE - Walk-in tại quầy]: BỎ QUA giữ chỗ ──> Tiếp nhận ngay │
│        │                                                                    │
│        │ (LƯU Ý QUAN TRỌNG: Chỉ khi khách ĐẾN QUẦY mới qua bước Tiếp nhận)  │
│        ▼                                                                    │
│ • Tiếp nhận lịch hẹn ──> Thu thập & khớp dữ liệu từ khách hàng:             │
│   ├── Chưa có hồ sơ ──> Tạo hồ sơ khách hàng / bệnh nhi mới                 │
│   └── Đã có hồ sơ   ──> Đối chiếu theo SĐT + đúng bé & cập nhật sinh hiệu   │
│        │                                                                    │
│        ▼                                                                    │
│ • Chuyển vào mục HÀNG ĐỢI (Cấp STT, hiển thị tải các buồng, ghép nhóm 1..N) │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        │ (Gọi số vào khám — CHỈ hiển thị cho Bác sĩ sau khi đã vào Hàng đợi)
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
│ • Kiểm tra & chỉnh sửa/bổ sung Dịch vụ + Đơn thuốc (gộp nếu khám nhiều BS)  │
│ • Tính TỔNG THANH TOÁN → Thực hiện Thanh toán → In đơn & Cấp phát thuốc     │
└─────────────────────────────────────────────────────────────────────────────┘
        │
        ▼
[KẾT THÚC CHU TRÌNH KHÁM BỆNH TRONG NGÀY]
```

---

## 2. Chi Tiết Các Trường Hợp Trong Ngày & Hướng Giải Quyết Theo Chuẩn Giai Đoạn

### TRƯỜNG HỢP 1: Đặt buổi sáng → Chiều (hoặc khung giờ muộn hơn) mới tới khám
> **Bối cảnh:** 08:30 sáng khách đặt lịch khám cho khung `15:00 - 16:00` chiều cùng ngày (qua Web Online hoặc gọi Điện thoại).
> **Bài toán cốt lõi:** Làm sao không đẩy nhầm khách vào màn hình Bác sĩ từ buổi sáng khi bé chưa đến, đồng thời kiểm soát được rủi ro khách quên lịch/đến trễ/bùng lịch (No-show) làm lãng phí slot chiều.

```text
[TRƯỜNG HỢP 1: ĐẶT BUỔI SÁNG — CHIỀU MỚI KHÁM]
│
├── GIAI ĐOẠN 1: ĐẶT LỊCH KHÁM (Lúc 08:30 sáng cho khung 15:00 - 16:00)
│   ├── Kênh đặt: [A] Đặt Online trên hệ thống  |  [B] Nhân viên đặt hộ Offline (Điện thoại)
│   ├── Dữ liệu đầu vào: Phụ huynh, SĐT, Bé (nếu có tài khoản), Ngày = HÔM NAY, Khung = 15:00 - 16:00
│   └── Chuyển toàn bộ sang GIAI ĐOẠN 2 để Nhân viên kiểm soát
│
├── GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Kiểm soát lịch → Chờ khách tới quầy → Hàng đợi)
│   ├── Bước 2.1 — Xử lý lúc 08:30 sáng (Giữ chỗ theo giờ, CHƯA đẩy Hàng đợi):
│   │   ├── Nếu đặt [ONLINE]:  Nhân viên KIỂM TRA thông tin, thu thập tên bé (nếu là khách vãng lai) & XÁC NHẬN giữ slot 15:00
│   │   ├── Nếu đặt [OFFLINE]: BỎ QUA bước xác nhận ──> Lưu thẳng trạng thái [ĐÃ XÁC NHẬN GIỮ CHỖ 15:00 - 16:00]
│   │   └── HƯỚNG GIẢI QUYẾT BÀI TOÁN "CA MA": Tuyệt đối CHƯA tạo ca khám trên màn hình Bác sĩ lúc 08:30 sáng
│   │
│   ├── Bước 2.2 — Điểm kiểm tra trước giờ khám chiều (14:00 - 15:30):
│   │   ├── [Trước giờ khám 60p]: Gửi thông báo nhắc lịch (Zalo/SMS) để khách xác nhận Có đi / Đổi khung giờ
│   │   ├── [Khách tới ĐÚNG GIỜ (14:45 - 15:15)]: Tiến hành Tiếp nhận lịch hẹn bình thường
│   │   ├── [Khách tới SỚM (> 30 phút)]: Kiểm tra tải BS hiện tại: BS rảnh → Tiếp nhận luôn | BS đông → Chờ tới gần giờ hẹn
│   │   ├── [Khách tới TRỄ khung hẹn]: Đổi sang cuối hàng đợi khung giờ thực tế hoặc đề xuất chuyển sang BS khác đang trống
│   │   └── [Quá khung giờ + 30p chưa tới (No-show)]: Đánh dấu [QUÁ GIỜ / HỦY VẮNG] ──> Giải phóng slot 15:00 cho khách tại quầy
│   │
│   └── Bước 2.3 — Khi khách CÓ MẶT tại quầy lúc chiều:
│       ├── Tiếp nhận lịch hẹn ──> Thu thập dữ liệu (Thân nhiệt, Triệu chứng, Bác sĩ):
│       │   ├── Chưa có hồ sơ ──> Tạo hồ sơ khách hàng / bệnh nhi mới
│       │   └── Đã có hồ sơ   ──> Đối chiếu theo SĐT + đúng bé & cập nhật sinh hiệu mới
│       └── Chuyển vào mục HÀNG ĐỢI (Lúc này mới cấp STT và đẩy lên danh sách chờ của Bác sĩ)
│
├── GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Danh sách ca → Khám 3 bước)
│   ├── Bác sĩ chỉ nhìn thấy bé từ thời điểm bé đã có STT trong Hàng đợi buổi chiều
│   ├── Thực hiện Bước 1 (Xem thông tin) → Bước 2 (Khám & chỉ định CLS) → Bước 3 (Kê đơn, hẹn tái khám & Kết thúc ca)
│   └── Rẽ nhánh (nếu cần): Chuyển tiếp Phòng CLS hoặc Bác sĩ khác ──> Quay lại chu trình khám của Bác sĩ tiếp nhận
│
└── GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN
    └── Kiểm tra/Chỉnh sửa dịch vụ & đơn thuốc → Tổng thanh toán → Thanh toán → In đơn & Hoàn tất
```

---

### TRƯỜNG HỢP 2: Đặt & Khám trực tiếp tại Quầy (Walk-in — Khách đến là khám ngay)
> **Bối cảnh:** 09:40 sáng phụ huynh đưa bé đến thẳng quầy lễ tân không đặt hẹn trước và muốn khám ngay.
> **Bài toán cốt lõi:** Không làm đứt nhịp khách đã đặt hẹn đúng giờ trước đó, không dồn hết khách Walk-in vào 1 bác sĩ quen dẫn đến quá tải, và không tạo trùng hồ sơ nếu bé đã từng khám.

```text
[TRƯỜNG HỢP 2: ĐẶT TRỰC TIẾP TẠI QUẦY — WALK-IN TRONG NGÀY]
│
├── GIAI ĐOẠN 1: ĐẶT LỊCH / YÊU CẦU KHÁM TẠI QUẦY
│   ├── Kênh đặt: [B] Nhân viên đặt hộ Offline (Khách đứng trực tiếp tại quầy lễ tân)
│   └── HƯỚNG GIẢI QUYẾT THAO TÁC THỪA: Gộp chung vào màn hình HÀNG ĐỢI (Tra cứu → Tiếp nhận), không cần tạo phiếu hẹn hẹn giờ rồi mới check-in
│
├── GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Tra cứu → Hồ sơ → Điều phối tải → Hàng đợi)
│   ├── BỎ QUA bước xác nhận lịch (do nhân viên trực tiếp tiếp nhận khách đang có mặt)
│   ├── Bước 2.1 — Tra cứu bắt buộc theo SĐT / Tên bé:
│   │   ├── Đã có hồ sơ   ──> Đối chiếu ĐÚNG bé (tránh nhầm giữa anh/chị em dùng chung 1 SĐT phụ huynh) & khóa cố định Tên/SĐT/Phụ huynh
│   │   └── Chưa có hồ sơ ──> Thu thập thông tin mở hồ sơ khách hàng / bệnh nhi mới
│   │
│   ├── Bước 2.2 — Điều phối Bác sĩ & Tránh xung đột với khách đặt hẹn:
│   │   ├── Kiểm tra định mức dự phòng Walk-in trong khung giờ hiện tại (VD: tối đa 4 hẹn trước + 2 Walk-in/giờ)
│   │   ├── Hiển thị số ca đang chờ thực tế cạnh tên từng Bác sĩ (VD: BS A: 5 ca ~50p | BS B: 1 ca ~10p)
│   │   ├── Tư vấn chọn 1 hoặc nhiều Bác sĩ khám + nhập Thân nhiệt & Triệu chứng
│   │   └── Báo rõ thời gian chờ dự kiến cho phụ huynh ngay tại quầy trước khi phát số
│   │
│   └── Bước 2.3 — Chuyển vào mục HÀNG ĐỢI
│       └── Cấp STT theo quy tắc xen kẽ (Ưu tiên khách đặt lịch đến đúng giờ trước, lấp khách Walk-in vào khoảng trống giữa các ca hẹn)
│
├── GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Danh sách ca → Khám 3 bước)
│   ├── Gọi STT vào khám khi tới lượt tại buồng đã phân
│   ├── Quy trình 3 bước: Bước 1 (Xem hồ sơ/dị ứng/sinh hiệu) → Bước 2 (Khám & CLS) → Bước 3 (Kê đơn & Kết thúc ca)
│   └── Rẽ nhánh chuyển tiếp (nếu khám nhiều chuyên khoa): Khám lần lượt theo từng Bác sĩ trong nhóm khám
│
└── GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN
    └── Kiểm tra tổng dịch vụ & thuốc của toàn bộ bác sĩ → Thanh toán 1 hóa đơn → In đơn & Cấp phát thuốc
```

---

### TRƯỜNG HỢP 3: Đặt lịch qua Số điện thoại trong ngày (Gọi Hotline / Zalo cho Lễ tân)
> **Bối cảnh:** Trong ngày, khách gọi điện thoại đến quầy lễ tân nhờ đặt lịch hộ. Gồm 2 tình huống thực tế: *(3.1) Gọi hẹn khung giờ sau* hoặc *(3.2) Gọi hỏi qua khám luôn ngay bây giờ*.
> **Bài toán cốt lõi:** Lễ tân phải thao tác nhanh trong lúc đang nghe máy (< 30 giây), tránh tạo trùng nhiều phiếu khi khách gọi đổi giờ nhiều lần, và không để khách gọi giữ chỗ ảo đẩy lên màn hình bác sĩ.

```text
[TRƯỜNG HỢP 3: ĐẶT LỊCH QUA SỐ ĐIỆN THOẠI TRONG NGÀY]
│
├── GIAI ĐOẠN 1: NHÂN VIÊN ĐẶT HỘ OFFLINE KHI NGHE ĐIỆN THOẠI
│   ├── Kênh đặt: [B] Nhân viên đặt hộ Offline (Nguồn: Điện thoại / Hotline)
│   ├── Form nhập nhanh (chỉ 4 trường bắt buộc để không nghẽn cuộc gọi):
│   │   ├── SĐT liên hệ * (Tự động tra ngay khách đã từng khám hay có lịch trong ngày chưa)
│   │   ├── Họ tên Phụ huynh * & Tên Bé (có thể điền nhanh nếu bé cũ, hoặc bổ sung chi tiết khi tới quầy)
│   │   ├── Ngày = HÔM NAY & Khung giờ 1 tiếng (≥ khung hiện tại)
│   │   └── Bác sĩ yêu cầu (1 hoặc nhiều BS) hoặc để Nhân viên tự sắp xếp + Ghi chú triệu chứng
│   └── Chuyển sang GIAI ĐOẠN 2 xử lý
│
├── GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Kiểm soát trùng lặp → Giữ chỗ / Chờ tới quầy → Hàng đợi)
│   ├── BỎ QUA bước xác nhận chờ duyệt (do nhân viên đã nói chuyện trực tiếp qua điện thoại)
│   ├── Kiểm tra quy tắc chống trùng lịch trong ngày:
│   │   ├── [SĐT + Bé ĐÃ CÓ lịch hẹn hôm nay]: Hỏi khách để DỜI LỊCH CŨ sang giờ mới (không tạo thêm phiếu trùng)
│   │   └── [Chưa có lịch hôm nay]: Lưu mới ở trạng thái [ĐÃ XÁC NHẬN GIỮ CHỖ]
│   │
│   ├── Rẽ nhánh theo thời điểm khách muốn tới khám:
│   │   ├── Nhánh (3.1) — Khách hẹn khung giờ sau trong ngày (VD: 10h gọi đặt 15h chiều):
│   │   │   └── Giữ chỗ ở Quản lý Lịch hẹn (CHƯA cấp STT, CHƯA lên Bác sĩ) ──> Gửi tin nhắn mã đặt lịch qua SĐT
│   │   │
│   │   └── Nhánh (3.2) — Khách hỏi "Bây giờ tôi qua luôn có khám được không?":
│   │       └── Lễ tân xem tải Hàng đợi hiện tại ──> Báo số ca đang chờ & thời gian ước tính ──> Giữ slot khung hiện tại chờ khách tới
│   │
│   └── Khi khách ĐẾN QUẦY đọc SĐT:
│       ├── Tra cứu SĐT ──> Hiện nút [Xem lịch hẹn] & [Tiếp nhận] (dữ liệu đã điền sẵn)
│       ├── Bổ sung thông tin còn thiếu (nếu khách mới) / Đo thân nhiệt & cập nhật triệu chứng
│       └── Chuyển vào mục HÀNG ĐỢI (Cấp STT chính thức cho Bác sĩ gọi vào)
│
├── GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Danh sách ca → Khám 3 bước)
│   └── Danh sách ca → Bước 1 → Bước 2 (+ chuyển tiếp phòng/BS nếu cần) → Bước 3 → Trả về Nhân viên
│
└── GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN
    └── Kiểm tra/Chỉnh sửa dịch vụ & đơn thuốc → Tổng thanh toán → Thanh toán → In đơn & Hoàn tất
```

---

### TRƯỜNG HỢP 4: Đặt Online sát giờ trong ngày (Khách vãng lai Web / Tài khoản có sẵn)
> **Bối cảnh:** Khách tự đặt trên website lúc `09:50` cho khung `09:00 - 10:00` (hoặc `10:00 - 11:00`) và tới phòng khám ngay trong khi lễ tân đang bận ở quầy chưa kịp bấm *Xác nhận* trên danh sách Online.
> **Bài toán cốt lõi:** Xử lý độ trễ giữa lúc khách đặt online và lúc nhân viên kịp duyệt; tránh khách đặt xong ở phút thứ 58 của khung giờ khi bác sĩ sắp sang khung mới.

```text
[TRƯỜNG HỢP 4: ĐẶT ONLINE SÁT GIỜ TRONG NGÀY]
│
├── GIAI ĐOẠN 1: ĐẶT LỊCH KHÁM ONLINE
│   ├── Đối tượng: (1) Khách vãng lai (nhập Phụ huynh, SĐT, Ngày, Khung giờ, Tùy chọn BS)
│   │          hoặc (2) Khách đã có tài khoản (chọn Bé, chọn ≥ 1 BS, Ngày, Khung giờ, Lý do)
│   ├── HƯỚNG GIẢI QUYẾT ĐẶT SÁT GIỜ (Cut-off Buffer):
│   │   ├── Nếu khung giờ hiện tại còn đủ thời gian (VD: ≥ 20 phút trước khi hết khung): Cho phép đặt khung hiện tại
│   │   └── Nếu sắp hết khung giờ (VD: 09:50 cho khung 09:00 - 10:00): Khóa đặt sát giờ hoặc cảnh báo gợi ý chọn sang khung 10:00 - 11:00
│   └── Phiếu tạo xong chuyển sang GIAI ĐOẠN 2 ở trạng thái [CHỜ XÁC NHẬN]
│
├── GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Xác nhận trước hoặc Xác nhận gộp ngay tại quầy)
│   ├── Tình huống A — Nhân viên kịp gọi xác nhận trước khi khách tới:
│   │   ├── Khách vãng lai: Mở form thu thập Tên bé/Ngày sinh/Giới tính → Lưu thành Lịch hẹn Chính thức (chờ khách tới mới cấp STT)
│   │   └── Khách có tài khoản: Bấm Xác nhận giữ chỗ khung giờ đã đặt
│   │
│   ├── Tình huống B — Khách ĐÃ TỚI QUẦY trước khi nhân viên kịp duyệt Online:
│   │   └── HƯỚNG GIẢI QUYẾT "CHECK-IN GỘP":
│   │       Khi khách đọc SĐT tại thanh tra cứu Hàng đợi → Hiển thị cả lịch [Chờ xác nhận] hôm nay của SĐT đó
│   │       ──> Lễ tân bấm [Tiếp nhận] thực hiện gộp: Xác nhận + Thu thập thông tin bé (nếu thiếu) + Đẩy thẳng vào HÀNG ĐỢI
│   │
│   └── Chuyển vào mục HÀNG ĐỢI (Cấp STT chính thức)
│
├── GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA
│   └── Tiếp nhận vào buồng → Quy trình 3 bước (Xem thông tin → Khám & CLS → Kê đơn & Kết thúc)
│
└── GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN
    └── Kiểm tra/Chỉnh sửa dịch vụ & thuốc → Tính tổng tiền → Thanh toán → In đơn & Hoàn tất
```

---

### TRƯỜNG HỢP 5: Đặt khám nhiều Bác sĩ trong ngày & Sự cố Bác sĩ nghỉ đột xuất
> **Bối cảnh:** Khách đặt khám **2 chuyên khoa cùng ngày** (VD: Nhi tổng quát + Tai mũi họng), hoặc sáng đặt lịch với Bác sĩ A cho ca chiều nhưng trưa Bác sĩ A phải nghỉ/bận đột xuất.
> **Bài toán cốt lõi:** Nếu xếp khung giờ 2 bác sĩ chồng nhau khách không thể phân thân; khi tiếp nhận phải đồng bộ cả nhóm bác sĩ; trong quá trình khám không được để mất hoặc trùng hóa đơn giữa các bác sĩ.

```text
[TRƯỜNG HỢP 5: KHÁM NHIỀU BÁC SĨ & BIẾN ĐỘNG BÁC SĨ TRONG NGÀY]
│
├── GIAI ĐOẠN 1: ĐẶT LỊCH NHIỀU BÁC SĨ (CHUNG MỘT NHÓM HẸN)
│   ├── Kênh: [A] Khách có tài khoản chọn ≥ 2 BS  |  [B] Nhân viên đặt hộ / Tiếp nhận chọn ≥ 2 BS
│   ├── Xếp lịch nối tiếp (tránh trùng giờ):
│   │   └── Bác sĩ 1 ở khung [H : H+1] ──> Bác sĩ 2 tự động xếp ở khung kế tiếp trống gần nhất cùng buổi
│   └── Gắn cùng 1 Mã Nhóm Lịch Hẹn để liên kết toàn bộ các bác sĩ trong ngày
│
├── GIAI ĐOẠN 2: PHẦN NHÂN VIÊN (Xử lý nghỉ đột xuất & Tiếp nhận cả nhóm)
│   ├── Nếu có Bác sĩ nghỉ đột xuất trước giờ hẹn:
│   │   ├── Cảnh báo đỏ ngay tại Lịch hẹn & Hàng đợi danh sách ca bị ảnh hưởng
│   │   └── Cho phép Chuyển ca hàng loạt sang Bác sĩ cùng chuyên khoa hoặc Đổi trực tiếp trên popup Tiếp nhận
│   │
│   └── Khi khách tới quầy Tiếp nhận:
│       ├── Tự động nạp ĐẦY ĐỦ danh sách các bác sĩ thuộc cùng nhóm hẹn (không bỏ sót BS 2, BS 3)
│       ├── Chuyển toàn bộ các phiếu hẹn trong nhóm sang [ĐÃ TIẾP NHẬN]
│       └── Chuyển vào HÀNG ĐỢI với 1 STT thống nhất + N bệnh án riêng biệt theo từng Bác sĩ
│
├── GIAI ĐOẠN 3: PHẦN BÁC SĨ NHI KHOA (Khám nối tiếp — Độc lập theo từng Bác sĩ)
│   ├── Bác sĩ 1 gọi số ──> Khám đủ 3 bước trên bệnh án riêng của BS 1 ──> Kết thúc phần BS 1 (Chưa chốt hóa đơn vội)
│   ├── Trạng thái Hàng đợi cập nhật: [BS 1: Đã xong | BS 2: Đang chờ] — Không làm mất ca của BS 2
│   └── Bác sĩ 2 tiếp nhận ──> Khám đủ 3 bước trên bệnh án riêng của BS 2 ──> Kết thúc ca cuối cùng
│
└── GIAI ĐOẠN 4: QUAY LẠI PHẦN NHÂN VIÊN (Gộp Hóa Đơn Duy Nhất)
    ├── Hệ thống tự tổng hợp chi phí của CẢ BS 1 + BS 2 (không tính trùng 2 lần cùng 1 bác sĩ):
    │   └── [Tổng = Tiền khám BS1 + Tiền khám BS2 + Dịch vụ/CLS của cả nhóm + Thuốc của cả nhóm]
    └── Nhân viên kiểm tra → Thanh toán 1 lần duy nhất → In đơn tổng hợp & Cấp phát thuốc
```

---

## 3. Bảng Tổng Hợp Đối Chiếu Nhanh Theo Từng Trường Hợp Trong Ngày

| Trường hợp | Giai đoạn 1 (Đặt lịch) | Giai đoạn 2 (Nhân viên — Điểm rẽ nhánh xử lý) | Trạng thái trước khi khách tới | Giai đoạn 3 (Bác sĩ) | Giai đoạn 4 (Thanh toán) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Đặt sáng → Chiều khám** | Online `[A]` hoặc Điện thoại `[B]` (chọn khung chiều) | Xác nhận giữ slot 15:00; nhắc lịch trước 60p; quá 30p chưa tới → hủy nhả slot; tới quầy mới Tiếp nhận | Giữ chỗ tại **Quản lý Lịch hẹn** (Chưa lên Bác sĩ) | Chỉ hiện & khám 3 bước sau khi khách đã check-in Hàng đợi | Kiểm tra → Thu tiền → In đơn |
| **2. Trực tiếp tại quầy (Walk-in)** | Không đặt hẹn trước (`[B]` trực tiếp tại sảnh) | Bỏ qua giữ chỗ → Tra SĐT khớp đúng bé → Xem tải các BS + slot đệm Walk-in → Tiếp nhận thẳng Hàng đợi | Có mặt ngay → Vào thẳng **Hàng đợi** có STT | Gọi số xen kẽ theo lượt → Khám 3 bước | Kiểm tra → Thu tiền → In đơn |
| **3. Qua Điện thoại trong ngày** | Nhân viên đặt nhanh `[B]` (4 trường chính, tra trùng SĐT) | Hẹn giờ sau → giữ chỗ ở Lịch hẹn; Qua luôn → kiểm tra tải báo thời gian chờ → Tới quầy bấm Tiếp nhận | Giữ chỗ theo giờ hẹn (hoặc chờ khách qua) | Chỉ hiện sau khi khách tới quầy đọc SĐT nhận STT | Kiểm tra → Thu tiền → In đơn |
| **4. Online sát giờ trong ngày** | `[A]` tự đặt (áp dụng ngưỡng Cut-off 20–30p cuối khung) | Kịp gọi → Xác nhận giữ chỗ; Khách tới trước khi kịp duyệt → **Xác nhận + Tiếp nhận gộp 1 bước** ở quầy | Chờ xác nhận → Gộp Tiếp nhận ngay tại quầy | Khám đủ 3 bước → Chuyển tiếp phòng/BS nếu cần | Kiểm tra → Thu tiền → In đơn |
| **5. Khám nhiều BS / BS nghỉ đột xuất** | Chọn ≥ 2 BS nối khung giờ, chung Mã nhóm hẹn | Đổi BS nếu nghỉ đột xuất; Tiếp nhận gộp cả nhóm BS → tạo 1 STT + N bệnh án riêng | Theo dõi tiến độ từng BS trên cùng 1 STT | Mỗi BS khám & hoàn tất riêng trên bệnh án của mình | Gộp đúng phí khám + dịch vụ + thuốc của mọi BS thành 1 HĐ |
