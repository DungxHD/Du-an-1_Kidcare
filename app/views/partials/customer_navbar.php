<?php
$settings = $settings ?? ClinicService::getSettings();
$isCustLogged = isLoggedIn() && getCurrentRole() === 'customer';
$parent = $parent ?? ($isCustLogged ? ProfileModel::customer() : null);
$unreadCount = $isCustLogged ? count(NotificationModel::unread(getActiveCustomerPhone())) : 0;
$currentPage = $_GET['page'] ?? 'home';
$currentAction = $_GET['action'] ?? 'index';
$isCustomerArea = ($currentPage === 'customer');

$publicNav = [
    ['index.php', 'index', 'Trang chủ', 'home'],
    ['index.php?page=home&action=about', 'about', 'Giới thiệu', 'info'],
    ['index.php?page=home&action=services', 'services', 'Dịch vụ', 'stethoscope'],
    ['index.php?page=home&action=doctors', 'doctors', 'Bác sĩ', 'users'],
    ['index.php?page=home&action=contact', 'contact', 'Liên hệ', 'phone'],
];

$profileNav = [
    ['index.php?page=customer&action=account&tab=booking', 'booking', 'Đặt lịch khám', 'calendar-plus'],
    ['index.php?page=customer&action=account&tab=appointments', 'appointments', 'Lịch hẹn của tôi', 'calendar-check'],
    ['index.php?page=customer&action=account&tab=children', 'children', 'Hồ sơ Bé', 'baby'],
    ['index.php?page=customer&action=account&tab=invoices', 'invoices', 'Hóa đơn', 'receipt'],
    ['index.php?page=customer&action=account&tab=feedback', 'feedback', 'Đánh giá', 'star'],
    ['index.php?page=customer&action=account&tab=info', 'info', 'Hồ sơ cá nhân', 'id-card'],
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
                3 ca: <?= htmlspecialchars($settings['morning_hours'] ?? '08:00 - 11:00') ?> · <?= htmlspecialchars($settings['afternoon_hours'] ?? '14:00 - 17:00') ?> · <?= htmlspecialchars($settings['evening_hours'] ?? '18:00 - 20:00') ?>
            </span>
            <span class="hidden lg:flex items-center gap-1.5 opacity-85">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                <?= htmlspecialchars($settings['address'] ?? 'Phan Đình Phùng, Thái Nguyên') ?>
            </span>
        </div>
    </div>
</div>

<!-- Sticky Navigation -->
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

        <!-- Unified Navigation (Khớp 100% giữa Khách vãng lai và Khách hàng đã đăng nhập) -->
        <nav class="hidden lg:flex items-center gap-1 xl:gap-1.5 text-[13px] font-semibold whitespace-nowrap">
            <?php foreach ($publicNav as [$href, $key, $lbl, $ico]):
                $isActive = ($currentPage === 'home' && $currentAction === $key);
            ?>
                <a href="<?= $href ?>" class="px-3 py-2 rounded-xl flex items-center gap-1.5 whitespace-nowrap shrink-0 transition duration-200 <?= $isActive ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                    <i data-lucide="<?= $ico ?>" class="w-4 h-4 shrink-0"></i>
                    <span><?= $lbl ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="flex items-center gap-2 shrink-0">
            <?php if ($isCustLogged): ?>
                <?php if ($isCustomerArea): ?>
                    <a href="index.php?page=customer&action=home_notifications" class="relative p-2 rounded-xl border border-dominant-border hover:bg-secondary-light text-slate-600 hover:text-secondary transition" title="Thông báo">
                        <i data-lucide="bell" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-accent text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="index.php#booking" class="px-3 py-2 rounded-xl bg-accent hover:bg-accent-hover text-white text-xs sm:text-sm font-bold shadow-md shadow-orange-500/20 transition flex items-center gap-1.5 whitespace-nowrap">
                        <i data-lucide="calendar-plus" class="w-4 h-4 shrink-0"></i>
                        <span class="hidden sm:inline">Đặt lịch ngay</span>
                    </a>
                <?php endif; ?>

                <!-- Account Dropdown -->
                <div class="relative" id="kc-account-dropdown-wrap">
                    <button type="button" id="kc-account-btn" onclick="kcToggleAccountMenu(event)" class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 rounded-2xl border border-dominant-border hover:border-secondary bg-dominant-bg transition cursor-pointer" title="<?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?>">
                        <span class="w-7 h-7 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($parent['avatar'] ?? 'PH') ?></span>
                        <span class="hidden sm:inline text-xs font-semibold text-slate-800 max-w-[115px] xl:max-w-[140px] truncate"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                    </button>

                    <div id="kc-account-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl border border-dominant-border shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-dominant-border">
                            <div class="text-xs font-bold text-slate-900 truncate"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></div>
                            <div class="text-[11px] text-slate-500"><?= htmlspecialchars($parent['phone'] ?? '') ?></div>
                        </div>
                        <div class="py-1.5">
                            <?php $isProfileHost = ($currentPage === 'customer' && in_array($currentAction, ['account', 'dashboard', 'index'], true)); ?>
                            <a href="index.php?page=customer&action=account" class="px-4 py-2.5 text-xs font-bold flex items-center gap-2.5 transition <?= $isProfileHost ? 'bg-secondary-light text-secondary' : 'text-slate-700 hover:bg-dominant-bg hover:text-secondary' ?>">
                                <i data-lucide="user-circle" class="w-4 h-4 shrink-0"></i>
                                <span>Hồ sơ</span>
                            </a>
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
                <?php if ($isCustomerArea): ?>
                    <a href="index.php?page=customer&action=home_notifications" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-secondary-light hover:text-secondary transition">
                        <span class="flex items-center gap-2"><i data-lucide="bell" class="w-4 h-4"></i><span>Thông báo</span></span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="px-2 py-0.5 bg-accent text-white text-xs font-bold rounded-full"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="index.php#booking" onclick="document.getElementById('kc-mobile-nav').classList.add('hidden')" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-bold text-accent hover:bg-orange-50 transition">
                        <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                        <span>Đặt lịch ngay</span>
                    </a>
                <?php endif; ?>
                <a href="index.php?page=customer&action=account" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-secondary hover:bg-secondary-light transition">
                    <i data-lucide="user-circle" class="w-4 h-4"></i>
                    <span>Hồ sơ</span>
                </a>
                <a href="index.php?page=auth&action=logout" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition">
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
