# 📋 Tài Liệu Vai Trò, Chức Năng & Đề Xuất Cải Thiện Hệ Thống KidCare

> **Mục đích tài liệu:** Tổng hợp đầy đủ các vai trò, chức năng hiện có trong hệ thống phòng khám Nhi khoa **KidCare** (đối chiếu code `duan1`) và danh sách 30 hạng mục đề xuất cải thiện theo mức độ ưu tiên (`P0` → `P1` → `P2`).

---

## 🧭 Mục Lục Nhanh

1. [Tổng Quan 5 Đối Tượng Trong Hệ Thống](#1-tổng-quan-5-đối-tượng-trong-hệ-thống)
2. [Chi Tiết Sơ Đồ & Chức Năng Theo 5 Đối Tượng](#2-chi-tiết-sơ-đồ--chức-năng-theo-5-đối-tượng)
   * [Vai trò 0: Khách Vãng Lai (Chưa đăng nhập)](#-vai-trò-0-khách-vãng-lai-chưa-đăng-nhập)
   * [Vai trò 1: Phụ Huynh / Khách Hàng](#-vai-trò-1-phụ-huynh--khách-hàng)
   * [Vai trò 2: Nhân Viên (2A. Lễ Tân & Thu Ngân · 2B. Quầy Dược FEFO)](#️-vai-trò-2-nhân-viên)
   * [Vai trò 3: Bác Sĩ Nhi Khoa](#-vai-trò-3-bác-sĩ-nhi-khoa)
   * [Vai trò 4: Quản Trị Viên (Admin)](#️-vai-trò-4-quản-trị-viên-admin)
3. [Đề Xuất Cải Thiện [THÊM / SỬA / XÓA] (Đối Chiếu Code `duan1`)](#3-đề-xuất-cải-thiện-thêm--sửa--xóa-đối-chiếu-code-duan1)
   * [Tổng quan 30 hạng mục theo nhóm ưu tiên](#31-bảng-tổng-hợp-nhanh-30-hạng-mục)
   * [Nhóm P0 — Lỗi bảo mật, tài chính, kho FEFO & chốt chặn nghiêm trọng (Mục #1–#10)](#32-nhóm-p0--lỗi-bảo-mật-tài-chính-kho-fefo--chốt-chặn-nghiêm-trọng-bắt-buộc-sửa-trước)
   * [Nhóm P1 — Đứt gãy vận hành cốt lõi & nghiệp vụ mới cần bổ sung (Mục #11–#25)](#33-nhóm-p1--đứt-gãy-vận-hành-cốt-lõi--nghiệp-vụ-mới-cần-bổ-sung-ưu-tiên-cao)
   * [Nhóm P2 — Nâng cao trải nghiệm, tối ưu schema & dọn mã thừa (Mục #26–#30)](#34-nhóm-p2--nâng-cao-trải-nghiệm-tối-ưu-schema--dọn-mã-thừa)

---

## 1. Tổng Quan 5 Đối Tượng Trong Hệ Thống

```mermaid
flowchart TD
    SYS["Hệ Thống Phòng Khám Nhi Khoa KidCare"]
    SYS --> R0["0. Khách Vãng Lai (Chưa đăng nhập)"]
    SYS --> R1["1. Phụ Huynh / Khách Hàng"]
    SYS --> R2["2. Nhân Viên"]
    SYS --> R3["3. Bác Sĩ Nhi Khoa"]
    SYS --> R4["4. Quản Trị Viên (Admin)"]

    R2 --> R2A["2A. Lễ Tân & Thu Ngân"]
    R2 --> R2B["2B. Quầy Dược (Cấp phát FEFO)"]
```

| Mã đối tượng | Tên vai trò | Phân hệ / Vai trò con | Phạm vi chính |
| :---: | :--- | :--- | :--- |
| **0** | **Khách Vãng Lai** | Chưa đăng nhập | Xem thông tin công khai, đặt lịch nhanh, hỏi KidBot AI, tính liều hạ sốt, đăng ký/đăng nhập, chọn nhanh tài khoản Demo |
| **1** | **Phụ Huynh / Khách Hàng** | Cổng Phụ huynh | Quản lý hồ sơ bé & sổ tiêm chủng, đặt/đổi/hủy lịch, xem lịch sử khám & tái khám, thanh toán VietQR, KidBot AI, thông báo, đánh giá & khiếu nại |
| **2** | **Nhân Viên** | **2A.** Lễ Tân & Thu Ngân<br>**2B.** Quầy Dược (FEFO) | **2A:** Tổng quan quầy, tra cứu, check-in/hàng đợi, phân buồng/lịch hẹn, thu ngân & hóa đơn<br>**2B:** Theo dõi đơn thuốc, cấp phát theo lô FEFO, kiểm kê/nhập tồn kho & cảnh báo thiếu thuốc |
| **3** | **Bác Sĩ Nhi Khoa** | Cổng Bác sĩ | Quản lý ca khám ưu tiên, hồ sơ & sổ tiêm chủng, khám lâm sàng & AI Scribe, chỉ định/xử lý CLS, kê đơn Smart Dosing & khóa bệnh án EMR |
| **4** | **Quản Trị Viên (Admin)** | 3 Miền (`M1`–`M9`) + Demo | Vận hành & Giám sát (`M1`, `M2`, `M9`), Nhân sự & Khách hàng (`M3`, `M4`), Kho/Danh mục & Kiểm duyệt (`M5`, `M6`, `M7`, `M8`), Tiện ích Demo & Kiểm thử |

---

## 2. Chi Tiết Sơ Đồ & Chức Năng Theo 5 Đối Tượng

### 🌐 Vai trò 0: Khách Vãng Lai (Chưa đăng nhập)

```mermaid
flowchart LR
    R0["0. Khách Vãng Lai"] --> G1["Thông tin phòng khám"]
    R0 --> G2["Đặt lịch khám nhanh"]
    R0 --> G3["Trợ lý KidBot AI"]
    R0 --> G4["Đăng ký & Đăng nhập"]
    R0 --> G5["Tiện ích Demo & Kiểm thử"]

    G1 --> F1["Xem Trang chủ, Giới thiệu & Đánh giá công khai đã duyệt"]
    G1 --> F2["Xem Dịch vụ & Bảng giá, lọc theo nhóm chuyên môn"]
    G1 --> F3["Xem Đội ngũ Bác sĩ, tìm kiếm không dấu & lọc chuyên khoa, trạng thái"]
    G1 --> F4["Gửi yêu cầu Liên hệ CSKH tới phòng khám"]

    G2 --> F5["Nhập thông tin phụ huynh/bé, chọn bác sĩ & khung giờ khám"]
    G2 --> F6["Tự tìm khung giờ trống gần nhất khi trùng lịch & đồng bộ tài khoản PH"]

    G3 --> F7["Chat theo phiên hỏi đáp triệu chứng & gợi ý chuyên khoa phù hợp"]
    G3 --> F8["Tính liều thuốc hạ sốt tham khảo theo cân nặng ngay trong khung chat"]

    G4 --> F9["Đăng ký tài khoản Phụ huynh mới & tạo hồ sơ bé đầu tiên"]
    G4 --> F10["Đăng nhập mật khẩu chuẩn & điều hướng đúng cổng theo vai trò"]

    G5 --> F11["Chọn nhanh tài khoản theo vai trò để kiểm thử (khi bật chế độ Demo)"]
```

| Nhóm chức năng | Danh sách chức năng cụ thể |
| :--- | :--- |
| **Thông tin phòng khám** | • Xem Trang chủ, Giới thiệu & Đánh giá công khai đã duyệt<br>• Xem Dịch vụ & Bảng giá, lọc theo nhóm chuyên môn<br>• Xem Đội ngũ Bác sĩ, tìm kiếm không dấu & lọc chuyên khoa, trạng thái<br>• Gửi yêu cầu Liên hệ CSKH tới phòng khám |
| **Đặt lịch khám nhanh** | • Nhập thông tin phụ huynh/bé, chọn bác sĩ & khung giờ khám<br>• Tự tìm khung giờ trống gần nhất khi trùng lịch & đồng bộ tài khoản PH |
| **Trợ lý KidBot AI** | • Chat theo phiên hỏi đáp triệu chứng & gợi ý chuyên khoa phù hợp<br>• Tính liều thuốc hạ sốt tham khảo theo cân nặng ngay trong khung chat |
| **Đăng ký & Đăng nhập** | • Đăng ký tài khoản Phụ huynh mới & tạo hồ sơ bé đầu tiên<br>• Đăng nhập mật khẩu chuẩn & điều hướng đúng cổng theo vai trò |
| **Tiện ích Demo & Kiểm thử** | • Chọn nhanh tài khoản theo vai trò để kiểm thử (khi bật chế độ Demo) |

---

### 👨‍👩‍👧 Vai trò 1: Phụ Huynh / Khách Hàng

```mermaid
flowchart LR
    R1["1. Phụ Huynh / Khách Hàng"] --> G1["Tài khoản & Hồ sơ bé"]
    R1 --> G2["Đặt lịch & Lịch hẹn"]
    R1 --> G3["Lịch sử khám & Tái khám"]
    R1 --> G4["Hóa đơn & Thanh toán"]
    R1 --> G5["Trợ lý KidBot AI"]
    R1 --> G6["Thông báo"]
    R1 --> G7["Đánh giá & Khiếu nại"]

    G1 --> F1["Xem tổng quan tài khoản, cập nhật hồ sơ cá nhân & đổi mật khẩu"]
    G1 --> F2["Thêm, sửa, xóa hồ sơ nhiều bệnh nhi (chặn xóa khi đã có ca khám)"]
    G1 --> F3["Xem Sổ tiêm chủng chính thức & khai báo mũi tiêm ngoài viện (Tự khai báo)"]
    G1 --> F4["Đăng xuất an toàn khỏi hệ thống"]

    G2 --> F5["Tìm kiếm không dấu & lọc bác sĩ theo chuyên khoa, trạng thái trực"]
    G2 --> F6["Đặt lịch khám trực tuyến theo khung giờ trống thực tế"]
    G2 --> F7["Xem & lọc lịch hẹn theo trạng thái (Sắp tới, Đã khám, Đã hủy)"]
    G2 --> F8["Dời ngày/giờ, hủy lịch trước khi check-in & sửa ghi chú gửi bác sĩ"]

    G3 --> F9["Xem chi tiết kết quả khám, CLS, đơn thuốc & lọc theo từng bé"]
    G3 --> F10["Theo dõi danh sách Lịch tái khám do bác sĩ hẹn"]

    G4 --> F11["Xem hóa đơn tách 3 nguồn (Khám, CLS & Vật tư, Thuốc)"]
    G4 --> F12["Thanh toán qua mã QR động VietQR & kích hoạt đơn thuốc"]

    G5 --> F13["Chat theo phiên tư vấn triệu chứng & tính liều hạ sốt theo cân nặng"]
    G5 --> F14["Đặt lịch khám từng bước qua chat AI"]

    G6 --> F15["Xem danh sách thông báo thống nhất & đánh dấu đã đọc một hoặc tất cả"]

    G7 --> F16["Đánh giá 1-5 sao & nhận xét theo ca đã khám, xem duyệt & phản hồi"]
    G7 --> F17["Gửi phiếu Khiếu nại bảo mật gắn mã hóa đơn & theo dõi xử lý"]
```

| Nhóm chức năng | Danh sách chức năng cụ thể |
| :--- | :--- |
| **Tài khoản & Hồ sơ bé** | • Xem tổng quan tài khoản, cập nhật hồ sơ cá nhân & đổi mật khẩu<br>• Thêm, sửa, xóa hồ sơ nhiều bệnh nhi (chặn xóa khi đã có ca khám)<br>• Xem Sổ tiêm chủng chính thức & khai báo mũi tiêm ngoài viện (Tự khai báo)<br>• Đăng xuất an toàn khỏi hệ thống |
| **Đặt lịch & Lịch hẹn** | • Tìm kiếm không dấu & lọc bác sĩ theo chuyên khoa, trạng thái trực<br>• Đặt lịch khám trực tuyến theo khung giờ trống thực tế<br>• Xem & lọc lịch hẹn theo trạng thái (Sắp tới, Đã khám, Đã hủy)<br>• Dời ngày/giờ, hủy lịch trước khi check-in & sửa ghi chú gửi bác sĩ |
| **Lịch sử khám & Tái khám** | • Xem chi tiết kết quả khám, CLS, đơn thuốc & lọc theo từng bé<br>• Theo dõi danh sách Lịch tái khám do bác sĩ hẹn |
| **Hóa đơn & Thanh toán** | • Xem hóa đơn tách 3 nguồn (Khám, CLS & Vật tư, Thuốc)<br>• Thanh toán qua mã QR động VietQR & kích hoạt đơn thuốc |
| **Trợ lý KidBot AI** | • Chat theo phiên tư vấn triệu chứng & tính liều hạ sốt theo cân nặng<br>• Đặt lịch khám từng bước qua chat AI |
| **Thông báo** | • Xem danh sách thông báo thống nhất & đánh dấu đã đọc một hoặc tất cả |
| **Đánh giá & Khiếu nại** | • Đánh giá 1–5 sao & nhận xét theo ca đã khám, xem duyệt & phản hồi<br>• Gửi phiếu Khiếu nại bảo mật gắn mã hóa đơn & theo dõi xử lý |

---

### 🛎️ Vai trò 2: Nhân Viên

Vai trò Nhân viên được tách thành 2 phân hệ nghiệp vụ rõ ràng: **2A. Lễ Tân & Thu Ngân** và **2B. Quầy Dược (Cấp phát FEFO)**.

#### 2A. Lễ Tân & Thu Ngân

```mermaid
flowchart LR
    R2A["2A. Lễ Tân & Thu Ngân"] --> G1["Tổng quan & Cảnh báo"]
    R2A --> G2["Tiếp nhận & Check-in"]
    R2A --> G3["Điều phối Hàng đợi"]
    R2A --> G4["Lịch hẹn & Phân buồng"]
    R2A --> G5["Thu ngân & Hóa đơn"]

    G1 --> F1["Xem tổng quan doanh thu Tiền mặt, VietQR & tình hình phòng khám"]
    G1 --> F2["Theo dõi cảnh báo thuốc tồn thấp, hết hạn & bác sĩ bị khóa / tạm nghỉ"]
    G1 --> F3["Tra cứu hồ sơ không dấu (SĐT, Tên bé, Mã bé, Mã hẹn, Tên PH + Ngày sinh)"]

    G2 --> F4["Kiểm tra bệnh nhi trùng hồ sơ trước khi đăng ký mới tại quầy"]
    G2 --> F5["Đăng ký mới & cập nhật hồ sơ bệnh nhi tại quầy"]
    G2 --> F6["Check-in, nhập sinh hiệu & phân loại mức độ ưu tiên"]
    G2 --> F7["Tự động cấp số thứ tự & ước lượng thời gian chờ theo ưu tiên"]

    G3 --> F8["Tìm kiếm, lọc hàng đợi theo trạng thái trong ngày"]
    G3 --> F9["Xác nhận có mặt, gọi số, gọi lại & bắt đầu vào khám"]
    G3 --> F10["Hoàn tất, hủy, đổi buồng/bác sĩ, gắn ưu tiên & xử lý vắng mặt"]

    G4 --> F11["Gán bác sĩ vào buồng, xác nhận có mặt & đánh dấu Tạm nghỉ ca"]
    G4 --> F12["Quản lý ca làm việc, lịch trực & ngày nghỉ của bác sĩ"]
    G4 --> F13["Tạo, sửa, xác nhận, dời, hủy & check-in lịch hẹn tại quầy"]
    G4 --> F14["Kiểm tra trùng lịch, giới hạn slot & hỗ trợ ghi đè khi cần"]
    G4 --> F15["Điều phối chuyển hàng loạt lịch hẹn, hàng đợi & EMR mở khi BS nghỉ"]

    G5 --> F16["Xem, tìm/lọc hóa đơn 3 nguồn & tạo hóa đơn lẻ theo đơn bác sĩ"]
    G5 --> F17["Bật/tắt thuốc mua tại phòng khám trước khi thanh toán"]
    G5 --> F18["Thu tiền mặt, VietQR động, kích hoạt đơn 2B & thanh toán một phần"]
    G5 --> F19["Đối soát giao dịch, quản lý công nợ & chỉnh giảm thuốc chờ duyệt hoàn"]
    G5 --> F20["Gửi yêu cầu Hủy hóa đơn hoặc Hoàn tiền lên Admin phê duyệt"]
    G5 --> F21["In phiếu thu, hóa đơn & thống kê doanh thu theo ngày/tháng/ca/phương thức"]
```

| Nhóm chức năng (2A) | Danh sách chức năng cụ thể |
| :--- | :--- |
| **Tổng quan & Cảnh báo** | • Xem tổng quan doanh thu Tiền mặt, VietQR & tình hình phòng khám trong ngày<br>• Theo dõi cảnh báo thuốc/vật tư tồn thấp, hết hạn & bác sĩ bị khóa / tạm nghỉ ca<br>• Tra cứu hồ sơ không dấu theo SĐT, Tên bé, Mã bé, Mã hẹn, Tên phụ huynh (+ Ngày sinh), lịch sử khám & thông tin người giám hộ |
| **Tiếp nhận & Check-in** | • Kiểm tra bệnh nhi trùng hồ sơ trước khi đăng ký mới tại quầy<br>• Đăng ký mới & cập nhật hồ sơ bệnh nhi tại quầy<br>• Check-in, nhập sinh hiệu & phân loại mức độ ưu tiên<br>• Tự động cấp số thứ tự & ước lượng thời gian chờ theo ưu tiên |
| **Điều phối Hàng đợi** | • Tìm kiếm & lọc hàng đợi theo thông tin liên quan và trạng thái trong ngày<br>• Xác nhận có mặt, gọi số, gọi lại & bắt đầu vào khám<br>• Đổi buồng/bác sĩ, gắn ưu tiên, hoàn tất, hủy lượt & xử lý bệnh nhân vắng mặt |
| **Lịch hẹn & Phân buồng** | • Gán bác sĩ vào buồng & xác nhận có mặt hoặc đánh dấu Tạm nghỉ ca (không khóa tài khoản)<br>• Quản lý ca làm việc, lịch trực & ngày nghỉ của bác sĩ<br>• Tạo, sửa, xác nhận, dời, hủy & check-in lịch hẹn tại quầy<br>• Kiểm tra trùng lịch, giới hạn số bệnh nhân mỗi khung giờ (slot) & hỗ trợ ghi đè khi cần<br>• Điều phối chuyển hàng loạt lịch hẹn, hàng đợi & EMR mở khi bác sĩ nghỉ đột xuất |
| **Thu ngân & Hóa đơn** | • Xem, tìm/lọc hóa đơn 3 nguồn & tạo hóa đơn lẻ tại quầy, thêm dịch vụ & thuốc theo đơn bác sĩ<br>• Bật/tắt thuốc mua tại phòng khám trước khi thanh toán<br>• Thu tiền mặt hoặc VietQR động, xác nhận thanh toán & kích hoạt đơn sang Quầy Dược<br>• Đối soát giao dịch, quản lý công nợ & thanh toán một phần<br>• Chỉnh giảm thuốc trên HĐ đã thu trước khi phát (gửi Admin duyệt hoàn)<br>• Gửi yêu cầu Hủy hóa đơn hoặc Hoàn tiền lên Admin phê duyệt<br>• In phiếu thu tiền, hóa đơn viện phí chi tiết & xem lịch sử thanh toán<br>• Thống kê doanh thu theo ngày, tháng, ca trực & phương thức thanh toán |

#### 2B. Quầy Dược (Cấp phát FEFO)

```mermaid
flowchart LR
    R2B["2B. Quầy Dược (FEFO)"] --> G1["Theo dõi Đơn thuốc"]
    R2B --> G2["Cấp phát thuốc FEFO"]
    R2B --> G3["Tồn kho & Cảnh báo"]

    G1 --> F1["Theo dõi 3 nhóm đơn: Chờ thanh toán, Chờ cấp phát & Lịch sử cấp phát"]
    G1 --> F2["Tiếp nhận, tra cứu, kiểm tra đơn BS kê & trạng thái đã thanh toán của HĐ"]

    G2 --> F3["Kiểm tra đủ tồn kho lô còn hạn trước khi xuất thuốc"]
    G2 --> F4["Cấp phát thuốc & tự trừ tồn kho theo lô gần hạn nhất (atomic)"]
    G2 --> F5["Xác nhận cấp phát, cấp phát từng phần & cập nhật trạng thái đơn"]
    G2 --> F6["Lập phiếu xử lý cấp nhầm, hủy cấp phát hoặc trả thuốc gửi Admin duyệt"]

    G3 --> F7["Quản lý danh mục thuốc, thông tin & đơn vị tính"]
    G3 --> F8["Quản lý lô thuốc, nhập bổ sung bắt buộc Số lô & HSD, kiểm kê & điều chỉnh"]
    G3 --> F9["Theo dõi hạn sử dụng, báo cáo tồn & gửi cảnh báo thiếu/hết tới Admin & BS"]
```

| Nhóm chức năng (2B) | Danh sách chức năng cụ thể |
| :--- | :--- |
| **Theo dõi Đơn thuốc** | • Theo dõi 3 nhóm đơn: Chờ thanh toán, Chờ cấp phát & Lịch sử cấp phát<br>• Tiếp nhận, tra cứu, kiểm tra đối chiếu đơn bác sĩ kê & trạng thái đã thanh toán của HĐ |
| **Cấp phát thuốc FEFO** | • Kiểm tra số lượng thuốc tồn kho lô còn hạn trước khi xuất thuốc<br>• Cấp phát thuốc & tự động trừ tồn kho theo lô gần hạn nhất (atomic)<br>• Xác nhận cấp phát, cấp phát từng phần & cập nhật trạng thái đơn<br>• Lập phiếu xử lý cấp nhầm, hủy cấp phát hoặc trả thuốc gửi Admin duyệt |
| **Tồn kho & Cảnh báo** | • Quản lý danh mục thuốc, thông tin & đơn vị tính<br>• Quản lý lô thuốc, nhập bổ sung tại quầy bắt buộc Số lô và Hạn sử dụng, kiểm kê & điều chỉnh tồn kho<br>• Theo dõi hạn sử dụng, báo cáo tồn kho & gửi cảnh báo thuốc thiếu/hết hàng nội bộ tới Admin & Bác sĩ |

---

### 🩺 Vai trò 3: Bác Sĩ Nhi Khoa

```mermaid
flowchart LR
    R3["3. Bác Sĩ Nhi Khoa"] --> G1["Danh sách Ca khám"]
    R3 --> G2["Bước 1: Hồ sơ & Sổ tiêm chủng"]
    R3 --> G3["Bước 2: Khám lâm sàng & Chỉ định CLS"]
    R3 --> G4["Bước 3: Kê đơn & Hoàn tất bệnh án"]
    R3 --> G5["Tiện ích Demo & Kiểm thử"]

    G1 --> F1["Xem & lọc ca khám hôm nay theo trạng thái, bác sĩ & mức ưu tiên"]
    G1 --> F2["Tự cập nhật trạng thái trực (Sẵn sàng, Đang khám, Báo nghỉ ca)"]
    G1 --> F3["Giải phóng buồng khám đồng bộ về trạng thái sẵn sàng"]

    G2 --> F4["Xem sinh hiệu, tiền sử dị ứng, bệnh nền & lịch sử các lần khám trước"]
    G2 --> F5["Cập nhật cân nặng, chiều cao, nhiệt độ, SpO2, nhịp thở & ghi chú BS"]
    G2 --> F6["Xem toàn bộ Sổ tiêm chủng & ghi nhận mũi tiêm chính thức tại KidCare"]

    G3 --> F7["Ghi triệu chứng, chẩn đoán & dùng AI Scribe (Push-to-Talk/gõ nhanh) duyệt nháp"]
    G3 --> F8["Tìm kiếm nhanh không dấu & chỉ định dịch vụ kỹ thuật, CLS"]
    G3 --> F9["Tự gắn & kiểm tra tồn kho vật tư tiêu hao bắt buộc/gợi ý đi kèm"]
    G3 --> F10["Chuyển phiếu sang Hàng đợi Phòng CLS (PK202), lọc theo mã buồng"]
    G3 --> F11["Hủy mục CLS hoặc nhập & trả kết quả CLS về buồng khám chính"]

    G4 --> F12["Tìm kiếm nhanh thuốc không dấu theo tên, hoạt chất hoặc nhóm thuốc"]
    G4 --> F13["Gợi ý liều Smart Dosing theo cân nặng & nạp nhanh đơn thuốc mẫu"]
    G4 --> F14["Kiểm tra CDSS dị ứng/trùng hoạt chất & tồn kho lô còn hạn (JS + PHP)"]
    G4 --> F15["Chặn chốt khi còn CLS chờ; khóa EMR, hẹn tái khám, đồng bộ HĐ 2A & đơn 2B"]

    G5 --> F16["Mô phỏng trả nhanh kết quả phòng CLS để kiểm thử (chế độ Demo)"]
    G5 --> F17["Khôi phục dữ liệu mẫu ca khám (chỉ bật trong chế độ Demo)"]
```

| Nhóm chức năng | Danh sách chức năng cụ thể |
| :--- | :--- |
| **Danh sách Ca khám** | • Xem & lọc ca khám hôm nay theo trạng thái, bác sĩ & mức ưu tiên<br>• Tự cập nhật trạng thái trực (Sẵn sàng, Đang khám, Báo nghỉ ca)<br>• Giải phóng buồng khám đồng bộ về trạng thái sẵn sàng |
| **Bước 1: Hồ sơ & Sổ tiêm chủng** | • Xem sinh hiệu, tiền sử dị ứng, bệnh nền & lịch sử các lần khám trước<br>• Cập nhật cân nặng, chiều cao, nhiệt độ, SpO2, nhịp thở & ghi chú BS<br>• Xem toàn bộ Sổ tiêm chủng & ghi nhận mũi tiêm chính thức tại KidCare |
| **Bước 2: Khám lâm sàng & Chỉ định CLS** | • Ghi triệu chứng, chẩn đoán & dùng AI Scribe (Push-to-Talk/gõ nhanh) duyệt nháp<br>• Tìm kiếm nhanh không dấu & chỉ định dịch vụ kỹ thuật, CLS<br>• Tự gắn & kiểm tra tồn kho vật tư tiêu hao bắt buộc/gợi ý đi kèm<br>• Chuyển phiếu sang Hàng đợi Phòng CLS (PK202), lọc theo mã buồng<br>• Hủy mục CLS hoặc nhập & trả kết quả CLS về buồng khám chính |
| **Bước 3: Kê đơn & Hoàn tất bệnh án** | • Tìm kiếm nhanh thuốc không dấu theo tên, hoạt chất hoặc nhóm thuốc<br>• Gợi ý liều Smart Dosing theo cân nặng & nạp nhanh đơn thuốc mẫu<br>• Kiểm tra CDSS dị ứng/trùng hoạt chất & tồn kho lô còn hạn (JS + PHP)<br>• Chặn chốt khi còn CLS chờ; khóa EMR, hẹn tái khám, đồng bộ HĐ 2A & đơn 2B |
| **Tiện ích Demo & Kiểm thử** | • Mô phỏng trả nhanh kết quả phòng CLS để kiểm thử (chế độ Demo)<br>• Khôi phục dữ liệu mẫu ca khám (chỉ bật trong chế độ Demo) |

---

### 🛡️ Vai trò 4: Quản Trị Viên (Admin)

#### 4.1. Tổng Quan 3 Miền & 9 Khu Vực Chức Năng (`M1`–`M9`)

```mermaid
flowchart TD
    R4["4. Quản Trị Viên (Admin)"] --> AD1["Vận hành & Giám sát"]
    R4 --> AD2["Nhân sự & Khách hàng"]
    R4 --> AD3["Kho, Danh mục & Kiểm duyệt"]
    R4 --> DEMO["Tiện ích Demo & Kiểm thử"]

    AD1 --> M1["M1. Tổng quan & Doanh thu"]
    AD1 --> M2["M2. Giám sát Lịch khám"]
    AD1 --> M9["M9. Phân quyền & Cấu hình"]

    AD2 --> M3["M3. Nhân sự & Ca trực"]
    AD2 --> M4["M4. Khách hàng & Bệnh nhi"]

    AD3 --> M5["M5. Kho Dược FEFO"]
    AD3 --> M6["M6. Dịch vụ & Đơn mẫu"]
    AD3 --> M7["M7. Vật tư tiêu hao"]
    AD3 --> M8["M8. Kiểm duyệt & Hủy/Hoàn"]
```

#### 4.2. Sơ Đồ Chi Tiết Theo 3 Miền Quản Trị

**Miền 1 — Vận hành & Giám sát (`M1`, `M2`, `M9`)**

```mermaid
flowchart LR
    M1["M1. Tổng quan & Doanh thu"] --> F1["Xem doanh thu & lượt khám theo Ngày, Tuần, Tháng, Năm"]
    M1 --> F2["Xem thực thu 3 nguồn đã trừ hoàn tiền, tiền chờ thu & Tiền mặt/VietQR"]
    M1 --> F3["Xem biểu đồ ngày, kênh đặt lịch, hiệu suất BS & Top 5 dịch vụ"]
    M1 --> F4["Lọc báo cáo theo kỳ/khoảng ngày, cảnh báo tồn kho & xuất tệp CSV"]

    M2["M2. Giám sát Lịch khám"] --> F5["Xem, tìm kiếm & lọc toàn viện Lịch hẹn, Hàng đợi hôm nay & Tái khám"]
    M2 --> F6["Can thiệp Hủy lịch hẹn ngoại lệ bắt buộc nhập lý do & ghi log"]

    M9["M9. Phân quyền & Cấu hình"] --> F7["Bật/tắt RBAC nghiêm ngặt, xem vai trò gốc & nhật ký phân quyền"]
    M9 --> F8["Cấu hình phòng khám, giờ khám, slot, ngưỡng kho, VietQR & thông báo nội bộ"]
    M9 --> F9["Khôi phục cấu hình hệ thống về mặc định có xác nhận"]
```

**Miền 2 — Nhân sự & Khách hàng (`M3`, `M4`)**

```mermaid
flowchart LR
    M3["M3. Nhân sự & Ca trực"] --> F10["Tìm kiếm, lọc vai trò, thêm & cập nhật hồ sơ nhân sự (4 vai trò nội bộ)"]
    M3 --> F11["Khóa/mở khóa tài khoản nhân sự & cảnh báo ca ảnh hưởng khi khóa BS"]
    M3 --> F12["Phân quyền động 4 nhóm (chặn xung đột SoD DEC-06) & xem nhật ký quyền"]
    M3 --> F13["Xếp Ma trận Ca trực tuần Sáng/Chiều theo buồng (liên kết slot đặt lịch)"]

    M4["M4. Khách hàng & Bệnh nhi"] --> F14["Tìm kiếm trực tiếp theo Tên phụ huynh, SĐT hoặc Tên bé"]
    M4 --> F15["Thêm, sửa & khóa/mở khóa tài khoản phụ huynh"]
    M4 --> F16["Thêm, sửa & xóa hồ sơ bệnh nhi liên kết (báo lỗi thật khi bị ràng buộc)"]
```

**Miền 3 — Kho, Danh mục, Kiểm duyệt & Demo (`M5`, `M6`, `M7`, `M8`, `Demo`)**

```mermaid
flowchart LR
    M5["M5. Kho Dược FEFO"] --> F17["Xem tổng quan kho, cảnh báo lô cận hạn, hết hạn & thiếu định mức"]
    M5 --> F18["Tìm kiếm thuốc không dấu, thêm mới, sửa thông tin & ngưng lưu hành"]
    M5 --> F19["Nhập lô thuốc mới (Số lô, HSD, giá nhập), sửa lô & xuất hủy lô"]
    M5 --> F20["Theo dõi nhật ký xuất hủy kho dược"]

    M6["M6. Dịch vụ & Đơn mẫu"] --> F21["Tìm kiếm, thêm, sửa giá, bật/tắt & xóa dịch vụ kỹ thuật"]
    M6 --> F22["Cấu hình định mức Dịch vụ - Vật tư tiêu hao đi kèm"]
    M6 --> F23["Tạo, sửa & xóa phác đồ đơn thuốc mẫu nhiều dòng chuẩn"]

    M7["M7. Vật tư tiêu hao"] --> F24["Tìm kiếm, xem tồn kho, thêm, sửa, bật/tắt & xóa vật tư tiêu hao"]

    M8["M8. Kiểm duyệt & Hủy/Hoàn"] --> F25["Kiểm duyệt ẩn/hiện, trả lời đánh giá sao & tự tính lại điểm BS"]
    M8 --> F26["Cập nhật tiến độ & phản hồi giải quyết phiếu khiếu nại"]
    M8 --> F27["Duyệt/từ chối Hủy HĐ, Hoàn tiền & Xử lý cấp nhầm/trả thuốc (đồng bộ 2B, M1)"]

    DEMO["Tiện ích Demo & Kiểm thử"] --> F28["Đóng vai nhân sự kiểm tra quyền RBAC (Impersonate có xác thực)"]
    DEMO --> F29["Khôi phục dữ liệu mẫu toàn hệ thống (chỉ bật trong chế độ Demo)"]
```

#### 4.3. Danh Sách Chi Tiết Theo 9 Khu Vực Admin

| Miền | Khu vực | Chi tiết chức năng |
| :--- | :--- | :--- |
| **Vận hành & Giám sát** | **M1. Tổng quan & Doanh thu** | • Xem doanh thu & lượt khám theo Ngày, Tuần, Tháng, Năm<br>• Xem thực thu 3 nguồn đã trừ hoàn tiền, tiền chờ thu & Tiền mặt/VietQR<br>• Xem biểu đồ ngày, kênh đặt lịch, hiệu suất BS & Top 5 dịch vụ<br>• Lọc báo cáo theo kỳ/khoảng ngày, cảnh báo tồn kho & xuất tệp CSV |
| **Vận hành & Giám sát** | **M2. Giám sát Lịch khám** | • Xem, tìm kiếm & lọc toàn viện Lịch hẹn, Hàng đợi hôm nay & Tái khám<br>• Can thiệp Hủy lịch hẹn ngoại lệ bắt buộc nhập lý do & ghi log |
| **Vận hành & Giám sát** | **M9. Phân quyền & Cấu hình** | • Bật/tắt RBAC nghiêm ngặt, xem vai trò gốc & nhật ký phân quyền<br>• Cấu hình phòng khám, giờ khám, slot, ngưỡng kho, VietQR & thông báo nội bộ<br>• Khôi phục cấu hình hệ thống về mặc định có xác nhận |
| **Nhân sự & Khách hàng** | **M3. Nhân sự & Ca trực** | • Tìm kiếm, lọc vai trò, thêm & cập nhật hồ sơ nhân sự (4 vai trò nội bộ)<br>• Khóa/mở khóa tài khoản nhân sự & cảnh báo ca ảnh hưởng khi khóa BS<br>• Phân quyền động 4 nhóm (chặn xung đột SoD DEC-06) & xem nhật ký quyền<br>• Xếp Ma trận Ca trực tuần Sáng/Chiều theo buồng (liên kết slot đặt lịch) |
| **Nhân sự & Khách hàng** | **M4. Khách hàng & Bệnh nhi** | • Tìm kiếm trực tiếp theo Tên phụ huynh, SĐT hoặc Tên bé<br>• Thêm, sửa & khóa/mở khóa tài khoản phụ huynh<br>• Thêm, sửa & xóa hồ sơ bệnh nhi liên kết (báo lỗi thật khi bị ràng buộc) |
| **Kho, Danh mục & Kiểm duyệt** | **M5. Kho Dược FEFO** | • Xem tổng quan kho, cảnh báo lô cận hạn, hết hạn & thiếu định mức<br>• Tìm kiếm thuốc không dấu, thêm mới, sửa thông tin & ngưng lưu hành<br>• Nhập lô thuốc mới (Số lô, HSD, giá nhập), sửa lô & xuất hủy lô<br>• Theo dõi nhật ký xuất hủy kho dược |
| **Kho, Danh mục & Kiểm duyệt** | **M6. Dịch vụ & Đơn mẫu** | • Tìm kiếm, thêm, sửa giá, bật/tắt & xóa dịch vụ kỹ thuật<br>• Cấu hình định mức Dịch vụ – Vật tư tiêu hao đi kèm<br>• Tạo, sửa & xóa phác đồ đơn thuốc mẫu nhiều dòng chuẩn |
| **Kho, Danh mục & Kiểm duyệt** | **M7. Vật tư tiêu hao** | • Tìm kiếm, xem tồn kho, thêm, sửa, bật/tắt & xóa vật tư tiêu hao |
| **Kho, Danh mục & Kiểm duyệt** | **M8. Kiểm duyệt & Hủy/Hoàn** | • Kiểm duyệt ẩn/hiện, trả lời đánh giá sao & tự tính lại điểm BS<br>• Cập nhật tiến độ & phản hồi giải quyết phiếu khiếu nại<br>• Duyệt/từ chối Hủy HĐ, Hoàn tiền & Xử lý cấp nhầm/trả thuốc (đồng bộ `2B`, `M1`) |
| **Demo & Kiểm thử** | **Tiện ích Demo & Kiểm thử** | • Đóng vai nhân sự kiểm tra quyền RBAC (Impersonate có xác thực)<br>• Khôi phục dữ liệu mẫu toàn hệ thống (chỉ bật trong chế độ Demo) |

---

## 3. Đề Xuất Cải Thiện `[THÊM / SỬA / XÓA]` (Đối Chiếu Code `duan1`)

### 3.1. Bảng Tổng Hợp Nhanh 30 Hạng Mục

| STT | Đối tượng | Hành động | Hạng mục | Ưu tiên |
| :---: | :--- | :---: | :--- | :---: |
| 1 | Toàn hệ thống | **SỬA** | Chặn truy cập chưa đăng nhập & lỗ hổng `stopImpersonate`, `resetDemo` | **P0** |
| 2 | `0. Khách vãng lai` · `4. Admin (M9)` | **SỬA** | Bắt buộc mật khẩu đăng nhập chuẩn & sửa hỏng 3 tầng trang `rbac.php` | **P0** |
| 3 | `1. Phụ huynh` | **SỬA** | Vá các màn hình hỏng trong `account.php` & chốt `pay_invoice` | **P0** |
| 4 | `2A. Thu ngân` · `2B. Quầy Dược` · `4. Admin (M8)` | **SỬA** | Khóa sửa thuốc sau cấp phát, duyệt hoàn chênh lệch, sửa cộng đúp vật tư & đồng bộ hủy đơn 2B | **P0** |
| 5 | `2A. Thu ngân` | **SỬA** | Chặn tự sinh hóa đơn trùng ở `invoice_for_patient` | **P0** |
| 6 | `2B. Quầy Dược` · `3. Bác sĩ` · `4. Admin (M5)` | **SỬA** | Chặn xuất bán lô thuốc hết hạn FEFO & bọc giao dịch nguyên tử khi cấp phát | **P0** |
| 7 | `2B. Quầy Dược` | **SỬA** | Bắt buộc nhập Số lô + Hạn sử dụng khi nhập bổ sung tại quầy | **P0** |
| 8 | `3. Bác sĩ` | **SỬA** | Khóa chỉnh sửa/chốt đè bệnh án EMR đã hoàn tất | **P0** |
| 9 | `3. Bác sĩ` | **SỬA** | Vá 3 lỗi phá vỡ chốt chặn CLS liên phòng (`PK202`) | **P0** |
| 10 | `3. Bác sĩ` · `4. Admin (M2)` | **THÊM / SỬA** | Kiểm tra tồn kho/CDSS ở PHP khi kê đơn & vá Fatal Error tại Admin `M2` | **P0** |
| 11 | `0. Khách vãng lai` | **SỬA** | Lưu thật yêu cầu CSKH & hoàn thiện `guest_booking` | **P1** |
| 12 | `0. Khách vãng lai` · `1. Phụ huynh` | **SỬA** | Hợp nhất Tìm/lọc Bác sĩ & Quản lý Lịch hẹn | **P1** |
| 13 | `0. Khách vãng lai` · `1. Phụ huynh` | **SỬA / XÓA** | Gộp tính liều hạ sốt vào chat KidBot AI & xóa Lịch sử chat KidBot | **P1** |
| 14 | `1. Phụ huynh` · `3. Bác sĩ` | **SỬA / THÊM** | Phân quyền lại Sổ tiêm chủng (Chính thức tại Phòng khám vs Tự khai báo phía PH) | **P1** |
| 15 | `1. Phụ huynh` · `4. Admin (M8)` | **SỬA** | Chi tiết hóa Đánh giá gắn ca khám hoàn tất & chuẩn hóa Khiếu nại | **P1** |
| 16 | `2A. Lễ tân` · `3. Bác sĩ` · `4. Admin (M3)` | **SỬA / THÊM** | Tách 2 lớp trạng thái Bác sĩ & mở rộng 5 tiêu chí tra cứu hồ sơ 2A | **P1** |
| 17 | `2A. Lễ tân` | **THÊM** | Kiểm tra trùng hồ sơ trước khi đăng ký & Gọi lại / Xử lý bệnh nhân vắng mặt | **P1** |
| 18 | `2A. Lễ tân & Thu ngân` · `2B. Quầy Dược` | **SỬA / THÊM** | Đồng bộ Sidebar/UI 2A vs 2B & vá lỗi Dashboard, Check-in, Billing, Dispensing | **P1** |
| 19 | `2B. Quầy Dược` · `4. Admin (M8)` | **THÊM** | Quy trình xử lý cấp nhầm, hủy cấp phát & trả thuốc (qua duyệt Admin) | **P1** |
| 20 | `2B. Quầy Dược` | **SỬA** | Chặn rò rỉ cảnh báo thiếu thuốc nội bộ sang hộp thư Phụ huynh | **P1** |
| 21 | `3. Bác sĩ` | **SỬA** | Chuyển AI Scribe sang cơ chế Push-to-Talk + Gõ nhanh duyệt nháp | **P1** |
| 22 | `3. Bác sĩ` | **SỬA** | Đồng bộ `buong_kham`, trạng thái `DANG_KHAM`, lịch tái khám & Smart Dosing | **P1** |
| 23 | `4. Admin (M1)` | **SỬA** | Vá 4 lỗi tính toán số liệu Dashboard & Báo cáo CSV | **P1** |
| 24 | `4. Admin (M3)` | **SỬA / THÊM** | Liên kết Ma trận Ca trực với slot đặt lịch & chuẩn hóa quản lý Nhân sự | **P1** |
| 25 | `4. Admin (M4, M6, M7, M9)` | **THÊM / SỬA** | Báo lỗi trung thực ở `M4`, quản trị định mức `dich_vu_vat_tu` ở `M6`, thêm tìm kiếm & đồng bộ cấu hình `M9` | **P1** |
| 26 | `1. Phụ huynh` | **THÊM / SỬA** | Hoàn thiện tiện ích hồ sơ Phụ huynh & chống double-encoding | **P2** |
| 27 | `2A. Lễ tân` | **SỬA / XÓA** | Gỡ nút chốt khám ở quầy & thống nhất công thức ước lượng giờ chờ | **P2** |
| 28 | `3. Bác sĩ` | **SỬA / THÊM** | Nối `KidCareSearch` bỏ dấu & tự lưu sinh hiệu Bước 1 | **P2** |
| 29 | `4. Admin (M5, M8)` · Schema | **THÊM / SỬA** | Sửa danh mục thuốc, cập nhật điểm sao BS & chuẩn hóa Schema SQLite/MySQL | **P2** |
| 30 | Toàn hệ thống | **XÓA** | Dọn các file view, route & mã thừa (dead code) | **P2** |

---

### 3.2. Nhóm P0 — Lỗi bảo mật, tài chính, kho FEFO & chốt chặn nghiêm trọng (Bắt buộc sửa trước)

#### #1. `[SỬA]` Chặn truy cập chưa đăng nhập & lỗ hổng `stopImpersonate`, `resetDemo`
* **Đối tượng:** Toàn hệ thống · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `ClinicService::shouldEnforceRbac()` trả `false` khi `$actor === null` cho khách vào thẳng Admin/Staff/Doctor; `CustomerController` không có auth guard và tự fallback về `0987654001`; `AdminController::stopImpersonate()` mặc định về Admin ID=1; `DoctorController::resetDemo` mở GET không quyền.
* **Đề xuất cải thiện & Lý do:** Bắt buộc kiểm tra phiên đăng nhập trước RBAC ở mọi controller; bỏ fallback `CUSTOMER_DEMO_PHONE`; kiểm tra `isImpersonating()` ở `stopImpersonate()`; khóa `resetDemo` bằng quyền `adm_staff` + `POST` + cờ `APP_DEMO_MODE`.

#### #2. `[SỬA]` Bắt buộc mật khẩu đăng nhập chuẩn & sửa hỏng 3 tầng trang `rbac.php`
* **Đối tượng:** `0. Khách vãng lai` · `4. Admin (M9)` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `index.php` cho bypass mật khẩu khi bỏ trống password; chọn nhanh PH bị `unset($_SESSION['user'])` nên luôn rơi về `0987654001`; `AdminController::rbac()` sai cột `gia_tri_cau_hinh` + cú pháp MySQL-only `ON DUPLICATE KEY UPDATE`; `rbac.php` sai 3 tên cột bảng `vai_tro`.
* **Đề xuất cải thiện & Lý do:** Bắt buộc mật khẩu ở luồng đăng nhập chuẩn; tách chọn nhanh sang endpoint/cờ `APP_DEMO_MODE` kèm set đủ `$_SESSION['user']`; dùng `upsertSetting('enforce_rbac')` tương thích MySQL/SQLite, đọc thật `enforce_rbac` và sửa đúng cột bảng `vai_tro`.

#### #3. `[SỬA]` Vá các màn hình hỏng trong `account.php` & chốt `pay_invoice`
* **Đối tượng:** `1. Phụ huynh` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `account.php` Tab Đặt lịch gửi sai tên field (`patient_id/date/time` vs `child_id/booking_date/slot_time`), Tab Viện phí gạch nợ 1-click bỏ qua QR; `payments.php` hardcode ngân hàng `MB`; `CustomerController::pay_invoice` cho truyền `method` tự do & `InvoiceModel::pay` không chặn HĐ `refunded`.
* **Đề xuất cải thiện & Lý do:** Đồng nhất 1 luồng giao diện (sửa field + dùng `booking_slots`, bắt buộc mở modal VietQR đọc động `vietqr_bank`/`vietqr_enabled`); khóa cứng `method='vietqr'` phía khách và chỉ cho thanh toán từ đúng trạng thái `CHO_THANH_TOAN` (ghi chú nâng cấp đối soát Webhook/Thu ngân sau).

#### #4. `[SỬA]` Khóa sửa thuốc sau cấp phát, duyệt hoàn chênh lệch, sửa cộng đúp vật tư & đồng bộ hủy đơn 2B
* **Đối tượng:** `2A. Thu ngân` · `2B. Quầy Dược` · `4. Admin (M8)` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `InvoiceModel::updatePaidMedications()` cho sửa thuốc kể cả khi đã `DA_CAP_PHAT` và tự giảm thẳng tiền không qua Admin; `setMedications`/`updatePaidMedications` cộng đúp `supply_fee` 2 lần; `decideRefundRequest` duyệt hoàn đủ không hủy đơn `CHO_CAP_PHAT`; `don_thuoc_dien_tu` thiếu ENUM `DA_HUY`.
* **Đề xuất cải thiện & Lý do:** Khóa cứng sửa thuốc khi `hasDispensedByInvoice()` = true; giảm tiền trên HĐ đã thu trước phát buộc sinh `CHO_DUYET_HOAN` gửi `M8`; sửa công thức dùng `service_only_fee + supply_fee`; duyệt hoàn đủ trong DB transaction tự hủy đơn `2B` & bổ sung ENUM `DA_HUY`.

#### #5. `[SỬA]` Chặn tự sinh hóa đơn trùng ở `invoice_for_patient`
* **Đối tượng:** `2A. Thu ngân` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `StaffController::invoice_for_patient()` chỉ tìm HĐ `pending`/`cancel_pending` theo `phone`; bấm *"Đã thu / In"* trên ca đã thanh toán sẽ tự gọi `InvoiceModel::create()` tạo thêm HĐ mới chưa thu.
* **Đề xuất cải thiện & Lý do:** Tìm HĐ theo `emr_id` / `patient_id` (ưu tiên `pending`, nếu đã `paid` thì trả về chính HĐ `paid` để xem/in thay vì tạo mới).

#### #6. `[SỬA]` Chặn xuất bán lô thuốc hết hạn FEFO & bọc giao dịch nguyên tử khi cấp phát
* **Đối tượng:** `2B. Quầy Dược` · `3. Bác sĩ` · `4. Admin (M5)` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `MedicationModel::dispense()` không lọc `han_su_dung_fefo >= CURRENT_DATE` (lô hết hạn bị xuất đầu tiên!) và không có transaction; `DispensingModel::dispenseAll()` không kiểm tra HĐ `DA_THANH_TOAN`; dữ liệu mẫu `database.sql` mâu thuẫn (`PRES-2026-002` `CHO_CAP_PHAT` nhưng `INV-2026-002` `CHO_THANH_TOAN`).
* **Đề xuất cải thiện & Lý do:** Loại lô quá hạn khỏi tồn khả dụng ở cả BS & 2B; `dispenseAll()` xác minh đồng thời đơn `CHO_CAP_PHAT` + HĐ `DA_THANH_TOAN`, pre-check đủ tồn mọi món và trừ kho trong `BEGIN TRANSACTION ... COMMIT`; sửa seed mâu thuẫn.

#### #7. `[SỬA]` Bắt buộc nhập Số lô + Hạn sử dụng khi nhập bổ sung tại quầy
* **Đối tượng:** `2B. Quầy Dược` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `StaffController::restock_medication()` + `MedicationModel::restock()` chỉ có nút `+20` tự sinh số lô ảo `LOT-ymdHi` và HSD cứng `+240 days`, làm lệch dữ liệu lô FEFO với Admin `M5`.
* **Đề xuất cải thiện & Lý do:** Đổi sang modal **bắt buộc nhập Số lượng (>0), Số lô NSX và Hạn sử dụng (> hôm nay)**, ghi chuẩn vào `kho_duoc_so_lo_han_dung` đồng bộ với `M5` (giữ xuất hủy lô tập trung tại Admin).

#### #8. `[SỬA]` Khóa chỉnh sửa/chốt đè bệnh án EMR đã hoàn tất
* **Đối tượng:** `3. Bác sĩ` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `DoctorController::finishExamination()` cho phép chốt lại ca đã `co_khoa_benh_an = 1`, gây tạo hóa đơn thứ 2 trùng và xóa/đảo ngược trạng thái đơn thuốc đã `DA_CAP_PHAT` tại `2B`.
* **Đề xuất cải thiện & Lý do:** Chuyển EMR đã `co_khoa_benh_an = 1` (hoặc đã có HĐ `DA_THANH_TOAN` / đơn `DA_CAP_PHAT`) sang chế độ chỉ đọc; nếu sửa nháp về 0 thuốc thì hủy đơn chờ thanh toán tương ứng.

#### #9. `[SỬA]` Vá 3 lỗi phá vỡ chốt chặn CLS liên phòng (`PK202`)
* **Đối tượng:** `3. Bác sĩ` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** `orderServices()` reset `$clsItems = []` làm mất kết quả đã trả; `saveClsResult()` duyệt cả ô trống tự chốt `done`; lưu tên phòng tự do thay vì mã buồng (`PK101`/`PK202`) làm sai `$isLocal` và lọc `clsQueue?room=...` luôn rỗng.
* **Đề xuất cải thiện & Lý do:** Giữ nguyên mục `done` trong `orderServices()`; `saveClsResult()` chỉ chốt `done` mục có kết quả thực tế; lưu `ma_buong_thuc_hien` theo mã buồng chuẩn; disable nút Chốt ca khi còn CLS `waiting`.

#### #10. `[THÊM / SỬA]` Kiểm tra tồn kho/CDSS ở PHP khi kê đơn & vá Fatal Error tại Admin `M2`
* **Đối tượng:** `3. Bác sĩ` · `4. Admin (M2)` · **Ưu tiên:** `P0`
* **Hiện trạng trong code `duan1`:** Kê đơn chỉ cảnh báo mềm JS đúng cặp Penicillin/Amox, không kiểm tra tồn kho/HSD hay trùng hoạt chất ở PHP, không chặn thuốc thiếu `med_id`; `AdminController::schedules()` gọi hàm `AppointmentModel::updateStatus()` không tồn tại (Fatal Error) và giữ nút Xác nhận thừa.
* **Đề xuất cải thiện & Lý do:** Kiểm tra tồn khả dụng (lô còn hạn) + CDSS dị ứng/trùng hoạt chất ở cả JS & PHP (bắt buộc nhập lý do vượt cảnh báo); ở Admin `M2` **xóa nhánh `confirm_appt` thừa** (trả về `2A`) và sửa `cancel_appt` thành **Hủy can thiệp ngoại lệ có lý do** qua `AppointmentModel::cancel()`.

---

### 3.3. Nhóm P1 — Đứt gãy vận hành cốt lõi & nghiệp vụ mới cần bổ sung (Ưu tiên cao)

#### #11. `[SỬA]` Lưu thật yêu cầu CSKH & hoàn thiện `guest_booking`
* **Đối tượng:** `0. Khách vãng lai` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `HomeController::contact_submit()` chỉ trả JSON giả lập không ghi DB; `guest_booking()` làm rơi `child_weight`, dùng `LIKE` tìm SĐT, không chặn TK bị khóa/BS `off`, tự đẩy EMR nháp lên BS trước khi check-in và âm thầm đổi slot khi kín.
* **Đề xuất cải thiện & Lý do:** Lưu thật liên hệ CSKH vào DB kèm `subject` + thông báo `2A/Admin`; `guest_booking()` so khớp `=`, chặn TK khóa/BS `off`, lưu đủ `child_weight`, chỉ tạo EMR khi `2A` check-in và báo rõ thông tin TK/giờ thay thế.

#### #12. `[SỬA]` Hợp nhất Tìm/lọc Bác sĩ & Quản lý Lịch hẹn
* **Đối tượng:** `0. Khách vãng lai` · `1. Phụ huynh` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `home-doctors.php` (có lọc JS có dấu) bị mồ côi khỏi navbar trỏ sang `home/doctors.php` (không lọc, gộp sai BS `off`); `home-appointments.php` (có 3 tab lọc) bị menu trỏ sang `account.php` (bảng phẳng); modal dời giờ hardcode 11 mốc 30 phút; cho phép PH hủy/dời sau `checked_in`.
* **Đề xuất cải thiện & Lý do:** Dùng 1 trang Đội ngũ BS chung có tìm không dấu + dropdown chuyên khoa + đủ 3 trạng thái; điều hướng menu Lịch hẹn vào luồng 3 tab + dời giờ theo `booking_slots` + chặn PH tự hủy/dời sau `DA_CHECK_IN`.

#### #13. `[SỬA / XÓA]` Gộp tính liều hạ sốt vào chat KidBot AI & xóa Lịch sử chat KidBot
* **Đối tượng:** `0. Khách vãng lai` · `1. Phụ huynh` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `partials/ai_widget.php` tách Tab 2 tính liều rời (chưa có trần liều tối đa & cảnh báo Ibuprofen < 6 tháng); KidBot đặt lịch chưa chặn ngày/giờ quá khứ, giờ nghỉ trưa, BS `off`; `account.php` hỏng Tab 8 lịch sử chat (`cust_` vs `content`).
* **Đề xuất cải thiện & Lý do:** **Xóa** Tab 2 tính liều rời và tích hợp tính liều an toàn (có trần liều + chống chỉ định < 6 tháng) trực tiếp vào hội thoại **Trợ lý KidBot AI**; **xóa** tính năng lưu/hiển thị/xóa lịch sử chat (chỉ chat theo phiên); chuẩn hóa validate ngày/giờ/BS khi đặt lịch AI theo `settings`.

#### #14. `[SỬA / THÊM]` Phân quyền lại Sổ tiêm chủng (Chính thức tại Phòng khám vs Tự khai báo phía PH)
* **Đối tượng:** `1. Phụ huynh` · `3. Bác sĩ` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** Hiện chỉ có `CustomerController::add_vaccine()` và ghi cứng `noi_tiem = 'Phòng khám KidCare'`, `trang_thai = 'DA_TIEM'`; Bác sĩ & Nhân viên không có màn ghi nhận mũi tiêm.
* **Đề xuất cải thiện & Lý do:** **Thêm** thao tác ghi nhận mũi tiêm chính thức (`DA_TIEM` tại KidCare) tại Bước 1 Bác sĩ (`patient_info.php`); **sửa** `add_vaccine()` phía Phụ huynh chỉ cho thêm mũi ngoài viện gắn nhãn `TU_KHAI_BAO` kèm nơi tiêm, không được sửa/tạo mũi xác nhận của phòng khám.

#### #15. `[SỬA]` Chi tiết hóa Đánh giá gắn ca khám hoàn tất & chuẩn hóa Khiếu nại
* **Đối tượng:** `1. Phụ huynh` · `4. Admin (M8)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `CustomerController::submit_feedback()` cho gửi đánh giá tự do bất kỳ BS nào (dễ spam); `submit_complaint()` nhận `$_POST['phone']` từ client; badge trạng thái hiển thị tiếng Anh (`new/processing/resolved`).
* **Đề xuất cải thiện & Lý do:** Bắt buộc chọn **ca khám đã `HOAN_TAT`** (1 ca / 1 đánh giá sao 1–5 + nhận xét) → gửi `CHO_DUYET` sang `M8` → hiển thị công khai & phản hồi phòng khám; khóa cứng `phone` theo session, tự lấy `invoice_amount` và Việt hóa trạng thái.

#### #16. `[SỬA / THÊM]` Tách 2 lớp trạng thái Bác sĩ & mở rộng 5 tiêu chí tra cứu hồ sơ 2A
* **Đối tượng:** `2A. Lễ tân` · `3. Bác sĩ` · `4. Admin (M3)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `DoctorModel::setStatus($id, 'off')` khi `2A` tắt trạng thái BS lại khóa luôn `nguoi_dung.trang_thai_hoat_dong = 0`; tra cứu quầy `2A` chỉ hỗ trợ SĐT hoặc Tên bé.
* **Đề xuất cải thiện & Lý do:** Sửa `setStatus()` chỉ cập nhật `ho_so_bac_si.trang_thai_realtime` (chỉ Admin `M3` được khóa/mở tài khoản `nguoi_dung`); thêm nút BS tự báo tạm nghỉ ca; mở rộng 1 ô tìm không dấu ở `2A` theo **SĐT, Tên bé, Mã bé `PID`, Mã hẹn `BOOK`, Tên phụ huynh** + hiển thị **Ngày sinh**.

#### #17. `[THÊM]` Kiểm tra trùng hồ sơ trước khi đăng ký & Gọi lại / Xử lý bệnh nhân vắng mặt
* **Đối tượng:** `2A. Lễ tân` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `PatientModel::create()` chưa cảnh báo trùng khi đăng ký mới tại quầy (dễ tạo 2 hồ sơ cho 1 bé); `QueueModel` chưa có thao tác gọi lại lượt hoặc đánh dấu bệnh nhân vắng mặt (lùi lượt / hủy lượt quá giờ).
* **Đề xuất cải thiện & Lý do:** Thêm kiểm tra trùng theo `SĐT + Tên bé + Ngày sinh` trước khi lưu hồ sơ mới; bổ sung nút **Gọi lại số** và **Đánh dấu vắng mặt** (lùi cuối lượt hoặc chuyển `cancelled` kèm lý do) trên màn hình Hàng đợi `2A`.

#### #18. `[SỬA / THÊM]` Đồng bộ Sidebar/UI 2A vs 2B & vá lỗi Dashboard, Check-in, Billing, Dispensing
* **Đối tượng:** `2A. Lễ tân & Thu ngân` · `2B. Quầy Dược` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** Sidebar thiếu `Thu ngân (billing)` & `Hàng đợi`; Dashboard `2A` lộ nút cho `2B`, tiền mặt luôn = `0đ` (so `'cash'` vs `'Tiền mặt'`), lịch hẹn chưa check-in rỗng (`'pending'` vs `'waiting'`); popup thanh toán `reception.php` đọc sai key `services_detail`; `appointment_checkin()` không gọi `QueueModel::checkIn()`; `dispensing.php` chỉ hiện 1/3 tab; `billing.php` thiếu In/QR/tìm kiếm.
* **Đề xuất cải thiện & Lý do:** Đưa `billing` lên sidebar kèm badge; ẩn khối UI theo `hasPermission()`; sửa lọc doanh thu Tiền mặt hôm nay & lịch `waiting`; sửa key `services/medications` ở `reception.php`; nối `appointment_checkin()` với `QueueModel::checkIn()` + lưu `ma_phieu_hen_id`; hiển thị đủ 3 tab ở `dispensing.php` và bổ sung In/VietQR/tìm kiếm trên `billing.php`.

#### #19. `[THÊM]` Quy trình xử lý cấp nhầm, hủy cấp phát & trả thuốc (qua duyệt Admin)
* **Đối tượng:** `2B. Quầy Dược` · `4. Admin (M8)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** Code hiện chưa có luồng xử lý khi Quầy Dược phát hiện cấp nhầm thuốc hoặc phụ huynh trả thuốc sau khi đã bấm `DA_CAP_PHAT`.
* **Đề xuất cải thiện & Lý do:** Bổ sung nút **Lập phiếu cấp nhầm / trả thuốc** tại `2B` (ghi rõ thuốc, số lượng, lý do) gửi sang **Admin `M8`** phê duyệt kèm chọn xử lý tồn kho (**nhập trả lô nguyên vẹn** hoặc **xuất hủy kho** ghi nhật ký `nhat_ky_xuat_huy_kho`).

#### #20. `[SỬA]` Chặn rò rỉ cảnh báo thiếu thuốc nội bộ sang hộp thư Phụ huynh
* **Đối tượng:** `2B. Quầy Dược` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `StaffController::medication_shortage()` không truyền `phone` nên `NotificationModel::create()` tự gán `getActiveCustomerPhone()`, đẩy cảnh báo kho sang Phụ huynh và bỏ sót Bác sĩ.
* **Đề xuất cải thiện & Lý do:** Cho phép `phone = NULL` với thông báo nội bộ, phát đủ cho cả `ADMIN` và `BAC_SI`, và bổ sung chuông/banner đọc thông báo nội bộ cho 2 vai trò này.

#### #21. `[SỬA]` Chuyển AI Scribe sang cơ chế Push-to-Talk + Gõ nhanh duyệt nháp
* **Đối tượng:** `3. Bác sĩ` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `ai_scribe.js` bật thu âm liên tục `continuous = true` dễ lẫn tiếng trẻ khóc/phụ huynh; Bước 3 thiếu `fuzzy_search.js` làm mất khớp tiếng Việt; nhập nhanh `aiQuickNoteInput` không gọi `saveState()`; nút mô phỏng CLS nằm lẫn trong luồng khám.
* **Đề xuất cải thiện & Lý do:** Chuyển sang **Đọc tóm tắt có chọn lọc (Push-to-Talk)** + ô gõ nhanh lâm sàng, bắt buộc BS duyệt/chọn áp dụng từ bản nháp; nạp `fuzzy_search.js` & lưu state xuyên bước; bổ sung gọi `OpenAIClient` tùy chọn (fallback rule-based); tách nút mô phỏng CLS sang khu vực Demo/Test.

#### #22. `[SỬA]` Đồng bộ `buong_kham`, trạng thái `DANG_KHAM`, lịch tái khám & Smart Dosing
* **Đối tượng:** `3. Bác sĩ` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `syncDoctorStatus`/`releaseRoom` không cập nhật bảng `buong_kham`; `getAppointments()` & `ordered_services` lấy lẫn ca/dịch vụ cũ; mặc định `follow_up` là *"Tái khám sau 3 ngày"* và gộp kênh vào `WEB_ONLINE`; đơn mẫu/AI Scribe bỏ qua Smart Dosing.
* **Đề xuất cải thiện & Lý do:** Đồng bộ cập nhật `buong_kham`; tự chuyển `CHO_KHAM → DANG_KHAM` khi mở ca; lọc danh sách ca & dịch vụ theo ngày/EMR hiện tại; mặc định `follow_up = "Không hẹn tái khám"`, tách kênh tái khám riêng; áp Smart Dosing + trần liều tối đa cho cả đơn mẫu & kiểm tra tồn kho vật tư.

#### #23. `[SỬA]` Vá 4 lỗi tính toán số liệu Dashboard & Báo cáo CSV
* **Đối tượng:** `4. Admin (M1)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `dashboard.php` đọc sai `$ma['name']` (key thật `med_name`); `buildOverviewExtras()` đọc `$inv['created_at']` (key thật `created_at_iso`) làm cộng dồn HĐ cũ vào Hôm nay và lọc `status === 'completed'` (thật là `'done'`) làm cột BS đã khám = 0; `getDashboardReport()` không trừ `refund_amount` ở tổng 3 nguồn và nhiều bảng bỏ qua khoảng ngày `from..to`.
* **Đề xuất cải thiện & Lý do:** Sửa đúng key `med_name`, `created_at_iso`, `status === 'done'`, loại EMR nháp, dùng `low_stock_threshold`; trừ `refund_amount` đồng nhất ở mọi KPI và áp chung bộ lọc `from_date..to_date` cho toàn bộ bảng thống kê & file CSV.

#### #24. `[SỬA / THÊM]` Liên kết Ma trận Ca trực với slot đặt lịch & chuẩn hóa quản lý Nhân sự
* **Đối tượng:** `4. Admin (M3)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `ca_truc_tuan_mau` đứng cô lập (không ràng buộc slot), bảng `lich_lam_viec_bac_si` là bảng chết; phân biệt Lễ tân vs Dược sĩ bằng dò chữ `"dược"` trong `specialty`; thiếu tìm kiếm/lọc vai trò & không render `$lockedDoctorAlerts`.
* **Đề xuất cải thiện & Lý do:** Nối `ca_truc_tuan_mau` vào `getTimeSlots()`/`isSlotTaken()` (quy hoạch bỏ bảng chết); thay dò chuỗi bằng dropdown 4 vai trò nội bộ (`ADMIN/BAC_SI/LE_TAN/DUOC_SI`); bổ sung tìm kiếm, lọc vai trò và hiển thị cảnh báo khóa BS.

#### #25. `[THÊM / SỬA]` Báo lỗi trung thực ở `M4`, quản trị định mức `dich_vu_vat_tu` ở `M6`, thêm tìm kiếm & đồng bộ cấu hình `M9`
* **Đối tượng:** `4. Admin (M4, M6, M7, M9)` · **Ưu tiên:** `P1`
* **Hiện trạng trong code `duan1`:** `M4` báo thành công giả khi DB chặn xóa bé/trùng SĐT và thiếu nút Sửa bé; `M6` chưa có UI cấu hình `dich_vu_vat_tu` và Đơn mẫu chỉ nhập được 1 thuốc; `M2/M3/M6/M7/M8` thiếu tìm kiếm; `M9` không kiểm tra `vietqr_enabled`/`zns_enabled`, thiếu ô sửa giờ khám/`max_per_slot`.
* **Đề xuất cải thiện & Lý do:** Kiểm tra kết quả DB thật ở `M4` + thêm nút Sửa bé + đồng bộ `ma_phu_huynh_nguoi_dung_id`; thêm UI định mức Dịch vụ–Vật tư & Đơn mẫu nhiều thuốc ở `M6`; bổ sung tìm kiếm cho `M2/M3/M6/M7/M8`; sửa `M9` hiển thị rõ SMS/ZNS mô phỏng nội bộ, thêm ô giờ khám/`max_per_slot` đọc vào hàm sinh slot.

---

### 3.4. Nhóm P2 — Nâng cao trải nghiệm, tối ưu schema & dọn mã thừa

#### #26. `[THÊM / SỬA]` Hoàn thiện tiện ích hồ sơ Phụ huynh & chống double-encoding
* **Đối tượng:** `1. Phụ huynh` · **Ưu tiên:** `P2`
* **Hiện trạng trong code `duan1`:** Chưa có đổi mật khẩu, chưa lọc Lịch sử khám theo từng bé, chưa sửa được `dob/gender`/xóa dị ứng bé, chưa sửa/xóa mũi `Tự khai báo`; `aiReplyRuleBased`/`guest_ai_chat` gọi `htmlspecialchars()` trước khi lưu.
* **Đề xuất cải thiện & Lý do:** Bổ sung đổi mật khẩu, lọc lịch sử khám theo bé, sửa đầy đủ hồ sơ bé & mũi tiêm tự khai báo; bỏ `htmlspecialchars()` trước khi lưu/xử lý dữ liệu (chỉ escape khi render HTML).

#### #27. `[SỬA / XÓA]` Gỡ nút chốt khám ở quầy & thống nhất công thức ước lượng giờ chờ
* **Đối tượng:** `2A. Lễ tân` · **Ưu tiên:** `P2`
* **Hiện trạng trong code `duan1`:** `queue.php` có nút *"Hoàn tất"* (`queue_complete`) chốt EMR thay Bác sĩ; `enrichQueueWithEstimates()` không tính `priority` và chưa lọc `hang_doi_kham_benh` theo ngày hôm nay.
* **Đề xuất cải thiện & Lý do:** Gỡ `queue_complete` khỏi UI quầy để chỉ Bác sĩ chốt EMR; lọc hàng đợi theo `ngay_hang_doi = hôm nay` và thống nhất công thức `estimated_time` có tính độ ưu tiên.

#### #28. `[SỬA / THÊM]` Nối `KidCareSearch` bỏ dấu & tự lưu sinh hiệu Bước 1
* **Đối tượng:** `3. Bác sĩ` · **Ưu tiên:** `P2`
* **Hiện trạng trong code `duan1`:** Ô tìm dịch vụ (Bước 2) và tìm thuốc (Bước 3) dùng `.includes()` phân biệt dấu tiếng Việt dù đã có `fuzzy_search.js`; Bước 1 thiếu ô `nhip_tho` và dễ mất dữ liệu nếu bấm link chuyển Bước 2 mà chưa bấm Lưu.
* **Đề xuất cải thiện & Lý do:** Nối ô tìm dịch vụ & thuốc với `KidCareSearch.scoreItem()` hỗ trợ không dấu; thêm ô `nhip_tho` và nút *"Lưu & Sang Bước 2"* (POST).

#### #29. `[THÊM / SỬA]` Sửa danh mục thuốc, cập nhật điểm sao BS & chuẩn hóa Schema SQLite/MySQL
* **Đối tượng:** `4. Admin (M5, M8)` · Schema · **Ưu tiên:** `P2`
* **Hiện trạng trong code `duan1`:** `pharmacy.php` thiếu nút Sửa thông tin thuốc/Ngưng lưu hành & thiếu cột `gia_nhap`/`ngay_nhap_lo`; `M8` duyệt đánh giá chưa tính lại `diem_danh_gia_sao` của BS; `hang_doi_kham_benh` chỉ unique `so_thu_tu` toàn bảng; SQLite dùng `CURRENT_TIMESTAMP` UTC lệch +7.
* **Đề xuất cải thiện & Lý do:** Thêm Sửa/Ngưng lưu hành thuốc + cột giá nhập/ngày nhập lô; tự tính lại `diem_danh_gia_sao` khi duyệt/ẩn đánh giá; đổi `UNIQUE(ngay_hang_doi, so_thu_tu)` và truyền timestamp chuẩn múi giờ +7 từ PHP.

#### #30. `[XÓA]` Dọn các file view, route & mã thừa (dead code)
* **Đối tượng:** Toàn hệ thống · **Ưu tiên:** `P2`
* **Hiện trạng trong code `duan1`:** Còn 3 view không được render (`views/home/customer_home.php`, `views/customer/dashboard.php`, `views/doctor/examination.php`), nhánh `supply` trùng trong `AdminController::services()`, các alias/endpoint mồ côi (`transferToLab`, `simulateLabResult`, `clearActiveConsultation`, `invoice_add_service` chưa nối UI).
* **Đề xuất cải thiện & Lý do:** Xóa sạch các view/hàm thừa không sử dụng để giảm nhiễu bảo trì; thống nhất hoặc dọn các endpoint mồ côi không nối UI; gộp nhật ký phân quyền trùng giữa `M3` & `M9`.
