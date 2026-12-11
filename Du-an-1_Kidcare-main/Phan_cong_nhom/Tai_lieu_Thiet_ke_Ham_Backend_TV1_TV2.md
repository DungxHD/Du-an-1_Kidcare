# 🛠️ TÀI LIỆU THIẾT KẾ BACKEND, DANH MỤC HÀM & LOGIC XỬ LÝ (TV1 + TV2)

> **Dự án:** Hệ thống Quản lý Phòng khám Nhi khoa **KidCare**  
> **Nguồn đặc tả duy nhất (Single Source of Truth):** [Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt](./Ket_qua_phan_tich_Gop_TV1_TV2_Dong_bo.txt)  
> **Bộ mã nguồn PHP 8.x tương ứng:**  
> - Nạp chung 1 dòng: [KhoiTaoBackend.php](./Backend_TV1_TV2/KhoiTaoBackend.php)  
> - Tầng 1 — Kiểm tra dữ liệu, 3 ca Admin, Phân trang & CSDL: [BoKiemTraDuLieu.php](./Backend_TV1_TV2/BoKiemTraDuLieu.php)  
> - Tầng 2 — Nghiệp vụ Khách hàng (`KH-1`, `KH-2`, `KH-3`): [NghiepVuKhachHang.php](./Backend_TV1_TV2/NghiepVuKhachHang.php)  
> - Tầng 3 — Nghiệp vụ Nhân viên Lễ tân (`LT-1` → `LT-5`): [NghiepVuLeTan.php](./Backend_TV1_TV2/NghiepVuLeTan.php)

---

## 1. HỢP ĐỒNG GIAO TIẾP CHUẨN GIỮA BACKEND (BẠN) ↔ FRONTEND UI (THÀNH VIÊN "G")

Để thành viên **"G"** thiết kế giao diện độc lập mà khi ghép code không phải sửa lại câu lệnh `if/else` trên UI, **100% các hàm nghiệp vụ** đều trả về đúng **1 cấu trúc mảng PHP duy nhất** (và xuất JSON y hệt khi gọi bằng AJAX `fetch` thông qua `BoKiemTraDuLieu::tra_ve_json()`):

```php
[
    'thanh_cong'      => true | false,            // true khi xử lý hợp lệ (kể cả danh sách rỗng), false khi có lỗi
    'ma_ket_qua'      => 'THANH_CONG',            // Mã rẽ nhánh cho UI (VD: DANH_SACH_RONG, TRUNG_LICH_BE, CA_DANG_DIEN_RA...)
    'thong_bao'       => 'Câu thông báo tiếng Việt thân thiện hiển thị trực tiếp cho người dùng',
    'loi_theo_truong' => [                        // Dùng tô viền đỏ & hiện lỗi ngay dưới đúng ô input
        'so_dien_thoai' => 'Số điện thoại không hợp lệ...',
    ],
    'du_lieu'         => [...],                   // Dữ liệu trả về (danh sách dòng, chi tiết lịch cũ, thống kê tổng quan...)
    'phan_trang'      => [                        // Có mặt ở mọi hàm trả danh sách (null với hàm thêm/sửa/xóa)
        'trang_hien_tai'    => 1,
        'so_dong_moi_trang' => 15,
        'tong_so_dong'      => 100,
        'tong_so_trang'     => 7,
        'vi_tri_bat_dau'    => 0,
        'stt_bat_dau'       => 1,
        'co_trang_truoc'    => false,
        'co_trang_sau'      => true,
    ],
]
```

---

## 2. PHÂN TÍCH CHUYÊN SÂU CÁC QUY TẮC KỸ THUẬT & XỬ LÝ TÌNH HUỐNG

### 2.1. Cơ chế Tìm kiếm tối ưu (Live Search vs Nhấn Enter)
- **Phân tích so sánh:**
  - *Chỉ dùng khớp chính xác + nhấn Enter:* Rất bất tiện ở quầy Lễ tân khi phụ huynh đang bế trẻ khóc; nhân viên gõ thiếu dấu (`"khoi"` thay vì `"Khôi"`) hoặc chỉ nhớ 4 số cuối SĐT (`"4001"`) sẽ không ra kết quả.
  - *Chỉ dùng Live Search không giới hạn:* Nếu database có 5.000 bệnh nhi mà mỗi phím gõ lại tải toàn bộ bản ghi sẽ gây giật lag trình duyệt và tốn tải CSDL.
- **Giải pháp tối ưu đã cài đặt (`tra_cuu_khach_hang_truc_tiep`, `lay_danh_sach_lich_hen_le_tan`):**
  1. **Tương thích kép:** Hỗ trợ **Live Search** (Frontend "G" gọi AJAX sau debounce `250ms` khi người dùng gõ, truyền `$che_do_live_search = true` → Backend trả tối đa **`15 kết quả đầu`** phản hồi tức thì) **VÀ** vẫn hỗ trợ nhấn `Enter` / nộp form lọc truyền thống (`$che_do_live_search = false` → trả đầy đủ kèm phân trang `15 dòng/trang`).
  2. **Không phân biệt dấu & hoa/thường:** Chuẩn hóa chuỗi qua `BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau()` và tự động quy đổi SĐT nếu nhân viên dán `+84...`, đảm bảo chạy đồng nhất 100% trên cả MySQL 8.0 lẫn SQLite.

### 2.2. Validate Số điện thoại & Giấy tờ tùy thân
- **Bài toán thực tế:** Phụ huynh đăng ký trên điện thoại thường dùng tự động điền (autofill) hoặc sao chép từ danh bạ nên rất hay phát sinh khoảng trắng (`0909 123 456`), dấu chấm (`0909.123.456`), hoặc mã vùng quốc tế (`+84909123456` / `84909123456`). Nếu báo lỗi cứng sẽ làm người lớn tuổi khó thao tác.
- **Giải pháp đã cài đặt (`chuan_hoa_va_kiem_tra_sdt`, `kiem_tra_cccd_tuy_chon`):**
  - Bước 1: Tự động xóa toàn bộ khoảng trắng, dấu `.`, `-`, `(`, `)`.
  - Bước 2: Nếu chuỗi bắt đầu bằng `+84` hoặc bắt đầu bằng `84` với đúng 11 chữ số → tự động chuyển đổi thành đầu `0`.
  - Bước 3: Kiểm tra đúng **10 chữ số di động Việt Nam hợp lệ** qua Regex `/^0(3|5|7|8|9)[0-9]{8}$/`.
  - Bước 4: Luôn lưu xuống CSDL duy nhất định dạng chuẩn `0xxxxxxxxx` → tuyệt đối không phát sinh lỗi trùng 2 tài khoản cùng một người (`+84909...` và `0909...`).
  - Riêng **CCCD** (tùy chọn ở `Form KH-04` & `LT-08`): cho phép để trống; nếu có nhập thì lọc khoảng trắng và kiểm tra đúng **12 chữ số** (`/^[0-9]{12}$/`).

### 2.3. Bảo mật & Validate Mật khẩu (Cân bằng An toàn vs Thân thiện cho Phụ huynh)
- **Mã hóa 1 chiều vs 2 chiều:**
  - *Tuyệt đối KHÔNG dùng mã hóa 2 chiều (AES/Base64):* Nếu lộ khóa giải mã hoặc bị xâm nhập CSDL, toàn bộ mật khẩu gốc của phụ huynh bị đọc ngược hoàn toàn.
  - *Bắt buộc dùng mã hóa 1 chiều (One-way Hashing):* Cài đặt bằng hàm chuẩn tích hợp của PHP `password_hash($mat_khau, PASSWORD_BCRYPT)` (tự sinh muối `salt` ngẫu nhiên từng tài khoản) và đối chiếu bằng `password_verify()` chống tấn công đo thời gian.
- **Ràng buộc phù hợp Phụ huynh / Người giám hộ (`kiem_tra_mat_khau`):**
  - Độ dài **`6 – 64 ký tự`**, không cho mật khẩu rỗng / toàn khoảng trắng / khoảng trắng thừa ở đầu hoặc cuối.
  - **Không ép buộc** phải có đồng thời chữ hoa + chữ thường + số + ký tự đặc biệt (vì phụ huynh/ông bà đăng ký trên điện thoại khi con đang sốt rất dễ gõ sai và bỏ cuộc).
  - **Bù đắp an toàn bằng lớp chống dò mật khẩu (Brute-force Protection):** Hàm `kiem_tra_khoa_dang_nhap_tam_thoi()` & `ghi_nhan_dang_nhap_sai()` tự động đếm theo định danh đăng nhập trên `$_SESSION`; nếu nhập sai **5 lần liên tiếp** sẽ tạm khóa đăng nhập trong **5 phút (300 giây)** và thông báo rõ số phút còn lại.

### 2.4. Xử lý Danh sách rỗng (Empty State) & Phân trang cho danh sách lớn (`100+` bản ghi)
- **Danh sách rỗng (0 bản ghi):**
  - Tuyệt đối không trả lỗi HTTP 404/500 hay giá trị `null` gây lỗi `foreach` bên giao diện của "G".
  - Trả về `thanh_cong = true`, `ma_ket_qua = 'DANH_SACH_RONG'`, `du_lieu = []` kèm `thong_bao` đúng ngữ cảnh (VD: *"Không tìm thấy lịch hẹn nào khớp bộ lọc hiện tại"* hoặc *"Bạn chưa có hồ sơ bệnh nhi nào. Bấm + Thêm hồ sơ bé hoặc đặt lịch nhanh ngay"*).
- **Phân trang (`chuan_hoa_phan_trang`):**
  - Khi danh sách có 100+ bản ghi (Danh sách Lịch hẹn, Danh sách Khách hàng, Lịch hẹn của Phụ huynh, Bảng Tiếp nhận hôm nay): tự động chia trang mặc định **`15 dòng/trang`** (cho phép UI truyền `so_dong_moi_trang` tối đa `50`).
  - Tự kẹp tham số trang an toàn: nếu người dùng sửa URL thành `?trang=-3` hoặc `?trang=999` → tự động đưa về `1` hoặc `tong_so_trang` mà không bao giờ lỗi.
  - Tự tính sẵn cột **`stt_dong`** liên tục qua các trang (`trang 1: 1..15`, `trang 2: 16..30`) đúng Quy ước 4 ("cột STT chỉ dùng đếm dòng trên bảng, không phát phiếu STT").

### 2.5. Ma trận xử lý toàn bộ nhánh `else` & Ngoại lệ nghiệp vụ

| Tình huống thất bại / Nhánh `else` | Mã kết quả (`ma_ket_qua`) | Cách Backend xử lý & Thông điệp trả về cho UI ("G") |
| :--- | :--- | :--- |
| **Đăng ký:** Thiếu/sai định dạng trường | `LOI_DU_LIEU` | Trả mảng `loi_theo_truong` gắn đúng từng ô (`ho_ten`, `so_dien_thoai`, `mat_khau`, `nhap_lai_mat_khau`, `ngay_sinh_be`...). |
| **Đăng ký:** SĐT đã có tài khoản | `TRUNG_SO_DIEN_THOAI` | Chặn tạo trùng, trả `du_lieu['chuyen_sang_dang_nhap'] = true` để UI hiện nút chuyển thẳng sang trang Đăng nhập. |
| **Đăng nhập:** Sai tài khoản hoặc mật khẩu | `SAI_THONG_TIN_DANG_NHAP` | Trả thông báo chung (không nói rõ sai SĐT hay sai MK để chống dò tài khoản) kèm `so_lan_con_lai`. |
| **Đăng nhập:** Sai 5 lần liên tiếp | `KHOA_DANG_NHAP_TAM_THOI` | Tạm khóa 5 phút, trả `so_giay_con_lai` để UI hiển thị đếm ngược. |
| **Đăng nhập / Đặt lịch:** Tài khoản bị Admin khóa | `TAI_KHOAN_BI_KHOA` | Chặn đặt Online và trả kèm `ly_do_khoa` rõ ràng. |
| **Đổi mật khẩu:** Sai mật khẩu cũ / Trùng mật khẩu cũ | `SAI_MAT_KHAU_CU` / `MAT_KHAU_MOI_TRUNG_CU` | Gắn lỗi đúng ô `mat_khau_cu` hoặc `mat_khau_moi`. |
| **Đặt lịch:** Ngày quá khứ / Ngoài giờ 3 ca Admin | `NGAY_QUA_KHU` / `NGOAI_KHUNG_GIO_CA` | Chặn lưu, trả kèm `danh_sach_ca` hiện hành để UI hiển thị giờ làm việc. |
| **Đặt lịch trong ngày:** Chọn ca đang diễn ra | `CA_DANG_DIEN_RA` (KH) / `CHUYEN_WALK_IN_LT4` (LT) | Khóa đặt lịch cho ca đang chạy (Quy ước 1); phía Lễ tân trả thêm `so_ca_cho_theo_bac_si` để báo giờ chờ & mời tiếp nhận trực tiếp Luồng LT-4. |
| **Đặt lịch:** Bác sĩ đang nghỉ / Slot đã kín / Nhóm `>= 2 BS` không xếp nối tiếp được | `BAC_SI_DANG_NGHI` / `KHUNG_GIO_DA_KIN` / `KHONG_XEP_DUOC_NOI_TIEP` | Báo rõ tên bác sĩ bận/nghỉ; nếu đang trong Transaction đặt nhiều BS thì `rollBack()` toàn bộ (không lưu nửa vời 1 BS). |
| **Đặt lịch (TK đã có lịch sử khám):** Chọn trùng bé đang có lịch mở | `TRUNG_LICH_BE` | **Không tạo trùng!** Trả `can_xac_nhan_doi_lich = true` cùng chi tiết `lich_cu` (gồm `loai_lich_hen`, ngày, giờ, BS) để UI bật Popup hỏi *"Đồng ý đổi lịch / Giữ lịch cũ"*. |
| **Sửa / Đổi / Hủy lịch (Khách hàng):** Còn `< 60 phút` hoặc đã Check-in | `KHOA_DOI_LICH` / `KHOA_HUY_LICH` | Khóa cứng ngay khi quầy chuyển `DA_DEN_THIEU_THONG_TIN` / `CHO_KHAM` hoặc sát giờ `< 60p`. |
| **Hoàn tác lịch đã hủy (Lễ tân):** Slot cũ đã kín hoặc ca đã bắt đầu | `SLOT_CU_KHONG_KHA_DUNG` | Trả lại `du_lieu_lich_cu` để UI mở nhanh Form đặt lại ngày/giờ mới từ dữ liệu cũ. |
| **Check-in (Lễ tân):** Khách đi nhầm ngày hẹn | `KHACH_DI_NHAM_NGAY` | Trả thông tin ngày cũ để UI mở `Form LT-07` chọn Dời về hôm nay hoặc Giữ lịch cũ. |
| **Hàng đợi:** Đổi BS / Hủy lượt khi bé đã vào `DANG_KHAM` trở đi | `KHOA_CHUYEN_BS` / `KHOA_HUY_LUOT` | Chặn tuyệt đối mọi thao tác đổi/hủy sau khi bác sĩ đã bắt đầu khám. |
| **Lỗi CSDL bất ngờ (mất kết nối, deadlock)** | `LOI_HE_THONG` | `rollBack()` giao dịch an toàn, tuyệt đối không để lộ câu SQL thô lên giao diện người dùng. |

---

## 3. BẢNG ÁNH XẠ 17 FORM (`KH-01..07` & `LT-01..10`) SANG ĐÚNG HÀM BACKEND

### 3.1. Nhóm Khách hàng — Class `NghiepVuKhachHang` (`NghiepVuKhachHang.php`)

| Luồng / Form | Tên hàm Backend (Tiếng Việt không dấu) | Vai trò & Logic chính |
| :--- | :--- | :--- |
| **KH-1 / Form KH-01** | `dang_ky_tai_khoan_phu_huynh($ket_noi, $du_lieu)` | Đăng ký TK Phụ huynh mới, mã hóa Bcrypt, chặn trùng SĐT, tạo bé ban đầu tùy chọn, tự nối lịch vãng lai cũ cùng SĐT. |
| **KH-1 / Form KH-02** | `dat_lich_nhanh_khach_vang_lai($ket_noi, $du_lieu)` | Đặt nhanh không đăng nhập, khóa ca đang diễn ra, hỗ trợ Khám thường / 1..N BS nối tiếp, không tạo hồ sơ giả (`ma_benh_nhi = NULL`), gắn nhãn `CHUA_CO_LICH_SU_KHAM`. |
| **KH-2 / Form KH-03** | `dang_nhap_cong_phu_huynh($ket_noi, $dinh_danh, $mat_khau)` | Đăng nhập SĐT/Username/Email + Bcrypt, chống sai 5 lần/5 phút, kiểm tra TK bị khóa, nhận diện sẵn số bé & lịch sử khám. |
| **KH-2 (Bảo mật)** | `doi_mat_khau_phu_huynh($ket_noi, $ma_tk, $cu, $moi, $nhap_lai)` | Đổi mật khẩu an toàn, xử lý đủ lỗi sai MK cũ / trùng MK cũ / nhập lại không khớp. |
| **KH-2 / Hồ sơ bé** | `lay_danh_sach_ho_so_be($ket_noi, $ma_tk)` | Lấy danh sách các bé kèm tuổi tự tính & Cân nặng/Chiều cao gần nhất chỉ đọc (`Empty State` chuẩn). |
| **KH-2 / Form KH-04** | `luu_ho_so_benh_nhi_co_dinh($ket_noi, $ma_tk, $du_lieu, $ma_be)` | Thêm/sửa hồ sơ bé cố định (gộp chung 1 trường `ghi_chu_ho_so`, bỏ Nhóm máu) & 4 trường mở rộng phụ huynh (khớp `LT-08`), chặn trùng bé cùng nhà, không cho sửa đè chỉ số y khoa. |
| **KH-2 / Hồ sơ bé** | `xoa_ho_so_benh_nhi($ket_noi, $ma_tk, $ma_be)` | Chặn xóa cứng khi bé đã có lịch sử khám (`so_lan_kham > 0`) hoặc còn lịch hẹn đang mở. |
| **KH-2 / Form KH-05** | `dat_lich_online_da_dang_nhap($ket_noi, $ma_tk, $du_lieu)` | Đặt lịch 3 loại (`KHAM_THUONG`, `DICH_DANH_BS` 1..N BS nối tiếp, `TAI_KHAM`); cho đặt nhanh nếu chưa có hồ sơ bé; luật `1 lịch mở/bé` + Popup đổi lịch trùng bé cho nhóm có lịch sử khám. |
| **KH-2 / KidBot AI** | `xu_ly_dat_lich_kidbot_ai($ket_noi, $ma_tk, $tin_nhan, &$phien)` | Máy trạng thái 6 bước (`Bé → Triệu chứng → BS → Ngày → Giờ → Xác nhận`), gõ `"hủy"`/`"dừng"` thoát ở mọi bước, tự đổ tóm tắt vào ghi chú. |
| **KH-3 / Xem lịch** | `lay_danh_sach_lich_hen_cua_khach($ket_noi, $ma_tk, $bo_loc)` | Xem toàn bộ lịch (tự đặt + đặt hộ + tái khám) có phân trang, trạng thái đồng bộ real-time từ TV2 & cờ `duoc_phep_doi_lich`/`duoc_phep_huy_lich`. |
| **KH-3 / Form KH-06** | `doi_lich_hoac_them_ghi_chu_cua_khach($ket_noi, $ma_tk, $id, $du_lieu)` | Đổi ngày/giờ (khóa khi `< 60p` hoặc đã check-in; xếp nối tiếp lại cả nhóm nếu nhiều BS) hoặc thêm ghi chú gửi BS + báo real-time TV2. |
| **KH-3 / Form KH-07** | `huy_lich_hen_cua_khach($ket_noi, $ma_tk, $id, $ly_do)` | Chủ động hủy lịch có lý do (*), nhả slot, đẩy vào Tab `"Lịch đã hủy"` bên TV2 & báo real-time. |

### 3.2. Nhóm Nhân viên Lễ tân — Class `NghiepVuLeTan` (`NghiepVuLeTan.php`)

> **Ánh xạ 6 Trang Nhân viên (Phần I.2):** Trang 1 `Trang Tổng quan` → `lay_thong_ke_trang_tong_quan_hom_nay`; Trang 2 `Danh sách khám` → `LT-3, LT-4, LT-5`; Trang 3 `Quản lý lịch hẹn` → `LT-1, LT-2`; Trang 4–6 (`Quản lý hóa đơn`, `Quản lý thuốc`, `Quản lý dịch vụ & vật tư`) thuộc GĐ 4.

| Trang / Luồng / Form | Tên hàm Backend (Tiếng Việt không dấu) | Vai trò & Logic chính |
| :--- | :--- | :--- |
| **Trang 1 — Trang Tổng quan** | `lay_thong_ke_trang_tong_quan_hom_nay($ket_noi)` | Thống kê nhanh trong ngày: số lịch hẹn (trong ngày / ngày khác / chưa có lịch sử khám / đã hủy) & số ca trên **Danh sách khám** hôm nay theo đầy đủ từng trạng thái (chừa sẵn `doanh_thu_hoa_don = null` cho GĐ 4). |
| **Đồng bộ ngày khám** | `tu_dong_dong_bo_lich_trong_ngay($ket_noi)` | Tự chuyển lịch đến ngày `DA_DAT_LICH → CHUA_DEN` và chuyển lịch quá khung giờ sang `KHACH_VANG_MAT` (+ báo TV1). |
| **Trang 3 · LT-1 / Form LT-01** | `lay_danh_sach_lich_hen_le_tan($ket_noi, $bo_loc)` | Bảng DS Lịch hẹn ẩn cột trạng thái (Tab `HIEU_LUC`) + Tab `DA_HUY`; Bộ lọc **Lịch sử khám** (`CHUA_CO_LICH_SU_KHAM` / `DA_CO_LICH_SU_KHAM`), tìm không dấu, phân trang 15 dòng/trang & thống kê nhanh. |
| **Trang 3 · LT-1 / Form LT-02** | `sua_hoac_doi_lich_hen_tai_le_tan($ket_noi, $ma_nv, $id, $du_lieu)` | Sửa thông tin, đổi ngày/giờ/BS theo 3 ca trống (hỗ trợ khách vãng lai qua hotline); khóa đổi giờ khi đã vào `CHO_KHAM`; đồng bộ TV1. |
| **Trang 3 · LT-1 / Form LT-03** | `huy_lich_hen_le_tan($ket_noi, $ma_nv, $id, $ly_do, $ghi_chu)` | Hủy 1 lịch vào Tab `"Lịch đã hủy"`; nếu bé đang `CHO_KHAM` tự gọi `huy_luot_hang_doi()` để khóa & ẩn bên Bác sĩ. |
| **Trang 3 · LT-1 / Form LT-01, 03** | `xoa_hoac_huy_hang_loat_lich_spam($ket_noi, $ma_nv, $ds_id, $ly_do)` | Tích chọn nhiều lịch (từ lọc `[Chưa có lịch sử khám]`) để Xóa/Hủy hàng loạt trong Transaction. |
| **Trang 3 · LT-1 / Form LT-03** | `hoan_tac_hoac_dat_lai_lich_da_huy($ket_noi, $ma_nv, $id, $ngay, $gio)` | Khôi phục lịch từ Tab `"Lịch đã hủy"` sau khi kiểm tra lại 3 ca & slot trống (nếu kín trả dữ liệu cũ để đặt lại giờ mới); đồng bộ TV1. |
| **Trang 3 · LT-1 / Form LT-04** | `xu_ly_bac_si_nghi_dot_xuat($ket_noi, $ma_nv, $ma_bs, ...)` | Đánh dấu BS nghỉ, liệt kê lịch ảnh hưởng kèm SĐT gọi báo, gợi ý BS cùng chuyên khoa & xử lý Chuyển BS / Dời ngày / Hủy (+ đồng bộ TV1). |
| **LT-2..4 / Form LT-05** | `tra_cuu_khach_hang_truc_tiep($ket_noi, $tu_khoa, $live, $trang)` | Thanh tra cứu hồ sơ thống nhất theo **Tên bé** (không dấu) & **SĐT** (chính/phụ, tự đổi `+84`); trả kèm `sdt_che_giua` (`090xxx4567`) & `ghi_chu_ho_so`; hỗ trợ Live Search `LIMIT 15` & phân trang `15 dòng/trang`. |
| **Trang 3 · LT-2 / Form LT-06** | `tao_moi_lich_hen_ho_offline($ket_noi, $ma_nv, $du_lieu)` | Đặt hộ Offline (3 loại lịch, 1..N BS nối tiếp), khóa ca đang diễn ra (trả số ca chờ chuyển LT-4), cảnh báo trùng lịch bé, ghi đè có lý do, đồng bộ TV1 & trả thông tin xác nhận nhắc lại khách. |
| **Trang 2 · LT-3 / Bước 1–2** | `xac_nhan_khach_co_mat_theo_lich($ket_noi, $ma_nv, $id)` | Xác nhận có mặt (linh động nhận sớm vào khám ngay), phát hiện đi nhầm ngày, chặn BS nghỉ/trùng lượt, chuyển `DA_DEN_THIEU_THONG_TIN` & **khóa ngay Đổi/Hủy TV1**. |
| **Trang 2 · LT-3 / Form LT-07** | `xu_ly_lich_di_nham_ngay($ket_noi, $ma_nv, $id, $hanh_dong, $ly_do)` | Dời lịch ngày khác về hôm nay (`DOI_VE_HOM_NAY`, đồng bộ TV1) hoặc giữ nguyên lịch cũ (`GIU_LICH_CU`). |
| **Trang 2 · LT-3..4 / Form LT-08** | `luu_ho_so_benh_nhi_tai_quay($ket_noi, $ma_nv, $du_lieu, $che_do, $id)` | 3 chế độ (`TAO_MOI` / `SUA` / `THEM_BE_MOI` - "Thêm bé cho tài khoản này"), khớp 1-1 `Form KH-04` (1 trường `ghi_chu_ho_so` gộp + `so_dinh_danh_ca_nhan`), cảnh báo trùng Tên+NS, tự gắn chung TK theo SĐT, hỗ trợ tạo TK tại quầy `[Đề xuất]`. |
| **Trang 2 · LT-3..4 / Form LT-09** | `tiep_nhan_do_chi_so_va_vao_hang_doi($ket_noi, $ma_nv, $du_lieu)` | **Điểm hội tụ duy nhất:** đo mới 4 chỉ số mặc định (`Cân nặng *`, `Chiều cao`, `Thân nhiệt *`, `Triệu chứng *`) + tự động kiểm tra & lưu `chi_so_mo_rong_json` theo cấu hình động Admin (`cau_hinh_chi_so_do`), đồng bộ chỉ số gần nhất chỉ đọc sang TV1, chọn `1..N BS`, đẩy vào `[CHO_KHAM]` (`hien_thi_ben_bac_si = 1`). |
| **Trang 2 · LT-5 / Form LT-10** | `lay_danh_sach_tiep_nhan_va_hang_doi_hom_nay($ket_noi, $bo_loc)` | Bảng **Danh sách khám hôm nay** đủ cột Trạng thái + Tab Vắng mặt, xếp thuần theo giờ đặt / vào trước ở trên (không phát phiếu STT), trả kèm `ghi_chu_ho_so` & `co_ghi_chu_ho_so`, đánh `stt_dong`, tính `so_phut_da_cho`. |
| **Trang 2 · LT-5 / Gọi khám** | `goi_ten_hoac_bat_dau_vao_kham($ket_noi, $ma_nv, $ma_luot, $hd)` | `GOI_TEN` (gọi tên bé tại sảnh) & `VAO_KHAM` (xác nhận có mặt chuyển `DANG_KHAM`, khóa đổi/hủy & đồng bộ TV1). |
| **Trang 2 · LT-5 / Form LT-10** | `chuyen_bac_si_trong_hang_doi($ket_noi, $ma_nv, $bs_moi, ...)` | Chuyển 1 ca lẻ (`MOT_CA`) hoặc hàng loạt (`HANG_LOAT`) khi đang `CHO_KHAM`, chặn BS nghỉ & đồng bộ TV1. |
| **Trang 2 · LT-5 / Form LT-10** | `huy_luot_hang_doi($ket_noi, $ma_nv, $ma_luot, $ly_do, $ghi_chu)` | Hủy lượt khi đang `CHO_KHAM` → `DA_HUY_LUOT`, set `hien_thi_ben_bac_si = 0` (**KHÓA & ẨN bên Bác sĩ**), đồng bộ lịch hẹn & TV1. |
| **Bàn giao Giai đoạn 3** | `lay_danh_sach_ca_kham_cho_bac_si($ket_noi, $ma_bs, $ngay)` | Chỉ trả các ca đủ hồ sơ/chỉ số có `hien_thi_ben_bac_si = 1` và `trang_thai IN ('CHO_KHAM', 'DANG_KHAM')`, kèm `ghi_chu_ho_so` & mảng `chi_so_mo_rong` đã giải mã. |

### 3.3. Tầng Tiện ích & Khởi tạo CSDL — Class `BoKiemTraDuLieu` (`BoKiemTraDuLieu.php`)
Gồm các hàm dùng chung cho cả TV1 & TV2: `tao_ket_qua`, `tra_ve_json`, `lay_thoi_diem_hien_tai`, `chuan_hoa_chuoi_khong_dau`, `chuan_hoa_va_kiem_tra_sdt`, `che_giua_so_dien_thoai`, `kiem_tra_ho_ten`, `kiem_tra_email_tuy_chon`, `kiem_tra_cccd_tuy_chon`, `kiem_tra_mat_khau`, `ma_hoa_mat_khau`, `kiem_tra_khop_mat_khau`, `kiem_tra_khoa_dang_nhap_tam_thoi`, `ghi_nhan_dang_nhap_sai`, `xoa_dem_dang_nhap_sai`, `kiem_tra_ngay_sinh_be`, `tinh_tuoi_hien_thi`, `lay_cau_hinh_chi_so_do`, `kiem_tra_chi_so_sinh_hieu`, `lay_cau_hinh_3_ca_kham`, `tao_cac_khung_gio_trong_ca`, `chuyen_gio_thanh_phut`, `xac_dinh_ca_tu_khung_gio`, `kiem_tra_dieu_kien_thoi_gian_dat_lich`, `lay_danh_sach_khung_gio_trong`, `tu_dong_xep_khung_noi_tiep_nhieu_bac_si`, `kiem_tra_co_lich_su_kham`, `chuan_hoa_phan_trang`, `gui_thong_bao_dong_bo`, `tao_bang_csdl_chuan_tv1_tv2`.

---

## 4. CẤU TRÚC 9 BẢNG CSDL CHUẨN HÓA (TƯƠNG THÍCH MYSQL 8.0 & SQLITE)

Được tạo tự động bằng `BoKiemTraDuLieu::tao_bang_csdl_chuan_tv1_tv2($pdo)` — gọn sạch tuyệt đối, khớp 100% đặc tả:
1. `tai_khoan_nguoi_dung`: Tài khoản đa vai trò, mật khẩu Bcrypt 1 chiều, trạng thái khóa + `ly_do_khoa` (chặn đặt Online ở KH-2), 4 trường mở rộng phụ huynh.
2. `cau_hinh_ca_kham`: 3 ca động do Admin cấu hình (mặc định Sáng `08:00-11:00`, Chiều `14:00-17:00`, Tối `18:00-20:00`, slot `60` phút; bộ TV1+TV2 chỉ đọc).
3. `cau_hinh_chi_so_do`: Cấu hình động các chỉ số đo mở rộng của phòng khám do Admin quản trị (hỗ trợ `SO_THUC`, `SO_NGUYEN`, `CHUOI` như huyết áp `"110/70"`; bộ TV1+TV2 chỉ đọc qua `lay_cau_hinh_chi_so_do()`, chức năng thêm/sửa/bật-tắt thuộc phân hệ Admin riêng).
4. `chuyen_khoa` & 5. `bac_si`: Quản lý chuyên khoa, phòng khám, trạng thái trực & lịch nghỉ đột xuất (`nghi_tu`, `nghi_den`, `ly_do_nghi`).
6. `ho_so_benh_nhi`: Chứa **duy nhất thông tin cố định** của bé & phụ huynh (gộp chung 1 cột `ghi_chu_ho_so` cho dị ứng/bệnh nền/lưu ý, bỏ `nhom_mau`) + 2 cột chỉ đọc `can_nang_gan_nhat_kg`, `chieu_cao_gan_nhat_cm` tự cập nhật từ `Form LT-09`.
7. `lich_hen`: **`ma_benh_nhi` cho phép `NULL`** (không tạo hồ sơ bé giả cho vãng lai / TK chưa có bé), không dùng mã lịch hẹn, có `ma_nhom_lich`, `nhan_lich_su_kham`, `co_khach_vua_cap_nhat`, `so_lan_doi_lich`, `ly_do_huy`, `thoi_diem_huy`.
8. `luot_tiep_nhan_hang_doi`: Chứa **4 chỉ số mặc định đo MỚI theo từng lần khám** (`can_nang_kg`, `chieu_cao_cm`, `than_nhiet_do_c`, `trieu_chung_hom_nay`) + cột `chi_so_mo_rong_json` lưu ảnh chụp các chỉ số mở rộng theo cấu hình Admin (không khóa cứng), không phát phiếu STT, có cờ **`hien_thi_ben_bac_si`** (`1`/`0`) khóa & ẩn ngay ca bị hủy lượt bên Bác sĩ.
9. `thong_bao_dong_bo`: Kênh đồng bộ 2 chiều real-time giữa Cổng Phụ huynh (TV1) và Quầy Lễ tân (TV2).

---

## 5. HƯỚNG DẪN GHÉP NHANH KHI THÀNH VIÊN "G" HOÀN THÀNH FRONTEND

```php
<?php
// Bước 1: Nạp toàn bộ tầng Backend chỉ bằng 1 dòng duy nhất
require_once __DIR__ . '/Phan_cong_nhom/Backend_TV1_TV2/KhoiTaoBackend.php';

// Bước 2: Khởi tạo PDO (MySQL hoặc SQLite) & đảm bảo 9 bảng chuẩn sẵn sàng
$pdo = new PDO('mysql:host=127.0.0.1;dbname=kidcare_moi;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
BoKiemTraDuLieu::tao_bang_csdl_chuan_tv1_tv2($pdo);

// Bước 3: Gọi thẳng hàm tương ứng với Form của thành viên "G"
$ket_qua = NghiepVuKhachHang::dat_lich_online_da_dang_nhap($pdo, $ma_tai_khoan_ph, $_POST);

// Nếu UI gọi qua AJAX (fetch):
BoKiemTraDuLieu::tra_ve_json($ket_qua);

// Hoặc nếu UI render PHP thuần:
// - Kiểm tra $ket_qua['thanh_cong']
// - Nếu $ket_qua['ma_ket_qua'] === 'TRUNG_LICH_BE' -> mở Popup xác nhận đổi lịch cũ!
// - Hiện thông báo $ket_qua['thong_bao'] và tô đỏ từng ô theo $ket_qua['loi_theo_truong']!
```
