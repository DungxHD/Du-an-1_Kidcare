# LUỒNG HOẠT ĐỘNG QUY TRÌNH KHÁM BỆNH

> **Nguồn đồng bộ Toàn chu trình (GĐ 1 → GĐ 4):** [Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt](./Phan_cong_nhom/Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt) (Quy ước 3 ca động Admin `08:00-11:00` / `14:00-17:00` / `18:00-20:00`, điểm danh ca làm LT-0/LT-11, khóa ca đang diễn ra; bỏ duyệt Online; không dùng mã lịch hẹn/mã PID/phiếu STT; ẩn tuyệt đối 100% ca hủy lượt bên Bác sĩ; gộp 1 trường `ghi_chu_ho_so` + chỉ số đo động; thuốc hết kho cho kê mua ngoài; EMR khóa cứng sau `HOAN_TAT`).

---

## 1. SƠ ĐỒ TỔNG QUAN CHU TRÌNH KHÁM BỆNH (TỪ BẮT ĐẦU ĐẾN KẾT THÚC)

```text
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 1: KHỞI TẠO NHU CẦU KHÁM BỆNH                         [KHÁCH HÀNG] |
|  - Nhánh 1: Đặt lịch hẹn trước (ngày khác hoặc ca CHƯA BẮT ĐẦU trong ngày)   |
|             (Khách vãng lai / Khách có TK x Online / Nhân viên đặt hộ;       |
|              KHÓA đặt lịch cho ca đang diễn ra; phân nhóm theo Lịch sử khám) |
|  - Nhánh 2: Đến trực tiếp quầy lễ tân muốn khám ngay trong ca (Walk-in)      |
+--------------------------------------+---------------------------------------+
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 2: QUẢN LÝ LỊCH HẸN, TIẾP NHẬN TẠI QUẦY & HÀNG ĐỢI     [NHÂN VIÊN] |
|  - Lịch đặt trước (Online & Offline): BỎ duyệt Online [CHỜ XÁC NHẬN]; đổ     |
|    thẳng vào Danh sách Lịch hẹn (ẩn cột trạng thái, tách Tab Lịch đã hủy     |
|    kèm Hoàn tác/Đặt lại; lọc [Chưa có lịch sử khám] để xóa/hủy hàng loạt)    |
|  - Đến ngày khám: Tự chuyển sang DS Tiếp nhận & Hàng đợi hôm nay [CHƯA ĐẾN]  |
|  - Khi khách có mặt tại quầy: Tra Tên bé / SĐT -> Bổ sung hồ sơ cố định nếu  |
|    thiếu [ĐÃ ĐẾN - THIẾU THÔNG TIN] -> Đo MỚI sinh hiệu lần khám (Cân nặng,  |
|    Chiều cao, Thân nhiệt, Triệu chứng) -> Chọn 1..N BS -> [CHỜ KHÁM]         |
+--------------------------------------+---------------------------------------+
                                       |
  ================== ĐIỂM HỘI TỤ: DANH SÁCH HÀNG ĐỢI CHỜ KHÁM =================
  (Chỉ đẩy lên Bác sĩ khi đủ hồ sơ & chỉ số ở trạng thái [CHỜ KHÁM]; xếp tự
   động theo giờ đặt / vào trước ở trên — không cấp phiếu STT; từ bước này
   mọi trường hợp đều đi chung một luồng khám thống nhất)
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 3: KHÁM BỆNH CÙNG BÁC SĨ (3 BƯỚC & CHUYỂN TIẾP)           [BÁC SĨ] |
|  - Tiếp nhận bệnh nhi từ Danh sách ca khám                                   |
|  - Bước 1: Xem thông tin bệnh nhi, sinh hiệu, dị ứng, lịch sử khám cũ        |
|  - Bước 2: Khám lâm sàng, ghi kết quả ( Hoặc AI Hỗ trợ giọng nói)            |
|      & chỉ định dịch vụ / CLS                                                |
|    + Chuyển phòng Cận lâm sàng (CLS) -> Chờ kết quả -> Quay lại bác sĩ chính |
|    + Chuyển tiếp bác sĩ khác         -> Quay lại chu trình khám 3 bước       |
|  - Bước 3: Kê đơn thuốc (Smart Dosing), hẹn tái khám & Kết thúc ca           |
+--------------------------------------+---------------------------------------+
                  (Chuyển ca bệnh, dịch vụ & đơn thuốc về quầy)
                                       |
                                       v
+------------------------------------------------------------------------------+
| GIAI ĐOẠN 4: KIỂM TRA, CHỈNH SỬA, THANH TOÁN & IN ĐƠN            [NHÂN VIÊN] |
|  - Kiểm tra 3 khoản: Tiền khám (1 or N BS) + Dịch vụ/CLS + Đơn thuốc (Nếu mua tại phòng khám )|
|  - Chỉnh sửa hoặc thêm dịch vụ / điều chỉnh đơn thuốc theo thực tế           |
|  - Tính tổng thanh toán -> Thanh toán (Tiền mặt / Thẻ / VietQR)              |
|  - In hóa đơn / phiếu thu / đơn thuốc -> Cấp phát thuốc (FEFO) -> Hoàn tất   |
+------------------------------------------------------------------------------+
```

---

## 2. CHI TIẾT GIAI ĐOẠN 1 & 2: ĐẶT LỊCH, QUẢN LÝ LỊCH VÀ TIẾP NHẬN VÀO HÀNG ĐỢI

> **Quy ước chung áp dụng toàn bộ Giai đoạn 1 & 2:**
> - **Khung giờ 3 ca động (Admin cấu hình):** Mặc định Sáng `08:00-11:00`, Chiều `14:00-17:00`, Tối `18:00-20:00`. Chỉ đặt lịch cho ca **chưa đến giờ bắt đầu** (khóa ca đang diễn ra cho cả Khách & Nhân viên; muốn khám ngay trong ca hiện tại -> đi thẳng Nhánh 2 Walk-in).
> - **3 Loại lịch hẹn (*):** `Khám thường` (BS ngẫu nhiên phòng khám xếp, Chuyên khoa tùy chọn) | `Đích danh BS` (chọn 1 hoặc `>= 2 BS` tự xếp nối tiếp gom 1 nhóm) | `Tái khám` (chọn lần khám cũ, gợi ý BS cũ).
> - **Không dùng Mã lịch hẹn / Mã bệnh nhi / Phát phiếu STT:** Cột STT (`1, 2, 3...`) chỉ đếm dòng trên bảng; đến quầy khách đọc `Tên bé + SĐT` để tra cứu.
> - **Tách Hồ sơ cố định vs Chỉ số lần khám:** Hồ sơ cố định gồm Người giám hộ (`Họ tên *`, `SĐT *`, `Email`, `Mối quan hệ`, `SĐT phụ`, `Địa chỉ`, `CCCD 12 số`) & Bệnh nhi (`Họ tên *`, `Ngày sinh *`, `Giới tính *`, `Ghi chú hồ sơ` gộp chung dị ứng/bệnh nền/lưu ý sức khỏe; không tách Nhóm máu). `Cân nặng *`, `Chiều cao`, `Thân nhiệt *`, `Triệu chứng *` và các chỉ số mở rộng động do Admin cấu hình (`cau_hinh_chi_so_do`) đo & nhập MỚI theo từng lần khám tại quầy (`Form LT-09`); Cổng Phụ huynh chỉ hiển thị Cân nặng/Chiều cao lần khám gần nhất ở chế độ chỉ đọc.

### 2.1. Cây phân loại nhánh đầu vào

```text
[BẮT ĐẦU: PHỤ HUYNH CÓ NHU CẦU ĐƯA BÉ ĐI KHÁM]
 |
 +-- NHÁNH 1: ĐẶT LỊCH HẸN TRƯỚC (Chưa có mặt tại quầy để khám ngay)
 |    |       (Áp dụng cho ngày khác HOẶC ca CHƯA BẮT ĐẦU trong ngày hôm nay;
 |    |        KHÓA đặt lịch cho ca đang diễn ra)
 |    |
 |    +-- Đối tượng 1: Khách vãng lai (Chưa có tài khoản / Chưa đăng nhập)
 |    |    +-- [1.1] Tự đặt Online trên Website (Luồng KH-1)
 |    |    +-- [1.2] Nhờ nhân viên đặt hộ Offline - Điện thoại / Quầy (Luồng LT-2)
 |    |
 |    +-- Đối tượng 2: Khách đã có tài khoản (Cổng Phụ huynh)
 |         +-- [1.3] Tự đặt Online - Trang chủ / Hồ sơ / KidBot AI (Luồng KH-2)
 |         +-- [1.4] Nhờ nhân viên đặt hộ Offline - Điện thoại / Quầy (Luồng LT-2)
 |
 +-- NHÁNH 2: KHÁCH ĐÃ CÓ MẶT TẠI QUẦY LỄ TÂN (Tiếp nhận để khám ngay)
      |
      +-- Đã có lịch hẹn / lịch tái khám hôm nay?
      |    +-- CÓ  ---------------------------------------------> [Nhánh 2.4 / LT-3]
      |    +-- CHƯA (Khách đến khám trực tiếp trong ca - Walk-in / Luồng LT-4):
      |         Tra cứu trực tiếp (Tên bé / SĐT / Tên PH) trên hệ thống:
      |         +-- Chưa có tài khoản & Chưa có hồ sơ bé -------> [Nhánh 2.1]
      |         +-- Đã có tài khoản & Đã có hồ sơ bé này -------> [Nhánh 2.2]
      |         +-- Đã có tài khoản nhưng đưa BÉ MỚI đi khám ---> [Nhánh 2.3]
```

---

### 2.2. Sơ đồ rẽ nhánh Nhánh 1 — Đặt lịch hẹn trước & Quản lý lịch hẹn

#### a) Bốn kịch bản đặt lịch đầu vào

```text
[NHÁNH 1.1: KHÁCH VÃNG LAI - TỰ ĐẶT ONLINE TRÊN WEBSITE (LUỒNG KH-1)]
 |
 +-- Ngả A: Chủ động đăng ký tài khoản mới (Form KH-01)
 |    |-- Nhập Họ tên (*), SĐT (*), Email (tùy chọn), Mật khẩu (*) & Nhập lại (*)
 |    |   (+ tùy chọn thêm thông tin bé ban đầu)
 |    |-- Trùng SĐT đã tồn tại -> Báo lỗi, chuyển sang Đăng nhập
 |    +-- Thành công           -> Đăng nhập -> Chuyển sang [Nhánh 1.3]
 |
 +-- Ngả B: Đặt lịch nhanh trên Trang chủ - không cần đăng nhập (Form KH-02)
      |-- Nhập: Họ tên phụ huynh (*), SĐT (*), Loại lịch hẹn (*) (Khám thường /
      |         Đích danh 1 hoặc >= 2 BS nối tiếp), Ngày khám (*), Khung giờ (*),
      |         Ghi chú triệu chứng sơ bộ (tùy chọn)
      |-- Quy tắc 3 ca trong ngày (Admin cấu hình):
      |    KHÓA hoàn toàn ca đang diễn ra & ẩn giờ đã qua (muốn khám trong ca
      |    hiện tại -> đến thẳng quầy tiếp nhận theo Nhánh 2 Walk-in)
      |-- Rẽ nhánh kiểm tra khi gửi:
      |    |-- Thiếu trường bắt buộc / SĐT sai định dạng -> Báo lỗi, chặn đặt
      |    |-- Chọn Khám thường -> Mặc định "Nhân viên tự sắp xếp" (Chuyên khoa tùy chọn)
      |    |-- Khung giờ đã kín / BS nghỉ -> Báo kín, yêu cầu chọn giờ/BS khác
      |    +-- Hợp lệ -> BỎ bước duyệt Online; lưu trạng thái DB [ĐÃ ĐẶT LỊCH]
      |                  (KHÔNG tạo hồ sơ bé giả -> hiển thị "Chưa có thông tin bé")
      |               -> Gắn nhãn [Chưa có lịch sử khám] & Kênh [Website - Đặt nhanh]
      |               -> Đổ thẳng vào Danh sách Lịch hẹn của Lễ tân [Luồng LT-1]
      |               -> Hiện xác nhận trực tiếp trên màn hình (không dùng mã lịch;
      |                  muốn đổi/hủy gọi hotline nhờ Lễ tân hỗ trợ)


[NHÁNH 1.2: KHÁCH VÃNG LAI - NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE (LUỒNG LT-2)]
 |
 +-- Khách gọi điện hoặc trao đổi trực tiếp tại quầy
 +-- Nhân viên tra cứu trực tiếp -> Mở Form LT-06 nhập thông tin bắt buộc (*):
 |   Tên người giám hộ (*), SĐT (*), Ngày (*), Khung giờ (*), Loại lịch (*)
 |   (Khám thường / Đích danh 1..N BS nối tiếp / Tái khám), Ghi chú (+ hỏi thêm
 |   thông tin cố định nếu tiện; KHÔNG lưu cân nặng vào hồ sơ cố định)
 +-- Rẽ nhánh kiểm tra điều kiện:
 |    |-- BS đang nghỉ / giờ đã qua / ca ĐÃ BẮT ĐẦU -> CHẶN không cho đặt lịch
 |    |-- Khung giờ trùng lịch -> Chọn giờ khác (hoặc Ghi đè có lý do *)
 |    |-- Bé đã có lịch mở     -> Cảnh báo, hỏi dời/đổi lịch cũ thay vì tạo trùng
 |    +-- Khách muốn khám ngay trong ca đang diễn ra:
 |         -> KHÔNG đặt lịch; xem số ca chờ báo thời gian chờ, mời đến quầy
 |            tiếp nhận trực tiếp vào Hàng đợi theo [Nhánh 2 / Luồng LT-4]
 +-- Bấm Lưu -> Đổ thẳng vào Danh sách Lịch hẹn (ẩn cột trạng thái; gắn nhãn
      Lịch sử khám tương ứng; CHƯA đẩy lên Bác sĩ) -> Xác nhận / In phiếu hẹn


[NHÁNH 1.3: KHÁCH ĐÃ CÓ TÀI KHOẢN - TỰ ĐẶT ONLINE (LUỒNG KH-2)]
 |
 +-- Bước tiền kiểm khi đăng nhập (Form KH-03):
 |    |-- Tài khoản đang bị KHÓA -> Báo lỗi, CHẶN thao tác đặt lịch Online
 |    |-- Chưa có hồ sơ bệnh nhi -> KHÔNG khóa cứng: cho bấm [+ Thêm hồ sơ bé]
 |    |                             inline HOẶC vẫn cho đặt nhanh (lưu "Chưa có
 |    |                             thông tin bé", bổ sung tại quầy ở LT-3)
 |    +-- Nhận diện phân nhóm tài khoản: [Đã có lịch sử khám] vs [Chưa có lịch sử khám]
 |
 +-- Khách chọn 1 trong 3 kênh đặt Online (Form KH-05):
 |    |-- Kênh 1 (Form Trang chủ / Tab Đặt lịch trong Hồ sơ): Chọn bé, Loại lịch
 |    |   (Khám thường / Đích danh 1..N BS nối tiếp / Tái khám), ngày/giờ, ghi chú
 |    |-- Kênh 2 (Giao diện đặt lịch chọn BS): 1 BS xem lưới giờ trống theo 3 ca
 |    |   Admin (khóa ca đang diễn ra); >= 2 BS tự xếp khung nối tiếp gom 1 nhóm
 |    +-- Kênh 3 (Trợ lý KidBot AI - 6 bước): Chọn bé -> Triệu chứng -> Loại lịch/BS
 |        -> Ngày -> Giờ -> Xác nhận (gõ "hủy"/"dừng" để thoát; tóm tắt AI đổ vào ghi chú)
 |
 +-- Kiểm soát chống spam & chống trùng lịch theo từng Bé khi gửi:
 |    |-- Nếu TK [Đã có lịch sử khám]:
 |    |    + Hạn mức: N hồ sơ bé -> tối đa N lịch hẹn đang mở (1 lịch / 1 bé;
 |    |      cụm >= 2 BS nối tiếp trong 1 buổi tính là 1 lịch của bé đó)
 |    |    + Nếu bé chọn ĐÃ CÓ lịch đang mở (VD: Ngày 1, giờ X) mà đặt tiếp
 |    |      cho bé đó (Ngày 2, giờ Y) -> KHÔNG tạo mới! Bật Popup xác nhận:
 |    |      "Bé [A] đã có lịch ngày 1 khung giờ X (Loại lịch...). Bạn muốn đổi
 |    |       sang ngày 2 khung giờ Y không?" -> [Đồng ý đổi] / [Giữ lịch cũ]
 |    +-- Nếu TK [Chưa có lịch sử khám]:
 |         + Không chặn cứng đầu vào; tự gắn nhãn [Chưa có lịch sử khám] đổ vào
 |           bộ lọc kiểm soát spam & Xóa/Hủy hàng loạt của Lễ tân ở [Luồng LT-1]
 |
 +-- Gửi thành công -> BỎ bước duyệt Online; lưu DB [ĐÃ ĐẶT LỊCH], đổ thẳng vào
                       Danh sách Lịch hẹn của Lễ tân (CHƯA đẩy lên Bác sĩ) & hiển
                       thị ngay trên Cổng Phụ huynh [Luồng KH-3]


[NHÁNH 1.4: KHÁCH ĐÃ CÓ TÀI KHOẢN - NHỜ NHÂN VIÊN ĐẶT HỘ OFFLINE (LUỒNG LT-2)]
 |
 +-- Khách gọi điện / đến quầy đọc SĐT hoặc Tên bé
 +-- Nhân viên tra cứu trực tiếp -> Chọn đúng hồ sơ bé cũ (hoặc tạo hồ sơ bé mới)
 +-- Chọn Loại lịch, 1..N BS nối tiếp, ngày/giờ thuộc ca chưa bắt đầu (Form LT-06)
 |   & kiểm tra điều kiện như [Nhánh 1.2] (cảnh báo & hỏi dời nếu bé đã có lịch mở)
 +-- Bấm Lưu -> Đổ thẳng vào Danh sách Lịch hẹn & TỰ ĐỘNG ĐỒNG BỘ hiển thị lên
      Cổng Phụ huynh TV1 (CHƯA đẩy lên màn hình Bác sĩ) -> Xác nhận / In phiếu hẹn
```

#### b) Quản lý lịch hẹn tại Nhân viên & Đồng bộ 2 chiều trước giờ khám (Luồng LT-1 ↔ KH-3)

```text
[DANH SÁCH LỊCH HẸN CỦA NHÂN VIÊN - ẨN CỘT TRẠNG THÁI, TÁCH TAB "LỊCH ĐÃ HỦY"]
 |
 +-- 1. Tiếp nhận & phân loại lịch đặt (Cả Online & Offline đều có hiệu lực ngay):
 |    |-- Theo thời gian : [Trong ngày (ca chưa bắt đầu)] | [Ngày khác (>= mai)]
 |    |-- Theo lịch sử khám (Kiểm soát spam):
 |    |    |-- [Chưa có lịch sử khám] (Vãng lai + TK mới chưa khám lần nào):
 |    |    |    -> Có Bộ lọc riêng & tích chọn nhiều dòng để [Xóa / Hủy hàng loạt]
 |    |    +-- [Đã có lịch sử khám]  : Đã kiểm soát 1 lịch mở/bé ở đầu vào
 |    +-- Khi ĐẾN NGÀY KHÁM: Lịch tự động chuyển sang "Danh sách Tiếp nhận &
 |         Hàng đợi hôm nay" ở trạng thái [CHƯA ĐẾN] (CHƯA đẩy lên Bác sĩ)
 |
 +-- 2. Đồng bộ 2 chiều real-time & các biến động TRƯỚC GIỜ KHÁM:
 |    |-- [Từ Khách TV1 -> Lễ tân TV2] (chỉ áp dụng cho TK đã đăng nhập, còn
 |    |   [ĐÃ ĐẶT LỊCH]/[CHƯA ĐẾN] & trước giờ hẹn >= 60 phút):
 |    |    + Khách tự Đổi ngày/giờ, Thêm ghi chú y khoa (VD: giờ uống hạ sốt),
 |    |      Hủy lịch -> Cập nhật real-time + dấu hiệu cảnh báo trên màn hình TV2
 |    |      (lịch khách hủy tự chuyển vào Tab "Lịch đã hủy")
 |    |-- [Từ Lễ tân TV2 -> Khách TV1]:
 |    |    + Khách vãng lai (hoặc khách có TK) gọi hotline nhờ đổi/hủy/thêm ghi chú:
 |    |      -> Lễ tân sửa/đổi/hủy (hủy chuyển sang Tab "Lịch đã hủy" có nút
 |    |         [Hoàn tác / Đặt lại] kiểm tra lại slot trống) -> Đồng bộ ngay TV1
 |    |    + Bác sĩ nghỉ đột xuất (Form LT-04):
 |    |      -> Liệt kê lịch ảnh hưởng -> Gọi điện báo khách chọn BS thay thế cùng
 |    |         chuyên khoa (đồng ý: đổi BS & đồng bộ TV1 | không: dời ngày / hủy)
 |    |    + Quá khung giờ hẹn khách không đến -> Chuyển mục [KHÁCH VẮNG MẶT]
 |    |      & đồng bộ trạng thái Vắng mặt lên Cổng Phụ huynh TV1
 |
 +-- 3. Khi khách thực tế ĐẾN PHÒNG KHÁM -> Chuyển sang [Nhánh 2.4 / Luồng LT-3]
```

---

### 2.3. Sơ đồ rẽ nhánh Nhánh 2 — Tiếp nhận tại quầy & Hội tụ vào Hàng đợi

#### a) Xử lý theo tình trạng tài khoản, hồ sơ và lịch hẹn của khách tại quầy

```text
[NHÁNH 2.1: KHÁCH ĐẾN TRỰC TIẾP - CHƯA CÓ TÀI KHOẢN & CHƯA CÓ HỒ SƠ (LUỒNG LT-4)]
 |
 +-- Lễ tân tra cứu trực tiếp (Tên bé / SĐT) -> Không tìm thấy dữ liệu
 +-- Tra cứu chéo theo (Họ tên bé + Ngày sinh) phòng người nhà đọc SĐT khác:
 |    |-- Tìm thấy hồ sơ bé cũ (hiện SĐT che giữa 090xxx4567):
 |    |    -> Xác minh thông tin, dùng lại hồ sơ cũ (bảo toàn tiền sử dị ứng)
 |    |       và thêm SĐT phụ -> Sang [Bước chốt tiếp nhận]
 |    +-- Không tìm thấy hồ sơ nào:
 |         -> Mở Form LT-08 Tạo hồ sơ bệnh nhi cố định (bỏ qua bước đặt lịch):
 |            - Người giám hộ : Họ tên (*), SĐT (*), Mối quan hệ, SĐT phụ,
 |                              Email, Địa chỉ nhà, Số CCCD (12 số)
 |            - Bệnh nhi cố định: Họ tên (*), Ngày sinh (*), Giới tính (*),
 |                                Ghi chú hồ sơ (gộp dị ứng, bệnh nền, lưu ý)
 |            (Lưu ý: Cân nặng & Chiều cao đo mới từng lần khám ở Bước chốt LT-09)
 |            -> Lưu hồ sơ chính thức (+ tùy chọn tạo TK phụ huynh tại quầy [Đề xuất])
 |            -> Sang [Bước chốt tiếp nhận]


[NHÁNH 2.2: KHÁCH ĐẾN TRỰC TIẾP - ĐÃ CÓ TÀI KHOẢN & ĐÃ CÓ HỒ SƠ BÉ NÀY (LUỒNG LT-4)]
 |
 +-- Lễ tân tra cứu trực tiếp theo Tên bé / SĐT (không dùng mã bệnh nhi)
 |   -> Hiện danh sách các bé thuộc gia đình
 +-- Đối chiếu đúng [Tên bé + Ngày sinh] (tránh nhầm anh/chị/em chung SĐT)
 +-- Kiểm tra trạng thái tài khoản:
 |    |-- Tài khoản đang bị KHÓA -> Báo đỏ kèm lý do, báo quản lý xử lý
 |    +-- Tài khoản bình thường  -> Mở hồ sơ bé cố định (sửa nếu đổi thông tin;
 |                                  hỏi gộp nếu bé có lịch ngày khác) -> Bước chốt


[NHÁNH 2.3: KHÁCH ĐẾN TRỰC TIẾP - ĐÃ CÓ TÀI KHOẢN NHƯNG ĐƯA BÉ MỚI ĐI KHÁM (LUỒNG LT-4)]
 |
 +-- Lễ tân tra cứu Tên bé / SĐT -> Chỉ thấy hồ sơ bé cũ, chưa có tên bé mới
 +-- TUYỆT ĐỐI KHÔNG tiếp nhận đè lên hồ sơ bé cũ
 +-- Bấm "Thêm bé cho gia đình này" (Form LT-08 khóa sẵn thông tin người giám hộ,
 |   tự gắn chung TK phụ huynh cũ theo SĐT, cảnh báo trùng Tên + Ngày sinh)
 +-- Chọn đúng hồ sơ bé mới vừa tạo -> Sang [Bước chốt tiếp nhận]


[NHÁNH 2.4: KHÁCH ĐẾN QUẦY ĐÃ CÓ LỊCH HẸN / LỊCH TÁI KHÁM (LUỒNG LT-3)]
 |   (Lịch đến ngày đã tự đổ vào "Danh sách Tiếp nhận & Hàng đợi hôm nay" ở
 |    trạng thái [CHƯA ĐẾN]; khách đến quầy chỉ cần đọc Tên bé + SĐT)
 |
 +-- Bước 1: Tra cứu Tên bé / SĐT -> Xác nhận khách ĐÃ CÓ MẶT (linh động theo giờ):
 |    |-- Đến TRƯỚC khung giờ hẹn (sớm) -> Linh động tiếp nhận & BẮT ĐẦU VÀO KHÁM
 |    |                                    NGAY trước khung giờ đã đặt
 |    |-- Đến ĐÚNG GIỜ                  -> Tiếp nhận ngay, xếp theo giờ đặt
 |    |-- Đến MUỘN (sau khung hẹn)      -> Linh động tiếp nhận nếu còn trong ca
 |    |                                    (xếp cuối khung thực tế / đổi BS trống);
 |    |                                    quá khung không đến -> mục Khách vắng mặt
 |    |-- Lịch nhóm >= 2 BS             -> Nạp đủ toàn bộ BS trong nhóm vào 1 lượt
 |    |-- Lịch Tái khám                 -> Hiện lần khám trước để nhận đúng BS cũ
 |    |-- Khách đi NHẦM NGÀY hẹn (Form LT-07):
 |    |    + Muốn khám hôm nay -> Dời lịch về hôm nay (+ đồng bộ ngày mới lên TV1)
 |    |    + Quay lại đúng ngày -> Giữ nguyên lịch cũ -> [KẾT THÚC]
 |    +-- Ngoại lệ chặn: BS vừa nghỉ (buộc đổi BS cùng chuyên khoa & đồng bộ TV1)
 |         | Ca đã ở [CHỜ KHÁM] (chặn đưa trùng) | Đã vắng mặt (nhận mới ở LT-4)
 |
 +-- Bước 2: Kiểm tra & hoàn thiện Hồ sơ Bệnh nhi cố định (Form LT-08):
      |-- Thiếu hồ sơ (Khách vãng lai HOẶC TK chưa tạo bé):
      |    -> Chuyển trạng thái [ĐÃ ĐẾN - THIẾU THÔNG TIN]
      |       (Lập tức KHÓA nút Đổi/Hủy trên TV1 & đồng bộ trạng thái sang TV1)
      |    -> Tra cứu chéo (Tên bé + Ngày sinh) -> Bổ sung đủ hồ sơ cố định chính thức
      +-- Đã có hồ sơ bé (Khách cũ):
           -> RÚT GỌN: đối chiếu (Tên bé + Ngày sinh), xem ghi chú khách vừa gửi
              từ TV1, sửa nhanh nếu đổi thông tin -> Sang [Bước chốt tiếp nhận]
```

#### b) Bước chốt tiếp nhận — Hội tụ mọi nhánh vào Danh sách Hàng đợi (Form LT-09)

```text
[BƯỚC CHỐT TIẾP NHẬN TẠI QUẦY LỄ TÂN (FORM LT-09)]
 |
 +-- [Phụ huynh đưa đồng thời 2-3 bé cùng đi khám]:
 |    Tách riêng mỗi bé thành 1 hồ sơ cố định và 1 lượt tiếp nhận độc lập
 |    (đánh dấu cùng gia đình để xếp liền nhau cùng 1 bác sĩ)
 |
 +-- 1. Đo và nhập MỚI chỉ số thay đổi theo từng lần khám:
 |      Cân nặng lần khám này (kg) (*), Chiều cao (cm), Thân nhiệt 34-43°C (*),
 |      Triệu chứng hôm nay (*) (+ Mạch / Nhịp thở / SpO2 [Đề xuất])
 |
 +-- 2. Chọn 1..N Bác sĩ & kiểm tra điều kiện buồng khám:
 |    |-- BS trên lịch vừa nghỉ/khóa -> Chặn tiếp nhận, đổi BS cùng chuyên khoa
 |    |-- Khách muốn khám thêm chuyên khoa khác -> Chọn >= 2 BS, gom chung 1 nhóm
 |    |-- Phòng khám quá tải / giờ nghỉ giữa các ca / sát giờ hết ca:
 |    |    -> Cảnh báo & chuyển sang [Nhánh 1.2 / 1.4] đặt lịch ca sau -> [KẾT THÚC]
 |    +-- Đủ điều kiện -> Hiện số ca chờ cạnh từng BS & báo thời gian chờ dự kiến
 |
 +-- 3. Xác nhận tiếp nhận (khi đã đủ hồ sơ cố định & chỉ số lần khám):
      -> Tự cập nhật "Cân nặng & Chiều cao lần khám gần nhất" (chỉ đọc) sang TV1
      -> Mở bệnh án nháp [CHỜ KHÁM] (1 hoặc N bệnh án chung nhóm nếu nhiều BS)
      -> Đưa thẳng vào [DANH SÁCH TIẾP NHẬN & HÀNG ĐỢI HÔM NAY] (sắp xếp theo giờ
         đặt / vào trước ở trên — không cấp phiếu STT), đồng bộ [CHỜ KHÁM] & khóa
         Đổi/Hủy trên Cổng Phụ huynh TV1
      -> HỘI TỤ TOÀN BỘ SANG [MỤC 3: LUỒNG KHÁM BỆNH THỐNG NHẤT]
```

---

## 3. LUỒNG KHÁM BỆNH THỐNG NHẤT (SAU KHI ĐÃ VÀO HÀNG ĐỢI)

### 3.1. Giai đoạn 3 — Hàng đợi (Luồng LT-5) và Quá trình khám bệnh cùng Bác sĩ

```text
[DANH SÁCH TIẾP NHẬN & HÀNG ĐỢI HÔM NAY — ĐẦY ĐỦ CỘT TRẠNG THÁI (FORM LT-10)]
([CHƯA ĐẾN] -> [ĐÃ ĐẾN - THIẾU THÔNG TIN] -> [CHỜ KHÁM] -> [ĐANG KHÁM] ->
 [CHỜ THANH TOÁN] -> [ĐÃ THANH TOÁN] | [ĐÃ HỦY LƯỢT] + Tab Khách vắng mặt;
 chỉ đẩy ca [CHỜ KHÁM] đủ thông tin sang màn hình Bác sĩ; mọi chuyển trạng thái
 đều đồng bộ real-time lên Cổng Phụ huynh TV1)
 |
 +-- Các nhánh ngoại lệ phát sinh KHI ĐANG [CHỜ KHÁM] (KHÓA từ [ĐANG KHÁM] trở đi):
 |    |-- BS nghỉ đột xuất / quá tải / khách xin đổi BS -> Chuyển 1 ca lẻ hoặc
 |    |   chuyển ca HÀNG LOẠT sang BS đang trực (chặn BS nghỉ; đồng bộ lên TV1)
 |    +-- Khách vắng mặt / tự bỏ về / hủy ca đã tiếp nhận -> Lễ tân bấm Hủy lượt:
 |         + Chuyển [ĐÃ HỦY LƯỢT] + Hủy bệnh án nháp
 |         + ẨN TUYỆT ĐỐI 100% & KHÓA CỨNG phía Bác sĩ (không hiện ở mọi tab BS)
 |         + Đồng bộ trạng thái [ĐÃ HỦY LƯỢT] lên Cổng Phụ huynh TV1 -> [KẾT THÚC]
 |
 +-- Đến lượt khám: Lễ tân gọi tên bé (xếp theo giờ đặt / vào trước ở trên;
 |                  không có Ca ưu tiên Triage), xác nhận có mặt -> [ĐANG KHÁM]
 |
 v
[BÁC SĨ TIẾP NHẬN BỆNH NHI TỪ DANH SÁCH CA KHÁM (ĐÃ ĐIỂM DANH CA LT-0)]
 |
 +-- BƯỚC 1: Xem thông tin bệnh nhi (Form BS-02 — bỏ Sổ tiêm chủng & Nhóm máu)
 |    +-- Xem hồ sơ cố định, Ghi chú hồ sơ (`ghi_chu_ho_so` cảnh báo đỏ CDSS),
 |        lịch sử khám cũ, dịch vụ BS trước (nếu nhóm nhiều BS) & cập nhật sinh
 |        hiệu nền + chỉ số động Admin (`cau_hinh_chi_so_do`) nếu cần
 |
 +-- BƯỚC 2: Khám lâm sàng, ghi kết quả khám & chỉ định (Form BS-03/04/05)
 |    |-- Khám thực thể, ghi triệu chứng (*), chẩn đoán (*) (hỗ trợ AI Scribe)
 |    |   và chỉ định dịch vụ (tự gắn vật tư tiêu hao, cảnh báo đỏ nếu thiếu kho)
 |    +-- Rẽ nhánh xử lý chuyên môn trong Bước 2:
 |         |-- Nhánh A (Không cần chuyển phòng / bác sĩ khác):
 |         |    -> Đi thẳng sang Bước 3
 |         |-- Nhánh B (Cần Xét nghiệm / Thủ thuật tại phòng CLS - PK202):
 |         |    -> Đẩy phiếu chỉ định sang phòng CLS; ca chuyển [CHỜ KẾT QUẢ]
 |         |       (chặn bác sĩ kết thúc ca sớm; có thể hủy mục CLS nếu thay đổi)
 |         |    -> Bác sĩ / nhân sự quyền `doc_exam` nhập & trả kết quả CLS (Form BS-04)
 |         |    -> Quay lại phòng bác sĩ chính đọc kết quả -> Sang Bước 3
 |         +-- Nhánh C (Cần chuyển tiếp Bác sĩ / chuyên khoa khác - Form BS-05):
 |              -> Chọn BS đang Sẵn sàng (chặn BS nghỉ) -> Mở thêm bệnh án chung nhóm
 |              -> QUAY LẠI CHU TRÌNH KHÁM 3 BƯỚC TẠI BÁC SĨ MỚI (Bước 1 -> 2 -> 3;
 |                 xem được đầy đủ dịch vụ & chẩn đoán bác sĩ trước đã khám)
 |
 +-- BƯỚC 3: Kê đơn thuốc, Hẹn tái khám & Kết thúc ca (Form BS-06)
      |-- Kê đơn thuốc Smart Dosing & CDSS (dị ứng/trùng hoạt chất/tồn kho lô còn
      |   hạn; thuốc hết kho hiện cảnh báo đỏ và cho phép kê đơn mua ngoài
      |   `duoc_chon_mua = 0`, không cộng tiền Quầy Dược)
      |-- Hẹn tái khám (3 ca động Admin):
      |    |-- Cần tái khám   -> Chọn ngày & khung giờ trống tạo Lịch tái khám
      |    |                     (`TAI_KHAM`, giữ BS cũ, đẩy thẳng TV2 & TV1)
      |    +-- Không tái khám -> Bỏ qua bước hẹn
      +-- Chốt kết thúc ca (KHÓA CỨNG EMR sau [HOAN_TAT]; chặn nếu còn CLS chờ):
           |-- Khám nhiều bác sĩ & còn bác sĩ chưa khám xong:
           |    -> Chưa xuất hóa đơn; chuyển bé sang khám tiếp bác sĩ còn lại
           +-- Khám 1 bác sĩ HOẶC tất cả bác sĩ trong nhóm đã khám xong:
                -> Lưu & khóa cứng bệnh án EMR, đẩy toàn bộ 3 nguồn phí & đơn thuốc
                   về lại Nhân viên -> Chuyển sang [Giai đoạn 4]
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
 |         |-- Nhân viên chỉnh sửa / thêm dịch vụ
 |         +-- Khách đổi, bỏ bớt hoặc không mua thuốc tại phòng khám:
 |              -> Nhân viên điều chỉnh đơn thuốc (bỏ chọn thuốc)
 |                 hoặc bổ sung đơn thuốc theo quy định -> Tính lại tổng thanh toán
 |
 +-- BƯỚC 4.2: Thanh toán
 |    +-- Thanh toán hợp lệ:
 |         -> Khách thanh toán bằng Tiền mặt / Thẻ tại quầy hoặc quét mã VietQR
 |         -> Xác nhận trạng thái [ĐÃ THANH TOÁN]
 |         -> (Ngoại lệ sau khi đã thu: phát sinh đổi trả/sai sót -> Gửi yêu cầu Hoàn tiền
 |             để Admin phê duyệt)
 |   +-- Hoàn tiền thuốc (Nếu cần).

 +-- BƯỚC 4.3: In đơn & Cấp phát thuốc
 |    |-- Nhân viên bấm In đơn: In Hóa đơn / Phiếu thu / Đơn thuốc giao cho khách
 |    +-- Rẽ nhánh nhận thuốc:
 |         |-- Không có thuốc hoặc không mua thuốc tại phòng khám:
 |         |    -> Khách nhận hóa đơn, đơn thuốc, lịch tái khám (nếu có) -> Sang [Bước 4.4]
 |         +-- Có mua thuốc tại phòng khám:
 |              -> Hóa đơn đã thanh toán mở khóa sang Quầy Dược
 |              -> Nhân viên kiểm tra tồn kho theo nguyên tắc lô gần hạn nhất (FEFO):
 |                   |-- Đủ thuốc -> Xuất kho, trừ tồn theo lô, giao thuốc & hướng dẫn dùng
 |                   |               -> Sang [Bước 4.4]
 |                   +-- Thiếu / hết thuốc:
 |                        -> Dừng xuất kho, báo Admin/Bác sĩ & xử lý:
 |                           + Đổi thuốc thay thế cùng hoạt chất (có xác nhận bác sĩ)
 |                           + Hoặc giao đơn mua ngoài & lập hoàn tiền phần thuốc thiếu
 |
 +-- BƯỚC 4.4: Hoàn tất chu trình & Chăm sóc sau khám
      |-- Đồng bộ Sổ Y bạ điện tử, đơn thuốc, hóa đơn & lịch tái khám lên tài khoản
      |   phụ huynh (với khách đã có tài khoản hoặc vừa đăng ký)
      |-- Khách hàng có thể xem lại hồ sơ, gửi đánh giá chất lượng hoặc khiếu nại
      +-- [KẾT THÚC CHU TRÌNH KHÁM BỆNH]
``
