<?php
$settings = $settings ?? ClinicService::getSettings();
$isCustLogged = isLoggedIn() && getCurrentRole() === 'customer';
$parent = $parent ?? ($isCustLogged ? ProfileModel::customer() : null);
$unreadCount = $isCustLogged ? count(NotificationModel::unread(getActiveCustomerPhone())) : 0;
$currentPage = $_GET['page'] ?? 'home';
$currentAction = $_GET['action'] ?? 'index';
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
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-2 sm:gap-3">
        <a href="index.php" class="flex items-center gap-2.5 group shrink-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 bg-secondary rounded-2xl flex items-center justify-center text-white shadow-md shadow-secondary/20 group-hover:scale-105 transition">
                <i data-lucide="heart-pulse" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="font-display font-extrabold text-lg sm:text-xl text-secondary leading-none tracking-tight">KiddieCare</div>
                <div class="text-[10px] sm:text-[11px] font-medium text-slate-500 mt-0.5">Nhi khoa Thông minh</div>
            </div>
        </a>

        <?php if ($isCustLogged): ?>
            <nav class="hidden lg:flex items-center gap-0.5 xl:gap-1 text-[11px] xl:text-xs font-semibold whitespace-nowrap">
                <?php
                $navItems = [
                    ['index.php', 'home', 'Trang chủ', 'home'],
                    ['index.php?page=customer&action=booking', 'booking', 'Đặt lịch', 'calendar-plus'],
                    ['index.php?page=customer&action=home_appointments', 'home_appointments', 'Lịch hẹn', 'calendar-check'],
                    ['index.php?page=customer&action=children', 'children', 'Hồ sơ Bé', 'baby'],
                    ['index.php?page=customer&action=medical_records', 'medical_records', 'Sổ Y bạ', 'file-text'],
                    ['index.php?page=customer&action=payments', 'payments', 'Viện phí', 'credit-card'],
                    ['index.php?page=customer&action=ai_assistant', 'ai_assistant', 'KiddieBot', 'bot'],
                    ['index.php?page=customer&action=feedback', 'feedback', 'Đánh giá', 'star'],
                ];
                foreach ($navItems as [$href, $key, $lbl, $ico]):
                    $isActive = ($currentPage === 'home' && $key === 'home') || ($currentPage === 'customer' && $currentAction === $key);
                ?>
                    <a href="<?= $href ?>" class="px-1.5 xl:px-2.5 py-2 rounded-xl flex items-center gap-1.5 whitespace-nowrap shrink-0 transition <?= $isActive ? 'bg-secondary text-white shadow-sm' : 'text-slate-600 hover:bg-secondary-light hover:text-secondary' ?>">
                        <i data-lucide="<?= $ico ?>" class="hidden xl:block w-3.5 h-3.5 shrink-0"></i>
                        <span><?= $lbl ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php else: ?>
            <nav class="hidden lg:flex items-center gap-3 xl:gap-5 text-[13px] font-medium text-slate-600 whitespace-nowrap">
                <a href="index.php#about" class="hover:text-secondary transition whitespace-nowrap">Về KiddieCare</a>
                <a href="index.php#services" class="hover:text-secondary transition whitespace-nowrap">Bảng giá</a>
                <a href="index.php#doctors" class="hover:text-secondary transition whitespace-nowrap">Đội ngũ Bác sĩ</a>
                <a href="index.php#reviews" class="hover:text-secondary transition whitespace-nowrap">Đánh giá</a>
                <a href="index.php#booking" class="hover:text-secondary transition whitespace-nowrap">Đặt lịch</a>
            </nav>
        <?php endif; ?>

        <div class="flex items-center gap-2 shrink-0">
            <?php if ($isCustLogged): ?>
                <a href="index.php?page=customer&action=home_notifications" class="relative p-2 rounded-xl border border-dominant-border hover:bg-secondary-light text-slate-600 hover:text-secondary transition" title="Thông báo">
                    <i data-lucide="bell" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-accent text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=customer&action=account" class="hidden sm:flex items-center gap-1.5 px-1.5 xl:pl-1.5 xl:pr-2.5 py-1.5 rounded-2xl border border-dominant-border hover:border-secondary bg-dominant-bg transition" title="<?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?>">
                    <span class="w-7 h-7 rounded-xl bg-secondary text-white text-xs font-bold flex items-center justify-center shrink-0"><?= htmlspecialchars($parent['avatar'] ?? 'PH') ?></span>
                    <span class="hidden xl:inline text-xs font-semibold text-slate-800 max-w-[120px] truncate"><?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?></span>
                </a>
                <a href="index.php?page=auth&action=logout" class="px-2.5 sm:px-3 py-2 rounded-xl border border-dominant-border hover:bg-red-50 hover:text-red-600 hover:border-red-200 text-xs font-semibold text-slate-600 transition flex items-center gap-1" title="Đăng xuất">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Thoát</span>
                </a>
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
        <?php if ($isCustLogged): ?>
            <a href="index.php" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Trang chủ Phụ huynh</a>
            <a href="index.php?page=customer&action=booking" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Đặt lịch khám</a>
            <a href="index.php?page=customer&action=home_appointments" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Lịch hẹn của bé</a>
            <a href="index.php?page=customer&action=children" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Hồ sơ &amp; Tiêm chủng</a>
            <a href="index.php?page=customer&action=medical_records" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Bệnh án &amp; Đơn thuốc</a>
            <a href="index.php?page=customer&action=payments" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Hóa đơn &amp; VietQR</a>
            <a href="index.php?page=customer&action=ai_assistant" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Trợ lý KiddieBot AI</a>
            <a href="index.php?page=customer&action=feedback" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Đánh giá &amp; Khiếu nại</a>
        <?php else: ?>
            <a href="index.php#about" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Về KiddieCare</a>
            <a href="index.php#services" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Chuyên khoa &amp; Bảng giá</a>
            <a href="index.php#doctors" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Đội ngũ Bác sĩ</a>
            <a href="index.php#booking" class="block px-3 py-2 rounded-xl text-sm font-medium hover:bg-secondary-light">Đặt lịch khám nhanh</a>
        <?php endif; ?>
    </div>
</header>
