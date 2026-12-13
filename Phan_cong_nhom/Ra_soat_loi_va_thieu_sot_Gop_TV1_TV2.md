# RÀ SOÁT LỖI NỘI TẠI, BẤT NHẤT & THIẾU SÓT TRONG TÀI LIỆU GỘP TV1 + TV2

> **LƯU Ý PHÊ DUYỆT (R2):** Đây là **tệp rà soát tách riêng** để nhóm/người dùng xem xét và phê duyệt phương án chỉnh sửa. **Tệp gốc `Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt` được giữ nguyên trạng, không chỉnh sửa.**
>
> - **Tài liệu được rà soát:** `D:\Code\Dự án 1\Phan_cong_nhom\Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt` (dòng 1–1211).

---

## 1. LỖI XUNG ĐỘT & MÂU THUẪN TRỰC TIẾP TRONG ĐẶC TẢ

### 1.1. `Form KH-03` cho đăng nhập bằng `Tên đăng nhập` nhưng `Form KH-01` không tạo trường này
- **Vị trí:**
  - `Phần III — Luồng KH-2` (dòng 453) & `Form KH-03` (dòng 536): Ghi trường đăng nhập là `SĐT / Tên đăng nhập / Email (*)`.
  - `Phần III — Luồng KH-1 / Form KH-01` (dòng 372, 421–427): Đăng ký tài khoản Phụ huynh chỉ gồm `Họ tên phụ huynh (*)`, `Số điện thoại (*)`, `Email (Tùy chọn)`, `Mật khẩu (*) & Nhập lại (*)`, `Thông tin bé ban đầu (Tùy chọn)`.
- **Vấn đề:** Không có trường `Tên đăng nhập` lúc đăng ký và cũng không quy định cơ chế tự sinh `Tên đăng nhập`. Nếu giữ nguyên khi thiết kế DB/Auth sẽ dư một phương thức đăng nhập không có dữ liệu đầu vào (hoặc phải bỏ chữ `Tên đăng nhập` ở `Form KH-03`).

### 1.2. Mục lục & Phần V.B chỉ gom `4` hạng mục `[ĐỀ XUẤT]`, bỏ sót nhiều tag `[Đề xuất]` rải rác và mâu thuẫn tính năng `Tái khám`
- **Vị trí:**
  - `Mục lục` (dòng 23) & `Phần V.B` (dòng 1194–1207): Tiêu đề khẳng định tổng hợp `4 HẠNG MỤC [ĐỀ XUẤT] MỞ RỘNG CÒN LẠI`.
  - Các tag `[Đề xuất]` rải rác chưa được thống kê/chốt trong Phần V.B:
    1. `Phần II — Quy ước 5` (dòng 238) & `Phần IV — Luồng LT-3 / Form LT-08` (dòng 1015): `Số định danh cá nhân [Đề xuất]`.
    3. `Phần IV — Luồng LT-1 / Form LT-02` (dòng 823, 824): `Ghi chú nội bộ [Đề xuất]`, `Lý do đổi lịch [Đề xuất]`.
    4. `Phần IV — Luồng LT-2 / Chức năng phụ` (dòng 894): `gợi ý bác sĩ đã khám lần trước [Đề xuất]`.
    5. `Phần IV — Luồng LT-3 / Form LT-09` (dòng 1028): `Tên & SĐT người đưa đi nếu khác [Đề xuất]`.
    6. `Phần IV — Luồng LT-5 / Chức năng phụ` (dòng 1155): `màn hình tivi hiện tên gọi ở sảnh [Đề xuất]`.
    *(Chỉ riêng `tạo tài khoản phụ huynh tại quầy [Đề xuất]` ở `LT-4` dòng 1051, 1088, 1098 là có mặt trong Phần V.B mục 3 dòng 1203–1205).*
- **Mâu thuẫn nghiệp vụ tại `LT-2` (dòng 894):**
  - `LT-2` gắn tag `[Đề xuất]` cho `gợi ý bác sĩ đã khám lần trước [Đề xuất]` ở mục Chức năng phụ (dòng 894), **trái ngược hoàn toàn** với:
    - `Phần II — Quy ước 6` (dòng 270–271): Đã chốt cứng `3. Tái khám` là 1 trong 3 loại lịch chuẩn, hệ thống **tự gợi ý bác sĩ đã khám cũ**.
    - `Phần III — Luồng KH-2` (dòng 479–480) & `Form KH-05` (dòng 566–567): Đã là tính năng chính thức (`tự gợi ý BS cũ`).
    - Chính `Form LT-06` trong `LT-2` (dòng 912): Đã ghi `Tái khám -> chọn lần khám trước, tự gợi ý bác sĩ cũ` (không còn là đề xuất).

### 1.3. Khẳng định `Form KH-04` và `Form LT-08` "Đồng bộ 1-1" nhưng cấu trúc trường và chế độ bị lệch
- **Vị trí khẳng định đồng bộ 1-1:** `Phần I.3` (dòng 101, 120), `Phần II — Quy ước 5` (dòng 229), `Phần III — Luồng KH-2` (dòng 519, 540), `Phần IV — Luồng LT-3` (dòng 1010).
- **Các điểm lệch thực tế:**
  1. `Form LT-08` có thêm `Số định danh cá nhân [Đề xuất]` (`Quy ước 5` dòng 237–238; `LT-3` dòng 1015), trong khi `Form KH-04` (dòng 540–557) không có trường này.
  2. `Form KH-04` (dòng 555–556) có khối hiển thị chỉ đọc `Chỉ số từ lần khám gần nhất: Cân nặng (kg), Chiều cao (cm)`, trong khi `Form LT-08` (dòng 1015–1016) không hiển thị khối này.
  3. `Form LT-08` tại `LT-4` (dòng 1097–1099) bổ sung 3 chế độ (`Tạo mới / Sửa / Thêm bé mới`), checkbox `"Tạo tài khoản cho phụ huynh" [Đề xuất]` và 3 nút thao tác (`Lưu / Lưu & Tiếp nhận ngay / Lưu & Đặt lịch`), khác với `Form KH-04` (dòng 540, 557).

### 1.4. Mâu thuẫn về 3 Loại lịch hẹn, ràng buộc `Tái khám` và danh mục `Kênh đặt`
- **Khách vãng lai (`KH-1`) vs Quy ước 6:**
  - `Phần II — Quy ước 6` (dòng 263–271) khẳng định `3 Loại lịch hẹn (*) áp dụng đồng nhất cho cả Online (TV1) và Đặt hộ (TV2)`, nhưng `Luồng KH-1` (dòng 380) & `Form KH-02` (dòng 432–433) chỉ cho chọn 2 loại (`Khám thường / Đích danh BS`), không có `Tái khám`.
- **`Form LT-06` thiếu điều kiện ẩn/chặn `Tái khám`:**
  - `Luồng KH-2` (dòng 479–480) quy định rõ `Tái khám -> chỉ hiện khi bé có lịch sử khám`.
  - `Form LT-06` (dòng 904–912) đặt `Tái khám` trong nhóm thông tin bắt buộc nhập nhanh mà không nêu quy tắc ẩn/khóa nếu khách chưa từng có hồ sơ hoặc chưa từng khám lần nào.
- **Thiếu giá trị `Kênh đặt` cho `Lịch Tái khám do Bác sĩ hẹn`:**
  - `Quy ước 8` (dòng 324) và `Luồng KH-3` (dòng 596, 628) có loại `Lịch Tái khám do Bác sĩ hẹn` tự đồng bộ lên TV1/TV2.
  - Tuy nhiên danh mục giá trị chuẩn của trường `Kênh đặt [Tự động]` tại `Phần II — Quy ước 6` (dòng 272–274) chỉ có 5 giá trị: `Website - Đặt nhanh (Vãng lai) | Cổng Phụ huynh (Online) | KidBot AI | Điện thoại | Tại quầy` — **thiếu giá trị cho lịch do Bác sĩ tạo** (VD: `Bác sĩ hẹn tái khám` / `Phòng khám`).

---

## 2. BẤT NHẤT VỀ PHÂN TÁCH FORM, TRANG VÀ THUẬT NGỮ

### 2.1. Chức năng `Xem danh sách khách hàng` ở `LT-2` không có Form / Trang tương ứng
- **Vị trí:** `Phần IV — Luồng LT-2 / 2. Chức năng chính` (dòng 885–886).
- **Vấn đề:** Mô tả một bảng phân trang riêng (`STT, Tên bé, Ngày sinh, Giới tính, Người giám hộ, SĐT, Số lần khám, Lần khám cuối`), nhưng mục `4. Form & Thông tin chi tiết trong Luồng LT-2` (dòng 897–921) chỉ có `Form LT-05` (thanh tìm kiếm) và `Form LT-06` (tạo mới lịch hẹn hộ); bảng danh sách 6 trang chính ở `Phần I.2` (dòng 70–88) cũng không có trang "Quản lý khách hàng / Bệnh nhi".

### 2.2. Chồng lấn phạm vi `[CHỜ KHÁM]` tại `LT-1` và cách tổ chức `Form LT-10`, `Form LT-05`, `Form LT-11`
- **`LT-1` lấn sang phạm vi `LT-5`:** `Luồng LT-1` (dòng 761–762) mô tả ngoại lệ hủy lượt cho ca hôm nay đang ở `[CHỜ KHÁM]` (khóa đổi giờ, chuyển `[ĐÃ HỦY LƯỢT]`, ẩn bên BS), trong khi lịch ở `[CHỜ KHÁM]` đã chuyển sang bảng Danh sách khám hôm nay của `LT-5` (dòng 1127–1130, 1150–1151, 1166–1169), còn `LT-1` chỉ quản lý bảng Danh sách Lịch hẹn trước tiếp nhận (dòng 746–748).
- **`Form LT-10` gộp sub-components khác chuẩn các luồng khác:** `Phần I.3` (dòng 122–123) và `LT-5` (dòng 1158–1169) gộp 3 thành phần UI (`Bảng Danh sách khám hôm nay + Hộp Chuyển BS/Phòng + Hộp Hủy lượt`) vào chung một mã `Form LT-10`, khác với cách tách thành các mã Form riêng biệt ở `LT-1` (`LT-01..LT-04`) và `LT-3` (`LT-05, LT-07, LT-08, LT-09`).
- **`Form LT-05` dùng chung 1 mã cho 2 cấu trúc dữ liệu khác nhau:** Tại `LT-2` (dòng 898–901), `Form LT-05` trả về **hồ sơ bé + lịch sử khám** kèm nút `Xem / Chọn đặt lịch / Tạo hồ sơ mới`; tại `LT-3` (dòng 1001–1005), `Form LT-05` lại trả về **lịch hẹn hôm nay** kèm `Giờ hẹn, Sớm/trễ mấy phút, Cột Trạng thái, Cờ ghi chú mới`.
- **Thứ tự đánh mã Form trong `Phần I.3`:** Bảng nhóm TV2 (dòng 111–123) xếp `Form LT-11` lên đầu danh sách trước `Form LT-01`..`Form LT-10`.

### 2.3. Tên gọi Trang 2, Trang 3 và cách đánh số chức năng chưa thống nhất
- **Tên Trang 2:** `Phần I.2` (dòng 76) đặt tên `Danh sách khám`; `Phần I.1` (dòng 55), `Quy ước 2` (dòng 163, 180), `LT-1` (dòng 748, 787), `LT-3` (dòng 931, 975, 982, 1001) gọi là `Danh sách Tiếp nhận & Hàng đợi (ngày) hôm nay` / `DS Tiếp nhận hôm nay`; còn `LT-2` (dòng 870), `LT-4` (dòng 1083), `LT-5` (dòng 1105, 1135, 1158) gọi là `Danh sách khám (hôm nay)`.
- **Tên Trang 3:** `Phần I.2` (dòng 79) đặt tên `Quản lý lịch hẹn`; `Phần I.1` (dòng 54), `Quy ước 2` (dòng 155, 176), `LT-1` (dòng 773, 780, 804) gọi `Danh sách Lịch hẹn`.
- **Đánh số chức năng:** `Phần III` (TV1, dòng 405–635) đánh mã tường minh `[Chức năng 1]`..`[Chức năng 7]`, còn `Phần IV` (TV2, dòng 699–1151) chỉ liệt kê gạch đầu dòng không đánh mã.

---

## 3. SAI LỆCH TẠI MA TRẬN ĐỒNG BỘ `PHẦN V.A` (DÒNG 1176–1191)

Đối chiếu từng dòng trong bảng Ma trận `Phần V.A` với các quy tắc đã chốt ở `Quy ước 3` (dòng 190–205) và các luồng `KH-3`, `LT-3`, `LT-5`:

| Trạng thái DB & Dòng | Cột bị sai lệch / thiếu | Nội dung hiện tại trong Ma trận | Nội dung đúng theo Quy ước / Luồng chi tiết |
| :--- | :--- | :--- | :--- |
| **`[CHƯA ĐẾN] (hôm nay)`** *(dòng 1183)* | `Quyền Khách (TV1)` | `Đổi/Hủy (>= 60p)` | Thiếu **`Ghi chú`**: `KH-3` (dòng 609–614) & `Quy ước 3` (dòng 193–194) cho phép **Đổi / Thêm ghi chú / Hủy (`>= 60p`)**. |
| **`[CHƯA ĐẾN] (hôm nay)`** *(dòng 1183)* | `Quyền Lễ tân (TV2)` | `Check-in / Sửa / Hủy` | Thiếu **`Đổi`** (đổi ngày/giờ/BS): `Quy ước 3` (dòng 198) cho phép `sửa thông tin, đổi ngày/giờ/BS, hủy lịch` trước `[CHỜ KHÁM]`. |
| **`[ĐÃ ĐẾN - THIẾU THÔNG TIN]`** *(dòng 1184)* | `Quyền Lễ tân (TV2)` | `Bổ sung HS / Đo / Hủy` | Thiếu **`Đổi BS` / `Đổi lịch` & `Sửa thông tin`**: `Quy ước 3` (dòng 198) quy định trước khi vào `[CHỜ KHÁM]` vẫn được sửa thông tin, đổi ngày/giờ/BS (VD phát hiện BS nghỉ khi check-in ở `LT-3` dòng 947). |
| **`[CHỜ KHÁM]`** *(dòng 1185)* | `Quyền Lễ tân (TV2)` | `Đổi BS / Hủy lượt (ẩn BS)` | Thiếu thao tác chính **`Gọi khám -> [ĐANG KHÁM]`**: `LT-5` (dòng 1118, 1137, 1145) quy định Lễ tân gọi tên & xác nhận có mặt để chuyển sang `[ĐANG KHÁM]`. |
| **`[ĐÃ ĐẶT LỊCH] (ngày khác)`** *(dòng 1181)* | `Quyền Khách (TV1)` | `Đổi / Ghi chú / Hủy` | Chưa ghi mốc chặn `< 60p` (dù hiếm nhưng vẫn có thể xảy ra nếu đặt tối muộn cho ca sáng sớm hôm sau lúc `08:00`). |
| **`[ĐÃ HỦY LƯỢT]`** *(dòng 1189)* | `Quyền Lễ tân (TV2)` | `Chỉ xem` | Hợp logic một chiều nhưng cần chú thích rõ **không có nút Hoàn tác/Đặt lại** (khác với `[ĐÃ HỦY]` ở dòng 1182) để tránh nhầm lẫn khi code. |

---

## 4. CÁC VAI TRÒ, TRANG VÀ TRƯỜNG HỢP BIÊN (EDGE CASES) CHƯA ĐẶC TẢ ĐẦY ĐỦ

1. **Vai trò `Admin` & cơ chế khóa/mở khóa tài khoản phụ huynh:**
   - `Admin` là vai trò duy nhất cấu hình khung giờ 3 ca, slot (`Quy ước 1` dòng 133–140) và cấu hình mục đo sinh hiệu (`Quy ước 5` dòng 245–247; `LT-3` dòng 1022), nhưng tài liệu **không có luồng/form/trang nào mô tả thao tác của Admin**.
   - `Luồng KH-2` (dòng 456–457) kiểm tra `Tài khoản đang bị KHÓA -> CHẶN đặt lịch Online`, nhưng chưa đặc tả **ai là người khóa/mở khóa, khóa ở đâu**, và các luồng tại quầy (`LT-2`, `LT-3`, `LT-4`) trong file gộp **chưa có bước kiểm tra trạng thái tài khoản bị khóa** như luồng tổng quát.
2. **Trang 1, Trang 4, Trang 5, Trang 6 và vai trò `Thu ngân`:**
   - `Phần I.2` (dòng 73–88) liệt kê 4 trang (`1. Trang Tổng quan`, `4. Quản lý hóa đơn`, `5. Quản lý thuốc`, `6. Quản lý dịch vụ & vật tư`), nhưng ngoài việc `LT-0` nhắc mở lại ca từ `Trang Tổng quan` (dòng 688–689, 711), **không có đặc tả luồng/form cho 4 trang này** (Trang 4 & 5 ghi thuộc GĐ 4).
   - `Luồng LT-5` (dòng 1119) nhắc vai trò `Thu ngân`, nhưng `LT-0` (dòng 665, 715) chỉ có 2 vai trò điểm danh (`Nhân viên / Bác sĩ`) và `Phần V.A` (dòng 1187) gán bước sang GĐ 4 vào cột Lễ tân — **chưa chốt `Thu ngân` là vai trò riêng hay dùng chung tài khoản `Nhân viên`**.
3. **Ngoại lệ của nhóm khám `>= 2 BS` nối tiếp:**
   - Khi đặt/tiếp nhận `>= 2 BS` (`Quy ước 6` dòng 267–269; `KH-1` dòng 387; `KH-2` dòng 477–478; `LT-2` dòng 865; `LT-3` dòng 942; `LT-4` dòng 1063), chưa đặc tả:
     - Nếu **1 BS trong nhóm nghỉ đột xuất** (`Form LT-04`): đổi riêng BS đó (và xếp lại giờ nối tiếp cho các BS còn lại) hay đổi cả nhóm?
     - Nếu bé **đã khám xong BS đầu tiên (`[ĐANG KHÁM]`) rồi khách bỏ về / hủy phần BS sau**: trạng thái tổng hợp là `[ĐÃ HỦY LƯỢT]` hay `[CHỜ THANH TOÁN]` cho BS đã khám?
     - Nếu **tổng thời lượng nối tiếp `>= 2 BS` vượt quá giờ kết thúc ca** (VD đặt slot cuối ca cho 2 BS nối tiếp): hệ thống chặn từ bước chọn slot hay tự đẩy sang ca kế tiếp?
4. **Mốc thời gian tự động chuyển trạng thái & tiếp nhận lại `[KHÁCH VẮNG MẶT]`:**
   - Chưa chốt **giờ hệ thống tự chuyển** `[ĐÃ ĐẶT LỊCH]` → `[CHƯA ĐẾN]` khi sang ngày khám (`00:00` hay đầu ca?).
   - Chưa chốt **mốc thời gian đệm** tự chuyển sang `[KHÁCH VẮNG MẶT]` (`Phần V.B` dòng 1206).
   - `LT-3` (dòng 948–949) và `Phần V.A` (dòng 1190) cho phép tiếp nhận lại khách `[KHÁCH VẮNG MẶT]` theo `LT-4`, nhưng `LT-4` (dòng 1062) lại ghi `Bé đã có lượt chờ hôm nay -> CHẶN`. Cần nêu rõ điều kiện `LT-4` chỉ chặn `[CHỜ KHÁM]` / `[ĐANG KHÁM]`, không chặn ca `[KHÁCH VẮNG MẶT]` / `[ĐÃ HỦY LƯỢT]`.
5. **Ngưỡng `"quá tải"` và xử lý `"giờ nghỉ giữa các ca"`:**
   - `LT-2` (dòng 863), `LT-4` (dòng 1064–1065, 1091–1092) và `Phần V.B` (dòng 1207) chưa chốt công thức/ngưỡng cụ thể cho `"quá tải"` và `"sát giờ hết ca"`.
   - `LT-4` (dòng 1064) nhắc `"giờ nghỉ giữa các ca"`, nhưng chưa nêu rõ quy tắc xử lý khi khách đến quầy vào khung giờ nghỉ giữa 2 ca (VD `11:00–14:00`): cho đặt lịch `LT-2` cho ca chiều/tối vì ca chiều chưa bắt đầu, hay tiếp nhận chờ ca chiều?
6. **Điều kiện kiểm tra khi bấm `[Hoàn tác / Đặt lại]` (`Form LT-03`):**
   - `LT-1` (dòng 759–760, 795–796, 831–833) mới ghi kiểm tra `khung giờ trống`, **chưa nêu kiểm tra luật khóa ca đang diễn ra** (`Quy ước 1` dòng 145–146) và **luật tối đa 1 lịch mở/bé** (`Quy ước 7` dòng 294–298: trường hợp khách đã đặt lịch mới cho cùng bé sau khi hủy lịch cũ rồi Lễ tân bấm Hoàn tác lịch cũ).
7. **Quy tắc `"Ghi đè trùng giờ"` tại `Form LT-06` (`LT-2` dòng 858, 895, 920):**
   - Cho phép Lễ tân tick `"Ghi đè trùng giờ" + Lý do (*)` khi slot BS đã có người đặt, nhưng chưa quy định: giới hạn tối đa bao nhiêu ca ghi đè trên 1 slot, lịch ghi đè có giữ nguyên trạng thái kín slot trên Online TV1 hay không, và khi 2 ca trùng giờ vào Hàng đợi `LT-5` thì xếp ca nào trước (dựa vào `created_at` hay `check_in_at`).
8. **Liên kết SĐT lịch đặt nhanh khi đăng ký TK & xung đột `SĐT phụ`:**
   - Khi khách vãng lai đặt nhanh bằng SĐT `X` ở `KH-1` (`Form KH-02`), rồi sau đó vào `Form KH-01` (`421–427`) đăng ký tài khoản mới cũng với SĐT `X`, tài liệu chưa mô tả việc **tự động liên kết lịch hẹn đang mở / lịch sử cũ của SĐT `X`** vào tài khoản mới (mới nhắc thoáng trong ý đề xuất ở `Phần V.B` dòng 1205 cho trường hợp tạo tại quầy).
   - Khi `LT-4` bổ sung `SĐT phụ` (`dòng 1049, 1088`), chưa quy định nếu `SĐT phụ` trùng với `SĐT chính` của một tài khoản phụ huynh khác trên hệ thống thì tra cứu theo SĐT đó ưu tiên tài khoản nào.
9. **Xóa hồ sơ bé chưa có lịch sử khám nhưng đang có lịch hẹn mở (`KH-2` dòng 466, 520–521):**
   - `KH-2` mới chỉ chặn xóa cứng đối với `bé đã có lịch sử khám`, **chưa xử lý trường hợp bé chưa khám lần nào nhưng đang gắn với 1 lịch hẹn hiệu lực** (`[ĐÃ ĐẶT LỊCH]` / `[CHƯA ĐẾN]` / `[CHỜ KHÁM]`). Nếu cho xóa sẽ gây lỗi tham chiếu lịch hẹn hoặc cần chặn xóa / tự động hủy lịch kèm theo.
10. **Kênh `KidBot AI` khi tài khoản chưa có hồ sơ bé (`KH-2` dòng 471–474 vs 482–483):**
    - `Form KH-05` (dòng 562–564) cho phép tài khoản chưa có hồ sơ bé vẫn đặt nhanh (`"Chưa có thông tin bé"`), nhưng kịch bản `KidBot AI` 6 bước (dòng 482–483) bắt đầu bằng `Chọn bé -> Triệu chứng -> ...` — chưa nêu rõ ở bước 1 nếu tài khoản chưa có hồ sơ bé nào thì Bot cho phép chọn `"Chưa có thông tin bé"` hay hướng dẫn tạo hồ sơ bé trước.
11. **Luồng `Quên mật khẩu / Đổi mật khẩu (TV1)` & `Tạo tài khoản tại quầy (TV2)`:**
    - Đã được chính `Phần V.B` mục 3 (dòng 1203–1205) xác nhận chưa chốt cơ chế cấp mật khẩu lần đầu và luồng cấp lại mật khẩu, trong khi `Form LT-08` (`LT-4` dòng 1098) đã gắn sẵn tùy chọn `"Tạo tài khoản cho phụ huynh" [Đề xuất]`.
