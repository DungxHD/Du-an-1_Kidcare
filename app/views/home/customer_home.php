<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title><?= htmlspecialchars($pageTitle ?? 'Trang chủ Phụ huynh — KidCare') ?></title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <!-- Welcome Banner -->
        <section class="bg-gradient-to-r from-secondary to-secondary-soft rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-secondary/15 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">Phụ huynh · <?= htmlspecialchars($parent['phone'] ?? '') ?></span>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl">Xin chào, <?= htmlspecialchars($parent['name'] ?? 'Phụ huynh') ?>!</h1>
                <p class="text-sm text-sky-100 max-w-xl">Theo dõi lịch hẹn, hồ sơ sức khỏe của bé và thanh toán viện phí nhanh chóng.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="index.php?page=customer&action=booking" class="px-5 py-3 rounded-2xl bg-accent hover:bg-accent-hover text-white font-bold text-sm shadow-lg transition flex items-center gap-2">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i> Đặt lịch khám mới
                </a>
            </div>
        </section>

        <!-- Quick KPI Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="index.php?page=customer&action=account&tab=children" class="bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary transition shadow-sm">
                <div class="flex items-center justify-between text-slate-500 text-xs font-semibold"><span>Hồ sơ các bé</span><i data-lucide="baby" class="w-5 h-5 text-secondary"></i></div>
                <div class="font-display font-extrabold text-2xl text-slate-900 mt-2"><?= count($children ?? []) ?> bé</div>
            </a>
            <a href="index.php?page=customer&action=account&tab=appointments" class="bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary transition shadow-sm">
                <div class="flex items-center justify-between text-slate-500 text-xs font-semibold"><span>Lịch hẹn sắp tới</span><i data-lucide="calendar-check" class="w-5 h-5 text-accent"></i></div>
                <div class="font-display font-extrabold text-2xl text-accent mt-2"><?= count($upcomingAppts ?? []) ?> lịch</div>
            </a>
            <a href="index.php?page=customer&action=account&tab=invoices" class="bg-white rounded-3xl p-5 border border-dominant-border hover:border-secondary transition shadow-sm">
                <div class="flex items-center justify-between text-slate-500 text-xs font-semibold"><span>Hóa đơn chờ thanh toán</span><i data-lucide="credit-card" class="w-5 h-5 text-red-500"></i></div>
                <div class="font-display font-extrabold text-2xl text-red-600 mt-2"><?= count($pendingInvoices ?? []) ?> đơn</div>
            </a>
        </section>

        <div class="grid lg:grid-cols-3 gap-6">
            <!-- Upcoming Appointments & Children -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display font-bold text-lg text-secondary">Lịch Hẹn Sắp Tới Của Bé</h2>
                        <a href="index.php?page=customer&action=home_appointments" class="text-xs font-bold text-accent hover:underline">Xem tất cả</a>
                    </div>
                    <?php if (empty($upcomingAppts)): ?>
                        <div class="p-6 rounded-2xl bg-dominant-bg text-center text-sm text-slate-500">Hiện chưa có lịch hẹn sắp tới. <a href="index.php?page=customer&action=booking" class="text-secondary font-bold underline">Đặt lịch ngay</a></div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach (array_slice($upcomingAppts, 0, 4) as $a): ?>
                                <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($a['patient']) ?></span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-secondary-light text-secondary text-[11px] font-bold"><?= htmlspecialchars($a['appointment_type'] ?? 'Khám thường') ?></span>
                                            <span class="text-[11px] text-slate-500"><?= htmlspecialchars($a['channel_label'] ?? $a['type']) ?></span>
                                        </div>
                                        <div class="text-xs text-slate-600 mt-1"><?= htmlspecialchars($a['doctor']) ?><?= !empty($a['room']) && $a['room'] !== 'Chờ điều phối' ? ' · ' . htmlspecialchars($a['room']) : '' ?> · <strong><?= htmlspecialchars($a['time_range'] ?? $a['time']) ?> ngày <?= htmlspecialchars($a['date']) ?></strong></div>
                                    </div>
                                    <span class="px-3 py-1 rounded-full border text-xs font-bold <?= htmlspecialchars($a['workflow_badge_class'] ?? 'bg-emerald-50 text-emerald-700 border-emerald-200') ?>"><?= htmlspecialchars($a['workflow_status_label'] ?? $a['status_text']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display font-bold text-lg text-secondary">Hồ Sơ Các Bé</h2>
                        <a href="index.php?page=customer&action=account&tab=children" class="text-xs font-bold text-accent hover:underline">Quản lý hồ sơ bé</a>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <?php foreach ($children ?? [] as $c): ?>
                            <div class="p-4 rounded-2xl border border-dominant-border bg-dominant-bg/40 space-y-2 min-w-0">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-secondary text-white font-bold flex items-center justify-center text-sm shrink-0"><?= htmlspecialchars($c['avatar']) ?></div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-slate-900 break-words"><?= htmlspecialchars($c['name']) ?></div>
                                        <div class="text-xs text-slate-500 break-words"><?= htmlspecialchars($c['age']) ?> · <?= htmlspecialchars($c['gender']) ?> · <?= htmlspecialchars($c['weight']) ?> kg</div>
                                    </div>
                                </div>
                                <div class="text-xs text-slate-600 break-words">Dị ứng: <span class="font-semibold <?= empty($c['allergies_list']) ? 'text-emerald-700' : 'text-red-600' ?>"><?= htmlspecialchars($c['allergy']) ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Notifications & Pending Bills -->
            <div class="space-y-6">
                <div class="bg-white rounded-3xl p-6 border border-dominant-border shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display font-bold text-base text-secondary">Thông Báo Mới Nhất</h2>
                        <a href="index.php?page=customer&action=home_notifications" class="text-xs font-bold text-accent hover:underline">Xem hết</a>
                    </div>
                    <?php if (empty($unreadNotifs)): ?>
                        <p class="text-xs text-slate-500">Không có thông báo chưa đọc.</p>
                    <?php else: ?>
                        <div class="space-y-2.5">
                            <?php foreach (array_slice($unreadNotifs, 0, 4) as $n): ?>
                                <div class="p-3.5 rounded-2xl bg-secondary-light/50 border border-secondary/10 text-xs">
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($n['title']) ?></div>
                                    <div class="text-slate-600 mt-1 line-clamp-2"><?= htmlspecialchars($n['content']) ?></div>
                                    <div class="text-[10px] text-slate-400 mt-1"><?= htmlspecialchars($n['time']) ?> · <?= htmlspecialchars($n['channel']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pendingInvoices)): ?>
                    <div class="bg-orange-50 rounded-3xl p-6 border border-orange-200 shadow-sm space-y-3">
                        <h3 class="font-display font-bold text-base text-orange-900">Hóa Đơn Chờ Thanh Toán</h3>
                        <?php foreach ($pendingInvoices as $inv): ?>
                            <div class="p-3.5 rounded-2xl bg-white border border-orange-100 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($inv['id']) ?> — <?= htmlspecialchars($inv['patient']) ?></div>
                                    <div class="font-extrabold text-accent text-sm mt-0.5"><?= formatMoney($inv['total']) ?></div>
                                </div>
                                <a href="index.php?page=customer&action=payments" class="px-3 py-1.5 rounded-xl bg-accent text-white font-bold">Thanh toán</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
</body>
</html>
