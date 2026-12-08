<<<<<<< HEAD
# 🏥 Sơ Đồ Luồng Khám Bệnh Hoàn Chỉnh (Dạng Văn Bản Thuần)

> **Mục tiêu tài liệu:** Mô tả trọn vẹn **1 chu trình khám bệnh từ lúc bắt đầu đến khi kết thúc** trong hệ thống phòng khám Nhi khoa **KidCare**, chia rõ theo từng vai trò tiếp nhận xử lý (**Khách hàng → Nhân viên Lễ tân → Bác sĩ (+ Phòng Cận lâm sàng) → Thu ngân (+ Quản trị viên nếu ngoại lệ) → Dược sĩ → Khách hàng sau khám**), kèm **thao tác cụ thể** và **tất cả các nhánh rẽ** theo đúng hệ thống hiện tại.

---

## 1. Sơ Đồ Tổng Quan Một Chu Trình Khám Khép Kín (Bắt Đầu → Kết Thúc)
=======
## 1. Sơ Đồ Tổng Quan Chu Trình Khám Bệnh Khép Kín (Bắt Đầu → Kết Thúc)
>>>>>>> 1a1833d640a70be7e2959131dea208cbe80a8ee1

```text
[BẮT ĐẦU: Phụ huynh có nhu cầu đưa bé đi khám]
        │
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 1: Ở PHÍA KHÁCH HÀNG / PHỤ HUYNH (Trước khi đến phòng khám)   │
│ • Chọn 1 trong 3 cách: Đặt lịch Online / Đặt qua AI / Đến trực tiếp     │
│ • Thao tác phụ: Dời lịch, Hủy lịch hoặc Gửi ghi chú cho bác sĩ          │
└─────────────────────────────────────────────────────────────────────────┘
        │
        │ (Nếu đặt lịch trước → chuyển sang Nhân viên xác nhận;
        │  Nếu đến trực tiếp → đến quầy gặp Lễ tân)
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 2: CHUYỂN SANG NHÂN VIÊN LỄ TÂN (Tiếp nhận & Hàng đợi)        │
│ • Xác nhận lịch hẹn                  
│ • Đón khách, tra cứu / tạo mới hồ sơ bé, kiểm tra bác sĩ có đang nghỉ   │
│ • Check-in: nhập sinh hiệu, gắn ưu tiên Triage, cấp STT vào Hàng đợi    │
│ • Điều phối: gọi số vào khám (hoặc xử lý vắng mặt / đổi phòng / đổi BS) │
└─────────────────────────────────────────────────────────────────────────┘
        │
        │ (Gọi số vào phòng khám)
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 3: CHUYỂN SANG BÁC SĨ NHI KHOA (Khám bệnh 3 bước)             │
│ • Bước 1: Xem sinh hiệu, cảnh báo dị ứng, lịch sử khám & sổ tiêm chủng  │
│ • Bước 2: Khám lâm sàng, ghi âm AI Scribe, chỉ định dịch vụ / CLS       │
│   ├── Rẽ nhánh A: Chuyển tiếp BS chuyên khoa khác (cùng lượt khám)      │
│   └── Rẽ nhánh B: Chuyển phòng CLS (PK202) thực hiện & trả kết quả      │
│ • Bước 3: Kê đơn Smart Dosing, kiểm tra dị ứng, hẹn tái khám & Chốt ca  │
│   └── Chờ gộp nếu khám nhóm nhiều bác sĩ chưa khám xong hết             │
└─────────────────────────────────────────────────────────────────────────┘
        │
        │ (Chốt xong tất cả bác sĩ → Tự động sinh 1 Hóa đơn + Đơn thuốc chờ)
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 4: THANH TOÁN VIỆN PHÍ (Thu ngân / Khách hàng + Admin duyệt)   │
│ • Khách chọn mua đủ thuốc / bỏ bớt / không mua tại phòng khám           │
│ • Thanh toán bằng Tiền mặt, Thẻ tại quầy hoặc quét mã VietQR            │
│ • Ngoại lệ: Thu ngân gửi Admin duyệt Hủy hóa đơn hoặc Hoàn tiền         │
└─────────────────────────────────────────────────────────────────────────┘
        │
        │ (Thanh toán thành công → Nếu có mua thuốc sẽ mở khóa sang Quầy Dược)
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 5: CHUYỂN SANG DƯỢC SĨ QUẦY THUỐC (Nếu có đơn thuốc)          │
│ • Nhận đơn đã mở khóa sau thanh toán                                    │
│ • Kiểm tra tồn kho lô còn hạn → Cấp phát & tự trừ tồn theo lô gần hạn   │
│ • Ngoại lệ: Thiếu thuốc (báo Admin/BS) hoặc Cấp nhầm/trả thuốc          │
└─────────────────────────────────────────────────────────────────────────┘
        │
        │ (Hoàn tất cấp phát thuốc / Hoàn tất thanh toán nếu không có thuốc)
        ▼
┌─────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 6: QUAY LẠI KHÁCH HÀNG SAU KHÁM (Hoàn tất chu trình)           │
│ • Nhận thông báo kết quả khám, đơn thuốc, hóa đơn, cấp phát thuốc       │
│ • Xem & in Sổ Y bạ điện tử, theo dõi Lịch tái khám                      │
│ • Gửi Đánh giá 1–5 sao theo ca khám hoặc gửi Khiếu nại (Admin xử lý)    │
└─────────────────────────────────────────────────────────────────────────┘
        │
        ▼
[KẾT THÚC CHU TRÌNH KHÁM BỆNH]
```

---

## 2. Sơ Đồ Chi Tiết Luồng Hoạt Động & Thao Tác Từng Giai Đoạn

### GIAI ĐOẠN 1: LUỒNG Ở PHÍA KHÁCH HÀNG / PHỤ HUYNH

```text
[1. KHÁCH HÀNG BẮT ĐẦU]
│
├── Trường hợp 1A: Khách vãng lai (Chưa đăng nhập) đặt lịch nhanh trên Trang chủ
│   ├── Thao tác: Nhập tên phụ huynh, SĐT, tên bé, cân nặng, ngày sinh, chọn BS (hoặc để trống), chọn ngày/giờ & lý do khám
│   ├── Xử lý tự động của hệ thống:
│   │   ├── Nếu chưa chọn bác sĩ ──> Tự gán bác sĩ đang sẵn sàng
│   │   ├── Nếu khung giờ chọn đã kín ──> Tự đẩy sang khung giờ trống gần nhất trong ngày
│   │   └── Nếu SĐT chưa có tài khoản / hồ sơ bé ──> Tự tạo tài khoản Phụ huynh & hồ sơ bé mới
│   └── Kết quả: Tạo phiếu hẹn trạng thái [CHỜ XÁC NHẬN] ──> Chuyển sang Giai đoạn 2 (Lễ tân)
│
├── Trường hợp 1B: Phụ huynh đã đăng nhập đặt lịch trên Cổng Phụ huynh
│   ├── Kênh 1: Tự đặt trên màn hình Đặt lịch (chọn bé, chọn 1 hoặc nhiều BS, chọn ngày, chọn khung giờ trống, ghi chú)
│   ├── Kênh 2: Nhờ Trợ lý KidBot AI đặt lịch từng bước (chọn bé → triệu chứng → BS → ngày → giờ → xác nhận)
│   ├── Nhánh kiểm tra & chặn:
│   │   ├── [Nếu tài khoản phụ huynh đang bị khóa] ──> Chặn đặt lịch, báo liên hệ quầy Lễ tân
│   │   ├── [Nếu bác sĩ đang tạm nghỉ / bị khóa] ──> Chặn chọn, yêu cầu chọn bác sĩ khác
│   │   └── [Nếu khung giờ nằm trong quá khứ hoặc đã đủ lượt tối đa] ──> Từ chối, yêu cầu chọn giờ khác
│   └── Kết quả: Tạo phiếu hẹn trạng thái [CHỜ XÁC NHẬN] (có thể gộp nhóm nếu đặt nhiều BS)
│
├── Trường hợp 1C: Khách hàng thao tác thay đổi TRƯỚC KHI đến khám
│   ├── [Đổi ngày / giờ khám] ──> Hệ thống kiểm tra slot trống mới ──> Cập nhật giờ mới
│   ├── [Sửa ghi chú gửi bác sĩ] ──> Cập nhật triệu chứng/lưu ý trước khi khám xong
│   └── [Hủy lịch hẹn kèm lý do] ──> Chuyển lịch sang [ĐÃ HỦY] ──> [KẾT THÚC SỚM]
│
└── Trường hợp 1D: Khách hàng đến trực tiếp phòng khám (Không đặt lịch trước)
    └── Đi thẳng tới quầy tiếp đón ──> Chuyển sang Giai đoạn 2 (Lễ tân)
```

---

### GIAI ĐOẠN 2: LUỒNG CHUYỂN SANG NHÂN VIÊN LỄ TÂN (Tiếp đón & Điều phối Hàng đợi)

```text
[2. NHÂN VIÊN LỄ TÂN TIẾP NHẬN]
│
├── Bước 2.1: Xử lý lịch hẹn đặt trước (Trước khi khách tới quầy)
│   ├── Nếu là lịch đặt Online / AI ──> Lễ tân kiểm tra & bấm [Xác nhận lịch]
│   │   └── [Nếu khách đặt nhiều BS chung 1 nhóm] ──> Xác nhận 1 phiếu sẽ xác nhận cả nhóm
│   ├── Nếu là lịch Khách vãng lai thiếu thông tin ──> Lễ tân bổ sung tên bé/ngày sinh/cân nặng & bấm [Xác nhận]
│   ├── Nếu khách gọi đặt tại quầy ──> Lễ tân tạo mới lịch hẹn ──> Trạng thái vào thẳng [ĐÃ XÁC NHẬN]
│   │   └── [Nếu giờ chọn bị trùng lịch] ──> Cảnh báo trùng giờ (hoặc chọn Ghi đè nếu có chỉ định)
│   └── Kết quả: Lịch hẹn ở trạng thái [ĐÃ XÁC NHẬN] (Nếu đúng ngày hôm nay thì mở sẵn bệnh án nháp)
│
├── Bước 2.2: Đón khách tại quầy & Tiếp nhận (Check-in)
│   ├── Thao tác 1 (Tra cứu): Nhập SĐT / Tên bé / Mã bé / Mã hẹn / Tên phụ huynh để tìm hồ sơ
│   │   ├── [Đã có hồ sơ & có lịch hẹn hôm nay] ──> Chọn đúng lịch hẹn của bé để Check-in
│   │   └── [Chưa tìm thấy hồ sơ] ──> Lễ tân đăng ký mới hồ sơ bé (hoặc hệ thống tự tạo khi check-in)
│   ├── Thao tác 2 (Nhập chỉ số & chọn BS): Nhập cân nặng, chiều cao, nhiệt độ, triệu chứng, chọn 1 hoặc nhiều BS
│   ├── Nhánh kiểm tra Bác sĩ:
│   │   ├── [Nếu BS được chọn đang Tạm nghỉ / Bị khóa] ──> Hệ thống CHẶN Check-in & yêu cầu đổi BS thay thế
│   │   └── [Nếu BS sẵn sàng] ──> Cho phép Check-in
│   ├── Thao tác 3 (Phân loại ưu tiên Triage):
│   │   ├── [Bé sốt cao / cấp cứu / ưu tiên] ──> Bật cờ Ưu tiên + nhập lý do ──> Đẩy lên đầu hàng chờ
│   │   └── [Khám thường] ──> Xếp theo thứ tự thời gian check-in
│   └── Kết quả Check-in:
│       ├── Lịch hẹn chuyển sang [ĐÃ ĐẾN PHÒNG KHÁM (Check-in)]
│       ├── Tạo bệnh án nháp [CHỜ KHÁM] (Nếu chọn nhiều BS → mở nhiều bệnh án gắn chung 1 Mã nhóm khám)
│       └── Phát Số thứ tự (STT) vào Hàng đợi & tự ước lượng giờ chờ dự kiến
│
└── Bước 2.3: Điều phối trên Hàng đợi & Gọi số vào khám
    ├── [Khách không có mặt / Vắng mặt / Xin về] ──> Bấm Hủy lượt:
    │   └── Hàng đợi sang [ĐÃ HỦY] + Hủy bệnh án nháp + Hủy lịch hẹn trong ngày ──> [KẾT THÚC SỚM]
    ├── [Bác sĩ đang khám báo nghỉ đột xuất] ──> Dùng chức năng Điều phối thay thế:
    │   └── Chuyển hàng loạt lịch hẹn, STT hàng đợi & bệnh án mở sang BS thay thế + gửi thông báo phụ huynh
    ├── [Cần đổi buồng hoặc đổi/thêm BS trực tiếp trên STT] ──> Chọn Đổi phòng / Đổi bác sĩ
    └── [Gọi số vào phòng] ──> Bấm Xác nhận có mặt → Bấm Gọi số / Gọi lại / Bắt đầu khám:
        └── Hàng đợi & Lịch hẹn chuyển sang [ĐANG KHÁM] ──> Chuyển sang Giai đoạn 3 (Bác sĩ)
```

---

### GIAI ĐOẠN 3: LUỒNG CHUYỂN SANG BÁC SĨ NHI KHOA (+ PHÒNG CẬN LÂM SÀNG)

```text
[3. BÁC SĨ NHI KHOA TIẾP NHẬN CA KHÁM]
│
├── Bước 3.0: Chọn ca trên Danh sách Ca khám hôm nay
│   ├── Thao tác: Lọc theo tab (Đang chờ / Đã xong / Tất cả), lọc theo bác sĩ; các ca Ưu tiên nằm trên cùng
│   └── Khi mở ca bệnh nhi: Trạng thái làm việc của BS tự chuyển sang [ĐANG KHÁM (Bận)]
│
├── Bước 3.1: Bước 1 — Kiểm tra Hồ sơ, Sinh hiệu & Sổ tiêm chủng
│   ├── Xem cân nặng, chiều cao, nhiệt độ, tiền sử bệnh nền & lịch sử các lần khám trước
│   ├── [Nếu bé có tiền sử dị ứng] ──> Hiện khung Cảnh báo đỏ dị ứng để lưu ý khi kê đơn
│   └── Thao tác: Cập nhật cân nặng, nhiệt độ & ghi chú bác sĩ vào hồ sơ khám
│
├── Bước 3.2: Bước 2 — Khám lâm sàng, Ghi âm hỗ trợ & Chỉ định Cận lâm sàng (CLS)
│   ├── Thao tác 1 (Ghi nhận lâm sàng):
│   │   ├── Nhập triệu chứng, chẩn đoán (có thể dùng Trợ lý ghi âm AI Scribe để gợi ý điền nhanh)
│   │   └── Chọn dịch vụ kỹ thuật / CLS (hỗ trợ tìm nhanh) + tự gắn vật tư tiêu hao đi kèm
│   ├── Nhánh rẽ 3.2A — Chuyển tiếp bác sĩ chuyên khoa khác (nếu phát hiện bệnh ngoài chuyên khoa):
│   │   ├── Thao tác: Bấm Chuyển tiếp bác sĩ, chọn BS chuyên khoa nhận & nhập lý do
│   │   └── Hệ thống: Gắn chung Mã nhóm khám & mở thêm bệnh án [CHỜ KHÁM] cho BS tiếp nhận
│   └── Nhánh rẽ 3.2B — Xử lý chỉ định Dịch vụ / CLS:
│       ├── [Trường hợp 1: Không chỉ định CLS hoặc làm Tại chỗ ngay phòng khám]
│       │   └── Các mục tại chỗ tự đánh dấu Đã xong ──> Đi thẳng sang Bước 3.3 (Kê đơn)
│       └── [Trường hợp 2: Có chỉ định CLS chuyển sang phòng chức năng (VD: PK202)]
│           ├── Chuyển trạng thái ca sang [CHỜ KẾT QUẢ CLS] & gửi thông báo cho phụ huynh
│           ├── Đẩy phiếu sang [Hàng đợi Phòng CLS]
│           ├── Trong lúc chờ:
│           │   ├── Bác sĩ có thể Hủy từng mục CLS hoặc Đặt lại phiếu nếu đổi ý
│           │   └── [Nếu BS cố bấm Kết thúc ca khi còn CLS chưa xong] ──> CHẶN LẠI & đẩy về Bước 2
│           └── Tại Phòng CLS (PK202):
│               └── BS/KTV CLS lọc theo phòng, thực hiện xét nghiệm/thủ thuật, nhập kết quả & Trả kết quả
│                   ──> Trạng thái chuyển [ĐÃ CÓ KẾT QUẢ CLS] & báo phụ huynh quay lại phòng BS
│                   ──> Bác sĩ xem kết quả và chuyển sang Bước 3.3 (Kê đơn)
│
└── Bước 3.3: Bước 3 — Kê đơn Smart Dosing & Kết thúc ca khám
    ├── Thao tác 1 (Kê đơn):
    │   ├── Tìm thuốc theo tên/hoạt chất/nhóm (hoặc nạp nhanh Đơn thuốc mẫu)
    │   ├── Hệ thống tự gợi ý liều dùng theo cân nặng của bé (Smart Dosing)
    │   └── [Nếu thuốc kê trùng nhóm dị ứng của bé] ──> Bật Cảnh báo tương tác/dị ứng thuốc (CDSS)
    ├── Thao tác 2 (Hẹn tái khám — Tùy chọn):
    │   ├── [Nếu có hẹn ngày tái khám] ──> Chọn ngày + buổi (Sáng/Chiều) → Tự tìm slot trống tạo Lịch tái khám
    │   └── [Nếu chọn Không hẹn tái khám] ──> Bỏ qua bước tạo lịch hẹn mới
    └── Thao tác 3 (Bấm Kết thúc ca khám):
        ├── Kiểm tra lần cuối: Nếu còn CLS đang chờ → CHẶN; Nếu đủ hết → Lưu & Khóa Bệnh án điện tử
        ├── Giải phóng trạng thái BS về [SẴN SÀNG]
        └── Nhánh Gộp hóa đơn (nếu khám nhiều bác sĩ):
            ├── [Nếu ca thuộc nhóm nhiều BS & CÒN BS khác chưa khám xong]
            │   └── Chỉ lưu phần chi phí của BS này + gửi thông báo tiến độ (CHƯA tạo hóa đơn)
            └── [Nếu khám 1 BS HOẶC TẤT CẢ BS trong nhóm đã khám xong]
                ├── Gộp toàn bộ Phí khám + Dịch vụ CLS/Vật tư + Tiền thuốc → Sinh 1 Hóa đơn [CHỜ THANH TOÁN]
                ├── [Nếu đơn có kê thuốc] ──> Sinh phiếu Quầy Dược trạng thái [CHỜ THU NGÂN THANH TOÁN]
                ├── [Nếu đơn không có thuốc] ──> Không tạo phiếu Quầy Dược
                └── Gửi thông báo Kết quả khám, Đơn thuốc & Hóa đơn mới cho Phụ huynh
                    ──> Chuyển sang Giai đoạn 4 (Thanh toán)
```

---

### GIAI ĐOẠN 4: LUỒNG THANH TOÁN VIỆN PHÍ (Thu ngân / Khách hàng & Admin duyệt ngoại lệ)

```text
[4. THANH TOÁN VIỆN PHÍ]
│
├── Bước 4.1: Chuẩn bị & Điều chỉnh trước khi thu tiền (Hóa đơn đang CHỜ THANH TOÁN)
│   ├── Xem chi tiết hóa đơn bóc tách 3 nguồn: (1) Tiền khám BS + (2) CLS & Vật tư + (3) Tiền thuốc
│   └── [Rẽ nhánh lựa chọn mua thuốc]:
│       ├── Khách mua đủ đơn ──> Giữ nguyên tổng tiền thuốc
│       ├── Khách bỏ bớt một số thuốc ──> Thu ngân bỏ tích thuốc không mua → Giảm tiền thuốc & đồng bộ đơn Dược
│       └── Khách không mua thuốc tại phòng khám ──> Tiền thuốc về 0đ & chuyển đơn Dược sang [HỦY / KHÔNG MUA]
│
├── Bước 4.2: Rẽ nhánh Ngoại lệ Hủy hóa đơn (trước khi thu tiền)
│   └── [Nếu lập sai / khách hủy trước khi trả tiền] ──> Thu ngân gửi yêu cầu Hủy HĐ kèm lý do
│       ──> Trạng thái: [CHỜ ADMIN DUYỆT HỦY]
│       ├── [Admin Từ chối hủy] ──> Hóa đơn quay lại [CHỜ THANH TOÁN]
│       └── [Admin Duyệt hủy] ──> Hóa đơn sang [ĐÃ HỦY HÓA ĐƠN] ──> [KẾT THÚC]
│
├── Bước 4.3: Thực hiện Thanh toán (Chọn 1 trong 2 kênh)
│   ├── Kênh A (Tại Quầy Thu ngân): Thu ngân thu Tiền mặt / Thẻ / quét VietQR tại quầy & bấm Xác nhận
│   └── Kênh B (Tự thanh toán Online): Phụ huynh mở Cổng Viện phí, quét mã QR động VietQR & xác nhận thanh toán
│   └── Kết quả ngay lập tức:
│       ├── Hóa đơn chuyển sang [ĐÃ THANH TOÁN]
│       ├── Thu ngân có thể bấm [In phiếu thu tiền / Hóa đơn chi tiết] giao khách
│       ├── [Nếu KHÔNG có đơn thuốc] ──> Bỏ qua Giai đoạn 5 ──> Chuyển thẳng sang Giai đoạn 6 (Sau khám)
│       └── [Nếu CÓ đơn thuốc mua tại PK] ──> Đơn thuốc tự động mở khóa từ "Chờ thanh toán" sang [CHỜ CẤP PHÁT]
│                                           ──> Chuyển sang Giai đoạn 5 (Dược sĩ)
│
└── Bước 4.4: Rẽ nhánh Ngoại lệ SAU KHI ĐÃ THANH TOÁN
    ├── [Chỉnh giảm thuốc trên HĐ đã thu] ──> Thu ngân sửa danh sách thuốc & ghi lý do (lưu lịch sử sửa)
    └── [Yêu cầu Hoàn tiền] ──> Thu ngân nhập số tiền hoàn, hình thức (Tiền mặt/Chuyển khoản) & lý do
        ──> Trạng thái: [CHỜ ADMIN DUYỆT HOÀN]
        ├── [Admin Từ chối] ──> Giữ nguyên hóa đơn Đã thanh toán
        ├── [Admin Duyệt hoàn một phần] ──> Ghi nhận số tiền hoàn, HĐ giữ trạng thái [ĐÃ THANH TOÁN]
        └── [Admin Duyệt hoàn toàn bộ] ──> Hóa đơn chuyển sang [ĐÃ HOÀN TIỀN]
```

---

### GIAI ĐOẠN 5: LUỒNG CHUYỂN SANG DƯỢC SĨ QUẦY THUỐC (Nếu khách mua thuốc tại PK)

```text
[5. DƯỢC SĨ QUẦY THUỐC TIẾP NHẬN ĐƠN]
│
├── Bước 5.1: Theo dõi danh sách đơn
│   ├── Tab [Chờ thanh toán]: Nhìn thấy đơn BS vừa kê nhưng khách chưa đóng tiền (chưa được phát)
│   └── Tab [Chờ cấp phát]: Đơn đã được mở khóa sau khi hóa đơn chuyển [ĐÃ THANH TOÁN]
│
├── Bước 5.2: Kiểm tra tồn kho & Cấp phát theo nguyên tắc FEFO
│   ├── Dược sĩ đối chiếu đơn thuốc, kiểm tra thuốc & hướng dẫn liều dùng theo từng dòng
│   ├── Bấm [Cấp phát thuốc]:
│   │   ├── [Nếu thiếu hoặc hết tồn kho] ──> Hệ thống báo lỗi thiếu hàng, chặn xuất đơn
│   │   │   ├── Thao tác xử lý 1: Dược sĩ bấm [Nhập bổ sung nhanh] nếu có lô mới về quầy
│   │   │   └── Thao tác xử lý 2: Dược sĩ bấm [Báo thiếu thuốc] gửi cảnh báo tới Admin & Bác sĩ
│   │   └── [Nếu đủ tồn kho] ──> Tự động trừ số lượng từ lô có Hạn sử dụng gần nhất (FEFO)
│   └── Kết quả:
│       ├── Đơn thuốc chuyển sang [ĐÃ CẤP PHÁT] (ghi nhận người phát & thời gian phát)
│       └── Gửi thông báo cho Phụ huynh tới nhận thuốc ──> Chuyển sang Giai đoạn 6
│
└── Nhánh rẽ 5.3: Ngoại lệ Cấp nhầm / Trả thuốc sau khi đã cấp phát (Đề xuất P1 — code hiện tại chưa có màn hình lập phiếu trả thuốc riêng)
    └── Dự kiến: Lập phiếu xử lý gửi Admin kiểm duyệt để nhập trả kho hoặc xuất hủy theo quy định
```

---

### GIAI ĐOẠN 6: LUỒNG QUAY LẠI KHÁCH HÀNG SAU KHÁM (Hoàn tất chu trình)

```text
[6. KHÁCH HÀNG HOÀN TẤT QUÁ TRÌNH KHÁM]
│
├── 6.1. Nhận thông báo đồng bộ
│   └── Xem thông báo trên Cổng Phụ huynh: Kết quả khám, Đơn thuốc, Hóa đơn, Xác nhận cấp phát thuốc & Nhắc tái khám
│
├── 6.2. Tra cứu & In hồ sơ sau khám
│   ├── Vào mục [Sổ Y bạ điện tử]: Xem lại sinh hiệu, chẩn đoán, kết quả CLS, đơn thuốc & lời dặn bác sĩ (lọc theo từng bé)
│   ├── Bấm [In Sổ Y bạ] nếu cần lưu bản giấy
│   └── Vào mục [Lịch hẹn / Tái khám]: Theo dõi lịch tái khám do bác sĩ hẹn sẵn để quay lại ở chu kỳ sau
│
└── 6.3. Đánh giá chất lượng & Phản hồi (Tùy chọn)
    ├── [Đánh giá hài lòng] ──> Chọn ca đã khám, chấm 1–5 sao & viết nhận xét ──> Gửi Admin duyệt hiển thị & phản hồi
    └── [Gặp sự cố / Cần khiếu nại] ──> Gửi phiếu Khiếu nại (đính kèm mã hóa đơn) ──> Chuyển Admin xử lý & phản hồi
        │
        ▼
[KẾT THÚC CHU TRÌNH KHÁM BỆNH]
```

---

## 3. Tóm Tắt Nhanh Các Điểm Rẽ Nhánh Quan Trọng Trong Một Chu Trình

| Thời điểm rẽ nhánh | Ai xử lý | Điều kiện rẽ nhánh | Hướng đi tiếp theo |
| :--- | :--- | :--- | :--- |
| **Đặt lịch** | Khách / Lễ tân | Khách tự đặt online hay đến trực tiếp / đặt tại quầy? | Online/AI chờ xác nhận; Quầy vào thẳng Đã xác nhận; Đến trực tiếp vào thẳng Check-in. |
| **Trước giờ khám** | Khách hàng | Khách đổi giờ, hủy lịch hay giữ nguyên lịch? | Đổi giờ cập nhật slot mới; Hủy lịch kết thúc chu trình sớm. |
| **Lúc Check-in** | Lễ tân | Bác sĩ được chọn có đang tạm nghỉ/bị khóa không? | Nếu nghỉ/khóa → chặn & đổi bác sĩ thay thế; nếu có ưu tiên Triage → đẩy đầu hàng đợi. |
| **Trên Hàng đợi** | Lễ tân | Khách có mặt hay vắng mặt / cần đổi phòng / nhiều BS? | Vắng mặt → hủy lượt/EMR/lịch ngày; nhiều BS → gắn chung 1 Mã nhóm khám. |
| **Lúc khám (Bước 2)** | Bác sĩ | Có bệnh ngoài chuyên khoa hoặc có chỉ định CLS chuyển phòng? | Chuyển tiếp BS mở thêm EMR cùng nhóm; CLS chuyển phòng (PK202) khóa chốt ca chờ trả kết quả. |
| **Lúc chốt ca (Bước 3)** | Bác sĩ | Có hẹn tái khám? Nhóm nhiều BS đã khám xong hết chưa? Có kê thuốc? | Chưa xong hết nhóm → chưa tạo hóa đơn; xong hết → gộp 1 hóa đơn + đơn dược chờ thu tiền. |
| **Lúc thanh toán** | Thu ngân / Khách / Admin | Có bỏ thuốc? Đóng tiền thành công hay yêu cầu hủy/hoàn? | Bỏ hết thuốc → hủy đơn dược; Đóng tiền xong → mở khóa Quầy Dược; Hủy/Hoàn → chờ Admin duyệt. |
| **Lúc phát thuốc** | Dược sĩ | Thuốc trong kho đủ hay hết hàng? | Đủ → trừ tồn theo lô gần hạn nhất (FEFO); Thiếu → dừng cấp phát & gửi cảnh báo kho. |
