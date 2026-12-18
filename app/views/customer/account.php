<?php
$phu_huynh = $phu_huynh ?? [];
$danh_sach_be = $danh_sach_be ?? [];
$danh_sach_be_loc_lich = $danh_sach_be_loc_lich ?? [];
$danh_sach_lich_hen = $danh_sach_lich_hen ?? [];
$lich_hen_sap_toi = $lich_hen_sap_toi ?? [];
$bo_loc_lich_hen = $bo_loc_lich_hen ?? ['be_id' => 0, 'trang_thai' => ''];
$lich_tai_kham = $lich_tai_kham ?? [];
$lich_su_kham_va_hoa_don = $lich_su_kham_va_hoa_don ?? [];
$danh_sach_bac_si = $danh_sach_bac_si ?? [];
$tong_da_chi_tieu = (float)($tong_da_chi_tieu ?? 0);
$tong_cho_thanh_toan = (float)($tong_cho_thanh_toan ?? 0);
$moc_dong_bo = (int)($moc_dong_bo ?? 1);

$tab_yeu_cau = trim((string)($_GET['tab'] ?? 'dat_lich'));
$ban_do_tab = [
    'dat_lich'        => 'dat_lich',
    'booking'         => 'dat_lich',
    'reexams'         => 'dat_lich',
    'lich_hen'        => 'lich_hen',
    'appointments'    => 'lich_hen',
    'lich_su'         => 'lich_su',
    'lich_su_hoa_don' => 'lich_su',
    'history'         => 'lich_su',
    'invoices'        => 'lich_su',
    'ho_so_be'        => 'ho_so_be',
    'children'        => 'ho_so_be',
    'ho_so_ca_nhan'   => 'ho_so_ca_nhan',
    'info'            => 'ho_so_ca_nhan',
    'profile'         => 'ho_so_ca_nhan',
];
$tab_hien_tai = $ban_do_tab[$tab_yeu_cau] ?? 'dat_lich';

// 5 tab chính thức của Phụ huynh (đã bỏ hoàn toàn Đánh giá & Khiếu nại)
$danh_sach_tab = [
    ['dat_lich', 'Đặt lịch', 'calendar-plus'],
    ['lich_hen', 'Lịch hẹn', 'calendar-check'],
    ['lich_su', 'Lịch sử khám & Hóa đơn', 'clipboard-list'],
    ['ho_so_be', 'Hồ sơ Bé', 'baby'],
    ['ho_so_ca_nhan', 'Hồ sơ cá nhân', 'id-card'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($tieu_de_trang ?? 'Cổng Phụ Huynh — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <section class="bg-white rounded-3xl border border-dominant-border shadow-sm overflow-hidden">
            <!-- Thanh Tab Ngang -->
            <div class="px-4 sm:px-6 pt-4 pb-3 border-b border-dominant-border flex flex-wrap items-center gap-1.5 bg-white">
                <?php foreach ($danh_sach_tab as [$ma_tab, $nhan_tab, $bieu_tuong]):
                    $dang_chon = ($tab_hien_tai === $ma_tab);
                ?>
                    <button type="button" id="tab-btn-<?= $ma_tab ?>" onclick="kcChuyenTabTaiKhoan('<?= $ma_tab ?>')"
                        class="prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer <?= $dang_chon ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                        <i data-lucide="<?= $bieu_tuong ?>" class="w-3.5 h-3.5 shrink-0"></i>
                        <span><?= $nhan_tab ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="p-6 sm:p-7">
                <div id="prof-panel-dat_lich" class="prof-panel <?= $tab_hien_tai === 'dat_lich' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display font-bold text-lg text-secondary">Đặt Lịch Khám Cho Bé</h2>
                        <div class="inline-flex p-1 rounded-2xl bg-dominant-bg border border-dominant-border gap-1">
                            <button type="button" id="prof-mode-btn-new" onclick="kcSetProfBookingMode('new')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-secondary text-white shadow-sm flex items-center gap-1.5">
                                <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i> Đặt lịch mới
                            </button>
                            <button type="button" id="prof-mode-btn-reexam" onclick="kcSetProfBookingMode('reexam')"
                                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer text-slate-600 hover:text-secondary flex items-center gap-1.5">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Lịch tái khám (<?= count($lich_tai_kham) ?>)
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($phu_huynh['dang_bi_khoa'])): ?>
                        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
                            Tài khoản hiện đang tạm khóa quyền đặt lịch trực tuyến<?= !empty($phu_huynh['ly_do_khoa']) ? (': ' . htmlspecialchars((string)$phu_huynh['ly_do_khoa'])) : '. Vui lòng liên hệ quầy Lễ tân để được hỗ trợ.' ?>
                        </div>
                    <?php endif; ?>

                    <!-- Khung xem Lịch tái khám do Bác sĩ hẹn -->
                    <div id="prof-reexam-view" class="hidden max-w-4xl space-y-4">
                        <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm font-bold text-orange-900 flex items-center gap-1.5">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Lịch Tái Khám Theo Hẹn Bác Sĩ
                                </div>
                                <button type="button" onclick="kcSetProfBookingMode('new')" class="px-3 py-1.5 rounded-xl bg-white border border-orange-200 text-xs font-bold text-secondary hover:bg-secondary-light cursor-pointer">
                                    ← Quay lại đặt lịch mới
                                </button>
                            </div>
                            <?php if (empty($lich_tai_kham)): ?>
                                <div class="p-5 rounded-xl bg-white border border-orange-200 text-center text-xs text-slate-500">Hiện chưa có lịch tái khám nào.</div>
                            <?php else: ?>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <?php foreach ($lich_tai_kham as $tk): ?>
                                        <div class="p-4 rounded-2xl bg-white border border-orange-200 space-y-1.5 text-xs shadow-sm min-w-0">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="font-bold text-sm text-slate-900 min-w-0 break-words"><?= htmlspecialchars((string)($tk['child_name'] ?? '')) ?></div>
                                                <span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-800 text-[10px] font-bold shrink-0"><?= htmlspecialchars((string)($tk['status_label'] ?? 'Lịch tái khám')) ?></span>
                                            </div>
                                            <div class="text-secondary font-semibold break-words">
                                                Thời gian khám: <?= htmlspecialchars((string)($tk['date'] ?? '') . (!empty($tk['time_range']) ? (' · ' . $tk['time_range']) : '')) ?>
                                            </div>
                                            <div class="text-slate-700 break-words">
                                                Bác sĩ: <strong><?= htmlspecialchars((string)($tk['doctor'] ?? '')) ?></strong><?= !empty($tk['room']) ? ' · ' . htmlspecialchars((string)$tk['room']) : '' ?>
                                            </div>
                                            <?php if (!empty($tk['diagnosis'])): ?>
                                                <div class="text-slate-500 break-words">Nội dung: <?= htmlspecialchars((string)$tk['diagnosis']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($tk['advice'])): ?>
                                                <div class="text-slate-500 break-words">Dặn dò: <?= htmlspecialchars((string)$tk['advice']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form id="prof-booking-form" class="grid sm:grid-cols-2 gap-4 max-w-4xl">
                        <input type="hidden" name="hinh_thuc_kham" id="prof-book-type" value="Khám thường">

                        <div class="sm:col-span-2 grid sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-dominant-bg/70 border border-dominant-border">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Họ tên phụ huynh (từ tài khoản)</label>
                                <input type="text" value="<?= htmlspecialchars((string)($phu_huynh['ho_va_ten'] ?? '')) ?>" readonly disabled
                                    class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 text-sm font-semibold cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Số điện thoại liên hệ</label>
                                <input type="text" value="<?= htmlspecialchars((string)($phu_huynh['so_dien_thoai'] ?? '')) ?>" readonly disabled
                                    class="w-full px-3.5 py-2 rounded-xl border border-dominant-border bg-slate-100 text-slate-700 text-sm font-semibold cursor-not-allowed">
                            </div>
                        </div>

                        <div class="sm:col-span-2 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <label class="block text-xs font-bold text-slate-700">Chọn bé hoặc nhập thông tin bé mới *</label>
                            </div>
                            <?php if (empty($danh_sach_be)): ?>
                                <input type="hidden" name="ma_benh_nhi" id="prof-book-child" value="moi">
                            <?php else: ?>
                                <select name="ma_benh_nhi" id="prof-book-child" onchange="kcToggleProfNewChild()" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                    <?php foreach ($danh_sach_be as $be): ?>
                                        <option value="<?= (int)$be['ma_benh_nhi'] ?>">
                                            <?= htmlspecialchars($be['ho_ten_be']) ?> (<?= htmlspecialchars($be['gioi_tinh']) ?> · <?= htmlspecialchars($be['ngay_sinh'] ?: $be['tuoi_hien_thi']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="moi">+ Nhập thông tin bé mới ngay trên biểu mẫu...</option>
                                </select>
                            <?php endif; ?>

                            <div id="prof-new-child-wrap" class="<?= empty($danh_sach_be) ? '' : 'hidden' ?> p-4 rounded-2xl border border-secondary/30 bg-secondary-light/25 grid sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2 text-xs font-bold text-secondary">Thông tin bé mới cần đặt lịch</div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Họ tên bé *</label>
                                    <input type="text" name="ho_ten_be_moi" id="prof-new-child-name" placeholder="VD: Bé Nguyễn Gia Bảo" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Ngày sinh bé *</label>
                                    <input type="date" name="ngay_sinh_be_moi" id="prof-new-child-dob" max="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Giới tính bé *</label>
                                    <select name="gioi_tinh_be_moi" id="prof-new-child-gender" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                        <option value="Nam">Nam</option>
                                        <option value="Nữ">Nữ</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Mã định danh / Giấy khai sinh <span class="font-normal text-slate-400">(Tùy chọn)</span></label>
                                    <input type="text" name="ma_dinh_danh_be_moi" id="prof-new-child-nid" placeholder="Không bắt buộc" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Lưu ý sức khỏe (Dị ứng, bệnh nền nếu có)</label>
                                    <input type="text" name="luu_y_suc_khoe_be_moi" id="prof-new-child-notes" placeholder="VD: Dị ứng hải sản, hen phế quản..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ngày khám *</label>
                            <input type="date" name="ngay_hen_kham" id="prof-book-date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" onchange="kcSyncAcctSlots()" required class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Khung giờ dự kiến *</label>
                            <select name="khung_gio_hen" id="prof-book-time" onchange="kcRenderAcctSeq(); kcApplyAcctDoctorAvailability();" class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select>
                        </div>
                        <div class="sm:col-span-2 hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900" id="prof-book-shift-note"></div>
                        <div class="sm:col-span-2 hidden p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900" id="prof-book-seq-note"></div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Bác sĩ phụ trách (tùy chọn)</label>
                            <button type="button" id="prof-btn-toggle-doctors" onclick="kcToggleProfDoctorPanel()"
                                class="w-full px-4 py-2.5 rounded-xl border border-dominant-border hover:border-secondary bg-white text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                <span id="prof-doctor-btn-label" class="text-sm font-semibold text-slate-800 truncate">Chọn bác sĩ</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span id="prof-doctor-mode-badge" class="hidden px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"></span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                                </span>
                            </button>
                            <p class="text-[11px] text-slate-400 mt-1">Chọn ngày và khung giờ trước; chỉ bác sĩ còn trống lịch trong khung giờ đó mới có thể chọn.</p>
                        </div>

                        <div class="sm:col-span-2 hidden p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2.5" id="prof-book-doctors-wrap">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-secondary">Danh sách Bác sĩ đang mở nhận lịch</span>
                                <button type="button" onclick="kcClearProfDoctors()" class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer">Bỏ chọn</button>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach ($danh_sach_bac_si as $bs): ?>
                                    <label class="flex items-center gap-3 p-3 rounded-2xl border border-dominant-border bg-white hover:border-secondary cursor-pointer transition">
                                        <input type="checkbox" name="danh_sach_bac_si[]" value="<?= (int)$bs['id'] ?>" data-doc-name="<?= htmlspecialchars($bs['name']) ?>" data-doc-price="<?= (int)round((float)($bs['price'] ?? 200000)) ?>" onchange="kcOnProfDoctorsChanged()" class="prof-book-doc w-4 h-4 accent-emerald-600">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($bs['name']) ?></span>
                                            <span class="block text-[11px] text-slate-500">Phí khám: <?= formatMoney($bs['price'] ?? 0) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Ghi chú triệu chứng</label>
                            <textarea name="ghi_chu" rows="2" placeholder="VD: Bé sốt nhẹ, ho khan, cần bác sĩ tư vấn thêm..." class="w-full px-4 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" <?= !empty($phu_huynh['dang_bi_khoa']) ? 'disabled' : '' ?> class="px-6 py-3 rounded-2xl bg-accent hover:bg-accent-hover disabled:opacity-50 text-white font-bold text-sm transition cursor-pointer">
                                Đặt Lịch Ngay
                            </button>
                        </div>
                    </form>

                    <!-- Lịch hẹn sắp tới -->
                    <div class="pt-5 border-t border-dominant-border max-w-4xl space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-sm text-secondary flex items-center gap-1.5">
                                <i data-lucide="calendar-check" class="w-4 h-4"></i> Lịch Hẹn Sắp Tới (<?= count($lich_hen_sap_toi) ?>)
                            </h3>
                            <button type="button" onclick="kcChuyenTabTaiKhoan('lich_hen')" class="text-xs font-bold text-secondary hover:underline cursor-pointer">
                                Quản lý toàn bộ lịch hẹn →
                            </button>
                        </div>
                        <?php if (empty($lich_hen_sap_toi)): ?>
                            <div class="p-4 rounded-2xl bg-dominant-bg text-xs text-slate-500">Chưa có lịch hẹn nào sắp tới.</div>
                        <?php else: ?>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <?php foreach (array_slice($lich_hen_sap_toi, 0, 4) as $lh): ?>
                                    <button type="button" onclick="kcChuyenTabTaiKhoan('lich_hen')" class="text-left p-3.5 rounded-2xl border border-dominant-border bg-dominant-bg/40 hover:border-secondary transition flex items-center justify-between gap-2 cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-slate-900 truncate"><?= htmlspecialchars($lh['ho_ten_be']) ?></div>
                                            <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($lh['khung_gio_hien_thi']) ?> · <?= htmlspecialchars($lh['ngay_hen_kham']) ?> · <?= htmlspecialchars($lh['ten_bac_si']) ?></div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0 bg-teal-50 text-teal-700 border-teal-200"><?= htmlspecialchars($lh['nhan_trang_thai']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="prof-panel-lich_hen" class="prof-panel <?= $tab_hien_tai === 'lich_hen' ? '' : 'hidden' ?> space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Danh Sách Lịch Hẹn (<?= count($danh_sach_lich_hen) ?>)</h2>
                            <p class="text-xs text-slate-500">Hỗ trợ lọc theo bé &amp; trạng thái, đổi ngày giờ, bổ sung ghi chú và hủy lịch trước giờ khám tối thiểu 60 phút.</p>
                        </div>
                        <button type="button" onclick="kcChuyenTabTaiKhoan('dat_lich')" class="px-3.5 py-2 rounded-xl bg-secondary text-white text-xs font-bold cursor-pointer">+ Đặt thêm lịch</button>
                    </div>

                    <form method="GET" action="index.php" class="grid sm:grid-cols-12 gap-2.5 p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border items-end">
                        <input type="hidden" name="page" value="customer">
                        <input type="hidden" name="action" value="tai_khoan">
                        <input type="hidden" name="tab" value="lich_hen">
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Lọc theo bé</label>
                            <select name="be_id" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs focus:outline-none focus:border-secondary">
                                <option value="0">Tất cả các bé</option>
                                <?php foreach ($danh_sach_be_loc_lich as $id_be_loc => $ten_be_loc): ?>
                                    <option value="<?= (int)$id_be_loc ?>" <?= (int)$bo_loc_lich_hen['be_id'] === (int)$id_be_loc ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ten_be_loc) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Lọc theo trạng thái</label>
                            <select name="trang_thai" class="w-full px-3 py-2 rounded-xl border border-dominant-border bg-white text-xs focus:outline-none focus:border-secondary">
                                <option value="tat_ca" <?= ($bo_loc_lich_hen['trang_thai'] === '' || $bo_loc_lich_hen['trang_thai'] === 'tat_ca') ? 'selected' : '' ?>>Tất cả trạng thái</option>
                                <option value="da_dat_lich" <?= $bo_loc_lich_hen['trang_thai'] === 'da_dat_lich' ? 'selected' : '' ?>>Đã đặt lịch</option>
                                <option value="da_huy" <?= $bo_loc_lich_hen['trang_thai'] === 'da_huy' ? 'selected' : '' ?>>Đã hủy</option>
                            </select>
                        </div>
                        <div class="sm:col-span-3 flex gap-2">
                            <button type="submit" class="flex-1 px-3 py-2 rounded-xl bg-secondary hover:bg-secondary-dark text-white text-xs font-bold cursor-pointer transition">Lọc</button>
                            <a href="index.php?page=customer&action=tai_khoan&tab=lich_hen" class="px-3 py-2 rounded-xl border border-dominant-border bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 text-center transition">Xóa lọc</a>
                        </div>
                    </form>

                    <?php if (empty($danh_sach_lich_hen)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Không có lịch hẹn nào phù hợp.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($danh_sach_lich_hen as $lich):
                                $da_huy = ($lich['trang_thai'] === 'da_huy');
                                $lop_nhan = $da_huy ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-teal-50 text-teal-700 border-teal-200';
                            ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3">
                                    <div class="space-y-1 min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-sm text-slate-900 break-words"><?= htmlspecialchars($lich['ho_ten_be']) ?></span>
                                            <?php if (!empty($lich['ngay_sinh_be']) || !empty($lich['gioi_tinh_be'])): ?>
                                                <span class="text-[11px] text-slate-500">(<?= htmlspecialchars($lich['gioi_tinh_be']) ?><?= !empty($lich['ngay_sinh_be']) ? ' · Sinh ' . htmlspecialchars($lich['ngay_sinh_be']) : '' ?>)</span>
                                            <?php endif; ?>
                                            <span class="px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[10px] font-bold"><?= htmlspecialchars($lich['hinh_thuc_kham']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 break-words">
                                            <?= htmlspecialchars($lich['ten_bac_si']) ?> · <strong><?= htmlspecialchars($lich['khung_gio_hien_thi']) ?> ngày <?= htmlspecialchars($lich['ngay_hen_kham']) ?></strong> (<?= htmlspecialchars($lich['ten_ca_kham']) ?>)
                                        </div>
                                        <?php if (!empty($lich['ghi_chu_khach_hang'])): ?>
                                            <div title="<?= htmlspecialchars($lich['ghi_chu_khach_hang']) ?>" class="text-[11px] text-secondary font-medium break-all sm:break-words whitespace-pre-line line-clamp-3 max-w-full overflow-hidden">Ghi chú: <?= htmlspecialchars($lich['ghi_chu_khach_hang']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($da_huy && !empty($lich['ly_do_huy'])): ?>
                                            <div class="text-[11px] text-rose-600 break-words">Lý do hủy: <?= htmlspecialchars($lich['ly_do_huy']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <span class="px-3 py-1 rounded-full border text-xs font-bold <?= $lop_nhan ?>"><?= htmlspecialchars($lich['nhan_trang_thai']) ?></span>
                                        <?php if (!$da_huy): ?>
                                            <?php if (!empty($lich['dang_trong_kham']) || empty($lich['duoc_phep_sua_huy'])): ?>
                                                <button type="button" onclick='showToast("Đã khóa thao tác", <?= json_attr($lich['ly_do_khoa_sua_huy'] ?: "Lịch hẹn đã khóa đổi/hủy trước giờ khám dưới 60 phút hoặc bé đang khám.") ?>, "warning")'
                                                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 text-xs font-bold cursor-not-allowed">
                                                    Đã khóa sửa/hủy
                                                </button>
                                            <?php else: ?>
                                                <button type="button" onclick='profOpenNoteModal(<?= json_attr($lich) ?>)' class="px-3 py-1.5 rounded-xl border border-sky-200 text-sky-700 hover:bg-sky-50 text-xs font-bold cursor-pointer">Ghi chú</button>
                                                <button type="button" onclick='profOpenResched(<?= json_attr($lich) ?>)' class="px-3 py-1.5 rounded-xl border border-secondary text-secondary hover:bg-secondary hover:text-white text-xs font-bold cursor-pointer">Đổi lịch</button>
                                                <button type="button" onclick='profOpenCancelModal(<?= json_attr($lich) ?>)' class="px-3 py-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold cursor-pointer">Hủy</button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="prof-panel-lich_su" class="prof-panel <?= $tab_hien_tai === 'lich_su' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-secondary-light/60 border border-dominant-border rounded-2xl p-4">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Lịch Sử Khám &amp; Hóa Đơn (<?= count($lich_su_kham_va_hoa_don) ?>)</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Tra cứu kết quả khám bệnh, đơn thuốc, lịch tái khám và hóa đơn viện phí của bé.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-5">
                            <?php if ($tong_cho_thanh_toan > 0): ?>
                                <div class="text-right">
                                    <div class="text-[11px] font-bold text-amber-800 uppercase">Đang chờ thanh toán</div>
                                    <div class="font-display font-extrabold text-xl text-amber-700 tabular-nums"><?= formatMoney($tong_cho_thanh_toan) ?></div>
                                </div>
                            <?php endif; ?>
                            <div class="text-right">
                                <div class="text-[11px] font-bold text-secondary-dark uppercase">Tổng đã thanh toán</div>
                                <div class="font-display font-extrabold text-2xl text-secondary tabular-nums"><?= formatMoney($tong_da_chi_tieu) ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if (empty($lich_su_kham_va_hoa_don)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Chưa có lượt khám hoặc hóa đơn nào được ghi nhận.</div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($lich_su_kham_va_hoa_don as $luot):
                                $hd = $luot['hoa_don'] ?? null;
                                $tt_hd = $hd['trang_thai'] ?? '';
                                $lop_hd = match ($tt_hd) {
                                    'da_thanh_toan'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'da_hoan_tien'   => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'cho_thanh_toan' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default          => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 hover:border-secondary transition flex flex-wrap items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-2.5 py-0.5 rounded-full bg-accent-light text-secondary-dark text-xs font-bold"><?= htmlspecialchars($luot['ma_dot_kham']) ?></span>
                                            <?php if ($hd): ?>
                                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-dominant-border text-slate-700 text-xs font-bold"><?= htmlspecialchars($hd['ma_hoa_don']) ?></span>
                                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold <?= $lop_hd ?>"><?= htmlspecialchars($hd['nhan_trang_thai']) ?></span>
                                            <?php endif; ?>
                                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($luot['ho_ten_be']) ?></span>
                                            <span class="text-xs text-slate-500">· Ngày khám: <?= htmlspecialchars($luot['ngay_kham']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 break-words">
                                            BS: <strong><?= htmlspecialchars($luot['ten_bac_si']) ?></strong>
                                            · Chẩn đoán: <strong class="text-secondary-dark"><?= htmlspecialchars($luot['ket_luan_chan_doan'] ?: 'Chưa có kết luận') ?></strong>
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            <?= count($luot['ket_qua_xet_nghiem']) ?> xét nghiệm/dịch vụ · <?= count($luot['don_thuoc']) ?> thuốc đã kê
                                            <?php if ($tt_hd === 'cho_thanh_toan' && !empty($luot['ma_vietqr'])): ?>
                                                · <strong class="text-amber-700">Có sẵn mã VietQR để quét thanh toán</strong>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                                        <?php if ($hd): ?>
                                            <div class="text-right">
                                                <div class="text-[10px] font-semibold text-slate-400 uppercase">Tổng hóa đơn</div>
                                                <div class="font-display font-extrabold text-base <?= $tt_hd === 'cho_thanh_toan' ? 'text-amber-700' : 'text-secondary' ?> tabular-nums"><?= formatMoney($hd['tong_tien_phai_tra']) ?></div>
                                            </div>
                                        <?php endif; ?>
                                        <button type="button" onclick='kcMoChiTietKhamVaHoaDon(<?= json_attr($luot) ?>)'
                                            class="px-4 py-2 rounded-xl <?= $tt_hd === 'cho_thanh_toan' ? 'bg-accent hover:bg-accent-hover' : 'bg-secondary hover:bg-secondary-dark' ?> text-white text-xs font-bold cursor-pointer shrink-0 flex items-center gap-1.5 shadow-sm">
                                            <i data-lucide="<?= $tt_hd === 'cho_thanh_toan' ? 'qr-code' : 'file-text' ?>" class="w-3.5 h-3.5"></i>
                                            <?= $tt_hd === 'cho_thanh_toan' ? 'Xem chi tiết & Mã QR' : 'Xem chi tiết' ?>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="prof-panel-ho_so_be" class="prof-panel <?= $tab_hien_tai === 'ho_so_be' ? '' : 'hidden' ?> space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-bold text-lg text-secondary">Hồ Sơ Các Bé (<?= count($danh_sach_be) ?>)</h2>
                            <p class="text-xs text-slate-500">Thông tin sức khỏe các bé đã thăm khám tại phòng khám.</p>
                        </div>
                    </div>
                    <?php if (empty($danh_sach_be)): ?>
                        <div class="p-8 rounded-2xl bg-dominant-bg border border-dominant-border text-center text-sm text-slate-500 space-y-2">
                            <div>Chưa có hồ sơ bệnh nhi nào hoàn tất khám.</div>
                            <div class="text-xs text-slate-400">Phụ huynh vui lòng nhập thông tin bé mới trực tiếp tại tab <strong>Đặt lịch</strong>; hồ sơ sẽ xuất hiện sau khi bé khám xong.</div>
                        </div>
                    <?php else: ?>
                        <div class="grid lg:grid-cols-2 gap-4">
                            <?php foreach ($danh_sach_be as $be): ?>
                                <div class="p-5 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-3.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-12 h-12 rounded-2xl bg-secondary text-white font-bold flex items-center justify-center text-sm shrink-0"><?= htmlspecialchars($be['anh_dai_dien']) ?></div>
                                            <div class="min-w-0">
                                                <div class="font-display font-bold text-base text-slate-900 truncate"><?= htmlspecialchars($be['ho_ten_be']) ?></div>
                                                <div class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($be['tuoi_hien_thi']) ?> · <?= htmlspecialchars($be['gioi_tinh']) ?> · Sinh <?= htmlspecialchars($be['ngay_sinh'] ?: '—') ?></div>
                                            </div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold shrink-0">Đã khám xong</span>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Cân nặng gần nhất</div>
                                            <div class="font-bold text-secondary mt-0.5"><?= $be['can_nang_kg'] !== null ? htmlspecialchars((string)$be['can_nang_kg']) . ' kg' : 'Chưa đo' ?></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Chiều cao gần nhất</div>
                                            <div class="font-bold text-secondary mt-0.5"><?= $be['chieu_cao_cm'] !== null ? htmlspecialchars((string)$be['chieu_cao_cm']) . ' cm' : 'Chưa đo' ?></div>
                                        </div>
                                        <div class="p-2.5 rounded-xl bg-white border border-slate-200">
                                            <div class="text-[11px] text-slate-500">Số lần khám</div>
                                            <div class="font-bold text-slate-800 mt-0.5"><?= (int)$be['so_lan_kham'] ?> lần</div>
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-2 gap-x-4 gap-y-1.5 text-xs bg-white p-3.5 rounded-xl border border-dominant-border">
                                        <div><span class="text-slate-500">Mã định danh / KS:</span> <strong class="text-slate-800"><?= htmlspecialchars($be['so_dinh_danh_ca_nhan'] ?: 'Chưa cập nhật') ?></strong></div>
                                        <div><span class="text-slate-500">Lần khám gần nhất:</span> <strong class="text-slate-800"><?= htmlspecialchars($be['lan_kham_cuoi']) ?></strong></div>
                                    </div>

                                    <div class="p-3 rounded-xl text-xs <?= $be['ghi_chu_ho_so'] === '' ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' ?>">
                                        <strong>Lưu ý sức khỏe (Dị ứng, bệnh nền):</strong>
                                        <span><?= $be['ghi_chu_ho_so'] !== '' ? htmlspecialchars($be['ghi_chu_ho_so']) : 'Không ghi nhận lưu ý đặc biệt' ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="prof-panel-ho_so_ca_nhan" class="prof-panel <?= $tab_hien_tai === 'ho_so_ca_nhan' ? '' : 'hidden' ?> space-y-6">
                    <div>
                        <h2 class="font-display font-bold text-lg text-secondary mb-3">Cập Nhật Thông Tin Tài Khoản Phụ Huynh</h2>
                        <div class="mb-4 p-3.5 rounded-2xl bg-dominant-bg border border-dominant-border flex flex-wrap items-center gap-3 text-xs text-slate-700 max-w-2xl">
                            <span><strong>Họ tên:</strong> <?= htmlspecialchars($phu_huynh['ho_va_ten'] ?? '—') ?></span>
                            <span>· <strong>Quan hệ:</strong> <?= htmlspecialchars($phu_huynh['moi_quan_he'] ?: 'Cha/Mẹ') ?></span>
                            <span>· <strong>Ngày sinh:</strong> <?= htmlspecialchars(!empty($phu_huynh['ngay_sinh']) ? ClinicService::toVnDate((string)$phu_huynh['ngay_sinh']) : 'Chưa cập nhật') ?></span>
                            <span>· <strong>Giới tính:</strong> <?= htmlspecialchars($phu_huynh['gioi_tinh'] ?? 'Nữ') ?></span>
                            <span>· <strong>SĐT:</strong> <?= htmlspecialchars($phu_huynh['so_dien_thoai'] ?? '—') ?></span>
                        </div>
                        <form id="form-update-account" class="space-y-4 max-w-2xl">
                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Họ và Tên *</label>
                                    <input type="text" name="ho_va_ten" value="<?= htmlspecialchars($phu_huynh['ho_va_ten'] ?? '') ?>" required class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Ngày sinh</label>
                                    <input type="date" name="ngay_sinh" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($phu_huynh['ngay_sinh'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Giới tính</label>
                                    <select name="gioi_tinh" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                        <option value="Nữ" <?= ($phu_huynh['gioi_tinh'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                                        <option value="Nam" <?= ($phu_huynh['gioi_tinh'] ?? '') === 'Nam' ? 'selected' : '' ?>>Nam</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Quan hệ với bé</label>
                                    <select name="moi_quan_he" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm bg-white">
                                        <?php foreach (['Cha/Mẹ', 'Mẹ', 'Ba/Bố', 'Ông/Bà', 'Người giám hộ'] as $qh): ?>
                                            <option value="<?= $qh ?>" <?= ($phu_huynh['moi_quan_he'] ?? 'Cha/Mẹ') === $qh ? 'selected' : '' ?>><?= $qh ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Số căn cước (12 số)</label>
                                    <input type="text" name="so_cccd" pattern="[0-9]{12}" maxlength="12" value="<?= htmlspecialchars($phu_huynh['so_cccd'] ?? '') ?>" placeholder="Nhập 12 chữ số CCCD" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Thư điện tử (Email)</label>
                                    <input type="email" name="email_lien_he" value="<?= htmlspecialchars($phu_huynh['email_lien_he'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Địa chỉ</label>
                                    <input type="text" name="dia_chi" value="<?= htmlspecialchars($phu_huynh['dia_chi'] ?? '') ?>" class="w-full px-4 py-3 rounded-xl border border-dominant-border text-sm">
                                </div>
                            </div>
                            <button type="submit" class="px-6 py-3 rounded-2xl bg-secondary hover:bg-secondary-dark text-white font-bold text-sm transition cursor-pointer">
                                Lưu Cập Nhật Tài Khoản
                            </button>
                        </form>
                    </div>

                    <div class="pt-5 border-t border-dominant-border max-w-2xl">
                        <h3 class="font-display font-bold text-base text-secondary mb-3">Đổi Mật Khẩu Đăng Nhập</h3>
                        <form id="form-change-password" class="grid sm:grid-cols-2 gap-3 items-end">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu hiện tại *</label>
                                <input type="password" name="mat_khau_hien_tai" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mật khẩu mới * (6–64 ký tự)</label>
                                <input type="password" name="mat_khau_moi" required minlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nhập lại mật khẩu mới *</label>
                                <input type="password" name="nhap_lai_mat_khau_moi" required minlength="6" class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm">
                            </div>
                            <button type="submit" class="py-2.5 px-4 rounded-xl bg-accent hover:bg-accent-hover text-white font-bold text-xs cursor-pointer">Đổi mật khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div id="prof-medrecord-detail-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-dominant-border pb-3">
                <div>
                    <h3 class="font-display font-bold text-lg sm:text-xl text-secondary">Chi Tiết Lượt Khám &amp; Hóa Đơn <span id="prof-rec-det-code"></span></h3>
                    <div class="text-xs text-slate-500 mt-0.5" id="prof-rec-det-meta"></div>
                </div>
                <button type="button" data-modal-close="prof-medrecord-detail-modal" class="p-1.5 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div id="prof-rec-det-body" class="space-y-5 text-xs sm:text-sm"></div>
        </div>
    </div>

    <div id="prof-resched-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Đổi Ngày &amp; Khung Giờ Hẹn</h3>
                <button type="button" data-modal-close="prof-resched-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-resched-form" class="space-y-3 text-xs">
                <input type="hidden" name="ma_phieu_hen" id="pr-id">
                <input type="hidden" id="pr-doc-id" value="">
                <div id="pr-summary" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-slate-700"></div>
                <div><label class="font-bold block mb-1">Ngày khám mới *</label><input type="date" name="ngay_hen_moi" id="pr-date" min="<?= date('Y-m-d') ?>" onchange="profLoadReschedSlots()" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></div>
                <div><label class="font-bold block mb-1">Khung giờ dự kiến mới *</label><select name="khung_gio_moi" id="pr-time" required class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm bg-white"></select></div>
                <div id="pr-shift-note" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs"></div>
                <div><label class="font-bold block mb-1">Ghi chú gửi Bác sĩ (tùy chọn)</label><textarea name="ghi_chu" id="pr-notes" rows="2" placeholder="VD: Bé mới uống hạ sốt..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Lưu thay đổi</button>
            </form>
        </div>
    </div>

    <div id="prof-note-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-secondary">Bổ Sung Ghi Chú Lịch Hẹn</h3>
                <button type="button" data-modal-close="prof-note-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-note-form" class="space-y-3 text-xs">
                <input type="hidden" name="ma_phieu_hen" id="pn-id">
                <div id="pn-summary" class="p-3 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1 text-slate-700"></div>
                <div id="pn-existing-wrap" class="hidden p-3 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-1">
                    <div class="font-bold text-amber-900">Ghi chú đã gửi trước đó:</div>
                    <div id="pn-existing-text" class="text-slate-700 whitespace-pre-line leading-relaxed"></div>
                </div>
                <div><label class="font-bold block mb-1">Nội dung ghi chú bổ sung mới gửi Bác sĩ &amp; Lễ tân *</label><textarea name="ghi_chu" id="pn-notes" rows="3" required placeholder="VD: Bé bị dị ứng thời tiết, mới sốt 38.5 độ..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <button type="submit" class="w-full py-3 rounded-2xl bg-secondary text-white font-bold text-sm cursor-pointer">Gửi ghi chú bổ sung</button>
            </form>
        </div>
    </div>

    <div id="prof-cancel-modal" class="kc-modal hidden fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-dominant-border">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-lg text-rose-700">Hủy Lịch Hẹn</h3>
                <button type="button" data-modal-close="prof-cancel-modal" class="p-1 rounded-xl hover:bg-slate-100 cursor-pointer"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form id="prof-cancel-form" class="space-y-3 text-xs">
                <input type="hidden" name="ma_phieu_hen" id="pc-id">
                <div id="pc-summary" class="p-3 rounded-2xl bg-rose-50/60 border border-rose-200 space-y-1 text-slate-700"></div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Lý do gợi ý:</label>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach (['Gia đình bận việc đột xuất', 'Bé đã đỡ bệnh', 'Muốn đặt ngày/bác sĩ khác'] as $ly_do): ?>
                            <button type="button" onclick="document.getElementById('pc-reason').value = this.textContent" class="px-2.5 py-1 rounded-lg bg-dominant-bg hover:bg-rose-50 border border-dominant-border text-[11px] font-semibold cursor-pointer"><?= htmlspecialchars($ly_do) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div><label class="font-bold block mb-1">Lý do hủy *</label><textarea name="ly_do_huy" id="pc-reason" rows="2" required placeholder="Nhập lý do hủy lịch..." class="w-full px-3.5 py-2.5 rounded-xl border border-dominant-border text-sm"></textarea></div>
                <div class="flex gap-2">
                    <button type="button" data-modal-close="prof-cancel-modal" class="flex-1 py-3 rounded-2xl border border-dominant-border text-slate-600 font-bold text-xs cursor-pointer">Quay lại</button>
                    <button type="submit" class="flex-1 py-3 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer">Xác nhận hủy lịch</button>
                </div>
            </form>
        </div>
    </div>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    let _profAcctSchedule = null;
    let _profAcctBaseSchedule = null;
    let _profBookingMode = 'new';
    const _profSyncTick = <?= $moc_dong_bo ?>;

    function kcChuyenTabTaiKhoan(maTab) {
        document.querySelectorAll('.prof-panel').forEach(p => p.classList.add('hidden'));
        document.querySelectorAll('.prof-tab-btn').forEach(b => {
            b.className = 'prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer text-slate-600 hover:bg-secondary-light hover:text-secondary';
        });
        document.getElementById('prof-panel-' + maTab)?.classList.remove('hidden');
        const nut = document.getElementById('tab-btn-' + maTab);
        if (nut) nut.className = 'prof-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition cursor-pointer bg-secondary text-white shadow-sm';
        const url = new URL(window.location.href);
        url.searchParams.set('tab', maTab);
        if (maTab !== 'lich_hen') {
            url.searchParams.delete('be_id');
            url.searchParams.delete('trang_thai');
        }
        window.history.replaceState({}, '', url);
    }

    function kcRefreshProfBookingSummary() {
        const pickedCbs = Array.from(document.querySelectorAll('.prof-book-doc:checked'));
        const lbl = document.getElementById('prof-doctor-btn-label');
        const badge = document.getElementById('prof-doctor-mode-badge');
        const typeInp = document.getElementById('prof-book-type');
        if (typeInp) typeInp.value = pickedCbs.length > 0 ? 'Đích danh BS' : 'Khám thường';
        if (lbl) lbl.textContent = pickedCbs.length > 0 ? pickedCbs.map(cb => cb.dataset.docName || 'Bác sĩ').join(', ') : 'Chọn bác sĩ';
        if (badge) {
            if (pickedCbs.length > 0) {
                badge.textContent = `${pickedCbs.length} BS`;
                badge.className = 'px-2 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold shrink-0';
            } else {
                badge.textContent = '';
                badge.className = 'hidden';
            }
        }
    }
    function kcToggleProfDoctorPanel(forceOpen = null) {
        const panel = document.getElementById('prof-book-doctors-wrap');
        if (!panel) return;
        const shouldShow = (forceOpen !== null) ? Boolean(forceOpen) : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !shouldShow);
    }
    function kcClearProfDoctors() {
        document.querySelectorAll('.prof-book-doc').forEach(cb => { cb.checked = false; });
        kcOnProfDoctorsChanged();
    }
    function kcOnProfDoctorsChanged() {
        kcRefreshProfBookingSummary();
        kcSyncAcctSlots();
    }
    function kcSetProfBookingMode(mode) {
        _profBookingMode = (mode === 'reexam') ? 'reexam' : 'new';
        const btnNew = document.getElementById('prof-mode-btn-new');
        const btnRe = document.getElementById('prof-mode-btn-reexam');
        if (btnNew) btnNew.className = 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5 ' + (_profBookingMode === 'new' ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        if (btnRe) btnRe.className = 'px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5 ' + (_profBookingMode === 'reexam' ? 'bg-accent text-white shadow-sm' : 'text-slate-600 hover:text-secondary');
        document.getElementById('prof-booking-form')?.classList.toggle('hidden', _profBookingMode === 'reexam');
        document.getElementById('prof-reexam-view')?.classList.toggle('hidden', _profBookingMode !== 'reexam');
        if (_profBookingMode === 'new') kcSyncAcctSlots();
    }
    async function kcSyncAcctSlots() {
        const dEl = document.getElementById('prof-book-date');
        const tEl = document.getElementById('prof-book-time');
        const noteEl = document.getElementById('prof-book-shift-note');
        if (!dEl || !tEl || !window.KcBookingFlow) return;
        const docs = Array.from(document.querySelectorAll('.prof-book-doc:checked')).map(cb => cb.value);
        try {
            const sch = await KcBookingFlow.fetchSchedule({ endpoint: 'index.php?page=customer&action=lay_khung_gio', date: dEl.value, doctors: docs });
            _profAcctSchedule = sch;
            _profAcctBaseSchedule = docs.length === 0 ? sch : await KcBookingFlow.fetchSchedule({ endpoint: 'index.php?page=customer&action=lay_khung_gio', date: dEl.value, doctors: [] });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, '', noteEl);
            kcRenderAcctSeq();
            kcApplyAcctDoctorAvailability();
        } catch (err) { console.error(err); }
    }
    function kcApplyAcctDoctorAvailability() {
        const tEl = document.getElementById('prof-book-time');
        const btn = document.getElementById('prof-btn-toggle-doctors');
        const panel = document.getElementById('prof-book-doctors-wrap');
        const timeVal = tEl?.value || '';
        const validTime = !!timeVal && !KcBookingFlow.isLockedOptionValue(timeVal);
        KcBookingFlow.setDoctorPickerEnabled(btn, validTime);
        if (!validTime) {
            panel?.classList.add('hidden');
            KcBookingFlow.applyDoctorAvailability('.prof-book-doc', null, '');
            kcRefreshProfBookingSummary();
            return;
        }
        const unchecked = KcBookingFlow.applyDoctorAvailability('.prof-book-doc', _profAcctBaseSchedule, timeVal);
        kcRefreshProfBookingSummary();
        if (unchecked) kcSyncAcctSlots();
    }
    function kcRenderAcctSeq() {
        const box = document.getElementById('prof-book-seq-note');
        const tEl = document.getElementById('prof-book-time');
        const pickedCbs = Array.from(document.querySelectorAll('.prof-book-doc:checked'));
        if (!box || !_profAcctSchedule || pickedCbs.length < 2 || !tEl?.value) {
            box?.classList.add('hidden');
            return;
        }
        let plan = [];
        for (const sh of (_profAcctSchedule.shifts || [])) {
            const sl = (sh.slots || []).find(s => s.time_start === tEl.value && !s.disabled);
            if (sl && Array.isArray(sl.sequential_plan)) { plan = sl.sequential_plan; break; }
        }
        const tongPhi = pickedCbs.reduce((s, cb) => s + (Number(cb.dataset.docPrice) || 0), 0);
        if (plan.length >= 2) {
            box.innerHTML = `<div class="space-y-1">
                <div><strong>Khám nối tiếp ${plan.length} bác sĩ trong cùng ca:</strong> ${plan.map((p, i) => `${i + 1}. ${escapeHtml(p.doctor_name)} (${escapeHtml(p.slot_label)})`).join(' → ')}</div>
                <div class="text-[11px] text-indigo-800">Lưu ý: Hệ thống tự xếp mỗi bác sĩ 1 khung giờ liên tiếp để bé không bị trùng giờ. <strong>Tổng phí khám dự kiến: ${formatMoney(tongPhi)}</strong> (${plan.length} lượt khám bác sĩ).</div>
            </div>`;
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }
    function kcToggleProfNewChild() {
        const sel = document.getElementById('prof-book-child');
        const wrap = document.getElementById('prof-new-child-wrap');
        const nInp = document.getElementById('prof-new-child-name');
        const dInp = document.getElementById('prof-new-child-dob');
        const isNew = !sel || sel.value === 'moi' || sel.value === 'new';
        if (wrap) wrap.classList.toggle('hidden', !isNew);
        if (nInp) { nInp.required = isNew; nInp.disabled = !isNew; }
        if (dInp) { dInp.required = isNew; dInp.disabled = !isNew; }
    }
    document.addEventListener('DOMContentLoaded', () => {
        kcToggleProfNewChild();
        kcRefreshProfBookingSummary();
        kcSyncAcctSlots();
    });

    async function kcWithLockedSubmit(form, task) {
        const btn = form?.querySelector('button[type="submit"]');
        if (btn && btn.disabled) return;
        const oldText = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = 'Đang xử lý...'; }
        try {
            return await task();
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = oldText; }
        }
    }

    // Cập nhật thông tin cá nhân phụ huynh
    document.getElementById('form-update-account')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        await kcWithLockedSubmit(e.target, async () => {
            try {
                const res = await kcPost('index.php?page=customer&action=cap_nhat_tai_khoan', new FormData(e.target));
                showToast('Đã lưu!', res.thong_bao || 'Thông tin tài khoản phụ huynh đã được cập nhật.', 'success');
                setTimeout(() => location.reload(), 700);
            } catch (err) { showToast('Lỗi', err.message, 'error'); }
        });
    });

    // Đổi mật khẩu
    document.getElementById('form-change-password')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const mkMoi = e.target.querySelector('input[name="mat_khau_moi"]')?.value || '';
        const mkLap = e.target.querySelector('input[name="nhap_lai_mat_khau_moi"]')?.value || '';
        if (mkMoi.length < 6 || mkMoi.length > 64) {
            showToast('Độ dài mật khẩu không hợp lệ', 'Mật khẩu mới phải từ 6 đến 64 ký tự (hiện tại: ' + mkMoi.length + ' ký tự).', 'warning');
            return;
        }
        if (mkMoi !== mkLap) {
            showToast('Mật khẩu chưa khớp', 'Mật khẩu mới và Nhập lại mật khẩu mới phải giống nhau.', 'warning');
            return;
        }
        await kcWithLockedSubmit(e.target, async () => {
            try {
                const res = await kcPost('index.php?page=customer&action=doi_mat_khau', new FormData(e.target));
                showToast('Thành công', res.thong_bao || 'Đã đổi mật khẩu thành công.', 'success');
                e.target.reset();
            } catch (err) { showToast('Lỗi đổi mật khẩu', err.message, 'error'); }
        });
    });

    // Đặt lịch khám
    async function profSubmitBooking(form, xacNhanDoi = false) {
        const fd = new FormData(form);
        if (xacNhanDoi) fd.append('xac_nhan_doi_lich', '1');
        const tEl = document.getElementById('prof-book-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            const lockCode = tEl.selectedOptions[0]?.getAttribute('data-lock-code') || '';
            const isEnded = lockCode === 'CA_DA_KET_THUC';
            const msg = tEl.selectedOptions[0]?.getAttribute('data-locked-reason')
                || (isEnded ? 'Ca khám này đã kết thúc. Vui lòng chọn ca khác.' : 'Không thể đặt lịch khi ca đang diễn ra.');
            showToast(isEnded ? 'Ca khám đã kết thúc' : 'Ca đang diễn ra', msg, 'warning');
            return;
        }
        const btn = form.querySelector('button[type="submit"]');
        if (btn && btn.disabled && !xacNhanDoi) return;
        const oldHtml = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = 'Đang xử lý đặt lịch...'; }
        try {
            const res = await kcPost('index.php?page=customer&action=gui_dat_lich', fd);
            if ((res.trung_lich || res.conflict) && (res.lich_hien_tai || res.existing)) {
                const dateVn = fd.get('ngay_hen_kham');
                const timeLbl = document.getElementById('prof-book-time')?.selectedOptions[0]?.textContent || fd.get('khung_gio_hen');
                KcBookingFlow.showConflictModal(res.lich_hien_tai || res.existing, dateVn, timeLbl, () => profSubmitBooking(form, true));
                return;
            }
            const dsChan = res.danh_sach_lich_hen || (res.lich_hen ? [res.lich_hen] : []);
            const dau = dsChan[0] || {};
            KcBookingFlow.showConfirmationModal({
                ho_ten_be: dau.patient || '',
                ngay_sinh_be: dau.dob_vn || '',
                gioi_tinh_be: dau.gender || '',
                so_dinh_danh_ca_nhan: dau.national_id || '',
                ngay_hen_kham: dau.date || '',
                ten_ca_kham: dau.shift_label || '',
                khung_gio_hien_thi: dau.time_range || '',
                hinh_thuc_kham: dau.appointment_type || '',
                tom_tat_bac_si: dsChan.map(l => `${l.doctor || 'Bác sĩ sẽ sắp xếp'} (${l.time_range || ''})`).join(' → '),
                ghi_chu: dau.customer_note || '',
                nhan_trang_thai: dau.workflow_status_label || 'Đã đặt lịch',
            }, () => {
                window.location.href = 'index.php?page=customer&action=tai_khoan&tab=lich_hen';
            });
        } catch (err) {
            showToast('Không thể đặt lịch', err.message, 'error');
        } finally {
            if (btn && !<?= !empty($phu_huynh['dang_bi_khoa']) ? 'true' : 'false' ?>) { btn.disabled = false; btn.innerHTML = oldHtml; }
        }
    }
    document.getElementById('prof-booking-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        profSubmitBooking(e.target, false);
    });

    // Đổi lịch hẹn
    async function profLoadReschedSlots(preferred = '') {
        const id = document.getElementById('pr-id').value;
        const date = document.getElementById('pr-date').value;
        const docId = document.getElementById('pr-doc-id').value;
        const tEl = document.getElementById('pr-time');
        const nEl = document.getElementById('pr-shift-note');
        try {
            const sch = await KcBookingFlow.fetchSchedule({
                endpoint: 'index.php?page=customer&action=lay_khung_gio',
                date,
                doctors: docId && docId !== '0' ? [docId] : [],
                excludeId: parseInt(id || '0', 10),
            });
            KcBookingFlow.syncSelectWithSchedule(tEl, sch, preferred, nEl);
        } catch (e) {}
    }
    function profOpenResched(lich) {
        document.getElementById('pr-id').value = lich.ma_phieu_hen;
        document.getElementById('pr-date').value = lich.ngay_hen_chuan;
        document.getElementById('pr-doc-id').value = lich.ma_bac_si || '';
        document.getElementById('pr-notes').value = lich.ghi_chu_khach_hang || '';
        document.getElementById('pr-summary').innerHTML = `
            <div><strong>Bệnh nhi:</strong> ${escapeHtml(lich.ho_ten_be)} · <span class="text-secondary font-semibold">${escapeHtml(lich.hinh_thuc_kham)}</span></div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(lich.ten_bac_si)}</div>
            <div><strong>Lịch hiện tại:</strong> ${escapeHtml(lich.khung_gio_hien_thi)} ngày ${escapeHtml(lich.ngay_hen_kham)}</div>`;
        openModal('prof-resched-modal');
        profLoadReschedSlots(lich.khung_gio_hen);
    }
    document.getElementById('prof-resched-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const tEl = document.getElementById('pr-time');
        if (window.KcBookingFlow && KcBookingFlow.isLockedOptionValue(tEl?.value)) {
            showToast('Không thể đổi lịch', 'Khung giờ bạn chọn thuộc ca đã bắt đầu hoặc đã kết thúc.', 'warning');
            return;
        }
        await kcWithLockedSubmit(e.target, async () => {
            try {
                await kcPost('index.php?page=customer&action=doi_lich_hen', new FormData(e.target));
                showToast('Thành công', 'Đã đổi ngày/giờ lịch khám.', 'success');
                setTimeout(() => location.reload(), 650);
            } catch (err) { showToast('Không thể đổi lịch', err.message, 'error'); }
        });
    });

    // Bổ sung ghi chú gửi bác sĩ & lễ tân
    function profOpenNoteModal(lich) {
        document.getElementById('pn-id').value = lich.ma_phieu_hen;
        const ghiChuCu = (lich.ghi_chu_khach_hang || '').trim();
        const wrapCu = document.getElementById('pn-existing-wrap');
        const textCu = document.getElementById('pn-existing-text');
        if (wrapCu && textCu) {
            if (ghiChuCu !== '') {
                textCu.textContent = ghiChuCu;
                wrapCu.classList.remove('hidden');
            } else {
                textCu.textContent = '';
                wrapCu.classList.add('hidden');
            }
        }
        document.getElementById('pn-notes').value = '';
        document.getElementById('pn-summary').innerHTML = `
            <div><strong>Bé:</strong> ${escapeHtml(lich.ho_ten_be)}</div>
            <div><strong>Thời gian:</strong> ${escapeHtml(lich.khung_gio_hien_thi)} ngày ${escapeHtml(lich.ngay_hen_kham)}</div>`;
        openModal('prof-note-modal');
    }
    document.getElementById('prof-note-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        await kcWithLockedSubmit(e.target, async () => {
            try {
                const res = await kcPost('index.php?page=customer&action=bo_sung_ghi_chu', new FormData(e.target));
                showToast('Đã lưu ghi chú', res.thong_bao || 'Đã gửi ghi chú bổ sung tới bác sĩ và lễ tân.', 'success');
                setTimeout(() => location.reload(), 600);
            } catch (err) { showToast('Lỗi', err.message, 'error'); }
        });
    });

    // Hủy lịch hẹn
    function profOpenCancelModal(lich) {
        document.getElementById('pc-id').value = lich.ma_phieu_hen;
        document.getElementById('pc-reason').value = '';
        document.getElementById('pc-summary').innerHTML = `
            <div><strong>Bé:</strong> ${escapeHtml(lich.ho_ten_be)} · <span class="font-semibold">${escapeHtml(lich.hinh_thuc_kham)}</span></div>
            <div><strong>Thời gian:</strong> ${escapeHtml(lich.khung_gio_hien_thi)} ngày ${escapeHtml(lich.ngay_hen_kham)}</div>
            <div><strong>Bác sĩ:</strong> ${escapeHtml(lich.ten_bac_si)}</div>`;
        openModal('prof-cancel-modal');
    }
    document.getElementById('prof-cancel-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        await kcWithLockedSubmit(e.target, async () => {
            try {
                await kcPost('index.php?page=customer&action=huy_lich_hen', new FormData(e.target));
                showToast('Đã hủy lịch', 'Lịch hẹn đã chuyển sang Đã hủy.', 'success');
                setTimeout(() => location.reload(), 600);
            } catch (err) { showToast('Lỗi', err.message, 'error'); }
        });
    });

    function kcMoChiTietKhamVaHoaDon(luot) {
        if (!luot) return;
        const hd = luot.hoa_don || null;
        const qr = luot.ma_vietqr || null;
        const sh = luot.chi_so_sinh_hieu || {};
        const dsXn = Array.isArray(luot.ket_qua_xet_nghiem) ? luot.ket_qua_xet_nghiem : [];
        const dsThuoc = Array.isArray(luot.don_thuoc) ? luot.don_thuoc : [];

        document.getElementById('prof-rec-det-code').textContent = (luot.ma_dot_kham || '') + (hd && hd.ma_hoa_don ? (' · ' + hd.ma_hoa_don) : '');
        document.getElementById('prof-rec-det-meta').textContent = `${luot.ho_ten_be || ''} · Ngày khám: ${luot.ngay_kham || ''}${hd && hd.thoi_diem_thanh_toan ? (' · Thanh toán: ' + hd.thoi_diem_thanh_toan) : ''}`;

        const canNang = sh.can_nang_kg !== null && sh.can_nang_kg !== undefined ? `${Number(sh.can_nang_kg).toLocaleString('vi-VN')} kg` : '—';
        const chieuCao = sh.chieu_cao_cm !== null && sh.chieu_cao_cm !== undefined ? `${Number(sh.chieu_cao_cm).toLocaleString('vi-VN')} cm` : '—';
        const nhietDo = sh.nhiet_do_c !== null && sh.nhiet_do_c !== undefined ? `${Number(sh.nhiet_do_c).toLocaleString('vi-VN')} °C` : '—';
        const nhipTho = sh.nhip_tho !== null && sh.nhip_tho !== undefined ? `${sh.nhip_tho} lần/phút` : '—';
        const spo2 = sh.chi_so_oxy_spo2 ? escapeHtml(sh.chi_so_oxy_spo2) : '—';

        const tienKham = hd ? Number(hd.tien_kham_bac_si || 0) : 0;
        const tienDv = hd ? Number(hd.tien_dich_vu || 0) : 0;
        const tienThuoc = hd ? Number(hd.tien_thuoc || 0) : 0;
        const tongTien = hd ? Number(hd.tong_tien_phai_tra || 0) : (tienKham + tienDv + tienThuoc);

        const dongXn = dsXn.length ? dsXn.map((t, i) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${i + 1}</td>
                <td class="py-2 px-3 font-medium text-slate-800">${escapeHtml(t.ten_dich_vu || '')}</td>
                <td class="py-2 px-3">${escapeHtml(t.ket_qua || '')}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(t.thanh_tien || 0)}</td>
            </tr>`).join('') : '<tr><td colspan="4" class="py-3 px-3 text-center text-slate-400">Không có xét nghiệm / siêu âm trong lượt khám này.</td></tr>';

        const dongThuoc = dsThuoc.length ? dsThuoc.map((m, i) => `
            <tr class="border-b border-dominant-border">
                <td class="py-2 px-3">${i + 1}</td>
                <td class="py-2 px-3 font-semibold text-slate-900">${escapeHtml(m.ten_thuoc || '')}${m.duoc_chon_mua === false ? ' <span class="text-[10px] text-amber-700">(Không mua tại quầy)</span>' : ''}</td>
                <td class="py-2 px-3 text-slate-600">${escapeHtml(m.lieu_dung || '')}${m.cach_uong ? (' · ' + escapeHtml(m.cach_uong)) : ''}</td>
                <td class="py-2 px-3 text-center whitespace-nowrap">${escapeHtml(m.so_luong_text || '')}</td>
                <td class="py-2 px-3 text-right font-bold tabular-nums">${formatMoney(m.thanh_tien || 0)}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="py-3 px-3 text-center text-slate-400">Không kê đơn thuốc trong lượt khám này.</td></tr>';

        const khoiVietQr = (hd && hd.trang_thai === 'cho_thanh_toan' && qr) ? `
            <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200 grid sm:grid-cols-12 gap-4 items-center">
                <div class="sm:col-span-5 text-center">
                    <img src="${escapeHtml(qr.duong_dan_anh_qr)}" alt="Mã VietQR thanh toán" class="w-48 h-48 mx-auto rounded-2xl border border-amber-200 bg-white p-2 object-contain shadow-sm">
                </div>
                <div class="sm:col-span-7 space-y-2 text-xs text-amber-950">
                    <div class="font-bold text-sm text-amber-900">Mã Chuyển Khoản Ngân Hàng VietQR</div>
                    <div class="space-y-1 bg-white p-3.5 rounded-xl border border-amber-200">
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Ngân hàng:</span><strong>${escapeHtml(qr.ten_ngan_hang)}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Số tài khoản:</span><strong class="text-secondary">${escapeHtml(qr.so_tai_khoan)}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Chủ tài khoản:</span><strong>${escapeHtml(qr.chu_tai_khoan)}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Số tiền:</span><strong class="text-accent">${formatMoney(qr.so_tien)}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Nội dung CK:</span><strong>${escapeHtml(qr.noi_dung_chuyen_khoan)}</strong></div>
                    </div>
                    <p class="text-[11px] text-amber-800 leading-relaxed">${escapeHtml(qr.luu_y)}</p>
                </div>
            </div>` : '';

        const khoiHoaDon = hd ? `
            <div class="border border-dominant-border rounded-2xl overflow-hidden text-xs">
                <div class="px-4 py-2.5 bg-slate-800 text-white font-bold flex justify-between items-center">
                    <span>Chi tiết hóa đơn (${escapeHtml(hd.ma_hoa_don)})</span>
                    <span>${escapeHtml(hd.nhan_trang_thai)}</span>
                </div>
                <div class="p-4 space-y-2 bg-white">
                    <div class="flex justify-between"><span class="text-slate-600">1. Tiền khám bác sĩ</span><strong class="tabular-nums">${formatMoney(tienKham)}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-600">2. Tiền dịch vụ kỹ thuật / CLS</span><strong class="tabular-nums">${formatMoney(tienDv)}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-600">3. Tiền thuốc</span><strong class="tabular-nums">${formatMoney(tienThuoc)}</strong></div>
                    <div class="pt-2 border-t border-dominant-border flex justify-between text-sm">
                        <span class="font-bold text-slate-900">Tổng tiền phải thanh toán</span>
                        <strong class="font-display text-lg text-secondary tabular-nums">${formatMoney(tongTien)}</strong>
                    </div>
                    ${Number(hd.tien_hoan_tra) > 0 ? `<div class="p-2.5 rounded-xl bg-purple-50 border border-purple-200 text-purple-900">Tiền hoàn trả: <strong>${formatMoney(hd.tien_hoan_tra)}</strong></div>` : ''}
                </div>
            </div>` : '';

        document.getElementById('prof-rec-det-body').innerHTML = `
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 p-4 rounded-2xl bg-dominant-bg border border-dominant-border text-xs">
                <div><span class="text-slate-500 block">Bệnh nhi</span><strong class="text-slate-900">${escapeHtml(luot.ho_ten_be || '')}</strong></div>
                <div><span class="text-slate-500 block">Bác sĩ khám</span><strong class="text-slate-900">${escapeHtml(luot.ten_bac_si || '—')}</strong></div>
                <div><span class="text-slate-500 block">Ngày khám</span><strong class="text-slate-900">${escapeHtml(luot.ngay_kham || '—')}</strong></div>
                <div><span class="text-slate-500 block">Buồng khám</span><strong class="text-secondary">${escapeHtml(luot.buong_kham || '—')}</strong></div>
            </div>

            <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200">
                <div class="font-bold text-secondary text-xs mb-2">1 · Chỉ số sức khỏe lúc khám</div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-center text-xs">
                    <div class="bg-white rounded-xl p-2.5 border border-dominant-border"><div class="text-[11px] text-slate-500">Cân nặng</div><div class="font-bold text-slate-800 mt-0.5">${canNang}</div></div>
                    <div class="bg-white rounded-xl p-2.5 border border-dominant-border"><div class="text-[11px] text-slate-500">Chiều cao</div><div class="font-bold text-slate-800 mt-0.5">${chieuCao}</div></div>
                    <div class="bg-white rounded-xl p-2.5 border border-dominant-border"><div class="text-[11px] text-slate-500">Nhiệt độ</div><div class="font-bold text-slate-800 mt-0.5">${nhietDo}</div></div>
                    <div class="bg-white rounded-xl p-2.5 border border-dominant-border"><div class="text-[11px] text-slate-500">Nhịp thở</div><div class="font-bold text-slate-800 mt-0.5">${nhipTho}</div></div>
                    <div class="bg-white rounded-xl p-2.5 border border-dominant-border"><div class="text-[11px] text-slate-500">SpO2</div><div class="font-bold text-slate-800 mt-0.5">${spo2}</div></div>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-dominant-bg border border-dominant-border space-y-1.5 text-xs">
                <div><strong class="text-secondary">2 · Triệu chứng lúc đến khám:</strong> ${escapeHtml(luot.trieu_chung || '—')}</div>
                <div><strong class="text-secondary">3 · Kết luận chẩn đoán:</strong> <span class="font-bold text-slate-900">${escapeHtml(luot.ket_luan_chan_doan || 'Chưa có kết luận')}</span></div>
                <div><strong class="text-secondary">Lời dặn bác sĩ:</strong> ${escapeHtml(luot.loi_dan_bac_si || 'Không có lời dặn thêm.')}</div>
                <div><strong class="text-secondary">Lịch hẹn tái khám:</strong> ${escapeHtml(luot.ngay_tai_kham || 'Không hẹn tái khám')}</div>
            </div>

            <div class="border border-dominant-border rounded-2xl overflow-hidden text-xs">
                <div class="px-4 py-2.5 bg-secondary text-white font-bold">4 · Dịch vụ xét nghiệm / siêu âm đã làm</div>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên dịch vụ</th><th class="py-2 px-3 text-left">Kết quả</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead><tbody>${dongXn}</tbody></table></div>
            </div>

            <div class="border border-dominant-border rounded-2xl overflow-hidden text-xs">
                <div class="px-4 py-2.5 bg-accent text-white font-bold">5 · Đơn thuốc đã kê</div>
                <div class="overflow-x-auto"><table class="w-full"><thead class="bg-dominant-bg text-slate-500"><tr><th class="py-2 px-3 text-left w-8">#</th><th class="py-2 px-3 text-left">Tên thuốc</th><th class="py-2 px-3 text-left">Liều dùng &amp; Cách uống</th><th class="py-2 px-3 text-center">SL</th><th class="py-2 px-3 text-right">Thành tiền</th></tr></thead><tbody>${dongThuoc}</tbody></table></div>
            </div>

            ${khoiHoaDon}
            ${khoiVietQr}`;
        openModal('prof-medrecord-detail-modal');
    }

    if (window.KcSyncWatcher) {
        KcSyncWatcher.start({
            endpoint: 'index.php?page=customer&action=dong_bo_trang_thai',
            initialTick: _profSyncTick,
            intervalMs: 6000,
            label: 'Trạng thái lịch khám vừa được phòng khám cập nhật',
        });
    }
    </script>
</body>
</html>
