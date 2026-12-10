# 🏥 LUỒNG KHÁCH HÀNG KHÁM TRONG NGÀY (BẢN TÓM TẮT TRỰC QUAN)

> **Phạm vi:** Phụ huynh đưa bé đi khám **NGAY TRONG NGÀY HÔM NAY** (đến thẳng phòng khám trong ca đang diễn ra HOẶC đặt hẹn trước cho ca **chưa bắt đầu** trong ngày).  
> **Nguồn đồng bộ chuẩn:** [Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt](./Phan_cong_nhom/Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt) & [Luồng khám bệnh.md](./Luồng%20khám%20bệnh.md).  
> **Quy ước nhãn vai trò:** `[KHÁCH]` Phụ huynh · `[LỄ TÂN]` Nhân viên tiếp nhận · `[BÁC SĨ]` Khám 3 bước · `[THU NGÂN]` & `[DƯỢC]` Sau khám.  
> **Quy tắc 3 ca động (Admin cấu hình):** Mặc định Sáng `08:00-11:00` · Chiều `14:00-17:00` · Tối `18:00-20:00`. **KHÓA đặt lịch cho ca đang diễn ra** (cả Khách & Lễ tân); muốn khám ngay trong ca hiện tại đi thẳng **Nhóm 1 (Walk-in)**.

---

## 1. TOÀN CẢNH 4 GIAI ĐOẠN (NHÌN NHANH 5 GIÂY)

```text
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 1 · PHÁT SINH NHU CẦU KHÁM HÔM NAY                      [KHÁCH]  │
│  • Đến thẳng quầy khám ngay trong ca đang diễn ra (Walk-in) ──▶ Nhóm 1A..1D│
│  • Đặt hẹn từ xa cho ca CHƯA BẮT ĐẦU trong ngày (Web/ĐThoại)──▶ Nhóm 2A..2B│
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 2 · QUẢN LÝ LỊCH · HỒ SƠ CỐ ĐỊNH · HÀNG ĐỢI           [LỄ TÂN]  │
│  • Bỏ duyệt Online; đến ngày tự đổ DS Tiếp nhận hôm nay ở [CHƯA ĐẾN]       │
│  • Có mặt: Đọc Tên bé + SĐT (không mã hẹn/mã bé) ──▶ Bổ sung HS cố định    │
│    nếu thiếu [ĐÃ ĐẾN - THIẾU THÔNG TIN] ──▶ Đo MỚI sinh hiệu (Form LT-09)  │
│    ──▶ Chọn 1..N BS ──▶ Vào Hàng đợi [CHỜ KHÁM] (không cấp phiếu STT)     │
└─────────────────────────────────────┬──────────────────────────────────────┘
        (Chỉ đẩy Bác sĩ khi đủ hồ sơ & chỉ số ở trạng thái [CHỜ KHÁM])
                                      ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 3 · KHÁM 3 BƯỚC & CHUYỂN TIẾP (NẾU CẦN)               [BÁC SĨ]   │
│  Bước 1: Xem hồ sơ bé, sinh hiệu, dị ứng, lịch sử cũ                       │
│  Bước 2: Khám, ghi kết quả (AI Scribe) & chỉ định CLS / dịch vụ            │
│          ├── Cần XN/Thủ thuật phòng khác (PK202) ──▶ Chờ KQ rồi khám tiếp  │
│          └── Chuyển Bác sĩ khác ──▶ Quay lại chu trình khám 3 bước BS mới  │
│  Bước 3: Kê đơn Smart Dosing, hẹn tái khám & Kết thúc ca                   │
└─────────────────────────────────────┬──────────────────────────────────────┘
                  (Chuyển ca bệnh, dịch vụ & đơn thuốc về quầy)
                                      ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 4 · KIỂM TRA · SỬA/THÊM · THANH TOÁN · IN ĐƠN    [THU NGÂN/DƯỢC] │
│  • Rà soát 3 khoản: Tiền khám (1..N BS) + Dịch vụ/CLS + Đơn thuốc          │
│  • Sửa / Thêm dịch vụ hoặc điều chỉnh thuốc mua tại phòng khám             │
│  • Tính tổng ──▶ Thanh toán (Tiền mặt/QR/Thẻ) ──▶ IN ĐƠN & Phát thuốc FEFO │
└────────────────────────────────────────────────────────────────────────────┘
```

---

## 2. CÂY PHÂN LOẠI NHANH KHÁCH KHÁM TRONG NGÀY

```text
[KHÁCH MUỐN KHÁM HÔM NAY]
 │
 ├── 1. ĐÃ CÓ MẶT TẠI QUẦY LỄ TÂN (Muốn khám ngay trong ca đang diễn ra)
 │      ├── Đã có lịch hẹn / lịch tái khám hôm nay chưa?
 │      │    └── CÓ ──────────────────────────────────────────────▶ Nhánh [1D] (Luồng LT-3)
 │      └── CHƯA có lịch hẹn hôm nay (Walk-in / Luồng LT-4) ──▶ Tra cứu Tên bé / SĐT:
 │           ├── Chưa có Tài khoản & Chưa có Hồ sơ bé ────────────▶ Nhánh [1A]
 │           ├── Đã có Tài khoản & Đã có Hồ sơ bé này ────────────▶ Nhánh [1B]
 │           └── Đã có Tài khoản nhưng đưa BÉ MỚI đi khám ────────▶ Nhánh [1C]
 │
 └── 2. CHƯA TỚI QUẦY (Đặt hẹn trong ngày cho CA CHƯA ĐẾN GIỜ BẮT ĐẦU)
        (Lưu ý: KHÓA đặt lịch cho ca đang diễn ra; muốn khám ngay ──▶ đi thẳng Nhóm 1)
        ├── Tự đặt ONLINE (Website / Cổng PH / KidBot AI) ────────▶ Nhánh [2A] (KH-1 / KH-2)
        └── Gọi ĐIỆN THOẠI nhờ nhân viên đặt hộ ──────────────────▶ Nhánh [2B] (Luồng LT-2)
```

---

## 3. CHI TIẾT TỪNG NHÁNH ĐẾN KHÁM TRONG NGÀY

### NHÓM 1: KHÁCH ĐẾN TRỰC TIẾP QUẦY MUỐN KHÁM NGAY (WALK-IN & CHECK-IN)

#### 🔹 Nhánh [1A] — Khách mới hoàn toàn (Chưa có tài khoản & Chưa có hồ sơ — Luồng LT-4)

```text
[KHÁCH]  Tới quầy báo khám ngay trong ca hiện tại, đọc Tên bé & SĐT
   │
   ▼
[LỄ TÂN] Tra cứu trực tiếp (Tên bé / SĐT) ──▶ Không có dữ liệu
   │      └── Tra cứu chéo (Họ tên bé + Ngày sinh) phòng người nhà đọc SĐT khác:
   │           ├── Tìm thấy hồ sơ cũ (hiện SĐT che 090xxx4567) ──▶ Dùng lại hồ sơ cũ
   │           │   (giữ nguyên tiền sử dị ứng) + thêm SĐT phụ ──▶ Sang Form LT-09
   │           └── Không thấy ──▶ Mở [Form LT-08: Hồ sơ Bệnh nhi cố định]
   ▼
[LỄ TÂN] Tạo Hồ sơ Bệnh nhi cố định (Form LT-08 — KHÔNG dùng mã bệnh nhi PID):
   │      ├── Người giám hộ : Họ tên *, SĐT *, Mối quan hệ, SĐT phụ, Email, Địa chỉ, CCCD
   │      ├── Bệnh nhi cố định: Họ tên *, Ngày sinh *, Giới tính *, Dị ứng, Bệnh nền, Nhóm máu
   │      └── Lưu hồ sơ (+ tùy chọn tạo TK phụ huynh tại quầy [Đề xuất])
   │          (Lưu ý: Cân nặng & Chiều cao đo MỚI từng lần khám tại Form LT-09)
   ▼
[LỄ TÂN] Mở [Form LT-09: Tiếp nhận & Đo chỉ số lần khám]:
   │      ├── Đo & nhập MỚI: Cân nặng (kg) *, Chiều cao (cm), Thân nhiệt 34-43°C *, Triệu chứng *
   │      ├── Chọn 1..N Bác sĩ (khóa BS nghỉ; hiện số ca chờ & báo thời gian chờ dự kiến)
   │      ├── Ngoại lệ quá tải / giờ nghỉ giữa ca / sát giờ hết ca ──▶ Chuyển đặt lịch ca sau (2B)
   │      └── Xác nhận ──▶ Mở bệnh án nháp [CHỜ KHÁM] & đưa thẳng vào Hàng đợi
   │                       (xếp theo giờ đặt / vào trước ở trên — KHÔNG cấp phiếu STT)
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Luồng LT-5 ──▶ Bác sĩ khám 3 bước ──▶ Thu ngân/Dược)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:**
> - Form tạo hồ sơ tại quầy hiện đang sinh mã `PID-xxxx`, nhập cân nặng chung vào hồ sơ bé và **chưa tự tạo tài khoản đăng nhập** cho SĐT mới.
> - Popup Tiếp nhận chưa hiện số ca chờ cạnh tên BS và còn phát phiếu STT `STT-xx`.

---

#### 🔹 Nhánh [1B] — Khách quen (Đã có tài khoản & Đã có hồ sơ bé này — Luồng LT-4)

```text
[KHÁCH]  Tới quầy đọc Tên bé + SĐT (không dùng mã bệnh nhi), báo khám ngay
   │
   ▼
[LỄ TÂN] Tra cứu trực tiếp (Tên bé / SĐT) ──▶ Hiện danh sách các bé thuộc gia đình
   │      ├── Đối chiếu ĐÚNG [Tên bé + Ngày sinh] (tránh nhầm anh/chị/em chung SĐT)
   │      ├── Kiểm tra trạng thái tài khoản:
   │      │    ├── TK đang bị KHÓA ──▶ Báo đỏ kèm lý do, báo quản lý xử lý
   │      │    └── TK bình thường  ──▶ Sửa nhanh hồ sơ cố định nếu đổi; hỏi gộp nếu có lịch ngày khác
   │      └── Bấm [Tiếp nhận] trên đúng bé (Form LT-09 tự khóa thông tin cố định & hiện dị ứng)
   ▼
[LỄ TÂN] Đo & nhập MỚI chỉ số lần khám này (Form LT-09):
   │      ├── Cân nặng (kg) *, Chiều cao (cm), Thân nhiệt 34-43°C *, Triệu chứng hôm nay *
   │      │   (Tự đồng bộ "Cân nặng & Chiều cao lần khám gần nhất" chỉ đọc lên Cổng PH TV1)
   │      ├── Chọn 1..N Bác sĩ đang trực (gom 1 nhóm nếu >= 2 BS; tách từng lượt nếu đưa 2-3 bé)
   │      └── Xác nhận ──▶ Mở bệnh án nháp [CHỜ KHÁM] đưa vào Hàng đợi & đồng bộ trạng thái sang TV1
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Đồng bộ trạng thái & Sổ Y bạ real-time lên Cổng Phụ huynh TV1)
```

---

#### 🔹 Nhánh [1C] — Phụ huynh đã có tài khoản, nhưng đưa BÉ MỚI đi khám (Luồng LT-4)

```text
[KHÁCH]  Đã có TK từ bé lớn, hôm nay đưa bé nhỏ (lần đầu) tới khám ngay
   │
   ▼
[LỄ TÂN] Tra cứu trực tiếp Tên bé / SĐT ──▶ Chỉ thấy bé lớn, CHƯA có tên bé nhỏ
   │      └── ⛔ TUYỆT ĐỐI KHÔNG bấm Tiếp nhận đè lên hồ sơ bé lớn!
   ▼
[LỄ TÂN] Bấm [Thêm bé cho gia đình này] (Form LT-08 chế độ Thêm bé mới):
   │      ├── Tự điền & [Khóa] sẵn thông tin người giám hộ, tự gắn chung TK phụ huynh theo SĐT
   │      └── Cảnh báo trùng (Tên bé + Ngày sinh) chống tạo đúp hồ sơ
   ▼
[LỄ TÂN] Mở [Form LT-09] đo Cân nặng *, Chiều cao, Thân nhiệt *, Triệu chứng * ──▶ Chọn 1..N BS
   │      └── Xác nhận ──▶ Vào Hàng đợi [CHỜ KHÁM] & đồng bộ hồ sơ bé mới lên Cổng Phụ huynh TV1
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Từ nay TK phụ huynh quản lý riêng cả 2 bé độc lập)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** `PatientModel::create()` đã tự gắn bé mới vào tài khoản phụ huynh theo SĐT, nhưng **chưa cảnh báo trùng** nếu nhân viên lỡ nhập trùng Tên + Ngày sinh bé cũ.

---

#### 🔹 Nhánh [1D] — Khách tới quầy và ĐÃ CÓ lịch hẹn / lịch tái khám hôm nay (Luồng LT-3)

```text
[KHÁCH]  Tới quầy đọc Tên bé + SĐT (KHÔNG cần mã lịch hẹn — lịch hôm nay đã tự đổ vào
         "Danh sách Tiếp nhận & Hàng đợi hôm nay" ở trạng thái [CHƯA ĐẾN], bỏ bước duyệt)
   │
   ▼
[LỄ TÂN] Tra cứu trực tiếp Tên bé / SĐT ──▶ Xác nhận khách ĐÃ CÓ MẶT (linh động theo giờ):
   │      ├── Đến SỚM (trước khung giờ hẹn) ──▶ Linh động tiếp nhận & BẮT ĐẦU VÀO KHÁM NGAY
   │      ├── Đến ĐÚNG GIỜ                  ──▶ Tiếp nhận ngay, xếp theo giờ đặt
   │      ├── Đến MUỘN (sau khung hẹn)      ──▶ Linh động nhận nếu còn trong ca; quá khung
   │      │                                     không đến -> mục [KHÁCH VẮNG MẶT] (báo TV1)
   │      ├── Đi NHẦM NGÀY hẹn (Form LT-07) ──▶ Dời về hôm nay (+ đồng bộ TV1) / Giữ ngày cũ
   │      └── Hẹn nhóm >= 2 BS / Tái khám   ──▶ Nạp đủ tất cả BS trong nhóm / Hiện lần khám cũ
   ▼
[LỄ TÂN] Kiểm tra & hoàn thiện Hồ sơ Bệnh nhi cố định (Form LT-08):
   │      ├── Thiếu hồ sơ (Khách vãng lai HOẶC TK chưa tạo hồ sơ bé):
   │      │    ──▶ Chuyển [ĐÃ ĐẾN - THIẾU THÔNG TIN] (KHÓA ngay Đổi/Hủy bên TV1 & đồng bộ TV1)
   │      │    ──▶ Tra cứu chéo (Tên+NS) & bổ sung đầy đủ thông tin cố định tại Form LT-08
   │      └── Đã có hồ sơ bé:
   │           ──▶ RÚT GỌN: đối chiếu (Tên + NS), đọc ghi chú mới khách gửi từ TV1
   ▼
[LỄ TÂN] Đo MỚI sinh hiệu lần khám (Form LT-09: Cân nặng *, Chiều cao, Thân nhiệt *, Triệu chứng *)
   │      ├── BS trên lịch vừa nghỉ ──▶ Chặn check-in, đổi BS cùng chuyên khoa (+ đồng bộ TV1)
   │      └── Xác nhận ──▶ Mở bệnh án nháp [CHỜ KHÁM] vào Hàng đợi (xếp theo giờ đặt / vào
   │                       trước ở trên; KHÓA Đổi/Hủy TV1 & cập nhật trạng thái/chỉ số sang TV1)
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Vào Hàng đợi [CHỜ KHÁM] ──▶ Bác sĩ khám ──▶ Thu ngân/Dược)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** Bấm Tiếp nhận tại màn **Tiếp nhận & Hàng đợi** (`checkin_patient`) sẽ tự khớp lịch; nhưng bấm check-in ở trang **Quản lý Lịch hẹn** (`appointment_checkin`) hiện **chưa tự đẩy sang Hàng đợi** và code chưa có trạng thái `[ĐÃ ĐẾN - THIẾU THÔNG TIN]`.

---

### NHÓM 2: KHÁCH ĐẶT HẸN TRONG NGÀY TỪ XA CHO CA CHƯA BẮT ĐẦU (CHƯA ĐẾN QUẦY)

#### 🔹 Nhánh [2A] — Tự đặt ONLINE trong ngày (Luồng KH-1 / KH-2 — VD: sáng đặt cho ca chiều/tối)

```text
[KHÁCH]  Chọn ngày = HÔM NAY trên Website / Cổng Phụ huynh / KidBot AI:
   │      ├── [LUẬT 3 CA ĐỘNG (Admin cấu hình)]:
   │      │    • Mặc định: Sáng 08:00-11:00 | Chiều 14:00-17:00 | Tối 18:00-20:00
   │      │    • CHỈ ĐƯỢC ĐẶT cho ca CHƯA ĐẾN GIỜ BẮT ĐẦU (VD: trước 14:00 đặt ca chiều)
   │      │    • KHÓA HOÀN TOÀN ca đang diễn ra (muốn khám ngay ca này ──▶ Nhóm 1 Walk-in)
   │      ├── Khách vãng lai (Form KH-02):
   │      │    • Nhập Tên PH *, SĐT *, Loại lịch * (Khám thường / Đích danh 1..N BS nối tiếp),
   │      │      khung giờ ca chưa bắt đầu; KHÔNG tạo hồ sơ bé giả ("Chưa có thông tin bé")
   │      │    • Tự gắn nhãn [Chưa có lịch sử khám] ──▶ Đổ vào bộ lọc spam của Lễ tân (LT-1)
   │      └── Khách có TK (Form KH-05):
   │           • Chưa có hồ sơ bé vẫn đặt nhanh được hoặc bấm [+ Thêm hồ sơ bé] inline
   │           • TK [Đã có lịch sử khám]: giới hạn 1 lịch mở / 1 bé (chọn trùng bé đang có
   │             lịch mở ──▶ Popup hỏi Đổi lịch cũ sang ngày/giờ mới, KHÔNG tạo trùng)
   │           • TK [Chưa có lịch sử khám]: gắn nhãn [Chưa có lịch sử khám] đổ vào lọc spam LT-1
   ▼
[HỆ THỐNG & LỄ TÂN] BỎ BƯỚC DUYỆT ONLINE [CHỜ XÁC NHẬN]:
   │      ├── Đổ thẳng vào Danh sách Lịch hẹn (ẩn cột trạng thái, tách Tab "Lịch đã hủy" kèm
   │      │   [Hoàn tác / Đặt lại]) & tự đổ vào DS Tiếp nhận hôm nay ở [CHƯA ĐẾN] (⛔ CHƯA đẩy BS)
   │      ├── Lễ tân có thể lọc riêng nhóm [Chưa có lịch sử khám] để tích chọn [Xóa / Hủy hàng loạt]
   │      ├── Hiện xác nhận trực tiếp trên màn hình (KHÔNG dùng mã lịch hẹn)
   │      └── [ĐỒNG BỘ 2 CHIỀU TRƯỚC GIỜ KHÁM]:
   │           • Khách có TK được tự Đổi giờ / Thêm ghi chú / Hủy Online khi còn [CHƯA ĐẾN]
   │             và trước giờ hẹn >= 60 phút (báo real-time sang TV2; khóa ngay khi check-in)
   │           • Khách vãng lai muốn đổi/hủy gọi hotline nhờ Lễ tân xử lý (Luồng LT-1)
   │           • Quá khung giờ hẹn không đến ──▶ Chuyển mục [KHÁCH VẮNG MẶT] (+ đồng bộ TV1)
   ▼
[KHI KHÁCH TỚI QUẦY THỰC TẾ] ──▶ Chuyển sang Nhánh [1D] để bổ sung hồ sơ & đo mới sinh hiệu
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** Khách vãng lai đặt Online hiện đang bị hệ thống **tự tạo sẵn TK + hồ sơ bé tạm (`"Bé của..."`)** ngay khi bấm đặt, vẫn dùng luật sát giờ `>= 20p` thay vì khóa ca đang diễn ra, và chưa có bộ lọc Lịch sử khám + Xóa hàng loạt.

---

#### 🔹 Nhánh [2B] — Gọi ĐIỆN THOẠI nhờ Nhân viên đặt hộ trong ngày (Luồng LT-2)

```text
[KHÁCH]  Gọi điện hỏi khám trong ngày hôm nay
   │
   ▼
[LỄ TÂN] Tra cứu trực tiếp (Form LT-05) & xử lý theo khung ca hiện tại:
   │      ├── Hỏi "qua khám ngay trong ca đang diễn ra được không?":
   │      │    ──▶ KHÔNG đặt lịch (khóa ca đang diễn ra); xem số ca chờ từng BS, báo thời
   │      │        gian chờ dự kiến & mời khách đến thẳng quầy tiếp nhận theo [Nhóm 1 Walk-in]
   │      └── Đặt hẹn cho CA CHƯA BẮT ĐẦU (VD: sáng gọi hẹn ca chiều/tối — Form LT-06):
   │           • Nhập Tên PH *, SĐT *, Ngày *, Khung giờ ca chưa bắt đầu *, Loại lịch *
   │             (Khám thường / Đích danh 1..N BS nối tiếp / Tái khám)
   │           • Có hồ sơ cũ -> chọn đúng bé; nếu bé đã có lịch mở -> hỏi dời lịch cũ
   │           • KHÔNG lưu cân nặng vào hồ sơ cố định (chỉ ghi chú tham khảo nếu khách nhắc)
   │           • Lưu thẳng vào DS Lịch hẹn & DS Tiếp nhận hôm nay [CHƯA ĐẾN] (CHƯA đẩy BS);
   │             tự động đồng bộ hiển thị lên Cổng Phụ huynh TV1 nếu gắn đúng TK/SĐT
   │           • Nhắc lại ngày giờ hẹn / In phiếu hẹn (không dùng mã lịch hẹn)
   ▼
[KHI KHÁCH TỚI QUẦY THỰC TẾ] ──▶ Chuyển sang Nhánh [1D] để bổ sung hồ sơ & đo mới sinh hiệu
```

---

## 4. GIAI ĐOẠN 3, GIAI ĐOẠN 4 & CÁC NHÁNH RẼ PHÁT SINH TRONG BUỔI

### 🩺 A. Khi bé đã vào Hàng đợi `[CHỜ KHÁM]` ──▶ Giai đoạn 3 (Bác sĩ) & Rẽ nhánh ngoại lệ

```text
[DANH SÁCH TIẾP NHẬN & HÀNG ĐỢI HÔM NAY — FORM LT-10 (CÓ CỘT TRẠNG THÁI ĐẦY ĐỦ)]
(Xếp theo giờ đặt / vào trước ở trên — KHÔNG cấp phiếu STT; chỉ đẩy ca [CHỜ KHÁM]
 đã đủ hồ sơ & chỉ số sang màn hình Bác sĩ; mọi thay đổi đồng bộ real-time lên TV1)
 │
 ├── ⚡ Ngoại lệ khi đang [CHỜ KHÁM] (KHÓA từ [ĐANG KHÁM] trở đi):
 │    ├── BS nghỉ đột xuất / quá tải / đổi BS ──▶ [LỄ TÂN] Chuyển 1 ca hoặc chuyển HÀNG LOẠT (+ đồng bộ TV1)
 │    ├── Gọi chưa nghe / bé đi vệ sinh       ──▶ [LỄ TÂN] Gọi lại (đếm số lần) / Tạm hoãn [Đề xuất]
 │    └── Khách vắng / bỏ về / hủy ca đã nhận ──▶ [LỄ TÂN] Bấm Hủy lượt ──▶ [ĐÃ HỦY LƯỢT] + Hủy bệnh án nháp
 │                                                + KHÓA nút & ẨN hoàn toàn khỏi danh sách BS (+ báo TV1) ──▶ [DỪNG]
 │
 ▼
[BÁC SĨ] Tiếp nhận bé khi Lễ tân gọi tên xác nhận vào phòng [ĐANG KHÁM] ──▶ KHÁM 3 BƯỚC:
 │
 ├── Bước 1 · Xem thông tin  : Hồ sơ bé, thân nhiệt, cảnh báo dị ứng, lịch sử cũ
 │
 ├── Bước 2 · Khám & Chỉ định: Ghi kết quả (AI Scribe), chẩn đoán, chỉ định dịch vụ
 │    ├── [Cần XN/Thủ thuật phòng PK202]:
 │    │     Đẩy phiếu CLS (Ca ──▶ CHỜ KẾT QUẢ, chặn chốt sớm)
 │    │     ──▶ Phòng CLS làm & trả KQ ──▶ Quay lại BS chính đọc KQ
 │    └── [Cần chuyển Bác sĩ khác]:
 │          Bấm [Chuyển tiếp BS] ──▶ Mở bệnh án cùng Mã nhóm cho BS mới
 │          ──▶ QUAY LẠI BƯỚC 1..3 Ở BÁC SĨ TIẾP NHẬN
 │
 └── Bước 3 · Kết thúc ca    : Kê đơn Smart Dosing + Hẹn tái khám + Chốt ca
      ├── Khám 1 BS           ──▶ Chuyển ngay sang Giai đoạn 4 (Quay lại Nhân viên)
      └── Khám nhiều BS/buổi ──▶ Chờ TẤT CẢ BS chốt ──▶ Gộp 1 Hóa đơn duy nhất
```

### 💳 B. Giai đoạn 4 — Quay lại Nhân viên (Kiểm tra · Sửa/Thêm · Thanh toán · In đơn)

```text
[THU NGÂN] Nhận hồ sơ sau khám ──▶ Rà soát 3 khoản:
 │          (1) Tiền khám 1..N BS   +   (2) Dịch vụ / CLS   +   (3) Đơn thuốc
 │
 ├── [Khách cần điều chỉnh?]:
 │    ├── Bỏ mua thuốc tại phòng khám ──▶ Tắt chọn thuốc (tiền thuốc về 0đ)
 │    └── Thêm/Sửa dịch vụ hoặc thuốc ──▶ Cập nhật lại trước khi chốt hóa đơn
 │
 ▼
[THU NGÂN] Tính TỔNG THANH TOÁN ──▶ Khách trả (Tiền mặt / VietQR / Thẻ)
 │          (Ngoại lệ: Hủy hóa đơn / Hoàn tiền ──▶ Gửi Admin duyệt)
 │
 ▼
[THU NGÂN] Bấm [IN ĐƠN] (Hóa đơn / Phiếu thu / Đơn thuốc)
 │
 ├── Khách KHÔNG mua thuốc tại PK ──▶ Giao đơn + lịch tái khám ──▶ [HOÀN TẤT]
 │
 └── Khách CÓ mua thuốc tại PK ──▶ Mở khóa sang [QUẦY DƯỢC] (Xuất lô gần hạn FEFO):
      ├── Đủ tồn kho    ──▶ Trừ kho + Giao thuốc + Hướng dẫn dùng ──▶ [HOÀN TẤT]
      └── Thiếu/Hết lô  ──▶ Dừng xuất ──▶ Nhập bổ sung / Báo Admin & Bác sĩ xử lý
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** Màn Thu ngân đã hỗ trợ bật/tắt thuốc trước thanh toán, nhưng **chưa có nút UI thêm dịch vụ mới trực tiếp**, **chưa có UI tự thêm đơn thuốc ngoài đơn BS kê**, và **chưa có nút in đơn thuốc riêng** tại quầy Thu ngân.

---

## 5. BẢNG TRA CỨU NHANH 1 TRANG (ĐỐI CHIẾU TOÀN BỘ NHÁNH)

| Mã nhánh | Tình huống khách hàng | Bước chốt của Nhân viên Lễ tân (`Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt`) | Đẩy lên Bác sĩ khi nào? | Điểm lệch `[Code hiện tại]` cần lưu ý |
| :--- | :--- | :--- | :--- | :--- |
| **`1A`** | Tới quầy trong ca · Chưa TK & chưa hồ sơ | Tra cứu chéo Tên+NS → Tạo hồ sơ cố định (`Form LT-08`) → Đo MỚI Cân nặng/Chiều cao/Thân nhiệt/Triệu chứng (`Form LT-09`) → Vào `[CHỜ KHÁM]` | **Ngay lập tức** khi đủ HS & chỉ số ở `[CHỜ KHÁM]` | Còn sinh mã `PID`/`STT`, nhập cân nặng chung hồ sơ bé, chưa có tra cứu chéo & chưa tự tạo TK. |
| **`1B`** | Tới quầy trong ca · Đã có TK & hồ sơ bé | Tra Tên bé/SĐT chọn ĐÚNG bé → Kiểm tra TK khóa → Đo MỚI chỉ số (`Form LT-09`) → Vào `[CHỜ KHÁM]` (tự cập nhật chỉ số gần nhất sang TV1) | **Ngay lập tức** khi xác nhận vào `[CHỜ KHÁM]` | Kế thừa sẵn dị ứng & bệnh sử cũ; cần tách Cân nặng/Chiều cao đo mới mỗi lượt thay vì sửa hồ sơ gốc. |
| **`1C`** | Tới quầy trong ca · Đã có TK, đưa **bé mới** | Bấm `"Thêm bé cho gia đình này"` (`Form LT-08` khóa PH, cảnh báo trùng Tên+NS) → Đo MỚI chỉ số (`Form LT-09`) → Vào `[CHỜ KHÁM]` | **Ngay lập tức** khi xác nhận vào `[CHỜ KHÁM]` | `PatientModel::create()` đã tự nối TK theo SĐT; chưa chặn trùng Tên + Ngày sinh. |
| **`1D`** | Tới quầy · Đã có hẹn / tái khám hôm nay (`[CHƯA ĐẾN]`) | Đọc Tên bé+SĐT → Linh động nhận sớm/đúng/muộn/nhầm ngày → Thiếu HS vào `[ĐÃ ĐẾN - THIẾU THÔNG TIN]` (khóa TV1) → Bổ sung `LT-08` & đo mới `LT-09` → `[CHỜ KHÁM]` | **Ngay lập tức** khi đủ HS & chỉ số ở `[CHỜ KHÁM]` | `appointment_checkin` chưa tự đẩy Hàng đợi; chưa có `[ĐÃ ĐẾN - THIẾU THÔNG TIN]` & khóa tự sửa TV1. |
| **`2A`** | Từ xa · Đặt **Online** cho **ca chưa bắt đầu** | **Bỏ duyệt Online** → Đổ thẳng DS Lịch hẹn (ẩn cột trạng thái, Tab Lịch đã hủy có Hoàn tác) & DS Tiếp nhận `[CHƯA ĐẾN]`; lọc `[Chưa có lịch sử khám]` xóa hàng loạt; TK có lịch sử giới hạn 1 lịch/bé | **CHƯA đẩy** (chờ khách tới quầy → `1D`) | Còn giữ bước duyệt & luật `>= 20p`, tự tạo TK/hồ sơ `"Bé của..."`, chưa có bộ lọc Lịch sử khám & popup đổi lịch trùng bé. |
| **`2B`** | Từ xa · Gọi **Điện thoại** đặt hộ cho **ca chưa bắt đầu** | Khóa ca đang diễn ra (hỏi qua ngay → mời tới quầy Walk-in); nhập `Form LT-06` (3 loại lịch, `1..N BS` nối tiếp), đồng bộ lên TV1 nếu có TK | **CHƯA đẩy** (chờ khách tới quầy → `1D`) | Form tạo lịch tại quầy chưa hỗ trợ chọn nhiều BS nối tiếp & nút In phiếu hẹn; chưa khóa ca đang chạy. |
| **`3–4`** | Điều phối `[CHỜ KHÁM]` / Nhiều BS / CLS / Sau khám | Chuyển 1 ca/hàng loạt khi BS nghỉ; Hủy lượt lúc `[CHỜ KHÁM]` chuyển `[ĐÃ HỦY LƯỢT]` **khóa & ẩn bên BS** (+ đồng bộ TV1); Sửa-thêm dịch vụ & thuốc / Thu tiền / In đơn | Theo dõi đủ 1..N BS mới gộp 1 Hóa đơn | Chưa khóa/ẩn ca `[ĐÃ HỦY LƯỢT]` bên BS; nếu 1 BS trong nhóm nghỉ ngang chưa chốt sẽ giữ chờ chưa ra Hóa đơn. |
