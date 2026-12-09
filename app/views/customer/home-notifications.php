<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include VIEW_PATH . '/partials/kidcare_head.php'; ?>
    <title>Thông báo &amp; Nhắc hẹn — KidCare</title>
</head>
<body class="bg-dominant-bg text-slate-900 min-h-screen flex flex-col">
    <?php include VIEW_PATH . '/partials/customer_navbar.php'; ?>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-2">
                <a href="index.php?page=customer&action=account&tab=booking" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-dominant-border hover:border-secondary text-secondary text-xs font-bold shadow-sm transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại Đặt lịch
                </a>
                <h1 class="font-display font-extrabold text-2xl text-secondary">Thông Báo &amp; Nhắc Hẹn</h1>
                <p class="text-xs sm:text-sm text-slate-500">Cập nhật kết quả, nhắc lịch tái khám và hóa đơn VietQR.</p>
            </div>
            <button type="button" onclick="kcMarkAllNotif()" class="px-4 py-2 rounded-xl border border-dominant-border bg-white text-xs font-bold text-secondary hover:bg-secondary-light transition cursor-pointer">
                Đánh dấu tất cả đã đọc
            </button>
        </div>

        <div class="space-y-3">
            <?php if (empty($notificationsList)): ?>
                <div class="bg-white rounded-3xl p-8 border border-dominant-border text-center text-sm text-slate-500">Chưa có thông báo nào.</div>
            <?php else: foreach ($notificationsList as $n): ?>
                <div class="bg-white rounded-3xl p-5 border <?= empty($n['is_read']) ? 'border-secondary shadow-sm' : 'border-dominant-border opacity-80' ?> flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl <?= empty($n['is_read']) ? 'bg-secondary text-white' : 'bg-dominant-bg text-slate-500' ?> flex items-center justify-center shrink-0">
                            <i data-lucide="<?= htmlspecialchars($n['icon'] ?? 'bell') ?>" class="w-5 h-5"></i>
                        </div>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-slate-900"><?= htmlspecialchars($n['title']) ?></span>
                                <?php if (empty($n['is_read'])): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-accent text-white text-[10px] font-bold">Mới</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed"><?= htmlspecialchars($n['content']) ?></p>
                            <div class="text-[11px] text-slate-400"><?= htmlspecialchars($n['time']) ?> · Kênh <?= htmlspecialchars($n['channel']) ?></div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2 shrink-0">
                        <?php if (!empty($n['action_url'])): ?>
                            <a href="<?= htmlspecialchars($n['action_url']) ?>" class="text-xs font-bold text-secondary hover:underline"><?= htmlspecialchars($n['action_label'] ?? 'Xem') ?></a>
                        <?php endif; ?>
                        <?php if (empty($n['is_read'])): ?>
                            <button type="button" onclick="kcMarkOneNotif(<?= (int)$n['id'] ?>)" class="text-[11px] text-slate-500 hover:text-secondary">Đã đọc</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </main>

    <?php include VIEW_PATH . '/partials/customer_footer.php'; ?>
    <?php include VIEW_PATH . '/partials/ai_widget.php'; ?>
    <script>
    async function kcMarkOneNotif(id) {
        await kcPost('index.php?page=customer&action=mark_notification_read', { id });
        location.reload();
    }
    async function kcMarkAllNotif() {
        await kcPost('index.php?page=customer&action=mark_all_notifications_read', {});
        location.reload();
    }
    </script>
</body>
</html>
