<?php
$settings = $settings ?? ClinicService::getSettings();
$isCustLogged = isLoggedIn() && getCurrentRole() === 'customer';
$parent = $parent ?? ($isCustLogged ? ProfileModel::customer() : null);
$unreadCount = $isCustLogged ? count(NotificationModel::unread(getActiveCustomerPhone())) : 0;
$currentPage = $_GET['page'] ?? 'home';
$currentAction = $_GET['action'] ?? 'index';

$publicNav = [
    ['index.php', 'index', 'Trang chủ', 'home'],
    ['index.php?page=home&action=about', 'about', 'Giới thiệu', 'info'],
    ['index.php?page=home&action=services', 'services', 'Dịch vụ', 'stethoscope'],
    ['index.php?page=home&action=doctors', 'doctors', 'Bác sĩ', 'users'],
    ['index.php?page=home&action=contact', 'contact', 'Liên hệ', 'phone'],
];

$profileNav = [
    ['index.php?page=customer&action=account&tab=overview', 'overview', 'Hồ sơ của tôi', 'user-circle'],
    ['index.php?page=customer&action=account&tab=booking', 'booking', 'Đặt lịch', 'calendar-plus'],
    ['index.php?page=customer&action=account&tab=appointments', 'appointments', 'Lịch hẹn', 'calendar-check'],
    ['index.php?page=customer&action=account&tab=children', 'children', 'Hồ sơ Bé', 'baby'],
    ['index.php?page=customer&action=account&tab=records', 'records', 'Sổ Y bạ', 'file-text'],
    ['index.php?page=customer&action=account&tab=invoices', 'invoices', 'Viện phí', 'credit-card'],
    ['index.php?page=customer&action=account&tab=kidbot', 'kidbot', 'KidBot', 'bot'],
    ['index.php?page=customer&action=account&tab=feedback', 'feedback', 'Đánh giá', 'star'],
];
?>
<!-- Top Utility Bar -->
<div class="bg-secondary text-white text-xs py-2 hidden sm:block">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between items-center gap-2">
        <div class="flex flex-wrap items-center gap-5">
            <span class="flex items-center gap-1.5 opacity-95">
                <i data-lucide="phone-call" class="w-3.5 h-3.5 text-orange-300"></i>
                Hotline Nhi khoa 24/7: <strong class="font-semibold"><?= htmlspecialchars($settings['phone'] ?? '1900 8668') ?></strong>
            </span>
            <span class="hidden md:flex items-center gap-1.5 opacity-85">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                Giờ khám: <?= htmlspecialchars($settings['morning_hours'] ?? '07:30 - 11:30') ?> &amp; <?= htmlspecialchars($settings['afternoon_hours'] ?? '13:30 - 17:30') ?>
            </span>
            <span class="hidden lg:flex items-center gap-1.5 opacity-85">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                <?= htmlspecialchars($settings['address'] ?? '86 Hoa Lan, Q. Phú Nhuận, TP.HCM') ?>
            </span>
        </div>
        <div class="flex items-center gap-3">
            <span class="px-2.5 py-0.5 rounded-full bg-white/15 font-medium text-[11px]">Không dùng mã QR Check-in — Tra cứu SĐT</span>
            <span class="px-2.5 py-0.5 rounded-full bg-accent text-white font-semibold text-[11px]">Thanh toán VietQR 0đ phí</span>
        </div>
    </div>
</div>

<!-- Sticky Navigation -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-dominant-border">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-2 sm:gap-4">
        <a href="index.php" class="flex items-center gap-2.5 group shrink-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-secondary rounded-2xl flex items-center justify-center text-white shadow-md shadow-secondary/20 group-hover:scale-105 transition duration-200">
                <i data-lucide="heart-pulse" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="font-display font-extrabold text-lg sm:text-xl text-secondary leading-none tracking-tight">KidCare</div>
                <div class="text-[10px] sm:text-[11px] font-medium text-slate-500 mt-0.5">Nhi khoa Thông minh</div>
            </div>
        </a>

        <!-- Unified Navigation (Khớp 100% giữa Khách vãng lai và Khách hàng đã đăng nhập) -->
        <nav class="hidden lg:flex items-center gap-1 xl:gap-2 text-[13px] font-semibold whitespace-nowrap">
            <?php foreach ($publicNav as [$href, $key, $lbl, $ico]):
                $isActive = ($currentPage === 'home' && $currentAction === $key);
            ?>
                <a href="<?= $href ?>" class="px-3.5 py-2 rounded-xl flex items-center gap-1.5 whitespace-nowrap shrink-0 transition duration-200 <?= $isActive ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                    <i data-lucide="<?= $ico ?>" class="w-4 h-4 shrink-0"></i>
                    <span><?= $lbl ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <?php if ($isCustLogged): ?>
                <a href="index.php?page=customer&action=home_notifications" class="relative p-2 rounded-xl border border-dominant-border hover:bg-secondary-light text-slate-600 hover:text-secondary transition" title="Thông báo">
                    <i data-lucide="bell" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-accent text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- Account Dropdown (Ảnh 4 -> bấm vào hiện Hồ sơ & các chức năng Ảnh 3) -->
                <div class="relative" id="kc-account-dropdown-wrap">
                    <button type="button" id="kc-account-btn" onclick="kcToggleAccountMenu(event)" class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 rounded-2xl border border-dominant-border hover:border-secondary bg-dominant-bg transition cursor-pointer" title="<?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?>">
                        <span class="w-7 h-7 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($parent['avatar'] ?? 'PH') ?></span>
                        <span class="hidden sm:inline text-xs font-semibold text-slate-800 max-w-[140px] truncate"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-500"></i>
                    </button>

                    <div id="kc-account-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl border border-dominant-border shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-dominant-border">
                            <div class="text-xs font-bold text-slate-900 truncate"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></div>
                            <div class="text-[11px] text-slate-500"><?= htmlspecialchars($parent['phone'] ?? '') ?></div>
                        </div>
                        <div class="py-1.5">
                            <?php
                            $isProfileHost = ($currentPage === 'customer' && in_array($currentAction, ['account', 'dashboard', 'index'], true));
                            foreach ($profileNav as $idx => [$href, $key, $lbl, $ico]):
                                $isProfActive = $isProfileHost && (($_GET['tab'] ?? 'overview') === $key);
                                $onClickAttr = $isProfileHost ? "onclick=\"switchProfileTab('{$key}'); kcToggleAccountMenu(); return false;\"" : '';
                            ?>
                                <a href="<?= $href ?>" <?= $onClickAttr ?> class="px-4 py-2 text-xs font-semibold flex items-center gap-2.5 transition <?= $isProfActive ? 'bg-secondary-light text-secondary' : 'text-slate-700 hover:bg-dominant-bg hover:text-secondary' ?> <?= $idx === 0 ? 'border-b border-dominant-border mb-1 pb-2.5 text-secondary' : '' ?>">
                                    <i data-lucide="<?= $ico ?>" class="w-4 h-4 shrink-0"></i>
                                    <span><?= $lbl ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="border-t border-dominant-border pt-1.5">
                            <a href="index.php?page=auth&action=logout" class="px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 flex items-center gap-2.5 transition">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                <span>Đăng xuất</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="index.php?page=auth&action=login" class="px-3 py-2 rounded-xl border border-dominant-border hover:border-secondary text-secondary text-xs sm:text-sm font-semibold transition flex items-center gap-1.5 whitespace-nowrap">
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

    <!-- Mobile Navigation Drawer -->
    <div id="kc-mobile-nav" class="hidden lg:hidden border-t border-dominant-border bg-white px-4 py-3 space-y-1">
        <?php foreach ($publicNav as [$href, $key, $lbl, $ico]): ?>
            <a href="<?= $href ?>" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                <i data-lucide="<?= $ico ?>" class="w-4 h-4"></i>
                <span><?= $lbl ?></span>
            </a>
        <?php endforeach; ?>
        <?php if ($isCustLogged): ?>
            <div class="border-t border-dominant-border pt-2 mt-2 space-y-1">
                <div class="px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Hồ sơ &amp; Tiện ích</div>
                <?php foreach ($profileNav as [$href, $key, $lbl, $ico]): ?>
                    <a href="<?= $href ?>" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                        <i data-lucide="<?= $ico ?>" class="w-4 h-4"></i>
                        <span><?= $lbl ?></span>
                    </a>
                <?php endforeach; ?>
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
