<?php
/**
 * ============================================================================
 * FILE MODEL: NhanVienModel.php
 * Vị trí sẽ chép vào dự án: app/models/NhanVienModel.php
 * ============================================================================
 * Chức năng:
 *   Chứa toàn bộ xử lý nghiệp vụ và dữ liệu của vai trò Nhân viên
 *   (Lễ tân, Thu ngân, Vật tư y tế và Quầy dược).
 *
 * Quy tắc viết code (chuẩn sinh viên dễ hiểu, dễ bảo vệ):
 *   - 100% tên hàm và tên biến đặt bằng tiếng Việt không dấu.
 *   - Chỉ dùng cú pháp PHP cơ bản: if / else, foreach, switch.
 *   - Mỗi hàm chỉ làm đúng 1 chức năng, chia rõ 3 bước:
 *       Bước 1: Lấy & chuẩn bị dữ liệu
 *       Bước 2: Kiểm tra dữ liệu hợp lệ
 *       Bước 3: Lưu / xử lý qua hàm có sẵn và trả kết quả
 *   - Đã bỏ Tạo hóa đơn lẻ và Hủy hóa đơn; Quầy dược xử lý trực tiếp tại Nhân viên.
 * ============================================================================
 */
class NhanVienModel
{
    // Ngưỡng cảnh báo vật tư y tế sắp hết (tồn từ 25 trở xuống)
    const NGUONG_VAT_TU_SAP_HET = 25;

    /* =========================================================================
     * NHÓM 1: TỔNG QUAN VẬN HÀNH & CHẤM CÔNG (CHỨC NĂNG 1, 14)
     * ========================================================================= */

    /**
     * [Chức năng 1] Lấy toàn bộ số liệu hiển thị cho Trang Tổng quan trong ngày.
     */
    public static function lay_du_lieu_tong_quan($ma_nhan_su)
    {
        WorkflowStore::sweepNoShowAppointments();
        $ngay_hom_nay = date('Y-m-d');
        $hang_cho = self::gan_hoa_don_cho_hang_cho(QueueModel::all());
        $tat_ca_hoa_don = InvoiceModel::all();
        $hoa_don_cho_thu = InvoiceModel::all(['status' => 'pending']);
        $don_cho_cap_phat = DispensingModel::all(['status' => 'pending']);
        $tat_ca_lich = AppointmentModel::all();

        // Lọc lịch hẹn trong ngày hôm nay và lịch chưa tiếp nhận / vắng mặt
        $lich_hom_nay = [];
        $lich_chua_tiep_nhan = [];
        $lich_vang_mat = [];
        $dem_dang_hieu_luc = 0;
        $dem_da_huy = 0;
        $dem_chua_co_ls = 0;

        foreach ($tat_ca_lich as $lich) {
            $tt_wf = isset($lich['workflow_status']) ? $lich['workflow_status'] : '';
            if (isset($lich['date_iso']) && $lich['date_iso'] == $ngay_hom_nay) {
                $lich_hom_nay[] = $lich;
                if ($tt_wf == 'chua_den') {
                    $lich_chua_tiep_nhan[] = $lich;
                }
                if ($tt_wf == 'khach_vang_mat') {
                    $lich_vang_mat[] = $lich;
                }
                if ($tt_wf == 'da_dat_lich' || $tt_wf == 'chua_den' || $tt_wf == 'cho_kham' || $tt_wf == 'dang_kham') {
                    $dem_dang_hieu_luc++;
                }
                if ($tt_wf == 'da_huy') {
                    $dem_da_huy++;
                } elseif (empty($lich['has_visit_history'])) {
                    $dem_chua_co_ls++;
                }
            }
        }

        // Hợp nhất danh sách khám hôm nay để đếm đủ 7 trạng thái vận hành
        $goi_hop_nhat = self::tao_danh_sach_tiep_nhan_hop_nhat($hang_cho, $lich_hom_nay, $lich_vang_mat);
        $thong_ke_trang_thai = [
            'chua_den'       => 0,
            'cho_kham'       => 0,
            'dang_kham'      => 0,
            'cho_thanh_toan' => 0,
            'da_thanh_toan'  => 0,
            'da_huy_luot'    => 0,
            'khach_vang_mat' => 0,
        ];
        foreach ($goi_hop_nhat['danh_sach'] as $muc) {
            $ma_tt = isset($muc['wf_key']) ? $muc['wf_key'] : '';
            if ($ma_tt == 'da_dat_lich') {
                $ma_tt = 'chua_den';
            }
            if (isset($thong_ke_trang_thai[$ma_tt])) {
                $thong_ke_trang_thai[$ma_tt]++;
            }
        }

        // Lọc các lượt đang chờ để hiển thị hàng chờ kế tiếp
        $hang_cho_ke_tiep = [];
        foreach ($hang_cho as $luot) {
            if (isset($luot['status']) && $luot['status'] == 'waiting' && count($hang_cho_ke_tiep) < 8) {
                $hang_cho_ke_tiep[] = $luot;
            }
        }

        // Tính tổng tiền mặt và chuyển khoản đã thu trong ngày hôm nay
        $tong_tien_mat = 0;
        $tong_chuyen_khoan = 0;
        foreach ($tat_ca_hoa_don as $hd) {
            $la_da_thu = (isset($hd['status']) && $hd['status'] == 'paid');
            $ngay_tao = isset($hd['created_at_iso']) ? substr($hd['created_at_iso'], 0, 10) : '';
            if ($la_da_thu && $ngay_tao == $ngay_hom_nay) {
                $tien_thuc_thu = (float)$hd['total'] - (float)$hd['refund_amount'];
                if ($tien_thuc_thu < 0) {
                    $tien_thuc_thu = 0;
                }
                $pt = isset($hd['payment_method']) ? strtolower((string)$hd['payment_method']) : '';
                if ($pt == 'cash' || strpos($pt, 'tiền mặt') !== false) {
                    $tong_tien_mat += $tien_thuc_thu;
                } else {
                    $tong_chuyen_khoan += $tien_thuc_thu;
                }
            }
        }

        // Lấy danh sách vật tư y tế sắp hết (tồn <= 25)
        $vat_tu_sap_het = Database::fetchAll(
            'SELECT ma_vat_tu_id, ten_vat_tu, ten_vat_tu AS name, don_vi_tinh, don_vi_tinh AS unit, ton_kho, ton_kho AS stock FROM vat_tu_y_te WHERE ton_kho <= ? ORDER BY ton_kho ASC LIMIT 5',
            [self::NGUONG_VAT_TU_SAP_HET]
        );

        return [
            'chi_so_tong_quan' => [
                'so_cho_kham'         => $thong_ke_trang_thai['cho_kham'],
                'so_dang_kham'        => $thong_ke_trang_thai['dang_kham'],
                'so_da_kham_hom_nay'  => $thong_ke_trang_thai['cho_thanh_toan'] + $thong_ke_trang_thai['da_thanh_toan'],
                'so_hoa_don_cho_thu'  => count($hoa_don_cho_thu),
                'so_don_cho_cap_phat' => count($don_cho_cap_phat),
            ],
            'thong_ke_trang_thai' => $thong_ke_trang_thai,
            'thong_ke_lich_hen_hom_nay' => [
                'tong_lich_hen_hom_nay' => count($lich_hom_nay),
                'dang_hieu_luc'         => $dem_dang_hieu_luc,
                'da_huy'                => $dem_da_huy,
                'chua_co_lich_su'       => $dem_chua_co_ls,
            ],
            'tong_hop_thu_ngan' => [
                'tien_mat'     => $tong_tien_mat,
                'chuyen_khoan' => $tong_chuyen_khoan,
                'tong_thu'     => $tong_tien_mat + $tong_chuyen_khoan,
            ],
            'hang_cho_ke_tiep'      => $hang_cho_ke_tiep,
            'lich_chua_tiep_nhan'   => array_slice($lich_chua_tiep_nhan, 0, 5),
            'danh_sach_buong_kham'  => RoomModel::all(),
            'hoa_don_can_thu_gap'   => array_slice($hoa_don_cho_thu, 0, 5),
            'thuoc_sap_het'         => array_slice(MedicationModel::lowStockList(), 0, 5),
            'vat_tu_sap_het'        => $vat_tu_sap_het,
            'cham_cong_hom_nay'     => $ma_nhan_su > 0 ? AttendanceModel::getForUser((int)$ma_nhan_su) : null,
            'bang_cham_cong_ngay'   => AttendanceModel::getTodayRoster(),
        ];
    }

    /**
     * [Chức năng 14] Lưu chấm công ca làm việc (sáng / chiều / tối) của nhân viên.
     */
    public static function luu_cham_cong($ds_ca_lam, $ghi_chu, $nhan_su)
    {
        // Bước 1: Kiểm tra đúng nhân sự phòng khám
        if (empty($nhan_su) || (isset($nhan_su['role']) && $nhan_su['role'] == 'customer')) {
            return self::tao_phan_hoi(false, 'Chỉ nhân sự phòng khám mới được chấm công.');
        }

        // Bước 2: Chuẩn hóa danh sách ca làm
        $ma_nguoi_dung = (int)$nhan_su['id'];
        $vai_tro = ($nhan_su['role'] == 'doctor') ? 'doctor' : 'staff';
        $ca_chuan = AttendanceModel::normalizeShiftInput(self::chuyen_thanh_mang($ds_ca_lam));

        // Bước 3: Lưu chấm công qua AttendanceModel
        $ket_qua = AttendanceModel::saveToday($ma_nguoi_dung, $vai_tro, $ca_chuan, trim((string)$ghi_chu));
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, $ket_qua['message'], ['cham_cong' => $ket_qua['attendance']]);
    }

    /**
     * [Chức năng 14] Xem tiến độ khám theo từng bác sĩ của một lượt khám.
     */
    public static function xem_tien_do_luot_kham($so_thu_tu)
    {
        // Bước 1: Kiểm tra số thứ tự đầu vào
        $so_thu_tu = trim((string)$so_thu_tu);
        if ($so_thu_tu == '') {
            return self::tao_phan_hoi(false, 'Vui lòng cung cấp số thứ tự lượt khám cần xem tiến độ.');
        }

        // Bước 2: Tìm lượt khám trong hàng chờ
        $luot = QueueModel::find($so_thu_tu);
        if (!$luot) {
            return self::tao_phan_hoi(false, 'Không tìm thấy lượt khám này.');
        }

        // Bước 3: Lấy tiến độ chi tiết theo nhóm khám
        $ma_nhom = !empty($luot['visit_group']) ? $luot['visit_group'] : $luot['number'];
        $ds_bac_si = ClinicService::getVisitGroupProgress($ma_nhom);
        return self::tao_phan_hoi(true, 'Lấy tiến độ lượt khám thành công.', [
            'ma_nhom_kham'     => $ma_nhom,
            'danh_sach_bac_si' => $ds_bac_si,
        ]);
    }

    /* =========================================================================
     * NHÓM 2: TRA CỨU, HỒ SƠ BỆNH NHI & TIẾP NHẬN ĐO CHỈ SỐ (CN 2, 3, 4 | FORM 1-4)
     * ========================================================================= */

    /**
     * [Chức năng 2 | Biểu mẫu 1] Tra cứu nhanh hồ sơ bệnh nhi & lịch hẹn theo tên không dấu hoặc SĐT.
     */
    public static function tra_cuu_ho_so_va_lich_hen($tu_khoa, $che_do = 'live')
    {
        // Bước 1: Kiểm tra từ khóa tìm kiếm (cho phép rỗng khi mở danh sách gần đây)
        $tu_khoa = trim((string)$tu_khoa);
        $che_do = trim((string)$che_do);
        if ($tu_khoa == '' && $che_do != 'recent') {
            return self::tao_phan_hoi(false, 'Vui lòng nhập tên bé hoặc số điện thoại để tra cứu.');
        }

        // Bước 2: Tìm hồ sơ bệnh nhi và lọc lịch hẹn khớp từ khóa
        $tu_khoa_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($tu_khoa);
        $chi_la_so = preg_replace('/\D+/', '', $tu_khoa);
        $ngay_hom_nay = date('Y-m-d');

        $ket_qua_be = PatientModel::searchUnified($tu_khoa, true, 1, 15);
        $danh_sach_be = $ket_qua_be['items'];
        $tat_ca_lich = AppointmentModel::all();

        $danh_sach_lich = [];
        foreach ($tat_ca_lich as $lich) {
            if ((isset($lich['status']) && $lich['status'] == 'cancelled')
                || (isset($lich['workflow_status']) && $lich['workflow_status'] == 'da_huy')) {
                continue;
            }
            if ($tu_khoa == '') {
                if (!empty($lich['is_placeholder_child'])) {
                    $danh_sach_lich[] = $lich;
                }
                continue;
            }
            $ten_khong_dau = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($lich['patient'] . ' ' . $lich['parent_name']);
            $sdt_lich = preg_replace('/\D+/', '', (string)$lich['phone']);

            $khop_ten = ($tu_khoa_khong_dau != '' && strpos($ten_khong_dau, $tu_khoa_khong_dau) !== false);
            $khop_sdt = ($chi_la_so != '' && strlen($chi_la_so) >= 3 && strpos($sdt_lich, $chi_la_so) !== false);
            if ($khop_ten || $khop_sdt) {
                $danh_sach_lich[] = $lich;
            }
        }

        // Bước 3: Bổ sung lịch hẹn hôm nay, lịch ngày khác và lịch sử khám cho từng bé tìm được
        foreach ($danh_sach_be as $chi_so => $be) {
            $sdt_be = preg_replace('/\D+/', '', (string)(isset($be['guardian_phone']) ? $be['guardian_phone'] : $be['phone']));
            $ten_be_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(isset($be['name']) ? $be['name'] : '');
            $lich_hom_nay_be = null;
            $lich_ngay_khac_be = null;

            foreach ($tat_ca_lich as $lich) {
                if ((isset($lich['status']) && $lich['status'] == 'cancelled')
                    || preg_replace('/\D+/', '', (string)$lich['phone']) != $sdt_be) {
                    continue;
                }
                $cung_be = (!empty($lich['patient_id']) && (int)$lich['patient_id'] == (int)$be['id'])
                    || (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$lich['patient']) == $ten_be_kd);
                if (!$cung_be) {
                    continue;
                }
                if (isset($lich['date_iso']) && $lich['date_iso'] == $ngay_hom_nay && $lich_hom_nay_be === null) {
                    $lich_hom_nay_be = $lich;
                } elseif (isset($lich['date_iso']) && $lich['date_iso'] != $ngay_hom_nay && $lich_ngay_khac_be === null) {
                    $lich_ngay_khac_be = $lich;
                }
            }

            // Lọc lịch sử khám cũ của đúng bé này
            $ho_so_kham_cu = [];
            foreach (ClinicService::getCustomerMedicalRecords($sdt_be) as $ban_ghi) {
                $cung_id = !empty($ban_ghi['patient_id']) && (int)$ban_ghi['patient_id'] == (int)$be['id'];
                $cung_ten = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(isset($ban_ghi['child_name']) ? $ban_ghi['child_name'] : '') == $ten_be_kd;
                if ($cung_id || $cung_ten) {
                    $ho_so_kham_cu[] = $ban_ghi;
                }
            }

            $danh_sach_be[$chi_so]['pending_appointment'] = $lich_hom_nay_be;
            $danh_sach_be[$chi_so]['other_day_appointment'] = $lich_ngay_khac_be;
            $danh_sach_be[$chi_so]['has_history'] = WorkflowStore::hasChildCompletedVisit((int)$be['id']) || WorkflowStore::hasVisitHistory($sdt_be);
            $danh_sach_be[$chi_so]['past_visits'] = $ho_so_kham_cu;
        }

        $ds_lich_cat = array_slice($danh_sach_lich, 0, 15);
        return self::tao_phan_hoi(true, 'Tra cứu thành công.', [
            'danh_sach_benh_nhi' => $danh_sach_be,
            'danh_sach_lich_hen' => $ds_lich_cat,
            'patients'           => $danh_sach_be,
            'appointments'       => $ds_lich_cat,
        ]);
    }

    /**
     * [Chức năng 3 | Biểu mẫu 2] Tạo mới hoặc cập nhật hồ sơ cố định của bé & phụ huynh.
     * Lưu ý nghiệp vụ:
     *   - Không lưu cân nặng / chiều cao vào hồ sơ cố định (chỉ đo theo từng lượt khám).
     *   - Chống tạo trùng cùng tên bé + ngày sinh dưới cùng 1 số điện thoại.
     */
    public static function luu_ho_so_benh_nhi($du_lieu)
    {
        // Bước 1: Lấy dữ liệu từ biểu mẫu
        $ma_benh_nhi = isset($du_lieu['ma_benh_nhi']) ? (int)$du_lieu['ma_benh_nhi'] : 0;
        $ma_phieu_hen = isset($du_lieu['ma_phieu_hen']) ? (int)$du_lieu['ma_phieu_hen'] : 0;
        $ho_ten_be = isset($du_lieu['ho_ten_be']) ? trim($du_lieu['ho_ten_be']) : '';
        $ngay_sinh_be = isset($du_lieu['ngay_sinh_be']) ? trim($du_lieu['ngay_sinh_be']) : '';
        $gioi_tinh_be = isset($du_lieu['gioi_tinh_be']) ? trim($du_lieu['gioi_tinh_be']) : 'Nam';
        $giay_khai_sinh = isset($du_lieu['giay_khai_sinh']) ? trim($du_lieu['giay_khai_sinh']) : '';
        $ghi_chu_ho_so = isset($du_lieu['ghi_chu_ho_so']) ? trim($du_lieu['ghi_chu_ho_so']) : '';

        $ho_ten_phu_huynh = isset($du_lieu['ho_ten_phu_huynh']) ? trim($du_lieu['ho_ten_phu_huynh']) : '';
        $so_dien_thoai = isset($du_lieu['so_dien_thoai']) ? trim($du_lieu['so_dien_thoai']) : '';
        $so_cccd = isset($du_lieu['so_cccd']) ? trim($du_lieu['so_cccd']) : '';
        $email_lien_he = isset($du_lieu['email_lien_he']) ? trim($du_lieu['email_lien_he']) : '';
        $dia_chi = isset($du_lieu['dia_chi']) ? trim($du_lieu['dia_chi']) : '';

        // Bước 2: Kiểm tra hợp lệ bằng hàm có sẵn trong BoKiemTraDuLieu
        $kt_ten_be = BoKiemTraDuLieu::kiem_tra_ho_ten($ho_ten_be, 'Họ tên bé', true);
        if (!$kt_ten_be['hop_le']) {
            return self::tao_phan_hoi(false, $kt_ten_be['loi']);
        }
        $kt_ngay_sinh = BoKiemTraDuLieu::kiem_tra_ngay_sinh_be($ngay_sinh_be);
        if (!$kt_ngay_sinh['hop_le']) {
            return self::tao_phan_hoi(false, $kt_ngay_sinh['loi']);
        }
        $kt_ten_ph = BoKiemTraDuLieu::kiem_tra_ho_ten($ho_ten_phu_huynh, 'Họ tên phụ huynh', true);
        if (!$kt_ten_ph['hop_le']) {
            return self::tao_phan_hoi(false, $kt_ten_ph['loi']);
        }
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($so_dien_thoai, true);
        if (!$kt_sdt['hop_le']) {
            return self::tao_phan_hoi(false, $kt_sdt['loi']);
        }
        $kt_email = BoKiemTraDuLieu::kiem_tra_email_tuy_chon($email_lien_he);
        if (!$kt_email['hop_le']) {
            return self::tao_phan_hoi(false, $kt_email['loi']);
        }
        $kt_cccd = BoKiemTraDuLieu::kiem_tra_cccd_tuy_chon($so_cccd);
        if (!$kt_cccd['hop_le']) {
            return self::tao_phan_hoi(false, $kt_cccd['loi']);
        }

        $sdt_chuan = $kt_sdt['gia_tri'];

        // Bước 3: Tự gắn mã tài khoản phụ huynh (nếu SĐT đã có tài khoản) & lưu hồ sơ bé
        $tai_khoan_ph = Database::fetchOne(
            'SELECT ma_nguoi_dung_id FROM nguoi_dung WHERE so_dien_thoai = ? AND ma_vai_tro_id = 5 LIMIT 1',
            [$sdt_chuan]
        );
        $ma_tai_khoan_ph = $tai_khoan_ph ? (int)$tai_khoan_ph['ma_nguoi_dung_id'] : 0;

        $du_lieu_luu = [
            'name'            => $kt_ten_be['gia_tri'],
            'dob'             => $kt_ngay_sinh['gia_tri'],
            'gender'          => ($gioi_tinh_be == 'Nữ' || $gioi_tinh_be == 'NU') ? 'Nữ' : 'Nam',
            'guardian'        => $kt_ten_ph['gia_tri'],
            'guardian_phone'  => $sdt_chuan,
            'parent_user_id'  => $ma_tai_khoan_ph,
            'national_id'     => $giay_khai_sinh,
            'ghi_chu_ho_so'   => $ghi_chu_ho_so,
            'email'           => $kt_email['gia_tri'],
            'address'         => $dia_chi,
            'parent_cccd'     => $kt_cccd['gia_tri'],
        ];

        // Tham số thứ 3 = false để không bao giờ lưu cân nặng / chiều cao vào hồ sơ cố định
        if ($ma_benh_nhi > 0) {
            $ket_qua = PatientModel::update($ma_benh_nhi, $du_lieu_luu, false);
        } else {
            $ket_qua = PatientModel::create($du_lieu_luu, false);
        }

        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }

        // Gắn hồ sơ bé vào phiếu hẹn (nếu đang mở từ màn hình tiếp nhận)
        if ($ma_phieu_hen > 0 && !empty($ket_qua['id'])) {
            Database::execute(
                'UPDATE phieu_hen_kham SET ma_benh_nhi_id = ?, ho_ten_nguoi_giam_ho = ?, so_dien_thoai_dat = ? WHERE ma_phieu_hen_id = ?',
                [(int)$ket_qua['id'], $kt_ten_ph['gia_tri'], $sdt_chuan, $ma_phieu_hen]
            );
        }

        return self::tao_phan_hoi(true, 'Đã lưu hồ sơ bệnh nhi thành công!', [
            'benh_nhi' => $ket_qua,
            'patient'  => $ket_qua,
        ]);
    }

    /**
     * [Chức năng 4] Xác nhận khách đặt lịch trước đã đến quầy lễ tân (hoặc chuẩn bị dữ liệu mở hộp thoại).
     */
    public static function xac_nhan_khach_den($ma_lich_hen, $ten_nhan_vien, $chi_chuan_bi = false)
    {
        // Bước 1: Kiểm tra mã lịch hẹn
        $ma_lich_hen = trim((string)$ma_lich_hen);
        if ($ma_lich_hen == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã lịch hẹn cần xác nhận.');
        }

        // Bước 2: Kiểm tra lịch hẹn và bác sĩ có đang tạm nghỉ không
        $lich = AppointmentModel::find($ma_lich_hen);
        if (!$lich) {
            return self::tao_phan_hoi(false, 'Không tìm thấy lịch hẹn này.');
        }
        if (!empty($lich['doctor_id'])) {
            $ngay = !empty($lich['date_iso']) ? $lich['date_iso'] : date('Y-m-d');
            if (DoctorModel::isDoctorOffOnDate((int)$lich['doctor_id'], $ngay, $lich['time'])) {
                return self::tao_phan_hoi(false, 'Bác sĩ ' . $lich['doctor'] . ' đang nghỉ ca. Vui lòng đổi bác sĩ trước.');
            }
        }

        // Bước 3: Nếu chỉ chuẩn bị mở hộp thoại tiếp nhận thì trả ngay hồ sơ bé, ngược lại cập nhật đã đến
        if ($chi_chuan_bi) {
            $ket_qua = $lich;
        } else {
            $ket_qua = AppointmentModel::markArrived($ma_lich_hen, ['staff_actor' => $ten_nhan_vien]);
            if (!empty($ket_qua['error'])) {
                return self::tao_phan_hoi(false, $ket_qua['error']);
            }
        }

        $ho_so_be = !empty($ket_qua['patient_id']) ? PatientModel::find((int)$ket_qua['patient_id']) : null;
        $can_bo_sung = empty($ho_so_be) || !WorkflowStore::isChildProfileComplete($ho_so_be);

        return self::tao_phan_hoi(true, 'Đã xác nhận khách đến quầy. Mời đo chỉ số đầu vào cho bé.', [
            'lich_hen'    => $ket_qua,
            'appointment' => $ket_qua,
            'benh_nhi'    => $ho_so_be,
            'patient'     => $ho_so_be,
            'needs_lt08'  => $can_bo_sung,
        ]);
    }

    /**
     * [Chức năng 4 | Biểu mẫu 3 & 4] Đo chỉ số đầu vào, chọn bác sĩ và đưa bé vào hàng chờ khám.
     */
    public static function do_chi_so_va_xep_hang_cho($du_lieu, $ten_nhan_vien)
    {
        // Bước 1: Lấy dữ liệu bệnh nhi và danh sách bác sĩ được chọn
        $ma_benh_nhi = isset($du_lieu['ma_benh_nhi']) ? (int)$du_lieu['ma_benh_nhi'] : 0;
        $ma_phieu_hen = isset($du_lieu['ma_phieu_hen']) ? (int)$du_lieu['ma_phieu_hen'] : 0;
        $ds_bac_si = isset($du_lieu['danh_sach_bac_si']) ? self::chuyen_thanh_mang($du_lieu['danh_sach_bac_si']) : [];
        if (empty($ds_bac_si) && !empty($du_lieu['bac_si'])) {
            $ds_bac_si = [trim($du_lieu['bac_si'])];
        }

        // Bước 2: Kiểm tra hồ sơ bé và bác sĩ phụ trách
        $benh_nhi = PatientModel::find($ma_benh_nhi);
        if (!$benh_nhi || !WorkflowStore::isChildProfileComplete($benh_nhi)) {
            return self::tao_phan_hoi(false, 'Hồ sơ bé chưa đủ thông tin (Tên bé, Ngày sinh). Vui lòng cập nhật hồ sơ trước.');
        }
        if (empty($ds_bac_si)) {
            return self::tao_phan_hoi(false, 'Vui lòng chọn ít nhất 1 bác sĩ phụ trách cho bé.');
        }

        // Kiểm tra từng bác sĩ được chọn có đang nghỉ trực không
        $hom_nay = date('Y-m-d');
        $gio_hien_tai = date('H:i');
        foreach ($ds_bac_si as $ten_bs) {
            $ho_so_bs = AppointmentModel::resolveDoctorProfile($ten_bs);
            if ($ho_so_bs && DoctorModel::isDoctorOffOnDate($ho_so_bs, $hom_nay, $gio_hien_tai)) {
                return self::tao_phan_hoi(false, 'Bác sĩ ' . $ho_so_bs['name'] . ' đang nghỉ ca. Vui lòng chọn bác sĩ khác.');
            }
        }

        // Bước 3: Gọi QueueModel::checkIn() để cấp số thứ tự, tạo lượt chờ và khởi tạo hồ sơ khám
        $chi_so_mo_rong = isset($du_lieu['chi_so_mo_rong']) && is_array($du_lieu['chi_so_mo_rong'])
            ? $du_lieu['chi_so_mo_rong']
            : [];

        $ket_qua = QueueModel::checkIn([
            'patient_id'        => (int)$benh_nhi['id'],
            'patient_name'      => $benh_nhi['name'],
            'phone'             => $benh_nhi['phone'],
            'parent_name'       => $benh_nhi['guardian'],
            'appointment_db_id' => $ma_phieu_hen > 0 ? $ma_phieu_hen : null,
            'doctors'           => $ds_bac_si,
            'type'              => $ma_phieu_hen > 0 ? 'Có lịch hẹn' : 'Khám tại quầy',
            'weight'            => isset($du_lieu['can_nang']) ? trim($du_lieu['can_nang']) : '',
            'height'            => isset($du_lieu['chieu_cao']) ? trim($du_lieu['chieu_cao']) : '',
            'temp'              => isset($du_lieu['than_nhiet']) ? trim($du_lieu['than_nhiet']) : '',
            'chi_so_mo_rong'    => $chi_so_mo_rong,
            'symptoms'          => isset($du_lieu['trieu_chung']) ? trim($du_lieu['trieu_chung']) : '',
            'reception_note'    => isset($du_lieu['ghi_chu_tiep_nhan']) ? trim($du_lieu['ghi_chu_tiep_nhan']) : '',
            'staff_actor'       => $ten_nhan_vien,
        ]);

        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Tiếp nhận thành công! Bé đã được cấp số thứ tự và vào hàng chờ khám.', ['luot_kham' => $ket_qua]);
    }

    /* =========================================================================
     * NHÓM 3: ĐIỀU PHỐI HÀNG CHỜ KHÁM TRONG NGÀY (CHỨC NĂNG 5 | FORM 5, 6)
     * ========================================================================= */

    /**
     * [Chức năng 2, 3, 4, 5] Chuẩn bị dữ liệu đầy đủ cho trang Quản lý Lịch khám (Danh sách khám & Tạo lượt mới).
     */
    public static function lay_du_lieu_tiep_nhan_va_hang_cho()
    {
        WorkflowStore::sweepNoShowAppointments();
        $ngay_hom_nay = date('Y-m-d');
        $hang_cho = self::gan_hoa_don_cho_hang_cho(QueueModel::all());
        $tat_ca_lich = AppointmentModel::all();

        $lich_hom_nay = [];
        $lich_chua_den = [];
        $lich_vang_mat = [];
        $dem_lich_hieu_luc = 0;

        foreach ($tat_ca_lich as $lich) {
            $tt_wf = isset($lich['workflow_status']) ? $lich['workflow_status'] : 'da_dat_lich';
            if (isset($lich['date_iso']) && $lich['date_iso'] == $ngay_hom_nay) {
                $lich_hom_nay[] = $lich;
                if ($tt_wf == 'chua_den') {
                    $lich_chua_den[] = $lich;
                }
            }
            if ($tt_wf == 'khach_vang_mat') {
                $lich_vang_mat[] = $lich;
            }
            if ($tt_wf == 'da_dat_lich' || $tt_wf == 'chua_den') {
                $dem_lich_hieu_luc++;
            }
        }

        $goi_hop_nhat = self::tao_danh_sach_tiep_nhan_hop_nhat($hang_cho, $lich_hom_nay, $lich_vang_mat);
        $cau_hinh = ClinicService::getSettings();

        return [
            'danh_sach_hang_cho'    => $hang_cho,
            'lich_hen_hom_nay'      => $lich_hom_nay,
            'lich_hen_chua_den'     => $lich_chua_den,
            'lich_hen_vang_mat'     => $lich_vang_mat,
            'danh_sach_hop_nhat'    => $goi_hop_nhat['danh_sach'],
            'bo_dem_nhom'           => $goi_hop_nhat['bo_dem'],
            'so_luong_tab'          => [
                'reception'    => count($goi_hop_nhat['danh_sach']),
                'appointments' => $dem_lich_hieu_luc,
            ],
            'danh_sach_bac_si'      => DoctorModel::all(),
            'dem_cho_theo_bac_si'   => self::dem_cho_theo_bac_si($hang_cho),
            'canh_bao_bac_si_nghi'  => ClinicService::getAllLockedDoctorAppointmentAlerts(),
            'danh_sach_buong_kham'  => RoomModel::all(),
            'danh_sach_chuyen_khoa' => ClinicService::getSpecialties(),
            'danh_sach_thuoc'       => MedicationModel::all(),
            'chi_so_sinh_hieu_dong' => BoKiemTraDuLieu::lay_cau_hinh_chi_so_do(Database::pdo(), true),
            'cau_hinh_phong_kham'   => $cau_hinh,
            'cau_hinh_ca_kham'      => WorkflowStore::getShiftConfig($cau_hinh),
            'moc_dong_bo'           => WorkflowStore::getSyncTick(),
        ];
    }

    /**
     * [Chức năng 5] Chuyển trạng thái lượt trong hàng chờ (xác nhận, gọi vào phòng, bắt đầu, hoàn tất).
     */
    public static function doi_trang_thai_hang_cho($so_thu_tu, $thao_tac)
    {
        // Bước 1: Kiểm tra số thứ tự
        $so_thu_tu = trim((string)$so_thu_tu);
        if ($so_thu_tu == '') {
            return self::tao_phan_hoi(false, 'Thiếu số thứ tự lượt khám.');
        }

        // Bước 2 & 3: Gọi đúng hàm chuyển trạng thái tương ứng trong QueueModel
        switch ($thao_tac) {
            case 'xac_nhan':
                $ket_qua = QueueModel::confirm($so_thu_tu);
                $thong_bao = 'Đã xác nhận bệnh nhi có mặt.';
                break;
            case 'goi_vao_phong':
                $ket_qua = QueueModel::callPatient($so_thu_tu);
                $thong_bao = 'Đã gọi bệnh nhi vào phòng khám.';
                break;
            case 'bat_dau_kham':
                $ket_qua = QueueModel::start($so_thu_tu);
                $thong_bao = 'Đã chuyển trạng thái sang Đang khám.';
                break;
            case 'hoan_tat':
                $ket_qua = QueueModel::complete($so_thu_tu);
                $thong_bao = 'Đã hoàn tất lượt khám.';
                break;
            default:
                return self::tao_phan_hoi(false, 'Thao tác chuyển trạng thái không hợp lệ.');
        }

        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, $thong_bao, ['luot_kham' => $ket_qua]);
    }

    /**
     * [Chức năng 5 | Biểu mẫu 6] Hủy lượt khám trong ngày (bắt buộc nhập lý do).
     */
    public static function huy_luot_kham($so_thu_tu, $ly_do_huy, $ten_nhan_vien)
    {
        // Bước 1 & 2: Kiểm tra số thứ tự và lý do hủy
        $so_thu_tu = trim((string)$so_thu_tu);
        $ly_do_huy = trim((string)$ly_do_huy);
        if ($so_thu_tu == '' || $ly_do_huy == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn lượt khám và nhập đầy đủ lý do hủy.');
        }

        // Bước 3: Hủy lượt qua QueueModel
        $ket_qua = QueueModel::cancel($so_thu_tu, $ly_do_huy, $ten_nhan_vien);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã hủy lượt khám thành công.', ['luot_kham' => $ket_qua]);
    }

    /**
     * [Chức năng 5] Chuyển buồng khám cho lượt đang chờ khi buồng bị quá tải.
     */
    public static function chuyen_buong_kham($so_thu_tu, $buong_moi, $bac_si)
    {
        // Bước 1 & 2: Kiểm tra dữ liệu
        $so_thu_tu = trim((string)$so_thu_tu);
        $buong_moi = trim((string)$buong_moi);
        if ($so_thu_tu == '' || $buong_moi == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn lượt khám và buồng khám mới.');
        }

        // Bước 3: Cập nhật buồng khám qua QueueModel
        $bac_si = trim((string)$bac_si);
        $ket_qua = QueueModel::assignRoom($so_thu_tu, $buong_moi, $bac_si != '' ? $bac_si : null);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã chuyển lượt khám sang ' . $buong_moi . '.', ['luot_kham' => $ket_qua]);
    }

    /**
     * [Chức năng 5 | Biểu mẫu 5] Đổi bác sĩ phụ trách cho lượt khám đang trong hàng chờ.
     */
    public static function doi_bac_si_hang_cho($so_thu_tu, $ds_bac_si_moi, $ghi_chu)
    {
        // Bước 1 & 2: Kiểm tra số lượt và bác sĩ mới
        $so_thu_tu = trim((string)$so_thu_tu);
        $ds_sach = self::chuyen_thanh_mang($ds_bac_si_moi);
        if ($so_thu_tu == '' || empty($ds_sach)) {
            return self::tao_phan_hoi(false, 'Vui lòng chọn lượt khám và ít nhất 1 bác sĩ mới.');
        }

        // Bước 3: Đổi bác sĩ qua QueueModel
        $ket_qua = QueueModel::reassignDoctors($so_thu_tu, $ds_sach, trim((string)$ghi_chu));
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã đổi bác sĩ phụ trách thành công.', ['luot_kham' => $ket_qua]);
    }

    /* =========================================================================
     * NHÓM 4: QUẢN LÝ LỊCH HẸN TRƯỚC & PHÂN CÔNG BUỒNG (CN 6, 7, 8 | FORM 7-11)
     * ========================================================================= */

    /**
     * [Chức năng 7] Lấy và lọc danh sách lịch hẹn trước (theo từ khóa không dấu và trạng thái).
     */
    public static function lay_danh_sach_lich_hen($tu_khoa = '', $trang_thai = '')
    {
        $tat_ca_lich = AppointmentModel::all();
        $tu_khoa_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(trim((string)$tu_khoa));
        $trang_thai = trim((string)$trang_thai);

        $ket_qua = [];
        foreach ($tat_ca_lich as $lich) {
            // Lọc theo trạng thái (nếu người dùng có chọn)
            if ($trang_thai != '' && $trang_thai != 'tat_ca') {
                $tt_lich = isset($lich['workflow_status']) ? $lich['workflow_status'] : '';
                if ($tt_lich != $trang_thai) {
                    continue;
                }
            }
            // Lọc theo tên bé / phụ huynh / SĐT (không dấu)
            if ($tu_khoa_kd != '') {
                $chuoi_lich = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(
                    $lich['patient'] . ' ' . $lich['parent_name'] . ' ' . $lich['phone'] . ' ' . $lich['doctor']
                );
                if (strpos($chuoi_lich, $tu_khoa_kd) === false) {
                    continue;
                }
            }
            $ket_qua[] = $lich;
        }
        return $ket_qua;
    }

    /**
     * [Chức năng 6, 7] Lấy danh sách khung giờ còn trống theo 3 ca (sáng / chiều / tối).
     */
    public static function lay_khung_gio_trong($ngay_kham, $ds_bac_si = [])
    {
        $ngay_kham = trim((string)$ngay_kham);
        if ($ngay_kham == '') {
            $ngay_kham = date('Y-m-d');
        }
        $lich_ca = WorkflowStore::buildShiftSchedule($ngay_kham, self::chuyen_thanh_mang($ds_bac_si));
        return self::tao_phan_hoi(true, 'Tải khung giờ trống thành công.', $lich_ca);
    }

    /**
     * [Chức năng 6 | Biểu mẫu 7] Tạo lịch hẹn khám mới tại quầy cho 1 hoặc nhiều bác sĩ.
     */
    public static function tao_lich_hen_tai_quay($du_lieu, $ten_nhan_vien)
    {
        // Bước 1: Lấy thông tin từ biểu mẫu
        $sdt_tho = isset($du_lieu['so_dien_thoai']) ? trim($du_lieu['so_dien_thoai']) : '';
        $ten_phu_huynh = isset($du_lieu['ho_ten_phu_huynh']) ? trim($du_lieu['ho_ten_phu_huynh']) : '';
        $ten_be = isset($du_lieu['ho_ten_be']) ? trim($du_lieu['ho_ten_be']) : '';
        $ngay_kham = isset($du_lieu['ngay_hen_kham']) ? trim($du_lieu['ngay_hen_kham']) : '';
        $khung_gio = isset($du_lieu['khung_gio_hen']) ? trim($du_lieu['khung_gio_hen']) : '';
        $ds_bac_si = isset($du_lieu['danh_sach_bac_si']) ? self::chuyen_thanh_mang($du_lieu['danh_sach_bac_si']) : [];
        $ghi_chu = isset($du_lieu['ghi_chu']) ? trim($du_lieu['ghi_chu']) : '';

        // Bước 2: Kiểm tra SĐT, ngày giờ, ca làm và tình trạng nghỉ của bác sĩ
        $kt_sdt = BoKiemTraDuLieu::chuan_hoa_va_kiem_tra_sdt($sdt_tho, true);
        if (!$kt_sdt['hop_le']) {
            return self::tao_phan_hoi(false, $kt_sdt['loi']);
        }
        if ($ngay_kham == '' || $khung_gio == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn ngày khám và khung giờ hẹn.');
        }

        $ngay_iso = ClinicService::toIsoDate($ngay_kham);
        $ds_ho_so_bs = WorkflowStore::resolveDoctorListFromInput($ds_bac_si);
        foreach ($ds_ho_so_bs as $bs) {
            if (DoctorModel::isDoctorOffOnDate($bs, $ngay_iso, $khung_gio)) {
                return self::tao_phan_hoi(false, 'Bác sĩ ' . $bs['name'] . ' đang nghỉ ca vào khung giờ này.');
            }
        }

        $ma_ca = WorkflowStore::detectShiftKey($khung_gio);
        $khoa_ca = WorkflowStore::isShiftLockedForDate($ngay_iso, $ma_ca);
        if (!empty($khoa_ca['locked'])) {
            return self::tao_phan_hoi(false, $khoa_ca['reason']);
        }

        // Bước 3: Tạo phiếu hẹn qua AppointmentModel::createBookingGroup()
        $ds_id_bs = [];
        foreach ($ds_ho_so_bs as $bs) {
            $ds_id_bs[] = $bs['id'];
        }
        $hinh_thuc = !empty($ds_id_bs) ? 'DICH_DANH_BAC_SI' : 'KHAM_THUONG';

        $ket_qua = AppointmentModel::createBookingGroup([
            'patient_id'        => isset($du_lieu['ma_benh_nhi']) ? (int)$du_lieu['ma_benh_nhi'] : 0,
            'allow_placeholder' => empty($du_lieu['ma_benh_nhi']),
            'patient'           => $ten_be,
            'parent_name'       => $ten_phu_huynh,
            'phone'             => $kt_sdt['gia_tri'],
            'dob'               => isset($du_lieu['ngay_sinh_be']) ? trim($du_lieu['ngay_sinh_be']) : '',
            'gender'            => isset($du_lieu['gioi_tinh_be']) ? trim($du_lieu['gioi_tinh_be']) : 'Nam',
            'doctors'           => $ds_id_bs,
            'specialty'         => isset($du_lieu['chuyen_khoa']) ? trim($du_lieu['chuyen_khoa']) : '',
            'date'              => $ngay_kham,
            'time'              => $khung_gio,
            'channel_label'     => 'Tại quầy',
            'appointment_type'  => AppointmentModel::formatHinhThucKham($hinh_thuc),
            'notes'             => $ghi_chu,
            'booked_by_staff'   => true,
            'staff_actor'       => $ten_nhan_vien,
        ]);

        if (!empty($ket_qua['conflict']) && !empty($ket_qua['existing'])) {
            return self::tao_phan_hoi(true, 'Bé đã có lịch hẹn khác trong khung giờ này.', [
                'conflict' => true,
                'existing' => $ket_qua['existing'],
            ]);
        }
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã tạo lịch hẹn khám mới thành công!', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 8] Chỉnh sửa thông tin và đổi ngày giờ lịch hẹn.
     */
    public static function sua_lich_hen($du_lieu, $ten_nhan_vien)
    {
        // Bước 1: Lấy mã lịch hẹn, ngày giờ và bác sĩ mới
        $ma_lich = isset($du_lieu['ma_lich_hen']) ? trim($du_lieu['ma_lich_hen']) : '';
        $ngay_hen = isset($du_lieu['ngay_hen_kham']) ? trim($du_lieu['ngay_hen_kham']) : '';
        $gio_hen = isset($du_lieu['khung_gio_hen']) ? trim($du_lieu['khung_gio_hen']) : '';
        $bac_si = isset($du_lieu['bac_si']) ? trim($du_lieu['bac_si']) : '';

        // Bước 2: Kiểm tra mã lịch và trạng thái nghỉ của bác sĩ
        if ($ma_lich == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã lịch hẹn cần sửa.');
        }
        if ($bac_si != '' && $bac_si != 'any') {
            $ho_so_bs = AppointmentModel::resolveDoctorProfile($bac_si);
            $ngay_iso = ClinicService::toIsoDate($ngay_hen) ?: date('Y-m-d');
            if ($ho_so_bs && DoctorModel::isDoctorOffOnDate($ho_so_bs, $ngay_iso, $gio_hen ?: null)) {
                return self::tao_phan_hoi(false, 'Bác sĩ ' . $ho_so_bs['name'] . ' đang nghỉ vào ngày/giờ này.');
            }
        }

        // Bước 3: Lưu cập nhật qua AppointmentModel::update()
        $ket_qua = AppointmentModel::update($ma_lich, [
            'doctor'      => $bac_si,
            'date'        => $ngay_hen,
            'time'        => $gio_hen,
            'notes'       => isset($du_lieu['ghi_chu']) ? trim($du_lieu['ghi_chu']) : '',
            'staff_actor' => $ten_nhan_vien,
        ]);

        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã cập nhật lịch hẹn thành công.', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 9] Khôi phục lịch hẹn đã hủy sang ngày/giờ phù hợp.
     */
    public static function khoi_phuc_lich_hen($ma_lich_hen, $ngay_moi, $gio_moi, $ten_nhan_vien)
    {
        // Bước 1 & 2: Kiểm tra mã lịch
        $ma_lich_hen = trim((string)$ma_lich_hen);
        if ($ma_lich_hen == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã lịch hẹn cần khôi phục.');
        }

        // Bước 3: Mở lại lịch hẹn qua AppointmentModel::restore()
        $ngay_moi = trim((string)$ngay_moi);
        $gio_moi = trim((string)$gio_moi);
        $ket_qua = AppointmentModel::restore(
            $ma_lich_hen,
            $ngay_moi != '' ? $ngay_moi : null,
            $gio_moi != '' ? $gio_moi : null,
            ['staff_actor' => $ten_nhan_vien]
        );
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã khôi phục lịch hẹn thành công!', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 10] Hủy 1 lịch hẹn hoặc hủy hàng loạt kèm lý do.
     */
    public static function huy_lich_hen($ma_lich_hen, $ds_ma_lich, $ly_do_huy, $ten_nhan_vien)
    {
        $ly_do_huy = trim((string)$ly_do_huy);
        $tuy_chon = ['actor' => 'staff', 'staff_actor' => $ten_nhan_vien];

        // Trường hợp 1: Hủy nhiều lịch hẹn cùng lúc
        $ds_huy = self::chuyen_thanh_mang($ds_ma_lich);
        if (!empty($ds_huy)) {
            $ly_do_mac_dinh = ($ly_do_huy != '') ? $ly_do_huy : 'Hủy hàng loạt tại quầy';
            $ket_qua = AppointmentModel::bulkCancel($ds_huy, $ly_do_mac_dinh, $tuy_chon);
            if (empty($ket_qua['ok'])) {
                return self::tao_phan_hoi(false, 'Không có lịch hẹn hợp lệ nào để hủy.');
            }
            return self::tao_phan_hoi(true, 'Đã hủy ' . (int)$ket_qua['count'] . ' lịch hẹn đã chọn.');
        }

        // Trường hợp 2: Hủy 1 lịch hẹn (bắt buộc nhập lý do)
        $ma_lich_hen = trim((string)$ma_lich_hen);
        if ($ma_lich_hen == '' || $ly_do_huy == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn lịch hẹn và nhập lý do hủy.');
        }

        $ket_qua = AppointmentModel::cancel($ma_lich_hen, $ly_do_huy, $tuy_chon);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã hủy lịch hẹn thành công.', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 7 | Biểu mẫu 11] Đổi bác sĩ phụ trách cho một lịch hẹn trước.
     */
    public static function doi_bac_si_lich_hen($ma_lich_hen, $bac_si_moi, $ly_do)
    {
        // Bước 1 & 2: Kiểm tra dữ liệu
        $ma_lich_hen = trim((string)$ma_lich_hen);
        $bac_si_moi = trim((string)$bac_si_moi);
        if ($ma_lich_hen == '' || $bac_si_moi == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn lịch hẹn và bác sĩ mới.');
        }

        // Bước 3: Đổi bác sĩ qua AppointmentModel::assignDoctor()
        $ket_qua = AppointmentModel::assignDoctor($ma_lich_hen, $bac_si_moi, ['reason' => trim((string)$ly_do)]);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã đổi bác sĩ cho lịch hẹn sang ' . $ket_qua['doctor'] . '.', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 5, 7] Đánh dấu khách vắng mặt không đến theo lịch hẹn.
     */
    public static function danh_dau_vang_mat($ma_lich_hen, $ten_nhan_vien)
    {
        $ma_lich_hen = trim((string)$ma_lich_hen);
        if ($ma_lich_hen == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã lịch hẹn.');
        }
        $ket_qua = AppointmentModel::cancel($ma_lich_hen, 'Khách vắng mặt không đến theo lịch', [
            'no_show'     => true,
            'actor'       => 'staff',
            'staff_actor' => $ten_nhan_vien,
        ]);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã đánh dấu khách vắng mặt.', ['lich_hen' => $ket_qua]);
    }

    /**
     * [Chức năng 8] Phân công bác sĩ phụ trách buồng khám.
     */
    public static function phan_cong_buong_kham($ma_buong_kham, $ten_bac_si)
    {
        $ma_buong_kham = trim((string)$ma_buong_kham);
        $ten_bac_si = trim((string)$ten_bac_si);
        if ($ma_buong_kham == '' || $ten_bac_si == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn buồng khám và bác sĩ phụ trách.');
        }

        $ket_qua = RoomModel::assignDoctor($ma_buong_kham, $ten_bac_si);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã phân công ' . $ten_bac_si . ' cho buồng khám.', ['buong_kham' => $ket_qua]);
    }

    /**
     * [Chức năng 8] Cập nhật trạng thái làm việc của bác sĩ (sẵn sàng / đang khám / nghỉ ca).
     */
    public static function doi_trang_thai_bac_si($ma_bac_si, $trang_thai, $ly_do_nghi = '')
    {
        $ma_bac_si = trim((string)$ma_bac_si);
        if ($ma_bac_si == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã bác sĩ.');
        }

        // Chuyển tên trạng thái tiếng Việt sang mã chuẩn của DoctorModel
        switch ($trang_thai) {
            case 'san_sang':
                $ma_trang_thai = 'available';
                break;
            case 'dang_kham':
                $ma_trang_thai = 'busy';
                break;
            case 'nghi_ca':
                $ma_trang_thai = 'off';
                break;
            default:
                $ma_trang_thai = trim((string)$trang_thai);
        }

        $ket_qua = DoctorModel::setStatus($ma_bac_si, $ma_trang_thai, null, null, trim((string)$ly_do_nghi) ?: null);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã cập nhật trạng thái bác sĩ thành công.', ['bac_si' => $ket_qua]);
    }

    /* =========================================================================
     * NHÓM 5: QUẦY THU NGÂN & HOÀN TIỀN THUỐC (CHỨC NĂNG 9, 11 | FORM 12)
     * Lưu ý: Không tạo hóa đơn lẻ và không hủy hóa đơn theo quy định.
     * ========================================================================= */

    /**
     * [Chức năng 9] Chọn các loại thuốc phụ huynh mua tại quầy để tự tính lại tổng hóa đơn 3 khoản.
     */
    public static function chon_thuoc_mua_tren_hoa_don($ma_hoa_don, $ds_thuoc)
    {
        $ma_hoa_don = trim((string)$ma_hoa_don);
        if ($ma_hoa_don == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã hóa đơn.');
        }
        if (is_string($ds_thuoc)) {
            $ds_thuoc = json_decode($ds_thuoc, true);
        }
        if (!is_array($ds_thuoc)) {
            $ds_thuoc = [];
        }

        // Gọi InvoiceModel::setMedications() để tính lại tiền thuốc và tổng tiền 3 khoản
        $ket_qua = InvoiceModel::setMedications($ma_hoa_don, $ds_thuoc);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã cập nhật danh sách thuốc và tổng tiền hóa đơn.', ['hoa_don' => $ket_qua]);
    }

    /**
     * [Chức năng 9] Xác nhận thu tiền hóa đơn (tiền mặt hoặc chuyển khoản ngân hàng).
     * Sau khi thu tiền: hóa đơn thành đã thanh toán, đơn thuốc chuyển sang chờ phát tại Quầy dược.
     */
    public static function xac_nhan_thu_tien($ma_hoa_don, $phuong_thuc)
    {
        // Bước 1 & 2: Kiểm tra mã hóa đơn và chuẩn hóa phương thức thanh toán
        $ma_hoa_don = trim((string)$ma_hoa_don);
        if ($ma_hoa_don == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã hóa đơn cần thu tiền.');
        }
        $loai_tt = ($phuong_thuc == 'tien_mat' || $phuong_thuc == 'cash') ? 'cash' : 'vietqr';

        // Bước 3: Thu tiền qua InvoiceModel::pay() (tự đồng bộ đơn thuốc & gửi thông báo phụ huynh)
        $ket_qua = InvoiceModel::pay($ma_hoa_don, $loai_tt);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Thu tiền thành công! Đã chuyển đơn thuốc sang Quầy dược chờ cấp phát.', ['hoa_don' => $ket_qua]);
    }

    /**
     * [Chức năng 9] Kiểm tra trạng thái thanh toán của hóa đơn (phục vụ tự động cập nhật mã VietQR).
     */
    public static function kiem_tra_trang_thai_hoa_don($ma_hoa_don)
    {
        $hoa_don = InvoiceModel::find(trim((string)$ma_hoa_don));
        if (!$hoa_don) {
            return self::tao_phan_hoi(false, 'Không tìm thấy hóa đơn.');
        }
        return self::tao_phan_hoi(true, 'Kiểm tra trạng thái thành công.', [
            'ma_hoa_don' => $hoa_don['id'],
            'trang_thai' => $hoa_don['status'],
            'tong_tien'  => $hoa_don['total'],
        ]);
    }

    /**
     * [Chức năng 11 | Biểu mẫu 12] Gửi yêu cầu hoàn tiền thuốc cho hóa đơn ĐÃ THANH TOÁN
     * để Quản trị viên phê duyệt (không tự hoàn tiền trực tiếp).
     */
    public static function gui_yeu_cau_hoan_tien_thuoc($ma_hoa_don, $so_tien_hoan, $hinh_thuc, $ly_do_hoan, $ten_nhan_vien)
    {
        // Bước 1 & 2: Kiểm tra thông tin bắt buộc
        $ma_hoa_don = trim((string)$ma_hoa_don);
        $so_tien = (float)$so_tien_hoan;
        $ly_do = trim((string)$ly_do_hoan);

        if ($ma_hoa_don == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã hóa đơn cần hoàn tiền thuốc.');
        }
        if ($so_tien <= 0) {
            return self::tao_phan_hoi(false, 'Số tiền thuốc đề nghị hoàn phải lớn hơn 0.');
        }
        if ($ly_do == '') {
            return self::tao_phan_hoi(false, 'Vui lòng nhập lý do hoàn tiền thuốc.');
        }

        // Bước 3: Gửi yêu cầu chờ Quản trị viên duyệt qua InvoiceModel::requestRefund()
        $kenh_hoan = ($hinh_thuc == 'chuyen_khoan' || $hinh_thuc == 'bank') ? 'bank' : 'cash';
        $ket_qua = InvoiceModel::requestRefund($ma_hoa_don, $so_tien, $kenh_hoan, $ly_do, $ten_nhan_vien);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã gửi yêu cầu hoàn tiền thuốc ' . formatMoney($so_tien) . ', chờ Quản trị viên phê duyệt.', ['hoa_don' => $ket_qua]);
    }

    /* =========================================================================
     * NHÓM 6: DỊCH VỤ, VẬT TƯ Y TẾ & QUẦY DƯỢC FEFO (CN 12, 13 | FORM 13)
     * ========================================================================= */

    /**
     * [Chức năng 12] Lấy danh mục dịch vụ kỹ thuật & kho vật tư (có tìm nhanh và lọc tồn <= 25).
     */
    public static function lay_dich_vu_va_vat_tu($tu_khoa = '', $chi_sap_het = false)
    {
        $ds_dich_vu = ClinicService::getServices(false);
        $ds_vat_tu = ClinicService::getSupplies(false);
        $tu_khoa_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau(trim((string)$tu_khoa));

        // Lọc dịch vụ theo từ khóa (nếu có)
        $dich_vu_loc = [];
        foreach ($ds_dich_vu as $dv) {
            $ten_dv = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($dv['name'] . ' ' . $dv['code']);
            if ($tu_khoa_kd == '' || strpos($ten_dv, $tu_khoa_kd) !== false) {
                $dich_vu_loc[] = $dv;
            }
        }

        // Lọc vật tư theo từ khóa và ngưỡng sắp hết (tồn <= 25)
        $vat_tu_loc = [];
        $vat_tu_sap_het = [];
        foreach ($ds_vat_tu as $vt) {
            $ten_vt = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($vt['name'] . ' ' . $vt['code']);
            if ($tu_khoa_kd != '' && strpos($ten_vt, $tu_khoa_kd) === false) {
                continue;
            }
            if ((int)$vt['stock'] <= self::NGUONG_VAT_TU_SAP_HET) {
                $vat_tu_sap_het[] = $vt;
            }
            if (!$chi_sap_het || (int)$vt['stock'] <= self::NGUONG_VAT_TU_SAP_HET) {
                $vat_tu_loc[] = $vt;
            }
        }

        return [
            'danh_muc_dich_vu' => $dich_vu_loc,
            'danh_sach_vat_tu' => $vat_tu_loc,
            'vat_tu_sap_het'   => $vat_tu_sap_het,
            'tu_khoa'          => trim((string)$tu_khoa),
            'chi_sap_het'      => (bool)$chi_sap_het,
        ];
    }

    /**
     * [Chức năng 12 | Biểu mẫu 13] Nhập bổ sung số lượng vật tư y tế vào kho.
     */
    public static function nhap_bo_sung_vat_tu($ma_vat_tu, $so_luong_nhap)
    {
        // Bước 1 & 2: Kiểm tra mã vật tư và số lượng hợp lệ (1 đến 5.000)
        $ma_vat_tu = (int)$ma_vat_tu;
        $so_luong = (int)$so_luong_nhap;
        if ($ma_vat_tu <= 0) {
            return self::tao_phan_hoi(false, 'Vui lòng chọn vật tư y tế cần nhập.');
        }
        if ($so_luong < 1 || $so_luong > 5000) {
            return self::tao_phan_hoi(false, 'Số lượng nhập phải từ 1 đến 5.000.');
        }

        $vat_tu = Database::fetchOne('SELECT ma_vat_tu_id, ten_vat_tu, don_vi_tinh, ton_kho FROM vat_tu_y_te WHERE ma_vat_tu_id = ?', [$ma_vat_tu]);
        if (!$vat_tu) {
            return self::tao_phan_hoi(false, 'Không tìm thấy vật tư y tế trong kho.');
        }

        // Bước 3: Cộng thêm số lượng vào bảng vat_tu_y_te
        Database::execute('UPDATE vat_tu_y_te SET ton_kho = ton_kho + ? WHERE ma_vat_tu_id = ?', [$so_luong, $ma_vat_tu]);
        $ton_moi = (int)$vat_tu['ton_kho'] + $so_luong;

        return self::tao_phan_hoi(true, 'Đã nhập thêm ' . $so_luong . ' ' . $vat_tu['don_vi_tinh'] . ' ' . $vat_tu['ten_vat_tu'] . '. Tồn mới: ' . $ton_moi . '.', [
            'ton_kho_moi' => $ton_moi,
        ]);
    }

    /**
     * [Chức năng 13] Xác nhận cấp phát thuốc tại Quầy dược — tự trừ kho theo lô hạn dùng gần nhất (FEFO).
     */
    public static function cap_phat_thuoc_fefo($ma_don_thuoc)
    {
        $ma_don_thuoc = trim((string)$ma_don_thuoc);
        if ($ma_don_thuoc == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã đơn thuốc cần cấp phát.');
        }

        $ket_qua = DispensingModel::dispenseAll($ma_don_thuoc);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã xác nhận cấp phát thuốc (trừ lô hạn dùng gần nhất).', ['don_thuoc' => $ket_qua]);
    }

    /**
     * [Chức năng 13] Nhập thêm số lượng thuốc nhanh tại Quầy dược.
     */
    public static function nhap_nhanh_thuoc($ma_thuoc, $so_luong_nhap)
    {
        $ma_thuoc = trim((string)$ma_thuoc);
        $so_luong = (int)$so_luong_nhap;
        if ($ma_thuoc == '' || $so_luong <= 0) {
            return self::tao_phan_hoi(false, 'Vui lòng chọn thuốc và nhập số lượng lớn hơn 0.');
        }

        $ket_qua = MedicationModel::restock($ma_thuoc, $so_luong);
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        return self::tao_phan_hoi(true, 'Đã nhập thêm ' . $so_luong . ' ' . $ket_qua['unit'] . '. Tồn hiện tại: ' . $ket_qua['stock'] . '.', ['thuoc' => $ket_qua]);
    }

    /**
     * [Chức năng 13] Gửi cảnh báo thuốc sắp hết từ Quầy dược tới Quản trị viên.
     */
    public static function gui_canh_bao_thieu_thuoc($ma_thuoc)
    {
        $thuoc = MedicationModel::find(trim((string)$ma_thuoc));
        if (!$thuoc) {
            return self::tao_phan_hoi(false, 'Không tìm thấy thuốc trong kho.');
        }

        NotificationModel::create([
            'title'       => 'Cảnh báo thiếu thuốc: ' . $thuoc['name'],
            'content'     => 'Thuốc "' . $thuoc['name'] . '" chỉ còn ' . (int)$thuoc['stock'] . ' ' . $thuoc['unit'] . '. Đề nghị nhập thêm.',
            'channel'     => 'Hệ thống',
            'role_target' => 'ADMIN',
            'phone'       => null,
        ]);
        return self::tao_phan_hoi(true, 'Đã gửi cảnh báo thiếu thuốc "' . $thuoc['name'] . '" tới Quản trị viên.');
    }

    /* =========================================================================
     * NHÓM 7: CÁC HÀM HỖ TRỢ GIAO DIỆN CHI TIẾT (HỒ SƠ, SAI NGÀY, HÓA ĐƠN, ĐỒNG BỘ)
     * ========================================================================= */

    /** Xem nhanh hồ sơ bệnh nhi cố định để mở hộp thoại tiếp nhận */
    public static function xem_ho_so_benh_nhi($ma_benh_nhi)
    {
        $ma_benh_nhi = (int)$ma_benh_nhi;
        if ($ma_benh_nhi <= 0) {
            return self::tao_phan_hoi(true, 'Chưa có hồ sơ cố định.', [
                'benh_nhi'   => null,
                'patient'    => null,
                'needs_lt08' => true,
            ]);
        }
        $ho_so = PatientModel::find($ma_benh_nhi);
        $can_bo_sung = empty($ho_so) || !WorkflowStore::isChildProfileComplete($ho_so);
        return self::tao_phan_hoi(true, 'Tải hồ sơ bệnh nhi thành công.', [
            'benh_nhi'   => $ho_so,
            'patient'    => $ho_so,
            'needs_lt08' => $can_bo_sung,
        ]);
    }

    /** Xử lý khách đặt lịch nhưng đi nhầm ngày hẹn (đổi sang hôm nay hoặc giữ lịch cũ) */
    public static function xu_ly_sai_ngay_hen($ma_lich_hen, $che_do, $ly_do = '')
    {
        $ma_lich_hen = trim((string)$ma_lich_hen);
        $che_do = trim((string)$che_do);
        if ($ma_lich_hen == '' || $che_do == '') {
            return self::tao_phan_hoi(false, 'Thiếu mã lịch hẹn hoặc phương án xử lý sai ngày.');
        }
        $ket_qua = AppointmentModel::handleWrongDate($ma_lich_hen, $che_do, trim((string)$ly_do));
        if (!empty($ket_qua['error'])) {
            return self::tao_phan_hoi(false, $ket_qua['error']);
        }
        $lich_moi = isset($ket_qua['appointment']) ? $ket_qua['appointment'] : null;
        return self::tao_phan_hoi(true, isset($ket_qua['message']) ? $ket_qua['message'] : 'Đã xử lý lịch hẹn đi nhầm ngày.', [
            'lich_hen'    => $lich_moi,
            'appointment' => $lich_moi,
            'mode'        => $che_do,
        ]);
    }

    /** Khôi phục lượt đã hủy / khách vắng mặt quay lại bước tiếp nhận quầy */
    public static function khoi_phuc_luot_vang_mat($ma_lich_hen, $ma_hang_cho = '')
    {
        $ma_lich_hen = trim((string)$ma_lich_hen);
        $ma_hang_cho = trim((string)$ma_hang_cho);
        $luot_cu = ($ma_hang_cho != '') ? QueueModel::find($ma_hang_cho) : null;
        if ($ma_lich_hen == '' && $luot_cu && !empty($luot_cu['appointment_id'])) {
            $ma_lich_hen = (string)$luot_cu['appointment_id'];
        }

        $ngay_hom_nay = date('Y-m-d');
        $bay_gio = date('Y-m-d H:i:s');

        // Trường hợp 1: Lượt khám tại quầy đã hủy (không có phiếu hẹn trước)
        if ($ma_lich_hen == '' && $luot_cu) {
            if (!isset($luot_cu['status']) || $luot_cu['status'] != 'cancelled') {
                return self::tao_phan_hoi(false, 'Chỉ có thể tiếp nhận lại lượt đang ở trạng thái Đã hủy lượt.');
            }
            Database::execute("DELETE FROM hang_doi_kham_benh WHERE ma_hang_doi_id = ? AND trang_thai = 'cancelled'", [(int)$luot_cu['id']]);
            $ho_so_be = PatientModel::find(isset($luot_cu['patient_id']) ? (int)$luot_cu['patient_id'] : 0);
            WorkflowStore::bumpSyncTick('no_show_recheck');
            $lich_tam = [
                'db_id'        => 0,
                'doctor'       => isset($luot_cu['doctor']) ? $luot_cu['doctor'] : '',
                'doctors_list' => isset($luot_cu['doctors_list']) ? $luot_cu['doctors_list'] : [],
                'reason'       => isset($luot_cu['symptoms']) ? $luot_cu['symptoms'] : '',
                'notes'        => isset($luot_cu['notes']) ? $luot_cu['notes'] : '',
            ];
            return self::tao_phan_hoi(true, 'Đã khôi phục lượt đã hủy sang bước Tiếp nhận & đo sinh hiệu.', [
                'appointment' => $lich_tam,
                'patient'     => $ho_so_be,
                'needs_lt08'  => empty($ho_so_be) || !WorkflowStore::isChildProfileComplete($ho_so_be),
            ]);
        }

        // Trường hợp 2: Lịch hẹn vắng mặt / đã hủy
        $lich = AppointmentModel::find($ma_lich_hen);
        if (!$lich) {
            return self::tao_phan_hoi(false, 'Không tìm thấy lịch hẹn cần tiếp nhận lại.');
        }
        $tt_wf = isset($lich['workflow_status']) ? $lich['workflow_status'] : '';
        if ($tt_wf != 'khach_vang_mat' && $tt_wf != 'da_huy_luot' && $tt_wf != 'da_huy') {
            return self::tao_phan_hoi(false, 'Chỉ có thể tiếp nhận lại lịch ở trạng thái Vắng mặt hoặc Đã hủy.');
        }

        $id_lich = (int)$lich['db_id'];
        Database::execute(
            "UPDATE phieu_hen_kham SET ngay_hen_kham = ?, trang_thai_lich_hen = 'DA_XAC_NHAN', ly_do_huy = NULL, thoi_diem_huy = NULL, thoi_diem_cap_nhat = ? WHERE ma_phieu_hen_id = ?",
            [$ngay_hom_nay, $bay_gio, $id_lich]
        );
        Database::execute("DELETE FROM hang_doi_kham_benh WHERE ma_phieu_hen_id = ? AND trang_thai = 'cancelled'", [$id_lich]);
        WorkflowStore::patchMeta('wf_appt_' . $id_lich, [
            'no_show'              => false,
            'cancelled_from_queue' => false,
            'arrived_at'           => '',
            'rechecked_at'         => $bay_gio,
            'vitals_completed'     => false,
        ]);
        if ($luot_cu && !empty($luot_cu['id'])) {
            Database::execute("DELETE FROM hang_doi_kham_benh WHERE ma_hang_doi_id = ? AND trang_thai = 'cancelled'", [(int)$luot_cu['id']]);
        }

        WorkflowStore::bumpSyncTick('no_show_recheck');
        $lich_moi = AppointmentModel::find($id_lich);
        $ho_so_be = !empty($lich_moi['patient_id']) ? PatientModel::find((int)$lich_moi['patient_id']) : null;
        return self::tao_phan_hoi(true, 'Đã khôi phục lượt đã hủy sang bước Tiếp nhận quầy.', [
            'appointment' => $lich_moi,
            'patient'     => $ho_so_be,
            'needs_lt08'  => empty($ho_so_be) || !WorkflowStore::isChildProfileComplete($ho_so_be),
        ]);
    }

    /** Tìm hóa đơn gắn với lượt khám của bệnh nhi (phục vụ mở nhanh cửa sổ thu tiền ngay tại Danh sách khám) */
    public static function tim_hoa_don_benh_nhi($du_lieu)
    {
        $ma_hoa_don = isset($du_lieu['ma_hoa_don']) ? trim((string)$du_lieu['ma_hoa_don']) : '';
        $ma_benh_an = isset($du_lieu['ma_benh_an']) ? (int)$du_lieu['ma_benh_an'] : 0;

        if ($ma_hoa_don != '') {
            $hd = InvoiceModel::find($ma_hoa_don);
            if ($hd && (!isset($hd['status']) || $hd['status'] != 'cancelled')) {
                return self::tao_phan_hoi(true, 'Tìm thấy hóa đơn.', ['hoa_don' => $hd, 'data' => $hd]);
            }
        }

        if ($ma_benh_an > 0) {
            $ma_nhom = ClinicService::getVisitGroupOfEmr($ma_benh_an);
            if ($ma_nhom != '') {
                $hd_nhom = InvoiceModel::findByVisitGroup($ma_nhom);
                if ($hd_nhom) {
                    return self::tao_phan_hoi(true, 'Tìm thấy hóa đơn nhóm khám.', ['hoa_don' => $hd_nhom, 'data' => $hd_nhom]);
                }
            }
            $dong_hd = Database::fetchOne(
                "SELECT ma_hoa_don_id FROM hoa_don_vien_phi WHERE ma_benh_an_id = ? AND trang_thai_thanh_toan != 'DA_HUY' ORDER BY ma_hoa_don_id DESC LIMIT 1",
                [$ma_benh_an]
            );
            if ($dong_hd) {
                $hd = InvoiceModel::find((int)$dong_hd['ma_hoa_don_id']);
                if ($hd) {
                    return self::tao_phan_hoi(true, 'Tìm thấy hóa đơn theo bệnh án.', ['hoa_don' => $hd, 'data' => $hd]);
                }
            }
        }

        // Tìm theo tên bé + SĐT phụ huynh trong danh sách hóa đơn chưa hủy
        $ten_be = isset($du_lieu['ho_ten_be']) ? trim((string)$du_lieu['ho_ten_be']) : '';
        $sdt = isset($du_lieu['so_dien_thoai']) ? trim((string)$du_lieu['so_dien_thoai']) : '';
        if ($ten_be != '' && $sdt != '') {
            $ten_kd = BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($ten_be);
            foreach (InvoiceModel::all(['phone' => $sdt]) as $hd) {
                if (isset($hd['status']) && $hd['status'] == 'cancelled') {
                    continue;
                }
                if (BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau((string)$hd['patient']) == $ten_kd) {
                    return self::tao_phan_hoi(true, 'Tìm thấy hóa đơn bệnh nhi.', ['hoa_don' => $hd, 'data' => $hd]);
                }
            }
        }

        return self::tao_phan_hoi(false, 'Chưa có hóa đơn viện phí cho lượt khám này.');
    }

    /** Kiểm tra xem phòng khám có thay đổi dữ liệu mới không (đồng bộ 2 chiều real-time) */
    public static function kiem_tra_cap_nhat_moi($moc_cu = 0)
    {
        WorkflowStore::sweepNoShowAppointments();
        $trang_thai = WorkflowStore::getSyncState();
        $moc_moi = isset($trang_thai['tick']) ? (int)$trang_thai['tick'] : 0;
        $co_thay_doi = ($moc_cu <= 0 || $moc_moi != (int)$moc_cu);
        return self::tao_phan_hoi(true, 'Kiểm tra đồng bộ thành công.', [
            'changed'    => $co_thay_doi,
            'tick'       => $moc_moi,
            'updated_at' => isset($trang_thai['updated_at']) ? $trang_thai['updated_at'] : '',
        ]);
    }

    /** Điều phối hàng loạt lịch hẹn khi một bác sĩ nghỉ đột xuất (chuyển bác sĩ / dời lịch / hủy) */
    public static function dieu_phoi_bac_si_nghi_ca($du_lieu, $ten_nhan_vien)
    {
        $ten_bs_nghi = isset($du_lieu['absent_doctor']) ? trim((string)$du_lieu['absent_doctor']) : '';
        $id_bs_nghi = isset($du_lieu['absent_doctor_id']) ? trim((string)$du_lieu['absent_doctor_id']) : '';
        if ($ten_bs_nghi == '' && $id_bs_nghi != '') {
            $tim_bs = DoctorModel::find($id_bs_nghi);
            if ($tim_bs) {
                $ten_bs_nghi = $tim_bs['name'];
            }
        }
        if ($ten_bs_nghi == '') {
            return self::tao_phan_hoi(false, 'Vui lòng chọn bác sĩ đang nghỉ ca.');
        }

        $hanh_dong = isset($du_lieu['reassign_action']) ? trim((string)$du_lieu['reassign_action']) : 'reassign';
        $bs_thay_the = isset($du_lieu['replacement_doctor']) ? trim((string)$du_lieu['replacement_doctor']) : '';
        $bs_doi_lich = isset($du_lieu['resched_doctor']) ? trim((string)$du_lieu['resched_doctor']) : '';
        $ngay_moi = isset($du_lieu['new_date']) ? trim((string)$du_lieu['new_date']) : '';
        $gio_moi = isset($du_lieu['new_time']) ? trim((string)$du_lieu['new_time']) : '';
        $ly_do = isset($du_lieu['absent_reason']) ? trim((string)$du_lieu['absent_reason']) : 'Bác sĩ nghỉ ca đột xuất';
        $ds_id_chon = isset($du_lieu['selected_ids']) && is_array($du_lieu['selected_ids']) ? $du_lieu['selected_ids'] : [];

        if ($hanh_dong == 'reassign') {
            if ($bs_thay_the == '' || ClinicService::isSameDoctor($ten_bs_nghi, $bs_thay_the)) {
                return self::tao_phan_hoi(false, 'Vui lòng chọn bác sĩ thay thế khác với bác sĩ đang nghỉ.');
            }
            if (ClinicService::isDoctorOff($bs_thay_the)) {
                return self::tao_phan_hoi(false, 'Bác sĩ thay thế hiện đang ở trạng thái tạm nghỉ.');
            }
        } elseif ($hanh_dong == 'reschedule' && ($ngay_moi == '' || $gio_moi == '')) {
            return self::tao_phan_hoi(false, 'Vui lòng chọn ngày mới và khung giờ mới để dời lịch.');
        }

        $da_xu_ly = 0;
        foreach ($ds_id_chon as $id_raw) {
            $id_lich = (int)$id_raw;
            if ($id_lich <= 0) {
                continue;
            }
            if ($hanh_dong == 'reassign') {
                $kq = AppointmentModel::update($id_lich, ['doctor' => $bs_thay_the, 'staff_actor' => $ten_nhan_vien]);
            } elseif ($hanh_dong == 'reschedule') {
                $kq = AppointmentModel::update($id_lich, [
                    'doctor'      => $bs_doi_lich != '' ? $bs_doi_lich : $ten_bs_nghi,
                    'date'        => $ngay_moi,
                    'time'        => $gio_moi,
                    'staff_actor' => $ten_nhan_vien,
                ]);
            } else {
                $kq = AppointmentModel::cancel($id_lich, $ly_do != '' ? $ly_do : 'Bác sĩ nghỉ ca', ['actor' => 'staff', 'staff_actor' => $ten_nhan_vien]);
            }
            if (empty($kq['error'])) {
                $da_xu_ly++;
            }
        }

        if ($da_xu_ly == 0) {
            return self::tao_phan_hoi(false, 'Chưa có lịch hẹn nào được chọn hoặc cập nhật thành công.');
        }
        return self::tao_phan_hoi(true, 'Đã điều phối thành công ' . $da_xu_ly . ' lịch hẹn cho ' . $ten_bs_nghi . '.');
    }

    /* =========================================================================
     * CÁC HÀM PHỤ TRỢ NGẮN CỦA MODEL
     * ========================================================================= */

    /** Gắn mã hóa đơn và cập nhật trạng thái Chờ thanh toán / Đã thanh toán cho từng lượt trong hàng chờ */
    private static function gan_hoa_don_cho_hang_cho($danh_sach_hang_cho)
    {
        $tat_ca_hoa_don = InvoiceModel::all();
        foreach ($danh_sach_hang_cho as $chi_so => $luot) {
            $tt = isset($luot['status']) ? $luot['status'] : '';
            if ($tt == 'waiting') {
                $danh_sach_hang_cho[$chi_so]['invoice_id'] = null;
                $danh_sach_hang_cho[$chi_so]['invoice_status'] = 'none';
                continue;
            }
            $hd_khop = null;
            $ma_benh_an = isset($luot['emr_id']) ? (int)$luot['emr_id'] : 0;
            $ma_nhom = !empty($luot['visit_group']) ? trim((string)$luot['visit_group']) : trim((string)(isset($luot['number']) ? $luot['number'] : ''));

            foreach ($tat_ca_hoa_don as $hd) {
                if (isset($hd['status']) && $hd['status'] == 'cancelled') {
                    continue;
                }
                if ($ma_benh_an > 0 && isset($hd['emr_id']) && (int)$hd['emr_id'] == $ma_benh_an) {
                    $hd_khop = $hd;
                    break;
                }
                if ($ma_nhom != '' && isset($hd['visit_group']) && trim((string)$hd['visit_group']) == $ma_nhom) {
                    $hd_khop = $hd;
                    break;
                }
            }

            $danh_sach_hang_cho[$chi_so]['invoice_id'] = $hd_khop ? $hd_khop['id'] : null;
            $danh_sach_hang_cho[$chi_so]['invoice_status'] = $hd_khop ? $hd_khop['status'] : 'none';
            if ($tt == 'done' && $danh_sach_hang_cho[$chi_so]['invoice_status'] == 'pending') {
                $danh_sach_hang_cho[$chi_so]['status'] = 'waiting_payment';
                $danh_sach_hang_cho[$chi_so]['status_text'] = 'Chờ thanh toán';
                $danh_sach_hang_cho[$chi_so]['workflow_status'] = 'cho_thanh_toan';
                $danh_sach_hang_cho[$chi_so]['workflow_status_label'] = 'Chờ thanh toán';
            } elseif ($tt == 'done' && ($danh_sach_hang_cho[$chi_so]['invoice_status'] == 'paid' || $danh_sach_hang_cho[$chi_so]['invoice_status'] == 'refunded')) {
                $danh_sach_hang_cho[$chi_so]['status'] = 'paid';
                $danh_sach_hang_cho[$chi_so]['status_text'] = 'Đã thanh toán';
                $danh_sach_hang_cho[$chi_so]['workflow_status'] = 'da_thanh_toan';
                $danh_sach_hang_cho[$chi_so]['workflow_status_label'] = 'Đã thanh toán';
            }
        }
        return $danh_sach_hang_cho;
    }

    /** Hợp nhất hàng chờ, lịch hẹn hôm nay và lịch vắng mặt thành 1 danh sách duy nhất cho 5 bộ lọc */
    private static function tao_danh_sach_tiep_nhan_hop_nhat($ds_hang_cho, $lich_hom_nay, $lich_vang_mat)
    {
        $danh_sach = [];
        $da_co_lich = [];

        foreach ($ds_hang_cho as $luot) {
            $id_lich = isset($luot['appointment_id']) ? (int)$luot['appointment_id'] : 0;
            if ($id_lich > 0) {
                $da_co_lich[$id_lich] = true;
            }
            $tt_wf = isset($luot['workflow_status']) ? $luot['workflow_status'] : 'cho_kham';
            $tt_cu = isset($luot['status']) ? $luot['status'] : '';
            if ($tt_cu == 'in-progress') {
                $tt_wf = 'dang_kham';
            } elseif ($tt_cu == 'waiting_payment') {
                $tt_wf = 'cho_thanh_toan';
            } elseif ($tt_cu == 'paid') {
                $tt_wf = 'da_thanh_toan';
            } elseif ($tt_cu == 'cancelled') {
                $tt_wf = 'da_huy_luot';
            }

            $gio_ngan = substr((string)(!empty($luot['gio_hen_goc']) ? $luot['gio_hen_goc'] : (isset($luot['time']) ? $luot['time'] : '08:00')), 0, 5);
            $nhom = ['all'];
            if ($tt_wf == 'cho_kham' || $tt_wf == 'dang_kham') {
                $nhom[] = 'waiting';
            } elseif ($tt_wf == 'cho_thanh_toan' || $tt_wf == 'da_thanh_toan') {
                $nhom[] = 'paid';
            } elseif ($tt_wf == 'da_huy_luot') {
                $nhom[] = 'cancelled';
            }

            $chuoi_tim = trim($luot['patient_name'] . ' ' . (isset($luot['parent_name']) ? $luot['parent_name'] : '') . ' ' . $luot['phone'] . ' ' . $luot['doctor'] . ' ' . (isset($luot['room']) ? $luot['room'] : '') . ' ' . (isset($luot['symptoms']) ? $luot['symptoms'] : ''));
            $danh_sach[] = [
                'uid'         => 'q_' . (int)(isset($luot['id']) ? $luot['id'] : 0),
                'source'      => 'queue',
                'wf_key'      => $tt_wf,
                'shift_key'   => WorkflowStore::detectShiftKey($gio_ngan),
                'doctor'      => isset($luot['doctor']) ? $luot['doctor'] : '',
                'room'        => isset($luot['room']) ? $luot['room'] : '',
                'sort_time'   => $gio_ngan,
                'sections'    => $nhom,
                'search_text' => mb_strtolower($chuoi_tim, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($chuoi_tim),
                'raw'         => $luot,
            ];
        }

        foreach ($lich_hom_nay as $lich) {
            $id_lich = isset($lich['db_id']) ? (int)$lich['db_id'] : 0;
            if ($id_lich > 0 && isset($da_co_lich[$id_lich])) {
                continue;
            }
            if ($id_lich > 0) {
                $da_co_lich[$id_lich] = true;
            }
            $tt_wf = isset($lich['workflow_status']) ? $lich['workflow_status'] : 'chua_den';
            if ($tt_wf == 'cho_kham' && empty($lich['vitals_completed'])) {
                $tt_wf = 'chua_den';
            }
            $gio_ngan = substr((string)(isset($lich['time']) ? $lich['time'] : '08:00'), 0, 5);
            $nhom = ['all'];
            if ($tt_wf == 'chua_den' || $tt_wf == 'da_dat_lich') {
                $nhom[] = 'not_arrived';
            } elseif ($tt_wf == 'cho_kham' || $tt_wf == 'dang_kham') {
                $nhom[] = 'waiting';
            } elseif ($tt_wf == 'cho_thanh_toan' || $tt_wf == 'da_thanh_toan') {
                $nhom[] = 'paid';
            } elseif ($tt_wf == 'da_huy' || $tt_wf == 'da_huy_luot' || $tt_wf == 'khach_vang_mat') {
                $nhom[] = 'cancelled';
            }

            $chuoi_tim = trim($lich['patient'] . ' ' . (isset($lich['parent_name']) ? $lich['parent_name'] : '') . ' ' . $lich['phone'] . ' ' . $lich['doctor'] . ' ' . (isset($lich['room']) ? $lich['room'] : '') . ' ' . (isset($lich['reason']) ? $lich['reason'] : ''));
            $danh_sach[] = [
                'uid'         => 'a_' . $id_lich,
                'source'      => 'appt',
                'wf_key'      => $tt_wf,
                'shift_key'   => isset($lich['shift_key']) ? $lich['shift_key'] : WorkflowStore::detectShiftKey($gio_ngan),
                'doctor'      => isset($lich['doctor']) ? $lich['doctor'] : '',
                'room'        => isset($lich['room']) ? $lich['room'] : '',
                'sort_time'   => $gio_ngan,
                'sections'    => $nhom,
                'search_text' => mb_strtolower($chuoi_tim, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($chuoi_tim),
                'raw'         => $lich,
            ];
        }

        foreach ($lich_vang_mat as $lich) {
            $id_lich = isset($lich['db_id']) ? (int)$lich['db_id'] : 0;
            if ($id_lich > 0 && isset($da_co_lich[$id_lich])) {
                continue;
            }
            $gio_ngan = substr((string)(isset($lich['time']) ? $lich['time'] : '08:00'), 0, 5);
            $chuoi_tim = trim($lich['patient'] . ' ' . (isset($lich['parent_name']) ? $lich['parent_name'] : '') . ' ' . $lich['phone'] . ' ' . $lich['doctor']);
            $danh_sach[] = [
                'uid'         => 'ns_' . $id_lich,
                'source'      => 'appt',
                'wf_key'      => 'khach_vang_mat',
                'shift_key'   => isset($lich['shift_key']) ? $lich['shift_key'] : WorkflowStore::detectShiftKey($gio_ngan),
                'doctor'      => isset($lich['doctor']) ? $lich['doctor'] : '',
                'room'        => isset($lich['room']) ? $lich['room'] : '',
                'sort_time'   => $gio_ngan,
                'sections'    => ['all', 'cancelled'],
                'search_text' => mb_strtolower($chuoi_tim, 'UTF-8') . ' ' . BoKiemTraDuLieu::chuan_hoa_chuoi_khong_dau($chuoi_tim),
                'raw'         => $lich,
            ];
        }

        $bo_dem = ['all' => 0, 'waiting' => 0, 'not_arrived' => 0, 'paid' => 0, 'cancelled' => 0];
        foreach ($danh_sach as $muc) {
            foreach ($muc['sections'] as $ten_nhom) {
                if (isset($bo_dem[$ten_nhom])) {
                    $bo_dem[$ten_nhom]++;
                }
            }
        }
        return ['danh_sach' => $danh_sach, 'bo_dem' => $bo_dem];
    }

    /** Đếm số bé đang chờ khám theo từng bác sĩ */
    private static function dem_cho_theo_bac_si($ds_hang_cho)
    {
        $dem = [];
        foreach ($ds_hang_cho as $luot) {
            if (!isset($luot['status']) || $luot['status'] != 'waiting') {
                continue;
            }
            $ds_bs = !empty($luot['doctors_list']) && is_array($luot['doctors_list'])
                ? $luot['doctors_list']
                : [isset($luot['doctor']) ? $luot['doctor'] : ''];
            foreach ($ds_bs as $ten_bs) {
                $ten_bs = trim((string)$ten_bs);
                if ($ten_bs != '') {
                    $dem[$ten_bs] = isset($dem[$ten_bs]) ? ($dem[$ten_bs] + 1) : 1;
                }
            }
        }
        return $dem;
    }

    private static function chuyen_thanh_mang($gia_tri)
    {
        if (is_string($gia_tri)) {
            $chuoi = trim($gia_tri);
            if ($chuoi == '') {
                return [];
            }
            $giai_ma = json_decode($chuoi, true);
            $gia_tri = is_array($giai_ma) ? $giai_ma : explode(',', $chuoi);
        }
        if (!is_array($gia_tri)) {
            return [];
        }
        $ket_qua = [];
        foreach ($gia_tri as $muc) {
            $ten = trim((string)$muc);
            if ($ten != '') {
                $ket_qua[] = $ten;
            }
        }
        return $ket_qua;
    }

    private static function tao_phan_hoi($thanh_cong, $thong_bao, $du_lieu = [])
    {
        return [
            'thanh_cong' => (bool)$thanh_cong,
            'thong_bao'  => (string)$thong_bao,
            'du_lieu'    => (array)$du_lieu,
        ];
    }
}
