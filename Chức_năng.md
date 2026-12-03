# Sơ Đồ Vai Trò Và Đầy Đủ Chức Năng Hệ Thống KidCare

## 1. Sơ Đồ Tổng Quan Các Vai Trò

```mermaid
flowchart TD
    SYS["Hệ Thống Phòng Khám Nhi Khoa KidCare"]
    SYS --> R0["0. Khách Vãng Lai (Chưa đăng nhập)"]
    SYS --> R1["1. Phụ Huynh / Khách Hàng"]
    SYS --> R2["2. Nhân Viên Lễ Tân & Thu Ngân"]
    SYS --> R3["3. Dược Sĩ Quầy Thuốc"]
    SYS --> R4["4. Bác Sĩ Nhi Khoa"]
    SYS --> R5["5. Quản Trị Viên (Admin)"]
```

---

## 2. Sơ Đồ Đầy Đủ Chức Năng Theo Từng Vai Trò

### 🌐 Vai trò 0: Khách Vãng Lai (Chưa đăng nhập)

```mermaid
flowchart LR
    R0["Khách Vãng Lai"] --> G1["Thông tin công khai"]
    R0 --> G2["Tìm kiếm, Lọc & Hỗ trợ"]
    R0 --> G3["Tiện ích & Xác thực"]

    G1 --> F1["Xem Trang chủ phòng khám"]
    G1 --> F2["Xem Giới thiệu phòng khám"]
    G1 --> F3["Xem Dịch vụ & Bảng giá"]
    G1 --> F4["Xem Đội ngũ Bác sĩ & trạng thái rảnh/bận"]
    G1 --> F5["Xem Liên hệ & Gửi biểu mẫu tư vấn"]

    G2 --> F6["Lọc danh sách dịch vụ theo nhóm chuyên môn"]
    G2 --> F7["Tự làm sạch biểu mẫu sau khi gửi liên hệ/đặt lịch"]
    G2 --> F8["Hỏi nhanh gợi ý triệu chứng với KidBot AI"]

    G3 --> F9["Đặt lịch khám nhanh & tự tìm khung giờ trống gần nhất"]
    G3 --> F10["Tính liều thuốc hạ sốt theo cân nặng"]
    G3 --> F11["Chuyển tab Đăng nhập/Đăng ký, chọn nhanh tài khoản, đăng xuất"]
```

---

### 👨‍👩‍👧 Vai trò 1: Phụ Huynh / Khách Hàng

```mermaid
flowchart LR
    R1["Phụ Huynh / Khách Hàng"] --> G1["Tài khoản & Hồ sơ Bé"]
    R1 --> G2["Tìm kiếm, Lọc"] (cần kiểm tra kĩ lại)
    R1 --> G3["Đặt lịch"]
    R1 --> G4["Thông báo & Phản hồi"]

    G1 --> F1["Xem tổng quan tài khoản "]
    G1 --> F2["Cập nhật thông tin cá nhân phụ huynh"]
    G1 --> F3["Thêm, sửa, xóa hồ sơ nhiều bệnh nhi"]
    G1 --> F4["Thêm mũi tiêm mới vào Sổ tiêm chủng"]
    G1 --> F5["Xem chi tiết Sổ Y bạ điện tử"]

    G2 --> F6["Tìm kiếm & lọc bác sĩ theo tên hoặc chuyên khoa"] (cần kiểm tra kĩ lại)
    G2 --> F7["Lọc lịch hẹn theo tab Sắp tới, Đã khám, Đã hủy"] 
    G2 --> F8["Tải khung giờ còn trống theo bác sĩ & ngày chọn"]
    G2 --> F9["In Sổ Y bạ điện tử"]

    G3 --> F10["Đặt lịch khám trực tuyến, đổi giờ, hủy lịch & sửa ghi chú"]
    G3 --> F11["Xem hóa đơn 3 nguồn & thanh toán qua mã VietQR"]

    G4 --> F12["Hỏi đáp KidBot AI, đặt lịch qua chat, lịch sử chat & xóa lịch sử chat"]
    G4 --> F13["Xem thông báo phân loại & đánh dấu đã đọc một hoặc tất cả"]
    G4 --> F14["Gửi đánh giá sao bác sĩ & gửi phiếu khiếu nại"]
```

---

### 🛎️ Vai trò 2: Nhân Viên Lễ Tân & Thu Ngân

```mermaid
flowchart LR
    R2["Lễ Tân & Thu Ngân"] --> G1["Tổng quan & Cảnh báo"]
    R2 --> G2["Tìm kiếm, Lọc & In ấn"]
    R2 --> G3["Tiếp nhận & Hàng đợi"]
    R2 --> G4["Phân ca & Lịch hẹn"]
    R2 --> G5["Thu ngân & Hóa đơn"]

    G1 --> F1["Xem tổng quan quầy, tách doanh thu tiền mặt & VietQR"]
    G1 --> F2["Xem cảnh báo thuốc/vật tư tồn thấp & BS bị khóa"]

    G2 --> F3["Tra cứu hồ sơ bệnh nhi theo SĐT hoặc tên bé"]
    G2 --> F4["Tìm kiếm hàng đợi theo STT, tên bé, SĐT, bác sĩ"]
    G2 --> F5["Lọc hàng đợi theo trạng thái chờ/đang khám/chờ thu/xong/hủy"]
    G2 --> F6["Tìm lịch hẹn theo mã hẹn, tên bé, SĐT & lọc theo bác sĩ"]
    G2 --> F7["Lọc hóa đơn theo trạng thái Tất cả, Chờ thu, Đã thu"]
    G2 --> F8["In phiếu thu tiền và hóa đơn viện phí chi tiết"]

    G3 --> F9["Đăng ký mới hồ sơ bệnh nhi tại quầy"]
    G3 --> F10["Check-in, nhập sinh hiệu, gắn ưu tiên & ước lượng giờ chờ"]
    G3 --> F11["Xác nhận có mặt, gọi số, bắt đầu, hoàn tất, hủy & chuyển buồng/BS"]

    G4 --> F12["Gán bác sĩ vào buồng & bật/tắt trạng thái bác sĩ"]
    G4 --> F13["Tạo, sửa, dời, hủy, check-in lịch hẹn & ghi đè trùng giờ"]
    G4 --> F14["Điều phối chuyển hàng loạt lịch hẹn & hàng đợi khi BS nghỉ"]

    G5 --> F15["Tạo hóa đơn, thêm dịch vụ & bật/tắt thuốc trong hóa đơn"]
    G5 --> F16["Chỉnh thuốc hóa đơn đã thu, thu tiền & gửi yêu cầu hủy/hoàn"]
```

---

### 💊 Vai trò 3: Dược Sĩ Quầy Thuốc

```mermaid
flowchart LR
    R3["Dược Sĩ Quầy Thuốc"] --> G1["Tổng quan & Cảnh báo"]
    R3 --> G2["Phân loại & Cấp phát"]
    R3 --> G3["Kho thuốc tại quầy"]

    G1 --> F1["Theo dõi số đơn chờ phát & cảnh báo thuốc sắp hết/hết kho"]

    G2 --> F2["Phân nhóm đơn chờ thanh toán, chờ phát & lịch sử đã phát"]
    G2 --> F3["Cấp phát thuốc & tự trừ tồn kho theo lô gần hạn nhất"]

    G3 --> F4["Theo dõi trạng thái đủ hàng/sắp hết & nhập bổ sung nhanh"]
    G3 --> F5["Gửi cảnh báo thiếu thuốc tới Quản trị & Bác sĩ"]
```

---

### 🩺 Vai trò 4: Bác Sĩ Nhi Khoa

```mermaid
flowchart LR
    R4["Bác Sĩ Nhi Khoa"] --> G1["Ca khám & Lọc danh sách"]
    R4 --> G2["Tra cứu thông tin bênh nhân"]
    R4 --> G3["Khám, Ghi âm & CLS"]
    R4 --> G4["Kê đơn & Hoàn tất"]

    G1 --> F1["Lọc ca khám theo tab Đang chờ, Đã xong, Tất cả & theo bác sĩ, dịch vụ"]
    G1 --> F2["Tự sắp xếp ca ưu tiên, giải phóng buồng & reset dữ liệu mẫu"]

    G2 --> F3["Xem sinh hiệu, mở chi tiết hồ sơ bé & lịch sử khám"]
    G2 --> F4["Cập nhật cân nặng, nhiệt độ & ghi chú bác sĩ"]
    G2 --> F5["Cảnh báo tiền sử dị ứng & tương tác thuốc tự động"]
    G2 --> F6["Tìm kiếm nhanh dịch vụ CLS theo tên không dấu"]
    G2 --> F7["Tìm kiếm nhanh thuốc theo tên, hoạt chất hoặc nhóm"]

    G3 --> F8["Ghi chẩn đoán, chỉ định dịch vụ, tự tính tổng & gắn vật tư"]
    G3 --> F9["Ghi âm giọng nói gợi ý khám/đơn & xóa nháp ghi âm"] 
    G3 --> F10["Lọc hàng đợi phòng CLS theo buồng, hủy mục & trả kết quả"]

    G4 --> F11["Gợi ý liều theo cân nặng, nạp đơn mẫu & xóa dòng thuốc"]
    G4 --> F12["Chặn chốt nếu thiếu CLS; lưu bệnh án, tái khám, hóa đơn & đơn thuốc"]
```

---

### 🛡️ Vai trò 5: Quản Trị Viên (Admin)

```mermaid
flowchart LR
    R5["Quản Trị Viên (Admin)"] --> G1["Báo cáo, Lọc & Xuất tệp"]
    R5 --> G2["Tìm kiếm, Lọc & Kiểm duyệt"]
    R5 --> G3["Nhân sự, Phân quyền & Ca trực"]
    R5 --> G4["Kho Dược, Dịch vụ & Cấu hình"]

    G1 --> F1["Lọc báo cáo theo ngày/tuần/tháng/tất cả hoặc từ ngày–đến ngày"]
    G1 --> F2["Xem doanh thu 3 nguồn, top dịch vụ/thuốc & hiệu suất bác sĩ"]
    G1 --> F3["Xem cảnh báo tồn kho cận hạn & việc cần Admin xử lý"]
    G1 --> F4["Xuất báo cáo tổng hợp ra tệp bảng tính CSV"]

    G2 --> F5["Lọc danh sách nhân sự theo vai trò Bác sĩ hoặc Quầy/Dược"]
    G2 --> F6["Tìm kiếm phụ huynh & bệnh nhi theo tên hoặc SĐT"]
    G2 --> F7["Chuyển tab lịch hẹn/khám hôm nay/tái khám & duyệt hủy/xác nhận"]
    G2 --> F8["Chuyển 4 tab: Đánh giá sao, Khiếu nại, Duyệt hủy HĐ, Hoàn tiền"]

    G3 --> F9["Thêm, sửa, khóa/mở tài khoản & cảnh báo ca/lịch bị ảnh hưởng"]
    G3 --> F10["Phân quyền động 4 nhóm, chặn xung đột quyền & xem nhật ký"]
    G3 --> F11["Xếp ma trận ca trực tuần, đóng vai kiểm tra quyền & reset mẫu"]

    G4 --> F12["Quản lý thuốc, nhập/sửa/xóa lô, xuất hủy & cảnh báo tự động"]
    G4 --> F13["Quản lý dịch vụ, vật tư tiêu hao, đơn thuốc mẫu & khách hàng"]
    G4 --> F14["Bật/tắt phân quyền nghiêm ngặt, cấu hình VietQR/SMS & reset cài đặt"]
```

---

## 3. Sơ Đồ Cây Đầy Đủ Chức Năng Chính & Phụ (Văn Bản Thuần)

```text
Hệ Thống KidCare
├── 0. Khách Vãng Lai (Chưa đăng nhập)
│   ├── Thông tin công khai
│   │   ├── Xem Trang chủ, Giới thiệu, Dịch vụ & Bảng giá, Đội ngũ Bác sĩ, Liên hệ
│   │   └── Xem trạng thái sẵn sàng / đang khám của từng bác sĩ
│   ├── Tìm kiếm, Lọc & Hỗ trợ
│   │   ├── Lọc bảng giá dịch vụ theo nhóm chuyên môn
│   │   ├── Gửi yêu cầu liên hệ CSKH & tự làm sạch biểu mẫu sau khi gửi
│   │   └── Chọn câu hỏi gợi ý nhanh trong trợ lý ảo KidBot AI
│   └── Tiện ích & Xác thực
│       ├── Đặt lịch khám nhanh & tự tìm khung giờ trống gần nhất khi trùng giờ
│       ├── Tính liều thuốc hạ sốt tham khảo theo cân nặng (Paracetamol, Ibuprofen)
│       └── Chuyển tab Đăng nhập/Đăng ký, chọn nhanh tài khoản theo vai trò, đăng xuất
│
├── 1. Phụ Huynh / Khách Hàng
│   ├── Tài khoản & Hồ sơ Bệnh nhi
│   │   ├── Xem tổng quan tài khoản, số liệu lịch hẹn, hóa đơn & tổng chi tiêu
│   │   ├── Cập nhật thông tin cá nhân phụ huynh
│   │   ├── Thêm, sửa, xóa hồ sơ nhiều bệnh nhi & cập nhật Sổ tiêm chủng
│   │   └── Xem chi tiết Sổ Y bạ điện tử theo từng đợt khám
│   ├── Tìm kiếm, Lọc & In ấn
│   │   ├── Tìm kiếm và lọc bác sĩ theo tên hoặc chuyên khoa
│   │   ├── Lọc lịch hẹn theo tab Sắp tới, Đã khám, Đã hủy
│   │   ├── Tải danh sách khung giờ còn trống theo bác sĩ và ngày khám
│   │   └── In Sổ Y bạ điện tử
│   ├── Đặt lịch & Viện phí
│   │   ├── Đặt lịch trực tuyến, đổi ngày/giờ, hủy lịch kèm lý do & sửa ghi chú gửi BS
│   │   └── Xem hóa đơn tách 3 nguồn & thanh toán qua mã QR động VietQR
│   └── AI, Thông báo & Phản hồi
│       ├── Chat KidBot AI, đặt lịch từng bước qua chat & xóa lịch sử hội thoại
│       ├── Xem thông báo phân nhóm theo loại & đánh dấu đã đọc từng mục hoặc tất cả
│       └── Gửi đánh giá sao/nhận xét bác sĩ & gửi phiếu phản ánh/khiếu nại
│
├── 2. Nhân Viên Lễ Tân & Thu Ngân
│   ├── Tổng quan & Cảnh báo
│   │   ├── Dashboard quầy: đếm ca khám, hóa đơn, đơn thuốc & tách doanh thu Tiền mặt/VietQR
│   │   └── Cảnh báo thuốc/vật tư tồn thấp & cảnh báo lịch hẹn bị ảnh hưởng do BS nghỉ
│   ├── Tìm kiếm, Lọc & In ấn
│   │   ├── Tra cứu hồ sơ bệnh nhi theo SĐT hoặc tên bé (tự đối chiếu lịch hẹn & lịch sử)
│   │   ├── Tìm kiếm hàng đợi theo STT, tên bé, SĐT, bác sĩ
│   │   ├── Lọc hàng đợi theo trạng thái (Chờ khám, Đang khám, Chờ thanh toán, Đã xong, Đã hủy)
│   │   ├── Tìm kiếm lịch hẹn theo mã hẹn, tên bé, SĐT & lọc theo bác sĩ/buồng
│   │   ├── Lọc hóa đơn theo tab Tất cả, Chờ thu, Đã thu
│   │   └── In phiếu thu tiền và hóa đơn viện phí chi tiết
│   ├── Tiếp nhận, Hàng đợi & Phân ca
│   │   ├── Đăng ký hồ sơ mới, Check-in, nhập sinh hiệu, gắn ưu tiên & ước lượng giờ chờ
│   │   ├── Xác nhận có mặt, gọi số tiếp theo, bắt đầu, hoàn tất, hủy & chuyển buồng/bác sĩ
│   │   ├── Gán bác sĩ vào buồng khám & bật/tắt trạng thái bác sĩ
│   │   └── Tạo, sửa, dời, hủy, check-in lịch hẹn (kèm ghi đè trùng giờ) & chuyển ca khi BS nghỉ
│   └── Thu ngân & Hóa đơn
│       ├── Tạo hóa đơn, thêm dịch vụ, bật/tắt danh sách thuốc & sửa thuốc trên hóa đơn đã thu
│       └── Thu tiền mặt/VietQR & gửi yêu cầu hủy hóa đơn hoặc hoàn tiền lên Admin
│
├── 3. Dược Sĩ Quầy Thuốc
│   ├── Theo dõi số lượng đơn chờ phát & cảnh báo thuốc sắp hết/hết kho
│   ├── Phân nhóm danh sách đơn: Chờ thanh toán, Chờ cấp phát & Lịch sử đã cấp phát
│   ├── Cấp phát thuốc & tự động trừ tồn kho theo lô gần hạn sử dụng nhất
│   └── Theo dõi trạng thái đủ hàng/sắp hết, nhập bổ sung nhanh & gửi cảnh báo thiếu thuốc
│
├── 4. Bác Sĩ Nhi Khoa
│   ├── Ca khám & Lọc danh sách
│   │   ├── Lọc ca khám theo tab (Đang chờ, Đã khám xong, Tất cả) và lọc theo bác sĩ
│   │   ├── Tự động sắp xếp ca theo mức ưu tiên & STT, hiển thị thẻ cảnh báo dị ứng
│   │   └── Giải phóng buồng khám về sẵn sàng & khôi phục dữ liệu mẫu ca khám
│   ├── Tìm kiếm, Cảnh báo & Hồ sơ Bệnh nhi
│   │   ├── Xem sinh hiệu, mở cửa sổ chi tiết hồ sơ bé & lịch sử các lần khám trước
│   │   ├── Cập nhật cân nặng, nhiệt độ, nhận định lâm sàng & cảnh báo dị ứng tự động
│   │   ├── Tìm kiếm nhanh dịch vụ kỹ thuật/CLS theo tên (hỗ trợ tìm gần đúng không dấu)
│   │   └── Tìm kiếm nhanh thuốc theo tên, hoạt chất hoặc nhóm thuốc
│   ├── Khám Lâm Sàng, Ghi âm & Cận Lâm Sàng
│   │   ├── Ghi chẩn đoán, chỉ định dịch vụ/CLS, tự tính tổng tiền & gắn nhãn vật tư bắt buộc/gợi ý
│   │   ├── Ghi âm giọng nói gợi ý triệu chứng, chẩn đoán, dịch vụ, thuốc & xóa nháp ghi âm
│   │   ├── Chuyển phiếu CLS, hủy từng mục, đặt lại phiếu, nhập hoặc mô phỏng kết quả
│   │   └── Lọc hàng đợi phòng CLS theo từng phòng & trả kết quả về buồng khám chính
│   └── Kê đơn & Hoàn tất Khám
│       ├── Gợi ý liều dùng theo cân nặng, nạp nhanh đơn thuốc mẫu & xóa từng dòng thuốc
│       ├── Cảnh báo tương tác/dị ứng thuốc khi kê đơn & chặn chốt ca nếu còn CLS đang chờ
│       └── Lưu bệnh án điện tử, tự tạo lịch tái khám, tạo/đồng bộ hóa đơn & phiếu cấp phát thuốc
│
└── 5. Quản Trị Viên (Admin)
    ├── Báo cáo, Lọc & Xuất tệp
    │   ├── Lọc báo cáo doanh thu & lượt khám theo Hôm nay, Tuần, Tháng, Toàn bộ hoặc Từ ngày–Đến ngày
    │   ├── Xem doanh thu 3 nguồn, top dịch vụ/thuốc bán chạy, hiệu suất bác sĩ & danh sách tái khám
    │   ├── Xem cảnh báo thuốc cận hạn/tồn thấp & danh sách việc cần Admin xử lý
    │   └── Xuất báo cáo tổng hợp ra tệp bảng tính CSV
    ├── Tìm kiếm, Lọc & Kiểm duyệt
    │   ├── Lọc nhân sự theo vai trò (Tất cả, Bác sĩ, Nhân viên quầy/dược) & chuyển 3 tab quản trị
    │   ├── Tìm kiếm phụ huynh và bệnh nhi theo họ tên, SĐT hoặc tên bé
    │   ├── Lọc lịch khám theo 3 tab (Lịch hẹn, Lịch khám hôm nay, Danh sách tái khám)
    │   └── Chuyển 4 tab kiểm duyệt: Đánh giá sao, Khiếu nại, Duyệt hủy hóa đơn, Duyệt hoàn tiền
    ├── Nhân sự, Phân quyền & Ca trực
    │   ├── Thêm, sửa, khóa/mở tài khoản (kèm cảnh báo lịch hẹn/hàng đợi bị ảnh hưởng)
    │   ├── Phân quyền chi tiết 4 nhóm, chặn cấp chéo Thu ngân–Duyệt hủy & xem nhật ký quyền
    │   └── Xếp ma trận ca trực tuần, đóng vai nhân sự khác kiểm tra quyền & reset dữ liệu mẫu
    └── Kho Dược, Dịch vụ, Khách hàng & Cấu hình
        ├── Quản lý thuốc, nhập/sửa/xóa lô, xuất hủy lô cận hạn & cảnh báo kho tự động
        ├── Quản lý dịch vụ, vật tư tiêu hao, đơn thuốc mẫu & tài khoản phụ huynh/bệnh nhi
        └── Bật/tắt kiểm tra phân quyền nghiêm ngặt, cấu hình phòng khám/slot/VietQR/SMS & reset mặc định
```
