# 🏥 LUỒNG KHÁCH HÀNG KHÁM TRONG NGÀY (BẢN TÓM TẮT TRỰC QUAN)

> **Phạm vi:** Phụ huynh đưa bé đi khám **NGAY TRONG NGÀY HÔM NAY** (đến thẳng phòng khám hoặc đặt hẹn cùng ngày).  
> **Chuẩn đối chiếu:** Khép kín 4 giai đoạn theo [Luồng_khám_bệnh.md](./Luồng_khám_bệnh.md).  
> **Quy ước nhãn vai trò:** `[KHÁCH]` Phụ huynh · `[LỄ TÂN]` Nhân viên tiếp nhận · `[BÁC SĨ]` Khám 3 bước · `[THU NGÂN]` & `[DƯỢC]` Sau khám.

---

## 1. TOÀN CẢNH 4 GIAI ĐOẠN (NHÌN NHANH 5 GIÂY)

```text
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 1 · PHÁT SINH NHU CẦU KHÁM HÔM NAY                      [KHÁCH]  │
│  • Đến thẳng quầy muốn khám ngay buổi đó (Walk-in)       ──▶ Nhóm 1A..1D   │
│  • Đặt hẹn trong ngày từ xa (Online Web / Nhờ nhân viên đặt hộ)      ──▶ Nhóm 2A..2B   │
└─────────────────────────────────────┬──────────────────────────────────────┘
                                      ▼
┌────────────────────────────────────────────────────────────────────────────┐
│ GIAI ĐOẠN 2 · KIỂM SOÁT · HỒ SƠ · CẤP STT HÀNG ĐỢI              [LỄ TÂN]   │
│  • Có mặt tại quầy: Tra SĐT ──▶ Tạo hồ sơ sổ sung thông tin (nếu thiếu) ──▶ Chọn BS  │
└─────────────────────────────────────┬──────────────────────────────────────┘
                     (Chỉ đẩy Bác sĩ SAU KHI đã có trang danh sách hàng đợi)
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
 ├── 1. ĐÃ CÓ MẶT TẠI QUẦY LỄ TÂN (Muốn khám ngay buổi này)
 │      ├── Đã có lịch hẹn hôm nay chưa?
 │      │    └── CÓ ──────────────────────────────────────────────▶ Nhánh [1D]
 │      └── CHƯA có lịch hẹn hôm nay ──▶ Tra cứu SĐT trên hệ thống:
 │           ├── Chưa có Tài khoản & Chưa có Hồ sơ bé ────────────▶ Nhánh [1A]
 │           ├── Đã có Tài khoản & Đã có Hồ sơ bé này ────────────▶ Nhánh [1B]
 │           └── Đã có Tài khoản nhưng đưa BÉ MỚI đi khám ────────▶ Nhánh [1C]
 │
 └── 2. CHƯA TỚI QUẦY (Đặt hẹn khám trong ngày từ xa)
        ├── Tự đặt ONLINE trên Website (Vãng lai / Đã có TK) ─────▶ Nhánh [2A]
        └── Gọi ĐIỆN THOẠI nhờ nhân viên đặt hộ ──────────────────▶ Nhánh [2B]
```

---

## 3. CHI TIẾT TỪNG NHÁNH ĐẾN KHÁM TRONG NGÀY

### NHÓM 1: KHÁCH ĐẾN TRỰC TIẾP QUẦY MUỐN KHÁM NGAY (WALK-IN)

#### 🔹 Nhánh [1A] — Khách mới hoàn toàn (Chưa có tài khoản & Chưa có hồ sơ)

```text
[KHÁCH]  Tới quầy báo khám ngay, đọc SĐT
   │
   ▼
[LỄ TÂN] Tra cứu SĐT ──▶ Không có dữ liệu (Xác nhận khách lần đầu)
   │
   ▼
[LỄ TÂN] Mở [Tạo Hồ Sơ Bệnh Nhi Mới] (Bỏ qua bước đặt hẹn)
   │      ├── Thu thập PH : Họ tên *, SĐT *
   │      ├── Thu thập Bé : Tên *, Ngày sinh *, Giới tính *, Cân nặng, Dị ứng
   │      └── Lưu hồ sơ   ──▶ Cấp mã bệnh nhi (PID-xxxx)
   │
   ▼
[LỄ TÂN] Mở [Tiếp Nhận Ngay]
   │      ├── Đo & nhập: Thân nhiệt (°C) + Triệu chứng hôm nay
   │      ├── Chọn 1..N Bác sĩ (khóa BS đang nghỉ; báo thời gian chờ dự kiến)
   │      ├── Kiểm tra dấu hiệu nặng (Sốt ≥ 39°C / khó thở / co giật):
   │      │    ├── CÓ    ──▶ Gắn [ƯU TIÊN TRIAGE] ──▶ Lên đầu hàng đợi
   │      │    └── KHÔNG ──▶ Xếp xen kẽ với khách đã hẹn đúng giờ
   │      └── Xác nhận ──▶ Mở bệnh án [CHỜ KHÁM] + Cấp STT vào Hàng đợi
   │
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Bác sĩ khám 3 bước ──▶ Quay lại Nhân viên chốt đơn)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:**
> - Form tạo hồ sơ tại quầy chỉ tạo hồ sơ bé, **chưa tự tạo tài khoản đăng nhập** cho SĐT mới (khách muốn xem Sổ Y bạ sau khám sẽ tự đăng ký bằng SĐT đó).
> - Popup Tiếp nhận chưa hiện số ca chờ cạnh tên BS và chưa có nút tích Triage ngay bên trong (bật ưu tiên ở bảng Hàng đợi ngay sau khi cấp STT).

---

#### 🔹 Nhánh [1B] — Khách quen (Đã có tài khoản & Đã có hồ sơ bé này)

```text
[KHÁCH]  Tới quầy đọc SĐT (hoặc Tên bé / Mã PID), báo khám ngay
   │
   ▼
[LỄ TÂN] Tra cứu SĐT ──▶ Hiện danh sách các bé thuộc gia đình
   │      ├── Đối chiếu ĐÚNG [Tên bé + Ngày sinh] (tránh nhầm anh/chị em)
   │      └── Kiểm tra trạng thái TK:
   │           ├── TK đang bị khóa ──▶ Báo quản lý xử lý trước khi tiếp nhận
   │           └── TK bình thường  ──▶ Bấm [Tiếp Nhận] trên đúng bé
   │
   ▼
[LỄ TÂN] Popup Tiếp nhận tự KHÓA CỨNG (Tên bé, SĐT, Tên PH) chống sửa nhầm
   │      ├── Chỉ nhập mới: Thân nhiệt (°C) + Triệu chứng buổi hôm nay
   │      ├── Chọn 1..N Bác sĩ còn trực + Gắn Triage (nếu nặng)
   │      └── Xác nhận ──▶ Cấp STT vào Hàng đợi (kế thừa sẵn dị ứng & lịch sử cũ)
   │
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Sau khám tự đồng bộ Sổ Y bạ vào tài khoản phụ huynh)
```

---

#### 🔹 Nhánh [1C] — Phụ huynh đã có tài khoản, nhưng đưa BÉ MỚI đi khám

```text
[KHÁCH]  Đã có TK từ bé lớn, hôm nay đưa bé nhỏ (lần đầu) tới khám ngay
   │
   ▼
[LỄ TÂN] Tra cứu SĐT ──▶ Chỉ thấy bé lớn, CHƯA có tên bé nhỏ
   │      └── ⛔ TUYỆT ĐỐI KHÔNG bấm Tiếp nhận đè lên hồ sơ bé lớn!
   │
   ▼
[LỄ TÂN] Bấm [Tạo Hồ Sơ Bệnh Nhi Mới]
   │      ├── Nhập đúng SĐT phụ huynh hiện có + Thông tin bé nhỏ
   │      └── Hệ thống tự gắn bé nhỏ vào CHUNG 1 tài khoản phụ huynh cũ
   │
   ▼
[LỄ TÂN] Bấm [Tiếp Nhận] trên hồ sơ bé mới ──▶ Nhập thân nhiệt, chọn BS ──▶ Cấp STT
   │
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Từ nay TK phụ huynh quản lý riêng cả 2 bé)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** `PatientModel::create()` đã tự gắn bé mới vào tài khoản phụ huynh theo SĐT, nhưng **chưa cảnh báo trùng** nếu nhân viên lỡ nhập trùng Tên + Ngày sinh bé cũ.

---

#### 🔹 Nhánh [1D] — Khách tới quầy và ĐÃ CÓ lịch hẹn hôm nay

```text
[KHÁCH]  Tới quầy đọc SĐT (đã đặt Online hoặc gọi điện trước đó trong ngày)
   │
   ▼
[LỄ TÂN] Tra cứu SĐT ──▶ Khớp phiếu hẹn trong ngày ──▶ Xử lý theo trạng thái:
   │
   ├── (A) Phiếu ĐÃ XÁC NHẬN:
   │       ├── Đến đúng giờ (±15p) ──▶ Tiếp nhận ngay ──▶ Cấp STT ưu tiên lịch hẹn
   │       ├── Đến sớm (>30p)      ──▶ BS rảnh: khám luôn | BS đông: hẹn chờ gần giờ
   │       ├── Đến trễ khung giờ   ──▶ Xếp cuối hàng khung thực tế / đổi BS trống
   │       └── Hẹn nhóm nhiều BS   ──▶ Nạp đủ tất cả BS vào 1 STT + N bệnh án
   │
   └── (B) Phiếu Online sát giờ đang CHỜ XÁC NHẬN:
           └── [CHECK-IN GỘP 1 BƯỚC]:
                • Bổ sung đủ thông tin bé (nếu khách vãng lai đặt thiếu)
                • Xác nhận phiếu + Đẩy thẳng Hàng đợi (KHÔNG tạo ca trùng mới)
   │
   ▼
[TIẾP TỤC] ──▶ Sang Mục 4 (Vào Hàng đợi ──▶ Bác sĩ khám ──▶ Thu ngân/Dược)
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** Bấm Tiếp nhận tại màn **Tiếp nhận & Hàng đợi** (`checkin_patient`) sẽ tự khớp lịch và cấp STT; nhưng bấm check-in ở trang **Quản lý Lịch hẹn** (`appointment_checkin`) hiện **chưa tự cấp STT**.

---

### NHÓM 2: KHÁCH ĐẶT HẸN KHÁM TRONG NGÀY TỪ XA (CHƯA ĐẾN QUẦY)

#### 🔹 Nhánh [2A] — Tự đặt ONLINE trong ngày (Sáng đặt chiều khám / Đặt sát giờ)

```text
[KHÁCH]  Chọn ngày = HÔM NAY trên Website:
   │      ├── Khách vãng lai : Nhập Tên PH, SĐT, khung giờ (≥ giờ hiện tại), BS
   │      └── Khách có TK    : Đăng nhập ──▶ Chọn bé có sẵn ──▶ Chọn 1 hoặc ≥ 2 BS
   │
   ├── [QUY TẮC SÁT GIỜ (Cut-off)]:
   │      ├── Khung hiện tại còn ≥ 20p ──▶ Cho phép đặt khung này
   │      └── Sắp hết khung (< 20p)    ──▶ Gợi ý chuyển sang khung kế tiếp
   │
   ▼
[LỄ TÂN] BẮT BUỘC KIỂM SOÁT ĐƠN ONLINE:
   │      ├── Gọi xác minh (chốt tên bé/BS nếu khách vãng lai)
   │      ├── Thông tin ảo / khách đổi ý ──▶ Đánh dấu [ĐÃ HỦY] (Kết thúc)
   │      └── Hợp lệ ──▶ [XÁC NHẬN GIỮ CHỖ] (⛔ CHƯA đẩy lên Bác sĩ tránh "ca ma")
   │
   ├── [THEO DÕI TRƯỚC GIỜ KHÁM]:
   │      ├── Trước giờ hẹn 60p   ──▶ Nhắc lịch Zalo/SMS (Đi / Đổi giờ)
   │      └── Quá hẹn + 30p vắng  ──▶ [HỦY VẮNG] nhả slot cho khách tại quầy
   │
   ▼
[KHI KHÁCH TỚI QUẦY THỰC TẾ] ──▶ Chuyển sang Nhánh [1D] để đo sinh hiệu & cấp STT
```
> ⚠️ **Lưu ý `[Code hiện tại]`:** Khách vãng lai đặt Online hiện đang bị hệ thống **tự tạo sẵn TK + hồ sơ bé tạm (`"Bé của..."`)** ngay khi bấm đặt, tự đẩy slot nếu đầy, và chưa chặn SĐT của tài khoản đang bị khóa.

---

#### 🔹 Nhánh [2B] — Gọi ĐIỆN THOẠI nhờ Nhân viên đặt hộ trong ngày

```text
[KHÁCH]  Gọi điện hỏi khám trong ngày hôm nay
   │
   ▼
[LỄ TÂN] Nhập SĐT trên form đặt nhanh (< 30 giây):
   │      ├── Có hồ sơ cũ? ──▶ Chọn đúng bé (hoặc ghi nhận tên bé mới)
   │      ├── Khách mới?   ──▶ Ghi nhanh Tên PH, SĐT, Tên bé (bổ sung khi tới quầy)
   │      ├── Đã có lịch hôm nay? ──▶ Dời lịch cũ (KHÔNG tạo 2 phiếu trùng)
   │      └── Vì là OFFLINE ──▶ BỎ QUA bước chờ duyệt ──▶ Lưu [ĐÃ XÁC NHẬN] ngay
   │
   ├── Hẹn khung sau (VD: gọi sáng hẹn chiều) ──▶ Giữ chỗ, gửi mã hẹn qua SĐT
   └── Hỏi "qua khám ngay được không?"        ──▶ Báo số ca chờ + giữ slot hiện tại
   │
   ▼
[KHI KHÁCH TỚI QUẦY THỰC TẾ] ──▶ Chuyển sang Nhánh [1D] để bổ sung hồ sơ & cấp STT
```

---

## 4. GIAI ĐOẠN 3, GIAI ĐOẠN 4 & CÁC NHÁNH RẼ PHÁT SINH TRONG BUỔI

### 🩺 A. Khi bé đã có STT ──▶ Giai đoạn 3 (Bác sĩ) & Rẽ nhánh ngoại lệ

```text
[HÀNG ĐỢI CÓ STT]
 │
 ├── ⚡ Ngoại lệ lúc chờ:
 │    ├── Bé trở nặng / sốt cao   ──▶ [LỄ TÂN] Bật [ƯU TIÊN TRIAGE] ──▶ Đẩy đầu hàng
 │    ├── Bác sĩ nghỉ đột xuất   ──▶ [LỄ TÂN] Chuyển ca hàng loạt / Đổi buổi
 │    └── Khách vắng / bỏ về     ──▶ [LỄ TÂN] Hủy STT + bệnh án nháp ──▶ [DỪNG]
 │
 ▼
[BÁC SĨ] Gọi STT vào phòng ──▶ THỰC HIỆN KHÁM 3 BƯỚC:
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

| Mã nhánh | Tình huống khách hàng | Bước chốt của Nhân viên Lễ tân | Đẩy lên Bác sĩ khi nào? | Điểm lệch `[Code hiện tại]` cần lưu ý |
| :--- | :--- | :--- | :--- | :--- |
| **`1A`** | Tới quầy · Chưa TK & chưa hồ sơ | Tạo hồ sơ bé mới → Đo thân nhiệt → Chọn BS → Cấp STT | **Ngay lập tức** sau khi cấp STT | Chưa tự tạo TK đăng nhập; Triage bật ở bảng Hàng đợi sau check-in. |
| **`1B`** | Tới quầy · Đã có TK & hồ sơ bé | Tra SĐT chọn ĐÚNG bé → Chỉ nhập thân nhiệt/triệu chứng → Cấp STT | **Ngay lập tức** sau khi cấp STT | Kế thừa thẳng dị ứng & bệnh sử cũ; khóa cứng Tên/SĐT/PH chống sửa nhầm. |
| **`1C`** | Tới quầy · Đã có TK, đưa **bé mới** | Tạo hồ sơ bé mới cùng SĐT PH (tự nối chung TK) → Cấp STT | **Ngay lập tức** sau khi cấp STT | `PatientModel::create()` đã tự nối TK theo SĐT; chưa chặn trùng tên+ngày sinh. |
| **`1D`** | Tới quầy · Đã có hẹn hôm nay | Khớp hẹn → Check-in gộp (nếu chờ duyệt) + bổ sung hồ sơ → Cấp STT | **Ngay lập tức** sau khi cấp STT | Phải check-in ở màn *Hàng đợi* (`checkin_patient`) mới tự cấp STT. |
| **`2A`** | Từ xa · Đặt **Online** trong ngày | **Bắt buộc xác nhận** giữ chỗ → Nhắc lịch 60p → Quá 30p hủy nhả slot | **CHƯA đẩy** (chờ khách tới quầy → `1D`) | Khách vãng lai Online đang bị tự tạo TK + hồ sơ `"Bé của..."` quá sớm. |
| **`2B`** | Từ xa · Gọi **Điện thoại** đặt hộ | Nhập nhanh 4 trường, chống trùng → **Bỏ qua duyệt** → Giữ chỗ | **CHƯA đẩy** (chờ khách tới quầy → `1D`) | Bổ sung đủ thông tin hồ sơ & thân nhiệt khi khách thực sự đến quầy. |
| **`3–4`** | Triage / Nhiều BS / CLS / Sau khám | Đẩy đầu hàng / Chuyển ca hàng loạt / Sửa-thêm dịch vụ & thuốc / Thu tiền / In đơn | Theo dõi đủ 1..N BS mới gộp 1 Hóa đơn | Nếu 1 BS trong nhóm nghỉ ngang chưa chốt sẽ giữ chờ chưa xuất Hóa đơn. |
