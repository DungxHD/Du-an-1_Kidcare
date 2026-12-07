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
    G1 --> F4["Xem Đội ngũ Bác sĩ"]
    G1 --> F5["Xem Liên hệ"]

    G2 --> F6["Lọc danh sách dịch vụ theo nhóm chuyên môn"]
    G2 --> F7["Tự làm sạch biểu mẫu sau khi gửi liên hệ/đặt lịch"]
    G2 --> F8["Chat KidBot AI"]

    G3 --> F9["Đặt lịch khám"]
    G3 --> F11["Đăng nhập/Đăng ký, đăng xuất"]
```

---

### 👨‍👩‍👧 Vai trò 1: Phụ Huynh / Khách Hàng

```mermaid
flowchart LR
    R1["Phụ Huynh / Khách Hàng"] --> G1["Tài khoản & Hồ sơ Bé"]
    R1 --> G2["Tìm kiếm, Lọc"] (cần kiểm tra kĩ lại)
    R1 --> G3["Đặt lịch"]
    R1 --> G4["Thông báo & Phản hồi"]

    G1 --> F1["Xem tổng quan tài khoản"]
    G1 --> F2["Cập nhật thông tin cá nhân phụ huynh"]
    G1 --> F3["Thêm, sửa, xóa hồ sơ nhiều bệnh nhi"]
    G1 --> F4["Thêm mũi tiêm mới vào Sổ tiêm chủng"]
    G1 --> F5["Xem chi tiết lịch sử khám"]

    G2 --> F6["Tìm kiếm & lọc bác sĩ theo tên hoặc chuyên khoa"] (cần kiểm tra kĩ lại)
    G2 --> F7["Lọc lịch hẹn theo tab Sắp tới, Đã khám, Đã hủy"] 

    G3 --> F10["Đặt lịch khám trực tuyến, đổi giờ, hủy lịch & sửa ghi chú"]
    G3 --> F11["Xem hóa đơn 3 nguồn & thanh toán qua mã VietQR"]

    G4 --> F12["Hỏi đáp KidBot AI, đặt lịch qua chat, lịch sử chat & xóa lịch sử chat"]
    G4 --> F13["Xem thông báo phân loại & đánh dấu đã đọc một hoặc tất cả"]
    G4 --> F14["Gửi đánh giá sao bác sĩ & gửi phiếu khiếu nại"]
```

---

### 🛎️ Vai trò 2: Nhân Viên


flowchart LR
    R2["Lễ Tân & Thu Ngân"] --> G1["Tổng quan & Tra cứu"]
    R2 --> G2["Tiếp nhận & Hàng đợi"]
    R2 --> G3["Phân ca & Lịch hẹn"]
    R2 --> G4["Thu ngân & Hóa đơn"]

    G1 --> F1["Xem tổng quan doanh thu tiền mặt, VietQR & tình hình phòng khám"]
    G1 --> F2["Theo dõi cảnh báo thuốc tồn thấp, hết hạn & bác sĩ bị khóa"]
    G1 --> F3["Tra cứu hồ sơ bệnh nhi, lịch sử khám & thông tin người giám hộ"]
    G1 --> F4["Tìm kiếm, lọc hàng đợi, lịch hẹn & hóa đơn theo thông tin liên quan"]

    G2 --> F5["Đăng ký mới & cập nhật hồ sơ bệnh nhi tại quầy"]
    G2 --> F6["Kiểm tra bệnh nhi trùng hồ sơ trước khi đăng ký"]
    G2 --> F7["Check-in, nhập sinh hiệu & phân loại mức độ ưu tiên"]
    G2 --> F8["Tự động cấp số thứ tự & ước lượng thời gian chờ"]
    G2 --> F9["Xác nhận có mặt, gọi số, gọi lại & bắt đầu khám"]
    G2 --> F10["Hoàn tất, hủy, chuyển phòng/bác sĩ & xử lý bệnh nhân vắng mặt"]

    G3 --> F11["Gán bác sĩ vào phòng & cập nhật trạng thái làm việc"]
    G3 --> F12["Quản lý ca làm việc, lịch trực & ngày nghỉ của bác sĩ"]
    G3 --> F13["Tạo, sửa, dời, hủy & check-in lịch hẹn"]
    G3 --> F14["Kiểm tra trùng lịch & giới hạn số bệnh nhân mỗi khung giờ"]
    G3 --> F15["Điều phối lịch hẹn & hàng đợi khi bác sĩ nghỉ đột xuất"]

    G4 --> F16["Tạo hóa đơn, thêm dịch vụ & thuốc theo đơn bác sĩ"]
    G4 --> F17["Chỉnh sửa hóa đơn khi phát hiện sai sót, kể cả hóa đơn đã thu"]
    G4 --> F18["Thu tiền mặt, VietQR & xác nhận thanh toán"]
    G4 --> F19["Đối soát giao dịch, quản lý công nợ & thanh toán một phần"]
    G4 --> F20["Hủy hóa đơn, điều chỉnh chênh lệch & hoàn tiền"]
    G4 --> F21["In phiếu thu, hóa đơn & xem lịch sử thanh toán"]
    G4 --> F22["Thống kê doanh thu theo ngày, tháng, ca trực & phương thức thanh toán"]

    R3["Dược Sĩ & Nhân Viên Kho Thuốc"] --> G5["Phân loại & Cấp phát thuốc"]
    R3 --> G6["Quản lý kho thuốc"]

    G5 --> F23["Tiếp nhận, tra cứu & kiểm tra đơn thuốc bác sĩ kê"]
    G5 --> F24["Kiểm tra số lượng thuốc tồn kho trước khi cấp phát"]
    G5 --> F25["Cấp phát thuốc & tự động trừ tồn theo lô gần hạn nhất"]
    G5 --> F26["Xác nhận cấp phát, cấp phát từng phần & cập nhật trạng thái đơn"]
    G5 --> F27["Xử lý cấp nhầm, hủy cấp phát & trả thuốc"]

    G6 --> F28["Quản lý danh mục thuốc, thông tin & đơn vị tính"]
    G6 --> F29["Quản lý lô thuốc, nhập xuất, kiểm kê & điều chỉnh tồn kho"]
    G6 --> F30["Theo dõi hạn sử dụng, cảnh báo thuốc thiếu, hết hàng & báo cáo tồn kho"]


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

#### 5.1. Tổng Quan Các Khu Vực Chức Năng Của Admin

```mermaid
flowchart TD
    R5["Quản Trị Viên (Admin)"] --> M1["1. Tổng quan & Báo cáo Doanh thu"]
    R5 --> M2["2. Quản lý Lịch khám"]
    R5 --> M3["3. Quản lý Nhân sự, Phân quyền & Ca trực"]
    R5 --> M4["4. Quản lý Khách hàng & Bệnh nhi"]
    R5 --> M5["5. Quản lý Kho Dược & Lô thuốc"]
    R5 --> M6["6. Quản lý Dịch vụ & Đơn thuốc mẫu"]
    R5 --> M7["7. Quản lý Vật tư y tế tiêu hao"]
    R5 --> M8["8. Phản hồi, Khiếu nại & Duyệt Hủy/Hoàn"]
    R5 --> M9["9. Phân quyền Hệ thống & Cấu hình"]
```

#### 5.2. Chi Tiết Chức Năng Chính & Chức Năng Phụ Từng Khu Vực Admin

```mermaid
flowchart LR
    M1["1. Tổng quan & Báo cáo"] --> M1C["Chức năng chính"]
    M1 --> M1P["Chức năng phụ tại Tổng quan"]
    M1C --> M1C1["Xem doanh thu & số lượt khám theo Ngày, Tuần, Tháng, Năm"]
    M1C --> M1C2["Xem doanh thu thực thu 3 nguồn (Khám, CLS & VT, Thuốc) & tiền chờ thu"]
    M1C --> M1C3["Xem biểu đồ ngày, kênh đặt lịch & thu VietQR/Tiền mặt"]
    M1C --> M1C4["Xem hiệu suất bác sĩ, bệnh án gần đây, Top 5 dịch vụ & tái khám"]
    M1P --> M1P1["Lọc báo cáo theo kỳ (Hôm nay, 7 ngày, 30 ngày, Toàn bộ)"]
    M1P --> M1P2["Lọc báo cáo theo khoảng ngày tùy chọn (Từ ngày - Đến ngày)"]
    M1P --> M1P3["Xuất báo cáo tổng hợp ra tệp bảng tính CSV theo bộ lọc"]
    M1P --> M1P4["Thông báo báo thuốc/vật tư có số lượng ít tỏng kho"]

    M2["2. Quản lý Lịch khám"] --> M2C["Chức năng chính"]
    M2 --> M2P["Chức năng phụ tại Lịch khám"]
    M2C --> M2C1["Xem lịch hẹn, ca khám hôm nay & danh sách hẹn tái khám"]
    M2C --> M2C2["Xác nhận lịch hẹn hoặc hủy lịch hẹn"]
    M2P --> M2P1["Chuyển lọc 3 tab (Lịch hẹn, Lịch khám hôm nay, Tái khám) kèm bộ đếm"]
```

```mermaid
flowchart LR
    M3["3. Quản lý Nhân sự"] --> M3C["Chức năng chính"]
    M3 --> M3P["Chức năng phụ tại Nhân sự"]
    M3C --> M3C1["Thêm mới, cập nhật hồ sơ & khóa/mở khóa tài khoản nhân sự"]
    M3C --> M3C2["Phân quyền chi tiết 4 nhóm cho từng nhân sự & xem nhật ký quyền"]
    M3P --> M3P1["Danh sách Nhân sự, Phân quyền Động"]

    M4["4. Khách hàng & Bệnh nhi"] --> M4C["Chức năng chính"]
    M4C --> M4C1["Thêm, sửa & khóa/mở khóa tài khoản phụ huynh"]
    M4C --> M4C2["Thêm mới & xóa hồ sơ bệnh nhi liên kết với phụ huynh"]
    M4P --> M4P1["Tìm kiếm trực tiếp theo Tên phụ huynh, Số điện thoại hoặc Tên bé"]
```

```mermaid
flowchart LR
    M5["5. Kho Dược & Lô thuốc"] --> M5C["Chức năng chính"]
    M5 --> M5P["Chức năng phụ tại Kho Dược"]
    M5C --> M5C1["Xem tổng danh mục, số lô cận hạn, cảnh báo & giá trị tồn kho"]
    M5C --> M5C2["Thêm thuốc mới, nhập thêm lô mới, sửa lô & xuất hủy lô thuốc"]
    M5C --> M5C3["Xem nhật ký xuất hủy kho dược"]
    M5P --> M5P1["Tìm kiếm trực tiếp (có/không dấu) theo Tên thuốc, Mã thuốc, Hoạt chất, Nhóm"]
    M5P --> M5P2["Chọn số mục hiển thị (10/15/25/50/100) & phân trang Trước/Sau"]
    M5P --> M5P3["Chọn nút biến thể lô để xem nhanh HSD & tồn kho từng lô"]
    M5P --> M5P4["Cảnh báo kho dược tự động các lô cận hạn, hết hạn & thiếu định mức"]
```

```mermaid
flowchart LR
    M6["6. Dịch vụ & Đơn mẫu"] --> M6C["Chức năng chính"]
    M6 --> M6P["Chức năng phụ tại Dịch vụ"]
    M6C --> M6C1["Thêm, sửa giá, bật/tắt áp dụng & xóa dịch vụ kỹ thuật"]
    M6C --> M6C2["Thêm mới & xóa phác đồ đơn thuốc mẫu chuẩn"]
    M6P --> M6P1["Chuyển 2 tab (Bảng giá Dịch vụ, Đơn thuốc mẫu) kèm bộ đếm số lượng"]
    M6P --> M6P2["Liên kết chuyển nhanh sang mục Vật tư y tế tiêu hao"]

    M7["7. Vật tư y tế tiêu hao"] --> M7C["Chức năng chính"]
    M7C --> M7C1["Xem danh sách, thêm, sửa, bật/tắt sử dụng & xóa vật tư tiêu hao"]

    M8["8. Phản hồi & Duyệt hủy"] --> M8C["Chức năng chính"]
    M8 --> M8P["Chức năng phụ tại Phản hồi"]
    M8C --> M8C1["Kiểm duyệt ẩn/hiện & trả lời đánh giá sao của phụ huynh"]
    M8C --> M8C2["Cập nhật trạng thái & ghi chú giải quyết phiếu khiếu nại"]
    M8C --> M8C3["Duyệt hoặc từ chối yêu cầu hủy hóa đơn & hoàn tiền"]
    M8P --> M8P1["Chuyển 4 tab (Đánh giá sao, Khiếu nại, Duyệt hủy HĐ, Duyệt hoàn tiền)"]

    M9["9. Phân quyền & Cấu hình"] --> M9C["Chức năng chính"]
    M9 --> M9P["Chức năng phụ tại Cấu hình"]
    M9C --> M9C1["Bật/tắt kiểm tra phân quyền nghiêm ngặt, xem vai trò gốc & nhật ký"]
    M9C --> M9C2["Cấu hình phòng khám, phí khám, slot, ngưỡng cảnh báo kho, VietQR & SMS/Zalo"]
    M9P --> M9P1["Chuyển 3 tab cấu hình (Phòng khám & Slot, VietQR, SMS / Zalo ZNS)"]
    M9P --> M9P2["Khôi phục cấu hình về mặc định có hộp thoại xác nhận"]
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
    ├── 1. Tổng quan & Báo cáo Doanh thu
    │   ├── Chức năng chính: Xem doanh thu & lượt khám (Ngày/Tuần/Tháng/Năm), doanh thu 3 nguồn, biểu đồ, kênh đặt lịch, VietQR/Tiền mặt, hiệu suất BS, bệnh án gần đây, Top 5 dịch vụ, hóa đơn mới thu, lịch khám & tái khám
    │   └── Chức năng phụ: Lọc báo cáo theo kỳ có sẵn hoặc Từ ngày–Đến ngày; Xuất tệp bảng tính CSV theo bộ lọc; Thanh đếm việc chờ Admin duyệt; Cảnh báo thuốc cận hạn/vật tư tồn thấp kèm liên kết nhanh
    ├── 2. Quản lý Lịch khám
    │   ├── Chức năng chính: Xem danh sách lịch hẹn, ca khám hôm nay, danh sách hẹn tái khám; Xác nhận hoặc Hủy lịch hẹn
    │   └── Chức năng phụ: Chuyển lọc theo 3 tab (Lịch hẹn, Lịch khám hôm nay, Danh sách tái khám) có đếm số lượng (mục này chưa có ô tìm kiếm từ khóa)
    ├── 3. Quản lý Nhân sự, Phân quyền & Ca trực
    │   ├── Chức năng chính: Thêm, sửa, khóa/mở khóa tài khoản nhân sự; Phân quyền chi tiết 4 nhóm (tự chặn xung đột Thu ngân–Duyệt hủy) & xem nhật ký quyền; Xếp ma trận ca trực tuần Sáng/Chiều theo buồng
    │   └── Chức năng phụ: Chuyển 3 tab (Danh sách Nhân sự, Phân quyền Động, Ma trận Ca trực); Lọc nhân sự theo vai trò (Tất cả, Bác sĩ, Nhân viên quầy/dược); Cảnh báo số lịch hẹn & hàng đợi bị ảnh hưởng khi khóa BS; Đóng vai nhân sự khác để kiểm tra quyền (mục này chưa có ô tìm kiếm tên/SĐT)
    ├── 4. Quản lý Khách hàng & Bệnh nhi
    │   ├── Chức năng chính: Thêm, sửa, khóa/mở khóa tài khoản phụ huynh; Thêm mới & xóa hồ sơ bệnh nhi liên kết
    │   └── Chức năng phụ: Tìm kiếm trực tiếp ngay khi gõ theo Tên phụ huynh, Số điện thoại hoặc Tên bé
    ├── 5. Quản lý Kho Dược & Lô thuốc
    │   ├── Chức năng chính: Xem thẻ tổng quan kho dược; Thêm thuốc mới; Nhập thêm lô mới, sửa lô & xuất hủy lô thuốc; Xem nhật ký xuất hủy kho dược
    │   └── Chức năng phụ: Tìm kiếm trực tiếp (có dấu & không dấu) theo Tên thuốc, Mã thuốc, Hoạt chất hoặc Nhóm thuốc; Chọn số mục hiển thị (10/15/25/50/100) & phân trang Trước/Sau; Chọn nút biến thể lô để xem HSD & tồn kho từng lô; Cảnh báo tự động lô cận hạn/hết hạn/thiếu định mức
    ├── 6. Quản lý Dịch vụ kỹ thuật & Đơn thuốc mẫu
    │   ├── Chức năng chính: Thêm, sửa giá, bật/tắt & xóa dịch vụ kỹ thuật; Thêm & xóa phác đồ đơn thuốc mẫu chuẩn
    │   └── Chức năng phụ: Chuyển 2 tab (Bảng giá Dịch vụ, Đơn thuốc mẫu chuẩn) có bộ đếm & liên kết nhanh sang Vật tư y tế (mục này chưa có ô tìm kiếm)
    ├── 7. Quản lý Vật tư y tế tiêu hao
    │   └── Chức năng chính: Xem bảng vật tư, thêm, sửa, bật/tắt sử dụng & xóa vật tư tiêu hao (mục này hiện chưa có ô tìm kiếm hoặc bộ lọc)
    ├── 8. Phản hồi, Khiếu nại & Duyệt Hủy/Hoàn tiền
    │   ├── Chức năng chính: Kiểm duyệt ẩn/hiện & trả lời đánh giá sao; Cập nhật trạng thái & hướng giải quyết khiếu nại; Duyệt hoặc từ chối hủy hóa đơn & hoàn tiền
    │   └── Chức năng phụ: Chuyển 4 tab kiểm duyệt (Đánh giá sao, Khiếu nại, Duyệt Hủy HĐ, Duyệt Hoàn Tiền) kèm đếm số lượng
    └── 9. Phân quyền Hệ thống & Cấu hình Hệ thống
        ├── Chức năng chính: Bật/tắt kiểm tra phân quyền nghiêm ngặt, xem danh sách vai trò & nhật ký phân quyền; Cấu hình phòng khám, slot đặt lịch, ngưỡng cảnh báo kho, VietQR & SMS/Zalo ZNS
        └── Chức năng phụ: Chuyển 3 tab cấu hình (Phòng khám & Slot, VietQR, SMS/Zalo ZNS); Khôi phục cấu hình mặc định có xác nhận; Liên kết nhanh sang phân quyền từng nhân sự
```
