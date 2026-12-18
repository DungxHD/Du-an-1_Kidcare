<?php
$cau_hinh_nav = $cau_hinh_phong_kham ?? $settings ?? ClinicService::getSettings();
$da_dang_nhap_khach = isLoggedIn() && getCurrentRole() === 'customer';
$thong_tin_ph = $phu_huynh ?? ($da_dang_nhap_khach ? KhachHangModel::lay_thong_tin_phu_huynh() : null);
$so_thong_bao_chua_doc = $da_dang_nhap_khach ? count(NotificationModel::unread(getActiveCustomerPhone(), getActiveCustomerId())) : 0;
$trang_hien_tai = $_GET['page'] ?? 'home';
$hanh_dong_hien_tai = $_GET['action'] ?? 'index';
$la_khu_vuc_khach = ($trang_hien_tai === 'customer');

$ten_hien_thi_ph = (string)($thong_tin_ph['ho_va_ten'] ?? $thong_tin_ph['name'] ?? 'Phụ huynh');
$sdt_hien_thi_ph = (string)($thong_tin_ph['so_dien_thoai'] ?? $thong_tin_ph['phone'] ?? '');
$anh_dai_dien_ph = (string)($thong_tin_ph['anh_dai_dien'] ?? $thong_tin_ph['avatar'] ?? 'PH');

$menu_cong_khai = [
    ['index.php', ['index', 'trang_chu'], 'Trang chủ', 'home'],
    ['index.php?page=home&action=gioi_thieu', ['gioi_thieu'], 'Giới thiệu', 'info'],
    ['index.php?page=home&action=dich_vu', ['dich_vu'], 'Dịch vụ', 'stethoscope'],
    ['index.php?page=home&action=bac_si', ['bac_si'], 'Bác sĩ', 'users'],
    ['index.php?page=home&action=lien_he', ['lien_he'], 'Liên hệ', 'phone'],
];
?>
<!-- Thanh thông tin trên cùng -->
<div class="bg-secondary text-white text-xs py-2 hidden sm:block">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between items-center gap-2">
        <div class="flex flex-wrap items-center gap-5">
            <span class="flex items-center gap-1.5 opacity-95">
                <i data-lucide="phone-call" class="w-3.5 h-3.5 text-orange-300"></i>
                Tổng đài Nhi khoa: <strong class="font-semibold"><?= htmlspecialchars($cau_hinh_nav['phone'] ?? '1900 8668') ?></strong>
            </span>
            <span class="hidden md:flex items-center gap-1.5 opacity-85">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                3 ca: <?= htmlspecialchars($cau_hinh_nav['morning_hours'] ?? '08:00 - 11:00') ?> · <?= htmlspecialchars($cau_hinh_nav['afternoon_hours'] ?? '14:00 - 17:00') ?> · <?= htmlspecialchars($cau_hinh_nav['evening_hours'] ?? '18:00 - 20:00') ?>
            </span>
            <span class="hidden lg:flex items-center gap-1.5 opacity-85">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                <?= htmlspecialchars($cau_hinh_nav['address'] ?? 'Phan Đình Phùng, Thái Nguyên') ?>
            </span>
        </div>
    </div>
</div>

<!-- Thanh điều hướng chính -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-dominant-border">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-2 sm:gap-4">
        <a href="index.php" class="flex items-center gap-2.5 group shrink-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 group-hover:scale-105 transition duration-200">
                <img src="public/images/logo-mark.png" alt="KidCare" class="w-full h-full object-contain">
            </div>
            <div>
                <div class="font-display font-extrabold text-lg sm:text-xl text-secondary leading-none tracking-tight">KidCare</div>
                <div class="text-[10px] sm:text-[11px] font-medium text-slate-500 mt-0.5">Chuyên khoa Nhi</div>
            </div>
        </a>

        <nav class="hidden lg:flex items-center gap-1 xl:gap-1.5 text-[13px] font-semibold whitespace-nowrap">
            <?php foreach ($menu_cong_khai as [$duong_dan, $ds_action, $nhan, $bieu_tuong]):
                $dang_chon = ($trang_hien_tai === 'home' && in_array($hanh_dong_hien_tai, $ds_action, true));
            ?>
                <a href="<?= $duong_dan ?>" class="px-3 py-2 rounded-xl flex items-center gap-1.5 whitespace-nowrap shrink-0 transition duration-200 <?= $dang_chon ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                    <i data-lucide="<?= $bieu_tuong ?>" class="w-4 h-4 shrink-0"></i>
                    <span><?= $nhan ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <?php if ($da_dang_nhap_khach): ?>
                <a href="index.php?page=customer&action=thong_bao" class="relative p-2 rounded-xl border border-dominant-border hover:bg-secondary-light text-slate-600 hover:text-secondary transition" title="Thông báo">
                    <i data-lucide="bell" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    <?php if ($so_thong_bao_chua_doc > 0): ?>
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-accent text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $so_thong_bao_chua_doc ?></span>
                    <?php endif; ?>
                </a>

                <?php if (!$la_khu_vuc_khach): ?>
                    <a href="index.php?page=customer&action=dat_lich" class="px-3 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md shadow-orange-500/20 transition flex items-center gap-1.5 whitespace-nowrap">
                        <i data-lucide="calendar-plus" class="w-4 h-4 shrink-0"></i>
                        <span class="hidden sm:inline">Đặt lịch khám</span>
                    </a>
                <?php endif; ?>

                <!-- Menu tài khoản phụ huynh -->
                <div class="relative" id="kc-account-dropdown-wrap">
                    <button type="button" id="kc-account-btn" onclick="kcToggleAccountMenu(event)" class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 rounded-2xl border border-dominant-border hover:border-secondary bg-dominant-bg transition cursor-pointer" title="<?= htmlspecialchars($ten_hien_thi_ph) ?>">
                        <span class="w-7 h-7 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($anh_dai_dien_ph) ?></span>
                        <span class="hidden sm:inline text-xs font-semibold text-slate-800 max-w-[115px] xl:max-w-[140px] truncate"><?= htmlspecialchars($ten_hien_thi_ph) ?></span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                    </button>

                    <div id="kc-account-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl border border-dominant-border shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-dominant-border">
                            <div class="text-xs font-bold text-slate-900 truncate"><?= htmlspecialchars($ten_hien_thi_ph) ?></div>
                            <div class="text-[11px] text-slate-500"><?= htmlspecialchars($sdt_hien_thi_ph) ?></div>
                        </div>
                        <div class="py-1.5">
                            <a href="index.php?page=customer&action=tai_khoan" class="px-4 py-2 text-xs font-bold flex items-center gap-2.5 transition <?= ($la_khu_vuc_khach && in_array($hanh_dong_hien_tai, ['tai_khoan', 'index'], true)) ? 'bg-secondary-light text-secondary' : 'text-slate-700 hover:bg-dominant-bg hover:text-secondary' ?>">
                                <i data-lucide="user-circle" class="w-4 h-4 shrink-0"></i>
                                <span>Cổng Phụ huynh</span>
                            </a>
                            <a href="index.php?page=customer&action=ho_so_benh_nhi" class="px-4 py-2 text-xs font-semibold flex items-center gap-2.5 text-slate-700 hover:bg-dominant-bg hover:text-secondary transition">
                                <i data-lucide="baby" class="w-4 h-4 shrink-0"></i>
                                <span>Hồ sơ Bệnh nhi</span>
                            </a>
                            <a href="index.php?page=customer&action=lich_su_kham_va_hoa_don" class="px-4 py-2 text-xs font-semibold flex items-center gap-2.5 text-slate-700 hover:bg-dominant-bg hover:text-secondary transition">
                                <i data-lucide="receipt" class="w-4 h-4 shrink-0"></i>
                                <span>Lịch sử khám &amp; Hóa đơn</span>
                            </a>
                            <a href="index.php?page=customer&action=tro_ly_ao" class="px-4 py-2 text-xs font-semibold flex items-center gap-2.5 text-slate-700 hover:bg-dominant-bg hover:text-secondary transition">
                                <i data-lucide="bot" class="w-4 h-4 shrink-0"></i>
                                <span>Trợ lý ảo hỏi đáp</span>
                            </a>
                        </div>
                        <div class="border-t border-dominant-border pt-1.5">
                            <a href="index.php?page=auth&action=dang_xuat" class="px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Đăng xuất</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="index.php?page=auth&action=dang_nhap" class="px-3 py-2 rounded-xl border border-dominant-border hover:border-secondary text-secondary text-xs sm:text-sm font-semibold transition flex items-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>Đăng nhập</span>
                </a>
                <a href="index.php#booking" class="px-3 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md shadow-orange-500/20 transition flex items-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Đặt lịch ngay</span>
                </a>
            <?php endif; ?>

            <button type="button" onclick="document.getElementById('kc-mobile-nav').classList.toggle('hidden')" class="lg:hidden p-2 rounded-xl border border-dominant-border text-slate-600 hover:bg-slate-100" aria-label="Menu">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <!-- Menu di động -->
    <div id="kc-mobile-nav" class="hidden lg:hidden border-t border-dominant-border bg-white px-4 py-3 space-y-1">
        <?php foreach ($menu_cong_khai as [$duong_dan, $ds_action, $nhan, $bieu_tuong]): ?>
            <a href="<?= $duong_dan ?>" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                <i data-lucide="<?= $bieu_tuong ?>" class="w-4 h-4"></i>
                <span><?= $nhan ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($da_dang_nhap_khach): ?>
            <div class="border-t border-dominant-border pt-2 mt-2 space-y-1">
                <a href="index.php?page=customer&action=thong_bao" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                    <span class="flex items-center gap-2"><i data-lucide="bell" class="w-4 h-4"></i><span>Thông báo</span></span>
                    <?php if ($so_thong_bao_chua_doc > 0): ?>
                        <span class="px-2 py-0.5 bg-accent text-white text-xs font-bold rounded-full"><?= $so_thong_bao_chua_doc ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=customer&action=tai_khoan" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-secondary hover:bg-secondary-light transition">
                    <i data-lucide="user-circle" class="w-4 h-4"></i>
                    <span>Cổng Phụ huynh</span>
                </a>
                <a href="index.php?page=customer&action=dat_lich" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span>Đặt lịch khám</span>
                </a>
                <a href="index.php?page=customer&action=ho_so_benh_nhi" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                    <i data-lucide="baby" class="w-4 h-4"></i>
                    <span>Hồ sơ Bệnh nhi</span>
                </a>
                <a href="index.php?page=customer&action=lich_su_kham_va_hoa_don" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                    <span>Lịch sử khám &amp; Hóa đơn</span>
                </a>
                <a href="index.php?page=customer&action=tro_ly_ao" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                    <i data-lucide="bot" class="w-4 h-4"></i>
                    <span>Trợ lý ảo hỏi đáp</span>
                </a>
                <a href="index.php?page=auth&action=dang_xuat" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span>Đăng xuất</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</header>
<script>
function kcToggleAccountMenu(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('kc-account-menu');
    if (menu) menu.classList.toggle('hidden');
}
document.addEventListener('click', function (e) {
    const wrap = document.getElementById('kc-account-dropdown-wrap');
    const menu = document.getElementById('kc-account-menu');
    if (wrap && menu && !wrap.contains(e.target)) {
        menu.classList.add('hidden');
    }
});
</script>
